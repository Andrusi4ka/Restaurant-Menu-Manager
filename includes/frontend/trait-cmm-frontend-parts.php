<?php
/**
 * Front-end: the parts of a menu as shortcodes of their own (cmm_shortcodes())
 * and the menus they show. The dishes block ([cmm_dishes]) and the parts of
 * the same "group" (by default all on the page) work together: front.js takes
 * the search, category buttons, filters and menus from them as from its own.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Parts {

	/**
	 * ' data-group="…"' for a block that works together with the parts (none: '').
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	protected static function group_attr( $atts ) {
		if ( ! isset( $atts['group'] ) ) {
			return '';
		}
		return ' data-group="' . esc_attr( sanitize_key( (string) $atts['group'] ) ) . '"';
	}

	/**
	 * The opening of a part: the design's class and colours, so it looks as the menu.
	 *
	 * @param string $kind  search | categories | filters | menus | price.
	 * @param array  $atts  Attributes (group).
	 * @param string $class More classes.
	 * @return string
	 */
	protected static function part_open( $kind, $atts, $class = '' ) {
		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-front' );
		$atts['group'] = self::att( $atts, 'group' );
		$class .= 'link' === cmm_settings()['add_view'] ? ' cmm--add-link' : '';
		$class  = trim( $class . ' ' . self::el_class( $atts ) ); // Its own CSS class (el_class="…", the elements' field).
		return '<div class="cmm cmm-part cmm-part--' . esc_attr( $kind ) . ' cmm-design-' . esc_attr( cmm_design() ) . ( '' !== $class ? ' ' . esc_attr( $class ) : '' ) . '"' . self::group_attr( $atts ) . ' style="' . esc_attr( self::style_vars() ) . '">';
	}

	/**
	 * A menu for a part: shown on the website (an administrator: any, as the preview).
	 *
	 * @param mixed $id Menu id.
	 * @return array|null
	 */
	protected static function part_menu( $id ) {
		$menu = absint( $id ) ? CMM_DB::menu( absint( $id ) ) : null;
		if ( ! $menu ) {
			return null;
		}
		if ( cmm_can_manage() ) {
			return $menu;
		}
		return 'published' === $menu['status'] ? $menu : null;
	}

	/**
	 * For an administrator: what is wrong with a shortcode (visitors see nothing).
	 *
	 * @param string $text Message.
	 * @return string
	 */
	protected static function part_notice( $text ) {
		return cmm_can_manage() ? '<p class="cmm-admin-notice">Restaurant Menu Manager: ' . esc_html( $text ) . '</p>' : '';
	}

	/**
	 * Only some of the dishes (category, dish, limit of the shortcode).
	 * A chosen sub-category becomes a section of its own.
	 *
	 * @param array $sections Sections of sections().
	 * @param array $atts     Attributes.
	 * @return array
	 */
	protected static function pick_sections( $sections, $atts ) {
		$cats  = cmm_parse_ids( self::att( $atts, 'category' ) );
		$dish  = cmm_parse_ids( self::att( $atts, 'dish' ) );
		$limit = absint( self::att( $atts, 'limit' ) );
		if ( ! $cats && ! $dish && ! $limit ) {
			return $sections;
		}
		if ( $cats ) {
			$picked = array();
			foreach ( $sections as $sec ) {
				if ( in_array( (int) $sec['category']['id'], $cats, true ) ) {
					$picked[] = $sec;
					continue;
				}
				foreach ( $sec['children'] as $child ) {
					if ( in_array( (int) $child['category']['id'], $cats, true ) ) {
						$picked[] = array( 'category' => $child['category'], 'dishes' => $child['dishes'], 'children' => array() );
					}
				}
			}
			$sections = $picked;
		}
		$keep = static function ( $d ) use ( $dish ) {
			return ! $dish || in_array( (int) $d['id'], $dish, true );
		};
		$left = $limit ? $limit : PHP_INT_MAX;
		$out  = array();
		foreach ( $sections as $sec ) {
			$sec['dishes'] = array_slice( array_values( array_filter( $sec['dishes'], $keep ) ), 0, $left );
			$left         -= count( $sec['dishes'] );
			$children      = array();
			foreach ( $sec['children'] as $child ) {
				$child['dishes'] = array_slice( array_values( array_filter( $child['dishes'], $keep ) ), 0, max( 0, $left ) );
				$left           -= count( $child['dishes'] );
				if ( $child['dishes'] ) {
					$children[] = $child;
				}
			}
			$sec['children'] = $children;
			if ( $sec['dishes'] || $sec['children'] ) {
				$out[] = $sec;
			}
			if ( $left <= 0 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * The menus as tabs (“All · Breakfast · Lunch …”), for several menus.
	 * Buttons with a picture (Settings → Appearance → Choosing a menu): the
	 * picture of the menu before its name, the size and shape as set; a menu
	 * without a picture only its name, “All” four small squares.
	 *
	 * @param array $top  Menus.
	 * @param bool  $jump Buttons going to the menu on the page ([cmm_menus menus="…"]).
	 * @param bool  $pics Buttons with a picture.
	 * @param array $off  The screens without it (cmm_menu_pics_off()).
	 * @return string
	 */
	protected static function menu_tabs( $top, $jump = false, $pics = false, $off = array() ) {
		$s = cmm_settings();
		// Style of the menu choice tabs → Image → Icon: one icon instead of the menu pictures, on the same screens.
		$icon = '';
		if ( 'icon' === $s['tabimg_kind'] ) {
			$icon = $pics ? cmm_tabicon_html( $s ) : '';
			$pics = false;
		}
		$cls   = self::tabs_classes() . ( $pics ? ' cmm-nav--pics cmm-nav--pics-dev' . cmm_dev_classes( $off, 'cmm-nav--nopics' ) : '' );
		$style = '';
		if ( $pics ) {
			// The picture's size and shape on each screen (empty: as the larger one).
			$img   = cmm_dev_chain( $s['menunav_img'], '32' );
			$shape = cmm_dev_chain( $s['menunav_shape'], 'round' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$style .= '--cmm-chip-img-' . $dev . ':' . max( 20, min( 64, (int) $img[ $dev ] ) ) . 'px;--cmm-chip-r-' . $dev . ':' . ( 'rounded' === $shape[ $dev ] ? '22%' : '50%' ) . ';';
			}
			// Image → the menu picture: its place, its own corners (else the shape), padding, background in each state.
			$style .= self::tabpic_vars( $s );
			$cls   .= '' !== cmm_sanitize_color( $s['menunav_bg'] ) . cmm_sanitize_color( $s['menunav_bg_hover'] ) . cmm_sanitize_color( $s['menunav_bg_active'] ) ? ' has-tpbg' : '';
		}
		$style .= self::tabs_vars();
		// Style of the menu choice tabs → Block: the block round all the tabs.
		$box    = self::tabsbox_look( $s );
		$cls   .= $box[0];
		$style .= $box[1];
		// The icon: on every tab (before the name; CSS puts it at the left or the right), not on the screens without it.
		if ( '' !== $icon ) {
			$cls   .= ' has-tabicon' . cmm_dev_classes( $off, 'cmm-nav--noicon' );
			$style .= self::tabicon_vars( $s );
		}
		$name = static function ( $text, $pic ) use ( $pics, $icon ) {
			return $icon . ( $pics ? $pic . '<span class="cmm-chip__name">' . esc_html( $text ) . '</span>' : esc_html( $text ) );
		};
		$out = '<nav class="cmm-nav cmm-nav--menus ' . esc_attr( $cls ) . '" style="' . esc_attr( $style ) . '" aria-label="' . esc_attr__( 'Menus', 'restaurant-menu-manager' ) . '">' . ( $jump ? '' : '<button type="button" class="cmm-chip is-active" data-menu-filter="" aria-pressed="true">' . $name( __( 'All', 'restaurant-menu-manager' ), $pics ? self::chip_pic( 0, '', true ) : '' ) . '</button>' );
		foreach ( $top as $m ) {
			$label = cmm_t( $m['name'], "menu_{$m['id']}_name" );
			$image = $pics && ! empty( $m['settings']['image_id'] ) ? cmm_image_id( (int) $m['settings']['image_id'] ) : 0;
			$pic   = $image ? self::chip_pic( $image, $label ) : '';
			// A button, not a “#” link: some themes (e.g. TheFox) scroll the page to every “#” link clicked.
			$out .= '<button type="button" class="cmm-chip"' . ( $jump ? ' data-menu-jump="' . esc_attr( $m['id'] ) . '"' : ' data-menu-filter="' . esc_attr( $m['id'] ) . '" aria-pressed="false"' ) . '>' . $name( $label, $pic ) . '</button>';
		}
		return $out . '</nav>';
	}

	/**
	 * The menu picture of the menu tabs (Image → Menu picture) as CSS variables: its side, padding and own corners on
	 * each screen (an empty tablet or phone: the larger screen's, in the CSS), its background in each state.
	 *
	 * The category tabs' (catnav_…): the same.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix of the keys: menunav_ | catnav_.
	 * @return string
	 */
	protected static function tabpic_vars( $s, $p = 'menunav_' ) {
		$css = '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$pos  = cmm_dev_values( $s[ $p . 'pos' ] )[ $dev ];
			$css .= in_array( $pos, array( 'left', 'right' ), true ) ? '--cmm-tp-o-' . $dev . ':' . ( 'right' === $pos ? '1' : '-1' ) . ';' : '';
			$pad  = cmm_dev_values( $s[ $p . 'pad' ] )[ $dev ];
			$css .= is_numeric( $pad ) ? '--cmm-tp-p-' . $dev . ':' . max( 0, min( 40, (int) $pad ) ) . 'px;' : '';
		}
		// Its own corners over the shape's (an empty tablet / phone: the larger screen's own, else the shape).
		foreach ( cmm_dev_chain( cmm_dev_values( $s[ $p . 'radius' ] ), '' ) as $dev => $r ) {
			$css .= is_numeric( $r ) ? '--cmm-chip-r-' . $dev . ':' . max( 0, min( 100, (int) $r ) ) . 'px;' : '';
		}
		foreach ( array( '' => '', '_hover' => 'h', '_active' => 'a' ) as $sfx => $st ) {
			$c    = cmm_sanitize_color( $s[ $p . 'bg' . $sfx ] );
			$css .= '' !== $c ? '--cmm-tp-' . $st . 'bg:' . $c . ';' : '';
		}
		return $css;
	}

	/**
	 * The icon of the menu tabs as CSS variables: its side, size, corners and padding on each screen (an empty tablet
	 * or phone: the larger screen's, in the CSS), its colour and background in each state. The category tabs'
	 * (chipicon_…): the same.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix of the keys: tabicon_ | chipicon_.
	 * @return string
	 */
	protected static function tabicon_vars( $s, $p = 'tabicon_' ) {
		$css = '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$pos = cmm_dev_values( $s[ $p . 'pos' ] )[ $dev ];
			$css .= in_array( $pos, array( 'left', 'right' ), true ) ? '--cmm-ti-o-' . $dev . ':' . ( 'right' === $pos ? '1' : '-1' ) . ';' : '';
			foreach ( array( 'size' => 's', 'radius' => 'r', 'pad' => 'p' ) as $k => $v ) {
				$n    = cmm_dev_values( $s[ $p . $k ] )[ $dev ];
				$css .= is_numeric( $n ) ? '--cmm-ti-' . $v . '-' . $dev . ':' . max( 0, min( 100, (int) $n ) ) . 'px;' : '';
			}
		}
		foreach ( array( 'color' => 'c', 'bg' => 'bg' ) as $k => $v ) {
			foreach ( array( '' => '', '_hover' => 'h', '_active' => 'a' ) as $sfx => $st ) {
				$c    = cmm_sanitize_color( $s[ $p . $k . $sfx ] );
				$css .= '' !== $c ? '--cmm-ti-' . $st . $v . ':' . $c . ';' : '';
			}
		}
		return $css;
	}

	/**
	 * [cmm_menu id="1"]: the whole menu, as [catalog_commerce] (menu="1" works too).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menu( $atts ) {
		$atts = (array) $atts;
		if ( ! isset( $atts['id'] ) && isset( $atts['menu'] ) ) {
			$atts['id'] = $atts['menu'];
		}
		if ( '' !== self::att( $atts, 'show' ) ) {
			return self::menu_element( $atts ); // The element Menu: only the parts chosen.
		}
		return self::el_wrap( self::shortcode( $atts ), $atts );
	}

	/**
	 * [cmm_dishes menu="1" category="5" dish="3,7" limit="6"
	 * layout="grid" images="yes" order="yes" price="yes" group=""]: the dish
	 * cards only. Without menu: all menus shown on the website, chosen with
	 * [cmm_menus]. Search, categories and filters: [cmm_search],
	 * [cmm_categories], [cmm_filters] (the same group).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_dishes( $atts ) {
		$atts  = (array) $atts;
		$given = array_intersect_key( $atts, array_flip( array( 'layout', 'images', 'order', 'price', 'category', 'dish', 'limit', 'title', 'intro', 'legend', 'schema', 'print', 'heading', 'cat_image', 'cat_desc', 'more' ) ) );
		return self::el_wrap( self::shortcode(
			array_merge(
				array(
					'id'      => isset( $atts['menu'] ) ? $atts['menu'] : ( isset( $atts['id'] ) ? $atts['id'] : '' ),
					'title'   => 'no',
					'intro'   => 'no',
					'search'  => 'no',
					'filters' => 'no',
					'nav'     => 'no',
					'legend'  => 'no',
					'menus'   => 'none',
					'group'   => self::att( $atts, 'group' ),
				),
				$given
			)
		), $atts );
	}

	/**
	 * [cmm_dish id="12" menu="1"]: one dish card. Without menu: the first
	 * menu shown on the website that has the dish.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_dish( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) );
		if ( ! $id ) {
			return self::part_notice( __( 'give the dish: [cmm_dish id="…"].', 'restaurant-menu-manager' ) );
		}
		$menu = absint( self::att( $atts, 'menu' ) );
		$menu = $menu ? $menu : self::dish_menu( $id );
		if ( ! $menu ) {
			return self::part_notice( __( 'the dish is in no menu shown on the website.', 'restaurant-menu-manager' ) );
		}
		unset( $atts['id'] );
		return self::shortcode_dishes( array_merge( array( 'schema' => 'no' ), $atts, array( 'menu' => $menu, 'dish' => $id, 'category' => '', 'limit' => '' ) ) );
	}

	/**
	 * [cmm_search group=""]: the search field (Settings → Appearance → Search).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_search( $atts ) {
		$atts = (array) $atts;
		return self::part_open( 'search', $atts ) . self::search_html( 'cmm-part-' . ( ++self::$instance ) ) . '</div>';
	}

	/**
	 * [cmm_filters group=""]: the diet buttons and the allergy filter.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_filters( $atts ) {
		$atts = (array) $atts;
		$filters = self::filters_html( cmm_diets(), cmm_allergens() );
		return '' === $filters ? self::part_notice( __( 'the filters are turned off (Settings → Appearance → Filters).', 'restaurant-menu-manager' ) ) : self::part_open( 'filters', $atts ) . $filters . '</div>';
	}

	/**
	 * [cmm_categories menu="1" layout="row|column" group=""]: the category
	 * buttons of a menu (“All · Starters · Mains …”); column: one under
	 * another, e.g. in a sidebar.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_categories( $atts ) {
		$atts = (array) $atts;
		$menu = self::part_menu( self::att( $atts, 'menu' ) ? self::att( $atts, 'menu' ) : self::att( $atts, 'id' ) );
		if ( ! $menu ) {
			return self::part_notice( __( 'give a menu shown on the website: [cmm_categories menu="…"].', 'restaurant-menu-manager' ) . self::menus_now() );
		}
		if ( 'fixed' === $menu['menu_type'] ) {
			return ''; // A complex menu: one list, no categories to choose.
		}
		$sections = self::sections( $menu, CMM_Quote::catalogue( $menu ) );
		$mid      = (int) $menu['id'];
		$column   = 'column' === self::att( $atts, 'layout' );
		// Staying at the top: the buttons themselves; pictures: a small copy of them (front.js setupCompact()).
		$sticky   = empty( cmm_settings()['cat_sticky'] ) || $column ? '' : ( 'images' === cmm_cat_view() ? ' cmm-part--sticktiles' : ' cmm-part--sticky' );
		$classes  = trim( ( $column ? 'cmm-part--column' : '' ) . $sticky );
		return self::part_open( 'categories', $atts, $classes ) . self::category_nav( $mid, $sections, self::sub_menus( $menu ) ) . '</div>';
	}

	/**
	 * [cmm_menus view="tabs|images" group=""]: the menus to choose one, for
	 * [cmm_dishes] without menu (all menus).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menus( $atts ) {
		$atts = (array) $atts;
		// menus="28,29": the cards of these menus only (in this order, sub-menus too), no “All”; a click goes
		// down to the menu on the same page ([cmm_dishes menu="28"] …) instead of choosing it.
		$only = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', self::att( $atts, 'menus' ) ) ) ) ) );
		if ( $only ) {
			$shown = self::visible_menus();
			$top   = array();
			foreach ( $only as $id ) {
				if ( isset( $shown[ $id ] ) ) {
					$top[] = $shown[ $id ];
				}
			}
			if ( ! $top ) {
				return self::part_notice( __( 'none of the menus given is shown on the website: [cmm_menus menus="…"].', 'restaurant-menu-manager' ) );
			}
			$view = in_array( self::att( $atts, 'view' ), array( 'tabs', 'chips', 'images' ), true ) ? self::att( $atts, 'view' ) : cmm_settings()['menus_nav'];
			self::hint_choice( $atts, $top, true );
			return self::part_open( 'menus', $atts, self::menus_stick_class( 'images' === $view ) ) . ( 'images' === $view ? self::menu_tiles( $top, true ) : self::menu_tabs( $top, true, cmm_menu_pics( $view ), cmm_menu_pics_off( $view ) ) ) . '</div>';
		}
		$top  = array_values(
			array_filter(
				self::visible_menus(),
				static function ( $m ) {
					return ! $m['parent_id'];
				}
			)
		);
		if ( count( $top ) < 2 ) {
			return self::part_notice( __( 'fewer than two menus are shown on the website: nothing to choose.', 'restaurant-menu-manager' ) );
		}
		$view = in_array( self::att( $atts, 'view' ), array( 'tabs', 'chips', 'images' ), true ) ? self::att( $atts, 'view' ) : cmm_settings()['menus_nav'];
		$jump = 'anchor' === cmm_menu_mode(); // Choosing a menu → Behaviour: scroll to the menu (all stay), no “All”.
		self::hint_choice( $atts, $top, $jump );
		return self::part_open( 'menus', $atts, self::menus_stick_class( 'images' === $view ) ) . ( 'images' === $view ? self::menu_tiles( $top, $jump ) : self::menu_tabs( $top, $jump, cmm_menu_pics( $view ), cmm_menu_pics_off( $view ) ) ) . '</div>';
	}

	/**
	 * The classes of the menu choice staying at the top while scrolling (Choosing a menu → Behaviour): the tabs
	 * themselves, the pictures a small copy of them (front.js setupCompact()); its own space above (--cmm-mtop-…).
	 *
	 * @param bool $images The menus as pictures.
	 * @return string
	 */
	protected static function menus_stick_class( $images ) {
		if ( empty( cmm_settings()['menunav_sticky'] ) ) {
			return '';
		}
		return ( $images ? ' cmm-part--sticktiles' : ' cmm-part--sticky' ) . ( cmm_menu_offsets() ? ' has-menutop' : '' );
	}

	/**
	 * [cmm_menu_price menu="1"]: a complex menu's price and “Add the menu”
	 * (then [cmm_dishes menu="1" price="no"] for its dishes).
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menu_price( $atts ) {
		$atts = (array) $atts;
		$menu = self::part_menu( self::att( $atts, 'menu' ) ? self::att( $atts, 'menu' ) : self::att( $atts, 'id' ) );
		if ( ! $menu || 'fixed' !== $menu['menu_type'] ) {
			return self::part_notice( __( 'give a complex menu (fixed price) shown on the website: [cmm_menu_price menu="…"].', 'restaurant-menu-manager' ) );
		}
		$ordering = $menu['ordering'] && 'no' !== self::att( $atts, 'order' ) && ( 'published' === $menu['status'] || cmm_can_manage() );
		return self::part_open( 'price', $atts ) . self::fixed_block( $menu, cmm_settings(), $ordering ) . '</div>';
	}

	/**
	 * Menus that are shown on the website: the published ones.
	 *
	 * @return array id => menu, in the order of the menus page.
	 */
	protected static function visible_menus() {
		$out = array();
		foreach ( CMM_DB::menus() as $m ) {
			if ( 'published' === $m['status'] ) {
				$out[ (int) $m['id'] ] = $m;
			}
		}
		return $out;
	}

	/**
	 * The shown menus inside a menu (“Breakfasts” → the complex breakfasts).
	 *
	 * @param int   $parent  Menu id.
	 * @param array $visible visible_menus().
	 * @return array
	 */
	protected static function child_menus( $parent, $visible ) {
		return array_values(
			array_filter(
				$visible,
				static function ( $m ) use ( $parent ) {
					return (int) $m['parent_id'] === (int) $parent;
				}
			)
		);
	}

	/**
	 * The shown menus inside a top menu (a menu inside another has none).
	 *
	 * @param array $menu Menu.
	 * @return array
	 */
	protected static function sub_menus( $menu ) {
		return $menu['parent_id'] ? array() : self::child_menus( $menu['id'], self::visible_menus() );
	}
}
