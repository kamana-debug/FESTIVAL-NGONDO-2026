<?php
get_header();
ngd_page_hero( ngondo_t( 'Page introuvable', 'Page not found' ), '404', ngondo_t( "La page demandée n'existe pas ou a été déplacée.", 'The page you requested does not exist or has moved.' ) );
?>
<div class="ngd-wrap ngd-section ngd-404">
	<?php get_search_form(); ?>
	<p><a class="ngd-btn ngd-btn--gold" href="<?php echo esc_url( ngd_home_url() ); ?>"><?php echo esc_html( ngondo_t( "Retour à l'accueil", 'Back to home' ) ); ?></a></p>
</div>
<?php
get_footer();
