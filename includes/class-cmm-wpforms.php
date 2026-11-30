<?php
/**
 * WPForms integration.
 *
 * Set-up (once, in WPForms): a field whose default value is the smart tag
 * {cmm_order_summary} (“Menu: order summary”), e.g. a Paragraph Text field
 * “Order”, and the form placed on any page. The plugin finds that form and,
 * through WPForms' own record of form locations, the page it is on.
 *
 * Flow: the visitor fills the cart (CMM_Cart) → "Continue to order" checks
 * the cart on the server, stores a draft and sends the visitor to that page,
 * with the draft's token in the address (?cmm_order=…). There the field gets
 * the order text (read-only) and the form a hidden token field. Everything
 * else (date, delivery, contact details …) is the shop's own form fields.
 * On submit the draft is checked again with current prices and rules and
 * the order text is written into the field again, so it can't be faked.
 *
 * The shop's e-mail is a normal WPForms notification; the order appears
 * there with the field, or anywhere with the same smart tag.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_WPForms {

	/**
	 * Query parameter that carries the draft token to the order page.
	 */
	const TOKEN_PARAM = 'cmm_order';

	/**
	 * Smart tag that marks the order field (without braces).
	 */
	const TAG = 'cmm_order_summary';

	/**
	 * The order form found on this request (false = not looked up yet).
	 *
	 * @var array|null|false
	 */
	protected static $order_form = false;

	/**
	 * Current submission context.
	 *
	 * @var array|null
	 */
	protected static $current = null;

	/**
	 * Draft lookups on this request: form id => context|null.
	 *
	 * @var array
	 */
	protected static $drafts = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'wpforms_field_properties', array( __CLASS__, 'fill_field' ), 10, 3 );
		add_action( 'wpforms_display_submit_before', array( __CLASS__, 'inject_fields' ), 10, 1 );
		add_filter( 'wpforms_process_filter', array( __CLASS__, 'process_filter' ), 10, 3 );
		add_action( 'wpforms_process', array( __CLASS__, 'process_validate' ), 10, 3 );
		add_action( 'wpforms_process_complete', array( __CLASS__, 'process_complete' ), 10, 4 );
		add_action( 'wpforms_frontend_output_success', array( __CLASS__, 'output_success' ), 10, 3 );
		add_filter( 'wpforms_smart_tags', array( __CLASS__, 'smart_tags' ) );
		add_filter( 'wpforms_smarttags_process_' . self::TAG . '_value', array( __CLASS__, 'smart_tag_value' ), 10, 6 );
	}

	/**
	 * Is WPForms active?
	 */
	public static function available() {
		return function_exists( 'wpforms' );
	}

	/**
	 * WPForms forms: id => title.
	 */
	public static function forms() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => 'wpforms', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC' ) ) as $p ) {
			$out[ $p->ID ] = $p->post_title;
		}
		return $out;
	}

	/**
	 * Form exists.
	 *
	 * @param int $id Form id.
	 */
	public static function form_exists( $id ) {
		$p = get_post( $id );
		return $p && 'wpforms' === $p->post_type && 'publish' === $p->post_status;
	}

	/**
	 * Fields of a form (decoded).
	 *
	 * @param int $id Form id.
	 */
	public static function form_fields( $id ) {
		$data = self::form_data( $id );
		return isset( $data['fields'] ) && is_array( $data['fields'] ) ? $data['fields'] : array();
	}

	/**
	 * A form's data (decoded), empty when it is not a WPForms form.
	 *
	 * @param int $id Form id.
	 */
	public static function form_data( $id ) {
		$p = get_post( $id );
		if ( ! $p || 'wpforms' !== $p->post_type ) {
			return array();
		}
		$data = function_exists( 'wpforms_decode' ) ? wpforms_decode( $p->post_content ) : json_decode( $p->post_content, true );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * The order form chosen in Settings → Ordering → Cart, its order field
	 * (the field whose default value holds {cmm_order_summary}; 0 when the
	 * form has none yet) and the published page it is placed on (WPForms
	 * keeps the form's locations itself).
	 *
	 * @return array|null [ form_id, field_id, title, page_id, ajax ] – page_id
	 *                    is 0 when the form is not on a published page.
	 */
	public static function order_form() {
		if ( false !== self::$order_form ) {
			return self::$order_form;
		}
		self::$order_form = null;
		$id               = (int) cmm_settings()['order_form_id'];
		if ( ! $id || ! self::available() || ! isset( self::forms()[ $id ] ) ) {
			return null;
		}
		$data  = self::form_data( $id );
		$field = 0;
		foreach ( isset( $data['fields'] ) ? (array) $data['fields'] : array() as $fid => $f ) {
			if ( ! empty( $f['default_value'] ) && false !== strpos( (string) $f['default_value'], '{' . self::TAG . '}' ) ) {
				$field = (int) $fid;
				break;
			}
		}
		self::$order_form = array(
			'form_id'  => $id,
			'field_id' => $field,
			'title'    => self::forms()[ $id ],
			'page_id'  => self::form_page( $id ),
			'ajax'     => ! empty( $data['settings']['ajax_submit'] ),
		);
		return self::$order_form;
	}

	/**
	 * Forget the order form found in this request (the settings changed).
	 */
	public static function forget() {
		self::$order_form = false;
	}

	/**
	 * How “Continue to order” works now: 'page' (to the page of the form),
	 * 'cart' (the form as a second step in the cart), '' (not ready: no form,
	 * no order field, or – for 'page' – the form is on no page).
	 */
	public static function checkout_mode() {
		$form = self::order_form();
		if ( ! $form || ! $form['field_id'] ) {
			return '';
		}
		if ( 'cart' === cmm_settings()['order_form_place'] ) {
			return 'cart';
		}
		return $form['page_id'] ? 'page' : '';
	}

	/**
	 * Add the field “Order” (paragraph text, default value {cmm_order_summary})
	 * at the end of a form. The owner sees it in the WPForms builder and can
	 * rename or move it.
	 *
	 * @param int $id Form id.
	 * @return bool Done.
	 */
	public static function add_order_field( $id ) {
		$data = self::form_data( $id );
		if ( ! $data || ! function_exists( 'wpforms' ) ) {
			return false;
		}
		$fields = isset( $data['fields'] ) ? (array) $data['fields'] : array();
		// The label in the language of the website (the customers see it), not of the admin.
		CMM_I18n::load( CMM_I18n::locale( 'site' ) );
		$label = __( 'Order', 'restaurant-menu-manager' );
		CMM_I18n::load( CMM_I18n::locale( is_admin() ? 'admin' : 'site' ) );
		$next   = isset( $data['field_id'] ) ? (int) $data['field_id'] : 0;
		$next   = max( $next, $fields ? max( array_map( 'intval', array_keys( $fields ) ) ) + 1 : 0 );
		$fields[ $next ] = array(
			'id'            => (string) $next,
			'type'          => 'textarea',
			'label'         => $label,
			'description'   => '',
			'required'      => '0',
			'size'          => 'large',
			'placeholder'   => '',
			'default_value' => '{' . self::TAG . '}',
			'css'           => '',
		);
		$data['fields']   = $fields;
		$data['field_id'] = $next + 1;
		$data['id']       = (int) $id;
		$handler          = method_exists( wpforms(), 'obj' ) ? wpforms()->obj( 'form' ) : wpforms()->form;
		$done             = $handler ? (bool) $handler->update( $id, wp_slash( $data ) ) : false;
		self::$order_form = false;
		return $done;
	}
	/**
	 * First published page or post a form is placed on.
	 *
	 * @param int $form_id Form id.
	 * @return int Post id, 0 when none.
	 */
	protected static function form_page( $form_id ) {
		$locations = get_post_meta( $form_id, 'wpforms_form_locations', true );
		foreach ( is_array( $locations ) ? $locations : array() as $loc ) {
			$id = isset( $loc['id'] ) ? (int) $loc['id'] : 0;
			if ( $id && 'publish' === get_post_status( $id ) ) {
				return $id;
			}
		}
		return 0;
	}

	/**
	 * Address of the page with the order form, when ordering is on for the
	 * menu and the form is set up.
	 *
	 * @param array $menu Menu.
	 * @return string Page address, or '' when something is missing.
	 */
	public static function order_page_url( $menu ) {
		$form = $menu['ordering'] && 'page' === self::checkout_mode() ? self::order_form() : null;
		return $form ? (string) get_permalink( $form['page_id'] ) : '';
	}

	/**
	 * Draft token sent with this request (address or re-sent form).
	 */
	protected static function request_token() {
		// phpcs:disable WordPress.Security.NonceVerification -- a random token, checked against the database.
		$raw = '';
		if ( isset( $_POST['cmm_token'] ) ) {
			$raw = wp_unslash( $_POST['cmm_token'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		} elseif ( isset( $_GET[ self::TOKEN_PARAM ] ) ) {
			$raw = wp_unslash( $_GET[ self::TOKEN_PARAM ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}
		// phpcs:enable
		return preg_replace( '/[^A-Za-z0-9]/', '', (string) $raw );
	}

	/**
	 * Is this the order form?
	 *
	 * @param int $form_id Form id.
	 */
	protected static function is_order_form( $form_id ) {
		$form = self::order_form();
		return $form && $form['form_id'] === (int) $form_id;
	}

	/**
	 * The open draft for the order form being shown, if the visitor came from
	 * the cart.
	 *
	 * @param int $form_id Form id.
	 * @return array|null [ 'request' => array, 'quote' => array (CMM_Cart::quote()) ].
	 */
	protected static function draft_for_form( $form_id ) {
		$form_id = (int) $form_id;
		if ( array_key_exists( $form_id, self::$drafts ) ) {
			return self::$drafts[ $form_id ];
		}
		$ctx     = null;
		$token   = self::is_order_form( $form_id ) ? self::request_token() : '';
		$request = $token ? CMM_Requests::by_token( $token ) : null;
		if ( $request && 'draft' === $request['status'] ) {
			$ctx = array(
				'request' => $request,
				'quote'   => CMM_Cart::quote( CMM_Cart::from_request( $request ) ),
			);
		}
		self::$drafts[ $form_id ] = $ctx;
		return $ctx;
	}

	/**
	 * Put the order text into the order field (read-only).
	 *
	 * @param array $properties Field properties.
	 * @param array $field      Field.
	 * @param array $form_data  Form data.
	 */
	public static function fill_field( $properties, $field, $form_data ) {
		$ctx  = self::draft_for_form( isset( $form_data['id'] ) ? $form_data['id'] : 0 );
		$form = self::order_form();
		if ( ! $ctx || (int) $field['id'] !== $form['field_id'] ) {
			return $properties;
		}
		$properties['inputs']['primary']['attr']['value']    = CMM_Cart::summary_text( $ctx['quote'] );
		$properties['inputs']['primary']['attr']['readonly'] = 'readonly';
		return $properties;
	}

	/**
	 * Hidden token field, and emptying the cart once the form is sent.
	 *
	 * @param array $form_data Form data.
	 */
	public static function inject_fields( $form_data ) {
		$form_id = isset( $form_data['id'] ) ? (int) $form_data['id'] : 0;
		// On the order form always: in the cart (second step) the field is filled by cart.js.
		if ( ! self::is_order_form( $form_id ) ) {
			return;
		}
		echo '<input type="hidden" name="cmm_token" value="' . esc_attr( self::request_token() ) . '">';
		// AJAX forms: the cart in the browser is emptied after a successful send.
		echo '<script>window.jQuery && jQuery(document).on("wpformsAjaxSubmitSuccess", function (e) { if (jQuery(e.target).find("input[name=cmm_token]").length) { try { localStorage.removeItem("' . CMM_Cart::STORAGE . '"); } catch (x) {} if (window.CMMCart) { window.CMMCart.clear(); } } });</script>';
	}

	/**
	 * Check the draft again and write the order text into the chosen field.
	 *
	 * @param array $fields    Fields.
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 */
	public static function process_filter( $fields, $entry, $form_data ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WPForms verifies its own submission.
		if ( ! self::is_order_form( $form_data['id'] ) ) {
			return $fields;
		}
		if ( empty( $_POST['cmm_token'] ) ) {
			// The form on the page of the cart: without dishes it is not sent.
			if ( ! empty( $_POST['cmm_inline'] ) ) {
				self::$current = array(
					'request' => null,
					'quote'   => null,
					'errors'  => array( __( 'You have not chosen any dishes yet.', 'restaurant-menu-manager' ) ),
				);
			}
			return $fields;
		}
		// phpcs:enable
		$request = CMM_Requests::by_token( self::request_token() );
		$errors  = array();
		$quote   = null;

		if ( ! $request || 'draft' !== $request['status'] ) {
			$errors[] = __( 'We could not find your order. Go back to the menu and click “Continue to order” again.', 'restaurant-menu-manager' );
		} else {
			$quote = CMM_Cart::quote( CMM_Cart::from_request( $request ) );
			if ( ! $quote['ok'] ) {
				$errors = $quote['errors'];
			}
		}

		self::$current = array(
			'request' => $request,
			'quote'   => $quote,
			'errors'  => $errors,
		);

		$fid = self::order_form()['field_id'];
		if ( ! $errors && isset( $fields[ $fid ] ) ) {
			$fields[ $fid ]['value'] = CMM_Cart::summary_text( $quote );
		}
		return $fields;
	}

	/**
	 * Block the submission when the order is not valid any more.
	 *
	 * @param array $fields    Fields.
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 */
	public static function process_validate( $fields, $entry, $form_data ) {
		if ( ! self::$current || ! self::$current['errors'] ) {
			return;
		}
		$process = function_exists( 'wpforms' ) ? ( method_exists( wpforms(), 'obj' ) ? wpforms()->obj( 'process' ) : wpforms()->process ) : null;
		if ( $process ) {
			$process->errors[ $form_data['id'] ]['header'] = implode( '<br>', array_map( 'esc_html', self::$current['errors'] ) );
		}
	}

	/**
	 * Mark the order as sent (the e-mail is sent by WPForms itself).
	 *
	 * @param array $fields    Fields.
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 * @param int   $entry_id  Entry id.
	 */
	public static function process_complete( $fields, $entry, $form_data, $entry_id ) {
		$c = self::$current;
		if ( ! $c || $c['errors'] || ! $c['request'] ) {
			return;
		}
		CMM_Requests::mark_sent( $c['request']['id'], $c['quote'], $entry_id );
	}

	/**
	 * Form sent without AJAX: empty the cart in the browser.
	 *
	 * @param array $form_data Form data.
	 * @param array $fields    Fields.
	 * @param int   $entry_id  Entry id.
	 */
	public static function output_success( $form_data, $fields, $entry_id ) {
		$c = self::$current;
		if ( ! $c || $c['errors'] || ! $c['request'] ) {
			return;
		}
		echo '<script>try { localStorage.removeItem("' . CMM_Cart::STORAGE . '"); } catch (x) {}</script>';
	}

	/**
	 * Register smart tag for WPForms notifications.
	 *
	 * @param array $tags Tags.
	 */
	public static function smart_tags( $tags ) {
		$tags[ self::TAG ] = __( 'Menu: order summary', 'restaurant-menu-manager' );
		return $tags;
	}

	/**
	 * Smart tag value: the order as text in a form field, as a table in
	 * e-mails; empty when there is no order (never the raw tag).
	 *
	 * @param mixed  $value     Value.
	 * @param array  $form_data Form data.
	 * @param array  $fields    Fields.
	 * @param int    $entry_id  Entry id.
	 * @param object $tag       Smart tag object.
	 * @param string $context   Where the tag is used.
	 */
	public static function smart_tag_value( $value, $form_data = array(), $fields = array(), $entry_id = 0, $tag = null, $context = '' ) {
		if ( 'field-properties' === $context ) {
			$ctx = self::draft_for_form( isset( $form_data['id'] ) ? $form_data['id'] : 0 );
			return $ctx ? CMM_Cart::summary_text( $ctx['quote'] ) : '';
		}
		if ( self::$current && self::$current['quote'] ) {
			return CMM_Cart::summary_html( self::$current['quote'] );
		}
		return '';
	}
}
