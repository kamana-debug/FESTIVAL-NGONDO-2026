<?php
/**
 * Les 15 cantons.
 */
get_header();
ngd_page_hero(
	ngondo_t( 'Les 15 cantons du peuple Sawa', 'The 15 cantons of the Sawa people' ),
	ngondo_t( 'Peuples de la côte', 'Coastal peoples' ),
	ngondo_t( 'Gardiens du fleuve Wouri, les cantons Sawa se réunissent chaque année sous la bannière du NGONDO pour honorer leurs ancêtres et célébrer leur identité commune.', 'Guardians of the Wouri river, the Sawa cantons gather every year under the banner of the NGONDO to honour their ancestors and celebrate their shared identity.' ),
	( function_exists( 'ngd_scene_image' ) ? ngd_scene_image( 'chefs', 1, 'ngd-hero' ) : '' )
);
?>
<div class="ngd-wrap ngd-section">
	<div class="ngd-sechead">
		<div>
			<span class="ngd-kicker"><?php echo esc_html( ngondo_t( 'Les gardiens de la tradition', 'The guardians of tradition' ) ); ?></span>
			<h2><?php echo esc_html( ngondo_t( 'Chaque canton, son chef, son histoire', 'Each canton, its chief, its story' ) ); ?></h2>
		</div>
	</div>
	<p class="ngd-lead"><?php echo esc_html( ngondo_t( 'En 2026, l\'Assemblée traditionnelle du peuple Sawa a accueilli deux nouveaux cantons, Bakaka et Malimba Océan. Cliquez sur un chef pour découvrir son canton, ses activités, ses photos et ses vidéos.', 'In 2026, the traditional assembly of the Sawa people welcomed two new cantons, Bakaka and Malimba Océan. Click on a chief to discover their canton, its activities, photos and videos.' ) ); ?></p>
	<?php echo function_exists( 'ngondo_chefs_html' ) ? ngondo_chefs_html( 0, 'large' ) : ''; // phpcs:ignore ?>
</div>
<?php
$parcours = function_exists( 'ngondo_parcours_html' ) ? ngondo_parcours_html() : '';
if ( $parcours ) :
	?>
<section class="ngd-section ngd-section--sand">
	<div class="ngd-wrap">
		<div class="ngd-sechead"><h2><?php echo esc_html( sprintf( ngondo_t( 'La caravane %d dans les cantons', 'The %d caravan across the cantons' ), ngondo_programme_year() ) ); ?></h2></div>
		<?php echo $parcours; // phpcs:ignore ?>
	</div>
</section>
<?php endif; ?>
<?php
get_footer();
