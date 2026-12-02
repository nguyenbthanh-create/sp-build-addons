<?php
defined( 'ABSPATH' ) || exit;

class BHA_Settings {

	const OPTION = 'bha_settings';

	public static function defaults() {
		return array(
			'sandbox'          => 1,
			'client_id'        => '',
			'client_secret'    => '',
			'org_slug'         => '',
			'hold_minutes'     => 20,
			'fee_cents'        => 30,
			'fee_label'        => 'Frais de service',
			'phone_required'   => 1,
			'keep_months'      => 0,
			'asso_name'        => get_bloginfo( 'name' ),
			'asso_legal'       => '',
			'contact_email'    => get_option( 'admin_email' ),
			'website'          => wp_parse_url( home_url(), PHP_URL_HOST ),
			'color_bg'         => '#1b2a49',
			'color_stub'       => '#24375f',
			'color_accent'     => '#f5c518',
			'color_red'        => '#d9534f',
			'color_blue'       => '#3b7dd8',
			'mail_from_name'   => get_bloginfo( 'name' ),
			'mail_from_email'  => get_option( 'admin_email' ),
			'mail_subject'     => 'Vos billets pour {event}',
			'mail_body'        => "Bonjour {first_name},\n\nMerci pour votre réservation ! Vous trouverez vos billets en pièces jointes (un PDF par billet, à transférer à chaque participant si besoin).\n\nÉvénement : {event}\nDate : {date}\nLieu : {venue}\nBillets :\n{tickets}\n\nTotal payé : {total}\n\nPrésentez le QR code de chaque billet à l'entrée (sur téléphone ou imprimé). Chaque billet ne peut être scanné qu'une seule fois.\n\nÀ bientôt !\n{asso}",
			'invite_subject'   => 'Votre invitation pour {event}',
			'invite_body'      => "Bonjour {first_name},\n\nNous avons le plaisir de vous inviter à {event}.\n{message}\nDate : {date}\nLieu : {venue}\nInvitation(s) :\n{tickets}\n\nVos billets sont en pièces jointes. Présentez le QR code à l'entrée.\n\nAu plaisir de vous accueillir !\n{asso}",
			'ticket_footer'    => '',
			'terms_page'       => 0,
			'terms_url'        => '',
		);
	}

	public static function all() {
		return wp_parse_args( get_option( self::OPTION, array() ), self::defaults() );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/** Adresse des CGV : la page WordPress choisie, sinon l'adresse saisie. */
	public static function terms_url() {
		$page = (int) self::get( 'terms_page' );
		if ( $page && 'publish' === get_post_status( $page ) ) {
			return get_permalink( $page );
		}
		return (string) self::get( 'terms_url' );
	}

	public static function sanitize( $in ) {
		$old  = self::all();
		$d    = self::defaults();
		$hex  = function ( $k ) use ( $in, $d ) {
			$v = sanitize_hex_color( $in[ $k ] ?? '' );
			return $v ? $v : $d[ $k ];
		};
		$fee  = str_replace( ',', '.', (string) ( $in['fee_euros'] ?? '0.30' ) );
		$out  = array(
			'sandbox'         => empty( $in['sandbox'] ) ? 0 : 1,
			'client_id'       => sanitize_text_field( $in['client_id'] ?? '' ),
			// Champ vide = on garde le secret déjà enregistré (il n'est jamais réaffiché).
			'client_secret'   => '' !== trim( $in['client_secret'] ?? '' ) ? sanitize_text_field( $in['client_secret'] ) : $old['client_secret'],
			'org_slug'        => sanitize_title( $in['org_slug'] ?? '' ),
			'hold_minutes'    => max( 5, min( 60, (int) ( $in['hold_minutes'] ?? 20 ) ) ),
			'fee_cents'       => max( 0, (int) round( (float) $fee * 100 ) ),
			'fee_label'       => sanitize_text_field( $in['fee_label'] ?? 'Frais de service' ),
			'phone_required'  => empty( $in['phone_required'] ) ? 0 : 1,
			'keep_months'     => max( 0, min( 120, (int) ( $in['keep_months'] ?? 0 ) ) ),
			'asso_name'       => sanitize_text_field( $in['asso_name'] ?? '' ),
			'asso_legal'      => sanitize_text_field( $in['asso_legal'] ?? '' ),
			'contact_email'   => sanitize_text_field( $in['contact_email'] ?? '' ),
			'website'         => sanitize_text_field( $in['website'] ?? '' ),
			'color_bg'        => $hex( 'color_bg' ),
			'color_stub'      => $hex( 'color_stub' ),
			'color_accent'    => $hex( 'color_accent' ),
			'color_red'       => $hex( 'color_red' ),
			'color_blue'      => $hex( 'color_blue' ),
			'mail_from_name'  => sanitize_text_field( $in['mail_from_name'] ?? '' ),
			'mail_from_email' => sanitize_email( $in['mail_from_email'] ?? '' ),
			'mail_subject'    => sanitize_text_field( $in['mail_subject'] ?? '' ),
			'mail_body'       => sanitize_textarea_field( $in['mail_body'] ?? '' ),
			'invite_subject'  => sanitize_text_field( $in['invite_subject'] ?? '' ),
			'invite_body'     => sanitize_textarea_field( $in['invite_body'] ?? '' ),
			'ticket_footer'   => sanitize_textarea_field( $in['ticket_footer'] ?? '' ),
			'terms_page'      => max( 0, (int) ( $in['terms_page'] ?? 0 ) ),
			'terms_url'       => esc_url_raw( $in['terms_url'] ?? '' ),
		);
		if ( $out['client_id'] !== $old['client_id'] || $out['sandbox'] !== (int) $old['sandbox'] || $out['client_secret'] !== $old['client_secret'] ) {
			delete_transient( 'bha_ha_token' );
		}
		return $out;
	}
}
