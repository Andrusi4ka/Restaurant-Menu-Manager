<?php
/**
 * Admin screens: the menu, the pages, the access checks. Each part of the
 * screens is in its own file in admin/ (a trait used here).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/admin/trait-cmm-admin-assets.php';
require_once __DIR__ . '/admin/trait-cmm-admin-pages.php';
require_once __DIR__ . '/admin/trait-cmm-admin-shortcodes.php';
require_once __DIR__ . '/admin/trait-cmm-admin-connect.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-cart.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-cart-icon.php';
require_once __DIR__ . '/admin/trait-cmm-admin-settings.php';
require_once __DIR__ . '/admin/trait-cmm-admin-maintenance.php';
require_once __DIR__ . '/admin/trait-cmm-admin-fields.php';
require_once __DIR__ . '/admin/trait-cmm-admin-fields-box.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-basics.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-dishes.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-dish-content.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-dish-window.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-complex.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-menus.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-pictures.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-tabs.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-categories.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-cat-look.php';
require_once __DIR__ . '/admin/trait-cmm-admin-design-filters.php';
require_once __DIR__ . '/admin/trait-cmm-admin-save-looks.php';
require_once __DIR__ . '/admin/trait-cmm-admin-save.php';
require_once __DIR__ . '/admin/trait-cmm-admin-save-cards.php';

class CMM_Admin {

	use CMM_Admin_Assets;
	use CMM_Admin_Pages;
	use CMM_Admin_Shortcodes;
	use CMM_Admin_Connect;
	use CMM_Admin_Design_Cart;
	use CMM_Admin_Design_Cart_Icon;
	use CMM_Admin_Settings;
	use CMM_Admin_Maintenance;
	use CMM_Admin_Fields;
	use CMM_Admin_Fields_Box;
	use CMM_Admin_Design_Basics;
	use CMM_Admin_Design_Dishes;
	use CMM_Admin_Design_Dish_Content;
	use CMM_Admin_Design_Dish_Window;
	use CMM_Admin_Design_Complex;
	use CMM_Admin_Design_Menus;
	use CMM_Admin_Design_Pictures;
	use CMM_Admin_Design_Tabs;
	use CMM_Admin_Design_Categories;
	use CMM_Admin_Design_Cat_Look;
	use CMM_Admin_Design_Filters;
	use CMM_Admin_Save_Looks;
	use CMM_Admin_Save;
	use CMM_Admin_Save_Cards;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'menu_action', 'save_settings' ) as $a ) {
			add_action( 'admin_post_cmm_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( CMM_FILE ), array( __CLASS__, 'action_links' ) );
		// The page no longer exists, so WordPress stops at "not allowed" before admin_init.
		add_action( 'admin_page_access_denied', array( __CLASS__, 'old_import_page' ) );
	}

	/**
	 * Import / export used to be its own page: send old links to Settings
	 * (or to the dishes for those who may not see Settings).
	 */
	public static function old_import_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'cmm-import' === $_GET['page'] ) {
			wp_safe_redirect( admin_url( cmm_can_manage_settings() ? 'admin.php?page=cmm-settings#cmm-tab-import' : 'admin.php?page=cmm' ) );
			exit;
		}
	}

	/**
	 * Plugin list links.
	 *
	 * @param array $links Links.
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cmm' ) ) . '">' . esc_html__( 'Open menu management', 'restaurant-menu-manager' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$cap = 'cmm_manage_menu';

		add_menu_page( __( 'Menu Manager', 'restaurant-menu-manager' ), __( 'Menu Manager', 'restaurant-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ), 'dashicons-food', 26 );
		add_submenu_page( 'cmm', __( 'Dishes and categories', 'restaurant-menu-manager' ), __( 'Dishes and categories', 'restaurant-menu-manager' ), $cap, 'cmm', array( __CLASS__, 'page_dishes' ) );
		add_submenu_page( 'cmm', __( 'Menus', 'restaurant-menu-manager' ), __( 'Menus', 'restaurant-menu-manager' ), $cap, 'cmm-menus', array( __CLASS__, 'page_menus' ) );
		add_submenu_page( 'cmm', __( 'Prices', 'restaurant-menu-manager' ), __( 'Prices', 'restaurant-menu-manager' ), $cap, 'cmm-prices', array( __CLASS__, 'page_prices' ) );
		add_submenu_page( 'cmm', __( 'Settings', 'restaurant-menu-manager' ), __( 'Settings', 'restaurant-menu-manager' ), current_user_can( 'cmm_manage_settings' ) ? 'cmm_manage_settings' : 'manage_options', 'cmm-settings', array( __CLASS__, 'page_settings' ) );
	}

	/**
	 * Redirect back with a message code.
	 *
	 * @param string $url      URL.
	 * @param string $msg      Message key.
	 * @param string $fragment The part of the page to open (#…).
	 */
	protected static function back( $url, $msg, $fragment = '' ) {
		wp_safe_redirect( add_query_arg( 'cmm_msg', $msg, $url ) . ( $fragment ? '#' . $fragment : '' ) );
		exit;
	}

	/**
	 * Show message from query.
	 */
	protected static function notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$msg      = isset( $_GET['cmm_msg'] ) ? sanitize_key( $_GET['cmm_msg'] ) : '';
		$messages = array(
			'saved'          => __( 'The changes are saved.', 'restaurant-menu-manager' ),
			'deleted'        => __( 'Deleted.', 'restaurant-menu-manager' ),
			'copied'         => __( 'The copy has been made. It is saved as a draft.', 'restaurant-menu-manager' ),
			'invalid'        => __( 'Something is missing. Check the fields and try again.', 'restaurant-menu-manager' ),
			'fieldadded'     => __( 'The settings are saved. The field “Order” has been added to the order form – you can rename or move it in WPForms.', 'restaurant-menu-manager' ),
		);
		if ( isset( $messages[ $msg ] ) ) {
			$type = 'invalid' === $msg ? 'error' : 'success';
			echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible cmm-notice"><p>' . esc_html( $messages[ $msg ] ) . '</p></div>';
		}
	}

	/**
	 * Check capability + nonce for admin-post handlers.
	 *
	 * @param string $action Nonce action.
	 * @param string $cap    Capability.
	 */
	protected static function guard( $action, $cap = 'cmm_manage_menu' ) {
		if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( $action );
	}
}
