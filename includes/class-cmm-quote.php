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
	 * Effective prices of a dish (the menu's own price applied).
	 *
	 * @param array      $dish     Dish.
	 * @param float|null $override Menu price override.
	 */
	public static function with_prices( $dish, $override ) {
		$unit  = $dish['price_unit'];
		$price = null !== $override ? $override : $dish['price'];
		$dish['eff_price']   = 'request' === $unit ? null : $price;
		$dish['eff_unit']    = $unit;
		$dish['price_label'] = cmm_price_label( $dish['eff_price'], $unit );
		return $dish;
	}

	/**
	 * Orderable catalogue of a menu: its dishes that are shown.
	 *
	 * @param array $menu Menu.
	 * @return array dish_id => dish (with eff_* prices).
	 */
	public static function catalogue( $menu ) {
		$items = CMM_DB::menu_items( $menu['id'] );
		$all   = CMM_DB::dishes_by_id();
		$cats  = array();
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
			$out[ $dish_id ] = self::with_prices( $all[ $dish_id ], $override );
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
			'guests' => min( 100000, absint( isset( $cart['guests'] ) ? $cart['guests'] : 0 ) ),
			'lines'  => array(),
			'picks'  => array_slice( array_values( array_unique( array_filter( array_map( 'absint', isset( $cart['picks'] ) ? (array) $cart['picks'] : array() ) ) ) ), 0, 200 ),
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
			$qty = max( 0, min( 100000, (float) cmm_parse_decimal( isset( $line['qty'] ) ? $line['qty'] : 0 ) ) );
			if ( isset( $out['lines'][ $dish ] ) ) {
				$out['lines'][ $dish ]['qty'] += $qty;
			} else {
				$out['lines'][ $dish ] = array(
					'dish' => $dish,
					'qty'  => $qty,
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
		$errors = array();
		$cart   = self::normalize_cart( $raw );
		$fixed  = 'fixed' === $menu['menu_type'];

		if ( ! $menu['ordering'] ) {
			$errors[] = __( 'Ordering is not enabled for this menu.', 'restaurant-menu-manager' );
		}
		if ( 'published' !== $menu['status'] && ! cmm_can_manage() ) {
			$errors[] = __( 'The menu is not published.', 'restaurant-menu-manager' );
		}

		$persons = (int) $cart['guests'];
		if ( $persons < 1 ) {
			$errors[] = __( 'Enter the number of persons.', 'restaurant-menu-manager' );
		} elseif ( $fixed && $menu['min_persons'] && $persons < $menu['min_persons'] ) { // Complex menus only.
			/* translators: %d: number of persons */
			$errors[] = sprintf( __( 'The minimum number of persons for this menu is %d.', 'restaurant-menu-manager' ), $menu['min_persons'] );
		}

		$catalogue = self::catalogue( $menu );
		$base      = $fixed ? self::fixed_base( $menu, $cart, $catalogue, $persons, $errors ) : null;
		$lines     = self::cart_lines( $cart, $catalogue, $fixed, $errors );
		if ( ! $fixed && ! $lines ) {
			$errors[] = __( 'You have not chosen any dishes yet.', 'restaurant-menu-manager' );
		}

		$total  = $base ? $base['total'] : 0.0;
		$on_req = $base ? $base['on_request'] : false;
		foreach ( $lines as $line ) {
			$total += $line['total'];
			$on_req = $on_req || $line['on_request'];
		}

		return array(
			'ok'                => empty( $errors ),
			'errors'            => array_values( array_unique( $errors ) ),
			'menu_id'           => $menu['id'],
			'menu_name'         => cmm_t( $menu['name'], "menu_{$menu['id']}_name" ),
			'menu_type'         => $menu['menu_type'],
			'guests'            => $persons,
			'persons'           => $persons,
			'base'              => $base,
			'lines'             => $lines,
			'total'             => round( $total, 2 ),
			'has_request_items' => $on_req,
			'cart'              => $cart,
		);
	}

	/**
	 * A complex menu: its price per person for the guests. Put together by
	 * the customer: the dishes chosen (of this menu, available now) set the price.
	 *
	 * @param array $menu      Menu.
	 * @param array $cart      normalize_cart().
	 * @param array $catalogue catalogue().
	 * @param int   $guests    Number of persons.
	 * @param array $errors    The errors so far; one is added for a wrong number of dishes.
	 * @return array Name, qty, price, on_request, total, picks (the names of the dishes chosen).
	 */
	protected static function fixed_base( $menu, $cart, $catalogue, $guests, &$errors ) {
		$adult_price = $menu['fixed_price'];
		$tiers       = cmm_menu_choice( $menu );
		$picks       = array();
		if ( $tiers ) {
			foreach ( $cart['picks'] as $pid ) {
				if ( isset( $catalogue[ $pid ] ) ) {
					$picks[ $pid ] = cmm_t( $catalogue[ $pid ]['name'], "dish_{$pid}_name" );
				}
			}
			if ( isset( $tiers[ count( $picks ) ] ) ) {
				$adult_price = $tiers[ count( $picks ) ];
			} else {
				/* translators: %s: “7, 8 or 9” */
				$errors[]    = sprintf( __( 'Choose %s dishes of the menu.', 'restaurant-menu-manager' ), cmm_choice_counts( $tiers ) );
				$adult_price = 0.0;
			}
		}
		return array(
			'name'       => cmm_t( $menu['name'], "menu_{$menu['id']}_name" ),
			'qty'        => $guests,
			'price'      => $adult_price,
			'on_request' => null === $adult_price,
			'total'      => null === $adult_price ? 0.0 : round( $guests * $adult_price, 2 ),
			'picks'      => array_values( $picks ),
		);
	}

	/**
	 * The dishes of the cart with their prices. A dish no longer available
	 * adds an error; in a complex menu the dishes are in its price: no lines.
	 *
	 * @param array $cart      normalize_cart().
	 * @param array $catalogue catalogue().
	 * @param bool  $fixed     A complex menu.
	 * @param array $errors    The errors so far.
	 * @return array The lines.
	 */
	protected static function cart_lines( $cart, $catalogue, $fixed, &$errors ) {
		$units = cmm_units();
		$lines = array();
		foreach ( $cart['lines'] as $line ) {
			$id = $line['dish'];
			if ( ! isset( $catalogue[ $id ] ) ) {
				$errors[] = __( 'One of the dishes you chose is no longer available. Remove it and try again.', 'restaurant-menu-manager' );
				continue;
			}
			if ( $fixed ) {
				continue; // Included in the fixed menu price.
			}
			$d    = $catalogue[ $id ];
			$unit = $d['eff_unit'];
			$qty  = 'kg' === $unit ? round( $line['qty'], 1 ) : round( $line['qty'] );
			if ( $qty <= 0 ) {
				continue;
			}
			$request = null === $d['eff_price'];
			$lines[] = array(
				'dish_id'     => $id,
				'name'        => cmm_t( $d['name'], "dish_{$id}_name" ),
				'unit'        => $unit,
				'unit_suffix' => $units[ $unit ]['suffix'],
				'unit_qty'    => $units[ $unit ]['qty'],
				'qty'         => $qty,
				'price'       => $d['eff_price'],
				'on_request'  => $request,
				'total'       => $request ? 0.0 : round( $qty * $d['eff_price'], 2 ),
			);
		}
		return $lines;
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
	 * Display rows for a quote.
	 *
	 * @param array $q Quote.
	 */
	public static function rows( $q ) {
		$rows = array();
		if ( $q['base'] ) {
			$b    = $q['base'];
			$desc = $b['qty'] . ' × ' . ( null === $b['price'] ? __( 'price on request', 'restaurant-menu-manager' ) : cmm_money( $b['price'] ) . ' ' . __( 'per person', 'restaurant-menu-manager' ) );
			$picks  = isset( $b['picks'] ) ? (array) $b['picks'] : array();
			$rows[] = array(
				/* translators: %d: number of dishes */
				'label'  => $b['name'] . ( $picks ? ', ' . sprintf( _n( '%d dish', '%d dishes', count( $picks ), 'restaurant-menu-manager' ), count( $picks ) ) : '' ) . ' (' . $desc . ')',
				'amount' => $b['on_request'] ? __( 'On request', 'restaurant-menu-manager' ) : cmm_money( $b['total'] ),
				'sub'    => $picks, // The dishes chosen, one under the other.
			);
		}
		foreach ( $q['lines'] as $l ) {
			$qty = self::num( $l['qty'] ) . ' ' . $l['unit_qty'];
			if ( ! $l['on_request'] ) {
				$qty .= ' × ' . cmm_money( $l['price'] );
			}
			$rows[] = array(
				'label'  => $l['name'] . ' (' . $qty . ')',
				'amount' => $l['on_request'] ? __( 'On request', 'restaurant-menu-manager' ) : cmm_money( $l['total'] ),
				'sub'    => array(),
			);
		}
		return $rows;
	}
}
