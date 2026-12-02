<?php
defined( 'ABSPATH' ) || exit;

class BHA_Mailer {

	/** Prévient l'acheteur que des places payées trop tard ont été revendues entre-temps. */
	public static function send_conflict( $order ) {
		$event = BHA_DB::get_event( $order->event_id );
		$lines = array();
		$valid = 0;
		foreach ( BHA_DB::order_tickets( $order->id ) as $t ) {
			if ( 'conflict' === $t->status ) {
				$lines[] = '  • ' . BHA_DB::attendee( $t, $order ) . ' : ' . BHA_DB::where( $t, ' – ' );
			} elseif ( 'valid' === $t->status ) {
				$valid++;
			}
		}
		if ( ! $event || ! $lines || ! is_email( $order->email ) ) {
			return false;
		}
		$contact = (string) BHA_Settings::get( 'contact_email' );
		$body    = 'Bonjour ' . $order->first_name . ",\n\n"
			. 'Nous avons bien reçu votre paiement pour ' . $event->title . ' (commande n° ' . (int) $order->id . '), mais il est arrivé après la fin du délai de réservation. Ces places ont été attribuées à une autre personne entre-temps :' . "\n"
			. implode( "\n", $lines ) . "\n\n"
			. 'L\'association vous contacte pour vous proposer d\'autres places ou un remboursement. Vous n\'avez rien à payer de plus.' . "\n"
			. ( $valid ? 'Vos autres billets restent valables : vous les recevez dans un e-mail séparé.' . "\n" : '' )
			. ( is_email( $contact ) ? "\n" . 'Une question ? Écrivez-nous : ' . $contact . "\n" : '' )
			. "\nToutes nos excuses,\n" . BHA_Settings::get( 'asso_name' );

		$headers    = array( 'Content-Type: text/plain; charset=UTF-8' );
		$from_email = BHA_Settings::get( 'mail_from_email' );
		if ( is_email( $from_email ) ) {
			$headers[] = sprintf( 'From: %s <%s>', str_replace( array( "\r", "\n", '<', '>' ), '', BHA_Settings::get( 'mail_from_name' ) ), $from_email );
		}
		if ( is_email( $contact ) ) {
			$headers[] = 'Reply-To: ' . $contact;
		}
		return (bool) wp_mail( $order->email, 'Votre commande pour ' . $event->title . ' : places à revoir', $body, $headers );
	}

	/**
	 * Envoie les billets : un PDF par billet en pièce jointe (facile à transférer à chaque participant).
	 * Les invitations utilisent leur propre modèle de message.
	 */
	public static function send_tickets( $order, $to = null ) {
		global $wpdb;
		$event   = BHA_DB::get_event( $order->event_id );
		$tickets = array_values(
			array_filter(
				BHA_DB::order_tickets( $order->id ),
				function ( $t ) {
					return in_array( $t->status, array( 'valid', 'used' ), true );
				}
			)
		);
		if ( ! $event || ! $tickets ) {
			return false;
		}

		$lines = array();
		foreach ( $tickets as $t ) {
			$where   = BHA_DB::where( $t, ' – ' );
			$lines[] = '  • ' . BHA_DB::attendee( $t, $order ) . ' : ' . $where . ' – ' . $t->price_name;
		}
		// Porte imposée : ajoutée à la liste des billets, un modèle de message déjà personnalisé n'a pas à changer.
		$gate = BHA_Gates::order_gate_name( $event, $order );
		if ( '' !== $gate ) {
			$lines[] = 'Porte d\'accès : ' . $gate;
		}
		$tpl  = $event->ticket_data;
		$vars = array(
			'{first_name}' => $order->first_name,
			'{last_name}'  => $order->last_name,
			'{event}'      => $event->title,
			'{date}'       => BHA_DB::format_date( $event->starts_at ),
			'{venue}'      => trim( ( $tpl['venue_name'] ? $tpl['venue_name'] : $event->venue ) . ( $tpl['venue_detail'] ? ', ' . $tpl['venue_detail'] : '' ), ', ' ),
			'{tickets}'    => implode( "\n", $lines ),
			'{seats}'      => implode( "\n", $lines ),
			'{total}'      => BHA_DB::money( $order->total_cents ),
			'{order}'      => $order->id,
			'{asso}'       => BHA_Settings::get( 'asso_name' ),
			'{link}'       => BHA_Frontend::pdf_url( $order ),
			'{message}'    => $order->message ? "\n" . $order->message . "\n" : '',
		);
		$invite  = 'invitation' === $order->kind;
		$subject = strtr( BHA_Settings::get( $invite ? 'invite_subject' : 'mail_subject' ), $vars );
		$tpl_txt = BHA_Settings::get( $invite ? 'invite_body' : 'mail_body' );
		$body    = strtr( $tpl_txt, $vars );
		if ( '' !== $gate && false === strpos( $tpl_txt, '{tickets}' ) && false === strpos( $tpl_txt, '{seats}' ) ) {
			$body .= "\n\nPorte d'accès : " . $gate;
		}
		if ( false === strpos( $tpl_txt, '{link}' ) ) {
			$body .= "\n\nTous vos billets en un seul fichier : " . $vars['{link}'];
		}

		// Un PDF par billet, dans un dossier temporaire supprimé juste après l'envoi.
		$dir = trailingslashit( get_temp_dir() ) . 'bha-' . wp_generate_password( 12, false );
		wp_mkdir_p( $dir );
		$files = array();
		foreach ( $tickets as $t ) {
			$name    = sanitize_file_name( 'billet-' . str_pad( (string) $t->id, 6, '0', STR_PAD_LEFT ) . '-' . remove_accents( BHA_DB::attendee( $t, $order ) ) . '.pdf' );
			$file    = $dir . '/' . $name;
			file_put_contents( $file, BHA_PDF::render( $order, array( $t ) ) );
			$files[] = $file;
		}

		$from_name  = BHA_Settings::get( 'mail_from_name' );
		$from_email = BHA_Settings::get( 'mail_from_email' );
		$headers    = array( 'Content-Type: text/plain; charset=UTF-8' );
		if ( is_email( $from_email ) ) {
			$headers[] = sprintf( 'From: %s <%s>', str_replace( array( "\r", "\n", '<', '>' ), '', $from_name ), $from_email );
		}

		$sent = wp_mail( $to ? $to : $order->email, $subject, $body, $headers, $files );

		foreach ( $files as $f ) {
			@unlink( $f );
		}
		@rmdir( $dir );

		if ( $sent ) {
			$wpdb->update( BHA_DB::t( 'orders' ), array( 'mailed_at' => BHA_DB::now() ), array( 'id' => $order->id ) );
		} else {
			error_log( '[Billetterie HelloAsso] Échec d\'envoi des billets de la commande #' . $order->id );
		}
		return $sent;
	}
}
