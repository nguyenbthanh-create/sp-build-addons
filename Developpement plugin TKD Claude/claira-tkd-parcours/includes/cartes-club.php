<?php
/**
 * Cartes de révision des keups (1.19.0) : jeu de 58 cartes du club, validé par l'entraîneur principal le 03/12/2026 ;
 * 64 cartes depuis la 1.23.0 (cartes Tchoumjoum Seugui, choix de l'utilisateur du 04/12/2026).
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

/**
 * Couleur de chaque keup (1.19.2), lue dans les grades de TKD Parcours comme « Apprendre par grade » :
 * array( 'e' => array( 15 => array( 'nom' => 'Jaune', 'couleurs' => array( 'jaune' ) ), … ), 'a' => … ).
 * Enfant = groupe « Enfant » ; Ado-Adulte = « Adolescent » ou « Adulte ». Sans Baby, sans Poom ni Dan.
 */
function claira_tkd_cartes_club_couleurs() {
	$out   = array( 'e' => array(), 'a' => array() );
	$grades = get_posts( array( 'post_type' => 'tkd_grade', 'post_status' => 'publish', 'posts_per_page' => -1 ) );
	foreach ( $grades as $g ) {
		if ( claira_tkd_grade_est_baby( $g->ID ) ) {
			continue;
		}
		$rang = (string) get_post_meta( $g->ID, '_claira_tkd_keup_rank', true );
		// Poom (1.24.1, Enfant seulement) : clés 0, -1, -2 comme la liste de l'écran (Il, Y ou Yi, Sam Poom). Les grades
		// s'appellent tous « Rouge / Noire » : étoiles ajoutées comme pour les ceintures rouges (Y Poom ★, Sam Poom ★★).
		$poom = preg_match( '/^\s*(il|yi|y|sam)\s*-?\s*poom\b/i', $rang, $p ) ? array( 'il' => 0, 'yi' => 1, 'y' => 1, 'sam' => 2 )[ strtolower( $p[1] ) ] : null;
		if ( null !== $poom ) {
			if ( ! has_term( 'Enfant', 'tkd_age_group', $g->ID ) ) {
				continue;
			}
			$m = array( 1 => -$poom );
		} elseif ( ! preg_match( '/^\s*(\d{1,2})\s*(e|er)\b(?!.*(dan|poom))/i', $rang, $m ) ) {
			continue;
		}
		list( $nom, $etoiles ) = claira_tkd_split_grade_stars( get_the_title( $g ) );
		if ( null !== $poom && '' === $etoiles ) {
			$etoiles = str_repeat( '★', $poom );
		}
		$couleurs = array();
		foreach ( preg_split( '~\s*/\s*~', strtolower( remove_accents( $nom ) ) ) as $mot ) {
			foreach ( array( 'blanc', 'jaune', 'orange', 'vert', 'violet', 'bleu', 'rouge', 'noir' ) as $c ) {
				if ( false !== strpos( $mot, $c ) ) {
					$couleurs[] = $c;
					break;
				}
			}
		}
		$v = array( 'nom' => trim( $nom . ' ' . $etoiles ), 'couleurs' => $couleurs );
		if ( has_term( 'Enfant', 'tkd_age_group', $g->ID ) ) {
			$out['e'][ (int) $m[1] ] = $v;
		}
		if ( null === $poom && has_term( array( 'Adolescent', 'Adulte' ), 'tkd_age_group', $g->ID ) ) {
			$out['a'][ (int) $m[1] ] = $v;
		}
	}
	return array( 'e' => (object) $out['e'], 'a' => (object) $out['a'] );
}

function claira_tkd_cartes_club_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'titre'      => __( 'Cartes de révision', 'claira-tkd-parcours' ),
		'sous_titre' => __( 'Keups et ceintures noires : tire tes cartes comme à l’examen et entraîne-toi', 'claira-tkd-parcours' ),
	), $atts, 'claira_cartes_club' );

	$v = CLAIRA_TKD_PLUGIN_VERSION;
	wp_enqueue_style( 'claira-tkd-qcm', CLAIRA_TKD_PLUGIN_URL . 'assets/css/qcm-dan.css', array(), $v );
	wp_enqueue_style( 'claira-tkd-kibon', CLAIRA_TKD_PLUGIN_URL . 'assets/css/kibon-dan.css', array( 'claira-tkd-qcm' ), $v );
	wp_enqueue_style( 'claira-tkd-cartes-club', CLAIRA_TKD_PLUGIN_URL . 'assets/css/cartes-club.css', array( 'claira-tkd-kibon' ), $v );
	wp_enqueue_script( 'claira-tkd-cartes-club-donnees', CLAIRA_TKD_PLUGIN_URL . 'data/cartes-club.js', array(), $v, true );
	// Kibon de l'examen Dan (1.20.0) : public ici, comme les keups (choix de l'utilisateur du 04/12/2026, rien de
	// réservé dans un outil de révision). Mêmes fichiers et mêmes noms que la page du QCM (includes/qcm-dan.php).
	wp_enqueue_script( 'claira-tkd-kibon-donnees', CLAIRA_TKD_PLUGIN_URL . 'data/kibon-dan.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-kibon-lexique', CLAIRA_TKD_PLUGIN_URL . 'data/kibon-lexique.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-kibon', CLAIRA_TKD_PLUGIN_URL . 'assets/js/kibon-dan.js', array( 'claira-tkd-kibon-donnees', 'claira-tkd-kibon-lexique' ), $v, true );
	wp_enqueue_script( 'claira-tkd-cartes-club-lexique', CLAIRA_TKD_PLUGIN_URL . 'data/cartes-club-lexique.js', array(), $v, true ); // traduction au toucher (1.21.0)
	wp_enqueue_script( 'claira-tkd-cartes-club', CLAIRA_TKD_PLUGIN_URL . 'assets/js/cartes-club.js', array( 'claira-tkd-cartes-club-donnees', 'claira-tkd-cartes-club-lexique', 'claira-tkd-kibon' ), $v, true );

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
		<div class="claira-cartes-club-app" data-videos="<?php echo esc_attr( wp_json_encode( array( 'poomsae' => $videos['poomsae'] ) ) ); ?>" data-grades="<?php echo esc_attr( wp_json_encode( claira_tkd_cartes_club_couleurs() ) ); ?>">
			<p class="claira-qcm-chargement"><?php esc_html_e( 'Chargement des cartes…', 'claira-tkd-parcours' ); ?></p>
		</div>
		<div class="claira-cartes-dan-app" hidden data-videos="<?php echo esc_attr( wp_json_encode( $videos ) ); ?>"></div>
		<noscript><p><?php esc_html_e( 'Cet outil a besoin de JavaScript.', 'claira-tkd-parcours' ); ?></p></noscript>
	</div>
	<?php
	return ob_get_clean();
}
