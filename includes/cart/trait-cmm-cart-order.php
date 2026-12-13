<?php
/**
 * The cart: what is in it, checked and priced on the server (the browser
 * only keeps the choice), and its summary for the order.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Cart_Order {

	/**
	 * Clean the cart sent by the browser.
	 *
	 * @param mixed $raw Raw cart.
	 */
	public static function normalize( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array(
			'guests' => min( 100000, absint( isset( $raw['guests'] ) ? $raw['guests'] : 0 ) ),
			'items'  => array(),
		);
		// At least one person. Without the field (Settings) the cart is for one
		// person: the dishes have their own quantities.
		$out['guests'] = max( 1, $out['guests'] );
		if ( ! self::persons_on() ) {
			$out['guests'] = 1;
		}
		$items = isset( $raw['items'] ) && is_array( $raw['items'] ) ? array_slice( $raw['items'], 0, 200 ) : array();
		$menus = array();
		foreach ( $items as $it ) {
			if ( ! is_array( $it ) ) {
				continue;
			}
			$menu = absint( isset( $it['menu'] ) ? $it['menu'] : 0 );
			$dish = absint( isset( $it['dish'] ) ? $it['dish'] : 0 );
			if ( ! $menu ) {
				continue;
			}
			// A cart holds dishes of a few menus: each menu costs a look at all its dishes.
			if ( ! isset( $menus[ $menu ] ) && count( $menus ) >= self::MAX_MENUS ) {
				continue;
			}
			$menus[ $menu ] = true;
			$key = $menu . ':' . $dish;
			$qty = max( 0, min( 100000, (float) cmm_parse_decimal( isset( $it['qty'] ) ? $it['qty'] : 0 ) ) );
			if ( isset( $out['items'][ $key ] ) ) {
				continue;
			}
			$out['items'][ $key ] = array(
				'menu'   => $menu,
				'dish'   => $dish,
				'qty'    => $dish ? $qty : (float) round( $qty ),
				'addons' => array_values( array_unique( array_map( 'absint', isset( $it['addons'] ) ? (array) $it['addons'] : array() ) ) ),
				// A complex menu put together by the customer: the dishes chosen.
				'picks'  => $dish ? array() : array_slice( array_values( array_unique( array_filter( array_map( 'absint', isset( $it['picks'] ) ? (array) $it['picks'] : array() ) ) ) ), 0, 200 ),
			);
		}
		$out['items'] = array_values( $out['items'] );
		return $out;
	}

	/**
	 * Cart grouped by menu, in the order the menus were added.
	 *
	 * @param array $cart normalize().
	 * @return array menu id => items.
	 */
	protected static function by_menu( $cart ) {
		$out = array();
		foreach ( $cart['items'] as $it ) {
			$out[ $it['menu'] ][] = $it;
		}
		return $out;
	}

	/**
	 * Calculate and check the whole cart.
	 *
	 * @param mixed $raw Raw cart.
	 * @return array Order: ok, errors, parts (one CMM_Quote::quote() per menu), totals.
	 */
	public static function quote( $raw ) {
		$cart   = self::normalize( $raw );
		$parts  = array();
		$errors = array();
		foreach ( self::by_menu( $cart ) as $mid => $items ) {
			$menu = CMM_DB::menu( $mid );
			if ( ! $menu ) {
				$errors[] = __( 'One of the dishes you chose is no longer available. Remove it and try again.', 'restaurant-menu-manager' );
				continue;
			}
			$q = CMM_Quote::quote( $menu, self::menu_cart( $menu, $cart, $items ) );
			$errors  = array_merge( $errors, $q['errors'] );
			$parts[] = $q;
		}
		if ( ! $parts && ! $errors ) {
			$errors[] = __( 'You have not chosen any dishes yet.', 'restaurant-menu-manager' );
		}
		$order = array(
			'ok'                => empty( $errors ),
			'errors'            => array_values( array_unique( $errors ) ),
			'parts'             => $parts,
			'guests'            => $cart['guests'],
			'subtotal'          => 0.0,
			'discount'          => 0.0,
			'total'             => 0.0,
			'has_request_items' => false,
			'cart'              => $cart,
		);
		foreach ( $parts as $q ) {
			$order['subtotal']         += $q['subtotal'];
			$order['discount']         += $q['discount'];
			$order['total']            += $q['total'];
			$order['has_request_items'] = $order['has_request_items'] || $q['has_request_items'];
		}
		foreach ( array( 'subtotal', 'discount', 'total' ) as $k ) {
			$order[ $k ] = round( $order[ $k ], 2 );
		}
		return $order;
	}

	/**
	 * The part of the cart for one menu, as CMM_Quote::quote() takes it.
	 *
	 * @param array $menu  Menu.
	 * @param array $cart  Cart.
	 * @param array $items Items of this menu.
	 */
	protected static function menu_cart( $menu, $cart, $items ) {
		if ( 'fixed' === $menu['menu_type'] ) {
			// A complex menu: its own number of persons; its dishes are in the price.
			foreach ( $items as $it ) {
				if ( ! $it['dish'] ) {
					return array(
						'guests' => (int) $it['qty'],
						'lines'  => array(),
						'picks'  => isset( $it['picks'] ) ? $it['picks'] : array(),
					);
				}
			}
			return array( 'guests' => 0, 'lines' => array() );
		}
		$lines = array();
		foreach ( $items as $it ) {
			if ( $it['dish'] ) {
				$lines[] = $it;
			}
		}
		return array(
			'guests' => $cart['guests'],
			'lines'  => $lines,
		);
	}

	/**
	 * Small picture of a dish for the cart ('' when there is none).
	 *
	 * @param int $id Attachment id.
	 */
	protected static function image( $id ) {
		$id = (int) $id;
		return $id ? (string) wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	}

	/**
	 * Picture for a whole complex menu: the first of its dishes that has one.
	 *
	 * @param array $cat Dishes of the menu (CMM_Quote::catalogue()).
	 */
	protected static function first_image( $cat ) {
		foreach ( (array) $cat as $d ) {
			if ( ! empty( $d['image_id'] ) ) {
				$url = self::image( $d['image_id'] );
				if ( '' !== $url ) {
					return $url;
				}
			}
		}
		return '';
	}

	/**
	 * What the cart panel shows: the lines with names and prices, the totals
	 * and the problems. Everything is calculated here, cart.js only shows it.
	 *
	 * @param array $order quote().
	 */
	public static function view( $order ) {
		$units = cmm_units();
		$today = cmm_now()->format( 'Y-m-d' );
		$view  = array(
			'ok'         => $order['ok'],
			'errors'     => $order['errors'],
			'parts'      => array(),
			'needGuests' => false,
			'count'      => 0,
			'total'      => cmm_money( $order['total'] ),
			'totals'     => array(),
			'note'       => $order['has_request_items'] ? __( 'Some choices have price on request and are not included in the total.', 'restaurant-menu-manager' ) : '',
		);
		$quotes = array();
		foreach ( $order['parts'] as $q ) {
			$quotes[ (int) $q['menu_id'] ] = $q;
		}

		foreach ( self::by_menu( $order['cart'] ) as $mid => $items ) {
			$menu  = CMM_DB::menu( $mid );
			$q     = isset( $quotes[ $mid ] ) ? $quotes[ $mid ] : null;
			$fixed = $menu && 'fixed' === $menu['menu_type'];
			$part  = array(
				'menu'  => (int) $mid,
				'name'  => $menu ? cmm_t( $menu['name'], "menu_{$mid}_name" ) : '',
				'fixed' => $fixed,
				'lines' => array(),
			);
			$cat   = $menu ? CMM_Quote::catalogue( $menu, $today ) : array();
			$done  = array();
			foreach ( $q ? $q['lines'] : array() as $l ) {
				$done[ (int) $l['dish_id'] ] = $l;
			}

			foreach ( $items as $it ) {
				$key = $mid . ':' . $it['dish'];
				if ( ! $menu || ( $fixed && $it['dish'] ) ) {
					$part['lines'][] = array( 'key' => $key, 'gone' => true, 'name' => '' );
					continue;
				}
				if ( ! $it['dish'] ) {
					// A whole complex menu (put together by the customer: the price of the number of dishes chosen).
					$tiers = cmm_menu_choice( $menu );
					$picks = $q && $q['base'] && ! empty( $q['base']['picks'] ) ? $q['base']['picks'] : array();
					$price = $tiers ? ( isset( $tiers[ count( $picks ) ] ) ? $tiers[ count( $picks ) ] : null ) : $menu['fixed_price'];
					$line  = array(
						'key'        => $key,
						'set'        => true,
						'name'       => $part['name'],
						/* translators: 1: number of dishes, 2: their names */
						'desc'       => $picks ? sprintf( _n( '%1$d dish: %2$s', '%1$d dishes: %2$s', count( $picks ), 'restaurant-menu-manager' ), count( $picks ), implode( ', ', $picks ) ) : '',
						'img'        => self::first_image( $cat ),
						'qty'        => (int) $it['qty'],
						'step'       => 1,
						'qtyName'    => __( 'persons', 'restaurant-menu-manager' ),
						'price'      => null === $price ? '' : cmm_money( $price ),
						'total'      => $q && $q['base'] ? ( $q['base']['on_request'] ? __( 'Price on request', 'restaurant-menu-manager' ) : cmm_money( $q['base']['total'] ) ) : '',
						'warn'       => $tiers && ! isset( $tiers[ count( $picks ) ] )
							/* translators: %s: “7, 8 or 9” */
							? sprintf( __( 'Choose %s dishes of the menu.', 'restaurant-menu-manager' ), cmm_choice_counts( $tiers ) )
							: ( $menu['min_persons'] && $it['qty'] < $menu['min_persons']
							/* translators: %d: persons */
							? sprintf( __( 'Minimum %d persons.', 'restaurant-menu-manager' ), $menu['min_persons'] ) : '' ),
						'addons'     => array(),
					);
					$part['lines'][] = $line;
					continue;
				}
				$d = isset( $cat[ $it['dish'] ] ) ? $cat[ $it['dish'] ] : null;
				if ( ! $d || ! $d['season_ok'] ) {
					$part['lines'][] = array( 'key' => $key, 'gone' => true, 'name' => $d ? cmm_t( $d['name'], "dish_{$d['id']}_name" ) : '' );
					continue;
				}
				$view['needGuests'] = self::persons_on();
				$unit     = $d['eff_unit'];
				$l        = isset( $done[ (int) $d['id'] ] ) ? $done[ (int) $d['id'] ] : null;
				$request  = null === $d['eff_price'];
				$addons   = array();
				foreach ( $d['addons'] as $idx => $a ) {
					$addons[] = array(
						'idx'   => $idx,
						'name'  => $a['name'],
						'price' => '+' . cmm_money( $a['price'] ) . ' ' . ( 'order' === $a['per'] ? __( 'per order', 'restaurant-menu-manager' ) : $units[ $unit ]['suffix'] ),
						'on'    => in_array( $idx, $it['addons'], true ),
					);
				}
				$total_qty       = $it['qty'];
				$part['lines'][] = array(
					'key'        => $key,
					'name'       => cmm_t( $d['name'], "dish_{$d['id']}_name" ),
					'img'        => self::image( $d['image_id'] ),
					// Plain text, only when it is shown (Settings).
					'desc'       => empty( cmm_settings()['cart_show_desc'] ) ? '' : trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( cmm_t( $d['description'], "dish_{$d['id']}_description" ) ) ) ),
					'qty'        => (float) $it['qty'],
					'step'       => 'kg' === $unit ? 0.5 : 1,
					'qtyName'    => $units[ $unit ]['qty'],
					'price'      => $request ? '' : cmm_money( $d['eff_price'] ),
					'total'      => $request ? __( 'Price on request', 'restaurant-menu-manager' ) : ( $l ? cmm_money( $l['total'] ) : cmm_money( 0 ) ),
					'warn'       => $d['min_qty'] && $total_qty < $d['min_qty']
						/* translators: %s: quantity with unit */
						? sprintf( __( 'Minimum %s', 'restaurant-menu-manager' ), CMM_Quote::num( $d['min_qty'] ) . ' ' . $units[ $unit ]['qty'] ) : '',
					'addons'     => $addons,
				);
			}
			$view['count']  += count( $part['lines'] );
			$view['parts'][] = $part;
		}

		$view['totals'] = self::total_rows( $order );
		return $view;
	}

	/**
	 * Persons text (“12”), '' when the order has
	 * only complex menus (they have their own number of persons).
	 *
	 * @param array $order quote().
	 */
	protected static function persons_text( $order ) {
		$normal = false;
		foreach ( $order['parts'] as $q ) {
			$normal = $normal || 'fixed' !== $q['menu_type'];
		}
		if ( ! $normal || ! self::persons_on() ) {
			return '';
		}
		return (string) $order['guests'];
	}

	/**
	 * Total rows [ label, amount ].
	 *
	 * @param array $order quote().
	 */
	protected static function total_rows( $order ) {
		// “Subtotal” only when there is a discount: otherwise it is the same sum twice.
		$rows = array();
		if ( $order['discount'] > 0 ) {
			$rows[] = array( __( 'Subtotal', 'restaurant-menu-manager' ), cmm_money( $order['subtotal'] ) );
			$rows[] = array( __( 'Discount', 'restaurant-menu-manager' ), '−' . cmm_money( $order['discount'] ) );
		}
		$rows[] = array( __( 'Estimated total', 'restaurant-menu-manager' ), cmm_money( $order['total'] ) );
		return $rows;
	}

	/**
	 * The order as plain text (the order field of the form, plain e-mails).
	 * Dishes are listed under the name of their menu; a complex menu is one
	 * line with its own number of persons.
	 *
	 * @param array $order quote().
	 */
	public static function summary_text( $order ) {
		$out     = array();
		$persons = self::persons_text( $order );
		if ( '' !== $persons ) {
			$out[] = sprintf( '%s: %s', __( 'Number of persons', 'restaurant-menu-manager' ), $persons );
		}
		foreach ( $order['parts'] as $q ) {
			$out[] = '';
			if ( 'fixed' !== $q['menu_type'] ) {
				$out[] = $q['menu_name'] . ':';
			}
			foreach ( CMM_Quote::rows( $q ) as $r ) {
				$out[] = ( 'fixed' !== $q['menu_type'] ? '  ' : '' ) . $r['label'] . ' — ' . $r['amount'];
				foreach ( $r['sub'] as $sub ) {
					$out[] = '     + ' . $sub;
				}
			}
		}
		$out[] = '';
		foreach ( self::total_rows( $order ) as $r ) {
			$out[] = $r[0] . ': ' . $r[1];
		}
		if ( $order['has_request_items'] ) {
			$out[] = __( 'Some choices have price on request and are not included in the total.', 'restaurant-menu-manager' );
		}
		return trim( implode( "\n", $out ) );
	}

	/**
	 * The order as an HTML table (e-mails).
	 *
	 * @param array $order quote().
	 */
	public static function summary_html( $order ) {
		$td  = 'style="padding:6px 8px;border-bottom:1px solid #e5e5e5;vertical-align:top;"';
		$tdr = 'style="padding:6px 8px;border-bottom:1px solid #e5e5e5;text-align:right;white-space:nowrap;vertical-align:top;"';
		$h   = '';

		$persons = self::persons_text( $order );
		if ( '' !== $persons ) {
			$h .= '<p style="font-size:14px;margin:0 0 10px;"><strong>' . esc_html__( 'Number of persons', 'restaurant-menu-manager' ) . ':</strong> ' . esc_html( $persons ) . '</p>';
		}
		$h .= '<table class="cmm-summary-table" style="width:100%;border-collapse:collapse;font-size:14px;">';
		foreach ( $order['parts'] as $q ) {
			if ( 'fixed' !== $q['menu_type'] ) {
				$h .= '<tr><th colspan="2" align="left" style="padding:12px 8px 4px;font-size:15px;">' . esc_html( $q['menu_name'] ) . '</th></tr>';
			}
			foreach ( CMM_Quote::rows( $q ) as $r ) {
				$label = esc_html( $r['label'] );
				foreach ( $r['sub'] as $sub ) {
					$label .= '<br><span style="color:#666;">+ ' . esc_html( $sub ) . '</span>';
				}
				$h .= '<tr><td ' . $td . '>' . $label . '</td><td ' . $tdr . '>' . esc_html( $r['amount'] ) . '</td></tr>';
			}
		}
		$totals = self::total_rows( $order );
		$last   = count( $totals ) - 1;
		foreach ( $totals as $i => $r ) {
			$style = $i === $last ? ' font-weight:bold;font-size:16px;' : '';
			$h    .= '<tr><td style="padding:6px 8px;' . $style . '">' . esc_html( $r[0] ) . '</td><td style="padding:6px 8px;text-align:right;white-space:nowrap;' . $style . '">' . esc_html( $r[1] ) . '</td></tr>';
		}
		$h .= '</table>';
		if ( $order['has_request_items'] ) {
			$h .= '<p style="font-size:13px;color:#666;">' . esc_html__( 'Some choices have price on request and are not included in the total.', 'restaurant-menu-manager' ) . '</p>';
		}
		return $h;
	}

	/**
	 * A stored draft as a cart.
	 *
	 * @param array $request CMM_Requests::by_token().
	 * @return array
	 */
	public static function from_request( $request ) {
		return $request['cart'];
	}
}
