<?php
/**
 * Data access layer: the tables and the shared helpers. Each kind of data is
 * in its own file in db/ (a trait used here).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/db/trait-cmm-db-categories.php';
require_once __DIR__ . '/db/trait-cmm-db-dishes.php';
require_once __DIR__ . '/db/trait-cmm-db-menus.php';
require_once __DIR__ . '/db/trait-cmm-db-history.php';

class CMM_DB {

	use CMM_DB_Categories;
	use CMM_DB_Dishes;
	use CMM_DB_Menus;
	use CMM_DB_History;

	/**
	 * Table name.
	 *
	 * @param string $name Short name.
	 */
	public static function t( $name ) {
		global $wpdb;
		return isset( self::$swap[ $name ] ) ? self::$swap[ $name ] : $wpdb->prefix . 'cmm_' . $name;
	}

	/**
	 * Tables used instead of the real ones: short name => table. Only while
	 * the preview of the appearance is made (its demo dishes, CMM_Preview).
	 *
	 * @var array
	 */
	public static $swap = array();

	/**
	 * All ids of a table.
	 *
	 * @param string $name Short table name.
	 * @return int[]
	 */
	public static function ids( $name ) {
		global $wpdb;
		return array_map( 'intval', (array) $wpdb->get_col( 'SELECT id FROM ' . self::t( $name ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * MySQL datetime "now" in site time.
	 */
	public static function now() {
		return current_time( 'mysql' );
	}
}
