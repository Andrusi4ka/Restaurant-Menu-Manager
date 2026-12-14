<?php
/**
 * Front-end: the looks of a category and of the head of a menu (picture,
 * ornament, block).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Section_Looks {

	/**
	 * Image of a category (above its heading), when the menu shows images.
	 * The id is checked again: only a real image attachment is shown.
	 *
	 * @param array  $cat    Category.
	 * @param bool   $images Menu shows images.
	 * @param string $size   Image size.
	 * @param string $cls    Classes (hidden on some screens: “ cmm-hide-t cmm-hide-m”).
	 * @param array  $s      Settings for its proportions (null: the saved ones; a complex menu as a category: its own).
	 */
	protected static function category_image( $cat, $images, $size, $cls = '', $s = null ) {
		$image = $images && ! empty( $cat['image_id'] ) ? cmm_image_id( $cat['image_id'] ) : 0;
		if ( $image ) {
			// Decorative: the category name follows as the heading.
			echo '<div class="cmm-cat__img' . esc_attr( $cls ) . '">' . wp_get_attachment_image( $image, $size, false, array( 'loading' => 'lazy', 'alt' => '' ) + self::cat_crop( $cat, $size, $s ) ) . '</div>';
		}
	}

	/**
	 * How the picture of a category is cut to its proportions: its focus point and files (cmm_crop_attrs()).
	 *
	 * @param array  $cat  Category.
	 * @param string $size Image size.
	 * @param array  $s    Settings for its proportions (null: the saved ones).
	 * @return array
	 */
	protected static function cat_crop( $cat, $size, $s = null ) {
		$s = null === $s ? cmm_settings() : $s;
		return cmm_crop_attrs(
			(int) $cat['image_id'],
			$size,
			isset( $cat['image_focus'] ) ? $cat['image_focus'] : '',
			cmm_ratio_chain( cmm_dev_pairs( $s['catimg_ratio_w'], $s['catimg_ratio_h'] ), array_fill_keys( array( 'd', 't', 'm' ), array( 16, 9 ) ) )
		);
	}

	/**
	 * The ornament over the menu's name (Appearance → Menu → Name → Ornament): drawn as a category's
	 * (cat_ornament()), with its own colour, place and numbers as CSS variables on it (empty: the
	 * standard, not the categories'); its place as the name's unless its own.
	 *
	 * @param array  $s   Settings.
	 * @param string $cls Its classes (the screens it is hidden on).
	 * @return string
	 */
	protected static function menu_ornament( $s, $cls ) {
		$o = array();
		foreach ( $s as $k => $v ) {
			if ( 0 === strpos( $k, 'menutitle_orn' ) ) {
				$o[ 'cattitle' . substr( $k, 9 ) ] = $v;
			}
		}
		$html = self::cat_ornament( $o, 0, $cls );
		if ( '' === $html ) {
			return '';
		}
		$c     = cmm_sanitize_color( $o['cattitle_ornament_color'] );
		$style = '--cmm-co-c:' . ( $c ? $c : 'initial' ) . ';--cmm-ct-ta:var(--cmm-mt-ta);';
		$align = cmm_dev_chain( cmm_dev_values( $o['cattitle_orn_align'] ), '' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$style .= '--cmm-co-ta-' . $dev . ':' . ( in_array( $align[ $dev ], array( 'left', 'center', 'right' ), true ) ? $align[ $dev ] : 'initial' ) . ';';
		}
		$style .= '--cmm-co-ls:' . ( in_array( $o['cattitle_orn_style'], array( 'double', 'dashed', 'dotted' ), true ) ? $o['cattitle_orn_style'] : 'initial' ) . ';';
		foreach ( cmm_orn_limits() as $k => $lim ) {
			$chain = cmm_dev_chain( cmm_dev_values( $o[ 'cattitle_orn_' . $k ] ), '' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$v      = $chain[ $dev ];
				$v      = is_numeric( $v ) ? max( $lim[0], min( $lim[1], (int) $v ) ) : null;
				$style .= '--cmm-co-' . $k . '-' . $dev . ':' . ( null === $v ? 'initial' : ( '%' === $lim[4] ? (string) ( $v / 100 ) : $v . 'px' ) ) . ';';
			}
		}
		return str_replace( '<div class="cmm-cat__orn', '<div style="' . esc_attr( $style ) . '" class="cmm-cat__orn cmm-menu__orn', $html );
	}

	/**
	 * Over the name of a category (Appearance → Categories → Name): its number
	 * “N° 01” between two diamonds and lines, or a diamond between lines.
	 * Decorative (aria-hidden); hidden where the name is.
	 *
	 * @param array  $s   Settings.
	 * @param int    $num The category's place in the whole menu (1 …).
	 * @param string $cls Classes hiding it on some screens.
	 * @return string
	 */
	protected static function cat_ornament( $s, $num, $cls ) {
		$kind = isset( $s['cattitle_ornament'] ) ? (string) $s['cattitle_ornament'] : '';
		if ( ! in_array( $kind, array( 'number', 'diamond', 'line', 'image' ), true ) || ( isset( $s['cattitle_orn_on'] ) && '' !== (string) $s['cattitle_orn_on'] && empty( $s['cattitle_orn_on'] ) ) ) {
			return '';
		}
		$mid = '<i></i>';
		if ( 'image' === $kind ) {
			// Its own picture (a flourish, a leaf…) between the lines.
			$url = empty( $s['cattitle_orn_img'] ) ? '' : wp_get_attachment_image_url( (int) $s['cattitle_orn_img'], 'medium' );
			if ( ! $url ) {
				return '';
			}
			$mid = '<img class="cmm-cat__orn-img" src="' . esc_url( $url ) . '" alt="" loading="lazy">';
		}
		if ( 'line' === $kind ) {
			$mid = ''; // Just a line: one, no diamond.
		}
		if ( 'number' === $kind && $num ) {
			$mid = '<i></i><b>' . esc_html( trim( trim( (string) $s['cattitle_ornament_text'] ) . ' ' . str_pad( (string) $num, 2, '0', STR_PAD_LEFT ) ) ) . '</b><i></i>';
		}
		return '<div class="cmm-cat__orn' . ( 'line' === $kind ? ' cmm-cat__orn--line' : '' ) . esc_attr( $cls ) . '" aria-hidden="true"><span class="cmm-cat__orn-in">' . $mid . '</span></div>';
	}

	/**
	 * A complex menu as a category: the CSS variables of the picture, name,
	 * description and block from its own settings, after the categories' ones
	 * (style_vars()) in the same style – so they win; one the menu leaves empty
	 * is taken back (initial: the design's), not left as the categories'.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function fxcat_vars( $s ) {
		$cats = self::catimg_vars( $s ) + self::catbox_vars( $s );
		$own  = cmm_fxcat_settings( $s );
		// Style of the complex menu off: its sheet by default (cmm_fxcat_settings(): the look's; the values set are kept).
		$own  = self::catimg_vars( $own ) + self::catbox_vars( $own );
		$css  = '';
		foreach ( array_keys( $cats + $own ) as $k ) {
			$v    = isset( $own[ $k ] ) ? (string) $own[ $k ] : '';
			$css .= $k . ':' . ( '' === $v ? 'initial' : $v ) . ';';
		}
		return $css;
	}

	/**
	 * Style of the menu (Settings → Appearance → Menu): the block of its head (.cmm-header) – margin, border,
	 * padding and corners on each screen, background, border colour, shadow. Off or nothing set: none.
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function menubox_vars( $s ) {
		$vars = array();
		if ( ! cmm_menustyle_on( $s ) ) {
			return $vars; // Off (or nothing set): the design's head, 18px under it.
		}
		foreach ( cmm_box_css( $s, 'menubox', cmm_menubox_look() ) as $v => $devs ) {
			foreach ( $devs as $dev => $one ) {
				$vars[ '--cmm-mh-' . $v . '-' . $dev ] = $one;
			}
		}
		$vars['--cmm-mh-bg'] = cmm_sanitize_color( $s['menubox_bg'] );
		$vars['--cmm-mh-bc'] = cmm_sanitize_color( $s['menubox_border_color'] );
		$vars['--cmm-mh-bs'] = in_array( $s['menubox_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['menubox_bs'] : '';
		if ( ! empty( $s['menubox_shadow'] ) ) {
			$vars['--cmm-mh-sh'] = (int) $s['menubox_shadow_x'] . 'px ' . (int) $s['menubox_shadow_y'] . 'px ' . max( 0, (int) $s['menubox_shadow_blur'] ) . 'px ' . (int) $s['menubox_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'menubox' );
		}
		return array_filter( $vars, 'strlen' );
	}

	/**
	 * The block of a category (Settings → Appearance → Categories → Style of a category):
	 * margin, border, padding and corners on each screen, background, border
	 * colour, shadow – the design's CSS takes them (.cmm-cat). Nothing set: none.
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function catbox_vars( $s ) {
		$vars = array();
		$set  = '' !== cmm_sanitize_color( $s['catbox_bg'] ) || '' !== cmm_sanitize_color( $s['catbox_border_color'] ) || ! empty( $s['catbox_shadow'] ) || cmm_catbox_inner( $s ) > 0;
		foreach ( array_keys( cmm_box_groups() ) as $g ) {
			$set = $set || cmm_box_set( $s[ 'catbox_' . $g ] );
		}
		if ( ! $set ) {
			return $vars; // Nothing set: the design's block (36px under it).
		}
		foreach ( cmm_box_css( $s, 'catbox', cmm_catbox_look() ) as $v => $devs ) {
			foreach ( $devs as $dev => $one ) {
				$vars[ '--cmm-cb-' . $v . '-' . $dev ] = $one;
			}
		}
		// A thin line inside, this far from the edge (the second frame of a sheet).
		if ( cmm_catbox_inner( $s ) > 0 ) {
			$ic                  = cmm_sanitize_color( $s['catbox_inner_color'] );
			$vars['--cmm-cb-ol'] = max( 1, min( 10, (int) $s['catbox_inner_width'] ) ) . 'px solid ' . ( $ic ? $ic : 'var(--cmm-line)' );
			$vars['--cmm-cb-oo'] = '-' . cmm_catbox_inner( $s ) . 'px';
		}
		$vars['--cmm-cb-bg'] = cmm_sanitize_color( $s['catbox_bg'] );
		$vars['--cmm-cb-bc'] = cmm_sanitize_color( $s['catbox_border_color'] );
		$vars['--cmm-cb-bs'] = in_array( $s['catbox_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['catbox_bs'] : '';
		if ( ! empty( $s['catbox_shadow'] ) ) {
			$vars['--cmm-cb-sh'] = (int) $s['catbox_shadow_x'] . 'px ' . (int) $s['catbox_shadow_y'] . 'px ' . max( 0, (int) $s['catbox_shadow_blur'] ) . 'px ' . (int) $s['catbox_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'catbox' );
		}
		return $vars;
	}

	/**
	 * The look of the picture of a category (Settings → Appearance →
	 * Categories → Photo): on each screen its proportions, width, place;
	 * behind its switch margin, border, padding and corners on each screen
	 * (the picture's corners inside the padding), the border's style and
	 * colour; a shadow. The design's CSS takes the screen's (.cmm-cat__img).
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function catimg_vars( $s ) {
		// Its switch (Style of the photo) off: margin, border, padding & radius as now, no shadow (the values set are kept for later).
		if ( ! cmm_catimg_box_on( $s ) ) {
			$s = self::pic_box_off( $s, 'catimg', 'catimg_border_color' );
		}
		$vars = self::pic_frame_vars( $s, 'catimg', 'ci', cmm_catimg_look( $s ), cmm_dev_aligns( $s['catimg_align'] ) );
		self::catimg_place_vars( $s, $vars );
		return array_merge( $vars, self::cattitle_vars( $s ), self::catdesc_vars( $s ) );
	}

	/**
	 * A picture's Style (Appearance: a category's photo, a menu's photo) off: as now and no shadow
	 * (the values set are kept for later).
	 *
	 * @param array  $s     Settings.
	 * @param string $k     catimg or menuimg.
	 * @param string $color Its border colour's key.
	 * @return array
	 */
	protected static function pic_box_off( $s, $k, $color ) {
		$s[ $k . '_shadow' ] = 0;
		foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
			$s[ $k . '_' . $g ]           = array();
			$s[ $k . '_' . $g . '_unit' ] = 'px';
		}
		$s[ $k . '_bs' ] = '';
		$s[ $color ]     = '';
		return $s;
	}

	/**
	 * A picture's frame on each screen: margin (its sides auto as the picture is placed: centre both,
	 * right the left one), border, padding and corners, and the picture's own corners inside the padding.
	 *
	 * @param array  $s      Settings.
	 * @param string $k      catimg or menuimg.
	 * @param string $v      Its CSS variables' prefix (ci, mi).
	 * @param array  $look   Its look (the numbers where none is set).
	 * @param array  $aligns cmm_dev_aligns() of its place.
	 * @return array CSS variable => value.
	 */
	protected static function pic_frame_vars( $s, $k, $v, $look, $aligns ) {
		$units = array(
			'margin'  => cmm_box_units( $s[ $k . '_margin_unit' ] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s[ $k . '_padding_unit' ] ),
			'radius'  => cmm_box_units( $s[ $k . '_radius_unit' ] ),
		);
		$boxes = array();
		foreach ( array_keys( $units ) as $g ) {
			$boxes[ $g ] = cmm_look_box( $s, $k, $g, $look );
		}
		$vars  = array();
		$sides = array( array( 0, 3 ), array( 0, 1 ), array( 2, 1 ), array( 2, 3 ) ); // A corner => its two sides.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $x ) {
				$parts = array();
				foreach ( $boxes[ $g ][ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				if ( 'margin' === $g && isset( $aligns[ $dev ] ) && 'left' !== $aligns[ $dev ] ) {
					$parts[1] = 'center' === $aligns[ $dev ] ? 'auto' : $parts[1];
					$parts[3] = 'auto';
				}
				$vars[ '--cmm-' . $v . '-' . $x . '-' . $dev ] = implode( ' ', $parts );
			}
			// The picture's corners: the frame's, less the padding at that corner (px with px).
			$inner = array();
			foreach ( $boxes['radius'][ $dev ] as $i => $r ) {
				$a       = $sides[ $i ][0];
				$b       = $sides[ $i ][1];
				$pad     = 'px' === $units['padding'][ $a ] && 'px' === $units['padding'][ $b ] ? max( $boxes['padding'][ $dev ][ $a ], $boxes['padding'][ $dev ][ $b ] ) : 0;
				$inner[] = '%' === $units['radius'][ $i ] ? $r . '%' : max( 0, $r - $pad ) . 'px';
			}
			$vars[ '--cmm-' . $v . '-ri-' . $dev ] = implode( ' ', $inner );
		}
		return $vars;
	}

	/**
	 * The picture of a category: its proportions, width and place, the lift into the box above, the border's colour and style, the shadow.
	 *
	 * @param array $s    Settings (the switch applied).
	 * @param array $vars CSS variable => value (catimg_frame_vars(); changed).
	 */
	protected static function catimg_place_vars( $s, &$vars ) {
		// Proportions on each screen (none set: 16 : 9; an empty tablet / phone: the larger screen's).
		$prev = array( 16, 9 );
		foreach ( cmm_dev_pairs( $s['catimg_ratio_w'], $s['catimg_ratio_h'] ) as $dev => $pair ) {
			$prev = '' !== $pair[0] ? $pair : $prev;
			$vars[ '--cmm-ci-ratio-' . $dev ] = $prev[0] . ' / ' . $prev[1];
		}
		// The picture's width (its place: its margin's sides, pic_frame_vars()), on each screen.
		foreach ( cmm_dev_widths( $s['catimg_width'], $s['catimg_width_unit'] ) as $dev => $w ) {
			$vars[ '--cmm-ci-w-' . $dev ] = $w;
		}
		$lift = cmm_dev_chain( cmm_dev_values( $s['catimg_lift'] ), '0' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$top = explode( ' ', (string) $vars[ '--cmm-ci-m-' . $dev ] )[0];
			$up  = max( 0, min( cmm_box_max(), (int) $lift[ $dev ] ) );
			$vars[ '--cmm-ci-mt-' . $dev ] = $up ? 'calc(' . $top . ' - ' . $up . 'px)' : $top;
		}
		$vars['--cmm-ci-bc'] = cmm_sanitize_color( $s['catimg_border_color'] );
		$vars['--cmm-ci-bs'] = in_array( $s['catimg_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['catimg_bs'] : '';
		if ( ! empty( $s['catimg_shadow'] ) ) {
			$vars['--cmm-ci-sh'] = (int) $s['catimg_shadow_x'] . 'px ' . (int) $s['catimg_shadow_y'] . 'px ' . max( 0, (int) $s['catimg_shadow_blur'] ) . 'px ' . (int) $s['catimg_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'catimg' );
		}
	}

	/**
	 * The name of a category: its alignment, the space under it (and under the description) and its colour; the ornament over it.
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function cattitle_vars( $s ) {
		$vars = array();
		// The name: its alignment, the space under it, its colour; the description: width, place, text, colour.
		foreach ( cmm_dev_aligns( $s['cattitle_align'] ) as $dev => $a ) {
			$vars[ '--cmm-ct-ta-' . $dev ] = $a;
		}
		foreach ( array( 'cattitle_space' => '--cmm-ct-mb-', 'catdesc_space' => '--cmm-cd-mb-' ) as $k => $var ) {
			$space = cmm_dev_values( $s[ $k ] );
			if ( '' !== implode( '', $space ) ) {
				foreach ( cmm_dev_chain( $space, '' ) as $dev => $px ) {
					if ( is_numeric( $px ) ) {
						$vars[ $var . $dev ] = max( 0, min( 200, (int) $px ) ) . 'px';
					}
				}
			}
		}
		$vars['--cmm-ct-c'] = cmm_sanitize_color( $s['cattitle_color'] );
		$vars['--cmm-co-c'] = cmm_sanitize_color( $s['cattitle_ornament_color'] ); // The ornament over the name.
		// Its lines (length, thickness, opacity, style), the diamond, the number, its own picture: set on a screen, else the standard.
		// Its place: its own on a screen (an empty tablet / phone: as the larger screen), else as the name.
		foreach ( cmm_dev_chain( cmm_dev_values( $s['cattitle_orn_align'] ), '' ) as $dev => $a ) {
			if ( in_array( $a, array( 'left', 'center', 'right' ), true ) ) {
				$vars[ '--cmm-co-ta-' . $dev ] = $a;
			}
		}
		$vars['--cmm-co-ls'] = in_array( $s['cattitle_orn_style'], array( 'double', 'dashed', 'dotted' ), true ) ? $s['cattitle_orn_style'] : '';
		foreach ( cmm_orn_limits() as $k => $lim ) {
			$one = cmm_dev_values( $s[ 'cattitle_orn_' . $k ] );
			if ( '' === implode( '', $one ) ) {
				continue;
			}
			foreach ( cmm_dev_chain( $one, '' ) as $dev => $v ) {
				if ( is_numeric( $v ) ) {
					$v = max( $lim[0], min( $lim[1], (int) $v ) );
					$vars[ '--cmm-co-' . $k . '-' . $dev ] = '%' === $lim[4] ? (string) ( $v / 100 ) : $v . 'px';
				}
			}
		}
		return $vars;
	}

	/**
	 * The description of a category: its width, place, text alignment and colour.
	 *
	 * @param array $s Settings.
	 * @return array CSS variable => value.
	 */
	protected static function catdesc_vars( $s ) {
		$vars = array();
		foreach ( cmm_dev_widths( $s['catdesc_width'], $s['catdesc_width_unit'] ) as $dev => $w ) {
			$vars[ '--cmm-cd-w-' . $dev ] = $w;
		}
		foreach ( cmm_dev_aligns( $s['catdesc_align'] ) as $dev => $a ) {
			$vars[ '--cmm-cd-ml-' . $dev ] = 'left' === $a ? '0px' : 'auto';
			$vars[ '--cmm-cd-mr-' . $dev ] = 'right' === $a ? '0px' : 'auto';
		}
		foreach ( cmm_dev_aligns( $s['catdesc_text'] ) as $dev => $a ) {
			$vars[ '--cmm-cd-ta-' . $dev ] = $a;
		}
		$vars['--cmm-cd-c']  = cmm_sanitize_color( $s['catdesc_color'] );
		return $vars;
	}

	/**
	 * The photo of a menu over its name (Appearance → Menu → Photo): on the
	 * screens it is on; a menu without a picture, or off everywhere: ''.
	 *
	 * @param array $menu Menu.
	 * @param array $s    Settings.
	 * @return string
	 */
	protected static function menu_img( $menu, $s ) {
		$on = cmm_dev_bools( $s['menuimg_show'] );
		$id = empty( $menu['settings']['image_id'] ) ? 0 : cmm_image_id( (int) $menu['settings']['image_id'] );
		if ( ! $id || ! array_filter( $on ) ) {
			return '';
		}
		$crop = cmm_crop_attrs( $id, 'large', isset( $menu['settings']['image_focus'] ) ? $menu['settings']['image_focus'] : '', cmm_menuimg_ratios( $s ) );
		$img  = wp_get_attachment_image( $id, 'large', false, array( 'alt' => '', 'loading' => 'lazy' ) + $crop );
		if ( ! $img ) {
			return '';
		}
		return '<div class="cmm-menu-img' . esc_attr( cmm_dev_classes( array_keys( $on, false, true ) ) ) . '">' . $img . '</div>';
	}

	/**
	 * The name and the description of a menu (Appearance → Menu): the name's
	 * alignment, space under it and colour; the description's alignment,
	 * space under it and colour (only what is set).
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	protected static function menuhead_vars( $s ) {
		$vars = array();
		foreach ( cmm_dev_aligns( $s['menutitle_align'] ) as $dev => $a ) {
			$vars[ '--cmm-mt-ta-' . $dev ] = $a;
		}
		foreach ( cmm_dev_chain( cmm_dev_values( $s['menutitle_space'] ), '' ) as $dev => $px ) {
			if ( is_numeric( $px ) ) {
				$vars[ '--cmm-mt-mb-' . $dev ] = max( 0, min( 200, (int) $px ) ) . 'px';
			}
		}
		foreach ( cmm_dev_chain( cmm_dev_values( $s['menudesc_space'] ), '' ) as $dev => $px ) {
			if ( is_numeric( $px ) ) {
				$vars[ '--cmm-md-mb-' . $dev ] = max( 0, min( 200, (int) $px ) ) . 'px';
			}
		}
		// One alignment: the text and its block (narrower than the column: Width) the same way.
		foreach ( cmm_dev_aligns( $s['menudesc_text'] ) as $dev => $a ) {
			$vars[ '--cmm-md-ta-' . $dev ] = $a;
			$vars[ '--cmm-md-ml-' . $dev ] = 'left' === $a ? '0px' : 'auto';
			$vars[ '--cmm-md-mr-' . $dev ] = 'right' === $a ? '0px' : 'auto';
		}
		// The photo: width, place, proportions (none set: 16 : 9), corners, the space under it.
		foreach ( cmm_dev_widths( $s['menuimg_width'], $s['menuimg_width_unit'] ) as $dev => $w ) {
			$vars[ '--cmm-mi-w-' . $dev ] = $w;
		}
		$pairs = cmm_dev_pairs( $s['menuimg_ratio_w'], $s['menuimg_ratio_h'] );
		if ( array_filter( array_column( $pairs, 0 ) ) ) {
			$prev = array( 16, 9 );
			foreach ( $pairs as $dev => $pair ) {
				$prev = '' !== $pair[0] ? $pair : $prev;
				$vars[ '--cmm-mi-ratio-' . $dev ] = $prev[0] . ' / ' . $prev[1];
			}
		}
		// Style of the photo (as a category's): off, as now and no shadow (the ones set are kept for later).
		if ( ! cmm_menuimg_box_on( $s ) ) {
			$s = self::pic_box_off( $s, 'menuimg', 'menuimg_bc' );
		}
		$vars = array_merge( $vars, self::pic_frame_vars( $s, 'menuimg', 'mi', cmm_menuimg_look( $s ), cmm_dev_aligns( $s['menuimg_align'] ) ) );
		// Over the top edge of the block (as a category's photo): its margin at the top less that.
		$lift = cmm_dev_chain( cmm_dev_values( $s['menuimg_lift'] ), '0' );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$top = explode( ' ', (string) $vars[ '--cmm-mi-m-' . $dev ] )[0];
			$up  = max( 0, min( cmm_box_max(), (int) $lift[ $dev ] ) );
			$vars[ '--cmm-mi-mt-' . $dev ] = $up ? 'calc(' . $top . ' - ' . $up . 'px)' : $top;
		}
		$vars['--cmm-mi-bs'] = in_array( $s['menuimg_bs'], array( 'dashed', 'dotted', 'double' ), true ) ? $s['menuimg_bs'] : '';
		$vars['--cmm-mi-bc'] = cmm_sanitize_color( $s['menuimg_bc'] );
		$vars['--cmm-mi-sh'] = empty( $s['menuimg_shadow'] ) ? '' : cmm_shadow_css( $s, 'menuimg', array() )['normal'];
		$vars['--cmm-mt-c'] = cmm_sanitize_color( $s['menutitle_color'] );
		$vars['--cmm-md-c'] = cmm_sanitize_color( $s['menudesc_color'] );
		return $vars;
	}
}
