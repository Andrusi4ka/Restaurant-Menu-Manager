<?php
/**
 * Admin screens: the shortcodes, the admin menu, the assets and the pages (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminPagesTest extends RMM_Admin_TestCase {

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

	public function test_why_a_category_has_no_shortcode_of_dishes() {
		$loose  = $this->category( array( 'name' => 'Loose' ) );
		$set    = $this->category( array( 'name' => 'Only in a set' ) );
		$hidden = $this->category( array( 'name' => 'Off', 'is_hidden' => 1 ) );
		$this->dish( array( 'name' => 'Bread', 'category_id' => $loose ) );
		$this->dish( array( 'name' => 'Ham', 'category_id' => $hidden ) );
		$cake = $this->dish( array( 'name' => 'Cake', 'category_id' => $set ) );
		$this->menu( array( 'name' => 'Set', 'menu_type' => 'fixed', 'fixed_price' => 300 ), array( $cake => null ) );

		$menus = CMM_DB::menus();
		list( $rows, $in_menus ) = $this->call( 'CMM_Admin', 'sc_cat_rows', array( $menus ) );
		$why = array();
		foreach ( $this->call( 'CMM_Admin', 'sc_cat_rest', array( $rows, CMM_DB::dishes(), $in_menus ) ) as $r ) {
			$why[ (int) $r[0]['id'] ] = $r[4];
		}
		$this->assertStringStartsWith( 'In no menu', $why[ $loose ] );
		$this->assertStringStartsWith( 'Only in a complex menu', $why[ $set ] );
		$this->assertStringStartsWith( 'Hidden', $why[ $hidden ] );
	}

	public function test_several_menus_on_one_page() {
		$a = $this->menu( array( 'name' => 'Breakfast' ) );
		$this->assertStringNotContainsString( 'id="cmm-sc-several"', $this->out( array( 'CMM_Admin', 'page_settings' ) ), 'One menu: nothing to choose.' );
		$b    = $this->menu( array( 'name' => 'Lunch' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertSame( 1, preg_match( '/id="cmm-sc-several">(.*?)<\/table>/s', $html, $m ) );
		$this->assertStringContainsString( 'data-copy="[cmm_menus]"', $m[1] );
		$this->assertMatchesRegularExpression( '/data-copy="\[cmm_menus menus=&quot;(' . $a . ',' . $b . '|' . $b . ',' . $a . ')&quot;\]"/', $m[1] );
		$this->assertStringContainsString( '<code>[cmm_menus menus="…"]</code>', $html, 'In the Reference.' );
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
		// In no menu: listed after the others with what is missing, its name to copy, no shortcode of dishes.
		$this->assertMatchesRegularExpression( '/<span>Nothing here<\/span><\/span><\/td>\s*<td>–<\/td>\s*<td class="cmm-sc-num">0<\/td>.*?<span class="cmm-hint">No dishes to show/s', $cats[1] );
		$this->assertStringContainsString( 'data-copy="[cmm_category id=&quot;' . $empty . '&quot; show=&quot;name&quot;]"', $cats[1] );
		$this->assertStringNotContainsString( 'category=&quot;' . $empty . '&quot;', $cats[1] );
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
}
