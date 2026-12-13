<?php
/**
 * Bulk price changes (Prices → Change prices), and undoing the last one.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Prices {

	/**
	 * Rounding options.
	 */
	public static function roundings() {
		// In the currency of the settings (kr, ₴, € …), whole numbers.
		$m = static function ( $n ) {
			$s = cmm_settings();
			return 'before' === $s['currency_position'] ? $s['currency'] . "\u{00A0}" . $n : $n . "\u{00A0}" . $s['currency'];
		};
		return array(
			'none'  => __( 'No rounding', 'restaurant-menu-manager' ),
			/* translators: %s: 1 in the currency, e.g. "1 kr". */
			'whole' => sprintf( __( 'To whole numbers (%s)', 'restaurant-menu-manager' ), $m( 1 ) ),
			/* translators: %s: an amount in the currency, e.g. "5 kr". */
			'five'  => sprintf( __( 'To the nearest %s', 'restaurant-menu-manager' ), $m( 5 ) ),
			/* translators: %s: an amount in the currency, e.g. "10 kr". */
			'ten'   => sprintf( __( 'To the nearest %s', 'restaurant-menu-manager' ), $m( 10 ) ),
			'nine'  => __( 'Ends in 9 (e.g. 249)', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * How long the last bulk change can be undone.
	 */
	const UNDO_DAYS = 7;

	/**
	 * The last bulk change that can still be undone (Prices → “Undo the last
	 * change”), or null: [ at, user, label, items: [ ['dish', id, 'price', old, new] ] ].
	 *
	 * @return array|null
	 */
	public static function last_change() {
		$last = get_option( 'cmm_last_bulk' );
		if ( ! is_array( $last ) || empty( $last['items'] ) || (int) $last['at'] < time() - self::UNDO_DAYS * DAY_IN_SECONDS ) {
			return null;
		}
		return $last;
	}

	/**
	 * Undo the last bulk change: each price goes back to what it was – only
	 * where it has not been changed again since.
	 *
	 * @return array|null [ restored, skipped ], or null (nothing to undo).
	 */
	public static function undo_last() {
		$last = self::last_change();
		if ( ! $last ) {
			return null;
		}
		$restored = 0;
		$skipped  = 0;
		foreach ( $last['items'] as $it ) {
			list( $kind, $id, $field, $old, $new ) = $it;
			$d    = 'dish' === $kind ? CMM_DB::dish( $id ) : null; // A price group of before 1.0.4: gone.
			$now  = $d ? $d[ $field ] : false;
			$same = false !== $now && ( ( null === $now && null === $new ) || ( null !== $now && null !== $new && abs( (float) $now - (float) $new ) < 0.001 ) );
			if ( ! $same ) {
				++$skipped; // Changed again since (or gone): left as it is now.
				continue;
			}
			CMM_DB::update_dish( $id, array( $field => $old ) );
			++$restored;
		}
		delete_option( 'cmm_last_bulk' );
		return array( $restored, $skipped );
	}

	/**
	 * A change from the Prices page (REST): which dishes, how much, rounding.
	 * Made right away.
	 *
	 * @param array $p Parameters.
	 * @return array|WP_Error [ scope, mode, value, rounding ].
	 */
	public static function from_params( $p ) {
		$value = cmm_parse_decimal( isset( $p['value'] ) ? $p['value'] : '' );
		if ( null === $value ) {
			return new WP_Error( 'cmm_invalid', __( 'Enter how much.', 'restaurant-menu-manager' ), array( 'status' => 400 ) );
		}
		$direction = isset( $p['direction'] ) ? (string) $p['direction'] : 'up';
		$unit      = isset( $p['unit'] ) && 'amount' === $p['unit'] ? 'amount' : 'percent';
		if ( 'set' === $direction ) {
			$mode = 'set';
		} else {
			$mode  = $unit;
			$value = 'down' === $direction ? -abs( $value ) : abs( $value );
		}
		$own = array();
		foreach ( isset( $p['overrides'] ) && is_array( $p['overrides'] ) ? $p['overrides'] : array() as $id => $o ) {
			if ( absint( $id ) && is_array( $o ) ) {
				$own[ absint( $id ) ] = array_intersect_key( array_map( 'strval', array_filter( $o, 'is_scalar' ) ), array_flip( array( 'price' ) ) );
			}
		}
		$all   = empty( $p['pick'] );
		$scope = array(
			'type'      => 'pick',
			'cats'      => $all ? array() : cmm_parse_ids( isset( $p['cats'] ) ? (array) $p['cats'] : array() ),
			'menus'     => $all ? array() : cmm_parse_ids( isset( $p['menus'] ) ? (array) $p['menus'] : array() ),
			'exclude'   => cmm_parse_ids( isset( $p['exclude'] ) ? (array) $p['exclude'] : array() ),
			'overrides' => $own,
		);
		return array(
			'scope'    => $scope,
			'mode'     => $mode,
			'value'    => $value,
			'rounding' => isset( $p['rounding'] ) && array_key_exists( $p['rounding'], self::roundings() ) ? $p['rounding'] : 'none',
		);
	}

	/**
	 * Dish ids for a scope.
	 *
	 * @param array $scope [type => all|category|menu, ids => []], or
	 *                     [type => pick, cats => [], menus => [], exclude => []]:
	 *                     the dishes of these categories (with their
	 *                     sub-categories) and menus (none: all dishes), less the excluded.
	 */
	public static function scope_dish_ids( $scope ) {
		$type = isset( $scope['type'] ) ? $scope['type'] : 'all';
		$ids  = cmm_parse_ids( isset( $scope['ids'] ) ? $scope['ids'] : array() );
		$all  = CMM_DB::dishes();
		if ( 'pick' === $type ) {
			$cats  = cmm_parse_ids( isset( $scope['cats'] ) ? $scope['cats'] : array() );
			$menus = cmm_parse_ids( isset( $scope['menus'] ) ? $scope['menus'] : array() );
			$out   = $cats || $menus ? array() : array_values( wp_list_pluck( $all, 'id' ) );
			if ( $cats ) {
				$out = array_merge( $out, self::scope_dish_ids( array( 'type' => 'category', 'ids' => $cats ) ) );
			}
			if ( $menus ) {
				$out = array_merge( $out, self::scope_dish_ids( array( 'type' => 'menu', 'ids' => $menus ) ) );
			}
			return array_values( array_diff( array_unique( $out ), cmm_parse_ids( isset( $scope['exclude'] ) ? $scope['exclude'] : array() ) ) );
		}
		switch ( $type ) {
			case 'category':
				$cats = $ids;
				foreach ( CMM_DB::categories() as $c ) {
					if ( in_array( $c['parent_id'], $ids, true ) ) {
						$cats[] = $c['id'];
					}
				}
				return array_values( wp_list_pluck( array_filter( $all, static function ( $d ) use ( $cats ) {
					return in_array( $d['category_id'], $cats, true );
				} ), 'id' ) );
			case 'menu':
				$out = array();
				foreach ( $ids as $menu_id ) {
					$out = array_merge( $out, array_keys( CMM_DB::menu_items( $menu_id ) ) );
				}
				return array_values( array_unique( $out ) );
			default:
				return array_values( wp_list_pluck( $all, 'id' ) );
		}
	}

	/**
	 * Human label for a scope.
	 *
	 * @param array $scope Scope.
	 */
	public static function scope_label( $scope ) {
		$type = isset( $scope['type'] ) ? $scope['type'] : 'all';
		$ids  = cmm_parse_ids( isset( $scope['ids'] ) ? $scope['ids'] : array() );
		$names = array();
		if ( 'pick' === $type ) {
			$parts = array();
			foreach ( cmm_parse_ids( isset( $scope['cats'] ) ? $scope['cats'] : array() ) as $id ) {
				$c       = CMM_DB::category( $id );
				$names[] = $c ? $c['name'] : '#' . $id;
			}
			if ( $names ) {
				$parts[] = __( 'Categories', 'restaurant-menu-manager' ) . ': ' . implode( ', ', $names );
			}
			$names = array();
			foreach ( cmm_parse_ids( isset( $scope['menus'] ) ? $scope['menus'] : array() ) as $id ) {
				$m       = CMM_DB::menu( $id );
				$names[] = $m ? $m['name'] : '#' . $id;
			}
			if ( $names ) {
				$parts[] = __( 'Menus', 'restaurant-menu-manager' ) . ': ' . implode( ', ', $names );
			}
			$label = $parts ? implode( ' · ', $parts ) : __( 'All dishes', 'restaurant-menu-manager' );
			$ex    = count( cmm_parse_ids( isset( $scope['exclude'] ) ? $scope['exclude'] : array() ) );
			/* translators: %d: number of dishes left out. */
			return $ex ? $label . ' · ' . sprintf( _n( 'except %d dish', 'except %d dishes', $ex, 'restaurant-menu-manager' ), $ex ) : $label;
		}
		if ( 'category' === $type ) {
			foreach ( $ids as $id ) {
				$c       = CMM_DB::category( $id );
				$names[] = $c ? $c['name'] : '#' . $id;
			}
			return __( 'Category', 'restaurant-menu-manager' ) . ': ' . implode( ', ', $names );
		}
		if ( 'menu' === $type ) {
			foreach ( $ids as $id ) {
				$m       = CMM_DB::menu( $id );
				$names[] = $m ? $m['name'] : '#' . $id;
			}
			return __( 'Menu', 'restaurant-menu-manager' ) . ': ' . implode( ', ', $names );
		}
		return __( 'All dishes', 'restaurant-menu-manager' );
	}

	/**
	 * Calculate a new price.
	 *
	 * @param float|null $old      Old price.
	 * @param string     $mode     percent|amount|set.
	 * @param float      $value    Value (can be negative).
	 * @param string     $rounding Rounding key.
	 */
	public static function new_price( $old, $mode, $value, $rounding ) {
		if ( null === $old && 'set' !== $mode ) {
			return null;
		}
		switch ( $mode ) {
			case 'set':
				$new = (float) $value;
				break;
			case 'amount':
				$new = (float) $old + (float) $value;
				break;
			default:
				$new = (float) $old * ( 1 + (float) $value / 100 );
		}
		switch ( $rounding ) {
			case 'whole':
				$new = round( $new );
				break;
			case 'five':
				$new = round( $new / 5 ) * 5;
				break;
			case 'ten':
				$new = round( $new / 10 ) * 10;
				break;
			case 'nine':
				$new = max( 9, round( ( $new + 1 ) / 10 ) * 10 - 1 );
				break;
			default:
				$new = round( $new, 2 );
		}
		return max( 0.0, (float) $new );
	}

	/**
	 * Preview a change.
	 *
	 * @param array  $scope    Scope.
	 * @param string $mode     Mode.
	 * @param float  $value    Value.
	 * @param string $rounding Rounding.
	 */
	public static function preview( $scope, $mode, $value, $rounding ) {
		$rows = array();
		$ids  = self::scope_dish_ids( $scope );
		// Prices typed by hand in the preview: [ dish id => [ price ] ].
		$own    = isset( $scope['overrides'] ) && is_array( $scope['overrides'] ) ? $scope['overrides'] : array();
		$typed  = static function ( $id, $field ) use ( $own ) {
			if ( ! isset( $own[ $id ][ $field ] ) || '' === (string) $own[ $id ][ $field ] ) {
				return null;
			}
			$v = cmm_parse_decimal( $own[ $id ][ $field ] );
			return null === $v ? null : max( 0, round( $v, 2 ) );
		};
		$cats   = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = $c['name'];
		}
		foreach ( CMM_DB::dishes() as $d ) {
			if ( ! in_array( $d['id'], $ids, true ) || 'request' === $d['price_unit'] ) {
				continue;
			}
			$new     = self::new_price( $d['price'], $mode, $value, $rounding );
			$t_price = $typed( $d['id'], 'price' );
			$rows[]  = array(
				'id'       => $d['id'],
				'name'     => $d['name'],
				'category' => isset( $cats[ $d['category_id'] ] ) ? $cats[ $d['category_id'] ] : '',
				'old'      => $d['price'],
				'new'      => null === $t_price ? $new : $t_price,
				'typed'    => null !== $t_price,
			);
		}
		return $rows;
	}

	/**
	 * Apply a change now.
	 *
	 * @param array  $scope    Scope.
	 * @param string $mode     Mode.
	 * @param float  $value    Value.
	 * @param string $rounding Rounding.
	 * @return int Changed dishes.
	 */
	public static function apply( $scope, $mode, $value, $rounding ) {
		$count = 0;
		$items = array(); // For “Undo the last change”.
		$same  = static function ( $a, $b ) {
			return ( null === $a && null === $b ) || ( null !== $a && null !== $b && abs( (float) $a - (float) $b ) < 0.001 );
		};
		foreach ( self::preview( $scope, $mode, $value, $rounding ) as $r ) {
			$data = array();
			if ( null !== $r['new'] && ! $same( $r['new'], $r['old'] ) ) {
				$data['price'] = $r['new'];
			}
			if ( ! $data ) {
				continue;
			}
			foreach ( $data as $field => $new ) {
				$items[] = array( 'dish', (int) $r['id'], $field, $r['old'], $new );
			}
			CMM_DB::update_dish( $r['id'], $data );
			++$count;
		}
		if ( $items ) {
			update_option(
				'cmm_last_bulk',
				array(
					'at'    => time(),
					'user'  => get_current_user_id(),
					'label' => self::scope_label( $scope ) . ' · ' . self::describe( array( 'mode' => $mode, 'value' => $value ) ),
					'items' => $items,
				),
				false
			);
		}
		return $count;
	}

	/**
	 * Describe a change, e.g. "+10 %" or "Ny pris 249 kr".
	 *
	 * @param array $r Row with mode/value.
	 */
	public static function describe( $r ) {
		$v = (float) $r['value'];
		if ( 'set' === $r['mode'] ) {
			/* translators: %s: price */
			return sprintf( __( 'New price: %s', 'restaurant-menu-manager' ), cmm_money( $v ) );
		}
		$sign = $v >= 0 ? '+' : '−';
		if ( 'amount' === $r['mode'] ) {
			return $sign . cmm_money( abs( $v ) );
		}
		return $sign . CMM_Quote::num( abs( $v ) ) . ' %';
	}
}
