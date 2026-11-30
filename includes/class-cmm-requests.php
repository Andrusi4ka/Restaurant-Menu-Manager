<?php
/**
 * Checkout drafts: the order between "Continue to order" and the WPForms
 * submission. The token travels in the address of the order form page. Only used so the server can re-check the order when
 * the form is sent (prices and rules can't be faked in the browser) and so
 * the same order can't be sent twice. The order itself reaches the shop by
 * the WPForms e-mail and is kept in WPForms → Entries.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Requests {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'cmm_cron_daily', array( __CLASS__, 'cleanup' ) );
	}

	/**
	 * The draft of a visitor who fills the order form on the page of the cart:
	 * the same draft (token) is updated while the cart changes; a new one when
	 * there is none (or it was sent).
	 *
	 * @param array  $quote CMM_Cart::quote().
	 * @param string $token Token of the draft so far.
	 * @return string Token.
	 */
	public static function save_draft( $quote, $token = '' ) {
		global $wpdb;
		$old = $token ? self::by_token( $token ) : null;
		if ( ! $old || 'draft' !== $old['status'] ) {
			return self::create_draft( $quote );
		}
		$wpdb->update(
			CMM_DB::t( 'requests' ),
			array(
				'cart'       => wp_json_encode( $quote['cart'] ),
				'quote'      => wp_json_encode( $quote ),
				'total'      => $quote['total'],
				'updated_at' => CMM_DB::now(),
			),
			array( 'id' => $old['id'] )
		);
		return $old['token'];
	}

	/**
	 * Drafts one visitor (IP address) may start in RATE_WINDOW seconds: anyone
	 * can call the cart, so a script must not fill the table.
	 */
	const RATE_LIMIT = 30;

	/**
	 * See RATE_LIMIT.
	 */
	const RATE_WINDOW = 600;

	/**
	 * Whether this visitor may start one more draft now (and count it).
	 * Logged-in staff are not counted.
	 *
	 * @return bool
	 */
	public static function may_create() {
		if ( cmm_can_manage() ) {
			return true;
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'cmm_rate_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= (int) apply_filters( 'cmm_draft_rate_limit', self::RATE_LIMIT ) ) {
			return false;
		}
		set_transient( $key, $n + 1, self::RATE_WINDOW );
		return true;
	}

	/**
	 * New draft.
	 *
	 * @param array $quote CMM_Cart::quote().
	 * @return string Token ('' when this visitor started too many drafts).
	 */
	public static function create_draft( $quote ) {
		global $wpdb;
		if ( ! self::may_create() ) {
			return '';
		}
		$token = wp_generate_password( 32, false, false );
		$wpdb->insert(
			CMM_DB::t( 'requests' ),
			array(
				'token'      => $token,
				'menu_id'    => 0, // The cart holds dishes of several menus.
				'status'     => 'draft',
				'cart'       => wp_json_encode( $quote['cart'] ),
				'quote'      => wp_json_encode( $quote ),
				'total'      => $quote['total'],
				'created_at' => CMM_DB::now(),
				'updated_at' => CMM_DB::now(),
			)
		);
		return $token;
	}

	/**
	 * Draft by token.
	 *
	 * @param string $token Token.
	 */
	public static function by_token( $token ) {
		global $wpdb;
		$token = preg_replace( '/[^A-Za-z0-9]/', '', (string) $token );
		if ( strlen( $token ) < 20 ) {
			return null;
		}
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . CMM_DB::t( 'requests' ) . ' WHERE token = %s', $token ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $row ) {
			return null;
		}
		$cart        = json_decode( (string) $row['cart'], true );
		$row['cart'] = is_array( $cart ) ? $cart : array();
		$row['id']      = (int) $row['id'];
		$row['menu_id'] = (int) $row['menu_id'];
		return $row;
	}

	/**
	 * Mark a draft as sent (it can't be sent again).
	 *
	 * @param int   $id       Draft id.
	 * @param array $quote    Final quote.
	 * @param int   $entry_id WPForms entry id.
	 */
	public static function mark_sent( $id, $quote, $entry_id ) {
		global $wpdb;
		$wpdb->update(
			CMM_DB::t( 'requests' ),
			array(
				'status'     => 'sent',
				'quote'      => wp_json_encode( $quote ),
				'total'      => $quote['total'],
				'entry_id'   => (int) $entry_id,
				'updated_at' => CMM_DB::now(),
			),
			array( 'id' => $id )
		);
	}

	/**
	 * Remove old drafts and sent markers (the order lives on in WPForms).
	 */
	public static function cleanup() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . CMM_DB::t( 'requests' ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', current_time( 'timestamp' ) - 7 * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
