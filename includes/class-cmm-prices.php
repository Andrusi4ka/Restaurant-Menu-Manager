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
		return array(
			'none'  => __( 'No rounding', 'restaurant-menu-manager' ),
			'whole' => __( 'To the nearest whole krone', 'restaurant-menu-manager' ),
			'five'  => __( 'To the nearest 5 kr', 'restaurant-menu-manager' ),
			'ten'   => __( 'To the nearest 10 kr', 'restaurant-menu-manager' ),
			'nine'  => __( 'Ends in 9 (e.g. 249)', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * Dish ids for a scope.
	 *
	 * @param array $scope [type => all|category|menu|dishes, ids => []].
	 */
	public static function scope_dish_ids( $scope ) {
		$type = isset( $scope['type'] ) ? $scope['type'] : 'all';
		$ids  = cmm_parse_ids( isset( $scope['ids'] ) ? $scope['ids'] : array() );
		$all  = CMM_DB::dishes();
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
		return max( 0, (float) $new );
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
		foreach ( CMM_DB::dishes() as $d ) {
			if ( ! in_array( $d['id'], $ids, true ) || 'request' === $d['price_unit'] ) {
				continue;
			}
			$rows[] = array(
				'id'        => $d['id'],
				'name'      => $d['name'],
				'group'     => (bool) $d['price_group_id'],
				'old'       => $d['price'],
				'new'       => self::new_price( $d['price'], $mode, $value, $rounding ),
				'old_child' => $d['price_child'],
				// A fixed "set" price only applies to the adult price.
				'new_child' => ( $apply_child && 'set' !== $mode ) ? self::new_price( $d['price_child'], $mode, $value, $rounding ) : $d['price_child'],
			);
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
		$count = 0;
		foreach ( self::preview( $scope, $mode, $value, $rounding, $apply_child ) as $r ) {
			$data = array();
			if ( $r['new'] !== $r['old'] ) {
				$data['price'] = $r['new'];
			}
			if ( $apply_child && $r['new_child'] !== $r['old_child'] && null !== $r['new_child'] ) {
				$data['price_child'] = $r['new_child'];
			}
			if ( $data ) {
				CMM_DB::update_dish( $r['id'], $data, $source, $note );
				++$count;
			}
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
