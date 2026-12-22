<?php
/**
 * Plugin Name: NGONDO Core
 * Description: Fonctions du site officiel du NGONDO : cantons, programme, vote Miss Ngondo gratuit, newsletter, contact, fenêtre d'accueil et sécurité.
 * Version: 1.9.0
 * Author: NGONDO — webmaster
 * Text Domain: ngondo-core
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NGONDO_CORE_VERSION', '1.3.0' );
define( 'NGONDO_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'NGONDO_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once NGONDO_CORE_DIR . 'includes/helpers.php';
require_once NGONDO_CORE_DIR . 'includes/content-types.php';
require_once NGONDO_CORE_DIR . 'includes/settings.php';
require_once NGONDO_CORE_DIR . 'includes/programme.php';
require_once NGONDO_CORE_DIR . 'includes/vote.php';
require_once NGONDO_CORE_DIR . 'includes/forms.php';
require_once NGONDO_CORE_DIR . 'includes/landing.php';
require_once NGONDO_CORE_DIR . 'includes/security.php';
require_once NGONDO_CORE_DIR . 'includes/seo.php';
require_once NGONDO_CORE_DIR . 'includes/links.php';
require_once NGONDO_CORE_DIR . 'includes/cookies.php';
require_once NGONDO_CORE_DIR . 'includes/videos.php';
require_once NGONDO_CORE_DIR . 'includes/miss.php';
require_once NGONDO_CORE_DIR . 'includes/magazine.php';
require_once NGONDO_CORE_DIR . 'includes/presse.php';

register_activation_hook( __FILE__, 'ngondo_core_activate' );
function ngondo_core_activate() {
	ngondo_register_content_types();
	flush_rewrite_rules();
}

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'wp_enqueue_scripts', function () {
	wp_register_script( 'ngondo-core', NGONDO_CORE_URL . 'assets/core.js', array(), NGONDO_CORE_VERSION, true );
	wp_localize_script(
		'ngondo-core',
		'NGONDO_CORE',
		array(
			'ajax'  => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'ngondo_public' ),
			'lang'  => ngondo_lang(),
		)
	);
	wp_enqueue_script( 'ngondo-core' );
} );
