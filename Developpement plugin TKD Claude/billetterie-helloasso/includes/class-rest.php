<?php
defined( 'ABSPATH' ) || exit;

class BHA_Rest {

	const NS = 'bha/v1';

	public static function register_routes() {
		$public = '__return_true';
		$scan   = function () {
			return current_user_can( 'bha_scan' );
		};
		$manage = function () {
			return current_user_can( 'bha_manage' );
		};
		register_rest_route( self::NS, '/events/(?P<id>\d+)/availability', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'availability' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/reserve', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'reserve' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/auto-seats', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'auto_seats' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/promo', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'promo' ), 'permission_callback' => $public ) );
		// URL à déclarer dans HelloAsso : Mon compte > Intégrations et API > Notifications.
		register_rest_route( self::NS, '/webhook', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'webhook' ), 'permission_callback' => $public ) );
		register_rest_route( self::NS, '/scan', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'scan' ), 'permission_callback' => $scan ) );
		register_rest_route( self::NS, '/scan-list', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'scan_list' ), 'permission_callback' => $scan ) );
		register_rest_route( self::NS, '/scan-stats', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'scan_stats' ), 'permission_callback' => $scan ) );
		register_rest_route( self::NS, '/admin/book', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'admin_book' ), 'permission_callback' => $manage ) );
	}

	public static function availability( WP_REST_Request $req ) {
		$event = BHA_DB::get_event( (int) $req['id'] );
		if ( ! $event ) {
			return new WP_Error( 'bha_event', 'Événement introuvable.', array( 'status' => 404 ) );
		}
		BHA_Orders::release_expired_holds( true );
		$res = rest_ensure_response( BHA_DB::availability( $event ) );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * IP du visiteur. L'en-tête CF-Connecting-IP est falsifiable : lu seulement si le site est réellement
	 * derrière Cloudflare (filtre bha_trust_cloudflare), sinon les limites ne serviraient à rien.
	 */
	private static function client_ip() {
		$heads = apply_filters( 'bha_trust_cloudflare', false ) ? array( 'HTTP_CF_CONNECTING_IP', 'REMOTE_ADDR' ) : array( 'REMOTE_ADDR' );
		foreach ( $heads as $h ) {
			if ( ! empty( $_SERVER[ $h ] ) ) {
				return sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) );
			}
		}
		return '0';
	}

	/**
	 * Limite anti-abus : on ne compte que les tentatives REFUSÉES (pas les commandes normales),
	 * pour ne jamais bloquer des acheteurs qui partagent une même connexion (wifi du club, 4G).
	 */
	private static function rl_key( $bucket ) {
		return 'bha_rl_' . $bucket . '_' . md5( self::client_ip() );
	}

	private static function rate_limited( $bucket, $max ) {
		if ( (int) get_transient( self::rl_key( $bucket ) ) >= $max ) {
			return new WP_Error( 'bha_rate', 'Trop de tentatives refusées, merci de patienter quelques minutes.', array( 'status' => 429 ) );
		}
		return false;
	}

	private static function rl_fail( $bucket ) {
		$key = self::rl_key( $bucket );
		set_transient( $key, (int) get_transient( $key ) + 1, 10 * MINUTE_IN_SECONDS );
	}

	/** Réservations récentes non payées d'une même connexion ou d'une même adresse e-mail. */
	private static function hold_limited( $email ) {
		global $wpdb;
		$ot    = BHA_DB::t( 'orders' );
		$since = gmdate( 'Y-m-d H:i:s', strtotime( BHA_DB::now() . ' UTC' ) - (int) BHA_Settings::get( 'hold_minutes' ) * MINUTE_IN_SECONDS );
		// Une commande gratuite est validée tout de suite : elle compte aussi pendant ce délai.
		$open    = "kind = 'online' AND ( status = 'pending' OR ( status = 'paid' AND total_cents = 0 ) ) AND created_at > %s";
		$by_mail = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $ot WHERE email = %s AND $open", sanitize_email( $email ), $since ) );
		$ids     = implode( ',', array_filter( array_map( 'intval', (array) get_transient( self::rl_key( 'hold' ) ) ) ) );
		$by_ip   = $ids ? (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $ot WHERE id IN ($ids) AND $open", $since ) ) : 0;
		if ( $by_mail >= 3 || $by_ip >= (int) apply_filters( 'bha_max_pending_per_ip', 8 ) ) {
			return new WP_Error( 'bha_rate', 'Vous avez déjà plusieurs réservations en attente de paiement. Terminez-les ou patientez quelques minutes.', array( 'status' => 429 ) );
		}
		return false;
	}

	private static function hold_record( $order_id ) {
		$key   = self::rl_key( 'hold' );
		$ids   = array_filter( array_map( 'intval', (array) get_transient( $key ) ) );
		$ids[] = (int) $order_id;
		set_transient( $key, array_slice( $ids, -50 ), HOUR_IN_SECONDS );
	}

	/** Jeton signé listant les places proposées par le placement automatique (vérifié à la réservation). */
	public static function auto_token( $event_id, array $seats ) {
		$payload = base64_encode( wp_json_encode( array( 'e' => (int) $event_id, 's' => array_values( $seats ), 't' => time() + HOUR_IN_SECONDS ) ) );
		return $payload . '.' . hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
	}

	/** Places autorisées par une liste de jetons (jetons invalides ou expirés ignorés). */
	private static function auto_allowed( $event_id, $tokens ) {
		$ok = array();
		foreach ( (array) $tokens as $tok ) {
			$parts = explode( '.', (string) $tok );
			if ( 2 !== count( $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[0], wp_salt( 'auth' ) ), $parts[1] ) ) {
				continue;
			}
			$d = json_decode( base64_decode( $parts[0] ), true );
			if ( ! is_array( $d ) || (int) $d['e'] !== (int) $event_id || (int) $d['t'] < time() ) {
				continue;
			}
			foreach ( (array) $d['s'] as $sid ) {
				$ok[ (string) $sid ] = true;
			}
		}
		return $ok;
	}

	private static function items( WP_REST_Request $req ) {
		$out = array();
		foreach ( (array) $req->get_param( 'items' ) as $it ) {
			$it    = (array) $it;
			$out[] = array(
				'seat'    => isset( $it['seat'] ) ? (string) $it['seat'] : '',
				'section' => isset( $it['section'] ) ? (string) $it['section'] : '',
				'table'   => isset( $it['table'] ) ? (string) $it['table'] : '',
				'size'    => isset( $it['size'] ) ? (int) $it['size'] : 0,
				'group'   => isset( $it['group'] ) ? (string) $it['group'] : '',
				'extra'   => ! empty( $it['extra'] ),
				'price'   => isset( $it['price'] ) ? (string) $it['price'] : '',
				'first'   => isset( $it['first'] ) ? (string) $it['first'] : '',
				'last'    => isset( $it['last'] ) ? (string) $it['last'] : '',
			);
		}
		return $out;
	}

	private static function buyer( WP_REST_Request $req ) {
		return array(
			'first_name' => (string) $req->get_param( 'first_name' ),
			'last_name'  => (string) $req->get_param( 'last_name' ),
			'email'      => (string) $req->get_param( 'email' ),
			'phone'      => (string) $req->get_param( 'phone' ),
		);
	}

	private static function error_response( WP_Error $e ) {
		$data           = (array) $e->get_error_data();
		$data['status'] = 'bha_taken' === $e->get_error_code() ? 409 : 400;
		$e->add_data( $data );
		return $e;
	}

	public static function reserve( WP_REST_Request $req ) {
		// Anti-robot : champ piège invisible + limite de tentatives par IP.
		if ( '' !== (string) $req->get_param( 'website' ) ) {
			return new WP_Error( 'bha_spam', 'Requête refusée.', array( 'status' => 400 ) );
		}
		$rl = self::rate_limited( 'res', 30 );
		if ( $rl ) {
			return $rl;
		}
		// Acceptation des CGV obligatoire (vérifiée aussi côté serveur).
		if ( ! $req->get_param( 'accept_terms' ) ) {
			return new WP_Error( 'bha_terms', 'Merci d\'accepter les CGV pour continuer.', array( 'status' => 400 ) );
		}

		$rl = self::hold_limited( (string) $req->get_param( 'email' ) );
		if ( $rl ) {
			return $rl;
		}

		$return_url = wp_validate_redirect( esc_url_raw( (string) $req->get_param( 'return_url' ) ), home_url( '/' ) );
		$return_url = remove_query_arg( array( 'bha_order', 'bha_ret', 'checkoutIntentId', 'code', 'orderId', 'error' ), $return_url );

		// Événement en « placement automatique uniquement » : les places doivent venir du placement automatique.
		$items = self::items( $req );
		$event = BHA_DB::get_event( (int) $req->get_param( 'event_id' ) );
		if ( $event && 'auto' === ( $event->seat_mode ?? 'both' ) ) {
			$allowed = self::auto_allowed( $event->id, $req->get_param( 'auto_tokens' ) );
			foreach ( $items as $it ) {
				if ( '' !== $it['seat'] && ! isset( $allowed[ $it['seat'] ] ) ) {
					return new WP_Error( 'bha_auto', 'Les places de cet événement sont attribuées automatiquement : utilisez « Trouver les meilleures places ».', array( 'status' => 400 ) );
				}
			}
		}

		$result = BHA_Orders::book(
			(int) $req->get_param( 'event_id' ),
			$items,
			self::buyer( $req ),
			array(
				'mode'       => 'online',
				'terms'      => true,
				'promo'      => (string) $req->get_param( 'promo' ),
				'return_url' => $return_url,
			)
		);
		if ( is_wp_error( $result ) ) {
			// Place prise entre-temps : situation normale, on ne la compte pas comme un abus.
			if ( 'bha_taken' !== $result->get_error_code() ) {
				self::rl_fail( 'res' );
			}
			return self::error_response( $result );
		}
		self::hold_record( $result['order_id'] );
		return rest_ensure_response( array( 'redirect' => $result['redirect'] ) );
	}

	/** Placement automatique : propose les meilleures places d'une zone. */
	public static function auto_seats( WP_REST_Request $req ) {
		$rl = self::rate_limited( 'auto', 60 );
		if ( $rl ) {
			return $rl;
		}
		$event = BHA_DB::get_event( (int) $req->get_param( 'event_id' ) );
		$admin = current_user_can( 'bha_manage' ) && $req->get_param( 'admin' );
		if ( ! $event || ( ! $admin && ! BHA_DB::sales_open( $event ) ) ) {
			return new WP_Error( 'bha_event', 'La billetterie de cet événement est fermée.', array( 'status' => 400 ) );
		}
		$exclude = array_map( 'strval', (array) $req->get_param( 'exclude' ) );
		$res     = BHA_Orders::auto_pick( $event, (string) $req->get_param( 'zone' ), (int) $req->get_param( 'qty' ), $exclude, $admin );
		if ( is_wp_error( $res ) ) {
			self::rl_fail( 'auto' );
			return new WP_Error( $res->get_error_code(), $res->get_error_message(), array( 'status' => 400 ) );
		}
		$res['token'] = self::auto_token( $event->id, $res['seats'] );
		return rest_ensure_response( $res );
	}

	/** Vérifie un code promo (aperçu de la remise dans le panier). */
	public static function promo( WP_REST_Request $req ) {
		// Anti « devinette » de codes : au-delà de 20 codes faux en 10 minutes, on bloque.
		$rl = self::rate_limited( 'promo', 20 );
		if ( $rl ) {
			return $rl;
		}
		$p = BHA_Promos::validate( (string) $req->get_param( 'code' ), (int) $req->get_param( 'event_id' ) );
		if ( is_wp_error( $p ) ) {
			self::rl_fail( 'promo' );
			return new WP_Error( $p->get_error_code(), $p->get_error_message(), array( 'status' => 400 ) );
		}
		return rest_ensure_response(
			array(
				'code'  => $p->code,
				'type'  => $p->type,
				'value' => (int) $p->value,
				'label' => BHA_Promos::describe( $p ),
				'per'   => $p->per ?? 'order',
				'scope' => BHA_Promos::scope( $p ),
				'where' => BHA_Promos::scope_label( $p ),
			)
		);
	}

	/** Invitations et ventes manuelles depuis l'administration. */
	public static function admin_book( WP_REST_Request $req ) {
		$mode   = 'manual' === $req->get_param( 'mode' ) ? 'manual' : 'invitation';
		$result = BHA_Orders::book(
			(int) $req->get_param( 'event_id' ),
			self::items( $req ),
			self::buyer( $req ),
			array(
				'mode'          => $mode,
				'message'       => (string) $req->get_param( 'message' ),
				'discount'      => (string) $req->get_param( 'discount' ),
				'payment'       => sanitize_key( (string) $req->get_param( 'payment' ) ),
				'entrance'      => sanitize_key( (string) $req->get_param( 'entrance' ) ),
				'discount_type' => 'amount' === $req->get_param( 'discount_type' ) ? 'amount' : 'percent',
			)
		);
		if ( is_wp_error( $result ) ) {
			return self::error_response( $result );
		}
		return rest_ensure_response( $result );
	}

	/**
	 * Notification HelloAsso. Le contenu n'est pas signé : on ne s'y fie jamais,
	 * on s'en sert seulement pour savoir quelle commande revérifier via l'API.
	 */
	public static function webhook( WP_REST_Request $req ) {
		$body     = (array) $req->get_json_params();
		$meta     = (array) ( $body['metadata'] ?? array() );
		$data     = (array) ( $body['data'] ?? array() );
		$order    = null;
		$order_id = (int) ( $meta['bha_order_id'] ?? 0 );
		if ( $order_id ) {
			$order = BHA_DB::get_order( $order_id );
		}
		if ( ! $order ) {
			$intent = (int) ( $data['checkoutIntentId'] ?? ( $body['checkoutIntentId'] ?? 0 ) );
			if ( $intent ) {
				$order = BHA_DB::get_order_by_intent( $intent );
			}
		}
		// Notification non authentifiée : on ne revérifie qu'une commande en ligne récente, non payée,
		// et au plus une fois toutes les 30 secondes (évite de faire marteler l'API HelloAsso).
		if ( $order && 'online' === $order->kind && 'paid' !== $order->status && $order->checkout_intent_id
			&& strtotime( $order->created_at . ' UTC' ) > strtotime( BHA_DB::now() . ' UTC' ) - 7 * DAY_IN_SECONDS ) {
			$lock = 'bha_wh_' . (int) $order->id;
			if ( ! get_transient( $lock ) ) {
				set_transient( $lock, 1, 30 );
				BHA_Orders::check_and_confirm( $order );
			}
		}
		// Commande déjà payée : la notification peut annoncer un remboursement (relu chez HelloAsso, au plus toutes les 5 minutes).
		if ( $order && 'online' === $order->kind && 'paid' === $order->status && $order->checkout_intent_id && (int) $order->refunded_cents < (int) $order->total_cents ) {
			$lock = 'bha_rf_' . (int) $order->id;
			if ( ! get_transient( $lock ) ) {
				set_transient( $lock, 1, 5 * MINUTE_IN_SECONDS );
				BHA_Orders::sync_refund( $order );
			}
		}
		return rest_ensure_response( array( 'received' => true ) );
	}

	public static function scan( WP_REST_Request $req ) {
		$res = BHA_Orders::scan( (string) $req->get_param( 'code' ), (int) $req->get_param( 'event_id' ), get_current_user_id() );
		if ( ! BHA_Gates::allowed( BHA_DB::get_event( (int) $req->get_param( 'event_id' ) ), get_current_user_id() ) ) {
			return rest_ensure_response( $res );
		}
		return rest_ensure_response( array_merge( $res, self::stats_for( (int) $req->get_param( 'event_id' ) ) ) );
	}

	/**
	 * Liste des billets pour le mode hors ligne du scanner.
	 * On n'envoie jamais les codes eux-mêmes : seulement leur empreinte SHA-256
	 * (le téléphone recalcule l'empreinte du QR scanné et la compare).
	 */
	public static function scan_list( WP_REST_Request $req ) {
		global $wpdb;
		$event_id = (int) $req->get_param( 'event_id' );
		$event    = BHA_DB::get_event( $event_id );
		$gates    = BHA_Gates::allowed( $event, get_current_user_id() );
		if ( ! $gates ) {
			return self::no_gate();
		}
		$seats    = BHA_DB::seats( $event );
		$rows     = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . BHA_DB::t( 'tickets' ) . " WHERE event_id = %d AND status IN ('valid','used','cancelled','refunded','conflict')", $event_id ) );
		$orders   = array();
		$list     = array();
		foreach ( $rows as $t ) {
			if ( ! isset( $orders[ $t->order_id ] ) ) {
				$orders[ $t->order_id ] = BHA_DB::get_order( $t->order_id );
			}
			// Compte limité à ses entrées : « x » = billet d'une autre porte (refus hors ligne, avec l'orientation).
			$sec  = BHA_DB::ticket_section( $event, $t, $seats );
			$gate = BHA_Gates::order_gate( $event, $orders[ $t->order_id ] );
			$no   = ! $gates['any'] && ( ! $gates['ids'] || ! BHA_Gates::accepts( $event, $gates['ids'], $sec, $gate ) );
			$list[ hash( 'sha256', $t->code ) ] = array(
				'x' => $no ? 1 : 0,
				'd' => $no ? BHA_Gates::direct( $event, $sec, $gate ) : '',
				's' => 'refunded' === $t->status ? 'cancelled' : $t->status, // même refus hors ligne qu'un billet annulé
				'p' => BHA_DB::where( $t ),
				'c' => trim( $t->category . ' – ' . $t->price_name, ' –' ),
				'n' => BHA_DB::attendee( $t, $orders[ $t->order_id ] ),
				'a' => $t->scanned_at ? BHA_DB::local_dt( $t->scanned_at )->format( 'd/m H:i' ) : '',
			);
		}
		$res = rest_ensure_response(
			array(
				'event_id' => $event_id,
				'at'       => current_time( 'mysql' ),
				'tickets'  => (object) $list,
			)
		);
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	private static function no_gate() {
		return new WP_Error( 'bha_gate', 'Vous n\'êtes pas contrôleur de cet événement.', array( 'status' => 403 ) );
	}

	public static function scan_stats( WP_REST_Request $req ) {
		if ( ! BHA_Gates::allowed( BHA_DB::get_event( (int) $req->get_param( 'event_id' ) ), get_current_user_id() ) ) {
			return self::no_gate();
		}
		return rest_ensure_response( self::stats_for( (int) $req->get_param( 'event_id' ) ) );
	}

	private static function stats_for( $event_id ) {
		$s = BHA_DB::event_stats( $event_id );
		return array( 'stats' => array( 'entered' => $s['used'], 'sold' => $s['sold'] ) );
	}
}
