<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: the dish window (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_dish_window() {
	return array(
		// The dish window (Settings → Appearance → Dish window; dish_click 'modal'). Empty: as now.
		'dm_layout'         => 'classic', // classic | side (photo on the left) | panel (from the right); see cmm_dm_layouts() ('text' from before: classic without the photo).
		'dm_phone'          => 'sheet',   // On a phone: sheet (from the bottom) | center (in the middle, a little space round it) | full (the whole screen).
		'dm_width'          => array( 'd' => '', 't' => '', 'm' => '' ), // px, each screen (the computer '': the layout's; a tablet / phone '': the larger screen's; one number from before: the computer's).
		// The photo's proportions, width : height on each screen (empty: the larger screen's; the computer: 4 : 3).
		'dm_ratio_w'        => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_ratio_h'        => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_margin'         => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dm_margin_link'    => 1,
		'dm_border'         => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dm_border_link'    => 1,
		'dm_padding'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dm_padding_link'   => 0,
		'dm_radius'         => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'dm_radius_link'    => 1,
		'dm_margin_unit'    => array( 'px', 'px', 'px', 'px' ),
		'dm_padding_unit'   => array( 'px', 'px', 'px', 'px' ),
		'dm_radius_unit'    => array( 'px', 'px', 'px', 'px' ),
		'dm_box'            => '', // The switch of margin, border, padding & radius: '' (not chosen: on when set, cmm_box_on()), 1, 0.
		'dm_border_style'   => '',
		'dm_show_images'    => array( 'd' => 1, 't' => 1, 'm' => 1 ), // Each screen (one value from before: every screen).
		'dm_show_prices'    => 1,
		'dm_show_desc'      => 1,
		'dm_show_ingr'      => 1,
		'dm_show_allergens' => 1,
		'dm_show_diets'     => 0, // The diets (Vegetarian, Vegan …): off as before (there was no setting).
		'dm_show_add'       => 1,
		'dm_qty'            => 1, // − 1 + by “Add” (not for dishes counted per person).
		'dm_arrows'         => 0, // ‹ › to the dish before / after: not for now (no setting).
		// The text in the window (Content of the window → Name, Price, Text): each screen ('' = as now; a tablet / phone: the larger screen's).
		'dm_name_font'      => '', // '' | main | heading.
		'dm_name_size'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_name_weight'    => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_name_transform' => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_name_style'     => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_name_line'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_name_color'     => '',
		'dm_price_font'     => '', // '' | main | heading.
		'dm_price_size'     => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_price_weight'   => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_price_transform' => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_price_style'    => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_price_line'     => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_price_color'    => '',
		'dm_text_font'      => '', // '' | main | heading.
		'dm_text_weight'    => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_text_transform' => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_text_style'     => array( 'd' => '', 't' => '', 'm' => '' ),
		'card_qty'          => 0, // − 1 + by “Add” on the dish cards (not for dishes counted per person).
		'cart_card_button'  => 0, // A “Cart” button on the dish cards, by “Add”.
		'card_cart_icon'    => 1, // The icon on it (the cart icon of the website).
		'card_btn_full'     => array( 'd' => '', 't' => '', 'm' => '' ), // “Add” as wide as the card (“Cart” a row of its own) on each screen: '' | auto | full (cmm_dev_width_values()).
		'dm_cart_icon'      => 1, // The icon on the “Cart” button of the window (the cart icon of the website).
		'dm_btn_full'       => array( 'd' => '', 't' => '', 'm' => '' ), // “Add” as wide as the window (“Cart” a row of its own) on each screen: '' | auto | full (cmm_dev_width_values()).
		'dm_leader'         => array( 'd' => 0, 't' => 0, 'm' => 0 ), // The dots between the name and the price, each screen.
		'dm_leader_style'   => '', // '' (dotted) | dashed | solid.
		'dm_leader_width'   => '', // px ('' = 2).
		'dm_leader_color'   => '',
		'dm_leader_pos'     => '', // '' (bottom) | middle | top.
		'dm_text_size'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_text_line'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'dm_text_color'     => '',
		'dm_bg'             => '',
		'dm_bcolor'         => '',
		'dm_overlay'        => '', // The backdrop ('' = rgba(0,0,0,0.55)).
		'dm_blur'           => '', // The page behind blurred, px.
		'dm_close_btn'      => 1,  // The button “×” (Style of the dish window → Button); off: closed by a click beside it or Esc.
		'dm_close_size'     => '', // “×”, px ('' = 38).
		'dm_close_bg'       => '', // “×” and ‹ › ('' = rgba(255,255,255,0.92)).
		'dm_close_color'    => '', // “×” and ‹ › ('' = #222).
		'dm_shadow'               => 1,
		'dm_shadow_x'             => 0,
		'dm_shadow_y'             => 12,
		'dm_shadow_blur'          => 40,
		'dm_shadow_spread'        => 0,
		'dm_shadow_color'         => 'rgba(0,0,0,0.3)',
		'show_images'       => 1,
	);
}
