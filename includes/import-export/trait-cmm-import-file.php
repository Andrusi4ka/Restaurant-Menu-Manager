<?php
/**
 * Excel / CSV import: the file read row by row into categories, dishes and their menus.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Import_File {

	/**
	 * Labels in every language of the plugin, as search keys:
	 * key => [label, label, …]. A file exported in one language can then be
	 * imported with another language setting.
	 *
	 * @param callable $source Returns key => label (or key => [labels]).
	 * @return array
	 */
	protected static function labels( $source ) {
		$out = array();
		foreach ( CMM_I18n::in_each_language( $source ) as $set ) {
			foreach ( (array) $set as $key => $labels ) {
				foreach ( (array) $labels as $label ) {
					$label = cmm_search_key( $label );
					if ( '' !== $label ) {
						$out[ $key ][] = $label;
					}
				}
			}
		}
		return array_map( 'array_unique', $out );
	}

	/**
	 * Map labels or keys to keys.
	 *
	 * @param string $text    Comma separated labels.
	 * @param array  $allowed key => labels (search keys), see labels().
	 */
	protected static function keys_from_labels( $text, $allowed ) {
		$out = array();
		foreach ( preg_split( '/\s*[,|]\s*/', (string) $text ) as $part ) {
			$part = cmm_search_key( $part );
			if ( '' === $part ) {
				continue;
			}
			foreach ( $allowed as $k => $labels ) {
				if ( $part === $k || in_array( $part, $labels, true ) ) {
					$out[] = $k;
				}
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Yes/no parsing.
	 *
	 * @param string $v Value.
	 */
	protected static function yes( $v ) {
		static $yes = null;
		if ( null === $yes ) {
			$yes = array( 'ja', 'yes', 'так', '1', 'x', 'true', 'sann' );
			foreach ( CMM_I18n::in_each_language( array( __CLASS__, 'yes_word' ) ) as $word ) {
				$yes[] = cmm_search_key( $word );
			}
		}
		return in_array( cmm_search_key( $v ), $yes, true );
	}

	/**
	 * Import a CSV file.
	 */
	public static function import() {
		if ( ! cmm_can_manage() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_import' );
		$back = admin_url( 'admin.php?page=cmm-menus' ) . '#cmm-excel';

		if ( empty( $_FILES['cmm_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['cmm_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			set_transient( 'cmm_import_result_' . get_current_user_id(), array( 'error' => __( 'Choose a CSV file first.', 'restaurant-menu-manager' ) ), 300 );
			wp_safe_redirect( $back );
			exit;
		}
		$mode   = ( isset( $_POST['cmm_mode'] ) && 'add' === $_POST['cmm_mode'] ) ? 'add' : 'update';
		$result = self::import_file( $_FILES['cmm_file']['tmp_name'], $mode ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		set_transient( 'cmm_import_result_' . get_current_user_id(), $result, 300 );
		wp_safe_redirect( $back );
		exit;
	}

	/**
	 * Import rows from a CSV path.
	 *
	 * @param string $path File.
	 * @param string $mode update|add.
	 * @return array Created, updated, skipped – or an error.
	 */
	public static function import_file( $path, $mode = 'update' ) {
		$csv = self::csv_open( $path );
		if ( isset( $csv['error'] ) ) {
			return $csv;
		}
		list( $fh, $delim ) = $csv;
		$header             = fgetcsv( $fh, 0, $delim, '"', '\\' ); // Each argument given: PHP 8.4 asks for the escape character.
		$map                = $header ? self::header_map( $header ) : array();
		if ( ! $header || ! isset( $map['name'] ) ) {
			fclose( $fh );
			return array( 'error' => $header ? __( 'The file must have a column called “Name”.', 'restaurant-menu-manager' ) : __( 'No column headings were found in the file.', 'restaurant-menu-manager' ) );
		}
		$menus = array();
		foreach ( CMM_DB::menus() as $m ) {
			$menus[ cmm_search_key( $m['name'] ) ] = $m['id'];
		}
		$menu_cols = self::menu_columns( $header, $menus );
		$existing  = CMM_DB::dishes_by_id();
		$by_name   = array();
		foreach ( $existing as $d ) {
			$by_name[ $d['category_id'] . '|' . cmm_search_key( $d['name'] ) ] = $d['id'];
		}
		$lists = array(
			'cats'      => CMM_DB::categories(),
			'tags'      => self::labels( 'cmm_diets' ),
			'allergens' => self::labels( 'cmm_allergens' ),
			'units'     => self::labels(
				static function () {
					return array_map(
						static function ( $info ) {
							return array( $info['label'], $info['suffix'] );
						},
						cmm_units()
					);
				}
			),
		);
		$counts = array(
			'created' => 0,
			'updated' => 0,
			'skipped' => 0,
		);
		while ( ( $row = fgetcsv( $fh, 0, $delim, '"', '\\' ) ) !== false ) {
			$data = self::row_data( $row, $map, $lists );
			if ( ! $data ) {
				continue;
			}
			// Find existing dish.
			$id = 0;
			if ( 'update' === $mode ) {
				$rid = absint( self::cell( $row, $map, 'id' ) );
				$key = ( isset( $data['category_id'] ) ? $data['category_id'] : 0 ) . '|' . cmm_search_key( $data['name'] );
				$id  = $rid && isset( $existing[ $rid ] ) ? $rid : ( isset( $by_name[ $key ] ) ? $by_name[ $key ] : 0 );
			}
			if ( $id ) {
				CMM_DB::update_dish( $id, $data );
				++$counts['updated'];
			} else {
				$id = CMM_DB::create_dish( $data );
				if ( ! $id ) {
					++$counts['skipped'];
					continue;
				}
				++$counts['created'];
			}
			self::row_menus( $id, $row, $map, $menu_cols, $menus );
		}
		fclose( $fh );
		return $counts;
	}

	/**
	 * A CSV file opened for reading: UTF-8 (older Excel saves “CSV” as Windows-1252), its delimiter guessed from
	 * the first line.
	 *
	 * @param string $path File.
	 * @return array [ handle, delimiter ] – or an error.
	 */
	protected static function csv_open( $path ) {
		$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $raw || '' === $raw ) {
			return array( 'error' => __( 'The file is empty.', 'restaurant-menu-manager' ) );
		}
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		if ( ! preg_match( '//u', $raw ) ) {
			$raw = mb_convert_encoding( $raw, 'UTF-8', 'Windows-1252' );
		}
		$first  = strtok( $raw, "\n" );
		$counts = array(
			';'  => substr_count( $first, ';' ),
			','  => substr_count( $first, ',' ),
			"\t" => substr_count( $first, "\t" ),
		);
		arsort( $counts );
		$fh = fopen( 'php://temp', 'r+' );
		fwrite( $fh, $raw );
		rewind( $fh );
		return array( $fh, key( $counts ) );
	}

	/**
	 * The columns of the file: column key => its index. The headings may be in any of the plugin's languages (a
	 * file exported with another language setting) or the column keys.
	 *
	 * @param array $header The first row.
	 * @return array
	 */
	protected static function header_map( $header ) {
		$map = array();
		foreach ( self::labels( array( __CLASS__, 'columns' ) ) as $key => $labels ) {
			foreach ( $header as $i => $h ) {
				$h = cmm_search_key( $h );
				if ( $h === $key || in_array( $h, $labels, true ) ) {
					$map[ $key ] = $i;
				}
			}
		}
		return $map;
	}

	/**
	 * One column per menu: “Menu: Breakfast” (heading in any language of the plugin). A menu that does not exist
	 * yet is created.
	 *
	 * @param array $header The first row.
	 * @param array $menus  Name key => menu id (the ones created are added).
	 * @return array Column index => menu id.
	 */
	protected static function menu_columns( $header, &$menus ) {
		$prefixes = array();
		foreach ( CMM_I18n::in_each_language( static function () { return CMM_Import_Export::menu_column( '' ); } ) as $p ) {
			$p = mb_strtolower( trim( $p ) );
			if ( '' !== $p ) {
				$prefixes[ $p ] = mb_strlen( $p );
			}
		}
		$menu_cols = array();
		foreach ( $header as $i => $h ) {
			$h  = trim( preg_replace( '/^\xEF\xBB\xBF/', '', (string) $h ) );
			$hl = mb_strtolower( $h );
			foreach ( $prefixes as $p => $len ) {
				if ( 0 !== mb_strpos( $hl, $p ) ) {
					continue;
				}
				$name = trim( mb_substr( $h, $len ) );
				if ( '' !== $name ) {
					$k = cmm_search_key( $name );
					if ( ! isset( $menus[ $k ] ) ) {
						$menus[ $k ] = CMM_DB::save_menu( array( 'name' => $name ) );
					}
					$menu_cols[ $i ] = $menus[ $k ];
				}
				break;
			}
		}
		return $menu_cols;
	}

	/**
	 * A cell of a row.
	 *
	 * @param array  $row A row.
	 * @param array  $map Column key => index.
	 * @param string $key Column key.
	 * @return string|null Null: no such column.
	 */
	protected static function cell( $row, $map, $key ) {
		return isset( $map[ $key ], $row[ $map[ $key ] ] ) ? self::csv_value( $row[ $map[ $key ] ] ) : null;
	}

	/**
	 * A category by its name under a parent, created when it is not there yet.
	 *
	 * @param string $name   Its name (empty: the parent).
	 * @param int    $parent Parent id.
	 * @param array  $cats   The categories (the one created is added).
	 * @return int
	 */
	protected static function find_category( $name, $parent, &$cats ) {
		$name = trim( (string) $name );
		if ( '' === $name ) {
			return $parent;
		}
		foreach ( $cats as $c ) {
			if ( $c['parent_id'] === $parent && cmm_search_key( $c['name'] ) === cmm_search_key( $name ) ) {
				return $c['id'];
			}
		}
		$id     = CMM_DB::save_category( array( 'name' => $name, 'parent_id' => $parent ) );
		$cats[] = CMM_DB::category( $id );
		return $id;
	}

	/**
	 * The dish of a row: only its columns in the file.
	 *
	 * @param array $row   A row.
	 * @param array $map   Column key => index.
	 * @param array $lists The categories (the ones created are added), the labels of the diets, allergens, units.
	 * @return array|null Null: a row without a name.
	 */
	protected static function row_data( $row, $map, &$lists ) {
		$name = self::cell( $row, $map, 'name' );
		if ( null === $name || '' === $name ) {
			return null;
		}
		$data = array( 'name' => $name );
		if ( isset( $map['category'] ) ) {
			$top                 = self::find_category( self::cell( $row, $map, 'category' ), 0, $lists['cats'] );
			$sub                 = isset( $map['subcategory'] ) ? self::cell( $row, $map, 'subcategory' ) : '';
			$data['category_id'] = $sub ? self::find_category( $sub, $top, $lists['cats'] ) : $top;
		}
		foreach ( array( 'description', 'ingredients', 'price' ) as $k ) {
			if ( isset( $map[ $k ] ) ) {
				$data[ $k ] = self::cell( $row, $map, $k );
			}
		}
		if ( isset( $map['price_unit'] ) ) {
			$u = cmm_search_key( self::cell( $row, $map, 'price_unit' ) );
			foreach ( $lists['units'] as $key => $labels ) {
				if ( $u === $key || in_array( $u, $labels, true ) ) {
					$data['price_unit'] = $key;
				}
			}
		}
		if ( isset( $map['is_hidden'] ) ) {
			$data['is_hidden'] = self::yes( self::cell( $row, $map, 'is_hidden' ) );
		}
		if ( isset( $map['allergens'] ) ) {
			$data['allergens'] = self::keys_from_labels( self::cell( $row, $map, 'allergens' ), $lists['allergens'] );
		}
		if ( isset( $map['tags'] ) ) {
			$data['diets'] = self::keys_from_labels( self::cell( $row, $map, 'tags' ), $lists['tags'] );
		}
		return $data;
	}

	/**
	 * The menus of a dish from its row: the column “Menus” (names with |), and the menu columns – empty = not in
	 * the menu, “yes” = in it at the dish's price, a number = in it with an own price; anything else (“no”) = not in it.
	 *
	 * @param int   $id        Dish id.
	 * @param array $row       A row.
	 * @param array $map       Column key => index.
	 * @param array $menu_cols Column index => menu id.
	 * @param array $menus     Name key => menu id (the ones created are added).
	 */
	protected static function row_menus( $id, $row, $map, $menu_cols, &$menus ) {
		if ( isset( $map['menus'] ) ) {
			$ids = array();
			foreach ( preg_split( '/\s*\|\s*/', (string) self::cell( $row, $map, 'menus' ) ) as $mname ) {
				$k = cmm_search_key( $mname );
				if ( '' === $k ) {
					continue;
				}
				if ( ! isset( $menus[ $k ] ) ) {
					$menus[ $k ] = CMM_DB::save_menu( array( 'name' => $mname ) );
				}
				$ids[] = $menus[ $k ];
			}
			CMM_DB::set_dish_menus( $id, $ids );
		}
		foreach ( $menu_cols as $i => $menu_id ) {
			$v = isset( $row[ $i ] ) ? trim( (string) $row[ $i ] ) : '';
			if ( '' === $v ) {
				CMM_DB::set_menu_item( $menu_id, $id, false );
				continue;
			}
			$own = cmm_parse_decimal( $v );
			if ( null !== $own ) {
				CMM_DB::set_menu_item( $menu_id, $id, $own );
			} else {
				CMM_DB::set_menu_item( $menu_id, $id, self::yes( $v ) ? null : false );
			}
		}
	}
}
