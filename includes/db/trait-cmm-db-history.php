<?php
/**
 * Data access: the history of the prices.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_DB_History {

	/**
	 * Log a price change.
	 *
	 * @param int        $dish_id Dish.
	 * @param string     $field   price.
	 * @param float|null $old     Old.
	 * @param float|null $new     New.
	 * @param string     $source  Source.
	 * @param string     $note    Note.
	 */
	public static function log_price( $dish_id, $field, $old, $new, $source = 'manual', $note = '' ) {
		global $wpdb;
		$wpdb->insert(
			self::t( 'price_history' ),
			array(
				'dish_id'    => $dish_id,
				'field'      => $field,
				'old_value'  => $old,
				'new_value'  => $new,
				'source'     => sanitize_key( $source ),
				'user_id'    => get_current_user_id(),
				'note'       => mb_substr( (string) $note, 0, 250 ),
				'created_at' => self::now(),
			)
		);
	}

	/**
	 * Price history rows (the price; the children's prices of old are left out).
	 *
	 * @param int $dish_id Dish (0 = all).
	 * @param int $limit   Limit.
	 */
	public static function price_history( $dish_id = 0, $limit = 200 ) {
		global $wpdb;
		$t  = self::t( 'price_history' );
		$td = self::t( 'dishes' );
		if ( $dish_id ) {
			$sql = $wpdb->prepare( "SELECT h.*, d.name AS dish_name FROM $t h LEFT JOIN $td d ON d.id = h.dish_id WHERE h.dish_id = %d AND h.field = 'price' ORDER BY h.id DESC LIMIT %d", $dish_id, $limit ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$sql = $wpdb->prepare( "SELECT h.*, d.name AS dish_name FROM $t h LEFT JOIN $td d ON d.id = h.dish_id WHERE h.field = 'price' ORDER BY h.id DESC LIMIT %d", $limit ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$rows = (array) $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		foreach ( $rows as &$r ) {
			$u              = $r['user_id'] ? get_userdata( (int) $r['user_id'] ) : null;
			$r['user_name'] = $u ? $u->display_name : __( 'System', 'restaurant-menu-manager' );
		}
		return $rows;
	}

	/**
	 * Human label for a history source.
	 *
	 * @param string $source Source key.
	 */
	public static function source_label( $source ) {
		$labels = array(
			'manual'   => __( 'Manual change', 'restaurant-menu-manager' ),
			'bulk'     => __( 'Bulk change', 'restaurant-menu-manager' ),
			'schedule' => __( 'Scheduled change', 'restaurant-menu-manager' ),
			'import'   => __( 'Import', 'restaurant-menu-manager' ),
			'undo'     => __( 'Bulk change undone', 'restaurant-menu-manager' ),
		);
		return isset( $labels[ $source ] ) ? $labels[ $source ] : $source;
	}
}
