<?php
/**
 * REST API (admin editing + public quote).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_REST {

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
			array( "/dishes/$id/history", 'GET', 'dish_history' ),
			array( "/dishes/$id/schedule", 'POST', 'dish_schedule' ),
			array( '/menus', 'POST', 'menu_create' ),
			array( "/menus/$id", 'GET', 'menu_get' ),
			array( "/menus/$id", 'POST', 'menu_update' ),
			array( "/menus/$id/delete", 'POST', 'menu_delete' ),
			// Prices page: the change shown while it is set, made or planned; all prices at once; undo.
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
	 * @param array      $d     Dish.
	 * @param array|null $menus dish_id => menu ids map.
	 */
	public static function admin_dish( $d, $menus = null ) {
		$d['image_url'] = $d['image_id'] ? wp_get_attachment_image_url( $d['image_id'], 'thumbnail' ) : '';
		$d['menu_ids']  = null === $menus ? CMM_DB::dish_menu_ids( $d['id'] ) : ( isset( $menus[ $d['id'] ] ) ? $menus[ $d['id'] ] : array() );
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
		$menus = CMM_DB::all_dish_menus();
		$out   = array(
			'categories'   => CMM_DB::category_tree(),
			'dishes'       => array(),
			'price_groups' => array_values( CMM_DB::price_groups() ),
			'menus'        => array_map(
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
			$out['dishes'][] = self::admin_dish( $d, $menus );
		}
		return $out;
	}

	/**
	 * Every menu with its dishes, as menu_get() gives one: given with the
	 * menus page, so a menu window opens without a request.
	 *
	 * @return object menu id => menu (an object, so JSON keeps the ids as keys).
	 */
	public static function menus_full() {
		$out = array();
		foreach ( CMM_DB::menus() as $m ) {
			$m['items']        = (object) CMM_DB::menu_items( $m['id'] );
			$out[ $m['id'] ] = $m;
		}
		return (object) $out;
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
		if ( isset( $p['menu_ids'] ) ) {
			CMM_DB::set_dish_menus( $id, $p['menu_ids'] );
		}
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
		if ( isset( $p['menu_ids'] ) ) {
			CMM_DB::set_dish_menus( $id, $p['menu_ids'] );
		}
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
		$menus = CMM_DB::all_dish_menus();
		$all   = array();
		foreach ( CMM_DB::dishes() as $d ) {
			$all[] = self::admin_dish( $d, $menus );
		}
		return rest_ensure_response( array( 'dish' => self::admin_dish( CMM_DB::dish( $new ) ), 'dishes' => $all ) );
	}

	public static function dish_order( WP_REST_Request $req ) {
		$p = self::params( $req );
		CMM_DB::reorder_dishes( isset( $p['ids'] ) ? $p['ids'] : array() );
		return rest_ensure_response( array( 'ok' => true ) );
	}

	public static function dish_history( WP_REST_Request $req ) {
		$id   = (int) $req['id'];
		$rows = array();
		foreach ( CMM_DB::price_history( $id, 50 ) as $h ) {
			$rows[] = array(
				'date'   => mysql2date( 'd.m.Y H:i', $h['created_at'] ),
				'field'  => 'price_child' === $h['field'] ? __( 'Child price', 'restaurant-menu-manager' ) : __( 'Price', 'restaurant-menu-manager' ),
				'old'    => null === $h['old_value'] ? '–' : cmm_money( $h['old_value'] ),
				'new'    => null === $h['new_value'] ? '–' : cmm_money( $h['new_value'] ),
				'user'   => $h['user_name'],
				'source' => CMM_DB::source_label( $h['source'] ),
			);
		}
		$pending = array();
		foreach ( CMM_Prices::scheduled( 'pending', 200 ) as $s ) {
			$scope = json_decode( $s['scope'], true );
			if ( in_array( $id, CMM_Prices::scope_dish_ids( is_array( $scope ) ? $scope : array() ), true ) ) {
				$pending[] = array(
					'id'     => (int) $s['id'],
					'date'   => get_date_from_gmt( $s['run_at'], 'd.m.Y H:i' ),
					'change' => CMM_Prices::describe( $s ),
					'scope'  => CMM_Prices::scope_label( is_array( $scope ) ? $scope : array() ),
				);
			}
		}
		return rest_ensure_response( array( 'history' => $rows, 'pending' => $pending ) );
	}

	/**
	 * Schedule a new price for one dish.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function dish_schedule( WP_REST_Request $req ) {
		$id    = (int) $req['id'];
		$p     = self::params( $req );
		$price = cmm_parse_decimal( isset( $p['price'] ) ? $p['price'] : null );
		$date  = cmm_parse_date( isset( $p['date'] ) ? $p['date'] : '' );
		$time  = cmm_parse_time( isset( $p['time'] ) ? $p['time'] : '' );
		if ( ! CMM_DB::dish( $id ) || null === $price || ! $date ) {
			return new WP_Error( 'cmm_invalid', __( 'Enter the new price and date.', 'restaurant-menu-manager' ), array( 'status' => 400 ) );
		}
		$time = $time ? $time : '00:00';
		if ( strtotime( $date . ' ' . $time ) <= current_time( 'timestamp' ) ) {
			return new WP_Error( 'cmm_invalid', __( 'The time must be in the future.', 'restaurant-menu-manager' ), array( 'status' => 400 ) );
		}
		CMM_Prices::schedule( array( 'type' => 'dishes', 'ids' => array( $id ) ), 'set', $price, 'none', false, $date . ' ' . $time, isset( $p['note'] ) ? $p['note'] : '' );
		return self::dish_history( $req );
	}

	/* Prices page ------------------------------------------------------- */

	/**
	 * The dishes with their prices (Prices → All prices), the last change
	 * that can be undone.
	 *
	 * @return array
	 */
	public static function prices_data_array() {
		$groups = CMM_DB::price_groups();
		$units  = cmm_units();
		$dishes = array();
		foreach ( CMM_DB::dishes() as $d ) {
			$g        = cmm_feature( 'price_groups' ) && isset( $groups[ $d['price_group_id'] ] ) ? $groups[ $d['price_group_id'] ] : null;
			$dishes[] = array(
				'id'          => $d['id'],
				'name'        => $d['name'],
				'category_id' => $d['category_id'],
				'price'       => $d['price'],
				'price_child' => $d['price_child'],
				'unit'        => isset( $units[ $d['price_unit'] ]['label'] ) ? $units[ $d['price_unit'] ]['label'] : '',
				'request'     => 'request' === $d['price_unit'],
				'group'       => $g ? $g['name'] : '',
				'group_price' => $g ? $g['price'] : null,
			);
		}
		$last = CMM_Prices::last_change();
		return array(
			'dishes' => $dishes,
			'last'   => $last ? array(
				'label' => $last['label'],
				'note'  => $last['note'],
				'when'  => wp_date( 'd.m.Y H:i', (int) $last['at'] ),
				'count' => count( $last['items'] ),
			) : null,
		);
	}

	/**
	 * GET /prices/data.
	 */
	public static function prices_data() {
		return rest_ensure_response( self::prices_data_array() );
	}

	/**
	 * POST /prices/preview: the prices before and after (no excluded dishes
	 * left out: the page ticks them off itself).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function prices_preview( WP_REST_Request $req ) {
		$p = self::params( $req );
		unset( $p['exclude'] );
		$c = CMM_Prices::from_params( $p );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		return rest_ensure_response(
			array(
				'rows'  => CMM_Prices::preview( $c['scope'], $c['mode'], $c['value'], $c['rounding'], $c['apply_child'] ),
				'label' => CMM_Prices::scope_label( $c['scope'] ) . ' · ' . CMM_Prices::describe( $c ) . ' · ' . CMM_Prices::roundings()[ $c['rounding'] ],
			)
		);
	}

	/**
	 * POST /prices/apply: the change made now (a bulk change is never planned).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function prices_apply( WP_REST_Request $req ) {
		$c = CMM_Prices::from_params( self::params( $req ) );
		if ( is_wp_error( $c ) ) {
			return $c;
		}
		$n = CMM_Prices::apply( $c['scope'], $c['mode'], $c['value'], $c['rounding'], $c['apply_child'], 'bulk' );
		/* translators: %d: number of changed prices. */
		return rest_ensure_response( array_merge( self::prices_data_array(), array( 'message' => $n ? sprintf( _n( '%d price changed.', '%d prices changed.', $n, 'restaurant-menu-manager' ), $n ) : __( 'No price changed.', 'restaurant-menu-manager' ) ) ) );
	}

	/**
	 * POST /prices/save: prices typed in Prices → All prices.
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function prices_save( WP_REST_Request $req ) {
		$p = self::params( $req );
		$n = 0;
		foreach ( isset( $p['items'] ) && is_array( $p['items'] ) ? $p['items'] : array() as $it ) {
			$id = isset( $it['id'] ) ? absint( $it['id'] ) : 0;
			if ( ! $id || ! CMM_DB::dish( $id ) ) {
				continue;
			}
			$data = array();
			if ( array_key_exists( 'price', $it ) ) {
				$data['price'] = cmm_parse_decimal( $it['price'] );
			}
			if ( array_key_exists( 'price_child', $it ) && cmm_feature( 'price_child' ) ) {
				$data['price_child'] = cmm_parse_decimal( $it['price_child'] );
			}
			if ( $data ) {
				CMM_DB::update_dish( $id, $data, 'manual', __( 'All prices', 'restaurant-menu-manager' ) );
				++$n;
			}
		}
		/* translators: %d: number of dishes. */
		return rest_ensure_response( array_merge( self::prices_data_array(), array( 'message' => sprintf( _n( 'Saved: %d dish.', 'Saved: %d dishes.', $n, 'restaurant-menu-manager' ), $n ) ) ) );
	}

	/**
	 * POST /prices/undo: the last bulk change undone.
	 */
	public static function prices_undo() {
		$r = CMM_Prices::undo_last();
		if ( null === $r ) {
			return new WP_Error( 'cmm_invalid', __( 'There is no change to undo.', 'restaurant-menu-manager' ), array( 'status' => 400 ) );
		}
		/* translators: 1: prices put back, 2: prices left (changed again since). */
		$msg = $r[1] ? sprintf( __( '%1$d prices put back; %2$d were changed again since and stay as they are.', 'restaurant-menu-manager' ), $r[0], $r[1] ) : sprintf( _n( '%d price put back.', '%d prices put back.', $r[0], 'restaurant-menu-manager' ), $r[0] );
		return rest_ensure_response( array_merge( self::prices_data_array(), array( 'message' => $msg ) ) );
	}

	/* Menus (menu window on the menus page) ----------------------------- */

	/**
	 * A menu with its dishes (dish id => own price or null).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function menu_get( WP_REST_Request $req ) {
		$menu = CMM_DB::menu( absint( $req['id'] ) );
		if ( ! $menu ) {
			return self::not_found( 'menu' );
		}
		$menu['items'] = (object) CMM_DB::menu_items( $menu['id'] );
		return rest_ensure_response( $menu );
	}

	public static function menu_create( WP_REST_Request $req ) {
		return self::menu_save( self::params( $req ), 0 );
	}

	public static function menu_update( WP_REST_Request $req ) {
		$id = absint( $req['id'] );
		if ( ! CMM_DB::menu( $id ) ) {
			return self::not_found( 'menu' );
		}
		return self::menu_save( self::params( $req ), $id );
	}

	/**
	 * Delete a menu (its dishes stay).
	 *
	 * @param WP_REST_Request $req Request.
	 */
	public static function menu_delete( WP_REST_Request $req ) {
		$id = absint( $req['id'] );
		if ( ! CMM_DB::menu( $id ) ) {
			return self::not_found( 'menu' );
		}
		CMM_DB::delete_menu( $id );
		return rest_ensure_response( array( 'deleted' => $id ) );
	}

	/**
	 * Save a menu from the menu window.
	 *
	 * What is not in the window keeps its saved (or default) value: the
	 * settings (minimum order amount, discounts, child prices, "Goes well
	 * with") and whether the menu takes orders (Settings → Ordering).
	 *
	 * @param array $p  Params.
	 * @param int   $id Menu id (0 = new).
	 */
	protected static function menu_save( $p, $id ) {
		$no = self::check_required( 'menu', $p );
		if ( $no ) {
			return $no;
		}
		$old      = $id ? CMM_DB::menu( $id ) : null;
		$settings = $old ? $old['settings'] : CMM_DB::default_menu_settings();
		if ( isset( $p['image_id'] ) ) {
			$settings['image_id'] = absint( $p['image_id'] );
		}
		// A complex menu put together by the customer: its numbers of dishes and prices; the price per
		// person of the menu is then the lowest of them (shown where one price is shown).
		if ( isset( $p['choice'] ) ) {
			$settings['choice'] = CMM_DB::sanitize_choice( $p['choice'] );
			if ( $settings['choice'] && isset( $p['menu_type'] ) && 'fixed' === $p['menu_type'] ) {
				$p['fixed_price'] = (string) min( wp_list_pluck( $settings['choice'], 'price' ) );
			}
		}
		$data = array(
			'name'              => isset( $p['name'] ) ? $p['name'] : '',
			'description'       => isset( $p['description'] ) ? $p['description'] : '',
			'status'            => ! empty( $p['published'] ) ? 'published' : 'draft',
			'parent_id'         => isset( $p['parent_id'] ) ? $p['parent_id'] : ( $old ? $old['parent_id'] : 0 ), // Checked in CMM_DB::valid_menu_parent().
			'menu_type'         => isset( $p['menu_type'] ) ? $p['menu_type'] : 'alacarte',
			'fixed_price'       => isset( $p['fixed_price'] ) ? $p['fixed_price'] : '',
			'fixed_price_child' => isset( $p['fixed_price_child'] ) ? $p['fixed_price_child'] : '',
			'min_persons'       => isset( $p['min_persons'] ) ? $p['min_persons'] : 0,
			'ordering'          => $old ? $old['ordering'] : 1, // New menus take orders.
			'active_from'       => isset( $p['active_from'] ) ? $p['active_from'] : '',
			'active_to'         => isset( $p['active_to'] ) ? $p['active_to'] : '',
			'settings'          => $settings,
		);
		$id = CMM_DB::save_menu( $data, $id );

		$items = array();
		foreach ( isset( $p['items'] ) && is_array( $p['items'] ) ? $p['items'] : array() as $dish_id => $override ) {
			$dish_id = absint( $dish_id );
			if ( $dish_id ) {
				$items[ $dish_id ] = null === $override || '' === $override ? null : cmm_parse_decimal( $override );
			}
		}
		CMM_DB::set_menu_items( $id, $items );

		return rest_ensure_response( array( 'id' => $id ) );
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
