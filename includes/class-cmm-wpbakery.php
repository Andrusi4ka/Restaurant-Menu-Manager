<?php
/**
 * WPBakery Page Builder element “Menu” (also in themes built on WPBakery,
 * e.g. WoodMart or TheFox). The element is the shortcode [catalog_commerce]
 * with its options as fields, so it shows exactly what the shortcode shows.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_WPBakery {

	/**
	 * Hooks (only when WPBakery is active).
	 */
	public static function init() {
		add_action( 'vc_before_init', array( __CLASS__, 'register' ) );
		add_action( 'vc_backend_editor_enqueue_js_css', array( __CLASS__, 'names_assets' ) );
	}

	/**
	 * The backend editor: under each element with a shortcode of the plugin,
	 * what it shows – the name of its menu, category or dish
	 * (admin-wpbakery.js). Nothing is added to the page itself.
	 */
	public static function names_assets() {
		$menus = array();
		foreach ( CMM_DB::menus() as $m ) {
			$menus[ $m['id'] ] = array( $m['name'], 'published' === $m['status'] ? 1 : 0 );
		}
		$cats = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = array( $c['name'], $c['is_hidden'] ? 0 : 1 );
		}
		$dishes = array();
		foreach ( CMM_DB::dishes() as $d ) {
			$dishes[ $d['id'] ] = array( $d['name'], $d['is_hidden'] ? 0 : 1 );
		}
		wp_enqueue_style( 'cmm-admin-wpbakery', CMM_URL . 'assets/admin-wpbakery.css', array(), cmm_asset_ver( 'admin-wpbakery.css' ) );
		wp_enqueue_script( 'cmm-admin-wpbakery', CMM_URL . 'assets/admin-wpbakery.js', array( 'jquery', 'vc-backend-min-js' ), cmm_asset_ver( 'admin-wpbakery.js' ), true );
		wp_localize_script(
			'cmm-admin-wpbakery',
			'CMM_WPB',
			array(
				// (object): an empty list is {} too, and the ids stay keys.
				'menus'  => (object) $menus,
				'cats'   => (object) $cats,
				'dishes' => (object) $dishes,
				'i18n'   => array(
					'menus'       => __( 'Menu buttons', 'restaurant-menu-manager' ),
					'dishes'      => __( 'Dishes', 'restaurant-menu-manager' ),
					'menu'        => __( 'Whole menu', 'restaurant-menu-manager' ),
					'price'       => __( 'Price of the menu', 'restaurant-menu-manager' ),
					'categories'  => __( 'Category buttons', 'restaurant-menu-manager' ),
					'menuImage'   => __( 'Picture of the menu', 'restaurant-menu-manager' ),
					'menuName'    => __( 'Name of the menu', 'restaurant-menu-manager' ),
					'menuDesc'    => __( 'Description of the menu', 'restaurant-menu-manager' ),
					'catImage'    => __( 'Picture of the category', 'restaurant-menu-manager' ),
					'catName'     => __( 'Name of the category', 'restaurant-menu-manager' ),
					'catDesc'     => __( 'Description of the category', 'restaurant-menu-manager' ),
					'dish'        => __( 'Dish card', 'restaurant-menu-manager' ),
					'dishInfo'    => __( 'Part of a dish', 'restaurant-menu-manager' ),
					'search'      => __( 'Dish search', 'restaurant-menu-manager' ),
					'filters'     => __( 'Dish filters', 'restaurant-menu-manager' ),
					'cart'        => __( 'Cart', 'restaurant-menu-manager' ),
					'cartIcon'    => __( 'Cart icon', 'restaurant-menu-manager' ),
					'cartButton'  => __( 'Cart button', 'restaurant-menu-manager' ),
					'allMenus'    => __( 'all menus on the website', 'restaurant-menu-manager' ),
					/* translators: %s: number of the menu. */
					'noMenu'      => __( 'there is no menu %s', 'restaurant-menu-manager' ),
					/* translators: %s: number of the category. */
					'noCat'       => __( 'there is no category %s', 'restaurant-menu-manager' ),
					/* translators: %s: number of the dish. */
					'noDish'      => __( 'there is no dish %s', 'restaurant-menu-manager' ),
					'noId'        => __( 'no number given', 'restaurant-menu-manager' ),
					'hidden'      => __( 'not shown on the website', 'restaurant-menu-manager' ),
				),
			)
		);
	}

	/**
	 * Register the element.
	 */
	public static function register() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}
		$menus = array( __( 'All menus shown on the website', 'restaurant-menu-manager' ) => '' );
		foreach ( CMM_DB::menus() as $m ) {
			$menus[ $m['name'] ] = (string) $m['id'];
		}
		$yes_no = array(
			__( 'Show', 'restaurant-menu-manager' ) => 'yes',
			__( 'Hide', 'restaurant-menu-manager' ) => 'no',
		);
		$group = __( 'More options', 'restaurant-menu-manager' );

		vc_map(
			array(
				'name'        => __( 'Menu Manager', 'restaurant-menu-manager' ),
				'base'        => 'catalog_commerce',
				'description' => __( 'Your menus with dishes and prices', 'restaurant-menu-manager' ),
				'category'    => __( 'Content', 'restaurant-menu-manager' ),
				'icon'        => CMM_URL . 'assets/wpbakery-icon.svg',
				'params'      => array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Menu', 'restaurant-menu-manager' ),
						'param_name'  => 'id',
						'value'       => $menus,
						'description' => __( 'With “All menus”, the café owner decides which menus are shown (“Show on the website” in each menu).', 'restaurant-menu-manager' ),
						'admin_label' => true,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Layout', 'restaurant-menu-manager' ),
						'param_name' => 'layout',
						'value'      => array(
							__( 'Default (from settings)', 'restaurant-menu-manager' ) => '',
							__( 'List', 'restaurant-menu-manager' )                    => 'list',
							__( 'Cards with images', 'restaurant-menu-manager' )       => 'grid',
							__( 'Compact', 'restaurant-menu-manager' )                 => 'compact',
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Images', 'restaurant-menu-manager' ),
						'param_name' => 'images',
						'value'      => array(
							__( 'Default (from settings)', 'restaurant-menu-manager' ) => '',
							__( 'Show images', 'restaurant-menu-manager' )             => 'yes',
							__( 'Do not show images', 'restaurant-menu-manager' )      => 'no',
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Search', 'restaurant-menu-manager' ),
						'param_name' => 'search',
						'value'      => array_merge( array( __( 'Default (from settings)', 'restaurant-menu-manager' ) => '' ), $yes_no ),
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Filters (diet, allergens)', 'restaurant-menu-manager' ),
						'param_name' => 'filters',
						'value'      => $yes_no,
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Category menu', 'restaurant-menu-manager' ),
						'param_name' => 'nav',
						'value'      => $yes_no,
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Ordering (where it is on)', 'restaurant-menu-manager' ),
						'param_name' => 'order',
						'value'      => $yes_no,
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Print / PDF link', 'restaurant-menu-manager' ),
						'param_name' => 'print',
						'value'      => array_reverse( $yes_no, true ), // Off unless chosen.
						'group'      => $group,
					),
				),
			)
		);
	}
}
