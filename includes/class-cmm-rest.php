<?php
/**
 * REST API (admin editing + public quote).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/rest/trait-cmm-rest-menus.php';
require_once __DIR__ . '/rest/trait-cmm-rest-prices.php';

class CMM_REST {

	use CMM_REST_Menus;
	use CMM_REST_Prices;

	const NS = 'cmm/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Permission callback for admin routes.
	 */
	public static function can_manage() {
		return cmm_can_manage();
	}

	/**
	 * Register routes.
	 */
	public static function routes() {
		$admin = array( __CLASS__, 'can_manage' );
		$id    = '(?P<id>\d+)';

		$routes = array(
			array( '/admin/data', 'GET', 'admin_data' ),
			array( '/categories', 'POST', 'category_create' ),
			array( '/categories/order', 'POST', 'category_order' ),
			array( "/categories/$id", 'POST', 'category_update' ),
			array( "/categories/$id/delete", 'POST', 'category_delete' ),
			array( '/dishes', 'POST', 'dish_create' ),
			array( '/dishes/order', 'POST', 'dish_order' ),
			array( '/dishes/bulk', 'POST', 'dish_bulk' ),
			array( "/dishes/$id", 'POST', 'dish_update' ),
			array( "/dishes/$id/delete", 'POST', 'dish_delete' ),
			array( "/dishes/$id/copy", 'POST', 'dish_copy' ),
			array( '/menus', 'POST', 'menu_create' ),
			array( "/menus/$id", 'GET', 'menu_get' ),
			array( "/menus/$id", 'POST', 'menu_update' ),
			array( "/menus/$id/delete", 'POST', 'menu_delete' ),
			// Prices page: the change shown while it is set, then made; all prices at once; undo.
			array( '/prices/data', 'GET', 'prices_data' ),
			array( '/prices/preview', 'POST', 'prices_preview' ),
			array( '/prices/apply', 'POST', 'prices_apply' ),
			array( '/prices/save', 'POST', 'prices_save' ),
			array( '/prices/undo', 'POST', 'prices_undo' ),
		);
		foreach ( $routes as $r ) {
			register_rest_route(
				self::NS,
				$r[0],
				array(
					'methods'             => $r[1],
					'callback'            => array( __CLASS__, $r[2] ),
					'permission_callback' => $admin,
				)
			);
		}

		register_rest_route(
			self::NS,
			'/cart',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'cart' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Dish as sent to the admin app.
	 *
	 * @param array $d Dish.
	 */
	public static function admin_dish( $d ) {
		$d['image_url'] = $d['image_id'] ? wp_get_attachment_image_url( $d['image_id'], 'thumbnail' ) : '';
		return $d;
	}

	/**
	 * Everything the admin app needs.
	 */
	public static function admin_data() {
		return rest_ensure_response( self::admin_data_array() );
	}

	/**
	 * The same, as an array: also given with the admin page itself, so the
	 * page does not wait for a request (CMM_Admin::assets()).
	 */
	public static function admin_data_array() {
		$out = array(
			'categories' => CMM_DB::category_tree(),
			'dishes'     => array(),
			'menus'      => array_map(
				static function ( $m ) {
					return array(
						'id'        => $m['id'],
						'name'      => $m['name'],
						'status'    => $m['status'],
						'parent_id' => $m['parent_id'],
						'menu_type' => $m['menu_type'],
					);
				},
				CMM_DB::menus()
			),
		);
		foreach ( CMM_DB::dishes() as $d ) {
			$out['dishes'][] = self::admin_dish( $d );
		}
		return $out;
	}

	/**
	 * Request params as array.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	protected static function params( $req ) {
		$p = $req->get_json_params();
		return is_array( $p ) ? $p : $req->get_body_params();
	}

	/**
	 * “Not found” answer for a category, dish or menu id that does not exist.
	 *
	 * @param string $kind category | dish | menu.
	 * @return WP_Error
	 */
	protected static function not_found( $kind ) {
		$texts = array(
			'category' => __( 'Category not found.', 'restaurant-menu-manager' ),
			'dish'     => __( 'Dish not found.', 'restaurant-menu-manager' ),
			'menu'     => __( 'Menu not found.', 'restaurant-menu-manager' ),
		);
		return new WP_Error( 'cmm_not_found', $texts[ $kind ], array( 'status' => 404 ) );
	}

	/* Categories ------------------------------------------------------- */

	public static function category_create( WP_REST_Request $req ) {
		$id = CMM_DB::save_category( self::params( $req ) );
		return rest_ensure_response( array( 'category' => CMM_DB::category( $id ), 'categories' => CMM_DB::category_tree() ) );
	}

	public static function category_update( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( ! CMM_DB::category( $id ) ) {
			return self::not_found( 'category' );
		}
		CMM_DB::save_category( self::params( $req ), $id );
		return rest_ensure_response( array( 'category' => CMM_DB::category( $id ), 'categories' => CMM_DB::category_tree() ) );
	}

	public static function category_delete( WP_REST_Request $req ) {
		CMM_DB::delete_category( (int) $req['id'] );
		return self::admin_data();
	}

	public static function category_order( WP_REST_Request $req ) {
		$p = self::params( $req );
		CMM_DB::reorder_categories( isset( $p['items'] ) ? $p['items'] : array() );
		return rest_ensure_response( array( 'categories' => CMM_DB::category_tree() ) );
	}

	/**
	 * The required fields (Settings → General → Dish fields / Menu fields):
	 * checked when the whole window is sent (full = 1), not for a change of
	 * one value (paste from Excel, the order, the visibility).
	 *
	 * @param string $kind dish | menu.
	 * @param array  $p    Params.
	 * @return WP_Error|null
	 */
	protected static function check_required( $kind, $p ) {
		if ( empty( $p['full'] ) ) {
			return null;
		}
		$miss = cmm_missing_fields( $kind, $p );
		if ( ! $miss ) {
			return null;
		}
		/* translators: %s: names of the fields, comma-separated. */
		return new WP_Error( 'cmm_required', sprintf( __( 'Fill in: %s', 'restaurant-menu-manager' ), implode( ', ', $miss ) ), array( 'status' => 400, 'fields' => $miss ) );
	}

	/* Dishes ----------------------------------------------------------- */

	public static function dish_create( WP_REST_Request $req ) {
		$p  = self::params( $req );
		$no = self::check_required( 'dish', $p );
		if ( $no ) {
			return $no;
		}
		$id = CMM_DB::create_dish( $p );
		return rest_ensure_response( array( 'dish' => self::admin_dish( CMM_DB::dish( $id ) ) ) );
	}

	public static function dish_update( WP_REST_Request $req ) {
		$id = (int) $req['id'];
		if ( ! CMM_DB::dish( $id ) ) {
			return self::not_found( 'dish' );
		}
		$p  = self::params( $req );
		$no = self::check_required( 'dish', $p );
		if ( $no ) {
			return $no;
		}
		CMM_DB::update_dish( $id, $p );
		return rest_ensure_response( array( 'dish' => self::admin_dish( CMM_DB::dish( $id ) ) ) );
	}

	/**
	 * Update several dishes at once (paste from Excel).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function dish_bulk( WP_REST_Request $req ) {
		$p   = self::params( $req );
		$out = array();
		foreach ( array_slice( (array) ( isset( $p['rows'] ) ? $p['rows'] : array() ), 0, 500 ) as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$id = absint( isset( $row['id'] ) ? $row['id'] : 0 );
			unset( $row['id'] );
			if ( $id && CMM_DB::dish( $id ) ) {
				CMM_DB::update_dish( $id, $row );
			} else {
				$id = CMM_DB::create_dish( $row );
			}
			$out[] = self::admin_dish( CMM_DB::dish( $id ) );
		}
		return rest_ensure_response( array( 'dishes' => $out ) );
	}

	public static function dish_delete( WP_REST_Request $req ) {
		CMM_DB::delete_dish( (int) $req['id'] );
		return rest_ensure_response( array( 'deleted' => true ) );
	}

	public static function dish_copy( WP_REST_Request $req ) {
		$new = CMM_DB::copy_dish( (int) $req['id'] );
		if ( ! $new ) {
			return self::not_found( 'dish' );
		}
		$all = array();
		foreach ( CMM_DB::dishes() as $d ) {
			$all[] = self::admin_dish( $d );
		}
		return rest_ensure_response( array( 'dish' => self::admin_dish( CMM_DB::dish( $new ) ), 'dishes' => $all ) );
	}

	public static function dish_order( WP_REST_Request $req ) {
		$p = self::params( $req );
		CMM_DB::reorder_dishes( isset( $p['ids'] ) ? $p['ids'] : array() );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	/* Public ----------------------------------------------------------- */

	/**
	 * The cart panel: the cart calculated and checked (CMM_Cart::view()).
	 * With checkout=1 and a valid cart a draft is stored, and the address of
	 * the order form page (with the draft's token) is returned – or, when the
	 * form is the second step of the cart, the token and the order text.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function cart( WP_REST_Request $req ) {
		$p     = self::params( $req );
		$order = CMM_Cart::quote( isset( $p['cart'] ) ? $p['cart'] : array() );
		$out   = CMM_Cart::view( $order );
		// The order form is on the page of the cart: it is filled while the cart
		// changes (one draft, updated).
		if ( ! empty( $p['inline'] ) ) {
			$form = CMM_WPForms::order_form();
			if ( $order['ok'] && $form && $form['field_id'] ) {
				$token = CMM_Requests::save_draft( $order, isset( $p['token'] ) ? (string) $p['token'] : '' );
				if ( '' === $token ) {
					return self::too_many();
				}
				$out['token']   = $token;
				$out['summary'] = CMM_Cart::summary_text( $order );
			}
			return rest_ensure_response( $out );
		}
		if ( $order['ok'] && ! empty( $p['checkout'] ) ) {
			$mode = CMM_WPForms::checkout_mode();
			if ( '' === $mode ) {
				$out['ok']     = false;
				$out['errors'] = array( __( 'Ordering is not set up yet. Please contact us directly.', 'restaurant-menu-manager' ) );
				return rest_ensure_response( $out );
			}
			$token = CMM_Requests::create_draft( $order );
			if ( '' === $token ) {
				return self::too_many();
			}
			if ( 'cart' === $mode ) {
				// The form is the second step of the cart: it gets the token and the order text.
				$out['token']   = $token;
				$out['summary'] = CMM_Cart::summary_text( $order );
			} else {
				$out['redirect'] = add_query_arg( CMM_WPForms::TOKEN_PARAM, $token, CMM_Cart::order_page() );
			}
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Answer to a visitor who started too many orders in a short time.
	 *
	 * @return WP_Error
	 */
	protected static function too_many() {
		return new WP_Error( 'cmm_too_many', __( 'Too many orders were started from your connection. Please wait a few minutes and try again.', 'restaurant-menu-manager' ), array( 'status' => 429 ) );
	}
}
