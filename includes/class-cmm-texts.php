<?php
/**
 * Own texts for the website (Settings → Texts).
 *
 * The texts the customers see (cart, dishes, search …) can be replaced by
 * the owner. Empty = the standard text in the language of the website. The
 * replacement works through gettext, so it reaches every place a text is
 * used (the menu, the cart, the order text in the form and the e-mail),
 * but only on the website: the admin keeps its own texts.
 *
 * Stored in the option “cmm_texts”: key => text (only the changed ones).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Texts {

	const OPTION = 'cmm_texts';

	/**
	 * Changed texts by their original (English) text, for the gettext filter.
	 *
	 * @var array|null
	 */
	protected static $map = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'gettext_' . CMM_I18n::DOMAIN, array( __CLASS__, 'filter' ), 10, 2 );
		add_action( 'update_option_' . self::OPTION, array( __CLASS__, 'forget' ) );
	}

	/**
	 * The texts that can be changed, in groups as the customers meet them.
	 * The admin shows each one by its own translation (admin language), with
	 * the standard text of the website as the hint.
	 *
	 * @return array group => [ title, [ original texts ] ].
	 */
	public static function groups() {
		$titles = array(
			'cart'   => __( 'Cart', 'restaurant-menu-manager' ),
			'dishes' => __( 'Dishes', 'restaurant-menu-manager' ),
			'menu'   => __( 'Menu, search and filters', 'restaurant-menu-manager' ),
		);
		$out = array();
		foreach ( self::lists() as $g => $list ) {
			$out[ $g ] = array( $titles[ $g ], $list );
		}
		return $out;
	}

	/**
	 * The original texts of each group (no translation calls here: this is
	 * used inside the gettext filter).
	 *
	 * @return array group => [ original texts ].
	 */
	protected static function lists() {
		return array(
			'cart'   => array(
				'Cart',
				'Your order',
				'Number of persons',
				'Number of adults',
				'Number of children',
				'Remove',
				'Estimated total',
				'Subtotal',
				'Discount',
				'Continue to order',
				'The price is an estimate. We will contact you to confirm the order.',
				'The cart is empty. Click “Add” on the dishes you want.',
				'Added to the cart',
				'Back to the cart',
				'Loading…',
				'Checking the order…',
				'Price on request',
				'per order',
				'Menu',
				'dish',
				'dishes',
				'This dish is no longer available.',
				'You have not chosen any dishes yet.',
				'Something went wrong. Please try again.',
			),
			'dishes' => array(
				'Add',
				'Added',
				'Add the menu',
				'Read more',
				'Show less',
				'Show all dishes (%d)',
				'Show fewer dishes',
				'Ingredients:',
				'Allergens:',
				'Add-ons available',
				'Share',
				'The link has been copied',
				'Close',
			),
			'menu'   => array(
				'Search for dishes, ingredients or categories…',
				'Dishes found:',
				'Clear the search',
				'Search',
				'All',
				'No dishes match the search or filter.',
				'Allergy filter',
				'Hide dishes that contain:',
				'Do you have allergies? Let us know in the order and we will help you.',
				'Print / save as PDF',
				'The menu has no dishes yet.',
			),
		);
	}

	/**
	 * Short key of a text (used in the form and the option).
	 *
	 * @param string $original Original text.
	 */
	public static function key( $original ) {
		return substr( md5( $original ), 0, 12 );
	}

	/**
	 * The changed texts: key => text. The older settings “Name of the cart”
	 * and “Text of the note” (Settings → Ordering) are taken over here.
	 */
	public static function saved() {
		$t = get_option( self::OPTION, null );
		if ( ! is_array( $t ) ) {
			$t = array();
			$s = get_option( 'cmm_settings', array() );
			if ( ! empty( $s['cart_title'] ) ) {
				$t[ self::key( 'Your order' ) ] = (string) $s['cart_title'];
			}
			if ( ! empty( $s['cart_note'] ) ) {
				$t[ self::key( 'The price is an estimate. We will contact you to confirm the order.' ) ] = (string) $s['cart_note'];
			}
		}
		return $t;
	}

	/**
	 * Save the texts sent from Settings → Texts (only known keys, only
	 * changed ones).
	 *
	 * @param array $in key => text.
	 */
	public static function save( $in ) {
		$known = array();
		foreach ( self::lists() as $list ) {
			foreach ( $list as $original ) {
				$known[ self::key( $original ) ] = true;
			}
		}
		$out = array();
		foreach ( (array) $in as $k => $v ) {
			$k = (string) $k;
			$v = trim( sanitize_textarea_field( (string) $v ) );
			if ( isset( $known[ $k ] ) && '' !== $v ) {
				$out[ $k ] = $v;
			}
		}
		update_option( self::OPTION, $out, true );
		self::forget();
	}

	/**
	 * Forget the texts read in this request.
	 */
	public static function forget() {
		self::$map = null;
	}

	/**
	 * gettext: the owner's text instead of the standard one, on the website.
	 *
	 * @param string $translation Translated text.
	 * @param string $original    Original text.
	 */
	public static function filter( $translation, $original ) {
		if ( ! CMM_I18n::is_site() ) {
			return $translation;
		}
		if ( null === self::$map ) {
			self::$map = array();
			$saved     = self::saved();
			if ( $saved ) {
				foreach ( self::lists() as $list ) {
					foreach ( $list as $o ) {
						$k = self::key( $o );
						if ( isset( $saved[ $k ] ) && '' !== $saved[ $k ] ) {
							self::$map[ $o ] = $saved[ $k ];
						}
					}
				}
			}
		}
		return isset( self::$map[ $original ] ) ? self::$map[ $original ] : $translation;
	}
}
