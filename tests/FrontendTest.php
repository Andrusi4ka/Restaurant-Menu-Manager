<?php
/**
 * The menu on the website: shortcodes, layouts, the cart (CMM_Frontend, CMM_Cart).
 *
 * @package CateringMenuManager
 */

class FrontendTest extends RMM_TestCase {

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
		$cod   = $this->dish( array( 'name' => 'Cod <b>&</b> chips', 'category_id' => $sub, 'image_id' => $img, 'description' => '<p>Fresh cod</p>', 'ingredients' => 'Cod, potatoes', 'allergens' => 'fisk,gluten', 'diets' => 'lactosefree', 'badges' => 'popular', 'price' => 189, 'price_child' => 99, 'min_qty' => 1, 'addons' => array( array( 'name' => 'Peas', 'price' => 15 ) ) ) );
		$soup  = $this->dish( array( 'name' => 'Soup', 'category_id' => $top, 'price_unit' => 'request', 'price_from' => 1 ) );
		$cake  = $this->dish( array( 'name' => 'Cake', 'badges' => 'new', 'price_unit' => 'kg', 'recommend_ids' => array( $cod ) ) );
		$menu  = $this->menu( array( 'name' => 'Dinner', 'description' => '<p>Evening</p>', 'settings' => array( 'image_id' => $img, 'children_enabled' => 1 ) ), array( $cod => null, $soup => null, $cake => 300 ) );
		$fixed = $this->menu( array( 'name' => 'Banquet', 'menu_type' => 'fixed', 'fixed_price' => 450, 'fixed_price_child' => 200, 'min_persons' => 10 ), array( $cod => null, $soup => null ) );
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

	public function test_whole_menu() {
		$html = $this->sc( '[cmm_menu id="' . $this->ids['menu'] . '" print="yes"]' );
		$this->assertStringContainsString( 'cmm-design-classic', $html );
		$this->assertStringContainsString( 'Dinner', $html );
		$this->assertStringContainsString( 'Evening', $html );
		$this->assertStringContainsString( 'Cod &amp; chips', $html );
		$this->assertStringNotContainsString( '<b>&</b>', $html, 'Dish names are escaped.' );
		$this->assertStringContainsString( 'Fresh cod', $html );
		$this->assertStringContainsString( 'Price on request', $html );
		$this->assertStringContainsString( 'application/ld+json', $html );
		$this->assertStringContainsString( 'cmm_print=', $html );
		$this->assertStringContainsString( 'cmm-search', $html );
		$this->assertTrue( CMM_Frontend::rendered() );
	}

	public function test_long_categories_show_their_first_dishes() {
		$id = $this->ids['menu'];
		$this->assertStringNotContainsString( 'data-more=', $this->sc( '[cmm_menu id="' . $id . '"]' ), 'Off by default: every dish shows.' );

		$this->settings( array( 'more_on' => 1, 'more_count' => array( 'd' => '8', 't' => '', 'm' => '4' ) ) );
		$html = $this->sc( '[cmm_menu id="' . $id . '"]' );
		$this->assertStringContainsString( 'data-more="8,8,4"', $html, 'The tablet empty: as the computer.' );
		$this->assertStringContainsString( 'data-more-all="Show all dishes (%d)"', $html );
		$this->assertStringContainsString( 'data-more-less="Show fewer dishes"', $html );

		// One page: its own number, or all dishes.
		$this->assertStringContainsString( 'data-more="6,6,6"', $this->sc( '[cmm_dishes menu="' . $id . '" more="6"]' ) );
		$this->assertStringNotContainsString( 'data-more=', $this->sc( '[cmm_menu id="' . $id . '" more="no"]' ) );
		// A complex menu is ordered as a whole: never folded.
		$this->assertStringNotContainsString( 'data-more=', $this->sc( '[cmm_menu id="' . $this->ids['fixed'] . '"]' ) );
	}

	public function test_layouts_and_looks() {
		$id = $this->ids['menu'];
		foreach ( array( 'grid', 'list', 'compact' ) as $layout ) {
			$this->assertStringContainsString( 'cmm--' . $layout, $this->sc( "[cmm_menu id=\"$id\" layout=\"$layout\"]" ), $layout );
		}
		foreach ( array( 'overlay', 'minimal', 'horizontal' ) as $style ) {
			$this->settings( array( 'grid_style' => $style, 'grid_plus' => 1, 'grid_lift' => 1, 'grid_ratio' => 'custom', 'grid_price' => 'image', 'grid_cols' => array( 'd' => 3, 't' => 2, 'm' => 1 ), 'dish_shadow' => 1, 'dish_bg' => '#eeeeee', 'dish_border' => array( 'd' => array( 1, 1, 1, 1 ) ) ) );
			$this->assertNotSame( '', $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" ) );
		}
		foreach ( array( 'lines', 'menu', 'compact', 'cards' ) as $style ) {
			$this->settings( array( 'list_style' => $style, 'list_plus' => 1, 'list_img_pos' => 'right', 'list_price' => 'name', 'list_cols' => array( 'd' => 2 ), 'list_img' => array( 'd' => 90 ) ) );
			$this->assertNotSame( '', $this->sc( "[cmm_menu id=\"$id\" layout=\"list\"]" ) );
		}
		$this->settings( array( 'dish_click' => 'modal', 'dm_layout' => 'side', 'dm_ratio' => '4/3', 'dm_width' => 700, 'dm_overlay' => '#000000', 'dm_blur' => 4, 'desc_lines' => 0, 'show_images' => 0, 'icon_cards' => 'both' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" images=\"no\"]" );
		$this->assertStringContainsString( 'data-dish-open="modal"', $html );
	}

	public function test_complex_menu_layouts() {
		$id = $this->ids['fixed'];
		foreach ( array( 'list', 'card', 'courses', 'compact' ) as $layout ) {
			foreach ( array( 'top', 'bottom', 'sticky' ) as $place ) {
				$this->settings( array( 'fx_layout' => $layout, 'fx_place' => $place, 'fx_shadow' => 1, 'fx_bg' => '#ffffff', 'fx_show_images' => 0, 'fx_persons' => 'compact' === $layout ? 0 : 1 ) );
				$html = $this->sc( "[cmm_menu id=\"$id\"]" );
				$this->assertStringContainsString( 'Banquet', $html );
			}
		}
		$this->assertStringContainsString( 'cmm-part--price', $this->sc( "[cmm_menu_price menu=\"$id\"]" ) );
		$this->assertStringNotContainsString( 'Add the menu', $this->sc( "[cmm_menu id=\"$id\" price=\"no\"]" ) );
		$this->assertStringContainsString( 'complex menu', $this->sc( '[cmm_menu_price menu="' . $this->ids['menu'] . '"]' ) . $this->sc_admin( '[cmm_menu_price menu="' . $this->ids['menu'] . '"]' ) );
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

	public function test_parts() {
		$m = $this->ids['menu'];
		$this->assertStringContainsString( 'cmm-part--search', $this->sc( '[cmm_search group="x"]' ) );
		$this->assertStringContainsString( 'data-group="x"', $this->sc( '[cmm_search group="x"]' ) );
		$this->assertStringContainsString( 'cmm-part--filters', $this->sc( '[cmm_filters]' ) );
		$this->assertStringContainsString( 'Mains', $this->sc( "[cmm_categories menu=\"$m\" layout=\"column\"]" ) );
		$this->assertStringContainsString( 'Banquet', $this->sc( '[cmm_menus view="images"]' ) );
		$this->assertStringContainsString( 'Dinner', $this->sc( '[cmm_menus view="tabs"]' ) );
		$dishes = $this->sc( "[cmm_dishes menu=\"$m\" category=\"{$this->ids['sub']}\" limit=\"1\"]" );
		$this->assertStringContainsString( 'Cod', $dishes );
		$this->assertStringNotContainsString( 'Cake', $dishes );
		$this->assertStringContainsString( 'Cake', $this->sc( "[cmm_dishes menu=\"$m\" badge=\"new\"]" ) );
		$this->assertStringContainsString( 'Soup', $this->sc( "[cmm_dish id=\"{$this->ids['soup']}\"]" ) );
		$this->assertStringContainsString( 'Soup', $this->sc( "[cmm_dish id=\"{$this->ids['soup']}\" menu=\"$m\"]" ) );
		// Missing or wrong: a note for the staff only.
		$this->assertSame( '', $this->sc( '[cmm_dish]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_dish]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_dish id="999999"]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_categories]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_menu id="999999"]' ) );
		$this->assertSame( '', $this->sc( '[cmm_menu id="999999"]' ) );
	}

	public function test_all_menus_with_tabs_or_pictures() {
		foreach ( array( 'tabs', 'images', 'none' ) as $nav ) {
			$html = $this->sc( "[cmm_menu menus=\"$nav\"]" );
			$this->assertStringContainsString( 'Dinner', $html, $nav );
			$this->assertStringContainsString( 'Banquet', $html, $nav );
		}
		foreach ( array_keys( cmm_menu_tile_layouts() ) as $tile ) {
			$this->settings( array( 'menus_nav' => 'images', 'menus_tile' => $tile, 'menus_ratio' => 'custom', 'menus_all_img' => $this->ids['img'], 'menus_shadow_mode_hover' => 'own', 'menus_border_color_active' => '#ff0000', 'menus_scale_hover' => '1.1', 'menus_overlay' => 40, 'menus_name_color' => '#ffffff' ) );
			$this->assertStringContainsString( 'cmm-tile', $this->sc( '[catalog_commerce]' ) );
		}
		foreach ( array_keys( cmm_tab_styles() ) as $style ) {
			$this->settings( array( 'menus_nav' => 'tabs', 'tabs_style' => $style, 'tabs_align' => array( 'd' => 'center', 't' => 'stretch', 'm' => 'end' ), 'tabs_wrap' => array( 'd' => 'wrap' ), 'tabs_shadow' => 1, 'tabs_font_size' => array( 'd' => 15 ), 'tabs_transform' => array( 'd' => 'uppercase' ), 'tabs_letter' => array( 'd' => '1' ), 'tabs_font_weight' => array( 'd' => '600' ), 'tabs_gap' => array( 'd' => 4 ) ) );
			$this->assertStringContainsString( 'Dinner', $this->sc( '[catering_menu]' ) );
		}
		// Nothing published: nothing shown.
		global $wpdb;
		$wpdb->query( 'UPDATE ' . CMM_DB::t( 'menus' ) . " SET status = 'draft'" ); // phpcs:ignore
		$this->assertStringNotContainsString( 'Dinner', $this->sc( '[cmm_menu]' ) );
	}

	public function test_menus_inside_a_menu() {
		$child = $this->menu( array( 'name' => 'Desserts', 'parent_id' => $this->ids['menu'] ), array( $this->ids['cake'] => null ) );
		$html  = $this->sc( '[cmm_menu id="' . $this->ids['menu'] . '"]' );
		$this->assertStringContainsString( 'Desserts', $html );
		$this->assertStringContainsString( 'Desserts', $this->sc( '[cmm_menu id="' . $child . '"]' ) );
	}

	public function test_one_category_on_its_own() {
		$top = $this->ids['top'];
		$sub = $this->ids['sub']; // No picture.
		$this->update_category( $top, array( 'description' => '<p>Hot <strong>food</strong></p><script>x</script>' ) );

		// Its picture (the name as its text), as large as its place; nothing set: no own proportions.
		$html = $this->sc( "[cmm_category id=\"$top\"]" );
		$this->assertMatchesRegularExpression( '/^<div class="cmm cmm-part cmm-part--category cmm-design-classic cmm-part--category-image"[^>]*><div class="cmm-cat__img"><img [^>]*alt="Mains"/', $html );
		// Its name, its description (cleaned).
		$this->assertMatchesRegularExpression( '/<h2 class="cmm-cat__title">Mains<\/h2>/', $this->sc( "[cmm_category id=\"$top\" show=\"name\"]" ) );
		$desc = $this->sc( "[cmm_category id=\"$top\" show=\"description\"]" );
		$this->assertStringContainsString( '<div class="cmm-cat__desc"><p>Hot <strong>food</strong></p>', $desc );
		$this->assertStringNotContainsString( '<script', $desc );
		// Nothing to show: nothing (no picture, no description); a note for the staff for a wrong id.
		$this->assertSame( '', $this->sc( "[cmm_category id=\"$sub\"]" ) );
		$this->assertSame( '', $this->sc( "[cmm_category id=\"$sub\" show=\"description\"]" ) );
		$this->assertSame( '', $this->sc( '[cmm_category id="999999"]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_category]' ) );
		// A hidden category: for the staff only.
		$this->update_category( $top, array( 'is_hidden' => 1 ) );
		$this->assertSame( '', $this->sc( "[cmm_category id=\"$top\" show=\"name\"]" ) );
		$this->assertStringContainsString( 'Mains', $this->sc_admin( "[cmm_category id=\"$top\" show=\"name\"]" ) );
		// In the help.
		$this->assertArrayHasKey( 'cmm_category', cmm_shortcodes() );
	}

	public function test_the_look_of_the_picture_of_a_category() {
		// Nothing set: as now (a space under it, the corners of Colours and shape), no proportions, no shadow.
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-m-d:0px 0px 13px 0px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-r-d:10px 10px 10px 10px;', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-ratio', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-sh', $vars );
		$this->assertStringNotContainsString( 'has-ratio', $this->sc( "[cmm_category id=\"{$this->ids['top']}\"]" ) );

		// Set: square, own corners (the phone its own), padding (the picture's corners inside it), border colour, shadow.
		$this->settings(
			array(
				'catimg_ratio'        => '1/1',
				'catimg_radius'       => array( 'd' => array( 40, 100, 40, 100 ), 't' => array( '', '', '', '' ), 'm' => array( 20, 20, 20, 20 ) ),
				'catimg_padding'      => array( 'd' => array( 10, 10, 10, 10 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
				'catimg_border_color' => '#ff0000',
				'catimg_shadow'       => 1,
			)
		);
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-r-d:40px 100px 40px 100px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-r-t:40px 100px 40px 100px;', $vars, 'An empty tablet: as the computer.' );
		$this->assertStringContainsString( '--cmm-ci-r-m:20px 20px 20px 20px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-ri-d:30px 90px 30px 90px;', $vars, 'The picture inside the padding.' );
		$this->assertStringContainsString( '--cmm-ci-ratio:1 / 1;', $vars );
		$this->assertStringContainsString( '--cmm-ci-bc:#ff0000;', $vars );
		$this->assertStringContainsString( '--cmm-ci-sh:0px 8px 20px 0px rgba(0,0,0,0.15);', $vars );
		// The picture with its proportions, above the dishes and on its own.
		$this->assertStringContainsString( '<div class="cmm-cat__img has-ratio">', $this->sc( "[cmm_category id=\"{$this->ids['top']}\"]" ) );
		$this->assertStringContainsString( '<div class="cmm-cat__img has-ratio">', $this->sc( "[cmm_dishes menu=\"{$this->ids['menu']}\"]" ) );
		// Own proportions.
		$this->settings( array( 'catimg_ratio' => 'custom', 'catimg_ratio_w' => 5, 'catimg_ratio_h' => 2 ) );
		$this->assertStringContainsString( '--cmm-ci-ratio:5 / 2;', CMM_Frontend::style_vars() );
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

	public function test_the_names_and_pictures_of_the_categories_can_be_left_out() {
		$m = $this->ids['menu'];
		$this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m ), array( $this->ids['cake'] => null ) );
		// As they are: “Mains” with its picture, “Fish” under it, the menu inside with its name.
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title">Mains /', $html );
		$this->assertMatchesRegularExpression( '/<h4 class="cmm-subcat__title">Fish</', $html );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-multi__subtitle">Breakfast package</', $html );
		$this->assertStringContainsString( 'class="cmm-cat__img"', $html );

		// heading="no": the names only for screen readers (the structure stays); the picture stays.
		foreach ( array( "[cmm_dishes menu=\"$m\" heading=\"no\"]", "[cmm_menu id=\"$m\" heading=\"no\"]", "[catalog_commerce id=\"$m\" heading=\"no\"]" ) as $code ) {
			$html = $this->sc( $code );
			$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title cmm-sr">Mains /', $html, $code );
			$this->assertMatchesRegularExpression( '/<h4 class="cmm-subcat__title cmm-sr">Fish</', $html, $code );
			$this->assertMatchesRegularExpression( '/<h3 class="cmm-multi__subtitle cmm-sr">Breakfast package</', $html, $code );
			$this->assertStringContainsString( 'class="cmm-cat__img"', $html, $code );
		}
		// cat_image="no": no picture; the names stay. Both, for one category with the page's own heading.
		$html = $this->sc( "[cmm_dishes menu=\"$m\" cat_image=\"no\"]" );
		$this->assertStringNotContainsString( 'class="cmm-cat__img"', $html );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title">Mains /', $html );
		$html = $this->sc( "[cmm_dishes menu=\"$m\" category=\"{$this->ids['top']}\" heading=\"no\" cat_image=\"no\"]" );
		$this->assertStringNotContainsString( 'class="cmm-cat__img"', $html );
		$this->assertStringContainsString( 'cmm-cat__title cmm-sr', $html );
		$this->assertStringContainsString( 'Cod &amp; chips', $html );
		// One dish too.
		$this->assertStringContainsString( 'cmm-cat__title cmm-sr', $this->sc( "[cmm_dish id=\"{$this->ids['soup']}\" menu=\"$m\" heading=\"no\"]" ) );
		// In the help of the shortcodes.
		$this->assertContains( 'heading="no"', array_column( cmm_shortcode_options(), 0 ) );
		$this->assertContains( 'cat_image="no"', array_column( cmm_shortcode_options(), 0 ) );
	}

	public function test_a_block_of_some_dishes_leaves_out_the_menus_inside() {
		$m     = $this->ids['menu'];
		$child = $this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m ), array( $this->ids['cod'] => null, $this->ids['cake'] => null ) );
		// The whole menu: with the menu inside.
		$this->assertStringContainsString( 'id="meny-' . $child . '"', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// One category, some dishes, a badge, a limit (e.g. a block per category with the page's own
		// pictures between them): not a piece of the menu inside – only what was asked for.
		foreach ( array( 'category="' . $this->ids['sub'] . '"', 'dish="' . $this->ids['cod'] . '"', 'badge="popular"', 'limit="1"' ) as $att ) {
			$html = $this->sc( "[cmm_dishes menu=\"$m\" $att]" );
			$this->assertStringNotContainsString( 'cmm-multi', $html, $att );
			$this->assertStringNotContainsString( 'Breakfast package', $html, $att );
			$this->assertMatchesRegularExpression( '/class="cmm cmm-design-classic[^"]*" data-menu="' . $m . '" data-group=""/', $html, $att );
		}
		// The menu inside, a block of its own: its block says which menu it is (its category button finds it).
		$this->assertMatchesRegularExpression( '/data-menu="' . $child . '" data-group=""/', $this->sc( "[cmm_dishes menu=\"$child\"]" ) );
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

	public function test_menus_inside_a_menu_have_a_category_button() {
		$m     = $this->ids['menu'];
		$child = $this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m, 'menu_type' => 'fixed', 'fixed_price' => 499 ), array( $this->ids['cake'] => null ) );
		$this->menu( array( 'name' => 'Not yet', 'parent_id' => $m, 'status' => 'draft' ) );

		// [cmm_categories]: the categories, then the menus inside shown on the website (not the draft).
		$part    = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$buttons = $this->category_buttons( $part );
		$this->assertSame( 'All', reset( $buttons ) );
		$this->assertSame( 'Breakfast package', end( $buttons ) );
		$this->assertSame( 'menu-' . $child, key( $buttons ) );
		$this->assertContains( 'Mains', $buttons );
		$this->assertNotContains( 'Not yet', $buttons );
		$this->assertMatchesRegularExpression( '/class="cmm-chip cmm-chip--submenu" data-cat="menu-' . $child . '" data-href="#meny-' . $child . '">/', $part );

		// The whole menu: the same buttons above the menus (they were missing there).
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-multi', $html );
		$this->assertSame( $buttons, $this->category_buttons( $html ) );
		// The part the button shows: the menu inside, by its id.
		$this->assertStringContainsString( 'class="cmm-multi__sub" id="meny-' . $child . '"', $html );
		// nav="no": none.
		$this->assertSame( array(), $this->category_buttons( $this->sc( "[cmm_menu id=\"$m\" nav=\"no\"]" ) ) );
		// [cmm_dishes]: none of its own (they come from [cmm_categories]).
		$this->assertSame( array(), $this->category_buttons( $this->sc( "[cmm_dishes menu=\"$m\"]" ) ) );

		// The menu inside, on its own: no button for itself.
		$this->assertStringNotContainsString( 'cmm-chip--submenu', $this->sc( "[cmm_menu id=\"$child\"]" ) );
	}

	public function test_a_menu_without_menus_inside_keeps_its_buttons() {
		$m       = $this->ids['menu'];
		$part    = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$buttons = $this->category_buttons( $part );
		$this->assertSame( 'All', reset( $buttons ) );
		$this->assertStringNotContainsString( 'cmm-chip--submenu', $part );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-multi', $html );
		$this->assertSame( $buttons, $this->category_buttons( $html ) );
	}

	public function test_category_buttons_scroll_and_stick_as_set() {
		$m = $this->ids['menu'];
		// Not set: as before (a filter with “All” first and lit).
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringNotContainsString( 'data-mode', $part );
		$this->assertStringNotContainsString( 'cmm-part--sticky', $part );
		$this->assertStringNotContainsString( '--cmm-top', $part );
		$this->assertMatchesRegularExpression( '/aria-label="Categories"><button type="button" class="cmm-chip is-active" data-cat="">All<\/button>/', $part );

		$this->settings( array( 'cat_mode' => 'scroll', 'cat_sticky' => 1, 'cat_offset' => array( 'd' => '80', 't' => '', 'm' => '56' ) ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertMatchesRegularExpression( '/<div class="cmm cmm-part cmm-part--categories cmm-design-classic cmm-part--sticky"/', $part );
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav[^"]*"[^>]* data-mode="scroll" aria-label=/', $part );
		$buttons = $this->category_buttons( $part );
		$this->assertSame( 'All', reset( $buttons ) );
		// Per screen (an empty tablet: as the computer); the design takes the one of the screen.
		$this->assertStringContainsString( '--cmm-top-d:80px;--cmm-top-t:80px;--cmm-top-m:56px;', $part );
		// The whole menu: its own buttons too, its tools keep the space at the top.
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'data-mode="scroll"', $html );
		$this->assertStringContainsString( '--cmm-top-d:80px;--cmm-top-t:80px;--cmm-top-m:56px;', $html );
		// One under another (a sidebar): not sticking.
		$this->assertStringNotContainsString( 'cmm-part--sticky', $this->sc( "[cmm_categories menu=\"$m\" layout=\"column\"]" ) );

		// A wrong value saved some other way (an old backup): a filter, the space at most 300 px.
		$this->settings( array( 'cat_mode' => 'jump', 'cat_offset' => 9999 ) ); // One number (from before): the computer's.
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringNotContainsString( 'data-mode', $part );
		$this->assertStringContainsString( '--cmm-top-d:300px;--cmm-top-t:300px;--cmm-top-m:300px;', $part );
	}

	public function test_category_buttons_as_anchors() {
		$m = $this->ids['menu'];
		$this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'cat_mode' => 'anchor' ) );

		// No “All” (everything shows); the first category lit; the menu inside last.
		foreach ( array( "[cmm_categories menu=\"$m\"]", "[cmm_menu id=\"$m\"]" ) as $code ) {
			$html    = $this->sc( $code );
			$buttons = $this->category_buttons( $html );
			$this->assertStringContainsString( 'data-mode="anchor"', $html, $code );
			$this->assertArrayNotHasKey( '', $buttons, $code );
			$this->assertNotContains( 'All', $buttons, $code );
			$this->assertSame( 'Breakfast package', end( $buttons ), $code );
			$this->assertSame( 1, preg_match_all( '/class="cmm-chip[^"]* is-active"/', $html ), $code );
			$this->assertMatchesRegularExpression( '/aria-label="Categories"><button type="button" class="cmm-chip is-active" data-cat="\d+"/', $html, $code );
		}
		// Only the menu inside as a button (no categories shown): it is lit.
		$solo = $this->menu( array( 'name' => 'Solo' ) );
		$this->menu( array( 'name' => 'Inside', 'parent_id' => $solo ), array( $this->ids['cake'] => null ) );
		$this->assertMatchesRegularExpression( '/class="cmm-chip cmm-chip--submenu is-active" data-cat="menu-\d+"/', $this->sc( "[cmm_categories menu=\"$solo\"]" ) );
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

	public function test_categories_as_pictures() {
		$m     = $this->ids['menu'];
		$child = $this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m, 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'cat_view' => 'images' ) );

		$part  = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$tiles = $this->category_tiles( $part );
		// “All” first and lit; “Mains” with its picture; the menu inside with its own, last.
		$this->assertSame( array( 'All', false, true ), $tiles[''] );
		$this->assertSame( array( 'Mains', true, false ), $tiles[ (string) $this->ids['top'] ] );
		$this->assertSame( array( 'Breakfast package', true, false ), end( $tiles ) );
		$this->assertSame( 'menu-' . $child, key( $tiles ) );
		$this->assertStringContainsString( 'data-href="#meny-' . $child . '"', $part );
		// The row: as the menu pictures by default, a grid on every screen.
		$this->assertMatchesRegularExpression( '/class="cmm-nav cmm-nav--cats cmm-cattiles cmm-cattiles--grid-d cmm-cattiles--grid-t cmm-cattiles--grid-m cmm-menutiles cmm-menutiles--below"/', $part );
		$this->assertStringContainsString( 'aria-label="Categories"', $part );
		$this->assertStringNotContainsString( 'cmm-tabs', $part );
		// A category without a picture: its first letter (the dishes without a category: “Other …”).
		$this->assertMatchesRegularExpression( '/cmm-menutile__img is-empty" aria-hidden="true"><span class="cmm-menutile__letter">\w</', $part );

		// Their own settings: the layout, columns, one row on the phone, the number of dishes.
		$this->settings( array( 'cats_tile' => 'pill', 'cats_cols' => array( 'd' => 2, 't' => 2, 'm' => 1 ), 'cats_row' => array( 'd' => 'grid', 't' => '', 'm' => 'row' ), 'cats_tile_count' => 1 ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-cattiles--grid-d cmm-cattiles--grid-t cmm-cattiles--row-m cmm-menutiles cmm-menutiles--pill', $part );
		$this->assertStringContainsString( '--cmm-cols-d:2;', $part );
		$this->assertStringContainsString( '--cmm-cols-m:1;', $part );
		$this->assertMatchesRegularExpression( '/cmm-menutile__name">Mains<\/span><span class="cmm-menutile__count">2 dishes</', $part );
		// The menu pictures keep theirs.
		$this->settings( array( 'menus_nav' => 'images' ) );
		$all = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( 'class="cmm-nav cmm-nav--menus cmm-menutiles cmm-menutiles--below"', $all );
		$this->assertMatchesRegularExpression( '/<button type="button" class="cmm-chip cmm-menutile is-active" data-menu-filter="" aria-pressed="true">/', $all );

		// Staying at the top: not the pictures themselves (front.js shows a small copy), the tools of the whole menu neither.
		$this->settings( array( 'cat_sticky' => 1 ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-part--categories cmm-design-classic cmm-part--sticktiles"', $part );
		$this->assertStringNotContainsString( 'cmm-part--sticky', $part );
		$this->assertStringContainsString( '<div class="cmm-tools cmm-tools--tiles">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'buttons' ) );
		$this->assertStringContainsString( 'cmm-part--sticky"', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->assertStringContainsString( '<div class="cmm-tools">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'images' ) );

		// As anchors: no “All”, the first lit, the mode on the row; the whole menu too.
		$this->settings( array( 'cat_mode' => 'anchor' ) );
		foreach ( array( "[cmm_categories menu=\"$m\"]", "[cmm_menu id=\"$m\"]" ) as $code ) {
			$html  = $this->sc( $code );
			$tiles = $this->category_tiles( $html );
			$this->assertArrayNotHasKey( '', $tiles, $code );
			$this->assertTrue( reset( $tiles )[2], $code );
			$this->assertSame( 1, count( array_filter( array_column( $tiles, 2 ) ) ), $code );
			$this->assertMatchesRegularExpression( '/class="cmm-nav cmm-nav--cats[^"]*" data-mode="anchor" aria-label="Categories"/', $html, $code );
		}
	}

	public function test_the_picture_above_a_category_when_it_is_on_its_button() {
		$m = $this->ids['menu'];
		// Buttons: the picture above “Mains”; pictures, as set: still; “no picture above”: none.
		$this->assertStringContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'images' ) );
		$this->assertStringContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'cats_hide_img' => 1 ) );
		$this->assertStringNotContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// Buttons again: the setting does nothing then.
		$this->settings( array( 'cat_view' => 'buttons' ) );
		$this->assertStringContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_menu id=\"$m\"]" ) );
	}

	public function test_hidden_draft_and_seasonal_menus() {
		$draft = $this->menu( array( 'name' => 'Secret', 'status' => 'draft' ) );
		$this->assertSame( '', $this->sc( "[cmm_menu id=\"$draft\"]" ) );
		$this->assertStringContainsString( 'Secret', $this->sc_admin( "[cmm_menu id=\"$draft\"]" ), 'Staff see a preview.' );
		$later = $this->menu( array( 'name' => 'Christmas', 'active_from' => '2999-12-01' ) );
		$this->assertStringContainsString( 'cmm-season-notice', $this->sc( "[cmm_menu id=\"$later\"]" ) );
		$past = $this->menu( array( 'name' => 'Old', 'active_to' => '2000-01-01' ) );
		$this->assertSame( '', $this->sc( "[cmm_menu id=\"$past\"]" ) );
		$empty = $this->menu( array( 'name' => 'Empty' ) );
		$this->assertStringContainsString( 'no dishes yet', $this->sc( "[cmm_menu id=\"$empty\"]" ) );
	}

	public function test_filters_and_search_follow_the_settings() {
		$m = $this->ids['menu'];
		$this->settings( array( 'allergen_view' => 'chips', 'icon_show' => 'icon', 'chips_mode' => 'own', 'chips_style' => 'buttons', 'search_place' => 'filters', 'search_width' => 'narrow', 'search_align' => 'center', 'search_button' => 1, 'search_btn_view' => 'both', 'search_btn_place' => 'outside', 'search_bg' => '#ffffff', 'search_border' => array( 'd' => array( 2, 2, 2, 2 ) ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-chip--allergen', $html );
		$this->settings( array( 'search_place' => 'top', 'search_btn_place' => 'inside', 'search_btn_view' => 'text', 'search_clear' => 0, 'search_count' => 0 ) );
		$this->assertNotSame( '', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'feat_diets' => 0, 'feat_allergens' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-allergen-filter', $html, 'Allergens turned off: no allergy filter.' );
		$this->assertStringNotContainsString( 'data-diet=', $html );
		$this->settings( array( 'search_show' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-search__input', $this->sc( "[cmm_menu id=\"$m\" filters=\"no\" nav=\"no\" title=\"no\"]" ) );
	}

	public function test_menu_without_ordering() {
		$m = $this->ids['menu'];
		CMM_DB::save_menu( array_merge( CMM_DB::menu( $m ), array( 'ordering' => 0 ) ), $m );
		$this->assertStringNotContainsString( 'data-add', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertStringNotContainsString( 'data-add', $this->sc( '[cmm_menu id="' . $this->ids['fixed'] . '" order="no"]' ) );
	}

	public function test_style_variables_and_assets() {
		$this->settings( array( 'font_family' => 'g:Roboto', 'google_fonts' => array( 'Roboto' => array( 's', '400' ) ), 'type_name_size' => array( 'd' => '22' ) ) );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-accent:#b5651d', $vars );
		$this->assertStringContainsString( 'Roboto', $vars );
		CMM_Frontend::register_assets();
		$this->assertTrue( wp_style_is( 'cmm-front', 'registered' ) );
		$this->assertTrue( wp_script_is( 'cmm-front', 'registered' ) );
		$this->sc( '[cmm_menu id="' . $this->ids['menu'] . '"]' );
		$this->assertTrue( wp_script_is( 'cmm-front', 'enqueued' ) );
	}

	public function test_the_stylesheet_comes_after_the_theme() {
		// After a theme's (WoodMart: 10000–10001), so a theme's rule for every button does not win.
		$this->assertGreaterThan( 10001, has_action( 'wp_enqueue_scripts', array( 'CMM_Frontend', 'register_assets' ) ) );
		// The menu's buttons start from nothing a theme gave them; the menu's own rules come after.
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$at  = strpos( $css, ':where(.cmm, .cmm-drawer, .cmm-cartpane) :is(button, [type="button"], [type="submit"])' );
		$this->assertNotFalse( $at );
		$this->assertLessThan( strpos( $css, '.cmm-dmodal__close {' ), $at );
		$this->assertLessThan( strpos( $css, '.cmm-btn {' ), $at );
	}

	public function test_sections_and_anchors() {
		$menu     = CMM_DB::menu( $this->ids['menu'] );
		$sections = CMM_Frontend::sections( $menu, CMM_Quote::catalogue( $menu ) );
		$this->assertNotEmpty( $sections );
		$this->assertSame( 'meny-5-mains', CMM_Frontend::cat_anchor( 5, CMM_DB::category( $this->ids['top'] ) ) );
		$this->assertSame( 'meny-5-kategori-9', CMM_Frontend::cat_anchor( 5, array( 'slug' => '', 'id' => 9 ) ) );
		$flat = CMM_Frontend::flat_section( $sections );
		$this->assertIsArray( $flat );
	}

	public function test_print_view() {
		$menu = CMM_DB::menu( $this->ids['menu'] );
		ob_start();
		$this->call( 'CMM_Frontend', 'print_view', array( $menu ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( '<!doctype html>', $html );
		$this->assertStringContainsString( 'Dinner', $html );
		$this->assertStringContainsString( 'window.print', $html );
		$fixed = CMM_DB::menu( $this->ids['fixed'] );
		ob_start();
		$this->call( 'CMM_Frontend', 'print_view', array( $fixed ) );
		$this->assertStringContainsString( 'Banquet', ob_get_clean() );
	}

	public function test_preview_and_print_of_a_menu_that_is_not_there() {
		$_GET['cmm_print'] = '999999';
		$this->expectException( WPDieException::class );
		CMM_Frontend::special_views();
	}

	public function test_cart_parts() {
		$this->assertTrue( CMM_Cart::active() );
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( 'cmm-carticon', $icon );
		foreach ( array( 'text', 'both' ) as $view ) {
			foreach ( array( 'total', 'both', 'none' ) as $show ) {
				$this->settings( array( 'cart_icon_view' => $view, 'cart_icon_show' => $show, 'cart_icon_text' => 'Basket', 'cart_icon_img' => $this->ids['img'] ) );
				$this->assertNotSame( '', $this->sc( '[cmm_cart_icon size="30"]' ) );
			}
		}
		$this->assertStringContainsString( 'cmm-fab--inline', $this->sc( '[cmm_cart_button]' ) );
		$this->assertStringContainsString( 'cmm-fab--float', $this->sc( '[cmm_cart_button float="yes"]' ) );
		$this->assertStringContainsString( 'cmm-cart', $this->sc( '[cmm_cart]' ) );
		$this->settings( array( 'cart_click' => 'page', 'cart_page_id' => self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertStringContainsString( 'href=', $this->sc( '[cmm_cart_button]' ) );
		$this->assertNotSame( '', CMM_Cart::cart_page_url() );

		$this->assertStringContainsString( 'cmm-carticon', CMM_Cart::menu_item( '<a>x</a>', (object) array( 'title' => '[cmm_cart_icon size="20"]' ) ) );
		$this->assertStringContainsString( 'cmm-fab', CMM_Cart::menu_item( '<a>x</a>', (object) array( 'title' => '[cmm_cart_button]' ) ) );
		$this->assertSame( '<a href="/x">X</a>', CMM_Cart::menu_item( '<a href="/x">X</a>', (object) array( 'title' => 'About' ) ) );
		$this->assertSame( 'x', CMM_Cart::menu_item( 'x', null ) );

		$this->assertArrayHasKey( 'img', CMM_Cart::parts() );
		$this->assertNotSame( '', CMM_Cart::default_note() );
		$this->assertNotSame( '', CMM_Cart::title() );
		$this->assertNotSame( '', CMM_Cart::note() );
		$this->assertArrayHasKey( 'icon', CMM_Cart::icon_views() );
		$this->assertArrayHasKey( 'count', CMM_Cart::icon_shows() );
		$this->assertNotSame( '', CMM_Cart::icon_text() );
		$this->assertStringContainsString( '<svg', CMM_Cart::svg( 20 ) );

		CMM_Cart::enqueue();
		$this->assertTrue( wp_script_is( 'cmm-cart', 'enqueued' ) );
		ob_start();
		CMM_Cart::footer();
		$this->assertStringContainsString( 'cmm-cart', ob_get_clean() );
	}

	public function test_cart_order_step_with_the_form_in_the_cart() {
		$form = WPFormsTest::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart', 'cart_click' => 'modal' ) );
		ob_start();
		CMM_Cart::footer();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'cmm-orderstep', $html );
		$this->assertStringContainsString( 'wpforms-form', $html );
		$this->assertStringContainsString( 'cmm-drawer--modal', $html );
	}

	public function test_no_cart_without_a_menu_that_takes_orders() {
		global $wpdb;
		$wpdb->query( 'UPDATE ' . CMM_DB::t( 'menus' ) . ' SET ordering = 0' ); // phpcs:ignore
		$this->set_static( 'CMM_Cart', 'active', null );
		$this->assertFalse( CMM_Cart::active() );
		CMM_Cart::enqueue();
		ob_start();
		CMM_Cart::footer();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_wpbakery_element() {
		$this->assertNull( CMM_WPBakery::register(), 'Without WPBakery nothing happens.' );
		require_once __DIR__ . '/stubs-wpbakery.php';
		CMM_WPBakery::register();
		$this->assertSame( 'catalog_commerce', rmm_vc_mapped()['base'] );
	}

	public function test_texts_of_the_owner_are_shown_on_the_website() {
		$key = CMM_Texts::key( 'Your order' );
		CMM_Texts::save( array( $key => ' Basket <b>x</b> ', 'unknown' => 'x', CMM_Texts::key( 'Add' ) => '' ) );
		$this->assertSame( array( $key => 'Basket x' ), CMM_Texts::saved() );
		$this->assertSame( 'Basket x', CMM_Texts::filter( 'Din bestilling', 'Your order' ) );
		$this->assertSame( 'Add', CMM_Texts::filter( 'Add', 'Add' ) );
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
		$this->assertSame( 'Your order', CMM_Texts::filter( 'Your order', 'Your order' ), 'The admin keeps the standard texts.' );
		$this->set_static( 'CMM_I18n', 'context', 'site' );
		$this->assertArrayHasKey( 'cart', CMM_Texts::groups() );

		// The older settings are taken over.
		delete_option( CMM_Texts::OPTION );
		$this->settings( array( 'cart_title' => 'My cart', 'cart_note' => 'Call us' ) );
		$saved = CMM_Texts::saved();
		$this->assertSame( 'My cart', $saved[ $key ] );
		$this->assertContains( 'Call us', $saved );
	}
}
