<?php
defined( 'ABSPATH' ) || exit;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;

/**
 * Document PDF (tFPDF : UTF-8 + polices TrueType) avec quelques outils de dessin :
 * transparence, rectangles arrondis, polygones, cercles, pointillés, QR code vectoriel.
 */
class BHA_PDF_Doc extends tFPDF {

	protected $extgstates = array();
	protected $alpha_cache = array();

	public function __construct( $orientation = 'P', $unit = 'mm', $size = 'A4' ) {
		parent::__construct( $orientation, $unit, $size );
		// Cache des métriques de polices dans uploads (le dossier de l'extension n'est pas forcément accessible en écriture).
		$up    = wp_upload_dir( null, false );
		$cache = trailingslashit( $up['basedir'] ) . 'bha-cache/' . substr( md5( BHA_DIR . BHA_VERSION ), 0, 8 ) . '/';
		wp_mkdir_p( $cache . 'unifont' );
		$this->fontpath = $cache;
		if ( ! defined( '_SYSTEM_TTFONTS' ) ) {
			define( '_SYSTEM_TTFONTS', BHA_DIR . 'assets/fonts/' );
		}
		$this->AddFont( 'Anton', '', 'Anton-Regular.ttf', true );
		$this->AddFont( 'Poppins', '', 'Poppins-Regular.ttf', true );
		$this->AddFont( 'Poppins', 'B', 'Poppins-Bold.ttf', true );
		$this->AddFont( 'PoppinsMed', '', 'Poppins-Medium.ttf', true );
		$this->AddFont( 'PoppinsSemi', '', 'Poppins-SemiBold.ttf', true );
		$this->SetAutoPageBreak( false );
		$this->SetMargins( 0, 0, 0 );
	}

	public static function rgb( $hex ) {
		$hex = ltrim( (string) $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) ) {
			return array( 0, 0, 0 );
		}
		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	public function fill( $hex ) {
		list( $r, $g, $b ) = self::rgb( $hex );
		$this->SetFillColor( $r, $g, $b );
		return $this;
	}

	public function draw( $hex ) {
		list( $r, $g, $b ) = self::rgb( $hex );
		$this->SetDrawColor( $r, $g, $b );
		return $this;
	}

	public function text_color( $hex ) {
		list( $r, $g, $b ) = self::rgb( $hex );
		$this->SetTextColor( $r, $g, $b );
		return $this;
	}

	/* ---------- Transparence ---------- */

	public function SetAlpha( $alpha ) {
		$key = (string) round( $alpha, 3 );
		if ( ! isset( $this->alpha_cache[ $key ] ) ) {
			$n                          = count( $this->extgstates ) + 1;
			$this->extgstates[ $n ]     = array( 'parms' => array( 'ca' => $alpha, 'CA' => $alpha, 'BM' => '/Normal' ) );
			$this->alpha_cache[ $key ] = $n;
		}
		$this->_out( sprintf( '/GS%d gs', $this->alpha_cache[ $key ] ) );
	}

	protected function _putextgstates() {
		foreach ( $this->extgstates as $i => $gs ) {
			$this->_newobj();
			$this->extgstates[ $i ]['n'] = $this->n;
			$this->_put( '<</Type /ExtGState' );
			foreach ( $gs['parms'] as $k => $v ) {
				$this->_put( '/' . $k . ' ' . ( is_float( $v ) || is_int( $v ) ? sprintf( '%.3F', $v ) : $v ) );
			}
			$this->_put( '>>' );
			$this->_put( 'endobj' );
		}
	}

	protected function _putresourcedict() {
		parent::_putresourcedict();
		$this->_put( '/ExtGState <<' );
		foreach ( $this->extgstates as $k => $gs ) {
			$this->_put( '/GS' . $k . ' ' . $gs['n'] . ' 0 R' );
		}
		$this->_put( '>>' );
	}

	protected function _putresources() {
		$this->_putextgstates();
		parent::_putresources();
	}

	protected function _enddoc() {
		if ( $this->extgstates && $this->PDFVersion < '1.4' ) {
			$this->PDFVersion = '1.4';
		}
		parent::_enddoc();
	}

	/* ---------- Formes ---------- */

	private function op( $style ) {
		return 'F' === $style ? 'f' : ( 'FD' === $style || 'DF' === $style ? 'B' : 'S' );
	}

	/** Rectangle arrondi ; $corners = coins arrondis parmi '1234' (1 haut-gauche, 2 haut-droit, 3 bas-droit, 4 bas-gauche). */
	public function RoundedRect( $x, $y, $w, $h, $r, $style = 'F', $corners = '1234' ) {
		$k  = $this->k;
		$hp = $this->h;
		$r  = min( $r, $w / 2, $h / 2 );
		$m  = 4 / 3 * ( M_SQRT2 - 1 );
		$p  = function ( $px, $py ) use ( $k, $hp ) {
			return sprintf( '%.2F %.2F', $px * $k, ( $hp - $py ) * $k );
		};
		$c  = function ( $x1, $y1, $x2, $y2, $x3, $y3 ) use ( $k, $hp ) {
			return sprintf( '%.2F %.2F %.2F %.2F %.2F %.2F c ', $x1 * $k, ( $hp - $y1 ) * $k, $x2 * $k, ( $hp - $y2 ) * $k, $x3 * $k, ( $hp - $y3 ) * $k );
		};
		$r1 = false !== strpos( $corners, '1' ) ? $r : 0;
		$r2 = false !== strpos( $corners, '2' ) ? $r : 0;
		$r3 = false !== strpos( $corners, '3' ) ? $r : 0;
		$r4 = false !== strpos( $corners, '4' ) ? $r : 0;
		$s  = $p( $x + $r1, $y ) . ' m ';
		$s .= $p( $x + $w - $r2, $y ) . ' l ';
		if ( $r2 ) {
			$s .= $c( $x + $w - $r2 + $r2 * $m, $y, $x + $w, $y + $r2 - $r2 * $m, $x + $w, $y + $r2 );
		}
		$s .= $p( $x + $w, $y + $h - $r3 ) . ' l ';
		if ( $r3 ) {
			$s .= $c( $x + $w, $y + $h - $r3 + $r3 * $m, $x + $w - $r3 + $r3 * $m, $y + $h, $x + $w - $r3, $y + $h );
		}
		$s .= $p( $x + $r4, $y + $h ) . ' l ';
		if ( $r4 ) {
			$s .= $c( $x + $r4 - $r4 * $m, $y + $h, $x, $y + $h - $r4 + $r4 * $m, $x, $y + $h - $r4 );
		}
		$s .= $p( $x, $y + $r1 ) . ' l ';
		if ( $r1 ) {
			$s .= $c( $x, $y + $r1 - $r1 * $m, $x + $r1 - $r1 * $m, $y, $x + $r1, $y );
		}
		$this->_out( $s . $this->op( $style ) );
	}

	public function Polygon( array $pts, $style = 'F' ) {
		$s = '';
		foreach ( $pts as $i => $pt ) {
			$s .= sprintf( '%.2F %.2F %s ', $pt[0] * $this->k, ( $this->h - $pt[1] ) * $this->k, 0 === $i ? 'm' : 'l' );
		}
		$this->_out( $s . 'h ' . $this->op( $style ) );
	}

	public function Circle( $x, $y, $r, $style = 'F' ) {
		$m = 4 / 3 * ( M_SQRT2 - 1 ) * $r;
		$k = $this->k;
		$h = $this->h;
		$f = function ( $a, $b ) use ( $k, $h ) {
			return sprintf( '%.2F %.2F', $a * $k, ( $h - $b ) * $k );
		};
		$s  = $f( $x + $r, $y ) . ' m ';
		$s .= $f( $x + $r, $y + $m ) . ' ' . $f( $x + $m, $y + $r ) . ' ' . $f( $x, $y + $r ) . ' c ';
		$s .= $f( $x - $m, $y + $r ) . ' ' . $f( $x - $r, $y + $m ) . ' ' . $f( $x - $r, $y ) . ' c ';
		$s .= $f( $x - $r, $y - $m ) . ' ' . $f( $x - $m, $y - $r ) . ' ' . $f( $x, $y - $r ) . ' c ';
		$s .= $f( $x + $m, $y - $r ) . ' ' . $f( $x + $r, $y - $m ) . ' ' . $f( $x + $r, $y ) . ' c ';
		$this->_out( $s . $this->op( $style ) );
	}

	public function DashedLine( $x1, $y1, $x2, $y2, $dash = 1.5, $gap = 1.2 ) {
		$this->_out( sprintf( '[%.2F %.2F] 0 d', $dash * $this->k, $gap * $this->k ) );
		$this->Line( $x1, $y1, $x2, $y2 );
		$this->_out( '[] 0 d' );
	}

	/* ---------- Texte ---------- */

	public function SetCellMargin( $m ) {
		$this->cMargin = $m;
	}

	/** Écrit un texte sur une ligne, en réduisant la taille si nécessaire pour tenir dans $w. */
	public function FitText( $x, $y, $w, $h, $text, $family, $style, $size, $align = 'L', $min = 6 ) {
		$this->SetFont( $family, $style, $size );
		while ( $size > $min && $this->GetStringWidth( $text ) > $w ) {
			$size -= 0.5;
			$this->SetFont( $family, $style, $size );
		}
		$this->SetXY( $x, $y );
		$this->Cell( $w, $h, $text, 0, 0, $align );
		return $size;
	}

	/** Espacement des lettres (pour les petits titres en capitales). */
	public function SpacedText( $x, $y, $text, $spacing, $align = 'L', $w = 0 ) {
		$this->_out( sprintf( 'BT %.3F Tc ET', $spacing * $this->k ) );
		$len = $this->GetStringWidth( $text ) + $spacing * max( 0, mb_strlen( $text ) - 1 );
		if ( 'R' === $align ) {
			$x = $x + $w - $len;
		} elseif ( 'C' === $align ) {
			$x = $x + ( $w - $len ) / 2;
		}
		$this->SetXY( $x, $y );
		$this->Cell( $len + 1, 4, $text );
		$this->_out( 'BT 0 Tc ET' );
	}

	/* ---------- QR code ---------- */

	public function QR( $data, $x, $y, $size, $color = '#000000' ) {
		$opts   = new QROptions( array( 'eccLevel' => EccLevel::M, 'addQuietzone' => false ) );
		$matrix = ( new QRCode( $opts ) )->addByteSegment( $data )->getQRMatrix()->getMatrix( true );
		$n      = count( $matrix );
		$m      = $size / $n;
		$this->fill( $color );
		foreach ( $matrix as $r => $row ) {
			$run = -1;
			foreach ( $row as $c => $dark ) {
				if ( $dark && $run < 0 ) {
					$run = $c;
				}
				if ( ( ! $dark || $c === $n - 1 ) && $run >= 0 ) {
					$end = $dark ? $c + 1 : $c;
					$this->Rect( $x + $run * $m, $y + $r * $m, ( $end - $run ) * $m + 0.02, $m + 0.02, 'F' );
					$run = -1;
				}
			}
		}
	}
}
