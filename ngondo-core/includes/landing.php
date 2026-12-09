<?php
/**
 * Fenêtre d'accueil (actualité ou appel à l'action) affichée à l'arrivée sur le site.
 * Réglée dans NGONDO > Réglages > Fenêtre d'accueil.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ngondo_landing_active() {
	if ( '1' !== ngondo_opt( 'landing_on', '' ) || is_admin() ) {
		return false;
	}
	$now = time();
	$s   = (int) ngondo_opt( 'landing_start', 0 );
	$e   = (int) ngondo_opt( 'landing_end', 0 );
	if ( ( $s && $now < $s ) || ( $e && $now > $e ) ) {
		return false;
	}
	return '' !== ngondo_opt_l( 'landing_title', '' );
}

add_action( 'wp_footer', function () {
	if ( ! ngondo_landing_active() ) {
		return;
	}
	/* Pas d'annonce du magazine sur la page du magazine elle-même. */
	if ( is_page() && in_array( get_post_field( 'post_name', get_queried_object_id() ), array( 'magazine', 'magazine-en' ), true ) ) {
		return;
	}
	$img  = ngondo_opt( 'landing_image', '' );
	$link = ngondo_opt( 'landing_link', '' );
	$btn  = ngondo_opt_l( 'landing_btn', '' );
	$freq = ngondo_opt( 'landing_freq', 'day' );
	$ver  = ngondo_opt( 'landing_version', '1' );
	$dly  = max( 0, (int) ngondo_opt( 'landing_delay', 0 ) );
	$l2   = ngondo_opt( 'landing_link2', '' );
	$b2   = ngondo_opt_l( 'landing_btn2', '' );
	?>
	<div class="ngd-landing" id="ngd-landing" role="dialog" aria-modal="true" aria-labelledby="ngd-landing-title" hidden data-freq="<?php echo esc_attr( $freq ); ?>" data-version="<?php echo esc_attr( $ver ); ?>" data-delay="<?php echo (int) $dly; ?>">
		<div class="ngd-landing__backdrop" data-close></div>
		<div class="ngd-landing__box">
			<button type="button" class="ngd-landing__close" data-close aria-label="<?php echo esc_attr( ngondo_t( 'Fermer', 'Close' ) ); ?>">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
			</button>
			<?php if ( $img ) : ?>
				<div class="ngd-landing__media"><img src="<?php echo esc_url( $img ); ?>" alt="" loading="lazy"></div>
			<?php endif; ?>
			<div class="ngd-landing__body">
				<?php $k = ngondo_opt_l( 'landing_kicker', '' ); ?>
				<?php if ( $k ) : ?><span class="ngd-kicker"><?php echo esc_html( $k ); ?></span><?php endif; ?>
				<h2 id="ngd-landing-title"><?php echo esc_html( ngondo_opt_l( 'landing_title', '' ) ); ?></h2>
				<p><?php echo nl2br( esc_html( ngondo_opt_l( 'landing_text', '' ) ) ); ?></p>
				<div class="ngd-landing__actions">
					<?php if ( $link && $btn ) : ?>
						<a class="ngd-btn ngd-btn--orange" href="<?php echo esc_url( $link ); ?>"><?php echo esc_html( $btn ); ?></a>
					<?php endif; ?>
					<?php if ( $l2 && $b2 ) : ?>
						<a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( $l2 ); ?>"><?php echo esc_html( $b2 ); ?></a>
					<?php endif; ?>
					<button type="button" class="ngd-btn ngd-btn--ghost" data-close><?php echo esc_html( ngondo_t( 'Continuer vers le site', 'Continue to the website' ) ); ?></button>
				</div>
			</div>
		</div>
	</div>
	<?php
}, 5 );
