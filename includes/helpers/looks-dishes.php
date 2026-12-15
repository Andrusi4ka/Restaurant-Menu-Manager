<?php
/**
 * Looks: the dish cards (grid and list presets, the photo, “Show more”).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * How the diets and allergens show on the cards: text | both | icon (a complex
 * menu: its own, Content of the dishes → Text; '' the dish cards').
 *
 * @param bool $fixed A complex menu.
 * @return string
 */
function cmm_card_icons( $fixed = false ) {
	$s = cmm_settings();
	$v = $fixed && '' !== (string) $s['fx_icon_cards'] ? $s['fx_icon_cards'] : $s['icon_cards'];
	return in_array( $v, array( 'both', 'icon' ), true ) ? $v : 'text';
}

/**
 * Long categories (Settings → Appearance → Dish cards): the numbers of
 * dishes a category may show before its “Show all” button.
 *
 * @return string[]
 */
function cmm_more_counts() {
	return array( '4', '6', '8', '12', '16', '20' );
}

/**
 * Dishes a category shows before “Show all”, on each screen (empty on a
 * tablet or phone: as the larger screen), or null when it shows them all:
 * the setting is off, or the shortcode says more="no". more="6" sets the
 * same number on every screen for that page.
 *
 * @param string $att The shortcode's more="…" ('' = as the settings).
 * @param array  $s   Settings.
 * @return array|null d / t / m => number.
 */
function cmm_more_view( $att, $s = null ) {
	$s = $s ? $s : cmm_settings();
	if ( 'no' === $att ) {
		return null;
	}
	if ( '' !== $att && ctype_digit( $att ) && (int) $att > 0 ) {
		$n = min( 200, (int) $att );
		return array( 'd' => $n, 't' => $n, 'm' => $n );
	}
	if ( empty( $s['more_on'] ) ) {
		return null;
	}
	return array_map( 'intval', cmm_dev_chain( $s['more_count'], '8' ) );
}

/**
 * Own style of the dish cards (Dish cards → Style of the dish card): its
 * switch, with the card's colours and its shadow in the same card. Not chosen
 * yet: on when something of it is set.
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_dish_box_on( $s ) {
	// No switch any more (cmm_dish_box_migrate()): on when set.
	return cmm_box_on( array( 'dish_box' => '' ) + $s, 'dish', array( 'dish_bg', 'dish_bcolor', 'dish_bg_hover', 'dish_bcolor_hover', 'dish_shadow', 'dish_shadow_mode_hover' ) );
}

/**
 * The dish grid pictures' proportions on each screen as CSS (“4 / 3”): a
 * screen without its own takes the larger screen's; '' where none is set
 * up to it (190 px high).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => string.
 */
function cmm_grid_ratio_css( $s ) {
	$out  = array();
	$prev = cmm_dish_preset( $s )['ratio']; // Empty: the preset's.
	foreach ( cmm_dev_pairs( isset( $s['grid_ratio_w'] ) ? $s['grid_ratio_w'] : '', isset( $s['grid_ratio_h'] ) ? $s['grid_ratio_h'] : '' ) as $dev => $pair ) {
		$prev        = '' !== $pair[0] ? $pair : $prev;
		$out[ $dev ] = $prev ? $prev[0] . ' / ' . $prev[1] : '';
	}
	return $out;
}

/**
 * The box of a grid card in a preset: its text's padding, its corners.
 *
 * @param array $preset As cmm_dish_presets().
 * @param int   $r      The radius of Basics.
 * @return array margin | border | padding | radius => [4].
 */
function cmm_dish_preset_look( $preset, $r ) {
	$rad = 'r' === $preset['radius'] ? $r : (int) $preset['radius'];
	return array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => $preset['padding'], 'radius' => array( $rad, $rad, $rad, $rad ) );
}

/**
 * What the dish cards look like now in each view: what the empty numbers
 * of their box take (grid, list as cards, list as lines).
 *
 * @param array $s Settings.
 * @return array grid | list | lines => margin | border | padding | radius => [4].
 */
function cmm_dish_looks( $s ) {
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	return array(
		// The grid: the padding is the text's under the photo (on the photo: room above it for the gradient).
		'grid'  => cmm_dish_preset_look( cmm_dish_preset( $s ), $r ),
		'grid_overlay'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 56, 16, 16, 16 ), 'radius' => array( $r, $r, $r, $r ) ),
		'list'  => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 16, 16, 16, 16 ), 'radius' => array( $r, $r, $r, $r ) ),
		'lines' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 1, 0 ), 'padding' => array( 10, 0, 10, 0 ), 'radius' => array( 0, 0, 0, 0 ) ),
		'list_menu'    => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 8, 0, 8, 0 ), 'radius' => array( 0, 0, 0, 0 ) ),
		'list_compact' => array( 'margin' => array( 0, 0, 0, 0 ), 'border' => array( 0, 0, 0, 0 ), 'padding' => array( 10, 10, 10, 10 ), 'radius' => array( $r, $r, $r, $r ) ),
	);
}

/**
 * Styles of the dish cards in a grid.
 *
 * @return array key => label.
 */
function cmm_grid_styles() {
	return array(
		'classic'    => __( 'Classic', 'restaurant-menu-manager' ),
	);
}

/**
 * The text of the grid's cards on the photo (Dish cards → Layout → Placement).
 *
 * @param array $s Settings.
 * @return bool
 */
function cmm_grid_on_photo( $s ) {
	return 'photo' === cmm_dish_pick( $s, 'grid_text' );
}

/**
 * The presets of the grid's cards: their name and the values of the choices left as Default (the numbers of the
 * card's box: cmm_dish_looks()). Only Classic for now.
 *
 * @return array key => array( 'label', 'values' ).
 */
function cmm_dish_presets() {
	// Each: its name, its choices left as Default (values), the columns ('' = Auto), the gap and the photos'
	// width : height on each screen, the text's padding and the card's corners ('r': the radius of Basics), the type
	// (cmm_dish_type_preset()). The same numbers in classic.css (.cmm--gp-…): change them together.
	$type = static function ( $name, $price, $desc, $wn = '600', $wp = '600' ) {
		return array(
			'name'  => array( 'font' => 'heading', 'weight' => $wn, 'size' => array_combine( array( 'd', 't', 'm' ), $name ), 'line' => array( 'd' => 1.3, 't' => 1.3, 'm' => 1.3 ) ),
			'price' => array( 'font' => 'main', 'weight' => $wp, 'size' => array_combine( array( 'd', 't', 'm' ), $price ), 'line' => array( 'd' => 1.2, 't' => 1.2, 'm' => 1.2 ) ),
			'desc'  => array( 'font' => '', 'weight' => '', 'size' => array_combine( array( 'd', 't', 'm' ), $desc ), 'line' => array( 'd' => 1.5, 't' => 1.5, 'm' => 1.5 ) ),
		);
	};
	return array(
		'classic' => array(
			'label'   => __( 'Classic', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'below', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '', 't' => '', 'm' => '1' ),
			'gap'     => array( 'd' => 14, 't' => 14, 'm' => 14 ),
			'ratio'   => array( 4, 3 ),
			'padding' => array( 14, 16, 16, 16 ),
			'radius'  => 'r',
			'type'    => $type( array( 18, 17, 16 ), array( 17, 16, 15 ), array( 15, 14, 14 ) ),
		),
		'overlay' => array(
			'label'   => __( 'Text over the photo', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'photo', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '', 't' => '', 'm' => '1' ),
			'gap'     => array( 'd' => 14, 't' => 14, 'm' => 14 ),
			'ratio'   => array( 3, 4 ),
			'padding' => array( 56, 16, 16, 16 ),
			'radius'  => 'r',
			'type'    => $type( array( 20, 18, 17 ), array( 18, 17, 16 ), array( 14, 14, 14 ) ),
		),
		'minimal' => array(
			'label'   => __( 'Minimal', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'below', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '', 't' => '', 'm' => '1' ),
			'gap'     => array( 'd' => 24, 't' => 20, 'm' => 16 ),
			'ratio'   => array( 4, 3 ),
			'padding' => array( 12, 0, 0, 0 ),
			'radius'  => 0,
			'type'    => $type( array( 17, 16, 16 ), array( 16, 15, 15 ), array( 14, 14, 14 ), '500', '500' ),
		),
		'compact' => array(
			'label'   => __( 'Compact', 'restaurant-menu-manager' ),
			'values'  => array( 'grid_text' => 'below', 'grid_shade' => 'gradient' ),
			'cols'    => array( 'd' => '4', 't' => '3', 'm' => '2' ),
			'gap'     => array( 'd' => 12, 't' => 12, 'm' => 10 ),
			'ratio'   => array( 16, 9 ),
			'padding' => array( 10, 12, 12, 12 ),
			'radius'  => 'r',
			'type'    => $type( array( 16, 15, 15 ), array( 15, 14, 14 ), array( 13, 13, 13 ) ),
		),
	);
}

/**
 * The preset of the grid's cards chosen (an unknown one: Classic).
 *
 * @param array $s Settings.
 * @return array As cmm_dish_presets().
 */
function cmm_dish_preset( $s ) {
	$presets = cmm_dish_presets();
	return isset( $s['dish_preset'], $presets[ $s['dish_preset'] ] ) ? $presets[ $s['dish_preset'] ] : $presets['classic'];
}

/**
 * The type of the dish cards in the preset chosen (a grid's preset, a list's style): the name, the price and the description, each screen. Shown
 * greyed in the empty fields (Default); a value set wins.
 *
 * @param array $s Settings.
 * @return array el => array( 'font', 'weight', 'size' => dev values, 'line' => dev values ).
 */
function cmm_dish_type_preset( $s ) {
	if ( isset( $s['default_layout'] ) && 'grid' !== $s['default_layout'] ) {
		return cmm_list_presets()[ cmm_list_style( $s, 'list' ) ]['type']; // A list: its style's.
	}
	return cmm_dish_preset( $s )['type'];
}

/**
 * A choice of the grid's cards: the one set, or Default (''): the preset's.
 *
 * @param array  $s   Settings.
 * @param string $key Setting.
 * @return string
 */
function cmm_dish_pick( $s, $key ) {
	$v = isset( $s[ $key ] ) ? (string) $s[ $key ] : '';
	if ( '' !== $v ) {
		return $v;
	}
	$preset = cmm_dish_preset( $s );
	return isset( $preset['values'][ $key ] ) ? (string) $preset['values'][ $key ] : '';
}

/**
 * The grid styles from before as now: Text over the photo = Classic with the text on the photo (its gradient,
 * as then); the computer's Auto columns = Default; Minimal and Horizontal = Classic (their look: Margin, border, padding & radius; a horizontal card: the list).
 *
 * @param array $s Saved settings.
 * @return array
 */
function cmm_grid_migrate( $s ) {
	if ( isset( $s['grid_cols']['d'] ) && 'auto' === $s['grid_cols']['d'] ) {
		$s['grid_cols']['d'] = ''; // Auto on the computer: Default (as the preset).
	}
	if ( isset( $s['grid_style'] ) && in_array( $s['grid_style'], array( 'overlay', 'minimal', 'horizontal' ), true ) ) {
		if ( 'overlay' === $s['grid_style'] && ! isset( $s['grid_text'] ) ) {
			$s['grid_text'] = 'photo';
		}
		$s['grid_style'] = 'classic';
	}
	return $s;
}

/**
 * Which look (cmm_dish_looks()) the dish cards' empty box numbers take.
 *
 * @param array  $s      Settings.
 * @param string $layout grid | list | compact.
 * @return string
 */
function cmm_dish_look_key( $s, $layout ) {
	if ( 'grid' === $layout ) {
		return cmm_grid_on_photo( $s ) ? 'grid_overlay' : 'grid';
	}
	$style = cmm_list_style( $s, $layout );
	return 'cards' === $style ? 'list' : ( 'lines' === $style ? 'lines' : 'list_' . $style );
}

/**
 * Styles of the dish cards in a list.
 *
 * @return array key => label.
 */
function cmm_list_styles() {
	return array(
		'cards'   => __( 'Cards', 'restaurant-menu-manager' ),
		'lines'   => __( 'Lines between the dishes', 'restaurant-menu-manager' ),
		'menu'    => __( 'Restaurant menu', 'restaurant-menu-manager' ),
		'compact' => __( 'Compact', 'restaurant-menu-manager' ),
	);
}

/**
 * The photo's corners in the preset of the view (Default): a grid's photo to the card's edges (0; its corners cut by
 * the card), Minimal's rounded as Basics; a list's picture rounded a little less than the card.
 *
 * @param array $s Settings.
 * @return array d | t | m => px.
 */
function cmm_dish_img_radius_look( $s ) {
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	if ( isset( $s['default_layout'] ) && 'grid' === $s['default_layout'] ) {
		$v = 'minimal' === ( isset( $s['dish_preset'] ) ? $s['dish_preset'] : '' ) ? $r : 0;
	} else {
		$v = max( 0, $r - 2 );
	}
	return array( 'd' => $v, 't' => $v, 'm' => $v );
}

/**
 * The type of a preset: the name (the headings font), the price (the main font) and the description, each screen.
 *
 * @param int[]  $name  Sizes of the name: computer, tablet, phone.
 * @param int[]  $price Sizes of the price.
 * @param int[]  $desc  Sizes of the description.
 * @param string $wn    Weight of the name.
 * @param string $wp    Weight of the price.
 * @param float  $ld    Line-height of the description.
 * @return array el => array( 'font', 'weight', 'size', 'line' ).
 */
function cmm_preset_type( $name, $price, $desc, $wn = '600', $wp = '600', $ld = 1.5 ) {
	$dev = static function ( $a ) {
		return array_combine( array( 'd', 't', 'm' ), $a );
	};
	return array(
		'name'  => array( 'font' => 'heading', 'weight' => $wn, 'size' => $dev( $name ), 'line' => $dev( array( 1.3, 1.3, 1.3 ) ) ),
		'price' => array( 'font' => 'main', 'weight' => $wp, 'size' => $dev( $price ), 'line' => $dev( array( 1.2, 1.2, 1.2 ) ) ),
		'desc'  => array( 'font' => '', 'weight' => '', 'size' => $dev( $desc ), 'line' => $dev( array( $ld, $ld, $ld ) ) ),
	);
}

/**
 * The presets of a list (its styles, cmm_list_styles()): the choices left as Default and the type. Their pictures'
 * size and gap: cmm_list_looks(); their box: cmm_dish_looks(). The same numbers in classic.css (.cmm--ls-…).
 *
 * @return array style => array( 'label', 'values', 'type' ).
 */
function cmm_list_presets() {
	$types = array(
		'cards'   => cmm_preset_type( array( 18, 17, 16 ), array( 17, 16, 15 ), array( 15, 14, 14 ) ),
		'lines'   => cmm_preset_type( array( 18, 17, 16 ), array( 17, 16, 15 ), array( 15, 14, 14 ) ),
		'menu'    => cmm_preset_type( array( 17, 16, 16 ), array( 17, 16, 16 ), array( 14, 14, 13 ), '600', '600', 1.45 ),
		'compact' => cmm_preset_type( array( 16, 15, 15 ), array( 15, 14, 14 ), array( 13, 13, 13 ), '600', '600', 1.45 ),
	);
	$out = array();
	foreach ( cmm_list_styles() as $k => $label ) {
		$out[ $k ] = array(
			'label'  => $label,
			'values' => array( 'list_img_pos' => 'left', 'list_price' => 'right' ),
			'type'   => $types[ $k ],
		);
	}
	return $out;
}

/**
 * The list style in use ('compact' from before, a layout: lines).
 *
 * @param array  $s      Settings.
 * @param string $layout list | compact.
 * @return string
 */
function cmm_list_style( $s, $layout = 'list' ) {
	if ( 'compact' === $layout ) {
		return 'lines';
	}
	return isset( cmm_list_styles()[ $s['list_style'] ] ) ? $s['list_style'] : 'cards';
}

/**
 * The dots between the name and the price on the dish cards (a list with the
 * price on the right), on each screen. Not chosen yet: as before, on in the
 * look “Restaurant menu” only.
 *
 * @param array  $s     Settings.
 * @param string $style The list's look (cmm_list_style()); '' = as set.
 * @return array 'd' | 't' | 'm' => bool.
 */
function cmm_list_leader( $s, $style = '' ) {
	$v = isset( $s['list_leader'] ) ? $s['list_leader'] : '';
	if ( '' === implode( '', array_map( 'strval', cmm_dev_values( $v ) ) ) ) {
		$style = '' !== $style ? $style : cmm_list_style( $s, isset( $s['default_layout'] ) && 'compact' === $s['default_layout'] ? 'compact' : 'list' );
		return array_fill_keys( array( 'd', 't', 'm' ), 'menu' === $style );
	}
	return cmm_dev_bools( $v );
}

/**
 * The list's columns when not set (Default): two on a computer and a tablet,
 * one on a phone.
 *
 * @return array 'd' | 't' | 'm' => number.
 */
function cmm_list_cols_look() {
	return array( 'd' => 2, 't' => 2, 'm' => 1 );
}

/**
 * The columns of the list on each screen: its own, else the larger screen's
 * set one, else the default (cmm_list_cols_look()).
 *
 * @param array $s Settings.
 * @return array 'd' | 't' | 'm' => 1–3.
 */
function cmm_list_cols( $s ) {
	$out = array();
	foreach ( cmm_dev_chain_look( isset( $s['list_cols'] ) ? $s['list_cols'] : array(), cmm_list_cols_look() ) as $dev => $one ) {
		$out[ $dev ] = max( 1, min( 3, (int) $one[0] ) );
	}
	return $out;
}

/**
 * A list style's standard picture size and gap on each screen.
 *
 * @param string $style cmm_list_styles() key.
 * @return array [ 'img' => d/t/m, 'gap' => d/t/m ].
 */
function cmm_list_looks( $style ) {
	$small = array( 'd' => 64, 't' => 64, 'm' => 56 );
	$big   = array( 'd' => 120, 't' => 120, 'm' => 84 );
	$none  = array( 'd' => 0, 't' => 0, 'm' => 0 );
	return array(
		'img' => in_array( $style, array( 'menu', 'compact' ), true ) ? $small : $big,
		'gap' => 'cards' === $style ? array( 'd' => 14, 't' => 14, 'm' => 14 ) : ( 'compact' === $style ? array( 'd' => 8, 't' => 8, 'm' => 8 ) : $none ),
	);
}

/**
 * The text of “Add” on the dish cards and of the added state (Settings →
 * Appearance → Dish cards → Content → Button; '' = the plugin's, in the site's
 * language). The dish window's own: cmm_dm_add_label().
 *
 * @param bool $added The added state.
 * @return string
 */
function cmm_add_label( $added = false ) {
	$s = cmm_settings();
	$t = trim( (string) ( $added ? $s['add_added_text'] : $s['add_text'] ) );
	return '' !== $t ? $t : ( $added ? __( 'Added', 'restaurant-menu-manager' ) : __( 'Add', 'restaurant-menu-manager' ) );
}
