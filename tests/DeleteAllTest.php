<?php
/**
 * Settings → Backup → "Delete everything" (CMM_Backup::delete_all()):
 * only with the password of the user logged in.
 *
 * @package CateringMenuManager
 */

class DeleteAllTest extends RMM_TestCase {

	/**
	 * A menu with a category, two dishes, a price group, the price history,
	 * a planned price change, an order draft and the last change's undo.
	 */
	protected function some_data() {
		global $wpdb;
		$cat = $this->category( array( 'name' => 'Supper' ) );
		$a   = $this->dish( array( 'category_id' => $cat, 'name' => 'Betasuppe', 'price' => 155 ) );
		$b   = $this->dish( array( 'category_id' => $cat, 'name' => 'Tacosuppe', 'price' => 125 ) );
		$this->menu( array( 'name' => 'Hovedmeny' ), array( $a => null, $b => null ) );
		CMM_DB::save_price_group( array( 'name' => 'Gryter', 'price' => 285 ) );
		$wpdb->insert( CMM_DB::t( 'price_history' ), array( 'dish_id' => $a, 'old_value' => 150, 'new_value' => 155 ) );
		$wpdb->insert( CMM_DB::t( 'price_schedule' ), array( 'value' => 5 ) );
		$wpdb->insert( CMM_DB::t( 'requests' ), array( 'token' => 'abc' ) );
		update_option( 'cmm_last_bulk', array( 'dishes' => array( $a => 150 ) ) );
	}

	protected function rows( $table ) {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . CMM_DB::t( $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Log in as an administrator with this password.
	 *
	 * @param string $password Password.
	 * @return int User id.
	 */
	protected function admin_with( $password ) {
		$id = self::factory()->user->create( array( 'role' => 'administrator', 'user_pass' => $password ) );
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * Send the form; the result as shown on the settings page.
	 *
	 * @param string|null $password Typed password (slashed as WordPress does), null = none.
	 * @param bool        $settings Tick "also the settings".
	 * @return array [ redirect, result ].
	 */
	protected function send( $password, $settings = false ) {
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_delete_all' );
		$_POST                = array();
		if ( null !== $password ) {
			$_POST['cmm_password'] = wp_slash( $password );
		}
		if ( $settings ) {
			$_POST['cmm_reset_settings'] = '1';
		}
		$to = $this->redirect_of( array( 'CMM_Backup', 'delete_all' ) );
		return array( $to, CMM_Backup::take_result() );
	}

	public function test_the_right_password_deletes_everything_but_the_settings() {
		$this->some_data();
		$this->settings( array( 'currency_position' => 'dash' ) );
		update_option( 'cmm_texts', array( 'x' => 'y' ) );
		$this->admin_with( 'Riktig-passord' );

		list( $to, $result ) = $this->send( 'Riktig-passord' );
		$this->assertStringContainsString( 'page=cmm-settings', $to );
		$this->assertSame( 'delete', $result['for'] );
		$this->assertTrue( $result['deleted'] );
		$this->assertSame( array( 1, 2, 1 ), array( $result['categories'], $result['dishes'], $result['menus'] ) );
		$this->assertFalse( $result['settings'] );
		foreach ( array( 'categories', 'dishes', 'menus', 'menu_items', 'price_groups', 'price_history', 'price_schedule', 'requests' ) as $t ) {
			$this->assertSame( 0, $this->rows( $t ), $t );
		}
		$this->assertFalse( get_option( 'cmm_last_bulk' ) );
		// The settings and texts stay.
		$this->assertSame( 'dash', get_option( 'cmm_settings' )['currency_position'] );
		$this->assertSame( array( 'x' => 'y' ), get_option( 'cmm_texts' ) );
	}

	public function test_the_settings_too_when_ticked() {
		$this->some_data();
		$this->settings( array( 'currency_position' => 'dash' ) );
		update_option( 'cmm_texts', array( 'x' => 'y' ) );
		$this->admin_with( 'Riktig-passord' );

		list( , $result ) = $this->send( 'Riktig-passord', true );
		$this->assertTrue( $result['settings'] );
		$this->assertSame( cmm_default_settings(), get_option( 'cmm_settings' ) );
		$this->assertFalse( get_option( 'cmm_texts' ) );
	}

	public function test_a_wrong_or_missing_password_deletes_nothing() {
		$this->some_data();
		$this->admin_with( 'Riktig-passord' );

		foreach ( array( 'feil', '', null, 'riktig-passord' ) as $typed ) {
			list( $to, $result ) = $this->send( $typed );
			$this->assertStringContainsString( 'page=cmm-settings', $to );
			$this->assertSame( 'delete', $result['for'] );
			$this->assertStringContainsString( 'password is wrong', $result['error'] );
		}
		$this->assertSame( 2, $this->rows( 'dishes' ) );
		$this->assertSame( 1, $this->rows( 'menus' ) );
	}

	public function test_the_password_of_another_user_is_not_enough() {
		$this->some_data();
		self::factory()->user->create( array( 'role' => 'administrator', 'user_pass' => 'Annen-bruker' ) );
		$this->admin_with( 'Riktig-passord' );
		list( , $result ) = $this->send( 'Annen-bruker' );
		$this->assertArrayHasKey( 'error', $result );
		$this->assertSame( 2, $this->rows( 'dishes' ) );
	}

	public function test_passwords_with_quotes_and_backslashes() {
		$this->some_data();
		// Set elsewhere than the profile (wp_set_password): hashed without slashes.
		$this->admin_with( 'O\'Brien "x" \\ y' );
		list( , $result ) = $this->send( 'O\'Brien "x" \\ y' );
		$this->assertTrue( $result['deleted'] );
	}

	public function test_five_wrong_passwords_then_a_wait() {
		$this->some_data();
		$uid = $this->admin_with( 'Riktig-passord' );
		for ( $i = 0; $i < CMM_Backup::DELETE_TRIES; $i++ ) {
			$this->send( 'feil' );
		}
		// Now even the right one waits.
		list( , $result ) = $this->send( 'Riktig-passord' );
		$this->assertStringContainsString( 'Too many wrong passwords', $result['error'] );
		$this->assertSame( 2, $this->rows( 'dishes' ) );

		// After the wait (the counter gone), the right one works and clears the counter.
		delete_transient( 'cmm_delete_tries_' . $uid );
		$this->send( 'feil' );
		list( , $result ) = $this->send( 'Riktig-passord' );
		$this->assertTrue( $result['deleted'] );
		$this->assertFalse( get_transient( 'cmm_delete_tries_' . $uid ) );
	}

	public function test_needs_the_settings_right_and_a_nonce() {
		$this->some_data();

		// A menu manager (no settings right), even with the right password.
		$id = self::factory()->user->create( array( 'role' => 'cmm_menu_manager', 'user_pass' => 'Riktig-passord' ) );
		wp_set_current_user( $id );
		$_POST['cmm_password'] = 'Riktig-passord';
		try {
			CMM_Backup::delete_all();
			$this->fail( 'A menu manager could delete everything.' );
		} catch ( WPDieException $e ) {
			$this->assertSame( 2, $this->rows( 'dishes' ) );
		}

		// An administrator without the form's nonce.
		$this->admin_with( 'Riktig-passord' );
		$_REQUEST              = array();
		$_POST['cmm_password'] = 'Riktig-passord';
		try {
			CMM_Backup::delete_all();
			$this->fail( 'Deleted without a nonce.' );
		} catch ( WPDieException $e ) {
			$this->assertSame( 2, $this->rows( 'dishes' ) );
		}
	}

	public function test_the_card_on_the_settings_page() {
		$this->admin_with( 'Riktig-passord' );
		$user = wp_get_current_user();
		ob_start();
		$this->call( 'CMM_Admin', 'backup_section' );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'id="cmm-delete-all"', $html );
		$this->assertStringContainsString( 'name="action" value="cmm_delete_all"', $html );
		$this->assertMatchesRegularExpression( '/<input type="password" id="cmm-delete-password" name="cmm_password" autocomplete="current-password" required>/', $html );
		$this->assertStringContainsString( esc_html( $user->user_login ), $html );
		$this->assertStringContainsString( 'name="cmm_reset_settings"', $html );

		// A result of "Delete everything" shows in its box, not as a restore.
		set_transient( 'cmm_backup_result_' . $user->ID, CMM_Backup::wipe(), 300 );
		ob_start();
		$this->call( 'CMM_Admin', 'backup_section' );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'Everything has been deleted: 0 categories, 0 dishes, 0 menus.', $html );
		$this->assertStringNotContainsString( 'The backup has been restored', $html );

		set_transient( 'cmm_backup_result_' . $user->ID, array( 'for' => 'delete', 'error' => 'The password is wrong. Nothing was deleted.' ), 300 );
		ob_start();
		$this->call( 'CMM_Admin', 'backup_section' );
		$html = ob_get_clean();
		$this->assertMatchesRegularExpression( '/id="cmm-delete-all">\s*<h2>[^<]+<\/h2>\s*<div class="notice notice-error inline"><p>The password is wrong/', $html );
	}
}
