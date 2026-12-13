<?php
/**
 * Shared helper functions.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The largest amount a price column (DECIMAL(10,2)) holds.
 */
const CMM_MAX_DECIMAL = 99999999.99;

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
	$d = array(
		// Prices.
		'currency'          => 'kr',
		'currency_position' => 'after', // after | before | dash.
		'decimals'          => 0,
		// Design (see cmm_designs()).
		'design'            => 'classic',
		'accent_color'      => '#b5651d',
		'text_color'        => '#222222',
		'muted_color'       => '#6b6b6b',
		'bg_color'          => '', // Under the menu: '' = the page's own (the cart, the dish window, the search bar: white).
		'card_color'        => '#f5f5f5', // Neutral (before 2026-12-13: #faf7f2).
		'line_color'        => '', // The lines and thin borders ('' = rgba(0,0,0,0.1), as now): cmm_line_color().
		'font_family'       => 'inherit', // See cmm_font_stack().
		'heading_font'      => 'inherit',
		'google_fonts'      => array(), // The chosen Google fonts: family => [ category, weights ] (cmm_google_font()).
		'font_size'         => array( 'd' => '16', 't' => '', 'm' => '' ), // Base size on each screen, px ('' on a tablet / phone: as the larger screen).
		'radius'            => 10,
		'default_layout'    => 'list', // grid | list ('compact', from before: list, lines, no pictures).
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
		// Complex menus (fixed price; Settings → Appearance → Complex menu). Empty: as now.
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
		// Several menus on a page: buttons to choose one as 'tabs' or 'images' (pictures); the tabs
		// may have a small picture of the menu before the name (menunav_pics, each screen; 'chips' from before: so).
		'menus_nav'         => 'tabs',
		'menunav_mode'      => 'filter', // Choosing a menu → Behaviour, a click on a menu: filter (only the chosen one) | anchor (scroll to it, all stay).
		'menunav_sticky'    => 0,        // The menu choice stays at the top while scrolling (pictures: a small copy of them).
		'menunav_offset'    => array( 'd' => '', 't' => '', 'm' => '' ), // Its space at the top on each screen; empty: the categories' (cat_offset).
		'menunav_pics'      => array( 'd' => 0, 't' => 0, 'm' => 0 ),
		'menunav_img'       => array( 'd' => 32, 't' => '', 'm' => '' ),      // chips: the picture, px (20–64), each screen.
		'menunav_shape'     => array( 'd' => 'round', 't' => '', 'm' => '' ), // chips: round | rounded, each screen.
		'menus_all_img'     => 0, // Picture of “All” when the menus are pictures (0 = small squares).
		'menus_preset'      => 'below', // The menu pictures' preset (cmm_menus_presets()): its values greyed in the fields left empty.
		'menus_tile'        => '', // The menu pictures' Placement: '' (Default: under the picture) | below | bottom (on the picture). The category pictures: their layout (cmm_menu_tile_layouts()).
		'menus_shade'       => '', // Name on the picture, the overlay (Kind): '' (Default: gradient) | flat (the whole picture, menus_overlay…) | gradient (after the name) | none.
		'menus_tile_count'  => 1,       // The number of dishes on the pictures.
		'menus_zoom'        => 1,       // The picture grows a little on hover.
		// Pictures in a row and the space between them: computer, tablet, phone.
		'menus_cols'        => array( 'd' => 4, 't' => 3, 'm' => 2 ),
		'menus_gap'         => array( 'd' => 16, 't' => 14, 'm' => 10 ),
		'menus_row'         => array( 'd' => 'grid', 't' => '', 'm' => '' ), // grid | row (one row scrolling sideways); a tablet / phone '' = the larger screen's.
		// Shape of the pictures: ratio of the picture ('auto' = as the layout), corners in px ('' = as Appearance → Colours and shape), frame.
		'menus_ratio'       => 'auto', // 'custom': own width : height on a screen at least (cmm_tile_ratio_pairs()).
		'menus_ratio_w'     => array( 'd' => '', 't' => '', 'm' => '' ), // Each screen; empty: the layout's / the larger screen's.
		'menus_ratio_h'     => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_img_radius'  => array( 'd' => '', 't' => '', 'm' => '' ), // The photo's own corners, px, each screen; empty: the frame's, less the inner space.
		// Corners and frame per screen, see cmm_box_value(). Corners of the computer empty: as Appearance → Colours and shape.
		'menus_radius'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_radius_link' => 1, // The four corners set together.
		'menus_border'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), // Empty: the preset's.
		'menus_border_link' => 1,
		'menus_border_style' => 'solid', // solid | dashed | dotted | double.
		'menus_box'          => '', // The switch of margin, border, padding & radius: '' (not chosen: on when changed), 1, 0.
		// hover and active of the menu pictures. The border: a frame drawn over the
		// picture (empty: none; active by default 2 px of the main colour, as before);
		// corners and style empty: as normal; colour empty: the main colour.
		'menus_border_hover'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_border_active'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_radius_hover'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_radius_active'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_border_style_hover'  => '',
		'menus_border_style_active' => '',
		'menus_border_color_hover'  => '',
		'menus_border_color_active' => '',
		// The shadow in hover / active: '' as normal | own | none (own numbers empty: as normal).
		'menus_shadow_mode_hover'   => 'own', // Standard: a stronger shadow on hover (the numbers below).
		'menus_shadow_mode_active'  => 'own', // Standard: the chosen one a little stronger (the numbers below).
		'menus_shadow_x_hover'      => '',
		'menus_shadow_y_hover'      => 2,
		'menus_shadow_blur_hover'   => 5,
		'menus_shadow_spread_hover' => '',
		'menus_shadow_color_hover'  => 'rgba(0,0,0,0.31)',
		'menus_shadow_x_active'      => '',
		'menus_shadow_y_active'      => 2,
		'menus_shadow_blur_active'   => 5,
		'menus_shadow_spread_active' => '',
		'menus_shadow_color_active'  => 'rgba(0,0,0,0.31)',
		// Name & picture, each state ('' = as the layout / as normal): the name's colour,
		// the darkening of the “darkened” layouts (%).
		'menus_name_color'          => '',
		// The label on the pictures: the name's font on each screen ('' = as the layout), the box behind it
		// (the name on the picture) in each state, the number of dishes.
		'menus_name_font'           => '', // '' | main | heading.
		'menus_name_size'           => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_name_weight'         => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_name_transform'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_name_style'          => array( 'd' => '', 't' => '', 'm' => '' ), // normal | italic.
		'menus_name_letter'         => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_name_line'           => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_name_align'          => array( 'd' => '', 't' => '', 'm' => '' ), // The menu pictures: '' (as the caption) | start | center | end.
		'menus_name_bg'             => '',
		'menus_name_bg_hover'       => '',
		'menus_name_bg_active'      => '',
		'menus_count_size'          => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_count_color'         => '',
		'menus_count_color_hover'   => '',
		'menus_count_bg'            => '', // Name on the picture: the number's box, each state ('' = none).
		'menus_count_bg_hover'      => '',
		'menus_count_bg_active'     => '',
		'menus_name_corners'        => '', // Name on the picture: the corners of the name's box, '' square | rounded | round (fully).
		'menus_count_corners'       => '', // … and of the number's box.
		'menus_count_color_active'  => '',
		'menus_count_font'          => '', // '' | main | heading.
		'menus_count_weight'        => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_count_transform'     => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_count_style'         => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_count_letter'        => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_count_line'          => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_count_align'         => array( 'd' => '', 't' => '', 'm' => '' ),
		'menus_cap_align'           => array( 'd' => '', 't' => '', 'm' => '' ), // '' (the layout's) | start | center | end.
		'menus_cap_valign'          => '', // Under / above / on the picture: '' (the layout's) | start (top) | center | end (bottom).
		'menus_cap_bg'              => '', // Under / above the picture: the caption's background, each state.
		'menus_cap_bg_hover'        => '',
		'menus_cap_bg_active'       => '',
		'menus_name_color_hover'    => '',
		'menus_name_color_active'   => '',
		'menus_overlay'             => '', // The overlay of the whole picture, each state: a colour ('' = black 40 %, hover 50 %, active as normal).
		'menus_overlay_hover'       => '',
		'menus_overlay_active'      => '',
		// Units of each corner and each space: px | % (corners: 50% = a circle or an oval).
		'menus_radius_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menus_margin_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menus_padding_unit' => array( 'px', 'px', 'px', 'px' ),
		// Space around each picture and inside it (between the frame and the picture), per screen.
		'menus_margin'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), // Empty: the preset's.
		'menus_margin_link' => 1,
		'menus_padding'     => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), // Empty: the preset's.
		'menus_padding_link' => 1,
		// Shadow of the menu pictures (as WP Swiper's Image shadow); the standard one: light, always there when on.
		'menus_shadow'         => 1,
		'menus_shadow_when'    => 'always', // Kept for older settings; on, the shadow is always there.
		'menus_shadow_x'       => 0,
		'menus_shadow_y'       => 2,
		'menus_shadow_blur'    => 5,
		'menus_shadow_spread'  => 0,
		'menus_shadow_color'   => 'rgba(0,0,0,0.1)', // With its opacity since 2026-11-30 (rgba); see cmm_shadow_color().
		'menus_shadow_opacity' => 100, // %, the older way; 100: the opacity is in the colour.
		'menus_border_color' => '', // Empty: #e5e5e5.
		// The menus as tabs (Settings → Appearance → Choosing a menu): the look, see
		// cmm_tab_styles(); where they stand: start | center | end | stretch; too many
		// for one row: scroll | wrap. Empty numbers and colours: as the look.
		'tabs_style'         => 'pill',
		'tabs_align'         => array( 'd' => 'start', 't' => '', 'm' => '' ), // Each screen; tablet, phone '' = as the larger one.
		'tabs_wrap'          => array( 'd' => 'scroll', 't' => '', 'm' => '' ),
		'tabs_gap'           => array( 'd' => '', 't' => '', 'm' => '' ),
		'tabs_font'          => '', // '' (as now) | main | heading: the plugin's fonts (Basics → Fonts).
		'tabs_font_size'     => array( 'd' => '', 't' => '', 'm' => '' ), // px.
		'tabs_font_weight'   => array( 'd' => '', 't' => '', 'm' => '' ),
		'tabs_transform'     => array( 'd' => '', 't' => '', 'm' => '' ), // '' | uppercase | capitalize.
		'tabs_letter'        => array( 'd' => '', 't' => '', 'm' => '' ), // letter-spacing, px.
		'tabs_line'          => array( 'd' => '', 't' => '', 'm' => '' ), // line-height, a number.
		'tabs_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabs_margin_link'   => 1,
		'tabs_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabs_border_link'   => 1,
		'tabs_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabs_padding_link'  => 0,
		'tabs_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabs_radius_link'   => 1,
		'tabs_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'tabs_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'tabs_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		'tabs_border_style'  => '', // '' = solid.
		// Own margin, border, padding and radius (the box editor shown): 1 | 0 (off: the look's, the numbers kept);
		// '' = not chosen yet: on when some number is set (cmm_box_on()).
		'tabs_box'           => '',
		// Colours of each state ('' = as the look).
		'tabs_bg'            => '',
		'tabs_color'         => '',
		'tabs_bcolor'        => '',
		'tabs_bg_hover'      => '',
		'tabs_color_hover'   => '',
		'tabs_bcolor_hover'  => '',
		'tabs_bg_active'     => '',
		'tabs_color_active'  => '',
		'tabs_bcolor_active' => '',
		// Shadow of the tabs, as the pictures' (off by default).
		'tabs_shadow'               => 0,
		'tabs_shadow_x'             => 0,
		'tabs_shadow_y'             => 4,
		'tabs_shadow_blur'          => 12,
		'tabs_shadow_spread'        => 0,
		'tabs_shadow_color'         => 'rgba(0,0,0,0.1)',
		'tabs_shadow_mode_hover'    => '',
		'tabs_shadow_mode_active'   => '',
		'tabs_shadow_x_hover'       => '',
		'tabs_shadow_y_hover'       => '',
		'tabs_shadow_blur_hover'    => '',
		'tabs_shadow_spread_hover'  => '',
		'tabs_shadow_color_hover'   => '',
		'tabs_shadow_x_active'      => '',
		'tabs_shadow_y_active'      => '',
		'tabs_shadow_blur_active'   => '',
		'tabs_shadow_spread_active' => '',
		'tabs_shadow_color_active'  => '',
		// Filters and categories (Settings → Appearance → Categories, → Filters).
		'filter_diets'         => 1,
		'filter_allergens'     => 1,
		'filter_hide_empty'    => 1, // No button nothing in the menu matches (front.js).
		'filter_clear'         => 1, // “Clear filters” while one is on.
		'allergen_view'        => 'list', // list: a button opening the ticks | chips: a button for each allergen.
		// Category buttons (cmm_cat_modes()): filter | scroll (filter and scroll to the dishes) | anchor (scroll to
		// the category, all stay); [cmm_categories] sticking to the top while scrolling, and the space above both
		// (px: a sticky header of the theme).
		'cat_mode'             => 'filter',
		'cat_sticky'           => 1, // The search, buttons and filters of the whole menu and [cmm_categories] stay at the top while scrolling.
		'cat_offset'           => array( 'd' => '', 't' => '', 'm' => '' ), // Per screen (cmm_cat_offsets()).
		// The category buttons as buttons or pictures (pictures: the cats_… settings, as the menu pictures'),
		// the pictures in a grid or in one row scrolling sideways (per screen), and the photo above each
		// category left out when it is on the button already.
		// The picture of a category (above its dishes and [cmm_category]): on each screen its proportions
		// (cmm_catimg_migrate(): the list from before); its margin, border, padding, corners on each screen
		// behind a switch (empty: as now, see cmm_catimg_look()), the border's style and colour ('' = the
		// line colour), a shadow.
		'catimg_show'          => array( 'd' => '1', 't' => '', 'm' => '' ), // The picture above each category's dishes on each screen: 1 | 0, '' on a tablet / phone = as the larger screen (a page: cat_image="yes" / "no").
		'catimg_ratio_w'       => array( 'd' => '', 't' => '', 'm' => '' ), // width : height on each screen ('' = 16 : 9 / the larger screen's).
		'catimg_ratio_h'       => array( 'd' => '', 't' => '', 'm' => '' ),
		'catimg_box'           => '', // The switch of margin, border, padding & radius: '' (not chosen: on when set, cmm_box_on()), 1, 0.
		'catimg_bs'            => '', // '' (solid) | dashed | dotted | double.
		'catimg_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catimg_margin_link'   => 0,
		'catimg_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catimg_border_link'   => 1,
		'catimg_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catimg_padding_link'  => 1,
		'catimg_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catimg_radius_link'   => 1,
		'catimg_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'catimg_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'catimg_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		// Settings → Appearance → Categories, top to bottom: the picture, the name, the description.
		// On each screen ('' on a tablet / phone: as the larger screen); shown: 1 | 0.
		'catimg_width'         => array( 'd' => '', 't' => '', 'm' => '' ),    // The picture's width ('' = the whole column).
		'catimg_width_unit'    => 'px',                                         // px | %.
		'catimg_align'         => array( 'd' => '', 't' => '', 'm' => '' ),    // left | center | right ('' = left).
		'cattitle_show'        => array( 'd' => '1', 't' => '', 'm' => '' ),    // Off: only for screen readers.
		'cattitle_align'       => array( 'd' => '', 't' => '', 'm' => '' ),    // left | center | right.
		'cattitle_space'       => array( 'd' => '', 't' => '', 'm' => '' ),    // The space under it, px ('' = as the design).
		'catdesc_space'        => array( 'd' => '', 't' => '', 'm' => '' ),    // The space under the description, px ('' = as the design).
		'cattitle_color'       => '',
		'cattitle_ornament'    => '',      // Over the name: '' | number (◆ N° 01 ◆ between lines) | diamond (◆ between lines) | line (just a line) | image (its own picture between lines).
		'cattitle_ornament_text' => 'N°',  // Before the number.
		'cattitle_orn_pos'     => '',      // Its place: '' (over the name) | below (under it).
		'cattitle_orn_align'   => array( 'd' => '', 't' => '', 'm' => '' ), // left | center | right; '' = as the name (Text-align).
		'cattitle_orn_img'     => 0,       // Its own picture (kind image): an attachment.
		'cattitle_orn_style'   => '',      // Its lines: '' (solid) | double | dashed | dotted.
		'cattitle_orn_len'     => array( 'd' => '', 't' => '', 'm' => '' ), // Each line's length, px on each screen ('' = 150, a phone 48; 0 = no lines).
		'cattitle_orn_thick'   => array( 'd' => '', 't' => '', 'm' => '' ), // The lines' thickness, px ('' = 1).
		'cattitle_orn_opacity' => array( 'd' => '', 't' => '', 'm' => '' ), // The lines' opacity, % ('' = 45).
		'cattitle_orn_size'    => array( 'd' => '', 't' => '', 'm' => '' ), // The diamond, px ('' = 6).
		'cattitle_orn_fsize'   => array( 'd' => '', 't' => '', 'm' => '' ), // The number's font size, px ('' = 13).
		'cattitle_orn_h'       => array( 'd' => '', 't' => '', 'm' => '' ), // Its own picture's height, px ('' = 40).
		'cattitle_orn_on'      => '',      // The ornament's switch: 1 | 0; '' (from before it) = on while a kind is chosen (the kind kept while off).
		'cattitle_ornament_color' => '',   // '' = the main colour.
		'catimg_lift'          => array( 'd' => '', 't' => '', 'm' => '' ), // The picture over the top edge of the block, px.
		// Appearance → Menu: the photo, the name and the description of a menu (its header), as the category's.
		'menuimg_show'         => array( 'd' => 0, 't' => 0, 'm' => 0 ),    // Over the name, each screen; off by default.
		'menuimg_width'        => array( 'd' => '', 't' => '', 'm' => '' ),  // '' = the whole column.
		'menuimg_width_unit'   => 'px',
		'menuimg_align'        => array( 'd' => '', 't' => '', 'm' => '' ),  // left | center | right.
		'menuimg_ratio_w'      => array( 'd' => '', 't' => '', 'm' => '' ),  // width : height on each screen ('' = 16 : 9 / the larger screen's).
		'menuimg_ratio_h'      => array( 'd' => '', 't' => '', 'm' => '' ),
		// Style of the photo (as a category's): its switch ('' = not chosen: on when set), margin, border, padding,
		// corners on each screen ('' on the computer: as now, cmm_menuimg_look(); a tablet / phone: the larger screen's).
		'menuimg_box'          => '',
		'menuimg_margin'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menuimg_margin_link'  => 0,
		'menuimg_border'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menuimg_border_link'  => 1,
		'menuimg_padding'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menuimg_padding_link' => 1,
		'menuimg_radius'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menuimg_radius_link'  => 1,
		'menuimg_margin_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menuimg_padding_unit' => array( 'px', 'px', 'px', 'px' ),
		'menuimg_radius_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menuimg_bs'           => '',  // '' (solid) | dashed | dotted | double.
		'menuimg_bc'           => '',  // '' = the colour of the lines.
		'menuimg_shadow'        => 0,   // Its shadow, off by default.
		'menuimg_shadow_x'      => 0,
		'menuimg_shadow_y'      => 4,
		'menuimg_shadow_blur'   => 16,
		'menuimg_shadow_spread' => 0,
		'menuimg_shadow_color'  => 'rgba(0,0,0,0.15)',
		// Style of the menu (Appearance → Menu): the block of its head – photo, name, description – as the Style of a category.
		'menubox_box'           => '', // Its switch: '' (not chosen: on when set, cmm_menustyle_on()), 1, 0.
		'menubox_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menubox_margin_link'   => 0,
		'menubox_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menubox_border_link'   => 1,
		'menubox_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menubox_padding_link'  => 1,
		'menubox_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menubox_radius_link'   => 1,
		'menubox_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'menubox_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menubox_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		'menubox_bg'            => '',
		'menubox_border_color'  => '', // '' = the colour of the lines.
		'menubox_bs'            => '', // '' (solid) | dashed | dotted | double.
		'menubox_shadow'        => 0,
		'menubox_shadow_x'      => 0,
		'menubox_shadow_y'      => 8,
		'menubox_shadow_blur'   => 20,
		'menubox_shadow_spread' => 0,
		'menubox_shadow_color'  => 'rgba(0,0,0,0.15)',
		'menutitle_show'       => array( 'd' => '1', 't' => '', 'm' => '' ), // Off: only for screen readers.
		'menutitle_align'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'menutitle_space'      => array( 'd' => '', 't' => '', 'm' => '' ),  // The space under it, px ('' = as the design).
		'menutitle_color'      => '',
		'menudesc_show'        => array( 'd' => '1', 't' => '', 'm' => '' ),
		'menudesc_space'       => array( 'd' => '', 't' => '', 'm' => '' ),  // The space under it, px ('' = as the design).
		'menudesc_text'        => array( 'd' => '', 't' => '', 'm' => '' ),  // The text and its block: left | center | right.
		'menudesc_color'       => '',
		'catdesc_show'         => array( 'd' => '1', 't' => '', 'm' => '' ),
		'catdesc_width'        => array( 'd' => '', 't' => '', 'm' => '' ),
		'catdesc_width_unit'   => 'px',
		'catdesc_align'        => array( 'd' => '', 't' => '', 'm' => '' ),    // The block: left | center | right.
		'catdesc_text'         => array( 'd' => '', 't' => '', 'm' => '' ),    // The text in it: left | center | right.
		'catdesc_color'        => '',                                           // '' = the muted text colour.
		'catimg_border_color'  => '',
		'catimg_shadow'        => 0,
		'catimg_shadow_x'      => 0,
		'catimg_shadow_y'      => 8,
		'catimg_shadow_blur'   => 20,
		'catimg_shadow_spread' => 0,
		'catimg_shadow_color'  => 'rgba(0,0,0,0.15)',
		// The block of each category (Appearance → Categories → Block): its box on each screen (empty: as now,
		// 36px under it), background, border colour and shadow.
		'catbox_box'           => '', // The switch of the Style of a category: '' (not chosen: on when set, cmm_catstyle_on()), 1, 0.
		'catbox_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catbox_margin_link'   => 0,
		'catbox_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catbox_border_link'   => 1,
		'catbox_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catbox_padding_link'  => 1,
		'catbox_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'catbox_radius_link'   => 1,
		'catbox_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'catbox_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'catbox_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		'catbox_bg'            => '',
		'catbox_inner'         => '',  // A thin line inside the block, this far from its edge (px; '' / 0: none).
		'catbox_inner_width'   => 1,
		'catbox_inner_on'      => '',  // Its switch: 1 | 0; '' (from before it) = on while a distance is set.
		'catbox_inner_color'   => '',  // '' = the line colour.
		'catbox_border_color'  => '',
		'catbox_bs'            => '',  // The border's style: '' (solid) | dashed | dotted | double.
		'catbox_shadow'        => 0,
		'catbox_shadow_x'      => 0,
		'catbox_shadow_y'      => 8,
		'catbox_shadow_blur'   => 20,
		'catbox_shadow_spread' => 0,
		'catbox_shadow_color'  => 'rgba(0,0,0,0.15)',
		'cat_view'             => 'menus',   // menus (as the menus are chosen: cmm_cat_view()) | buttons | images, the last two with their own look ('chips' from before: buttons with a picture).
		'catnav_pics'          => 0,         // The buttons with a small picture of each category (Photo): on each screen (one number from before: every screen).
		'cat_chip_img'         => array( 'd' => 32, 't' => '', 'm' => '' ),      // Its size, px (20–64), each screen (one number from before: the computer's).
		'cat_chip_shape'       => array( 'd' => 'round', 't' => '', 'm' => '' ), // round | rounded, each screen.
		// Icons of the diets and allergens (cmm_filter_icon()).
		'icon_show'            => 'both', // On the filter buttons: both | icon | text.
		'icon_cards'           => 'text', // On the dish cards and in the dish window: text | both | icon.
		'icon_size'            => array( 'd' => '18', 't' => '', 'm' => '' ), // px, each screen ('' on a tablet / phone: the larger screen's; one number from before: the computer's).
		'icon_color'           => '',     // '' = the colour of the text.
		'icon_mode'            => array(), // key => '' (built-in) | own | none.
		'icon_img'             => array(), // key => attachment id of an own picture.
		// Search (Settings → Appearance → Search).
		'search_show'       => 1,
		'search_in'         => array( 'name', 'ingredients', 'category', 'allergens' ), // See cmm_search_fields().
		'search_scope'      => 'all',   // all = in all menus | menu = only in the chosen menu or category.
		'search_place'      => 'top',   // top = above the choice of menu | below = under it | filters = in one row with the filters | dishes.
		'search_clear'      => 1,       // Button “×” to empty the field.
		'search_count'      => 1,       // “Dishes found: 5”.
		// The search button (it also searches; the field searches while typing):
		// icon | text | both, inside the field or next to it; its colours: Basics → Buttons (the main button).
		'search_button'          => array( 'd' => 0, 't' => 0, 'm' => 0 ), // On each screen (1 | 0; one number from before: on all).
		'search_btn_view'        => 'icon',
		'search_btn_place'       => 'inside',
		// The search field's margin, border, padding, corners on each screen (empty: as now, see
		// cmm_search_look()), its border-style, its colours normal / focus ('' = as now).
		'search_font_size'    => array( 'd' => '', 't' => '', 'm' => '' ), // px on each screen ('' = as now; a tablet / phone: the larger screen's).
		'search_font'         => '', // '' (as now) | main | heading.
		'search_font_weight'  => array( 'd' => '', 't' => '', 'm' => '' ), // 300–800 on each screen ('' = as now).
		// The search field's shadow (on by default: a light one), focus: as normal | own | none; the button takes it too.
		'search_shadow'             => 1,
		'search_shadow_x'           => 0,
		'search_shadow_y'           => 2,
		'search_shadow_blur'        => 5,
		'search_shadow_spread'      => 0,
		'search_shadow_color'       => 'rgba(0,0,0,0.1)',
		'search_shadow_mode_focus'  => '',
		'search_shadow_x_focus'     => '',
		'search_shadow_y_focus'     => '',
		'search_shadow_blur_focus'  => '',
		'search_shadow_spread_focus' => '',
		'search_shadow_color_focus' => '',
		'search_box'          => '', // The switch of margin, border, padding & radius: '' (not chosen: on when set, cmm_box_on()), 1, 0.
		'search_margin'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'search_margin_link'  => 1,
		'search_border'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'search_border_link'  => 1,
		'search_padding'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'search_padding_link' => 0,
		'search_radius'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'search_radius_link'  => 1,
		'search_margin_unit'  => array( 'px', 'px', 'px', 'px' ),
		'search_padding_unit' => array( 'px', 'px', 'px', 'px' ),
		'search_radius_unit'  => array( 'px', 'px', 'px', 'px' ),
		'search_border_style' => '',
		'search_bg'           => '',
		'search_color'        => '',
		'search_bcolor'       => '',
		'search_bg_focus'     => '',
		'search_color_focus'  => '',
		'search_bcolor_focus' => '',
		// Cart: click on [cmm_cart_icon] / [cmm_cart_button] opens it at the side ('panel') or in a window ('modal').
		'cart_click'        => 'panel', // panel | modal | page.
		'cart_page_id'      => 0,       // For 'page': the page the cart icon and button lead to.
		'cart_float'        => 1,       // The floating cart button on pages with a menu (shown when something is in the cart).
		'cart_dm_button'    => 1,       // A “Cart” button in the dish window, by “Add”.
		'cart_toast'        => 1,       // The short message after “Add” (“✓ Added to the cart”, “Open the cart”): 1 | 0.
		// Order form (WPForms id, 0 = none) and where it opens: 'page' (its own page) | 'cart' (second step in the cart).
		'order_form_id'     => 0,
		'order_form_place'  => 'page',
		// Look of the cart: own title ('' = “Your order”), parts that can be turned off.
		'cart_title'        => '',
		'cart_note'         => '', // Note under “Continue to order” ('' = the standard one).
		'cart_show_img'     => 1,
		'cart_show_menu'    => 1,
		'cart_show_unit'    => 1,
		'cart_show_note'    => 1,
		'cart_show_desc'    => 0, // Description of the dish under its name (off at first).
		'cart_show_persons' => 1, // Off: no “Number of persons”, every dish has its own quantity.
		// Cart icon: icon | text | both, own text ('' = “Cart”), own image (attachment id, 0 = the standard cart),
		// size in px, next to it: count | total | both | none.
		// The look of the cart (Appearance → Cart → Look of the cart): all empty = as the design.
		'cartv_side'         => 'right', // The side panel: right | left.
		'cartv_width'        => array( 'd' => '', 't' => '', 'm' => '' ), // px ('' = 440, in a window 560).
		'cartv_bg'           => '',
		'cartv_overlay'      => '',      // The page under the cart ('' = rgba(0,0,0,.45)).
		'cartv_margin'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),     // The panel's distance from the edges of the screen.
		'cartv_margin_link'  => 1,
		'cartv_border'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'cartv_border_link'  => 1,
		'cartv_padding'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'cartv_padding_link' => 1,
		'cartv_radius'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'cartv_radius_link'  => 1,
		'cartv_margin_unit'  => array( 'px', 'px', 'px', 'px' ),
		'cartv_padding_unit' => array( 'px', 'px', 'px', 'px' ),
		'cartv_radius_unit'  => array( 'px', 'px', 'px', 'px' ),
		'cartv_border_color' => '',
		'cartv_shadow'       => 0,
		'cartv_shadow_x'     => 0,
		'cartv_shadow_y'     => 12,
		'cartv_shadow_blur'  => 40,
		'cartv_shadow_spread'=> 0,
		'cartv_shadow_color' => 'rgba(0,0,0,0.25)',
		'cartv_head_bg'      => '',
		'cartv_title_color'  => '',
		'cartv_title_align'  => '',      // '' (left) | center.
		'cartv_close_size'   => '',      // px ('' = 40).
		'cartv_close_bg'     => '',
		'cartv_close_color'  => '',
		'cartv_line_style'   => '',      // Between the dishes: '' (solid) | dotted | dashed | none.
		'cartv_line_color'   => '',      // All the lines of the cart ('' = the line colour).
		'cartv_img_size'     => '',      // px ('' = 64).
		'cartv_img_radius'   => '',      // px.
		'cartv_price_color'  => '',
		'cartv_step_bg'      => '',
		'cartv_step_color'   => '',
		'cartv_step_bg_hover'=> '',
		'cartv_step_radius'  => '',      // px ('' = 8).
		'cartv_total_line'   => '',      // Over the total: '' (as now) | none.
		'cartv_total_color'  => '',
		'cartv_foot_bg'      => '',
		'cart_icon_view'    => array( 'd' => 'icon', 't' => '', 'm' => '' ),  // On each screen ('' on a tablet / phone: as the larger screen).
		'cart_icon_text'    => '',
		'cart_icon_img'     => 0,
		'cart_icon_size'    => array( 'd' => '22', 't' => '', 'm' => '' ),
		'cart_icon_show'    => array( 'd' => 'count', 't' => '', 'm' => '' ),
		// Language ('' = as in the system; see CMM_I18n).
		'lang_admin'        => '',
		'lang_site'         => '',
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

/**
 * The settings a complex menu's dishes are drawn with: the dish cards', its own
 * photo settings over them (Content of the dishes → Photo; each empty: the cards').
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_fx_dish_settings( $s ) {
	if ( in_array( $s['fx_img_pos'], array( 'left', 'right' ), true ) ) {
		$s['list_img_pos'] = $s['fx_img_pos'];
	}
	foreach ( array( 'list_img' => 'fx_img', 'dish_img_radius' => 'fx_img_radius' ) as $k => $f ) {
		$base = cmm_dev_values( $s[ $k ] );
		foreach ( cmm_dev_values( $s[ $f ] ) as $dev => $v ) {
			if ( '' !== $v ) {
				$base[ $dev ] = $v;
			}
		}
		$s[ $k ] = $base;
	}
	$w = cmm_dev_values( $s['grid_ratio_w'] );
	$h = cmm_dev_values( $s['grid_ratio_h'] );
	foreach ( cmm_dev_pairs( $s['fx_ratio_w'], $s['fx_ratio_h'] ) as $dev => $pair ) {
		if ( '' !== (string) $pair[0] ) {
			$w[ $dev ] = (string) $pair[0];
			$h[ $dev ] = (string) $pair[1];
		}
	}
	$s['grid_ratio_w'] = $w;
	$s['grid_ratio_h'] = $h;
	return $s;
}

/**
 * What the photo fields of a complex menu's dishes show greyed: the dish cards'
 * numbers on each screen (their own, else their preset's).
 *
 * @param array  $s    Settings.
 * @param string $view grid | list.
 * @return array img | radius | ratio => [ d, t, m ] (ratio: [ w, h ]).
 */
function cmm_fx_photo_looks( $s, $view ) {
	$first = static function ( $chain ) {
		return array_map(
			static function ( $p ) {
				return $p[0];
			},
			$chain
		);
	};
	$ratio = array();
	foreach ( cmm_grid_ratio_css( $s ) as $dev => $css ) {
		$ratio[ $dev ] = '' === $css ? array( '', '' ) : array_map( 'trim', explode( '/', $css ) );
	}
	return array(
		'img'    => $first( cmm_dev_chain_look( $s['list_img'], cmm_list_looks( cmm_list_style( $s, 'list' ) )['img'] ) ),
		'radius' => $first( cmm_dev_chain_look( $s['dish_img_radius'], cmm_dish_img_radius_look( array( 'default_layout' => $view ) + $s ) ) ),
		'ratio'  => $ratio,
	);
}

/**
 * “Choose” on the dishes of a menu put together by the customer: its text and
 * the chosen one (Complex menu → Content of the dishes → Button; '' the plugin's).
 *
 * @return string[] [ choose, chosen ].
 */
function cmm_pick_labels() {
	$s   = cmm_settings();
	$off = trim( (string) $s['fx_pick_text'] );
	$on  = trim( (string) $s['fx_pick_on_text'] );
	return array( '' !== $off ? $off : __( 'Choose', 'restaurant-menu-manager' ), '' !== $on ? $on : '✓ ' . __( 'Chosen', 'restaurant-menu-manager' ) );
}

/**
 * How the diets and allergens show on the cards: text | both | icon (a complex
 * menu: its own, Content of the dishes → Text; '' the dish cards').
 *
 * @param bool $fixed A complex menu.
 * @return string
 */
function cmm_card_icons( $fixed = false ) {
	$s = cmm_settings();
	$v = $fixed && '' !== (string) $s['fx_icon_cards'] ? $s['fx_icon_cards'] : $s['icon_cards'];
	return in_array( $v, array( 'both', 'icon' ), true ) ? $v : 'text';
}

/**
 * Style of the complex menu (the presets but As a category) on? Its switch; not
 * touched yet: on when something of its own is set (box, border style, colours, shadow).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_fxbox_on( $s ) {
	return cmm_box_on( $s, 'fx', array( 'fx_bg', 'fx_bcolor', 'fx_shadow' ) );
}

/**
 * Style of a category (Appearance → Categories) on? Its switch; not chosen yet:
 * on when something of its own is set (box, border style, colours, inner line, shadow).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_catstyle_on( $s ) {
	return cmm_box_on( $s, 'catbox', array( 'catbox_bs', 'catbox_bg', 'catbox_border_color', 'catbox_inner', 'catbox_shadow' ) );
}

/**
 * The settings with the block of a category as the design's while its Style is off (the values set are kept).
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_catstyle_settings( $s ) {
	if ( cmm_catstyle_on( $s ) ) {
		return $s;
	}
	$d = cmm_default_settings();
	foreach ( preg_grep( '/^catbox_/', array_keys( $d ) ) as $k ) {
		$s[ $k ] = $d[ $k ];
	}
	return $s;
}

/**
 * The Style of the photo of a category (or of a complex menu, fx): its switch; not chosen yet, on when its box
 * or its shadow is set.
 *
 * @param array  $s Settings.
 * @param string $p '' | 'fx'.
 * @return bool
 */
function cmm_catimg_box_on( $s, $p = '' ) {
	return cmm_box_on( $s, $p . 'catimg', array( $p . 'catimg_shadow' ) );
}

/**
 * The Style of the photo of a menu (Menu → Content of the menu → Photo): its switch; not chosen yet, on when
 * its box or its shadow is set.
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_menuimg_box_on( $s ) {
	return cmm_box_on( $s, 'menuimg', array( 'menuimg_shadow' ) );
}

/**
 * The photo of a menu as it is with nothing set: 16 px under it, no frame, the corners of Basics (at most 30).
 *
 * @param array|null $s Settings.
 * @return array margin | border | padding | radius => [4 numbers].
 */
function cmm_menuimg_look( $s = null ) {
	$s = null === $s ? cmm_settings() : $s;
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	return array(
		'margin'  => array( 0, 0, 16, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => array( 0, 0, 0, 0 ),
		'radius'  => array( $r, $r, $r, $r ),
	);
}

/**
 * Style of the complex menu (As a category) on? Its switch; not chosen yet: on when something of its own is set
 * (box, border style, colours, inner line, shadow).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_fxstyle_on( $s ) {
	// Its shadow and inner line are on by default (cmm_fxcat_look()): only numbers and colours of its own count.
	return cmm_box_on( $s, 'fxcatbox', array( 'fxcatbox_bs', 'fxcatbox_bg', 'fxcatbox_border_color', 'fxcatbox_inner', 'fxcatbox_inner_color' ) );
}

/**
 * A complex menu's look by default (a sheet): the numbers its empty fields show greyed and take, on each screen;
 * its background: the card colour of Basics, its inner line: the line colour.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_fxcat_look( $s ) {
	$dev = static function ( $d, $t, $m ) {
		return array( 'd' => $d, 't' => $t, 'm' => $m );
	};
	return array(
		'catimg_width' => $dev( 330, 330, 220 ),
		'catimg_ratio' => $dev( array( 1, 1 ), array( 1, 1 ), array( 1, 1 ) ),
		'catimg_lift'  => $dev( 205, 205, 150 ),
		'cat_size'     => $dev( 70, 70, 40 ),
		'catbox_inner' => 14,
		'catbox_bg'    => (string) $s['card_color'],
		'catbox'       => array(
			'margin'  => $dev( array( 230, 15, 36, 15 ), array( 230, 15, 36, 15 ), array( 170, 15, 36, 15 ) ),
			'border'  => $dev( array( 0, 0, 0, 0 ), array( 0, 0, 0, 0 ), array( 0, 0, 0, 0 ) ),
			'padding' => $dev( array( 40, 64, 48, 64 ), array( 40, 50, 48, 50 ), array( 20, 0, 20, 0 ) ),
			'radius'  => $dev( array( 25, 25, 25, 25 ), array( 25, 25, 25, 25 ), array( 25, 25, 25, 25 ) ),
		),
	);
}

/**
 * On each screen: its own value, else the larger screen's own, else the look's (cmm_fxcat_look()).
 *
 * @param mixed $own  Its own values (d, t, m).
 * @param array $look The look's (d, t, m).
 * @return array
 */
function cmm_fx_chain_look( $own, $look ) {
	$out  = array();
	$prev = '';
	foreach ( cmm_dev_values( $own ) as $dev => $v ) {
		$prev        = '' !== $v ? $v : $prev;
		$out[ $dev ] = '' !== $prev ? $prev : (string) $look[ $dev ];
	}
	return $out;
}

/**
 * A complex menu the customer puts together (“choose 7, 8 or 9 dishes”):
 * number of dishes => price per person, sorted; empty for any other menu.
 *
 * @param array $menu Menu.
 * @return array
 */
function cmm_menu_choice( $menu ) {
	$out = array();
	if ( 'fixed' !== $menu['menu_type'] || empty( $menu['settings']['choice'] ) ) {
		return $out;
	}
	foreach ( (array) $menu['settings']['choice'] as $row ) {
		if ( is_array( $row ) && ! empty( $row['count'] ) ) {
			$out[ (int) $row['count'] ] = (float) $row['price'];
		}
	}
	ksort( $out );
	return $out;
}

/**
 * The numbers of dishes of a choice as text: “7, 8 or 9”.
 *
 * @param array $tiers cmm_menu_choice().
 * @return string
 */
function cmm_choice_counts( $tiers ) {
	$n = array_map( 'strval', array_keys( $tiers ) );
	if ( count( $n ) < 2 ) {
		return implode( '', $n );
	}
	$last = array_pop( $n );
	/* translators: 1: “7, 8”, 2: “9” */
	return sprintf( __( '%1$s or %2$s', 'restaurant-menu-manager' ), implode( ', ', $n ), $last );
}

/**
 * The base size of the menu's texts on each screen (Appearance → Basics →
 * Fonts), px, 12–24; a tablet's or phone's empty one is the larger screen's.
 * The old single number counts for every screen.
 *
 * @param array $s Settings.
 * @return int[] d, t, m.
 */
function cmm_font_sizes( $s ) {
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['font_size'] ) ? $s['font_size'] : '', '16' ) as $dev => $px ) {
		$out[ $dev ] = max( 12, min( 24, is_numeric( $px ) ? (int) $px : 16 ) );
	}
	return $out;
}

/**
 * The settings of the look of a category: its picture, name, description and
 * block (catimg_…, cattitle_…, catdesc_…, catbox_…).
 *
 * @param array $s Settings (or the defaults).
 * @return string[]
 */
function cmm_catlook_keys( $s ) {
	return array_values( preg_grep( '/^cat(img|title|desc|box)_/', array_keys( $s ) ) );
}

/**
 * The settings with the look of a complex menu shown as a category in the
 * place of the categories' (fxcatimg_… as catimg_… and so on), for the code
 * that draws a category (CMM_Frontend).
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_fxcat_settings( $s ) {
	$on = cmm_fxstyle_on( $s );
	foreach ( cmm_catlook_keys( $s ) as $k ) {
		if ( array_key_exists( 'fx' . $k, $s ) ) {
			$s[ $k ] = $s[ 'fx' . $k ];
		}
	}
	$look = cmm_fxcat_look( $s );
	// The picture's width, place over the edge, proportions.
	if ( '' === implode( '', cmm_dev_values( $s['catimg_width'] ) ) ) {
		$s['catimg_width_unit'] = 'px';
	}
	$s['catimg_width'] = cmm_fx_chain_look( $s['catimg_width'], $look['catimg_width'] );
	$s['catimg_lift']  = cmm_fx_chain_look( $s['catimg_lift'], $look['catimg_lift'] );
	$w = cmm_dev_values( $s['catimg_ratio_w'] );
	$h = cmm_dev_values( $s['catimg_ratio_h'] );
	$prev = null;
	foreach ( cmm_dev_pairs( $s['catimg_ratio_w'], $s['catimg_ratio_h'] ) as $dev => $pair ) {
		$prev      = '' !== (string) $pair[0] ? $pair : $prev;
		$use       = null !== $prev ? $prev : $look['catimg_ratio'][ $dev ];
		$w[ $dev ] = (string) $use[0];
		$h[ $dev ] = (string) $use[1];
	}
	$s['catimg_ratio_w'] = $w;
	$s['catimg_ratio_h'] = $h;
	// Its block: off, the look's; on, its own over the look's.
	if ( ! $on ) {
		foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
			$s[ 'catbox_' . $g ] = array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
			if ( 'border' !== $g ) {
				$s[ 'catbox_' . $g . '_unit' ] = 'px';
			}
		}
		$s['catbox_bg']           = '';
		$s['catbox_border_color'] = '';
		$s['catbox_bs']           = '';
		$s['catbox_inner']        = '';
		$s['catbox_inner_on']     = 1;
		$s['catbox_inner_width']  = 1;
		$s['catbox_inner_color']  = '';
		$s['catbox_shadow']       = 1;
	}
	foreach ( $look['catbox'] as $g => $devs ) {
		$box  = cmm_box_value( $s[ 'catbox_' . $g ], 'radius' === $g ? cmm_radius_max() : cmm_box_max() );
		$prev = array( '', '', '', '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 0, 1, 2, 3 ) as $i ) {
				$prev[ $i ]        = '' !== (string) $box[ $dev ][ $i ] ? $box[ $dev ][ $i ] : $prev[ $i ];
				$box[ $dev ][ $i ] = '' !== (string) $prev[ $i ] ? $prev[ $i ] : $devs[ $dev ][ $i ];
			}
		}
		$s[ 'catbox_' . $g ] = $box;
	}
	if ( '' === cmm_sanitize_color( $s['catbox_bg'] ) ) {
		$s['catbox_bg'] = $look['catbox_bg'];
	}
	if ( '' === (string) $s['catbox_inner'] ) {
		$s['catbox_inner'] = (string) $look['catbox_inner'];
	}
	return $s;
}

/**
 * A setting of the menu pictures (Settings → Appearance → Menus, “Pictures”)
 * that the category pictures (cats_…) have too: every menus_… but the choice
 * between tabs and pictures.
 *
 * @param string $key Setting.
 * @return bool
 */
function cmm_is_picture_key( $key ) {
	return 0 === strpos( $key, 'menus_' ) && 'menus_nav' !== $key;
}

/**
 * The settings of the menu pictures (see cmm_is_picture_key()).
 *
 * @return string[]
 */
function cmm_picture_keys() {
	return array_values( array_filter( array_keys( cmm_default_settings() ), 'cmm_is_picture_key' ) );
}

/**
 * Settings with the category pictures' own (cats_…) as the menu pictures'
 * (menus_…), for the code that draws pictures (CMM_Frontend::tiles_nav()) and
 * their settings (CMM_Admin::picture_cards()).
 *
 * @param array|null $s   Settings (null: the saved ones).
 * @param bool       $own Their own settings even when they look as the menu pictures (the fields of the settings).
 * @return array
 */
function cmm_cats_view( $s = null, $own = false ) {
	$s = $s ? $s : cmm_settings();
	// As the menu pictures (the standard): their look; the picture of “All” the categories' own, else the menus'.
	if ( ! $own && ( ! isset( $s['cat_view'] ) || 'images' !== $s['cat_view'] ) ) {
		if ( ! empty( $s['cats_all_img'] ) ) {
			$s['menus_all_img'] = $s['cats_all_img'];
		}
		return $s;
	}
	foreach ( cmm_picture_keys() as $k ) {
		$c = 'cats_' . substr( $k, 6 );
		if ( array_key_exists( $c, $s ) ) {
			$s[ $k ] = $s[ $c ];
		}
	}
	$s['menus_of'] = 'cats'; // Whose pictures: the categories' own (cmm_menus_box_on(), CMM_Frontend::tiles_nav()).
	return $s;
}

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
 * Fonts on every computer (Settings → Appearance → Fonts): key =>
 * [ label, CSS font-family ]. Saved as "f:{key}". A Google font is saved as
 * "g:{family}" (see cmm_google_catalog()); anything else saved is “inherit”
 * or an own font-family.
 *
 * @return array
 */
function cmm_fonts() {
	$fonts = array(
		'system'    => array( __( 'System (as the device)', 'restaurant-menu-manager' ), 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif' ),
		'arial'     => array( 'Arial / Helvetica', 'Arial, Helvetica, sans-serif' ),
		'verdana'   => array( 'Verdana', 'Verdana, Geneva, sans-serif' ),
		'trebuchet' => array( 'Trebuchet MS', '"Trebuchet MS", Tahoma, sans-serif' ),
		'georgia'   => array( 'Georgia', 'Georgia, "Times New Roman", serif' ),
		'times'     => array( 'Times New Roman', '"Times New Roman", Times, serif' ),
	);
	return apply_filters( 'cmm_fonts', $fonts );
}

/**
 * The Google Fonts catalogue (assets/google-fonts.json, made by
 * tools/make-google-fonts.php): family => [ category, weights, cyrillic ].
 * Read only in the admin (saving a font); the website uses what was saved.
 *
 * @return array
 */
function cmm_google_catalog() {
	static $list = null;
	if ( null === $list ) {
		$list = array();
		$raw  = json_decode( (string) file_get_contents( CMM_DIR . 'assets/google-fonts.json' ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		foreach ( is_array( $raw ) ? $raw : array() as $f ) {
			$list[ $f[0] ] = array( $f[1], $f[2], $f[3] );
		}
	}
	return $list;
}

/**
 * The Google font of a saved value "g:{family}": [ family, category, weights ]
 * from what was saved with the settings (else from the catalogue), or null.
 *
 * @param string     $value Saved value.
 * @param array|null $s     Settings.
 * @return array|null
 */
function cmm_google_font( $value, $s = null ) {
	$value = (string) $value;
	if ( 0 !== strpos( $value, 'g:' ) ) {
		return null;
	}
	$family = substr( $value, 2 );
	$s      = $s ? $s : cmm_settings();
	$saved  = isset( $s['google_fonts'] ) && is_array( $s['google_fonts'] ) ? $s['google_fonts'] : array();
	if ( isset( $saved[ $family ] ) && is_array( $saved[ $family ] ) ) {
		return array( $family, (string) $saved[ $family ][0], (string) $saved[ $family ][1] );
	}
	$all = cmm_google_catalog();
	return isset( $all[ $family ] ) ? array( $family, $all[ $family ][0], $all[ $family ][1] ) : null;
}

/**
 * The chosen font of the list ("f:{key}"), or null.
 *
 * @param string $value Saved value.
 * @return array|null
 */
function cmm_font_preset( $value ) {
	$fonts = cmm_fonts();
	$key   = 0 === strpos( (string) $value, 'f:' ) ? substr( (string) $value, 2 ) : '';
	return isset( $fonts[ $key ] ) ? $fonts[ $key ] : null;
}

/**
 * CSS font-family of a saved font ('' = as the website).
 *
 * @param string     $value Saved value: "f:{key}", "g:{family}", "inherit" / '' or an own font-family.
 * @param array|null $s     Settings.
 * @return string
 */
function cmm_font_stack( $value, $s = null ) {
	$preset = cmm_font_preset( $value );
	if ( $preset ) {
		return $preset[1];
	}
	$google = cmm_google_font( $value, $s );
	if ( $google ) {
		$generic = array( 'r' => 'serif', 'h' => 'cursive', 'm' => 'monospace' );
		$family  = preg_replace( '/[^A-Za-z0-9 -]/', '', $google[0] );
		return '"' . $family . '", ' . ( isset( $generic[ $google[1] ] ) ? $generic[ $google[1] ] : 'sans-serif' );
	}
	if ( 0 === strpos( (string) $value, 'f:' ) || 0 === strpos( (string) $value, 'g:' ) ) {
		return ''; // A font no longer in the list: as the website.
	}
	$own = trim( preg_replace( '/[^A-Za-z0-9 ,\'"-]/', '', (string) $value ) );
	return 'inherit' === strtolower( $own ) ? '' : $own;
}

/**
 * “family=…” value of a Google font for fonts.googleapis.com/css2, asking only
 * for weights the font has (any other makes Google answer an error).
 * admin-colors.js builds the same for the preview.
 *
 * @param array $google [ family, category, weights ] (cmm_google_font()).
 * @return string
 */
function cmm_google_family_param( $google ) {
	$w     = (string) $google[2];
	$param = str_replace( ' ', '+', preg_replace( '/[^A-Za-z0-9 -]/', '', $google[0] ) );
	if ( preg_match( '/^\d+\.\.\d+$/', $w ) ) {
		$param .= ':wght@' . $w;
	} elseif ( preg_match( '/^\d+(,\d+)+$/', $w ) || ( ctype_digit( $w ) && '400' !== $w ) ) {
		$param .= ':wght@' . str_replace( ',', ';', $w ); // Several, or one other than 400 (the one asked for without weights).
	}
	return $param;
}

/**
 * Google Fonts stylesheet for the chosen fonts ('' = none of them is one).
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_google_fonts_url( $s = null ) {
	$s        = $s ? $s : cmm_settings();
	$families = array();
	foreach ( array( 'font_family', 'heading_font' ) as $k ) {
		$google = cmm_google_font( isset( $s[ $k ] ) ? $s[ $k ] : '', $s );
		if ( ! $google ) {
			continue;
		}
		$param              = cmm_google_family_param( $google );
		$families[ $param ] = 'family=' . $param;
	}
	return $families ? 'https://fonts.googleapis.com/css2?' . implode( '&', $families ) . '&display=swap' : '';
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

/**
 * Built-in icons of the diets and allergens (24 × 24, lines in the colour of
 * the text): key => the inside of the <svg>. Own pictures and “no icon”:
 * Settings → Appearance → Filters → Icons.
 *
 * @return array
 */
function cmm_icon_svgs() {
	$wheat = '<path d="M12 21V8"/><path d="M12 8c-2.2-.8-3.4-2.6-3.4-4.8 2.2.8 3.4 2.6 3.4 4.8z"/><path d="M12 8c2.2-.8 3.4-2.6 3.4-4.8-2.2.8-3.4 2.6-3.4 4.8z"/><path d="M12 13c-2.2-.8-3.4-2.6-3.4-4.8 2.2.8 3.4 2.6 3.4 4.8z"/><path d="M12 13c2.2-.8 3.4-2.6 3.4-4.8-2.2.8-3.4 2.6-3.4 4.8z"/><path d="M12 18c-2.2-.8-3.4-2.6-3.4-4.8 2.2.8 3.4 2.6 3.4 4.8z"/><path d="M12 18c2.2-.8 3.4-2.6 3.4-4.8-2.2.8-3.4 2.6-3.4 4.8z"/>';
	$slash = '<path d="M4 4l16 16"/>';
	$icons = array(
		// Diets.
		'vegetarian'  => '<path d="M5.5 18.5l8.2-8.2a2.6 2.6 0 0 0-3.7-3.7L4 20l1.5-1.5z"/><path d="M8 11l2 2M10.5 8.5l1.5 1.5"/><path d="M14 6.5c.3-1.6 1.4-2.8 3-3.2M15.2 8.2c1.4-.9 3-1 4.3-.3M14.6 7.1L19 4"/>',
		'vegan'       => '<path d="M5 19c0-8.3 5.7-14 14-14 0 8.3-5.7 14-14 14z"/><path d="M5 19l8.5-8.5"/>',
		'glutenfree'  => $wheat . $slash,
		'lactosefree' => '<path d="M12 3c3 4 5 7 5 10a5 5 0 0 1-10 0c0-3 2-6 5-10z"/>' . $slash,
		// Allergens (the 14 of the EU).
		'gluten'      => $wheat,
		'skalldyr'    => '<path d="M18 5.5c-6 0-11 4-11 9.2A4.3 4.3 0 0 0 11.3 19H14"/><path d="M10.5 8.8l2.2 3M14 7l1.2 3.2M17.5 6.2l.3 3.3"/><path d="M14 19l3.5 2M14 19l3.5-2"/><path d="M18 5.5l3-2.5M18 5.5l3.5.5"/>',
		'egg'         => '<path d="M12 3c3.6 0 6.2 6 6.2 10.2a6.2 6.2 0 0 1-12.4 0C5.8 9 8.4 3 12 3z"/>',
		'fisk'        => '<path d="M5 12c3-4 6.2-5.2 9-5.2 3.8 0 5.8 3 6.8 5.2-1 2.2-3 5.2-6.8 5.2-2.8 0-6-1.2-9-5.2z"/><path d="M5 12L2 8.5v7z"/><circle cx="16.5" cy="11" r=".9" fill="currentColor" stroke="none"/>',
		'peanotter'   => '<path d="M9.2 3.5a4.2 4.2 0 0 0-2.3 7.4c.6.5.8 1.3.5 2a4.2 4.2 0 1 0 7.8 3.1c.3-.7 1-1.1 1.8-1.1a4.2 4.2 0 1 0-3.4-7.1c-.6.5-1.4.5-2 0a4.2 4.2 0 0 0-2.4-4.3z"/><path d="M9 7.5h.01M11 15.5h.01M15 11h.01"/>',
		'soya'        => '<path d="M5 16.5c0-6.3 5.2-11.5 11.5-11.5C18 5 19 6 19 7.5 19 13.8 13.8 19 7.5 19 6 19 5 18 5 16.5z"/><circle cx="9" cy="15" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="15" cy="9" r="1.6"/>',
		'melk'        => '<path d="M8.5 8L10 4h4l1.5 4v12h-7z"/><path d="M8.5 8h7"/><path d="M8.5 13h7"/>',
		'notter'      => '<path d="M4.5 10.5c0-3.2 3.4-5.5 7.5-5.5s7.5 2.3 7.5 5.5z"/><path d="M6 10.5c0 5 2.8 9.5 6 9.5s6-4.5 6-9.5"/><path d="M12 5V3"/>',
		'selleri'     => '<path d="M8 21c0-6 .8-11 2.2-15M12 21V5M16 21c0-6-.8-11-2.2-15"/><path d="M10.2 6C9.5 4 7.6 3.1 6 3.8M13.8 6c.7-2 2.6-2.9 4.2-2.2M12 5c0-1.2.4-2.2 1.2-3"/>',
		'sennep'      => '<path d="M10 3h4v3l2 3v11a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1V9l2-3z"/><path d="M8 12.5h8M8 16.5h8"/>',
		'sesam'       => '<ellipse cx="8" cy="9" rx="2" ry="3.2" transform="rotate(-30 8 9)"/><ellipse cx="15.5" cy="8" rx="2" ry="3.2" transform="rotate(25 15.5 8)"/><ellipse cx="11.5" cy="16" rx="2" ry="3.2" transform="rotate(-5 11.5 16)"/>',
		'sulfitt'     => '<path d="M7.5 3h9c0 5.5-1.8 8.5-4.5 8.5S7.5 8.5 7.5 3z"/><path d="M8 7h8"/><path d="M12 11.5V19M8.5 21h7"/>',
		'lupin'       => '<path d="M12 21V11"/><circle cx="12" cy="4" r="1.6"/><circle cx="10" cy="7" r="1.6"/><circle cx="14" cy="7" r="1.6"/><circle cx="10" cy="10.2" r="1.6"/><circle cx="14" cy="10.2" r="1.6"/><path d="M12 17c-3 0-5.2-1-6.2-3.2 3 0 5.2 1 6.2 3.2zM12 17c3 0 5.2-1 6.2-3.2-3 0-5.2 1-6.2 3.2z"/>',
		'blotdyr'     => '<path d="M4 13a8 8 0 0 1 16 0l-3 6H7z"/><path d="M12 5.2V19M8.3 6.6L10 19M15.7 6.6L14 19"/>',
	);
	return apply_filters( 'cmm_icon_svgs', $icons );
}

/**
 * The icon of a diet or allergen as set under Settings → Appearance →
 * Filters and categories → Icons: built-in, own picture or none ('').
 *
 * @param string     $key Diet or allergen key.
 * @param array|null $s   Settings.
 * @return string HTML.
 */
function cmm_filter_icon( $key, $s = null ) {
	$s    = $s ? $s : cmm_settings();
	$mode = isset( $s['icon_mode'][ $key ] ) ? (string) $s['icon_mode'][ $key ] : '';
	if ( 'none' === $mode ) {
		return '';
	}
	if ( 'own' === $mode ) {
		$id  = isset( $s['icon_img'][ $key ] ) ? absint( $s['icon_img'][ $key ] ) : 0;
		$url = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
		if ( $url ) {
			return '<img class="cmm-ico cmm-ico--img" src="' . esc_url( $url ) . '" alt="" aria-hidden="true">';
		}
	}
	$svgs = cmm_icon_svgs();
	if ( ! isset( $svgs[ $key ] ) ) {
		return '';
	}
	return '<svg class="cmm-ico" viewBox="0 0 24 24" width="1em" height="1em" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $svgs[ $key ] . '</svg>';
}

/**
 * A diet or allergen with its icon: icon and text, the icon only (its name
 * for screen readers and as a tip) or the text only.
 *
 * @param string $key   Key.
 * @param string $label Name.
 * @param string $show  both | icon | text.
 * @return string HTML.
 */
function cmm_icon_label( $key, $label, $show ) {
	$icon = 'text' === $show ? '' : cmm_filter_icon( $key );
	if ( '' === $icon ) {
		return '<span class="cmm-ilabel__text">' . esc_html( $label ) . '</span>';
	}
	if ( 'icon' === $show ) {
		return $icon . '<span class="cmm-sr">' . esc_html( $label ) . '</span>';
	}
	return $icon . '<span class="cmm-ilabel__text">' . esc_html( $label ) . '</span>';
}

/**
 * The menus' tabs with a small picture of each menu: switched on under
 * Appearance → Choosing a menu → Image, or asked for with menus / view="chips"
 * (and "chips" saved before the switch).
 *
 * The category buttons with a small picture of each category: switched on
 * under Appearance → Choosing a category → Content of the category tabs → Photo, on each screen (or "chips" saved
 * before the switch).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_cat_pics( $s ) {
	if ( 'menus' === $s['cat_view'] ) { // As the menus' tabs: their picture.
		return 'images' !== $s['menus_nav'] && cmm_menu_pics( $s['menus_nav'], $s );
	}
	return 'chips' === $s['cat_view'] || ( 'buttons' === $s['cat_view'] && in_array( true, cmm_dev_bools( $s['catnav_pics'] ), true ) );
}

/**
 * How the categories are shown (Settings → Appearance → Choosing a category →
 * Show the categories as): as buttons or pictures. “Repeat the menus' design”
 * (menus): as the menus are chosen, their tabs or their pictures.
 *
 * @param array|null $s Settings (null: the saved ones).
 * @return string buttons | images.
 */
function cmm_cat_view( $s = null ) {
	$s    = $s ? $s : cmm_settings();
	$view = 'menus' === $s['cat_view'] ? ( 'images' === $s['menus_nav'] ? 'images' : 'buttons' ) : $s['cat_view'];
	return 'images' === $view ? 'images' : 'buttons';
}

/**
 * The filter buttons “As the category buttons” from before (filt_mode cats,
 * the standard): the look they had then copied into their own settings
 * (filt_…), so they look the same and it can be changed there. The
 * categories as the menus or pictures: the menu tabs' look, else the
 * category buttons' own (chips_…). Their own look (“As the design” from
 * before too: own, pills): as it is.
 *
 * @param array $s Settings (all of them: the look copied comes from them).
 * @return array
 */
function cmm_filt_migrate( $s ) {
	if ( ! array_key_exists( 'filt_mode', $s ) ) {
		return $s;
	}
	if ( ! in_array( $s['filt_mode'], array( 'own', 'design' ), true ) && isset( $s['cat_view'] ) ) {
		$from = 'buttons' === $s['cat_view'] ? 'chips_' : 'tabs_';
		foreach ( $s as $k => $v ) {
			if ( 0 === strpos( $k, $from ) ) {
				$s[ 'filt_' . substr( $k, strlen( $from ) ) ] = $v;
			}
		}
	}
	unset( $s['filt_mode'] );
	return $s;
}

/**
 * The choice of the categories' look from before (cat_view with chips_mode for
 * the buttons, cats_look for the pictures) as one cat_view: as the menus where
 * it was so, else buttons or pictures with their own look (the round buttons
 * of the design: their own look, pills).
 *
 * @param array $s Settings, saved or to save.
 * @return array
 */
function cmm_cat_view_migrate( $s ) {
	if ( isset( $s['cat_view'] ) && 'chips' === $s['cat_view'] ) { // “Buttons with a picture”: buttons with Image on.
		$s['cat_view']    = 'buttons';
		$s['catnav_pics'] = 1;
	}
	if ( ( array_key_exists( 'chips_mode', $s ) || array_key_exists( 'cats_look', $s ) ) && isset( $s['cat_view'] ) && 'menus' !== $s['cat_view'] ) {
		$menus_img = isset( $s['menus_nav'] ) && 'images' === $s['menus_nav'];
		$images    = 'images' === $s['cat_view'];
		$as_menus  = $images ? isset( $s['cats_look'] ) && 'menus' === $s['cats_look'] && $menus_img : isset( $s['chips_mode'] ) && 'menus' === $s['chips_mode'] && ! $menus_img;
		$s['cat_view'] = $as_menus ? 'menus' : ( $images ? 'images' : 'buttons' );
	}
	unset( $s['chips_mode'], $s['cats_look'] );
	return $s;
}

/**
 * The menus' tabs with a small picture of each menu (cmm_menu_pics(), the
 * categories': cmm_cat_pics()).
 *
 * @param string     $view tabs | chips | images.
 * @param array|null $s    Settings.
 * @return bool On some screen.
 */
function cmm_menu_pics( $view, $s = null ) {
	$s = $s ? $s : cmm_settings();
	return 'chips' === $view || ( 'tabs' === $view && in_array( true, cmm_dev_bools( $s['menunav_pics'] ), true ) );
}

/**
 * The screens where the menus' tabs show no small picture (menunav_pics on
 * each screen; one number saved before: every screen; 'chips': none).
 *
 * @param string     $view tabs | chips | images.
 * @param array|null $s    Settings.
 * @return array d | t | m off.
 */
function cmm_menu_pics_off( $view, $s = null ) {
	$s = $s ? $s : cmm_settings();
	return 'chips' === $view ? array() : array_keys( cmm_dev_bools( $s['menunav_pics'] ), false, true );
}

/**
 * The category buttons' own look (Settings → Appearance → Categories, chips_…)
 * or the filter buttons' (Settings → Appearance → Filters, filt_…) as the menu
 * tabs' settings: in the place of tabs_…, so the tabs' code (cmm_tab_style(),
 * cmm_tab_colors(), the CSS variables, the settings cards) serves them as well.
 *
 * @param array|null $s Settings.
 * @param string     $p chips | filt.
 * @return array
 */
function cmm_chips_view( $s = null, $p = 'chips' ) {
	$s   = $s ? $s : cmm_settings();
	$pre = ( 'filt' === $p ? 'filt' : 'chips' ) . '_';
	foreach ( $s as $k => $v ) {
		if ( 0 === strpos( $k, $pre ) && $pre . 'mode' !== $k ) {
			$s[ 'tabs_' . substr( $k, strlen( $pre ) ) ] = $v;
		}
	}
	$s['tabs_of'] = rtrim( $pre, '_' ); // Whose look: cmm_tab_style().
	return $s;
}

/**
 * Texts of the menu whose font can be set (Settings → Appearance → Fonts →
 * Typography): key => [ label, CSS selectors ]. One line here adds the row in
 * the settings and its CSS on the website.
 *
 * @return array
 */
function cmm_type_elements() {
	$items = array(
		// dishes: set under Appearance → Dish cards → Content of the cards (the dish window takes them too, unless it has its own).
		'name'  => array( __( 'Dish name', 'restaurant-menu-manager' ), '.cmm .cmm-dish__name, .cmm-dmodal .cmm-dish__name', 'dishes' ),
		'desc'  => array( __( 'Description', 'restaurant-menu-manager' ), '.cmm .cmm-dish__desc, .cmm-dmodal .cmm-dish__desc', 'dishes' ),
		'price' => array( __( 'Price', 'restaurant-menu-manager' ), '.cmm .cmm-dish__price, .cmm-dmodal .cmm-dish__price, .cmm .cmm-fixed-price', 'dishes' ),
		// menu: set under Appearance → Menu (the name and the description of a menu), not under Fonts.
		'menutitle' => array( __( 'Name of the menu', 'restaurant-menu-manager' ), '.cmm .cmm-title, .cmm .cmm-multi__title', 'menu' ),
		'menudesc'  => array( __( 'Description of the menu', 'restaurant-menu-manager' ), '.cmm .cmm-intro', 'menu' ),
		// cats: set under Appearance → Categories (the name, the description), not under Fonts.
		'cat'     => array( __( 'Category name', 'restaurant-menu-manager' ), '.cmm .cmm-cat__title', 'cats' ),
		'catdesc' => array( __( 'Description of a category', 'restaurant-menu-manager' ), '.cmm .cmm-cat__desc', 'cats' ),
		// fx: set under Appearance → Complex menu (shown as a category: the name and description of the menu).
		'fxcat'     => array( __( 'Name of the complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fx-category .cmm-cat__title', 'fx' ),
		'fxcatdesc' => array( __( 'Description of the complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fx-category .cmm-cat__desc', 'fx' ),
		// fx: its dishes and its price (Appearance → Complex menu → Content of the dishes; empty: as the dish cards).
		'fxname'    => array( __( 'Name of a dish in a complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fixed .cmm-dish__name', 'fx' ),
		'fxprice'   => array( __( 'Price of a complex menu', 'restaurant-menu-manager' ), '.cmm .cmm-fixed .cmm-fixed-price', 'fx' ),
		'fxdesc'    => array( __( 'Description of a dish in a complex menu', 'restaurant-menu-manager' ), '.cmm.cmm--fixed .cmm-dish__desc', 'fx' ),
		// cart: set under Appearance → Cart → Icon (the text of the cart icon, anywhere on the website).
		'carticon' => array( __( 'Text of the cart icon', 'restaurant-menu-manager' ), '.cmm-carticon .cmm-carticon__text', 'cart' ),
		// Appearance → Cart → Look of the cart.
		'carttitle' => array( __( 'Title of the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-drawer__title, .cmm-drawer .cmm-drawer__title', 'cart' ),
		'cartname'  => array( __( 'Name of a dish in the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-line__name', 'cart' ),
		'cartprice' => array( __( 'Price of a dish in the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-line__total', 'cart' ),
		'carttotal' => array( __( 'Total of the cart', 'restaurant-menu-manager' ), '.cmm-cartpane .cmm-total-row--grand', 'cart' ),
	);
	return apply_filters( 'cmm_type_elements', $items );
}

/**
 * What can be set for each text. 'dev': a value on each screen.
 *
 * @return array prop => [ CSS property, on each screen ].
 */
function cmm_type_props() {
	return array(
		'font'      => array( 'font-family', false ), // '' | main | heading.
		'size'      => array( 'font-size', true ),    // px.
		'weight'    => array( 'font-weight', true ),
		'transform' => array( 'text-transform', true ),
		'style'     => array( 'font-style', true ),   // normal | italic.
		'line'      => array( 'line-height', true ),  // Number, e.g. 1.4.
	);
}

/**
 * Allowed values of the lists ('' = as now).
 *
 * @return array prop => [ values ].
 */
function cmm_type_choices() {
	return array(
		'font'      => array( 'main', 'heading' ),
		'weight'    => array( '300', '400', '500', '600', '700', '800' ),
		'transform' => array( 'none', 'uppercase', 'capitalize' ),
		'style'     => array( 'normal', 'italic' ),
	);
}

/**
 * Settings keys of the typography, all empty (= as now): type_{element}_{prop}.
 *
 * @return array
 */
function cmm_type_defaults() {
	$out = array();
	foreach ( array_keys( cmm_type_elements() ) as $el ) {
		foreach ( cmm_type_props() as $prop => $meta ) {
			$out[ 'type_' . $el . '_' . $prop ] = $meta[1] ? array( 'd' => '', 't' => '', 'm' => '' ) : '';
		}
	}
	$out['type_price_color'] = ''; // Colour of the prices ('' = the main colour).
	$out['type_name_color']  = ''; // Colour of the dish names ('' = the text colour).
	$out['type_desc_color']  = ''; // Colour of the description, ingredients, allergens ('' = the muted colour).
	$out['type_fxname_color'] = ''; // The same of a complex menu's dishes ('' = the dish cards').
	$out['type_fxdesc_color'] = '';
	$out['type_fxprice_color'] = ''; // The complex menu's price ('' = as the dish cards' price).
	return $out;
}

/**
 * One typography value made safe for CSS ('' = not set).
 *
 * @param string $prop  Prop of cmm_type_props().
 * @param string $value Saved value.
 * @return string
 */
function cmm_type_value( $prop, $value ) {
	$value   = trim( (string) $value );
	$choices = cmm_type_choices();
	if ( '' === $value ) {
		return '';
	}
	if ( isset( $choices[ $prop ] ) ) {
		return in_array( $value, $choices[ $prop ], true ) ? $value : '';
	}
	if ( ! is_numeric( $value ) ) {
		return '';
	}
	if ( 'size' === $prop ) {
		return (string) max( 8, min( 80, (int) round( (float) $value ) ) );
	}
	return (string) max( 0.8, min( 3, round( (float) $value, 2 ) ) ); // line.
}

/**
 * CSS of the typography: only what is set; tablet (up to 1024 px) and phone
 * (up to 600 px) only where they differ. Added after the design's stylesheet,
 * so it wins over the design.
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_type_css( $s = null ) {
	$s     = $s ? $s : cmm_settings();
	$fonts = array( 'main' => 'var(--cmm-font, inherit)', 'heading' => 'var(--cmm-heading-font, inherit)' );
	$rules = array( 'd' => '', 't' => '', 'm' => '' );
	// A headings font of its own; “as on the website”: nothing, the theme's headings font stays.
	$heading = cmm_font_stack( isset( $s['heading_font'] ) ? $s['heading_font'] : '', $s );
	if ( '' !== $heading ) {
		// The dish window is outside the menu (no variables there): the font itself.
		$rules['d'] .= '.cmm h2,.cmm h3,.cmm h4,.cmm h5,.cmm-dmodal .cmm-dish__name{font-family:' . $heading . '}';
	}
	$fonts['main']    = cmm_font_stack( isset( $s['font_family'] ) ? $s['font_family'] : '', $s );
	$fonts['main']    = '' !== $fonts['main'] ? $fonts['main'] : 'inherit';
	$fonts['heading'] = $heading; // '' = the theme's: see below.
	// The headings font “as on the website”: the theme gives it only to its headings (h2, h3).
	// The other texts set to it (prices, labels on pictures, the cart) take the font the
	// theme's headings have, found by cmm_theme_heading_js() on the page: until then, as now.
	$theme = '' === $heading;
	$th    = '';
	$pre   = static function ( $sel ) {
		return implode( ',', array_map( static function ( $one ) {
			return '.cmm-th ' . trim( $one );
		}, explode( ',', $sel ) ) );
	};
	foreach ( cmm_type_elements() as $el => $meta ) {
		$decl = array( 'd' => '', 't' => '', 'm' => '' );
		foreach ( cmm_type_props() as $prop => $p ) {
			$key = 'type_' . $el . '_' . $prop;
			$raw = isset( $s[ $key ] ) ? $s[ $key ] : '';
			if ( ! $p[1] ) {
				$v = cmm_type_value( $prop, is_scalar( $raw ) ? $raw : '' );
				if ( $theme && 'font' === $prop && 'heading' === $v ) {
					$th .= $pre( $meta[1] ) . '{font-family:var(--cmm-theme-heading)}';
					continue;
				}
				if ( '' !== $v && ( 'font' !== $prop || '' !== $fonts[ $v ] ) ) {
					$decl['d'] .= $p[0] . ':' . ( 'font' === $prop ? $fonts[ $v ] : $v ) . ';';
				}
				continue;
			}
			foreach ( cmm_dev_values( $raw ) as $dev => $one ) {
				$v = cmm_type_value( $prop, $one );
				if ( '' !== $v ) {
					$decl[ $dev ] .= $p[0] . ':' . $v . ( 'size' === $prop ? 'px' : '' ) . ';';
					if ( 'line' === $prop ) {
						$decl[ $dev ] .= '--cmm-type-lh:' . $v . ';'; // The cut description counts its lines with it.
					}
				}
			}
		}
		foreach ( $decl as $dev => $d ) {
			if ( '' !== $d ) {
				$rules[ $dev ] .= $meta[1] . '{' . $d . '}';
			}
		}
	}
	if ( $theme ) {
		$rules['d'] .= '.cmm-th .cmm,.cmm-th .cmm-dmodal,.cmm-th .cmm-drawer{--cmm-heading-font:var(--cmm-theme-heading)}' . $th;
	}
	// Colour of the prices: the dishes, the dish window, a menu's fixed price (on a photo: its round label too).
	$pc = isset( $s['type_price_color'] ) ? cmm_sanitize_color( $s['type_price_color'] ) : '';
	if ( $pc ) {
		$rules['d'] .= '.cmm .cmm-dish__price,.cmm-dmodal .cmm-dish__price,.cmm .cmm-fixed-price strong,.cmm--gs-overlay.cmm--price-img .cmm-dish:has(.cmm-dish__img) .cmm-dish__price{color:' . $pc . '}';
	}
	// Colour of the dish names and of their texts (description, ingredients, allergens): the cards and the dish window
	// (its own colours are stronger); on a photo (Text over the photo) they stay white.
	foreach ( array( 'type_name_color' => '.cmm .cmm-dish__name,.cmm-dmodal .cmm-dish__name', 'type_desc_color' => '.cmm :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens),.cmm-dmodal :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens)', 'type_fxname_color' => '.cmm.cmm--fixed .cmm-dish__name', 'type_fxdesc_color' => '.cmm.cmm--fixed :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens)', 'type_fxprice_color' => '.cmm .cmm-fixed .cmm-fixed-price strong' ) as $k => $sel ) {
		$c = isset( $s[ $k ] ) ? cmm_sanitize_color( $s[ $k ] ) : '';
		if ( $c ) {
			$rules['d'] .= $sel . '{color:' . $c . '}';
		}
	}
	return $rules['d'] .
		( '' !== $rules['t'] ? '@media (max-width:1024px){' . $rules['t'] . '}' : '' ) .
		( '' !== $rules['m'] ? '@media (max-width:600px){' . $rules['m'] . '}' : '' );
}

/**
 * What the category buttons do (Settings → Appearance → Categories).
 *
 * @return array key => label.
 */
function cmm_cat_modes() {
	return array(
		'filter' => __( 'Filter: only the chosen category', 'restaurant-menu-manager' ),
		'scroll' => __( 'Filter and scroll to the dishes', 'restaurant-menu-manager' ),
		'anchor' => __( 'Scroll to the category (all stay)', 'restaurant-menu-manager' ),
	);
}

/**
 * What the category buttons do now (an unknown value: filter).
 *
 * @param array|null $s Settings (null: the saved ones).
 * @return string filter | scroll | anchor.
 */
function cmm_cat_mode( $s = null ) {
	$s = null === $s ? cmm_settings() : $s;
	return isset( $s['cat_mode'] ) && is_string( $s['cat_mode'] ) && isset( cmm_cat_modes()[ $s['cat_mode'] ] ) ? $s['cat_mode'] : 'filter';
}

/**
 * The space at the top of the category buttons on each screen, in px (0–300):
 * an empty tablet / phone value is the larger screen's. An older single number
 * is the computer's.
 *
 * @param array|null $s Settings (null: the saved ones).
 * @return array d / t / m => int.
 */
function cmm_cat_offsets( $s = null ) {
	$s   = null === $s ? cmm_settings() : $s;
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['cat_offset'] ) ? $s['cat_offset'] : '', '0' ) as $dev => $one ) {
		$out[ $dev ] = is_numeric( $one ) ? max( 0, min( 300, (int) $one ) ) : 0;
	}
	return $out;
}

/**
 * What a click on a menu can do (Settings → Appearance → Choosing a menu → Behaviour).
 *
 * @return array key => label.
 */
function cmm_menu_modes() {
	return array(
		'filter' => __( 'Filter: only the chosen menu', 'restaurant-menu-manager' ),
		'anchor' => __( 'Scroll to the menu (all stay)', 'restaurant-menu-manager' ),
	);
}

/**
 * What a click on a menu does now (an unknown value: filter).
 *
 * @param array|null $s Settings (null: the saved ones).
 * @return string filter | anchor.
 */
function cmm_menu_mode( $s = null ) {
	$s = null === $s ? cmm_settings() : $s;
	return isset( $s['menunav_mode'] ) && is_string( $s['menunav_mode'] ) && isset( cmm_menu_modes()[ $s['menunav_mode'] ] ) ? $s['menunav_mode'] : 'filter';
}

/**
 * The space above the menu choice while it stays at the top, on each screen: its own (an empty tablet / phone: the
 * larger screen's), else the categories' (cmm_cat_offsets()). None of its own: [] (as the categories').
 *
 * @param array|null $s Settings (null: the saved ones).
 * @return array d | t | m => px, or [].
 */
function cmm_menu_offsets( $s = null ) {
	$s   = null === $s ? cmm_settings() : $s;
	$own = cmm_dev_values( isset( $s['menunav_offset'] ) ? $s['menunav_offset'] : '' );
	if ( ! array_filter( $own, 'is_numeric' ) ) {
		return array();
	}
	$cat  = cmm_cat_offsets( $s );
	$out  = array();
	$prev = null;
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$prev        = is_numeric( $own[ $dev ] ) ? max( 0, min( 300, (int) $own[ $dev ] ) ) : $prev;
		$out[ $dev ] = null === $prev ? $cat[ $dev ] : $prev;
	}
	return $out;
}

/**
 * Layouts of the menus as pictures (Settings → Appearance).
 *
 * @return array key => label.
 */
function cmm_menu_tile_layouts() {
	// The name beside the picture (under, above) or on it: its shade, box and place are settings
	// (the darkened, white-pill and coloured-box layouts from before: cmm_tile_migrate()).
	return array(
		'below'   => __( 'Name under the picture', 'restaurant-menu-manager' ),
		'above'   => __( 'Name above the picture', 'restaurant-menu-manager' ),
		'bottom'  => __( 'Name on the picture', 'restaurant-menu-manager' ),
	);
}

/**
 * Ratios of the menu pictures (Settings → Appearance).
 *
 * @return array value (CSS aspect-ratio, 'auto' = as the layout) => label.
 */
function cmm_tile_layout_ratio( $tile ) {
	return in_array( $tile, array( 'bottom', 'overlay', 'pill', 'badge' ), true ) ? array( 4, 5 ) : array( 4, 3 ); // The name on the picture: a taller picture.
}

/**
 * A switch on each screen (the search button, the dish window's photo):
 * computer, tablet, phone. One value from before: on every screen; an empty
 * tablet / phone: as the larger screen.
 *
 * @param mixed $v The saved value.
 * @return bool[] d | t | m => on.
 */
function cmm_dev_bools( $v ) {
	$v   = is_array( $v ) ? $v : array( 'd' => $v, 't' => $v, 'm' => $v );
	$out = array();
	$on  = false;
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$one         = isset( $v[ $dev ] ) && is_scalar( $v[ $dev ] ) ? (string) $v[ $dev ] : '';
		$on          = '' === $one ? $on : ! empty( $one );
		$out[ $dev ] = $on;
	}
	return $out;
}

/**
 * The search button on each screen (cmm_dev_bools()).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => bool.
 */
function cmm_search_btn_devs( $s ) {
	return cmm_dev_bools( isset( $s['search_button'] ) ? $s['search_button'] : 0 );
}

/**
 * The colour of the overlay of the pictures: a colour, or a number from before
 * (how dark, %: black so transparent).
 *
 * @param mixed $v Saved value.
 * @return string A colour or ''.
 */
function cmm_overlay_color( $v ) {
	if ( is_numeric( $v ) ) {
		$a = round( max( 0, min( 90, (float) $v ) ) / 100, 2 );
		return 'rgba(0,0,0,' . $a . ')';
	}
	return cmm_sanitize_color( $v );
}

/**
 * The layouts of the pictures from before (darkened, name in a white pill, name in a
 * coloured box) as “Name on the picture” with the settings that draw them. Only empty
 * fields are filled, so own values stay.
 *
 * @param array  $s      Settings.
 * @param string $prefix menus_ (the menu pictures) or cats_ (the category pictures).
 * @return array
 */
function cmm_tile_migrate( $s, $prefix = 'menus_' ) {
	// One setting of the corners of both boxes from before: the name's and the number's.
	if ( ! empty( $s[ $prefix . 'badge_corners' ] ) ) {
		foreach ( array( 'name', 'count' ) as $k ) {
			if ( empty( $s[ $prefix . $k . '_corners' ] ) ) {
				$s[ $prefix . $k . '_corners' ] = $s[ $prefix . 'badge_corners' ];
			}
		}
	}
	unset( $s[ $prefix . 'badge_corners' ] );
	$tile = isset( $s[ $prefix . 'tile' ] ) ? (string) $s[ $prefix . 'tile' ] : '';
	if ( ! in_array( $tile, array( 'overlay', 'pill', 'badge' ), true ) ) {
		return $s;
	}
	$text   = cmm_sanitize_color( isset( $s['text_color'] ) ? $s['text_color'] : '' );
	$accent = cmm_sanitize_color( isset( $s['accent_color'] ) ? $s['accent_color'] : '' );
	$set    = array(
		'cap_valign'    => 'center',
		'cap_align'     => array( 'd' => 'center' ),
		'name_transform' => array( 'd' => 'uppercase' ),
		'name_letter'   => array( 'd' => '0.6' ),
	);
	if ( 'overlay' === $tile ) {
		$set['name_size'] = array( 'd' => '17' );
	} elseif ( 'pill' === $tile ) {
		$set += array(
			'name_bg'           => '#ffffff',
			'name_corners'      => 'round',
			'name_color'        => $text ? $text : '#222222',
			'name_color_active' => $accent ? $accent : '#b5651d',
		);
	} else {
		$set += array(
			'name_bg'    => $accent ? $accent : '#b5651d',
			'name_color' => '#ffffff',
			'count_bg'   => 'rgba(0,0,0,0.55)',
		);
	}
	foreach ( $set as $k => $v ) {
		$cur = isset( $s[ $prefix . $k ] ) ? $s[ $prefix . $k ] : '';
		if ( is_array( $v ) ) {
			$cur = cmm_dev_values( $cur );
			if ( '' === $cur['d'] ) {
				$cur['d'] = $v['d'];
			}
			$s[ $prefix . $k ] = $cur;
		} elseif ( '' === (string) $cur ) {
			$s[ $prefix . $k ] = $v;
		}
	}
	$s[ $prefix . 'shade' ] = 'badge' === $tile ? 'none' : 'flat';
	$s[ $prefix . 'tile' ]  = 'bottom';
	return $s;
}

/**
 * The own aspect-ratio of the menu (or category) pictures on each screen:
 * d / t / m => [ width, height ], or [ '', '' ] where not set (a screen
 * takes the larger one's, the computer the layout's). From before: a ratio
 * of the list ('16/9') or one own pair ('custom' with two numbers).
 *
 * @param array $s Settings (menus_…).
 * @return array
 */
function cmm_tile_ratio_pairs( $s ) {
	$out   = array_fill_keys( array( 'd', 't', 'm' ), array( '', '' ) );
	$ratio = isset( $s['menus_ratio'] ) ? (string) $s['menus_ratio'] : 'auto';
	if ( preg_match( '~^(\d+)/(\d+)$~', $ratio, $m ) ) {
		$out['d'] = array( max( 1, min( 50, (int) $m[1] ) ), max( 1, min( 50, (int) $m[2] ) ) );
		return $out;
	}
	if ( 'custom' !== $ratio ) {
		return $out;
	}
	$w = cmm_dev_values( isset( $s['menus_ratio_w'] ) ? $s['menus_ratio_w'] : '' );
	$h = cmm_dev_values( isset( $s['menus_ratio_h'] ) ? $s['menus_ratio_h'] : '' );
	foreach ( $out as $dev => $pair ) {
		if ( absint( $w[ $dev ] ) > 0 && absint( $h[ $dev ] ) > 0 ) {
			$out[ $dev ] = array( max( 1, min( 50, absint( $w[ $dev ] ) ) ), max( 1, min( 50, absint( $h[ $dev ] ) ) ) );
		}
	}
	return $out;
}

/**
 * Ratios of the menu pictures of the list (before the two numbers; still read
 * from backups and the categories' pictures).
 *
 * @return array
 */
function cmm_menu_tile_ratios() {
	return array(
		'auto' => __( 'As the layout', 'restaurant-menu-manager' ),
		'1/1'  => __( 'Square 1:1', 'restaurant-menu-manager' ),
		'4/3'  => __( 'Landscape 4:3', 'restaurant-menu-manager' ),
		'3/2'  => __( 'Landscape 3:2', 'restaurant-menu-manager' ),
		'16/9' => __( 'Wide 16:9', 'restaurant-menu-manager' ),
		'4/5'  => __( 'Portrait 4:5', 'restaurant-menu-manager' ),
		'3/4'  => __( 'Portrait 3:4', 'restaurant-menu-manager' ),
		'2/3'  => __( 'Portrait 2:3', 'restaurant-menu-manager' ),
		'custom' => __( 'Own (width : height)', 'restaurant-menu-manager' ),
	);
}

/**
 * Designs of the menu on the website (Settings → Appearance).
 *
 * A design is a stylesheet in assets/designs/{key}.css for the same HTML
 * (the wrapper gets the class "cmm-design-{key}"). Colours, fonts and the
 * layouts (list, cards, compact) apply to every design.
 *
 * @return array key => [ name, description, file (relative to assets/) ].
 */
function cmm_designs() {
	$designs = array(
		'classic' => array(
			'name'        => __( 'Classic', 'restaurant-menu-manager' ),
			'description' => __( 'Calm and warm: categories with a line under the heading, dishes in soft cards or a list, prices on the right, a search field and filters at the top.', 'restaurant-menu-manager' ),
			'file'        => 'designs/classic.css',
		),
	);
	/**
	 * Filters the designs of the menu on the website.
	 *
	 * A design from another plugin or the theme may give 'url' (full URL of
	 * its stylesheet) instead of 'file'.
	 *
	 * @param array $designs key => [ name, description, file|url ].
	 */
	return apply_filters( 'cmm_designs', $designs );
}

/**
 * Key of the chosen design (falls back to "classic").
 *
 * @return string
 */
function cmm_design() {
	$designs = cmm_designs();
	$key     = (string) cmm_setting( 'design' );
	return isset( $designs[ $key ] ) ? $key : 'classic';
}

/**
 * Current settings merged with defaults.
 */
function cmm_settings() {
	static $saved_was    = null;
	static $defaults_was = null;
	static $merged       = null;
	$saved    = get_option( 'cmm_settings', array() );
	$saved    = is_array( $saved ) ? $saved : array();
	$defaults = cmm_default_settings();
	// The same saved settings and defaults as last time: the same result.
	if ( null === $merged || $saved !== $saved_was || $defaults !== $defaults_was ) {
		$saved_was    = $saved;
		$defaults_was = $defaults;
		// The name on the picture saved before its overlay could be chosen: its gradient, as then.
		foreach ( array( 'menus_', 'cats_' ) as $p ) {
			if ( isset( $saved[ $p . 'tile' ] ) && 'bottom' === $saved[ $p . 'tile' ] && ! isset( $saved[ $p . 'shade' ] ) ) {
				$saved[ $p . 'shade' ] = 'gradient';
			}
		}
		$saved        = cmm_menus_preset_migrate( cmm_menus_preset_migrate( $saved ), 'cats_' );
		$saved        = cmm_button_migrate( $saved ); // The buttons' frame from before: its box of four.
		$saved        = cmm_grid_migrate( cmm_catimg_migrate( cmm_dm_migrate( cmm_cat_view_migrate( $saved ) ) ) ); // The look of the categories chosen as before; the dish window “Text only”.
		$merged       = cmm_tile_migrate( cmm_tile_migrate( wp_parse_args( $saved, $defaults ) ), 'cats_' ); // The pictures' layouts from before.
		$merged       = cmm_filt_migrate( $merged ); // The filter buttons as the category buttons from before.
	}
	return $merged;
}

/**
 * Single setting.
 *
 * @param string $key Key.
 */
function cmm_setting( $key ) {
	$s = cmm_settings();
	return isset( $s[ $key ] ) ? $s[ $key ] : null;
}

/**
 * The 14 EU allergens (Norwegian labels, translatable).
 */
function cmm_allergens() {
	return array(
		'gluten'     => __( 'Gluten', 'restaurant-menu-manager' ),
		'skalldyr'   => __( 'Crustaceans', 'restaurant-menu-manager' ),
		'egg'        => __( 'Eggs', 'restaurant-menu-manager' ),
		'fisk'       => __( 'Fish', 'restaurant-menu-manager' ),
		'peanotter'  => __( 'Peanuts', 'restaurant-menu-manager' ),
		'soya'       => __( 'Soy', 'restaurant-menu-manager' ),
		'melk'       => __( 'Milk', 'restaurant-menu-manager' ),
		'notter'     => __( 'Nuts', 'restaurant-menu-manager' ),
		'selleri'    => __( 'Celery', 'restaurant-menu-manager' ),
		'sennep'     => __( 'Mustard', 'restaurant-menu-manager' ),
		'sesam'      => __( 'Sesame seeds', 'restaurant-menu-manager' ),
		'sulfitt'    => __( 'Sulphur dioxide and sulphites', 'restaurant-menu-manager' ),
		'lupin'      => __( 'Lupin', 'restaurant-menu-manager' ),
		'blotdyr'    => __( 'Molluscs', 'restaurant-menu-manager' ),
	);
}

/**
 * Diet labels.
 */
function cmm_diets() {
	return array(
		'vegetarian'  => __( 'Vegetarian', 'restaurant-menu-manager' ),
		'vegan'       => __( 'Vegan', 'restaurant-menu-manager' ),
		'glutenfree'  => __( 'Gluten-free', 'restaurant-menu-manager' ),
		'lactosefree' => __( 'Lactose-free', 'restaurant-menu-manager' ),
	);
}

/**
 * Price units: key => [label shown in admin, suffix shown after a price].
 */
function cmm_units() {
	return array(
		'person'  => array(
			'label'  => __( 'Per person / cover', 'restaurant-menu-manager' ),
			'suffix' => __( 'per person', 'restaurant-menu-manager' ),
			'qty'    => __( 'persons', 'restaurant-menu-manager' ),
		),
		'piece'   => array(
			'label'  => __( 'Per piece', 'restaurant-menu-manager' ),
			'suffix' => __( 'per piece', 'restaurant-menu-manager' ),
			'qty'    => __( 'pcs', 'restaurant-menu-manager' ),
		),
		'portion' => array(
			'label'  => __( 'Per portion', 'restaurant-menu-manager' ),
			'suffix' => __( 'per portion', 'restaurant-menu-manager' ),
			'qty'    => __( 'portions', 'restaurant-menu-manager' ),
		),
		'kg'      => array(
			'label'  => __( 'Per kilo', 'restaurant-menu-manager' ),
			'suffix' => __( 'per kg', 'restaurant-menu-manager' ),
			'qty'    => __( 'kg', 'restaurant-menu-manager' ),
		),
		'order'   => array(
			'label'  => __( 'Fixed price (per order)', 'restaurant-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'restaurant-menu-manager' ),
		),
		'request' => array(
			'label'  => __( 'Price on request', 'restaurant-menu-manager' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'restaurant-menu-manager' ),
		),
	);
}

/**
 * Validate a unit key.
 *
 * @param string $unit Unit.
 */
function cmm_unit( $unit ) {
	$units = cmm_units();
	return isset( $units[ $unit ] ) ? $unit : 'person';
}

/**
 * Format a money amount according to settings.
 *
 * @param float $amount Amount.
 */
function cmm_money( $amount ) {
	$s        = cmm_settings();
	$amount   = (float) $amount;
	$decimals = (int) $s['decimals'];
	if ( 0 === $decimals && abs( $amount - round( $amount ) ) > 0.004 ) {
		$decimals = 2;
	}
	$num = number_format( $amount, $decimals, ',', "\u{00A0}" );
	switch ( $s['currency_position'] ) {
		case 'before':
			return $s['currency'] . "\u{00A0}" . $num;
		case 'dash':
			return ( $decimals ? $num : $num . ',-' );
		default:
			return $num . "\u{00A0}" . $s['currency'];
	}
}

/**
 * Human price label, e.g. "fra 249 kr per person".
 *
 * @param float|null $price Price.
 * @param string     $unit  Unit.
 * @param bool       $from  Show "fra".
 */
function cmm_price_label( $price, $unit, $from = false ) {
	if ( 'request' === $unit || null === $price || '' === $price ) {
		return __( 'Price on request', 'restaurant-menu-manager' );
	}
	$units = cmm_units();
	$label = cmm_money( $price );
	if ( $from ) {
		/* translators: %s: price */
		$label = sprintf( __( 'from %s', 'restaurant-menu-manager' ), $label );
	}
	$suffix = isset( $units[ $unit ] ) ? $units[ $unit ]['suffix'] : '';
	return trim( $label . ( $suffix ? ' ' . $suffix : '' ) );
}

/**
 * Parse a user-entered decimal ("249,50", "1 249") to float or null.
 *
 * @param mixed $value Value.
 */
function cmm_parse_decimal( $value ) {
	if ( null === $value ) {
		return null;
	}
	if ( is_int( $value ) || is_float( $value ) ) {
		$value = (string) $value;
	}
	if ( ! is_scalar( $value ) ) {
		return null;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return null;
	}
	$value = str_replace( array( ' ', "\u{00A0}", 'kr', ',-' ), '', $value );
	$value = str_replace( ',', '.', $value );
	if ( ! is_numeric( $value ) ) {
		return null;
	}
	// The price columns are DECIMAL(10,2): a larger number would not be saved at all.
	return max( -CMM_MAX_DECIMAL, min( CMM_MAX_DECIMAL, round( (float) $value, 2 ) ) );
}

/**
 * Parse a CSV/array list of keys, keeping only allowed ones.
 *
 * @param mixed $value   Value.
 * @param array $allowed Allowed keys.
 */
function cmm_parse_keys( $value, $allowed ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	$value = array_map( 'sanitize_key', (array) $value );
	return array_values( array_intersect( array_unique( $value ), array_keys( $allowed ) ) );
}

/**
 * Parse a list of positive integer ids.
 *
 * @param mixed $value Value.
 */
function cmm_parse_ids( $value ) {
	if ( is_string( $value ) ) {
		$value = explode( ',', $value );
	}
	$out = array();
	foreach ( (array) $value as $v ) {
		// A whole positive number only: absint() would turn "-5" into 5, another id.
		if ( is_int( $v ) ? $v > 0 : ( is_string( $v ) && ctype_digit( trim( $v ) ) && (int) $v > 0 ) ) {
			$out[] = (int) $v;
		}
	}
	return array_values( array_unique( $out ) );
}

/**
 * Sanitize a Y-m-d date or return null.
 *
 * @param mixed $value Value.
 */
function cmm_parse_date( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $value, $m ) ) {
		$value = sprintf( '%04d-%02d-%02d', $m[3], $m[2], $m[1] );
	}
	if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
		return null;
	}
	$parts = array_map( 'intval', explode( '-', $value ) );
	return checkdate( $parts[1], $parts[2], $parts[0] ) ? $value : null;
}

/**
 * Sanitize a HH:MM time or return ''.
 *
 * @param mixed $value Value.
 */
function cmm_parse_time( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d{1,2})[:.](\d{2})$/', $value, $m ) && (int) $m[1] < 24 && (int) $m[2] < 60 ) {
		return sprintf( '%02d:%02d', $m[1], $m[2] );
	}
	return '';
}

/**
 * Current time in the site timezone.
 */
function cmm_now() {
	return new DateTimeImmutable( 'now', wp_timezone() );
}

/**
 * Current user can manage menus.
 */
function cmm_can_manage() {
	return current_user_can( 'cmm_manage_menu' ) || current_user_can( 'manage_options' );
}

/**
 * Current user can change the plugin settings (and import / export).
 */
function cmm_can_manage_settings() {
	return current_user_can( 'cmm_manage_settings' ) || current_user_can( 'manage_options' );
}

/**
 * Translate a dynamic string through WPML String Translation (if active).
 *
 * @param string $value Original value.
 * @param string $name  String name, e.g. "dish_12_name".
 */
function cmm_t( $value, $name ) {
	if ( '' === (string) $value ) {
		return $value;
	}
	return apply_filters( 'wpml_translate_single_string', $value, 'Restaurant Menu Manager', $name );
}

/**
 * Register a dynamic string with WPML String Translation (if active).
 *
 * @param string $name  String name.
 * @param string $value Value.
 */
function cmm_register_string( $name, $value ) {
	if ( '' !== (string) $value ) {
		do_action( 'wpml_register_single_string', 'Restaurant Menu Manager', $name, $value );
	}
}

/**
 * A box of four values per screen (the frame's sides: top, right, bottom,
 * left; the corners: top left, top right, bottom right, bottom left), as
 * Settings → Appearance keeps it: [ 'd' => [4], 't' => [4], 'm' => [4] ].
 * Tablet and phone: '' = as the larger screen. An older single number
 * (before 2026-11-29) is the four of the computer.
 *
 * @param mixed $value Saved value.
 * @param int   $max   Largest number.
 * @return array
 */
function cmm_box_value( $value, $max ) {
	if ( ! is_array( $value ) ) {
		$one   = '' === (string) $value ? '' : max( 0, min( $max, (int) $value ) );
		$value = array( 'd' => array_fill( 0, 4, $one ) );
	}
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$parts = isset( $value[ $dev ] ) ? (array) $value[ $dev ] : array(); // By the number of the place, not the order.
		for ( $i = 0; $i < 4; $i++ ) {
			$v                 = isset( $parts[ $i ] ) ? trim( (string) $parts[ $i ] ) : '';
			$out[ $dev ][ $i ] = '' === $v || ! is_numeric( $v ) ? '' : max( 0, min( $max, (int) $v ) );
		}
	}
	return $out;
}

/**
 * The numbers a box draws on each screen: the computer's empty ones are
 * $empty, the tablet's and the phone's empty ones the larger screen's.
 *
 * @param array $box   cmm_box_value().
 * @param int   $empty For an empty computer value.
 * @return array 'd' | 't' | 'm' => [4 numbers].
 */
function cmm_box_resolved( $box, $empty ) {
	$out  = array();
	$prev = array_fill( 0, 4, (int) $empty );
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		foreach ( $box[ $dev ] as $i => $v ) {
			$out[ $dev ][ $i ] = '' === $v ? $prev[ $i ] : (int) $v;
		}
		$prev = $out[ $dev ];
	}
	return $out;
}

/**
 * The corners of the menu pictures (cmm_box_value()). An empty computer
 * corner is from before 2026-11-30, when it meant “as Colours and fonts”
 * (saving keeps a number there now: empty = 0), so it gets that number.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_menus_radius( $s ) {
	$units = cmm_box_units( $s['menus_radius_unit'] );
	$box   = cmm_box_clamp( cmm_box_value( $s['menus_radius'], cmm_radius_max() ), $units, 50 );
	foreach ( $box['d'] as $i => $r ) {
		if ( '' === $r ) {
			$box['d'][ $i ] = '%' === $units[ $i ] ? 0 : max( 0, min( 100, (int) $s['radius'] ) );
		}
	}
	return $box;
}

/**
 * The units of a box's four numbers: 'px' or '%' each (one value from
 * before 2026-11-30: the four).
 *
 * @param mixed $value Saved value.
 * @return array 4 units.
 */
function cmm_box_units( $value ) {
	$value = is_array( $value ) ? $value : array_fill( 0, 4, $value ); // By the number of the place, not the order.
	$out   = array();
	for ( $i = 0; $i < 4; $i++ ) {
		$out[] = isset( $value[ $i ] ) && '%' === $value[ $i ] ? '%' : 'px';
	}
	return $out;
}

/**
 * A box's numbers in % at most $max.
 *
 * @param array $box   cmm_box_value().
 * @param array $units cmm_box_units().
 * @param int   $max   Largest %.
 * @return array
 */
function cmm_box_clamp( $box, $units, $max ) {
	foreach ( $box as $dev => $parts ) {
		foreach ( $parts as $i => $v ) {
			if ( '' !== $v && '%' === $units[ $i ] ) {
				$box[ $dev ][ $i ] = min( $max, (int) $v );
			}
		}
	}
	return $box;
}

/**
 * Where the search looks (Settings → Appearance → Search).
 *
 * @return array key => label.
 */
function cmm_search_fields() {
	return array(
		'name'        => __( 'Name of the dish', 'restaurant-menu-manager' ),
		'ingredients' => __( 'Ingredients', 'restaurant-menu-manager' ),
		'description' => __( 'Description', 'restaurant-menu-manager' ),
		'category'    => __( 'Category', 'restaurant-menu-manager' ),
		'allergens'   => __( 'Allergens', 'restaurant-menu-manager' ),
	);
}

/**
 * Simple accent-insensitive lower-casing for search keys.
 *
 * @param string $text Text.
 */
function cmm_search_key( $text ) {
	$text = wp_strip_all_tags( (string) $text );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text ) : strtolower( $text );
	return trim( preg_replace( '/\s+/', ' ', $text ) );
}

/**
 * Asset version: plugin version + file modification time (busts browser cache after updates).
 *
 * @param string $file Path relative to the plugin's assets folder.
 */
function cmm_asset_ver( $file ) {
	$path = CMM_DIR . 'assets/' . $file;
	return CMM_VERSION . ( file_exists( $path ) ? '.' . filemtime( $path ) : '' );
}

/**
 * A colour from the colour pickers: "#rrggbb", or "rgba(r,g,b,a)" when it is
 * see-through (the picker's opacity slider). Anything else: ''.
 *
 * @param mixed $value Colour.
 * @return string
 */
function cmm_sanitize_color( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
	$value = strtolower( trim( (string) $value ) );
	$hex   = sanitize_hex_color( $value );
	if ( $hex ) {
		return strlen( $hex ) === 4 ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
	}
	if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([\d.]+)\s*)?\)$/', $value, $m ) ) {
		$rgb = array( min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
		$a   = isset( $m[4] ) && '' !== $m[4] ? max( 0, min( 1, round( (float) $m[4], 2 ) ) ) : 1;
		if ( $a >= 1 ) {
			return sprintf( '#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2] );
		}
		return 'rgba(' . implode( ',', $rgb ) . ',' . $a . ')';
	}
	return '';
}

/**
 * The shadow's colour with its opacity. Before 2026-11-30 the opacity was a
 * setting of its own (“Strength”, %): an opaque colour gets it.
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_shadow_color( $s, $p = 'menus' ) {
	$c = cmm_sanitize_color( $s[ $p . '_shadow_color' ] );
	$c = $c ? $c : 'rgba(0,0,0,0.1)';
	$o = isset( $s[ $p . '_shadow_opacity' ] ) ? max( 0, min( 100, (int) $s[ $p . '_shadow_opacity' ] ) ) : 100;
	if ( '#' === $c[0] && $o < 100 ) {
		$c = 'rgba(' . hexdec( substr( $c, 1, 2 ) ) . ',' . hexdec( substr( $c, 3, 2 ) ) . ',' . hexdec( substr( $c, 5, 2 ) ) . ',' . round( $o / 100, 2 ) . ')';
	}
	return $c;
}
/**
 * The box-shadow of normal, hover and active ($p: 'menus' the pictures,
 * 'tabs' the tabs): on, always there; hover / active as normal, their own
 * (empty numbers: normal's) or none.
 *
 * @param array  $s Settings.
 * @param string $p Prefix.
 * @param array  $states The other states (the search field: focus).
 * @return array 'normal' | 'hover' | 'active' => CSS.
 */
function cmm_shadow_css( $s, $p = 'menus', $states = array( 'hover', 'active' ) ) {
	$sh = 'none';
	if ( ! empty( $s[ $p . '_shadow' ] ) ) {
		$sh = (int) $s[ $p . '_shadow_x' ] . 'px ' . (int) $s[ $p . '_shadow_y' ] . 'px ' . max( 0, (int) $s[ $p . '_shadow_blur' ] ) . 'px ' . (int) $s[ $p . '_shadow_spread' ] . 'px ' . cmm_shadow_color( $s, $p );
	}
	$out = array( 'normal' => $sh );
	foreach ( $states as $st ) {
		$mode = (string) $s[ $p . '_shadow_mode_' . $st ];
		if ( 'none' === $mode ) {
			$out[ $st ] = 'none';
		} elseif ( 'own' === $mode ) {
			$n = array();
			foreach ( array( 'x', 'y', 'blur', 'spread' ) as $k ) {
				$own     = $s[ $p . '_shadow_' . $k . '_' . $st ];
				$n[ $k ] = '' !== (string) $own ? (int) $own : (int) $s[ $p . '_shadow_' . $k ];
			}
			$col        = cmm_sanitize_color( $s[ $p . '_shadow_color_' . $st ] );
			$out[ $st ] = $n['x'] . 'px ' . $n['y'] . 'px ' . max( 0, $n['blur'] ) . 'px ' . $n['spread'] . 'px ' . ( $col ? $col : cmm_shadow_color( $s, $p ) );
		} else {
			$out[ $st ] = $sh;
		}
	}
	return $out;
}

/**
 * Looks of the menu tabs: what each sets (an empty setting takes it).
 * Colours: accent, text, line, card, white, none; null in hover / active:
 * as normal. Numbers: px; four: top, right, bottom, left (corners: top
 * left, top right, bottom right, bottom left). The menu tabs (tabs) and the
 * category tabs (chips) have five presets; the filter buttons the first four.
 *
 * @param string $p tabs | chips: the five looks; filt: the first four.
 * @return array key => definition.
 */
function cmm_tab_styles( $p = '' ) {
	$pill_colors = array(
		'normal' => array( 'bg' => 'white', 'color' => 'text', 'bcolor' => 'line' ),
		'hover'  => array( 'bg' => null, 'color' => 'accent', 'bcolor' => 'accent' ),
		'active' => array( 'bg' => 'accent', 'color' => 'white', 'bcolor' => 'accent' ),
	);
	$all = array(
		'pill'      => array(
			'label'   => __( 'Pills', 'restaurant-menu-manager' ),
			'gap'     => 8,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 1, 1, 1, 1 ),
			'padding' => array( 6, 16, 6, 16 ),
			'radius'  => array( 100, 100, 100, 100 ),
			'colors'  => $pill_colors,
		),
		'buttons'   => array(
			'label'   => __( 'Buttons', 'restaurant-menu-manager' ),
			'gap'     => 8,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 1, 1, 1, 1 ),
			'padding' => array( 8, 18, 8, 18 ),
			'radius'  => array( 6, 6, 6, 6 ),
			'colors'  => $pill_colors,
		),
		'underline' => array(
			'label'   => __( 'Underlined', 'restaurant-menu-manager' ),
			'gap'     => 24,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 0, 0, 2, 0 ),
			'padding' => array( 8, 2, 8, 2 ),
			'radius'  => array( 0, 0, 0, 0 ),
			'colors'  => array(
				'normal' => array( 'bg' => 'none', 'color' => 'text', 'bcolor' => 'none' ),
				'hover'  => array( 'bg' => null, 'color' => 'accent', 'bcolor' => null ),
				'active' => array( 'bg' => null, 'color' => 'accent', 'bcolor' => 'accent' ),
			),
		),
		'segmented' => array(
			'label'   => __( 'Segmented', 'restaurant-menu-manager' ),
			'gap'     => 4,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 0, 0, 0, 0 ),
			'padding' => array( 6, 16, 6, 16 ),
			'radius'  => array( 6, 6, 6, 6 ),
			'colors'  => array(
				'normal' => array( 'bg' => 'none', 'color' => 'text', 'bcolor' => 'none' ),
				'hover'  => array( 'bg' => null, 'color' => 'accent', 'bcolor' => null ),
				'active' => array( 'bg' => 'accent', 'color' => 'white', 'bcolor' => 'accent' ),
			),
		),
		// The menu tabs only: a thin square frame, the chosen one framed and written in the main colour.
		'outline'   => array(
			'label'   => __( 'Outline', 'restaurant-menu-manager' ),
			'gap'     => 8,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 1, 1, 1, 1 ),
			'padding' => array( 6, 14, 6, 14 ),
			'radius'  => array( 0, 0, 0, 0 ),
			'colors'  => array(
				'normal' => array( 'bg' => 'none', 'color' => 'text', 'bcolor' => 'line' ),
				'hover'  => array( 'bg' => null, 'color' => 'accent', 'bcolor' => 'accent' ),
				'active' => array( 'bg' => null, 'color' => 'accent', 'bcolor' => 'accent' ),
			),
		),
	);
	return $all; // The menu tabs, the category tabs and the filter buttons: the same five.
}

/**
 * The look of the tabs saved (an unknown one: pills): the menu tabs' preset,
 * the category / filter buttons' (cmm_chips_view(), tabs_of) look.
 *
 * @param array $s Settings.
 * @return array cmm_tab_styles() entry, with 'key'.
 */
function cmm_tab_style( $s ) {
	$all = cmm_tab_styles( empty( $s['tabs_of'] ) ? 'tabs' : $s['tabs_of'] );
	$key = isset( $s['tabs_style'], $all[ $s['tabs_style'] ] ) ? $s['tabs_style'] : 'pill';
	return $all[ $key ] + array( 'key' => $key );
}

/**
 * The colour of the lines and thin borders (Basics → Colours → Line colour; empty: rgba(0,0,0,0.1)).
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_line_color( $s = null ) {
	$s = null === $s ? cmm_settings() : $s;
	$c = cmm_sanitize_color( isset( $s['line_color'] ) ? $s['line_color'] : '' );
	return $c ? $c : 'rgba(0,0,0,0.1)';
}

/**
 * The colours of the tabs / buttons in each state (cmm_tab_styles()).
 *
 * @param array $s   Settings.
 * @param bool  $css true: the site's CSS (var(--cmm-accent) …); false: the colours (the admin).
 * @return array state => [ 'bg' | 'color' | 'bcolor' => colour ].
 */
function cmm_tab_colors( $s, $css = true ) {
	$tokens = $css
		? array( 'accent' => 'var(--cmm-accent)', 'text' => 'var(--cmm-text)', 'line' => 'var(--cmm-line)', 'card' => 'var(--cmm-card)', 'white' => '#ffffff', 'none' => 'transparent' )
		: array( 'accent' => (string) $s['accent_color'], 'text' => (string) $s['text_color'], 'line' => cmm_line_color( $s ), 'card' => (string) $s['card_color'], 'white' => '#ffffff', 'none' => 'rgba(0,0,0,0)' );
	$look   = cmm_tab_style( $s );
	$out    = array();
	foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) {
		foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
			$own = cmm_sanitize_color( $s[ 'tabs_' . $k . $sfx ] );
			if ( $own ) {
				$out[ $st ][ $k ] = $own;
			} elseif ( null !== $look['colors'][ $st ][ $k ] ) {
				$out[ $st ][ $k ] = $tokens[ $look['colors'][ $st ][ $k ] ];
			} else {
				$out[ $st ][ $k ] = $out['normal'][ $k ];
			}
		}
	}
	return $out;
}

/**
 * A setting with a value on each screen, as saved: [ 'd', 't', 'm' ]
 * (one value, as before 2026-11-30: the computer's).
 *
 * @param mixed $v Saved value.
 * @return array 'd' | 't' | 'm' => string.
 */
function cmm_dev_values( $v ) {
	$v   = is_array( $v ) ? $v : array( 'd' => $v );
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$out[ $dev ] = isset( $v[ $dev ] ) && is_scalar( $v[ $dev ] ) ? trim( (string) $v[ $dev ] ) : '';
	}
	return $out;
}

/**
 * Long categories (Settings → Appearance → Dish cards): the numbers of
 * dishes a category may show before its “Show all” button.
 *
 * @return string[]
 */
function cmm_more_counts() {
	return array( '4', '6', '8', '12', '16', '20' );
}

/**
 * Dishes a category shows before “Show all”, on each screen (empty on a
 * tablet or phone: as the larger screen), or null when it shows them all:
 * the setting is off, or the shortcode says more="no". more="6" sets the
 * same number on every screen for that page.
 *
 * @param string $att The shortcode's more="…" ('' = as the settings).
 * @param array  $s   Settings.
 * @return array|null d / t / m => number.
 */
function cmm_more_view( $att, $s = null ) {
	$s = $s ? $s : cmm_settings();
	if ( 'no' === $att ) {
		return null;
	}
	if ( '' !== $att && ctype_digit( $att ) && (int) $att > 0 ) {
		$n = min( 200, (int) $att );
		return array( 'd' => $n, 't' => $n, 'm' => $n );
	}
	if ( empty( $s['more_on'] ) ) {
		return null;
	}
	return array_map( 'intval', cmm_dev_chain( $s['more_count'], '8' ) );
}

/**
 * What each screen uses: its own value, else the larger screen's (the
 * computer's empty: $first).
 *
 * @param mixed  $v     Saved value.
 * @param string $first For an empty computer value.
 * @return array 'd' | 't' | 'm' => string.
 */
function cmm_dev_chain( $v, $first = '' ) {
	$out  = array();
	$prev = (string) $first;
	foreach ( cmm_dev_values( $v ) as $dev => $one ) {
		$out[ $dev ] = '' !== $one ? $one : $prev;
		$prev        = $out[ $dev ];
	}
	return $out;
}

/**
 * Own margin, border, padding and radius of the tabs (or of the category /
 * filter buttons' own look, read as tabs_… by cmm_chips_view()): the switch
 * above the box editor. Not chosen yet: on when some number or a border
 * style is set, so what was set before stays.
 *
 * @param array  $s    Settings.
 * @param string $pre  tabs | chips | filt | dish ….
 * @param array  $more More keys of the same card that count as set (e.g. its colours).
 * @return bool
 */
function cmm_box_on( $s, $pre = 'tabs', $more = array() ) {
	$on = isset( $s[ $pre . '_box' ] ) ? (string) $s[ $pre . '_box' ] : '';
	if ( '' !== $on ) {
		return '1' === $on;
	}
	if ( ! empty( $s[ $pre . '_border_style' ] ) ) {
		return true;
	}
	foreach ( $more as $k ) {
		if ( ! empty( $s[ $k ] ) ) {
			return true;
		}
	}
	foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
		foreach ( (array) ( isset( $s[ $pre . '_' . $g ] ) ? $s[ $pre . '_' . $g ] : array() ) as $parts ) {
			foreach ( (array) $parts as $n ) {
				if ( '' !== (string) $n ) {
					return true;
				}
			}
		}
	}
	return false;
}

/**
 * Own style of the dish cards (Dish cards → Style of the dish card): its
 * switch, with the card's colours and its shadow in the same card. Not chosen
 * yet: on when something of it is set.
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_dish_box_on( $s ) {
	return cmm_box_on( $s, 'dish', array( 'dish_bg', 'dish_bcolor', 'dish_bg_hover', 'dish_bcolor_hover', 'dish_shadow', 'dish_shadow_mode_hover' ) );
}
/**
 * The settings of the pictures' margin, border, padding & radius (with the
 * units, hover / active, the border's style and colour): menus_… keys.
 *
 * @return array
 */
function cmm_menus_box_keys() {
	return array_values( preg_grep( '~^menus_(margin|border|padding|radius)~', array_keys( cmm_default_settings() ) ) );
}

/**
 * The pictures' own margin, border, padding & radius (the switch above the
 * editor): on or off; not chosen yet: on when one of them is not the standard.
 *
 * @param array $s Settings (menus_…; the categories' read as them).
 * @return bool
 */
function cmm_menus_box_on( $s ) {
	$on = isset( $s['menus_box'] ) ? (string) $s['menus_box'] : '';
	if ( '' !== $on ) {
		return '1' === $on;
	}
	$d = cmm_default_settings();
	foreach ( cmm_menus_box_keys() as $k ) {
		if ( isset( $s[ $k ] ) && wp_json_encode( $s[ $k ] ) !== wp_json_encode( $d[ $k ] ) && (string) wp_json_encode( $s[ $k ] ) !== (string) wp_json_encode( cmm_box_loose( $d[ $k ] ) ) ) {
			return true;
		}
	}
	// Style of the menu (category) choice pictures: a shadow not the standard one, a background, count too.
	foreach ( cmm_menus_style_keys() as $k ) {
		if ( isset( $s[ $k ] ) && (string) $s[ $k ] !== (string) $d[ $k ] ) {
			return true;
		}
	}
	return false;
}

/**
 * Numbers as text (saved boxes keep '2', the defaults 2): for comparing.
 *
 * @param mixed $v Value.
 * @return mixed
 */
function cmm_box_loose( $v ) {
	return is_array( $v ) ? array_map( 'cmm_box_loose', $v ) : ( is_int( $v ) ? (string) $v : $v );
}

/**
 * The pictures' settings as shown: the switch off, the standard margin,
 * border, padding & radius – a thin light frame, the chosen one's of the main
 * colour (the ones set are kept for later).
 *
 * @param array $s Settings (menus_…).
 * @return array
 */
function cmm_menus_box_view( $s ) {
	if ( cmm_menus_box_on( $s ) ) {
		return $s;
	}
	$d = cmm_default_settings();
	$keys = array_merge( cmm_menus_box_keys(), cmm_menus_style_keys() ); // The standard shadow and no background too (their style holds them).
	foreach ( $keys as $k ) {
		$s[ $k ] = $d[ $k ];
	}
	return $s;
}

/**
 * The settings of the menu pictures' shadow (Style of the menu choice pictures).
 *
 * @return array
 */
function cmm_menus_shadow_keys() {
	return array_values( preg_grep( '/^menus_shadow/', array_keys( cmm_default_settings() ) ) );
}

/**
 * The settings in the menu pictures' style besides the frame: the background of the caption (each state), the shadow.
 *
 * @return array
 */
function cmm_menus_style_keys() {
	return array_merge( array( 'menus_cap_bg', 'menus_cap_bg_hover', 'menus_cap_bg_active' ), cmm_menus_shadow_keys() );
}

/**
 * The presets of the menu pictures (Choosing a menu → Images → Presets): the values of the fields left empty.
 * values: the choices; ratio: width : height of the photo; img_radius: the photo's corners ('': the frame's);
 * box: margin, border, padding, radius in px ('r': the corners of Basics → Colours and shape).
 *
 * @return array key => array( 'label', 'values', 'ratio', 'img_radius', 'box' ).
 */
function cmm_menus_presets() {
	$box = static function ( $border, $padding, $radius ) {
		return array( 'margin' => 0, 'border' => $border, 'padding' => $padding, 'radius' => $radius );
	};
	return array(
		'below'    => array(
			'label'      => __( 'Name under the picture', 'restaurant-menu-manager' ),
			'values'     => array( 'menus_tile' => 'below', 'menus_shade' => 'gradient', 'menus_cap_valign' => '', 'menus_name_align' => 'center', 'menus_count_align' => 'center', 'menus_name_transform' => '' ),
			'ratio'      => array( 4, 3 ),
			'img_radius' => '',
			'box'        => $box( 0, 0, 'r' ),
		),
		'photo'    => array(
			'label'      => __( 'Name on the picture', 'restaurant-menu-manager' ),
			'values'     => array( 'menus_tile' => 'bottom', 'menus_shade' => 'gradient', 'menus_cap_valign' => 'end', 'menus_name_align' => 'start', 'menus_count_align' => 'start', 'menus_name_transform' => '' ),
			'ratio'      => array( 4, 5 ),
			'img_radius' => '',
			'box'        => $box( 0, 0, 'r' ),
		),
		'dark'     => array(
			'label'      => __( 'Darkened picture', 'restaurant-menu-manager' ),
			'values'     => array( 'menus_tile' => 'bottom', 'menus_shade' => 'flat', 'menus_cap_valign' => 'center', 'menus_name_align' => 'center', 'menus_count_align' => 'center', 'menus_name_transform' => 'uppercase' ),
			'ratio'      => array( 1, 1 ),
			'img_radius' => '',
			'box'        => $box( 0, 0, 'r' ),
		),
		'polaroid' => array(
			'label'      => __( 'Polaroid', 'restaurant-menu-manager' ),
			'values'     => array( 'menus_tile' => 'below', 'menus_shade' => 'gradient', 'menus_cap_valign' => '', 'menus_name_align' => 'center', 'menus_count_align' => 'center', 'menus_name_transform' => '' ),
			'ratio'      => array( 1, 1 ),
			'img_radius' => 2,
			'box'        => $box( 1, 8, 4 ),
		),
		'outline'  => array(
			'label'      => __( 'Outline', 'restaurant-menu-manager' ),
			'values'     => array( 'menus_tile' => 'below', 'menus_shade' => 'gradient', 'menus_cap_valign' => '', 'menus_name_align' => 'start', 'menus_count_align' => 'start', 'menus_name_transform' => '' ),
			'ratio'      => array( 4, 3 ),
			'img_radius' => 0,
			'box'        => $box( 1, 0, 0 ),
		),
	);
}

/**
 * The preset of the menu pictures chosen (an unknown one: the name under the picture), its box in numbers.
 *
 * @param array $s Settings.
 * @return array As cmm_menus_presets(), with 'key' and 'look' (margin | border | padding | radius => [4]).
 */
function cmm_menus_preset( $s ) {
	$all = cmm_menus_presets();
	$key = isset( $s['menus_preset'] ) && isset( $all[ (string) $s['menus_preset'] ] ) ? (string) $s['menus_preset'] : 'below';
	$p   = $all[ $key ] + array( 'key' => $key );
	$r   = max( 0, min( 100, (int) ( isset( $s['radius'] ) ? $s['radius'] : 10 ) ) );
	foreach ( $p['box'] as $g => $v ) {
		$p['look'][ $g ] = array_fill( 0, 4, 'r' === $v ? $r : (int) $v );
	}
	return $p;
}

/**
 * The menu (or category: cmm_cats_view()) pictures as shown: the fields left empty take the preset's values.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_menus_preset_view( $s ) {
	$p = cmm_menus_preset( $s );
	foreach ( $p['values'] as $k => $v ) {
		if ( in_array( $k, array( 'menus_name_align', 'menus_count_align', 'menus_name_transform' ), true ) ) {
			$own = cmm_dev_values( isset( $s[ $k ] ) ? $s[ $k ] : '' );
			if ( '' === $own['d'] ) {
				$own['d'] = $v; // The tablet and the phone: as the larger screen.
			}
			$s[ $k ] = $own;
		} elseif ( ! isset( $s[ $k ] ) || '' === (string) $s[ $k ] ) {
			$s[ $k ] = $v;
		}
	}
	$imr = cmm_dev_values( isset( $s['menus_img_radius'] ) ? $s['menus_img_radius'] : '' );
	if ( '' === $imr['d'] && '' !== $p['img_radius'] ) {
		$imr['d'] = $p['img_radius'];
	}
	$s['menus_img_radius'] = $imr;
	foreach ( $p['look'] as $g => $nums ) {
		$box = cmm_box_value( isset( $s[ 'menus_' . $g ] ) ? $s[ 'menus_' . $g ] : array(), 'radius' === $g ? cmm_radius_max() : cmm_box_max() );
		foreach ( $box['d'] as $i => $v ) {
			$box['d'][ $i ] = '' === $v ? $nums[ $i ] : $v;
		}
		$s[ 'menus_' . $g ] = $box;
	}
	if ( empty( $s['menus_border_color'] ) ) {
		$s['menus_border_color'] = '#e5e5e5';
	}
	return $s;
}

/**
 * Settings saved before the presets of the menu (or category) pictures: the standard values from then (no margin,
 * border or padding, the corners of Basics, the light border colour, the name under the picture) are the preset's (empty).
 *
 * @param array  $saved Saved settings.
 * @param string $pre   menus_ (the menu pictures) or cats_ (the category pictures).
 * @return array
 */
function cmm_menus_preset_migrate( $saved, $pre = 'menus_' ) {
	if ( isset( $saved[ $pre . 'preset' ] ) || ! isset( $saved[ $pre . 'tile' ] ) ) {
		return $saved;
	}
	foreach ( array( 'border', 'margin', 'padding', 'radius' ) as $g ) {
		if ( ! isset( $saved[ $pre . $g ]['d'] ) || ! is_array( $saved[ $pre . $g ]['d'] ) ) {
			continue;
		}
		$std = 'radius' === $g ? (int) ( isset( $saved['radius'] ) ? $saved['radius'] : 10 ) : 0;
		$all = true;
		foreach ( $saved[ $pre . $g ]['d'] as $v ) {
			$all = $all && ( '' === (string) $v || (int) $v === $std );
		}
		if ( $all ) {
			$saved[ $pre . $g ]['d'] = array( '', '', '', '' );
		}
	}
	if ( isset( $saved[ $pre . 'border_color' ] ) && '#e5e5e5' === strtolower( (string) $saved[ $pre . 'border_color' ] ) ) {
		$saved[ $pre . 'border_color' ] = '';
	}
	if ( 'bottom' !== $saved[ $pre . 'tile' ] ) {
		$saved[ $pre . 'tile' ]  = '';
		$saved[ $pre . 'shade' ] = '';
	}
	return $saved;
}
/**
 * The menu pictures (Choosing a menu → Images → Content): the name and the number each have their own Text-align, no
 * letter-spacing. The caption's Text-align from before: where the name's / the number's is empty, on each screen.
 * The category pictures (cmm_cats_view()): the same.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_menus_label_view( $s ) {
	$cap  = cmm_dev_values( isset( $s['menus_cap_align'] ) ? $s['menus_cap_align'] : '' );
	$none = array( 'd' => '', 't' => '', 'm' => '' );
	foreach ( array( 'name', 'count' ) as $k ) {
		$own = cmm_dev_values( isset( $s[ 'menus_' . $k . '_align' ] ) ? $s[ 'menus_' . $k . '_align' ] : '' );
		foreach ( $own as $dev => $one ) {
			if ( '' === $one ) {
				$own[ $dev ] = $cap[ $dev ];
			}
		}
		$s[ 'menus_' . $k . '_align' ]  = $own;
		$s[ 'menus_' . $k . '_letter' ] = $none;
	}
	$s['menus_cap_align'] = $none;
	return $s;
}

/**
 * Style of the menu tabs (Appearance → Choosing a menu): its switch. Not
 * chosen yet: on when a number, a border style, a background or the shadow is
 * set, so what was set before stays. The category tabs (cmm_chips_view(), tabs_of chips): the same. The filter
 * buttons' own look (tabs_of filt): the same.
 *
 * @param array $s Settings (or a cmm_chips_view()).
 * @return bool
 */
function cmm_tabs_box_on( $s ) {
	return cmm_box_on( $s, 'tabs', array( 'tabs_bg', 'tabs_bg_hover', 'tabs_bg_active', 'tabs_shadow' ) );
}

/**
 * A box of the tabs on each screen: the computer's empty numbers the look's,
 * the tablet's and the phone's empty ones the larger screen's.
 *
 * @param array  $s Settings.
 * @param string $g margin | border | padding | radius.
 * @return array 'd' | 't' | 'm' => [4 numbers].
 */
function cmm_tab_box( $s, $g ) {
	if ( ! cmm_tabs_box_on( $s ) ) {
		$s[ 'tabs_' . $g ]           = array(); // Off: the look's numbers only, in px.
		$s[ 'tabs_' . $g . '_unit' ] = 'px';
	}
	return cmm_look_box( $s, 'tabs', $g, cmm_tab_style( $s ) );
}

/**
 * The dish grid pictures' proportions on each screen as CSS (“4 / 3”): a
 * screen without its own takes the larger screen's; '' where none is set
 * up to it (190 px high).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => string.
 */
function cmm_grid_ratio_css( $s ) {
	$out  = array();
	$prev = cmm_dish_preset( $s )['ratio']; // Empty: the preset's.
	foreach ( cmm_dev_pairs( isset( $s['grid_ratio_w'] ) ? $s['grid_ratio_w'] : '', isset( $s['grid_ratio_h'] ) ? $s['grid_ratio_h'] : '' ) as $dev => $pair ) {
		$prev        = '' !== $pair[0] ? $pair : $prev;
		$out[ $dev ] = $prev ? $prev[0] . ' / ' . $prev[1] : '';
	}
	return $out;
}

/**
 * The box of a grid card in a preset: its text's padding, its corners.
 *
 * @param array $preset As cmm_dish_presets().
 * @param int   $r      The radius of Basics.
 * @return array margin | border | padding | radius => [4].
 */
function cmm_dish_preset_look( $preset, $r ) {
	$rad = 'r' === $preset['radius'] ? $r : (int) $preset['radius'];
	return array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => $preset['padding'], 'radius' => array( $rad, $rad, $rad, $rad ) );
}

/**
 * What the dish cards look like now in each view: what the empty numbers
 * of their box take (grid, list as cards, list as lines).
 *
 * @param array $s Settings.
 * @return array grid | list | lines => margin | border | padding | radius => [4].
 */
function cmm_dish_looks( $s ) {
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	return array(
		// The grid: the padding is the text's under the photo (on the photo: room above it for the gradient).
		'grid'  => cmm_dish_preset_look( cmm_dish_preset( $s ), $r ),
		'grid_overlay'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 56, 16, 16, 16 ), 'radius' => array( $r, $r, $r, $r ) ),
		'list'  => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 16, 16, 16, 16 ), 'radius' => array( $r, $r, $r, $r ) ),
		'lines' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 1, 0 ), 'padding' => array( 10, 0, 10, 0 ), 'radius' => array( 0, 0, 0, 0 ) ),
		'list_menu'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 8, 0, 8, 0 ), 'radius' => array( 0, 0, 0, 0 ) ),
		'list_compact' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 10, 10, 10, 10 ), 'radius' => array( $r, $r, $r, $r ) ),
	);
}

/**
 * Styles of the dish cards in a grid.
 *
 * @return array key => label.
 */
function cmm_grid_styles() {
	return array(
		'classic'    => __( 'Classic', 'restaurant-menu-manager' ),
	);
}

/**
 * The text of the grid's cards on the photo (Dish cards → Layout → Placement).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_grid_on_photo( $s ) {
	return 'photo' === cmm_dish_pick( $s, 'grid_text' );
}

/**
 * The presets of the grid's cards: their name and the values of the choices left as Default (the numbers of the
 * card's box: cmm_dish_looks()). Only Classic for now.
 *
 * @return array key => array( 'label', 'values' ).
 */
function cmm_dish_presets() {
	// Each: its name, its choices left as Default (values), the columns ('' = Auto), the gap and the photos'
	// width : height on each screen, the text's padding and the card's corners ('r': the radius of Basics), the type
	// (cmm_dish_type_preset()). The same numbers in classic.css (.cmm--gp-…): change them together.
	$type = static function ( $name, $price, $desc, $wn = '600', $wp = '600' ) {
		return array(
			'name'  => array( 'font' => 'heading', 'weight' => $wn, 'size' => array_combine( array( 'd', 't', 'm' ), $name ), 'line' => array( 'd' => 1.3, 't' => 1.3, 'm' => 1.3 ) ),
			'price' => array( 'font' => 'main', 'weight' => $wp, 'size' => array_combine( array( 'd', 't', 'm' ), $price ), 'line' => array( 'd' => 1.2, 't' => 1.2, 'm' => 1.2 ) ),
			'desc'  => array( 'font' => '', 'weight' => '', 'size' => array_combine( array( 'd', 't', 'm' ), $desc ), 'line' => array( 'd' => 1.5, 't' => 1.5, 'm' => 1.5 ) ),
		);
	};
	return array(
		'classic' => array(
			'label'   => __( 'Classic', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'below', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '', 't' => '', 'm' => '1' ),
			'gap'     => array( 'd' => 14, 't' => 14, 'm' => 14 ),
			'ratio'   => array( 4, 3 ),
			'padding' => array( 14, 16, 16, 16 ),
			'radius'  => 'r',
			'type'    => $type( array( 18, 17, 16 ), array( 17, 16, 15 ), array( 15, 14, 14 ) ),
		),
		'overlay' => array(
			'label'   => __( 'Text over the photo', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'photo', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '', 't' => '', 'm' => '1' ),
			'gap'     => array( 'd' => 14, 't' => 14, 'm' => 14 ),
			'ratio'   => array( 3, 4 ),
			'padding' => array( 56, 16, 16, 16 ),
			'radius'  => 'r',
			'type'    => $type( array( 20, 18, 17 ), array( 18, 17, 16 ), array( 14, 14, 14 ) ),
		),
		'minimal' => array(
			'label'   => __( 'Minimal', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'below', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '', 't' => '', 'm' => '1' ),
			'gap'     => array( 'd' => 24, 't' => 20, 'm' => 16 ),
			'ratio'   => array( 4, 3 ),
			'padding' => array( 12, 0, 0, 0 ),
			'radius'  => 0,
			'type'    => $type( array( 17, 16, 16 ), array( 16, 15, 15 ), array( 14, 14, 14 ), '500', '500' ),
		),
		'compact' => array(
			'label'   => __( 'Compact', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'below', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '4', 't' => '3', 'm' => '2' ),
			'gap'     => array( 'd' => 12, 't' => 12, 'm' => 10 ),
			'ratio'   => array( 16, 9 ),
			'padding' => array( 10, 12, 12, 12 ),
			'radius'  => 'r',
			'type'    => $type( array( 16, 15, 15 ), array( 15, 14, 14 ), array( 13, 13, 13 ) ),
		),
	);
}

/**
 * The preset of the grid's cards chosen (an unknown one: Classic).
 *
 * @param array $s Settings.
 * @return array As cmm_dish_presets().
 */
function cmm_dish_preset( $s ) {
	$presets = cmm_dish_presets();
	return isset( $s['dish_preset'], $presets[ $s['dish_preset'] ] ) ? $presets[ $s['dish_preset'] ] : $presets['classic'];
}

/**
 * The type of the dish cards in the preset chosen (a grid's preset, a list's style): the name, the price and the description, each screen. Shown
 * greyed in the empty fields (Default); a value set wins.
 *
 * @param array $s Settings.
 * @return array el => array( 'font', 'weight', 'size' => dev values, 'line' => dev values ).
 */
function cmm_dish_type_preset( $s ) {
	if ( isset( $s['default_layout'] ) && 'grid' !== $s['default_layout'] ) {
		return cmm_list_presets()[ cmm_list_style( $s, 'list' ) ]['type']; // A list: its style's.
	}
	return cmm_dish_preset( $s )['type'];
}

/**
 * A choice of the grid's cards: the one set, or Default (''): the preset's.
 *
 * @param array  $s   Settings.
 * @param string $key Setting.
 * @return string
 */
function cmm_dish_pick( $s, $key ) {
	$v = isset( $s[ $key ] ) ? (string) $s[ $key ] : '';
	if ( '' !== $v ) {
		return $v;
	}
	$preset = cmm_dish_preset( $s );
	return isset( $preset['values'][ $key ] ) ? (string) $preset['values'][ $key ] : '';
}

/**
 * The grid styles from before as now: Text over the photo = Classic with the text on the photo (its gradient,
 * as then); the computer's Auto columns = Default; Minimal and Horizontal = Classic (their look: Margin, border, padding & radius; a horizontal card: the list).
 *
 * @param array $s Saved settings.
 * @return array
 */
function cmm_grid_migrate( $s ) {
	if ( isset( $s['grid_cols']['d'] ) && 'auto' === $s['grid_cols']['d'] ) {
		$s['grid_cols']['d'] = ''; // Auto on the computer: Default (as the preset).
	}
	if ( isset( $s['grid_style'] ) && in_array( $s['grid_style'], array( 'overlay', 'minimal', 'horizontal' ), true ) ) {
		if ( 'overlay' === $s['grid_style'] && ! isset( $s['grid_text'] ) ) {
			$s['grid_text'] = 'photo';
		}
		$s['grid_style'] = 'classic';
	}
	return $s;
}

/**
 * Which look (cmm_dish_looks()) the dish cards' empty box numbers take.
 *
 * @param array  $s      Settings.
 * @param string $layout grid | list | compact.
 * @return string
 */
function cmm_dish_look_key( $s, $layout ) {
	if ( 'grid' === $layout ) {
		return cmm_grid_on_photo( $s ) ? 'grid_overlay' : 'grid';
	}
	$style = cmm_list_style( $s, $layout );
	return 'cards' === $style ? 'list' : ( 'lines' === $style ? 'lines' : 'list_' . $style );
}

/**
 * How a complex menu is drawn: one block with its picture, name and description over its dishes, the
 * price and “Add the menu” inside (its own settings: Appearance → Complex menu). No presets any more.
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_fx_layout( $s ) {
	return 'category';
}

/**
 * What a complex menu's box has now in each layout (the whole menu).
 *
 * @param array $s Settings.
 * @return array layout => margin | border | padding | radius => [4].
 */
function cmm_fx_looks( $s ) {
	$r    = max( 0, min( 30, (int) $s['radius'] ) );
	$none = array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 0, 0, 0, 0 ), 'radius' => array( 0, 0, 0, 0 ) );
	return array(
		'list'    => $none,
		'card'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 1, 1, 1, 1 ), 'padding' => array( 24, 24, 24, 24 ), 'radius' => array( $r, $r, $r, $r ) ),
		'courses' => $none,
		'compact' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 1, 1, 1, 1 ), 'padding' => array( 18, 20, 18, 20 ), 'radius' => array( $r, $r, $r, $r ) ),
		'category' => $none,
	);
}

/**
 * Layouts of the dish window, with the width each has (px).
 *
 * @return array key => [ label, width ].
 */
function cmm_dm_layouts() {
	return array(
		'classic' => array( __( 'Classic', 'restaurant-menu-manager' ), 640 ),
		'side'    => array( __( 'Photo at the side', 'restaurant-menu-manager' ), 900 ),
		'panel'   => array( __( 'Side panel', 'restaurant-menu-manager' ), 460 ),
	);
}

/**
 * The texts of the dish window that can be set (Content of the window): key
 * (dm_…) => [ CSS variable (--cmm-dmt-…), the allowed values, or min, max,
 * unit, decimals ].
 *
 * @return array
 */
function cmm_dm_text_props() {
	$weights = array( '300', '400', '500', '600', '700', '800' );
	return array(
		'name_size'      => array( 'fs', 10, 60, 'px', false ),
		'name_weight'    => array( 'fw', $weights ),
		'name_transform' => array( 'tt', array( 'none', 'uppercase', 'capitalize' ) ),
		'name_style'     => array( 'fst', array( 'normal', 'italic' ) ),
		'name_line'      => array( 'lh', 0.8, 3, '', true ),
		'price_size'     => array( 'ps', 10, 48, 'px', false ),
		'price_weight'   => array( 'pfw', $weights ),
		'price_transform' => array( 'ptt', array( 'none', 'uppercase', 'capitalize' ) ),
		'price_style'    => array( 'pfst', array( 'normal', 'italic' ) ),
		'price_line'     => array( 'plh', 0.8, 3, '', true ),
		'text_size'      => array( 'xs', 10, 30, 'px', false ),
		'text_weight'    => array( 'xfw', $weights ),
		'text_transform' => array( 'xtt', array( 'none', 'uppercase', 'capitalize' ) ),
		'text_style'     => array( 'xfst', array( 'normal', 'italic' ) ),
		'text_line'      => array( 'xlh', 0.8, 3, '', true ),
	);
}

/**
 * One value of cmm_dm_text_props() checked: in its list, or a number in its
 * range with its unit (the unit left out: $bare); else ''.
 *
 * @param array  $p    Its definition.
 * @param string $v    Value.
 * @param bool   $bare Without the unit (to save).
 * @return string
 */
function cmm_dm_text_value( $p, $v, $bare = false ) {
	$v = trim( (string) $v );
	if ( '' === $v ) {
		return '';
	}
	if ( is_array( $p[1] ) ) {
		return in_array( $v, $p[1], true ) ? $v : '';
	}
	if ( ! is_numeric( $v ) ) {
		return '';
	}
	$n = max( $p[1], min( $p[2], $p[4] ? round( (float) $v, 2 ) : (int) $v ) );
	return $n . ( $bare ? '' : $p[3] );
}

/**
 * The dish window's texts as CSS variables and classes: only what is set,
 * the rest as now.
 *
 * @param array $s Settings.
 * @return array [ variables, classes ].
 */
function cmm_dm_text_css( $s ) {
	$vars = '';
	$cls  = array();
	foreach ( cmm_dm_text_props() as $k => $p ) {
		$any = false;
		foreach ( cmm_dev_chain( isset( $s[ 'dm_' . $k ] ) ? $s[ 'dm_' . $k ] : '' ) as $dev => $one ) {
			$val = cmm_dm_text_value( $p, $one );
			if ( '' !== $val ) {
				$vars .= '--cmm-dmt-' . $p[0] . '-' . $dev . ':' . $val . ';';
				$any   = true;
			}
		}
		if ( $any ) {
			$cls[] = 'has-dmt-' . $p[0];
		}
	}
	foreach ( array( 'name_font' => 'ff', 'price_font' => 'pff', 'text_font' => 'xff' ) as $k => $v ) {
		$font = isset( $s[ 'dm_' . $k ] ) ? (string) $s[ 'dm_' . $k ] : '';
		if ( in_array( $font, array( 'main', 'heading' ), true ) ) {
			$vars .= '--cmm-dmt-' . $v . ':var(' . ( 'heading' === $font ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit);';
			$cls[] = 'has-dmt-' . $v;
		}
	}
	foreach ( array( 'name_color' => 'nc', 'price_color' => 'pc', 'text_color' => 'xc' ) as $k => $v ) {
		$c = cmm_sanitize_color( isset( $s[ 'dm_' . $k ] ) ? $s[ 'dm_' . $k ] : '' );
		if ( $c ) {
			$vars .= '--cmm-dmt-' . $v . ':' . $c . ';';
			$cls[] = 'has-dmt-' . $v;
		}
	}
	return array( $vars, $cls );
}

/**
 * Two numbers (width : height) on each screen as pairs: [ w, h ], or
 * [ '', '' ] where not both are set.
 *
 * @param mixed $w Widths on each screen.
 * @param mixed $h Heights on each screen.
 * @return array 'd' | 't' | 'm' => [ w, h ].
 */
function cmm_dev_pairs( $w, $h ) {
	$w   = cmm_dev_values( $w );
	$h   = cmm_dev_values( $h );
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$out[ $dev ] = absint( $w[ $dev ] ) > 0 && absint( $h[ $dev ] ) > 0 ? array( min( 50, absint( $w[ $dev ] ) ), min( 50, absint( $h[ $dev ] ) ) ) : array( '', '' );
	}
	return $out;
}

/**
 * The dish window photo's own proportions on each screen: [ width, height ]
 * or [ '', '' ] (empty: the larger screen's; the computer: 4 : 3).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => [ w, h ].
 */
function cmm_dm_ratio_pairs( $s ) {
	$w   = cmm_dev_values( isset( $s['dm_ratio_w'] ) ? $s['dm_ratio_w'] : '' );
	$h   = cmm_dev_values( isset( $s['dm_ratio_h'] ) ? $s['dm_ratio_h'] : '' );
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$out[ $dev ] = absint( $w[ $dev ] ) > 0 && absint( $h[ $dev ] ) > 0 ? array( min( 50, absint( $w[ $dev ] ) ), min( 50, absint( $h[ $dev ] ) ) ) : array( '', '' );
	}
	return $out;
}

/**
 * The dish window “Text only” from before: the classic one without the photo,
 * as narrow as it was (520 px, unless its width was set).
 *
 * @param array $s Settings, saved or to save.
 * @return array
 */
function cmm_dm_migrate( $s ) {
	// The window's text colour from before (Colors → Color): the name's and the text's, where they have none.
	if ( array_key_exists( 'dm_color', $s ) ) {
		if ( '' !== (string) $s['dm_color'] ) {
			foreach ( array( 'dm_name_color', 'dm_text_color' ) as $k ) {
				if ( empty( $s[ $k ] ) ) {
					$s[ $k ] = $s['dm_color'];
				}
			}
		}
		unset( $s['dm_color'] );
	}
	// The photo's proportions chosen from a list before (dm_ratio: '4/3' … or 'custom' with one width : height): the two numbers on each screen.
	if ( array_key_exists( 'dm_ratio', $s ) ) {
		$ow = isset( $s['dm_ratio_w'] ) && ! is_array( $s['dm_ratio_w'] ) ? (int) $s['dm_ratio_w'] : 4;
		$oh = isset( $s['dm_ratio_h'] ) && ! is_array( $s['dm_ratio_h'] ) ? (int) $s['dm_ratio_h'] : 3;
		$w  = array( 'd' => '', 't' => '', 'm' => '' );
		$h  = $w;
		foreach ( cmm_dev_values( $s['dm_ratio'] ) as $dev => $r ) {
			if ( 'custom' === $r ) {
				$w[ $dev ] = (string) max( 1, min( 50, $ow ) );
				$h[ $dev ] = (string) max( 1, min( 50, $oh ) );
			} elseif ( preg_match( '~^(\d+)/(\d+)$~', $r, $m ) ) {
				$w[ $dev ] = $m[1];
				$h[ $dev ] = $m[2];
			}
		}
		$s['dm_ratio_w'] = $w;
		$s['dm_ratio_h'] = $h;
		unset( $s['dm_ratio'] );
	}
	if ( isset( $s['dm_layout'] ) && 'text' === $s['dm_layout'] ) {
		$s['dm_layout']      = 'classic';
		$s['dm_show_images'] = 0;
		$w = cmm_dev_values( isset( $s['dm_width'] ) ? $s['dm_width'] : '' );
		if ( '' === $w['d'] ) {
			$w['d']        = '520';
			$s['dm_width'] = $w;
		}
	}
	return $s;
}

/**
 * The dish window's layout saved (an unknown one: classic).
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_dm_layout( $s ) {
	return isset( cmm_dm_layouts()[ $s['dm_layout'] ] ) ? $s['dm_layout'] : 'classic';
}

/**
 * What the dish window's box has now in each layout: margin (from the
 * screen's edges), border, padding (round the text), corners.
 *
 * @param array $s Settings.
 * @return array layout => margin | border | padding | radius => [4].
 */
function cmm_dm_looks( $s ) {
	$r   = max( 0, min( 30, (int) $s['radius'] ) );
	$out = array();
	foreach ( array_keys( cmm_dm_layouts() ) as $k ) {
		$out[ $k ] = array(
			'margin'  => 'panel' === $k ? array( 0, 0, 0, 0 ) : array( 20, 20, 20, 20 ),
			'border'  => array( 0, 0, 0, 0 ),
			'padding' => 'side' === $k ? array( 40, 40, 36, 40 ) : ( 'panel' === $k ? array( 28, 28, 28, 28 ) : array( 28, 32, 32, 32 ) ),
			'radius'  => 'panel' === $k ? array( 0, 0, 0, 0 ) : array( $r, $r, $r, $r ),
		);
	}
	return $out;
}

/**
 * The presets of the dish window (its layouts): the photo's proportions and the type of the name, the price
 * and the texts on each screen – greyed in the empty fields, used where empty (the dish cards' fonts, when set,
 * and the window's own win). Their box: cmm_dm_looks(); their width: cmm_dm_layouts().
 *
 * @return array layout => ratio [w, h] | ns | ps | xs | xlh => [ d, t, m ].
 */
function cmm_dm_presets() {
	$dev = static function ( $d, $t, $m ) {
		return array( 'd' => $d, 't' => $t, 'm' => $m );
	};
	return array(
		'classic' => array( 'ratio' => array( 3, 2 ), 'ns' => $dev( 28, 26, 22 ), 'ps' => $dev( 20, 20, 18 ), 'xs' => $dev( 15, 15, 15 ), 'xlh' => $dev( 1.6, 1.6, 1.6 ) ),
		'side'    => array( 'ratio' => array( 4, 3 ), 'ns' => $dev( 32, 28, 24 ), 'ps' => $dev( 22, 20, 18 ), 'xs' => $dev( 16, 15, 15 ), 'xlh' => $dev( 1.65, 1.65, 1.6 ) ),
		'panel'   => array( 'ratio' => array( 4, 3 ), 'ns' => $dev( 26, 24, 22 ), 'ps' => $dev( 20, 19, 18 ), 'xs' => $dev( 15, 15, 15 ), 'xlh' => $dev( 1.6, 1.6, 1.6 ) ),
	);
}

/**
 * Styles of the dish cards in a list.
 *
 * @return array key => label.
 */
function cmm_list_styles() {
	return array(
		'cards'   => __( 'Cards', 'restaurant-menu-manager' ),
		'lines'   => __( 'Lines between the dishes', 'restaurant-menu-manager' ),
		'menu'    => __( 'Restaurant menu', 'restaurant-menu-manager' ),
		'compact' => __( 'Compact', 'restaurant-menu-manager' ),
	);
}

/**
 * The photo's corners in the preset of the view (Default): a grid's photo to the card's edges (0; its corners cut by
 * the card), Minimal's rounded as Basics; a list's picture rounded a little less than the card.
 *
 * @param array $s Settings.
 * @return array d | t | m => px.
 */
function cmm_dish_img_radius_look( $s ) {
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	if ( isset( $s['default_layout'] ) && 'grid' === $s['default_layout'] ) {
		$v = 'minimal' === ( isset( $s['dish_preset'] ) ? $s['dish_preset'] : '' ) ? $r : 0;
	} else {
		$v = max( 0, $r - 2 );
	}
	return array( 'd' => $v, 't' => $v, 'm' => $v );
}

/**
 * The type of a preset: the name (the headings font), the price (the main font) and the description, each screen.
 *
 * @param int[]  $name  Sizes of the name: computer, tablet, phone.
 * @param int[]  $price Sizes of the price.
 * @param int[]  $desc  Sizes of the description.
 * @param string $wn    Weight of the name.
 * @param string $wp    Weight of the price.
 * @param float  $ld    Line-height of the description.
 * @return array el => array( 'font', 'weight', 'size', 'line' ).
 */
function cmm_preset_type( $name, $price, $desc, $wn = '600', $wp = '600', $ld = 1.5 ) {
	$dev = static function ( $a ) {
		return array_combine( array( 'd', 't', 'm' ), $a );
	};
	return array(
		'name'  => array( 'font' => 'heading', 'weight' => $wn, 'size' => $dev( $name ), 'line' => $dev( array( 1.3, 1.3, 1.3 ) ) ),
		'price' => array( 'font' => 'main', 'weight' => $wp, 'size' => $dev( $price ), 'line' => $dev( array( 1.2, 1.2, 1.2 ) ) ),
		'desc'  => array( 'font' => '', 'weight' => '', 'size' => $dev( $desc ), 'line' => $dev( array( $ld, $ld, $ld ) ) ),
	);
}

/**
 * The presets of a list (its styles, cmm_list_styles()): the choices left as Default and the type. Their pictures'
 * size and gap: cmm_list_looks(); their box: cmm_dish_looks(). The same numbers in classic.css (.cmm--ls-…).
 *
 * @return array style => array( 'label', 'values', 'type' ).
 */
function cmm_list_presets() {
	$types = array(
		'cards'   => cmm_preset_type( array( 18, 17, 16 ), array( 17, 16, 15 ), array( 15, 14, 14 ) ),
		'lines'   => cmm_preset_type( array( 18, 17, 16 ), array( 17, 16, 15 ), array( 15, 14, 14 ) ),
		'menu'    => cmm_preset_type( array( 17, 16, 16 ), array( 17, 16, 16 ), array( 14, 14, 13 ), '600', '600', 1.45 ),
		'compact' => cmm_preset_type( array( 16, 15, 15 ), array( 15, 14, 14 ), array( 13, 13, 13 ), '600', '600', 1.45 ),
	);
	$out = array();
	foreach ( cmm_list_styles() as $k => $label ) {
		$out[ $k ] = array(
			'label'  => $label,
			'values' => array( 'list_img_pos' => 'left', 'list_price' => 'right' ),
			'type'   => $types[ $k ],
		);
	}
	return $out;
}

/**
 * The list style in use ('compact' from before, a layout: lines).
 *
 * @param array  $s      Settings.
 * @param string $layout list | compact.
 * @return string
 */
function cmm_list_style( $s, $layout = 'list' ) {
	if ( 'compact' === $layout ) {
		return 'lines';
	}
	return isset( cmm_list_styles()[ $s['list_style'] ] ) ? $s['list_style'] : 'cards';
}

/**
 * The dots between the name and the price on the dish cards (a list with the
 * price on the right), on each screen. Not chosen yet: as before, on in the
 * look “Restaurant menu” only.
 *
 * @param array  $s     Settings.
 * @param string $style The list's look (cmm_list_style()); '' = as set.
 * @return array 'd' | 't' | 'm' => bool.
 */
function cmm_list_leader( $s, $style = '' ) {
	$v = isset( $s['list_leader'] ) ? $s['list_leader'] : '';
	if ( '' === implode( '', array_map( 'strval', cmm_dev_values( $v ) ) ) ) {
		$style = '' !== $style ? $style : cmm_list_style( $s, isset( $s['default_layout'] ) && 'compact' === $s['default_layout'] ? 'compact' : 'list' );
		return array_fill_keys( array( 'd', 't', 'm' ), 'menu' === $style );
	}
	return cmm_dev_bools( $v );
}

/**
 * A list style's standard picture size and gap on each screen.
 *
 * @param string $style cmm_list_styles() key.
 * @return array [ 'img' => d/t/m, 'gap' => d/t/m ].
 */
/**
 * The list's columns when not set (Default): two on a computer and a tablet,
 * one on a phone.
 *
 * @return array 'd' | 't' | 'm' => number.
 */
function cmm_list_cols_look() {
	return array( 'd' => 2, 't' => 2, 'm' => 1 );
}

/**
 * The columns of the list on each screen: its own, else the larger screen's
 * set one, else the default (cmm_list_cols_look()).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => 1–3.
 */
function cmm_list_cols( $s ) {
	$out = array();
	foreach ( cmm_dev_chain_look( isset( $s['list_cols'] ) ? $s['list_cols'] : array(), cmm_list_cols_look() ) as $dev => $one ) {
		$out[ $dev ] = max( 1, min( 3, (int) $one[0] ) );
	}
	return $out;
}

function cmm_list_looks( $style ) {
	$small = array( 'd' => 64, 't' => 64, 'm' => 56 );
	$big   = array( 'd' => 120, 't' => 120, 'm' => 84 );
	$none  = array( 'd' => 0, 't' => 0, 'm' => 0 );
	return array(
		'img' => in_array( $style, array( 'menu', 'compact' ), true ) ? $small : $big,
		'gap' => 'cards' === $style ? array( 'd' => 14, 't' => 14, 'm' => 14 ) : ( 'compact' === $style ? array( 'd' => 8, 't' => 8, 'm' => 8 ) : $none ),
	);
}

/**
 * What each screen uses when the larger screens' value is not one's own:
 * its own value; else the larger screen's, when that one (or one above it)
 * was set; else this screen's own standard ($look).
 *
 * @param mixed $v    Saved value (cmm_dev_values()).
 * @param array $look 'd' | 't' | 'm' => standard.
 * @return array 'd' | 't' | 'm' => [ value, set (bool) ].
 */
function cmm_dev_chain_look( $v, $look ) {
	$out  = array();
	$prev = null;
	foreach ( cmm_dev_values( $v ) as $dev => $one ) {
		if ( '' !== $one ) {
			$prev = $one;
		}
		$out[ $dev ] = null !== $prev ? array( $prev, true ) : array( (string) $look[ $dev ], false );
	}
	return $out;
}

/**
 * Style of the search (Appearance → Search) on? Its switch; not chosen yet: on when its box or background is
 * set or its shadow is not the standard one (both are in the same card).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_search_box_on( $s ) {
	if ( cmm_box_on( $s, 'search', array( 'search_bg', 'search_bg_focus' ) ) ) { // Its background is in it too.
		return true;
	}
	if ( isset( $s['search_box'] ) && '' !== (string) $s['search_box'] ) {
		return false; // Chosen off.
	}
	$d = cmm_default_settings();
	foreach ( cmm_search_shadow_keys() as $k ) {
		if ( isset( $s[ $k ] ) && (string) $s[ $k ] !== (string) $d[ $k ] ) {
			return true; // Its own shadow.
		}
	}
	return false;
}

/**
 * The settings of the search field's shadow (on by default: a light one).
 *
 * @return string[]
 */
function cmm_search_shadow_keys() {
	return array_values( preg_grep( '/^search_shadow/', array_keys( cmm_default_settings() ) ) );
}

/**
 * What the search field looks like now: what its empty numbers take.
 *
 * @return array margin | border | padding | radius => [4].
 */
function cmm_search_look() {
	return array(
		'margin'  => array( 0, 0, 0, 0 ),
		'border'  => array( 1, 1, 1, 1 ),
		'padding' => array( 12, 16, 12, 16 ),
		'radius'  => array( 100, 100, 100, 100 ),
	);
}

/**
 * What the picture of a category has now (its box, empty settings take it):
 * a space under it, no frame, no inner space, the corners of Settings →
 * Appearance → Colours and shape.
 *
 * @param array|null $s Settings (null: the saved ones).
 * @return array margin | border | padding | radius => [4].
 */
function cmm_catimg_look( $s = null ) {
	$s = null === $s ? cmm_settings() : $s;
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	return array(
		'margin'  => array( 0, 0, 13, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => array( 0, 0, 0, 0 ),
		'radius'  => array( $r, $r, $r, $r ),
	);
}

/**
 * The proportions of the picture of a category saved before they were two
 * numbers on each screen (a backup, the saved settings): from the list (“as
 * the picture”: none, 16 : 9 now; “own”: the width : height); the same for a
 * complex menu as a category (fx…). The frame of the menu photo saved
 * before its switch: on when a width is set.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_catimg_migrate( $s ) {
	if ( ! is_array( $s ) ) {
		return $s;
	}
	foreach ( array( '', 'fx' ) as $p ) {
		$k = $p . 'catimg_';
		if ( isset( $s[ $k . 'ratio_w' ] ) && ! is_array( $s[ $k . 'ratio_w' ] ) || isset( $s[ $k . 'ratio' ] ) ) {
			$w   = isset( $s[ $k . 'ratio_w' ] ) && is_scalar( $s[ $k . 'ratio_w' ] ) ? max( 1, min( 50, absint( $s[ $k . 'ratio_w' ] ) ) ) : 4;
			$h   = isset( $s[ $k . 'ratio_h' ] ) && is_scalar( $s[ $k . 'ratio_h' ] ) ? max( 1, min( 50, absint( $s[ $k . 'ratio_h' ] ) ) ) : 3;
			$all = cmm_dev_values( isset( $s[ $k . 'ratio' ] ) ? $s[ $k . 'ratio' ] : '' );
			$rw  = array();
			$rh  = array();
			foreach ( $all as $dev => $one ) {
				$pair       = 'custom' === $one ? array( $w, $h ) : ( preg_match( '#^(\d{1,2})/(\d{1,2})$#', (string) $one, $m ) ? array( (int) $m[1], (int) $m[2] ) : array( '', '' ) );
				$rw[ $dev ] = (string) $pair[0];
				$rh[ $dev ] = (string) $pair[1];
			}
			$s[ $k . 'ratio_w' ] = $rw;
			$s[ $k . 'ratio_h' ] = $rh;
			unset( $s[ $k . 'ratio' ] );
		}
	}
	// The markers of the dishes are gone; their switch showed the diets too: now the diets' own (the cards, a complex menu).
	foreach ( array( 'show_' => 'show_diets', 'fx_show_' => 'fx_show_diets' ) as $p => $k ) {
		if ( array_key_exists( $p . 'badges', $s ) ) {
			if ( ! array_key_exists( $k, $s ) ) {
				$s[ $k ] = empty( $s[ $p . 'badges' ] ) ? 0 : 1;
			}
			unset( $s[ $p . 'badges' ] );
		}
	}
	unset( $s['dm_show_badges'] );
	// The dish grid's proportions from before (a ratio of a list or “own” width : height, one for all screens): the computer's.
	if ( isset( $s['grid_ratio_w'] ) && ! is_array( $s['grid_ratio_w'] ) || isset( $s['grid_ratio'] ) ) {
		$one  = isset( $s['grid_ratio'] ) && is_scalar( $s['grid_ratio'] ) ? (string) $s['grid_ratio'] : '';
		$w    = isset( $s['grid_ratio_w'] ) && is_scalar( $s['grid_ratio_w'] ) ? max( 1, min( 50, absint( $s['grid_ratio_w'] ) ) ) : 4;
		$h    = isset( $s['grid_ratio_h'] ) && is_scalar( $s['grid_ratio_h'] ) ? max( 1, min( 50, absint( $s['grid_ratio_h'] ) ) ) : 3;
		$pair = 'custom' === $one ? array( $w, $h ) : ( preg_match( '#^(\d{1,2})/(\d{1,2})$#', $one, $m ) ? array( (int) $m[1], (int) $m[2] ) : array( '', '' ) );
		$s['grid_ratio_w'] = array( 'd' => (string) $pair[0], 't' => '', 'm' => '' );
		$s['grid_ratio_h'] = array( 'd' => (string) $pair[1], 't' => '', 'm' => '' );
		unset( $s['grid_ratio'] );
	}
	// “Not while the category buttons are pictures” from before: the photo off on every screen while they are.
	if ( array_key_exists( 'cats_hide_img', $s ) ) {
		$view = isset( $s['cat_view'] ) ? $s['cat_view'] : 'menus';
		$view = 'menus' === $view ? ( isset( $s['menus_nav'] ) && 'images' === $s['menus_nav'] ? 'images' : 'buttons' ) : $view;
		if ( ! empty( $s['cats_hide_img'] ) && 'images' === $view ) {
			$s['catimg_show'] = array( 'd' => '0', 't' => '', 'm' => '' );
		}
		unset( $s['cats_hide_img'] );
	}
	// The menu photo's corners, the space under it and its frame (one width on the screens it was on) from before
	// its Style of the photo: into its box, so it looks the same.
	$old = array( 'menuimg_space', 'menuimg_border_on', 'menuimg_bw' );
	if ( array_intersect( $old, array_keys( $s ) ) || ( isset( $s['menuimg_radius']['d'] ) && ! is_array( $s['menuimg_radius']['d'] ) ) ) {
		$val = static function ( $k ) use ( $s ) {
			return cmm_dev_values( isset( $s[ $k ] ) ? $s[ $k ] : '' );
		};
		$num = static function ( $v, $max ) {
			return is_numeric( $v ) ? (string) max( 0, min( $max, (int) $v ) ) : '';
		};
		$bw  = $val( 'menuimg_bw' );
		$on  = isset( $s['menuimg_border_on'] ) ? $s['menuimg_border_on'] : ( array_filter( array_map( 'intval', $bw ) ) ? 1 : 0 ); // Before its switch: on where a width was set.
		$on  = cmm_dev_bools( cmm_dev_chain( $on, '0' ) );
		$bw  = cmm_dev_chain( $bw, '' );
		$rad = isset( $s['menuimg_radius'] ) && ! ( isset( $s['menuimg_radius']['d'] ) && is_array( $s['menuimg_radius']['d'] ) ) ? $val( 'menuimg_radius' ) : array( 'd' => '', 't' => '', 'm' => '' );
		$sp  = $val( 'menuimg_space' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$r = $num( $rad[ $dev ], 200 );
			$w = array_filter( $on ) ? ( $on[ $dev ] ? ( is_numeric( $bw[ $dev ] ) ? $num( $bw[ $dev ], 20 ) : '1' ) : '0' ) : ''; // Each screen given: one without it not the larger screen's.
			$s['menuimg_radius'][ $dev ] = array_fill( 0, 4, $r );
			$s['menuimg_border'][ $dev ] = array_fill( 0, 4, $w );
			$s['menuimg_margin'][ $dev ] = array( '', '', $num( $sp[ $dev ], 200 ), '' );
			$s['menuimg_padding'][ $dev ] = array( '', '', '', '' );
		}
		$s['menuimg_margin_link'] = 0;
		$s['menuimg_border_link'] = 1;
		$s['menuimg_radius_link'] = 1;
		foreach ( $old as $k ) {
			unset( $s[ $k ] );
		}
	}
	return $s;
}

/**
 * The thin line inside the block of a category: its distance from the edge
 * in px, 0 = none (its switch off; on without a distance: 8).
 *
 * @param array  $s Settings.
 * @param string $p '' | 'fx'.
 * @return int
 */
function cmm_catbox_inner( $s, $p = '' ) {
	$dist = isset( $s[ $p . 'catbox_inner' ] ) ? (int) $s[ $p . 'catbox_inner' ] : 0;
	$on   = isset( $s[ $p . 'catbox_inner_on' ] ) && '' !== (string) $s[ $p . 'catbox_inner_on' ] ? ! empty( $s[ $p . 'catbox_inner_on' ] ) : $dist > 0;
	if ( ! $on ) {
		return 0;
	}
	return $dist > 0 ? min( 200, $dist ) : 8;
}

/**
 * The numbers of the ornament over a category's name: key => [min, max,
 * standard on a computer / tablet, on a phone, CSS unit].
 *
 * @return array
 */
function cmm_orn_limits() {
	return array(
		'len'     => array( 0, 600, 150, 48, 'px' ),
		'thick'   => array( 1, 10, 1, 1, 'px' ),
		'opacity' => array( 0, 100, 45, 45, '%' ),
		'size'    => array( 2, 40, 6, 6, 'px' ),
		'fsize'   => array( 8, 60, 13, 13, 'px' ),
		'h'       => array( 8, 300, 40, 40, 'px' ),
	);
}

/**
 * A box ('tabs_…', 'search_…') on each screen: the computer's empty numbers
 * the look's, the tablet's and the phone's empty ones the larger screen's.
 *
 * @param array  $s    Settings.
 * @param string $p    Prefix.
 * @param string $g    margin | border | padding | radius.
 * @param array  $look Its look (numbers of each group).
 * @return array 'd' | 't' | 'm' => [4 numbers].
 */
function cmm_look_box( $s, $p, $g, $look ) {
	$max  = array( 'margin' => cmm_box_max(), 'border' => cmm_box_max(), 'padding' => cmm_box_max(), 'radius' => cmm_radius_max() );
	$box  = cmm_box_value( $s[ $p . '_' . $g ], $max[ $g ] );
	foreach ( $box['d'] as $i => $v ) {
		if ( '' === $v ) {
			$box['d'][ $i ] = $look[ $g ][ $i ];
		}
	}
	if ( 'border' !== $g ) {
		$box = cmm_box_clamp( $box, cmm_box_units( $s[ $p . '_' . $g . '_unit' ] ), 50 );
	}
	return cmm_box_resolved( $box, 0 );
}

/**
 * A colour as "#rrggbb": from "#rgb" / "#rrggbb" or "rgb(r, g, b)" / "rgba(…)"
 * (the opacity left out); anything else: ''.
 *
 * @param mixed $v Colour.
 * @return string
 */
function cmm_css_color_hex( $v ) {
	$v = is_string( $v ) ? trim( $v ) : '';
	if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i', $v, $m ) ) {
		return sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
	}
	$hex = (string) sanitize_hex_color( $v );
	return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
}

/**
 * Colour palette for the colour pickers: the theme's colours first, then
 * black, white and greys. Each colour once (its first name).
 *
 * @return array [ [ 'color' => '#rrggbb', 'name' => string ], ... ]
 */
function cmm_palette() {
	$colors = array();

	// TheFox (Redux option "rd_data").
	if ( 'thefox' === get_template() ) {
		$rd    = get_option( 'rd_data' );
		$names = array(
			'rd_content_hl_color'      => __( 'Theme accent colour', 'restaurant-menu-manager' ),
			'rd_content_text_color'    => __( 'Theme text colour', 'restaurant-menu-manager' ),
			'rd_title_color'           => __( 'Theme heading colour', 'restaurant-menu-manager' ),
			'rd_content_grey_color'    => __( 'Theme light background', 'restaurant-menu-manager' ),
			'rd_content_border_color'  => __( 'Theme border', 'restaurant-menu-manager' ),
		);
		foreach ( $names as $key => $name ) {
			$colors[] = array(
				'color' => is_array( $rd ) && isset( $rd[ $key ] ) ? (string) sanitize_hex_color( $rd[ $key ] ) : '',
				'name'  => $name,
			);
		}
	}

	// Woodmart (its options "xts-woodmart-options": { idle, hover } each, rgb() or #hex). Copied as they are now: no link to the theme.
	if ( 'woodmart' === get_template() ) {
		$wm    = get_option( 'xts-woodmart-options' );
		$names = array(
			'primary-color'   => array( 'idle', __( 'Theme primary colour', 'restaurant-menu-manager' ) ),
			'secondary-color' => array( 'idle', __( 'Theme secondary colour', 'restaurant-menu-manager' ) ),
			'link-color'      => array( 'idle', __( 'Theme link colour', 'restaurant-menu-manager' ) ),
		);
		foreach ( $names as $key => $pair ) {
			$v        = is_array( $wm ) && isset( $wm[ $key ][ $pair[0] ] ) ? $wm[ $key ][ $pair[0] ] : '';
			$colors[] = array(
				'color' => cmm_css_color_hex( $v ),
				'name'  => $pair[1],
			);
		}
	}

	// Any theme's editor palette (theme.json / add_theme_support).
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palette = wp_get_global_settings( array( 'color', 'palette', 'theme' ) );
		foreach ( is_array( $palette ) ? $palette : array() as $entry ) {
			if ( is_array( $entry ) && isset( $entry['color'] ) ) {
				$colors[] = array(
					'color' => (string) sanitize_hex_color( $entry['color'] ),
					'name'  => isset( $entry['name'] ) ? sanitize_text_field( $entry['name'] ) : '',
				);
			}
		}
	}

	$colors = array_merge(
		$colors,
		array(
			array( 'color' => '#000000', 'name' => __( 'Black', 'restaurant-menu-manager' ) ),
			array( 'color' => '#444444', 'name' => __( 'Dark grey', 'restaurant-menu-manager' ) ),
			array( 'color' => '#888888', 'name' => __( 'Grey', 'restaurant-menu-manager' ) ),
			array( 'color' => '#cccccc', 'name' => __( 'Light grey', 'restaurant-menu-manager' ) ),
			array( 'color' => '#ffffff', 'name' => __( 'White', 'restaurant-menu-manager' ) ),
		)
	);

	$out  = array();
	$seen = array();
	foreach ( $colors as $c ) {
		$hex = strtolower( $c['color'] );
		if ( 7 !== strlen( $hex ) || isset( $seen[ $hex ] ) ) {
			continue;
		}
		$seen[ $hex ] = true;
		$out[]        = array( 'color' => $hex, 'name' => $c['name'] ? $c['name'] : $hex );
	}
	return $out;
}

/**
 * Sanitize rich text from the editor (same rules as post content).
 *
 * @param mixed $html HTML.
 */
function cmm_kses_rich( $html ) {
	return trim( wp_kses_post( (string) $html ) );
}

/**
 * Rich text for output: paragraphs + allowed HTML.
 *
 * @param string $html HTML.
 */
function cmm_rich_html( $html ) {
	return wp_kses_post( wpautop( (string) $html ) );
}

/**
 * TinyMCE settings for every description editor: full toolbar,
 * the colour palette (the theme's colours) and font sizes.
 */
function cmm_editor_tinymce( $for_php_editor = false ) {
	$map = array();
	foreach ( cmm_palette() as $c ) {
		$map[] = strtoupper( substr( $c['color'], 1 ) );
		$map[] = $c['name'];
	}
	return array(
		// Three rows that each fit a half-width window column (~520 px), so no button
		// wraps onto a line of its own: text style | paragraph, links, image | tools.
		'toolbar1'         => 'formatselect,fontsizeselect,bold,italic,underline,strikethrough,forecolor,backcolor',
		'toolbar2'         => 'alignleft,aligncenter,alignright,alignjustify,bullist,numlist,outdent,indent,blockquote,hr,link,unlink,cmmmedia',
		// "Insert image" in the toolbar (assets/tinymce-media.js) instead of the "Add Media" button above.
		'external_plugins' => $for_php_editor ? wp_json_encode( array( 'cmmmedia' => CMM_URL . 'assets/tinymce-media.js?ver=' . cmm_asset_ver( 'tinymce-media.js' ) ) ) : array( 'cmmmedia' => CMM_URL . 'assets/tinymce-media.js?ver=' . cmm_asset_ver( 'tinymce-media.js' ) ),
		'cmm_media_title'  => __( 'Insert image', 'restaurant-menu-manager' ),
		'toolbar3'         => 'removeformat,charmap,undo,redo,fullscreen',
		'toolbar4'         => '',
		'block_formats'    => __( 'Paragraph', 'restaurant-menu-manager' ) . '=p;' . __( 'Heading 3', 'restaurant-menu-manager' ) . '=h3;' . __( 'Heading 4', 'restaurant-menu-manager' ) . '=h4;' . __( 'Heading 5', 'restaurant-menu-manager' ) . '=h5',
		'fontsize_formats' => '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
		// wp_editor() takes it as a JSON string; wp.editor.initialize() as an array.
		'textcolor_map'    => $for_php_editor ? wp_json_encode( $map ) : $map,
		'textcolor_cols'   => 5,
		'wpautop'          => true,
	);
}

/**
 * The screens where a part is off (Settings → Appearance → Categories: shown
 * on each screen, '' on a tablet / phone = as the larger screen).
 *
 * @param mixed $v Value on each screen (1 | 0).
 * @return string[] Of d, t, m.
 */
function cmm_dev_off( $v ) {
	return array_keys( cmm_dev_chain( $v, '1' ), '0', true );
}

/**
 * Classes that hide a part on some screens (the design's CSS), '' for none.
 *
 * @param string[] $off  Of d, t, m.
 * @param string   $base cmm-hide (not shown) | cmm-sr (only for screen readers).
 * @return string With a space before.
 */
function cmm_dev_classes( $off, $base = 'cmm-hide' ) {
	return $off ? ' ' . $base . '-' . implode( ' ' . $base . '-', $off ) : '';
}

/**
 * A width on each screen as CSS: the number with its unit, the empty ones as
 * the larger screen's; none set at all: [].
 *
 * @param mixed  $v    Value on each screen.
 * @param string $unit px | %.
 * @return array d|t|m => CSS ('auto' for none).
 */
function cmm_dev_widths( $v, $unit ) {
	$v = cmm_dev_values( $v );
	if ( '' === implode( '', $v ) ) {
		return array();
	}
	$unit = '%' === $unit ? '%' : 'px';
	$out  = array();
	foreach ( cmm_dev_chain( $v, '' ) as $dev => $n ) {
		$out[ $dev ] = is_numeric( $n ) && (float) $n > 0 ? min( '%' === $unit ? 100 : 3000, (int) $n ) . $unit : 'auto';
	}
	return $out;
}

/**
 * An alignment on each screen (left | center | right), the empty ones as the
 * larger screen's; none set at all: [].
 *
 * @param mixed $v Value on each screen.
 * @return array d|t|m => left | center | right.
 */
function cmm_dev_aligns( $v ) {
	$v = cmm_dev_values( $v );
	if ( '' === implode( '', $v ) ) {
		return array();
	}
	$out = array();
	foreach ( cmm_dev_chain( $v, 'left' ) as $dev => $a ) {
		$out[ $dev ] = in_array( $a, array( 'center', 'right' ), true ) ? $a : 'left';
	}
	return $out;
}
/**
 * The two kinds of buttons of the website (Settings → Appearance → Basics →
 * Buttons): btn1 = main (filled: Add, Add the menu, Order …), btn2 = other
 * (outlined: Cancel, Print …). Their own buttons (categories, filters, tabs,
 * search, cart icon) have their own settings.
 *
 * @return array prefix => label.
 */
function cmm_button_kinds() {
	return array(
		'btn1' => __( 'Main button', 'restaurant-menu-manager' ),
		'btn2' => __( 'Other buttons', 'restaurant-menu-manager' ),
	);
}

/**
 * What a button sets on each screen: key => [ CSS variable, min, max, unit ]
 * (numbers) or [ CSS variable, allowed values ] (lists).
 *
 * @return array
 */
function cmm_button_dev_props() {
	return array(
		'size'      => array( 'fs', 8, 40, 'px' ),
		'weight'    => array( 'fw', array( '300', '400', '500', '600', '700', '800' ) ),
		'transform' => array( 'tt', array( 'none', 'uppercase', 'capitalize' ) ),
		'letter'    => array( 'ls', -2, 10, 'px', true ), // Letter-spacing: decimals.
		'height'    => array( 'h', 0, 120, 'px' ),
	);
}

/**
 * The buttons as the design draws them (empty numbers of their frame, Basics
 * → Buttons: these): a border of 1 px, 8 px above and below, 18 px at the
 * sides, the corners of Colours and shape.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_button_look( $s ) {
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	return array(
		'margin'  => array( 0, 0, 0, 0 ),
		'border'  => array( 1, 1, 1, 1 ),
		'padding' => array( 8, 18, 8, 18 ),
		'radius'  => array( $r, $r, $r, $r ),
	);
}

/**
 * The buttons' frame saved before 2026-12-13 (one border, one corner, the
 * padding above and below and at the sides on each screen): as the box of
 * four (the sides, the corners) it is now.
 *
 * @param array $saved Saved settings.
 * @return array
 */
function cmm_button_migrate( $saved ) {
	foreach ( array_keys( cmm_button_kinds() ) as $p ) {
		foreach ( array( 'border', 'radius' ) as $g ) {
			$k = $p . '_' . $g;
			if ( isset( $saved[ $k ] ) && ! is_array( isset( $saved[ $k ]['d'] ) ? $saved[ $k ]['d'] : ( is_array( $saved[ $k ] ) ? reset( $saved[ $k ] ) : null ) ) ) {
				$box = array();
				foreach ( cmm_dev_values( $saved[ $k ] ) as $dev => $v ) {
					$box[ $dev ] = array_fill( 0, 4, $v );
				}
				$saved[ $k ] = $box;
			}
		}
		if ( isset( $saved[ $p . '_pad_y' ] ) || isset( $saved[ $p . '_pad_x' ] ) ) {
			if ( ! isset( $saved[ $p . '_padding' ] ) ) {
				$y    = cmm_dev_values( isset( $saved[ $p . '_pad_y' ] ) ? $saved[ $p . '_pad_y' ] : '' );
				$x    = cmm_dev_values( isset( $saved[ $p . '_pad_x' ] ) ? $saved[ $p . '_pad_x' ] : '' );
				$box  = array();
				$same = true;
				foreach ( $y as $dev => $v ) {
					$box[ $dev ] = array( $v, $x[ $dev ], $v, $x[ $dev ] );
					$same         = $same && $v === $x[ $dev ];
				}
				$saved[ $p . '_padding' ]      = $box;
				$saved[ $p . '_padding_link' ] = $same ? 1 : 0;
			}
			unset( $saved[ $p . '_pad_y' ], $saved[ $p . '_pad_x' ] );
		}
		// Saved before the choice Default / Custom: custom when a number of the frame is set (the look as it was).
		if ( ! isset( $saved[ $p . '_frame' ] ) ) {
			foreach ( array( 'border', 'padding', 'radius' ) as $g ) {
				if ( isset( $saved[ $p . '_' . $g ] ) && '' !== implode( '', array_map( 'implode', cmm_box_value( $saved[ $p . '_' . $g ], cmm_radius_max() ) ) ) ) {
					$saved[ $p . '_frame' ] = 'custom';
				}
			}
		}
	}
	return $saved;
}

/**
 * The buttons' settings, all empty (= as the design).
 *
 * @return array
 */
function cmm_button_defaults() {
	$d = array();
	foreach ( array_keys( cmm_button_kinds() ) as $p ) {
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
				$d[ $p . '_' . $k . $sfx ] = '';
			}
		}
		foreach ( array_keys( cmm_button_dev_props() ) as $k ) {
			$d[ $p . '_' . $k ] = array( 'd' => '', 't' => '', 'm' => '' );
		}
		$d[ $p . '_font' ]  = ''; // '' (as now) | main | heading.
		$d[ $p . '_frame' ] = ''; // The frame: '' (Default: the design's; what is set kept) | custom.
		// The frame (cmm_button_look()): its sides, the space in it, the corners; on each screen, px (the space and the corners also %).
		foreach ( array( 'border' => 1, 'padding' => 0, 'radius' => 1 ) as $g => $link ) {
			$d[ $p . '_' . $g ]           = array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
			$d[ $p . '_' . $g . '_link' ] = $link;
		}
		$d[ $p . '_padding_unit' ] = array( 'px', 'px', 'px', 'px' );
		$d[ $p . '_radius_unit' ]  = array( 'px', 'px', 'px', 'px' );
		$d[ $p . '_shadow' ]        = 0;
		$d[ $p . '_shadow_x' ]      = 0;
		$d[ $p . '_shadow_y' ]      = 4;
		$d[ $p . '_shadow_blur' ]   = 12;
		$d[ $p . '_shadow_spread' ] = 0;
		$d[ $p . '_shadow_color' ]  = 'rgba(0,0,0,0.15)';
	}
	return $d;
}

/**
 * The buttons' CSS variables (the design's CSS: --cmm-b1-… / --cmm-b2-…, on
 * each screen -d / -t / -m); none set: none.
 *
 * @param array $s Settings.
 * @return array CSS variable => value.
 */
function cmm_button_vars( $s ) {
	$vars = array();
	foreach ( array( 'btn1' => 'b1', 'btn2' => 'b2' ) as $p => $v ) {
		$hover = false;
		foreach ( array( '' => '', '_hover' => '-h', '_active' => '-a' ) as $sfx => $st ) {
			foreach ( array( 'bg' => 'bg', 'color' => 'c', 'bcolor' => 'bc' ) as $k => $css ) {
				$c = cmm_sanitize_color( isset( $s[ $p . '_' . $k . $sfx ] ) ? $s[ $p . '_' . $k . $sfx ] : '' );
				if ( $c ) {
					$vars[ '--cmm-' . $v . '-' . $css . $st ] = $c;
					$hover = $hover || '' !== $st;
				}
			}
		}
		if ( $hover ) {
			$vars[ '--cmm-' . $v . '-filter' ] = 'none'; // Own hover / active colours: not also darker.
		}
		foreach ( cmm_button_dev_props() as $k => $prop ) {
			$all = cmm_dev_values( isset( $s[ $p . '_' . $k ] ) ? $s[ $p . '_' . $k ] : '' );
			if ( '' === implode( '', $all ) ) {
				continue;
			}
			foreach ( cmm_dev_chain( $all, '' ) as $dev => $one ) {
				if ( '' === $one ) {
					continue;
				}
				if ( is_array( $prop[1] ) ) {
					if ( in_array( $one, $prop[1], true ) ) {
						$vars[ '--cmm-' . $v . '-' . $prop[0] . '-' . $dev ] = $one;
					}
				} elseif ( is_numeric( $one ) ) {
					$vars[ '--cmm-' . $v . '-' . $prop[0] . '-' . $dev ] = max( $prop[1], min( $prop[2], empty( $prop[4] ) ? (int) $one : round( (float) $one, 2 ) ) ) . $prop[3];
				}
			}
		}
		if ( isset( $s[ $p . '_font' ] ) && in_array( $s[ $p . '_font' ], array( 'main', 'heading' ), true ) ) {
			$vars[ '--cmm-' . $v . '-ff' ] = 'var(' . ( 'heading' === $s[ $p . '_font' ] ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit)';
		}
		// The frame (Custom): only the groups set, on each screen the four (the empty ones: the design's, the larger screen's).
		foreach ( array( 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $css ) {
			$k = $p . '_' . $g;
			if ( ! isset( $s[ $p . '_frame' ] ) || 'custom' !== $s[ $p . '_frame' ] || ! isset( $s[ $k ] ) || '' === implode( '', array_map( 'implode', cmm_box_value( $s[ $k ], 'radius' === $g ? cmm_radius_max() : cmm_box_max() ) ) ) ) {
				continue;
			}
			$units = 'border' === $g ? array_fill( 0, 4, 'px' ) : cmm_box_units( isset( $s[ $k . '_unit' ] ) ? $s[ $k . '_unit' ] : 'px' );
			foreach ( cmm_look_box( $s + array( $k . '_unit' => 'px' ), $p, $g, cmm_button_look( $s ) ) as $dev => $nums ) {
				$parts = array();
				foreach ( $nums as $i => $n ) {
					$parts[] = $n . $units[ $i ];
				}
				$vars[ '--cmm-' . $v . '-' . $css . '-' . $dev ] = implode( ' ', $parts );
			}
		}
		if ( ! empty( $s[ $p . '_shadow' ] ) ) {
			$vars[ '--cmm-' . $v . '-sh' ] = (int) $s[ $p . '_shadow_x' ] . 'px ' . (int) $s[ $p . '_shadow_y' ] . 'px ' . max( 0, (int) $s[ $p . '_shadow_blur' ] ) . 'px ' . (int) $s[ $p . '_shadow_spread' ] . 'px ' . cmm_shadow_color( $s, $p );
		}
	}
	return $vars;
}
/**
 * The largest corners in px (the boxes of Appearance: pictures, tabs, cards,
 * windows, buttons). Larger than half the box, the browser rounds the whole
 * side (a “pill”), so a big number is that shape. In %: at most 50.
 *
 * @return int
 */
function cmm_radius_max() {
	return 999;
}
/**
 * The largest margin, border and padding in px of the boxes of Appearance
 * (pictures, tabs, search, category buttons, cards, windows): high enough
 * never to stand in the way, low enough to catch a typing mistake. In %:
 * at most 50 (cmm_box_clamp()).
 *
 * @return int
 */
function cmm_box_max() {
	return 999;
}
/**
 * The label on the menu and category pictures, set on each screen
 * (Appearance → Choosing a menu / Categories → Label): settings key (without
 * menus_ / cats_) => [ CSS variable, min, max, unit, decimals ] for numbers
 * or [ CSS variable, allowed values ] for lists.
 *
 * @return array
 */
function cmm_tile_label_props() {
	return array(
		'name_size'      => array( 'fs', 8, 80, 'px', false ),
		'name_weight'    => array( 'fw', array( '300', '400', '500', '600', '700', '800' ) ),
		'name_transform' => array( 'tt', array( 'none', 'uppercase', 'capitalize' ) ),
		'name_style'     => array( 'fst', array( 'normal', 'italic' ) ),
		'name_letter'    => array( 'ls', -2, 10, 'px', true ),
		'name_line'      => array( 'lh', 0.8, 3, '', true ),
		'name_align'     => array( 'na', array( 'start', 'center', 'end' ) ), // The menu pictures: the name left, centre, right.
		'count_size'     => array( 'cs', 8, 40, 'px', false ),
		'count_weight'   => array( 'cfw', array( '300', '400', '500', '600', '700', '800' ) ),
		'count_transform' => array( 'ctt', array( 'none', 'uppercase', 'capitalize' ) ),
		'count_style'    => array( 'cfst', array( 'normal', 'italic' ) ),
		'count_letter'   => array( 'cls', -2, 10, 'px', true ),
		'count_line'     => array( 'clh', 0.8, 3, '', true ),
		'count_align'    => array( 'cna', array( 'start', 'center', 'end' ) ),
		'cap_align'      => array( 'ca', array( 'start', 'center', 'end' ) ), // The whole caption: left, centre, right.
	);
}

/**
 * The label's CSS variables and classes (CMM_Frontend::tiles_nav()): only
 * what is set, so the rest stays as the layout of the pictures.
 *
 * @param array $s Settings, read as menus_… (cmm_cats_view() for categories).
 * @return array [ CSS variables, classes ].
 */
function cmm_tile_label_css( $s ) {
	$vars = '';
	$cls  = '';
	foreach ( cmm_tile_label_props() as $k => $p ) {
		$all = cmm_dev_values( isset( $s[ 'menus_' . $k ] ) ? $s[ 'menus_' . $k ] : '' );
		if ( '' === implode( '', $all ) ) {
			continue;
		}
		foreach ( cmm_dev_chain( $all, '' ) as $dev => $one ) {
			if ( '' === $one ) {
				continue;
			}
			if ( is_array( $p[1] ) ) {
				$val = in_array( $one, $p[1], true ) ? $one : '';
			} else {
				$val = is_numeric( $one ) ? max( $p[1], min( $p[2], $p[4] ? round( (float) $one, 2 ) : (int) $one ) ) . $p[3] : '';
			}
			if ( '' !== $val ) {
				$vars .= '--cmm-tn-' . $p[0] . '-' . $dev . ':' . $val . ';';
			}
		}
		$cls .= ' has-tn-' . $p[0];
	}
	foreach ( array( 'name_font' => 'ff', 'count_font' => 'cff' ) as $k => $v ) {
		$font = isset( $s[ 'menus_' . $k ] ) ? (string) $s[ 'menus_' . $k ] : '';
		if ( in_array( $font, array( 'main', 'heading' ), true ) ) {
			$vars .= '--cmm-tn-' . $v . ':var(' . ( 'heading' === $font ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit);';
			$cls  .= ' has-tn-' . $v;
		}
	}
	foreach ( array( 'name_bg' => 'bg', 'name_bg_hover' => 'bgh', 'name_bg_active' => 'bga', 'count_color' => 'cc', 'count_color_hover' => 'cch', 'count_color_active' => 'cca', 'count_bg' => 'cbg', 'count_bg_hover' => 'cbgh', 'count_bg_active' => 'cbga', 'cap_bg' => 'cpbg', 'cap_bg_hover' => 'cpbgh', 'cap_bg_active' => 'cpbga' ) as $k => $v ) {
		$c = cmm_sanitize_color( isset( $s[ 'menus_' . $k ] ) ? $s[ 'menus_' . $k ] : '' );
		if ( $c ) {
			$vars .= '--cmm-tn-' . $v . ':' . $c . ';';
			$cls  .= ' has-tn-' . $v;
		}
	}
	if ( isset( $s['menus_cap_valign'] ) && in_array( $s['menus_cap_valign'], array( 'start', 'center', 'end' ), true ) ) {
		$cls .= ' has-tn-cva-' . $s['menus_cap_valign'];
	}
	foreach ( array( 'name' => 'n', 'count' => 'c' ) as $k => $v ) { // The corners of the boxes: has-tn-nr-rounded, has-tn-cr-round …
		if ( isset( $s[ 'menus_' . $k . '_corners' ] ) && in_array( $s[ 'menus_' . $k . '_corners' ], array( 'rounded', 'round' ), true ) ) {
			$cls .= ' has-tn-' . $v . 'r-' . $s[ 'menus_' . $k . '_corners' ];
		}
	}
	return array( $vars, $cls );
}
/**
 * The head of a menu (its photo, name, description) as the design draws it (empty settings: these): 18px under
 * it, no frame, no padding, square corners.
 *
 * @return array
 */
function cmm_menubox_look() {
	return array(
		'margin'  => array( 0, 0, 18, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => array( 0, 0, 0, 0 ),
		'radius'  => array( 0, 0, 0, 0 ),
	);
}

/**
 * Style of the menu (Appearance → Menu) on? Its switch; not chosen yet: on when something of its own is set.
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_menustyle_on( $s ) {
	return cmm_box_on( $s, 'menubox', array( 'menubox_bs', 'menubox_bg', 'menubox_border_color', 'menubox_shadow' ) );
}

/**
 * The block of a category as the design draws it (empty settings: these):
 * 36px under it, no frame, no padding, square corners.
 *
 * @return array
 */
function cmm_catbox_look() {
	return array(
		'margin'  => array( 0, 0, 36, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => array( 0, 0, 0, 0 ),
		'radius'  => array( 0, 0, 0, 0 ),
	);
}
/**
 * The text of “Add the menu” of a complex menu (Settings → Appearance →
 * Complex menu → Price and ordering; '' = the plugin's).
 *
 * @return string
 */
function cmm_fx_btn_label() {
	$t = trim( (string) cmm_settings()['fx_btn_text'] );
	return '' !== $t ? $t : __( 'Add the menu', 'restaurant-menu-manager' );
}

/**
 * Where the price and “Add the menu” of a complex menu stand on each screen
 * (Complex menu → Price and ordering → Place): top | bottom | sticky; an empty
 * tablet / phone as the larger screen. One value from before 2026-12-12: the
 * computer's, so every screen.
 *
 * @param array $s Settings.
 * @return array d|t|m => top | bottom | sticky.
 */
function cmm_fx_places( $s ) {
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['fx_place'] ) ? $s['fx_place'] : '', 'bottom' ) as $dev => $p ) {
		$out[ $dev ] = in_array( $p, array( 'top', 'bottom', 'sticky' ), true ) ? $p : 'bottom';
	}
	return $out;
}

/**
 * The alignment of a complex menu's price block on each screen (Price and
 * ordering → Alignment): '' as the design | left | center | right. As saved:
 * '' on the computer and “default” on a tablet / phone are Default; an empty
 * tablet / phone is as the larger screen.
 *
 * @param array $s Settings.
 * @return array d|t|m => '' | left | center | right.
 */
function cmm_fx_aligns( $s ) {
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['fx_align'] ) ? $s['fx_align'] : '', '' ) as $dev => $a ) {
		$out[ $dev ] = in_array( $a, array( 'left', 'center', 'right' ), true ) ? $a : '';
	}
	return $out;
}

/**
 * A button's width on each screen as the form keeps it (Complex menu: “Add
 * the menu”, “Choose”): '' (computer: Default; tablet / phone: as the larger
 * screen) | auto (Default on a tablet / phone) | full. Saved before
 * 2026-12-12: one value ('' | full, the computer's) or a switch on each
 * screen (0 | 1).
 *
 * @param mixed $v Saved value.
 * @return array d|t|m => '' | auto | full.
 */
function cmm_dev_width_values( $v ) {
	// The switches from before: only 0 | 1 (an empty one as the larger screen); the list keeps '' | auto | full.
	$vals     = is_array( $v ) ? array_map( 'strval', array_filter( $v, 'is_scalar' ) ) : array();
	$switches = $vals && ! array_diff( $vals, array( '0', '1', '' ) ) && array_intersect( $vals, array( '0', '1' ) );
	if ( ! $switches ) {
		$out = array();
		foreach ( cmm_dev_values( $v ) as $dev => $one ) {
			$out[ $dev ] = in_array( $one, array( 'auto', 'full' ), true ) && ( 'd' !== $dev || 'full' === $one ) ? $one : '';
		}
		return $out;
	}
	// The switches: the computer's, then a tablet / phone only where it differs from the larger screen.
	$out  = array();
	$prev = false;
	foreach ( cmm_dev_bools( $v ) as $dev => $on ) {
		$out[ $dev ] = 'd' === $dev ? ( $on ? 'full' : '' ) : ( $on === $prev ? '' : ( $on ? 'full' : 'auto' ) );
		$prev        = $on;
	}
	return $out;
}

/**
 * The screens where a button is as wide as its place (cmm_dev_width_values()).
 *
 * @param mixed $v Saved value.
 * @return bool[] d|t|m => full.
 */
function cmm_dev_full( $v ) {
	$out = array();
	foreach ( cmm_dev_chain( cmm_dev_width_values( $v ), 'auto' ) as $dev => $w ) {
		$out[ $dev ] = 'full' === $w;
	}
	return $out;
}

/**
 * Does a box editor's border (Settings → Appearance: margin / border /
 * padding / radius) have a width above 0 on some screen? Its own numbers, an
 * empty one as the larger screen's, the computer's empty one as the greyed
 * standard ($look: as the preset). Without it, border-style and border-color
 * are greyed (admin-cart.js: borderLook()).
 *
 * @param mixed $v    Saved border (cmm_box_value()).
 * @param array $look The standard's four numbers (empty: 0).
 * @return bool
 */
function cmm_box_has( $v, $look = array() ) {
	$prev = array();
	foreach ( array( 0, 1, 2, 3 ) as $i ) {
		$prev[ $i ] = isset( $look[ $i ] ) ? (float) $look[ $i ] : 0;
	}
	foreach ( cmm_box_value( $v, 100 ) as $sides ) {
		foreach ( array( 0, 1, 2, 3 ) as $i ) {
			$n          = isset( $sides[ $i ] ) ? $sides[ $i ] : '';
			$prev[ $i ] = '' !== (string) $n ? (float) $n : $prev[ $i ];
			if ( $prev[ $i ] > 0 ) {
				return true;
			}
		}
	}
	return false;
}

/**
 * The choices of a button's width on each screen (cmm_dev_width_values()):
 * Default is '' on the computer and “auto” on a tablet / phone, where an
 * empty value is as the larger screen.
 *
 * @return array value => text.
 */
function cmm_btn_widths() {
	return array(
		''     => 'Default',
		'auto' => 'Default',
		'full' => __( 'Full width', 'restaurant-menu-manager' ),
	);
}

/**
 * The text of “Add” on the dish cards and of the added state (Settings →
 * Appearance → Dish cards → Content → Button; '' = the plugin's, in the site's
 * language). The dish window's own: cmm_dm_add_label().
 *
 * @param bool $added The added state.
 * @return string
 */
function cmm_add_label( $added = false ) {
	$s = cmm_settings();
	$t = trim( (string) ( $added ? $s['add_added_text'] : $s['add_text'] ) );
	return '' !== $t ? $t : ( $added ? __( 'Added', 'restaurant-menu-manager' ) : __( 'Add', 'restaurant-menu-manager' ) );
}

/**
 * The dish window's own text of “Add” and of the added state (Dish window →
 * Content → Button); '' = as on the dish cards.
 *
 * @param bool $added The added state.
 * @return string
 */
function cmm_dm_add_label( $added = false ) {
	$s = cmm_settings();
	return trim( (string) ( $added ? $s['dm_add_added_text'] : $s['dm_add_text'] ) );
}
/**
 * The cart's panel as the design draws it (empty box settings: these).
 *
 * @return array
 */
function cmm_cartv_look() {
	return array(
		'margin'  => array( 0, 0, 0, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => array( 0, 0, 0, 0 ),
		'radius'  => array( 0, 0, 0, 0 ),
	);
}

/**
 * The look of the cart (Appearance → Cart → Look of the cart) as CSS
 * variables and classes of its wrapper – only what is set, the rest as the
 * design.
 *
 * @param array $s Settings.
 * @return array [ CSS variable => value, classes ].
 */
function cmm_cartv_css( $s ) {
	$vars = array();
	$cls  = '';
	$col  = static function ( $k ) use ( $s ) {
		return isset( $s[ $k ] ) ? cmm_sanitize_color( $s[ $k ] ) : '';
	};
	$px   = static function ( $k, $min, $max ) use ( $s ) {
		return isset( $s[ $k ] ) && is_numeric( $s[ $k ] ) && '' !== trim( (string) $s[ $k ] ) ? max( $min, min( $max, (int) $s[ $k ] ) ) . 'px' : '';
	};
	// The panel: its width on each screen, side, background, the page under it.
	$w = cmm_dev_values( $s['cartv_width'] );
	if ( '' !== implode( '', $w ) ) {
		foreach ( cmm_dev_chain( $w, '' ) as $dev => $n ) {
			if ( is_numeric( $n ) ) {
				$vars[ '--cmm-cv-w-' . $dev ] = max( 260, min( 1600, (int) $n ) ) . 'px';
			}
		}
	}
	if ( 'left' === $s['cartv_side'] ) {
		$cls                  .= ' cmm-cart--left';
		$vars['--cmm-cv-from'] = '-100%';
	}
	foreach ( array( 'cartv_bg' => 'bg', 'cartv_overlay' => 'ov', 'cartv_border_color' => 'bc', 'cartv_head_bg' => 'hbg', 'cartv_close_bg' => 'cbg', 'cartv_close_color' => 'cc', 'cartv_line_color' => 'lc', 'cartv_price_color' => 'pc', 'cartv_step_bg' => 'sbg', 'cartv_step_color' => 'sc', 'cartv_step_bg_hover' => 'shbg', 'cartv_total_color' => 'gc', 'cartv_foot_bg' => 'fbg' ) as $k => $v ) {
		$c = $col( $k );
		if ( $c ) {
			$vars[ '--cmm-cv-' . $v ] = $c;
		}
	}
	$tc = $col( 'cartv_title_color' );
	if ( $tc ) {
		$vars['--cmm-cv-tc'] = $tc;
		$cls                .= ' has-cv-tc';
	}
	if ( 'center' === $s['cartv_title_align'] ) {
		$cls .= ' cmm-cart--title-center';
	}
	foreach ( array( 'cartv_close_size' => array( 'cs', 24, 64 ), 'cartv_img_radius' => array( 'ir', 0, 999 ), 'cartv_step_radius' => array( 'sr', 0, 999 ) ) as $k => $p ) {
		$v = $px( $k, $p[1], $p[2] );
		if ( '' !== $v ) {
			$vars[ '--cmm-cv-' . $p[0] ] = $v;
		}
	}
	$is = $px( 'cartv_img_size', 32, 200 );
	if ( '' !== $is ) {
		$vars['--cmm-cv-is'] = $is;
		$cls                .= ' has-cv-is';
	}
	if ( in_array( $s['cartv_line_style'], array( 'dotted', 'dashed', 'none' ), true ) ) {
		$vars['--cmm-cv-ls'] = $s['cartv_line_style'];
	}
	if ( 'none' === $s['cartv_total_line'] ) {
		$cls .= ' has-cv-tl';
	}
	// Its box: only the groups set (the others stay as the design – e.g. the window's corners).
	$units = array(
		'margin'  => cmm_box_units( $s['cartv_margin_unit'] ),
		'border'  => array_fill( 0, 4, 'px' ),
		'padding' => cmm_box_units( $s['cartv_padding_unit'] ),
		'radius'  => cmm_box_units( $s['cartv_radius_unit'] ),
	);
	foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
		if ( '' === implode( '', array_map( 'implode', cmm_box_value( $s[ 'cartv_' . $g ], 'radius' === $g ? cmm_radius_max() : cmm_box_max() ) ) ) ) {
			continue;
		}
		foreach ( cmm_look_box( $s, 'cartv', $g, cmm_cartv_look() ) as $dev => $nums ) {
			$parts = array();
			foreach ( $nums as $i => $n ) {
				$parts[] = $n . $units[ $g ][ $i ];
			}
			$vars[ '--cmm-cv-' . $v . '-' . $dev ] = implode( ' ', $parts );
		}
		$cls .= ' has-cv-' . $v;
	}
	if ( ! empty( $s['cartv_shadow'] ) ) {
		$vars['--cmm-cv-sh'] = (int) $s['cartv_shadow_x'] . 'px ' . (int) $s['cartv_shadow_y'] . 'px ' . max( 0, (int) $s['cartv_shadow_blur'] ) . 'px ' . (int) $s['cartv_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'cartv' );
	}
	return array( $vars, $cls );
}

/**
 * The headings font “as on the website” (Settings → Appearance → Fonts): a
 * small script reading the font the theme gives a heading in the menu and
 * handing it to the texts set to the headings font (cmm_type_css()). Nothing
 * ('') when the plugin has a headings font of its own.
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_theme_heading_js( $s = null ) {
	$s = $s ? $s : cmm_settings();
	if ( '' !== cmm_font_stack( isset( $s['heading_font'] ) ? $s['heading_font'] : '', $s ) ) {
		return '';
	}
	return "(function(){if(window.cmmThemeHeading){return;}window.cmmThemeHeading=1;var host=document.querySelector('.cmm')||document.body;if(!host){return;}var h=document.createElement('h3');h.setAttribute('aria-hidden','true');h.style.cssText='position:absolute;visibility:hidden;pointer-events:none;margin:0;left:-9999px';h.textContent='A';host.appendChild(h);var f=window.getComputedStyle(h).fontFamily;host.removeChild(h);if(f){var r=document.documentElement;r.style.setProperty('--cmm-theme-heading',f);r.classList.add('cmm-th');}})();";
}
