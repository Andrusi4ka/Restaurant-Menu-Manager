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
		return compact( 'img', 'cat', 'dish', 'menu', 'child', 'fixed' );
	}

	public function test_all_shortcodes_are_in_their_own_settings_section() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Its own section in the menu on the left, outside the settings form (nothing to save).
		$this->assertStringContainsString( 'data-tab="shortcodes"', $html );
		$this->assertMatchesRegularExpression( '/<section class="cmm-panel" id="cmm-tab-shortcodes" data-panel="shortcodes" data-nosave/', $html );
		$this->assertSame( 1, preg_match( '/<\/form>\s*.*?(<section class="cmm-panel" id="cmm-tab-shortcodes".*?<\/section>)/s', $html, $sc ) );
		// Menus, categories, dishes, the cart and the reference in it.
		foreach ( array( 'cmm-sc-sec-menus', 'cmm-sc-sec-cats', 'cmm-sc-sec-dishes', 'cmm-sc-sec-cart', 'cmm-sc-sec-help' ) as $id ) {
			$this->assertStringContainsString( 'id="' . $id . '"', $sc[1] );
		}
		foreach ( array( '[cmm_cart]', '[cmm_cart_button]', '[cmm_cart_button float=&quot;yes&quot;]', '[cmm_cart_icon]' ) as $code ) {
			$this->assertStringContainsString( 'data-copy="' . $code . '"', $sc[1] );
		}
		// Not under General or Ordering any more: there only a link to them.
		$this->assertStringNotContainsString( 'cmm-gsub-shortcodes', $html );
		$rest = str_replace( $sc[1], '', $html );
		// Besides: the cart icon and button under Connecting to the website → Cart icon, only there.
		$this->assertSame( 4, substr_count( $rest, 'data-copy="[cmm_cart' ) );
		$this->assertSame( 4, substr_count( substr( $rest, strpos( $rest, 'id="cmm-osubpanel-icon"' ) ), 'data-copy="[cmm_cart' ) );
		$this->assertSame( 0, substr_count( $rest, 'class="cmm-sc-jump" data-target="cmm-sc-sec-cart"' ), 'No links to them from the cart or the cart icon.' );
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
		$this->assertSame( 1, preg_match( '/<table class="[^"]*cmm-sc-table[^"]*" id="cmm-sc-cats">(.*?)<\/table>/s', $html, $cats ) );
		// With the category's picture (none: an empty square).
		$this->assertMatchesRegularExpression( '/<td class="cmm-sc-name"><span class="cmm-sc-name__in"><img [^>]*class="cmm-sc-thumb"[^>]*><span>Mains<\/span><\/span><\/td>\s*<td>Dinner<\/td>\s*<td class="cmm-sc-num">2<\/td>\s*<td class="cmm-sc-pairs" colspan="2">.*?data-copy="\[cmm_dishes menu=&quot;' . $menu . '&quot; category=&quot;' . $top . '&quot;\]"/s', $cats[1] );
		$this->assertMatchesRegularExpression( '/<tr class="is-sub">\s*<td class="cmm-sc-name"><span class="cmm-sc-name__in"><span class="cmm-sc-thumb is-empty" aria-hidden="true"><\/span><span>Fish<\/span><\/span><\/td>\s*<td>Dinner<\/td>\s*<td class="cmm-sc-num">1<\/td>/', $cats[1] );
		// [cmm_category …]: its picture (only with one) and its name.
		$this->assertStringContainsString( 'data-copy="[cmm_category id=&quot;' . $top . '&quot;]"', $cats[1] );
		$this->assertStringNotContainsString( 'data-copy="[cmm_category id=&quot;' . $sub . '&quot;]"', $cats[1] );
		$this->assertStringContainsString( 'data-copy="[cmm_category id=&quot;' . $sub . '&quot; show=&quot;name&quot;]"', $cats[1] );
		$this->assertStringNotContainsString( 'Nothing here', $cats[1] );
		$this->assertMatchesRegularExpression( '/<span class="cmm-sc-pairs__what">Only the dishes<\/span><span class="cmm-sc-pairs__code"><span class="cmm-sc">.*?heading=&quot;no&quot;/', $cats[1] );
		// Only the dishes of the category: no heading, picture or description; the description only with one.
		$this->assertStringContainsString( 'data-copy="[cmm_dishes menu=&quot;' . $menu . '&quot; category=&quot;' . $top . '&quot; heading=&quot;no&quot; cat_image=&quot;no&quot; cat_desc=&quot;no&quot;]"', $cats[1] );
		$this->assertStringNotContainsString( 'data-copy="[cmm_category id=&quot;' . $sub . '&quot; show=&quot;description&quot;]"', $cats[1] );
		CMM_DB::save_category( array_merge( CMM_DB::category( $sub ), array( 'description' => 'Fresh' ) ), $sub );
		$this->assertStringContainsString( 'data-copy="[cmm_category id=&quot;' . $sub . '&quot; show=&quot;description&quot;]"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertStringNotContainsString( 'menu=&quot;' . $fixed . '&quot;', $cats[1], 'A complex menu has no categories.' );

		// Dishes: their category and menus, [cmm_dish id="…"]; hidden: said so; in no menu: no shortcode.
		$this->assertSame( 1, preg_match( '/<table class="[^"]*cmm-sc-table[^"]*" id="cmm-sc-dishes">(.*?)<\/table>/s', $html, $dishes ) );
		$this->assertMatchesRegularExpression( '/class="cmm-sc-thumb"[^>]*><span>Cod\s*<\/span><\/span>\s*<\/td>\s*<td>Fish<\/td>\s*<td>Dinner, Set<\/td>\s*<td class="cmm-sc-pairs" colspan="2">.*?data-copy="\[cmm_dish id=&quot;' . $cod . '&quot;\]"/s', $dishes[1] );
		$this->assertMatchesRegularExpression( '/Secret\s*<span class="cmm-hint">Hidden: not shown on the website<\/span>/', $dishes[1] );
		$this->assertMatchesRegularExpression( '/Lonely\s*<\/span><\/span>\s*<\/td>\s*<td>Mains<\/td>\s*<td>–<\/td>\s*<td class="cmm-sc-pairs" colspan="2">.*?<span class="cmm-sc-pairs__code"><span class="cmm-hint">In no menu/s', $dishes[1] );
		$this->assertStringNotContainsString( 'cmm_dish id=&quot;' . $alone . '&quot;', $dishes[1] );
		// The parts of a dish in a menu: what it has (Cod: a photo, no description …); in no menu: the card's note only.
		foreach ( array( '', ' show=&quot;name&quot;', ' show=&quot;price&quot;', ' show=&quot;add&quot;' ) as $part ) {
			$this->assertStringContainsString( 'data-copy="[cmm_dish_info id=&quot;' . $cod . '&quot;' . $part . ']"', $dishes[1], $part );
		}
		$this->assertStringNotContainsString( 'cmm_dish_info id=&quot;' . $alone . '&quot;', $dishes[1] );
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

	public function test_settings_from_a_changed_form() {
		// A list where one value belongs, a list inside a screen's value, a word where a list belongs:
		// as not sent, without an error.
		$s = CMM_Admin::sanitize_settings(
			array(
				'grid_style'     => array( 'x' ),
				'menuimg_radius' => 'abc',
				'menuimg_space'  => '5',
				'list_cols'      => array( 'd' => array( '2' ) ),
				'tabs_gap'       => array( 'd' => array( '4' ) ),
				'search_in'      => array( array( 'x' ), 'name' ),
			)
		);
		$this->assertSame( 'classic', $s['grid_style'] );
		$this->assertSame( '', $s['list_cols']['d'] );
		$this->assertSame( '', $s['tabs_gap']['d'] );
		$this->assertSame( array( 'name' ), $s['search_in'] );
		$this->assertSame( 5, $s['menuimg_margin']['d'][2], 'The space under the photo from before: into its box.' );
		// The category buttons' pictures on each screen: a list by default, so a backup keeps it.
		$this->assertSame( array( 'd' => 0, 't' => 0, 'm' => 0 ), cmm_default_settings()['catnav_pics'] );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), CMM_Backup::clean_settings( array( 'catnav_pics' => array( 'd' => 1, 't' => 0, 'm' => 0 ) ) )['catnav_pics'] );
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

	public function test_menu_cards_with_the_menu_picture() {
		$img = $this->image();
		$this->menu( array( 'name' => 'Pictured', 'settings' => array( 'image_id' => $img ) ) );
		$this->menu( array( 'name' => 'Plain' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_menus' ) );
		// By the name (as the dishes' photos), only for the menu with a picture.
		$this->assertMatchesRegularExpression( '/<span class="cmm-menu-card__title">\s*<img class="cmm-menu-card__pic" src="[^"]+" alt="" width="36" height="36" loading="lazy">\s*<h2>Pictured<\/h2>/', $html );
		$this->assertMatchesRegularExpression( '/<span class="cmm-menu-card__title">\s*<h2>Plain<\/h2>/', $html );
		$this->assertSame( 1, substr_count( $html, 'cmm-menu-card__pic' ) );
	}

	public function test_prices_page() {
		$this->data();
		$_GET['cmm_msg'] = 'invalid';
		$html = $this->out( array( 'CMM_Admin', 'page_prices' ) );
		$this->assertStringContainsString( 'notice-error', $html );
		// Two tabs: change the prices, all prices (no planned prices, price groups or price history).
		$this->assertSame( 2, substr_count( $html, 'class="cmm-subtabs__tab"' ) );
		$this->assertStringContainsString( 'id="cmm-psub-change"', $html );
		$this->assertStringContainsString( 'id="cmm-psub-list"', $html );
		foreach ( array( 'cmm-psub-planned', 'cmm-psub-groups', 'cmm-psub-history', 'name="groups"' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $html );
		}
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
		// The sections on the left in this order.
		preg_match_all( '/class="cmm-settings__link" href="#cmm-tab-[a-z]+" data-tab="([a-z]+)"/', $html, $nav );
		$this->assertSame( array( 'general', 'ordering', 'prices', 'design', 'texts', 'shortcodes', 'access', 'import' ), $nav[1] );
		$this->assertStringContainsString( 'cmm-fields', $html );
		$this->assertStringContainsString( 'name="s[accent_color]"', $html );
		$this->assertStringNotContainsString( 'phpcs', $html, 'No code comments in the page.' );
		$this->assertStringNotContainsString( 's[title_line', $html, 'No line under the headings: removed.' );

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
				'cat_view'         => 'buttons',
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
			'menus_cols'         => array( 'd' => 10, 't' => 0, 'm' => 'x' ),
			'tabs_style'         => 'underline',
			'tabs_align'         => array( 'd' => 'center', 't' => 'nope' ),
			'feat_allergens'     => '0',
			'req_price'          => '1',
			'lang_admin'         => 'xx_XX',
			'order_form_place'   => 'cart',
			'cart_icon_size'     => '500',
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
		$this->assertSame( array( 'd' => '24', 't' => '', 'm' => '' ), $s['font_size'] );
		$this->assertSame( 'g:Roboto', $s['font_family'] );
		$this->assertArrayHasKey( 'Roboto', $s['google_fonts'] );
		$this->assertStringNotContainsString( ';', $s['heading_font'] );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '' ), $s['type_name_size'] );
		$this->assertSame( 'heading', $s['type_price_font'] );
		$this->assertSame( 6, $s['desc_lines'] );
		$this->assertSame( 1, $s['more_on'] );
		$this->assertSame( array( 'd' => '8', 't' => '12', 'm' => '' ), $s['more_count'], 'Only the numbers of the list; the phone empty: as the larger screen.' );
		$this->assertSame( '', $s['menus_tile'], 'The menu pictures: under (Default) or on the picture; above from before: Default.' );
		$this->assertSame( 'auto', $s['menus_ratio'] );
		// Aspect-ratio: the two numbers on each screen; both: own (at most 50), one or none: the larger screen's / the layout's.
		$e = array( 'd' => '', 't' => '', 'm' => '' );
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio_w' => array( 'd' => '16', 't' => '3', 'm' => '' ), 'menus_ratio_h' => array( 'd' => '90', 't' => '', 'm' => '' ) ) );
		$this->assertSame( array( 'custom', array( 'd' => 16, 't' => '', 'm' => '' ), array( 'd' => 50, 't' => '', 'm' => '' ) ), array( $r['menus_ratio'], $r['menus_ratio_w'], $r['menus_ratio_h'] ) );
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio_w' => array( 'm' => '1' ), 'menus_ratio_h' => array( 'm' => '1' ) ) );
		$this->assertSame( array( 'custom', array( 'd' => '', 't' => '', 'm' => 1 ) ), array( $r['menus_ratio'], $r['menus_ratio_w'] ), 'Only the phone: own there.' );
		$this->assertSame( array( 'auto', $e ), array( CMM_Admin::sanitize_settings( array() )['menus_ratio'], CMM_Admin::sanitize_settings( array() )['menus_ratio_w'] ) );
		// From before (a backup): a ratio of the list, or one own pair: the computer's.
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio' => '3/2', 'menus_ratio_w' => '4', 'menus_ratio_h' => '3' ) );
		$this->assertSame( array( 'custom', 3, 2 ), array( $r['menus_ratio'], $r['menus_ratio_w']['d'], $r['menus_ratio_h']['d'] ) );
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio' => 'custom', 'menus_ratio_w' => '5', 'menus_ratio_h' => '2' ) );
		$this->assertSame( array( 'custom', 5, 2 ), array( $r['menus_ratio'], $r['menus_ratio_w']['d'], $r['menus_ratio_h']['d'] ) );
		$this->assertSame( 'auto', CMM_Admin::sanitize_settings( array( 'menus_ratio' => 'auto', 'menus_ratio_w' => '4', 'menus_ratio_h' => '3' ) )['menus_ratio'] );
		$this->assertSame( array( 50, 50, 50, 50 ), $s['menus_radius']['d'], 'Corners in % at most 50.' );
		$this->assertSame( 50, $s['menus_shadow_x'] );
		$this->assertSame( 'rgba(0,0,0,0.1)', $s['menus_shadow_color'] );
		$this->assertSame( -50, $s['menus_shadow_y_hover'] );
		$this->assertArrayNotHasKey( 'menus_scale_hover', $s, 'No scale any more.' );
		$this->assertSame( array( 'd' => 6, 't' => 1, 'm' => 1 ), $s['menus_cols'] );
		$this->assertSame( 'underline', $s['tabs_style'], 'The menu tabs: their preset.' );
		$this->assertSame( 0, $s['feat_allergens'] );
		$this->assertSame( 1, $s['req_price'] );
		$this->assertSame( '', $s['lang_admin'] );
		$this->assertArrayNotHasKey( 'title_line', $s );
		$this->assertSame( array( CMM_Texts::key( 'Add' ) => 'Buy' ), CMM_Texts::saved() );
	}

	public function test_category_buttons_settings() {
		// The defaults: a filter, staying at the top (as the whole menu always did), no space.
		$d = cmm_default_settings();
		$this->assertSame( array( 'filter', 1, array( 'd' => '', 't' => '', 'm' => '' ) ), array( $d['cat_mode'], $d['cat_sticky'], $d['cat_offset'] ) );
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
		$s = $save( array( 'cat_mode' => 'scroll', 'cat_sticky' => '0', 'cat_offset' => array( 'd' => '-20', 't' => 'abc', 'm' => '5000' ) ) );
		$this->assertSame( array( 'scroll', 0 ), array( $s['cat_mode'], $s['cat_sticky'] ) );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '300' ), $s['cat_offset'] );
		// Off: a hidden 0 before the checkbox; not there at all (a backup from before): on.
		$this->assertStringContainsString( '<input type="hidden" name="s[cat_sticky]" value="0"><input type="checkbox" id="cmm-cat-sticky" name="s[cat_sticky]" value="1"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array() )['cat_sticky'] );
		$s = $save( array( 'cat_mode' => 'jump', 'cat_offset' => '90' ) );
		$this->assertSame( 'filter', $s['cat_mode'] );
		$this->assertSame( array( 'd' => '90', 't' => '', 'm' => '' ), $s['cat_offset'], 'One number: the computer\'s.' );
		$s = $save( array( 'cat_mode' => array( 'anchor' ), 'cat_offset' => array( 'd' => array( 1 ) ) ) );
		$this->assertSame( array( 'filter', array( 'd' => '', 't' => '', 'm' => '' ) ), array( $s['cat_mode'], $s['cat_offset'] ) );
	}

	public function test_border_style_and_colour_of_a_block_follow_its_border() {
		// The background first, then border-style and border-color, greyed while the frame has no border on any screen.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'fx', '' ) as $p ) {
			$this->assertMatchesRegularExpression( '/name="s\[' . $p . 'catbox_bg\]".*?<p class="cmm-field cmm-bdep is-off"><label for="cmm-' . $p . 'catbox-bs">Border-style<\/label>\s*<select id="cmm-' . $p . 'catbox-bs" name="s\[' . $p . 'catbox_bs\]" tabindex="-1">.*?<div class="cmm-field cmm-bdep is-off">.*?name="s\[' . $p . 'catbox_border_color\]"/s', $html, $p );
		}
		$this->settings( array( 'fxcatbox_border' => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '2', '' ) ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-fxcatbox-bs">Border-style</label>', $html, 'A border on a phone only: on.' );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep is-off"><label for="cmm-catbox-bs">', $html, 'The categories’ block: its own frame.' );
	}

	public function test_dish_window_style_holds_its_background() {
		// Settings: Arrangement without it; Style of the dish window: Background-color, then border-style and border-color (greyed without a border).
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/name="s\[dm_blur\]".*?Style of the dish window.*?name="s\[dm_bg\]".*?<p class="cmm-field cmm-bdep is-off"><label for="cmm-dm-border-style">.*?<div class="cmm-field cmm-bdep is-off">.*?name="s\[dm_bcolor\]"/s', $html );
		$this->assertSame( 1, substr_count( $html, 'name="s[dm_bg]"' ) );
		$this->assertMatchesRegularExpression( '/name="s\[dm_btn_full\]\[m\]"(?:(?!<\/select>).)*<option value="auto"[^>]*>Default/s', $html, '“Add”: its width in a list.' );
		$this->settings( array( 'dm_border' => array( 'd' => array( '1', '1', '1', '1' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ) ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-dm-border-style">', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		// One name for each kind of colour in Appearance: no “Background” or “Colour” alone.
		$this->assertDoesNotMatchRegularExpression( '/<(?:label|span)>(?:Background|Colour|Колір|Фон)<\/(?:label|span)>/', $html );
	}

	public function test_dish_window_fields_as_the_cards() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// “Presets” over the presets (both card layouts and the window); the window's first card: Arrangement.
		$this->assertStringNotContainsString( '>Preset</legend>', $html );
		$this->assertStringNotContainsString( '>Preset <', $html );
		$this->assertStringContainsString( '<h3 class="cmm-label-row">Arrangement <span', $html );
		$this->assertStringNotContainsString( 'Size and background', $html );
		// The name: the card name's fields in its order, no Letter-spacing; the price the same (its font and colour too).
		$name = substr( $html, strpos( $html, 'id="cmm-dmc-name"' ), strpos( $html, 'id="cmm-dmc-price"' ) - strpos( $html, 'id="cmm-dmc-name"' ) );
		$this->assertMatchesRegularExpression( '/Font-family.*?Font-size.*?Font-weight.*?Text-transform.*?Font-style.*?Line-height.*?name="s\[dm_name_color\]"/s', $name );
		$this->assertStringNotContainsString( 'Letter-spacing', $name );
		$price = substr( $html, strpos( $html, 'id="cmm-dmc-price"' ), strpos( $html, 'cmm-dmc-ldhead' ) - strpos( $html, 'id="cmm-dmc-price"' ) );
		$this->assertMatchesRegularExpression( '/Font-family.*?Font-size.*?Font-weight.*?name="s\[dm_price_transform\]\[d\]".*?name="s\[dm_price_style\]\[d\]".*?Line-height.*?name="s\[dm_price_color\]"/s', $price );
		// “Add” in the window: its width and its own texts, the cards' greyed.
		$this->assertMatchesRegularExpression( '/name="s\[dm_btn_full\]\[d\]".*?name="s\[dm_add_text\]" value="" placeholder="Add".*?name="s\[dm_add_added_text\]" value="" placeholder="Added"/s', $html );
		$this->settings( array( 'add_text' => 'Bestill', 'dm_add_added_text' => 'I kurven' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'name="s[dm_add_text]" value="" placeholder="Bestill"', $html );
		$this->assertStringContainsString( 'name="s[dm_add_added_text]" value="I kurven" placeholder="Added"', $html );
		$s = CMM_Admin::sanitize_settings( array( 'dm_add_text' => ' <b>' . str_repeat( 'x', 50 ) . '</b> ', 'dm_price_transform' => array( 'd' => 'uppercase', 't' => 'nope', 'm' => '' ), 'dm_price_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ) ) );
		$this->assertSame( str_repeat( 'x', 40 ), $s['dm_add_text'] );
		$this->assertSame( '', $s['dm_add_added_text'] );
		$this->assertSame( array( 'd' => 'uppercase', 't' => '', 'm' => '' ), $s['dm_price_transform'] );
		$this->assertSame( array( 'd' => 'italic', 't' => '', 'm' => '' ), $s['dm_price_style'] );
		$this->assertArrayNotHasKey( 'dm_name_letter', $s );
	}

	public function test_greyed_text_values_follow_the_dish_cards() {
		// Nothing set on the cards: the window greys its layout's numbers.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#name="s\[dm_name_size\]\[d\]"[^>]*data-look="28"#', $html );
		// The cards' own size and line height reach the window and the complex menu: greyed there instead.
		$this->settings( array( 'type_name_size' => array( 'd' => '19', 't' => '', 'm' => '' ), 'type_name_line' => array( 'd' => '1.1', 't' => '', 'm' => '' ), 'type_price_size' => array( 'd' => '21', 't' => '', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'dm_name_size' => '19', 'dm_name_line' => '1.1', 'dm_price_size' => '21', 'type_fxname_size' => '19', 'type_fxname_line' => '1.1', 'type_fxprice_size' => '21' ) as $k => $v ) {
			foreach ( array( 'd', 'm' ) as $dev ) {
				$this->assertMatchesRegularExpression( '#name="s\[' . $k . '\]\[' . $dev . '\]"[^>]*data-look="' . preg_quote( $v, '#' ) . '"#', $html, $k . ' ' . $dev );
			}
		}
		// The window's presets (admin-cart.js on a change of layout): the same numbers.
		$this->assertMatchesRegularExpression( '#data-presets="[^"]*&quot;ns&quot;:\{&quot;d&quot;:&quot;19&quot;#', $html );
	}

	public function test_dish_card_style_holds_its_colours_and_shadow() {
		$this->settings( array( 'default_layout' => 'grid' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Style of the dish card: the box, then Background-color, Border-style and Border-color (greyed without a border), then the shadow, in one card.
		$box = substr( $html, strpos( $html, '<div class="cmm-card cmm-dishbox">' ) );
		$box = substr( $box, 0, strpos( $box, '<div class="cmm-card', 10 ) );
		$at  = array();
		foreach ( array( 'Style of the dish card', 'name="s[dish_border][d][0]"', 'name="s[dish_bg]"', 'name="s[dish_bg_hover]"', '<p class="cmm-field cmm-bdep is-off"><label for="cmm-dish-border-style">', '<div class="cmm-field cmm-bdep is-off">', 'name="s[dish_bcolor]"', 'name="s[dish_bcolor_hover]"', 'name="s[dish_shadow]"' ) as $part ) {
			$this->assertNotFalse( strpos( $box, $part ), $part );
			$at[] = strpos( $box, $part );
		}
		$sorted = $at;
		sort( $sorted );
		$this->assertSame( $sorted, $at, 'In this order.' );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', $box );
		$this->assertMatchesRegularExpression( '/name="s\[card_btn_full\]\[t\]"(?:(?!<\/select>).)*<option value="auto"[^>]*>Default/s', $html, '“Add”: its width in a list.' );
		// Arrangement (both views); a list: the line between the columns in the row of Columns and Gap – its switch, then
		// Border-color; greyed with fewer than 2 columns on every screen (Default: 2, a phone 1 – so on), its colour also while the line is off.
		$this->assertSame( 2, substr_count( substr( $html, strpos( $html, 'id="cmm-subpanel-dishes"' ), strpos( $html, 'id="cmm-subpanel-window"' ) - strpos( $html, 'id="cmm-subpanel-dishes"' ) ), '<h3 class="cmm-label-row">Arrangement' ) );
		$this->assertStringNotContainsString( '<h3 class="cmm-label-row">Layout', $html );
		$this->assertMatchesRegularExpression( '/name="s\[list_gap\]\[m\]"[^>]*>\s*<span class="cmm-resp__unit"[^<]*<\/span>\s*<\/div>\s*<\/div>\s*<div class="cmm-field cmm-resp cmm-resp--check cmm-divider-dep">\s*<div class="cmm-resp__head">\s*<label class="cmm-choice"><input type="checkbox" class="cmm-divider-on" name="s\[list_divider\]" value="1"\s*>/', $html, 'Default: 2 columns, the line can be switched on.' );
		$this->assertMatchesRegularExpression( '/<div class="cmm-field cmm-divider-dep cmm-divider-more is-unset">\s*<span class="cmm-color-pick/', $html, 'Its colour without a label (the switch names it).' );
		// A list as lines: the preset's line is a border, so they are on.
		$this->settings( array( 'default_layout' => 'list', 'list_style' => 'lines', 'list_divider' => 1, 'list_cols' => array( 'd' => '1', 't' => '', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-dish-border-style">', $html );
		$this->assertStringContainsString( '<div class="cmm-field cmm-divider-dep cmm-divider-more is-off">', $html, 'The line on, 1 column everywhere.' );
		$this->settings( array( 'list_cols' => array( 'd' => '1', 't' => '2', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<div class="cmm-field cmm-divider-dep cmm-divider-more">', $html, '2 columns on a tablet (and a phone): on.' );
		$this->assertStringContainsString( '<div class="cmm-field cmm-resp cmm-resp--check cmm-divider-dep">', $html );
	}
	public function test_base_size_on_each_screen() {
		$this->assertSame( array( 'd' => '16', 't' => '', 'm' => '' ), cmm_default_settings()['font_size'] );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[font_size][' . $dev . ']"', $html );
		}
		$_POST['s']           = array( 'font_size' => array( 'd' => '18', 't' => '', 'm' => '3' ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '18', 't' => '', 'm' => '12' ), $s['font_size'], 'At least 12 px; empty: as the larger screen.' );
		$this->assertSame( array( 'd' => 18, 't' => 18, 'm' => 12 ), cmm_font_sizes( $s ) );
		$this->assertStringContainsString( '--cmm-size-d:18px;--cmm-size-t:18px;--cmm-size-m:12px;', CMM_Frontend::style_vars() );
		$this->assertStringNotContainsString( '--cmm-size:', CMM_Frontend::style_vars(), 'The design\'s CSS takes the screen\'s.' );
		// Saved before as one number: it counts for every screen.
		$this->assertSame( array( 'd' => 20, 't' => 20, 'm' => 20 ), cmm_font_sizes( array( 'font_size' => 20 ) ) );
		$this->assertSame( array( 'd' => 24, 't' => 24, 'm' => 24 ), cmm_font_sizes( array( 'font_size' => '99' ) ) );
	}

	public function test_message_after_add_setting() {
		$this->assertSame( 1, cmm_default_settings()['cart_toast'] );
		$this->assertStringContainsString( 'name="s[cart_toast]" value="1"  checked=\'checked\'', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$_POST['s']           = array( 'cart_dm_button' => '1' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 0, get_option( 'cmm_settings' )['cart_toast'], 'Not ticked: off.' );
		$_POST['s'] = array( 'cart_toast' => '1' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 1, get_option( 'cmm_settings' )['cart_toast'] );
	}

	public function test_complex_menu_settings_in_the_new_look() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Preset, its box behind a switch, the content of the dishes in tabs with their fonts (Default).
		foreach ( array( 'name="s[fxcatbox_box]"', 'id="cmm-fxc-name-tab"', 'name="s[type_fxname_size][d]"', 'name="s[type_fxprice_weight][d]"', 'name="s[type_fxdesc_line][d]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$this->assertMatchesRegularExpression( '/name="s\[type_fxname_weight\]\[d\]".*?<option value=""[^>]*>Default/s', $html );
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array() )['fx_box'] );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'fx_box' => '1' ) )['fx_box'] );
		// Price and ordering: the block's alignment, the price's font, the button's text, width and look; no Price tab in the dishes'.
		foreach ( array( 'name="s[fx_place][m]"', 'name="s[fx_align][t]"', 'name="s[fx_btn_text]"', 'name="s[fx_btn_width][d]"', 'name="s[fx_btn_style]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$this->assertStringNotContainsString( 'id="cmm-fxc-price-tab"', $html );
		$this->assertMatchesRegularExpression( '/class="cmm-card cmm-fxcontent".*name="s\[type_fxprice_weight\]\[d\]".*name="s\[fx_btn_text\]"/s', $html );
		// The place, the alignment and the width on each screen: Default on a tablet / phone only as “default” / “auto”; one value from before: the computer's.
		$this->assertMatchesRegularExpression( '/name="s\[fx_align\]\[d\]"(?:(?!<\/select>).)*<option value=""[^>]*>Default(?:(?!<\/select>).)*<\/select>/s', $html );
		$this->assertMatchesRegularExpression( '/name="s\[fx_align\]\[m\]"(?:(?!<\/select>).)*<option value="default"/s', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="s\[fx_align\]\[d\]"(?:(?!<\/select>).)*<option value="default"/s', $html );
		$this->assertMatchesRegularExpression( '/name="s\[fx_pick_full\]\[t\]"(?:(?!<\/select>).)*<option value="auto"[^>]*>Default(?:(?!<\/select>).)*<option value="full"/s', $html, '“Choose”: a list, as “Add the menu”.' );
		$this->assertStringNotContainsString( 'type="checkbox" name="s[fx_pick_full]', $html );
		$out = CMM_Admin::sanitize_settings( array( 'fx_align' => 'center', 'fx_btn_text' => ' <b>Order</b> ', 'fx_btn_width' => 'full', 'fx_btn_style' => 'outline' ) );
		$this->assertSame( array( array( 'd' => 'center', 't' => '', 'm' => '' ), 'Order', array( 'd' => 'full', 't' => '', 'm' => '' ), 'outline' ), array( $out['fx_align'], $out['fx_btn_text'], $out['fx_btn_width'], $out['fx_btn_style'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_place' => array( 'd' => 'x', 't' => 'sticky', 'm' => 'x' ), 'fx_align' => array( 'd' => 'default', 't' => 'right', 'm' => 'default' ), 'fx_btn_width' => array( 'd' => 'auto', 't' => 'full', 'm' => 'auto' ) ) );
		$this->assertSame( array( 'd' => 'bottom', 't' => 'sticky', 'm' => '' ), $out['fx_place'] );
		$this->assertSame( array( 'd' => '', 't' => 'right', 'm' => 'default' ), $out['fx_align'] );
		$this->assertSame( array( 'd' => '', 't' => 'full', 'm' => 'auto' ), $out['fx_btn_width'] );
		$this->assertSame( array( 'd' => 'top', 't' => '', 'm' => '' ), CMM_Admin::sanitize_settings( array( 'fx_place' => 'top' ) )['fx_place'] );
		foreach ( array( 'id="cmm-fx-show-images"', 'name="s[fx_img_pos]"', 'name="s[fx_img][d]"', 'name="s[fx_img_radius][m]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$out = CMM_Admin::sanitize_settings( array( 'fx_img_pos' => 'right', 'fx_img' => array( 'd' => '999', 't' => 'x' ), 'fx_img_radius' => array( 'm' => '12' ), 'fx_ratio_w' => array( 'd' => '4' ), 'fx_ratio_h' => array( 'd' => '3' ) ) );
		$this->assertSame( array( 'right', '300', '', '12', '4', '3' ), array( $out['fx_img_pos'], (string) $out['fx_img']['d'], (string) $out['fx_img']['t'], (string) $out['fx_img_radius']['m'], $out['fx_ratio_w']['d'], $out['fx_ratio_h']['d'] ) );
		// Content of the dishes → Name, Text: as the dish cards' (Default: theirs).
		foreach ( array( 'name="s[fx_desc_lines]"', 'name="s[fx_icon_cards]"', 'name="s[type_fxname_color]"', 'name="s[type_fxdesc_color]"', 'name="s[type_fxdesc_size][d]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		// The description and the price: the whole set of a text, as the name (the price its colour too).
		foreach ( array( 'name="s[type_fxdesc_font]"', 'name="s[type_fxdesc_weight][d]"', 'name="s[type_fxdesc_transform][d]"', 'name="s[type_fxdesc_style][d]"', 'name="s[type_fxprice_color]"', 'name="s[type_desc_font]"', 'name="s[type_desc_style][d]"', 'name="s[dm_text_font]"', 'name="s[dm_text_weight][d]"', 'name="s[dm_text_transform][d]"', 'name="s[dm_text_style][d]"', 'name="s[tabs_line][d]"', 'name="s[chips_line][d]"', 'name="s[filt_line][d]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$r = CMM_Admin::sanitize_settings( array( 'type_fxprice_color' => '#123456', 'dm_text_font' => 'main', 'tabs_line' => array( 'd' => '5', 't' => '1.3', 'm' => 'x' ) ) );
		$this->assertSame( array( '#123456', 'main' ), array( $r['type_fxprice_color'], $r['dm_text_font'] ) );
		$this->assertSame( array( 3, 1.3, '' ), array( $r['tabs_line']['d'], $r['tabs_line']['t'], $r['tabs_line']['m'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_desc_lines' => '0', 'fx_icon_cards' => 'icon', 'type_fxname_color' => '#112233' ) );
		$this->assertSame( array( '0', 'icon', '#112233' ), array( $out['fx_desc_lines'], $out['fx_icon_cards'], $out['type_fxname_color'] ) );
		foreach ( array( 'id="cmm-fxc-button-tab"', 'class="cmm-fxpick-plus" name="s[fx_pick_plus]"', 'class="cmm-dcc-dep cmm-fxpick-text"', 'name="s[fx_pick_text]"', 'name="s[fx_pick_on_text]"', 'name="s[fx_pick_style]"', 'name="s[fx_pick_full][t]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$out = CMM_Admin::sanitize_settings( array( 'fx_pick_text' => ' <i>Pick</i> ', 'fx_pick_style' => 'primary', 'fx_pick_full' => array( 'd' => 'full', 't' => 'auto', 'm' => 'x' ) ) );
		$this->assertSame( array( 'Pick', '', 'primary', array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ), array( $out['fx_pick_text'], $out['fx_pick_on_text'], $out['fx_pick_style'], $out['fx_pick_full'] ) );
		// The switches from before: the computer's, then a tablet / phone only where it differs.
		$this->assertSame( array( 'd' => 'full', 't' => '', 'm' => 'auto' ), cmm_dev_width_values( array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		$this->assertSame( array( 'd' => '', 't' => '', 'm' => 'full' ), CMM_Admin::sanitize_settings( array( 'fx_pick_full' => array( 'd' => '0', 't' => '0', 'm' => '1' ) ) )['fx_pick_full'] );
		$this->assertSame( array( 'd' => false, 't' => true, 'm' => true ), cmm_dev_full( array( 'd' => '', 't' => 'full', 'm' => '' ) ) );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'fx_pick_style' => 'x' ) )['fx_pick_style'] );
		$this->assertSame( array( 1, 0 ), array( CMM_Admin::sanitize_settings( array( 'fx_pick_plus' => '1' ) )['fx_pick_plus'], CMM_Admin::sanitize_settings( array() )['fx_pick_plus'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_desc_lines' => '9', 'fx_icon_cards' => 'x' ) );
		$this->assertSame( array( '', '' ), array( $out['fx_desc_lines'], $out['fx_icon_cards'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_align' => 'x', 'fx_btn_width' => 'x', 'fx_btn_style' => 'x' ) );
		$none = array( 'd' => '', 't' => '', 'm' => '' );
		$this->assertSame( array( $none, '', $none, '' ), array( $out['fx_align'], $out['fx_btn_text'], $out['fx_btn_width'], $out['fx_btn_style'] ) );
	}

	public function test_complex_menu_without_presets_and_the_menus_ornament() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// No presets: its photo, name, description and price tabs always on; its block's style.
		$this->assertStringNotContainsString( 'name="s[fx_layout]"', $html );
		$this->assertStringNotContainsString( 'cmm-fx-notcat', $html );
		foreach ( array( 'img', 'title', 'desc', 'price' ) as $tab ) {
			$this->assertMatchesRegularExpression( '/id="cmm-fxm-' . $tab . '-tab"[^>]*>/', $html );
			$this->assertDoesNotMatchRegularExpression( '/id="cmm-fxm-' . $tab . '-tab"[^>]*disabled/', $html, $tab );
		}
		foreach ( array( 'fxcatimg_show', 'fxcattitle_show', 'fxcatdesc_show', 'fxcatimg_lift', 'fxcattitle_orn_len' ) as $k ) {
			$this->assertStringContainsString( 'name="s[' . $k . '][d]"', $html, $k );
		}
		foreach ( array( 'fxcatbox_box', 'fxcatbox_inner_on', 'fxcatbox_bg', 'fxcatbox_shadow', 'type_fxcat_font', 'type_fxcatdesc_font' ) as $k ) {
			$this->assertStringContainsString( 'name="s[' . $k . ']"', $html, $k );
		}
		// The ornament over the menu's name: as the categories', without their number.
		foreach ( array( 'name="s[menutitle_orn_on]"', 'name="s[menutitle_ornament]"', 'name="s[menutitle_orn_len][d]"', 'name="s[menutitle_orn_align][m]"', 'name="s[menutitle_ornament_color]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$this->assertMatchesRegularExpression( '/id="cmm-menutitle-ornament"[^>]*>\s*<option value="diamond"/', $html, 'The menu: no number.' );
		$this->assertMatchesRegularExpression( '/id="cmm-cattitle-ornament"[^>]*>\s*<option value="number"/', $html, 'The categories: their number.' );
		$this->assertMatchesRegularExpression( '/id="cmm-fxcattitle-ornament"[^>]*>\s*<option value="number"/', $html, 'The complex menu’s name: as before.' );
		$d = cmm_default_settings();
		$this->assertSame( array( '', 'N°', '' ), array( $d['menutitle_ornament'], $d['menutitle_ornament_text'], $d['menutitle_orn_on'] ) );
		$this->assertArrayNotHasKey( 'fx_layout', $d );
		$out = CMM_Admin::sanitize_settings( array( 'fx_layout' => 'card', 'menutitle_orn_on' => '1', 'menutitle_ornament' => 'line', 'menutitle_orn_len' => array( 'd' => '9999', 'm' => '40' ), 'menutitle_orn_align' => array( 'd' => 'center', 't' => 'x' ), 'fxcattitle_ornament' => 'diamond', 'fxcatbox_inner' => '12' ) );
		$this->assertSame( array( 1, 'line', 'center', '' ), array( $out['menutitle_orn_on'], $out['menutitle_ornament'], $out['menutitle_orn_align']['d'], $out['menutitle_orn_align']['t'] ) );
		$this->assertSame( '40', $out['menutitle_orn_len']['m'] );
		$this->assertSame( array( 'diamond', '12' ), array( $out['fxcattitle_ornament'], $out['fxcatbox_inner'] ) );
		$this->assertArrayNotHasKey( 'fx_layout', $out );
		$this->assertSame( 'diamond', CMM_Admin::sanitize_settings( array( 'cattitle_ornament' => 'diamond' ) )['cattitle_ornament'] );
	}

	public function test_picture_of_a_category_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'catimg_show', 'catimg_ratio_w', 'catimg_ratio_h', 'catimg_lift', 'catdesc_show' ) as $k ) {
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$this->assertStringContainsString( 'name="s[' . $k . '][' . $dev . ']"', $html, $k );
			}
		}
		// The switch in the title, the settings under it; the box behind its own switch (off: nothing set).
		$this->assertStringContainsString( '<input type="checkbox" class="cmm-ci-show" name="s[catimg_show][d]" value="1"', $html );
		$this->assertStringContainsString( '<div class="cmm-ci-more">', $html );
		$this->assertStringContainsString( '<input type="hidden" name="s[catimg_box]" value="0"><input type="checkbox" class="cmm-box-on" name="s[catimg_box]" value="1" > Style of the photo</label>', $html );
		// As the other styles: its border's style and colour greyed with no border, its shadow inside (off with it).
		$ci = substr( $html, strpos( $html, 'name="s[catimg_box]"' ) );
		$ci = substr( $ci, 0, strpos( $ci, 'id="cmm-csub-title"' ) );
		$this->assertSame( 2, substr_count( $ci, 'cmm-bdep is-off' ) );
		$this->assertLessThan( strpos( $ci, 'Border-color' ), strpos( $ci, 'Border-style' ) );
		$in = substr( $ci, strpos( $ci, '<div class="cmm-boxset__more" hidden>' ) );
		$in = substr( $in, 0, strpos( $in, '<div class="cmm-mi-shadow">' ) );
		$this->assertGreaterThan( 0, substr_count( $in, '<div' ) - substr_count( $in, '</div>' ), 'The shadow in the style (its fields still open).' );
		$this->assertStringContainsString( 'data-prefix="catimg"', $html );
		$this->assertStringContainsString( 'placeholder="13"', $html, 'The space under it as now, greyed.' );
		$this->assertStringContainsString( 'name="s[catimg_bs]"', $html );
		$this->assertStringContainsString( 'name="s[catimg_shadow]"', $html );
		$this->assertStringContainsString( 'name="s[catimg_border_color]"', $html );
		$this->assertStringNotContainsString( 'name="s[catimg_ratio][d]"', $html );

		$_POST['s']           = array(
			'catimg_show'         => array( 'd' => '0', 't' => '1', 'm' => '' ),
			'catimg_ratio_w'      => array( 'd' => '99', 't' => '3', 'm' => '' ),
			'catimg_ratio_h'      => array( 'd' => '2', 't' => '', 'm' => '' ),
			'catimg_box'          => '1',
			'catimg_radius'       => array( 'd' => array( '40', '500', '4000', 'x' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
			'catimg_radius_link'  => '',
			'catimg_border'       => array( 'd' => array( '5000', '', '', '' ) ),
			'catimg_margin'       => array( 'd' => array( '120', '', '', '' ) ),
			'catimg_border_link'  => '1',
			'catimg_bs'           => 'dashed',
			'catimg_border_color' => 'red;}',
			'catimg_shadow'       => '1',
			'catimg_shadow_blur'  => '999',
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '0', 't' => '1', 'm' => '' ), $s['catimg_show'] );
		$this->assertSame( array( 'd' => '50', 't' => '', 'm' => '' ), $s['catimg_ratio_w'], 'Both numbers or none; at most 50.' );
		$this->assertSame( array( 'd' => '2', 't' => '', 'm' => '' ), $s['catimg_ratio_h'] );
		$this->assertSame( 1, $s['catimg_box'] );
		$this->assertSame( array( 40, 500, 999, 0 ), array_map( 'intval', $s['catimg_radius']['d'] ), 'Corners at most 999px (a pill).' );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['catimg_border']['d'] ), 'A border at most 999px, the four together.' );
		$this->assertSame( 120, (int) $s['catimg_margin']['d'][0] );
		$this->assertSame( 'dashed', $s['catimg_bs'] );
		$this->assertSame( '', $s['catimg_border_color'] );
		$this->assertSame( array( 1, 100 ), array( $s['catimg_shadow'], $s['catimg_shadow_blur'] ) );
		$this->assertArrayNotHasKey( 'catimg_ratio', $s );
		$this->assertMatchesRegularExpression( '/class="cmm-box-on" name="s\[catimg_box\]" value="1"\s+checked=/', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );

		// A backup from before: the list of proportions as numbers on each screen; its box kept, its switch on (a number set).
		$_POST['s'] = array(
			'catimg_ratio'   => array( 'd' => 'auto', 't' => 'custom', 'm' => '1/1' ),
			'catimg_ratio_w' => '5',
			'catimg_ratio_h' => '2',
			'catimg_border'  => array( 'd' => array( '1', '3', '1', '1' ) ),
		);
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '', 't' => '5', 'm' => '1' ), $s['catimg_ratio_w'], 'As the picture: 16 : 9 now; own: its numbers.' );
		$this->assertSame( array( 'd' => '', 't' => '2', 'm' => '1' ), $s['catimg_ratio_h'] );
		$this->assertSame( '', $s['catimg_box'], 'Not chosen yet.' );
		$this->assertSame( array( 1, 3, 1, 1 ), array_map( 'intval', $s['catimg_border']['d'] ) );
		$this->assertTrue( cmm_box_on( $s, 'catimg' ), 'Saved before the switch: on, as a number is set.' );
		// The form: its hidden 0 when the tick is off.
		$_POST['s'] = array( 'catimg_box' => '0', 'catimg_border' => array( 'd' => array( '1', '3', '1', '1' ) ) );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertFalse( cmm_box_on( get_option( 'cmm_settings' ), 'catimg' ) );
	}	public function test_category_buttons_with_a_picture_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// As the menus' tabs: buttons or pictures; the picture of the buttons: Content of the category tabs → Photo, on each screen.
		$this->assertStringNotContainsString( 'class="cmm-cat-view" name="s[cat_view]" value="chips"', $html );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[catnav_pics][' . $dev . ']"', $html );
		}
		$this->assertStringContainsString( 'name="s[cat_chip_shape][t]"', $html );

		$save = function ( $values ) {
			$_POST                = array( 's' => $values );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		// “Buttons with a picture” from before (one number, one shape): buttons with Image on, the computer's.
		$s = $save( array( 'cat_view' => 'chips', 'cat_chip_img' => '40', 'cat_chip_shape' => 'rounded' ) );
		$this->assertSame( array( 'buttons', array( 'd' => 1, 't' => 1, 'm' => 1 ), 40, 'rounded' ), array( $s['cat_view'], $s['catnav_pics'], $s['cat_chip_img']['d'], $s['cat_chip_shape']['d'] ) );
		$s = $save( array( 'cat_view' => 'buttons', 'catnav_pics' => '1', 'cat_chip_img' => array( 'd' => '5', 't' => '99', 'm' => '' ), 'cat_chip_shape' => array( 'd' => 'star', 't' => 'rounded', 'm' => '' ) ) );
		$this->assertSame( array( array( 'd' => 20, 't' => 64, 'm' => '' ), array( 'd' => 'round', 't' => 'rounded', 'm' => '' ) ), array( $s['cat_chip_img'], $s['cat_chip_shape'] ) );
		$s = $save( array( 'cat_view' => 'buttons', 'cat_chip_img' => array( 'd' => 'x' ) ) );
		$this->assertSame( array( 32, array( 'd' => 0, 't' => 0, 'm' => 0 ) ), array( $s['cat_chip_img']['d'], $s['catnav_pics'] ) );
		// On each screen: an empty tablet / phone as the larger screen.
		$s = $save( array( 'cat_view' => 'buttons', 'catnav_pics' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['catnav_pics'] );
		// No “Copy from the menu pictures” any more: the choice stays as sent.
		$_POST                = array( 's' => array( 'cat_view' => 'chips' ), 'cats_copy' => '1' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 'buttons', get_option( 'cmm_settings' )['cat_view'] );
	}

	public function test_sheet_parts_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 's[catimg_lift][d]', 's[cattitle_ornament]', 's[cattitle_ornament_text]', 's[catbox_inner]', 's[catbox_inner_width]', 's[list_divider]', 's[add_view]', 's[add_text]', 's[add_added_text]', 's[type_cat_style][d]', 's[type_catdesc_style][m]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $html, $name );
		}
		$_POST                = array(
			's' => array(
				'catimg_lift'        => array( 'd' => '5000', 't' => 'x', 'm' => '40' ),
				'cattitle_ornament'  => 'stars',
				'catbox_inner'       => '-5',
				'catbox_inner_width' => '50',
				'list_divider'       => '1',
				'add_view'           => 'link',
				'add_text'           => '<b>Bestill</b>',
				'list_leader_width'  => '9',
				'list_leader_style'  => 'wavy',
				'list_leader_color'  => '#c8b8a2',
				'type_cat_style'     => array( 'd' => 'italic', 't' => 'oblique', 'm' => '' ),
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '999', 't' => '', 'm' => '40' ), $s['catimg_lift'] );
		$this->assertSame( array( '', '', 10, 1, 'link', 'Bestill' ), array( $s['cattitle_ornament'], $s['catbox_inner'], $s['catbox_inner_width'], $s['list_divider'], $s['add_view'], $s['add_text'] ) );
		$this->assertSame( '', $s['catbox_inner_on'], 'Not posted (a backup from before): on while a distance is set.' );
		// The inner line: its own switch (a hidden 0 first), its fields hidden while off.
		$this->assertMatchesRegularExpression( '#<div class="cmm-cb-inner">\s*<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s\[catbox_inner_on\]" value="0"><input type="checkbox" class="cmm-cbi-on" name="s\[catbox_inner_on\]" value="1" > Inner line</label>#', $html );
		$this->assertStringContainsString( '<div class="cmm-cbi__more cmm-sizegrid cmm-sizegrid--4" hidden>', $html );
		$this->assertStringContainsString( 'name="s[catbox_bs]"', $html );
		$this->assertSame( array( 'd' => 'italic', 't' => '', 'm' => '' ), $s['type_cat_style'] );
		$this->assertSame( '', $s['cattitle_orn_on'], 'Not posted (a backup from before): on while a kind is chosen.' );
		// The ornament: its own switch (a hidden 0 first), its fields hidden while off; the kind kept.
		$this->assertMatchesRegularExpression( '#<div class="cmm-ct-orn">\s*<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s\[cattitle_orn_on\]" value="0"><input type="checkbox" class="cmm-orn-on" name="s\[cattitle_orn_on\]" value="1" > Ornament</label>#', $html );
		$this->assertStringContainsString( '<div class="cmm-orn__more" hidden>', $html );
		$this->assertStringNotContainsString( '<option value="" ', substr( $html, strpos( $html, 'id="cmm-cattitle-ornament"' ), 300 ), 'No “Nothing”: the switch is.' );
		$this->settings( array( 'cattitle_ornament' => 'diamond' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#name="s\[cattitle_orn_on\]" value="1"  checked=\'checked\'> Ornament#', $html );
		$this->settings( array( 'cattitle_orn_on' => 0 ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<div class="cmm-orn__more" hidden>', $html );
		$this->assertStringContainsString( '<option value="diamond"  selected=\'selected\'>', $html );
		$_POST['s'] = array( 'cattitle_orn_on' => '0', 'cattitle_ornament' => 'diamond' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$o = get_option( 'cmm_settings' );
		$this->assertSame( array( 0, 'diamond' ), array( $o['cattitle_orn_on'], $o['cattitle_ornament'] ) );
		// Its own picture, the lines, the diamond, the number on each screen; the fields of another kind hidden.
		foreach ( array( 'cattitle_orn_pos', 'cattitle_orn_align][t', 'cattitle_orn_len][d', 'cattitle_orn_thick][t', 'cattitle_orn_opacity][m', 'cattitle_orn_size][d', 'cattitle_orn_fsize][d', 'cattitle_orn_h][d', 'cattitle_orn_style', 'cattitle_orn_img', 'menutitle_orn_len][d' ) as $name ) {
			$this->assertStringContainsString( 'name="s[' . $name . ']"', $html, $name );
		}
		$this->assertStringContainsString( '<option value="image" >Own picture between lines</option>', $html );
		$this->assertStringContainsString( '<div class="cmm-orn-for" data-orn="image" hidden>', $html );
		$this->assertStringContainsString( '<div class="cmm-orn-for" data-orn="number diamond">', $html, 'A diamond: its size.' );
		$this->assertStringContainsString( '<div class="cmm-orn-for" data-orn="number" hidden>', $html );
		$_POST['s'] = array(
			'cattitle_ornament'    => 'image',
			'cattitle_orn_img'     => '77',
			'cattitle_orn_style'   => 'wavy',
			'cattitle_orn_len'     => array( 'd' => '9999', 't' => 'x', 'm' => '0' ),
			'cattitle_orn_thick'   => array( 'd' => '0' ),
			'cattitle_orn_opacity' => array( 'd' => '150' ),
		);
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$o = get_option( 'cmm_settings' );
		$this->assertSame( array( 'image', 77, '' ), array( $o['cattitle_ornament'], $o['cattitle_orn_img'], $o['cattitle_orn_style'] ) );
		$this->assertSame( array( 'd' => '600', 't' => '', 'm' => '0' ), $o['cattitle_orn_len'], '0: no lines.' );
		$this->assertSame( array( '1', '100' ), array( $o['cattitle_orn_thick']['d'], $o['cattitle_orn_opacity']['d'] ) );
		$this->assertSame( array( 'd' => '', 't' => '', 'm' => '' ), $o['cattitle_orn_h'] );
		$this->assertSame( array( '4', '', '#c8b8a2' ), array( $s['list_leader_width'], $s['list_leader_style'], $s['list_leader_color'] ) );
	}

	public function test_block_of_a_category_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Its own card under the sub-panels (no Block tab): Style of a category, its switch by the title, as the other styles.
		$this->assertStringNotContainsString( 'cmm-csub-box', $html );
		$this->assertStringNotContainsString( 'Block of a category', $html );
		$cats = substr( $html, strpos( $html, 'id="cmm-subpanel-cats"' ) );
		$box  = substr( $cats, strpos( $cats, '<div class="cmm-card cmm-catbox">' ) );
		$box  = substr( $box, 0, strpos( $box, 'id="cmm-subpanel-filters"' ) );
		$this->assertGreaterThan( strpos( $cats, 'id="cmm-csub-desc"' ), strpos( $cats, '<div class="cmm-card cmm-catbox">' ) );
		// As the dish cards' and the complex menu's: the photo, name and description in tabs inside one card, Content of a category.
		$this->assertMatchesRegularExpression( '#^id="cmm-subpanel-cats"[^>]*>\s*<div class="cmm-card cmm-catcontent">\s*<h3 class="cmm-label-row">Content of a category <span class="cmm-tip"#', $cats );
		$content = substr( $cats, 0, strpos( $cats, '<div class="cmm-card cmm-catbox">' ) );
		foreach ( array( 'img', 'title', 'desc' ) as $k ) {
			$this->assertStringContainsString( '<div id="cmm-csub-' . $k . '" role="tabpanel"', $content );
		}
		$this->assertSame( 0, substr_count( $content, '<div' ) - substr_count( $content, '</div>' ), 'The content card closed before the style.' );
		$this->assertMatchesRegularExpression( '#^<div class="cmm-card cmm-catbox">\s*<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s\[catbox_box\]" value="0"><input type="checkbox" class="cmm-box-on" name="s\[catbox_box\]" value="1" > Style of a category</label>#', $box );
		$this->assertStringContainsString( '<div class="cmm-boxset__more" hidden>', $box, 'Not chosen and nothing set: off.' );
		$at = array();
		foreach ( array( 'Background-color', 'Border-style', 'Border-color', 'Inner line', 'name="s[catbox_shadow]"' ) as $part ) {
			$at[] = strpos( $box, $part );
		}
		$this->assertSame( $at, array_values( array_filter( $at ) ) );
		$sorted = $at;
		sort( $sorted );
		$this->assertSame( $sorted, $at, 'Background-color, Border-style, Border-color, the inner line, the shadow.' );
		$this->assertSame( 2, substr_count( $box, 'cmm-bdep is-off' ), 'No border: its style and colour greyed.' );
		foreach ( array( 's[catbox_margin][d][0]', 's[catbox_padding][m][0]', 's[catbox_bg]', 's[catbox_border_color]', 's[catbox_shadow]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $box, $name );
		}
		$this->assertStringContainsString( 'data-prefix="catbox"', $box );
		$_POST                = array(
			's' => array(
				'catbox_padding'      => array( 'd' => array( '5000', '', '', '' ) ),
				'catbox_padding_link' => '1',
				'catbox_bg'           => '#fafafa',
				'catbox_border_color' => 'red;}',
				'catbox_shadow'       => '1',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['catbox_padding']['d'] ) );
		$this->assertSame( array( '#fafafa', '', 1 ), array( $s['catbox_bg'], $s['catbox_border_color'], $s['catbox_shadow'] ) );
		$this->assertSame( 0, $s['catbox_box'], 'The switch: its hidden 0 unless ticked.' );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'catbox_box' => '1' ) )['catbox_box'] );
		$this->assertStringContainsString( '<div class="cmm-boxset__more" hidden>', substr( $this->out( array( 'CMM_Admin', 'page_settings' ) ), strpos( $this->out( array( 'CMM_Admin', 'page_settings' ) ), 'name="s[catbox_box]"' ) ), 'Saved off: off.' );
	}

	public function test_place_of_the_dots_and_unsaved_changes() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'name="s[list_leader_pos]"', $html );
		// The settings form asks before leaving with changes (admin-common.js).
		$this->assertMatchesRegularExpression( '/<form [^>]*class="cmm-form" id="cmm-settings-form" data-cmm-unsaved>/', $html );
		// “Save settings”: once, under the sections on the left, for that form.
		$this->assertSame( 1, substr_count( $html, '>Save settings</button>' ) );
		$this->assertMatchesRegularExpression( '#</nav>\s*<div class="cmm-savebar"><button type="submit" form="cmm-settings-form"#', $html );
		foreach ( array( 'top' => 'top', 'middle' => 'middle', 'left' => '' ) as $in => $want ) {
			$_POST                = array( 's' => array( 'list_leader_pos' => $in ) );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			$this->assertSame( $want, get_option( 'cmm_settings' )['list_leader_pos'] );
		}
	}

	public function test_the_preset_type_of_the_grid_cards() {
		// A grid: the name, price and text show the Classic preset's numbers greyed, the lists' empty choice is Default.
		$this->settings( array( 'default_layout' => 'grid' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/name="s\[type_name_size\]\[d\]"[^>]*data-look="18"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[type_price_size\]\[m\]"[^>]*data-look="15"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[type_desc_line\]\[d\]"[^>]*data-look="1.5"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[type_name_weight\]\[d\]".*?<option value=""[^>]*>Default</s', $html );
		// A list: its style's (Restaurant menu: the name 17); its layout's choices Default.
		$this->settings( array( 'default_layout' => 'list', 'list_style' => 'menu' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/name="s\[type_name_size\]\[d\]"[^>]*data-look="17"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[list_price\]">\s*<option value=""\s+selected=.selected.>Default/', $html );
		$this->assertStringContainsString( 'cmm-list-presets', $html );
		$this->settings( array( 'default_layout' => 'grid' ) );
		$this->assertSame( array( 18, 17, 16 ), array_values( cmm_dish_type_preset( cmm_settings() )['name']['size'] ) );
		$this->assertStringContainsString( '.cmm--grid .cmm-dish__name { font-size: 18px; font-weight: 600; line-height: 1.3; }', (string) file_get_contents( CMM_DIR . 'assets/designs/classic.css' ), 'The same numbers in the design.' );
	}

	public function test_columns_choices_on_each_screen() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// One column / Auto can be chosen on a tablet and a phone too (empty there: as the larger screen).
		$this->assertMatchesRegularExpression( '/name="s\[list_cols\]\[t\]".*?<option value="1"/s', $html );
		$this->assertMatchesRegularExpression( '/name="s\[grid_cols\]\[m\]".*?<option value="auto"/s', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="s\[grid_cols\]\[d\]"[^>]*>(?:(?!<\/select>).)*<option value="auto"/s', $html, 'The computer: Default, no Auto.' );
		$_POST                = array( 's' => array( 'grid_cols' => array( 'd' => 'auto', 't' => 'auto', 'm' => 'x' ), 'list_cols' => array( 'd' => '2', 't' => '1', 'm' => '' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( '', 'auto', '' ), array_values( $s['grid_cols'] ) );
		$this->assertSame( array( '2', '1', '' ), array_values( $s['list_cols'] ) );
	}

	public function test_colour_of_the_prices_settings() {
		$this->assertStringContainsString( 'name="s[type_price_color]"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		foreach ( array( '#b5651d' => '#b5651d', 'red;}' => '' ) as $in => $want ) {
			$_POST                = array( 's' => array( 'type_price_color' => $in ) );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			$this->assertSame( $want, get_option( 'cmm_settings' )['type_price_color'] );
		}
	}

	public function test_the_cart_under_appearance() {
		$html  = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$panel = function ( $id ) use ( $html ) {
			$p = substr( $html, strpos( $html, 'id="cmm-tab-' . $id . '"' ) );
			return substr( $p, 0, strpos( $p, '</section>' ) );
		};
		// Connecting to the website (before Ordering on the website): only the connection, in tabs: the order form
		// (how to connect WPForms), the cart icon (its shortcodes, how to put it into the menu of the website).
		$order = $panel( 'ordering' );
		$this->assertStringContainsString( 'id="cmm-tab-ordering-title" tabindex="-1">Connecting to the website</h2>', $order );
		$this->assertMatchesRegularExpression( '/<div class="cmm-subtabs" role="tablist"[^>]*data-remember="ordering">\s*<button[^>]+id="cmm-osub-form"[^>]*>Order form<\/button>\s*<button[^>]+id="cmm-osub-icon"[^>]*>Cart icon<\/button>/', $order );
		$oform = substr( $order, strpos( $order, 'id="cmm-osubpanel-form"' ) );
		$oicon = substr( $oform, strpos( $oform, 'id="cmm-osubpanel-icon"' ) );
		$oform = substr( $oform, 0, strpos( $oform, 'id="cmm-osubpanel-icon"' ) );
		$this->assertStringContainsString( 'cmm-card cmm-orderset', $oform );
		$this->assertStringContainsString( 'How to connect WPForms', $oform );
		$this->assertStringStartsWith( 'id="cmm-osubpanel-icon" role="tabpanel" aria-labelledby="cmm-osub-icon" data-sub="icon" hidden>', $oicon );
		$this->assertMatchesRegularExpression( '/<h3>Cart icon<\/h3>\s*<div class="cmm-howto-ways">\s*<aside class="cmm-howto" aria-labelledby="cmm-howto-icon-menu">.*Way 1\. A menu item of the website.*Step 1\. Copy the shortcode.*data-copy="\[cmm_cart_icon\]".*Step 2\. Open the settings of the website menu.*Step 4\. Save the menu.*<aside class="cmm-howto" aria-labelledby="cmm-howto-icon-head">.*Way 2\. The header builder of the theme.*Step 1\. Copy the shortcode.*Step 2\. Open the header builder of the theme.*Step 3\. Add an element.*Step 4\. Save the header/s', $oicon );
		foreach ( array( 's[cart_click]', 's[cart_page_id]', 's[cart_float]', 's[cart_icon_view]', 's[cartv_side]', 's[cart_show_note]' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $order, $gone );
		}
		// Appearance → Cart, in tabs: the cart (the buttons, its content), the look (first Presets: how it opens, its page); then, last, Cart icon.
		$design = $panel( 'design' );
		$this->assertMatchesRegularExpression( '/data-sub="fixed"[^>]*>Complex menu<\/button>\s*<button[^>]+id="cmm-sub-cart"[^>]+data-sub="cart"[^>]*>Cart<\/button>\s*<button[^>]+id="cmm-sub-carticon"[^>]+data-sub="carticon"[^>]*>Cart icon<\/button>\s*<\/div>/', $design );
		$cart = substr( $design, strpos( $design, 'id="cmm-subpanel-cart"' ) );
		$icon = substr( $cart, strpos( $cart, 'id="cmm-subpanel-carticon"' ) );
		$cart = substr( $cart, 0, strpos( $cart, 'id="cmm-subpanel-carticon"' ) );
		// No inner tabs any more (before 2026-12-13 Cart and Look of the cart): one page.
		$this->assertStringNotContainsString( 'data-remember="cart"', $cart );
		$this->assertStringNotContainsString( 'cmm-subpanel-cartbase', $html );
		$this->assertStringNotContainsString( 'cmm-subpanel-cartlook', $html );
		foreach ( array( 's[cart_click]', 's[cart_float]', 's[cart_toast]', 's[cart_show_note]', 's[cartv_side]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $cart, $name );
		}
		// Cart icon: no title, no hint under the picture; the picture's tile: “Replace the icon” (empty and with a picture).
		$this->assertStringNotContainsString( 'How the icon looks', $icon );
		$this->assertStringNotContainsString( 'A square PNG', $icon );
		// Style of the cart icon: the preview, then tabs Icon (the picture and its size), Text (the text, the font fields, Color), Number and sum.
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-cartset">\s*<h3>Style of the cart icon<\/h3>\s*<div class="cmm-subtabs" role="tablist"[^>]*data-remember="cmm-cis">.*?>Icon<\/button>.*?>Text<\/button>.*?>Number and sum<\/button>/s', $icon );
		$cis = function ( $key ) use ( $icon ) {
			$p = substr( $icon, strpos( $icon, 'id="cmm-cis-' . $key . '"' ) );
			$n = strpos( $p, 'role="tabpanel"', 10 );
			return false === $n ? $p : substr( $p, 0, $n );
		};
		$this->assertMatchesRegularExpression( '/name="s\[cart_icon_img\]".*name="s\[cart_icon_size\]\[d\]"/s', $cis( 'icon' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cart_icon_text\]".*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_carticon_font\]".*name="s\[type_carticon_line\]\[d\]".*>Color<.*name="s\[type_carticon_color\]"/s', $cis( 'text' ) );
		$this->assertStringContainsString( 'name="s[cart_icon_show][d]"', $cis( 'info' ) );
		$this->assertStringNotContainsString( 'name="s[cart_icon_show][d]"', $cis( 'text' ) );
		$this->assertStringNotContainsString( 'cmm-cartset__preview', $icon, 'No second picture: the Presets show it.' );
		// What it shows: a Presets card first (as the cart's), three tiles on each screen (tablet / phone: a hidden empty choice, as the larger screen).
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-iconpreset">\s*<h3 class="cmm-label-row">Presets <span class="cmm-tip".*?<span class="cmm-card__states">.*?<\/h3>.*<div class="cmm-card cmm-cartset">/s', $icon );
		$this->assertSame( 3, substr_count( $icon, 'class="cmm-tilepick__list cmm-dev-input cmm-iconviews"' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cart_icon_view\]\[d\]" value="icon"[^>]*checked=\'checked\'>\s*<span class="cmm-icondemo".*?>Icon<\/span>.*?value="text".*?>Text<\/span>.*?value="both".*?>Icon and text<\/span>/s', $icon );
		$this->assertMatchesRegularExpression( '/<input type="radio" class="cmm-icon-view" name="s\[cart_icon_view\]\[m\]" value="" hidden\s+checked=\'checked\'>/', $icon );
		$this->assertStringNotContainsString( 'What to show', $icon );
		$this->assertMatchesRegularExpression( '/class="cmm-tile__btn" data-pick="choose" aria-label="Replace the icon" data-label="Replace the icon">.*<span class="cmm-tile__label">Replace the icon<\/span>.*<span class="cmm-tile__change" aria-hidden="true">Replace the icon<\/span>/s', $icon );
		$this->assertStringContainsString( '<span class="cmm-tile__label">Add photo</span>', $html, 'The other picture tiles as before.' );
		foreach ( array( 's[cart_icon_view][d]', 's[cart_icon_text]', 's[type_carticon_font]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $icon, $name );
			$this->assertStringNotContainsString( 'name="' . $name . '"', $cart, $name );
		}
		$this->assertStringContainsString( 'class="cmm-cart-pagefield"', $cart, 'The page of the cart with its choice.' );
		// Presets (how the cart opens, its page; as Dish window → Presets): the first card of Look of the cart, not under Cart.
		$look = $cart;
		// Behaviour (the cart buttons, before 2026-12-13 a card under Cart): the first card, the hint in its tip; then Presets.
		$this->assertMatchesRegularExpression( '/id="cmm-subpanel-cart"[^>]*>\s*<div class="cmm-card">\s*<h3 class="cmm-label-row">Behaviour <span class="cmm-tip"[^>]*data-tip="Besides the cart icon in the menu of the website.">.*?<\/h3>\s*<label class="cmm-choice"><input type="checkbox" name="s\[cart_float\]".*?<label class="cmm-choice"><input type="checkbox" name="s\[cart_toast\]".*?<\/label>\s*<\/div>\s*<div class="cmm-card cmm-cartpreset">\s*<h3 class="cmm-label-row">Presets <span/s', $look );
		$this->assertStringNotContainsString( 'Cart buttons', $cart );
		$this->assertStringNotContainsString( '<p class="cmm-hint">Besides the cart icon', $cart );
		$this->assertStringNotContainsString( 'cmm-sc-jump', $cart, 'No link to the shortcodes here.' );
		$pre = substr( $look, 0, strpos( $look, '>Arrangement <span' ) );
		$this->assertMatchesRegularExpression( '/class="cmm-field cmm-tilepick cmm-gridstyles">.*value="panel"\s+checked=\'checked\'>\s*<span class="cmm-dmdemo cmm-dmdemo--cart-panel".*>Side panel<.*value="modal" >\s*<span class="cmm-dmdemo cmm-dmdemo--cart-modal".*>Window<.*value="page" >\s*<span class="cmm-dmdemo cmm-dmdemo--cart-page".*>Page<.*class="cmm-cart-pagefield" hidden>/s', $pre );
		$this->assertSame( 3, substr_count( $pre, 'type="radio" class="cmm-cart-click" name="s[cart_click]"' ) );
		$this->assertStringNotContainsString( '<h3>Behaviour</h3>', $look );
		$this->assertStringContainsString( 'class="cmm-cart-pagefield"', $look );
		$this->assertStringNotContainsString( 'How the cart opens', $html );
		// Arrangement (width, side of the panel, backdrop; the close button), under Presets, as Dish window → Arrangement.
		$arr = substr( $look, strpos( $look, '>Arrangement <span' ) );
		$arr = substr( $arr, 0, strpos( $arr, '>Look of the cart <span' ) );
		$this->assertLessThan( strpos( $look, '>Arrangement <span' ), strpos( $look, '>Presets <span' ), 'Presets first.' );
		$this->assertNotFalse( strpos( $look, '>Arrangement <span' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cartv_width\]\[d\]".*name="s\[cartv_side\]".*<label>Backdrop<\/label>.*name="s\[cartv_overlay\]"/s', $arr );
		// The close button, the buttons − + and the colour of the lines: as Basics (no settings).
		foreach ( array( 'cartv_close_size', 'cartv_close_bg', 'cartv_close_color', 'cartv_step_bg', 'cartv_step_color', 'cartv_step_bg_hover', 'cartv_step_radius', 'cartv_line_color' ) as $gone ) {
			$this->assertStringNotContainsString( 's[' . $gone . ']', $html, $gone );
		}
		$this->assertSame( 1, substr_count( $html, 'name="s[cartv_side]"' ) );
		$this->assertSame( 1, substr_count( $html, 'name="s[cartv_overlay]"' ) );
		// Look of the cart: one card in tabs (Window, Title, Photo of the dish, Name of the dish, Price of the dish, Total and bottom), each with its fields.
		$vis = substr( $look, strpos( $look, '>Look of the cart <span' ) );
		$this->assertMatchesRegularExpression( '/data-remember="cmm-cartv">.*>Window<\/button>.*>Title<\/button>.*>Photo of the dish<\/button>.*>Total and bottom<\/button>/s', $vis );
		$this->assertSame( 6, substr_count( $vis, 'role="tabpanel" id="cmm-cartv-' ) );
		$tabp = function ( $key ) use ( $vis ) {
			$p = substr( $vis, strpos( $vis, 'id="cmm-cartv-' . $key . '"' ) );
			$n = strpos( $p, 'role="tabpanel"', 10 );
			return false === $n ? $p : substr( $p, 0, $n );
		};
		$this->assertStringContainsString( 'name="s[cartv_bg]"', $tabp( 'window' ) );
		$this->assertStringContainsString( 'name="s[cartv_title_align]"', $tabp( 'title' ) );
		// Title: as Dish window → Name (one grid: the font fields, Color), with the background of the top.
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_carttitle_font\]".*name="s\[type_carttitle_size\]\[d\]".*name="s\[type_carttitle_weight\]\[d\]".*name="s\[type_carttitle_transform\]\[d\]".*name="s\[type_carttitle_style\]\[d\]".*name="s\[type_carttitle_line\]\[d\]".*>Color<.*name="s\[cartv_title_color\]".*>Background-color<.*name="s\[cartv_head_bg\]".*name="s\[cartv_title_align\]"/s', $tabp( 'title' ) );
		$this->assertSame( 1, substr_count( $tabp( 'title' ), 'class="cmm-sizegrid' ) );
		// Total and bottom: so too (Color, the background of the bottom), then the line over the total, a checkbox (off: “none” by the hidden field).
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_carttotal_font\]".*name="s\[type_carttotal_line\]\[d\]".*>Color<.*name="s\[cartv_total_color\]".*>Background-color<.*name="s\[cartv_foot_bg\]".*<\/div>\s*<div class="cmm-cartv-line">\s*<label class="cmm-choice"><input type="hidden" name="s\[cartv_total_line\]" value="none"><input type="checkbox" class="cmm-cartv-line-on" name="s\[cartv_total_line\]" value=""\s+checked=\'checked\'> Line over the total<\/label>\s*<div class="cmm-cartv-line__more">.*>Border-style<.*name="s\[cartv_tline_style\]".*>Border-width<.*name="s\[cartv_tline_width\]".*>Border-color<.*name="s\[cartv_tline_color\]"/s', $tabp( 'total' ) );
		$this->assertSame( 2, substr_count( $tabp( 'total' ), 'class="cmm-sizegrid' ), 'The fonts; the line over the total.' );
		// The line between the dishes: its width and colour after its style.
		$this->assertMatchesRegularExpression( '/name="s\[cartv_line_style\]">.*<\/select>\s*<\/p>\s*<p class="cmm-field"><label for="cmm-cartv-dline-width">Border-width<\/label>.*>Border-color<.*name="s\[cartv_dline_color\]"/s', $tabp( 'window' ) );
		// The name and the price of a dish: each its own tab (after Photo of the dish), the font fields and Color.
		$this->assertMatchesRegularExpression( '/>Photo of the dish<\/button>\s*<button[^>]+>Name of the dish<\/button>\s*<button[^>]+>Price of the dish<\/button>\s*<button[^>]+>Total and bottom<\/button>/', $vis );
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_cartname_font\]".*name="s\[type_cartname_line\]\[d\]".*>Color<.*name="s\[cartv_name_color\]"/s', $tabp( 'name' ) );
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_cartprice_font\]".*name="s\[type_cartprice_line\]\[d\]".*>Color<.*name="s\[cartv_price_color\]"/s', $tabp( 'price' ) );
		$this->assertSame( 1, substr_count( $tabp( 'name' ), 'class="cmm-sizegrid' ) );
		$this->assertSame( 1, substr_count( $tabp( 'price' ), 'class="cmm-sizegrid' ) );
		$this->assertStringNotContainsString( 'type_cartname', $tabp( 'photo' ) );
		$this->assertStringNotContainsString( 'cartv_price_color', $tabp( 'photo' ) );
		// Photo of the dish: as Dish window → Photo, “Show the photo” on each screen, then its size and corners on each screen.
		$this->assertMatchesRegularExpression( '/class="cmm-dmc-head">.*<label class="cmm-choice cmm-dev-input cmm-cart-img-on" data-dev="d">.*name="s\[cart_show_img\]\[d\]" value="1".*data-dev="t" hidden>.*data-dev="m" hidden>.*class="cmm-card__states">.*<div class="cmm-cart-photo-more">\s*<div class="cmm-sizegrid cmm-sizegrid--4">.*>Picture size<.*name="s\[cartv_img_size\]\[d\]".*>Border-radius<.*name="s\[cartv_img_radius\]\[d\]"/s', $tabp( 'photo' ) );
		$this->assertStringNotContainsString( 'name="s[cart_show_img]" ', $html, 'Not among the parts of Content of the cart.' );
		// The line between the dishes: in Window after Box-shadow, a switch as the shadow's (off: “none” by the hidden field).
		$this->assertStringNotContainsString( 'cartv_line_style', $tabp( 'photo' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cartv_shadow\]".*<input type="hidden" name="s\[cartv_line_style\]" value="none">\s*<label class="cmm-choice"><input type="checkbox" class="cmm-cartv-line-on"\s+checked=\'checked\'> Line between the dishes<\/label>\s*<div class="cmm-cartv-line__more">.*<label for="cmm-cartv-line-style">Border-style<\/label>\s*<select id="cmm-cartv-line-style" name="s\[cartv_line_style\]">/s', $tabp( 'window' ) );
		$this->assertStringNotContainsString( '<option value="none"', substr( $tabp( 'window' ), strpos( $tabp( 'window' ), 'id="cmm-cartv-line-style"' ) ) );
		$this->assertStringNotContainsString( '<select id="cmm-cartv-total-line"', $html );
		$this->assertStringContainsString( 'name="s[cartv_line_style]"', $tabp( 'window' ) );
		$this->assertStringContainsString( 'name="s[cartv_total_line]"', $tabp( 'total' ) );
		$this->assertSame( 5, preg_match_all( '/class="cmm-card[ "]/', $look ), 'Behaviour, Presets, Arrangement, Content of the cart, Look of the cart.' );
		// Content of the cart: after Arrangement, its checkboxes only (no hints of the texts, no “Show in the cart”).
		$this->assertMatchesRegularExpression( '/>Arrangement <span.*<h3>Content of the cart<\/h3>\s*<label class="cmm-choice"><input type="checkbox" name="s\[cart_show_menu\]".*name="s\[cart_show_note\]".*name="s\[cart_show_persons\]".*>Look of the cart <span/s', $look );
		$this->assertStringNotContainsString( 'The name of the cart and all its texts', $html );
		$this->assertStringNotContainsString( 'Show in the cart', $html );
		$this->assertSame( 1, substr_count( $html, 'name="s[cart_dm_button]"' ), 'The “Cart” button by “Add”: only under Dish window.' );
		$this->assertStringNotContainsString( 's[cart_dm_button]', $cart );
		$this->assertStringContainsString( '<h3>Content of the cart</h3>', $cart );
		$this->assertStringNotContainsString( 's[order_form_id]', $cart );
	}

	public function test_look_of_the_cart_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$look = substr( $html, strpos( $html, 'id="cmm-subpanel-cart"' ) );
		foreach ( array( 's[cartv_side]', 's[cartv_width][m]', 's[cartv_bg]', 's[cartv_overlay]', 's[cartv_padding][d][0]', 's[cartv_radius][t][0]', 's[cartv_shadow]', 's[cartv_border_style]', 's[cartv_border_color]', 's[cartv_title_align]', 's[cartv_line_style]', 's[cartv_img_size][t]', 's[cartv_img_radius][m]', 's[cart_show_img][d]', 's[cartv_total_line]', 's[cartv_foot_bg]', 's[type_carttitle_size][d]', 's[type_cartname_weight][d]', 's[type_cartprice_size][m]', 's[type_carttotal_size][d]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $look, $name );
		}
		$this->assertStringContainsString( 'data-prefix="cartv"', $look );
		$_POST                = array(
			's' => array(
				'cartv_side'         => 'left',
				'cartv_width'        => array( 'd' => '5000', 't' => '', 'm' => '10' ),
				'cartv_bg'           => '#fffaf2',
				'cartv_overlay'      => 'red;}',
				'cartv_img_size'     => array( 'd' => '500', 't' => 'abc', 'm' => '10' ),
				'cart_show_img'      => array( 'd' => '1', 't' => '0', 'm' => '' ),
				'cartv_line_style'   => 'groove',
				'cartv_total_line'   => 'none',
				'cartv_title_align'  => 'center',
				'cartv_radius'       => array( 'd' => array( '5000', '', '', '' ) ),
				'cartv_radius_link'  => '1',
				'cartv_shadow'       => '1',
				'cartv_shadow_blur'  => '500',
				'cartv_border_style' => 'dotted',
				'cartv_name_color'   => '#123456',
				'cartv_dline_width'  => '50',
				'cartv_dline_color'  => '#00ff00',
				'cartv_tline_style'  => 'double',
				'cartv_tline_width'  => '3',
				'cartv_tline_color'  => 'bad',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( 'dotted', $s['cartv_border_style'] );
		$this->assertSame( '#123456', cmm_cartv_css( $s )[0]['--cmm-cv-nc'] );
		$this->assertSame( array( '20', '#00ff00', 'double', '3', '' ), array( $s['cartv_dline_width'], $s['cartv_dline_color'], $s['cartv_tline_style'], $s['cartv_tline_width'], $s['cartv_tline_color'] ) );
		$css = cmm_cartv_css( $s )[0];
		$this->assertSame( array( '20px', '#00ff00', 'double', '3px' ), array( $css['--cmm-cv-dlw'], $css['--cmm-cv-dlc'], $css['--cmm-cv-tls'], $css['--cmm-cv-tlw'] ) );
		$this->assertArrayNotHasKey( '--cmm-cv-tlc', $css );
		$this->assertSame( 'dotted', cmm_cartv_css( $s )[0]['--cmm-cv-bs'] );
		$this->assertSame( array( 'left', '1600', '', '260' ), array( $s['cartv_side'], $s['cartv_width']['d'], $s['cartv_width']['t'], $s['cartv_width']['m'] ) );
		$this->assertSame( array( 'd' => '200', 't' => '', 'm' => '32' ), $s['cartv_img_size'] );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['cart_show_img'] );
		$this->assertSame( array( '#fffaf2', '', '', 'none', 'center' ), array( $s['cartv_bg'], $s['cartv_overlay'], $s['cartv_line_style'], $s['cartv_total_line'], $s['cartv_title_align'] ) );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['cartv_radius']['d'] ) );
		$this->assertSame( array( 1, 100 ), array( $s['cartv_shadow'], $s['cartv_shadow_blur'] ) );
	}

	public function test_label_of_the_pictures_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// For the menu pictures and, with their own names, the category pictures.
		foreach ( array( 'menus', 'cats' ) as $p ) {
			foreach ( array( '_name_font]', '_name_size][m]', '_name_weight][d]', '_name_transform][t]', '_name_letter][d]', '_name_line][d]', '_name_bg]', '_name_bg_hover]', '_name_bg_active]', '_count_size][d]', '_count_color]' ) as $k ) {
				if ( in_array( $k, array( '_name_letter][d]', '_name_bg]', '_name_bg_hover]', '_name_bg_active]' ), true ) ) {
					$this->assertStringNotContainsString( 'name="s[' . $p . $k . '"', $html, $p . $k . ': the pictures have no letter-spacing, the name no box of its own.' );
					continue;
				}
				$this->assertStringContainsString( 'name="s[' . $p . $k . '"', $html, $p . $k );
			}
		}
		$_POST                = array(
			's' => array(
				'cats_name_size'      => array( 'd' => '200', 't' => '', 'm' => '12' ),
				'cats_name_weight'    => array( 'd' => 'bold', 't' => '600', 'm' => '' ),
				'cats_name_letter'    => array( 'd' => '1.234', 't' => '', 'm' => '' ),
				'cats_name_font'      => 'heading',
				'cats_name_bg'        => 'red;}',
				'menus_count_color'   => '#123456',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '80', 't' => '', 'm' => '12' ), $s['cats_name_size'] );
		$this->assertSame( array( 'd' => '', 't' => '600', 'm' => '' ), $s['cats_name_weight'] );
		$this->assertSame( '1.23', $s['cats_name_letter']['d'] );
		$this->assertSame( array( 'heading', '', '#123456', '' ), array( $s['cats_name_font'], $s['cats_name_bg'], $s['menus_count_color'], $s['menus_name_font'] ) );
	}

	public function test_cart_icon_settings_on_each_screen() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'cart_icon_view', 'cart_icon_size', 'cart_icon_show' ) as $k ) {
			$this->assertStringContainsString( 'name="s[' . $k . '][m]"', $html, $k );
		}
		$this->assertStringContainsString( 'name="s[type_carticon_font]"', $html );
		$fonts = substr( $html, strpos( $html, 'id="cmm-subpanel-fonts"' ) );
		$fonts = substr( $fonts, 0, strpos( $fonts, 'id="cmm-subpanel-buttons"' ) );
		$this->assertStringNotContainsString( 'type_carticon_font', $fonts, 'Not under Fonts.' );

		$_POST                = array(
			's' => array(
				'cart_icon_view' => array( 'd' => 'both', 't' => 'nope', 'm' => 'text' ),
				'cart_icon_show' => array( 'd' => 'x', 't' => 'total', 'm' => '' ),
				'cart_icon_size' => array( 'd' => '500', 't' => '', 'm' => '20' ),
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => 'both', 't' => '', 'm' => 'text' ), $s['cart_icon_view'] );
		$this->assertSame( array( 'd' => 'count', 't' => 'total', 'm' => '' ), $s['cart_icon_show'] );
		$this->assertSame( array( 'd' => '64', 't' => '', 'm' => '20' ), $s['cart_icon_size'] );
	}

	public function test_menu_table_with_name_picture_and_description() {
		$img  = $this->image();
		$full = $this->menu( array( 'name' => 'Full', 'description' => 'Evening', 'settings' => array( 'image_id' => $img ) ) );
		$bare = $this->menu( array( 'name' => 'Bare' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) ); // The chips: quotes as &quot;.
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $full . '&quot; show=&quot;name&quot;]"', $html );
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $full . '&quot;]"', $html );
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $full . '&quot; show=&quot;description&quot;]"', $html );
		// No picture, no description: no shortcode for them (the name always).
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $bare . '&quot; show=&quot;name&quot;]"', $html );
		$this->assertStringNotContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $bare . '&quot;]"', $html );
		$this->assertStringNotContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $bare . '&quot; show=&quot;description&quot;]"', $html );
	}

	public function test_basics_tab_with_buttons() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Basics first: colours and shape, fonts, buttons in its own tabs.
		$this->assertStringContainsString( 'data-remember="base"', $html );
		$this->assertMatchesRegularExpression( '/data-remember="design">\s*<button[^>]+data-sub="base"/', $html );
		$base = substr( $html, strpos( $html, 'id="cmm-subpanel-base"' ) );
		$base = substr( $base, 0, strpos( $base, 'id="cmm-subpanel-menus"' ) );
		foreach ( array( 's[accent_color]', 's[radius]', 's[font_family]', 's[btn1_bg]', 's[btn1_bg_hover]', 's[btn2_color_active]', 's[btn1_size][d]', 's[btn2_radius][m][0]', 's[btn1_padding][t][1]', 's[btn1_border][d][3]', 's[btn1_radius_link]', 's[btn1_padding_unit][1]', 's[btn1_font]', 's[btn2_letter][d]', 's[btn2_shadow]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $base, $name );
		}
		// The frame as the cart's (its sides, the space in it, the corners), no space around a button; the old fields gone.
		foreach ( array( 'btn1_pad_', 'btn2_pad_', 's[btn1_margin]', 's[btn2_margin_link]' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $base, $gone );
		}
		$this->assertSame( 2, substr_count( $base, 'cmm-bm cmm-bm--nomargin' ) );
		// Under the text: the style (Default / Custom); the frame only for Custom, the colours and the shadow always.
		$this->assertMatchesRegularExpression( '/name="s\[btn1_height\]\[d\]".*?<label for="cmm-btn1-frame">Style of the main button<\/label>\s*<select id="cmm-btn1-frame" class="cmm-btnframe-pick" name="s\[btn1_frame\]">\s*<option value=""\s+selected=\'selected\'>Default<\/option>\s*<option value="custom" >Custom<\/option>\s*<\/select>\s*<\/p>\s*<\/div>\s*<div class="cmm-btnframe" hidden>\s*<div class="cmm-field cmm-resp cmm-boxfield" data-prefix="btn1"/s', $base );
		$this->assertStringContainsString( '<label for="cmm-btn2-frame">Style of other buttons</label>', $base );
		$this->settings( array( 'btn1_frame' => 'custom' ) );
		$this->assertStringContainsString( '<div class="cmm-btnframe">', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->settings( array( 'btn1_frame' => '' ) );
		$this->assertMatchesRegularExpression( '/<label for="cmm-btn1-font">Font-family<\/label>.*?name="s\[btn1_size\]\[d\]".*?name="s\[btn1_weight\]\[d\]".*?name="s\[btn1_transform\]\[d\]".*?name="s\[btn1_letter\]\[d\]".*?name="s\[btn1_height\]\[d\]".*?data-prefix="btn1"/s', $base, 'The text in a row of four, then Letter-spacing and Min-height, then the frame.' );
		$this->assertMatchesRegularExpression( '/name="s\[btn1_padding\]\[d\]\[1\]"[^>]*placeholder="18"/', $base, 'The design’s padding greyed.' );

		$_POST                = array(
			's' => array(
				'btn1_bg'         => '#ff0000',
				'btn1_color'      => 'nope;}',
				'btn1_bg_hover'   => '#00ff00',
				'btn1_size'       => array( 'd' => '99', 't' => '', 'm' => '14' ),
				'btn1_weight'     => array( 'd' => '700', 't' => 'bold', 'm' => '' ),
				'btn2_radius'     => array( 'd' => array( '20' ), 't' => array(), 'm' => array() ),
				'btn2_radius_link' => '1',
				'btn1_padding'    => array( 'd' => array( '4', '', '', '' ), 't' => array(), 'm' => array( '', '30', '', '' ) ),
				'btn1_padding_unit' => array( 'px', '%', 'px', 'px' ),
				'btn1_border'     => array( 'd' => array( '2', '0', '2', '0' ) ),
				'btn1_font'       => 'heading',
				'btn1_frame'      => 'custom',
				'btn2_frame'      => 'mine',
				'btn2_font'       => 'nope',
				'btn1_letter'     => array( 'd' => '1.25', 't' => '99', 'm' => 'x' ),
				'btn2_shadow'     => '1',
				'btn2_shadow_blur' => '999',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( '#ff0000', '', '#00ff00' ), array( $s['btn1_bg'], $s['btn1_color'], $s['btn1_bg_hover'] ) );
		$this->assertSame( array( 'd' => '40', 't' => '', 'm' => '14' ), $s['btn1_size'], 'At most 40px.' );
		$this->assertSame( array( 'd' => '700', 't' => '', 'm' => '' ), $s['btn1_weight'] );
		$none = array( '', '', '', '' );
		$this->assertSame( array( 'd' => array( 20, 20, 20, 20 ), 't' => $none, 'm' => $none ), $s['btn2_radius'], 'Linked: the four.' );
		$this->assertSame( array( 'd' => array( 4, '', '', '' ), 't' => $none, 'm' => array( '', 30, '', '' ) ), $s['btn1_padding'] );
		$this->assertSame( array( array( 'px', '%', 'px', 'px' ), 0 ), array( $s['btn1_padding_unit'], $s['btn1_padding_link'] ) );
		$this->assertSame( array( 2, 0, 2, 0 ), $s['btn1_border']['d'] );
		$this->assertSame( array( 'heading', '' ), array( $s['btn1_font'], $s['btn2_font'] ) );
		$this->assertSame( array( 'd' => '1.25', 't' => '10', 'm' => '' ), $s['btn1_letter'] );
		$this->assertArrayNotHasKey( 'btn1_pad_y', $s );
		$this->assertSame( array( 'custom', '' ), array( $s['btn1_frame'], $s['btn2_frame'] ) );
		$this->assertSame( array( 1, 100 ), array( $s['btn2_shadow'], $s['btn2_shadow_blur'] ) );
	}

	public function test_line_added_and_close_colours() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Basics → Colours: the lines' colour; the borders' greyed colour is it.
		$this->assertStringContainsString( 'name="s[line_color]"', $html );
		$this->assertStringContainsString( 'name="s[add_added_color]"', $html );
		// The dish window: “×” as the cart's (its size, background, colour).
		$this->assertMatchesRegularExpression( '/name="s\[dm_blur\]".*?name="s\[dm_close_size\]"[^>]*placeholder="38".*?name="s\[dm_close_bg\]".*?name="s\[dm_close_color\]"/s', $html );
		$this->settings( array( 'line_color' => '#123456' ) );
		$this->assertStringContainsString( '#123456', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertSame( '#123456', cmm_line_color() );
		$this->settings( array( 'line_color' => '' ) );
		$this->assertSame( 'rgba(0,0,0,0.1)', cmm_line_color() );
		$r = CMM_Admin::sanitize_settings( array( 'line_color' => 'nope;}', 'add_added_color' => '#00aa00', 'dm_close_size' => '99', 'dm_close_bg' => '#ffffff', 'dm_close_color' => 'x' ) );
		$this->assertSame( array( '', '#00aa00', '64', '#ffffff', '' ), array( $r['line_color'], $r['add_added_color'], (string) $r['dm_close_size'], $r['dm_close_bg'], $r['dm_close_color'] ) );
	}

	public function test_category_parts_in_their_tabs() {
		$html  = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$panel = function ( $id, $next ) use ( $html ) {
			$p = substr( $html, strpos( $html, 'id="' . $id . '"' ) );
			return substr( $p, 0, strpos( $p, 'id="' . $next . '"' ) );
		};
		// Top to bottom: buttons, picture, name, description – each with its visibility on each screen first.
		$this->assertStringContainsString( 'data-remember="cats"', $html );
		$parts = array(
			array( 'cmm-csub-img', 'cmm-csub-title', 'catimg_show', array( 's[catimg_width][d]', 's[catimg_width_unit]', 's[catimg_align][d]', 's[catimg_ratio_w][d]', 's[catimg_shadow]' ) ),
			array( 'cmm-csub-title', 'cmm-csub-desc', 'cattitle_show', array( 's[cattitle_align][d]', 's[cattitle_space][d]', 's[cattitle_color]', 's[type_cat_font]' ) ),
			array( 'cmm-csub-desc', 'cmm-subpanel-filters', 'catdesc_show', array( 's[catdesc_width][d]', 's[catdesc_align][d]', 's[catdesc_text][d]', 's[catdesc_space][d]', 's[catdesc_color]', 's[type_catdesc_font]' ) ),
		);
		foreach ( $parts as $part ) {
			$p = $panel( $part[0], $part[1] );
			$this->assertStringContainsString( 'name="s[' . $part[2] . '][m]"', $p, $part[2] );
			foreach ( $part[3] as $name ) {
				$this->assertStringContainsString( 'name="' . $name . '"', $p, $name );
			}
		}
		// The category name's font is no longer under Fonts; nor the dishes' texts (Dish cards → Content of the cards): no Typography there.
		$fonts = $panel( 'cmm-subpanel-fonts', 'cmm-subpanel-menus' );
		foreach ( array( 'type_cat_font', 'type_name_font', 'type_desc_font', 'type_price_font', 'type_price_color' ) as $name ) {
			$this->assertStringNotContainsString( 'name="s[' . $name . ']"', $fonts, $name );
		}
		$this->assertStringNotContainsString( 'cmm-typo__sub', substr( $fonts, 0, strpos( $fonts, 'id="cmm-subpanel-buttons"' ) ) );
		// The content of the cards in tabs, as the dish window's: each part its switch and its look.
		$cards = $panel( 'cmm-subpanel-dishes', 'cmm-subpanel-window' );
		// Behaviour (as Choosing a category's): the click opening the window, the card rising under the mouse (each view).
		$behave = substr( $cards, strpos( $cards, '<h3>Behaviour</h3>' ) );
		$behave = substr( $behave, 0, strpos( $behave, '</div>' . "\n\n" ) ?: strlen( $behave ) );
		foreach ( array( 's[dish_click]', 's[grid_lift]', 's[list_lift]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $behave, $name );
		}
		$this->assertStringNotContainsString( 'name="s[dish_click]"', $panel( 'cmm-subpanel-window', 'cmm-subpanel-fixed' ) );
		// The switches one under the other, then a row of four with how many dishes at first (greyed while off).
		$this->assertMatchesRegularExpression( '#<div class="cmm-switchcol">\s*<label[^>]*>.*?s\[dish_click\].*?s\[grid_lift\].*?s\[list_lift\].*?s\[more_on\].*?</label>\s*</div>\s*<div class="cmm-sizegrid cmm-sizegrid--4">\s*<div id="cmm-more-count" class="cmm-dcc-dep is-off">#s', $cards );
		$this->assertStringNotContainsString( 'morerow', $cards );
		// Allergens and the look of the diets and allergens in one row, in the cards and the window (one setting, two places).
		$this->assertMatchesRegularExpression( '#name="s\[show_allergens\]"[^\n]*</label>\s*<p class="cmm-field cmm-allergens-more">.*?name="s\[icon_cards\]"#s', $cards );
		$this->assertMatchesRegularExpression( '#name="s\[dm_show_allergens\]"[^\n]*</label>\s*<p class="cmm-field cmm-dm-allergens-more">.*?name="s\[icon_cards\]"#s', $panel( 'cmm-subpanel-window', 'cmm-subpanel-fixed' ) );
		$this->assertLessThan( strpos( $cards, 'cmm-dishview' ), strpos( $cards, '<h3>Behaviour</h3>' ), 'Behaviour first.' );
		$this->assertStringContainsString( '<div class="cmm-card cmm-catset">', $behave === '' ? '' : substr( $cards, 0, strpos( $cards, '<h3>Behaviour</h3>' ) ) );
		// The Dish window tab: off while a click does not open the window (it follows the switch).
		// On by default: a click opens the window.
		$this->assertStringContainsString( 'data-sub="window" data-shown-by="s[dish_click]">', $html );
		$this->settings( array( 'dish_click' => 'expand' ) );
		$off = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#data-sub="window" data-shown-by="s\[dish_click\]" disabled=\'disabled\'>#', $off );
		$this->settings( array( 'dish_click' => 'modal' ) );
		$on = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'data-sub="window" data-shown-by="s[dish_click]">', $on );
		// The card's colours (normal and hover) under its box, in one row with the border style; no card of their own.
		$box = substr( $cards, strpos( $cards, 'cmm-dishbox' ) );
		$box = substr( $box, strpos( $box, 'class="cmm-boxset__border"' ) );
		$box = substr( $box, 0, strpos( $box, 'cmm-shadowset' ) ?: strlen( $box ) );
		foreach ( array( 's[dish_border_style]', 's[dish_bcolor]', 's[dish_bg]', 's[dish_bcolor_hover]', 's[dish_bg_hover]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $box, $name );
		}
		$this->assertStringNotContainsString( '<h3 class="cmm-label-row">Colors', $cards );		$tabs  = array(
			'photo'  => array( 's[show_images]', 's[grid_ratio_w][d]', 's[grid_ratio_h][m]' ),
			'name'   => array( 's[type_name_font]', 's[type_name_size][m]', 's[type_name_color]' ),
			'price'  => array( 's[show_prices]', 's[grid_price]', 's[list_price]', 's[type_price_font]', 's[type_price_color]', 's[list_leader][d]', 's[list_leader][m]', 's[list_leader_style]', 's[list_leader_width]', 's[list_leader_color]', 's[list_leader_pos]' ),
			'text'   => array( 's[show_desc]', 's[desc_lines]', 's[show_ingr]', 's[show_allergens]', 's[icon_cards]', 's[show_diets]', 's[type_desc_size][d]', 's[type_desc_line][m]', 's[type_desc_color]' ),
			'button' => array( 's[show_add]', 's[grid_plus]', 's[list_plus]', 's[card_qty]', 's[cart_card_button]', 's[card_cart_icon]', 's[card_btn_full][d]', 's[card_btn_full][m]' ),
		);
		$keys  = array_keys( $tabs );
		foreach ( $keys as $i => $tab ) {
			$this->assertStringContainsString( 'aria-controls="cmm-dcc-' . $tab . '"', $cards, $tab );
			$p = substr( $cards, strpos( $cards, 'id="cmm-dcc-' . $tab . '"' ) );
			$p = isset( $keys[ $i + 1 ] ) ? substr( $p, 0, strpos( $p, 'id="cmm-dcc-' . $keys[ $i + 1 ] . '"' ) ) : $p;
			foreach ( $tabs[ $tab ] as $name ) {
				$this->assertStringContainsString( 'name="' . $name . '"', $p, $tab . ': ' . $name );
			}
		}
		// Off on every screen: the rest hidden (the picture's never: [cmm_category] uses them).
		// The name: its switch in the card title on each screen (a hidden 0 first), then the rest, hidden while off on the computer.
		$title = $panel( 'cmm-csub-title', 'cmm-csub-desc' );
		$this->assertMatchesRegularExpression( '#<h3 class="cmm-label-row cmm-dmc-head">\s*<span>\s*<label class="cmm-boxswitch cmm-dev-input cmm-ct-on" data-dev="d"><input type="hidden" name="s\[cattitle_show\]\[d\]" value="0"><input type="checkbox" class="cmm-ct-show" name="s\[cattitle_show\]\[d\]" value="1" aria-label="Category name – [^"]+"  checked=\'checked\'> Category name</label>#', $title );
		$this->assertStringContainsString( 'data-dev="m" hidden>', $title );
		$this->assertStringContainsString( '<div class="cmm-ct-more">', $title );
		$this->assertStringNotContainsString( 'data-show-dep', $title );
		$this->assertSame( 1, substr_count( $title, 'cmm-typo__grid' ), 'All its fields in one grid.' );
		$this->settings( array( 'cattitle_show' => array( 'd' => '0', 't' => '', 'm' => '1' ) ) );
		$html  = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$title = substr( $html, strpos( $html, 'id="cmm-csub-title"' ) );
		$title = substr( $title, 0, strpos( $title, 'id="cmm-csub-desc"' ) );
		$this->assertStringContainsString( '<div class="cmm-ct-more" hidden>', $title );
		$this->assertMatchesRegularExpression( '#name="s\[cattitle_show\]\[t\]" value="1" aria-label="[^"]+" >#', $title, 'The tablet as the computer: off.' );
		$this->assertMatchesRegularExpression( '#name="s\[cattitle_show\]\[m\]" value="1" aria-label="[^"]+"  checked#', $title );
		// The description: the same – its switch in the card title, then all its fields in one grid.
		$desc = substr( $html, strpos( $html, 'id="cmm-csub-desc"' ) );
		$desc = substr( $desc, 0, strpos( $desc, '<div class="cmm-card cmm-catbox">' ) );
		$this->assertMatchesRegularExpression( '#<label class="cmm-boxswitch cmm-dev-input cmm-cd-on" data-dev="d"><input type="hidden" name="s\[catdesc_show\]\[d\]" value="0"><input type="checkbox" class="cmm-cd-show" name="s\[catdesc_show\]\[d\]" value="1" aria-label="Description of a category – [^"]+"  checked=\'checked\'> Description of a category</label>#', $desc );
		$this->assertStringContainsString( '<div class="cmm-cd-more">', $desc );
		$this->assertSame( 1, substr_count( $desc, 'cmm-typo__grid' ), 'All its fields in one grid.' );
		$this->assertStringNotContainsString( 'cmm-typo__sub', $desc );
		$this->assertLessThan( strpos( $desc, 'name="s[catdesc_color]"' ), strpos( $desc, 'name="s[type_catdesc_font]"' ), 'Its font first.' );
		$this->settings( array( 'catdesc_show' => array( 'd' => '0', 't' => '', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<div class="cmm-cd-more" hidden>', $html );
		$this->assertStringNotContainsString( 'data-show-dep', $html );
		// Choosing a category: no switch of its own for the buttons (nav="no" in the shortcode on a page), how they work first.
		$this->assertStringContainsString( 'id="cmm-subpanel-catnav"', $html );
		$nav  = substr( $html, strpos( $html, 'id="cmm-subpanel-catnav"' ) );
		$nav  = substr( $nav, 0, strpos( $nav, 'id="cmm-subpanel-cats"' ) );
		$this->assertStringNotContainsString( 'cat_nav_show', $html );
		$this->assertStringNotContainsString( 'Category buttons</h3>', $nav );
		$rest = $nav;
		$this->assertLessThan( strpos( $rest, '>Behaviour<' ), strpos( $rest, 'role="tabpanel"' ), 'How they work: the first card.' );
		$this->assertStringContainsString( 'Behaviour', $rest );
		$this->assertStringContainsString( 'name="s[cat_view]"', $rest );
		$this->assertStringContainsString( 'name="s[cat_sticky]"', $rest );
		// Grid or one row: with the size of the pictures (Size and shape), not here.
		$this->assertStringNotContainsString( 'name="s[cats_row]', substr( $rest, 0, strpos( $rest, 'id="cmm-cats-own"' ) ) );
		// “Show the categories as” is a card of its own: three tiles, as Look of choosing a menu.
		$view = substr( $rest, strpos( $rest, '<div class="cmm-card cmm-catset cmm-catview">' ) );
		$view = substr( $view, 0, strpos( $view, '<div class="cmm-cats-tabs"' ) );
		$this->assertStringContainsString( '<h3 class="cmm-label-row">Show the categories as <span class="cmm-tip"', $view );
		$this->assertStringContainsString( '<fieldset class="cmm-field cmm-tilepick cmm-menusview">', $view );
		// One choice: as the menus (the standard), tabs or pictures of their own; no other choice of the look.
		$this->assertMatchesRegularExpression( '#value="menus"  checked=\'checked\'>\s*<span class="cmm-catdemo".*?Repeat the menus’ design</span>.*?value="buttons" >\s*<span class="cmm-tabdemo cmm-tabdemo--pill".*?>Tabs</span>.*?value="images" >\s*<span class="cmm-navdemo".*?>Images</span>#s', $view );
		$this->assertSame( 3, substr_count( $view, 'class="cmm-cat-view" name="s[cat_view]"' ) );
		$this->assertStringNotContainsString( '<select', $view );
		$this->assertStringNotContainsString( 's[chips_mode]', $nav );
		$this->assertStringNotContainsString( 's[cats_look]', $nav );
		// Their own cards hidden while the categories repeat the menus' design.
		$this->assertStringContainsString( '<div class="cmm-cats-tabs" hidden>', $rest );
		$this->assertStringContainsString( '<div id="cmm-cats-own" hidden>', $rest );
		// No “not while the category buttons are pictures” any more: the photo's own switch.
		$this->assertStringNotContainsString( 's[cats_hide_img]', $html );
		$this->assertStringContainsString( 'name="s[cat_view]"', $view );
		$this->assertStringNotContainsString( 's[cat_mode]', $view );
		// Behaviour, above “Show the categories as”: the screen icons over the space at the top, not in its title.
		$this->assertLessThan( strpos( $rest, 'cmm-catview' ), strpos( $rest, '>Behaviour<' ) );
		$how = substr( $rest, strpos( $rest, '<div class="cmm-card cmm-catset">' ) );
		$how = substr( $how, 0, strpos( $how, 'cmm-catview' ) );
		$this->assertStringContainsString( '<h3>Behaviour</h3>', $how );
		// Staying at the top a switch; under it one row: the click, then the space at the top (greyed while it does not stay).
		$this->assertMatchesRegularExpression( '#<div class="cmm-switchcol">\s*<label[^>]*>.*?id="cmm-cat-sticky".*?</label>\s*</div>\s*<div class="cmm-sizegrid cmm-sizegrid--4">\s*<p class="cmm-field">.*?name="s\[cat_mode\]".*?</p>\s*<div class="cmm-dcc-dep cmm-stick-dep(?: is-off)?">\s*<div class="cmm-field cmm-resp#s', $how );
		$this->assertStringNotContainsString( 'cmm-row', $how );
		$this->assertSame( 1, substr_count( $how, 'class="cmm-devices"' ) );
		$this->assertStringContainsString( 'name="s[cat_mode]"', $how );
		$this->assertStringContainsString( 'name="s[cat_offset][d]"', $how );
		$this->assertStringNotContainsString( 's[cat_view]', $how );

		$_POST                = array(
			's' => array(
				'cat_nav_show'      => array( 'd' => '0', 't' => '0', 'm' => 'x' ),
				'catimg_width'      => array( 'd' => '600', 't' => '0', 'm' => '120' ),
				'catimg_width_unit' => '%',
				'catimg_align'      => array( 'd' => 'center', 't' => 'nope', 'm' => 'right' ),
				'cattitle_space'    => array( 'd' => '500', 't' => '', 'm' => '4' ),
				'cattitle_color'    => 'red;}',
				'catdesc_text'      => array( 'd' => 'right' ),
				'catdesc_color'     => '#123456',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertArrayNotHasKey( 'cat_nav_show', $s, 'No switch for the category buttons any more.' );
		$this->assertSame( array( 'd' => '100', 't' => '', 'm' => '100' ), $s['catimg_width'], 'At most 100%.' );
		$this->assertSame( '%', $s['catimg_width_unit'] );
		$this->assertSame( array( 'd' => 'center', 't' => '', 'm' => 'right' ), $s['catimg_align'] );
		$this->assertSame( array( 'd' => '200', 't' => '', 'm' => '4' ), $s['cattitle_space'] );
		$this->assertSame( array( '', '#123456' ), array( $s['cattitle_color'], $s['catdesc_color'] ) );
		$this->assertArrayNotHasKey( 'cattitle_anchor', $s, 'No “#” link by the name any more.' );
		$this->assertSame( array( 'd' => 'right', 't' => '', 'm' => '' ), $s['catdesc_text'] );
		$this->assertSame( array( 'd' => '1', 't' => '', 'm' => '' ), $s['cattitle_show'] );
	}

	public function test_category_picture_shown_or_not() {
		$this->assertSame( array( 'd' => '1', 't' => '', 'm' => '' ), cmm_default_settings()['catimg_show'] );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// On each screen, with the screens' switch.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'data-dev="' . $dev . '"' . ( 'd' === $dev ? '' : ' hidden' ) . '><input type="hidden" name="s[catimg_show][' . $dev . ']" value="0"><input type="checkbox" class="cmm-ci-show" name="s[catimg_show][' . $dev . ']"', $html );
		}
		$save = function ( $values ) {
			$_POST                = array( 's' => $values );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' )['catimg_show'];
		};
		$this->assertSame( array( 'd' => '1', 't' => '0', 'm' => '' ), $save( array( 'catimg_show' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) ) );
		$this->assertSame( array( 'd' => '0', 't' => '', 'm' => '1' ), $save( array( 'catimg_show' => array( 'd' => '0', 't' => 'x', 'm' => '1' ) ) ) );
		$this->assertSame( array( 'd' => '1', 't' => '', 'm' => '' ), $save( array() ) );
	}

	public function test_categories_and_filters_tabs() {
		// Choosing a category (the buttons, as Choosing a menu), Categories (the parts of a category), Filters: each its own tab.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'data-sub="cats"', $html );
		$this->assertStringContainsString( 'data-sub="catnav"', $html );
		$nav = substr( $html, strpos( $html, 'id="cmm-subpanel-catnav"' ) );
		$nav = substr( $nav, 0, strpos( $nav, 'id="cmm-subpanel-cats"' ) );
		foreach ( array( 's[cat_view]', 's[cat_mode]', 's[catnav_pics][d]', 's[cats_tile]', 's[chips_style]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $nav, $name );
		}
		$this->assertStringNotContainsString( 'name="s[catimg_ratio_w][d]"', $nav, 'The photo above a category: in Categories.' );
		$cats    = substr( $html, strpos( $html, 'id="cmm-subpanel-catnav"' ) );
		$cats    = substr( $cats, 0, strpos( $cats, 'id="cmm-subpanel-filters"' ) );
		$filters = substr( $html, strpos( $html, 'id="cmm-subpanel-filters"' ) );
		$filters = substr( $filters, 0, strpos( $filters, 'id="cmm-subpanel-dishes"' ) );
		foreach ( array( 's[cat_view]', 's[cat_mode]', 's[catimg_ratio_w][d]', 's[cats_tile]', 's[chips_style]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $cats, $name );
			$this->assertStringNotContainsString( 'name="' . $name . '"', $filters, $name );
		}
		foreach ( array( 's[filter_diets]', 's[allergen_view]', 's[icon_show]', 's[filt_style]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $filters, $name );
			$this->assertStringNotContainsString( 'name="' . $name . '"', $cats, $name );
		}
		// Diets and allergens on the cards: with the content of the cards (Dish cards), not under Filters.
		$this->assertStringNotContainsString( 'name="s[icon_cards]"', $filters );
		$dishes = substr( $html, strpos( $html, 'id="cmm-subpanel-dishes"' ) );
		$dishes = substr( $dishes, 0, strpos( $dishes, 'id="cmm-subpanel-window"' ) );
		$this->assertLessThan( strpos( $dishes, 'name="s[icon_cards]"' ), strpos( $dishes, 'name="s[show_allergens]"' ) );
		// The filters' look: always their own, its cards shown (no choice of it).
		$this->assertStringNotContainsString( 'filt_mode', $html );
		$this->assertStringNotContainsString( 'cmm-filt-own', $filters );
		$this->assertStringContainsString( 'data-prefix="filt"', $filters );

		$save = function ( $post ) {
			$_POST                = $post;
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		$s = $save( array( 's' => array( 'filt_style' => 'underline', 'filt_bg' => '#123456' ) ) );
		$this->assertSame( array( 'underline', '#123456' ), array( $s['filt_style'], $s['filt_bg'] ) );
		$this->assertArrayNotHasKey( 'filt_mode', $s );
		// A backup from before, “As the category buttons”: the look they had copied (the category buttons' own; as the menus: the menu tabs').
		$of = CMM_Admin::sanitize_settings( array( 'filt_mode' => 'cats', 'cat_view' => 'buttons', 'chips_style' => 'segmented', 'filt_style' => 'underline' ) );
		$this->assertSame( 'segmented', $of['filt_style'] );
		$of = CMM_Admin::sanitize_settings( array( 'filt_mode' => 'cats', 'cat_view' => 'menus', 'tabs_style' => 'buttons', 'chips_style' => 'segmented' ) );
		$this->assertSame( 'buttons', $of['filt_style'] );
		// Their own (or “As the design”): as it is.
		$this->assertSame( 'underline', CMM_Admin::sanitize_settings( array( 'filt_mode' => 'design', 'cat_view' => 'buttons', 'chips_style' => 'segmented', 'filt_style' => 'underline' ) )['filt_style'] );
		// No copying from the menu tabs or the category buttons on saving: the filter buttons keep their own.
		$s = $save( array( 's' => array( 'filt_style' => 'underline', 'filt_bg' => '#123456', 'tabs_style' => 'buttons', 'tabs_bg' => '#aa0000' ), 'filt_copy' => 'tabs' ) );
		$this->assertSame( array( 'underline', '#123456' ), array( $s['filt_style'], $s['filt_bg'] ) );
		$this->assertStringNotContainsString( 'name="filt_copy"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
	}

	public function test_category_pictures_settings() {
		// The defaults: as the menus; the pictures' own settings the same as the menu pictures' (their preset, Placement and
		// Kind Default, the frame empty: the preset's).
		$d = cmm_default_settings();
		$this->assertSame( 'menus', $d['cat_view'] );
		foreach ( cmm_picture_keys() as $k ) {
			$this->assertSame( $d[ $k ], $d[ 'cats_' . substr( $k, 6 ) ], $k );
		}
		$this->assertSame( array( 'below', '', '', 'below', '', '' ), array( $d['menus_preset'], $d['menus_tile'], $d['menus_shade'], $d['cats_preset'], $d['cats_tile'], $d['cats_shade'] ) );
		$this->assertSame( array( array( '', '', '', '' ), array( '', '', '', '' ), '', '' ), array( $d['menus_padding']['d'], $d['cats_padding']['d'], $d['menus_border_color'], $d['cats_border_color'] ) );
		$this->assertNotContains( 'menus_nav', cmm_picture_keys() );

		// On the settings page: the choice, and the pictures' cards with their own names (hidden for buttons).
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<input type="radio" class="cmm-cat-view" name="s[cat_view]" value="images"', $html );
		$this->assertStringContainsString( '<div id="cmm-cats-own" hidden>', $html );
		foreach ( array( 'cats_tile', 'cats_ratio_w', 'cats_ratio_h', 'cats_shadow', 'cats_all_img', 'cats_name_color', 'cats_row][d', 'menus_row][d' ) as $name ) {
			$this->assertStringContainsString( 'name="s[' . $name . ']', $html, $name );
		}
		$this->assertStringContainsString( 'id="cmm-cats-ratio-w"', $html );
		$this->assertStringContainsString( 'data-prefix="cats"', $html );
		// The menus' own cards are still there once, with their names.
		$this->assertSame( 1, substr_count( $html, 'id="cmm-menus-ratio-w"' ) );
		$this->assertSame( 1, substr_count( $html, 'id="cmm-cats-ratio-w"' ) );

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
				'menus_tile'    => 'badge',
				'menus_row'     => array( 'd' => 'x', 't' => 'row', 'm' => '' ),
			)
		);
		$this->assertSame( 'images', $s['cat_view'] );
		// The white pill and the coloured box from before (a backup): the name on the picture with their look.
		$this->assertSame( array( 'bottom', 'bottom' ), array( $s['cats_tile'], $s['menus_tile'] ), 'Both: the name on the picture.' );
		$this->assertSame( array( 'flat', 'none' ), array( $s['cats_shade'], $s['menus_shade'] ) );
		$this->assertSame( array( '#ffffff', 'round', 'center' ), array( $s['cats_name_bg'], $s['cats_name_corners'], $s['cats_cap_valign'] ) );
		$this->assertSame( array( 'rgba(0,0,0,0.55)', '#ffffff' ), array( $s['menus_count_bg'], $s['menus_name_color'] ) );
		$this->assertSame( 'uppercase', $s['menus_name_transform']['d'] );
		$this->assertSame( array( 'd' => 6, 't' => 2, 'm' => 1 ), $s['cats_cols'], 'At most 6 columns.' );
		$this->assertSame( 'auto', $s['cats_ratio'] );
		$this->assertSame( array( 'd' => 'row', 't' => '', 'm' => 'grid' ), $s['cats_row'] );
		$this->assertSame( array( 'd' => 'grid', 't' => 'row', 'm' => '' ), $s['menus_row'], 'The menu pictures too: a grid or one row on each screen.' );
		$this->assertArrayNotHasKey( 'cats_hide_img', $s );

		// No copying from the menu pictures any more: each keeps its own.
		$s = $save( array( 'cat_view' => 'buttons', 'menus_tile' => 'above', 'cats_tile' => 'bottom', 'cats_shade' => 'flat', 'menus_shade' => 'nope' ), true );
		$this->assertSame( array( 'flat', 'flat' ), array( $s['cats_shade'], $s['menus_shade'] ) );
		// The overlay's switch: off, none; on, the kind chosen; the name on the picture from before it (no switch, no kind): its gradient.
		$pic = static function ( $in ) {
			return CMM_Admin::sanitize_settings( $in + array( 'menus_tile' => 'bottom' ) )['menus_shade'];
		};
		$this->assertSame( 'none', $pic( array( 'menus_shade_on' => '0', 'menus_shade' => 'flat' ) ) );
		$this->assertSame( 'gradient', $pic( array( 'menus_shade_on' => '1', 'menus_shade' => 'gradient' ) ) );
		$this->assertSame( 'flat', $pic( array( 'menus_shade_on' => '1', 'menus_shade' => 'flat' ) ) );
		$this->assertSame( 'gradient', $pic( array() ) );
		// Dish cards → Text and photo: the place and the overlay's kind (gradient by default), the whole photo's colours.
		$g = CMM_Admin::sanitize_settings( array( 'grid_style' => 'minimal', 'grid_text' => 'photo', 'grid_shade' => 'none', 'grid_overlay' => '50', 'grid_overlay_hover' => '#ff0000' ) );
		$this->assertSame( array( 'classic', 'photo', 'none', 'rgba(0,0,0,0.5)', '#ff0000' ), array( $g['grid_style'], $g['grid_text'], $g['grid_shade'], $g['grid_overlay'], $g['grid_overlay_hover'] ) );
		$g = CMM_Admin::sanitize_settings( array( 'grid_text' => 'x', 'grid_shade' => 'x', 'dish_preset' => 'x' ) );
		$this->assertSame( array( '', '', 'classic' ), array( $g['grid_text'], $g['grid_shade'], $g['dish_preset'] ), 'Default: the preset\'s.' );
		$this->assertSame( 'none', $pic( array( 'menus_shade' => 'none' ) ) );
		$this->assertSame( array( 'buttons', 'bottom', '' ), array( $s['cat_view'], $s['cats_tile'], $s['menus_tile'] ), 'The menu pictures: above from before is Default.' );
		// The menu pictures: Placement and Kind Default (''), under or on the picture, the kinds.
		$m = CMM_Admin::sanitize_settings( array( 'menus_tile' => '', 'menus_shade' => '' ) );
		$this->assertSame( array( '', '' ), array( $m['menus_tile'], $m['menus_shade'] ) );
		$m = CMM_Admin::sanitize_settings( array( 'menus_tile' => 'bottom', 'menus_shade' => 'flat' ) );
		$this->assertSame( array( 'bottom', 'flat' ), array( $m['menus_tile'], $m['menus_shade'] ) );
		$this->assertSame( 'below', CMM_Admin::sanitize_settings( array( 'menus_tile' => 'below' ) )['menus_tile'] );
		$this->assertStringNotContainsString( 'name="cats_copy"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertStringNotContainsString( 'name="chips_copy"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );

		// Anything else: as the menus.
		$s = $save( array( 'cat_view' => array( 'images' ) ) );
		$this->assertSame( 'menus', $s['cat_view'] );
		// The look chosen as before (a backup): as the menus where it was so, else their own.
		$of = static function ( $in ) {
			return CMM_Admin::sanitize_settings( $in )['cat_view'];
		};
		$this->assertSame( 'menus', $of( array( 'cat_view' => 'buttons', 'chips_mode' => 'menus', 'menus_nav' => 'tabs' ) ) );
		$this->assertSame( 'buttons', $of( array( 'cat_view' => 'buttons', 'chips_mode' => 'design' ) ) );
		$this->assertSame( 'buttons', $of( array( 'cat_view' => 'buttons', 'chips_mode' => 'menus', 'menus_nav' => 'images' ) ) );
		$this->assertSame( 'menus', $of( array( 'cat_view' => 'images', 'cats_look' => 'menus', 'menus_nav' => 'images' ) ) );
		$this->assertSame( 'images', $of( array( 'cat_view' => 'images', 'cats_look' => 'own', 'menus_nav' => 'images' ) ) );
		$this->assertSame( 'images', $of( array( 'cat_view' => 'images', 'chips_mode' => 'design' ) ), 'Before the look as the menus: their own.' );
		$this->assertArrayNotHasKey( 'chips_mode', CMM_Admin::sanitize_settings( array( 'chips_mode' => 'own' ) ) );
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
	public function test_menu_parts_in_one_content_card() {
		$html = $this->out( array( "CMM_Admin", "page_settings" ) );
		$menu = substr( $html, strpos( $html, "id=\"cmm-subpanel-menu\"" ) );
		$menu = substr( $menu, 0, strpos( $menu, "id=\"cmm-subpanel-search\"" ) );
		// As the categories: Content of the menu, its photo, name and description in tabs inside it.
		$this->assertMatchesRegularExpression( "#^id=\"cmm-subpanel-menu\"[^>]*>\s*<div class=\"cmm-card cmm-menucontent\">\s*<h3 class=\"cmm-label-row\">Content of the menu <span class=\"cmm-tip\"#", $menu );
		foreach ( array( "img" => "", "title" => " hidden", "desc" => " hidden" ) as $k => $h ) {
			$this->assertStringContainsString( "<div id=\"cmm-msub-" . $k . "\" role=\"tabpanel\" aria-labelledby=\"cmm-mtab-" . $k . "\"" . $h . ">", $menu );
			$this->assertStringContainsString( "aria-controls=\"cmm-msub-" . $k . "\"", $menu );
		}
		$this->assertStringContainsString( "> Name of the menu</label>", $menu );
		$this->assertStringContainsString( "> Description of the menu</label>", $menu );
		$this->assertStringNotContainsString( "> Heading</label>", $menu );
		$this->assertSame( 0, substr_count( $menu, "<div" ) - substr_count( $menu, "</div>" ), "Balanced: the sub-panel closed, the next one opened." );
	}
	public function test_style_of_the_menu_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$menu = substr( $html, strpos( $html, 'id="cmm-subpanel-menu"' ) );
		$menu = substr( $menu, 0, strpos( $menu, 'id="cmm-subpanel-search"' ) );
		// After Content of the menu, as the Style of a category: its switch, the box, the colours, the shadow.
		$box = substr( $menu, strpos( $menu, '<div class="cmm-card cmm-menubox">' ) );
		$this->assertGreaterThan( strpos( $menu, 'cmm-menucontent' ), strpos( $menu, 'cmm-menubox' ) );
		$this->assertMatchesRegularExpression( '#^<div class="cmm-card cmm-menubox">\s*<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s\[menubox_box\]" value="0"><input type="checkbox" class="cmm-box-on" name="s\[menubox_box\]" value="1" > Style of the menu</label>#', $box );
		$this->assertStringContainsString( '<div class="cmm-boxset__more" hidden>', $box );
		$this->assertStringContainsString( 'data-prefix="menubox"', $box );
		$this->assertMatchesRegularExpression( '#name="s\[menubox_margin\]\[d\]\[2\]"[^>]*placeholder="18"#', $box, 'As now: 18px under it, greyed.' );
		$at = array();
		foreach ( array( 'Background-color', 'Border-style', 'Border-color', 'name="s[menubox_shadow]"' ) as $part ) {
			$at[] = strpos( $box, $part );
		}
		$sorted = $at;
		sort( $sorted );
		$this->assertSame( $sorted, $at );
		$this->assertNotContains( false, $at );
		$this->assertSame( 2, substr_count( $box, 'cmm-bdep is-off' ) );
		$this->assertSame( 0, substr_count( $box, '<div' ) - substr_count( $box, '</div>' ), 'The card closed at the end of the panel (its </div> after the slice start counted).' );
		// Saved as the block of a category.
		$_POST                = array(
			's' => array(
				'menubox_box'          => '1',
				'menubox_padding'      => array( 'd' => array( '5000', '', '', '' ) ),
				'menubox_padding_link' => '1',
				'menubox_bg'           => '#fafafa',
				'menubox_bs'           => 'dashed',
				'menubox_border_color' => 'red;}',
				'menubox_shadow'       => '1',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['menubox_padding']['d'] ) );
		$this->assertSame( array( 1, '#fafafa', 'dashed', '', 1 ), array( $s['menubox_box'], $s['menubox_bg'], $s['menubox_bs'], $s['menubox_border_color'], $s['menubox_shadow'] ) );
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array() )['menubox_box'] );
	}
	public function test_style_of_the_search() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-search"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-catnav"' ) );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', $sp );
		$box = substr( $sp, strpos( $sp, 'name="s[search_box]"' ) );
		// As the other tabs: Behaviour (what, where, how many found), Arrangement, Content of the search in tabs
		// (Text, Search button), then the Style of the search.
		$at = array();
		foreach ( array( 'Behaviour <span', 's[search_scope]', 's[search_count]', 's[search_clear]', 'Arrangement <span', 's[search_place]', 'Content of the search <span', 'id="cmm-src-typo-tab"', 'id="cmm-src-btn-tab"', 's[search_font_size]', 'cmm-searchbtn-on', 'Style of the search</label>' ) as $part ) {
			$at[ $part ] = strpos( $sp, $part );
		}
		$this->assertNotContains( false, $at );
		$sorted = $at;
		asort( $sorted );
		$this->assertSame( array_keys( $at ), array_keys( $sorted ) );
		$this->assertStringNotContainsString( 'What is searched', $sp );
		// Arrangement: the place of the field without a label of its own (the card title says it).
		$this->assertStringNotContainsString( '<label for="cmm-search-place">', $sp );
		$this->assertStringContainsString( '<select id="cmm-search-place" name="s[search_place]" aria-label="Place of the field">', $sp );
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/admin.css' );
		$this->assertStringContainsString( '.cmm-searchset .cmm-sizegrid + .cmm-choice { margin-top: 16px; }', $css, 'Its switches under the row: the dish cards\' space.' );
		$this->assertStringNotContainsString( '.cmm-sizegrid--search { margin-bottom', $css );
		$this->assertStringNotContainsString( '>The field <', $sp );
		$this->assertStringContainsString( '<div role="tabpanel" id="cmm-src-typo" aria-labelledby="cmm-src-typo-tab">', $sp );
		$this->assertStringContainsString( '<div role="tabpanel" id="cmm-src-btn" aria-labelledby="cmm-src-btn-tab" hidden>', $sp );
		$content = substr( $sp, strpos( $sp, 'cmm-searchcontent' ) );
		$content = substr( $content, 0, strpos( $content, 'name="s[search_box]"' ) );
		$this->assertSame( 1, substr_count( $content, 'cmm-searchset__more' ), 'Only the content card is shown with the search (its parts inside it).' );
		// The search button above it (as the dish cards: what it is first, its style last).
		$this->assertLessThan( strpos( $sp, 'name="s[search_box]"' ), strpos( $sp, 'cmm-searchbtn-on' ) );
		$this->assertStringContainsString( '> Style of the search</label>', $box );
		// Its shadow inside it (no card of its own), after Border-style and Border-color.
		$this->assertSame( 1, substr_count( $sp, 'name="s[search_shadow]"' ) );
		$this->assertLessThan( strpos( $box, 'name="s[search_shadow]"' ), strpos( $box, 'Border-color' ) );
		$this->assertLessThan( strpos( $box, 'Border-color' ), strpos( $box, 'Border-style' ) );
		// Background-color first (normal / focus), as the other styles; not in Text any more.
		$this->assertLessThan( strpos( $box, 'Border-style' ), strpos( $box, 'name="s[search_bg]"' ) );
		$this->assertStringContainsString( 'name="s[search_bg_focus]"', $box );
		$this->assertSame( 1, substr_count( $sp, 'name="s[search_bg]"' ) );
		$this->assertMatchesRegularExpression( '#<div class="cmm-stateonly" data-group="search" data-state="normal">\s*<div class="cmm-field">\s*<span class="cmm-boxset__label"><label>Background-color</label></span>#', $box );
		$in = substr( $box, strpos( $box, '<div class="cmm-boxset__more"' ) );
		$in = substr( $in, 0, strpos( $in, '<div class="cmm-mi-shadow">' ) );
		$this->assertGreaterThan( 0, substr_count( $in, '<div' ) - substr_count( $in, '</div>' ), 'The shadow in the style.' );
		// The colour in each state: its field inside the state wrapper, its label over it (as the dish card's).
		$this->assertMatchesRegularExpression( '#<div class="cmm-stateonly" data-group="search" data-state="normal">\s*<div class="cmm-field cmm-bdep">\s*<span class="cmm-boxset__label"><label>Border-color</label></span>#', $box );
		$this->assertStringNotContainsString( 'cmm-stateonly cmm-field', $box );
		$this->assertStringNotContainsString( 'cmm-bdep is-off', $box, 'The border it has now (1px): its style and colour in use.' );
		// Every row of fields in the tab: 4 in a row (as the other tabs); the colours with their labels over them.
		preg_match_all( '#<div class="cmm-sizegrid([^"]*)"#', $sp, $grids );
		$this->assertCount( 4, $grids[1] );
		foreach ( $grids[1] as $cls ) {
			$this->assertStringStartsWith( ' cmm-sizegrid--4', $cls );
		}
		$this->assertStringNotContainsString( 'cmm-namepic', $sp );
		$this->assertMatchesRegularExpression( '#<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-textrow">\s*<div class="cmm-field">\s*<div class="cmm-resp__head"><label for="cmm-search-font">Font-family</label></div>.*?name="s\[search_font_size\]\[d\]".*?name="s\[search_font_weight\]\[d\]".*?<div class="cmm-field cmm-stateonly" data-group="search" data-state="normal">\s*<div class="cmm-resp__head"><span>Color</span></div>#s', $sp );
		// The tab and its card: Text, as the other parts (not Typography).
		$this->assertStringContainsString( 'data-sub="typo">Text</button>', $sp );
		$this->assertStringNotContainsString( 'Typography', $sp );
		$r = CMM_Admin::sanitize_settings( array( 'search_font' => 'heading', 'search_font_weight' => array( 'd' => '700', 't' => '950', 'm' => '' ) ) );
		$this->assertSame( array( 'heading', array( 'd' => '700', 't' => '', 'm' => '' ) ), array( $r['search_font'], $r['search_font_weight'] ) );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'search_font' => 'x' ) )['search_font'] );
		// The search button: only its look and place; its colours are the main button's (Basics → Buttons).
		$this->assertStringContainsString( 'name="s[search_btn_view]"', $sp );
		$this->assertStringContainsString( 'name="s[search_btn_place]"', $sp );
		$this->assertStringNotContainsString( 's[search_btn_bg', $sp );
		$this->assertStringNotContainsString( 's[search_btn_color', $sp );
		$this->assertArrayNotHasKey( 'search_btn_bg', CMM_Admin::sanitize_settings( array( 'search_btn_bg' => '#ff0000' ) ) );
		$this->assertArrayNotHasKey( 'search_btn_bg', cmm_default_settings() );
	}
	public function test_basics_in_the_shared_design() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$base = substr( $html, strpos( $html, 'id="cmm-subpanel-base"' ) );
		$base = substr( $base, 0, strpos( $base, 'id="cmm-subpanel-menus"' ) );
		// Colours and shape: Colours (5, 4 in a row, the name over the colour), then Shape (Border-radius).
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-basecolors">\s*<h3 class="cmm-label-row">Colours .*?<div class="cmm-sizegrid cmm-sizegrid--4">/s', $base );
		foreach ( array( 'accent_color', 'text_color', 'muted_color', 'bg_color', 'card_color' ) as $k ) {
			$this->assertMatchesRegularExpression( '/<div class="cmm-resp__head"><span>[^<]+<\/span><\/div>\s*<span class="cmm-color-pick"[^>]*>\s*<input type="hidden" class="cmm-color-pick__value" name="s\[' . $k . '\]"/', $base, $k );
		}
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-baseshape">\s*<h3>Shape<\/h3>\s*<div class="cmm-sizegrid cmm-sizegrid--4">\s*<p class="cmm-field"><label for="cmm-radius" class="cmm-label-row">Border-radius \(px\)/', $base );
		$this->assertStringNotContainsString( 'cmm-row', $base );
		// Fonts: one row of 4, the base size as Font-size.
		$this->assertStringContainsString( '<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__fonts">', $base );
		$this->assertStringNotContainsString( 'Base size', $base );
		// Buttons: the states by the title, the colours in a row of 4 for each state; no table.
		$this->assertStringNotContainsString( 'cmm-btnset__colors', $base );
		foreach ( array( 'btn1', 'btn2' ) as $p ) {
			$this->assertStringContainsString( '<span class="cmm-states" role="group" aria-label="State" data-group="' . $p . '">', $base );
			foreach ( array( 'bg', 'color', 'bcolor' ) as $i ) {
				foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) {
					$this->assertMatchesRegularExpression( '/<div class="cmm-field cmm-stateonly" data-group="' . $p . '" data-state="' . $st . '"' . ( $sfx ? ' hidden' : '' ) . '>\s*<div class="cmm-resp__head"><span>[A-Za-z-]+<\/span><\/div>\s*<span class="cmm-color-pick"[^>]*>\s*<input type="hidden" class="cmm-color-pick__value" name="s\[' . $p . '_' . $i . $sfx . '\]"/', $base, "$p $i $st" );
				}
			}
		}
	}

	public function test_add_button_settings_in_the_dish_cards() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$base = substr( $html, strpos( $html, 'id="cmm-subpanel-base"' ) );
		$base = substr( $base, 0, strpos( $base, 'id="cmm-subpanel-menus"' ) );
		// Basics → Buttons: only the look of the buttons, no “Add” of the dish cards.
		foreach ( array( 's[add_view]', 's[add_text]', 's[add_added_text]', 'on the dish cards' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $base, $gone );
		}
		// Dish cards → Content of the cards → Button: the switches, then one row of 4 – Width, Look, Text, Text when added.
		$btn = substr( $html, strpos( $html, 'id="cmm-dcc-button"' ) );
		$btn = substr( $btn, 0, strpos( $btn, 'Style of the dish card' ) );
		$this->assertStringContainsString( 'class="cmm-dcc-btnpanel"', $btn );
		$at = -1;
		foreach ( array( 'name="s[show_add]"', 'name="s[card_qty]"', 'name="s[cart_card_button]"', '<div class="cmm-sizegrid cmm-sizegrid--4">', 'name="s[card_btn_full][d]"', 'name="s[add_view]"', 'name="s[add_text]"', 'name="s[add_added_text]"' ) as $needle ) {
			$pos = strpos( $btn, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertSame( 1, substr_count( $html, 'name="s[add_view]"' ) );
		// Saved as before.
		$r = CMM_Admin::sanitize_settings( array( 'add_view' => 'link', 'add_text' => 'Bestill', 'add_added_text' => 'Lagt til' ) );
		$this->assertSame( array( 'link', 'Bestill', 'Lagt til' ), array( $r['add_view'], $r['add_text'], $r['add_added_text'] ) );
	}

		public function test_choosing_a_menu_behaviour() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		// The first card, as Choosing a category → Behaviour: staying at the top, then the click and the space above (greyed while off).
		$this->assertLessThan( strpos( $sp, 'Look of choosing a menu' ), strpos( $sp, '<h3>Behaviour</h3>' ) );
		$this->assertStringContainsString( '<div class="cmm-card cmm-catset cmm-menuset">', $sp );
		$this->assertStringContainsString( '<select id="cmm-menu-mode" name="s[menunav_mode]">', $sp );
		$this->assertMatchesRegularExpression( '/<option value="filter"\s+selected=/', $sp );
		$this->assertStringContainsString( 'id="cmm-menu-sticky" class="cmm-stick-switch" name="s[menunav_sticky]" value="1" >', $sp );
		$this->assertMatchesRegularExpression( '/<div class="cmm-dcc-dep cmm-stick-dep is-off">\s*.*?name="s\[menunav_offset\]\[d\]"/s', $sp );
		// Saved: the mode (a wrong one: filter), the switch, the space per screen (empty kept, at most 300).
		$r = CMM_Admin::sanitize_settings( array( 'menunav_mode' => 'anchor', 'menunav_sticky' => '1', 'menunav_offset' => array( 'd' => '500', 't' => '', 'm' => 'x' ) ) );
		$this->assertSame( array( 'anchor', 1, array( 'd' => '300', 't' => '', 'm' => '' ) ), array( $r['menunav_mode'], $r['menunav_sticky'], $r['menunav_offset'] ) );
		$r = CMM_Admin::sanitize_settings( array( 'menunav_mode' => 'x' ) );
		$this->assertSame( array( 'filter', 0 ), array( $r['menunav_mode'], $r['menunav_sticky'] ) );
	}

	public function test_choosing_a_menu_tabs() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		// The first card: the look of choosing a menu (tabs or pictures).
		$this->assertStringContainsString( 'Look of choosing a menu <span', $sp );
		$this->assertStringNotContainsString( 'Several menus on a page', $sp );
		// Two tiles, as Card view in Dish cards: Tabs (chosen by default) or Images; no list.
		$this->assertStringNotContainsString( '<select id="cmm-menus-nav"', $sp );
		$this->assertStringContainsString( '<fieldset class="cmm-field cmm-tilepick cmm-menusview">', $sp );
		$this->assertSame( 2, substr_count( $sp, 'class="cmm-menus-nav" name="s[menus_nav]"' ) );
		$this->assertMatchesRegularExpression( '/name="s\[menus_nav\]" value="tabs"\s+checked=/', $sp );
		$this->assertStringContainsString( '<span class="cmm-tilepick__label">Tabs</span>', $sp );
		$this->assertStringContainsString( '<span class="cmm-tilepick__label">Images</span>', $sp );
		$this->assertSame( 'images', CMM_Admin::sanitize_settings( array( 'menus_nav' => 'images' ) )['menus_nav'] );
		// The tabs' presets: five, the pills chosen; each with its little picture.
		$this->assertStringContainsString( 'Presets <span', $sp );
		$this->assertStringNotContainsString( 'Look of the tabs', $sp );
		$this->assertSame( 5, substr_count( $sp, 'name="s[tabs_style]"' ) );
		foreach ( array( 'buttons', 'underline', 'segmented', 'outline' ) as $k ) {
			$this->assertStringContainsString( 'name="s[tabs_style]" value="' . $k . '" >', $sp, $k );
			$this->assertStringContainsString( 'cmm-tabdemo cmm-tabdemo--' . $k, $sp, $k );
		}
		$this->assertStringContainsString( '"outline":{"gap":8', html_entity_decode( $sp ), 'The numbers of the outline for admin-cart.js.' );
		$this->assertStringContainsString( 'name="s[tabs_style]" value="pill"  checked=', $sp );
		// The category tabs and the filter buttons: the same five.
		$this->assertSame( 5, substr_count( $html, 'name="s[chips_style]"' ) );
		$this->assertSame( 5, substr_count( $html, 'name="s[filt_style]"' ) );
		$this->assertSame( count( cmm_tab_styles( 'filt' ) ), count( cmm_tab_styles() ) );
		// As Dish cards: Arrangement, its fields 4 in a row; then Content of the menu tabs, Photo and Typography in tabs.
		$this->assertStringContainsString( 'Arrangement <span', $sp );
		$this->assertStringNotContainsString( '>Alignment <span', $sp );
		$before = substr( $sp, 0, strpos( $sp, 'name="s[tabs_align][d]"' ) );
		$this->assertStringStartsWith( '<div class="cmm-sizegrid cmm-sizegrid--4">', substr( $before, strrpos( $before, '<div class="cmm-sizegrid' ) ) );
		$order = array( 'Presets <span', 'Arrangement <span', 'Content of the menu tabs <span', 'id="cmm-ttab-img"', 'id="cmm-ttab-typo"', 'id="cmm-tsub-img"', 'name="s[menunav_pics][d]"', 'name="s[menunav_img][d]"', 'id="cmm-tsub-typo"', 'name="s[tabs_font]"', 'name="s[tabs_font_size][d]"', 'name="s[tabs_box]"' );
		$at = -1;
		foreach ( $order as $needle ) {
			$pos = strpos( $sp, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/id="cmm-tsub-typo" role="tabpanel" aria-labelledby="cmm-ttab-typo" hidden>/', $sp );
		// The picture's fields 4 in a row; one Typography and one picture card for the tabs.
		$before = substr( $sp, 0, strpos( $sp, 'name="s[menunav_img][d]"' ) );
		$this->assertStringStartsWith( '<div class="cmm-sizegrid cmm-sizegrid--4">', substr( $before, strrpos( $before, '<div class="cmm-sizegrid' ) ) );
		$this->assertSame( 1, substr_count( $sp, 'name="s[tabs_font]"' ) );
		// Photo: the switch on each screen by the title (the screen icons), as Menu → Photo; its fields while on.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertSame( 1, substr_count( $sp, 'type="checkbox" class="cmm-tp-show" name="s[menunav_pics][' . $dev . ']"' ), $dev );
		}
		$photo = substr( $sp, strpos( $sp, 'id="cmm-tsub-img"' ) );
		$photo = substr( $photo, 0, strpos( $photo, 'id="cmm-tsub-typo"' ) );
		$this->assertStringContainsString( '<h3 class="cmm-label-row cmm-dmc-head">', $photo );
		$this->assertStringContainsString( 'cmm-devices', $photo );
		$this->assertStringContainsString( '<div class="cmm-tp-more" hidden>', $photo );
		$this->assertStringNotContainsString( '> Image</label>', $photo );
		$this->assertMatchesRegularExpression( '/class="cmm-tp-show" name="s\[menunav_pics\]\[d\]" value="1" aria-label="Photo – [^"]+"\s*> Photo<\/label>/', $photo );
		// Style of the menu tabs, as the other styles: the switch, the frame, Background-color, Border-style, Border-color
		// (greyed without a border), the shadow inside; no Background-color in Typography; no separate shadow card.
		$st = substr( $sp, strpos( $sp, 'Style of the menu choice tabs' ) );
		$st = substr( $st, 0, strpos( $st, 'cmm-menus-allimg' ) );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', substr( $sp, 0, strpos( $sp, 'cmm-menus-allimg' ) ) );
		$at = -1;
		foreach ( array( 'name="s[tabs_box]"', 'name="s[tabs_margin][d][0]"', 'name="s[tabs_bg]"', 'name="s[tabs_bg_hover]"', 'name="s[tabs_bg_active]"', 'name="s[tabs_border_style]"', 'name="s[tabs_bcolor]"', 'name="s[tabs_bcolor_active]"', 'class="cmm-mi-shadow"', 'name="s[tabs_shadow_x]"' ) as $needle ) {
			$pos = strpos( $st, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$typo = substr( $sp, strpos( $sp, 'id="cmm-tsub-typo"' ) );
		$typo = substr( $typo, 0, strpos( $typo, 'Style of the menu choice tabs' ) );
		// Its tab: Text; inside, as Menu → Name: one grid 4 in a row, Font-family first, Color (each state) last.
		$this->assertStringContainsString( 'data-sub="typo">Text</button>', $sp );
		$this->assertStringNotContainsString( 'cmm-typorow', $typo );
		$this->assertSame( 1, substr_count( $typo, 'class="cmm-sizegrid' ) );
		$this->assertStringContainsString( '<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">', $typo );
		$at = -1;
		foreach ( array( 'name="s[tabs_font]"', 'name="s[tabs_font_size][d]"', 'name="s[tabs_font_weight][d]"', 'name="s[tabs_transform][d]"', 'name="s[tabs_letter][d]"', 'name="s[tabs_color]"', 'name="s[tabs_color_hover]"', 'name="s[tabs_color_active]"' ) as $needle ) {
			$pos = strpos( $typo, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/<div class="cmm-field cmm-stateonly cmm-tabcolor" data-p="tabs" data-state="normal" data-key="color">\s*<div class="cmm-resp__head"><span>Color<\/span><\/div>/', $typo );
		$this->assertStringNotContainsString( 's[tabs_bg', $typo );
		$this->assertStringContainsString( 'name="s[tabs_color]"', $typo );
		$this->assertSame( 1, substr_count( $sp, 'name="s[tabs_shadow_x]"' ) );
		// Each colour in its state's wrapper, the field inside (the label over the swatch); the pill look has a border: not greyed.
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="normal">\s*<div class="cmm-field cmm-tabcolor" data-p="tabs" data-state="normal" data-key="bg">/', $st );
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="hover" hidden>\s*<div class="cmm-field cmm-bdep cmm-tabcolor" data-p="tabs" data-state="hover" data-key="bcolor">/', $st );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-tabs-border-style">', $st );
		// The category tabs: the same cards with their own names (Presets, Arrangement, Content: Photo and Text, Style).
		$cn = substr( $html, strpos( $html, '<div class="cmm-cats-tabs"' ) );
		$cn = substr( $cn, 0, strpos( $cn, 'id="cmm-cats-own"' ) );
		$this->assertStringNotContainsString( 'Alignment <span', $cn );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', $cn );
		$this->assertStringNotContainsString( '> Image</label>', $cn );
		$at = -1;
		foreach ( array( 'Presets <span', 'name="s[chips_style]" value="outline"', 'Arrangement <span', 'name="s[chips_align][d]"', 'Content of the category tabs <span', 'data-remember="cattabs"', 'id="cmm-chtab-img"', 'id="cmm-chsub-img"', 'class="cmm-tp-show" name="s[catnav_pics][d]"', 'name="s[cat_chip_img][d]"', 'name="s[cat_chip_shape][d]"', 'id="cmm-chsub-typo"', 'name="s[chips_font]"', 'name="s[chips_color_active]"', 'name="s[chips_box]"', 'Style of the category choice tabs', 'name="s[chips_margin][d][0]"', 'name="s[chips_bg]"', 'name="s[chips_border_style]"', 'name="s[chips_bcolor]"', 'class="cmm-mi-shadow"', 'name="s[chips_shadow_x]"' ) as $needle ) {
			$pos = strpos( $cn, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$ctypo = substr( $cn, strpos( $cn, 'id="cmm-chsub-typo"' ) );
		$ctypo = substr( $ctypo, 0, strpos( $ctypo, 'Style of the category choice tabs' ) );
		$this->assertStringContainsString( '<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">', $ctypo );
		$this->assertStringNotContainsString( 's[chips_bg', $ctypo, 'Its background: in its style.' );
		$this->assertStringContainsString( 'data-p="chips" data-state="normal" data-key="color"', $ctypo );
		$this->assertStringContainsString( '<label for="cmm-chips-border-style">', $cn );
		$this->assertSame( 1, substr_count( $cn, 'name="s[chips_shadow_x]"' ), 'No shadow card of its own.' );
		// The filter buttons: as the menu tabs – Presets, Arrangement, Content (Text only: no picture), Style (the
		// background and the shadow inside); none of the old cards.
		$fl = substr( $html, strpos( $html, 'id="cmm-subpanel-filters"' ) );
		$fl = substr( $fl, 0, strpos( $fl, 'id="cmm-subpanel-dishes"' ) );
		foreach ( array( 'Alignment <span', 'Margin, border, padding &amp; radius', '>Typography <span', 'Look of the buttons', 'cmm-typorow', 'id="cmm-flsub-img"', 's[filt_img' ) as $old ) {
			$this->assertStringNotContainsString( $old, $fl, $old );
		}
		$at = -1;
		foreach ( array( 'Presets <span', 'Arrangement <span', 'Content of the filter buttons <span', 'id="cmm-fltab-typo"', 'id="cmm-flsub-typo" role="tabpanel" aria-labelledby="cmm-fltab-typo">', 'name="s[filt_font]"', 'name="s[filt_color]"', 'name="s[filt_box]"', 'Style of the filter buttons', 'name="s[filt_bg]"', 'name="s[filt_border_style]"', 'name="s[filt_bcolor]"', 'name="s[filt_shadow_x]"' ) as $needle ) {
			$pos = strpos( $fl, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertSame( 1, substr_count( $fl, 'role="tab"' ), 'One tab: Text.' );
		$this->assertSame( 1, substr_count( $fl, 'name="s[filt_bg]"' ) );
		$this->assertSame( 1, substr_count( $fl, 'name="s[filt_shadow_x]"' ) );
	}
	public function test_choosing_a_menu_pictures() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		$pics = substr( $sp, strpos( $sp, 'cmm-menus-allimg' ) );
		// Presets: five (the name under the picture chosen); Placement only in the caption block; no overlay card; the old titles gone.
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_tile]"' ) );
		$this->assertSame( 5, substr_count( $pics, 'name="s[menus_preset]"' ) );
		$this->assertMatchesRegularExpression( '/class="cmm-menus-preset" name="s\[menus_preset\]" value="below"\s+checked=\'checked\'>/', $pics );
		foreach ( array( 'photo', 'dark', 'polaroid', 'outline' ) as $k ) {
			$this->assertStringContainsString( 'name="s[menus_preset]" value="' . $k . '" >', $pics, $k );
		}
		foreach ( array( 'Layout of the pictures', 'Size and shape', 'Margin, border, padding &amp; radius', '>Label <span', 'name="s[menus_shade_on]"' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $pics, $gone );
		}
		// The order: Presets, Arrangement (no aspect-ratio), Content of the menu choice pictures (the caption block first; Photo: aspect-ratio, the photo's corners, zoom), Picture for “All”, the style last.
		$order = array( '<h3>Presets</h3>', '<h3>Arrangement</h3>', 'name="s[menus_row][d]"', 'name="s[menus_gap][d]"', 'Content of the menu choice pictures <span', 'id="cmm-menus-lbl-block-tab"', 'id="cmm-menus-lbl-photo-tab"', 'id="cmm-menus-lbl-name-tab"', 'id="cmm-menus-lbl-count-tab"', 'id="cmm-menus-lbl-photo"', 'name="s[menus_ratio_w][d]"', 'name="s[menus_img_radius][d]"', 'name="s[menus_zoom]"', 'id="cmm-menus-lbl-block"', '<h3 class="cmm-label-row">Picture for “All”', 'name="s[menus_all_img]"', 'name="s[menus_box]"', 'Style of the menu choice pictures', 'name="s[menus_margin][d][0]"', 'name="s[menus_border_style]"', 'name="s[menus_border_color]"', 'class="cmm-mi-shadow"', 'name="s[menus_shadow_x]"' );
		$at    = -1;
		foreach ( $order as $needle ) {
			$pos = strpos( $pics, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_ratio_w][d]"' ) );
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_shadow_x]"' ) );
		// Zoom on hover: in Content → Photo; the picture for “All”: its own card, before the style.
		$this->assertSame( 2, substr_count( $pics, 'name="s[menus_zoom]"' ), 'The hidden 0 and the checkbox.' );
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_all_img]"' ) );
		$this->assertSame( 1, substr_count( $pics, '<h3 class="cmm-label-row">Picture for “All”' ) );
		$ph = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-photo"' ) );
		$ph = substr( $ph, 0, strpos( $ph, 'id="cmm-menus-lbl-block"' ) );
		$this->assertMatchesRegularExpression( '/<\/div>\s*<label class="cmm-choice"><input type="hidden" name="s\[menus_zoom\]"/', $ph );
		$this->assertStringNotContainsString( 'menus_all_img', $ph );
		// The caption block first: its tab chosen, its panel shown; the photo's hidden.
		$this->assertMatchesRegularExpression( '/id="cmm-menus-lbl-block-tab" aria-controls="cmm-menus-lbl-block" aria-selected="true"/', $pics );
		$this->assertStringContainsString( 'id="cmm-menus-lbl-block" aria-labelledby="cmm-menus-lbl-block-tab">', $pics );
		$this->assertStringContainsString( 'id="cmm-menus-lbl-photo" aria-labelledby="cmm-menus-lbl-photo-tab" hidden>', $pics );
		// The style: border-style and border-color in each state's wrapper, normal greyed without a border (none by default).
		$st = substr( $pics, strpos( $pics, 'Style of the menu choice pictures' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep is-off"><label for="cmm-menus-border-style">Border-style</label>', $st );
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="hover" hidden>\s*<p class="cmm-field"><label for="cmm-menus-border-style-hover">/', $st );
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="normal">\s*<div class="cmm-field cmm-bdep is-off">\s*<span class="cmm-boxset__label"><label>Border-color<\/label><\/span>/', $st );
		$this->assertStringNotContainsString( 'cmm-borderlook', $st );
		// Background-color (the caption's, each state) first in the style, then Border-style, Border-color; no longer in the caption block.
		$at = -1;
		foreach ( array( 'class="cmm-boxset__border"', 'name="s[menus_cap_bg]"', 'name="s[menus_cap_bg_hover]"', 'name="s[menus_cap_bg_active]"', 'name="s[menus_border_style]"', 'name="s[menus_border_color]"' ) as $needle ) {
			$pos = strpos( $st, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="normal">\s*<div class="cmm-field">\s*<span class="cmm-boxset__label"><label>Background-color<\/label><\/span>/', $st );
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_cap_bg]"' ) );
		// As the pictures look: the corners of Basics greyed (not filled in), the background the card's colour, the photo's corners the frame's.
		$this->assertMatchesRegularExpression( '/id="cmm-menus-radius-d-0"[^>]*value=""[^>]*placeholder="10"/', $st );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-margin-d-0"[^>]*value=""[^>]*placeholder="0"/', $st, 'Empty: the preset\'s, greyed.' );
		$this->assertStringContainsString( '<span class="cmm-color-pick" data-default="#f5f5f5" data-empty="1">' . "\n\t\t\t<input type=\"hidden\" class=\"cmm-color-pick__value\" name=\"s[menus_cap_bg]\"", $st );
		$this->assertMatchesRegularExpression( '/name="s\[menus_img_radius\]\[d\]"[^>]*placeholder="10"/', $pics );
		$block = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-block"' ) );
		$block = substr( $block, 0, strpos( $block, 'id="cmm-menus-lbl-name"' ) );
		$this->assertStringContainsString( 'name="s[menus_cap_valign]"', $block );
		// Show the number of dishes: first in its own tab (the tab always open), its fields only while on (not in Presets).
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_tile_count]"' ) );
		$this->assertStringNotContainsString( 'menus_tile_count', $block );
		$this->assertStringNotContainsString( 'data-shown-by="s[menus_tile_count]"', $pics );
		$cnt = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-count"' ) );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-lbl-count"[^>]*>\s*<label class="cmm-choice cmm-menus-count-on"><input type="checkbox" name="s\[menus_tile_count\]"/', $cnt );
		$this->assertStringContainsString( 'cmm-typo__grid cmm-menus-count-more"', $cnt );
		// As the dish cards' Arrangement: Placement (Default, under, on the photo), Kind (greyed under the photo), Vertical-align, the whole photo's colours.
		$at = -1;
		foreach ( array( '<select id="cmm-menus-place" class="cmm-menus-place" name="s[menus_tile]" data-preset="below">', '<option value="" ', '>Under the photo<', '>On the photo<', '<p class="cmm-field cmm-gov cmm-menus-kind is-off"><label for="cmm-menus-kind">Kind</label>', 'name="s[menus_shade]" data-preset="gradient" tabindex="-1"', '>Gradient<', '>Whole photo<', '>No overlay<', 'name="s[menus_cap_valign]"', '<div class="cmm-menus-ovlflat" hidden>', 'name="s[menus_overlay]"', 'name="s[menus_overlay_hover]"', 'name="s[menus_overlay_active]"' ) as $needle ) {
			$pos = strpos( $block, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/<option value=""\s+selected=\'selected\'>Default<\/option>/', $block );
		$this->assertMatchesRegularExpression( '/class="cmm-sizegrid cmm-sizegrid--4">\s*<p class="cmm-field"><label for="cmm-menus-place"/', $block );
		// On the photo, the whole photo: Kind on, its colours shown.
		$this->settings( array( 'menus_nav' => 'images', 'menus_tile' => 'bottom', 'menus_shade' => 'flat' ) );
		$b2 = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$b2 = substr( $b2, strpos( $b2, 'id="cmm-menus-lbl-block"' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-gov cmm-menus-kind"><label', $b2 );
		$this->assertStringContainsString( '<div class="cmm-menus-ovlflat">', $b2 );
		$this->assertMatchesRegularExpression( '/<option value="bottom"\s+selected=\'selected\'>On the photo/', $b2 );
		$this->settings( array( 'menus_tile' => '', 'menus_shade' => '' ) );
		$this->assertStringNotContainsString( 'menus_cap_align', $block, 'Text-align: the name\'s and the number\'s own.' );
		$this->assertStringNotContainsString( 'menus_cap_bg', $block );
		// The name and the number: as the other texts, 4 in a row; Text-align before Color; no Letter-spacing.
		foreach ( array( 'name' => 'cmm-menus-lbl-count"', 'count' => 'Style of the menu choice pictures' ) as $k => $end ) {
			$tab = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-' . $k . '"' ) );
			$tab = substr( $tab, 0, strpos( $tab, $end ) );
			$this->assertStringContainsString( 'class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid', $tab, $k );
			$this->assertStringNotContainsString( 'cmm-sizegrid--3', $tab, $k );
			$this->assertStringNotContainsString( 'Letter-spacing', $tab, $k );
			$this->assertStringNotContainsString( '_letter]', $tab, $k );
			$at = -1;
			foreach ( array( 'Font-family', 'Font-size', 'Font-weight', 'Text-transform', 'Font-style', 'Line-height', 'name="s[menus_' . $k . '_align][d]"', '<span>Color</span>' ) as $needle ) {
				$pos = strpos( $tab, $needle );
				$this->assertGreaterThan( $at, (int) $pos, $k . ': ' . $needle );
				$at = (int) $pos;
			}
		}
		// Saving the alignment: left, centre, right on each screen.
		$out = CMM_Admin::sanitize_settings( array( 'menus_name_align' => array( 'd' => 'center', 't' => 'middle', 'm' => 'end' ), 'menus_count_align' => array( 'd' => 'start' ) ) );
		$this->assertSame( array( 'd' => 'center', 't' => '', 'm' => 'end' ), $out['menus_name_align'] );
		$this->assertSame( 'start', $out['menus_count_align']['d'] );
		// The preset's values greyed in the empty fields; the five presets for admin-cart.js.
		$this->settings( array( 'menus_nav' => 'images', 'menus_preset' => 'polaroid' ) );
		$pp = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$pp = substr( $pp, strpos( $pp, 'id="cmm-subpanel-menus"' ) );
		$pp = substr( $pp, 0, strpos( $pp, 'id="cmm-subpanel-menu"' ) );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-padding-d-0"[^>]*value=""[^>]*placeholder="8"/', $pp );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-border-d-0"[^>]*placeholder="1"/', $pp );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-radius-d-0"[^>]*placeholder="4"/', $pp );
		$this->assertMatchesRegularExpression( '/name="s\[menus_img_radius\]\[d\]"[^>]*placeholder="2"/', $pp );
		$this->assertStringContainsString( 'data-preset-ratio="[1,1]"', $pp );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep">', $pp, 'Its border: Border-style and Border-color on.' );
		$this->assertMatchesRegularExpression( '/class="cmm-menus-preset" name="s\[menus_preset\]" value="polaroid"\s+checked/', $pp );
		preg_match( '/class="cmm-field cmm-tilepick cmm-menus-presets" data-presets="([^"]+)"/', $pp, $m );
		$looks = json_decode( html_entity_decode( $m[1] ), true );
		$this->assertSame( array( 'below', 'photo', 'dark', 'polaroid', 'outline' ), array_keys( $looks ) );
		$this->assertSame( array( 'bottom', 'flat', array( 1, 1 ) ), array( $looks['dark']['tile'], $looks['dark']['shade'], $looks['dark']['ratio'] ) );
		$this->assertSame( array( 8, 8, 8, 8 ), $looks['polaroid']['look']['padding'] );
		$this->settings( array( 'menus_preset' => 'below' ) );
		// The category pictures: the same cards, their own names (s[cats_…], ids cmm-cats-…), in the same order.
		$cn = substr( $html, strpos( $html, '<div id="cmm-cats-own"' ) );
		$cn = substr( $cn, 0, strpos( $cn, 'id="cmm-subpanel-cats"' ) );
		$this->assertSame( 5, substr_count( $cn, 'class="cmm-menus-preset" name="s[cats_preset]"' ) );
		$this->assertStringContainsString( '>Content of the menu choice pictures <span', $html );
		$this->assertStringNotContainsString( '>Content <span', $html );
		$at = -1;
		foreach ( array( 'Presets</h3>', 'Arrangement</h3>', '>Content of the category choice pictures <span', 'aria-label="Content of the category choice pictures"', 'id="cmm-cats-lbl-block-tab"', 'id="cmm-cats-lbl-photo-tab"', 'name="s[cats_ratio_w][d]"', 'name="s[cats_img_radius][d]"', 'name="s[cats_zoom]"', 'name="s[cats_tile]"', 'name="s[cats_shade]"', 'name="s[cats_name_align][d]"', 'name="s[cats_tile_count]"', 'name="s[cats_count_align][d]"', '<h3 class="cmm-label-row">Picture for “All”', 'name="s[cats_all_img]"', 'name="s[cats_box]"', 'Style of the category choice pictures', 'name="s[cats_cap_bg]"', 'name="s[cats_border_style]"', 'name="s[cats_border_color]"', 'class="cmm-mi-shadow"', 'name="s[cats_shadow]"' ) as $needle ) {
			$pos = strpos( $cn, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		foreach ( array( 'Layout of the pictures', 'Size and shape', 'Margin, border, padding &amp; radius', '>Label <span', 's[cats_shade_on]', 'name="s[cats_cap_align][d]"', 'name="s[cats_name_letter][d]"', 'cmm-typogrid', 'Style of the menu choice pictures', 'data-shown-by' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $cn, $gone );
		}
		$this->assertStringContainsString( 'id="cmm-cats-place" class="cmm-menus-place" name="s[cats_tile]"', $cn );
		$this->assertStringContainsString( 'data-prefix="cats"', $cn );
		$this->assertStringNotContainsString( 's[menus_', $cn );
		// Saving the photo's corners: px 0–200 on each screen.
		$this->assertSame( array( 'd' => '12', 't' => '', 'm' => '200' ), CMM_Admin::sanitize_settings( array( 'menus_img_radius' => array( 'd' => '12', 't' => 'x', 'm' => '900' ) ) )['menus_img_radius'] );
	}
}
