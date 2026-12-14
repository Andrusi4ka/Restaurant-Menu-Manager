<?php
/**
 * Builds assets/icons/fa-icons.json – the Font Awesome Free icons the plugin offers (Appearance → Choosing a menu →
 * Style of the menu choice tabs → Image → Icon) – from the metadata of the npm package @fortawesome/fontawesome-free.
 *
 *   npm pack @fortawesome/fontawesome-free   (in a folder of its own), unpack it, then:
 *   php tools/build-fa-icons.php <the package's folder>
 *
 * Only the free icons of the classic family, solid and regular (no brands). Each icon: its name, label, search
 * words, and per style [ width, height, path ]. The icons: CC BY 4.0, Fonticons, Inc. (https://fontawesome.com).
 *
 * @package CateringMenuManager
 */

// phpcs:disable WordPress.Security.EscapeOutput, WordPress.WP.AlternativeFunctions, WordPress.WP.AlternativeFunctions.json_encode_json_encode -- a command-line tool.

$pkg = isset( $argv[1] ) ? rtrim( $argv[1], '/\\' ) : '';
if ( '' === $pkg || ! is_file( $pkg . '/metadata/icon-families.json' ) ) {
	fwrite( STDERR, "Usage: php tools/build-fa-icons.php <folder of @fortawesome/fontawesome-free>\n" );
	exit( 1 );
}
$meta    = json_decode( (string) file_get_contents( $pkg . '/package.json' ), true );
$icons   = json_decode( (string) file_get_contents( $pkg . '/metadata/icon-families.json' ), true );
$out     = array();
$styles  = array( 's' => 'solid', 'r' => 'regular' );
foreach ( $icons as $name => $icon ) {
	$free = array();
	foreach ( (array) ( isset( $icon['familyStylesByLicense']['free'] ) ? $icon['familyStylesByLicense']['free'] : array() ) as $fs ) {
		if ( 'classic' === $fs['family'] ) {
			$free[] = $fs['style'];
		}
	}
	$one = array( 'n' => (string) $name, 'l' => (string) $icon['label'] );
	$words = array_merge( (array) ( isset( $icon['search']['terms'] ) ? $icon['search']['terms'] : array() ), (array) ( isset( $icon['aliases']['names'] ) ? $icon['aliases']['names'] : array() ) );
	if ( $words ) {
		$one['t'] = implode( ' ', array_unique( array_map( 'strval', $words ) ) );
	}
	foreach ( $styles as $k => $style ) {
		if ( ! in_array( $style, $free, true ) || empty( $icon['svgs']['classic'][ $style ]['raw'] ) ) {
			continue;
		}
		$raw = $icon['svgs']['classic'][ $style ]['raw'];
		if ( ! preg_match( '/viewBox="0 0 (\d+) (\d+)"/', $raw, $vb ) || ! preg_match_all( '/<path[^>]* d="([^"]+)"/', $raw, $ds ) ) {
			continue;
		}
		$one[ $k ] = array( (int) $vb[1], (int) $vb[2], implode( ' ', $ds[1] ) );
	}
	if ( isset( $one['s'] ) || isset( $one['r'] ) ) {
		$out[] = $one;
	}
}
usort(
	$out,
	static function ( $a, $b ) {
		return strcmp( $a['n'], $b['n'] );
	}
);
$file = dirname( __DIR__ ) . '/assets/icons/fa-icons.json';
if ( ! is_dir( dirname( $file ) ) ) {
	mkdir( dirname( $file ), 0755, true );
}
file_put_contents( $file, json_encode( array( 'v' => (string) $meta['version'], 'icons' => $out ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );
echo count( $out ) . ' icons, ' . round( filesize( $file ) / 1024 ) . " KB: assets/icons/fa-icons.json\n";
