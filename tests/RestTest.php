<?php
/**
 * REST API (CMM_REST).
 *
 * @package CateringMenuManager
 */

class RestTest extends RMM_TestCase {

	public function set_up() {
		parent::set_up();
		do_action( 'rest_api_init' );
	}

	public function test_admin_routes_need_the_capability() {
		$this->assertSame( 401, $this->rest( 'GET', '/admin/data' )->get_status() );
		self::factory()->user->create( array( 'role' => 'subscriber' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$this->assertSame( 403, $this->rest( 'POST', '/dishes', array( 'name' => 'X' ) )->get_status() );
		$this->as_manager();
		$this->assertSame( 200, $this->rest( 'GET', '/admin/data' )->get_status() );
	}

	public function test_admin_data() {
		$this->as_admin();
		$cat  = $this->category();
		$dish = $this->dish( array( 'category_id' => $cat ) );
		$menu = $this->menu( array(), array( $dish => null ) );
		$data = $this->rest( 'GET', '/admin/data' )->get_data();
		$this->assertSame( $cat, $data['categories'][0]['id'] );
		$this->assertSame( array( $menu ), $data['dishes'][0]['menu_ids'] );
		$this->assertSame( 'Lunch', $data['menus'][0]['name'] );
		$full = (array) CMM_REST::menus_full();
		$this->assertArrayHasKey( $menu, $full );
	}

	public function test_categories() {
		$this->as_admin();
		$r = $this->rest( 'POST', '/categories', array( 'name' => 'Desserts' ) )->get_data();
		$id = $r['category']['id'];
		$this->assertSame( 'Desserts', $r['category']['name'] );
		$this->rest( 'POST', "/categories/$id", array( 'name' => 'Sweets' ) );
		$this->assertSame( 'Sweets', CMM_DB::category( $id )['name'] );
		$this->assertSame( 404, $this->rest( 'POST', '/categories/999999', array( 'name' => 'x' ) )->get_status() );
		$b = $this->category( array( 'name' => 'B' ) );
		$this->rest( 'POST', '/categories/order', array( 'items' => array( array( 'id' => $b ), array( 'id' => $id ) ) ) );
		$this->assertSame( 1, CMM_DB::category( $b )['sort_order'] );
		$this->rest( 'POST', "/categories/$id/delete" );
		$this->assertNull( CMM_DB::category( $id ) );
	}

	public function test_dishes() {
		$this->as_admin();
		$menu = $this->menu();
		$r    = $this->rest( 'POST', '/dishes', array( 'name' => 'Stew', 'price' => '199', 'menu_ids' => array( $menu ) ) );
		$id   = $r->get_data()['dish']['id'];
		$this->assertSame( array( $menu ), $r->get_data()['dish']['menu_ids'] );

		$this->rest( 'POST', "/dishes/$id", array( 'price' => '210', 'menu_ids' => array() ) );
		$this->assertSame( 210.0, CMM_DB::dish( $id )['price'] );
		$this->assertSame( array(), CMM_DB::dish_menu_ids( $id ) );
		$this->assertSame( 404, $this->rest( 'POST', '/dishes/999999', array( 'name' => 'x' ) )->get_status() );

		$copy = $this->rest( 'POST', "/dishes/$id/copy" )->get_data();
		$this->assertCount( 2, $copy['dishes'] );
		$this->assertSame( 404, $this->rest( 'POST', '/dishes/999999/copy' )->get_status() );

		$this->rest( 'POST', '/dishes/order', array( 'ids' => array( $copy['dish']['id'], $id ) ) );
		$this->assertSame( array( $copy['dish']['id'], $id ), wp_list_pluck( CMM_DB::dishes(), 'id' ) );

		$hist = $this->rest( 'GET', "/dishes/$id/history" )->get_data();
		$this->assertCount( 2, $hist['history'] );
		$this->assertSame( array(), $hist['pending'] );

		$this->rest( 'POST', "/dishes/$id/delete" );
		$this->assertNull( CMM_DB::dish( $id ) );
	}

	public function test_required_fields_are_checked_for_the_whole_window() {
		$this->as_admin();
		$this->settings( array( 'req_price' => 1, 'req_description' => 1 ) );
		$r = $this->rest( 'POST', '/dishes', array( 'name' => 'X', 'full' => 1 ) );
		$this->assertSame( 400, $r->get_status() );
		$this->assertSame( 'cmm_required', $r->get_data()['code'] );
		$this->assertSame( array( 'Price', 'Description' ), $r->get_data()['data']['fields'] );
		// A change of one value (Excel, order, visibility) is not checked.
		$this->assertSame( 200, $this->rest( 'POST', '/dishes', array( 'name' => 'X' ) )->get_status() );
		$id = $this->dish();
		$this->assertSame( 400, $this->rest( 'POST', "/dishes/$id", array( 'full' => 1 ) )->get_status() );
		$this->settings( array( 'req_menu_dishes' => 1 ) );
		$this->assertSame( 400, $this->rest( 'POST', '/menus', array( 'name' => 'M', 'full' => 1 ) )->get_status() );
	}

	public function test_bulk_update_from_excel() {
		$this->as_admin();
		$a   = $this->dish();
		$out = $this->rest(
			'POST',
			'/dishes/bulk',
			array(
				'rows' => array(
					array( 'id' => $a, 'price' => '111' ),
					array( 'name' => 'New one', 'price' => '5' ),
					'junk',
				),
			)
		)->get_data();
		$this->assertCount( 2, $out['dishes'] );
		$this->assertSame( 111.0, CMM_DB::dish( $a )['price'] );
		$this->assertCount( 2, CMM_DB::dishes() );
	}

	public function test_scheduled_price_of_a_dish() {
		$this->as_admin();
		$id = $this->dish();
		$this->assertSame( 400, $this->rest( 'POST', "/dishes/$id/schedule", array( 'price' => '', 'date' => '' ) )->get_status() );
		$this->assertSame( 400, $this->rest( 'POST', "/dishes/$id/schedule", array( 'price' => '150', 'date' => '2000-01-01' ) )->get_status() );
		$r = $this->rest( 'POST', "/dishes/$id/schedule", array( 'price' => '150', 'date' => '2999-01-01', 'time' => '10:00', 'note' => 'New year' ) );
		$this->assertSame( 200, $r->get_status() );
		$this->assertCount( 1, $r->get_data()['pending'] );
		$this->assertStringContainsString( 'New price', $r->get_data()['pending'][0]['change'] );
	}

	public function test_a_menu_put_together_saved_from_the_menu_window() {
		$this->as_admin();
		$dish = $this->dish();
		// Complex, no price per person but a choice: saved, the price per person the lowest of the choice.
		$id = $this->rest( 'POST', '/menus', array( 'name' => 'Tapas', 'menu_type' => 'fixed', 'fixed_price' => '', 'choice' => "8 = 485\n7 = 440\n9 = 525", 'items' => array( $dish => '' ) ) )->get_data()['id'];
		$m  = CMM_DB::menu( $id );
		$this->assertSame( 'fixed', $m['menu_type'] );
		$this->assertSame( 440.0, $m['fixed_price'] );
		$this->assertSame( array( 7, 8, 9 ), wp_list_pluck( $m['settings']['choice'], 'count' ) );
		// Emptied: a set menu again; other settings kept.
		$this->rest( 'POST', "/menus/$id", array( 'name' => 'Tapas', 'menu_type' => 'fixed', 'fixed_price' => '500', 'choice' => '', 'items' => array( $dish => '' ) ) );
		$m = CMM_DB::menu( $id );
		$this->assertSame( array(), $m['settings']['choice'] );
		$this->assertSame( 500.0, $m['fixed_price'] );
		$this->assertSame( array(), cmm_menu_choice( $m ) );
	}

	public function test_menus() {
		$this->as_admin();
		$dish = $this->dish();
		$id   = $this->rest( 'POST', '/menus', array( 'name' => 'Dinner', 'published' => 1, 'items' => array( $dish => '', 999 => '5' ), 'image_id' => 0 ) )->get_data()['id'];
		$m    = CMM_DB::menu( $id );
		$this->assertSame( 'published', $m['status'] );
		$this->assertSame( 1, $m['ordering'] );
		$this->assertSame( array( $dish => null ), CMM_DB::menu_items( $id ) );

		$this->rest( 'POST', "/menus/$id", array( 'name' => 'Dinner', 'items' => array( $dish => '99,5' ) ) );
		$this->assertSame( 'draft', CMM_DB::menu( $id )['status'] );
		$this->assertSame( array( $dish => 99.5 ), CMM_DB::menu_items( $id ) );

		$got = $this->rest( 'GET', "/menus/$id" )->get_data();
		$this->assertSame( 'Dinner', $got['name'] );
		$this->assertSame( 404, $this->rest( 'GET', '/menus/999999' )->get_status() );
		$this->assertSame( 404, $this->rest( 'POST', '/menus/999999', array( 'name' => 'x' ) )->get_status() );
		$this->assertSame( 404, $this->rest( 'POST', '/menus/999999/delete' )->get_status() );
		$this->assertSame( $id, $this->rest( 'POST', "/menus/$id/delete" )->get_data()['deleted'] );
		$this->assertNull( CMM_DB::menu( $id ) );
	}

	public function test_prices_page() {
		$this->as_admin();
		$a = $this->dish( array( 'price' => 100 ) );
		$b = $this->dish( array( 'price' => 200, 'price_unit' => 'request' ) );

		$data = $this->rest( 'GET', '/prices/data' )->get_data();
		$this->assertCount( 2, $data['dishes'] );
		$this->assertNull( $data['last'] );

		$this->assertSame( 400, $this->rest( 'POST', '/prices/preview', array( 'value' => '' ) )->get_status() );
		$prev = $this->rest( 'POST', '/prices/preview', array( 'value' => '10', 'direction' => 'up', 'unit' => 'percent', 'scope' => 'all' ) )->get_data();
		$this->assertCount( 1, $prev['rows'], 'Price on request is left out.' );
		$this->assertSame( 110.0, $prev['rows'][0]['new'] );

		$r = $this->rest( 'POST', '/prices/apply', array( 'value' => '10', 'direction' => 'up', 'unit' => 'percent', 'scope' => 'all' ) )->get_data();
		$this->assertSame( '1 price changed.', $r['message'] );
		$this->assertSame( 110.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( 1, $r['last']['count'] );
		$this->assertSame( 400, $this->rest( 'POST', '/prices/apply', array() )->get_status() );

		$r = $this->rest( 'POST', '/prices/undo' )->get_data();
		$this->assertSame( '1 price put back.', $r['message'] );
		$this->assertSame( 100.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( 400, $this->rest( 'POST', '/prices/undo' )->get_status() );

		$r = $this->rest( 'POST', '/prices/save', array( 'items' => array( array( 'id' => $a, 'price' => '120', 'price_child' => '60' ), array( 'id' => 999999, 'price' => 1 ), array( 'id' => $b ) ) ) )->get_data();
		$this->assertSame( 'Saved: 1 dish.', $r['message'] );
		$this->assertSame( 60.0, CMM_DB::dish( $a )['price_child'] );
	}

	public function test_cart_is_public_and_calculated_on_the_server() {
		$dish = $this->dish( array( 'price' => 100 ) );
		$menu = $this->menu( array(), array( $dish => null ) );
		$r    = $this->rest( 'POST', '/cart', array( 'cart' => array( 'guests' => 2, 'items' => array( array( 'menu' => $menu, 'dish' => $dish, 'qty' => 3, 'price' => 1 ) ) ) ) );
		$this->assertSame( 200, $r->get_status() );
		$this->assertTrue( $r->get_data()['ok'] );
		$this->assertStringContainsString( '300', $r->get_data()['total'] );

		// Checkout without an order form: not set up.
		$r = $this->rest( 'POST', '/cart', array( 'checkout' => 1, 'cart' => array( 'items' => array( array( 'menu' => $menu, 'dish' => $dish, 'qty' => 1 ) ) ) ) )->get_data();
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'not set up', $r['errors'][0] );
	}

	public function test_checkout_with_the_order_form() {
		$dish = $this->dish( array( 'price' => 100 ) );
		$menu = $this->menu( array(), array( $dish => null ) );
		$form = WPFormsTest::make_form( true );
		$page = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish' ) );
		update_post_meta( $form, 'wpforms_form_locations', array( array( 'id' => $page ) ) );
		$this->settings( array( 'order_form_id' => $form ) );
		$cart = array( 'items' => array( array( 'menu' => $menu, 'dish' => $dish, 'qty' => 1 ) ) );

		$r = $this->rest( 'POST', '/cart', array( 'checkout' => 1, 'cart' => $cart ) )->get_data();
		$this->assertStringStartsWith( get_permalink( $page ), $r['redirect'] );
		$this->assertStringContainsString( 'cmm_order=', $r['redirect'] );

		$this->settings( array( 'order_form_place' => 'cart' ) );
		CMM_WPForms::forget();
		$r = $this->rest( 'POST', '/cart', array( 'checkout' => 1, 'cart' => $cart ) )->get_data();
		$this->assertSame( 32, strlen( $r['token'] ) );
		$this->assertStringContainsString( 'Soup', $r['summary'] );

		$inline = $this->rest( 'POST', '/cart', array( 'inline' => 1, 'token' => $r['token'], 'cart' => $cart ) )->get_data();
		$this->assertSame( $r['token'], $inline['token'], 'The same draft is updated.' );

		// Too many new drafts from one visitor.
		add_filter( 'cmm_draft_rate_limit', '__return_zero' );
		$this->assertSame( 429, $this->rest( 'POST', '/cart', array( 'checkout' => 1, 'cart' => $cart ) )->get_status() );
		$this->assertSame( 429, $this->rest( 'POST', '/cart', array( 'inline' => 1, 'cart' => $cart ) )->get_status() );
		remove_filter( 'cmm_draft_rate_limit', '__return_zero' );
	}

	public function test_rest_answers_in_the_right_language_context() {
		$req = new WP_REST_Request( 'POST', '/cmm/v1/cart' );
		CMM_I18n::rest_context( null, rest_get_server(), $req );
		$this->assertTrue( CMM_I18n::is_site() );
		CMM_I18n::rest_context( null, rest_get_server(), new WP_REST_Request( 'GET', '/cmm/v1/admin/data' ) );
		$this->assertFalse( CMM_I18n::is_site() );
		$this->set_static( 'CMM_I18n', 'context', 'site' );
	}
}
