<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: choosing a menu (pictures and tabs) (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_menus() {
	return array(
		// Several menus on a page: buttons to choose one as 'tabs' or 'images' (pictures); the tabs
		// may have a small picture of the menu before the name (menunav_pics, each screen; 'chips' from before: so).
		'menus_nav'         => 'tabs',
		'menunav_mode'      => 'filter', // Choosing a menu → Behaviour, a click on a menu: filter (only the chosen one) | anchor (scroll to it, all stay).
		'menunav_sticky'    => 0,        // The menu choice stays at the top while scrolling (pictures: a small copy of them).
		'menunav_offset'    => array( 'd' => '', 't' => '', 'm' => '' ), // Its space at the top on each screen; empty: the categories' (cat_offset).
		'menunav_gap'       => array( 'd' => '', 't' => '', 'm' => '' ), // After a click that scrolls: the space over the menu (cmm_scroll_gaps()).
		'menunav_pics'      => array( 'd' => 0, 't' => 0, 'm' => 0 ),
		'menunav_img'       => array( 'd' => 32, 't' => '', 'm' => '' ),      // chips: the picture, px (20–64), each screen.
		'menunav_shape'     => array( 'd' => 'round', 't' => '', 'm' => '' ), // chips: round | rounded, each screen (the corners when Border-radius is empty).
		// Style of the menu choice tabs → Image: the picture of the menu or one icon (tabicon…) on the screens of menunav_pics.
		'tabimg_kind'       => 'photo', // photo | icon.
		'menunav_pos'       => array( 'd' => 'left', 't' => '', 'm' => '' ), // The menu picture at the left | right of the name.
		'menunav_radius'    => array( 'd' => '', 't' => '', 'm' => '' ),     // px ('' = the shape: round).
		'menunav_pad'       => array( 'd' => '', 't' => '', 'm' => '' ),     // px round the picture ('' = 0).
		'menunav_bg'        => '', // Its background in each state ('' = as now).
		'menunav_bg_hover'  => '',
		'menunav_bg_active' => '',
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
		// The block round all the tabs (Choosing a menu → Style of the menu choice tabs → Block): on when something is set (cmm_tabsbox_on()).
		'tabsbox_box'           => '',
		'tabsbox_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsbox_margin_link'   => 0,
		'tabsbox_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsbox_border_link'   => 1,
		'tabsbox_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsbox_padding_link'  => 1,
		'tabsbox_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsbox_radius_link'   => 1,
		'tabsbox_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'tabsbox_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'tabsbox_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		'tabsbox_bg'            => '', // '' = none (Segmented: its own).
		'tabsbox_border_color'  => '', // '' = the colour of the lines.
		'tabsbox_bs'            => '', // '' (solid) | dashed | dotted | double.
		'tabsbox_shadow'        => 0,
		'tabsbox_shadow_x'      => 0,
		'tabsbox_shadow_y'      => 8,
		'tabsbox_shadow_blur'   => 20,
		'tabsbox_shadow_spread' => 0,
		'tabsbox_shadow_color'  => 'rgba(0,0,0,0.15)',
		// The same block while it stays at the top (its state “fixed”); empty: as normal (cmm_tabsfix_box()).
		'tabsfix_margin'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsfix_margin_link'   => 0,
		'tabsfix_border'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsfix_border_link'   => 1,
		'tabsfix_padding'       => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsfix_padding_link'  => 1,
		'tabsfix_radius'        => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
		'tabsfix_radius_link'   => 1,
		'tabsfix_margin_unit'   => array( 'px', 'px', 'px', 'px' ),
		'tabsfix_padding_unit'  => array( 'px', 'px', 'px', 'px' ),
		'tabsfix_radius_unit'   => array( 'px', 'px', 'px', 'px' ),
		'tabsfix_bg'            => '',
		'tabsfix_border_color'  => '',
		'tabsfix_bs'            => '', // '' (as normal) | solid | dashed | dotted | double.
		'tabsbox_shadow_mode_fixed'   => '', // '' (as normal) | own | none.
		'tabsbox_shadow_x_fixed'      => '',
		'tabsbox_shadow_y_fixed'      => '',
		'tabsbox_shadow_blur_fixed'   => '',
		'tabsbox_shadow_spread_fixed' => '',
		'tabsbox_shadow_color_fixed'  => '',
		// The icon of the menu tabs (Choosing a menu → Style of the menu choice tabs → Icon): one for every tab,
		// a Font Awesome Free icon ('' = none; 's:name' solid, 'r:name' regular), its path kept when saved.
		'tabicon'            => '',
		'tabicon_svg'        => array(), // [ width, height, path ] of the icon chosen (cmm_fa_icon()).
		'tabicon_pos'        => array( 'd' => 'left', 't' => '', 'm' => '' ), // left | right of the name.
		'tabicon_size'       => array( 'd' => '', 't' => '', 'm' => '' ),     // px ('' = 16).
		'tabicon_radius'     => array( 'd' => '', 't' => '', 'm' => '' ),     // px ('' = 0).
		'tabicon_pad'        => array( 'd' => '', 't' => '', 'm' => '' ),     // px round it ('' = 0).
		'tabicon_color'        => '', // '' = the colour of the tab's text.
		'tabicon_color_hover'  => '',
		'tabicon_color_active' => '',
		'tabicon_bg'           => '', // '' = none.
		'tabicon_bg_hover'     => '',
		'tabicon_bg_active'    => '',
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
	);
}
