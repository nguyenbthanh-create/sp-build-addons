<?php
/**
 * Cartes de révision des keups (1.19.0) : jeu de 58 cartes du club, validé par l'entraîneur principal le 03/12/2026.
 *
 * Shortcode public [claira_cartes_club] : le candidat choisit sa catégorie (Enfant, Ado-Adulte) et son grade visé,
 * puis tire ses cartes parmi les techniques des grades déjà acquis. Aucune donnée personnelle : tout reste dans
 * le navigateur (localStorage), rien n'est envoyé au site. Données : data/cartes-club.js ; écran : assets/js/cartes-club.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Page publique des cartes (lien de l'application du club, sp_build), vide si elle n'existe pas. */
function claira_tkd_cartes_club_page_url() {
	return claira_tkd_qcm_page_avec( 'claira_cartes_club' );
}

function claira_tkd_cartes_club_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'titre'      => __( 'Cartes de révision des keups', 'claira-tkd-parcours' ),
		'sous_titre' => __( 'Tire tes cartes comme au passage de grade et entraîne-toi', 'claira-tkd-parcours' ),
	), $atts, 'claira_cartes_club' );

	$v = CLAIRA_TKD_PLUGIN_VERSION;
	wp_enqueue_style( 'claira-tkd-qcm', CLAIRA_TKD_PLUGIN_URL . 'assets/css/qcm-dan.css', array(), $v );
	wp_enqueue_style( 'claira-tkd-kibon', CLAIRA_TKD_PLUGIN_URL . 'assets/css/kibon-dan.css', array( 'claira-tkd-qcm' ), $v );
	wp_enqueue_style( 'claira-tkd-cartes-club', CLAIRA_TKD_PLUGIN_URL . 'assets/css/cartes-club.css', array( 'claira-tkd-kibon' ), $v );
	wp_enqueue_script( 'claira-tkd-cartes-club-donnees', CLAIRA_TKD_PLUGIN_URL . 'data/cartes-club.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-cartes-club', CLAIRA_TKD_PLUGIN_URL . 'assets/js/cartes-club.js', array( 'claira-tkd-cartes-club-donnees' ), $v, true );

	// Vidéos des poomsae : celles de la vidéothèque du club (Kukkiwon), comme pour le Kibon.
	$videos = claira_tkd_kibon_videos();

	ob_start();
	?>
	<div class="claira-qcm">
		<div class="claira-qcm-head">
			<h2><?php echo esc_html( $atts['titre'] ); ?></h2>
			<?php if ( $atts['sous_titre'] ) : ?>
				<p><?php echo esc_html( $atts['sous_titre'] ); ?></p>
			<?php endif; ?>
		</div>
		<div class="claira-cartes-club-app" data-videos="<?php echo esc_attr( wp_json_encode( array( 'poomsae' => $videos['poomsae'] ) ) ); ?>">
			<p class="claira-qcm-chargement"><?php esc_html_e( 'Chargement des cartes…', 'claira-tkd-parcours' ); ?></p>
		</div>
		<noscript><p><?php esc_html_e( 'Cet outil a besoin de JavaScript.', 'claira-tkd-parcours' ); ?></p></noscript>
	</div>
	<?php
	return ob_get_clean();
}
