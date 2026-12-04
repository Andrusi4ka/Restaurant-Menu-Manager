<?php
/**
 * Full backup: one ZIP file with everything of the plugin and its photos.
 *
 * Settings → Maintenance → “Backup and restore”: a full backup, or one of only the dishes.
 *
 * The ZIP holds backup.json (settings, texts and the rows of the plugin's
 * tables) and images/ (the original files of the category and dish photos).
 * Restoring replaces all categories, dishes, menus, price groups, the price
 * history, scheduled price changes, the settings and the texts with those in
 * the file. The ids are kept, so the shortcodes [catalog_commerce id="…"] on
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

class CMM_Backup {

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
	const TABLES = array( 'price_groups', 'categories', 'dishes', 'menus', 'menu_items', 'price_history', 'price_schedule' );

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
	 * Delete all the menu data: categories, dishes, menus, price groups, the
	 * price history, scheduled price changes, orders not yet sent and the
	 * last price change's undo. Photos stay in the media library (they may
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

	/**
	 * Restore from a ZIP path.
	 *
	 * @param string $path ZIP file.
	 * @param bool   $keep Keep the settings and texts of this website (only
	 *                     the menu data from the file). A backup made without
	 *                     settings keeps them anyway.
	 * @return array Counts, or [ 'error' => message ].
	 */
	public static function restore_file( $path, $keep = false ) {
		global $wpdb;
		$not_backup = array( 'error' => __( 'This is not a backup file of the menu. Choose a ZIP file made with “Download backup”.', 'restaurant-menu-manager' ) );

		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return $not_backup;
		}
		$data = json_decode( (string) $zip->getFromName( 'backup.json' ), true );
		if ( ! is_array( $data ) || ! in_array( isset( $data['format'] ) ? $data['format'] : '', array( self::FORMAT, self::OLD_FORMAT, self::OLD_FORMAT2 ), true ) || empty( $data['tables'] ) || ! is_array( $data['tables'] ) ) {
			$zip->close();
			return $not_backup;
		}
		if ( (int) $data['version'] > self::VERSION ) {
			$zip->close();
			return array( 'error' => __( 'The backup was made with a newer version of the plugin. Update the plugin first.', 'restaurant-menu-manager' ) );
		}

		// 1. Photos first (nothing in the database is changed yet).
		$map    = self::restore_images( $zip, isset( $data['images'] ) && is_array( $data['images'] ) ? $data['images'] : array() );
		$photos = $map['counts'];
		$map    = $map['map'];
		$zip->close();

		// 2. Tables: everything replaced in one go.
		$counts = array();
		$wpdb->query( 'START TRANSACTION' );
		foreach ( self::TABLES as $t ) {
			$table = CMM_DB::t( $t );
			$cols  = array_flip( $wpdb->get_col( 'SHOW COLUMNS FROM ' . $table ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$wpdb->query( 'DELETE FROM ' . $table ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$counts[ $t ] = 0;
			foreach ( isset( $data['tables'][ $t ] ) && is_array( $data['tables'][ $t ] ) ? $data['tables'][ $t ] : array() as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$row = self::clean_row( $t, array_intersect_key( $row, $cols ), $map );
				if ( false === $wpdb->insert( $table, $row ) ) {
					$wpdb->query( 'ROLLBACK' );
					return array( 'error' => __( 'The backup could not be restored. Nothing was changed.', 'restaurant-menu-manager' ) );
				}
				++$counts[ $t ];
			}
		}
		$wpdb->query( 'COMMIT' );

		// 3. Settings (only the known ones). The order form and the cart page
		// only when they are on this website.
		$notes = array();
		$keep  = $keep || ( isset( $data['parts'] ) && 'data' === $data['parts'] );
		if ( $keep ) {
			return array(
				'categories' => $counts['categories'],
				'dishes'     => $counts['dishes'],
				'menus'      => $counts['menus'],
				'photos'     => $photos['total'],
				'new_photos' => $photos['added'],
				'failed'     => $photos['failed'],
				'texts'      => null,
				'kept'       => true,
				'notes'      => $notes,
			);
		}
		if ( isset( $data['settings'] ) && is_array( $data['settings'] ) ) {
			$current  = cmm_settings();
			$settings = self::clean_settings( $data['settings'] );
			$links    = isset( $data['links'] ) && is_array( $data['links'] ) ? $data['links'] : null;
			foreach ( self::LINKS as $k => $type ) {
				$link = $links && isset( $links[ $k ] ) && is_array( $links[ $k ] ) ? $links[ $k ] : null;
				$settings[ $k ] = self::relink( $k, isset( $settings[ $k ] ) ? $settings[ $k ] : null, $link, $current[ $k ], $notes );
			}
			update_option( 'cmm_settings', $settings );
			CMM_WPForms::forget();
		}

		// 4. Texts (Settings → Texts). Backups made before 1.9.0 have none: the texts stay.
		$texts = null;
		if ( isset( $data['texts'] ) && is_array( $data['texts'] ) ) {
			CMM_Texts::save( $data['texts'] );
			$texts = count( (array) get_option( CMM_Texts::OPTION, array() ) );
		} else {
			$notes[] = __( 'This backup has no texts (it was made with an older version of the plugin): the texts on this website stay as they are.', 'restaurant-menu-manager' );
		}

		return array(
			'categories' => $counts['categories'],
			'dishes'     => $counts['dishes'],
			'menus'      => $counts['menus'],
			'photos'     => $photos['total'],
			'new_photos' => $photos['added'],
			'failed'     => $photos['failed'],
			'texts'      => $texts,
			'kept'       => false,
			'notes'      => $notes,
		);
	}

	/**
	 * A published post of the website the settings point to: id and title.
	 *
	 * @param int    $id   Post id.
	 * @param string $type Post type.
	 * @return array|null [ id, title ], null when there is none.
	 */
	protected static function post_link( $id, $type ) {
		$p = (int) $id ? get_post( (int) $id ) : null;
		if ( ! $p || $type !== $p->post_type || 'publish' !== $p->post_status ) {
			return null;
		}
		return array(
			'id'    => (int) $p->ID,
			'title' => (string) $p->post_title,
		);
	}

	/**
	 * The order form or cart page to keep after a restore.
	 *
	 * The one in the backup when it is on this website: the same id with the
	 * same title, or the same title under another id. Otherwise the current
	 * one stays (when it is still here) and a note says so.
	 *
	 * @param string     $key     Setting (a key of LINKS).
	 * @param int|null   $id      Id in the backup's settings (null: not in it).
	 * @param array|null $link    What the backup says about it, null for a backup without links.
	 * @param int        $current Id chosen on this website now.
	 * @param array      $notes   Notes for the result (added to).
	 * @return int
	 */
	protected static function relink( $key, $id, $link, $current, &$notes ) {
		$type    = self::LINKS[ $key ];
		$current = self::post_link( $current, $type ) ? (int) $current : 0;
		if ( null === $id ) {
			return $current; // Not in the backup's settings.
		}
		$id = (int) $id;
		if ( ! $id ) {
			return 0; // None was chosen.
		}
		$title = $link && isset( $link['title'] ) ? (string) $link['title'] : '';
		$here  = self::post_link( $id, $type );
		if ( $here && ( ! $link || $here['title'] === $title ) ) {
			return $id;
		}
		if ( '' !== $title ) {
			$same = get_posts(
				array(
					'post_type'   => $type,
					'post_status' => 'publish',
					'title'       => $title,
					'numberposts' => 1,
					'fields'      => 'ids',
					'orderby'     => 'ID',
					'order'       => 'ASC',
				)
			);
			if ( $same ) {
				return (int) $same[0];
			}
		}
		$name = '' !== $title ? $title : '#' . $id;
		$now  = $current ? self::post_link( $current, $type )['title'] : '';
		if ( 'order_form_id' === $key ) {
			$notes[] = $current
				/* translators: 1: form in the backup, 2: form chosen on this website */
				? sprintf( __( 'The order form of the backup (“%1$s”) is not on this website. The order form chosen here stays: “%2$s”.', 'restaurant-menu-manager' ), $name, $now )
				/* translators: %s: form in the backup */
				: sprintf( __( 'The order form of the backup (“%s”) is not on this website. Choose the order form in Settings → Ordering on the website → Cart.', 'restaurant-menu-manager' ), $name );
		} else {
			$notes[] = $current
				/* translators: 1: page in the backup, 2: page chosen on this website */
				? sprintf( __( 'The cart page of the backup (“%1$s”) is not on this website. The cart page chosen here stays: “%2$s”.', 'restaurant-menu-manager' ), $name, $now )
				/* translators: %s: page in the backup */
				: sprintf( __( 'The cart page of the backup (“%s”) is not on this website. Choose the page in Settings → Ordering on the website → Cart.', 'restaurant-menu-manager' ), $name );
		}
		return $current;
	}

	/**
	 * Put the photos of the backup into the media library.
	 *
	 * @param ZipArchive $zip    Open backup.
	 * @param array      $images old id => [ file, md5, title, alt ].
	 * @return array [ 'map' => old id => new id, 'counts' => [ total, added, failed ] ].
	 */
	protected static function restore_images( $zip, $images ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$map    = array();
		$counts = array(
			'total'  => 0,
			'added'  => 0,
			'failed' => 0,
		);
		foreach ( $images as $old_id => $img ) {
			$old_id = absint( $old_id );
			if ( ! $old_id || ! is_array( $img ) || empty( $img['file'] ) ) {
				continue;
			}
			++$counts['total'];
			$content = $zip->getFromName( (string) $img['file'] );
			if ( false === $content ) {
				++$counts['failed'];
				continue;
			}
			// The same photo is already here (restoring on the same site): keep it.
			$existing = get_attached_file( $old_id );
			if ( $existing && is_readable( $existing ) && wp_attachment_is_image( $old_id ) && md5_file( $existing ) === md5( $content ) ) {
				$map[ $old_id ] = $old_id;
				continue;
			}
			// Otherwise a new media item. The normal upload checks run (CMM_Images: real images only).
			$name = preg_replace( '/^\d+-/', '', wp_basename( (string) $img['file'] ) );
			$tmp  = wp_tempnam( $name );
			file_put_contents( $tmp, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			$new = media_handle_sideload(
				array(
					'name'     => sanitize_file_name( $name ),
					'tmp_name' => $tmp,
				),
				0,
				isset( $img['title'] ) && '' !== $img['title'] ? sanitize_text_field( $img['title'] ) : null
			);
			if ( is_wp_error( $new ) ) {
				wp_delete_file( $tmp );
				++$counts['failed'];
				continue;
			}
			if ( ! empty( $img['alt'] ) ) {
				update_post_meta( $new, '_wp_attachment_image_alt', sanitize_text_field( $img['alt'] ) );
			}
			$map[ $old_id ] = (int) $new;
			++$counts['added'];
		}
		return array(
			'map'    => $map,
			'counts' => $counts,
		);
	}

	/**
	 * The settings of a backup as they are saved: only the known ones, each of
	 * the type of its default (a list stays a list); texts cleaned like typed
	 * text. What is shown from them is checked again where it is used.
	 *
	 * @param array $in Settings from the file.
	 * @return array
	 */
	public static function clean_settings( $in ) {
		$out = array();
		foreach ( cmm_default_settings() as $k => $default ) {
			if ( ! array_key_exists( $k, $in ) ) {
				continue;
			}
			$v = $in[ $k ];
			if ( is_array( $default ) ) {
				if ( is_array( $v ) ) {
					$out[ $k ] = self::clean_list( $v );
				}
			} elseif ( is_scalar( $v ) ) {
				$out[ $k ] = is_string( $v ) ? sanitize_text_field( $v ) : $v;
			}
		}
		return $out;
	}

	/**
	 * A list setting (nested lists of numbers and words) cleaned.
	 *
	 * @param array $list List.
	 * @param int   $depth How deep (lists of settings are 3 deep at most).
	 * @return array
	 */
	protected static function clean_list( $list, $depth = 0 ) {
		$out = array();
		foreach ( $list as $k => $v ) {
			$k = is_int( $k ) ? $k : sanitize_text_field( (string) $k );
			if ( is_array( $v ) ) {
				if ( $depth < 3 ) {
					$out[ $k ] = self::clean_list( $v, $depth + 1 );
				}
			} elseif ( is_scalar( $v ) ) {
				$out[ $k ] = is_string( $v ) ? sanitize_text_field( $v ) : $v;
			}
		}
		return $out;
	}

	/**
	 * Clean a row from the file before it is written (the file could have
	 * been changed by hand): texts like in the editors, photo ids mapped.
	 *
	 * @param string $table Table key.
	 * @param array  $row   Row.
	 * @param array  $map   old photo id => new photo id.
	 */
	protected static function clean_row( $table, $row, $map ) {
		// isset(): NULL stays NULL.
		if ( isset( $row['name'] ) ) {
			$row['name'] = sanitize_text_field( $row['name'] );
		}
		if ( isset( $row['slug'] ) ) {
			// Like the plugin makes slugs: keeps the %-encoded letters of Cyrillic names.
			$row['slug'] = sanitize_title( $row['slug'] );
		}
		if ( isset( $row['description'] ) ) {
			$row['description'] = 'menus' === $table ? wp_kses_post( $row['description'] ) : cmm_kses_rich( $row['description'] );
		}
		if ( isset( $row['ingredients'] ) ) {
			$row['ingredients'] = sanitize_textarea_field( $row['ingredients'] );
		}
		if ( 'dishes' === $table && isset( $row['addons'] ) ) {
			$row['addons'] = wp_json_encode( CMM_DB::sanitize_addons( (string) $row['addons'] ) );
		}
		if ( 'menus' === $table && isset( $row['settings'] ) ) {
			$menu = json_decode( (string) $row['settings'], true );
			$menu = CMM_DB::sanitize_menu_settings( is_array( $menu ) ? $menu : array() );
			if ( ! empty( $menu['image_id'] ) ) {
				$menu['image_id'] = isset( $map[ $menu['image_id'] ] ) ? $map[ $menu['image_id'] ] : 0;
			}
			$row['settings'] = wp_json_encode( $menu );
		}
		if ( array_key_exists( 'image_id', $row ) ) {
			$old             = absint( $row['image_id'] );
			$row['image_id'] = isset( $map[ $old ] ) ? $map[ $old ] : 0;
		}
		return $row;
	}
}
