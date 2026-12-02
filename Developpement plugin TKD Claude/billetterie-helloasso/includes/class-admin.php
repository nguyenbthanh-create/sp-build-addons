<?php
defined( 'ABSPATH' ) || exit;

class BHA_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'save_event', 'order_action', 'export', 'test_api', 'preview', 'labels', 'promo_save', 'promo_action', 'tables_save' ) as $a ) {
			add_action( 'admin_post_bha_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
	}

	public static function menu() {
		if ( current_user_can( 'bha_manage' ) ) {
			add_menu_page( 'Billetterie', 'Billetterie', 'bha_manage', 'bha-events', array( __CLASS__, 'page_events' ), 'dashicons-tickets-alt', 26 );
			add_submenu_page( 'bha-events', 'Événements', 'Événements', 'bha_manage', 'bha-events', array( __CLASS__, 'page_events' ) );
			add_submenu_page( 'bha-events', 'Ajouter un événement', 'Ajouter un événement', 'bha_manage', 'bha-event-edit', array( __CLASS__, 'page_event_edit' ) );
			add_submenu_page( 'bha-events', 'Commandes', 'Commandes', 'bha_manage', 'bha-orders', array( __CLASS__, 'page_orders' ) );
			add_submenu_page( 'bha-events', 'Invitations', 'Invitations', 'bha_manage', 'bha-invite', array( __CLASS__, 'page_invite' ) );
			add_submenu_page( 'bha-events', 'Placement des tables', 'Tables', 'bha_manage', 'bha-tables', array( __CLASS__, 'page_tables' ) );
			add_submenu_page( 'bha-events', 'Codes promo', 'Codes promo', 'bha_manage', 'bha-promos', array( __CLASS__, 'page_promos' ) );
			add_submenu_page( 'bha-events', 'Scanner les billets', 'Scanner les billets', 'bha_scan', 'bha-scanner', array( __CLASS__, 'page_scanner' ) );
			add_submenu_page( 'bha-events', 'Réglages', 'Réglages', 'bha_manage', 'bha-settings', array( __CLASS__, 'page_settings' ) );
		} elseif ( current_user_can( 'bha_scan' ) ) {
			add_menu_page( 'Scanner les billets', 'Scanner les billets', 'bha_scan', 'bha-scanner', array( __CLASS__, 'page_scanner' ), 'dashicons-camera', 2 );
		}
	}

	/** Les contrôleurs arrivent directement sur le scanner après connexion. */
	public static function login_redirect( $to, $requested, $user ) {
		if ( $user instanceof WP_User && ! empty( $user->allcaps['bha_scan'] ) && ! $user->has_cap( 'bha_manage' ) ) {
			// Les contrôleurs arrivent sur l'application de scan (sauf s'ils demandaient une autre page de l'application).
			return ( $requested && false !== strpos( $requested, 'billetterie-scan' ) ) ? $requested : BHA_App::url( 'app' );
		}
		return $to;
	}

	public static function assets() {
		$page = sanitize_key( $_GET['page'] ?? '' );
		if ( 0 !== strpos( $page, 'bha-' ) ) {
			return;
		}
		wp_enqueue_style( 'bha-admin', BHA_URL . 'assets/css/admin.css', array(), BHA_VERSION );
		if ( 'bha-event-edit' === $page ) {
			wp_enqueue_script( 'bha-editor', BHA_URL . 'assets/js/admin-editor.js', array( 'bha-plan' ), BHA_VERSION, true );
		}
		if ( 'bha-invite' === $page ) {
			wp_enqueue_style( 'bha-front' );
			wp_enqueue_script( 'bha-front' );
		}
		if ( 'bha-scanner' === $page ) {
			wp_enqueue_script( 'bha-qr', BHA_URL . 'assets/vendor/html5-qrcode.min.js', array(), '2.3.8', true );
			wp_enqueue_script( 'bha-scanner', BHA_URL . 'assets/js/scanner.js', array( 'bha-qr' ), BHA_VERSION, true );
			wp_localize_script( 'bha-scanner', 'BHA_SCAN', array( 'api' => esc_url_raw( rest_url( BHA_Rest::NS ) ), 'nonce' => wp_create_nonce( 'wp_rest' ) ) );
		}
	}

	/* =================== Outils =================== */

	private static function check( $cap = 'bha_manage' ) {
		if ( ! current_user_can( $cap ) ) {
			wp_die( 'Accès refusé.', 403 );
		}
	}

	private static function notice() {
		if ( empty( $_GET['bha_msg'] ) ) {
			return;
		}
		$type = sanitize_key( $_GET['bha_type'] ?? 'success' );
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( 'error' === $type ? 'error' : 'success' ), esc_html( wp_unslash( $_GET['bha_msg'] ) ) );
	}

	private static function back( $url, $msg, $type = 'success' ) {
		wp_safe_redirect( add_query_arg( array( 'bha_msg' => rawurlencode( $msg ), 'bha_type' => $type ), $url ) );
		exit;
	}

	private static function post_url( $action, $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'bha_' . $action ), $args ), admin_url( 'admin-post.php' ) ), 'bha_' . $action );
	}

	private static $labels = array(
		'draft'      => 'Brouillon',
		'published'  => 'En vente',
		'closed'     => 'Ventes fermées',
		'pending'    => 'En attente de paiement',
		'paid'       => 'Payée',
		'expired'    => 'Expirée',
		'cancelled'  => 'Annulée',
		'refunded'   => 'Remboursé',
		'held'       => 'Réservé (non payé)',
		'valid'      => 'Valide',
		'used'       => 'Scanné',
		'conflict'   => 'Conflit',
		'online'     => 'En ligne',
		'invitation' => 'Invitation',
		'manual'     => 'Vente hors ligne',
	);

	private static function badge( $status ) {
		return '<span class="bha-badge bha-badge-' . esc_attr( $status ) . '">' . esc_html( self::$labels[ $status ] ?? $status ) . '</span>';
	}

	private static function event_select( $name, $current, $all_option = '' ) {
		$h = '<select name="' . esc_attr( $name ) . '" id="' . esc_attr( 'bha-' . $name ) . '">';
		if ( $all_option ) {
			$h .= '<option value="0">' . esc_html( $all_option ) . '</option>';
		}
		foreach ( BHA_DB::get_events() as $e ) {
			$h .= '<option value="' . (int) $e->id . '"' . selected( (int) $current, (int) $e->id, false ) . '>' . esc_html( $e->title . ' — ' . mysql2date( 'd/m/Y', $e->starts_at ) ) . '</option>';
		}
		return $h . '</select>';
	}

	private static function default_event_id() {
		$today = gmdate( 'Y-m-d 00:00:00', current_time( 'timestamp' ) );
		$all   = BHA_DB::get_events();
		foreach ( $all as $e ) {
			if ( $e->starts_at >= $today ) {
				return (int) $e->id;
			}
		}
		return $all ? (int) end( $all )->id : 0;
	}

	/* =================== Événements =================== */

	public static function page_events() {
		self::check();
		$events = BHA_DB::get_events();
		echo '<div class="wrap bha-admin"><h1 class="wp-heading-inline">Événements</h1> <a class="page-title-action" href="' . esc_url( admin_url( 'admin.php?page=bha-event-edit' ) ) . '">Ajouter</a><hr class="wp-header-end">';
		self::notice();
		if ( ! BHA_HelloAsso::is_configured() ) {
			echo '<div class="notice notice-warning"><p>HelloAsso n\'est pas encore configuré. <a href="' . esc_url( admin_url( 'admin.php?page=bha-settings' ) ) . '">Ouvrir les réglages</a></p></div>';
		}
		echo '<p>Pour afficher la billetterie sur une page, ajoutez le shortcode <code>[billetterie]</code> (tous les événements en vente) ou <code>[billetterie id="X"]</code> (un seul événement).</p>';
		echo '<table class="widefat striped"><thead><tr><th>Événement</th><th>Date</th><th>Statut</th><th>Billets vendus</th><th>Invitations</th><th>Entrés</th><th>Recettes</th><th>Shortcode</th><th></th></tr></thead><tbody>';
		if ( ! $events ) {
			echo '<tr><td colspan="9">Aucun événement. Commencez par en créer un.</td></tr>';
		}
		foreach ( $events as $e ) {
			$e->layout_data = BHA_DB::decode_layout( $e->layout );
			$s              = BHA_DB::event_stats( $e->id );
			$status         = $e->status;
			if ( 'published' === $status && ! BHA_DB::sales_open( $e ) ) {
				$status = 'closed';
			}
			printf(
				'<tr><td><strong><a href="%s">%s</a></strong></td><td>%s</td><td>%s</td><td>%d / %d</td><td>%d</td><td>%d</td><td>%s</td><td><code>[billetterie id="%d"]</code></td><td class="bha-actions"><a href="%s">Dupliquer</a> · <a href="%s">Commandes</a> · <a href="%s">Invitations</a> · <a href="%s">Export CSV</a> · <a href="%s">Scanner</a></td></tr>',
				esc_url( admin_url( 'admin.php?page=bha-event-edit&id=' . $e->id ) ),
				esc_html( $e->title ),
				esc_html( mysql2date( 'd/m/Y H:i', $e->starts_at ) ),
				self::badge( $status ), // phpcs:ignore
				(int) $s['sold'] - (int) $s['invitations'],
				(int) BHA_DB::capacity( $e ),
				(int) $s['invitations'],
				(int) $s['used'],
				esc_html( BHA_DB::money( $s['revenue'] ) ),
				(int) $e->id,
				esc_url( admin_url( 'admin.php?page=bha-event-edit&copy=' . $e->id ) ),
				esc_url( admin_url( 'admin.php?page=bha-orders&event=' . $e->id ) ),
				esc_url( admin_url( 'admin.php?page=bha-invite&event=' . $e->id ) ),
				esc_url( self::post_url( 'export', array( 'event' => $e->id ) ) ),
				esc_url( admin_url( 'admin.php?page=bha-scanner&event=' . $e->id ) )
			);
		}
		echo '</tbody></table></div>';
	}

	public static function page_event_edit() {
		self::check();
		$id    = (int) ( $_GET['id'] ?? 0 );
		$event = $id ? BHA_DB::get_event( $id ) : null;
		// Duplication : le formulaire « Nouvel événement » rempli avec l'original. Rien n'est créé avant
		// « Enregistrer » ; la date (obligatoire) et la clôture sont à ressaisir.
		$copy  = ! $event && ! empty( $_GET['copy'] ) ? BHA_DB::get_event( (int) $_GET['copy'] ) : null;
		if ( $copy ) {
			$event               = clone $copy;
			$event->id           = 0;
			$event->status       = 'draft';
			$event->starts_at    = '';
			$event->sales_end_at = null;
			// Les comptes à qui les entrées sont réservées ne sont pas copiés : à choisir pour chaque événement.
			foreach ( $event->entrances_data as $k => $x ) {
				$event->entrances_data[ $k ]['users'] = array();
			}
		} elseif ( ! $event ) {
			$event              = (object) array(
				'id'            => 0,
				'title'         => '',
				'starts_at'     => gmdate( 'Y-m-d 20:30:00', current_time( 'timestamp' ) + 30 * DAY_IN_SECONDS ),
				'sales_end_at'  => null,
				'venue'         => '',
				'description'   => '',
				'status'        => 'draft',
				'max_per_order' => 10,
				'seat_mode'     => 'both',
				'layout'        => wp_json_encode( BHA_DB::default_layout() ),
				'ticket'        => '',
			);
			$event->ticket_data = BHA_DB::ticket_template( $event );
		}
		$tpl  = $event->ticket_data;
		$sold = $event->id ? BHA_DB::event_stats( $event->id ) : null;
		$dt   = function ( $v ) {
			return $v ? str_replace( ' ', 'T', substr( $v, 0, 16 ) ) : '';
		};
		$tf   = function ( $key, $label, $ph = '', $help = '' ) use ( $tpl ) {
			printf(
				'<tr><th><label for="bha-t-%1$s">%2$s</label></th><td><input id="bha-t-%1$s" class="regular-text" name="ticket[%1$s]" value="%3$s" placeholder="%4$s">%5$s</td></tr>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $tpl[ $key ] ),
				esc_attr( $ph ),
				$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
			);
		};
		?>
		<div class="wrap bha-admin">
			<h1><?php echo $event->id ? 'Modifier l\'événement' : 'Nouvel événement'; ?></h1>
			<?php self::notice(); ?>
			<?php if ( $copy ) : ?>
				<div class="notice notice-info"><p><strong>Copie de « <?php echo esc_html( $copy->title ); ?> »</strong> du <?php echo esc_html( mysql2date( 'd/m/Y à H:i', $copy->starts_at ) ); ?><?php echo $copy->sales_end_at ? esc_html( ' (clôture des ventes le ' . mysql2date( 'd/m/Y à H:i', $copy->sales_end_at ) . ')' ) : ''; ?>. Elle n'existe pas tant que vous n'avez pas cliqué sur « Enregistrer l'événement ».</p>
				<p>À saisir : la date, et la clôture des ventes si besoin. À relire : la description et les textes du billet (dates, horaires), les places bloquées. Les commandes, les invitations, les codes promo et les contrôleurs des entrées ne sont pas copiés.</p></div>
			<?php endif; ?>
			<?php if ( $sold && ( $sold['sold'] + $sold['held'] ) > 0 ) : ?>
				<div class="notice notice-warning"><p><strong><?php echo (int) $sold['sold']; ?> billet(s) déjà émis.</strong> Évitez de renommer des rangs ou de renuméroter des places déjà vendues : les billets garderaient l'ancien numéro.</p></div>
			<?php endif; ?>
			<nav class="bha-tabs"><a href="#bha-sec-info">Informations</a><a href="#bha-sec-sale">Vente</a><a href="#bha-sec-plan">Plan de salle</a><a href="#bha-sec-entrances">Entrées</a><a href="#bha-sec-ticket">Billet PDF</a><?php if ( $event->id ) : ?><a href="#bha-sec-labels">Étiquettes</a><?php endif; ?></nav>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="bha-event-form">
				<input type="hidden" name="action" value="bha_save_event">
				<input type="hidden" name="id" value="<?php echo (int) $event->id; ?>">
				<?php wp_nonce_field( 'bha_save_event' ); ?>

				<h2 id="bha-sec-info">Informations</h2>
				<table class="form-table">
					<tr><th><label for="bha-title">Titre</label></th><td><input id="bha-title" name="title" class="regular-text" required value="<?php echo esc_attr( $event->title ); ?>"></td></tr>
					<tr><th><label for="bha-date">Date et heure</label></th><td><input id="bha-date" type="datetime-local" name="starts_at" required value="<?php echo esc_attr( $dt( $event->starts_at ) ); ?>"></td></tr>
					<tr><th><label for="bha-venue">Lieu</label></th><td><input id="bha-venue" name="venue" class="regular-text" value="<?php echo esc_attr( $event->venue ); ?>"></td></tr>
					<tr><th><label for="bha-desc">Description</label></th><td><textarea id="bha-desc" name="description" rows="3" class="large-text"><?php echo esc_textarea( $event->description ); ?></textarea></td></tr>
				</table>

				<h2 id="bha-sec-sale">Vente</h2>
				<table class="form-table">
					<tr><th><label for="bha-status">Statut</label></th><td>
						<select id="bha-status" name="status">
							<?php foreach ( array( 'draft', 'published', 'closed' ) as $st ) : ?>
								<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $event->status, $st ); ?>><?php echo esc_html( self::$labels[ $st ] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td></tr>
					<tr><th><label for="bha-end">Clôture automatique des ventes</label></th><td><input id="bha-end" type="datetime-local" name="sales_end_at" value="<?php echo esc_attr( $dt( $event->sales_end_at ) ); ?>"><p class="description">Après cette date, la vente en ligne se ferme toute seule. Laisser vide = fermeture au début de l'événement. Les invitations restent possibles.</p></td></tr>
					<tr><th><label for="bha-seatmode">Choix des places</label></th><td>
						<select id="bha-seatmode" name="seat_mode">
							<?php foreach ( array( 'both' => 'L\'acheteur choisit : sur le plan OU placement automatique', 'plan' => 'Uniquement sur le plan', 'auto' => 'Uniquement en placement automatique (le site attribue les places)' ) as $k => $label ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $event->seat_mode ?? 'both', $k ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">Placement automatique : le site place les spectateurs côte à côte, en comblant d'abord les trous et sans laisser de place isolée, au plus près de la scène.</p>
					</td></tr>
					<tr><th><label for="bha-max">Billets max. par commande</label></th><td><input id="bha-max" type="number" min="1" max="50" name="max_per_order" value="<?php echo (int) $event->max_per_order; ?>"></td></tr>
				</table>

				<h2 id="bha-sec-plan">Plan de salle</h2>
				<h3>1. Zones et tarifs</h3>
				<p class="description">Une zone = un emplacement avec sa couleur (Tribune, Fosse, Carré VIP…). Chaque zone peut avoir plusieurs tarifs (Adulte, Enfant…) : l'acheteur choisit le tarif pour chaque billet.</p>
				<div id="bha-zones" class="bha-zones"></div>
				<p><button type="button" class="button" id="bha-add-zone">+ Ajouter une zone</button></p>

				<h3>2. Disposition</h3>
				<p class="bha-toolbar">
					<button type="button" class="button" id="bha-add-seats">+ Bloc de sièges</button>
					<button type="button" class="button" id="bha-add-gradin">+ Gradin</button>
					<button type="button" class="button" id="bha-add-free">+ Zone en placement libre</button>
					<button type="button" class="button" id="bha-add-tables">+ Tables (formule repas)</button>
				</p>
				<p class="description">Faites glisser un bloc par son titre (ou la scène) pour le placer. Choisissez un outil puis cliquez ou cliquez-glissez sur les cases : une zone pose des sièges, « Vide » crée une allée, « Bloquer » retire des places de la vente en ligne (elles restent disponibles pour les invitations et pourront être débloquées plus tard), « Numéro personnalisé » change le numéro d'une place. Cliquez sur la lettre d'un rang pour le renommer.</p>
				<div id="bha-brushes" class="bha-brushes"></div>
				<div class="bha-editor-layout">
					<div class="bha-canvas-wrap"><div id="bha-canvas" class="bha-canvas"></div></div>
					<aside id="bha-props" class="bha-props"></aside>
				</div>
				<p id="bha-capacity" class="bha-capacity"></p>
				<div id="bha-validation" class="bha-validation" hidden></div>
				<?php // Toujours le plan normalisé (les plans de la version 1 sont convertis au format actuel). ?>
				<input type="hidden" name="layout" id="bha-layout" value="<?php echo esc_attr( wp_json_encode( BHA_DB::decode_layout( $event->layout ) ) ); ?>">

				<h2 id="bha-sec-entrances">Entrées (contrôle par secteur)</h2>
				<p class="description">Facultatif. Chaque téléphone de contrôle choisit son entrée dans l'application de scan. Un billet d'un autre secteur affiche « MAUVAISE ENTRÉE » avec l'entrée à indiquer, <strong>sans être consommé</strong> (la personne pourra entrer par la bonne porte).
					<strong>Bloquant</strong> : refus. <strong>Avertissement</strong> : le contrôleur peut valider quand même (passage tracé). Les secteurs correspondent aux blocs du plan <em>enregistré</em>.</p>
				<p class="description"><strong>Contrôleurs</strong> : facultatif. Les comptes choisis scannent à cette entrée seulement, sans avoir besoin d'un autre droit, jusqu'à 2 jours après l'événement (pas en brouillon). Ils ouvrent <a href="<?php echo esc_url( BHA_App::url( 'app' ) ); ?>" target="_blank"><?php echo esc_html( BHA_App::url( 'app' ) ); ?></a> et voient la liste des billets. <strong>Dès qu'une entrée existe, un contrôleur sans entrée attribuée ne peut pas scanner</strong> ; une entrée sans contrôleur n'est tenue que par les gestionnaires, qui gardent toutes les entrées.</p>
				<datalist id="bha-users">
					<?php foreach ( get_users( array( 'fields' => array( 'ID', 'display_name', 'user_login' ), 'orderby' => 'display_name' ) ) as $u ) : ?>
						<option data-id="<?php echo (int) $u->ID; ?>" value="<?php echo esc_attr( $u->display_name . ' (' . $u->user_login . ')' ); ?>"></option>
					<?php endforeach; ?>
				</datalist>
				<?php
				$secs_list = BHA_DB::decode_layout( $event->layout )['sections'];
				$ents      = $event->entrances_data ?? array();
				$row_html  = function ( $i, $e ) use ( $secs_list ) {
					$e = wp_parse_args( $e, array( 'id' => '', 'name' => '', 'all' => false, 'sections' => array(), 'mode' => 'block', 'users' => array() ) );
					ob_start();
					?>
					<div class="bha-entrance">
						<input type="hidden" name="entrances[<?php echo esc_attr( $i ); ?>][id]" value="<?php echo esc_attr( $e['id'] ); ?>">
						<input type="text" class="regular-text" name="entrances[<?php echo esc_attr( $i ); ?>][name]" value="<?php echo esc_attr( $e['name'] ); ?>" placeholder="Nom (ex. Porte Parterre)">
						<label class="bha-ent-all"><input type="checkbox" name="entrances[<?php echo esc_attr( $i ); ?>][all]" value="1" <?php checked( ! empty( $e['all'] ) && ! $e['sections'] ); ?>> Toutes zones</label>
						<span class="bha-ent-secs">
							<?php foreach ( $secs_list as $sec ) : ?>
								<label><input type="checkbox" name="entrances[<?php echo esc_attr( $i ); ?>][sections][]" value="<?php echo esc_attr( $sec['id'] ); ?>" <?php checked( in_array( $sec['id'], (array) $e['sections'], true ) ); ?>> <?php echo esc_html( $sec['name'] ? $sec['name'] : $sec['id'] ); ?></label>
							<?php endforeach; ?>
						</span>
						<select name="entrances[<?php echo esc_attr( $i ); ?>][mode]">
							<option value="block" <?php selected( $e['mode'], 'block' ); ?>>Bloquant</option>
							<option value="warn" <?php selected( $e['mode'], 'warn' ); ?>>Avertissement</option>
						</select>
						<button type="button" class="button-link-delete bha-ent-del" title="Supprimer cette entrée">×</button>
						<div class="bha-ent-users" data-name="entrances[<?php echo esc_attr( $i ); ?>][users][]"><strong>Contrôleurs :</strong>
							<?php
							foreach ( (array) $e['users'] as $uid ) :
								$u = get_userdata( $uid );
								if ( ! $u ) {
									continue;
								}
								?>
								<span class="bha-chip"><?php echo esc_html( $u->display_name . ' (' . $u->user_login . ')' ); ?><input type="hidden" name="entrances[<?php echo esc_attr( $i ); ?>][users][]" value="<?php echo (int) $uid; ?>"><button type="button" title="Retirer">×</button></span>
							<?php endforeach; ?>
							<input type="text" list="bha-users" placeholder="Ajouter un compte…" autocomplete="off">
						</div>
					</div>
					<?php
					return ob_get_clean();
				};
				?>
				<div id="bha-entrances">
					<?php foreach ( $ents as $i => $e ) { echo $row_html( $i, $e ); } // phpcs:ignore ?>
				</div>
				<p><button type="button" class="button" id="bha-add-entrance">+ Ajouter une entrée</button></p>
				<template id="bha-entrance-tpl"><?php echo $row_html( '__i__', array() ); // phpcs:ignore ?></template>
				<script>
				(function () {
					var box = document.getElementById('bha-entrances'), tpl = document.getElementById('bha-entrance-tpl'), n = 1000;
					document.getElementById('bha-add-entrance').addEventListener('click', function () {
						box.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, String(n++)));
					});
					box.addEventListener('click', function (e) {
						if (e.target.classList.contains('bha-ent-del')) e.target.closest('.bha-entrance').remove();
						if (e.target.closest('.bha-chip button')) e.target.closest('.bha-chip').remove();
					});
					// Contrôleurs : un compte choisi dans la liste devient une étiquette.
					function addUser(inp) {
						var opt = Array.prototype.filter.call(document.getElementById('bha-users').options, function (o) { return o.value === inp.value; })[0];
						if (!opt) return;
						var w = inp.parentNode, id = opt.getAttribute('data-id');
						inp.value = '';
						if (w.querySelector('input[type=hidden][value="' + id + '"]')) return;
						var s = document.createElement('span'); s.className = 'bha-chip'; s.textContent = opt.value;
						var hid = document.createElement('input'); hid.type = 'hidden'; hid.name = w.getAttribute('data-name'); hid.value = id;
						var b = document.createElement('button'); b.type = 'button'; b.title = 'Retirer'; b.textContent = '×';
						s.appendChild(hid); s.appendChild(b); w.insertBefore(s, inp);
					}
					box.addEventListener('input', function (e) { if (e.target.getAttribute('list') === 'bha-users') addUser(e.target); });
					box.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.getAttribute('list') === 'bha-users') { e.preventDefault(); addUser(e.target); } });
					// « Toutes zones » et secteurs s'excluent.
					box.addEventListener('change', function (e) {
						var row = e.target.closest('.bha-entrance'); if (!row) return;
						if (e.target.closest('.bha-ent-all') && e.target.checked) row.querySelectorAll('.bha-ent-secs input').forEach(function (c) { c.checked = false; });
						if (e.target.closest('.bha-ent-secs') && e.target.checked) row.querySelector('.bha-ent-all input').checked = false;
					});
				})();
				</script>

				<h2 id="bha-sec-ticket">Billet PDF</h2>
				<p class="description">Textes imprimés sur le billet. Les couleurs et les coordonnées de l'association se règlent dans <a href="<?php echo esc_url( admin_url( 'admin.php?page=bha-settings' ) ); ?>">Réglages</a>.
				<?php if ( $event->id ) : ?>
					<a class="button" target="_blank" href="<?php echo esc_url( self::post_url( 'preview', array( 'event' => $event->id ) ) ); ?>">Aperçu du billet (PDF)</a> <em>(enregistrez d'abord vos modifications)</em>
				<?php endif; ?>
				</p>
				<table class="form-table">
					<?php
					$tf( 'presents', 'Ligne du haut', 'TAEKWONDO CLAIRA PRÉSENTE' );
					$tf( 'title_main', 'Grand titre', 'GALA', 'En très gros caractères. Vide = titre de l\'événement.' );
					$tf( 'title_sub', 'Sous-titre', 'des Arts-Martiaux' );
					$tf( 'tagline', 'Accroche', 'Taekwondo • Boxe • Judo • Karaté • Kung-fu' );
					$tf( 'venue_name', 'Lieu (ligne 1)', 'Salle Polyvalente' );
					$tf( 'venue_detail', 'Lieu (ligne 2)', '66530 Claira' );
					$tf( 'hours_1', 'Horaires (ligne 1)', 'Portes 18h', 'Vide = heure de l\'événement.' );
					$tf( 'hours_2', 'Horaires (ligne 2)', 'Spectacle 19h' );
					?>
					<?php for ( $i = 0; $i < 3; $i++ ) : ?>
						<tr><th>Encadré « Informations pratiques » <?php echo (int) $i + 1; ?></th><td>
							<input class="regular-text" name="ticket[info][<?php echo (int) $i; ?>][title]" value="<?php echo esc_attr( $tpl['info'][ $i ]['title'] ); ?>" placeholder="Titre">
							<textarea class="large-text" rows="5" name="ticket[info][<?php echo (int) $i; ?>][text]" placeholder="Texte (un retour à la ligne = une ligne)"><?php echo esc_textarea( $tpl['info'][ $i ]['text'] ); ?></textarea>
						</td></tr>
					<?php endfor; ?>
					<?php
					$tf( 'notice_title', 'Encadré du bas (titre)' );
					$tf( 'notice_text', 'Encadré du bas (texte)' );
					?>
				</table>
				<?php submit_button( 'Enregistrer l\'événement' ); ?>
			</form>

			<?php if ( $event->id ) : ?>
				<h2 id="bha-sec-labels">Étiquettes de sièges (A4)</h2>
				<p class="description">PDF à imprimer et coller sur chaque siège : rang et numéro de place, sans nom de spectateur.</p>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" target="_blank" class="bha-inline-form">
					<input type="hidden" name="action" value="bha_labels">
					<input type="hidden" name="event" value="<?php echo (int) $event->id; ?>">
					<?php wp_nonce_field( 'bha_labels', '_wpnonce', false ); ?>
					<label>Étiquettes par page
						<select name="per">
							<?php foreach ( array_keys( BHA_Labels::grids() ) as $n ) : ?>
								<option value="<?php echo (int) $n; ?>" <?php selected( 8, $n ); ?>><?php echo (int) $n; ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label>Bloc
						<select name="section"><option value="">Tous les blocs</option>
							<?php foreach ( $event->layout_data['sections'] as $sec ) : ?>
								<?php if ( 'seats' === $sec['type'] ) : ?>
									<option value="<?php echo esc_attr( $sec['id'] ); ?>"><?php echo esc_html( $sec['name'] ); ?></option>
								<?php endif; ?>
							<?php endforeach; ?>
						</select>
					</label>
					<button class="button button-primary">Générer les étiquettes</button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function post_save_event() {
		self::check();
		check_admin_referer( 'bha_save_event' );
		$id     = (int) ( $_POST['id'] ?? 0 );
		$status = sanitize_key( $_POST['status'] ?? 'draft' );
		$parse  = function ( $v ) {
			$v = str_replace( 'T', ' ', sanitize_text_field( wp_unslash( $v ) ) );
			return preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $v ) ? $v . ':00' : null;
		};
		$start  = $parse( $_POST['starts_at'] ?? '' );
		if ( ! $start ) {
			self::back( admin_url( 'admin.php?page=bha-event-edit&id=' . $id ), 'Date invalide.', 'error' );
		}
		list( $layout, $errors ) = BHA_DB::sanitize_layout( wp_unslash( $_POST['layout'] ?? '' ) );
		$data = array(
			'title'         => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
			'starts_at'     => $start,
			'sales_end_at'  => $parse( $_POST['sales_end_at'] ?? '' ),
			'venue'         => sanitize_text_field( wp_unslash( $_POST['venue'] ?? '' ) ),
			'description'   => wp_kses_post( wp_unslash( $_POST['description'] ?? '' ) ),
			'status'        => in_array( $status, array( 'draft', 'published', 'closed' ), true ) ? $status : 'draft',
			'max_per_order' => max( 1, min( 50, (int) ( $_POST['max_per_order'] ?? 10 ) ) ),
			'seat_mode'     => in_array( $_POST['seat_mode'] ?? '', array( 'both', 'plan', 'auto' ), true ) ? sanitize_key( $_POST['seat_mode'] ) : 'both',
			'ticket'        => BHA_DB::sanitize_ticket( wp_unslash( (array) ( $_POST['ticket'] ?? array() ) ) ),
			'entrances'     => BHA_DB::sanitize_entrances( wp_unslash( (array) ( $_POST['entrances'] ?? array() ) ), BHA_DB::decode_layout( $layout ) ),
		);
		if ( ! $errors ) {
			$data['layout'] = $layout;
		}
		$id = BHA_DB::save_event( $data, $id );
		BHA_Gates::rebuild();
		if ( $errors ) {
			self::back( admin_url( 'admin.php?page=bha-event-edit&id=' . $id ), 'Événement enregistré, SAUF le plan : ' . implode( ' ', $errors ), 'error' );
		}
		self::back( admin_url( 'admin.php?page=bha-event-edit&id=' . $id ), 'Événement enregistré.' );
	}

	public static function post_preview() {
		self::check();
		check_admin_referer( 'bha_preview' );
		$event = BHA_DB::get_event( (int) ( $_GET['event'] ?? 0 ) );
		if ( ! $event ) {
			wp_die( 'Événement introuvable.' );
		}
		BHA_Frontend::send_pdf( BHA_PDF::preview( $event ), 'apercu-billet.pdf' );
	}

	public static function post_labels() {
		self::check();
		check_admin_referer( 'bha_labels' );
		$event = BHA_DB::get_event( (int) ( $_GET['event'] ?? 0 ) );
		if ( ! $event ) {
			wp_die( 'Événement introuvable.' );
		}
		$pdf = BHA_Labels::render( $event, (int) ( $_GET['per'] ?? 8 ), sanitize_key( $_GET['section'] ?? '' ) );
		BHA_Frontend::send_pdf( $pdf, 'etiquettes-' . sanitize_title( $event->title ) . '.pdf' );
	}

	/* =================== Commandes =================== */

	public static function page_orders() {
		self::check();
		global $wpdb;
		$ot = BHA_DB::t( 'orders' );

		if ( ! empty( $_GET['order'] ) ) {
			self::page_order_detail( (int) $_GET['order'] );
			return;
		}

		$event_id = (int) ( $_GET['event'] ?? 0 );
		$status   = sanitize_key( $_GET['status'] ?? 'paid' );
		$kind     = sanitize_key( $_GET['kind'] ?? '' );
		$q        = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
		$paged    = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
		$per      = 50;

		$where = array( '1=1' );
		$args  = array();
		if ( $event_id ) {
			$where[] = 'o.event_id = %d';
			$args[]  = $event_id;
		}
		if ( 'all' !== $status ) {
			$where[] = 'o.status = %s';
			$args[]  = $status;
		}
		if ( $kind ) {
			$where[] = 'o.kind = %s';
			$args[]  = $kind;
		}
		if ( '' !== $q ) {
			$like    = '%' . $wpdb->esc_like( $q ) . '%';
			$where[] = '(o.email LIKE %s OR o.last_name LIKE %s OR o.first_name LIKE %s OR o.id = %d OR o.id IN (SELECT order_id FROM ' . BHA_DB::t( 'tickets' ) . ' WHERE attendee_last LIKE %s OR attendee_first LIKE %s))';
			array_push( $args, $like, $like, $like, (int) $q, $like, $like );
		}
		$w      = implode( ' AND ', $where );
		$total  = (int) $wpdb->get_var( $args ? $wpdb->prepare( "SELECT COUNT(*) FROM $ot o WHERE $w", $args ) : "SELECT COUNT(*) FROM $ot o WHERE $w" );
		$orders = $wpdb->get_results( $wpdb->prepare( "SELECT o.* FROM $ot o WHERE $w ORDER BY o.id DESC LIMIT %d OFFSET %d", array_merge( $args, array( $per, ( $paged - 1 ) * $per ) ) ) );
		$titles = wp_list_pluck( BHA_DB::get_events(), 'title', 'id' );
		?>
		<div class="wrap bha-admin">
			<h1 class="wp-heading-inline">Commandes</h1> <a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=bha-invite&event=' . $event_id ) ); ?>">Créer une invitation</a><hr class="wp-header-end">
			<?php self::notice(); ?>
			<form method="get" class="bha-filters">
				<input type="hidden" name="page" value="bha-orders">
				<?php echo self::event_select( 'event', $event_id, 'Tous les événements' ); // phpcs:ignore ?>
				<select name="status">
					<?php foreach ( array( 'paid', 'refunded', 'pending', 'expired', 'cancelled', 'all' ) as $st ) : ?>
						<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $status, $st ); ?>><?php echo esc_html( 'all' === $st ? 'Tous statuts' : self::$labels[ $st ] ); ?></option>
					<?php endforeach; ?>
				</select>
				<select name="kind">
					<option value="">Tous types</option>
					<?php foreach ( array( 'online', 'invitation', 'manual' ) as $k ) : ?>
						<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $kind, $k ); ?>><?php echo esc_html( self::$labels[ $k ] ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="Nom, e-mail ou n°">
				<button class="button">Filtrer</button>
				<?php if ( $event_id ) : ?>
					<a class="button" href="<?php echo esc_url( self::post_url( 'export', array( 'event' => $event_id ) ) ); ?>">Exporter la liste des participants (CSV)</a>
				<?php endif; ?>
			</form>
			<table class="widefat striped">
				<thead><tr><th>N°</th><th>Date</th><th>Type</th><th>Événement</th><th>Acheteur</th><th>Billets</th><th>Montant</th><th>Statut</th></tr></thead>
				<tbody>
				<?php if ( ! $orders ) : ?>
					<tr><td colspan="8">Aucune commande.</td></tr>
				<?php endif; ?>
				<?php foreach ( $orders as $o ) : ?>
					<?php $n = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . BHA_DB::t( 'tickets' ) . ' WHERE order_id = %d', $o->id ) ); ?>
					<tr>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=bha-orders&order=' . $o->id ) ); ?>"><strong>#<?php echo (int) $o->id; ?></strong></a></td>
						<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $o->created_at ) ); ?></td>
						<td><?php echo self::badge( $o->kind ); // phpcs:ignore ?><?php echo $o->payment ? '<br><small>' . esc_html( BHA_Orders::PAYMENTS[ $o->payment ] ?? $o->payment ) . '</small>' : ''; ?></td>
						<td><?php echo esc_html( $titles[ $o->event_id ] ?? '—' ); ?></td>
						<td><?php echo esc_html( $o->first_name . ' ' . $o->last_name ); ?><br><small><?php echo esc_html( $o->email . ( $o->phone ? ' · ' . $o->phone : '' ) ); ?></small></td>
						<td><?php echo (int) $n; ?></td>
						<td><?php echo esc_html( BHA_DB::money( $o->total_cents ) ); ?><?php echo $o->promo_code ? '<br><small>code ' . esc_html( $o->promo_code ) . '</small>' : ''; ?></td>
						<td><?php echo self::badge( $o->status ); // phpcs:ignore ?><?php echo $o->note && false !== strpos( $o->note, 'ATTENTION' ) ? ' ⚠️' : ''; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php
			$pages = (int) ceil( $total / $per );
			if ( $pages > 1 ) {
				echo '<p class="bha-pages">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) . '</p>'; // phpcs:ignore
			}
			?>
		</div>
		<?php
	}

	private static function page_order_detail( $id ) {
		$o = BHA_DB::get_order( $id );
		if ( ! $o ) {
			echo '<div class="wrap"><p>Commande introuvable.</p></div>';
			return;
		}
		$e       = BHA_DB::get_event( $o->event_id );
		$tickets = BHA_DB::order_tickets( $o->id );
		$act     = function ( $do, $label, $extra = array(), $confirm = '' ) use ( $o ) {
			$url = self::post_url( 'order_action', array_merge( array( 'do' => $do, 'order' => $o->id ), $extra ) );
			return '<a class="button" href="' . esc_url( $url ) . '"' . ( $confirm ? ' onclick="return confirm(\'' . esc_js( $confirm ) . '\')"' : '' ) . '>' . esc_html( $label ) . '</a>';
		};
		?>
		<div class="wrap bha-admin">
			<h1>Commande #<?php echo (int) $o->id; ?> <?php echo self::badge( $o->status ) . ' ' . self::badge( $o->kind ); // phpcs:ignore ?></h1>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=bha-orders&event=' . $o->event_id ) ); ?>">← Retour aux commandes</a></p>
			<?php self::notice(); ?>
			<?php if ( $o->note ) : ?>
				<div class="notice notice-<?php echo false !== strpos( $o->note, 'ATTENTION' ) ? 'error' : 'info'; ?>"><p><?php echo esc_html( $o->note ); ?></p></div>
			<?php endif; ?>
			<table class="form-table bha-detail">
				<tr><th>Événement</th><td><?php echo esc_html( $e ? $e->title . ' — ' . BHA_DB::format_date( $e->starts_at ) : '—' ); ?></td></tr>
				<tr><th><?php echo 'invitation' === $o->kind ? 'Destinataire' : 'Acheteur'; ?></th><td><?php echo esc_html( $o->first_name . ' ' . $o->last_name ); ?> — <a href="mailto:<?php echo esc_attr( $o->email ); ?>"><?php echo esc_html( $o->email ); ?></a> <?php echo esc_html( $o->phone ); ?></td></tr>
				<tr><th>Montant</th><td>
					Billets <?php echo esc_html( BHA_DB::money( $o->subtotal_cents ) ); ?>
					<?php if ( $o->discount_cents ) : ?> · Remise<?php echo $o->promo_code ? ' (code ' . esc_html( $o->promo_code ) . ')' : ''; ?> −<?php echo esc_html( BHA_DB::money( $o->discount_cents ) ); ?><?php endif; ?>
					<?php if ( $o->fees_cents ) : ?> · Frais <?php echo esc_html( BHA_DB::money( $o->fees_cents ) ); ?><?php endif; ?>
					· <strong>Total <?php echo esc_html( BHA_DB::money( $o->total_cents ) ); ?></strong>
					<?php if ( (int) $o->refunded_cents ) : ?> · Remboursé −<?php echo esc_html( BHA_DB::money( $o->refunded_cents ) ); ?><?php endif; ?>
				</td></tr>
				<?php if ( 'invitation' === $o->kind && $e && $e->entrances_data ) : ?>
					<tr><th><label for="bha-gate">Porte d'accès</label></th><td>
						<form method="get" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="bha_order_action"><input type="hidden" name="do" value="gate"><input type="hidden" name="order" value="<?php echo (int) $o->id; ?>">
							<?php wp_nonce_field( 'bha_order_action', '_wpnonce', false ); ?>
							<select id="bha-gate" name="entrance"><option value="">Selon la place</option>
								<?php foreach ( $e->entrances_data as $x ) : ?><option value="<?php echo esc_attr( $x['id'] ); ?>" <?php selected( $o->entrance, $x['id'] ); ?>><?php echo esc_html( $x['name'] ); ?></option><?php endforeach; ?>
							</select> <button class="button">Enregistrer la porte</button>
						</form></td></tr>
				<?php endif; ?>
				<?php if ( 'manual' === $o->kind ) : ?><tr><th>Nature du paiement</th><td><?php echo esc_html( BHA_Orders::PAYMENTS[ $o->payment ] ?? 'non renseignée' ); ?></td></tr><?php endif; ?>
				<?php if ( $o->message ) : ?><tr><th>Message</th><td><?php echo nl2br( esc_html( $o->message ) ); ?></td></tr><?php endif; ?>
				<tr><th>Créée le</th><td><?php echo esc_html( mysql2date( 'd/m/Y H:i:s', $o->created_at ) ); ?></td></tr>
				<?php if ( ! empty( $o->terms_at ) ) : ?><tr><th>CGV acceptées le</th><td><?php echo esc_html( mysql2date( 'd/m/Y H:i:s', $o->terms_at ) ); ?></td></tr><?php endif; ?>
				<tr><th>Payée / validée le</th><td><?php echo $o->paid_at ? esc_html( mysql2date( 'd/m/Y H:i:s', $o->paid_at ) ) : '—'; ?></td></tr>
				<?php if ( 'online' === $o->kind ) : ?><tr><th>HelloAsso</th><td>Intention <?php echo esc_html( $o->checkout_intent_id ?: '—' ); ?> · Commande <?php echo esc_html( $o->ha_order_id ?: '—' ); ?></td></tr><?php endif; ?>
				<tr><th>Billets envoyés</th><td><?php echo $o->mailed_at ? esc_html( mysql2date( 'd/m/Y H:i', $o->mailed_at ) ) : 'non'; ?></td></tr>
			</table>
			<p>
				<?php if ( 'paid' === $o->status ) : ?>
					<a class="button button-primary" target="_blank" href="<?php echo esc_url( BHA_Frontend::pdf_url( $o ) ); ?>">Voir les billets (PDF)</a>
					<?php echo $act( 'resend', 'Renvoyer les billets par e-mail' ); // phpcs:ignore ?>
					<?php if ( $o->checkout_intent_id ) { echo $act( 'refund_check', 'Vérifier les remboursements chez HelloAsso' ); } // phpcs:ignore ?>
				<?php elseif ( $o->checkout_intent_id && 'refunded' !== $o->status ) : ?>
					<?php echo $act( 'verify', 'Vérifier le paiement auprès d\'HelloAsso' ); // phpcs:ignore ?>
				<?php endif; ?>
			</p>
			<h2>Billets</h2>
			<table class="widefat striped">
				<thead><tr><th>N°</th><th>Participant</th><th>Placement</th><th>Tarif</th><th>Prix</th><th>Statut</th><th>Scanné</th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $tickets as $t ) : ?>
					<tr>
						<td><?php echo esc_html( str_pad( (string) $t->id, 6, '0', STR_PAD_LEFT ) ); ?></td>
						<td><?php echo esc_html( BHA_DB::attendee( $t, $o ) ); ?></td>
						<td><?php echo esc_html( BHA_DB::where( $t ) ); ?></td>
						<td><?php echo esc_html( $t->category . ' – ' . $t->price_name ); ?></td>
						<td><?php echo esc_html( BHA_DB::money( $t->price_cents ) ); ?></td>
						<td><?php echo self::badge( $t->status ); // phpcs:ignore ?><?php echo 'cancelled' === $t->status && $t->seat_lock && $t->release_at ? '<br><small>place gardée jusqu\'à ' . esc_html( mysql2date( 'H:i', $t->release_at ) ) . '</small>' : ''; ?></td>
						<td><?php echo $t->scanned_at ? esc_html( mysql2date( 'd/m H:i', $t->scanned_at ) ) : '—'; ?></td>
						<td>
							<?php if ( 'used' === $t->status ) : ?>
								<?php echo $act( 'unscan', 'Annuler le scan', array( 'ticket' => $t->id ), 'Remettre ce billet en « valide » ?' ); // phpcs:ignore ?>
							<?php endif; ?>
							<?php if ( 'cancelled' === $t->status && 'paid' === $o->status ) : ?>
								<?php echo $act( 'restore_ticket', 'Erreur : rétablir le billet', array( 'ticket' => $t->id ), 'Annuler cette annulation ? La place est reprise si elle est encore libre, et le billet déjà envoyé redevient valable.' ); // phpcs:ignore ?>
								<?php if ( $t->seat_lock ) { echo $act( 'release_ticket', 'Remettre en vente maintenant', array( 'ticket' => $t->id ), 'Remettre cette place en vente tout de suite, sans attendre la fin du délai ?' ); } // phpcs:ignore ?>
							<?php endif; ?>
							<?php if ( in_array( $t->status, array( 'valid', 'held', 'conflict' ), true ) ) : ?>
								<?php echo $act( 'cancel_ticket', 'Annuler le billet', array( 'ticket' => $t->id ), 'Annuler ce billet sans remboursement ? La recette reste comptée. La place est remise en vente après un délai de garde.' ); // phpcs:ignore ?>
								<?php if ( 'paid' === $o->status && BHA_Orders::refund_amount( $o, $t ) > 0 ) : ?>
									<?php echo $act( 'cancel_ticket', 'Annuler, remboursé', array( 'ticket' => $t->id, 'refund' => 1 ), 'Annuler ce billet, libérer la place et retirer ' . BHA_DB::money( BHA_Orders::refund_amount( $o, $t ) ) . ' des recettes ? Le remboursement lui-même se fait dans HelloAsso (ou à la main).' ); // phpcs:ignore ?>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function post_order_action() {
		self::check();
		check_admin_referer( 'bha_order_action' );
		global $wpdb;
		$o   = BHA_DB::get_order( (int) ( $_GET['order'] ?? 0 ) );
		$url = admin_url( 'admin.php?page=bha-orders&order=' . ( $o ? $o->id : 0 ) );
		if ( ! $o ) {
			self::back( admin_url( 'admin.php?page=bha-orders' ), 'Commande introuvable.', 'error' );
		}
		$tid = (int) ( $_GET['ticket'] ?? 0 );
		$tt  = BHA_DB::t( 'tickets' );
		switch ( sanitize_key( $_GET['do'] ?? '' ) ) {
			case 'resend':
				$ok = BHA_Mailer::send_tickets( $o );
				self::back( $url, $ok ? 'Billets renvoyés à ' . $o->email . '.' : 'Échec de l\'envoi de l\'e-mail (vérifiez la configuration e-mail du site).', $ok ? 'success' : 'error' );
				break;
			case 'verify':
				$r = BHA_Orders::check_and_confirm( $o );
				if ( true === $r ) {
					self::back( $url, 'Paiement confirmé, billets envoyés.' );
				}
				self::back( $url, is_wp_error( $r ) ? $r->get_error_message() : 'Aucun paiement trouvé chez HelloAsso pour cette commande.', 'error' );
				break;
			case 'refund_check':
				$r = BHA_Orders::sync_refund( $o );
				if ( is_wp_error( $r ) ) {
					self::back( $url, $r->get_error_message(), 'error' );
				}
				$txt = array(
					'full'    => 'Commande remboursée chez HelloAsso : places remises en vente.',
					'partial' => 'Remboursement partiel constaté : annulez les billets concernés.',
					'refunding' => 'Remboursement en cours chez HelloAsso : rien n\'est changé ici. Vérifiez de nouveau plus tard.',
					'none'    => 'Aucun remboursement chez HelloAsso.',
				);
				self::back( $url, $txt[ $r ] );
				break;
			case 'cancel_ticket':
				if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tt WHERE id = %d AND order_id = %d", $tid, $o->id ) ) ) {
					BHA_Orders::cancel_ticket( $tid, ! empty( $_GET['refund'] ) );
				}
				self::back( $url, empty( $_GET['refund'] ) ? 'Billet annulé. Sa place est gardée ' . BHA_Orders::release_minutes() . ' minutes avant d\'être remise en vente : en cas d\'erreur, rétablissez le billet. Pensez au remboursement dans HelloAsso si nécessaire.' : 'Billet remboursé, la place est de nouveau disponible. Si l\'argent n\'est pas encore rendu, pensez-y (HelloAsso ou à la main).' );
				break;
			case 'release_ticket':
				$r = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tt WHERE id = %d AND order_id = %d", $tid, $o->id ) ) && BHA_Orders::release_ticket( $tid );
				self::back( $url, $r ? 'Place remise en vente.' : 'Cette place n\'est plus gardée.', $r ? 'success' : 'error' );
				break;
			case 'restore_ticket':
				$r = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $tt WHERE id = %d AND order_id = %d", $tid, $o->id ) ) ? BHA_Orders::restore_ticket( $tid ) : new WP_Error( 'bha_restore', 'Billet introuvable.' );
				self::back( $url, is_wp_error( $r ) ? $r->get_error_message() : 'Billet rétabli : sa place est reprise et le billet déjà envoyé est de nouveau valable.', is_wp_error( $r ) ? 'error' : 'success' );
				break;
			case 'gate':
				$ev   = BHA_DB::get_event( $o->event_id );
				$gate = sanitize_key( $_GET['entrance'] ?? '' );
				if ( 'invitation' !== $o->kind || ( '' !== $gate && ( ! $ev || ! BHA_DB::find_entrance( $ev, $gate ) ) ) ) {
					self::back( $url, 'Porte introuvable.', 'error' );
				}
				$wpdb->update( BHA_DB::t( 'orders' ), array( 'entrance' => $gate ), array( 'id' => $o->id ) );
				self::back( $url, 'Porte d\'accès enregistrée.' );
				break;
			case 'unscan':
				$wpdb->query( $wpdb->prepare( "UPDATE $tt SET status = 'valid', scanned_at = NULL, scanned_by = NULL WHERE id = %d AND order_id = %d AND status = 'used'", $tid, $o->id ) );
				self::back( $url, 'Scan annulé.' );
				break;
		}
		self::back( $url, 'Action inconnue.', 'error' );
	}

	public static function post_export() {
		self::check();
		check_admin_referer( 'bha_export' );
		global $wpdb;
		$event = BHA_DB::get_event( (int) ( $_GET['event'] ?? 0 ) );
		if ( ! $event ) {
			wp_die( 'Événement introuvable.' );
		}
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT t.*, o.kind, o.payment, o.first_name, o.last_name, o.email, o.phone, o.paid_at, o.promo_code FROM ' . BHA_DB::t( 'tickets' ) . ' t INNER JOIN ' . BHA_DB::t( 'orders' ) . " o ON o.id = t.order_id WHERE t.event_id = %d AND t.status IN ('valid','used','conflict') ORDER BY t.section_name, t.seat_id",
				$event->id
			)
		);
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="participants-' . sanitize_title( $event->title ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // BOM pour Excel
		fputcsv( $out, array( 'N° billet', 'Commande', 'Type', 'Participant (prénom)', 'Participant (nom)', 'Bloc', 'Placement', 'Zone', 'Tarif', 'Prix', 'Acheteur', 'E-mail', 'Téléphone', 'Code promo', 'Validé le', 'Statut', 'Scanné le', 'Paiement hors ligne' ), ';' );
		// Une cellule qui commence par = + - @ serait exécutée comme formule par Excel : on la neutralise.
		$cell = function ( $v ) {
			$v = (string) $v;
			return ( '' !== $v && false !== strpos( "=+-@\t\r", $v[0] ) ) ? "'" . $v : $v;
		};
		foreach ( $rows as $r ) {
			fputcsv(
				$out,
				array_map( $cell, array(
					str_pad( (string) $r->id, 6, '0', STR_PAD_LEFT ),
					$r->order_id,
					self::$labels[ $r->kind ] ?? $r->kind,
					$r->attendee_first,
					$r->attendee_last,
					$r->section_name,
					BHA_DB::is_free_ticket( $r ) ? 'Placement libre' : $r->seat_label,
					$r->category,
					$r->price_name,
					number_format( $r->price_cents / 100, 2, ',', '' ),
					$r->first_name . ' ' . $r->last_name,
					$r->email,
					$r->phone,
					$r->promo_code,
					$r->paid_at,
					self::$labels[ $r->status ] ?? $r->status,
					$r->scanned_at,
					BHA_Orders::PAYMENTS[ $r->payment ] ?? '',
				) ),
				';'
			);
		}
		fclose( $out );
		exit;
	}

	/* =================== Invitations =================== */

	public static function page_invite() {
		self::check();
		global $wpdb;
		$event_id = (int) ( $_GET['event'] ?? 0 );
		if ( ! $event_id ) {
			$event_id = self::default_event_id();
		}
		$event = $event_id ? BHA_DB::get_event( $event_id ) : null;
		?>
		<div class="wrap bha-admin">
			<h1>Invitations et ventes hors ligne</h1>
			<?php self::notice(); ?>
			<form method="get" class="bha-filters">
				<input type="hidden" name="page" value="bha-invite">
				<label for="bha-event"><strong>Événement :</strong></label>
				<?php echo self::event_select( 'event', $event_id ); // phpcs:ignore ?>
				<button class="button">Afficher</button>
			</form>
			<?php if ( ! $event ) : ?>
				<p>Créez d'abord un événement.</p>
			<?php else : ?>
				<p class="description">Choisissez les places sur le plan (y compris les places bloquées, réservées à cet usage), indiquez le destinataire : les billets sont créés, retirés du stock et envoyés immédiatement par e-mail.</p>
				<?php echo BHA_Frontend::widget_markup( BHA_Frontend::widget_config( $event, 'invitation' ) ); // phpcs:ignore ?>
				<h2>Dernières invitations et ventes hors ligne</h2>
				<?php
				$list = $wpdb->get_results( $wpdb->prepare( 'SELECT o.*, (SELECT COUNT(*) FROM ' . BHA_DB::t( 'tickets' ) . ' t WHERE t.order_id = o.id) n FROM ' . BHA_DB::t( 'orders' ) . " o WHERE o.event_id = %d AND o.kind IN ('invitation','manual') ORDER BY o.id DESC LIMIT 50", $event->id ) );
				?>
				<table class="widefat striped">
					<thead><tr><th>N°</th><th>Date</th><th>Type</th><th>Destinataire</th><th>Billets</th><th>Statut</th></tr></thead>
					<tbody>
					<?php if ( ! $list ) : ?><tr><td colspan="6">Aucune pour le moment.</td></tr><?php endif; ?>
					<?php foreach ( $list as $o ) : ?>
						<tr>
							<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=bha-orders&order=' . $o->id ) ); ?>">#<?php echo (int) $o->id; ?></a></td>
							<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $o->created_at ) ); ?></td>
							<td><?php echo self::badge( $o->kind ); // phpcs:ignore ?><?php echo $o->payment ? '<br><small>' . esc_html( BHA_Orders::PAYMENTS[ $o->payment ] ?? $o->payment ) . '</small>' : ''; ?></td>
							<td><?php echo esc_html( $o->first_name . ' ' . $o->last_name . ' — ' . $o->email ); ?><?php $gx = BHA_Gates::order_gate( $event, $o ); ?><?php echo $gx ? '<br><small>Porte : ' . esc_html( BHA_DB::find_entrance( $event, $gx )['name'] ) . '</small>' : ''; ?></td>
							<td><?php echo (int) $o->n; ?></td>
							<td><?php echo self::badge( $o->status ); // phpcs:ignore ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/* =================== Tables (placement par l'organisation) =================== */

	/** Tables vendues d'un événement, regroupées : clé => [ section, size, order, tickets[] ]. */
	private static function sold_tables( $event ) {
		global $wpdb;
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . BHA_DB::t( 'tickets' ) . " WHERE event_id = %d AND seat_id LIKE 'T:%%' AND status IN ('valid','used','held') ORDER BY order_id, id", $event->id ) );
		$groups = array();
		foreach ( $rows as $t ) {
			$k = BHA_DB::table_key( $t );
			if ( ! isset( $groups[ $k ] ) ) {
				$groups[ $k ] = array( 'key' => $k, 'section' => $t->section_name, 'order_id' => (int) $t->order_id, 'label' => $t->seat_label, 'held' => false, 'tickets' => array() );
			}
			$groups[ $k ]['tickets'][] = $t;
			if ( 'held' === $t->status ) {
				$groups[ $k ]['held'] = true;
			}
		}
		return $groups;
	}

	public static function page_tables() {
		self::check();
		$event_id = (int) ( $_GET['event'] ?? 0 ) ?: self::default_event_id();
		$event    = $event_id ? BHA_DB::get_event( $event_id ) : null;
		?>
		<div class="wrap bha-admin">
			<h1>Placement des tables</h1>
			<?php self::notice(); ?>
			<form method="get" class="bha-filters">
				<input type="hidden" name="page" value="bha-tables">
				<label for="bha-event"><strong>Événement :</strong></label>
				<?php echo self::event_select( 'event', $event_id ); // phpcs:ignore ?>
				<button class="button">Afficher</button>
			</form>
			<?php
			if ( ! $event ) {
				echo '<p>Créez d\'abord un événement.</p></div>';
				return;
			}
			$secs = BHA_DB::table_sections( $event );
			if ( ! $secs ) {
				echo '<p>Cet événement n\'a pas de bloc de tables. Ajoutez-en un dans le plan de salle (bouton « + Tables (formule repas) »).</p></div>';
				return;
			}
			$avail  = BHA_DB::availability( $event )['tables'];
			$groups = self::sold_tables( $event );
			$orders = array();
			?>
			<p class="description">Les acheteurs réservent une table entière sans numéro. Indiquez ici le numéro (ou le nom) de chaque table, puis enregistrez : le numéro est imprimé sur les billets et affiché au scanner. Cochez « Renvoyer les billets » pour que les convives reçoivent leurs billets à jour.</p>
			<?php foreach ( $secs as $sec ) : ?>
				<h2><?php echo esc_html( $sec['name'] ); ?></h2>
				<p>
					<?php foreach ( $sec['tables'] as $tt ) : ?>
						<?php
						$left = 0;
						foreach ( $avail[ $sec['id'] ]['sizes'] ?? array() as $sz ) {
							if ( (int) $sz['size'] === (int) $tt['size'] ) {
								$left = $sz['total'];
							}
						}
						?>
						<span class="bha-badge">Tables de <?php echo (int) $tt['size']; ?> : <?php echo (int) ( $tt['count'] - $left ); ?> vendue(s) / <?php echo (int) $tt['count']; ?></span>
					<?php endforeach; ?>
				</p>
			<?php endforeach; ?>
			<?php
			// Compteur de menus pour le traiteur (tables payées ou en cours de paiement).
			$menus = array();
			foreach ( $groups as $g ) {
				foreach ( $g['tickets'] as $t ) {
					$menus[ $t->price_name ] = ( $menus[ $t->price_name ] ?? 0 ) + 1;
				}
			}
			if ( $menus ) {
				$parts = array();
				foreach ( $menus as $name => $n ) {
					$parts[] = '<strong>' . (int) $n . '</strong> × ' . esc_html( $name );
				}
				echo '<p class="bha-menus">Menus à prévoir : ' . implode( ' · ', $parts ) . '</p>'; // phpcs:ignore
			}
			?>
			<?php if ( ! $groups ) : ?>
				<p>Aucune table vendue pour le moment.</p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bha_tables_save">
					<input type="hidden" name="event" value="<?php echo (int) $event->id; ?>">
					<?php wp_nonce_field( 'bha_tables_save' ); ?>
					<table class="widefat striped bha-tables-list">
						<thead><tr><th style="width:150px">N° / nom de table</th><th>Bloc</th><th>Places</th><th>Commande</th><th>Acheteur</th><th>Convives</th></tr></thead>
						<tbody>
						<?php foreach ( $groups as $g ) : ?>
							<?php
							$o = $orders[ $g['order_id'] ] ?? ( $orders[ $g['order_id'] ] = BHA_DB::get_order( $g['order_id'] ) );
							$names = array();
							foreach ( $g['tickets'] as $t ) {
								$names[] = BHA_DB::attendee( $t, $o ) . ' (' . $t->price_name . ')';
							}
							?>
							<tr>
								<td><input type="text" name="num[<?php echo esc_attr( $g['key'] ); ?>]" value="<?php echo esc_attr( preg_replace( '/^Table\s+/i', '', $g['label'] ) ); ?>" placeholder="ex. 3" style="width:120px"></td>
								<td><?php echo esc_html( $g['section'] ); ?></td>
								<?php
								$nk = 0;
								foreach ( $g['tickets'] as $t ) {
									$nk += preg_match( '/:E\d+$/', $t->seat_id ) ? 1 : 0;
								}
								?>
								<td><?php echo (int) ( count( $g['tickets'] ) - $nk ); ?> adulte(s)<?php echo $nk ? '<br><strong>+ ' . (int) $nk . ' enfant(s)</strong>' : ''; ?></td>
								<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=bha-orders&order=' . $g['order_id'] ) ); ?>">#<?php echo (int) $g['order_id']; ?></a><?php echo $g['held'] ? ' <span class="bha-badge bha-badge-pending">paiement en cours</span>' : ''; ?></td>
								<td><?php echo esc_html( $o ? $o->first_name . ' ' . $o->last_name : '' ); ?><br><small><?php echo esc_html( $o ? $o->email . ( $o->phone ? ' · ' . $o->phone : '' ) : '' ); ?></small></td>
								<td><small><?php echo esc_html( implode( ', ', $names ) ); ?></small></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p><label><input type="checkbox" name="resend" value="1" checked> Renvoyer les billets mis à jour aux acheteurs dont la table a changé</label></p>
					<?php submit_button( 'Enregistrer le placement' ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function post_tables_save() {
		self::check();
		check_admin_referer( 'bha_tables_save' );
		global $wpdb;
		$event = BHA_DB::get_event( (int) ( $_POST['event'] ?? 0 ) );
		$back  = admin_url( 'admin.php?page=bha-tables&event=' . ( $event ? $event->id : 0 ) );
		if ( ! $event ) {
			self::back( $back, 'Événement introuvable.', 'error' );
		}
		$groups  = self::sold_tables( $event );
		$changed = array();
		$labels  = array();
		foreach ( (array) wp_unslash( $_POST['num'] ?? array() ) as $key => $val ) {
			$key = sanitize_text_field( $key );
			if ( ! isset( $groups[ $key ] ) ) {
				continue;
			}
			$val   = trim( sanitize_text_field( $val ) );
			$label = '' === $val ? '' : ( ctype_digit( $val ) ? 'Table ' . $val : mb_substr( $val, 0, 60 ) );
			if ( '' !== $label ) {
				$labels[ $groups[ $key ]['section'] . '|' . $label ][] = $key;
			}
			if ( $label === $groups[ $key ]['label'] ) {
				continue;
			}
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . BHA_DB::t( 'tickets' ) . " SET seat_label = %s WHERE event_id = %d AND seat_id LIKE %s AND status IN ('valid','used','held')", $label, $event->id, $wpdb->esc_like( $key . ':' ) . '%' ) );
			$changed[ $groups[ $key ]['order_id'] ] = true;
		}
		$sent = 0;
		if ( ! empty( $_POST['resend'] ) ) {
			foreach ( array_keys( $changed ) as $oid ) {
				$o = BHA_DB::get_order( $oid );
				if ( $o && 'paid' === $o->status && BHA_Mailer::send_tickets( $o ) ) {
					$sent++;
				}
			}
		}
		$dups = array();
		foreach ( $labels as $k => $keys ) {
			if ( count( $keys ) > 1 ) {
				$dups[] = substr( $k, strpos( $k, '|' ) + 1 );
			}
		}
		$msg = count( $changed ) . ' table(s) mise(s) à jour' . ( $sent ? ', billets renvoyés à ' . $sent . ' acheteur(s)' : '' ) . '.';
		if ( $dups ) {
			self::back( $back, $msg . ' Attention : le même numéro est utilisé pour plusieurs tables : ' . implode( ', ', $dups ) . '.', 'error' );
		}
		self::back( $back, $msg );
	}

	/* =================== Codes promo =================== */

	public static function page_promos() {
		self::check();
		$promos = BHA_Promos::all();
		$titles = wp_list_pluck( BHA_DB::get_events(), 'title', 'id' );
		?>
		<div class="wrap bha-admin">
			<h1>Codes promo</h1>
			<?php self::notice(); ?>
			<h2>Nouveau code</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="bha_promo_save">
				<?php wp_nonce_field( 'bha_promo_save' ); ?>
				<table class="form-table">
					<tr><th><label for="bha-code">Code</label></th><td><input id="bha-code" name="code" required class="regular-text" style="text-transform:uppercase" placeholder="ex. ADHERENT2027"><p class="description">Lettres, chiffres, tirets. L'acheteur le saisit dans son panier.</p></td></tr>
					<tr><th>Remise</th><td>
						<input name="value" type="number" min="0" step="0.01" required style="width:110px">
						<select name="type" id="bha-promo-type">
							<option value="amount|order">€ – montant fixe, une fois par commande</option>
							<option value="amount|ticket">€ – montant fixe sur chaque billet concerné</option>
							<option value="percent|order">% – pourcentage du prix des billets concernés</option>
						</select>
					</td></tr>
					<tr><th><label for="bha-event_id">Événement</label></th><td><?php echo self::event_select( 'event_id', 0, 'Tous les événements' ); // phpcs:ignore ?></td></tr>
					<tr><th>Billets concernés</th><td>
						<div id="bha-scope"><p class="description">Choisissez d'abord un événement pour limiter le code à certains tarifs. Sinon, le code s'applique à tous les billets.</p></div>
					</td></tr>
					<tr><th><label for="bha-max">Utilisations max.</label></th><td><input id="bha-max" name="max_uses" type="number" min="1" style="width:110px"> <span class="description">vide = illimité (1 utilisation = 1 commande)</span></td></tr>
					<tr><th><label for="bha-exp">Expire le</label></th><td><input id="bha-exp" name="expires_at" type="datetime-local"> <span class="description">vide = jamais</span></td></tr>
				</table>
				<?php submit_button( 'Créer le code' ); ?>
			</form>
			<?php
			// Zones et tarifs de chaque événement, pour les cases « Billets concernés ».
			$map = array();
			foreach ( BHA_DB::get_events() as $ev ) {
				$map[ $ev->id ] = BHA_DB::decode_layout( $ev->layout )['zones'];
			}
			?>
			<script>
			(function () {
				var map = <?php echo wp_json_encode( $map ); ?>;
				var sel = document.getElementById('bha-event_id'), box = document.getElementById('bha-scope');
				var empty = box.innerHTML;
				function money(c) { return (c / 100).toFixed(2).replace('.', ',') + ' €'; }
				function render() {
					var zones = map[sel.value];
					if (!zones || !zones.length) { box.innerHTML = empty; return; }
					box.innerHTML = '';
					var help = document.createElement('p');
					help.className = 'description';
					help.textContent = 'Cochez les tarifs sur lesquels le code est valable. Rien de coché = tous les billets de cet événement.';
					box.appendChild(help);
					zones.forEach(function (z) {
						var g = document.createElement('fieldset');
						g.className = 'bha-scope-zone';
						var lg = document.createElement('legend');
						lg.textContent = z.name;
						lg.style.borderLeft = '4px solid ' + z.color;
						g.appendChild(lg);
						(z.prices || []).forEach(function (p) {
							var l = document.createElement('label');
							var c = document.createElement('input');
							c.type = 'checkbox'; c.name = 'scope[]'; c.value = z.id + ':' + p.id;
							l.appendChild(c);
							l.appendChild(document.createTextNode(' ' + p.name + ' (' + money(p.price) + ')'));
							g.appendChild(l);
						});
						box.appendChild(g);
					});
				}
				sel.addEventListener('change', render);
				render();
			})();
			</script>
			<h2>Codes existants</h2>
			<table class="widefat striped">
				<thead><tr><th>Code</th><th>Remise</th><th>Événement</th><th>Billets concernés</th><th>Utilisations</th><th>Expiration</th><th>Statut</th><th></th></tr></thead>
				<tbody>
				<?php if ( ! $promos ) : ?><tr><td colspan="8">Aucun code promo.</td></tr><?php endif; ?>
				<?php foreach ( $promos as $p ) : ?>
					<tr>
						<td><strong><code><?php echo esc_html( $p->code ); ?></code></strong></td>
						<td><?php echo esc_html( BHA_Promos::describe( $p ) ); ?></td>
						<td><?php echo esc_html( $p->event_id ? ( $titles[ $p->event_id ] ?? '—' ) : 'Tous' ); ?></td>
						<td><?php echo esc_html( BHA_Promos::scope_label( $p ) ); ?></td>
						<td><?php echo (int) BHA_Promos::uses( $p->code ); ?><?php echo $p->max_uses ? ' / ' . (int) $p->max_uses : ''; ?></td>
						<td><?php echo $p->expires_at ? esc_html( mysql2date( 'd/m/Y H:i', $p->expires_at ) ) : '—'; ?></td>
						<td><?php echo $p->active ? '<span class="bha-badge bha-badge-valid">Actif</span>' : '<span class="bha-badge">Désactivé</span>'; ?></td>
						<td class="bha-actions">
							<a href="<?php echo esc_url( self::post_url( 'promo_action', array( 'do' => 'toggle', 'id' => $p->id ) ) ); ?>"><?php echo $p->active ? 'Désactiver' : 'Activer'; ?></a> ·
							<a class="bha-del" href="<?php echo esc_url( self::post_url( 'promo_action', array( 'do' => 'delete', 'id' => $p->id ) ) ); ?>" onclick="return confirm('Supprimer ce code ?')">Supprimer</a>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function post_promo_save() {
		self::check();
		check_admin_referer( 'bha_promo_save' );
		$back = admin_url( 'admin.php?page=bha-promos' );
		$code = BHA_Promos::normalize( wp_unslash( $_POST['code'] ?? '' ) );
		list( $type, $per ) = array_pad( explode( '|', sanitize_text_field( wp_unslash( $_POST['type'] ?? 'amount|order' ) ) ), 2, 'order' );
		$type = 'percent' === $type ? 'percent' : 'amount';
		$per  = ( 'amount' === $type && 'ticket' === $per ) ? 'ticket' : 'order';
		$raw  = (float) str_replace( ',', '.', (string) ( $_POST['value'] ?? '0' ) );
		$val  = 'percent' === $type ? (int) round( $raw ) : (int) round( $raw * 100 );
		if ( '' === $code ) {
			self::back( $back, 'Code invalide.', 'error' );
		}
		if ( $val <= 0 || ( 'percent' === $type && $val > 100 ) ) {
			self::back( $back, 'Montant de remise invalide.', 'error' );
		}
		if ( BHA_Promos::get_by_code( $code ) ) {
			self::back( $back, 'Ce code existe déjà.', 'error' );
		}
		$exp      = str_replace( 'T', ' ', sanitize_text_field( wp_unslash( $_POST['expires_at'] ?? '' ) ) );
		$event_id = (int) ( $_POST['event_id'] ?? 0 );
		// Tarifs concernés : uniquement des couples zone:tarif existant dans le plan de l'événement.
		$scope = array();
		$raw   = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['scope'] ?? array() ) );
		if ( $raw ) {
			$event = $event_id ? BHA_DB::get_event( $event_id ) : null;
			if ( ! $event ) {
				self::back( $back, 'Pour limiter un code à certains tarifs, choisissez un événement.', 'error' );
			}
			foreach ( BHA_DB::zones( $event->layout_data ) as $z ) {
				foreach ( $z['prices'] as $pr ) {
					if ( in_array( $z['id'] . ':' . $pr['id'], $raw, true ) ) {
						$scope[] = $z['id'] . ':' . $pr['id'];
					}
				}
			}
		}
		BHA_Promos::save(
			array(
				'code'       => $code,
				'type'       => $type,
				'value'      => $val,
				'per'        => $per,
				'scope'      => $scope ? wp_json_encode( $scope ) : null,
				'event_id'   => $event_id ?: null,
				'max_uses'   => (int) ( $_POST['max_uses'] ?? 0 ) ?: null,
				'expires_at' => preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $exp ) ? $exp . ':00' : null,
				'active'     => 1,
			)
		);
		self::back( $back, 'Code ' . $code . ' créé.' );
	}

	public static function post_promo_action() {
		self::check();
		check_admin_referer( 'bha_promo_action' );
		global $wpdb;
		$id = (int) ( $_GET['id'] ?? 0 );
		$t  = BHA_DB::t( 'promos' );
		if ( 'delete' === ( $_GET['do'] ?? '' ) ) {
			$wpdb->delete( $t, array( 'id' => $id ) );
		} else {
			$wpdb->query( $wpdb->prepare( "UPDATE $t SET active = 1 - active WHERE id = %d", $id ) );
		}
		self::back( admin_url( 'admin.php?page=bha-promos' ), 'Code promo mis à jour.' );
	}

	/* =================== Scanner =================== */

	public static function page_scanner() {
		self::check( 'bha_scan' );
		$events  = array_values(
			array_filter(
				BHA_DB::get_events(),
				function ( $e ) {
					return null !== BHA_Gates::allowed( BHA_DB::get_event( $e->id ), get_current_user_id() );
				}
			)
		);
		$current = (int) ( $_GET['event'] ?? 0 );
		if ( ! $current ) {
			$current = self::default_event_id();
		}
		?>
		<div class="wrap bha-scan-page">
			<h1>Contrôle des billets</h1>
			<div class="notice notice-info inline"><p><strong>Nouveau :</strong> l'application de contrôle plein écran (scan par entrée, direct partagé, liste des billets) : <a href="<?php echo esc_url( BHA_App::url( 'app' ) ); ?>" target="_blank"><?php echo esc_html( BHA_App::url( 'app' ) ); ?></a>. Ce scanner reste disponible en secours.</p></div>
			<?php if ( ! $events ) : ?>
				<p>Aucun événement.</p>
			<?php else : ?>
				<p>
					<label for="bha-scan-event"><strong>Événement :</strong></label>
					<select id="bha-scan-event">
						<?php foreach ( $events as $e ) : ?>
							<option value="<?php echo (int) $e->id; ?>" <?php selected( $current, $e->id ); ?>><?php echo esc_html( $e->title . ' — ' . mysql2date( 'd/m/Y H:i', $e->starts_at ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<span class="bha-scan-count">Entrées : <strong id="bha-scan-entered">–</strong> / <span id="bha-scan-sold">–</span></span>
				</p>
				<div class="bha-scan-netbox">
					<div id="bha-scan-net" class="bha-scan-net is-online" role="status">● En ligne</div>
					<button type="button" class="button" id="bha-scan-refresh">Mettre à jour la liste hors ligne</button>
				</div>
				<div class="bha-scan-grid">
					<div>
						<div id="bha-reader"></div>
						<p class="bha-scan-buttons">
							<button type="button" class="button button-primary button-hero" id="bha-scan-start">Démarrer la caméra</button>
							<button type="button" class="button button-hero" id="bha-scan-stop" hidden>Arrêter</button>
						</p>
						<form id="bha-scan-manual">
							<input id="bha-scan-code" placeholder="Code du billet, ex. B659 C0EC FA10 8A0E 69C1 1E36 DC69 034C" autocomplete="off">
							<button class="button">Valider</button>
						</form>
						<p class="description">La caméra nécessite que le site soit en HTTPS. Mode hors ligne : la liste des billets est enregistrée sur ce téléphone (mise à jour toutes les 5 minutes). Si le réseau coupe, le contrôle continue avec cette liste et les entrées sont envoyées au serveur au retour du réseau. Gardez cette page ouverte pendant la coupure et, pour éviter les doubles entrées, utilisez un téléphone par porte. Si un QR code est illisible, tapez le « code du billet » imprimé sous le QR code (espaces facultatifs, majuscules ou minuscules). Une douchette USB fonctionne aussi : cliquez dans le champ de saisie puis scannez.</p>
					</div>
					<div id="bha-scan-result" class="bha-scan-result is-idle">
						<div class="bha-scan-icon">⌁</div>
						<div class="bha-scan-msg">En attente d'un billet…</div>
						<div class="bha-scan-info"></div>
					</div>
				</div>
				<h2>Derniers scans</h2>
				<ul id="bha-scan-log" class="bha-scan-log"></ul>
			<?php endif; ?>
		</div>
		<?php
	}

	/* =================== Réglages =================== */

	public static function register_settings() {
		register_setting( 'bha_settings', BHA_Settings::OPTION, array( 'sanitize_callback' => array( 'BHA_Settings', 'sanitize' ) ) );
	}

	public static function post_test_api() {
		self::check();
		check_admin_referer( 'bha_test_api' );
		delete_transient( 'bha_ha_token' );
		$back  = admin_url( 'admin.php?page=bha-settings' );
		$token = BHA_HelloAsso::token();
		if ( is_wp_error( $token ) ) {
			self::back( $back, $token->get_error_message(), 'error' );
		}
		$res  = wp_remote_get(
			BHA_HelloAsso::base() . '/v5/organizations/' . rawurlencode( BHA_Settings::get( 'org_slug' ) ),
			array( 'headers' => array( 'Authorization' => 'Bearer ' . $token ), 'timeout' => 20 )
		);
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
			self::back( $back, 'Connexion OK, mais l\'association « ' . BHA_Settings::get( 'org_slug' ) . ' » est introuvable ou non accessible avec ces identifiants. Vérifiez le slug.', 'error' );
		}
		self::back( $back, 'Connexion réussie à HelloAsso : ' . ( $body['name'] ?? BHA_Settings::get( 'org_slug' ) ) . ( BHA_Settings::get( 'sandbox' ) ? ' (mode TEST)' : ' (PRODUCTION)' ) );
	}

	public static function page_settings() {
		self::check();
		$s   = BHA_Settings::all();
		$n   = BHA_Settings::OPTION;
		$f   = function ( $key ) use ( $n ) {
			return esc_attr( $n . '[' . $key . ']' );
		};
		$row = function ( $key, $label, $help = '', $type = 'text', $cls = 'regular-text' ) use ( $s, $f ) {
			printf(
				'<tr><th><label for="bha-s-%1$s">%2$s</label></th><td><input id="bha-s-%1$s" type="%3$s" class="%4$s" name="%5$s" value="%6$s">%7$s</td></tr>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $type ),
				esc_attr( $cls ),
				$f( $key ), // phpcs:ignore
				esc_attr( $s[ $key ] ),
				$help ? '<p class="description">' . wp_kses_post( $help ) . '</p>' : ''
			);
		};
		?>
		<div class="wrap bha-admin">
			<h1>Réglages de la billetterie</h1>
			<?php self::notice(); settings_errors(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'bha_settings' ); ?>
				<h2>Connexion HelloAsso</h2>
				<p>Dans votre espace HelloAsso : <em>Mon compte → Intégrations et API</em>. Récupérez le <strong>Client ID</strong> et le <strong>Client Secret</strong>. Pour tester sans vrai paiement, utilisez un compte <a href="https://www.helloasso-sandbox.com" target="_blank" rel="noopener">helloasso-sandbox.com</a> avec le mode test.</p>
				<table class="form-table">
					<tr><th>Mode</th><td><label><input type="checkbox" name="<?php echo $f( 'sandbox' ); // phpcs:ignore ?>" value="1" <?php checked( $s['sandbox'] ); ?>> Mode test (sandbox HelloAsso — aucun vrai paiement)</label></td></tr>
					<?php $row( 'client_id', 'Client ID' ); ?>
					<tr><th><label for="bha-cs">Client Secret</label></th><td><input id="bha-cs" class="regular-text" type="password" name="<?php echo $f( 'client_secret' ); // phpcs:ignore ?>" value="" placeholder="<?php echo $s['client_secret'] ? '•••••••• (enregistré — laisser vide pour conserver)' : ''; ?>" autocomplete="new-password"></td></tr>
					<?php $row( 'org_slug', 'Slug de l\'association', 'La partie de l\'adresse après <code>helloasso.com/associations/</code>, ex. <code>mon-asso</code>.' ); ?>
					<tr><th>URL de notification</th><td><code><?php echo esc_html( rest_url( BHA_Rest::NS . '/webhook' ) ); ?></code><p class="description">À coller dans HelloAsso : <em>Mon compte → Intégrations et API → Notifications</em>.</p></td></tr>
				</table>

				<h2>Vente en ligne</h2>
				<table class="form-table">
					<tr><th><label for="bha-fee">Frais par commande</label></th><td><input id="bha-fee" type="number" min="0" step="0.01" style="width:100px" name="<?php echo $f( 'fee_euros' ); // phpcs:ignore ?>" value="<?php echo esc_attr( number_format( $s['fee_cents'] / 100, 2, '.', '' ) ); ?>"> € <p class="description">Ajoutés automatiquement à chaque commande payante en ligne (pas aux invitations ni aux commandes gratuites). 0 = pas de frais.</p></td></tr>
					<?php $row( 'fee_label', 'Libellé des frais' ); ?>
					<tr><th>Téléphone</th><td><label><input type="checkbox" name="<?php echo $f( 'phone_required' ); // phpcs:ignore ?>" value="1" <?php checked( $s['phone_required'] ); ?>> Numéro de téléphone obligatoire pour commander</label></td></tr>
					<tr><th><label for="bha-hold">Durée de blocage des places</label></th><td><input id="bha-hold" type="number" min="5" max="60" name="<?php echo $f( 'hold_minutes' ); // phpcs:ignore ?>" value="<?php echo (int) $s['hold_minutes']; ?>"> minutes <p class="description">Temps laissé à l'acheteur pour payer avant que ses places soient remises en vente.</p></td></tr>
					<tr><th><label for="bha-terms-page">Page des CGV</label></th><td>
						<?php
						wp_dropdown_pages(
							array(
								'name'              => BHA_Settings::OPTION . '[terms_page]',
								'id'                => 'bha-terms-page',
								'selected'          => (int) $s['terms_page'],
								'show_option_none'  => '— Choisir une page —',
								'option_none_value' => 0,
							)
						);
						?>
						<p class="description">L'acheteur doit obligatoirement cocher « J'accepte les CGV » ; le mot « CGV » est un lien vers cette page (ouvert dans un nouvel onglet).</p>
						<?php if ( ! BHA_Settings::terms_url() ) : ?>
							<p class="bha-warn">⚠ Aucune page de CGV choisie : la case s'affiche sans lien. Créez une page « Conditions générales de vente » puis sélectionnez-la ici.</p>
						<?php endif; ?>
					</td></tr>
					<?php $row( 'terms_url', 'Ou adresse externe des CGV', 'Seulement si vos CGV ne sont pas une page de ce site (ex. un PDF). La page choisie au-dessus est prioritaire.', 'url' ); ?>
				</table>

				<h2>Données personnelles</h2>
				<table class="form-table">
					<tr><th><label for="bha-keep">Anonymiser après l'événement</label></th><td><input id="bha-keep" type="number" min="0" max="120" name="<?php echo $f( 'keep_months' ); // phpcs:ignore ?>" value="<?php echo (int) $s['keep_months']; ?>"> mois <p class="description">Après ce délai, noms, e-mails et téléphones sont effacés définitivement ; montants, places et statistiques sont gardés. <strong>0 = jamais</strong>. Les outils WordPress « Exporter / Effacer les données personnelles » fonctionnent aussi.</p></td></tr>
				</table>

				<h2>Billet PDF</h2>
				<table class="form-table">
					<?php
					$row( 'asso_name', 'Nom de l\'association' );
					$row( 'asso_legal', 'Mention légale (pied de page)', 'ex. Association loi 1901 affiliée à la FFTDA – Salle Polyvalente, 66530 Claira', 'text', 'large-text' );
					$row( 'contact_email', 'E-mail de contact (pied de page)' );
					$row( 'website', 'Site web (pied de page)' );
					?>
					<tr><th>Couleurs</th><td class="bha-colors">
						<?php foreach ( array( 'color_bg' => 'Fond du billet', 'color_stub' => 'Souche (QR code)', 'color_accent' => 'Accent (jaune)', 'color_red' => 'Couleur 2 (rouge)', 'color_blue' => 'Couleur 3 (bleu)' ) as $k => $label ) : ?>
							<label><input type="color" name="<?php echo $f( $k ); // phpcs:ignore ?>" value="<?php echo esc_attr( $s[ $k ] ); ?>"> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</td></tr>
				</table>

				<h2>E-mails</h2>
				<table class="form-table">
					<?php
					$row( 'mail_from_name', 'Nom de l\'expéditeur' );
					$row( 'mail_from_email', 'Adresse de l\'expéditeur', 'Utilisez une adresse du nom de domaine du site, sinon les e-mails risquent d\'arriver en indésirables. Une extension SMTP (ex. WP Mail SMTP) est fortement conseillée.', 'email' );
					$row( 'mail_subject', 'Achat : objet', '', 'text', 'large-text' );
					?>
					<tr><th><label for="bha-body">Achat : message</label></th><td><textarea id="bha-body" class="large-text" rows="10" name="<?php echo $f( 'mail_body' ); // phpcs:ignore ?>"><?php echo esc_textarea( $s['mail_body'] ); ?></textarea></td></tr>
					<?php $row( 'invite_subject', 'Invitation : objet', '', 'text', 'large-text' ); ?>
					<tr><th><label for="bha-ibody">Invitation : message</label></th><td><textarea id="bha-ibody" class="large-text" rows="10" name="<?php echo $f( 'invite_body' ); // phpcs:ignore ?>"><?php echo esc_textarea( $s['invite_body'] ); ?></textarea>
						<p class="description">Variables : <code>{first_name}</code> <code>{last_name}</code> <code>{event}</code> <code>{date}</code> <code>{venue}</code> <code>{tickets}</code> (liste des billets) <code>{total}</code> <code>{order}</code> <code>{asso}</code> <code>{link}</code> (lien de téléchargement) <code>{message}</code> (message personnel de l'invitation)</p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
			<?php if ( BHA_HelloAsso::is_configured() ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="bha_test_api">
					<?php wp_nonce_field( 'bha_test_api' ); ?>
					<?php submit_button( 'Tester la connexion HelloAsso', 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
