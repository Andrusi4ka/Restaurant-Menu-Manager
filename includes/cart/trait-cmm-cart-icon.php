<?php
/**
 * The cart: the cart icon and the buttons that open the cart.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Cart_Icon {

	/**
	 * What is shown next to the cart icon.
	 *
	 * @return array value => label.
	 */
	public static function icon_views() {
		return array(
			'icon' => __( 'Icon', 'restaurant-menu-manager' ),
			'text' => __( 'Text (like a normal menu item)', 'restaurant-menu-manager' ),
			'both' => __( 'Icon and text', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * The text of the cart (Settings, or “Cart” in the language of the website).
	 */
	public static function icon_text() {
		$t = trim( (string) cmm_settings()['cart_icon_text'] );
		return '' !== $t ? $t : __( 'Cart', 'restaurant-menu-manager' );
	}

	/**
	 * What is shown next to the cart icon or text.
	 *
	 * @return array value => label.
	 */
	public static function icon_shows() {
		return array(
			'count' => __( 'Number of dishes', 'restaurant-menu-manager' ),
			'total' => __( 'Sum', 'restaurant-menu-manager' ),
			'both'  => __( 'Number of dishes and sum', 'restaurant-menu-manager' ),
			'none'  => __( 'Nothing, only the icon', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * Icon options: the settings (Settings → Appearance → Cart), changed by the
	 * shortcode attributes view="icon|text|both", text="…",
	 * show="count|total|both|none", size="24" (px) and the older total="yes" (= both).
	 *
	 * @param array $atts Shortcode attributes.
	 * @return array { view, text, show, size }
	 */
	public static function icon_args( $atts = array() ) {
		$s    = cmm_settings();
		$atts = is_array( $atts ) ? $atts : array();
		// The settings on each screen (an empty tablet / phone: the larger screen's); an attribute: every screen.
		$view = cmm_dev_chain( $s['cart_icon_view'], 'icon' );
		$show = cmm_dev_chain( $s['cart_icon_show'], 'count' );
		$size = cmm_dev_chain( $s['cart_icon_size'], '22' );
		$one  = isset( $atts['show'] ) ? (string) $atts['show'] : '';
		if ( '' === $one && isset( $atts['total'] ) ) {
			$one = 'yes' === $atts['total'] ? 'both' : 'count';
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$view[ $dev ] = isset( self::icon_views()[ $view[ $dev ] ] ) ? $view[ $dev ] : 'icon';
			$show[ $dev ] = isset( self::icon_shows()[ $show[ $dev ] ] ) ? $show[ $dev ] : 'count';
			$size[ $dev ] = max( 14, min( 64, (int) $size[ $dev ] ? (int) $size[ $dev ] : 22 ) );
			if ( isset( self::icon_shows()[ $one ] ) ) {
				$show[ $dev ] = $one;
			}
			if ( isset( $atts['view'] ) && isset( self::icon_views()[ (string) $atts['view'] ] ) ) {
				$view[ $dev ] = (string) $atts['view'];
			}
			if ( isset( $atts['size'] ) && absint( $atts['size'] ) ) {
				$size[ $dev ] = max( 14, min( 64, absint( $atts['size'] ) ) );
			}
		}
		$text = isset( $atts['text'] ) ? trim( wp_strip_all_tags( (string) $atts['text'] ) ) : '';
		return array(
			'view' => $view,
			'text' => '' !== $text ? $text : self::icon_text(),
			'show' => $show,
			'size' => $size,
		);
	}

	/**
	 * The picture of the icon: the own image (Settings) or the standard cart.
	 *
	 * @param int $size Size in px.
	 */
	public static function icon_picture( $size ) {
		$id  = (int) cmm_settings()['cart_icon_img'];
		// “medium” (not cropped, up to 300 px): sharp on retina screens.
		$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		if ( $url ) {
			return '<img class="cmm-carticon__img" src="' . esc_url( $url ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" decoding="async">';
		}
		return self::svg( $size );
	}

	/**
	 * The cart icon with the number of dishes and/or the sum.
	 *
	 * @param array $atts Shortcode attributes (see icon_args()).
	 * @param bool  $menu In a menu of the theme: a link, styled by the theme like the other items.
	 */
	public static function icon_html( $atts = array(), $menu = false ) {
		if ( ! self::active() ) {
			return '';
		}
		$a = self::icon_args( $atts );
		// What is off on which screen (the design's CSS: .cmm-hide-d / -t / -m, .cmm-sr-…).
		$off = static function ( $test ) use ( $a ) {
			$out = array();
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				if ( ! $test( $a['view'][ $dev ], $a['show'][ $dev ] ) ) {
					$out[] = $dev;
				}
			}
			return $out;
		};
		$no_pic   = $off( function ( $v ) { return 'text' !== $v; } );
		$no_text  = $off( function ( $v ) { return 'icon' !== $v; } );
		$no_count = $off( function ( $v, $w ) { return in_array( $w, array( 'count', 'both' ), true ); } );
		$no_total = $off( function ( $v, $w ) { return in_array( $w, array( 'total', 'both' ), true ); } );
		// The number: on the corner of the picture, or after the text where there is no picture.
		$on_pic  = array_unique( array_merge( $no_pic, $no_count ) );
		$by_text = array_unique( array_merge( array_diff( array( 'd', 't', 'm' ), $no_pic ), $no_count ) );
		$html    = '';
		if ( count( $no_pic ) < 3 ) {
			$html .= '<span class="cmm-carticon__icon' . esc_attr( cmm_dev_classes( $no_pic ) ) . '" aria-hidden="true">' . self::icon_picture( $a['size']['d'] )
				. ( count( $on_pic ) < 3 ? '<span class="cmm-carticon__count' . esc_attr( cmm_dev_classes( array_diff( $on_pic, $no_pic ) ) ) . '" hidden></span>' : '' ) . '</span>';
		}
		// The text: only for screen readers where only the icon shows.
		$html .= '<span class="cmm-carticon__text' . esc_attr( 3 === count( $no_text ) ? ' cmm-sr' : cmm_dev_classes( $no_text, 'cmm-sr' ) ) . '">' . esc_html( $a['text'] ) . '</span>';
		if ( count( $by_text ) < 3 ) {
			$html .= '<span class="cmm-carticon__count cmm-carticon__count--text' . esc_attr( cmm_dev_classes( $by_text ) ) . '" hidden></span>';
		}
		if ( count( $no_total ) < 3 ) {
			$html .= '<span class="cmm-carticon__total' . esc_attr( cmm_dev_classes( $no_total ) ) . '"></span>';
		}
		$cls  = 'cmm-carticon cmm-carticon--' . $a['view']['d'] . ( $menu ? ' cmm-carticon--menu' : '' );
		$vars = '';
		foreach ( $a['size'] as $dev => $px ) {
			$vars .= '--cmm-icon-' . $dev . ':' . $px . 'px;';
		}
		return self::opener(
			$cls,
			$html,
			'',
			$menu,
			$vars
		);
	}

	/**
	 * [cmm_cart_icon view="icon|text|both" text="…" show="count|total|both|none" size="24"] – the cart icon (or text) anywhere.
	 *
	 * @param array $atts Attributes.
	 */
	public static function shortcode_icon( $atts ) {
		return self::icon_html( $atts );
	}

	/**
	 * Address of the page the cart icon and button lead to (Settings: “Goes
	 * to a page”), '' otherwise.
	 */
	public static function cart_page_url() {
		$s  = cmm_settings();
		$id = (int) $s['cart_page_id'];
		if ( 'page' !== $s['cart_click'] || ! $id || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		return (string) get_permalink( $id );
	}

	/**
	 * Button (or link) that opens the cart: at the side of the page or in a window (Settings → Appearance → Cart).
	 *
	 * @param string $cls  Class.
	 * @param string $html Contents.
	 * @param string $more Extra attributes.
	 * @param bool   $link A link (#) instead of a button when it opens the panel.
	 * @param string $vars More CSS variables.
	 */
	protected static function opener( $cls, $html, $more = '', $link = false, $vars = '' ) {
		$style = ' style="' . esc_attr( CMM_Frontend::style_vars() . $vars ) . '"' . $more;
		// Settings: “Goes to a page”. On that page itself cart.js scrolls to the cart instead.
		$page = self::cart_page_url();
		if ( '' !== $page ) {
			return '<a class="' . esc_attr( $cls ) . '"' . $style . ' href="' . esc_url( $page ) . '" data-cmm-page>' . $html . '</a>';
		}
		if ( $link ) {
			return '<a class="' . esc_attr( $cls ) . '"' . $style . ' href="#" role="button" data-cmm-open aria-haspopup="dialog">' . $html . '</a>';
		}
		return '<button type="button" class="' . esc_attr( $cls ) . '"' . $style . ' data-cmm-open aria-haspopup="dialog">' . $html . '</button>';
	}

	/**
	 * [cmm_cart_button float="yes|no"] – the button “Cart · 3 dishes · 1 250 kr”.
	 * float="yes": fixed at the bottom of the screen, shown when something is in the cart.
	 *
	 * @param array $atts Attributes.
	 */
	public static function shortcode_button( $atts ) {
		if ( ! self::active() ) {
			return '';
		}
		$atts  = shortcode_atts( array( 'float' => 'no' ), $atts, 'cmm_cart_button' );
		$float = 'yes' === $atts['float'];
		if ( $float ) {
			self::$float_done = true; // One floating button on a page.
		}
		$html  = '<span class="cmm-fab__icon" aria-hidden="true">' . self::svg( 22 ) . '</span>'
			. '<span class="cmm-fab__label">' . esc_html__( 'Cart', 'restaurant-menu-manager' ) . '</span>'
			. '<span class="cmm-fab__count"></span><span class="cmm-fab__total"></span>';
		return self::opener( 'cmm-fab ' . ( $float ? 'cmm-fab--float' : 'cmm-fab--inline' ), $html, $float ? ' hidden' : '' );
	}

	/**
	 * Cart in the menus of the theme (Appearance → Menus):
	 * an item with the title [cmm_cart_icon] or [cmm_cart_button] shows that shortcode.
	 *
	 * @param string  $html Item HTML (the link).
	 * @param WP_Post $item Menu item.
	 */
	public static function menu_item( $html, $item ) {
		if ( ! self::active() || ! is_object( $item ) ) {
			return $html;
		}
		$title = isset( $item->title ) ? trim( (string) $item->title ) : '';
		if ( preg_match( '/^\[cmm_cart_icon(\s[^\]]*)?\]$/', $title, $m ) ) {
			return self::icon_html( shortcode_parse_atts( isset( $m[1] ) ? $m[1] : '' ), true );
		}
		if ( preg_match( '/^\[cmm_cart_button(\s[^\]]*)?\]$/', $title ) ) {
			return do_shortcode( $title );
		}
		return $html;
	}

	/**
	 * The cart picture.
	 *
	 * @param int $size Size in px.
	 */
	public static function svg( $size ) {
		return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6 5 3H2"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg>';
	}
}
