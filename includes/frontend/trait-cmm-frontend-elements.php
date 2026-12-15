<?php
/**
 * The elements of WPBakery (CMM_WPBakery) as shortcodes: what each shows chosen with show="…" (a list), its own
 * CSS class with el_class="…". Also written by hand:
 *
 *   [cmm_menu id="5" show="name,dishes"]                 Menu: its parts, together or some of them.
 *   [cmm_category menu="5" id="1" show="name,dishes"]    Category: its photo, name, description and dishes.
 *   [cmm_complex id="9" show="image,name,dishes,price"]  Complex menu: its photo, name, description, dishes, price.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Elements {

	/**
	 * The own CSS class of a part (el_class, also class), made safe: '' or the classes with a space between.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	protected static function el_class( $atts ) {
		$raw = self::att( $atts, 'el_class' ) . ' ' . self::att( $atts, 'class' );
		$out = array();
		foreach ( preg_split( '/\s+/', trim( $raw ) ) as $one ) {
			$one = sanitize_html_class( $one );
			if ( '' !== $one ) {
				$out[ $one ] = $one;
			}
		}
		return implode( ' ', $out );
	}

	/**
	 * Parts drawn together (several of show="…"): in one block with the own class; without one, as they are.
	 *
	 * @param string $html The parts.
	 * @param array  $atts Attributes.
	 * @return string
	 */
	protected static function el_wrap( $html, $atts ) {
		$cls = self::el_class( $atts );
		return '' === $cls || '' === $html ? $html : '<div class="cmm-el ' . esc_attr( $cls ) . '">' . $html . '</div>';
	}

	/**
	 * What a part shows (show="name,dishes"): the ones known, in the order given by $known.
	 *
	 * @param array $atts  Attributes.
	 * @param array $known The parts it can show.
	 * @return string[]
	 */
	protected static function show_list( $atts, $known ) {
		$given = array_map( 'trim', explode( ',', strtolower( self::att( $atts, 'show' ) ) ) );
		$given = str_replace( array( 'photo', 'picture' ), 'image', $given );
		return array_values( array_intersect( $known, $given ) );
	}

	/**
	 * The attributes passed on to a part drawn inside another: without the own class (it is on the outer block).
	 *
	 * @param array $atts Attributes.
	 * @param array $more Its own.
	 * @return array
	 */
	protected static function el_inner( $atts, $more ) {
		unset( $atts['el_class'], $atts['class'], $atts['show'] );
		return array_merge( $atts, $more );
	}

	/**
	 * [cmm_menu id="5" show="image,name,description,search,catnav,filters,dishes"]: with the dishes, the whole
	 * menu with only the parts chosen; without them, the parts chosen one under the other.
	 *
	 * @param array $atts Attributes (id or menu).
	 * @return string
	 */
	protected static function menu_element( $atts ) {
		$show = self::show_list( $atts, array( 'image', 'name', 'description', 'search', 'catnav', 'filters', 'dishes' ) );
		$id   = self::att( $atts, 'id' );
		$yes  = static function ( $k ) use ( $show ) {
			return in_array( $k, $show, true ) ? 'yes' : 'no';
		};
		if ( in_array( 'dishes', $show, true ) ) {
			$inner = self::el_inner(
				$atts,
				array(
					'title'    => $yes( 'name' ),
					'intro'    => $yes( 'description' ),
					'menu_img' => $yes( 'image' ),
					'search'   => $yes( 'search' ),
					'nav'      => $yes( 'catnav' ),
					'filters'  => $yes( 'filters' ),
				)
			);
			return self::el_wrap( self::shortcode( $inner ), $atts );
		}
		$out = '';
		foreach ( $show as $part ) {
			if ( in_array( $part, array( 'image', 'name', 'description' ), true ) ) {
				$out .= self::shortcode_menu_info( self::el_inner( $atts, array( 'menu' => $id, 'show' => $part ) ) );
			} elseif ( 'search' === $part ) {
				$out .= self::shortcode_search( self::el_inner( $atts, array() ) );
			} elseif ( 'catnav' === $part ) {
				$out .= self::shortcode_categories( self::el_inner( $atts, array( 'menu' => $id ) ) );
			} else {
				$out .= self::shortcode_filters( self::el_inner( $atts, array() ) );
			}
		}
		return self::el_wrap( $out, $atts );
	}

	/**
	 * [cmm_category menu="5" id="1" show="image,name,description,dishes"]: with the dishes, the category of that
	 * menu as on the page (its photo, name and description as chosen); without them, the parts chosen one under the
	 * other. One part (show="name" from before): as it was.
	 *
	 * @param array $atts Attributes.
	 * @param array $cat  The category.
	 * @return string
	 */
	protected static function category_element( $atts, $cat ) {
		$show = self::show_list( $atts, array( 'image', 'name', 'description', 'dishes' ) );
		if ( in_array( 'dishes', $show, true ) ) {
			$menu = absint( self::att( $atts, 'menu' ) );
			if ( ! $menu ) {
				return self::part_notice( __( 'the dishes of a category need its menu: [cmm_category menu="…" id="…" show="dishes"].', 'restaurant-menu-manager' ) . self::menus_now() );
			}
			$yes   = static function ( $k ) use ( $show ) {
				return in_array( $k, $show, true ) ? 'yes' : 'no';
			};
			$inner = self::el_inner(
				$atts,
				array(
					'menu'      => (string) $menu,
					'category'  => (string) $cat['id'],
					'cat_image' => $yes( 'image' ),
					'cat_desc'  => $yes( 'description' ),
					'heading'   => $yes( 'name' ),
				)
			);
			unset( $inner['id'] );
			return self::el_wrap( self::shortcode_dishes( $inner ), $atts );
		}
		$out = '';
		foreach ( $show as $part ) {
			$out .= self::shortcode_category( self::el_inner( $atts, array( 'show' => 'image' === $part ? '' : $part ) ) );
		}
		return self::el_wrap( $out, $atts );
	}

	/**
	 * [cmm_complex id="9" show="image,name,description,dishes,price"]: a complex menu – with its dishes, as on the
	 * page with only the parts chosen; without them, the parts chosen one under the other (the price with “Add the
	 * menu”: [cmm_menu_price]).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_complex( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) ? self::att( $atts, 'id' ) : self::att( $atts, 'menu' ) );
		$menu = $id ? CMM_DB::menu( $id ) : null;
		if ( ! $menu || 'fixed' !== $menu['menu_type'] ) {
			return self::part_notice( __( 'give a complex menu: [cmm_complex id="…"].', 'restaurant-menu-manager' ) );
		}
		$show = '' === self::att( $atts, 'show' ) ? array( 'image', 'name', 'description', 'dishes', 'price' ) : self::show_list( $atts, array( 'image', 'name', 'description', 'dishes', 'price' ) );
		$yes  = static function ( $k ) use ( $show ) {
			return in_array( $k, $show, true ) ? 'yes' : 'no';
		};
		if ( in_array( 'dishes', $show, true ) ) {
			$inner = self::el_inner(
				$atts,
				array(
					'id'       => (string) $id,
					'title'    => $yes( 'name' ),
					'intro'    => $yes( 'description' ),
					'menu_img' => $yes( 'image' ),
					'price'    => $yes( 'price' ),
				)
			);
			unset( $inner['menu'] );
			return self::el_wrap( self::shortcode( $inner ), $atts );
		}
		$out = '';
		foreach ( $show as $part ) {
			$out .= 'price' === $part
				? self::shortcode_menu_price( self::el_inner( $atts, array( 'menu' => (string) $id ) ) )
				: self::shortcode_menu_info( self::el_inner( $atts, array( 'menu' => (string) $id, 'show' => $part ) ) );
		}
		return self::el_wrap( $out, $atts );
	}
}
