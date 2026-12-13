<?php
/**
 * The preview of the appearance (CMM_Preview): demo dishes in temporary
 * tables, demo pictures, the frame in the settings.
 *
 * @package CateringMenuManager
 */

class PreviewTest extends RMM_TestCase {

	public function tear_down() {
		$this->call( 'CMM_Preview', 'demo_off' );
		$this->set_static( 'CMM_Preview', 'on', false );
		remove_filter( 'wp_get_attachment_url', array( 'CMM_Preview', 'picture_url' ) );
		parent::tear_down();
	}

	public function test_the_demo_dishes_are_used_and_the_real_ones_stay() {
		$real = $this->dish( array( 'name' => 'Real dish' ) );
		$this->menu( array( 'name' => 'Real menu' ), array( $real => null ) );

		$this->assertTrue( $this->call( 'CMM_Preview', 'demo_on' ) );
		$this->assertStringContainsString( 'cmmpv_dishes', CMM_DB::t( 'dishes' ) );
		$names = wp_list_pluck( CMM_DB::menus(), 'name' );
		$this->assertSame( array( 'Dinner', 'Lunch', 'Tapas for the table' ), $names );
		$this->assertCount( 11, CMM_DB::dishes() );
		$this->assertNotContains( 'Real dish', wp_list_pluck( CMM_DB::dishes(), 'name' ) );
		// A category inside another, an own price in a menu, a complex menu the customer puts together.
		$cats = wp_list_pluck( CMM_DB::categories(), 'parent_id', 'name' );
		$this->assertSame( 2, $cats['Fish'] );
		$this->assertSame( 189.0, CMM_DB::menu_items( 2 )[6] );
		$tapas = CMM_DB::menu( 3 );
		$this->assertSame( 'fixed', $tapas['menu_type'] );
		$this->assertCount( 2, $tapas['settings']['choice'] );

		// Back: the real ones, unchanged; the temporary tables are gone.
		$this->call( 'CMM_Preview', 'demo_off' );
		$this->assertSame( array(), CMM_DB::$swap );
		$this->assertSame( array( 'Real dish' ), wp_list_pluck( CMM_DB::dishes(), 'name' ) );
		$this->assertSame( array( 'Real menu' ), wp_list_pluck( CMM_DB::menus(), 'name' ) );
	}

	public function test_the_demo_pictures_are_images_of_the_plugin() {
		$this->call( 'CMM_Preview', 'pictures_on' );
		$id = CMM_Preview::picture( 'soup' );
		$this->assertGreaterThan( CMM_Preview::PICS, $id );
		$this->assertSame( 0, CMM_Preview::picture( 'nothing' ) );
		// The same check as for a real picture.
		$this->assertSame( $id, cmm_image_id( $id ) );
		$this->assertSame( CMM_URL . 'assets/preview/soup.webp', wp_get_attachment_url( $id ) );
		$this->assertStringContainsString( 'assets/preview/soup.webp', wp_get_attachment_image( $id, 'medium' ) );
		foreach ( CMM_Preview::picture_names() as $name ) {
			$this->assertFileExists( CMM_DIR . 'assets/preview/' . $name . '.webp' );
		}
		// Other attachments as they were.
		$real = $this->image();
		$this->assertStringNotContainsString( 'assets/preview', wp_get_attachment_url( $real ) );
	}

	public function test_the_menu_of_the_preview_shows_the_demo_dishes_with_their_pictures() {
		$this->as_admin();
		$this->call( 'CMM_Preview', 'pictures_on' );
		$this->assertTrue( $this->call( 'CMM_Preview', 'demo_on' ) );
		// The tab Categories open: the demo Dinner alone (id 1, every category), with its category buttons.
		$one = do_shortcode( '[cmm_menu id="1"]' );
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav[^"]*"[^>]*aria-label="Categories"/', $one );
		$this->assertStringContainsString( 'Dinner', $one );
		$html = do_shortcode( '[cmm_menu]' );
		foreach ( array( 'Tomato soup', 'Baked salmon', 'Tapas for the table' ) as $name ) {
			$this->assertStringContainsString( $name, $html );
		}
		$this->assertStringContainsString( 'assets/preview/salmon.webp', $html );
		$this->call( 'CMM_Preview', 'demo_off' );
	}

	public function test_the_unsaved_settings_are_cleaned_as_when_saving() {
		$out = CMM_Admin::sanitize_settings(
			array(
				'accent_color' => '#1e7a46',
				'text_color'   => 'not a colour',
				'design'       => 'nothing',
			)
		);
		$this->assertSame( '#1e7a46', $out['accent_color'] );
		$this->assertSame( cmm_default_settings()['text_color'], $out['text_color'] );
		$this->assertSame( 'classic', $out['design'] );
		// The same as saving: what is left out comes from the defaults (cmm_settings()).
		add_filter(
			'pre_option_cmm_settings',
			static function () use ( $out ) {
				return $out;
			}
		);
		$this->assertSame( '#1e7a46', cmm_setting( 'accent_color' ) );
		$this->assertSame( cmm_default_settings()['cart_title'], cmm_setting( 'cart_title' ) );
		remove_all_filters( 'pre_option_cmm_settings' );
	}

	public function test_only_who_may_change_the_settings_gets_the_address() {
		$this->as_admin();
		$this->assertTrue( CMM_Preview::can() );
		$url = CMM_Preview::url();
		$this->assertStringContainsString( 'cmm_preview=1', $url );
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
		$this->assertSame( 1, wp_verify_nonce( $q['_wpnonce'], CMM_Preview::NONCE ) );

		$this->as_manager();
		$this->assertFalse( CMM_Preview::can() );
	}

	public function test_the_settings_page_has_the_preview_on_the_right() {
		$this->as_admin();
		set_current_screen( 'dashboard' );
		ob_start();
		CMM_Admin::page_settings();
		$html = ob_get_clean();
		$this->assertMatchesRegularExpression( '/<aside class="cmm-pv" id="cmm-pv" data-url="[^"]*cmm_preview=1[^"]*"[^>]* hidden>/', $html );
		$this->assertMatchesRegularExpression( '/<button type="button" class="cmm-btn cmm-btn--primary cmm-pv-update" data-pv-update aria-controls="cmm-pv" hidden>.*?Update the preview<\/button>/', $html );
		$this->assertStringNotContainsString( 'Hide the preview', $html, 'The preview is always there.' );
		set_current_screen( 'front' );
	}
}
