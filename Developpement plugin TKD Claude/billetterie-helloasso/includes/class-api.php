<?php
defined( 'ABSPATH' ) || exit;

/**
 * Porte d'entrée documentée pour les autres extensions du club (TKD Gala, et TKD Projets à travers elle).
 * Lecture seule, totaux seulement : aucun nom, e-mail ni téléphone ne sort d'ici.
 * Ne pas renommer ces méthodes ni leurs clés sans adapter tkd-gala/includes/class-gala-billetterie.php.
 */
class BHA_Api {

	const VERSION = '1.0';

	/** @return array<int,string> id => « Titre — jj/mm/aaaa » */
	public static function events() {
		$out = array();
		foreach ( BHA_DB::get_events() as $e ) {
			$out[ (int) $e->id ] = $e->title . ' — ' . mysql2date( 'd/m/Y', $e->starts_at );
		}
		return $out;
	}

	/** Totaux d'un événement, ou null s'il n'existe pas. */
	public static function summary( $event_id ) {
		global $wpdb;
		$event = BHA_DB::get_event( (int) $event_id );
		if ( ! $event ) {
			return null;
		}
		$s     = BHA_DB::event_stats( $event->id );
		$cap   = BHA_DB::capacity( $event );
		// Places occupées : tout ce qui est verrouillé, hors menus enfants en supplément d'une table.
		$taken = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . BHA_DB::t( 'tickets' ) . " WHERE event_id = %d AND seat_lock IS NOT NULL AND seat_id NOT REGEXP ':E[0-9]+$'", $event->id ) );
		return array(
			'titre'       => (string) $event->title,
			'date'        => (string) $event->starts_at,
			'en_vente'    => BHA_DB::sales_open( $event ),
			'capacite'    => $cap,
			'vendus'      => max( 0, $s['sold'] - $s['invitations'] ),
			'invitations' => $s['invitations'],
			'retenus'     => $s['held'],
			'restants'    => max( 0, $cap - $taken ),
			'entres'      => $s['used'],
			'recettes'    => round( $s['revenue'] / 100, 2 ),
		);
	}
}
