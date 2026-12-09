<?php
/**
 * Fonctions utilitaires partagées par l'extension et le thème.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Langue courante : 'fr' ou 'en' (Polylang si actif). */
if ( ! function_exists( 'ngondo_lang' ) ) {
	function ngondo_lang() {
		if ( function_exists( 'pll_current_language' ) ) {
			$l = pll_current_language( 'slug' );
			if ( $l ) {
				return 'en' === $l ? 'en' : 'fr';
			}
		}
		if ( isset( $_GET['lang'] ) && 'en' === $_GET['lang'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			return 'en';
		}
		return 'fr';
	}
}

/** Choisit le texte selon la langue. */
if ( ! function_exists( 'ngondo_t' ) ) {
	function ngondo_t( $fr, $en ) {
		return 'en' === ngondo_lang() ? $en : $fr;
	}
}

/** Option du site NGONDO (réglages). */
if ( ! function_exists( 'ngondo_opt' ) ) {
	function ngondo_opt( $key, $default = '' ) {
		$opts = get_option( 'ngondo_settings', array() );
		return ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) ? $opts[ $key ] : $default;
	}
}

/** Option bilingue : cherche key_fr / key_en. */
if ( ! function_exists( 'ngondo_opt_l' ) ) {
	function ngondo_opt_l( $key, $default = '' ) {
		$v = ngondo_opt( $key . '_' . ngondo_lang(), '' );
		if ( '' === $v ) {
			$v = ngondo_opt( $key . '_fr', $default );
		}
		return $v;
	}
}

/** URL d'une page par son slug français, traduite si Polylang est actif. */
if ( ! function_exists( 'ngondo_page_url' ) ) {
	function ngondo_page_url( $slug_fr ) {
		$page = get_page_by_path( $slug_fr );
		if ( ! $page ) {
			return home_url( '/' . $slug_fr . '/' );
		}
		$id = $page->ID;
		if ( function_exists( 'pll_get_post' ) ) {
			$tr = pll_get_post( $id, ngondo_lang() );
			if ( $tr ) {
				$id = $tr;
			}
		}
		return get_permalink( $id );
	}
}

/** Empreinte anonyme du visiteur (IP hachée, jamais stockée en clair). */
if ( ! function_exists( 'ngondo_visitor_hash' ) ) {
	function ngondo_visitor_hash() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		return hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) );
	}
}

/** Limiteur simple : $max actions par $window secondes pour une clé. */
if ( ! function_exists( 'ngondo_rate_limited' ) ) {
	function ngondo_rate_limited( $action, $max, $window ) {
		$key   = 'ngd_rl_' . md5( $action . ngondo_visitor_hash() );
		$count = (int) get_transient( $key );
		if ( $count >= $max ) {
			return true;
		}
		set_transient( $key, $count + 1, $window );
		return false;
	}
}

/** Date formatée en français ou en anglais. */
if ( ! function_exists( 'ngondo_date' ) ) {
	function ngondo_date( $timestamp, $format_fr = 'j F Y', $format_en = 'F j, Y' ) {
		return wp_date( ngondo_t( $format_fr, $format_en ), $timestamp );
	}
}
