<?php
/**
 * Shared helpers: colours (checked, as hex, the palette of the colour pickers),
 * the colour over a picture, the shadows and lines.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * A colour from the colour pickers: "#rrggbb", or "rgba(r,g,b,a)" when it is
 * see-through (the picker's opacity slider). Anything else: ''.
 *
 * @param mixed $value Colour.
 * @return string
 */
function cmm_sanitize_color( $value ) {
	if ( ! is_scalar( $value ) ) {
		return '';
	}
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
 * A colour as "#rrggbb": from "#rgb" / "#rrggbb" or "rgb(r, g, b)" / "rgba(…)"
 * (the opacity left out); anything else: ''.
 *
 * @param mixed $v Colour.
 * @return string
 */
function cmm_css_color_hex( $v ) {
	$v = is_string( $v ) ? trim( $v ) : '';
	if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i', $v, $m ) ) {
		return sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
	}
	$hex = (string) sanitize_hex_color( $v );
	return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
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
			'rd_content_hl_color'      => __( 'Theme accent colour', 'restaurant-menu-manager' ),
			'rd_content_text_color'    => __( 'Theme text colour', 'restaurant-menu-manager' ),
			'rd_title_color'           => __( 'Theme heading colour', 'restaurant-menu-manager' ),
			'rd_content_grey_color'    => __( 'Theme light background', 'restaurant-menu-manager' ),
			'rd_content_border_color'  => __( 'Theme border', 'restaurant-menu-manager' ),
		);
		foreach ( $names as $key => $name ) {
			$colors[] = array(
				'color' => is_array( $rd ) && isset( $rd[ $key ] ) ? (string) sanitize_hex_color( $rd[ $key ] ) : '',
				'name'  => $name,
			);
		}
	}

	// Woodmart (its options "xts-woodmart-options": { idle, hover } each, rgb() or #hex). Copied as they are now: no link to the theme.
	if ( 'woodmart' === get_template() ) {
		$wm    = get_option( 'xts-woodmart-options' );
		$names = array(
			'primary-color'   => array( 'idle', __( 'Theme primary colour', 'restaurant-menu-manager' ) ),
			'secondary-color' => array( 'idle', __( 'Theme secondary colour', 'restaurant-menu-manager' ) ),
			'link-color'      => array( 'idle', __( 'Theme link colour', 'restaurant-menu-manager' ) ),
		);
		foreach ( $names as $key => $pair ) {
			$v        = is_array( $wm ) && isset( $wm[ $key ][ $pair[0] ] ) ? $wm[ $key ][ $pair[0] ] : '';
			$colors[] = array(
				'color' => cmm_css_color_hex( $v ),
				'name'  => $pair[1],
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
			array( 'color' => '#000000', 'name' => __( 'Black', 'restaurant-menu-manager' ) ),
			array( 'color' => '#444444', 'name' => __( 'Dark grey', 'restaurant-menu-manager' ) ),
			array( 'color' => '#888888', 'name' => __( 'Grey', 'restaurant-menu-manager' ) ),
			array( 'color' => '#cccccc', 'name' => __( 'Light grey', 'restaurant-menu-manager' ) ),
			array( 'color' => '#ffffff', 'name' => __( 'White', 'restaurant-menu-manager' ) ),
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
 * The colour of the overlay of the pictures: a colour, or a number from before
 * (how dark, %: black so transparent).
 *
 * @param mixed $v Saved value.
 * @return string A colour or ''.
 */
function cmm_overlay_color( $v ) {
	if ( is_numeric( $v ) ) {
		$a = round( max( 0, min( 90, (float) $v ) ) / 100, 2 );
		return 'rgba(0,0,0,' . $a . ')';
	}
	return cmm_sanitize_color( $v );
}

/**
 * The shadow's colour with its opacity. Before 2026-11-30 the opacity was a
 * setting of its own (“Strength”, %): an opaque colour gets it.
 *
 * @param array  $s Settings.
 * @param string $p Prefix of the keys.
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
 * @param array  $states The other states (the search field: focus).
 * @return array 'normal' | 'hover' | 'active' => CSS.
 */
function cmm_shadow_css( $s, $p = 'menus', $states = array( 'hover', 'active' ) ) {
	$sh = 'none';
	if ( ! empty( $s[ $p . '_shadow' ] ) ) {
		$sh = (int) $s[ $p . '_shadow_x' ] . 'px ' . (int) $s[ $p . '_shadow_y' ] . 'px ' . max( 0, (int) $s[ $p . '_shadow_blur' ] ) . 'px ' . (int) $s[ $p . '_shadow_spread' ] . 'px ' . cmm_shadow_color( $s, $p );
	}
	$out = array( 'normal' => $sh );
	foreach ( $states as $st ) {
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
 * The colour of the lines and thin borders (Basics → Colours → Line colour; empty: rgba(0,0,0,0.1)).
 *
 * @param array|null $s Settings.
 * @return string
 */
function cmm_line_color( $s = null ) {
	$s = null === $s ? cmm_settings() : $s;
	$c = cmm_sanitize_color( isset( $s['line_color'] ) ? $s['line_color'] : '' );
	return $c ? $c : 'rgba(0,0,0,0.1)';
}
