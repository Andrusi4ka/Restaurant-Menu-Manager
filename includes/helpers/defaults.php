<?php
/**
 * The default settings.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/defaults/defaults-basics.php';
require_once __DIR__ . '/defaults/defaults-dishes.php';
require_once __DIR__ . '/defaults/defaults-complex.php';
require_once __DIR__ . '/defaults/defaults-dish-window.php';
require_once __DIR__ . '/defaults/defaults-menus.php';
require_once __DIR__ . '/defaults/defaults-categories.php';
require_once __DIR__ . '/defaults/defaults-search-cart.php';

/**
 * Default plugin settings (built once per request: cmm_settings() runs for
 * every dish on a page).
 *
 * The keys depend on filters (cmm_type_elements …) a theme may add, so a
 * list built before the theme was set up is built again once after it.
 */
function cmm_default_settings() {
	static $cache = null;
	static $after_theme = false;
	$theme_ready = (bool) did_action( 'after_setup_theme' );
	if ( null === $cache || ( $theme_ready && ! $after_theme ) ) {
		$cache       = cmm_build_default_settings();
		$after_theme = $theme_ready;
	}
	return $cache;
}

/**
 * The default settings, built (see cmm_default_settings()).
 *
 * @return array
 */
function cmm_build_default_settings() {
	// Each part in its own file (defaults/).
	$d = array_merge(
		cmm_defaults_basics(),
		cmm_defaults_dishes(),
		cmm_defaults_complex(),
		cmm_defaults_dish_window(),
		cmm_defaults_dish_content(),
		cmm_defaults_menus(),
		cmm_defaults_categories(),
		cmm_defaults_search_cart(),
	) + cmm_type_defaults();
	// Features (Settings → General → Features): all on.
	foreach ( array_keys( cmm_features() ) as $k ) {
		$d[ 'feat_' . $k ] = 1;
	}
	// “Add” on the dish cards: a button or a text link with an arrow; its own texts ('' = “Add” / “Added”).
	$d['add_view']       = 'button';
	$d['add_text']       = '';
	$d['add_added_text'] = '';
	$d['add_added_color'] = ''; // The text of “✓ Added” ('' = the main colour on the button, green on the link).
	// … and in the dish window ('' = as on the dish cards).
	$d['dm_add_text']       = '';
	$d['dm_add_added_text'] = '';
	// The buttons (Settings → Appearance → Basics → Buttons): all empty = as the design.
	$d += cmm_button_defaults();
	// A complex menu's dishes: their own Block (Complex menu → Style of the dish cards → Block), the same settings as
	// the dish cards' (dish_…); nothing set: as the dish cards (cmm_fx_dish_settings()).
	foreach ( $d as $k => $v ) {
		if ( preg_match( '/^dish_(margin|border|padding|radius|bg|bcolor|shadow)/', $k ) ) {
			$d[ 'fxd_' . substr( $k, 5 ) ] = $v;
		}
	}
	$d['fxd_box'] = '';
	// Required fields: none.
	foreach ( cmm_required_keys() as $k ) {
		$d[ 'req_' . $k ] = 0;
	}
	// The category buttons' own look (chips_…) and the filter buttons' (filt_…): the same settings as the menu tabs'.
	foreach ( $d as $k => $v ) {
		if ( 0 === strpos( $k, 'tabs_' ) ) {
			$d[ 'chips_' . substr( $k, 5 ) ] = $v;
			$d[ 'filt_' . substr( $k, 5 ) ]  = $v;
		}
	}
	// The category buttons as pictures (cats_…): their own settings, the same as the menu pictures'
	// (cmm_picture_keys(); cmm_cats_view() reads them as menus_…).
	foreach ( $d as $k => $v ) {
		if ( cmm_is_picture_key( $k ) ) {
			$d[ 'cats_' . substr( $k, 6 ) ] = $v;
		}
	}
	// The ornament over the menu's name (Appearance → Menu → Name): the same settings as the categories'.
	foreach ( $d as $k => $v ) {
		if ( 0 === strpos( $k, 'cattitle_orn' ) ) {
			$d[ 'menutitle' . substr( $k, 8 ) ] = $v;
		}
	}
	// A complex menu shown as a category (Appearance → Complex menu → As a category): the picture,
	// name, description and block of the categories, its own (fxcatimg_…, fxcattitle_…, fxcatdesc_…, fxcatbox_…).
	foreach ( cmm_catlook_keys( $d ) as $k ) {
		$d[ 'fx' . $k ] = $d[ $k ];
	}
	$d['fxcatbox_box'] = ''; // Its Style switch: '' on when something of its own is set (cmm_fxstyle_on()).
	// Its look by default (a sheet: the picture over its edge, the name centred with a diamond over it, the price at the
	// bottom); its numbers: cmm_fxcat_look() (greyed, used where empty).
	foreach ( array( 'fxcatimg_align', 'fxcattitle_align', 'fxcatdesc_text' ) as $k ) {
		$d[ $k ] = array( 'd' => 'center', 't' => '', 'm' => '' );
	}
	$d['fxcattitle_orn_on']    = 1;
	$d['fxcattitle_ornament'] = 'diamond';
	$d['fxcatbox_inner_on']    = 1;
	$d['fxcatbox_shadow']      = 1;
	$d['type_fxcat_font']      = 'heading';
	$d['type_fxcat_weight']    = array( 'd' => '400', 't' => '', 'm' => '' );
	return $d;
}
