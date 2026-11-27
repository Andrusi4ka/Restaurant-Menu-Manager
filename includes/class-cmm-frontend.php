<?php
/**
 * Front-end: shortcode, preview and print views.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Frontend {

	/**
	 * Menus rendered on this request (for one-time inline data).
	 *
	 * @var int
	 */
	protected static $instance = 0;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_shortcode( 'catering_menu', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'special_views' ), 1 );
	}

	/**
	 * Register assets; enqueue early when the current post uses the shortcode.
	 */
	public static function register_assets() {
		// The stylesheet of the chosen design (Settings → Appearance).
		$design = cmm_designs()[ cmm_design() ];
		if ( ! empty( $design['url'] ) ) {
			wp_register_style( 'cmm-front', $design['url'], array(), CMM_VERSION );
		} else {
			wp_register_style( 'cmm-front', CMM_URL . 'assets/' . $design['file'], array(), cmm_asset_ver( $design['file'] ) );
		}
		wp_register_script( 'cmm-front', CMM_URL . 'assets/front.js', array(), cmm_asset_ver( 'front.js' ), true );
		$post = get_post();
		if ( $post && has_shortcode( (string) $post->post_content, 'catering_menu' ) ) {
			wp_enqueue_style( 'cmm-front' );
		}
	}

	/**
	 * CSS variables from design settings.
	 */
	public static function style_vars() {
		$s    = cmm_settings();
		$vars = array(
			'--cmm-accent' => sanitize_hex_color( $s['accent_color'] ),
			'--cmm-text'   => sanitize_hex_color( $s['text_color'] ),
			'--cmm-muted'  => sanitize_hex_color( $s['muted_color'] ),
			'--cmm-bg'     => sanitize_hex_color( $s['bg_color'] ),
			'--cmm-card'   => sanitize_hex_color( $s['card_color'] ),
			'--cmm-size'   => max( 12, min( 24, (int) $s['font_size'] ) ) . 'px',
			'--cmm-radius' => max( 0, min( 30, (int) $s['radius'] ) ) . 'px',
		);
		$font    = trim( preg_replace( '/[^A-Za-z0-9 ,\'"-]/', '', (string) $s['font_family'] ) );
		$heading = trim( preg_replace( '/[^A-Za-z0-9 ,\'"-]/', '', (string) $s['heading_font'] ) );
		if ( $font ) {
			$vars['--cmm-font'] = $font;
		}
		if ( $heading ) {
			$vars['--cmm-heading-font'] = $heading;
		}
		$css = '';
		foreach ( $vars as $k => $v ) {
			if ( $v ) {
				$css .= $k . ':' . $v . ';';
			}
		}
		return $css;
	}

	/**
	 * [catering_menu id="1" layout="list|grid|compact" images="yes|no" search="yes" filters="yes" nav="yes" title="yes" print="no"]
	 *
	 * @param array $atts Attributes.
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'      => '',
				'layout'  => '',
				'images'  => '',
				'search'  => 'yes',
				'filters' => 'yes',
				'nav'     => 'yes',
				'title'   => 'yes',
				'order'   => 'yes',
				'print'   => 'no',
			),
			$atts,
			'catering_menu'
		);

		$menu = CMM_DB::menu( $atts['id'] );
		if ( ! $menu ) {
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'Catering Menu Manager: menu not found. Check the id in the shortcode.', 'catering-menu-manager' ) . '</p>' : '';
		}
		$preview = cmm_can_manage();
		$today   = cmm_now()->format( 'Y-m-d' );

		if ( 'published' !== $menu['status'] && ! $preview ) {
			return '';
		}
		if ( ! CMM_Quote::menu_in_season( $menu, $today ) && ! $preview ) {
			if ( $menu['active_from'] && $today < $menu['active_from'] ) {
				return '<p class="cmm-season-notice">' . esc_html( CMM_Quote::season_text( $menu ) ) . '</p>';
			}
			return '';
		}

		return self::render( $menu, $atts, $preview );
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
					'name'        => __( 'Other', 'catering-menu-manager' ),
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
		++self::$instance;

		$s         = cmm_settings();
		$ms        = $menu['settings'];
		$layout    = in_array( $atts['layout'], array( 'list', 'grid', 'compact' ), true ) ? $atts['layout'] : ( $ms['layout'] ? $ms['layout'] : $s['default_layout'] );
		$images    = '' !== $atts['images'] ? 'yes' === $atts['images'] : ( $ms['show_images'] >= 0 ? (bool) $ms['show_images'] : (bool) $s['show_images'] );
		$fixed     = 'fixed' === $menu['menu_type'];
		$show_px   = ! empty( $ms['show_prices'] );
		$catalogue = CMM_Quote::catalogue( $menu );
		$sections  = self::sections( $menu, $catalogue );
		$mid       = (int) $menu['id'];
		$uid       = 'cmm-' . $mid . '-' . self::$instance;

		$form_ok  = $menu['wpforms_id'] && CMM_WPForms::available() && CMM_WPForms::form_exists( $menu['wpforms_id'] );
		$ordering = $menu['ordering'] && 'yes' === $atts['order'] && $form_ok;
		$allergen = cmm_allergens();
		$diets    = cmm_diets();
		$badges   = cmm_badges();

		$classes = array( 'cmm', 'cmm-design-' . cmm_design(), 'cmm--' . $layout, $images ? 'cmm--images' : 'cmm--no-images' );
		if ( $ordering ) {
			$classes[] = 'cmm--ordering';
		}

		ob_start();
		echo '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-menu="' . esc_attr( $mid ) . '" style="' . esc_attr( self::style_vars() ) . '">';

		if ( $preview && ( 'published' !== $menu['status'] || ! CMM_Quote::menu_in_season( $menu, cmm_now()->format( 'Y-m-d' ) ) ) ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Preview – only you as an administrator can see this menu now (draft or out of season).', 'catering-menu-manager' ) . '</p>';
		}
		if ( $preview && $menu['ordering'] && ! $form_ok ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Ordering is on, but no valid WPForms form has been chosen. Choose a form under Menus → Edit.', 'catering-menu-manager' ) . '</p>';
		}

		// Header.
		echo '<header class="cmm-header">';
		if ( 'no' !== $atts['title'] ) {
			echo '<h2 class="cmm-title">' . esc_html( cmm_t( $menu['name'], "menu_{$mid}_name" ) ) . '</h2>';
		}
		if ( $menu['description'] ) {
			echo '<div class="cmm-intro">' . wp_kses_post( wpautop( cmm_t( $menu['description'], "menu_{$mid}_description" ) ) ) . '</div>';
		}
		if ( $fixed ) {
			echo '<p class="cmm-fixed-price"><strong>' . esc_html( cmm_price_label( $menu['fixed_price'], 'person' ) ) . '</strong>';
			if ( $ms['children_enabled'] && null !== $menu['fixed_price_child'] ) {
				echo ' · ' . esc_html__( 'Children:', 'catering-menu-manager' ) . ' ' . esc_html( cmm_money( $menu['fixed_price_child'] ) );
			}
			if ( $menu['min_persons'] ) {
				/* translators: %d: persons */
				echo ' · ' . esc_html( sprintf( __( 'minimum %d persons', 'catering-menu-manager' ), $menu['min_persons'] ) );
			}
			echo '</p>';
		} elseif ( $menu['min_persons'] ) {
			/* translators: %d: persons */
			echo '<p class="cmm-min">' . esc_html( sprintf( __( 'Minimum %d persons', 'catering-menu-manager' ), $menu['min_persons'] ) ) . '</p>';
		}
		if ( 'yes' === $atts['print'] ) {
			echo '<p class="cmm-print-link"><a href="' . esc_url( add_query_arg( 'cmm_print', $mid, home_url( '/' ) ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Print / save as PDF', 'catering-menu-manager' ) . '</a></p>';
		}
		echo '</header>';

		// Tools: search + filters + category navigation.
		if ( 'yes' === $atts['search'] || 'yes' === $atts['filters'] || ( 'yes' === $atts['nav'] && count( $sections ) > 1 ) ) {
			echo '<div class="cmm-tools">';
			if ( 'yes' === $atts['search'] ) {
				echo '<div class="cmm-search"><label class="cmm-sr" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the menu', 'catering-menu-manager' ) . '</label>';
				echo '<input type="search" id="' . esc_attr( $uid ) . '-q" class="cmm-search__input" placeholder="' . esc_attr__( 'Search for dishes, ingredients or categories…', 'catering-menu-manager' ) . '" autocomplete="off"></div>';
			}
			if ( 'yes' === $atts['nav'] && count( $sections ) > 1 ) {
				echo '<nav class="cmm-nav" aria-label="' . esc_attr__( 'Categories', 'catering-menu-manager' ) . '"><button type="button" class="cmm-chip is-active" data-cat="">' . esc_html__( 'All', 'catering-menu-manager' ) . '</button>';
				foreach ( $sections as $sec ) {
					$cid = (int) $sec['category']['id'];
					echo '<a class="cmm-chip" data-cat="' . esc_attr( $cid ) . '" href="#' . esc_attr( self::cat_anchor( $mid, $sec['category'] ) ) . '">' . esc_html( cmm_t( $sec['category']['name'], "category_{$cid}_name" ) ) . '</a>';
				}
				echo '</nav>';
			}
			if ( 'yes' === $atts['filters'] ) {
				echo '<div class="cmm-filters">';
				foreach ( $diets as $key => $label ) {
					echo '<button type="button" class="cmm-chip cmm-chip--diet" data-diet="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
				}
				echo '<details class="cmm-allergen-filter"><summary>' . esc_html__( 'Allergy filter', 'catering-menu-manager' ) . '</summary><p>' . esc_html__( 'Hide dishes that contain:', 'catering-menu-manager' ) . '</p><div class="cmm-allergen-filter__list">';
				foreach ( $allergen as $key => $label ) {
					echo '<label><input type="checkbox" value="' . esc_attr( $key ) . '"> ' . esc_html( $label ) . '</label>';
				}
				echo '</div></details></div>';
			}
			echo '</div>';
		}

		echo '<div class="cmm-body"><div class="cmm-main">';
		if ( ! $sections ) {
			echo '<p class="cmm-empty">' . esc_html__( 'The menu has no dishes yet.', 'catering-menu-manager' ) . '</p>';
		}
		foreach ( $sections as $sec ) {
			$cat = $sec['category'];
			$cid = (int) $cat['id'];
			echo '<section class="cmm-cat" id="' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
			self::category_image( $cat, $images, 'large' );
			echo '<h3 class="cmm-cat__title">' . esc_html( cmm_t( $cat['name'], "category_{$cid}_name" ) ) . ' <a class="cmm-anchor" href="#' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" aria-label="' . esc_attr__( 'Link to the category', 'catering-menu-manager' ) . '">#</a></h3>';
			if ( ! empty( $cat['description'] ) ) {
				echo '<div class="cmm-cat__desc">' . cmm_rich_html( cmm_t( $cat['description'], "category_{$cid}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			}
			self::render_dishes( $sec['dishes'], $menu, $cat, 4, $images, $ordering, $show_px && ! $fixed );
			foreach ( $sec['children'] as $child ) {
				$sub = $child['category'];
				$sid = (int) $sub['id'];
				echo '<div class="cmm-subcat" id="' . esc_attr( self::cat_anchor( $mid, $sub ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
				self::category_image( $sub, $images, 'medium_large' );
				echo '<h4 class="cmm-subcat__title">' . esc_html( cmm_t( $sub['name'], "category_{$sid}_name" ) ) . '</h4>';
				if ( ! empty( $sub['description'] ) ) {
					echo '<div class="cmm-cat__desc">' . cmm_rich_html( cmm_t( $sub['description'], "category_{$sid}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				}
				self::render_dishes( $child['dishes'], $menu, $cat, 5, $images, $ordering, $show_px && ! $fixed );
				echo '</div>';
			}
			echo '</section>';
		}
		echo '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'catering-menu-manager' ) . '</p>';

		// Allergen legend.
		echo '<p class="cmm-legend">' . esc_html__( 'Do you have allergies? Let us know in the order and we will help you.', 'catering-menu-manager' ) . '</p>';
		echo '</div>';

		if ( $ordering ) {
			self::render_cart( $menu, $uid );
		}
		echo '</div>';

		if ( $ordering ) {
			echo '<section class="cmm-checkout" hidden>';
			echo '<button type="button" class="cmm-btn cmm-btn--ghost cmm-back">← ' . esc_html__( 'Back to the menu', 'catering-menu-manager' ) . '</button>';
			echo '<h3 class="cmm-checkout__title">' . esc_html__( 'Send order', 'catering-menu-manager' ) . '</h3>';
			echo '<p class="cmm-note">' . esc_html__( 'Fill in your details below and we will contact you to confirm the order.', 'catering-menu-manager' ) . '</p>';
			echo '<div class="cmm-checkout__summary"></div>';
			echo '<div class="cmm-checkout__form">' . CMM_WPForms::render_form( $menu ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</section>';
			self::inline_data( $menu, $catalogue, $uid );
		}

		echo '<script type="application/ld+json">' . wp_json_encode( self::json_ld( $menu, $sections, $fixed ) ) . '</script>';
		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * Image of a category (above its heading), when the menu shows images.
	 * The id is checked again: only a real image attachment is shown.
	 *
	 * @param array  $cat    Category.
	 * @param bool   $images Menu shows images.
	 * @param string $size   Image size.
	 */
	protected static function category_image( $cat, $images, $size ) {
		$image = $images && ! empty( $cat['image_id'] ) ? cmm_image_id( $cat['image_id'] ) : 0;
		if ( $image ) {
			// Decorative: the category name follows as the heading.
			echo '<div class="cmm-cat__img">' . wp_get_attachment_image( $image, $size, false, array( 'loading' => 'lazy', 'alt' => '' ) ) . '</div>';
		}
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
		$badges   = cmm_badges();
		$units    = cmm_units();
		$mid      = (int) $menu['id'];
		$fixed    = 'fixed' === $menu['menu_type'];
		$h        = 'h' . $hlevel;
		$catname  = cmm_search_key( $top['name'] );

		echo '<ul class="cmm-dishes">';
		foreach ( $dishes as $d ) {
			$id    = (int) $d['id'];
			$name  = cmm_t( $d['name'], "dish_{$id}_name" );
			$desc  = cmm_t( $d['description'], "dish_{$id}_description" );
			$ingr  = cmm_t( $d['ingredients'], "dish_{$id}_ingredients" );
			$label = $d['price_label'];
			$key   = cmm_search_key( $name . ' ' . $desc . ' ' . $ingr . ' ' . $catname . ' ' . implode( ' ', array_intersect_key( $allergen, array_flip( $d['allergens'] ) ) ) );

			echo '<li class="cmm-dishes__item">';
			echo '<article class="cmm-dish' . ( in_array( 'popular', $d['badges'], true ) || in_array( 'recommended', $d['badges'], true ) ? ' cmm-dish--highlight' : '' ) . '" id="meny-' . esc_attr( $mid ) . '-rett-' . esc_attr( $id ) . '" data-id="' . esc_attr( $id ) . '" data-diets="' . esc_attr( implode( ' ', $d['diets'] ) ) . '" data-allergens="' . esc_attr( implode( ' ', $d['allergens'] ) ) . '" data-search="' . esc_attr( $key ) . '">';

			if ( $images && $d['image_id'] ) {
				echo '<div class="cmm-dish__img">' . wp_get_attachment_image( $d['image_id'], 'medium', false, array( 'loading' => 'lazy', 'alt' => esc_attr( $name ) ) ) . '</div>';
			}
			echo '<div class="cmm-dish__body">';
			echo '<div class="cmm-dish__head"><' . $h . ' class="cmm-dish__name">' . esc_html( $name ) . '</' . $h . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			if ( $prices ) {
				echo '<span class="cmm-dish__price">' . esc_html( $label ) . '</span>';
			}
			echo '</div>';

			$tags = '';
			foreach ( $d['badges'] as $b ) {
				$tags .= '<span class="cmm-badge cmm-badge--' . esc_attr( $b ) . '">' . esc_html( $badges[ $b ] ) . '</span>';
			}
			foreach ( $d['diets'] as $k ) {
				$tags .= '<span class="cmm-badge cmm-badge--diet cmm-badge--' . esc_attr( $k ) . '">' . esc_html( $diets[ $k ] ) . '</span>';
			}
			if ( $tags ) {
				echo '<div class="cmm-dish__badges">' . $tags . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			if ( $desc ) {
				echo '<div class="cmm-dish__desc">' . cmm_rich_html( $desc ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
			}
			if ( $ingr ) {
				echo '<p class="cmm-dish__ingr"><span>' . esc_html__( 'Ingredients:', 'catering-menu-manager' ) . '</span> ' . esc_html( $ingr ) . '</p>';
			}
			if ( $d['allergens'] ) {
				echo '<p class="cmm-dish__allergens"><span>' . esc_html__( 'Allergens:', 'catering-menu-manager' ) . '</span> ';
				foreach ( $d['allergens'] as $a ) {
					echo '<span class="cmm-allergen">' . esc_html( $allergen[ $a ] ) . '</span> ';
				}
				echo '</p>';
			}
			$meta = array();
			if ( $d['min_qty'] && ! $fixed ) {
				/* translators: 1: number, 2: unit */
				$meta[] = sprintf( __( 'Minimum %1$s %2$s', 'catering-menu-manager' ), CMM_Quote::num( $d['min_qty'] ), $units[ $d['eff_unit'] ]['qty'] );
			}
			if ( $prices && $menu['settings']['children_enabled'] && null !== $d['eff_child'] ) {
				/* translators: %s: price */
				$meta[] = sprintf( __( 'Children: %s', 'catering-menu-manager' ), cmm_money( $d['eff_child'] ) );
			}
			if ( $prices && $d['addons'] ) {
				$meta[] = __( 'Add-ons available', 'catering-menu-manager' );
			}
			if ( $meta ) {
				echo '<p class="cmm-dish__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}

			echo '<div class="cmm-dish__actions">';
			if ( $ordering && ! $fixed ) {
				echo '<button type="button" class="cmm-btn cmm-btn--primary cmm-add" data-id="' . esc_attr( $id ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: dish */ __( 'Add %s', 'catering-menu-manager' ), $name ) ) . '">' . esc_html__( 'Add', 'catering-menu-manager' ) . '</button>';
			}
			echo '<button type="button" class="cmm-share" data-anchor="meny-' . esc_attr( $mid ) . '-rett-' . esc_attr( $id ) . '" data-title="' . esc_attr( $name ) . '">' . esc_html__( 'Share', 'catering-menu-manager' ) . '</button>';
			echo '</div>';

			echo '</div></article></li>';
		}
		echo '</ul>';
	}

	/**
	 * Render the order panel shell.
	 *
	 * @param array  $menu Menu.
	 * @param string $uid  Instance id.
	 */
	protected static function render_cart( $menu, $uid ) {
		$s     = $menu['settings'];
		$fixed = 'fixed' === $menu['menu_type'];
		$opts  = CMM_Quote::fulfilment_options( $menu );
		$rules = CMM_Quote::client_rules( $menu );
		?>
		<aside class="cmm-cart" aria-label="<?php esc_attr_e( 'Your order', 'catering-menu-manager' ); ?>">
			<div class="cmm-cart__inner">
				<div class="cmm-cart__head">
					<h3 class="cmm-cart__title"><?php esc_html_e( 'Your order', 'catering-menu-manager' ); ?></h3>
					<button type="button" class="cmm-cart__close" aria-label="<?php esc_attr_e( 'Close', 'catering-menu-manager' ); ?>">×</button>
				</div>

				<div class="cmm-field cmm-field--row">
					<label for="<?php echo esc_attr( $uid ); ?>-guests"><?php echo $s['children_enabled'] ? esc_html__( 'Number of adults', 'catering-menu-manager' ) : esc_html__( 'Number of persons', 'catering-menu-manager' ); ?></label>
					<div class="cmm-stepper">
						<button type="button" class="cmm-step" data-step="-1" data-target="guests" aria-label="<?php esc_attr_e( 'Fewer', 'catering-menu-manager' ); ?>">−</button>
						<input type="number" inputmode="numeric" min="0" step="1" id="<?php echo esc_attr( $uid ); ?>-guests" class="cmm-input cmm-guests" value="<?php echo esc_attr( max( 0, (int) $menu['min_persons'] ) ); ?>">
						<button type="button" class="cmm-step" data-step="1" data-target="guests" aria-label="<?php esc_attr_e( 'More', 'catering-menu-manager' ); ?>">+</button>
					</div>
				</div>
				<?php if ( $s['children_enabled'] ) : ?>
				<div class="cmm-field cmm-field--row">
					<label for="<?php echo esc_attr( $uid ); ?>-children"><?php esc_html_e( 'Number of children', 'catering-menu-manager' ); ?></label>
					<div class="cmm-stepper">
						<button type="button" class="cmm-step" data-step="-1" data-target="children" aria-label="<?php esc_attr_e( 'Fewer', 'catering-menu-manager' ); ?>">−</button>
						<input type="number" inputmode="numeric" min="0" step="1" id="<?php echo esc_attr( $uid ); ?>-children" class="cmm-input cmm-children" value="0">
						<button type="button" class="cmm-step" data-step="1" data-target="children" aria-label="<?php esc_attr_e( 'More', 'catering-menu-manager' ); ?>">+</button>
					</div>
				</div>
				<?php endif; ?>
				<?php if ( $menu['min_persons'] ) : ?>
					<p class="cmm-hint"><?php echo esc_html( sprintf( /* translators: %d: persons */ __( 'Minimum %d persons.', 'catering-menu-manager' ), $menu['min_persons'] ) ); ?></p>
				<?php endif; ?>

				<div class="cmm-cart__lines" aria-live="polite">
					<?php if ( ! $fixed ) : ?>
						<p class="cmm-cart__empty"><?php esc_html_e( 'Click “Add” on the dishes you want.', 'catering-menu-manager' ); ?></p>
					<?php endif; ?>
				</div>

				<div class="cmm-upsell" hidden>
					<h4 class="cmm-upsell__title"><?php esc_html_e( 'Goes well with', 'catering-menu-manager' ); ?></h4>
					<div class="cmm-upsell__list"></div>
				</div>

				<?php if ( count( $opts ) > 1 ) : ?>
				<fieldset class="cmm-field cmm-ful-choice">
					<legend><?php esc_html_e( 'Delivery or pickup', 'catering-menu-manager' ); ?></legend>
					<?php foreach ( $opts as $k => $label ) : ?>
						<label class="cmm-radio"><input type="radio" name="<?php echo esc_attr( $uid ); ?>-ful" value="<?php echo esc_attr( $k ); ?>"> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<?php elseif ( $opts ) : ?>
					<p class="cmm-hint cmm-fulfilment-fixed" data-value="<?php echo esc_attr( key( $opts ) ); ?>"><?php echo esc_html( 'delivery' === key( $opts ) ? __( 'We deliver the order.', 'catering-menu-manager' ) : __( 'The order is picked up from us.', 'catering-menu-manager' ) ); ?></p>
				<?php endif; ?>

				<div class="cmm-field">
					<label for="<?php echo esc_attr( $uid ); ?>-date"><?php esc_html_e( 'Preferred date', 'catering-menu-manager' ); ?></label>
					<input type="date" id="<?php echo esc_attr( $uid ); ?>-date" class="cmm-input cmm-date" min="<?php echo esc_attr( $rules['minDate'] ); ?>"<?php echo $rules['maxDate'] ? ' max="' . esc_attr( $rules['maxDate'] ) . '"' : ''; ?>>
					<?php if ( $s['lead_hours'] ) : ?>
						<p class="cmm-hint"><?php echo esc_html( sprintf( /* translators: %d: hours */ __( 'Order at least %d hours in advance.', 'catering-menu-manager' ), $s['lead_hours'] ) ); ?></p>
					<?php endif; ?>
				</div>
				<div class="cmm-field">
					<label for="<?php echo esc_attr( $uid ); ?>-time"><?php esc_html_e( 'Preferred time', 'catering-menu-manager' ); ?></label>
					<select id="<?php echo esc_attr( $uid ); ?>-time" class="cmm-input cmm-time-select" hidden></select>
					<input type="time" id="<?php echo esc_attr( $uid ); ?>-time-free" class="cmm-input cmm-time-free" step="900" aria-label="<?php esc_attr_e( 'Preferred time', 'catering-menu-manager' ); ?>">
				</div>

				<div class="cmm-cart__totals"></div>
				<div class="cmm-cart__errors" role="alert"></div>
				<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--block cmm-checkout-btn"><?php esc_html_e( 'Continue to order', 'catering-menu-manager' ); ?></button>
				<p class="cmm-note"><?php esc_html_e( 'The price is an estimate. We will contact you to confirm the order.', 'catering-menu-manager' ); ?></p>
			</div>
		</aside>
		<div class="cmm-mobilebar" hidden>
			<span class="cmm-mobilebar__info"></span>
			<button type="button" class="cmm-btn cmm-btn--primary cmm-mobilebar__open"><?php esc_html_e( 'View order', 'catering-menu-manager' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Inline data + script for the order panel.
	 *
	 * @param array  $menu      Menu.
	 * @param array  $catalogue Catalogue.
	 * @param string $uid       Instance id.
	 */
	protected static function inline_data( $menu, $catalogue, $uid ) {
		wp_enqueue_script( 'cmm-front' );
		$units  = cmm_units();
		$dishes = array();
		$cats   = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = array(
				'parent' => $c['parent_id'],
				'rec'    => $c['recommend_ids'],
			);
		}
		foreach ( $catalogue as $d ) {
			if ( ! $d['season_ok'] ) {
				continue;
			}
			$id            = (int) $d['id'];
			$dishes[ $id ] = array(
				'id'      => $id,
				'name'    => cmm_t( $d['name'], "dish_{$id}_name" ),
				'price'   => $d['eff_price'],
				'child'   => $d['eff_child'],
				'unit'    => $d['eff_unit'],
				'suffix'  => $units[ $d['eff_unit'] ]['suffix'],
				'qtyName' => $units[ $d['eff_unit'] ]['qty'],
				'label'   => $d['price_label'],
				'min'     => $d['min_qty'],
				'addons'  => $d['addons'],
				'rec'     => $d['recommend_ids'],
				'cat'     => $d['category_id'],
				'inMenu'  => $d['in_menu'],
				'img'     => $d['image_id'] ? wp_get_attachment_image_url( $d['image_id'], 'thumbnail' ) : '',
			);
		}
		$s    = cmm_settings();
		$data = array(
			'menu'     => (int) $menu['id'],
			'rest'     => esc_url_raw( rest_url( CMM_REST::NS . '/quote' ) ),
			'nonce'    => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
			'dishes'   => $dishes,
			'cats'     => $cats,
			'rules'    => CMM_Quote::client_rules( $menu ),
			'money'    => array(
				'currency' => $s['currency'],
				'position' => $s['currency_position'],
				'decimals' => (int) $s['decimals'],
			),
			'i18n'     => array(
				'remove'      => __( 'Remove', 'catering-menu-manager' ),
				'children'    => __( 'children', 'catering-menu-manager' ),
				'adults'      => __( 'adults', 'catering-menu-manager' ),
				'persons'     => __( 'persons', 'catering-menu-manager' ),
				'sum'         => __( 'Subtotal', 'catering-menu-manager' ),
				'discount'    => __( 'Discount', 'catering-menu-manager' ),
				'delivery'    => __( 'Delivery', 'catering-menu-manager' ),
				'free'        => __( 'Free', 'catering-menu-manager' ),
				'total'       => __( 'Estimated total', 'catering-menu-manager' ),
				'onRequest'   => __( 'Price on request', 'catering-menu-manager' ),
				'reqNote'     => __( 'Some choices have price on request and are not included in the total.', 'catering-menu-manager' ),
				'selected'    => __( 'selected', 'catering-menu-manager' ),
				'added'       => __( 'Added', 'catering-menu-manager' ),
				'add'         => __( 'Add', 'catering-menu-manager' ),
				'chooseTime'  => __( 'Choose a time', 'catering-menu-manager' ),
				'minQty'      => __( 'Minimum %s', 'catering-menu-manager' ),
				'minOrder'    => __( 'The minimum order amount is %s.', 'catering-menu-manager' ),
				'freeFrom'    => __( 'Free delivery for orders over %s.', 'catering-menu-manager' ),
				'closedDay'   => __( 'We do not take orders on this day. Choose another date.', 'catering-menu-manager' ),
				'checking'    => __( 'Checking the order…', 'catering-menu-manager' ),
				'error'       => __( 'Something went wrong. Please try again.', 'catering-menu-manager' ),
				'copied'      => __( 'The link has been copied', 'catering-menu-manager' ),
				'sent'        => __( 'Thank you for your order! We will contact you as soon as possible.', 'catering-menu-manager' ),
				'fixedLine'   => __( 'Complete menu', 'catering-menu-manager' ),
				'perOrder'    => __( 'per order', 'catering-menu-manager' ),
				'items'       => __( 'dishes', 'catering-menu-manager' ),
			),
		);
		echo '<script type="application/json" class="cmm-data">' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . '</script>';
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

	/**
	 * Preview (?cmm_preview=ID) and print (?cmm_print=ID) views.
	 */
	public static function special_views() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['cmm_preview'] ) ) {
			if ( ! cmm_can_manage() ) {
				auth_redirect();
			}
			$menu = CMM_DB::menu( absint( $_GET['cmm_preview'] ) );
			if ( ! $menu ) {
				wp_die( esc_html__( 'Menu not found.', 'catering-menu-manager' ) );
			}
			nocache_headers();
			add_filter( 'pre_get_document_title', static function () use ( $menu ) {
				return __( 'Preview:', 'catering-menu-manager' ) . ' ' . $menu['name'];
			} );
			get_header();
			echo '<div class="cmm-preview-page" style="max-width:1200px;margin:30px auto;padding:0 16px;">';
			echo self::render( $menu, shortcode_atts( array( 'id' => $menu['id'], 'layout' => '', 'images' => '', 'search' => 'yes', 'filters' => 'yes', 'nav' => 'yes', 'title' => 'yes', 'order' => 'yes', 'print' => 'yes' ), array() ), true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</div>';
			get_footer();
			exit;
		}
		if ( isset( $_GET['cmm_print'] ) ) {
			$menu = CMM_DB::menu( absint( $_GET['cmm_print'] ) );
			if ( ! $menu || ( 'published' !== $menu['status'] && ! cmm_can_manage() ) ) {
				wp_die( esc_html__( 'Menu not found.', 'catering-menu-manager' ) );
			}
			self::print_view( $menu );
			exit;
		}
		// phpcs:enable
	}

	/**
	 * Standalone printable page (browser "Save as PDF").
	 *
	 * @param array $menu Menu.
	 */
	protected static function print_view( $menu ) {
		$catalogue = CMM_Quote::catalogue( $menu );
		$sections  = self::sections( $menu, $catalogue );
		$allergen  = cmm_allergens();
		$diets     = cmm_diets();
		$fixed     = 'fixed' === $menu['menu_type'];
		$show_px   = ! empty( $menu['settings']['show_prices'] ) && ! $fixed;
		$accent    = sanitize_hex_color( cmm_setting( 'accent_color' ) );
		$name      = cmm_t( $menu['name'], "menu_{$menu['id']}_name" );
		nocache_headers();
		?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $name . ' – ' . get_bloginfo( 'name' ) ); ?></title>
<style>
	body{font-family:Georgia,'Times New Roman',serif;color:#222;max-width:800px;margin:30px auto;padding:0 20px;line-height:1.45}
	h1{font-size:30px;margin:0 0 4px;color:<?php echo esc_html( $accent ? $accent : '#b5651d' ); ?>}
	.site{font-size:14px;color:#666;margin:0 0 18px}
	h2{font-size:21px;border-bottom:2px solid <?php echo esc_html( $accent ? $accent : '#b5651d' ); ?>;padding-bottom:4px;margin:26px 0 10px;break-after:avoid}
	h3{font-size:17px;margin:16px 0 6px}
	.d{display:flex;justify-content:space-between;gap:16px;margin:0 0 10px;break-inside:avoid}
	.n{font-weight:bold}.p{white-space:nowrap;font-weight:bold}
	.x{font-size:13px;color:#555}
	.desc p{margin:0 0 4px}
	.bar{position:sticky;top:0;background:#fff;padding:10px 0;margin-bottom:10px;border-bottom:1px solid #ddd}
	.bar button{font-size:17px;padding:10px 18px;cursor:pointer;border-radius:6px;border:0;background:#2271b1;color:#fff}
	@media print{.bar{display:none}body{margin:0}}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()"><?php esc_html_e( 'Print / save as PDF', 'catering-menu-manager' ); ?></button></div>
<h1><?php echo esc_html( $name ); ?></h1>
<p class="site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?><?php echo $fixed ? ' · ' . esc_html( cmm_price_label( $menu['fixed_price'], 'person' ) ) : ''; ?></p>
<?php if ( $menu['description'] ) : ?>
	<div><?php echo wp_kses_post( wpautop( $menu['description'] ) ); ?></div>
<?php endif; ?>
<?php
$print_dish = static function ( $d ) use ( $allergen, $diets, $show_px ) {
	$extra = array();
	if ( $d['diets'] ) {
		$extra[] = implode( ', ', array_intersect_key( $diets, array_flip( $d['diets'] ) ) );
	}
	if ( $d['allergens'] ) {
		$extra[] = __( 'Allergens:', 'catering-menu-manager' ) . ' ' . implode( ', ', array_intersect_key( $allergen, array_flip( $d['allergens'] ) ) );
	}
	echo '<div class="d"><div><div class="n">' . esc_html( cmm_t( $d['name'], "dish_{$d['id']}_name" ) ) . '</div>';
	if ( $d['description'] ) {
		echo '<div class="desc">' . cmm_rich_html( cmm_t( $d['description'], "dish_{$d['id']}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
	}
	if ( $extra ) {
		echo '<div class="x">' . esc_html( implode( ' · ', $extra ) ) . '</div>';
	}
	echo '</div>';
	if ( $show_px ) {
		echo '<div class="p">' . esc_html( $d['price_label'] ) . '</div>';
	}
	echo '</div>';
};
foreach ( $sections as $sec ) {
	echo '<h2>' . esc_html( cmm_t( $sec['category']['name'], "category_{$sec['category']['id']}_name" ) ) . '</h2>';
	array_map( $print_dish, $sec['dishes'] );
	foreach ( $sec['children'] as $child ) {
		echo '<h3>' . esc_html( cmm_t( $child['category']['name'], "category_{$child['category']['id']}_name" ) ) . '</h3>';
		array_map( $print_dish, $child['dishes'] );
	}
}
?>
</body>
</html>
		<?php
	}
}
