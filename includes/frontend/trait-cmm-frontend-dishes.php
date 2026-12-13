<?php
/**
 * Front-end: the list of dishes and its structured data (JSON-LD).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Dishes {

	/**
	 * Render a list of dishes.
	 *
	 * @param array $dishes   Dishes.
	 * @param array $menu     Menu.
	 * @param array $top      Top category.
	 * @param int   $hlevel   Heading level for dish names.
	 * @param bool  $images   Show images.
	 * @param bool  $ordering Ordering on.
	 * @param bool  $prices   Show prices.
	 */
	protected static function render_dishes( $dishes, $menu, $top, $hlevel, $images, $ordering, $prices ) {
		if ( ! $dishes ) {
			return;
		}
		$allergen = cmm_allergens();
		$diets    = cmm_diets();
		$mid      = (int) $menu['id'];
		$fixed    = 'fixed' === $menu['menu_type'];
		$choose   = $fixed && $ordering && cmm_menu_choice( $menu ); // A menu put together: “Choose” on each dish.
		$h        = 'h' . $hlevel;
		$catname  = cmm_search_key( cmm_t( $top['name'], "category_{$top['id']}_name" ) );
		$look     = array_flip( (array) cmm_settings()['search_in'] ); // Where the search looks.
		$card_ico = cmm_card_icons( $fixed ); // A complex menu: its own (Content of the dishes → Text).
		// By “Add” on the card (Content of the cards → Button), as in the dish window: − 1 + and a “Cart” button. Only by the
		// “Add” button with its text: not with the round “+” on the photo (a dish without a photo then gets “Add” alone).
		$cs        = cmm_settings();
		$text_add  = $ordering && ! $fixed && ! self::$plus;
		$card_qty  = $text_add && ! empty( $cs['card_qty'] );
		$card_cart = $text_add && ! empty( $cs['cart_card_button'] ) && CMM_Cart::active()
			? '<button type="button" class="cmm-btn cmm-dish__cart" data-cmm-open>' . ( empty( $cs['card_cart_icon'] ) ? '' : '<span class="cmm-dish__cartico" aria-hidden="true">' . CMM_Cart::icon_picture( 18 ) . '</span>' ) . esc_html__( 'Cart', 'restaurant-menu-manager' ) . '</button>'
			: '';

		$o = compact( 'allergen', 'diets', 'mid', 'fixed', 'choose', 'h', 'catname', 'look', 'card_ico', 'card_qty', 'card_cart', 'images', 'ordering', 'prices' );

		echo '<ul class="cmm-dishes">';
		foreach ( $dishes as $d ) {
			self::render_dish( $d, $o );
		}
		echo '</ul>';
	}

	/**
	 * One dish card of the list.
	 *
	 * @param array $d Dish.
	 * @param array $o The options of the list (render_dishes()).
	 */
	protected static function render_dish( $d, $o ) {
		$id    = (int) $d['id'];
		$name  = cmm_t( $d['name'], "dish_{$id}_name" );
		$desc  = cmm_t( $d['description'], "dish_{$id}_description" );
		$ingr  = cmm_t( $d['ingredients'], "dish_{$id}_ingredients" );
		$label = $d['price_label'];
		$key   = self::dish_search_key( $d, $name, $ingr, $desc, $o );

		echo '<li class="cmm-dishes__item">';
		echo '<article class="cmm-dish" id="meny-' . esc_attr( $o['mid'] ) . '-rett-' . esc_attr( $id ) . '" data-id="' . esc_attr( $id ) . '" data-diets="' . esc_attr( implode( ' ', $d['diets'] ) ) . '" data-allergens="' . esc_attr( implode( ' ', $d['allergens'] ) ) . '" data-search="' . esc_attr( $key ) . '">';

		// “Add”: under the text, or a round “+” on the photo (Settings → Appearance → Dish cards → Grid).
		$plus = self::$plus && $o['images'] && $d['image_id'] && $o['ordering'] && ! $o['fixed'];
		$add  = $o['ordering'] && ! $o['fixed'] ? '<button type="button" class="cmm-btn cmm-btn--primary cmm-add' . ( $plus ? ' cmm-add--plus' : '' ) . '" data-menu="' . esc_attr( $o['mid'] ) . '" data-id="' . esc_attr( $id ) . '" data-pp="' . ( in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ? 1 : 0 ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: dish */ __( 'Add %s', 'restaurant-menu-manager' ), $name ) ) . '">' . esc_html( cmm_add_label() ) . '</button>' : '';
		// “Choose” of a menu put together (Complex menu → Content of the dishes → Button): its texts and look (Default the
		// small round one), or a round “+” on the photo as the dish cards' “Add” (a dish without a photo: the button).
		$pick_plus = $o['choose'] && ! empty( cmm_settings()['fx_pick_plus'] ) && $o['images'] && $d['image_id'];
		$pick_html = $o['choose'] ? self::pick_button( $d, $name, $pick_plus, $o['mid'] ) : '';
		if ( $o['images'] && $d['image_id'] ) {
			echo '<div class="cmm-dish__img">' . wp_get_attachment_image( $d['image_id'], 'medium', false, array( 'loading' => 'lazy', 'alt' => esc_attr( $name ) ) ) . ( $plus ? $add : '' ) . ( $pick_plus ? $pick_html : '' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		echo '<div class="cmm-dish__body">';
		echo '<div class="cmm-dish__head"><' . $o['h'] . ' class="cmm-dish__name">' . esc_html( $name ) . '</' . $o['h'] . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		if ( $o['prices'] ) {
			echo '<span class="cmm-dish__price">' . esc_html( $label ) . '</span>';
		}
		echo '</div>';

		self::dish_texts( $d, $desc, $ingr, $o );
		self::dish_actions( $d, $add, $plus, $pick_html, $pick_plus, $o );

		echo '</div></article></li>';
	}

	/**
	 * The words the search looks in (Settings → Appearance → Search): the name, ingredients, description, category, allergens.
	 *
	 * @param array  $d    Dish.
	 * @param string $name Its name.
	 * @param string $ingr Its ingredients.
	 * @param string $desc Its description.
	 * @param array  $o    The options of the list (render_dishes()).
	 * @return string
	 */
	protected static function dish_search_key( $d, $name, $ingr, $desc, $o ) {
		return cmm_search_key(
			implode(
				' ',
				array(
					isset( $o['look']['name'] ) ? $name : '',
					isset( $o['look']['ingredients'] ) ? $ingr : '',
					isset( $o['look']['description'] ) ? $desc : '',
					isset( $o['look']['category'] ) ? $o['catname'] : '',
					isset( $o['look']['allergens'] ) ? implode( ' ', array_intersect_key( $o['allergen'], array_flip( $d['allergens'] ) ) ) : '',
				)
			)
		);
	}

	/**
	 * “Choose” of a menu put together (Complex menu → Content of the dishes → Button): its texts and look (Default the
	 * small round one), or a round “+” on the photo as the dish cards' “Add” (a dish without a photo: the button).
	 *
	 * @param array  $d    Dish.
	 * @param string $name Its name.
	 * @param bool   $on_photo The round “+” on the photo.
	 * @param int    $mid  Menu id.
	 * @return string
	 */
	protected static function pick_button( $d, $name, $on_photo, $mid ) {
		$id   = (int) $d['id'];
		$pick = cmm_pick_labels();
		$pst  = cmm_settings()['fx_pick_style'];
		$pcls = $on_photo ? ' cmm-btn--primary cmm-add--plus' : ( 'primary' === $pst ? ' cmm-btn--primary cmm-pick--btn' : ( 'secondary' === $pst ? ' cmm-pick--btn' : '' ) );
		/* translators: %s: dish */
		return '<button type="button" class="cmm-btn cmm-pick' . esc_attr( $pcls ) . '" aria-pressed="false" data-menu="' . esc_attr( $mid ) . '" data-id="' . esc_attr( $id ) . '" data-on="' . esc_attr( $pick[1] ) . '" data-off="' . esc_attr( $pick[0] ) . '" aria-label="' . esc_attr( sprintf( __( 'Choose %s', 'restaurant-menu-manager' ), $name ) ) . '">' . esc_html( $pick[0] ) . '</button>';
	}

	/**
	 * The texts of a dish card: diets, description (with “Read more”), ingredients, allergens.
	 *
	 * @param array  $d    Dish.
	 * @param string $desc Its description.
	 * @param string $ingr Its ingredients.
	 * @param array  $o    The options of the list (render_dishes()).
	 */
	protected static function dish_texts( $d, $desc, $ingr, $o ) {
		$tags = '';
		foreach ( $d['diets'] as $k ) {
			// With its icon as set (Settings → Appearance → Filters → Icons).
			$tags .= '<span class="cmm-diet cmm-diet--' . esc_attr( $k ) . ( 'text' === $o['card_ico'] ? '' : ' has-ico' ) . '"' . ( 'icon' === $o['card_ico'] ? ' title="' . esc_attr( $o['diets'][ $k ] ) . '"' : '' ) . '>' . cmm_icon_label( $k, $o['diets'][ $k ], $o['card_ico'] ) . '</span>';
		}
		if ( $tags ) {
			echo '<div class="cmm-dish__diets">' . $tags . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
		if ( $desc ) {
			echo '<div class="cmm-dish__desc">' . cmm_rich_html( $desc ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			// Shown by front.js only when the description is longer than the lines shown.
			echo '<button type="button" class="cmm-more" hidden aria-expanded="false" data-less="' . esc_attr__( 'Show less', 'restaurant-menu-manager' ) . '">' . esc_html__( 'Read more', 'restaurant-menu-manager' ) . '</button>';
		}
		if ( $ingr ) {
			echo '<p class="cmm-dish__ingr"><span>' . esc_html__( 'Ingredients:', 'restaurant-menu-manager' ) . '</span> ' . esc_html( $ingr ) . '</p>';
		}
		if ( $d['allergens'] ) {
			echo '<p class="cmm-dish__allergens' . ( 'text' === $o['card_ico'] ? '' : ' has-ico' ) . '"><span>' . esc_html__( 'Allergens:', 'restaurant-menu-manager' ) . '</span> ';
			foreach ( $d['allergens'] as $a ) {
				echo '<span class="cmm-allergen"' . ( 'icon' === $o['card_ico'] ? ' title="' . esc_attr( $o['allergen'][ $a ] ) . '"' : '' ) . '>' . cmm_icon_label( $a, $o['allergen'][ $a ], $o['card_ico'] ) . '</span> '; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cmm_icon_label().
			}
			echo '</p>';
		}
	}

	/**
	 * The buttons under a dish card's text: “Add” (with − 1 + and “Cart”), “Choose”.
	 *
	 * @param array  $d         Dish.
	 * @param string $add       “Add” ('' = no ordering).
	 * @param bool   $plus      “Add” is a round “+” on the photo.
	 * @param string $pick_html “Choose”.
	 * @param bool   $pick_plus “Choose” is on the photo.
	 * @param array  $o         The options of the list (render_dishes()).
	 */
	protected static function dish_actions( $d, $add, $plus, $pick_html, $pick_plus, $o ) {
		echo '<div class="cmm-dish__actions">';
		if ( $add && ! $plus ) {
			// − 1 + (not for dishes counted per person: they follow the number of persons), as the dish window's.
			if ( $o['card_qty'] && ! in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ) {
				$minus = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
				$plus_i = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg>';
				echo '<div class="cmm-stepper cmm-dish__qty"><button type="button" class="cmm-step" data-card-q="-1" aria-label="−">' . $minus . '</button><input type="number" class="cmm-input" min="1" step="1" value="1" inputmode="numeric" aria-label="' . esc_attr__( 'Quantity', 'restaurant-menu-manager' ) . '"><button type="button" class="cmm-step" data-card-q="1" aria-label="+">' . $plus_i . '</button></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG, escaped values.
			}
			echo $add; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			echo $o['card_cart']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the cart icon of the plugin, escaped text.
		}
		if ( $o['choose'] && ! $pick_plus ) {
			echo $pick_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped where it is made.
		}
		echo '</div>';
	}

	/**
	 * Schema.org Menu structured data.
	 *
	 * @param array $menu     Menu.
	 * @param array $sections Sections.
	 * @param bool  $fixed    Fixed price menu.
	 */
	protected static function json_ld( $menu, $sections, $fixed ) {
		$diet_map = array(
			'vegetarian'  => 'https://schema.org/VegetarianDiet',
			'vegan'       => 'https://schema.org/VeganDiet',
			'glutenfree'  => 'https://schema.org/GlutenFreeDiet',
			'lactosefree' => 'https://schema.org/LowLactoseDiet',
		);
		$item     = static function ( $d ) use ( $diet_map, $fixed ) {
			$i = array(
				'@type' => 'MenuItem',
				'name'  => cmm_t( $d['name'], "dish_{$d['id']}_name" ),
			);
			if ( $d['description'] ) {
				$i['description'] = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( cmm_t( $d['description'], "dish_{$d['id']}_description" ) ) ) );
			}
			if ( ! $fixed && null !== $d['eff_price'] ) {
				$i['offers'] = array(
					'@type'         => 'Offer',
					'price'         => number_format( (float) $d['eff_price'], 2, '.', '' ),
					'priceCurrency' => 'NOK',
				);
			}
			$diets = array_values( array_intersect_key( $diet_map, array_flip( $d['diets'] ) ) );
			if ( $diets ) {
				$i['suitableForDiet'] = $diets;
			}
			if ( $d['image_id'] ) {
				$i['image'] = wp_get_attachment_image_url( $d['image_id'], 'large' );
			}
			return $i;
		};
		$out = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Menu',
			'name'     => cmm_t( $menu['name'], "menu_{$menu['id']}_name" ),
		);
		if ( $menu['description'] ) {
			$out['description'] = wp_strip_all_tags( cmm_t( $menu['description'], "menu_{$menu['id']}_description" ) );
		}
		if ( $fixed && null !== $menu['fixed_price'] ) {
			$out['offers'] = array(
				'@type'         => 'Offer',
				'price'         => number_format( (float) $menu['fixed_price'], 2, '.', '' ),
				'priceCurrency' => 'NOK',
			);
		}
		foreach ( $sections as $sec ) {
			if ( ! empty( $sec['category']['flat'] ) ) { // Complex menu: the dishes belong to the menu itself.
				$out['hasMenuItem'] = array_map( $item, $sec['dishes'] );
				continue;
			}
			$section = array(
				'@type'       => 'MenuSection',
				'name'        => $sec['category']['name'],
				'hasMenuItem' => array_map( $item, $sec['dishes'] ),
			);
			foreach ( $sec['children'] as $child ) {
				$section['hasMenuSection'][] = array(
					'@type'       => 'MenuSection',
					'name'        => $child['category']['name'],
					'hasMenuItem' => array_map( $item, $child['dishes'] ),
				);
			}
			$out['hasMenuSection'][] = $section;
		}
		return $out;
	}
}
