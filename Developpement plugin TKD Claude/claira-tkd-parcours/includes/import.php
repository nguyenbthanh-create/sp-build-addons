<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Rangs keup valides par tranche d'âge, dans l'ordre officiel de progression
 * (du grade le plus bas au plus haut). Référence unique utilisée à la fois par
 * le formulaire d'admin (liste déroulante) et par la vue tableau imprimable
 * (ordre d'affichage des lignes) — cf. claira_tkd_sort_grades_by_keup().
 */
function claira_tkd_get_keup_options_by_age() {
    return array(
        'Baby' => array(
            '19e' => '19e',
            '18e' => '18e',
            '17e' => '17e',
            '16e' => '16e',
            '15e' => '15e',
            '14e' => '14e',
            '13e' => '13e',
        ),
        'Enfant' => array(
            '16e' => '16e',
            '15e' => '15e',
            '14e' => '14e',
            '13e' => '13e',
            '12e' => '12e',
            '11e' => '11e',
            '10e' => '10e',
            '9e' => '9e',
            '8e' => '8e',
            '7e' => '7e',
            '6e' => '6e',
            '5e' => '5e',
            '4e' => '4e',
            '3e' => '3e',
            '2e' => '2e',
            '1e' => '1e',
            'Il Poom' => 'Il Poom',
            'Yi Poom' => 'Yi Poom',
            'Sam Poom' => 'Sam Poom',
        ),
        'Adolescent' => array(
            '10e' => '10e',
            '9e' => '9e',
            '8e' => '8e',
            '7e' => '7e',
            '6e' => '6e',
            '5e' => '5e',
            '4e' => '4e',
            '3e' => '3e',
            '2e' => '2e',
            '1e' => '1e',
            'Il Poom' => 'Il Poom',
            '1er Dan' => '1er Dan',
        ),
        'Adulte' => array(
            '10e' => '10e',
            '9e' => '9e',
            '8e' => '8e',
            '7e' => '7e',
            '6e' => '6e',
            '5e' => '5e',
            '4e' => '4e',
            '3e' => '3e',
            '2e' => '2e',
            '1e' => '1e',
            'Il Poom' => 'Il Poom',
            '1er Dan' => '1er Dan',
        ),
    );
}

/**
 * Référentiel de progression technique (extrait des tableaux Enfant et Ado/Adulte).
 * Sert de source pour l'import en masse déclenché depuis la page d'administration TKD Parcours.
 *
 * `min_age` : âge minimum conseillé (repris de l'ancienne page « Schéma des
 * grades »), affiché par [claira_tkd_schema_grades]. Une entrée sans clé
 * tech_bras / tech_jambes / poomsae (grades Baby, Il Poom Ado/Adulte) ne
 * touche pas à ces champs : ils restent tels que saisis dans l'admin.
 */
function claira_tkd_get_import_data() {
    return array(
        // --- Baby : 19e à 13e (pas de référentiel technique pour l'instant) ---
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '19e',
            'min_age'     => '3',
            'title'       => 'Blanche',
        ),
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '18e',
            'min_age'     => '3',
            'title'       => 'Blanche / Jaune',
        ),
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '17e',
            'min_age'     => '4',
            'title'       => 'Jaune',
        ),
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '16e',
            'min_age'     => '4',
            'title'       => 'Jaune (*)',
        ),
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '15e',
            'min_age'     => '4',
            'title'       => 'Jaune / Orange',
        ),
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '14e',
            'min_age'     => '5',
            'title'       => 'Orange',
        ),
        array(
            'age_groups'  => array( 'Baby' ),
            'keup_rank'   => '13e',
            'min_age'     => '5',
            'title'       => 'Orange (*)',
        ),

        // --- Enfant : 16e à Sam Poom ---
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '16e',
            'min_age'     => '7',
            'title'       => 'Blanche',
            'tech_bras'   => 'Montonn Jireugui - Poing niveau moyen',
            'tech_jambes' => 'Ap paldolegui - Levée de jambe',
            'poomsae'     => '',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '15e',
            'min_age'     => '7',
            'title'       => 'Jaune',
            'tech_bras'   => 'Arae Makki - Blocage bas',
            'tech_jambes' => 'Ap Tchagui - Coup de pied de face niveau visage',
            'poomsae'     => '',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '14e',
            'min_age'     => '7',
            'title'       => 'Jaune / Orange',
            'tech_bras'   => 'Momtong Makki - Blocage moyen vers intérieur',
            'tech_jambes' => 'Neryo Tchagui - Coup de pied marteau',
            'poomsae'     => '1/2 Taegeuk 1 (Il Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '13e',
            'min_age'     => '7',
            'title'       => 'Orange',
            'tech_bras'   => 'Olgoul Makki - Blocage visage',
            'tech_jambes' => 'Yop Tchagui - Coup de pied latéral',
            'poomsae'     => 'Taegeuk 1 (Il Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '12e',
            'min_age'     => '7',
            'title'       => 'Orange (*)',
            'tech_bras'   => 'Montonn Doubonn Jireugui - Enchaînement de deux coups de poing',
            'tech_jambes' => 'Bandal Tchagui - Semi-circulaire ventre',
            'poomsae'     => '1/2 Taegeuk 2 (Yi Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '11e',
            'min_age'     => '7',
            'title'       => 'Orange / Verte',
            'tech_bras'   => 'Sonnal Mok Tchigui - Frappe tranchant cou',
            'tech_jambes' => 'Dollyo Tchagui - Circulaire niveau visage',
            'poomsae'     => 'Taegeuk 2 complet',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '10e',
            'min_age'     => '8',
            'title'       => 'Verte',
            'tech_bras'   => "Bakkat Makki - Blocage vers l'extérieur avant-bras",
            'tech_jambes' => 'Dwit Tchagui - Coup de pied arrière',
            'poomsae'     => '1/2 Taegeuk 3 (Sam Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '9e',
            'min_age'     => '8',
            'title'       => 'Verte (*)',
            'tech_bras'   => 'Sonnal montonn Makki - Blocage double tranchant',
            'tech_jambes' => 'Twi-o Ap Tchagui - Coup de pied sauté de face',
            'poomsae'     => 'Taegeuk 3 complet',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '8e',
            'min_age'     => '8',
            'title'       => 'Violette',
            'tech_bras'   => 'Pyon Son Kkeut Jireugui - Pique de doigts',
            'tech_jambes' => 'Furyot Tchagui - Coup de pied fouetté',
            'poomsae'     => '1/2 Taegeuk 4 (Sa Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '7e',
            'min_age'     => '8',
            'title'       => 'Violette (*)',
            'tech_bras'   => 'Jebi Poom Mok Tchigui - Bloc. haut + frappe cou',
            'tech_jambes' => 'Momdolyo Tchagui - Retourné circulaire',
            'poomsae'     => 'Taegeuk 4 complet',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '6e',
            'min_age'     => '9',
            'title'       => 'Bleue',
            'tech_bras'   => 'Palkoup Tchigui - Frappe du coude',
            'tech_jambes' => 'Twi-o Yop Tchagui - Sauté latéral',
            'poomsae'     => '1/2 Taegeuk 5 (Oh Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '5e',
            'min_age'     => '9',
            'title'       => 'Bleue (*)',
            'tech_bras'   => 'Me Joomok Tchigui - Frappe marteau poing',
            'tech_jambes' => 'Twi-o Dollyo Tchagui - Sauté circulaire',
            'poomsae'     => 'Taegeuk 5 complet',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '4e',
            'min_age'     => '9',
            'title'       => 'Bleue (**)',
            'tech_bras'   => 'Eotgoreo Makki - Blocage croisé bas/haut',
            'tech_jambes' => 'Nare Tchagui - Double coup de pied',
            'poomsae'     => 'Taegeuk 6 complet (Youk Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '3e',
            'min_age'     => '11',
            'title'       => 'Rouge',
            'tech_bras'   => 'Batangson Montonn Makki - Blocage paume niveau moyen',
            'tech_jambes' => 'Twi-o Dwit Tchagui - Sauté arrière',
            'poomsae'     => 'Taegeuk 7 complet (Chil Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '2e',
            'min_age'     => '11',
            'title'       => 'Rouge', // plus d'étoiles à partir de la rouge (1.25.0)
            'tech_bras'   => 'Kawi Makki - Blocage en ciseaux',
            'tech_jambes' => 'Twi-o Mondolyo Tchagui - Sauté retourné',
            'poomsae'     => 'Taegeuk 8 complet (Pal Jang)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => '1e',
            'min_age'     => '11',
            'title'       => 'Rouge', // plus d'étoiles à partir de la rouge (1.25.0)
            'tech_bras'   => 'Maîtrise des enchaînements cibles et combinaisons',
            'tech_jambes' => '',
            'poomsae'     => 'Révision Globale (1 à 8)',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => 'Il Poom',
            'min_age'     => '12',
            'title'       => 'Rouge / Noire',
            'tech_bras'   => 'Techniques spécifiques Koryo & Cibles Multiples',
            'tech_jambes' => '',
            'poomsae'     => 'Koryo Poomsae',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => 'Yi Poom',
            'min_age'     => '12',
            'title'       => 'Rouge / Noire',
            'tech_bras'   => 'Techniques spécifiques Keumgang & Maintien équilibre',
            'tech_jambes' => '',
            'poomsae'     => 'Keumgang Poomsae',
        ),
        array(
            'age_groups'  => array( 'Enfant' ),
            'keup_rank'   => 'Sam Poom',
            'min_age'     => '12',
            'title'       => 'Rouge / Noire',
            'tech_bras'   => 'Techniques spécifiques Taebaek & Précision raquettes',
            'tech_jambes' => '',
            'poomsae'     => 'Taebaek Poomsae',
        ),

        // --- Ado & Adulte : 10e à 1er Dan ---
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '10e',
            'min_age'     => '11',
            'title'       => 'Blanche',
            'tech_bras'   => "Joomok Jireugui - Poing niveau moyen\nArae Makki - Blocage bas",
            'tech_jambes' => "Ap Cha Oligui - Levée de jambe tendue\nAp Tchagui - Coup de pied de face",
            'poomsae'     => 'Taegeuk 1 (Il Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '9e',
            'min_age'     => '11',
            'title'       => 'Jaune',
            'tech_bras'   => "Momtong Makki - Blocage moyen intérieur\nOlgoul Makki - Blocage visage",
            'tech_jambes' => "Neryo Tchagui - Coup de pied marteau\nYop Tchagui - Coup de pied latéral",
            'poomsae'     => 'Taegeuk 1 (Il Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '8e',
            'min_age'     => '11',
            'title'       => 'Jaune (*)',
            'tech_bras'   => "Momtong An Makki - Blocage moyen ext.\nSonnal Mok Tchigui - Frappe tranchant cou",
            'tech_jambes' => "Bandal Tchagui - Semi-circulaire\nDollyo Tchagui - Circulaire niveau visage",
            'poomsae'     => 'Taegeuk 2 (Yi Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '7e',
            'min_age'     => '12',
            'title'       => 'Bleue',
            'tech_bras'   => "Bakkat Makki - Blocage vers l'extérieur\nSonnal Makki - Blocage double tranchant",
            'tech_jambes' => "Dwit Tchagui - Coup de pied arrière\nTwi-o Ap Tchagui - Sauté de face",
            'poomsae'     => 'Taegeuk 3 (Sam Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '6e',
            'min_age'     => '12',
            'title'       => 'Bleue (*)',
            'tech_bras'   => "Pyon Son Kkeut Jireugui - Pique de doigts\nJebi Poom Mok Tchigui - Bloc. haut + frappe cou",
            'tech_jambes' => "Houryo Tchagui - Coup de pied fouetté\nMomdolyo Tchagui - Retourné circulaire",
            'poomsae'     => 'Taegeuk 4 (Sa Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '5e',
            'min_age'     => '12',
            'title'       => 'Bleue (**)',
            'tech_bras'   => "Palkoup Tchigui - Frappe du coude\nMe Joomok Tchigui - Frappe marteau poing",
            'tech_jambes' => "Twi-o Yop Tchagui - Sauté latéral\nTwi-o Dollyo Tchagui - Sauté circulaire",
            'poomsae'     => 'Taegeuk 5 (Oh Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '4e',
            'min_age'     => '13',
            'title'       => 'Rouge',
            'tech_bras'   => 'Eotgoreo Makki - Blocage croisé bas/haut',
            'tech_jambes' => 'Nare Tchagui - Double coup de pied',
            'poomsae'     => 'Taegeuk 6 (Youk Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '3e',
            'min_age'     => '13',
            'title'       => 'Rouge (*)',
            'tech_bras'   => 'Batangson Makki - Blocage paume',
            'tech_jambes' => 'Twi-o Dwit Tchagui - Sauté arrière',
            'poomsae'     => 'Taegeuk 7 (Chil Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '2e',
            'min_age'     => '13',
            'title'       => 'Rouge (**)',
            'tech_bras'   => 'Kawi Makki - Blocage en ciseaux',
            'tech_jambes' => 'Twi-o Mondolyo Tchagui - Sauté retourné',
            'poomsae'     => 'Taegeuk 8 (Pal Jang) complet',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '1e',
            'min_age'     => '13',
            'title'       => 'Rouge (***)',
            'tech_bras'   => 'Maîtrise complète des enchaînements - Combinaisons cibles (Sautés + Rotation)',
            'tech_jambes' => '',
            'poomsae'     => 'Révision Globale (1 à 8)',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => 'Il Poom',
            'min_age'     => '14+',
            'title'       => 'Rouge / Noire',
        ),
        array(
            'age_groups'  => array( 'Adolescent', 'Adulte' ),
            'keup_rank'   => '1er Dan',
            'min_age'     => '14+',
            'title'       => 'Noire',
            'tech_bras'   => 'Techniques spécifiques Koryo - Cibles multiples / Précision absolue',
            'tech_jambes' => '',
            'poomsae'     => 'Koryo Poomsae',
        ),
    );
}

/**
 * Retrouve un grade déjà importé pour un rang keup donné, restreint aux
 * tranches d'âge fournies (le même libellé de keup existe dans plusieurs
 * tranches d'âge, donc le rang seul ne suffit pas à identifier le grade).
 */
function claira_tkd_import_find_existing_grade_id( $keup_rank, array $age_term_ids ) {
    if ( empty( $age_term_ids ) ) {
        return 0;
    }

    $query = new WP_Query( array(
        'post_type'      => 'tkd_grade',
        'post_status'    => 'any',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => array(
            array(
                'key'   => '_claira_tkd_keup_rank',
                'value' => $keup_rank,
            ),
        ),
        'tax_query'      => array(
            array(
                'taxonomy' => 'tkd_age_group',
                'field'    => 'term_id',
                'terms'    => $age_term_ids,
            ),
        ),
    ) );

    return $query->have_posts() ? (int) $query->posts[0] : 0;
}

/**
 * Crée ou met à jour tous les grades du référentiel en une seule passe.
 * Un grade existant est retrouvé par (tranche d'âge + rang keup) et mis à
 * jour ; sinon il est créé. Les grades Ado et Adulte partagent le même
 * poste car le référentiel technique est identique pour ces deux tranches.
 */
function claira_tkd_run_bulk_import() {
    $created = 0;
    $updated = 0;

    foreach ( claira_tkd_get_import_data() as $entry ) {
        $age_term_ids = array();
        foreach ( $entry['age_groups'] as $age_name ) {
            $term = get_term_by( 'name', $age_name, 'tkd_age_group' );
            if ( $term && ! is_wp_error( $term ) ) {
                $age_term_ids[] = $term->term_id;
            }
        }

        $existing_id = claira_tkd_import_find_existing_grade_id( $entry['keup_rank'], $age_term_ids );

        $post_data = array(
            'post_title'   => $entry['title'],
            'post_content' => '',
            'post_type'    => 'tkd_grade',
            'post_status'  => 'publish',
        );

        if ( $existing_id ) {
            $post_data['ID'] = $existing_id;
        }

        $grade_id = wp_insert_post( $post_data, true );
        if ( is_wp_error( $grade_id ) ) {
            continue;
        }

        foreach ( array( 'tech_bras', 'tech_jambes', 'poomsae' ) as $field ) {
            if ( array_key_exists( $field, $entry ) ) {
                update_post_meta( $grade_id, '_claira_tkd_' . $field, $entry[ $field ] );
            }
        }
        update_post_meta( $grade_id, '_claira_tkd_keup_rank', $entry['keup_rank'] );

        // L'âge minimum n'est qu'une valeur de départ : on ne l'impose pas à un
        // grade où il a déjà été renseigné (éventuellement ajusté dans l'admin).
        if ( ! empty( $entry['min_age'] ) && '' === (string) get_post_meta( $grade_id, '_claira_tkd_min_age', true ) ) {
            update_post_meta( $grade_id, '_claira_tkd_min_age', $entry['min_age'] );
        }

        if ( $age_term_ids ) {
            wp_set_post_terms( $grade_id, $age_term_ids, 'tkd_age_group', false );
        }

        if ( $existing_id ) {
            $updated++;
        } else {
            $created++;
        }
    }

    return array(
        'created' => $created,
        'updated' => $updated,
    );
}

/**
 * Migration unique (v1.4.0) : harmonise les libellés de rang poom déjà
 * enregistrés en base sur ceux du site (« Il Poom / Yi Poom / Sam Poom »).
 * Sans elle, l'import en masse ne retrouverait plus les grades existants
 * (recherche par rang keup) et les créerait en double.
 */
function claira_tkd_migrate_poom_labels() {
    if ( get_option( 'claira_tkd_poom_labels_migrated' ) ) {
        return;
    }

    global $wpdb;
    $renames = array(
        'Poom'    => 'Il Poom',
        'II Poom' => 'Il Poom',
        'Y Poom'  => 'Yi Poom',
    );
    foreach ( $renames as $old => $new ) {
        $wpdb->update(
            $wpdb->postmeta,
            array( 'meta_value' => $new ),
            array( 'meta_key' => '_claira_tkd_keup_rank', 'meta_value' => $old )
        );
    }
    wp_cache_flush();

    update_option( 'claira_tkd_poom_labels_migrated', 1 );
}

/**
 * 1.25.0 (décision du 04/12/2026) : à partir de la ceinture rouge, on ne parle plus d'étoiles mais du numéro
 * de keup. Enfant : « Rouge (*) » (2e keup) et « Rouge (**) » (1er keup) deviennent « Rouge ». Une seule fois.
 * Les grades Ado-Adulte ne changent pas ici (alignement FFTDA en attente).
 */
function claira_tkd_migrate_rouge_sans_etoiles() {
    if ( get_option( 'claira_tkd_rouge_sans_etoiles' ) ) {
        return;
    }
    $faits = 0;
    $grades = get_posts( array(
        'post_type'      => 'tkd_grade',
        'post_status'    => 'any',
        'posts_per_page' => -1,
        'tax_query'      => array( array( 'taxonomy' => 'tkd_age_group', 'field' => 'name', 'terms' => 'Enfant' ) ),
    ) );
    foreach ( $grades as $g ) {
        if ( has_term( array( 'Adolescent', 'Adulte' ), 'tkd_age_group', $g->ID ) ) {
            continue;
        }
        $rang = trim( (string) get_post_meta( $g->ID, '_claira_tkd_keup_rank', true ) );
        if ( preg_match( '/^[12]\s*(e|er)\b/i', $rang ) && preg_match( '/^\s*rouge\s*\(\*+\)\s*$/i', $g->post_title ) ) {
            wp_update_post( array( 'ID' => $g->ID, 'post_title' => 'Rouge' ) );
            $faits++;
        }
    }
    update_option( 'claira_tkd_rouge_sans_etoiles', array( 'date' => current_time( 'mysql' ), 'grades' => $faits ) );
}
