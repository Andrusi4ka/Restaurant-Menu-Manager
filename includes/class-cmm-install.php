<?php
/**
 * Installation: tables, roles, cron.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Install {

	const DB_VERSION = '1.0.7'; // 1.0.1: categories.image_id; 1.0.2: menus.parent_id; 1.0.3: dishes.badges removed; 1.0.4: the cron of the planned prices removed; 1.0.5: menus.active_from, active_to (the season) removed; 1.0.7: categories.image_focus (1.0.6) removed

	/**
	 * Activation.
	 */
	public static function activate() {
		self::create_tables();
		self::add_roles();
		self::schedule();
		update_option( 'cmm_db_version', self::DB_VERSION );
		if ( false === get_option( 'cmm_settings', false ) ) {
			add_option( 'cmm_settings', cmm_default_settings() );
		}
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'cmm_cron_daily' );
	}

	/**
	 * Upgrade if needed (also re-creates missing cron events).
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'cmm_db_version' ) !== self::DB_VERSION ) {
			self::drop_old_columns();
			wp_clear_scheduled_hook( 'cmm_cron_tick' ); // The planned prices, removed in 1.0.4.
			self::activate();
		}
		self::schedule();
		if ( get_option( 'cmm_version' ) !== CMM_VERSION ) {
			update_option( 'cmm_version', CMM_VERSION, false );
			self::flush_page_caches();
		}
	}

	/**
	 * After an update of the plugin: empty the page caches. Their pages and
	 * the CSS / JS they minified or combined hold the old version's files,
	 * which do not go with its new pages (WP Fastest Cache does not empty
	 * them itself after a plugin update).
	 */
	public static function flush_page_caches() {
		if ( function_exists( 'wpfc_clear_all_cache' ) ) {
			wpfc_clear_all_cache( true ); // WP Fastest Cache, the minified files too.
		}
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain(); // WP Rocket.
		}
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all(); // W3 Total Cache.
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache(); // WP Super Cache.
		}
		do_action( 'litespeed_purge_all' ); // LiteSpeed Cache.
	}

	/**
	 * Cron events: the daily clean-up of the order drafts.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'cmm_cron_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cmm_cron_daily' );
		}
	}

	/**
	 * Role "Menyansvarlig" and capabilities.
	 */
	public static function add_roles() {
		add_role(
			'cmm_menu_manager',
			__( 'Menu manager', 'restaurant-menu-manager' ),
			array(
				'read'            => true,
				'upload_files'    => true,
				'cmm_manage_menu' => true,
			)
		);
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'cmm_manage_menu' );
			$admin->add_cap( 'cmm_manage_settings' );
		}
	}

	/**
	 * Database tables.
	 */
	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$p       = $wpdb->prefix . 'cmm_';
		$charset = $wpdb->get_charset_collate();

		$sql = array();

		$sql[] = "CREATE TABLE {$p}categories (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  slug varchar(200) NOT NULL DEFAULT '',
  description text NULL,
  image_id bigint(20) unsigned NOT NULL DEFAULT 0,
  is_hidden tinyint(1) NOT NULL DEFAULT 0,
  sort_order int(11) NOT NULL DEFAULT 0,
  created_at datetime NULL,
  PRIMARY KEY  (id),
  KEY parent_id (parent_id)
) $charset;";

		$sql[] = "CREATE TABLE {$p}dishes (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  category_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  slug varchar(200) NOT NULL DEFAULT '',
  description text NULL,
  ingredients text NULL,
  price decimal(10,2) NULL,
  price_child decimal(10,2) NULL,
  price_unit varchar(20) NOT NULL DEFAULT 'person',
  allergens varchar(255) NOT NULL DEFAULT '',
  diets varchar(255) NOT NULL DEFAULT '',
  image_id bigint(20) unsigned NOT NULL DEFAULT 0,
  is_hidden tinyint(1) NOT NULL DEFAULT 0,
  sort_order int(11) NOT NULL DEFAULT 0,
  created_at datetime NULL,
  updated_at datetime NULL,
  updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY category_id (category_id)
) $charset;";

		$sql[] = "CREATE TABLE {$p}menus (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  parent_id bigint(20) unsigned NOT NULL DEFAULT 0,
  name varchar(255) NOT NULL DEFAULT '',
  slug varchar(200) NOT NULL DEFAULT '',
  description text NULL,
  status varchar(20) NOT NULL DEFAULT 'draft',
  menu_type varchar(20) NOT NULL DEFAULT 'alacarte',
  fixed_price decimal(10,2) NULL,
  fixed_price_child decimal(10,2) NULL,
  min_persons int(11) NOT NULL DEFAULT 0,
  ordering tinyint(1) NOT NULL DEFAULT 0,
  wpforms_id bigint(20) unsigned NOT NULL DEFAULT 0,
  settings longtext NULL,
  sort_order int(11) NOT NULL DEFAULT 0,
  created_at datetime NULL,
  updated_at datetime NULL,
  PRIMARY KEY  (id)
) $charset;";

		$sql[] = "CREATE TABLE {$p}menu_items (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  menu_id bigint(20) unsigned NOT NULL DEFAULT 0,
  dish_id bigint(20) unsigned NOT NULL DEFAULT 0,
  price_override decimal(10,2) NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY menu_dish (menu_id,dish_id),
  KEY dish_id (dish_id)
) $charset;";

		$sql[] = "CREATE TABLE {$p}requests (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  token varchar(64) NOT NULL DEFAULT '',
  menu_id bigint(20) unsigned NOT NULL DEFAULT 0,
  status varchar(20) NOT NULL DEFAULT 'draft',
  cart longtext NULL,
  quote longtext NULL,
  form_data longtext NULL,
  event_date date NULL,
  event_time varchar(10) NOT NULL DEFAULT '',
  fulfilment varchar(20) NOT NULL DEFAULT '',
  customer_name varchar(255) NOT NULL DEFAULT '',
  customer_email varchar(255) NOT NULL DEFAULT '',
  customer_phone varchar(100) NOT NULL DEFAULT '',
  total decimal(12,2) NOT NULL DEFAULT 0,
  entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
  admin_note text NULL,
  created_at datetime NULL,
  updated_at datetime NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY token (token),
  KEY status (status)
) $charset;";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}
	}

	/**
	 * Columns no longer used (dbDelta only adds): the markers of the dishes
	 * (Popular, We recommend, New), removed in 1.0.3; the season of the menus, removed in 1.0.5; the focus point of the pictures, removed in 1.0.7.
	 */
	public static function drop_old_columns() {
		global $wpdb;
		$old = array(
			'dishes'     => array( 'badges' ),
			'menus'      => array( 'active_from', 'active_to' ),
			'categories' => array( 'image_focus' ),
		);
		foreach ( $old as $table => $cols ) {
			$t = $wpdb->prefix . 'cmm_' . $table;
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) !== $t ) {
				continue;
			}
			foreach ( $cols as $col ) {
				if ( $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM $t LIKE %s", $col ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->query( "ALTER TABLE $t DROP COLUMN $col" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
				}
			}
		}
	}

	/**
	 * Remove everything the plugin stored on the current site (uninstall.php).
	 */
	public static function drop_all() {
		global $wpdb;

		// Tables (price_groups, price_history, price_schedule: from before 1.0.4).
		foreach ( array( 'categories', 'dishes', 'price_groups', 'menus', 'menu_items', 'price_history', 'price_schedule', 'requests' ) as $t ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}cmm_{$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// Settings and version.
		delete_option( 'cmm_settings' );
		delete_option( 'cmm_db_version' );
		delete_option( 'cmm_version' ); // The plugin's version last run (CMM_Install::maybe_upgrade()).
		delete_option( 'cmm_cart_page' ); // From before.
		delete_option( 'cmm_texts' ); // Settings → Texts.
		delete_option( 'cmm_last_bulk' ); // Prices → “Undo the last change”.
		delete_option( 'cmm_settings_before_reset' ); // Maintenance → “Undo” of “Reset the settings”.

		// Temporary data: the drafts limit per visitor,
		// import and restore results. Through delete_transient(), so the caches forget them too.
		$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cmm\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $names as $name ) {
			delete_transient( substr( $name, strlen( '_transient_' ) ) );
		}
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'transient' );
		}

		// Scheduled events (cmm_cron_tick: from before 1.0.4).
		wp_clear_scheduled_hook( 'cmm_cron_tick' );
		wp_clear_scheduled_hook( 'cmm_cron_daily' );

		// Role and capabilities (every role, in case one was given them).
		remove_role( 'cmm_menu_manager' );
		foreach ( wp_roles()->role_objects as $role ) {
			$role->remove_cap( 'cmm_manage_menu' );
			$role->remove_cap( 'cmm_manage_settings' );
		}

		// The update checker's cached release info.
		delete_site_option( 'external_updates-restaurant-menu-manager' );
		delete_site_option( 'external_updates-wp-catalog-commerce' ); // Earlier names.
		delete_site_option( 'external_updates-catering-menu-manager' );
	}
}
