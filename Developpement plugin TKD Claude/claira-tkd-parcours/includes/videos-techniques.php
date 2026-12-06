<?php
/**
 * 1.29.0 — Vidéos des techniques envoyées sur le site (demande de l'utilisateur, 06/12/2026).
 *
 * TKD Parcours → Vidéos des techniques : l'entraîneur choisit une vidéo, son navigateur la réduit (720p, 30 images/s,
 * sans le son, 30 s au plus ; assets/js/videos-techniques.js, WebCodecs) puis l'envoie. Le serveur ne recompresse pas
 * (pas d'outil vidéo sur l'hébergement mutualisé) : il contrôle (MP4, 10 Mo, 31 s, 1280 px) et range le fichier dans
 * la médiathèque. Toucher la technique sur les cartes (club ou Kibon FFTDA) lit ce fichier ; il passe avant un lien
 * YouTube de la vidéothèque pour la même technique.
 *
 * Option claira_tkd_videos_techniques : clé claira_tkd_cle_technique() => array( id (pièce jointe), nom, date ).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLAIRA_TKD_VTECH_OPTION', 'claira_tkd_videos_techniques' );
define( 'CLAIRA_TKD_VTECH_MAX_OCTETS', 10 * 1024 * 1024 );
define( 'CLAIRA_TKD_VTECH_MAX_SECONDES', 31 );
define( 'CLAIRA_TKD_VTECH_MAX_COTE', 1280 );

/** Vidéos enregistrées dont le fichier existe encore. */
function claira_tkd_vtech_liste() {
	$l = get_option( CLAIRA_TKD_VTECH_OPTION, array() );
	if ( ! is_array( $l ) ) {
		return array();
	}
	return array_filter( $l, function ( $v ) {
		return is_array( $v ) && ! empty( $v['id'] ) && get_attached_file( (int) $v['id'] );
	} );
}

/** Pour le navigateur : clé => array( fichier, auteur ). */
function claira_tkd_vtech_pour_cartes() {
	$out = array();
	foreach ( claira_tkd_vtech_liste() as $cle => $v ) {
		$url = wp_get_attachment_url( (int) $v['id'] );
		if ( $url ) {
			$out[ $cle ] = array( 'fichier' => $url, 'auteur' => 'Vidéo du club' );
		}
	}
	return $out;
}

function claira_tkd_vtech_register_admin_menu() {
	$hook = add_submenu_page(
		'claira-tkd-parcours',
		__( 'Vidéos des techniques', 'claira-tkd-parcours' ),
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
	wp_enqueue_script( 'claira-tkd-videos-techniques', CLAIRA_TKD_PLUGIN_URL . 'assets/js/videos-techniques.js', array( 'claira-tkd-cartes-club-lexique', 'claira-tkd-kibon-lexique' ), $v, true );
	wp_localize_script( 'claira-tkd-videos-techniques', 'ClairaVideosTechniques', array(
		'ajax'       => admin_url( 'admin-ajax.php' ),
		'nonce'      => wp_create_nonce( 'claira_tkd_vtech' ),
		'maxOctets'  => CLAIRA_TKD_VTECH_MAX_OCTETS,
		'maxSecondes' => CLAIRA_TKD_VTECH_MAX_SECONDES - 1,
		'existantes' => array_map( function ( $x ) { return $x['nom']; }, claira_tkd_vtech_liste() ),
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
	$cle   = preg_replace( '/[^A-Z]/', '', strtoupper( sanitize_text_field( wp_unslash( $_POST['claira_tkd_vtech_supprimer'] ) ) ) );
	$liste = get_option( CLAIRA_TKD_VTECH_OPTION, array() );
	if ( isset( $liste[ $cle ] ) ) {
		wp_delete_attachment( (int) $liste[ $cle ]['id'], true );
		unset( $liste[ $cle ] );
		update_option( CLAIRA_TKD_VTECH_OPTION, $liste, false );
	}
	wp_safe_redirect( claira_tkd_vtech_admin_url( array( 'vtech_msg' => 'supprimee' ) ) );
	exit;
}

/** Envoi (AJAX) : fichier déjà réduit par le navigateur ; contrôles du serveur en dernier recours. */
function claira_tkd_vtech_ajax_envoi() {
	if ( ! current_user_can( 'upload_files' ) || ! check_ajax_referer( 'claira_tkd_vtech', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => 'Droits insuffisants ou page expirée : recharge la page.' ), 403 );
	}
	$nom = isset( $_POST['technique'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['technique'] ) ) ) : '';
	$cle = function_exists( 'claira_tkd_cle_technique' ) ? claira_tkd_cle_technique( $nom ) : '';
	if ( '' === $cle || strlen( $nom ) > 120 ) {
		wp_send_json_error( array( 'message' => 'Indique le nom de la technique.' ) );
	}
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
	$h = fopen( $tmp, 'rb' );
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

	$_FILES['video']['name'] = 'technique-' . sanitize_title( $nom ) . '.mp4';
	$_FILES['video']['type'] = 'video/mp4';
	$id = media_handle_upload( 'video', 0, array( 'post_title' => 'Technique : ' . $nom ), array( 'test_form' => false, 'mimes' => array( 'mp4' => 'video/mp4' ) ) );
	if ( is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => 'Enregistrement refusé : ' . $id->get_error_message() ) );
	}

	// Remplacement : l'ancien fichier de cette technique est retiré de la médiathèque.
	$liste = get_option( CLAIRA_TKD_VTECH_OPTION, array() );
	$liste = is_array( $liste ) ? $liste : array();
	if ( isset( $liste[ $cle ]['id'] ) && (int) $liste[ $cle ]['id'] !== (int) $id ) {
		wp_delete_attachment( (int) $liste[ $cle ]['id'], true );
	}
	$liste[ $cle ] = array( 'id' => (int) $id, 'nom' => $nom, 'date' => current_time( 'mysql' ) );
	ksort( $liste );
	update_option( CLAIRA_TKD_VTECH_OPTION, $liste, false );
	wp_send_json_success( array( 'message' => 'Vidéo enregistrée pour « ' . $nom . ' ».', 'url' => wp_get_attachment_url( $id ) ) );
}

function claira_tkd_vtech_render_admin_page() {
	if ( ! current_user_can( 'upload_files' ) ) {
		return;
	}
	$liste = claira_tkd_vtech_liste();
	?>
	<div class="wrap claira-vtech">
		<h1><?php esc_html_e( 'Vidéos des techniques', 'claira-tkd-parcours' ); ?></h1>
		<?php if ( isset( $_GET['vtech_msg'] ) && 'supprimee' === $_GET['vtech_msg'] ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Vidéo supprimée.', 'claira-tkd-parcours' ); ?></p></div>
		<?php endif; ?>
		<p style="max-width:760px;"><?php esc_html_e( 'Une courte vidéo par technique : elle s’affiche quand on touche la technique sur les cartes de révision (club et Kibon FFTDA). Ton navigateur réduit la vidéo avant l’envoi (720p, sans le son, 30 secondes au plus), la vidéo d’origine reste sur ton appareil.', 'claira-tkd-parcours' ); ?></p>
		<p style="max-width:760px;"><em><?php esc_html_e( 'Enfants filmés : il faut l’autorisation des parents.', 'claira-tkd-parcours' ); ?></em></p>

		<h2><?php esc_html_e( 'Ajouter ou remplacer une vidéo', 'claira-tkd-parcours' ); ?></h2>
		<div id="claira-vtech-app" class="card" style="max-width:760px;">
			<p><?php esc_html_e( 'Cet outil a besoin de JavaScript.', 'claira-tkd-parcours' ); ?></p>
		</div>

		<h2><?php echo esc_html( sprintf( __( 'Vidéos enregistrées (%d)', 'claira-tkd-parcours' ), count( $liste ) ) ); ?></h2>
		<?php if ( ! $liste ) : ?>
			<p><?php esc_html_e( 'Aucune vidéo pour le moment.', 'claira-tkd-parcours' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:960px;">
				<thead><tr><th><?php esc_html_e( 'Technique', 'claira-tkd-parcours' ); ?></th><th><?php esc_html_e( 'Vidéo', 'claira-tkd-parcours' ); ?></th><th><?php esc_html_e( 'Poids', 'claira-tkd-parcours' ); ?></th><th><?php esc_html_e( 'Envoyée le', 'claira-tkd-parcours' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( $liste as $cle => $v ) : $f = get_attached_file( (int) $v['id'] ); ?>
					<tr>
						<td><strong><?php echo esc_html( $v['nom'] ); ?></strong></td>
						<td><video src="<?php echo esc_url( wp_get_attachment_url( (int) $v['id'] ) ); ?>" controls muted playsinline preload="metadata" style="max-width:240px;max-height:160px;"></video></td>
						<td><?php echo esc_html( $f && file_exists( $f ) ? size_format( filesize( $f ), 1 ) : '—' ); ?></td>
						<td><?php echo esc_html( mysql2date( 'd/m/Y H:i', $v['date'] ) ); ?></td>
						<td>
							<form method="post" onsubmit="return confirm('<?php echo esc_js( sprintf( __( 'Supprimer définitivement la vidéo de « %s » ? Le fichier est effacé de la médiathèque.', 'claira-tkd-parcours' ), $v['nom'] ) ); ?>');">
								<?php wp_nonce_field( 'claira_tkd_vtech_supprimer' ); ?>
								<button type="submit" class="button button-link-delete" name="claira_tkd_vtech_supprimer" value="<?php echo esc_attr( $cle ); ?>"><?php esc_html_e( 'Supprimer', 'claira-tkd-parcours' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}
