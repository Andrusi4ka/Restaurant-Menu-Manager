<?php
/**
 * Price changes: bulk, undo (CMM_Prices).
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
		$this->assertNotSame( '', CMM_Prices::scope_label( array( 'type' => 'all' ) ) );
		$this->assertStringContainsString( 'Top', CMM_Prices::scope_label( array( 'type' => 'category', 'ids' => array( $top ) ) ) );
		$this->assertStringContainsString( 'Dinner', CMM_Prices::scope_label( array( 'type' => 'menu', 'ids' => array( $menu ) ) ) );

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

	public function test_preview_apply_and_undo_with_own_prices() {
		$this->as_admin();
		$a = $this->dish( array( 'price' => 100 ) );
		$b = $this->dish( array( 'price' => 200 ) );
		$c = $this->dish( array( 'price' => 50 ) );
		$scope = array( 'type' => 'all', 'groups' => 1, 'overrides' => array( $a => array( 'price' => '133' ) ) );
		$rows  = array_column( CMM_Prices::preview( $scope, 'percent', 10, 'none' ), null, 'id' );
		$this->assertCount( 3, $rows, 'The dishes only (no price groups).' );
		$this->assertSame( 133.0, $rows[ $a ]['new'] );
		$this->assertTrue( $rows[ $a ]['typed'] );
		$this->assertArrayNotHasKey( 'new_child', $rows[ $a ] );
		$this->assertArrayNotHasKey( 'group', $rows[ $b ] );
		$this->assertSame( 220.0, $rows[ $b ]['new'] );

		$this->assertSame( 3, CMM_Prices::apply( $scope, 'percent', 10, 'none' ) );
		$this->assertSame( 133.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( 55.0, CMM_DB::dish( $c )['price'] );
		$this->assertCount( 3, CMM_Prices::last_change()['items'] );

		// One price changed again since: it stays.
		CMM_DB::update_dish( $b, array( 'price' => 999 ) );
		$this->assertSame( array( 2, 1 ), CMM_Prices::undo_last(), 'Dishes a and c put back; dish b changed again.' );
		$this->assertSame( 100.0, CMM_DB::dish( $a )['price'] );
		$this->assertSame( 50.0, CMM_DB::dish( $c )['price'] );
		$this->assertSame( 999.0, CMM_DB::dish( $b )['price'] );
		$this->assertNull( CMM_Prices::undo_last() );

		// A change made before 1.0.4 with a price group in it: the group is gone, the dish is put back.
		update_option( 'cmm_last_bulk', array( 'at' => time(), 'label' => 'x', 'items' => array( array( 'group', 7, 'price', 50, 55 ), array( 'dish', $a, 'price', 90, 100 ) ) ) );
		$this->assertSame( array( 1, 1 ), CMM_Prices::undo_last() );
		$this->assertSame( 90.0, CMM_DB::dish( $a )['price'] );

		// An old change can't be undone.
		update_option( 'cmm_last_bulk', array( 'at' => time() - 30 * DAY_IN_SECONDS, 'items' => array( 1 ) ) );
		$this->assertNull( CMM_Prices::last_change() );
	}

	public function test_amount_zero_changes_nothing() {
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
		$this->dish( array( 'price' => 100 ) );
		$this->assertSame( 0, CMM_Prices::apply( array( 'type' => 'all' ), 'amount', 0, 'none' ) );
		$this->set_static( 'CMM_I18n', 'context', 'site' );
	}

	public function test_describe() {
		$this->assertSame( '+10 %', CMM_Prices::describe( array( 'mode' => 'percent', 'value' => 10 ) ) );
		$this->assertStringStartsWith( '−', CMM_Prices::describe( array( 'mode' => 'amount', 'value' => -5 ) ) );
		$this->assertStringStartsWith( 'New price', CMM_Prices::describe( array( 'mode' => 'set', 'value' => 5 ) ) );
	}
}
