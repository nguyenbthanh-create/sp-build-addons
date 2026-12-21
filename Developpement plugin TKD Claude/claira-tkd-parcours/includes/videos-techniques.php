<?php
/**
 * Vidéos des techniques et des cartes (TKD Parcours → Vidéos des techniques).
 *
 * 1.29.0 (06/12/2026) : une vidéo par technique, envoyée sur le site. Le navigateur de l'entraîneur la réduit
 * (720p, 30 images/s, sans le son, 30 s au plus ; assets/js/videos-techniques.js, WebCodecs) ; le serveur ne
 * recompresse pas (pas d'outil vidéo sur l'hébergement mutualisé) : il contrôle (MP4, 10 Mo, 31 s, 1280 px) et
 * range le fichier dans la médiathèque.
 * 1.30.0 (06/12/2026, demande de l'utilisateur) : aussi une vidéo par carte (enchaînement : cartes du club et cartes
 * de Kibon FFTDA du 1er au 5e Dan), et pour l'une comme l'autre, au choix un fichier ou un lien YouTube / Vimeo.
 *
 * Options (clé => array( id = pièce jointe ou 0, url = lien ou '', nom, date )) :
 * - claira_tkd_videos_techniques : clé claira_tkd_cle_technique() ;
 * - claira_tkd_videos_cartes : « R-B3 » (carte du club) ou « 1s3 » (Kibon FFTDA : Dan, groupe s/i/m, numéro ;
 *   les cartes FFTDA du 1er Dan reprises dans les cartes du club utilisent la même clé).
 * Sur les cartes, une vidéo d'ici passe avant un lien de la vidéothèque (techniques) ou de la page QCM Dan (Kibon).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLAIRA_TKD_VTECH_OPTION', 'claira_tkd_videos_techniques' );
define( 'CLAIRA_TKD_VCARTES_OPTION', 'claira_tkd_videos_cartes' );
define( 'CLAIRA_TKD_VTECH_MAX_OCTETS', 10 * 1024 * 1024 );
define( 'CLAIRA_TKD_VTECH_MAX_SECONDES', 31 );
define( 'CLAIRA_TKD_VTECH_MAX_COTE', 1280 );

function claira_tkd_vtech_option( $quoi ) {
	return 'carte' === $quoi ? CLAIRA_TKD_VCARTES_OPTION : CLAIRA_TKD_VTECH_OPTION;
}

/**
 * Clé d'une carte : « D-B1 », « M-J4 », « R-M10 » (club), « 1s3 » … « 5m8 » (Kibon FFTDA) ; '' si invalide.
 * 1.39.0 : module C, « K1 » … « K6 » (contres du Hanbon kyorugi) et « H1-1 » … « H5-5 » (attaques du Hosinsul, Dan-numéro).
 */
function claira_tkd_vtech_cle_carte( $cle ) {
	$cle = trim( (string) $cle );
	return preg_match( '/^(?:[DMR]-[BJM]\d{1,2}|[1-5][sim][1-8]|K[1-6]|H[1-5]-[1-5])$/', $cle ) ? $cle : '';
}

/** Vidéos enregistrées encore valables (fichier présent ou lien reconnu). */
function claira_tkd_vtech_liste( $quoi = 'technique' ) {
	$l = get_option( claira_tkd_vtech_option( $quoi ), array() );
	if ( ! is_array( $l ) ) {
		return array();
	}
	return array_filter( $l, function ( $v ) {
		if ( ! is_array( $v ) ) {
			return false;
		}
		if ( ! empty( $v['id'] ) ) {
			return (bool) get_attached_file( (int) $v['id'] );
		}
		return ! empty( $v['url'] ) && claira_tkd_vt_parse_url( $v['url'] );
	} );
}

/** Pour le navigateur : clé => array( fichier, auteur ) ou array( lecteur, lien, auteur ). */
function claira_tkd_vtech_pour_cartes( $quoi = 'technique' ) {
	$out = array();
	foreach ( claira_tkd_vtech_liste( $quoi ) as $cle => $v ) {
		if ( ! empty( $v['id'] ) ) {
			$url = wp_get_attachment_url( (int) $v['id'] );
			if ( $url ) {
				$out[ $cle ] = array( 'fichier' => $url, 'auteur' => 'Vidéo du club' );
			}
		} else {
			$out[ $cle ] = claira_tkd_kibon_lecteur( claira_tkd_vt_parse_url( $v['url'] ) ) + array( 'auteur' => '' );
		}
	}
	return $out;
}

function claira_tkd_vtech_register_admin_menu() {
	$hook = add_submenu_page(
		'claira-tkd-parcours',
		__( 'Vidéos des techniques et des cartes', 'claira-tkd-parcours' ),
		__( 'Vidéos des techniques', 'claira-tkd-parcours' ),
		'upload_files',
		'claira-tkd-videos-techniques',
		'claira_tkd_vtech_render_admin_page'
	);
	add_action( "load-{$hook}", 'claira_tkd_vtech_process_admin_form' );
	add_action( "load-{$hook}", 'claira_tkd_vtech_enqueue' );
}

function claira_tkd_vtech_admin_url( $args = array() ) {
	return add_query_arg( $args, admin_url( 'admin.php?page=claira-tkd-videos-techniques' ) );
}

function claira_tkd_vtech_enqueue() {
	$v = CLAIRA_TKD_PLUGIN_VERSION;
	wp_enqueue_script( 'claira-tkd-cartes-club-lexique', CLAIRA_TKD_PLUGIN_URL . 'data/cartes-club-lexique.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-kibon-lexique', CLAIRA_TKD_PLUGIN_URL . 'data/kibon-lexique.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-cartes-club-donnees', CLAIRA_TKD_PLUGIN_URL . 'data/cartes-club.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-kibon-donnees', CLAIRA_TKD_PLUGIN_URL . 'data/kibon-dan.js', array(), $v, true );
	wp_enqueue_script( 'claira-tkd-videos-techniques', CLAIRA_TKD_PLUGIN_URL . 'assets/js/videos-techniques.js', array( 'claira-tkd-cartes-club-lexique', 'claira-tkd-kibon-lexique', 'claira-tkd-cartes-club-donnees', 'claira-tkd-kibon-donnees' ), $v, true );
	$noms = function ( $x ) { return $x['nom']; };
	wp_localize_script( 'claira-tkd-videos-techniques', 'ClairaVideosTechniques', array(
		'ajax'        => admin_url( 'admin-ajax.php' ),
		'nonce'       => wp_create_nonce( 'claira_tkd_vtech' ),
		'maxOctets'   => CLAIRA_TKD_VTECH_MAX_OCTETS,
		'maxSecondes' => CLAIRA_TKD_VTECH_MAX_SECONDES - 1,
		'existantes'  => array_map( $noms, claira_tkd_vtech_liste( 'technique' ) ),
		'cartes'      => array_map( $noms, claira_tkd_vtech_liste( 'carte' ) ),
	) );
}

/** Suppression (formulaire classique, avant l'envoi des en-têtes). */
function claira_tkd_vtech_process_admin_form() {
	if ( ! isset( $_POST['claira_tkd_vtech_supprimer'] ) ) {
		return;
	}
	if ( ! current_user_can( 'upload_files' ) ) {
		wp_die( esc_html__( "Vous n'avez pas les droits nécessaires.", 'claira-tkd-parcours' ) );
	}
	check_admin_referer( 'claira_tkd_vtech_supprimer' );
	$quoi  = isset( $_POST['quoi'] ) && 'carte' === $_POST['quoi'] ? 'carte' : 'technique';
	$brut  = sanitize_text_field( wp_unslash( $_POST['claira_tkd_vtech_supprimer'] ) );
	$cle   = 'carte' === $quoi ? claira_tkd_vtech_cle_carte( $brut ) : preg_replace( '/[^A-Z]/', '', strtoupper( $brut ) );
	$liste = get_option( claira_tkd_vtech_option( $quoi ), array() );
	if ( $cle && isset( $liste[ $cle ] ) ) {
		if ( ! empty( $liste[ $cle ]['id'] ) ) {
			wp_delete_attachment( (int) $liste[ $cle ]['id'], true );
		}
		unset( $liste[ $cle ] );
		update_option( claira_tkd_vtech_option( $quoi ), $liste, false );
	}
	wp_safe_redirect( claira_tkd_vtech_admin_url( array( 'vtech_msg' => 'supprimee' ) ) );
	exit;
}

/** Envoi (AJAX) : fichier déjà réduit par le navigateur, ou lien YouTube / Vimeo ; contrôles du serveur en dernier recours. */
function claira_tkd_vtech_ajax_envoi() {
	if ( ! current_user_can( 'upload_files' ) || ! check_ajax_referer( 'claira_tkd_vtech', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Droits insuffisants ou page expirée : recharge la page.' ), 403 );
	}
	$quoi = isset( $_POST['quoi'] ) && 'carte' === $_POST['quoi'] ? 'carte' : 'technique';
	$nom  = isset( $_POST['technique'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['technique'] ) ) ) : '';
	if ( 'carte' === $quoi ) {
		$cle = claira_tkd_vtech_cle_carte( isset( $_POST['carte'] ) ? sanitize_text_field( wp_unslash( $_POST['carte'] ) ) : '' );
		if ( '' === $cle ) {
			wp_send_json_error( array( 'message' => 'Choisis la carte.' ) );
		}
		$nom = '' !== $nom ? mb_substr( $nom, 0, 200 ) : $cle;
	} else {
		$cle = function_exists( 'claira_tkd_cle_technique' ) ? claira_tkd_cle_technique( $nom ) : '';
		if ( '' === $cle || strlen( $nom ) > 120 ) {
			wp_send_json_error( array( 'message' => 'Indique le nom de la technique.' ) );
		}
	}

	$lien = isset( $_POST['lien'] ) ? trim( esc_url_raw( wp_unslash( $_POST['lien'] ) ) ) : '';
	$id   = 0;
	if ( '' !== $lien ) {
		if ( ! claira_tkd_vt_parse_url( $lien ) ) {
			wp_send_json_error( array( 'message' => 'Lien non reconnu : colle l’adresse d’une vidéo YouTube ou Vimeo.' ) );
		}
	} else {
		$id = claira_tkd_vtech_recevoir_fichier( $nom );
	}

	// Remplacement : l'ancien fichier de cette technique ou carte est retiré de la médiathèque.
	$option = claira_tkd_vtech_option( $quoi );
	$liste  = get_option( $option, array() );
	$liste  = is_array( $liste ) ? $liste : array();
	if ( ! empty( $liste[ $cle ]['id'] ) && (int) $liste[ $cle ]['id'] !== (int) $id ) {
		wp_delete_attachment( (int) $liste[ $cle ]['id'], true );
	}
	$liste[ $cle ] = array( 'id' => (int) $id, 'url' => $id ? '' : $lien, 'nom' => $nom, 'date' => current_time( 'mysql' ) );
	ksort( $liste );
	update_option( $option, $liste, false );
	wp_send_json_success( array( 'message' => ( $id ? 'Vidéo enregistrée' : 'Lien enregistré' ) . ' pour « ' . $nom . ' ».' ) );
}

/** Contrôle et range le fichier reçu ; renvoie l'identifiant de la pièce jointe (ou répond une erreur). */
function claira_tkd_vtech_recevoir_fichier( $nom ) {
	if ( empty( $_FILES['video'] ) || ! is_array( $_FILES['video'] ) || UPLOAD_ERR_OK !== (int) $_FILES['video']['error'] ) {
		$err = isset( $_FILES['video']['error'] ) ? (int) $_FILES['video']['error'] : -1;
		wp_send_json_error( array( 'message' => in_array( $err, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ? 'Fichier trop lourd pour le serveur.' : 'Fichier non reçu.' ) );
	}
	$tmp    = $_FILES['video']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- fichier temporaire de PHP.
	$taille = (int) $_FILES['video']['size'];
	if ( $taille <= 0 || $taille > CLAIRA_TKD_VTECH_MAX_OCTETS ) {
		wp_send_json_error( array( 'message' => 'Vidéo trop lourde : 10 Mo au plus.' ) );
	}
	// Signature MP4 : « ftyp » aux octets 4 à 8.
	$h     = fopen( $tmp, 'rb' );
	$debut = $h ? fread( $h, 12 ) : '';
	if ( $h ) {
		fclose( $h );
	}
	if ( 'ftyp' !== substr( (string) $debut, 4, 4 ) ) {
		wp_send_json_error( array( 'message' => 'Ce n’est pas une vidéo MP4.' ) );
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$meta = wp_read_video_metadata( $tmp );
	if ( is_array( $meta ) ) {
		if ( ! empty( $meta['length'] ) && (float) $meta['length'] > CLAIRA_TKD_VTECH_MAX_SECONDES ) {
			wp_send_json_error( array( 'message' => 'Vidéo trop longue : 30 secondes au plus.' ) );
		}
		if ( ( ! empty( $meta['width'] ) && (int) $meta['width'] > CLAIRA_TKD_VTECH_MAX_COTE ) || ( ! empty( $meta['height'] ) && (int) $meta['height'] > CLAIRA_TKD_VTECH_MAX_COTE ) ) {
			wp_send_json_error( array( 'message' => 'Image trop grande : 720p au plus.' ) );
		}
	}
	$_FILES['video']['name'] = 'video-' . sanitize_title( mb_substr( $nom, 0, 60 ) ) . '.mp4';
	$_FILES['video']['type'] = 'video/mp4';
	$id = media_handle_upload( 'video', 0, array( 'post_title' => 'Vidéo : ' . $nom ), array( 'test_form' => false, 'mimes' => array( 'mp4' => 'video/mp4' ) ) );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => 'Enregistrement refusé : ' . $id->get_error_message() ) );
	}
	return (int) $id;
}

/** Tableau des vidéos enregistrées (techniques ou cartes). */
function claira_tkd_vtech_tableau( $quoi, $titre, $vide ) {
	$liste = claira_tkd_vtech_liste( $quoi );
	echo '<h2>' . esc_html( sprintf( '%s (%d)', $titre, count( $liste ) ) ) . '</h2>';
	if ( ! $liste ) {
		echo '<p>' . esc_html( $vide ) . '</p>';
		return;
	}
	?>
	<table class="widefat striped" style="max-width:1000px;">
		<thead><tr><th><?php echo esc_html( 'carte' === $quoi ? __( 'Carte', 'claira-tkd-parcours' ) : __( 'Technique', 'claira-tkd-parcours' ) ); ?></th><th><?php esc_html_e( 'Vidéo', 'claira-tkd-parcours' ); ?></th><th><?php esc_html_e( 'Poids', 'claira-tkd-parcours' ); ?></th><th><?php esc_html_e( 'Enregistrée le', 'claira-tkd-parcours' ); ?></th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $liste as $cle => $v ) : ?>
			<?php $f = ! empty( $v['id'] ) ? get_attached_file( (int) $v['id'] ) : ''; ?>
			<tr>
				<td><strong><?php echo esc_html( $v['nom'] ); ?></strong></td>
				<td>
					<?php if ( ! empty( $v['id'] ) ) : ?>
						<video src="<?php echo esc_url( wp_get_attachment_url( (int) $v['id'] ) ); ?>" controls muted playsinline preload="metadata" style="max-width:240px;max-height:160px;"></video>
					<?php else : ?>
						<a href="<?php echo esc_url( $v['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Lien YouTube / Vimeo', 'claira-tkd-parcours' ); ?></a>
					<?php endif; ?>
				</td>
				<td><?php echo esc_html( $f && file_exists( $f ) ? size_format( filesize( $f ), 1 ) : '—' ); ?></td>
				<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $v['date'] ) ); ?></td>
				<td>
					<form method="post" onsubmit="return confirm('<?php echo esc_js( sprintf( __( 'Supprimer définitivement la vidéo de « %s » ? Un fichier envoyé est effacé de la médiathèque.', 'claira-tkd-parcours' ), $v['nom'] ) ); ?>');">
						<?php wp_nonce_field( 'claira_tkd_vtech_supprimer' ); ?>
						<input type="hidden" name="quoi" value="<?php echo esc_attr( $quoi ); ?>" />
						<button type="submit" class="button button-link-delete" name="claira_tkd_vtech_supprimer" value="<?php echo esc_attr( $cle ); ?>"><?php esc_html_e( 'Supprimer', 'claira-tkd-parcours' ); ?></button>
					</form>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php
}

function claira_tkd_vtech_render_admin_page() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return;
	}
	?>
	<div class="wrap claira-vtech">
		<h1><?php esc_html_e( 'Vidéos des techniques et des cartes', 'claira-tkd-parcours' ); ?></h1>
		<?php if ( isset( $_GET['vtech_msg'] ) && 'supprimee' === $_GET['vtech_msg'] ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Vidéo supprimée.', 'claira-tkd-parcours' ); ?></p></div>
		<?php endif; ?>
		<p style="max-width:760px;"><?php esc_html_e( 'Une vidéo pour une technique (affichée quand on touche la technique sur les cartes) ou pour une carte entière, c’est-à-dire l’enchaînement (affichée sous la carte pendant le passage). Cartes du club, cartes de Kibon FFTDA du 1er au 5e Dan, et cartes du module C (Hanbon kyorugi, Hosinsul).', 'claira-tkd-parcours' ); ?></p>
		<p style="max-width:760px;"><?php esc_html_e( 'Au choix : un fichier, que ton navigateur réduit avant l’envoi (720p, sans le son, 30 secondes au plus ; la vidéo d’origine reste sur ton appareil), ou un lien YouTube / Vimeo.', 'claira-tkd-parcours' ); ?></p>
		<p style="max-width:760px;"><em><?php esc_html_e( 'Enfants filmés : il faut l’autorisation des parents.', 'claira-tkd-parcours' ); ?></em></p>

		<h2><?php esc_html_e( 'Ajouter ou remplacer une vidéo', 'claira-tkd-parcours' ); ?></h2>
		<div id="claira-vtech-app" class="card" style="max-width:760px;">
			<p><?php esc_html_e( 'Cet outil a besoin de JavaScript.', 'claira-tkd-parcours' ); ?></p>
		</div>

		<?php
		claira_tkd_vtech_tableau( 'carte', __( 'Vidéos des cartes (enchaînements)', 'claira-tkd-parcours' ), __( 'Aucune vidéo de carte pour le moment.', 'claira-tkd-parcours' ) );
		claira_tkd_vtech_tableau( 'technique', __( 'Vidéos des techniques', 'claira-tkd-parcours' ), __( 'Aucune vidéo de technique pour le moment.', 'claira-tkd-parcours' ) );
		?>
	</div>
	<?php
}
