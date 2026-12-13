<?php
/**
 * Looks: the menus as pictures (tiles) – their layouts and proportions, the
 * caption on or under the picture.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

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
 * The proportions of the menu pictures of a layout (none set): the name on the picture, a taller one.
 *
 * @param string $tile The layout (menus_tile).
 * @return array Width, height.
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
