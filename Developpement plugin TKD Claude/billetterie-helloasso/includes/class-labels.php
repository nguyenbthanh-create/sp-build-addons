<?php
defined( 'ABSPATH' ) || exit;

/**
 * Étiquettes A4 « Rang / Place » à coller sur les sièges (sans nom de spectateur).
 */
class BHA_Labels {

	/** Grilles proposées : étiquettes par page => [colonnes, lignes]. */
	public static function grids() {
		return array(
			1  => array( 1, 1 ),
			2  => array( 1, 2 ),
			4  => array( 2, 2 ),
			6  => array( 2, 3 ),
			8  => array( 2, 4 ),
			12 => array( 3, 4 ),
			24 => array( 3, 8 ),
		);
	}

	public static function render( $event, $per_page = 8, $section = '' ) {
		$grids = self::grids();
		if ( ! isset( $grids[ $per_page ] ) ) {
			$per_page = 8;
		}
		list( $cols, $rows ) = $grids[ $per_page ];

		// Places dans l'ordre du plan : bloc, rang, gauche → droite.
		$zones = BHA_DB::zones( $event->layout_data );
		$list  = array();
		foreach ( $event->layout_data['sections'] as $sec ) {
			if ( 'seats' !== ( $sec['type'] ?? 'seats' ) || ( $section && $section !== $sec['id'] ) ) {
				continue;
			}
			foreach ( $sec['rows'] as $r ) {
				$nums = BHA_DB::row_numbers( $r );
				ksort( $nums );
				foreach ( $nums as $i => $num ) {
					$z      = $zones[ $r['cells'][ $i ]['z'] ] ?? null;
					$list[] = array(
						'section' => $sec['name'],
						'row'     => $r['label'],
						'num'     => $num,
						'color'   => $z ? $z['color'] : '#1b2a49',
						'zone'    => $z ? $z['name'] : '',
					);
				}
			}
		}

		$pdf = new BHA_PDF_Doc();
		$pdf->SetTitle( 'Étiquettes – ' . $event->title, true );
		$m   = 8;    // marge de page
		$g   = 4;    // espace entre étiquettes
		$lw  = ( 210 - 2 * $m - ( $cols - 1 ) * $g ) / $cols;
		$lh  = ( 297 - 2 * $m - ( $rows - 1 ) * $g ) / $rows;
		$bg  = BHA_Settings::get( 'color_bg' );

		if ( ! $list ) {
			$pdf->AddPage();
			$pdf->SetFont( 'Poppins', '', 12 );
			$pdf->Text( 20, 30, 'Aucune place numérotée dans ce plan.' );
		}

		foreach ( $list as $i => $s ) {
			if ( 0 === $i % $per_page ) {
				$pdf->AddPage();
			}
			$k = $i % $per_page;
			$x = $m + ( $k % $cols ) * ( $lw + $g );
			$y = $m + intdiv( $k, $cols ) * ( $lh + $g );
			$u = min( $lw / 90, $lh / 64 ); // facteur d'échelle (référence : étiquette 90 x 64 mm)

			$pdf->draw( '#c5cad3' );
			$pdf->SetLineWidth( 0.3 );
			$pdf->fill( '#ffffff' );
			$pdf->RoundedRect( $x, $y, $lw, $lh, 3 * $u, 'FD' );

			// Bandeau du haut : bloc + zone
			$bh = 9 * $u;
			$pdf->fill( $s['color'] );
			$pdf->RoundedRect( $x, $y, $lw, $bh, 3 * $u, 'F', '12' );
			$pdf->SetFont( 'Poppins', 'B', 9 * $u );
			$pdf->SetTextColor( 255, 255, 255 );
			$head = mb_strtoupper( trim( $s['section'] . ( $s['zone'] && $s['zone'] !== $s['section'] ? ' · ' . $s['zone'] : '' ) ) );
			$pdf->Text( $x + 4 * $u, $y + $bh * 0.68, $head );

			// Rang | Place
			$mid = $x + $lw / 2;
			$pdf->draw( '#e5e7eb' );
			$pdf->Line( $mid, $y + $bh + 6 * $u, $mid, $y + $lh - 6 * $u );
			foreach ( array( array( $x, 'RANG', $s['row'] ), array( $mid, 'PLACE', $s['num'] ) ) as $c ) {
				$pdf->SetFont( 'Poppins', 'B', 9 * $u );
				$pdf->text_color( '#6b7280' );
				$w = $pdf->GetStringWidth( $c[1] );
				$pdf->Text( $c[0] + ( $lw / 2 - $w ) / 2, $y + $bh + 9 * $u, $c[1] );
				$size = 70 * $u;
				$pdf->SetFont( 'Anton', '', $size );
				while ( $size > 10 && $pdf->GetStringWidth( $c[2] ) > $lw / 2 - 8 * $u ) {
					$size -= 2;
					$pdf->SetFont( 'Anton', '', $size );
				}
				$pdf->text_color( $bg );
				$w = $pdf->GetStringWidth( $c[2] );
				$pdf->Text( $c[0] + ( $lw / 2 - $w ) / 2, $y + $lh - ( $lh - $bh ) * 0.2, $c[2] );
			}
		}
		return $pdf->Output( 'S' );
	}
}
