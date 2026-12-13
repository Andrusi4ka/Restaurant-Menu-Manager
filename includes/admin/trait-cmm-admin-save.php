<?php
/**
 * Saving the settings: everything sent by the settings form, made safe.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Save {

	/**
	 * The settings sent with the settings form, checked and cleaned (every
	 * key of cmm_default_settings(); nothing is saved here). Used to save them
	 * and by the preview of the appearance (CMM_Preview), with unsaved ones.
	 *
	 * @param array $in Sent settings (s[…]), unslashed.
	 * @return array
	 */
	public static function sanitize_settings( $in ) {
		$in = is_array( $in ) ? $in : array();
		// A list sent where one value belongs (a form changed by hand): as not sent.
		foreach ( cmm_default_settings() as $k => $v ) {
			if ( ! is_array( $v ) && isset( $in[ $k ] ) && is_array( $in[ $k ] ) ) {
				unset( $in[ $k ] );
			}
		}
		$in  = cmm_catimg_migrate( cmm_dm_migrate( cmm_filt_migrate( cmm_cat_view_migrate( $in ) ) ) ); // Looks chosen as before (a backup): the categories', the filter buttons', the dish window's, the category photo's four sides.
		$out = array();
		// Each part in its own method, below.
		self::save_basics( $in, $out );
		self::save_menu_choice( $in, $out );
		self::save_tab_looks( $in, $out );
		self::save_categories( $in, $out );
		self::save_buttons( $in, $out );
		self::save_card_extras( $in, $out );
		self::save_cart( $in, $out );
		self::save_features_icons( $in, $out );
		self::save_search( $in, $out );
		self::save_dish_cards( $in, $out );
		self::save_complex( $in, $out );
		self::save_dish_window( $in, $out );
		self::save_menu_head( $in, $out );
		self::save_design_lang( $in, $out );
		return $out;
	}

	/**
	 * A number in its range, or '' (empty: see the tooltips).
	 *
	 * @param mixed $v     Sent value.
	 * @param float $min   Smallest.
	 * @param float $max   Largest.
	 * @param bool  $float With two decimals.
	 * @return int|float|string
	 */
	protected static function num_in( $v, $min, $max, $float = false ) {
		$v = is_scalar( $v ) ? trim( (string) $v ) : '';
		if ( '' === $v || ! is_numeric( $v ) ) {
			return '';
		}
		return $float ? max( $min, min( $max, round( (float) $v, 2 ) ) ) : max( $min, min( $max, (int) $v ) );
	}

	/**
	 * Saving the settings: Basics: the colours, fonts, prices, sizes and
	 * typography; what the dish cards show.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_basics( $in, &$out ) {
		$d   = cmm_default_settings();
		foreach ( array( 'accent_color', 'text_color', 'muted_color', 'card_color' ) as $k ) {
			$c         = cmm_sanitize_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
			$out[ $k ] = $c ? $c : $d[ $k ];
		}
		$out['bg_color'] = cmm_sanitize_color( isset( $in['bg_color'] ) ? $in['bg_color'] : '' ); // '' = the page's own.
		$out['line_color'] = cmm_sanitize_color( isset( $in['line_color'] ) ? $in['line_color'] : '' ); // '' = as now.
		$out['currency'] = sanitize_text_field( isset( $in['currency'] ) ? $in['currency'] : '' );
		// Fonts: "f:{key}" of cmm_fonts(), "g:{family}" of the Google catalogue
		// (its category and weights kept for the website), “Own…” (its field) or as the website.
		$out['google_fonts'] = array();
		$catalog             = cmm_google_catalog();
		foreach ( array( 'font_family', 'heading_font' ) as $k ) {
			$v = isset( $in[ $k ] ) && is_scalar( $in[ $k ] ) ? (string) $in[ $k ] : 'inherit';
			if ( 0 === strpos( $v, 'g:' ) ) {
				$family = substr( $v, 2 );
				if ( isset( $catalog[ $family ] ) ) {
					$out[ $k ]                        = $v;
					$out['google_fonts'][ $family ] = array( $catalog[ $family ][0], $catalog[ $family ][1] );
				} else {
					$out[ $k ] = 'inherit';
				}
				continue;
			}
			if ( '__own' === $v ) {
				$v = cmm_font_stack( sanitize_text_field( isset( $in[ $k . '_own' ] ) && is_scalar( $in[ $k . '_own' ] ) ? $in[ $k . '_own' ] : '' ) );
			} elseif ( ! cmm_font_preset( $v ) ) {
				$v = cmm_font_stack( sanitize_text_field( $v ) ); // An old own value sent as it was.
			}
			$out[ $k ] = '' !== $v ? $v : 'inherit';
		}
		$out['currency']          = $out['currency'] ? $out['currency'] : 'kr';
		$out['currency_position'] = in_array( isset( $in['currency_position'] ) ? $in['currency_position'] : '', array( 'after', 'before', 'dash' ), true ) ? $in['currency_position'] : 'after';
		$out['decimals']          = 2 === (int) ( isset( $in['decimals'] ) ? $in['decimals'] : 0 ) ? 2 : 0;
		// The base size on each screen: 12–24 px; a tablet's or phone's empty: as the larger screen.
		foreach ( cmm_dev_values( isset( $in['font_size'] ) ? $in['font_size'] : '' ) as $dev => $one ) {
			$out['font_size'][ $dev ] = is_numeric( $one ) ? (string) max( 12, min( 24, (int) $one ) ) : ( 'd' === $dev ? '16' : '' );
		}
		$out['radius']            = max( 0, min( 30, absint( isset( $in['radius'] ) ? $in['radius'] : 10 ) ) );
		// Typography: anything not allowed stays empty (= as now).
		foreach ( array_keys( cmm_type_elements() ) as $el ) {
			foreach ( cmm_type_props() as $prop => $meta ) {
				$key = 'type_' . $el . '_' . $prop;
				if ( ! $meta[1] ) {
					$out[ $key ] = cmm_type_value( $prop, isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? $in[ $key ] : '' );
					continue;
				}
				foreach ( cmm_dev_values( isset( $in[ $key ] ) ? $in[ $key ] : '' ) as $dev => $one ) {
					$out[ $key ][ $dev ] = cmm_type_value( $prop, $one );
				}
			}
		}
		foreach ( array( 'type_price_color', 'type_name_color', 'type_desc_color', 'type_fxname_color', 'type_fxdesc_color', 'type_fxprice_color', 'type_carticon_color' ) as $k ) {
			$out[ $k ] = cmm_sanitize_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		}
		foreach ( array( 'show_images', 'show_prices', 'show_desc', 'show_ingr', 'show_allergens', 'show_diets', 'show_add' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		$lines             = absint( isset( $in['desc_lines'] ) ? $in['desc_lines'] : 3 );
		$out['desc_lines'] = $lines ? max( 2, min( 6, $lines ) ) : 0;
		// Long categories: on/off, and how many dishes first on each screen (tablet, phone '' = as the larger).
		$out['more_on'] = empty( $in['more_on'] ) ? 0 : 1;
		foreach ( cmm_dev_values( isset( $in['more_count'] ) ? $in['more_count'] : '' ) as $dev => $one ) {
			$out['more_count'][ $dev ] = in_array( $one, cmm_more_counts(), true ) ? $one : ( 'd' === $dev ? '8' : '' );
		}
		$out['dish_click'] = isset( $in['dish_click'] ) && 'modal' === $in['dish_click'] ? 'modal' : 'expand';
	}

	/**
	 * Saving the settings: Choosing a menu: tabs or pictures, the tabs' small
	 * pictures, the menu pictures (and the category pictures' own).
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_menu_choice( $in, &$out ) {
		// Tabs or pictures; the tabs' small pictures: a switch (“chips”, from before, is the tabs with them).
		$out['menus_nav']     = isset( $in['menus_nav'] ) && 'images' === $in['menus_nav'] ? 'images' : 'tabs';
		// On each screen (one number from before: every screen; “chips”: on).
		foreach ( cmm_dev_bools( isset( $in['menus_nav'] ) && 'chips' === $in['menus_nav'] ? 1 : ( isset( $in['menunav_pics'] ) ? $in['menunav_pics'] : 0 ) ) as $dev => $on ) {
			$out['menunav_pics'][ $dev ] = $on ? 1 : 0;
		}
		// The picture of the buttons with a picture: on each screen; tablet / phone empty: as the larger one.
		$img   = cmm_dev_values( isset( $in['menunav_img'] ) ? $in['menunav_img'] : '' );
		$shape = cmm_dev_values( isset( $in['menunav_shape'] ) ? $in['menunav_shape'] : '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['menunav_img'][ $dev ]   = is_numeric( $img[ $dev ] ) ? max( 20, min( 64, (int) $img[ $dev ] ) ) : ( 'd' === $dev ? 32 : '' );
			$out['menunav_shape'][ $dev ] = in_array( $shape[ $dev ], array( 'round', 'rounded' ), true ) ? $shape[ $dev ] : ( 'd' === $dev ? 'round' : '' );
		}
		// The menu pictures, and the category pictures' own (cats_…: the same settings, read as menus_…): the preset,
		// Placement Default (''), under or on the picture, Kind of the overlay Default ('': the preset's) or its own.
		$pictures = static function ( $in ) {
			$out                 = self::sanitize_pictures( $in, true );
			$out['menus_preset'] = isset( $in['menus_preset'] ) && isset( cmm_menus_presets()[ (string) $in['menus_preset'] ] ) ? (string) $in['menus_preset'] : 'below';
			$mt                  = isset( $in['menus_tile'] ) ? (string) $in['menus_tile'] : '';
			$out['menus_tile']   = '' !== $mt && in_array( $out['menus_tile'], array( 'below', 'bottom' ), true ) ? $out['menus_tile'] : '';
			$out['menus_shade']  = isset( $in['menus_shade'] ) && '' === (string) $in['menus_shade'] ? '' : $out['menus_shade'];
			return $out;
		};
		$out = array_merge( $out, $pictures( $in ) );
		$cin = array();
		foreach ( cmm_picture_keys() as $k ) {
			$c = 'cats_' . substr( $k, 6 );
			if ( isset( $in[ $c ] ) ) {
				$cin[ $k ] = $in[ $c ];
			}
		}
		foreach ( $pictures( $cin ) as $k => $v ) {
			$out[ 'cats_' . substr( $k, 6 ) ] = $v;
		}
	}

	/**
	 * Saving the settings: The looks of the menu tabs (tabs_…), the category
	 * buttons (chips_…) and the filter buttons (filt_…).
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_tab_looks( $in, &$out ) {
		// The menus as tabs (tabs_…), the category buttons' own look (chips_…) and the filter buttons' (filt_…), the
		// same kinds: empty numbers and colours stay empty (= as the look, cmm_tab_styles()).
		foreach ( array( 'tabs', 'chips', 'filt' ) as $tp ) {
			$out[$tp . '_style'] = isset( $in[$tp . '_style'] ) && isset( cmm_tab_styles( $tp )[ $in[$tp . '_style'] ] ) ? $in[$tp . '_style'] : 'pill';
			// On each screen; tablet and phone empty: as the larger screen.
			$lists = array(
				$tp . '_align'       => array( 'start', 'center', 'end', 'stretch' ),
				$tp . '_wrap'        => array( 'scroll', 'wrap' ),
				$tp . '_font_weight' => array( '300', '400', '500', '600', '700', '800' ),
				$tp . '_transform'   => array( 'none', 'uppercase', 'capitalize' ),
			);
			$first = array( $tp . '_align' => 'start', $tp . '_wrap' => 'scroll', $tp . '_font_weight' => '', $tp . '_transform' => 'none' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				foreach ( $lists as $k => $ok ) {
					$v                 = isset( $in[ $k ][ $dev ] ) && is_scalar( $in[ $k ][ $dev ] ) ? (string) $in[ $k ][ $dev ] : '';
					$out[ $k ][ $dev ] = in_array( $v, $ok, true ) ? $v : ( 'd' === $dev ? $first[ $k ] : '' );
				}
				$out[$tp . '_gap'][ $dev ]       = self::num_in( isset( $in[$tp . '_gap'][ $dev ] ) ? $in[$tp . '_gap'][ $dev ] : '', 0, 60 );
				$out[$tp . '_font_size'][ $dev ] = self::num_in( isset( $in[$tp . '_font_size'][ $dev ] ) ? $in[$tp . '_font_size'][ $dev ] : '', 10, 40 );
				$out[$tp . '_letter'][ $dev ]    = self::num_in( isset( $in[$tp . '_letter'][ $dev ] ) ? $in[$tp . '_letter'][ $dev ] : '', -2, 10, true );
				$out[$tp . '_line'][ $dev ]      = self::num_in( isset( $in[$tp . '_line'][ $dev ] ) ? $in[$tp . '_line'][ $dev ] : '', 0.8, 3, true );
			}
			self::save_frame( $in, $tp, $out );
			$out[ $tp . '_box' ]        = empty( $in[ $tp . '_box' ] ) ? 0 : 1;
			$out[ $tp . '_font' ]       = isset( $in[ $tp . '_font' ] ) && in_array( $in[ $tp . '_font' ], array( 'main', 'heading' ), true ) ? $in[ $tp . '_font' ] : '';
			$out[$tp . '_border_style'] = isset( $in[$tp . '_border_style'] ) && in_array( $in[$tp . '_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in[$tp . '_border_style'] : '';
			foreach ( array( '', '_hover', '_active' ) as $sfx ) {
				foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
					$out[ $tp . '_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ $tp . '_' . $k . $sfx ] ) ? $in[ $tp . '_' . $k . $sfx ] : '' );
				}
			}
			$out[$tp . '_shadow'] = empty( $in[$tp . '_shadow'] ) ? 0 : 1;
			foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 12 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
				$v                            = isset( $in[ $tp . '_shadow_' . $k ] ) ? $in[ $tp . '_shadow_' . $k ] : '';
				$out[ $tp . '_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
				foreach ( array( 'hover', 'active' ) as $st ) {
					$out[ $tp . '_shadow_' . $k . '_' . $st ] = self::num_in( isset( $in[ $tp . '_shadow_' . $k . '_' . $st ] ) ? $in[ $tp . '_shadow_' . $k . '_' . $st ] : '', $lim[0], $lim[1] );
				}
			}
			$tsc                      = cmm_sanitize_color( isset( $in[$tp . '_shadow_color'] ) ? $in[$tp . '_shadow_color'] : '' );
			$out[$tp . '_shadow_color'] = $tsc ? $tsc : 'rgba(0,0,0,0.1)';
			foreach ( array( 'hover', 'active' ) as $st ) {
				$out[ $tp . '_shadow_mode_' . $st ]  = isset( $in[ $tp . '_shadow_mode_' . $st ] ) && in_array( $in[ $tp . '_shadow_mode_' . $st ], array( 'own', 'none' ), true ) ? $in[ $tp . '_shadow_mode_' . $st ] : '';
				$out[ $tp . '_shadow_color_' . $st ] = cmm_sanitize_color( isset( $in[ $tp . '_shadow_color_' . $st ] ) ? $in[ $tp . '_shadow_color_' . $st ] : '' );
			}
		}
	}

	/**
	 * Saving the settings: Filters and categories: on / off, what the category
	 * buttons do, sticking, buttons or pictures, the looks of a category.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_categories( $in, &$out ) {
		// Filters and categories: on / off, the buttons' looks.
		foreach ( array( 'filter_diets', 'filter_allergens', 'filter_hide_empty', 'filter_clear' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		// The filter buttons: as the category buttons, as the design or their own look.
		$out['allergen_view'] = isset( $in['allergen_view'] ) && 'chips' === $in['allergen_view'] ? 'chips' : 'list';
		// Category buttons: scrolling to the dishes, sticking, the space at the top.
		$out['cat_mode']   = cmm_cat_mode( $in );
		$out['menunav_mode'] = cmm_menu_mode( $in ); // Choosing a menu → Behaviour.
		$out['menunav_sticky'] = empty( $in['menunav_sticky'] ) ? 0 : 1;
		$out['menunav_offset'] = array();
		foreach ( cmm_dev_values( isset( $in['menunav_offset'] ) ? $in['menunav_offset'] : '' ) as $dev => $one ) {
			$out['menunav_offset'][ $dev ] = '' === $one || ! is_numeric( $one ) ? '' : (string) min( 300, absint( $one ) );
		}
		// As buttons or pictures, a grid or one row
		// on each screen ('' on a tablet / phone: as the larger screen), the photo above each category.
		$out['cat_view']    = isset( $in['cat_view'] ) && in_array( $in['cat_view'], array( 'buttons', 'images' ), true ) ? $in['cat_view'] : 'menus';
		foreach ( cmm_dev_bools( isset( $in['catnav_pics'] ) ? $in['catnav_pics'] : 0 ) as $dev => $on ) { // On each screen (one number from before: every screen).
			$out['catnav_pics'][ $dev ] = $on ? 1 : 0;
		}
		// Buttons with a picture: its size and shape.
		// The picture of the buttons with a picture: on each screen; tablet / phone empty: as the larger one.
		$cimg   = cmm_dev_values( isset( $in['cat_chip_img'] ) ? $in['cat_chip_img'] : '' );
		$cshape = cmm_dev_values( isset( $in['cat_chip_shape'] ) ? $in['cat_chip_shape'] : '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['cat_chip_img'][ $dev ]   = is_numeric( $cimg[ $dev ] ) ? max( 20, min( 64, (int) $cimg[ $dev ] ) ) : ( 'd' === $dev ? 32 : '' );
			$out['cat_chip_shape'][ $dev ] = in_array( $cshape[ $dev ], array( 'round', 'rounded' ), true ) ? $cshape[ $dev ] : ( 'd' === $dev ? 'round' : '' );
		}
		// The picture, name, description and block of a category, and the same of a complex menu shown as one.
		$out = array_merge( $out, self::catlook_save( $in ), self::catlook_save( $in, 'fx' ) );
		$out['cat_sticky'] = ! isset( $in['cat_sticky'] ) || ! empty( $in['cat_sticky'] ) ? 1 : 0; // Not there (a backup from before): on, as the whole menu was.
		// The space at the top per screen ('' on a tablet / phone: as the larger screen).
		foreach ( cmm_dev_values( isset( $in['cat_offset'] ) ? $in['cat_offset'] : '' ) as $dev => $one ) {
			$out['cat_offset'][ $dev ] = '' === $one || ! is_numeric( $one ) ? '' : (string) min( 300, absint( $one ) );
		}
	}

	/**
	 * Saving the settings: Basics → Buttons: colours, on each screen the
	 * text, size and frame, a shadow.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_buttons( $in, &$out ) {
		// The buttons (Basics → Buttons): colours, on each screen the text, size and frame, a shadow; empty: as now.
		foreach ( array_keys( cmm_button_kinds() ) as $bp ) {
			foreach ( array( '', '_hover', '_active' ) as $sfx ) {
				foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
					$out[ $bp . '_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ $bp . '_' . $k . $sfx ] ) ? $in[ $bp . '_' . $k . $sfx ] : '' );
				}
			}
			foreach ( cmm_button_dev_props() as $k => $prop ) {
				foreach ( cmm_dev_values( isset( $in[ $bp . '_' . $k ] ) ? $in[ $bp . '_' . $k ] : array() ) as $dev => $one ) {
					if ( is_array( $prop[1] ) ) {
						$out[ $bp . '_' . $k ][ $dev ] = in_array( $one, $prop[1], true ) ? $one : '';
					} else {
						$out[ $bp . '_' . $k ][ $dev ] = is_numeric( $one ) ? (string) max( $prop[1], min( $prop[2], empty( $prop[4] ) ? (int) $one : round( (float) $one, 2 ) ) ) : '';
					}
				}
			}
			$out[ $bp . '_frame' ] = isset( $in[ $bp . '_frame' ] ) && 'custom' === $in[ $bp . '_frame' ] ? 'custom' : '';
			$out[ $bp . '_font' ] = isset( $in[ $bp . '_font' ] ) && in_array( $in[ $bp . '_font' ], array( 'main', 'heading' ), true ) ? $in[ $bp . '_font' ] : '';
			// The frame (as the cart's): the sides px, the space and the corners px or % (at most 50).
			self::save_frame( $in, $bp, $out, array( 'border', 'padding', 'radius' ) );
			$out[ $bp . '_shadow' ] = empty( $in[ $bp . '_shadow' ] ) ? 0 : 1;
			foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 12 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
				$v                                = isset( $in[ $bp . '_shadow_' . $k ] ) ? $in[ $bp . '_shadow_' . $k ] : '';
				$out[ $bp . '_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			}
			$bsc                            = cmm_sanitize_color( isset( $in[ $bp . '_shadow_color' ] ) ? $in[ $bp . '_shadow_color' ] : '' );
			$out[ $bp . '_shadow_color' ] = $bsc ? $bsc : 'rgba(0,0,0,0.15)';
		}
	}

	/**
	 * Saving the settings: The dish cards: the line between the list's
	 * columns, the dots, “Add” and its texts, the card's cart button.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_card_extras( $in, &$out ) {
		// The line between the columns of the list, “Add” on the cards.
		$out['list_divider']       = empty( $in['list_divider'] ) ? 0 : 1;
		$out['list_divider_color'] = cmm_sanitize_color( isset( $in['list_divider_color'] ) ? $in['list_divider_color'] : '' );
		// The dots: not sent (never switched: Default, on in Restaurant menu only, cmm_list_leader()) stay unchosen.
		foreach ( cmm_dev_bools( isset( $in['list_leader'] ) ? $in['list_leader'] : 0 ) as $dev => $on ) {
			$out['list_leader'][ $dev ] = isset( $in['list_leader'] ) ? ( $on ? 1 : 0 ) : '';
		}
		$out['list_leader_color']  = cmm_sanitize_color( isset( $in['list_leader_color'] ) ? $in['list_leader_color'] : '' );
		$out['list_leader_width']  = isset( $in['list_leader_width'] ) && is_numeric( $in['list_leader_width'] ) ? (string) max( 1, min( 4, (int) $in['list_leader_width'] ) ) : '';
		$out['list_leader_pos']    = isset( $in['list_leader_pos'] ) && in_array( $in['list_leader_pos'], array( 'middle', 'top' ), true ) ? $in['list_leader_pos'] : '';
		$out['list_leader_style']  = isset( $in['list_leader_style'] ) && in_array( $in['list_leader_style'], array( 'dashed', 'solid' ), true ) ? $in['list_leader_style'] : '';
		$out['add_view']           = isset( $in['add_view'] ) && 'link' === $in['add_view'] ? 'link' : 'button';
		$out['add_text']           = isset( $in['add_text'] ) ? mb_substr( sanitize_text_field( (string) $in['add_text'] ), 0, 40 ) : '';
		$out['add_added_color']    = cmm_sanitize_color( isset( $in['add_added_color'] ) ? $in['add_added_color'] : '' );
		$out['add_added_text']     = isset( $in['add_added_text'] ) ? mb_substr( sanitize_text_field( (string) $in['add_added_text'] ), 0, 40 ) : '';
		foreach ( array( 'dm_add_text', 'dm_add_added_text' ) as $k ) { // The dish window's own ('' = as the cards).
			$out[ $k ] = isset( $in[ $k ] ) ? mb_substr( sanitize_text_field( (string) $in[ $k ] ), 0, 40 ) : '';
		}
		// The card's “Add” (Content of the cards → Button): − 1 +, a “Cart” button and its icon, as wide as the card.
		$out['card_qty']         = empty( $in['card_qty'] ) ? 0 : 1;
		$out['cart_card_button'] = empty( $in['cart_card_button'] ) ? 0 : 1;
		$out['card_cart_icon']   = empty( $in['card_cart_icon'] ) ? 0 : 1;
		$out['card_btn_full'] = cmm_dev_width_values( isset( $in['card_btn_full'] ) ? $in['card_btn_full'] : '' ); // '' | auto | full on each screen.
	}

	/**
	 * Saving the settings: The cart: its look, how it opens, the order form,
	 * the icon.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_cart( $in, &$out ) {
		// The look of the cart: colours, numbers, lists, its box and shadow (empty: as the design).
		$out['cartv_side'] = isset( $in['cartv_side'] ) && 'left' === $in['cartv_side'] ? 'left' : 'right';
		foreach ( cmm_dev_values( isset( $in['cartv_width'] ) ? $in['cartv_width'] : array() ) as $dev => $one ) {
			$out['cartv_width'][ $dev ] = is_numeric( $one ) ? (string) max( 260, min( 1600, (int) $one ) ) : '';
		}
		foreach ( array( 'bg', 'overlay', 'border_color', 'head_bg', 'title_color', 'name_color', 'price_color', 'total_color', 'foot_bg', 'dline_color', 'tline_color' ) as $k ) {
			$out[ 'cartv_' . $k ] = cmm_sanitize_color( isset( $in[ 'cartv_' . $k ] ) ? $in[ 'cartv_' . $k ] : '' );
		}
		foreach ( array( 'dline_width' => array( 0, 20 ), 'tline_width' => array( 0, 20 ) ) as $k => $lim ) {
			$v                    = isset( $in[ 'cartv_' . $k ] ) ? trim( (string) $in[ 'cartv_' . $k ] ) : '';
			$out[ 'cartv_' . $k ] = is_numeric( $v ) ? (string) max( $lim[0], min( $lim[1], (int) $v ) ) : '';
		}
		// The photo of a dish: its size and corners on each screen.
		foreach ( array( 'img_size' => array( 32, 200 ), 'img_radius' => array( 0, 999 ) ) as $k => $lim ) {
			foreach ( cmm_dev_values( isset( $in[ 'cartv_' . $k ] ) ? $in[ 'cartv_' . $k ] : array() ) as $dev => $one ) {
				$out[ 'cartv_' . $k ][ $dev ] = is_numeric( $one ) ? (string) max( $lim[0], min( $lim[1], (int) $one ) ) : '';
			}
		}
		$out['cartv_title_align']  = isset( $in['cartv_title_align'] ) && 'center' === $in['cartv_title_align'] ? 'center' : '';
		$out['cartv_line_style']   = isset( $in['cartv_line_style'] ) && in_array( $in['cartv_line_style'], array( 'dotted', 'dashed', 'none' ), true ) ? $in['cartv_line_style'] : '';
		$out['cartv_border_style'] = isset( $in['cartv_border_style'] ) && in_array( $in['cartv_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['cartv_border_style'] : '';
		$out['cartv_tline_style']  = isset( $in['cartv_tline_style'] ) && in_array( $in['cartv_tline_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['cartv_tline_style'] : '';
		$out['cartv_total_line']   = isset( $in['cartv_total_line'] ) && 'none' === $in['cartv_total_line'] ? 'none' : '';
		self::save_frame( $in, 'cartv', $out );
		$out['cartv_shadow'] = empty( $in['cartv_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 12 ), 'blur' => array( 0, 100, 40 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                           = isset( $in[ 'cartv_shadow_' . $k ] ) ? $in[ 'cartv_shadow_' . $k ] : '';
			$out[ 'cartv_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$csh                        = cmm_sanitize_color( isset( $in['cartv_shadow_color'] ) ? $in['cartv_shadow_color'] : '' );
		$out['cartv_shadow_color'] = $csh ? $csh : 'rgba(0,0,0,0.25)';
		$out['cart_click']     = isset( $in['cart_click'] ) && in_array( $in['cart_click'], array( 'modal', 'page' ), true ) ? $in['cart_click'] : 'panel';
		$out['cart_float']     = empty( $in['cart_float'] ) ? 0 : 1;
		$out['cart_dm_button'] = empty( $in['cart_dm_button'] ) ? 0 : 1;
		$out['cart_toast']     = empty( $in['cart_toast'] ) ? 0 : 1;
		$out['cart_page_id']   = absint( isset( $in['cart_page_id'] ) ? $in['cart_page_id'] : 0 );
		$form_id                = absint( isset( $in['order_form_id'] ) ? $in['order_form_id'] : 0 );
		$out['order_form_id']    = CMM_WPForms::available() && isset( CMM_WPForms::forms()[ $form_id ] ) ? $form_id : 0;
		$out['order_form_place'] = isset( $in['order_form_place'] ) && 'cart' === $in['order_form_place'] ? 'cart' : 'page';
		foreach ( array_keys( CMM_Cart::parts() ) as $p ) {
			$out[ 'cart_show_' . $p ] = empty( $in[ 'cart_show_' . $p ] ) ? 0 : 1;
		}
		// The photos of the dishes on each screen (Appearance → Cart → Look of the cart → Photo of the dish).
		foreach ( cmm_dev_bools( isset( $in['cart_show_img'] ) ? $in['cart_show_img'] : 1 ) as $dev => $on ) {
			$out['cart_show_img'][ $dev ] = $on ? 1 : 0;
		}
		// The icon on each screen ('' on a tablet / phone: as the larger screen).
		foreach ( array( 'cart_icon_view' => array( CMM_Cart::icon_views(), 'icon' ), 'cart_icon_show' => array( CMM_Cart::icon_shows(), 'count' ) ) as $k => $list ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = isset( $list[0][ $one ] ) ? $one : ( 'd' === $dev ? $list[1] : '' );
			}
		}
		foreach ( cmm_dev_values( isset( $in['cart_icon_size'] ) ? $in['cart_icon_size'] : array() ) as $dev => $one ) {
			$out['cart_icon_size'][ $dev ] = is_numeric( $one ) && (int) $one ? (string) max( 14, min( 64, (int) $one ) ) : ( 'd' === $dev ? '22' : '' );
		}
		$out['cart_icon_text'] = sanitize_text_field( isset( $in['cart_icon_text'] ) ? $in['cart_icon_text'] : '' );
		$img                   = absint( isset( $in['cart_icon_img'] ) ? $in['cart_icon_img'] : 0 );
		$out['cart_icon_img']  = $img && wp_attachment_is_image( $img ) ? $img : 0;
	}

	/**
	 * Saving the settings: The features and required fields (Settings →
	 * General), the icons of the diets and allergens.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_features_icons( $in, &$out ) {
		// Features (Settings → General): on / off.
		foreach ( array_keys( cmm_features() ) as $k ) {
			$out[ 'feat_' . $k ] = empty( $in[ 'feat_' . $k ] ) ? 0 : 1;
		}
		foreach ( cmm_required_keys() as $k ) {
			$out[ 'req_' . $k ] = empty( $in[ 'req_' . $k ] ) ? 0 : 1;
		}
		// Icons: how they show, size, colour; for each diet and allergen built-in / own picture / none.
		$out['icon_show']  = isset( $in['icon_show'] ) && in_array( $in['icon_show'], array( 'both', 'icon', 'text' ), true ) ? $in['icon_show'] : 'both';
		$out['icon_cards'] = isset( $in['icon_cards'] ) && in_array( $in['icon_cards'], array( 'both', 'icon', 'text' ), true ) ? $in['icon_cards'] : 'text';
		foreach ( cmm_dev_values( isset( $in['icon_size'] ) ? $in['icon_size'] : '' ) as $dev => $one ) { // Each screen; a tablet / phone empty: the larger screen's.
			$out['icon_size'][ $dev ] = is_numeric( $one ) ? (string) max( 10, min( 48, (int) $one ) ) : ( 'd' === $dev ? '18' : '' );
		}
		$out['icon_color'] = cmm_sanitize_color( isset( $in['icon_color'] ) ? $in['icon_color'] : '' );
		$out['icon_mode']  = array();
		$out['icon_img']   = array();
		foreach ( array_keys( cmm_diets() + cmm_allergens() ) as $k ) {
			$mode = isset( $in['icon_mode'][ $k ] ) ? (string) $in['icon_mode'][ $k ] : '';
			if ( in_array( $mode, array( 'own', 'none' ), true ) ) {
				$out['icon_mode'][ $k ] = $mode;
			}
			$img = isset( $in['icon_img'][ $k ] ) ? absint( $in['icon_img'][ $k ] ) : 0;
			if ( $img && wp_attachment_is_image( $img ) ) {
				$out['icon_img'][ $k ] = $img;
			}
		}
	}

	/**
	 * Saving the settings: The search: its field, frame, shadow, font, button
	 * and where it searches.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_search( $in, &$out ) {
		self::save_frame( $in, 'search', $out );
		$out['search_show']  = empty( $in['search_show'] ) ? 0 : 1;
		// The field's shadow: on / off, its numbers and colour; focus: as normal, own (empty numbers: normal's) or none.
		$out['search_shadow'] = empty( $in['search_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 2 ), 'blur' => array( 0, 100, 5 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v = isset( $in[ 'search_shadow_' . $k ] ) ? $in[ 'search_shadow_' . $k ] : '';
			$out[ 'search_shadow_' . $k ]            = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			$out[ 'search_shadow_' . $k . '_focus' ] = self::num_in( isset( $in[ 'search_shadow_' . $k . '_focus' ] ) ? $in[ 'search_shadow_' . $k . '_focus' ] : '', $lim[0], $lim[1] );
		}
		$ssc                              = cmm_sanitize_color( isset( $in['search_shadow_color'] ) ? $in['search_shadow_color'] : '' );
		$out['search_shadow_color']       = $ssc ? $ssc : 'rgba(0,0,0,0.1)';
		$out['search_shadow_mode_focus']  = isset( $in['search_shadow_mode_focus'] ) && in_array( $in['search_shadow_mode_focus'], array( 'own', 'none' ), true ) ? $in['search_shadow_mode_focus'] : '';
		$out['search_shadow_color_focus'] = cmm_sanitize_color( isset( $in['search_shadow_color_focus'] ) ? $in['search_shadow_color_focus'] : '' );
		$out['search_box']   = empty( $in['search_box'] ) ? 0 : 1;
		$fs                  = cmm_dev_values( isset( $in['search_font_size'] ) ? $in['search_font_size'] : '' );
		foreach ( $fs as $dev => $v ) { // The text in the field, px (10–40) or ''.
			$out['search_font_size'][ $dev ] = is_numeric( $v ) ? max( 10, min( 40, (int) $v ) ) : '';
		}
		$out['search_font'] = isset( $in['search_font'] ) && in_array( $in['search_font'], array( 'main', 'heading' ), true ) ? $in['search_font'] : '';
		foreach ( cmm_dev_values( isset( $in['search_font_weight'] ) ? $in['search_font_weight'] : '' ) as $dev => $v ) { // 300–800 or '' (as now).
			$out['search_font_weight'][ $dev ] = in_array( (string) $v, array( '300', '400', '500', '600', '700', '800' ), true ) ? (string) $v : '';
		}
		$out['search_in']    = array_values( array_unique( array_merge( array( 'name' ), array_intersect( array_map( 'strval', array_filter( (array) ( isset( $in['search_in'] ) ? $in['search_in'] : array() ), 'is_scalar' ) ), array_keys( cmm_search_fields() ) ) ) ) );
		$out['search_scope'] = isset( $in['search_scope'] ) && 'menu' === $in['search_scope'] ? 'menu' : 'all';
		$out['search_place'] = isset( $in['search_place'] ) && in_array( $in['search_place'], array( 'top', 'below', 'filters', 'dishes' ), true ) ? $in['search_place'] : 'top';
		$out['search_clear'] = empty( $in['search_clear'] ) ? 0 : 1;
		$out['search_count'] = empty( $in['search_count'] ) ? 0 : 1;
		$out['search_border_style'] = isset( $in['search_border_style'] ) && in_array( $in['search_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['search_border_style'] : '';
		foreach ( array( '', '_focus' ) as $sfx ) {
			foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
				$out[ 'search_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ 'search_' . $k . $sfx ] ) ? $in[ 'search_' . $k . $sfx ] : '' );
			}
		}
		$out['search_button']    = array_map( 'intval', cmm_search_btn_devs( $in ) ); // On each screen.
		$out['search_btn_view']  = isset( $in['search_btn_view'] ) && in_array( $in['search_btn_view'], array( 'icon', 'text', 'both' ), true ) ? $in['search_btn_view'] : 'icon';
		$out['search_btn_place'] = isset( $in['search_btn_place'] ) && 'outside' === $in['search_btn_place'] ? 'outside' : 'inside';
	}

	/**
	 * Saving the settings: The dish cards: the view, grid and list, the card's
	 * box, colours and shadow.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_dish_cards( $in, &$out ) {
		// Dish cards: the view, grid and list, the card's box, colours, shadow (empty: as now).
		$out['default_layout'] = isset( $in['default_layout'] ) && in_array( $in['default_layout'], array( 'list', 'grid', 'compact' ), true ) ? $in['default_layout'] : 'list';
		if ( 'compact' === $out['default_layout'] && isset( $in['list_style'] ) ) {
			$out['default_layout'] = 'list'; // From before: now a list with lines.
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$v                         = isset( $in['grid_cols'][ $dev ] ) && is_scalar( $in['grid_cols'][ $dev ] ) ? (string) $in['grid_cols'][ $dev ] : '';
			$out['grid_cols'][ $dev ] = in_array( $v, array( 'auto', '1', '2', '3', '4', '5', '6' ), true ) && ( 'd' !== $dev || 'auto' !== $v ) ? $v : ''; // The computer's Auto: Default.
			$out['grid_gap'][ $dev ]  = self::num_in( isset( $in['grid_gap'][ $dev ] ) ? $in['grid_gap'][ $dev ] : '', 0, 60 );
			$out['list_img'][ $dev ]  = self::num_in( isset( $in['list_img'][ $dev ] ) ? $in['list_img'][ $dev ] : '', 40, 300 );
			$out['dish_img_radius'][ $dev ] = self::num_in( isset( $in['dish_img_radius'][ $dev ] ) ? $in['dish_img_radius'][ $dev ] : '', 0, 200 );
			$out['list_gap'][ $dev ]  = self::num_in( isset( $in['list_gap'][ $dev ] ) ? $in['list_gap'][ $dev ] : '', 0, 60 );
		}
		// The pictures' proportions: the two numbers on each screen (a screen with one of them only: empty).
		foreach ( cmm_dev_pairs( isset( $in['grid_ratio_w'] ) ? $in['grid_ratio_w'] : '', isset( $in['grid_ratio_h'] ) ? $in['grid_ratio_h'] : '' ) as $dev => $pair ) {
			$out['grid_ratio_w'][ $dev ] = (string) $pair[0];
			$out['grid_ratio_h'][ $dev ] = (string) $pair[1];
		}
		$out['grid_price']   = isset( $in['grid_price'] ) && 'image' === $in['grid_price'] ? 'image' : 'name';
		$out['grid_style']   = isset( $in['grid_style'] ) && isset( cmm_grid_styles()[ $in['grid_style'] ] ) ? $in['grid_style'] : 'classic';
		$out['dish_preset']  = isset( $in['dish_preset'] ) && isset( cmm_dish_presets()[ $in['dish_preset'] ] ) ? $in['dish_preset'] : 'classic';
		$out['grid_text']    = isset( $in['grid_text'] ) && in_array( $in['grid_text'], array( 'below', 'photo' ), true ) ? $in['grid_text'] : ''; // '' = Default.
		// The overlay on the photo: gradient | flat | none ('' = Default); the colours of the whole photo (a colour; '' = black 40 %, hover 50 %).
		$out['grid_shade']   = isset( $in['grid_shade'] ) && in_array( $in['grid_shade'], array( 'gradient', 'flat', 'none' ), true ) ? $in['grid_shade'] : '';
		foreach ( array( '', '_hover' ) as $sfx ) {
			$out[ 'grid_overlay' . $sfx ] = cmm_overlay_color( isset( $in[ 'grid_overlay' . $sfx ] ) ? $in[ 'grid_overlay' . $sfx ] : '' );
		}
		$out['grid_plus']    = empty( $in['grid_plus'] ) ? 0 : 1;
		$out['grid_lift']    = empty( $in['grid_lift'] ) ? 0 : 1;
		$out['list_style']   = isset( $in['list_style'] ) && isset( cmm_list_styles()[ $in['list_style'] ] ) ? $in['list_style'] : 'cards';
		$out['list_plus']    = empty( $in['list_plus'] ) ? 0 : 1;
		$out['list_lift']    = empty( $in['list_lift'] ) ? 0 : 1;
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$v                         = isset( $in['list_cols'][ $dev ] ) && is_scalar( $in['list_cols'][ $dev ] ) ? (string) $in['list_cols'][ $dev ] : '';
			$out['list_cols'][ $dev ] = in_array( $v, array( '1', '2', '3' ), true ) ? $v : '';
		}
		// '' = Default: the list preset's.
		$out['list_img_pos'] = isset( $in['list_img_pos'] ) && in_array( $in['list_img_pos'], array( 'left', 'right' ), true ) ? $in['list_img_pos'] : '';
		$out['list_price']   = isset( $in['list_price'] ) && in_array( $in['list_price'], array( 'right', 'name' ), true ) ? $in['list_price'] : '';
		self::save_frame( $in, 'dish', $out );
		$out['dish_box']          = empty( $in['dish_box'] ) ? 0 : 1;
		$out['fx_box']            = empty( $in['fx_box'] ) ? 0 : 1; // The complex menu's box switch.
		$out['dish_border_style'] = isset( $in['dish_border_style'] ) && in_array( $in['dish_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['dish_border_style'] : '';
		foreach ( array( 'bg', 'bcolor', 'bg_hover', 'bcolor_hover' ) as $k ) {
			$out[ 'dish_' . $k ] = cmm_sanitize_color( isset( $in[ 'dish_' . $k ] ) ? $in[ 'dish_' . $k ] : '' );
		}
		$out['dish_shadow'] = empty( $in['dish_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 14 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                          = isset( $in[ 'dish_shadow_' . $k ] ) ? $in[ 'dish_shadow_' . $k ] : '';
			$out[ 'dish_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
			$out[ 'dish_shadow_' . $k . '_hover' ] = self::num_in( isset( $in[ 'dish_shadow_' . $k . '_hover' ] ) ? $in[ 'dish_shadow_' . $k . '_hover' ] : '', $lim[0], $lim[1] );
			$out[ 'dish_shadow_' . $k . '_active' ] = '';
		}
		$dsc                       = cmm_sanitize_color( isset( $in['dish_shadow_color'] ) ? $in['dish_shadow_color'] : '' );
		$out['dish_shadow_color']  = $dsc ? $dsc : 'rgba(0,0,0,0.08)';
		$out['dish_shadow_mode_hover']  = isset( $in['dish_shadow_mode_hover'] ) && in_array( $in['dish_shadow_mode_hover'], array( 'own', 'none' ), true ) ? $in['dish_shadow_mode_hover'] : '';
		$out['dish_shadow_color_hover'] = cmm_sanitize_color( isset( $in['dish_shadow_color_hover'] ) ? $in['dish_shadow_color_hover'] : '' );
		$out['dish_shadow_mode_active']  = '';
		$out['dish_shadow_color_active'] = '';
	}

	/**
	 * Saving the settings: Complex menus: the photos of their dishes, price
	 * and ordering, the box.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_complex( $in, &$out ) {
		// Complex menus.
		// The photos of its dishes (each empty: the dish cards').
		$out['fx_img_pos'] = isset( $in['fx_img_pos'] ) && in_array( $in['fx_img_pos'], array( 'left', 'right' ), true ) ? $in['fx_img_pos'] : '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['fx_img'][ $dev ]        = self::num_in( isset( $in['fx_img'][ $dev ] ) ? $in['fx_img'][ $dev ] : '', 40, 300 );
			$out['fx_img_radius'][ $dev ] = self::num_in( isset( $in['fx_img_radius'][ $dev ] ) ? $in['fx_img_radius'][ $dev ] : '', 0, 200 );
		}
		foreach ( cmm_dev_pairs( isset( $in['fx_ratio_w'] ) ? $in['fx_ratio_w'] : '', isset( $in['fx_ratio_h'] ) ? $in['fx_ratio_h'] : '' ) as $dev => $pair ) {
			$out['fx_ratio_w'][ $dev ] = (string) $pair[0];
			$out['fx_ratio_h'][ $dev ] = (string) $pair[1];
		}
		// Price and ordering: the place, the alignment and the button's width on each screen (an empty tablet / phone: as the
		// larger screen; “default” / “auto” there: Default). One value from before: the computer's.
		foreach ( cmm_dev_values( isset( $in['fx_align'] ) ? $in['fx_align'] : '' ) as $dev => $one ) {
			$out['fx_align'][ $dev ] = in_array( $one, 'd' === $dev ? array( 'left', 'center', 'right' ) : array( 'default', 'left', 'center', 'right' ), true ) ? $one : '';
		}
		foreach ( cmm_dev_values( isset( $in['fx_place'] ) ? $in['fx_place'] : '' ) as $dev => $one ) {
			$out['fx_place'][ $dev ] = in_array( $one, array( 'top', 'bottom', 'sticky' ), true ) ? $one : ( 'd' === $dev ? 'bottom' : '' );
		}
		$out['fx_btn_text']  = mb_substr( sanitize_text_field( isset( $in['fx_btn_text'] ) ? $in['fx_btn_text'] : '' ), 0, 40 );
		$out['fx_btn_width'] = cmm_dev_width_values( isset( $in['fx_btn_width'] ) ? $in['fx_btn_width'] : '' );
		$out['fx_pick_text']    = mb_substr( sanitize_text_field( isset( $in['fx_pick_text'] ) ? $in['fx_pick_text'] : '' ), 0, 40 );
		$out['fx_pick_on_text'] = mb_substr( sanitize_text_field( isset( $in['fx_pick_on_text'] ) ? $in['fx_pick_on_text'] : '' ), 0, 40 );
		$out['fx_pick_plus']    = empty( $in['fx_pick_plus'] ) ? 0 : 1;
		$out['fx_pick_style']   = isset( $in['fx_pick_style'] ) && in_array( $in['fx_pick_style'], array( 'primary', 'secondary' ), true ) ? $in['fx_pick_style'] : '';
		$out['fx_pick_full']    = cmm_dev_width_values( isset( $in['fx_pick_full'] ) ? $in['fx_pick_full'] : '' ); // As “Add the menu”: '' | auto | full.
		$out['fx_desc_lines']  = isset( $in['fx_desc_lines'] ) && in_array( (string) $in['fx_desc_lines'], array( '0', '2', '3', '4', '5', '6' ), true ) ? (string) $in['fx_desc_lines'] : '';
		$out['fx_icon_cards']  = isset( $in['fx_icon_cards'] ) && in_array( $in['fx_icon_cards'], array( 'text', 'both', 'icon' ), true ) ? $in['fx_icon_cards'] : '';
		$out['fx_btn_style'] = isset( $in['fx_btn_style'] ) && 'outline' === $in['fx_btn_style'] ? 'outline' : '';
		foreach ( array( 'fx_show_images', 'fx_show_desc', 'fx_show_ingr', 'fx_show_allergens', 'fx_show_diets', 'fx_show_min', 'fx_persons', 'fx_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'bg', 'bcolor' ) as $k ) {
			$out[ 'fx_' . $k ] = cmm_sanitize_color( isset( $in[ 'fx_' . $k ] ) ? $in[ 'fx_' . $k ] : '' );
		}
		$out['fx_border_style'] = isset( $in['fx_border_style'] ) && in_array( $in['fx_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['fx_border_style'] : '';
		self::save_frame( $in, 'fx', $out );
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 24 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                        = isset( $in[ 'fx_shadow_' . $k ] ) ? $in[ 'fx_shadow_' . $k ] : '';
			$out[ 'fx_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$fxc                     = cmm_sanitize_color( isset( $in['fx_shadow_color'] ) ? $in['fx_shadow_color'] : '' );
		$out['fx_shadow_color'] = $fxc ? $fxc : 'rgba(0,0,0,0.1)';
	}

	/**
	 * Saving the settings: The dish window: layout, photo, width, texts,
	 * buttons, the dots, colours, box and shadow.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_dish_window( $in, &$out ) {
		// The dish window.
		$out['dm_layout'] = isset( $in['dm_layout'] ) && isset( cmm_dm_layouts()[ $in['dm_layout'] ] ) ? $in['dm_layout'] : 'classic';
		$out['dm_phone']  = isset( $in['dm_phone'] ) && in_array( $in['dm_phone'], array( 'center', 'full' ), true ) ? $in['dm_phone'] : 'sheet';
		// The photo shown on each screen (one value from before: every screen).
		foreach ( cmm_dev_bools( isset( $in['dm_show_images'] ) ? $in['dm_show_images'] : 1 ) as $dev => $on ) {
			$out['dm_show_images'][ $dev ] = $on ? 1 : 0;
		}
		// Width and the photo's proportions, each screen (one value from before: the computer's).
		$dmw = cmm_dev_values( isset( $in['dm_width'] ) ? $in['dm_width'] : '' );
		$rw  = cmm_dev_values( isset( $in['dm_ratio_w'] ) ? $in['dm_ratio_w'] : '' );
		$rh  = cmm_dev_values( isset( $in['dm_ratio_h'] ) ? $in['dm_ratio_h'] : '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$out['dm_width'][ $dev ] = (string) self::num_in( $dmw[ $dev ], 280, 1600 );
			// The photo's proportions: both numbers (1–50) or neither (empty: the larger screen's; the computer: 4 : 3).
			$ok                         = absint( $rw[ $dev ] ) > 0 && absint( $rh[ $dev ] ) > 0;
			$out['dm_ratio_w'][ $dev ] = $ok ? (string) min( 50, absint( $rw[ $dev ] ) ) : '';
			$out['dm_ratio_h'][ $dev ] = $ok ? (string) min( 50, absint( $rh[ $dev ] ) ) : '';
		}
		$out['dm_blur']   = self::num_in( isset( $in['dm_blur'] ) ? $in['dm_blur'] : '', 0, 20 );
		$out['dm_close_size'] = self::num_in( isset( $in['dm_close_size'] ) ? $in['dm_close_size'] : '', 24, 64 );
		foreach ( array( 'dm_show_prices', 'dm_show_desc', 'dm_show_ingr', 'dm_show_allergens', 'dm_show_diets', 'dm_show_add', 'dm_qty', 'dm_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		// The texts of the window (Content of the window → Name, Price, Text): each screen, the font, the colours.
		foreach ( cmm_dm_text_props() as $k => $p ) {
			foreach ( cmm_dev_values( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' ) as $dev => $one ) {
				$out[ 'dm_' . $k ][ $dev ] = cmm_dm_text_value( $p, $one, true );
			}
		}
		$out['dm_cart_icon'] = empty( $in['dm_cart_icon'] ) ? 0 : 1;
		// The buttons as wide as the window, each screen.
		$out['dm_btn_full'] = cmm_dev_width_values( isset( $in['dm_btn_full'] ) ? $in['dm_btn_full'] : '' ); // '' | auto | full on each screen.
		// The dots between the name and the price: each screen, their look.
		foreach ( cmm_dev_bools( isset( $in['dm_leader'] ) ? $in['dm_leader'] : 0 ) as $dev => $on ) {
			$out['dm_leader'][ $dev ] = $on ? 1 : 0;
		}
		$out['dm_leader_style'] = isset( $in['dm_leader_style'] ) && in_array( $in['dm_leader_style'], array( 'dashed', 'solid' ), true ) ? $in['dm_leader_style'] : '';
		$out['dm_leader_width'] = isset( $in['dm_leader_width'] ) && is_numeric( $in['dm_leader_width'] ) ? (string) max( 1, min( 4, (int) $in['dm_leader_width'] ) ) : '';
		$out['dm_leader_color'] = cmm_sanitize_color( isset( $in['dm_leader_color'] ) ? $in['dm_leader_color'] : '' );
		$out['dm_leader_pos']   = isset( $in['dm_leader_pos'] ) && in_array( $in['dm_leader_pos'], array( 'middle', 'top' ), true ) ? $in['dm_leader_pos'] : '';
		foreach ( array( 'dm_name_font', 'dm_price_font', 'dm_text_font' ) as $k ) {
			$out[ $k ] = isset( $in[ $k ] ) && in_array( $in[ $k ], array( 'main', 'heading' ), true ) ? $in[ $k ] : '';
		}
		foreach ( array( 'name_color', 'price_color', 'text_color' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		foreach ( array( 'bg', 'bcolor', 'overlay', 'close_bg', 'close_color' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		$out['dm_box']          = empty( $in['dm_box'] ) ? 0 : 1;
		$out['dm_border_style'] = isset( $in['dm_border_style'] ) && in_array( $in['dm_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['dm_border_style'] : '';
		self::save_frame( $in, 'dm', $out );
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 12 ), 'blur' => array( 0, 100, 40 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                        = isset( $in[ 'dm_shadow_' . $k ] ) ? $in[ 'dm_shadow_' . $k ] : '';
			$out[ 'dm_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$dmc                     = cmm_sanitize_color( isset( $in['dm_shadow_color'] ) ? $in['dm_shadow_color'] : '' );
		$out['dm_shadow_color'] = $dmc ? $dmc : 'rgba(0,0,0,0.3)';
	}

	/**
	 * Saving the settings: The head of a menu (Appearance → Menu): its name,
	 * description, photo and block.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_menu_head( $in, &$out ) {
		// The menu's name and description (Appearance → Menu): each screen; widths, places, colours (their fonts: type_menutitle_… / type_menudesc_…).
		foreach ( array( 'menutitle_show', 'menudesc_show' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = in_array( $one, array( '0', '1' ), true ) ? $one : ( 'd' === $dev ? '1' : '' );
			}
		}
		foreach ( array( 'menutitle_align', 'menudesc_text' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
			}
		}
		// The photo of the menu: each screen shown (off by default), width, place, proportions, corners, the space under it.
		foreach ( cmm_dev_bools( isset( $in['menuimg_show'] ) ? $in['menuimg_show'] : 0 ) as $dev => $on ) {
			$out['menuimg_show'][ $dev ] = $on ? 1 : 0;
		}
		$out['menuimg_width_unit'] = isset( $in['menuimg_width_unit'] ) && '%' === $in['menuimg_width_unit'] ? '%' : 'px';
		$riw = cmm_dev_values( isset( $in['menuimg_ratio_w'] ) ? $in['menuimg_ratio_w'] : '' );
		$rih = cmm_dev_values( isset( $in['menuimg_ratio_h'] ) ? $in['menuimg_ratio_h'] : '' );
		foreach ( cmm_dev_values( isset( $in['menuimg_width'] ) ? $in['menuimg_width'] : array() ) as $dev => $one ) {
			$out['menuimg_width'][ $dev ]   = is_numeric( $one ) && (int) $one > 0 ? (string) min( '%' === $out['menuimg_width_unit'] ? 100 : 3000, (int) $one ) : '';
			$ok                               = absint( $riw[ $dev ] ) > 0 && absint( $rih[ $dev ] ) > 0;
			$out['menuimg_ratio_w'][ $dev ] = $ok ? (string) min( 50, absint( $riw[ $dev ] ) ) : '';
			$out['menuimg_ratio_h'][ $dev ] = $ok ? (string) min( 50, absint( $rih[ $dev ] ) ) : '';
		}
		foreach ( cmm_dev_values( isset( $in['menuimg_align'] ) ? $in['menuimg_align'] : array() ) as $dev => $one ) {
			$out['menuimg_align'][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
		}
		// Style of the photo: the switch ('' = not chosen yet, e.g. a backup from before: on when set), each box on each screen.
		$out['menuimg_box'] = isset( $in['menuimg_box'] ) && '' !== (string) $in['menuimg_box'] ? ( empty( $in['menuimg_box'] ) ? 0 : 1 ) : '';
		self::save_frame( $in, 'menuimg', $out );
		$out['menuimg_shadow'] = empty( $in['menuimg_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 16 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v = isset( $in[ 'menuimg_shadow_' . $k ] ) ? $in[ 'menuimg_shadow_' . $k ] : '';
			$out[ 'menuimg_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$misc                     = cmm_sanitize_color( isset( $in['menuimg_shadow_color'] ) ? $in['menuimg_shadow_color'] : '' );
		$out['menuimg_shadow_color'] = $misc ? $misc : 'rgba(0,0,0,0.15)';
		$out['menuimg_bs'] = isset( $in['menuimg_bs'] ) && in_array( $in['menuimg_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $in['menuimg_bs'] : '';
		$out['menuimg_bc'] = cmm_sanitize_color( isset( $in['menuimg_bc'] ) ? $in['menuimg_bc'] : '' );
		$out = array_merge( $out, self::menubox_save( $in ) );
		foreach ( array( 'menutitle_space', 'menudesc_space' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 200, (int) $one ) ) : '';
			}
		}
		$out['menutitle_color'] = cmm_sanitize_color( isset( $in['menutitle_color'] ) ? $in['menutitle_color'] : '' );
		$out = array_merge( $out, self::ornament_save( $in, 'menutitle' ) ); // Its ornament.
		$out['menudesc_color']  = cmm_sanitize_color( isset( $in['menudesc_color'] ) ? $in['menudesc_color'] : '' );
	}

	/**
	 * Saving the settings: The design and the languages.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_design_lang( $in, &$out ) {
		$design        = isset( $in['design'] ) ? (string) $in['design'] : '';
		$out['design'] = isset( cmm_designs()[ $design ] ) ? $design : 'classic';
		$languages     = CMM_I18n::languages();
		foreach ( array( 'lang_admin', 'lang_site' ) as $k ) {
			$v         = isset( $in[ $k ] ) ? (string) $in[ $k ] : '';
			$out[ $k ] = isset( $languages[ $v ] ) ? $v : '';
		}
	}
}
