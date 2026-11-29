<?php
/**
 * Shared helper functions.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default plugin settings.
 */
function cmm_default_settings() {
	return array(
		// Prices.
		'currency'          => 'kr',
		'currency_position' => 'after', // after | before | dash.
		'decimals'          => 0,
		// Business type (see cmm_business_types()).
		'business'          => 'food',
		// Design (see cmm_designs()).
		'design'            => 'classic',
		'accent_color'      => '#b5651d',
		'text_color'        => '#222222',
		'muted_color'       => '#6b6b6b',
		'bg_color'          => '#ffffff',
		'card_color'        => '#faf7f2',
		'font_family'       => 'inherit',
		'heading_font'      => 'inherit',
		'font_size'         => 16,
		'radius'            => 10,
		'default_layout'    => 'list', // grid | list ('compact', from before: list, lines, no pictures).
		// Dish cards as a grid (Settings → Appearance → Dish cards); empty: as now.
		'grid_cols'         => array( 'd' => '', 't' => '', 'm' => '' ), // '' = auto (cards at least 250 px).
		'grid_gap'          => array( 'd' => '', 't' => '', 'm' => '' ),
		'grid_ratio'        => '', // '' = 190 px high; or a ratio of cmm_dish_ratios().
		'grid_ratio_w'      => 4, // For 'custom': width : height.
		'grid_ratio_h'      => 3,
		'grid_price'        => 'name', // name: under the name | image: on the picture.
		'grid_style'        => 'classic', // classic | overlay (text over the photo) | minimal | horizontal; see cmm_grid_styles().
		'grid_plus'         => 0, // A round “+” on the photo instead of “Add” under the text.
		'grid_lift'         => 0, // The card rises a little under the mouse.
		// Dish cards as a list.
		'list_style'        => 'cards', // cards | lines | menu (name …… price) | compact; see cmm_list_styles().
		'list_cols'         => array( 'd' => '', 't' => '', 'm' => '' ), // Columns of the list ('' = 1).
		'list_plus'         => 0, // A round “+” on the photo instead of “Add” under the text.
		'list_lift'         => 0, // The card rises a little under the mouse.
		'list_img'          => array( 'd' => '', 't' => '', 'm' => '' ), // Picture size, px ('' = 120, phone 84).
		'list_img_pos'      => 'left',
		'list_price'        => 'right', // right | name: under the name.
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
		'fx_layout'         => 'list', // list | card | courses | compact; see cmm_fx_layouts().
		'fx_place'          => 'top',  // The price and “Add the menu”: top | bottom | sticky (at the bottom of the screen).
		'fx_show_images'    => 1,
		'fx_show_desc'      => 1,
		'fx_show_ingr'      => 1,
		'fx_show_allergens' => 1,
		'fx_show_badges'    => 1,
		'fx_show_min'       => 1, // “minimum N persons”.
		'fx_show_child'     => 1, // The children's price.
		'fx_persons'        => 1, // − N + by “Add the menu”.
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
		'fx_bg'             => '',
		'fx_color'          => '',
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
		'dm_layout'         => 'classic', // classic | side (photo on the left) | panel (from the right) | text; see cmm_dm_layouts().
		'dm_phone'          => 'sheet',   // On a phone: sheet (from the bottom) | full (the whole screen).
		'dm_width'          => '',        // px ('' = the layout's).
		'dm_ratio'          => '',        // The photo: '' = as now, or cmm_dish_ratios().
		'dm_ratio_w'        => 4,         // For 'custom': width : height.
		'dm_ratio_h'        => 3,
		'dm_close'          => 'inside',  // The “×”: inside | outside (over the window).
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
		'dm_border_style'   => '',
		'dm_show_images'    => 1,
		'dm_show_prices'    => 1,
		'dm_show_badges'    => 1,
		'dm_show_desc'      => 1,
		'dm_show_ingr'      => 1,
		'dm_show_allergens' => 1,
		'dm_show_add'       => 1,
		'dm_qty'            => 1, // − 1 + by “Add” (not for dishes counted per person).
		'dm_arrows'         => 1, // ‹ › to the dish before / after.
		'dm_bg'             => '',
		'dm_color'          => '',
		'dm_bcolor'         => '',
		'dm_overlay'        => '', // The backdrop ('' = rgba(0,0,0,0.55)).
		'dm_blur'           => '', // The page behind blurred, px.
		'dm_shadow'               => 1,
		'dm_shadow_x'             => 0,
		'dm_shadow_y'             => 12,
		'dm_shadow_blur'          => 40,
		'dm_shadow_spread'        => 0,
		'dm_shadow_color'         => 'rgba(0,0,0,0.3)',
		'dm_shadow_mode_hover'    => '',
		'dm_shadow_mode_active'   => '',
		'dm_shadow_x_hover'       => '',
		'dm_shadow_y_hover'       => '',
		'dm_shadow_blur_hover'    => '',
		'dm_shadow_spread_hover'  => '',
		'dm_shadow_color_hover'   => '',
		'dm_shadow_x_active'      => '',
		'dm_shadow_y_active'      => '',
		'dm_shadow_blur_active'   => '',
		'dm_shadow_spread_active' => '',
		'dm_shadow_color_active'  => '',
		'show_images'       => 1,
		// What the dish cards show (the dish window shows everything).
		'show_desc'         => 1,
		'show_ingr'         => 1,
		'show_allergens'    => 1,
		'show_badges'       => 1,
		'show_add'          => 1, // The “Add” button (only in menus taking orders).
		'show_prices'       => 1,
		// Dish description in the card: lines shown (0 = all), click on a dish: 'expand' | 'modal'.
		'desc_lines'        => 3,
		'dish_click'        => 'expand',
		// Several menus on a page: buttons to choose one as 'tabs' or 'images' (pictures).
		'menus_nav'         => 'tabs',
		'menus_all_img'     => 0, // Picture of “All” when the menus are pictures (0 = small squares).
		'menus_tile'        => 'below', // Layout of the pictures: see cmm_menu_tile_layouts().
		'menus_tile_count'  => 1,       // The number of dishes on the pictures.
		// Pictures in a row and the space between them: computer, tablet, phone.
		'menus_cols'        => array( 'd' => 4, 't' => 3, 'm' => 2 ),
		'menus_gap'         => array( 'd' => 16, 't' => 14, 'm' => 10 ),
		// Shape of the pictures: ratio of the picture ('auto' = as the layout), corners in px ('' = as Colours and fonts), frame.
		'menus_ratio'       => 'auto',
		'menus_ratio_w'     => 4, // For 'custom': width : height.
		'menus_ratio_h'     => 3,
		// Corners and frame per screen, see cmm_box_value(). Corners of the computer empty: as Colours and fonts.
		'menus_radius'      => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_radius_link' => 1, // The four corners set together.
		'menus_border'      => array( 'd' => array( 2, 2, 2, 2 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_border_link' => 1,
		'menus_border_style' => 'solid', // solid | dashed | dotted | double.
		// hover and active of the menu pictures. The border: a frame drawn over the
		// picture (empty: none; active by default 2 px of the main colour, as before);
		// corners and style empty: as normal; colour empty: the main colour.
		'menus_border_hover'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_border_active'       => array( 'd' => array( 2, 2, 2, 2 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_radius_hover'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_radius_active'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_border_style_hover'  => '',
		'menus_border_style_active' => '',
		'menus_border_color_hover'  => '',
		'menus_border_color_active' => '',
		// The shadow in hover / active: '' as normal | own | none (own numbers empty: as normal).
		'menus_shadow_mode_hover'   => '',
		'menus_shadow_mode_active'  => '',
		'menus_shadow_x_hover'      => '',
		'menus_shadow_y_hover'      => '',
		'menus_shadow_blur_hover'   => '',
		'menus_shadow_spread_hover' => '',
		'menus_shadow_color_hover'  => '',
		'menus_shadow_x_active'      => '',
		'menus_shadow_y_active'      => '',
		'menus_shadow_blur_active'   => '',
		'menus_shadow_spread_active' => '',
		'menus_shadow_color_active'  => '',
		// Name & picture, each state ('' = as the layout / as normal): the name's colour,
		// the darkening of the “darkened” layouts (%), the picture's scale.
		'menus_name_color'          => '',
		'menus_name_color_hover'    => '',
		'menus_name_color_active'   => '',
		'menus_overlay'             => '',
		'menus_overlay_hover'       => '',
		'menus_overlay_active'      => '',
		'menus_scale'               => '',
		'menus_scale_hover'         => '',
		'menus_scale_active'        => '',
		// Units of each corner and each space: px | % (corners: 50% = a circle or an oval).
		'menus_radius_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menus_margin_unit'  => array( 'px', 'px', 'px', 'px' ),
		'menus_padding_unit' => array( 'px', 'px', 'px', 'px' ),
		// Space around each picture and inside it (between the frame and the picture), per screen.
		'menus_margin'      => array( 'd' => array( 0, 0, 0, 0 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_margin_link' => 1,
		'menus_padding'     => array( 'd' => array( 0, 0, 0, 0 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'menus_padding_link' => 1,
		// Shadow of the menu pictures (as WP Swiper's Image shadow); the standard one: light, always there when on.
		'menus_shadow'         => 1,
		'menus_shadow_when'    => 'always', // Kept for older settings; on, the shadow is always there.
		'menus_shadow_x'       => 0,
		'menus_shadow_y'       => 8,
		'menus_shadow_blur'    => 20,
		'menus_shadow_spread'  => 0,
		'menus_shadow_color'   => '#000000', // With its opacity since 2026-11-30 (rgba); see cmm_shadow_color().
		'menus_shadow_opacity' => 10, // %, the older way; saving sets 100 (the opacity is in the colour).
		'menus_border_color' => '#e5e5e5',
		// The menus as tabs (Settings → Appearance → Choosing a menu): the look, see
		// cmm_tab_styles(); where they stand: start | center | end | stretch; too many
		// for one row: scroll | wrap. Empty numbers and colours: as the look.
		'tabs_style'         => 'pill',
		'tabs_align'         => array( 'd' => 'start', 't' => '', 'm' => '' ), // Each screen; tablet, phone '' = as the larger one.
		'tabs_wrap'          => array( 'd' => 'scroll', 't' => '', 'm' => '' ),
		'tabs_gap'           => array( 'd' => '', 't' => '', 'm' => '' ),
		'tabs_font_size'     => array( 'd' => '', 't' => '', 'm' => '' ), // px.
		'tabs_font_weight'   => array( 'd' => '', 't' => '', 'm' => '' ),
		'tabs_transform'     => array( 'd' => '', 't' => '', 'm' => '' ), // '' | uppercase | capitalize.
		'tabs_letter'        => array( 'd' => '', 't' => '', 'm' => '' ), // letter-spacing, px.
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
		// Search (Settings → Appearance → Search).
		'search_show'       => 1,
		'search_in'         => array( 'name', 'ingredients', 'category', 'allergens' ), // See cmm_search_fields().
		'search_scope'      => 'all',   // all = in all menus | menu = only in the chosen menu or category.
		'search_place'      => 'below', // top = above the choice of menu | below = under it | filters = in one row with the filters.
		'search_width'      => 'full',  // full | narrow.
		'search_align'      => 'left',  // left | center (narrow only).
		'search_clear'      => 1,       // Button “×” to empty the field.
		'search_count'      => 1,       // “Dishes found: 5”.
		// The search button (it also searches; the field searches while typing):
		// icon | text | both, inside the field or next to it; colours '' = main colour / white.
		'search_button'          => 0,
		'search_btn_view'        => 'icon',
		'search_btn_place'       => 'inside',
		'search_btn_bg'          => '',
		'search_btn_color'       => '',
		'search_btn_bg_hover'    => '',
		'search_btn_color_hover' => '',
		// The search field's margin, border, padding, corners on each screen (empty: as now, see
		// cmm_search_look()), its border-style, its colours normal / focus ('' = as now).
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
		'cart_icon_view'    => 'icon',
		'cart_icon_text'    => '',
		'cart_icon_img'     => 0,
		'cart_icon_size'    => 22,
		'cart_icon_show'    => 'count',
		// Language ('' = as in the system; see CMM_I18n).
		'lang_admin'        => '',
		'lang_site'         => '',
	);
}

/**
 * Layouts of the menus as pictures (Settings → Appearance).
 *
 * @return array key => label.
 */
function cmm_menu_tile_layouts() {
	// In a logical order: the name beside the picture (under, above), then on it
	// (at the bottom, in the middle on a darkened picture, in a white pill, in a coloured box).
	return array(
		'below'   => __( 'Name under the picture', 'wp-catalog-commerce' ),
		'above'   => __( 'Name above the picture', 'wp-catalog-commerce' ),
		'bottom'  => __( 'Name on the picture, at the bottom', 'wp-catalog-commerce' ),
		'overlay' => __( 'Darkened, name in the middle', 'wp-catalog-commerce' ),
		'pill'    => __( 'Darkened, name in a white pill', 'wp-catalog-commerce' ),
		'badge'   => __( 'Name in a coloured box', 'wp-catalog-commerce' ),
	);
}

/**
 * Ratios of the menu pictures (Settings → Appearance).
 *
 * @return array value (CSS aspect-ratio, 'auto' = as the layout) => label.
 */
function cmm_menu_tile_ratios() {
	return array(
		'auto' => __( 'As the layout', 'wp-catalog-commerce' ),
		'1/1'  => __( 'Square 1:1', 'wp-catalog-commerce' ),
		'4/3'  => __( 'Landscape 4:3', 'wp-catalog-commerce' ),
		'3/2'  => __( 'Landscape 3:2', 'wp-catalog-commerce' ),
		'16/9' => __( 'Wide 16:9', 'wp-catalog-commerce' ),
		'4/5'  => __( 'Portrait 4:5', 'wp-catalog-commerce' ),
		'3/4'  => __( 'Portrait 3:4', 'wp-catalog-commerce' ),
		'2/3'  => __( 'Portrait 2:3', 'wp-catalog-commerce' ),
		'custom' => __( 'Own (width : height)', 'wp-catalog-commerce' ),
	);
}

/**
 * Business types (Settings → General). The plugin is made for food and
 * drink first; other types (shops, services …) are added here later and
 * will decide the words and fields the plugin uses (e.g. "dish" or
 * "product", allergens or not). For now the choice is only stored.
 *
 * @return array key => [ name, description ].
 */
function cmm_business_types() {
	$types = array(
		'food' => array(
			'name'        => __( 'Food and drink', 'wp-catalog-commerce' ),
			'description' => __( 'Cafés, restaurants and catering: dishes and drinks, allergens, prices per person, piece or portion.', 'wp-catalog-commerce' ),
		),
	);
	/**
	 * Filters the business types.
	 *
	 * @param array $types key => [ name, description ].
	 */
	return apply_filters( 'cmm_business_types', $types );
}

/**
 * Key of the chosen business type (falls back to "food").
 *
 * @return string
 */
function cmm_business_type() {
	$types = cmm_business_types();
	$key   = (string) cmm_setting( 'business' );
	return isset( $types[ $key ] ) ? $key : 'food';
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
			'name'        => __( 'Classic', 'wp-catalog-commerce' ),
			'description' => __( 'Calm and warm: categories with a line under the heading, dishes in soft cards or a list, prices on the right, a search field and filters at the top.', 'wp-catalog-commerce' ),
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
	$saved = get_option( 'cmm_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), cmm_default_settings() );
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
		'gluten'     => __( 'Gluten', 'wp-catalog-commerce' ),
		'skalldyr'   => __( 'Crustaceans', 'wp-catalog-commerce' ),
		'egg'        => __( 'Eggs', 'wp-catalog-commerce' ),
		'fisk'       => __( 'Fish', 'wp-catalog-commerce' ),
		'peanotter'  => __( 'Peanuts', 'wp-catalog-commerce' ),
		'soya'       => __( 'Soy', 'wp-catalog-commerce' ),
		'melk'       => __( 'Milk', 'wp-catalog-commerce' ),
		'notter'     => __( 'Nuts', 'wp-catalog-commerce' ),
		'selleri'    => __( 'Celery', 'wp-catalog-commerce' ),
		'sennep'     => __( 'Mustard', 'wp-catalog-commerce' ),
		'sesam'      => __( 'Sesame seeds', 'wp-catalog-commerce' ),
		'sulfitt'    => __( 'Sulphur dioxide and sulphites', 'wp-catalog-commerce' ),
		'lupin'      => __( 'Lupin', 'wp-catalog-commerce' ),
		'blotdyr'    => __( 'Molluscs', 'wp-catalog-commerce' ),
	);
}

/**
 * Diet labels.
 */
function cmm_diets() {
	return array(
		'vegetarian'  => __( 'Vegetarian', 'wp-catalog-commerce' ),
		'vegan'       => __( 'Vegan', 'wp-catalog-commerce' ),
		'glutenfree'  => __( 'Gluten-free', 'wp-catalog-commerce' ),
		'lactosefree' => __( 'Lactose-free', 'wp-catalog-commerce' ),
	);
}

/**
 * Highlight badges.
 */
function cmm_badges() {
	return array(
		'popular'     => __( 'Popular', 'wp-catalog-commerce' ),
		'recommended' => __( 'We recommend', 'wp-catalog-commerce' ),
		'new'         => __( 'New', 'wp-catalog-commerce' ),
	);
}

/**
 * Price units: key => [label shown in admin, suffix shown after a price].
 */
function cmm_units() {
	return array(
		'person'  => array(
			'label'  => __( 'Per person / cover', 'wp-catalog-commerce' ),
			'suffix' => __( 'per person', 'wp-catalog-commerce' ),
			'qty'    => __( 'persons', 'wp-catalog-commerce' ),
		),
		'piece'   => array(
			'label'  => __( 'Per piece', 'wp-catalog-commerce' ),
			'suffix' => __( 'per piece', 'wp-catalog-commerce' ),
			'qty'    => __( 'pcs', 'wp-catalog-commerce' ),
		),
		'portion' => array(
			'label'  => __( 'Per portion', 'wp-catalog-commerce' ),
			'suffix' => __( 'per portion', 'wp-catalog-commerce' ),
			'qty'    => __( 'portions', 'wp-catalog-commerce' ),
		),
		'kg'      => array(
			'label'  => __( 'Per kilo', 'wp-catalog-commerce' ),
			'suffix' => __( 'per kg', 'wp-catalog-commerce' ),
			'qty'    => __( 'kg', 'wp-catalog-commerce' ),
		),
		'order'   => array(
			'label'  => __( 'Fixed price (per order)', 'wp-catalog-commerce' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'wp-catalog-commerce' ),
		),
		'request' => array(
			'label'  => __( 'Price on request', 'wp-catalog-commerce' ),
			'suffix' => '',
			'qty'    => __( 'pcs', 'wp-catalog-commerce' ),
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
		return __( 'Price on request', 'wp-catalog-commerce' );
	}
	$units = cmm_units();
	$label = cmm_money( $price );
	if ( $from ) {
		/* translators: %s: price */
		$label = sprintf( __( 'from %s', 'wp-catalog-commerce' ), $label );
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
		return (float) $value;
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
	return round( (float) $value, 2 );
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
	return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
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
	return apply_filters( 'wpml_translate_single_string', $value, 'WP Catalog Commerce', $name );
}

/**
 * Register a dynamic string with WPML String Translation (if active).
 *
 * @param string $name  String name.
 * @param string $value Value.
 */
function cmm_register_string( $name, $value ) {
	if ( '' !== (string) $value ) {
		do_action( 'wpml_register_single_string', 'WP Catalog Commerce', $name, $value );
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
	$box   = cmm_box_clamp( cmm_box_value( $s['menus_radius'], 100 ), $units, 50 );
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
		'name'        => __( 'Name of the dish', 'wp-catalog-commerce' ),
		'ingredients' => __( 'Ingredients', 'wp-catalog-commerce' ),
		'description' => __( 'Description', 'wp-catalog-commerce' ),
		'category'    => __( 'Category', 'wp-catalog-commerce' ),
		'allergens'   => __( 'Allergens', 'wp-catalog-commerce' ),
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
 * @return array 'normal' | 'hover' | 'active' => CSS.
 */
function cmm_shadow_css( $s, $p = 'menus' ) {
	$sh = 'none';
	if ( ! empty( $s[ $p . '_shadow' ] ) ) {
		$sh = (int) $s[ $p . '_shadow_x' ] . 'px ' . (int) $s[ $p . '_shadow_y' ] . 'px ' . max( 0, (int) $s[ $p . '_shadow_blur' ] ) . 'px ' . (int) $s[ $p . '_shadow_spread' ] . 'px ' . cmm_shadow_color( $s, $p );
	}
	$out = array( 'normal' => $sh );
	foreach ( array( 'hover', 'active' ) as $st ) {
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
 * left, top right, bottom right, bottom left).
 *
 * @return array key => definition.
 */
function cmm_tab_styles() {
	$pill_colors = array(
		'normal' => array( 'bg' => 'white', 'color' => 'text', 'bcolor' => 'line' ),
		'hover'  => array( 'bg' => null, 'color' => 'accent', 'bcolor' => 'accent' ),
		'active' => array( 'bg' => 'accent', 'color' => 'white', 'bcolor' => 'accent' ),
	);
	return array(
		'pill'      => array(
			'label'   => __( 'Pills', 'wp-catalog-commerce' ),
			'gap'     => 8,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 1, 1, 1, 1 ),
			'padding' => array( 6, 16, 6, 16 ),
			'radius'  => array( 100, 100, 100, 100 ),
			'colors'  => $pill_colors,
		),
		'buttons'   => array(
			'label'   => __( 'Buttons', 'wp-catalog-commerce' ),
			'gap'     => 8,
			'margin'  => array( 0, 0, 0, 0 ),
			'border'  => array( 1, 1, 1, 1 ),
			'padding' => array( 8, 18, 8, 18 ),
			'radius'  => array( 6, 6, 6, 6 ),
			'colors'  => $pill_colors,
		),
		'underline' => array(
			'label'   => __( 'Underlined', 'wp-catalog-commerce' ),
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
			'label'   => __( 'Segmented', 'wp-catalog-commerce' ),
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
	);
}

/**
 * The look of the tabs saved (an unknown one: pills).
 *
 * @param array $s Settings.
 * @return array cmm_tab_styles() entry, with 'key'.
 */
function cmm_tab_style( $s ) {
	$all = cmm_tab_styles();
	$key = isset( $all[ $s['tabs_style'] ] ) ? $s['tabs_style'] : 'pill';
	return $all[ $key ] + array( 'key' => $key );
}

/**
 * The colours of the tabs in each state: the saved one, else the look's
 * (hover / active null in the look: normal's).
 *
 * @param array $s   Settings.
 * @param bool  $css true: the site's CSS (var(--cmm-accent) …); false: the colours (the admin).
 * @return array state => [ 'bg' | 'color' | 'bcolor' => colour ].
 */
function cmm_tab_colors( $s, $css = true ) {
	$tokens = $css
		? array( 'accent' => 'var(--cmm-accent)', 'text' => 'var(--cmm-text)', 'line' => 'var(--cmm-line)', 'card' => 'var(--cmm-card)', 'white' => '#ffffff', 'none' => 'transparent' )
		: array( 'accent' => (string) $s['accent_color'], 'text' => (string) $s['text_color'], 'line' => 'rgba(0,0,0,0.1)', 'card' => (string) $s['card_color'], 'white' => '#ffffff', 'none' => 'rgba(0,0,0,0)' );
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
 * A box of the tabs on each screen: the computer's empty numbers the look's,
 * the tablet's and the phone's empty ones the larger screen's.
 *
 * @param array  $s Settings.
 * @param string $g margin | border | padding | radius.
 * @return array 'd' | 't' | 'm' => [4 numbers].
 */
function cmm_tab_box( $s, $g ) {
	return cmm_look_box( $s, 'tabs', $g, cmm_tab_style( $s ) );
}

/**
 * Ratios of the dish pictures in a grid ('' = as now, 190 px high).
 *
 * @return array value => label.
 */
function cmm_dish_ratios() {
	return array(
		''     => __( 'As now (190 px high)', 'wp-catalog-commerce' ),
		'1/1'  => __( 'Square 1:1', 'wp-catalog-commerce' ),
		'4/3'  => __( 'Landscape 4:3', 'wp-catalog-commerce' ),
		'3/2'  => __( 'Landscape 3:2', 'wp-catalog-commerce' ),
		'16/9' => __( 'Wide 16:9', 'wp-catalog-commerce' ),
		'4/5'  => __( 'Portrait 4:5', 'wp-catalog-commerce' ),
		'3/4'  => __( 'Portrait 3:4', 'wp-catalog-commerce' ),
		'custom' => __( 'Own (width : height)', 'wp-catalog-commerce' ),
	);
}

/**
 * A ratio of cmm_dish_ratios() as CSS (“4 / 3”); 'custom': its width and
 * height ({$p}_ratio_w, _h); '' or unknown: ''.
 *
 * @param array  $s Settings.
 * @param string $p grid | dm.
 * @return string
 */
function cmm_dish_ratio_css( $s, $p ) {
	$r = (string) $s[ $p . '_ratio' ];
	if ( '' === $r || ! isset( cmm_dish_ratios()[ $r ] ) ) {
		return '';
	}
	if ( 'custom' === $r ) {
		return max( 1, min( 50, (int) $s[ $p . '_ratio_w' ] ) ) . ' / ' . max( 1, min( 50, (int) $s[ $p . '_ratio_h' ] ) );
	}
	return str_replace( '/', ' / ', $r );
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
		'grid'  => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 0, 0, 0, 0 ), 'radius' => array( $r, $r, $r, $r ) ),
		'grid_overlay'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 0, 0, 0, 0 ), 'radius' => array( $r, $r, $r, $r ) ),
		'grid_minimal'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 0, 0, 0, 0 ), 'radius' => array( 0, 0, 0, 0 ) ),
		'grid_horizontal' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 12, 12, 12, 12 ), 'radius' => array( $r, $r, $r, $r ) ),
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
		'classic'    => __( 'Classic', 'wp-catalog-commerce' ),
		'overlay'    => __( 'Text over the photo', 'wp-catalog-commerce' ),
		'minimal'    => __( 'Minimal', 'wp-catalog-commerce' ),
		'horizontal' => __( 'Horizontal', 'wp-catalog-commerce' ),
	);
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
		return isset( cmm_grid_styles()[ $s['grid_style'] ] ) && 'classic' !== $s['grid_style'] ? 'grid_' . $s['grid_style'] : 'grid';
	}
	$style = cmm_list_style( $s, $layout );
	return 'cards' === $style ? 'list' : ( 'lines' === $style ? 'lines' : 'list_' . $style );
}

/**
 * Layouts of a complex menu (fixed price).
 *
 * @return array key => label.
 */
function cmm_fx_layouts() {
	return array(
		'list'    => __( 'List', 'wp-catalog-commerce' ),
		'card'    => __( 'Set card', 'wp-catalog-commerce' ),
		'courses' => __( 'By courses', 'wp-catalog-commerce' ),
		'compact' => __( 'Compact', 'wp-catalog-commerce' ),
	);
}

/**
 * The complex menu layout saved (an unknown one: list).
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_fx_layout( $s ) {
	return isset( cmm_fx_layouts()[ $s['fx_layout'] ] ) ? $s['fx_layout'] : 'list';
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
	);
}

/**
 * Layouts of the dish window, with the width each has (px).
 *
 * @return array key => [ label, width ].
 */
function cmm_dm_layouts() {
	return array(
		'classic' => array( __( 'Classic', 'wp-catalog-commerce' ), 640 ),
		'side'    => array( __( 'Photo at the side', 'wp-catalog-commerce' ), 900 ),
		'panel'   => array( __( 'Side panel', 'wp-catalog-commerce' ), 460 ),
		'text'    => array( __( 'Text only', 'wp-catalog-commerce' ), 520 ),
	);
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
			'padding' => array( 22, 24, 20, 24 ),
			'radius'  => 'panel' === $k ? array( 0, 0, 0, 0 ) : array( $r, $r, $r, $r ),
		);
	}
	return $out;
}

/**
 * Styles of the dish cards in a list.
 *
 * @return array key => label.
 */
function cmm_list_styles() {
	return array(
		'cards'   => __( 'Cards', 'wp-catalog-commerce' ),
		'lines'   => __( 'Lines between the dishes', 'wp-catalog-commerce' ),
		'menu'    => __( 'Restaurant menu', 'wp-catalog-commerce' ),
		'compact' => __( 'Compact', 'wp-catalog-commerce' ),
	);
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
 * A list style's standard picture size and gap on each screen.
 *
 * @param string $style cmm_list_styles() key.
 * @return array [ 'img' => d/t/m, 'gap' => d/t/m ].
 */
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
	$max  = array( 'margin' => 60, 'border' => 6, 'padding' => 40, 'radius' => 100 );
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
			'rd_content_hl_color'      => __( 'Theme accent colour', 'wp-catalog-commerce' ),
			'rd_content_text_color'    => __( 'Theme text colour', 'wp-catalog-commerce' ),
			'rd_title_color'           => __( 'Theme heading colour', 'wp-catalog-commerce' ),
			'rd_content_grey_color'    => __( 'Theme light background', 'wp-catalog-commerce' ),
			'rd_content_border_color'  => __( 'Theme border', 'wp-catalog-commerce' ),
		);
		foreach ( $names as $key => $name ) {
			$colors[] = array(
				'color' => is_array( $rd ) && isset( $rd[ $key ] ) ? (string) sanitize_hex_color( $rd[ $key ] ) : '',
				'name'  => $name,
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
			array( 'color' => '#000000', 'name' => __( 'Black', 'wp-catalog-commerce' ) ),
			array( 'color' => '#444444', 'name' => __( 'Dark grey', 'wp-catalog-commerce' ) ),
			array( 'color' => '#888888', 'name' => __( 'Grey', 'wp-catalog-commerce' ) ),
			array( 'color' => '#cccccc', 'name' => __( 'Light grey', 'wp-catalog-commerce' ) ),
			array( 'color' => '#ffffff', 'name' => __( 'White', 'wp-catalog-commerce' ) ),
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
		'cmm_media_title'  => __( 'Insert image', 'wp-catalog-commerce' ),
		'toolbar3'         => 'removeformat,charmap,undo,redo,fullscreen',
		'toolbar4'         => '',
		'block_formats'    => __( 'Paragraph', 'wp-catalog-commerce' ) . '=p;' . __( 'Heading 3', 'wp-catalog-commerce' ) . '=h3;' . __( 'Heading 4', 'wp-catalog-commerce' ) . '=h4;' . __( 'Heading 5', 'wp-catalog-commerce' ) . '=h5',
		'fontsize_formats' => '12px 13px 14px 15px 16px 18px 20px 22px 24px 28px 32px',
		// wp_editor() takes it as a JSON string; wp.editor.initialize() as an array.
		'textcolor_map'    => $for_php_editor ? wp_json_encode( $map ) : $map,
		'textcolor_cols'   => 5,
		'wpautop'          => true,
	);
}
