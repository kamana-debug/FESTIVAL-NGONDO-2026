<?php
/**
 * Durcissement de sécurité (complète Wordfence et les protections LWS).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Ne pas annoncer la version de WordPress. */
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

/* XML-RPC désactivé (cible fréquente d'attaques par force brute). */
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
remove_action( 'wp_head', 'rsd_link' );
remove_action( 'wp_head', 'wlwmanifest_link' );

/* Mots de passe d'application désactivés (non utilisés). */
add_filter( 'wp_is_application_passwords_available', '__return_false' );

/* Empêcher l'énumération des comptes (?author=1 et API REST /users). */
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() && isset( $_GET['author'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
	if ( ! is_user_logged_in() && is_author() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( is_user_logged_in() ) {
		return $endpoints;
	}
	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}
	return $endpoints;
} );
add_filter( 'oembed_response_data', function ( $data ) {
	unset( $data['author_name'], $data['author_url'] );
	return $data;
} );

/* Messages de connexion génériques. */
add_filter( 'login_errors', function () {
	return ngondo_t( 'Identifiants incorrects.', 'Incorrect credentials.' );
} );

/* Limitation des tentatives de connexion : 5 échecs = blocage 15 minutes. */
add_filter( 'authenticate', function ( $user, $username ) {
	if ( empty( $username ) ) {
		return $user;
	}
	$key = 'ngd_login_' . md5( ngondo_visitor_hash() );
	if ( (int) get_transient( $key ) >= 5 ) {
		return new WP_Error( 'ngd_locked', 'Trop de tentatives. Réessayez dans 15 minutes.' );
	}
	return $user;
}, 30, 2 );
add_action( 'wp_login_failed', function () {
	$key = 'ngd_login_' . md5( ngondo_visitor_hash() );
	set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
} );
add_action( 'wp_login', function () {
	delete_transient( 'ngd_login_' . md5( ngondo_visitor_hash() ) );
} );

/* En-têtes HTTP de sécurité. */
add_action( 'send_headers', function () {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()' );
	if ( is_ssl() ) {
		header( 'Strict-Transport-Security: max-age=15552000' );
	}
} );

/* Les contributeurs ne peuvent pas envoyer de fichiers exécutables. */
add_filter( 'upload_mimes', function ( $mimes ) {
	unset( $mimes['svg'], $mimes['svgz'], $mimes['exe'], $mimes['php'] );
	return $mimes;
} );
