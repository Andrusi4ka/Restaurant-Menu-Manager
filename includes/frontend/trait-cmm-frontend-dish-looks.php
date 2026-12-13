<?php
/**
 * Front-end: the looks of the dish cards, the dish window and a complex menu
 * (CSS variables and classes).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Frontend_Dish_Looks {

	/**
	 * The dish cards' view (Settings → Appearance → Dish cards): classes and
	 * CSS variables of the grid or the list, the card's box, colours, shadow.
	 * Only what is set: nothing set, the cards are as they were.
	 *
	 * @param array  $s      Settings.
	 * @param string $layout grid | list | compact.
	 * @return array [ classes[], CSS variables ].
	 */
	protected static function dish_view( $s, $layout ) {
		$cls  = array();
		$vars = '';
		$devs = array( 'd', 't', 'm' );
		// On each screen: the values (with their standard), a class when one is set.
		$per_dev = static function ( $key, $v, $look, $css ) use ( &$cls, &$vars, $devs ) {
			$chain = cmm_dev_chain_look( $v, $look );
			$set   = false;
			foreach ( $devs as $dev ) {
				$set = $set || $chain[ $dev ][1];
			}
			if ( ! $set ) {
				return;
			}
			$cls[] = 'has-' . $key;
			foreach ( $devs as $dev ) {
				$vars .= '--cmm-' . $key . '-' . $dev . ':' . $css( $chain[ $dev ][0] ) . ';';
			}
		};
		$px  = static function ( $n ) {
			return max( 0, (int) $n ) . 'px';
		};
		if ( ! cmm_dish_box_on( $s ) ) { // Its switch off: the cards as now, their colours and shadow too (the ones set are kept for later).
			$s['dish_shadow']            = 0;
			$s['dish_shadow_mode_hover'] = '';
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'dish_' . $g ]           = array();
				$s[ 'dish_' . $g . '_unit' ] = 'px';
			}
			foreach ( array( 'border_style', 'bg', 'bcolor', 'bg_hover', 'bcolor_hover' ) as $k ) {
				$s[ 'dish_' . $k ] = '';
			}
		}
		$box_look = cmm_dish_looks( $s );
		if ( 'grid' === $layout ) {
			$box_look = $box_look[ cmm_dish_look_key( $s, 'grid' ) ];
			// The text on the photo: its own class (as the style “Text over the photo” before), its overlay and its colours.
			$cls[]    = 'cmm--gs-' . ( cmm_grid_on_photo( $s ) ? 'overlay' : ( isset( cmm_grid_styles()[ $s['grid_style'] ] ) ? $s['grid_style'] : 'classic' ) );
			$gshade = cmm_dish_pick( $s, 'grid_shade' );
			if ( cmm_grid_on_photo( $s ) && in_array( $gshade, array( 'flat', 'none' ), true ) ) {
				$cls[] = 'cmm--gov-' . $gshade;
				foreach ( array( '' => '', '_hover' => 'h' ) as $sfx => $p ) {
					$ovc = cmm_overlay_color( $s[ 'grid_overlay' . $sfx ] );
					if ( $ovc && 'flat' === $gshade ) {
						$vars .= '--cmm-g-ovc' . $p . ':' . $ovc . ';';
					}
				}
			}
			if ( ! empty( $s['grid_lift'] ) ) {
				$cls[] = 'cmm--lift';
			}
			// The preset: its class, its columns and gap where none are set (always written: they differ by preset).
			$preset = cmm_dish_preset( $s );
			$cls[]  = 'cmm--gp-' . ( isset( cmm_dish_presets()[ $s['dish_preset'] ] ) ? $s['dish_preset'] : 'classic' );
			$cols   = static function ( $n ) {
				return '' === $n || 'auto' === $n ? 'repeat(auto-fill, minmax(250px, 1fr))' : 'repeat(' . max( 1, min( 6, (int) $n ) ) . ', minmax(0, 1fr))';
			};
			foreach ( array( 'g-cols' => array( $s['grid_cols'], $preset['cols'], $cols ), 'g-gap' => array( $s['grid_gap'], $preset['gap'], $px ) ) as $key => $one ) {
				$cls[] = 'has-' . $key;
				foreach ( cmm_dev_chain_look( $one[0], $one[1] ) as $dev => $pair ) {
					$vars .= '--cmm-' . $key . '-' . $dev . ':' . $one[2]( $pair[0] ) . ';';
				}
			}
			// The pictures' proportions on each screen (empty: the larger screen's, or the preset's).
			$ratios = array_filter( cmm_grid_ratio_css( $s ) );
			if ( $ratios ) {
				$cls[] = 'has-g-ratio';
				foreach ( $ratios as $dev => $ratio ) {
					$vars .= '--cmm-g-ratio-' . $dev . ':' . $ratio . ';--cmm-g-ih-' . $dev . ':auto;';
				}
			}
			if ( 'image' === $s['grid_price'] ) {
				$cls[] = 'cmm--price-img';
			}
		} else {
			$style    = cmm_list_style( $s, $layout );
			$lines    = 'lines' === $style;
			$box_look = $box_look[ cmm_dish_look_key( $s, $layout ) ];
			$looks    = cmm_list_looks( $style );
			$cls[]    = 'cmm--ls-' . $style;
			if ( ! empty( $s['list_lift'] ) ) {
				$cls[] = 'cmm--lift';
			}
			// The columns on each screen, always (Default: two, a phone one – cmm_list_cols_look()).
			$cls[] = 'has-l-cols';
			foreach ( cmm_list_cols( $s ) as $dev => $n ) {
				$vars .= '--cmm-l-cols-' . $dev . ':repeat(' . $n . ', minmax(0, 1fr));';
			}
			if ( 'compact' === $layout ) {
				$cls[] = 'cmm--list'; // From before: a list with lines, no pictures.
			}
			if ( $lines ) {
				$cls[] = 'cmm--lines';
			}
			// A line between the columns: the number of columns on each screen as classes (the design's CSS draws it).
			if ( ! empty( $s['list_divider'] ) ) {
				$cls[] = 'cmm--divider';
				foreach ( cmm_list_cols( $s ) as $dev => $n ) {
					$cls[] = 'cmm--lc-' . $dev . $n;
				}
				$dc = cmm_sanitize_color( $s['list_divider_color'] );
				if ( $dc ) {
					$vars .= '--cmm-dv-c:' . $dc . ';';
				}
			}
			// The dots between the name and the price (with the price on the right): the screens they are on, then
			// their colour, width, kind (only what is set).
			foreach ( cmm_list_leader( $s, $style ) as $dev => $on ) {
				if ( $on ) {
					$cls[] = 'cmm--ld-on-' . $dev;
				}
			}
			$lc = cmm_sanitize_color( $s['list_leader_color'] );
			$vars .= $lc ? '--cmm-ld-c:' . $lc . ';' : '';
			$vars .= '' !== (string) $s['list_leader_width'] ? '--cmm-ld-w:' . max( 1, min( 4, (int) $s['list_leader_width'] ) ) . 'px;' : '';
			$vars .= in_array( $s['list_leader_style'], array( 'dashed', 'solid' ), true ) ? '--cmm-ld-s:' . $s['list_leader_style'] . ';' : '';
			if ( in_array( $s['list_leader_pos'], array( 'middle', 'top' ), true ) ) {
				$cls[] = 'cmm--ld-' . $s['list_leader_pos']; // The line in the middle or at the top of the name.
			}
			$per_dev( 'l-img', $s['list_img'], $looks['img'], $px );
			$per_dev( 'l-gap', $s['list_gap'], $looks['gap'], $px );
			if ( 'right' === $s['list_img_pos'] ) {
				$cls[] = 'cmm--img-right';
			}
			if ( 'name' === $s['list_price'] ) {
				$cls[] = 'cmm--price-name';
			}
		}
		// The photo's corners, each screen: only when set (empty: the larger screen's, else the preset's).
		$ir_look = cmm_dish_img_radius_look( array( 'default_layout' => 'grid' === $layout ? 'grid' : 'list' ) + $s );
		$per_dev( 'dish-ir', isset( $s['dish_img_radius'] ) ? $s['dish_img_radius'] : '', $ir_look, $px );
		// The card's box: a group only when something of it is set.
		$units = array(
			'margin'  => cmm_box_units( $s['dish_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['dish_padding_unit'] ),
			'radius'  => cmm_box_units( $s['dish_radius_unit'] ),
		);
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$own = false;
			foreach ( cmm_box_value( $s[ 'dish_' . $g ], 100 ) as $parts ) {
				foreach ( $parts as $n ) {
					$own = $own || '' !== $n;
				}
			}
			if ( ! $own ) {
				continue;
			}
			$cls[] = 'has-dish-' . $v;
			$box   = cmm_look_box( $s, 'dish', $g, $box_look );
			foreach ( $devs as $dev ) {
				$parts = array();
				foreach ( $box[ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-dish-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( in_array( $s['dish_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-dish-bs:' . $s['dish_border_style'] . ';';
		}
		foreach ( array( 'bg' => 'bg', 'bcolor' => 'bc', 'bg_hover' => 'hbg', 'bcolor_hover' => 'hbc' ) as $k => $v ) {
			$col = cmm_sanitize_color( $s[ 'dish_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-dish-' . $v;
				$vars .= '--cmm-dish-' . $v . ':' . $col . ';';
			}
		}
		// The shadow: only when on, or with its own hover.
		if ( ! empty( $s['dish_shadow'] ) || '' !== (string) $s['dish_shadow_mode_hover'] ) {
			$sh    = cmm_shadow_css( $s, 'dish' );
			$cls[] = 'has-dish-sh';
			$vars .= '--cmm-dish-sh:' . $sh['normal'] . ';--cmm-dish-shh:' . $sh['hover'] . ';';
		}
		return array( $cls, $vars );
	}

	/**
	 * The dish window (Settings → Appearance → Dish window): its classes
	 * (data-dm-class on the menu, front.js puts them on the window) and CSS
	 * variables (the window takes the menu's style). Empty: as now.
	 *
	 * @param array $s Settings.
	 * @return array [ classes, CSS variables ].
	 */
	protected static function dm_view( $s ) {
		if ( ! cmm_box_on( $s, 'dm', array( 'dm_bg', 'dm_bcolor' ) ) ) { // Its switch off: the window as now (the numbers set are kept for later).
			foreach ( array( 'margin', 'border', 'padding', 'radius' ) as $g ) {
				$s[ 'dm_' . $g ]           = array();
				$s[ 'dm_' . $g . '_unit' ] = 'px';
			}
			$s['dm_border_style'] = '';
			$s['dm_bcolor']       = ''; // Its colours are in the same card: the border's and the background.
			$s['dm_bg']           = '';
			foreach ( cmm_default_settings() as $k => $v ) {
				if ( 0 === strpos( $k, 'dm_shadow' ) ) {
					$s[ $k ] = $v; // Its shadow (in the same card): the standard one, as now.
				}
			}
		}
		$layout = cmm_dm_layout( $s );
		$cls    = array( 'cmm-dmodal--' . $layout, 'cmm-dmodal--phone-' . ( in_array( $s['dm_phone'], array( 'center', 'full' ), true ) ? $s['dm_phone'] : 'sheet' ) );
		$text               = cmm_dm_text_css( $s ); // Its name, price and text, as set (only what is set).
		// The photo on each screen: none anywhere, or not on some (cmm-dm--no-images-d / -t / -m).
		$img = cmm_dev_bools( $s['dm_show_images'] );
		if ( ! array_filter( $img ) ) {
			$cls[] = 'cmm-dm--no-images';
		} else {
			foreach ( $img as $dev => $on ) {
				if ( ! $on ) {
					$cls[] = 'cmm-dm--no-images-' . $dev;
				}
			}
		}
		foreach ( array( 'prices', 'diets', 'desc', 'ingr', 'allergens', 'add' ) as $part ) {
			if ( empty( $s[ 'dm_show_' . $part ] ) ) {
				$cls[] = 'cmm-dm--no-' . $part;
			}
		}
		$cls  = array_merge( $cls, $text[1] );
		$vars = $text[0];
		// The buttons as wide as the window: the screens.
		foreach ( cmm_dev_full( $s['dm_btn_full'] ) as $dev => $on ) {
			if ( $on ) {
				$cls[] = 'cmm-dm--bf-' . $dev;
			}
		}
		// The dots between the name and the price: the screens they are on, their look (only what is set).
		foreach ( cmm_dev_bools( $s['dm_leader'] ) as $dev => $on ) {
			if ( $on ) {
				$cls[] = 'cmm-dm--ld-' . $dev;
			}
		}
		$lc    = cmm_sanitize_color( $s['dm_leader_color'] );
		$vars .= $lc ? '--cmm-dmld-c:' . $lc . ';' : '';
		$vars .= is_numeric( $s['dm_leader_width'] ) ? '--cmm-dmld-w:' . max( 1, min( 4, (int) $s['dm_leader_width'] ) ) . 'px;' : '';
		$vars .= in_array( $s['dm_leader_style'], array( 'dashed', 'solid' ), true ) ? '--cmm-dmld-s:' . $s['dm_leader_style'] . ';' : '';
		if ( in_array( $s['dm_leader_pos'], array( 'middle', 'top' ), true ) ) {
			$cls[] = 'cmm-dm--ld-' . $s['dm_leader_pos'];
		}
		// Width and the photo's proportions on each screen (a tablet / phone empty: the larger screen's; the computer's empty: the layout's / as now).
		foreach ( cmm_dev_chain( $s['dm_width'] ) as $dev => $w ) {
			if ( is_numeric( $w ) ) {
				$vars .= '--cmm-dm-w-' . $dev . ':' . max( 280, min( 1600, (int) $w ) ) . 'px;';
			}
		}
		// The photo's proportions (none set: 4 : 3 everywhere, the design's).
		$pairs = cmm_dm_ratio_pairs( $s );
		if ( array_filter( array_column( $pairs, 0 ) ) ) {
			$prev = cmm_dm_presets()[ $layout ]['ratio']; // Empty: the preset's.
			foreach ( $pairs as $dev => $pair ) {
				$prev  = '' !== $pair[0] ? $pair : $prev;
				$vars .= '--cmm-dm-ratio-' . $dev . ':' . $prev[0] . ' / ' . $prev[1] . ';';
			}
		}
		// The box: a group only when something of it is set (the padding always: the preset's where empty).
		$look  = cmm_dm_looks( $s )[ $layout ];
		$units = array(
			'margin'  => cmm_box_units( $s['dm_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['dm_padding_unit'] ),
			'radius'  => cmm_box_units( $s['dm_radius_unit'] ),
		);
		foreach ( array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) as $g => $v ) {
			$own = false;
			foreach ( cmm_box_value( $s[ 'dm_' . $g ], 100 ) as $parts ) {
				foreach ( $parts as $n ) {
					$own = $own || '' !== $n;
				}
			}
			if ( ! $own && 'padding' !== $g ) {
				continue; // The others as the design draws them; the padding: the preset's (cmm_dm_looks()).
			}
			$cls[] = 'has-dm-' . $v;
			$box   = cmm_look_box( $s, 'dm', $g, $look );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$parts = array();
				foreach ( $box[ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-dm-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( in_array( $s['dm_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-dm-bs:' . $s['dm_border_style'] . ';';
		}
		foreach ( array( 'bg' => 'bg', 'bcolor' => 'bc', 'overlay' => 'ov', 'close_bg' => 'cbg', 'close_color' => 'cc' ) as $k => $v ) { // The text's colours: Content of the window.
			$col = cmm_sanitize_color( $s[ 'dm_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-dm-' . $v;
				$vars .= '--cmm-dm-' . $v . ':' . $col . ';';
			}
		}
		if ( '' !== (string) $s['dm_blur'] && is_numeric( $s['dm_blur'] ) && (int) $s['dm_blur'] > 0 ) {
			$vars .= '--cmm-dm-blur:' . min( 20, (int) $s['dm_blur'] ) . 'px;';
		}
		$vars .= '--cmm-dm-sh:' . cmm_shadow_css( $s, 'dm', array() )['normal'] . ';';
		if ( is_numeric( $s['dm_close_size'] ) ) { // “×”: 24–64 px.
			$vars .= '--cmm-dm-cs:' . max( 24, min( 64, (int) $s['dm_close_size'] ) ) . 'px;';
		}
		return array( implode( ' ', $cls ), $vars );
	}

	/**
	 * A complex menu's price block: the price per person,
	 * the minimum (each when on), the number of persons (− N +) and
	 * “Add the menu” (Settings → Appearance → Complex menu).
	 *
	 * @param array    $menu     Menu.
	 * @param array    $s        Settings.
	 * @param bool     $ordering Ordering on.
	 * @param string   $place    top | bottom | sticky (Price and ordering → Place); '' on a page of its own ([cmm_menu_price]).
	 * @param string[] $off      The screens where another place shows it (hidden here).
	 * @return string
	 */
	protected static function fixed_block( $menu, $s, $ordering, $place = '', $off = array() ) {
		$mid  = (int) $menu['id'];
		$min  = (int) $menu['min_persons'];
		$info  = '<strong>' . esc_html( cmm_price_label( $menu['fixed_price'], 'person' ) ) . '</strong>';
		$tiers = cmm_menu_choice( $menu );
		if ( $tiers ) {
			// Put together by the customer: “Choose 7, 8 or 9 dishes”, the price of each number per person.
			$each = array();
			foreach ( $tiers as $n => $price ) {
				/* translators: %d: number of dishes */
				$each[] = '<span class="cmm-choice__tier">' . esc_html( sprintf( _n( '%d dish', '%d dishes', $n, 'restaurant-menu-manager' ), $n ) . ': ' . cmm_money( $price ) ) . '</span>';
			}
			/* translators: %s: “7, 8 or 9” */
			$info = '<strong>' . esc_html( sprintf( __( 'Choose %s dishes', 'restaurant-menu-manager' ), cmm_choice_counts( $tiers ) ) ) . '</strong> <span class="cmm-choice__tiers">' . implode( ' · ', $each ) . ' ' . esc_html__( 'per person', 'restaurant-menu-manager' ) . '</span>';
		}
		if ( ! empty( $s['fx_show_min'] ) && $min ) {
			/* translators: %d: persons */
			$info .= ' · ' . esc_html( sprintf( __( 'minimum %d persons', 'restaurant-menu-manager' ), $min ) );
		}
		// Its place, and on each screen its alignment and the button's width (Price and ordering); '' as the design.
		$cls = '' !== $place ? ' cmm-fixed--' . $place . cmm_dev_classes( $off ) : '';
		foreach ( cmm_fx_aligns( $s ) as $dev => $a ) {
			$cls .= '' !== $a ? ' cmm-fixed--al-' . $dev . '-' . $a : '';
		}
		foreach ( cmm_dev_full( $s['fx_btn_width'] ) as $dev => $full ) {
			$cls .= $full ? ' cmm-fixed--bf-' . $dev : '';
		}
		$out = '<div class="cmm-fixed' . $cls . '"><p class="cmm-fixed-price">' . $info . '</p>';
		if ( $ordering ) {
			$out .= '<p class="cmm-fixed-add">';
			// The number of persons the menu is added for (cart.js); empty: the persons of the cart.
			if ( ! empty( $s['fx_persons'] ) ) {
				$start = max( 1, $min );
				$out  .= '<span class="cmm-fixed__persons"><span class="cmm-fixed__plabel">' . esc_html__( 'Persons', 'restaurant-menu-manager' ) . '</span><span class="cmm-stepper cmm-fixed__qty"><button type="button" class="cmm-step" data-fx-q="-1" aria-label="−"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button><input type="number" class="cmm-input" min="' . esc_attr( $start ) . '" step="1" value="' . esc_attr( $start ) . '" inputmode="numeric" aria-label="' . esc_attr__( 'Persons', 'restaurant-menu-manager' ) . '"><button type="button" class="cmm-step" data-fx-q="1" aria-label="+"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M5 12h14M12 5v14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/></svg></button></span></span>';
			}
			// The whole complex menu goes into the cart as one line; put together by the customer: with the
			// dishes chosen (cart.js), only when their number is one of the choice.
			$choice = '';
			if ( $tiers ) {
				$labels = array();
				foreach ( $tiers as $n => $price ) {
					$labels[ $n ] = cmm_price_label( $price, 'person' );
				}
				/* translators: 1: number of dishes chosen, 2: price per person */
				$choice = ' data-choice="' . esc_attr( wp_json_encode( $labels ) ) . '" data-ok="' . esc_attr__( 'Chosen: %1$d · %2$s', 'restaurant-menu-manager' ) . '"'
					/* translators: 1: number of dishes chosen, 2: “7, 8 or 9” */
					. ' data-need="' . esc_attr( sprintf( __( 'Chosen: %1$d – choose %2$s', 'restaurant-menu-manager' ), 0, cmm_choice_counts( $tiers ) ) ) . '" disabled';
				/* translators: 1: number of dishes chosen, 2: “7, 8 or 9” */
				$out   .= '<span class="cmm-choice__status" role="status">' . esc_html( sprintf( __( 'Chosen: %1$d – choose %2$s', 'restaurant-menu-manager' ), 0, cmm_choice_counts( $tiers ) ) ) . '</span>';
			}
			// Its own text and look (outline: the second button of Basics → Buttons).
			$label = cmm_fx_btn_label();
			$out  .= '<button type="button" class="cmm-btn' . ( 'outline' === $s['fx_btn_style'] ? '' : ' cmm-btn--primary' ) . ' cmm-add-set" data-menu="' . esc_attr( $mid ) . '" data-min="' . esc_attr( $min ) . '"' . $choice . '>' . esc_html( $label ) . '</button></p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $choice is escaped above.
		}
		return $out . '</div>';
	}

	/**
	 * A complex menu's box, colours and shadow (Settings → Appearance → Complex
	 * menu): classes and CSS variables; only what is set.
	 *
	 * @param array $s Settings.
	 * @return array [ classes[], CSS variables ].
	 */
	protected static function fx_view( $s ) {
		$cls   = array();
		$vars  = '';
		$look  = cmm_fx_looks( $s )[ cmm_fx_layout( $s ) ];
		$units = array(
			'margin'  => cmm_box_units( $s['fx_margin_unit'] ),
			'border'  => array_fill( 0, 4, 'px' ),
			'padding' => cmm_box_units( $s['fx_padding_unit'] ),
			'radius'  => cmm_box_units( $s['fx_radius_unit'] ),
		);
		$fx_on = cmm_fxbox_on( $s ); // Its switch off: the preset's box, colours and shadow (the values set kept for later).
		foreach ( $fx_on ? array( 'margin' => 'm', 'border' => 'bw', 'padding' => 'p', 'radius' => 'r' ) : array() as $g => $v ) {
			$own = false;
			foreach ( cmm_box_value( $s[ 'fx_' . $g ], 100 ) as $parts ) {
				foreach ( $parts as $n ) {
					$own = $own || '' !== $n;
				}
			}
			if ( ! $own ) {
				continue;
			}
			$cls[] = 'has-fx-' . $v;
			$box   = cmm_look_box( $s, 'fx', $g, $look );
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$parts = array();
				foreach ( $box[ $dev ] as $i => $n ) {
					$parts[] = $n . $units[ $g ][ $i ];
				}
				$vars .= '--cmm-fx-' . $v . '-' . $dev . ':' . implode( ' ', $parts ) . ';';
			}
		}
		if ( $fx_on && in_array( $s['fx_border_style'], array( 'dashed', 'dotted', 'double' ), true ) ) {
			$vars .= '--cmm-fx-bs:' . $s['fx_border_style'] . ';';
		}
		foreach ( $fx_on ? array( 'bg' => 'bg', 'bcolor' => 'bc' ) : array() as $k => $v ) {
			$col = cmm_sanitize_color( $s[ 'fx_' . $k ] );
			if ( $col ) {
				$cls[] = 'has-fx-' . $v;
				$vars .= '--cmm-fx-' . $v . ':' . $col . ';';
			}
		}
		if ( $fx_on && ! empty( $s['fx_shadow'] ) ) {
			$cls[] = 'has-fx-sh';
			$vars .= '--cmm-fx-sh:' . cmm_shadow_css( $s, 'fx' )['normal'] . ';';
		}
		return array( $cls, $vars );
	}
}
