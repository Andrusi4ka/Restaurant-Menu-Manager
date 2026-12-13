<?php
/**
 * Shared helpers: values on each screen (computer, tablet, phone) – read,
 * chained from the larger screen, as classes and widths. The frames: boxes.php;
 * colours and shadows: colors.php.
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

