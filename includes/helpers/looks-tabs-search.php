<?php
/**
 * Looks: the tab buttons (menus, categories and filters as tabs) and the
 * search (its button on each screen, its box and shadow).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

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
 * The search button on each screen (cmm_dev_bools()).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => bool.
 */
function cmm_search_btn_devs( $s ) {
	return cmm_dev_bools( isset( $s['search_button'] ) ? $s['search_button'] : 0 );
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
