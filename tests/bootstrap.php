<?php
/**
 * PHPUnit bootstrap: the WordPress test suite with this plugin loaded.
 *
 * Needs the WordPress test library (tools/wp-tests-lib, or WP_TESTS_DIR) –
 * php tools/get-wp-tests.php gets it – and the dev packages (composer install).
 *
 * @package CateringMenuManager
 */

$rmm_root  = dirname( __DIR__ );
$rmm_tests = getenv( 'WP_TESTS_DIR' );
$rmm_tests = $rmm_tests ? rtrim( $rmm_tests, '/\\' ) : $rmm_root . '/tools/wp-tests-lib';

if ( ! file_exists( $rmm_tests . '/includes/functions.php' ) ) {
	echo "The WordPress test library was not found in {$rmm_tests}. Run: php tools/get-wp-tests.php <path to a WordPress install>" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $rmm_root . '/tools/vendor/yoast/phpunit-polyfills' );

require_once $rmm_tests . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $rmm_root ) {
		require $rmm_root . '/restaurant-menu-manager.php';
	}
);

// Uploads of the tests go to a folder of their own (not the site's uploads).
tests_add_filter(
	'upload_dir',
	static function ( $dirs ) {
		$base            = rtrim( str_replace( '\\', '/', sys_get_temp_dir() ), '/' ) . '/rmm-tests-uploads';
		$dirs['basedir'] = $base;
		$dirs['path']    = $base . $dirs['subdir'];
		$dirs['baseurl'] = 'http://example.org/wp-content/uploads';
		$dirs['url']     = $dirs['baseurl'] . $dirs['subdir'];
		return $dirs;
	}
);

require $rmm_tests . '/includes/bootstrap.php';

// The tables and the role, as on activation.
CMM_Install::activate();

require_once __DIR__ . '/stubs-wpforms.php';
require_once __DIR__ . '/class-rmm-testcase.php';
require_once __DIR__ . '/class-rmm-frontend-testcase.php';
require_once __DIR__ . '/class-rmm-admin-testcase.php';
