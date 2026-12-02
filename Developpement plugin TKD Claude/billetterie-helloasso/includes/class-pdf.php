<?php
defined( 'ABSPATH' ) || exit;

/**
 * Billet PDF (A4) – modèle « Gala » : partie billet en haut (avec souche QR code),
 * informations pratiques en bas. Les textes se règlent dans chaque événement,
 * les couleurs et coordonnées de l'association dans les réglages.
 */
class BHA_PDF {

	/** @var BHA_PDF_Doc */
	private static $pdf;

	/** Texte posé sur sa ligne de base, éventuellement réduit pour tenir dans $w. */
	private static function txt( $x, $base, $text, $font, $style, $size, $color, $align = 'L', $w = 0, $min = 5 ) {
		$p = self::$pdf;
		$p->SetFont( $font, $style, $size );
		if ( $w > 0 ) {
			while ( $size > $min && $p->GetStringWidth( $text ) > $w ) {
				$size -= 0.25;
				$p->SetFont( $font, $style, $size );
			}
		}
		$tw = $p->GetStringWidth( $text );
		if ( 'R' === $align ) {
			$x = $x + $w - $tw;
		} elseif ( 'C' === $align ) {
			$x = $x + ( $w - $tw ) / 2;
		}
		$p->text_color( $color );
		$p->Text( $x, $base, $text );
	}

	/** Taille de police (pt) pour obtenir une hauteur de capitales donnée (mm). */
	private static function size_for_cap( $font, $cap_mm ) {
		$p = self::$pdf;
		$p->SetFont( $font, '', 100 );
		$cap = (float) ( $p->CurrentFont['desc']['CapHeight'] ?? 700 );
		return $cap_mm / ( $cap / 1000 ) / ( 25.4 / 72 );
	}

	/* =========================================================== */

	/** Toutes les pages (un billet par page) d'une commande. */
	public static function render( $order, ?array $tickets = null ) {
		$event   = BHA_DB::get_event( $order->event_id );
		$tickets = null === $tickets ? BHA_DB::order_tickets( $order->id ) : $tickets;
		$tickets = array_values(
			array_filter(
				$tickets,
				function ( $t ) {
					return in_array( $t->status, array( 'valid', 'used' ), true );
				}
			)
		);
		self::$pdf = new BHA_PDF_Doc();
		self::$pdf->SetTitle( 'Billets – ' . $event->title, true );
		self::$pdf->SetAuthor( BHA_Settings::get( 'asso_name' ), true );
		foreach ( $tickets as $t ) {
			self::page( $event, $order, $t );
		}
		if ( ! $tickets ) {
			self::$pdf->AddPage();
			self::txt( 20, 30, 'Aucun billet valide pour cette commande.', 'Poppins', '', 12, '#000000' );
		}
		return self::$pdf->Output( 'S' );
	}

	/** Aperçu avec des données d'exemple (bouton « Aperçu du billet » de l'administration). */
	public static function preview( $event ) {
		$order = (object) array(
			'id'          => 1234,
			'first_name'  => 'Camille',
			'last_name'   => 'Durand',
			'ha_order_id' => null,
			'kind'        => 'online',
		);
		$zones = $event->layout_data['zones'];
		$z     = $zones[0] ?? array( 'name' => 'Tribune', 'prices' => array( array( 'name' => 'Adulte' ) ) );
		$free  = BHA_DB::free_sections( $event );
		$seats = BHA_DB::seats( $event );
		$seat  = reset( $seats );
		$t     = (object) array(
			'id'             => 42,
			'seat_id'        => $seat ? $seat['id'] : 'F:s1:1',
			'seat_label'     => $seat ? $seat['label'] : 'Placement libre',
			'section_name'   => $seat ? $seat['section_name'] : ( $free ? reset( $free )['name'] : 'Fosse' ),
			'category'       => $seat ? $seat['zone_name'] : $z['name'],
			'price_name'     => $z['prices'][0]['name'] ?? 'Adulte',
			'attendee_first' => 'Camille',
			'attendee_last'  => 'Durand',
			'code'           => str_repeat( '0', 32 ),
			'status'         => 'valid',
		);
		self::$pdf = new BHA_PDF_Doc();
		self::page( $event, $order, $t );
		return self::$pdf->Output( 'S' );
	}

	/* =========================================================== */

	private static function page( $event, $order, $t ) {
		$p   = self::$pdf;
		$tpl = $event->ticket_data;
		$S   = BHA_Settings::all();
		$bg  = $S['color_bg'];
		$stb = $S['color_stub'];
		$acc = $S['color_accent'];
		$red = $S['color_red'];
		$blu = $S['color_blue'];
		$mut = '#aeb6c8';
		$lit = '#c9cfdb';
		$p->AddPage();

		// ---------------- Partie billet ----------------
		$X  = 12;
		$Y  = 12;
		$W  = 186;
		$H  = 127;
		$PX = 145; // perforation
		$p->fill( $bg );
		$p->RoundedRect( $X, $Y, $W, $H, 3.5, 'F' );

		// Faisceaux lumineux
		$p->SetAlpha( 0.2 );
		$p->fill( $red );
		$p->Polygon( array( array( 28.9, 30 ), array( 46, $Y + $H ), array( 16, $Y + $H ) ) );
		$p->Polygon( array( array( 100, $Y ), array( 125.8, $Y + $H ), array( 74, $Y + $H ) ) );
		$p->SetAlpha( 0.25 );
		$p->fill( $blu );
		$p->Polygon( array( array( 62.3, 25.4 ), array( 90, $Y + $H ), array( 34.6, $Y + $H ) ) );
		$p->Polygon( array( array( 132, $Y ), array( $PX, $Y + 22 ), array( $PX, $Y + $H ), array( 119, $Y + $H ) ) );
		$p->SetAlpha( 1 );

		// Bandeau bas (participant / tarif / placement)
		$p->SetAlpha( 0.28 );
		$p->fill( '#000000' );
		$p->RoundedRect( $X, 114.3, $PX - $X, $Y + $H - 114.3, 3.5, 'F', '4' );
		$p->SetAlpha( 1 );

		// Souche
		$p->fill( $stb );
		$p->RoundedRect( $PX, $Y, $X + $W - $PX, $H, 3.5, 'F', '23' );
		$p->draw( '#ffffff' );
		$p->SetLineWidth( 0.35 );
		$p->SetAlpha( 0.55 );
		$p->DashedLine( $PX, $Y + 5, $PX, $Y + $H - 5, 1.3, 1.3 );
		$p->SetAlpha( 1 );
		$p->fill( '#ffffff' );
		$p->Circle( $PX, $Y, 3.9 );
		$p->Circle( $PX, $Y + $H, 3.9 );

		// En-tête
		$invite = 'Invitation' === $t->price_name;
		self::txt( 22, 23.5, mb_strtoupper( $tpl['presents'] ), 'Poppins', 'B', 7.5, $acc, 'L', 80 );
		self::txt( 85, 23.5, $invite ? 'INVITATION' : 'BILLET D\'ENTRÉE', 'PoppinsMed', '', 7.5, '#ffffff', 'R', 52 );
		self::txt( $PX, 23.5, 'ENTRÉE', 'Poppins', 'B', 7.5, $acc, 'C', $X + $W - $PX );

		// Titre principal (Anton) : 30 mm de haut, réduit si trop large.
		$main = mb_strtoupper( $tpl['title_main'] ? $tpl['title_main'] : $event->title );
		$size = self::size_for_cap( 'Anton', 30 ) * 0.83;
		$p->SetFont( 'Anton', '', $size );
		while ( $size > 20 && $p->GetStringWidth( $main ) > 115 ) {
			$size -= 1;
			$p->SetFont( 'Anton', '', $size );
		}
		$p->text_color( '#ffffff' );
		$p->Text( 21.4, 61, $main );

		if ( $tpl['title_sub'] ) {
			self::txt( 22, 73.5, $tpl['title_sub'], 'Poppins', 'B', 23, '#ffffff', 'L', 115 );
		}
		$p->fill( $red );
		$p->Rect( 22, 77.6, 16, 1.3, 'F' );
		$p->fill( $blu );
		$p->Rect( 39.5, 77.6, 21.5, 1.3, 'F' );
		$p->fill( $acc );
		$p->Rect( 62.5, 77.6, 6, 1.3, 'F' );
		if ( $tpl['tagline'] ) {
			self::txt( 22, 85.6, $tpl['tagline'], 'Poppins', '', 9.5, $lit, 'L', 115 );
		}

		// Date / lieu / horaires
		$date = ucfirst( BHA_DB::format_date( $event->starts_at, false ) );
		$cols = array(
			array( 22, 48, 'DATE', $date, '' ),
			array( 72, 42, 'LIEU', $tpl['venue_name'] ? $tpl['venue_name'] : $event->venue, $tpl['venue_detail'] ),
			array( 116.4, 26, 'HORAIRES', $tpl['hours_1'] ? $tpl['hours_1'] : BHA_DB::local_dt( $event->starts_at )->format( 'G\hi' ), $tpl['hours_2'] ),
		);
		foreach ( $cols as $c ) {
			self::txt( $c[0], 96.6, $c[2], 'Poppins', 'B', 6.5, $acc );
			self::txt( $c[0], 102.6, $c[3], 'Poppins', 'B', 12.5, '#ffffff', 'L', $c[1], 8 );
			if ( $c[4] ) {
				self::txt( $c[0], 107.2, $c[4], 'Poppins', '', 9, $lit, 'L', $c[1], 6 );
			}
		}

		// Participant / tarif / placement
		$tarif = $t->category && $t->category !== $t->price_name ? $t->category . ' – ' . $t->price_name : $t->price_name;
		// Trop long pour la colonne (36 mm) même en petit : on ne garde que le nom du tarif.
		$p->SetFont( 'Poppins', 'B', 7.5 );
		if ( $p->GetStringWidth( $tarif ) > 36 ) {
			$tarif = $t->price_name;
		}
		if ( BHA_DB::is_free_ticket( $t ) ) {
			$place = 'Placement libre';
		} elseif ( BHA_DB::is_table_ticket( $t ) ) {
			$place = '' !== trim( (string) $t->seat_label ) ? $t->seat_label : 'Table à venir';
		} else {
			$place = str_replace( ' – ', ' · ', $t->seat_label );
		}
		$band  = array(
			array( 22, 41.5, 'NOM DU PARTICIPANT', BHA_DB::attendee( $t, $order ) ),
			array( 68.6, 36, 'TARIF', $tarif ),
			array( 108.8, 32, 'PLACEMENT', $place ),
		);
		foreach ( $band as $c ) {
			self::txt( $c[0], 121.2, $c[2], 'Poppins', '', 6, $mut );
			self::txt( $c[0], 126.6, $c[3], 'Poppins', 'B', 10.5, '#ffffff', 'L', $c[1], 5.5 );
			$p->SetAlpha( 0.35 );
			$p->draw( '#ffffff' );
			$p->SetLineWidth( 0.2 );
			$p->Line( $c[0], 128.6, $c[0] + $c[1], 128.6 );
			$p->SetAlpha( 1 );
		}
		if ( BHA_DB::is_table_ticket( $t ) && '' === trim( (string) $t->seat_label ) ) {
			self::txt( 108.8, 132.6, $t->section_name . ' · placement par l\'organisation', 'Poppins', '', 6.5, $lit, 'L', 32, 4.5 );
		} elseif ( ! BHA_DB::is_free_ticket( $t ) && $t->section_name ) {
			self::txt( 108.8, 132.6, $t->section_name, 'Poppins', '', 6.5, $lit, 'L', 32 );
		}

		// Souche : QR code + numéros
		$p->fill( '#ffffff' );
		$p->RoundedRect( 151.7, 31, 39.5, 39.4, 2.2, 'F' );
		$p->QR( 'BHA1:' . $t->code, 155.2, 34.5, 32.5, $bg );
		$sw = $X + $W - $PX;
		// Code du billet (secours si le QR code est illisible) : 8 groupes de 4 caractères sur 2 lignes.
		$groups = str_split( strtoupper( $t->code ), 4 );
		self::txt( $PX, 77.6, 'CODE DU BILLET', 'Poppins', '', 6, $mut, 'C', $sw );
		self::txt( $PX, 82.8, implode( ' ', array_slice( $groups, 0, 4 ) ), 'PoppinsSemi', '', 9.5, '#ffffff', 'C', $sw - 4 );
		self::txt( $PX, 87.4, implode( ' ', array_slice( $groups, 4 ) ), 'PoppinsSemi', '', 9.5, '#ffffff', 'C', $sw - 4 );
		self::txt( $PX, 94.4, 'COMMANDE · BILLET', 'Poppins', '', 6, $mut, 'C', $sw );
		self::txt( $PX, 99.0, str_pad( (string) $order->id, 6, '0', STR_PAD_LEFT ) . ' · ' . str_pad( (string) $t->id, 6, '0', STR_PAD_LEFT ), 'PoppinsMed', '', 9, '#ffffff', 'C', $sw );
		// Porte imposée à une invitation.
		$gate = BHA_Gates::order_gate_name( $event, $order );
		if ( '' !== $gate ) {
			self::txt( $PX, 109, 'PORTE D\'ACCÈS', 'Poppins', 'B', 6.5, $acc, 'C', $sw );
			self::txt( $PX + 2, 115.6, $gate, 'Poppins', 'B', 13, '#ffffff', 'C', $sw - 4 );
		}
		self::txt( $PX, 128.2, 'Billet unique – 1 seule entrée', 'Poppins', '', 6.5, $mut, 'C', $sw );
		self::txt( $PX, 131.9, 'À présenter à l\'entrée', 'Poppins', '', 6.5, $mut, 'C', $sw );

		// ---------------- Ligne de découpe ----------------
		$cut = 'Partie à conserver – informations pratiques';
		$p->SetFont( 'Poppins', '', 7.5 );
		$cw = $p->GetStringWidth( $cut );
		$p->draw( '#c5cad3' );
		$p->SetLineWidth( 0.25 );
		$p->DashedLine( $X, 146.6, 105 - $cw / 2 - 4, 146.6, 1.6, 1.4 );
		$p->DashedLine( 105 + $cw / 2 + 4, 146.6, $X + $W, 146.6, 1.6, 1.4 );
		self::txt( 105 - $cw / 2, 147.6, $cut, 'Poppins', '', 7.5, '#6b7280' );

		// ---------------- Informations pratiques ----------------
		$has_info = false;
		foreach ( $tpl['info'] as $c ) {
			if ( trim( $c['title'] . $c['text'] ) !== '' ) {
				$has_info = true;
			}
		}
		if ( $has_info ) {
			self::txt( $X, 161, 'Informations pratiques', 'Poppins', 'B', 16, $bg );
			$p->fill( $red );
			$p->Rect( $X, 163.3, 10.6, 0.9, 'F' );
			$p->fill( $blu );
			$p->Rect( 23.5, 163.3, 10.7, 0.9, 'F' );

			$bars = array( $red, $blu, $bg );
			foreach ( array( 12, 75.5, 138.8 ) as $i => $cx ) {
				$card = $tpl['info'][ $i ];
				$p->fill( $bars[ $i ] );
				$p->RoundedRect( $cx, 171.6, 59.2, 5, 3, 'F', '12' );
				$p->fill( '#eef2f8' );
				$p->RoundedRect( $cx, 173.4, 59.2, 66.8, 3, 'F', '34' );
				if ( $card['title'] ) {
					self::txt( $cx + 5, 182.2, $card['title'], 'Poppins', 'B', 11, $bg, 'L', 50, 8 );
				}
				if ( $card['text'] ) {
					$p->SetFont( 'Poppins', '', 8.3 );
					$p->text_color( '#5b6474' );
					$p->SetCellMargin( 0 );
					$p->SetXY( $cx + 5, 186.6 );
					$p->MultiCell( 52, 5.3, $card['text'], 0, 'L' );
					$p->SetCellMargin( 1 );
				}
			}
		}

		// Encadré « présentez ce billet »
		if ( $tpl['notice_title'] || $tpl['notice_text'] ) {
			$p->fill( $bg );
			$p->RoundedRect( $X, 246, $W, 19, 3, 'F' );
			$p->fill( $acc );
			$p->Circle( 21.5, 255.5, 3.8 );
			self::txt( 17.7, 257.6, '!', 'Poppins', 'B', 11, $bg, 'C', 7.6 );
			self::txt( 29.6, 253.6, $tpl['notice_title'], 'Poppins', 'B', 10, '#ffffff', 'L', 162 );
			self::txt( 29.6, 258.8, $tpl['notice_text'], 'Poppins', '', 8.5, $lit, 'L', 162 );
		}

		// Pied de page
		$p->draw( '#dde1e7' );
		$p->SetLineWidth( 0.25 );
		$p->Line( $X, 275.3, $X + $W, 275.3 );
		self::txt( $X, 280.6, $S['asso_name'], 'Poppins', 'B', 8.5, $bg, 'L', 120 );
		if ( $S['asso_legal'] ) {
			self::txt( $X, 284.9, $S['asso_legal'], 'Poppins', '', 7.5, '#6b7280', 'L', 130 );
		}
		if ( $S['contact_email'] ) {
			self::txt( 140, 280.6, $S['contact_email'], 'Poppins', '', 7.5, '#374151', 'R', 58 );
		}
		if ( $S['website'] ) {
			self::txt( 140, 284.9, $S['website'], 'Poppins', '', 7.5, '#374151', 'R', 58 );
		}
	}
}
