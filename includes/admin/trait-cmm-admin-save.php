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
		self::save_tab_icon( $in, $out );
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
	 * A sent value that must be one of a list, else the default.
	 *
	 * @param array  $in      Sent settings.
	 * @param string $k       Key.
	 * @param array  $list    The values allowed.
	 * @param string $default Else.
	 * @return string
	 */
	protected static function one_of( $in, $k, $list, $default = '' ) {
		return isset( $in[ $k ] ) && in_array( $in[ $k ], $list, true ) ? $in[ $k ] : $default;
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
					$out[ $key ][ $dev ] = cmm_type_value( $prop, $one, $el );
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
		$out['menus_box'] = ''; // The menu pictures: no switch (cmm_menus_box_on()).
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
		$out['cats_box'] = ''; // The category pictures: no switch either.
	}

	/**
	 * Saving the settings: the icon of the menu tabs (tabicon…; Style of the menu choice tabs → Icon).
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Clean settings (changed).
	 */
	protected static function save_tab_icon( $in, &$out ) {
		// The menu tabs (tabicon…, menunav_…), the category tabs' own look (chipicon…, catnav_…): the same settings.
		foreach ( array( array( 'tabicon', 'tabimg_kind', 'menunav_' ), array( 'chipicon', 'chipimg_kind', 'catnav_' ) ) as $one ) {
			list( $ic, $kind, $pic ) = $one;
			// The icon chosen, if it is in the set: its path kept (the website does not read the set).
			$key                 = isset( $in[ $ic ] ) && is_string( $in[ $ic ] ) ? trim( $in[ $ic ] ) : '';
			$svg                 = '' !== $key ? cmm_fa_icon( $key ) : null;
			$out[ $ic ]          = $svg ? $key : '';
			$out[ $ic . '_svg' ] = $svg ? $svg : array();
			// The kind (Image: the picture or the icon), and the picture's own place, corners, padding, background.
			$out[ $kind ] = isset( $in[ $kind ] ) && 'icon' === $in[ $kind ] ? 'icon' : 'photo';
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$pos                           = isset( $in[ $pic . 'pos' ][ $dev ] ) && is_scalar( $in[ $pic . 'pos' ][ $dev ] ) ? (string) $in[ $pic . 'pos' ][ $dev ] : '';
				$out[ $pic . 'pos' ][ $dev ]    = in_array( $pos, array( 'left', 'right' ), true ) ? $pos : ( 'd' === $dev ? 'left' : '' );
				$out[ $pic . 'radius' ][ $dev ] = self::num_in( isset( $in[ $pic . 'radius' ][ $dev ] ) ? $in[ $pic . 'radius' ][ $dev ] : '', 0, 100 );
				$out[ $pic . 'pad' ][ $dev ]    = self::num_in( isset( $in[ $pic . 'pad' ][ $dev ] ) ? $in[ $pic . 'pad' ][ $dev ] : '', 0, 40 );
			}
			foreach ( array( '', '_hover', '_active' ) as $sfx ) {
				$out[ $pic . 'bg' . $sfx ] = cmm_sanitize_color( isset( $in[ $pic . 'bg' . $sfx ] ) ? $in[ $pic . 'bg' . $sfx ] : '' );
			}
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$pos                              = isset( $in[ $ic . '_pos' ][ $dev ] ) && is_scalar( $in[ $ic . '_pos' ][ $dev ] ) ? (string) $in[ $ic . '_pos' ][ $dev ] : '';
				$out[ $ic . '_pos' ][ $dev ]      = in_array( $pos, array( 'left', 'right' ), true ) ? $pos : ( 'd' === $dev ? 'left' : '' );
				$out[ $ic . '_size' ][ $dev ]     = self::num_in( isset( $in[ $ic . '_size' ][ $dev ] ) ? $in[ $ic . '_size' ][ $dev ] : '', 8, 64 );
				$out[ $ic . '_radius' ][ $dev ]   = self::num_in( isset( $in[ $ic . '_radius' ][ $dev ] ) ? $in[ $ic . '_radius' ][ $dev ] : '', 0, 100 );
				$out[ $ic . '_pad' ][ $dev ]      = self::num_in( isset( $in[ $ic . '_pad' ][ $dev ] ) ? $in[ $ic . '_pad' ][ $dev ] : '', 0, 40 );
			}
			foreach ( array( 'color', 'bg' ) as $k ) {
				foreach ( array( '', '_hover', '_active' ) as $sfx ) {
					$out[ $ic . '_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ $ic . '_' . $k . $sfx ] ) ? $in[ $ic . '_' . $k . $sfx ] : '' );
				}
			}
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
			$out[ $tp . '_box' ]        = ''; // The menu and category tabs, the filter buttons: no switch (cmm_tabs_box_on()).
			$out[ $tp . '_font' ]       = self::one_of( $in, $tp . '_font', array( 'main', 'heading' ) );
			$out[$tp . '_border_style'] = self::one_of( $in, $tp . '_border_style', array( 'dashed', 'dotted', 'double' ) );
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
				$out[ $tp . '_shadow_mode_' . $st ]  = self::one_of( $in, $tp . '_shadow_mode_' . $st, array( 'own', 'none' ) );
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
		// Where the page stops after a click that scrolls, for the menus and the categories.
		foreach ( array( 'menunav_gap', 'cat_gap' ) as $k ) {
			$out[ $k ] = array();
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : '' ) as $dev => $one ) {
				$out[ $k ][ $dev ] = '' === $one || ! is_numeric( $one ) ? '' : (string) min( 300, absint( $one ) );
			}
		}
		// As buttons or pictures, a grid or one row
		// on each screen ('' on a tablet / phone: as the larger screen), the photo above each category.
		$out['cat_view']    = self::one_of( $in, 'cat_view', array( 'buttons', 'images' ), 'menus' );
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
			$out[ $bp . '_frame' ] = 'custom'; // No choice Default / Custom any more: the frame set is used.
			// Image: the icon by the text (as the menu tabs' Image → Icon), if it is in the set.
			$key                       = isset( $in[ $bp . '_icon' ] ) && is_string( $in[ $bp . '_icon' ] ) ? trim( $in[ $bp . '_icon' ] ) : '';
			$svg                       = '' !== $key ? cmm_fa_icon( $key ) : null;
			$out[ $bp . '_icon' ]      = $svg ? $key : '';
			$out[ $bp . '_icon_svg' ]  = $svg ? $svg : array();
			$out[ $bp . '_icon_kind' ] = isset( $in[ $bp . '_icon_kind' ] ) && 'image' === $in[ $bp . '_icon_kind' ] ? 'image' : 'icon';
			$pic                       = absint( isset( $in[ $bp . '_icon_img' ] ) ? $in[ $bp . '_icon_img' ] : 0 );
			$out[ $bp . '_icon_img' ]  = $pic && wp_attachment_is_image( $pic ) ? $pic : 0;
			foreach ( cmm_dev_values( isset( $in[ $bp . '_icon_on' ] ) ? $in[ $bp . '_icon_on' ] : array() ) as $dev => $one ) {
				$out[ $bp . '_icon_on' ][ $dev ] = '' === (string) $one ? ( 'd' === $dev ? 0 : '' ) : ( empty( $one ) ? 0 : 1 );
			}
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$pos                                = isset( $in[ $bp . '_icon_pos' ][ $dev ] ) && is_scalar( $in[ $bp . '_icon_pos' ][ $dev ] ) ? (string) $in[ $bp . '_icon_pos' ][ $dev ] : '';
				$out[ $bp . '_icon_pos' ][ $dev ]    = in_array( $pos, array( 'left', 'right' ), true ) ? $pos : ( 'd' === $dev ? 'left' : '' );
				$out[ $bp . '_icon_size' ][ $dev ]   = self::num_in( isset( $in[ $bp . '_icon_size' ][ $dev ] ) ? $in[ $bp . '_icon_size' ][ $dev ] : '', 8, 64 );
				$out[ $bp . '_icon_radius' ][ $dev ] = self::num_in( isset( $in[ $bp . '_icon_radius' ][ $dev ] ) ? $in[ $bp . '_icon_radius' ][ $dev ] : '', 0, 100 );
				$out[ $bp . '_icon_pad' ][ $dev ]    = self::num_in( isset( $in[ $bp . '_icon_pad' ][ $dev ] ) ? $in[ $bp . '_icon_pad' ][ $dev ] : '', 0, 40 );
			}
			foreach ( array( 'color', 'bg' ) as $k ) {
				foreach ( array( '', '_hover', '_active' ) as $sfx ) {
					$out[ $bp . '_icon_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ $bp . '_icon_' . $k . $sfx ] ) ? $in[ $bp . '_icon_' . $k . $sfx ] : '' );
				}
			}
			$out[ $bp . '_font' ] = self::one_of( $in, $bp . '_font', array( 'main', 'heading' ) );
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
		$out['list_leader_pos']    = self::one_of( $in, 'list_leader_pos', array( 'middle', 'top' ) );
		$out['list_leader_style']  = self::one_of( $in, 'list_leader_style', array( 'dashed', 'solid' ) );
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
		$out['icon_show']  = self::one_of( $in, 'icon_show', array( 'both', 'icon', 'text' ), 'both' );
		$out['icon_cards'] = self::one_of( $in, 'icon_cards', array( 'both', 'icon', 'text' ), 'text' );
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
		$out['search_shadow_mode_focus']  = self::one_of( $in, 'search_shadow_mode_focus', array( 'own', 'none' ) );
		$out['search_shadow_color_focus'] = cmm_sanitize_color( isset( $in['search_shadow_color_focus'] ) ? $in['search_shadow_color_focus'] : '' );
		$out['search_box']   = ''; // No switch any more: on when set (cmm_search_box_on()), as the other styles.
		$fs                  = cmm_dev_values( isset( $in['search_font_size'] ) ? $in['search_font_size'] : '' );
		foreach ( $fs as $dev => $v ) { // The text in the field, px (10–40) or ''.
			$out['search_font_size'][ $dev ] = is_numeric( $v ) ? max( 10, min( 40, (int) $v ) ) : '';
		}
		$out['search_font'] = self::one_of( $in, 'search_font', array( 'main', 'heading' ) );
		foreach ( cmm_dev_values( isset( $in['search_font_weight'] ) ? $in['search_font_weight'] : '' ) as $dev => $v ) { // 300–800 or '' (as now).
			$out['search_font_weight'][ $dev ] = in_array( (string) $v, array( '300', '400', '500', '600', '700', '800' ), true ) ? (string) $v : '';
		}
		$out['search_in']    = array_values( array_unique( array_merge( array( 'name' ), array_intersect( array_map( 'strval', array_filter( (array) ( isset( $in['search_in'] ) ? $in['search_in'] : array() ), 'is_scalar' ) ), array_keys( cmm_search_fields() ) ) ) ) );
		$out['search_scope'] = isset( $in['search_scope'] ) && 'menu' === $in['search_scope'] ? 'menu' : 'all';
		$out['search_place'] = self::one_of( $in, 'search_place', array( 'top', 'below', 'filters', 'dishes' ), 'top' );
		$out['search_clear'] = empty( $in['search_clear'] ) ? 0 : 1;
		$out['search_count'] = empty( $in['search_count'] ) ? 0 : 1;
		$out['search_border_style'] = self::one_of( $in, 'search_border_style', array( 'dashed', 'dotted', 'double' ) );
		foreach ( array( '', '_focus' ) as $sfx ) {
			foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
				$out[ 'search_' . $k . $sfx ] = cmm_sanitize_color( isset( $in[ 'search_' . $k . $sfx ] ) ? $in[ 'search_' . $k . $sfx ] : '' );
			}
		}
		$out['search_button']    = array_map( 'intval', cmm_search_btn_devs( $in ) ); // On each screen.
		$out['search_btn_view']  = self::one_of( $in, 'search_btn_view', array( 'icon', 'text', 'both' ), 'icon' );
		$out['search_btn_place'] = isset( $in['search_btn_place'] ) && 'outside' === $in['search_btn_place'] ? 'outside' : 'inside';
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
