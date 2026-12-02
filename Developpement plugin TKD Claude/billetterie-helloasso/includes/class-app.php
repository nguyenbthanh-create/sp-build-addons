<?php
defined( 'ABSPATH' ) || exit;

/**
 * Application de contrôle à l'entrée, en plein écran : /billetterie-scan/
 * (repli sans réécriture d'adresse : /?bha_app=app).
 * Installable sur l'écran d'accueil (manifeste + service worker) et utilisable hors ligne.
 */
class BHA_App {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'rewrite' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'serve' ), 0 );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	public static function url( $what = 'app' ) {
		if ( get_option( 'permalink_structure' ) ) {
			$map = array( 'app' => '', 'sw' => 'sw', 'manifest' => 'manifest' );
			return home_url( '/billetterie-scan/' . $map[ $what ] );
		}
		return add_query_arg( 'bha_app', $what, home_url( '/' ) );
	}

	public static function rewrite() {
		add_rewrite_rule( '^billetterie-scan/?$', 'index.php?bha_app=app', 'top' );
		add_rewrite_rule( '^billetterie-scan/sw/?$', 'index.php?bha_app=sw', 'top' );
		add_rewrite_rule( '^billetterie-scan/manifest/?$', 'index.php?bha_app=manifest', 'top' );
		if ( get_option( 'bha_flush_rewrite' ) || get_option( 'bha_rewrite_ver' ) !== BHA_VERSION ) {
			update_option( 'bha_rewrite_ver', BHA_VERSION );
			delete_option( 'bha_flush_rewrite' );
			flush_rewrite_rules( false );
		}
	}

	public static function query_vars( $v ) {
		$v[] = 'bha_app';
		return $v;
	}

	public static function serve() {
		$what = get_query_var( 'bha_app' );
		if ( ! $what && isset( $_GET['bha_app'] ) ) {
			$what = sanitize_key( $_GET['bha_app'] );
		}
		if ( ! $what ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		if ( 'manifest' === $what ) {
			self::manifest();
		} elseif ( 'sw' === $what ) {
			self::service_worker();
		} else {
			self::page();
		}
		exit;
	}

	private static function manifest() {
		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'name'             => 'Contrôle billetterie – ' . BHA_Settings::get( 'asso_name' ),
				'short_name'       => 'Contrôle',
				'start_url'        => self::url( 'app' ),
				'scope'            => get_option( 'permalink_structure' ) ? home_url( '/billetterie-scan/' ) : home_url( '/' ),
				'display'          => 'standalone',
				'orientation'      => 'portrait',
				'background_color' => '#1b2a49',
				'theme_color'      => '#1b2a49',
				'icons'            => array(
					array( 'src' => BHA_URL . 'assets/app/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png' ),
					array( 'src' => BHA_URL . 'assets/app/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable' ),
				),
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
	}

	/**
	 * Service worker : la page de l'application se recharge même sans réseau.
	 * - page : réseau d'abord (session fraîche), copie de secours en cache ;
	 * - fichiers de l'application : cache d'abord ;
	 * - API : jamais en cache.
	 */
	private static function service_worker() {
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: ' . ( get_option( 'permalink_structure' ) ? wp_parse_url( home_url( '/billetterie-scan/' ), PHP_URL_PATH ) : '/' ) );
		header( 'Cache-Control: no-cache' );
		$cache  = 'bha-app-' . BHA_VERSION;
		$assets = array(
			BHA_URL . 'assets/app/app.js?ver=' . BHA_VERSION,
			BHA_URL . 'assets/app/app.css?ver=' . BHA_VERSION,
			BHA_URL . 'assets/vendor/html5-qrcode.min.js?ver=2.3.8',
			BHA_URL . 'assets/app/icon-192.png',
		);
		?>
const CACHE = <?php echo wp_json_encode( $cache ); ?>;
const PAGE = <?php echo wp_json_encode( self::url( 'app' ) ); ?>;
const ASSETS = <?php echo wp_json_encode( $assets, JSON_UNESCAPED_SLASHES ); ?>;
self.addEventListener('install', e => {
	// Fichiers de l'application + la page elle-même (pour pouvoir la rouvrir sans réseau dès la 1re visite).
	e.waitUntil(caches.open(CACHE).then(c => c.addAll(ASSETS).then(() => fetch(PAGE, { credentials: 'same-origin' }).then(r => r.ok ? c.put(PAGE, r) : null).catch(() => null))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('bha-app-') && k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
	const req = e.request;
	if (req.method !== 'GET' || req.url.includes('/wp-json/') || req.url.includes('rest_route=')) return;
	if (req.mode === 'navigate') {
		e.respondWith(fetch(req).then(r => { if (r.ok) { const copy = r.clone(); caches.open(CACHE).then(c => c.put(PAGE, copy)); } return r; })
			.catch(() => caches.match(PAGE).then(r => r || new Response('<meta charset=utf-8><body style="font:18px system-ui;padding:30px">Pas de réseau. Ouvrez l\'application une première fois avec du réseau.</body>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } }))));
		return;
	}
	if (ASSETS.some(a => req.url === a)) {
		e.respondWith(caches.match(req).then(r => r || fetch(req)));
	}
});
		<?php
	}

	private static function page() {
		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( self::url( 'app' ) ) );
			exit;
		}
		if ( ! current_user_can( 'bha_scan' ) ) {
			wp_die( 'Votre compte n\'a pas accès au contrôle des billets.', 'Contrôle billetterie', array( 'response' => 403 ) );
		}
		nocache_headers();
		$user   = wp_get_current_user();
		$config = array(
			'api'      => esc_url_raw( rest_url( BHA_Rest::NS ) ),
			'nonce'    => wp_create_nonce( 'wp_rest' ),
			'user'     => $user->display_name,
			'userId'   => (int) $user->ID,
			'sw'       => self::url( 'sw' ),
			'scope'    => get_option( 'permalink_structure' ) ? home_url( '/billetterie-scan/' ) : home_url( '/' ),
			'logout'   => wp_logout_url( self::url( 'app' ) ),
			'admin'    => current_user_can( 'bha_manage' ) ? admin_url( 'admin.php?page=bha-events' ) : '',
			'asso'     => BHA_Settings::get( 'asso_name' ),
			'version'  => BHA_VERSION,
		);
		?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1b2a49">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="robots" content="noindex,nofollow">
<title>Contrôle billetterie</title>
<link rel="manifest" href="<?php echo esc_url( self::url( 'manifest' ) ); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url( BHA_URL . 'assets/app/icon-192.png' ); ?>">
<link rel="stylesheet" href="<?php echo esc_url( BHA_URL . 'assets/app/app.css?ver=' . BHA_VERSION ); ?>">
</head>
<body>
<div id="app"></div>
<script>window.BHA_APP = <?php echo wp_json_encode( $config, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); ?>;</script>
<script src="<?php echo esc_url( BHA_URL . 'assets/vendor/html5-qrcode.min.js?ver=2.3.8' ); ?>"></script>
<script src="<?php echo esc_url( BHA_URL . 'assets/app/app.js?ver=' . BHA_VERSION ); ?>"></script>
</body>
</html>
		<?php
	}

	/* ====================== API de l'application ====================== */

	public static function routes() {
		$scan = function () {
			return current_user_can( 'bha_scan' );
		};
		foreach (
			array(
				array( '/app/bootstrap', 'GET', 'bootstrap' ),
				array( '/app/live', 'GET', 'live' ),
				array( '/app/tickets', 'GET', 'tickets' ),
				array( '/app/scan', 'POST', 'scan' ),
				array( '/app/checkin', 'POST', 'checkin' ),
			) as $r
		) {
			register_rest_route( BHA_Rest::NS, $r[0], array( 'methods' => $r[1], 'callback' => array( __CLASS__, $r[2] ), 'permission_callback' => $scan ) );
		}
	}

	private static function no_store( $data ) {
		$res = rest_ensure_response( $data );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/** Événements (à venir et récents), leurs entrées et leurs secteurs. */
	public static function bootstrap() {
		$out   = array();
		$limit = gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 2 * DAY_IN_SECONDS );
		foreach ( BHA_DB::get_events() as $e ) {
			if ( $e->starts_at < $limit || 'draft' === $e->status ) {
				continue;
			}
			$ev    = BHA_DB::get_event( $e->id );
			$gates = BHA_Gates::allowed( $ev, get_current_user_id() );
			if ( ! $gates ) {
				continue;
			}
			$secs  = array();
			foreach ( $ev->layout_data['sections'] as $s ) {
				$secs[] = array( 'id' => $s['id'], 'name' => $s['name'] ? $s['name'] : $s['id'] );
			}
			$out[] = array(
				'id'        => (int) $ev->id,
				'title'     => $ev->title,
				'date'      => BHA_DB::format_date( $ev->starts_at ),
				// Toutes les entrées (pour orienter), sans les comptes ; « mine » : celles que ce compte peut tenir.
				'entrances' => array_map(
					function ( $x ) {
						unset( $x['users'] );
						return $x;
					},
					$ev->entrances_data
				),
				'mine'      => $gates['ids'],
				'any'       => $gates['any'],
				'sections'  => $secs,
			);
		}
		return self::no_store( array( 'events' => $out ) );
	}

	/** Compteurs en direct + fil des derniers scans (tous les téléphones). */
	public static function live( WP_REST_Request $req ) {
		global $wpdb;
		$event = BHA_DB::get_event( (int) $req->get_param( 'event_id' ) );
		if ( ! $event ) {
			return new WP_Error( 'bha_event', 'Événement introuvable.', array( 'status' => 404 ) );
		}
		if ( ! BHA_Gates::allowed( $event, get_current_user_id() ) ) {
			return self::forbidden();
		}
		$seats = BHA_DB::seats( $event );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT id, seat_id, status FROM ' . BHA_DB::t( 'tickets' ) . " WHERE event_id = %d AND status IN ('held','valid','used','conflict')", $event->id ) );

		// Secteurs : capacité, vendus, entrés, restants à vendre.
		$sec = array();
		foreach ( $event->layout_data['sections'] as $s ) {
			$cap = 0;
			if ( 'free' === $s['type'] ) {
				$cap = (int) $s['capacity'];
			} elseif ( 'tables' === $s['type'] ) {
				foreach ( $s['tables'] as $tt ) {
					$cap += (int) $tt['size'] * (int) $tt['count'];
				}
			} else {
				foreach ( $seats as $st ) {
					$cap += $st['section'] === $s['id'] ? 1 : 0;
				}
			}
			$sec[ $s['id'] ] = array( 'id' => $s['id'], 'name' => $s['name'] ? $s['name'] : $s['id'], 'capacity' => $cap, 'sold' => 0, 'entered' => 0, 'taken' => 0 );
		}
		$sold    = 0;
		$entered = 0;
		foreach ( $rows as $t ) {
			$sid   = BHA_DB::ticket_section( $event, $t, $seats );
			$extra = (bool) preg_match( '/:E\d+$/', $t->seat_id ); // menus enfants en supplément : hors capacité de la table
			if ( ! isset( $sec[ $sid ] ) ) {
				continue;
			}
			if ( ! $extra ) {
				$sec[ $sid ]['taken']++;
			}
			if ( in_array( $t->status, array( 'valid', 'used' ), true ) ) {
				$sec[ $sid ]['sold']++;
				$sold++;
				if ( 'used' === $t->status ) {
					$sec[ $sid ]['entered']++;
					$entered++;
				}
			}
		}
		$remaining = 0;
		foreach ( $sec as &$s ) {
			$s['remaining'] = max( 0, $s['capacity'] - $s['taken'] );
			$remaining     += $s['remaining'];
			unset( $s['taken'] );
		}
		unset( $s );

		// Par entrée.
		$by_ent = $wpdb->get_results( $wpdb->prepare( 'SELECT entrance, SUM(result IN (\'ok\',\'forced\',\'manual\')) ok, SUM(result = \'wrong\') wrong FROM ' . BHA_DB::t( 'scans' ) . ' WHERE event_id = %d GROUP BY entrance', $event->id ), OBJECT_K );
		$ents   = array();
		foreach ( $event->entrances_data as $e ) {
			$ents[] = array( 'id' => $e['id'], 'name' => $e['name'], 'entered' => (int) ( $by_ent[ $e['id'] ]->ok ?? 0 ), 'redirected' => (int) ( $by_ent[ $e['id'] ]->wrong ?? 0 ) );
		}
		$alerts = $wpdb->get_row( $wpdb->prepare( 'SELECT SUM(result = \'used\') used, SUM(result = \'invalid\') invalid, SUM(result = \'forced\') forced FROM ' . BHA_DB::t( 'scans' ) . ' WHERE event_id = %d', $event->id ) );

		// Fil des scans (nouveaux depuis « since »).
		$since = (int) $req->get_param( 'since' );
		$feed  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . BHA_DB::t( 'scans' ) . ' WHERE event_id = %d AND id > %d ORDER BY id DESC LIMIT 40', $event->id, $since ) );
		$names = array();
		foreach ( $event->entrances_data as $e ) {
			$names[ $e['id'] ] = $e['name'];
		}
		$items = array();
		foreach ( $feed as $f ) {
			$items[] = array(
				'id'       => (int) $f->id,
				'time'     => BHA_DB::local_dt( $f->created_at )->format( 'H:i:s' ),
				'result'   => $f->result,
				'message'  => $f->message,
				'device'   => $f->device,
				'entrance' => $names[ $f->entrance ] ?? '',
			);
		}

		return self::no_store(
			array(
				'sold'      => $sold,
				'entered'   => $entered,
				'outside'   => $sold - $entered,
				'remaining' => $remaining,
				'sections'  => array_values( $sec ),
				'entrances' => $ents,
				'alerts'    => array( 'used' => (int) ( $alerts->used ?? 0 ), 'invalid' => (int) ( $alerts->invalid ?? 0 ), 'forced' => (int) ( $alerts->forced ?? 0 ) ),
				'feed'      => $items,
				'at'        => current_time( 'H:i:s' ),
			)
		);
	}

	/**
	 * Liste des billets (onglet « Billets » + liste hors ligne).
	 * Le code du billet n'est jamais envoyé : seulement son empreinte SHA-256.
	 */
	public static function tickets( WP_REST_Request $req ) {
		global $wpdb;
		$event = BHA_DB::get_event( (int) $req->get_param( 'event_id' ) );
		if ( ! $event ) {
			return new WP_Error( 'bha_event', 'Événement introuvable.', array( 'status' => 404 ) );
		}
		if ( ! BHA_Gates::allowed( $event, get_current_user_id() ) ) {
			return self::forbidden();
		}
		$seats  = BHA_DB::seats( $event );
		$names  = array();
		foreach ( $event->layout_data['sections'] as $s ) {
			$names[ $s['id'] ] = $s['name'];
		}
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . BHA_DB::t( 'tickets' ) . " WHERE event_id = %d AND status IN ('valid','used','conflict','cancelled','refunded')", $event->id ) );
		$orders = array();
		$users  = array();
		$out    = array();
		foreach ( $rows as $t ) {
			if ( ! isset( $orders[ $t->order_id ] ) ) {
				$orders[ $t->order_id ] = BHA_DB::get_order( $t->order_id );
			}
			$o = $orders[ $t->order_id ];
			if ( $t->scanned_by && ! isset( $users[ $t->scanned_by ] ) ) {
				$u                       = get_userdata( $t->scanned_by );
				$users[ $t->scanned_by ] = $u ? $u->display_name : '';
			}
			$sid   = BHA_DB::ticket_section( $event, $t, $seats );
			$out[] = array(
				'id'  => (int) $t->id,
				'no'  => str_pad( (string) $t->id, 6, '0', STR_PAD_LEFT ),
				'n'   => BHA_DB::attendee( $t, $o ),
				'b'   => $o ? trim( $o->first_name . ' ' . $o->last_name ) : '',
				'ph'  => $o ? $o->phone : '',
				'k'   => $o ? $o->kind : '',
				'sec' => $sid,
				'g'   => BHA_Gates::order_gate( $event, $o ),
				'sn'  => $names[ $sid ] ?? $t->section_name,
				'p'   => BHA_DB::where( $t ),
				'c'   => trim( $t->category . ' – ' . $t->price_name, ' –' ),
				's'   => 'refunded' === $t->status ? 'cancelled' : $t->status, // même refus hors ligne qu'un billet annulé
				'a'   => $t->scanned_at ? BHA_DB::local_dt( $t->scanned_at )->format( 'H:i' ) : '',
				'by'  => $t->scanned_by ? ( $users[ $t->scanned_by ] ?? '' ) : '',
				'h'   => hash( 'sha256', $t->code ),
			);
		}
		usort(
			$out,
			function ( $a, $b ) {
				return strcasecmp( remove_accents( $a['n'] ), remove_accents( $b['n'] ) );
			}
		);
		return self::no_store( array( 'tickets' => $out, 'at' => current_time( 'H:i' ) ) );
	}

	private static function forbidden() {
		return new WP_Error( 'bha_gate', 'Vous n\'êtes pas contrôleur de cet événement.', array( 'status' => 403 ) );
	}

	private static function ctx( WP_REST_Request $req ) {
		return array(
			'entrance' => sanitize_key( (string) $req->get_param( 'entrance' ) ),
			'force'    => (bool) $req->get_param( 'force' ),
			'device'   => sanitize_text_field( (string) $req->get_param( 'device' ) ),
		);
	}

	public static function scan( WP_REST_Request $req ) {
		return self::no_store( BHA_Orders::scan( (string) $req->get_param( 'code' ), (int) $req->get_param( 'event_id' ), get_current_user_id(), self::ctx( $req ) ) );
	}

	/** Validation manuelle depuis la liste (billet perdu…). */
	public static function checkin( WP_REST_Request $req ) {
		$ctx              = self::ctx( $req );
		$ctx['ticket_id'] = (int) $req->get_param( 'ticket_id' );
		return self::no_store( BHA_Orders::scan( '', (int) $req->get_param( 'event_id' ), get_current_user_id(), $ctx ) );
	}
}
