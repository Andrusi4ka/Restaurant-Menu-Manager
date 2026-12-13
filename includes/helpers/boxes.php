<?php
/**
 * Shared helpers: the frames of a box (margin, border, padding, corners) –
 * their values on each screen, units, limits and CSS.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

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
 * The groups of a box: margin, border (its width), padding, corners => their short names in the CSS.
 *
 * @return array
 */
function cmm_box_groups() {
	return array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' );
}

/**
 * A number of the box set (on any screen, any side).
 *
 * @param mixed $v The setting (cmm_box_value()).
 * @return bool
 */
function cmm_box_set( $v ) {
	return '' !== implode( '', array_map( 'implode', cmm_box_value( $v, cmm_radius_max() ) ) );
}

/**
 * The CSS of a box on each screen (cmm_look_box(): the numbers set, else its look's), with their units.
 *
 * @param array  $s    Settings.
 * @param string $p    Prefix ($p_margin, $p_margin_unit, …).
 * @param array  $look Its look (numbers of each group).
 * @return array 'm' | 'bw' | 'p' | 'r' => 'd' | 't' | 'm' => e.g. "0px 8px 0px 8px".
 */
function cmm_box_css( $s, $p, $look ) {
	$out = array();
	foreach ( cmm_box_groups() as $g => $v ) {
		$units = 'border' === $g ? array_fill( 0, 4, 'px' ) : cmm_box_units( $s[ $p . '_' . $g . '_unit' ] );
		foreach ( cmm_look_box( $s, $p, $g, $look ) as $dev => $nums ) {
			$parts = array();
			foreach ( $nums as $i => $n ) {
				$parts[] = $n . $units[ $i ];
			}
			$out[ $v ][ $dev ] = implode( ' ', $parts );
		}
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

/**
 * The border styles a frame can have (the first: the standard).
 *
 * @return string[]
 */
function cmm_border_styles() {
	return array( 'solid', 'dashed', 'dotted', 'double' );
}

/**
 * A box set together (its link on): on each screen the four are the first.
 *
 * @param array $box cmm_box_value().
 * @return array
 */
function cmm_box_linked( $box ) {
	foreach ( $box as $dev => $parts ) {
		$box[ $dev ] = array_fill( 0, 4, $parts[0] );
	}
	return $box;
}
