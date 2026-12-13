<?php
/**
 * Base of the tests of the menu on the website: a menu made in set_up(), shortcodes run.
 *
 * @package CateringMenuManager
 */

abstract class RMM_Frontend_TestCase extends RMM_TestCase {

	/**
	 * Ids of the menu made in set_up().
	 *
	 * @var array
	 */
	protected $ids = array();

	public function set_up() {
		parent::set_up();
		$img   = $this->image();
		$top   = $this->category( array( 'name' => 'Mains', 'image_id' => $img, 'description' => 'Hot food' ) );
		$sub   = $this->category( array( 'name' => 'Fish', 'parent_id' => $top ) );
		$cod   = $this->dish( array( 'name' => 'Cod <b>&</b> chips', 'category_id' => $sub, 'image_id' => $img, 'description' => '<p>Fresh cod</p>', 'ingredients' => 'Cod, potatoes', 'allergens' => 'fisk,gluten', 'diets' => 'lactosefree', 'price' => 189, 'min_qty' => 1, 'addons' => array( array( 'name' => 'Peas', 'price' => 15 ) ) ) );
		$soup  = $this->dish( array( 'name' => 'Soup', 'category_id' => $top, 'price_unit' => 'request' ) );
		$cake  = $this->dish( array( 'name' => 'Cake', 'price_unit' => 'kg', 'recommend_ids' => array( $cod ) ) );
		$menu  = $this->menu( array( 'name' => 'Dinner', 'description' => '<p>Evening</p>', 'settings' => array( 'image_id' => $img ) ), array( $cod => null, $soup => null, $cake => 300 ) );
		$fixed = $this->menu( array( 'name' => 'Banquet', 'menu_type' => 'fixed', 'fixed_price' => 450, 'min_persons' => 10 ), array( $cod => null, $soup => null ) );
		$this->ids = compact( 'img', 'top', 'sub', 'cod', 'soup', 'cake', 'menu', 'fixed' );
	}

	/**
	 * Run a shortcode.
	 *
	 * @param string $code Shortcode.
	 * @return string
	 */
	protected function sc( $code ) {
		return do_shortcode( $code );
	}

	/**
	 * A shortcode as seen by the shop's staff (notices are shown to them).
	 *
	 * @param string $code Shortcode.
	 * @return string
	 */
	protected function sc_admin( $code ) {
		$prev = get_current_user_id();
		$this->as_admin();
		$out = $this->sc( $code );
		wp_set_current_user( $prev );
		return $out;
	}

	/**
	 * Change a category.
	 *
	 * @param int   $id   Category.
	 * @param array $data Fields.
	 */
	protected function update_category( $id, $data ) {
		global $wpdb;
		$wpdb->update( CMM_DB::t( 'categories' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_flush();
	}

	/**
	 * The buttons of the first category row in the HTML: data-cat => label.
	 *
	 * @param string $html HTML.
	 * @return array
	 */
	protected function category_buttons( $html ) {
		if ( ! preg_match( '/<nav class="cmm-nav(?! cmm-nav--menus)[^"]*"[^>]*>(.*?)<\/nav>/s', $html, $nav ) ) {
			return array();
		}
		preg_match_all( '/<button type="button" class="cmm-chip[^"]*" data-cat="([^"]*)"[^>]*>([^<]*)<\/button>/', $nav[1], $m );
		return array_combine( $m[1], $m[2] );
	}

	/**
	 * The picture buttons of the HTML's first category row: data-cat => [ name, has a picture, lit ].
	 *
	 * @param string $html HTML.
	 * @return array
	 */
	protected function category_tiles( $html ) {
		if ( ! preg_match( '/<nav [^>]*class="cmm-nav cmm-nav--cats[^"]*"[^>]*>(.*?)<\/nav>/s', $html, $nav ) ) {
			return array();
		}
		preg_match_all( '/<button type="button" class="cmm-chip cmm-menutile( is-active)?" data-cat="([^"]*)"[^>]*>(.*?)<\/button>/s', $nav[1], $m, PREG_SET_ORDER );
		$out = array();
		foreach ( $m as $t ) {
			preg_match( '/cmm-menutile__name">([^<]*)</', $t[3], $name );
			$out[ $t[2] ] = array( $name[1], false !== strpos( $t[3], '<img' ), '' !== $t[1] );
		}
		return $out;
	}
}
