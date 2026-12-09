<?php
/**
 * Page standard.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$img = has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'ngd-hero' ) : '';
	ngd_page_hero( get_the_title(), (string) get_post_meta( get_the_ID(), 'ngd_kicker', true ), has_excerpt() ? get_the_excerpt() : '', $img );
	?>
	<div class="ngd-wrap ngd-section">
		<div class="ngd-prose ngd-prose--page">
			<?php the_content(); ?>
			<?php if ( ! is_front_page() ) { ngd_share_bar(); } ?>
		</div>
	</div>
	<?php
endwhile;
get_footer();
