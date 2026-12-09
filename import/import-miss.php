<?php
/**
 * Miss Ngondo 2026 (candidates, lauréate) et documents officiels du 5–6 décembre 2026
 * (culte des oracles, carnaval, chronogramme des berges du Wouri).
 *
 * @package ngondo
 */

define( 'NGDMI_DIR', __DIR__ . '/miss' );

/** Importe une image du dossier miss/ (idempotent) et renvoie son ID. */
function ngdmi_img( $key, $title, $scene = 'miss', $gallery = false ) {
	$path = NGDMI_DIR . '/' . $key . '.jpg';
	if ( ! is_file( $path ) ) {
		WP_CLI::warning( "Image Miss absente : $key" );
		return 0;
	}
	$id = ngdi_image( $path, $title, $title );
	if ( $id ) {
		update_post_meta( $id, 'ngd_scene', $scene );
		if ( $gallery ) {
			update_post_meta( $id, 'ngd_gallery', '1' );
		}
	}
	return $id;
}

/** Toutes les images, importées une seule fois. */
function ngdmi_images() {
	static $I = null;
	if ( null !== $I ) {
		return $I;
	}
	$I    = array();
	$list = array(
		'affiche-deido'               => array( 'Moundiki Peh Lafortune, Miss canton Deïdo 2026', 'miss', false ),
		'photo-deido'                 => array( 'Moundiki Peh Lafortune, canton Deïdo', 'miss', true ),
		'sacre-miss-ngondo-2026'      => array( 'Lafortune Jeny Moundiki Peh, Miss Ngondo 2026, sur le trône', 'miss', true ),
		'affiche-miss-ngondo-2026'    => array( 'Miss Ngondo 2026 : Moundiki Peh Lafortune du canton Bon\'Ebélé (Deïdo)', 'miss', false ),
		'affiche-miss-ngondo-2026-vert' => array( 'Moundiki Peh Lafortune, Miss canton Deïdo 2026', 'miss', false ),
		'lafortune-defile'            => array( 'Lafortune Moundiki Peh en défilé', 'miss', true ),
		'lafortune-ingenieure'        => array( 'Lafortune Moundiki Peh, ingénieure, à sa soutenance de fin d\'études', 'miss', false ),
		'trio-gagnant'                => array( 'Le trio gagnant de Miss Ngondo 2026', 'miss', true ),
		'demi-finalistes'             => array( 'Les demi-finalistes de Miss Ngondo 2026 — 1er décembre 2026, Camtel Bépanda', 'miss', false ),
		'affiche-tole'                => array( 'NGONDO 2026 Epeñe — « Tole, qui sera élue Miss ? »', 'miss', false ),
		'affiche-bele-bele'           => array( 'Esson Ndoumbe Ruth Pauline, Miss canton Bèlè Bèlè 2026', 'miss', false ),
		'photo-bele-bele'             => array( 'Tola Bèlè Bèlè 2026', 'miss', true ),
		'affiche-bonambela'           => array( 'Moukoko Manyaka Marie Noëlle, Miss canton Bonambela 2026', 'miss', false ),
		'photo-bonambela'             => array( 'Moukoko Manyaka Marie Noëlle, canton Bonambela (Akwa)', 'miss', true ),
		'affiche-elong'               => array( 'Dion Nsouly Carelle, Miss canton Elong 2026', 'miss', false ),
		'photo-elong'                 => array( 'Dion Nsouly Carelle, Miss canton Elong', 'miss', true ),
		'affiche-malimba'             => array( 'Enonga Vanessa, Miss canton Malimba 2026', 'miss', false ),
		'affiche-bakoko-wouri'        => array( 'Ndutu Essome Sandrine Francisca, Miss canton Bakoko Wouri 2026', 'miss', false ),
		'photo-bakoko-wouri'          => array( 'Ndutu Essome Sandrine Francisca, canton Bakoko Wouri', 'miss', true ),
		'affiche-bakoko-moungo'       => array( 'Nyake Ndaki Chantal Marina, Miss canton Bakoko Moungo 2026', 'miss', false ),
		'affiche-bassa'               => array( 'Priso Kotte Kassandra Carla, Miss canton Bassa Wouri 2026', 'miss', false ),
		'photo-bassa'                 => array( 'Priso Kotte Kassandra Carla, canton Bassa Wouri', 'miss', true ),
		'photo-njo-njo'               => array( 'Njin Ekambi Claire Serena, Miss canton Njo Njo 2026', 'miss', true ),
		'affiche-carnaval'            => array( 'Carnaval du NGONDO, 5 décembre 2026, départ Mausolée Deïdo', 'carnaval', false ),
		'doc-oracles'                 => array( 'Programme officiel du culte des oracles de l\'eau, 5 décembre 2026', 'rituels', false ),
		'doc-itineraire-carnaval'     => array( 'Itinéraire officiel du carnaval, 5 décembre 2026', 'carnaval', false ),
		'doc-chronogramme'            => array( 'Chronogramme des actes rituels sur les berges du Wouri, 6 décembre 2026', 'rituels', false ),
	);
	foreach ( $list as $k => $v ) {
		$I[ $k ] = ngdmi_img( $k, $v[0], $v[1], $v[2] );
	}
	return $I;
}

/** Candidates : clé canton, libellés, nom, affiche, photo. */
function ngdmi_candidates() {
	/* canton, libellé FR, libellé EN, nom, affiche, photo, lauréate, rang FR, rang EN */
	return array(
		array( 'deido', 'Canton Deïdo', 'Deïdo Canton', 'Moundiki Peh Lafortune', 'affiche-deido', 'photo-deido', true, 'Miss Ngondo 2026', 'Miss Ngondo 2026' ),
		array( 'bassa', 'Canton Bassa Wouri', 'Bassa Wouri Canton', 'Priso Kotte Kassandra Carla', 'affiche-bassa', 'photo-bassa', false, '1re dauphine', '1st runner-up' ),
		array( 'njo-njo', 'Canton Njo Njo (Bell)', 'Njo Njo Canton (Bell)', 'Njin Ekambi Claire Serena', '', 'photo-njo-njo', false, '2e dauphine', '2nd runner-up' ),
		array( 'bele-bele', 'Canton Bèlè Bèlè', 'Bèlè Bèlè Canton', 'Esson Ndoumbe Ruth Pauline', 'affiche-bele-bele', 'photo-bele-bele', false, 'Finaliste', 'Finalist' ),
		array( 'bakoko-wouri', 'Canton Bakoko Wouri', 'Bakoko Wouri Canton', 'Ndutu Essome Sandrine Francisca', 'affiche-bakoko-wouri', 'photo-bakoko-wouri', false, 'Finaliste', 'Finalist' ),
		array( 'bakoko-moungo', 'Canton Bakoko Moungo', 'Bakoko Moungo Canton', 'Nyake Ndaki Chantal Marina', 'affiche-bakoko-moungo', '', false, 'Demi-finaliste', 'Semi-finalist' ),
		array( 'bonambela', 'Canton Bonambela (Akwa)', 'Bonambela Canton (Akwa)', 'Moukoko Manyaka Marie Noëlle', 'affiche-bonambela', 'photo-bonambela', false, 'Demi-finaliste', 'Semi-finalist' ),
		array( 'elong', 'Canton Elong', 'Elong Canton', 'Dion Nsouly Carelle', 'affiche-elong', 'photo-elong', false, 'Demi-finaliste', 'Semi-finalist' ),
		array( 'malimba', 'Canton Malimba', 'Malimba Canton', 'Enonga Vanessa', 'affiche-malimba', '', false, 'Demi-finaliste', 'Semi-finalist' ),
	);
}

/** Enregistre les données de la présentation Miss Ngondo (option ngd_miss). */
function ngdmi_setup( $canton_ids ) {
	$I     = ngdmi_images();
	$cid   = function ( $slug ) use ( $canton_ids ) {
		return ! empty( $canton_ids[ $slug ]['fr'] ) ? (int) $canton_ids[ $slug ]['fr'] : 0;
	};
	$cands = array();
	foreach ( ngdmi_candidates() as $c ) {
		$cands[] = array(
			'canton_id' => $cid( $c[0] ),
			'label'     => array( $c[1], $c[2] ),
			'name'      => $c[3],
			'poster'    => $c[4] ? (int) $I[ $c[4] ] : 0,
			'photo'     => $c[5] ? (int) $I[ $c[5] ] : 0,
			'winner'    => $c[6],
			'rank'      => array( $c[7], $c[8] ),
		);
	}
	update_option(
		'ngd_miss',
		array(
			'winner'       => array(
				'name'      => 'Lafortune Jeny Moundiki Peh',
				'title'     => array( 'Miss Ngondo 2026', 'Miss Ngondo 2026' ),
				'canton'    => array( 'Canton Deïdo — Bon\'Ebélé', 'Deïdo Canton — Bon\'Ebélé' ),
				'canton_id' => $cid( 'deido' ),
				'main'      => (int) $I['sacre-miss-ngondo-2026'],
				'photos'    => array(
					array( (int) $I['affiche-miss-ngondo-2026'], array( 'affiche officielle', 'official poster' ) ),
					array( (int) $I['photo-deido'], array( 'en kaba', 'in kaba' ) ),
					array( (int) $I['lafortune-defile'], array( 'défilé', 'catwalk' ) ),
					array( (int) $I['lafortune-ingenieure'], array( 'ingénieure', 'engineer' ) ),
				),
				'facts'     => array(
					array( array( 'Élue le', 'Crowned on' ), array( '5 décembre 2026', '5 December 2026' ) ),
					array( array( 'Lieu', 'Venue' ), array( 'Complexe Camtel, Bépanda', 'Camtel complex, Bépanda' ) ),
					array( array( 'Profession', 'Profession' ), array( 'Ingénieure', 'Engineer' ) ),
				),
				'lead'      => array(
					'Quatrième à l\'issue de la demi-finale, la représentante du canton Deïdo a remporté la couronne au terme d\'une finale qu\'elle décrit comme l\'une des plus disputées, en saluant le mérite de toutes ses concurrentes.',
					'Fourth after the semi-final, the Deïdo canton candidate won the crown at the end of a final she describes as one of the toughest, while praising the merit of all her fellow candidates.',
				),
			),
			'stats'        => array(
				array( '9', array( 'cantons représentés', 'cantons represented' ) ),
				array( array( '1er déc.', '1 Dec.' ), array( 'demi-finale à Bépanda', 'semi-final in Bépanda' ) ),
				array( array( '5 déc.', '5 Dec.' ), array( 'finale et sacre', 'final and crowning' ) ),
				array( 'Epeñe', array( 'l\'éveil, thème 2026', 'awakening, 2026 theme' ) ),
			),
			'trio'         => (int) $I['trio-gagnant'],
			'trio_caption' => array( 'Le trio gagnant de Miss Ngondo 2026', 'The winning trio of Miss Ngondo 2026' ),
			'trio_text'    => array(
				'Miss Ngondo 2026 : Lafortune Jeny Moundiki Peh (Deïdo). 1re dauphine : Priso Kotte Kassandra Carla (Bassa). 2e dauphine : Njin Ekambi Claire Serena (Njo Njo). Cinq cantons étaient en finale : Deïdo, Bassa, Njo Njo, Bèlè Bèlè et Bakoko Wouri.',
				'Miss Ngondo 2026: Lafortune Jeny Moundiki Peh (Deïdo). 1st runner-up: Priso Kotte Kassandra Carla (Bassa). 2nd runner-up: Njin Ekambi Claire Serena (Njo Njo). Five cantons reached the final: Deïdo, Bassa, Njo Njo, Bèlè Bèlè and Bakoko Wouri.',
			),
			'cands_intro'  => array(
				'Chaque canton a présenté sa « Tole », son ambassadrice. Survolez une carte pour voir la candidate en tenue traditionnelle, cliquez pour agrandir les photos.',
				'Each canton presented its “Tole”, its ambassador. Hover over a card to see the candidate in traditional dress, click to enlarge the photos.',
			),
			'candidates'   => $cands,
			'steps'        => array(
				array( array( 'Juin – novembre 2026', 'June – November 2026' ), array( 'Présélections dans les cantons', 'Pre-selections in the cantons' ), array( 'Pendant les caravanes culturelles, chaque canton désigne sa candidate, sa « Tole ».', 'During the cultural caravans, each canton chooses its candidate, its “Tole”.' ), 0 ),
				array( array( '1er décembre 2026 · 15h', '1 December 2026 · 3 pm' ), array( 'Demi-finale au Camtel de Bépanda', 'Semi-final at Camtel Bépanda' ), array( 'Les candidates des cantons défilent en kaba et répondent au jury sur la langue et la culture Sawa.', 'The canton candidates parade in kaba and answer the jury on the Sawa language and culture.' ), (int) $I['demi-finalistes'] ),
				array( array( '5 décembre 2026 · soirée', '5 December 2026 · evening' ), array( 'Finale et sacre', 'Final and crowning' ), array( 'Cinq finalistes, un message contre les violences faites aux femmes : Lafortune Jeny Moundiki Peh (Deïdo) est sacrée Miss Ngondo 2026.', 'Five finalists, a message against violence towards women: Lafortune Jeny Moundiki Peh (Deïdo) is crowned Miss Ngondo 2026.' ), (int) $I['sacre-miss-ngondo-2026'] ),
				array( array( '6 décembre 2026 · berges du Wouri', '6 December 2026 · banks of the Wouri' ), array( 'Défilé des Miss à l\'apothéose', 'Miss parade at the grand finale' ), array( 'Les Miss défilent devant le peuple Sawa, accompagnées des vainqueurs de la lutte traditionnelle (Besua).', 'The Misses parade before the Sawa people, escorted by the winners of traditional wrestling (Besua).' ), (int) $I['trio-gagnant'] ),
			),
			'posters'      => array(
				array( (int) $I['affiche-tole'], array( 'NGONDO 2026 Epeñe — « Tole, qui sera élue Miss ? »', 'NGONDO 2026 Epeñe — “Tole, who will be crowned?”' ) ),
				array( (int) $I['affiche-miss-ngondo-2026'], array( 'Miss Ngondo 2026 — affiche officielle', 'Miss Ngondo 2026 — official poster' ) ),
				array( (int) $I['affiche-miss-ngondo-2026-vert'], array( 'Moundiki Peh Lafortune, Miss canton Deïdo', 'Moundiki Peh Lafortune, Miss Deïdo canton' ) ),
			),
		)
	);
}

/** Nouveaux événements (format du tableau $EV d'import.php). */
function ngdmi_events() {
	return array(
		array( 'demi-finale-miss', '2026-12-01 15:00', '', '15h00', 'miss', 'Complexe Camtel, Bépanda (Douala)', 'Camtel complex, Bépanda (Douala)', 'Accès libre', 'Free admission',
			'Demi-finale de Miss Ngondo 2026', 'Miss Ngondo 2026 semi-final',
			'Les candidates des cantons Sawa défilent et passent devant le jury au complexe Camtel de Bépanda.', 'The Sawa canton candidates parade and face the jury at the Camtel complex in Bépanda.' ),
		array( 'carnaval', '2026-12-05 07:00', '2026-12-05 12:00', '7h00', 'culturel', 'Mausolée Deïdo → Palais de la Culture Sawa (Akwa)', 'Deïdo Mausoleum → Sawa Palace of Culture (Akwa)', 'Accès libre', 'Free admission',
			'Carnaval du NGONDO dans les rues de Douala', 'NGONDO Carnival through the streets of Douala',
			'Départ à 7h00 du Mausolée Deïdo, maquillages et déguisements dès 6h00, arrivée au Palais de la Culture Sawa, place du Ngondo à Akwa.', 'Departure at 7:00 am from the Deïdo Mausoleum, make-up and costumes from 6:00 am, arrival at the Sawa Palace of Culture, Ngondo square in Akwa.' ),
	);
}

function ngdmi_event_images() {
	$I = ngdmi_images();
	return array_filter(
		array(
			'carnaval'    => $I['affiche-carnaval'],
			'demi-finale-miss' => $I['demi-finalistes'],
			'election-miss'    => $I['sacre-miss-ngondo-2026'],
		)
	);
}

function ngdmi_event_cantons() {
	return array(
		'election-miss'    => array( 'deido', 'bakoko-moungo', 'bakoko-wouri', 'bassa', 'bele-bele', 'bonambela', 'elong', 'malimba', 'njo-njo' ),
		'demi-finale-miss' => array( 'deido', 'bakoko-moungo', 'bakoko-wouri', 'bassa', 'bele-bele', 'bonambela', 'elong', 'malimba', 'njo-njo' ),
		'carnaval'    => array( 'deido', 'bonambela' ),
	);
}

/** Lien image (visionneuse) pour un document officiel. */
function ngdmi_doc( $id, $label ) {
	if ( ! $id ) {
		return '';
	}
	return '<figure class="ngd-doc"><a class="ngd-lightbox" href="' . esc_url( wp_get_attachment_url( $id ) ) . '" data-caption="' . esc_attr( $label ) . '"><img src="' . esc_url( wp_get_attachment_image_url( $id, 'large' ) ) . '" alt="' . esc_attr( $label ) . '" loading="lazy"></a><figcaption>' . esc_html( $label ) . '</figcaption></figure>';
}

/** Tableau horaire HTML. */
function ngdmi_table( $rows, $h ) {
	$o = '<div class="ngd-table-wrap"><table class="ngd-chrono"><thead><tr><th>' . $h[0] . '</th><th>' . $h[1] . '</th><th>' . $h[2] . '</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		if ( is_string( $r ) ) {
			$o .= '<tr class="ngd-chrono__part"><td colspan="3">' . $r . '</td></tr>';
			continue;
		}
		$o .= '<tr><td>' . $r[0] . '</td><td>' . $r[1] . '</td><td>' . $r[2] . '</td></tr>';
	}
	return $o . '</tbody></table></div>';
}

/** Contenu détaillé des événements documentés (FR/EN). Chaîne vide = contenu par défaut. */
function ngdmi_event_content( $slug, $lang ) {
	$I  = ngdmi_images();
	$fr = 'fr' === $lang;
	switch ( $slug ) {
		case 'oracles-eau':
			$items = $fr
				? array( 'Parade des confréries et sociétés secrètes Sawa', 'Purification de l\'espace dédié puis rituel de « mise à l\'eau » de la pirogue sacrée', 'Rituel de l\'Esa', 'Départ de la pirogue sacrée', 'Silence total', 'Incantations', 'Retour de la pirogue et du vase sacrés', 'Besima', 'Dindo' )
				: array( 'Parade of the Sawa brotherhoods and secret societies', 'Purification of the dedicated area, then the ritual “launching” of the sacred canoe', 'Esa ritual', 'Departure of the sacred canoe', 'Total silence', 'Incantations', 'Return of the sacred canoe and vase', 'Besima', 'Dindo' );
			return $fr
				? '<p>Le culte des oracles de l\'eau s\'est tenu le <strong>samedi 5 décembre 2026</strong> sur les berges du fleuve Wouri. Pour cette édition, la consultation a été séparée des réjouissances populaires et s\'est déroulée dans le recueillement, avec les chefs traditionnels, les notables et les initiés.</p><h2>Programme officiel</h2><ul class="ngd-timeline-list"><li><strong>6h00</strong> Arrivée des invités spéciaux</li><li><strong>6h30</strong> Arrivée des chefs de villages</li><li><strong>7h00</strong> Arrivée des chefs supérieurs et début de la célébration</li></ul><h3>Déroulement de la célébration</h3><ol class="ngd-rite">' . implode( '', array_map( function ( $x ) { return '<li>' . esc_html( $x ) . '</li>'; }, $items ) ) . '</ol><p>Maître des cérémonies : M. Pamphile Yobè, président de la commission des rites et traditions du NGONDO. Protocole : commandant Mbongo Fritz.</p><p>Le message des ancêtres a été révélé au peuple le lendemain, lors de l\'apothéose : « Epeñe », l\'éveil, reconduit pour 2027.</p>' . ngdmi_doc( $I['doc-oracles'], 'Programme officiel du culte des oracles de l\'eau — NGONDO' )
				: '<p>The cult of the water oracles was held on <strong>Saturday 5 December 2026</strong> on the banks of the Wouri river. For this edition, the consultation was held apart from the popular festivities, in recollection, with traditional chiefs, notables and initiates.</p><h2>Official programme</h2><ul class="ngd-timeline-list"><li><strong>6:00 am</strong> Arrival of special guests</li><li><strong>6:30 am</strong> Arrival of the village chiefs</li><li><strong>7:00 am</strong> Arrival of the superior chiefs and start of the celebration</li></ul><h3>Order of the celebration</h3><ol class="ngd-rite">' . implode( '', array_map( function ( $x ) { return '<li>' . esc_html( $x ) . '</li>'; }, $items ) ) . '</ol><p>Master of ceremonies: Mr Pamphile Yobè, chair of the NGONDO rites and traditions commission. Protocol: Commander Mbongo Fritz.</p><p>The ancestors\' message was revealed to the people the next day, at the grand finale: “Epeñe”, awakening, renewed for 2027.</p>' . ngdmi_doc( $I['doc-oracles'], 'Official programme of the cult of the water oracles (in French) — NGONDO' );

		case 'apotheose':
			$rows = $fr
				? array(
					array( '7h00', 'Arrivée des populations, des Bito na Ngon et des Bito bà Banedi', 'Groupes de danse traditionnelle' ),
					array( '7h30', 'Arrivée des invités', '' ),
					array( '8h00', 'Entrée des trônes des chefs', 'Service du protocole et groupe d\'Esewe' ),
					array( '8h45', 'Entrée solennelle des Beyum bà Bato', '' ),
					array( '8h50', 'Entrée solennelle des chefs de villages', '' ),
					array( '8h55', 'Entrée solennelle des chefs supérieurs', 'Belimbi' ),
					array( '9h00', 'Arrivée du gouverneur de la région du Littoral, accueilli par le secrétaire général du NGONDO', '' ),
					'Deuxième partie : rituels traditionnels',
					array( '9h05', 'Début des cérémonies : procession des ritualistes, dévoilement et publication du message du NGONDO, bénédiction de la foule', '' ),
					'Troisième partie : attractions culturelles',
					array( '9h30', 'Prestation Esewe', 'Groupe d\'élite' ),
					array( '', 'Lancement de la course de pirogues', 'Belimbi' ),
					array( '', 'Finale du tir à la corde', 'Animation' ),
					array( '', 'Finales Besua (lutte traditionnelle) : poids légers et poids lourds', 'Groupe de danse traditionnelle' ),
					array( '', 'Défilé des Miss accompagnées des vainqueurs de Besua', '' ),
					array( '', 'Prestation Ambas-Bey', 'Groupe d\'élite' ),
					array( '', 'Arrivée et résultat de la course de pirogues, remise des prix', '' ),
					array( '12h30', '<strong>Fin de la cérémonie</strong>', '' ),
				)
				: array(
					array( '7:00 am', 'Arrival of the people, the Bito na Ngon and the Bito bà Banedi', 'Traditional dance groups' ),
					array( '7:30 am', 'Arrival of guests', '' ),
					array( '8:00 am', 'Entrance of the chiefs\' thrones', 'Protocol service and Esewe group' ),
					array( '8:45 am', 'Solemn entrance of the Beyum bà Bato', '' ),
					array( '8:50 am', 'Solemn entrance of the village chiefs', '' ),
					array( '8:55 am', 'Solemn entrance of the superior chiefs', 'Belimbi' ),
					array( '9:00 am', 'Arrival of the Governor of the Littoral Region, welcomed by the NGONDO Secretary General', '' ),
					'Part two: traditional rituals',
					array( '9:05 am', 'Start of the ceremonies: procession of the ritualists, unveiling and publication of the NGONDO message, blessing of the crowd', '' ),
					'Part three: cultural attractions',
					array( '9:30 am', 'Esewe performance', 'Elite group' ),
					array( '', 'Start of the canoe race', 'Belimbi' ),
					array( '', 'Tug-of-war final', 'Entertainment' ),
					array( '', 'Besua (traditional wrestling) finals: lightweight and heavyweight', 'Traditional dance group' ),
					array( '', 'Parade of the Misses escorted by the Besua winners', '' ),
					array( '', 'Ambas-Bey performance', 'Elite group' ),
					array( '', 'Arrival and result of the canoe race, prize-giving', '' ),
					array( '12:30 pm', '<strong>End of the ceremony</strong>', '' ),
				);
			return $fr
				? '<p>« Epeñe » (l\'éveil) : le <strong>dimanche 6 décembre 2026</strong>, le peuple Sawa s\'est rassemblé sur les berges du Wouri pour l\'apothéose et la publication du message du NGONDO.</p><h2>Chronogramme des actes rituels</h2>' . ngdmi_table( $rows, array( 'Heure', 'Articulation', 'Observations' ) ) . ngdmi_doc( $I['doc-chronogramme'], 'Chronogramme officiel des actes rituels sur les berges du Wouri — NGONDO' )
				: '<p>“Epeñe” (awakening): on <strong>Sunday 6 December 2026</strong>, the Sawa people gathered on the banks of the Wouri for the grand finale and the publication of the NGONDO message.</p><h2>Schedule of the ritual acts</h2>' . ngdmi_table( $rows, array( 'Time', 'Sequence', 'Notes' ) ) . ngdmi_doc( $I['doc-chronogramme'], 'Official schedule of the ritual acts on the banks of the Wouri (in French) — NGONDO' );

		case 'carnaval':
			$steps = $fr
				? array( array( 'Mausolée Deïdo', '6h00 : rassemblement des participants pour les maquillages et les déguisements ; départ à 7h00.' ), array( 'Rond-point Deïdo', 'Passage du cortège.' ), array( 'Carrefour Soudanaise', 'Rencontre avec les peuples frères.' ), array( 'Pont Joss', 'Le carnaval se poursuit jusqu\'à la destination finale.' ), array( 'Palais de la Culture Sawa', 'Place du Ngondo, Akwa : destination finale du parcours.' ) )
				: array( array( 'Deïdo Mausoleum', '6:00 am: participants gather for make-up and costumes; departure at 7:00 am.' ), array( 'Deïdo roundabout', 'The procession passes through.' ), array( 'Carrefour Soudanaise', 'Meeting with the brother peoples.' ), array( 'Joss bridge', 'The carnival continues to its final destination.' ), array( 'Sawa Palace of Culture', 'Ngondo square, Akwa: final destination of the route.' ) );
			$o = '';
			foreach ( $steps as $i => $s ) {
				$o .= '<li><span>' . ( $i + 1 ) . '</span><strong>' . esc_html( $s[0] ) . '</strong><p>' . esc_html( $s[1] ) . '</p></li>';
			}
			return ( $fr
				? '<p>Le <strong>samedi 5 décembre 2026</strong>, le Carnaval du NGONDO a traversé Douala, du Mausolée Deïdo au Palais de la Culture Sawa : masques, costumes de raphia, échassiers, cracheurs de feu et danses des cantons.</p><p class="ngd-notice"><strong>Consigne :</strong> mise en place des participants à 6h00 pour les maquillages et les déguisements.</p><h2>Itinéraire officiel</h2>'
				: '<p>On <strong>Saturday 5 December 2026</strong>, the NGONDO Carnival crossed Douala, from the Deïdo Mausoleum to the Sawa Palace of Culture: masks, raffia costumes, stilt walkers, fire breathers and canton dances.</p><p class="ngd-notice"><strong>Instruction:</strong> participants gather at 6:00 am for make-up and costumes.</p><h2>Official route</h2>' )
				. '<ol class="ngd-route">' . $o . '</ol>' . ngdmi_doc( $I['doc-itineraire-carnaval'], $fr ? 'Itinéraire officiel du carnaval avec la carte du parcours' : 'Official carnival route with map (in French)' ) . ngdmi_doc( $I['affiche-carnaval'], $fr ? 'Affiche du Carnaval du NGONDO 2026' : 'NGONDO 2026 Carnival poster' );

		case 'demi-finale-miss':
			return ( $fr
				? '<p>La demi-finale de Miss Ngondo 2026 s\'est tenue le <strong>mardi 1er décembre 2026 à 15h00</strong> au complexe Camtel de Bépanda, à Douala. Les candidates, ambassadrices de leurs cantons, ont défilé en kaba et répondu au jury.</p><p><a class="ngd-btn ngd-btn--red" href="/miss-ngondo/#candidates">Découvrir les candidates</a></p>'
				: '<p>The Miss Ngondo 2026 semi-final was held on <strong>Tuesday 1 December 2026 at 3:00 pm</strong> at the Camtel complex in Bépanda, Douala. The candidates, ambassadors of their cantons, paraded in kaba and answered the jury.</p><p><a class="ngd-btn ngd-btn--red" href="/en/miss-ngondo-en/#candidates">Meet the candidates</a></p>' ) . ngdmi_doc( $I['demi-finalistes'], $fr ? 'Affiche de la demi-finale Miss Ngondo 2026' : 'Miss Ngondo 2026 semi-final poster' );

		case 'election-miss':
			return ( $fr
				? '<p>Le <strong>samedi 5 décembre 2026</strong>, au complexe Camtel de Bépanda, <strong>Lafortune Jeny Moundiki Peh</strong>, du canton Deïdo, a été sacrée Miss Ngondo 2026, devant Priso Kotte Kassandra Carla (Bassa, 1re dauphine) et Njin Ekambi Claire Serena (Njo Njo, 2e dauphine). Les cinq finalistes portaient un message de sensibilisation contre les violences faites aux femmes.</p><p><a class="ngd-btn ngd-btn--red" href="/miss-ngondo/">Voir la présentation de Miss Ngondo 2026</a></p>'
				: '<p>On <strong>Saturday 5 December 2026</strong>, at the Camtel complex in Bépanda, <strong>Lafortune Jeny Moundiki Peh</strong> of Deïdo canton was crowned Miss Ngondo 2026, ahead of Priso Kotte Kassandra Carla (Bassa, 1st runner-up) and Njin Ekambi Claire Serena (Njo Njo, 2nd runner-up). The five finalists carried an awareness message against violence towards women.</p><p><a class="ngd-btn ngd-btn--red" href="/en/miss-ngondo-en/">See the Miss Ngondo 2026 presentation</a></p>' ) . ngdmi_doc( $I['trio-gagnant'], $fr ? 'Le trio gagnant de Miss Ngondo 2026' : 'The winning trio of Miss Ngondo 2026' );
	}
	return '';
}

/** Les pièces jointes ne doivent pas occuper le nom d'une page (ex. « miss-ngondo »). */
function ngdmi_free_page_slugs( $slugs ) {
	foreach ( $slugs as $slug ) {
		foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'name' => $slug, 'numberposts' => 5, 'fields' => 'ids', 'lang' => '' ) ) as $aid ) {
			wp_update_post( array( 'ID' => $aid, 'post_name' => $slug . '-photo' ) );
		}
	}
}

/**
 * Images vérifiées une à une : chaque article et chaque événement reçoit une image
 * de une qui correspond à son sujet, et une galerie de photos en rapport.
 */
function ngdmi_apply_media( $ctx ) {
	$OFF   = $ctx['OFF'];
	$CAR   = $ctx['caravane'];
	$IMG   = $ctx['IMG'];
	$M     = $GLOBALS['NGDM_IMG'] ?? array();
	$I     = ngdmi_images();
	$cids  = $ctx['canton_ids'];
	$o     = function ( $names ) use ( $OFF ) {
		$r = array();
		foreach ( (array) $names as $n ) {
			$n = false === strpos( $n, '.' ) ? 'IMG-20261207-WA0' . $n . '.jpg' : $n;
			if ( ! empty( $OFF[ $n ] ) ) {
				$r[] = (int) $OFF[ $n ];
			}
		}
		return $r;
	};
	$wa    = function ( $suffix ) {
		return 'WhatsApp Image 2026-12-07 at 15.' . $suffix . '.jpeg';
	};
	$car   = function ( $nums ) use ( $CAR ) {
		$r = array();
		foreach ( $nums as $n ) {
			if ( ! empty( $CAR[ $n - 1 ] ) ) {
				$r[] = (int) $CAR[ $n - 1 ];
			}
		}
		return $r;
	};
	$mag   = function ( $keys ) {
		$r = array();
		foreach ( $keys as $k ) {
			$f = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => 'ngd_src', 'meta_value' => 'official/' . $k . '.jpg', 'numberposts' => 1, 'fields' => 'ids', 'lang' => '' ) );
			if ( $f ) {
				$r[] = (int) $f[0];
			}
		}
		return $r;
	};
	$cth   = function ( $slug ) use ( $cids ) {
		return ! empty( $cids[ $slug ]['fr'] ) ? (int) get_post_thumbnail_id( $cids[ $slug ]['fr'] ) : 0;
	};
	$first = function ( $a ) {
		$a = array_values( array_filter( $a ) );
		return $a ? $a[0] : 0;
	};

	$carnaval = $o( array( $wa( '27.58 (1)' ), $wa( '27.58 (2)' ), $wa( '27.58' ), $wa( '28.00 (1)' ), $wa( '28.00 (2)' ), $wa( '27.58 (4)' ), $wa( '27.59 (3)' ), $wa( '27.59' ), $wa( '28.00 (3)' ), $wa( '28.00' ) ) );
	$rituels  = $o( array( '187', '188', '195', '213', '232', '241', '250', '254', '256', '264', '286', '196' ) );
	$pirog    = $o( array( '284', '236', '281' ) );
	$chefs    = $o( array( '210', '218', '273', '221', '202', '198', '208' ) );
	$danses   = $o( array( '199', '216', '252', '266', '268', '283', '274' ) );
	$case     = $o( array( '269', '194', '230', '246' ) );
	$feu      = $o( array( '224', '261' ) );
	$lutte    = $car( array( 25, 21, 24, 27 ) );

	/* clé => array( image de une, galerie, titre de galerie FR, EN ) */
	$plan = array(
		'post:apotheose-2026'      => array( $first( $rituels ), array_merge( array_slice( $rituels, 0, 4 ), $pirog, array_slice( $chefs, 0, 3 ), array_slice( $danses, 0, 2 ), $feu ) ),
		'post:theme-2026'          => array( $M['theme'] ?? 0, array_merge( $mag( array( 'mag-theme', 'mag-dossier', 'mag-message' ) ), array_slice( $rituels, 0, 3 ) ) ),
		'post:miss-2026'           => array( $I['sacre-miss-ngondo-2026'], array( $I['trio-gagnant'], $I['affiche-miss-ngondo-2026'], $I['photo-deido'], $I['lafortune-defile'], $I['demi-finalistes'], $I['photo-bassa'], $I['photo-njo-njo'] ) ),
		'post:bodiman-2026'        => array( $cth( 'bodiman' ), $mag( array( 'chef-bodiman', 'reine-bodiman' ) ) ),
		'post:bonambela-2026'      => array( $cth( 'bonambela' ), $mag( array( 'chef-bonambela', 'reine-bonambela', 'mag-sacre', 'sacre-akwa-1', 'sacre-akwa-2' ) ) ),
		'post:ndole-2026'          => array( $first( $car( array( 6 ) ) ), $car( array( 6, 5, 10, 36 ) ) ),
		'post:mangando-2024'       => array( $IMG['danses'], array_slice( $danses, 0, 4 ) ),
		'post:chef-bonambela'      => array( 0, $mag( array( 'chef-bonambela', 'mag-sacre', 'sacre-akwa-1', 'sacre-akwa-2', 'reine-bonambela' ) ) ),
		'event:caravane-bodiman'   => array( $cth( 'bodiman' ), $mag( array( 'chef-bodiman', 'reine-bodiman' ) ) ),
		'event:caravane-bonambela' => array( $cth( 'bonambela' ), $mag( array( 'chef-bonambela', 'reine-bonambela' ) ) ),
		'event:wouri-bwele'        => array( 0, $car( array( 6, 8, 9, 13, 21, 25, 28, 29 ) ) ),
		'event:concours-ndole'     => array( $first( $car( array( 6 ) ) ), array() ),
		'event:finales-lutte'      => array( $first( $lutte ), array_merge( $lutte, array( $IMG['lutte'] ) ) ),
		'event:veillees'           => array( $first( $danses ), array_merge( $danses, $mag( array( 'mag-danse' ) ) ) ),
		'event:case-sacree'        => array( $first( $case ), array_merge( $case, $mag( array( 'mag-vase' ) ) ) ),
		'event:oracles-eau'        => array( $M['voyage'] ?? 0, array_merge( $pirog, array_slice( $rituels, 0, 8 ), $mag( array( 'mag-pirogue', 'mag-vase', 'mag-voyage' ) ) ) ),
		'event:apotheose'          => array( $first( $rituels ), array_merge( $chefs, array_slice( $danses, 0, 3 ), $feu, array( $IMG['foule'] ) ) ),
		'event:pirogues'           => array( $IMG['pirogues_course'] ?? 0, array_merge( array( $IMG['pirogues_course'] ?? 0 ), $pirog, $mag( array( 'mag-pirogue' ) ) ) ),
		'event:carnaval'           => array( 0, array_merge( $carnaval, $mag( array( 'mag-carnaval', 'mag-cracheur', 'mag-masque' ) ) ) ),
		'event:sacre-king-akwa'    => array( 0, $mag( array( 'mag-sacre', 'sacre-akwa-1', 'sacre-akwa-2', 'chef-bonambela', 'reine-bonambela' ) ) ),
		'event:election-miss'      => array( 0, array( $I['trio-gagnant'], $I['affiche-miss-ngondo-2026'], $I['photo-deido'], $I['lafortune-defile'], $I['photo-bassa'], $I['photo-njo-njo'] ) ),
	);
	foreach ( array( 'bassa', 'bele-bele', 'njo-njo', 'deido', 'bakoko-wouri', 'bakoko-moungo', 'bodiman', 'elong', 'malimba', 'wouri-bwele', 'bonkeng-penja', 'bakaka', 'malimba-ocean' ) as $c ) {
		$extra = 'deido' === $c ? array( 'reine-mere-deido' ) : array( 'reine-' . $c );
		if ( ! isset( $plan[ 'post:chef-' . $c ] ) ) {
			$plan[ 'post:chef-' . $c ] = array( 0, $mag( array_merge( array( 'chef-' . $c ), $extra ) ) );
		}
	}

	$targets = array();
	foreach ( $ctx['posts_ids'] as $k => $ids ) {
		$targets[ 'post:' . $k ] = $ids;
	}
	foreach ( $ctx['EVIDS'] as $k => $ids ) {
		$targets[ 'event:' . $k ] = $ids;
	}
	foreach ( $plan as $key => $p ) {
		if ( empty( $targets[ $key ] ) ) {
			continue;
		}
		list( $thumb, $gal ) = $p;
		$gal = array_values( array_unique( array_filter( array_map( 'intval', $gal ) ) ) );
		foreach ( $targets[ $key ] as $lang => $pid ) {
			if ( ! $pid ) {
				continue;
			}
			if ( $thumb ) {
				set_post_thumbnail( $pid, (int) $thumb );
			}
			if ( count( $gal ) < 2 ) {
				continue;
			}
			$post    = get_post( $pid );
			$content = preg_replace( '#\s*<!--ngd-galerie-->.*?<!--/ngd-galerie-->#s', '', (string) $post->post_content );
			/* Les articles qui avaient déjà une galerie générique gardent leur texte : on remplace la galerie. */
			if ( 'post:apotheose-2026' === $key ) {
				$content = preg_replace( '#<h2>(L\'édition en images|The edition in pictures)</h2>\s*\[gallery[^\]]*\]#', '', $content );
			}
			$h        = 'en' === $lang ? 'In pictures' : 'En images';
			$content .= "\n<!--ngd-galerie--><h2>$h</h2>\n[gallery ids=\"" . implode( ',', array_slice( $gal, 0, 12 ) ) . '" columns="3" link="file" size="medium_large"]<!--/ngd-galerie-->';
			wp_update_post( array( 'ID' => $pid, 'post_content' => $content ) );
		}
	}
}
