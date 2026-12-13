<?php
/**
 * The demo menu of the preview: its pictures (files of the plugin, shown as
 * if they were in the media library) and its dishes, categories and menus in
 * temporary tables (CMM_DB::$swap).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Preview_Demo {

	/**
	 * The pictures in assets/preview, in the order of their ids.
	 *
	 * @return string[]
	 */
	public static function picture_names() {
		return array( 'soup', 'bread', 'salad', 'salmon', 'steak', 'pasta', 'cake', 'icecream', 'coffee', 'lemonade', 'tapas' );
	}

	/**
	 * Attachment id of a demo picture.
	 *
	 * @param string $name Name (picture_names()).
	 * @return int
	 */
	public static function picture( $name ) {
		$i = array_search( $name, self::picture_names(), true );
		return false === $i ? 0 : self::PICS + $i + 1;
	}

	/**
	 * Name of a demo picture by its id ('' = not one).
	 *
	 * @param int $id Attachment id.
	 * @return string
	 */
	protected static function picture_name( $id ) {
		$names = self::picture_names();
		$i     = (int) $id - self::PICS - 1;
		return $i >= 0 && isset( $names[ $i ] ) ? $names[ $i ] : '';
	}

	/**
	 * The demo pictures as attachments, only for this page: their posts and
	 * meta in the object cache (a short time, ids nothing else uses), their
	 * address in the plugin.
	 */
	protected static function pictures_on() {
		foreach ( self::picture_names() as $name ) {
			$id   = self::picture( $name );
			$file = 'rmm-preview/' . $name . '.webp';
			wp_cache_set(
				$id,
				(object) array(
					'ID'             => $id,
					'post_author'    => 0,
					'post_title'     => $name,
					'post_name'      => 'rmm-preview-' . $name,
					'post_status'    => 'inherit',
					'post_type'      => 'attachment',
					'post_mime_type' => 'image/webp',
					'post_parent'    => 0,
					'post_content'   => '',
					'post_excerpt'   => '',
					'filter'         => 'raw',
				),
				'posts',
				300
			);
			wp_cache_set(
				$id,
				array(
					'_wp_attached_file'       => array( $file ),
					'_wp_attachment_metadata' => array(
						serialize( // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize -- the meta cache holds the values as stored.
							array(
								'width'  => 800,
								'height' => 600,
								'file'   => $file,
								'sizes'  => array(),
							)
						),
					),
				),
				'post_meta',
				300
			);
		}
		add_filter( 'wp_get_attachment_url', array( __CLASS__, 'picture_url' ), 10, 2 );
	}

	/**
	 * Address of a demo picture.
	 *
	 * @param string $url Address.
	 * @param int    $id  Attachment id.
	 * @return string
	 */
	public static function picture_url( $url, $id ) {
		$name = self::picture_name( $id );
		return $name ? CMM_URL . 'assets/preview/' . $name . '.webp' : $url;
	}

	/**
	 * The demo dishes, categories and menus in temporary tables, used instead
	 * of the real ones (CMM_DB::$swap) until demo_off().
	 *
	 * @return bool Made (false: the server does not allow temporary tables).
	 */
	protected static function demo_on() {
		if ( ! self::demo_tables() ) {
			return false;
		}
		global $wpdb;
		$map  = CMM_DB::$swap;
		$data = self::demo_data();
		$now  = current_time( 'mysql' );
		foreach ( $data['categories'] as $i => $c ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$map['categories'],
				array(
					'id'          => $c[0],
					'parent_id'   => $c[1],
					'name'        => $c[2],
					'slug'        => sanitize_title( $c[2] ),
					'description' => $c[3],
					'image_id'    => self::picture( $c[4] ),
					'sort_order'  => $i,
					'created_at'  => $now,
				)
			);
		}
		foreach ( $data['dishes'] as $i => $d ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$map['dishes'],
				array(
					'id'          => $d[0],
					'category_id' => $d[1],
					'name'        => $d[2],
					'slug'        => sanitize_title( $d[2] ),
					'description' => $d[3],
					'ingredients' => $d[4],
					'price'       => $d[5],
					'price_unit'  => $d[6],
					'diets'       => $d[7],
					'allergens'   => $d[8],
					'image_id'    => self::picture( $d[9] ),
					'sort_order'  => $i,
					'created_at'  => $now,
					'updated_at'  => $now,
				)
			);
		}
		self::demo_menus( $data['menus'], $map, $now );
		return true;
	}

	/**
	 * The temporary tables of the demo, used instead of the real ones (CMM_DB::$swap).
	 *
	 * @return bool Made (false: the server does not allow temporary tables; the real ones stay).
	 */
	protected static function demo_tables() {
		global $wpdb;
		$map   = array();
		$quiet = $wpdb->suppress_errors( true );
		foreach ( array( 'categories', 'dishes', 'menus', 'menu_items' ) as $t ) {
			$tmp = $wpdb->prefix . 'cmmpv_' . $t;
			$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS `' . $tmp . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
			if ( false === $wpdb->query( 'CREATE TEMPORARY TABLE `' . $tmp . '` LIKE `' . CMM_DB::t( $t ) . '`' ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
				CMM_DB::$swap = $map;
				self::demo_off();
				$wpdb->suppress_errors( $quiet );
				return false;
			}
			$map[ $t ] = $tmp;
		}
		$wpdb->suppress_errors( $quiet );
		CMM_DB::$swap = $map;
		return true;
	}

	/**
	 * The demo menus and the dishes in them.
	 *
	 * @param array  $menus demo_data() menus.
	 * @param array  $map   Table => its temporary table.
	 * @param string $now   The time (MySQL).
	 */
	protected static function demo_menus( $menus, $map, $now ) {
		global $wpdb;
		foreach ( $menus as $i => $m ) {
			$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$map['menus'],
				array(
					'id'          => $m['id'],
					'name'        => $m['name'],
					'slug'        => sanitize_title( $m['name'] ),
					'description' => $m['description'],
					'status'      => 'published',
					'menu_type'   => $m['type'],
					'fixed_price' => $m['price'],
					'min_persons' => $m['min'],
					'ordering'    => 1,
					'settings'    => wp_json_encode(
						array(
							'image_id' => self::picture( $m['image'] ),
							'choice'   => $m['choice'],
						)
					),
					'sort_order'  => $i,
					'created_at'  => $now,
					'updated_at'  => $now,
				)
			);
			foreach ( $m['items'] as $dish => $own ) {
				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
					$map['menu_items'],
					array(
						'menu_id'        => $m['id'],
						'dish_id'        => $dish,
						'price_override' => $own,
					)
				);
			}
		}
	}

	/**
	 * Back to the real tables; the temporary ones are dropped.
	 */
	protected static function demo_off() {
		global $wpdb;
		foreach ( CMM_DB::$swap as $tmp ) {
			$wpdb->query( 'DROP TEMPORARY TABLE IF EXISTS `' . $tmp . '`' ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery
		}
		CMM_DB::$swap = array();
	}

	/**
	 * The demo menus, in the language of the website: a menu with categories
	 * (one with sub-categories), a shorter one with an own price, and a complex
	 * menu the customer puts together.
	 *
	 * @return array categories: [ id, parent, name, description, picture ];
	 *               dishes: [ id, category, name, description, ingredients, price, unit, diets, allergens, picture ];
	 *               menus: [ id, name, description, type, price, min, choice, image, items ].
	 */
	public static function demo_data() {
		$categories = array(
			array( 1, 0, __( 'Starters', 'restaurant-menu-manager' ), __( 'Small dishes to start the meal.', 'restaurant-menu-manager' ), 'soup' ),
			array( 2, 0, __( 'Main courses', 'restaurant-menu-manager' ), __( 'Made from scratch every day.', 'restaurant-menu-manager' ), 'steak' ),
			array( 3, 2, __( 'Fish', 'restaurant-menu-manager' ), '', 'salmon' ),
			array( 4, 2, __( 'Meat', 'restaurant-menu-manager' ), '', 'steak' ),
			array( 5, 0, __( 'Desserts', 'restaurant-menu-manager' ), __( 'Something sweet to finish.', 'restaurant-menu-manager' ), 'cake' ),
			array( 6, 0, __( 'Drinks', 'restaurant-menu-manager' ), '', 'coffee' ),
		);
		// Most per portion (they follow the number of persons), some per piece: with − 1 + by “Add” when it is on.
		$dishes     = array(
			array( 1, 1, __( 'Tomato soup', 'restaurant-menu-manager' ), __( 'Creamy soup of roasted tomatoes with fresh basil.', 'restaurant-menu-manager' ), __( 'Tomatoes, cream, onion, garlic, basil', 'restaurant-menu-manager' ), 129, 'portion', 'vegetarian,glutenfree', 'melk,selleri', 'soup' ),
			array( 2, 1, __( 'Bruschetta', 'restaurant-menu-manager' ), __( 'Toasted bread with tomatoes, garlic and olive oil.', 'restaurant-menu-manager' ), __( 'Bread, tomatoes, garlic, olive oil, basil', 'restaurant-menu-manager' ), 99, 'piece', 'vegan', 'gluten', 'bread' ),
			array( 3, 1, __( 'Caesar salad', 'restaurant-menu-manager' ), __( 'Crisp lettuce, croutons and parmesan with our own dressing.', 'restaurant-menu-manager' ), __( 'Romaine lettuce, croutons, parmesan, anchovies, egg', 'restaurant-menu-manager' ), 149, 'portion', '', 'gluten,egg,fisk,melk', 'salad' ),
			array( 11, 1, __( 'Tapas board', 'restaurant-menu-manager' ), __( 'Olives, cheese, ham and bread to share.', 'restaurant-menu-manager' ), __( 'Olives, cheese, cured ham, bread, tomatoes', 'restaurant-menu-manager' ), 189, 'piece', '', 'gluten,melk', 'tapas' ),
			array( 4, 3, __( 'Baked salmon', 'restaurant-menu-manager' ), __( 'Oven-baked salmon with green asparagus and lemon.', 'restaurant-menu-manager' ), __( 'Salmon, asparagus, potatoes, lemon, butter', 'restaurant-menu-manager' ), 289, 'portion', 'glutenfree', 'fisk,melk', 'salmon' ),
			array( 5, 4, __( 'Beef steak', 'restaurant-menu-manager' ), __( 'Grilled steak with fries and herb butter.', 'restaurant-menu-manager' ), __( 'Beef, potatoes, butter, rosemary', 'restaurant-menu-manager' ), 349, 'portion', 'glutenfree', 'melk', 'steak' ),
			array( 6, 4, __( 'Pasta carbonara', 'restaurant-menu-manager' ), __( 'Spaghetti with bacon, egg yolk and parmesan.', 'restaurant-menu-manager' ), __( 'Spaghetti, bacon, egg, parmesan, black pepper', 'restaurant-menu-manager' ), 219, 'portion', '', 'gluten,egg,melk', 'pasta' ),
			array( 7, 5, __( 'Chocolate cake', 'restaurant-menu-manager' ), __( 'Rich chocolate cake with fresh raspberries.', 'restaurant-menu-manager' ), __( 'Chocolate, butter, eggs, flour, raspberries', 'restaurant-menu-manager' ), 119, 'piece', 'vegetarian', 'gluten,egg,melk,notter', 'cake' ),
			array( 8, 5, __( 'Ice cream', 'restaurant-menu-manager' ), __( 'Three scoops: vanilla, strawberry and chocolate.', 'restaurant-menu-manager' ), __( 'Milk, cream, sugar, strawberries, cocoa', 'restaurant-menu-manager' ), 89, 'portion', 'vegetarian,glutenfree', 'melk', 'icecream' ),
			array( 9, 6, __( 'Cappuccino', 'restaurant-menu-manager' ), __( 'Espresso with steamed milk.', 'restaurant-menu-manager' ), __( 'Espresso, milk', 'restaurant-menu-manager' ), 45, 'piece', 'vegetarian,glutenfree', 'melk', 'coffee' ),
			array( 10, 6, __( 'Homemade lemonade', 'restaurant-menu-manager' ), __( 'Fresh lemons, mint and a little sugar.', 'restaurant-menu-manager' ), __( 'Lemons, mint, sugar, water', 'restaurant-menu-manager' ), 59, 'piece', 'vegan,glutenfree,lactosefree', '', 'lemonade' ),
		);
		$all        = array_fill_keys( wp_list_pluck( $dishes, 0 ), null );
		$menus      = array(
			array(
				'id'          => 1,
				'name'        => __( 'Dinner', 'restaurant-menu-manager' ),
				'description' => __( 'Our evening menu with seasonal dishes.', 'restaurant-menu-manager' ),
				'type'        => 'alacarte',
				'price'       => null,
				'min'         => 0,
				'choice'      => array(),
				'image'       => 'steak',
				'items'       => $all,
			),
			array(
				'id'          => 2,
				'name'        => __( 'Lunch', 'restaurant-menu-manager' ),
				'description' => __( 'Served every day from 11 to 15.', 'restaurant-menu-manager' ),
				'type'        => 'alacarte',
				'price'       => null,
				'min'         => 0,
				'choice'      => array(),
				'image'       => 'salad',
				'items'       => array(
					1  => null,
					3  => null,
					6  => 189,
					9  => null,
					10 => null,
				),
			),
			array(
				'id'          => 3,
				'name'        => __( 'Tapas for the table', 'restaurant-menu-manager' ),
				'description' => __( 'Choose your favourites – for 4 persons or more.', 'restaurant-menu-manager' ),
				'type'        => 'fixed',
				'price'       => 395,
				'min'         => 4,
				'choice'      => array(
					array(
						'count' => 3,
						'price' => 345,
					),
					array(
						'count' => 5,
						'price' => 445,
					),
				),
				'image'       => 'tapas',
				'items'       => array(
					11 => null,
					2  => null,
					3  => null,
					4  => null,
					8  => null,
				),
			),
		);
		return compact( 'categories', 'dishes', 'menus' );
	}
}
