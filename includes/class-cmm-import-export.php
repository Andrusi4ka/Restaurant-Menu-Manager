<?php
/**
 * CSV import / export (opens directly in Excel).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Import_Export {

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
			'id'             => 'ID',
			'category'       => __( 'Kategori', 'catering-menu-manager' ),
			'subcategory'    => __( 'Underkategori', 'catering-menu-manager' ),
			'name'           => __( 'Navn', 'catering-menu-manager' ),
			'description'    => __( 'Beskrivelse', 'catering-menu-manager' ),
			'ingredients'    => __( 'Ingredienser', 'catering-menu-manager' ),
			'price'          => __( 'Pris', 'catering-menu-manager' ),
			'price_child'    => __( 'Barnepris', 'catering-menu-manager' ),
			'price_unit'     => __( 'Prisenhet', 'catering-menu-manager' ),
			'price_from'     => __( 'Fra-pris', 'catering-menu-manager' ),
			'min_qty'        => __( 'Minimum', 'catering-menu-manager' ),
			'allergens'      => __( 'Allergener', 'catering-menu-manager' ),
			'tags'           => __( 'Merking', 'catering-menu-manager' ),
			'is_hidden'      => __( 'Skjult', 'catering-menu-manager' ),
			'available_from' => __( 'Sesong fra', 'catering-menu-manager' ),
			'available_to'   => __( 'Sesong til', 'catering-menu-manager' ),
			'menus'          => __( 'Menyer', 'catering-menu-manager' ),
		);
	}

	/**
	 * Download all dishes as CSV.
	 */
	public static function export() {
		if ( ! cmm_can_manage() ) {
			wp_die( esc_html__( 'Du har ikke tilgang.', 'catering-menu-manager' ) );
		}
		check_admin_referer( 'cmm_export' );

		$cats  = array();
		foreach ( CMM_DB::categories() as $c ) {
			$cats[ $c['id'] ] = $c;
		}
		$menus = array();
		foreach ( CMM_DB::menus() as $m ) {
			$menus[ $m['id'] ] = $m['name'];
		}
		$dish_menus = CMM_DB::all_dish_menus();
		$allergens  = cmm_allergens();
		$tags       = array_merge( cmm_diets(), cmm_badges() );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="meny-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fwrite( $out, "\xEF\xBB\xBF" ); // UTF-8 BOM for Excel.
		fputcsv( $out, array_values( self::columns() ), ';' );

		foreach ( CMM_DB::dishes() as $d ) {
			$cat = isset( $cats[ $d['category_id'] ] ) ? $cats[ $d['category_id'] ] : null;
			$top = $cat;
			$sub = '';
			if ( $cat && $cat['parent_id'] && isset( $cats[ $cat['parent_id'] ] ) ) {
				$top = $cats[ $cat['parent_id'] ];
				$sub = $cat['name'];
			}
			$menu_names = array();
			foreach ( isset( $dish_menus[ $d['id'] ] ) ? $dish_menus[ $d['id'] ] : array() as $mid ) {
				if ( isset( $menus[ $mid ] ) ) {
					$menu_names[] = $menus[ $mid ];
				}
			}
			fputcsv(
				$out,
				array(
					$d['id'],
					$top ? $top['name'] : '',
					$sub,
					$d['name'],
					$d['description'],
					$d['ingredients'],
					null === $d['price'] ? '' : str_replace( '.', ',', (string) $d['price'] ),
					null === $d['price_child'] ? '' : str_replace( '.', ',', (string) $d['price_child'] ),
					$d['price_unit'],
					$d['price_from'] ? 'ja' : 'nei',
					null === $d['min_qty'] ? '' : str_replace( '.', ',', (string) $d['min_qty'] ),
					implode( ', ', array_intersect_key( $allergens, array_flip( $d['allergens'] ) ) ),
					implode( ', ', array_intersect_key( $tags, array_flip( array_merge( $d['diets'], $d['badges'] ) ) ) ),
					$d['is_hidden'] ? 'ja' : 'nei',
					$d['available_from'] ? CMM_Quote::format_date( $d['available_from'] ) : '',
					$d['available_to'] ? CMM_Quote::format_date( $d['available_to'] ) : '',
					implode( ' | ', $menu_names ),
				),
				';'
			);
		}
		fclose( $out );
		exit;
	}

	/**
	 * Map labels or keys to keys.
	 *
	 * @param string $text    Comma separated labels.
	 * @param array  $allowed key => label.
	 */
	protected static function keys_from_labels( $text, $allowed ) {
		$out = array();
		foreach ( preg_split( '/\s*[,|]\s*/', (string) $text ) as $part ) {
			$part = cmm_search_key( $part );
			if ( '' === $part ) {
				continue;
			}
			foreach ( $allowed as $k => $label ) {
				if ( $part === $k || $part === cmm_search_key( $label ) ) {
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
		return in_array( cmm_search_key( $v ), array( 'ja', 'yes', '1', 'x', 'true', 'sann' ), true );
	}

	/**
	 * Import a CSV file.
	 */
	public static function import() {
		if ( ! cmm_can_manage() ) {
			wp_die( esc_html__( 'Du har ikke tilgang.', 'catering-menu-manager' ) );
		}
		check_admin_referer( 'cmm_import' );
		$back = admin_url( 'admin.php?page=cmm-import' );

		if ( empty( $_FILES['cmm_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['cmm_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			set_transient( 'cmm_import_result_' . get_current_user_id(), array( 'error' => __( 'Velg en CSV-fil først.', 'catering-menu-manager' ) ), 300 );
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
	 */
	public static function import_file( $path, $mode = 'update' ) {
		$raw = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $raw || '' === $raw ) {
			return array( 'error' => __( 'Filen er tom.', 'catering-menu-manager' ) );
		}
		$raw = preg_replace( '/^\xEF\xBB\xBF/', '', $raw );
		if ( ! preg_match( '//u', $raw ) ) {
			$raw = mb_convert_encoding( $raw, 'UTF-8', 'Windows-1252' ); // Older Excel saves "CSV" as Windows-1252.
		}
		$first     = strtok( $raw, "\n" );
		$counts    = array(
			';'  => substr_count( $first, ';' ),
			','  => substr_count( $first, ',' ),
			"\t" => substr_count( $first, "\t" ),
		);
		arsort( $counts );
		$delim = key( $counts );

		$fh = fopen( 'php://temp', 'r+' );
		fwrite( $fh, $raw );
		rewind( $fh );

		$header = fgetcsv( $fh, 0, $delim );
		if ( ! $header ) {
			return array( 'error' => __( 'Fant ingen kolonneoverskrifter i filen.', 'catering-menu-manager' ) );
		}
		$map = array();
		foreach ( self::columns() as $key => $label ) {
			foreach ( $header as $i => $h ) {
				$h = cmm_search_key( $h );
				if ( $h === cmm_search_key( $label ) || $h === $key ) {
					$map[ $key ] = $i;
				}
			}
		}
		if ( ! isset( $map['name'] ) ) {
			return array( 'error' => __( 'Filen må ha en kolonne som heter «Navn».', 'catering-menu-manager' ) );
		}

		$cats = CMM_DB::categories();
		$find_cat = static function ( $name, $parent ) use ( &$cats ) {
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
		};
		$menus = array();
		foreach ( CMM_DB::menus() as $m ) {
			$menus[ cmm_search_key( $m['name'] ) ] = $m['id'];
		}
		$existing = CMM_DB::dishes_by_id();
		$by_name  = array();
		foreach ( $existing as $d ) {
			$by_name[ $d['category_id'] . '|' . cmm_search_key( $d['name'] ) ] = $d['id'];
		}

		$created = 0;
		$updated = 0;
		$skipped = 0;
		$tags    = array_merge( cmm_diets(), cmm_badges() );
		$get     = static function ( $row, $key ) use ( $map ) {
			return isset( $map[ $key ], $row[ $map[ $key ] ] ) ? trim( (string) $row[ $map[ $key ] ] ) : null;
		};

		while ( ( $row = fgetcsv( $fh, 0, $delim ) ) !== false ) {
			$name = $get( $row, 'name' );
			if ( null === $name || '' === $name ) {
				continue;
			}
			$data = array( 'name' => $name );
			if ( isset( $map['category'] ) ) {
				$top                 = $find_cat( $get( $row, 'category' ), 0 );
				$data['category_id'] = isset( $map['subcategory'] ) && $get( $row, 'subcategory' ) ? $find_cat( $get( $row, 'subcategory' ), $top ) : $top;
			}
			foreach ( array( 'description', 'ingredients', 'price', 'price_child', 'min_qty' ) as $k ) {
				if ( isset( $map[ $k ] ) ) {
					$data[ $k ] = $get( $row, $k );
				}
			}
			if ( isset( $map['price_unit'] ) ) {
				$u = cmm_search_key( $get( $row, 'price_unit' ) );
				foreach ( cmm_units() as $key => $info ) {
					if ( $u === $key || $u === cmm_search_key( $info['label'] ) || $u === cmm_search_key( $info['suffix'] ) ) {
						$data['price_unit'] = $key;
					}
				}
			}
			if ( isset( $map['price_from'] ) ) {
				$data['price_from'] = self::yes( $get( $row, 'price_from' ) );
			}
			if ( isset( $map['is_hidden'] ) ) {
				$data['is_hidden'] = self::yes( $get( $row, 'is_hidden' ) );
			}
			if ( isset( $map['allergens'] ) ) {
				$data['allergens'] = self::keys_from_labels( $get( $row, 'allergens' ), cmm_allergens() );
			}
			if ( isset( $map['tags'] ) ) {
				$keys           = self::keys_from_labels( $get( $row, 'tags' ), $tags );
				$data['diets']  = array_values( array_intersect( $keys, array_keys( cmm_diets() ) ) );
				$data['badges'] = array_values( array_intersect( $keys, array_keys( cmm_badges() ) ) );
			}
			foreach ( array( 'available_from', 'available_to' ) as $k ) {
				if ( isset( $map[ $k ] ) ) {
					$data[ $k ] = $get( $row, $k );
				}
			}

			// Find existing dish.
			$id = 0;
			if ( 'update' === $mode ) {
				$rid = absint( $get( $row, 'id' ) );
				if ( $rid && isset( $existing[ $rid ] ) ) {
					$id = $rid;
				} else {
					$key = ( isset( $data['category_id'] ) ? $data['category_id'] : 0 ) . '|' . cmm_search_key( $name );
					$id  = isset( $by_name[ $key ] ) ? $by_name[ $key ] : 0;
				}
			}

			if ( $id ) {
				CMM_DB::update_dish( $id, $data, 'import' );
				++$updated;
			} else {
				$id = CMM_DB::create_dish( $data, 'import' );
				if ( ! $id ) {
					++$skipped;
					continue;
				}
				++$created;
			}

			if ( isset( $map['menus'] ) ) {
				$ids = array();
				foreach ( preg_split( '/\s*\|\s*/', (string) $get( $row, 'menus' ) ) as $mname ) {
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
		}
		fclose( $fh );
		return array(
			'created' => $created,
			'updated' => $updated,
			'skipped' => $skipped,
		);
	}
}
