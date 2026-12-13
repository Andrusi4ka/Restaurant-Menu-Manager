<?php
/**
 * The cart: its hooks and scripts. The panel, the icon and buttons, and the
 * order (quote) are each in their own file in cart/ (a trait used here).
 *
 * Dishes from any menu (and whole complex menus) go into one cart. The cart
 * lives in the visitor's browser (localStorage “cmm-cart”). It is opened with
 * the button at the bottom of the page, the cart icon (shortcode
 * [cmm_cart_icon]) or shown on a page with [cmm_cart]. The
 * server calculates everything: each menu in the cart is checked with its own
 * rules (CMM_Quote::quote()), and the parts are added up.
 *
 * Cart: { guests, items: [ { menu, dish, qty, picks } ] }.
 * dish 0 = a whole complex menu, qty = its number of persons. Dishes of
 * normal menus use the number of persons of the cart (guests).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/cart/trait-cmm-cart-panel.php';
require_once __DIR__ . '/cart/trait-cmm-cart-icon.php';
require_once __DIR__ . '/cart/trait-cmm-cart-order.php';

class CMM_Cart {

	use CMM_Cart_Panel;
	use CMM_Cart_Icon;
	use CMM_Cart_Order;

	/**
	 * Key in the browser's localStorage.
	 */
	const STORAGE = 'cmm-cart';

	/**
	 * Menus one cart can hold dishes of (more are left out).
	 */
	const MAX_MENUS = 20;

	/**
	 * Number of cart panes on the page (for unique ids).
	 *
	 * @var int
	 */
	protected static $panes = 0;

	/**
	 * A floating cart button is on the page already.
	 *
	 * @var bool
	 */
	protected static $float_done = false;

	/**
	 * Whether a published menu takes orders (looked up once per request).
	 *
	 * @var bool|null
	 */
	protected static $active = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );
		add_shortcode( 'cmm_cart', array( __CLASS__, 'shortcode_cart' ) );
		add_shortcode( 'cmm_cart_icon', array( __CLASS__, 'shortcode_icon' ) );
		add_shortcode( 'cmm_cart_button', array( __CLASS__, 'shortcode_button' ) );
		add_filter( 'walker_nav_menu_start_el', array( __CLASS__, 'menu_item' ), 10, 2 );
	}

	/**
	 * The cart is on the website: a published menu takes orders.
	 */
	public static function active() {
		if ( null === self::$active ) {
			self::$active = false;
			foreach ( CMM_DB::menus() as $m ) {
				if ( $m['ordering'] && 'published' === $m['status'] ) {
					self::$active = true;
					break;
				}
			}
		}
		return self::$active;
	}

	/**
	 * Address of the page with the order form, '' when there is none
	 * (then the cart has no “Continue to order” button).
	 */
	public static function order_page() {
		$form = CMM_WPForms::order_form();
		return $form && $form['page_id'] ? (string) get_permalink( $form['page_id'] ) : '';
	}

	/**
	 * The cart script and the design's stylesheet on every page.
	 */
	public static function enqueue() {
		if ( ! self::active() ) {
			return;
		}
		wp_register_script( 'cmm-cart', CMM_URL . 'assets/cart.js', array(), cmm_asset_ver( 'cart.js' ), true );
		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-cart' );
		wp_localize_script(
			'cmm-cart',
			'CMM_CART',
			array(
				'rest'    => esc_url_raw( rest_url( CMM_REST::NS . '/cart' ) ),
				'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'storage' => CMM_Preview::active() ? self::STORAGE . '-preview' : self::STORAGE, // The preview of the appearance: its demo dishes not in the real cart.
				'preview' => CMM_Preview::cart(), // The preview's cart: its dishes and the answer for them, no server asked.
				'mode'    => CMM_WPForms::checkout_mode(),
				// “Goes to a page” (Settings → Appearance → Cart): the cart buttons lead there.
				'page'    => self::cart_page_url(),
				'form'    => self::form_ids(),
				// The message after “Add” (Settings → Appearance → Cart → Behaviour); off: the button and the cart icon show it.
				'toast'   => empty( cmm_settings()['cart_toast'] ) ? 0 : 1,
				'i18n'    => array(
					'added'    => cmm_add_label( true ), // Basics → Buttons: own texts, or the plugin's.
					'add'      => cmm_add_label(),
					'addMenu'  => cmm_fx_btn_label(), // Its own text (Appearance → Complex menu → Price and ordering).
					'inCart'   => __( 'Added to the cart', 'restaurant-menu-manager' ),
					'openCart' => __( 'Open the cart', 'restaurant-menu-manager' ),
					'remove'   => __( 'Remove', 'restaurant-menu-manager' ),
					'checking' => __( 'Checking the order…', 'restaurant-menu-manager' ),
					'loading'  => __( 'Loading…', 'restaurant-menu-manager' ),
					'error'    => __( 'Something went wrong. Please try again.', 'restaurant-menu-manager' ),
					'perOrder' => __( 'per order', 'restaurant-menu-manager' ),
					'preview'  => __( 'In the preview the order is not sent.', 'restaurant-menu-manager' ),
					'dish1'    => __( 'dish', 'restaurant-menu-manager' ),
					'dishes'   => __( 'dishes', 'restaurant-menu-manager' ),
					'gone'     => __( 'This dish is no longer available.', 'restaurant-menu-manager' ),
					'set'      => __( 'Menu', 'restaurant-menu-manager' ),
					'reload'   => __( 'Your order has been sent. The page is reloaded for a new order.', 'restaurant-menu-manager' ),
				),
			)
		);
	}
}
