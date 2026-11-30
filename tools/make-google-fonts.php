<?php
/**
 * Builds assets/google-fonts.json: the Google Fonts catalogue for the font
 * picker (Settings → Colours and fonts → Fonts). Run before a release to take
 * in new fonts:
 *
 *   php tools/make-google-fonts.php [saved metadata file]
 *
 * Without a file it downloads https://fonts.google.com/metadata/fonts (the
 * list fonts.google.com itself uses; no API key needed).
 *
 * Each font: [ family, category, weights, cyrillic ]
 *   category: s = sans serif, r = serif, d = display, h = handwriting, m = monospace
 *   weights:  "100..900" (variable: any weight in the range) or "400,700" (only these)
 *   cyrillic: 1 = has Ukrainian / Russian letters
 * Sorted by popularity (most used first). Only open-source fonts with Latin letters.
 *
 * @package CateringMenuManager
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$src  = isset( $argv[1] ) ? $argv[1] : 'https://fonts.google.com/metadata/fonts';
$text = file_get_contents( $src ); // phpcs:ignore WordPress.WP.AlternativeFunctions
if ( false === $text ) {
	fwrite( STDERR, "Cannot read $src\n" );
	exit( 1 );
}
$text = preg_replace( '/^\)\]\}\'\s*/', '', $text ); // Google's JSON guard.
$data = json_decode( $text, true );
if ( empty( $data['familyMetadataList'] ) ) {
	fwrite( STDERR, "No fonts in $src\n" );
	exit( 1 );
}

$cats = array(
	'Sans Serif'  => 's',
	'Serif'       => 'r',
	'Display'     => 'd',
	'Handwriting' => 'h',
	'Monospace'   => 'm',
);
$list = $data['familyMetadataList'];
usort(
	$list,
	static function ( $a, $b ) {
		return ( isset( $a['popularity'] ) ? $a['popularity'] : 99999 ) <=> ( isset( $b['popularity'] ) ? $b['popularity'] : 99999 );
	}
);

$out = array();
foreach ( $list as $f ) {
	$subsets = isset( $f['subsets'] ) ? $f['subsets'] : array();
	if ( empty( $f['isOpenSource'] ) || ! in_array( 'latin', $subsets, true ) || ! isset( $cats[ $f['category'] ] ) ) {
		continue;
	}
	$weights = '';
	foreach ( isset( $f['axes'] ) ? $f['axes'] : array() as $axis ) {
		if ( 'wght' === $axis['tag'] ) {
			$weights = (int) $axis['min'] . '..' . (int) $axis['max'];
		}
	}
	if ( '' === $weights ) {
		$static = array();
		foreach ( array_keys( $f['fonts'] ) as $w ) {
			if ( is_int( $w ) || ctype_digit( (string) $w ) ) {
				$static[] = (int) $w;
			}
		}
		sort( $static );
		$weights = implode( ',', array_unique( $static ) );
	}
	if ( '' === $weights ) {
		continue;
	}
	$out[] = array( $f['family'], $cats[ $f['category'] ], $weights, in_array( 'cyrillic', $subsets, true ) ? 1 : 0 );
}

$file = dirname( __DIR__ ) . '/assets/google-fonts.json';
file_put_contents( $file, json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
echo count( $out ) . ' fonts → assets/google-fonts.json (' . round( filesize( $file ) / 1024 ) . " KB)\n";
