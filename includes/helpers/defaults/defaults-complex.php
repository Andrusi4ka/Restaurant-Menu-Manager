<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: complex menus (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_complex() {
	return array(
		// Complex menus (fixed price; Settings → Appearance → Complex menu). Empty: as now.
		'fx_preset'         => 'classic', // How a complex menu looks (Complex menu → Presets): as the menus' (cmm_menu_presets()).
		'fx_side'           => 'left',    // Photo at the side: the photo's column, left | right (cmm_fx_side()).
		'fx_place'          => array( 'd' => 'bottom', 't' => '', 'm' => '' ), // The price and “Add the menu” on each screen: top | bottom (in the sheet) | sticky (at the bottom of the screen); empty: as the larger screen.
		'fx_show_images'    => 1,
		'fx_show_desc'      => 1,
		'fx_show_ingr'      => 1,
		'fx_show_allergens' => 1,
		'fx_show_diets'     => 1, // The diets of the dishes (Vegetarian, Vegan …).
		'fx_show_min'       => 1, // “minimum N persons”.
		'fx_persons'        => 1, // − N + by “Add the menu”.
		// The photos of its dishes (Content of the dishes → Photo), each empty: as the dish cards'.
		'fx_img_pos'        => '', // '' | left | right (a list).
		'fx_img'            => array( 'd' => '', 't' => '', 'm' => '' ), // Picture size, px (a list).
		'fx_img_radius'     => array( 'd' => '', 't' => '', 'm' => '' ), // Its corners, px.
		'fx_ratio_w'        => array( 'd' => '', 't' => '', 'm' => '' ), // width : height (a grid).
		'fx_ratio_h'        => array( 'd' => '', 't' => '', 'm' => '' ),
		'fx_align'          => array( 'd' => '', 't' => '', 'm' => '' ), // The price block on each screen: '' (as the design; a tablet / phone: as the larger screen) | default | left | center | right.
		'fx_btn_text'       => '', // “Add the menu”: its own text ('' the plugin's).
		'fx_btn_width'      => array( 'd' => '', 't' => '', 'm' => '' ), // On each screen: '' (as its text; a tablet / phone: as the larger screen) | auto | full (cmm_dev_width_values()).
		'fx_desc_lines'     => '', // Its dishes' description: '' (as the dish cards) | 0 (whole) | 2 … 6 lines.
		'fx_icon_cards'     => '', // Their diets and allergens: '' (as the dish cards) | text | both | icon.
		'fx_btn_style'      => '', // '' (the main button) | outline (the second one; Basics → Buttons).
		// “Choose” on the dishes of a menu put together by the customer (Content of the dishes → Button).
		'fx_pick_text'      => '', // Its text ('' the plugin's).
		'fx_pick_on_text'   => '', // Chosen ('' the plugin's).
		'fx_pick_style'     => 'secondary', // '' (a small round one) | primary | secondary (Basics → Buttons; as the dish cards' button).
		'fx_pick_full'      => array( 'd' => '', 't' => '', 'm' => '' ), // Its width on each screen, as fx_btn_width: '' | auto | full (as wide as the card).
		'fx_pick_plus'      => 0, // A round “+” on the photo instead (as the dish cards' grid_plus / list_plus).
		'fx_margin'         => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'fx_margin_link'    => 1,
		'fx_border'         => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'fx_border_link'    => 1,
		'fx_padding'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'fx_padding_link'   => 1,
		'fx_radius'         => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'fx_radius_link'    => 1,
		'fx_margin_unit'    => array( 'px', 'px', 'px', 'px' ),
		'fx_padding_unit'   => array( 'px', 'px', 'px', 'px' ),
		'fx_radius_unit'    => array( 'px', 'px', 'px', 'px' ),
		'fx_border_style'   => '',
		'fx_box'            => '', // The switch of its box: '' (not chosen: on when something is set, cmm_box_on()), 1, 0.
		'fx_bg'             => '',
		'fx_bcolor'         => '',
		'fx_shadow'               => 0,
		'fx_shadow_x'             => 0,
		'fx_shadow_y'             => 8,
		'fx_shadow_blur'          => 24,
		'fx_shadow_spread'        => 0,
		'fx_shadow_color'         => 'rgba(0,0,0,0.1)',
		'fx_shadow_mode_hover'    => '',
		'fx_shadow_mode_active'   => '',
		'fx_shadow_x_hover'       => '',
		'fx_shadow_y_hover'       => '',
		'fx_shadow_blur_hover'    => '',
		'fx_shadow_spread_hover'  => '',
		'fx_shadow_color_hover'   => '',
		'fx_shadow_x_active'      => '',
		'fx_shadow_y_active'      => '',
		'fx_shadow_blur_active'   => '',
		'fx_shadow_spread_active' => '',
		'fx_shadow_color_active'  => '',
	);
}
