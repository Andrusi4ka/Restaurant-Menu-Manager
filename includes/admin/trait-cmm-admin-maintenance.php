<?php
/**
 * Settings → Maintenance: backup, restoring, resetting the settings and
 * deleting everything, in tabs.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Maintenance {

	/**
	 * Settings → Maintenance, in tabs (as General): Backup (download, full or only the dishes), Restore (from
	 * a backup, CMM_Backup) and Reset and delete (the settings back to the defaults, delete everything).
	 * After one of them the page opens on its tab, with its result.
	 */
	protected static function backup_section() {
		$result = CMM_Backup::take_result();
		// The results of "Reset the settings" and "Delete everything" are shown in their own boxes.
		$reset   = $result && isset( $result['for'] ) && 'reset' === $result['for'] ? $result : null;
		$deleted = $result && isset( $result['for'] ) && 'delete' === $result['for'] ? $result : null;
		$result  = $deleted || $reset ? null : $result;
		$open    = $result ? 'restore' : ( $reset || $deleted ? 'reset' : '' );
		$tabs    = array(
			'backup'  => __( 'Backup', 'restaurant-menu-manager' ),
			'restore' => __( 'Restoring', 'restaurant-menu-manager' ),
			'reset'   => __( 'Reset and delete', 'restaurant-menu-manager' ),
		);
		$first   = '' !== $open ? $open : 'backup';
		$no_zip  = CMM_Backup::available() ? '' : '<div class="notice notice-warning inline"><p>' . esc_html__( 'This server cannot make ZIP files (the PHP extension “zip” is missing).', 'restaurant-menu-manager' ) . '</p></div>';
		?>
		<?php self::subtabs( $tabs, __( 'Maintenance', 'restaurant-menu-manager' ), 'maint', 'cmm-msub-%s', 'cmm-msubpanel-%s', array( 'first' => $first, 'open' => $open ) ); ?>

		<div class="cmm-subpanel" id="cmm-msubpanel-backup" role="tabpanel" aria-labelledby="cmm-msub-backup" data-sub="backup"<?php echo 'backup' === $first ? '' : ' hidden'; ?>>
			<?php self::download_card( $no_zip ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-msubpanel-restore" role="tabpanel" aria-labelledby="cmm-msub-restore" data-sub="restore"<?php echo 'restore' === $first ? '' : ' hidden'; ?>>
			<?php self::restore_card( $result, $no_zip ); ?>
		</div>

		<div class="cmm-subpanel" id="cmm-msubpanel-reset" role="tabpanel" aria-labelledby="cmm-msub-reset" data-sub="reset"<?php echo 'reset' === $first ? '' : ' hidden'; ?>>
			<?php self::reset_card( $reset ); ?>
			<?php self::delete_all_card( $deleted ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Maintenance → Backup: a full backup or only the dishes.
	 *
	 * @param string $no_zip The notice when the server cannot make ZIP files ('' = it can).
	 */
	protected static function download_card( $no_zip ) {
		?>
		<div class="cmm-card cmm-bk">
			<h3><?php esc_html_e( 'Download a backup', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( 'A ZIP file with the photos in it, which only this plugin can open. For a copy before big changes or to move the menu to another website.', 'restaurant-menu-manager' ); ?></p>
			<?php if ( '' !== $no_zip ) : ?>
				<?php echo $no_zip; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			<?php else : ?>
				<div class="cmm-bk__opts">
					<div class="cmm-bk__opt">
						<h4><?php esc_html_e( 'Full backup', 'restaurant-menu-manager' ); ?></h4>
						<p><strong><?php esc_html_e( 'In it:', 'restaurant-menu-manager' ); ?></strong> <?php esc_html_e( 'dishes, categories, menus, photos – and all the settings (appearance, connecting to the website, general, prices) and the texts.', 'restaurant-menu-manager' ); ?></p>
						<p class="cmm-hint"><?php esc_html_e( 'Restoring it makes the menu on the other website the same as here: the dishes and the look.', 'restaurant-menu-manager' ); ?></p>
						<p class="cmm-bk__btn"><a class="cmm-btn cmm-btn--primary cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_backup_export' ), 'cmm_backup_export' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Download full backup (ZIP)', 'restaurant-menu-manager' ); ?></a></p>
					</div>
					<div class="cmm-bk__opt">
						<h4><?php esc_html_e( 'Only the dishes', 'restaurant-menu-manager' ); ?></h4>
						<p><strong><?php esc_html_e( 'In it:', 'restaurant-menu-manager' ); ?></strong> <?php esc_html_e( 'dishes, categories, menus, photos. No settings and no texts.', 'restaurant-menu-manager' ); ?></p>
						<p class="cmm-hint"><?php esc_html_e( 'Restoring it changes the dishes, not the look: the website keeps its own settings and texts.', 'restaurant-menu-manager' ); ?></p>
						<p class="cmm-bk__btn"><a class="cmm-btn cmm-btn--big" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cmm_backup_export&only=data' ), 'cmm_backup_export' ) ); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span><?php esc_html_e( 'Download only the dishes (ZIP)', 'restaurant-menu-manager' ); ?></a></p>
					</div>
				</div>
				<p class="cmm-hint"><?php esc_html_e( 'Never in a backup: the pages of the website with the menu on them, the WPForms form and the orders sent with it, the theme.', 'restaurant-menu-manager' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Maintenance → Restore: the result of the last restore, the form and how it works.
	 *
	 * @param array|null $result The result of the last restore.
	 * @param string     $no_zip The notice when the server cannot make ZIP files ('' = it can).
	 */
	protected static function restore_card( $result, $no_zip ) {
		?>
		<div class="cmm-card cmm-orderset">
			<h3><?php esc_html_e( 'Restore from a backup', 'restaurant-menu-manager' ); ?></h3>
			<?php self::restore_result( $result ); ?>
			<?php if ( '' !== $no_zip ) : ?>
				<?php echo $no_zip; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
			<?php else : ?>
				<div class="cmm-orderset__grid">
					<div class="cmm-orderset__main">
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<?php wp_nonce_field( 'cmm_backup_import' ); ?>
							<input type="hidden" name="action" value="cmm_backup_import">
							<p><input type="file" name="cmm_backup" accept=".zip,application/zip" required></p>
							<p class="cmm-hint"><?php echo esc_html( sprintf( /* translators: %s: file size */ __( 'Largest file this server accepts: %s.', 'restaurant-menu-manager' ), size_format( wp_max_upload_size() ) ) ); ?></p>
							<label class="cmm-choice"><input type="checkbox" name="cmm_keep_settings" value="1"> <?php esc_html_e( 'Keep the settings and texts of this website (only the dishes from the file; the look does not change)', 'restaurant-menu-manager' ); ?></label>
							<label class="cmm-choice"><input type="checkbox" name="cmm_confirm" value="1" required> <?php esc_html_e( 'I understand that the current menu data will be replaced', 'restaurant-menu-manager' ); ?></label>
							<p><button type="submit" class="cmm-btn cmm-btn--danger cmm-btn--big" data-confirm="<?php esc_attr_e( 'Replace all dishes, categories and menus with the ones in the backup?', 'restaurant-menu-manager' ); ?>"><?php esc_html_e( 'Restore', 'restaurant-menu-manager' ); ?></button></p>
						</form>
					</div>
					<?php
					self::howto_list(
						'cmm-howto-restore',
						__( 'How restoring works', 'restaurant-menu-manager' ),
						array(
							array(
								__( 'Keep a copy', 'restaurant-menu-manager' ),
								__( 'Download a backup of the current menu first (the Backup tab) if you may need it.', 'restaurant-menu-manager' ),
							),
							array(
								__( 'Choose the file', 'restaurant-menu-manager' ),
								__( 'A ZIP made with “Download a backup” on this or another website.', 'restaurant-menu-manager' ),
							),
							array(
								__( 'Choose what to take', 'restaurant-menu-manager' ),
								__( 'A full backup also brings its settings and texts, unless “Keep the settings and texts of this website” is ticked; the order form and the cart page only when the same ones are on this website. A backup of only the dishes: the settings and texts of this website stay.', 'restaurant-menu-manager' ),
							),
							array(
								__( 'Restore the backup', 'restaurant-menu-manager' ),
								__( 'All dishes, categories and menus on this website are replaced with the ones in the file. Photos are added to the media library; the ones already there are used again, nothing is deleted.', 'restaurant-menu-manager' ),
							),
						)
					);
					?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Maintenance → Restore: the result of the last restore (once).
	 *
	 * @param array|null $result CMM_Backup::take_result() of a restore, or null.
	 */
	protected static function restore_result( $result ) {
		if ( ! $result ) {
			return;
		}
		if ( ! empty( $result['error'] ) ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html( $result['error'] ) . '</p></div>';
			return;
		}
		$text = sprintf(
			/* translators: 1: categories, 2: dishes, 3: menus, 4: photos */
			__( 'The backup has been restored: %1$d categories, %2$d dishes, %3$d menus, %4$d photos.', 'restaurant-menu-manager' ),
			$result['categories'],
			$result['dishes'],
			$result['menus'],
			$result['photos']
		);
		if ( $result['failed'] ) {
			/* translators: %d: number of photos */
			$text .= ' ' . sprintf( _n( '%d photo could not be added.', '%d photos could not be added.', $result['failed'], 'restaurant-menu-manager' ), $result['failed'] );
		}
		if ( ! empty( $result['kept'] ) ) {
			$text .= ' ' . __( 'The settings and texts of this website stay as they were.', 'restaurant-menu-manager' );
		} elseif ( isset( $result['texts'] ) ) {
			$text .= ' ' . __( 'The settings and texts are restored too.', 'restaurant-menu-manager' );
		}
		echo '<div class="notice notice-success inline"><p>' . esc_html( $text ) . '</p></div>';
		if ( ! empty( $result['notes'] ) ) {
			echo '<div class="notice notice-warning inline">';
			foreach ( (array) $result['notes'] as $note ) {
				echo '<p>' . esc_html( $note ) . '</p>';
			}
			echo '</div>';
		}
	}

	/**
	 * Settings → Maintenance: “Reset the settings” (all of them and the
	 * texts, back to the defaults; the menu data stays), and “Undo” while the
	 * ones before are kept (CMM_Backup::reset_settings(), undo_reset()).
	 *
	 * @param array|null $result The last result of it (once), or null.
	 */
	protected static function reset_card( $result ) {
		$before = get_option( CMM_Backup::BEFORE_RESET );
		?>
		<div class="cmm-card" id="cmm-reset">
			<h3><?php esc_html_e( 'Reset the settings', 'restaurant-menu-manager' ); ?></h3>
			<?php if ( $result && ! empty( $result['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
			<?php elseif ( $result ) : ?>
				<div class="notice notice-success inline"><p><?php echo esc_html( 'undo' === $result['done'] ? __( 'The settings are back as they were before the reset.', 'restaurant-menu-manager' ) : __( 'The settings and texts are back to the defaults.', 'restaurant-menu-manager' ) ); ?></p></div>
			<?php endif; ?>
			<p><?php esc_html_e( 'All the settings of the plugin – appearance, connecting to the website, general, prices and texts – back to the defaults. The dishes, categories, menus, prices and photos stay.', 'restaurant-menu-manager' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-reset__form">
				<?php wp_nonce_field( 'cmm_reset_settings' ); ?>
				<input type="hidden" name="action" value="cmm_reset_settings">
				<button type="submit" class="cmm-btn cmm-btn--danger" data-confirm="<?php esc_attr_e( 'Reset all the settings? The dishes, categories and menus stay. Afterwards it can be undone here.', 'restaurant-menu-manager' ); ?>"><span class="dashicons dashicons-image-rotate" aria-hidden="true"></span><?php esc_html_e( 'Reset the settings', 'restaurant-menu-manager' ); ?></button>
			</form>
			<?php if ( is_array( $before ) ) : ?>
				<?php // One step back: the settings before the last reset. ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-reset__form">
					<?php wp_nonce_field( 'cmm_reset_undo' ); ?>
					<input type="hidden" name="action" value="cmm_reset_undo">
					<p class="cmm-hint">
						<?php
						// In numbers: the month's name would be in the language of WordPress, not of the plugin.
						/* translators: %s: date and time */
						echo esc_html( sprintf( __( 'Reset on %s.', 'restaurant-menu-manager' ), wp_date( 'd.m.Y H:i', (int) $before['time'] ) ) );
						?>
					</p>
					<button type="submit" class="cmm-btn" data-confirm="<?php esc_attr_e( 'Put the settings back as they were before the reset? What was changed since then is replaced.', 'restaurant-menu-manager' ); ?>"><span class="dashicons dashicons-undo" aria-hidden="true"></span><?php esc_html_e( 'Put the settings back as before the reset', 'restaurant-menu-manager' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Maintenance: "Delete everything", with the password of the user
	 * logged in (CMM_Backup::delete_all()).
	 *
	 * @param array|null $result The last result of it (once), or null.
	 */
	protected static function delete_all_card( $result ) {
		$user = wp_get_current_user();
		?>
		<div class="cmm-card cmm-danger-zone" id="cmm-delete-all">
			<h3><?php esc_html_e( 'Delete everything', 'restaurant-menu-manager' ); ?></h3>
			<?php if ( $result && ! empty( $result['error'] ) ) : ?>
				<div class="notice notice-error inline"><p><?php echo esc_html( $result['error'] ); ?></p></div>
			<?php elseif ( $result ) : ?>
				<div class="notice notice-success inline"><p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: categories, 2: dishes, 3: menus */
							__( 'Everything has been deleted: %1$d categories, %2$d dishes, %3$d menus.', 'restaurant-menu-manager' ),
							$result['categories'],
							$result['dishes'],
							$result['menus']
						)
					);
					if ( ! empty( $result['settings'] ) ) {
						echo ' ' . esc_html__( 'The settings and texts are back to the defaults.', 'restaurant-menu-manager' );
					}
					?>
				</p></div>
			<?php endif; ?>
			<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'All dishes, categories, menus and orders not yet sent are deleted for good.', 'restaurant-menu-manager' ); ?></strong> <?php esc_html_e( 'Photos stay in the media library. Download a backup first if you may need the menu again.', 'restaurant-menu-manager' ); ?></p></div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
				<?php wp_nonce_field( 'cmm_delete_all' ); ?>
				<input type="hidden" name="action" value="cmm_delete_all">
				<p><label class="cmm-choice"><input type="checkbox" name="cmm_reset_settings" value="1"> <?php esc_html_e( 'Also put the settings and texts back to the defaults', 'restaurant-menu-manager' ); ?></label></p>
				<p class="cmm-field">
					<label for="cmm-delete-password">
						<?php
						/* translators: %s: user name */
						echo esc_html( sprintf( __( 'Your password (%s)', 'restaurant-menu-manager' ), $user->user_login ) );
						?>
					</label>
					<input type="password" id="cmm-delete-password" name="cmm_password" autocomplete="current-password" required>
				</p>
				<p><button type="submit" class="cmm-btn cmm-btn--danger cmm-btn--big" data-confirm="<?php esc_attr_e( 'Delete all dishes, categories and menus? This cannot be undone.', 'restaurant-menu-manager' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span><?php esc_html_e( 'Delete everything', 'restaurant-menu-manager' ); ?></button></p>
			</form>
		</div>
		<?php
	}
}
