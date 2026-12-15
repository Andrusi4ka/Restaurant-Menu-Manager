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

class CMM_DB {

	use CMM_DB_Categories;
	use CMM_DB_Dishes;
	use CMM_DB_Menus;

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
	 * Rows read in this request: query => rows (see rows()).
	 *
	 * @var array
	 */
	private static $memo = array();

	/**
	 * The rows of a SELECT, read once per request: a page with many parts asks
	 * for the same categories, dishes and menus again and again. Forgotten as
	 * soon as anything else goes to the database (forget()).
	 *
	 * @param string $sql SELECT, prepared.
	 * @param bool   $one Only the first row (get_row()).
	 * @return array|null
	 */
	public static function rows( $sql, $one = false ) {
		global $wpdb;
		// Added again after the hooks were put back (as the tests do): what was read before is not trusted.
		if ( false === has_filter( 'query', array( __CLASS__, 'forget' ) ) ) {
			self::$memo = array();
			add_filter( 'query', array( __CLASS__, 'forget' ) );
		}
		$key = ( $one ? '1:' : '*:' ) . $sql;
		if ( ! array_key_exists( $key, self::$memo ) ) {
			self::$memo[ $key ] = $one ? $wpdb->get_row( $sql, ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared by the caller.
		}
		return self::$memo[ $key ];
	}

	/**
	 * Filter "query": anything but a SELECT (a change, a new table, a rollback)
	 * – the rows read before are forgotten.
	 *
	 * @param string $query The query.
	 * @return string
	 */
	public static function forget( $query ) {
		if ( self::$memo && ! preg_match( '/^\s*SELECT\b/i', (string) $query ) ) {
			self::$memo = array();
		}
		return $query;
	}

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
