<?php
/**
 * Page d'accueil.
 */
get_header();

$hero_img = ngondo_opt( 'hero_image', '' );
if ( ! $hero_img ) {
	$hero_img = get_template_directory_uri() . '/assets/img/hero-ngondo.jpg';
}
$edition = ngondo_opt_l( 'edition', 'NGONDO' );
$theme   = ngondo_opt_l( 'theme', '' );
$lead    = ngondo_opt_l(
	'hero_text',
	ngondo_t(
		'La plus grande fête rituelle et culturelle du peuple Sawa, célébrée chaque année sur les berges du Wouri à Douala.',
		'The greatest ritual and cultural celebration of the Sawa people, held every year on the banks of the Wouri in Douala.'
	)
);
$video   = ngondo_opt( 'hero_video', '' );
?>

<?php
$mag_page  = get_page_by_path( 'magazine' );
$mag_url   = $mag_page ? get_permalink( function_exists( 'pll_get_post' ) && pll_get_post( $mag_page->ID ) ? pll_get_post( $mag_page->ID ) : $mag_page ) : '';
$mag_pdf   = ngondo_opt( 'magazine_pdf', '' );
$mag_cover = $mag_page ? get_the_post_thumbnail_url( $mag_page, 'large' ) : '';
$chefs_cat = array_filter( array( (int) ( get_category_by_slug( 'portraits-des-chefs' )->term_id ?? 0 ), (int) ( get_category_by_slug( 'chiefs-portraits' )->term_id ?? 0 ) ) );
$slides    = array();
if ( $mag_url ) {
	$slides[] = array(
		'img'    => $mag_page && get_the_post_thumbnail_url( $mag_page, 'full' ) ? get_the_post_thumbnail_url( $mag_page, 'full' ) : ngd_scene_image( 'carnaval', 5, 'ngd-hero' ),
		'kicker' => ngondo_t( 'Nouveau · Le magazine officiel', 'New · The official magazine' ),
		'title'  => "Kalat'a Ngondo",
		'script' => $theme,
		'text'   => ngondo_t( 'Le culte des oracles de l\'eau, le sacre du King Akwa, les nouveaux cantons et les portraits des chefs : l\'édition 2026 racontée en 134 pages.', 'The cult of the water oracles, the crowning of King Akwa, the new cantons and portraits of the chiefs: the 2026 edition told in 134 pages.' ),
		'url'    => $mag_url . '#lire',
		'btn'    => ngondo_t( 'Lire le magazine', 'Read the magazine' ),
		'pdf'    => $mag_pdf,
		'ad'     => true,
	);
}
$ala = get_posts( array( 'numberposts' => 4, 'category__not_in' => $chefs_cat, 'suppress_filters' => false ) );
$keys = array( 'post:chef-bonambela:' . ngondo_lang(), 'post:chef-malimba-ocean:' . ngondo_lang() );
$ala  = array_merge( array_slice( $ala, 0, 2 ), get_posts( array( 'numberposts' => 2, 'meta_query' => array( array( 'key' => 'ngd_key', 'value' => $keys, 'compare' => 'IN' ) ), 'suppress_filters' => false ) ), array_slice( $ala, 2 ) ); // phpcs:ignore
foreach ( $ala as $i => $p ) {
	$cat      = ngd_primary_cat( $p );
	$slides[] = array(
		'img'    => get_the_post_thumbnail_url( $p, 'ngd-hero' ) ? get_the_post_thumbnail_url( $p, 'ngd-hero' ) : ngd_scene_image( 'rituels', $i, 'ngd-hero' ),
		'kicker' => ( $cat ? $cat->name : ngondo_t( 'À la une', 'Top story' ) ) . ' · ' . get_the_date( 'j F Y', $p ),
		'title'  => get_the_title( $p ),
		'script' => '',
		'text'   => wp_trim_words( get_the_excerpt( $p ), 28 ),
		'url'    => get_permalink( $p ),
		'btn'    => ngondo_t( 'Lire l\'article', 'Read the story' ),
		'pdf'    => '',
		'ad'     => false,
	);
}
?>
<section class="ngd-une" aria-roledescription="carousel" aria-label="<?php echo esc_attr( ngondo_t( 'À la une', 'Top stories' ) ); ?>">
	<div class="ngd-une__grid">
		<div class="ngd-slider" data-ngd-slider>
			<?php foreach ( $slides as $i => $sl ) : ?>
				<article class="ngd-slide<?php echo 0 === $i ? ' is-active' : ''; ?><?php echo $sl['ad'] ? ' is-ad' : ''; ?>" role="group" aria-roledescription="slide" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' / ' . count( $slides ) ); ?>" style="--img:url(<?php echo esc_url( $sl['img'] ); ?>)"<?php echo 0 === $i ? '' : ' aria-hidden="true"'; ?>>
					<a class="ngd-slide__media" href="<?php echo esc_url( $sl['url'] ); ?>" tabindex="-1" aria-hidden="true"></a>
					<div class="ngd-slide__in">
						<span class="ngd-eyebrow"><?php echo esc_html( $sl['kicker'] ); ?></span>
						<h2 class="ngd-slide__title"><?php echo $sl['ad'] ? '<span class="ngd-gradtext">' . esc_html( $sl['title'] ) . '</span>' : esc_html( $sl['title'] ); ?></h2>
						<?php if ( $sl['script'] ) : ?><p class="ngd-hero__script"><?php echo esc_html( $sl['script'] ); ?></p><?php endif; ?>
						<p class="ngd-slide__text"><?php echo esc_html( $sl['text'] ); ?></p>
						<div class="ngd-hero__actions">
							<a class="ngd-btn ngd-btn--orange ngd-btn--lg" href="<?php echo esc_url( $sl['url'] ); ?>"><?php echo esc_html( $sl['btn'] ); ?></a>
							<?php if ( $sl['pdf'] ) : ?><a class="ngd-btn ngd-btn--glass ngd-btn--lg" href="<?php echo esc_url( $mag_url . '#recevoir' ); ?>"><?php echo esc_html( ngondo_t( 'Recevoir par e-mail', 'Get it by email' ) ); ?></a><?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
			<div class="ngd-slider__nav">
				<button type="button" class="ngd-slider__arrow" data-prev aria-label="<?php echo esc_attr( ngondo_t( 'Précédent', 'Previous' ) ); ?>">←</button>
				<div class="ngd-slider__dots">
					<?php foreach ( $slides as $i => $sl ) : ?>
						<button type="button" class="ngd-slider__dot<?php echo 0 === $i ? ' is-active' : ''; ?>" data-go="<?php echo (int) $i; ?>" aria-label="<?php echo esc_attr( ( $i + 1 ) . ' / ' . count( $slides ) ); ?>"></button>
					<?php endforeach; ?>
				</div>
				<button type="button" class="ngd-slider__arrow" data-next aria-label="<?php echo esc_attr( ngondo_t( 'Suivant', 'Next' ) ); ?>">→</button>
			</div>
			<span class="ngd-slider__progress" aria-hidden="true"></span>
		</div>
		<?php if ( $mag_url ) : ?>
			<aside class="ngd-magside" aria-label="<?php echo esc_attr( ngondo_t( 'Le magazine', 'The magazine' ) ); ?>">
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Le magazine officiel', 'The official magazine' ) ); ?></span>
				<a class="ngd-magside__cover" href="<?php echo esc_url( $mag_url ); ?>"><?php if ( $mag_cover ) : ?><img src="<?php echo esc_url( $mag_cover ); ?>" alt="<?php echo esc_attr( "Kalat'a Ngondo" ); ?>"><?php endif; ?></a>
				<strong class="ngd-magside__title">Kalat'a Ngondo</strong>
				<span class="ngd-magside__sub"><?php echo esc_html( ngondo_t( 'Décembre 2026 · « Epeñe »', 'December 2026 · “Epeñe”' ) ); ?></span>
				<a class="ngd-btn ngd-btn--orange" href="<?php echo esc_url( $mag_url . '#lire' ); ?>"><?php echo esc_html( ngondo_t( 'Lire en ligne', 'Read online' ) ); ?></a>
				<a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( $mag_url . '#recevoir' ); ?>"><?php echo esc_html( ngondo_t( 'Recevoir par e-mail / WhatsApp', 'Get it by email / WhatsApp' ) ); ?></a>
			</aside>
		<?php endif; ?>
	</div>
	<div class="ngd-kband" aria-hidden="true"></div>
</section>

<?php
$tiles    = array(
	array( get_post_type_archive_link( 'ngondo_canton' ), ngondo_t( 'Les 15 cantons', 'The 15 cantons' ), ngondo_t( 'Chefs, reines et histoire', 'Chiefs, queens and history' ), ngd_scene_image( 'chefs', 2 ) ),
	array( ngondo_page_url( 'patrimoine' ) . '#oracles', ngondo_t( 'Oracles de l\'eau', 'Water oracles' ), ngondo_t( 'Le grand dossier', 'The main feature' ), ngd_scene_image( 'rituels', 1 ) ),
	array( ngondo_page_url( 'programme' ), ngondo_t( 'Programme', 'Programme' ), ngondo_t( 'Dates interactives', 'Interactive dates' ), ngd_scene_image( 'pirogues', 0 ) ),
	array( ngondo_page_url( 'miss-ngondo' ), 'Miss Ngondo', ngondo_t( 'La Tolè 2026', 'The 2026 Tolè' ), ngd_scene_image( 'miss', 0 ) ),
	array( ngondo_page_url( 'mediatheque' ), ngondo_t( 'Médiathèque', 'Media library' ), ngondo_t( 'Photos et NGONDO TV', 'Photos and NGONDO TV' ), ngd_scene_image( 'carnaval', 1 ) ),
	array( $mag_page ? get_permalink( function_exists( 'pll_get_post' ) && pll_get_post( $mag_page->ID ) ? pll_get_post( $mag_page->ID ) : $mag_page ) : ngondo_page_url( 'mediatheque' ), "Kalat'a Ngondo", ngondo_t( 'Le magazine 2026', 'The 2026 magazine' ), ngd_scene_image( 'musique', 0 ) ),
);
?>
<section class="ngd-section ngd-explore" id="explorer">
	<div class="ngd-wrap">
		<div class="ngd-sechead ngd-sechead--center">
			<div>
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Explorer', 'Explore' ) ); ?></span>
				<h2><?php echo esc_html( ngondo_t( 'Entrez dans l\'univers du NGONDO', 'Step into the world of the NGONDO' ) ); ?></h2>
			</div>
		</div>
		<div class="ngd-tiles">
			<?php foreach ( $tiles as $t ) : ?>
				<a class="ngd-tile" href="<?php echo esc_url( $t[0] ); ?>" style="--img:url(<?php echo esc_url( $t[3] ); ?>)">
					<span class="ngd-tile__txt"><small><?php echo esc_html( $t[2] ); ?></small><strong><?php echo esc_html( $t[1] ); ?></strong></span>
					<span class="ngd-tile__go" aria-hidden="true">→</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php
$chefs_cat = array_filter( array( (int) ( get_category_by_slug( 'portraits-des-chefs' )->term_id ?? 0 ), (int) ( get_category_by_slug( 'chiefs-portraits' )->term_id ?? 0 ) ) );
$news      = new WP_Query( array( 'posts_per_page' => 5, 'ignore_sticky_posts' => false, 'no_found_rows' => true, 'category__not_in' => $chefs_cat ) );
if ( $news->have_posts() ) :
	?>
<section class="ngd-section">
	<div class="ngd-wrap">
		<div class="ngd-sechead">
			<h2><?php echo esc_html( ngondo_t( 'Actualités', 'News' ) ); ?></h2>
			<a class="ngd-link" href="<?php echo esc_url( ngondo_page_url( 'actualites' ) ); ?>"><?php echo esc_html( ngondo_t( 'Tous les communiqués', 'All press releases' ) ); ?> <?php echo ngd_icon( 'arrow', 16 ); // phpcs:ignore ?></a>
		</div>
		<div class="ngd-news">
			<?php
			$i = 0;
			while ( $news->have_posts() ) :
				$news->the_post();
				if ( 0 === $i ) :
					get_template_part( 'template-parts/card', null, array( 'variant' => 'lead' ) );
					echo '<div class="ngd-news__side">';
				else :
					get_template_part( 'template-parts/card', null, array( 'variant' => 'row' ) );
				endif;
				$i++;
			endwhile;
			echo '</div>';
			wp_reset_postdata();
			?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
$upcoming = function_exists( 'ngondo_get_events' ) ? ngondo_get_events( array( 'after' => time(), 'limit' => 6 ) ) : array();
$is_past  = false;
if ( ! $upcoming && function_exists( 'ngondo_get_events' ) ) {
	$upcoming = array_reverse( ngondo_get_events( array( 'limit' => 6, 'order' => 'DESC' ) ) );
	$is_past  = true;
}
if ( $upcoming ) :
	$palette = array( '#2a7fa8', '#1e6b45', '#c9920a', '#b8432a', '#7a3b6b', '#1a4a8c' );
	?>
<section class="ngd-band ngd-band--blue">
	<div class="ngd-wrap">
		<div class="ngd-sechead is-light">
			<div>
				<span class="ngd-kicker ngd-kicker--gold"><?php echo esc_html( ngondo_t( 'Programme & activités', 'Programme & activities' ) ); ?></span>
				<h2><?php echo esc_html( $is_past ? ngondo_t( 'Les temps forts de la dernière édition', 'Highlights of the last edition' ) : ngondo_t( 'Les prochains rendez-vous', 'Coming up next' ) ); ?></h2>
			</div>
			<a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( ngondo_page_url( 'programme' ) ); ?>"><?php echo esc_html( ngondo_t( 'Programme complet', 'Full programme' ) ); ?></a>
		</div>
		<div class="ngd-timeline">
			<?php
			foreach ( $upcoming as $k => $ev ) :
				$s = (int) get_post_meta( $ev->ID, 'ngd_start', true );
				$e = (int) get_post_meta( $ev->ID, 'ngd_end', true );
				$t = get_the_terms( $ev, 'ngondo_activity' );
				?>
				<a class="ngd-tl" href="<?php echo esc_url( get_permalink( $ev ) ); ?>" style="--c:<?php echo esc_attr( $palette[ $k % count( $palette ) ] ); ?>">
					<span class="ngd-tl__img" style="background-image:url(<?php echo esc_url( ngd_event_image( $ev, $k ) ); ?>)"></span>
					<span class="ngd-tl__date">
						<b><?php echo esc_html( wp_date( 'j', $s ) ); ?><?php echo ( $e && wp_date( 'Ymd', $e ) !== wp_date( 'Ymd', $s ) ) ? '–' . esc_html( wp_date( 'j', $e ) ) : ''; ?></b>
						<span><?php echo esc_html( wp_date( ( $e && wp_date( 'Ym', $e ) !== wp_date( 'Ym', $s ) ) ? 'M' : 'M Y', $s ) ); ?><?php echo ( $e && wp_date( 'Ym', $e ) !== wp_date( 'Ym', $s ) ) ? ' – ' . esc_html( wp_date( 'M Y', $e ) ) : ''; ?></span>
					</span>
					<span class="ngd-tl__body">
						<?php if ( $t && ! is_wp_error( $t ) ) : ?><small><?php echo esc_html( $t[0]->name ); ?></small><?php endif; ?>
						<strong><?php echo esc_html( get_the_title( $ev ) ); ?></strong>
						<?php $pl = get_post_meta( $ev->ID, 'ngd_place', true ); ?>
						<?php if ( $pl ) : ?><em><?php echo ngd_icon( 'pin', 14 ); // phpcs:ignore ?><?php echo esc_html( $pl ); ?></em><?php endif; ?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
$tv = function_exists( 'ngondo_videos_html' ) ? ngondo_videos_html() : '';
if ( $tv ) :
	?>
<section class="ngd-section ngd-section--dark ngd-tvsec" id="ngondo-tv">
	<div class="ngd-wrap">
		<div class="ngd-sechead is-light">
			<div>
				<span class="ngd-kicker ngd-kicker--gold">NGONDO TV</span>
				<h2><?php echo esc_html( ngondo_t( 'Revivez le NGONDO 2026 en vidéos', 'Relive NGONDO 2026 on video' ) ); ?></h2>
			</div>
			<a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( ngondo_page_url( 'mediatheque' ) ); ?>#videos"><?php echo esc_html( ngondo_t( 'Toutes les vidéos', 'All videos' ) ); ?></a>
		</div>
		<?php echo $tv; // phpcs:ignore ?>
	</div>
</section>
<?php endif; ?>

<?php
$parcours = function_exists( 'ngondo_parcours_html' ) ? ngondo_parcours_html() : '';
if ( $parcours ) :
	?>
<section class="ngd-section ngd-section--sand">
	<div class="ngd-wrap">
		<div class="ngd-sechead">
			<div>
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'La caravane dans les cantons', 'The caravan across the cantons' ) ); ?></span>
				<h2><?php echo esc_html( sprintf( ngondo_t( 'Le parcours du NGONDO %d, canton par canton', 'The NGONDO %d journey, canton by canton' ), ngondo_programme_year() ) ); ?></h2>
			</div>
			<a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( get_post_type_archive_link( 'ngondo_canton' ) ); ?>"><?php echo esc_html( ngondo_t( 'Les 15 cantons', 'The 15 cantons' ) ); ?></a>
		</div>
		<?php echo $parcours; // phpcs:ignore ?>
	</div>
</section>
<?php endif; ?>

<?php
$pres = get_page_by_path( 'mot-du-president' );
if ( $pres && function_exists( 'pll_get_post' ) ) {
	$tr   = pll_get_post( $pres->ID );
	$pres = $tr ? get_post( $tr ) : $pres;
}
if ( $pres && 'publish' === $pres->post_status ) :
	?>
<section class="ngd-section ngd-editorial">
	<div class="ngd-wrap ngd-editorial__in">
		<div class="ngd-editorial__photo">
			<?php
			if ( has_post_thumbnail( $pres ) ) {
				echo get_the_post_thumbnail( $pres, 'ngd-portrait', array( 'loading' => 'lazy' ) );
			}
			?>
		</div>
		<div class="ngd-editorial__text">
			<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Mot du Président', "President's message" ) ); ?></span>
			<h2><?php echo esc_html( get_the_title( $pres ) ); ?></h2>
			<blockquote><?php echo esc_html( has_excerpt( $pres ) ? get_the_excerpt( $pres ) : wp_trim_words( wp_strip_all_tags( $pres->post_content ), 60 ) ); ?></blockquote>
			<a class="ngd-link" href="<?php echo esc_url( get_permalink( $pres ) ); ?>"><?php echo esc_html( ngondo_t( 'Lire le message', 'Read the message' ) ); ?> <?php echo ngd_icon( 'arrow', 16 ); // phpcs:ignore ?></a>
		</div>
	</div>
</section>
<?php endif; ?>

<?php
$pat_url = ngondo_page_url( 'patrimoine' );
$dossier = array(
	array( ngondo_t( 'Le vase sacré', 'The sacred vessel' ), ngondo_t( 'Le réceptacle des doléances du peuple', 'The vessel of the people\'s grievances' ) ),
	array( ngondo_t( 'La pirogue sacrée', 'The sacred canoe' ), ngondo_t( 'Préparée sur l\'île de Jébalè', 'Prepared on Jébalè island' ) ),
	array( ngondo_t( 'Le voyage rituel', 'The ritual journey' ), ngondo_t( 'L\'immersion dans les profondeurs du Wouri', 'Immersion in the depths of the Wouri' ) ),
	array( ngondo_t( 'Le message des oracles', 'The oracles\' message' ), ngondo_t( 'Décrypté et restitué aux populations', 'Deciphered and shared with the people' ) ),
);
?>
<section class="ngd-section ngd-dos">
	<div class="ngd-wrap ngd-dos__in">
		<div class="ngd-dos__media">
			<span class="ngd-dos__img" style="background-image:url(<?php echo esc_url( ngd_scene_image( 'rituels', 3, 'large' ) ); ?>)"></span>
			<div class="ngd-dos__box"><span class="ngd-hero__script">Epeñe</span><strong><?php echo esc_html( ngondo_t( 'Le cœur spirituel du peuple de l\'eau', 'The spiritual heart of the people of the water' ) ); ?></strong></div>
		</div>
		<div class="ngd-dos__text">
			<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Grand dossier', 'Main feature' ) ); ?></span>
			<h2><?php echo esc_html( ngondo_t( 'Le culte des oracles de l\'eau', 'The cult of the water oracles' ) ); ?></h2>
			<p><?php echo esc_html( ngondo_t( 'Inscrit par l\'UNESCO au patrimoine culturel immatériel de l\'humanité en décembre 2024, le rituel se déroule en quatre temps, que le magazine Kalat\'a Ngondo raconte pas à pas.', 'Inscribed by UNESCO on the list of the intangible cultural heritage of humanity in December 2024, the ritual unfolds in four stages, told step by step in the Kalat\'a Ngondo magazine.' ) ); ?></p>
			<ol class="ngd-numlist">
				<?php foreach ( $dossier as $i => $d ) : ?>
					<li><span>0<?php echo (int) $i + 1; ?>.</span><strong><?php echo esc_html( $d[0] ); ?></strong><small><?php echo esc_html( $d[1] ); ?></small></li>
				<?php endforeach; ?>
			</ol>
			<a class="ngd-btn ngd-btn--orange" href="<?php echo esc_url( $pat_url ); ?>#oracles"><?php echo esc_html( ngondo_t( 'Lire le dossier', 'Read the feature' ) ); ?></a>
		</div>
	</div>
</section>

<?php $chefs_html = function_exists( 'ngondo_chefs_html' ) ? ngondo_chefs_html() : ''; ?>
<?php if ( $chefs_html ) : ?>
<section class="ngd-section ngd-section--ink ngd-chefsec">
	<div class="ngd-wrap">
		<div class="ngd-sechead is-light">
			<div>
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Les gardiens de la tradition', 'The guardians of tradition' ) ); ?></span>
				<h2><?php echo esc_html( ngondo_t( 'Les 15 cantons et leurs chefs', 'The 15 cantons and their chiefs' ) ); ?></h2>
			</div>
			<a class="ngd-btn ngd-btn--orange" href="<?php echo esc_url( get_post_type_archive_link( 'ngondo_canton' ) ); ?>"><?php echo esc_html( ngondo_t( 'Tous les cantons', 'All cantons' ) ); ?></a>
		</div>
		<?php echo $chefs_html; // phpcs:ignore ?>
	</div>
</section>
<?php endif; ?>

<?php if ( $mag_page ) : ?>
<section class="ngd-banner" style="--img:url(<?php echo esc_url( ngd_scene_image( 'carnaval', 4, 'ngd-hero' ) ); ?>)">
	<div class="ngd-wrap">
		<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Le magazine', 'The magazine' ) ); ?></span>
		<h2><?php echo esc_html( ngondo_t( 'Kalat\'a Ngondo : l\'édition 2026 racontée par ceux qui la vivent.', 'Kalat\'a Ngondo: the 2026 edition told by those who live it.' ) ); ?></h2>
		<a class="ngd-btn ngd-btn--orange ngd-btn--lg" href="<?php echo esc_url( $tiles[5][0] ); ?>"><?php echo esc_html( ngondo_t( 'Découvrir le magazine', 'Discover the magazine' ) ); ?></a>
	</div>
</section>
<?php endif; ?>

<section class="ngd-section">
	<div class="ngd-wrap">
		<div class="ngd-sechead">
			<div>
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Patrimoine & histoire', 'Heritage & history' ) ); ?></span>
				<h2><?php echo esc_html( ngondo_t( 'Un patrimoine vivant, reconnu par l\'UNESCO', 'A living heritage recognised by UNESCO' ) ); ?></h2>
			</div>
		</div>
		<div class="ngd-heritage">
			<a class="ngd-heritage__item is-unesco" href="<?php echo esc_url( ngondo_page_url( 'le-ngondo' ) ); ?>">
				<span class="ngd-heritage__big">UNESCO</span>
				<strong><?php echo esc_html( ngondo_t( 'Patrimoine culturel immatériel', 'Intangible cultural heritage' ) ); ?></strong>
				<small><?php echo esc_html( ngondo_t( 'Ce que représente le NGONDO pour l\'humanité', 'What the NGONDO means for humanity' ) ); ?></small>
			</a>
			<a class="ngd-heritage__item" href="<?php echo esc_url( ngondo_page_url( 'patrimoine' ) ); ?>" style="--img:url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/ceremonie-jengu.jpg' ); ?>)">
				<strong><?php echo esc_html( ngondo_t( 'Le culte des oracles de l\'eau', 'The cult of the water oracles' ) ); ?></strong>
				<small><?php echo esc_html( ngondo_t( 'Le rituel central sur le Wouri', 'The central ritual on the Wouri' ) ); ?></small>
			</a>
			<a class="ngd-heritage__item" href="<?php echo esc_url( ngondo_page_url( 'patrimoine' ) ); ?>" style="--img:url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/danses-traditionnelles.jpg' ); ?>)">
				<strong><?php echo esc_html( ngondo_t( 'Danses, lutte et pirogues', 'Dances, wrestling and canoes' ) ); ?></strong>
				<small><?php echo esc_html( ngondo_t( 'Les grandes traditions populaires', 'The great popular traditions' ) ); ?></small>
			</a>
			<a class="ngd-heritage__item" href="<?php echo esc_url( ngondo_page_url( 'mediatheque' ) ); ?>" style="--img:url(<?php echo esc_url( get_template_directory_uri() . '/assets/img/foule-wouri.jpg' ); ?>)">
				<strong><?php echo esc_html( ngondo_t( 'Messages des eaux et archives', 'Messages from the waters & archives' ) ); ?></strong>
				<small><?php echo esc_html( ngondo_t( 'La mémoire des éditions', 'The memory of past editions' ) ); ?></small>
			</a>
		</div>
	</div>
</section>

<?php
$gallery = get_posts(
	array(
		'post_type'   => 'attachment',
		'post_status' => 'inherit',
		'numberposts' => 9,
		'meta_key'    => 'ngd_gallery',
		'meta_value'  => '1',
		'orderby'     => 'rand',
		'lang'        => '',
	)
);
if ( count( $gallery ) >= 5 ) :
	?>
<section class="ngd-section ngd-section--dark">
	<div class="ngd-wrap">
		<div class="ngd-sechead is-light">
			<div>
				<span class="ngd-kicker ngd-kicker--gold"><?php echo esc_html( ngondo_t( 'Médiathèque', 'Media library' ) ); ?></span>
				<h2><?php echo esc_html( ngondo_t( 'Le NGONDO en images', 'The NGONDO in pictures' ) ); ?></h2>
			</div>
			<a class="ngd-btn ngd-btn--glass" href="<?php echo esc_url( ngondo_page_url( 'mediatheque' ) ); ?>"><?php echo esc_html( ngondo_t( 'Toutes les galeries', 'All galleries' ) ); ?></a>
		</div>
		<div class="ngd-mosaic">
			<?php foreach ( $gallery as $g ) : ?>
				<a href="<?php echo esc_url( wp_get_attachment_image_url( $g->ID, 'large' ) ); ?>" class="ngd-lightbox" data-caption="<?php echo esc_attr( wp_get_attachment_caption( $g->ID ) ); ?>">
					<?php echo wp_get_attachment_image( $g->ID, 'ngd-card', false, array( 'loading' => 'lazy' ) ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="ngd-section">
	<div class="ngd-wrap ngd-split">
		<div class="ngd-miss">
			<span class="ngd-kicker ngd-kicker--gold">Miss Ngondo</span>
			<h2><?php echo esc_html( ngondo_t( 'Beauté, éloquence et maîtrise de la culture Sawa', 'Beauty, eloquence and mastery of Sawa culture' ) ); ?></h2>
			<p><?php echo esc_html( ngondo_t( 'Découvrez les candidates des cantons et soutenez votre favorite : le vote du public est gratuit, une voix par candidate et par jour.', 'Meet the candidates from the cantons and support your favourite: the public vote is free, one vote per candidate per day.' ) ); ?></p>
			<a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( ngondo_page_url( 'miss-ngondo' ) ); ?>"><?php echo esc_html( ngondo_t( 'Voir les candidates', 'See the candidates' ) ); ?></a>
		</div>
		<div class="ngd-pro">
			<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Espace Pro & exposants', 'Professionals & exhibitors' ) ); ?></span>
			<h2><?php echo esc_html( ngondo_t( 'Exposez, soutenez, couvrez le NGONDO', 'Exhibit, sponsor, cover the NGONDO' ) ); ?></h2>
			<ul class="ngd-pro__list">
				<li><?php echo ngd_icon( 'store', 20 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_t( 'Stands de la foire du NGONDO', 'NGONDO fair stands' ) ); ?></span></li>
				<li><?php echo ngd_icon( 'book', 20 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_t( 'Partenariats et sponsoring', 'Partnerships and sponsorship' ) ); ?></span></li>
				<li><?php echo ngd_icon( 'press', 20 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_t( 'Accréditation presse', 'Press accreditation' ) ); ?></span></li>
			</ul>
			<a class="ngd-btn ngd-btn--blue" href="<?php echo esc_url( ngondo_page_url( 'espace-pro' ) ); ?>"><?php echo esc_html( ngondo_t( 'Accéder à l\'Espace Pro', 'Go to the professionals area' ) ); ?></a>
		</div>
	</div>
</section>

<?php
get_footer();
