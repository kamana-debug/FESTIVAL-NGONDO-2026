<?php
/**
 * Fiche candidate Miss Ngondo.
 */
get_header();
while ( have_posts() ) :
	the_post();
	ngd_page_hero( get_the_title(), 'Miss Ngondo', (string) get_post_meta( get_the_ID(), 'ngd_canton', true ) );
	?>
	<div class="ngd-wrap ngd-section ngd-canton-page">
		<div class="ngd-canton-page__main ngd-prose"><?php the_content(); ?></div>
		<aside class="ngd-canton-page__side">
			<div class="ngd-chief">
				<?php the_post_thumbnail( 'ngd-portrait', array( 'alt' => esc_attr( get_the_title() ) ) ); ?>
				<div class="ngd-chief__body">
					<strong><?php the_title(); ?></strong>
					<span><?php echo esc_html( get_post_meta( get_the_ID(), 'ngd_canton', true ) ); ?></span>
				</div>
			</div>
			<a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( ngondo_page_url( 'miss-ngondo' ) ); ?>"><?php echo esc_html( ngondo_t( 'Voter pour les candidates', 'Vote for the candidates' ) ); ?></a>
		</aside>
	</div>
	<?php
endwhile;
get_footer();
