<?php
/**
 * Looks: the dish window.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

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
