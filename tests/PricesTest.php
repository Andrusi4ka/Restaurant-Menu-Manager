<?php
/**
 * Price changes: bulk, scheduled, undo (CMM_Prices).
 *
 * @package CateringMenuManager
 */

class PricesTest extends RMM_TestCase {

	public function test_new_price_and_rounding() {
		$this->assertSame( 110.0, CMM_Prices::new_price( 100, 'percent', 10, 'none' ) );
		$this->assertSame( 90.0, CMM_Prices::new_price( 100, 'amount', -10, 'none' ) );
		$this->assertSame( 55.0, CMM_Prices::new_price( 100, 'set', 55, 'none' ) );
		$this->assertSame( 0.0, CMM_Prices::new_price( 10, 'amount', -50, 'none' ), 'Never below zero.' );
		$this->assertNull( CMM_Prices::new_price( null, 'percent', 10, 'none' ) );
		$this->assertSame( 20.0, CMM_Prices::new_price( null, 'set', 20, 'none' ) );
		$this->assertSame( 124.0, CMM_Prices::new_price( 123.6, 'amount', 0, 'whole' ) );
		$this->assertSame( 125.0, CMM_Prices::new_price( 123.6, 'amount', 0, 'five' ) );
		$this->assertSame( 120.0, CMM_Prices::new_price( 123.6, 'amount', 0, 'ten' ) );
		$this->assertSame( 119.0, CMM_Prices::new_price( 123.6, 'amount', 0, 'nine' ) );
		$this->assertSame( 9.0, CMM_Prices::new_price( 1, 'amount', 0, 'nine' ) );
		$this->assertArrayHasKey( 'nine', CMM_Prices::roundings() );
	}

	public function test_from_params() {
		$this->assertInstanceOf( WP_Error::class, CMM_Prices::from_params( array() ) );
		$c = CMM_Prices::from_params( array( 'value' => '5', 'direction' => 'down', 'unit' => 'amount' ) );
		$this->assertSame( 'amount', $c['mode'] );
		$this->assertSame( -5.0, $c['value'] );
		$c = CMM_Prices::from_params( array( 'value' => '5', 'direction' => 'set' ) );
		$this->assertSame( 'set', $c['mode'] );
	}

	public function test_scopes() {
		$top  = $this->category( array( 'name' => 'Top' ) );
		$sub  = $this->category( array( 'name' => 'Sub', 'parent_id' => $top ) );
		$a    = $this->dish( array( 'category_id' => $top ) );
		$b    = $this->dish( array( 'category_id' => $sub ) );
		$c    = $this->dish();
		$menu = $this->menu( array( 'name' => 'Dinner' ), array( $c => null ) );
		$this->assertEqualsCanonicalizing( array( $a, $b, $c ), CMM_Prices::scope_dish_ids( array( 'type' => 'all' ) ) );
		$this->assertEqualsCanonicalizing( array( $a, $b ), CMM_Prices::scope_dish_ids( array( 'type' => 'category', 'ids' => array( $top ) ) ) );
		$this->assertSame( array( $c ), CMM_Prices::scope_dish_ids( array( 'type' => 'menu', 'ids' => array( $menu ) ) ) );
		$this->assertSame( array( $b ), CMM_Prices::scope_dish_ids( array( 'type' => 'dishes', 'ids' => array( $b ) ) ) );
		$this->assertNotSame( '', CMM_Prices::scope_label( array( 'type' => 'all' ) ) );
		$this->assertStringContainsString( 'Top', CMM_Prices::scope_label( array( 'type' => 'category', 'ids' => array( $top ) ) ) );
		$this->assertStringContainsString( 'Dinner', CMM_Prices::scope_label( array( 'type' => 'menu', 'ids' => array( $menu ) ) ) );
		$this->assertNotSame( '', CMM_Prices::scope_label( array( 'type' => 'dishes', 'ids' => array( $b ) ) ) );

		// Categories and menus picked, less the dishes left out.
		$pick = array( 'type' => 'pick', 'cats' => array( $sub ), 'menus' => array( $menu ), 'exclude' => array( $c ) );
		$this->assertSame( array( $b ), CMM_Prices::scope_dish_ids( $pick ) );
		$this->assertEqualsCanonicalizing( array( $a, $b ), CMM_Prices::scope_dish_ids( array( 'type' => 'pick', 'exclude' => array( $c ) ) ) );
		$label = CMM_Prices::scope_label( $pick + array( 'x' => 1 ) );
		$this->assertStringContainsString( 'Sub', $label );
		$this->assertStringContainsString( 'Dinner', $label );
		$this->assertStringContainsString( 'except 1 dish', $label );
		$this->assertSame( 'All dishes', CMM_Prices::scope_label( array( 'type' => 'pick' ) ) );
		$this->assertStringContainsString( '#999999', CMM_Prices::scope_label( array( 'type' => 'menu', 'ids' => array( 999999 ) ) ) );
	}

	public function test_preview_apply_and_undo_with_groups_and_own_prices() {
		$this->as_admin();
		$g = CMM_DB::save_price_group( array( 'name' => 'Cakes', 'price' => 50, 'price_child' => 25 ) );
		$a = $this->dish( array( 'price' => 100, 'price_child' => 40 ) );
		$b = $this->dish( array( 'price' => 200, 'price_group_id' => $g ) );
		$scope = array( 'type' => 'all', 'groups' => 1, 'overrides' => array( $a => array( 'price' => '133' ) ) );
		$rows  = CMM_Prices::preview( $scope, 'percent', 10, 'none', true );
		$byid  = array();
		foreach ( $rows as $r ) {
			$byid[ $r['kind'] . $r['id'] ] = $r;
		}
		$this->assertSame( 133.0, $byid[ 'dish' . $a ]['new'] );
		$this->assertTrue( $byid[ 'dish' . $a ]['typed'] );
		$this->assertSame( 44.0, $byid[ 'dish' . $a ]['new_child'] );
		$this->assertSame( 55.0, $byid[ 'group' . $g ]['new'] );

		$this->assertSame( 3, CMM_Prices::apply( $scope, 'percent', 10, 'none', true, 'bulk', 'Spring' ) );
		$this->assertSame( 133.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( 55.0, CMM_DB::price_groups()[ $g ]['price'] );
		$last = CMM_Prices::last_change();
		$this->assertSame( 'Spring', $last['note'] );

		// One price changed again since: it stays.
		CMM_DB::update_dish( $b, array( 'price' => 999 ) );
		$this->assertSame( array( 4, 1 ), CMM_Prices::undo_last(), 'Dish a: price and child price; the group: both; dish b changed again.' );
		$this->assertSame( 100.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( 40.0, CMM_DB::dish( $a )['price_child'] );
		$this->assertSame( 50.0, CMM_DB::price_groups()[ $g ]['price'] );
		$this->assertSame( 999.0, CMM_DB::dish( $b )['price'] );
		$this->assertNull( CMM_Prices::undo_last() );

		// An old change can't be undone.
		update_option( 'cmm_last_bulk', array( 'at' => time() - 30 * DAY_IN_SECONDS, 'items' => array( 1 ) ) );
		$this->assertNull( CMM_Prices::last_change() );
	}

	public function test_child_prices_turned_off_stay() {
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
		$a = $this->dish( array( 'price' => 100, 'price_child' => 40 ) );
		$this->settings( array( 'feat_price_child' => 0 ) );
		CMM_Prices::apply( array( 'type' => 'all' ), 'amount', 10, 'none', true );
		$this->assertSame( 40.0, CMM_DB::dish( $a )['price_child'] );
		$this->assertSame( 0, CMM_Prices::apply( array( 'type' => 'all' ), 'amount', 0, 'none', true ) );
		$this->set_static( 'CMM_I18n', 'context', 'site' );
	}

	public function test_scheduled_changes() {
		$author = $this->as_admin();
		$a      = $this->dish( array( 'price' => 100 ) );
		CMM_Prices::schedule( array( 'type' => 'dishes', 'ids' => array( $a ) ), 'set', 150, 'bogus', false, wp_date( 'Y-m-d H:i', time() - HOUR_IN_SECONDS ), 'Due' );
		$later  = CMM_Prices::schedule( array( 'type' => 'all' ), 'weird', 5, 'none', true, '2999-01-01 10:00' );
		$this->assertCount( 2, CMM_Prices::scheduled() );
		$this->assertSame( 'percent', CMM_Prices::scheduled()[1]['mode'] );

		wp_set_current_user( 0 );
		CMM_Prices::run_due();
		$this->assertSame( 150.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( (string) $author, CMM_DB::price_history( $a )[0]['user_id'], 'Changed in the name of who planned it.' );
		$this->assertSame( 0, get_current_user_id() );
		$this->assertSame( 'done', CMM_Prices::scheduled( 'done' )[0]['status'] );
		$this->assertCount( 2, CMM_Prices::scheduled( '' ) );

		$this->assertTrue( CMM_Prices::cancel( $later ) );
		$this->assertFalse( CMM_Prices::cancel( $later ) );
		$this->assertSame( array(), CMM_Prices::scheduled() );
	}

	public function test_scheduled_changes_wait_while_turned_off() {
		$a = $this->dish( array( 'price' => 100 ) );
		CMM_Prices::schedule( array( 'type' => 'dishes', 'ids' => array( $a ) ), 'set', 1, 'none', false, '2000-01-01 00:00' );
		$this->settings( array( 'feat_price_schedule' => 0 ) );
		delete_transient( 'cmm_due_check' );
		CMM_Prices::maybe_run_due();
		$this->assertSame( 100.0, CMM_DB::dish( $a )['price'] );
		$this->settings( array( 'feat_price_schedule' => 1 ) );
		CMM_Prices::maybe_run_due(); // At most once a minute.
		$this->assertSame( 100.0, CMM_DB::dish( $a )['price'] );
		delete_transient( 'cmm_due_check' );
		CMM_Prices::maybe_run_due();
		$this->assertSame( 1.0, CMM_DB::dish( $a )['price'] );
	}

	public function test_describe() {
		$this->assertSame( '+10 %', CMM_Prices::describe( array( 'mode' => 'percent', 'value' => 10 ) ) );
		$this->assertStringStartsWith( '−', CMM_Prices::describe( array( 'mode' => 'amount', 'value' => -5 ) ) );
		$this->assertStringStartsWith( 'New price', CMM_Prices::describe( array( 'mode' => 'set', 'value' => 5 ) ) );
	}
}
