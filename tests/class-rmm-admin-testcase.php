<?php
/**
 * Base of the tests of the admin screens: as an administrator, the output of a screen, some data to show.
 *
 * @package CateringMenuManager
 */

abstract class RMM_Admin_TestCase extends RMM_TestCase {

	public function set_up() {
		parent::set_up();
		$this->as_admin();
		set_current_screen( 'dashboard' );
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
	}

	public function tear_down() {
		$this->set_static( 'CMM_I18n', 'context', 'site' );
		set_current_screen( 'front' );
		parent::tear_down();
	}

	/**
	 * Output of a callable.
	 *
	 * @param callable $fn Callable.
	 * @return string
	 */
	protected function out( $fn ) {
		ob_start();
		call_user_func( $fn );
		return ob_get_clean();
	}

	/**
	 * Some data to show.
	 *
	 * @return array Ids.
	 */
	protected function data() {
		$img   = $this->image();
		$cat   = $this->category( array( 'image_id' => $img ) );
		$dish  = $this->dish( array( 'category_id' => $cat, 'image_id' => $img ) );
		$menu  = $this->menu( array( 'settings' => array( 'image_id' => $img ) ), array( $dish => null ) );
		$child = $this->menu( array( 'name' => 'Inside', 'parent_id' => $menu, 'status' => 'draft' ) );
		$fixed = $this->menu( array( 'name' => 'Set', 'menu_type' => 'fixed', 'fixed_price' => 300 ) );
		return compact( 'img', 'cat', 'dish', 'menu', 'child', 'fixed' );
	}
}
