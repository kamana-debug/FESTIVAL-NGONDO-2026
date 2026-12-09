<?php
/**
 * Présentation de Miss Ngondo : lauréate, candidates, parcours de l'élection.
 * Données enregistrées par l'import dans l'option « ngd_miss ».
 *
 * @package ngondo-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL d'une image (pièce jointe) à la taille donnée.
 */
function ngondo_miss_img( $id, $size = 'large' ) {
	$u = $id ? wp_get_attachment_image_url( (int) $id, $size ) : '';
	return $u ? $u : '';
}

/**
 * Lien vers la page d'un canton dans la langue courante.
 */
function ngondo_miss_canton_url( $canton_id ) {
	if ( ! $canton_id ) {
		return '';
	}
	$id = function_exists( 'ngondo_local_id' ) ? ngondo_local_id( (int) $canton_id ) : (int) $canton_id;
	return $id ? get_permalink( $id ) : '';
}

/**
 * Bloc image cliquable (visionneuse du thème).
 */
function ngondo_miss_lb( $id, $caption, $class = '', $size = 'large', $inner = '' ) {
	$full = ngondo_miss_img( $id, 'full' );
	$src  = ngondo_miss_img( $id, $size );
	if ( ! $full ) {
		return '';
	}
	$alt = esc_attr( $caption );
	return '<a class="ngd-lightbox ' . esc_attr( $class ) . '" href="' . esc_url( $full ) . '" data-caption="' . $alt . '"><img src="' . esc_url( $src ) . '" alt="' . $alt . '" loading="lazy" decoding="async">' . $inner . '</a>';
}

add_shortcode(
	'ngondo_miss',
	function () {
		$d = get_option( 'ngd_miss', array() );
		if ( empty( $d['candidates'] ) ) {
			return '';
		}
		$fr  = 'en' !== ngondo_lang();
		$t   = function ( $a ) use ( $fr ) {
			return is_array( $a ) ? ( $fr ? $a[0] : $a[1] ) : (string) $a;
		};
		$w   = $d['winner'];
		$wcu = ngondo_miss_canton_url( $w['canton_id'] );
		ob_start();
		?>
<div class="ngd-mx">
	<section class="ngd-mx-hero">
		<div class="ngd-mx-hero__media">
			<?php echo ngondo_miss_lb( $w['main'], $w['name'] . ' — ' . $t( $w['title'] ), 'ngd-mx-hero__main', 'large', '<span class="ngd-mx-crown">' . esc_html( ngondo_t( 'Couronnée', 'Crowned' ) ) . '</span>' ); // phpcs:ignore ?>
			<div class="ngd-mx-hero__thumbs">
				<?php foreach ( $w['photos'] as $p ) : ?>
					<?php echo ngondo_miss_lb( $p[0], $w['name'] . ' — ' . $t( $p[1] ), 'ngd-mx-thumb', 'medium' ); // phpcs:ignore ?>
				<?php endforeach; ?>
			</div>
		</div>
		<div class="ngd-mx-hero__text">
			<p class="ngd-mx-kicker"><?php echo esc_html( $t( $w['title'] ) ); ?></p>
			<h2 class="ngd-mx-name"><?php echo esc_html( $w['name'] ); ?></h2>
			<p class="ngd-mx-canton">
				<?php if ( $wcu ) : ?><a href="<?php echo esc_url( $wcu ); ?>"><?php echo esc_html( $t( $w['canton'] ) ); ?></a><?php else : ?><span><?php echo esc_html( $t( $w['canton'] ) ); ?></span><?php endif; ?>
			</p>
			<ul class="ngd-mx-facts">
				<?php foreach ( $w['facts'] as $f ) : ?>
					<li><small><?php echo esc_html( $t( $f[0] ) ); ?></small><strong><?php echo esc_html( $t( $f[1] ) ); ?></strong></li>
				<?php endforeach; ?>
			</ul>
			<p class="ngd-mx-lead"><?php echo esc_html( $t( $w['lead'] ) ); ?></p>
			<p class="ngd-mx-btns">
				<a class="ngd-btn ngd-btn--red" href="#candidates"><?php echo esc_html( ngondo_t( 'Les candidates', 'The candidates' ) ); ?></a>
				<a class="ngd-btn ngd-btn--outline ngd-mx-btn-light" href="#presse"><?php echo esc_html( ngondo_t( 'Revoir le sacre en vidéo', 'Watch the crowning' ) ); ?></a>
			</p>
		</div>
	</section>

	<ul class="ngd-mx-stats">
		<?php foreach ( $d['stats'] as $s ) : ?>
			<li><strong><?php echo esc_html( $t( $s[0] ) ); ?></strong><span><?php echo esc_html( $t( $s[1] ) ); ?></span></li>
		<?php endforeach; ?>
	</ul>

	<?php if ( ! empty( $d['trio'] ) ) : ?>
	<section class="ngd-mx-trio">
		<?php echo ngondo_miss_lb( $d['trio'], $t( $d['trio_caption'] ), 'ngd-mx-trio__img', 'full' ); // phpcs:ignore ?>
		<div class="ngd-mx-trio__text">
			<p class="ngd-mx-kicker"><?php echo esc_html( ngondo_t( 'Finale du 5 décembre 2026', 'Final, 5 December 2026' ) ); ?></p>
			<h2><?php echo esc_html( ngondo_t( 'Le trio gagnant', 'The winning trio' ) ); ?></h2>
			<p><?php echo esc_html( $t( $d['trio_text'] ) ); ?></p>
		</div>
	</section>
	<?php endif; ?>

	<section class="ngd-mx-cands" id="candidates">
		<header class="ngd-mx-head">
			<p class="ngd-mx-kicker"><?php echo esc_html( ngondo_t( 'Tole — les ambassadrices des cantons', 'Tole — the cantons\' ambassadors' ) ); ?></p>
			<h2><?php echo esc_html( ngondo_t( 'Les candidates Miss Ngondo 2026', 'Miss Ngondo 2026 candidates' ) ); ?></h2>
			<p><?php echo esc_html( $t( $d['cands_intro'] ) ); ?></p>
		</header>
		<div class="ngd-mx-grid">
			<?php
			foreach ( $d['candidates'] as $i => $c ) :
				$cu    = ngondo_miss_canton_url( $c['canton_id'] );
				$first = $c['poster'] ? $c['poster'] : $c['photo'];
				$cap   = ( $c['name'] ? $c['name'] . ' — ' : '' ) . $t( $c['label'] );
				$over  = ( $c['poster'] && $c['photo'] ) ? '<img class="ngd-mx-card__alt" src="' . esc_url( ngondo_miss_img( $c['photo'], 'large' ) ) . '" alt="" loading="lazy" decoding="async">' : '';
				?>
				<article class="ngd-mx-card<?php echo ! empty( $c['winner'] ) ? ' is-winner' : ''; ?><?php echo ( ! empty( $c['rank'][0] ) && false !== strpos( $c['rank'][0], 'dauphine' ) ) ? ' is-podium' : ''; ?>" style="--i:<?php echo (int) $i; ?>">
					<?php echo ngondo_miss_lb( $first, $cap, 'ngd-mx-card__media', 'large', $over . ( ! empty( $c['winner'] ) ? '<span class="ngd-mx-card__ribbon">Miss Ngondo 2026</span>' : '' ) ); // phpcs:ignore ?>
					<?php if ( $c['poster'] && $c['photo'] ) : ?>
						<a class="ngd-lightbox" hidden href="<?php echo esc_url( ngondo_miss_img( $c['photo'], 'full' ) ); ?>" data-caption="<?php echo esc_attr( $cap ); ?>"></a>
					<?php endif; ?>
					<div class="ngd-mx-card__body">
						<span class="ngd-mx-card__canton"><?php echo esc_html( $t( $c['label'] ) ); ?></span>
						<?php if ( $c['name'] ) : ?><strong class="ngd-mx-card__name"><?php echo esc_html( $c['name'] ); ?></strong><?php endif; ?>
						<?php if ( ! empty( $c['rank'] ) ) : ?><span class="ngd-mx-card__rank"><?php echo esc_html( $t( $c['rank'] ) ); ?></span><?php endif; ?>
						<?php if ( $cu ) : ?><a class="ngd-mx-card__link" href="<?php echo esc_url( $cu ); ?>"><?php echo esc_html( ngondo_t( 'Découvrir le canton', 'Discover the canton' ) ); ?> →</a><?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="ngd-mx-road">
		<header class="ngd-mx-head">
			<p class="ngd-mx-kicker"><?php echo esc_html( ngondo_t( 'Epeñe 2026', 'Epeñe 2026' ) ); ?></p>
			<h2><?php echo esc_html( ngondo_t( 'Le parcours de l\'élection', 'The road to the crown' ) ); ?></h2>
		</header>
		<ol class="ngd-mx-steps">
			<?php foreach ( $d['steps'] as $s ) : ?>
				<li class="ngd-mx-step">
					<?php echo ! empty( $s[3] ) ? ngondo_miss_lb( $s[3], $t( $s[1] ), 'ngd-mx-step__img', 'large' ) : ''; // phpcs:ignore ?>
					<div>
						<small><?php echo esc_html( $t( $s[0] ) ); ?></small>
						<h3><?php echo esc_html( $t( $s[1] ) ); ?></h3>
						<p><?php echo esc_html( $t( $s[2] ) ); ?></p>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>

	<?php if ( ! empty( $d['posters'] ) ) : ?>
	<section class="ngd-mx-posters">
		<header class="ngd-mx-head">
			<p class="ngd-mx-kicker"><?php echo esc_html( ngondo_t( 'Campagne officielle', 'Official campaign' ) ); ?></p>
			<h2><?php echo esc_html( ngondo_t( '« Tole, qui sera élue Miss ? »', '“Tole, who will be crowned?”' ) ); ?></h2>
		</header>
		<div class="ngd-mx-posters__row">
			<?php foreach ( $d['posters'] as $p ) : ?>
				<?php echo ngondo_miss_lb( $p[0], $t( $p[1] ), 'ngd-mx-poster', 'large' ); // phpcs:ignore ?>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>
</div>
		<?php
		return ob_get_clean();
	}
);
