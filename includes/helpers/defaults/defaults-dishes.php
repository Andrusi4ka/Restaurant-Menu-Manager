<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: the dish cards (grid, list, their box) (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_dishes() {
	return array(
		// Dish cards as a grid (Settings → Appearance → Dish cards); empty: as now.
		'grid_cols'         => array( 'd' => '', 't' => '', 'm' => '' ), // '' / 'auto' = auto (cards at least 250 px); the tablet's and phone's '' = the larger screen's.
		'grid_gap'          => array( 'd' => '', 't' => '', 'm' => '' ),
		'grid_ratio_w'      => array( 'd' => '', 't' => '', 'm' => '' ), // The pictures' width : height on each screen; empty: 190 px high (the tablet's and phone's: the larger screen's).
		'grid_ratio_h'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'grid_price'        => 'name', // name: under the name | image: on the picture.
		'grid_style'        => 'classic', // Only classic now (cmm_grid_styles(); overlay, minimal and horizontal from before: cmm_grid_migrate()).
		// The preset of the grid's cards (cmm_dish_presets()): the numbers and choices left as Default take its.
		'dish_preset'       => 'classic',
		// The text under the photo or on it (grid_text below | photo); on it, the overlay: gradient (behind the text) |
		// flat (the whole photo, its colour in each state; '' = black 40 %, hover 50 %) | none. '' = Default: the preset's.
		'grid_text'         => '',
		'grid_shade'        => '',
		'grid_overlay'      => '',
		'grid_overlay_hover' => '',
		'grid_plus'         => 0, // A round “+” on the photo instead of “Add” under the text.
		'grid_lift'         => 0, // The card rises a little under the mouse.
		// Dish cards as a list.
		'list_style'        => 'cards', // cards | lines | menu (name …… price) | compact; see cmm_list_styles().
		'list_cols'         => array( 'd' => '', 't' => '', 'm' => '' ), // Columns of the list ('' = cmm_list_cols_look(): 2, a phone 1).
		'list_divider'      => 0,  // A line between the columns of the list.
		'list_divider_color' => '', // '' = the line colour.
		// The dots between the name and the price (Restaurant menu, price on the right): '' = the line colour, 2px, dotted.
		'list_leader'       => array( 'd' => '', 't' => '', 'm' => '' ), // The dots between the name and the price, each screen ('' everywhere: not chosen, cmm_list_leader()).
		'list_leader_color' => '',
		'list_leader_width' => '',
		'list_leader_style' => '', // '' (dotted) | dashed | solid.
		'list_leader_pos'   => '', // '' (at the bottom of the text) | middle | top.
		'list_plus'         => 0, // A round “+” on the photo instead of “Add” under the text.
		'list_lift'         => 0, // The card rises a little under the mouse.
		'list_img'          => array( 'd' => '', 't' => '', 'm' => '' ), // Picture size, px ('' = 120, phone 84).
		'dish_img_radius'   => array( 'd' => '', 't' => '', 'm' => '' ), // The photo's corners, px, each screen ('' = Default: the preset's, cmm_dish_img_radius_look()).
		'list_img_pos'      => '', // left | right; '' = Default: the list preset's (cmm_list_presets()).
		'list_price'        => '', // right | name: under the name; '' = Default: the preset's.
		'list_gap'          => array( 'd' => '', 't' => '', 'm' => '' ),
		// Both: the card's box on each screen, its colours and shadow normal / hover (empty: as now).
		'dish_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dish_margin_link'   => 1,
		'dish_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dish_border_link'   => 1,
		'dish_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dish_padding_link'  => 1,
		'dish_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dish_radius_link'   => 1,
		'dish_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'dish_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'dish_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		'dish_box'          => '', // The switch of the Style of the dish card (the box, the colours, the shadow): '' (not chosen: on when set, cmm_dish_box_on()), 1, 0.
		'dish_border_style'  => '',
		'dish_bg'            => '',
		'dish_bcolor'        => '',
		'dish_bg_hover'      => '',
		'dish_bcolor_hover'  => '',
		'dish_shadow'               => 0,
		'dish_shadow_x'             => 0,
		'dish_shadow_y'             => 4,
		'dish_shadow_blur'          => 14,
		'dish_shadow_spread'        => 0,
		'dish_shadow_color'         => 'rgba(0,0,0,0.08)',
		'dish_shadow_mode_hover'    => '',
		'dish_shadow_x_hover'       => '',
		'dish_shadow_y_hover'       => '',
		'dish_shadow_blur_hover'    => '',
		'dish_shadow_spread_hover'  => '',
		'dish_shadow_color_hover'   => '',
		'dish_shadow_mode_active'   => '', // Not shown; cmm_shadow_css() reads it.
		'dish_shadow_x_active'      => '',
		'dish_shadow_y_active'      => '',
		'dish_shadow_blur_active'   => '',
		'dish_shadow_spread_active' => '',
		'dish_shadow_color_active'  => '',
	);
}

/**
 * Default settings: what the dish cards show, their description, long categories (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_dish_content() {
	return array(
		// What the dish cards show (the dish window shows everything).
		'show_desc'         => 1,
		'show_ingr'         => 1,
		'show_allergens'    => 1,
		'show_diets'        => 1, // The diets of the dishes (Vegetarian, Vegan …) on the cards.
		'show_add'          => 1, // The “Add” button (only in menus taking orders).
		'show_prices'       => 1,
		// Dish description in the card: lines shown (0 = all), click on a dish: 'expand' | 'modal'.
		'desc_lines'        => 3,
		'dish_click'        => 'expand',
		// Long categories: only the first dishes, a “Show all” button for the rest (off: all shown).
		'more_on'           => 0,
		'more_count'        => array( 'd' => '8', 't' => '', 'm' => '' ), // Each screen; tablet, phone '' = as the larger one.
	);
}
