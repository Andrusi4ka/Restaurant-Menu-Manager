<?php
/**
 * Shared helpers: the parts of the dishes and menus in use, the required
 * fields, the shortcodes.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The shortcodes (CMM_Frontend), for the help under Settings → General:
 * tag => [ name, what it shows, menu ]. menu: 'optional' (without it: all
 * menus), 'required', 'fixed' (a complex menu only), 'dish' (id = a dish) or
 * '' (none). The parts on one page work together.
 *
 * @return array
 */
function cmm_shortcodes() {
	return array(
		'cmm_menu'       => array( __( 'Whole menu', 'restaurant-menu-manager' ), __( 'Name, search, categories, filters and dishes together. Without menu: all menus shown on the website.', 'restaurant-menu-manager' ), 'optional' ),
		'cmm_dishes'     => array( __( 'Dishes', 'restaurant-menu-manager' ), __( 'Only the dish cards. Without menu: all menus, chosen with [cmm_menus].', 'restaurant-menu-manager' ), 'optional' ),
		'cmm_categories' => array( __( 'Categories', 'restaurant-menu-manager' ), __( 'The category buttons of a menu.', 'restaurant-menu-manager' ), 'required' ),
		'cmm_menu_price' => array( __( 'Price', 'restaurant-menu-manager' ), __( 'A complex menu’s price and “Add the menu”.', 'restaurant-menu-manager' ), 'fixed' ),
		'cmm_search'     => array( __( 'Search', 'restaurant-menu-manager' ), __( 'The search field.', 'restaurant-menu-manager' ), '' ),
		'cmm_filters'    => array( __( 'Filters', 'restaurant-menu-manager' ), __( 'The diet buttons and the allergy filter.', 'restaurant-menu-manager' ), '' ),
		'cmm_menus'      => array( __( 'Choice of menu', 'restaurant-menu-manager' ), __( 'The menus to choose one, for [cmm_dishes] without menu. With menus="1,2": the cards of these menus only, a click goes down to the menu on the same page.', 'restaurant-menu-manager' ), '' ),
		'cmm_dish'       => array( __( 'One dish', 'restaurant-menu-manager' ), __( 'One dish card (id = the dish).', 'restaurant-menu-manager' ), 'dish' ),
		'cmm_menu_info'  => array( __( 'Of a menu', 'restaurant-menu-manager' ), __( 'The picture of a menu; show="name" or show="description": its name or description.', 'restaurant-menu-manager' ), 'required' ),
		'cmm_dish_info'  => array( __( 'Of a dish', 'restaurant-menu-manager' ), __( 'The photo of a dish; show="name", "description", "price", "add", "ingredients", "allergens" or "diets": that, as on its card. menu="…": the price and “Add” of that menu.', 'restaurant-menu-manager' ), 'dish' ),
		'cmm_category'   => array( __( 'One category', 'restaurant-menu-manager' ), __( 'The picture of a category (id = the category), as set under Appearance; show="name" or show="description": its name or description.', 'restaurant-menu-manager' ), 'category' ),
	);
}

/**
 * The options of the shortcodes, for the help: [ option, the shortcodes it
 * works in, what it does ].
 *
 * @return array
 */
function cmm_shortcode_options() {
	$cards = array( 'cmm_menu', 'cmm_dishes', 'cmm_dish' );
	$pick  = array( 'cmm_menu', 'cmm_dishes' );
	$all   = array( 'cmm_dishes', 'cmm_dish', 'cmm_search', 'cmm_categories', 'cmm_filters', 'cmm_menus', 'cmm_menu_price', 'cmm_menu' );
	return array(
		array( 'layout="grid"', $cards, __( 'Cards with images in a grid', 'restaurant-menu-manager' ) ),
		array( 'layout="list"', $cards, __( 'Classic list', 'restaurant-menu-manager' ) ),
		array( 'layout="compact"', $cards, __( 'Compact list without images', 'restaurant-menu-manager' ) ),
		array( 'images="no"', $cards, __( 'Hide images', 'restaurant-menu-manager' ) ),
		array( 'order="no"', array( 'cmm_menu', 'cmm_dishes', 'cmm_dish', 'cmm_menu_price' ), __( 'Show the menu without ordering', 'restaurant-menu-manager' ) ),
		array( 'category="5"', $pick, __( 'Only these categories (ids, comma-separated)', 'restaurant-menu-manager' ) ),
		array( 'dish="3,7"', $pick, __( 'Only these dishes (ids)', 'restaurant-menu-manager' ) ),
		array( 'limit="6"', $pick, __( 'At most this many dishes', 'restaurant-menu-manager' ) ),
		array( 'more="6"', $pick, __( 'Long categories: the first 6 dishes and a button for the rest (more="no": all dishes)', 'restaurant-menu-manager' ) ),
		array( 'price="no"', $pick, __( 'A complex menu without its price and “Add the menu” (show them with [cmm_menu_price])', 'restaurant-menu-manager' ) ),
		array( 'search="no" filters="no" nav="no"', array( 'cmm_menu' ), __( 'Hide search, filters or the category menu', 'restaurant-menu-manager' ) ),
		array( 'title="no"', array( 'cmm_menu' ), __( 'Hide the menu name', 'restaurant-menu-manager' ) ),
		array( 'heading="no"', $cards, __( 'Hide the names of the categories (e.g. your own heading next to the dishes)', 'restaurant-menu-manager' ) ),
		array( 'cat_image="no"', $cards, __( 'Hide the picture above each category (cat_image="yes": show it, while it is off in the settings)', 'restaurant-menu-manager' ) ),
		array( 'cat_desc="no"', $cards, __( 'Hide the description of each category (cat_desc="yes": show it, while it is off in the settings)', 'restaurant-menu-manager' ) ),
		array( 'show="name"', array( 'cmm_category', 'cmm_menu_info', 'cmm_dish_info' ), __( 'The name instead of the picture (show="description": the description)', 'restaurant-menu-manager' ) ),
		array( 'print="yes"', array( 'cmm_menu' ), __( 'Show a print/PDF link to customers', 'restaurant-menu-manager' ) ),
		array( 'menus="tabs"', array( 'cmm_menu' ), __( 'Several menus: choose a menu with tabs or with pictures', 'restaurant-menu-manager' ) . ' (menus="chips": ' . __( 'buttons with a picture', 'restaurant-menu-manager' ) . ', menus="images")' ),
		array( 'view="tabs"', array( 'cmm_menus' ), __( 'Tabs or pictures', 'restaurant-menu-manager' ) . ' (view="chips": ' . __( 'buttons with a picture', 'restaurant-menu-manager' ) . ', view="images")' ),
		array( 'layout="column"', array( 'cmm_categories' ), __( 'The buttons one under another (a sidebar)', 'restaurant-menu-manager' ) ),
		array( 'group="lunch"', $all, __( 'Two separate menus on one page: the parts of each get the same group', 'restaurant-menu-manager' ) ),
	);
}

/**
 * Features that can be turned off (Settings → General → Features), so their
 * fields are not in the way of those who don't need them: key => [ name,
 * group (dish | menu), what it is ]. Off: the fields are hidden in the
 * windows (their values kept), the website acts as if they were empty
 * (CMM_DB::site_view()); turned on again, everything is as it was.
 *
 * @return array
 */
function cmm_features() {
	return array(
		// The base fields of a dish and a menu (Settings → General → Dish fields / Menu fields).
		'description'    => array( __( 'Description', 'restaurant-menu-manager' ), 'dish', __( 'The text about the dish.', 'restaurant-menu-manager' ) ),
		'image'          => array( __( 'Photo', 'restaurant-menu-manager' ), 'dish', __( 'A picture of the dish.', 'restaurant-menu-manager' ) ),
		'ingredients'    => array( __( 'Ingredients', 'restaurant-menu-manager' ), 'dish', __( 'What the dish is made of.', 'restaurant-menu-manager' ) ),
		'diets'          => array( __( 'Diets', 'restaurant-menu-manager' ), 'dish', __( 'Vegetarian, vegan, gluten-free, lactose-free – and their filter buttons.', 'restaurant-menu-manager' ) ),
		'allergens'      => array( __( 'Allergens', 'restaurant-menu-manager' ), 'dish', __( 'The 14 allergens – and the allergy filter.', 'restaurant-menu-manager' ) ),
		'menu_desc'      => array( __( 'Short text', 'restaurant-menu-manager' ), 'menu', __( 'The text over the dishes of the menu.', 'restaurant-menu-manager' ) ),
		'menu_image'     => array( __( 'Picture', 'restaurant-menu-manager' ), 'menu', __( 'Shown when the menus are pictures or buttons with a picture on the website.', 'restaurant-menu-manager' ) ),
		// More.
		'price_from'     => array( __( 'Price “from”', 'restaurant-menu-manager' ), 'dish',__( 'The price is shown as “from 99 kr”.', 'restaurant-menu-manager' ) ),
		'min_qty'        => array( __( 'Minimum quantity', 'restaurant-menu-manager' ), 'dish', __( 'The least a customer can order of a dish.', 'restaurant-menu-manager' ) ),
		'price_groups'   => array( __( 'Price groups', 'restaurant-menu-manager' ), 'dish', __( 'Several dishes with one price, changed in one place.', 'restaurant-menu-manager' ) ),
		'dish_season'    => array( __( 'Season of a dish', 'restaurant-menu-manager' ), 'dish', __( 'A dish shown only in a period.', 'restaurant-menu-manager' ) ),
		'addons'         => array( __( 'Add-ons', 'restaurant-menu-manager' ), 'dish', __( 'Extras a customer can choose with a dish.', 'restaurant-menu-manager' ) ),
		'recommend'      => array( __( 'Recommendations', 'restaurant-menu-manager' ), 'dish', __( '“With this we suggest …” for dishes and categories.', 'restaurant-menu-manager' ) ),
		'price_schedule' => array( __( 'Planned prices and price history', 'restaurant-menu-manager' ), 'dish', __( 'A new price from a date, and the earlier prices.', 'restaurant-menu-manager' ) ),
		// Only the dish window: the dishes are put in menus in the menu window too; nothing changes on the website.
		'dish_menus'     => array( __( 'Menus in the dish window', 'restaurant-menu-manager' ), 'dish', __( 'Choose the menus of a dish in its window (it can always be done in the menu window).', 'restaurant-menu-manager' ) ),
		'menu_nested'    => array( __( 'Menus inside menus', 'restaurant-menu-manager' ), 'menu', __( 'A menu shown inside another menu.', 'restaurant-menu-manager' ) ),
		'menu_complex'   => array( __( 'Complex menus', 'restaurant-menu-manager' ), 'menu', __( 'A set of dishes for a price per person.', 'restaurant-menu-manager' ) ),
		'menu_season'    => array( __( 'Season of a menu', 'restaurant-menu-manager' ), 'menu', __( 'A menu shown only in a period.', 'restaurant-menu-manager' ) ),
	);
}

/**
 * Whether a feature of cmm_features() is on.
 *
 * @param string $key Key.
 * @return bool
 */
function cmm_feature( $key ) {
	$s = cmm_settings();
	return ! isset( $s[ 'feat_' . $key ] ) || ! empty( $s[ 'feat_' . $key ] );
}

/**
 * The rows of Settings → General → Dish fields / Menu fields, in order: the
 * features of cmm_features() and the fields that are always there.
 *
 * Each row: key, name, what it is, section (base | more), show (lock = always,
 * feat = a switch: feat_<key>), req (lock = always, opt = can be made required:
 * req_<key>, '' = no), note (a warning, or '').
 *
 * @param string $group dish | menu.
 * @return array
 */
function cmm_field_table( $group ) {
	$f    = cmm_features();
	$rows = array();
	$add  = static function ( $key, $section, $req, $name = '', $what = '', $note = '' ) use ( $f, &$rows ) {
		$feat   = isset( $f[ $key ] );
		$rows[] = array(
			'key'     => $key,
			'name'    => $feat ? $f[ $key ][0] : $name,
			'what'    => $feat ? $f[ $key ][2] : $what,
			'section' => $section,
			'show'    => $feat ? 'feat' : 'lock',
			'req'     => $req,
			'note'    => $note,
		);
	};
	if ( 'menu' === $group ) {
		$add( 'menu_name', 'base', 'lock', __( 'Name', 'restaurant-menu-manager' ), __( 'The name of the menu.', 'restaurant-menu-manager' ) );
		$add( 'menu_desc', 'base', 'opt' );
		$add( 'menu_image', 'base', 'opt' );
		$add( 'menu_dishes', 'base', 'opt', __( 'Dishes', 'restaurant-menu-manager' ), __( 'Required: at least one dish in the menu.', 'restaurant-menu-manager' ) );
		$add( 'menu_nested', 'more', '' );
		$add( 'menu_complex', 'more', 'opt', '', '', __( 'Required: a complex menu needs its price per person.', 'restaurant-menu-manager' ) );
		$add( 'menu_season', 'more', '' );
		return $rows;
	}
	$add( 'name', 'base', 'lock', __( 'Name', 'restaurant-menu-manager' ), __( 'The name of the dish.', 'restaurant-menu-manager' ) );
	$add( 'category', 'base', 'opt', __( 'Category', 'restaurant-menu-manager' ), __( 'Where the dish is in the menu.', 'restaurant-menu-manager' ) );
	$add( 'price', 'base', 'opt', __( 'Price', 'restaurant-menu-manager' ), __( 'Required: not for “price on request” or a price group.', 'restaurant-menu-manager' ) );
	$add( 'description', 'base', 'opt' );
	$add( 'image', 'base', 'opt' );
	$add( 'ingredients', 'base', 'opt' );
	$add( 'diets', 'base', '' );
	$add( 'allergens', 'base', '', '', '', __( 'In Norway guests must be told about allergens in food. Turn this off only if you tell them in another way.', 'restaurant-menu-manager' ) );
	$add( 'price_from', 'more', '' );
	$add( 'min_qty', 'more', 'opt' );
	$add( 'price_groups', 'more', '' );
	$add( 'dish_season', 'more', '' );
	$add( 'addons', 'more', '' );
	$add( 'recommend', 'more', '' );
	$add( 'dish_menus', 'more', 'opt', '', '', __( 'Required: at least one menu.', 'restaurant-menu-manager' ) );
	$add( 'price_schedule', 'more', '' );
	return $rows;
}

/**
 * The fields that can be made required (req_<key>).
 *
 * @return string[]
 */
function cmm_required_keys() {
	$out = array();
	foreach ( array( 'dish', 'menu' ) as $g ) {
		foreach ( cmm_field_table( $g ) as $r ) {
			if ( 'opt' === $r['req'] ) {
				$out[] = $r['key'];
			}
		}
	}
	return $out;
}

/**
 * Whether a field must be filled in (its feature on, if it has one).
 *
 * @param string $key Key of cmm_required_keys().
 * @return bool
 */
function cmm_required( $key ) {
	$s = cmm_settings();
	if ( empty( $s[ 'req_' . $key ] ) ) {
		return false;
	}
	$f = cmm_features();
	return ! isset( $f[ $key ] ) || cmm_feature( $key );
}

/**
 * Required fields left empty in what the dish or menu window sends
 * (Settings → General → Dish fields / Menu fields).
 *
 * @param string $kind dish | menu.
 * @param array  $p    The data of the window.
 * @return string[] The names of the empty fields.
 */
function cmm_missing_fields( $kind, $p ) {
	$empty = static function ( $k ) use ( $p ) {
		return ! isset( $p[ $k ] ) || '' === trim( wp_strip_all_tags( is_scalar( $p[ $k ] ) ? (string) $p[ $k ] : '' ) );
	};
	$names = array();
	foreach ( cmm_field_table( $kind ) as $r ) {
		$names[ $r['key'] ] = $r['name'];
	}
	$names['menu_complex'] = __( 'Price per person', 'restaurant-menu-manager' ); // What is empty there.
	$miss = array();
	$need = static function ( $key, $is_empty ) use ( &$miss, $names ) {
		if ( $is_empty && cmm_required( $key ) ) {
			$miss[] = $names[ $key ];
		}
	};
	if ( 'menu' === $kind ) {
		$need( 'menu_desc', $empty( 'description' ) );
		$need( 'menu_image', empty( $p['image_id'] ) );
		$need( 'menu_dishes', empty( $p['items'] ) || ! is_array( $p['items'] ) );
		$need( 'menu_complex', isset( $p['menu_type'] ) && 'fixed' === $p['menu_type'] && $empty( 'fixed_price' ) && ! CMM_DB::sanitize_choice( isset( $p['choice'] ) ? $p['choice'] : array() ) );
		return $miss;
	}
	$group = cmm_feature( 'price_groups' ) && ! empty( $p['price_group_id'] );
	$need( 'category', empty( $p['category_id'] ) && CMM_DB::categories() );
	$need( 'price', $empty( 'price' ) && ! $group && ( ! isset( $p['price_unit'] ) || 'request' !== $p['price_unit'] ) );
	$need( 'description', $empty( 'description' ) );
	$need( 'image', empty( $p['image_id'] ) );
	$need( 'ingredients', $empty( 'ingredients' ) );
	$need( 'min_qty', $empty( 'min_qty' ) );
	$need( 'dish_menus', empty( $p['menu_ids'] ) && CMM_DB::menus() );
	return $miss;
}
