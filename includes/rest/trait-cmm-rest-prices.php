<?php
/**
 * REST: the Prices page – its data, the change shown before it is made, all
 * prices at once, undo.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_REST_Prices {

	/**
	 * The dishes with their prices (Prices → All prices), the last change
	 * that can be undone.
	 *
	 * @return array
	 */
	public static function prices_data_array() {
		$units  = cmm_units();
		$dishes = array();
		foreach ( CMM_DB::dishes() as $d ) {
			$dishes[] = array(
				'id'          => $d['id'],
				'name'        => $d['name'],
				'category_id' => $d['category_id'],
				'price'       => $d['price'],
				'unit'        => isset( $units[ $d['price_unit'] ]['label'] ) ? $units[ $d['price_unit'] ]['label'] : '',
				'request'     => 'request' === $d['price_unit'],
			);
		}
		$last = CMM_Prices::last_change();
		return array(
			'dishes' => $dishes,
			'last'   => $last ? array(
				'label' => $last['label'],
				'when'  => wp_date( 'd.m.Y H:i', (int) $last['at'] ),
				'count' => count( $last['items'] ),
			) : null,
		);
	}

	/**
	 * GET /prices/data.
	 */
	public static function prices_data() {
		return rest_ensure_response( self::prices_data_array() );
	}

	/**
	 * POST /prices/preview: the prices before and after (no excluded dishes
	 * left out: the page ticks them off itself).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function prices_preview( WP_REST_Request $req ) {
		$p = self::params( $req );
		unset( $p['exclude'] );
		$c = CMM_Prices::from_params( $p );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		return rest_ensure_response(
			array(
				'rows'  => CMM_Prices::preview( $c['scope'], $c['mode'], $c['value'], $c['rounding'] ),
				'label' => CMM_Prices::scope_label( $c['scope'] ) . ' · ' . CMM_Prices::describe( $c ) . ' · ' . CMM_Prices::roundings()[ $c['rounding'] ],
			)
		);
	}

	/**
	 * POST /prices/apply: the change made now (a bulk change is never planned).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function prices_apply( WP_REST_Request $req ) {
		$c = CMM_Prices::from_params( self::params( $req ) );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$n = CMM_Prices::apply( $c['scope'], $c['mode'], $c['value'], $c['rounding'] );
		/* translators: %d: number of changed prices. */
		return rest_ensure_response( array_merge( self::prices_data_array(), array( 'message' => $n ? sprintf( _n( '%d price changed.', '%d prices changed.', $n, 'restaurant-menu-manager' ), $n ) : __( 'No price changed.', 'restaurant-menu-manager' ) ) ) );
	}

	/**
	 * POST /prices/save: prices typed in Prices → All prices.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function prices_save( WP_REST_Request $req ) {
		$p = self::params( $req );
		$n = 0;
		foreach ( isset( $p['items'] ) && is_array( $p['items'] ) ? $p['items'] : array() as $it ) {
			$id = isset( $it['id'] ) ? absint( $it['id'] ) : 0;
			if ( ! $id || ! CMM_DB::dish( $id ) ) {
				continue;
			}
			$data = array();
			if ( array_key_exists( 'price', $it ) ) {
				$data['price'] = cmm_parse_decimal( $it['price'] );
			}
			if ( $data ) {
				CMM_DB::update_dish( $id, $data );
				++$n;
			}
		}
		/* translators: %d: number of dishes. */
		return rest_ensure_response( array_merge( self::prices_data_array(), array( 'message' => sprintf( _n( 'Saved: %d dish.', 'Saved: %d dishes.', $n, 'restaurant-menu-manager' ), $n ) ) ) );
	}

	/**
	 * POST /prices/undo: the last bulk change undone.
	 */
	public static function prices_undo() {
		$r = CMM_Prices::undo_last();
		if ( null === $r ) {
			return new WP_Error( 'cmm_invalid', __( 'There is no change to undo.', 'restaurant-menu-manager' ), array( 'status' => 400 ) );
		}
		/* translators: 1: prices put back, 2: prices left (changed again since). */
		$msg = $r[1] ? sprintf( __( '%1$d prices put back; %2$d were changed again since and stay as they are.', 'restaurant-menu-manager' ), $r[0], $r[1] ) : sprintf( _n( '%d price put back.', '%d prices put back.', $r[0], 'restaurant-menu-manager' ), $r[0] );
		return rest_ensure_response( array_merge( self::prices_data_array(), array( 'message' => $msg ) ) );
	}
}
