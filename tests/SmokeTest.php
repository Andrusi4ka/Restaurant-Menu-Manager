<?php
/**
 * The plugin loads and its tables exist.
 *
 * @package CateringMenuManager
 */

class SmokeTest extends RMM_TestCase {

	public function test_plugin_is_loaded() {
		$this->assertTrue( defined( 'CMM_VERSION' ) );
		$this->assertTrue( class_exists( 'CMM_DB' ) );
	}

	public function test_tables_exist() {
		global $wpdb;
		foreach ( self::TABLES as $t ) {
			$this->assertSame( CMM_DB::t( $t ), $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', CMM_DB::t( $t ) ) ) );
		}
	}
}
