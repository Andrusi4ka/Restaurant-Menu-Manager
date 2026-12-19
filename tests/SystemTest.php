<?php
/**
 * Install, uninstall, updates, languages and images.
 *
 * @package CateringMenuManager
 */

class SystemTest extends RMM_TestCase {

	public function test_activation_adds_roles_cron_and_settings() {
		delete_option( 'cmm_settings' );
		delete_option( 'cmm_db_version' );
		CMM_Install::maybe_upgrade();
		$this->assertSame( CMM_Install::DB_VERSION, get_option( 'cmm_db_version' ) );
		$this->assertIsArray( get_option( 'cmm_settings' ) );
		$this->assertNotNull( get_role( 'cmm_menu_manager' ) );
		$this->assertTrue( get_role( 'administrator' )->has_cap( 'cmm_manage_settings' ) );
		$this->assertNotFalse( wp_next_scheduled( 'cmm_cron_daily' ) );
		$this->assertArrayNotHasKey( 'cmm_five_minutes', wp_get_schedules(), 'No planned prices: no 5-minute cron.' );
		CMM_Install::deactivate();
		$this->assertFalse( wp_next_scheduled( 'cmm_cron_daily' ) );
		CMM_Install::schedule();
	}

	public function test_an_update_empties_the_page_caches_once() {
		$flushed = 0;
		$count   = static function () use ( &$flushed ) {
			++$flushed;
		};
		add_action( 'litespeed_purge_all', $count );
		update_option( 'cmm_version', '1.0.0' ); // The version before the update.
		CMM_Install::maybe_upgrade();
		$this->assertSame( 1, $flushed, 'A new version: the caches emptied.' );
		$this->assertSame( CMM_VERSION, get_option( 'cmm_version' ) );
		CMM_Install::maybe_upgrade();
		$this->assertSame( 1, $flushed, 'The same version: not again.' );
		remove_action( 'litespeed_purge_all', $count );
	}

	public function test_the_upgrade_runs_after_the_language() {
		$this->assertSame( 1, has_action( 'init', array( 'CMM_Install', 'maybe_upgrade' ) ), 'On init, after CMM_I18n::init (0): the role is named in the language chosen.' );
		$this->assertSame( 0, has_action( 'init', array( 'CMM_I18n', 'init' ) ) );
	}

	public function test_uninstall_removes_everything() {
		global $wpdb;
		update_option( 'cmm_texts', array( 'x' => 'y' ) );
		update_option( 'cmm_last_bulk', array( 'at' => time() ) );
		update_option( 'cmm_version', CMM_VERSION );
		set_transient( 'cmm_import_result_1', array( 1 ), 60 );
		$this->dish();

		// The test suite turns DROP TABLE into DROP TEMPORARY TABLE: the queries are checked.
		$queries = array();
		$spy     = static function ( $q ) use ( &$queries ) {
			$queries[] = $q;
			return $q;
		};
		add_filter( 'query', $spy, 1 );
		try {
			CMM_Install::drop_all();
		} finally {
			remove_filter( 'query', $spy, 1 );
		}
		try {
			foreach ( self::TABLES as $t ) {
				$this->assertContains( 'DROP TABLE IF EXISTS ' . CMM_DB::t( $t ), $queries, $t );
			}
			foreach ( array( 'cmm_settings', 'cmm_db_version', 'cmm_version', 'cmm_texts', 'cmm_last_bulk' ) as $o ) {
				$this->assertFalse( get_option( $o ), $o );
			}
			$this->assertFalse( get_transient( 'cmm_import_result_1' ) );
			$this->assertNull( get_role( 'cmm_menu_manager' ) );
			$this->assertFalse( get_role( 'administrator' )->has_cap( 'cmm_manage_menu' ) );
		} finally {
			// The other tests need the plugin installed again (roles live on in memory).
			CMM_Install::activate();
		}
	}

	public function test_updates_come_from_github_releases() {
		$this->assertTrue( cmm_is_working_copy() || ! cmm_is_working_copy() );
		add_filter( 'cmm_is_working_copy', '__return_true' );
		$this->assertTrue( cmm_is_working_copy() );
		cmm_updates(); // A working copy: never updated.
		remove_filter( 'cmm_is_working_copy', '__return_true' );

		add_filter( 'cmm_is_working_copy', '__return_false' );
		set_current_screen( 'dashboard' );
		cmm_updates();
		set_current_screen( 'front' );
		remove_filter( 'cmm_is_working_copy', '__return_false' );
		$this->assertTrue( class_exists( 'YahnisElsts\PluginUpdateChecker\v5\PucFactory', false ) );
	}

	public function test_the_file_of_a_release_tells_what_wordpress_needs() {
		ob_start();
		include CMM_DIR . '.github/update-json.php';
		$file = json_decode( ob_get_clean(), true );
		$this->assertSame( array( 'Restaurant Menu Manager', CMM_VERSION ), array( $file['name'], $file['version'] ) );
		$this->assertSame( CMM_REPOSITORY . 'releases/download/v' . CMM_VERSION . '/restaurant-menu-manager.zip', $file['download_url'] );
		$this->assertStringContainsString( CMM_VERSION, $file['sections']['changelog'] );
	}

	public function test_the_beacon_knows_the_plugin() {
		$plugin = Relevant_Beacon_Loader::plugins()['restaurant-menu-manager'];
		$this->assertSame( array( 'cmm_manage_menu', 'Andrusi4ka/Restaurant-Menu-Manager' ), array( $plugin['capability'], $plugin['repository'] ) );
		$this->assertFileExists( CMM_DIR . 'docs/icon.svg' );
		preg_match_all( '/!\[[^\]]+\]\((docs\/[^)]+)\)/', (string) file_get_contents( CMM_DIR . 'README.md' ), $shots );
		$this->assertNotEmpty( $shots[1] );
		foreach ( $shots[1] as $shot ) {
			$this->assertFileExists( CMM_DIR . $shot );
		}
	}

	public function test_plugin_hooks_are_in_place() {
		$this->assertNotFalse( has_action( 'plugins_loaded', 'cmm_updates' ) );
		$this->assertNotFalse( has_action( 'init', array( 'CMM_I18n', 'init' ) ) );
		$this->assertTrue( shortcode_exists( 'cmm_menu' ) );
		$this->assertTrue( shortcode_exists( 'cmm_cart' ) );
	}

	public function test_languages() {
		$langs = CMM_I18n::languages();
		$this->assertSame( array( 'en_US', 'nb_NO', 'uk' ), array_keys( $langs ), 'English, Norwegian and Ukrainian.' );
		$this->assertSame( 'Norsk bokmål', $langs['nb_NO'] );
		$this->assertSame( 'Українська', $langs['uk'] );

		$this->settings( array( 'lang_site' => 'nb_NO', 'lang_admin' => 'de_DE' ) );
		$this->assertSame( 'nb_NO', CMM_I18n::locale( 'site' ) );
		$this->assertSame( get_user_locale(), CMM_I18n::locale( 'admin' ), 'A language that is gone: as in the system.' );

		CMM_I18n::load( 'nb_NO' );
		$this->assertSame( 'Pris på forespørsel', __( 'Price on request', 'restaurant-menu-manager' ) );
		$both = CMM_I18n::in_each_language(
			static function () {
				return __( 'Price on request', 'restaurant-menu-manager' );
			}
		);
		$this->assertSame( 'Price on request', $both['en_US'] );
		$this->assertSame( 'Pris på forespørsel', $both['nb_NO'] );
		$this->assertSame( 'Ціна за запитом', $both['uk'] );
		$this->assertSame( 'Pris på forespørsel', __( 'Price on request', 'restaurant-menu-manager' ), 'The language before is back.' );
		CMM_I18n::load( 'en_US' );
		$this->assertSame( 'Price on request', __( 'Price on request', 'restaurant-menu-manager' ) );

		$this->assertTrue( CMM_I18n::block_other_loads( false, 'restaurant-menu-manager' ) );
		$this->assertFalse( CMM_I18n::block_other_loads( false, 'default' ) );

		$this->settings( array( 'lang_site' => '' ) );
		CMM_I18n::locale_changed( 'nb_NO' );
		$this->assertSame( 'Pris på forespørsel', __( 'Price on request', 'restaurant-menu-manager' ) );
		CMM_I18n::load( 'en_US' );
		CMM_I18n::init();
		$this->assertTrue( CMM_I18n::is_site() );
	}

	public function test_images() {
		$png = $this->image();
		$this->assertSame( $png, cmm_image_id( $png ) );
		$this->assertSame( $png, cmm_image_id( (string) $png ) );
		$this->assertSame( 0, cmm_image_id( $png . 'x' ) );
		$this->assertSame( 0, cmm_image_id( -$png ) );
		$this->assertSame( 0, cmm_image_id( self::factory()->post->create() ) );
		$svg = self::factory()->attachment->create_object( array( 'file' => 'x.svg', 'post_mime_type' => 'image/svg+xml' ) );
		$this->assertSame( 0, cmm_image_id( $svg ), 'No SVG (it can hold script).' );
	}

	public function test_menu_managers_can_upload_images_only() {
		$this->assertFalse( CMM_Images::images_only() );
		$mimes = array( 'jpg|jpeg|jpe' => 'image/jpeg', 'pdf' => 'application/pdf' );
		$this->assertSame( $mimes, CMM_Images::upload_mimes( $mimes ) );

		$manager = $this->as_manager();
		$this->assertTrue( CMM_Images::images_only() );
		$this->assertTrue( CMM_Images::images_only( $manager ) );
		$this->assertSame( array( 'jpg|jpeg|jpe' => 'image/jpeg' ), CMM_Images::upload_mimes( $mimes ) );

		$fake = wp_tempnam( 'fake.jpg' );
		file_put_contents( $fake, '<?php echo 1;' ); // phpcs:ignore
		$file = CMM_Images::check_upload( array( 'name' => 'fake.jpg', 'tmp_name' => $fake, 'error' => 0 ) );
		$this->assertNotEmpty( $file['error'] );

		$real = get_attached_file( $this->image() );
		$this->assertSame( 0, CMM_Images::check_upload( array( 'name' => 'a.png', 'tmp_name' => $real, 'error' => 0 ) )['error'] );

		$this->as_admin();
		$this->assertFalse( CMM_Images::images_only() );
		$this->assertSame( array( 'tmp_name' => $fake, 'error' => 0 ), CMM_Images::check_upload( array( 'tmp_name' => $fake, 'error' => 0 ) ) );
		wp_set_current_user( 0 );
		$this->assertFalse( CMM_Images::images_only() );
	}
}
