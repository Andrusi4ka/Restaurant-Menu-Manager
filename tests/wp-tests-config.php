<?php
/**
 * WordPress test suite settings. Every value can come from the environment
 * (CI); the defaults are those of the local OSPanel copy.
 *
 * The tests use their own database (RMM_TESTS_DB_NAME, default "rmm_tests"):
 * the test suite empties it on every run, so never point it at a site's database.
 *
 * @package CateringMenuManager
 */

$rmm_env = static function ( $name, $default ) {
	$value = getenv( $name );
	return false === $value || '' === $value ? $default : $value;
};

define( 'ABSPATH', rtrim( str_replace( '\\', '/', $rmm_env( 'WP_CORE_DIR', dirname( __DIR__, 4 ) ) ), '/' ) . '/' );

define( 'WP_DEFAULT_THEME', 'default' );
define( 'WP_DEBUG', true );

define( 'DB_NAME', $rmm_env( 'RMM_TESTS_DB_NAME', 'rmm_tests' ) );
define( 'DB_USER', $rmm_env( 'RMM_TESTS_DB_USER', 'root' ) );
define( 'DB_PASSWORD', $rmm_env( 'RMM_TESTS_DB_PASSWORD', '' ) );
define( 'DB_HOST', $rmm_env( 'RMM_TESTS_DB_HOST', 'MySQL-8.0' ) );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

define( 'AUTH_KEY', 'rmm-tests' );
define( 'SECURE_AUTH_KEY', 'rmm-tests' );
define( 'LOGGED_IN_KEY', 'rmm-tests' );
define( 'NONCE_KEY', 'rmm-tests' );
define( 'AUTH_SALT', 'rmm-tests' );
define( 'SECURE_AUTH_SALT', 'rmm-tests' );
define( 'LOGGED_IN_SALT', 'rmm-tests' );
define( 'NONCE_SALT', 'rmm-tests' );

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );

// The installer runs in a PHP process of its own: the same PHP as the tests.
define( 'WP_PHP_BINARY', $rmm_env( 'WP_PHP_BINARY', PHP_BINARY ) );

define( 'WPLANG', '' );
