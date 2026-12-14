<?php
/**
 * REST: the menus – read, made, saved with their dishes, deleted.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_REST_Menus {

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

	/* Menus (menu window on the menus page) ----------------------------- */

	public static function menu_create( WP_REST_Request $req ) {
		return self::menu_save( self::params( $req ), 0 );
	}

	/* Prices page ------------------------------------------------------- */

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
	 * What is not in the window keeps its saved (or default) value: whether
	 * the menu takes orders (Settings → Ordering).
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
			if ( absint( $p['image_id'] ) !== (int) $settings['image_id'] ) {
				$settings['image_focus'] = ''; // Another picture: not the old one's focus point.
			}
			$settings['image_id'] = absint( $p['image_id'] );
		}
		if ( isset( $p['image_focus'] ) ) {
			$settings['image_focus'] = cmm_image_focus( $p['image_focus'] );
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
			'min_persons'       => isset( $p['min_persons'] ) ? $p['min_persons'] : 0,
			'ordering'          => $old ? $old['ordering'] : 1, // New menus take orders.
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
}
