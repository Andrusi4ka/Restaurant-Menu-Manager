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
	 * All blocked dates for a menu (menu specific + global holidays).
	 *
	 * @param array $menu Menu.
	 */
	public static function blocked_dates( $menu ) {
		$dates = $menu['settings']['blocked_dates'];
		if ( ! empty( $menu['settings']['use_holidays'] ) ) {
			$dates = array_merge( $dates, cmm_parse_date_list( cmm_setting( 'holidays' ) ) );
		}
		$dates = array_values( array_unique( $dates ) );
		sort( $dates );
		return $dates;
	}

	/**
	 * Available fulfilment options.
	 *
	 * @param array $menu Menu.
	 */
	public static function fulfilment_options( $menu ) {
		$opts = array();
		if ( ! empty( $menu['settings']['delivery_enabled'] ) ) {
			$opts['delivery'] = __( 'Levering', 'catering-menu-manager' );
		}
		if ( ! empty( $menu['settings']['pickup_enabled'] ) ) {
			$opts['pickup'] = __( 'Henting', 'catering-menu-manager' );
		}
		return $opts;
	}

	/**
	 * Earliest allowed event datetime.
	 *
	 * @param array $menu Menu.
	 */
	public static function earliest( $menu ) {
		$hours = (int) $menu['settings']['lead_hours'];
		return cmm_now()->modify( '+' . $hours . ' hours' );
	}

	/**
	 * Normalize the raw cart from the browser.
	 *
	 * @param mixed $cart Raw cart.
	 */
	public static function normalize_cart( $cart ) {
		$cart = is_array( $cart ) ? $cart : array();
		$out  = array(
			'guests'     => min( 100000, absint( isset( $cart['guests'] ) ? $cart['guests'] : 0 ) ),
			'children'   => min( 100000, absint( isset( $cart['children'] ) ? $cart['children'] : 0 ) ),
			'date'       => (string) cmm_parse_date( isset( $cart['date'] ) ? $cart['date'] : '' ),
			'time'       => cmm_parse_time( isset( $cart['time'] ) ? $cart['time'] : '' ),
			'fulfilment' => ( isset( $cart['fulfilment'] ) && in_array( $cart['fulfilment'], array( 'delivery', 'pickup' ), true ) ) ? $cart['fulfilment'] : '',
			'lines'      => array(),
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
		$date     = $cart['date'];

		if ( ! $menu['ordering'] ) {
			$errors[] = __( 'Bestilling er ikke aktivert for denne menyen.', 'catering-menu-manager' );
		}
		if ( 'published' !== $menu['status'] && ! cmm_can_manage() ) {
			$errors[] = __( 'Menyen er ikke publisert.', 'catering-menu-manager' );
		}

		$guests  = $cart['guests'];
		$kids    = $children ? $cart['children'] : 0;
		$persons = $guests + $kids;

		if ( $persons < 1 ) {
			$errors[] = __( 'Oppgi antall personer.', 'catering-menu-manager' );
		} elseif ( $menu['min_persons'] && $persons < $menu['min_persons'] ) {
			/* translators: %d: number of persons */
			$errors[] = sprintf( __( 'Minimum antall personer for denne menyen er %d.', 'catering-menu-manager' ), $menu['min_persons'] );
		}

		// Date & time rules.
		if ( ! $date ) {
			$errors[] = __( 'Velg ønsket dato.', 'catering-menu-manager' );
		} else {
			$weekday = (int) gmdate( 'N', strtotime( $date . ' 12:00:00 UTC' ) );
			$moment  = DateTimeImmutable::createFromFormat( 'Y-m-d H:i', $date . ' ' . ( $cart['time'] ? $cart['time'] : '23:59' ), wp_timezone() );
			if ( $date < $today ) {
				$errors[] = __( 'Den valgte datoen har passert.', 'catering-menu-manager' );
			} elseif ( $s['lead_hours'] && $moment && $moment < self::earliest( $menu ) ) {
				$errors[] = sprintf(
					/* translators: 1: hours, 2: date and time */
					__( 'Bestillingen må sendes minst %1$d timer før levering/henting. Tidligste tidspunkt er %2$s.', 'catering-menu-manager' ),
					$s['lead_hours'],
					wp_date( 'd.m.Y H:i', self::earliest( $menu )->getTimestamp() )
				);
			}
			if ( in_array( $weekday, $s['blocked_weekdays'], true ) ) {
				/* translators: %s: weekday name */
				$errors[] = sprintf( __( 'Vi tar dessverre ikke imot bestillinger på %s.', 'catering-menu-manager' ), self::weekday_name( $weekday ) );
			}
			if ( in_array( $date, self::blocked_dates( $menu ), true ) ) {
				/* translators: %s: date */
				$errors[] = sprintf( __( 'Vi har dessverre stengt %s. Velg en annen dato.', 'catering-menu-manager' ), self::format_date( $date ) );
			}
			if ( ! self::menu_in_season( $menu, $date ) ) {
				$errors[] = self::season_text( $menu );
			}
		}

		// Fulfilment.
		$options    = self::fulfilment_options( $menu );
		$fulfilment = $cart['fulfilment'];
		if ( 1 === count( $options ) ) {
			$fulfilment = key( $options );
		} elseif ( count( $options ) > 1 && ! isset( $options[ $fulfilment ] ) ) {
			$errors[]   = __( 'Velg levering eller henting.', 'catering-menu-manager' );
			$fulfilment = '';
		} elseif ( ! $options ) {
			$fulfilment = '';
		}

		if ( ! $cart['time'] ) {
			$errors[] = __( 'Velg ønsket klokkeslett.', 'catering-menu-manager' );
		} elseif ( $fulfilment ) {
			$slots = 'delivery' === $fulfilment ? $s['delivery_slots'] : $s['pickup_slots'];
			if ( $slots && ! in_array( $cart['time'], $slots, true ) ) {
				$errors[] = __( 'Velg et av de tilgjengelige tidspunktene.', 'catering-menu-manager' );
			}
		}

		// Lines.
		$catalogue = self::catalogue( $menu, $date ? $date : $today );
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
				$errors[] = __( 'En av rettene du har valgt er ikke lenger tilgjengelig. Fjern den og prøv igjen.', 'catering-menu-manager' );
				continue;
			}
			$d    = $catalogue[ $id ];
			$name = cmm_t( $d['name'], "dish_{$id}_name" );
			if ( $fixed && $d['in_menu'] ) {
				continue; // Included in the fixed menu price.
			}
			if ( ! $d['season_ok'] ) {
				/* translators: %s: dish name */
				$errors[] = sprintf( __( '«%s» er ikke tilgjengelig på valgt dato.', 'catering-menu-manager' ), $name );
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
					__( 'Minste antall for «%1$s» er %2$s %3$s.', 'catering-menu-manager' ),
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
			$errors[] = __( 'Du har ikke valgt noen retter ennå.', 'catering-menu-manager' );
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
				__( 'Minste bestillingsbeløp er %1$s. Du har valgt for %2$s.', 'catering-menu-manager' ),
				cmm_money( $s['min_order_amount'] ),
				cmm_money( $subtotal )
			);
		}

		$delivery_fee = 0.0;
		if ( 'delivery' === $fulfilment && $s['delivery_fee'] > 0 ) {
			$free         = $s['delivery_free_from'] > 0 && ( $subtotal - $discount ) >= $s['delivery_free_from'];
			$delivery_fee = $free ? 0.0 : (float) $s['delivery_fee'];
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
			'date'              => $date,
			'time'              => $cart['time'],
			'fulfilment'        => $fulfilment,
			'fulfilment_label'  => $fulfilment && isset( $options[ $fulfilment ] ) ? $options[ $fulfilment ] : '',
			'base'              => $base,
			'lines'             => $lines,
			'subtotal'          => $subtotal,
			'discount_percent'  => $pct,
			'discount'          => $discount,
			'delivery_fee'      => $delivery_fee,
			'total'             => round( $subtotal - $discount + $delivery_fee, 2 ),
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
	 * Weekday name (ISO 1-7).
	 *
	 * @param int $n Weekday.
	 */
	public static function weekday_name( $n ) {
		$names = self::weekday_names();
		return isset( $names[ $n ] ) ? $names[ $n ] : '';
	}

	/**
	 * Weekday names ISO 1-7.
	 */
	public static function weekday_names() {
		return array(
			1 => __( 'mandag', 'catering-menu-manager' ),
			2 => __( 'tirsdag', 'catering-menu-manager' ),
			3 => __( 'onsdag', 'catering-menu-manager' ),
			4 => __( 'torsdag', 'catering-menu-manager' ),
			5 => __( 'fredag', 'catering-menu-manager' ),
			6 => __( 'lørdag', 'catering-menu-manager' ),
			7 => __( 'søndag', 'catering-menu-manager' ),
		);
	}

	/**
	 * Season text for a menu.
	 *
	 * @param array $menu Menu.
	 */
	public static function season_text( $menu ) {
		if ( $menu['active_from'] && $menu['active_to'] ) {
			/* translators: 1: from date, 2: to date */
			return sprintf( __( 'Menyen er tilgjengelig fra %1$s til %2$s.', 'catering-menu-manager' ), self::format_date( $menu['active_from'] ), self::format_date( $menu['active_to'] ) );
		}
		if ( $menu['active_from'] ) {
			/* translators: %s: date */
			return sprintf( __( 'Menyen er tilgjengelig fra %s.', 'catering-menu-manager' ), self::format_date( $menu['active_from'] ) );
		}
		/* translators: %s: date */
		return sprintf( __( 'Menyen er tilgjengelig til og med %s.', 'catering-menu-manager' ), self::format_date( $menu['active_to'] ) );
	}

	/**
	 * Plain text order summary (for WPForms fields and plain e-mails).
	 *
	 * @param array $q Quote.
	 */
	public static function summary_text( $q ) {
		$out   = array();
		$out[] = sprintf( '%s: %s', __( 'Meny', 'catering-menu-manager' ), $q['menu_name'] );
		$out[] = sprintf( '%s: %s', __( 'Dato', 'catering-menu-manager' ), trim( self::format_date( $q['date'] ) . ' ' . $q['time'] ) );
		if ( $q['fulfilment_label'] ) {
			$out[] = sprintf( '%s: %s', __( 'Levering/henting', 'catering-menu-manager' ), $q['fulfilment_label'] );
		}
		$persons = (string) $q['guests'];
		if ( $q['children'] ) {
			/* translators: 1: adults, 2: children */
			$persons = sprintf( __( '%1$d voksne, %2$d barn', 'catering-menu-manager' ), $q['guests'], $q['children'] );
		}
		$out[] = sprintf( '%s: %s', __( 'Antall personer', 'catering-menu-manager' ), $persons );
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
			$out[] = __( 'Noen valg har pris på forespørsel og er ikke med i totalen.', 'catering-menu-manager' );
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
			$desc = $b['qty'] . ' × ' . ( null === $b['price'] ? __( 'pris på forespørsel', 'catering-menu-manager' ) : cmm_money( $b['price'] ) . ' ' . __( 'per person', 'catering-menu-manager' ) );
			if ( $b['child'] ) {
				$desc .= ', ' . $b['child'] . ' ' . __( 'barn', 'catering-menu-manager' ) . ' × ' . cmm_money( (float) $b['price_child'] );
			}
			$rows[] = array(
				'label'  => $b['name'] . ' (' . $desc . ')',
				'amount' => $b['on_request'] ? __( 'På forespørsel', 'catering-menu-manager' ) : cmm_money( $b['total'] ),
				'sub'    => array(),
			);
		}
		foreach ( $q['lines'] as $l ) {
			$qty = self::num( $l['qty'] ) . ' ' . $l['unit_qty'];
			if ( ! $l['on_request'] ) {
				$qty .= ' × ' . cmm_money( $l['price'] );
			}
			if ( $l['child'] ) {
				$qty .= ', ' . self::num( $l['child'] ) . ' ' . __( 'barn', 'catering-menu-manager' ) . ' × ' . cmm_money( (float) $l['price_child'] );
			}
			$sub = array();
			foreach ( $l['addons'] as $a ) {
				$sub[] = $a['name'] . ' (' . cmm_money( $a['amount'] ) . ')';
			}
			$rows[] = array(
				'label'  => $l['name'] . ' (' . $qty . ')',
				'amount' => $l['on_request'] ? __( 'På forespørsel', 'catering-menu-manager' ) : cmm_money( $l['total'] ),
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
		$rows = array( array( __( 'Sum', 'catering-menu-manager' ), cmm_money( $q['subtotal'] ) ) );
		if ( $q['discount'] > 0 ) {
			/* translators: %s: percent */
			$rows[] = array( sprintf( __( 'Rabatt (%s %%)', 'catering-menu-manager' ), self::num( $q['discount_percent'] ) ), '−' . cmm_money( $q['discount'] ) );
		}
		if ( 'delivery' === $q['fulfilment'] ) {
			$rows[] = array( __( 'Levering', 'catering-menu-manager' ), $q['delivery_fee'] > 0 ? cmm_money( $q['delivery_fee'] ) : __( 'Gratis', 'catering-menu-manager' ) );
		}
		$rows[] = array( __( 'Estimert totalpris', 'catering-menu-manager' ), cmm_money( $q['total'] ) );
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
			$persons = sprintf( __( '%1$d voksne, %2$d barn', 'catering-menu-manager' ), $q['guests'], $q['children'] );
		}
		$meta = array(
			__( 'Meny', 'catering-menu-manager' )            => $q['menu_name'],
			__( 'Dato', 'catering-menu-manager' )            => trim( self::format_date( $q['date'] ) . ' ' . $q['time'] ),
			__( 'Levering/henting', 'catering-menu-manager' ) => $q['fulfilment_label'],
			__( 'Antall personer', 'catering-menu-manager' ) => $persons,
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
			$h .= '<p style="font-size:13px;color:#666;">' . esc_html__( 'Noen valg har pris på forespørsel og er ikke med i totalen.', 'catering-menu-manager' ) . '</p>';
		}
		return $h;
	}

	/**
	 * Rules sent to the browser (for helpful UI only – the server re-checks everything).
	 *
	 * @param array $menu Menu.
	 */
	public static function client_rules( $menu ) {
		$s        = $menu['settings'];
		$earliest = self::earliest( $menu );
		return array(
			'minDate'        => max( cmm_now()->format( 'Y-m-d' ), $earliest->format( 'Y-m-d' ), $menu['active_from'] ? $menu['active_from'] : '' ),
			'maxDate'        => $menu['active_to'],
			'earliest'       => $earliest->format( 'Y-m-d H:i' ),
			'leadHours'      => (int) $s['lead_hours'],
			'blockedDays'    => $s['blocked_weekdays'],
			'blockedDates'   => self::blocked_dates( $menu ),
			'fulfilment'     => self::fulfilment_options( $menu ),
			'deliverySlots'  => $s['delivery_slots'],
			'pickupSlots'    => $s['pickup_slots'],
			'deliveryFee'    => (float) $s['delivery_fee'],
			'freeFrom'       => (float) $s['delivery_free_from'],
			'discounts'      => $s['discounts'],
			'minOrder'       => (float) $s['min_order_amount'],
			'minPersons'     => (int) $menu['min_persons'],
			'children'       => (int) $s['children_enabled'],
			'fixed'          => 'fixed' === $menu['menu_type'],
			'fixedPrice'     => $menu['fixed_price'],
			'fixedChild'     => null !== $menu['fixed_price_child'] ? $menu['fixed_price_child'] : $menu['fixed_price'],
			'upsell'         => (int) $s['upsell'],
		);
	}
}
