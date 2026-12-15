<?php
/**
 * Looks: a category (its picture, title, ornament and block).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The photo of a category at the side (Categories → Presets → Photo at the side, Name above the photo, as the
 * menus')? Its side: left | right; else ''.
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_cat_side( $s ) {
	if ( ! isset( $s['cat_preset'] ) || ! in_array( $s['cat_preset'], array( 'side', 'top' ), true ) ) {
		return '';
	}
	return isset( $s['cat_side'] ) && 'right' === $s['cat_side'] ? 'right' : 'left';
}

/**
 * The name and the description of a category over its two columns (Categories → Presets → Name above the photo)?
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_cat_head_above( $s ) {
	return '' !== cmm_cat_side( $s ) && 'top' === $s['cat_preset'];
}

/**
 * The proportions of the photo of a category on each screen: set (Categories → Photo), else 16 : 9 – at the side
 * upright, 4 : 5, but on a phone (as a menu's, cmm_menuimg_ratios()).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => [ width, height ].
 */
function cmm_catimg_ratios( $s ) {
	$std = '' === cmm_cat_side( $s ) ? array( 16, 9 ) : array( 4, 5 );
	return cmm_ratio_chain( cmm_dev_pairs( $s['catimg_ratio_w'], $s['catimg_ratio_h'] ), array( 'd' => $std, 't' => $std, 'm' => array( 16, 9 ) ) );
}

/**
 * The switches of the Style of a category and of its photo from before (catbox_box, catimg_box): gone, as the
 * menu's – on when something is set. Switched off: what was set there was not shown, so it is not taken now
 * either. A complex menu's own (fxcat…): the same.
 *
 * @param array $saved Saved settings.
 * @return array
 */
function cmm_catlook_box_migrate( $saved ) {
	$keys = array(
		'catbox'   => '/^catbox_(margin|border|padding|radius|bg|bs|shadow|inner)/',
		'catimg'   => '/^catimg_(margin|border|padding|radius|bs|shadow)/',
		'fxcatbox' => '/^fxcatbox_(margin|border|padding|radius|bg|bs|shadow|inner)/',
		'fxcatimg' => '/^fxcatimg_(margin|border|padding|radius|bs|shadow)/',
	);
	foreach ( $keys as $p => $re ) {
		if ( ! isset( $saved[ $p . '_box' ] ) || '' === (string) $saved[ $p . '_box' ] ) {
			continue;
		}
		if ( '1' !== (string) $saved[ $p . '_box' ] ) {
			foreach ( array_keys( $saved ) as $k ) {
				if ( preg_match( $re, $k ) ) {
					unset( $saved[ $k ] );
				}
			}
		}
		$saved[ $p . '_box' ] = '';
	}
	return $saved;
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
	return cmm_migrate_menuimg( cmm_migrate_cats_hide_img( cmm_migrate_grid_ratio( cmm_migrate_badges( cmm_migrate_catimg_ratio( $s ) ) ) ) );
}

/**
 * A proportion saved before it was two numbers: one of the list (“16/9”), “custom” (its own width : height) or none.
 *
 * @param string $one The saved choice.
 * @param mixed  $w   Its own width.
 * @param mixed  $h   Its own height.
 * @return array Width, height ('', '': none).
 */
function cmm_old_ratio_pair( $one, $w, $h ) {
	$w = is_scalar( $w ) ? max( 1, min( 50, absint( $w ) ) ) : 4;
	$h = is_scalar( $h ) ? max( 1, min( 50, absint( $h ) ) ) : 3;
	return 'custom' === $one ? array( $w, $h ) : ( preg_match( '#^(\d{1,2})/(\d{1,2})$#', (string) $one, $m ) ? array( (int) $m[1], (int) $m[2] ) : array( '', '' ) );
}

/**
 * The proportions of the picture of a category (and of a complex menu as a category, fx…) from before: on each screen.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_migrate_catimg_ratio( $s ) {
	foreach ( array( '', 'fx' ) as $p ) {
		$k = $p . 'catimg_';
		if ( isset( $s[ $k . 'ratio_w' ] ) && ! is_array( $s[ $k . 'ratio_w' ] ) || isset( $s[ $k . 'ratio' ] ) ) {
			$w   = isset( $s[ $k . 'ratio_w' ] ) ? $s[ $k . 'ratio_w' ] : null;
			$h   = isset( $s[ $k . 'ratio_h' ] ) ? $s[ $k . 'ratio_h' ] : null;
			$all = cmm_dev_values( isset( $s[ $k . 'ratio' ] ) ? $s[ $k . 'ratio' ] : '' );
			$rw  = array();
			$rh  = array();
			foreach ( $all as $dev => $one ) {
				$pair       = cmm_old_ratio_pair( $one, $w, $h );
				$rw[ $dev ] = (string) $pair[0];
				$rh[ $dev ] = (string) $pair[1];
			}
			$s[ $k . 'ratio_w' ] = $rw;
			$s[ $k . 'ratio_h' ] = $rh;
			unset( $s[ $k . 'ratio' ] );
		}
	}
	return $s;
}

/**
 * The markers of the dishes are gone; their switch showed the diets too: now the diets' own (the cards, a complex menu).
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_migrate_badges( $s ) {
	foreach ( array( 'show_' => 'show_diets', 'fx_show_' => 'fx_show_diets' ) as $p => $k ) {
		if ( array_key_exists( $p . 'badges', $s ) ) {
			if ( ! array_key_exists( $k, $s ) ) {
				$s[ $k ] = empty( $s[ $p . 'badges' ] ) ? 0 : 1;
			}
			unset( $s[ $p . 'badges' ] );
		}
	}
	unset( $s['dm_show_badges'] );
	return $s;
}

/**
 * The dish grid's proportions from before (a ratio of a list or “own” width : height, one for all screens): the computer's.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_migrate_grid_ratio( $s ) {
	if ( isset( $s['grid_ratio_w'] ) && ! is_array( $s['grid_ratio_w'] ) || isset( $s['grid_ratio'] ) ) {
		$one  = isset( $s['grid_ratio'] ) && is_scalar( $s['grid_ratio'] ) ? (string) $s['grid_ratio'] : '';
		$pair = cmm_old_ratio_pair( $one, isset( $s['grid_ratio_w'] ) ? $s['grid_ratio_w'] : null, isset( $s['grid_ratio_h'] ) ? $s['grid_ratio_h'] : null );
		$s['grid_ratio_w'] = array( 'd' => (string) $pair[0], 't' => '', 'm' => '' );
		$s['grid_ratio_h'] = array( 'd' => (string) $pair[1], 't' => '', 'm' => '' );
		unset( $s['grid_ratio'] );
	}
	return $s;
}

/**
 * “Not while the category buttons are pictures” from before: the photo off on every screen while they are.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_migrate_cats_hide_img( $s ) {
	if ( array_key_exists( 'cats_hide_img', $s ) ) {
		$view = isset( $s['cat_view'] ) ? $s['cat_view'] : 'menus';
		$view = 'menus' === $view ? ( isset( $s['menus_nav'] ) && 'images' === $s['menus_nav'] ? 'images' : 'buttons' ) : $view;
		if ( ! empty( $s['cats_hide_img'] ) && 'images' === $view ) {
			$s['catimg_show'] = array( 'd' => '0', 't' => '', 'm' => '' );
		}
		unset( $s['cats_hide_img'] );
	}
	return $s;
}

/**
 * The menu photo's corners, the space under it and its frame (one width on the screens it was on) from before its Style of the photo: into its box, so it looks the same.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_migrate_menuimg( $s ) {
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
		foreach ( array( 'menuimg_radius', 'menuimg_border', 'menuimg_margin', 'menuimg_padding' ) as $k ) { // Written again below, one screen at a time.
			$s[ $k ] = isset( $s[ $k ] ) && is_array( $s[ $k ] ) ? $s[ $k ] : array();
		}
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
