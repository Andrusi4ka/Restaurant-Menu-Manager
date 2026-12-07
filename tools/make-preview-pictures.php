<?php
/**
 * Draws the demo pictures of the appearance preview (assets/preview, CMM_Preview):
 * flat top views of dishes, 800×600, as SVG files.
 *
 *   php tools/make-preview-pictures.php <out dir>
 *
 * Then each <name>.html in the out dir is made a picture with a browser, e.g.
 *   chrome --headless=new --hide-scrollbars --window-size=800,600 --screenshot=<name>.png <name>.html
 * and the PNGs are saved as WebP (quality 80) in assets/preview with PHP's GD:
 *   imagewebp( imagecreatefrompng( '<name>.png' ), 'assets/preview/<name>.webp', 80 );
 *
 * Drawn by this script, no other source: free to use with the plugin (GPL).
 * Not part of the installable plugin (export-ignore in .gitattributes).
 *
 * @package CateringMenuManager
 */
$out = rtrim( $argv[1], '/\\' );
mt_srand( 7 );

function r( $a, $b ) { return mt_rand( (int) ( $a * 100 ), (int) ( $b * 100 ) ) / 100; }

function svg( $bg, $inner ) {
	$tex = '';
	for ( $i = -600; $i < 800; $i += 36 ) {
		$tex .= '<path d="M' . $i . ' 600 L' . ( $i + 600 ) . ' 0" stroke="#000" stroke-opacity=".025" stroke-width="14"/>';
	}
	return '<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600">' .
		'<defs>' .
		'<filter id="sh" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="14"/></filter>' .
		'<radialGradient id="plate" cx="50%" cy="45%" r="55%"><stop offset="0" stop-color="#ffffff"/><stop offset="1" stop-color="#eceae6"/></radialGradient>' .
		'</defs>' .
		'<rect width="800" height="600" fill="' . $bg . '"/>' . $tex . $inner . '</svg>';
}

function plate( $cx = 400, $cy = 300, $r = 225, $rim = '#e4e1dc' ) {
	return '<ellipse cx="' . ( $cx + 10 ) . '" cy="' . ( $cy + 18 ) . '" rx="' . $r . '" ry="' . $r . '" fill="#000" opacity=".18" filter="url(#sh)"/>' .
		'<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="url(#plate)"/>' .
		'<circle cx="' . $cx . '" cy="' . $cy . '" r="' . ( $r * .76 ) . '" fill="none" stroke="' . $rim . '" stroke-width="3"/>';
}

function leaf( $x, $y, $len, $w, $rot, $fill, $vein = true ) {
	$s = '<g transform="translate(' . $x . ' ' . $y . ') rotate(' . $rot . ')">' .
		'<path d="M0 0 C ' . ( $len * .3 ) . ' ' . ( -$w ) . ', ' . ( $len * .7 ) . ' ' . ( -$w ) . ', ' . $len . ' 0 C ' . ( $len * .7 ) . ' ' . $w . ', ' . ( $len * .3 ) . ' ' . $w . ', 0 0 Z" fill="' . $fill . '"/>';
	if ( $vein ) {
		$s .= '<path d="M2 0 L' . ( $len - 4 ) . ' 0" stroke="#fff" stroke-opacity=".35" stroke-width="1.6"/>';
	}
	return $s . '</g>';
}

function dots( $n, $cx, $cy, $rad, $size, $fill, $op = 1 ) {
	$s = '';
	for ( $i = 0; $i < $n; $i++ ) {
		$a = r( 0, 6.28 );
		$d = sqrt( r( 0, 1 ) ) * $rad;
		$s .= '<circle cx="' . round( $cx + cos( $a ) * $d, 1 ) . '" cy="' . round( $cy + sin( $a ) * $d, 1 ) . '" r="' . r( $size * .6, $size ) . '" fill="' . $fill . '" opacity="' . $op . '"/>';
	}
	return $s;
}

function basil( $x, $y, $rot, $sc = 1 ) {
	return '<g transform="translate(' . $x . ' ' . $y . ') rotate(' . $rot . ') scale(' . $sc . ')">' .
		leaf( 0, 0, 46, 16, -25, '#3f8f3a' ) . leaf( 0, 0, 52, 18, 20, '#4ea347' ) . leaf( 0, 0, 34, 12, 70, '#5cb455' ) . '</g>';
}

function tomato_half( $x, $y, $r ) {
	return '<circle cx="' . $x . '" cy="' . $y . '" r="' . $r . '" fill="#d93a2b"/>' .
		'<circle cx="' . $x . '" cy="' . $y . '" r="' . ( $r * .72 ) . '" fill="#f06b4f"/>' .
		'<circle cx="' . ( $x - $r * .25 ) . '" cy="' . ( $y - $r * .1 ) . '" r="' . ( $r * .14 ) . '" fill="#ffd9a8"/>' .
		'<circle cx="' . ( $x + $r * .25 ) . '" cy="' . ( $y + $r * .12 ) . '" r="' . ( $r * .14 ) . '" fill="#ffd9a8"/>';
}

$pics = array();

/* Tomato soup */
$s  = plate( 400, 300, 230 );
$s .= '<circle cx="400" cy="300" r="158" fill="#f4f1ec"/>';
$s .= '<defs><radialGradient id="soup" cx="45%" cy="40%" r="60%"><stop offset="0" stop-color="#f26a3f"/><stop offset="1" stop-color="#c8361f"/></radialGradient></defs>';
$s .= '<circle cx="400" cy="300" r="140" fill="url(#soup)"/>';
$s .= '<path d="M330 300 C 340 250, 420 240, 445 285 C 465 320, 420 350, 392 330 C 370 315, 385 290, 410 300" fill="none" stroke="#fff6ea" stroke-width="12" stroke-linecap="round" opacity=".9"/>';
$s .= dots( 26, 400, 300, 120, 2.6, '#3b2a1e', .7 );
$s .= basil( 450, 250, 10, .9 );
$s .= '<rect x="600" y="120" width="20" height="300" rx="10" fill="#c9c6c1" transform="rotate(25 610 270)"/><ellipse cx="560" cy="170" rx="34" ry="46" fill="#d8d5d0" transform="rotate(25 560 170)"/>';
$pics['soup'] = svg( '#f1e2cc', $s );

/* Bruschetta on a board */
$s  = '<rect x="120" y="140" width="560" height="320" rx="34" fill="#000" opacity=".2" filter="url(#sh)" transform="translate(10 16)"/>';
$s .= '<rect x="120" y="140" width="560" height="320" rx="34" fill="#c58d55"/>';
for ( $i = 0; $i < 9; $i++ ) {
	$s .= '<path d="M140 ' . ( 165 + $i * 34 ) . ' C 300 ' . ( 160 + $i * 34 ) . ', 500 ' . ( 175 + $i * 34 ) . ', 660 ' . ( 165 + $i * 34 ) . '" stroke="#a8713f" stroke-width="2" fill="none" opacity=".55"/>';
}
foreach ( array( array( 230, 300, -12 ), array( 400, 290, 6 ), array( 570, 305, -4 ) ) as $b ) {
	$s .= '<g transform="translate(' . $b[0] . ' ' . $b[1] . ') rotate(' . $b[2] . ')">' .
		'<rect x="-70" y="-95" width="140" height="190" rx="40" fill="#b9792f"/>' .
		'<rect x="-60" y="-85" width="120" height="170" rx="34" fill="#efc77f"/>';
	for ( $k = 0; $k < 11; $k++ ) {
		$x = r( -42, 36 );
		$y = r( -70, 60 );
		$s .= '<rect x="' . $x . '" y="' . $y . '" width="' . r( 14, 22 ) . '" height="' . r( 12, 20 ) . '" rx="4" fill="' . ( $k % 3 ? '#d8392a' : '#ee5a43' ) . '" transform="rotate(' . r( -30, 30 ) . ' ' . $x . ' ' . $y . ')"/>';
	}
	$s .= leaf( -20, -40, 34, 11, 30, '#4ea347' ) . leaf( 10, 30, 30, 10, -40, '#3f8f3a' ) . '</g>';
}
$pics['bread'] = svg( '#e5ede0', $s );

/* Caesar salad */
$s = plate( 400, 300, 228 );
$greens = array( '#5aa84a', '#77c25f', '#3f8f3a', '#8fd06f', '#68b351' );
for ( $i = 0; $i < 38; $i++ ) {
	$a = r( 0, 6.28 );
	$d = sqrt( r( 0, 1 ) ) * 120;
	$s .= leaf( round( 400 + cos( $a ) * $d - 30, 1 ), round( 300 + sin( $a ) * $d, 1 ), r( 60, 95 ), r( 20, 32 ), r( 0, 360 ), $greens[ $i % 5 ] );
}
for ( $i = 0; $i < 9; $i++ ) {
	$a = r( 0, 6.28 );
	$d = r( 30, 120 );
	$x = round( 400 + cos( $a ) * $d, 1 );
	$y = round( 300 + sin( $a ) * $d, 1 );
	$s .= '<rect x="' . $x . '" y="' . $y . '" width="26" height="24" rx="6" fill="#e2ad58" stroke="#b97f2e" stroke-width="2" transform="rotate(' . r( 0, 90 ) . ' ' . $x . ' ' . $y . ')"/>';
}
for ( $i = 0; $i < 10; $i++ ) {
	$x = r( 300, 500 );
	$y = r( 210, 390 );
	$s .= '<path d="M' . $x . ' ' . $y . ' l30 -6 l6 12 l-32 8 z" fill="#f7efd2" opacity=".95"/>';
}
$s .= tomato_half( 330, 250, 22 ) . tomato_half( 470, 360, 22 ) . tomato_half( 455, 235, 20 );
$pics['salad'] = svg( '#e3edf2', $s );

/* Salmon */
$s  = plate( 400, 300, 228 );
$s .= '<defs><linearGradient id="salm" x1="0" x2="1"><stop offset="0" stop-color="#f7956a"/><stop offset="1" stop-color="#e86f45"/></linearGradient></defs>';
$s .= '<path d="M300 250 C 330 200, 480 200, 520 235 C 545 260, 530 330, 495 345 C 440 365, 330 355, 305 320 C 290 300, 290 270, 300 250 Z" fill="url(#salm)"/>';
for ( $i = 0; $i < 6; $i++ ) {
	$x = 330 + $i * 32;
	$s .= '<path d="M' . $x . ' 215 C ' . ( $x + 22 ) . ' 260, ' . ( $x - 10 ) . ' 300, ' . ( $x + 14 ) . ' 350" stroke="#fde1cf" stroke-width="5" fill="none" opacity=".75"/>';
}
$s .= '<path d="M310 250 C 340 215, 470 210, 515 240" stroke="#c9573a" stroke-width="6" fill="none" opacity=".5"/>';
for ( $i = 0; $i < 6; $i++ ) {
	$y = 380 + $i * 9;
	$s .= '<rect x="' . ( 250 + $i * 4 ) . '" y="' . $y . '" width="210" height="9" rx="4.5" fill="' . ( $i % 2 ? '#5f9e3d' : '#7bb653' ) . '" transform="rotate(-8 360 ' . $y . ')"/>';
}
$s .= '<circle cx="545" cy="385" r="46" fill="#f4d23c"/><circle cx="545" cy="385" r="38" fill="#fbe77a"/>';
for ( $i = 0; $i < 8; $i++ ) {
	$s .= '<path d="M545 385 L' . round( 545 + cos( $i * .785 ) * 36, 1 ) . ' ' . round( 385 + sin( $i * .785 ) * 36, 1 ) . '" stroke="#f4d23c" stroke-width="3"/>';
}
$s .= '<circle cx="285" cy="200" r="26" fill="#e9c46a"/><circle cx="262" cy="232" r="22" fill="#e2b95a"/>';
$s .= dots( 10, 420, 280, 80, 2.4, '#2f5d27', .8 );
$pics['salmon'] = svg( '#dde8ee', $s );

/* Steak with fries */
$s  = plate( 400, 300, 228 );
$s .= '<path d="M285 230 C 300 180, 420 170, 470 205 C 520 240, 515 330, 460 360 C 400 390, 300 380, 280 330 C 268 300, 272 260, 285 230 Z" fill="#7a3a1f"/>';
$s .= '<path d="M300 235 C 320 195, 420 190, 460 218 C 500 248, 495 320, 452 345 C 400 370, 312 362, 296 322 C 286 296, 290 262, 300 235 Z" fill="#94492a"/>';
for ( $i = 0; $i < 5; $i++ ) {
	$s .= '<path d="M' . ( 300 + $i * 38 ) . ' 210 L' . ( 360 + $i * 38 ) . ' 360" stroke="#3e1c0e" stroke-width="9" stroke-linecap="round" opacity=".75"/>';
}
for ( $i = 0; $i < 14; $i++ ) {
	$x = r( 470, 590 );
	$y = r( 300, 420 );
	$s .= '<rect x="' . $x . '" y="' . $y . '" width="' . r( 70, 100 ) . '" height="16" rx="5" fill="' . ( $i % 2 ? '#f3c54d' : '#e9b336' ) . '" stroke="#c98d1f" stroke-width="1.5" transform="rotate(' . r( -70, 20 ) . ' ' . $x . ' ' . $y . ')"/>';
}
$s .= '<path d="M240 400 C 290 380, 330 395, 360 430" stroke="#5b7f3a" stroke-width="4" fill="none"/>';
for ( $i = 0; $i < 9; $i++ ) {
	$x = 250 + $i * 12;
	$s .= leaf( $x, 397 + $i * 2.5, 18, 4, -120 + ( $i % 2 ) * 60, '#5b7f3a', false );
}
$pics['steak'] = svg( '#ede3d6', $s );

/* Pasta */
$s = plate( 400, 300, 228 );
for ( $i = 0; $i < 46; $i++ ) {
	$a  = r( 0, 6.28 );
	$rr = r( 30, 130 );
	$x1 = round( 400 + cos( $a ) * $rr, 1 );
	$y1 = round( 300 + sin( $a ) * $rr, 1 );
	$a2 = $a + r( 1.2, 2.6 );
	$r2 = r( 30, 130 );
	$x2 = round( 400 + cos( $a2 ) * $r2, 1 );
	$y2 = round( 300 + sin( $a2 ) * $r2, 1 );
	$s .= '<path d="M' . $x1 . ' ' . $y1 . ' Q 400 300 ' . $x2 . ' ' . $y2 . '" stroke="' . ( $i % 3 ? '#f1cf73' : '#e8bf55' ) . '" stroke-width="7" fill="none" stroke-linecap="round"/>';
}
for ( $i = 0; $i < 14; $i++ ) {
	$x = r( 320, 470 );
	$y = r( 230, 370 );
	$s .= '<rect x="' . $x . '" y="' . $y . '" width="18" height="11" rx="3" fill="#c4553f" transform="rotate(' . r( 0, 90 ) . ' ' . $x . ' ' . $y . ')"/>';
}
$s .= dots( 30, 400, 300, 110, 3.2, '#3f8f3a' ) . dots( 30, 400, 300, 120, 2, '#2b2420', .8 );
$s .= dots( 40, 400, 300, 100, 3, '#fbf3dc' );
$pics['pasta'] = svg( '#f5e8d5', $s );

/* Chocolate cake */
$s  = plate( 400, 300, 228 );
$s .= '<path d="M290 360 L520 210 C 545 250, 540 320, 505 360 Z" fill="#2f170d" transform="translate(8 10)" opacity=".25" filter="url(#sh)"/>';
$s .= '<path d="M290 360 L520 210 C 545 250, 540 320, 505 360 Z" fill="#4a2617"/>';
$s .= '<path d="M300 352 L515 222 C 534 256, 530 316, 500 350 Z" fill="#5e3220"/>';
$s .= '<path d="M330 330 C 380 300, 430 290, 500 300" stroke="#3a1c10" stroke-width="5" fill="none" opacity=".7"/>';
foreach ( array( array( 470, 270 ), array( 445, 300 ), array( 490, 320 ) ) as $p ) {
	$s .= '<circle cx="' . $p[0] . '" cy="' . $p[1] . '" r="15" fill="#c81d3f"/>' . dots( 6, $p[0], $p[1], 9, 1.6, '#f17a92' );
}
$s .= leaf( 470, 300, 30, 10, -60, '#4ea347' ) . leaf( 470, 300, 26, 9, 10, '#5cb455' );
$s .= '<path d="M260 230 C 300 220, 320 250, 300 270 C 280 290, 250 270, 260 230 Z" fill="#f3e8dc"/>';
$s .= dots( 18, 360, 380, 60, 2.4, '#4a2617', .6 );
$pics['cake'] = svg( '#f4dfe4', $s );

/* Ice cream */
$s  = '<ellipse cx="410" cy="318" rx="210" ry="210" fill="#000" opacity=".18" filter="url(#sh)"/>';
$s .= '<circle cx="400" cy="300" r="205" fill="#cfe3f5"/><circle cx="400" cy="300" r="175" fill="#e8f2fb"/>';
$scoops = array( array( 340, 250, '#f8ecc6', '#efdca5' ), array( 465, 265, '#f5a6b8', '#e98aa1' ), array( 395, 360, '#8a5a3c', '#6f4329' ) );
foreach ( $scoops as $c ) {
	$s .= '<circle cx="' . $c[0] . '" cy="' . $c[1] . '" r="78" fill="' . $c[3] . '"/><circle cx="' . ( $c[0] - 8 ) . '" cy="' . ( $c[1] - 8 ) . '" r="68" fill="' . $c[2] . '"/>';
	$s .= '<path d="M' . ( $c[0] - 60 ) . ' ' . ( $c[1] + 30 ) . ' q 15 18 30 0 q 15 18 30 0 q 15 18 30 0 q 15 18 30 0" stroke="' . $c[3] . '" stroke-width="5" fill="none"/>';
}
$s .= '<rect x="470" y="330" width="120" height="34" rx="6" fill="#d9a35c" transform="rotate(-35 470 330)"/>';
for ( $i = 0; $i < 5; $i++ ) {
	$s .= '<path d="M' . ( 480 + $i * 22 ) . ' ' . ( 320 - $i * 15 ) . ' l 18 26" stroke="#b9823e" stroke-width="2" transform="rotate(0)"/>';
}
$s .= leaf( 320, 215, 36, 12, -30, '#4ea347' ) . leaf( 320, 215, 30, 10, 40, '#5cb455' );
$s .= dots( 14, 395, 360, 50, 3, '#3b2217' );
$pics['icecream'] = svg( '#e2ecf8', $s );

/* Coffee */
$s  = '<ellipse cx="410" cy="318" rx="205" ry="205" fill="#000" opacity=".18" filter="url(#sh)"/>';
$s .= '<circle cx="400" cy="300" r="200" fill="url(#plate)"/><circle cx="400" cy="300" r="150" fill="none" stroke="#e4e1dc" stroke-width="3"/>';
$s .= '<rect x="520" y="275" width="95" height="50" rx="25" fill="#f3f1ee" stroke="#e1ded9" stroke-width="3"/>';
$s .= '<circle cx="400" cy="300" r="132" fill="#f8f7f5" stroke="#e1ded9" stroke-width="3"/>';
$s .= '<circle cx="400" cy="300" r="112" fill="#6b3f22"/><circle cx="400" cy="300" r="104" fill="#b07642"/><circle cx="400" cy="300" r="90" fill="#c78a52"/>';
$s .= '<path d="M400 360 C 330 310, 340 250, 380 255 C 395 257, 400 272, 400 280 C 400 272, 405 257, 420 255 C 460 250, 470 310, 400 360 Z" fill="#fbf1e4"/>';
$s .= '<rect x="220" y="410" width="150" height="16" rx="8" fill="#c9c6c1" transform="rotate(-20 295 418)"/><ellipse cx="208" cy="455" rx="26" ry="18" fill="#d8d5d0" transform="rotate(-20 208 455)"/>';
foreach ( array( array( 640, 140, 20 ), array( 670, 180, -30 ), array( 620, 190, 60 ), array( 150, 150, 10 ), array( 180, 120, -50 ) ) as $b ) {
	$s .= '<g transform="translate(' . $b[0] . ' ' . $b[1] . ') rotate(' . $b[2] . ')"><ellipse rx="16" ry="22" fill="#5a3218"/><path d="M0 -18 C -6 -6, 6 6, 0 18" stroke="#2e180a" stroke-width="3" fill="none"/></g>';
}
$pics['coffee'] = svg( '#ece0cf', $s );

/* Lemonade */
$s  = '<ellipse cx="410" cy="318" rx="175" ry="175" fill="#000" opacity=".15" filter="url(#sh)"/>';
$s .= '<circle cx="400" cy="300" r="170" fill="#fff6c8" stroke="#ffffff" stroke-width="10" opacity=".95"/>';
$s .= '<circle cx="400" cy="300" r="150" fill="#ffe97f" opacity=".7"/>';
foreach ( array( array( 330, 250, 15 ), array( 440, 230, -20 ), array( 470, 340, 30 ), array( 350, 360, -10 ), array( 400, 300, 45 ) ) as $c ) {
	$s .= '<rect x="' . ( $c[0] - 30 ) . '" y="' . ( $c[1] - 30 ) . '" width="60" height="60" rx="12" fill="#ffffff" opacity=".55" stroke="#ffffff" stroke-width="3" transform="rotate(' . $c[2] . ' ' . $c[0] . ' ' . $c[1] . ')"/>';
}
$s .= '<circle cx="455" cy="285" r="58" fill="#f2c42c"/><circle cx="455" cy="285" r="49" fill="#fbe36a"/>';
for ( $i = 0; $i < 10; $i++ ) {
	$s .= '<path d="M455 285 L' . round( 455 + cos( $i * .628 ) * 47, 1 ) . ' ' . round( 285 + sin( $i * .628 ) * 47, 1 ) . '" stroke="#f2c42c" stroke-width="3"/>';
}
$s .= leaf( 340, 330, 44, 15, -40, '#3f9a4a' ) . leaf( 340, 330, 40, 13, 20, '#56b25f' ) . leaf( 340, 330, 30, 10, 80, '#3f9a4a' );
$s .= '<rect x="380" y="100" width="18" height="230" rx="9" fill="#e85b74" transform="rotate(30 389 215)"/>';
$pics['lemonade'] = svg( '#fbf1cc', $s );

/* Tapas board */
$s  = '<rect x="90" y="110" width="620" height="380" rx="40" fill="#000" opacity=".2" filter="url(#sh)" transform="translate(10 16)"/>';
$s .= '<rect x="90" y="110" width="620" height="380" rx="40" fill="#b98250"/>';
for ( $i = 0; $i < 10; $i++ ) {
	$s .= '<path d="M110 ' . ( 135 + $i * 36 ) . ' C 300 ' . ( 128 + $i * 36 ) . ', 520 ' . ( 145 + $i * 36 ) . ', 690 ' . ( 135 + $i * 36 ) . '" stroke="#9a6838" stroke-width="2" fill="none" opacity=".55"/>';
}
// Olives in a bowl.
$s .= '<circle cx="220" cy="230" r="70" fill="#f4f1ec"/><circle cx="220" cy="230" r="58" fill="#e9e4dc"/>';
for ( $i = 0; $i < 9; $i++ ) {
	$a = $i * .7;
	$s .= '<ellipse cx="' . round( 220 + cos( $a ) * r( 8, 38 ), 1 ) . '" cy="' . round( 230 + sin( $a ) * r( 8, 38 ), 1 ) . '" rx="16" ry="12" fill="' . ( $i % 2 ? '#6b7d2a' : '#556b1f' ) . '" transform="rotate(' . r( 0, 180 ) . ' 220 230)"/>';
}
// Cheese cubes.
for ( $i = 0; $i < 8; $i++ ) {
	$x = 330 + ( $i % 4 ) * 44;
	$y = 175 + intdiv( $i, 4 ) * 46;
	$s .= '<rect x="' . $x . '" y="' . $y . '" width="36" height="36" rx="5" fill="#f6d36b" stroke="#ddb146" stroke-width="2" transform="rotate(' . r( -12, 12 ) . ' ' . ( $x + 18 ) . ' ' . ( $y + 18 ) . ')"/>';
}
// Ham.
for ( $i = 0; $i < 4; $i++ ) {
	$x = 560 + $i * 22;
	$s .= '<path d="M' . $x . ' 170 C ' . ( $x + 40 ) . ' 190, ' . ( $x - 20 ) . ' 230, ' . ( $x + 30 ) . ' 260 C ' . ( $x - 10 ) . ' 300, ' . ( $x + 30 ) . ' 320, ' . ( $x + 10 ) . ' 350" stroke="#d9707a" stroke-width="30" stroke-linecap="round" fill="none" opacity=".92"/>';
	$s .= '<path d="M' . $x . ' 170 C ' . ( $x + 40 ) . ' 190, ' . ( $x - 20 ) . ' 230, ' . ( $x + 30 ) . ' 260 C ' . ( $x - 10 ) . ' 300, ' . ( $x + 30 ) . ' 320, ' . ( $x + 10 ) . ' 350" stroke="#f3b3b8" stroke-width="6" stroke-linecap="round" fill="none" opacity=".7"/>';
}
// Bread and tomatoes.
for ( $i = 0; $i < 4; $i++ ) {
	$s .= '<ellipse cx="' . ( 200 + $i * 70 ) . '" cy="400" rx="40" ry="28" fill="#d9a25a" stroke="#b47a35" stroke-width="3"/><ellipse cx="' . ( 200 + $i * 70 ) . '" cy="400" rx="30" ry="19" fill="#f1d39a"/>';
}
$s .= tomato_half( 500, 395, 24 ) . tomato_half( 550, 420, 22 ) . tomato_half( 600, 390, 24 ) . tomato_half( 640, 430, 20 );
$s .= basil( 450, 300, 0, .9 );
$pics['tapas'] = svg( '#ebe1d2', $s );

foreach ( $pics as $name => $svg ) {
	file_put_contents( "$out/$name.svg", $svg );
	file_put_contents( "$out/$name.html", '<!doctype html><html><body style="margin:0;overflow:hidden">' . $svg . '</body></html>' );
}
echo implode( ' ', array_keys( $pics ) ), "\n";
