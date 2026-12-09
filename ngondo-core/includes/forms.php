<?php
/**
 * Formulaires : newsletter (double confirmation par e-mail) et contact.
 * Shortcodes : [ngondo_newsletter], [ngondo_contact]
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Jeton frais (compatible avec le cache des pages). */
add_action( 'wp_ajax_ngondo_nonce', 'ngondo_ajax_nonce' );
add_action( 'wp_ajax_nopriv_ngondo_nonce', 'ngondo_ajax_nonce' );
function ngondo_ajax_nonce() {
	nocache_headers();
	wp_send_json_success( array( 'nonce' => wp_create_nonce( 'ngondo_public' ) ) );
}

function ngondo_webmaster_email() {
	$list = array_filter( array( ngondo_opt( 'public_email', '' ), ngondo_opt( 'contact_email', '' ) ), 'is_email' );
	return $list ? array_values( array_unique( $list ) ) : get_option( 'admin_email' );
}

/* ---------- Newsletter ---------- */

add_shortcode( 'ngondo_newsletter', function ( $atts ) {
	$atts = shortcode_atts( array( 'compact' => '0' ), $atts );
	$id   = 'ngd-nl-' . wp_rand( 100, 999 );
	ob_start();
	?>
	<form class="ngd-form ngd-newsletter<?php echo '1' === $atts['compact'] ? ' is-compact' : ''; ?>" data-action="ngondo_subscribe" novalidate>
		<label for="<?php echo esc_attr( $id ); ?>" class="screen-reader-text"><?php echo esc_html( ngondo_t( 'Votre adresse e-mail', 'Your email address' ) ); ?></label>
		<input id="<?php echo esc_attr( $id ); ?>" type="email" name="email" required placeholder="<?php echo esc_attr( ngondo_t( 'Votre adresse e-mail', 'Your email address' ) ); ?>" autocomplete="email">
		<label class="ngd-hp" aria-hidden="true">Ne pas remplir<input type="text" name="ngd_website" tabindex="-1" autocomplete="off"></label>
		<button type="submit" class="ngd-btn ngd-btn--gold"><?php echo esc_html( ngondo_t( "S'abonner", 'Subscribe' ) ); ?></button>
		<p class="ngd-form__msg" role="status" aria-live="polite"></p>
	</form>
	<?php
	return ob_get_clean();
} );

add_action( 'wp_ajax_ngondo_subscribe', 'ngondo_ajax_subscribe' );
add_action( 'wp_ajax_nopriv_ngondo_subscribe', 'ngondo_ajax_subscribe' );

function ngondo_ajax_subscribe() {
	if ( ! check_ajax_referer( 'ngondo_public', 'nonce', false ) || ! empty( $_POST['ngd_website'] ) ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Session expirée : rechargez la page.', 'Session expired: please reload the page.' ) ), 403 );
	}
	if ( ngondo_rate_limited( 'subscribe', 5, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Trop de tentatives, réessayez plus tard.', 'Too many attempts, try again later.' ) ), 429 );
	}
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Adresse e-mail invalide.', 'Invalid email address.' ) ) );
	}
	$email    = strtolower( $email );
	$existing = get_posts( array( 'post_type' => 'ngondo_subscriber', 'post_status' => 'private', 'title' => $email, 'numberposts' => 1, 'fields' => 'ids' ) );
	if ( $existing && get_post_meta( $existing[0], 'ngd_confirmed', true ) ) {
		wp_send_json_success( array( 'message' => ngondo_t( 'Vous êtes déjà abonné(e). Merci !', 'You are already subscribed. Thank you!' ) ) );
	}
	$id = $existing ? $existing[0] : wp_insert_post(
		array(
			'post_type'   => 'ngondo_subscriber',
			'post_status' => 'private',
			'post_title'  => $email,
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Erreur, réessayez.', 'Error, please try again.' ) ) );
	}
	$token = wp_generate_password( 32, false );
	update_post_meta( $id, 'ngd_token', wp_hash( $token ) );
	update_post_meta( $id, 'ngd_lang', ngondo_lang() );
	$link = add_query_arg( array( 'ngd_confirm' => $id, 'k' => $token ), home_url( '/' ) );

	$subject = ngondo_t( 'Confirmez votre abonnement aux actualités du NGONDO', 'Confirm your subscription to NGONDO news' );
	$body    = ngondo_t(
		"Bonjour,\n\nPour recevoir les communiqués et actualités officiels du NGONDO, confirmez votre adresse en cliquant sur ce lien :\n%s\n\nSi vous n'avez rien demandé, ignorez ce message.\n\nNGONDO — site officiel",
		"Hello,\n\nTo receive official NGONDO news and press releases, please confirm your address by clicking this link:\n%s\n\nIf you did not request this, simply ignore this message.\n\nNGONDO — official website"
	);
	wp_mail( $email, $subject, sprintf( $body, $link ) );

	wp_send_json_success( array( 'message' => ngondo_t( 'Presque fini : confirmez votre abonnement via l\'e-mail que nous venons de vous envoyer.', 'Almost done: confirm your subscription via the email we just sent you.' ) ) );
}

add_action( 'template_redirect', function () {
	if ( empty( $_GET['ngd_confirm'] ) || empty( $_GET['k'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$id  = (int) $_GET['ngd_confirm']; // phpcs:ignore WordPress.Security.NonceVerification
	$key = sanitize_text_field( wp_unslash( $_GET['k'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
	$p   = get_post( $id );
	$ok  = $p && 'ngondo_subscriber' === $p->post_type && hash_equals( (string) get_post_meta( $id, 'ngd_token', true ), wp_hash( $key ) );
	if ( $ok ) {
		update_post_meta( $id, 'ngd_confirmed', '1' );
		delete_post_meta( $id, 'ngd_token' );
	}
	$msg = $ok ? ngondo_t( 'Merci ! Votre abonnement est confirmé.', 'Thank you! Your subscription is confirmed.' ) : ngondo_t( 'Lien invalide ou déjà utilisé.', 'Invalid or already used link.' );
	wp_die( '<p style="font-family:sans-serif;font-size:18px">' . esc_html( $msg ) . '</p><p><a href="' . esc_url( home_url( '/' ) ) . '">NGONDO</a></p>', 'NGONDO', array( 'response' => 200 ) );
} );

/* ---------- Contact ---------- */

add_shortcode( 'ngondo_contact', function () {
	$subjects = array(
		ngondo_t( 'Renseignements généraux', 'General information' ),
		ngondo_t( 'Presse et médias', 'Press and media' ),
		ngondo_t( 'Partenariats et sponsoring', 'Partnerships and sponsorship' ),
		ngondo_t( 'Stands de la foire', 'Fair stands' ),
		ngondo_t( 'Bénévolat', 'Volunteering' ),
		ngondo_t( 'Autre', 'Other' ),
	);
	ob_start();
	?>
	<form class="ngd-form ngd-contact" data-action="ngondo_contact" novalidate>
		<div class="ngd-form__row">
			<label><?php echo esc_html( ngondo_t( 'Nom complet', 'Full name' ) ); ?> *<input type="text" name="name" required maxlength="120" autocomplete="name"></label>
			<label><?php echo esc_html( ngondo_t( 'E-mail', 'Email' ) ); ?> *<input type="email" name="email" required maxlength="160" autocomplete="email"></label>
		</div>
		<div class="ngd-form__row">
			<label><?php echo esc_html( ngondo_t( 'Téléphone', 'Phone' ) ); ?><input type="tel" name="phone" maxlength="40" autocomplete="tel"></label>
			<label><?php echo esc_html( ngondo_t( 'Objet', 'Subject' ) ); ?>
				<select name="subject">
					<?php foreach ( $subjects as $s ) : ?><option><?php echo esc_html( $s ); ?></option><?php endforeach; ?>
				</select>
			</label>
		</div>
		<label><?php echo esc_html( ngondo_t( 'Message', 'Message' ) ); ?> *<textarea name="message" rows="6" required maxlength="5000"></textarea></label>
		<label class="ngd-hp" aria-hidden="true">Ne pas remplir<input type="text" name="ngd_website" tabindex="-1" autocomplete="off"></label>
		<button type="submit" class="ngd-btn ngd-btn--blue"><?php echo esc_html( ngondo_t( 'Envoyer le message', 'Send message' ) ); ?></button>
		<p class="ngd-form__msg" role="status" aria-live="polite"></p>
	</form>
	<?php
	return ob_get_clean();
} );

add_action( 'wp_ajax_ngondo_contact', 'ngondo_ajax_contact' );
add_action( 'wp_ajax_nopriv_ngondo_contact', 'ngondo_ajax_contact' );

function ngondo_ajax_contact() {
	if ( ! check_ajax_referer( 'ngondo_public', 'nonce', false ) || ! empty( $_POST['ngd_website'] ) ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Session expirée : rechargez la page.', 'Session expired: please reload the page.' ) ), 403 );
	}
	if ( ngondo_rate_limited( 'contact', 4, HOUR_IN_SECONDS ) ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Trop de messages envoyés, réessayez plus tard.', 'Too many messages, try again later.' ) ), 429 );
	}
	$name    = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$email   = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$phone   = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$subject = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
	$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
	if ( '' === $name || ! is_email( $email ) || mb_strlen( $message ) < 10 ) {
		wp_send_json_error( array( 'message' => ngondo_t( 'Merci de remplir les champs obligatoires (message de 10 caractères minimum).', 'Please fill in the required fields (message of at least 10 characters).' ) ) );
	}
	$body = "Nom : $name\nE-mail : $email\nTéléphone : $phone\nObjet : $subject\nLangue : " . ngondo_lang() . "\n\n$message";
	$sent = wp_mail(
		ngondo_webmaster_email(),
		'[NGONDO site] ' . $subject . ' — ' . $name,
		$body,
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);
	if ( ! $sent ) {
		wp_send_json_error( array( 'message' => ngondo_t( "L'envoi a échoué. Écrivez-nous directement par e-mail.", 'Sending failed. Please email us directly.' ) ) );
	}
	wp_send_json_success( array( 'message' => ngondo_t( 'Merci, votre message a bien été envoyé. Nous vous répondrons rapidement.', 'Thank you, your message has been sent. We will reply shortly.' ) ) );
}
