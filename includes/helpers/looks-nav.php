<?php
/**
 * Looks: choosing a menu or a category (buttons, pictures, tabs), the
 * filters, their icons and the search.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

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
 * The search button on each screen (cmm_dev_bools()).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => bool.
 */
function cmm_search_btn_devs( $s ) {
	return cmm_dev_bools( isset( $s['search_button'] ) ? $s['search_button'] : 0 );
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
