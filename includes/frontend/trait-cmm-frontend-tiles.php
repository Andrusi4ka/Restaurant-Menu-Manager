<?php
/**
 * Front-end: the menus or the categories as pictures (tiles) – a picture
 * button, its photo, and the row of them with its look (box, corners, states,
 * shadow, label).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Tiles {

	/**
	 * One picture button: the picture and the name (and the number of dishes,
	 * as set) inside the inner space (__in: between the frame and the picture).
	 *
	 * @param string $attrs  Its own attributes (escaped).
	 * @param string $name   Name.
	 * @param string $pic    tile_pic().
	 * @param int    $n      Number of dishes.
	 * @param bool   $active Lit.
	 * @param array  $s      Settings of the pictures (menus_…).
	 * @return string
	 */
	protected static function tile( $attrs, $name, $pic, $n, $active, $s ) {
		/* translators: %d: number of dishes */
		$sub = empty( $s['menus_tile_count'] ) ? '' : '<span class="cmm-menutile__count">' . esc_html( sprintf( _n( '%d dish', '%d dishes', $n, 'restaurant-menu-manager' ), $n ) ) . '</span>';
		return '<button type="button" class="cmm-chip cmm-menutile' . ( $active ? ' is-active' : '' ) . '"' . $attrs . '>' .
			'<span class="cmm-menutile__in">' . $pic . '<span class="cmm-menutile__cap"><span class="cmm-menutile__name">' . esc_html( $name ) . '</span>' . $sub . '</span></span></button>';
	}

	/**
	 * The picture of a picture button: the image, else the first letter of the
	 * name (“All”: four small squares).
	 *
	 * @param int    $image Attachment id.
	 * @param string $name  Name.
	 * @param bool   $all   “All”.
	 * @param string $focus Its focus point.
	 * @param array  $s     Settings of the pictures (menus_…; null: none, not cut by them).
	 * @return string
	 */
	protected static function tile_pic( $image, $name, $all = false, $focus = '', $s = null ) {
		$crop = (int) $image && $s ? cmm_crop_attrs( (int) $image, 'medium_large', $focus, self::tile_ratios( cmm_menus_preset_view( cmm_menus_label_view( cmm_menus_box_view( cmm_tile_migrate( $s ) ) ) ) ) ) : array();
		$img  = (int) $image ? wp_get_attachment_image( (int) $image, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) + $crop ) : '';
		if ( $img ) {
			return '<span class="cmm-menutile__img">' . $img . '</span>';
		}
		if ( $all ) {
			return '<span class="cmm-menutile__img is-all" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor" focusable="false"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span>';
		}
		return '<span class="cmm-menutile__img is-empty" aria-hidden="true"><span class="cmm-menutile__letter">' . esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) ) . '</span></span>';
	}

	/**
	 * The proportions of the picture buttons: own on each screen, else the
	 * larger screen's, the computer the preset's.
	 *
	 * @param array $s Settings as tiles_nav() reads them.
	 * @return array 'd' | 't' | 'm' => [ width, height ].
	 */
	protected static function tile_ratios( $s ) {
		return cmm_ratio_chain( cmm_tile_ratio_pairs( $s ), array_fill_keys( array( 'd', 't', 'm' ), cmm_menus_preset( $s )['ratio'] ) );
	}

	/**
	 * A row of picture buttons with the look of Settings → Appearance (the
	 * menus' pictures, or the categories' own read as them: cmm_cats_view()).
	 *
	 * @param array  $s     Settings (menus_…).
	 * @param string $tiles The buttons (tile()).
	 * @param string $class Class of the row (cmm-nav--menus …).
	 * @param string $label Its name for screen readers.
	 * @param string $attrs More attributes (escaped).
	 * @return string
	 */
	protected static function tiles_nav( $s, $tiles, $class, $label, $attrs = '' ) {
		$s      = cmm_menus_preset_view( cmm_menus_label_view( cmm_menus_box_view( cmm_tile_migrate( $s ) ) ) ); // Its switch off: the standard margin, border, padding & radius; the menu pictures' texts.
		$layout = 'band' === $s['menus_tile'] ? 'above' : $s['menus_tile']; // “band” was the earlier name.
		$layout = 'bottom' === $layout ? 'bottom' : 'below'; // Under (Default) or on the picture (the category pictures too).
		$s['menus_tile'] = $layout;
		// The name on the picture: the shade of the picture (empty: a gradient after the name).
		$shade  = 'bottom' === $layout && in_array( $s['menus_shade'], array( 'flat', 'none' ), true ) ? ' is-shade-' . $s['menus_shade'] : '';
		$shade .= empty( $s['menus_zoom'] ) ? ' no-zoom' : ''; // The picture does not grow on hover.
		// A grid or one row scrolling sideways, on each screen (empty: as the larger screen).
		$rows = '';
		foreach ( cmm_dev_chain( $s['menus_row'], 'grid' ) as $dev => $row ) {
			$rows .= ' cmm-menutiles--' . ( 'row' === $row ? 'row' : 'grid' ) . '-' . $dev;
		}
		$cols = (array) $s['menus_cols'];
		$gap  = cmm_dev_chain( $s['menus_gap'], '16' ); // Empty: the standard 16 px, a tablet / phone the larger screen's.
		$vars = '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-cols-' . $dev . ':' . max( 1, min( 6, (int) ( isset( $cols[ $dev ] ) ? $cols[ $dev ] : 3 ) ) ) . ';--cmm-gap-' . $dev . ':' . max( 0, min( 60, (int) $gap[ $dev ] ) ) . 'px;';
		}
		// Shape: own ratio on each screen (else the larger screen's, the computer the preset's), corners, frame.
		foreach ( self::tile_ratios( $s ) as $dev => $pair ) {
			$vars .= '--cmm-tile-ratio-' . $dev . ':' . $pair[0] . ' / ' . $pair[1] . ';';
		}
		$vars .= self::tile_box_vars( $s );
		list( $more, $state_classes ) = self::tile_state_vars( $s );
		$vars .= $more;
		// The category pictures: an empty font of the label (“As now”) is the name of a category's
		// (Appearance → Categories → Name: its font and italic), so the name is the same everywhere.
		if ( false !== strpos( $class, 'cmm-nav--cats' ) ) {
			if ( '' === (string) $s['menus_name_font'] && isset( $s['type_cat_font'] ) ) {
				$s['menus_name_font'] = cmm_type_value( 'font', $s['type_cat_font'] );
			}
			if ( '' === implode( '', cmm_dev_values( $s['menus_name_style'] ) ) && isset( $s['type_cat_style'] ) ) {
				$s['menus_name_style'] = $s['type_cat_style'];
			}
		}
		// The label: its font on each screen, the box behind it, the number of dishes (only what is set).
		$label_css      = cmm_tile_label_css( $s );
		$vars          .= $label_css[0];
		$state_classes .= $label_css[1];
		return '<nav style="' . esc_attr( $vars ) . '" class="cmm-nav ' . esc_attr( $class ) . ' cmm-menutiles' . esc_attr( $rows ) . ' cmm-menutiles--' . esc_attr( $layout . $shade ) . ' has-ratio' . esc_attr( $state_classes ) . '"' . $attrs . ' aria-label="' . esc_attr( $label ) . '">' . $tiles . '</nav>';
	}

	/**
	 * The pictures' box on each screen: their outer space, frame, inner space and corners (normal, hover, active), as CSS variables.
	 *
	 * @param array $s Settings (menus_…).
	 * @return string
	 */
	protected static function tile_box_vars( $s ) {
		$vars = '';
		// Outer space, frame, inner space and corners on each screen (an empty tablet / phone value: the larger screen's).
		$r_unit  = cmm_box_units( $s['menus_radius_unit'] );
		$m_unit  = cmm_box_units( $s['menus_margin_unit'] );
		$p_unit  = cmm_box_units( $s['menus_padding_unit'] );
		$radius  = cmm_box_resolved( cmm_menus_radius( $s ), 0 );
		$border  = cmm_box_resolved( cmm_box_value( $s['menus_border'], cmm_box_max() ), 0 );
		$margin  = cmm_box_resolved( cmm_box_clamp( cmm_box_value( $s['menus_margin'], cmm_box_max() ), $m_unit, 50 ), 0 );
		$padding = cmm_box_resolved( cmm_box_clamp( cmm_box_value( $s['menus_padding'], cmm_box_max() ), $p_unit, 50 ), 0 );
		// Four numbers with their own units: “10px 5% 10px 5%”.
		$css = static function ( $nums, $units ) {
			$out = array();
			foreach ( $nums as $i => $n ) {
				$out[] = $n . $units[ $i ];
			}
			return implode( ' ', $out );
		};
		// The picture's corners inside the inner space: the frame's, less the space at that corner (px with px).
		$inner_of = static function ( $rad, $dev ) use ( $r_unit, $p_unit, $padding ) {
			$inner = array();
			$sides = array( array( 0, 3 ), array( 0, 1 ), array( 2, 1 ), array( 2, 3 ) ); // Corner => its two sides.
			foreach ( $rad as $i => $r ) {
				$a       = $sides[ $i ][0];
				$b       = $sides[ $i ][1];
				$pad     = 'px' === $p_unit[ $a ] && 'px' === $p_unit[ $b ] ? max( $padding[ $dev ][ $a ], $padding[ $dev ][ $b ] ) : 0;
				$inner[] = '%' === $r_unit[ $i ] ? $r . '%' : max( 0, $r - $pad ) . 'px';
			}
			return implode( ' ', $inner );
		};
		// hover / active: the frame over the picture (empty: none), the corners (empty: as normal).
		list( $frames, $radii ) = self::tile_state_radii( $s, $radius, $r_unit );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-tile-r-' . $dev . ':' . $css( $radius[ $dev ], $r_unit ) . ';' .
				'--cmm-tile-ri-' . $dev . ':' . $inner_of( $radius[ $dev ], $dev ) . ';' .
				'--cmm-tile-bw-' . $dev . ':' . implode( 'px ', $border[ $dev ] ) . 'px;' .
				'--cmm-tile-m-' . $dev . ':' . $css( $margin[ $dev ], $m_unit ) . ';' .
				'--cmm-tile-p-' . $dev . ':' . $css( $padding[ $dev ], $p_unit ) . ';' .
				'--cmm-tile-hfw-' . $dev . ':' . implode( 'px ', $frames['hover'][ $dev ] ) . 'px;' .
				'--cmm-tile-afw-' . $dev . ':' . implode( 'px ', $frames['active'][ $dev ] ) . 'px;';
			foreach ( array( 'hover' => 'h', 'active' => 'a' ) as $st => $p ) {
				if ( isset( $radii[ $st ] ) ) {
					$vars .= '--cmm-tile-' . $p . 'r-' . $dev . ':' . $css( $radii[ $st ][ $dev ], $r_unit ) . ';--cmm-tile-' . $p . 'ri-' . $dev . ':' . $inner_of( $radii[ $st ][ $dev ], $dev ) . ';';
				}
			}
		}
		return $vars;
	}

	/**
	 * hover / active of the pictures: the frame over the picture (empty: none) and their own corners (empty: as normal).
	 *
	 * @param array $s      Settings (menus_…).
	 * @param array $radius The normal corners on each screen.
	 * @param array $r_unit Their units.
	 * @return array [ frames: state => screen => numbers, corners: state => screen => numbers (only the states set) ].
	 */
	protected static function tile_state_radii( $s, $radius, $r_unit ) {
		$frames = array();
		$radii  = array();
		foreach ( array( 'hover', 'active' ) as $st ) {
			$frames[ $st ] = cmm_box_resolved( cmm_box_value( $s[ 'menus_border_' . $st ], cmm_box_max() ), 0 );
			$own           = cmm_box_clamp( cmm_box_value( $s[ 'menus_radius_' . $st ], cmm_radius_max() ), $r_unit, 50 );
			$set           = false;
			foreach ( $own as $parts ) {
				foreach ( $parts as $v ) {
					$set = $set || '' !== $v;
				}
			}
			if ( $set ) {
				// An empty corner: the larger screen's own one of this state, else normal's on that screen.
				$from = array_fill( 0, 4, false ); // The larger screen's value came from this state.
				$prev = array_fill( 0, 4, 0 );
				foreach ( array( 'd', 't', 'm' ) as $dev ) {
					foreach ( $own[ $dev ] as $i => $v ) {
						if ( '' !== $v ) {
							$val        = (int) $v;
							$from[ $i ] = true;
						} elseif ( $from[ $i ] ) {
							$val = $prev[ $i ];
						} else {
							$val = $radius[ $dev ][ $i ];
						}
						$radii[ $st ][ $dev ][ $i ] = $val;
						$prev[ $i ]                 = $val;
					}
				}
			}
		}
		return array( $frames, $radii );
	}

	/**
	 * The pictures' shadow, border style and colours in each state, the name's colours, the darkening, the photo's own
	 * corners, as CSS variables, and the classes of the ones set.
	 *
	 * @param array $s Settings (menus_…).
	 * @return array [ CSS variables, classes ].
	 */
	protected static function tile_state_vars( $s ) {
		$vars          = '';
		$state_classes = '';
		// Shadow: on, always there (also under the mouse); off, none.
		// hover / active: the shadow as normal, its own (empty numbers: normal's), or none.
		$shadow = cmm_shadow_css( $s, 'menus' );
		$vars  .= '--cmm-tile-sh:' . $shadow['normal'] . ';--cmm-tile-shh:' . $shadow['hover'] . ';--cmm-tile-sha:' . $shadow['active'] . ';';
		$styles = cmm_border_styles();
		$vars  .= '--cmm-tile-bs:' . ( in_array( $s['menus_border_style'], $styles, true ) ? $s['menus_border_style'] : 'solid' ) . ';';
		foreach ( array( 'hover' => 'h', 'active' => 'a' ) as $st => $p ) {
			if ( in_array( $s[ 'menus_border_style_' . $st ], $styles, true ) ) {
				$vars .= '--cmm-tile-' . $p . 'bs:' . $s[ 'menus_border_style_' . $st ] . ';';
			}
			$col = cmm_sanitize_color( $s[ 'menus_border_color_' . $st ] );
			if ( $col ) {
				$vars .= '--cmm-tile-' . $p . 'bc:' . $col . ';';
			}
		}
		// The name's colour (a class, so the layout's own colour stays when empty), the darkening (Darken).
		foreach ( array( '' => '', '_hover' => 'h', '_active' => 'a' ) as $sfx => $p ) {
			$col = cmm_sanitize_color( $s[ 'menus_name_color' . $sfx ] );
			if ( $col ) {
				$vars          .= '--cmm-tile-nc' . $p . ':' . $col . ';';
				$state_classes .= ' has-nc' . $p;
			}
			$ovc = cmm_overlay_color( $s[ 'menus_overlay' . $sfx ] );
			if ( $ovc ) {
				$vars .= '--cmm-tile-ovc' . $p . ':' . $ovc . ';';
			}
		}
		$bc    = cmm_sanitize_color( $s['menus_border_color'] );
		if ( $bc ) {
			$vars .= '--cmm-tile-bc:' . $bc . ';';
		}
		// The photo's own corners on each screen (empty: the larger screen's; none set: the frame's, less the inner space).
		$imr = cmm_dev_chain( isset( $s['menus_img_radius'] ) ? $s['menus_img_radius'] : '', '' );
		if ( '' !== implode( '', $imr ) ) {
			foreach ( $imr as $dev => $r ) {
				$vars .= '--cmm-tile-imr-' . $dev . ':' . max( 0, min( 200, (int) $r ) ) . 'px;';
			}
			$state_classes .= ' has-imr';
		}
		return array( $vars, $state_classes );
	}
}
