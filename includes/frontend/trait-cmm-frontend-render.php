<?php
/**
 * Front-end: a whole menu ([cmm_menu]) and its categories.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Render {

	/**
	 * A complex menu (fixed price) shows what the set contains as one list:
	 * all dishes of the sections, in their order, in one section without a
	 * category (category['flat'] = true).
	 *
	 * @param array $sections Sections from sections().
	 * @return array
	 */
	public static function flat_section( $sections ) {
		if ( ! $sections ) {
			return $sections;
		}
		$all = array();
		foreach ( $sections as $sec ) {
			$all = array_merge( $all, $sec['dishes'] );
			foreach ( $sec['children'] as $child ) {
				$all = array_merge( $all, $child['dishes'] );
			}
		}
		return array(
			array(
				'category' => array(
					'id'          => 0,
					'name'        => '',
					'slug'        => 'meny',
					'description' => '',
					'image_id'    => 0,
					'flat'        => true,
				),
				'dishes'   => $all,
				'children' => array(),
			),
		);
	}

	/**
	 * Group catalogue dishes into the category tree.
	 *
	 * @param array $menu      Menu.
	 * @param array $catalogue Catalogue.
	 * @return array Sections: [ category, dishes[], children[ [category, dishes[]] ] ].
	 */
	public static function sections( $menu, $catalogue ) {
		$by_cat = array();
		foreach ( $catalogue as $d ) {
			if ( $d['in_menu'] && $d['season_ok'] ) {
				$by_cat[ $d['category_id'] ][] = $d;
			}
		}
		foreach ( $by_cat as &$list ) {
			usort(
				$list,
				static function ( $a, $b ) {
					return $a['sort_order'] === $b['sort_order'] ? $a['id'] - $b['id'] : $a['sort_order'] - $b['sort_order'];
				}
			);
		}
		unset( $list );

		$tree     = CMM_DB::category_tree();
		$known    = array();
		$sections = array();
		$top      = null;
		foreach ( $tree as $c ) {
			$known[ $c['id'] ] = true;
			if ( $c['is_hidden'] ) {
				continue;
			}
			if ( 0 === $c['depth'] ) {
				if ( $top && ( $top['dishes'] || $top['children'] ) ) {
					$sections[] = $top;
				}
				$top = array(
					'category' => $c,
					'dishes'   => isset( $by_cat[ $c['id'] ] ) ? $by_cat[ $c['id'] ] : array(),
					'children' => array(),
				);
			} elseif ( $top && $c['parent_id'] === $top['category']['id'] && ! empty( $by_cat[ $c['id'] ] ) ) {
				$top['children'][] = array(
					'category' => $c,
					'dishes'   => $by_cat[ $c['id'] ],
				);
			}
		}
		if ( $top && ( $top['dishes'] || $top['children'] ) ) {
			$sections[] = $top;
		}
		// Dishes without (known) category.
		$other = array();
		foreach ( $by_cat as $cid => $list ) {
			if ( ! $cid || ! isset( $known[ $cid ] ) ) {
				$other = array_merge( $other, $list );
			}
		}
		if ( $other ) {
			$sections[] = array(
				'category' => array(
					'id'          => 0,
					'name'        => __( 'Other', 'restaurant-menu-manager' ),
					'slug'        => 'annet',
					'description' => '',
				),
				'dishes'   => $other,
				'children' => array(),
			);
		}
		return $sections;
	}

	/**
	 * Render the menu.
	 *
	 * @param array $menu    Menu.
	 * @param array $atts    Attributes.
	 * @param bool  $preview Preview mode (admin).
	 */
	public static function render( $menu, $atts, $preview ) {
		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-front' ); // Search, filters, share links – also without ordering.
		++self::$instance;

		$s         = cmm_settings();
		$ms        = $menu['settings'];
		// Layout, images and prices: Settings → Appearance, or the shortcode options for one page.
		$layout    = in_array( $atts['layout'], array( 'list', 'grid', 'compact' ), true ) ? $atts['layout'] : $s['default_layout'];
		$images    = '' !== $atts['images'] ? 'yes' === $atts['images'] : (bool) $s['show_images'];
		$fixed     = 'fixed' === $menu['menu_type'];
		$show_px   = ! empty( $s['show_prices'] );
		$catalogue = CMM_Quote::catalogue( $menu );
		$all_secs  = self::sections( $menu, $catalogue );
		$sections  = self::pick_sections( $all_secs, $atts );
		// The number of each category in the whole menu (Appearance → Categories → Name: “N° 01” over it).
		$cat_nums = array();
		foreach ( $all_secs as $i => $sec ) {
			$cat_nums[ (int) $sec['category']['id'] ] = $i + 1;
		}
		// A complex menu: its own layout (Settings → Appearance → Complex menu); by courses: its categories kept.
		$fx_layout = $fixed ? cmm_fx_layout( $s ) : '';
		if ( $fixed && 'list' !== $fx_layout ) {
			$layout = 'list'; // A set card, courses, compact: the dishes in rows, not the grid.
		}
		$fx_places = $fixed ? cmm_fx_places( $s ) : array(); // Where the price and “Add the menu” stand on each screen.
		if ( $fixed ) {
			$images = '' !== $atts['images'] ? 'yes' === $atts['images'] : ( ! empty( $s['fx_show_images'] ) && 'compact' !== $fx_layout );
			if ( 'courses' !== $fx_layout ) {
				$sections = self::flat_section( $sections );
			}
		}
		// A complex menu as a category (Appearance → Complex menu → As a category): its one block is drawn as the
		// block of a category – the menu's picture, name and description over the dishes, the price at the bottom
		// inside it – with its own settings (fxcat…, read here as the categories' ones).
		$fxcat = $fixed && 'category' === $fx_layout && $sections;
		$sc    = $fxcat ? cmm_fxcat_settings( $s ) : $s;
		if ( $fxcat ) {
			$sections[0]['category'] = array_merge(
				$sections[0]['category'],
				array(
					'name'        => $menu['name'],
					'description' => $menu['description'],
					'image_id'    => isset( $menu['image_id'] ) ? (int) $menu['image_id'] : 0,
					'flat'        => false,
					'menu'        => true,
				)
			);
		}
		$mid       = (int) $menu['id'];
		$uid       = 'cmm-' . $mid . '-' . self::$instance;

		// “Add” buttons; the cart itself is one for the whole website (CMM_Cart). Without an
		// order form the cart still works, only “Continue to order” is missing.
		$form_ok  = '' !== CMM_WPForms::checkout_mode();
		$ordering = $menu['ordering'] && 'yes' === $atts['order'] && ( 'published' === $menu['status'] || $preview );
		$allergen = cmm_allergens();
		$diets    = cmm_diets();

		$classes = array( 'cmm', 'cmm-design-' . cmm_design(), 'cmm--' . $layout, $images ? 'cmm--images' : 'cmm--no-images' );
		if ( 'link' === $s['add_view'] ) {
			$classes[] = 'cmm--add-link'; // “Add” as a text link with an arrow (Basics → Buttons).
		}
		// A complex menu: its own photo settings over the dish cards' (Content of the dishes → Photo).
		$view    = self::dish_view( $fixed ? cmm_fx_dish_settings( $s ) : $s, $layout );
		self::$plus = 'grid' === $layout ? ! empty( $s['grid_plus'] ) : ! empty( $s['list_plus'] );
		// A complex menu: “Choose” as wide as the card (Content of the dishes → Button), on the screens chosen.
		if ( $fixed ) {
			foreach ( cmm_dev_full( $s['fx_pick_full'] ) as $dev => $on ) {
				if ( $on ) {
					$classes[] = 'cmm--pf-' . $dev;
				}
			}
		}
		// The buttons as wide as the card (Content of the cards → Button), on the screens chosen: not with the round “+”.
		if ( $ordering && ! $fixed && ! self::$plus ) {
			foreach ( cmm_dev_full( $s['card_btn_full'] ) as $dev => $on ) {
				if ( $on ) {
					$classes[] = 'cmm--bf-' . $dev;
				}
			}
		}
		$classes = array_merge( $classes, $view[0] );
		// Dish description: shortened to some lines; a click shows it all in the card or opens the dish in a window.
		$lines     = (int) ( $fixed && '' !== (string) $s['fx_desc_lines'] ? $s['fx_desc_lines'] : $s['desc_lines'] ); // A complex menu: its own, else the cards'.
		$dish_open = 'modal' === $s['dish_click'] ? 'modal' : 'expand';
		if ( 'modal' === $dish_open ) {
			$classes[] = 'cmm--dish-modal';
		}
		if ( $lines ) {
			$classes[] = 'cmm--clamp';
		}
		// Parts the cards leave out (the dish window shows them): Settings → Appearance → Dish cards.
		$parts = $fixed
			? array( 'desc' => 'fx_show_desc', 'ingr' => 'fx_show_ingr', 'allergens' => 'fx_show_allergens', 'diets' => 'fx_show_diets' )
			: array( 'desc' => 'show_desc', 'ingr' => 'show_ingr', 'allergens' => 'show_allergens', 'diets' => 'show_diets', 'add' => 'show_add' );
		if ( $fixed ) {
			$fxv       = $fxcat ? array( array(), self::fxcat_vars( $s ) ) : self::fx_view( $s );
			$classes[] = 'cmm--fixed';
			$classes[] = 'cmm--fx-' . $fx_layout;
			$classes   = array_merge( $classes, $fxv[0] );
			$view[1]  .= $fxv[1];
		}
		foreach ( $parts as $part => $k ) {
			if ( empty( $s[ $k ] ) ) {
				$classes[] = 'cmm--no-' . $part;
			}
		}
		$dm    = 'modal' === $dish_open ? self::dm_view( $s ) : array( '', '' );
		$style = self::style_vars() . ( $lines ? '--cmm-desc-lines:' . $lines . ';' : '' ) . $view[1] . $dm[1];
		// Long categories (Settings → Appearance → Dish cards, or more="…"): front.js shows the first
		// dishes of each list and a button for the rest. Not a complex menu: it is ordered as a whole.
		$more      = $fixed ? null : cmm_more_view( self::att( $atts, 'more' ), $s );
		$more_attr = $more ? ' data-more="' . esc_attr( implode( ',', $more ) ) . '"' .
			/* translators: %d: number of dishes in the category */
			' data-more-all="' . esc_attr__( 'Show all dishes (%d)', 'restaurant-menu-manager' ) . '"' .
			' data-more-less="' . esc_attr__( 'Show fewer dishes', 'restaurant-menu-manager' ) . '"' : '';

		ob_start();
		echo '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-menu="' . esc_attr( $mid ) . '"' . self::group_attr( $atts ) . ' data-dish-open="' . esc_attr( $dish_open ) . '" data-dm-class="' . esc_attr( $dm[0] ) . '" data-dm-qty="' . ( empty( $s['dm_qty'] ) ? '0' : '1' ) . '" data-dm-arrows="0"' . ( '' !== cmm_dm_add_label() ? ' data-dm-add="' . esc_attr( cmm_dm_add_label() ) . '"' : '' ) . ( '' !== cmm_dm_add_label( true ) ? ' data-dm-added="' . esc_attr( cmm_dm_add_label( true ) ) . '"' : '' ) . ( $ordering && ! $fixed && ! empty( $s['cart_dm_button'] ) && CMM_Cart::active() ? ' data-dm-cart="' . esc_attr__( 'Cart', 'restaurant-menu-manager' ) . '"' . ( empty( $s['dm_cart_icon'] ) ? '' : ' data-dm-cart-icon="' . esc_attr( CMM_Cart::icon_picture( 18 ) ) . '"' ) : '' ) . ' data-prev="' . esc_attr__( 'Previous dish', 'restaurant-menu-manager' ) . '" data-next="' . esc_attr__( 'Next dish', 'restaurant-menu-manager' ) . '" data-qty-label="' . esc_attr__( 'Quantity', 'restaurant-menu-manager' ) . '" data-desc-lines="' . esc_attr( $lines ) . '" data-close="' . esc_attr__( 'Close', 'restaurant-menu-manager' ) . '" data-copied="' . esc_attr__( 'The link has been copied', 'restaurant-menu-manager' ) . '"' . $more_attr . ' style="' . esc_attr( $style ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped (group_attr(), $more_attr too).

		if ( $preview && ( 'published' !== $menu['status'] || ! CMM_Quote::menu_in_season( $menu, cmm_now()->format( 'Y-m-d' ) ) ) ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Preview – only you as an administrator can see this menu now (draft or out of season).', 'restaurant-menu-manager' ) . '</p>';
		}
		if ( $preview && $menu['ordering'] && ! $form_ok ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Ordering is on, but the order form is not set up yet.', 'restaurant-menu-manager' ) . '</p>';
		}

		// Header (a part without title, description, price and print link: none).
		// The price block once for each place used (Price and ordering → Place on each screen), hidden on the other screens.
		$fixed_html = array();
		if ( $fixed && 'no' !== self::att( $atts, 'price' ) ) {
			foreach ( array_unique( $fx_places ) as $p ) {
				$fixed_html[ $p ] = self::fixed_block( $menu, $s, $ordering, $p, array_keys( array_diff( $fx_places, array( $p ) ) ) );
			}
		}
		$intro      = $menu['description'] && 'no' !== self::att( $atts, 'intro' );
		$intro      = $intro && ! $fxcat;
		// As a category: above or under the dishes inside its block; else above them in the header. Sticky: after the dishes.
		$fx_in     = static function ( $p ) use ( $fixed_html ) {
			return isset( $fixed_html[ $p ] ) ? $fixed_html[ $p ] : '';
		};
		$fx_head   = $fxcat ? '' : $fx_in( 'top' );
		$menu_img = $fxcat || 'no' === self::att( $atts, 'menu_img' ) ? '' : self::menu_img( $menu, $s );
		if ( ( 'no' !== $atts['title'] && ! $fxcat ) || $intro || $menu_img || '' !== $fx_head || 'yes' === $atts['print'] ) {
			echo '<header class="cmm-header">';
			echo $menu_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_img().
			if ( 'no' !== $atts['title'] && ! $fxcat ) {
				// Off on a screen (Appearance → Menu → Name): only for screen readers there.
				$t_off = cmm_dev_off( $s['menutitle_show'] );
				// Its ornament over it or under it (Appearance → Menu → Name → Ornament).
				$morn  = 3 === count( $t_off ) ? '' : self::menu_ornament( $s, cmm_dev_classes( $t_off ) );
				$below = 'below' === $s['menutitle_orn_pos'];
				echo $below ? '' : $morn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_ornament().
				echo '<h2 class="cmm-title' . esc_attr( 3 === count( $t_off ) ? ' cmm-sr' : cmm_dev_classes( $t_off, 'cmm-sr' ) ) . '">' . esc_html( cmm_t( $menu['name'], "menu_{$mid}_name" ) ) . '</h2>';
				echo $below ? $morn : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_ornament().
			}
			if ( $intro ) {
				echo '<div class="cmm-intro' . esc_attr( cmm_dev_classes( cmm_dev_off( $s['menudesc_show'] ) ) ) . '">' . wp_kses_post( wpautop( cmm_t( $menu['description'], "menu_{$mid}_description" ) ) ) . '</div>';
			}
			echo $fx_head; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
			if ( 'yes' === $atts['print'] ) {
				echo '<p class="cmm-print-link"><a href="' . esc_url( add_query_arg( 'cmm_print', $mid, home_url( '/' ) ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Print / save as PDF', 'restaurant-menu-manager' ) . '</a></p>';
			}
			echo '</header>';
		}

		// Tools: search + filters + category navigation.
		$search  = 'yes' === $atts['search'] ? self::search_html( $uid ) : '';
		$place   = $search ? self::search_place() : '';
		$filters = 'yes' === $atts['filters'] ? self::filters_html( $diets, $allergen ) : '';
		if ( $search || $filters || ( 'yes' === $atts['nav'] && count( $sections ) > 1 && ! $fixed ) ) {
			$tiles_nav = 'yes' === $atts['nav'] && count( $sections ) > 1 && ! $fixed && 'images' === cmm_cat_view( $s );
			echo '<div class="cmm-tools' . esc_attr( self::tools_class( $tiles_nav ) ) . '">';
			if ( 'top' === $place ) {
				echo $search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html().
			}
			if ( 'yes' === $atts['nav'] && count( $sections ) > 1 && ! $fixed ) { // A complex menu by courses: no category buttons.
				echo self::category_nav( $mid, $sections ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in category_nav().
			}
			if ( 'below' === $place ) {
				echo $search; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html().
			}
			echo 'filters' === $place ? '<div class="cmm-searchrow">' . $search . $filters . '</div>' : $filters; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html() / filters_html().
			echo 'dishes' === $place ? $search : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in search_html(). Over the dishes: under the filters.
			echo '</div>';
		}

		echo '<div class="cmm-body"><div class="cmm-main">';
		if ( ! $sections && 'yes' !== $atts['has_children'] ) {
			echo '<p class="cmm-empty">' . esc_html__( 'The menu has no dishes yet.', 'restaurant-menu-manager' ) . '</p>';
		}
		// heading="no": the names only for screen readers (a page of its own around the dishes); the picture above:
		// as the settings (Appearance → Categories → Picture of a category), cat_image="yes" / "no" on a page.
		// The name off on a screen (Appearance → Categories → Name): only for screen readers there.
		$head_off = 'no' === self::att( $atts, 'heading' ) || ( $fxcat && 'no' === $atts['title'] ) ? array( 'd', 't', 'm' ) : cmm_dev_off( $sc['cattitle_show'] );
		$head_cls = 3 === count( $head_off ) ? ' cmm-sr' : cmm_dev_classes( $head_off, 'cmm-sr' );
		// On the screens where it is off it is hidden by the CSS (.cmm-hide-d / -t / -m).
		$cat_att  = self::att( $atts, 'cat_image' );
		$cat_off  = 'yes' === $cat_att ? array() : ( 'no' === $cat_att ? array( 'd', 't', 'm' ) : array_keys( cmm_dev_chain( $sc['catimg_show'], '1' ), '0', true ) );
		$cat_pic  = count( $cat_off ) < 3;
		// Their own visibility, not the dishes' photos (Dish cards → Photo); images="no" on a page: none either.
		$cat_imgs = 'no' !== self::att( $atts, 'images' );
		$cat_cls  = cmm_dev_classes( $cat_off );
		// The description of a category: on the screens where it is on (Picture and description of a category).
		$desc_att = self::att( $atts, 'cat_desc' );
		$desc_off = 'yes' === $desc_att ? array() : ( 'no' === $desc_att ? array( 'd', 't', 'm' ) : cmm_dev_off( $sc['catdesc_show'] ) );
		$desc_on  = count( $desc_off ) < 3;
		$desc_cls = cmm_dev_classes( $desc_off );
		foreach ( $sections as $sec ) {
			$cat = $sec['category'];
			$cid = (int) $cat['id'];
			$flat = ! empty( $cat['flat'] ); // Complex menu: one list, no category heading.
			echo '<section class="cmm-cat' . ( $flat ? ' cmm-cat--flat' : '' ) . '" id="' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
			if ( ! $flat ) {
				$as_menu = ! empty( $cat['menu'] ); // A complex menu as a category: the menu's name, description, picture.
				self::category_image( $cat, $cat_imgs && $cat_pic, 'large', $cat_cls, $sc );
				// The ornament over the name or under it (Categories → Name → Ornament → Place).
				$orn   = 3 === count( $head_off ) ? '' : self::cat_ornament( $sc, $as_menu ? 1 : ( isset( $cat_nums[ $cid ] ) ? $cat_nums[ $cid ] : 0 ), cmm_dev_classes( $head_off ) );
				$below = isset( $sc['cattitle_orn_pos'] ) && 'below' === $sc['cattitle_orn_pos'];
				echo $below ? '' : $orn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cat_ornament().
				$name = $as_menu ? cmm_t( $cat['name'], "menu_{$mid}_name" ) : cmm_t( $cat['name'], "category_{$cid}_name" );
				echo '<h3 class="cmm-cat__title' . ( '' === cmm_sanitize_color( $sc['cattitle_color'] ) ? '' : ' has-color' ) . esc_attr( $head_cls ) . '">' . esc_html( $name ) . '</h3>';
				echo $below ? $orn : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cat_ornament().
				if ( $desc_on && ! empty( $cat['description'] ) ) {
					$desc = $as_menu ? wp_kses_post( wpautop( cmm_t( $cat['description'], "menu_{$mid}_description" ) ) ) : cmm_rich_html( cmm_t( $cat['description'], "category_{$cid}_description" ) );
					echo '<div class="cmm-cat__desc' . esc_attr( $desc_cls ) . '">' . $desc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				}
				if ( $as_menu && $fxcat ) {
					echo $fx_in( 'top' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
				}
			}
			self::render_dishes( $sec['dishes'], $menu, $cat, $flat ? 3 : 4, $images, $ordering, $show_px && ! $fixed );
			foreach ( $sec['children'] as $child ) {
				$sub = $child['category'];
				$sid = (int) $sub['id'];
				echo '<div class="cmm-subcat" id="' . esc_attr( self::cat_anchor( $mid, $sub ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
				self::category_image( $sub, $cat_imgs && $cat_pic, 'medium_large', $cat_cls );
				echo '<h4 class="cmm-subcat__title' . esc_attr( $head_cls ) . '">' . esc_html( cmm_t( $sub['name'], "category_{$sid}_name" ) ) . '</h4>';
				if ( $desc_on && ! empty( $sub['description'] ) ) {
					echo '<div class="cmm-cat__desc' . esc_attr( $desc_cls ) . '">' . cmm_rich_html( cmm_t( $sub['description'], "category_{$sid}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				}
				self::render_dishes( $child['dishes'], $menu, $cat, 5, $images, $ordering, $show_px && ! $fixed );
				echo '</div>';
			}
			if ( ! empty( $cat['menu'] ) && $fxcat ) {
				echo $fx_in( 'bottom' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
			}
			echo '</section>';
		}
		echo '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'restaurant-menu-manager' ) . '</p>';

		// Allergen legend.
		if ( 'no' !== self::att( $atts, 'legend' ) ) {
			echo '<p class="cmm-legend">' . esc_html__( 'Do you have allergies? Let us know in the order and we will help you.', 'restaurant-menu-manager' ) . '</p>';
		}
		echo '</div>';

		echo '</div>';

		// The price and “Add the menu” under the dishes, or sticking to the bottom of the screen while the menu is in view.
		echo ( $fxcat ? '' : $fx_in( 'bottom' ) ) . $fx_in( 'sticky' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().

		if ( 'no' !== self::att( $atts, 'schema' ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( self::json_ld( $menu, $sections, $fixed ) ) . '</script>';
		}
		echo '</div>';

		return ob_get_clean();
	}
}
