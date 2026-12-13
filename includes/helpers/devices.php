<?php
/**
 * Shared helpers: values on each screen (computer, tablet, phone), the
 * frames (margin, border, padding, corners), colours and shadows.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * A switch on each screen (the search button, the dish window's photo):
 * computer, tablet, phone. One value from before: on every screen; an empty
 * tablet / phone: as the larger screen.
 *
 * @param mixed $v The saved value.
 * @return bool[] d | t | m => on.
 */
function cmm_dev_bools( $v ) {
	$v   = is_array( $v ) ? $v : array( 'd' => $v, 't' => $v, 'm' => $v );
	$out = array();
	$on  = false;
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$one         = isset( $v[ $dev ] ) && is_scalar( $v[ $dev ] ) ? (string) $v[ $dev ] : '';
		$on          = '' === $one ? $on : ! empty( $one );
		$out[ $dev ] = $on;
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
 * A box of four values per screen (the frame's sides: top, right, bottom,
 * left; the corners: top left, top right, bottom right, bottom left), as
 * Settings → Appearance keeps it: [ 'd' => [4], 't' => [4], 'm' => [4] ].
 * Tablet and phone: '' = as the larger screen. An older single number
 * (before 2026-11-29) is the four of the computer.
 *
 * @param mixed $value Saved value.
 * @param int   $max   Largest number.
 * @return array
 */
function cmm_box_value( $value, $max ) {
	if ( ! is_array( $value ) ) {
		$one   = '' === (string) $value ? '' : max( 0, min( $max, (int) $value ) );
		$value = array( 'd' => array_fill( 0, 4, $one ) );
	}
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$parts = isset( $value[ $dev ] ) ? (array) $value[ $dev ] : array(); // By the number of the place, not the order.
		for ( $i = 0; $i < 4; $i++ ) {
			$v                 = isset( $parts[ $i ] ) ? trim( (string) $parts[ $i ] ) : '';
			$out[ $dev ][ $i ] = '' === $v || ! is_numeric( $v ) ? '' : max( 0, min( $max, (int) $v ) );
		}
	}
	return $out;
}

/**
 * The numbers a box draws on each screen: the computer's empty ones are
 * $empty, the tablet's and the phone's empty ones the larger screen's.
 *
 * @param array $box   cmm_box_value().
 * @param int   $empty For an empty computer value.
 * @return array 'd' | 't' | 'm' => [4 numbers].
 */
function cmm_box_resolved( $box, $empty ) {
	$out  = array();
	$prev = array_fill( 0, 4, (int) $empty );
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		foreach ( $box[ $dev ] as $i => $v ) {
			$out[ $dev ][ $i ] = '' === $v ? $prev[ $i ] : (int) $v;
		}
		$prev = $out[ $dev ];
	}
	return $out;
}

/**
 * The units of a box's four numbers: 'px' or '%' each (one value from
 * before 2026-11-30: the four).
 *
 * @param mixed $value Saved value.
 * @return array 4 units.
 */
function cmm_box_units( $value ) {
	$value = is_array( $value ) ? $value : array_fill( 0, 4, $value ); // By the number of the place, not the order.
	$out   = array();
	for ( $i = 0; $i < 4; $i++ ) {
		$out[] = isset( $value[ $i ] ) && '%' === $value[ $i ] ? '%' : 'px';
	}
	return $out;
}

/**
 * A box's numbers in % at most $max.
 *
 * @param array $box   cmm_box_value().
 * @param array $units cmm_box_units().
 * @param int   $max   Largest %.
 * @return array
 */
function cmm_box_clamp( $box, $units, $max ) {
	foreach ( $box as $dev => $parts ) {
		foreach ( $parts as $i => $v ) {
			if ( '' !== $v && '%' === $units[ $i ] ) {
				$box[ $dev ][ $i ] = min( $max, (int) $v );
			}
		}
	}
	return $box;
}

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
 * The shadow's colour with its opacity. Before 2026-11-30 the opacity was a
 * setting of its own (“Strength”, %): an opaque colour gets it.
 *
 * @param array $s Settings.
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

/**
 * A setting with a value on each screen, as saved: [ 'd', 't', 'm' ]
 * (one value, as before 2026-11-30: the computer's).
 *
 * @param mixed $v Saved value.
 * @return array 'd' | 't' | 'm' => string.
 */
function cmm_dev_values( $v ) {
	$v   = is_array( $v ) ? $v : array( 'd' => $v );
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$out[ $dev ] = isset( $v[ $dev ] ) && is_scalar( $v[ $dev ] ) ? trim( (string) $v[ $dev ] ) : '';
	}
	return $out;
}

/**
 * What each screen uses: its own value, else the larger screen's (the
 * computer's empty: $first).
 *
 * @param mixed  $v     Saved value.
 * @param string $first For an empty computer value.
 * @return array 'd' | 't' | 'm' => string.
 */
function cmm_dev_chain( $v, $first = '' ) {
	$out  = array();
	$prev = (string) $first;
	foreach ( cmm_dev_values( $v ) as $dev => $one ) {
		$out[ $dev ] = '' !== $one ? $one : $prev;
		$prev        = $out[ $dev ];
	}
	return $out;
}

/**
 * Own margin, border, padding and radius of the tabs (or of the category /
 * filter buttons' own look, read as tabs_… by cmm_chips_view()): the switch
 * above the box editor. Not chosen yet: on when some number or a border
 * style is set, so what was set before stays.
 *
 * @param array  $s    Settings.
 * @param string $pre  tabs | chips | filt | dish ….
 * @param array  $more More keys of the same card that count as set (e.g. its colours).
 * @return bool
 */
function cmm_box_on( $s, $pre = 'tabs', $more = array() ) {
	$on = isset( $s[ $pre . '_box' ] ) ? (string) $s[ $pre . '_box' ] : '';
	if ( '' !== $on ) {
		return '1' === $on;
	}
	if ( ! empty( $s[ $pre . '_border_style' ] ) ) {
		return true;
	}
	foreach ( $more as $k ) {
		if ( ! empty( $s[ $k ] ) ) {
			return true;
		}
	}
	foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
		foreach ( (array) ( isset( $s[ $pre . '_' . $g ] ) ? $s[ $pre . '_' . $g ] : array() ) as $parts ) {
			foreach ( (array) $parts as $n ) {
				if ( '' !== (string) $n ) {
					return true;
				}
			}
		}
	}
	return false;
}

/**
 * Numbers as text (saved boxes keep '2', the defaults 2): for comparing.
 *
 * @param mixed $v Value.
 * @return mixed
 */
function cmm_box_loose( $v ) {
	return is_array( $v ) ? array_map( 'cmm_box_loose', $v ) : ( is_int( $v ) ? (string) $v : $v );
}

/**
 * Two numbers (width : height) on each screen as pairs: [ w, h ], or
 * [ '', '' ] where not both are set.
 *
 * @param mixed $w Widths on each screen.
 * @param mixed $h Heights on each screen.
 * @return array 'd' | 't' | 'm' => [ w, h ].
 */
function cmm_dev_pairs( $w, $h ) {
	$w   = cmm_dev_values( $w );
	$h   = cmm_dev_values( $h );
	$out = array();
	foreach ( array( 'd', 't', 'm' ) as $dev ) {
		$out[ $dev ] = absint( $w[ $dev ] ) > 0 && absint( $h[ $dev ] ) > 0 ? array( min( 50, absint( $w[ $dev ] ) ), min( 50, absint( $h[ $dev ] ) ) ) : array( '', '' );
	}
	return $out;
}

/**
 * What each screen uses when the larger screens' value is not one's own:
 * its own value; else the larger screen's, when that one (or one above it)
 * was set; else this screen's own standard ($look).
 *
 * @param mixed $v    Saved value (cmm_dev_values()).
 * @param array $look 'd' | 't' | 'm' => standard.
 * @return array 'd' | 't' | 'm' => [ value, set (bool) ].
 */
function cmm_dev_chain_look( $v, $look ) {
	$out  = array();
	$prev = null;
	foreach ( cmm_dev_values( $v ) as $dev => $one ) {
		if ( '' !== $one ) {
			$prev = $one;
		}
		$out[ $dev ] = null !== $prev ? array( $prev, true ) : array( (string) $look[ $dev ], false );
	}
	return $out;
}

/**
 * A box ('tabs_…', 'search_…') on each screen: the computer's empty numbers
 * the look's, the tablet's and the phone's empty ones the larger screen's.
 *
 * @param array  $s    Settings.
 * @param string $p    Prefix.
 * @param string $g    margin | border | padding | radius.
 * @param array  $look Its look (numbers of each group).
 * @return array 'd' | 't' | 'm' => [4 numbers].
 */
function cmm_look_box( $s, $p, $g, $look ) {
	$max  = array( 'margin' => cmm_box_max(), 'border' => cmm_box_max(), 'padding' => cmm_box_max(), 'radius' => cmm_radius_max() );
	$box  = cmm_box_value( $s[ $p . '_' . $g ], $max[ $g ] );
	foreach ( $box['d'] as $i => $v ) {
		if ( '' === $v ) {
			$box['d'][ $i ] = $look[ $g ][ $i ];
		}
	}
	if ( 'border' !== $g ) {
		$box = cmm_box_clamp( $box, cmm_box_units( $s[ $p . '_' . $g . '_unit' ] ), 50 );
	}
	return cmm_box_resolved( $box, 0 );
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
 * The screens where a part is off (Settings → Appearance → Categories: shown
 * on each screen, '' on a tablet / phone = as the larger screen).
 *
 * @param mixed $v Value on each screen (1 | 0).
 * @return string[] Of d, t, m.
 */
function cmm_dev_off( $v ) {
	return array_keys( cmm_dev_chain( $v, '1' ), '0', true );
}

/**
 * Classes that hide a part on some screens (the design's CSS), '' for none.
 *
 * @param string[] $off  Of d, t, m.
 * @param string   $base cmm-hide (not shown) | cmm-sr (only for screen readers).
 * @return string With a space before.
 */
function cmm_dev_classes( $off, $base = 'cmm-hide' ) {
	return $off ? ' ' . $base . '-' . implode( ' ' . $base . '-', $off ) : '';
}

/**
 * A width on each screen as CSS: the number with its unit, the empty ones as
 * the larger screen's; none set at all: [].
 *
 * @param mixed  $v    Value on each screen.
 * @param string $unit px | %.
 * @return array d|t|m => CSS ('auto' for none).
 */
function cmm_dev_widths( $v, $unit ) {
	$v = cmm_dev_values( $v );
	if ( '' === implode( '', $v ) ) {
		return array();
	}
	$unit = '%' === $unit ? '%' : 'px';
	$out  = array();
	foreach ( cmm_dev_chain( $v, '' ) as $dev => $n ) {
		$out[ $dev ] = is_numeric( $n ) && (float) $n > 0 ? min( '%' === $unit ? 100 : 3000, (int) $n ) . $unit : 'auto';
	}
	return $out;
}

/**
 * An alignment on each screen (left | center | right), the empty ones as the
 * larger screen's; none set at all: [].
 *
 * @param mixed $v Value on each screen.
 * @return array d|t|m => left | center | right.
 */
function cmm_dev_aligns( $v ) {
	$v = cmm_dev_values( $v );
	if ( '' === implode( '', $v ) ) {
		return array();
	}
	$out = array();
	foreach ( cmm_dev_chain( $v, 'left' ) as $dev => $a ) {
		$out[ $dev ] = in_array( $a, array( 'center', 'right' ), true ) ? $a : 'left';
	}
	return $out;
}

/**
 * The largest corners in px (the boxes of Appearance: pictures, tabs, cards,
 * windows, buttons). Larger than half the box, the browser rounds the whole
 * side (a “pill”), so a big number is that shape. In %: at most 50.
 *
 * @return int
 */
function cmm_radius_max() {
	return 999;
}

/**
 * The largest margin, border and padding in px of the boxes of Appearance
 * (pictures, tabs, search, category buttons, cards, windows): high enough
 * never to stand in the way, low enough to catch a typing mistake. In %:
 * at most 50 (cmm_box_clamp()).
 *
 * @return int
 */
function cmm_box_max() {
	return 999;
}

/**
 * A button's width on each screen as the form keeps it (Complex menu: “Add
 * the menu”, “Choose”): '' (computer: Default; tablet / phone: as the larger
 * screen) | auto (Default on a tablet / phone) | full. Saved before
 * 2026-12-12: one value ('' | full, the computer's) or a switch on each
 * screen (0 | 1).
 *
 * @param mixed $v Saved value.
 * @return array d|t|m => '' | auto | full.
 */
function cmm_dev_width_values( $v ) {
	// The switches from before: only 0 | 1 (an empty one as the larger screen); the list keeps '' | auto | full.
	$vals     = is_array( $v ) ? array_map( 'strval', array_filter( $v, 'is_scalar' ) ) : array();
	$switches = $vals && ! array_diff( $vals, array( '0', '1', '' ) ) && array_intersect( $vals, array( '0', '1' ) );
	if ( ! $switches ) {
		$out = array();
		foreach ( cmm_dev_values( $v ) as $dev => $one ) {
			$out[ $dev ] = in_array( $one, array( 'auto', 'full' ), true ) && ( 'd' !== $dev || 'full' === $one ) ? $one : '';
		}
		return $out;
	}
	// The switches: the computer's, then a tablet / phone only where it differs from the larger screen.
	$out  = array();
	$prev = false;
	foreach ( cmm_dev_bools( $v ) as $dev => $on ) {
		$out[ $dev ] = 'd' === $dev ? ( $on ? 'full' : '' ) : ( $on === $prev ? '' : ( $on ? 'full' : 'auto' ) );
		$prev        = $on;
	}
	return $out;
}

/**
 * The screens where a button is as wide as its place (cmm_dev_width_values()).
 *
 * @param mixed $v Saved value.
 * @return bool[] d|t|m => full.
 */
function cmm_dev_full( $v ) {
	$out = array();
	foreach ( cmm_dev_chain( cmm_dev_width_values( $v ), 'auto' ) as $dev => $w ) {
		$out[ $dev ] = 'full' === $w;
	}
	return $out;
}

/**
 * Does a box editor's border (Settings → Appearance: margin / border /
 * padding / radius) have a width above 0 on some screen? Its own numbers, an
 * empty one as the larger screen's, the computer's empty one as the greyed
 * standard ($look: as the preset). Without it, border-style and border-color
 * are greyed (admin-cart.js: borderLook()).
 *
 * @param mixed $v    Saved border (cmm_box_value()).
 * @param array $look The standard's four numbers (empty: 0).
 * @return bool
 */
function cmm_box_has( $v, $look = array() ) {
	$prev = array();
	foreach ( array( 0, 1, 2, 3 ) as $i ) {
		$prev[ $i ] = isset( $look[ $i ] ) ? (float) $look[ $i ] : 0;
	}
	foreach ( cmm_box_value( $v, 100 ) as $sides ) {
		foreach ( array( 0, 1, 2, 3 ) as $i ) {
			$n          = isset( $sides[ $i ] ) ? $sides[ $i ] : '';
			$prev[ $i ] = '' !== (string) $n ? (float) $n : $prev[ $i ];
			if ( $prev[ $i ] > 0 ) {
				return true;
			}
		}
	}
	return false;
}
