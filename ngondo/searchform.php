<?php $ngd_sid = 'ngd-s-' . wp_unique_id(); ?>
<form role="search" method="get" class="ngd-searchform" action="<?php echo esc_url( function_exists( 'pll_home_url' ) ? pll_home_url() : home_url( '/' ) ); ?>">
	<label for="<?php echo esc_attr( $ngd_sid ); ?>" class="screen-reader-text"><?php echo esc_html( ngondo_t( 'Rechercher', 'Search' ) ); ?></label>
	<input id="<?php echo esc_attr( $ngd_sid ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php echo esc_attr( ngondo_t( 'Rechercher un article, un canton, un événement…', 'Search an article, a canton, an event…' ) ); ?>">
	<button type="submit" class="ngd-btn ngd-btn--blue"><?php echo esc_html( ngondo_t( 'Rechercher', 'Search' ) ); ?></button>
</form>
