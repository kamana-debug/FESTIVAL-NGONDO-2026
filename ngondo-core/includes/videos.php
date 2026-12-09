<?php
/**
 * NGONDO TV : lecteur vidéo avec liste (vidéos YouTube créditées).
 *
 * Les vidéos se règlent dans NGONDO > Réglages > Vidéos.
 * Respect de la vie privée : aucune connexion à YouTube tant que le visiteur n'a pas cliqué
 * (ou accepté les « vidéos et réseaux sociaux » dans le bandeau cookies). Les vignettes viennent
 * de la galerie officielle du site ; la vidéo est chargée depuis youtube-nocookie.com.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Liste des vidéos : tableau de id, title, credit, url, tags. */
function ngondo_videos( $tag = '' ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) ngondo_opt( 'videos', '' ) ) as $line ) {
		$p = array_map( 'trim', explode( '|', $line ) );
		if ( empty( $p[0] ) || ! preg_match( '/^[A-Za-z0-9_-]{11}$/', $p[0] ) ) {
			continue;
		}
		$v = array(
			'id'     => $p[0],
			'title'  => ngondo_t( isset( $p[1] ) ? $p[1] : '', ! empty( $p[2] ) ? $p[2] : ( isset( $p[1] ) ? $p[1] : '' ) ),
			'credit' => isset( $p[3] ) ? $p[3] : '',
			'url'    => isset( $p[4] ) ? esc_url_raw( $p[4] ) : '',
			'tags'   => isset( $p[5] ) ? array_filter( array_map( 'trim', explode( ',', strtolower( $p[5] ) ) ) ) : array(),
		);
		if ( $tag && ! array_intersect( array_map( 'trim', explode( ',', strtolower( $tag ) ) ), $v['tags'] ) ) {
			continue;
		}
		$out[] = $v;
	}
	return $out;
}

/** Vignette locale selon les étiquettes de la vidéo. */
function ngondo_video_poster( $v, $n ) {
	if ( ! function_exists( 'ngd_scene_image' ) ) {
		return '';
	}
	$scene = 'carnaval';
	foreach ( array( 'miss' => 'miss', 'rites' => 'rituels', 'pirogues' => 'pirogues', 'chefs' => 'chefs', 'musique' => 'musique' ) as $t => $s ) {
		if ( in_array( $t, $v['tags'], true ) ) {
			$scene = $s;
			break;
		}
	}
	return ngd_scene_image( $scene, $n, 'ngd-hero' );
}

function ngondo_videos_html( $tag = '', $title = '' ) {
	$vids = ngondo_videos( $tag );
	if ( ! $vids ) {
		return '';
	}
	$first = $vids[0];
	ob_start();
	?>
	<div class="ngd-tv" data-ngd-tv>
		<div class="ngd-tv__main">
			<div class="ngd-tv__screen" data-id="<?php echo esc_attr( $first['id'] ); ?>" style="background-image:url(<?php echo esc_url( ngondo_video_poster( $first, 0 ) ); ?>)">
				<div class="ngd-tv__overlay">
					<span class="ngd-tv__credit" data-credit><?php echo esc_html( $first['credit'] ); ?></span>
					<strong class="ngd-tv__title" data-title><?php echo esc_html( $first['title'] ); ?></strong>
					<button type="button" class="ngd-tv__play" data-play aria-label="<?php echo esc_attr( ngondo_t( 'Lire la vidéo', 'Play video' ) ); ?>">
						<svg width="34" height="34" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>
					</button>
					<p class="ngd-tv__notice"><?php echo esc_html( ngondo_t( 'La vidéo est hébergée par YouTube : en cliquant, vous acceptez son chargement depuis youtube-nocookie.com.', 'The video is hosted by YouTube: clicking loads it from youtube-nocookie.com.' ) ); ?></p>
				</div>
			</div>
			<p class="ngd-tv__source"><?php echo esc_html( ngondo_t( 'Source :', 'Source:' ) ); ?> <a data-source href="<?php echo esc_url( $first['url'] ? $first['url'] : 'https://www.youtube.com/watch?v=' . $first['id'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $first['credit'] ); ?></a> · <a data-yt href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $first['id'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( ngondo_t( 'Regarder sur YouTube', 'Watch on YouTube' ) ); ?></a></p>
		</div>
		<ol class="ngd-tv__list">
			<?php foreach ( $vids as $i => $v ) : ?>
				<li>
					<button type="button" class="ngd-tv__item<?php echo 0 === $i ? ' is-active' : ''; ?>" data-id="<?php echo esc_attr( $v['id'] ); ?>" data-title="<?php echo esc_attr( $v['title'] ); ?>" data-credit="<?php echo esc_attr( $v['credit'] ); ?>" data-url="<?php echo esc_url( $v['url'] ); ?>" data-poster="<?php echo esc_url( ngondo_video_poster( $v, $i ) ); ?>">
						<span class="ngd-tv__thumb" style="background-image:url(<?php echo esc_url( ngondo_video_poster( $v, $i ) ); ?>)"><svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8 5v14l11-7z"/></svg></span>
						<span class="ngd-tv__meta"><strong><?php echo esc_html( $v['title'] ); ?></strong><small><?php echo esc_html( $v['credit'] ); ?></small></span>
					</button>
				</li>
			<?php endforeach; ?>
		</ol>
	</div>
	<?php
	return ob_get_clean();
}

add_shortcode( 'ngondo_videos', function ( $atts ) {
	$a = shortcode_atts( array( 'tag' => '' ), $atts );
	return ngondo_videos_html( sanitize_text_field( $a['tag'] ) );
} );
