<?php
/**
 * Bandeau « À la une » (messages des réglages, sinon derniers articles).
 */
$lines = array_filter( array_map( 'trim', explode( "\n", (string) ngondo_opt_l( 'ticker', '' ) ) ) );
$items = array();
if ( $lines ) {
	foreach ( $lines as $l ) {
		$items[] = array( $l, '' );
	}
} else {
	foreach ( get_posts( array( 'numberposts' => 6, 'ignore_sticky_posts' => false ) ) as $p ) {
		$items[] = array( get_the_title( $p ), get_permalink( $p ) );
	}
}
if ( ! $items ) {
	return;
}
?>
<div class="ngd-ticker" aria-label="<?php echo esc_attr( ngondo_t( 'À la une', 'Top stories' ) ); ?>">
	<div class="ngd-wrap ngd-ticker__in">
		<span class="ngd-ticker__label"><?php echo esc_html( ngondo_t( 'À LA UNE', 'TOP STORIES' ) ); ?></span>
		<div class="ngd-ticker__track">
			<ul class="ngd-ticker__list">
				<?php for ( $r = 0; $r < 2; $r++ ) : ?>
					<?php foreach ( $items as $it ) : ?>
						<li<?php echo $r ? ' aria-hidden="true"' : ''; ?>>
							<?php if ( $it[1] ) : ?>
								<a href="<?php echo esc_url( $it[1] ); ?>"<?php echo $r ? ' tabindex="-1"' : ''; ?>><?php echo esc_html( $it[0] ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $it[0] ); ?>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				<?php endfor; ?>
			</ul>
		</div>
	</div>
</div>
