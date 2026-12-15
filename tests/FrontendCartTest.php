<?php
/**
 * The cart on the website, the notes for the administrator, the WPBakery element, the owner's texts (CMM_Cart, CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendCartTest extends RMM_Frontend_TestCase {

	public function test_cart_icon_on_each_screen() {
		// By default: the icon with the number on it, the text only for screen readers, 22px everywhere.
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( '--cmm-icon-d:22px;--cmm-icon-t:22px;--cmm-icon-m:22px;', $icon );
		$this->assertMatchesRegularExpression( '/<span class="cmm-carticon__icon" aria-hidden="true">.*<span class="cmm-carticon__count" hidden><\/span><\/span>/s', $icon );
		$this->assertStringContainsString( '<span class="cmm-carticon__text cmm-sr">', $icon );
		$this->assertStringNotContainsString( 'cmm-carticon__total', $icon );
		// Icon and text with the sum on a computer, the text only with the number after it on a phone, 30px there.
		$this->settings(
			array(
				'cart_icon_view' => array( 'd' => 'both', 't' => '', 'm' => 'text' ),
				'cart_icon_show' => array( 'd' => 'total', 't' => '', 'm' => 'count' ),
				'cart_icon_size' => array( 'd' => '22', 't' => '', 'm' => '30' ),
			)
		);
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( '--cmm-icon-m:30px;', $icon );
		$this->assertStringContainsString( '<span class="cmm-carticon__icon cmm-hide-m" aria-hidden="true">', $icon );
		$this->assertStringContainsString( '<span class="cmm-carticon__text">', $icon, 'The text shows on every screen.' );
		$this->assertStringContainsString( 'cmm-carticon__count--text cmm-hide-d cmm-hide-t" hidden>', $icon, 'The number after the text: on a phone only.' );
		$this->assertStringContainsString( '<span class="cmm-carticon__total cmm-hide-m">', $icon );
		$this->assertStringNotContainsString( '<span class="cmm-carticon__count hidden', $icon );
		// An attribute: every screen.
		$this->assertStringContainsString( '--cmm-icon-d:40px;--cmm-icon-t:40px;--cmm-icon-m:40px;', $this->sc( '[cmm_cart_icon size="40" view="icon" show="none"]' ) );
		// The text's own font: its typography rule.
		$this->settings( array( 'type_carticon_weight' => array( 'd' => '700', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( '.cmm-carticon .cmm-carticon__text{', cmm_type_css() );
	}

	public function test_cart_parts() {
		$this->assertTrue( CMM_Cart::active() );
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( 'cmm-carticon', $icon );
		foreach ( array( 'text', 'both' ) as $view ) {
			foreach ( array( 'total', 'both', 'none' ) as $show ) {
				$this->settings( array( 'cart_icon_view' => $view, 'cart_icon_show' => $show, 'cart_icon_text' => 'Basket', 'cart_icon_img' => $this->ids['img'] ) );
				$this->assertNotSame( '', $this->sc( '[cmm_cart_icon size="30"]' ) );
			}
		}
		$this->assertStringContainsString( 'cmm-fab--inline', $this->sc( '[cmm_cart_button]' ) );
		$this->assertStringContainsString( 'cmm-fab--float', $this->sc( '[cmm_cart_button float="yes"]' ) );
		$this->assertStringContainsString( 'cmm-cart', $this->sc( '[cmm_cart]' ) );
		$this->settings( array( 'cart_click' => 'page', 'cart_page_id' => self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertStringContainsString( 'href=', $this->sc( '[cmm_cart_button]' ) );
		$this->assertNotSame( '', CMM_Cart::cart_page_url() );

		$this->assertStringContainsString( 'cmm-carticon', CMM_Cart::menu_item( '<a>x</a>', (object) array( 'title' => '[cmm_cart_icon size="20"]' ) ) );
		$this->assertStringContainsString( 'cmm-fab', CMM_Cart::menu_item( '<a>x</a>', (object) array( 'title' => '[cmm_cart_button]' ) ) );
		$this->assertSame( '<a href="/x">X</a>', CMM_Cart::menu_item( '<a href="/x">X</a>', (object) array( 'title' => 'About' ) ) );
		$this->assertSame( 'x', CMM_Cart::menu_item( 'x', null ) );

		$this->assertArrayNotHasKey( 'img', CMM_Cart::parts() ); // The photos: Look of the cart → Photo of the dish, each screen.
		$this->settings( array( 'cart_show_img' => array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		$this->assertStringContainsString( 'cmm-cart--no-img-m', $this->sc( '[cmm_cart]' ) );
		$this->assertStringNotContainsString( 'cmm-cart--no-img ', $this->sc( '[cmm_cart]' ) );
		$this->settings( array( 'cart_show_img' => 0 ) );
		$this->assertStringContainsString( 'cmm-cart--no-img ', $this->sc( '[cmm_cart]' ) );
		$this->assertNotSame( '', CMM_Cart::default_note() );
		$this->assertNotSame( '', CMM_Cart::title() );
		$this->assertNotSame( '', CMM_Cart::note() );
		$this->assertArrayHasKey( 'icon', CMM_Cart::icon_views() );
		$this->assertArrayHasKey( 'count', CMM_Cart::icon_shows() );
		$this->assertNotSame( '', CMM_Cart::icon_text() );
		$this->assertStringContainsString( '<svg', CMM_Cart::svg( 20 ) );

		CMM_Cart::enqueue();
		$this->assertTrue( wp_script_is( 'cmm-cart', 'enqueued' ) );
		$this->assertStringContainsString( '"toast":"1"', wp_scripts()->get_data( 'cmm-cart', 'data' ), 'The message after “Add”: on by default.' );
		// Off (Look of the cart → Behaviour): cart.js shows no message, the button and the cart icon do.
		$this->settings( array( 'cart_toast' => 0 ) );
		wp_deregister_script( 'cmm-cart' );
		CMM_Cart::enqueue();
		$this->assertStringContainsString( '"toast":"0"', wp_scripts()->get_data( 'cmm-cart', 'data' ) );
		ob_start();
		CMM_Cart::footer();
		$this->assertStringContainsString( 'cmm-cart', ob_get_clean() );
	}

	public function test_cart_order_step_with_the_form_in_the_cart() {
		$form = WPFormsTest::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart', 'cart_click' => 'modal' ) );
		ob_start();
		CMM_Cart::footer();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'cmm-orderstep', $html );
		$this->assertStringContainsString( 'wpforms-form', $html );
		$this->assertStringContainsString( 'cmm-drawer--modal', $html );
	}

	public function test_notes_for_the_administrator_as_pop_ups() {
		$this->assertSame( 100, has_action( 'wp_footer', array( 'CMM_Frontend', 'admin_popups' ) ) );

		// A visitor: nothing.
		ob_start();
		CMM_Frontend::admin_popups();
		$this->assertSame( '', ob_get_clean() );

		// An administrator: the pop-up script, which takes the notes out of the menu.
		$this->as_admin();
		ob_start();
		CMM_Frontend::admin_popups();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'id="cmm-adminpop-js"', $html );
		$this->assertStringContainsString( ".cmm-preview-bar, .cmm-admin-notice", $html );
		$this->assertStringContainsString( '"Only you as an administrator see this"', $html );
		$this->assertStringContainsString( 'sessionStorage', $html );

		// The notes are still printed in the menu (they stay there without JavaScript).
		$menu = $this->menu( array( 'status' => 'draft' ), array( $this->dish() => null ) );
		$this->assertStringContainsString( 'cmm-preview-bar', do_shortcode( '[cmm_menu id="' . $menu . '"]' ) );
	}

	public function test_the_form_in_the_cart_keeps_its_own_style() {
		// Through the shortcode of WPForms (it prints the form's theme), not wpforms_display() alone.
		$form = WPFormsTest::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart' ) );
		add_shortcode(
			'wpforms',
			static function ( $atts ) {
				return '<style id="wpforms-css-vars-' . (int) $atts['id'] . '"></style><form class="wpforms-form"></form>';
			}
		);
		ob_start();
		CMM_Cart::footer();
		$html = ob_get_clean();
		remove_shortcode( 'wpforms' );
		$this->assertStringContainsString( '<style id="wpforms-css-vars-' . $form . '">', $html );
	}

	public function test_no_cart_without_a_menu_that_takes_orders() {
		global $wpdb;
		$wpdb->query( 'UPDATE ' . CMM_DB::t( 'menus' ) . ' SET ordering = 0' ); // phpcs:ignore
		$this->set_static( 'CMM_Cart', 'active', null );
		$this->assertFalse( CMM_Cart::active() );
		CMM_Cart::enqueue();
		ob_start();
		CMM_Cart::footer();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_wpbakery_element() {
		$this->assertNull( CMM_WPBakery::register(), 'Without WPBakery nothing happens.' );
		require_once __DIR__ . '/stubs-wpbakery.php';
		CMM_WPBakery::register();
		$this->assertSame( 'catalog_commerce', rmm_vc_mapped()['base'] );
	}

	public function test_wpbakery_names_under_the_shortcodes() {
		wp_register_script( 'vc-backend-min-js', 'https://example.org/vc.js', array(), '1', true );
		$hidden = $this->category( array( 'name' => 'Secret', 'is_hidden' => 1 ) );
		$draft  = $this->menu( array( 'name' => 'Draft & co', 'status' => 'draft' ) );
		CMM_WPBakery::names_assets();
		$this->assertTrue( wp_script_is( 'cmm-admin-wpbakery' ) );
		$data = wp_scripts()->get_data( 'cmm-admin-wpbakery', 'data' );
		$this->assertSame( 1, preg_match( '/CMM_WPB = (\{.*\});/', $data, $m ) );
		$d = json_decode( $m[1], true );
		$this->assertSame( array( 'Draft & co', 0 ), $d['menus'][ $draft ] );
		$this->assertSame( array( 'Secret', 0 ), $d['cats'][ $hidden ] );
		// The elements' show="name,dishes": the names of their parts.
		$this->assertSame( array( 'image', 'name', 'description', 'search', 'catnav', 'filters', 'dishes', 'price' ), array_keys( $d['i18n']['parts'] ) );
		$this->assertSame( array( 'Category', 'Complex menu' ), array( $d['i18n']['category'], $d['i18n']['complex'] ) );
		$js = file_get_contents( CMM_DIR . 'assets/admin-wpbakery.js' );
		foreach ( array( 'cmm_complex:', 'shown(a, MENU)', "l.indexOf('dishes') !== -1" ) as $part ) {
			$this->assertStringContainsString( $part, $js, $part );
		}
	}

	public function test_texts_of_the_owner_are_shown_on_the_website() {
		$key = CMM_Texts::key( 'Your order' );
		CMM_Texts::save( array( $key => ' Basket <b>x</b> ', 'unknown' => 'x', CMM_Texts::key( 'Add' ) => '' ) );
		$this->assertSame( array( $key => 'Basket x' ), CMM_Texts::saved() );
		$this->assertSame( 'Basket x', CMM_Texts::filter( 'Din bestilling', 'Your order' ) );
		$this->assertSame( 'Add', CMM_Texts::filter( 'Add', 'Add' ) );
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
		$this->assertSame( 'Your order', CMM_Texts::filter( 'Your order', 'Your order' ), 'The admin keeps the standard texts.' );
		$this->set_static( 'CMM_I18n', 'context', 'site' );
		$this->assertArrayHasKey( 'cart', CMM_Texts::groups() );

		// The older settings are taken over.
		delete_option( CMM_Texts::OPTION );
		$this->settings( array( 'cart_title' => 'My cart', 'cart_note' => 'Call us' ) );
		$saved = CMM_Texts::saved();
		$this->assertSame( 'My cart', $saved[ $key ] );
		$this->assertContains( 'Call us', $saved );
	}
}
