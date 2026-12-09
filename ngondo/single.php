<?php
/**
 * Article / communiqué.
 */
get_header();
while ( have_posts() ) :
	the_post();
	$cat = ngd_primary_cat();
	?>
	<article <?php post_class( 'ngd-article' ); ?>>
		<header class="ngd-article__head">
			<div class="ngd-wrap ngd-wrap--narrow">
				<?php ngd_breadcrumb(); ?>
				<?php if ( $cat ) : ?><a class="ngd-kicker" href="<?php echo esc_url( get_category_link( $cat ) ); ?>"><?php echo esc_html( $cat->name ); ?></a><?php endif; ?>
				<h1 class="ngd-article__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="ngd-article__lead"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
				<div class="ngd-article__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time>
					<span>·</span>
					<span><?php echo esc_html( ngondo_t( 'Service communication du NGONDO', 'NGONDO communication office' ) ); ?></span>
				</div>
				<?php echo function_exists( 'ngondo_canton_chips' ) ? ngondo_canton_chips( get_the_ID() ) : ''; // phpcs:ignore ?>
			</div>
		</header>
		<?php if ( has_post_thumbnail() ) : ?>
			<figure class="ngd-article__cover ngd-wrap">
				<?php the_post_thumbnail( 'ngd-hero', array( 'loading' => 'eager' ) ); ?>
				<?php $cap = get_the_post_thumbnail_caption(); ?>
				<?php if ( $cap ) : ?><figcaption><?php echo esc_html( $cap ); ?></figcaption><?php endif; ?>
			</figure>
		<?php endif; ?>
		<div class="ngd-wrap ngd-wrap--narrow ngd-prose">
			<?php the_content(); ?>
		</div>
		<footer class="ngd-wrap ngd-wrap--narrow ngd-article__foot">
			<div class="ngd-share">
				<span><?php echo esc_html( ngondo_t( 'Partager', 'Share' ) ); ?></span>
				<?php $u = rawurlencode( get_permalink() ); $t = rawurlencode( get_the_title() ); ?>
				<a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo esc_attr( $u ); ?>" target="_blank" rel="noopener">Facebook</a>
				<a href="https://wa.me/?text=<?php echo esc_attr( $t . '%20' . $u ); ?>" target="_blank" rel="noopener">WhatsApp</a>
				<a href="https://twitter.com/intent/tweet?url=<?php echo esc_attr( $u ); ?>&amp;text=<?php echo esc_attr( $t ); ?>" target="_blank" rel="noopener">X</a>
				<a href="mailto:?subject=<?php echo esc_attr( $t ); ?>&amp;body=<?php echo esc_attr( $u ); ?>">E-mail</a>
			</div>
		</footer>
	</article>
	<?php
	$linked_ev = array();
	if ( function_exists( 'ngondo_master_id' ) ) {
		$ev_id = (int) get_post_meta( get_the_ID(), 'ngd_event_link', true );
		if ( $ev_id && function_exists( 'pll_get_post' ) ) {
			$ev_id = (int) pll_get_post( $ev_id, ngondo_lang() );
		}
		if ( $ev_id && 'publish' === get_post_status( $ev_id ) ) {
			$linked_ev[] = get_post( $ev_id );
		}
		foreach ( ngondo_linked_cantons( get_the_ID() ) as $cid ) {
			foreach ( ngondo_canton_content( $cid, 'ngondo_event', 3 ) as $e ) {
				if ( ! in_array( $e->ID, wp_list_pluck( $linked_ev, 'ID' ), true ) ) {
					$linked_ev[] = $e;
				}
			}
		}
		$linked_ev = array_slice( $linked_ev, 0, 3 );
	}
	if ( $linked_ev ) :
		?>
		<section class="ngd-wrap ngd-wrap--narrow ngd-related-ev">
			<h2><?php echo esc_html( ngondo_t( 'Au programme', 'On the programme' ) ); ?></h2>
			<div class="ngd-evlist">
				<?php foreach ( $linked_ev as $ev ) : $st = (int) get_post_meta( $ev->ID, 'ngd_start', true ); ?>
					<a class="ngd-evcard<?php echo $st < time() ? ' is-done' : ''; ?>" href="<?php echo esc_url( get_permalink( $ev ) ); ?>">
						<span class="ngd-evcard__date"><strong><?php echo esc_html( wp_date( 'j', $st ) ); ?></strong><?php echo esc_html( wp_date( 'M Y', $st ) ); ?></span>
						<span class="ngd-evcard__body"><strong><?php echo esc_html( get_the_title( $ev ) ); ?></strong><span><?php echo esc_html( (string) get_post_meta( $ev->ID, 'ngd_place', true ) ); ?></span></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	endif;
	$related = get_posts( array( 'numberposts' => 3, 'post__not_in' => array( get_the_ID() ), 'category__in' => $cat ? array( $cat->term_id ) : array() ) );
	if ( $related ) :
		?>
		<section class="ngd-section ngd-section--sand">
			<div class="ngd-wrap">
				<div class="ngd-sechead"><h2><?php echo esc_html( ngondo_t( 'À lire aussi', 'Read also' ) ); ?></h2></div>
				<div class="ngd-grid">
					<?php
					global $post;
					foreach ( $related as $post ) :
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
