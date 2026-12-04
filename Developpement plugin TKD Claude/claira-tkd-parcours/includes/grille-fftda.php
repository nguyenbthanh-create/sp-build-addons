<?php
/**
 * 1.26.0 — Alignement sur la grille FFTDA (décisions du 04/12/2026, accord de l'entraîneur principal).
 *
 * - Ado-Adulte : couleurs FFTDA. Les adhérents gardent leur ceinture, le contenu suit la ceinture :
 *   7e Bleue → 6e, 6e Bleue (*) → 5e, 5e Bleue (**) → 4e, 4e Rouge → 3e, 3e Rouge (*) → 2e, 2e Rouge (**) → 1er ;
 *   nouveau 7e keup « Jaune (**) » ; l'ancien 1er keup « Rouge (***) » passe en brouillon (ses élèves deviennent 1er keup).
 * - À partir de la rouge (3e keup), Enfant et Ado-Adulte : techniques et poomsae de l'affiche FFTDA
 *   (Taegeuk 6 pour le 3e keup, 7 pour le 2e, 8 pour le 1er). Rouges sans étoiles.
 * - Avant la rouge : les techniques FFTDA absentes du programme du club sont AJOUTÉES (rien n'est retiré), au keup
 *   de l'affiche pour l'Ado-Adulte, au grade de même poomsae pour l'Enfant.
 *
 * Source : affiche FFTDA « Programme technique – Passages de grades Taekwondo » (2020). Orthographe des noms et
 * traductions écrites par le club : à relire par l'entraîneur principal (modifiables dans l'administration).
 * Une seule fois (option claira_tkd_grille_fftda). Si les grades ne sont pas dans l'état attendu, rien n'est modifié
 * et la raison est gardée dans l'option.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Textes ajoutés ou remplacés. Clés : techniques par niveau FFTDA (keup obtenu). */
function claira_tkd_fftda_textes() {
	return array(
		// Avant la rouge : ajouts.
		9 => array(
			'bras'   => "Tchariot Seugui - Position garde-à-vous\nNarani Tchoumbi Seugui - Position de préparation, pieds parallèles",
			'jambes' => "Mireu Tchagui - Coup de pied poussé\nAn Tchagui - Coup de pied de l'extérieur vers l'intérieur",
		),
		8 => array(
			'bras'   => '',
			'jambes' => "Bakat Tchagui - Coup de pied de l'intérieur vers l'extérieur\nAp Bal Bandal Tchagui - Semi-circulaire de la jambe avant\nAp Bal Ap Tchagui - Coup de pied de face de la jambe avant",
		),
		7 => array(
			'bras'   => "Han Sonnal Bakat Tchigui - Frappe tranchant d'une main vers l'extérieur\nHan Sonnal Arae Makki - Blocage bas tranchant d'une main",
			'jambes' => "Koro Bandal Tchagui - Semi-circulaire avec pas d'appel\n360 Bandal Tchagui - Semi-circulaire avec un tour complet\nBandal Tchagui en retrait - Semi-circulaire en reculant",
		),
		6 => array(
			'bras'   => "Moureup Tchigui - Frappe du genou\nHetcho Arae Makki - Blocage bas en écartant les deux bras\nHetcho Montonn Bakat Makki - Blocage moyen vers l'extérieur en écartant les deux bras\nHetcho An Palmok Montonn Makki - Blocage moyen en écartant, intérieur des avant-bras",
			'jambes' => '',
		),
		5 => array(
			'bras'   => "Deung Joomok Tchigui - Frappe du revers du poing\nBakat Joomok Tchigui - Frappe du poing vers l'extérieur\nSonnal Arae Makki - Blocage bas double tranchant\nKodoro Bakat Makki - Blocage vers l'extérieur renforcé\nKodoro Arae Makki - Blocage bas renforcé",
			'jambes' => '',
		),
		4 => array(
			'bras'   => "Oreun Seugui / Wen Seugui - Position en équerre, pied droit / pied gauche\nDwitt Koa Seugui - Position pieds croisés, pied arrière\nPalkoup Dollyo Tchigui - Frappe circulaire du coude\nPalkoup Yop Tchigui - Frappe latérale du coude\nPalkoup Olyo Tchigui - Frappe du coude vers le haut\nBatangson Neryo Makki - Blocage paume vers le bas",
			'jambes' => "Koro Dollyo Tchagui / Koro Furyot Tchagui - Circulaire ou fouetté avec pas d'appel\n360 Dollyo Tchagui - Circulaire avec un tour complet\nKoro Neryo Tchagui - Coup de pied marteau avec pas d'appel\n360 Neryo Tchagui - Coup de pied marteau avec un tour complet",
		),
		// À partir de la rouge : programme FFTDA (remplace).
		3 => array(
			'bras'    => 'Révision des techniques de bras des keups précédents',
			'jambes'  => "Dwiro Dora Furyot Tchagui - Coup de pied fouetté en se retournant\nDwiro Dora Yop Tchagui - Coup de pied latéral en se retournant\nMomdolyo Furyot Tchagui - Coup de pied fouetté retourné",
			'poomsae' => 'Youk-Jang',
		),
		2 => array(
			'bras'    => "Beum Seugui - Position du tigre\nJe Tcho Jireugui - Coup de poing paume vers le haut\nDeung Joomok Je Tcho Jireugui - Double coup de poing paumes vers le haut\nKodoro Batangson Montonn Makki - Blocage moyen paume de main, renforcé\nEut Keuro Arae Makki - Blocage bas poignets croisés",
			'jambes'  => 'Révision des techniques de jambes des keups précédents',
			'poomsae' => 'Chil-Jang',
		),
		1 => array(
			'bras'    => "Kawi Makki - Blocage en ciseaux\nOwe San Teul Makki - Blocage en montagne d'un côté",
			'jambes'  => "Twi-o Momdolyo Furyot Tchagui - Coup de pied fouetté retourné sauté\nTwi-o Yop Tchagui - Coup de pied latéral sauté\nTwi-o Dollyo Tchagui - Coup de pied circulaire sauté",
			'poomsae' => 'Pal-Jang',
		),
	);
}

/** Grades publiés d'une tranche d'âge, indexés par rang (« 7e »…). Ado-Adulte : Adolescent ou Adulte. */
function claira_tkd_fftda_grades( $ado ) {
	$posts = get_posts( array(
		'post_type'      => 'tkd_grade',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'tax_query'      => array( array( 'taxonomy' => 'tkd_age_group', 'field' => 'name', 'terms' => $ado ? array( 'Adolescent', 'Adulte' ) : array( 'Enfant' ) ) ),
	) );
	$par = array();
	foreach ( $posts as $p ) {
		if ( ! $ado && has_term( array( 'Adolescent', 'Adulte' ), 'tkd_age_group', $p->ID ) ) {
			continue;
		}
		$par[ trim( (string) get_post_meta( $p->ID, '_claira_tkd_keup_rank', true ) ) ] = $p;
	}
	return $par;
}

/** Ajoute des lignes à un champ (sans doublon : rien si la première ligne ajoutée y est déjà). */
function claira_tkd_fftda_ajouter( $id, $champ, $texte ) {
	if ( '' === $texte ) {
		return;
	}
	$cle    = '_claira_tkd_' . $champ;
	$actuel = trim( (string) get_post_meta( $id, $cle, true ) );
	$prem   = strtok( $texte, "\n" );
	if ( false !== strpos( $actuel, $prem ) ) {
		return;
	}
	update_post_meta( $id, $cle, '' === $actuel ? $texte : $actuel . "\n" . $texte );
}

function claira_tkd_migrate_grille_fftda() {
	if ( get_option( 'claira_tkd_grille_fftda' ) ) {
		return;
	}
	$t   = claira_tkd_fftda_textes();
	$ado = claira_tkd_fftda_grades( true );
	$enf = claira_tkd_fftda_grades( false );

	// État attendu avant la migration.
	$attendu_ado = array( '9e' => 'Jaune', '8e' => 'Jaune (*)', '7e' => 'Bleue', '6e' => 'Bleue (*)', '5e' => 'Bleue (**)',
		'4e' => 'Rouge', '3e' => 'Rouge (*)', '2e' => 'Rouge (**)', '1e' => 'Rouge (***)' );
	$attendu_enf = array( '15e' => 'Jaune', '13e' => 'Orange', '11e' => 'Orange / Verte', '9e' => 'Verte (*)', '7e' => 'Violette (*)',
		'5e' => 'Bleue (*)', '3e' => 'Rouge', '2e' => 'Rouge', '1e' => 'Rouge' );
	$ecarts = array();
	foreach ( array( 'Ado' => array( $ado, $attendu_ado ), 'Enfant' => array( $enf, $attendu_enf ) ) as $nom => $x ) {
		foreach ( $x[1] as $rang => $titre ) {
			if ( ! isset( $x[0][ $rang ] ) || trim( $x[0][ $rang ]->post_title ) !== $titre ) {
				$ecarts[] = $nom . ' ' . $rang . ' : ' . ( isset( $x[0][ $rang ] ) ? $x[0][ $rang ]->post_title : 'absent' );
			}
		}
	}
	if ( $ecarts ) {
		update_option( 'claira_tkd_grille_fftda', array( 'date' => current_time( 'mysql' ), 'erreur' => $ecarts ) );
		return;
	}

	// Ado-Adulte : nouveau 7e keup Jaune (**), copie du 8e (tranches d'âge, âge minimum, vidéo du Yi Jang).
	$p8  = $ado['8e'];
	$new = wp_insert_post( array( 'post_title' => 'Jaune (**)', 'post_type' => 'tkd_grade', 'post_status' => 'publish', 'post_content' => '' ), true );
	if ( is_wp_error( $new ) ) {
		update_option( 'claira_tkd_grille_fftda', array( 'date' => current_time( 'mysql' ), 'erreur' => array( $new->get_error_message() ) ) );
		return;
	}
	wp_set_post_terms( $new, wp_get_post_terms( $p8->ID, 'tkd_age_group', array( 'fields' => 'ids' ) ), 'tkd_age_group', false );
	foreach ( array( 'min_age', 'video_url' ) as $c ) {
		update_post_meta( $new, '_claira_tkd_' . $c, get_post_meta( $p8->ID, '_claira_tkd_' . $c, true ) );
	}
	update_post_meta( $new, '_claira_tkd_poomsae', 'Yi Jang (consolidation)' );
	update_post_meta( $new, '_claira_tkd_tech_bras', $t[7]['bras'] );
	update_post_meta( $new, '_claira_tkd_tech_jambes', $t[7]['jambes'] );
	update_post_meta( $new, '_claira_tkd_keup_rank', '7e' );

	// Ado-Adulte : l'ancien 1er keup Rouge (***) en brouillon (rien n'est supprimé), rang mis de côté.
	wp_update_post( array( 'ID' => $ado['1e']->ID, 'post_status' => 'draft' ) );
	update_post_meta( $ado['1e']->ID, '_claira_tkd_keup_rank', 'ancien 1e (Rouge ***)' );

	// Ado-Adulte : nouveaux rangs (le contenu suit la ceinture) ; rouges sans étoiles.
	$rangs = array( '7e' => array( '6e', null ), '6e' => array( '5e', null ), '5e' => array( '4e', null ),
		'4e' => array( '3e', 'Rouge' ), '3e' => array( '2e', 'Rouge' ), '2e' => array( '1e', 'Rouge' ) );
	foreach ( $rangs as $ancien => $x ) {
		update_post_meta( $ado[ $ancien ]->ID, '_claira_tkd_keup_rank', $x[0] );
		if ( $x[1] ) {
			wp_update_post( array( 'ID' => $ado[ $ancien ]->ID, 'post_title' => $x[1] ) );
		}
	}

	// Avant la rouge : ajouts (Ado : keup FFTDA ; Enfant : grade de même poomsae).
	$avant = array(
		9 => array( $ado['9e'], $enf['15e'] ),
		8 => array( $ado['8e'], $enf['13e'] ),
		7 => array( null, $enf['11e'] ),        // Ado : déjà dans le nouveau 7e keup
		6 => array( $ado['7e'], $enf['9e'] ),   // ancien 7e Bleue = 6e
		5 => array( $ado['6e'], $enf['7e'] ),   // ancien 6e Bleue (*) = 5e
		4 => array( $ado['5e'], $enf['5e'] ),   // ancien 5e Bleue (**) = 4e
	);
	foreach ( $avant as $k => $posts ) {
		foreach ( $posts as $p ) {
			if ( $p ) {
				claira_tkd_fftda_ajouter( $p->ID, 'tech_bras', $t[ $k ]['bras'] );
				claira_tkd_fftda_ajouter( $p->ID, 'tech_jambes', $t[ $k ]['jambes'] );
			}
		}
	}

	// À partir de la rouge : programme FFTDA. Ado : poomsae déjà conformes (contenu suit la ceinture), techniques remplacées.
	$rouges = array( 3 => array( $ado['4e'], $enf['3e'] ), 2 => array( $ado['3e'], $enf['2e'] ), 1 => array( $ado['2e'], $enf['1e'] ) );
	foreach ( $rouges as $k => $posts ) {
		foreach ( $posts as $i => $p ) {
			update_post_meta( $p->ID, '_claira_tkd_tech_bras', $t[ $k ]['bras'] );
			update_post_meta( $p->ID, '_claira_tkd_tech_jambes', $t[ $k ]['jambes'] );
			if ( 1 === $i ) {
				update_post_meta( $p->ID, '_claira_tkd_poomsae', $t[ $k ]['poomsae'] );
			}
		}
	}
	// Enfant 2e keup : Chil-Jang, donc la vidéo du Chil-Jang (celle de l'ancien 3e keup Ado).
	update_post_meta( $enf['2e']->ID, '_claira_tkd_video_url', get_post_meta( $ado['3e']->ID, '_claira_tkd_video_url', true ) );

	wp_cache_flush();
	update_option( 'claira_tkd_grille_fftda', array( 'date' => current_time( 'mysql' ), 'nouveau_7e' => $new ) );
}

/**
 * 1.26.1 — Correction de la 1.26.0 (04/12/2026). Règle donnée par l'utilisateur : le programme d'un grade est ce qu'on
 * apprend en le portant, pour passer le suivant (Ado-Adulte : poomsae à savoir = 10 − grade actuel, Il Jang au 10e et au
 * 9e). Le club était donc déjà aligné sur la FFTDA pour les poomsae : le programme reste attaché au NUMÉRO de keup, seules
 * les couleurs changent (les adhérents, eux, gardent leur ceinture : conversion sp_build inchangée).
 * - Ado-Adulte : grades remis à leur numéro, titres FFTDA (7e Jaune (**), 6e Bleue, 5e Bleue (*), 4e Bleue (**), 3e/2e/1er
 *   Rouge) ; l'ancien 1er keup (révision) republié ; le 7e créé par la 1.26.0 passe en brouillon.
 * - Programme FFTDA d'un keup K = grade K+1 (on l'apprend avant de passer K) : rouge 3e → grade 4e, 2e → 3e, 1er → 2e ;
 *   ajouts d'avant la rouge déplacés d'un grade (Ado) ou au grade du même poomsae (Enfant : 14e, 7e, 6e).
 * - Enfant : poomsae d'origine (Chil-Jang au 3e, Pal Jang au 2e, déjà ceux de la FFTDA), vidéo du 2e remise.
 */
function claira_tkd_fftda_retirer( $id, $champ, $texte ) {
	if ( '' === $texte ) {
		return;
	}
	$cle    = '_claira_tkd_' . $champ;
	$actuel = (string) get_post_meta( $id, $cle, true );
	$sans   = str_replace( array( "\n" . $texte, "\r\n" . str_replace( "\n", "\r\n", $texte ), $texte ), '', $actuel );
	if ( $sans !== $actuel ) {
		update_post_meta( $id, $cle, trim( $sans ) );
	}
}

function claira_tkd_migrate_grille_fftda_corr() {
	if ( get_option( 'claira_tkd_grille_fftda_corr' ) ) {
		return;
	}
	$avant = get_option( 'claira_tkd_grille_fftda' );
	if ( ! is_array( $avant ) || ! empty( $avant['erreur'] ) || empty( $avant['nouveau_7e'] ) ) {
		return; // 1.26.0 pas passée : rien à corriger.
	}
	$t   = claira_tkd_fftda_textes();
	$ado = claira_tkd_fftda_grades( true );
	$enf = claira_tkd_fftda_grades( false );
	$neuf = (int) $avant['nouveau_7e'];
	$anc  = get_posts( array( 'post_type' => 'tkd_grade', 'post_status' => 'draft', 'posts_per_page' => 1, 'meta_key' => '_claira_tkd_keup_rank', 'meta_value' => 'ancien 1e (Rouge ***)' ) );

	// État attendu (celui laissé par la 1.26.0).
	$ecarts = array();
	if ( ! $anc ) {
		$ecarts[] = 'ancien 1er keup introuvable';
	}
	if ( ! isset( $ado['7e'] ) || (int) $ado['7e']->ID !== $neuf ) {
		$ecarts[] = 'Ado 7e : pas le grade créé par la 1.26.0';
	}
	foreach ( array( '6e' => 'Bleue', '5e' => 'Bleue (*)', '4e' => 'Bleue (**)', '3e' => 'Rouge', '2e' => 'Rouge', '1e' => 'Rouge', '8e' => 'Jaune (*)', '9e' => 'Jaune', '10e' => 'Blanche' ) as $r => $titre ) {
		if ( ! isset( $ado[ $r ] ) || trim( $ado[ $r ]->post_title ) !== $titre ) {
			$ecarts[] = 'Ado ' . $r;
		}
	}
	foreach ( array( '15e', '14e', '13e', '11e', '9e', '7e', '6e', '5e', '4e', '3e', '2e', '1e' ) as $r ) {
		if ( ! isset( $enf[ $r ] ) ) {
			$ecarts[] = 'Enfant ' . $r;
		}
	}
	if ( $ecarts ) {
		update_option( 'claira_tkd_grille_fftda_corr', array( 'date' => current_time( 'mysql' ), 'erreur' => $ecarts ) );
		return;
	}

	// 1. Retirer les ajouts posés au mauvais grade par la 1.26.0.
	$mal = array( 9 => array( $ado['9e'] ), 8 => array( $ado['8e'], $enf['13e'] ), 6 => array( $ado['6e'], $enf['9e'] ),
		5 => array( $ado['5e'], $enf['7e'] ), 4 => array( $ado['4e'] ) );
	foreach ( $mal as $k => $posts ) {
		foreach ( $posts as $p ) {
			claira_tkd_fftda_retirer( $p->ID, 'tech_bras', $t[ $k ]['bras'] );
			claira_tkd_fftda_retirer( $p->ID, 'tech_jambes', $t[ $k ]['jambes'] );
		}
	}

	// 2. Ado-Adulte : chaque grade revient à son numéro d'origine, avec le titre FFTDA de ce numéro.
	$p7 = $ado['6e']; $p6 = $ado['5e']; $p5 = $ado['4e']; $p4 = $ado['3e']; $p3 = $ado['2e']; $p2 = $ado['1e']; $p1 = $anc[0];
	foreach ( array( array( $p7, '7e', 'Jaune (**)' ), array( $p6, '6e', 'Bleue' ), array( $p5, '5e', 'Bleue (*)' ), array( $p4, '4e', 'Bleue (**)' ),
		array( $p3, '3e', 'Rouge' ), array( $p2, '2e', 'Rouge' ), array( $p1, '1e', 'Rouge' ) ) as $x ) {
		update_post_meta( $x[0]->ID, '_claira_tkd_keup_rank', $x[1] );
		wp_update_post( array( 'ID' => $x[0]->ID, 'post_title' => $x[2], 'post_status' => 'publish' ) );
	}
	wp_update_post( array( 'ID' => $neuf, 'post_status' => 'draft' ) );
	update_post_meta( $neuf, '_claira_tkd_keup_rank', 'annulé (1.26.0)' );

	// 3. Ajouts d'avant la rouge au bon grade (on les apprend avant de passer le keup FFTDA).
	$bon = array(
		9 => array( $ado['10e'] ),           // Enfant 15e : déjà en place
		8 => array( $ado['9e'], $enf['14e'] ),
		7 => array( $ado['8e'] ),            // Enfant 11e : déjà en place
		6 => array( $p7, $enf['7e'] ),
		5 => array( $p6, $enf['6e'] ),
		4 => array( $p5 ),                   // Enfant 5e : déjà en place
	);
	foreach ( $bon as $k => $posts ) {
		foreach ( $posts as $p ) {
			claira_tkd_fftda_ajouter( $p->ID, 'tech_bras', $t[ $k ]['bras'] );
			claira_tkd_fftda_ajouter( $p->ID, 'tech_jambes', $t[ $k ]['jambes'] );
		}
	}

	// 4. Programme FFTDA des rouges, un grade plus haut. Ado : déjà sur le bon grade (le contenu est revenu avec le numéro).
	$rouges = array( 3 => $enf['4e'], 2 => $enf['3e'], 1 => $enf['2e'] );
	foreach ( $rouges as $k => $p ) {
		update_post_meta( $p->ID, '_claira_tkd_tech_bras', $t[ $k ]['bras'] );
		update_post_meta( $p->ID, '_claira_tkd_tech_jambes', $t[ $k ]['jambes'] );
	}
	update_post_meta( $enf['1e']->ID, '_claira_tkd_tech_bras', 'Kibon - Tout le programme' );
	update_post_meta( $enf['1e']->ID, '_claira_tkd_tech_jambes', 'Kibon - Tout le programme' );
	// Enfant : poomsae d'origine (déjà ceux de la FFTDA), vidéo du Pal Jang remise au 2e keup.
	update_post_meta( $enf['3e']->ID, '_claira_tkd_poomsae', 'Chil-Jang' );
	update_post_meta( $enf['2e']->ID, '_claira_tkd_poomsae', 'Pal Jang' );
	update_post_meta( $enf['2e']->ID, '_claira_tkd_video_url', get_post_meta( $enf['1e']->ID, '_claira_tkd_video_url', true ) );

	wp_cache_flush();
	update_option( 'claira_tkd_grille_fftda_corr', array( 'date' => current_time( 'mysql' ) ) );
}
