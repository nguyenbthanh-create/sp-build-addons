<?php
defined( 'ABSPATH' ) || exit;

/**
 * Portes d'accès attribuées (2.14.0) : contrôleurs choisis par entrée, porte imposée à une invitation.
 *
 * - Une entrée peut être réservée à des comptes du site (clé « users » de l'entrée). Ces comptes peuvent
 *   scanner l'événement, seulement à leurs entrées, sans avoir le rôle « Contrôleur billetterie ».
 * - Les gestionnaires (bha_manage) gardent toutes les entrées.
 * - Un contrôleur ne scanne qu'à l'entrée attribuée à son compte (choix du président, 2.14.1). Sans attribution,
 *   il ne scanne pas, sauf si l'événement n'a aucune entrée (pas de contrôle de porte).
 */
class BHA_Gates {

	/** [ id d'utilisateur => date du dernier événement publié ou fermé dont il tient une entrée ]. */
	const OPT = 'bha_gate_users';

	public static function init() {
		add_filter( 'user_has_cap', array( __CLASS__, 'grant' ), 10, 4 );
	}

	/** Même fenêtre que l'application : événement non brouillon, à venir ou terminé depuis moins de 2 jours. */
	private static function limit() {
		return gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 2 * DAY_IN_SECONDS );
	}

	public static function is_current( $event ) {
		return 'draft' !== $event->status && $event->starts_at >= self::limit();
	}

	/** Droit de scanner donné aux comptes attribués, le temps de l'événement (rien n'est écrit sur le compte). */
	public static function grant( $allcaps, $caps, $args, $user ) {
		if ( in_array( 'bha_scan', (array) $caps, true ) && empty( $allcaps['bha_scan'] ) && $user instanceof WP_User && $user->ID ) {
			$map = (array) get_option( self::OPT, array() );
			if ( ! empty( $map[ $user->ID ] ) && $map[ $user->ID ] >= self::limit() ) {
				$allcaps['bha_scan'] = true;
			}
		}
		return $allcaps;
	}

	/** À refaire après chaque enregistrement d'un événement. */
	public static function rebuild() {
		$map = array();
		foreach ( (array) BHA_DB::get_events() as $e ) {
			if ( 'draft' === $e->status ) {
				continue;
			}
			foreach ( BHA_DB::decode_entrances( $e->entrances ?? '' ) as $ent ) {
				foreach ( (array) ( $ent['users'] ?? array() ) as $uid ) {
					$map[ (int) $uid ] = max( $map[ (int) $uid ] ?? '', $e->starts_at );
				}
			}
		}
		update_option( self::OPT, $map );
	}

	/** Droit de scanner porté par le rôle du compte (hors attribution). */
	public static function own_scan( $user_id ) {
		$u = get_userdata( $user_id );
		return $u && ! empty( $u->allcaps['bha_scan'] );
	}

	/**
	 * Entrées qu'un compte peut tenir pour un événement.
	 *
	 * @return array|null null = aucun accès ; sinon ids (entrées permises), any (« toutes entrées », sans contrôle)
	 */
	public static function allowed( $event, $user_id ) {
		if ( ! $event || ! $user_id ) {
			return null;
		}
		$ids  = array();
		$mine = array();
		foreach ( $event->entrances_data as $e ) {
			$ids[] = $e['id'];
			if ( in_array( (int) $user_id, array_map( 'intval', (array) ( $e['users'] ?? array() ) ), true ) ) {
				$mine[] = $e['id'];
			}
		}
		if ( user_can( $user_id, 'bha_manage' ) ) {
			return array( 'ids' => $ids, 'any' => true );
		}
		$own = self::own_scan( $user_id );
		if ( $mine && ( $own || self::is_current( $event ) ) ) {
			return array( 'ids' => $mine, 'any' => false );
		}
		if ( ! $own ) {
			return null;
		}
		return array( 'ids' => array(), 'any' => ! $ids );
	}

	/** Porte imposée à une commande ('' = celle de la place). Une porte supprimée ne compte plus. */
	public static function order_gate( $event, $order ) {
		$id = ( $order && 'invitation' === $order->kind ) ? (string) ( $order->entrance ?? '' ) : '';
		return ( '' !== $id && $event && BHA_DB::find_entrance( $event, $id ) ) ? $id : '';
	}

	/** Nom de la porte imposée à une commande, pour le billet et l'e-mail ('' = aucune). */
	public static function order_gate_name( $event, $order ) {
		$id = self::order_gate( $event, $order );
		return '' !== $id ? (string) BHA_DB::find_entrance( $event, $id )['name'] : '';
	}

	/** Un billet passe-t-il par l'une de ces entrées ? Aucune entrée = pas de contrôle de secteur. */
	public static function accepts( $event, array $ids, $section, $gate ) {
		if ( ! $ids ) {
			return true;
		}
		foreach ( $ids as $id ) {
			$e = BHA_DB::find_entrance( $event, $id );
			if ( $e && BHA_DB::entrance_accepts( $e, $section, $gate ) ) {
				return true;
			}
		}
		return false;
	}

	/** « Diriger vers : … » */
	public static function direct( $event, $section, $gate ) {
		$names = BHA_DB::entrances_for( $event, $section, $gate );
		return $names ? 'Diriger vers : ' . implode( ' ou ', $names ) : '';
	}
}
