<?php
/**
 * Restoring a backup: the photos into the media library, the rows of the
 * tables cleaned, the settings with the order form and the cart page of this
 * website (CMM_Backup::restore_file()).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Backup_Restore {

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
		$zip  = new ZipArchive();
		$data = self::open_backup( $zip, $path );
		if ( is_string( $data ) ) {
			return array( 'error' => $data );
		}

		// 1. Photos first (nothing in the database is changed yet).
		$map    = self::restore_images( $zip, isset( $data['images'] ) && is_array( $data['images'] ) ? $data['images'] : array() );
		$photos = $map['counts'];
		$zip->close();

		// 2. Tables: everything replaced in one go.
		$counts = self::restore_tables( $data, $map['map'] );
		if ( ! $counts ) {
			return array( 'error' => __( 'The backup could not be restored. Nothing was changed.', 'restaurant-menu-manager' ) );
		}

		// 3. Settings and 4. texts – not when kept, or from a backup of only the dishes.
		$notes = array();
		$keep  = $keep || ( isset( $data['parts'] ) && 'data' === $data['parts'] );
		$texts = null;
		if ( ! $keep ) {
			self::restore_settings( $data, $notes );
			$texts = self::restore_texts( $data, $notes );
		}
		return array(
			'categories' => $counts['categories'],
			'dishes'     => $counts['dishes'],
			'menus'      => $counts['menus'],
			'photos'     => $photos['total'],
			'new_photos' => $photos['added'],
			'failed'     => $photos['failed'],
			'texts'      => $texts,
			'kept'       => $keep,
			'notes'      => $notes,
		);
	}

	/**
	 * Open a backup: its backup.json, checked (a backup of the menu, not newer than the plugin).
	 *
	 * @param ZipArchive $zip  The archive (left open when it is a backup).
	 * @param string     $path ZIP file.
	 * @return array|string The data, or the error.
	 */
	protected static function open_backup( $zip, $path ) {
		$not_backup = __( 'This is not a backup file of the menu. Choose a ZIP file made with “Download backup”.', 'restaurant-menu-manager' );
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
			return __( 'The backup was made with a newer version of the plugin. Update the plugin first.', 'restaurant-menu-manager' );
		}
		return $data;
	}

	/**
	 * The tables of the backup in place of this website's, in one transaction.
	 *
	 * @param array $data The backup.
	 * @param array $map  Old attachment id => new (restore_images()).
	 * @return array|null Table => rows, or null (rolled back: nothing changed).
	 */
	protected static function restore_tables( $data, $map ) {
		global $wpdb;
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
					return null;
				}
				++$counts[ $t ];
			}
		}
		$wpdb->query( 'COMMIT' );
		return $counts;
	}

	/**
	 * The settings of the backup (only the known ones). The order form and the cart page only when they are on this website.
	 *
	 * @param array $data  The backup.
	 * @param array $notes What the owner should know (changed).
	 */
	protected static function restore_settings( $data, &$notes ) {
		if ( ! isset( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			return;
		}
		$current  = cmm_settings();
		$settings = self::clean_settings( $data['settings'] );
		$links    = isset( $data['links'] ) && is_array( $data['links'] ) ? $data['links'] : null;
		foreach ( self::LINKS as $k => $type ) {
			$link           = $links && isset( $links[ $k ] ) && is_array( $links[ $k ] ) ? $links[ $k ] : null;
			$settings[ $k ] = self::relink( $k, isset( $settings[ $k ] ) ? $settings[ $k ] : null, $link, $current[ $k ], $notes );
		}
		update_option( 'cmm_settings', $settings );
		CMM_WPForms::forget();
	}

	/**
	 * The texts of the backup (Settings → Texts). Backups made before 1.9.0 have none: the texts stay.
	 *
	 * @param array $data  The backup.
	 * @param array $notes What the owner should know (changed).
	 * @return int|null The number of texts, or null.
	 */
	protected static function restore_texts( $data, &$notes ) {
		if ( isset( $data['texts'] ) && is_array( $data['texts'] ) ) {
			CMM_Texts::save( $data['texts'] );
			return count( (array) get_option( CMM_Texts::OPTION, array() ) );
		}
		$notes[] = __( 'This backup has no texts (it was made with an older version of the plugin): the texts on this website stay as they are.', 'restaurant-menu-manager' );
		return null;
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
				: sprintf( __( 'The order form of the backup (“%s”) is not on this website. Choose the order form in Settings → Connecting to the website.', 'restaurant-menu-manager' ), $name );
		} else {
			$notes[] = $current
				/* translators: 1: page in the backup, 2: page chosen on this website */
				? sprintf( __( 'The cart page of the backup (“%1$s”) is not on this website. The cart page chosen here stays: “%2$s”.', 'restaurant-menu-manager' ), $name, $now )
				/* translators: %s: page in the backup */
				: sprintf( __( 'The cart page of the backup (“%s”) is not on this website. Choose the page in Settings → Appearance → Cart.', 'restaurant-menu-manager' ), $name );
		}
		return $current;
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
			$row['description'] = cmm_kses_rich( $row['description'] ); // As when they are saved (CMM_DB).
		}
		if ( isset( $row['ingredients'] ) ) {
			$row['ingredients'] = sanitize_textarea_field( $row['ingredients'] );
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
		if ( array_key_exists( 'image_focus', $row ) ) {
			$row['image_focus'] = cmm_image_focus( $row['image_focus'] );
		}
		return $row;
	}
}
