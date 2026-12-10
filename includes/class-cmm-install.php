<?php
/**
 * Installation: tables, roles, cron.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Install {

	const DB_VERSION = '1.0.3'; // 1.0.1: categories.image_id; 1.0.2: menus.parent_id; 1.0.3: dishes.badges removed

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
		wp_clear_scheduled_hook( 'cmm_cron_tick' );
		wp_clear_scheduled_hook( 'cmm_cron_daily' );
	}

	/**
	 * Upgrade if needed (also re-creates missing cron events).
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'cmm_db_version' ) !== self::DB_VERSION ) {
			self::drop_old_columns();
			self::activate();
		}
		self::schedule();
	}

	/**
	 * Cron events.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( 'cmm_cron_tick' ) ) {
			wp_schedule_event( time() + 60, 'cmm_five_minutes', 'cmm_cron_tick' );
		}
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
  recommend_ids text NULL,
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
  price_from tinyint(1) NOT NULL DEFAULT 0,
  min_qty decimal(10,2) NULL,
  allergens varchar(255) NOT NULL DEFAULT '',
  diets varchar(255) NOT NULL DEFAULT '',
  image_id bigint(20) unsigned NOT NULL DEFAULT 0,
  is_hidden tinyint(1) NOT NULL DEFAULT 0,
  available_from date NULL,
  available_to date NULL,
  price_group_id bigint(20) unsigned NOT NULL DEFAULT 0,
  addons longtext NULL,
  recommend_ids text NULL,
  sort_order int(11) NOT NULL DEFAULT 0,
  created_at datetime NULL,
  updated_at datetime NULL,
  updated_by bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  KEY category_id (category_id)
) $charset;";

		$sql[] = "CREATE TABLE {$p}price_groups (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  name varchar(255) NOT NULL DEFAULT '',
  price decimal(10,2) NULL,
  price_child decimal(10,2) NULL,
  price_unit varchar(20) NOT NULL DEFAULT 'person',
  description text NULL,
  PRIMARY KEY  (id)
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
  active_from date NULL,
  active_to date NULL,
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

		$sql[] = "CREATE TABLE {$p}price_history (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  dish_id bigint(20) unsigned NOT NULL DEFAULT 0,
  field varchar(20) NOT NULL DEFAULT 'price',
  old_value decimal(10,2) NULL,
  new_value decimal(10,2) NULL,
  source varchar(20) NOT NULL DEFAULT 'manual',
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  note varchar(255) NOT NULL DEFAULT '',
  created_at datetime NULL,
  PRIMARY KEY  (id),
  KEY dish_id (dish_id),
  KEY created_at (created_at)
) $charset;";

		$sql[] = "CREATE TABLE {$p}price_schedule (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  scope longtext NULL,
  mode varchar(20) NOT NULL DEFAULT 'percent',
  value decimal(10,2) NOT NULL DEFAULT 0,
  rounding varchar(20) NOT NULL DEFAULT 'none',
  apply_child tinyint(1) NOT NULL DEFAULT 1,
  run_at datetime NULL,
  status varchar(20) NOT NULL DEFAULT 'pending',
  note varchar(255) NOT NULL DEFAULT '',
  affected int(11) NOT NULL DEFAULT 0,
  created_by bigint(20) unsigned NOT NULL DEFAULT 0,
  created_at datetime NULL,
  done_at datetime NULL,
  PRIMARY KEY  (id),
  KEY status_run (status,run_at)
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
	 * (Popular, We recommend, New), removed in 1.0.3.
	 */
	public static function drop_old_columns() {
		global $wpdb;
		$t = $wpdb->prefix . 'cmm_dishes';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t && $wpdb->get_var( $wpdb->prepare( "SHOW COLUMNS FROM $t LIKE %s", 'badges' ) ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "ALTER TABLE $t DROP COLUMN badges" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
		}
	}

	/**
	 * Remove everything the plugin stored on the current site (uninstall.php).
	 */
	public static function drop_all() {
		global $wpdb;

		// Tables.
		foreach ( array( 'categories', 'dishes', 'price_groups', 'menus', 'menu_items', 'price_history', 'price_schedule', 'requests' ) as $t ) {
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}cmm_{$t}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		// Settings and version.
		delete_option( 'cmm_settings' );
		delete_option( 'cmm_db_version' );
		delete_option( 'cmm_cart_page' ); // From before.
		delete_option( 'cmm_texts' ); // Settings → Texts.
		delete_option( 'cmm_last_bulk' ); // Prices → “Undo the last change”.
		delete_option( 'cmm_settings_before_reset' ); // Maintenance → “Undo” of “Reset the settings”.

		// Temporary data: the "check due prices" flag, the drafts limit per visitor,
		// import and restore results. Through delete_transient(), so the caches forget them too.
		$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_cmm\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $names as $name ) {
			delete_transient( substr( $name, strlen( '_transient_' ) ) );
		}
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'transient' );
		}

		// Scheduled events.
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
