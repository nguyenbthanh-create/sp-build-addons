<?php
defined( 'ABSPATH' ) || exit;

/**
 * Création / mise à jour des tables, du rôle « Contrôleur billetterie » et de la tâche planifiée.
 */
class BHA_Install {

	public static function activate() {
		self::create_tables();
		self::add_roles();
		if ( ! wp_next_scheduled( 'bha_cleanup' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'bha_cleanup' );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'bha_cleanup' );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'bha_db_version' ) !== BHA_DB_VERSION ) {
			self::create_tables();
			self::add_roles();
			if ( ! wp_next_scheduled( 'bha_cleanup' ) ) {
				wp_schedule_event( time() + 300, 'hourly', 'bha_cleanup' );
			}
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$c = $wpdb->get_charset_collate();
		$p = $wpdb->prefix;

		// dbDelta : deux espaces après PRIMARY KEY, une colonne par ligne.
		dbDelta(
			"CREATE TABLE {$p}bha_events (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  title varchar(255) NOT NULL,
  starts_at datetime NOT NULL,
  sales_end_at datetime NULL,
  venue varchar(255) NOT NULL DEFAULT '',
  description text NULL,
  layout longtext NULL,
  ticket longtext NULL,
  entrances longtext NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  max_per_order smallint(5) unsigned NOT NULL DEFAULT 10,
  seat_mode varchar(10) NOT NULL DEFAULT 'both',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY status (status)
) $c;"
		);

		dbDelta(
			"CREATE TABLE {$p}bha_orders (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  kind varchar(20) NOT NULL DEFAULT 'online',
  payment varchar(10) NOT NULL DEFAULT '',
  entrance varchar(20) NOT NULL DEFAULT '',
  order_key char(32) NOT NULL,
  first_name varchar(100) NOT NULL,
  last_name varchar(100) NOT NULL,
  email varchar(190) NOT NULL,
  phone varchar(40) NOT NULL DEFAULT '',
  subtotal_cents int(10) unsigned NOT NULL DEFAULT 0,
  discount_cents int(10) unsigned NOT NULL DEFAULT 0,
  fees_cents int(10) unsigned NOT NULL DEFAULT 0,
  total_cents int(10) unsigned NOT NULL DEFAULT 0,
  refunded_cents int(10) unsigned NOT NULL DEFAULT 0,
  promo_code varchar(50) NOT NULL DEFAULT '',
  terms_at datetime NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  checkout_intent_id bigint(20) unsigned NULL,
  ha_order_id bigint(20) unsigned NULL,
  return_url varchar(500) NOT NULL DEFAULT '',
  message text NULL,
  note text NULL,
  created_at datetime NOT NULL,
  expires_at datetime NOT NULL,
  paid_at datetime NULL,
  mailed_at datetime NULL,
  mail_tries smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY order_key (order_key),
  KEY event_status (event_id,status),
  KEY checkout_intent_id (checkout_intent_id),
  KEY promo_code (promo_code)
) $c;"
		);

		// seat_lock = identifiant de place tant qu'elle est retenue/vendue, NULL sinon.
		// release_at : billet annulé sans remboursement, place gardée jusqu'à cette heure (erreur possible).
		// L'index UNIQUE (event_id, seat_lock) rend la double vente physiquement impossible.
		// Placement libre : seat_lock = "F:<bloc>:<n°>" (une « case » numérotée par place de capacité).
		dbDelta(
			"CREATE TABLE {$p}bha_tickets (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  order_id bigint(20) unsigned NOT NULL,
  event_id bigint(20) unsigned NOT NULL,
  seat_id varchar(60) NOT NULL,
  seat_lock varchar(60) NULL,
  release_at datetime NULL,
  seat_label varchar(120) NOT NULL,
  section_name varchar(100) NOT NULL DEFAULT '',
  category varchar(100) NOT NULL DEFAULT '',
  price_name varchar(100) NOT NULL DEFAULT '',
  price_cents int(10) unsigned NOT NULL DEFAULT 0,
  attendee_first varchar(100) NOT NULL DEFAULT '',
  attendee_last varchar(100) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT 'held',
  code char(32) NOT NULL,
  scanned_at datetime NULL,
  scanned_by bigint(20) unsigned NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code),
  UNIQUE KEY seat_unique (event_id,seat_lock),
  KEY order_id (order_id)
) $c;"
		);

		// Journal des scans (fil en direct de l'application de contrôle, statistiques par entrée).
		dbDelta(
			"CREATE TABLE {$p}bha_scans (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  event_id bigint(20) unsigned NOT NULL,
  ticket_id bigint(20) unsigned NOT NULL DEFAULT 0,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  device varchar(60) NOT NULL DEFAULT '',
  entrance varchar(20) NOT NULL DEFAULT '',
  result varchar(20) NOT NULL,
  message varchar(255) NOT NULL DEFAULT '',
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY event_id (event_id,id)
) $c;"
		);

		dbDelta(
			"CREATE TABLE {$p}bha_promos (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  code varchar(50) NOT NULL,
  type varchar(10) NOT NULL DEFAULT 'amount',
  value int(10) unsigned NOT NULL DEFAULT 0,
  event_id bigint(20) unsigned NULL,
  max_uses int(10) unsigned NULL,
  scope text NULL,
  per varchar(10) NOT NULL DEFAULT 'order',
  expires_at datetime NULL,
  active tinyint(1) NOT NULL DEFAULT 1,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY code (code)
) $c;"
		);

		// v1 → v2 : anciens totaux = sous-totaux.
		if ( '1' === get_option( 'bha_db_version' ) ) {
			$wpdb->query( "UPDATE {$p}bha_orders SET subtotal_cents = total_cents WHERE subtotal_cents = 0" );
		}

		update_option( 'bha_db_version', BHA_DB_VERSION );
		update_option( 'bha_flush_rewrite', 1 ); // nouvelles adresses (application de scan)
	}

	public static function add_roles() {
		if ( ! get_role( 'bha_controller' ) ) {
			add_role( 'bha_controller', 'Contrôleur billetterie', array( 'read' => true, 'bha_scan' => true ) );
		}
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'bha_scan' );
			$admin->add_cap( 'bha_manage' );
		}
	}
}
