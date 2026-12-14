<?php
/**
 * The default settings, by part.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default settings: the filters, choosing a category, a category and the head of a menu (cmm_build_default_settings()).
 *
 * @return array
 */
function cmm_defaults_categories() {
	return array(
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
		'cat_gap'              => array( 'd' => '', 't' => '', 'm' => '' ), // After a click that scrolls: the space over the category (cmm_scroll_gaps()).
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
		'menu_preset'          => 'classic', // See cmm_menu_presets().
		'menu_side'            => 'left',    // Photo at the side: the photo's column, left | right (cmm_menu_side()).
		'menuimg_show'         => array( 'd' => 0, 't' => 0, 'm' => 0 ),    // Over the name, each screen; off by default.
		'menuimg_width'        => array( 'd' => '', 't' => '', 'm' => '' ),  // '' = the whole column.
		'menuimg_width_unit'   => 'px',
		'menuimg_align'        => array( 'd' => '', 't' => '', 'm' => '' ),  // left | center | right.
		'menuimg_ratio_w'      => array( 'd' => '', 't' => '', 'm' => '' ),  // width : height on each screen ('' = 16 : 9 / the larger screen's).
		'menuimg_ratio_h'      => array( 'd' => '', 't' => '', 'm' => '' ),
		'menuimg_lift'         => array( 'd' => '', 't' => '', 'm' => '' ), // The photo over the top edge of the block of the menu, px.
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
		'catnav_pics'          => array( 'd' => 0, 't' => 0, 'm' => 0 ), // The buttons with a small picture of each category (Photo): on each screen (one number from before: every screen).
		'cat_chip_img'         => array( 'd' => 32, 't' => '', 'm' => '' ),      // Its size, px (20–64), each screen (one number from before: the computer's).
		'cat_chip_shape'       => array( 'd' => 'round', 't' => '', 'm' => '' ), // round | rounded, each screen.
	);
}
