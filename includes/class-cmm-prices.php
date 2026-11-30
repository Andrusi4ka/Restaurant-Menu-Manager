<?php
/**
 * Bulk and scheduled price changes.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Prices {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'cmm_cron_tick', array( __CLASS__, 'run_due' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_run_due' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_run_due' ) );
	}

	/**
	 * Run due changes at most once per minute even when WP-Cron is unreliable.
	 */
	public static function maybe_run_due() {
		if ( get_transient( 'cmm_due_check' ) ) {
			return;
		}
		set_transient( 'cmm_due_check', 1, MINUTE_IN_SECONDS );
		self::run_due();
	}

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
	 * change”), or null: [ at, user, note, label, items: [ [kind, id, field, old, new] ] ].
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
		$groups   = CMM_DB::price_groups();
		$note     = __( 'Undone', 'restaurant-menu-manager' ) . ( $last['note'] ? ': ' . $last['note'] : '' );
		foreach ( $last['items'] as $it ) {
			list( $kind, $id, $field, $old, $new ) = $it;
			if ( 'group' === $kind ) {
				$now = isset( $groups[ $id ] ) ? $groups[ $id ][ $field ] : false;
			} else {
				$d   = CMM_DB::dish( $id );
				$now = $d ? $d[ $field ] : false;
			}
			$same = false !== $now && ( ( null === $now && null === $new ) || ( null !== $now && null !== $new && abs( (float) $now - (float) $new ) < 0.001 ) );
			if ( ! $same ) {
				++$skipped; // Changed again since (or gone): left as it is now.
				continue;
			}
			if ( 'group' === $kind ) {
				CMM_DB::save_price_group( array_merge( $groups[ $id ], array( $field => $old ) ), $id );
				$groups[ $id ][ $field ] = $old;
			} else {
				CMM_DB::update_dish( $id, array( $field => $old ), 'undo', $note );
			}
			++$restored;
		}
		delete_option( 'cmm_last_bulk' );
		return array( $restored, $skipped );
	}

	/**
	 * A change from the Prices page (REST): which dishes, how much, rounding,
	 * child prices, the price groups. Made right away.
	 *
	 * @param array $p Parameters.
	 * @return array|WP_Error [ scope, mode, value, rounding, apply_child ].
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
				$own[ absint( $id ) ] = array_intersect_key( array_map( 'strval', array_filter( $o, 'is_scalar' ) ), array_flip( array( 'price', 'price_child' ) ) );
			}
		}
		$all   = empty( $p['pick'] );
		$scope = array(
			'type'      => 'pick',
			'cats'      => $all ? array() : cmm_parse_ids( isset( $p['cats'] ) ? (array) $p['cats'] : array() ),
			'menus'     => $all ? array() : cmm_parse_ids( isset( $p['menus'] ) ? (array) $p['menus'] : array() ),
			'exclude'   => cmm_parse_ids( isset( $p['exclude'] ) ? (array) $p['exclude'] : array() ),
			'overrides' => $own,
			'groups'    => ! empty( $p['groups'] ) && cmm_feature( 'price_groups' ) ? 1 : 0,
		);
		return array(
			'scope'       => $scope,
			'mode'        => $mode,
			'value'       => $value,
			'rounding'    => isset( $p['rounding'] ) && array_key_exists( $p['rounding'], self::roundings() ) ? $p['rounding'] : 'none',
			'apply_child' => ! empty( $p['apply_child'] ) && cmm_feature( 'price_child' ),
		);
	}

	/**
	 * Dish ids for a scope.
	 *
	 * @param array $scope [type => all|category|menu|dishes, ids => []], or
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
			case 'dishes':
				return $ids;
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
		if ( 'dishes' === $type ) {
			foreach ( $ids as $id ) {
				$d       = CMM_DB::dish( $id );
				$names[] = $d ? $d['name'] : '#' . $id;
			}
			return __( 'Dishes', 'restaurant-menu-manager' ) . ': ' . implode( ', ', $names );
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
	 * @param array  $scope       Scope.
	 * @param string $mode        Mode.
	 * @param float  $value       Value.
	 * @param string $rounding    Rounding.
	 * @param bool   $apply_child Also change child prices.
	 */
	public static function preview( $scope, $mode, $value, $rounding, $apply_child = true ) {
		$rows = array();
		$ids  = self::scope_dish_ids( $scope );
		// Child prices turned off (Settings → General → Dish features): they stay as they are.
		$apply_child = $apply_child && cmm_feature( 'price_child' );
		// Prices typed by hand in the preview: [ dish id => [ price, price_child ] ].
		$own    = isset( $scope['overrides'] ) && is_array( $scope['overrides'] ) ? $scope['overrides'] : array();
		$typed  = static function ( $id, $field ) use ( $own ) {
			if ( ! isset( $own[ $id ][ $field ] ) || '' === (string) $own[ $id ][ $field ] ) {
				return null;
			}
			$v = cmm_parse_decimal( $own[ $id ][ $field ] );
			return null === $v ? null : max( 0, round( $v, 2 ) );
		};
		$groups = cmm_feature( 'price_groups' ) ? CMM_DB::price_groups() : array();
		$used   = array();
		$cats   = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = $c['name'];
		}
		foreach ( CMM_DB::dishes() as $d ) {
			if ( ! in_array( $d['id'], $ids, true ) || 'request' === $d['price_unit'] ) {
				continue;
			}
			$gid = isset( $groups[ $d['price_group_id'] ] ) ? (int) $d['price_group_id'] : 0;
			if ( $gid ) {
				$used[ $gid ] = true;
			}
			$new       = self::new_price( $d['price'], $mode, $value, $rounding );
			// A fixed "set" price only applies to the adult price.
			$new_child = ( $apply_child && 'set' !== $mode ) ? self::new_price( $d['price_child'], $mode, $value, $rounding ) : $d['price_child'];
			$t_price   = $typed( $d['id'], 'price' );
			$t_child   = $apply_child ? $typed( $d['id'], 'price_child' ) : null;
			$rows[]    = array(
				'kind'      => 'dish',
				'id'        => $d['id'],
				'name'      => $d['name'],
				'category'  => isset( $cats[ $d['category_id'] ] ) ? $cats[ $d['category_id'] ] : '',
				'group'     => $gid ? $groups[ $gid ]['name'] : '',
				'old'       => $d['price'],
				'new'       => null === $t_price ? $new : $t_price,
				'old_child' => $d['price_child'],
				'new_child' => null === $t_child ? $new_child : $t_child,
				'typed'     => null !== $t_price || null !== $t_child,
			);
		}
		// The price groups of these dishes, when asked (their dishes take the group's price).
		if ( ! empty( $scope['groups'] ) ) {
			foreach ( array_keys( $used ) as $gid ) {
				$g      = $groups[ $gid ];
				$rows[] = array(
					'kind'      => 'group',
					'id'        => $gid,
					'name'      => $g['name'],
					'category'  => __( 'Price group', 'restaurant-menu-manager' ),
					'group'     => '',
					'old'       => $g['price'],
					'new'       => self::new_price( $g['price'], $mode, $value, $rounding ),
					'old_child' => $g['price_child'],
					'new_child' => ( $apply_child && 'set' !== $mode ) ? self::new_price( $g['price_child'], $mode, $value, $rounding ) : $g['price_child'],
					'typed'     => false,
				);
			}
		}
		return $rows;
	}

	/**
	 * Apply a change now.
	 *
	 * @param array  $scope       Scope.
	 * @param string $mode        Mode.
	 * @param float  $value       Value.
	 * @param string $rounding    Rounding.
	 * @param bool   $apply_child Child prices.
	 * @param string $source      History source.
	 * @param string $note        Note.
	 * @return int Changed dishes.
	 */
	public static function apply( $scope, $mode, $value, $rounding, $apply_child, $source = 'bulk', $note = '' ) {
		$count       = 0;
		$items       = array(); // For “Undo the last change”.
		$apply_child = $apply_child && cmm_feature( 'price_child' );
		$groups      = CMM_DB::price_groups();
		$same        = static function ( $a, $b ) {
			return ( null === $a && null === $b ) || ( null !== $a && null !== $b && abs( (float) $a - (float) $b ) < 0.001 );
		};
		foreach ( self::preview( $scope, $mode, $value, $rounding, $apply_child ) as $r ) {
			$data = array();
			if ( null !== $r['new'] && ! $same( $r['new'], $r['old'] ) ) {
				$data['price'] = $r['new'];
			}
			if ( $apply_child && null !== $r['new_child'] && ! $same( $r['new_child'], $r['old_child'] ) ) {
				$data['price_child'] = $r['new_child'];
			}
			if ( ! $data ) {
				continue;
			}
			foreach ( $data as $field => $new ) {
				$items[] = array( $r['kind'], (int) $r['id'], $field, 'price' === $field ? $r['old'] : $r['old_child'], $new );
			}
			if ( 'group' === $r['kind'] ) {
				if ( isset( $groups[ $r['id'] ] ) ) {
					CMM_DB::save_price_group( array_merge( $groups[ $r['id'] ], $data ), $r['id'] );
				}
			} else {
				CMM_DB::update_dish( $r['id'], $data, $source, $note );
			}
			++$count;
		}
		if ( $items ) {
			update_option(
				'cmm_last_bulk',
				array(
					'at'    => time(),
					'user'  => get_current_user_id(),
					'note'  => (string) $note,
					'label' => self::scope_label( $scope ) . ' · ' . self::describe( array( 'mode' => $mode, 'value' => $value ) ),
					'items' => $items,
				),
				false
			);
		}
		return $count;
	}

	/**
	 * Schedule a change.
	 *
	 * @param array  $scope       Scope.
	 * @param string $mode        Mode.
	 * @param float  $value       Value.
	 * @param string $rounding    Rounding.
	 * @param bool   $apply_child Child.
	 * @param string $run_local   'Y-m-d H:i' in site time.
	 * @param string $note        Note.
	 */
	public static function schedule( $scope, $mode, $value, $rounding, $apply_child, $run_local, $note = '' ) {
		global $wpdb;
		$wpdb->insert(
			CMM_DB::t( 'price_schedule' ),
			array(
				'scope'       => wp_json_encode( $scope ),
				'mode'        => in_array( $mode, array( 'percent', 'amount', 'set' ), true ) ? $mode : 'percent',
				'value'       => (float) $value,
				'rounding'    => array_key_exists( $rounding, self::roundings() ) ? $rounding : 'none',
				'apply_child' => $apply_child ? 1 : 0,
				'run_at'      => get_gmt_from_date( $run_local . ':00' ),
				'status'      => 'pending',
				'note'        => mb_substr( sanitize_text_field( $note ), 0, 250 ),
				'created_by'  => get_current_user_id(),
				'created_at'  => CMM_DB::now(),
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * Run all due scheduled changes.
	 */
	public static function run_due() {
		global $wpdb;
		// Planned prices turned off (Settings → General → Features): they wait; on again, the due ones run.
		if ( ! cmm_feature( 'price_schedule' ) ) {
			return;
		}
		$t    = CMM_DB::t( 'price_schedule' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status = 'pending' AND run_at <= %s ORDER BY run_at ASC", current_time( 'mysql', true ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( (array) $rows as $r ) {
			// Claim the row first so parallel requests never apply it twice.
			$claimed = $wpdb->update( $t, array( 'status' => 'running' ), array( 'id' => $r['id'], 'status' => 'pending' ) );
			if ( ! $claimed ) {
				continue;
			}
			$scope = json_decode( $r['scope'], true );
			$note  = $r['note'] ? $r['note'] : __( 'Scheduled price change', 'restaurant-menu-manager' );
			// Run as the user who planned it, so the price history shows who changed the price.
			$prev = get_current_user_id();
			if ( $r['created_by'] ) {
				wp_set_current_user( (int) $r['created_by'] );
			}
			$count = self::apply( is_array( $scope ) ? $scope : array(), $r['mode'], (float) $r['value'], $r['rounding'], (bool) $r['apply_child'], 'schedule', $note );
			wp_set_current_user( $prev );
			$wpdb->update(
				$t,
				array(
					'status'   => 'done',
					'affected' => $count,
					'done_at'  => CMM_DB::now(),
				),
				array( 'id' => $r['id'] )
			);
		}
	}

	/**
	 * Scheduled changes list.
	 *
	 * @param string $status Status or '' for all.
	 * @param int    $limit  Limit.
	 */
	public static function scheduled( $status = 'pending', $limit = 50 ) {
		global $wpdb;
		$t = CMM_DB::t( 'price_schedule' );
		if ( $status ) {
			return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE status = %s ORDER BY run_at ASC LIMIT %d", $status, $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t ORDER BY id DESC LIMIT %d", $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Cancel a pending change.
	 *
	 * @param int $id Id.
	 */
	public static function cancel( $id ) {
		global $wpdb;
		return (bool) $wpdb->update( CMM_DB::t( 'price_schedule' ), array( 'status' => 'cancelled' ), array( 'id' => $id, 'status' => 'pending' ) );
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
