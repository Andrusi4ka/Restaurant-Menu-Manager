<?php
/**
 * Looks: the menu pictures (presets, box, shadow) and the head of a menu. Their
 * layouts and captions: looks-menu-tiles.php.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The presets of a menu (Appearance → Menu → Presets): key => label. Classic: its photo, name, description,
 * then its dishes; Photo at the side: the photo in a column of its own, the rest in the other (menu_side);
 * Name above the photo: the name and the description over the two columns (the photo, the dishes).
 *
 * @return array
 */
function cmm_menu_presets() {
	return array(
		'classic' => __( 'Classic', 'restaurant-menu-manager' ),
		'side'    => __( 'Photo at the side', 'restaurant-menu-manager' ),
		'top'     => __( 'Name above the photo', 'restaurant-menu-manager' ),
	);
}

/**
 * The photo of a menu at the side (Menu → Presets → Photo at the side, Name above the photo)? Its side: left |
 * right; else ''.
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_menu_side( $s ) {
	if ( ! isset( $s['menu_preset'] ) || ! in_array( $s['menu_preset'], array( 'side', 'top' ), true ) ) {
		return '';
	}
	return isset( $s['menu_side'] ) && 'right' === $s['menu_side'] ? 'right' : 'left';
}

/**
 * The proportions of the photo of a menu on each screen: set (Menu → Photo), else 16 : 9 – at the side
 * upright, 4 : 5, but on a phone (as .cmm-msplit in the CSS).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => [ width, height ].
 */
function cmm_menuimg_ratios( $s ) {
	$std = '' === cmm_menu_side( $s ) ? array( 16, 9 ) : array( 4, 5 );
	return cmm_ratio_chain( cmm_dev_pairs( $s['menuimg_ratio_w'], $s['menuimg_ratio_h'] ), array( 'd' => $std, 't' => $std, 'm' => array( 16, 9 ) ) );
}

/**
 * The name and the description of a menu over its two columns (Menu → Presets → Name above the photo)?
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_menu_head_above( $s ) {
	return isset( $s['menu_preset'] ) && 'top' === $s['menu_preset'];
}

/**
 * The style of the photo of a menu (Menu → Style of the menu → Photo) on? No switch: on when its box or its
 * shadow is set (a switch saved before is not taken).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_menuimg_box_on( $s ) {
	return cmm_box_on( array( 'menuimg_box' => '' ) + $s, 'menuimg', array( 'menuimg_shadow' ) );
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
	// The menu and the category pictures (Style of the … choice pictures → Block): no switch – on when set (a switch
	// saved before is not taken; the categories' switched off: what was set then is not kept, cmm_cats_box_migrate()).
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
 * The switch of the category pictures' Style from before (cats_box): gone, as the menu pictures' – on when
 * something is set. Switched off: what was set there was not shown, so it is not taken now either.
 *
 * @param array $saved Saved settings.
 * @return array
 */
function cmm_cats_box_migrate( $saved ) {
	if ( ! isset( $saved['cats_box'] ) || '' === (string) $saved['cats_box'] ) {
		return $saved;
	}
	if ( '1' !== (string) $saved['cats_box'] ) {
		foreach ( array_merge( cmm_menus_box_keys(), cmm_menus_style_keys() ) as $k ) {
			unset( $saved[ 'cats_' . substr( $k, 6 ) ] );
		}
	}
	$saved['cats_box'] = '';
	return $saved;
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
 * The block round all the menu tabs as the design draws it (empty settings: these): no frame; Segmented: its
 * soft box.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_tabsbox_look( $s ) {
	$key = cmm_tab_style( $s )['key'];
	$seg = 'segmented' === $key;
	return array(
		'margin'  => array( 0, 0, 0, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => $seg ? array( 4, 4, 4, 4 ) : array( 0, 0, 'underline' === $key ? 0 : 2, 0 ), // 2: for the scrollbar.
		'radius'  => array_fill( 0, 4, $seg ? (int) round( (int) $s['radius'] * .8 + 4 ) : 0 ),
	);
}

/**
 * The block round all the menu tabs (Choosing a menu → Style of the menu choice tabs → Block) on? No switch: on
 * when something of its own is set. The category tabs' (chipsbox): the same.
 *
 * @param array  $s Settings.
 * @param string $p Prefix of the keys: tabsbox | chipsbox.
 * @return bool
 */
function cmm_tabsbox_on( $s, $p = 'tabsbox' ) {
	return cmm_box_on( array( $p . '_box' => '' ) + $s, $p, array( $p . '_bs', $p . '_bg', $p . '_border_color', $p . '_shadow' ) );
}

/**
 * Anything set for the block round the menu tabs while it stays at the top (its state “fixed”)? The category
 * tabs' (chipsfix: its colours, border style and shadow): the same.
 *
 * @param array  $s Settings.
 * @param string $f Prefix of the keys of the state: tabsfix | chipsfix.
 * @param string $p Prefix of the block's keys (its shadow in the state): tabsbox | chipsbox.
 * @return bool
 */
function cmm_tabsfix_on( $s, $f = 'tabsfix', $p = 'tabsbox' ) {
	return cmm_box_on( array( $f . '_box' => '' ) + $s, $f, array( $f . '_bs', $f . '_bg', $f . '_border_color', $p . '_shadow_mode_fixed' ) );
}

/**
 * The box of the block round the menu tabs while it stays at the top, on each screen: its own number (an empty
 * tablet / phone: the larger screen's own), else the normal state's of that screen with its unit. The space over
 * and under it is not taken over: there it would only move the block away from its place.
 *
 * @param array $s   Settings.
 * @param bool  $own Its own numbers too (false: only what an empty field takes).
 * @return array group => 'd' | 't' | 'm' => 4 of [ number, unit ].
 */
function cmm_tabsfix_box( $s, $own = true ) {
	$out  = array();
	$look = cmm_tabsbox_look( $s );
	foreach ( array_keys( cmm_box_groups() ) as $g ) {
		$max   = 'radius' === $g ? cmm_radius_max() : cmm_box_max();
		$units = array();
		foreach ( array( 'tabsbox', 'tabsfix' ) as $p ) {
			$units[ $p ] = 'border' === $g ? array_fill( 0, 4, 'px' ) : cmm_box_units( $s[ $p . '_' . $g . '_unit' ] );
		}
		$mine = cmm_box_clamp( cmm_box_value( $s[ 'tabsfix_' . $g ], $max ), $units['tabsfix'], 50 );
		$prev = array( '', '', '', '' );
		foreach ( cmm_look_box( $s, 'tabsbox', $g, $look ) as $dev => $nums ) {
			foreach ( $nums as $i => $n ) {
				$prev[ $i ] = '' !== $mine[ $dev ][ $i ] ? $mine[ $dev ][ $i ] : $prev[ $i ];
				if ( $own && '' !== $prev[ $i ] ) {
					$out[ $g ][ $dev ][ $i ] = array( $prev[ $i ], $units['tabsfix'][ $i ] );
				} elseif ( 'margin' === $g && 0 === $i % 2 ) {
					$out[ $g ][ $dev ][ $i ] = array( 0, 'px' );
				} else {
					$out[ $g ][ $dev ][ $i ] = array( $n, $units['tabsbox'][ $i ] );
				}
			}
		}
	}
	return $out;
}

/**
 * Style of the menu (Appearance → Menu → Style of the menu → Block) on? No switch: on when something of its own
 * is set (a switch saved before is not taken).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_menustyle_on( $s ) {
	return cmm_box_on( array( 'menubox_box' => '' ) + $s, 'menubox', array( 'menubox_bs', 'menubox_bg', 'menubox_border_color', 'menubox_shadow' ) );
}
