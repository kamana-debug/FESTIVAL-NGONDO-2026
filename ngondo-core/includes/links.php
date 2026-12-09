<?php
/**
 * Liens entre cantons, articles, événements et photos.
 *
 * - Articles et événements : case « Cantons concernés » (méta ngd_canton_link, une ligne par canton).
 * - Photos de la médiathèque : champs « Canton » et « Scène » dans la fenêtre du média.
 * Les cantons sont toujours enregistrés par leur identifiant de la version française.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Scènes possibles pour classer les photos. */
function ngondo_scenes() {
	return array(
		'chefs'    => array( 'Chefs et dignitaires', 'Chiefs and dignitaries' ),
		'rituels'  => array( 'Rituels et initiés', 'Rituals and initiates' ),
		'pirogues' => array( 'Pirogues et fleuve', 'Canoes and river' ),
		'carnaval' => array( 'Carnaval et défilés', 'Carnival and parades' ),
		'miss'     => array( 'Miss Ngondo', 'Miss Ngondo' ),
		'musique'  => array( 'Musique et danses', 'Music and dance' ),
		'sites'    => array( 'Sites sacrés', 'Sacred sites' ),
	);
}

function ngondo_scene_label( $key ) {
	$s = ngondo_scenes();
	return isset( $s[ $key ] ) ? ngondo_t( $s[ $key ][0], $s[ $key ][1] ) : '';
}

/** Identifiant français d'un canton (ou d'un contenu). */
function ngondo_master_id( $id ) {
	$id = (int) $id;
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$fr = pll_get_post( $id, 'fr' );
		if ( $fr ) {
			return (int) $fr;
		}
	}
	return $id;
}

/** Identifiant du canton dans la langue affichée. */
function ngondo_local_id( $id ) {
	$id = (int) $id;
	if ( $id && function_exists( 'pll_get_post' ) ) {
		$l = pll_get_post( $id, ngondo_lang() );
		if ( $l ) {
			return (int) $l;
		}
	}
	return $id;
}

/** Liste des cantons (versions françaises) : id => titre. */
function ngondo_canton_choices() {
	$args = array(
		'post_type'   => 'ngondo_canton',
		'numberposts' => 50,
		'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'post_status' => 'publish',
	);
	if ( function_exists( 'pll_get_post' ) ) {
		$args['lang'] = 'fr';
	}
	$out = array();
	foreach ( get_posts( $args ) as $p ) {
		$out[ $p->ID ] = $p->post_title;
	}
	return $out;
}

/** Cantons liés à un contenu (identifiants dans la langue affichée). */
function ngondo_linked_cantons( $post_id ) {
	$ids = array_unique( array_map( 'intval', (array) get_post_meta( $post_id, 'ngd_canton_link', false ) ) );
	return array_values( array_filter( array_map( 'ngondo_local_id', $ids ) ) );
}

/** Contenus liés à un canton. */
function ngondo_canton_content( $canton_id, $type, $limit = 6 ) {
	$master = ngondo_master_id( $canton_id );
	$args   = array(
		'post_type'      => $type,
		'posts_per_page' => $limit,
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => 'ngd_canton_link', 'value' => $master ) ), // phpcs:ignore
	);
	if ( 'ngondo_event' === $type ) {
		$args['meta_key'] = 'ngd_start'; // phpcs:ignore
		$args['orderby']  = 'meta_value_num';
		$args['order']    = 'ASC';
	}
	if ( 'attachment' === $type ) {
		$args['post_status'] = 'inherit';
		$args['lang']        = '';
	}
	return get_posts( $args );
}

/** Petites étiquettes cliquables vers les cantons. */
function ngondo_canton_chips( $post_id ) {
	$ids = ngondo_linked_cantons( $post_id );
	if ( ! $ids ) {
		return '';
	}
	$html = '<div class="ngd-chips"><span>' . esc_html( ngondo_t( 'Cantons :', 'Cantons:' ) ) . '</span>';
	foreach ( $ids as $id ) {
		$html .= '<a class="ngd-chip" href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a>';
	}
	return $html . '</div>';
}

/* ---------- Case « Cantons concernés » sur les articles et événements ---------- */

add_action( 'add_meta_boxes', function () {
	foreach ( array( 'post', 'ngondo_event' ) as $type ) {
		add_meta_box( 'ngondo_cantons', 'Cantons concernés', 'ngondo_render_canton_box', $type, 'side', 'default' );
	}
} );

function ngondo_render_canton_box( $post ) {
	wp_nonce_field( 'ngondo_canton_link', 'ngondo_canton_link_nonce' );
	$current = array_map( 'intval', (array) get_post_meta( $post->ID, 'ngd_canton_link', false ) );
	echo '<p style="margin-top:0">Le contenu apparaîtra sur la page de chaque canton coché.</p><div style="max-height:260px;overflow:auto">';
	foreach ( ngondo_canton_choices() as $id => $title ) {
		printf(
			'<label style="display:block;margin:3px 0"><input type="checkbox" name="ngd_canton_link[]" value="%d" %s> %s</label>',
			(int) $id,
			checked( in_array( (int) $id, $current, true ), true, false ),
			esc_html( $title )
		);
	}
	echo '</div>';
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! in_array( $post->post_type, array( 'post', 'ngondo_event' ), true ) ) {
		return;
	}
	if ( ! isset( $_POST['ngondo_canton_link_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ngondo_canton_link_nonce'] ) ), 'ngondo_canton_link' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$valid = array_keys( ngondo_canton_choices() );
	$new   = isset( $_POST['ngd_canton_link'] ) ? array_map( 'intval', (array) wp_unslash( $_POST['ngd_canton_link'] ) ) : array();
	$new   = array_values( array_intersect( array_unique( $new ), $valid ) );
	ngondo_set_canton_links( $post_id, $new );
	/* La traduction reçoit les mêmes cantons. */
	if ( function_exists( 'pll_get_post_translations' ) ) {
		foreach ( pll_get_post_translations( $post_id ) as $tid ) {
			if ( (int) $tid !== (int) $post_id ) {
				ngondo_set_canton_links( $tid, $new );
			}
		}
	}
}, 10, 2 );

function ngondo_set_canton_links( $post_id, $ids ) {
	delete_post_meta( $post_id, 'ngd_canton_link' );
	foreach ( $ids as $id ) {
		add_post_meta( $post_id, 'ngd_canton_link', (int) $id );
	}
}

/* ---------- Champs « Canton » et « Scène » sur les photos ---------- */

add_filter( 'attachment_fields_to_edit', function ( $fields, $post ) {
	if ( 0 !== strpos( (string) $post->post_mime_type, 'image/' ) ) {
		return $fields;
	}
	$cur  = (int) get_post_meta( $post->ID, 'ngd_canton_link', true );
	$opts = '<option value="">—</option>';
	foreach ( ngondo_canton_choices() as $id => $title ) {
		$opts .= '<option value="' . (int) $id . '"' . selected( $cur, $id, false ) . '>' . esc_html( $title ) . '</option>';
	}
	$fields['ngd_canton_link'] = array(
		'label' => 'Canton',
		'input' => 'html',
		'html'  => '<select name="attachments[' . (int) $post->ID . '][ngd_canton_link]">' . $opts . '</select>',
		'helps' => 'La photo apparaîtra sur la page de ce canton.',
	);
	$sc   = (string) get_post_meta( $post->ID, 'ngd_scene', true );
	$opts = '<option value="">—</option>';
	foreach ( ngondo_scenes() as $k => $l ) {
		$opts .= '<option value="' . esc_attr( $k ) . '"' . selected( $sc, $k, false ) . '>' . esc_html( $l[0] ) . '</option>';
	}
	$fields['ngd_scene'] = array(
		'label' => 'Scène',
		'input' => 'html',
		'html'  => '<select name="attachments[' . (int) $post->ID . '][ngd_scene]">' . $opts . '</select>',
	);
	$fields['ngd_gallery'] = array(
		'label' => 'Galerie officielle',
		'input' => 'html',
		'html'  => '<label><input type="checkbox" name="attachments[' . (int) $post->ID . '][ngd_gallery]" value="1"' . checked( get_post_meta( $post->ID, 'ngd_gallery', true ), '1', false ) . '> Afficher dans la médiathèque et l\'accueil</label>',
	);
	return $fields;
}, 10, 2 );

add_filter( 'attachment_fields_to_save', function ( $post, $att ) {
	$id = (int) $post['ID'];
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return $post;
	}
	if ( isset( $att['ngd_canton_link'] ) ) {
		$c = (int) $att['ngd_canton_link'];
		if ( $c && isset( ngondo_canton_choices()[ $c ] ) ) {
			update_post_meta( $id, 'ngd_canton_link', $c );
		} else {
			delete_post_meta( $id, 'ngd_canton_link' );
		}
	}
	if ( isset( $att['ngd_scene'] ) ) {
		$s = sanitize_key( $att['ngd_scene'] );
		if ( $s && isset( ngondo_scenes()[ $s ] ) ) {
			update_post_meta( $id, 'ngd_scene', $s );
		} else {
			delete_post_meta( $id, 'ngd_scene' );
		}
	}
	if ( isset( $att['ngd_scene'] ) || isset( $att['ngd_canton_link'] ) ) {
		if ( ! empty( $att['ngd_gallery'] ) ) {
			update_post_meta( $id, 'ngd_gallery', '1' );
		} else {
			delete_post_meta( $id, 'ngd_gallery' );
		}
	}
	return $post;
}, 10, 2 );

/* ---------- Galerie filtrable : [ngondo_galerie] ---------- */

add_shortcode( 'ngondo_galerie', function ( $atts ) {
	$a    = shortcode_atts( array( 'limit' => 200, 'canton' => 0 ), $atts );
	$args = array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => (int) $a['limit'],
		'no_found_rows'  => true,
		'lang'           => '',
		'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
		'meta_query'     => array( array( 'key' => 'ngd_gallery', 'value' => '1' ) ), // phpcs:ignore
	);
	if ( (int) $a['canton'] ) {
		$args['meta_query'][] = array( 'key' => 'ngd_canton_link', 'value' => ngondo_master_id( $a['canton'] ) );
	}
	$imgs = get_posts( $args );
	if ( ! $imgs ) {
		return '';
	}
	$count = array();
	foreach ( $imgs as $im ) {
		$s = (string) get_post_meta( $im->ID, 'ngd_scene', true );
		if ( $s ) {
			$count[ $s ] = isset( $count[ $s ] ) ? $count[ $s ] + 1 : 1;
		}
	}
	ob_start();
	?>
	<div class="ngd-galerie" data-ngd-galerie>
		<?php if ( count( $count ) > 1 ) : ?>
			<div class="ngd-filters" role="toolbar" aria-label="<?php echo esc_attr( ngondo_t( 'Filtrer les photos', 'Filter photos' ) ); ?>">
				<button type="button" class="ngd-filter is-active" data-scene="*"><?php echo esc_html( ngondo_t( 'Toutes', 'All' ) ); ?> <small><?php echo count( $imgs ); ?></small></button>
				<?php foreach ( ngondo_scenes() as $k => $l ) : ?>
					<?php if ( ! empty( $count[ $k ] ) ) : ?>
						<button type="button" class="ngd-filter" data-scene="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( ngondo_scene_label( $k ) ); ?> <small><?php echo (int) $count[ $k ]; ?></small></button>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<div class="ngd-galerie__grid">
			<?php
			foreach ( $imgs as $im ) :
				$full  = wp_get_attachment_image_url( $im->ID, 'large' );
				$scene = (string) get_post_meta( $im->ID, 'ngd_scene', true );
				$cid   = (int) get_post_meta( $im->ID, 'ngd_canton_link', true );
				$cap   = trim( wp_get_attachment_caption( $im->ID ) );
				$label = $cap ? $cap : ngondo_scene_label( $scene );
				if ( $cid ) {
					$label .= ( $label ? ' · ' : '' ) . get_the_title( ngondo_local_id( $cid ) );
				}
				?>
				<a class="ngd-galerie__item ngd-lightbox" href="<?php echo esc_url( $full ); ?>" data-scene="<?php echo esc_attr( $scene ); ?>" data-caption="<?php echo esc_attr( $label ); ?>">
					<?php echo wp_get_attachment_image( $im->ID, 'ngd-square', false, array( 'loading' => 'lazy', 'alt' => esc_attr( $label ? $label : 'NGONDO 2026' ) ) ); ?>
					<?php if ( $label ) : ?><span class="ngd-galerie__cap"><?php echo esc_html( $label ); ?></span><?php endif; ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

/* ---------- Parcours de la caravane : [ngondo_parcours] ---------- */

function ngondo_parcours_html( $year = 0 ) {
	$year = $year ? (int) $year : ngondo_programme_year();
	$evs  = array();
	foreach ( ngondo_get_events() as $e ) {
		$s = (int) get_post_meta( $e->ID, 'ngd_start', true );
		if ( (int) wp_date( 'Y', $s ) !== $year ) {
			continue;
		}
		$terms = wp_get_post_terms( $e->ID, 'ngondo_activity', array( 'fields' => 'slugs' ) );
		if ( array_intersect( (array) $terms, array( 'caravanes', 'caravans' ) ) || ngondo_linked_cantons( $e->ID ) ) {
			$evs[] = $e;
		}
	}
	if ( ! $evs ) {
		return '';
	}
	$now = time();
	ob_start();
	?>
	<ol class="ngd-parcours">
		<?php
		foreach ( $evs as $e ) :
			$s       = (int) get_post_meta( $e->ID, 'ngd_start', true );
			$cantons = ngondo_linked_cantons( $e->ID );
			$done    = $s < $now;
			$thumb   = get_the_post_thumbnail_url( $e->ID, 'ngd-card' );
			if ( ! $thumb && $cantons ) {
				$thumb = get_the_post_thumbnail_url( $cantons[0], 'ngd-card' );
			}
			$news = get_posts( array( 'post_type' => 'post', 'numberposts' => 1, 'meta_query' => array( array( 'key' => 'ngd_event_link', 'value' => ngondo_master_id( $e->ID ) ) ) ) ); // phpcs:ignore
			?>
			<li class="ngd-parcours__step<?php echo $done ? ' is-done' : ''; ?>">
				<div class="ngd-parcours__date">
					<strong><?php echo esc_html( wp_date( 'j', $s ) ); ?></strong>
					<span><?php echo esc_html( wp_date( 'M', $s ) ); ?></span>
				</div>
				<div class="ngd-parcours__card">
					<?php if ( $thumb ) : ?><span class="ngd-parcours__img"><img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy"></span><?php endif; ?>
					<div>
						<span class="ngd-kicker"><?php echo esc_html( $done ? ngondo_t( 'Étape réalisée', 'Completed stop' ) : ngondo_t( 'À venir', 'Upcoming' ) ); ?></span>
						<h3><a href="<?php echo esc_url( get_permalink( $e ) ); ?>"><?php echo esc_html( get_the_title( $e ) ); ?></a></h3>
						<p><?php echo esc_html( wp_trim_words( get_the_excerpt( $e ), 22 ) ); ?></p>
						<div class="ngd-parcours__links">
							<?php foreach ( $cantons as $cid ) : ?>
								<a class="ngd-chip" href="<?php echo esc_url( get_permalink( $cid ) ); ?>"><?php echo esc_html( get_the_title( $cid ) ); ?></a>
							<?php endforeach; ?>
							<?php if ( $news ) : ?>
								<a class="ngd-chip ngd-chip--red" href="<?php echo esc_url( get_permalink( $news[0] ) ); ?>"><?php echo esc_html( ngondo_t( 'Lire le compte rendu', 'Read the report' ) ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</li>
		<?php endforeach; ?>
	</ol>
	<?php
	return ob_get_clean();
}

add_shortcode( 'ngondo_parcours', function ( $atts ) {
	$a = shortcode_atts( array( 'annee' => 0 ), $atts );
	return ngondo_parcours_html( (int) $a['annee'] );
} );

/* ---------- Galerie des chefs de canton : [ngondo_chefs] ---------- */

function ngondo_chefs_html( $limit = 0, $variant = 'grid' ) {
	$cantons = get_posts(
		array(
			'post_type'   => 'ngondo_canton',
			'numberposts' => $limit ? (int) $limit : 50,
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'post_status' => 'publish',
		)
	);
	if ( ! $cantons ) {
		return '';
	}
	ob_start();
	echo '<div class="ngd-chefs ngd-chefs--' . esc_attr( $variant ) . '">';
	foreach ( $cantons as $c ) {
		$chief = (string) get_post_meta( $c->ID, 'ngd_chief', true );
		$role  = (string) get_post_meta( $c->ID, 'ngd_badge', true );
		$new   = '1' === get_post_meta( $c->ID, 'ngd_new', true );
		$img   = get_the_post_thumbnail_url( $c, 'ngd-portrait' );
		$name  = preg_replace( '/^(Canton |)(.*?)( Canton|)$/u', '$2', get_the_title( $c ) );
		?>
		<a class="ngd-chef<?php echo $new ? ' is-new' : ''; ?>" href="<?php echo esc_url( get_permalink( $c ) ); ?>">
			<span class="ngd-chef__img"<?php echo $img ? ' style="background-image:url(' . esc_url( $img ) . ')"' : ''; ?>></span>
			<?php if ( $new ) : ?><span class="ngd-chef__ribbon"><?php echo esc_html( ngondo_t( 'Nouveau canton', 'New canton' ) ); ?></span><?php endif; ?>
			<span class="ngd-chef__body">
				<span class="ngd-chef__canton"><?php echo esc_html( $name ); ?></span>
				<strong class="ngd-chef__name"><?php echo esc_html( $chief ? $chief : ngondo_t( 'Chefferie supérieure', 'Superior chieftaincy' ) ); ?></strong>
				<?php if ( $role ) : ?><span class="ngd-chef__role"><?php echo esc_html( $role ); ?></span><?php endif; ?>
			</span>
		</a>
		<?php
	}
	echo '</div>';
	return ob_get_clean();
}

add_shortcode( 'ngondo_chefs', function ( $atts ) {
	$a = shortcode_atts( array( 'limit' => 0 ), $atts );
	return ngondo_chefs_html( (int) $a['limit'] );
} );
