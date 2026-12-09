<?php
/**
 * Génère les images du thème NGONDO à partir du dépôt (logo détouré, icônes, photos optimisées).
 * Usage : php build-assets.php <chemin-du-depot> <dossier-assets-img-du-theme>
 */
$repo = rtrim( $argv[1], '/' ) . '/images/';
$out  = rtrim( $argv[2], '/' ) . '/';
if ( ! is_dir( $out ) ) {
	mkdir( $out, 0755, true );
}

/* Logo : rend transparent le fond noir autour de l'écusson (remplissage depuis les bords). */
$src = imagecreatefromstring( file_get_contents( $repo . "logo-ngondo.png" ) );
$w   = imagesx( $src );
$h   = imagesy( $src );
$img = imagecreatetruecolor( $w, $h );
imagealphablending( $img, false );
imagesavealpha( $img, true );
imagecopy( $img, $src, 0, 0, 0, 0, $w, $h );
$transparent = imagecolorallocatealpha( $img, 0, 0, 0, 127 );
$seen  = array();
$queue = array();
for ( $x = 0; $x < $w; $x++ ) {
	$queue[] = array( $x, 0 );
	$queue[] = array( $x, $h - 1 );
}
for ( $y = 0; $y < $h; $y++ ) {
	$queue[] = array( 0, $y );
	$queue[] = array( $w - 1, $y );
}
while ( $queue ) {
	list( $x, $y ) = array_pop( $queue );
	if ( $x < 0 || $y < 0 || $x >= $w || $y >= $h ) {
		continue;
	}
	$k = $y * $w + $x;
	if ( isset( $seen[ $k ] ) ) {
		continue;
	}
	$seen[ $k ] = 1;
	$c          = imagecolorat( $img, $x, $y );
	$r          = ( $c >> 16 ) & 0xFF;
	$g          = ( $c >> 8 ) & 0xFF;
	$b          = $c & 0xFF;
	if ( $r < 60 && $g < 60 && $b < 70 ) {
		imagesetpixel( $img, $x, $y, $transparent );
		$queue[] = array( $x + 1, $y );
		$queue[] = array( $x - 1, $y );
		$queue[] = array( $x, $y + 1 );
		$queue[] = array( $x, $y - 1 );
	}
}
$nh   = 320;
$nw   = (int) round( $w * $nh / $h );
$logo = imagecreatetruecolor( $nw, $nh );
imagealphablending( $logo, false );
imagesavealpha( $logo, true );
imagefill( $logo, 0, 0, imagecolorallocatealpha( $logo, 0, 0, 0, 127 ) );
imagecopyresampled( $logo, $img, 0, 0, 0, 0, $nw, $nh, $w, $h );
imagepng( $logo, $out . 'logo-ngondo.png', 9 );

/* Icônes carrées sur fond bleu. */
foreach ( array( 192, 512 ) as $s ) {
	$ic = imagecreatetruecolor( $s, $s );
	imagefill( $ic, 0, 0, imagecolorallocate( $ic, 15, 45, 94 ) );
	$lh = (int) ( $s * 0.84 );
	$lw = (int) round( $nw * $lh / $nh );
	imagealphablending( $ic, true );
	imagecopyresampled( $ic, $logo, (int) ( ( $s - $lw ) / 2 ), (int) ( ( $s - $lh ) / 2 ), 0, 0, $lw, $lh, $nw, $nh );
	imagepng( $ic, $out . 'icon-' . $s . '.png', 9 );
}

/* Photos du thème, redimensionnées et compressées. */
$photos = array(
	'Caravane ngondo 2026 (13).jpg' => array( 'hero-ngondo.jpg', 1600 ),
	'ceremonie-jengu.jpg'           => array( 'ceremonie-jengu.jpg', 900 ),
	'danses-traditionnelles.jpg'    => array( 'danses-traditionnelles.jpg', 900 ),
	'foule-wouri.jpg'               => array( 'foule-wouri.jpg', 900 ),
	'pirogues-wouri.jpg'            => array( 'pirogues-wouri.jpg', 900 ),
);
foreach ( $photos as $f => $d ) {
	$p  = imagecreatefromstring( file_get_contents( $repo . $f ) );
	$pw = imagesx( $p );
	$ph = imagesy( $p );
	$tw = min( $d[1], $pw );
	$th = (int) round( $ph * $tw / $pw );
	$t  = imagecreatetruecolor( $tw, $th );
	imagecopyresampled( $t, $p, 0, 0, 0, 0, $tw, $th, $pw, $ph );
	imageinterlace( $t, true );
	imagejpeg( $t, $out . $d[0], 80 );
}
echo "Images du thème générées dans $out\n";
