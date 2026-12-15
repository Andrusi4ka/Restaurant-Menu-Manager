<?php
/**
 * The elements of WPBakery (tab Restaurant menu) and the shortcodes they save: show="…" lists, el_class.
 *
 * @package CateringMenuManager
 */

class ElementsTest extends RMM_Frontend_TestCase {

	public function test_the_elements_in_their_own_tab() {
		require_once __DIR__ . '/stubs-wpbakery.php';
		CMM_WPBakery::register();
		CMM_WPBakery::register_elements();
		$all = rmm_vc_all();
		$this->assertSame( array( 'catalog_commerce', 'cmm_menus', 'cmm_menu', 'cmm_search', 'cmm_categories', 'cmm_category', 'cmm_filters', 'cmm_complex' ), array_keys( $all ) );
		$this->assertArrayHasKey( 'deprecated', $all['catalog_commerce'], 'The old element: not offered any more, still editable.' );
		foreach ( array_slice( $all, 1 ) as $base => $el ) {
			$this->assertSame( 'Restaurant menu', $el['category'], $base );
			$last = end( $el['params'] );
			$this->assertSame( 'el_class', $last['param_name'], $base . ': its CSS class last.' );
		}
		// Lists of the shop's own menus and categories, a complex menu only in its element.
		$menu = array_column( $all['cmm_menu']['params'], null, 'param_name' );
		$this->assertContains( (string) $this->ids['menu'], $menu['id']['value'] );
		$this->assertNotContains( (string) $this->ids['fixed'], $menu['id']['value'] );
		$this->assertSame( 'image,name,description,search,catnav,filters,dishes', $menu['show']['std'] );
		$this->assertSame( array( 'All' => '' ), array_slice( $menu['id']['value'], 0, 1, true ), 'First: all the menus shown on the website.' );
		$fx = array_column( $all['cmm_complex']['params'], null, 'param_name' );
		$this->assertSame( array( '— choose —' => '', 'Banquet' => (string) $this->ids['fixed'] ), $fx['id']['value'] );
		$cat = array_column( $all['cmm_category']['params'], null, 'param_name' );
		$this->assertSame( array( '— choose —', 'Mains', '— Fish' ), array_keys( array_slice( $cat['id']['value'], 0, 3 ) ) );
		$this->assertSame( array( 'element' => 'show', 'value' => array( 'dishes' ) ), $cat['menu']['dependency'], 'Its menu: for the dishes.' );
	}

	public function test_a_category_with_the_parts_chosen() {
		$m   = $this->ids['menu'];
		$top = $this->ids['top'];
		// One part, as before: no outer block.
		$name = $this->sc( "[cmm_category id=\"$top\" show=\"name\"]" );
		$this->assertStringStartsWith( '<div class="cmm cmm-part cmm-part--category cmm-design-classic cmm-part--category-name', $name );
		// Its own class on it.
		$this->assertStringContainsString( 'cmm-part--category-name cmm-of-cat-' . $top . ' my-cat"', $this->sc( "[cmm_category id=\"$top\" show=\"name\" el_class=\"my-cat\"]" ) );
		// Several parts: one under the other, in the order of the element, its class on the block round them.
		$two = $this->sc( "[cmm_category id=\"$top\" show=\"name,photo\" el_class=\"a b\"]" );
		$this->assertStringStartsWith( '<div class="cmm-el a b"><div class="cmm cmm-part cmm-part--category cmm-design-classic cmm-part--category-image', $two );
		$this->assertGreaterThan( strpos( $two, 'cmm-part--category-image' ), strpos( $two, 'cmm-part--category-name' ) );
		// With the dishes: the category of the menu as on the page, its name only (as [cmm_dishes … cat_image="no" cat_desc="no"]).
		$html = $this->sc( "[cmm_category menu=\"$m\" id=\"$top\" show=\"name,dishes\"]" );
		$this->assertStringContainsString( '>Mains</h3>', $html );
		$this->assertStringContainsString( 'Soup', $html );
		$this->assertStringNotContainsString( 'cmm-cat__img', $html );
		$this->assertStringNotContainsString( 'Hot food', $html );
		$this->assertStringNotContainsString( 'Cake', $html, 'Only this category.' );
		$all = $this->sc( "[cmm_category menu=\"$m\" id=\"$top\" show=\"image,name,description,dishes\"]" );
		$this->assertStringContainsString( 'cmm-cat__img', $all );
		$this->assertStringContainsString( 'Hot food', $all );
		$this->assertMatchesRegularExpression( '#<h3 class="cmm-cat__title[^"]*cmm-sr#', $this->sc( "[cmm_category menu=\"$m\" id=\"$top\" show=\"dishes\"]" ), 'Without its name: only for screen readers.' );
		$this->assertStringNotContainsString( 'cmm-add', $this->sc( "[cmm_category menu=\"$m\" id=\"$top\" show=\"dishes\" order=\"no\"]" ) );
		// Its dishes need its menu (a note for an administrator).
		$this->as_admin();
		$this->assertStringContainsString( 'need its menu', $this->sc( "[cmm_category id=\"$top\" show=\"dishes\"]" ) );
	}

	public function test_a_menu_and_a_complex_menu_with_the_parts_chosen() {
		$m = $this->ids['menu'];
		// Only its name: the name of the menu alone.
		$name = $this->sc( "[cmm_menu id=\"$m\" show=\"name\"]" );
		$this->assertStringContainsString( '<h2 class="cmm-title">Dinner</h2>', $name );
		$this->assertStringNotContainsString( 'cmm-dish', $name );
		// Name and the choice of category without the dishes: one under the other.
		$parts = $this->sc( "[cmm_menu id=\"$m\" show=\"name,catnav\"]" );
		$this->assertGreaterThan( strpos( $parts, 'cmm-part--menu-info' ), strpos( $parts, 'cmm-part--categories' ) );
		// With the dishes: the whole menu, the parts not chosen left out.
		$html = $this->sc( "[cmm_menu id=\"$m\" show=\"name,dishes\" el_class=\"menu-x\"]" );
		$this->assertStringStartsWith( '<div class="cmm-el menu-x">', $html );
		$this->assertStringContainsString( 'Cod', $html );
		$this->assertStringNotContainsString( 'cmm-search', $html );
		$this->assertStringNotContainsString( 'cmm-intro', $html, 'No description.' );
		// All: every menu shown on the website, with the parts chosen.
		$every = $this->sc( '[cmm_menu show="name,dishes"]' );
		$this->assertStringContainsString( 'Cod', $every );
		$this->assertStringContainsString( 'Dinner', $every );
		$this->assertStringNotContainsString( 'cmm-intro', $every );
		// No show: as before, its class round it.
		$this->assertStringContainsString( 'cmm-intro', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// A complex menu: all of it by default, or some parts; not another menu.
		$fx  = $this->ids['fixed'];
		$all = $this->sc( "[cmm_complex id=\"$fx\"]" );
		$this->assertStringContainsString( 'Banquet', $all );
		$this->assertStringContainsString( 'cmm-add-set', $all );
		$no_price = $this->sc( "[cmm_complex id=\"$fx\" show=\"name,dishes\"]" );
		$this->assertStringNotContainsString( 'cmm-add-set', $no_price );
		$this->assertStringContainsString( 'Cod', $no_price );
		$price = $this->sc( "[cmm_complex id=\"$fx\" show=\"price\"]" );
		$this->assertStringContainsString( 'cmm-part--price', $price );
		$this->assertStringNotContainsString( 'Cod', $price );
		$this->as_admin();
		$this->assertStringContainsString( 'give a complex menu', $this->sc( "[cmm_complex id=\"$m\"]" ) );
	}

	public function test_own_class_made_safe() {
		$html = $this->sc( '[cmm_search el_class="one two&quot;&gt;&lt;script&gt; one"]' );
		$this->assertStringStartsWith( '<div class="cmm cmm-part cmm-part--search cmm-design-classic one twoquotgtltscriptgt" data-group=""', $html, 'Only letters, digits, - and _; each class once.' );
		$this->assertStringNotContainsString( '<script', $html );
	}
}
