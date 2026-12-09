<?php
/**
 * Fiche canton.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$id    = get_the_ID();
	$chief = get_post_meta( $id, 'ngd_chief', true );
	$ctit  = get_post_meta( $id, 'ngd_chief_title', true );
	$n     = (int) get_post_meta( $id, 'ngd_order', true );
	$stats = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $id, 'ngd_stats', true ) ) ) );
	ngd_page_hero(
		get_the_title(),
		$n ? sprintf( ngondo_t( 'Canton %d sur 15 · Peuple Sawa', 'Canton %d of 15 · Sawa people' ), $n ) : ngondo_t( 'Peuple Sawa', 'Sawa people' ),
		trim( $chief . ( $ctit ? ' — ' . $ctit : '' ) ),
		( has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'ngd-hero' ) : get_template_directory_uri() . '/assets/img/foule-wouri.jpg' )
	);
	$reine   = (int) get_post_meta( $id, 'ngd_reine', true );
	$reine_l = (string) get_post_meta( $id, 'ngd_reine_label', true );
	$badge   = (string) get_post_meta( $id, 'ngd_badge', true );
	$portrait = function_exists( 'ngondo_canton_content' ) ? get_posts( array( 'numberposts' => 1, 'category_name' => 'fr' === ngondo_lang() ? 'portraits-des-chefs' : 'chiefs-portraits', 'meta_query' => array( array( 'key' => 'ngd_canton_link', 'value' => ngondo_master_id( $id ) ) ) ) ) : array(); // phpcs:ignore
	?>
	<div class="ngd-wrap ngd-section ngd-canton-page">
		<div class="ngd-canton-page__main ngd-prose">
			<?php the_content(); ?>
			<?php if ( ! is_front_page() ) { ngd_share_bar(); } ?>
		</div>
		<aside class="ngd-canton-page__side">
			<div class="ngd-chief">
				<?php the_post_thumbnail( 'ngd-portrait', array( 'loading' => 'eager', 'alt' => esc_attr( $chief ) ) ); ?>
				<div class="ngd-chief__body">
					<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Autorité traditionnelle', 'Traditional authority' ) ); ?></span>
					<strong><?php echo esc_html( $chief ); ?></strong>
					<span><?php echo esc_html( $ctit ); ?></span>
					<?php if ( $badge ) : ?><span class="ngd-chip"><?php echo esc_html( $badge ); ?></span><?php endif; ?>
					<?php if ( $portrait ) : ?><a class="ngd-btn ngd-btn--orange ngd-btn--sm" href="<?php echo esc_url( get_permalink( $portrait[0] ) ); ?>"><?php echo esc_html( ngondo_t( 'Lire le portrait du chef', 'Read the chief\'s portrait' ) ); ?></a><?php endif; ?>
				</div>
			</div>
			<?php if ( $reine ) : ?>
				<figure class="ngd-reine">
					<a class="ngd-lightbox" href="<?php echo esc_url( wp_get_attachment_image_url( $reine, 'large' ) ); ?>" data-caption="<?php echo esc_attr( $reine_l ); ?>"><?php echo wp_get_attachment_image( $reine, 'ngd-portrait', false, array( 'loading' => 'lazy', 'alt' => esc_attr( $reine_l ) ) ); ?></a>
					<figcaption><span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'La Reine', 'The Queen' ) ); ?></span><?php echo esc_html( $reine_l ); ?></figcaption>
				</figure>
			<?php endif; ?>
			<?php if ( $stats ) : ?>
				<dl class="ngd-stats">
					<?php
					foreach ( $stats as $s ) :
						$parts = array_map( 'trim', explode( '|', $s, 2 ) );
						?>
						<div><dt><?php echo esc_html( $parts[0] ); ?></dt><dd><?php echo esc_html( isset( $parts[1] ) ? $parts[1] : '' ); ?></dd></div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>
		</aside>
	</div>
	<?php
	$c_events = function_exists( 'ngondo_canton_content' ) ? ngondo_canton_content( $id, 'ngondo_event', 8 ) : array();
	$c_posts  = function_exists( 'ngondo_canton_content' ) ? ngondo_canton_content( $id, 'post', 6 ) : array();
	$c_photos = function_exists( 'ngondo_canton_content' ) ? ngondo_canton_content( $id, 'attachment', 24 ) : array();
	if ( $c_events ) :
		?>
		<section class="ngd-section ngd-section--sand">
			<div class="ngd-wrap">
				<div class="ngd-sechead">
					<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Activités', 'Activities' ) ); ?></span>
					<h2><?php echo esc_html( sprintf( ngondo_t( '%s au fil du NGONDO', '%s through the NGONDO' ), get_the_title() ) ); ?></h2>
				</div>
				<div class="ngd-evlist">
					<?php
					foreach ( $c_events as $ev ) :
						$st = (int) get_post_meta( $ev->ID, 'ngd_start', true );
						?>
						<a class="ngd-evcard<?php echo $st < time() ? ' is-done' : ''; ?>" href="<?php echo esc_url( get_permalink( $ev ) ); ?>">
							<span class="ngd-evcard__date"><strong><?php echo esc_html( wp_date( 'j', $st ) ); ?></strong><?php echo esc_html( wp_date( 'M Y', $st ) ); ?></span>
							<span class="ngd-evcard__body">
								<strong><?php echo esc_html( get_the_title( $ev ) ); ?></strong>
								<span><?php echo esc_html( (string) get_post_meta( $ev->ID, 'ngd_place', true ) ); ?></span>
								<em><?php echo esc_html( wp_trim_words( get_the_excerpt( $ev ), 26 ) ); ?></em>
							</span>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	endif;
	$c_slug = preg_replace( '/-en$/', '', get_post_field( 'post_name', $id ) );
	$c_tv   = function_exists( 'ngondo_videos_html' ) ? ngondo_videos_html( $c_slug ) : '';
	if ( $c_tv ) :
		?>
		<section class="ngd-section ngd-section--dark">
			<div class="ngd-wrap">
				<div class="ngd-sechead is-light"><div><span class="ngd-kicker ngd-kicker--gold">NGONDO TV</span><h2><?php echo esc_html( ngondo_t( 'Le canton en vidéos', 'The canton on video' ) ); ?></h2></div></div>
				<?php echo $c_tv; // phpcs:ignore ?>
			</div>
		</section>
		<?php
	endif;
	if ( $c_posts ) :
		?>
		<section class="ngd-section">
			<div class="ngd-wrap">
				<div class="ngd-sechead">
					<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Actualités', 'News' ) ); ?></span>
					<h2><?php echo esc_html( ngondo_t( 'Ce que la presse et le NGONDO en disent', 'What the NGONDO and the press report' ) ); ?></h2>
				</div>
				<div class="ngd-grid">
					<?php
					global $post;
					foreach ( $c_posts as $post ) :
						setup_postdata( $post );
						get_template_part( 'template-parts/card' );
					endforeach;
					wp_reset_postdata();
					?>
				</div>
			</div>
		</section>
		<?php
	endif;
	if ( $c_photos ) :
		?>
		<section class="ngd-section ngd-section--dark">
			<div class="ngd-wrap">
				<div class="ngd-sechead">
					<span class="ngd-kicker ngd-kicker--gold"><?php echo esc_html( ngondo_t( 'Images', 'Pictures' ) ); ?></span>
					<h2><?php echo esc_html( ngondo_t( 'Le canton en images', 'The canton in pictures' ) ); ?></h2>
				</div>
				<div class="ngd-galerie__grid">
					<?php foreach ( $c_photos as $ph ) : ?>
						<a class="ngd-galerie__item ngd-lightbox" href="<?php echo esc_url( wp_get_attachment_image_url( $ph->ID, 'large' ) ); ?>" data-caption="<?php echo esc_attr( wp_get_attachment_caption( $ph->ID ) ); ?>">
							<?php echo wp_get_attachment_image( $ph->ID, 'ngd-square', false, array( 'loading' => 'lazy' ) ); ?>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	endif;
	?>
	<?php
	$prev = get_adjacent_post( false, '', true );
	$next = get_adjacent_post( false, '', false );
	$all  = get_posts( array( 'post_type' => 'ngondo_canton', 'numberposts' => 13, 'orderby' => array( 'menu_order' => 'ASC' ), 'fields' => 'ids' ) );
	$pos  = array_search( $id, $all, true );
	$prev = false !== $pos && $pos > 0 ? $all[ $pos - 1 ] : end( $all );
	$next = false !== $pos && $pos < count( $all ) - 1 ? $all[ $pos + 1 ] : reset( $all );
	?>
	<nav class="ngd-wrap ngd-pager" aria-label="<?php echo esc_attr( ngondo_t( 'Autres cantons', 'Other cantons' ) ); ?>">
		<?php if ( $prev && $prev !== $id ) : ?><a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( get_permalink( $prev ) ); ?>">← <?php echo esc_html( get_the_title( $prev ) ); ?></a><?php endif; ?>
		<a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( get_post_type_archive_link( 'ngondo_canton' ) ); ?>"><?php echo esc_html( ngondo_t( 'Les 15 cantons', 'All 15 cantons' ) ); ?></a>
		<?php if ( $next && $next !== $id ) : ?><a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( get_permalink( $next ) ); ?>"><?php echo esc_html( get_the_title( $next ) ); ?> →</a><?php endif; ?>
	</nav>
	<?php
endwhile;
get_footer();
