<?php
/**
 * Référencement de base (si aucune extension SEO n'est installée) :
 * description, Open Graph pour les partages Facebook/WhatsApp, données structurées Event.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_head', function () {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
		return;
	}
	$title = wp_get_document_title();
	$desc  = '';
	$img   = '';
	$url   = home_url( add_query_arg( array() ) );
	$iw   = 0;
	$ih   = 0;
	$ialt = '';
	if ( is_singular() && ! is_front_page() ) {
		$p    = get_queried_object();
		$desc = has_excerpt( $p ) ? get_the_excerpt( $p ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), 30, '…' );
		$url  = get_permalink( $p );
		$tid  = (int) get_post_thumbnail_id( $p );
		$slug = (string) $p->post_name;
		/* La page du magazine utilise le visuel de partage (couverture en paysage). */
		if ( $tid && ! in_array( $slug, array( 'magazine', 'magazine-en' ), true ) ) {
			$src = wp_get_attachment_image_src( $tid, 'large' );
			if ( $src ) {
				list( $img, $iw, $ih ) = $src;
				$ialt = get_post_meta( $tid, '_wp_attachment_image_alt', true );
				$ialt = $ialt ? $ialt : wp_strip_all_tags( get_the_title( $p ) );
			}
		}
	}
	if ( ! $img ) {
		/* Visuel de partage officiel 1200 × 630 (logo, magazine Kalat'a Ngondo). */
		$img  = get_template_directory_uri() . '/assets/img/partage-ngondo-' . ( 'en' === ngondo_lang() ? 'en' : 'fr' ) . '.jpg';
		$iw   = 1200;
		$ih   = 630;
		$ialt = ngondo_t( 'NGONDO, site officiel — magazine Kalat\'a Ngondo', 'NGONDO, official website — Kalat\'a Ngondo magazine' );
	}
	if ( ! $desc ) {
		$desc = ngondo_t(
			'Site officiel du NGONDO, fête traditionnelle et rituelle du peuple Sawa à Douala (Cameroun) : programme, cantons, actualités, Miss Ngondo, patrimoine.',
			'Official website of the NGONDO, the traditional and ritual festival of the Sawa people in Douala (Cameroon): programme, cantons, news, Miss Ngondo, heritage.'
		);
	}
	echo '<meta name="description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
	echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . "\">\n";
	echo '<meta property="og:site_name" content="NGONDO">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . "\">\n";
	echo '<meta property="og:description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . "\">\n";
	echo '<meta property="og:locale" content="' . ( 'en' === ngondo_lang() ? 'en_GB' : 'fr_FR' ) . "\">\n";
	echo '<meta property="og:image" content="' . esc_url( $img ) . "\">\n";
	echo '<meta property="og:image:secure_url" content="' . esc_url( $img ) . "\">\n";
	echo '<meta property="og:image:type" content="image/jpeg">' . "\n";
	if ( $iw && $ih ) {
		echo '<meta property="og:image:width" content="' . (int) $iw . "\">\n";
		echo '<meta property="og:image:height" content="' . (int) $ih . "\">\n";
	}
	echo '<meta property="og:image:alt" content="' . esc_attr( $ialt ) . "\">\n";
	echo '<link rel="image_src" href="' . esc_url( $img ) . "\">\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . "\">\n";
	echo '<meta name="twitter:description" content="' . esc_attr( wp_strip_all_tags( $desc ) ) . "\">\n";
	echo '<meta name="twitter:image" content="' . esc_url( $img ) . "\">\n";

	if ( is_singular( 'ngondo_event' ) ) {
		$p    = get_queried_object();
		$s    = (int) get_post_meta( $p->ID, 'ngd_start', true );
		$e    = (int) get_post_meta( $p->ID, 'ngd_end', true );
		$data = array(
			'@context'            => 'https://schema.org',
			'@type'               => 'Event',
			'name'                => get_the_title( $p ),
			'startDate'           => $s ? wp_date( 'c', $s ) : null,
			'endDate'             => $e ? wp_date( 'c', $e ) : null,
			'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
			'location'            => array(
				'@type'   => 'Place',
				'name'    => get_post_meta( $p->ID, 'ngd_place', true ),
				'address' => 'Douala, Cameroun',
			),
			'organizer'           => array( '@type' => 'Organization', 'name' => 'NGONDO', 'url' => home_url( '/' ) ),
			'description'         => wp_strip_all_tags( $desc ),
			'image'               => $img ? array( $img ) : null,
		);
		echo '<script type="application/ld+json">' . wp_json_encode( array_filter( $data ) ) . "</script>\n";
	}
}, 2 );

/* ------------------------------------------------------------------ */
/* Référencement avancé : données structurées, robots, llms.txt        */
/* ------------------------------------------------------------------ */

/** Données structurées communes (organisation, site, fil d'Ariane, article). */
add_action(
	'wp_head',
	function () {
		$home = home_url( '/' );
		$logo = function_exists( 'ngd_logo_url' ) ? ngd_logo_url() : '';
		$mail = ngondo_opt( 'public_email', '' );
		$org  = array(
			'@type'         => array( 'Organization', 'NGO' ),
			'@id'           => $home . '#organisation',
			'name'          => 'NGONDO',
			'alternateName' => array( 'Ngondo', 'Assemblée traditionnelle du peuple Sawa', 'Traditional assembly of the Sawa people', 'Festival Ngondo' ),
			'url'           => $home,
			'logo'          => $logo,
			'email'         => $mail ? $mail : null,
			'description'   => ngondo_t(
				'Le NGONDO est l\'assemblée traditionnelle du peuple Sawa (Douala, Cameroun) et sa grande fête rituelle annuelle sur les berges du Wouri, inscrite au patrimoine culturel immatériel.',
				'The NGONDO is the traditional assembly of the Sawa people (Douala, Cameroon) and its great annual ritual festival on the banks of the Wouri, recognised as intangible cultural heritage.'
			),
			'address'       => array( '@type' => 'PostalAddress', 'addressLocality' => 'Douala', 'addressRegion' => 'Littoral', 'addressCountry' => 'CM' ),
			'areaServed'    => 'Cameroun',
		);
		$graph = array(
			array_filter( $org ),
			array(
				'@type'           => 'WebSite',
				'@id'             => $home . '#site',
				'url'             => $home,
				'name'            => 'NGONDO — site officiel',
				'inLanguage'      => array( 'fr-FR', 'en-GB' ),
				'publisher'       => array( '@id' => $home . '#organisation' ),
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => $home . '?s={search_term_string}',
					'query-input' => 'required name=search_term_string',
				),
			),
		);
		if ( is_front_page() ) {
			$graph[] = array(
				'@type'       => 'Festival',
				'name'        => 'NGONDO 2026 « Epeñe »',
				'startDate'   => '2026-06-06',
				'endDate'     => '2026-12-06',
				'eventStatus' => 'https://schema.org/EventScheduled',
				'location'    => array( '@type' => 'Place', 'name' => 'Berges du Wouri', 'address' => array( '@type' => 'PostalAddress', 'addressLocality' => 'Douala', 'addressCountry' => 'CM' ) ),
				'organizer'   => array( '@id' => $home . '#organisation' ),
				'url'         => $home,
				'image'       => ngondo_opt( 'hero_image', '' ) ? array( ngondo_opt( 'hero_image', '' ) ) : null,
			);
		}
		if ( is_singular() && ! is_front_page() ) {
			$p      = get_queried_object();
			$crumbs = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => ngondo_t( 'Accueil', 'Home' ), 'item' => $home ) );
			$pt     = get_post_type_object( $p->post_type );
			$pos    = 2;
			if ( 'post' !== $p->post_type && 'page' !== $p->post_type && $pt && $pt->has_archive ) {
				$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos++, 'name' => $pt->labels->name, 'item' => get_post_type_archive_link( $p->post_type ) );
			}
			$crumbs[] = array( '@type' => 'ListItem', 'position' => $pos, 'name' => wp_strip_all_tags( get_the_title( $p ) ), 'item' => get_permalink( $p ) );
			$graph[]  = array( '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs );
			if ( 'post' === $p->post_type ) {
				$img     = get_the_post_thumbnail_url( $p, 'full' );
				$graph[] = array_filter(
					array(
						'@type'            => 'NewsArticle',
						'headline'         => wp_strip_all_tags( get_the_title( $p ) ),
						'datePublished'    => get_the_date( 'c', $p ),
						'dateModified'     => get_the_modified_date( 'c', $p ),
						'image'            => $img ? array( $img ) : null,
						'author'           => array( '@id' => $home . '#organisation' ),
						'publisher'        => array( '@id' => $home . '#organisation' ),
						'mainEntityOfPage' => get_permalink( $p ),
						'inLanguage'       => 'en' === ngondo_lang() ? 'en-GB' : 'fr-FR',
					)
				);
			}
			if ( 'ngondo_canton' === $p->post_type ) {
				$chief   = (string) get_post_meta( $p->ID, 'ngd_chief', true );
				$graph[] = array_filter(
					array(
						'@type'       => 'AdministrativeArea',
						'name'        => wp_strip_all_tags( get_the_title( $p ) ),
						'url'         => get_permalink( $p ),
						'description' => $chief ? $chief : null,
						'containedInPlace' => array( '@type' => 'City', 'name' => 'Douala' ),
					)
				);
			}
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";

		$g = trim( (string) ngondo_opt( 'google_verify', '' ) );
		$b = trim( (string) ngondo_opt( 'bing_verify', '' ) );
		if ( $g ) {
			echo '<meta name="google-site-verification" content="' . esc_attr( $g ) . "\">\n";
		}
		if ( $b ) {
			echo '<meta name="msvalidate.01" content="' . esc_attr( $b ) . "\">\n";
		}
		echo '<link rel="alternate" type="text/plain" title="llms.txt" href="' . esc_url( home_url( '/llms.txt' ) ) . "\">\n";
	},
	3
);

/** robots.txt : tout le contenu public est ouvert aux moteurs et aux assistants IA. */
add_filter(
	'robots_txt',
	function ( $out, $public ) {
		if ( ! $public ) {
			return $out;
		}
		$out .= "\n# Moteurs de recherche et assistants IA bienvenus sur le contenu public du NGONDO\n";
		foreach ( array( 'Googlebot', 'Bingbot', 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot', 'Google-Extended', 'Applebot', 'Applebot-Extended' ) as $bot ) {
			$out .= "User-agent: $bot\nAllow: /\nDisallow: /wp-admin/\n\n";
		}
		$out .= 'Sitemap: ' . home_url( '/wp-sitemap.xml' ) . "\n";
		$out .= '# Résumé pour les IA : ' . home_url( '/llms.txt' ) . "\n";
		return $out;
	},
	20,
	2
);

/** Pas de pièces jointes isolées dans le plan du site (évite les pages « image seule »). */
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		unset( $types['attachment'] );
		return $types;
	}
);
add_filter( 'wp_sitemaps_add_provider', function ( $provider, $name ) { return 'users' === $name ? false : $provider; }, 10, 2 );

/** Les pages « pièce jointe » renvoient vers l'image elle-même ou l'article parent. */
add_action(
	'template_redirect',
	function () {
		if ( is_attachment() ) {
			$p      = get_queried_object();
			$target = $p->post_parent ? get_permalink( $p->post_parent ) : wp_get_attachment_url( $p->ID );
			wp_safe_redirect( $target ? $target : home_url( '/' ), 301 );
			exit;
		}
	}
);

/** /llms.txt : résumé lisible par les assistants IA (Claude, ChatGPT, Gemini…). */
add_action(
	'init',
	function () {
		$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
		if ( 'llms.txt' !== $path ) {
			return;
		}
		$h    = home_url( '/' );
		$link = function ( $slug ) use ( $h ) {
			$pg = get_page_by_path( $slug );
			return $pg ? get_permalink( $pg ) : $h . $slug . '/';
		};
		$o  = "# NGONDO — site officiel\n\n";
		$o .= "> Le NGONDO est l'assemblée traditionnelle du peuple Sawa (Douala, Cameroun) et sa grande fête rituelle annuelle sur les berges du fleuve Wouri. Ce site officiel, bilingue français/anglais, publie le programme, les communiqués, les 15 cantons et leurs chefs, Miss Ngondo, le magazine Kalat'a Ngondo et la médiathèque.\n\n";
		$o .= "## Faits clés (édition 2026)\n\n";
		$o .= "- Thème 2026 : « Epeñe » (l'éveil), reconduit pour 2027 par le message des ancêtres dévoilé le 6 décembre 2026.\n";
		$o .= "- Culte des oracles de l'eau : 5 décembre 2026, berges du Wouri. Apothéose : 6 décembre 2026.\n";
		$o .= "- Miss Ngondo 2026 : Lafortune Jeny Moundiki Peh (canton Deïdo), élue le 5 décembre 2026 au complexe Camtel de Bépanda ; 1re dauphine Priso Kotte Kassandra Carla (Bassa) ; 2e dauphine Njin Ekambi Claire Serena (Njo Njo).\n";
		$o .= "- Président du NGONDO : S.M. Gaston Mbodi Épée, Chef supérieur du canton Bassa.\n";
		$mail = ngondo_opt( 'public_email', '' );
		if ( $mail ) {
			$o .= "- Contact officiel : $mail\n";
		}
		$o .= "\n## Pages principales\n\n";
		foreach ( array( 'le-ngondo' => 'Le NGONDO', 'programme' => 'Programme', 'miss-ngondo' => 'Miss Ngondo', 'magazine' => "Magazine Kalat'a Ngondo", 'mediatheque' => 'Médiathèque', 'contact' => 'Contact' ) as $slug => $label ) {
			$o .= "- [$label](" . $link( $slug ) . ")\n";
		}
		$o .= '- [Les 15 cantons et leurs chefs](' . get_post_type_archive_link( 'ngondo_canton' ) . ")\n";
		$o .= "\n## Cantons\n\n";
		foreach ( get_posts( array( 'post_type' => 'ngondo_canton', 'numberposts' => 30, 'orderby' => 'menu_order', 'order' => 'ASC', 'lang' => 'fr' ) ) as $c ) {
			$chief = (string) get_post_meta( $c->ID, 'ngd_chief', true );
			$o    .= '- [' . wp_strip_all_tags( get_the_title( $c ) ) . '](' . get_permalink( $c ) . ')' . ( $chief ? " — $chief" : '' ) . "\n";
		}
		$o .= "\n## Dernières actualités\n\n";
		foreach ( get_posts( array( 'numberposts' => 15, 'lang' => 'fr' ) ) as $p ) {
			$o .= '- [' . wp_strip_all_tags( get_the_title( $p ) ) . '](' . get_permalink( $p ) . ') (' . get_the_date( 'Y-m-d', $p ) . ")\n";
		}
		$o .= "\n## English\n\n- [English version](" . home_url( '/en/' ) . ")\n\n## Plan du site\n\n- " . home_url( '/wp-sitemap.xml' ) . "\n";
		header( 'Content-Type: text/plain; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		echo $o; // phpcs:ignore
		exit;
	},
	1
);
