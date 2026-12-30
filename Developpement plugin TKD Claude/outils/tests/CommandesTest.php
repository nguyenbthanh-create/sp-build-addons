<?php
use PHPUnit\Framework\TestCase;

require_once TESTS_RACINE . 'sp_build/includes/class-roles.php';
require_once TESTS_RACINE . 'sp_build/includes/class-commandes.php';

/** Commandes groupées : tailles conseillées, lecture des réponses, totaux et bon fournisseur. */
final class CommandesTest extends TestCase {

	private function art(): array { return SP_Cal_Commandes::catalogue_defaut(); }

	public function test_tailles_aller_retour(): void {
		foreach ( $this->art() as $a ) {
			$this->assertEquals( $a['tailles'], SP_Cal_Commandes::lire_tailles( SP_Cal_Commandes::ecrire_tailles( $a['tailles'] ) ), $a['titre'] );
		}
		$this->assertEquals( [ [ 'A', 1.5, 2.0 ] ], SP_Cal_Commandes::lire_tailles( " A : 1,5 à 2 \r\n\r\n" ) );
	}

	public function test_conseil(): void {
		$a = $this->art();
		$cas = [
			[ 'protege-tibias', 129, '__voir' ], [ 'protege-tibias', 130, 'XS' ], [ 'protege-tibias', 139.5, 'S' ], [ 'protege-tibias', 159, 'S' ],
			[ 'protege-tibias', 189, 'L' ], [ 'protege-tibias', 205, 'XL' ], [ 'protege-tibias', null, '' ],
			[ 'pitaines-electroniques', 34, 'XXXS' ], [ 'pitaines-classiques', 34, '__voir' ], [ 'pitaines-classiques', 37, 'XS' ], [ 'pitaines-classiques', 49, '__voir' ],
			[ 'mitaines', 16.5, 'S' ], [ 'casque', 53, 'XS' ], [ 'casque', 65, 'XL' ], [ 'protege-dents', 10, '' ],
		];
		foreach ( $cas as [ $cle, $v, $attendu ] ) $this->assertSame( $attendu, SP_Cal_Commandes::conseil( $a[ $cle ]['tailles'], $v === null ? null : (float) $v ), "$cle $v" );
	}

	public function test_lecture_et_total(): void {
		$a = array_intersect_key( $this->art(), array_flip( [ 'casque', 'coquille', 'mitaines', 'protege-dents' ] ) );
		[ $c, $e ] = SP_Cal_Commandes::lire_choix( $a, [
			'casque'        => [ 'etat' => 'ok', 'taille' => 'M' ],
			'coquille'      => [ 'etat' => 'absent', 'taille' => 'S', 'modele' => 'Femme' ],
			'mitaines'      => [ 'etat' => 'changer', 'taille' => '__voir', 'actuelle' => 'XS' ],
			'protege-dents' => [ 'etat' => 'absent', 'taille' => '__non' ],
		] );
		$this->assertSame( [], $e );
		$this->assertSame( [ 'etat' => 'ok' ], $c['casque'] );
		$this->assertSame( 31.0, SP_Cal_Commandes::total( $a, $c ) );
		[ , $e ] = SP_Cal_Commandes::lire_choix( $a, [ 'casque' => [ 'etat' => 'absent', 'taille' => 'Géant' ], 'coquille' => [ 'etat' => 'absent', 'taille' => 'S' ], 'mitaines' => [ 'etat' => 'changer', 'taille' => 'S' ] ] );
		$this->assertEqualsCanonicalizing( [ 'casque', 'coquille', 'mitaines', 'protege-dents' ], array_keys( $e ) );
	}

	public function test_guides(): void {
		$g = SP_Cal_Commandes::guides( $this->art() );
		$this->assertSame( [ 'pointure 10 pitaines-electroniques,pitaines-classiques', 'taille 5 protege-tibias,protege-avant-bras,coquille', 'main 6 mitaines', 'tete 5 casque', ' 2 protege-dents' ],
			array_map( static function ( $x ) { return $x['mesure'] . ' ' . count( $x['tailles'] ) . ' ' . implode( ',', $x['cles'] ); }, $g ) );
		// Ordre inversé : le tableau le plus long est gardé. Tableau différent : à part.
		$a = $this->art();
		$g = SP_Cal_Commandes::guides( [ 'c' => $a['pitaines-classiques'], 'e' => $a['pitaines-electroniques'], 'x' => [ 'mesure' => 'pointure', 'tailles' => [ [ 'S', 30.0, 40.0 ] ] ] ] );
		$this->assertSame( [ 10, 1 ], array_map( static function ( $x ) { return count( $x['tailles'] ); }, $g ) );
	}

	public function test_bon(): void {
		$a = $this->art();
		$x = static function ( $cle, $t, $m = '' ) { return [ $cle => [ 'etat' => 'absent', 'taille' => $t, 'modele' => $m ] ]; };
		$b = SP_Cal_Commandes::bon( $a, [
			[ 'A', $x( 'coquille', 'M', 'Homme' ) + $x( 'casque', '__voir' ) ], [ 'B', $x( 'coquille', 'M', 'Femme' ) + $x( 'casque', 'S' ) ],
			[ 'C', $x( 'coquille', 'M', 'Homme' ) + $x( 'article-retire', 'M' ) ], [ 'D', $x( 'coquille', 'XS', 'Homme' ) ],
		] );
		$this->assertSame( [ 'PR 1561 XS 1', 'PR 1561 M 2', 'PR 2066 M 1', 'PR 2055 S 1', 'PR 2055 __voir 1' ], array_map( static function ( $l ) { return "{$l['ref']} {$l['taille']} {$l['nb']}"; }, $b ) );
		$this->assertSame( [ 'A' ], $b[4]['noms'] );
	}
}
