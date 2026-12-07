<?php
/**
 * Santa secret (sp_build/includes/class-santa.php, 02/12/2026) : tirage, interdictions, désistement.
 */

use PHPUnit\Framework\TestCase;

final class SantaTest extends TestCase {

	public function test_interdits_bloc_dans_les_deux_sens_et_sens_unique(): void {
		$i = SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 1, 2, 3 ] ], [ 't' => 'sens', 'de' => 4, 'vers' => [ 1 ] ] ] );
		$this->assertTrue( isset( $i[1][2], $i[2][1], $i[3][1], $i[4][1] ) );
		$this->assertFalse( isset( $i[1][4] ) );
		$this->assertFalse( isset( $i[1][1] ) );
	}

	public function test_tirage_toujours_complet_et_sans_interdit(): void {
		$ids = range( 1, 30 );
		$int = SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 1, 2, 3, 4 ] ], [ 't' => 'bloc', 'p' => [ 10, 11 ] ], [ 't' => 'sens', 'de' => 5, 'vers' => [ 6, 7 ] ] ] );
		for ( $n = 0; $n < 300; $n++ ) {
			$t = SP_Cal_Santa::tirer( $ids, $int );
			$this->assertTrue( SP_Cal_Santa::tirage_coherent( $t, $ids ) );
			foreach ( $t as $a => $b ) $this->assertFalse( isset( $int[ $a ][ $b ] ) );
			$this->assertSame( 0, SP_Cal_Santa::nb_croises( $t ) );
		}
	}

	public function test_tirage_contraint_trouve_et_impossible_detecte(): void {
		// 1 et 2 ne se tirent pas, 3 et 4 non plus : il reste des tirages, tous trouvables.
		$int = SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 1, 2 ] ], [ 't' => 'bloc', 'p' => [ 3, 4 ] ] ] );
		for ( $n = 0; $n < 100; $n++ ) $this->assertTrue( SP_Cal_Santa::tirage_coherent( SP_Cal_Santa::tirer( [ 1, 2, 3, 4 ], $int ), [ 1, 2, 3, 4 ] ) );
		// Famille de 3 sur 4 : impossible.
		$this->assertNull( SP_Cal_Santa::tirer( [ 1, 2, 3, 4 ], SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 1, 2, 3 ] ] ] ) ) );
		$this->assertNull( SP_Cal_Santa::tirer( [ 1 ], [] ) );
	}

	public function test_chacun_peut_tomber_sur_tous_les_autres(): void {
		$vus = [];
		for ( $n = 0; $n < 400; $n++ ) foreach ( SP_Cal_Santa::tirer( [ 1, 2, 3, 4, 5 ], [] ) as $a => $b ) $vus[ "$a-$b" ] = true;
		$this->assertSame( 20, count( $vus ) );
	}

	public function test_desistement_change_une_ou_deux_personnes(): void {
		$this->assertSame( [ 1 => 3 ], SP_Cal_Santa::remplacer( [ 1 => 2, 2 => 3, 3 => 1 ], 2, [] ) );
		for ( $n = 0; $n < 300; $n++ ) {
			$ids = range( 1, 10 );
			$int = SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 1, 2, 3 ] ], [ 't' => 'sens', 'de' => 4, 'vers' => [ 5 ] ] ] );
			$t   = SP_Cal_Santa::tirer( $ids, $int );
			$x   = random_int( 1, 10 );
			$c   = SP_Cal_Santa::remplacer( $t, $x, $int );
			$this->assertNotNull( $c );
			$this->assertLessThanOrEqual( 2, count( $c ) );
			$apres = array_replace( $t, $c );
			unset( $apres[ $x ] );
			$this->assertTrue( SP_Cal_Santa::tirage_coherent( $apres, array_values( array_diff( $ids, [ $x ] ) ) ) );
			foreach ( $apres as $a => $b ) $this->assertFalse( isset( $int[ $a ][ $b ] ) );
		}
		// Paire croisée : celui qui reste échange avec un autre.
		$c = SP_Cal_Santa::remplacer( [ 1 => 2, 2 => 1, 3 => 4, 4 => 5, 5 => 3 ], 1, [] );
		$this->assertSame( 2, count( $c ) );
		$this->assertNull( SP_Cal_Santa::remplacer( [ 1 => 2, 2 => 1 ], 1, [] ) );
	}

	public function test_inscription_apres_envoi_change_un_seul_tirage(): void {
		$int = SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 9, 2 ] ] ] ); // 9 = nouveau, même famille que 2
		for ( $n = 0; $n < 200; $n++ ) {
			$t = SP_Cal_Santa::tirer( [ 1, 2, 3, 4, 5 ], [] );
			$c = SP_Cal_Santa::inserer( $t, 9, $int );
			$this->assertNotNull( $c );
			$this->assertSame( 2, count( $c ) );
			$this->assertSame( 9, array_values( $c )[0] );          // A offre au nouveau
			$this->assertArrayHasKey( 9, $c );                      // le nouveau offre à l'ancien destinataire de A
			$apres = array_replace( $t, $c );
			$this->assertTrue( SP_Cal_Santa::tirage_coherent( $apres, [ 1, 2, 3, 4, 5, 9 ] ) );
			$this->assertSame( 1, count( array_diff_assoc( array_diff_key( $apres, [ 9 => 0 ] ), $t ) ) ); // un seul ancien tirage change
			$this->assertNotSame( 2, array_key_first( $c ) );
			$this->assertNotSame( 2, $c[9] );
		}
		$this->assertNull( SP_Cal_Santa::inserer( [ 1 => 2, 2 => 1 ], 1, [] ) ); // déjà dedans
		$this->assertNull( SP_Cal_Santa::inserer( [ 1 => 2, 2 => 1 ], 9, SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 9, 1, 2 ] ] ] ) ) );
	}

	public function test_cartes_pas_encore_ouvertes_choisies_d_abord(): void {
		$vus = [ 1 => true, 2 => true, 3 => true, 4 => true ]; // seul 5 n'a pas ouvert sa carte
		for ( $n = 0; $n < 200; $n++ ) {
			$t = SP_Cal_Santa::tirer( [ 1, 2, 3, 4, 5 ], [] );
			$c = SP_Cal_Santa::inserer( $t, 9, [], $vus );
			$this->assertSame( 5, array_key_first( $c ) );
			$this->assertTrue( SP_Cal_Santa::tirage_coherent( array_replace( $t, $c ), [ 1, 2, 3, 4, 5, 9 ] ) );
		}
		// 5 interdit avec le nouveau : on se rabat sur quelqu'un qui a déjà vu sa carte.
		$int = SP_Cal_Santa::interdits( [ [ 't' => 'bloc', 'p' => [ 9, 5 ] ] ] );
		for ( $n = 0; $n < 100; $n++ ) {
			$t = SP_Cal_Santa::tirer( [ 1, 2, 3, 4, 5 ], [] );
			$c = SP_Cal_Santa::inserer( $t, 9, $int, $vus );
			$this->assertNotNull( $c );
			$this->assertNotSame( 5, array_key_first( $c ) );
		}
		// Désistement avec échange : le second est pris chez ceux qui n'ont pas ouvert leur carte.
		$int = SP_Cal_Santa::interdits( [ [ 't' => 'sens', 'de' => 1, 'vers' => [ 3 ] ] ] );
		for ( $n = 0; $n < 200; $n++ ) {
			$c = SP_Cal_Santa::remplacer( [ 1 => 2, 2 => 3, 3 => 4, 4 => 5, 5 => 6, 6 => 1 ], 2, $int, [ 3 => true, 4 => true, 6 => true ] ); // seul 5 peut échanger sans être vu
			$this->assertSame( [ 1 => 6, 5 => 3 ], $c );
		}
		$this->assertSame( [ 4 ], array_slice( SP_Cal_Santa::pas_vus_d_abord( [ 4, 1, 2, 3 ], [ 4 => true ] ), 3 ) );
	}

	public function test_familles_et_age(): void {
		$this->assertSame( [ [ 1, 3 ] ], SP_Cal_Santa::familles( [ 1 => 'a@x.fr', 2 => 'b@x.fr', 3 => 'a@x.fr', 4 => '', 5 => '' ] ) );
		$this->assertSame( 17, SP_Cal_Santa::age( (object) [ 'annee_naissance' => 2008, 'date_naissance' => '03/12' ], '2026-12-02' ) );
		$this->assertSame( 18, SP_Cal_Santa::age( (object) [ 'annee_naissance' => 2008, 'date_naissance' => '02/12' ], '2026-12-02' ) );
		$this->assertNull( SP_Cal_Santa::age( (object) [ 'annee_naissance' => 0, 'date_naissance' => '' ], '2026-12-02' ) );
	}
}
