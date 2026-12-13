<?php
/**
 * Full backup: one ZIP file with everything of the plugin and its photos.
 *
 * Settings → Maintenance → “Backup and restore”: a full backup, or one of only the dishes.
 *
 * The ZIP holds backup.json (settings, texts and the rows of the plugin's
 * tables) and images/ (the original files of the category and dish photos).
 * Restoring replaces all categories, dishes, menus, the settings and the
 * texts with those in the file. The ids are kept, so the shortcodes [catalog_commerce id="…"] on
 * the pages keep working. Photos that are already in the media library (same
 * id, same file) are reused; the others are added to the media library.
 *
 * “Only the dishes” (parts: data) is the same file without the settings,
 * texts and links: restoring it, or restoring any backup with “Keep the
 * settings and texts of this website”, changes the menu data and not the look.
 *
 * The order form (WPForms) and the cart page belong to the website, not to
 * the plugin: the backup keeps their id and title (“links”), and a restore
 * takes them over only when the same one is on this website (same id and
 * title, or the same title under another id). Otherwise the current choice
 * stays and the result says so. Backups made before 1.9.0 have no texts and
 * no links: the texts stay, and the form or page is kept when its id is here.
 *
 * Not in the backup: checkout drafts (they live a few days) – orders that
 * were sent are in WPForms → Entries.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/backup/trait-cmm-backup-restore.php';

class CMM_Backup {

	use CMM_Backup_Restore;

	/**
	 * Format name and version written into backup.json.
	 */
	const FORMAT  = 'restaurant-menu-manager-backup';

	/**
	 * Format names of backups made under the plugin's earlier names (still restored):
	 * Catering Menu Manager, WP Catalog Commerce.
	 */
	const OLD_FORMAT  = 'catering-menu-manager-backup';
	const OLD_FORMAT2 = 'wp-catalog-commerce-backup';
	const VERSION = 1;

	/**
	 * Tables in the backup, in the order they are restored.
	 *
	 * @var string[]
	 */
	const TABLES = array( 'categories', 'dishes', 'menus', 'menu_items' );

	/**
	 * Settings that point to a post of the website: setting => post type.
	 *
	 * @var string[]
	 */
	const LINKS = array(
		'order_form_id' => 'wpforms',
		'cart_page_id'  => 'page',
	);

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_cmm_backup_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_cmm_backup_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_cmm_delete_all', array( __CLASS__, 'delete_all' ) );
		add_action( 'admin_post_cmm_reset_settings', array( __CLASS__, 'reset_settings' ) );
		add_action( 'admin_post_cmm_reset_undo', array( __CLASS__, 'undo_reset' ) );
	}

	/* Reset the settings ----------------------------------------------- */

	/**
	 * The settings and texts as they were before the last reset (one step
	 * back, Settings → Maintenance).
	 */
	const BEFORE_RESET = 'cmm_settings_before_reset';

	/**
	 * Settings → Maintenance → “Reset the settings”: all the settings and
	 * texts back to the defaults; the dishes, categories, menus and prices
	 * stay. The ones before are kept for “Undo”.
	 */
	public static function reset_settings() {
		if ( ! cmm_can_manage_settings() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_reset_settings' );
		update_option(
			self::BEFORE_RESET,
			array(
				'settings' => get_option( 'cmm_settings' ),
				'texts'    => get_option( 'cmm_texts' ),
				'time'     => time(),
			),
			false
		);
		update_option( 'cmm_settings', cmm_default_settings() );
		delete_option( 'cmm_texts' );
		self::finish( array( 'for' => 'reset', 'done' => 'reset' ) );
	}

	/**
	 * “Undo”: the settings and texts as before the last reset.
	 */
	public static function undo_reset() {
		if ( ! cmm_can_manage_settings() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_reset_undo' );
		$before = get_option( self::BEFORE_RESET );
		if ( ! is_array( $before ) ) {
			self::finish( array( 'for' => 'reset', 'error' => __( 'There is nothing to put back.', 'restaurant-menu-manager' ) ) );
		}
		if ( is_array( $before['settings'] ) ) {
			update_option( 'cmm_settings', $before['settings'] );
		} else {
			delete_option( 'cmm_settings' );
		}
		if ( false !== $before['texts'] && null !== $before['texts'] ) {
			update_option( 'cmm_texts', $before['texts'] );
		}
		delete_option( self::BEFORE_RESET );
		self::finish( array( 'for' => 'reset', 'done' => 'undo' ) );
	}

	/**
	 * Can this server make and read ZIP files?
	 */
	public static function available() {
		return class_exists( 'ZipArchive' );
	}

	/**
	 * Settings page section, where the result of a restore is shown.
	 */
	protected static function back_url() {
		return admin_url( 'admin.php?page=cmm-settings' ) . '#cmm-tab-import';
	}

	/**
	 * Remember the result of a restore for the settings page.
	 *
	 * @param array $result Result (or [ 'error' => message ]).
	 */
	protected static function finish( $result ) {
		set_transient( 'cmm_backup_result_' . get_current_user_id(), $result, 300 );
		wp_safe_redirect( self::back_url() );
		exit;
	}

	/**
	 * Result of the last restore (once).
	 *
	 * @return array|null
	 */
	public static function take_result() {
		$key    = 'cmm_backup_result_' . get_current_user_id();
		$result = get_transient( $key );
		delete_transient( $key );
		return is_array( $result ) ? $result : null;
	}

	/* Delete everything ------------------------------------------------ */

	/**
	 * Wrong passwords allowed per user before "Delete everything" waits.
	 */
	const DELETE_TRIES = 5;

	/**
	 * Settings → Backup → "Delete everything": only with the password of the
	 * user logged in (typed again, so an open admin left alone, or a stolen
	 * session cookie, is not enough). After DELETE_TRIES wrong passwords
	 * the button waits 15 minutes.
	 */
	public static function delete_all() {
		if ( ! cmm_can_manage_settings() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_delete_all' );
		$user  = wp_get_current_user();
		$key   = 'cmm_delete_tries_' . $user->ID;
		$tries = (int) get_transient( $key );
		if ( $tries >= self::DELETE_TRIES ) {
			self::finish(
				array(
					'for'   => 'delete',
					'error' => __( 'Too many wrong passwords. Try again in 15 minutes.', 'restaurant-menu-manager' ),
				)
			);
		}
		// As WordPress's own login form: the password as sent (not sanitized, it may hold any character).
		$sent = isset( $_POST['cmm_password'] ) && is_string( $_POST['cmm_password'] ) ? $_POST['cmm_password'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( '' === $sent || ! self::password_ok( $sent, $user ) ) {
			set_transient( $key, $tries + 1, 15 * MINUTE_IN_SECONDS );
			self::finish(
				array(
					'for'   => 'delete',
					'error' => __( 'The password is wrong. Nothing was deleted.', 'restaurant-menu-manager' ),
				)
			);
		}
		delete_transient( $key );
		self::finish( self::wipe( ! empty( $_POST['cmm_reset_settings'] ) ) );
	}

	/**
	 * Is this the user's password? WordPress hashes passwords set in the
	 * profile with the slashes of the form, those set elsewhere without.
	 *
	 * @param string  $sent Password as sent.
	 * @param WP_User $user User.
	 * @return bool
	 */
	protected static function password_ok( $sent, $user ) {
		if ( ! $user->exists() || '' === (string) $user->user_pass ) {
			return false;
		}
		return wp_check_password( $sent, $user->user_pass, $user->ID ) || wp_check_password( wp_unslash( $sent ), $user->user_pass, $user->ID );
	}

	/**
	 * Delete all the menu data: categories, dishes, menus, orders not yet sent
	 * and the last price change's undo. Photos stay in the media library (they may
	 * be used elsewhere); the role stays.
	 *
	 * @param bool $settings Also put the settings and texts back to the defaults.
	 * @return array What was deleted: [ for, deleted, categories, dishes, menus, settings ].
	 */
	public static function wipe( $settings = false ) {
		global $wpdb;
		$count = static function ( $t ) use ( $wpdb ) {
			return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . CMM_DB::t( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		};
		$result = array(
			'for'        => 'delete',
			'deleted'    => true,
			'categories' => $count( 'categories' ),
			'dishes'     => $count( 'dishes' ),
			'menus'      => $count( 'menus' ),
			'settings'   => (bool) $settings,
		);
		$wpdb->query( 'START TRANSACTION' );
		foreach ( array_merge( self::TABLES, array( 'requests' ) ) as $t ) {
			$wpdb->query( 'DELETE FROM ' . CMM_DB::t( $t ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}
		$wpdb->query( 'COMMIT' );
		delete_option( 'cmm_last_bulk' );
		if ( $settings ) {
			update_option( 'cmm_settings', cmm_default_settings() );
			delete_option( 'cmm_texts' );
		}
		return $result;
	}

	/* Export ----------------------------------------------------------- */

	/**
	 * Download the backup ZIP.
	 */
	public static function export() {
		if ( ! cmm_can_manage_settings() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_backup_export' );
		if ( ! self::available() ) {
			wp_die( esc_html__( 'This server cannot make ZIP files (the PHP extension “zip” is missing).', 'restaurant-menu-manager' ) );
		}
		$only = isset( $_GET['only'] ) && 'data' === $_GET['only']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared with a fixed word.
		$tmp  = wp_tempnam( 'cmm-backup.zip' );
		if ( ! self::build( $tmp, ! $only ) ) {
			wp_delete_file( $tmp );
			wp_die( esc_html__( 'The backup file could not be made.', 'restaurant-menu-manager' ) );
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="menu-backup-' . ( $only ? 'dishes-' : '' ) . gmdate( 'Y-m-d' ) . '.zip"' );
		header( 'Content-Length: ' . filesize( $tmp ) );
		readfile( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
		wp_delete_file( $tmp );
		exit;
	}

	/**
	 * Write the backup ZIP to a path.
	 *
	 * @param string $tmp      Path.
	 * @param bool   $settings With the settings and texts (false: only the menu
	 *                         data – dishes, categories, menus, prices, photos –
	 *                         so restoring it does not change the look).
	 * @return bool
	 */
	public static function build( $tmp, $settings = true ) {
		global $wpdb;

		$data = array(
			'format'  => self::FORMAT,
			'version' => self::VERSION,
			'plugin'  => CMM_VERSION,
			'created' => gmdate( 'c' ),
			'site'    => home_url( '/' ),
			'parts'   => $settings ? 'all' : 'data',
		);
		if ( $settings ) {
			$data['settings'] = get_option( 'cmm_settings', array() );
			$data['texts']    = CMM_Texts::saved();
			$data['links']    = array();
			$s                = cmm_settings();
			foreach ( self::LINKS as $k => $type ) {
				$data['links'][ $k ] = self::post_link( $s[ $k ], $type );
			}
		}
		$data['tables'] = array();
		$data['images'] = array();
		foreach ( self::TABLES as $t ) {
			$data['tables'][ $t ] = $wpdb->get_results( 'SELECT * FROM ' . CMM_DB::t( $t ) . ' ORDER BY id', ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		}

		$zip = new ZipArchive();
		if ( true !== $zip->open( $tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return false;
		}

		// Photos of categories and dishes: the original files.
		$ids = array();
		foreach ( array( 'categories', 'dishes' ) as $t ) {
			foreach ( $data['tables'][ $t ] as $row ) {
				if ( ! empty( $row['image_id'] ) ) {
					$ids[ (int) $row['image_id'] ] = true;
				}
			}
		}
		// The pictures of the menus (in their settings).
		foreach ( $data['tables']['menus'] as $row ) {
			$menu = json_decode( (string) $row['settings'], true );
			if ( is_array( $menu ) && ! empty( $menu['image_id'] ) ) {
				$ids[ (int) $menu['image_id'] ] = true;
			}
		}
		foreach ( array_keys( $ids ) as $id ) {
			$file = get_attached_file( $id );
			if ( ! $file || ! is_readable( $file ) || ! wp_attachment_is_image( $id ) ) {
				continue;
			}
			$name = 'images/' . $id . '-' . sanitize_file_name( wp_basename( $file ) );
			$zip->addFile( $file, $name );
			$data['images'][ $id ] = array(
				'file'  => $name,
				'md5'   => md5_file( $file ),
				'title' => get_the_title( $id ),
				'alt'   => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			);
		}

		$zip->addFromString( 'backup.json', wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		return $zip->close();
	}

	/* Restore ---------------------------------------------------------- */

	/**
	 * Restore from an uploaded backup ZIP.
	 */
	public static function import() {
		if ( ! cmm_can_manage_settings() ) {
			wp_die( esc_html__( 'You do not have access.', 'restaurant-menu-manager' ) );
		}
		check_admin_referer( 'cmm_backup_import' );
		if ( ! self::available() ) {
			self::finish( array( 'error' => __( 'This server cannot read ZIP files (the PHP extension “zip” is missing).', 'restaurant-menu-manager' ) ) );
		}
		if ( empty( $_POST['cmm_confirm'] ) ) {
			self::finish( array( 'error' => __( 'Tick the box to confirm that the current data will be replaced.', 'restaurant-menu-manager' ) ) );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$upload = isset( $_FILES['cmm_backup']['tmp_name'] ) ? $_FILES['cmm_backup']['tmp_name'] : '';
		if ( ! $upload || ! is_uploaded_file( $upload ) ) {
			self::finish( array( 'error' => __( 'Choose the backup file (ZIP) first. If you did, the file may be larger than the server allows.', 'restaurant-menu-manager' ) ) );
		}
		self::finish( self::restore_file( $upload, ! empty( $_POST['cmm_keep_settings'] ) ) );
	}
}
