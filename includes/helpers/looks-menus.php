<?php
/**
 * Looks: the menu pictures (tiles, presets, labels) and the head of a menu.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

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
