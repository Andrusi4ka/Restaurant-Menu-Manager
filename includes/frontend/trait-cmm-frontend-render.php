<?php
/**
 * Front-end: a whole menu ([cmm_menu]) and its categories.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Render {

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
		// Layout, images and prices: Settings → Appearance, or the shortcode options for one page.
		$layout    = in_array( $atts['layout'], array( 'list', 'grid', 'compact' ), true ) ? $atts['layout'] : $s['default_layout'];
		$images    = '' !== $atts['images'] ? 'yes' === $atts['images'] : (bool) $s['show_images'];
		$fixed     = 'fixed' === $menu['menu_type'];
		$show_px   = ! empty( $s['show_prices'] );
		$catalogue = CMM_Quote::catalogue( $menu );
		$all_secs  = self::sections( $menu, $catalogue );
		$sections  = self::pick_sections( $all_secs, $atts );
		// The number of each category in the whole menu (Appearance → Categories → Name: “N° 01” over it).
		$cat_nums  = self::cat_numbers( $all_secs );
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
			$sections[0]['category'] = self::fxcat_category( $sections[0]['category'], $menu );
		}
		$mid       = (int) $menu['id'];
		$uid       = 'cmm-' . $mid . '-' . self::$instance;

		// “Add” buttons; the cart itself is one for the whole website (CMM_Cart).
		$ordering = $menu['ordering'] && 'yes' === $atts['order'] && ( 'published' === $menu['status'] || $preview );

		list( $classes, $style, $dish_open, $dm, $lines ) = self::menu_looks( $s, $layout, $images, $fixed, $fxcat, $fx_layout, $ordering );
		$more_attr = $fixed ? '' : self::more_attr( $atts, $s );

		ob_start();
		echo '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-menu="' . esc_attr( $mid ) . '"' . self::group_attr( $atts ) . ' data-dish-open="' . esc_attr( $dish_open ) . '" data-dm-class="' . esc_attr( $dm[0] ) . '" data-dm-qty="' . ( empty( $s['dm_qty'] ) ? '0' : '1' ) . '" data-dm-arrows="0"' . ( '' !== cmm_dm_add_label() ? ' data-dm-add="' . esc_attr( cmm_dm_add_label() ) . '"' : '' ) . ( '' !== cmm_dm_add_label( true ) ? ' data-dm-added="' . esc_attr( cmm_dm_add_label( true ) ) . '"' : '' ) . ( $ordering && ! $fixed && ! empty( $s['cart_dm_button'] ) && CMM_Cart::active() ? ' data-dm-cart="' . esc_attr__( 'Cart', 'restaurant-menu-manager' ) . '"' . ( empty( $s['dm_cart_icon'] ) ? '' : ' data-dm-cart-icon="' . esc_attr( CMM_Cart::icon_picture( 18 ) ) . '"' ) : '' ) . ' data-prev="' . esc_attr__( 'Previous dish', 'restaurant-menu-manager' ) . '" data-next="' . esc_attr__( 'Next dish', 'restaurant-menu-manager' ) . '" data-qty-label="' . esc_attr__( 'Quantity', 'restaurant-menu-manager' ) . '" data-desc-lines="' . esc_attr( $lines ) . '" data-close="' . esc_attr__( 'Close', 'restaurant-menu-manager' ) . '" data-copied="' . esc_attr__( 'The link has been copied', 'restaurant-menu-manager' ) . '"' . $more_attr . ' style="' . esc_attr( $style ) . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped (group_attr(), $more_attr too).

		self::preview_bars( $menu, $preview );

		// Header (a part without title, description, price and print link: none).
		$fixed_html = $fixed ? self::fixed_blocks( $menu, $s, $ordering, $atts, $fx_places ) : array();
		// As a category: above or under the dishes inside its block; else above them in the header. Sticky: after the dishes.
		$fx_in   = static function ( $p ) use ( $fixed_html ) {
			return isset( $fixed_html[ $p ] ) ? $fixed_html[ $p ] : '';
		};
		$fx_head = $fxcat ? '' : $fx_in( 'top' );
		// Menu → Presets → Photo at the side: its photo in a column of its own, the rest in the other (a menu without a
		// photo, or with it off on every screen: as Classic).
		$side_img = self::menu_side_img( $menu, $atts, $fxcat, $s );
		$above    = '' !== $side_img && cmm_menu_head_above( $s ); // Name above the photo: the header over the columns.
		if ( $above ) {
			self::render_header( $menu, $atts, $fxcat, $s, $fx_head, $mid, true );
		}
		if ( '' !== $side_img ) {
			$off = array_keys( cmm_dev_bools( $s['menuimg_show'] ), false, true ); // The screens without it: one column there.
			echo '<div class="cmm-msplit cmm-msplit--' . esc_attr( cmm_menu_side( $s ) . cmm_dev_classes( $off, 'cmm-msplit--no' ) ) . '"><div class="cmm-msplit__img">' . $side_img . '</div><div class="cmm-msplit__main">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in menu_img().
		}
		if ( ! $above ) {
			self::render_header( $menu, $atts, $fxcat, $s, $fx_head, $mid, '' !== $side_img );
		}

		self::render_tools( $atts, $uid, $sections, $fixed, $s, $mid );

		$o = self::section_opts( $atts, $sc, $fxcat ) + array(
			'cat_nums' => $cat_nums,
			'fx_in'    => $fx_in,
			'images'   => $images,
			'ordering' => $ordering,
			'prices'   => $show_px && ! $fixed,
			'fxcat'    => $fxcat,
			'sc'       => $sc,
		);
		self::render_body( $sections, $menu, $atts, $o );

		// The price and “Add the menu” under the dishes, or sticking to the bottom of the screen while the menu is in view.
		echo ( $fxcat ? '' : $fx_in( 'bottom' ) ) . ( '' !== $side_img ? '</div></div>' : '' ) . $fx_in( 'sticky' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().

		if ( 'no' !== self::att( $atts, 'schema' ) ) {
			echo '<script type="application/ld+json">' . wp_json_encode( self::json_ld( $menu, $sections, $fixed ) ) . '</script>';
		}
		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * A complex menu as a category (Appearance → Complex menu → As a category): its one block is drawn as the block of a category – the menu's picture, name and description over the dishes.
	 *
	 * @param array $cat  The category of its one section.
	 * @param array $menu Menu.
	 * @return array
	 */
	protected static function fxcat_category( $cat, $menu ) {
		return array_merge(
			$cat,
			array(
				'name'        => $menu['name'],
				'description' => $menu['description'],
				'image_id'    => isset( $menu['image_id'] ) ? (int) $menu['image_id'] : 0,
				'flat'        => false,
				'menu'        => true,
			)
		);
	}

	/**
	 * Long categories (Settings → Appearance → Dish cards, or more="…"): front.js shows the first dishes of each list and a button for the rest. Not for a complex menu: it is ordered as a whole.
	 *
	 * @param array $atts Attributes.
	 * @param array $s    Settings.
	 * @return string The data attributes, or ''.
	 */
	protected static function more_attr( $atts, $s ) {
		$more = cmm_more_view( self::att( $atts, 'more' ), $s );
		return $more ? ' data-more="' . esc_attr( implode( ',', $more ) ) . '"' .
		/* translators: %d: number of dishes in the category */
		' data-more-all="' . esc_attr__( 'Show all dishes (%d)', 'restaurant-menu-manager' ) . '"' .
		' data-more-less="' . esc_attr__( 'Show fewer dishes', 'restaurant-menu-manager' ) . '"' : '';
	}

	/**
	 * The preview (admin): the notices of a draft and of ordering without an order form. Without one the cart still works, only “Continue to order” is missing.
	 *
	 * @param array $menu    Menu.
	 * @param bool  $preview Preview mode.
	 */
	protected static function preview_bars( $menu, $preview ) {
		if ( ! $preview ) {
			return;
		}
		if ( 'published' !== $menu['status'] ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Preview – only you as an administrator can see this menu now (draft).', 'restaurant-menu-manager' ) . '</p>';
		}
		if ( $menu['ordering'] && '' === CMM_WPForms::checkout_mode() ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Ordering is on, but the order form is not set up yet.', 'restaurant-menu-manager' ) . '</p>';
		}
	}

	/**
	 * A complex menu: its price block once for each place used (Price and ordering → Place on each screen), hidden on the other screens.
	 *
	 * @param array $menu      Menu.
	 * @param array $s         Settings.
	 * @param bool  $ordering  Ordering on.
	 * @param array $atts      Attributes.
	 * @param array $fx_places cmm_fx_places().
	 * @return array Place => HTML.
	 */
	protected static function fixed_blocks( $menu, $s, $ordering, $atts, $fx_places ) {
		$fixed_html = array();
		if ( 'no' !== self::att( $atts, 'price' ) ) {
		foreach ( array_unique( $fx_places ) as $p ) {
			$fixed_html[ $p ] = self::fixed_block( $menu, $s, $ordering, $p, array_keys( array_diff( $fx_places, array( $p ) ) ) );
		}
		}
		return $fixed_html;
	}

	/**
	 * The menu's body: its categories, the “no results” line and the allergen legend.
	 *
	 * @param array $sections sections().
	 * @param array $menu     Menu.
	 * @param array $atts     Attributes.
	 * @param array $o        The options of the sections (render_category()).
	 */
	protected static function render_body( $sections, $menu, $atts, $o ) {
		echo '<div class="cmm-body"><div class="cmm-main">';
		if ( ! $sections && 'yes' !== $atts['has_children'] ) {
			echo '<p class="cmm-empty">' . esc_html__( 'The menu has no dishes yet.', 'restaurant-menu-manager' ) . '</p>';
		}
		foreach ( $sections as $sec ) {
			self::render_category( $sec, $menu, $o );
		}
		echo '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'restaurant-menu-manager' ) . '</p>';

		// Allergen legend.
		if ( 'no' !== self::att( $atts, 'legend' ) ) {
			echo '<p class="cmm-legend">' . esc_html__( 'Do you have allergies? Let us know in the order and we will help you.', 'restaurant-menu-manager' ) . '</p>';
		}
		echo '</div>';

		echo '</div>';
	}

	/**
	 * The classes and the CSS variables of a menu: its layout, the dish cards' and the dish window's looks,
	 * the parts the cards leave out, a complex menu's own.
	 *
	 * @param array  $s         Settings.
	 * @param string $layout    list | grid | compact.
	 * @param bool   $images    The photos shown.
	 * @param bool   $fixed     A complex menu.
	 * @param bool   $fxcat     A complex menu shown as a category.
	 * @param string $fx_layout The complex menu's layout.
	 * @param bool   $ordering  Ordering on.
	 * @return array [ classes, style, how a dish opens (modal | expand), the dish window's [ class, style ], the lines of a description ].
	 */
	protected static function menu_looks( $s, $layout, $images, $fixed, $fxcat, $fx_layout, $ordering ) {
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
		return array( $classes, $style, $dish_open, $dm, $lines );
	}

	/**
	 * Menu → Presets → Photo at the side: the photo of the menu for its column, or '' (another preset, no photo, a
	 * complex menu as a category, menu_img="no").
	 *
	 * @param array $menu  Menu.
	 * @param array $atts  Shortcode attributes.
	 * @param bool  $fxcat A complex menu as a category.
	 * @param array $s     Settings.
	 * @return string
	 */
	protected static function menu_side_img( $menu, $atts, $fxcat, $s ) {
		if ( '' === cmm_menu_side( $s ) || $fxcat || 'no' === self::att( $atts, 'menu_img' ) ) {
			return '';
		}
		return self::menu_img( $menu, $s );
	}

	/**
	 * The header of the menu: its picture, name (with its ornament), description, the price block on top,
	 * the print link.
	 *
	 * @param array  $menu    Menu.
	 * @param array  $atts    Shortcode attributes.
	 * @param bool   $fxcat   A complex menu as a category.
	 * @param array  $s       Settings.
	 * @param string $fx_head A complex menu's price block in the header ('' = none).
	 * @param int    $mid     Menu id.
	 * @param bool   $no_img  Its photo at the side (menu_side_img()): not in the header.
	 */
	protected static function render_header( $menu, $atts, $fxcat, $s, $fx_head, $mid, $no_img = false ) {
		$intro    = $menu['description'] && 'no' !== self::att( $atts, 'intro' );
		$intro    = $intro && ! $fxcat;
		$menu_img = $fxcat || $no_img || 'no' === self::att( $atts, 'menu_img' ) ? '' : self::menu_img( $menu, $s );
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
	}

	/**
	 * Tools: the search, the filters and the category navigation (each where it is set to stand).
	 *
	 * @param array  $atts     Shortcode attributes.
	 * @param string $uid      The id of the menu's block.
	 * @param array  $sections The sections shown (sections()).
	 * @param bool   $fixed    A complex menu.
	 * @param array  $s        Settings.
	 * @param int    $mid      Menu id.
	 */
	protected static function render_tools( $atts, $uid, $sections, $fixed, $s, $mid ) {
		// Tools: search + filters + category navigation.
		$search  = 'yes' === $atts['search'] ? self::search_html( $uid ) : '';
		$place   = $search ? self::search_place() : '';
		$filters = 'yes' === $atts['filters'] ? self::filters_html( cmm_diets(), cmm_allergens() ) : '';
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
	}

	/**
	 * How the categories of a menu show: their names, pictures and descriptions
	 * on each screen (the settings and the shortcode options).
	 *
	 * @param array $atts  Attributes.
	 * @param array $sc    Settings of the categories (a complex menu as a category: its own).
	 * @param bool  $fxcat A complex menu shown as a category.
	 * @return array
	 */
	protected static function section_opts( $atts, $sc, $fxcat ) {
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
		return array(
			'head_off' => $head_off,
			'head_cls' => $head_cls,
			'cat_pic'  => $cat_pic,
			'cat_imgs' => $cat_imgs,
			'cat_cls'  => $cat_cls,
			'desc_on'  => $desc_on,
			'desc_cls' => $desc_cls,
		);
	}

	/**
	 * One category of the menu: its picture, ornament, name, description and dishes, then its sub-categories.
	 *
	 * @param array $sec  The section: category, dishes, children.
	 * @param array $menu Menu.
	 * @param array $o    How they show: section_opts() and the menu's own (cat_nums, fx_in, images, ordering, prices, fxcat, sc).
	 */
	protected static function render_category( $sec, $menu, $o ) {
		$mid = (int) $menu['id'];
		$cat = $sec['category'];
		$cid = (int) $cat['id'];
		$flat = ! empty( $cat['flat'] ); // Complex menu: one list, no category heading.
		echo '<section class="cmm-cat' . ( $flat ? ' cmm-cat--flat' : '' ) . '" id="' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
		$split = '';
		if ( ! $flat ) {
			$as_menu = ! empty( $cat['menu'] ); // A complex menu as a category: the menu's name, description, picture.
			ob_start();
			self::category_image( $cat, $o['cat_imgs'] && $o['cat_pic'], 'large', $o['cat_cls'], $o['sc'] );
			$img = (string) ob_get_clean();
			// Categories → Presets → Photo at the side (as a menu's): the photo in a column of its own, the rest in the
			// other; Name above the photo: the name and the description over the two. No photo: as Classic.
			// A complex menu as a category: its own presets (Complex menu → Presets).
			$fxm   = $as_menu && ! empty( $o['fxcat'] );
			$split = '' === $img ? '' : ( $fxm ? cmm_fx_side( $o['sc'] ) : ( ! $as_menu && empty( $o['fxcat'] ) ? cmm_cat_side( $o['sc'] ) : '' ) );
			$above = '' !== $split && ( $fxm ? cmm_fx_head_above( $o['sc'] ) : cmm_cat_head_above( $o['sc'] ) );
			$open  = '' === $split ? '' : '<div class="cmm-msplit cmm-csplit cmm-msplit--' . esc_attr( $split . cmm_dev_classes( array_keys( cmm_dev_bools( cmm_dev_chain( $o['sc']['catimg_show'], '1' ) ), false, true ), 'cmm-msplit--no' ) ) . '"><div class="cmm-msplit__img">' . $img . '</div><div class="cmm-msplit__main">';
			echo '' === $split ? $img : ( $above ? '' : $open ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in category_image() and above.
			// The ornament over the name or under it (Categories → Name → Ornament → Place).
			$orn   = 3 === count( $o['head_off'] ) ? '' : self::cat_ornament( $o['sc'], $as_menu ? 1 : ( isset( $o['cat_nums'][ $cid ] ) ? $o['cat_nums'][ $cid ] : 0 ), cmm_dev_classes( $o['head_off'] ) );
			$below = isset( $o['sc']['cattitle_orn_pos'] ) && 'below' === $o['sc']['cattitle_orn_pos'];
			echo $below ? '' : $orn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cat_ornament().
			$name = $as_menu ? cmm_t( $cat['name'], "menu_{$mid}_name" ) : cmm_t( $cat['name'], "category_{$cid}_name" );
			echo '<h3 class="cmm-cat__title' . ( '' === cmm_sanitize_color( $o['sc']['cattitle_color'] ) ? '' : ' has-color' ) . esc_attr( $o['head_cls'] ) . '">' . esc_html( $name ) . '</h3>';
			echo $below ? $orn : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in cat_ornament().
			if ( $o['desc_on'] && ! empty( $cat['description'] ) ) {
				$desc = $as_menu ? wp_kses_post( wpautop( cmm_t( $cat['description'], "menu_{$mid}_description" ) ) ) : cmm_rich_html( cmm_t( $cat['description'], "category_{$cid}_description" ) );
				echo '<div class="cmm-cat__desc' . esc_attr( $o['desc_cls'] ) . '">' . $desc . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			}
			if ( $as_menu && $o['fxcat'] ) {
				echo $o['fx_in']( 'top' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
			}
			echo $above ? $open : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		}
		self::render_dishes( $sec['dishes'], $menu, $cat, $flat ? 3 : 4, $o['images'], $o['ordering'], $o['prices'] );
		foreach ( $sec['children'] as $child ) {
			$sub = $child['category'];
			$sid = (int) $sub['id'];
			echo '<div class="cmm-subcat" id="' . esc_attr( self::cat_anchor( $mid, $sub ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
			self::category_image( $sub, $o['cat_imgs'] && $o['cat_pic'], 'medium_large', $o['cat_cls'] );
			echo '<h4 class="cmm-subcat__title' . esc_attr( $o['head_cls'] ) . '">' . esc_html( cmm_t( $sub['name'], "category_{$sid}_name" ) ) . '</h4>';
			if ( $o['desc_on'] && ! empty( $sub['description'] ) ) {
				echo '<div class="cmm-cat__desc' . esc_attr( $o['desc_cls'] ) . '">' . cmm_rich_html( cmm_t( $sub['description'], "category_{$sid}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			}
			self::render_dishes( $child['dishes'], $menu, $cat, 5, $o['images'], $o['ordering'], $o['prices'] );
			echo '</div>';
		}
		if ( ! empty( $cat['menu'] ) && $o['fxcat'] ) {
			echo $o['fx_in']( 'bottom' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fixed_block().
		}
		echo '' === $split ? '</section>' : '</div></div></section>';
	}
}
