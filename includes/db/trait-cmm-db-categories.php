<?php
/**
 * Data access: the categories (and what the website shows of them).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_DB_Categories {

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
			'min_qty'        => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE min_qty IS NOT NULL" ),
			'price_groups'   => (int) $wpdb->get_var( "SELECT COUNT(*) FROM $d WHERE price_group_id > 0" ),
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
				'min_qty'      => array( 'min_qty' => null ),
				'price_groups' => array( 'price_group_id' => 0 ),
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
}
