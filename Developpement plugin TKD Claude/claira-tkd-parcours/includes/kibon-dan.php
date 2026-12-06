<?php
/**
 * Kibon et poomsae de l'examen Dan (1.17.0) : vidéos.
 *
 * - Kibon : un lien YouTube / Vimeo facultatif par carte (option CLAIRA_TKD_KIBON_VIDEOS),
 *   saisi dans TKD Parcours > QCM Dan ; plusieurs cartes peuvent avoir le même lien.
 * - Poomsae : vidéos de la vidéothèque, lues telles quelles (source actuelle : Kukkiwon).
 *   Rien n'est copié ni remplacé ici : si la vidéothèque change, l'outil suit.
 *
 * Les cartes sont décrites dans data/kibon-dan.js ; identifiant d'une carte = Dan (1 à 5),
 * groupe (s, i, m), numéro (1 à 8) : « 1s3 ».
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const CLAIRA_TKD_KIBON_VIDEOS = 'claira_tkd_kibon_videos';

/** Liens enregistrés : identifiant de carte => adresse. */
function claira_tkd_kibon_liens() {
	$liens = get_option( CLAIRA_TKD_KIBON_VIDEOS, array() );
	return is_array( $liens ) ? $liens : array();
}

/** Lecteur et lien d'une vidéo, pour kibon-dan.js. */
function claira_tkd_kibon_lecteur( $video ) {
	return array(
		'lecteur' => claira_tkd_vt_embed_url( $video ),
		'lien'    => claira_tkd_vt_watch_url( $video ),
	);
}

/** Clé d'un poomsae d'après le titre de la vidéo : t1 à t8, koryo, keumgang, taebaek, pyongwon ; vide si inconnu. */
function claira_tkd_kibon_cle_poomsae( $titre ) {
	$t = strtolower( remove_accents( (string) $titre ) );
	if ( preg_match( '/\btaegeu[kg]\D*([1-8])(?!\d)/', $t, $m ) ) {
		return 't' . $m[1];
	}
	foreach ( array( 'koryo' => '/\bkoryo\b/', 'keumgang' => '/\bkeumgan?g\b/', 'taebaek' => '/\btaeb(a)?ek\b/', 'pyongwon' => '/\bpy[eo]+ng?\s?won\b/' ) as $cle => $motif ) {
		if ( preg_match( $motif, $t ) ) {
			return $cle;
		}
	}
	return '';
}

/**
 * Données transmises au navigateur : array( 'kibon' => …, 'poomsae' => …, 'techniques' => … ).
 * 1.28.0 : 'techniques' = vidéos du thème « Techniques » de la vidéothèque dont le titre saisi est le nom d'une
 * technique (« Dolyeu Tchagui », éventuellement suivi de « - … ») ; clé claira_tkd_cle_technique(), la même pour
 * les cartes du club et les cartes FFTDA.
 */
function claira_tkd_kibon_videos() {
	$out = array( 'kibon' => array(), 'poomsae' => array(), 'techniques' => array(), 'cartes' => array() );
	foreach ( claira_tkd_kibon_liens() as $id => $url ) {
		$video = claira_tkd_vt_parse_url( $url );
		if ( $video ) {
			$out['kibon'][ $id ] = claira_tkd_kibon_lecteur( $video );
		}
	}
	// Vidéothèque : cache seulement, aucune requête vers YouTube pendant l'affichage.
	foreach ( claira_tkd_vt_collecter( 0 ) as $v ) {
		$cle = ( 'poomsae' === $v['theme'] && ! $v['masquee'] ) ? claira_tkd_kibon_cle_poomsae( $v['titre'] ) : '';
		if ( $cle && ! isset( $out['poomsae'][ $cle ] ) ) {
			$out['poomsae'][ $cle ] = claira_tkd_kibon_lecteur( $v ) + array( 'auteur' => $v['auteur'] );
		}
		$tech = ( 'techniques' === $v['theme'] && ! $v['masquee'] && ! empty( $v['titre_saisi'] ) ) ? claira_tkd_cle_technique( $v['titre_saisi'] ) : '';
		if ( $tech && ! isset( $out['techniques'][ $tech ] ) ) {
			$out['techniques'][ $tech ] = claira_tkd_kibon_lecteur( $v ) + array( 'auteur' => $v['auteur'] );
		}
	}
	// 1.29.0 : vidéos envoyées sur le site (TKD Parcours → Vidéos des techniques), prioritaires sur YouTube.
	if ( function_exists( 'claira_tkd_vtech_pour_cartes' ) ) {
		$out['techniques'] = array_merge( $out['techniques'], claira_tkd_vtech_pour_cartes() );
		// 1.30.0 : vidéo d'une carte entière (enchaînement) ; Kibon FFTDA (« 1s3 ») : passe avant le lien de la page QCM Dan.
		$out['cartes'] = claira_tkd_vtech_pour_cartes( 'carte' );
		foreach ( $out['cartes'] as $k => $v ) {
			if ( preg_match( '/^[1-5][sim][1-8]$/', $k ) ) {
				$out['kibon'][ $k ] = $v;
			}
		}
	}
	// Objets JSON même vides.
	$out['kibon']   = (object) $out['kibon'];
	$out['poomsae'] = (object) $out['poomsae'];
	$out['techniques'] = (object) $out['techniques'];
	$out['cartes'] = (object) $out['cartes'];
	return $out;
}

/** Enregistre les liens du formulaire ; renvoie le nombre de liens refusés (adresse non reconnue). */
function claira_tkd_kibon_enregistrer( $brut ) {
	$liens   = array();
	$refuses = 0;
	foreach ( (array) $brut as $id => $url ) {
		$url = trim( (string) $url );
		if ( '' === $url || ! preg_match( '/^[1-5][sim][1-8]$/', (string) $id ) ) {
			continue;
		}
		$video = claira_tkd_vt_parse_url( $url );
		if ( $video ) {
			$liens[ $id ] = claira_tkd_vt_watch_url( $video );
		} else {
			$refuses++;
		}
	}
	update_option( CLAIRA_TKD_KIBON_VIDEOS, $liens, false );
	return $refuses;
}

/** Formulaire des liens (tableau de bord). Les noms des cartes sont complétés par kibon-dan.js. */
function claira_tkd_kibon_formulaire() {
	$liens   = claira_tkd_kibon_liens();
	$groupes = array(
		's' => __( 'Membres supérieurs', 'claira-tkd-parcours' ),
		'i' => __( 'Membres inférieurs', 'claira-tkd-parcours' ),
		'm' => __( 'Mixte', 'claira-tkd-parcours' ),
	);
	?>
	<h3 id="claira-kibon-videos"><?php esc_html_e( 'Vidéos des cartes de Kibon', 'claira-tkd-parcours' ); ?></h3>
	<p class="description"><?php esc_html_e( "Collez un lien YouTube ou Vimeo (une vidéo « non répertoriée » convient). Le bouton « Voir la vidéo » n'apparaît que sur les cartes qui ont un lien. Les liens sont lisibles dans la page : pas de vidéo à garder confidentielle.", 'claira-tkd-parcours' ); ?></p>
	<form method="post" action="<?php echo esc_url( claira_tkd_qcm_admin_url() ); ?>">
		<?php wp_nonce_field( 'claira_tkd_qcm_action', 'claira_tkd_qcm_nonce' ); ?>
		<input type="hidden" name="claira_tkd_qcm_action" value="kibon_videos">
		<?php for ( $dan = 1; $dan <= 5; $dan++ ) : ?>
			<?php
			$nb = count( array_filter( array_keys( $liens ), static function ( $id ) use ( $dan ) {
				return 0 === strpos( (string) $id, (string) $dan );
			} ) );
			?>
			<details class="claira-kibon-liens">
				<summary><?php echo esc_html( sprintf( /* translators: 1: Dan, 2: nombre */ __( '%1$s : %2$d vidéo(s) sur 24', 'claira-tkd-parcours' ), 1 === $dan ? '1er Dan' : $dan . 'e Dan', $nb ) ); ?></summary>
				<?php foreach ( $groupes as $g => $nom ) : ?>
					<h4><?php echo esc_html( $nom ); ?></h4>
					<?php for ( $n = 1; $n <= 8; $n++ ) : ?>
						<?php $id = $dan . $g . $n; ?>
						<p><label><span data-kibon-carte="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $n ); ?></span>
							<input type="url" class="regular-text" name="kibon[<?php echo esc_attr( $id ); ?>]" value="<?php echo esc_attr( $liens[ $id ] ?? '' ); ?>" placeholder="https://youtu.be/…"></label></p>
					<?php endfor; ?>
				<?php endforeach; ?>
			</details>
		<?php endfor; ?>
		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Enregistrer les vidéos', 'claira-tkd-parcours' ); ?></button></p>
	</form>
	<?php
}
