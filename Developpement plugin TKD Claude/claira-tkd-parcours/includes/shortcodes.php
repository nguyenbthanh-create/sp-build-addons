<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function claira_tkd_get_belt_color_class( $title ) {
    $title = strtolower( $title );

    if ( false !== strpos( $title, 'noir' ) || false !== strpos( $title, 'noire' ) || false !== strpos( $title, 'dan' ) || false !== strpos( $title, 'poom' ) || false !== strpos( $title, 'black' ) ) {
        return 'claira-tkd-belt-black';
    }
    if ( false !== strpos( $title, 'rouge' ) ) {
        return 'claira-tkd-belt-red';
    }
    if ( false !== strpos( $title, 'bleu' ) || false !== strpos( $title, 'bleue' ) ) {
        return 'claira-tkd-belt-blue';
    }
    if ( false !== strpos( $title, 'vert' ) || false !== strpos( $title, 'verte' ) ) {
        return 'claira-tkd-belt-green';
    }
    if ( false !== strpos( $title, 'violet' ) || false !== strpos( $title, 'violette' ) || false !== strpos( $title, 'purp' ) ) {
        return 'claira-tkd-belt-purple';
    }
    if ( false !== strpos( $title, 'orange' ) || false !== strpos( $title, 'organge' ) || false !== strpos( $title, 'ora' ) ) {
        return 'claira-tkd-belt-orange';
    }
    if ( false !== strpos( $title, 'jaune' ) || false !== strpos( $title, 'jau' ) ) {
        return 'claira-tkd-belt-yellow';
    }
    if ( false !== strpos( $title, 'blanc' ) || false !== strpos( $title, 'blanche' ) ) {
        return 'claira-tkd-belt-white';
    }

    return 'claira-tkd-belt-default';
}

function claira_tkd_get_bicolor_class( $title ) {
    $title = strtolower( $title );
    $title = str_replace( array( '/', '-', '_', '\u00A0' ), ' ', $title );
    $title = preg_replace( '/\s+/', ' ', $title );
    $title = trim( $title );

    if ( false !== strpos( $title, 'blanche jaune' ) || false !== strpos( $title, 'jaune blanche' ) || false !== strpos( $title, 'blanc jaune' ) ) {
        return 'claira-tkd-bicolor-white-yellow';
    }
    if ( false !== strpos( $title, 'jaune orange' ) || false !== strpos( $title, 'orange jaune' ) || false !== strpos( $title, 'jaune organge' ) || false !== strpos( $title, 'organge jaune' ) || false !== strpos( $title, 'jau ora' ) || false !== strpos( $title, 'ora jau' ) ) {
        return 'claira-tkd-bicolor-yellow-orange';
    }
    if ( false !== strpos( $title, 'orange verte' ) || false !== strpos( $title, 'verte orange' ) || false !== strpos( $title, 'organge verte' ) || false !== strpos( $title, 'verte organge' ) || false !== strpos( $title, 'orange vert' ) || false !== strpos( $title, 'vert orange' ) || false !== strpos( $title, 'ora ver' ) || false !== strpos( $title, 'ver ora' ) ) {
        return 'claira-tkd-bicolor-orange-green';
    }
    if ( false !== strpos( $title, 'rouge noire' ) || false !== strpos( $title, 'noire rouge' ) || false !== strpos( $title, 'rouge noir' ) || false !== strpos( $title, 'noir rouge' ) || false !== strpos( $title, 'rou noi' ) || false !== strpos( $title, 'noi rou' ) ) {
        return 'claira-tkd-bicolor-red-black';
    }
    if ( false !== strpos( $title, 'verte bleue' ) || false !== strpos( $title, 'vert bleu' ) || false !== strpos( $title, 'ver bleu' ) ) {
        return 'claira-tkd-bicolor-green-blue';
    }
    if ( false !== strpos( $title, 'bleue rouge' ) || false !== strpos( $title, 'bleu rouge' ) ) {
        return 'claira-tkd-bicolor-blue-red';
    }

    return '';
}

function claira_tkd_get_grade_display_label( $title ) {
    $clean = preg_replace( '/^ceinture\s+/i', '', trim( $title ) );
    return ucfirst( $clean );
}

function claira_tkd_get_video_embed_html( $video_url ) {
    if ( empty( $video_url ) ) {
        return '';
    }

    $embed_url = '';
    $service   = '';

    // Lecteur chargé au clic seulement (17/11/2026) : aucun cookie YouTube ou Vimeo tant que
    // le visiteur n'a pas lancé la vidéo (recommandation CNIL pour les contenus tiers).
    if ( preg_match( '/youtu\.be\/([a-zA-Z0-9_-]+)/', $video_url, $matches ) ) {
        $embed_url = 'https://www.youtube-nocookie.com/embed/' . $matches[1] . '?autoplay=1&rel=0';
        $service   = 'YouTube';
    } elseif ( preg_match( '/(?:youtube(?:-nocookie)?\.com\/(?:watch\?.*v=|embed\/|shorts\/))([a-zA-Z0-9_-]+)/', $video_url, $matches ) ) {
        $embed_url = 'https://www.youtube-nocookie.com/embed/' . $matches[1] . '?autoplay=1&rel=0';
        $service   = 'YouTube';
    } elseif ( preg_match( '/vimeo\.com\/(\d+)/', $video_url, $matches ) ) {
        $embed_url = 'https://player.vimeo.com/video/' . $matches[1] . '?autoplay=1&dnt=1';
        $service   = 'Vimeo';
    }

    if ( $embed_url ) {
        return '<div class="claira-tkd-video-container claira-tkd-video-facade">'
            . '<button type="button" class="claira-tkd-video-lancer" data-embed="' . esc_url( $embed_url ) . '">'
            . '<span class="claira-tkd-video-lancer-icone" aria-hidden="true">▶</span>'
            . '<span class="claira-tkd-video-lancer-texte">' . esc_html__( 'Lire la vidéo', 'claira-tkd-parcours' ) . '</span>'
            . '<span class="claira-tkd-video-lancer-note">' . esc_html( sprintf( __( 'Hébergée sur %s : le lecteur ne se charge qu\'au clic.', 'claira-tkd-parcours' ), $service ) ) . '</span>'
            . '</button></div>';
    }

    $ext = pathinfo( parse_url( $video_url, PHP_URL_PATH ), PATHINFO_EXTENSION );
    if ( in_array( strtolower( $ext ), array( 'mp4', 'webm', 'ogg', 'mov' ), true ) ) {
        return '<div class="claira-tkd-video-container"><video controls width="100%"><source src="' . esc_url( $video_url ) . '" type="video/' . esc_attr( $ext ) . '"></video></div>';
    }

    return '<div class="claira-tkd-video-container"><iframe src="' . esc_url( $video_url ) . '" frameborder="0" allowfullscreen></iframe></div>';
}

/**
 * Fenêtre (modale) de détail d'un grade : techniques bras / jambes, poomsae,
 * téléchargements et vidéo. Partagée par [claira_tkd_parcours] et
 * [claira_tkd_schema_grades] pour que le contenu affiché à l'adhérent soit
 * le même partout.
 *
 * $args :
 * - 'tags'  : libellés affichés sous le titre (rang keup, tranche d'âge…) ;
 * - 'title' : titre à afficher (par défaut, le titre du grade) ;
 * - 'class' : classe(s) CSS ajoutée(s) à la modale (ex. thème clair) ;
 * - 'edit_link' : true pour afficher, aux seuls comptes autorisés à gérer les
 *   grades, un bouton « Modifier ce grade » vers le formulaire d'administration
 *   (avec un lien de retour vers la page d'où l'on vient).
 */
function claira_tkd_render_grade_modal( $post, $modal_id, $args = array() ) {
    $args = wp_parse_args( $args, array(
        'tags'      => array(),
        'title'     => claira_tkd_get_grade_display_label( get_the_title( $post ) ),
        'class'     => '',
        'edit_link' => false,
    ) );

    $edit_url = '';
    // Même droit que la page d'administration « TKD Parcours » (edit_posts).
    if ( $args['edit_link'] && current_user_can( 'edit_posts' ) ) {
        $back_url = get_permalink( get_queried_object_id() );
        $edit_url = add_query_arg( array(
            'page'       => 'claira-tkd-parcours',
            'edit_grade' => $post->ID,
            'retour'     => $back_url ? rawurlencode( $back_url ) : false,
        ), admin_url( 'admin.php' ) );
    }

    $grade_id      = $post->ID;
    $tech_bras     = get_post_meta( $grade_id, '_claira_tkd_tech_bras', true );
    $tech_jambes   = get_post_meta( $grade_id, '_claira_tkd_tech_jambes', true );
    $poomsae       = get_post_meta( $grade_id, '_claira_tkd_poomsae', true );
    $download_urls = get_post_meta( $grade_id, '_claira_tkd_download_urls', true );
    $video_url     = get_post_meta( $grade_id, '_claira_tkd_video_url', true );
    $video_file_id = get_post_meta( $grade_id, '_claira_tkd_video_file_id', true );
    $keup_rank     = get_post_meta( $grade_id, '_claira_tkd_keup_rank', true );
    $tags          = array_filter( (array) $args['tags'] );
    $download_urls = is_array( $download_urls ) ? array_filter( $download_urls ) : array();

    // Un champ jambes vide alors que bras est rempli = description globale
    // (révision, poom…), comme dans le cahier de révision.
    $bras_title = ( '' === trim( (string) $tech_jambes ) && '' !== trim( (string) $tech_bras ) )
        ? __( 'Programme technique', 'claira-tkd-parcours' )
        : __( 'Techniques Bras (Isolées)', 'claira-tkd-parcours' );

    ob_start();
    ?>
    <div class="claira-tkd-modal <?php echo esc_attr( $args['class'] ); ?>" id="<?php echo esc_attr( $modal_id ); ?>" aria-hidden="true">
        <div class="claira-tkd-modal-panel" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $modal_id ); ?>-title">
            <button class="claira-tkd-modal-close" type="button" aria-label="<?php esc_attr_e( 'Fermer', 'claira-tkd-parcours' ); ?>">×</button>
            <header class="claira-tkd-modal-header">
                <h2 id="<?php echo esc_attr( $modal_id ); ?>-title"><?php echo esc_html( $args['title'] ); ?></h2>
                <?php if ( $tags ) : ?>
                    <p class="claira-tkd-modal-tags"><?php echo esc_html( implode( ' · ', $tags ) ); ?></p>
                <?php endif; ?>
                <?php if ( $edit_url ) : ?>
                    <button type="button" class="claira-tkd-modal-edit" data-edit-toggle><?php esc_html_e( 'Modifier ce grade', 'claira-tkd-parcours' ); ?></button>
                <?php endif; ?>
            </header>
            <div class="claira-tkd-modal-details">
                <p><strong><?php esc_html_e( 'Couleur de la ceinture', 'claira-tkd-parcours' ); ?> :</strong> <?php echo esc_html( claira_tkd_get_grade_display_label( get_the_title( $post ) ) ); ?></p>
                <p><strong><?php esc_html_e( 'Rang keup', 'claira-tkd-parcours' ); ?> :</strong> <?php echo esc_html( $keup_rank ? $keup_rank : __( 'Non défini', 'claira-tkd-parcours' ) ); ?></p>
            </div>
            <div class="claira-tkd-modal-body">
                <?php if ( $tech_bras ) : ?>
                    <div class="claira-tkd-section">
                        <h3><?php echo esc_html( $bras_title ); ?></h3>
                        <div class="claira-tkd-section-text"><?php echo wp_kses_post( claira_tkd_render_technique_lines( $tech_bras ) ); ?></div>
                    </div>
                <?php endif; ?>
                <?php if ( $tech_jambes ) : ?>
                    <div class="claira-tkd-section">
                        <h3><?php esc_html_e( 'Techniques Jambes (Isolées)', 'claira-tkd-parcours' ); ?></h3>
                        <div class="claira-tkd-section-text"><?php echo wp_kses_post( claira_tkd_render_technique_lines( $tech_jambes ) ); ?></div>
                    </div>
                <?php endif; ?>
                <?php if ( $poomsae ) : ?>
                    <div class="claira-tkd-section">
                        <h3><?php esc_html_e( 'Poomsae', 'claira-tkd-parcours' ); ?></h3>
                        <p><?php echo wp_kses_post( nl2br( esc_html( $poomsae ) ) ); ?></p>
                    </div>
                <?php endif; ?>
                <?php if ( ! $tech_bras && ! $tech_jambes && ! $poomsae ) : ?>
                    <p class="claira-tkd-modal-empty"><?php esc_html_e( 'Le programme technique de ce grade sera bientôt disponible. Renseignez-vous auprès de vos entraîneurs.', 'claira-tkd-parcours' ); ?></p>
                <?php endif; ?>

                <?php if ( $download_urls ) : ?>
                    <div class="claira-tkd-resources">
                        <h3><?php esc_html_e( 'Téléchargements', 'claira-tkd-parcours' ); ?></h3>
                        <ul>
                            <?php foreach ( $download_urls as $download_url ) :
                                $url = $download_url;
                                if ( is_numeric( $download_url ) ) {
                                    $attachment_url = wp_get_attachment_url( absint( $download_url ) );
                                    if ( $attachment_url ) {
                                        $url = $attachment_url;
                                    }
                                }
                                ?>
                                <li><a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Télécharger la ressource', 'claira-tkd-parcours' ); ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ( $video_url || $video_file_id ) : ?>
                    <div class="claira-tkd-video">
                        <h3><?php esc_html_e( 'Vidéo de démonstration', 'claira-tkd-parcours' ); ?></h3>
                        <?php if ( $video_url ) : ?>
                            <?php echo claira_tkd_get_video_embed_html( $video_url ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction. ?>
                        <?php endif; ?>
                        <?php if ( $video_file_id && wp_get_attachment_url( $video_file_id ) ) : ?>
                            <div class="claira-tkd-video-container" style="margin-top: 10px;">
                                <video controls width="100%">
                                    <source src="<?php echo esc_url( wp_get_attachment_url( $video_file_id ) ); ?>">
                                </video>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ( $edit_url ) :
                // Modification sur place des champs texte (includes/front-edit.php).
                $form_id = $modal_id . '-form';
                ?>
                <form class="claira-tkd-modal-form" hidden
                      data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>">
                    <input type="hidden" name="action" value="claira_tkd_front_save_grade" />
                    <input type="hidden" name="grade_id" value="<?php echo esc_attr( $grade_id ); ?>" />
                    <input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'claira_tkd_front_edit' ) ); ?>" />

                    <p class="claira-tkd-form-help"><?php esc_html_e( 'Une technique par ligne, sous la forme « nom coréen - traduction française ».', 'claira-tkd-parcours' ); ?></p>

                    <label for="<?php echo esc_attr( $form_id ); ?>-bras"><?php esc_html_e( 'Techniques bras', 'claira-tkd-parcours' ); ?></label>
                    <textarea id="<?php echo esc_attr( $form_id ); ?>-bras" name="tech_bras" rows="4"><?php echo esc_textarea( $tech_bras ); ?></textarea>

                    <label for="<?php echo esc_attr( $form_id ); ?>-jambes"><?php esc_html_e( 'Techniques jambes', 'claira-tkd-parcours' ); ?></label>
                    <textarea id="<?php echo esc_attr( $form_id ); ?>-jambes" name="tech_jambes" rows="4"><?php echo esc_textarea( $tech_jambes ); ?></textarea>

                    <label for="<?php echo esc_attr( $form_id ); ?>-poomsae"><?php esc_html_e( 'Poomsae', 'claira-tkd-parcours' ); ?></label>
                    <textarea id="<?php echo esc_attr( $form_id ); ?>-poomsae" name="poomsae" rows="2"><?php echo esc_textarea( $poomsae ); ?></textarea>

                    <div class="claira-tkd-form-row">
                        <div>
                            <label for="<?php echo esc_attr( $form_id ); ?>-age"><?php esc_html_e( 'Âge minimum conseillé', 'claira-tkd-parcours' ); ?></label>
                            <input type="text" id="<?php echo esc_attr( $form_id ); ?>-age" name="min_age" value="<?php echo esc_attr( get_post_meta( $grade_id, '_claira_tkd_min_age', true ) ); ?>" placeholder="7" class="claira-tkd-form-age" /> <?php esc_html_e( 'ans', 'claira-tkd-parcours' ); ?>
                        </div>
                        <div class="claira-tkd-form-grow">
                            <label for="<?php echo esc_attr( $form_id ); ?>-video"><?php esc_html_e( 'Lien vidéo (YouTube, Vimeo)', 'claira-tkd-parcours' ); ?></label>
                            <input type="url" id="<?php echo esc_attr( $form_id ); ?>-video" name="video_url" value="<?php echo esc_attr( $video_url ); ?>" placeholder="https://youtu.be/..." />
                        </div>
                    </div>

                    <div class="claira-tkd-form-actions">
                        <button type="submit" class="claira-tkd-form-save"><?php esc_html_e( 'Enregistrer', 'claira-tkd-parcours' ); ?></button>
                        <button type="button" class="claira-tkd-form-cancel" data-edit-cancel><?php esc_html_e( 'Annuler', 'claira-tkd-parcours' ); ?></button>
                        <span class="claira-tkd-form-msg" role="status" aria-live="polite"></span>
                    </div>
                    <p class="claira-tkd-form-more">
                        <a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( "Titre, rang, fichier vidéo, téléchargements : dans l'administration", 'claira-tkd-parcours' ); ?></a>
                    </p>
                </form>
            <?php endif; ?>
        </div>
        <div class="claira-tkd-modal-backdrop"></div>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Grade Baby (3 à 6 ans) ? Leur cahier technique n'est plus publié (02/12/2026) : ils ne passent
 * que zemita, réactivité et combat assaut. Les grades restent enregistrés (schéma, sp_build).
 */
function claira_tkd_grade_est_baby( $grade_id ) {
    return has_term( 'Baby', 'tkd_age_group', $grade_id );
}

function claira_tkd_parcours_shortcode( $atts ) {
    $atts = shortcode_atts( array(
        'order' => 'ASC',
        'age'   => '',
    ), $atts, 'claira_tkd_parcours' );

    $query_args = array(
        'post_type'      => 'tkd_grade',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'order'          => strtoupper( $atts['order'] ),
        'orderby'        => 'title',
    );

    if ( ! empty( $atts['age'] ) ) {
        $age_input = trim( $atts['age'] );
        $term = get_term_by( 'name', $age_input, 'tkd_age_group' );
        if ( ! $term ) {
            $term = get_term_by( 'slug', sanitize_title( $age_input ), 'tkd_age_group' );
        }

        if ( $term && ! is_wp_error( $term ) ) {
            $query_args['tax_query'] = array(
                array(
                    'taxonomy' => 'tkd_age_group',
                    'field'    => 'term_id',
                    'terms'    => $term->term_id,
                ),
            );
        } else {
            $query_args['tax_query'] = array(
                array(
                    'taxonomy' => 'tkd_age_group',
                    'field'    => 'slug',
                    'terms'    => sanitize_title( $age_input ),
                ),
            );
        }
    }

    $query = new WP_Query( $query_args );

    if ( ! $query->have_posts() ) {
        return '<p>' . esc_html__( 'Aucun grade disponible pour ce parcours.', 'claira-tkd-parcours' ) . '</p>';
    }

    // Sans les grades Baby (claira_tkd_grade_est_baby()).
    $posts = array_values( array_filter( $query->posts, function ( $p ) {
        return ! claira_tkd_grade_est_baby( $p->ID );
    } ) );
    if ( ! $posts ) {
        return '<p>' . esc_html__( 'Aucun grade disponible pour ce parcours.', 'claira-tkd-parcours' ) . '</p>';
    }

    // Tri personnalisé par rang keup
    usort( $posts, function($a, $b) {
        $a_keup = get_post_meta( $a->ID, '_claira_tkd_keup_rank', true );
        $b_keup = get_post_meta( $b->ID, '_claira_tkd_keup_rank', true );
        
        preg_match( '/\d+/', $a_keup, $a_match );
        preg_match( '/\d+/', $b_keup, $b_match );
        $a_num = isset( $a_match[0] ) ? intval( $a_match[0] ) : 0;
        $b_num = isset( $b_match[0] ) ? intval( $b_match[0] ) : 0;

        if ( $a_num === $b_num ) {
            return strcmp( $a->post_title, $b->post_title );
        }
        return $a_num > $b_num ? -1 : 1;
    });

    ob_start();
    ?>
    <div class="claira-tkd-parcours">
        <div class="claira-tkd-parcours-wrapper">
            <div class="claira-tkd-parcours-hero">
                <div class="claira-tkd-list" role="list">
                    <?php foreach ( $posts as $post ) : setup_postdata( $post );
                                    $grade_id = $post->ID;
                                    $age_terms = get_the_terms( $grade_id, 'tkd_age_group' );
                                    $age_label = $age_terms ? $age_terms[0]->name : '';
                                    $keup_rank = get_post_meta( $grade_id, '_claira_tkd_keup_rank', true );
                                    $belt_class = claira_tkd_get_belt_color_class( get_the_title( $post ) );
                                    $bicolor_class = claira_tkd_get_bicolor_class( get_the_title( $post ) );
                                    list( $belt_name, $stars ) = claira_tkd_split_grade_stars( get_the_title( $post ) );
                                    $display_title = trim( $belt_name . ' ' . $stars );
                                    $modal_id = 'claira-tkd-grade-' . $grade_id;
                                ?>
                                <?php $pill_meta = array_filter( array( $keup_rank, $age_label ) ); ?>
                                <button class="claira-tkd-card claira-tkd-grade-pill <?php echo esc_attr( trim( $belt_class . ' ' . $bicolor_class ) ); ?>" type="button" role="listitem" data-modal="<?php echo esc_attr( $modal_id ); ?>">
                                    <span class="claira-tkd-card-title"><?php echo esc_html( $display_title ); ?></span>
                                    <?php if ( ! empty( $pill_meta ) ) : ?>
                                        <span class="claira-tkd-card-meta"><?php echo esc_html( implode( ' · ', $pill_meta ) ); ?></span>
                                    <?php endif; ?>
                                    <span class="claira-tkd-card-chevron" aria-hidden="true"></span>
                                </button>

                                <?php echo claira_tkd_render_grade_modal( $post, $modal_id, array(
                                    'title' => $display_title,
                                    'tags'  => $pill_meta,
                                    'class' => 'claira-tkd-modal--light',
                                    'edit_link' => true,
                                ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- échappé dans la fonction. ?>
                                <?php endforeach; wp_reset_postdata(); ?>
                </div>
            </div>
        </div>
    </div>

    <?php
    return ob_get_clean();
}
