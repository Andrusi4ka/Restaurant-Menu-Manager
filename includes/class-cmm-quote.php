<?php
/**
 * Server-side price calculation and order rule validation.
 *
 * Everything the visitor sends is treated as a wish list: prices, rules and
 * availability are always recomputed here from the database.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Quote {

	/**
	 * Effective prices of a dish (price group and menu override applied).
	 *
	 * @param array      $dish     Dish.
	 * @param float|null $override Menu price override.
	 * @param array      $groups   Price groups.
	 */
	public static function with_prices( $dish, $override, $groups ) {
		$price = $dish['price'];
		$child = $dish['price_child'];
		$unit  = $dish['price_unit'];
		if ( $dish['price_group_id'] && isset( $groups[ $dish['price_group_id'] ] ) ) {
			$g     = $groups[ $dish['price_group_id'] ];
			$price = $g['price'];
			$child = $g['price_child'];
			$unit  = $g['price_unit'];
		}
		if ( null !== $override ) {
			$price = $override;
		}
		$dish['eff_price']   = 'request' === $unit ? null : $price;
		$dish['eff_child']   = 'request' === $unit ? null : $child;
		$dish['eff_unit']    = $unit;
		$dish['price_label'] = cmm_price_label( $dish['eff_price'], $unit, (bool) $dish['price_from'] );
		$dish['group_name']  = ( $dish['price_group_id'] && isset( $groups[ $dish['price_group_id'] ] ) ) ? $groups[ $dish['price_group_id'] ]['name'] : '';
		return $dish;
	}

	/**
	 * Is a dish in season on a date?
	 *
	 * @param array  $dish Dish.
	 * @param string $date Y-m-d.
	 */
	public static function in_season( $dish, $date ) {
		if ( $dish['available_from'] && $date < $dish['available_from'] ) {
			return false;
		}
		if ( $dish['available_to'] && $date > $dish['available_to'] ) {
			return false;
		}
		return true;
	}

	/**
	 * Is a menu active (season) on a date?
	 *
	 * @param array  $menu Menu.
	 * @param string $date Y-m-d.
	 */
	public static function menu_in_season( $menu, $date ) {
		if ( $menu['active_from'] && $date < $menu['active_from'] ) {
			return false;
		}
		if ( $menu['active_to'] && $date > $menu['active_to'] ) {
			return false;
		}
		return true;
	}

	/**
	 * Orderable catalogue of a menu: its own dishes plus recommended extras.
	 *
	 * @param array  $menu Menu.
	 * @param string $date Date used for season checks.
	 * @return array dish_id => dish (with eff_* prices, in_menu, season_ok).
	 */
	public static function catalogue( $menu, $date = '' ) {
		$date   = $date ? $date : cmm_now()->format( 'Y-m-d' );
		$groups = CMM_DB::price_groups();
		$items  = CMM_DB::menu_items( $menu['id'] );
		$all    = CMM_DB::dishes_by_id();
		$cats   = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = $c;
		}

		$visible = static function ( $d ) use ( $cats ) {
			if ( $d['is_hidden'] ) {
				return false;
			}
			$cid = $d['category_id'];
			if ( $cid && isset( $cats[ $cid ] ) ) {
				if ( $cats[ $cid ]['is_hidden'] ) {
					return false;
				}
				$pid = $cats[ $cid ]['parent_id'];
				if ( $pid && isset( $cats[ $pid ] ) && $cats[ $pid ]['is_hidden'] ) {
					return false;
				}
			}
			return true;
		};

		$out = array();
		foreach ( $items as $dish_id => $override ) {
			if ( ! isset( $all[ $dish_id ] ) || ! $visible( $all[ $dish_id ] ) ) {
				continue;
			}
			$d              = self::with_prices( $all[ $dish_id ], $override, $groups );
			$d['in_menu']   = true;
			$d['season_ok'] = self::in_season( $d, $date );
			$out[ $dish_id ] = $d;
		}

		// Recommended extras (dish- and category-level recommendations).
		$extra = array();
		foreach ( $out as $d ) {
			$extra = array_merge( $extra, $d['recommend_ids'] );
			$cid   = $d['category_id'];
			if ( isset( $cats[ $cid ] ) ) {
				$extra = array_merge( $extra, $cats[ $cid ]['recommend_ids'] );
				$pid   = $cats[ $cid ]['parent_id'];
				if ( $pid && isset( $cats[ $pid ] ) ) {
					$extra = array_merge( $extra, $cats[ $pid ]['recommend_ids'] );
				}
			}
		}
		foreach ( array_unique( $extra ) as $dish_id ) {
			if ( isset( $out[ $dish_id ] ) || ! isset( $all[ $dish_id ] ) || ! $visible( $all[ $dish_id ] ) ) {
				continue;
			}
			$d               = self::with_prices( $all[ $dish_id ], null, $groups );
			$d['in_menu']    = false;
			$d['season_ok']  = self::in_season( $d, $date );
			$out[ $dish_id ] = $d;
		}
		return $out;
	}

	/**
	 * Normalize the raw cart from the browser.
	 *
	 * The cart holds only the dishes and the number of persons. Date, time,
	 * delivery and contact details are asked for in the order form itself.
	 *
	 * @param mixed $cart Raw cart.
	 */
	public static function normalize_cart( $cart ) {
		$cart = is_array( $cart ) ? $cart : array();
		$out  = array(
			'guests'   => min( 100000, absint( isset( $cart['guests'] ) ? $cart['guests'] : 0 ) ),
			'children' => min( 100000, absint( isset( $cart['children'] ) ? $cart['children'] : 0 ) ),
			'lines'    => array(),
		);
		$lines = isset( $cart['lines'] ) && is_array( $cart['lines'] ) ? array_slice( $cart['lines'], 0, 200 ) : array();
		foreach ( $lines as $line ) {
			if ( ! is_array( $line ) ) {
				continue;
			}
			$dish = absint( isset( $line['dish'] ) ? $line['dish'] : 0 );
			if ( ! $dish ) {
				continue;
			}
			$qty    = max( 0, min( 100000, (float) cmm_parse_decimal( isset( $line['qty'] ) ? $line['qty'] : 0 ) ) );
			$child  = max( 0, min( 100000, (float) cmm_parse_decimal( isset( $line['child'] ) ? $line['child'] : 0 ) ) );
			$addons = array_values( array_unique( array_map( 'absint', isset( $line['addons'] ) ? (array) $line['addons'] : array() ) ) );
			if ( isset( $out['lines'][ $dish ] ) ) {
				$out['lines'][ $dish ]['qty']   += $qty;
				$out['lines'][ $dish ]['child'] += $child;
				$out['lines'][ $dish ]['addons'] = array_values( array_unique( array_merge( $out['lines'][ $dish ]['addons'], $addons ) ) );
			} else {
				$out['lines'][ $dish ] = array(
					'dish'   => $dish,
					'qty'    => $qty,
					'child'  => $child,
					'addons' => $addons,
				);
			}
		}
		$out['lines'] = array_values( $out['lines'] );
		return $out;
	}

	/**
	 * Calculate and validate an order request.
	 *
	 * @param array $menu Menu.
	 * @param mixed $raw  Raw cart.
	 * @return array Quote.
	 */
	public static function quote( $menu, $raw ) {
		$s        = $menu['settings'];
		$errors   = array();
		$cart     = self::normalize_cart( $raw );
		$children = ! empty( $s['children_enabled'] );
		$fixed    = 'fixed' === $menu['menu_type'];
		$today    = cmm_now()->format( 'Y-m-d' );

		if ( ! $menu['ordering'] ) {
			$errors[] = __( 'Ordering is not enabled for this menu.', 'wp-catalog-commerce' );
		}
		if ( 'published' !== $menu['status'] && ! cmm_can_manage() ) {
			$errors[] = __( 'The menu is not published.', 'wp-catalog-commerce' );
		}

		$guests  = $cart['guests'];
		$kids    = $children ? $cart['children'] : 0;
		$persons = $guests + $kids;

		if ( $persons < 1 ) {
			$errors[] = __( 'Enter the number of persons.', 'wp-catalog-commerce' );
		} elseif ( $fixed && $menu['min_persons'] && $persons < $menu['min_persons'] ) { // Complex menus only.
			/* translators: %d: number of persons */
			$errors[] = sprintf( __( 'The minimum number of persons for this menu is %d.', 'wp-catalog-commerce' ), $menu['min_persons'] );
		}

		if ( ! self::menu_in_season( $menu, $today ) && ! cmm_can_manage() ) {
			$errors[] = self::season_text( $menu );
		}

		// Lines.
		$catalogue = self::catalogue( $menu, $today );
		$units     = cmm_units();
		$lines     = array();
		$subtotal  = 0.0;
		$on_req    = false;

		$base = null;
		if ( $fixed ) {
			$adult_price = $menu['fixed_price'];
			$child_price = null !== $menu['fixed_price_child'] ? $menu['fixed_price_child'] : $adult_price;
			$base        = array(
				'name'        => cmm_t( $menu['name'], "menu_{$menu['id']}_name" ),
				'qty'         => $guests,
				'child'       => $kids,
				'price'       => $adult_price,
				'price_child' => $children ? $child_price : null,
				'on_request'  => null === $adult_price,
				'total'       => null === $adult_price ? 0.0 : round( $guests * $adult_price + $kids * (float) $child_price, 2 ),
			);
			$on_req      = $base['on_request'];
			$subtotal   += $base['total'];
		}

		foreach ( $cart['lines'] as $line ) {
			$id = $line['dish'];
			if ( ! isset( $catalogue[ $id ] ) ) {
				$errors[] = __( 'One of the dishes you chose is no longer available. Remove it and try again.', 'wp-catalog-commerce' );
				continue;
			}
			$d    = $catalogue[ $id ];
			$name = cmm_t( $d['name'], "dish_{$id}_name" );
			if ( $fixed && $d['in_menu'] ) {
				continue; // Included in the fixed menu price.
			}
			if ( ! $d['season_ok'] ) {
				/* translators: %s: dish name */
				$errors[] = sprintf( __( '“%s” is not available now.', 'wp-catalog-commerce' ), $name );
				continue;
			}
			$unit  = $d['eff_unit'];
			$qty   = 'kg' === $unit ? round( $line['qty'], 1 ) : round( $line['qty'] );
			$child = 0;
			if ( $children && in_array( $unit, array( 'person', 'portion' ), true ) ) {
				$child = round( $line['child'] );
				if ( null === $d['eff_child'] ) {
					$qty  += $child;
					$child = 0;
				}
			}
			$total_qty = $qty + $child;
			if ( $total_qty <= 0 ) {
				continue;
			}
			if ( $d['min_qty'] && $total_qty < $d['min_qty'] ) {
				$errors[] = sprintf(
					/* translators: 1: dish name, 2: minimum quantity, 3: unit */
					__( 'The minimum quantity for “%1$s” is %2$s %3$s.', 'wp-catalog-commerce' ),
					$name,
					self::num( $d['min_qty'] ),
					$units[ $unit ]['qty']
				);
			}
			$request    = null === $d['eff_price'];
			$line_total = $request ? 0.0 : $qty * $d['eff_price'] + $child * (float) $d['eff_child'];
			$addons     = array();
			foreach ( $line['addons'] as $idx ) {
				if ( ! isset( $d['addons'][ $idx ] ) ) {
					continue;
				}
				$a          = $d['addons'][ $idx ];
				$amount     = 'order' === $a['per'] ? (float) $a['price'] : $total_qty * (float) $a['price'];
				$line_total += $amount;
				$addons[]   = array(
					'name'   => $a['name'],
					'price'  => (float) $a['price'],
					'per'    => $a['per'],
					'amount' => round( $amount, 2 ),
				);
			}
			$on_req   = $on_req || $request;
			$subtotal += $line_total;
			$lines[]  = array(
				'dish_id'     => $id,
				'name'        => $name,
				'unit'        => $unit,
				'unit_suffix' => $units[ $unit ]['suffix'],
				'unit_qty'    => $units[ $unit ]['qty'],
				'qty'         => $qty,
				'child'       => $child,
				'price'       => $d['eff_price'],
				'price_child' => $child ? $d['eff_child'] : null,
				'addons'      => $addons,
				'on_request'  => $request,
				'extra'       => ! $d['in_menu'],
				'total'       => round( $line_total, 2 ),
			);
		}

		if ( ! $fixed && ! $lines ) {
			$errors[] = __( 'You have not chosen any dishes yet.', 'wp-catalog-commerce' );
		}

		$subtotal = round( $subtotal, 2 );

		// Volume discount (by number of persons).
		$pct = 0.0;
		foreach ( $s['discounts'] as $tier ) {
			if ( $persons >= $tier['min_persons'] ) {
				$pct = max( $pct, (float) $tier['percent'] );
			}
		}
		$discount = round( $subtotal * $pct / 100, 2 );

		if ( $s['min_order_amount'] && $subtotal < $s['min_order_amount'] ) {
			$errors[] = sprintf(
				/* translators: 1: minimum amount, 2: current amount */
				__( 'The minimum order amount is %1$s. You have chosen %2$s.', 'wp-catalog-commerce' ),
				cmm_money( $s['min_order_amount'] ),
				cmm_money( $subtotal )
			);
		}

		return array(
			'ok'                => empty( $errors ),
			'errors'            => array_values( array_unique( $errors ) ),
			'menu_id'           => $menu['id'],
			'menu_name'         => cmm_t( $menu['name'], "menu_{$menu['id']}_name" ),
			'menu_type'         => $menu['menu_type'],
			'guests'            => $guests,
			'children'          => $kids,
			'persons'           => $persons,
			'base'              => $base,
			'lines'             => $lines,
			'subtotal'          => $subtotal,
			'discount_percent'  => $pct,
			'discount'          => $discount,
			'total'             => round( $subtotal - $discount, 2 ),
			'has_request_items' => $on_req,
			'cart'              => $cart,
		);
	}

	/**
	 * Number without useless decimals ("2", "1,5").
	 *
	 * @param float $n Number.
	 */
	public static function num( $n ) {
		$n = (float) $n;
		return abs( $n - round( $n ) ) < 0.001 ? (string) (int) round( $n ) : str_replace( '.', ',', rtrim( rtrim( number_format( $n, 2, '.', '' ), '0' ), '.' ) );
	}

	/**
	 * Date as dd.mm.yyyy.
	 *
	 * @param string $date Y-m-d.
	 */
	public static function format_date( $date ) {
		if ( ! $date ) {
			return '';
		}
		$p = explode( '-', $date );
		return count( $p ) === 3 ? $p[2] . '.' . $p[1] . '.' . $p[0] : $date;
	}

	/**
	 * Season text for a menu.
	 *
	 * @param array $menu Menu.
	 */
	public static function season_text( $menu ) {
		if ( $menu['active_from'] && $menu['active_to'] ) {
			/* translators: 1: from date, 2: to date */
			return sprintf( __( 'The menu is available from %1$s to %2$s.', 'wp-catalog-commerce' ), self::format_date( $menu['active_from'] ), self::format_date( $menu['active_to'] ) );
		}
		if ( $menu['active_from'] ) {
			/* translators: %s: date */
			return sprintf( __( 'The menu is available from %s.', 'wp-catalog-commerce' ), self::format_date( $menu['active_from'] ) );
		}
		/* translators: %s: date */
		return sprintf( __( 'The menu is available until and including %s.', 'wp-catalog-commerce' ), self::format_date( $menu['active_to'] ) );
	}

	/**
	 * Plain text order summary (for WPForms fields and plain e-mails).
	 *
	 * @param array $q Quote.
	 */
	public static function summary_text( $q ) {
		$out   = array();
		$out[] = sprintf( '%s: %s', __( 'Menu', 'wp-catalog-commerce' ), $q['menu_name'] );
		$persons = (string) $q['guests'];
		if ( $q['children'] ) {
			/* translators: 1: adults, 2: children */
			$persons = sprintf( __( '%1$d adults, %2$d children', 'wp-catalog-commerce' ), $q['guests'], $q['children'] );
		}
		$out[] = sprintf( '%s: %s', __( 'Number of persons', 'wp-catalog-commerce' ), $persons );
		$out[] = '';

		foreach ( self::rows( $q ) as $r ) {
			$out[] = $r['label'] . ' — ' . $r['amount'];
			foreach ( $r['sub'] as $sub ) {
				$out[] = '   + ' . $sub;
			}
		}
		$out[] = '';
		foreach ( self::total_rows( $q ) as $r ) {
			$out[] = $r[0] . ': ' . $r[1];
		}
		if ( $q['has_request_items'] ) {
			$out[] = __( 'Some choices have price on request and are not included in the total.', 'wp-catalog-commerce' );
		}
		return implode( "\n", $out );
	}

	/**
	 * Display rows for a quote.
	 *
	 * @param array $q Quote.
	 */
	public static function rows( $q ) {
		$rows = array();
		if ( $q['base'] ) {
			$b    = $q['base'];
			$desc = $b['qty'] . ' × ' . ( null === $b['price'] ? __( 'price on request', 'wp-catalog-commerce' ) : cmm_money( $b['price'] ) . ' ' . __( 'per person', 'wp-catalog-commerce' ) );
			if ( $b['child'] ) {
				$desc .= ', ' . $b['child'] . ' ' . __( 'children', 'wp-catalog-commerce' ) . ' × ' . cmm_money( (float) $b['price_child'] );
			}
			$rows[] = array(
				'label'  => $b['name'] . ' (' . $desc . ')',
				'amount' => $b['on_request'] ? __( 'On request', 'wp-catalog-commerce' ) : cmm_money( $b['total'] ),
				'sub'    => array(),
			);
		}
		foreach ( $q['lines'] as $l ) {
			$qty = self::num( $l['qty'] ) . ' ' . $l['unit_qty'];
			if ( ! $l['on_request'] ) {
				$qty .= ' × ' . cmm_money( $l['price'] );
			}
			if ( $l['child'] ) {
				$qty .= ', ' . self::num( $l['child'] ) . ' ' . __( 'children', 'wp-catalog-commerce' ) . ' × ' . cmm_money( (float) $l['price_child'] );
			}
			$sub = array();
			foreach ( $l['addons'] as $a ) {
				$sub[] = $a['name'] . ' (' . cmm_money( $a['amount'] ) . ')';
			}
			$rows[] = array(
				'label'  => $l['name'] . ' (' . $qty . ')',
				'amount' => $l['on_request'] ? __( 'On request', 'wp-catalog-commerce' ) : cmm_money( $l['total'] ),
				'sub'    => $sub,
			);
		}
		return $rows;
	}

	/**
	 * Total rows [label, amount].
	 *
	 * @param array $q Quote.
	 */
	public static function total_rows( $q ) {
		$rows = array( array( __( 'Subtotal', 'wp-catalog-commerce' ), cmm_money( $q['subtotal'] ) ) );
		if ( $q['discount'] > 0 ) {
			/* translators: %s: percent */
			$rows[] = array( sprintf( __( 'Discount (%s %%)', 'wp-catalog-commerce' ), self::num( $q['discount_percent'] ) ), '−' . cmm_money( $q['discount'] ) );
		}
		$rows[] = array( __( 'Estimated total', 'wp-catalog-commerce' ), cmm_money( $q['total'] ) );
		return $rows;
	}

	/**
	 * HTML order summary (e-mails, admin, checkout).
	 *
	 * @param array $q Quote.
	 */
	public static function summary_html( $q ) {
		$td  = 'style="padding:6px 8px;border-bottom:1px solid #e5e5e5;vertical-align:top;"';
		$tdr = 'style="padding:6px 8px;border-bottom:1px solid #e5e5e5;text-align:right;white-space:nowrap;vertical-align:top;"';

		$persons = (string) $q['guests'];
		if ( $q['children'] ) {
			/* translators: 1: adults, 2: children */
			$persons = sprintf( __( '%1$d adults, %2$d children', 'wp-catalog-commerce' ), $q['guests'], $q['children'] );
		}
		$meta = array(
			__( 'Menu', 'wp-catalog-commerce' )              => $q['menu_name'],
			__( 'Number of persons', 'wp-catalog-commerce' ) => $persons,
		);

		$h = '<table class="cmm-summary-table" style="width:100%;border-collapse:collapse;font-size:14px;margin:0 0 12px;">';
		foreach ( $meta as $k => $v ) {
			if ( '' === (string) $v ) {
				continue;
			}
			$h .= '<tr><th ' . $td . ' align="left">' . esc_html( $k ) . '</th><td ' . $td . '>' . esc_html( $v ) . '</td></tr>';
		}
		$h .= '</table>';

		$h .= '<table class="cmm-summary-table" style="width:100%;border-collapse:collapse;font-size:14px;">';
		foreach ( self::rows( $q ) as $r ) {
			$label = esc_html( $r['label'] );
			foreach ( $r['sub'] as $sub ) {
				$label .= '<br><span style="color:#666;">+ ' . esc_html( $sub ) . '</span>';
			}
			$h .= '<tr><td ' . $td . '>' . $label . '</td><td ' . $tdr . '>' . esc_html( $r['amount'] ) . '</td></tr>';
		}
		$totals = self::total_rows( $q );
		$last   = count( $totals ) - 1;
		foreach ( $totals as $i => $r ) {
			$style = $i === $last ? ' font-weight:bold;font-size:16px;' : '';
			$h    .= '<tr><td style="padding:6px 8px;' . $style . '">' . esc_html( $r[0] ) . '</td><td style="padding:6px 8px;text-align:right;white-space:nowrap;' . $style . '">' . esc_html( $r[1] ) . '</td></tr>';
		}
		$h .= '</table>';
		if ( $q['has_request_items'] ) {
			$h .= '<p style="font-size:13px;color:#666;">' . esc_html__( 'Some choices have price on request and are not included in the total.', 'wp-catalog-commerce' ) . '</p>';
		}
		return $h;
	}

	/**
	 * Rules sent to the browser (for helpful UI only – the server re-checks everything).
	 *
	 * @param array $menu Menu.
	 */
	public static function client_rules( $menu ) {
		$s = $menu['settings'];
		return array(
			'discounts'  => $s['discounts'],
			'minOrder'   => (float) $s['min_order_amount'],
			'minPersons' => 'fixed' === $menu['menu_type'] ? (int) $menu['min_persons'] : 0,
			'children'   => (int) $s['children_enabled'],
			'fixed'      => 'fixed' === $menu['menu_type'],
			'fixedPrice' => $menu['fixed_price'],
			'fixedChild' => null !== $menu['fixed_price_child'] ? $menu['fixed_price_child'] : $menu['fixed_price'],
			'upsell'     => (int) $s['upsell'],
		);
	}
}
