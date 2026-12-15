<?php
/**
 * Frontend: the look of the dish window (Settings → Appearance → Dish window) as classes and CSS variables.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Dish_Window {

	/**
	 * The dish window (Settings → Appearance → Dish window): its classes
	 * (data-dm-class on the menu, front.js puts them on the window) and CSS
	 * variables (the window takes the menu's style). Empty: as now.
	 *
	 * @param array $s Settings.
	 * @return array [ classes, CSS variables ].
	 */
	protected static function dm_view( $s ) {
		if ( ! cmm_box_on( array( 'dm_box' => '' ) + $s, 'dm', array( 'dm_bg', 'dm_bcolor' ) ) ) { // No switch any more: on when set.
			$s = self::dm_box_off( $s );
		}
		$layout = cmm_dm_layout( $s );
		$cls    = array( 'cmm-dmodal--' . $layout, 'cmm-dmodal--phone-' . ( in_array( $s['dm_phone'], array( 'center', 'full' ), true ) ? $s['dm_phone'] : 'sheet' ) );
		if ( empty( $s['dm_close_btn'] ) ) {
			$cls[] = 'no-dm-close'; // No “×”: closed by a click beside it or Esc.
		}
		$text               = cmm_dm_text_css( $s ); // Its name, price and text, as set (only what is set).
		$cls                = array_merge( $cls, self::dm_part_classes( $s ), $text[1] );
		$vars               = $text[0];
		self::dm_leader_view( $s, $cls, $vars );
		$vars              .= self::dm_size_vars( $s, $layout );
		self::dm_box_view( $s, $layout, $cls, $vars );
		return array( implode( ' ', $cls ), $vars );
	}

	/**
	 * The dish window's switch (Style of the window) off: the window as now – no frame, colours or own shadow (the numbers set are kept for later).
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	protected static function dm_box_off( $s ) {
		foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
			$s[ 'dm_' . $g ]           = array();
			$s[ 'dm_' . $g . '_unit' ] = 'px';
		}
		$s['dm_border_style'] = '';
		$s['dm_bcolor']       = ''; // Its colours are in the same card: the border's and the background.
		$s['dm_bg']           = '';
		foreach ( cmm_default_settings() as $k => $v ) {
			if ( 0 === strpos( $k, 'dm_shadow' ) ) {
				$s[ $k ] = $v; // Its shadow (in the same card): the standard one, as now.
			}
		}
		return $s;
	}

	/**
	 * The parts the dish window leaves out: the photo (none anywhere, or not on some screens: cmm-dm--no-images-d / -t / -m), the prices, diets, texts, “Add”.
	 *
	 * @param array $s Settings.
	 * @return array Classes.
	 */
	protected static function dm_part_classes( $s ) {
		$cls = array();
		$img = cmm_dev_bools( $s['dm_show_images'] );
		if ( ! array_filter( $img ) ) {
			$cls[] = 'cmm-dm--no-images';
		} else {
			foreach ( $img as $dev => $on ) {
				if ( ! $on ) {
					$cls[] = 'cmm-dm--no-images-' . $dev;
				}
			}
		}
		foreach ( array( 'prices', 'diets', 'desc', 'ingr', 'allergens', 'add' ) as $part ) {
			if ( empty( $s[ 'dm_show_' . $part ] ) ) {
				$cls[] = 'cmm-dm--no-' . $part;
			}
		}
		return $cls;
	}

	/**
	 * The dish window: the buttons as wide as the window, the dots between the name and the price (the screens they are on, their look: only what is set).
	 *
	 * @param array $s    Settings.
	 * @param array $cls  Classes (changed).
	 * @param string $vars CSS variables (changed).
	 */
	protected static function dm_leader_view( $s, &$cls, &$vars ) {
		// The buttons as wide as the window: the screens.
		foreach ( cmm_dev_full( $s['dm_btn_full'] ) as $dev => $on ) {
			if ( $on ) {
				$cls[] = 'cmm-dm--bf-' . $dev;
			}
		}
		// The dots between the name and the price: the screens they are on, their look (only what is set).
		foreach ( cmm_dev_bools( $s['dm_leader'] ) as $dev => $on ) {
			if ( $on ) {
				$cls[] = 'cmm-dm--ld-' . $dev;
			}
		}
		$lc    = cmm_sanitize_color( $s['dm_leader_color'] );
		$vars .= $lc ? '--cmm-dmld-c:' . $lc . ';' : '';
		$vars .= is_numeric( $s['dm_leader_width'] ) ? '--cmm-dmld-w:' . max( 1, min( 4, (int) $s['dm_leader_width'] ) ) . 'px;' : '';
		$vars .= in_array( $s['dm_leader_style'], array( 'dashed', 'solid' ), true ) ? '--cmm-dmld-s:' . $s['dm_leader_style'] . ';' : '';
		if ( in_array( $s['dm_leader_pos'], array( 'middle', 'top' ), true ) ) {
			$cls[] = 'cmm-dm--ld-' . $s['dm_leader_pos'];
		}
	}

	/**
	 * The dish window: its width and the photo's proportions on each screen (a tablet / phone empty: the larger screen's; the computer's empty: the layout's / as now).
	 *
	 * @param array  $s      Settings.
	 * @param string $layout cmm_dm_layout().
	 * @return string CSS variables.
	 */
	protected static function dm_size_vars( $s, $layout ) {
		$vars = '';
		foreach ( cmm_dev_chain( $s['dm_width'] ) as $dev => $w ) {
			if ( is_numeric( $w ) ) {
				$vars .= '--cmm-dm-w-' . $dev . ':' . max( 280, min( 1600, (int) $w ) ) . 'px;';
			}
		}
		// The photo's proportions (none set: 4 : 3 everywhere, the design's).
		$pairs = cmm_dm_ratio_pairs( $s );
		if ( array_filter( array_column( $pairs, 0 ) ) ) {
			$prev = cmm_dm_presets()[ $layout ]['ratio']; // Empty: the preset's.
			foreach ( $pairs as $dev => $pair ) {
				$prev  = '' !== $pair[0] ? $pair : $prev;
				$vars .= '--cmm-dm-ratio-' . $dev . ':' . $prev[0] . ' / ' . $prev[1] . ';';
			}
		}
		return $vars;
	}

	/**
	 * The dish window's box: a group only when something of it is set (the padding always: the preset's where empty); the border style, colours, blur, shadow, the size of “×”.
	 *
	 * @param array  $s      Settings.
	 * @param string $layout cmm_dm_layout().
	 * @param array  $cls    Classes (changed).
	 * @param string $vars   CSS variables (changed).
	 */
	protected static function dm_box_view( $s, $layout, &$cls, &$vars ) {
		$look  = cmm_dm_looks( $s )[ $layout ];
		// The others as the design draws them; the padding always: the preset's (cmm_dm_looks()).
		$box   = self::box_vars( $s, 'dm', $look, array( 'padding' ) );
		$cls   = array_merge( $cls, $box[0] );
		$vars .= $box[1];
		if ( in_array( $s['dm_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-dm-bs:' . $s['dm_border_style'] . ';';
		}
		foreach ( array( 'bg' => 'bg', 'bcolor' => 'bc', 'overlay' => 'ov', 'close_bg' => 'cbg', 'close_color' => 'cc' ) as $k => $v ) { // The text's colours: Content of the window.
			$col = cmm_sanitize_color( $s[ 'dm_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-dm-' . $v;
				$vars .= '--cmm-dm-' . $v . ':' . $col . ';';
			}
		}
		if ( '' !== (string) $s['dm_blur'] && is_numeric( $s['dm_blur'] ) && (int) $s['dm_blur'] > 0 ) {
			$vars .= '--cmm-dm-blur:' . min( 20, (int) $s['dm_blur'] ) . 'px;';
		}
		$vars .= '--cmm-dm-sh:' . cmm_shadow_css( $s, 'dm', array() )['normal'] . ';';
		if ( is_numeric( $s['dm_close_size'] ) ) { // “×”: 24–64 px.
			$vars .= '--cmm-dm-cs:' . max( 24, min( 64, (int) $s['dm_close_size'] ) ) . 'px;';
		}
	}
}
