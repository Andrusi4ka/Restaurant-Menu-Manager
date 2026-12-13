<?php
/**
 * Settings → Appearance → Cart icon: what it shows (presets on each screen),
 * its picture, size, text and look.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Cart_Icon {

	/**
	 * Settings → Appearance → Cart icon: how the cart icon looks and where to put it.
	 */
	protected static function icon_tab() {
		$s = cmm_settings();
		self::icon_presets_card( $s );
		self::icon_style_card( $s );
	}

	/**
	 * Appearance → Cart icon → Presets: what the icon shows on each screen.
	 *
	 * @param array $s Settings.
	 */
	protected static function icon_presets_card( $s ) {
		// Presets (as the cart's): what the icon shows, three small pictures, on each screen (the icons at the right choose it). A tablet or
		// phone with none chosen (the hidden empty choice): as the larger screen, its tile outlined (admin-cart.js: syncIconView()).
		$views    = cmm_dev_values( $s['cart_icon_view'] );
		$tip_view = __( 'What the cart icon shows: the icon, the text (like a normal menu item) or both. On each screen (the icons at the right); on a tablet or phone, until one is chosen: as on the larger screen (its tile outlined).', 'restaurant-menu-manager' );
		$tiles    = array(
			'icon' => __( 'Icon', 'restaurant-menu-manager' ),
			'text' => __( 'Text', 'restaurant-menu-manager' ),
			'both' => __( 'Icon and text', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-card cmm-iconpreset">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_view ); ?>" data-tip="<?php echo esc_attr( $tip_view ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states"><?php self::device_switch(); ?></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<?php $on = 'd' === $dev && '' === $views['d'] ? 'icon' : $views[ $dev ]; ?>
					<div class="cmm-tilepick__list cmm-dev-input cmm-iconviews" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>>
						<?php if ( 'd' !== $dev ) : ?>
							<input type="radio" class="cmm-icon-view" name="s[cart_icon_view][<?php echo esc_attr( $dev ); ?>]" value="" hidden <?php checked( '', $on ); ?>>
						<?php endif; ?>
						<?php foreach ( $tiles as $k => $label ) : ?>
							<label class="cmm-tilepick__item">
								<input type="radio" class="cmm-icon-view" name="s[cart_icon_view][<?php echo esc_attr( $dev ); ?>]" value="<?php echo esc_attr( $k ); ?>" aria-label="<?php echo esc_attr( $label . ' – ' . $meta[0] ); ?>" <?php checked( $k, $on ); ?>>
								<span class="cmm-icondemo" aria-hidden="true"><span class="cmm-icondemo__in">
									<?php if ( 'text' !== $k ) : ?>
										<span class="cmm-icondemo__pic"><?php echo CMM_Cart::svg( 28 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?><b>3</b></span>
									<?php endif; ?>
									<?php if ( 'icon' !== $k ) : ?>
										<span class="cmm-icondemo__text"><?php echo esc_html( CMM_Cart::icon_text() ); ?></span>
									<?php endif; ?>
									<?php if ( 'text' === $k ) : ?>
										<b>3</b>
									<?php endif; ?>
								</span></span>
								<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			</fieldset>
		</div>
		<?php
	}

	/**
	 * Appearance → Cart icon → Style of the cart icon: the icon, the text and where it shows, in tabs.
	 *
	 * @param array $s Settings.
	 */
	protected static function icon_style_card( $s ) {
		$img = (int) $s['cart_icon_img'];
		$url = $img ? wp_get_attachment_image_url( $img, 'medium' ) : '';
		// Style of the cart icon (no preview of its own: the Presets show it), in tabs: the icon (only with a preset that shows it), the text, the number and sum.
		$stabs = array(
			'icon' => __( 'Icon', 'restaurant-menu-manager' ),
			'text' => __( 'Text', 'restaurant-menu-manager' ),
			'info' => __( 'Number and sum', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-card cmm-cartset">
			<h3><?php esc_html_e( 'Style of the cart icon', 'restaurant-menu-manager' ); ?></h3>
			<?php self::subtabs( $stabs, __( 'Style of the cart icon', 'restaurant-menu-manager' ), 'cmm-cis', 'cmm-cis-%s-tab', 'cmm-cis-%s' ); ?>

			<div role="tabpanel" id="cmm-cis-icon" aria-labelledby="cmm-cis-icon-tab">
				<?php // Its picture, its size on each screen. The tab is there only with a preset that shows the icon (on the screen chosen; admin-cart.js). ?>
				<div class="cmm-cartset__actions">
					<?php self::image_tile( 's[cart_icon_img]', $img, (string) $url, __( 'Back to the standard icon', 'restaurant-menu-manager' ), __( 'Replace the icon', 'restaurant-menu-manager' ) ); ?>
				</div>
				<div class="cmm-sizegrid cmm-sizegrid--4 cmm-cartset__fields">
					<?php self::device_field( 'cart_icon_size', __( 'Size of the icon', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_size'] ), array( 'min' => 14, 'max' => 64, 'unit' => 'px', 'chain' => '22' ) ); ?>
				</div>
			</div>

			<div role="tabpanel" id="cmm-cis-text" aria-labelledby="cmm-cis-text-tab" hidden>
				<?php // The text, then as the other texts: the font fields and Color (Basics → Fonts: the main and headings fonts). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<p class="cmm-field cmm-cartset__textfield"><label for="cmm-cart-icon-text"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></label>
						<input type="text" id="cmm-cart-icon-text" name="s[cart_icon_text]" value="<?php echo esc_attr( $s['cart_icon_text'] ); ?>" placeholder="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>" data-default="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>">
					</p>
				</div>
				<?php
				self::type_grid(
					$s,
					'carticon',
					static function () use ( $s ) {
						?>
						<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
							<?php self::color_pick( 's[type_carticon_color]', (string) $s['type_carticon_color'], (string) $s['text_color'], 'Color', true ); ?>
						</div>
						<?php
					}
				);
				?>
			</div>

			<div role="tabpanel" id="cmm-cis-info" aria-labelledby="cmm-cis-info-tab" hidden>
				<?php // What stands next to the icon or the text, on each screen (tablet / phone empty: as the larger screen). ?>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php self::device_field( 'cart_icon_show', __( 'Next to the icon or text', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_show'] ), array( 'choices' => CMM_Cart::icon_shows(), 'labels' => true, 'chain' => '' ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}
}
