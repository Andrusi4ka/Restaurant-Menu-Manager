<?php
/**
 * Plugin Name:       Restaurant Menu Manager
 * Plugin URI:        https://github.com/Andrusi4ka/Restaurant-Menu-Manager
 * Description:       Restaurant, café and catering menus: dishes, categories, prices, allergens, order rules and ordering through WPForms. No WooCommerce needed.
 * Version:           2.1.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Relevant AS
 * Author URI:        https://relevant.no
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       restaurant-menu-manager
 * Domain Path:       /languages
 * Update URI:        https://github.com/Andrusi4ka/Restaurant-Menu-Manager
 *
 * @package CateringMenuManager
 */

// "Update URI": updates come from this plugin's GitHub releases
// (cmm_updates()), never from wordpress.org, even if a plugin there one day
// uses the same folder name.

defined( 'ABSPATH' ) || exit;

define( 'CMM_VERSION', '2.1.0' );
define( 'CMM_FILE', __FILE__ );
define( 'CMM_DIR', plugin_dir_path( __FILE__ ) );
define( 'CMM_URL', plugin_dir_url( __FILE__ ) );
define( 'CMM_REPOSITORY', 'https://github.com/Andrusi4ka/Restaurant-Menu-Manager/' );

require_once CMM_DIR . 'beacon/load.php';
require_once CMM_DIR . 'includes/helpers.php';
require_once CMM_DIR . 'includes/class-cmm-i18n.php';
require_once CMM_DIR . 'includes/class-cmm-images.php';
require_once CMM_DIR . 'includes/class-cmm-install.php';
require_once CMM_DIR . 'includes/class-cmm-db.php';
require_once CMM_DIR . 'includes/class-cmm-quote.php';
require_once CMM_DIR . 'includes/class-cmm-prices.php';
require_once CMM_DIR . 'includes/class-cmm-requests.php';
require_once CMM_DIR . 'includes/class-cmm-cart.php';
require_once CMM_DIR . 'includes/class-cmm-texts.php';
require_once CMM_DIR . 'includes/class-cmm-rest.php';
require_once CMM_DIR . 'includes/class-cmm-frontend.php';
require_once CMM_DIR . 'includes/class-cmm-wpforms.php';
require_once CMM_DIR . 'includes/class-cmm-import-export.php';
require_once CMM_DIR . 'includes/class-cmm-backup.php';
require_once CMM_DIR . 'includes/class-cmm-wpbakery.php';
require_once CMM_DIR . 'includes/class-cmm-preview.php';
require_once CMM_DIR . 'includes/class-cmm-admin.php';

// Reports to Relevant (beacon/README.md): never on the site's own pages.
Relevant_Beacon_Loader::plugin( 'restaurant-menu-manager', __FILE__, 'Restaurant Menu Manager', 'cmm_manage_menu', 'Andrusi4ka/Restaurant-Menu-Manager' );

register_activation_hook( __FILE__, array( 'CMM_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'CMM_Install', 'deactivate' ) );

/**
 * Whether this copy of the plugin is a git working copy (a ".git" folder in
 * the plugin folder). An update replaces the whole folder and would wipe the
 * work in progress, so such a copy is never offered updates.
 *
 * @return bool
 */
function cmm_is_working_copy() {
	/**
	 * Filters whether the plugin folder counts as a git working copy.
	 *
	 * @param bool $working_copy True when the folder holds ".git".
	 */
	return (bool) apply_filters( 'cmm_is_working_copy', file_exists( CMM_DIR . '.git' ) );
}

/**
 * Updates from GitHub: a new release (tag "vX.Y.Z" with the
 * restaurant-menu-manager.zip and update.json made by
 * .github/workflows/release.yml) shows up under Plugins like any other update.
 * Not for a git working copy.
 * The site reads the release's update.json (.github/update-json.php), a plain
 * file: GitHub's API allows 60 requests an hour from one server, too few for
 * many sites with many plugins on it ("HTTP status code: 403").
 */
function cmm_updates() {
	$library = CMM_DIR . 'vendor/plugin-update-checker/plugin-update-checker.php';
	// Only where WordPress looks for updates: the admin and its cron.
	if ( ( ! is_admin() && ! wp_doing_cron() ) || ! file_exists( $library ) || cmm_is_working_copy() ) {
		return;
	}
	require_once $library;
	$checker = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker( CMM_REPOSITORY . 'releases/latest/download/update.json', CMM_FILE, 'restaurant-menu-manager' );
	// A file takes no questions: nothing about the site (its versions, its language) goes with the request.
	$checker->addQueryArgFilter( '__return_empty_array' );
}
add_action( 'plugins_loaded', 'cmm_updates' );

// Plugin language (Settings → Language): before any of our texts are shown.
add_action( 'init', array( 'CMM_I18n', 'init' ), 0 );

add_action(
	'plugins_loaded',
	static function () {
		// After the language (init, 0): the upgrade names the role in it.
		add_action( 'init', array( 'CMM_Install', 'maybe_upgrade' ), 1 );
		CMM_Images::init();
		CMM_Requests::init();
		CMM_Cart::init();
		CMM_Texts::init();
		CMM_REST::init();
		CMM_Frontend::init();
		CMM_WPForms::init();
		CMM_Import_Export::init();
		CMM_Backup::init();
		CMM_WPBakery::init();
		CMM_Preview::init();

		if ( is_admin() ) {
			CMM_Admin::init();
		}
	}
);
