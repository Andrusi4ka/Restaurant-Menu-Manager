<?php
/**
 * Settings → Appearance: Cart (how it opens, its arrangement, content and look)
 * and Cart icon.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Design_Cart {

	/**
	 * Settings → Appearance → Cart: one page, without inner tabs (before 2026-12-13 Cart and Look of the cart). The cart icon: its own tab (Appearance → Cart icon).
	 */
	protected static function cart_design() {
		self::cart_look_tab();
	}

	/**
	 * Settings → Appearance → Cart: first the behaviour (the floating button, the message after “Add”), the presets (how the cart
	 * opens, its page), the arrangement (width, side, backdrop), the content of the cart (what it shows), then the look of the cart in tabs: the window (its background, frame, shadow), its title, the photo of a dish, the total
	 * and the bottom. Empty: as the design.
	 */
	protected static function cart_look_tab() {
		$s = cmm_settings();
		self::cart_behaviour_card( $s );
		self::cart_presets_card( $s );
		self::cart_place_card( $s );
		self::cart_content_card( $s );
		self::cart_look_card( $s );
	}

	/**
	 * Appearance → Cart → Behaviour: the floating button, the message after “Add”.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_behaviour_card( $s ) {
		?>
		<?php $tip_beh = __( 'Besides the cart icon in the menu of the website.', 'restaurant-menu-manager' ); ?>
		<div class="cmm-card">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_beh ); ?>" data-tip="<?php echo esc_attr( $tip_beh ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_float]" value="1" <?php checked( ! empty( $s['cart_float'] ) ); ?>> <?php esc_html_e( 'A floating cart button on pages with a menu (at the bottom of the screen, when something is in the cart)', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_toast]" value="1" <?php checked( ! empty( $s['cart_toast'] ) ); ?>> <?php esc_html_e( 'A short message after “Add” (“Added to the cart” with “Open the cart”, at the bottom of the screen)', 'restaurant-menu-manager' ); ?></label>
		</div>
		<?php
	}

	/**
	 * Appearance → Cart → Presets: what a click on the cart icon or button opens.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_presets_card( $s ) {
		?>
		<?php
		// Presets (as Dish window → Presets): what a click on the cart icon or button opens, each a small picture; the page, its choice below.
		$tip_pre = __( 'What a click on the cart icon or button opens. Side panel: the cart at the side of the page, the whole height (its side: Arrangement). Window: the cart in the middle of the screen. Page: goes to a page with [cmm_cart], chosen below.', 'restaurant-menu-manager' );
		$presets = array(
			'panel' => __( 'Side panel', 'restaurant-menu-manager' ),
			'modal' => __( 'Window', 'restaurant-menu-manager' ),
			'page'  => __( 'Page', 'restaurant-menu-manager' ),
		);
		$click   = isset( $presets[ $s['cart_click'] ] ) ? $s['cart_click'] : 'panel';
		?>
		<div class="cmm-card cmm-cartpreset">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_pre ); ?>" data-tip="<?php echo esc_attr( $tip_pre ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<fieldset class="cmm-field cmm-tilepick cmm-gridstyles">
				<legend class="screen-reader-text"><?php esc_html_e( 'Presets', 'restaurant-menu-manager' ); ?></legend>
				<div class="cmm-tilepick__list">
					<?php foreach ( $presets as $k => $label ) : ?>
						<label class="cmm-tilepick__item">
							<input type="radio" class="cmm-cart-click" name="s[cart_click]" value="<?php echo esc_attr( $k ); ?>" <?php checked( $k, $click ); ?>>
							<span class="cmm-dmdemo cmm-dmdemo--cart-<?php echo esc_attr( $k ); ?>" aria-hidden="true"><i><b></b><u></u></i></span>
							<span class="cmm-tilepick__label"><?php echo esc_html( $label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
			<div class="cmm-cart-pagefield"<?php echo 'page' === $s['cart_click'] ? '' : ' hidden'; ?>>
				<?php $page_tip = __( 'Put [cmm_cart] on that page: the cart is shown there. What “Continue to order” does: Settings → Connecting to the website → Order form.', 'restaurant-menu-manager' ); ?>
				<p class="cmm-field"><span class="cmm-label-row"><label for="cmm-cart-page"><?php esc_html_e( 'Page', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $page_tip ); ?>" data-tip="<?php echo esc_attr( $page_tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span>
					<?php
					wp_dropdown_pages(
						array(
							'name'              => 's[cart_page_id]',
							'id'                => 'cmm-cart-page',
							'selected'          => (int) $s['cart_page_id'],
							'show_option_none'  => __( '— Choose a page —', 'restaurant-menu-manager' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- an argument of wp_dropdown_pages(), which escapes it.
							'option_none_value' => '0',
						)
					);
					?>
				</p>
				<?php if ( 'page' === $s['cart_click'] && ! CMM_Cart::cart_page_url() ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Choose a published page. Until then the cart opens at the side of the page.', 'restaurant-menu-manager' ); ?></p></div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Appearance → Cart → Arrangement: its width, side, the page behind it.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_place_card( $s ) {
		?>
		<?php
		// Where and how wide the cart opens, the page behind it, (as Dish window → Arrangement).
		$tip_w   = __( 'Width: the most the cart takes; on a narrower screen it is narrower. Empty on the computer: 440 px for the panel, 560 px for the window; on a tablet or phone: as on the larger screen.', 'restaurant-menu-manager' );
		$tip_arr = __( 'Where and how wide the cart opens, and the page behind it. Side: of the panel (the window opens in the middle). Backdrop: the colour over the page behind the cart (its opacity in the colour). Empty: as now (the greyed value).', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-cartlook">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Arrangement', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_arr ); ?>" data-tip="<?php echo esc_attr( $tip_arr ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php // One row: the width, the side of the panel, the colour behind (the cart's own background: Look of the cart → Window). The close button: as Basics. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php self::device_field( 'cartv_width', 'Width', cmm_dev_values( $s['cartv_width'] ), array( 'min' => 260, 'max' => 1600, 'unit' => 'px', 'chain' => '440', 'tip' => $tip_w ) ); ?>
				<p class="cmm-field"><label for="cmm-cartv-side"><?php esc_html_e( 'Side of the panel', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-side" name="s[cartv_side]">
						<option value="right" <?php selected( 'right', $s['cartv_side'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
						<option value="left" <?php selected( 'left', $s['cartv_side'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<div class="cmm-field">
					<label><?php echo esc_html( 'Backdrop' ); ?></label>
					<?php self::color_pick( 's[cartv_overlay]', (string) $s['cartv_overlay'], 'rgba(0,0,0,0.45)', 'Backdrop', true ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Appearance → Cart → Content of the cart: what the cart shows.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_content_card( $s ) {
		?>
		<?php // Content of the cart: what the cart shows (its texts: Settings → Texts). ?>
		<div class="cmm-card">
			<h3><?php esc_html_e( 'Content of the cart', 'restaurant-menu-manager' ); ?></h3>
			<?php foreach ( CMM_Cart::parts() as $p => $label ) : ?>
				<?php if ( 'note' === $p ) : ?>
					<?php $tip_note = __( 'Under “Continue to order”. Its text: Settings → Texts. Keep a sentence that the order is not binding until you confirm it.', 'restaurant-menu-manager' ); ?>
					<div class="cmm-choice-row">
						<label class="cmm-choice"><input type="checkbox" name="s[cart_show_note]" value="1" <?php checked( ! empty( $s['cart_show_note'] ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_note ); ?>" data-tip="<?php echo esc_attr( $tip_note ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</div>
				<?php else : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[cart_show_<?php echo esc_attr( $p ); ?>]" value="1" <?php checked( ! empty( $s[ 'cart_show_' . $p ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Appearance → Cart → Look of the cart: its parts in tabs.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_look_card( $s ) {
		?>
		<?php // The look of the cart, in tabs (as Dish window → Content of the window): the window, its title, the photo, the name and the price of a dish, the total and the bottom. ?>
		<?php $tip = __( 'Empty: as now. The panel at the side or the window in the middle (Presets); the cart on its own page takes the lines, the total and the fonts.', 'restaurant-menu-manager' ); ?>
		<div class="cmm-card cmm-cartlook">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Look of the cart', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php
			$tabs = array(
				'window' => __( 'Window', 'restaurant-menu-manager' ),
				'title'  => __( 'Title', 'restaurant-menu-manager' ),
				'photo'  => __( 'Photo of the dish', 'restaurant-menu-manager' ),
				'name'   => __( 'Name of the dish', 'restaurant-menu-manager' ),
				'price'  => __( 'Price of the dish', 'restaurant-menu-manager' ),
				'total'  => __( 'Total and bottom', 'restaurant-menu-manager' ),
				'button' => __( 'Button', 'restaurant-menu-manager' ),
			);
			?>
			<?php self::subtabs( $tabs, __( 'Look of the cart', 'restaurant-menu-manager' ), 'cmm-cartv', 'cmm-cartv-%s-tab', 'cmm-cartv-%s' ); ?>

			<?php self::cart_tab_window( $s ); ?>

			<?php self::cart_tab_title( $s ); ?>

			<?php self::cart_tab_photo( $s ); ?>

			<?php self::cart_tab_name( $s ); ?>

			<?php self::cart_tab_price( $s ); ?>

			<?php self::cart_tab_total( $s ); ?>

			<?php self::cart_tab_button( $s ); ?>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Window: its background, frame, shadow and the lines between the dishes.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_window( $s ) {
		?>
		<div role="tabpanel" id="cmm-cartv-window" aria-labelledby="cmm-cartv-window-tab">
			<?php // As Dish window → Style of the dish window: the frame, then Background-color → Border-style → Border-color, then the shadow. ?>
			<?php self::frame_field( $s, 'cartv' ); ?>
			<?php $bd_off = cmm_box_has( $s['cartv_border'] ) ? '' : ' is-off'; // Border-style and Border-color greyed without a border (admin-cart.js: borderLook()). ?>
			<div class="cmm-boxset__border">
				<div class="cmm-field">
					<span class="cmm-boxset__label"><label><?php echo esc_html( 'Background-color' ); ?></label></span>
					<?php self::color_pick( 's[cartv_bg]', (string) $s['cartv_bg'], '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff', 'background-color', true ); ?>
				</div>
				<p class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>"><label for="cmm-cartv-border-style">Border-style</label>
					<select id="cmm-cartv-border-style" name="s[cartv_border_style]"<?php echo $bd_off ? ' tabindex="-1"' : ''; ?>>
						<?php self::border_style_options( $s['cartv_border_style'] ); ?>
					</select>
				</p>
				<div class="cmm-field cmm-bdep<?php echo esc_attr( $bd_off ); ?>">
					<span class="cmm-boxset__label"><label><?php echo esc_html( 'Border-color' ); ?></label></span>
					<?php self::color_pick( 's[cartv_border_color]', (string) $s['cartv_border_color'], cmm_line_color( $s ), 'Border-color', true ); ?>
				</div>
			</div>
			<div class="cmm-mi-shadow">
				<?php self::shadow_fields( $s, 'cartv', array() ); ?>
			</div>
			<?php
			// The line between the dishes: a switch as Box-shadow. Off: “none” (the hidden field; the list, off, is not sent); on: its style (admin-cart.js).
			$line_on = 'none' !== $s['cartv_line_style'];
			?>
			<div class="cmm-cartv-line">
				<input type="hidden" name="s[cartv_line_style]" value="none">
				<label class="cmm-choice"><input type="checkbox" class="cmm-cartv-line-on" <?php checked( $line_on ); ?>> <?php esc_html_e( 'Line between the dishes', 'restaurant-menu-manager' ); ?></label>
				<div class="cmm-cartv-line__more"<?php echo $line_on ? '' : ' hidden'; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<p class="cmm-field"><label for="cmm-cartv-line-style">Border-style</label>
							<select id="cmm-cartv-line-style" name="s[cartv_line_style]"<?php disabled( ! $line_on ); ?>>
								<option value="" <?php selected( '', $s['cartv_line_style'] ); ?>>solid</option>
								<option value="dotted" <?php selected( 'dotted', $s['cartv_line_style'] ); ?>>dotted</option>
								<option value="dashed" <?php selected( 'dashed', $s['cartv_line_style'] ); ?>>dashed</option>
							</select>
						</p>
						<?php self::px_number( $s, 'cartv_dline_width', 'Border-width', 0, 20, '1' ); ?>
						<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Border-color' ); ?></label></div>
							<?php self::color_pick( 's[cartv_dline_color]', (string) $s['cartv_dline_color'], cmm_line_color( $s ), 'Border-color', true ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Title.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_title( $s ) {
		?>
		<div role="tabpanel" id="cmm-cartv-title" aria-labelledby="cmm-cartv-title-tab" hidden>
			<?php
			// As Dish window → Content of the window → Name: the font fields, Color; here also the background of the top and Text-align.
			self::type_grid(
				$s,
				'carttitle',
				static function () use ( $s ) {
					?>
					<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
						<?php self::color_pick( 's[cartv_title_color]', (string) $s['cartv_title_color'], (string) $s['text_color'], 'Color', true ); ?>
					</div>
					<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Background-color' ); ?></label></div>
						<?php self::color_pick( 's[cartv_head_bg]', (string) $s['cartv_head_bg'], 'rgba(0,0,0,0)', 'Background-color', true ); ?>
					</div>
					<div class="cmm-field"><div class="cmm-resp__head"><label for="cmm-cartv-title-align">Text-align</label></div>
						<select id="cmm-cartv-title-align" name="s[cartv_title_align]">
							<option value="" <?php selected( '', $s['cartv_title_align'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
							<option value="center" <?php selected( 'center', $s['cartv_title_align'] ); ?>><?php esc_html_e( 'Centre', 'restaurant-menu-manager' ); ?></option>
						</select>
					</div>
					<?php
				}
			);
			?>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Photo of the dish.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_photo( $s ) {
		?>
		<div role="tabpanel" id="cmm-cartv-photo" aria-labelledby="cmm-cartv-photo-tab" hidden>
			<?php
			// As Dish window → Photo: each screen its own switch (the icons at its right choose the screen); off on the screen chosen: its
			// fields hidden (admin-cart.js). Its size and corners on each screen, as Dish cards → Photo (no place: always on the left).
			$img_on = cmm_dev_bools( $s['cart_show_img'] );
			?>
			<div class="cmm-dmc-head">
				<span>
				<?php foreach ( self::devices() as $dev => $meta ) : ?>
					<label class="cmm-choice cmm-dev-input cmm-cart-img-on" data-dev="<?php echo esc_attr( $dev ); ?>"<?php echo 'd' === $dev ? '' : ' hidden'; ?>><input type="hidden" name="s[cart_show_img][<?php echo esc_attr( $dev ); ?>]" value="0"><input type="checkbox" class="cmm-cart-img" name="s[cart_show_img][<?php echo esc_attr( $dev ); ?>]" value="1" aria-label="<?php echo esc_attr( __( 'Show the photo', 'restaurant-menu-manager' ) . ' – ' . $meta[0] ); ?>" <?php checked( $img_on[ $dev ] ); ?>> <?php esc_html_e( 'Show the photo', 'restaurant-menu-manager' ); ?></label>
				<?php endforeach; ?>
				</span>
				<span class="cmm-card__states"><?php self::device_switch(); ?></span>
			</div>
			<div class="cmm-cart-photo-more"<?php echo $img_on['d'] ? '' : ' hidden'; ?>>
				<div class="cmm-sizegrid cmm-sizegrid--4">
					<?php self::device_field( 'cartv_img_size', __( 'Picture size', 'restaurant-menu-manager' ), cmm_dev_values( $s['cartv_img_size'] ), array( 'min' => 32, 'max' => 200, 'unit' => 'px', 'chain' => '64' ) ); ?>
					<?php self::device_field( 'cartv_img_radius', 'Border-radius', cmm_dev_values( $s['cartv_img_radius'] ), array( 'min' => 0, 'max' => 999, 'unit' => 'px', 'chain' => '' ) ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Name of the dish.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_name( $s ) {
		?>
		<div role="tabpanel" id="cmm-cartv-name" aria-labelledby="cmm-cartv-name-tab" hidden>
			<?php
			// As Title (and Dish window → Name): the font fields, Color.
			self::type_grid(
				$s,
				'cartname',
				static function () use ( $s ) {
					?>
					<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
						<?php self::color_pick( 's[cartv_name_color]', (string) $s['cartv_name_color'], (string) $s['text_color'], 'Color', true ); ?>
					</div>
					<?php
				}
			);
			?>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Price of the dish.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_price( $s ) {
		?>
		<div role="tabpanel" id="cmm-cartv-price" aria-labelledby="cmm-cartv-price-tab" hidden>
			<?php
			// So too: the font fields, Color.
			self::type_grid(
				$s,
				'cartprice',
				static function () use ( $s ) {
					?>
					<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
						<?php self::color_pick( 's[cartv_price_color]', (string) $s['cartv_price_color'], (string) $s['text_color'], 'Color', true ); ?>
					</div>
					<?php
				}
			);
			?>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Total and bottom: the line above the total, its text, the bottom of the cart.
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_total( $s ) {
		?>
		<div role="tabpanel" id="cmm-cartv-total" aria-labelledby="cmm-cartv-total-tab" hidden>
			<?php
			// As Title (and Dish window → Name): the font fields, Color, the background of the bottom; then the line over the total.
			self::type_grid(
				$s,
				'carttotal',
				static function () use ( $s ) {
					?>
					<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Color' ); ?></label></div>
						<?php self::color_pick( 's[cartv_total_color]', (string) $s['cartv_total_color'], (string) $s['text_color'], 'Color', true ); ?>
					</div>
					<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Background-color' ); ?></label></div>
						<?php self::color_pick( 's[cartv_foot_bg]', (string) $s['cartv_foot_bg'], '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff', 'Background-color', true ); ?>
					</div>
					<?php
				}
			);
			// On: the line (saved '') and its style, width and colour; off: 'none' (the hidden field, sent when the box is not ticked). As the line between the dishes.
			$tline_on = 'none' !== $s['cartv_total_line'];
			?>
			<div class="cmm-cartv-line">
				<label class="cmm-choice"><input type="hidden" name="s[cartv_total_line]" value="none"><input type="checkbox" class="cmm-cartv-line-on" name="s[cartv_total_line]" value="" <?php checked( $tline_on ); ?>> <?php esc_html_e( 'Line over the total', 'restaurant-menu-manager' ); ?></label>
				<div class="cmm-cartv-line__more"<?php echo $tline_on ? '' : ' hidden'; ?>>
					<div class="cmm-sizegrid cmm-sizegrid--4">
						<p class="cmm-field"><label for="cmm-cartv-tline-style">Border-style</label>
							<select id="cmm-cartv-tline-style" name="s[cartv_tline_style]">
								<?php self::border_style_options( $s['cartv_tline_style'] ); ?>
							</select>
						</p>
						<?php self::px_number( $s, 'cartv_tline_width', 'Border-width', 0, 20, '1' ); ?>
						<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Border-color' ); ?></label></div>
							<?php self::color_pick( 's[cartv_tline_color]', (string) $s['cartv_tline_color'], cmm_line_color( $s ), 'Border-color', true ); ?>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Look of the cart → Button: “Continue to order” – the main or the second button, its width on each screen. Always
	 * here; on the website it is shown only with an order form (Settings → Connecting to the website).
	 *
	 * @param array $s Settings.
	 */
	protected static function cart_tab_button( $s ) {
		$tip = __( '“Continue to order” under the total: the main or the second button (their look: Basics → Buttons), full width or as wide as its text. Its text: Settings → Texts. On the website it shows only when an order form is set up (Settings → Connecting to the website); the preview shows it always.', 'restaurant-menu-manager' );
		?>
		<div role="tabpanel" id="cmm-cartv-button" aria-labelledby="cmm-cartv-button-tab" hidden>
			<h3 class="cmm-label-row"><?php esc_html_e( 'Button “Continue to order”', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<?php if ( '' === CMM_WPForms::checkout_mode() ) : ?>
				<p class="cmm-hint"><?php esc_html_e( 'The order form is not set up yet: on the website the cart has no “Continue to order” until it is (Settings → Connecting to the website).', 'restaurant-menu-manager' ); ?></p>
			<?php endif; ?>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cart-btn-view"><?php esc_html_e( 'Look', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cart-btn-view" name="s[cart_btn_view]">
						<option value="primary" <?php selected( 'primary', $s['cart_btn_view'] ); ?>><?php esc_html_e( 'Main button', 'restaurant-menu-manager' ); ?></option>
						<option value="secondary" <?php selected( 'secondary', $s['cart_btn_view'] ); ?>><?php esc_html_e( 'Second button', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php self::device_field( 'cart_btn_full', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_btn_full'] ), array( 'choices' => array( 'full' => __( 'Full width', 'restaurant-menu-manager' ), 'auto' => __( 'As wide as its text', 'restaurant-menu-manager' ) ), 'labels' => true, 'chain' => '' ) ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * A number in px of a setting (Look of the cart).
	 *
	 * @param array  $s     Settings.
	 * @param string $key   Its key.
	 * @param string $label Its label.
	 * @param int    $min   Its least.
	 * @param int    $max   Its most.
	 * @param string $ph    Shown when empty.
	 */
	protected static function px_number( $s, $key, $label, $min, $max, $ph ) {
		$id = 'cmm-' . str_replace( '_', '-', $key );
		echo '<p class="cmm-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><span class="cmm-unitfield"><input type="number" id="' . esc_attr( $id ) . '" name="s[' . esc_attr( $key ) . ']" min="' . (int) $min . '" max="' . (int) $max . '" step="1" value="' . esc_attr( (string) $s[ $key ] ) . '" placeholder="' . esc_attr( $ph ) . '" class="small-text"> px</span></p>';
	}
}
