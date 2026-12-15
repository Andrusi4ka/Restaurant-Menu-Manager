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
		add_action( 'vc_before_init', array( __CLASS__, 'register_elements' ) );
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
					// The elements' show="…" (a list): what of it is shown.
					'category'    => __( 'Category', 'restaurant-menu-manager' ),
					'complex'     => __( 'Complex menu', 'restaurant-menu-manager' ),
					'menuParts'   => __( 'Menu', 'restaurant-menu-manager' ),
					'parts'       => array(
						'image'       => __( 'Photo', 'restaurant-menu-manager' ),
						'name'        => __( 'Name', 'restaurant-menu-manager' ),
						'description' => __( 'Description', 'restaurant-menu-manager' ),
						'search'      => __( 'Search', 'restaurant-menu-manager' ),
						'catnav'      => __( 'Choice of category', 'restaurant-menu-manager' ),
						'filters'     => __( 'Filters', 'restaurant-menu-manager' ),
						'dishes'      => __( 'Dishes', 'restaurant-menu-manager' ),
						'price'       => __( 'Price and ordering', 'restaurant-menu-manager' ),
					),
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
				'deprecated'  => '7.0', // The elements of the tab Restaurant menu instead (register_elements()); on the pages it stays editable.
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

	/**
	 * The elements of the tab “Restaurant menu” in the window Add element (with the theme's, e.g. WoodMart's): each a
	 * shortcode of the plugin, what it shows chosen in its fields – so a page saves the same shortcode as one
	 * written by hand (the shortcodes keep working without WPBakery).
	 */
	public static function register_elements() {
		if ( ! function_exists( 'vc_map' ) ) {
			return;
		}
		foreach ( self::elements() as $element ) {
			vc_map( $element );
		}
	}

	/**
	 * The elements: Choice of menu, Menu, Search, Choice of category, Category, Filters, Complex menu.
	 *
	 * @return array[] vc_map() of each.
	 */
	public static function elements() {
		$tab    = __( 'Restaurant menu', 'restaurant-menu-manager' );
		$icon   = CMM_URL . 'assets/wpbakery-icon.svg';
		$menus  = array();
		$fixed  = array();
		foreach ( CMM_DB::menus() as $m ) {
			$label = $m['name'] . ( 'published' === $m['status'] ? '' : ' (' . __( 'not shown on the website', 'restaurant-menu-manager' ) . ')' );
			if ( isset( $menus[ $label ] ) || isset( $fixed[ $label ] ) ) {
				$label .= ' (#' . $m['id'] . ')'; // Two of the same name: told apart.
			}
			if ( 'fixed' === $m['menu_type'] ) {
				$fixed[ $label ] = (string) $m['id'];
			} else {
				$menus[ $label ] = (string) $m['id'];
			}
		}
		$cats = array();
		foreach ( CMM_DB::category_tree() as $c ) {
			$label = ( ! empty( $c['parent_id'] ) ? '— ' : '' ) . $c['name'];
			$cats[ isset( $cats[ $label ] ) ? $label . ' (#' . $c['id'] . ')' : $label ] = (string) $c['id']; // Two of the same name: told apart.
		}
		$pick = __( '— choose —', 'restaurant-menu-manager' );
		$cls  = array(
			'type'        => 'textfield',
			'heading'     => __( 'CSS class', 'restaurant-menu-manager' ),
			'param_name'  => 'el_class',
			'description' => __( 'Its own class for your CSS (several: with a space between).', 'restaurant-menu-manager' ),
		);
		$order = array(
			'type'       => 'checkbox',
			'heading'    => __( 'Ordering', 'restaurant-menu-manager' ),
			'param_name' => 'order',
			'value'      => array( __( 'Without ordering (no “Add”)', 'restaurant-menu-manager' ) => 'no' ),
		);
		$base  = static function ( $name, $shortcode, $desc, $params ) use ( $tab, $icon, $cls ) {
			$params[] = $cls;
			return array(
				'name'        => $name,
				'base'        => $shortcode,
				'description' => $desc,
				'category'    => $tab,
				'icon'        => $icon,
				'params'      => $params,
			);
		};
		return array(
			$base(
				__( 'Choice of menu', 'restaurant-menu-manager' ),
				'cmm_menus',
				__( 'Tabs or pictures to choose a menu', 'restaurant-menu-manager' ),
				array(
					array(
						'type'        => 'checkbox',
						'heading'     => __( 'Menus', 'restaurant-menu-manager' ),
						'param_name'  => 'menus',
						'value'       => $menus + $fixed,
						'description' => __( 'None chosen: all the menus shown on the website, the dishes of the one chosen below it. Chosen: these, a click goes down to the menu on the page.', 'restaurant-menu-manager' ),
						'admin_label' => true,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Look', 'restaurant-menu-manager' ),
						'param_name' => 'view',
						'value'      => array(
							__( 'As in the settings', 'restaurant-menu-manager' ) => '',
							__( 'Tabs', 'restaurant-menu-manager' )               => 'tabs',
							__( 'Images', 'restaurant-menu-manager' )             => 'images',
						),
					),
				)
			),
			$base(
				__( 'Menu', 'restaurant-menu-manager' ),
				'cmm_menu',
				__( 'A menu, all of it or some of its parts', 'restaurant-menu-manager' ),
				array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Menu', 'restaurant-menu-manager' ),
						'param_name'  => 'id',
						'value'       => array( __( 'All', 'restaurant-menu-manager' ) => '' ) + $menus,
						'description' => __( 'All: every menu shown on the website, one under the other.', 'restaurant-menu-manager' ),
						'admin_label' => true,
					),
					array(
						'type'        => 'checkbox',
						'heading'     => __( 'Show', 'restaurant-menu-manager' ),
						'param_name'  => 'show',
						'value'       => array(
							__( 'Photo', 'restaurant-menu-manager' )              => 'image',
							__( 'Name', 'restaurant-menu-manager' )               => 'name',
							__( 'Description', 'restaurant-menu-manager' )        => 'description',
							__( 'Search', 'restaurant-menu-manager' )             => 'search',
							__( 'Choice of category', 'restaurant-menu-manager' ) => 'catnav',
							__( 'Filters', 'restaurant-menu-manager' )            => 'filters',
							__( 'Dishes', 'restaurant-menu-manager' )             => 'dishes',
						),
						'std'         => 'image,name,description,search,catnav,filters,dishes', // WPBakery before 9.2.
						'settings'    => array( 'default' => 'image,name,description,search,catnav,filters,dishes' ), // WPBakery 9.2+: 'std' alone is deprecated.
						'description' => __( 'All: the whole menu. Without the dishes: the parts chosen one under the other.', 'restaurant-menu-manager' ),
						'admin_label' => true,
					),
					$order,
				)
			),
			$base( __( 'Search', 'restaurant-menu-manager' ), 'cmm_search', __( 'The search field', 'restaurant-menu-manager' ), array() ),
			$base(
				__( 'Choice of category', 'restaurant-menu-manager' ),
				'cmm_categories',
				__( 'The category tabs of a menu', 'restaurant-menu-manager' ),
				array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Menu', 'restaurant-menu-manager' ),
						'param_name'  => 'menu',
						'value'       => array( $pick => '' ) + $menus,
						'admin_label' => true,
					),
					array(
						'type'       => 'dropdown',
						'heading'    => __( 'Arrangement', 'restaurant-menu-manager' ),
						'param_name' => 'layout',
						'value'      => array(
							__( 'In a row', 'restaurant-menu-manager' )                     => '',
							__( 'One under another (a sidebar)', 'restaurant-menu-manager' ) => 'column',
						),
					),
				)
			),
			$base(
				__( 'Categories', 'restaurant-menu-manager' ),
				'cmm_category',
				__( 'A category: its photo, name, description, dishes', 'restaurant-menu-manager' ),
				array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Category', 'restaurant-menu-manager' ),
						'param_name'  => 'id',
						'value'       => array( $pick => '' ) + $cats,
						'admin_label' => true,
					),
					array(
						'type'        => 'checkbox',
						'heading'     => __( 'Show', 'restaurant-menu-manager' ),
						'param_name'  => 'show',
						'value'       => array(
							__( 'Photo', 'restaurant-menu-manager' )       => 'image',
							__( 'Name', 'restaurant-menu-manager' )        => 'name',
							__( 'Description', 'restaurant-menu-manager' ) => 'description',
							__( 'Dishes', 'restaurant-menu-manager' )      => 'dishes',
						),
						'std'         => 'image,name,description,dishes', // WPBakery before 9.2.
						'settings'    => array( 'default' => 'image,name,description,dishes' ), // WPBakery 9.2+: 'std' alone is deprecated.
						'admin_label' => true,
					),
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Menu', 'restaurant-menu-manager' ),
						'param_name'  => 'menu',
						'value'       => array( $pick => '' ) + $menus,
						'description' => __( 'For the dishes: whose dishes and prices of this category.', 'restaurant-menu-manager' ),
						'dependency'  => array(
							'element' => 'show',
							'value'   => array( 'dishes' ),
						),
						'admin_label' => true,
					),
					$order + array(
						'dependency' => array(
							'element' => 'show',
							'value'   => array( 'dishes' ),
						),
					),
				)
			),
			$base( __( 'Filters', 'restaurant-menu-manager' ), 'cmm_filters', __( 'The diet buttons and the allergy filter', 'restaurant-menu-manager' ), array() ),
			$base(
				__( 'Complex menu', 'restaurant-menu-manager' ),
				'cmm_complex',
				__( 'A menu ordered as a whole, for a price per person', 'restaurant-menu-manager' ),
				array(
					array(
						'type'        => 'dropdown',
						'heading'     => __( 'Complex menu', 'restaurant-menu-manager' ),
						'param_name'  => 'id',
						'value'       => array( $pick => '' ) + $fixed,
						'admin_label' => true,
					),
					array(
						'type'        => 'checkbox',
						'heading'     => __( 'Show', 'restaurant-menu-manager' ),
						'param_name'  => 'show',
						'value'       => array(
							__( 'Photo', 'restaurant-menu-manager' )              => 'image',
							__( 'Name', 'restaurant-menu-manager' )               => 'name',
							__( 'Description', 'restaurant-menu-manager' )        => 'description',
							__( 'Dishes', 'restaurant-menu-manager' )             => 'dishes',
							__( 'Price and ordering', 'restaurant-menu-manager' ) => 'price',
						),
						'std'         => 'image,name,description,dishes,price', // WPBakery before 9.2.
						'settings'    => array( 'default' => 'image,name,description,dishes,price' ), // WPBakery 9.2+: 'std' alone is deprecated.
						'admin_label' => true,
					),
					$order,
				)
			),
		);
	}
}
