<?php
/**
 * Saving the settings: the looks of the dish cards, the dish window, the complex
 * menus, the head of a menu and the cart (sanitize_settings()).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Save_Cards {

	/**
	 * Saving the settings: The dish cards: the view, grid and list, the card's
	 * box, colours and shadow.
	 *
	 * @param array $in  Sent settings.
	 * @param array $out Safe settings (changed).
	 */
	protected static function save_dish_cards( $in, &$out ) {
		// Dish cards: the view, grid and list, the card's box, colours, shadow (empty: as now).
		$out['default_layout'] = self::one_of( $in, 'default_layout', array( 'list', 'grid', 'compact' ), 'list' );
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
		$out['grid_text']    = self::one_of( $in, 'grid_text', array( 'below', 'photo' ) ); // '' = Default.
		// The overlay on the photo: gradient | flat | none ('' = Default); the colours of the whole photo (a colour; '' = black 40 %, hover 50 %).
		$out['grid_shade']   = self::one_of( $in, 'grid_shade', array( 'gradient', 'flat', 'none' ) );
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
		$out['list_img_pos'] = self::one_of( $in, 'list_img_pos', array( 'left', 'right' ) );
		$out['list_price']   = self::one_of( $in, 'list_price', array( 'right', 'name' ) );
		foreach ( array( 'dish', 'fxd' ) as $bp ) { // The dish cards' Block; a complex menu's dishes' own (fxd_…), the same.
			self::save_frame( $in, $bp, $out );
			$out[ $bp . '_box' ]          = ''; // No switch any more: on when set (cmm_dish_box_on()).
			$out[ $bp . '_border_style' ] = self::one_of( $in, $bp . '_border_style', array( 'dashed', 'dotted', 'double' ) );
			foreach ( array( 'bg', 'bcolor', 'bg_hover', 'bcolor_hover' ) as $k ) {
				$out[ $bp . '_' . $k ] = cmm_sanitize_color( isset( $in[ $bp . '_' . $k ] ) ? $in[ $bp . '_' . $k ] : '' );
			}
			$out[ $bp . '_shadow' ] = empty( $in[ $bp . '_shadow' ] ) ? 0 : 1;
			foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 14 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
				$v                          = isset( $in[ $bp . '_shadow_' . $k ] ) ? $in[ $bp . '_shadow_' . $k ] : '';
				$out[ $bp . '_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
				$out[ $bp . '_shadow_' . $k . '_hover' ] = self::num_in( isset( $in[ $bp . '_shadow_' . $k . '_hover' ] ) ? $in[ $bp . '_shadow_' . $k . '_hover' ] : '', $lim[0], $lim[1] );
				$out[ $bp . '_shadow_' . $k . '_active' ] = '';
			}
			$dsc                       = cmm_sanitize_color( isset( $in[ $bp . '_shadow_color' ] ) ? $in[ $bp . '_shadow_color' ] : '' );
			$out[ $bp . '_shadow_color' ]  = $dsc ? $dsc : 'rgba(0,0,0,0.08)';
			$out[ $bp . '_shadow_mode_hover' ]  = self::one_of( $in, $bp . '_shadow_mode_hover', array( 'own', 'none' ) );
			$out[ $bp . '_shadow_color_hover' ] = cmm_sanitize_color( isset( $in[ $bp . '_shadow_color_hover' ] ) ? $in[ $bp . '_shadow_color_hover' ] : '' );
			$out[ $bp . '_shadow_mode_active' ]  = '';
			$out[ $bp . '_shadow_color_active' ] = '';
		}
		$out['fx_box']            = empty( $in['fx_box'] ) ? 0 : 1; // The complex menu's box switch.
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
		$out['dm_phone']  = self::one_of( $in, 'dm_phone', array( 'center', 'full' ), 'sheet' );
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
		foreach ( array( 'dm_show_prices', 'dm_show_desc', 'dm_show_ingr', 'dm_show_allergens', 'dm_show_diets', 'dm_show_add', 'dm_qty', 'dm_shadow', 'dm_close_btn' ) as $k ) {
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
		$out['dm_leader_style'] = self::one_of( $in, 'dm_leader_style', array( 'dashed', 'solid' ) );
		$out['dm_leader_width'] = isset( $in['dm_leader_width'] ) && is_numeric( $in['dm_leader_width'] ) ? (string) max( 1, min( 4, (int) $in['dm_leader_width'] ) ) : '';
		$out['dm_leader_color'] = cmm_sanitize_color( isset( $in['dm_leader_color'] ) ? $in['dm_leader_color'] : '' );
		$out['dm_leader_pos']   = self::one_of( $in, 'dm_leader_pos', array( 'middle', 'top' ) );
		foreach ( array( 'dm_name_font', 'dm_price_font', 'dm_text_font' ) as $k ) {
			$out[ $k ] = self::one_of( $in, $k, array( 'main', 'heading' ) );
		}
		foreach ( array( 'name_color', 'price_color', 'text_color' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		foreach ( array( 'bg', 'bcolor', 'overlay', 'close_bg', 'close_color' ) as $k ) {
			$out[ 'dm_' . $k ] = cmm_sanitize_color( isset( $in[ 'dm_' . $k ] ) ? $in[ 'dm_' . $k ] : '' );
		}
		$out['dm_box']          = ''; // No switch any more: on when set (Style of the dish window → Block).
		$out['dm_border_style'] = self::one_of( $in, 'dm_border_style', array( 'dashed', 'dotted', 'double' ) );
		self::save_frame( $in, 'dm', $out );
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 12 ), 'blur' => array( 0, 100, 40 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                        = isset( $in[ 'dm_shadow_' . $k ] ) ? $in[ 'dm_shadow_' . $k ] : '';
			$out[ 'dm_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$dmc                     = cmm_sanitize_color( isset( $in['dm_shadow_color'] ) ? $in['dm_shadow_color'] : '' );
		$out['dm_shadow_color'] = $dmc ? $dmc : 'rgba(0,0,0,0.3)';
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
		$out['fx_img_pos'] = self::one_of( $in, 'fx_img_pos', array( 'left', 'right' ) );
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
		$out['fx_pick_style']   = self::one_of( $in, 'fx_pick_style', array( 'primary', 'secondary' ) );
		$out['fx_pick_full']    = cmm_dev_width_values( isset( $in['fx_pick_full'] ) ? $in['fx_pick_full'] : '' ); // As “Add the menu”: '' | auto | full.
		$out['fx_desc_lines']  = isset( $in['fx_desc_lines'] ) && in_array( (string) $in['fx_desc_lines'], array( '0', '2', '3', '4', '5', '6' ), true ) ? (string) $in['fx_desc_lines'] : '';
		$out['fx_icon_cards']  = self::one_of( $in, 'fx_icon_cards', array( 'text', 'both', 'icon' ) );
		$out['fx_btn_style'] = isset( $in['fx_btn_style'] ) && 'outline' === $in['fx_btn_style'] ? 'outline' : '';
		foreach ( array( 'fx_show_images', 'fx_show_desc', 'fx_show_ingr', 'fx_show_allergens', 'fx_show_diets', 'fx_show_min', 'fx_persons', 'fx_shadow' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		foreach ( array( 'bg', 'bcolor' ) as $k ) {
			$out[ 'fx_' . $k ] = cmm_sanitize_color( isset( $in[ 'fx_' . $k ] ) ? $in[ 'fx_' . $k ] : '' );
		}
		$out['fx_border_style'] = self::one_of( $in, 'fx_border_style', array( 'dashed', 'dotted', 'double' ) );
		self::save_frame( $in, 'fx', $out );
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 24 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                        = isset( $in[ 'fx_shadow_' . $k ] ) ? $in[ 'fx_shadow_' . $k ] : '';
			$out[ 'fx_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$fxc                     = cmm_sanitize_color( isset( $in['fx_shadow_color'] ) ? $in['fx_shadow_color'] : '' );
		$out['fx_shadow_color'] = $fxc ? $fxc : 'rgba(0,0,0,0.1)';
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
		foreach ( cmm_dev_values( isset( $in['menuimg_lift'] ) ? $in['menuimg_lift'] : array() ) as $dev => $one ) {
			$out['menuimg_lift'][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 999, (int) $one ) ) : '';
		}
		foreach ( cmm_dev_values( isset( $in['menuimg_align'] ) ? $in['menuimg_align'] : array() ) as $dev => $one ) {
			$out['menuimg_align'][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
		}
		$out['menu_preset'] = isset( $in['menu_preset'] ) && isset( cmm_menu_presets()[ $in['menu_preset'] ] ) ? $in['menu_preset'] : 'classic';
		$out['menu_side']   = isset( $in['menu_side'] ) && 'right' === $in['menu_side'] ? 'right' : 'left';
		// Style of the photo: no switch any more (on when set: cmm_menuimg_box_on()), each box on each screen.
		$out['menuimg_box'] = '';
		self::save_frame( $in, 'menuimg', $out );
		$out['menuimg_shadow'] = empty( $in['menuimg_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 4 ), 'blur' => array( 0, 100, 16 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v = isset( $in[ 'menuimg_shadow_' . $k ] ) ? $in[ 'menuimg_shadow_' . $k ] : '';
			$out[ 'menuimg_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$misc                     = cmm_sanitize_color( isset( $in['menuimg_shadow_color'] ) ? $in['menuimg_shadow_color'] : '' );
		$out['menuimg_shadow_color'] = $misc ? $misc : 'rgba(0,0,0,0.15)';
		$out['menuimg_bs'] = self::one_of( $in, 'menuimg_bs', array( 'dashed', 'dotted', 'double' ) );
		$out['menuimg_bc'] = cmm_sanitize_color( isset( $in['menuimg_bc'] ) ? $in['menuimg_bc'] : '' );
		$out = array_merge( $out, self::menubox_save( $in ), self::menubox_save( $in, 'tabsbox' ), self::tabsfix_save( $in ), self::menubox_save( $in, 'chipsbox' ), self::tabsfix_save( $in, 'chipsfix', 'chipsbox' ), self::menubox_save( $in, 'filtbox' ), self::tabsfix_save( $in, 'filtfix', 'filtbox' ) );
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
		$out['cartv_line_style']   = self::one_of( $in, 'cartv_line_style', array( 'dotted', 'dashed', 'none' ) );
		$out['cartv_border_style'] = self::one_of( $in, 'cartv_border_style', array( 'dashed', 'dotted', 'double' ) );
		$out['cartv_tline_style']  = self::one_of( $in, 'cartv_tline_style', array( 'dashed', 'dotted', 'double' ) );
		$out['cartv_total_line']   = isset( $in['cartv_total_line'] ) && 'none' === $in['cartv_total_line'] ? 'none' : '';
		// Look of the cart → Button: “Continue to order”.
		$out['cart_btn_view'] = isset( $in['cart_btn_view'] ) && 'secondary' === $in['cart_btn_view'] ? 'secondary' : 'primary';
		foreach ( cmm_dev_values( isset( $in['cart_btn_full'] ) ? $in['cart_btn_full'] : '' ) as $dev => $one ) {
			$out['cart_btn_full'][ $dev ] = in_array( $one, array( 'full', 'auto' ), true ) ? $one : ( 'd' === $dev ? 'full' : '' );
		}
		self::save_frame( $in, 'cartv', $out );
		$out['cartv_shadow'] = empty( $in['cartv_shadow'] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 12 ), 'blur' => array( 0, 100, 40 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                           = isset( $in[ 'cartv_shadow_' . $k ] ) ? $in[ 'cartv_shadow_' . $k ] : '';
			$out[ 'cartv_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$csh                        = cmm_sanitize_color( isset( $in['cartv_shadow_color'] ) ? $in['cartv_shadow_color'] : '' );
		$out['cartv_shadow_color'] = $csh ? $csh : 'rgba(0,0,0,0.25)';
		$out['cart_click']     = self::one_of( $in, 'cart_click', array( 'modal', 'page' ), 'panel' );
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
}
