<?php
/**
 * Programme interactif (pastilles de dates + filtres) et compte à rebours.
 * Shortcodes : [ngondo_programme], [ngondo_countdown]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Événements triés par date de début. */
function ngondo_get_events( $args = array() ) {
	$q = array(
		'post_type'      => 'ngondo_event',
		'posts_per_page' => isset( $args['limit'] ) ? (int) $args['limit'] : 200,
		'meta_key'       => 'ngd_start',
		'orderby'        => 'meta_value_num',
		'order'          => isset( $args['order'] ) ? $args['order'] : 'ASC',
		'no_found_rows'  => true,
	);
	$meta = array();
	if ( ! empty( $args['after'] ) ) {
		$meta[] = array( 'key' => 'ngd_start', 'value' => (int) $args['after'], 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	if ( ! empty( $args['year'] ) ) {
		$y      = (int) $args['year'];
		$from   = ( new DateTimeImmutable( $y . '-01-01 00:00', wp_timezone() ) )->getTimestamp();
		$to     = ( new DateTimeImmutable( ( $y + 1 ) . '-01-01 00:00', wp_timezone() ) )->getTimestamp();
		$meta[] = array( 'key' => 'ngd_start', 'value' => array( $from, $to ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' );
	}
	if ( $meta ) {
		$q['meta_query'] = $meta;
	}
	return get_posts( $q );
}

/** Prochaine échéance pour le compte à rebours : [timestamp, libellé] ou null. */
function ngondo_next_target() {
	$next = ngondo_get_events( array( 'after' => time(), 'limit' => 1 ) );
	if ( $next ) {
		return array( (int) get_post_meta( $next[0]->ID, 'ngd_start', true ), get_the_title( $next[0] ) );
	}
	$d = (int) ngondo_opt( 'next_date', 0 );
	if ( $d > time() ) {
		return array( $d, ngondo_t( 'Apothéose sur les berges du Wouri', 'Grand finale on the banks of the Wouri' ) );
	}
	return null;
}

/** Année d'édition à afficher dans le programme. */
function ngondo_programme_year() {
	$next = ngondo_get_events( array( 'after' => time(), 'limit' => 1 ) );
	if ( $next ) {
		return (int) wp_date( 'Y', (int) get_post_meta( $next[0]->ID, 'ngd_start', true ) );
	}
	$last = ngondo_get_events( array( 'limit' => 1, 'order' => 'DESC' ) );
	if ( $last ) {
		return (int) wp_date( 'Y', (int) get_post_meta( $last[0]->ID, 'ngd_start', true ) );
	}
	return (int) wp_date( 'Y' );
}

/** Lien « Ajouter à Google Agenda ». */
function ngondo_gcal_link( $post ) {
	$s = (int) get_post_meta( $post->ID, 'ngd_start', true );
	$e = (int) get_post_meta( $post->ID, 'ngd_end', true );
	if ( ! $e || $e < $s ) {
		$e = $s + 2 * HOUR_IN_SECONDS;
	}
	return add_query_arg(
		array(
			'action'   => 'TEMPLATE',
			'text'     => rawurlencode( 'NGONDO — ' . get_the_title( $post ) ),
			'dates'    => gmdate( 'Ymd\THis\Z', $s ) . '/' . gmdate( 'Ymd\THis\Z', $e ),
			'location' => rawurlencode( (string) get_post_meta( $post->ID, 'ngd_place', true ) ),
			'details'  => rawurlencode( get_permalink( $post ) ),
		),
		'https://calendar.google.com/calendar/render'
	);
}

/** Libellé de date d'un événement (gère les périodes longues). */
function ngondo_event_when( $post ) {
	$s = (int) get_post_meta( $post->ID, 'ngd_start', true );
	$e = (int) get_post_meta( $post->ID, 'ngd_end', true );
	if ( ! $s ) {
		return '';
	}
	if ( $e && wp_date( 'Ymd', $e ) !== wp_date( 'Ymd', $s ) ) {
		if ( wp_date( 'Ym', $e ) === wp_date( 'Ym', $s ) ) {
			return wp_date( 'j', $s ) . '–' . wp_date( 'j F Y', $e );
		}
		return wp_date( 'j M', $s ) . ' – ' . wp_date( 'j M Y', $e );
	}
	return wp_date( ngondo_t( 'l j F Y', 'l, F j, Y' ), $s );
}

add_shortcode( 'ngondo_programme', 'ngondo_programme_shortcode' );

function ngondo_programme_shortcode( $atts ) {
	$atts   = shortcode_atts( array( 'year' => 0 ), $atts );
	$year   = $atts['year'] ? (int) $atts['year'] : ngondo_programme_year();
	$events = ngondo_get_events( array( 'year' => $year ) );

	if ( ! $events ) {
		return '<div class="ngd-empty">' . esc_html( ngondo_t( 'Le programme officiel sera publié ici très prochainement.', 'The official programme will be published here very soon.' ) ) . '</div>';
	}

	$days    = array();
	$cats    = array();
	$today   = wp_date( 'Y-m-d' );
	$default = 'all';
	foreach ( $events as $ev ) {
		$s   = (int) get_post_meta( $ev->ID, 'ngd_start', true );
		$e   = (int) get_post_meta( $ev->ID, 'ngd_end', true );
		$key = wp_date( 'Y-m-d', $s );
		if ( ! isset( $days[ $key ] ) ) {
			$long          = $e && ( $e - $s ) > 3 * DAY_IN_SECONDS;
			$days[ $key ]  = array(
				'top'    => $long ? wp_date( 'M', $s ) : wp_date( 'j', $s ),
				'bottom' => $long ? '→ ' . wp_date( 'M', $e ) : wp_date( 'M', $s ),
				'label'  => ucfirst( $long ? ngondo_event_when( $ev ) : wp_date( ngondo_t( 'l j F', 'l, F j' ), $s ) ),
			);
			if ( 'all' === $default && $key >= $today ) {
				$default = $key;
			}
		}
		foreach ( (array) get_the_terms( $ev, 'ngondo_activity' ) as $t ) {
			if ( $t && ! is_wp_error( $t ) ) {
				$cats[ $t->slug ] = $t;
			}
		}
	}

	$palette = array( '#1a4a8c', '#2a7fa8', '#1e6b45', '#c9920a', '#b8741a', '#b8432a', '#7a3b6b', '#0f2d5e' );
	ob_start();
	?>
	<div class="ngd-programme" data-default="<?php echo esc_attr( $default ); ?>">
		<div class="ngd-days" role="tablist" aria-label="<?php echo esc_attr( ngondo_t( 'Choisir un jour', 'Choose a day' ) ); ?>">
			<button type="button" class="ngd-day is-all" data-day="all" style="--c:#0f2d5e" aria-pressed="false">
				<span class="ngd-day__top"><?php echo esc_html( ngondo_t( 'Tout', 'All' ) ); ?></span>
				<span class="ngd-day__bottom"><?php echo esc_html( $year ); ?></span>
			</button>
			<?php
			$i = 0;
			foreach ( $days as $key => $d ) :
				$c = $palette[ $i % count( $palette ) ];
				$i++;
				?>
				<button type="button" class="ngd-day" data-day="<?php echo esc_attr( $key ); ?>" data-label="<?php echo esc_attr( $d['label'] ); ?>" style="--c:<?php echo esc_attr( $c ); ?>" aria-pressed="false">
					<span class="ngd-day__top"><?php echo esc_html( $d['top'] ); ?></span>
					<span class="ngd-day__bottom"><?php echo esc_html( $d['bottom'] ); ?></span>
				</button>
			<?php endforeach; ?>
		</div>

		<?php if ( $cats ) : ?>
		<div class="ngd-cats" aria-label="<?php echo esc_attr( ngondo_t( 'Filtrer par activité', 'Filter by activity' ) ); ?>">
			<button type="button" class="ngd-cat is-active" data-cat="all"><?php echo esc_html( ngondo_t( 'Toutes les activités', 'All activities' ) ); ?></button>
			<?php foreach ( $cats as $t ) : ?>
				<button type="button" class="ngd-cat" data-cat="<?php echo esc_attr( $t->slug ); ?>"><?php echo esc_html( $t->name ); ?></button>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<div class="ngd-day-head"><span class="ngd-day-head__label"></span><span class="ngd-day-head__count"></span></div>

		<ol class="ngd-events">
			<?php
			foreach ( $events as $ev ) :
				$s      = (int) get_post_meta( $ev->ID, 'ngd_start', true );
				$terms  = get_the_terms( $ev, 'ngondo_activity' );
				$slugs  = array();
				$tag    = '';
				$tcolor = '#1a4a8c';
				if ( $terms && ! is_wp_error( $terms ) ) {
					foreach ( $terms as $t ) {
						$slugs[] = $t->slug;
					}
					$tag    = $terms[0]->name;
					$cm     = get_term_meta( $terms[0]->term_id, 'ngd_color', true );
					$tcolor = $cm ? $cm : $tcolor;
				}
				$time   = get_post_meta( $ev->ID, 'ngd_time', true );
				$place  = get_post_meta( $ev->ID, 'ngd_place', true );
				$access = get_post_meta( $ev->ID, 'ngd_access', true );
				?>
				<li class="ngd-event" data-day="<?php echo esc_attr( wp_date( 'Y-m-d', $s ) ); ?>" data-cats="<?php echo esc_attr( implode( ' ', $slugs ) ); ?>">
					<?php $ev_img = function_exists( 'ngd_event_image' ) ? ngd_event_image( $ev, $i++ ) : get_the_post_thumbnail_url( $ev, 'ngd-card' ); ?>
					<?php if ( $ev_img ) : ?><a class="ngd-event__img" href="<?php echo esc_url( get_permalink( $ev ) ); ?>" style="background-image:url(<?php echo esc_url( $ev_img ); ?>)" aria-hidden="true" tabindex="-1"></a><?php endif; ?>
					<div class="ngd-event__time">
						<strong><?php echo esc_html( $time ? $time : wp_date( 'H\hi', $s ) ); ?></strong>
						<span><?php echo esc_html( ngondo_event_when( $ev ) ); ?></span>
					</div>
					<div class="ngd-event__body">
						<?php if ( $tag ) : ?><span class="ngd-event__tag" style="--c:<?php echo esc_attr( $tcolor ); ?>"><?php echo esc_html( $tag ); ?></span><?php endif; ?>
						<h3 class="ngd-event__title"><a href="<?php echo esc_url( get_permalink( $ev ) ); ?>"><?php echo esc_html( get_the_title( $ev ) ); ?></a></h3>
						<?php if ( has_excerpt( $ev ) ) : ?><p><?php echo esc_html( get_the_excerpt( $ev ) ); ?></p><?php endif; ?>
					</div>
					<div class="ngd-event__meta">
						<?php if ( $place ) : ?>
							<span class="ngd-event__place"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><?php echo esc_html( $place ); ?></span>
						<?php endif; ?>
						<?php if ( $access ) : ?><span class="ngd-event__access"><?php echo esc_html( $access ); ?></span><?php endif; ?>
						<?php if ( $s > time() ) : ?>
							<a class="ngd-event__cal" href="<?php echo esc_url( ngondo_gcal_link( $ev ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ngondo_t( '+ Agenda', '+ Calendar' ) ); ?></a>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
		<p class="ngd-events-empty" hidden><?php echo esc_html( ngondo_t( 'Aucune activité de ce type ce jour-là.', 'No activity of this type on that day.' ) ); ?></p>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode( 'ngondo_countdown', 'ngondo_countdown_shortcode' );

function ngondo_countdown_shortcode() {
	$t = ngondo_next_target();
	if ( ! $t ) {
		return '<div class="ngd-countdown is-waiting"><span class="ngd-countdown__label">' . esc_html( ngondo_t( 'Prochaine édition : dates bientôt annoncées', 'Next edition: dates coming soon' ) ) . '</span></div>';
	}
	$units = array(
		'd' => ngondo_t( 'jours', 'days' ),
		'h' => ngondo_t( 'heures', 'hours' ),
		'm' => ngondo_t( 'minutes', 'minutes' ),
		's' => ngondo_t( 'secondes', 'seconds' ),
	);
	$out  = '<div class="ngd-countdown" data-target="' . esc_attr( $t[0] * 1000 ) . '">';
	$out .= '<span class="ngd-countdown__label">' . esc_html( $t[1] ) . ' · ' . esc_html( wp_date( ngondo_t( 'j F Y', 'F j, Y' ), $t[0] ) ) . '</span><div class="ngd-countdown__units">';
	foreach ( $units as $k => $l ) {
		$out .= '<div class="ngd-countdown__unit"><b data-u="' . esc_attr( $k ) . '">--</b><span>' . esc_html( $l ) . '</span></div>';
	}
	$out .= '</div></div>';
	return $out;
}
