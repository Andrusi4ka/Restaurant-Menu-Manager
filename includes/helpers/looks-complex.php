<?php
/**
 * Looks: a complex menu (its categories, dishes and photos).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The settings a complex menu's dishes are drawn with: the dish cards', its own
 * photo settings over them (Content of the dishes → Photo; each empty: the cards').
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_fx_dish_settings( $s ) {
	if ( in_array( $s['fx_img_pos'], array( 'left', 'right' ), true ) ) {
		$s['list_img_pos'] = $s['fx_img_pos'];
	}
	foreach ( array( 'list_img' => 'fx_img', 'dish_img_radius' => 'fx_img_radius' ) as $k => $f ) {
		$base = cmm_dev_values( $s[ $k ] );
		foreach ( cmm_dev_values( $s[ $f ] ) as $dev => $v ) {
			if ( '' !== $v ) {
				$base[ $dev ] = $v;
			}
		}
		$s[ $k ] = $base;
	}
	$w = cmm_dev_values( $s['grid_ratio_w'] );
	$h = cmm_dev_values( $s['grid_ratio_h'] );
	foreach ( cmm_dev_pairs( $s['fx_ratio_w'], $s['fx_ratio_h'] ) as $dev => $pair ) {
		if ( '' !== (string) $pair[0] ) {
			$w[ $dev ] = (string) $pair[0];
			$h[ $dev ] = (string) $pair[1];
		}
	}
	$s['grid_ratio_w'] = $w;
	$s['grid_ratio_h'] = $h;
	// Their own Block (fxd_…), when something of it is set: in the place of the dish cards' (dish_…).
	if ( cmm_fxd_on( $s ) ) {
		foreach ( $s as $k => $v ) {
			if ( 0 === strpos( $k, 'fxd_' ) && 'fxd_box' !== $k ) {
				$s[ 'dish_' . substr( $k, 4 ) ] = $v;
			}
		}
		$s['dish_box'] = '';
	}
	return $s;
}

/**
 * The Block of a complex menu's dishes (Complex menu → Style of the dish cards → Block) set? No switch: on when
 * something of its own is set (as the dish cards' own, cmm_dish_box_on()).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_fxd_on( $s ) {
	return cmm_box_on( array( 'fxd_box' => '' ) + $s, 'fxd', array( 'fxd_bg', 'fxd_bcolor', 'fxd_bg_hover', 'fxd_bcolor_hover', 'fxd_shadow', 'fxd_shadow_mode_hover' ) );
}

/**
 * What the photo fields of a complex menu's dishes show greyed: the dish cards'
 * numbers on each screen (their own, else their preset's).
 *
 * @param array  $s    Settings.
 * @param string $view grid | list.
 * @return array img | radius | ratio => [ d, t, m ] (ratio: [ w, h ]).
 */
function cmm_fx_photo_looks( $s, $view ) {
	$first = static function ( $chain ) {
		return array_map(
			static function ( $p ) {
				return $p[0];
			},
			$chain
		);
	};
	$ratio = array();
	foreach ( cmm_grid_ratio_css( $s ) as $dev => $css ) {
		$ratio[ $dev ] = '' === $css ? array( '', '' ) : array_map( 'trim', explode( '/', $css ) );
	}
	return array(
		'img'    => $first( cmm_dev_chain_look( $s['list_img'], cmm_list_looks( cmm_list_style( $s, 'list' ) )['img'] ) ),
		'radius' => $first( cmm_dev_chain_look( $s['dish_img_radius'], cmm_dish_img_radius_look( array( 'default_layout' => $view ) + $s ) ) ),
		'ratio'  => $ratio,
	);
}

/**
 * “Choose” on the dishes of a menu put together by the customer: its text and
 * the chosen one (Complex menu → Content of the dishes → Button; '' the plugin's).
 *
 * @return string[] [ choose, chosen ].
 */
function cmm_pick_labels() {
	$s   = cmm_settings();
	$off = trim( (string) $s['fx_pick_text'] );
	$on  = trim( (string) $s['fx_pick_on_text'] );
	return array( '' !== $off ? $off : __( 'Choose', 'restaurant-menu-manager' ), '' !== $on ? $on : '✓ ' . __( 'Chosen', 'restaurant-menu-manager' ) );
}

/**
 * Style of the complex menu (the presets but As a category) on? Its switch; not
 * touched yet: on when something of its own is set (box, border style, colours, shadow).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_fxbox_on( $s ) {
	return cmm_box_on( $s, 'fx', array( 'fx_bg', 'fx_bcolor', 'fx_shadow' ) );
}

/**
 * Style of the complex menu (As a category) on? Its switch; not chosen yet: on when something of its own is set
 * (box, border style, colours, inner line, shadow).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_fxstyle_on( $s ) {
	// Its shadow and inner line are on by default (cmm_fxcat_look()): only numbers and colours of its own count.
	return cmm_box_on( $s, 'fxcatbox', array( 'fxcatbox_bs', 'fxcatbox_bg', 'fxcatbox_border_color', 'fxcatbox_inner', 'fxcatbox_inner_color' ) );
}

/**
 * A complex menu's look by default (a sheet): the numbers its empty fields show greyed and take, on each screen;
 * its background: the card colour of Basics, its inner line: the line colour.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_fxcat_look( $s ) {
	$dev = static function ( $d, $t, $m ) {
		return array( 'd' => $d, 't' => $t, 'm' => $m );
	};
	if ( '' !== cmm_fx_side( $s ) ) {
		// Photo at the side, Name above the photo: the photo in its column, as wide as it, upright (on a phone 16 : 9),
		// not up over the top edge; so no room over the sheet for it.
		return array(
			'catimg_width' => $dev( '', '', '' ),
			'catimg_ratio' => $dev( array( 4, 5 ), array( 4, 5 ), array( 16, 9 ) ),
			'catimg_lift'  => $dev( 0, 0, 0 ),
			'cat_size'     => $dev( 70, 70, 40 ),
			'catbox_inner' => 14,
			'catbox_bg'    => (string) $s['card_color'],
			'catbox'       => array(
				'margin'  => $dev( array( 36, 15, 36, 15 ), array( 36, 15, 36, 15 ), array( 24, 15, 36, 15 ) ),
				'border'  => $dev( array( 0, 0, 0, 0 ), array( 0, 0, 0, 0 ), array( 0, 0, 0, 0 ) ),
				'padding' => $dev( array( 48, 48, 48, 48 ), array( 40, 40, 40, 40 ), array( 20, 0, 20, 0 ) ),
				'radius'  => $dev( array( 25, 25, 25, 25 ), array( 25, 25, 25, 25 ), array( 25, 25, 25, 25 ) ),
			),
		);
	}
	return array(
		'catimg_width' => $dev( 330, 330, 220 ),
		'catimg_ratio' => $dev( array( 1, 1 ), array( 1, 1 ), array( 1, 1 ) ),
		'catimg_lift'  => $dev( 205, 205, 150 ),
		'cat_size'     => $dev( 70, 70, 40 ),
		'catbox_inner' => 14,
		'catbox_bg'    => (string) $s['card_color'],
		'catbox'       => array(
			'margin'  => $dev( array( 230, 15, 36, 15 ), array( 230, 15, 36, 15 ), array( 170, 15, 36, 15 ) ),
			'border'  => $dev( array( 0, 0, 0, 0 ), array( 0, 0, 0, 0 ), array( 0, 0, 0, 0 ) ),
			'padding' => $dev( array( 40, 64, 48, 64 ), array( 40, 50, 48, 50 ), array( 20, 0, 20, 0 ) ),
			'radius'  => $dev( array( 25, 25, 25, 25 ), array( 25, 25, 25, 25 ), array( 25, 25, 25, 25 ) ),
		),
	);
}

/**
 * The photo of a complex menu at the side (Complex menu → Presets → Photo at the side, Name above the photo, as the
 * menus' and the categories')? Its side: left | right; else ''.
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_fx_side( $s ) {
	if ( ! isset( $s['fx_preset'] ) || ! in_array( $s['fx_preset'], array( 'side', 'top' ), true ) ) {
		return '';
	}
	return isset( $s['fx_side'] ) && 'right' === $s['fx_side'] ? 'right' : 'left';
}

/**
 * The name and the description of a complex menu over its two columns (Complex menu → Presets → Name above the
 * photo)?
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_fx_head_above( $s ) {
	return '' !== cmm_fx_side( $s ) && 'top' === $s['fx_preset'];
}

/**
 * On each screen: its own value, else the larger screen's own, else the look's (cmm_fxcat_look()).
 *
 * @param mixed $own  Its own values (d, t, m).
 * @param array $look The look's (d, t, m).
 * @return array
 */
function cmm_fx_chain_look( $own, $look ) {
	$out  = array();
	$prev = '';
	foreach ( cmm_dev_values( $own ) as $dev => $v ) {
		$prev        = '' !== $v ? $v : $prev;
		$out[ $dev ] = '' !== $prev ? $prev : (string) $look[ $dev ];
	}
	return $out;
}

/**
 * The settings with the look of a complex menu shown as a category in the
 * place of the categories' (fxcatimg_… as catimg_… and so on), for the code
 * that draws a category (CMM_Frontend).
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_fxcat_settings( $s ) {
	$on = cmm_fxstyle_on( $s );
	foreach ( cmm_catlook_keys( $s ) as $k ) {
		if ( array_key_exists( 'fx' . $k, $s ) ) {
			$s[ $k ] = $s[ 'fx' . $k ];
		}
	}
	$look = cmm_fxcat_look( $s );
	// The picture's width, place over the edge, proportions.
	if ( '' === implode( '', cmm_dev_values( $s['catimg_width'] ) ) ) {
		$s['catimg_width_unit'] = 'px';
	}
	$s['catimg_width'] = cmm_fx_chain_look( $s['catimg_width'], $look['catimg_width'] );
	$s['catimg_lift']  = cmm_fx_chain_look( $s['catimg_lift'], $look['catimg_lift'] );
	$w = cmm_dev_values( $s['catimg_ratio_w'] );
	$h = cmm_dev_values( $s['catimg_ratio_h'] );
	$prev = null;
	foreach ( cmm_dev_pairs( $s['catimg_ratio_w'], $s['catimg_ratio_h'] ) as $dev => $pair ) {
		$prev      = '' !== (string) $pair[0] ? $pair : $prev;
		$use       = null !== $prev ? $prev : $look['catimg_ratio'][ $dev ];
		$w[ $dev ] = (string) $use[0];
		$h[ $dev ] = (string) $use[1];
	}
	$s['catimg_ratio_w'] = $w;
	$s['catimg_ratio_h'] = $h;
	// Its block: off, the look's; on, its own over the look's.
	if ( ! $on ) {
		foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
			$s[ 'catbox_' . $g ] = array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
			if ( 'border' !== $g ) {
				$s[ 'catbox_' . $g . '_unit' ] = 'px';
			}
		}
		$s['catbox_bg']           = '';
		$s['catbox_border_color'] = '';
		$s['catbox_bs']           = '';
		$s['catbox_inner']        = '';
		$s['catbox_inner_on']     = 1;
		$s['catbox_inner_width']  = 1;
		$s['catbox_inner_color']  = '';
		$s['catbox_shadow']       = 1;
	}
	foreach ( $look['catbox'] as $g => $devs ) {
		$box  = cmm_box_value( $s[ 'catbox_' . $g ], 'radius' === $g ? cmm_radius_max() : cmm_box_max() );
		$prev = array( '', '', '', '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 0, 1, 2, 3 ) as $i ) {
				$prev[ $i ]        = '' !== (string) $box[ $dev ][ $i ] ? $box[ $dev ][ $i ] : $prev[ $i ];
				$box[ $dev ][ $i ] = '' !== (string) $prev[ $i ] ? $prev[ $i ] : $devs[ $dev ][ $i ];
			}
		}
		$s[ 'catbox_' . $g ] = $box;
	}
	if ( '' === cmm_sanitize_color( $s['catbox_bg'] ) ) {
		$s['catbox_bg'] = $look['catbox_bg'];
	}
	if ( '' === (string) $s['catbox_inner'] ) {
		$s['catbox_inner'] = (string) $look['catbox_inner'];
	}
	return $s;
}

/**
 * How a complex menu is drawn: one block with its picture, name and description over its dishes, the
 * price and “Add the menu” inside (its own settings: Appearance → Complex menu). No presets any more.
 *
 * @param array $s Settings.
 * @return string
 */
function cmm_fx_layout( $s ) {
	return 'category';
}

/**
 * What a complex menu's box has now in each layout (the whole menu).
 *
 * @param array $s Settings.
 * @return array layout => margin | border | padding | radius => [4].
 */
function cmm_fx_looks( $s ) {
	$r    = max( 0, min( 30, (int) $s['radius'] ) );
	$none = array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 0, 0, 0, 0 ), 'radius' => array( 0, 0, 0, 0 ) );
	return array(
		'list'    => $none,
		'card'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 1, 1, 1, 1 ), 'padding' => array( 24, 24, 24, 24 ), 'radius' => array( $r, $r, $r, $r ) ),
		'courses' => $none,
		'compact' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 1, 1, 1, 1 ), 'padding' => array( 18, 20, 18, 20 ), 'radius' => array( $r, $r, $r, $r ) ),
		'category' => $none,
	);
}

/**
 * The text of “Add the menu” of a complex menu (Settings → Appearance →
 * Complex menu → Price and ordering; '' = the plugin's).
 *
 * @return string
 */
function cmm_fx_btn_label() {
	$t = trim( (string) cmm_settings()['fx_btn_text'] );
	return '' !== $t ? $t : __( 'Add the menu', 'restaurant-menu-manager' );
}

/**
 * Where the price and “Add the menu” of a complex menu stand on each screen
 * (Complex menu → Price and ordering → Place): top | bottom | sticky; an empty
 * tablet / phone as the larger screen. One value from before 2026-12-12: the
 * computer's, so every screen.
 *
 * @param array $s Settings.
 * @return array d|t|m => top | bottom | sticky.
 */
function cmm_fx_places( $s ) {
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['fx_place'] ) ? $s['fx_place'] : '', 'bottom' ) as $dev => $p ) {
		$out[ $dev ] = in_array( $p, array( 'top', 'bottom', 'sticky' ), true ) ? $p : 'bottom';
	}
	return $out;
}

/**
 * The alignment of a complex menu's price block on each screen (Price and
 * ordering → Alignment): '' as the design | left | center | right. As saved:
 * '' on the computer and “default” on a tablet / phone are Default; an empty
 * tablet / phone is as the larger screen.
 *
 * @param array $s Settings.
 * @return array d|t|m => '' | left | center | right.
 */
function cmm_fx_aligns( $s ) {
	$out = array();
	foreach ( cmm_dev_chain( isset( $s['fx_align'] ) ? $s['fx_align'] : '', '' ) as $dev => $a ) {
		$out[ $dev ] = in_array( $a, array( 'left', 'center', 'right' ), true ) ? $a : '';
	}
	return $out;
}
