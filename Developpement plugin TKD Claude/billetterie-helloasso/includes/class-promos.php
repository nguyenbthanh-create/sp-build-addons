<?php
defined( 'ABSPATH' ) || exit;

/**
 * Codes promo : remise en euros (value = centimes) ou en pourcentage (value = 1 à 100).
 */
class BHA_Promos {

	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . BHA_DB::t( 'promos' ) . ' ORDER BY id DESC' );
	}

	public static function get_by_code( $code ) {
		global $wpdb;
		$code = self::normalize( $code );
		if ( '' === $code ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . BHA_DB::t( 'promos' ) . ' WHERE code = %s', $code ) );
	}

	public static function normalize( $code ) {
		return substr( strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $code ) ), 0, 50 );
	}

	/** Nombre d'utilisations (commandes payées + paiements en cours). */
	public static function uses( $code ) {
		global $wpdb;
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . BHA_DB::t( 'orders' ) . " WHERE promo_code = %s AND ( status = 'paid' OR ( status = 'pending' AND expires_at > %s ) )", $code, BHA_DB::now() ) );
	}

	/**
	 * Vérifie un code pour un événement. Renvoie l'objet promo ou WP_Error.
	 */
	public static function validate( $code, $event_id ) {
		$p = self::get_by_code( $code );
		if ( ! $p || ! $p->active ) {
			return new WP_Error( 'bha_promo', 'Code promo inconnu.' );
		}
		if ( $p->event_id && (int) $p->event_id !== (int) $event_id ) {
			return new WP_Error( 'bha_promo', 'Ce code promo n\'est pas valable pour cet événement.' );
		}
		if ( $p->expires_at && BHA_DB::local_dt( $p->expires_at ) < date_create_immutable( 'now', wp_timezone() ) ) {
			return new WP_Error( 'bha_promo', 'Ce code promo a expiré.' );
		}
		if ( $p->max_uses && self::uses( $p->code ) >= (int) $p->max_uses ) {
			return new WP_Error( 'bha_promo', 'Ce code promo a atteint son nombre maximum d\'utilisations.' );
		}
		return $p;
	}

	/** Tarifs concernés : liste de « zone:tarif » ; vide = tous les billets. */
	public static function scope( $promo ) {
		$s = json_decode( (string) ( $promo->scope ?? '' ), true );
		return is_array( $s ) ? array_values( array_filter( array_map( 'strval', $s ) ) ) : array();
	}

	/**
	 * Calcule la remise sur une liste de billets [ zone, price_id, price (centimes) ].
	 * - pourcentage : appliqué au prix des billets concernés ;
	 * - montant par commande : une fois, plafonné au total des billets concernés ;
	 * - montant par billet : sur chaque billet concerné, plafonné à son prix.
	 *
	 * @return array [ 'amount' => centimes, 'count' => nb de billets concernés ]
	 */
	public static function discount( $promo, array $lines ) {
		if ( ! $promo ) {
			return array( 'amount' => 0, 'count' => 0 );
		}
		$scope = self::scope( $promo );
		$sum   = 0;
		$count = 0;
		$per   = 0;
		foreach ( $lines as $l ) {
			if ( $scope && ! in_array( $l['zone'] . ':' . $l['price_id'], $scope, true ) ) {
				continue;
			}
			$count++;
			$sum += (int) $l['price'];
			$per += min( (int) $promo->value, (int) $l['price'] );
		}
		if ( 'percent' === $promo->type ) {
			$d = (int) round( $sum * min( 100, (int) $promo->value ) / 100 );
		} elseif ( 'ticket' === ( $promo->per ?? 'order' ) ) {
			$d = $per;
		} else {
			$d = $count ? (int) $promo->value : 0;
		}
		return array( 'amount' => max( 0, min( $sum, $d ) ), 'count' => $count );
	}

	public static function describe( $promo ) {
		if ( 'percent' === $promo->type ) {
			return '-' . (int) $promo->value . ' %';
		}
		return '-' . BHA_DB::money( $promo->value ) . ( 'ticket' === ( $promo->per ?? 'order' ) ? ' par billet' : '' );
	}

	/** Libellé lisible des tarifs concernés, ex. « Gradins – Plein tarif ». */
	public static function scope_label( $promo, $event = null ) {
		$scope = self::scope( $promo );
		if ( ! $scope ) {
			return 'Tous les billets';
		}
		$event = $event ? $event : ( $promo->event_id ? BHA_DB::get_event( $promo->event_id ) : null );
		$names = array();
		$zones = $event ? BHA_DB::zones( $event->layout_data ) : array();
		foreach ( $scope as $key ) {
			list( $z, $p ) = array_pad( explode( ':', $key, 2 ), 2, '' );
			$zone    = $zones[ $z ] ?? null;
			$price   = $zone ? BHA_DB::find_price( $zone, $p ) : null;
			$names[] = $zone && $price ? $zone['name'] . ' – ' . $price['name'] : $key . ' (supprimé du plan)';
		}
		return implode( ', ', $names );
	}

	public static function save( $data ) {
		global $wpdb;
		$data['created_at'] = BHA_DB::now();
		return $wpdb->insert( BHA_DB::t( 'promos' ), $data );
	}
}
