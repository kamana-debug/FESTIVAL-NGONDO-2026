<?php
/**
 * Bandeau cookies et choix du visiteur.
 *
 * Le site n'utilise par défaut que des cookies et stockages nécessaires (langue, vote, fenêtre d'accueil,
 * connexion des administrateurs). Les polices sont hébergées sur le site : aucun service tiers n'est appelé.
 * Si un outil de mesure d'audience ou de notification est ajouté plus tard, il doit attendre l'accord :
 *   if ( window.ngdConsent && window.ngdConsent.ok('mesure') ) { ... }
 * ou en PHP : ngondo_consent_given( 'mesure' ).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Vrai si le visiteur a accepté une catégorie optionnelle (lu côté serveur). */
function ngondo_consent_given( $cat = 'mesure' ) {
	if ( empty( $_COOKIE['ngd_consent'] ) ) {
		return false;
	}
	$v = sanitize_text_field( wp_unslash( $_COOKIE['ngd_consent'] ) );
	return in_array( $cat, explode( '.', $v ), true );
}

add_action( 'wp_footer', function () {
	if ( is_admin() ) {
		return;
	}
	$privacy = function_exists( 'ngondo_page_url' ) ? ngondo_page_url( 'confidentialite' ) : get_privacy_policy_url();
	?>
	<div class="ngd-cookies" id="ngd-cookies" role="region" aria-label="<?php echo esc_attr( ngondo_t( 'Cookies', 'Cookies' ) ); ?>" hidden>
		<div class="ngd-cookies__box">
			<div class="ngd-cookies__text">
				<strong><?php echo esc_html( ngondo_t( 'Votre vie privée', 'Your privacy' ) ); ?></strong>
				<p><?php echo esc_html( ngondo_t( 'Le site du NGONDO utilise uniquement les cookies nécessaires à son fonctionnement : langue et fenêtre d\'accueil. Les vidéos YouTube ne se chargent que si vous cliquez sur lecture ou acceptez la catégorie « vidéos ».', 'The NGONDO website only uses the cookies it needs to work: language and welcome window. YouTube videos only load when you press play or accept the “videos” category.' ) ); ?>
					<a href="<?php echo esc_url( $privacy ); ?>"><?php echo esc_html( ngondo_t( 'En savoir plus', 'Learn more' ) ); ?></a></p>
				<div class="ngd-cookies__prefs" hidden>
					<label><input type="checkbox" checked disabled> <?php echo esc_html( ngondo_t( 'Nécessaires (toujours actifs)', 'Necessary (always on)' ) ); ?></label>
					<label><input type="checkbox" data-cat="mesure"> <?php echo esc_html( ngondo_t( 'Mesure d\'audience anonyme (inactive pour l\'instant)', 'Anonymous audience measurement (not active yet)' ) ); ?></label>
					<label><input type="checkbox" data-cat="social"> <?php echo esc_html( ngondo_t( 'Vidéos YouTube (NGONDO TV)', 'YouTube videos (NGONDO TV)' ) ); ?></label>
				</div>
			</div>
			<div class="ngd-cookies__actions">
				<button type="button" class="ngd-btn ngd-btn--gold" data-consent="all"><?php echo esc_html( ngondo_t( 'Tout accepter', 'Accept all' ) ); ?></button>
				<button type="button" class="ngd-btn ngd-btn--outline" data-consent="none"><?php echo esc_html( ngondo_t( 'Refuser', 'Decline' ) ); ?></button>
				<button type="button" class="ngd-btn ngd-btn--link" data-consent="custom"><?php echo esc_html( ngondo_t( 'Personnaliser', 'Customise' ) ); ?></button>
			</div>
		</div>
	</div>
	<?php
}, 6 );
