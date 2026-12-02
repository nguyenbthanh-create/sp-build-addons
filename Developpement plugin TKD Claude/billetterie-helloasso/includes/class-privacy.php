<?php
defined( 'ABSPATH' ) || exit;

/**
 * Données personnelles (RGPD) : export et effacement par adresse e-mail (outils WordPress),
 * et anonymisation automatique après l'événement (réglage « keep_months », 0 = jamais).
 * L'anonymisation garde montants, places et statistiques ; elle est irréversible.
 */
class BHA_Privacy {

	const PAGE = 100;

	public static function init() {
		add_filter(
			'wp_privacy_personal_data_exporters',
			function ( $list ) {
				$list['bha'] = array( 'exporter_friendly_name' => 'Billetterie', 'callback' => array( __CLASS__, 'export' ) );
				return $list;
			}
		);
		add_filter(
			'wp_privacy_personal_data_erasers',
			function ( $list ) {
				$list['bha'] = array( 'eraser_friendly_name' => 'Billetterie', 'callback' => array( __CLASS__, 'erase' ) );
				return $list;
			}
		);
	}

	public static function export( $email, $page = 1 ) {
		global $wpdb;
		$page  = max( 1, (int) $page );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . BHA_DB::t( 'orders' ) . ' WHERE email = %s ORDER BY id LIMIT %d OFFSET %d', $email, self::PAGE, ( $page - 1 ) * self::PAGE ) );
		$items = array();
		foreach ( $rows as $o ) {
			$event = BHA_DB::get_event( $o->event_id );
			$names = array();
			foreach ( BHA_DB::order_tickets( $o->id ) as $t ) {
				$names[] = BHA_DB::attendee( $t, $o ) . ' – ' . BHA_DB::where( $t );
			}
			$items[] = array(
				'group_id'    => 'bha-orders',
				'group_label' => 'Billetterie',
				'item_id'     => 'bha-order-' . (int) $o->id,
				'data'        => array(
					array( 'name' => 'Commande', 'value' => '#' . (int) $o->id . ' du ' . $o->created_at ),
					array( 'name' => 'Événement', 'value' => $event ? $event->title : '' ),
					array( 'name' => 'Nom', 'value' => trim( $o->first_name . ' ' . $o->last_name ) ),
					array( 'name' => 'E-mail', 'value' => $o->email ),
					array( 'name' => 'Téléphone', 'value' => $o->phone ),
					array( 'name' => 'Montant', 'value' => BHA_DB::money( $o->total_cents ) ),
					array( 'name' => 'Billets', 'value' => implode( ', ', $names ) ),
				),
			);
		}
		return array( 'data' => $items, 'done' => count( $rows ) < self::PAGE );
	}

	/** Effacement à la demande : seulement les événements passés (les billets à venir doivent rester contrôlables). */
	public static function erase( $email, $page = 1 ) {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT o.id, e.starts_at FROM ' . BHA_DB::t( 'orders' ) . ' o LEFT JOIN ' . BHA_DB::t( 'events' ) . ' e ON e.id = o.event_id WHERE o.email = %s',
				$email
			)
		);
		$limit = gmdate( 'Y-m-d H:i:s', strtotime( BHA_DB::now() . ' UTC' ) - DAY_IN_SECONDS );
		$past  = array();
		$kept  = 0;
		foreach ( $rows as $r ) {
			if ( $r->starts_at && $r->starts_at >= $limit ) {
				$kept++;
			} else {
				$past[] = (int) $r->id;
			}
		}
		self::anonymize( $past );
		return array(
			'items_removed'  => (bool) $past,
			'items_retained' => $kept > 0,
			'messages'       => $kept ? array( sprintf( 'Billetterie : %d commande(s) pour un événement à venir conservée(s) jusqu\'à sa date.', $kept ) ) : array(),
			'done'           => true,
		);
	}

	/** Anonymisation automatique, par paquets (tâche planifiée). */
	public static function purge() {
		global $wpdb;
		$months = (int) BHA_Settings::get( 'keep_months' );
		if ( $months < 1 ) {
			return;
		}
		$limit = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $months . ' months', strtotime( BHA_DB::now() . ' UTC' ) ) );
		$ids   = $wpdb->get_col(
			$wpdb->prepare(
				'SELECT o.id FROM ' . BHA_DB::t( 'orders' ) . ' o INNER JOIN ' . BHA_DB::t( 'events' ) . " e ON e.id = o.event_id WHERE e.starts_at < %s AND o.email <> '' ORDER BY o.id LIMIT 200",
				$limit
			)
		);
		self::anonymize( $ids );
	}

	private static function anonymize( array $ids ) {
		global $wpdb;
		$ids = implode( ',', array_filter( array_map( 'intval', $ids ) ) );
		if ( '' === $ids ) {
			return;
		}
		$ot = BHA_DB::t( 'orders' );
		$tt = BHA_DB::t( 'tickets' );
		$st = BHA_DB::t( 'scans' );
		// Les messages de scan finissent par « — nom du participant ».
		$wpdb->query( "UPDATE $st s INNER JOIN $tt t ON t.id = s.ticket_id SET s.message = SUBSTRING_INDEX(s.message, ' — ', 1), s.device = '' WHERE t.order_id IN ($ids)" ); // phpcs:ignore WordPress.DB
		$wpdb->query( "UPDATE $tt SET attendee_first = '', attendee_last = '' WHERE order_id IN ($ids)" ); // phpcs:ignore WordPress.DB
		$wpdb->query( "UPDATE $ot SET first_name = 'Anonymisé', last_name = '', email = '', phone = '', message = NULL, note = NULL WHERE id IN ($ids)" ); // phpcs:ignore WordPress.DB
	}
}
