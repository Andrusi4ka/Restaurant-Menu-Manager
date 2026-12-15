<?php
/**
 * Front-end: several menus on a page, chosen with tabs or pictures.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Menu_Choice {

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
			return cmm_can_manage() ? '<p class="cmm-admin-notice">' . esc_html__( 'No menu is shown on the website now. Turn on “Show on the website” in a menu.', 'restaurant-menu-manager' ) . '</p>' : '';
		}
		return self::render_group( $top, $kids, $atts );
	}

	/**
	 * Several menus: the menus as pictures to choose one (Settings →
	 * Appearance, or menus="images"), in one of the layouts of
	 * cmm_menu_tile_layouts(). A menu without a picture shows the first letter
	 * of its name; “All” its own picture or four small squares.
	 *
	 * @param array $top  Menus of their own.
	 * @param bool  $jump A click scrolls to the menu (all stay); else only it is shown.
	 */
	public static function menu_tiles( $top, $jump = false ) {
		$s     = cmm_settings();
		$tiles = '';
		$total = 0;
		foreach ( $top as $m ) {
			$name   = cmm_t( $m['name'], "menu_{$m['id']}_name" );
			$n      = count( CMM_Quote::catalogue( $m ) ); // Dishes shown now.
			$total += $n;
			$tiles .= self::tile( $jump ? ' data-menu-jump="' . esc_attr( $m['id'] ) . '"' : ' data-menu-filter="' . esc_attr( $m['id'] ) . '" aria-pressed="false"', $name, self::tile_pic( isset( $m['settings']['image_id'] ) ? $m['settings']['image_id'] : 0, $name, false, $s ), $n, false, $s );
		}
		// “All”: own picture (Settings → Appearance) or four small squares.
		$all = $jump ? '' : self::tile( ' data-menu-filter="" aria-pressed="true"', __( 'All', 'restaurant-menu-manager' ), self::tile_pic( $s['menus_all_img'], '', true ), $total, true, $s );
		return self::tiles_nav( $s, $all . $tiles, 'cmm-nav--menus', __( 'Menus', 'restaurant-menu-manager' ) );
	}

	/**
	 * Classes of the menu tabs (Settings → Appearance): the look.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function tabs_classes( $s = null ) {
		return 'cmm-tabs cmm-tabs--' . cmm_tab_style( $s ? $s : cmm_settings() )['key'];
	}

	/**
	 * The menu tabs' CSS variables: on each screen the gap, margin, border,
	 * padding and corners; the colours and shadows of each state; the text.
	 * Empty settings: the look's (cmm_tab_styles()).
	 *
	 * @param array|null $s Settings (cmm_chips_view(): the category / filter buttons' own look).
	 * @return string
	 */
	protected static function tabs_vars( $s = null ) {
		$s     = $s ? $s : cmm_settings(); // cmm_chips_view(): the category / filter buttons' own look.
		$look  = cmm_tab_style( $s );
		$own   = cmm_tabs_box_on( $s ); // Off: the look's numbers, in px.
		$vars  = self::tabs_box_vars( $s, $look, $own );
		if ( ! $own ) {
			$s['tabs_bcolor'] = $s['tabs_bcolor_hover'] = $s['tabs_bcolor_active'] = ''; // Off: the look's border colour too.
			// The menu and category tabs, the filter buttons (their Style): the look's background and no shadow too.
			$s['tabs_bg'] = $s['tabs_bg_hover'] = $s['tabs_bg_active'] = '';
			foreach ( preg_grep( '/^tabs_shadow/', array_keys( cmm_default_settings() ) ) as $k ) {
				$s[ $k ] = cmm_default_settings()[ $k ];
			}
		}
		foreach ( cmm_tab_colors( $s ) as $st => $c ) {
			$p     = array( 'normal' => '', 'hover' => 'h', 'active' => 'a' )[ $st ];
			$vars .= '--cmm-tab-' . $p . 'bg:' . $c['bg'] . ';--cmm-tab-' . $p . 'c:' . $c['color'] . ';--cmm-tab-' . $p . 'bc:' . $c['bcolor'] . ';';
		}
		$shadow = cmm_shadow_css( $s, 'tabs' );
		$vars  .= '--cmm-tab-sh:' . $shadow['normal'] . ';--cmm-tab-shh:' . $shadow['hover'] . ';--cmm-tab-sha:' . $shadow['active'] . ';';
		if ( $own && in_array( $s['tabs_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-tab-bs:' . $s['tabs_border_style'] . ';';
		}
		return $vars . self::tabs_text_vars( $s );
	}

	/**
	 * The block round all the menu tabs (Style of the menu choice tabs → Block): margin, border, padding and corners
	 * on each screen, background, border colour, shadow; then the same while it stays at the top (tabsfix_look()).
	 * Nothing set: none. The category tabs' block (chipsbox, chipsfix): the same.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix of the block's keys: tabsbox | chipsbox.
	 * @param string $f Prefix of its state “fixed”: tabsfix | chipsfix.
	 * @param array  $t The settings of the tabs (their look; cmm_chips_view() for the category tabs), null: $s.
	 * @return array [ classes, CSS variables ].
	 */
	protected static function tabsbox_look( $s, $p = 'tabsbox', $f = 'tabsfix', $t = null ) {
		$t   = $t ? $t : $s;
		$fix = self::tabsfix_look( $s, $p, $f, $t );
		if ( ! cmm_tabsbox_on( $s, $p ) ) {
			return $fix;
		}
		$key = cmm_tab_style( $t )['key'];
		$cls = ' has-tabsbox';
		$css = '';
		foreach ( cmm_box_css( $s, $p, cmm_tabsbox_look( $t ) ) as $v => $devs ) {
			foreach ( $devs as $dev => $one ) {
				$css .= '--cmm-tb-' . $v . '-' . $dev . ':' . $one . ';';
			}
		}
		// Segmented stands by its left and right margins (Arrangement → Justify-content) while none of its own is set.
		if ( 'segmented' === $key ) {
			$sides = '';
			foreach ( cmm_box_value( $s[ $p . '_margin' ], cmm_box_max() ) as $m ) {
				$sides .= $m[1] . $m[3];
			}
			$cls .= '' === $sides ? ' cmm-tabsbox--auto' : '';
		}
		$bg = cmm_sanitize_color( $s[ $p . '_bg' ] );
		if ( $bg ) {
			$cls .= ' has-tabsbox-bg'; // Also the bar that stays at the top.
			$css .= '--cmm-tb-bg:' . $bg . ';';
		} elseif ( 'segmented' === $key ) {
			$css .= '--cmm-tb-bg:var(--cmm-card);';
		}
		$bc   = cmm_sanitize_color( $s[ $p . '_border_color' ] );
		$css .= $bc ? '--cmm-tb-bc:' . $bc . ';' : '';
		$css .= in_array( $s[ $p . '_bs' ], array( 'dashed', 'dotted', 'double' ), true ) ? '--cmm-tb-bs:' . $s[ $p . '_bs' ] . ';' : '';
		$sh   = 'underline' === $key ? array( 'inset 0 -1px 0 var(--cmm-line)' ) : array(); // The look's line under the row stays.
		if ( ! empty( $s[ $p . '_shadow' ] ) ) {
			$sh[] = (int) $s[ $p . '_shadow_x' ] . 'px ' . (int) $s[ $p . '_shadow_y' ] . 'px ' . max( 0, (int) $s[ $p . '_shadow_blur' ] ) . 'px ' . (int) $s[ $p . '_shadow_spread' ] . 'px ' . cmm_shadow_color( $s, $p );
		}
		$css .= $sh ? '--cmm-tb-sh:' . implode( ', ', $sh ) . ';' : '';
		return array( $cls . $fix[0], $css . $fix[1] );
	}

	/**
	 * The block round the menu tabs while it stays at the top (its state “fixed”), every value set: its own, else the
	 * normal state's. Nothing of its own: none. The category tabs' (chipsfix): only its colours, border style and
	 * shadow – they stay at the top themselves, a size of their own would move the dishes under them.
	 *
	 * @param array  $s Settings.
	 * @param string $p Prefix of the block's keys: tabsbox | chipsbox.
	 * @param string $f Prefix of the state's keys: tabsfix | chipsfix.
	 * @param array  $t The settings of the tabs (their look), null: $s.
	 * @return array [ classes, CSS variables ].
	 */
	protected static function tabsfix_look( $s, $p = 'tabsbox', $f = 'tabsfix', $t = null ) {
		if ( ! cmm_tabsfix_on( $s, $f, $p ) ) {
			return array( '', '' );
		}
		$t     = $t ? $t : $s;
		$key   = cmm_tab_style( $t )['key'];
		$cls   = ' has-tabsfix';
		$css   = '';
		$names = cmm_box_groups();
		foreach ( 'tabsfix' === $f ? cmm_tabsfix_box( $s ) : array() as $g => $devs ) {
			foreach ( $devs as $dev => $parts ) {
				$css .= '--cmm-tf-' . $names[ $g ] . '-' . $dev . ':' . implode( ' ', array_map( 'implode', $parts ) ) . ';';
			}
		}
		if ( 'segmented' === $key && 'tabsfix' === $f ) {
			$sides = '';
			foreach ( array( 'tabsbox_margin', 'tabsfix_margin' ) as $k ) {
				foreach ( cmm_box_value( $s[ $k ], cmm_box_max() ) as $m ) {
					$sides .= $m[1] . $m[3];
				}
			}
			$cls .= '' === $sides ? ' cmm-tabsfix--auto' : '';
		}
		$bg = cmm_sanitize_color( $s[ $f . '_bg' ] );
		$bg = $bg ? $bg : cmm_sanitize_color( $s[ $p . '_bg' ] );
		if ( $bg ) {
			$cls .= ' has-tabsfix-bg';
			$css .= '--cmm-tf-bg:' . $bg . ';';
		} elseif ( 'segmented' === $key ) {
			$css .= '--cmm-tf-bg:var(--cmm-card);';
		}
		$bc   = cmm_sanitize_color( $s[ $f . '_border_color' ] );
		$bc   = $bc ? $bc : cmm_sanitize_color( $s[ $p . '_border_color' ] );
		$css .= $bc ? '--cmm-tf-bc:' . $bc . ';' : '';
		$bs   = '' !== (string) $s[ $f . '_bs' ] ? $s[ $f . '_bs' ] : $s[ $p . '_bs' ];
		$css .= in_array( $bs, array( 'dashed', 'dotted', 'double' ), true ) ? '--cmm-tf-bs:' . $bs . ';' : '';
		$sh   = cmm_shadow_css( $s, $p, array( 'fixed' ) )['fixed'];
		$sh   = array_filter( array( 'underline' === $key ? 'inset 0 -1px 0 var(--cmm-line)' : '', 'none' === $sh ? '' : $sh ) );
		$css .= $sh ? '--cmm-tf-sh:' . implode( ', ', $sh ) . ';' : '';
		return array( $cls, $css );
	}

	/**
	 * The menu tabs on each screen: the gap (empty: the larger screen's, the look's), margin, border, padding and corners.
	 *
	 * @param array $s    Settings.
	 * @param array $look cmm_tab_style().
	 * @param bool  $own  Their Style on (off: the look's numbers, in px).
	 * @return string
	 */
	protected static function tabs_box_vars( $s, $look, $own ) {
		$vars  = '';
		$gap   = (array) $s['tabs_gap'];
		$prev  = (int) $look['gap'];
		$units = array(
			'margin'  => cmm_box_units( $own ? $s['tabs_margin_unit'] : 'px' ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $own ? $s['tabs_padding_unit'] : 'px' ),
			'radius'  => cmm_box_units( $own ? $s['tabs_radius_unit'] : 'px' ),
		);
		$boxes = array();
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$boxes[ $v ] = array( cmm_tab_box( $s, $g ), $units[ $g ] );
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$g     = isset( $gap[ $dev ] ) && '' !== (string) $gap[ $dev ] && is_numeric( $gap[ $dev ] ) ? max( 0, min( 60, (int) $gap[ $dev ] ) ) : $prev;
			$prev  = $g;
			$vars .= '--cmm-tab-gap-' . $dev . ':' . $g . 'px;';
			foreach ( $boxes as $v => $b ) {
				$parts = array();
				foreach ( $b[0][ $dev ] as $i => $n ) {
					$parts[] = $n . $b[1][ $i ];
				}
				$vars .= '--cmm-tab-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		return $vars;
	}

	/**
	 * The menu tabs on each screen (empty: the larger screen's): where they stand, scroll or wrap, the text.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	protected static function tabs_text_vars( $s ) {
		$vars  = '';
		$align = cmm_dev_chain( $s['tabs_align'], 'start' );
		$wrap  = cmm_dev_chain( $s['tabs_wrap'], 'scroll' );
		$fs    = cmm_dev_chain( $s['tabs_font_size'] );
		$fw    = cmm_dev_chain( $s['tabs_font_weight'] );
		$tt    = cmm_dev_chain( $s['tabs_transform'] );
		$ls    = cmm_dev_chain( $s['tabs_letter'] );
		$lh    = cmm_dev_chain( isset( $s['tabs_line'] ) ? $s['tabs_line'] : '' );
		if ( isset( $s['tabs_font'] ) && in_array( $s['tabs_font'], array( 'main', 'heading' ), true ) ) {
			$vars .= '--cmm-tab-ff:var(' . ( 'heading' === $s['tabs_font'] ? '--cmm-heading-font' : '--cmm-font' ) . ', inherit);';
		}
		// justify-content, the tabs' flex, the segmented box's width and margins.
		$places = array(
			'start'   => array( 'flex-start', 'none', 'fit-content', '0', '0' ),
			'center'  => array( 'safe center', 'none', 'fit-content', 'auto', 'auto' ),
			'end'     => array( 'safe flex-end', 'none', 'fit-content', 'auto', '0' ),
			'stretch' => array( 'flex-start', '1 0 auto', 'auto', '0', '0' ),
		);
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$pl    = isset( $places[ $align[ $dev ] ] ) ? $places[ $align[ $dev ] ] : $places['start'];
			$vars .= '--cmm-tab-jc-' . $dev . ':' . $pl[0] . ';--cmm-tab-fx-' . $dev . ':' . $pl[1] . ';--cmm-tab-sw-' . $dev . ':' . $pl[2] . ';--cmm-tab-ml-' . $dev . ':' . $pl[3] . ';--cmm-tab-mr-' . $dev . ':' . $pl[4] . ';';
			$vars .= 'wrap' === $wrap[ $dev ] ? '--cmm-tab-wr-' . $dev . ':wrap;--cmm-tab-ox-' . $dev . ':visible;' : '--cmm-tab-wr-' . $dev . ':nowrap;--cmm-tab-ox-' . $dev . ':auto;';
			if ( is_numeric( $fs[ $dev ] ) ) {
				$vars .= '--cmm-tab-fs-' . $dev . ':' . max( 10, min( 40, (int) $fs[ $dev ] ) ) . 'px;';
			}
			if ( in_array( $fw[ $dev ], array( '300', '400', '500', '600', '700', '800' ), true ) ) {
				$vars .= '--cmm-tab-fw-' . $dev . ':' . $fw[ $dev ] . ';';
			}
			if ( in_array( $tt[ $dev ], array( 'uppercase', 'capitalize', 'none' ), true ) ) {
				$vars .= '--cmm-tab-tt-' . $dev . ':' . $tt[ $dev ] . ';';
			}
			if ( is_numeric( $ls[ $dev ] ) ) {
				$vars .= '--cmm-tab-ls-' . $dev . ':' . max( -2, min( 10, round( (float) $ls[ $dev ], 2 ) ) ) . 'px;';
			}
			if ( is_numeric( $lh[ $dev ] ) ) {
				$vars .= '--cmm-tab-lh-' . $dev . ':' . max( 0.8, min( 3, round( (float) $lh[ $dev ], 2 ) ) ) . ';';
			}
		}
		return $vars;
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
				'menu_img' => 'no', // Its photo over its heading in the section (below).
				'schema'  => $atts['schema'],
				'group'   => null, // The group is the whole block's (front.js: setupMulti()).
			)
		);

		$out  = '<div class="cmm cmm-multi cmm-design-' . esc_attr( cmm_design() ) . '" id="' . esc_attr( $uid ) . '"' . self::group_attr( $atts ) . ' style="' . esc_attr( self::style_vars() ) . '">';
		$nav_view  = in_array( $atts['menus'], array( 'tabs', 'chips', 'images' ), true ) ? $atts['menus'] : cmm_settings()['menus_nav'];
		$as_images = 'images' === $nav_view;
		if ( 'none' === $atts['menus'] ) {
			$top_nav = false; // [cmm_dishes]: the menus are chosen with [cmm_menus].
		} else {
			$top_nav = count( $top ) > 1;
		}
		$search    = 'yes' === $atts['search'] ? self::search_html( $uid ) : '';
		$place     = $search ? self::search_place() : '';
		// Above the pictures of the menus: outside the (sticky) tools, which come after the pictures.
		if ( 'top' === $place && $top_nav && $as_images ) {
			$out  .= '<div class="cmm-searchtop">' . $search . '</div>';
			$place = '';
		}
		$jump = 'anchor' === cmm_menu_mode(); // Choosing a menu → Behaviour: scroll to the menu, all stay.
		if ( $top_nav && $as_images ) {
			// Staying at the top: a small copy of them (front.js setupCompact()).
			$stick = self::menus_stick_class( true );
			$out  .= $stick ? '<div class="cmm-menustick' . esc_attr( str_replace( ' cmm-part--sticktiles', '', $stick ) ) . '">' . self::menu_tiles( $top, $jump ) . '</div>' : self::menu_tiles( $top, $jump );
		}
		// One menu with menus inside it: its categories and those menus as buttons (front.js: setupMulti()).
		$cat_nav = '';
		if ( 1 === count( $top ) && 'yes' === $atts['nav'] && 'fixed' !== $top[0]['menu_type'] && ! empty( $kids[ $top[0]['id'] ] ) ) {
			$sections = self::pick_sections( self::sections( $top[0], CMM_Quote::catalogue( $top[0] ) ), $atts );
			$cat_nav  = self::category_nav( (int) $top[0]['id'], $sections, $kids[ $top[0]['id'] ] );
		}
		$filters = 'yes' === $atts['filters'] ? self::filters_html( cmm_diets(), cmm_allergens() ) : '';
		if ( $search || $filters || ( $top_nav && ! $as_images ) || $cat_nav ) {
			$out .= '<div class="cmm-tools' . self::tools_class( $cat_nav && 'images' === cmm_cat_view(), $top_nav && ! $as_images ) . '">';
			if ( 'top' === $place ) {
				$out .= $search;
			}
			if ( $top_nav && ! $as_images ) {
				$out .= self::menu_tabs( $top, $jump, cmm_menu_pics( $nav_view ), cmm_menu_pics_off( $nav_view ) );
			}
			$out .= $cat_nav;
			if ( 'below' === $place ) {
				$out .= $search;
			}
			$out .= 'filters' === $place ? '<div class="cmm-searchrow">' . $search . $filters . '</div>' : $filters;
			$out .= 'dishes' === $place ? $search : ''; // Over the dishes: under the filters.
			$out .= '</div>';
		}

		foreach ( $top as $m ) {
			$out .= self::group_section( $m, isset( $kids[ (int) $m['id'] ] ) ? $kids[ (int) $m['id'] ] : array(), $atts, $inner );
		}
		$out .= '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'restaurant-menu-manager' ) . '</p>';
		return $out . '</div>';
	}

	/**
	 * One menu of the group: its picture, heading and dishes, then the menus inside it, each with its heading. A menu that only holds other menus has no dishes of its own – no “no dishes yet”.
	 *
	 * @param array $m        Menu.
	 * @param array $children The menus inside it.
	 * @param array $atts     Shortcode attributes.
	 * @param array $inner    The attributes of each menu (no own search, filters, buttons).
	 * @return string
	 */
	protected static function group_section( $m, $children, $atts, $inner ) {
		$mid  = (int) $m['id'];
		$out  = '<section class="cmm-multi__menu" id="meny-' . esc_attr( $mid ) . '" data-menu-id="' . esc_attr( $mid ) . '">';
		$img  = self::menu_img( $m, cmm_settings() );
		// Menu → Presets → Photo at the side (as one menu's, render()): the photo a column of its own, its heading, dishes
		// and the menus inside it in the other; one column on the screens without the photo.
		$side  = '' !== $img ? cmm_menu_side( cmm_settings() ) : '';
		$above = '' !== $side && cmm_menu_head_above( cmm_settings() ); // Name above the photo: its heading and description first.
		if ( $above ) {
			$out  .= self::group_heading( $m, $atts );
			$intro = self::group_intro( $m, $atts );
			$out  .= $intro;
			$inner = array_merge( $inner, '' !== $intro ? array( 'intro' => 'no' ) : array() );
		}
		if ( '' !== $side ) {
			$off  = array_keys( cmm_dev_bools( cmm_settings()['menuimg_show'] ), false, true );
			$out .= '<div class="cmm-msplit cmm-msplit--' . esc_attr( $side . cmm_dev_classes( $off, 'cmm-msplit--no' ) ) . '"><div class="cmm-msplit__img">' . $img . '</div><div class="cmm-msplit__main">';
		} else {
			$out .= $img;
		}
		if ( ! $above ) {
			$out .= self::group_heading( $m, $atts );
		}
		$out .= self::render( $m, array_merge( $inner, array( 'has_children' => $children ? 'yes' : 'no' ) ), false );
		foreach ( $children as $c ) {
			$cid  = (int) $c['id'];
			$out .= '<div class="cmm-multi__sub" id="meny-' . esc_attr( $cid ) . '">' .
				'<h3 class="cmm-multi__subtitle' . ( 'no' === self::att( $atts, 'heading' ) ? ' cmm-sr' : '' ) . '">' . esc_html( cmm_t( $c['name'], "menu_{$cid}_name" ) ) . '</h3>' .
				self::render( $c, $inner, false ) .
				'</div>';
		}
		return $out . ( '' !== $side ? '</div></div>' : '' ) . '</section>';
	}

	/**
	 * The heading of one menu of the group: as the heading of one menu (Appearance → Menu → Name) – off on a screen,
	 * only for screen readers there; title="no": none.
	 *
	 * @param array $m    Menu.
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	protected static function group_heading( $m, $atts ) {
		if ( 'no' === $atts['title'] ) {
			return '';
		}
		$mid   = (int) $m['id'];
		$t_off = cmm_dev_off( cmm_settings()['menutitle_show'] );
		return '<h2 class="cmm-multi__title' . esc_attr( 3 === count( $t_off ) ? ' cmm-sr' : cmm_dev_classes( $t_off, 'cmm-sr' ) ) . '">' . esc_html( cmm_t( $m['name'], "menu_{$mid}_name" ) ) . '</h2>';
	}

	/**
	 * The description of one menu of the group over its columns (Name above the photo), as in its header; '' for none.
	 *
	 * @param array $m    Menu.
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	protected static function group_intro( $m, $atts ) {
		if ( empty( $m['description'] ) || 'no' === self::att( $atts, 'intro' ) || 'fixed' === $m['menu_type'] && 'category' === cmm_fx_layout( cmm_settings() ) ) {
			return '';
		}
		$mid = (int) $m['id'];
		return '<div class="cmm-intro' . esc_attr( cmm_dev_classes( cmm_dev_off( cmm_settings()['menudesc_show'] ) ) ) . '">' . wp_kses_post( wpautop( cmm_t( $m['description'], "menu_{$mid}_description" ) ) ) . '</div>';
	}
}
