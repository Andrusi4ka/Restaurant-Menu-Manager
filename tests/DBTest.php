<?php
/**
 * Data layer (CMM_DB).
 *
 * @package CateringMenuManager
 */

class DBTest extends RMM_TestCase {

	public function set_up() {
		parent::set_up();
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
	}

	public function tear_down() {
		$this->set_static( 'CMM_I18n', 'context', 'site' );
		parent::tear_down();
	}

	public function test_category_crud_and_tree() {
		$top = $this->category( array( 'name' => 'Mains <b>x</b>', 'description' => '<p>Hot</p><script>1</script>' ) );
		$sub = $this->category( array( 'name' => 'Fish', 'parent_id' => $top ) );
		$cat = CMM_DB::category( $top );
		$this->assertSame( 'Mains x', $cat['name'] );
		$this->assertStringStartsWith( '<p>Hot</p>', $cat['description'] ); // What is left of the script depends on the WordPress version.
		$this->assertStringNotContainsString( '<script', $cat['description'] );
		$this->assertSame( $top, CMM_DB::category( $sub )['parent_id'] );

		$tree = CMM_DB::category_tree();
		$this->assertSame( array( $top, $sub ), wp_list_pluck( $tree, 'id' ) );
		$this->assertSame( array( 0, 1 ), wp_list_pluck( $tree, 'depth' ) );

		// Only two levels, no self-parenting.
		$deep = $this->category( array( 'name' => 'Deep', 'parent_id' => $sub ) );
		$this->assertSame( 0, CMM_DB::category( $deep )['parent_id'] );
		CMM_DB::save_category( array( 'parent_id' => $top ), $top );
		$this->assertSame( 0, CMM_DB::category( $top )['parent_id'] );

		// A new category without a name gets one.
		$this->assertSame( 'New category', CMM_DB::category( CMM_DB::save_category( array() ) )['name'] );
		$this->assertNull( CMM_DB::category( 999999 ) );
	}

	public function test_deleting_a_category_moves_its_dishes_up() {
		$top  = $this->category();
		$sub  = $this->category( array( 'name' => 'Sub', 'parent_id' => $top ) );
		$dish = $this->dish( array( 'category_id' => $sub ) );
		$this->assertTrue( CMM_DB::delete_category( $sub ) );
		$this->assertSame( $top, CMM_DB::dish( $dish )['category_id'] );
		$this->assertFalse( CMM_DB::delete_category( $sub ) );
	}

	public function test_orphans_are_shown_at_the_end_of_the_tree() {
		global $wpdb;
		$a = $this->category( array( 'name' => 'A' ) );
		$b = $this->category( array( 'name' => 'B' ) );
		$wpdb->update( CMM_DB::t( 'categories' ), array( 'parent_id' => 99999 ), array( 'id' => $b ) );
		$this->assertSame( array( $a, $b ), wp_list_pluck( CMM_DB::category_tree(), 'id' ) );
	}

	public function test_reorder_categories_keeps_two_levels() {
		$a = $this->category( array( 'name' => 'A' ) );
		$b = $this->category( array( 'name' => 'B' ) );
		$c = $this->category( array( 'name' => 'C' ) );
		CMM_DB::reorder_categories(
			array(
				array( 'id' => $c, 'parent_id' => 0 ),
				array( 'id' => $a, 'parent_id' => $c ),
				array( 'id' => $b, 'parent_id' => $a ), // Under a subcategory: not allowed.
				array( 'id' => 0 ),
				'junk',
				array( 'id' => 777, 'parent_id' => 0 ), // Not a category.
			)
		);
		$this->assertSame( $c, CMM_DB::category( $a )['parent_id'] );
		$this->assertSame( 0, CMM_DB::category( $b )['parent_id'] );
		$this->assertSame( 1, CMM_DB::category( $c )['sort_order'] );
		$this->assertSame( 2, CMM_DB::category( $a )['sort_order'] );

		CMM_DB::reorder_categories( array( array( 'id' => $a, 'parent_id' => $a ) ) );
		$this->assertSame( 0, CMM_DB::category( $a )['parent_id'] );
		CMM_DB::reorder_categories( array( array( 'id' => $b, 'parent_id' => 4242 ) ) );
		$this->assertSame( 0, CMM_DB::category( $b )['parent_id'] );
	}

	public function test_dish_is_sanitized() {
		$id = $this->dish(
			array(
				'name'           => ' <i>Pasta</i> ',
				'description'    => '<p onclick="x()">Good</p>',
				'ingredients'    => "<b>flour</b>\nwater",
				'price'          => '129,50',
				'price_unit'     => 'bogus',
				'price_from'     => 'yes',
				'min_qty'        => '-2',
				'allergens'      => 'gluten,nope',
				'diets'          => array( 'vegan' ),
				'badges'         => 'new', // The markers are gone: ignored.
				'image_id'       => '12abc',
				'is_hidden'      => '',
				'available_from' => '1.6.2026',
				'available_to'   => 'later',
				'addons'         => '[{"name":"Cheese","price":"10","per":"order"},{"price":5},{"name":"Bread","price":"x"}]',
				'recommend_ids'  => '4,4,-1',
			)
		);
		$d = CMM_DB::dish( $id );
		$this->assertSame( 'Pasta', $d['name'] );
		$this->assertSame( '<p>Good</p>', $d['description'] );
		$this->assertSame( "flour\nwater", $d['ingredients'] );
		$this->assertSame( 129.5, $d['price'] );
		$this->assertArrayNotHasKey( 'price_child', $d, 'No children’s prices.' );
		$this->assertSame( 'person', $d['price_unit'] );
		$this->assertSame( 1, $d['price_from'] );
		$this->assertNull( $d['min_qty'] );
		$this->assertSame( array( 'gluten' ), $d['allergens'] );
		$this->assertSame( array( 'vegan', 'vegetarian' ), $d['diets'], 'Vegan is vegetarian too.' );
		$this->assertArrayNotHasKey( 'badges', $d );
		$this->assertSame( 0, $d['image_id'] );
		$this->assertSame( '2026-06-01', $d['available_from'] );
		$this->assertSame( '', $d['available_to'] );
		$this->assertEquals( array( array( 'name' => 'Cheese', 'price' => 10.0, 'per' => 'order' ), array( 'name' => 'Bread', 'price' => 0.0, 'per' => 'unit' ) ), $d['addons'] );
		$this->assertSame( array( 4 ), $d['recommend_ids'] );
		$this->assertSame( 'New dish', CMM_DB::dish( CMM_DB::create_dish( array() ) )['name'] );
		$this->assertCount( 30, CMM_DB::sanitize_addons( array_fill( 0, 40, array( 'name' => 'A' ) ) ) );
	}

	public function test_price_changes_are_logged() {
		$this->as_admin();
		$id = $this->dish( array( 'price' => '100' ) );
		CMM_DB::update_dish( $id, array( 'price' => '100.0001' ) ); // The same price.
		CMM_DB::update_dish( $id, array( 'price' => '120' ), 'bulk', 'Spring' );
		$h = CMM_DB::price_history( $id );
		$this->assertCount( 2, $h );
		$this->assertSame( 'bulk', $h[0]['source'] );
		$this->assertSame( 'Spring', $h[0]['note'] );
		$this->assertNotSame( 'System', $h[0]['user_name'] );
		$this->assertCount( 2, CMM_DB::price_history() );
		$this->assertSame( 'Bulk change', CMM_DB::source_label( 'bulk' ) );
		$this->assertSame( 'other', CMM_DB::source_label( 'other' ) );
		$this->assertFalse( CMM_DB::update_dish( 999999, array( 'price' => 1 ) ) );
		$this->assertTrue( CMM_DB::update_dish( $id, array( 'unknown' => 1 ) ) );
		CMM_DB::update_dish( $id, array( 'name' => '' ) );
		$this->assertSame( 'Soup', CMM_DB::dish( $id )['name'], 'An empty name keeps the old one.' );
	}

	public function test_copy_delete_and_reorder_dishes() {
		$menu = $this->menu();
		$a    = $this->dish( array( 'name' => 'A' ) );
		$b    = $this->dish( array( 'name' => 'B' ) );
		CMM_DB::set_dish_menus( $a, array( $menu ) );
		$copy = CMM_DB::copy_dish( $a );
		$this->assertSame( 'A (copy)', CMM_DB::dish( $copy )['name'] );
		$this->assertSame( array( $menu ), CMM_DB::dish_menu_ids( $copy ) );
		$order = wp_list_pluck( CMM_DB::dishes(), 'id' );
		$this->assertSame( array( $a, $copy, $b ), $order );
		$this->assertSame( 0, CMM_DB::copy_dish( 999999 ) );

		CMM_DB::reorder_dishes( array( $b, $a ) );
		$this->assertSame( array( $b, $copy, $a ), wp_list_pluck( CMM_DB::dishes(), 'id' ) );
		CMM_DB::reorder_dishes( array() );

		$this->assertTrue( CMM_DB::delete_dish( $a ) );
		$this->assertNull( CMM_DB::dish( $a ) );
		$this->assertSame( array( $copy ), array_keys( CMM_DB::menu_items( $menu ) ) );
		$this->assertSame( array( $b ), array_keys( CMM_DB::dishes_by_id( array( $b ) ) ) );
	}

	public function test_dish_menus_only_real_menus() {
		$m1 = $this->menu();
		$m2 = $this->menu( array( 'name' => 'Dinner' ) );
		$d  = $this->dish();
		CMM_DB::set_dish_menus( $d, array( $m1, 424242 ) );
		$this->assertSame( array( $m1 ), CMM_DB::dish_menu_ids( $d ) );
		CMM_DB::set_dish_menus( $d, "$m2" );
		$this->assertSame( array( $m2 ), CMM_DB::dish_menu_ids( $d ) );
		$this->assertSame( array( $d => array( $m2 ) ), CMM_DB::all_dish_menus() );
	}

	public function test_menu_items() {
		$m = $this->menu();
		$a = $this->dish();
		$b = $this->dish();
		CMM_DB::set_menu_items( $m, array( $a => null, $b => '99.5', 0 => 1, 888888 => null ) );
		$this->assertSame( array( $a => null, $b => 99.5 ), CMM_DB::menu_items( $m ) );
		CMM_DB::set_menu_item( $m, $a, 10.0 );
		CMM_DB::set_menu_item( $m, $b, null );
		$this->assertSame( array( $a => 10.0, $b => null ), CMM_DB::menu_items( $m ) );
		CMM_DB::set_menu_item( $m, $a, false );
		$this->assertSame( array( $m => array( $b => null ) ), CMM_DB::all_menu_items() );
	}

	public function test_menus() {
		$id = CMM_DB::save_menu(
			array(
				'name'        => 'Lunch',
				'description' => '<p>Daily</p><script>x</script>',
				'status'      => 'published',
				'menu_type'   => 'fixed',
				'fixed_price' => '350',
				'active_from' => '2026-01-01',
				'settings'    => array(
					'min_order_amount' => '500',
					'discounts'        => "10=5\n20: 10\nnonsense\n30=150",
					'image_id'         => 'x',
				),
			)
		);
		$m = CMM_DB::menu( $id );
		$this->assertSame( 'lunch', $m['slug'] );
		$this->assertStringStartsWith( '<p>Daily</p>', $m['description'] ); // What is left of the script depends on the WordPress version.
		$this->assertStringNotContainsString( '<script', $m['description'] );
		$this->assertSame( 'fixed', $m['menu_type'] );
		$this->assertSame( 350.0, $m['fixed_price'] );
		$this->assertSame( 1, $m['ordering'] );
		$this->assertEquals( 500, $m['settings']['min_order_amount'] );
		$this->assertEquals( array( array( 'min_persons' => 10, 'percent' => 5.0 ), array( 'min_persons' => 20, 'percent' => 10.0 ) ), $m['settings']['discounts'] );
		$this->assertSame( $id, CMM_DB::menu( 'lunch' )['id'] );

		$second = CMM_DB::save_menu( array( 'name' => 'Lunch' ) );
		$this->assertSame( 'lunch-2', CMM_DB::menu( $second )['slug'] );
		$this->assertSame( 'New menu', CMM_DB::menu( CMM_DB::save_menu( array( 'ordering' => 0 ) ) )['name'] );
		$this->assertSame( 'draft', CMM_DB::menu( $second )['status'] );

		$copy = CMM_DB::copy_menu( $id );
		$this->assertSame( 'Lunch (copy)', CMM_DB::menu( $copy )['name'] );
		$this->assertSame( 'draft', CMM_DB::menu( $copy )['status'] );
		$this->assertSame( 0, CMM_DB::copy_menu( 999999 ) );
		$this->assertCount( 4, CMM_DB::menus() );
	}

	public function test_menu_inside_menu() {
		$parent = $this->menu( array( 'name' => 'Breakfasts' ) );
		$child  = $this->menu( array( 'name' => 'Classic', 'parent_id' => $parent ) );
		$this->assertSame( $parent, CMM_DB::menu( $child )['parent_id'] );
		$this->assertTrue( CMM_DB::has_child_menus( $parent ) );
		$this->assertFalse( CMM_DB::has_child_menus( 0 ) );

		// Not inside a menu that is inside another; not inside itself or a complex menu.
		$this->assertSame( 0, CMM_DB::valid_menu_parent( $child, 0 ) );
		$this->assertSame( 0, CMM_DB::valid_menu_parent( $parent, $parent ) );
		$fixed = $this->menu( array( 'menu_type' => 'fixed' ) );
		$this->assertSame( 0, CMM_DB::valid_menu_parent( $fixed, 0 ) );
		$this->assertSame( 0, CMM_DB::valid_menu_parent( $child, $parent ) );
		$this->assertSame( 0, CMM_DB::valid_menu_parent( 999999, 0 ) );
		// A menu with menus inside it cannot go inside another, nor become complex.
		$other = $this->menu( array( 'name' => 'Other' ) );
		$this->assertSame( 0, CMM_DB::valid_menu_parent( $other, $parent ) );
		CMM_DB::save_menu( array( 'name' => 'Breakfasts', 'menu_type' => 'fixed' ), $parent );
		$this->assertSame( 'alacarte', CMM_DB::menu( $parent )['menu_type'] );

		$this->assertTrue( CMM_DB::delete_menu( $parent ) );
		$this->assertSame( 0, CMM_DB::menu( $child )['parent_id'], 'Menus inside become menus of their own.' );
	}

	public function test_price_groups() {
		$g = CMM_DB::save_price_group( array( 'name' => '', 'price' => '199', 'price_unit' => 'piece' ) );
		$this->assertSame( 'Price group', CMM_DB::price_groups()[ $g ]['name'] );
		CMM_DB::save_price_group( array( 'name' => 'Cakes', 'price' => '250' ), $g );
		$this->assertSame( 250.0, CMM_DB::price_groups()[ $g ]['price'] );
		$d = $this->dish( array( 'price_group_id' => $g ) );
		$this->assertTrue( CMM_DB::delete_price_group( $g ) );
		$this->assertSame( 0, CMM_DB::dish( $d )['price_group_id'] );
	}

	public function test_website_does_not_see_features_turned_off() {
		$img  = $this->image();
		$id   = $this->dish( array( 'description' => 'Text', 'allergens' => 'egg', 'diets' => 'vegan', 'image_id' => $img, 'available_from' => '2026-01-01' ) );
		$cat  = $this->category( array( 'recommend_ids' => array( $id ) ) );
		$menu = $this->menu( array( 'description' => 'Menu text', 'menu_type' => 'fixed', 'active_to' => '2030-01-01', 'settings' => array( 'image_id' => $img ) ) );
		$off  = array();
		foreach ( array_keys( cmm_features() ) as $k ) {
			$off[ 'feat_' . $k ] = 0;
		}
		$this->settings( $off );

		// The admin sees everything.
		$this->assertSame( 'Text', CMM_DB::dish( $id )['description'] );

		$this->set_static( 'CMM_I18n', 'context', 'site' );
		$d = CMM_DB::dish( $id );
		$this->assertSame( '', $d['description'] );
		$this->assertSame( array(), $d['allergens'] );
		$this->assertSame( array(), $d['diets'] );
		$this->assertSame( 0, $d['image_id'] );
		$this->assertSame( '', $d['available_from'] );
		$this->assertSame( array(), CMM_DB::category( $cat )['recommend_ids'] );
		$m = CMM_DB::menu( $menu );
		$this->assertSame( '', $m['description'] );
		$this->assertSame( 'alacarte', $m['menu_type'] );
		$this->assertSame( 0, $m['image_id'] );
		$this->assertSame( 0, $m['settings']['image_id'] );
		$this->assertSame( '', $m['active_to'] );
	}

	public function test_feature_usage_and_ids() {
		$a = $this->dish( array( 'description' => 'x', 'addons' => array( array( 'name' => 'A' ) ) ) );
		$this->dish();
		$this->menu( array( 'menu_type' => 'fixed' ) );
		$use = CMM_DB::feature_usage();
		$this->assertSame( 1, $use['description'] );
		$this->assertArrayNotHasKey( 'price_child', $use );
		$this->assertSame( 1, $use['addons'] );
		$this->assertSame( 1, $use['menu_complex'] );
		$this->assertSame( 0, $use['menu_image'] );
		$this->assertCount( 2, CMM_DB::ids( 'dishes' ) );
		$this->assertContains( $a, CMM_DB::ids( 'dishes' ) );
		$this->assertSame( current_time( 'mysql' ), CMM_DB::now() );
	}

	public function test_the_markers_column_is_dropped() {
		global $wpdb;
		$t = $wpdb->prefix . 'cmm_dishes';
		$this->assertNull( $wpdb->get_var( "SHOW COLUMNS FROM $t LIKE 'badges'" ), 'Not in a new table.' );
		$wpdb->query( "ALTER TABLE $t ADD COLUMN badges varchar(255) NOT NULL DEFAULT ''" );
		CMM_Install::drop_old_columns();
		$this->assertNull( $wpdb->get_var( "SHOW COLUMNS FROM $t LIKE 'badges'" ), 'An old table loses it.' );
		CMM_Install::drop_old_columns(); // Again: nothing to do, no error.
		$this->assertSame( '', $wpdb->last_error );
	}}
