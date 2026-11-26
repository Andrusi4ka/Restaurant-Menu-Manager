<?php
/**
 * WPForms integration.
 *
 * Flow: the visitor builds an order in the menu → "Gå videre til bestilling"
 * stores a draft (token) after server validation → the linked WPForms form is
 * shown with a hidden token field → on submit we re-validate the draft with
 * current prices/rules, fill the summary fields, save the request and send
 * e-mails.
 *
 * Field mapping by CSS class (Field Options → Advanced → CSS Classes):
 *   cmm-order-summary  – the complete order as text (hidden or textarea field)
 *   cmm-event-date     – chosen date
 *   cmm-event-time     – chosen time
 *   cmm-fulfilment     – "Levering" / "Henting"
 *   cmm-guests         – number of persons
 *   cmm-total          – estimated total
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_WPForms {

	/**
	 * Menu id while our checkout form is being rendered.
	 *
	 * @var int
	 */
	protected static $rendering = 0;

	/**
	 * Current submission context.
	 *
	 * @var array|null
	 */
	protected static $current = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wpforms_display_submit_before', array( __CLASS__, 'inject_fields' ), 10, 1 );
		add_filter( 'wpforms_process_filter', array( __CLASS__, 'process_filter' ), 10, 3 );
		add_action( 'wpforms_process', array( __CLASS__, 'process_validate' ), 10, 3 );
		add_action( 'wpforms_process_complete', array( __CLASS__, 'process_complete' ), 10, 4 );
		add_filter( 'wpforms_smart_tags', array( __CLASS__, 'smart_tags' ) );
		add_filter( 'wpforms_smarttags_process_cmm_order_summary_value', array( __CLASS__, 'smart_tag_value' ) );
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
		$p = get_post( $id );
		if ( ! $p || 'wpforms' !== $p->post_type ) {
			return array();
		}
		$data = function_exists( 'wpforms_decode' ) ? wpforms_decode( $p->post_content ) : json_decode( $p->post_content, true );
		return isset( $data['fields'] ) && is_array( $data['fields'] ) ? $data['fields'] : array();
	}

	/**
	 * Render the linked form inside our checkout.
	 *
	 * @param array $menu Menu.
	 */
	public static function render_form( $menu ) {
		self::$rendering = (int) $menu['id'];
		$html            = do_shortcode( '[wpforms id="' . (int) $menu['wpforms_id'] . '" title="false" description="false"]' );
		self::$rendering = 0;
		return $html;
	}

	/**
	 * Hidden fields inside our checkout form.
	 *
	 * @param array $form_data Form data.
	 */
	public static function inject_fields( $form_data ) {
		if ( ! self::$rendering ) {
			return;
		}
		// Keep the token after a non-AJAX submit with validation errors.
		$token = isset( $_POST['cmm_token'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', wp_unslash( $_POST['cmm_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		echo '<input type="hidden" name="cmm_token" class="cmm-token" value="' . esc_attr( $token ) . '">';
		echo '<input type="hidden" name="cmm_menu" value="' . esc_attr( self::$rendering ) . '">';
	}

	/**
	 * Map CSS classes → quote values.
	 *
	 * @param array $quote Quote.
	 */
	protected static function mapped_values( $quote ) {
		return array(
			'cmm-order-summary' => CMM_Quote::summary_text( $quote ),
			'cmm-event-date'    => CMM_Quote::format_date( $quote['date'] ),
			'cmm-event-time'    => $quote['time'],
			'cmm-fulfilment'    => $quote['fulfilment_label'],
			'cmm-guests'        => (string) $quote['persons'],
			'cmm-total'         => cmm_money( $quote['total'] ),
		);
	}

	/**
	 * Which form field ids are filled by us: field_id => css key.
	 *
	 * @param array $form_data Form data.
	 * @param array $menu      Menu.
	 */
	protected static function mapped_fields( $form_data, $menu ) {
		$out = array();
		foreach ( (array) ( isset( $form_data['fields'] ) ? $form_data['fields'] : array() ) as $fid => $f ) {
			$css = isset( $f['css'] ) ? ' ' . $f['css'] . ' ' : '';
			foreach ( array( 'cmm-order-summary', 'cmm-event-date', 'cmm-event-time', 'cmm-fulfilment', 'cmm-guests', 'cmm-total' ) as $class ) {
				if ( false !== strpos( $css, ' ' . $class . ' ' ) ) {
					$out[ (int) $fid ] = $class;
				}
			}
		}
		$sf = (int) $menu['settings']['summary_field'];
		if ( $sf && isset( $form_data['fields'][ $sf ] ) ) {
			$out[ $sf ] = 'cmm-order-summary';
		}
		return $out;
	}

	/**
	 * Validate the draft and fill mapped fields with server-side values.
	 *
	 * @param array $fields    Fields.
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 */
	public static function process_filter( $fields, $entry, $form_data ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WPForms verifies its own submission.
		if ( empty( $_POST['cmm_menu'] ) ) {
			return $fields;
		}
		$menu = CMM_DB::menu( absint( $_POST['cmm_menu'] ) );
		if ( ! $menu || (int) $menu['wpforms_id'] !== (int) $form_data['id'] ) {
			return $fields;
		}
		$token = isset( $_POST['cmm_token'] ) ? sanitize_text_field( wp_unslash( $_POST['cmm_token'] ) ) : '';
		// phpcs:enable
		$request = CMM_Requests::by_token( $token );
		$errors  = array();
		$quote   = null;

		if ( ! $request || $request['menu_id'] !== (int) $menu['id'] || 'draft' !== $request['status'] ) {
			$errors[] = __( 'Vi fant ikke bestillingen din. Gå tilbake til menyen og trykk «Gå videre til bestilling» på nytt.', 'catering-menu-manager' );
		} else {
			$quote = CMM_Quote::quote( $menu, $request['cart'] );
			if ( ! $quote['ok'] ) {
				$errors = $quote['errors'];
			}
		}

		self::$current = array(
			'menu'    => $menu,
			'request' => $request,
			'quote'   => $quote,
			'errors'  => $errors,
			'mapped'  => self::mapped_fields( $form_data, $menu ),
		);

		if ( ! $errors ) {
			$values = self::mapped_values( $quote );
			foreach ( self::$current['mapped'] as $fid => $class ) {
				if ( isset( $fields[ $fid ] ) ) {
					$fields[ $fid ]['value'] = $values[ $class ];
				}
			}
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
	 * Register smart tag for WPForms notifications.
	 *
	 * @param array $tags Tags.
	 */
	public static function smart_tags( $tags ) {
		$tags['cmm_order_summary'] = __( 'Catering: bestillingssammendrag', 'catering-menu-manager' );
		return $tags;
	}

	/**
	 * Smart tag value.
	 *
	 * @param mixed $value Value.
	 */
	public static function smart_tag_value( $value ) {
		if ( self::$current && self::$current['quote'] ) {
			return CMM_Quote::summary_html( self::$current['quote'] );
		}
		return $value;
	}

	/**
	 * Body of the shop's e-mail (WPForms notification).
	 */
	public static function notification_message() {
		$rows = array(
			1 => __( 'Navn', 'catering-menu-manager' ),
			2 => __( 'E-post', 'catering-menu-manager' ),
			3 => __( 'Telefon', 'catering-menu-manager' ),
			4 => __( 'Type arrangement', 'catering-menu-manager' ),
			5 => __( 'Leveringsadresse', 'catering-menu-manager' ),
			6 => __( 'Allergier og spesielle ønsker', 'catering-menu-manager' ),
			7 => __( 'Kommentarer', 'catering-menu-manager' ),
		);
		$out = '<h3>' . __( 'Kunde', 'catering-menu-manager' ) . "</h3>\n";
		foreach ( $rows as $id => $label ) {
			$out .= '<strong>' . $label . ':</strong> {field_id="' . $id . '"}<br>' . "\n";
		}
		$out .= "\n<h3>" . __( 'Bestilling', 'catering-menu-manager' ) . "</h3>\n{cmm_order_summary}";
		return $out;
	}

	/**
	 * Create a recommended order form.
	 *
	 * @return int|WP_Error Form id.
	 */
	public static function create_recommended_form() {
		if ( ! self::available() ) {
			return new WP_Error( 'cmm_no_wpforms', __( 'WPForms er ikke aktivert.', 'catering-menu-manager' ) );
		}
		$handler = method_exists( wpforms(), 'obj' ) ? wpforms()->obj( 'form' ) : wpforms()->form;
		$title   = __( 'Catering – bestilling', 'catering-menu-manager' );
		$id      = $handler->add( $title, array(), array( 'template' => 'blank' ) );
		if ( ! $id ) {
			return new WP_Error( 'cmm_form_failed', __( 'Kunne ikke opprette skjemaet.', 'catering-menu-manager' ) );
		}

		$f      = array();
		$f[1]   = array( 'id' => '1', 'type' => 'name', 'label' => __( 'Navn', 'catering-menu-manager' ), 'format' => 'simple', 'required' => '1', 'size' => 'large' );
		$f[2]   = array( 'id' => '2', 'type' => 'email', 'label' => __( 'E-post', 'catering-menu-manager' ), 'required' => '1', 'size' => 'large' );
		$f[3]   = array( 'id' => '3', 'type' => 'phone', 'label' => __( 'Telefon', 'catering-menu-manager' ), 'format' => 'international', 'required' => '1', 'size' => 'large' );
		$events = array( __( 'Bryllup', 'catering-menu-manager' ), __( 'Konfirmasjon', 'catering-menu-manager' ), __( 'Bursdag', 'catering-menu-manager' ), __( 'Firmaarrangement', 'catering-menu-manager' ), __( 'Minnestund', 'catering-menu-manager' ), __( 'Annet', 'catering-menu-manager' ) );
		$choices = array();
		foreach ( $events as $i => $label ) {
			$choices[ $i + 1 ] = array( 'label' => $label, 'value' => '', 'image' => '' );
		}
		$f[4]  = array( 'id' => '4', 'type' => 'select', 'label' => __( 'Type arrangement', 'catering-menu-manager' ), 'choices' => $choices, 'required' => '1', 'size' => 'large' );
		$f[5]  = array( 'id' => '5', 'type' => 'text', 'label' => __( 'Leveringsadresse (ved levering)', 'catering-menu-manager' ), 'size' => 'large' );
		$f[6]  = array( 'id' => '6', 'type' => 'textarea', 'label' => __( 'Allergier og spesielle ønsker', 'catering-menu-manager' ), 'size' => 'medium' );
		$f[7]  = array( 'id' => '7', 'type' => 'textarea', 'label' => __( 'Kommentarer', 'catering-menu-manager' ), 'size' => 'medium' );
		$f[8]  = array( 'id' => '8', 'type' => 'hidden', 'label' => __( 'Bestilling', 'catering-menu-manager' ), 'css' => 'cmm-order-summary' );
		$f[9]  = array( 'id' => '9', 'type' => 'hidden', 'label' => __( 'Levering/henting', 'catering-menu-manager' ), 'css' => 'cmm-fulfilment' );
		$f[10] = array( 'id' => '10', 'type' => 'hidden', 'label' => __( 'Ønsket dato', 'catering-menu-manager' ), 'css' => 'cmm-event-date' );
		$f[11] = array( 'id' => '11', 'type' => 'hidden', 'label' => __( 'Ønsket klokkeslett', 'catering-menu-manager' ), 'css' => 'cmm-event-time' );
		$f[12] = array( 'id' => '12', 'type' => 'hidden', 'label' => __( 'Estimert totalpris', 'catering-menu-manager' ), 'css' => 'cmm-total' );

		$data = array(
			'id'       => $id,
			'field_id' => 13,
			'fields'   => $f,
			'settings' => array(
				'form_title'          => $title,
				'submit_text'         => __( 'Send bestilling', 'catering-menu-manager' ),
				'submit_text_processing' => __( 'Sender…', 'catering-menu-manager' ),
				'ajax_submit'         => '1',
				'antispam_v3'         => '1',
				// The shop gets one e-mail: the customer's details + the order as a table.
				'notification_enable' => '1',
				'notifications'       => array(
					1 => array(
						'notification_name' => __( 'Til butikken', 'catering-menu-manager' ),
						'email'             => '{admin_email}',
						'subject'           => __( 'Ny bestilling fra {field_id="1"}', 'catering-menu-manager' ),
						'sender_name'       => get_bloginfo( 'name' ),
						'sender_address'    => '{admin_email}',
						'replyto'           => '{field_id="2"}',
						'message'           => self::notification_message(),
					),
				),
				'confirmations'       => array(
					1 => array(
						'name'           => __( 'Standard', 'catering-menu-manager' ),
						'type'           => 'message',
						'message'        => '<p>' . __( 'Takk for bestillingen! Vi har mottatt den og tar kontakt med deg så snart som mulig.', 'catering-menu-manager' ) . '</p>',
						'message_scroll' => '1',
					),
				),
			),
			'meta'     => array( 'template' => 'blank' ),
		);
		$handler->update( $id, $data );
		return (int) $id;
	}
}
