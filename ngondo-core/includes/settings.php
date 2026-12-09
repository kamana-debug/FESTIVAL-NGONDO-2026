<?php
/**
 * Page de réglages « NGONDO » dans l'administration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function ngondo_settings_schema() {
	return array(
		'Édition en cours'           => array(
			'edition_fr'     => array( 'Nom de l\'édition (FR)', 'text', 'NGONDO 2026' ),
			'edition_en'     => array( 'Nom de l\'édition (EN)', 'text', 'NGONDO 2026' ),
			'theme_fr'       => array( 'Thème de l\'année (FR)', 'text', '' ),
			'theme_en'       => array( 'Thème de l\'année (EN)', 'text', '' ),
			'hero_text_fr'   => array( 'Texte d\'accroche de l\'accueil (FR)', 'textarea', '' ),
			'hero_text_en'   => array( 'Texte d\'accroche de l\'accueil (EN)', 'textarea', '' ),
			'hero_image'     => array( 'Image de fond de l\'accueil (URL de la médiathèque)', 'url', '' ),
			'hero_video'     => array( 'Lien de la vidéo immersive (YouTube ou Facebook)', 'url', '' ),
			'next_date'      => array( 'Date de la prochaine apothéose (compte à rebours si aucun événement à venir)', 'datetime', '' ),
			'magazine_pdf'   => array( 'Lien du PDF du magazine (téléchargement)', 'url', '' ),
			'ticker_fr'      => array( 'Bandeau « À la une » (FR) — une ligne par message, laisser vide pour les derniers articles', 'textarea', '' ),
			'ticker_en'      => array( 'Bandeau « À la une » (EN)', 'textarea', '' ),
		),
		'Vidéos (NGONDO TV)'         => array(
			'videos' => array( 'Une vidéo par ligne : identifiant YouTube | titre FR | titre EN | crédit (chaîne) | lien de la chaîne | étiquettes (miss, rites, carnaval, ou nom court d\'un canton : deido, bassa…)', 'textarea', '' ),
		),
		'Coordonnées et réseaux'     => array(
			'public_email'   => array( 'E-mail affiché sur le site', 'email', '' ),
			'google_verify'  => array( 'Code de validation Google Search Console (balise meta, valeur « content » seulement)', 'text', '' ),
			'bing_verify'    => array( 'Code de validation Bing Webmaster Tools (valeur « content » seulement)', 'text', '' ),
			'contact_email'  => array( 'E-mail qui reçoit les messages du formulaire (non affiché)', 'email', '' ),
			'contact_phone'  => array( 'Téléphone affiché', 'text', '' ),
			'address_fr'     => array( 'Adresse (FR)', 'textarea', '' ),
			'address_en'     => array( 'Adresse (EN)', 'textarea', '' ),
			'facebook'       => array( 'Page Facebook', 'url', '' ),
			'instagram'      => array( 'Instagram', 'url', '' ),
			'tiktok'         => array( 'TikTok', 'url', '' ),
			'youtube'        => array( 'YouTube', 'url', '' ),
		),
		'Fenêtre d\'accueil'         => array(
			'landing_on'     => array( 'Afficher la fenêtre d\'accueil', 'checkbox', '' ),
			'landing_delay'  => array( 'Délai avant affichage (secondes de navigation, 0 = à l\'arrivée)', 'number', '0' ),
			'landing_kicker_fr' => array( 'Surtitre (FR)', 'text', '' ),
			'landing_kicker_en' => array( 'Surtitre (EN)', 'text', '' ),
			'landing_title_fr'  => array( 'Titre (FR)', 'text', '' ),
			'landing_title_en'  => array( 'Titre (EN)', 'text', '' ),
			'landing_text_fr'   => array( 'Texte (FR)', 'textarea', '' ),
			'landing_text_en'   => array( 'Texte (EN)', 'textarea', '' ),
			'landing_btn_fr'    => array( 'Bouton (FR)', 'text', '' ),
			'landing_btn_en'    => array( 'Bouton (EN)', 'text', '' ),
			'landing_link2'  => array( 'Lien du 2e bouton (ex. PDF à télécharger)', 'url', '' ),
			'landing_btn2_fr' => array( 'Texte du 2e bouton (FR)', 'text', '' ),
			'landing_btn2_en' => array( 'Texte du 2e bouton (EN)', 'text', '' ),
			'landing_link'      => array( 'Lien du bouton', 'url', '' ),
			'landing_image'     => array( 'Image (URL de la médiathèque)', 'url', '' ),
			'landing_start'     => array( 'Afficher à partir du', 'datetime', '' ),
			'landing_end'       => array( 'Afficher jusqu\'au', 'datetime', '' ),
			'landing_freq'      => array( 'Fréquence par visiteur', 'select', 'day', array( 'session' => 'Une fois par visite', 'day' => 'Une fois par jour', 'week' => 'Une fois par semaine' ) ),
			'landing_version'   => array( 'Version (changer ce numéro réaffiche la fenêtre à tous)', 'text', '1' ),
		),
		'Vote Miss Ngondo'           => array(
			'vote_open'      => array( 'Vote ouvert', 'checkbox', '' ),
			'vote_counts'    => array( 'Afficher les compteurs de votes au public', 'checkbox', '' ),
			'vote_end'       => array( 'Clôture automatique du vote', 'datetime', '' ),
			'vote_per_day'   => array( 'Votes par visiteur et par jour (toutes candidates confondues)', 'number', '5' ),
		),
	);
}

add_action( 'admin_menu', function () {
	add_menu_page( 'NGONDO', 'NGONDO', 'manage_options', 'ngondo-settings', 'ngondo_settings_page', 'dashicons-flag', 3 );
	add_submenu_page( 'ngondo-settings', 'Réglages NGONDO', 'Réglages', 'manage_options', 'ngondo-settings', 'ngondo_settings_page' );
	add_submenu_page( 'ngondo-settings', 'Outils NGONDO', 'Exports et votes', 'manage_options', 'ngondo-tools', 'ngondo_tools_page' );
} );

add_action( 'admin_init', function () {
	register_setting(
		'ngondo_settings_group',
		'ngondo_settings',
		array( 'sanitize_callback' => 'ngondo_sanitize_settings' )
	);
} );

function ngondo_sanitize_settings( $input ) {
	$out = array();
	foreach ( ngondo_settings_schema() as $fields ) {
		foreach ( $fields as $key => $def ) {
			$v = isset( $input[ $key ] ) ? $input[ $key ] : '';
			switch ( $def[1] ) {
				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( $v );
					break;
				case 'url':
					$out[ $key ] = esc_url_raw( $v );
					break;
				case 'email':
					$out[ $key ] = sanitize_email( $v );
					break;
				case 'checkbox':
					$out[ $key ] = $v ? '1' : '';
					break;
				case 'number':
					$out[ $key ] = (string) max( 1, (int) $v );
					break;
				case 'datetime':
					$v = sanitize_text_field( $v );
					if ( '' === $v ) {
						$out[ $key ] = '';
					} else {
						$dt          = date_create_immutable( str_replace( 'T', ' ', $v ), wp_timezone() );
						$out[ $key ] = $dt ? (string) $dt->getTimestamp() : '';
					}
					break;
				case 'select':
					$out[ $key ] = array_key_exists( $v, $def[3] ) ? $v : $def[2];
					break;
				default:
					$out[ $key ] = sanitize_text_field( $v );
			}
		}
	}
	return $out;
}

function ngondo_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$opts = get_option( 'ngondo_settings', array() );
	echo '<div class="wrap"><h1>Réglages du site NGONDO</h1>';
	echo '<p>Ces réglages pilotent l\'accueil, la fenêtre d\'accueil, le vote et les coordonnées. Les contenus (articles, cantons, programme, candidates) se gèrent dans leurs menus.</p>';
	echo '<form method="post" action="options.php">';
	settings_fields( 'ngondo_settings_group' );
	foreach ( ngondo_settings_schema() as $section => $fields ) {
		echo '<h2>' . esc_html( $section ) . '</h2><table class="form-table" role="presentation">';
		foreach ( $fields as $key => $def ) {
			$val  = isset( $opts[ $key ] ) ? $opts[ $key ] : $def[2];
			$name = 'ngondo_settings[' . $key . ']';
			echo '<tr><th scope="row"><label for="ngd_' . esc_attr( $key ) . '">' . esc_html( $def[0] ) . '</label></th><td>';
			switch ( $def[1] ) {
				case 'textarea':
					echo '<textarea class="large-text" rows="3" id="ngd_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $val ) . '</textarea>';
					break;
				case 'checkbox':
					echo '<input type="checkbox" id="ngd_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $val, '1', false ) . '>';
					break;
				case 'datetime':
					$v = $val ? wp_date( 'Y-m-d\TH:i', (int) $val ) : '';
					echo '<input type="datetime-local" id="ngd_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '">';
					break;
				case 'select':
					echo '<select id="ngd_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '">';
					foreach ( $def[3] as $k => $label ) {
						echo '<option value="' . esc_attr( $k ) . '" ' . selected( $val, $k, false ) . '>' . esc_html( $label ) . '</option>';
					}
					echo '</select>';
					break;
				default:
					$type = in_array( $def[1], array( 'url', 'email', 'number' ), true ) ? $def[1] : 'text';
					echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="ngd_' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}
	submit_button( 'Enregistrer' );
	echo '</form></div>';
}

/* ---------- Outils : export des abonnés, export et remise à zéro des votes ---------- */

function ngondo_tools_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$base = admin_url( 'admin-post.php' );
	echo '<div class="wrap"><h1>Exports et votes</h1>';
	echo '<h2>Newsletter</h2><p>Exporter les abonnés confirmés (CSV, importable dans MailPoet ou Brevo).</p>';
	echo '<p><a class="button button-primary" href="' . esc_url( wp_nonce_url( add_query_arg( 'action', 'ngondo_export_subscribers', $base ), 'ngondo_export' ) ) . '">Télécharger les abonnés (CSV)</a></p>';
	echo '<h2>Vote Miss Ngondo</h2>';
	echo '<p><a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( 'action', 'ngondo_export_votes', $base ), 'ngondo_export' ) ) . '">Télécharger les résultats (CSV)</a></p>';
	echo '<form method="post" action="' . esc_url( $base ) . '" onsubmit="return confirm(\'Remettre tous les compteurs de votes à zéro ? Cette action est définitive.\');">';
	echo '<input type="hidden" name="action" value="ngondo_reset_votes">';
	wp_nonce_field( 'ngondo_reset_votes' );
	echo '<p><button class="button button-link-delete">Remettre les votes à zéro</button></p></form></div>';
}

function ngondo_csv_out( $filename, $rows ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=' . $filename );
	$out = fopen( 'php://output', 'w' );
	fwrite( $out, "\xEF\xBB\xBF" );
	foreach ( $rows as $r ) {
		fputcsv( $out, $r, ';' );
	}
	fclose( $out );
	exit;
}

add_action( 'admin_post_ngondo_export_subscribers', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ngondo_export' ) ) {
		wp_die( 'Accès refusé' );
	}
	$rows = array( array( 'email', 'langue', 'date' ) );
	$subs = get_posts( array( 'post_type' => 'ngondo_subscriber', 'numberposts' => -1, 'post_status' => 'private', 'meta_key' => 'ngd_confirmed', 'meta_value' => '1' ) );
	foreach ( $subs as $s ) {
		$rows[] = array( $s->post_title, get_post_meta( $s->ID, 'ngd_lang', true ), $s->post_date );
	}
	ngondo_csv_out( 'abonnes-ngondo.csv', $rows );
} );

add_action( 'admin_post_ngondo_export_votes', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ngondo_export' ) ) {
		wp_die( 'Accès refusé' );
	}
	$rows = array( array( 'candidate', 'canton', 'votes' ) );
	$c    = get_posts( array( 'post_type' => 'ngondo_candidate', 'numberposts' => -1, 'lang' => '' ) );
	foreach ( $c as $p ) {
		$rows[] = array( $p->post_title, get_post_meta( $p->ID, 'ngd_canton', true ), (int) get_post_meta( $p->ID, 'ngd_votes', true ) );
	}
	ngondo_csv_out( 'votes-miss-ngondo.csv', $rows );
} );

add_action( 'admin_post_ngondo_reset_votes', function () {
	if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'ngondo_reset_votes' ) ) {
		wp_die( 'Accès refusé' );
	}
	$c = get_posts( array( 'post_type' => 'ngondo_candidate', 'numberposts' => -1, 'fields' => 'ids', 'lang' => '' ) );
	foreach ( $c as $id ) {
		update_post_meta( $id, 'ngd_votes', 0 );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=ngondo-tools&reset=1' ) );
	exit;
} );
