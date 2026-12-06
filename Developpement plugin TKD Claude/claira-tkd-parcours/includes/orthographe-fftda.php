<?php
/**
 * 1.28.0 — Noms des techniques écrits comme sur les cartes de Kibon FFTDA (demande de l'utilisateur, 06/12/2026).
 *
 * Les cartes du club, leur lexique et les cahiers techniques (champs « techniques de bras / de jambes » des grades)
 * reprennent l'orthographe FFTDA : Momtong, Jileugui, Maki, Eulgoul, Dolyeu, Foulyeu, Tuyeu… Les cartes FFTDA ne
 * changent pas. Seul le nom (avant « - ») est réécrit, pas la traduction. Une seule fois en base
 * (option claira_tkd_orthographe_fftda) ; les fichiers de cartes ont été réécrits avec les mêmes règles.
 * Noms absents des cartes FFTDA (Ap Paldolegui, Nare Tchagui…) : inchangés.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Règles dans l'ordre (expressions avant mots) : orthographe du club => orthographe FFTDA. */
function claira_tkd_orthographe_fftda_regles() {
	return array(
		'Deung Joomok Je Tcho Jireugui' => 'Dou Joumok Jetcheu Jileugui', // double coup de poing (carte FFTDA)
		'Pyon Son Kkeut Jireugui'       => 'Pyon Son Keut Tchireugui',
		'Je Tcho'                       => 'Jetcheu',
		'Eut Keuro'                     => 'Eut Kouro',
		'Eotgoreo'                      => 'Eut Kouro',
		'Jebi Poom'                     => 'Jebipoum',
		'Twi-o'                         => 'Tuyeu',
		'Momdolyo'                      => 'Mom Dolyeu',
		'Mondolyo'                      => 'Mom Dolyeu',
		'Montonn'                       => 'Momtong',
		'Jireugui'                      => 'Jileugui',
		'Makki'                         => 'Maki',
		'Arae'                          => 'Are',
		'Olgoul'                        => 'Eulgoul',
		'Joomok'                        => 'Joumok',
		'Batangson'                     => 'Batang Son',
		'Kawi'                          => 'Kaoui',
		'Neryo'                         => 'Nelyeu',
		'Dollyo'                        => 'Dolyeu',
		'Dwit'                          => 'Dwitt',
		'Furyot'                        => 'Foulyeu',
		'Tchoumjoum'                    => 'Joutchoum',
		'Kkeut'                         => 'Keut',
		'Bakat'                         => 'Bakkat',
		'Hetcho'                        => 'Hetcheu',
		'Kodoro'                        => 'Keudeuro',
		'Olyo'                          => 'Olyeu',
		'Moureup'                       => 'Mouroup',
		'Koro'                          => 'Kouroh',
	);
}

/** Un nom de technique réécrit (mots entiers, majuscules ignorées ; « Dwitt » n'est pas touché). */
function claira_tkd_orthographe_fftda_nom( $nom ) {
	foreach ( claira_tkd_orthographe_fftda_regles() as $club => $fftda ) {
		$nom = preg_replace( '/(?<![\p{L}-])' . preg_quote( $club, '/' ) . '(?![\p{L}-])/iu', $fftda, $nom );
	}
	return $nom;
}

/** Texte d'un cahier (une technique par ligne, « Nom - traduction ») : seul le nom est réécrit. */
function claira_tkd_orthographe_fftda_texte( $texte ) {
	$lignes = preg_split( '/(\r?\n)/', (string) $texte, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $lignes as $i => $l ) {
		if ( 1 === $i % 2 ) {
			continue; // fin de ligne
		}
		$p = strpos( $l, ' - ' );
		$lignes[ $i ] = false === $p ? claira_tkd_orthographe_fftda_nom( $l ) : claira_tkd_orthographe_fftda_nom( substr( $l, 0, $p ) ) . substr( $l, $p );
	}
	return implode( '', $lignes );
}

/** Clé d'une technique pour retrouver sa vidéo : orthographe FFTDA, lettres seules, en majuscules. */
function claira_tkd_cle_technique( $nom ) {
	$nom = preg_split( '/\s[-–]\s/u', (string) $nom )[0];
	return strtoupper( preg_replace( '/[^a-z]/i', '', remove_accents( claira_tkd_orthographe_fftda_nom( $nom ) ) ) );
}

/** Réécrit une fois les cahiers techniques de tous les grades (publiés ou non). */
function claira_tkd_migrate_orthographe_fftda() {
	if ( get_option( 'claira_tkd_orthographe_fftda' ) ) {
		return;
	}
	$ids = get_posts( array( 'post_type' => 'tkd_grade', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	$n   = 0;
	foreach ( $ids as $id ) {
		foreach ( array( '_claira_tkd_tech_bras', '_claira_tkd_tech_jambes' ) as $cle ) {
			$avant = (string) get_post_meta( $id, $cle, true );
			$apres = claira_tkd_orthographe_fftda_texte( $avant );
			if ( $apres !== $avant ) {
				update_post_meta( $id, $cle, wp_slash( $apres ) );
				$n++;
			}
		}
	}
	update_option( 'claira_tkd_orthographe_fftda', array( 'date' => current_time( 'mysql' ), 'champs' => $n ) );
}
