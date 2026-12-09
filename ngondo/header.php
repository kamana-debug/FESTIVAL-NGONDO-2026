<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="ngd-skip" href="#contenu"><?php echo esc_html( ngondo_t( 'Aller au contenu', 'Skip to content' ) ); ?></a>

<div class="ngd-topbar">
	<div class="ngd-wrap ngd-topbar__in">
		<span class="ngd-topbar__date"><?php echo esc_html( wp_date( ngondo_t( 'l j F Y', 'l, F j, Y' ) ) ); ?> · Douala, Cameroun</span>
		<div class="ngd-topbar__right">
			<a href="<?php echo esc_url( ngondo_page_url( 'actualites' ) ); ?>"><?php echo esc_html( ngondo_t( 'Communiqués', 'Press releases' ) ); ?></a>
			<a href="<?php echo esc_url( ngondo_page_url( 'espace-pro' ) ); ?>"><?php echo esc_html( ngondo_t( 'Presse & partenaires', 'Press & partners' ) ); ?></a>
			<a href="<?php echo esc_url( ngondo_page_url( 'contact' ) ); ?>"><?php echo esc_html( ngondo_t( 'Contact', 'Contact' ) ); ?></a>
			<?php echo ngd_socials(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<?php ngd_lang_switcher(); ?>
		</div>
	</div>
</div>

<header class="ngd-header" id="ngd-header">
	<div class="ngd-wrap ngd-header__in">
		<a class="ngd-brand" href="<?php echo esc_url( ngd_home_url() ); ?>" rel="home">
			<img class="ngd-brand__logo" src="<?php echo esc_url( ngd_logo_url() ); ?>" alt="" width="56" height="82">
			<span class="ngd-brand__text">
				<span class="ngd-brand__name">NGONDO</span>
				<span class="ngd-brand__tag"><?php echo esc_html( ngondo_t( 'Assemblée traditionnelle du peuple Sawa · Patrimoine culturel immatériel UNESCO', 'Traditional assembly of the Sawa people · UNESCO intangible cultural heritage' ) ); ?></span>
			</span>
		</a>
		<div class="ngd-header__cta">
			<?php ngd_lang_switcher( 'header' ); ?>
			<a class="ngd-btn ngd-btn--outline" href="<?php echo esc_url( ngondo_page_url( 'programme' ) ); ?>"><?php echo ngd_icon( 'calendar', 18 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_t( 'Programme', 'Programme' ) ); ?></span></a>
			<a class="ngd-btn ngd-btn--red" href="<?php echo esc_url( ngondo_page_url( 'magazine' ) ); ?>"><?php echo ngd_icon( 'book', 18 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_t( 'Le magazine', 'The magazine' ) ); ?></span></a>
			<button class="ngd-iconbtn ngd-search-toggle" type="button" aria-expanded="false" aria-controls="ngd-search" aria-label="<?php echo esc_attr( ngondo_t( 'Rechercher', 'Search' ) ); ?>"><?php echo ngd_icon( 'search', 22 ); // phpcs:ignore ?></button>
			<button class="ngd-iconbtn ngd-nav-toggle" type="button" aria-expanded="false" aria-controls="ngd-nav" aria-label="<?php echo esc_attr( ngondo_t( 'Ouvrir le menu', 'Open menu' ) ); ?>"><?php echo ngd_icon( 'menu', 24 ); // phpcs:ignore ?></button>
		</div>
	</div>
	<nav class="ngd-nav" id="ngd-nav" aria-label="<?php echo esc_attr( ngondo_t( 'Navigation principale', 'Main navigation' ) ); ?>">
		<div class="ngd-wrap">
			<div class="ngd-nav__lang">
				<?php ngd_lang_switcher( 'menu' ); ?>
				<form class="ngd-nav__search" role="search" method="get" action="<?php echo esc_url( ngd_home_url() ); ?>">
					<label class="screen-reader-text" for="ngd-nav-s"><?php echo esc_html( ngondo_t( 'Rechercher sur le site', 'Search the site' ) ); ?></label>
					<input id="ngd-nav-s" type="search" name="s" placeholder="<?php echo esc_attr( ngondo_t( 'Rechercher sur le site…', 'Search the site…' ) ); ?>">
					<button type="submit" aria-label="<?php echo esc_attr( ngondo_t( 'Rechercher', 'Search' ) ); ?>"><?php echo ngd_icon( 'search', 20 ); // phpcs:ignore ?></button>
				</form>
			</div>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'ngd-menu',
					'fallback_cb'    => 'ngd_fallback_menu',
					'depth'          => 2,
					'walker'         => new NGD_Mega_Walker(),
				)
			);
			?>
		</div>
	</nav>
	<div class="ngd-search" id="ngd-search" hidden>
		<div class="ngd-wrap"><?php get_search_form(); ?></div>
	</div>
</header>

<?php get_template_part( 'template-parts/ticker' ); ?>

<main id="contenu" class="ngd-main">
