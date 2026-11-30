<?php
/**
 * Gets the WordPress test library (tests/phpunit/includes and data of
 * wordpress-develop) for the WordPress version of an install:
 *
 *   php tools/get-wp-tests.php <path to a WordPress install>
 *
 * Writes tools/wp-tests-lib/. Then: composer install, a database of its own
 * for the tests (see tests/wp-tests-config.php) and tools/vendor/bin/phpunit.
 *
 * Not part of the installable plugin (export-ignore in .gitattributes).
 *
 * @package CateringMenuManager
 */

if ( PHP_SAPI !== 'cli' ) {
	exit( 1 );
}
$wp = isset( $argv[1] ) ? rtrim( $argv[1], '/\\' ) : '';
if ( '' === $wp || ! is_file( $wp . '/wp-includes/version.php' ) ) {
	fwrite( STDERR, "Usage: php tools/get-wp-tests.php <path to a WordPress install>\n" );
	exit( 1 );
}
require $wp . '/wp-includes/version.php';
/** @var string $wp_version */
$version = preg_replace( '/-.*$/', '', $wp_version );
$target  = dirname( __DIR__ ) . '/tools/wp-tests-lib';
$tmp     = sys_get_temp_dir() . '/rmm-wpdev-' . $version;

echo "WordPress {$version}: getting the test library…\n";
if ( ! is_dir( $tmp ) ) {
	$url  = 'https://codeload.github.com/WordPress/wordpress-develop/tar.gz/refs/tags/' . rawurlencode( $version );
	$file = $tmp . '.tar.gz';
	$data = @file_get_contents( $url ); // phpcs:ignore
	if ( false === $data ) {
		fwrite( STDERR, "Could not download {$url}\n" );
		exit( 1 );
	}
	file_put_contents( $file, $data ); // phpcs:ignore
	$phar = new PharData( $file );
	$root = 'wordpress-develop-' . $version;
	$want = array();
	foreach ( new RecursiveIteratorIterator( $phar ) as $entry ) {
		$path = str_replace( '\\', '/', $entry->getPathname() );
		$pos  = strpos( $path, $root . '/tests/phpunit/' );
		if ( false === $pos ) {
			continue;
		}
		$rel = substr( $path, $pos );
		if ( false !== strpos( $rel, '/tests/phpunit/includes/' ) || false !== strpos( $rel, '/tests/phpunit/data/' ) ) {
			$want[] = $rel;
		}
	}
	$phar->extractTo( $tmp, $want, true );
	unlink( $file );
}

$copy = static function ( $from, $to ) use ( &$copy ) {
	if ( is_dir( $from ) ) {
		if ( ! is_dir( $to ) ) {
			mkdir( $to, 0777, true );
		}
		foreach ( scandir( $from ) as $f ) {
			if ( '.' !== $f && '..' !== $f ) {
				$copy( $from . '/' . $f, $to . '/' . $f );
			}
		}
		return;
	}
	copy( $from, $to );
};
$src = $tmp . '/wordpress-develop-' . $version . '/tests/phpunit';
$copy( $src . '/includes', $target . '/includes' );
$copy( $src . '/data', $target . '/data' );
echo "Done: {$target}\n";
