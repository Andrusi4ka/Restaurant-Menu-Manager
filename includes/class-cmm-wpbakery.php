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
		$menus = array( __( 'All menus shown on the website', 'wp-catalog-commerce' ) => '' );
		foreach ( CMM_DB::menus() as $m ) {
			$menus[ $m['name'] ] = (string) $m['id'];
		}
		$yes_no = array(
			__( 'Show', 'wp-catalog-commerce' ) => 'yes',
			__( 'Hide', 'wp-catalog-commerce' ) => 'no',
		);
		$group = __( 'More options', 'wp-catalog-commerce' );

		vc_map(
			array(
				'name'        => __( 'Menu Manager', 'wp-catalog-commerce' ),
				'base'        => 'catalog_commerce',
				'description' => __( 'Your menus with dishes and prices', 'wp-catalog-commerce' ),
				'category'    => __( 'Content', 'wp-catalog-commerce' ),
				'icon'        => CMM_URL . 'assets/wpbakery-icon.svg',
				'params'      => array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Menu', 'wp-catalog-commerce' ),
						'param_name'  => 'id',
						'value'       => $menus,
						'description' => __( 'With “All menus”, the café owner decides which menus are shown (“Show on the website” in each menu).', 'wp-catalog-commerce' ),
						'admin_label' => true,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Layout', 'wp-catalog-commerce' ),
						'param_name' => 'layout',
						'value'      => array(
							__( 'Default (from settings)', 'wp-catalog-commerce' ) => '',
							__( 'List', 'wp-catalog-commerce' )                    => 'list',
							__( 'Cards with images', 'wp-catalog-commerce' )       => 'grid',
							__( 'Compact', 'wp-catalog-commerce' )                 => 'compact',
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Images', 'wp-catalog-commerce' ),
						'param_name' => 'images',
						'value'      => array(
							__( 'Default (from settings)', 'wp-catalog-commerce' ) => '',
							__( 'Show images', 'wp-catalog-commerce' )             => 'yes',
							__( 'Do not show images', 'wp-catalog-commerce' )      => 'no',
						),
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Search', 'wp-catalog-commerce' ),
						'param_name' => 'search',
						'value'      => array_merge( array( __( 'Default (from settings)', 'wp-catalog-commerce' ) => '' ), $yes_no ),
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Filters (diet, allergens)', 'wp-catalog-commerce' ),
						'param_name' => 'filters',
						'value'      => $yes_no,
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Category menu', 'wp-catalog-commerce' ),
						'param_name' => 'nav',
						'value'      => $yes_no,
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Ordering (where it is on)', 'wp-catalog-commerce' ),
						'param_name' => 'order',
						'value'      => $yes_no,
						'group'      => $group,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Print / PDF link', 'wp-catalog-commerce' ),
						'param_name' => 'print',
						'value'      => array_reverse( $yes_no, true ), // Off unless chosen.
						'group'      => $group,
					),
				),
			)
		);
	}
}
