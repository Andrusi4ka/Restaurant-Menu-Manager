<?php
/**
 * Settings → Maintenance → "Reset the settings" (CMM_Backup::reset_settings())
 * and its "Undo" (CMM_Backup::undo_reset()).
 *
 * @package CateringMenuManager
 */

class ResetSettingsTest extends RMM_TestCase {

	/**
	 * Log in as an administrator.
	 */
	protected function admin() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * What a function prints.
	 *
	 * @param callable $fn Function.
	 * @return string
	 */
	protected function out( $fn ) {
		ob_start();
		call_user_func( $fn );
		return ob_get_clean();
	}

	/**
	 * Send a form of the card; the result as shown on the page.
	 *
	 * @param string $action reset_settings | undo_reset.
	 * @param string $nonce  Its nonce.
	 * @return array|null
	 */
	protected function send( $action, $nonce ) {
		$_REQUEST['_wpnonce'] = wp_create_nonce( $nonce );
		$this->redirect_of( array( 'CMM_Backup', $action ) );
		return CMM_Backup::take_result();
	}

	public function test_reset_keeps_the_menu_and_can_be_undone() {
		$this->admin();
		$cat = $this->category( array( 'name' => 'Supper' ) );
		$this->dish( array( 'category_id' => $cat, 'name' => 'Betasuppe' ) );
		$this->settings( array( 'accent_color' => '#123456', 'btn1_bg' => '#ff0000' ) );
		update_option( 'cmm_texts', array( 'x' => 'y' ) );

		// Reset: the defaults, no texts; the dishes stay; the ones before kept.
		$this->assertSame( array( 'for' => 'reset', 'done' => 'reset' ), $this->send( 'reset_settings', 'cmm_reset_settings' ) );
		$this->assertSame( cmm_default_settings()['accent_color'], get_option( 'cmm_settings' )['accent_color'] );
		$this->assertSame( '', get_option( 'cmm_settings' )['btn1_bg'] );
		$this->assertFalse( get_option( 'cmm_texts' ) );
		$this->assertCount( 1, CMM_DB::dishes() );
		$this->assertIsArray( get_option( CMM_Backup::BEFORE_RESET ) );

		// The card: the undo button while the ones before are kept.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'value="cmm_reset_settings"', $html );
		$this->assertStringContainsString( 'value="cmm_reset_undo"', $html );

		// Undo: as before; then nothing more to undo.
		$this->assertSame( array( 'for' => 'reset', 'done' => 'undo' ), $this->send( 'undo_reset', 'cmm_reset_undo' ) );
		$this->assertSame( '#123456', get_option( 'cmm_settings' )['accent_color'] );
		$this->assertSame( '#ff0000', get_option( 'cmm_settings' )['btn1_bg'] );
		$this->assertSame( array( 'x' => 'y' ), get_option( 'cmm_texts' ) );
		$this->assertFalse( get_option( CMM_Backup::BEFORE_RESET ) );
		$this->assertArrayHasKey( 'error', $this->send( 'undo_reset', 'cmm_reset_undo' ) );
		$this->assertStringNotContainsString( 'value="cmm_reset_undo"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
	}

	public function test_needs_the_settings_right_and_a_nonce() {
		$this->settings( array( 'accent_color' => '#123456' ) );
		// A menu manager (no settings right).
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'cmm_menu_manager' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_reset_settings' );
		try {
			CMM_Backup::reset_settings();
			$this->fail( 'A menu manager could reset the settings.' );
		} catch ( WPDieException $e ) {
			$this->assertSame( '#123456', get_option( 'cmm_settings' )['accent_color'] );
		}
		// An administrator without the form's nonce.
		$this->admin();
		$_REQUEST = array();
		try {
			CMM_Backup::reset_settings();
			$this->fail( 'Reset without a nonce.' );
		} catch ( WPDieException $e ) {
			$this->assertSame( '#123456', get_option( 'cmm_settings' )['accent_color'] );
		}
	}
}
