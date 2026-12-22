<?php
/**
 * Revue de presse : fiches médias, revues hebdomadaires, dossiers et espace presse.
 *
 * Source : import/presse.json (branche wordpress-site). Le site relit ce fichier deux fois par jour :
 * il n'importe que du contenu (nettoyé), jamais de code. Ajout manuel possible : Outils > Revue de presse.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NGD_PRESSE_SOURCE', 'https://raw.githubusercontent.com/kamana-debug/FESTIVAL-NGONDO-2026/wordpress-site/import/presse.json' );

function ngondo_presse_types() {
	return array(
		'presse'     => ngondo_t( 'Presse en ligne', 'Online press' ),
		'tv'         => ngondo_t( 'TV et vidéos', 'TV and video' ),
		'social'     => ngondo_t( 'Réseaux sociaux', 'Social media' ),
		'partenaire' => ngondo_t( 'Partenaires', 'Partners' ),
	);
}

function ngondo_presse_sujets() {
	return array(
		'theme'       => ngondo_t( 'Thème « Epeñe »', '“Epeñe” theme' ),
		'rites'       => ngondo_t( 'Rites et apothéose', 'Rites and grand finale' ),
		'caravanes'   => ngondo_t( 'Caravanes', 'Caravans' ),
		'chefs'       => ngondo_t( 'Chefs', 'Chiefs' ),
		'miss'        => 'Miss Ngondo',
		'ndole'       => 'Ndolè Sawa',
		'kaba'        => 'Kaba Ngondo',
		'carnaval'    => ngondo_t( 'Carnaval', 'Carnival' ),
		'pirogues'    => ngondo_t( 'Pirogues', 'Canoes' ),
		'diplomatie'  => ngondo_t( 'Diplomatie', 'Diplomacy' ),
		'diaspora'    => 'Diaspora',
		'partenariats' => ngondo_t( 'Partenariats', 'Partnerships' ),
	);
}

/** Nettoie une fiche ; renvoie null si elle est incomplète. */
function ngondo_presse_clean_item( $x ) {
	if ( ! is_array( $x ) ) {
		return null;
	}
	$url  = esc_url_raw( (string) ( $x['url'] ?? '' ), array( 'http', 'https' ) );
	$date = (string) ( $x['date'] ?? '' );
	if ( ! $url || empty( $x['titre'] ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
		return null;
	}
	$type = (string) ( $x['type'] ?? '' );
	$yt   = (string) ( $x['youtube'] ?? '' );
	return array(
		'id'        => sanitize_key( $x['id'] ?? md5( $url ) ),
		'date'      => $date,
		'type'      => in_array( $type, array( 'presse', 'tv', 'social', 'partenaire' ), true ) ? $type : 'presse',
		'media'     => sanitize_text_field( $x['media'] ?? '' ),
		'titre'     => sanitize_text_field( $x['titre'] ),
		'url'       => $url,
		'sujet'     => sanitize_key( $x['sujet'] ?? '' ),
		'resume_fr' => sanitize_text_field( $x['resume_fr'] ?? '' ),
		'resume_en' => sanitize_text_field( $x['resume_en'] ?? '' ),
		'youtube'   => preg_match( '/^[A-Za-z0-9_-]{11}$/', $yt ) ? $yt : '',
		'langue'    => 'en' === ( $x['langue'] ?? '' ) ? 'en' : 'fr',
	);
}

/** Image à la une : photo du site, choisie par mot-clé. */
function ngondo_presse_image( $k ) {
	$files = array(
		'hero'     => 'IMG-20261207-WA0187.jpg',
		'pirogues' => 'pirogues-wouri.jpg',
		'foule'    => 'foule-wouri.jpg',
		'danses'   => 'danses-traditionnelles.jpg',
		'jengu'    => 'ceremonie-jengu.jpg',
	);
	$f  = isset( $files[ $k ] ) ? $files[ $k ] : $files['foule'];
	$id = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => 1, 'fields' => 'ids', 'lang' => '', 'meta_query' => array( array( 'key' => 'ngd_src', 'value' => $f, 'compare' => 'LIKE' ) ) ) ); // phpcs:ignore
	return $id ? (int) $id[0] : 0;
}

/** Catégories « Revue de presse » et « Dossiers » (FR/EN), créées au besoin. */
function ngondo_presse_cats() {
	$out = array();
	foreach ( array(
		'presse'   => array( 'fr' => array( 'Revue de presse', 'revues-de-presse' ), 'en' => array( 'Press reviews', 'press-reviews' ) ),
		'dossiers' => array( 'fr' => array( 'Dossiers', 'dossiers' ), 'en' => array( 'Features', 'features' ) ),
	) as $k => $langs ) {
		foreach ( $langs as $l => $c ) {
			$t = get_term_by( 'slug', $c[1], 'category' );
			if ( $t ) {
				$out[ $k ][ $l ] = (int) $t->term_id;
				continue;
			}
			$r = wp_insert_term( $c[0], 'category', array( 'slug' => $c[1] ) );
			if ( is_wp_error( $r ) ) {
				continue;
			}
			$out[ $k ][ $l ] = (int) $r['term_id'];
			if ( function_exists( 'pll_set_term_language' ) ) {
				pll_set_term_language( $r['term_id'], $l );
			}
		}
		if ( function_exists( 'pll_save_term_translations' ) && ! empty( $out[ $k ] ) && 2 === count( $out[ $k ] ) ) {
			pll_save_term_translations( $out[ $k ] );
		}
	}
	return $out;
}

/** Enregistre les données : fiches + articles. Un article n'est réécrit que si sa source a changé. */
function ngondo_presse_apply( $d ) {
	if ( ! is_array( $d ) || empty( $d['items'] ) || ! is_array( $d['items'] ) ) {
		return new WP_Error( 'presse', 'Fichier de revue de presse illisible.' );
	}
	$items = array_values( array_filter( array_map( 'ngondo_presse_clean_item', $d['items'] ) ) );
	if ( ! $items ) {
		return new WP_Error( 'presse', 'Aucune fiche valide.' );
	}
	update_option( 'ngd_presse', $items, false );
	if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) ( $d['maj'] ?? '' ) ) ) {
		update_option( 'ngd_presse_maj', $d['maj'], false );
	}
	$cats   = ngondo_presse_cats();
	$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID', 'orderby' => 'ID' ) );
	$done   = 0;
	foreach ( (array) ( $d['articles'] ?? array() ) as $a ) {
		$key = sanitize_key( $a['cle'] ?? '' );
		$cat = ( 'dossiers' === ( $a['cat'] ?? '' ) ) ? 'dossiers' : 'presse';
		if ( ! $key || empty( $a['titre_fr'] ) || empty( $a['titre_en'] ) || ! strtotime( (string) ( $a['date'] ?? '' ) ) ) {
			continue;
		}
		$hash = md5( wp_json_encode( $a ) );
		$ids  = array();
		foreach ( array( 'fr', 'en' ) as $l ) {
			$k     = "presse:$key:$l";
			$found = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private', 'trash' ), 'meta_key' => 'ngd_key', 'meta_value' => $k, 'numberposts' => 1, 'fields' => 'ids', 'lang' => '' ) ); // phpcs:ignore
			if ( $found && ( 'trash' === get_post_status( $found[0] ) || get_post_meta( $found[0], 'ngd_hash', true ) === $hash ) ) {
				$ids[ $l ] = (int) $found[0]; // supprimé à la main ou inchangé : on n'y touche pas
				continue;
			}
			$post = array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_title'    => sanitize_text_field( $a[ "titre_$l" ] ),
				'post_name'     => sanitize_title( $a[ "slug_$l" ] ?? $a[ "titre_$l" ] ),
				'post_excerpt'  => sanitize_text_field( $a[ "chapo_$l" ] ?? '' ),
				'post_content'  => wp_kses_post( $a[ "texte_$l" ] ?? '' ),
				'post_date'     => gmdate( 'Y-m-d H:i:s', strtotime( $a['date'] . ' UTC' ) ),
				'post_category' => array_filter( array( $cats[ $cat ][ $l ] ?? 0 ) ),
				'post_author'   => $admins ? (int) $admins[0] : 1,
			);
			if ( $found ) {
				$post['ID'] = $found[0];
				$id         = wp_update_post( wp_slash( $post ), true );
			} else {
				$id = wp_insert_post( wp_slash( $post ), true );
			}
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, 'ngd_key', $k );
			update_post_meta( $id, 'ngd_hash', $hash );
			if ( function_exists( 'pll_set_post_language' ) ) {
				pll_set_post_language( $id, $l );
			}
			$img = ngondo_presse_image( (string) ( $a['image'] ?? '' ) );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
			$ids[ $l ] = (int) $id;
			$done++;
		}
		if ( function_exists( 'pll_save_post_translations' ) && 2 === count( $ids ) ) {
			pll_save_post_translations( $ids );
		}
	}
	return array( 'items' => count( $items ), 'articles' => $done );
}

/** Lecture du fichier publié. */
function ngondo_presse_sync() {
	$r = wp_safe_remote_get( add_query_arg( 't', time(), NGD_PRESSE_SOURCE ), array( 'timeout' => 20, 'limit_response_size' => 2 * MB_IN_BYTES ) );
	if ( is_wp_error( $r ) ) {
		$out = $r;
	} elseif ( 200 !== wp_remote_retrieve_response_code( $r ) ) {
		$out = new WP_Error( 'presse', 'Source indisponible (HTTP ' . wp_remote_retrieve_response_code( $r ) . ').' );
	} else {
		$out = ngondo_presse_apply( json_decode( wp_remote_retrieve_body( $r ), true ) );
	}
	update_option( 'ngd_presse_log', array( 'date' => wp_date( 'd/m/Y H:i' ), 'msg' => is_wp_error( $out ) ? 'Erreur : ' . $out->get_error_message() : $out['items'] . ' fiches, ' . $out['articles'] . ' article(s) mis à jour' ), false );
	return $out;
}
add_action( 'ngondo_presse_cron', 'ngondo_presse_sync' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'ngondo_presse_cron' ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'ngondo_presse_cron' );
	}
} );

/** Toutes les fiches, de la plus récente à la plus ancienne. */
function ngondo_presse_items() {
	$all = array_merge( (array) get_option( 'ngd_presse_manuel', array() ), (array) get_option( 'ngd_presse', array() ) );
	$by  = array();
	foreach ( $all as $x ) {
		if ( ! empty( $x['url'] ) && ! isset( $by[ $x['url'] ] ) ) {
			$by[ $x['url'] ] = $x;
		}
	}
	usort( $by, function ( $a, $b ) {
		return strcmp( $b['date'], $a['date'] );
	} );
	return $by;
}

function ngondo_presse_articles( $slug_fr, $slug_en, $n ) {
	return get_posts( array( 'post_type' => 'post', 'numberposts' => $n, 'category_name' => ngondo_t( $slug_fr, $slug_en ), 'suppress_filters' => false ) );
}

function ngondo_presse_cards( $posts ) {
	$h = '<div class="ngd-rp-cards">';
	foreach ( $posts as $p ) {
		$h .= '<a class="ngd-rp-card" href="' . esc_url( get_permalink( $p ) ) . '"><span class="ngd-rp-card__img">' . get_the_post_thumbnail( $p, 'medium_large', array( 'alt' => '' ) ) . '</span><span class="ngd-rp-card__body"><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $p ) ) . '">' . esc_html( get_the_date( ngondo_t( 'j F Y', 'j F Y' ), $p ) ) . '</time><strong>' . esc_html( get_the_title( $p ) ) . '</strong><span>' . esc_html( get_the_excerpt( $p ) ) . '</span></span></a>';
	}
	return $h . '</div>';
}

add_shortcode( 'ngondo_revue_presse', function () {
	wp_enqueue_script( 'ngondo-core' );
	$items  = ngondo_presse_items();
	$types  = ngondo_presse_types();
	$sujets = ngondo_presse_sujets();
	if ( ! $items ) {
		return '<p>' . esc_html( ngondo_t( 'La revue de presse arrive bientôt.', 'The press review is coming soon.' ) ) . '</p>';
	}
	$used_t = array_unique( wp_list_pluck( $items, 'type' ) );
	$used_s = array_unique( wp_list_pluck( $items, 'sujet' ) );
	$maj    = get_option( 'ngd_presse_maj', $items[0]['date'] );
	$fmt    = function ( $d, $f = 'j F Y' ) {
		return wp_date( $f, strtotime( $d . ' 12:00 UTC' ) );
	};
	ob_start();
	?>
	<div class="ngd-rp" data-ngd-presse>
		<p class="ngd-rp-maj"><?php echo esc_html( sprintf( ngondo_t( '%1$d sujets de %2$d médias. Dernière mise à jour : %3$s.', '%1$d stories from %2$d outlets. Last updated: %3$s.' ), count( $items ), count( array_unique( wp_list_pluck( $items, 'media' ) ) ), $fmt( $maj ) ) ); ?></p>

		<?php $rev = ngondo_presse_articles( 'revues-de-presse', 'press-reviews', 3 ); if ( $rev ) : ?>
			<h2 id="semaine"><?php echo esc_html( ngondo_t( 'La revue de la semaine', 'The weekly review' ) ); ?></h2>
			<?php echo ngondo_presse_cards( $rev ); // phpcs:ignore ?>
		<?php endif; ?>
		<?php $dos = ngondo_presse_articles( 'dossiers', 'features', 4 ); if ( $dos ) : ?>
			<h2 id="dossiers"><?php echo esc_html( ngondo_t( 'Dossiers', 'Features' ) ); ?></h2>
			<?php echo ngondo_presse_cards( $dos ); // phpcs:ignore ?>
		<?php endif; ?>

		<h2 id="articles"><?php echo esc_html( ngondo_t( 'Ce que disent les médias', 'What the media say' ) ); ?></h2>
		<div class="ngd-rp-tools">
			<div class="ngd-rp-filters" role="group" aria-label="<?php echo esc_attr( ngondo_t( 'Filtrer par média', 'Filter by media type' ) ); ?>">
				<button type="button" class="is-active" data-type="*" aria-pressed="true"><?php echo esc_html( ngondo_t( 'Tout', 'All' ) ); ?></button>
				<?php foreach ( $types as $k => $n ) : if ( in_array( $k, $used_t, true ) ) : ?>
					<button type="button" data-type="<?php echo esc_attr( $k ); ?>" aria-pressed="false"><?php echo esc_html( $n ); ?></button>
				<?php endif; endforeach; ?>
			</div>
			<label class="ngd-rp-sujet"><span><?php echo esc_html( ngondo_t( 'Sujet', 'Subject' ) ); ?></span>
				<select data-sujet><option value="*"><?php echo esc_html( ngondo_t( 'Tous les sujets', 'All subjects' ) ); ?></option>
				<?php foreach ( $sujets as $k => $n ) : if ( in_array( $k, $used_s, true ) ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $n ); ?></option>
				<?php endif; endforeach; ?></select></label>
		</div>
		<?php
		$month = '';
		foreach ( $items as $x ) :
			$m = substr( $x['date'], 0, 7 );
			if ( $m !== $month ) {
				echo $month ? '</ul></section>' : ''; // phpcs:ignore
				echo '<section class="ngd-rp-month"><h3>' . esc_html( $fmt( $x['date'], 'F Y' ) ) . '</h3><ul class="ngd-rp-list">';
				$month = $m;
			}
			$sum = ngondo_t( $x['resume_fr'], $x['resume_en'] ? $x['resume_en'] : $x['resume_fr'] );
			?>
			<li class="ngd-rp-item is-<?php echo esc_attr( $x['type'] ); ?>" data-type="<?php echo esc_attr( $x['type'] ); ?>" data-sujet="<?php echo esc_attr( $x['sujet'] ); ?>">
				<div class="ngd-rp-item__meta"><b><?php echo esc_html( $x['media'] ); ?></b><time datetime="<?php echo esc_attr( $x['date'] ); ?>"><?php echo esc_html( $fmt( $x['date'], 'j F' ) ); ?></time><span><?php echo esc_html( $types[ $x['type'] ] ); ?></span></div>
				<div class="ngd-rp-item__txt">
					<h4 lang="<?php echo esc_attr( $x['langue'] ); ?>"><a href="<?php echo esc_url( $x['url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $x['titre'] ); ?></a></h4>
					<?php if ( $sum ) : ?><p><?php echo esc_html( $sum ); ?></p><?php endif; ?>
					<?php if ( $x['youtube'] ) : ?><a class="ngd-rp-yt" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $x['youtube'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ngondo_t( 'Voir la vidéo sur YouTube', 'Watch the video on YouTube' ) ); ?></a><?php endif; ?>
				</div>
			</li>
		<?php endforeach; ?>
		</ul></section>
		<p class="ngd-rp-empty" hidden><?php echo esc_html( ngondo_t( 'Aucun sujet ne correspond à ces filtres.', 'No story matches these filters.' ) ); ?></p>

		<?php if ( function_exists( 'ngondo_videos' ) && ngondo_videos() ) : ?>
			<h2 id="videos"><?php echo esc_html( ngondo_t( 'Vu à la télévision et sur les réseaux', 'Seen on TV and social media' ) ); ?></h2>
			<?php echo ngondo_videos_html(); // phpcs:ignore ?>
		<?php endif; ?>

		<div class="ngd-rp-cta"><div><h2><?php echo esc_html( ngondo_t( 'Vous avez publié sur le NGONDO ?', 'Have you published something on the NGONDO?' ) ); ?></h2><p><?php echo esc_html( ngondo_t( 'Envoyez-nous le lien : article, reportage ou publication sur les réseaux.', 'Send us the link: article, report or social media post.' ) ); ?></p></div>
			<p><a class="ngd-btn ngd-btn--orange" href="mailto:info@ngondo-officiel.cm?subject=Revue%20de%20presse%20NGONDO"><?php echo esc_html( ngondo_t( 'Envoyer un lien', 'Send a link' ) ); ?></a> <a class="ngd-btn ngd-rp-ghost" href="<?php echo esc_url( ngondo_page_url( 'espace-presse' ) ); ?>"><?php echo esc_html( ngondo_t( 'Espace presse', 'Press room' ) ); ?></a></p></div>
	</div>
	<script>
	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-ngd-presse]').forEach(function (r) {
			var t = '*', s = '*', sel = r.querySelector('[data-sujet]');
			function go() {
				var n = 0;
				r.querySelectorAll('.ngd-rp-month').forEach(function (m) {
					var k = 0;
					m.querySelectorAll('.ngd-rp-item').forEach(function (i) {
						var ok = (t === '*' || i.dataset.type === t) && (s === '*' || i.dataset.sujet === s);
						i.hidden = !ok; if (ok) k++;
					});
					m.hidden = !k; n += k;
				});
				r.querySelector('.ngd-rp-empty').hidden = n > 0;
			}
			r.querySelectorAll('.ngd-rp-filters button').forEach(function (b) {
				b.addEventListener('click', function () {
					t = b.dataset.type;
					r.querySelectorAll('.ngd-rp-filters button').forEach(function (o) { o.classList.toggle('is-active', o === b); o.setAttribute('aria-pressed', o === b); });
					go();
				});
			});
			sel.addEventListener('change', function () { s = sel.value; go(); });
		});
	});
	</script>
	<?php
	return preg_replace( '/>\s*\n\s*</', '><', ob_get_clean() );
} );

add_shortcode( 'ngondo_espace_presse', function () {
	$img  = get_template_directory_uri() . '/assets/img/';
	$l    = ngondo_lang();
	$com  = ngondo_presse_articles( 'communiques', 'press-releases', 5 );
	$med  = ngondo_page_url( 'mediatheque' );
	$rows = array(
		array( ngondo_t( 'Nom', 'Name' ), ngondo_t( 'NGONDO, assemblée traditionnelle du peuple Sawa', 'NGONDO, traditional assembly of the Sawa people' ) ),
		array( ngondo_t( 'Lieu', 'Place' ), ngondo_t( 'Berges du Wouri et palais de la Culture Sawa, Douala', 'Banks of the Wouri and Sawa Palace of Culture, Douala' ) ),
		array( ngondo_t( 'Édition 2026', '2026 edition' ), ngondo_t( 'Culte des oracles le 5 décembre, apothéose le 6 décembre', 'Cult of the oracles on 5 December, grand finale on 6 December' ) ),
		array( ngondo_t( 'Thème', 'Theme' ), ngondo_t( '« Epeñe », l’éveil', '“Epeñe”, awakening' ) ),
		array( ngondo_t( 'Président en exercice', 'Acting President' ), ngondo_t( 'S.M. Gaston Mbodi Épée, canton Bassa du Wouri', 'H.M. Gaston Mbodi Épée, Bassa du Wouri canton' ) ),
		array( 'UNESCO', ngondo_t( 'Culte des oracles de l’eau inscrit au patrimoine culturel immatériel de l’humanité en décembre 2024', 'Cult of the water oracles inscribed as intangible cultural heritage of humanity in December 2024' ) ),
	);
	$h = '<div class="ngd-rp"><h2>' . esc_html( ngondo_t( 'Fiche d’identité', 'Fact sheet' ) ) . '</h2><dl class="ngd-rp-facts">';
	foreach ( $rows as $r ) {
		$h .= '<div><dt>' . esc_html( $r[0] ) . '</dt><dd>' . esc_html( $r[1] ) . '</dd></div>';
	}
	$h .= '</dl>';
	if ( $com ) {
		$h .= '<h2 id="communiques">' . esc_html( ngondo_t( 'Communiqués', 'Press releases' ) ) . '</h2><ul class="ngd-rp-coms">';
		foreach ( $com as $p ) {
			$h .= '<li><time datetime="' . esc_attr( get_the_date( 'Y-m-d', $p ) ) . '">' . esc_html( get_the_date( 'j F Y', $p ) ) . '</time><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
		}
		$h .= '</ul>';
	}
	$h .= '<h2 id="visuels">' . esc_html( ngondo_t( 'Logo, visuels et photos', 'Logo, visuals and photos' ) ) . '</h2><div class="ngd-rp-kit">';
	foreach ( array(
		array( 'logo-ngondo.png', ngondo_t( 'Logo officiel (PNG)', 'Official logo (PNG)' ), 'is-logo' ),
		array( 'partage-ngondo-' . $l . '.jpg', ngondo_t( 'Visuel officiel (1200 × 630)', 'Official visual (1200 × 630)' ), '' ),
	) as $f ) {
		$h .= '<a class="' . esc_attr( $f[2] ) . '" href="' . esc_url( $img . $f[0] ) . '" download><span><img src="' . esc_url( $img . $f[0] ) . '" alt="" loading="lazy"></span><strong>' . esc_html( $f[1] ) . '</strong><em>' . esc_html( ngondo_t( 'Télécharger', 'Download' ) ) . '</em></a>';
	}
	$h .= '<a href="' . esc_url( $med . '#galerie' ) . '"><span><img src="' . esc_url( $img . 'pirogues-wouri.jpg' ) . '" alt="" loading="lazy"></span><strong>' . esc_html( ngondo_t( 'Photos officielles', 'Official photos' ) ) . '</strong><em>' . esc_html( ngondo_t( 'Ouvrir la galerie', 'Open the gallery' ) ) . '</em></a></div>';
	$h .= '<p class="ngd-sources">' . esc_html( ngondo_t( 'Usage éditorial, avec la mention « © NGONDO ». Pour tout autre usage ou une photo en haute définition, écrivez-nous.', 'Editorial use, with the credit “© NGONDO”. For any other use or a high-resolution photo, please write to us.' ) ) . '</p>';
	$h .= '<div class="ngd-rp-cta"><div><h2>' . esc_html( ngondo_t( 'Contact presse', 'Press contact' ) ) . '</h2><p>' . esc_html( ngondo_t( 'Interviews, accréditations, photos : ', 'Interviews, accreditation, photos: ' ) ) . '<a href="mailto:info@ngondo-officiel.cm">info@ngondo-officiel.cm</a></p></div><p><a class="ngd-btn ngd-btn--orange" href="' . esc_url( ngondo_page_url( 'revue-de-presse' ) ) . '">' . esc_html( ngondo_t( 'Lire la revue de presse', 'Read the press review' ) ) . '</a></p></div></div>';
	return $h;
} );

/* ------------------------------------------------------------------ */
/* Administration : Outils > Revue de presse                           */
/* ------------------------------------------------------------------ */
add_action( 'admin_menu', function () {
	add_submenu_page( 'tools.php', 'Revue de presse', 'Revue de presse', 'edit_others_posts', 'ngondo-presse', 'ngondo_presse_admin' );
} );

function ngondo_presse_admin() {
	$log = (array) get_option( 'ngd_presse_log', array() );
	$man = (array) get_option( 'ngd_presse_manuel', array() );
	$act = esc_url( admin_url( 'admin-post.php' ) );
	echo '<div class="wrap"><h1>Revue de presse</h1>';
	if ( isset( $_GET['ok'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-' . ( '1' === $_GET['ok'] ? 'success"><p>Enregistré.' : 'error"><p>Échec : vérifiez le lien, le titre et la date.' ) . '</p></div>'; // phpcs:ignore
	}
	echo '<p>Dernière synchronisation : ' . esc_html( $log ? $log['date'] . ' — ' . $log['msg'] : 'aucune' ) . '</p>';
	echo '<form method="post" action="' . $act . '"><input type="hidden" name="action" value="ngondo_presse"><input type="hidden" name="do" value="sync">' . wp_nonce_field( 'ngondo_presse', '_wpnonce', true, false ) . '<button class="button button-primary">Actualiser maintenant</button></form>'; // phpcs:ignore
	echo '<h2>Ajouter un lien (article, vidéo, publication Facebook, TikTok…)</h2><form method="post" action="' . $act . '"><input type="hidden" name="action" value="ngondo_presse"><input type="hidden" name="do" value="add">' . wp_nonce_field( 'ngondo_presse', '_wpnonce', true, false ) . '<table class="form-table">'; // phpcs:ignore
	foreach ( array( 'url' => array( 'Lien', 'url' ), 'titre' => array( 'Titre', 'text' ), 'media' => array( 'Média ou page', 'text' ), 'date' => array( 'Date', 'date' ), 'resume_fr' => array( 'Résumé (français)', 'text' ), 'resume_en' => array( 'Résumé (anglais)', 'text' ) ) as $k => $f ) {
		echo '<tr><th><label for="rp-' . esc_attr( $k ) . '">' . esc_html( $f[0] ) . '</label></th><td><input class="regular-text" id="rp-' . esc_attr( $k ) . '" type="' . esc_attr( $f[1] ) . '" name="' . esc_attr( $k ) . '"' . ( 'resume' === substr( $k, 0, 6 ) ? '' : ' required' ) . '></td></tr>';
	}
	foreach ( array( 'type' => ngondo_presse_types(), 'sujet' => ngondo_presse_sujets() ) as $k => $opts ) {
		echo '<tr><th><label for="rp-' . esc_attr( $k ) . '">' . ( 'type' === $k ? 'Type' : 'Sujet' ) . '</label></th><td><select id="rp-' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '">';
		foreach ( $opts as $v => $n ) {
			echo '<option value="' . esc_attr( $v ) . '">' . esc_html( $n ) . '</option>';
		}
		echo '</select></td></tr>';
	}
	echo '</table><button class="button button-primary">Ajouter</button></form>';
	if ( $man ) {
		echo '<h2>Liens ajoutés à la main</h2><table class="widefat striped"><tbody>';
		foreach ( $man as $i => $x ) {
			echo '<tr><td>' . esc_html( $x['date'] ) . '</td><td>' . esc_html( $x['media'] ) . '</td><td><a href="' . esc_url( $x['url'] ) . '">' . esc_html( $x['titre'] ) . '</a></td><td><form method="post" action="' . $act . '"><input type="hidden" name="action" value="ngondo_presse"><input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . esc_attr( $x['id'] ) . '">' . wp_nonce_field( 'ngondo_presse', '_wpnonce', true, false ) . '<button class="button">Retirer</button></form></td></tr>'; // phpcs:ignore
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

add_action( 'admin_post_ngondo_presse', function () {
	if ( ! current_user_can( 'edit_others_posts' ) || ! check_admin_referer( 'ngondo_presse' ) ) {
		wp_die( 'Accès refusé' );
	}
	$do  = sanitize_key( $_POST['do'] ?? '' );
	$man = (array) get_option( 'ngd_presse_manuel', array() );
	$ok  = 1;
	if ( 'sync' === $do ) {
		$ok = is_wp_error( ngondo_presse_sync() ) ? 0 : 1;
	} elseif ( 'add' === $do ) {
		$in = wp_unslash( $_POST );
		unset( $in['id'] );
		$x = ngondo_presse_clean_item( $in );
		if ( $x ) {
			$man[] = $x;
			update_option( 'ngd_presse_manuel', $man, false );
		} else {
			$ok = 0;
		}
	} elseif ( 'del' === $do ) {
		$id = sanitize_key( $_POST['id'] ?? '' );
		update_option( 'ngd_presse_manuel', array_values( array_filter( $man, function ( $x ) use ( $id ) {
			return $x['id'] !== $id;
		} ) ), false );
	}
	wp_safe_redirect( admin_url( 'tools.php?page=ngondo-presse&ok=' . $ok ) );
	exit;
} );
