<?php
/**
 * Carte d'article. Variantes : lead (grande), row (ligne), grid (défaut).
 */
$variant = isset( $args['variant'] ) ? $args['variant'] : 'grid';
$cat     = ngd_primary_cat();
$size    = 'lead' === $variant ? 'large' : 'ngd-card';
?>
<article <?php post_class( 'ngd-card ngd-card--' . $variant ); ?>>
	<a class="ngd-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail() ) {
			the_post_thumbnail( $size, array( 'loading' => 'lead' === $variant ? 'eager' : 'lazy', 'alt' => '' ) );
		} else {
			echo '<span class="ngd-card__ph">' . ngd_icon( 'waves', 40 ) . '</span>'; // phpcs:ignore
		}
		?>
	</a>
	<div class="ngd-card__body">
		<div class="ngd-card__meta">
			<?php if ( $cat ) : ?><a class="ngd-card__cat" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
			<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
		</div>
		<h3 class="ngd-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<?php if ( 'row' !== $variant ) : ?>
			<p class="ngd-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
	</div>
</article>
