<?php
/**
 * Fiche événement du programme.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$id     = get_the_ID();
	$s      = (int) get_post_meta( $id, 'ngd_start', true );
	$place  = get_post_meta( $id, 'ngd_place', true );
	$time   = get_post_meta( $id, 'ngd_time', true );
	$access = get_post_meta( $id, 'ngd_access', true );
	$terms  = get_the_terms( $id, 'ngondo_activity' );
	ngd_page_hero(
		get_the_title(),
		( $terms && ! is_wp_error( $terms ) ) ? $terms[0]->name : ngondo_t( 'Programme', 'Programme' ),
		has_excerpt() ? get_the_excerpt() : '',
		has_post_thumbnail() ? get_the_post_thumbnail_url( null, 'ngd-hero' ) : ''
	);
	?>
	<div class="ngd-wrap ngd-section ngd-event-page">
		<div class="ngd-prose">
			<?php the_content(); ?>
			<?php if ( ! is_front_page() ) { ngd_share_bar(); } ?>
			<?php echo function_exists( 'ngondo_canton_chips' ) ? ngondo_canton_chips( $id ) : ''; // phpcs:ignore ?>
		</div>
		<aside class="ngd-event-card">
			<div><span><?php echo ngd_icon( 'calendar', 20 ); // phpcs:ignore ?></span><p><strong><?php echo esc_html( function_exists( 'ngondo_event_when' ) ? ngondo_event_when( get_post() ) : '' ); ?></strong><?php echo $time ? '<br>' . esc_html( $time ) : ''; ?></p></div>
			<?php if ( $place ) : ?><div><span><?php echo ngd_icon( 'pin', 20 ); // phpcs:ignore ?></span><p><?php echo esc_html( $place ); ?></p></div><?php endif; ?>
			<?php if ( $access ) : ?><div><span><?php echo ngd_icon( 'ticket', 20 ); // phpcs:ignore ?></span><p><?php echo esc_html( $access ); ?></p></div><?php endif; ?>
			<?php if ( $s > time() && function_exists( 'ngondo_gcal_link' ) ) : ?>
				<a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( ngondo_gcal_link( get_post() ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ngondo_t( 'Ajouter à mon agenda', 'Add to my calendar' ) ); ?></a>
			<?php endif; ?>
			<a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( ngondo_page_url( 'programme' ) ); ?>"><?php echo esc_html( ngondo_t( 'Tout le programme', 'Full programme' ) ); ?></a>
		</aside>
	</div>
	<?php
	$reports = function_exists( 'ngondo_master_id' ) ? get_posts( array( 'numberposts' => 3, 'meta_query' => array( array( 'key' => 'ngd_event_link', 'value' => ngondo_master_id( $id ) ) ) ) ) : array(); // phpcs:ignore
	if ( ! $reports && function_exists( 'ngondo_linked_cantons' ) ) {
		foreach ( ngondo_linked_cantons( $id ) as $cid ) {
			$reports = array_merge( $reports, ngondo_canton_content( $cid, 'post', 3 ) );
		}
		$reports = array_slice( $reports, 0, 3 );
	}
	if ( $reports ) :
		?>
		<section class="ngd-section ngd-section--sand">
			<div class="ngd-wrap">
				<div class="ngd-sechead"><h2><?php echo esc_html( ngondo_t( 'Comptes rendus et actualités', 'Reports and news' ) ); ?></h2></div>
				<div class="ngd-grid">
					<?php
					global $post;
					foreach ( $reports as $post ) :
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
endwhile;
get_footer();
