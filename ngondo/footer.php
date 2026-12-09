</main>

<?php ngd_magazine_band(); ?>

<footer class="ngd-footer">
	<div class="ngd-footer__band">
		<div class="ngd-wrap ngd-footer__news">
			<div>
				<span class="ngd-kicker ngd-kicker--gold"><?php echo esc_html( ngondo_t( 'Newsletter officielle', 'Official newsletter' ) ); ?></span>
				<h2><?php echo esc_html( ngondo_t( 'Recevez les communiqués du NGONDO en premier', 'Get NGONDO press releases first' ) ); ?></h2>
			</div>
			<?php echo do_shortcode( '[ngondo_newsletter]' ); ?>
		</div>
	</div>
	<div class="ngd-wrap ngd-footer__grid">
		<div class="ngd-footer__about">
			<a class="ngd-brand ngd-brand--light" href="<?php echo esc_url( ngd_home_url() ); ?>">
				<img class="ngd-brand__logo" src="<?php echo esc_url( ngd_logo_url() ); ?>" alt="" width="44" height="64" loading="lazy">
				<span class="ngd-brand__name">NGONDO</span>
			</a>
			<p><?php echo esc_html( ngondo_t( 'Site officiel du NGONDO, assemblée traditionnelle, rituelle et culturelle du peuple Sawa, célébrée chaque année sur les berges du Wouri à Douala. Les communiqués officiels sont publiés ici en priorité.', 'Official website of the NGONDO, the traditional, ritual and cultural assembly of the Sawa people, celebrated every year on the banks of the Wouri in Douala. Official press releases are published here first.' ) ); ?></p>
			<?php echo ngd_socials(); // phpcs:ignore ?>
		</div>
		<div>
			<h3><?php echo esc_html( ngondo_t( 'Le NGONDO', 'The NGONDO' ) ); ?></h3>
			<ul>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'le-ngondo' ) ); ?>"><?php echo esc_html( ngondo_t( 'Présentation et instances', 'About and governance' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'patrimoine' ) ); ?>"><?php echo esc_html( ngondo_t( 'Patrimoine et rituels', 'Heritage and rituals' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( get_post_type_archive_link( 'ngondo_canton' ) ); ?>"><?php echo esc_html( ngondo_t( 'Les 15 cantons', 'The 15 cantons' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'mediatheque' ) ); ?>"><?php echo esc_html( ngondo_t( 'Médiathèque', 'Media library' ) ); ?></a></li>
			</ul>
		</div>
		<div>
			<h3><?php echo esc_html( ngondo_t( 'Participer', 'Take part' ) ); ?></h3>
			<ul>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'programme' ) ); ?>"><?php echo esc_html( ngondo_t( 'Programme', 'Programme' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'miss-ngondo' ) ); ?>"><?php echo esc_html( ngondo_t( 'Miss Ngondo 2026', 'Miss Ngondo 2026' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'espace-pro' ) ); ?>"><?php echo esc_html( ngondo_t( 'Stands, sponsors, presse', 'Stands, sponsors, press' ) ); ?></a></li>
				<li><a href="<?php echo esc_url( ngondo_page_url( 'infos-pratiques' ) ); ?>"><?php echo esc_html( ngondo_t( 'Infos pratiques', 'Visitor info' ) ); ?></a></li>
			</ul>
		</div>
		<div>
			<h3><?php echo esc_html( ngondo_t( 'Contact', 'Contact' ) ); ?></h3>
			<ul class="ngd-footer__contact">
				<?php $mail = ngondo_opt( 'public_email', '' ); ?>
				<?php if ( $mail ) : ?><li><?php echo ngd_icon( 'mail', 16 ); // phpcs:ignore ?><a href="mailto:<?php echo esc_attr( antispambot( $mail ) ); ?>"><?php echo esc_html( antispambot( $mail ) ); ?></a></li><?php endif; ?>
				<?php $tel = ngondo_opt( 'contact_phone', '' ); ?>
				<?php if ( $tel ) : ?><li><?php echo ngd_icon( 'phone', 16 ); // phpcs:ignore ?><a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $tel ) ); ?>"><?php echo esc_html( $tel ); ?></a></li><?php endif; ?>
				<li><?php echo ngd_icon( 'pin', 16 ); // phpcs:ignore ?><span><?php echo esc_html( ngondo_opt_l( 'address', 'Douala, Cameroun' ) ); ?></span></li>
			</ul>
		</div>
	</div>
	<div class="ngd-footer__bottom">
		<div class="ngd-wrap">
			<span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> NGONDO · <?php echo esc_html( ngondo_t( 'Tous droits réservés', 'All rights reserved' ) ); ?> · <button type="button" class="ngd-linkbtn" data-ngd-cookies-open><?php echo esc_html( ngondo_t( 'Gérer les cookies', 'Cookie settings' ) ); ?></button></span>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'ngd-footer__menu',
					'depth'          => 1,
					'fallback_cb'    => false,
				)
			);
			?>
		</div>
	</div>
</footer>
<button type="button" class="ngd-totop" aria-label="<?php echo esc_attr( ngondo_t( 'Revenir en haut de la page', 'Back to top' ) ); ?>" title="<?php echo esc_attr( ngondo_t( 'Haut de page', 'Back to top' ) ); ?>" hidden><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
<?php wp_footer(); ?>
</body>
</html>
