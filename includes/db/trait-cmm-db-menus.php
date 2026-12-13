<?php
/**
 * Data access: the menus, their dishes and the price groups.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_DB_Menus {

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

	/**
	 * Default menu rule settings.
	 */
	public static function default_menu_settings() {
		return array(
			'min_order_amount'  => 0,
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
}
