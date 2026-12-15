<?php
/**
 * Front-end: the shortcodes of one dish, menu or category ([cmm_dish_info],
 * [cmm_menu_info], [cmm_category]).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Info {

	/**
	 * [cmm_dish_info id="11" show="image|name|description|price|add|ingredients|allergens|diets"]:
	 * one thing of a dish on its own, as on its card – e.g. your own layout. The
	 * price and “Add” of the menu given (menu="…") or the first one shown with
	 * it. Nothing to show (no photo, no description, a field turned off): nothing.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_dish_info( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) );
		if ( ! $id ) {
			return self::part_notice( __( 'give the dish: [cmm_dish_info id="…"].', 'restaurant-menu-manager' ) );
		}
		// Its menu: as given, else the first one shown with it, an ordinary one first (its price can differ
		// from menu to menu; a complex menu has no price of its own).
		$given = absint( self::att( $atts, 'menu' ) );
		$menu  = self::part_menu( $given ? $given : self::dish_menu( $id, true ) );
		$d     = null;
		foreach ( $menu ? CMM_Quote::catalogue( $menu ) : array() as $row ) {
			if ( (int) $row['id'] === $id ) {
				$d = $row;
				break;
			}
		}
		if ( ! $d ) {
			return self::part_notice( __( 'the dish is in no menu shown on the website.', 'restaurant-menu-manager' ) );
		}
		$mid   = (int) $menu['id'];
		$fixed = 'fixed' === $menu['menu_type'];
		$name  = cmm_t( $d['name'], "dish_{$id}_name" );
		$ico   = cmm_card_icons( $fixed );
		$show  = self::att( $atts, 'show' );
		$html  = '';
		switch ( $show ) {
			case 'name':
				$html = '<h3 class="cmm-dish__name">' . esc_html( $name ) . '</h3>';
				break;
			case 'description':
				$desc = cmm_t( $d['description'], "dish_{$id}_description" );
				$html = '' === trim( (string) $desc ) ? '' : '<div class="cmm-dish__desc">' . cmm_rich_html( $desc ) . '</div>';
				break;
			case 'price':
				// A complex menu has one price for the set ([cmm_menu_price]).
				if ( ! $fixed && '' !== (string) $d['price_label'] ) {
					$html = '<span class="cmm-dish__price">' . esc_html( $d['price_label'] ) . '</span>';
				}
				break;
			case 'add':
				// As on the card: the cart takes it (cart.js), wherever it is on the page.
				if ( ! $fixed && $menu['ordering'] && ( 'published' === $menu['status'] || cmm_can_manage() ) ) {
					$html = '<button type="button" class="cmm-btn cmm-btn--primary cmm-add" data-menu="' . esc_attr( $mid ) . '" data-id="' . esc_attr( $id ) . '" data-pp="' . ( in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ? 1 : 0 ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: dish */ __( 'Add %s', 'restaurant-menu-manager' ), $name ) ) . '">' . esc_html( cmm_add_label() ) . '</button>';
				}
				break;
			case 'ingredients':
				$ingr = cmm_t( $d['ingredients'], "dish_{$id}_ingredients" );
				$html = '' === trim( (string) $ingr ) ? '' : '<p class="cmm-dish__ingr"><span>' . esc_html__( 'Ingredients:', 'restaurant-menu-manager' ) . '</span> ' . esc_html( $ingr ) . '</p>';
				break;
			case 'allergens':
				if ( $d['allergens'] ) {
					$all  = cmm_allergens();
					$html = '<p class="cmm-dish__allergens' . ( 'text' === $ico ? '' : ' has-ico' ) . '"><span>' . esc_html__( 'Allergens:', 'restaurant-menu-manager' ) . '</span> ';
					foreach ( $d['allergens'] as $a ) {
						$html .= '<span class="cmm-allergen"' . ( 'icon' === $ico ? ' title="' . esc_attr( $all[ $a ] ) . '"' : '' ) . '>' . cmm_icon_label( $a, $all[ $a ], $ico ) . '</span> ';
					}
					$html .= '</p>';
				}
				break;
			case 'diets':
				// The diets, as on the card.
				$diets = cmm_diets();
				foreach ( $d['diets'] as $k ) {
					$html .= '<span class="cmm-diet cmm-diet--' . esc_attr( $k ) . ( 'text' === $ico ? '' : ' has-ico' ) . '"' . ( 'icon' === $ico ? ' title="' . esc_attr( $diets[ $k ] ) . '"' : '' ) . '>' . cmm_icon_label( $k, $diets[ $k ], $ico ) . '</span>';
				}
				$html = $html ? '<div class="cmm-dish__diets">' . $html . '</div>' : '';
				break;
			default:
				// On its own: the dish's name as its text.
				$show = 'image';
				$html = $d['image_id'] ? '<div class="cmm-dishinfo__img">' . wp_get_attachment_image( $d['image_id'], 'large', false, array( 'loading' => 'lazy', 'alt' => $name ) ) . '</div>' : '';
		}
		if ( '' === $html ) {
			return '';
		}
		return self::part_open( 'dish-info', $atts, 'cmm-part--dish-info-' . $show ) . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * The first menu shown on the website that has a dish (its card and its parts take it).
	 *
	 * @param int  $id    Dish.
	 * @param bool $plain An ordinary menu first (not a complex one), if there is one.
	 * @return int Menu id, 0 for none.
	 */
	protected static function dish_menu( $id, $plain = false ) {
		$found = 0;
		foreach ( self::visible_menus() as $m ) {
			foreach ( CMM_Quote::catalogue( $m ) as $d ) {
				if ( (int) $d['id'] === (int) $id ) {
					if ( ! $plain || 'fixed' !== $m['menu_type'] ) {
						return (int) $m['id'];
					}
					$found = $found ? $found : (int) $m['id'];
				}
			}
		}
		return $found;
	}

	/**
	 * [cmm_menu_info menu="1" show="image|name|description"]: one thing of a
	 * menu on its own – its picture (Menus → the menu → Picture of the menu),
	 * its name or its description – e.g. your own layout around [cmm_dishes].
	 * Nothing to show: nothing.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_menu_info( $atts ) {
		$atts = (array) $atts;
		$menu = self::part_menu( self::att( $atts, 'menu' ) );
		if ( ! $menu ) {
			return self::part_notice( __( 'give a menu shown on the website: [cmm_menu_info menu="…"].', 'restaurant-menu-manager' ) . self::menus_now() );
		}
		$mid  = (int) $menu['id'];
		$name = cmm_t( $menu['name'], "menu_{$mid}_name" );
		$show = self::att( $atts, 'show' );
		if ( 'name' === $show ) {
			$html = '<h2 class="cmm-title">' . esc_html( $name ) . '</h2>';
		} elseif ( 'description' === $show ) {
			if ( '' === trim( (string) $menu['description'] ) ) {
				return '';
			}
			$html = '<div class="cmm-intro">' . wp_kses_post( wpautop( cmm_t( $menu['description'], "menu_{$mid}_description" ) ) ) . '</div>';
		} else {
			$image = empty( $menu['settings']['image_id'] ) ? 0 : cmm_image_id( (int) $menu['settings']['image_id'] );
			if ( ! $image ) {
				return '';
			}
			// On its own: the menu's name as its text.
			$html = '<div class="cmm-menu__img">' . wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'alt' => $name ) ) . '</div>';
			$show = 'image';
		}
		return self::part_open( 'menu-info', $atts, 'cmm-part--menu-info-' . $show . ( 'name' === $show ? ' cmm-of-menu-' . $mid : '' ) ) . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
	}

	/**
	 * [cmm_category id="5" show="image|name|description"]: one thing of a
	 * category on its own – its picture (as set under Settings → Appearance),
	 * its name or its description – e.g. your own layout with the picture
	 * next to [cmm_dishes … category="5" heading="no" cat_image="no"]. What
	 * the shop changes in the category shows there. Nothing to show (no
	 * picture, no description, a hidden category for visitors): nothing.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public static function shortcode_category( $atts ) {
		$atts = (array) $atts;
		$id   = absint( self::att( $atts, 'id' ) );
		$cat  = $id ? CMM_DB::category( $id ) : null;
		if ( ! $cat ) {
			return self::part_notice( __( 'give a category: [cmm_category id="…"].', 'restaurant-menu-manager' ) );
		}
		if ( ! empty( $cat['is_hidden'] ) && ! cmm_can_manage() ) {
			return '';
		}
		// The element Category: several parts (show="image,name") or its dishes – together.
		$parts = self::show_list( $atts, array( 'image', 'name', 'description', 'dishes' ) );
		if ( count( $parts ) > 1 || in_array( 'dishes', $parts, true ) ) {
			return self::category_element( $atts, $cat );
		}
		$name = cmm_t( $cat['name'], "category_{$id}_name" );
		$show = self::att( $atts, 'show' );
		if ( 'name' === $show ) {
			$html = '<h2 class="cmm-cat__title">' . esc_html( $name ) . '</h2>';
		} elseif ( 'description' === $show ) {
			if ( '' === trim( (string) $cat['description'] ) ) {
				return '';
			}
			$html = '<div class="cmm-cat__desc">' . cmm_rich_html( cmm_t( $cat['description'], "category_{$id}_description" ) ) . '</div>';
		} else {
			$image = empty( $cat['image_id'] ) ? 0 : cmm_image_id( (int) $cat['image_id'] );
			if ( ! $image ) {
				return '';
			}
			// On its own: the category's name as its text.
			$html = '<div class="cmm-cat__img">' . wp_get_attachment_image( $image, 'large', false, array( 'loading' => 'lazy', 'alt' => $name ) + self::cat_crop( $cat, 'large' ) ) . '</div>';
			$show = 'image';
		}
		return self::part_open( 'category', $atts, 'cmm-part--category-' . $show . ( 'name' === $show ? ' cmm-of-cat-' . $id : '' ) ) . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above (cmm_rich_html(): wp_kses_post).
	}

	/**
	 * Category anchor id.
	 *
	 * @param int   $mid Menu id.
	 * @param array $cat Category.
	 */
	public static function cat_anchor( $mid, $cat ) {
		return 'meny-' . $mid . '-' . ( $cat['slug'] ? $cat['slug'] : 'kategori-' . $cat['id'] );
	}
}
