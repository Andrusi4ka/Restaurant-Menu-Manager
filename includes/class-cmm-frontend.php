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
		add_shortcode( 'catalog_commerce', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'catering_menu', array( __CLASS__, 'shortcode' ) ); // Old name, still works.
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
		if ( $post && ( has_shortcode( (string) $post->post_content, 'catalog_commerce' ) || has_shortcode( (string) $post->post_content, 'catering_menu' ) ) ) {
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
	 * [catalog_commerce id="1" layout="list|grid|compact" images="yes|no" search="yes" filters="yes" nav="yes" title="yes" print="no"]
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
				'menus'   => '', // Several menus: 'tabs' | 'images' ('' = Settings → Appearance).
				'has_children' => 'no', // Set by render_group(): no “no dishes yet” in a menu that holds menus.
			),
			$atts,
			'catalog_commerce'
		);

		// No id: every menu that is shown on the website (owner: “Show on the website”).
		if ( ! absint( $atts['id'] ) ) {
			return self::render_all( $atts );
		}

		$menu = CMM_DB::menu( $atts['id'] );
		if ( ! $menu ) {
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'WP Catalog Commerce: menu not found. Check the id in the shortcode.', 'wp-catalog-commerce' ) . '</p>' : '';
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

		// A menu with shown menus inside it (“Breakfasts”): together with them.
		if ( ! $menu['parent_id'] ) {
			$children = self::child_menus( $menu['id'], self::visible_menus() );
			if ( $children ) {
				return self::render_group( array( $menu ), array( (int) $menu['id'] => $children ), $atts );
			}
		}
		return self::render( $menu, $atts, $preview );
	}

	/**
	 * Menus that are shown on the website now: published and in season.
	 *
	 * @return array id => menu, in the order of the menus page.
	 */
	protected static function visible_menus() {
		$today = cmm_now()->format( 'Y-m-d' );
		$out   = array();
		foreach ( CMM_DB::menus() as $m ) {
			if ( 'published' === $m['status'] && CMM_Quote::menu_in_season( $m, $today ) ) {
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
	 * All menus shown on the website ([catalog_commerce] without id), in the
	 * order of the menus page. Menus inside another menu are shown inside it;
	 * a hidden parent hides its menus too. Hidden menus are left out for
	 * everybody (also administrators), so the owner sees the page as a
	 * visitor does.
	 *
	 * @param array $atts Shortcode attributes.
	 */
	public static function render_all( $atts ) {
		$visible = self::visible_menus();
		$top     = array();
		$kids    = array();
		foreach ( $visible as $id => $m ) {
			if ( ! $m['parent_id'] ) {
				$top[]       = $m;
				$kids[ $id ] = self::child_menus( $id, $visible );
			}
		}
		if ( ! $top ) {
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'No menu is shown on the website now. Turn on “Show on the website” in a menu.', 'wp-catalog-commerce' ) . '</p>' : '';
		}
		return self::render_group( $top, $kids, $atts );
	}

	/**
	 * Several menus: the menus as pictures to choose one (Settings →
	 * Appearance, or menus="images"), in one of the layouts of
	 * cmm_menu_tile_layouts(). A menu without a picture shows the first letter
	 * of its name; “All” its own picture or four small squares.
	 *
	 * @param array $top Menus of their own.
	 */
	public static function menu_tiles( $top ) {
		$s      = cmm_settings();
		$layout = 'band' === $s['menus_tile'] ? 'above' : $s['menus_tile']; // “band” was the earlier name.
		$layout = isset( cmm_menu_tile_layouts()[ $layout ] ) ? $layout : 'below';
		$count  = ! empty( $s['menus_tile_count'] );
		$today  = cmm_now()->format( 'Y-m-d' );
		$tile   = function ( $filter, $name, $pic, $n, $active ) use ( $count ) {
			/* translators: %d: number of dishes */
			$sub = $count ? '<span class="cmm-menutile__count">' . esc_html( sprintf( _n( '%d dish', '%d dishes', $n, 'wp-catalog-commerce' ), $n ) ) . '</span>' : '';
			return '<button type="button" class="cmm-chip cmm-menutile' . ( $active ? ' is-active' : '' ) . '" data-menu-filter="' . esc_attr( $filter ) . '" aria-pressed="' . ( $active ? 'true' : 'false' ) . '">' .
				$pic . '<span class="cmm-menutile__cap"><span class="cmm-menutile__name">' . esc_html( $name ) . '</span>' . $sub . '</span></button>';
		};
		$tiles = '';
		$total = 0;
		foreach ( $top as $m ) {
			$name   = cmm_t( $m['name'], "menu_{$m['id']}_name" );
			$n      = count( CMM_Quote::catalogue( $m, $today ) ); // Dishes shown now.
			$total += $n;
			$img    = ! empty( $m['settings']['image_id'] ) ? wp_get_attachment_image( (int) $m['settings']['image_id'], 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
			$pic    = $img
				? '<span class="cmm-menutile__img">' . $img . '</span>'
				: '<span class="cmm-menutile__img is-empty" aria-hidden="true"><span class="cmm-menutile__letter">' . esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) ) . '</span></span>';
			$tiles .= $tile( $m['id'], $name, $pic, $n, false );
		}
		// “All”: own picture (Settings → Appearance) or four small squares.
		$all_id  = (int) $s['menus_all_img'];
		$all_img = $all_id ? wp_get_attachment_image( $all_id, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
		$all     = $all_img ? '<span class="cmm-menutile__img">' . $all_img . '</span>'
			: '<span class="cmm-menutile__img is-all" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor" focusable="false"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span>';
		$cols = (array) $s['menus_cols'];
		$gap  = (array) $s['menus_gap'];
		$vars = '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-cols-' . $dev . ':' . max( 1, min( 6, (int) ( isset( $cols[ $dev ] ) ? $cols[ $dev ] : 3 ) ) ) . ';--cmm-gap-' . $dev . ':' . max( 0, min( 60, (int) ( isset( $gap[ $dev ] ) ? $gap[ $dev ] : 14 ) ) ) . 'px;';
		}
		// Shape: own ratio (else the layout's own), corners, frame.
		$ratio = isset( cmm_menu_tile_ratios()[ $s['menus_ratio'] ] ) && 'auto' !== $s['menus_ratio'] ? $s['menus_ratio'] : '';
		if ( 'custom' === $ratio ) {
			$ratio = max( 1, min( 50, (int) $s['menus_ratio_w'] ) ) . '/' . max( 1, min( 50, (int) $s['menus_ratio_h'] ) );
		}
		if ( '' !== $ratio ) {
			$vars .= '--cmm-tile-ratio:' . str_replace( '/', ' / ', $ratio ) . ';';
		}
		if ( '' !== (string) $s['menus_radius'] ) {
			$vars .= '--cmm-tile-radius:' . max( 0, min( 40, (int) $s['menus_radius'] ) ) . 'px;';
		}
		$vars .= '--cmm-tile-bw:' . max( 0, min( 6, (int) $s['menus_border'] ) ) . 'px;';
		$bc    = sanitize_hex_color( (string) $s['menus_border_color'] );
		if ( $bc ) {
			$vars .= '--cmm-tile-bc:' . $bc . ';';
		}
		return '<nav style="' . esc_attr( $vars ) . '" class="cmm-nav cmm-nav--menus cmm-menutiles cmm-menutiles--' . esc_attr( $layout ) . ( '' !== $ratio ? ' has-ratio' : '' ) . '" aria-label="' . esc_attr__( 'Menus', 'wp-catalog-commerce' ) . '">' .
			$tile( '', __( 'All', 'wp-catalog-commerce' ), $all, $total, true ) . $tiles . '</nav>';
	}

	/**
	 * Menus with their menus inside. One menu without menus inside: as it is.
	 * Otherwise one search and one set of filters for all at the top, buttons
	 * “All · Breakfasts · Lunch …” when there are several menus (they wrap into
	 * more lines, so there can be many), and the menus one under another with
	 * their titles: first a menu's own dishes, then the menus inside it.
	 *
	 * @param array $top  Menus of their own.
	 * @param array $kids Menu id => menus inside it.
	 * @param array $atts Shortcode attributes.
	 */
	public static function render_group( $top, $kids, $atts ) {
		if ( 1 === count( $top ) && empty( $kids[ $top[0]['id'] ] ) ) {
			return self::render( $top[0], $atts, false );
		}

		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-front' );
		$uid = 'cmm-all-' . ( ++self::$instance );

		// Each menu without its own search, filters and category buttons (they are shared at the top).
		$inner = array_merge(
			$atts,
			array(
				'search'  => 'no',
				'filters' => 'no',
				'nav'     => 'no',
				'title'   => 'no',
			)
		);

		$out  = '<div class="cmm cmm-multi cmm-design-' . esc_attr( cmm_design() ) . '" id="' . esc_attr( $uid ) . '" style="' . esc_attr( self::style_vars() ) . '">';
		$as_images = 'images' === ( in_array( $atts['menus'], array( 'tabs', 'images' ), true ) ? $atts['menus'] : cmm_settings()['menus_nav'] );
		if ( count( $top ) > 1 && $as_images ) {
			$out .= self::menu_tiles( $top );
		}
		$out .= '<div class="cmm-tools">';
		if ( 'yes' === $atts['search'] ) {
			$out .= '<div class="cmm-search"><label class="cmm-sr" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the menu', 'wp-catalog-commerce' ) . '</label>' .
				'<input type="search" id="' . esc_attr( $uid ) . '-q" class="cmm-search__input" placeholder="' . esc_attr__( 'Search for dishes, ingredients or categories…', 'wp-catalog-commerce' ) . '" autocomplete="off"></div>';
		}
		$as_images = 'images' === ( in_array( $atts['menus'], array( 'tabs', 'images' ), true ) ? $atts['menus'] : cmm_settings()['menus_nav'] );
		if ( count( $top ) > 1 && ! $as_images ) {
			$out .= '<nav class="cmm-nav cmm-nav--menus" aria-label="' . esc_attr__( 'Menus', 'wp-catalog-commerce' ) . '"><button type="button" class="cmm-chip is-active" data-menu-filter="" aria-pressed="true">' . esc_html__( 'All', 'wp-catalog-commerce' ) . '</button>';
			foreach ( $top as $m ) {
				// A button, not a “#” link: some themes (e.g. TheFox) scroll the page to every “#” link clicked.
				$out .= '<button type="button" class="cmm-chip" data-menu-filter="' . esc_attr( $m['id'] ) . '" aria-pressed="false">' . esc_html( cmm_t( $m['name'], "menu_{$m['id']}_name" ) ) . '</button>';
			}
			$out .= '</nav>';
		}
		if ( 'yes' === $atts['filters'] ) {
			$out .= '<div class="cmm-filters">';
			foreach ( cmm_diets() as $key => $label ) {
				$out .= '<button type="button" class="cmm-chip cmm-chip--diet" data-diet="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
			}
			$out .= '<details class="cmm-allergen-filter"><summary>' . esc_html__( 'Allergy filter', 'wp-catalog-commerce' ) . '</summary><p>' . esc_html__( 'Hide dishes that contain:', 'wp-catalog-commerce' ) . '</p><div class="cmm-allergen-filter__list">';
			foreach ( cmm_allergens() as $key => $label ) {
				$out .= '<label><input type="checkbox" value="' . esc_attr( $key ) . '"> ' . esc_html( $label ) . '</label>';
			}
			$out .= '</div></details></div>';
		}
		$out .= '</div>';

		foreach ( $top as $m ) {
			$mid      = (int) $m['id'];
			$children = isset( $kids[ $mid ] ) ? $kids[ $mid ] : array();
			$out     .= '<section class="cmm-multi__menu" id="meny-' . esc_attr( $mid ) . '" data-menu-id="' . esc_attr( $mid ) . '">';
			if ( 'no' !== $atts['title'] ) {
				$out .= '<h2 class="cmm-multi__title">' . esc_html( cmm_t( $m['name'], "menu_{$mid}_name" ) ) . '</h2>';
			}
			// A menu that only holds other menus has no dishes of its own – no “no dishes yet”.
			$out .= self::render( $m, array_merge( $inner, array( 'has_children' => $children ? 'yes' : 'no' ) ), false );
			foreach ( $children as $c ) {
				$cid  = (int) $c['id'];
				$out .= '<div class="cmm-multi__sub" id="meny-' . esc_attr( $cid ) . '">' .
					'<h3 class="cmm-multi__subtitle">' . esc_html( cmm_t( $c['name'], "menu_{$cid}_name" ) ) . '</h3>' .
					self::render( $c, $inner, false ) .
					'</div>';
			}
			$out .= '</section>';
		}
		$out .= '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'wp-catalog-commerce' ) . '</p>';
		return $out . '</div>';
	}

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
					'name'        => __( 'Other', 'wp-catalog-commerce' ),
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
		$sections  = self::sections( $menu, $catalogue );
		if ( $fixed ) {
			$sections = self::flat_section( $sections );
		}
		$mid       = (int) $menu['id'];
		$uid       = 'cmm-' . $mid . '-' . self::$instance;

		// “Add” buttons; the cart itself is one for the whole website (CMM_Cart). Without an
		// order form the cart still works, only “Continue to order” is missing.
		$form_ok  = '' !== CMM_WPForms::checkout_mode();
		$ordering = $menu['ordering'] && 'yes' === $atts['order'] && ( 'published' === $menu['status'] || $preview );
		$allergen = cmm_allergens();
		$diets    = cmm_diets();
		$badges   = cmm_badges();

		$classes = array( 'cmm', 'cmm-design-' . cmm_design(), 'cmm--' . $layout, $images ? 'cmm--images' : 'cmm--no-images' );
		// Dish description: shortened to some lines; a click shows it all in the card or opens the dish in a window.
		$lines     = (int) $s['desc_lines'];
		$dish_open = 'modal' === $s['dish_click'] ? 'modal' : 'expand';
		if ( 'modal' === $dish_open ) {
			$classes[] = 'cmm--dish-modal';
		}
		if ( $lines ) {
			$classes[] = 'cmm--clamp';
		}
		$style = self::style_vars() . ( $lines ? '--cmm-desc-lines:' . $lines . ';' : '' );

		ob_start();
		echo '<div id="' . esc_attr( $uid ) . '" class="' . esc_attr( implode( ' ', $classes ) ) . '" data-menu="' . esc_attr( $mid ) . '" data-dish-open="' . esc_attr( $dish_open ) . '" data-desc-lines="' . esc_attr( $lines ) . '" data-close="' . esc_attr__( 'Close', 'wp-catalog-commerce' ) . '" data-copied="' . esc_attr__( 'The link has been copied', 'wp-catalog-commerce' ) . '" style="' . esc_attr( $style ) . '">';

		if ( $preview && ( 'published' !== $menu['status'] || ! CMM_Quote::menu_in_season( $menu, cmm_now()->format( 'Y-m-d' ) ) ) ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Preview – only you as an administrator can see this menu now (draft or out of season).', 'wp-catalog-commerce' ) . '</p>';
		}
		if ( $preview && $menu['ordering'] && ! $form_ok ) {
			echo '<p class="cmm-preview-bar">' . esc_html__( 'Ordering is on, but the order form is not set up yet.', 'wp-catalog-commerce' ) . '</p>';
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
				echo ' · ' . esc_html__( 'Children:', 'wp-catalog-commerce' ) . ' ' . esc_html( cmm_money( $menu['fixed_price_child'] ) );
			}
			if ( $menu['min_persons'] ) {
				/* translators: %d: persons */
				echo ' · ' . esc_html( sprintf( __( 'minimum %d persons', 'wp-catalog-commerce' ), $menu['min_persons'] ) );
			}
			echo '</p>';
			if ( $ordering ) {
				// The whole complex menu goes into the cart as one line.
				echo '<p class="cmm-fixed-add"><button type="button" class="cmm-btn cmm-btn--primary cmm-add-set" data-menu="' . esc_attr( $mid ) . '" data-min="' . esc_attr( (int) $menu['min_persons'] ) . '">' . esc_html__( 'Add the menu', 'wp-catalog-commerce' ) . '</button></p>';
			}
		}
		if ( 'yes' === $atts['print'] ) {
			echo '<p class="cmm-print-link"><a href="' . esc_url( add_query_arg( 'cmm_print', $mid, home_url( '/' ) ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Print / save as PDF', 'wp-catalog-commerce' ) . '</a></p>';
		}
		echo '</header>';

		// Tools: search + filters + category navigation.
		if ( 'yes' === $atts['search'] || 'yes' === $atts['filters'] || ( 'yes' === $atts['nav'] && count( $sections ) > 1 ) ) {
			echo '<div class="cmm-tools">';
			if ( 'yes' === $atts['search'] ) {
				echo '<div class="cmm-search"><label class="cmm-sr" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the menu', 'wp-catalog-commerce' ) . '</label>';
				echo '<input type="search" id="' . esc_attr( $uid ) . '-q" class="cmm-search__input" placeholder="' . esc_attr__( 'Search for dishes, ingredients or categories…', 'wp-catalog-commerce' ) . '" autocomplete="off"></div>';
			}
			if ( 'yes' === $atts['nav'] && count( $sections ) > 1 ) {
				echo '<nav class="cmm-nav" aria-label="' . esc_attr__( 'Categories', 'wp-catalog-commerce' ) . '"><button type="button" class="cmm-chip is-active" data-cat="">' . esc_html__( 'All', 'wp-catalog-commerce' ) . '</button>';
				foreach ( $sections as $sec ) {
					$cid = (int) $sec['category']['id'];
					// A button, not a “#” link (see the menus above); the address of the category is in data-href.
					echo '<button type="button" class="cmm-chip" data-cat="' . esc_attr( $cid ) . '" data-href="#' . esc_attr( self::cat_anchor( $mid, $sec['category'] ) ) . '">' . esc_html( cmm_t( $sec['category']['name'], "category_{$cid}_name" ) ) . '</button>';
				}
				echo '</nav>';
			}
			if ( 'yes' === $atts['filters'] ) {
				echo '<div class="cmm-filters">';
				foreach ( $diets as $key => $label ) {
					echo '<button type="button" class="cmm-chip cmm-chip--diet" data-diet="' . esc_attr( $key ) . '" aria-pressed="false">' . esc_html( $label ) . '</button>';
				}
				echo '<details class="cmm-allergen-filter"><summary>' . esc_html__( 'Allergy filter', 'wp-catalog-commerce' ) . '</summary><p>' . esc_html__( 'Hide dishes that contain:', 'wp-catalog-commerce' ) . '</p><div class="cmm-allergen-filter__list">';
				foreach ( $allergen as $key => $label ) {
					echo '<label><input type="checkbox" value="' . esc_attr( $key ) . '"> ' . esc_html( $label ) . '</label>';
				}
				echo '</div></details></div>';
			}
			echo '</div>';
		}

		echo '<div class="cmm-body"><div class="cmm-main">';
		if ( ! $sections && 'yes' !== $atts['has_children'] ) {
			echo '<p class="cmm-empty">' . esc_html__( 'The menu has no dishes yet.', 'wp-catalog-commerce' ) . '</p>';
		}
		foreach ( $sections as $sec ) {
			$cat = $sec['category'];
			$cid = (int) $cat['id'];
			$flat = ! empty( $cat['flat'] ); // Complex menu: one list, no category heading.
			echo '<section class="cmm-cat' . ( $flat ? ' cmm-cat--flat' : '' ) . '" id="' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" data-cat="' . esc_attr( $cid ) . '">';
			if ( ! $flat ) {
				self::category_image( $cat, $images, 'large' );
				echo '<h3 class="cmm-cat__title">' . esc_html( cmm_t( $cat['name'], "category_{$cid}_name" ) ) . ' <a class="cmm-anchor" href="#' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '" aria-label="' . esc_attr__( 'Link to the category', 'wp-catalog-commerce' ) . '">#</a></h3>';
				if ( ! empty( $cat['description'] ) ) {
					echo '<div class="cmm-cat__desc">' . cmm_rich_html( cmm_t( $cat['description'], "category_{$cid}_description" ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses_post.
				}
			}
			self::render_dishes( $sec['dishes'], $menu, $cat, $flat ? 3 : 4, $images, $ordering, $show_px && ! $fixed );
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
		echo '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'wp-catalog-commerce' ) . '</p>';

		// Allergen legend.
		echo '<p class="cmm-legend">' . esc_html__( 'Do you have allergies? Let us know in the order and we will help you.', 'wp-catalog-commerce' ) . '</p>';
		echo '</div>';

		echo '</div>';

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
				// Shown by front.js only when the description is longer than the lines shown.
				echo '<button type="button" class="cmm-more" hidden aria-expanded="false" data-less="' . esc_attr__( 'Show less', 'wp-catalog-commerce' ) . '">' . esc_html__( 'Read more', 'wp-catalog-commerce' ) . '</button>';
			}
			if ( $ingr ) {
				echo '<p class="cmm-dish__ingr"><span>' . esc_html__( 'Ingredients:', 'wp-catalog-commerce' ) . '</span> ' . esc_html( $ingr ) . '</p>';
			}
			if ( $d['allergens'] ) {
				echo '<p class="cmm-dish__allergens"><span>' . esc_html__( 'Allergens:', 'wp-catalog-commerce' ) . '</span> ';
				foreach ( $d['allergens'] as $a ) {
					echo '<span class="cmm-allergen">' . esc_html( $allergen[ $a ] ) . '</span> ';
				}
				echo '</p>';
			}
			$meta = array();
			if ( $d['min_qty'] && ! $fixed ) {
				/* translators: 1: number, 2: unit */
				$meta[] = sprintf( __( 'Minimum %1$s %2$s', 'wp-catalog-commerce' ), CMM_Quote::num( $d['min_qty'] ), $units[ $d['eff_unit'] ]['qty'] );
			}
			if ( $prices && $menu['settings']['children_enabled'] && null !== $d['eff_child'] ) {
				/* translators: %s: price */
				$meta[] = sprintf( __( 'Children: %s', 'wp-catalog-commerce' ), cmm_money( $d['eff_child'] ) );
			}
			if ( $prices && $d['addons'] ) {
				$meta[] = __( 'Add-ons available', 'wp-catalog-commerce' );
			}
			if ( $meta ) {
				echo '<p class="cmm-dish__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
			}

			echo '<div class="cmm-dish__actions">';
			if ( $ordering && ! $fixed ) {
				echo '<button type="button" class="cmm-btn cmm-btn--primary cmm-add" data-menu="' . esc_attr( $mid ) . '" data-id="' . esc_attr( $id ) . '" data-pp="' . ( in_array( $d['eff_unit'], array( 'person', 'portion' ), true ) ? 1 : 0 ) . '" data-min="' . esc_attr( (float) $d['min_qty'] ) . '" aria-label="' . esc_attr( sprintf( /* translators: %s: dish */ __( 'Add %s', 'wp-catalog-commerce' ), $name ) ) . '">' . esc_html__( 'Add', 'wp-catalog-commerce' ) . '</button>';
			}
			echo '<button type="button" class="cmm-share" data-anchor="meny-' . esc_attr( $mid ) . '-rett-' . esc_attr( $id ) . '" data-title="' . esc_attr( $name ) . '">' . esc_html__( 'Share', 'wp-catalog-commerce' ) . '</button>';
			echo '</div>';

			echo '</div></article></li>';
		}
		echo '</ul>';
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
				wp_die( esc_html__( 'Menu not found.', 'wp-catalog-commerce' ) );
			}
			nocache_headers();
			add_filter( 'pre_get_document_title', static function () use ( $menu ) {
				return __( 'Preview:', 'wp-catalog-commerce' ) . ' ' . $menu['name'];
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
				wp_die( esc_html__( 'Menu not found.', 'wp-catalog-commerce' ) );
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
		$show_px   = cmm_setting( 'show_prices' ) && ! $fixed;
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
<div class="bar"><button type="button" onclick="window.print()"><?php esc_html_e( 'Print / save as PDF', 'wp-catalog-commerce' ); ?></button></div>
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
		$extra[] = __( 'Allergens:', 'wp-catalog-commerce' ) . ' ' . implode( ', ', array_intersect_key( $allergen, array_flip( $d['allergens'] ) ) );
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
