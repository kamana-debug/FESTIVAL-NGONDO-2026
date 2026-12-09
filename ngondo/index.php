<?php
/**
 * Liste d'articles : actualités, catégories, recherche.
 */
get_header();

if ( is_home() ) {
	$pp    = get_option( 'page_for_posts' );
	$title = $pp ? get_the_title( $pp ) : ngondo_t( 'Actualités', 'News' );
	ngd_page_hero( $title, ngondo_t( 'Salle de presse', 'Newsroom' ), ngondo_t( 'Communiqués officiels, comptes rendus et articles du NGONDO, publiés ici en priorité.', 'Official press releases, reports and articles from the NGONDO, published here first.' ) );
} elseif ( is_search() ) {
	/* translators: %s = recherche */
	ngd_page_hero( sprintf( ngondo_t( 'Résultats pour « %s »', 'Results for “%s”' ), get_search_query() ), ngondo_t( 'Recherche', 'Search' ) );
} else {
	ngd_page_hero( wp_strip_all_tags( get_the_archive_title() ), ngondo_t( 'Archives', 'Archive' ), wp_strip_all_tags( get_the_archive_description() ) );
}
?>
<div class="ngd-wrap ngd-section">
	<?php
	if ( is_home() || is_category() ) {
		$cats = get_categories( array( 'hide_empty' => true ) );
		if ( count( $cats ) > 1 ) {
			echo '<nav class="ngd-chips" aria-label="' . esc_attr( ngondo_t( 'Rubriques', 'Sections' ) ) . '">';
			$pp = get_option( 'page_for_posts' );
			if ( $pp && function_exists( 'pll_get_post' ) && pll_get_post( $pp ) ) {
				$pp = pll_get_post( $pp );
			}
			echo '<a class="ngd-chip' . ( is_home() ? ' is-active' : '' ) . '" href="' . esc_url( $pp ? get_permalink( $pp ) : home_url( '/' ) ) . '">' . esc_html( ngondo_t( 'Tout', 'All' ) ) . '</a>';
			foreach ( $cats as $c ) {
				echo '<a class="ngd-chip' . ( is_category( $c->term_id ) ? ' is-active' : '' ) . '" href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '</a>';
			}
			echo '</nav>';
		}
	}
	if ( have_posts() ) :
		echo '<div class="ngd-grid">';
		while ( have_posts() ) :
			the_post();
			if ( 'post' === get_post_type() ) {
				get_template_part( 'template-parts/card' );
			} else {
				?>
				<article class="ngd-card ngd-card--grid">
					<div class="ngd-card__body">
						<div class="ngd-card__meta"><span class="ngd-card__cat"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></span></div>
						<h3 class="ngd-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<p class="ngd-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
					</div>
				</article>
				<?php
			}
		endwhile;
		echo '</div>';
		the_posts_pagination( array( 'prev_text' => '←', 'next_text' => '→', 'class' => 'ngd-pagination' ) );
	else :
		echo '<div class="ngd-empty">' . esc_html( ngondo_t( 'Aucun contenu pour le moment.', 'Nothing here yet.' ) ) . '</div>';
		get_search_form();
	endif;
	?>
</div>
<?php
get_footer();
