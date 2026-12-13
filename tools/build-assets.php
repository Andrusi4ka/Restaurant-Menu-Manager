<?php
/**
 * Builds the scripts and stylesheets in assets/ from their parts in src/.
 *
 * Each file in assets/ below is its folder in src/ joined: the parts in the
 * order of their names (01-…, 02-…), as they are, nothing added. A part is a
 * piece of the file, not always a whole script on its own (the first part of
 * a script opens its function, the last one closes it).
 *
 *   php tools/build-assets.php          Build.
 *   php tools/build-assets.php --check  Only check that assets/ is up to date (exit 1 if not).
 *
 * Edit the parts in src/, never the built files, then build. The tests check
 * that the built files are up to date (AssetsTest).
 *
 * @package CateringMenuManager
 */

// phpcs:disable WordPress.Security.EscapeOutput, WordPress.WP.AlternativeFunctions -- a command-line tool.

/**
 * Built file => its folder of parts (paths from the plugin's folder).
 *
 * @return array
 */
function rmm_asset_bundles() {
	return array(
		'assets/admin.js'            => 'src/js/admin',
		'assets/admin-cart.js'       => 'src/js/admin-cart',
		'assets/front.js'            => 'src/js/front',
		'assets/cart.js'             => 'src/js/cart',
		'assets/admin.css'           => 'src/css/admin',
		'assets/designs/classic.css' => 'src/css/classic',
	);
}

/**
 * A file built from its parts.
 *
 * @param string $dir Folder of the parts (absolute).
 * @return string
 */
function rmm_asset_build( $dir ) {
	$ext   = '.' . ( false !== strpos( $dir, '/css/' ) ? 'css' : 'js' );
	$parts = glob( $dir . '/*' . $ext );
	sort( $parts, SORT_STRING );
	$out = '';
	foreach ( $parts as $part ) {
		$out .= str_replace( "\r\n", "\n", (string) file_get_contents( $part ) );
	}
	return $out;
}

if ( PHP_SAPI === 'cli' && isset( $argv[0] ) && realpath( $argv[0] ) === __FILE__ ) {
	$root  = dirname( __DIR__ );
	$check = in_array( '--check', $argv, true );
	$stale = 0;
	foreach ( rmm_asset_bundles() as $file => $dir ) {
		$built = rmm_asset_build( "$root/$dir" );
		$now   = is_file( "$root/$file" ) ? file_get_contents( "$root/$file" ) : null;
		if ( $built === $now ) {
			echo "  $file is up to date\n";
			continue;
		}
		if ( $check ) {
			echo "  $file is NOT up to date: run php tools/build-assets.php\n";
			++$stale;
			continue;
		}
		file_put_contents( "$root/$file", $built );
		echo "  $file built from $dir\n";
	}
	exit( $stale ? 1 : 0 );
}
