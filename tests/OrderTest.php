<?php
/**
 * Prices of an order and its rules (CMM_Quote, CMM_Cart), checkout drafts
 * (CMM_Requests).
 *
 * @package CateringMenuManager
 */

class OrderTest extends RMM_TestCase {

	/**
	 * A menu with a soup (100/portion), a cake (50/piece, add-ons) and bread (per kg).
	 *
	 * @param array $menu Menu data.
	 * @return array [ menu id, soup, cake, bread ].
	 */
	protected function shop( $menu = array() ) {
		$soup  = $this->dish( array( 'name' => 'Soup', 'price' => 100, 'price_unit' => 'portion' ) );
		$cake  = $this->dish( array( 'name' => 'Cake', 'price' => 50, 'price_unit' => 'piece', 'min_qty' => 2, 'addons' => array( array( 'name' => 'Cream', 'price' => 10 ), array( 'name' => 'Box', 'price' => 25, 'per' => 'order' ) ) ) );
		$bread = $this->dish( array( 'name' => 'Bread', 'price' => 80, 'price_unit' => 'kg' ) );
		$id    = $this->menu( $menu, array( $soup => null, $cake => 45, $bread => null ) );
		return array( $id, $soup, $cake, $bread );
	}

	public function test_a_la_carte_order() {
		list( $menu, $soup, $cake, $bread ) = $this->shop();
		$q = CMM_Quote::quote(
			CMM_DB::menu( $menu ),
			array(
				'guests' => 4,
				'lines'  => array(
					array( 'dish' => $soup, 'qty' => 4 ),
					array( 'dish' => $cake, 'qty' => 3, 'addons' => array( 0, 1, 9 ) ),
					array( 'dish' => $bread, 'qty' => '1,26' ),
					array( 'dish' => $soup, 'qty' => 1 ), // Added again: summed.
					array( 'dish' => 0 ),
					'junk',
				),
			)
		);
		$this->assertTrue( $q['ok'], implode( ' ', $q['errors'] ) );
		$lines = array_column( $q['lines'], null, 'dish_id' );
		$this->assertSame( 500.0, $lines[ $soup ]['total'] );
		$this->assertSame( 3 * 45 + 3 * 10 + 25.0, $lines[ $cake ]['total'], 'The menu price, add-ons per piece and per order.' );
		$this->assertSame( 1.3, $lines[ $bread ]['qty'], 'Kilos to 0.1.' );
		$this->assertSame( 104.0, $lines[ $bread ]['total'] );
		$this->assertSame( 500 + 190 + 104.0, $q['total'] );
	}

	public function test_rules_of_an_order() {
		list( $menu, $soup, $cake ) = $this->shop(
			array(
				'settings' => array(
					'min_order_amount' => 1000,
					'discounts'        => array( array( 'min_persons' => 5, 'percent' => 10 ) ),
				),
			)
		);
		$q = CMM_Quote::quote(
			CMM_DB::menu( $menu ),
			array(
				'guests' => 6,
				'lines'  => array(
					array( 'dish' => $soup, 'qty' => 6, 'child' => 2 ), // Children: no more, the old key is left out.
					array( 'dish' => $cake, 'qty' => 1 ),
					array( 'dish' => 999999, 'qty' => 1 ),
				),
			)
		);
		$this->assertFalse( $q['ok'] );
		$text = implode( "\n", $q['errors'] );
		$this->assertStringContainsString( 'minimum quantity for “Cake”', $text );
		$this->assertStringContainsString( 'no longer available', $text );
		$this->assertStringContainsString( 'minimum order amount', $text );
		$soup_line = array_column( $q['lines'], null, 'dish_id' )[ $soup ];
		$this->assertSame( 6 * 100.0, $soup_line['total'] );
		$this->assertArrayNotHasKey( 'child', $soup_line );
		$this->assertArrayNotHasKey( 'children', $q );
		$this->assertSame( 10.0, $q['discount_percent'] );
		$this->assertSame( round( $q['subtotal'] * 0.9, 2 ), $q['total'] );
	}

	public function test_menu_that_does_not_take_orders() {
		list( $menu ) = $this->shop( array( 'ordering' => 0, 'status' => 'draft', 'active_to' => '2000-01-01' ) );
		$q = CMM_Quote::quote( CMM_DB::menu( $menu ), array() );
		$text = implode( "\n", $q['errors'] );
		$this->assertStringContainsString( 'not enabled', $text );
		$this->assertStringContainsString( 'not published', $text );
		$this->assertStringContainsString( 'available until', $text );
		$this->assertStringContainsString( 'number of persons', $text );
	}

	public function test_complex_menu() {
		$a    = $this->dish();
		$menu = $this->menu( array( 'menu_type' => 'fixed', 'fixed_price' => 300, 'min_persons' => 10 ), array( $a => null ) );
		$q    = CMM_Quote::quote( CMM_DB::menu( $menu ), array( 'guests' => 4, 'children' => 2, 'lines' => array( array( 'dish' => $a, 'qty' => 9 ) ) ) );
		$this->assertSame( 4 * 300.0, $q['base']['total'] );
		$this->assertArrayNotHasKey( 'fixed_price_child', CMM_DB::menu( $menu ) );
		$this->assertSame( array(), $q['lines'], 'Its dishes are in the price.' );
		$this->assertStringContainsString( 'minimum number of persons for this menu is 10', implode( ' ', $q['errors'] ) );
		$rows = CMM_Quote::rows( $q );
		$this->assertStringContainsString( 'Lunch', $rows[0]['label'] );
	}

	public function test_hidden_and_seasonal_dishes() {
		$cat    = $this->category( array( 'is_hidden' => 1 ) );
		$hidden = $this->dish( array( 'category_id' => $cat ) );
		$later  = $this->dish( array( 'available_from' => '2999-01-01' ) );
		$extra  = $this->dish( array( 'name' => 'Extra' ) );
		$main   = $this->dish( array( 'recommend_ids' => array( $extra ) ) );
		$menu   = $this->menu( array(), array( $hidden => null, $later => null, $main => null ) );
		$cat    = CMM_Quote::catalogue( CMM_DB::menu( $menu ) );
		$this->assertArrayNotHasKey( $hidden, $cat );
		$this->assertFalse( $cat[ $later ]['season_ok'] );
		$this->assertFalse( $cat[ $extra ]['in_menu'], 'A recommended dish can be ordered with the menu.' );
		$q = CMM_Quote::quote( CMM_DB::menu( $menu ), array( 'guests' => 1, 'lines' => array( array( 'dish' => $later, 'qty' => 1 ) ) ) );
		$this->assertStringContainsString( 'is not available now', implode( ' ', $q['errors'] ) );
		$this->assertTrue( CMM_Quote::in_season( array( 'available_from' => '', 'available_to' => '' ), '2026-01-01' ) );
		$this->assertFalse( CMM_Quote::in_season( array( 'available_from' => '', 'available_to' => '2000-01-01' ), '2026-01-01' ) );
		$this->assertFalse( CMM_Quote::menu_in_season( array( 'active_from' => '2999-01-01', 'active_to' => '' ), '2026-01-01' ) );
	}

	public function test_price_groups_and_menu_prices() {
		$g = CMM_DB::save_price_group( array( 'name' => 'G', 'price' => 70, 'price_unit' => 'request' ) );
		$d = CMM_DB::dish( $this->dish( array( 'price_group_id' => $g ) ) );
		$p = CMM_Quote::with_prices( $d, null, CMM_DB::price_groups() );
		$this->assertNull( $p['eff_price'] );
		$this->assertSame( 'G', $p['group_name'] );
		$this->assertSame( 33.0, CMM_Quote::with_prices( CMM_DB::dish( $this->dish() ), 33.0, array() )['eff_price'] );
	}

	public function test_helpers_of_the_quote() {
		$this->assertSame( '2', CMM_Quote::num( 2.0004 ) );
		$this->assertSame( '1,5', CMM_Quote::num( 1.5 ) );
		$this->assertSame( '01.02.2026', CMM_Quote::format_date( '2026-02-01' ) );
		$this->assertSame( '', CMM_Quote::format_date( '' ) );
		$this->assertSame( 'x', CMM_Quote::format_date( 'x' ) );
		$this->assertStringContainsString( 'from', CMM_Quote::season_text( array( 'active_from' => '2026-01-01', 'active_to' => '2026-02-01' ) ) );
		$this->assertStringContainsString( 'from', CMM_Quote::season_text( array( 'active_from' => '2026-01-01', 'active_to' => '' ) ) );
		$this->assertStringContainsString( 'until', CMM_Quote::season_text( array( 'active_from' => '', 'active_to' => '2026-01-01' ) ) );
		$n = CMM_Quote::normalize_cart( array( 'guests' => 10000000, 'lines' => array_fill( 0, 300, array( 'dish' => 1, 'qty' => -5 ) ) ) );
		$this->assertSame( 100000, $n['guests'] );
		$this->assertEquals( 0, $n['lines'][0]['qty'] );
	}

	public function test_cart_with_several_menus() {
		list( $m1, $soup ) = $this->shop();
		$a  = $this->dish( array( 'name' => 'Set dish' ) );
		$m2 = $this->menu( array( 'name' => 'Banquet', 'menu_type' => 'fixed', 'fixed_price' => 400 ), array( $a => null ) );
		$order = CMM_Cart::quote(
			array(
				'guests' => 2,
				'items'  => array(
					array( 'menu' => $m1, 'dish' => $soup, 'qty' => 2 ),
					array( 'menu' => $m1, 'dish' => $soup, 'qty' => 9 ), // The same line again: kept once.
					array( 'menu' => $m2, 'dish' => 0, 'qty' => 3 ),
					array( 'menu' => 0, 'dish' => $soup ),
				),
			)
		);
		$this->assertTrue( $order['ok'], implode( ' ', $order['errors'] ) );
		$this->assertSame( 200 + 1200.0, $order['total'] );
		$this->assertCount( 2, $order['parts'] );

		$view = CMM_Cart::view( $order );
		$this->assertSame( 2, $view['count'] );
		$this->assertTrue( $view['parts'][1]['fixed'] );
		$this->assertTrue( $view['needGuests'] );

		$text = CMM_Cart::summary_text( $order );
		$this->assertStringContainsString( 'Lunch:', $text );
		$this->assertStringContainsString( 'Soup (2 portions', $text );
		$this->assertStringContainsString( 'Banquet', $text );
		$html = CMM_Cart::summary_html( $order );
		$this->assertStringContainsString( '<table class="cmm-summary-table"', $html );
		$this->assertStringContainsString( 'Estimated total', $html );
	}

	public function test_a_menu_put_together_by_the_customer() {
		$this->assertSame(
			array( array( 'count' => 7, 'price' => 440.0 ), array( 'count' => 8, 'price' => 485.5 ), array( 'count' => 9, 'price' => 525.0 ) ),
			CMM_DB::sanitize_choice( "9 = 525\n7=440\n8: 485,50\nnothing\n0 = 5" )
		);
		$this->assertSame( array(), CMM_DB::sanitize_choice( array( array( 'count' => 'x', 'price' => 5 ), 'junk' ) ) );

		$dishes = array();
		foreach ( array( 'Dates', 'Scampi', 'Meatballs', 'Wings' ) as $n ) {
			$dishes[ $this->dish( array( 'name' => $n ) ) ] = null;
		}
		$ids   = array_keys( $dishes );
		$other = $this->dish( array( 'name' => 'Not in it' ) );
		$menu  = $this->menu(
			array( 'name' => 'Tapas', 'menu_type' => 'fixed', 'fixed_price' => 440, 'settings' => array( 'choice' => array( array( 'count' => 2, 'price' => 440 ), array( 'count' => 3, 'price' => 485 ) ) ) ),
			$dishes
		);
		$m = CMM_DB::menu( $menu );
		$this->assertSame( array( 2 => 440.0, 3 => 485.0 ), cmm_menu_choice( $m ) );
		$this->assertSame( '2 or 3', cmm_choice_counts( cmm_menu_choice( $m ) ) );

		// Three dishes chosen (one twice, one not of the menu): the price of three, for 4 persons.
		$order = CMM_Cart::quote( array( 'items' => array( array( 'menu' => $menu, 'dish' => 0, 'qty' => 4, 'picks' => array( $ids[0], $ids[1], $ids[1], $ids[2], $other ) ) ) ) );
		$this->assertTrue( $order['ok'], implode( ' ', $order['errors'] ) );
		$this->assertSame( 4 * 485.0, $order['total'] );
		$this->assertSame( array( 'Dates', 'Scampi', 'Meatballs' ), $order['parts'][0]['base']['picks'] );
		$view = CMM_Cart::view( $order );
		$line = $view['parts'][0]['lines'][0];
		$this->assertSame( '3 dishes: Dates, Scampi, Meatballs', $line['desc'] );
		$this->assertSame( '', $line['warn'] );
		$this->assertStringContainsString( '485', $line['price'] );
		$text = CMM_Cart::summary_text( $order );
		$this->assertStringContainsString( 'Tapas, 3 dishes (4 × ', $text );
		$this->assertStringContainsString( '     + Scampi', $text );
		$this->assertStringContainsString( '+ Meatballs', CMM_Cart::summary_html( $order ) );

		// One dish only: not one of the choice – not sent.
		$order = CMM_Cart::quote( array( 'items' => array( array( 'menu' => $menu, 'dish' => 0, 'qty' => 4, 'picks' => array( $ids[3] ) ) ) ) );
		$this->assertFalse( $order['ok'] );
		$this->assertContains( 'Choose 2 or 3 dishes of the menu.', $order['errors'] );
		$this->assertSame( 'Choose 2 or 3 dishes of the menu.', CMM_Cart::view( $order )['parts'][0]['lines'][0]['warn'] );

		// A set menu (no choice) is as before: its price, picks or not.
		$set   = $this->menu( array( 'name' => 'Set', 'menu_type' => 'fixed', 'fixed_price' => 300 ), $dishes );
		$order = CMM_Cart::quote( array( 'items' => array( array( 'menu' => $set, 'dish' => 0, 'qty' => 2, 'picks' => array( $ids[0] ) ) ) ) );
		$this->assertTrue( $order['ok'] );
		$this->assertSame( 600.0, $order['total'] );
		$this->assertSame( array(), $order['parts'][0]['base']['picks'] );
		// A menu that is not complex has no choice.
		$this->assertSame( array(), cmm_menu_choice( array_merge( $m, array( 'menu_type' => 'alacarte' ) ) ) );
	}

	public function test_cart_problems() {
		$order = CMM_Cart::quote( array() );
		$this->assertFalse( $order['ok'] );
		$this->assertSame( array( 'You have not chosen any dishes yet.' ), $order['errors'] );
		$order = CMM_Cart::quote( array( 'items' => array( array( 'menu' => 999999, 'dish' => 1, 'qty' => 1 ) ) ) );
		$this->assertStringContainsString( 'no longer available', $order['errors'][0] );
		$view = CMM_Cart::view( $order );
		$this->assertTrue( $view['parts'][0]['lines'][0]['gone'] );
	}

	public function test_cart_keeps_to_a_few_menus() {
		$items = array();
		for ( $i = 1; $i <= CMM_Cart::MAX_MENUS + 5; $i++ ) {
			$items[] = array( 'menu' => $i, 'dish' => 1, 'qty' => 1 );
		}
		$items[] = array( 'menu' => 1, 'dish' => 2, 'qty' => 1 ); // A menu already in the cart: still taken.
		$cart = CMM_Cart::normalize( array( 'items' => $items ) );
		$this->assertCount( CMM_Cart::MAX_MENUS + 1, $cart['items'] );
		$this->assertCount( CMM_Cart::MAX_MENUS, array_unique( wp_list_pluck( $cart['items'], 'menu' ) ) );
	}

	public function test_cart_without_number_of_persons() {
		$this->settings( array( 'cart_show_persons' => 0 ) );
		$cart = CMM_Cart::normalize( array( 'guests' => 8, 'children' => 2 ) );
		$this->assertSame( 1, $cart['guests'] );
		$this->assertArrayNotHasKey( 'children', $cart );
	}

	public function test_drafts() {
		list( $menu, $soup ) = $this->shop();
		$order = CMM_Cart::quote( array( 'guests' => 1, 'items' => array( array( 'menu' => $menu, 'dish' => $soup, 'qty' => 1 ) ) ) );
		$token = CMM_Requests::create_draft( $order );
		$this->assertSame( 32, strlen( $token ) );
		$req = CMM_Requests::by_token( $token );
		$this->assertSame( 'draft', $req['status'] );
		$this->assertEquals( $order['cart'], CMM_Cart::from_request( $req ) );
		$this->assertNull( CMM_Requests::by_token( 'short' ) );
		$this->assertNull( CMM_Requests::by_token( str_repeat( 'a', 32 ) ) );

		// The same draft is updated, a sent one is not.
		$this->assertSame( $token, CMM_Requests::save_draft( $order, $token ) );
		CMM_Requests::mark_sent( $req['id'], $order, 77 );
		$this->assertSame( 'sent', CMM_Requests::by_token( $token )['status'] );
		$new = CMM_Requests::save_draft( $order, $token );
		$this->assertNotSame( $token, $new );

		global $wpdb;
		$wpdb->update( CMM_DB::t( 'requests' ), array( 'created_at' => '2000-01-01 00:00:00' ), array( 'token' => $token ) );
		CMM_Requests::cleanup();
		$this->assertNull( CMM_Requests::by_token( $token ) );
		$this->assertNotNull( CMM_Requests::by_token( $new ) );
	}

	public function test_drafts_are_limited_per_visitor() {
		$order = array( 'cart' => array(), 'total' => 0 );
		add_filter( 'cmm_draft_rate_limit', array( $this, 'limit_of_two' ) );
		$this->assertNotSame( '', CMM_Requests::create_draft( $order ) );
		$this->assertNotSame( '', CMM_Requests::create_draft( $order ) );
		$this->assertSame( '', CMM_Requests::create_draft( $order ) );
		// Another visitor is not affected; staff are not counted.
		$_SERVER['REMOTE_ADDR'] = '198.51.100.7';
		$this->assertNotSame( '', CMM_Requests::create_draft( $order ) );
		$_SERVER['REMOTE_ADDR'] = '198.51.100.7';
		CMM_Requests::create_draft( $order );
		$this->as_manager();
		$this->assertNotSame( '', CMM_Requests::create_draft( $order ) );
		remove_filter( 'cmm_draft_rate_limit', array( $this, 'limit_of_two' ) );
	}

	/**
	 * Filter: two drafts.
	 */
	public function limit_of_two() {
		return 2;
	}
}
