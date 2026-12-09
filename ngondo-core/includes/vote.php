<?php
/**
 * Vote du public Miss Ngondo — gratuit, sans paiement.
 * Protections : jeton de sécurité, vote limité par navigateur et par réseau, robot-piège, clôture automatique.
 * Shortcode : [ngondo_vote]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const NGONDO_VOTE_IP_DAILY = 40; // plafond par réseau / jour (les réseaux mobiles partagent souvent une IP).

function ngondo_vote_is_open() {
	if ( '1' !== ngondo_opt( 'vote_open', '' ) ) {
		return false;
	}
	$end = (int) ngondo_opt( 'vote_end', 0 );
	return ! ( $end && time() > $end );
}

/** Identifiant de la fiche de référence (langue par défaut) pour cumuler les votes FR et EN. */
function ngondo_vote_master_id( $id ) {
	if ( function_exists( 'pll_get_post' ) && function_exists( 'pll_default_language' ) ) {
		$m = pll_get_post( $id, pll_default_language() );
		if ( $m ) {
			return (int) $m;
		}
	}
	return (int) $id;
}

add_shortcode( 'ngondo_vote', function () {
	$cands = get_posts(
		array(
			'post_type'   => 'ngondo_candidate',
			'numberposts' => -1,
			'orderby'     => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
	if ( ! $cands ) {
		return '<div class="ngd-empty">' . esc_html( ngondo_t( 'Les candidates Miss Ngondo seront présentées ici dès l\'ouverture du concours.', 'The Miss Ngondo candidates will be presented here when the contest opens.' ) ) . '</div>';
	}
	$open   = ngondo_vote_is_open();
	$counts = '1' === ngondo_opt( 'vote_counts', '' );
	$end    = (int) ngondo_opt( 'vote_end', 0 );
	ob_start();
	?>
	<div class="ngd-vote" data-open="<?php echo $open ? '1' : '0'; ?>" data-ts="<?php echo esc_attr( time() ); ?>">
		<p class="ngd-vote__status <?php echo $open ? 'is-open' : 'is-closed'; ?>">
			<?php
			if ( $open ) {
				echo esc_html( ngondo_t( 'Le vote est ouvert : vous pouvez soutenir chaque candidate une fois par jour.', 'Voting is open: you can support each candidate once a day.' ) );
				if ( $end ) {
					echo ' ' . esc_html( ngondo_t( 'Clôture le ', 'Closes on ' ) . wp_date( ngondo_t( 'j F Y à H\hi', 'F j, Y \a\t g:i a' ), $end ) . '.' );
				}
			} else {
				echo esc_html( ngondo_t( 'Le vote du public est actuellement fermé.', 'Public voting is currently closed.' ) );
			}
			?>
		</p>
		<ul class="ngd-cands">
			<?php
			foreach ( $cands as $c ) :
				$master = ngondo_vote_master_id( $c->ID );
				$num    = get_post_meta( $c->ID, 'ngd_number', true );
				?>
				<li class="ngd-cand">
					<a class="ngd-cand__photo" href="<?php echo esc_url( get_permalink( $c ) ); ?>">
						<?php
						if ( has_post_thumbnail( $c ) ) {
							echo get_the_post_thumbnail( $c, 'ngd-portrait', array( 'loading' => 'lazy', 'alt' => esc_attr( get_the_title( $c ) ) ) );
						} else {
							echo '<span class="ngd-cand__ph" aria-hidden="true">' . esc_html( mb_substr( get_the_title( $c ), 0, 1 ) ) . '</span>';
						}
						if ( $num ) {
							echo '<span class="ngd-cand__num">' . esc_html( $num ) . '</span>';
						}
						?>
					</a>
					<div class="ngd-cand__body">
						<h3 class="ngd-cand__name"><?php echo esc_html( get_the_title( $c ) ); ?></h3>
						<p class="ngd-cand__canton"><?php echo esc_html( get_post_meta( $c->ID, 'ngd_canton', true ) ); ?></p>
						<?php if ( $counts ) : ?>
							<p class="ngd-cand__votes"><b data-count="<?php echo esc_attr( $master ); ?>"><?php echo esc_html( number_format_i18n( (int) get_post_meta( $master, 'ngd_votes', true ) ) ); ?></b> <?php echo esc_html( ngondo_t( 'votes', 'votes' ) ); ?></p>
						<?php endif; ?>
						<?php if ( $open ) : ?>
							<button type="button" class="ngd-btn ngd-btn--gold ngd-cand__vote" data-id="<?php echo esc_attr( $master ); ?>"><?php echo esc_html( ngondo_t( 'Voter', 'Vote' ) ); ?></button>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
		<label class="ngd-hp" aria-hidden="true">Ne pas remplir<input type="text" name="ngd_website" tabindex="-1" autocomplete="off"></label>
		<p class="ngd-vote__msg" role="status" aria-live="polite"></p>
	</div>
	<?php
	return ob_get_clean();
} );

add_action( 'wp_ajax_ngondo_vote', 'ngondo_ajax_vote' );
add_action( 'wp_ajax_nopriv_ngondo_vote', 'ngondo_ajax_vote' );

function ngondo_ajax_vote() {
	$fail = function ( $fr, $en, $code = 400 ) {
		wp_send_json_error( array( 'message' => ngondo_t( $fr, $en ) ), $code );
	};
	if ( ! check_ajax_referer( 'ngondo_public', 'nonce', false ) ) {
		$fail( 'Session expirée : rechargez la page.', 'Session expired: please reload the page.', 403 );
	}
	if ( ! empty( $_POST['ngd_website'] ) ) {
		$fail( 'Vote refusé.', 'Vote rejected.' );
	}
	$ts = isset( $_POST['ts'] ) ? (int) $_POST['ts'] : 0;
	if ( ! $ts || time() - $ts < 2 ) {
		$fail( 'Vote trop rapide, réessayez.', 'Too fast, please try again.' );
	}
	if ( ! ngondo_vote_is_open() ) {
		$fail( 'Le vote est fermé.', 'Voting is closed.' );
	}
	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	$p  = get_post( $id );
	if ( ! $p || 'ngondo_candidate' !== $p->post_type || 'publish' !== $p->post_status ) {
		$fail( 'Candidate introuvable.', 'Candidate not found.', 404 );
	}
	$id    = ngondo_vote_master_id( $id );
	$day   = wp_date( 'Ymd' );
	$vh    = ngondo_visitor_hash();
	$limit = max( 1, (int) ngondo_opt( 'vote_per_day', 5 ) );

	// 1. Ce navigateur a-t-il déjà voté pour cette candidate aujourd'hui ?
	$cookie = 'ngd_v_' . $id;
	if ( isset( $_COOKIE[ $cookie ] ) && $_COOKIE[ $cookie ] === $day ) {
		$fail( 'Vous avez déjà voté pour cette candidate aujourd\'hui. Revenez demain !', 'You already voted for this candidate today. Come back tomorrow!', 429 );
	}
	// 2. Plafond quotidien par navigateur (toutes candidates).
	$bcount = isset( $_COOKIE['ngd_vday'] ) ? explode( ':', sanitize_text_field( wp_unslash( $_COOKIE['ngd_vday'] ) ) ) : array();
	$bnum   = ( 2 === count( $bcount ) && $bcount[0] === $day ) ? (int) $bcount[1] : 0;
	if ( $bnum >= $limit ) {
		$fail( 'Limite de votes atteinte pour aujourd\'hui.', 'Daily vote limit reached.', 429 );
	}
	// 3. Plafonds par réseau (IP hachée, jamais stockée en clair).
	$k1 = 'ngd_vc_' . md5( $vh . $id . $day );
	if ( get_transient( $k1 ) ) {
		// Même réseau, même candidate : on tolère quelques votes (réseaux partagés) mais pas plus de 5.
		if ( (int) get_transient( $k1 ) >= 5 ) {
			$fail( 'Trop de votes depuis ce réseau pour cette candidate aujourd\'hui.', 'Too many votes from this network for this candidate today.', 429 );
		}
	}
	if ( ngondo_rate_limited( 'vote' . $day, NGONDO_VOTE_IP_DAILY, DAY_IN_SECONDS ) ) {
		$fail( 'Trop de votes depuis ce réseau aujourd\'hui.', 'Too many votes from this network today.', 429 );
	}
	set_transient( $k1, (int) get_transient( $k1 ) + 1, DAY_IN_SECONDS );

	global $wpdb;
	if ( '' === get_post_meta( $id, 'ngd_votes', true ) ) {
		add_post_meta( $id, 'ngd_votes', 0, true );
	}
	$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = 'ngd_votes'", $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	wp_cache_delete( $id, 'post_meta' );
	$total = (int) get_post_meta( $id, 'ngd_votes', true );

	$expire = strtotime( 'tomorrow', time() ) + DAY_IN_SECONDS;
	$secure = is_ssl();
	setcookie( $cookie, $day, array( 'expires' => $expire, 'path' => COOKIEPATH, 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax' ) );
	setcookie( 'ngd_vday', $day . ':' . ( $bnum + 1 ), array( 'expires' => $expire, 'path' => COOKIEPATH, 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax' ) );

	wp_send_json_success(
		array(
			'message' => ngondo_t( 'Merci ! Votre vote a été enregistré.', 'Thank you! Your vote has been recorded.' ),
			'total'   => '1' === ngondo_opt( 'vote_counts', '' ) ? number_format_i18n( $total ) : null,
			'id'      => $id,
		)
	);
}
