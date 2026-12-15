<?php
/**
 * WPForms integration (CMM_WPForms).
 *
 * @package CateringMenuManager
 */

class WPFormsTest extends RMM_TestCase {

	public function set_up() {
		parent::set_up();
		if ( ! post_type_exists( 'wpforms' ) ) {
			register_post_type( 'wpforms' );
		}
	}

	/**
	 * A WPForms form.
	 *
	 * @param bool $with_order_field With the field {cmm_order_summary}.
	 * @return int Form id.
	 */
	public static function make_form( $with_order_field ) {
		if ( ! post_type_exists( 'wpforms' ) ) {
			register_post_type( 'wpforms' );
		}
		$fields = array( 1 => array( 'id' => '1', 'type' => 'name', 'label' => 'Name' ) );
		if ( $with_order_field ) {
			$fields[3] = array( 'id' => '3', 'type' => 'textarea', 'label' => 'Order', 'default_value' => '{cmm_order_summary}' );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'wpforms',
				'post_status'  => 'publish',
				'post_title'   => 'Order form',
				'post_content' => wp_slash( wp_json_encode( array( 'fields' => $fields, 'field_id' => 4, 'settings' => array( 'ajax_submit' => '1' ) ) ) ),
			)
		);
		return $id;
	}

	/**
	 * A draft of one soup, with the order form chosen.
	 *
	 * @return array [ form id, token ].
	 */
	protected function order() {
		$form = self::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart' ) );
		$dish  = $this->dish( array( 'price' => 100 ) );
		$menu  = $this->menu( array(), array( $dish => null ) );
		$order = CMM_Cart::quote( array( 'items' => array( array( 'menu' => $menu, 'dish' => $dish, 'qty' => 2 ) ) ) );
		return array( $form, CMM_Requests::create_draft( $order ) );
	}

	public function test_finding_the_order_form() {
		$this->assertNull( CMM_WPForms::order_form() );
		$this->assertSame( '', CMM_WPForms::checkout_mode() );
		$form = self::make_form( false );
		$this->settings( array( 'order_form_id' => $form ) );
		CMM_WPForms::forget();
		$f = CMM_WPForms::order_form();
		$this->assertSame( 0, $f['field_id'] );
		$this->assertSame( 0, $f['page_id'] );
		$this->assertTrue( $f['ajax'] );
		$this->assertSame( '', CMM_WPForms::checkout_mode() );
		$this->assertSame( array( $form => 'Order form' ), CMM_WPForms::forms() );
		$this->assertTrue( CMM_WPForms::available() );
		$this->assertSame( array(), CMM_WPForms::form_data( self::factory()->post->create() ) );
	}

	public function test_continue_to_order_with_an_order_form_only() {
		$pane = function () {
			$m = new ReflectionMethod( 'CMM_Cart', 'pane' );
			$m->setAccessible( true );
			ob_start();
			$m->invoke( null );
			return ob_get_clean();
		};
		// No order form: no button on the website (its settings are in Look of the cart → Button all the same).
		$this->assertStringNotContainsString( 'cmm-checkout-btn', $pane() );
		$form = self::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart' ) );
		CMM_WPForms::forget();
		$this->assertStringContainsString( '<button type="button" class="cmm-btn cmm-btn--primary cmm-checkout-btn">Continue to order</button>', $pane() );
		// The second button's look (Basics → Buttons).
		$this->settings( array( 'cart_btn_view' => 'secondary' ) );
		$this->assertStringContainsString( '<button type="button" class="cmm-btn cmm-checkout-btn">Continue to order</button>', $pane() );
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-checkout-btn { display: flex; width: var(--cmm-cob-w-d, 100%);', $css );
	}

	public function test_the_order_field_is_added_once() {
		$form = self::make_form( false );
		$this->settings( array( 'order_form_id' => $form ) );
		$this->assertTrue( CMM_WPForms::add_order_field( $form ) );
		$f = CMM_WPForms::order_form();
		$this->assertSame( 4, $f['field_id'] );
		$data = CMM_WPForms::form_data( $form );
		$this->assertSame( '{cmm_order_summary}', $data['fields'][4]['default_value'] );
		$this->assertSame( 5, $data['field_id'] );
		$this->assertSame( '', CMM_WPForms::checkout_mode(), 'On a page: the form is on no page yet.' );
		$this->settings( array( 'order_form_place' => 'cart' ) );
		$this->assertSame( 'cart', CMM_WPForms::checkout_mode() );
		$this->assertFalse( CMM_WPForms::add_order_field( self::factory()->post->create() ) );
	}

	public function test_form_shows_the_order() {
		list( $form, $token ) = $this->order();
		$_GET['cmm_order']    = $token;
		$props = CMM_WPForms::fill_field( array( 'inputs' => array( 'primary' => array( 'attr' => array() ) ) ), array( 'id' => 3 ), array( 'id' => $form ) );
		$this->assertStringContainsString( 'Soup', $props['inputs']['primary']['attr']['value'] );
		$this->assertSame( 'readonly', $props['inputs']['primary']['attr']['readonly'] );
		// Another field or another form: unchanged.
		$this->assertSame( array( 'x' ), CMM_WPForms::fill_field( array( 'x' ), array( 'id' => 1 ), array( 'id' => $form ) ) );

		ob_start();
		CMM_WPForms::inject_fields( array( 'id' => $form ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( 'name="cmm_token" value="' . $token . '"', $html );
		$this->assertStringContainsString( 'localStorage.removeItem("cmm-cart")', $html );
		ob_start();
		CMM_WPForms::inject_fields( array( 'id' => $form + 1000 ) );
		$this->assertSame( '', ob_get_clean() );

		$this->assertStringContainsString( 'Soup', CMM_WPForms::smart_tag_value( '', array( 'id' => $form ), array(), 0, null, 'field-properties' ) );
		$this->assertSame( '', CMM_WPForms::smart_tag_value( '' ) );
		$this->assertArrayHasKey( 'cmm_order_summary', CMM_WPForms::smart_tags( array() ) );
	}

	public function test_sending_the_form_checks_the_order_again() {
		list( $form, $token ) = $this->order();
		$_POST['cmm_token'] = $token;
		$fields = CMM_WPForms::process_filter( array( 3 => array( 'value' => 'Fake: 100 dishes for 1 kr' ) ), array(), array( 'id' => $form ) );
		$this->assertStringContainsString( 'Soup', $fields[3]['value'] );
		$this->assertStringNotContainsString( 'Fake', $fields[3]['value'] );

		CMM_WPForms::process_validate( $fields, array(), array( 'id' => $form ) );
		$this->assertArrayNotHasKey( $form, wpforms()->process->errors );

		CMM_WPForms::process_complete( $fields, array(), array( 'id' => $form ), 55 );
		$this->assertSame( 'sent', CMM_Requests::by_token( $token )['status'] );
		$this->assertStringContainsString( '<table', CMM_WPForms::smart_tag_value( '' ) );
		ob_start();
		CMM_WPForms::output_success( array( 'id' => $form ), array(), 55 );
		$this->assertStringContainsString( 'localStorage', ob_get_clean() );

		// The same order can't be sent twice.
		$this->reset_statics();
		$_POST['cmm_token'] = $token;
		CMM_WPForms::process_filter( $fields, array(), array( 'id' => $form ) );
		CMM_WPForms::process_validate( $fields, array(), array( 'id' => $form ) );
		$this->assertStringContainsString( 'could not find your order', wpforms()->process->errors[ $form ]['header'] );
		wpforms()->process->errors = array();
	}

	public function test_order_text_without_a_draft_is_not_sent() {
		$form = self::make_form( true );
		$this->settings( array( 'order_form_id' => $form ) );
		$fields = CMM_WPForms::process_filter( array( 3 => array( 'value' => '50 dishes, total 1 kr' ) ), array(), array( 'id' => $form ) );
		$this->assertSame( '', $fields[3]['value'], 'Typed order text without an order behind it is emptied.' );

		$_POST['cmm_inline'] = 1;
		CMM_WPForms::process_filter( array( 3 => array( 'value' => '' ) ), array(), array( 'id' => $form ) );
		CMM_WPForms::process_validate( array(), array(), array( 'id' => $form ) );
		$this->assertStringContainsString( 'not chosen any dishes', wpforms()->process->errors[ $form ]['header'] );
		wpforms()->process->errors = array();

		// Another form: untouched.
		$this->assertSame( array( 3 => array( 'value' => 'x' ) ), CMM_WPForms::process_filter( array( 3 => array( 'value' => 'x' ) ), array(), array( 'id' => $form + 1000 ) ) );
	}
}
