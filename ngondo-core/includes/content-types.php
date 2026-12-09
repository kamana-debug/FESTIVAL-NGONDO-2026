<?php
/**
 * Types de contenu : Cantons, Événements (programme), Candidates Miss Ngondo, Abonnés newsletter.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'ngondo_register_content_types' );

function ngondo_register_content_types() {
	register_post_type(
		'ngondo_canton',
		array(
			'labels'       => array(
				'name'          => 'Cantons',
				'singular_name' => 'Canton',
				'add_new_item'  => 'Ajouter un canton',
				'edit_item'     => 'Modifier le canton',
			),
			'public'       => true,
			'has_archive'  => 'cantons',
			'rewrite'      => array( 'slug' => 'canton', 'with_front' => false ),
			'menu_icon'    => 'dashicons-groups',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'revisions' ),
			'show_in_rest' => true,
			'menu_position' => 21,
		)
	);

	register_post_type(
		'ngondo_event',
		array(
			'labels'       => array(
				'name'          => 'Programme',
				'singular_name' => 'Événement',
				'add_new_item'  => 'Ajouter un événement',
				'edit_item'     => "Modifier l'événement",
				'all_items'     => 'Tous les événements',
			),
			'public'       => true,
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'evenement', 'with_front' => false ),
			'menu_icon'    => 'dashicons-calendar-alt',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'show_in_rest' => true,
			'menu_position' => 22,
		)
	);

	register_taxonomy(
		'ngondo_activity',
		'ngondo_event',
		array(
			'labels'            => array(
				'name'          => "Types d'activité",
				'singular_name' => "Type d'activité",
			),
			'public'            => true,
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'activite' ),
		)
	);

	register_post_type(
		'ngondo_candidate',
		array(
			'labels'       => array(
				'name'          => 'Miss Ngondo',
				'singular_name' => 'Candidate',
				'add_new_item'  => 'Ajouter une candidate',
				'edit_item'     => 'Modifier la candidate',
				'all_items'     => 'Toutes les candidates',
			),
			'public'       => true,
			'has_archive'  => false,
			'rewrite'      => array( 'slug' => 'candidate', 'with_front' => false ),
			'menu_icon'    => 'dashicons-star-filled',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
			'show_in_rest' => true,
			'menu_position' => 23,
		)
	);

	register_post_type(
		'ngondo_subscriber',
		array(
			'labels'          => array(
				'name'          => 'Abonnés newsletter',
				'singular_name' => 'Abonné',
			),
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'ngondo-settings',
			'supports'        => array( 'title' ),
			'capability_type' => 'post',
			'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'    => true,
		)
	);
}

/* ---------- Champs personnalisés (métadonnées) ---------- */

function ngondo_meta_fields() {
	return array(
		'ngondo_canton'    => array(
			'ngd_chief'       => array( 'Chef supérieur (nom complet)', 'text' ),
			'ngd_chief_title' => array( 'Titre du chef', 'text' ),
			'ngd_badge'       => array( 'Mention courte (ex. Présidence 2026)', 'text' ),
			'ngd_stats'       => array( 'Chiffres clés (une ligne par chiffre : valeur | libellé)', 'textarea' ),
			'ngd_order'       => array( "Numéro d'ordre (1 à 13)", 'number' ),
		),
		'ngondo_event'     => array(
			'ngd_start'  => array( 'Début (AAAA-MM-JJ HH:MM)', 'datetime' ),
			'ngd_end'    => array( 'Fin (AAAA-MM-JJ HH:MM, facultatif)', 'datetime' ),
			'ngd_time'   => array( 'Horaire affiché (ex. 19h00, Matin, Journée)', 'text' ),
			'ngd_place'  => array( 'Lieu', 'text' ),
			'ngd_access' => array( 'Accès (ex. Accès libre, Sur invitation)', 'text' ),
		),
		'ngondo_candidate' => array(
			'ngd_canton' => array( 'Canton représenté', 'text' ),
			'ngd_number' => array( 'Numéro de la candidate', 'number' ),
		),
	);
}

add_action( 'add_meta_boxes', function () {
	foreach ( ngondo_meta_fields() as $type => $fields ) {
		add_meta_box( 'ngondo_meta', 'Informations NGONDO', 'ngondo_render_meta_box', $type, 'normal', 'high' );
	}
} );

function ngondo_render_meta_box( $post ) {
	$fields = ngondo_meta_fields();
	if ( empty( $fields[ $post->post_type ] ) ) {
		return;
	}
	wp_nonce_field( 'ngondo_meta_save', 'ngondo_meta_nonce' );
	echo '<table class="form-table">';
	foreach ( $fields[ $post->post_type ] as $key => $def ) {
		$val = get_post_meta( $post->ID, $key, true );
		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $def[0] ) . '</label></th><td>';
		if ( 'textarea' === $def[1] ) {
			echo '<textarea class="large-text" rows="4" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">' . esc_textarea( $val ) . '</textarea>';
		} elseif ( 'datetime' === $def[1] ) {
			$v = $val ? wp_date( 'Y-m-d\TH:i', (int) $val ) : '';
			echo '<input type="datetime-local" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $v ) . '">';
		} else {
			$type = 'number' === $def[1] ? 'number' : 'text';
			echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '">';
		}
		echo '</td></tr>';
	}
	if ( 'ngondo_candidate' === $post->post_type ) {
		$votes = (int) get_post_meta( $post->ID, 'ngd_votes', true );
		echo '<tr><th>Votes reçus</th><td><strong>' . esc_html( number_format_i18n( $votes ) ) . '</strong></td></tr>';
	}
	echo '</table>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! isset( $_POST['ngondo_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ngondo_meta_nonce'] ) ), 'ngondo_meta_save' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$fields = ngondo_meta_fields();
	if ( empty( $fields[ $post->post_type ] ) ) {
		return;
	}
	foreach ( $fields[ $post->post_type ] as $key => $def ) {
		if ( ! isset( $_POST[ $key ] ) ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( 'datetime' === $def[1] ) {
			$raw = sanitize_text_field( $raw );
			if ( '' === $raw ) {
				delete_post_meta( $post_id, $key );
				continue;
			}
			$dt = date_create_immutable( str_replace( 'T', ' ', $raw ), wp_timezone() );
			if ( $dt ) {
				update_post_meta( $post_id, $key, $dt->getTimestamp() );
			}
		} elseif ( 'textarea' === $def[1] ) {
			update_post_meta( $post_id, $key, sanitize_textarea_field( $raw ) );
		} elseif ( 'number' === $def[1] ) {
			update_post_meta( $post_id, $key, (int) $raw );
		} else {
			update_post_meta( $post_id, $key, sanitize_text_field( $raw ) );
		}
	}
}, 10, 2 );

/* Couleur par type d'activité (pastilles du programme). */
add_action( 'ngondo_activity_edit_form_fields', function ( $term ) {
	$c = get_term_meta( $term->term_id, 'ngd_color', true );
	echo '<tr class="form-field"><th><label for="ngd_color">Couleur</label></th><td><input type="color" name="ngd_color" id="ngd_color" value="' . esc_attr( $c ? $c : '#1a4a8c' ) . '">';
	wp_nonce_field( 'ngondo_term_color', 'ngondo_term_nonce' );
	echo '</td></tr>';
} );
add_action( 'edited_ngondo_activity', function ( $term_id ) {
	if ( isset( $_POST['ngondo_term_nonce'], $_POST['ngd_color'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ngondo_term_nonce'] ) ), 'ngondo_term_color' ) && current_user_can( 'manage_categories' ) ) {
		update_term_meta( $term_id, 'ngd_color', sanitize_hex_color( wp_unslash( $_POST['ngd_color'] ) ) );
	}
} );

/* Colonnes d'administration utiles. */
add_filter( 'manage_ngondo_event_posts_columns', function ( $cols ) {
	$cols['ngd_start'] = 'Date';
	$cols['ngd_place'] = 'Lieu';
	return $cols;
} );
add_action( 'manage_ngondo_event_posts_custom_column', function ( $col, $id ) {
	if ( 'ngd_start' === $col ) {
		$s = (int) get_post_meta( $id, 'ngd_start', true );
		echo $s ? esc_html( wp_date( 'd/m/Y H:i', $s ) ) : '—';
	}
	if ( 'ngd_place' === $col ) {
		echo esc_html( get_post_meta( $id, 'ngd_place', true ) );
	}
}, 10, 2 );
add_filter( 'manage_ngondo_candidate_posts_columns', function ( $cols ) {
	$cols['ngd_canton'] = 'Canton';
	$cols['ngd_votes']  = 'Votes';
	return $cols;
} );
add_action( 'manage_ngondo_candidate_posts_custom_column', function ( $col, $id ) {
	if ( 'ngd_canton' === $col ) {
		echo esc_html( get_post_meta( $id, 'ngd_canton', true ) );
	}
	if ( 'ngd_votes' === $col ) {
		echo esc_html( number_format_i18n( (int) get_post_meta( $id, 'ngd_votes', true ) ) );
	}
}, 10, 2 );
add_filter( 'manage_ngondo_subscriber_posts_columns', function ( $cols ) {
	$cols['ngd_status'] = 'Statut';
	$cols['ngd_lang']   = 'Langue';
	return $cols;
} );
add_action( 'manage_ngondo_subscriber_posts_custom_column', function ( $col, $id ) {
	if ( 'ngd_status' === $col ) {
		echo get_post_meta( $id, 'ngd_confirmed', true ) ? 'Confirmé' : 'En attente de confirmation';
	}
	if ( 'ngd_lang' === $col ) {
		echo esc_html( strtoupper( (string) get_post_meta( $id, 'ngd_lang', true ) ) );
	}
}, 10, 2 );

/* Polylang : rendre les contenus NGONDO traduisibles. */
add_filter( 'pll_get_post_types', function ( $types, $is_settings ) {
	$types['ngondo_canton']    = 'ngondo_canton';
	$types['ngondo_event']     = 'ngondo_event';
	$types['ngondo_candidate'] = 'ngondo_candidate';
	return $types;
}, 10, 2 );
add_filter( 'pll_get_taxonomies', function ( $tax, $is_settings ) {
	$tax['ngondo_activity'] = 'ngondo_activity';
	return $tax;
}, 10, 2 );
