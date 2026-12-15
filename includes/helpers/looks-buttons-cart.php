<?php
/**
 * Looks: the buttons and the cart.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * The two kinds of buttons of the website (Settings → Appearance → Basics →
 * Buttons): btn1 = main (filled: Add, Add the menu, Order …), btn2 = other
 * (outlined: Cancel, Print …). Their own buttons (categories, filters, tabs,
 * search, cart icon) have their own settings.
 *
 * @return array prefix => label.
 */
function cmm_button_kinds() {
	return array(
		'btn1' => __( 'Main button', 'restaurant-menu-manager' ),
		'btn2' => __( 'Other buttons', 'restaurant-menu-manager' ),
	);
}

/**
 * What a button sets on each screen: key => [ CSS variable, min, max, unit ]
 * (numbers) or [ CSS variable, allowed values ] (lists).
 *
 * @return array
 */
function cmm_button_dev_props() {
	return array(
		'size'      => array( 'fs', 8, 40, 'px' ),
		'weight'    => array( 'fw', array( '300', '400', '500', '600', '700', '800' ) ),
		'transform' => array( 'tt', array( 'none', 'uppercase', 'capitalize' ) ),
		'letter'    => array( 'ls', -2, 10, 'px', true ), // Letter-spacing: decimals.
		'height'    => array( 'h', 0, 120, 'px' ),
	);
}

/**
 * The buttons as the design draws them (empty numbers of their frame, Basics
 * → Buttons: these): a border of 1 px, 8 px above and below, 18 px at the
 * sides, the corners of Colours and shape.
 *
 * @param array $s Settings.
 * @return array
 */
function cmm_button_look( $s ) {
	$r = max( 0, min( 30, (int) $s['radius'] ) );
	return array(
		'margin'  => array( 0, 0, 0, 0 ),
		'border'  => array( 1, 1, 1, 1 ),
		'padding' => array( 8, 18, 8, 18 ),
		'radius'  => array( $r, $r, $r, $r ),
	);
}

/**
 * The buttons' frame saved before 2026-12-13 (one border, one corner, the
 * padding above and below and at the sides on each screen): as the box of
 * four (the sides, the corners) it is now.
 *
 * @param array $saved Saved settings.
 * @return array
 */
function cmm_button_migrate( $saved ) {
	foreach ( array_keys( cmm_button_kinds() ) as $p ) {
		foreach ( array( 'border', 'radius' ) as $g ) {
			$k = $p . '_' . $g;
			if ( isset( $saved[ $k ] ) && ! is_array( isset( $saved[ $k ]['d'] ) ? $saved[ $k ]['d'] : ( is_array( $saved[ $k ] ) ? reset( $saved[ $k ] ) : null ) ) ) {
				$box = array();
				foreach ( cmm_dev_values( $saved[ $k ] ) as $dev => $v ) {
					$box[ $dev ] = array_fill( 0, 4, $v );
				}
				$saved[ $k ] = $box;
			}
		}
		if ( isset( $saved[ $p . '_pad_y' ] ) || isset( $saved[ $p . '_pad_x' ] ) ) {
			if ( ! isset( $saved[ $p . '_padding' ] ) ) {
				$y    = cmm_dev_values( isset( $saved[ $p . '_pad_y' ] ) ? $saved[ $p . '_pad_y' ] : '' );
				$x    = cmm_dev_values( isset( $saved[ $p . '_pad_x' ] ) ? $saved[ $p . '_pad_x' ] : '' );
				$box  = array();
				$same = true;
				foreach ( $y as $dev => $v ) {
					$box[ $dev ] = array( $v, $x[ $dev ], $v, $x[ $dev ] );
					$same         = $same && $v === $x[ $dev ];
				}
				$saved[ $p . '_padding' ]      = $box;
				$saved[ $p . '_padding_link' ] = $same ? 1 : 0;
			}
			unset( $saved[ $p . '_pad_y' ], $saved[ $p . '_pad_x' ] );
		}
		// Saved before the choice Default / Custom: custom when a number of the frame is set (the look as it was).
		if ( ! isset( $saved[ $p . '_frame' ] ) ) {
			foreach ( array( 'border', 'padding', 'radius' ) as $g ) {
				if ( isset( $saved[ $p . '_' . $g ] ) && '' !== implode( '', array_map( 'implode', cmm_box_value( $saved[ $p . '_' . $g ], cmm_radius_max() ) ) ) ) {
					$saved[ $p . '_frame' ] = 'custom';
				}
			}
		}
		// No choice Default / Custom any more: the frame set is used. Default chosen before: its numbers were not shown,
		// so they are not taken now either.
		if ( isset( $saved[ $p . '_frame' ] ) && 'custom' !== $saved[ $p . '_frame' ] ) {
			foreach ( array( 'border', 'padding', 'radius' ) as $g ) {
				unset( $saved[ $p . '_' . $g ], $saved[ $p . '_' . $g . '_unit' ], $saved[ $p . '_' . $g . '_link' ] );
			}
		}
		$saved[ $p . '_frame' ] = 'custom';
	}
	return $saved;
}

/**
 * The buttons' settings, all empty (= as the design).
 *
 * @return array
 */
function cmm_button_defaults() {
	$d = array();
	foreach ( array_keys( cmm_button_kinds() ) as $p ) {
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			foreach ( array( 'bg', 'color', 'bcolor' ) as $k ) {
				$d[ $p . '_' . $k . $sfx ] = '';
			}
		}
		foreach ( array_keys( cmm_button_dev_props() ) as $k ) {
			$d[ $p . '_' . $k ] = array( 'd' => '', 't' => '', 'm' => '' );
		}
		$d[ $p . '_font' ]  = ''; // '' (as now) | main | heading.
		$d[ $p . '_frame' ] = 'custom'; // From before (the choice Default / Custom): the frame set is used now (cmm_button_migrate()).
		// Image: one icon by the text (as the menu tabs' Image → Icon), on the screens of _icon_on.
		$d[ $p . '_icon_on' ]  = array( 'd' => 0, 't' => '', 'm' => '' );
		$d[ $p . '_icon_kind' ] = 'icon'; // icon | image (an own picture: _icon_img).
		$d[ $p . '_icon_img' ]  = 0;
		$d[ $p . '_icon' ]     = ''; // A Font Awesome Free icon ('s:name' / 'r:name'), its path kept (_icon_svg).
		$d[ $p . '_icon_svg' ] = array();
		$d[ $p . '_icon_pos' ] = array( 'd' => 'left', 't' => '', 'm' => '' );
		foreach ( array( 'size', 'radius', 'pad' ) as $k ) {
			$d[ $p . '_icon_' . $k ] = array( 'd' => '', 't' => '', 'm' => '' ); // px ('' = 16 / 0 / 0).
		}
		foreach ( array( '', '_hover', '_active' ) as $sfx ) {
			$d[ $p . '_icon_color' . $sfx ] = ''; // '' = the colour of the text.
			$d[ $p . '_icon_bg' . $sfx ]    = ''; // '' = none.
		}
		// The frame (cmm_button_look()): its sides, the space in it, the corners; on each screen, px (the space and the corners also %).
		foreach ( array( 'border' => 1, 'padding' => 0, 'radius' => 1 ) as $g => $link ) {
			$d[ $p . '_' . $g ]           = array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
			$d[ $p . '_' . $g . '_link' ] = $link;
		}
		$d[ $p . '_padding_unit' ] = array( 'px', 'px', 'px', 'px' );
		$d[ $p . '_radius_unit' ]  = array( 'px', 'px', 'px', 'px' );
		$d[ $p . '_shadow' ]        = 0;
		$d[ $p . '_shadow_x' ]      = 0;
		$d[ $p . '_shadow_y' ]      = 4;
		$d[ $p . '_shadow_blur' ]   = 12;
		$d[ $p . '_shadow_spread' ] = 0;
		$d[ $p . '_shadow_color' ]  = 'rgba(0,0,0,0.15)';
	}
	return $d;
}

/**
 * The buttons' CSS variables (the design's CSS: --cmm-b1-… / --cmm-b2-…, on
 * each screen -d / -t / -m); none set: none.
 *
 * @param array $s Settings.
 * @return array CSS variable => value.
 */
function cmm_button_vars( $s ) {
	$vars = array();
	foreach ( array( 'btn1' => 'b1', 'btn2' => 'b2' ) as $p => $v ) {
		$hover = false;
		foreach ( array( '' => '', '_hover' => '-h', '_active' => '-a' ) as $sfx => $st ) {
			foreach ( array( 'bg' => 'bg', 'color' => 'c', 'bcolor' => 'bc' ) as $k => $css ) {
				$c = cmm_sanitize_color( isset( $s[ $p . '_' . $k . $sfx ] ) ? $s[ $p . '_' . $k . $sfx ] : '' );
				if ( $c ) {
					$vars[ '--cmm-' . $v . '-' . $css . $st ] = $c;
					$hover = $hover || '' !== $st;
				}
			}
		}
		if ( $hover ) {
			$vars[ '--cmm-' . $v . '-filter' ] = 'none'; // Own hover / active colours: not also darker.
		}
		foreach ( cmm_button_dev_props() as $k => $prop ) {
			$all = cmm_dev_values( isset( $s[ $p . '_' . $k ] ) ? $s[ $p . '_' . $k ] : '' );
			if ( '' === implode( '', $all ) ) {
				continue;
			}
			foreach ( cmm_dev_chain( $all, '' ) as $dev => $one ) {
				if ( '' === $one ) {
					continue;
				}
				if ( is_array( $prop[1] ) ) {
					if ( in_array( $one, $prop[1], true ) ) {
						$vars[ '--cmm-' . $v . '-' . $prop[0] . '-' . $dev ] = $one;
					}
				} elseif ( is_numeric( $one ) ) {
					$vars[ '--cmm-' . $v . '-' . $prop[0] . '-' . $dev ] = max( $prop[1], min( $prop[2], empty( $prop[4] ) ? (int) $one : round( (float) $one, 2 ) ) ) . $prop[3];
				}
			}
		}
		if ( isset( $s[ $p . '_font' ] ) && in_array( $s[ $p . '_font' ], array( 'main', 'heading' ), true ) ) {
			$vars[ '--cmm-' . $v . '-ff' ] = 'var(' . ( 'heading' === $s[ $p . '_font' ] ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit)';
		}
		// The frame: only the groups set, on each screen the four (the empty ones: the design's, the larger screen's).
		foreach ( array( 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $css ) {
			$k = $p . '_' . $g;
			if ( ! isset( $s[ $k ] ) || '' === implode( '', array_map( 'implode', cmm_box_value( $s[ $k ], 'radius' === $g ? cmm_radius_max() : cmm_box_max() ) ) ) ) {
				continue;
			}
			$units = 'border' === $g ? array_fill( 0, 4, 'px' ) : cmm_box_units( isset( $s[ $k . '_unit' ] ) ? $s[ $k . '_unit' ] : 'px' );
			foreach ( cmm_look_box( $s + array( $k . '_unit' => 'px' ), $p, $g, cmm_button_look( $s ) ) as $dev => $nums ) {
				$parts = array();
				foreach ( $nums as $i => $n ) {
					$parts[] = $n . $units[ $i ];
				}
				$vars[ '--cmm-' . $v . '-' . $css . '-' . $dev ] = implode( ' ', $parts );
			}
		}
		if ( ! empty( $s[ $p . '_shadow' ] ) ) {
			$vars[ '--cmm-' . $v . '-sh' ] = (int) $s[ $p . '_shadow_x' ] . 'px ' . (int) $s[ $p . '_shadow_y' ] . 'px ' . max( 0, (int) $s[ $p . '_shadow_blur' ] ) . 'px ' . (int) $s[ $p . '_shadow_spread' ] . 'px ' . cmm_shadow_color( $s, $p );
		}
	}
	return $vars + cmm_button_icon_vars( $s );
}

/**
 * The colour of the text of a kind of buttons in each state (Basics → Buttons; empty: the design's).
 *
 * @param array  $s Settings.
 * @param string $p btn1 | btn2.
 * @return array normal | hover | active => colour.
 */
function cmm_button_text_colors( $s, $p ) {
	$std  = 'btn1' === $p ? '#ffffff' : ( cmm_sanitize_color( isset( $s['accent_color'] ) ? $s['accent_color'] : '' ) ? cmm_sanitize_color( $s['accent_color'] ) : '#b5651d' );
	$out  = array();
	$prev = $std;
	foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) {
		$c          = cmm_sanitize_color( isset( $s[ $p . '_color' . $sfx ] ) ? $s[ $p . '_color' . $sfx ] : '' );
		$prev       = $c ? $c : $prev;
		$out[ $st ] = $prev;
	}
	return $out;
}

/**
 * Basics → Buttons → Image: the icon of each kind of buttons as CSS variables (the design's CSS draws it before or
 * after the text, --cmm-b1i-… / --cmm-b2i-…): the icon in each state as a picture in its colour (the text's when
 * empty), on each screen shown or not, its side, size, corners and padding; its background in each state. No icon,
 * or off on every screen: none.
 *
 * @param array $s Settings.
 * @return array CSS variable => value.
 */
function cmm_button_icon_vars( $s ) {
	$vars = array();
	foreach ( array( 'btn1' => 'b1i', 'btn2' => 'b2i' ) as $p => $v ) {
		$own = isset( $s[ $p . '_icon_kind' ] ) && 'image' === $s[ $p . '_icon_kind' ];
		$svg = ! $own && isset( $s[ $p . '_icon' ] ) && '' !== (string) $s[ $p . '_icon' ] ? cmm_tabicon_path( $s[ $p . '_icon_svg' ] ) : null;
		$pic = $own && ! empty( $s[ $p . '_icon_img' ] ) ? (string) wp_get_attachment_image_url( (int) $s[ $p . '_icon_img' ], 'thumbnail' ) : '';
		$on  = cmm_dev_bools( isset( $s[ $p . '_icon_on' ] ) ? $s[ $p . '_icon_on' ] : 0 );
		if ( ( ! $svg && '' === $pic ) || ! in_array( true, $on, true ) ) {
			continue;
		}
		$txt  = cmm_button_text_colors( $s, $p );
		if ( '' !== $pic ) {
			// An own picture: the same in every state, whole in the box of its size (its own colours).
			$vars[ '--cmm-' . $v . '-u' ]  = 'url("' . esc_url_raw( $pic ) . '")';
			$vars[ '--cmm-' . $v . '-bs' ] = 'contain';
			$svg                           = null;
		}
		$ownc = cmm_sanitize_color( isset( $s[ $p . '_icon_color' ] ) ? $s[ $p . '_icon_color' ] : '' );
		foreach ( array( 'normal' => array( '', '' ), 'hover' => array( '_hover', 'h' ), 'active' => array( '_active', 'a' ) ) as $st => $one ) {
			// Its colour: its own in that state, else its own normal one, else the colour of the text in that state.
			$c    = cmm_sanitize_color( isset( $s[ $p . '_icon_color' . $one[0] ] ) ? $s[ $p . '_icon_color' . $one[0] ] : '' );
			$fill = $c ? $c : ( $ownc ? $ownc : $txt[ $st ] );
			if ( $svg ) {
				$vars[ '--cmm-' . $v . '-u' . $one[1] ] = 'url("data:image/svg+xml,' . rawurlencode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . (int) $svg[0] . ' ' . (int) $svg[1] . '"><path fill="' . $fill . '" d="' . $svg[2] . '"/></svg>' ) . '")';
			}
			$bg = cmm_sanitize_color( isset( $s[ $p . '_icon_bg' . $one[0] ] ) ? $s[ $p . '_icon_bg' . $one[0] ] : '' );
			if ( $bg ) {
				$vars[ '--cmm-' . $v . '-bg' . $one[1] ] = $bg;
			}
		}
		foreach ( $on as $dev => $yes ) {
			$vars[ '--cmm-' . $v . '-dsp-' . $dev ] = $yes ? 'block' : 'none';
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$pos = cmm_dev_values( isset( $s[ $p . '_icon_pos' ] ) ? $s[ $p . '_icon_pos' ] : '' )[ $dev ];
			if ( in_array( $pos, array( 'left', 'right' ), true ) ) {
				$vars[ '--cmm-' . $v . '-o-' . $dev ] = 'right' === $pos ? '2' : '-1';
			}
			foreach ( array( 'size' => array( 's', 8, 64 ), 'radius' => array( 'r', 0, 100 ), 'pad' => array( 'p', 0, 40 ) ) as $k => $lim ) {
				$n = cmm_dev_values( isset( $s[ $p . '_icon_' . $k ] ) ? $s[ $p . '_icon_' . $k ] : '' )[ $dev ];
				if ( is_numeric( $n ) ) {
					$vars[ '--cmm-' . $v . '-' . $lim[0] . '-' . $dev ] = max( $lim[1], min( $lim[2], (int) $n ) ) . 'px';
				}
			}
		}
	}
	return $vars;
}

/**
 * The choices of a button's width on each screen (cmm_dev_width_values()):
 * Default is '' on the computer and “auto” on a tablet / phone, where an
 * empty value is as the larger screen.
 *
 * @return array value => text.
 */
function cmm_btn_widths() {
	return array(
		''     => 'Default',
		'auto' => 'Default',
		'full' => __( 'Full width', 'restaurant-menu-manager' ),
	);
}

/**
 * The cart's panel as the design draws it (empty box settings: these).
 *
 * @return array
 */
function cmm_cartv_look() {
	return array(
		'margin'  => array( 0, 0, 0, 0 ),
		'border'  => array( 0, 0, 0, 0 ),
		'padding' => array( 0, 0, 0, 0 ),
		'radius'  => array( 0, 0, 0, 0 ),
	);
}

/**
 * The look of the cart (Appearance → Cart → Look of the cart) as CSS
 * variables and classes of its wrapper – only what is set, the rest as the
 * design.
 *
 * @param array $s Settings.
 * @return array [ CSS variable => value, classes ].
 */
function cmm_cartv_css( $s ) {
	$vars = array();
	$cls  = '';
	foreach ( array( 'cmm_cartv_panel_css', 'cmm_cartv_lines_css', 'cmm_cartv_box_css', 'cmm_cartv_btn_css' ) as $part ) {
		list( $v, $c ) = $part( $s );
		$vars           = array_merge( $vars, $v );
		$cls           .= $c;
	}
	return array( $vars, $cls );
}

/**
 * The cart's panel: its width on each screen, side, colours, the title, the lines' widths.
 *
 * @param array $s Settings.
 * @return array [ CSS variable => value, classes ].
 */
function cmm_cartv_panel_css( $s ) {
	$vars = array();
	$cls  = '';
	$col  = static function ( $k ) use ( $s ) {
		return isset( $s[ $k ] ) ? cmm_sanitize_color( $s[ $k ] ) : '';
	};
	$px   = static function ( $k, $min, $max ) use ( $s ) {
		return isset( $s[ $k ] ) && is_numeric( $s[ $k ] ) && '' !== trim( (string) $s[ $k ] ) ? max( $min, min( $max, (int) $s[ $k ] ) ) . 'px' : '';
	};
	// The panel: its width on each screen, side, background, the page under it.
	$w = cmm_dev_values( $s['cartv_width'] );
	if ( '' !== implode( '', $w ) ) {
		foreach ( cmm_dev_chain( $w, '' ) as $dev => $n ) {
			if ( is_numeric( $n ) ) {
				$vars[ '--cmm-cv-w-' . $dev ] = max( 260, min( 1600, (int) $n ) ) . 'px';
			}
		}
	}
	if ( 'left' === $s['cartv_side'] ) {
		$cls                  .= ' cmm-cart--left';
		$vars['--cmm-cv-from'] = '-100%';
	}
	foreach ( array( 'cartv_bg' => 'bg', 'cartv_overlay' => 'ov', 'cartv_border_color' => 'bc', 'cartv_head_bg' => 'hbg', 'cartv_name_color' => 'nc', 'cartv_price_color' => 'pc', 'cartv_total_color' => 'gc', 'cartv_foot_bg' => 'fbg', 'cartv_dline_color' => 'dlc', 'cartv_tline_color' => 'tlc' ) as $k => $v ) {
		$c = $col( $k );
		if ( $c ) {
			$vars[ '--cmm-cv-' . $v ] = $c;
		}
	}
	$tc = $col( 'cartv_title_color' );
	if ( $tc ) {
		$vars['--cmm-cv-tc'] = $tc;
		$cls                .= ' has-cv-tc';
	}
	if ( 'center' === $s['cartv_title_align'] ) {
		$cls .= ' cmm-cart--title-center';
	}
	foreach ( array( 'cartv_dline_width' => array( 'dlw', 0, 20 ), 'cartv_tline_width' => array( 'tlw', 0, 20 ) ) as $k => $p ) {
		$v = $px( $k, $p[1], $p[2] );
		if ( '' !== $v ) {
			$vars[ '--cmm-cv-' . $p[0] ] = $v;
		}
	}
	return array( $vars, $cls );
}

/**
 * The cart: the photo of a dish on each screen (its size – empty: the larger screen's, the computer's 64 – and corners), the styles of the lines.
 *
 * @param array $s Settings.
 * @return array [ CSS variable => value, classes ].
 */
function cmm_cartv_lines_css( $s ) {
	$vars = array();
	$cls  = '';
	$is = cmm_dev_values( $s['cartv_img_size'] );
	if ( array_filter( $is, 'is_numeric' ) ) {
		foreach ( cmm_dev_chain( $is, '64' ) as $dev => $n ) {
			$vars[ '--cmm-cv-is-' . $dev ] = max( 32, min( 200, (int) $n ) ) . 'px';
		}
		$cls .= ' has-cv-is';
	}
	foreach ( cmm_dev_chain( cmm_dev_values( $s['cartv_img_radius'] ), '' ) as $dev => $n ) {
		if ( is_numeric( $n ) ) {
			$vars[ '--cmm-cv-ir-' . $dev ] = max( 0, min( 999, (int) $n ) ) . 'px';
		}
	}
	if ( in_array( $s['cartv_line_style'], array( 'dotted', 'dashed', 'none' ), true ) ) {
		$vars['--cmm-cv-ls'] = $s['cartv_line_style'];
	}
	if ( in_array( $s['cartv_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
		$vars['--cmm-cv-bs'] = $s['cartv_border_style'];
	}
	if ( in_array( $s['cartv_tline_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
		$vars['--cmm-cv-tls'] = $s['cartv_tline_style'];
	}
	if ( 'none' === $s['cartv_total_line'] ) {
		$cls .= ' has-cv-tl';
	}
	return array( $vars, $cls );
}

/**
 * Look of the cart → Button: the width of “Continue to order” on each screen (the computer's full width: the design's;
 * an empty tablet / phone: the larger screen's, in the CSS).
 *
 * @param array $s Settings.
 * @return array [ CSS variable => value, classes ].
 */
function cmm_cartv_btn_css( $s ) {
	$vars = array();
	foreach ( cmm_dev_values( isset( $s['cart_btn_full'] ) ? $s['cart_btn_full'] : '' ) as $dev => $one ) {
		if ( 'auto' === $one || ( 'full' === $one && 'd' !== $dev ) ) { // The computer's full width: the design's.
			$vars[ '--cmm-cob-w-' . $dev ] = 'auto' === $one ? 'auto' : '100%';
		}
	}
	return array( $vars, '' );
}

/**
 * The cart's box: only the groups set (the others stay as the design – e.g. the window's corners), the shadow.
 *
 * @param array $s Settings.
 * @return array [ CSS variable => value, classes ].
 */
function cmm_cartv_box_css( $s ) {
	$vars = array();
	$cls  = '';
	$css = cmm_box_css( $s, 'cartv', cmm_cartv_look() );
	foreach ( cmm_box_groups() as $g => $v ) {
		if ( ! cmm_box_set( $s[ 'cartv_' . $g ] ) ) {
			continue;
		}
		foreach ( $css[ $v ] as $dev => $one ) {
			$vars[ '--cmm-cv-' . $v . '-' . $dev ] = $one;
		}
		$cls .= ' has-cv-' . $v;
	}
	if ( ! empty( $s['cartv_shadow'] ) ) {
		$vars['--cmm-cv-sh'] = (int) $s['cartv_shadow_x'] . 'px ' . (int) $s['cartv_shadow_y'] . 'px ' . max( 0, (int) $s['cartv_shadow_blur'] ) . 'px ' . (int) $s['cartv_shadow_spread'] . 'px ' . cmm_shadow_color( $s, 'cartv' );
	}
	return array( $vars, $cls );
}
