<?php
/**
 * Thème NGONDO — site officiel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NGD_THEME_VERSION', '1.6.0' );

/* Si l'extension NGONDO Core est absente, fonctions de secours. */
if ( ! function_exists( 'ngondo_t' ) ) {
	function ngondo_lang() {
		return ( function_exists( 'pll_current_language' ) && 'en' === pll_current_language( 'slug' ) ) ? 'en' : 'fr';
	}
	function ngondo_t( $fr, $en ) {
		return 'en' === ngondo_lang() ? $en : $fr;
	}
	function ngondo_opt( $key, $default = '' ) {
		$o = get_option( 'ngondo_settings', array() );
		return ! empty( $o[ $key ] ) ? $o[ $key ] : $default;
	}
	function ngondo_opt_l( $key, $default = '' ) {
		return ngondo_opt( $key . '_' . ngondo_lang(), ngondo_opt( $key . '_fr', $default ) );
	}
	function ngondo_page_url( $slug ) {
		return home_url( '/' . $slug . '/' );
	}
}

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'ngondo', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 120, 'width' => 82, 'flex-height' => true, 'flex-width' => true ) );
	add_editor_style( 'assets/css/editor.css' );

	/* Tailles sans recadrage : les images sont toujours montrées entières. */
	add_image_size( 'ngd-card', 960, 960, false );
	add_image_size( 'ngd-hero', 1920, 1920, false );
	add_image_size( 'ngd-portrait', 800, 1000, false );
	add_image_size( 'ngd-square', 640, 640, false );

	register_nav_menus(
		array(
			'primary' => 'Menu principal',
			'footer'  => 'Menu du pied de page',
		)
	);
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'ngondo-fonts', get_template_directory_uri() . '/assets/css/fonts.css', array(), NGD_THEME_VERSION ); // polices hébergées sur le site : aucun appel à un service tiers
	wp_enqueue_style( 'ngondo', get_template_directory_uri() . '/assets/css/main.css', array(), NGD_THEME_VERSION );
	wp_enqueue_script( 'ngondo', get_template_directory_uri() . '/assets/js/main.js', array(), NGD_THEME_VERSION, true );
	wp_dequeue_style( 'wp-block-library-theme' );
} );

add_action( 'wp_head', function () {
	$u = get_template_directory_uri() . '/assets/fonts/';
	echo '<link rel="preload" href="' . esc_url( $u . 'league-spartan-latin-800-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="preload" href="' . esc_url( $u . 'inter-latin-400-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 2 );

/* Favicon par défaut (logo) si aucune icône de site n'est définie. */
add_action( 'wp_head', function () {
	if ( ! has_site_icon() ) {
		echo '<link rel="icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/icon-192.png' ) . '" sizes="192x192">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . esc_url( get_template_directory_uri() . '/assets/img/icon-192.png' ) . '">' . "\n";
	}
	echo '<meta name="theme-color" content="#0f2d5e">' . "\n";
}, 3 );

add_filter( 'excerpt_length', function () {
	return 26;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );

/* ---------- Gabarits utilitaires ---------- */

function ngd_logo_url() {
	$id = get_theme_mod( 'custom_logo' );
	if ( $id ) {
		$src = wp_get_attachment_image_url( $id, 'medium' );
		if ( $src ) {
			return $src;
		}
	}
	return get_template_directory_uri() . '/assets/img/logo-ngondo.png';
}

function ngd_home_url() {
	return function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' );
}

/** Commutateur de langue FR / EN. */
function ngd_lang_switcher( $variant = '' ) {
	if ( ! function_exists( 'pll_the_languages' ) ) {
		return;
	}
	$langs = pll_the_languages( array( 'raw' => 1, 'hide_if_no_translation' => 0 ) );
	if ( ! $langs ) {
		return;
	}
	echo '<div class="ngd-lang' . ( $variant ? ' ngd-lang--' . esc_attr( $variant ) : '' ) . '" role="group" aria-label="' . esc_attr( ngondo_t( 'Choisir la langue', 'Choose language' ) ) . '">';
	if ( $variant ) {
		echo '<span class="ngd-lang__icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.8 3 2.8 15 0 18M12 3c-2.8 3-2.8 15 0 18"/></svg></span>';
	}
	foreach ( $langs as $l ) {
		printf(
			'<a href="%s" hreflang="%s" class="%s" %s>%s</a>',
			esc_url( $l['url'] ),
			esc_attr( $l['slug'] ),
			$l['current_lang'] ? 'is-current' : '',
			$l['current_lang'] ? 'aria-current="true"' : '',
			esc_html( $variant && 'menu' === $variant ? ( 'fr' === $l['slug'] ? 'Français' : 'English' ) : strtoupper( $l['slug'] ) )
		);
	}
	echo '</div>';
}

/** Icônes SVG au trait (pas d'emoji). */
function ngd_icon( $name, $size = 20 ) {
	$p = array(
		'facebook'  => '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8a0 0 0 0 1 0 0z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1"/>',
		'tiktok'    => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.5 2.8 2.4 4.5 5 4.7"/>',
		'youtube'   => '<rect x="2.5" y="6" width="19" height="12" rx="3.5"/><path d="M10.5 9.5v5l4.5-2.5z"/>',
		'calendar'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
		'ticket'    => '<path d="M3 9a2 2 0 0 0 0 6v3h18v-3a2 2 0 0 1 0-6V6H3z"/><path d="M13 6v12"/>',
		'star'      => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
		'store'     => '<path d="M3 21h18M5 21V10l7-5 7 5v11"/><path d="M9 21v-6h6v6"/>',
		'waves'     => '<path d="M2 12c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2"/><path d="M2 17c2.5 0 2.5-2 5-2s2.5 2 5 2 2.5-2 5-2 2.5 2 5 2"/>',
		'pin'       => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
		'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
		'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
		'play'      => '<path d="M8 5v14l11-7z" fill="currentColor"/>',
		'menu'      => '<path d="M4 7h16M4 12h16M4 17h16"/>',
		'close'     => '<path d="M6 6l12 12M18 6L6 18"/>',
		'search'    => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
		'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'crown'     => '<path d="M3 18h18M4 8l4 4 4-7 4 7 4-4-1 10H5z"/>',
		'book'      => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/>',
		'press'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/>',
	);
	if ( ! isset( $p[ $name ] ) ) {
		return '';
	}
	return '<svg class="ngd-ico" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p[ $name ] . '</svg>';
}

/** Liens réseaux sociaux renseignés dans les réglages. */
function ngd_socials() {
	$out = '';
	foreach ( array( 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube' ) as $k => $label ) {
		$u = ngondo_opt( $k, '' );
		if ( $u ) {
			$out .= '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $label ) . '">' . ngd_icon( $k, 18 ) . '</a>';
		}
	}
	return $out ? '<div class="ngd-socials">' . $out . '</div>' : '';
}

/** Menu de secours si aucun menu n'est encore assigné. */
function ngd_fallback_menu() {
	$items = array(
		array( 'le-ngondo', 'Le NGONDO', 'The NGONDO' ),
		array( 'patrimoine', 'Patrimoine', 'Heritage' ),
		array( 'programme', 'Programme', 'Programme' ),
		array( 'actualites', 'Actualités', 'News' ),
		array( 'miss-ngondo', 'Miss Ngondo', 'Miss Ngondo' ),
		array( 'espace-pro', 'Espace Pro', 'Professionals' ),
		array( 'infos-pratiques', 'Infos pratiques', 'Visitor info' ),
		array( 'mediatheque', 'Médiathèque', 'Media' ),
	);
	echo '<ul class="ngd-menu">';
	foreach ( $items as $i ) {
		echo '<li class="menu-item"><a href="' . esc_url( ngondo_page_url( $i[0] ) ) . '">' . esc_html( ngondo_t( $i[1], $i[2] ) ) . '</a></li>';
	}
	echo '</ul>';
}

/** Fil d'Ariane simple. */
function ngd_breadcrumb() {
	if ( is_front_page() ) {
		return;
	}
	echo '<nav class="ngd-crumbs" aria-label="' . esc_attr( ngondo_t( "Fil d'Ariane", 'Breadcrumb' ) ) . '"><a href="' . esc_url( ngd_home_url() ) . '">' . esc_html( ngondo_t( 'Accueil', 'Home' ) ) . '</a>';
	if ( is_singular( 'ngondo_canton' ) ) {
		echo '<span aria-hidden="true">›</span><a href="' . esc_url( get_post_type_archive_link( 'ngondo_canton' ) ) . '">' . esc_html( ngondo_t( 'Cantons', 'Cantons' ) ) . '</a>';
	} elseif ( is_singular( 'ngondo_event' ) ) {
		echo '<span aria-hidden="true">›</span><a href="' . esc_url( ngondo_page_url( 'programme' ) ) . '">' . esc_html( ngondo_t( 'Programme', 'Programme' ) ) . '</a>';
	} elseif ( is_singular( 'ngondo_candidate' ) ) {
		echo '<span aria-hidden="true">›</span><a href="' . esc_url( ngondo_page_url( 'miss-ngondo' ) ) . '">Miss Ngondo</a>';
	} elseif ( is_singular( 'post' ) ) {
		$pp = get_option( 'page_for_posts' );
		if ( $pp && function_exists( 'pll_get_post' ) ) {
			$pp = pll_get_post( $pp ) ? pll_get_post( $pp ) : $pp;
		}
		if ( $pp ) {
			echo '<span aria-hidden="true">›</span><a href="' . esc_url( get_permalink( $pp ) ) . '">' . esc_html( get_the_title( $pp ) ) . '</a>';
		}
	} elseif ( is_page() ) {
		foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $a ) {
			echo '<span aria-hidden="true">›</span><a href="' . esc_url( get_permalink( $a ) ) . '">' . esc_html( get_the_title( $a ) ) . '</a>';
		}
	}
	if ( is_singular() ) {
		echo '<span aria-hidden="true">›</span><span aria-current="page">' . esc_html( get_the_title() ) . '</span>';
	} elseif ( is_archive() ) {
		echo '<span aria-hidden="true">›</span><span aria-current="page">' . esc_html( wp_strip_all_tags( get_the_archive_title() ) ) . '</span>';
	} elseif ( is_search() ) {
		echo '<span aria-hidden="true">›</span><span aria-current="page">' . esc_html( ngondo_t( 'Recherche', 'Search' ) ) . '</span>';
	}
	echo '</nav>';
}

/** En-tête de page (bandeau titre). */
function ngd_page_hero( $title, $kicker = '', $lead = '', $image = '' ) {
	$style = $image ? ' style="--hero:url(' . esc_url( $image ) . ')"' : '';
	echo '<header class="ngd-phero' . ( $image ? ' has-image' : '' ) . '"' . $style . '><div class="ngd-wrap">';
	ngd_breadcrumb();
	if ( $kicker ) {
		echo '<span class="ngd-kicker">' . esc_html( $kicker ) . '</span>';
	}
	echo '<h1 class="ngd-phero__title">' . esc_html( $title ) . '</h1>';
	if ( $lead ) {
		echo '<p class="ngd-phero__lead">' . esc_html( $lead ) . '</p>';
	}
	echo '</div></header>';
}

/** Libellé de catégorie principale d'un article. */
function ngd_primary_cat( $post = null ) {
	$cats = get_the_category( $post );
	return $cats ? $cats[0] : null;
}

/* Titres d'archives sans préfixe. */
add_filter( 'get_the_archive_title', function ( $t ) {
	if ( is_category() ) {
		return single_cat_title( '', false );
	}
	if ( is_post_type_archive( 'ngondo_canton' ) ) {
		return ngondo_t( 'Les 15 cantons du peuple Sawa', 'The 15 cantons of the Sawa people' );
	}
	if ( is_tax() ) {
		return single_term_title( '', false );
	}
	return $t;
} );

/* Cantons triés par numéro d'ordre. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'ngondo_canton' ) ) {
		$q->set( 'posts_per_page', 30 );
		$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
	}
} );

/* ---------- v1.2 : images par scène, méga-menu illustré ---------- */

/**
 * Image de la galerie officielle pour une scène donnée (rituels, pirogues, carnaval, miss, chefs, musique, sites).
 * $n permet de varier les images d'un appel à l'autre.
 */
function ngd_scene_image( $scene, $n = 0, $size = 'ngd-card' ) {
	static $cache = array();
	if ( ! isset( $cache[ $scene ] ) ) {
		$cache[ $scene ] = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 40,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'lang'           => '',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'meta_query'     => array( array( 'key' => 'ngd_scene', 'value' => $scene ) ), // phpcs:ignore
			)
		);
	}
	$ids = $cache[ $scene ];
	if ( ! $ids ) {
		return get_template_directory_uri() . '/assets/img/hero-ngondo.jpg';
	}
	return (string) wp_get_attachment_image_url( $ids[ $n % count( $ids ) ], $size );
}

/** Image d'illustration d'un événement : sa photo, sinon une photo officielle selon le type d'activité. */
function ngd_event_image( $ev, $n = 0 ) {
	$u = get_the_post_thumbnail_url( $ev, 'ngd-card' );
	if ( $u ) {
		return $u;
	}
	$map   = array( 'caravanes' => 'carnaval', 'caravans' => 'carnaval', 'rituels' => 'rituels', 'rituals' => 'rituels', 'competitions' => 'pirogues', 'miss' => 'miss', 'culturel' => 'musique', 'cultural' => 'musique' );
	$terms = wp_get_post_terms( $ev->ID, 'ngondo_activity', array( 'fields' => 'slugs' ) );
	$scene = 'chefs';
	foreach ( (array) $terms as $t ) {
		$t = preg_replace( '/-en$/', '', $t );
		if ( isset( $map[ $t ] ) ) {
			$scene = $map[ $t ];
			break;
		}
	}
	return ngd_scene_image( $scene, $n );
}

/** Méga-menu : les sous-menus deviennent des cartes illustrées. */
class NGD_Mega_Walker extends Walker_Nav_Menu {
	private $n = 0;

	public function start_lvl( &$output, $depth = 0, $args = null ) {
		if ( 0 === $depth ) {
			$output .= '<div class="ngd-mega"><ul class="sub-menu ngd-mega__grid">';
		} else {
			$output .= '<ul class="sub-menu">';
		}
	}

	public function end_lvl( &$output, $depth = 0, $args = null ) {
		$output .= ( 0 === $depth ) ? '</ul></div>' : '</ul>';
	}

	public function start_el( &$output, $item, $depth = 0, $args = null, $id = 0 ) {
		if ( 1 !== $depth ) {
			parent::start_el( $output, $item, $depth, $args, $id );
			return;
		}
		if ( 'ngondo_canton' === $item->object ) {
			$th      = get_the_post_thumbnail_url( (int) $item->object_id, 'thumbnail' );
			$output .= '<li class="ngd-mega__row"><a href="' . esc_url( $item->url ) . '">';
			$output .= '<span class="ngd-mega__avatar"' . ( $th ? ' style="background-image:url(' . esc_url( $th ) . ')"' : '' ) . '></span>';
			$output .= '<span class="ngd-mega__who"><strong>' . esc_html( $item->title ) . '</strong>' . ( $item->description ? '<small>' . esc_html( $item->description ) . '</small>' : '' ) . '</span></a>';
			return;
		}
		$img = '';
		$aid = (int) get_post_meta( $item->ID, '_ngd_img', true );
		if ( $aid ) {
			$img = wp_get_attachment_image_url( $aid, 'ngd-card' );
		}
		if ( ! $img && 'post_type' === $item->type ) {
			$img = get_the_post_thumbnail_url( (int) $item->object_id, 'ngondo_canton' === $item->object ? 'ngd-portrait' : 'ngd-card' );
		}
		if ( ! $img ) {
			$scenes = array( 'rituels', 'pirogues', 'carnaval', 'chefs', 'musique', 'miss' );
			$img    = ngd_scene_image( $scenes[ $this->n % count( $scenes ) ], $this->n );
		}
		$this->n++;
		$classes = implode( ' ', array_map( 'sanitize_html_class', (array) $item->classes ) );
		$output .= '<li class="ngd-mega__item ' . esc_attr( $classes ) . '"><a href="' . esc_url( $item->url ) . '">';
		$output .= '<span class="ngd-mega__img" style="background-image:url(' . esc_url( $img ) . ')"></span>';
		$output .= '<span class="ngd-mega__label">' . esc_html( $item->title ) . '</span>';
		if ( $item->description ) {
			$output .= '<span class="ngd-mega__desc">' . esc_html( $item->description ) . '</span>';
		}
		$output .= '</a>';
	}
}


/**
 * Les anciennes vignettes ont été recadrées à l'import : on sert à la place
 * une version entière (non coupée) de l'image.
 */
add_filter(
	'image_downsize',
	function ( $out, $id, $size ) {
		$map = array( 'ngd-card' => 'medium_large', 'ngd-square' => 'medium_large', 'ngd-portrait' => 'medium_large', 'ngd-hero' => 'full' );
		if ( is_string( $size ) && isset( $map[ $size ] ) ) {
			return image_downsize( $id, $map[ $size ] );
		}
		return $out;
	},
	10,
	3
);
add_filter(
	'shortcode_atts_gallery',
	function ( $out ) {
		$out['size'] = 'medium_large';
		return $out;
	}
);


/** Bandeau « Kalat'a Ngondo » affiché en bas de toutes les pages (sauf l'accueil et la page du magazine). */
function ngd_magazine_band() {
	if ( is_front_page() ) {
		return;
	}
	$mag = get_page_by_path( 'magazine' );
	if ( ! $mag ) {
		return;
	}
	$local = function_exists( 'pll_get_post' ) && pll_get_post( $mag->ID ) ? pll_get_post( $mag->ID ) : $mag->ID;
	if ( is_page( array( $mag->ID, $local ) ) ) {
		return;
	}
	$url   = get_permalink( $local );
	$cover = get_the_post_thumbnail_url( $mag, 'large' );
	$pdf   = ngondo_opt( 'magazine_pdf', '' );
	?>
	<section class="ngd-magband" aria-label="<?php echo esc_attr( ngondo_t( 'Le magazine officiel', 'The official magazine' ) ); ?>">
		<div class="ngd-wrap ngd-magband__in">
			<?php if ( $cover ) : ?><a class="ngd-magband__cover" href="<?php echo esc_url( $url ); ?>"><img src="<?php echo esc_url( $cover ); ?>" alt="<?php echo esc_attr( "Kalat'a Ngondo — décembre 2026" ); ?>" loading="lazy"></a><?php endif; ?>
			<div class="ngd-magband__txt">
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Le magazine officiel du NGONDO', 'The official NGONDO magazine' ) ); ?></span>
				<h2 class="ngd-magband__title"><span class="ngd-gradtext">Kalat'a Ngondo</span> <small>« Epeñe »</small></h2>
				<p><?php echo esc_html( ngondo_t( '134 pages pour revivre l\'édition 2026 : le culte des oracles de l\'eau, le sacre du King Akwa, les nouveaux cantons et les portraits des chefs.', '134 pages to relive the 2026 edition: the cult of the water oracles, the crowning of King Akwa, the new cantons and the portraits of the chiefs.' ) ); ?></p>
				<p class="ngd-magband__btns">
					<a class="ngd-btn ngd-btn--orange" href="<?php echo esc_url( $url . '#lire' ); ?>"><?php echo ngd_icon( 'book', 18 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_t( 'Lire le magazine en ligne', 'Read the magazine online' ) ); ?></span></a>
					<a class="ngd-btn ngd-btn--outline ngd-magband__dl" href="<?php echo esc_url( $url . '#recevoir' ); ?>"><?php echo esc_html( ngondo_t( 'Recevoir par e-mail / WhatsApp', 'Get it by email / WhatsApp' ) ); ?></a>
				</p>
			</div>
		</div>
	</section>
	<?php
}

/** Nom et devise du site en anglais sur les pages anglaises. */
add_filter(
	'option_blogdescription',
	function ( $v ) {
		if ( is_admin() || ! function_exists( 'ngondo_lang' ) ) {
			return $v;
		}
		return 'en' === ngondo_lang() ? 'Official website of the NGONDO — traditional assembly of the Sawa people' : $v;
	}
);
add_filter(
	'document_title_parts',
	function ( $p ) {
		if ( function_exists( 'ngondo_lang' ) && 'en' === ngondo_lang() && isset( $p['tagline'] ) ) {
			$p['tagline'] = 'Official website of the NGONDO — traditional assembly of the Sawa people';
		}
		return $p;
	},
	99
);


/** Barre de partage (titre propre, sans entités HTML). */
function ngd_share_bar() {
	$url   = get_permalink();
	$title = html_entity_decode( html_entity_decode( wp_strip_all_tags( get_the_title() ), ENT_QUOTES, 'UTF-8' ), ENT_QUOTES, 'UTF-8' );
	$u     = rawurlencode( $url );
	$t     = rawurlencode( $title );
	?>
	<div class="ngd-share" data-share-title="<?php echo esc_attr( $title ); ?>" data-share-url="<?php echo esc_url( $url ); ?>">
		<span class="ngd-share__label"><?php echo esc_html( ngondo_t( 'Partager', 'Share' ) ); ?></span>
		<a class="ngd-share__btn is-wa" href="https://wa.me/?text=<?php echo esc_attr( $t . '%0A' . $u ); ?>" target="_blank" rel="noopener">WhatsApp</a>
		<a class="ngd-share__btn is-fb" href="https://www.facebook.com/sharer/sharer.php?u=<?php echo esc_attr( $u ); ?>" target="_blank" rel="noopener">Facebook</a>
		<a class="ngd-share__btn is-x" href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $u ); ?>&amp;text=<?php echo esc_attr( $t ); ?>" target="_blank" rel="noopener">X</a>
		<a class="ngd-share__btn is-li" href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $u ); ?>" target="_blank" rel="noopener">LinkedIn</a>
		<a class="ngd-share__btn is-mail" href="mailto:?subject=<?php echo esc_attr( $t ); ?>&amp;body=<?php echo esc_attr( $u ); ?>"><?php echo esc_html( ngondo_t( 'E-mail', 'Email' ) ); ?></a>
		<button type="button" class="ngd-share__btn is-copy" data-copied="<?php echo esc_attr( ngondo_t( 'Lien copié', 'Link copied' ) ); ?>"><?php echo esc_html( ngondo_t( 'Copier le lien', 'Copy link' ) ); ?></button>
	</div>
	<?php
}
