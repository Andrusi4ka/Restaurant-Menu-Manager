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

	/**
	 * Settings: the sections on the left, each a panel; all but Shortcodes and Import / export in one form.
	 */
	public static function page_settings() {
		$s        = cmm_settings();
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
							<?php self::general_section( $s ); ?>
						</section>

						<?php self::panel_open( 'design' ); ?>
							<?php self::design_section( $s ); ?>
							<?php self::preview_aside(); ?>
						</section>

						<?php self::panel_open( 'prices' ); ?>
							<?php self::currency_section( $s ); ?>
						</section>

						<?php self::panel_open( 'ordering' ); ?>
							<?php self::order_setup_section(); ?>
						</section>

						<?php self::panel_open( 'texts' ); ?>
							<?php self::texts_section(); ?>
						</section>

						<?php self::panel_open( 'access' ); ?>
							<?php self::access_section(); ?>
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
	 * Settings → General: the fields of the dishes and the menus, the languages.
	 *
	 * @param array $s Settings.
	 */
	protected static function general_section( $s ) {
		?>
		<?php
		// In tabs like Appearance (admin-cart.js: subtabs(); the chosen one is remembered).
		$gtabs = array(
			'features_dish' => __( 'Dish fields', 'restaurant-menu-manager' ),
			'features_menu' => __( 'Menu fields', 'restaurant-menu-manager' ),
			'language'      => __( 'Language', 'restaurant-menu-manager' ),
		);
		?>
		<?php self::subtabs( $gtabs, __( 'General', 'restaurant-menu-manager' ), 'general', 'cmm-gsub-%s', 'cmm-gsubpanel-%s' ); ?>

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
		<?php
	}

	/**
	 * Settings → Prices: the currency, where it stands and the decimals.
	 *
	 * @param array $s Settings.
	 */
	protected static function currency_section( $s ) {
		?>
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
		<?php
	}

	/**
	 * Settings → Access: who can edit the menus (the role “Menu manager”).
	 *
	 */
	protected static function access_section() {
		$users = get_users( array( 'role' => 'cmm_menu_manager' ) );
		?>
		<div class="cmm-card">
			<p><?php esc_html_e( 'Menu access only for an employee: Users → Add New, role “Menu manager”.', 'restaurant-menu-manager' ); ?></p>
			<?php if ( $users ) : ?>
				<p><strong><?php esc_html_e( 'Menu managers now:', 'restaurant-menu-manager' ); ?></strong> <?php echo esc_html( implode( ', ', wp_list_pluck( $users, 'display_name' ) ) ); ?></p>
			<?php endif; ?>
			<p><a class="cmm-btn" href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>"><?php esc_html_e( 'Add user', 'restaurant-menu-manager' ); ?></a></p>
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
