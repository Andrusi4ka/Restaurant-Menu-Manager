<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: the icons of the filters, the search, the cart and the language (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_search_cart() {
	return array(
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
		// Look of the cart → Button: “Continue to order” – the main or the second button (Basics → Buttons), its width
		// on each screen (full | auto; '' on a tablet / phone: as the larger screen). Its text: Settings → Texts.
		'cart_btn_view'     => 'primary',
		'cart_btn_full'     => array( 'd' => 'full', 't' => '', 'm' => '' ),
		'cart_show_img'     => array( 'd' => 1, 't' => 1, 'm' => 1 ), // The photos of the dishes, each screen (one value from before: every screen).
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
		'cartv_dline_width'  => '',      // The line between the dishes: px ('' = 1).
		'cartv_dline_color'  => '',      // Its colour ('' = the colour of the lines).
		'cartv_name_color'   => '',      // The name of a dish in the cart ('' = as the text).
		'cartv_border_style' => '',      // solid ('') | dashed | dotted | double.
		'cartv_shadow'       => 0,
		'cartv_shadow_x'     => 0,
		'cartv_shadow_y'     => 12,
		'cartv_shadow_blur'  => 40,
		'cartv_shadow_spread'=> 0,
		'cartv_shadow_color' => 'rgba(0,0,0,0.25)',
		'cartv_head_bg'      => '',
		'cartv_title_color'  => '',
		'cartv_title_align'  => '',      // '' (left) | center.
		'cartv_line_style'   => '',      // Between the dishes: '' (solid) | dotted | dashed | none.
		'cartv_img_size'     => array( 'd' => '', 't' => '', 'm' => '' ), // px, each screen ('' = 64; one value from before: the computer's).
		'cartv_img_radius'   => array( 'd' => '', 't' => '', 'm' => '' ), // px, each screen.
		'cartv_price_color'  => '',
		'cartv_total_line'   => '',      // Over the total: '' (on) | none.
		'cartv_tline_style'  => '',      // Its style: solid ('') | dashed | dotted | double.
		'cartv_tline_width'  => '',      // px ('' = 1).
		'cartv_tline_color'  => '',      // '' = the colour of the lines.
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
	);
}
