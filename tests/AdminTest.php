<?php
/**
 * Admin screens and their forms (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminTest extends RMM_TestCase {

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
		$group = CMM_DB::save_price_group( array( 'name' => 'Cakes', 'price' => 50 ) );
		CMM_Prices::schedule( array( 'type' => 'all' ), 'percent', 5, 'none', true, '2999-01-01 00:00', 'Later' );
		return compact( 'img', 'cat', 'dish', 'menu', 'child', 'fixed', 'group' );
	}

	public function test_the_shortcodes_of_the_categories_and_dishes() {
		$top    = $this->category( array( 'name' => 'Mains', 'image_id' => $this->image() ) );
		$sub    = $this->category( array( 'name' => 'Fish', 'parent_id' => $top ) );
		$empty  = $this->category( array( 'name' => 'Nothing here' ) );
		$cod    = $this->dish( array( 'name' => 'Cod', 'category_id' => $sub, 'image_id' => $this->image() ) );
		$steak  = $this->dish( array( 'name' => 'Steak', 'category_id' => $top ) );
		$hidden = $this->dish( array( 'name' => 'Secret', 'category_id' => $top, 'is_hidden' => 1 ) );
		$alone  = $this->dish( array( 'name' => 'Lonely', 'category_id' => $top ) );
		$menu   = $this->menu( array( 'name' => 'Dinner' ), array( $cod => null, $steak => null, $hidden => null ) );
		$fixed  = $this->menu( array( 'name' => 'Set', 'menu_type' => 'fixed', 'fixed_price' => 300 ), array( $cod => null ) );

		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringNotContainsString( 'Ids of categories and dishes', $html );

		// Categories: each of a menu that has its dishes, with its shortcode (a category with its sub-categories' dishes).
		$this->assertSame( 1, preg_match( '/<table class="[^"]*cmm-sc-table" id="cmm-sc-cats">(.*?)<\/table>/s', $html, $cats ) );
		// With the category's picture (none: an empty square).
		$this->assertMatchesRegularExpression( '/<td class="cmm-sc-name"><img [^>]*class="cmm-sc-thumb"[^>]*>Mains<\/td>\s*<td>Dinner<\/td>\s*<td class="cmm-sc-num">2<\/td>\s*<td class="cmm-sc-codes">.*?data-copy="\[cmm_dishes menu=&quot;' . $menu . '&quot; category=&quot;' . $top . '&quot;\]"/s', $cats[1] );
		$this->assertMatchesRegularExpression( '/<tr class="is-sub">\s*<td class="cmm-sc-name"><span class="cmm-sc-thumb is-empty" aria-hidden="true"><\/span>Fish<\/td>\s*<td>Dinner<\/td>\s*<td class="cmm-sc-num">1<\/td>/', $cats[1] );
		// [cmm_category …]: its picture (only with one) and its name.
		$this->assertStringContainsString( 'data-copy="[cmm_category id=&quot;' . $top . '&quot;]"', $cats[1] );
		$this->assertStringNotContainsString( 'data-copy="[cmm_category id=&quot;' . $sub . '&quot;]"', $cats[1] );
		$this->assertStringContainsString( 'data-copy="[cmm_category id=&quot;' . $sub . '&quot; show=&quot;name&quot;]"', $cats[1] );
		$this->assertStringNotContainsString( 'Nothing here', $cats[1] );
		$this->assertStringNotContainsString( 'menu=&quot;' . $fixed . '&quot;', $cats[1], 'A complex menu has no categories.' );

		// Dishes: their category and menus, [cmm_dish id="…"]; hidden: said so; in no menu: no shortcode.
		$this->assertSame( 1, preg_match( '/<table class="[^"]*cmm-sc-table" id="cmm-sc-dishes">(.*?)<\/table>/s', $html, $dishes ) );
		$this->assertMatchesRegularExpression( '/class="cmm-sc-thumb"[^>]*>\s*Cod\s*<\/td>\s*<td>Fish<\/td>\s*<td>Dinner, Set<\/td>\s*<td>.*?data-copy="\[cmm_dish id=&quot;' . $cod . '&quot;\]"/s', $dishes[1] );
		$this->assertMatchesRegularExpression( '/Secret\s*<span class="cmm-hint">Hidden: not shown on the website<\/span>/', $dishes[1] );
		$this->assertMatchesRegularExpression( '/Lonely\s*<\/td>\s*<td>Mains<\/td>\s*<td>–<\/td>\s*<td>\s*<span class="cmm-hint">In no menu/', $dishes[1] );
		$this->assertStringNotContainsString( 'cmm_dish id=&quot;' . $alone . '&quot;', $dishes[1] );
		// A search over each.
		$this->assertStringContainsString( 'class="cmm-sc-find" data-table="cmm-sc-cats"', $html );
		$this->assertStringContainsString( 'class="cmm-sc-find" data-table="cmm-sc-dishes"', $html );
	}

	public function test_admin_menu_and_links() {
		CMM_Admin::menu();
		global $submenu;
		$this->assertSame( array( 'cmm', 'cmm-menus', 'cmm-prices', 'cmm-settings' ), wp_list_pluck( $submenu['cmm'], 2 ) );
		$links = CMM_Admin::action_links( array( 'deactivate' => 'x' ) );
		$this->assertStringContainsString( 'page=cmm', $links[0] );
	}

	public function test_assets_of_each_page() {
		$this->data();
		foreach ( array( 'cmm', 'cmm-menus', 'cmm-prices', 'cmm-settings' ) as $page ) {
			$_GET['page'] = $page;
			CMM_Admin::assets( 'x' );
			$this->assertTrue( wp_style_is( 'cmm-admin', 'enqueued' ), $page );
		}
		$this->assertTrue( wp_script_is( 'cmm-admin', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'cmm-admin-prices', 'enqueued' ) );
		$this->assertTrue( wp_script_is( 'cmm-admin-cart', 'enqueued' ) );
		$data = wp_scripts()->get_data( 'cmm-admin', 'data' );
		$this->assertStringContainsString( 'CMM_ADMIN', $data );

		wp_dequeue_style( 'cmm-admin' );
		$_GET['page'] = 'other';
		CMM_Admin::assets( 'x' );
		$this->assertFalse( wp_style_is( 'cmm-admin', 'enqueued' ) );
	}

	public function test_dishes_page() {
		$html = $this->out( array( 'CMM_Admin', 'page_dishes' ) );
		$this->assertStringContainsString( 'cmm-start', $html, 'Before the first category: the start block.' );
		$this->data();
		$html = $this->out( array( 'CMM_Admin', 'page_dishes' ) );
		$this->assertStringContainsString( 'cmm-drawer', $html );
	}

	public function test_menus_page() {
		$html = $this->out( array( 'CMM_Admin', 'page_menus' ) );
		$this->assertStringContainsString( 'cmm-admin', $html );
		$this->data();
		$_GET['cmm_msg'] = 'copied';
		$html = $this->out( array( 'CMM_Admin', 'page_menus' ) );
		$this->assertStringContainsString( 'Lunch', $html );
		$this->assertStringContainsString( 'Inside', $html );
		$this->assertStringContainsString( 'notice-success', $html );
	}

	public function test_prices_page() {
		$this->data();
		$_GET['cmm_msg'] = 'invalid';
		$html = $this->out( array( 'CMM_Admin', 'page_prices' ) );
		$this->assertStringContainsString( 'Cakes', $html );
		$this->assertStringContainsString( 'Later', $html );
		$this->assertStringContainsString( 'notice-error', $html );
		$this->settings( array( 'feat_price_child' => 0, 'feat_price_groups' => 0, 'feat_price_schedule' => 0 ) );
		$this->assertNotSame( '', $this->out( array( 'CMM_Admin', 'page_prices' ) ) );
	}

	public function test_settings_page_in_many_settings() {
		$ids  = $this->data();
		$form = WPFormsTest::make_form( true );
		self::factory()->user->create( array( 'role' => 'cmm_menu_manager' ) );
		set_transient( 'cmm_import_result_' . get_current_user_id(), array( 'created' => 1, 'updated' => 2, 'skipped' => 0 ), 60 );
		set_transient( 'cmm_backup_result_' . get_current_user_id(), array( 'categories' => 1, 'dishes' => 1, 'menus' => 1, 'photos' => 1, 'new_photos' => 0, 'failed' => 1 ), 60 );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'general', 'design', 'prices', 'ordering', 'texts', 'access', 'import' ) as $tab ) {
			$this->assertStringContainsString( 'id="cmm-tab-' . $tab . '"', $html, $tab );
		}
		$this->assertStringContainsString( 'cmm-fields', $html );
		$this->assertStringContainsString( 'name="s[accent_color]"', $html );
		$this->assertStringNotContainsString( 'phpcs', $html, 'No code comments in the page.' );
		$this->assertStringContainsString( 'name="s[title_line]"', $html );
		$this->assertStringContainsString( 'name="s[title_line_color]"', $html );

		// Other choices show other parts of the page.
		$this->settings(
			array(
				'order_form_id'    => $form,
				'order_form_place' => 'cart',
				'font_family'      => 'g:Roboto',
				'heading_font'     => 'Own Font, serif',
				'menus_nav'        => 'images',
				'dish_click'       => 'modal',
				'allergen_view'    => 'chips',
				'chips_mode'       => 'own',
				'icon_mode'        => array( 'egg' => 'own', 'fisk' => 'none' ),
				'icon_img'         => array( 'egg' => $ids['img'] ),
				'cart_icon_img'    => $ids['img'],
				'menus_all_img'    => $ids['img'],
				'cart_click'       => 'page',
				'search_button'    => 1,
				'req_price'        => 1,
				'feat_allergens'   => 0,
			)
		);
		set_transient( 'cmm_backup_result_' . get_current_user_id(), array( 'error' => 'Broken file' ), 60 );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'Broken file', $html );
		$this->assertStringContainsString( 'Roboto', $html );
	}

	public function test_settings_without_wpforms_forms() {
		$this->settings( array( 'order_form_id' => 0 ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'cmm-tab-ordering', $html );
	}

	public function test_saving_settings_sanitizes_everything() {
		$_POST['s'] = array(
			'accent_color'       => 'red;}',
			'text_color'         => '#ABC',
			'currency'           => '<b>NOK</b>',
			'currency_position'  => 'nowhere',
			'decimals'           => '2',
			'font_size'          => '99',
			'radius'             => '-5',
			'font_family'        => 'g:Roboto',
			'heading_font'       => '__own',
			'heading_font_own'   => 'Evil;}body{x',
			'type_name_size'     => array( 'd' => '20', 't' => 'big', 'm' => '' ),
			'type_price_font'    => 'heading',
			'desc_lines'         => '9',
			'more_on'            => '1',
			'more_count'         => array( 'd' => '7', 't' => '12', 'm' => '' ),
			'dish_click'         => 'modal',
			'menus_tile'         => 'band',
			'menus_ratio'        => '7/1',
			'menus_radius'       => array( 'd' => array( 60, 60, 60, 60 ) ),
			'menus_radius_unit'  => array( '%', 'px', 'px', 'px' ),
			'menus_radius_link'  => 1,
			'menus_shadow_x'     => '99',
			'menus_shadow_color' => 'nope',
			'menus_shadow_mode_hover' => 'own',
			'menus_shadow_y_hover'    => '-99',
			'menus_scale_hover'  => '5',
			'menus_cols'         => array( 'd' => 10, 't' => 0, 'm' => 'x' ),
			'tabs_style'         => 'underline',
			'tabs_align'         => array( 'd' => 'center', 't' => 'nope' ),
			'feat_allergens'     => '0',
			'req_price'          => '1',
			'lang_admin'         => 'xx_XX',
			'order_form_place'   => 'cart',
			'cart_icon_size'     => '500',
			'title_line'         => 'thick',
			'title_line_color'   => 'url(x)',
		);
		$_POST['tab']            = 'design';
		$_POST['cmm_texts_sent'] = 1;
		$_POST['t']              = array( CMM_Texts::key( 'Add' ) => 'Buy' );
		$_REQUEST['_wpnonce']    = wp_create_nonce( 'cmm_save_settings' );

		$to = $this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertStringContainsString( 'cmm_msg=saved', $to );
		$this->assertStringEndsWith( '#cmm-tab-design', $to );

		$s = get_option( 'cmm_settings' );
		$this->assertSame( '#b5651d', $s['accent_color'] );
		$this->assertSame( '#aabbcc', $s['text_color'] );
		$this->assertSame( 'NOK', $s['currency'] );
		$this->assertSame( 'after', $s['currency_position'] );
		$this->assertSame( 2, $s['decimals'] );
		$this->assertSame( 24, $s['font_size'] );
		$this->assertSame( 'g:Roboto', $s['font_family'] );
		$this->assertArrayHasKey( 'Roboto', $s['google_fonts'] );
		$this->assertStringNotContainsString( ';', $s['heading_font'] );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '' ), $s['type_name_size'] );
		$this->assertSame( 'heading', $s['type_price_font'] );
		$this->assertSame( 6, $s['desc_lines'] );
		$this->assertSame( 1, $s['more_on'] );
		$this->assertSame( array( 'd' => '8', 't' => '12', 'm' => '' ), $s['more_count'], 'Only the numbers of the list; the phone empty: as the larger screen.' );
		$this->assertSame( 'above', $s['menus_tile'], 'An older layout is taken over.' );
		$this->assertSame( 'auto', $s['menus_ratio'] );
		$this->assertSame( array( 50, 50, 50, 50 ), $s['menus_radius']['d'], 'Corners in % at most 50.' );
		$this->assertSame( 50, $s['menus_shadow_x'] );
		$this->assertSame( 'rgba(0,0,0,0.1)', $s['menus_shadow_color'] );
		$this->assertSame( -50, $s['menus_shadow_y_hover'] );
		$this->assertEquals( 2, $s['menus_scale_hover'] );
		$this->assertSame( array( 'd' => 6, 't' => 1, 'm' => 1 ), $s['menus_cols'] );
		$this->assertSame( 'underline', $s['tabs_style'] );
		$this->assertSame( 0, $s['feat_allergens'] );
		$this->assertSame( 1, $s['req_price'] );
		$this->assertSame( '', $s['lang_admin'] );
		$this->assertSame( 'thick', $s['title_line'] );
		$this->assertSame( '', $s['title_line_color'] );
		$this->assertSame( array( CMM_Texts::key( 'Add' ) => 'Buy' ), CMM_Texts::saved() );
	}

	public function test_category_buttons_settings() {
		// The defaults: as before (a filter, not sticking, no space).
		$d = cmm_default_settings();
		$this->assertSame( array( 'filter', 0, array( 'd' => '', 't' => '', 'm' => '' ) ), array( $d['cat_mode'], $d['cat_sticky'], $d['cat_offset'] ) );
		$this->assertSame( array( 'd' => 0, 't' => 0, 'm' => 0 ), cmm_cat_offsets( $d ) );

		// On the settings page: Appearance → Filters and categories, the three modes.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/<select id="cmm-cat-mode" name="s\[cat_mode\]">\s*<option value="filter"\s+selected=\'selected\'>[^<]+<\/option>\s*<option value="scroll"\s*>[^<]+<\/option>\s*<option value="anchor"\s*>/', $html );
		// Per screen, with the computer / tablet / phone icons.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[cat_offset][' . $dev . ']"', $html );
		}
		$this->assertMatchesRegularExpression( '/<label for="cmm-cat-offset-d">[^<]+<\/label>\s*<span class="cmm-tip"/', $html );
		$this->assertStringContainsString( 'name="s[cat_sticky]"', $html );

		$save = function ( $values ) {
			$_POST['s']           = $values;
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		$s = $save( array( 'cat_mode' => 'anchor', 'cat_sticky' => '1', 'cat_offset' => array( 'd' => '80', 't' => '', 'm' => '56' ) ) );
		$this->assertSame( array( 'anchor', 1 ), array( $s['cat_mode'], $s['cat_sticky'] ) );
		$this->assertSame( array( 'd' => '80', 't' => '', 'm' => '56' ), $s['cat_offset'] );
		// An empty tablet: as the computer.
		$this->assertSame( array( 'd' => 80, 't' => 80, 'm' => 56 ), cmm_cat_offsets( $s ) );
		$s = $save( array( 'cat_mode' => 'scroll', 'cat_offset' => array( 'd' => '-20', 't' => 'abc', 'm' => '5000' ) ) );
		$this->assertSame( array( 'scroll', 0 ), array( $s['cat_mode'], $s['cat_sticky'] ) );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '300' ), $s['cat_offset'] );
		$s = $save( array( 'cat_mode' => 'jump', 'cat_offset' => '90' ) );
		$this->assertSame( 'filter', $s['cat_mode'] );
		$this->assertSame( array( 'd' => '90', 't' => '', 'm' => '' ), $s['cat_offset'], 'One number: the computer\'s.' );
		$s = $save( array( 'cat_mode' => array( 'anchor' ), 'cat_offset' => array( 'd' => array( 1 ) ) ) );
		$this->assertSame( array( 'filter', array( 'd' => '', 't' => '', 'm' => '' ) ), array( $s['cat_mode'], $s['cat_offset'] ) );
	}

	public function test_picture_of_a_category_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<select id="cmm-catimg-ratio" name="s[catimg_ratio]">', $html );
		$this->assertStringContainsString( 'data-prefix="catimg"', $html );
		$this->assertStringContainsString( 'name="s[catimg_shadow]"', $html );
		$this->assertStringContainsString( 'name="s[catimg_border_color]"', $html );

		$_POST['s']           = array(
			'catimg_ratio'        => '1/1',
			'catimg_ratio_w'      => '99',
			'catimg_radius'       => array( 'd' => array( '40', '500', '40', 'x' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
			'catimg_radius_link'  => '',
			'catimg_border'       => array( 'd' => array( '9', '', '', '' ) ),
			'catimg_border_link'  => '1',
			'catimg_border_color' => 'red;}',
			'catimg_shadow'       => '1',
			'catimg_shadow_blur'  => '999',
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( '1/1', $s['catimg_ratio'] );
		$this->assertSame( 50, $s['catimg_ratio_w'] );
		$this->assertSame( array( 40, 100, 40, 0 ), array_map( 'intval', $s['catimg_radius']['d'] ), 'Corners at most 100.' );
		$this->assertSame( array( 6, 6, 6, 6 ), array_map( 'intval', $s['catimg_border']['d'] ), 'A border at most 6, the four together.' );
		$this->assertSame( '', $s['catimg_border_color'] );
		$this->assertSame( array( 1, 100 ), array( $s['catimg_shadow'], $s['catimg_shadow_blur'] ) );

		$_POST['s'] = array( 'catimg_ratio' => 'nope' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 'auto', get_option( 'cmm_settings' )['catimg_ratio'] );
	}

	public function test_category_pictures_settings() {
		// The defaults: buttons; the pictures' own settings as the menu pictures'.
		$d = cmm_default_settings();
		$this->assertSame( 'buttons', $d['cat_view'] );
		foreach ( cmm_picture_keys() as $k ) {
			$this->assertSame( $d[ $k ], $d[ 'cats_' . substr( $k, 6 ) ], $k );
		}
		$this->assertNotContains( 'menus_nav', cmm_picture_keys() );

		// On the settings page: the choice, and the pictures' cards with their own names (hidden for buttons).
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<select id="cmm-cat-view" name="s[cat_view]">', $html );
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-cats-img" hidden>/', $html );
		foreach ( array( 'cats_tile', 'cats_ratio', 'cats_shadow', 'cats_all_img', 'cats_name_color', 'cats_row][d', 'cats_hide_img' ) as $name ) {
			$this->assertStringContainsString( 'name="s[' . $name . ']', $html, $name );
		}
		$this->assertStringContainsString( 'id="cmm-cats-ratio"', $html );
		$this->assertStringContainsString( 'data-prefix="cats"', $html );
		// The menus' own cards are still there once, with their names.
		$this->assertSame( 1, substr_count( $html, 'id="cmm-menus-ratio"' ) );
		$this->assertSame( 1, substr_count( $html, 'id="cmm-cats-ratio"' ) );

		$save = function ( $values, $copy = false ) {
			$_POST                = array( 's' => $values );
			if ( $copy ) {
				$_POST['cats_copy'] = '1';
			}
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		$s = $save(
			array(
				'cat_view'      => 'images',
				'cats_tile'     => 'pill',
				'cats_cols'     => array( 'd' => '9', 't' => '2', 'm' => '1' ),
				'cats_ratio'    => 'nope',
				'cats_row'      => array( 'd' => 'row', 't' => 'x', 'm' => 'grid' ),
				'cats_hide_img' => '1',
				'menus_tile'    => 'badge',
			)
		);
		$this->assertSame( 'images', $s['cat_view'] );
		$this->assertSame( array( 'pill', 'badge' ), array( $s['cats_tile'], $s['menus_tile'] ) );
		$this->assertSame( array( 'd' => 6, 't' => 2, 'm' => 1 ), $s['cats_cols'], 'At most 6 columns.' );
		$this->assertSame( 'auto', $s['cats_ratio'] );
		$this->assertSame( array( 'd' => 'row', 't' => '', 'm' => 'grid' ), $s['cats_row'] );
		$this->assertSame( 1, $s['cats_hide_img'] );

		// “Copy from the menu pictures”: the category pictures as the menus', and on.
		$s = $save( array( 'cat_view' => 'buttons', 'menus_tile' => 'overlay', 'menus_cols' => array( 'd' => '5' ), 'cats_tile' => 'pill' ), true );
		$this->assertSame( 'images', $s['cat_view'] );
		$this->assertSame( 'overlay', $s['cats_tile'] );
		$this->assertSame( 5, $s['cats_cols']['d'] );
		foreach ( cmm_picture_keys() as $k ) {
			$this->assertSame( $s[ $k ], $s[ 'cats_' . substr( $k, 6 ) ], $k );
		}

		// Anything else: buttons.
		$s = $save( array( 'cat_view' => array( 'images' ) ) );
		$this->assertSame( 'buttons', $s['cat_view'] );
	}

	public function test_saving_settings_adds_the_order_field_to_the_form() {
		$form                 = WPFormsTest::make_form( false );
		$_POST['s']           = array( 'order_form_id' => $form );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$to = $this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertStringContainsString( 'cmm_msg=fieldadded', $to );
		$this->assertNotSame( 0, CMM_WPForms::order_form()['field_id'] );
	}

	public function test_forms_need_a_nonce_and_the_capability() {
		$this->expectException( WPDieException::class );
		$_REQUEST['_wpnonce'] = 'wrong';
		CMM_Admin::handle_save_settings();
	}

	public function test_menu_managers_cannot_save_settings() {
		$this->as_manager();
		$this->expectException( WPDieException::class );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		CMM_Admin::handle_save_settings();
	}

	public function test_menu_actions() {
		$ids                  = $this->data();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_menu_action' );
		$_GET                 = array( 'menu' => $ids['menu'], 'do' => 'unpublish' );
		$this->assertStringContainsString( 'cmm_msg=saved', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$this->assertSame( 'draft', CMM_DB::menu( $ids['menu'] )['status'] );
		$_GET['do'] = 'publish';
		$this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) );
		$this->assertSame( 'published', CMM_DB::menu( $ids['menu'] )['status'] );
		$_GET['do'] = 'copy';
		$this->assertStringContainsString( 'cmm_msg=copied', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$_GET['do'] = 'nonsense';
		$this->assertStringContainsString( 'cmm_msg=invalid', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$_GET['do'] = 'delete';
		$this->assertStringContainsString( 'cmm_msg=deleted', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$this->assertNull( CMM_DB::menu( $ids['menu'] ) );
		$this->assertStringContainsString( 'cmm_msg=invalid', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
	}

	public function test_price_group_and_schedule_actions() {
		$ids = $this->data();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_group' );
		$_POST = array( 'id' => 0, 'name' => '' );
		$this->assertStringContainsString( 'cmm_msg=invalid', $this->redirect_of( array( 'CMM_Admin', 'handle_save_group' ) ) );
		$_POST = array( 'id' => $ids['group'], 'name' => 'Pies', 'price' => '60' );
		$this->assertStringContainsString( 'cmm_msg=saved', $this->redirect_of( array( 'CMM_Admin', 'handle_save_group' ) ) );
		$this->assertSame( 'Pies', CMM_DB::price_groups()[ $ids['group'] ]['name'] );

		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_delete_group' );
		$_GET                 = array( 'id' => $ids['group'] );
		$this->redirect_of( array( 'CMM_Admin', 'handle_delete_group' ) );
		$this->assertSame( array(), CMM_DB::price_groups() );

		$pending              = CMM_Prices::scheduled()[0]['id'];
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_cancel_schedule' );
		$_GET                 = array( 'id' => $pending );
		$this->assertStringContainsString( 'cmm_msg=cancelled', $this->redirect_of( array( 'CMM_Admin', 'handle_cancel_schedule' ) ) );
		$this->assertSame( array(), CMM_Prices::scheduled() );
	}

	public function test_old_import_page_is_sent_to_the_settings() {
		$_GET['page'] = 'cmm-import';
		$this->assertStringContainsString( 'page=cmm-settings', $this->redirect_of( array( 'CMM_Admin', 'old_import_page' ) ) );
		$_GET['page'] = 'other';
		$this->assertSame( '', $this->redirect_of( array( 'CMM_Admin', 'old_import_page' ) ) );
	}

	public function test_backup_restore_form() {
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_backup_import' );
		$to = $this->redirect_of( array( 'CMM_Backup', 'import' ) );
		$this->assertStringContainsString( '#cmm-tab-import', $to );
		$this->assertStringContainsString( 'Tick the box', CMM_Backup::take_result()['error'] );
		$_POST['cmm_confirm'] = 1;
		$this->redirect_of( array( 'CMM_Backup', 'import' ) );
		$this->assertStringContainsString( 'Choose the backup file', CMM_Backup::take_result()['error'] );
	}
}
