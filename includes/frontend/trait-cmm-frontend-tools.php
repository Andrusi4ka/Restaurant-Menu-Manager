<?php
/**
 * Front-end: the search, the category buttons or pictures and the filters.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Tools {

	/**
	 * The search field (Settings → Appearance → Search): width, “×”, the
	 * number found, and where it looks (data-scope, read by front.js).
	 *
	 * @param string $uid Id of the menu block.
	 * @return string
	 */
	protected static function search_html( $uid ) {
		$s     = cmm_settings();
		$clear = ! empty( $s['search_clear'] );
		// The search button: icon / text / both, in the field or next to it, its colours.
		$btn   = '';
		$vars  = '';
		$place = '';
		$devs  = cmm_search_btn_devs( $s ); // On each screen; off on one: hidden there (a class).
		$nobtn = '';
		foreach ( $devs as $dev => $on ) {
			$nobtn .= $on ? '' : ' no-btn-' . $dev;
		}
		if ( in_array( true, $devs, true ) ) {
			$view  = in_array( $s['search_btn_view'], array( 'icon', 'text', 'both' ), true ) ? $s['search_btn_view'] : 'icon';
			$place = 'outside' === $s['search_btn_place'] ? 'outside' : 'inside';
			$label = __( 'Search', 'restaurant-menu-manager' );
			$icon  = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="2.2" fill="none"/><path d="M15.5 15.5L20 20" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
			$btn   = '<button type="button" class="cmm-search__btn cmm-search__btn--' . $view . '"' . ( 'icon' === $view ? ' aria-label="' . esc_attr( $label ) . '"' : '' ) . '>' .
				( 'text' !== $view ? $icon : '' ) . ( 'icon' !== $view ? '<span>' . esc_html( $label ) . '</span>' : '' ) . '</button>';
		}
		$vars .= self::search_field_vars( $s );
		$cls   = 'cmm-search cmm-search--full' . // The whole width (a narrow one was a setting before).
			( $clear ? ' has-clear' : '' ) . ( $btn ? ' has-btn cmm-search--btn-' . $place . $nobtn : '' );
		$out   = '<div class="' . esc_attr( $cls ) . '" data-scope="' . ( 'menu' === $s['search_scope'] ? 'menu' : 'all' ) . '"' . ( $vars ? ' style="' . esc_attr( $vars ) . '"' : '' ) . '>' .
			'<label class="cmm-sr" for="' . esc_attr( $uid ) . '-q">' . esc_html__( 'Search the menu', 'restaurant-menu-manager' ) . '</label>' .
			( 'outside' === $place ? '<span class="cmm-search__line">' : '' ) .
			'<span class="cmm-search__box"><input type="search" id="' . esc_attr( $uid ) . '-q" class="cmm-search__input" placeholder="' . esc_attr__( 'Search for dishes, ingredients or categories…', 'restaurant-menu-manager' ) . '" autocomplete="off" enterkeyhint="search">';
		if ( $clear ) {
			$out .= '<button type="button" class="cmm-search__clear" aria-label="' . esc_attr__( 'Clear the search', 'restaurant-menu-manager' ) . '" hidden><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" fill="none"/></svg></button>';
		}
		$out .= ( 'inside' === $place ? $btn : '' ) . '</span>' . ( 'outside' === $place ? $btn . '</span>' : '' );
		if ( ! empty( $s['search_count'] ) ) {
			$out .= '<p class="cmm-search__count" role="status" aria-live="polite" hidden>' . esc_html__( 'Dishes found:', 'restaurant-menu-manager' ) . ' <b></b></p>';
		}
		return $out . '</div>';
	}

	/**
	 * The search field's CSS variables (Settings → Appearance → Search): on
	 * each screen margin, border, padding, corners (empty: as now,
	 * cmm_search_look()); its border-style; its colours normal / focus.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function search_field_vars( $s ) {
		if ( ! cmm_search_box_on( $s ) ) { // Style of the search off: the field and its shadow as now (the values set are kept for later).
			$d = cmm_default_settings();
			foreach ( cmm_search_shadow_keys() as $k ) {
				$s[ $k ] = $d[ $k ];
			}
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'search_' . $g ]           = array();
				$s[ 'search_' . $g . '_unit' ] = 'px';
			}
			$s['search_border_style'] = '';
			$s['search_bcolor']       = ''; // Its colours are in the same card.
			$s['search_bcolor_focus'] = '';
			$s['search_bg']           = '';
			$s['search_bg_focus']     = '';
		}
		$look  = cmm_search_look();
		$vars  = '';
		$units = array(
			'margin'  => cmm_box_units( $s['search_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['search_padding_unit'] ),
			'radius'  => cmm_box_units( $s['search_radius_unit'] ),
		);
		$boxes = array();
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$boxes[ $v ] = cmm_look_box( $s, 'search', $g, $look );
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			foreach ( array( 'm' => 'margin', 'bw' => 'border', 'p' => 'padding', 'r' => 'radius' ) as $v => $g ) {
				$parts = array();
				foreach ( $boxes[ $v ][ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-sf-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
			// The height it has now (48 px) only with the padding it has now; its own padding: as high as that makes it.
			$vars .= '--cmm-sf-mh-' . $dev . ':' . ( $boxes['p'][ $dev ] === $look['padding'] && 'px' === $units['padding'][0] && 'px' === $units['padding'][2] ? '48px' : '0' ) . ';';
		}
		if ( in_array( $s['search_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-sf-bs:' . $s['search_border_style'] . ';';
		}
		foreach ( array( '' => '', '_focus' => 'f' ) as $sfx => $p ) {
			foreach ( array( 'bg' => 'bg', 'color' => 'c', 'bcolor' => 'bc' ) as $k => $v ) {
				$col = cmm_sanitize_color( $s[ 'search_' . $k . $sfx ] );
				if ( $col ) {
					$vars .= '--cmm-sf-' . $p . $v . ':' . $col . ';';
				}
			}
		}
		// The shadow of the field and of its button; focus: its own (or as normal / none).
		$sh    = cmm_shadow_css( $s, 'search', array( 'focus' ) );
		$vars .= '--cmm-sf-sh:' . $sh['normal'] . ';--cmm-sf-shf:' . $sh['focus'] . ';';
		// The size of the text on each screen (an empty tablet / phone: the larger screen's; all empty: as now).
		foreach ( cmm_dev_chain( $s['search_font_size'], '' ) as $dev => $fs ) {
			if ( is_numeric( $fs ) ) {
				$vars .= '--cmm-sf-fs-' . $dev . ':' . max( 10, min( 40, (int) $fs ) ) . 'px;';
			}
		}
		// Its font and weight (as the other texts: empty = as now).
		if ( in_array( $s['search_font'], array( 'main', 'heading' ), true ) ) {
			$vars .= '--cmm-sf-ff:var(' . ( 'heading' === $s['search_font'] ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit);';
		}
		foreach ( cmm_dev_chain( $s['search_font_weight'], '' ) as $dev => $fw ) {
			if ( in_array( (string) $fw, array( '300', '400', '500', '600', '700', '800' ), true ) ) {
				$vars .= '--cmm-sf-fw-' . $dev . ':' . $fw . ';';
			}
		}
		if ( cmm_sanitize_color( $s['search_bcolor_focus'] ) ) {
			$vars .= '--cmm-sf-fo:none;'; // Its own focus border colour: instead of the outline.
		}
		return $vars;
	}

	/**
	 * Where the search field is: top | below | filters | dishes (over the dishes, under the filters).
	 */
	protected static function search_place() {
		$p = cmm_settings()['search_place'];
		return in_array( $p, array( 'top', 'below', 'filters', 'dishes' ), true ) ? $p : 'top';
	}

	/**
	 * Classes and style attribute of a row of category or filter buttons:
	 * their own look (Choosing a category: as the menu tabs or the chips_…
	 * settings; Filters: always the filt_… settings – the same kinds as the
	 * menu tabs').
	 *
	 * @param string $p chips (the category buttons) | filt (the filter buttons).
	 * @return array [ classes, ' style="…"' or '' ].
	 */
	protected static function chips_look( $p = 'chips' ) {
		$s = cmm_settings();
		if ( 'filt' !== $p && 'menus' === $s['cat_view'] ) { // As the menus: the look of their tabs.
			return array( ' ' . self::tabs_classes( $s ), ' style="' . esc_attr( self::tabs_vars( $s ) ) . '"' );
		}
		$view = cmm_chips_view( $s, $p );
		return array( ' ' . self::tabs_classes( $view ), ' style="' . esc_attr( self::tabs_vars( $view ) ) . '"' );
	}

	/**
	 * The category buttons of a menu (“All · Starters · Mains …”) or its
	 * category pictures; on a page nav="no" in the shortcode leaves them out.
	 *
	 * @param int   $mid      Menu id.
	 * @param array $sections Sections of sections().
	 * @param array $subs     Menus inside.
	 * @return string
	 */
	protected static function category_nav( $mid, $sections, $subs = array() ) {
		if ( 'images' === cmm_cat_view() ) {
			return self::category_tiles( $mid, $sections, $subs );
		}
		$look = self::chips_look();
		// Settings → Appearance → Categories: filter, filter and scroll to the dishes, or
		// scroll to the category with all staying (no “All” then; the first button is lit at first).
		// front.js: data-mode.
		$mode   = cmm_cat_mode();
		$anchor = 'anchor' === $mode;
		// Buttons with a picture (Settings → Appearance → Categories): a small picture
		// before the name, its size and shape as set; the buttons' own look otherwise.
		$s    = cmm_settings();
		$pics = cmm_cat_pics( $s );
		$off  = 'menus' === $s['cat_view'] ? cmm_menu_pics_off( $s['menus_nav'], $s ) : ( 'chips' === $s['cat_view'] ? array() : array_keys( cmm_dev_bools( $s['catnav_pics'] ), false, true ) ); // The screens without the picture.
		$own  = 'buttons' === $s['cat_view']; // The tabs' own look: their Style (Block, Image) too, as the menu tabs'.
		// Style of the category choice tabs → Image → Icon: one icon instead of the category pictures, on the same screens.
		$icon = '';
		if ( $own && 'icon' === $s['chipimg_kind'] ) {
			$icon = $pics ? cmm_tabicon_html( $s, 'chipicon' ) : '';
			$pics = false;
		}
		$cls  = $look[0] . ( $own ? ' cmm-nav--catown' : '' ) . ( $pics ? ' cmm-nav--pics cmm-nav--pics-dev' . cmm_dev_classes( $off, 'cmm-nav--nopics' ) : '' );
		$vars = '';
		if ( $own ) {
			// Style of the category choice tabs → Block: the block round all the tabs.
			$box   = self::tabsbox_look( $s, 'chipsbox', 'chipsfix', cmm_chips_view( $s ) );
			$cls  .= $box[0];
			$vars .= $box[1];
			if ( '' !== $icon ) {
				$cls  .= ' has-tabicon' . cmm_dev_classes( $off, 'cmm-nav--noicon' );
				$vars .= self::tabicon_vars( $s, 'chipicon_' );
			}
		}
		if ( $pics ) {
			// The picture's size and shape on each screen (empty: as the larger one).
			$of    = 'menus' === $s['cat_view'] ? 'menunav_' : 'cat_chip_'; // As the menus: their tabs' picture.
			$img   = cmm_dev_chain( $s[ $of . 'img' ], '32' );
			$shape = cmm_dev_chain( $s[ $of . 'shape' ], 'round' );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$vars .= '--cmm-chip-img-' . $dev . ':' . max( 20, min( 64, (int) $img[ $dev ] ) ) . 'px;--cmm-chip-r-' . $dev . ':' . ( 'rounded' === $shape[ $dev ] ? '22%' : '50%' ) . ';';
			}
			if ( $own ) {
				// Image → the category picture: its place, its own corners (else the shape), padding, background in each state.
				$vars .= self::tabpic_vars( $s, 'catnav_' );
				$cls  .= '' !== cmm_sanitize_color( $s['catnav_bg'] ) . cmm_sanitize_color( $s['catnav_bg_hover'] ) . cmm_sanitize_color( $s['catnav_bg_active'] ) ? ' has-tpbg' : '';
			}
		}
		$size = $vars ? ' style="' . esc_attr( $vars ) . '"' : '';
		if ( $vars && '' !== $look[1] ) {
			// The buttons' look already has a style attribute: the picture goes into it.
			$look[1] = str_replace( ' style="', ' style="' . esc_attr( $vars ), $look[1] );
			$size    = '';
		}
		$name = static function ( $text, $pic ) use ( $pics, $icon ) {
			return $icon . ( $pics ? $pic . '<span class="cmm-chip__name">' . esc_html( $text ) . '</span>' : esc_html( $text ) );
		};
		$out = '<nav class="cmm-nav' . esc_attr( $cls ) . '"' . $look[1] . $size . ( 'filter' === $mode ? '' : ' data-mode="' . esc_attr( $mode ) . '"' ) . ' aria-label="' . esc_attr__( 'Categories', 'restaurant-menu-manager' ) . '">';
		if ( ! $anchor ) {
			$out .= '<button type="button" class="cmm-chip is-active" data-cat="">' . $name( __( 'All', 'restaurant-menu-manager' ), $pics ? self::chip_pic( (int) $s['cats_all_img'], '', true ) : '' ) . '</button>';
		}
		$first = $anchor;
		foreach ( $sections as $sec ) {
			$cid = (int) $sec['category']['id'];
			// A button, not a “#” link (some themes scroll to every “#” link); the address of the category is in data-href.
			$label = cmm_t( $sec['category']['name'], "category_{$cid}_name" );
			$out  .= '<button type="button" class="cmm-chip' . ( $first ? ' is-active' : '' ) . '" data-cat="' . esc_attr( $cid ) . '" data-href="#' . esc_attr( self::cat_anchor( $mid, $sec['category'] ) ) . '">' . $name( $label, $pics ? self::chip_pic( empty( $sec['category']['image_id'] ) ? 0 : cmm_image_id( (int) $sec['category']['image_id'] ), $label ) : '' ) . '</button>';
			$first = false;
		}
		// The menus inside this one (“Breakfast package”): a button each, after the categories, as on the page.
		foreach ( $subs as $sub ) {
			$sid   = (int) $sub['id'];
			$label = cmm_t( $sub['name'], "menu_{$sid}_name" );
			$out  .= '<button type="button" class="cmm-chip cmm-chip--submenu' . ( $first ? ' is-active' : '' ) . '" data-cat="menu-' . esc_attr( $sid ) . '" data-href="#meny-' . esc_attr( $sid ) . '">' . $name( $label, $pics ? self::chip_pic( isset( $sub['settings']['image_id'] ) ? (int) $sub['settings']['image_id'] : 0, $label ) : '' ) . '</button>';
			$first = false;
		}
		return $out . '</nav>';
	}

	/**
	 * The small picture of a category button (buttons with a picture): the
	 * image, else the first letter of the name (“All”: four small squares).
	 * Decorative: the name follows.
	 *
	 * @param int    $image Attachment id.
	 * @param string $name  Name.
	 * @param bool   $all   “All”.
	 * @return string
	 */
	protected static function chip_pic( $image, $name, $all = false ) {
		$img = $image ? wp_get_attachment_image( $image, 'thumbnail', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
		if ( $img ) {
			return '<span class="cmm-chip__img" aria-hidden="true">' . $img . '</span>';
		}
		if ( $all ) {
			return '<span class="cmm-chip__img is-all" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" focusable="false"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span>';
		}
		return '<span class="cmm-chip__img is-empty" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) ) . '</span>';
	}

	/**
	 * The search, buttons and filters above the dishes (.cmm-tools): staying at
	 * the top while scrolling, or not (Choosing a category → Behaviour). With
	 * category pictures they do not: a small copy of the pictures does
	 * (front.js setupCompact()).
	 *
	 * @param bool $tiles The category buttons are pictures.
	 * @param bool $menus The menu tabs are in it (Choosing a menu → Behaviour: staying at the top).
	 * @return string ' cmm-tools--tiles', ' cmm-tools--static', ' has-menutop' or ''.
	 */
	protected static function tools_class( $tiles, $menus = false ) {
		// The menu tabs in it: it stays at the top for them too (Choosing a menu → Behaviour), with their space above.
		$menus = $menus && ! empty( cmm_settings()['menunav_sticky'] );
		$top   = $menus && cmm_menu_offsets() ? ' has-menutop' : '';
		$cats  = ! empty( cmm_settings()['cat_sticky'] );
		if ( $tiles ) { // Big category pictures in it: it never stays (their small copy does, if they are to stay).
			return $cats ? ' cmm-tools--tiles' : ' cmm-tools--static';
		}
		return $cats || $menus ? $top : ' cmm-tools--static';
	}

	/**
	 * The category buttons as pictures (Settings → Appearance → Filters and
	 * categories → Category buttons: Pictures): the category's picture (else
	 * the first letter), a menu inside with its own, “All” (not for anchors)
	 * with the picture set; the look of the categories' own picture settings.
	 * The same data-cat / data-href / data-mode as the buttons, so front.js
	 * works with them the same; on each screen a grid or one row (tiles_nav()).
	 *
	 * @param int   $mid      Menu id.
	 * @param array $sections Sections of sections().
	 * @param array $subs     The menus inside.
	 * @return string
	 */
	protected static function category_tiles( $mid, $sections, $subs ) {
		$s      = cmm_cats_view();
		$mode   = cmm_cat_mode();
		$anchor = 'anchor' === $mode;
		$tiles  = '';
		$total  = 0;
		$first  = $anchor;
		foreach ( $sections as $sec ) {
			$cat = $sec['category'];
			$cid = (int) $cat['id'];
			$n   = count( $sec['dishes'] );
			foreach ( $sec['children'] as $child ) {
				$n += count( $child['dishes'] );
			}
			$total += $n;
			$name   = cmm_t( $cat['name'], "category_{$cid}_name" );
			$tiles .= self::tile( ' data-cat="' . esc_attr( $cid ) . '" data-href="#' . esc_attr( self::cat_anchor( $mid, $cat ) ) . '"', $name, self::tile_pic( empty( $cat['image_id'] ) ? 0 : cmm_image_id( (int) $cat['image_id'] ), $name, false, $s ), $n, $first, $s );
			$first  = false;
		}
		foreach ( $subs as $sub ) {
			$sid    = (int) $sub['id'];
			$n      = count( CMM_Quote::catalogue( $sub ) );
			$total += $n;
			$name   = cmm_t( $sub['name'], "menu_{$sid}_name" );
			$tiles .= self::tile( ' data-cat="menu-' . esc_attr( $sid ) . '" data-href="#meny-' . esc_attr( $sid ) . '"', $name, self::tile_pic( isset( $sub['settings']['image_id'] ) ? $sub['settings']['image_id'] : 0, $name, false, $s ), $n, $first, $s );
			$first  = false;
		}
		if ( ! $anchor ) {
			$tiles = self::tile( ' data-cat=""', __( 'All', 'restaurant-menu-manager' ), self::tile_pic( $s['menus_all_img'], '', true ), $total, true, $s ) . $tiles;
		}
		return self::tiles_nav( $s, $tiles, 'cmm-nav--cats cmm-cattiles', __( 'Categories', 'restaurant-menu-manager' ), 'filter' === $mode ? '' : ' data-mode="' . esc_attr( $mode ) . '"' );
	}

	/**
	 * Diet buttons and the allergy filter, as set under Settings → Appearance →
	 * Filters and categories: which of them, buttons nothing matches hidden
	 * (front.js), “Clear filters”. Nothing to show: ''.
	 *
	 * @param array $diets    key => label.
	 * @param array $allergen key => label.
	 * @return string
	 */
	protected static function filters_html( $diets, $allergen ) {
		$s        = cmm_settings();
		// Turned off under Settings → General → Dish fields: no filter either.
		$diets    = empty( $s['filter_diets'] ) || ! cmm_feature( 'diets' ) ? array() : $diets;
		$allergen = empty( $s['filter_allergens'] ) || ! cmm_feature( 'allergens' ) ? array() : $allergen;
		if ( ! $diets && ! $allergen ) {
			return '';
		}
		$look  = self::chips_look( 'filt' );
		// Style of the filter buttons → Block: the block round all the buttons (as the menu and category tabs').
		$box   = self::tabsbox_look( $s, 'filtbox', 'filtfix', cmm_chips_view( $s, 'filt' ) );
		$look  = array( $look[0] . $box[0], '' === $box[1] ? $look[1] : str_replace( ' style="', ' style="' . esc_attr( $box[1] ), $look[1] ) );
		$show  = in_array( $s['icon_show'], array( 'both', 'icon', 'text' ), true ) ? $s['icon_show'] : 'both';
		$chips = 'chips' === $s['allergen_view'];
		$out   = '<div class="cmm-filters cmm-filters--icons-' . esc_attr( $show ) . esc_attr( $look[0] ) . '"' . $look[1] . ( empty( $s['filter_hide_empty'] ) ? '' : ' data-hide-empty="1"' ) . '>';
		foreach ( $diets as $key => $label ) {
			// The icon only: the name as a tip and for screen readers.
			$out .= '<button type="button" class="cmm-chip cmm-chip--diet" data-diet="' . esc_attr( $key ) . '" aria-pressed="false"' . ( 'icon' === $show ? ' title="' . esc_attr( $label ) . '"' : '' ) . '>' . cmm_icon_label( $key, $label, $show ) . '</button>';
		}
		if ( $allergen ) {
			// A ticked allergen hides the dishes with it (front.js); as buttons: each tick is a button.
			$items = '';
			foreach ( $allergen as $key => $label ) {
				$items .= '<label' . ( $chips ? ' class="cmm-chip cmm-chip--allergen"' . ( 'icon' === $show ? ' title="' . esc_attr( $label ) . '"' : '' ) : '' ) . '><input type="checkbox" value="' . esc_attr( $key ) . '"> ' . cmm_icon_label( $key, $label, $chips ? $show : ( 'icon' === $show ? 'both' : $show ) ) . '</label>';
			}
			if ( $chips ) {
				$out .= '<div class="cmm-allergen-filter cmm-allergen-filter--chips"><p>' . esc_html__( 'Hide dishes that contain:', 'restaurant-menu-manager' ) . '</p><div class="cmm-allergen-filter__list">' . $items . '</div></div>';
			} else {
				// The button stays in the row of buttons; its list opens as a row of its own under them (front.js).
				$pid  = wp_unique_id( 'cmm-allergens-' );
				$out .= '<div class="cmm-allergen-filter"><button type="button" class="cmm-allergen-filter__toggle" aria-expanded="false" aria-controls="' . esc_attr( $pid ) . '">' . esc_html__( 'Allergy filter', 'restaurant-menu-manager' ) . '</button><div class="cmm-allergen-filter__panel" id="' . esc_attr( $pid ) . '" hidden><p>' . esc_html__( 'Hide dishes that contain:', 'restaurant-menu-manager' ) . '</p><div class="cmm-allergen-filter__list">' . $items . '</div></div></div>';
			}
		}
		if ( ! empty( $s['filter_clear'] ) ) {
			$out .= '<button type="button" class="cmm-filters__clear" hidden>' . esc_html__( 'Clear filters', 'restaurant-menu-manager' ) . '</button>';
		}
		return $out . '</div>';
	}
}
