<?php
/**
 * Magazine Kalat'a Ngondo :
 *  - liseuse en ligne (pages en images, sans fichier à télécharger) : [ngondo_liseuse]
 *  - demande du PDF par e-mail ou WhatsApp, avec lien personnel et limité : [ngondo_recevoir_magazine]
 *  - le PDF est rangé hors du dossier public et n'est servi qu'avec un lien valide.
 *
 * @package ngondo-core
 */

defined( 'ABSPATH' ) || exit;

define( 'NGONDO_MAG_PAGES', 134 );
define( 'NGONDO_MAG_LINK_DAYS', 7 );
define( 'NGONDO_MAG_LINK_MAX', 5 );

/** Chemin du PDF, hors du dossier web public. */
function ngondo_mag_pdf_path() {
	$custom = (string) ngondo_opt( 'magazine_private_pdf', '' );
	if ( $custom && is_file( $custom ) ) {
		return $custom;
	}
	return dirname( untrailingslashit( ABSPATH ), 2 ) . '/ngondo-private/kalata-ngondo-decembre-2026.pdf';
}

/** URL de la page du magazine dans la langue courante. */
function ngondo_mag_page_url( $anchor = '' ) {
	$p = get_page_by_path( 'magazine' );
	if ( ! $p ) {
		return home_url( '/magazine/' ) . $anchor;
	}
	$id = function_exists( 'pll_get_post' ) && pll_get_post( $p->ID ) ? pll_get_post( $p->ID ) : $p->ID;
	return get_permalink( $id ) . $anchor;
}

/* ------------------------------------------------------------------ */
/* Liseuse                                                             */
/* ------------------------------------------------------------------ */
add_shortcode(
	'ngondo_liseuse',
	function () {
		$base = content_url( '/uploads/magazine/pages/' );
		wp_enqueue_script( 'ngondo-liseuse', NGONDO_CORE_URL . 'assets/liseuse.js', array( 'ngondo-core' ), NGONDO_CORE_VERSION, true );
		$t = array(
			'prev'  => ngondo_t( 'Page précédente', 'Previous page' ),
			'next'  => ngondo_t( 'Page suivante', 'Next page' ),
			'first' => ngondo_t( 'Couverture', 'Cover' ),
			'full'  => ngondo_t( 'Plein écran', 'Full screen' ),
			'zoom'  => ngondo_t( 'Agrandir', 'Zoom' ),
			'pages' => ngondo_t( 'Pages', 'Pages' ),
			'page'  => ngondo_t( 'Page', 'Page' ),
			'of'    => ngondo_t( 'sur', 'of' ),
			'go'    => ngondo_t( 'Aller à la page', 'Go to page' ),
		);
		$people = array(
			array( 'Pamphile Yobè', ngondo_t( 'Rédaction', 'Editorial' ), ngondo_t( 'Auteur de « Sous le signe de l\'Éveil » ; président de la commission des rites et traditions du NGONDO', 'Author of “Under the sign of Awakening”; chair of the NGONDO rites and traditions commission' ) ),
			array( 'Michèle Esso', ngondo_t( 'Rédaction et photographie', 'Editorial and photography' ), '' ),
			array( 'Hervé Moukouri', ngondo_t( 'Rédaction', 'Editorial' ), '' ),
			array( 'Alex Onomo', ngondo_t( 'Mise en page et infographie', 'Layout and graphics' ), '' ),
		);
		$photos = array( 'Junior Ekotto', 'Victor Zébazé', 'Prince Elonlogue', 'Michèle Esso' );
		$ini    = function ( $n ) {
			$p = preg_split( '/\s+/', remove_accents( $n ) );
			return strtoupper( substr( $p[0], 0, 1 ) . substr( end( $p ), 0, 1 ) );
		};
		ob_start();
		?>
		<div class="ngd-readwrap">
		<div class="ngd-reader" id="lire" data-base="<?php echo esc_url( $base ); ?>" data-pages="<?php echo (int) NGONDO_MAG_PAGES; ?>" data-i18n="<?php echo esc_attr( wp_json_encode( $t ) ); ?>" oncontextmenu="return false">
			<div class="ngd-reader__bar">
				<div class="ngd-reader__title"><strong>Kalat'a Ngondo</strong> <span>« Epeñe » · <?php echo esc_html( ngondo_t( 'décembre 2026', 'December 2026' ) ); ?></span></div>
				<div class="ngd-reader__tools">
					<button type="button" class="ngd-reader__btn" data-act="first" aria-label="<?php echo esc_attr( $t['first'] ); ?>" title="<?php echo esc_attr( $t['first'] ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 6l-6 6 6 6M19 6l-6 6 6 6"/></svg></button>
					<label class="ngd-reader__goto"><span class="screen-reader-text"><?php echo esc_html( $t['go'] ); ?></span><input type="number" min="1" max="<?php echo (int) NGONDO_MAG_PAGES; ?>" value="1" inputmode="numeric"> <span>/ <?php echo (int) NGONDO_MAG_PAGES; ?></span></label>
					<button type="button" class="ngd-reader__btn" data-act="thumbs" aria-label="<?php echo esc_attr( $t['pages'] ); ?>" title="<?php echo esc_attr( $t['pages'] ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg></button>
					<button type="button" class="ngd-reader__btn" data-act="zoom" aria-label="<?php echo esc_attr( $t['zoom'] ); ?>" title="<?php echo esc_attr( $t['zoom'] ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-5-5M11 8v6M8 11h6"/></svg></button>
					<button type="button" class="ngd-reader__btn" data-act="full" aria-label="<?php echo esc_attr( $t['full'] ); ?>" title="<?php echo esc_attr( $t['full'] ); ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button>
				</div>
			</div>
			<div class="ngd-reader__stage">
				<button type="button" class="ngd-reader__nav ngd-reader__prev" data-act="prev" aria-label="<?php echo esc_attr( $t['prev'] ); ?>"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M15 5l-7 7 7 7"/></svg></button>
				<div class="ngd-reader__book" aria-live="polite"></div>
				<button type="button" class="ngd-reader__nav ngd-reader__next" data-act="next" aria-label="<?php echo esc_attr( $t['next'] ); ?>"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M9 5l7 7-7 7"/></svg></button>
			</div>
			<input class="ngd-reader__range" type="range" min="1" max="<?php echo (int) NGONDO_MAG_PAGES; ?>" value="1" aria-label="<?php echo esc_attr( $t['go'] ); ?>">
			<div class="ngd-reader__thumbs" hidden></div>
			<p class="ngd-reader__note"><?php echo esc_html( ngondo_t( 'Lecture en ligne uniquement. Pour recevoir le PDF, utilisez le formulaire ci-dessous.', 'Online reading only. To receive the PDF, use the form below.' ) ); ?></p>
		</div>
		<aside class="ngd-masthead" aria-label="<?php echo esc_attr( ngondo_t( 'La rédaction du magazine', 'The magazine team' ) ); ?>">
			<p class="ngd-masthead__kicker"><?php echo esc_html( ngondo_t( 'Ils ont fait ce numéro', 'The team behind this issue' ) ); ?></p>
			<h2 class="ngd-masthead__title"><?php echo esc_html( ngondo_t( 'La rédaction', 'The editorial team' ) ); ?></h2>
			<p class="ngd-masthead__issue">Kalat'a Ngondo · « Epeñe » · <?php echo esc_html( ngondo_t( 'décembre 2026 · 134 pages', 'December 2026 · 134 pages' ) ); ?></p>
			<ul class="ngd-masthead__people">
				<?php foreach ( $people as $pp ) : ?>
					<li><span class="ngd-masthead__av" aria-hidden="true"><?php echo esc_html( $ini( $pp[0] ) ); ?></span><span><strong><?php echo esc_html( $pp[0] ); ?></strong><small><?php echo esc_html( $pp[1] ); ?></small><?php if ( $pp[2] ) : ?><em><?php echo esc_html( $pp[2] ); ?></em><?php endif; ?></span></li>
				<?php endforeach; ?>
			</ul>
			<h3 class="ngd-masthead__sub"><?php echo esc_html( ngondo_t( 'Crédits photos', 'Photo credits' ) ); ?></h3>
			<p class="ngd-masthead__chips"><?php foreach ( $photos as $ph ) : ?><span><?php echo esc_html( $ph ); ?></span><?php endforeach; ?></p>
			<h3 class="ngd-masthead__sub"><?php echo esc_html( ngondo_t( 'Avec les mots de', 'With messages from' ) ); ?></h3>
			<ul class="ngd-masthead__words">
				<li><strong>S.M. Gaston Mbodi Épée</strong><small><?php echo esc_html( ngondo_t( 'Président en exercice du NGONDO', 'Acting President of the NGONDO' ) ); ?></small></li>
				<li><strong>Dr Roger Mbassa Ndiné</strong><small><?php echo esc_html( ngondo_t( 'Maire de la ville de Douala', 'Mayor of the City of Douala' ) ); ?></small></li>
			</ul>
			<a class="ngd-btn ngd-btn--orange ngd-masthead__cta" href="#recevoir"><?php echo esc_html( ngondo_t( 'Recevoir le PDF', 'Get the PDF' ) ); ?></a>
		</aside>
		</div>
		<?php
		return ob_get_clean();
	}
);

/* ------------------------------------------------------------------ */
/* Demande du PDF par e-mail ou WhatsApp                               */
/* ------------------------------------------------------------------ */
add_shortcode(
	'ngondo_recevoir_magazine',
	function () {
		wp_enqueue_script( 'ngondo-liseuse', NGONDO_CORE_URL . 'assets/liseuse.js', array( 'ngondo-core' ), NGONDO_CORE_VERSION, true );
		ob_start();
		?>
		<section class="ngd-receive" id="recevoir">
			<div class="ngd-receive__head">
				<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Gratuit', 'Free' ) ); ?></span>
				<h2><?php echo esc_html( ngondo_t( 'Recevoir le magazine en PDF', 'Receive the magazine as a PDF' ) ); ?></h2>
				<p><?php echo esc_html( ngondo_t( 'Indiquez votre nom et votre adresse e-mail : vous recevez aussitôt un lien personnel pour télécharger Kalat\'a Ngondo (PDF, 14 Mo). Vous pouvez aussi recevoir ce lien sur WhatsApp.', 'Enter your name and email address: you will immediately receive a personal link to download Kalat\'a Ngondo (PDF, 14 MB). You can also get the link on WhatsApp.' ) ); ?></p>
			</div>
			<form class="ngd-receive__form" novalidate>
				<div class="ngd-receive__tabs" role="radiogroup" aria-label="<?php echo esc_attr( ngondo_t( 'Mode de réception', 'How to receive it' ) ); ?>">
					<label><input type="radio" name="via" value="email" checked> <span><?php echo esc_html( ngondo_t( 'Par e-mail', 'By email' ) ); ?></span></label>
					<label><input type="radio" name="via" value="whatsapp"> <span><?php echo esc_html( ngondo_t( 'Par WhatsApp', 'By WhatsApp' ) ); ?></span></label>
				</div>
				<label class="ngd-field"><span><?php echo esc_html( ngondo_t( 'Nom et prénom', 'Full name' ) ); ?> *</span><input type="text" name="name" required maxlength="80" autocomplete="name"></label>
				<label class="ngd-field ngd-field--email"><span><?php echo esc_html( ngondo_t( 'Adresse e-mail', 'Email address' ) ); ?> *</span><input type="email" name="email" maxlength="120" autocomplete="email"></label>
				<label class="ngd-field ngd-field--wa" hidden><span><?php echo esc_html( ngondo_t( 'Numéro WhatsApp (avec l\'indicatif, ex. 237 6XX XX XX XX)', 'WhatsApp number (with country code, e.g. 237 6XX XX XX XX)' ) ); ?> *</span><input type="tel" name="phone" maxlength="20" autocomplete="tel" inputmode="tel"></label>
				<label class="ngd-hp" aria-hidden="true">Site <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
				<label class="ngd-check"><input type="checkbox" name="consent" value="1" required> <span><?php echo esc_html( ngondo_t( 'J\'accepte que le NGONDO conserve mon nom et mon contact pour m\'envoyer le magazine et ses communiqués. Je peux demander leur suppression à tout moment.', 'I agree that the NGONDO keeps my name and contact details to send me the magazine and its press releases. I can ask for their deletion at any time.' ) ); ?></span></label>
				<button type="submit" class="ngd-btn ngd-btn--orange ngd-btn--lg"><?php echo esc_html( ngondo_t( 'Recevoir le magazine', 'Send me the magazine' ) ); ?></button>
				<p class="ngd-receive__msg" role="status" aria-live="polite"></p>
			</form>
		</section>
		<?php
		return ob_get_clean();
	}
);

/** Adresse IP « anonymisée » pour limiter les abus. */
function ngondo_mag_ip_key() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	return 'ngd_magrl_' . substr( hash_hmac( 'sha256', $ip, wp_salt() ), 0, 20 );
}

function ngondo_mag_request() {
	$fail = function ( $fr, $en ) {
		wp_send_json_error( array( 'message' => ngondo_t( $fr, $en ) ), 400 );
	};
	if ( ! check_ajax_referer( 'ngondo_public', 'nonce', false ) ) {
		$fail( 'La page a expiré : rechargez-la puis réessayez.', 'The page has expired: reload it and try again.' );
	}
	if ( ! empty( $_POST['website'] ) ) { // phpcs:ignore
		wp_send_json_success( array( 'message' => 'OK' ) );
	}
	$via   = isset( $_POST['via'] ) && 'whatsapp' === $_POST['via'] ? 'whatsapp' : 'email'; // phpcs:ignore
	$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : ''; // phpcs:ignore
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : ''; // phpcs:ignore
	$phone = isset( $_POST['phone'] ) ? preg_replace( '/\D+/', '', wp_unslash( $_POST['phone'] ) ) : ''; // phpcs:ignore
	$lang  = isset( $_POST['lang'] ) && 'en' === $_POST['lang'] ? 'en' : 'fr'; // phpcs:ignore
	if ( empty( $_POST['consent'] ) ) { // phpcs:ignore
		$fail( 'Merci de cocher la case d\'accord.', 'Please tick the consent box.' );
	}
	if ( strlen( $name ) < 2 ) {
		$fail( 'Indiquez votre nom.', 'Please enter your name.' );
	}
	if ( 'email' === $via && ! is_email( $email ) ) {
		$fail( 'Adresse e-mail invalide.', 'Invalid email address.' );
	}
	if ( 'whatsapp' === $via && ( strlen( $phone ) < 8 || strlen( $phone ) > 15 ) ) {
		$fail( 'Numéro WhatsApp invalide : indiquez-le avec l\'indicatif du pays.', 'Invalid WhatsApp number: include the country code.' );
	}
	$rk = ngondo_mag_ip_key();
	$n  = (int) get_transient( $rk );
	if ( $n >= 5 ) {
		$fail( 'Trop de demandes depuis cette connexion. Réessayez dans une heure.', 'Too many requests from this connection. Please try again in an hour.' );
	}
	set_transient( $rk, $n + 1, HOUR_IN_SECONDS );
	if ( ! is_file( ngondo_mag_pdf_path() ) ) {
		$fail( 'Le magazine est momentanément indisponible. Réessayez plus tard.', 'The magazine is temporarily unavailable. Please try again later.' );
	}

	$token = wp_generate_password( 32, false, false );
	set_transient(
		'ngd_magdl_' . $token,
		array( 'n' => 0, 'who' => $email ? $email : $phone ),
		NGONDO_MAG_LINK_DAYS * DAY_IN_SECONDS
	);
	$link = add_query_arg( 'kalata', $token, home_url( '/' ) );

	/* Registre des demandes (consultable dans l'administration). */
	$log   = get_option( 'ngd_mag_requests', array() );
	$log[] = array( 'date' => current_time( 'mysql' ), 'name' => $name, 'email' => $email, 'phone' => $phone, 'via' => $via, 'lang' => $lang );
	update_option( 'ngd_mag_requests', array_slice( $log, -5000 ), false );

	$en = 'en' === $lang;
	if ( $email ) {
		$subject = $en ? 'Your copy of Kalat\'a Ngondo, the NGONDO 2026 magazine' : 'Votre exemplaire de Kalat\'a Ngondo, le magazine du NGONDO 2026';
		$cover   = '';
		$mp      = get_page_by_path( 'magazine' );
		if ( $mp ) {
			$cover = get_the_post_thumbnail_url( $mp, 'medium' );
		}
		$body  = '<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1b2233">';
		$body .= '<div style="height:6px;background:linear-gradient(90deg,#d7262e,#f39200,#f7c600,#2fa84f)"></div>';
		$body .= '<h1 style="font-size:22px;color:#14172a">' . esc_html( $en ? 'Hello ' . $name . ',' : 'Bonjour ' . $name . ',' ) . '</h1>';
		$body .= '<p>' . ( $en ? 'Thank you for your interest in the NGONDO. Here is your personal link to download <strong>Kalat\'a Ngondo</strong>, the magazine of the 2026 “Epeñe” edition (PDF, 14 MB):' : 'Merci de votre intérêt pour le NGONDO. Voici votre lien personnel pour télécharger <strong>Kalat\'a Ngondo</strong>, le magazine de l\'édition 2026 « Epeñe » (PDF, 14 Mo) :' ) . '</p>';
		if ( $cover ) {
			$body .= '<p style="text-align:center"><img src="' . esc_url( $cover ) . '" alt="Kalat\'a Ngondo" width="200" style="border-radius:4px"></p>';
		}
		$body .= '<p style="text-align:center"><a href="' . esc_url( $link ) . '" style="display:inline-block;background:#f9a51a;color:#14172a;font-weight:bold;padding:14px 26px;border-radius:999px;text-decoration:none">' . ( $en ? 'Download the magazine' : 'Télécharger le magazine' ) . '</a></p>';
		$body .= '<p style="font-size:13px;color:#4a5266">' . sprintf( $en ? 'This link is personal and valid for %1$d days (%2$d downloads).' : 'Ce lien est personnel et valable %1$d jours (%2$d téléchargements).', NGONDO_MAG_LINK_DAYS, NGONDO_MAG_LINK_MAX ) . '</p>';
		$body .= '<p>' . ( $en ? 'Kind regards,<br>The NGONDO team<br>' : 'Bien cordialement,<br>L\'équipe du NGONDO<br>' ) . '<a href="' . esc_url( home_url( '/' ) ) . '">ngondo-officiel.cm</a></p></div>';
		$from  = ngondo_opt( 'public_email', '' );
		$heads = array( 'Content-Type: text/html; charset=UTF-8' );
		if ( $from ) {
			$heads[] = 'From: NGONDO <' . $from . '>';
			$heads[] = 'Reply-To: NGONDO <' . $from . '>';
		}
		$sent = wp_mail( $email, $subject, $body, $heads );
		if ( ! $sent && 'email' === $via ) {
			$fail( 'L\'e-mail n\'a pas pu être envoyé. Vérifiez l\'adresse ou réessayez plus tard.', 'The email could not be sent. Check the address or try again later.' );
		}
	}
	$out = array(
		'message' => $en
			? ( 'whatsapp' === $via ? 'Your link is ready: WhatsApp will open with the message to save.' : 'Done! Check your inbox (and your spam folder): the download link has been sent to ' . $email . '.' )
			: ( 'whatsapp' === $via ? 'Votre lien est prêt : WhatsApp va s\'ouvrir avec le message à conserver.' : 'C\'est envoyé ! Consultez votre boîte de réception (et les indésirables) : le lien a été envoyé à ' . $email . '.' ),
	);
	if ( 'whatsapp' === $via ) {
		$msg        = $en
			? "NGONDO — Kalat'a Ngondo magazine (PDF, 14 MB)\nHello $name, here is your personal download link, valid " . NGONDO_MAG_LINK_DAYS . " days:\n$link"
			: "NGONDO — magazine Kalat'a Ngondo (PDF, 14 Mo)\nBonjour $name, voici votre lien personnel de téléchargement, valable " . NGONDO_MAG_LINK_DAYS . " jours :\n$link";
		$out['wa'] = 'https://wa.me/' . $phone . '?text=' . rawurlencode( $msg );
	}
	wp_send_json_success( $out );
}
add_action( 'wp_ajax_ngondo_mag_request', 'ngondo_mag_request' );
add_action( 'wp_ajax_nopriv_ngondo_mag_request', 'ngondo_mag_request' );

/** Téléchargement avec un lien personnel valide uniquement. */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['kalata'] ) ) { // phpcs:ignore
			return;
		}
		/* Les robots d'aperçu (WhatsApp, Facebook…) reçoivent une carte d'aperçu, sans consommer le lien. */
		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore
		if ( preg_match( '/WhatsApp|facebookexternalhit|Facebot|TelegramBot|Twitterbot|Slackbot|LinkedInBot|Discordbot|SkypeUriPreview|Pinterest|vkShare|redditbot|Applebot/i', $ua ) ) {
			$img = get_template_directory_uri() . '/assets/img/partage-ngondo-fr.jpg';
			header( 'Content-Type: text/html; charset=utf-8' );
			header( 'X-Robots-Tag: noindex' );
			echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Kalat\'a Ngondo — votre exemplaire du magazine</title>';
			echo '<meta property="og:type" content="website"><meta property="og:site_name" content="NGONDO">';
			echo '<meta property="og:title" content="Kalat\'a Ngondo — votre exemplaire du magazine (PDF)">';
			echo '<meta property="og:description" content="Lien personnel de téléchargement du magazine officiel du NGONDO 2026 « Epeñe ».">';
			echo '<meta property="og:image" content="' . esc_url( $img ) . '"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">';
			echo '<meta name="twitter:card" content="summary_large_image"></head><body></body></html>';
			exit;
		}
		$token = preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_GET['kalata'] ) ); // phpcs:ignore
		$data  = get_transient( 'ngd_magdl_' . $token );
		$path  = ngondo_mag_pdf_path();
		if ( ! $data || ! is_file( $path ) || (int) $data['n'] >= NGONDO_MAG_LINK_MAX ) {
			wp_safe_redirect( add_query_arg( 'lien', 'expire', ngondo_mag_page_url() ) . '#recevoir' );
			exit;
		}
		$data['n'] = (int) $data['n'] + 1;
		set_transient( 'ngd_magdl_' . $token, $data, NGONDO_MAG_LINK_DAYS * DAY_IN_SECONDS );
		nocache_headers();
		header( 'Content-Type: application/pdf' );
		header( 'Content-Disposition: attachment; filename="Kalata-Ngondo-decembre-2026.pdf"' );
		header( 'Content-Length: ' . filesize( $path ) );
		header( 'X-Robots-Tag: noindex' );
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		readfile( $path ); // phpcs:ignore
		exit;
	},
	1
);

/** Administration : liste des demandes et export CSV. */
add_action(
	'admin_menu',
	function () {
		add_submenu_page(
			'tools.php',
			'Demandes du magazine',
			'Demandes du magazine',
			'manage_options',
			'ngondo-magazine-requests',
			function () {
				$log = array_reverse( get_option( 'ngd_mag_requests', array() ) );
				echo '<div class="wrap"><h1>Demandes du magazine Kalat\'a Ngondo</h1>';
				echo '<p>' . count( $log ) . ' demande(s). <a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=ngondo_mag_csv' ), 'ngondo_mag_csv' ) ) . '">Exporter en CSV</a></p>';
				echo '<table class="widefat striped"><thead><tr><th>Date</th><th>Nom</th><th>E-mail</th><th>WhatsApp</th><th>Mode</th><th>Langue</th></tr></thead><tbody>';
				foreach ( array_slice( $log, 0, 500 ) as $r ) {
					echo '<tr><td>' . esc_html( $r['date'] ) . '</td><td>' . esc_html( $r['name'] ) . '</td><td>' . esc_html( $r['email'] ) . '</td><td>' . esc_html( $r['phone'] ) . '</td><td>' . esc_html( $r['via'] ) . '</td><td>' . esc_html( $r['lang'] ) . '</td></tr>';
				}
				echo '</tbody></table></div>';
			}
		);
	}
);
add_action(
	'admin_post_ngondo_mag_csv',
	function () {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ngondo_mag_csv' ) ) {
			wp_die( 'Accès refusé' );
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="demandes-magazine-ngondo.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore
		fputcsv( $out, array( 'date', 'nom', 'email', 'whatsapp', 'mode', 'langue' ), ';' );
		foreach ( get_option( 'ngd_mag_requests', array() ) as $r ) {
			fputcsv( $out, array( $r['date'], $r['name'], $r['email'], $r['phone'], $r['via'], $r['lang'] ), ';' );
		}
		fclose( $out ); // phpcs:ignore
		exit;
	}
);
