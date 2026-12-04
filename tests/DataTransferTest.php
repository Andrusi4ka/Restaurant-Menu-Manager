<?php
/**
 * Excel (CSV) import / export and the full backup.
 *
 * @package CateringMenuManager
 */

class DataTransferTest extends RMM_TestCase {

	public function set_up() {
		parent::set_up();
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
	}

	public function tear_down() {
		$this->set_static( 'CMM_I18n', 'context', 'site' );
		parent::tear_down();
	}

	/**
	 * A CSV file.
	 *
	 * @param string $text Content.
	 * @return string Path.
	 */
	protected function csv( $text ) {
		$path = wp_tempnam( 'rmm.csv' );
		file_put_contents( $path, $text ); // phpcs:ignore
		return $path;
	}

	public function test_export_rows() {
		$top  = $this->category( array( 'name' => 'Mains' ) );
		$sub  = $this->category( array( 'name' => 'Fish', 'parent_id' => $top ) );
		$a    = $this->dish( array( 'name' => 'Cod', 'category_id' => $sub, 'price' => '249.5', 'allergens' => 'fisk', 'diets' => 'glutenfree', 'badges' => 'new', 'price_from' => 1, 'available_from' => '2026-05-01' ) );
		$b    = $this->dish( array( 'name' => 'Soup' ) );
		$menu = $this->menu( array( 'name' => 'Dinner' ), array( $a => 199 ) );
		$rows = CMM_Import_Export::rows();
		$this->assertSame( 'ID', $rows[0][0] );
		$this->assertSame( 'Menu: Dinner', end( $rows[0] ) );
		$cod = $rows[1];
		$this->assertSame( array( $a, 'Mains', 'Fish', 'Cod' ), array_slice( $cod, 0, 4 ) );
		$this->assertSame( '249,5', $cod[6] );
		$this->assertSame( 'yes', $cod[9] );
		$this->assertSame( 'Fish', $cod[11] );
		$this->assertSame( 'Gluten-free, New', $cod[12] );
		$this->assertSame( '01.05.2026', $cod[14] );
		$this->assertSame( '199', end( $cod ) );
		$this->assertSame( '', end( $rows[2] ) );
		$this->assertCount( 2, CMM_Import_Export::rows( $menu ), 'One menu: only its dishes.' );
	}

	public function test_cells_cannot_hold_formulas() {
		$this->assertSame( "'=HYPERLINK(\"x\")", CMM_Import_Export::csv_cell( '=HYPERLINK("x")' ) );
		$this->assertSame( "'+1+2", CMM_Import_Export::csv_cell( '+1+2' ) );
		$this->assertSame( "'@SUM(A1)", CMM_Import_Export::csv_cell( '@SUM(A1)' ) );
		$this->assertSame( "'-cmd", CMM_Import_Export::csv_cell( '-cmd' ) );
		$this->assertSame( '-5', CMM_Import_Export::csv_cell( '-5' ), 'A number stays a number.' );
		$this->assertSame( '-5,5', CMM_Import_Export::csv_cell( '-5,5' ) );
		$this->assertSame( 'Soup', CMM_Import_Export::csv_cell( 'Soup' ) );
		$this->assertSame( '12', CMM_Import_Export::csv_cell( 12 ) );
		$this->assertSame( '', CMM_Import_Export::csv_cell( null ) );
		$this->assertSame( '=x', CMM_Import_Export::csv_value( "'=x" ) );
		$this->assertSame( "'quoted'", CMM_Import_Export::csv_value( "'quoted'" ) );
	}

	public function test_import_creates_and_updates() {
		$existing = $this->dish( array( 'name' => 'Soup', 'price' => 10 ) );
		$file     = "ID;Category;Subcategory;Name;Price;Price unit;From price;Allergens;Labels;Hidden;Season from;Menu: Lunch;Menu: New one\n"
			. "$existing;;;Soup;99,50;per kg;yes;Egg, Milk;Vegan, Popular;no;01.06.2026;yes;\n"
			. ";Mains;Fish;'=Cod;120;;no;fisk;;ja;;150;x\n"
			. ";;;;;;;;;;;;\n";
		$result = CMM_Import_Export::import_file( $this->csv( "\xEF\xBB\xBF" . $file ) );
		$this->assertSame( array( 'created' => 1, 'updated' => 1, 'skipped' => 0 ), $result );

		$soup = CMM_DB::dish( $existing );
		$this->assertSame( 99.5, $soup['price'] );
		$this->assertSame( 'kg', $soup['price_unit'] );
		$this->assertSame( 1, $soup['price_from'] );
		$this->assertSame( array( 'egg', 'melk' ), $soup['allergens'] );
		$this->assertSame( array( 'vegan', 'vegetarian' ), $soup['diets'] );
		$this->assertSame( array( 'popular' ), $soup['badges'] );
		$this->assertSame( '2026-06-01', $soup['available_from'] );

		$all = CMM_DB::dishes();
		$cod = end( $all );
		$this->assertSame( '=Cod', $cod['name'], 'The apostrophe of the export is taken off.' );
		$this->assertSame( 1, $cod['is_hidden'] );
		$this->assertSame( 'Fish', CMM_DB::category( $cod['category_id'] )['name'] );

		$menus = array_column( CMM_DB::menus(), null, 'name' );
		$this->assertArrayHasKey( 'New one', $menus );
		$this->assertSame( array( $existing => null, $cod['id'] => 150.0 ), CMM_DB::menu_items( $menus['Lunch']['id'] ) );
		$this->assertSame( array( $cod['id'] => null ), CMM_DB::menu_items( $menus['New one']['id'] ), '“x” means yes.' );
	}

	public function test_import_in_add_mode_and_the_old_menus_column() {
		$this->dish( array( 'name' => 'Soup' ) );
		$result = CMM_Import_Export::import_file( $this->csv( "Name,Menus,Price\nSoup,Lunch | Dinner,5\n" ), 'add' );
		$this->assertSame( 1, $result['created'] );
		$this->assertCount( 2, CMM_DB::dishes() );
		$this->assertCount( 2, CMM_DB::menus() );
	}

	public function test_import_problems() {
		$this->assertArrayHasKey( 'error', CMM_Import_Export::import_file( $this->csv( '' ) ) );
		$this->assertArrayHasKey( 'error', CMM_Import_Export::import_file( $this->csv( "Price;Unit\n1;2\n" ) ) );
		// Older Excel saves Windows-1252.
		CMM_Import_Export::import_file( $this->csv( "Name\tPrice\nCr\xE8me br\xFBl\xE9e\t5\n" ) );
		$this->assertSame( 'Crème brûlée', CMM_DB::dishes()[0]['name'] );
	}

	public function test_export_and_import_need_access() {
		$this->expectException( WPDieException::class );
		CMM_Import_Export::export();
	}

	public function test_import_without_a_file_goes_back_with_a_message() {
		$uid = $this->as_admin();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_import' );
		$to = $this->redirect_of( array( 'CMM_Import_Export', 'import' ) );
		$this->assertStringContainsString( 'page=cmm-menus', $to );
		$this->assertArrayHasKey( 'error', get_transient( 'cmm_import_result_' . $uid ) );
	}

	public function test_backup_and_restore() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$img  = $this->image();
		$cat  = $this->category( array( 'image_id' => $img ) );
		$dish = $this->dish( array( 'category_id' => $cat, 'image_id' => $img, 'addons' => array( array( 'name' => 'Cheese', 'price' => 5 ) ) ) );
		$menu = $this->menu( array( 'settings' => array( 'image_id' => $img, 'min_order_amount' => 100 ) ), array( $dish => null ) );
		$this->settings(
			array(
				'currency'   => 'NOK',
				'menus_cols' => array( 'd' => 3, 't' => 2, 'm' => 1 ),
				'icon_mode'  => array( 'egg' => 'none' ),
			)
		);
		$zip = wp_tempnam( 'rmm.zip' );
		$this->assertTrue( CMM_Backup::build( $zip ) );

		// Everything changed, then restored.
		CMM_DB::delete_dish( $dish );
		$this->dish( array( 'name' => 'Other' ) );
		$this->settings( array( 'currency' => 'EUR', 'menus_cols' => array( 'd' => 6, 't' => 6, 'm' => 6 ) ) );

		$r = CMM_Backup::restore_file( $zip );
		$this->assertSame( 1, $r['dishes'] );
		$this->assertSame( 1, $r['photos'] );
		$this->assertSame( 0, $r['new_photos'], 'The same photo on the same site is kept.' );
		$d = CMM_DB::dish( $dish );
		$this->assertSame( 'Soup', $d['name'] );
		$this->assertSame( $img, $d['image_id'] );
		$this->assertSame( 'Cheese', $d['addons'][0]['name'] );
		$m = CMM_DB::menu( $menu );
		$this->assertSame( $img, $m['image_id'], 'The menu picture is in the backup too.' );
		$this->assertEquals( 100, $m['settings']['min_order_amount'] );
		$s = cmm_settings();
		$this->assertSame( 'NOK', $s['currency'] );
		$this->assertEquals( array( 'd' => 3, 't' => 2, 'm' => 1 ), $s['menus_cols'], 'Settings that are lists are restored too.' );
		$this->assertSame( array( 'egg' => 'none' ), $s['icon_mode'] );
	}

	public function test_restore_on_another_site_adds_the_photos() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$this->as_admin();
		$img  = $this->image();
		update_post_meta( $img, '_wp_attachment_image_alt', 'A soup' );
		$dish = $this->dish( array( 'image_id' => $img ) );
		$zip  = wp_tempnam( 'rmm.zip' );
		CMM_Backup::build( $zip );
		wp_delete_attachment( $img, true ); // Not on this site.

		$r = CMM_Backup::restore_file( $zip );
		$this->assertSame( 1, $r['new_photos'] );
		$new = CMM_DB::dish( $dish )['image_id'];
		$this->assertNotSame( $img, $new );
		$this->assertTrue( wp_attachment_is_image( $new ) );
		$this->assertSame( 'A soup', get_post_meta( $new, '_wp_attachment_image_alt', true ) );
	}

	public function test_restore_cleans_what_it_reads() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$data = array(
			'format'   => CMM_Backup::FORMAT,
			'version'  => CMM_Backup::VERSION,
			'settings' => array( 'currency' => '<b>kr</b>', 'unknown' => 1, 'menus_cols' => 'not a list', 'icon_img' => array( 'egg' => array( 'deep' => array( 'x' => '<i>1</i>' ) ) ) ),
			'tables'   => array(
				'dishes' => array( array( 'id' => 5, 'name' => '<script>x</script>Soup', 'addons' => '[{"name":"<b>A</b>","price":"x"}]', 'image_id' => 77, 'evil' => 1 ) ),
				'menus'  => array( array( 'id' => 3, 'name' => 'M', 'slug' => 'm', 'settings' => '{"image_id":77,"discounts":"bad","other":1}' ) ),
			),
		);
		$zip  = new ZipArchive();
		$path = wp_tempnam( 'rmm.zip' );
		$zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		$zip->addFromString( 'backup.json', wp_json_encode( $data ) );
		$zip->close();

		$r = CMM_Backup::restore_file( $path );
		$this->assertSame( 1, $r['dishes'] );
		$d = CMM_DB::dish( 5 );
		$this->assertSame( 'Soup', $d['name'] );
		$this->assertSame( array( array( 'name' => 'A', 'price' => 0, 'per' => 'unit' ) ), $d['addons'] );
		$this->assertSame( 0, $d['image_id'], 'A photo not in the backup is not kept.' );
		$m = CMM_DB::menu( 3 );
		$this->assertSame( 0, $m['image_id'] );
		$this->assertSame( array(), $m['settings']['discounts'] );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( 'kr', $s['currency'] );
		$this->assertArrayNotHasKey( 'unknown', $s );
		$this->assertArrayNotHasKey( 'menus_cols', $s );
		$this->assertSame( array( 'egg' => array( 'deep' => array( 'x' => '1' ) ) ), $s['icon_img'] );
	}

	/**
	 * A published post of a type (a WPForms form or a page).
	 *
	 * @param string $type  Post type.
	 * @param string $title Title.
	 * @return int
	 */
	protected function post_of( $type, $title ) {
		if ( ! post_type_exists( 'wpforms' ) ) {
			register_post_type( 'wpforms' );
		}
		return self::factory()->post->create( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $title ) );
	}

	/**
	 * A backup ZIP made by hand.
	 *
	 * @param array $data backup.json.
	 * @return string Path.
	 */
	protected function backup_zip( $data ) {
		$zip  = new ZipArchive();
		$path = wp_tempnam( 'rmm.zip' );
		$zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		$zip->addFromString( 'backup.json', wp_json_encode( $data ) );
		$zip->close();
		return $path;
	}

	public function test_a_backup_of_only_the_dishes_does_not_change_the_look() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$dish = $this->dish( array( 'name' => 'Soup' ) );
		$this->settings( array( 'accent_color' => '#111111' ) );
		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Handlekurv' ) );
		$zip = wp_tempnam( 'rmm.zip' );
		$this->assertTrue( CMM_Backup::build( $zip, false ) );

		$z = new ZipArchive();
		$z->open( $zip );
		$data = json_decode( $z->getFromName( 'backup.json' ), true );
		$z->close();
		$this->assertSame( 'data', $data['parts'] );
		$this->assertArrayNotHasKey( 'settings', $data );
		$this->assertArrayNotHasKey( 'texts', $data );
		$this->assertArrayNotHasKey( 'links', $data );
		$this->assertCount( 1, $data['tables']['dishes'] );

		// Another look and other dishes here; the restore brings the dishes back, the look stays.
		CMM_DB::delete_dish( $dish );
		$this->settings( array( 'accent_color' => '#222222' ) );
		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Other' ) );
		$r = CMM_Backup::restore_file( $zip );
		$this->assertSame( 1, $r['dishes'] );
		$this->assertTrue( $r['kept'] );
		$this->assertSame( array(), $r['notes'], 'No note about missing texts.' );
		$this->assertSame( 'Soup', CMM_DB::dish( $dish )['name'] );
		$this->assertSame( '#222222', cmm_settings()['accent_color'] );
		$this->assertSame( array( CMM_Texts::key( 'Cart' ) => 'Other' ), get_option( 'cmm_texts' ) );
	}

	public function test_a_full_backup_restored_keeping_the_settings_of_this_site() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$dish = $this->dish( array( 'name' => 'Soup' ) );
		$this->settings( array( 'accent_color' => '#111111' ) );
		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Handlekurv' ) );
		$zip = wp_tempnam( 'rmm.zip' );
		CMM_Backup::build( $zip );

		CMM_DB::delete_dish( $dish );
		$this->settings( array( 'accent_color' => '#222222' ) );
		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Other' ) );
		$r = CMM_Backup::restore_file( $zip, true );
		$this->assertTrue( $r['kept'] );
		$this->assertSame( 'Soup', CMM_DB::dish( $dish )['name'] );
		$this->assertSame( '#222222', cmm_settings()['accent_color'] );
		$this->assertSame( array( CMM_Texts::key( 'Cart' ) => 'Other' ), get_option( 'cmm_texts' ) );

		// Without keeping: the look of the file.
		$r = CMM_Backup::restore_file( $zip );
		$this->assertFalse( $r['kept'] );
		$this->assertSame( '#111111', cmm_settings()['accent_color'] );
	}

	public function test_the_backup_keeps_the_texts() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Handlekurv', CMM_Texts::key( 'Add' ) => 'Legg til' ) );
		$zip = wp_tempnam( 'rmm.zip' );
		$this->assertTrue( CMM_Backup::build( $zip ) );

		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Other' ) );
		$r = CMM_Backup::restore_file( $zip );
		$this->assertSame( 2, $r['texts'] );
		$this->assertSame( array(), $r['notes'] );
		$this->assertSame(
			array( CMM_Texts::key( 'Cart' ) => 'Handlekurv', CMM_Texts::key( 'Add' ) => 'Legg til' ),
			get_option( 'cmm_texts' )
		);
	}

	public function test_the_order_form_and_cart_page_only_when_they_are_on_this_site() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$form = $this->post_of( 'wpforms', 'Catering order' );
		$page = $this->post_of( 'page', 'Cart' );
		$this->settings( array( 'order_form_id' => $form, 'cart_page_id' => $page ) );
		$zip = wp_tempnam( 'rmm.zip' );
		CMM_Backup::build( $zip );

		// The same website: both are kept.
		$this->settings( array( 'order_form_id' => 0, 'cart_page_id' => 0 ) );
		$r = CMM_Backup::restore_file( $zip );
		$this->assertSame( array(), $r['notes'] );
		$this->assertSame( $form, cmm_settings()['order_form_id'] );
		$this->assertSame( $page, cmm_settings()['cart_page_id'] );

		// Another website: neither is here, the ones chosen here stay.
		wp_delete_post( $form, true );
		wp_delete_post( $page, true );
		$other = $this->post_of( 'wpforms', 'Contact' );
		$this->settings( array( 'order_form_id' => $other, 'cart_page_id' => 0 ) );
		$r = CMM_Backup::restore_file( $zip );
		$this->assertSame( $other, cmm_settings()['order_form_id'] );
		$this->assertSame( 0, cmm_settings()['cart_page_id'] );
		$this->assertCount( 2, $r['notes'] );
		$this->assertStringContainsString( '“Catering order”', $r['notes'][0] );
		$this->assertStringContainsString( '“Contact”', $r['notes'][0] );
		$this->assertStringContainsString( '“Cart”', $r['notes'][1] );

		// The same title under another id is taken.
		$moved = $this->post_of( 'wpforms', 'Catering order' );
		$r     = CMM_Backup::restore_file( $zip );
		$this->assertSame( $moved, cmm_settings()['order_form_id'] );
		$this->assertCount( 1, $r['notes'], 'Only the cart page is missing now.' );
	}

	public function test_a_post_with_the_same_id_but_another_title_is_not_taken() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$form = $this->post_of( 'wpforms', 'Contact' );
		$this->settings( array( 'order_form_id' => 0 ) );
		$path = $this->backup_zip(
			array(
				'format'   => CMM_Backup::FORMAT,
				'version'  => CMM_Backup::VERSION,
				'settings' => array( 'order_form_id' => $form ),
				'links'    => array( 'order_form_id' => array( 'id' => $form, 'title' => 'Form of another website' ) ),
				'texts'    => array(),
				'tables'   => array( 'dishes' => array() ),
			)
		);
		$r = CMM_Backup::restore_file( $path );
		$this->assertSame( 0, cmm_settings()['order_form_id'] );
		$this->assertCount( 1, $r['notes'] );
		$this->assertStringContainsString( 'Choose the order form', $r['notes'][0] );
	}

	public function test_an_older_backup_without_texts_and_links() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$form = $this->post_of( 'wpforms', 'Order' );
		$page = $this->post_of( 'page', 'Our cart' );
		CMM_Texts::save( array( CMM_Texts::key( 'Cart' ) => 'Handlekurv' ) );
		$this->settings( array( 'cart_page_id' => $page ) );
		$path = $this->backup_zip(
			array(
				'format'   => CMM_Backup::FORMAT,
				'version'  => 1,
				'settings' => array( 'currency' => 'NOK', 'order_form_id' => $form, 'cart_page_id' => 999999 ),
				'tables'   => array( 'dishes' => array() ),
			)
		);
		$r = CMM_Backup::restore_file( $path );
		$this->assertNull( $r['texts'] );
		$this->assertSame( array( CMM_Texts::key( 'Cart' ) => 'Handlekurv' ), get_option( 'cmm_texts' ), 'The texts stay.' );
		$this->assertSame( $form, cmm_settings()['order_form_id'], 'Its id is here: kept.' );
		$this->assertSame( $page, cmm_settings()['cart_page_id'], 'Not here: the one chosen here stays.' );
		$this->assertCount( 2, $r['notes'] );
		$this->assertStringContainsString( '#999999', $r['notes'][0] );
		$this->assertStringContainsString( 'no texts', $r['notes'][1] );
	}

	public function test_restore_refuses_other_files() {
		if ( ! class_exists( 'ZipArchive' ) ) {
			$this->markTestSkipped( 'No zip extension.' );
		}
		$this->assertArrayHasKey( 'error', CMM_Backup::restore_file( $this->csv( 'not a zip' ) ) );
		$zip  = new ZipArchive();
		$path = wp_tempnam( 'rmm.zip' );
		$zip->open( $path, ZipArchive::CREATE | ZipArchive::OVERWRITE );
		$zip->addFromString( 'backup.json', wp_json_encode( array( 'format' => CMM_Backup::FORMAT, 'version' => CMM_Backup::VERSION + 1, 'tables' => array( 'dishes' => array() ) ) ) );
		$zip->close();
		$this->assertStringContainsString( 'newer version', CMM_Backup::restore_file( $path )['error'] );
		$this->assertTrue( CMM_Backup::available() );
		$this->assertNull( CMM_Backup::take_result() );
	}
}
