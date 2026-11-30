<?php
/**
 * Base test case: every test starts with empty plugin tables, default
 * settings and the per-request caches of the plugin forgotten.
 *
 * @package CateringMenuManager
 */

abstract class RMM_TestCase extends WP_UnitTestCase {

	/**
	 * Plugin tables (short names).
	 */
	const TABLES = array( 'categories', 'dishes', 'price_groups', 'menus', 'menu_items', 'price_history', 'price_schedule', 'requests' );

	public function set_up() {
		parent::set_up();
		global $wpdb;
		foreach ( self::TABLES as $t ) {
			$wpdb->query( 'DELETE FROM ' . CMM_DB::t( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		foreach ( array( 'cmm_settings', 'cmm_texts', 'cmm_last_bulk' ) as $o ) {
			delete_option( $o );
		}
		update_option( 'cmm_settings', cmm_default_settings() );
		$this->reset_statics();
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.' . wp_rand( 1, 250 );
	}

	public function tear_down() {
		$_POST    = array();
		$_GET     = array();
		$_REQUEST = array();
		$this->reset_statics();
		parent::tear_down();
	}

	/**
	 * Forget what the plugin keeps for the rest of a request.
	 */
	protected function reset_statics() {
		$this->set_static( 'CMM_WPForms', 'order_form', false );
		$this->set_static( 'CMM_WPForms', 'current', null );
		$this->set_static( 'CMM_WPForms', 'drafts', array() );
		$this->set_static( 'CMM_Cart', 'active', null );
		$this->set_static( 'CMM_Cart', 'panes', 0 );
		$this->set_static( 'CMM_Cart', 'float_done', false );
		$this->set_static( 'CMM_Texts', 'map', null );
	}

	/**
	 * Set a protected static property.
	 *
	 * @param string $class    Class.
	 * @param string $property Property.
	 * @param mixed  $value    Value.
	 */
	protected function set_static( $class, $property, $value ) {
		$r = new ReflectionProperty( $class, $property );
		$r->setAccessible( true );
		$r->setValue( null, $value );
	}

	/**
	 * Read a protected static property.
	 *
	 * @param string $class    Class.
	 * @param string $property Property.
	 * @return mixed
	 */
	protected function get_static( $class, $property ) {
		$r = new ReflectionProperty( $class, $property );
		$r->setAccessible( true );
		return $r->getValue();
	}

	/**
	 * Call a protected static method.
	 *
	 * @param string $class  Class.
	 * @param string $method Method.
	 * @param array  $args   Arguments.
	 * @return mixed
	 */
	protected function call( $class, $method, $args = array() ) {
		$m = new ReflectionMethod( $class, $method );
		$m->setAccessible( true );
		return $m->invokeArgs( null, $args );
	}

	/**
	 * Change some settings.
	 *
	 * @param array $values key => value.
	 */
	protected function settings( $values ) {
		update_option( 'cmm_settings', array_merge( cmm_settings(), $values ) );
	}

	/**
	 * Log in as an administrator (with the plugin's capabilities).
	 *
	 * @return int User id.
	 */
	protected function as_admin() {
		$id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * Log in as a menu manager.
	 *
	 * @return int User id.
	 */
	protected function as_manager() {
		$id = self::factory()->user->create( array( 'role' => 'cmm_menu_manager' ) );
		wp_set_current_user( $id );
		return $id;
	}

	/**
	 * A category.
	 *
	 * @param array $data Data.
	 * @return int Id.
	 */
	protected function category( $data = array() ) {
		return CMM_DB::save_category( array_merge( array( 'name' => 'Starters' ), $data ) );
	}

	/**
	 * A dish.
	 *
	 * @param array $data Data.
	 * @return int Id.
	 */
	protected function dish( $data = array() ) {
		return CMM_DB::create_dish( array_merge( array( 'name' => 'Soup', 'price' => '100', 'price_unit' => 'portion' ), $data ) );
	}

	/**
	 * A published menu taking orders, with dishes.
	 *
	 * @param array $data   Data.
	 * @param array $dishes dish id => own price or null.
	 * @return int Id.
	 */
	protected function menu( $data = array(), $dishes = array() ) {
		$id = CMM_DB::save_menu( array_merge( array( 'name' => 'Lunch', 'status' => 'published', 'ordering' => 1 ), $data ) );
		if ( $dishes ) {
			CMM_DB::set_menu_items( $id, $dishes );
		}
		return $id;
	}

	/**
	 * A real image attachment (a 1×1 PNG in the tests' uploads).
	 *
	 * @param string $mime Its type.
	 * @return int Attachment id.
	 */
	protected function image( $mime = 'image/png' ) {
		$dir  = wp_upload_dir();
		wp_mkdir_p( $dir['path'] );
		$file = $dir['path'] . '/rmm-' . wp_generate_password( 8, false ) . '.png';
		file_put_contents( $file, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=' ) ); // phpcs:ignore
		return self::factory()->attachment->create_object(
			array(
				'file'           => $file,
				'post_mime_type' => $mime,
				'post_title'     => 'Photo',
			)
		);
	}

	/**
	 * A REST request to the plugin's API.
	 *
	 * @param string $method GET | POST.
	 * @param string $route  Route after /cmm/v1.
	 * @param array  $body   JSON body.
	 * @return WP_REST_Response
	 */
	protected function rest( $method, $route, $body = array() ) {
		$req = new WP_REST_Request( $method, '/cmm/v1' . $route );
		if ( $body ) {
			$req->set_header( 'content-type', 'application/json' );
			$req->set_body( wp_json_encode( $body ) );
		}
		return rest_get_server()->dispatch( $req );
	}

	/**
	 * Run a handler that ends with a redirect (wp_safe_redirect + exit):
	 * the redirect is caught as an exception.
	 *
	 * @param callable $fn Handler.
	 * @return string The address it redirected to.
	 */
	protected function redirect_of( $fn ) {
		$to = null;
		$catch = static function ( $location ) use ( &$to ) {
			$to = $location;
			throw new RMM_Redirect( $location );
		};
		add_filter( 'wp_redirect', $catch, 999 );
		try {
			call_user_func( $fn );
		} catch ( RMM_Redirect $e ) {
			$to = $e->getMessage();
		} finally {
			remove_filter( 'wp_redirect', $catch, 999 );
		}
		return (string) $to;
	}
}

/**
 * Thrown instead of a redirect in the tests.
 */
class RMM_Redirect extends Exception {}
