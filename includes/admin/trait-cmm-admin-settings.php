<?php
/**
 * The settings page: its tabs, the texts, the backup, the reset and the
 * saving.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Settings {

	/**
	 * Settings sections: key => [title, dashicon, has fields to save].
	 * The page shows them as a menu on the left with one panel each.
	 */
	protected static function settings_tabs() {
		return array(
			'general'    => array( __( 'General', 'restaurant-menu-manager' ), 'dashicons-admin-generic', true ),
			'ordering'   => array( __( 'Connecting to the website', 'restaurant-menu-manager' ), 'dashicons-admin-plugins', true ),
			'prices'     => array( __( 'Prices', 'restaurant-menu-manager' ), 'dashicons-money-alt', true ),
			'design'     => array( __( 'Appearance', 'restaurant-menu-manager' ), 'dashicons-layout', true ),
			'texts'      => array( __( 'Texts', 'restaurant-menu-manager' ), 'dashicons-editor-textcolor', true ),
			'shortcodes' => array( __( 'Shortcodes', 'restaurant-menu-manager' ), 'dashicons-shortcode', false ),
			'access'     => array( __( 'Access', 'restaurant-menu-manager' ), 'dashicons-groups', false ),
			'import'     => array( __( 'Maintenance', 'restaurant-menu-manager' ), 'dashicons-admin-tools', false ),
		);
	}

	/**
	 * Start of a settings panel.
	 *
	 * @param string $key Section key.
	 */
	protected static function panel_open( $key ) {
		$tab = self::settings_tabs()[ $key ];
		echo '<section class="cmm-panel" id="cmm-tab-' . esc_attr( $key ) . '" data-panel="' . esc_attr( $key ) . '"' . ( $tab[2] ? '' : ' data-nosave' ) . ' aria-labelledby="cmm-tab-' . esc_attr( $key ) . '-title">';
		echo '<h2 class="cmm-panel__title" id="cmm-tab-' . esc_attr( $key ) . '-title" tabindex="-1">' . esc_html( $tab[0] ) . '</h2>';
	}

	public static function page_settings() {
		$s        = cmm_settings();
		$defaults = cmm_default_settings();
		$users    = get_users( array( 'role' => 'cmm_menu_manager' ) );
		?>
		<div class="wrap cmm-admin">
			<h1 class="cmm-h1"><?php esc_html_e( 'Settings', 'restaurant-menu-manager' ); ?></h1>
			<?php self::notice(); ?>
			<div class="cmm-settings">
				<?php // The sections, and under them “Save settings” (for the form on the right: form="…"), staying on the screen. ?>
				<div class="cmm-settings__side">
				<nav class="cmm-settings__nav" aria-label="<?php esc_attr_e( 'Settings sections', 'restaurant-menu-manager' ); ?>">
					<?php foreach ( self::settings_tabs() as $key => $tab ) : ?>
						<a class="cmm-settings__link" href="#cmm-tab-<?php echo esc_attr( $key ); ?>" data-tab="<?php echo esc_attr( $key ); ?>"><span class="dashicons <?php echo esc_attr( $tab[1] ); ?>" aria-hidden="true"></span><?php echo esc_html( $tab[0] ); ?></a>
					<?php endforeach; ?>
				</nav>
				<div class="cmm-savebar"><button type="submit" form="cmm-settings-form" class="cmm-btn cmm-btn--primary cmm-btn--big"><?php esc_html_e( 'Save settings', 'restaurant-menu-manager' ); ?></button></div>
				</div>

				<div class="cmm-settings__body">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="cmm-form" id="cmm-settings-form" data-cmm-unsaved>
						<?php wp_nonce_field( 'cmm_save_settings' ); ?>
						<input type="hidden" name="action" value="cmm_save_settings">
						<input type="hidden" name="tab" value="general">

						<?php self::panel_open( 'general' ); ?>
							<?php
							// In tabs like Appearance (admin-cart.js: subtabs(); the chosen one is remembered).
							$gtabs = array(
								'features_dish' => __( 'Dish fields', 'restaurant-menu-manager' ),
								'features_menu' => __( 'Menu fields', 'restaurant-menu-manager' ),
								'language'      => __( 'Language', 'restaurant-menu-manager' ),
							);
							?>
							<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'General', 'restaurant-menu-manager' ); ?>" data-remember="general">
								<?php $first = true; foreach ( $gtabs as $key => $label ) : ?>
									<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-gsub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-gsubpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
									<?php $first = false; endforeach; ?>
							</div>

							<?php foreach ( array( 'dish', 'menu' ) as $fgroup ) : ?>
								<div class="cmm-subpanel" id="cmm-gsubpanel-features_<?php echo esc_attr( $fgroup ); ?>" role="tabpanel" aria-labelledby="cmm-gsub-features_<?php echo esc_attr( $fgroup ); ?>" data-sub="features_<?php echo esc_attr( $fgroup ); ?>"<?php echo 'dish' === $fgroup ? '' : ' hidden'; ?>>
									<?php self::features_card( $s, $fgroup ); ?>
								</div>
							<?php endforeach; ?>

							<div class="cmm-subpanel" id="cmm-gsubpanel-language" role="tabpanel" aria-labelledby="cmm-gsub-language" data-sub="language" hidden>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Language', 'restaurant-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<?php
									$langs = array(
										'lang_admin' => __( 'Language in the admin', 'restaurant-menu-manager' ),
										'lang_site'  => __( 'Language on the website', 'restaurant-menu-manager' ),
									);
									foreach ( $langs as $k => $label ) :
										?>
										<p class="cmm-field"><label for="cmm-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label>
											<select id="cmm-<?php echo esc_attr( $k ); ?>" name="s[<?php echo esc_attr( $k ); ?>]">
												<option value="" <?php selected( '', $s[ $k ] ); ?>><?php esc_html_e( 'As in the system', 'restaurant-menu-manager' ); ?></option>
												<?php foreach ( CMM_I18n::languages() as $locale => $name ) : ?>
													<option value="<?php echo esc_attr( $locale ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $locale ) ); ?>" <?php selected( $locale, $s[ $k ] ); ?>><?php echo esc_html( $name ); ?></option>
												<?php endforeach; ?>
											</select>
										</p>
									<?php endforeach; ?>
								</div>
							</div>
							</div>
						</section>

						<?php self::panel_open( 'design' ); ?>
							<?php self::design_section( $s ); ?>
							<?php self::preview_aside(); ?>
						</section>

						<?php self::panel_open( 'prices' ); ?>
							<div class="cmm-card">
								<h3><?php esc_html_e( 'Currency', 'restaurant-menu-manager' ); ?></h3>
								<div class="cmm-row">
									<p class="cmm-field"><label for="cmm-currency"><?php esc_html_e( 'Currency', 'restaurant-menu-manager' ); ?></label><input type="text" id="cmm-currency" name="s[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>" class="small-text"></p>
									<p class="cmm-field"><label for="cmm-currency-position"><?php esc_html_e( 'Display', 'restaurant-menu-manager' ); ?></label>
										<select id="cmm-currency-position" name="s[currency_position]">
											<option value="after" <?php selected( 'after', $s['currency_position'] ); ?>>249 kr</option>
											<option value="before" <?php selected( 'before', $s['currency_position'] ); ?>>kr 249</option>
											<option value="dash" <?php selected( 'dash', $s['currency_position'] ); ?>>249,-</option>
										</select>
									</p>
									<p class="cmm-field"><label for="cmm-decimals"><?php esc_html_e( 'Decimals', 'restaurant-menu-manager' ); ?></label>
										<select id="cmm-decimals" name="s[decimals]"><option value="0" <?php selected( 0, (int) $s['decimals'] ); ?>>0</option><option value="2" <?php selected( 2, (int) $s['decimals'] ); ?>>2</option></select>
									</p>
								</div>
							</div>
						</section>

						<?php self::panel_open( 'ordering' ); ?>
							<?php self::order_setup_section(); ?>
						</section>

						<?php self::panel_open( 'texts' ); ?>
							<?php self::texts_section(); ?>
						</section>

						<?php self::panel_open( 'access' ); ?>
							<div class="cmm-card">
								<p><?php esc_html_e( 'Menu access only for an employee: Users → Add New, role “Menu manager”.', 'restaurant-menu-manager' ); ?></p>
								<?php if ( $users ) : ?>
									<p><strong><?php esc_html_e( 'Menu managers now:', 'restaurant-menu-manager' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $users, 'display_name' ) ) ); ?></p>
								<?php endif; ?>
								<p><a class="cmm-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add user', 'restaurant-menu-manager' ); ?></a></p>
							</div>
						</section>

					</form>

					<?php // Only to read and copy: outside the settings form, no “Save settings”. ?>
					<?php self::panel_open( 'shortcodes' ); ?>
						<?php self::shortcode_help(); ?>
					</section>

					<?php self::panel_open( 'import' ); ?>
						<?php self::backup_section(); ?>
					</section>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance: the preview, under the tabs on the right of the
	 * settings, with the settings of the form as they are (admin-preview.js,
	 * CMM_Preview). The box in it stays on the screen while the settings scroll.
	 */
	protected static function preview_aside() {
		?>
		<aside class="cmm-pv" id="cmm-pv" data-url="<?php echo esc_url( CMM_Preview::url() ); ?>" data-title="<?php esc_attr_e( 'Preview of the menu', 'restaurant-menu-manager' ); ?>" aria-label="<?php esc_attr_e( 'Preview', 'restaurant-menu-manager' ); ?>" hidden>
			<div class="cmm-pv__box">
				<div class="cmm-pv__bar">
					<strong class="cmm-pv__title"><?php esc_html_e( 'Preview', 'restaurant-menu-manager' ); ?></strong>
					<?php // Only the part the open tab sets, or the whole page (scrolling, buttons staying at the top …); remembered (admin-preview.js). ?>
					<span class="cmm-pv__mode" role="group" aria-label="<?php esc_attr_e( 'What the preview shows', 'restaurant-menu-manager' ); ?>">
						<button type="button" data-pv-mode="part" aria-pressed="true"><?php esc_html_e( 'Part', 'restaurant-menu-manager' ); ?></button>
						<button type="button" data-pv-mode="whole" aria-pressed="false"><?php esc_html_e( 'Whole page', 'restaurant-menu-manager' ); ?></button>
					</span>
					<?php self::device_switch(); ?>
				</div>
				<div class="cmm-pv__screen"><div class="cmm-pv__stage"></div><span class="cmm-pv__busy spinner is-active" aria-hidden="true"></span></div>
			</div>
		</aside>
		<?php
	}

	/**
	 * Settings → Texts: the texts the customers see, each with the standard
	 * text of the website as the hint. Empty = the standard text.
	 */
	protected static function texts_section() {
		$saved = CMM_Texts::saved();
		// The standard texts as the customers see them: in the language of the website.
		CMM_I18n::load( CMM_I18n::locale( 'site' ) );
		$site = array();
		foreach ( CMM_Texts::groups() as $g ) {
			foreach ( $g[1] as $o ) {
				$site[ $o ] = __( $o, 'restaurant-menu-manager' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- the plugin's own texts.
			}
		}
		CMM_I18n::load( CMM_I18n::locale( 'admin' ) );
		?>
		<input type="hidden" name="cmm_texts_sent" value="1">
		<div class="cmm-card cmm-texts__intro">
			<p><?php esc_html_e( 'The texts your customers see on the website. Write your own text, or leave the field empty for the standard one (shown in grey).', 'restaurant-menu-manager' ); ?></p>
			<p class="cmm-field"><label for="cmm-texts-find" class="screen-reader-text"><?php esc_html_e( 'Find a text', 'restaurant-menu-manager' ); ?></label>
				<input type="search" id="cmm-texts-find" class="regular-text cmm-texts__find" placeholder="<?php esc_attr_e( 'Find a text…', 'restaurant-menu-manager' ); ?>" autocomplete="off">
			</p>
			<p class="cmm-hint cmm-texts__none" hidden><?php esc_html_e( 'No text found.', 'restaurant-menu-manager' ); ?></p>
		</div>
		<?php foreach ( CMM_Texts::groups() as $gid => $g ) : ?>
			<div class="cmm-card cmm-texts__group">
				<h3><?php echo esc_html( $g[0] ); ?></h3>
				<table class="form-table cmm-texts__table" role="presentation">
					<tbody>
						<?php
						foreach ( $g[1] as $o ) :
							$k     = CMM_Texts::key( $o );
							$id    = 'cmm-text-' . $k;
							$value = isset( $saved[ $k ] ) ? $saved[ $k ] : '';
							$long  = strlen( $site[ $o ] ) > 50;
							?>
							<tr class="cmm-texts__row">
								<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( __( $o, 'restaurant-menu-manager' ) ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText ?></label></th>
								<td>
									<?php if ( $long ) : ?>
										<textarea id="<?php echo esc_attr( $id ); ?>" name="t[<?php echo esc_attr( $k ); ?>]" rows="2" class="large-text" placeholder="<?php echo esc_attr( $site[ $o ] ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
									<?php else : ?>
										<input type="text" id="<?php echo esc_attr( $id ); ?>" name="t[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $value ); ?>" class="regular-text" placeholder="<?php echo esc_attr( $site[ $o ] ); ?>">
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endforeach; ?>
		<?php
	}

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
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Maintenance', 'restaurant-menu-manager' ); ?>" data-remember="maint"<?php echo '' !== $open ? ' data-open="' . esc_attr( $open ) . '"' : ''; ?>>
			<?php foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-msub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-msubpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $key === $first ? 'true' : 'false'; ?>" tabindex="<?php echo $key === $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</div>

		<div class="cmm-subpanel" id="cmm-msubpanel-backup" role="tabpanel" aria-labelledby="cmm-msub-backup" data-sub="backup"<?php echo 'backup' === $first ? '' : ' hidden'; ?>>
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
		</div>

		<div class="cmm-subpanel" id="cmm-msubpanel-restore" role="tabpanel" aria-labelledby="cmm-msub-restore" data-sub="restore"<?php echo 'restore' === $first ? '' : ' hidden'; ?>>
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
		</div>

		<div class="cmm-subpanel" id="cmm-msubpanel-reset" role="tabpanel" aria-labelledby="cmm-msub-reset" data-sub="reset"<?php echo 'reset' === $first ? '' : ' hidden'; ?>>
			<?php self::reset_card( $reset ); ?>
			<?php self::delete_all_card( $deleted ); ?>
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

	public static function handle_save_settings() {
		self::guard( 'cmm_save_settings', 'cmm_manage_settings' );
		$in  = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); every value is sanitized below.
		$out = self::sanitize_settings( $in );
		$msg = 'saved';
		update_option( 'cmm_settings', $out );
		// Settings → Texts.
		if ( isset( $_POST['cmm_texts_sent'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
			CMM_Texts::save( isset( $_POST['t'] ) && is_array( $_POST['t'] ) ? wp_unslash( $_POST['t'] ) : array() ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked in guard(); CMM_Texts::save() sanitizes.
		}

		// The chosen order form needs a field for the order (WPForms puts only its
		// own fields into the e-mail and the entries): add it when it is missing.
		CMM_WPForms::forget();
		$form = CMM_WPForms::order_form();
		if ( $form && ! $form['field_id'] && CMM_WPForms::add_order_field( $form['form_id'] ) ) {
			$msg = 'fieldadded';
		}

		// Back to the section that was open.
		$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		self::back( admin_url( 'admin.php?page=cmm-settings' ), $msg, isset( self::settings_tabs()[ $tab ] ) ? 'cmm-tab-' . $tab : '' );
	}
}
