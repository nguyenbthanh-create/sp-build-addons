<?php
/**
 * TKD Gala — lien avec la billetterie (02/12/2026) : chaque édition peut être reliée à un événement
 * de l'extension Billetterie HelloAsso. Lecture seule, totaux seulement, par BHA_Api.
 * Sans la billetterie (ou avec une version trop ancienne), rien ne s'affiche.
 */

if ( ! defined( 'ABSPATH' ) ) exit;

class Tkd_Gala_Billetterie {

	public static function disponible(): bool {
		return class_exists( 'BHA_Api' ) && method_exists( 'BHA_Api', 'summary' ) && method_exists( 'BHA_Api', 'events' );
	}

	/** @return array<int,string> événements proposés dans les réglages */
	public static function evenements(): array {
		return self::disponible() ? (array) BHA_Api::events() : [];
	}

	/** Événement relié à une édition (0 = aucun). */
	public static function evenement_id( string $edition ): int {
		$liens = Tkd_Gala_DB::reglages()['billetterie'] ?? [];
		return is_array( $liens ) ? intval( $liens[ $edition ] ?? 0 ) : 0;
	}

	/** Liens de toutes les éditions, celui de $edition remplacé (0 = retiré). */
	public static function liens_avec( string $edition, int $evenement ): array {
		$liens = Tkd_Gala_DB::reglages()['billetterie'] ?? [];
		$liens = is_array( $liens ) ? $liens : [];
		unset( $liens[ $edition ] );
		if ( $evenement > 0 && isset( self::evenements()[ $evenement ] ) ) $liens[ $edition ] = $evenement;
		return $liens;
	}

	/** @return array<string,mixed>|null totaux, ou null si rien n'est relié */
	public static function totaux( string $edition ): ?array {
		$id = self::evenement_id( $edition );
		if ( ! $id || ! self::disponible() ) return null;
		$t = BHA_Api::summary( $id );
		return is_array( $t ) ? $t : null;
	}

	/** Bloc de l'onglet Inscriptions (administrateurs). */
	public static function afficher( string $edition ): void {
		if ( ! self::disponible() ) return;
		$t = self::totaux( $edition );
		if ( ! $t ) {
			echo '<p class="description">🎟️ Billetterie : reliez cette édition à un événement dans l\'onglet Réglages pour voir les billets vendus.</p>';
			return;
		}
		echo '<h2>🎟️ Billetterie <span class="description">' . esc_html( $t['titre'] . ( $t['en_vente'] ? ' · en vente' : ' · ventes fermées' ) ) . '</span></h2><div class="tkd-gala-cartes">';
		foreach ( [
			[ $t['vendus'], 'billets vendus' ], [ $t['invitations'], 'invitations' ], [ $t['retenus'], 'en cours de paiement' ],
			[ $t['restants'], 'places restantes sur ' . $t['capacite'] ], [ $t['entres'], 'entrées contrôlées' ], [ Tkd_Gala_Front::montant( (float) $t['recettes'] ), 'recettes billetterie' ],
		] as $c ) {
			echo '<div class="tkd-gala-carte"><strong>' . esc_html( (string) $c[0] ) . '</strong><span>' . esc_html( $c[1] ) . '</span></div>';
		}
		echo '</div>';
	}
}
