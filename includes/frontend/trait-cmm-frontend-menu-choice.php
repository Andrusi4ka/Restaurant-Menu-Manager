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
	 * @param array $top Menus of their own.
	 */
	public static function menu_tiles( $top, $jump = false ) {
		$s     = cmm_settings();
		$today = cmm_now()->format( 'Y-m-d' );
		$tiles = '';
		$total = 0;
		foreach ( $top as $m ) {
			$name   = cmm_t( $m['name'], "menu_{$m['id']}_name" );
			$n      = count( CMM_Quote::catalogue( $m, $today ) ); // Dishes shown now.
			$total += $n;
			$tiles .= self::tile( $jump ? ' data-menu-jump="' . esc_attr( $m['id'] ) . '"' : ' data-menu-filter="' . esc_attr( $m['id'] ) . '" aria-pressed="false"', $name, self::tile_pic( isset( $m['settings']['image_id'] ) ? $m['settings']['image_id'] : 0, $name ), $n, false, $s );
		}
		// “All”: own picture (Settings → Appearance) or four small squares.
		$all = $jump ? '' : self::tile( ' data-menu-filter="" aria-pressed="true"', __( 'All', 'restaurant-menu-manager' ), self::tile_pic( $s['menus_all_img'], '', true ), $total, true, $s );
		return self::tiles_nav( $s, $all . $tiles, 'cmm-nav--menus', __( 'Menus', 'restaurant-menu-manager' ) );
	}

	/**
	 * One picture button: the picture and the name (and the number of dishes,
	 * as set) inside the inner space (__in: between the frame and the picture).
	 *
	 * @param string $attrs  Its own attributes (escaped).
	 * @param string $name   Name.
	 * @param string $pic    tile_pic().
	 * @param int    $n      Number of dishes.
	 * @param bool   $active Lit.
	 * @param array  $s      Settings of the pictures (menus_…).
	 * @return string
	 */
	protected static function tile( $attrs, $name, $pic, $n, $active, $s ) {
		/* translators: %d: number of dishes */
		$sub = empty( $s['menus_tile_count'] ) ? '' : '<span class="cmm-menutile__count">' . esc_html( sprintf( _n( '%d dish', '%d dishes', $n, 'restaurant-menu-manager' ), $n ) ) . '</span>';
		return '<button type="button" class="cmm-chip cmm-menutile' . ( $active ? ' is-active' : '' ) . '"' . $attrs . '>' .
			'<span class="cmm-menutile__in">' . $pic . '<span class="cmm-menutile__cap"><span class="cmm-menutile__name">' . esc_html( $name ) . '</span>' . $sub . '</span></span></button>';
	}

	/**
	 * The picture of a picture button: the image, else the first letter of the
	 * name (“All”: four small squares).
	 *
	 * @param int    $image Attachment id.
	 * @param string $name  Name.
	 * @param bool   $all   “All”.
	 * @return string
	 */
	protected static function tile_pic( $image, $name, $all = false ) {
		$img = (int) $image ? wp_get_attachment_image( (int) $image, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
		if ( $img ) {
			return '<span class="cmm-menutile__img">' . $img . '</span>';
		}
		if ( $all ) {
			return '<span class="cmm-menutile__img is-all" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" fill="currentColor" focusable="false"><rect x="3" y="3" width="8" height="8" rx="2"/><rect x="13" y="3" width="8" height="8" rx="2"/><rect x="3" y="13" width="8" height="8" rx="2"/><rect x="13" y="13" width="8" height="8" rx="2"/></svg></span>';
		}
		return '<span class="cmm-menutile__img is-empty" aria-hidden="true"><span class="cmm-menutile__letter">' . esc_html( mb_strtoupper( mb_substr( trim( $name ), 0, 1 ) ) ) . '</span></span>';
	}

	/**
	 * A row of picture buttons with the look of Settings → Appearance (the
	 * menus' pictures, or the categories' own read as them: cmm_cats_view()).
	 *
	 * @param array  $s     Settings (menus_…).
	 * @param string $tiles The buttons (tile()).
	 * @param string $class Class of the row (cmm-nav--menus …).
	 * @param string $label Its name for screen readers.
	 * @param string $attrs More attributes (escaped).
	 * @return string
	 */
	protected static function tiles_nav( $s, $tiles, $class, $label, $attrs = '' ) {
		$s      = cmm_menus_preset_view( cmm_menus_label_view( cmm_menus_box_view( cmm_tile_migrate( $s ) ) ) ); // Its switch off: the standard margin, border, padding & radius; the menu pictures' texts.
		$layout = 'band' === $s['menus_tile'] ? 'above' : $s['menus_tile']; // “band” was the earlier name.
		$layout = 'bottom' === $layout ? 'bottom' : 'below'; // Under (Default) or on the picture (the category pictures too).
		$s['menus_tile'] = $layout;
		// The name on the picture: the shade of the picture (empty: a gradient after the name).
		$shade  = 'bottom' === $layout && in_array( $s['menus_shade'], array( 'flat', 'none' ), true ) ? ' is-shade-' . $s['menus_shade'] : '';
		$shade .= empty( $s['menus_zoom'] ) ? ' no-zoom' : ''; // The picture does not grow on hover.
		// A grid or one row scrolling sideways, on each screen (empty: as the larger screen).
		$rows = '';
		foreach ( cmm_dev_chain( $s['menus_row'], 'grid' ) as $dev => $row ) {
			$rows .= ' cmm-menutiles--' . ( 'row' === $row ? 'row' : 'grid' ) . '-' . $dev;
		}
		$cols = (array) $s['menus_cols'];
		$gap  = cmm_dev_chain( $s['menus_gap'], '16' ); // Empty: the standard 16 px, a tablet / phone the larger screen's.
		$vars = '';
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-cols-' . $dev . ':' . max( 1, min( 6, (int) ( isset( $cols[ $dev ] ) ? $cols[ $dev ] : 3 ) ) ) . ';--cmm-gap-' . $dev . ':' . max( 0, min( 60, (int) $gap[ $dev ] ) ) . 'px;';
		}
		// Shape: own ratio on each screen (else the larger screen's, the computer the preset's), corners, frame.
		$ratio = 'own';
		$pairs = cmm_tile_ratio_pairs( $s );
		$prev  = cmm_menus_preset( $s )['ratio'];
		foreach ( $pairs as $dev => $pair ) {
			$prev  = '' !== $pair[0] ? $pair : $prev;
			$vars .= '--cmm-tile-ratio-' . $dev . ':' . $prev[0] . ' / ' . $prev[1] . ';';
		}
		// Outer space, frame, inner space and corners on each screen (an empty tablet / phone value: the larger screen's).
		$r_unit  = cmm_box_units( $s['menus_radius_unit'] );
		$m_unit  = cmm_box_units( $s['menus_margin_unit'] );
		$p_unit  = cmm_box_units( $s['menus_padding_unit'] );
		$radius  = cmm_box_resolved( cmm_menus_radius( $s ), 0 );
		$border  = cmm_box_resolved( cmm_box_value( $s['menus_border'], cmm_box_max() ), 0 );
		$margin  = cmm_box_resolved( cmm_box_clamp( cmm_box_value( $s['menus_margin'], cmm_box_max() ), $m_unit, 50 ), 0 );
		$padding = cmm_box_resolved( cmm_box_clamp( cmm_box_value( $s['menus_padding'], cmm_box_max() ), $p_unit, 50 ), 0 );
		// Four numbers with their own units: “10px 5% 10px 5%”.
		$css = static function ( $nums, $units ) {
			$out = array();
			foreach ( $nums as $i => $n ) {
				$out[] = $n . $units[ $i ];
			}
			return implode( ' ', $out );
		};
		// The picture's corners inside the inner space: the frame's, less the space at that corner (px with px).
		$inner_of = static function ( $rad, $dev ) use ( $r_unit, $p_unit, $padding ) {
			$inner = array();
			$sides = array( array( 0, 3 ), array( 0, 1 ), array( 2, 1 ), array( 2, 3 ) ); // Corner => its two sides.
			foreach ( $rad as $i => $r ) {
				$a       = $sides[ $i ][0];
				$b       = $sides[ $i ][1];
				$pad     = 'px' === $p_unit[ $a ] && 'px' === $p_unit[ $b ] ? max( $padding[ $dev ][ $a ], $padding[ $dev ][ $b ] ) : 0;
				$inner[] = '%' === $r_unit[ $i ] ? $r . '%' : max( 0, $r - $pad ) . 'px';
			}
			return implode( ' ', $inner );
		};
		// hover / active: the frame over the picture (empty: none), the corners (empty: as normal).
		$frames = array();
		$radii  = array();
		foreach ( array( 'hover', 'active' ) as $st ) {
			$frames[ $st ] = cmm_box_resolved( cmm_box_value( $s[ 'menus_border_' . $st ], cmm_box_max() ), 0 );
			$own           = cmm_box_clamp( cmm_box_value( $s[ 'menus_radius_' . $st ], cmm_radius_max() ), $r_unit, 50 );
			$set           = false;
			foreach ( $own as $parts ) {
				foreach ( $parts as $v ) {
					$set = $set || '' !== $v;
				}
			}
			if ( $set ) {
				// An empty corner: the larger screen's own one of this state, else normal's on that screen.
				$from = array_fill( 0, 4, false ); // The larger screen's value came from this state.
				$prev = array_fill( 0, 4, 0 );
				foreach ( array( 'd', 't', 'm' ) as $dev ) {
					foreach ( $own[ $dev ] as $i => $v ) {
						if ( '' !== $v ) {
							$val        = (int) $v;
							$from[ $i ] = true;
						} elseif ( $from[ $i ] ) {
							$val = $prev[ $i ];
						} else {
							$val = $radius[ $dev ][ $i ];
						}
						$radii[ $st ][ $dev ][ $i ] = $val;
						$prev[ $i ]                 = $val;
					}
				}
			}
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$vars .= '--cmm-tile-r-' . $dev . ':' . $css( $radius[ $dev ], $r_unit ) . ';' .
				'--cmm-tile-ri-' . $dev . ':' . $inner_of( $radius[ $dev ], $dev ) . ';' .
				'--cmm-tile-bw-' . $dev . ':' . implode( 'px ', $border[ $dev ] ) . 'px;' .
				'--cmm-tile-m-' . $dev . ':' . $css( $margin[ $dev ], $m_unit ) . ';' .
				'--cmm-tile-p-' . $dev . ':' . $css( $padding[ $dev ], $p_unit ) . ';' .
				'--cmm-tile-hfw-' . $dev . ':' . implode( 'px ', $frames['hover'][ $dev ] ) . 'px;' .
				'--cmm-tile-afw-' . $dev . ':' . implode( 'px ', $frames['active'][ $dev ] ) . 'px;';
			foreach ( array( 'hover' => 'h', 'active' => 'a' ) as $st => $p ) {
				if ( isset( $radii[ $st ] ) ) {
					$vars .= '--cmm-tile-' . $p . 'r-' . $dev . ':' . $css( $radii[ $st ][ $dev ], $r_unit ) . ';--cmm-tile-' . $p . 'ri-' . $dev . ':' . $inner_of( $radii[ $st ][ $dev ], $dev ) . ';';
				}
			}
		}
		// Shadow: on, always there (also under the mouse); off, none.
		// hover / active: the shadow as normal, its own (empty numbers: normal's), or none.
		$shadow = cmm_shadow_css( $s, 'menus' );
		$vars  .= '--cmm-tile-sh:' . $shadow['normal'] . ';--cmm-tile-shh:' . $shadow['hover'] . ';--cmm-tile-sha:' . $shadow['active'] . ';';
		$styles = array( 'solid', 'dashed', 'dotted', 'double' );
		$vars  .= '--cmm-tile-bs:' . ( in_array( $s['menus_border_style'], $styles, true ) ? $s['menus_border_style'] : 'solid' ) . ';';
		$state_classes = '';
		foreach ( array( 'hover' => 'h', 'active' => 'a' ) as $st => $p ) {
			if ( in_array( $s[ 'menus_border_style_' . $st ], $styles, true ) ) {
				$vars .= '--cmm-tile-' . $p . 'bs:' . $s[ 'menus_border_style_' . $st ] . ';';
			}
			$col = cmm_sanitize_color( $s[ 'menus_border_color_' . $st ] );
			if ( $col ) {
				$vars .= '--cmm-tile-' . $p . 'bc:' . $col . ';';
			}
		}
		// The name's colour (a class, so the layout's own colour stays when empty), the darkening (Darken).
		foreach ( array( '' => '', '_hover' => 'h', '_active' => 'a' ) as $sfx => $p ) {
			$col = cmm_sanitize_color( $s[ 'menus_name_color' . $sfx ] );
			if ( $col ) {
				$vars          .= '--cmm-tile-nc' . $p . ':' . $col . ';';
				$state_classes .= ' has-nc' . $p;
			}
			$ovc = cmm_overlay_color( $s[ 'menus_overlay' . $sfx ] );
			if ( $ovc ) {
				$vars .= '--cmm-tile-ovc' . $p . ':' . $ovc . ';';
			}
		}
		$bc    = cmm_sanitize_color( $s['menus_border_color'] );
		if ( $bc ) {
			$vars .= '--cmm-tile-bc:' . $bc . ';';
		}
		// The photo's own corners on each screen (empty: the larger screen's; none set: the frame's, less the inner space).
		$imr = cmm_dev_chain( isset( $s['menus_img_radius'] ) ? $s['menus_img_radius'] : '', '' );
		if ( '' !== implode( '', $imr ) ) {
			foreach ( $imr as $dev => $r ) {
				$vars .= '--cmm-tile-imr-' . $dev . ':' . max( 0, min( 200, (int) $r ) ) . 'px;';
			}
			$state_classes .= ' has-imr';
		}
		// The category pictures: an empty font of the label (“As now”) is the name of a category's
		// (Appearance → Categories → Name: its font and italic), so the name is the same everywhere.
		if ( false !== strpos( $class, 'cmm-nav--cats' ) ) {
			if ( '' === (string) $s['menus_name_font'] && isset( $s['type_cat_font'] ) ) {
				$s['menus_name_font'] = cmm_type_value( 'font', $s['type_cat_font'] );
			}
			if ( '' === implode( '', cmm_dev_values( $s['menus_name_style'] ) ) && isset( $s['type_cat_style'] ) ) {
				$s['menus_name_style'] = $s['type_cat_style'];
			}
		}
		// The label: its font on each screen, the box behind it, the number of dishes (only what is set).
		$label_css      = cmm_tile_label_css( $s );
		$vars          .= $label_css[0];
		$state_classes .= $label_css[1];
		return '<nav style="' . esc_attr( $vars ) . '" class="cmm-nav ' . esc_attr( $class ) . ' cmm-menutiles' . esc_attr( $rows ) . ' cmm-menutiles--' . esc_attr( $layout . $shade ) . ( '' !== $ratio ? ' has-ratio' : '' ) . esc_attr( $state_classes ) . '"' . $attrs . ' aria-label="' . esc_attr( $label ) . '">' . $tiles . '</nav>';
	}

	/**
	 * Classes of the menu tabs (Settings → Appearance): the look.
	 *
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
	 * @return string
	 */
	protected static function tabs_vars( $s = null ) {
		$s     = $s ? $s : cmm_settings(); // cmm_chips_view(): the category / filter buttons' own look.
		$look  = cmm_tab_style( $s );
		$vars  = '';
		$gap   = (array) $s['tabs_gap'];
		$prev  = (int) $look['gap'];
		$own   = cmm_tabs_box_on( $s ); // Off: the look's numbers, in px.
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
		// On each screen (empty: the larger screen's): where they stand, scroll or wrap, the text.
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
			$mid      = (int) $m['id'];
			$children = isset( $kids[ $mid ] ) ? $kids[ $mid ] : array();
			$out     .= '<section class="cmm-multi__menu" id="meny-' . esc_attr( $mid ) . '" data-menu-id="' . esc_attr( $mid ) . '">';
			$out .= self::menu_img( $m, cmm_settings() );
			if ( 'no' !== $atts['title'] ) {
				// As the heading of one menu (Appearance → Menu → Heading): off on a screen, only for screen readers there.
				$t_off = cmm_dev_off( cmm_settings()['menutitle_show'] );
				$out  .= '<h2 class="cmm-multi__title' . esc_attr( 3 === count( $t_off ) ? ' cmm-sr' : cmm_dev_classes( $t_off, 'cmm-sr' ) ) . '">' . esc_html( cmm_t( $m['name'], "menu_{$mid}_name" ) ) . '</h2>';
			}
			// A menu that only holds other menus has no dishes of its own – no “no dishes yet”.
			$out .= self::render( $m, array_merge( $inner, array( 'has_children' => $children ? 'yes' : 'no' ) ), false );
			foreach ( $children as $c ) {
				$cid  = (int) $c['id'];
				$out .= '<div class="cmm-multi__sub" id="meny-' . esc_attr( $cid ) . '">' .
					'<h3 class="cmm-multi__subtitle' . ( 'no' === self::att( $atts, 'heading' ) ? ' cmm-sr' : '' ) . '">' . esc_html( cmm_t( $c['name'], "menu_{$cid}_name" ) ) . '</h3>' .
					self::render( $c, $inner, false ) .
					'</div>';
			}
			$out .= '</section>';
		}
		$out .= '<p class="cmm-noresults" hidden>' . esc_html__( 'No dishes match the search or filter.', 'restaurant-menu-manager' ) . '</p>';
		return $out . '</div>';
	}
}
