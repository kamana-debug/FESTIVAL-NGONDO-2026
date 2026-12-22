<?php
/**
 * Import du contenu NGONDO dans WordPress.
 * Usage : wp eval-file import.php <chemin-du-depot> <content.json>
 * Le script est idempotent : le relancer met à jour sans créer de doublons.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 'WP-CLI requis' );
}

$repo = rtrim( $args[0] ?? '', '/' );
$json = $args[1] ?? '';
if ( ! is_dir( $repo . '/images' ) || ! is_file( $json ) ) {
	WP_CLI::error( 'Usage : wp eval-file import.php <depot> <content.json>' );
}
$D = json_decode( file_get_contents( $json ), true );
define( 'NGDI_REPO', $repo );
$GLOBALS['HAS_PLL'] = function_exists( 'pll_set_post_language' );

require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$HAS_PLL = function_exists( 'pll_set_post_language' );

/* ------------------------------------------------------------------ */
/* Réglages généraux                                                  */
/* ------------------------------------------------------------------ */
update_option( 'blogname', 'NGONDO' );
update_option( 'blogdescription', 'Site officiel du NGONDO — assemblée traditionnelle du peuple Sawa' );
update_option( 'timezone_string', 'Africa/Douala' );
update_option( 'date_format', 'j F Y' );
update_option( 'time_format', 'H\hi' );
update_option( 'start_of_week', 1 );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );
update_option( 'users_can_register', 0 );
update_option( 'posts_per_page', 12 );
update_option( 'uploads_use_yearmonth_folders', 1 );
update_option( 'permalink_structure', '/%postname%/' );

/* ------------------------------------------------------------------ */
/* Langues (Polylang)                                                 */
/* ------------------------------------------------------------------ */
if ( $HAS_PLL ) {
	$model = PLL()->model;
	$have  = wp_list_pluck( $model->get_languages_list(), 'slug' );
	$langs = array(
		'fr' => array( 'name' => 'Français', 'slug' => 'fr', 'locale' => 'fr_FR', 'rtl' => false, 'term_group' => 0, 'flag' => 'fr' ),
		'en' => array( 'name' => 'English', 'slug' => 'en', 'locale' => 'en_GB', 'rtl' => false, 'term_group' => 1, 'flag' => 'gb' ),
	);
	foreach ( $langs as $slug => $l ) {
		if ( in_array( $slug, $have, true ) ) {
			continue;
		}
		if ( isset( $model->languages ) && method_exists( $model->languages, 'add' ) ) {
			$r = $model->languages->add( $l );
		} else {
			$r = $model->add_language( $l );
		}
		if ( is_wp_error( $r ) ) {
			$l['flag'] = '';
			$r = ( isset( $model->languages ) && method_exists( $model->languages, 'add' ) ) ? $model->languages->add( $l ) : $model->add_language( $l );
		}
		WP_CLI::log( "Langue $slug : " . ( is_wp_error( $r ) ? $r->get_error_message() : 'ajoutée' ) );
	}
	$opt                  = get_option( 'polylang', array() );
	$opt['default_lang']  = 'fr';
	$opt['hide_default']  = 1;
	$opt['force_lang']    = 1;
	$opt['rewrite']       = 1;
	$opt['redirect_lang'] = 0;
	$opt['browser']       = 0;
	$opt['media_support'] = 0;
	$opt['post_types']    = array_values( array_unique( array_merge( (array) ( $opt['post_types'] ?? array() ), array( 'ngondo_canton', 'ngondo_event', 'ngondo_candidate' ) ) ) );
	$opt['taxonomies']    = array_values( array_unique( array_merge( (array) ( $opt['taxonomies'] ?? array() ), array( 'ngondo_activity' ) ) ) );
	update_option( 'polylang', $opt );
	PLL()->model->clean_languages_cache();
	if ( method_exists( PLL()->model, 'set_language_in_mass' ) ) {
		PLL()->model->set_language_in_mass( 'fr' );
	}
}

/* ------------------------------------------------------------------ */
/* Utilitaires                                                         */
/* ------------------------------------------------------------------ */
function ngdi_image( $rel, $title = '', $caption = '', $gallery = false ) {
	if ( 0 === strpos( $rel, '/' ) ) {
		$path = $rel;
		$rel  = 'official/' . basename( $rel );
	} else {
		$rel  = ltrim( $rel, '/' );
		$path = NGDI_REPO . '/images/' . $rel;
	}
	if ( ! is_file( $path ) ) {
		WP_CLI::warning( "Image absente : $rel" );
		return 0;
	}
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => 'ngd_src', 'meta_value' => $rel, 'numberposts' => 1, 'fields' => 'ids', 'lang' => '' ) );
	if ( $found ) {
		$id = $found[0];
	} else {
		$ext  = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
		$base = sanitize_title( remove_accents( pathinfo( $rel, PATHINFO_FILENAME ) ) );
		$tmp  = wp_tempnam( $base );
		copy( $path, $tmp );
		$file = array( 'name' => 'ngondo-' . $base . '.' . ( 'jpeg' === $ext ? 'jpg' : $ext ), 'tmp_name' => $tmp );
		$id   = media_handle_sideload( $file, 0, $title ? $title : $base );
		if ( is_wp_error( $id ) ) {
			WP_CLI::warning( "Échec image $rel : " . $id->get_error_message() );
			@unlink( $tmp );
			return 0;
		}
		update_post_meta( $id, 'ngd_src', $rel );
	}
	if ( $title ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $title );
	}
	wp_update_post( array( 'ID' => $id, 'post_excerpt' => $caption ) );
	if ( $gallery ) {
		update_post_meta( $id, 'ngd_gallery', '1' );
	}
	return (int) $id;
}

function ngdi_html_images( $html ) {
	return preg_replace_callback(
		'#<img src="ngd-img:([^"]+)" alt="([^"]*)">#',
		function ( $m ) {
			$id = ngdi_image( $m[1], html_entity_decode( $m[2] ) );
			if ( ! $id ) {
				return '';
			}
			$src = wp_get_attachment_image_url( $id, 'large' );
			return '<img src="' . esc_url( $src ) . '" alt="' . esc_attr( html_entity_decode( $m[2] ) ) . '" class="wp-image-' . $id . '" loading="lazy">';
		},
		$html
	);
}

/** Crée ou met à jour un contenu identifié par une clé stable. */
function ngdi_upsert( $key, $type, $lang, $data, $meta = array() ) {
	global $HAS_PLL;
	$found = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'meta_key' => 'ngd_key', 'meta_value' => $key, 'numberposts' => 1, 'fields' => 'ids', 'lang' => '' ) );
	$post  = array_merge( array( 'post_type' => $type, 'post_status' => 'publish' ), $data );
	if ( $found ) {
		$post['ID'] = $found[0];
		$id         = wp_update_post( wp_slash( $post ), true );
	} else {
		$id = wp_insert_post( wp_slash( $post ), true );
	}
	if ( is_wp_error( $id ) ) {
		WP_CLI::warning( "$key : " . $id->get_error_message() );
		return 0;
	}
	update_post_meta( $id, 'ngd_key', $key );
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	if ( $HAS_PLL ) {
		pll_set_post_language( $id, $lang );
	}
	return (int) $id;
}

function ngdi_link( $ids ) {
	global $HAS_PLL;
	if ( $HAS_PLL && count( array_filter( $ids ) ) > 1 ) {
		pll_save_post_translations( array_filter( $ids ) );
	}
}

function ngdi_term( $name, $tax, $lang, $slug, $meta = array() ) {
	global $HAS_PLL;
	$t = get_term_by( 'slug', $slug, $tax );
	if ( ! $t ) {
		$r = wp_insert_term( $name, $tax, array( 'slug' => $slug ) );
		if ( is_wp_error( $r ) ) {
			WP_CLI::warning( $r->get_error_message() );
			return 0;
		}
		$tid = $r['term_id'];
	} else {
		$tid = $t->term_id;
		wp_update_term( $tid, $tax, array( 'name' => $name ) );
	}
	foreach ( $meta as $k => $v ) {
		update_term_meta( $tid, $k, $v );
	}
	if ( $HAS_PLL ) {
		pll_set_term_language( $tid, $lang );
	}
	return (int) $tid;
}

function ngdi_link_terms( $ids ) {
	global $HAS_PLL;
	if ( $HAS_PLL ) {
		pll_save_term_translations( array_filter( $ids ) );
	}
}

function ngdi_gallery( $ids, $cols = 4 ) {
	$ids = array_filter( $ids );
	return $ids ? '[gallery ids="' . implode( ',', $ids ) . '" columns="' . $cols . '" link="file" size="ngd-square"]' : '';
}

require_once __DIR__ . '/import-mag.php';
require_once __DIR__ . '/import-miss.php';

function ngdi_ts( $date ) {
	return ( new DateTimeImmutable( $date, new DateTimeZone( 'Africa/Douala' ) ) )->getTimestamp();
}

/* ------------------------------------------------------------------ */
/* Images de référence                                                 */
/* ------------------------------------------------------------------ */
WP_CLI::log( 'Images…' );
$IMG = array(
	'logo'     => ngdi_image( 'logo-ngondo.png', 'Logo du NGONDO' ),
	'hero'     => ngdi_image( 'Caravane ngondo 2026 (13).jpg', 'Danses lors de la caravane du NGONDO 2026', 'Caravane NGONDO 2026', true ),
	'pirogues' => ngdi_image( 'pirogues-wouri.jpg', 'Course de pirogues sur le Wouri', 'Course de pirogues sur le fleuve Wouri', true ),
	'foule'    => ngdi_image( 'foule-wouri.jpg', 'Foule sur les berges du Wouri', 'Rassemblement sur les berges du Wouri', true ),
	'jengu'    => ngdi_image( 'ceremonie-jengu.jpg', 'Cérémonie Jengu', 'Cérémonie Jengu lors du NGONDO', true ),
	'danses'   => ngdi_image( 'danses-traditionnelles.jpg', 'Danses traditionnelles Sawa', 'Danses traditionnelles Sawa', true ),
	'lutte'    => ngdi_image( 'ngondo-2019-lutte traditionel.webp', 'Lutte traditionnelle Sawa', 'Lutte traditionnelle au NGONDO', true ),
	'miss'     => ngdi_image( 'miss ngondo-2025.jpg', 'Miss Ngondo', 'Miss Ngondo 2025', false ),
	'kalata'   => ngdi_image( 'kalata-ngondo.png', "Kalat'a NGONDO Magazine 2025", "Kalat'a NGONDO Magazine 2025" ),
	'pres'     => ngdi_image( 'bassa-mbodi-epee-gaston.jpg', 'S.M. Mbodi Épée Gaston', 'S.M. Mbodi Épée Gaston, Président Exécutif du NGONDO 2026' ),
);

$caravane = array();
for ( $i = 1; $i <= 41; $i++ ) {
	$f = "Caravane ngondo 2026 ($i).jpg";
	if ( is_file( "$repo/images/$f" ) ) {
		$caravane[] = ngdi_image( $f, 'Caravane NGONDO 2026 — photo ' . $i, '', true );
	}
}
$mbam = array();
foreach ( $D['article']['fr']['gallery'] as $g ) {
	$mbam[] = ngdi_image( $g['src'], $g['alt'], $g['alt'], true );
}
$kalata = array();
foreach ( glob( "$repo/images/kalata/*.jpeg" ) as $f ) {
	$name     = ucfirst( str_replace( '-', ' ', pathinfo( $f, PATHINFO_FILENAME ) ) );
	$kalata[] = ngdi_image( 'kalata/' . basename( $f ), $name, $name . " — Kalat'a NGONDO 2025", true );
}

/* Photos officielles NGONDO 2026 (troisième argument : dossier des photos). */
$official = array();
$OFF      = array();
$offdir   = isset( $args[2] ) ? rtrim( $args[2], '/' ) : '';
if ( $offdir && is_dir( $offdir ) ) {
	$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $offdir, FilesystemIterator::SKIP_DOTS ) );
	$files = array();
	foreach ( $it as $f ) {
		if ( preg_match( '/\.(jpe?g|png|webp)$/i', $f->getFilename() ) ) {
			$files[] = $f->getPathname();
		}
	}
	sort( $files );
	foreach ( $files as $n => $f ) {
		$id = ngdi_image( $f, 'NGONDO 2026 — photo officielle ' . ( $n + 1 ), '', true );
		if ( $id ) {
			$official[]               = $id;
			$OFF[ basename( $f ) ] = $id;
		}
	}
	WP_CLI::log( count( $official ) . ' photos officielles importées.' );
	/* Les anciennes photos de la caravane restent en galerie, mais l'accueil met en avant les officielles. */
	foreach ( array_merge( $caravane, $mbam, $kalata ) as $old ) {
		delete_post_meta( $old, 'ngd_gallery' );
	}
}
/* Classement des photos officielles par scène (d'après ce que montre l'image, sans identifier les personnes). */
$SCN    = array();
$SCENES = array(
	'rituels'  => array( 187, 188, 195, 196, 213, 224, 232, 241, 250, 254, 256, 257, 261, 264, 286 ),
	'pirogues' => array( 236, 281, 284 ),
	'sites'    => array( 194, 230, 246, 269 ),
	'musique'  => array( 199, 216, 252, 266, 268, 274, 283 ),
	'miss'     => array( 189 ),
);
foreach ( $OFF as $fname => $aid ) {
	$scene = 'chefs';
	if ( 0 === strpos( $fname, 'WhatsApp' ) ) {
		$scene = in_array( $fname, array( 'WhatsApp Image 2026-12-07 at 15.28.00 (3).jpeg', 'WhatsApp Image 2026-12-07 at 15.28.00.jpeg' ), true ) ? 'miss' : 'carnaval';
	} elseif ( preg_match( '/WA0(\d{3})/', $fname, $m ) ) {
		foreach ( $SCENES as $sc => $nums ) {
			if ( in_array( (int) $m[1], $nums, true ) ) {
				$scene = $sc;
			}
		}
	}
	update_post_meta( $aid, 'ngd_scene', $scene );
	$SCN[ $scene ][] = $aid;
	wp_update_post( array( 'ID' => $aid, 'menu_order' => array_search( $scene, array( 'rituels', 'pirogues', 'carnaval', 'miss', 'chefs', 'musique', 'sites' ), true ) * 1000 + (int) $aid % 1000 ) );
}
/* Banderole « Le Carnaval … Bassa Wouri » visible sur la photo. */
$PHOTO_CANTON = array( 'WhatsApp Image 2026-12-07 at 15.27.58.jpeg' => 'bassa' );
$pick = function ( $name, $fallback ) use ( $OFF ) {
	return isset( $OFF[ $name ] ) ? $OFF[ $name ] : $fallback;
};
$IMG['hero']     = $pick( 'IMG-20261207-WA0187.jpg', $IMG['hero'] );
$IMG['landing']  = $pick( 'IMG-20261207-WA0284.jpg', $IMG['pirogues'] );
$IMG['pirogues_course'] = $IMG['pirogues'];
$IMG['pirogues'] = $pick( 'IMG-20261207-WA0236.jpg', $IMG['pirogues'] );

/* Logo du site + icône. */
remove_theme_mod( 'custom_logo' ); // le thème utilise son logo détouré

/* ------------------------------------------------------------------ */
/* Catégories d'articles                                               */
/* ------------------------------------------------------------------ */
$CATS = array();
foreach ( array(
	'chefs'       => array( 'Portraits des chefs', 'Chiefs\' portraits', 'portraits-des-chefs', 'chiefs-portraits' ),
	'communiques' => array( 'Communiqués officiels', 'Official press releases', 'communiques', 'press-releases' ),
	'diplomatie'  => array( 'Diplomatie traditionnelle', 'Traditional diplomacy', 'diplomatie', 'diplomacy' ),
	'caravanes'   => array( 'Caravanes', 'Caravans', 'caravanes', 'caravans' ),
	'partenariat' => array( 'Partenariats', 'Partnerships', 'partenariats', 'partnerships' ),
	'institution' => array( 'Institution', 'Institution', 'institution', 'institution-en' ),
	'culture'     => array( 'Culture & patrimoine', 'Culture & heritage', 'culture', 'culture-heritage' ),
) as $k => $c ) {
	$fr         = ngdi_term( $c[0], 'category', 'fr', $c[2] );
	$en         = ngdi_term( $c[1], 'category', 'en', $c[3] );
	$CATS[ $k ] = array( 'fr' => $fr, 'en' => $en );
	ngdi_link_terms( array( 'fr' => $fr, 'en' => $en ) );
}
/* La catégorie « Non classé » devient « Communiqués officiels ». */
update_option( 'default_category', $CATS['communiques']['fr'] );
$unc = get_term_by( 'slug', 'uncategorized', 'category' );
if ( ! $unc ) {
	$unc = get_term_by( 'slug', 'non-classe', 'category' );
}
if ( $unc && $unc->term_id !== $CATS['communiques']['fr'] && ! $unc->count ) {
	wp_delete_term( $unc->term_id, 'category' );
}
foreach ( get_posts( array( 'post_type' => array( 'post', 'page' ), 'post_status' => 'any', 'numberposts' => -1, 'lang' => '' ) ) as $p ) {
	if ( in_array( $p->post_name, array( 'hello-world', 'bonjour-tout-le-monde', 'sample-page', 'page-d-exemple' ), true ) || 'privacy-policy' === $p->post_name && ! get_post_meta( $p->ID, 'ngd_key', true ) ) {
		wp_delete_post( $p->ID, true );
	}
}

/* ------------------------------------------------------------------ */
/* Types d'activités du programme                                      */
/* ------------------------------------------------------------------ */
$ACT = array();
foreach ( array(
	'caravanes'   => array( 'Caravanes', 'Caravans', '#1d6a92' ),
	'rituels'     => array( 'Rituels', 'Rituals', '#0f2d5e' ),
	'competitions'=> array( 'Compétitions', 'Competitions', '#1e6b45' ),
	'miss'        => array( 'Miss Ngondo', 'Miss Ngondo', '#7a3b6b' ),
	'culturel'    => array( 'Soirées culturelles', 'Cultural evenings', '#8c5d00' ),
) as $k => $a ) {
	$fr        = ngdi_term( $a[0], 'ngondo_activity', 'fr', $k, array( 'ngd_color' => $a[2] ) );
	$en        = ngdi_term( $a[1], 'ngondo_activity', 'en', $k . '-en', array( 'ngd_color' => $a[2] ) );
	$ACT[ $k ] = array( 'fr' => $fr, 'en' => $en );
	ngdi_link_terms( array( 'fr' => $fr, 'en' => $en ) );
}

/* ------------------------------------------------------------------ */
/* Cantons                                                             */
/* ------------------------------------------------------------------ */
WP_CLI::log( 'Cantons…' );
$canton_ids = array();
foreach ( $D['cantons']['fr'] as $i => $fr ) {
	$en  = $D['cantons']['en'][ $i ];
	$img = ngdi_image( $fr['image'], $fr['chief'] ? $fr['chief'] : $fr['title'] );
	$ids = array();
	foreach ( array( 'fr' => $fr, 'en' => $en ) as $lang => $c ) {
		$chief = $c['chief'];
		if ( 'wouri-bosua' === $c['slug'] ) {
			$chief = '';
		}
		if ( 'bonambela' === $c['slug'] ) {
			$chief       = ( 'fr' === $lang ? 'S.M.' : 'H.M.' ) . ' Dr Louis Din Dika Akwa IV';
			$c['badge']  = 'fr' === $lang ? 'Intronisé le 10 oct. 2026' : 'Enthroned 10 Oct. 2026';
		}
		$ids[ $lang ] = ngdi_upsert(
			'canton:' . $c['slug'] . ':' . $lang,
			'ngondo_canton',
			$lang,
			array(
				'post_title'   => $c['title'],
				'post_name'    => 'fr' === $lang ? $c['slug'] : $c['slug'] . '-en',
				'post_content' => ngdi_html_images( $c['content'] ),
				'post_excerpt' => $chief ? $chief . ( $c['chief_title'] ? ' — ' . $c['chief_title'] : '' ) : $c['chief_title'],
				'menu_order'   => $c['order'],
			),
			array(
				'ngd_chief'       => $chief,
				'ngd_chief_title' => $c['chief_title'],
				'ngd_badge'       => $c['badge'],
				'ngd_stats'       => $c['stats'],
				'ngd_order'       => $c['order'],
			)
		);
		if ( $img ) {
			set_post_thumbnail( $ids[ $lang ], $img );
		}
	}
	ngdi_link( $ids );
	$canton_ids[ $fr['slug'] ] = $ids;
}
ngdm_cantons( $canton_ids );

foreach ( $PHOTO_CANTON as $fname => $cs ) {
	if ( isset( $OFF[ $fname ] ) && ! empty( $canton_ids[ $cs ]['fr'] ) ) {
		update_post_meta( $OFF[ $fname ], 'ngd_canton_link', $canton_ids[ $cs ]['fr'] );
		wp_update_post( array( 'ID' => $OFF[ $fname ], 'post_excerpt' => 'Carnaval du NGONDO 2026 — Canton Bassa du Wouri' ) );
	}
}

/* ------------------------------------------------------------------ */
/* Programme NGONDO 2026                                               */
/* ------------------------------------------------------------------ */
ngdmi_setup( $canton_ids );
WP_CLI::log( 'Programme…' );
$EV = array(
	array( 'wouri-bwele', '2026-06-28 09:00', '', '9h00', 'caravanes', 'Canton Wouri Bwélé (Bonjó)', 'Wouri Bwélé Canton (Bonjó)', 'Accès libre', 'Free admission',
		'Caravane NGONDO 2026 — Canton Wouri Bwélé', 'NGONDO 2026 Caravan — Wouri Bwélé Canton',
		'Arrivée de la délégation par le fleuve, accueil par S.M. Alexandre Martin Edimo, compétitions sportives, parades culturelles et parade des anciennes Miss du canton, autour du thème « Epeñe », l\'éveil.', 'The delegation arrived by river and was welcomed by H.M. Alexandre Martin Edimo; sports competitions, cultural parades and a parade of the canton\'s former Misses, around the theme “Epeñe”, awakening.' ),
	array( 'caravane-bodiman', '2026-06-06 09:00', '', 'Matinée', 'caravanes', 'Bwamba, Canton Bodiman (Nkam)', 'Bwamba, Bodiman Canton (Nkam)', 'Accès libre', 'Free admission',
		'Caravane NGONDO 2026 — Canton Bodiman', 'NGONDO 2026 Caravan — Bodiman Canton',
		'Deuxième étape de la tournée 2026 après le canton Élong : arrivée de la caravane par le fleuve Nkam à Bwamba, accueil par S.M. Ngalle Édouard Jean Walther et ses chefs de village, appel à l\'éveil du peuple Sawa.', 'Second stop of the 2026 tour after Élong canton: the caravan arrived by the Nkam river at Bwamba, welcomed by H.M. Ngalle Édouard Jean Walther and his village chiefs, with a call for the awakening of the Sawa people.' ),
	array( 'caravane-bonambela', '2026-11-01 10:00', '', 'Journée', 'caravanes', 'Lycée bilingue d\'Akwa-Nord, Bonamoussadi', 'Government Bilingual High School Akwa-Nord, Bonamoussadi', 'Accès libre', 'Free admission',
		'Caravane NGONDO 2026 — Canton Bonambela (Akwa)', 'NGONDO 2026 Caravan — Bonambela (Akwa) Canton',
		'Sketches, contes, chorales et danses traditionnelles (groupes Ndome, Ndame et Ngando) ; première sortie officielle de S.M. Dr Louis Din Dika Akwa IV depuis son intronisation le 10 octobre 2026.', 'Sketches, storytelling, choirs and traditional dances (Ndome, Ndame and Ngando groups); first official outing of H.M. Dr Louis Din Dika Akwa IV since his enthronement on 10 October 2026.' ),
	array( 'concours-ndole', '2026-11-26 10:00', '', 'Journée', 'culturel', 'Salle des fêtes d\'Akwa, Douala', 'Akwa festival hall, Douala', 'Accès libre', 'Free admission',
		'Concours d\'art culinaire : le Ndol\'a Sawa', 'Culinary contest: the Sawa ndolè',
		'Concours consacré au ndolè, mets emblématique Sawa, organisé par le département des femmes du NGONDO : six cantons en compétition (Deïdo, Bakoko du Wouri, Malimba, Bèlè Bèlè, Bonambela et Bassa), après une sélection interne dans chaque canton.', 'A contest devoted to ndolè, the emblematic Sawa dish, organised by the NGONDO women\'s department: six cantons competing (Deïdo, Bakoko du Wouri, Malimba, Bèlè Bèlè, Bonambela and Bassa), after an internal selection in each canton.' ),
	array( 'finales-lutte', '2026-12-06 10:00', '', 'Matinée', 'competitions', 'Berges du Wouri, Douala', 'Banks of the Wouri, Douala', '', '',
		'Finales de la lutte traditionnelle Sawa', 'Finals of traditional Sawa wrestling',
		'Affrontement des meilleurs lutteurs des cantons Sawa, compétition très prisée du public.', 'The best wrestlers from the Sawa cantons face off in a crowd favourite.' ),
	array( 'veillees', '2026-12-04 20:00', '2026-12-05 23:59', 'Nuit', 'culturel', 'Esplanade du Wouri', 'Wouri esplanade', 'Accès libre', 'Free admission',
		'Grandes veillées culturelles', 'Grand cultural evenings',
		'Soirées musicales avec les maîtres des musiques patrimoniales Sawa : chants, danses et percussions.', 'Musical evenings with the masters of Sawa heritage music: songs, dances and percussion.' ),
	array( 'election-miss', '2026-12-05 20:00', '', 'Soirée', 'miss', 'Complexe Camtel, Bépanda (Douala)', 'Camtel complex, Bépanda (Douala)', '', '',
		'Élection de Miss Ngondo 2026', 'Miss Ngondo 2026 election',
		'Concours de beauté et d\'éloquence couronnant la jeune femme Sawa qui maîtrise le mieux sa langue, sa culture et ses traditions.', 'A beauty and eloquence contest crowning the young Sawa woman who best masters her language, culture and traditions.' ),
	array( 'case-sacree', '2026-12-06 08:00', '', 'Matin', 'rituels', 'Case sacrée', 'Sacred hut', 'Cérémonie à huis clos', 'Closed-door ceremony',
		'Assemblée de la Case sacrée', 'Assembly of the Sacred Hut',
		'Réunion des Chefs supérieurs des cantons Sawa pour invoquer la paix et bénir les offrandes.', 'The Superior Chiefs of the Sawa cantons gather to invoke peace and bless the offerings.' ),
	array( 'oracles-eau', '2026-12-05 06:00', '', '6h00', 'rituels', 'Berges du Wouri', 'Banks of the Wouri', 'Chefs, notables et initiés', 'Chiefs, notables and initiates',
		'Culte des oracles de l\'eau — rituel central', 'Cult of the water oracles — central ritual',
		'Consultation des oracles de l\'eau, tenue cette année à part des festivités, dans le recueillement, avec les chefs traditionnels, les notables et les initiés.', 'Consultation of the water oracles, held this year apart from the festivities, in recollection, with traditional chiefs, notables and initiates.' ),
	array( 'apotheose', '2026-12-06 07:00', '2026-12-06 12:30', '7h00 – 12h30', 'rituels', 'Berges du Wouri', 'Banks of the Wouri', 'Accès libre', 'Free admission',
		'Apothéose : dévoilement du message des ancêtres', 'Grand finale: unveiling of the ancestors\' message',
		'Grand rassemblement du peuple Sawa et dévoilement du message des oracles de l\'eau pour l\'année à venir.', 'Great gathering of the Sawa people and unveiling of the water oracles\' message for the coming year.' ),
	array( 'pirogues', '2026-12-06 09:40', '', 'Matinée', 'competitions', 'Fleuve Wouri', 'Wouri river', 'Accès libre', 'Free admission',
		'Grande course de pirogues', 'Grand canoe race',
		'Course des pirogues géantes sculptées à la main, opposant les équipes de pagayeurs de tous les cantons Sawa sur le Wouri.', 'A race of giant hand-carved canoes between paddling teams from all the Sawa cantons on the Wouri.' ),
);
$ev_imgs = array( 'caravane-bodiman' => $IMG['pirogues'], 'concours-ndole' => $IMG['danses'], 'apotheose' => $IMG['hero'], 'pirogues' => $IMG['pirogues'], 'oracles-eau' => $IMG['jengu'], 'veillees' => $IMG['danses'], 'finales-lutte' => $IMG['lutte'], 'election-miss' => $IMG['miss'], 'case-sacree' => $IMG['foule'] );
$EV      = array_merge( $EV, ngdm_events(), ngdmi_events() );
$ev_imgs = array_merge( $ev_imgs, array_filter( ngdm_event_images() ), ngdmi_event_images() );
$EVIDS   = array();
foreach ( $EV as $e ) {
	list( $slug, $start, $end, $time, $act, $pfr, $pen, $afr, $aen, $tfr, $ten, $dfr, $den ) = $e;
	$ids = array();
	foreach ( array( 'fr', 'en' ) as $lang ) {
		$ids[ $lang ] = ngdi_upsert(
			"event:$slug:$lang",
			'ngondo_event',
			$lang,
			array(
				'post_title'   => 'fr' === $lang ? $tfr : $ten,
				'post_name'    => 'fr' === $lang ? $slug . '-2026' : $slug . '-2026-en',
				'post_excerpt' => 'fr' === $lang ? $dfr : $den,
				'post_content' => ngdmi_event_content( $slug, $lang ) ? ngdmi_event_content( $slug, $lang ) : '<p>' . esc_html( 'fr' === $lang ? $dfr : $den ) . '</p>',
			),
			array(
				'ngd_start'  => ngdi_ts( $start ),
				'ngd_end'    => $end ? ngdi_ts( $end ) : '',
				'ngd_time'   => 'en' === $lang ? strtr( $time, array( 'Matinée' => 'Morning', 'Nuit' => 'Night', 'Soirée' => 'Evening', 'Matin' => 'Morning', 'Journée' => 'All day', 'Après-midi' => 'Afternoon', '9h00' => '9:00 am', '19h00' => '7:00 pm', '6h00' => '6:00 am', '7h00 – 12h30' => '7:00 am – 12:30 pm', '7h00' => '7:00 am', '15h00' => '3:00 pm' ) ) : $time,
				'ngd_place'  => 'fr' === $lang ? $pfr : $pen,
				'ngd_access' => 'fr' === $lang ? $afr : $aen,
			)
		);
		wp_set_object_terms( $ids[ $lang ], array( $ACT[ $act ][ $lang ] ), 'ngondo_activity' );
		if ( ! empty( $ev_imgs[ $slug ] ) ) {
			set_post_thumbnail( $ids[ $lang ], $ev_imgs[ $slug ] );
		}
	}
	ngdi_link( $ids );
	$EVIDS[ $slug ] = $ids;
}
/* Anciennes fiches génériques remplacées par les étapes réellement documentées. */
foreach ( array( 'caravane-deido', 'caravane-akwa', 'caravane-bell', 'carnaval-2026' ) as $old ) {
	foreach ( array( 'fr', 'en' ) as $lang ) {
		$f = get_posts( array( 'post_type' => 'ngondo_event', 'post_status' => 'any', 'meta_key' => 'ngd_key', 'meta_value' => "event:$old:$lang", 'numberposts' => 1, 'fields' => 'ids', 'lang' => '' ) );
		if ( $f ) {
			wp_delete_post( $f[0], true );
		}
	}
}
/* Cantons concernés par chaque événement. */
$EV_CANTONS = array(
	'wouri-bwele'        => array( 'wouri-bwele' ),
	'caravane-bodiman'   => array( 'bodiman' ),
	'caravane-bonambela' => array( 'bonambela' ),
	'concours-ndole'     => array( 'deido', 'bakoko-wouri', 'malimba', 'bele-bele', 'bonambela', 'bassa' ),
	'election-miss'      => array( 'deido' ),
);
$EV_CANTONS = array_merge( $EV_CANTONS, ngdm_event_cantons(), ngdmi_event_cantons() );
foreach ( $EVIDS as $slug => $ids ) {
	$links = array();
	foreach ( isset( $EV_CANTONS[ $slug ] ) ? $EV_CANTONS[ $slug ] : array() as $cs ) {
		if ( ! empty( $canton_ids[ $cs ]['fr'] ) ) {
			$links[] = $canton_ids[ $cs ]['fr'];
		}
	}
	foreach ( $ids as $id ) {
		delete_post_meta( $id, 'ngd_canton_link' );
		foreach ( $links as $l ) {
			add_post_meta( $id, 'ngd_canton_link', $l );
		}
	}
}

/* ------------------------------------------------------------------ */
/* Articles                                                            */
/* ------------------------------------------------------------------ */
WP_CLI::log( 'Articles…' );
$A = $D['article'];
$posts = array(
	array(
		'mbam', '2026-06-24 12:00', 'diplomatie', $mbam ? $mbam[0] : 0,
		array( $A['fr']['hero']['title'], $A['en']['hero']['title'] ),
		array( $A['fr']['lead'], $A['en']['lead'] ),
		array(
			$A['fr']['content'] . "\n\n<h2>La rencontre en photos</h2>\n\n" . ngdi_gallery( $mbam, 3 ),
			$A['en']['content'] . "\n\n<h2>The meeting in pictures</h2>\n\n" . ngdi_gallery( $mbam, 3 ),
		),
		array( 'tradition-vivre-ensemble-ngondo-recoit-autorite-traditionnelle-mbam', 'tradition-coexistence-ngondo-welcomes-mbam-traditional-authority' ),
	),
	array(
		'fne', '2026-06-24 10:00', 'partenariat', $mbam ? $mbam[2] : 0,
		array( 'Le NGONDO et le FNE signent une convention de partenariat', 'The NGONDO and the FNE sign a partnership agreement' ),
		array( 'Le Fonds National de l\'Emploi et le NGONDO ont signé une convention visant à orienter les jeunes Sawa vers l\'emploi et l\'entrepreneuriat lors des caravanes culturelles 2026.', 'The National Employment Fund and the NGONDO have signed an agreement to guide young Sawa people towards employment and entrepreneurship during the 2026 cultural caravans.' ),
		array(
			'<p>Le Fonds National de l\'Emploi (FNE) et le NGONDO ont signé une convention de partenariat au Palais de la Culture Sawa, à Douala. Elle vise à orienter les jeunes Sawa vers l\'emploi et l\'entrepreneuriat à l\'occasion des caravanes culturelles 2026.</p><p>La rencontre du 24 juin 2026 avec S.M. Camille Moute à Bidias, Directeur Général du FNE, s\'inscrit dans la continuité de ce partenariat.</p>',
			'<p>The National Employment Fund (FNE) and the NGONDO signed a partnership agreement at the Sawa Palace of Culture in Douala. It aims to guide young Sawa people towards employment and entrepreneurship during the 2026 cultural caravans.</p><p>The meeting of 24 June 2026 with H.M. Camille Moute à Bidias, Director General of the FNE, continues this partnership.</p>',
		),
		array( 'ngondo-fne-convention-partenariat', 'ngondo-fne-partnership-agreement' ),
	),
	array(
		'wouri-bwele', '2026-06-28 18:00', 'caravanes', $caravane ? $caravane[5] : 0,
		array( 'Canton Wouri Bwélé : retour aux sources par le fleuve', 'Wouri Bwélé Canton: a return to the roots by the river' ),
		array( 'La caravane du NGONDO a fait une escale mémorable dans le Canton Wouri Bwélé. Accueil par S.M. Alexandre Martin Edimo, compétitions sportives et parade des anciennes Miss autour de l\'appel à l\'éveil.', 'The NGONDO caravan made a memorable stop in Wouri Bwélé Canton. Welcome by H.M. Alexandre Martin Edimo, sports competitions and a parade of former Misses around the call for awakening.' ),
		array(
			'<p>Le dimanche 28 juin 2026, après le canton Bodiman au début du mois, la caravane du NGONDO a fait escale dans le Canton Wouri Bwélé, dans le Nkam. Conduite par S.M. Gaston Mbodi Épée, président du NGONDO, la délégation a été accueillie à son débarquement par S.M. Alexandre Martin Edimo, Chef supérieur du canton, aux côtés de S.M. Narcisse Mouelle Kombi, chef du village Bona\'Anja-Siga Bonjo et ministre des Sports et de l\'Éducation physique.</p><p>Compétitions sportives et parades culturelles ont animé la journée ; la parade des anciennes Miss du canton a ouvert les festivités. Le message de l\'étape : l\'appel à l\'éveil — « Epeñe » — et à l\'unité du peuple de l\'eau.</p><p class="ngd-sources">Source : <a href="https://cameroon-tribune.cm/article.html/78307/fr.html/wouri-bwele-appel-l-eveil" target="_blank" rel="noopener">Cameroon Tribune, 2 juillet 2026</a>.</p><h2>La caravane en images</h2>' . ngdi_gallery( array_slice( $caravane, 0, 12 ), 3 ),
			'<p>On Sunday 28 June 2026, after Bodiman canton earlier in the month, the NGONDO caravan stopped in Wouri Bwélé Canton, in the Nkam. Led by H.M. Gaston Mbodi Épée, president of the NGONDO, the delegation was welcomed on landing by H.M. Alexandre Martin Edimo, Superior Chief of the canton, alongside H.M. Narcisse Mouelle Kombi, chief of Bona\'Anja-Siga Bonjo village and Minister of Sports and Physical Education.</p><p>Sports competitions and cultural parades filled the day; a parade of the canton\'s former Misses opened the festivities. The message of the stop: a call for awakening — “Epeñe” — and for the unity of the people of the water.</p><p class="ngd-sources">Source: <a href="https://cameroon-tribune.cm/article.html/78307/fr.html/wouri-bwele-appel-l-eveil" target="_blank" rel="noopener">Cameroon Tribune, 2 July 2026</a>.</p><h2>The caravan in pictures</h2>' . ngdi_gallery( array_slice( $caravane, 0, 12 ), 3 ),
		),
		array( 'canton-wouri-bwele-retour-aux-sources-par-le-fleuve', 'wouri-bwele-canton-return-to-the-roots-by-the-river' ),
	),
	array(
		'theme-2026', '2026-04-28 12:00', 'institution', $IMG['pres'],
		array( 'Thème officiel 2026 : « Epeñe », l\'éveil', 'Official 2026 theme: “Epeñe”, awakening' ),
		array( 'Révélé le 28 avril 2026 au Palais de la Culture Sawa, le thème « Epeñe » appelle le peuple Sawa à la vigilance, à l\'anticipation et à l\'unité.', 'Unveiled on 28 April 2026 at the Sawa Palace of Culture, the theme “Epeñe” calls on the Sawa people to be vigilant, to anticipate and to stay united.' ),
		array(
			'<p>Le thème de l\'édition 2026 du NGONDO est « Epeñe », qui signifie « l\'éveil ». Il a été révélé le 28 avril 2026 au Palais de la Culture Sawa, à Douala, lors d\'une conférence de presse présidée par S.M. Gaston Mbodi Épée, Chef supérieur du Canton Bassa du Wouri et président en exercice du NGONDO. Le message a été restitué par le conseiller Pamphile Yobè, à l\'issue du culte des oracles de l\'eau de décembre 2025.</p><h2>Être éveillé : vigilance et anticipation</h2><p>Être éveillé, c\'est être vigilant, lucide, anticiper les changements et refuser la passivité. Le message des ancêtres annonce des turbulences mais aussi des opportunités, et répète un appel central : la vigilance.</p><p>Le Président Exécutif résume cet appel en trois engagements : développer une conscience collective face aux défis d\'aujourd\'hui, préserver et transmettre l\'héritage culturel Sawa, consolider l\'unité communautaire.</p><h2>Quatre piliers</h2><ul><li><strong>Jangwa</strong> : alerte, anticipation, agilité</li><li><strong>Ijango</strong> : réactivité, diligence</li><li><strong>Makwassi</strong> : punch, esprit d\'entreprise</li><li><strong>Diwedi</strong> : créativité, audace, compétence</li></ul><p class="ngd-sources">Sources : <a href="http://www.cameroon-tribune.cm/article.html/76374/fr.html/ngondo-2026-le-theme-connu" target="_blank" rel="noopener">Cameroon Tribune</a>, <a href="https://www.bekwali.com/post/ngondo-2026-epe%C3%B1e-l-appel-puissant-des-anc%C3%AAtres-pour-un-peuple-en-%C3%A9veil" target="_blank" rel="noopener">Bekwali</a>.</p>',
			'<p>The theme of the 2026 edition of the NGONDO is “Epeñe”, meaning “awakening”. It was unveiled on 28 April 2026 at the Sawa Palace of Culture in Douala, at a press conference chaired by H.M. Gaston Mbodi Épée, Superior Chief of Bassa du Wouri Canton and acting president of the NGONDO. The message was delivered by adviser Pamphile Yobè, following the December 2025 cult of the water oracles.</p><h2>Being awake: vigilance and anticipation</h2><p>To be awake is to be vigilant and clear-sighted, to anticipate change and refuse passivity. The ancestors\' message foresees turbulence but also opportunity, and repeats one central call: vigilance.</p><p>The Executive President sums up this call in three commitments: building collective awareness of today\'s challenges, preserving and passing on Sawa cultural heritage, and strengthening community unity.</p><h2>Four pillars</h2><ul><li><strong>Jangwa</strong>: alertness, anticipation, agility</li><li><strong>Ijango</strong>: responsiveness, diligence</li><li><strong>Makwassi</strong>: drive, entrepreneurship</li><li><strong>Diwedi</strong>: creativity, boldness, skill</li></ul><p class="ngd-sources">Sources: <a href="http://www.cameroon-tribune.cm/article.html/76374/fr.html/ngondo-2026-le-theme-connu" target="_blank" rel="noopener">Cameroon Tribune</a>, <a href="https://www.bekwali.com/post/ngondo-2026-epe%C3%B1e-l-appel-puissant-des-anc%C3%AAtres-pour-un-peuple-en-%C3%A9veil" target="_blank" rel="noopener">Bekwali</a>.</p>',
		),
		array( 'theme-officiel-2026-epene-eveil', 'official-2026-theme-epene-awakening' ),
	),
	array(
		'kalata-2025', '2025-12-01 09:00', 'culture', $IMG['kalata'],
		array( 'Kalat\'a NGONDO 2025 : le magazine célèbre l\'inscription UNESCO', 'Kalat\'a NGONDO 2025: the magazine celebrates the UNESCO inscription' ),
		array( 'La revue officielle du NGONDO consacre son numéro de décembre 2025 à l\'inscription du NGONDO au patrimoine culturel immatériel de l\'humanité.', 'The official NGONDO magazine devotes its December 2025 issue to the NGONDO\'s inscription on the list of the intangible cultural heritage of humanity.' ),
		array(
			'<p>Kalat\'a NGONDO, la revue officielle du NGONDO, consacre son numéro de décembre 2025 à l\'inscription du NGONDO au patrimoine culturel immatériel de l\'humanité.</p>' . ngdi_gallery( array_slice( $kalata, 0, 6 ), 3 ),
			'<p>Kalat\'a NGONDO, the official NGONDO magazine, devotes its December 2025 issue to the NGONDO\'s inscription on the list of the intangible cultural heritage of humanity.</p>' . ngdi_gallery( array_slice( $kalata, 0, 6 ), 3 ),
		),
		array( 'kalata-ngondo-2025-inscription-unesco', 'kalata-ngondo-2025-unesco-inscription' ),
	),
	array(
		'palais-2024', '2024-12-14 12:00', 'institution', $IMG['foule'],
		array( 'Inauguration du Palais de la Culture Sawa, nouveau siège du NGONDO', 'Inauguration of the Sawa Palace of Culture, the NGONDO\'s new headquarters' ),
		array( 'Le NGONDO prend possession de son nouveau siège au Palais de la Culture Sawa, inauguré sous l\'égide du Président de la République le 14 décembre 2024.', 'The NGONDO takes up its new headquarters at the Sawa Palace of Culture, inaugurated under the patronage of the President of the Republic on 14 December 2024.' ),
		array(
			'<p>Le NGONDO a pris possession de son nouveau siège au Palais de la Culture Sawa, à Douala, inauguré sous l\'égide du Président de la République le 14 décembre 2024.</p>',
			'<p>The NGONDO has taken up its new headquarters at the Sawa Palace of Culture in Douala, inaugurated under the patronage of the President of the Republic on 14 December 2024.</p>',
		),
		array( 'inauguration-palais-culture-sawa-siege-ngondo', 'inauguration-sawa-palace-of-culture-ngondo-headquarters' ),
	),
	array(
		'mangando-2024', '2024-12-01 09:00', 'culture', $IMG['danses'],
		array( 'Le Mangando et le Carnaval du NGONDO : deux innovations majeures', 'The Mangando and the NGONDO Carnival: two major innovations' ),
		array( 'L\'édition 2024 a intégré deux nouvelles attractions : le Carnaval du NGONDO, parade dans les rues de Douala, et le Mangando, troupe de danses professionnelles.', 'The 2024 edition introduced two new attractions: the NGONDO Carnival, a parade through the streets of Douala, and the Mangando, a professional dance troupe.' ),
		array(
			'<p>L\'édition 2024 du NGONDO a intégré deux nouvelles attractions : le Carnaval du NGONDO, une parade dans les rues de Douala, et le Mangando, une troupe de danses professionnelles.</p>',
			'<p>The 2024 edition of the NGONDO introduced two new attractions: the NGONDO Carnival, a parade through the streets of Douala, and the Mangando, a professional dance troupe.</p>',
		),
		array( 'mangando-carnaval-ngondo-innovations', 'mangando-ngondo-carnival-innovations' ),
	),
);
if ( $official ) {
	$posts[] = array(
		'galerie-2026', '2026-12-07 07:00:00', 'culture', $IMG['hero'],
		array( 'NGONDO 2026 : la galerie photo officielle', 'NGONDO 2026: the official photo gallery' ),
		array( 'Rituels, chefs traditionnels, pirogues sur le Wouri et carnaval : retrouvez les photos officielles du NGONDO 2026.', 'Rituals, traditional chiefs, canoes on the Wouri and the carnival: discover the official photos of NGONDO 2026.' ),
		array(
			'<p>Le NGONDO publie sa galerie photo officielle de l\'édition 2026, placée sous le thème « Epeñe », l\'éveil. Rituels, chefs traditionnels des cantons Sawa, pirogues sur le Wouri et carnaval dans les rues de Douala : revivez l\'édition en images.</p>' . ngdi_gallery( $official, 3 ) . '<p class="ngd-notice">Les médias peuvent demander les photos en haute définition via l\'<a href="/espace-pro/">Espace Pro</a>. Merci de créditer « NGONDO ».</p>',
			'<p>The NGONDO publishes its official photo gallery of the 2026 edition, held under the theme “Epeñe”, awakening. Rituals, traditional chiefs of the Sawa cantons, canoes on the Wouri and the carnival in the streets of Douala: relive the edition in pictures.</p>' . ngdi_gallery( $official, 3 ) . '<p class="ngd-notice">Media can request high-resolution photos through the <a href="/en/professionals/">Professionals area</a>. Please credit “NGONDO”.</p>',
		),
		array( 'ngondo-2026-galerie-photo-officielle', 'ngondo-2026-official-photo-gallery' ),
	);
}
$posts[] = array(
	'apotheose-2026', '2026-12-07 08:00', 'communiques', $IMG['hero'],
	array( 'Apothéose du NGONDO 2026 : « Epeñe », le message des ancêtres pour 2027', 'NGONDO 2026 grand finale: “Epeñe”, the ancestors\' message for 2027' ),
	array( 'Dévoilé le dimanche 6 décembre 2026 sur les berges du Wouri, le message des oracles de l\'eau pour 2027 est « Epeñe », l\'éveil. Les ancêtres demandent qu\'il reste le thème du NGONDO en 2027.', 'Unveiled on Sunday 6 December 2026 on the banks of the Wouri, the water oracles\' message for 2027 is “Epeñe”, awakening. The ancestors ask that it remain the NGONDO theme in 2027.' ),
	array(
		'<p>Le message des ancêtres au peuple Sawa pour l\'année 2027 est « Epeñe », l\'éveil. Il a été dévoilé le dimanche 6 décembre 2026, lors de l\'apothéose du NGONDO sur les berges du Wouri, à Douala.</p><h2>Une consultation des oracles dans le recueillement</h2><p>Pour cette édition, le culte des oracles de l\'eau a été séparé des réjouissances populaires. La consultation s\'est tenue le samedi 5 décembre 2026 sur les berges du Wouri, avec les chefs traditionnels, les notables et les initiés ; le message a ensuite été partagé avec le peuple lors de l\'apothéose. La commission des rites et traditions, présidée par Pamphile Yobè, avait annoncé ce retour à la solennité pour mettre en avant les ancêtres, les divinités de l\'eau et le Créateur.</p><h2>« Epeñe » reconduit pour 2027</h2><p>Pour S.M. Gaston Mbodi Épée, Chef supérieur du Canton Bassa et président en exercice du NGONDO, « Epeñe » a été bien reçu par le peuple ; l\'éveil n\'est pas une fin mais une exigence permanente. Les ancêtres ont demandé qu\'« Epeñe » demeure le thème du NGONDO en 2027, année qui devra en être la traduction complète dans le quotidien des Sawa.</p><h2>Les personnalités présentes</h2><p>La cérémonie s\'est déroulée en présence du ministre des Sports et de l\'Éducation physique, Narcisse Mouelle Kombi, du gouverneur de la région du Littoral, Samuel Dieudonné Ivaha Diboua, du préfet du Wouri, Sylyac Marie Mvogo, de la vice-présidente du Sénat, Armande Din Bell, des chefs traditionnels Sawa, de chefs de mission diplomatique, d\'élus locaux et de nombreux fils et filles Sawa.</p><h2>L\'édition en images</h2>' . ngdi_gallery( array_slice( $official, 0, 12 ), 3 ) . '<p><a href="/mediatheque/">Voir toute la galerie officielle</a></p><p class="ngd-sources">Sources : <a href="http://www.cameroon-tribune.cm/article.html/83319/fr.html/ngondo-2026-lepene" target="_blank" rel="noopener">Cameroon Tribune, 7 décembre 2026</a> ; <a href="http://www.cameroon-tribune.cm/article.html/82905/fr.html/ngondo-2026-parole" target="_blank" rel="noopener">Cameroon Tribune</a>.</p>',
		'<p>The ancestors\' message to the Sawa people for 2027 is “Epeñe”, awakening. It was unveiled on Sunday 6 December 2026, at the NGONDO grand finale on the banks of the Wouri in Douala.</p><h2>A consultation of the oracles in recollection</h2><p>For this edition, the cult of the water oracles was held separately from the popular festivities. The consultation took place on Saturday 5 December 2026 on the banks of the Wouri, with traditional chiefs, notables and initiates; the message was then shared with the people at the grand finale. The rites and traditions commission, chaired by Pamphile Yobè, had announced this return to solemnity to honour the ancestors, the water divinities and the Creator.</p><h2>“Epeñe” renewed for 2027</h2><p>For H.M. Gaston Mbodi Épée, Superior Chief of Bassa Canton and acting president of the NGONDO, “Epeñe” was well received by the people; awakening is not an end but a permanent requirement. The ancestors asked that “Epeñe” remain the NGONDO theme in 2027, a year that should see it fully applied in the daily life of the Sawa.</p><h2>Dignitaries present</h2><p>The ceremony was attended by the Minister of Sports and Physical Education, Narcisse Mouelle Kombi, the Governor of the Littoral Region, Samuel Dieudonné Ivaha Diboua, the Prefect of Wouri, Sylyac Marie Mvogo, the Vice-President of the Senate, Armande Din Bell, Sawa traditional chiefs, heads of diplomatic missions, local elected officials and many Sawa sons and daughters.</p><h2>The edition in pictures</h2>' . ngdi_gallery( array_slice( $official, 0, 12 ), 3 ) . '<p><a href="/en/media-library/">See the full official gallery</a></p><p class="ngd-sources">Sources: <a href="http://www.cameroon-tribune.cm/article.html/83319/fr.html/ngondo-2026-lepene" target="_blank" rel="noopener">Cameroon Tribune, 7 December 2026</a>; <a href="http://www.cameroon-tribune.cm/article.html/82905/fr.html/ngondo-2026-parole" target="_blank" rel="noopener">Cameroon Tribune</a>.</p>',
	),
	array( 'apotheose-ngondo-2026-epene-message-ancetres-2027', 'ngondo-2026-grand-finale-epene-ancestors-message-2027' ),
);
$posts[] = array(
	'miss-2026', '2026-12-05 21:00', 'culture', ngdmi_images()['sacre-miss-ngondo-2026'],
	array( 'Lafortune Jeny Moundiki Peh, du canton Deïdo, sacrée Miss Ngondo 2026', 'Lafortune Jeny Moundiki Peh of Deïdo canton crowned Miss Ngondo 2026' ),
	array( 'Cinq candidates de cinq cantons, porteuses d\'un message contre les violences faites aux femmes, se sont disputé la couronne. La représentante du canton Deïdo l\'emporte.', 'Five candidates from five cantons, carrying a message against violence towards women, competed for the crown. The Deïdo canton representative won.' ),
	array(
		'<p>Lafortune Jeny Moundiki Peh, représentante du canton Deïdo, a été sacrée Miss Ngondo 2026. L\'élection s\'est tenue au complexe Camtel de Bépanda, à Douala, à la veille de l\'apothéose.</p><p>Cinq candidates, représentant cinq cantons, se sont disputé la couronne tout en portant un message de sensibilisation contre les violences faites aux femmes. Classée quatrième en demi-finale, la nouvelle Miss a salué une édition « l\'une des plus rudes » et rendu hommage à ses concurrentes.</p><h2>Compétitions et foire</h2><p>Sur les aires de compétition, le tir à la corde et la lutte traditionnelle ont rythmé les confrontations entre cantons : Bakoko-Wouri et Malimba-Edéa se sont qualifiés pour la finale du tir à la corde. Expositions d\'objets d\'art, savoir-faire ancestraux et stands culinaires complétaient le programme.</p><p class="ngd-sources">Source : <a href="https://africa24tv.com/cameroun-lafortune-moundiki-peh-miss-ngondo-2026/" target="_blank" rel="noopener">Africa24, 5 décembre 2026</a>.</p>',
		'<p>Lafortune Jeny Moundiki Peh, representing Deïdo canton, was crowned Miss Ngondo 2026. The election was held at the Camtel complex in Bépanda, Douala, on the eve of the grand finale.</p><p>Five candidates representing five cantons competed for the crown while carrying an awareness message against violence towards women. Ranked fourth in the semi-final, the new Miss described this edition as “one of the toughest” and paid tribute to her fellow candidates.</p><h2>Competitions and fair</h2><p>On the competition grounds, tug-of-war and traditional wrestling set the pace between cantons: Bakoko-Wouri and Malimba-Edéa qualified for the tug-of-war final. Art exhibitions, ancestral know-how and food stalls completed the programme.</p><p class="ngd-sources">Source: <a href="https://africa24tv.com/cameroun-lafortune-moundiki-peh-miss-ngondo-2026/" target="_blank" rel="noopener">Africa24, 5 December 2026</a>.</p>',
	),
	array( 'lafortune-jeny-moundiki-peh-deido-miss-ngondo-2026', 'lafortune-jeny-moundiki-peh-deido-miss-ngondo-2026-en' ),
);
$cthumb = function ( $slug ) use ( $canton_ids ) {
	return ! empty( $canton_ids[ $slug ]['fr'] ) ? (int) get_post_thumbnail_id( $canton_ids[ $slug ]['fr'] ) : 0;
};
$posts[] = array(
	'bodiman-2026', '2026-06-09 11:00', 'caravanes', $cthumb( 'bodiman' ),
	array( 'Caravane du NGONDO : l\'appel de Bodiman', 'NGONDO caravan: the call of Bodiman' ),
	array( 'Le 6 juin 2026, la caravane est arrivée par le fleuve Nkam à Bwamba, dans le canton Bodiman, deuxième étape de la tournée après le canton Élong.', 'On 6 June 2026 the caravan arrived by the Nkam river at Bwamba, in Bodiman canton, the second stop of the tour after Élong canton.' ),
	array(
		'<p>Les pistes étant impraticables, c\'est par le fleuve Nkam que la caravane du NGONDO a rejoint Bwamba, dans le canton Bodiman, le samedi 6 juin 2026. Cette escale chez les fils de « Dima » était la deuxième de la tournée 2026, après l\'ouverture dans le canton Élong (département du Moungo) en mai.</p><p>Le président en exercice du NGONDO, S.M. Gaston Mbodi Épée, conduisait la délégation, avec les Chefs supérieurs des cantons Bonambela, Bakoko du Wouri et Wouri Bwélé. Ils ont été reçus par S.M. Ngalle Édouard Jean Walther, Chef supérieur du canton Bodiman, et ses chefs de village. Le message porté : un appel à l\'éveil du peuple Sawa, en écho au thème « Epeñe ».</p><p class="ngd-sources">Source : <a href="http://www.cameroon-tribune.cm/article.html/77473/fr.html/caravane-du-ngondo-lappel-de-bodiman" target="_blank" rel="noopener">Cameroon Tribune, 9 juin 2026</a>.</p>',
		'<p>With the roads impassable, the NGONDO caravan reached Bwamba, in Bodiman canton, by the Nkam river on Saturday 6 June 2026. This stop among the sons of “Dima” was the second of the 2026 tour, after the opening in Élong canton (Moungo division) in May.</p><p>The acting president of the NGONDO, H.M. Gaston Mbodi Épée, led the delegation together with the Superior Chiefs of Bonambela, Bakoko du Wouri and Wouri Bwélé cantons. They were received by H.M. Ngalle Édouard Jean Walther, Superior Chief of Bodiman canton, and his village chiefs. The message: a call for the awakening of the Sawa people, echoing the “Epeñe” theme.</p><p class="ngd-sources">Source: <a href="http://www.cameroon-tribune.cm/article.html/77473/fr.html/caravane-du-ngondo-lappel-de-bodiman" target="_blank" rel="noopener">Cameroon Tribune, 9 June 2026</a>.</p>',
	),
	array( 'caravane-ngondo-appel-de-bodiman', 'ngondo-caravan-call-of-bodiman' ),
);
$posts[] = array(
	'bonambela-2026', '2026-11-02 11:00', 'caravanes', $cthumb( 'bonambela' ),
	array( 'Bonambela célèbre le patrimoine Sawa avec la caravane du NGONDO', 'Bonambela celebrates Sawa heritage with the NGONDO caravan' ),
	array( 'Le 1er novembre 2026 à Bonamoussadi, la caravane a fait étape dans le canton Bonambela (Akwa), pour la première sortie officielle de S.M. Dr Louis Din Dika Akwa IV.', 'On 1 November 2026 in Bonamoussadi, the caravan stopped in Bonambela (Akwa) canton, for the first official outing of H.M. Dr Louis Din Dika Akwa IV.' ),
	array(
		'<p>Le dimanche 1er novembre 2026, la caravane culturelle du NGONDO 2026 s\'est arrêtée à Bonamoussadi, dans le canton Bonambela, au lycée bilingue d\'Akwa-Nord. La journée, placée sous le thème « Epeñe — L\'Éveil », a aussi marqué la première sortie officielle de S.M. Dr Louis Din Dika Akwa IV depuis son intronisation le 10 octobre 2026.</p><p>Après le mot de bienvenue de S.M. Edube, chef du village Bonamouang, le président du NGONDO, S.M. Gaston Mbodi Épée, a rappelé l\'importance de préserver les traditions ancestrales et l\'unité des communautés Sawa. Au programme : sketches, contes, chorales et danses traditionnelles, avec les groupes Ndome, Ndame et Ngando, puis un temps consacré à la portée traditionnelle et spirituelle du NGONDO.</p><p class="ngd-sources">Source : <a href="https://www.cameroon-tribune.cm/article.html/82396/fr.html/details_2" target="_blank" rel="noopener">Cameroon Tribune, 6 novembre 2026</a>.</p>',
		'<p>On Sunday 1 November 2026, the NGONDO 2026 cultural caravan stopped at Bonamoussadi, in Bonambela canton, at the Government Bilingual High School Akwa-Nord. The day, held under the theme “Epeñe — Awakening”, was also the first official outing of H.M. Dr Louis Din Dika Akwa IV since his enthronement on 10 October 2026.</p><p>After a welcome from H.M. Edube, chief of Bonamouang village, the president of the NGONDO, H.M. Gaston Mbodi Épée, stressed the importance of preserving ancestral traditions and the unity of Sawa communities. On the programme: sketches, storytelling, choirs and traditional dances by the Ndome, Ndame and Ngando groups, followed by a session on the traditional and spiritual meaning of the NGONDO.</p><p class="ngd-sources">Source: <a href="https://www.cameroon-tribune.cm/article.html/82396/fr.html/details_2" target="_blank" rel="noopener">Cameroon Tribune, 6 November 2026</a>.</p>',
	),
	array( 'bonambela-celebre-patrimoine-sawa-caravane-ngondo', 'bonambela-celebrates-sawa-heritage-ngondo-caravan' ),
);
$posts[] = array(
	'ndole-2026', '2026-11-27 10:00', 'culture', $IMG['foule'],
	array( 'NGONDO 2026 : six cantons en compétition autour du ndolè', 'NGONDO 2026: six cantons compete around ndolè' ),
	array( 'Le 26 novembre 2026, la salle des fêtes d\'Akwa a accueilli un concours d\'art culinaire consacré au Ndol\'a Sawa, organisé par le département des femmes du NGONDO.', 'On 26 November 2026, the Akwa festival hall hosted a culinary contest devoted to the Sawa ndolè, organised by the NGONDO women\'s department.' ),
	array(
		'<p>En avant-goût de l\'édition 2026, le NGONDO a consacré le jeudi 26 novembre un concours d\'art culinaire au ndolè, mets emblématique du peuple Sawa. L\'esplanade de la salle des fêtes d\'Akwa s\'est transformée en grande cuisine à ciel ouvert, autour du partage et de la transmission des savoir-faire.</p><p>Six cantons étaient en lice : Deïdo, Bakoko du Wouri, Malimba, Bèlè Bèlè, Bonambela et Bassa. Chacun avait d\'abord organisé une sélection interne avant d\'inscrire ses représentantes auprès du département des femmes du NGONDO. Les candidates ont cuisiné au feu de bois, comme le veut la tradition.</p><p class="ngd-sources">Source : <a href="http://www.cameroon-tribune.cm/article.html/83155/fr.html/ngondo-2026-le-ndole-comme-avant-gout" target="_blank" rel="noopener">Cameroon Tribune, 2 décembre 2026</a>.</p>',
		'<p>As a foretaste of the 2026 edition, the NGONDO devoted a culinary contest on Thursday 26 November to ndolè, the emblematic dish of the Sawa people. The esplanade of the Akwa festival hall became a great open-air kitchen, celebrating sharing and the passing-on of know-how.</p><p>Six cantons competed: Deïdo, Bakoko du Wouri, Malimba, Bèlè Bèlè, Bonambela and Bassa. Each had first held an internal selection before registering its representatives with the NGONDO women\'s department. The contestants cooked over a wood fire, as tradition requires.</p><p class="ngd-sources">Source: <a href="http://www.cameroon-tribune.cm/article.html/83155/fr.html/ngondo-2026-le-ndole-comme-avant-gout" target="_blank" rel="noopener">Cameroon Tribune, 2 December 2026</a>.</p>',
	),
	array( 'ngondo-2026-six-cantons-concours-ndole', 'ngondo-2026-six-cantons-ndole-contest' ),
);
/* Liens article → cantons / événement. */
$POST_LINKS = array(
	'wouri-bwele'    => array( array( 'wouri-bwele' ), 'wouri-bwele' ),
	'bodiman-2026'   => array( array( 'bodiman', 'bonambela', 'bakoko-wouri', 'wouri-bwele', 'elong' ), 'caravane-bodiman' ),
	'bonambela-2026' => array( array( 'bonambela', 'bassa' ), 'caravane-bonambela' ),
	'ndole-2026'     => array( array( 'deido', 'bakoko-wouri', 'malimba', 'bele-bele', 'bonambela', 'bassa' ), 'concours-ndole' ),
	'miss-2026'      => array( array( 'deido' ), 'election-miss' ),
	'apotheose-2026' => array( array( 'bassa' ), 'apotheose' ),
	'theme-2026'     => array( array( 'bassa', 'bele-bele' ), '' ),
	'galerie-2026'   => array( array(), 'apotheose' ),
);
$posts      = array_merge( $posts, ngdm_posts() );
$POST_LINKS = array_merge( $POST_LINKS, ngdm_post_links() );
$posts_ids = array();
$GALPOST = array( 'fr' => 0, 'en' => 0 );
$APOPOST = array( 'fr' => 0, 'en' => 0 );
foreach ( $posts as $p ) {
	list( $key, $date, $cat, $thumb, $titles, $excerpts, $contents, $slugs ) = $p;
	$ids = array();
	foreach ( array( 0 => 'fr', 1 => 'en' ) as $i => $lang ) {
		$ids[ $lang ] = ngdi_upsert(
			"post:$key:$lang",
			'post',
			$lang,
			array(
				'post_title'    => $titles[ $i ],
				'post_name'     => $slugs[ $i ],
				'post_excerpt'  => $excerpts[ $i ],
				'post_content'  => $contents[ $i ],
				'post_date'     => $date,
				'post_category' => array( $CATS[ $cat ][ $lang ] ),
			)
		);
		if ( $thumb ) {
			set_post_thumbnail( $ids[ $lang ], $thumb );
		}
	}
	ngdi_link( $ids );
	$posts_ids[ $key ] = $ids;
	if ( isset( $POST_LINKS[ $key ] ) ) {
		foreach ( $ids as $id ) {
			delete_post_meta( $id, 'ngd_canton_link' );
			foreach ( $POST_LINKS[ $key ][0] as $cs ) {
				if ( ! empty( $canton_ids[ $cs ]['fr'] ) ) {
					add_post_meta( $id, 'ngd_canton_link', $canton_ids[ $cs ]['fr'] );
				}
			}
			$ev = $POST_LINKS[ $key ][1];
			if ( $ev && ! empty( $EVIDS[ $ev ]['fr'] ) ) {
				update_post_meta( $id, 'ngd_event_link', $EVIDS[ $ev ]['fr'] );
			}
		}
	}
	if ( 'galerie-2026' === $key ) {
		$GALPOST = $ids;
	}
	if ( 'apotheose-2026' === $key ) {
		$APOPOST = $ids;
	}
}

ngdmi_apply_media( array( 'OFF' => $OFF, 'caravane' => $caravane, 'IMG' => $IMG, 'canton_ids' => $canton_ids, 'posts_ids' => $posts_ids, 'EVIDS' => $EVIDS ) );

/* ------------------------------------------------------------------ */
/* Pages                                                               */
/* ------------------------------------------------------------------ */
WP_CLI::log( 'Pages…' );
$AP = $D['pages']['apropos'];
$webmaster_mail  = 'jbebong@live.com';
$webmaster_phone = '';
$public_mail     = 'info@ngondo-officiel.cm';

$bureau_fr = '<ul class="ngd-bureau"><li><strong>S.M. Mbodi Épée Gaston</strong>Président · Canton Bassa du Wouri</li><li><strong>S.M. Nabil Songue Madiba</strong>1er Vice-Président · Canton Bakoko Wouri</li><li><strong>S.M. Essawe Njocke Maurice</strong>2e Vice-Président · Canton Bakoko-Moungo</li><li><strong>Gobina Priso Charles</strong>Conseiller</li><li><strong>Ngando Motassi Jean Pierre</strong>Trésorier adjoint</li></ul>';
$bureau_en = '<ul class="ngd-bureau"><li><strong>H.M. Mbodi Épée Gaston</strong>President · Bassa du Wouri Canton</li><li><strong>H.M. Nabil Songue Madiba</strong>1st Vice-President · Bakoko Wouri Canton</li><li><strong>H.M. Essawe Njocke Maurice</strong>2nd Vice-President · Bakoko-Moungo Canton</li><li><strong>Gobina Priso Charles</strong>Adviser</li><li><strong>Ngando Motassi Jean Pierre</strong>Deputy Treasurer</li></ul>';

$cantons_url_fr = get_post_type_archive_link( 'ngondo_canton' );

$pages = array(
	'accueil'          => array( array( 'Accueil', 'Home' ), array( 'accueil', 'home' ), array( '', '' ), array( '', '' ), 0 ),
	'actualites'       => array( array( 'Actualités', 'News' ), array( 'actualites', 'news' ), array( '', '' ), array( '', '' ), 0 ),
	'le-ngondo'        => array(
		array( 'Le NGONDO', 'The NGONDO' ),
		array( 'le-ngondo', 'the-ngondo' ),
		array( 'L\'assemblée annuelle du peuple Sawa, inscrite au patrimoine culturel immatériel de l\'humanité par l\'UNESCO.', 'The annual assembly of the Sawa people, inscribed on UNESCO\'s list of the intangible cultural heritage of humanity.' ),
		array(
			$AP['fr']['parts'][0] . "\n\n" . ( $AP['fr']['parts'][1] ?? '' ) . "\n\n<h2>Les instances du NGONDO</h2>\n\n<p>Le Bureau exécutif du NGONDO 2026 a été constitué lors de l'Assemblée générale du 7 mars 2026.</p>\n\n" . $bureau_fr . "\n\n<p><a href=\"/mot-du-president/\">Lire le mot du Président</a> · <a href=\"/cantons/\">Découvrir les 15 cantons</a></p>",
			$AP['en']['parts'][0] . "\n\n" . ( $AP['en']['parts'][1] ?? '' ) . "\n\n<h2>The NGONDO's governing bodies</h2>\n\n<p>The NGONDO 2026 Executive Bureau was constituted at the General Assembly of 7 March 2026.</p>\n\n" . $bureau_en . "\n\n<p><a href=\"/en/presidents-message/\">Read the President's message</a> · <a href=\"/en/cantons/\">Discover the 15 cantons</a></p>",
		),
		$IMG['foule'],
	),
	'mot-du-president' => array(
		array( 'L\'Anticipation et la Vigilance', 'Anticipation and Vigilance' ),
		array( 'mot-du-president', 'presidents-message' ),
		array( 'Le NGONDO 2026 nous invite à porter haut les valeurs qui ont forgé notre identité depuis des siècles.', 'NGONDO 2026 invites us to uphold the values that have shaped our identity for centuries.' ),
		array(
			'<p>Frères et Sœurs Sawa,</p><p>le NGONDO 2026 nous invite à porter haut les valeurs qui ont forgé notre identité depuis des siècles. Le thème de cette édition, l\'Anticipation et la Vigilance, n\'est pas un slogan : c\'est un appel à l\'action collective.</p><p>Développer une conscience collective face aux défis d\'aujourd\'hui, préserver et transmettre l\'héritage culturel Sawa aux générations montantes, consolider l\'unité communautaire : tels sont les engagements que nous prenons ensemble.</p><p>Que le fleuve Wouri continue de porter nos messages d\'espoir et de cohésion.</p><blockquote>Jajongwanele o Kotome.</blockquote><p><strong>S.M. Mbodi Épée Gaston</strong><br>Président Exécutif du NGONDO 2026 · Chef Supérieur du Canton Bassa</p>',
			'<p>Sawa Brothers and Sisters,</p><p>NGONDO 2026 invites us to uphold the values that have shaped our identity for centuries. The theme of this edition, Anticipation and Vigilance, is not a slogan: it is a call to collective action.</p><p>Building collective awareness of today\'s challenges, preserving and passing on Sawa cultural heritage to the younger generations, strengthening community unity: these are the commitments we make together.</p><p>May the Wouri river continue to carry our messages of hope and cohesion.</p><blockquote>Jajongwanele o Kotome.</blockquote><p><strong>H.M. Mbodi Épée Gaston</strong><br>Executive President of NGONDO 2026 · Superior Chief of Bassa Canton</p>',
		),
		$IMG['pres'],
	),
	'patrimoine'       => array(
		array( 'Patrimoine & rituels', 'Heritage & rituals' ),
		array( 'patrimoine', 'heritage' ),
		array( 'Rituels sacrés, traditions populaires et mémoire des cantons : le cœur du NGONDO.', 'Sacred rituals, popular traditions and the memory of the cantons: the heart of the NGONDO.' ),
		array(
			( $AP['fr']['parts'][2] ?? '' ) . "\n\n<h2>Les grandes traditions populaires</h2>\n\n<div class=\"ngd-boxes\"><div class=\"ngd-box\"><h3>Les caravanes culturelles</h3><p>Foires itinérantes dans les cantons Sawa : art culinaire (ndolé), musiques Ngos et Bolobo, artisanat, éliminatoires de lutte et présélections Miss Ngondo.</p></div><div class=\"ngd-box\"><h3>La lutte traditionnelle</h3><p>Les meilleurs lutteurs des cantons Sawa s'affrontent jusqu'aux finales, une compétition très prisée du public.</p></div><div class=\"ngd-box\"><h3>La course de pirogues</h3><p>Des pirogues géantes sculptées à la main, manœuvrées par des dizaines de pagayeurs au rythme des tambours : chaque canton défend ses couleurs sur le Wouri.</p></div><div class=\"ngd-box\"><h3>Miss Ngondo</h3><p>Un concours de beauté et d'éloquence qui couronne la jeune femme Sawa maîtrisant le mieux sa langue, sa culture et ses traditions.</p></div><div class=\"ngd-box\"><h3>Mangando et Carnaval</h3><p>Introduits en 2024 : la troupe de danses professionnelles Mangando et la parade du Carnaval du NGONDO dans les rues de Douala.</p></div></div>\n\n" . ( $AP['fr']['parts'][3] ?? '' ) . "\n\n<h2>Le patrimoine en images</h2>\n\n" . ngdi_gallery( $kalata, 4 ) . "\n\n<p><a href=\"/cantons/\">Découvrir les 15 cantons et leurs chefs</a></p>",
			( $AP['en']['parts'][2] ?? '' ) . "\n\n<h2>The great popular traditions</h2>\n\n<div class=\"ngd-boxes\"><div class=\"ngd-box\"><h3>Cultural caravans</h3><p>Travelling fairs in the Sawa cantons: culinary art (ndolé), Ngos and Bolobo music, crafts, wrestling qualifiers and Miss Ngondo pre-selections.</p></div><div class=\"ngd-box\"><h3>Traditional wrestling</h3><p>The best wrestlers from the Sawa cantons compete through to the finals, a crowd favourite.</p></div><div class=\"ngd-box\"><h3>The canoe race</h3><p>Giant hand-carved canoes paddled by dozens of rowers to the beat of drums: every canton defends its colours on the Wouri.</p></div><div class=\"ngd-box\"><h3>Miss Ngondo</h3><p>A beauty and eloquence contest crowning the young Sawa woman who best masters her language, culture and traditions.</p></div><div class=\"ngd-box\"><h3>Mangando and the Carnival</h3><p>Introduced in 2024: the Mangando professional dance troupe and the NGONDO Carnival parade through the streets of Douala.</p></div></div>\n\n" . ( $AP['en']['parts'][3] ?? '' ) . "\n\n<h2>Heritage in pictures</h2>\n\n" . ngdi_gallery( $kalata, 4 ) . "\n\n<p><a href=\"/en/cantons/\">Discover the 15 cantons and their chiefs</a></p>",
		),
		$IMG['jengu'],
	),
	'programme'        => array(
		array( 'Programme & activités', 'Programme & activities' ),
		array( 'programme', 'programme-en' ),
		array( 'Caravanes cantonales, veillées, finales des compétitions et grande apothéose sur les berges du Wouri.', 'Canton caravans, cultural evenings, competition finals and the grand finale on the banks of the Wouri.' ),
		array(
			'<p>Choisissez un jour dans le calendrier, puis filtrez par type d\'activité. Les horaires sont mis à jour ici en priorité : activez les notifications et abonnez-vous à la newsletter pour être prévenu de tout changement.</p>[ngondo_programme]',
			'<p>Pick a day in the calendar, then filter by type of activity. Times are updated here first: turn on notifications and subscribe to the newsletter to be told about any change.</p>[ngondo_programme]',
		),
		$IMG['pirogues'],
	),
	'miss-ngondo'      => array(
		array( 'Miss Ngondo', 'Miss Ngondo' ),
		array( 'miss-ngondo', 'miss-ngondo-en' ),
		array( 'Beauté, éloquence et maîtrise de la langue, de la culture et des traditions Sawa.', 'Beauty, eloquence and mastery of Sawa language, culture and traditions.' ),
		array(
			'<p>Miss Ngondo couronne chaque année la jeune femme Sawa qui maîtrise le mieux sa langue, sa culture et ses traditions. Les présélections ont lieu pendant les caravanes culturelles et l\'élection se tient lors des grandes veillées du NGONDO.</p>[ngondo_miss]<h2 id="presse">Revue de presse et vidéos</h2><p>Les médias ont couvert l\'élection ; les vidéos ci-dessous sont celles des chaînes citées, publiées sur YouTube.</p><ul class="ngd-press"><li><small>Africa 24 · 5 déc. 2026</small><a href="https://africa24tv.com/cameroun-lafortune-moundiki-peh-miss-ngondo-2026/" target="_blank" rel="noopener">Cameroun : Lafortune Moundiki Peh Miss Ngondo 2026</a><span>Reportage sur l\'élection et les festivités du NGONDO 2026.</span></li><li><small>Direct Info · 6 déc. 2026</small><a href="https://direct-info.net/cameroun-miss-ngondo-2026-lingenieure-lafortune-jeny-moundiki-peh-du-canton-deido-decroche-la-couronne/" target="_blank" rel="noopener">Miss Ngondo 2026 : l\'ingénieure Lafortune Jeny Moundiki Peh du canton Deïdo décroche la couronne</a><span>Portrait de la nouvelle Miss.</span></li><li><small>The Cameroonian · X</small><a href="https://x.com/TheCameroonianZ/status/2128763770428063874" target="_blank" rel="noopener">Moundiki Peh Lafortune du canton Deïdo sacrée Miss Ngondo 2026</a><span>Photos du sacre publiées sur X.</span></li></ul>[ngondo_videos tag="miss"]',
			'<p>Each year, Miss Ngondo crowns the young Sawa woman who best masters her language, culture and traditions. Pre-selections take place during the cultural caravans and the election is held during the NGONDO\'s grand evenings.</p>[ngondo_miss]<h2 id="presse">Press review and videos</h2><p>The media covered the election; the videos below come from the channels credited, published on YouTube.</p><ul class="ngd-press"><li><small>Africa 24 · 5 Dec. 2026</small><a href="https://africa24tv.com/cameroun-lafortune-moundiki-peh-miss-ngondo-2026/" target="_blank" rel="noopener">Cameroon: Lafortune Moundiki Peh Miss Ngondo 2026</a><span>Report on the election and the NGONDO 2026 festivities (in French).</span></li><li><small>Direct Info · 6 Dec. 2026</small><a href="https://direct-info.net/cameroun-miss-ngondo-2026-lingenieure-lafortune-jeny-moundiki-peh-du-canton-deido-decroche-la-couronne/" target="_blank" rel="noopener">Miss Ngondo 2026: engineer Lafortune Jeny Moundiki Peh of Deïdo canton wins the crown</a><span>Portrait of the new Miss (in French).</span></li><li><small>The Cameroonian · X</small><a href="https://x.com/TheCameroonianZ/status/2128763770428063874" target="_blank" rel="noopener">Moundiki Peh Lafortune of Deïdo canton crowned Miss Ngondo 2026</a><span>Photos of the crowning posted on X.</span></li></ul>[ngondo_videos tag="miss"]',
		),
		ngdmi_images()['demi-finalistes'],
	),
	'espace-pro'       => array(
		array( 'Espace Pro & exposants', 'Professionals & exhibitors' ),
		array( 'espace-pro', 'professionals' ),
		array( 'Stands de la foire, partenariats et accréditations presse : un seul point d\'entrée.', 'Fair stands, partnerships and press accreditation: one single entry point.' ),
		array(
			'<div class="ngd-boxes"><div class="ngd-box"><h3>Stands de la foire</h3><p>Artisans, restaurateurs, entreprises : réservez un emplacement à la foire du NGONDO. Indiquez votre activité et la surface souhaitée dans le formulaire ci-dessous.</p></div><div class="ngd-box"><h3>Partenaires et sponsors</h3><p>Associez votre marque au plus grand rendez-vous culturel du peuple Sawa. Demandez le dossier de partenariat via le formulaire.</p></div><div class="ngd-box"><h3>Accréditation presse</h3><p>Journalistes, photographes et vidéastes : demandez votre accréditation en précisant votre média et les événements couverts.</p></div></div><h2>Faire une demande</h2><p>Choisissez l\'objet correspondant dans le formulaire. Le webmaster vous répond par e-mail.</p>[ngondo_contact]',
			'<div class="ngd-boxes"><div class="ngd-box"><h3>Fair stands</h3><p>Craftspeople, caterers, companies: book a space at the NGONDO fair. Tell us your activity and the area you need in the form below.</p></div><div class="ngd-box"><h3>Partners and sponsors</h3><p>Associate your brand with the greatest cultural gathering of the Sawa people. Request the partnership pack through the form.</p></div><div class="ngd-box"><h3>Press accreditation</h3><p>Journalists, photographers and videographers: request your accreditation, stating your media outlet and the events you will cover.</p></div></div><h2>Send a request</h2><p>Choose the matching subject in the form. The webmaster will reply by email.</p>[ngondo_contact]',
		),
		$IMG['foule'],
	),
	'revue-de-presse'  => array(
		array( 'Revue de presse', 'Press review' ),
		array( 'revue-de-presse', 'press-review' ),
		array( 'Chaque semaine, ce que la presse, la télévision et les réseaux disent du NGONDO et de la culture Sawa.', 'Every week, what the press, television and social media say about the NGONDO and Sawa culture.' ),
		array( '[ngondo_revue_presse]', '[ngondo_revue_presse]' ),
		$IMG['foule'],
	),
	'espace-presse'    => array(
		array( 'Espace presse', 'Press room' ),
		array( 'espace-presse', 'press-room' ),
		array( 'Fiche d\'identité, communiqués, logo et photos à l\'usage des journalistes.', 'Fact sheet, press releases, logo and photos for journalists.' ),
		array( '[ngondo_espace_presse]', '[ngondo_espace_presse]' ),
		$IMG['danses'],
	),
	'infos-pratiques'  => array(
		array( 'Infos pratiques & tourisme', 'Visitor information' ),
		array( 'infos-pratiques', 'visitor-information' ),
		array( 'Accès, entrée, tenue et conseils pour vivre le NGONDO à Douala.', 'Access, admission, dress and tips for experiencing the NGONDO in Douala.' ),
		array(
			'<div class="ngd-boxes"><div class="ngd-box"><h3>Où ?</h3><p>Les grands moments du NGONDO se déroulent à Douala, sur les berges du fleuve Wouri. Les caravanes culturelles se tiennent dans les cantons Sawa : consultez le <a href="/programme/">programme</a> pour chaque lieu.</p></div><div class="ngd-box"><h3>Entrée</h3><p>Les cérémonies publiques de l\'apothéose, la course de pirogues et les caravanes sont en accès libre. Certaines cérémonies rituelles se tiennent à huis clos.</p></div><div class="ngd-box"><h3>Tenue</h3><p>Le kaba et le sanja, tenues traditionnelles Sawa, sont à l\'honneur pendant le NGONDO. Respectez les consignes des organisateurs aux abords des lieux sacrés.</p></div><div class="ngd-box"><h3>Hébergement</h3><p>La liste des hôtels partenaires sera publiée ici. En attendant, contactez-nous pour toute demande de groupe.</p></div></div><h2>Conseils</h2><ul><li>Arrivez tôt le jour de l\'apothéose : l\'affluence est très forte sur les berges du Wouri.</li><li>Prévoyez eau, chapeau et protection contre le soleil.</li><li>Les photos et vidéos des rituels sacrés peuvent être restreintes : suivez les indications sur place.</li><li>Suivez les communiqués du site pour toute modification d\'horaire.</li></ul>',
			'<div class="ngd-boxes"><div class="ngd-box"><h3>Where?</h3><p>The great moments of the NGONDO take place in Douala, on the banks of the Wouri river. The cultural caravans are held in the Sawa cantons: check the <a href="/en/programme-en/">programme</a> for each venue.</p></div><div class="ngd-box"><h3>Admission</h3><p>The public ceremonies of the grand finale, the canoe race and the caravans are free to attend. Some ritual ceremonies are held behind closed doors.</p></div><div class="ngd-box"><h3>What to wear</h3><p>The kaba and the sanja, traditional Sawa outfits, are in the spotlight during the NGONDO. Follow the organisers\' instructions near sacred sites.</p></div><div class="ngd-box"><h3>Accommodation</h3><p>The list of partner hotels will be published here. In the meantime, contact us for any group request.</p></div></div><h2>Tips</h2><ul><li>Arrive early on the day of the grand finale: the banks of the Wouri get very crowded.</li><li>Bring water, a hat and sun protection.</li><li>Photos and videos of the sacred rituals may be restricted: follow the instructions on site.</li><li>Follow the website\'s press releases for any change of schedule.</li></ul>',
		),
		$IMG['pirogues'],
	),
	'mediatheque'      => array(
		array( 'Médiathèque & archives', 'Media library & archives' ),
		array( 'mediatheque', 'media-library' ),
		array( 'Galeries photo, vidéos et archives des éditions du NGONDO.', 'Photo galleries, videos and archives of NGONDO editions.' ),
		array(
			( $official ? "<h2 id=\"videos\">NGONDO TV — les vidéos de l'édition</h2>\n\n[ngondo_videos]\n\n<h2 id=\"galerie\">NGONDO 2026 — galerie officielle</h2>\n\n<p>Filtrez les photos par scène : rituels, pirogues, carnaval, Miss Ngondo, chefs et dignitaires.</p>\n\n[ngondo_galerie]\n\n" : '' ) . "<h2>Caravane NGONDO 2026</h2>\n\n" . ngdi_gallery( $caravane, 4 ) . "\n\n<h2>Diplomatie traditionnelle : rencontre NGONDO – Mbam (24 juin 2026)</h2>\n\n" . ngdi_gallery( $mbam, 4 ) . "\n\n<h2>Patrimoine Sawa — Kalat'a NGONDO 2025</h2>\n\n" . ngdi_gallery( $kalata, 4 ) . "\n\n<h2>Messages des eaux</h2>\n\n<p class=\"ngd-notice\">L'historique officiel des messages des eaux sera publié ici, édition par édition.</p>",
			( $official ? "<h2 id=\"videos\">NGONDO TV — videos of the edition</h2>\n\n[ngondo_videos]\n\n<h2 id=\"galerie\">NGONDO 2026 — official gallery</h2>\n\n<p>Filter the photos by scene: rituals, canoes, carnival, Miss Ngondo, chiefs and dignitaries.</p>\n\n[ngondo_galerie]\n\n" : '' ) . "<h2>NGONDO 2026 caravan</h2>\n\n" . ngdi_gallery( $caravane, 4 ) . "\n\n<h2>Traditional diplomacy: NGONDO – Mbam meeting (24 June 2026)</h2>\n\n" . ngdi_gallery( $mbam, 4 ) . "\n\n<h2>Sawa heritage — Kalat'a NGONDO 2025</h2>\n\n" . ngdi_gallery( $kalata, 4 ) . "\n\n<h2>Messages from the waters</h2>\n\n<p class=\"ngd-notice\">The official record of the messages from the waters will be published here, edition by edition.</p>",
		),
		$IMG['danses'],
	),
	'contact'          => array(
		array( 'Contact', 'Contact' ),
		array( 'contact', 'contact-en' ),
		array( 'Une question, une demande presse ou partenariat ? Écrivez-nous.', 'A question, a press or partnership request? Write to us.' ),
		array(
			'<div class="ngd-boxes"><div class="ngd-box"><h3>Écrire au NGONDO</h3><p>E-mail : <a href="mailto:' . $public_mail . '">' . $public_mail . '</a></p></div><div class="ngd-box"><h3>Siège du NGONDO</h3><p>Palais de la Culture Sawa<br>Douala, Cameroun</p></div></div><h2>Envoyer un message</h2>[ngondo_contact]',
			'<div class="ngd-boxes"><div class="ngd-box"><h3>Write to the NGONDO</h3><p>Email: <a href="mailto:' . $public_mail . '">' . $public_mail . '</a></p></div><div class="ngd-box"><h3>NGONDO headquarters</h3><p>Sawa Palace of Culture<br>Douala, Cameroon</p></div></div><h2>Send a message</h2>[ngondo_contact]',
		),
		0,
	),
	'mentions-legales' => array(
		array( 'Mentions légales', 'Legal notice' ),
		array( 'mentions-legales', 'legal-notice' ),
		array( '', '' ),
		array(
			'<h2>Éditeur</h2><p>Site officiel du NGONDO, assemblée traditionnelle du peuple Sawa — Palais de la Culture Sawa, Douala, Cameroun.</p><h2>Contact</h2><p><a href="mailto:' . $public_mail . '">' . $public_mail . '</a></p><h2>Hébergement</h2><p>LWS (Ligne Web Services), France.</p><h2>Propriété intellectuelle</h2><p>Les textes, photographies, logos et vidéos publiés sur ce site sont la propriété du NGONDO ou de leurs auteurs. Toute reproduction sans autorisation écrite est interdite. Les médias peuvent demander les visuels officiels via l\'<a href="/espace-pro/">Espace Pro</a>.</p>',
			'<h2>Publisher</h2><p>Official website of the NGONDO, the traditional assembly of the Sawa people — Sawa Palace of Culture, Douala, Cameroon.</p><h2>Contact</h2><p><a href="mailto:' . $public_mail . '">' . $public_mail . '</a></p><h2>Hosting</h2><p>LWS (Ligne Web Services), France.</p><h2>Intellectual property</h2><p>Texts, photographs, logos and videos published on this website belong to the NGONDO or to their authors. Any reproduction without written permission is prohibited. Media can request official visuals through the <a href="/en/professionals/">Professionals area</a>.</p>',
		),
		0,
	),
	'confidentialite'  => array(
		array( 'Confidentialité et cookies', 'Privacy and cookies' ),
		array( 'confidentialite', 'privacy' ),
		array( '', '' ),
		array(
			'<h2>Données collectées</h2><ul><li><strong>Newsletter</strong> : votre adresse e-mail et votre langue, après confirmation par e-mail. Vous pouvez vous désinscrire à tout moment en écrivant à ' . $public_mail . '.</li><li><strong>Formulaire de contact</strong> : nom, e-mail, téléphone facultatif et message, transmis par e-mail au webmaster et non conservés sur le site.</li></ul><h2>Cookies et stockage local</h2><p>Lors de votre première visite, un bandeau vous permet d\'accepter, de refuser ou de personnaliser les cookies. Vous pouvez changer d\'avis à tout moment avec le lien « Gérer les cookies » en bas de chaque page.</p><ul><li><strong>Nécessaires</strong> (toujours actifs) : <code>ngd_consent</code> (votre choix, 6 mois), <code>pll_language</code> (langue), mémoire de la fenêtre d\'accueil dans le navigateur, et cookies de connexion réservés aux administrateurs.</li><li><strong>Vidéos (NGONDO TV)</strong> : les vidéos sont hébergées par YouTube. Rien n\'est chargé depuis YouTube avant que vous cliquiez sur « lecture » (ou que vous acceptiez cette catégorie) ; elles sont alors lues depuis youtube-nocookie.com, et YouTube applique sa propre politique de confidentialité.</li><li><strong>Mesure d\'audience</strong> : aucun outil n\'est actif aujourd\'hui ; s\'il est ajouté, il ne fonctionnera qu\'avec votre accord.</li></ul><p>Les polices de caractères sont hébergées sur le site : elles ne sont pas chargées depuis un service tiers.</p><h2>Vos droits</h2><p>Pour accéder à vos données ou les faire supprimer : <a href="mailto:' . $public_mail . '">' . $public_mail . '</a>.</p>',
			'<h2>Data collected</h2><ul><li><strong>Newsletter</strong>: your email address and language, after email confirmation. You can unsubscribe at any time by writing to ' . $public_mail . '.</li><li><strong>Contact form</strong>: name, email, optional phone and message, sent by email to the webmaster and not stored on the website.</li></ul><h2>Cookies and local storage</h2><p>On your first visit, a banner lets you accept, decline or customise cookies. You can change your mind at any time with the “Cookie settings” link at the bottom of every page.</p><ul><li><strong>Necessary</strong> (always on): <code>ngd_consent</code> (your choice, 6 months), <code>pll_language</code> (language), the welcome window memory in your browser, and login cookies for administrators only.</li><li><strong>Videos (NGONDO TV)</strong>: videos are hosted by YouTube. Nothing is loaded from YouTube until you click play (or accept this category); they are then played from youtube-nocookie.com, and YouTube applies its own privacy policy.</li><li><strong>Audience measurement</strong>: no tool is active today; if added, it will only run with your consent.</li></ul><p>Fonts are hosted on the website itself: they are not loaded from a third-party service.</p><h2>Your rights</h2><p>To access or delete your data: <a href="mailto:' . $public_mail . '">' . $public_mail . '</a>.</p>',
		),
		0,
	),
);

$PAGE = array();
$pages['magazine'] = ngdm_magazine_page();
$pages['patrimoine'][3][0] .= "\n\n" . ngdm_dossier( 'fr' );
$pages['patrimoine'][3][1] .= "\n\n" . ngdm_dossier( 'en' );
if ( ! empty( $GLOBALS['NGDM_IMG']['dossier'] ) ) {
	$pages['patrimoine'][4] = $GLOBALS['NGDM_IMG']['dossier'];
}
ngdmi_free_page_slugs( array_merge( array_keys( $pages ), array( 'miss-ngondo', 'magazine', 'revue-de-presse', 'espace-presse', 'cantons', 'programme', 'contact', 'mediatheque' ) ) );
foreach ( $pages as $key => $pg ) {
	list( $titles, $slugs, $excerpts, $contents, $thumb ) = $pg;
	$ids = array();
	foreach ( array( 0 => 'fr', 1 => 'en' ) as $i => $lang ) {
		$ids[ $lang ] = ngdi_upsert(
			"page:$key:$lang",
			'page',
			$lang,
			array(
				'post_title'   => $titles[ $i ],
				'post_name'    => $slugs[ $i ],
				'post_excerpt' => $excerpts[ $i ],
				'post_content' => ngdi_html_images( $contents[ $i ] ),
			)
		);
		if ( $thumb ) {
			set_post_thumbnail( $ids[ $lang ], $thumb );
		} else {
			delete_post_thumbnail( $ids[ $lang ] );
		}
	}
	ngdi_link( $ids );
	$PAGE[ $key ] = $ids;
}
add_post_type_support( 'page', 'excerpt' );

update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $PAGE['accueil']['fr'] );
update_option( 'page_for_posts', $PAGE['actualites']['fr'] );
update_option( 'wp_page_for_privacy_policy', $PAGE['confidentialite']['fr'] );

/* ------------------------------------------------------------------ */
/* Menus (un par langue)                                              */
/* ------------------------------------------------------------------ */
WP_CLI::log( 'Menus…' );
function ngdi_menu( $name, $items ) {
	$m = wp_get_nav_menu_object( $name );
	$id = $m ? $m->term_id : wp_create_nav_menu( $name );
	foreach ( (array) wp_get_nav_menu_items( $id ) as $it ) {
		wp_delete_post( $it->ID, true );
	}
	foreach ( $items as $it ) {
		$parent = wp_update_nav_menu_item( $id, 0, $it[0] );
		foreach ( $it[1] ?? array() as $child ) {
			$img                          = isset( $child['_img'] ) ? (int) $child['_img'] : 0;
			unset( $child['_img'] );
			$child['menu-item-parent-id'] = $parent;
			$cid                          = wp_update_nav_menu_item( $id, 0, $child );
			if ( $img && ! is_wp_error( $cid ) ) {
				update_post_meta( $cid, '_ngd_img', $img );
			}
		}
	}
	return $id;
}
function ngdi_pi( $page_id, $title = '' ) {
	$a = array( 'menu-item-object-id' => $page_id, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' );
	if ( $title ) {
		$a['menu-item-title'] = $title;
	}
	return $a;
}
$menus = array();
foreach ( array( 'fr', 'en' ) as $lang ) {
	$cant = array( 'menu-item-title' => 'fr' === $lang ? 'Les 15 cantons' : 'The 15 cantons', 'menu-item-url' => ( 'fr' === $lang ? home_url( '/cantons/' ) : home_url( '/en/cantons/' ) ), 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' );
	$fr  = 'fr' === $lang;
	$sc  = function ( $scene, $n = 0 ) use ( $SCN ) {
		return ! empty( $SCN[ $scene ] ) ? $SCN[ $scene ][ $n % count( $SCN[ $scene ] ) ] : 0;
	};
	$im  = function ( $item, $img, $desc = '' ) {
		$item['_img'] = $img;
		if ( $desc ) {
			$item['menu-item-description'] = $desc;
		}
		return $item;
	};
	$cu  = function ( $title, $url ) {
		return array( 'menu-item-title' => $title, 'menu-item-url' => $url, 'menu-item-type' => 'custom', 'menu-item-status' => 'publish' );
	};
	$cat = function ( $slug ) use ( $CATS, $lang ) {
		return array( 'menu-item-object-id' => $CATS[ $slug ][ $lang ], 'menu-item-object' => 'category', 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' );
	};
	$pp  = function ( $key ) use ( $posts_ids, $lang ) {
		return ! empty( $posts_ids[ $key ][ $lang ] ) ? array( 'menu-item-object-id' => $posts_ids[ $key ][ $lang ], 'menu-item-object' => 'post', 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) : null;
	};
	$cant_url     = $fr ? home_url( '/cantons/' ) : home_url( '/en/cantons/' );
	$canton_items = array();
	$c_sorted     = $canton_ids;
	uasort( $c_sorted, function ( $a, $b ) {
		return (int) get_post_meta( $a['fr'], 'ngd_order', true ) - (int) get_post_meta( $b['fr'], 'ngd_order', true );
	} );
	foreach ( $c_sorted as $cids ) {
		if ( empty( $cids[ $lang ] ) ) {
			continue;
		}
		$canton_items[] = array(
			'menu-item-object-id'   => $cids[ $lang ],
			'menu-item-object'      => 'ngondo_canton',
			'menu-item-type'        => 'post_type',
			'menu-item-status'      => 'publish',
			'menu-item-title'       => preg_replace( '/^(Canton |)(.*?)( Canton|)$/u', '$2', get_the_title( $cids[ $lang ] ) ),
			'menu-item-description' => (string) get_post_meta( $cids[ $lang ], 'ngd_chief', true ),
		);
	}
	$med      = get_permalink( $PAGE['mediatheque'][ $lang ] );
	$menus[ $lang ] = ngdi_menu(
		'Menu principal ' . strtoupper( $lang ),
		array(
			array( ngdi_pi( $PAGE['le-ngondo'][ $lang ] ), array_values( array_filter( array(
				$im( ngdi_pi( $PAGE['le-ngondo'][ $lang ], $fr ? 'Présentation et instances' : 'About and governance' ), $sc( 'chefs', 1 ), $fr ? 'Assemblée traditionnelle' : 'Traditional assembly' ),
				$im( ngdi_pi( $PAGE['mot-du-president'][ $lang ], $fr ? 'Mot du Président' : "President's message" ), $sc( 'chefs', 4 ), $fr ? 'S.M. Gaston Mbodi Épée' : 'H.M. Gaston Mbodi Épée' ),
				$im( $cu( $fr ? 'Les 15 cantons' : 'The 15 cantons', $cant_url ), $sc( 'chefs', 8 ), $fr ? 'Chefferies et histoire' : 'Chieftaincies and history' ),
				( $x = $pp( 'theme-2026' ) ) ? $im( $x + array( 'menu-item-title' => $fr ? 'Thème « Epeñe »' : '“Epeñe” theme' ), $sc( 'rituels', 2 ), $fr ? 'L\'éveil, message 2027' : 'Awakening, 2027 message' ) : null,
			) ) ) ),
			array( $cu( 'Cantons', $cant_url ) + array( 'menu-item-classes' => 'ngd-has-cantons' ), $canton_items ),
			array( ngdi_pi( $PAGE['patrimoine'][ $lang ], $fr ? 'Patrimoine' : 'Heritage' ), array(
				$im( ngdi_pi( $PAGE['patrimoine'][ $lang ], $fr ? 'Rites et traditions' : 'Rites and traditions' ), $sc( 'rituels', 0 ), $fr ? 'Les traditions populaires' : 'Popular traditions' ),
				$im( $cu( $fr ? 'Le culte des oracles de l\'eau' : 'The cult of the water oracles', get_permalink( $PAGE['patrimoine'][ $lang ] ) . '#oracles' ), (int) ( $GLOBALS['NGDM_IMG']['voyage'] ?? 0 ), $fr ? 'Le dossier du magazine' : 'The magazine feature' ),
				$im( $cu( $fr ? 'Sites sacrés' : 'Sacred sites', $med . '#galerie' ), $sc( 'sites', 0 ), $fr ? 'Cases et lieux de culte' : 'Huts and places of worship' ),
				$im( $cu( $fr ? 'Pirogues du Wouri' : 'Canoes of the Wouri', $med . '#galerie' ), $sc( 'pirogues', 1 ), $fr ? 'Le peuple de l\'eau' : 'The people of the water' ),
			) ),
			array( ngdi_pi( $PAGE['programme'][ $lang ], 'Programme' ), array(
				$im( ngdi_pi( $PAGE['programme'][ $lang ], $fr ? 'Programme jour par jour' : 'Day-by-day programme' ), $sc( 'carnaval', 0 ), $fr ? 'Dates interactives' : 'Interactive dates' ),
				$im( $cu( $fr ? 'Caravane dans les cantons' : 'Caravan across the cantons', $cant_url ), $sc( 'carnaval', 4 ), $fr ? 'Le parcours 2026' : 'The 2026 journey' ),
				$im( ngdi_pi( $PAGE['infos-pratiques'][ $lang ], $fr ? 'Venir au NGONDO' : 'Getting there' ), $sc( 'pirogues', 2 ), $fr ? 'Accès, sécurité, hébergement' : 'Access, safety, lodging' ),
			) ),
			array( ngdi_pi( $PAGE['actualites'][ $lang ] ), array(
				$im( ngdi_pi( $PAGE['revue-de-presse'][ $lang ], $fr ? 'Revue de presse' : 'Press review' ), $sc( 'carnaval', 2 ), $fr ? 'Chaque semaine, vu par les médias' : 'Every week, in the media' ),
				$im( $cat( 'communiques' ), $sc( 'chefs', 6 ), $fr ? 'La parole officielle' : 'Official statements' ),
				$im( $cat( 'chefs' ), (int) ( $GLOBALS['NGDM_IMG']['sacre'] ?? 0 ), $fr ? 'Les chefs de canton' : 'The canton chiefs' ),
				$im( $cat( 'caravanes' ), $sc( 'carnaval', 6 ), $fr ? 'Les escales dans les cantons' : 'Stops in the cantons' ),
				$im( $cat( 'culture' ), $sc( 'musique', 0 ), $fr ? 'Arts, Miss, gastronomie' : 'Arts, Miss, food' ),
				$im( $cat( 'diplomatie' ), $sc( 'chefs', 10 ), $fr ? 'Rencontres et alliances' : 'Meetings and alliances' ),
			) ),
			array( ngdi_pi( $PAGE['miss-ngondo'][ $lang ] ), array_values( array_filter( array(
				$im( ngdi_pi( $PAGE['miss-ngondo'][ $lang ], $fr ? 'Miss Ngondo 2026' : 'Miss Ngondo 2026' ), $sc( 'miss', 0 ), $fr ? 'Revue de presse et vidéos' : 'Press review and videos' ),
				( $x = $pp( 'miss-2026' ) ) ? $im( $x + array( 'menu-item-title' => $fr ? 'Le sacre de Lafortune' : 'Lafortune crowned' ), $sc( 'miss', 1 ), $fr ? 'Canton Deïdo' : 'Deïdo canton' ) : null,
				$im( $cu( $fr ? 'Vidéos des Miss' : 'Miss videos', get_permalink( $PAGE['miss-ngondo'][ $lang ] ) . '#presse' ), $sc( 'miss', 2 ), 'NGONDO TV' ),
			) ) ) ),
			array( ngdi_pi( $PAGE['espace-pro'][ $lang ], $fr ? 'Espace Pro' : 'Professionals' ) ),
			array( ngdi_pi( $PAGE['mediatheque'][ $lang ], $fr ? 'Médiathèque' : 'Media' ), array_values( array_filter( array(
				$im( $cu( $fr ? 'Galerie officielle' : 'Official gallery', $med . '#galerie' ), $sc( 'rituels', 5 ), $fr ? 'Photos filtrables' : 'Filterable photos' ),
				$im( $cu( 'NGONDO TV', $med . '#videos' ), $sc( 'carnaval', 8 ), $fr ? 'Les vidéos de l\'édition' : 'Videos of the edition' ),
				$im( ngdi_pi( $PAGE['magazine'][ $lang ], $fr ? 'Le magazine Kalat\'a Ngondo' : 'Kalat\'a Ngondo magazine' ), (int) ( $GLOBALS['NGDM_IMG']['couverture'] ?? 0 ), $fr ? 'Édition de décembre 2026' : 'December 2026 issue' ),
				( $x = $pp( 'apotheose-2026' ) ) ? $im( $x + array( 'menu-item-title' => $fr ? 'Apothéose 2026' : '2026 grand finale' ), $sc( 'rituels', 8 ), $fr ? 'Le compte rendu' : 'The report' ) : null,
			) ) ) ),
		)
	);
	$menus[ 'f' . $lang ] = ngdi_menu(
		'Pied de page ' . strtoupper( $lang ),
		array(
			array( ngdi_pi( $PAGE['contact'][ $lang ] ) ),
			array( ngdi_pi( $PAGE['espace-presse'][ $lang ] ) ),
			array( ngdi_pi( $PAGE['mentions-legales'][ $lang ] ) ),
			array( ngdi_pi( $PAGE['confidentialite'][ $lang ] ) ),
		)
	);
}
if ( $HAS_PLL ) {
	$opt = get_option( 'polylang' );
	$opt['nav_menus'][ get_stylesheet() ] = array(
		'primary' => array( 'fr' => $menus['fr'], 'en' => $menus['en'] ),
		'footer'  => array( 'fr' => $menus['ffr'], 'en' => $menus['fen'] ),
	);
	update_option( 'polylang', $opt );
}
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menus['fr'], 'footer' => $menus['ffr'] ) );

/* ------------------------------------------------------------------ */
/* Réglages NGONDO                                                     */
/* ------------------------------------------------------------------ */
$s = get_option( 'ngondo_settings', array() );
$s = array_merge(
	array(
		'edition_fr'        => 'NGONDO 2026',
		'edition_en'        => 'NGONDO 2026',
		'theme_fr'          => 'L\'Anticipation et la Vigilance',
		'theme_en'          => 'Anticipation and Vigilance',
		'hero_text_fr'      => 'La plus grande fête rituelle et culturelle du peuple Sawa, inscrite au patrimoine culturel immatériel de l\'humanité, célébrée chaque année sur les berges du Wouri à Douala.',
		'hero_text_en'      => 'The greatest ritual and cultural celebration of the Sawa people, inscribed on the intangible cultural heritage of humanity and held every year on the banks of the Wouri in Douala.',
		'hero_image'        => wp_get_attachment_image_url( $IMG['hero'], 'full' ),
		'contact_email'     => $webmaster_mail,
		'contact_phone'     => $webmaster_phone,
		'address_fr'        => 'Palais de la Culture Sawa, Douala, Cameroun',
		'address_en'        => 'Sawa Palace of Culture, Douala, Cameroon',
		'landing_on'        => '1',
		'landing_kicker_fr' => 'NGONDO 2026',
		'landing_kicker_en' => 'NGONDO 2026',
		'landing_title_fr'  => 'Revivez le NGONDO 2026 en images',
		'landing_title_en'  => 'Relive NGONDO 2026 in pictures',
		'landing_text_fr'   => 'La galerie officielle du NGONDO 2026 est en ligne. Retrouvez aussi les communiqués, le patrimoine des 15 cantons et abonnez-vous à la newsletter pour recevoir les annonces en premier.',
		'landing_text_en'   => 'The official NGONDO 2026 gallery is online. You will also find press releases and the heritage of the 15 cantons; subscribe to the newsletter to get announcements first.',
		'landing_btn_fr'    => 'Voir la galerie officielle',
		'landing_btn_en'    => 'See the official gallery',
		'landing_link'      => get_permalink( $official ? $GALPOST['fr'] : $PAGE['actualites']['fr'] ),
		'landing_image'     => wp_get_attachment_image_url( $IMG['landing'], 'large' ),
		'landing_freq'      => 'week',
		'landing_version'   => '1',
		'vote_open'         => '',
		'vote_counts'       => '',
		'vote_per_day'      => '5',
	),
	array_filter( $s )
);
$s['hero_image']    = wp_get_attachment_image_url( $IMG['hero'], 'full' );
$s['theme_fr']      = 'Epeñe — L\'Éveil';
$s['theme_en']      = 'Epeñe — Awakening';
$s['hero_text_fr']  = 'Le message des ancêtres pour 2027 est « Epeñe », l\'éveil : il a été dévoilé le 6 décembre 2026 lors de l\'apothéose sur les berges du Wouri, à Douala.';
$s['hero_text_en']  = 'The ancestors\' message for 2027 is “Epeñe”, awakening: it was unveiled on 6 December 2026 at the grand finale on the banks of the Wouri in Douala.';
$s['landing_image'] = wp_get_attachment_image_url( $IMG['landing'], 'large' );
if ( $official ) {
	$s['landing_link']     = get_permalink( $APOPOST['fr'] );
	$s['landing_kicker_fr'] = 'Apothéose du NGONDO 2026';
	$s['landing_kicker_en'] = 'NGONDO 2026 grand finale';
	$s['landing_text_fr']  = 'Le 6 décembre 2026, sur les berges du Wouri, les ancêtres ont livré leur message pour 2027 : « Epeñe », l\'éveil. Lisez le compte rendu et revivez l\'édition dans la galerie officielle.';
	$s['landing_text_en']  = 'On 6 December 2026, on the banks of the Wouri, the ancestors delivered their message for 2027: “Epeñe”, awakening. Read the report and relive the edition in the official gallery.';
	$s['landing_title_fr'] = '« Epeñe » : le message des ancêtres pour 2027';
	$s['landing_title_en'] = '“Epeñe”: the ancestors\' message for 2027';
	$s['landing_btn_fr']   = 'Lire le compte rendu';
	$s['landing_btn_en']   = 'Read the report';
	$s['landing_version']  = '4';
}
if ( ! empty( $PAGE['magazine']['fr'] ) ) {
	$s['landing_link']      = get_permalink( $PAGE['magazine']['fr'] );
	$s['landing_image']     = ! empty( $GLOBALS['NGDM_IMG']['couverture'] ) ? wp_get_attachment_image_url( $GLOBALS['NGDM_IMG']['couverture'], 'large' ) : $s['landing_image'];
	$s['landing_kicker_fr'] = 'Nouveau · Kalat\'a Ngondo';
	$s['landing_kicker_en'] = 'New · Kalat\'a Ngondo';
	$s['landing_title_fr']  = 'Le magazine du NGONDO 2026 est en ligne';
	$s['landing_title_en']  = 'The NGONDO 2026 magazine is online';
	$s['landing_text_fr']   = 'Le culte des oracles de l\'eau, le sacre du King Akwa, les deux nouveaux cantons et les portraits des chefs : découvrez l\'édition « Epeñe » racontée par Kalat\'a Ngondo.';
	$s['landing_text_en']   = 'The cult of the water oracles, the crowning of King Akwa, the two new cantons and portraits of the chiefs: discover the “Epeñe” edition as told by Kalat\'a Ngondo.';
	$s['landing_btn_fr']    = 'Découvrir le magazine';
	$s['landing_btn_en']    = 'Discover the magazine';
	$s['landing_version']   = '6';
	$s['landing_delay']     = '30';
	$s['landing_freq']      = 'day';
	$s['landing_link2']     = home_url( '/magazine/#recevoir' );
	$s['landing_btn2_fr']   = 'Recevoir par e-mail';
	$s['landing_btn2_en']   = 'Get it by email';
	$s['landing_title_fr']  = 'Kalat\'a Ngondo, le magazine du NGONDO 2026';
	$s['landing_title_en']  = 'Kalat\'a Ngondo, the NGONDO 2026 magazine';
	$s['landing_text_fr']   = 'Le culte des oracles de l\'eau, le sacre du King Akwa, les nouveaux cantons et les portraits des chefs : lisez le magazine en ligne, ou recevez-le gratuitement en PDF par e-mail ou WhatsApp.';
	$s['landing_text_en']   = 'The cult of the water oracles, the crowning of King Akwa, the new cantons and portraits of the chiefs: read the magazine online, or receive it free as a PDF by email or WhatsApp.';
	$s['landing_btn_fr']    = 'Lire en ligne';
	$s['landing_link']      = get_permalink( $PAGE['magazine']['fr'] ) . '#lire';
	$s['landing_btn_en']    = 'Read online';
	$s['magazine_pdf']      = home_url( '/magazine/#recevoir' );
	$s['landing_version']   = '7';
}
$s['videos'] = implode(
	"\n",
	array(
		'fmARvdzrx5o | Lafortune Moundiki Peh, Miss Ngondo 2026 | Lafortune Moundiki Peh, Miss Ngondo 2026 | Africa 24 | https://www.youtube.com/@Africa24tv | miss, deido',
		'-AeTJIWZZeg | NGONDO 2026 : le Wouri au cœur des rites Sawa | NGONDO 2026: the Wouri at the heart of Sawa rites | Canal2 International | https://www.youtube.com/@Canal2InternationalOfficiel | rites',
		'KIzc3OVtjmg | NGONDO 2026 : la parade des Miss | NGONDO 2026: the Miss parade | Canal2 International | https://www.youtube.com/@Canal2InternationalOfficiel | miss',
		'CiQkldJWf1k | Miss Ngondo 2026 : défilé des finalistes en kaba Ngondo | Miss Ngondo 2026: finalists parade in Ngondo kaba | Télé\'Asu | https://www.youtube.com/@TeleasuOfficiel | miss',
		'5HQWaAv8yho | Miss Ngondo 2026 : défilé en tenue de soirée | Miss Ngondo 2026: evening wear parade | Télé\'Asu | https://www.youtube.com/@TeleasuOfficiel | miss',
		'U7by41bgsPY | Akwa dévoile sa pirogue de course « Mbela Bolo » | Akwa unveils its racing canoe “Mbela Bolo” | Canal2 International | https://www.youtube.com/@Canal2InternationalOfficiel | pirogues, bonambela',
		'aTvA29cUN8A | NGONDO 2026 : le regard des visiteurs étrangers | NGONDO 2026: through the eyes of foreign visitors | Canal2 International | https://www.youtube.com/@Canal2InternationalOfficiel | carnaval',
		'4sW6CxpuhZk | Ambiance sur les berges du Wouri | The atmosphere on the banks of the Wouri | Patriarche BIKEYE | https://www.youtube.com/watch?v=4sW6CxpuhZk | musique',
		'Ja2Asx5M5B0 | Grace Decca au canton Deïdo, à Bon\'Ebélé | Grace Decca in Deïdo canton, at Bon\'Ebélé | Patriarche BIKEYE | https://www.youtube.com/watch?v=Ja2Asx5M5B0 | musique, deido',
		'Bv9abZGf8-A | Départ du couple royal du canton Bell | The royal couple of Bell canton sets off | Patriarche BIKEYE | https://www.youtube.com/watch?v=Bv9abZGf8-A | chefs, njo-njo',
		'XDogRAreD3Q | Caravane 2026 : le Bakoko-Moungo en fête à Yassem | 2026 caravan: Bakoko-Moungo celebrates in Yassem | Proxima Info | https://www.youtube.com/watch?v=XDogRAreD3Q | carnaval, bakoko-moungo',
		'rA1l4g-PM9g | Le Ngondo, culte des oracles de l\'eau (UNESCO) | The Ngondo, cult of the water oracles (UNESCO) | UNESCO | https://www.youtube.com/watch?v=rA1l4g-PM9g | rites',
	)
);
$s['contact_phone'] = '';
$s['public_email']  = $public_mail;
update_option( 'ngondo_settings', $s );

/* Revue de presse : fiches, revues de la semaine et dossiers. */
if ( function_exists( 'ngondo_presse_apply' ) && is_file( __DIR__ . '/presse.json' ) ) {
	$rp = ngondo_presse_apply( json_decode( file_get_contents( __DIR__ . '/presse.json' ), true ) );
	WP_CLI::log( 'Revue de presse : ' . ( is_wp_error( $rp ) ? $rp->get_error_message() : $rp['items'] . ' fiches, ' . $rp['articles'] . ' articles' ) );
}

flush_rewrite_rules( true );
WP_CLI::success( 'Import NGONDO terminé.' );
