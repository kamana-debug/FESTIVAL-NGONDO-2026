<?php
/**
 * NGONDO — contenus tirés du magazine « Kalat'a Ngondo » (décembre 2026).
 * Chargé par import.php : ngdm_cantons() après les cantons, ngdm_content() après les articles.
 * Source des textes : Kalat'a Ngondo, déc. 2026 (rédaction : Pamphile Yobe, Michèle Esso, Hervé Moukouri ;
 * photos : Junior Ekotto, Victor Zébazé, Prince Elonlogue, Michèle Esso).
 */

define( 'NGDM_DIR', __DIR__ . '/magazine' );
define( 'NGDM_PDF_URL', home_url( '/wp-content/uploads/magazine/kalata-ngondo-decembre-2026.pdf' ) );
define( 'NGDM_CREDIT_FR', '<p class="ngd-sources">D\'après <em>Kalat\'a Ngondo</em>, le magazine du NGONDO, décembre 2026. Photos : Junior Ekotto, Victor Zébazé, Prince Elonlogue, Michèle Esso.</p>' );
define( 'NGDM_CREDIT_EN', '<p class="ngd-sources">Based on <em>Kalat\'a Ngondo</em>, the NGONDO magazine, December 2026. Photos: Junior Ekotto, Victor Zébazé, Prince Elonlogue, Michèle Esso.</p>' );

function ngdm_img( $key, $title, $scene = '', $gallery = false ) {
	$path = NGDM_DIR . '/' . $key . '.jpg';
	if ( ! is_file( $path ) ) {
		WP_CLI::warning( "Image magazine absente : $key" );
		return 0;
	}
	$id = ngdi_image( $path, $title, $title . ' — Kalat\'a Ngondo, déc. 2026' );
	if ( $id ) {
		update_post_meta( $id, 'ngd_magazine', '1' );
		if ( $scene ) {
			update_post_meta( $id, 'ngd_scene', $scene );
		}
		if ( $gallery ) {
			update_post_meta( $id, 'ngd_gallery', '1' );
		}
	}
	return $id;
}

/** Données des cantons et de leurs chefs (magazine). */
function ngdm_chiefs() {
	$sm = function ( $n ) {
		return array( 'S.M. ' . $n, 'H.M. ' . $n );
	};
	return array(
		'bassa'          => array( 'name' => $sm( 'Gaston Mbodi Épée' ), 'title' => array( 'Chef supérieur du canton Bassa du Wouri', 'Superior Chief of Bassa du Wouri canton' ), 'role' => array( 'Président en exercice du NGONDO', 'Acting President of the NGONDO' ), 'reine' => array( 'reine-bassa', 'Reine du canton Bassa du Wouri', 'Queen of Bassa du Wouri canton' ) ),
		'bakoko-wouri'   => array( 'name' => $sm( 'Érick Jamil Songue Madiba' ), 'title' => array( 'Chef supérieur du canton Bakoko du Wouri', 'Superior Chief of Bakoko du Wouri canton' ), 'role' => array( '1er vice-président du NGONDO', '1st Vice-President of the NGONDO' ), 'reine' => array( 'reine-bakoko-wouri', 'Reine du canton Bakoko du Wouri', 'Queen of Bakoko du Wouri canton' ) ),
		'bakoko-moungo'  => array( 'name' => $sm( 'Essawe Njocke Maurice' ), 'title' => array( 'Chef supérieur du canton Bakoko-Moungo', 'Superior Chief of Bakoko-Moungo canton' ), 'role' => array( '2e vice-président du NGONDO', '2nd Vice-President of the NGONDO' ), 'reine' => array( 'reine-bakoko-moungo', 'Reine du canton Bakoko-Moungo', 'Queen of Bakoko-Moungo canton' ) ),
		'bele-bele'      => array( 'name' => $sm( 'Paul Milord Mbappe Bwanga' ), 'title' => array( 'Chef supérieur du canton Bèlè Bèlè', 'Superior Chief of Bèlè Bèlè canton' ), 'role' => array( 'Président sortant du NGONDO', 'Outgoing President of the NGONDO' ) ),
		'deido'          => array( 'name' => $sm( 'Ekwalla Essaka Frédéric James' ), 'title' => array( 'Chef supérieur du canton Deïdo', 'Superior Chief of Deïdo canton' ), 'role' => array( 'Canton de Miss Ngondo 2026', 'Home canton of Miss Ngondo 2026' ), 'reine' => array( 'reine-mere-deido', 'Reine Mère du canton Deïdo', 'Queen Mother of Deïdo canton' ) ),
		'bonkeng-penja'  => array( 'name' => $sm( 'Dissake Dieudonné' ), 'title' => array( 'Chef supérieur du canton Bonkeng-Penja', 'Superior Chief of Bonkeng-Penja canton' ), 'role' => array( 'Terre du poivre de Penja', 'Land of Penja pepper' ) ),
		'njo-njo'        => array( 'name' => $sm( 'Jean-Yves Eboumbou Douala Manga Bell' ), 'title' => array( 'King Bell · Chef supérieur du canton Bell (Njo Njo)', 'King Bell · Superior Chief of Bell (Njo Njo) canton' ), 'role' => array( 'Gardien de l\'héritage Duala Manga Bell', 'Guardian of the Duala Manga Bell legacy' ), 'reine' => array( 'reine-njo-njo', 'Reine du canton Bell', 'Queen of Bell canton' ) ),
		'bonambela'      => array( 'name' => $sm( 'Dr Louis Din Dika Akwa IV' ), 'title' => array( 'King Akwa · Chef supérieur du canton Akwa (Bonambela)', 'King Akwa · Superior Chief of Akwa (Bonambela) canton' ), 'role' => array( 'Sacré le 10 octobre 2026', 'Crowned on 10 October 2026' ), 'reine' => array( 'reine-bonambela', 'Reine Akwa', 'Queen Akwa' ) ),
		'bodiman'        => array( 'name' => $sm( 'Ngalle Édouard Jean Walther' ), 'title' => array( 'Chef supérieur du canton Bodiman', 'Superior Chief of Bodiman canton' ), 'role' => array( 'Escale fluviale du 6 juin', 'River stop of 6 June' ), 'reine' => array( 'reine-bodiman', 'Reine du canton Bodiman', 'Queen of Bodiman canton' ) ),
		'bakaka'         => array( 'name' => $sm( 'Nsilé Ebongue Adrien Morel' ), 'title' => array( 'Chef supérieur du canton Bakaka', 'Superior Chief of Bakaka canton' ), 'role' => array( 'Nouveau canton 2026', 'New canton in 2026' ), 'new' => true ),
		'malimba-ocean'  => array( 'name' => $sm( 'Nanga III Sadrack Symphorien' ), 'title' => array( 'Chef supérieur du canton Malimba Océan', 'Superior Chief of Malimba Océan canton' ), 'role' => array( 'Nouveau canton 2026', 'New canton in 2026' ), 'new' => true ),
		'elong'          => array( 'name' => $sm( 'Éhodé Mbébi Michel' ), 'title' => array( 'Chef supérieur du canton Élong', 'Superior Chief of Élong canton' ), 'role' => array( 'Première escale de la caravane 2026', 'First stop of the 2026 caravan' ), 'reine' => array( 'reine-elong', 'Reine du canton Élong', 'Queen of Élong canton' ) ),
		'malimba'        => array( 'name' => $sm( 'Me Matanda Eugène Jacques' ), 'title' => array( 'Chef supérieur du canton Malimba (Édéa)', 'Superior Chief of Malimba (Édéa) canton' ), 'role' => array( 'Sanaga-Maritime', 'Sanaga-Maritime' ), 'reine' => array( 'reine-malimba', 'Reine du canton Malimba', 'Queen of Malimba canton' ) ),
		'wouri-bwele'    => array( 'name' => $sm( 'Edimo Alexandre Martin' ), 'title' => array( 'Chef supérieur du canton Wouri Bwélé', 'Superior Chief of Wouri Bwélé canton' ), 'role' => array( 'Escale du 28 juin', 'Stop of 28 June' ), 'reine' => array( 'reine-wouri-bwele', 'Reine du canton Wouri Bwélé', 'Queen of Wouri Bwélé canton' ) ),
	);
}

/** Nouveaux cantons (Bakaka, Malimba Océan) + mise à jour des chefs, portraits et reines. */
function ngdm_cantons( &$canton_ids ) {
	WP_CLI::log( 'Magazine : cantons et chefs…' );
	$new = array(
		'bakaka'        => array(
			'order' => 14,
			'title' => array( 'Canton Bakaka', 'Bakaka Canton' ),
			'stats' => array( "2026 | Entrée au NGONDO\n~140 km² | Superficie\n2 411 m | Mont Manengouba", "2026 | Joined the NGONDO\n~140 km² | Area\n2,411 m | Mount Manengouba" ),
			'content' => array(
				'<h2>Les Sawa des montagnes</h2><p>Officiellement accueilli au sein de l\'Assemblée traditionnelle du peuple Sawa en 2026, au siège du Mukanda Mwa Ngondo, le canton Bakaka relie les Sawa des piémonts volcaniques à leurs frères de l\'estuaire. Situé dans l\'arrondissement de Nlonako, autour de son chef-lieu Ebone, à environ sept kilomètres au sud de Nkongsamba, il couvre près de 140 km² entre Manjo, Loum et Nkongsamba et fédère une vingtaine de villages, dont Manengolè, Bakwat, Ekomtolo, Badjoki, Mambellion, Manengouba I et Ndiang Ekom.</p><h2>L\'ancêtre Nka\'a</h2><p>Selon la tradition orale, l\'ancêtre éponyme des Bakaka est Nka\'a, fils aîné du patriarche Nsongo, frère de Ngoh, ancêtre des Mbo. Les Bakaka parlent le mkaa\', langue bantoue du groupe manenguba proche de l\'akoose et du mbo, et partagent avec toute la communauté Sawa le duala comme langue de ralliement cérémoniel.</p><h2>Le Mouan Koum, gardien des traditions</h2><p>Société initiatique emblématique du Manengouba et du Nlonako, le Mouan Koum veille sur l\'ordre moral et le sacré : intronisations, funérailles des grands notables, rites de purification. Les artisans de Magamba, Ndoungué, Bakwat ou Manengolè perpétuent la vannerie d\'art, le travail des fibres et la culture du café robusta et du cacao.</p><h2>Un sanctuaire naturel</h2><ul><li><strong>Mont Manengouba</strong> (2 411 m) et ses lacs jumeaux, le lac mâle et le lac femelle ;</li><li><strong>Mont Nlonako</strong> (1 825 m), réserve de biodiversité et de pharmacopée traditionnelle ;</li><li><strong>Les chutes d\'eau</strong> : Ebobo (50 m), Dip Ewaméboh (30 m), Ebomdeko (20 m) et Poumé (15 m).</li></ul>' . NGDM_CREDIT_FR,
				'<h2>The Sawa of the mountains</h2><p>Officially welcomed into the traditional assembly of the Sawa people in 2026, at the Mukanda Mwa Ngondo, Bakaka canton links the Sawa of the volcanic foothills with their brothers of the estuary. Located in Nlonako subdivision, around its main town Ebone, about seven kilometres south of Nkongsamba, it covers some 140 km² between Manjo, Loum and Nkongsamba and brings together about twenty villages, including Manengolè, Bakwat, Ekomtolo, Badjoki, Mambellion, Manengouba I and Ndiang Ekom.</p><h2>The ancestor Nka\'a</h2><p>According to oral tradition, the founding ancestor of the Bakaka is Nka\'a, eldest son of the patriarch Nsongo, brother of Ngoh, ancestor of the Mbo. The Bakaka speak Mkaa\', a Bantu language of the Manenguba group close to Akoose and Mbo, and share Duala with the whole Sawa community as their ceremonial language.</p><h2>The Mouan Koum, guardian of traditions</h2><p>An initiation society emblematic of the Manengouba and Nlonako, the Mouan Koum watches over moral order and the sacred: enthronements, funerals of great notables, purification rites. Craftsmen in Magamba, Ndoungué, Bakwat and Manengolè keep basketry, fibre work and the growing of robusta coffee and cocoa alive.</p><h2>A natural sanctuary</h2><ul><li><strong>Mount Manengouba</strong> (2,411 m) and its twin lakes, the male and the female lake;</li><li><strong>Mount Nlonako</strong> (1,825 m), a reserve of biodiversity and traditional medicine;</li><li><strong>Waterfalls</strong>: Ebobo (50 m), Dip Ewaméboh (30 m), Ebomdeko (20 m) and Poumé (15 m).</li></ul>' . NGDM_CREDIT_EN,
			),
		),
		'malimba-ocean' => array(
			'order' => 15,
			'title' => array( 'Canton Malimba Océan', 'Malimba Océan Canton' ),
			'stats' => array( "5 nov. 2026 | Entrée au NGONDO\n4 | Foyers lignagers\n1884 | Traité de King Pass All", "5 Nov. 2026 | Joined the NGONDO\n4 | Lineage houses\n1884 | King Pass All treaty" ),
			'content' => array(
				'<h2>Les sentinelles de l\'estuaire</h2><p>Le 5 novembre 2026, au Palais de la Culture Sawa (Mukanda mwa Ngondo) à Douala, l\'Assemblée traditionnelle a entériné l\'intégration du canton Malimba Océan, conduit par S.M. Nanga III Sadrack Symphorien, comme canton membre à part entière. Rattachée à l\'arrondissement de Mouanko (Sanaga-Maritime), cette chefferie de l\'embouchure de la Sanaga retrouve ainsi sa place au conseil des peuples de l\'estuaire, aux côtés du canton Bakaka.</p><h2>L\'héritage de « King Pass All »</h2><p>Le peuple Malimba s\'organise autour de quatre foyers lignagers : Mulimb\'e Mbenje, Mulimb\'e Jedu, Moulongo et Bongo. Au XIXe siècle, Moukoko Manyanye, dit « King Pass All », signa une convention commerciale avec la France en avril 1883, puis un traité avec l\'Empire allemand le 13 août 1884. Les guerriers malimba résistèrent ensuite aux expéditions allemandes (1889-1891). Son fils, le roi Moukoko Jean, opposant à l\'administration coloniale française, fut arrêté en 1933 et mourut en détention à Mokolo en 1941.</p><h2>La fête du Ngand\'a Béhona</h2><p>Au cœur de la réserve de faune de Douala-Edéa, entre mangroves et houle atlantique, le Ngand\'a Béhona célèbre l\'alliance entre le peuple Malimba, le fleuve et l\'océan ; sa 6e édition s\'est tenue le 31 janvier 2026. Courses de pirogues monoxyles et Festival nautique de la Femme Malimba (Bolounga, mars 2026) rythment aussi la vie des villages de Bolounga, Bonabwaba, Bongo, Bolondo et Bossambo.</p>' . NGDM_CREDIT_FR,
				'<h2>The sentinels of the estuary</h2><p>On 5 November 2026, at the Palace of Sawa Culture (Mukanda mwa Ngondo) in Douala, the traditional assembly confirmed the admission of Malimba Océan canton, led by H.M. Nanga III Sadrack Symphorien, as a full member canton. Attached to Mouanko subdivision (Sanaga-Maritime), this chieftaincy at the mouth of the Sanaga thus regains its seat in the council of the estuary peoples, alongside Bakaka canton.</p><h2>The legacy of “King Pass All”</h2><p>The Malimba people are organised in four lineage houses: Mulimb\'e Mbenje, Mulimb\'e Jedu, Moulongo and Bongo. In the 19th century, Moukoko Manyanye, known as “King Pass All”, signed a trade agreement with France in April 1883, then a treaty with the German Empire on 13 August 1884. Malimba warriors later resisted German expeditions (1889-1891). His son, King Moukoko Jean, an opponent of the French colonial administration, was arrested in 1933 and died in detention in Mokolo in 1941.</p><h2>The Ngand\'a Béhona festival</h2><p>In the heart of the Douala-Edéa wildlife reserve, between mangroves and Atlantic swell, the Ngand\'a Béhona celebrates the alliance between the Malimba people, the river and the ocean; its 6th edition took place on 31 January 2026. Dugout canoe races and the Malimba Women\'s Nautical Festival (Bolounga, March 2026) also punctuate life in the villages of Bolounga, Bonabwaba, Bongo, Bolondo and Bossambo.</p>' . NGDM_CREDIT_EN,
			),
		),
	);
	foreach ( $new as $slug => $c ) {
		$ids = array();
		foreach ( array( 'fr' => 0, 'en' => 1 ) as $lang => $i ) {
			$ids[ $lang ] = ngdi_upsert(
				'canton:' . $slug . ':' . $lang,
				'ngondo_canton',
				$lang,
				array(
					'post_title'   => $c['title'][ $i ],
					'post_name'    => 'fr' === $lang ? $slug : $slug . '-en',
					'post_content' => $c['content'][ $i ],
					'menu_order'   => $c['order'],
				),
				array(
					'ngd_stats' => $c['stats'][ $i ],
					'ngd_order' => $c['order'],
				)
			);
		}
		ngdi_link( $ids );
		$canton_ids[ $slug ] = $ids;
	}

	foreach ( ngdm_chiefs() as $slug => $ch ) {
		if ( empty( $canton_ids[ $slug ] ) ) {
			continue;
		}
		$img = ngdm_img( 'chef-' . $slug, $ch['name'][0] . ' — ' . $ch['title'][0], 'chefs' );
		$rid = ! empty( $ch['reine'] ) ? ngdm_img( $ch['reine'][0], $ch['reine'][1], 'chefs' ) : 0;
		foreach ( array( 'fr' => 0, 'en' => 1 ) as $lang => $i ) {
			$id = $canton_ids[ $slug ][ $lang ];
			if ( ! $id ) {
				continue;
			}
			update_post_meta( $id, 'ngd_chief', $ch['name'][ $i ] );
			update_post_meta( $id, 'ngd_chief_title', $ch['title'][ $i ] );
			update_post_meta( $id, 'ngd_badge', $ch['role'][ $i ] );
			update_post_meta( $id, 'ngd_new', ! empty( $ch['new'] ) ? '1' : '' );
			wp_update_post( array( 'ID' => $id, 'post_excerpt' => $ch['name'][ $i ] . ' — ' . $ch['title'][ $i ] ) );
			if ( $img ) {
				set_post_thumbnail( $id, $img );
			}
			if ( $rid ) {
				update_post_meta( $id, 'ngd_reine', $rid );
				update_post_meta( $id, 'ngd_reine_label', $ch['reine'][ $i + 1 ] );
			} else {
				delete_post_meta( $id, 'ngd_reine' );
			}
		}
		if ( $img ) {
			update_post_meta( $img, 'ngd_canton_link', $canton_ids[ $slug ]['fr'] );
		}
		if ( $rid ) {
			update_post_meta( $rid, 'ngd_canton_link', $canton_ids[ $slug ]['fr'] );
		}
	}

	/* Malimba (Édéa) : mention de l'arrivée de Malimba Océan. */
	foreach ( array( 'fr', 'en' ) as $lang ) {
		$id = $canton_ids['malimba'][ $lang ] ?? 0;
		if ( $id ) {
			$c    = get_post_field( 'post_content', $id );
			$c    = preg_replace( '#<p class="ngd-notice ngdm">.*?</p>#s', '', $c );
			$note = 'fr' === $lang
				? '<p class="ngd-notice ngdm">Depuis le 5 novembre 2026, le canton Malimba Océan, conduit par S.M. Nanga III Sadrack Symphorien, siège lui aussi au NGONDO.</p>'
				: '<p class="ngd-notice ngdm">Since 5 November 2026, Malimba Océan canton, led by H.M. Nanga III Sadrack Symphorien, has also sat in the NGONDO.</p>';
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $note . $c ) ) );
		}
	}

	/* Images du magazine pour la médiathèque. */
	$GLOBALS['NGDM_IMG'] = array(
		'couverture' => ngdm_img( 'mag-couverture', 'Couverture du magazine Kalat\'a Ngondo, décembre 2026' ),
		'theme'      => ngdm_img( 'mag-theme', 'Affiche du thème 2026 « Epeñe » (l\'Éveil)' ),
		'dossier'    => ngdm_img( 'mag-dossier', 'Le culte des oracles de l\'eau', 'rituels' ),
		'vase'       => ngdm_img( 'mag-vase', 'Le vase sacré', 'rituels', true ),
		'pirogue'    => ngdm_img( 'mag-pirogue', 'La pirogue sacrée', 'pirogues', true ),
		'voyage'     => ngdm_img( 'mag-voyage', 'Le voyage rituel et l\'immersion', 'rituels', true ),
		'message'    => ngdm_img( 'mag-message', 'Le message des oracles de l\'eau', 'rituels' ),
		'caravanes'  => ngdm_img( 'mag-caravanes', 'Les caravanes du NGONDO 2026', 'pirogues', true ),
		'sacre'      => ngdm_img( 'mag-sacre', 'Le sacre du King Akwa, 10 octobre 2026', 'chefs', true ),
		'feu'        => ngdm_img( 'mag-feu', 'Initié au milieu des flammes', 'rituels', true ),
		'danse'      => ngdm_img( 'mag-danse', 'Danseur initié', 'musique', true ),
		'masque'     => ngdm_img( 'mag-masque', 'Masque de feuilles', 'rituels', true ),
		'feuilles'   => ngdm_img( 'mag-feuilles', 'Initié paré de feuilles', 'rituels', true ),
		'cracheur'   => ngdm_img( 'mag-cracheur', 'Cracheur de feu', 'carnaval', true ),
		'initie'     => ngdm_img( 'mag-initie', 'Initié au visage blanchi', 'rituels', true ),
		'carnaval'   => ngdm_img( 'mag-carnaval', 'Carnaval du NGONDO 2026', 'carnaval', true ),
		'sacre1'     => ngdm_img( 'sacre-akwa-1', 'Sacre du King Akwa : l\'arche royale', 'chefs', true ),
		'sacre2'     => ngdm_img( 'sacre-akwa-2', 'Sacre du King Akwa', 'chefs', true ),
		'plage'      => ngdm_img( 'malimba-ocean-plage', 'Le littoral de Malimba Océan', 'sites', true ),
	);
	foreach ( array( 'sacre', 'sacre1', 'sacre2' ) as $k ) {
		if ( $GLOBALS['NGDM_IMG'][ $k ] && ! empty( $canton_ids['bonambela']['fr'] ) ) {
			update_post_meta( $GLOBALS['NGDM_IMG'][ $k ], 'ngd_canton_link', $canton_ids['bonambela']['fr'] );
		}
	}
	if ( $GLOBALS['NGDM_IMG']['plage'] && ! empty( $canton_ids['malimba-ocean']['fr'] ) ) {
		update_post_meta( $GLOBALS['NGDM_IMG']['plage'], 'ngd_canton_link', $canton_ids['malimba-ocean']['fr'] );
	}
}

/** Événements datés tirés du magazine. */
function ngdm_events() {
	return array(
		array( 'mission-yaounde', '2026-09-16 15:00', '', 'Après-midi', 'culturel', 'Palais polyvalent des sports, Yaoundé', 'Multipurpose Sports Palace, Yaoundé', '', '',
			'Mission du NGONDO à Yaoundé : rencontre avec la communauté Sawa', 'NGONDO mission to Yaoundé: meeting the Sawa community',
			'Après des audiences auprès du Premier ministre Joseph Dion Ngute et du ministre d\'État Laurent Esso, la délégation conduite par S.M. Gaston Mbodi Épée a réuni les élites et la communauté Sawa de la capitale.', 'After audiences with Prime Minister Joseph Dion Ngute and Minister of State Laurent Esso, the delegation led by H.M. Gaston Mbodi Épée met the elites and the Sawa community of the capital.' ),
		array( 'expo-tokyo', '2026-09-26 10:00', '2026-10-25 18:00', 'Journée', 'culturel', 'Musée de l\'Université Teikyo, Hachioji (Tokyo)', 'Teikyo University Museum, Hachioji (Tokyo)', 'Entrée gratuite', 'Free admission',
			'Exposition « Un Roi africain » : les Bakoko à Tokyo', '“An African King” exhibition: the Bakoko in Tokyo',
			'Le Royaume Bakoko Mitin Nzangwa (canton Bakoko du Wouri) présente pour la première fois au Japon les regalia de S.M. Érick Jamil Songue Madiba.', 'The Bakoko Mitin Nzangwa Kingdom (Bakoko du Wouri canton) shows the regalia of H.M. Érick Jamil Songue Madiba in Japan for the first time.' ),
		array( 'caravane-deido', '2026-10-04 15:00', '', 'Après-midi', 'caravanes', 'Bon\'Ebélé, Canton Deïdo', 'Bon\'Ebélé, Deïdo Canton', 'Accès libre', 'Free admission',
			'Caravane NGONDO 2026 — Canton Deïdo, avec Grace Decca', 'NGONDO 2026 Caravan — Deïdo Canton, with Grace Decca',
			'Halte festive du canton Deïdo, portée par la voix de Grace Decca : chants, recueillement et fierté des enfants du canton.', 'A festive stop in Deïdo canton, carried by the voice of Grace Decca: songs, reflection and the pride of the canton\'s children.' ),
		array( 'sacre-king-akwa', '2026-10-10 10:00', '', 'Journée', 'rituels', 'Berges du Wouri, Douala', 'Banks of the Wouri, Douala', 'Accès libre', 'Free admission',
			'Sacre de S.M. Dr Louis Din Dika Akwa IV, King Akwa', 'Crowning of H.M. Dr Louis Din Dika Akwa IV, King Akwa',
			'Les vingt villages du canton Akwa (Bonambela) consacrent leur roi sur les berges du Wouri, vingt-cinq ans après le sacre de son père.', 'The twenty villages of Akwa (Bonambela) canton crown their king on the banks of the Wouri, twenty-five years after his father\'s crowning.' ),
		array( 'kabattitude-2026', '2026-10-27 18:00', '2026-10-29 23:00', 'Soirée', 'culturel', 'Hôtel Krystal Palace, Douala', 'Krystal Palace Hotel, Douala', '', '',
			'Kab\'Attitude 2026 : la Fashion Week du Kaba Ngondo', 'Kab\'Attitude 2026: the Kaba Ngondo Fashion Week',
			'4e édition de Kab\'Attitude, organisée par l\'Amicale des femmes Deïdo sur le thème « Back to Africa », pour la protection du Kaba Ngondo.', '4th edition of Kab\'Attitude, organised by the Deïdo Women\'s Association on the theme “Back to Africa”, to protect the Kaba Ngondo.' ),
		array( 'integration-malimba-ocean', '2026-11-05 10:00', '', 'Matinée', 'rituels', 'Palais de la Culture Sawa (Mukanda mwa Ngondo), Douala', 'Palace of Sawa Culture (Mukanda mwa Ngondo), Douala', '', '',
			'Le canton Malimba Océan rejoint le NGONDO', 'Malimba Océan canton joins the NGONDO',
			'L\'Assemblée traditionnelle entérine l\'intégration du canton Malimba Océan, conduit par S.M. Nanga III Sadrack Symphorien.', 'The traditional assembly confirms the admission of Malimba Océan canton, led by H.M. Nanga III Sadrack Symphorien.' ),
	);
}

function ngdm_event_cantons() {
	return array(
		'mission-yaounde'           => array( 'bassa' ),
		'expo-tokyo'                => array( 'bakoko-wouri' ),
		'caravane-deido'            => array( 'deido' ),
		'sacre-king-akwa'           => array( 'bonambela' ),
		'kabattitude-2026'          => array( 'deido' ),
		'integration-malimba-ocean' => array( 'malimba-ocean', 'malimba' ),
	);
}

function ngdm_event_images() {
	$m = $GLOBALS['NGDM_IMG'] ?? array();
	return array(
		'mission-yaounde'           => ngdm_img( 'chef-bassa', 'S.M. Gaston Mbodi Épée' ),
		'expo-tokyo'                => ngdm_img( 'chef-bakoko-wouri', 'S.M. Érick Jamil Songue Madiba' ),
		'caravane-deido'            => ngdm_img( 'chef-deido', 'S.M. Ekwalla Essaka Frédéric James' ),
		'sacre-king-akwa'           => $m['sacre'] ?? 0,
		'kabattitude-2026'          => ngdm_img( 'reine-mere-deido', 'Reine Mère du canton Deïdo' ),
		'integration-malimba-ocean' => $m['plage'] ?? 0,
		'wouri-bwele'               => ngdm_img( 'chef-wouri-bwele', 'S.M. Edimo Alexandre Martin' ),
		'caravane-bodiman'          => $m['caravanes'] ?? 0,
		'oracles-eau'               => $m['voyage'] ?? 0,
		'case-sacree'               => $m['vase'] ?? 0,
		'pirogues'                  => $m['pirogue'] ?? 0,
		'apotheose'                 => $m['message'] ?? 0,
	);
}

/** Articles « Portrait » des chefs de canton. */
function ngdm_posts() {
	$c  = NGDM_CREDIT_FR;
	$ce = NGDM_CREDIT_EN;
	$t  = function ( $slug, $name ) {
		return ngdm_img( 'chef-' . $slug, $name );
	};
	$P = array();
	$P[] = array( 'chef-bassa', '2026-12-08 09:00', 'chefs', $t( 'bassa', 'S.M. Gaston Mbodi Épée' ),
		array( 'S.M. Gaston Mbodi Épée : présider le NGONDO sous le signe de l\'Éveil', 'H.M. Gaston Mbodi Épée: leading the NGONDO under the sign of Awakening' ),
		array( 'Chef supérieur du canton Bassa du Wouri et président en exercice du NGONDO, il a conduit l\'édition 2026 de Douala à Yaoundé, de Paris aux berges du Wouri.', 'Superior Chief of Bassa du Wouri canton and acting President of the NGONDO, he led the 2026 edition from Douala to Yaoundé, from Paris to the banks of the Wouri.' ),
		array(
			'<p>Il y a un an, sur les rives du Wouri, S.M. Gaston Mbodi Épée recevait le témoin des mains de son prédécesseur, S.M. Paul Milord Mbappe Bwanga. Il y voit un mandat de transformation et une responsabilité spirituelle confiée par les ancêtres et les Miengu, génies bienveillants des eaux. Son mot d\'ordre : l\'Éveil, « Epeñe » — réveiller les consciences, ranimer les repères et réenraciner la jeunesse dans ses terroirs.</p><h2>Une année de terrain</h2><ul><li><strong>Les caravanes</strong> : de mai à décembre, de l\'Élong à Bodiman par le fleuve, puis Wouri-Bwélé et les cantons urbains ; le canton Bassa a clôturé la tournée quelques jours avant l\'apothéose.</li><li><strong>Yaoundé, mi-septembre</strong> : audience avec le Premier ministre Joseph Dion Ngute, puis avec le ministre d\'État Laurent Esso, et grand rassemblement de la communauté Sawa le 16 septembre au Palais polyvalent des sports.</li><li><strong>Paris</strong> : à la tête d\'une délégation de rois Sawa et de reines mères, il prépare avec l\'UNESCO un cadre de coopération pour la sauvegarde du NGONDO, prévu pour janvier 2027.</li><li><strong>Le Ndolè Sawa</strong> : le 27 octobre, le NGONDO a reçu le certificat d\'enregistrement de la marque collective « Ndolè Sawa » auprès de l\'OAPI.</li><li><strong>Deux nouveaux cantons</strong> : Bakaka et Malimba Océan rejoignent l\'Assemblée en 2026.</li></ul><blockquote>« Le chemin est vaste, mais l\'eau sait toujours retrouver son lit pour féconder la terre et porter notre destin commun. »</blockquote>' . $c,
			'<p>A year ago, on the banks of the Wouri, H.M. Gaston Mbodi Épée received the baton from his predecessor, H.M. Paul Milord Mbappe Bwanga. He sees it as a mandate for transformation and a spiritual responsibility entrusted by the ancestors and the Miengu, the benevolent water spirits. His watchword: Awakening, “Epeñe” — awakening consciences, reviving landmarks and re-rooting young people in their homelands.</p><h2>A year in the field</h2><ul><li><strong>The caravans</strong>: from May to December, from Élong to Bodiman by river, then Wouri-Bwélé and the urban cantons; Bassa canton closed the tour a few days before the grand finale.</li><li><strong>Yaoundé, mid-September</strong>: an audience with Prime Minister Joseph Dion Ngute, then with Minister of State Laurent Esso, and a large gathering of the Sawa community on 16 September at the Multipurpose Sports Palace.</li><li><strong>Paris</strong>: leading a delegation of Sawa kings and queen mothers, he is preparing a cooperation framework with UNESCO for safeguarding the NGONDO, planned for January 2027.</li><li><strong>Sawa ndolè</strong>: on 27 October, the NGONDO received the registration certificate of the “Ndolè Sawa” collective mark from OAPI.</li><li><strong>Two new cantons</strong>: Bakaka and Malimba Océan joined the Assembly in 2026.</li></ul><blockquote>“The road is long, but water always finds its bed again to make the land fertile and carry our common destiny.”</blockquote>' . $ce,
		),
		array( 'sm-gaston-mbodi-epee-presider-le-ngondo-sous-le-signe-de-leveil', 'hm-gaston-mbodi-epee-leading-the-ngondo-awakening' ),
	);
	$P[] = array( 'chef-bonambela', '2026-12-08 09:10', 'chefs', $t( 'bonambela', 'S.M. Dr Louis Din Dika Akwa IV' ),
		array( 'Le sacre du King Akwa : S.M. Dr Louis Din Dika Akwa IV', 'The crowning of King Akwa: H.M. Dr Louis Din Dika Akwa IV' ),
		array( 'Le 10 octobre 2026, les vingt villages du canton Akwa ont consacré leur roi sur les berges du Wouri, vingt-cinq ans après le sacre de son père.', 'On 10 October 2026, the twenty villages of Akwa canton crowned their king on the banks of the Wouri, twenty-five years after his father\'s crowning.' ),
		array(
			'<p>Le 10 octobre 2026, le canton Akwa a retrouvé son souffle séculaire : réunis autour des eaux sacrées du Wouri, ses vingt villages ont consacré leur guide, S.M. le Dr Louis Din Dika Akwa IV, roi des Bonambela.</p><h2>Le fils et le sceptre</h2><p>Né à Douala le 7 décembre 1980, médecin-épidémiologiste de formation, il est le fils du roi Charles David Din Dika Akwa III, sacré en octobre 2001 et disparu le 8 décembre 2020 après plus de vingt ans de règne. Installé chef supérieur du canton en juillet 2023, il a vu son sacre annoncé le 17 août 2026, précédé dès la mi-septembre d\'un programme d\'activités populaires, dont un tournoi de football.</p><h2>Le jour du sacre</h2><p>Plus de 3 500 personnes étaient attendues sur les berges. Vêtu du sanja, paré des peaux protectrices, ceint de bracelets d\'ébène et de perles consacrées, le roi a saisi le sceptre de commandement sous le regard des ancêtres et des Miengu. Le professeur Mbondji l\'a accompagné sur le plan mystique ; Mbanya demeure le sanctuaire où se transmet le pouvoir dans la tradition Akwa. Le maire de Douala, président du comité stratégique du sacre, lui a souhaité un règne de paix, d\'unité et de développement.</p><p>Le 1er novembre, à Bonamoussadi, la caravane du NGONDO a offert au roi sa première grande sortie officielle.</p>' . $c,
			'<p>On 10 October 2026, Akwa canton found its age-old breath again: gathered around the sacred waters of the Wouri, its twenty villages crowned their guide, H.M. Dr Louis Din Dika Akwa IV, king of the Bonambela.</p><h2>The son and the sceptre</h2><p>Born in Douala on 7 December 1980 and trained as a medical epidemiologist, he is the son of King Charles David Din Dika Akwa III, crowned in October 2001, who died on 8 December 2020 after more than twenty years of reign. Installed as superior chief of the canton in July 2023, he saw his crowning announced on 17 August 2026, preceded from mid-September by a programme of popular activities, including a football tournament.</p><h2>Crowning day</h2><p>More than 3,500 people were expected on the riverbanks. Dressed in the sanja, adorned with protective skins and wearing ebony bracelets and consecrated beads, the king took up the sceptre of command under the gaze of the ancestors and the Miengu. Professor Mbondji guided him on the mystical path; Mbanya remains the sanctuary where power is handed down in the Akwa tradition. The Mayor of Douala, chair of the crowning\'s strategic committee, wished him a reign of peace, unity and development.</p><p>On 1 November, in Bonamoussadi, the NGONDO caravan gave the king his first major official outing.</p>' . $ce,
		),
		array( 'sacre-du-king-akwa-sm-dr-louis-din-dika-akwa-iv', 'crowning-of-king-akwa-hm-dr-louis-din-dika-akwa-iv' ),
	);
	$P[] = array( 'chef-bakoko-wouri', '2026-12-08 09:20', 'chefs', $t( 'bakoko-wouri', 'S.M. Érick Jamil Songue Madiba' ),
		array( 'S.M. Érick Jamil Songue Madiba : les Bakoko du Wouri de Japoma à Tokyo', 'H.M. Érick Jamil Songue Madiba: the Bakoko du Wouri from Japoma to Tokyo' ),
		array( 'Premier vice-président du NGONDO, le chef supérieur du canton Bakoko du Wouri a porté la culture Sawa jusqu\'au Japon.', 'First Vice-President of the NGONDO, the superior chief of Bakoko du Wouri canton took Sawa culture all the way to Japan.' ),
		array(
			'<p>Intronisé en février 2023, S.M. Érick Jamil Songue Madiba conduit le Royaume Bakoko Mitin Nzangwa (Douala III), l\'un des six cantons fondateurs de l\'aire culturelle Sawa, et occupe la première vice-présidence du NGONDO.</p><h2>« Un Roi africain » à Tokyo</h2><p>Du 26 septembre au 25 octobre 2026, le musée de l\'Université Teikyo (campus d\'Hachioji) a présenté l\'exposition « À la découverte de l\'Afrique à travers les Bakoko », née d\'un partenariat avec le laboratoire du professeur Takaaki Yoshioka. Les regalia royaux y ont été montrés pour la première fois au Japon — étoffes cérémonielles, coiffe, colliers d\'apparat et chasse-mouches —, avec des archives sur les sept villages du canton et un message vidéo du roi à la jeunesse japonaise : « L\'avenir est bâti par ceux qui portent l\'espérance ».</p><h2>La force des rites</h2><p>Lors de la caravane 2026, le stade de Japoma a accueilli une démonstration vivante des rites ancestraux du canton, ouverte au regard de tous.</p>' . $c,
			'<p>Enthroned in February 2023, H.M. Érick Jamil Songue Madiba leads the Bakoko Mitin Nzangwa Kingdom (Douala III), one of the six founding cantons of the Sawa cultural area, and is First Vice-President of the NGONDO.</p><h2>“An African King” in Tokyo</h2><p>From 26 September to 25 October 2026, the Teikyo University Museum (Hachioji campus) showed the exhibition “Discovering Africa through the Bakoko”, born of a partnership with Professor Takaaki Yoshioka\'s laboratory. The royal regalia were displayed in Japan for the first time — ceremonial cloths, headdress, necklaces and fly-whisk — alongside archives on the canton\'s seven villages and a video message from the king to Japanese youth: “The future is built by those who carry hope”.</p><h2>The power of the rites</h2><p>During the 2026 caravan, Japoma stadium hosted a living demonstration of the canton\'s ancestral rites, open to all.</p>' . $ce,
		),
		array( 'sm-erick-jamil-songue-madiba-bakoko-du-wouri-japoma-tokyo', 'hm-erick-jamil-songue-madiba-bakoko-japoma-tokyo' ),
	);
	$P[] = array( 'chef-njo-njo', '2026-12-08 09:30', 'chefs', $t( 'njo-njo', 'S.M. Jean-Yves Eboumbou Douala Manga Bell' ),
		array( 'King Bell : de la croisière du Wouri à la place Duala Manga Bell de Cologne', 'King Bell: from the Wouri cruise to the Duala Manga Bell square in Cologne' ),
		array( 'S.M. Jean-Yves Eboumbou Douala Manga Bell, chef supérieur du canton Bell, garant d\'un héritage dynastique célébré jusqu\'en Allemagne.', 'H.M. Jean-Yves Eboumbou Douala Manga Bell, superior chief of Bell canton, guardian of a dynastic legacy honoured as far as Germany.' ),
		array(
			'<p>Chef supérieur du canton Bell (Njo Njo), S.M. Jean-Yves Eboumbou Douala Manga Bell est le garant de l\'héritage dynastique et culturel des Bell.</p><h2>Cologne honore Rudolf et Emily Duala Manga Bell</h2><p>Dans l\'arrondissement de Cologne-Nippes, une place porte désormais conjointement les noms de Rudolf Duala Manga Bell, souverain martyr, et de son épouse Emily. Le roi Bell conduisait la délégation venue de Douala, aux côtés de S.E. Victor Ndocki, ambassadeur du Cameroun en Allemagne, et d\'un représentant du ministère fédéral allemand des Affaires étrangères.</p><h2>Le peuple de l\'eau en croisière</h2><p>Lors de la caravane 2026, le canton Njo Njo a quitté la terre ferme pour une croisière nautique sur le Wouri, « sur le chemin des aïeux ». Le roi a également pris part à la délégation des rois Sawa reçue à Paris en vue de la coopération avec l\'UNESCO.</p>' . $c,
			'<p>Superior Chief of Bell (Njo Njo) canton, H.M. Jean-Yves Eboumbou Douala Manga Bell is the guardian of the Bell dynastic and cultural legacy.</p><h2>Cologne honours Rudolf and Emily Duala Manga Bell</h2><p>In the Cologne-Nippes district, a square now bears the names of Rudolf Duala Manga Bell, the martyred sovereign, and his wife Emily. King Bell led the delegation from Douala, alongside H.E. Victor Ndocki, Cameroon\'s Ambassador to Germany, and a representative of the German Federal Foreign Office.</p><h2>The people of the water on a cruise</h2><p>During the 2026 caravan, Njo Njo canton left dry land for a nautical cruise on the Wouri, “on the path of the forefathers”. The king also took part in the delegation of Sawa kings received in Paris ahead of the cooperation with UNESCO.</p>' . $ce,
		),
		array( 'king-bell-croisiere-wouri-place-duala-manga-bell-cologne', 'king-bell-wouri-cruise-duala-manga-bell-square-cologne' ),
	);
	$P[] = array( 'chef-deido', '2026-12-08 09:40', 'chefs', $t( 'deido', 'S.M. Ekwalla Essaka Frédéric James' ),
		array( 'Deïdo, canton de toutes les fiertés : S.M. Ekwalla Essaka Frédéric James', 'Deïdo, a canton of many prides: H.M. Ekwalla Essaka Frédéric James' ),
		array( 'Grace Decca, la Fashion Week du Kaba Ngondo et la couronne de Miss Ngondo 2026 : une année faste pour le canton Deïdo.', 'Grace Decca, the Kaba Ngondo Fashion Week and the Miss Ngondo 2026 crown: a bright year for Deïdo canton.' ),
		array(
			'<p>Chef supérieur du canton Deïdo, S.M. Ekwalla Essaka Frédéric James a vu son canton briller tout au long de l\'édition 2026.</p><ul><li><strong>4 octobre</strong> : la caravane fait halte à Deïdo, portée par la grande voix de Grace Decca.</li><li><strong>27-29 octobre</strong> : à l\'hôtel Krystal Palace, la 4e édition de Kab\'Attitude, organisée par l\'Amicale des femmes Deïdo (AFED, présidée par Mme Mbappou Maguy), devient la première Fashion Week du Kaba Ngondo, sur le thème « Back to Africa ». Le roi coupe le ruban inaugural ; l\'événement plaide pour la labellisation du Kaba, après celle du Ndolè Sawa à l\'OAPI.</li><li><strong>5 décembre</strong> : Lafortune Jeny Moundiki Peh, candidate du canton, est sacrée Miss Ngondo 2026.</li></ul>' . $c,
			'<p>Superior Chief of Deïdo canton, H.M. Ekwalla Essaka Frédéric James saw his canton shine throughout the 2026 edition.</p><ul><li><strong>4 October</strong>: the caravan stops in Deïdo, carried by the great voice of Grace Decca.</li><li><strong>27-29 October</strong>: at the Krystal Palace hotel, the 4th edition of Kab\'Attitude, organised by the Deïdo Women\'s Association (AFED, chaired by Mrs Mbappou Maguy), becomes the first Kaba Ngondo Fashion Week, on the theme “Back to Africa”. The king cuts the opening ribbon; the event calls for the Kaba to be protected, after the Sawa ndolè at OAPI.</li><li><strong>5 December</strong>: Lafortune Jeny Moundiki Peh, the canton\'s candidate, is crowned Miss Ngondo 2026.</li></ul>' . $ce,
		),
		array( 'deido-canton-de-toutes-les-fiertes-sm-ekwalla-essaka', 'deido-canton-of-many-prides-hm-ekwalla-essaka' ),
	);
	$P[] = array( 'chef-bakaka', '2026-12-08 09:50', 'chefs', $t( 'bakaka', 'S.M. Nsilé Ebongue Adrien Morel' ),
		array( 'Bakaka rejoint le NGONDO : S.M. Nsilé Ebongue Adrien Morel', 'Bakaka joins the NGONDO: H.M. Nsilé Ebongue Adrien Morel' ),
		array( 'Des cimes du Manengouba aux berges du Wouri : le canton Bakaka entre en 2026 à l\'Assemblée traditionnelle du peuple Sawa.', 'From the peaks of the Manengouba to the banks of the Wouri: Bakaka canton enters the traditional assembly of the Sawa people in 2026.' ),
		array(
			'<p>Réunie au siège du Mukanda Mwa Ngondo sous la présidence de S.M. Gaston Mbodi Épée, l\'Assemblée traditionnelle du peuple Sawa a accueilli en 2026 le canton Bakaka et son chef supérieur, S.M. Nsilé Ebongue Adrien Morel. Une adhésion qui consacre le lien entre les Sawa de la côte et ceux des piémonts volcaniques.</p><p>Autour d\'Ebone, dans l\'arrondissement de Nlonako, le canton réunit une vingtaine de villages entre Manjo, Loum et Nkongsamba. Les Bakaka descendent de l\'ancêtre Nka\'a, parlent le mkaa\' et partagent le duala comme langue cérémonielle. Leur société initiatique, le Mouan Koum, veille sur l\'ordre moral et le sacré ; leurs paysages — le mont Manengouba et ses lacs jumeaux, le mont Nlonako, la cascade d\'Ebobo — offrent au NGONDO un sanctuaire naturel.</p>' . $c,
			'<p>Meeting at the Mukanda Mwa Ngondo under the presidency of H.M. Gaston Mbodi Épée, the traditional assembly of the Sawa people welcomed Bakaka canton and its superior chief, H.M. Nsilé Ebongue Adrien Morel, in 2026. The admission confirms the bond between the Sawa of the coast and those of the volcanic foothills.</p><p>Around Ebone, in Nlonako subdivision, the canton brings together some twenty villages between Manjo, Loum and Nkongsamba. The Bakaka descend from the ancestor Nka\'a, speak Mkaa\' and share Duala as their ceremonial language. Their initiation society, the Mouan Koum, watches over moral order and the sacred; their landscapes — Mount Manengouba and its twin lakes, Mount Nlonako, the Ebobo waterfall — give the NGONDO a natural sanctuary.</p>' . $ce,
		),
		array( 'bakaka-rejoint-le-ngondo-sm-nsile-ebongue-adrien-morel', 'bakaka-joins-the-ngondo-hm-nsile-ebongue-adrien-morel' ),
	);
	$P[] = array( 'chef-malimba-ocean', '2026-12-08 10:00', 'chefs', $t( 'malimba-ocean', 'S.M. Nanga III Sadrack Symphorien' ),
		array( 'Malimba Océan, sentinelle de l\'estuaire : S.M. Nanga III Sadrack Symphorien', 'Malimba Océan, sentinel of the estuary: H.M. Nanga III Sadrack Symphorien' ),
		array( 'Le 5 novembre 2026, le canton Malimba Océan est devenu membre à part entière du NGONDO, avec l\'héritage de « King Pass All ».', 'On 5 November 2026, Malimba Océan canton became a full member of the NGONDO, bringing the legacy of “King Pass All”.' ),
		array(
			'<p>Le 5 novembre 2026, au Palais de la Culture Sawa, l\'Assemblée traditionnelle a entériné l\'intégration du canton Malimba Océan, conduit par S.M. Nanga III Sadrack Symphorien. À l\'embouchure de la Sanaga, dans l\'arrondissement de Mouanko, ce canton apporte au NGONDO une légitimité dynastique et la mémoire de ses héros.</p><p>Son souverain est l\'héritier de Moukoko Manyanye, « King Pass All », signataire en 1883 et 1884 de traités avec la France et l\'Allemagne, et du roi Moukoko Jean, déporté en 1933 et mort à Mokolo en 1941. Il veille sur les villages de Bolounga, Bonabwaba, Bongo, Bolondo et Bossambo, où le Ngand\'a Béhona célèbre chaque année l\'alliance du peuple Malimba avec le fleuve et l\'océan.</p>' . $c,
			'<p>On 5 November 2026, at the Palace of Sawa Culture, the traditional assembly confirmed the admission of Malimba Océan canton, led by H.M. Nanga III Sadrack Symphorien. At the mouth of the Sanaga, in Mouanko subdivision, the canton brings the NGONDO dynastic legitimacy and the memory of its heroes.</p><p>Its sovereign is heir to Moukoko Manyanye, “King Pass All”, who signed treaties with France and Germany in 1883 and 1884, and to King Moukoko Jean, deported in 1933 and who died in Mokolo in 1941. He watches over the villages of Bolounga, Bonabwaba, Bongo, Bolondo and Bossambo, where the Ngand\'a Béhona celebrates each year the alliance of the Malimba people with the river and the ocean.</p>' . $ce,
		),
		array( 'malimba-ocean-sentinelle-estuaire-sm-nanga-iii', 'malimba-ocean-sentinel-estuary-hm-nanga-iii' ),
	);
	/* Chefs dont le magazine évoque surtout l'étape de la caravane. */
	$short = array(
		'bodiman'       => array( 'S.M. Ngalle Édouard Jean Walther', 'Bodiman, le trésor entre deux rives', 'Bodiman, the treasure between two banks',
			'Le 6 juin 2026, la caravane du NGONDO est entrée à Bwamba par le fleuve Nkam, au pays des fils de Dima. S.M. Ngalle Édouard Jean Walther, chef supérieur du canton Bodiman, l\'y a accueillie avec ses chefs de village, au son des incantations et du chant de ralliement du canton. Sur ce « trésor entre deux rives », les cinquante et un baobabs sacrés du « Koro Mabuma » veillent depuis le XIXe siècle. C\'est là que le président du NGONDO a lancé l\'appel à l\'éveil.',
			'On 6 June 2026, the NGONDO caravan entered Bwamba by the Nkam river, in the land of the sons of Dima. H.M. Ngalle Édouard Jean Walther, superior chief of Bodiman canton, welcomed it with his village chiefs, to the sound of incantations and the canton\'s rallying song. On this “treasure between two banks”, the fifty-one sacred baobabs of the “Koro Mabuma” have stood watch since the 19th century. It was there that the President of the NGONDO launched the call for awakening.' ),
		'wouri-bwele'   => array( 'S.M. Edimo Alexandre Martin', 'Wouri Bwélé, l\'arène et le fleuve', 'Wouri Bwélé, the arena and the river',
			'Le 28 juin 2026, S.M. Edimo Alexandre Martin, chef supérieur du canton Wouri Bwélé, a reçu la caravane du NGONDO. Compétitions sportives et parades culturelles se sont succédé, ouvertes par le défilé des anciennes Miss du canton. Les « Besua » ont couronné leurs champions, et au tir à la corde le village de Bwene l\'a emporté sur Bonepea, en présence du ministre des Sports Narcisse Mouelle Kombi, chef du village Bona\'Anja-Siga Bonjo.',
			'On 28 June 2026, H.M. Edimo Alexandre Martin, superior chief of Wouri Bwélé canton, welcomed the NGONDO caravan. Sports competitions and cultural parades followed one another, opened by a parade of the canton\'s former Misses. The “Besua” crowned their champions, and in the tug-of-war the village of Bwene beat Bonepea, in the presence of Sports Minister Narcisse Mouelle Kombi, chief of Bona\'Anja-Siga Bonjo village.' ),
		'elong'         => array( 'S.M. Éhodé Mbébi Michel', 'Élong, là où la caravane a pris la route', 'Élong, where the caravan set off',
			'C\'est chez les Élong, dans le Moungo, que la caravane du NGONDO 2026 a commencé son voyage en mai, avant de s\'élancer sur les eaux du Nkam. Portée par un seul mot, Epeñe, l\'Éveil, elle a ensuite tissé pendant près de six mois un long fil d\'une rive à l\'autre de la mémoire Sawa. S.M. Éhodé Mbébi Michel conduit ce canton du clan Mbo, dont le siège est à Mouanguel.',
			'It was among the Élong, in the Moungo, that the NGONDO 2026 caravan began its journey in May, before setting off on the waters of the Nkam. Carried by a single word, Epeñe, Awakening, it then wove for nearly six months a long thread from one bank of Sawa memory to the other. H.M. Éhodé Mbébi Michel leads this canton of the Mbo clan, whose seat is in Mouanguel.' ),
		'malimba'       => array( 'S.M. Me Matanda Eugène Jacques', 'Malimba d\'Édéa, ferveur et jeunesse', 'Malimba of Édéa, fervour and youth',
			'En Sanaga-Maritime, le canton Malimba d\'Édéa, conduit par S.M. Me Matanda Eugène Jacques, a donné le ton de la caravane 2026 : ferveur populaire, hommage à la jeunesse et couronnement très ovationné de la Miss du canton. Depuis le 5 novembre, le canton Malimba Océan siège à ses côtés au NGONDO.',
			'In Sanaga-Maritime, Malimba of Édéa canton, led by H.M. Me Matanda Eugène Jacques, set the tone for the 2026 caravan: popular fervour, a tribute to youth and the much-applauded crowning of the canton\'s Miss. Since 5 November, Malimba Océan canton has sat alongside it in the NGONDO.' ),
		'bakoko-moungo' => array( 'S.M. Essawe Njocke Maurice', 'Bakoko-Moungo : Yassem en fête', 'Bakoko-Moungo: Yassem celebrates',
			'Deuxième vice-président du NGONDO, S.M. Essawe Njocke Maurice a accueilli la caravane 2026 à Yassem, en terre Bakoko, dans le Moungo. Une foule dense s\'est rassemblée autour des joutes de Besua, la lutte traditionnelle, et des danses d\'héritage.',
			'Second Vice-President of the NGONDO, H.M. Essawe Njocke Maurice welcomed the 2026 caravan in Yassem, on Bakoko land in the Moungo. A dense crowd gathered around the Besua bouts, the traditional wrestling, and heritage dances.' ),
		'bonkeng-penja' => array( 'S.M. Dissake Dieudonné', 'Bonkeng-Penja, terre du poivre blanc', 'Bonkeng-Penja, land of white pepper',
			'Chef supérieur du canton Bonkeng-Penja, S.M. Dissake Dieudonné figure parmi les autorités traditionnelles réunies dans le magazine Kalat\'a Ngondo. Son canton s\'étend sur les arrondissements de Njombé-Penja et de Loum, où vivent en symbiose trois communautés — Bonkeng, Bafun et Abo. Ses terres volcaniques, au pied du mont Koupé, donnent le célèbre poivre de Penja, reconnu par une indication géographique protégée.',
			'Superior Chief of Bonkeng-Penja canton, H.M. Dissake Dieudonné is among the traditional authorities featured in the Kalat\'a Ngondo magazine. His canton spans the Njombé-Penja and Loum subdivisions, where three communities — Bonkeng, Bafun and Abo — live side by side. Its volcanic soils, at the foot of Mount Kupe, produce the famous Penja pepper, recognised by a protected geographical indication.' ),
		'bele-bele'     => array( 'S.M. Paul Milord Mbappe Bwanga', 'Bèlè Bèlè : Bonabéri comme jamais', 'Bèlè Bèlè: Bonabéri as never before',
			'Président du NGONDO jusqu\'à la passation de témoin sur les rives du Wouri il y a un an, S.M. Paul Milord Mbappe Bwanga conduit le canton Bèlè Bèlè. Fin octobre 2026, après une marche sportive très suivie, son canton a afflué comme jamais sur l\'esplanade du lycée bilingue de Bonabéri pour accueillir la caravane.',
			'President of the NGONDO until he handed over the baton on the banks of the Wouri a year ago, H.M. Paul Milord Mbappe Bwanga leads Bèlè Bèlè canton. At the end of October 2026, after a well-attended sports walk, his canton flocked as never before to the esplanade of the bilingual high school in Bonabéri to welcome the caravan.' ),
	);
	$i = 0;
	foreach ( $short as $slug => $s ) {
		$P[] = array( 'chef-' . $slug, '2026-12-08 ' . sprintf( '10:%02d:00', 10 + $i++ ), 'chefs', $t( $slug, $s[0] ),
			array( $s[1], $s[2] ),
			array( wp_trim_words( $s[3], 28 ), wp_trim_words( $s[4], 28 ) ),
			array( '<p>' . $s[3] . '</p>' . $c, '<p>' . $s[4] . '</p>' . $ce ),
			array( sanitize_title( $s[1] ), sanitize_title( $s[2] ) ),
		);
	}
	return $P;
}

function ngdm_post_links() {
	$l = array();
	foreach ( array_keys( ngdm_chiefs() ) as $slug ) {
		$l[ 'chef-' . $slug ] = array( array( $slug ), '' );
	}
	$l['chef-bonambela'][1]    = 'sacre-king-akwa';
	$l['chef-bakoko-wouri'][1] = 'expo-tokyo';
	$l['chef-deido'][1]        = 'caravane-deido';
	$l['chef-bodiman'][1]      = 'caravane-bodiman';
	$l['chef-wouri-bwele'][1]  = 'wouri-bwele';
	$l['chef-malimba-ocean']   = array( array( 'malimba-ocean', 'malimba' ), 'integration-malimba-ocean' );
	$l['chef-bassa'][1]        = 'mission-yaounde';
	return $l;
}

/** Dossier « Le culte des oracles de l'eau » (4 étapes) — utilisé sur la page Patrimoine. */
function ngdm_dossier( $lang ) {
	$m  = $GLOBALS['NGDM_IMG'] ?? array();
	$fr = 'fr' === $lang;
	$steps = array(
		array( 'vase', $fr ? 'Le vase sacré' : 'The sacred vessel', $fr ? 'Réceptacle des souhaits, des préoccupations et des doléances que le peuple Sawa porte auprès des oracles de l\'eau. Son choix, sa présentation et sa sacralisation sont conduits par les personnes habilitées.' : 'The vessel holds the wishes, concerns and grievances that the Sawa people carry to the water oracles. Its choice, presentation and consecration are carried out by those entitled to do so.' ),
		array( 'pirogue', $fr ? 'La pirogue sacrée' : 'The sacred canoe', $fr ? 'Embarcation réservée au rituel, elle transporte le vase et les officiants. La veille, ceux-ci se retirent sur l\'île de Jébalè, dans l\'estuaire du Wouri, pour les préparatifs.' : 'A boat reserved for the ritual, it carries the vessel and the officiants. The day before, they withdraw to Jébalè island, in the Wouri estuary, to prepare.' ),
		array( 'voyage', $fr ? 'Le voyage rituel et l\'immersion' : 'The ritual journey and immersion', $fr ? 'Arrivé au lieu prévu, le plongeur descend avec le vase dans les profondeurs du fleuve pour présenter les doléances du peuple, tandis que les berges attendent dans le recueillement.' : 'At the chosen spot, the diver goes down with the vessel into the depths of the river to present the people\'s grievances, while the banks wait in silence.' ),
		array( 'message', $fr ? 'Le message des oracles' : 'The oracles\' message', $fr ? 'Au retour du plongeur, les détenteurs du savoir traditionnel ouvrent le vase, reconnaissent les éléments rapportés et en décryptent le sens, restitué ensuite aux populations.' : 'When the diver returns, the keepers of traditional knowledge open the vessel, identify what was brought back and decipher its meaning, which is then shared with the people.' ),
	);
	$h  = '<h2 id="oracles">' . ( $fr ? 'Dossier : le culte des oracles de l\'eau' : 'Feature: the cult of the water oracles' ) . '</h2>';
	$h .= '<p>' . ( $fr ? 'Inscrit au patrimoine culturel immatériel de l\'humanité par l\'UNESCO en décembre 2024, le culte des oracles de l\'eau est le cœur spirituel du NGONDO. Le magazine Kalat\'a Ngondo en retrace les quatre temps.' : 'Inscribed on UNESCO\'s list of the intangible cultural heritage of humanity in December 2024, the cult of the water oracles is the spiritual heart of the NGONDO. The Kalat\'a Ngondo magazine traces its four stages.' ) . '</p><ol class="ngd-steps">';
	foreach ( $steps as $n => $s ) {
		$img = ! empty( $m[ $s[0] ] ) ? wp_get_attachment_image_url( $m[ $s[0] ], 'large' ) : '';
		$h  .= '<li class="ngd-step">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $s[1] ) . '" loading="lazy">' : '' ) . '<div><span class="ngd-step__n">0' . ( $n + 1 ) . '</span><h3>' . esc_html( $s[1] ) . '</h3><p>' . esc_html( $s[2] ) . '</p></div></li>';
	}
	return $h . '</ol>' . ( $fr ? NGDM_CREDIT_FR : NGDM_CREDIT_EN );
}

/** Page « Kalat'a Ngondo, le magazine ». */
function ngdm_magazine_page() {
	$m   = $GLOBALS['NGDM_IMG'] ?? array();
	$cov = ! empty( $m['couverture'] ) ? wp_get_attachment_image_url( $m['couverture'], 'large' ) : '';
	$fr  = '<div class="ngd-mag">' . ( $cov ? '<img class="ngd-mag__cover" src="' . esc_url( $cov ) . '" alt="Couverture de Kalat\'a Ngondo, décembre 2026" loading="lazy">' : '' ) . '<div class="ngd-mag__body"><p class="ngd-mag__btns"><a class="ngd-btn ngd-btn--orange" href="#lire">Lire le magazine en ligne</a> <a class="ngd-btn ngd-btn--outline" href="#recevoir">Recevoir le PDF par e-mail ou WhatsApp</a></p><p><strong>Kalat\'a Ngondo</strong> est le magazine publié par le NGONDO en marge de l\'édition 2026, placée sous le thème « Epeñe » (l\'Éveil). Son grand dossier est consacré au culte des oracles de l\'eau.</p><h3>Au sommaire</h3><ul class="ngd-mag__toc"><li><strong>Ouverture</strong> : le mot du président, S.M. Gaston Mbodi Épée ; le thème « Epeñe » par Pamphile Yobe ; le mot du maire de Douala, Dr Roger Mbassa Ndiné.</li><li><strong>Grand dossier</strong> : le vase sacré, la pirogue sacrée, le voyage rituel et l\'immersion, le message des oracles de l\'eau.</li><li><strong>L\'actualité du NGONDO</strong> : six mois de caravanes, Tolè Miss Ngondo 2026, économie et jeunesse, la mission à Yaoundé.</li><li><strong>Le NGONDO à l\'international</strong> : TV5Monde, Paris et l\'UNESCO, les Bakoko à Tokyo, Cologne et les Duala Manga Bell, Garoua, le festival panafricain de Cannes.</li><li><strong>Les nouveaux cantons</strong> : Bakaka et Malimba Océan.</li><li><strong>Patrimoine et culture</strong> : Kab\'Attitude, le Ndolè Sawa protégé par l\'OAPI, Mangando acte 5, la série photo « Mwaye Lumière ».</li></ul><p class="ngd-sources">Rédaction : Pamphile Yobe, Michèle Esso, Hervé Moukouri. Photos : Junior Ekotto, Victor Zébazé, Prince Elonlogue, Michèle Esso. Mise en page : Alex Onomo.</p></div></div>';
	$en  = '<div class="ngd-mag">' . ( $cov ? '<img class="ngd-mag__cover" src="' . esc_url( $cov ) . '" alt="Cover of Kalat\'a Ngondo, December 2026" loading="lazy">' : '' ) . '<div class="ngd-mag__body"><p class="ngd-mag__btns"><a class="ngd-btn ngd-btn--orange" href="#lire">Read the magazine online</a> <a class="ngd-btn ngd-btn--outline" href="#recevoir">Get the PDF by email or WhatsApp</a></p><p><strong>Kalat\'a Ngondo</strong> is the magazine published by the NGONDO alongside the 2026 edition, held under the theme “Epeñe” (Awakening). Its main feature is devoted to the cult of the water oracles.</p><h3>Contents</h3><ul class="ngd-mag__toc"><li><strong>Opening</strong>: a word from the President, H.M. Gaston Mbodi Épée; the “Epeñe” theme by Pamphile Yobe; a word from the Mayor of Douala, Dr Roger Mbassa Ndiné.</li><li><strong>Main feature</strong>: the sacred vessel, the sacred canoe, the ritual journey and immersion, the message of the water oracles.</li><li><strong>NGONDO news</strong>: six months of caravans, Tolè Miss Ngondo 2026, economy and youth, the mission to Yaoundé.</li><li><strong>The NGONDO abroad</strong>: TV5Monde, Paris and UNESCO, the Bakoko in Tokyo, Cologne and the Duala Manga Bell, Garoua, the pan-African film festival in Cannes.</li><li><strong>The new cantons</strong>: Bakaka and Malimba Océan.</li><li><strong>Heritage and culture</strong>: Kab\'Attitude, Sawa ndolè protected by OAPI, Mangando act 5, the “Mwaye Lumière” photo series.</li></ul><p class="ngd-sources">Editorial team: Pamphile Yobe, Michèle Esso, Hervé Moukouri. Photos: Junior Ekotto, Victor Zébazé, Prince Elonlogue, Michèle Esso. Layout: Alex Onomo.</p></div></div>';
	return array(
		array( 'Kalat\'a Ngondo, le magazine', 'Kalat\'a Ngondo, the magazine' ),
		array( 'magazine', 'magazine-en' ),
		array( 'Le magazine du NGONDO 2026 « Epeñe » : le culte des oracles de l\'eau, les cantons et leurs chefs.', 'The NGONDO 2026 “Epeñe” magazine: the cult of the water oracles, the cantons and their chiefs.' ),
		array( "[ngondo_liseuse]\n\n" . $fr . "\n\n[ngondo_recevoir_magazine]\n\n<h2>Les chefs de canton</h2>\n\n[ngondo_chefs]", "[ngondo_liseuse]\n\n" . $en . "\n\n[ngondo_recevoir_magazine]\n\n<h2>The canton chiefs</h2>\n\n[ngondo_chefs]" ),
		$m['couverture'] ?? 0,
	);
}
