<?php
/**
 * Saving the settings: the frames, pictures, ornaments and the looks of the
 * menu and categories, made safe.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Save_Looks {

	/**
	 * One frame setting from the settings form, made safe: four numbers on each
	 * screen, its “set together” switch and (all but the border) its units, px
	 * or % (% at most 50). Set together, the four are the first.
	 *
	 * @param array  $in        Sent settings.
	 * @param string $k         Setting, e.g. dish_padding.
	 * @param int    $max       Largest number in px.
	 * @param bool   $has_units Whether it has units (the border: px only).
	 * @param array  $out       Safe settings (changed).
	 * @param bool   $zero_d    Computer: an empty number is 0.
	 */
	protected static function save_box( $in, $k, $max, $has_units, &$out, $zero_d = false ) {
		$out[ $k . '_link' ] = empty( $in[ $k . '_link' ] ) ? 0 : 1;
		$units               = cmm_box_units( $has_units && isset( $in[ $k . '_unit' ] ) ? $in[ $k . '_unit' ] : 'px' );
		if ( $out[ $k . '_link' ] ) {
			$units = array_fill( 0, 4, $units[0] );
		}
		if ( $has_units ) {
			$out[ $k . '_unit' ] = $units;
		}
		$box = cmm_box_clamp( cmm_box_value( isset( $in[ $k ] ) && is_array( $in[ $k ] ) ? $in[ $k ] : array(), $max ), $units, 50 );
		if ( $zero_d ) {
			foreach ( $box['d'] as $i => $v ) {
				$box['d'][ $i ] = '' === $v ? 0 : $v;
			}
		}
		$out[ $k ] = $out[ $k . '_link' ] ? cmm_box_linked( $box ) : $box;
	}

	/**
	 * The margin, border, padding and corners of a block ({prefix}_margin, …)
	 * from the settings form, made safe (save_box()).
	 *
	 * @param array  $in     Sent settings.
	 * @param string $prefix Block, e.g. dish.
	 * @param array  $out    Safe settings (changed).
	 * @param array  $groups Which of them.
	 * @param bool   $zero_d Computer: an empty number is 0.
	 */
	protected static function save_frame( $in, $prefix, &$out, $groups = array( 'margin', 'border', 'padding', 'radius' ), $zero_d = false ) {
		foreach ( $groups as $g ) {
			self::save_box( $in, $prefix . '_' . $g, 'radius' === $g ? cmm_radius_max() : cmm_box_max(), 'border' !== $g, $out, $zero_d );
		}
	}

	/**
	 * An ornament's settings from the form, made safe (ornament_fields()).
	 *
	 * @param array  $in  Sent settings.
	 * @param string $pre cattitle | menutitle.
	 * @return array
	 */
	protected static function ornament_save( $in, $pre ) {
		$out = array();
		foreach ( cmm_dev_values( isset( $in[ $pre . '_orn_align' ] ) ? $in[ $pre . '_orn_align' ] : array() ) as $dev => $one ) {
			$out[ $pre . '_orn_align' ][ $dev ] = in_array( $one, array( 'left', 'center', 'right' ), true ) ? $one : '';
		}
		$out[ $pre . '_orn_on' ]         = isset( $in[ $pre . '_orn_on' ] ) ? ( empty( $in[ $pre . '_orn_on' ] ) ? 0 : 1 ) : ''; // '' (a backup from before): on while a kind is chosen.
		$out[ $pre . '_ornament' ]       = self::one_of( $in, $pre . '_ornament', array( 'number', 'diamond', 'line', 'image' ) );
		$out[ $pre . '_orn_pos' ]        = isset( $in[ $pre . '_orn_pos' ] ) && 'below' === $in[ $pre . '_orn_pos' ] ? 'below' : '';
		$out[ $pre . '_orn_img' ]        = isset( $in[ $pre . '_orn_img' ] ) ? absint( $in[ $pre . '_orn_img' ] ) : 0;
		$out[ $pre . '_orn_style' ]      = self::one_of( $in, $pre . '_orn_style', array( 'double', 'dashed', 'dotted' ) );
		// Its numbers on each screen (empty: the standard; a tablet / phone: as the larger screen).
		foreach ( cmm_orn_limits() as $k => $lim ) {
			foreach ( cmm_dev_values( isset( $in[ $pre . '_orn_' . $k ] ) ? $in[ $pre . '_orn_' . $k ] : array() ) as $dev => $one ) {
				$out[ $pre . '_orn_' . $k ][ $dev ] = is_numeric( $one ) ? (string) max( $lim[0], min( $lim[1], (int) $one ) ) : '';
			}
		}
		$out[ $pre . '_ornament_text' ]  = isset( $in[ $pre . '_ornament_text' ] ) ? mb_substr( sanitize_text_field( (string) $in[ $pre . '_ornament_text' ] ), 0, 20 ) : 'N°';
		$out[ $pre . '_ornament_color' ] = cmm_sanitize_color( isset( $in[ $pre . '_ornament_color' ] ) ? $in[ $pre . '_ornament_color' ] : '' );
		return $out;
	}

	/**
	 * Style of the menu (Appearance → Menu) from the settings form, made safe: its switch, the box of its head on
	 * each screen, background, border, shadow (as the block of a category).
	 *
	 * @param array  $in Sent settings.
	 * @param string $p  Prefix of the keys: menubox, or tabsbox (the block round all the menu tabs: the same settings).
	 * @return array
	 */
	protected static function menubox_save( $in, $p = 'menubox' ) {
		$out = array( $p . '_box' => '' ); // No switch any more: on when something of its own is set (cmm_menustyle_on()).
		self::save_frame( $in, $p, $out );
		$out[ $p . '_bg' ]           = cmm_sanitize_color( isset( $in[ $p . '_bg' ] ) ? $in[ $p . '_bg' ] : '' );
		$out[ $p . '_border_color' ] = cmm_sanitize_color( isset( $in[ $p . '_border_color' ] ) ? $in[ $p . '_border_color' ] : '' );
		$out[ $p . '_bs' ]           = self::one_of( $in, $p . '_bs', array( 'dashed', 'dotted', 'double' ) );
		$out[ $p . '_shadow' ]       = empty( $in[ $p . '_shadow' ] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 20 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                              = isset( $in[ $p . '_shadow_' . $k ] ) ? $in[ $p . '_shadow_' . $k ] : '';
			$out[ $p . '_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$sc                          = cmm_sanitize_color( isset( $in[ $p . '_shadow_color' ] ) ? $in[ $p . '_shadow_color' ] : '' );
		$out[ $p . '_shadow_color' ] = $sc ? $sc : 'rgba(0,0,0,0.15)';
		return $out;
	}

	/**
	 * The block round the menu tabs while it stays at the top (its state “fixed”), made safe; empty: as normal.
	 * The category tabs' (chipsfix): the same, without a box of its own.
	 *
	 * @param array  $in Sent settings.
	 * @param string $f  Prefix of the state: tabsfix | chipsfix.
	 * @param string $p  Prefix of the block: tabsbox | chipsbox.
	 * @return array
	 */
	protected static function tabsfix_save( $in, $f = 'tabsfix', $p = 'tabsbox' ) {
		$out = array();
		if ( 'tabsfix' === $f ) {
			self::save_frame( $in, $f, $out );
		}
		foreach ( array( $f . '_bg', $f . '_border_color', $p . '_shadow_color_fixed' ) as $k ) {
			$out[ $k ] = cmm_sanitize_color( isset( $in[ $k ] ) ? $in[ $k ] : '' );
		}
		$out[ $f . '_bs' ]                = self::one_of( $in, $f . '_bs', array( 'solid', 'dashed', 'dotted', 'double' ) );
		$out[ $p . '_shadow_mode_fixed' ] = self::one_of( $in, $p . '_shadow_mode_fixed', array( 'own', 'none' ) );
		foreach ( array( 'x' => array( -50, 50 ), 'y' => array( -50, 50 ), 'blur' => array( 0, 100 ), 'spread' => array( -30, 30 ) ) as $k => $lim ) {
			$k         = $p . '_shadow_' . $k . '_fixed';
			$out[ $k ] = self::num_in( isset( $in[ $k ] ) ? $in[ $k ] : '', $lim[0], $lim[1] );
		}
		return $out;
	}

	/**
	 * The picture, name, description and block of a category from the settings
	 * form, made safe (Appearance → Categories) – or the same settings of a
	 * complex menu shown as a category (prefix “fx”, Appearance → Complex menu).
	 *
	 * @param array  $in Sent settings.
	 * @param string $p  '' | 'fx'.
	 * @return array
	 */
	protected static function catlook_save( $in, $p = '' ) {
		$out  = array();
		$pick = static function ( $key, $ok, $first ) use ( $in ) {
			$v = array();
			foreach ( cmm_dev_values( isset( $in[ $key ] ) ? $in[ $key ] : array() ) as $dev => $one ) {
				$v[ $dev ] = in_array( $one, $ok, true ) ? $one : ( 'd' === $dev ? $first : '' );
			}
			return $v;
		};
		foreach ( array( $p . 'cattitle_show', $p . 'catdesc_show' ) as $k ) {
			$out[ $k ] = $pick( $k, array( '0', '1' ), '1' );
		}
		// Style of the complex menu: its switch; of a category: none (on when set, as a menu's).
		$out[ $p . 'catbox_box' ] = '' === $p ? '' : ( empty( $in[ $p . 'catbox_box' ] ) ? 0 : 1 );
		if ( '' === $p ) {
			// Categories → Presets (as a menu's): the look, the side of the photo.
			$out['cat_preset'] = isset( $in['cat_preset'] ) && isset( cmm_menu_presets()[ $in['cat_preset'] ] ) ? $in['cat_preset'] : 'classic';
			$out['cat_side']   = isset( $in['cat_side'] ) && 'right' === $in['cat_side'] ? 'right' : 'left';
		}
		// The picture of a category: shown above the dishes or not, proportions, its box on each screen (empty: as now), the border's colour, a shadow.
		$show = cmm_dev_values( isset( $in[ $p . 'catimg_show' ] ) ? $in[ $p . 'catimg_show' ] : array() );
		foreach ( $show as $dev => $one ) {
			$out[ $p . 'catimg_show' ][ $dev ] = in_array( $one, array( '0', '1' ), true ) ? $one : ( 'd' === $dev ? '1' : '' );
		}
		// On each screen ('' on a tablet / phone: as the larger screen): the proportions (both numbers or none),
		// the space under it, the frame, the space inside it, the corners.
		foreach ( cmm_dev_pairs( isset( $in[ $p . 'catimg_ratio_w' ] ) ? $in[ $p . 'catimg_ratio_w' ] : '', isset( $in[ $p . 'catimg_ratio_h' ] ) ? $in[ $p . 'catimg_ratio_h' ] : '' ) as $dev => $pair ) {
			$out[ $p . 'catimg_ratio_w' ][ $dev ] = (string) $pair[0];
			$out[ $p . 'catimg_ratio_h' ][ $dev ] = (string) $pair[1];
		}
		// Margin, border, padding & radius: the switch ('' = not chosen yet, e.g. a backup from before: on when set), each box on each screen.
		$out[ $p . 'catimg_box' ] = '' !== $p && isset( $in[ $p . 'catimg_box' ] ) && '' !== (string) $in[ $p . 'catimg_box' ] ? ( empty( $in[ $p . 'catimg_box' ] ) ? 0 : 1 ) : ''; // A category's: no switch any more.
		self::save_frame( $in, $p . 'catimg', $out );
		$out[ $p . 'catimg_bs' ] = self::one_of( $in, $p . 'catimg_bs', array( 'dashed', 'dotted', 'double' ) );
		foreach ( array( $p . 'catimg_align', $p . 'cattitle_align', $p . 'catdesc_align', $p . 'catdesc_text' ) as $k ) {
			$out[ $k ] = $pick( $k, array( 'left', 'center', 'right' ), '' );
		}
		foreach ( array( $p . 'catimg', $p . 'catdesc' ) as $w ) {
			$unit                       = isset( $in[ $w . '_width_unit' ] ) && '%' === $in[ $w . '_width_unit' ] ? '%' : 'px';
			$out[ $w . '_width_unit' ] = $unit;
			foreach ( cmm_dev_values( isset( $in[ $w . '_width' ] ) ? $in[ $w . '_width' ] : array() ) as $dev => $one ) {
				$out[ $w . '_width' ][ $dev ] = is_numeric( $one ) && (int) $one > 0 ? (string) min( '%' === $unit ? 100 : 3000, (int) $one ) : '';
			}
		}
		foreach ( array( $p . 'cattitle_space', $p . 'catdesc_space' ) as $k ) {
			foreach ( cmm_dev_values( isset( $in[ $k ] ) ? $in[ $k ] : array() ) as $dev => $one ) {
				$out[ $k ][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 200, (int) $one ) ) : '';
			}
		}
		$out = array_merge( $out, self::ornament_save( $in, $p . 'cattitle' ) );
		foreach ( cmm_dev_values( isset( $in[ $p . 'catimg_lift' ] ) ? $in[ $p . 'catimg_lift' ] : array() ) as $dev => $one ) {
			$out[ $p . 'catimg_lift' ][ $dev ] = is_numeric( $one ) ? (string) max( 0, min( 999, (int) $one ) ) : '';
		}
		$out[ $p . 'catbox_inner' ]       = isset( $in[ $p . 'catbox_inner' ] ) && is_numeric( $in[ $p . 'catbox_inner' ] ) && (int) $in[ $p . 'catbox_inner' ] > 0 ? (string) min( 200, (int) $in[ $p . 'catbox_inner' ] ) : '';
		$out[ $p . 'catbox_bs' ]          = self::one_of( $in, $p . 'catbox_bs', array( 'dashed', 'dotted', 'double' ) );
		$out[ $p . 'catbox_inner_on' ]    = isset( $in[ $p . 'catbox_inner_on' ] ) ? ( empty( $in[ $p . 'catbox_inner_on' ] ) ? 0 : 1 ) : ''; // '' (a backup from before): on while a distance is set.
		$out[ $p . 'catbox_inner_width' ] = isset( $in[ $p . 'catbox_inner_width' ] ) ? max( 1, min( 10, absint( $in[ $p . 'catbox_inner_width' ] ) ) ) : 1;
		$out[ $p . 'catbox_inner_color' ] = cmm_sanitize_color( isset( $in[ $p . 'catbox_inner_color' ] ) ? $in[ $p . 'catbox_inner_color' ] : '' );
		$out[ $p . 'cattitle_color' ]  = cmm_sanitize_color( isset( $in[ $p . 'cattitle_color' ] ) ? $in[ $p . 'cattitle_color' ] : '' );
		$out[ $p . 'catdesc_color' ]   = cmm_sanitize_color( isset( $in[ $p . 'catdesc_color' ] ) ? $in[ $p . 'catdesc_color' ] : '' );
		$out[ $p . 'catimg_border_color' ] = cmm_sanitize_color( isset( $in[ $p . 'catimg_border_color' ] ) ? $in[ $p . 'catimg_border_color' ] : '' );
		// The block of a category: its box on each screen, background, border colour, shadow.
		self::save_frame( $in, $p . 'catbox', $out );
		$out[ $p . 'catbox_bg' ]           = cmm_sanitize_color( isset( $in[ $p . 'catbox_bg' ] ) ? $in[ $p . 'catbox_bg' ] : '' );
		$out[ $p . 'catbox_border_color' ] = cmm_sanitize_color( isset( $in[ $p . 'catbox_border_color' ] ) ? $in[ $p . 'catbox_border_color' ] : '' );
		$out[ $p . 'catbox_shadow' ]       = empty( $in[ $p . 'catbox_shadow' ] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 20 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                            = isset( $in[ $p . 'catbox_shadow_' . $k ] ) ? $in[ $p . 'catbox_shadow_' . $k ] : '';
			$out[ $p . 'catbox_shadow_' . $k ] = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$bsc                        = cmm_sanitize_color( isset( $in[ $p . 'catbox_shadow_color' ] ) ? $in[ $p . 'catbox_shadow_color' ] : '' );
		$out[ $p . 'catbox_shadow_color' ] = $bsc ? $bsc : 'rgba(0,0,0,0.15)';
		$out[ $p . 'catimg_shadow' ]       = empty( $in[ $p . 'catimg_shadow' ] ) ? 0 : 1;
		foreach ( array( 'x' => array( -50, 50, 0 ), 'y' => array( -50, 50, 8 ), 'blur' => array( 0, 100, 20 ), 'spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$v                               = isset( $in[ $p . 'catimg_shadow_' . $k ] ) ? $in[ $p . 'catimg_shadow_' . $k ] : '';
			$out[ $p . 'catimg_shadow_' . $k ]    = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : $lim[2];
		}
		$csc                        = cmm_sanitize_color( isset( $in[ $p . 'catimg_shadow_color' ] ) ? $in[ $p . 'catimg_shadow_color' ] : '' );
		$out[ $p . 'catimg_shadow_color' ] = $csc ? $csc : 'rgba(0,0,0,0.15)';
		return $out;
	}

	/**
	 * The settings of the pictures (the menus', or the categories' own read as
	 * them): every menus_… of cmm_picture_keys(), from the form.
	 *
	 * @param array $in  Sent settings (menus_…).
	 * @param bool  $own A category's own pictures (no standard frame or border colour).
	 * @return array
	 */
	protected static function sanitize_pictures( $in, $own = false ) {
		$in  = cmm_tile_migrate( $in ); // The darkened, white-pill and coloured-box layouts from before (a backup).
		$out = array();
		$all_img              = absint( isset( $in['menus_all_img'] ) ? $in['menus_all_img'] : 0 );
		$out['menus_all_img'] = $all_img && wp_attachment_is_image( $all_img ) ? $all_img : 0;
		$tile                 = isset( $in['menus_tile'] ) ? (string) $in['menus_tile'] : '';
		$tile                 = 'band' === $tile ? 'above' : $tile;
		$out['menus_tile']    = isset( cmm_menu_tile_layouts()[ $tile ] ) ? $tile : 'below';
		$out['menus_tile_count'] = empty( $in['menus_tile_count'] ) ? 0 : 1;
		$out['menus_zoom']       = isset( $in['menus_zoom'] ) && empty( $in['menus_zoom'] ) ? 0 : 1; // The form sends 0 when off; a backup from before: on, as then.
		$out['menus_box']        = empty( $in['menus_box'] ) ? 0 : 1;
		// The photo's own corners, px, on each screen ('' = the frame's, less the inner space).
		foreach ( cmm_dev_values( isset( $in['menus_img_radius'] ) ? $in['menus_img_radius'] : '' ) as $dev => $one ) {
			$out['menus_img_radius'][ $dev ] = '' !== trim( (string) $one ) && is_numeric( $one ) ? (string) max( 0, min( 200, (int) $one ) ) : '';
		}
		self::pictures_ratio( $in, $out );
		// Spaces, frame and corners: four numbers on each screen, each with its unit
		// (px or %, % at most 50; the frame px only); set together, the four are the first.
		// Computer: an empty number is 0 (deleted; the menu pictures: the preset's). Tablet and phone: empty = as the larger screen.
		self::save_frame( $in, 'menus', $out, array( 'radius', 'border', 'margin', 'padding' ), ! $own );

		self::pictures_shadow( $in, $out );
		self::pictures_states( $in, $out );
		// The name's colour (Label) and the darkening (Layout) – each state.
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			$out[ 'menus_name_color' . $sfx ] = cmm_sanitize_color( isset( $in[ 'menus_name_color' . $sfx ] ) ? $in[ 'menus_name_color' . $sfx ] : '' );
			$out[ 'menus_overlay' . $sfx ]    = cmm_overlay_color( isset( $in[ 'menus_overlay' . $sfx ] ) ? $in[ 'menus_overlay' . $sfx ] : '' ); // A colour (a number from before: black, so dark in %).
		}
		$bc                       = cmm_sanitize_color( isset( $in['menus_border_color'] ) ? $in['menus_border_color'] : '' );
		$out['menus_border_color'] = $bc ? $bc : ( $own ? '' : '#e5e5e5' ); // The menu pictures: empty, the standard (#e5e5e5).
		self::pictures_label( $in, $out );
		self::pictures_grid( $in, $out );
		return $out;
	}

	/**
	 * The pictures: Aspect-ratio on each screen.
	 *
	 * @param array $in  Sent settings (menus_…).
	 * @param array $out Safe settings (changed).
	 */
	protected static function pictures_ratio( $in, &$out ) {
		// Aspect-ratio: the two numbers on each screen (the form sends no menus_ratio); a screen with both: own,
		// else the larger screen's / the layout's. From before (a backup): a ratio of the list or one own pair.
		$ratio = isset( $in['menus_ratio'] ) ? (string) $in['menus_ratio'] : '';
		if ( '' === $ratio || 'custom' === $ratio ) {
			$pairs = cmm_tile_ratio_pairs(
				array(
					'menus_ratio'   => 'custom',
					'menus_ratio_w' => isset( $in['menus_ratio_w'] ) ? $in['menus_ratio_w'] : '',
					'menus_ratio_h' => isset( $in['menus_ratio_h'] ) ? $in['menus_ratio_h'] : '',
				)
			);
		} else {
			$pairs = cmm_tile_ratio_pairs( array( 'menus_ratio' => isset( cmm_menu_tile_ratios()[ $ratio ] ) ? $ratio : 'auto' ) );
		}
		$out['menus_ratio'] = 'auto';
		foreach ( $pairs as $dev => $pair ) {
			$out['menus_ratio_w'][ $dev ] = $pair[0];
			$out['menus_ratio_h'][ $dev ] = $pair[1];
			if ( '' !== $pair[0] ) {
				$out['menus_ratio'] = 'custom';
			}
		}
	}

	/**
	 * The pictures: the shadow and the border style (normal).
	 *
	 * @param array $in  Sent settings (menus_…).
	 * @param array $out Safe settings (changed).
	 */
	protected static function pictures_shadow( $in, &$out ) {
		// Shadow of the menu pictures.
		$out['menus_shadow']      = empty( $in['menus_shadow'] ) ? 0 : 1;
		$out['menus_shadow_when'] = 'always'; // On: always there (the choice “only under the mouse” is gone).
		foreach ( array( 'menus_shadow_x' => array( -50, 50, 0 ), 'menus_shadow_y' => array( -50, 50, 8 ), 'menus_shadow_blur' => array( 0, 100, 20 ), 'menus_shadow_spread' => array( -30, 30, 0 ) ) as $k => $lim ) {
			$out[ $k ] = isset( $in[ $k ] ) && is_numeric( $in[ $k ] ) ? max( $lim[0], min( $lim[1], (int) $in[ $k ] ) ) : $lim[2];
		}
		$sc                          = cmm_sanitize_color( isset( $in['menus_shadow_color'] ) ? $in['menus_shadow_color'] : '' );
		$out['menus_shadow_color']   = $sc ? $sc : 'rgba(0,0,0,0.1)';
		$out['menus_shadow_opacity'] = 100; // The opacity is in the colour (cmm_shadow_color()).
		$out['menus_border_style'] = self::one_of( $in, 'menus_border_style', cmm_border_styles(), 'solid' );
	}

	/**
	 * The pictures under the mouse (hover) and chosen (active): their frame, corners and shadow.
	 *
	 * @param array $in  Sent settings (menus_…).
	 * @param array $out Safe settings (changed).
	 */
	protected static function pictures_states( $in, &$out ) {
		// hover and active (Settings → Appearance; empty: see the tooltips).
		foreach ( array( 'hover', 'active' ) as $st ) {
			// The frame over the picture, the corners (links and units as normal's).
			$fw = cmm_box_value( isset( $in[ 'menus_border_' . $st ] ) && is_array( $in[ 'menus_border_' . $st ] ) ? $in[ 'menus_border_' . $st ] : array(), cmm_box_max() );
			$rd = cmm_box_clamp( cmm_box_value( isset( $in[ 'menus_radius_' . $st ] ) && is_array( $in[ 'menus_radius_' . $st ] ) ? $in[ 'menus_radius_' . $st ] : array(), cmm_radius_max() ), $out['menus_radius_unit'], 50 );
			$out[ 'menus_border_' . $st ]       = empty( $out['menus_border_link'] ) ? $fw : cmm_box_linked( $fw );
			$out[ 'menus_radius_' . $st ]       = empty( $out['menus_radius_link'] ) ? $rd : cmm_box_linked( $rd );
			$out[ 'menus_border_style_' . $st ] = self::one_of( $in, 'menus_border_style_' . $st, cmm_border_styles() );
			$out[ 'menus_border_color_' . $st ] = cmm_sanitize_color( isset( $in[ 'menus_border_color_' . $st ] ) ? $in[ 'menus_border_color_' . $st ] : '' );
			// The shadow: as normal, its own, none.
			$out[ 'menus_shadow_mode_' . $st ] = self::one_of( $in, 'menus_shadow_mode_' . $st, array( 'own', 'none' ) );
			foreach ( array( 'x' => array( -50, 50 ), 'y' => array( -50, 50 ), 'blur' => array( 0, 100 ), 'spread' => array( -30, 30 ) ) as $k => $lim ) {
				$out[ 'menus_shadow_' . $k . '_' . $st ] = self::num_in( isset( $in[ 'menus_shadow_' . $k . '_' . $st ] ) ? $in[ 'menus_shadow_' . $k . '_' . $st ] : '', $lim[0], $lim[1] );
			}
			$out[ 'menus_shadow_color_' . $st ] = cmm_sanitize_color( isset( $in[ 'menus_shadow_color_' . $st ] ) ? $in[ 'menus_shadow_color_' . $st ] : '' );
		}
	}

	/**
	 * The pictures: the label (the name and the number of dishes) and the overlay.
	 *
	 * @param array $in  Sent settings (menus_…).
	 * @param array $out Safe settings (changed).
	 */
	protected static function pictures_label( $in, &$out ) {
		// The label: the name's font, on each screen its size, weight, transform, spacing and line height and the
		// number's size ('' = as the layout), the box behind the name in each state, the number's colour.
		$out['menus_name_font'] = self::one_of( $in, 'menus_name_font', array( 'main', 'heading' ) );
		foreach ( cmm_tile_label_props() as $k => $p ) {
			foreach ( cmm_dev_values( isset( $in[ 'menus_' . $k ] ) ? $in[ 'menus_' . $k ] : array() ) as $dev => $one ) {
				$out[ 'menus_' . $k ][ $dev ] = is_array( $p[1] ) ? ( in_array( $one, $p[1], true ) ? $one : '' ) : (string) self::num_in( $one, $p[1], $p[2], $p[4] );
			}
		}
		$out['menus_cap_valign']    = self::one_of( $in, 'menus_cap_valign', array( 'start', 'center', 'end' ) );
		// The overlay: its switch off, none; on, the whole picture or a gradient. Without the switch (a backup): as sent;
		// the name on the picture from before the switch: its gradient.
		$shade = isset( $in['menus_shade'] ) ? (string) $in['menus_shade'] : ( 'bottom' === $out['menus_tile'] && ! isset( $in['menus_shade_on'] ) ? 'gradient' : 'flat' );
		$shade = '' === $shade ? 'gradient' : $shade;
		if ( isset( $in['menus_shade_on'] ) && empty( $in['menus_shade_on'] ) ) {
			$shade = 'none';
		}
		$out['menus_shade']         = in_array( $shade, array( 'flat', 'gradient', 'none' ), true ) ? $shade : 'flat';
		foreach ( array( 'name', 'count' ) as $k ) { // The corners of the name's and the number's boxes.
			$out[ 'menus_' . $k . '_corners' ] = self::one_of( $in, 'menus_' . $k . '_corners', array( 'rounded', 'round' ) );
		}
		$out['menus_count_font'] = self::one_of( $in, 'menus_count_font', array( 'main', 'heading' ) );
		foreach ( array( 'name_bg', 'name_bg_hover', 'name_bg_active', 'count_color', 'count_color_hover', 'count_color_active', 'count_bg', 'count_bg_hover', 'count_bg_active', 'cap_bg', 'cap_bg_hover', 'cap_bg_active' ) as $k ) {
			$out[ 'menus_' . $k ] = cmm_sanitize_color( isset( $in[ 'menus_' . $k ] ) ? $in[ 'menus_' . $k ] : '' );
		}
	}

	/**
	 * The pictures: a grid or one row, the columns and the gap on each screen.
	 *
	 * @param array $in  Sent settings (menus_…).
	 * @param array $out Safe settings (changed).
	 */
	protected static function pictures_grid( $in, &$out ) {
		foreach ( cmm_dev_values( isset( $in['menus_row'] ) ? $in['menus_row'] : '' ) as $dev => $one ) { // A grid or one row.
			$out['menus_row'][ $dev ] = in_array( $one, array( 'grid', 'row' ), true ) ? $one : ( 'd' === $dev ? 'grid' : '' );
		}
		foreach ( array( 'd' => array( 4, 16 ), 't' => array( 3, 14 ), 'm' => array( 2, 10 ) ) as $dev => $def ) {
			$out['menus_cols'][ $dev ] = max( 1, min( 6, absint( isset( $in['menus_cols'][ $dev ] ) ? $in['menus_cols'][ $dev ] : $def[0] ) ) );
			$gap                       = isset( $in['menus_gap'][ $dev ] ) && is_scalar( $in['menus_gap'][ $dev ] ) ? trim( (string) $in['menus_gap'][ $dev ] ) : (string) $def[1];
			$out['menus_gap'][ $dev ]  = is_numeric( $gap ) ? max( 0, min( 60, absint( $gap ) ) ) : ''; // Empty: the standard / the larger screen's.
		}
	}
}
