<?php
/**
 * Data access layer.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_DB {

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

	/* ---------------------------------------------------------------------
	 * Categories
	 * ------------------------------------------------------------------- */

	/**
	 * All categories, ordered (parents first by sort order).
	 */
	public static function categories() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::t( 'categories' ) . ' ORDER BY sort_order ASC, id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( array( __CLASS__, 'prepare_category' ), $rows ? $rows : array() );
	}

	/**
	 * Categories as an ordered tree list: parent followed by its children.
	 */
	public static function category_tree() {
		$all      = self::categories();
		$children = array();
		foreach ( $all as $c ) {
			$children[ $c['parent_id'] ][] = $c;
		}
		$out  = array();
		$walk = static function ( $parent, $depth ) use ( &$walk, &$out, $children ) {
			if ( empty( $children[ $parent ] ) ) {
				return;
			}
			foreach ( $children[ $parent ] as $c ) {
				$c['depth'] = $depth;
				$out[]      = $c;
				$walk( $c['id'], $depth + 1 );
			}
		};
		$walk( 0, 0 );
		// Orphans (parent deleted).
		$seen = wp_list_pluck( $out, 'id' );
		foreach ( $all as $c ) {
			if ( ! in_array( $c['id'], $seen, true ) ) {
				$c['depth'] = 0;
				$out[]      = $c;
			}
		}
		return $out;
	}

	/**
	 * Single category.
	 *
	 * @param int $id Id.
	 */
	public static function category( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'categories' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $row ? self::prepare_category( $row ) : null;
	}

	/**
	 * How many dishes / menus use each feature of cmm_features() (Settings →
	 * General → Features: shown by its switch).
	 *
	 * @return array key => count.
	 */
	public static function feature_usage() {
		global $wpdb;
		$d    = self::t( 'dishes' );
		$c    = self::t( 'categories' );
		$m    = self::t( 'menus' );
		$s    = self::t( 'price_schedule' );
		$set  = static function ( $col ) {
			return "( $col IS NOT NULL AND $col <> '' )";
		};
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery -- table names and fixed column names only.
		$out = array(
			'description'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'description' ) ),
			'image'          => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE image_id > 0" ),
			'ingredients'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'ingredients' ) ),
			'diets'          => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'diets' ) ),
			'allergens'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'allergens' ) ),
			'menu_desc'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $m WHERE " . $set( 'description' ) ),
			'menu_image'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $m WHERE settings REGEXP '\"image_id\":[1-9]'" ),
			'price_from'     => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE price_from = 1" ),
			'price_child'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE price_child IS NOT NULL" ),
			'min_qty'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE min_qty IS NOT NULL" ),
			'price_groups'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE price_group_id > 0" ),
			'badges'         => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'badges' ) ),
			'dish_season'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE available_from IS NOT NULL OR available_to IS NOT NULL" ),
			'addons'         => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'addons' ) . " AND addons <> '[]'" ),
			'recommend'      => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE " . $set( 'recommend_ids' ) ) + (int) $wpdb->get_var( "SELECT COUNT(*) FROM $c WHERE " . $set( 'recommend_ids' ) ),
			'price_schedule' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $s WHERE status = 'pending'" ),
			'dish_menus'     => (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT dish_id) FROM ' . self::t( 'menu_items' ) ),
			'menu_nested'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $m WHERE parent_id > 0" ),
			'menu_complex'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $m WHERE menu_type = 'fixed'" ),
			'menu_season'    => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $m WHERE active_from IS NOT NULL OR active_to IS NOT NULL" ),
		);
		// phpcs:enable
		return $out;
	}

	/**
	 * What the website sees of a category, dish or menu: a feature turned off
	 * under Settings → General → Features acts as if it were empty (a price
	 * “from”, labels, a season …). The admin – the windows, Excel, backups –
	 * sees everything, so nothing is lost and turning it on again brings it back.
	 *
	 * @param string $kind category | dish | menu.
	 * @param array  $row  Prepared row.
	 * @return array
	 */
	protected static function site_view( $kind, $row ) {
		if ( ! CMM_I18n::is_site() ) {
			return $row;
		}
		if ( 'category' === $kind ) {
			if ( ! cmm_feature( 'recommend' ) ) {
				$row['recommend_ids'] = array();
			}
			return $row;
		}
		if ( 'dish' === $kind ) {
			$off = array(
				'description'  => array( 'description' => '' ),
				'image'        => array( 'image_id' => 0 ),
				'ingredients'  => array( 'ingredients' => '' ),
				'diets'        => array( 'diets' => array() ),
				'allergens'    => array( 'allergens' => array() ),
				'price_from'   => array( 'price_from' => 0 ),
				'price_child'  => array( 'price_child' => null ),
				'min_qty'      => array( 'min_qty' => null ),
				'price_groups' => array( 'price_group_id' => 0 ),
				'badges'       => array( 'badges' => array() ),
				'dish_season'  => array( 'available_from' => '', 'available_to' => '' ),
				'addons'       => array( 'addons' => array() ),
				'recommend'    => array( 'recommend_ids' => array() ),
			);
		} else {
			$off = array(
				'menu_desc'    => array( 'description' => '' ),
				'menu_image'   => array( 'image_id' => 0, 'image_url' => '' ),
				'menu_nested'  => array( 'parent_id' => 0 ),
				'menu_complex' => array( 'menu_type' => 'alacarte' ),
				'menu_season'  => array( 'active_from' => '', 'active_to' => '' ),
			);
		}
		foreach ( $off as $feature => $empty ) {
			if ( ! cmm_feature( $feature ) ) {
				$row = array_merge( $row, $empty );
			}
		}
		if ( 'menu' === $kind && ! cmm_feature( 'menu_image' ) && isset( $row['settings'] ) ) {
			$row['settings']['image_id'] = 0; // The menus as pictures read it from here.
		}
		return $row;
	}

	/**
	 * Normalize category row.
	 *
	 * @param array $row Row.
	 */
	public static function prepare_category( $row ) {
		return self::site_view(
			'category',
			array(
			'id'            => (int) $row['id'],
			'parent_id'     => (int) $row['parent_id'],
			'name'          => (string) $row['name'],
			'slug'          => (string) $row['slug'],
			'description'   => (string) $row['description'],
			'image_id'      => isset( $row['image_id'] ) ? (int) $row['image_id'] : 0,
			'image_url'     => ! empty( $row['image_id'] ) ? (string) wp_get_attachment_image_url( (int) $row['image_id'], 'thumbnail' ) : '',
			'recommend_ids' => cmm_parse_ids( $row['recommend_ids'] ),
			'is_hidden'     => (int) $row['is_hidden'],
			'sort_order'    => (int) $row['sort_order'],
			)
		);
	}

	/**
	 * Create or update a category.
	 *
	 * @param array $data Data.
	 * @param int   $id   Id (0 = new).
	 * @return int Id.
	 */
	public static function save_category( $data, $id = 0 ) {
		global $wpdb;
		$row = array();
		if ( array_key_exists( 'name', $data ) ) {
			$row['name'] = sanitize_text_field( $data['name'] );
			$row['slug'] = sanitize_title( $row['name'] );
		}
		if ( array_key_exists( 'description', $data ) ) {
			$row['description'] = cmm_kses_rich( $data['description'] );
		}
		if ( array_key_exists( 'parent_id', $data ) ) {
			$parent = absint( $data['parent_id'] );
			// Only two levels: a subcategory cannot be a parent, and no self-parenting.
			if ( $parent && ( $parent === (int) $id || ( ( $p = self::category( $parent ) ) && $p['parent_id'] ) ) ) {
				$parent = 0;
			}
			$row['parent_id'] = $parent;
		}
		if ( array_key_exists( 'is_hidden', $data ) ) {
			$row['is_hidden'] = empty( $data['is_hidden'] ) ? 0 : 1;
		}
		if ( array_key_exists( 'image_id', $data ) ) {
			$row['image_id'] = cmm_image_id( $data['image_id'] );
		}
		if ( array_key_exists( 'recommend_ids', $data ) ) {
			$row['recommend_ids'] = implode( ',', cmm_parse_ids( $data['recommend_ids'] ) );
		}
		if ( array_key_exists( 'sort_order', $data ) ) {
			$row['sort_order'] = (int) $data['sort_order'];
		}

		if ( $id ) {
			if ( $row ) {
				$wpdb->update( self::t( 'categories' ), $row, array( 'id' => $id ) );
			}
		} else {
			if ( empty( $row['name'] ) ) {
				$row['name'] = __( 'New category', 'restaurant-menu-manager' );
				$row['slug'] = sanitize_title( $row['name'] );
			}
			if ( ! isset( $row['sort_order'] ) ) {
				$row['sort_order'] = (int) $wpdb->get_var( 'SELECT COALESCE(MAX(sort_order),0)+1 FROM ' . self::t( 'categories' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			}
			$row['created_at'] = self::now();
			$wpdb->insert( self::t( 'categories' ), $row );
			$id = (int) $wpdb->insert_id;
		}

		if ( isset( $row['name'] ) ) {
			cmm_register_string( "category_{$id}_name", $row['name'] );
		}
		if ( isset( $row['description'] ) ) {
			cmm_register_string( "category_{$id}_description", $row['description'] );
		}
		return (int) $id;
	}

	/**
	 * Delete a category; its dishes and subcategories move to the parent.
	 *
	 * @param int $id Id.
	 */
	public static function delete_category( $id ) {
		global $wpdb;
		$cat = self::category( $id );
		if ( ! $cat ) {
			return false;
		}
		$wpdb->update( self::t( 'dishes' ), array( 'category_id' => $cat['parent_id'] ), array( 'category_id' => $id ) );
		$wpdb->update( self::t( 'categories' ), array( 'parent_id' => $cat['parent_id'] ), array( 'parent_id' => $id ) );
		return (bool) $wpdb->delete( self::t( 'categories' ), array( 'id' => $id ) );
	}

	/**
	 * Save order (and parents) of categories.
	 *
	 * @param array $items [ [id, parent_id], ... ] in display order.
	 */
	public static function reorder_categories( $items ) {
		global $wpdb;
		// The parents after this change: those sent, the others as saved.
		$parents = array();
		foreach ( self::categories() as $c ) {
			$parents[ $c['id'] ] = $c['parent_id'];
		}
		$items = array_filter( (array) $items, 'is_array' );
		foreach ( $items as $item ) {
			$id = absint( isset( $item['id'] ) ? $item['id'] : 0 );
			if ( isset( $parents[ $id ] ) && isset( $item['parent_id'] ) ) {
				$parents[ $id ] = absint( $item['parent_id'] );
			}
		}
		$i = 0;
		foreach ( $items as $item ) {
			$id = absint( isset( $item['id'] ) ? $item['id'] : 0 );
			if ( ! isset( $parents[ $id ] ) ) {
				continue;
			}
			$row = array( 'sort_order' => ++$i );
			if ( isset( $item['parent_id'] ) ) {
				$parent = $parents[ $id ];
				// Two levels only (as save_category()): the parent must exist, not be the
				// category itself and not be a subcategory.
				if ( $parent === $id || ! isset( $parents[ $parent ] ) || $parents[ $parent ] ) {
					$parent = 0;
				}
				$row['parent_id'] = $parent;
			}
			$wpdb->update( self::t( 'categories' ), $row, array( 'id' => $id ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Dishes
	 * ------------------------------------------------------------------- */

	/**
	 * All dishes.
	 */
	public static function dishes() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::t( 'dishes' ) . ' ORDER BY sort_order ASC, id ASC', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( array( __CLASS__, 'prepare_dish' ), $rows ? $rows : array() );
	}

	/**
	 * Dishes keyed by id.
	 *
	 * @param array $ids Optional ids filter.
	 */
	public static function dishes_by_id( $ids = null ) {
		$out = array();
		foreach ( self::dishes() as $d ) {
			if ( null === $ids || in_array( $d['id'], $ids, true ) ) {
				$out[ $d['id'] ] = $d;
			}
		}
		return $out;
	}

	/**
	 * Single dish.
	 *
	 * @param int $id Id.
	 */
	public static function dish( $id ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'dishes' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return $row ? self::prepare_dish( $row ) : null;
	}

	/**
	 * Normalize a dish row into typed array.
	 *
	 * @param array $row Row.
	 */
	public static function prepare_dish( $row ) {
		$addons = json_decode( (string) $row['addons'], true );
		return self::site_view(
			'dish',
			array(
			'id'             => (int) $row['id'],
			'category_id'    => (int) $row['category_id'],
			'name'           => (string) $row['name'],
			'slug'           => (string) $row['slug'],
			'description'    => (string) $row['description'],
			'ingredients'    => (string) $row['ingredients'],
			'price'          => null === $row['price'] ? null : (float) $row['price'],
			'price_child'    => null === $row['price_child'] ? null : (float) $row['price_child'],
			'price_unit'     => cmm_unit( $row['price_unit'] ),
			'price_from'     => (int) $row['price_from'],
			'min_qty'        => null === $row['min_qty'] ? null : (float) $row['min_qty'],
			'allergens'      => cmm_parse_keys( $row['allergens'], cmm_allergens() ),
			'diets'          => cmm_parse_keys( $row['diets'], cmm_diets() ),
			'badges'         => cmm_parse_keys( $row['badges'], cmm_badges() ),
			'image_id'       => (int) $row['image_id'],
			'is_hidden'      => (int) $row['is_hidden'],
			'available_from' => $row['available_from'] ? (string) $row['available_from'] : '',
			'available_to'   => $row['available_to'] ? (string) $row['available_to'] : '',
			'price_group_id' => (int) $row['price_group_id'],
			'addons'         => is_array( $addons ) ? $addons : array(),
			'recommend_ids'  => cmm_parse_ids( $row['recommend_ids'] ),
			'sort_order'     => (int) $row['sort_order'],
			'updated_at'     => (string) $row['updated_at'],
			)
		);
	}

	/**
	 * Sanitize addon list: [ {name, price, per} ].
	 *
	 * @param mixed $addons Raw.
	 */
	public static function sanitize_addons( $addons ) {
		if ( is_string( $addons ) ) {
			$addons = json_decode( $addons, true );
		}
		$out = array();
		foreach ( (array) $addons as $a ) {
			if ( ! is_array( $a ) || empty( $a['name'] ) ) {
				continue;
			}
			$out[] = array(
				'name'  => sanitize_text_field( $a['name'] ),
				'price' => (float) cmm_parse_decimal( isset( $a['price'] ) ? $a['price'] : 0 ),
				'per'   => ( isset( $a['per'] ) && 'order' === $a['per'] ) ? 'order' : 'unit',
			);
		}
		return array_slice( $out, 0, 30 );
	}

	/**
	 * Sanitize dish input into DB row (only keys present in input).
	 *
	 * @param array $data Data.
	 */
	public static function sanitize_dish( $data ) {
		$row = array();
		$map = array(
			'name'           => 'sanitize_text_field',
			'description'    => 'cmm_kses_rich',
			'ingredients'    => 'sanitize_textarea_field',
			'category_id'    => 'absint',
			'price'          => 'cmm_parse_decimal',
			'price_child'    => 'cmm_parse_decimal',
			'price_unit'     => 'cmm_unit',
			'price_from'     => static function ( $v ) {
				return empty( $v ) ? 0 : 1;
			},
			'min_qty'        => static function ( $v ) {
				$v = cmm_parse_decimal( $v );
				return ( null === $v || $v <= 0 ) ? null : $v;
			},
			'allergens'      => static function ( $v ) {
				return implode( ',', cmm_parse_keys( $v, cmm_allergens() ) );
			},
			'diets'          => static function ( $v ) {
				return implode( ',', cmm_parse_keys( $v, cmm_diets() ) );
			},
			'badges'         => static function ( $v ) {
				return implode( ',', cmm_parse_keys( $v, cmm_badges() ) );
			},
			'image_id'       => 'cmm_image_id',
			'is_hidden'      => static function ( $v ) {
				return empty( $v ) ? 0 : 1;
			},
			'available_from' => 'cmm_parse_date',
			'available_to'   => 'cmm_parse_date',
			'price_group_id' => 'absint',
			'addons'         => static function ( $v ) {
				return wp_json_encode( CMM_DB::sanitize_addons( $v ) );
			},
			'recommend_ids'  => static function ( $v ) {
				return implode( ',', cmm_parse_ids( $v ) );
			},
			'sort_order'     => 'intval',
		);
		foreach ( $map as $key => $fn ) {
			if ( array_key_exists( $key, $data ) ) {
				$row[ $key ] = call_user_func( $fn, $data[ $key ] );
			}
		}
		// Vegan implies vegetarian.
		if ( isset( $row['diets'] ) && false !== strpos( $row['diets'], 'vegan' ) && false === strpos( $row['diets'], 'vegetarian' ) ) {
			$row['diets'] = ltrim( $row['diets'] . ',vegetarian', ',' );
		}
		if ( isset( $row['name'] ) ) {
			$row['slug'] = sanitize_title( $row['name'] );
		}
		return $row;
	}

	/**
	 * Create a dish.
	 *
	 * @param array  $data   Data.
	 * @param string $source History source.
	 * @return int Id.
	 */
	public static function create_dish( $data, $source = 'manual' ) {
		global $wpdb;
		$row = self::sanitize_dish( $data );
		if ( empty( $row['name'] ) ) {
			$row['name'] = __( 'New dish', 'restaurant-menu-manager' );
			$row['slug'] = sanitize_title( $row['name'] );
		}
		if ( ! isset( $row['sort_order'] ) ) {
			$row['sort_order'] = (int) $wpdb->get_var( 'SELECT COALESCE(MAX(sort_order),0)+1 FROM ' . self::t( 'dishes' ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$row['created_at'] = self::now();
		$row['updated_at'] = self::now();
		$row['updated_by'] = get_current_user_id();
		$wpdb->insert( self::t( 'dishes' ), $row );
		$id = (int) $wpdb->insert_id;
		if ( $id ) {
			foreach ( array( 'price', 'price_child' ) as $f ) {
				if ( isset( $row[ $f ] ) && null !== $row[ $f ] ) {
					self::log_price( $id, $f, null, $row[ $f ], $source );
				}
			}
			self::register_dish_strings( $id, $row );
		}
		return $id;
	}

	/**
	 * Update a dish, logging price changes.
	 *
	 * @param int    $id     Id.
	 * @param array  $data   Data.
	 * @param string $source History source (manual|bulk|schedule|import).
	 * @param string $note   Note for history.
	 */
	public static function update_dish( $id, $data, $source = 'manual', $note = '' ) {
		global $wpdb;
		$old = self::dish( $id );
		if ( ! $old ) {
			return false;
		}
		$row = self::sanitize_dish( $data );
		if ( ! $row ) {
			return true;
		}
		if ( isset( $row['name'] ) && '' === $row['name'] ) {
			unset( $row['name'], $row['slug'] );
		}
		$row['updated_at'] = self::now();
		$row['updated_by'] = get_current_user_id();
		$wpdb->update( self::t( 'dishes' ), $row, array( 'id' => $id ) );

		foreach ( array( 'price', 'price_child' ) as $f ) {
			if ( array_key_exists( $f, $row ) ) {
				$o = $old[ $f ];
				$n = null === $row[ $f ] ? null : (float) $row[ $f ];
				if ( ( null === $o ) !== ( null === $n ) || ( null !== $o && abs( $o - $n ) > 0.001 ) ) {
					self::log_price( $id, $f, $o, $n, $source, $note );
				}
			}
		}
		self::register_dish_strings( $id, $row );
		return true;
	}

	/**
	 * WPML strings for a dish.
	 *
	 * @param int   $id  Id.
	 * @param array $row Row.
	 */
	protected static function register_dish_strings( $id, $row ) {
		foreach ( array( 'name', 'description', 'ingredients' ) as $f ) {
			if ( isset( $row[ $f ] ) ) {
				cmm_register_string( "dish_{$id}_{$f}", $row[ $f ] );
			}
		}
	}

	/**
	 * Delete a dish.
	 *
	 * @param int $id Id.
	 */
	public static function delete_dish( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'menu_items' ), array( 'dish_id' => $id ) );
		return (bool) $wpdb->delete( self::t( 'dishes' ), array( 'id' => $id ) );
	}

	/**
	 * Copy a dish (and its menu memberships).
	 *
	 * @param int $id Id.
	 * @return int New id.
	 */
	public static function copy_dish( $id ) {
		global $wpdb;
		$d = self::dish( $id );
		if ( ! $d ) {
			return 0;
		}
		$data = $d;
		unset( $data['id'], $data['slug'], $data['updated_at'] );
		/* translators: %s: dish name */
		$data['name']       = sprintf( __( '%s (copy)', 'restaurant-menu-manager' ), $d['name'] );
		$data['sort_order'] = $d['sort_order'];
		$new                = self::create_dish( $data );
		// Place right after the original.
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . self::t( 'dishes' ) . ' SET sort_order = sort_order + 1 WHERE sort_order > %d', $d['sort_order'] ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$wpdb->update( self::t( 'dishes' ), array( 'sort_order' => $d['sort_order'] + 1 ), array( 'id' => $new ) );
		self::set_dish_menus( $new, self::dish_menu_ids( $id ) );
		return $new;
	}

	/**
	 * Save dish order.
	 *
	 * @param array $ids Ordered ids (subset is fine – keeps relative positions).
	 */
	public static function reorder_dishes( $ids ) {
		global $wpdb;
		$ids = cmm_parse_ids( $ids );
		if ( ! $ids ) {
			return;
		}
		// Reuse the existing sort slots of these dishes so other dishes keep their place.
		$in    = implode( ',', $ids );
		$slots = $wpdb->get_col( 'SELECT sort_order FROM ' . self::t( 'dishes' ) . " WHERE id IN ($in) ORDER BY sort_order ASC, id ASC" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- $in holds whole numbers only (cmm_parse_ids()).
		$slots = array_map( 'intval', $slots );
		// Ensure slots are unique.
		for ( $i = 1, $n = count( $slots ); $i < $n; $i++ ) {
			if ( $slots[ $i ] <= $slots[ $i - 1 ] ) {
				$slots[ $i ] = $slots[ $i - 1 ] + 1;
			}
		}
		foreach ( $ids as $i => $id ) {
			if ( isset( $slots[ $i ] ) ) {
				$wpdb->update( self::t( 'dishes' ), array( 'sort_order' => $slots[ $i ] ), array( 'id' => $id ) );
			}
		}
	}

	/**
	 * Menus containing a dish.
	 *
	 * @param int $dish_id Dish id.
	 */
	public static function dish_menu_ids( $dish_id ) {
		global $wpdb;
		return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( 'SELECT menu_id FROM ' . self::t( 'menu_items' ) . ' WHERE dish_id = %d', $dish_id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Map dish_id => [menu ids].
	 */
	public static function all_dish_menus() {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT menu_id, dish_id FROM ' . self::t( 'menu_items' ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$out[ (int) $r['dish_id'] ][] = (int) $r['menu_id'];
		}
		return $out;
	}

	/**
	 * Set which menus a dish belongs to (keeps existing price overrides).
	 *
	 * @param int   $dish_id  Dish.
	 * @param array $menu_ids Menus.
	 */
	public static function set_dish_menus( $dish_id, $menu_ids ) {
		global $wpdb;
		// Only menus that exist (an id typed into a request would leave a row of nothing).
		$menu_ids = array_values( array_intersect( cmm_parse_ids( $menu_ids ), self::ids( 'menus' ) ) );
		$current  = self::dish_menu_ids( $dish_id );
		foreach ( array_diff( $current, $menu_ids ) as $m ) {
			$wpdb->delete( self::t( 'menu_items' ), array( 'menu_id' => $m, 'dish_id' => $dish_id ) );
		}
		foreach ( array_diff( $menu_ids, $current ) as $m ) {
			$wpdb->insert( self::t( 'menu_items' ), array( 'menu_id' => $m, 'dish_id' => $dish_id ) );
		}
	}

	/**
	 * Put one dish into one menu (with an own price in that menu, or null for
	 * the dish's own price) or take it out (false).
	 *
	 * @param int             $menu_id  Menu.
	 * @param int             $dish_id  Dish.
	 * @param float|null|bool $override Own price, null, or false = not in the menu.
	 */
	public static function set_menu_item( $menu_id, $dish_id, $override ) {
		global $wpdb;
		$table = self::t( 'menu_items' );
		if ( false === $override ) {
			$wpdb->delete( $table, array( 'menu_id' => $menu_id, 'dish_id' => $dish_id ) );
			return;
		}
		$sql = null === $override
			? $wpdb->prepare( "INSERT INTO $table (menu_id, dish_id, price_override) VALUES (%d, %d, NULL) ON DUPLICATE KEY UPDATE price_override = NULL", $menu_id, $dish_id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			: $wpdb->prepare( "INSERT INTO $table (menu_id, dish_id, price_override) VALUES (%d, %d, %f) ON DUPLICATE KEY UPDATE price_override = %f", $menu_id, $dish_id, (float) $override, (float) $override ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- prepared above.
	}

	/**
	 * Map menu_id => [ dish_id => own price or null ] for all menus.
	 */
	public static function all_menu_items() {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT menu_id, dish_id, price_override FROM ' . self::t( 'menu_items' ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$out[ (int) $r['menu_id'] ][ (int) $r['dish_id'] ] = null === $r['price_override'] ? null : (float) $r['price_override'];
		}
		return $out;
	}

	/* ---------------------------------------------------------------------
	 * Price groups
	 * ------------------------------------------------------------------- */

	/**
	 * Price groups keyed by id.
	 */
	public static function price_groups() {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT * FROM ' . self::t( 'price_groups' ) . ' ORDER BY name ASC', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$out[ (int) $r['id'] ] = array(
				'id'          => (int) $r['id'],
				'name'        => (string) $r['name'],
				'price'       => null === $r['price'] ? null : (float) $r['price'],
				'price_child' => null === $r['price_child'] ? null : (float) $r['price_child'],
				'price_unit'  => cmm_unit( $r['price_unit'] ),
				'description' => (string) $r['description'],
			);
		}
		return $out;
	}

	/**
	 * Save a price group.
	 *
	 * @param array $data Data.
	 * @param int   $id   Id.
	 */
	public static function save_price_group( $data, $id = 0 ) {
		global $wpdb;
		$row = array(
			'name'        => sanitize_text_field( isset( $data['name'] ) ? $data['name'] : '' ),
			'price'       => cmm_parse_decimal( isset( $data['price'] ) ? $data['price'] : null ),
			'price_child' => cmm_parse_decimal( isset( $data['price_child'] ) ? $data['price_child'] : null ),
			'price_unit'  => cmm_unit( isset( $data['price_unit'] ) ? $data['price_unit'] : 'person' ),
			'description' => sanitize_textarea_field( isset( $data['description'] ) ? $data['description'] : '' ),
		);
		if ( '' === $row['name'] ) {
			$row['name'] = __( 'Price group', 'restaurant-menu-manager' );
		}
		if ( $id ) {
			$wpdb->update( self::t( 'price_groups' ), $row, array( 'id' => $id ) );
			return (int) $id;
		}
		$wpdb->insert( self::t( 'price_groups' ), $row );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Delete price group (dishes fall back to their own price).
	 *
	 * @param int $id Id.
	 */
	public static function delete_price_group( $id ) {
		global $wpdb;
		$wpdb->update( self::t( 'dishes' ), array( 'price_group_id' => 0 ), array( 'price_group_id' => $id ) );
		return (bool) $wpdb->delete( self::t( 'price_groups' ), array( 'id' => $id ) );
	}

	/* ---------------------------------------------------------------------
	 * Menus
	 * ------------------------------------------------------------------- */

	/**
	 * Default menu rule settings.
	 */
	public static function default_menu_settings() {
		return array(
			'min_order_amount'  => 0,
			'children_enabled'  => 0,
			'discounts'         => array(),
			'upsell'            => 1,
			'image_id'          => 0, // Picture of the menu (the menus as pictures on the website).
			// A complex menu put together by the customer: [ { count, price } ] – choose that many of its
			// dishes for that price per person (see cmm_menu_choice()); empty: a set menu.
			'choice'            => array(),
		);
	}

	/**
	 * All menus.
	 */
	public static function menus() {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::t( 'menus' ) . ' ORDER BY sort_order ASC, name ASC', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return array_map( array( __CLASS__, 'prepare_menu' ), $rows ? $rows : array() );
	}

	/**
	 * Single menu by id or slug.
	 *
	 * @param int|string $id Id or slug.
	 */
	public static function menu( $id ) {
		global $wpdb;
		if ( is_numeric( $id ) ) {
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'menus' ) . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		} else {
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::t( 'menus' ) . ' WHERE slug = %s', sanitize_title( $id ) ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		return $row ? self::prepare_menu( $row ) : null;
	}

	/**
	 * Normalize menu row.
	 *
	 * @param array $row Row.
	 */
	public static function prepare_menu( $row ) {
		$settings = json_decode( (string) $row['settings'], true );
		return self::site_view(
			'menu',
			array(
			'id'                => (int) $row['id'],
			'parent_id'         => isset( $row['parent_id'] ) ? (int) $row['parent_id'] : 0,
			'name'              => (string) $row['name'],
			'slug'              => (string) $row['slug'],
			'description'       => (string) $row['description'],
			'status'            => 'published' === $row['status'] ? 'published' : 'draft',
			'menu_type'         => 'fixed' === $row['menu_type'] ? 'fixed' : 'alacarte',
			'fixed_price'       => null === $row['fixed_price'] ? null : (float) $row['fixed_price'],
			'fixed_price_child' => null === $row['fixed_price_child'] ? null : (float) $row['fixed_price_child'],
			'min_persons'       => (int) $row['min_persons'],
			'ordering'          => (int) $row['ordering'],
			'wpforms_id'        => (int) $row['wpforms_id'],
			'active_from'       => $row['active_from'] ? (string) $row['active_from'] : '',
			'active_to'         => $row['active_to'] ? (string) $row['active_to'] : '',
			// Only known keys: settings of removed features stay out of the way.
			'settings'          => array_intersect_key( wp_parse_args( is_array( $settings ) ? $settings : array(), self::default_menu_settings() ), self::default_menu_settings() ),
			'image_id'          => is_array( $settings ) && ! empty( $settings['image_id'] ) ? (int) $settings['image_id'] : 0,
			'image_url'         => is_array( $settings ) && ! empty( $settings['image_id'] ) ? (string) wp_get_attachment_image_url( (int) $settings['image_id'], 'medium' ) : '',
			'updated_at'        => (string) $row['updated_at'],
			)
		);
	}

	/**
	 * Sanitize menu rule settings.
	 *
	 * @param array $s Raw.
	 */
	public static function sanitize_menu_settings( $s ) {
		$s   = is_array( $s ) ? $s : array();
		$out = array();

		$out['min_order_amount']   = max( 0, (float) cmm_parse_decimal( isset( $s['min_order_amount'] ) ? $s['min_order_amount'] : 0 ) );
		$out['children_enabled']   = empty( $s['children_enabled'] ) ? 0 : 1;
		$out['upsell']             = empty( $s['upsell'] ) ? 0 : 1;
		$out['image_id']           = cmm_image_id( isset( $s['image_id'] ) ? $s['image_id'] : 0 );

		$discounts = array();
		$raw       = isset( $s['discounts'] ) ? $s['discounts'] : array();
		if ( is_string( $raw ) ) {
			// Text format: "50=5" per line (min persons = percent).
			$tmp = array();
			foreach ( preg_split( '/\r?\n/', $raw ) as $line ) {
				if ( preg_match( '/(\d+)\s*[=:]\s*([\d.,]+)/', $line, $m ) ) {
					$tmp[] = array( 'min_persons' => $m[1], 'percent' => $m[2] );
				}
			}
			$raw = $tmp;
		}
		foreach ( (array) $raw as $tier ) {
			$min = absint( isset( $tier['min_persons'] ) ? $tier['min_persons'] : 0 );
			$pct = (float) cmm_parse_decimal( isset( $tier['percent'] ) ? $tier['percent'] : 0 );
			if ( $min > 0 && $pct > 0 && $pct < 100 ) {
				$discounts[ $min ] = array( 'min_persons' => $min, 'percent' => $pct );
			}
		}
		ksort( $discounts );
		$out['discounts'] = array_values( $discounts );
		$out['choice']    = self::sanitize_choice( isset( $s['choice'] ) ? $s['choice'] : array() );
		return $out;
	}

	/**
	 * The choice of a complex menu (“choose 7, 8 or 9 dishes”): the numbers of
	 * dishes and their prices per person, from a list of { count, price } or
	 * text with one “7 = 440” per line. Sorted by the number; at most 20.
	 *
	 * @param mixed $raw Raw.
	 * @return array [ { count, price } ].
	 */
	public static function sanitize_choice( $raw ) {
		if ( is_string( $raw ) ) {
			$tmp = array();
			foreach ( preg_split( '/\r?\n/', $raw ) as $line ) {
				if ( preg_match( '/(\d+)\D+?([\d][\d\s.,]*)/u', $line, $m ) ) {
					$tmp[] = array( 'count' => $m[1], 'price' => preg_replace( '/\s+/', '', $m[2] ) );
				}
			}
			$raw = $tmp;
		}
		$out = array();
		foreach ( (array) $raw as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$count = absint( isset( $row['count'] ) ? $row['count'] : 0 );
			$price = cmm_parse_decimal( isset( $row['price'] ) ? $row['price'] : null );
			if ( $count > 0 && $count <= 200 && null !== $price && $price >= 0 ) {
				$out[ $count ] = array( 'count' => $count, 'price' => (float) $price );
			}
		}
		ksort( $out );
		return array_slice( array_values( $out ), 0, 20 );
	}

	/**
	 * Create or update a menu.
	 *
	 * @param array $data Data.
	 * @param int   $id   Id.
	 * @return int Id.
	 */
	public static function save_menu( $data, $id = 0 ) {
		global $wpdb;
		$row = array(
			'name'              => sanitize_text_field( isset( $data['name'] ) ? $data['name'] : '' ),
			'description'       => cmm_kses_rich( isset( $data['description'] ) ? $data['description'] : '' ),
			'status'            => ( isset( $data['status'] ) && 'published' === $data['status'] ) ? 'published' : 'draft',
			// A menu with menus inside it keeps its own prices (it can't become a complex menu).
			'menu_type'         => ( isset( $data['menu_type'] ) && 'fixed' === $data['menu_type'] && ! self::has_child_menus( $id ) ) ? 'fixed' : 'alacarte',
			'fixed_price'       => cmm_parse_decimal( isset( $data['fixed_price'] ) ? $data['fixed_price'] : null ),
			'fixed_price_child' => cmm_parse_decimal( isset( $data['fixed_price_child'] ) ? $data['fixed_price_child'] : null ),
			'min_persons'       => absint( isset( $data['min_persons'] ) ? $data['min_persons'] : 0 ),
			'ordering'          => isset( $data['ordering'] ) && empty( $data['ordering'] ) ? 0 : 1, // On unless turned off.
			'wpforms_id'        => absint( isset( $data['wpforms_id'] ) ? $data['wpforms_id'] : 0 ),
			'parent_id'         => self::valid_menu_parent( isset( $data['parent_id'] ) ? $data['parent_id'] : 0, $id ),
			'active_from'       => cmm_parse_date( isset( $data['active_from'] ) ? $data['active_from'] : '' ),
			'active_to'         => cmm_parse_date( isset( $data['active_to'] ) ? $data['active_to'] : '' ),
			'settings'          => wp_json_encode( self::sanitize_menu_settings( isset( $data['settings'] ) ? $data['settings'] : array() ) ),
			'updated_at'        => self::now(),
		);
		if ( '' === $row['name'] ) {
			$row['name'] = __( 'New menu', 'restaurant-menu-manager' );
		}
		$row['slug'] = self::unique_menu_slug( sanitize_title( $row['name'] ), $id );

		if ( $id ) {
			$wpdb->update( self::t( 'menus' ), $row, array( 'id' => $id ) );
		} else {
			$row['created_at'] = self::now();
			$wpdb->insert( self::t( 'menus' ), $row );
			$id = (int) $wpdb->insert_id;
		}
		cmm_register_string( "menu_{$id}_name", $row['name'] );
		cmm_register_string( "menu_{$id}_description", $row['description'] );
		return (int) $id;
	}

	/**
	 * Unique slug for menus.
	 *
	 * @param string $slug Slug.
	 * @param int    $id   Own id.
	 */
	protected static function unique_menu_slug( $slug, $id ) {
		global $wpdb;
		$slug = $slug ? $slug : 'meny';
		$base = $slug;
		$i    = 2;
		while ( $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::t( 'menus' ) . ' WHERE slug = %s AND id <> %d', $slug, $id ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$slug = $base . '-' . $i++;
		}
		return $slug;
	}

	/**
	 * Delete a menu.
	 *
	 * @param int $id Id.
	 */
	public static function delete_menu( $id ) {
		global $wpdb;
		$wpdb->delete( self::t( 'menu_items' ), array( 'menu_id' => $id ) );
		// Menus inside it become menus of their own.
		$wpdb->update( self::t( 'menus' ), array( 'parent_id' => 0 ), array( 'parent_id' => $id ) );
		return (bool) $wpdb->delete( self::t( 'menus' ), array( 'id' => $id ) );
	}

	/**
	 * A menu can be shown inside another menu (“Breakfasts” → “Classic breakfast”).
	 * Two levels only, and never inside a complex menu: the parent must be a
	 * menu of its own (not inside another) with its own prices
	 * and a menu that has menus inside it cannot go inside another one.
	 *
	 * @param int $parent Wanted parent menu id.
	 * @param int $id     Menu id (0 = new).
	 * @return int Parent id, or 0.
	 */
	public static function valid_menu_parent( $parent, $id ) {
		$parent = absint( $parent );
		$id     = absint( $id );
		if ( ! $parent || $parent === $id ) {
			return 0;
		}
		$p = self::menu( $parent );
		// Not inside a menu that is inside another one, and not inside a complex menu (one set for a price per person).
		if ( ! $p || $p['parent_id'] || 'fixed' === $p['menu_type'] ) {
			return 0;
		}
		if ( $id && self::has_child_menus( $id ) ) {
			return 0;
		}
		return $parent;
	}

	/**
	 * Are there menus inside this menu?
	 *
	 * @param int $id Menu id.
	 */
	public static function has_child_menus( $id ) {
		global $wpdb;
		return $id && (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::t( 'menus' ) . ' WHERE parent_id = %d', $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Copy a menu as draft.
	 *
	 * @param int $id Id.
	 */
	public static function copy_menu( $id ) {
		$m = self::menu( $id );
		if ( ! $m ) {
			return 0;
		}
		$data           = $m;
		/* translators: %s: menu name */
		$data['name']   = sprintf( __( '%s (copy)', 'restaurant-menu-manager' ), $m['name'] );
		$data['status'] = 'draft';
		$new            = self::save_menu( $data );
		self::set_menu_items( $new, self::menu_items( $id ) );
		return $new;
	}

	/**
	 * Menu items: dish_id => price_override|null.
	 *
	 * @param int $menu_id Menu.
	 */
	public static function menu_items( $menu_id ) {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT dish_id, price_override FROM ' . self::t( 'menu_items' ) . ' WHERE menu_id = %d', $menu_id ), ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$out[ (int) $r['dish_id'] ] = null === $r['price_override'] ? null : (float) $r['price_override'];
		}
		return $out;
	}

	/**
	 * Replace menu items.
	 *
	 * @param int   $menu_id Menu.
	 * @param array $items   dish_id => price_override|null.
	 */
	public static function set_menu_items( $menu_id, $items ) {
		global $wpdb;
		$wpdb->delete( self::t( 'menu_items' ), array( 'menu_id' => $menu_id ) );
		$dishes = array_flip( self::ids( 'dishes' ) );
		foreach ( (array) $items as $dish_id => $override ) {
			$dish_id = absint( $dish_id );
			if ( ! isset( $dishes[ $dish_id ] ) ) {
				continue; // Not a dish (any more).
			}
			$wpdb->insert(
				self::t( 'menu_items' ),
				array(
					'menu_id'        => $menu_id,
					'dish_id'        => $dish_id,
					'price_override' => null === $override ? null : (float) $override,
				)
			);
		}
	}

	/* ---------------------------------------------------------------------
	 * Price history
	 * ------------------------------------------------------------------- */

	/**
	 * Log a price change.
	 *
	 * @param int        $dish_id Dish.
	 * @param string     $field   price|price_child.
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
	 * Price history rows.
	 *
	 * @param int $dish_id Dish (0 = all).
	 * @param int $limit   Limit.
	 */
	public static function price_history( $dish_id = 0, $limit = 200 ) {
		global $wpdb;
		$t  = self::t( 'price_history' );
		$td = self::t( 'dishes' );
		if ( $dish_id ) {
			$sql = $wpdb->prepare( "SELECT h.*, d.name AS dish_name FROM $t h LEFT JOIN $td d ON d.id = h.dish_id WHERE h.dish_id = %d ORDER BY h.id DESC LIMIT %d", $dish_id, $limit ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} else {
			$sql = $wpdb->prepare( "SELECT h.*, d.name AS dish_name FROM $t h LEFT JOIN $td d ON d.id = h.dish_id ORDER BY h.id DESC LIMIT %d", $limit ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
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
