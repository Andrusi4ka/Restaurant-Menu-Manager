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
