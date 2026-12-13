<?php
/**
 * Data access: the dishes and the menus they are in.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_DB_Dishes {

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
			'price_unit'     => cmm_unit( $row['price_unit'] ),
			'price_from'     => (int) $row['price_from'],
			'min_qty'        => null === $row['min_qty'] ? null : (float) $row['min_qty'],
			'allergens'      => cmm_parse_keys( $row['allergens'], cmm_allergens() ),
			'diets'          => cmm_parse_keys( $row['diets'], cmm_diets() ),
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
			if ( isset( $row['price'] ) && null !== $row['price'] ) {
				self::log_price( $id, 'price', null, $row['price'], $source );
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

		if ( array_key_exists( 'price', $row ) ) {
			$o = $old['price'];
			$n = null === $row['price'] ? null : (float) $row['price'];
			if ( ( null === $o ) !== ( null === $n ) || ( null !== $o && abs( $o - $n ) > 0.001 ) ) {
				self::log_price( $id, 'price', $o, $n, $source, $note );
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
}
