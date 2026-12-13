<?php
/**
 * CSV import / export (opens directly in Excel).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/import-export/trait-cmm-import-file.php';

class CMM_Import_Export {

	use CMM_Import_File;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_cmm_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_cmm_import', array( __CLASS__, 'import' ) );
	}

	/**
	 * Column headers.
	 */
	public static function columns() {
		return array(
			'id'          => 'ID',
			'category'    => __( 'Category', 'restaurant-menu-manager' ),
			'subcategory' => __( 'Subcategory', 'restaurant-menu-manager' ),
			'name'        => __( 'Name', 'restaurant-menu-manager' ),
			'description' => __( 'Description', 'restaurant-menu-manager' ),
			'ingredients' => __( 'Ingredients', 'restaurant-menu-manager' ),
			'price'       => __( 'Price', 'restaurant-menu-manager' ),
			'price_unit'  => __( 'Price unit', 'restaurant-menu-manager' ),
			'allergens'   => __( 'Allergens', 'restaurant-menu-manager' ),
			'tags'        => __( 'Labels', 'restaurant-menu-manager' ),
			'is_hidden'   => __( 'Hidden', 'restaurant-menu-manager' ),
			'menus'       => __( 'Menus', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * Download all dishes as CSV.
	 *
	 * One row per dish; then one column per menu (“Menu: Breakfast” …):
	 * empty = not in that menu, “yes” = in it at the dish's price, a number =
	 * in it with an own price in that menu.
	 */
	public static function export() {
		if ( ! cmm_can_manage() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_export' );
		// One menu (the “Excel” button on a menu card), or all menus.
		$menu = isset( $_GET['menu'] ) ? CMM_DB::menu( absint( $_GET['menu'] ) ) : null;
		$name = ( $menu ? $menu['name'] : 'menu' ) . '-' . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		// filename*: the menu name with its own letters (e.g. Cyrillic); filename: for old browsers.
		header( 'Content-Disposition: attachment; filename="menu-' . ( $menu ? $menu['id'] . '-' : '' ) . gmdate( 'Y-m-d' ) . '.csv"; filename*=UTF-8\'\'' . rawurlencode( str_replace( array( '/', '\\', '"' ), '-', $name ) ) );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
		foreach ( self::rows( $menu ? $menu['id'] : 0 ) as $row ) {
			fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $row ), ';', '"', '\\' );
		}
		fclose( $out );
		exit;
	}

	/**
	 * A cell made safe for Excel: text starting with = + - @ (or a tab / line
	 * break) would be run as a formula when the file is opened, so it gets an
	 * apostrophe first (Excel shows the text as it is). Numbers stay numbers.
	 *
	 * @param mixed $value Cell.
	 * @return string
	 */
	public static function csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && false !== strpos( "=+-@\t\r", $value[0] ) && ! is_numeric( str_replace( ',', '.', $value ) ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * A cell of an imported file, with the apostrophe of csv_cell() taken off.
	 *
	 * @param string $value Cell.
	 * @return string
	 */
	public static function csv_value( $value ) {
		$value = trim( (string) $value );
		if ( strlen( $value ) > 1 && "'" === $value[0] && false !== strpos( "=+-@", $value[1] ) ) {
			return substr( $value, 1 );
		}
		return $value;
	}

	/**
	 * The rows of the Excel file: the headings, then one row per dish.
	 *
	 * @param int $menu_id One menu: only its dishes and only its column; 0 = all.
	 * @return array[]
	 */
	public static function rows( $menu_id = 0 ) {
		$cats  = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = $c;
		}
		$menus     = CMM_DB::menus();
		$items     = CMM_DB::all_menu_items();
		if ( $menu_id ) {
			$menus = array_values( array_filter( $menus, static function ( $m ) use ( $menu_id ) { return (int) $m['id'] === (int) $menu_id; } ) );
		}
		$allergens = cmm_allergens();
		$tags      = cmm_diets(); // The Labels column: the diets.
		$num       = static function ( $v ) {
			return null === $v ? '' : str_replace( '.', ',', (string) ( 0.0 === fmod( (float) $v, 1.0 ) ? (int) $v : (float) $v ) );
		};

		// The old one-column “Menus” is replaced by one column per menu (still read by the import).
		$header = self::columns();
		unset( $header['menus'] );
		$header = array_values( $header );
		foreach ( $menus as $m ) {
			$header[] = self::menu_column( $m['name'] );
		}

		$rows = array( $header );
		foreach ( CMM_DB::dishes() as $d ) {
			if ( $menu_id && ! array_key_exists( (int) $d['id'], isset( $items[ $menu_id ] ) ? $items[ $menu_id ] : array() ) ) {
				continue;
			}
			$cat = isset( $cats[ $d['category_id'] ] ) ? $cats[ $d['category_id'] ] : null;
			$top = $cat;
			$sub = '';
			if ( $cat && $cat['parent_id'] && isset( $cats[ $cat['parent_id'] ] ) ) {
				$top = $cats[ $cat['parent_id'] ];
				$sub = $cat['name'];
			}
			$row = array(
				$d['id'],
				$top ? $top['name'] : '',
				$sub,
				$d['name'],
				$d['description'],
				$d['ingredients'],
				$num( $d['price'] ),
				$d['price_unit'],
				implode( ', ', array_intersect_key( $allergens, array_flip( $d['allergens'] ) ) ),
				implode( ', ', array_intersect_key( $tags, array_flip( $d['diets'] ) ) ),
				$d['is_hidden'] ? self::yes_word() : self::no_word(),
			);
			foreach ( $menus as $m ) {
				$in    = isset( $items[ $m['id'] ] ) && array_key_exists( (int) $d['id'], $items[ $m['id'] ] );
				$row[] = $in ? ( null === $items[ $m['id'] ][ $d['id'] ] ? self::yes_word() : $num( $items[ $m['id'] ][ $d['id'] ] ) ) : '';
			}
			$rows[] = $row;
		}
		return $rows;
	}

	/**
	 * Heading of a menu's column: “Menu: Breakfast”.
	 *
	 * @param string $name Menu name.
	 */
	public static function menu_column( $name ) {
		/* translators: %s: menu name (column heading in the Excel file) */
		return sprintf( __( 'Menu: %s', 'restaurant-menu-manager' ), $name );
	}

	/**
	 * "yes" in a CSV cell (in the current language).
	 */
	public static function yes_word() {
		return __( 'yes', 'restaurant-menu-manager' );
	}

	/**
	 * "no" in a CSV cell (in the current language).
	 */
	public static function no_word() {
		return __( 'no', 'restaurant-menu-manager' );
	}
}
