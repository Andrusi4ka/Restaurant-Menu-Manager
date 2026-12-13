<?php
/**
 * Settings: ordering on the website (the order form) and Appearance →
 * Cart.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Cart {

	/**
	 * "Orders come in through the form … on the page …" (HTML).
	 *
	 * @param array $form CMM_WPForms::order_form().
	 */
	protected static function order_form_text( $form ) {
		return wp_kses(
			sprintf(
				/* translators: 1: form name, 2: link to the page */
				__( 'Orders come in through the form “%1$s” on the page %2$s.', 'restaurant-menu-manager' ),
				esc_html( $form['title'] ),
				'<a href="' . esc_url( get_permalink( $form['page_id'] ) ) . '" target="_blank">' . esc_html( get_the_title( $form['page_id'] ) ) . '</a>'
			),
			array(
				'a' => array(
					'href'   => array(),
					'target' => array(),
				),
			)
		);
	}

	/**
	 * Settings → Connecting to the website (before 2026-12-13 Ordering on the website), in tabs: the order form
	 * (its state and how to connect WPForms) and the cart icon (how to put it into the menu of the website).
	 *
	 * TODO (revisit later): the block "Minimum and discounts"
	 * (minimum order amount, volume discounts, the "Goes well
	 * with" switch) is not shown anywhere for now. The settings and the price
	 * logic stay; saved values are kept (CMM_REST::menu_save()). It could go
	 * here, per menu.
	 */
	protected static function order_setup_section() {
		// How the cart looks and opens, its buttons: Appearance → Cart (cart_design()); its icon: Appearance → Cart icon.
		$tabs = array(
			'form' => __( 'Order form', 'restaurant-menu-manager' ),
			'icon' => __( 'Cart icon', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Connecting to the website', 'restaurant-menu-manager' ); ?>" data-remember="ordering">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-osub-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-osubpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div class="cmm-subpanel" id="cmm-osubpanel-form" role="tabpanel" aria-labelledby="cmm-osub-form" data-sub="form">
			<?php self::order_form_card(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-osubpanel-icon" role="tabpanel" aria-labelledby="cmm-osub-icon" data-sub="icon" hidden>
			<?php self::cart_icon_connect_card(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Connecting to the website → Cart icon: two ways to put the icon on the website, step by step: into
	 * the menu (a menu item with the shortcode as its title: CMM_Cart::menu_item()) or the header builder of the theme.
	 */
	protected static function cart_icon_connect_card() {
		$code  = static function ( $sc, $what ) {
			return '<p>' . self::sc_chip( $sc ) . esc_html( $what ) . '</p>';
		};
		$copy  = array(
			__( 'Copy the shortcode', 'restaurant-menu-manager' ),
			__( 'Click it to copy.', 'restaurant-menu-manager' ),
			$code( '[cmm_cart_icon]', __( 'the cart icon: the number of dishes and the sum; a click opens the cart', 'restaurant-menu-manager' ) )
			. $code( '[cmm_cart_button]', __( 'the button “Cart · 3 dishes · 1 250 kr”', 'restaurant-menu-manager' ) ),
		);
		$menu  = array(
			$copy,
			array(
				__( 'Open the settings of the website menu', 'restaurant-menu-manager' ),
				__( 'Appearance → Menus: choose the top menu of the website.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Add a link', 'restaurant-menu-manager' ),
				__( 'Custom Links: URL “#”, Link Text: the shortcode, then “Add to Menu”.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Save the menu', 'restaurant-menu-manager' ),
				__( 'Drag the item to its place and click “Save Menu”. On the website the cart icon is shown instead of the text.', 'restaurant-menu-manager' ),
			),
		);
		$head  = array(
			$copy,
			array(
				__( 'Open the header builder of the theme', 'restaurant-menu-manager' ),
				__( 'For example WoodMart → Header builder: edit the header of the website.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Add an element', 'restaurant-menu-manager' ),
				__( 'Drag a “Text/HTML” element to its place and put the shortcode into it.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Save the header', 'restaurant-menu-manager' ),
				__( 'Save the header. On the website the cart icon is shown in its place.', 'restaurant-menu-manager' ),
			),
		);
		?>
		<div class="cmm-card cmm-orderset">
			<h3><?php esc_html_e( 'Cart icon', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-howto-ways">
				<?php self::howto_list( 'cmm-howto-icon-menu', __( 'Way 1. A menu item of the website', 'restaurant-menu-manager' ), $menu ); ?>
				<?php self::howto_list( 'cmm-howto-icon-head', __( 'Way 2. The header builder of the theme', 'restaurant-menu-manager' ), $head ); ?>
			</div>
			<p class="cmm-hint"><?php esc_html_e( 'The look of the icon: Settings → Appearance → Cart icon.', 'restaurant-menu-manager' ); ?></p>
		</div>
		<?php
	}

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
		$s      = cmm_settings();
		$colour = static function ( $key, $label, $default ) use ( $s ) {
			echo '<div class="cmm-field"><div class="cmm-resp__head"><span>' . esc_html( $label ) . '</span></div>';
			self::color_pick( 's[' . $key . ']', (string) $s[ $key ], $default, $label, true );
			echo '</div>';
		};
		$number = static function ( $key, $label, $min, $max, $ph ) use ( $s ) {
			$id = 'cmm-' . str_replace( '_', '-', $key );
			echo '<p class="cmm-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><span class="cmm-unitfield"><input type="number" id="' . esc_attr( $id ) . '" name="s[' . esc_attr( $key ) . ']" min="' . (int) $min . '" max="' . (int) $max . '" step="1" value="' . esc_attr( (string) $s[ $key ] ) . '" placeholder="' . esc_attr( $ph ) . '" class="small-text"> px</span></p>';
		};
		$tip = __( 'Empty: as now. The panel at the side or the window in the middle (Presets); the cart on its own page takes the lines, the total and the fonts.', 'restaurant-menu-manager' );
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
		<?php $tip_beh = __( 'Besides the cart icon in the menu of the website.', 'restaurant-menu-manager' ); ?>
		<div class="cmm-card">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Behaviour', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip_beh ); ?>" data-tip="<?php echo esc_attr( $tip_beh ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_float]" value="1" <?php checked( ! empty( $s['cart_float'] ) ); ?>> <?php esc_html_e( 'A floating cart button on pages with a menu (at the bottom of the screen, when something is in the cart)', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_toast]" value="1" <?php checked( ! empty( $s['cart_toast'] ) ); ?>> <?php esc_html_e( 'A short message after “Add” (“Added to the cart” with “Open the cart”, at the bottom of the screen)', 'restaurant-menu-manager' ); ?></label>
		</div>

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

		<?php // The look of the cart, in tabs (as Dish window → Content of the window): the window, its title, the photo, the name and the price of a dish, the total and the bottom. ?>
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
			);
			?>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Look of the cart', 'restaurant-menu-manager' ); ?>" data-remember="cmm-cartv">
				<?php $first = true; ?>
				<?php foreach ( $tabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-cartv-<?php echo esc_attr( $key ); ?>-tab" aria-controls="cmm-cartv-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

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
							<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
								<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['cartv_border_style'] ? 'solid' : $s['cartv_border_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
							<?php endforeach; ?>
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
							<?php $number( 'cartv_dline_width', 'Border-width', 0, 20, '1' ); ?>
							<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Border-color' ); ?></label></div>
								<?php self::color_pick( 's[cartv_dline_color]', (string) $s['cartv_dline_color'], cmm_line_color( $s ), 'Border-color', true ); ?>
							</div>
						</div>
					</div>
				</div>
			</div>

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
									<?php foreach ( array( 'solid', 'dashed', 'dotted', 'double' ) as $bs ) : ?>
										<option value="<?php echo esc_attr( $bs ); ?>" <?php selected( $bs, '' === (string) $s['cartv_tline_style'] ? 'solid' : $s['cartv_tline_style'] ); ?>><?php echo esc_html( $bs ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
							<?php $number( 'cartv_tline_width', 'Border-width', 0, 20, '1' ); ?>
							<div class="cmm-field"><div class="cmm-resp__head"><label><?php echo esc_html( 'Border-color' ); ?></label></div>
								<?php self::color_pick( 's[cartv_tline_color]', (string) $s['cartv_tline_color'], cmm_line_color( $s ), 'Border-color', true ); ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Connecting to the website → Order form: the WPForms form the cart
	 * opens, where it opens, its state and how to connect it.
	 */
	protected static function order_form_card() {
		$s    = cmm_settings();
		$form = CMM_WPForms::available() ? CMM_WPForms::order_form() : null;
		?>
		<div class="cmm-card cmm-orderset">
			<h3><?php esc_html_e( 'Order form', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-orderset__grid">
			<div class="cmm-orderset__main">
			<p class="cmm-hint"><?php esc_html_e( '“Continue to order” in the cart opens your order form with the chosen dishes already filled in.', 'restaurant-menu-manager' ); ?></p>
			<?php if ( ! CMM_WPForms::available() ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'WPForms is not active. Activate WPForms to use ordering.', 'restaurant-menu-manager' ); ?></p></div>
			<?php else : ?>
				<?php $forms = CMM_WPForms::forms(); ?>
				<div class="cmm-row">
					<p class="cmm-field"><label for="cmm-order-form"><?php esc_html_e( 'Order form', 'restaurant-menu-manager' ); ?></label>
						<select id="cmm-order-form" name="s[order_form_id]">
							<option value="0"><?php esc_html_e( '— Choose a form —', 'restaurant-menu-manager' ); ?></option>
							<?php foreach ( $forms as $fid => $title ) : ?>
								<option value="<?php echo esc_attr( $fid ); ?>" <?php selected( (int) $fid, (int) $s['order_form_id'] ); ?>><?php echo esc_html( $title ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				</div>
				<?php
				// What “Continue to order” in the cart does (how the cart itself opens: Appearance → Cart → Presets).
				$fpage = $form && $form['page_id'] ? get_the_title( (int) $form['page_id'] ) : '';
				?>
				<fieldset class="cmm-field">
					<legend><?php esc_html_e( 'After “Continue to order”', 'restaurant-menu-manager' ); ?></legend>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="cart" <?php checked( 'cart', $s['order_form_place'] ); ?>> <?php esc_html_e( 'The form in the cart, as a second step', 'restaurant-menu-manager' ); ?></label>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="page" <?php checked( 'cart' !== $s['order_form_place'] ); ?>> <?php echo esc_html( '' !== $fpage ? sprintf( /* translators: %s: title of the page */ __( 'Go to the page with the form (“%s”)', 'restaurant-menu-manager' ), $fpage ) : __( 'Go to the page with the form', 'restaurant-menu-manager' ) ); ?></label>
				</fieldset>
				<p class="cmm-hint"><?php esc_html_e( 'How the cart itself opens (side panel, window or page): Settings → Appearance → Cart.', 'restaurant-menu-manager' ); ?></p>

				<?php if ( ! $form ) : ?>
					<div class="notice notice-warning inline"><p><?php esc_html_e( 'Choose the order form and save. Until then customers cannot send the order.', 'restaurant-menu-manager' ); ?></p></div>
				<?php elseif ( ! $form['field_id'] ) : ?>
					<div class="notice notice-warning inline">
						<p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'The form “%s” has no field for the order yet.', 'restaurant-menu-manager' ), $form['title'] ) ); ?></p>
						<p><?php esc_html_e( 'Click “Save settings”: the field is added by itself. If it does not work, add a paragraph text field in WPForms with the smart tag “Menu: order summary” as its default value.', 'restaurant-menu-manager' ); ?></p>
					</div>
				<?php elseif ( 'cart' === $s['order_form_place'] ) : ?>
					<div class="notice notice-success inline"><p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'Ready: the form “%s” opens in the cart after “Continue to order”.', 'restaurant-menu-manager' ), $form['title'] ) ); ?></p></div>
					<?php if ( ! $form['ajax'] ) : ?>
						<p class="cmm-hint"><?php esc_html_e( 'Tip: turn on “Enable AJAX form submission” in the settings of the form in WPForms. Then the thank-you message appears in the cart without reloading the page.', 'restaurant-menu-manager' ); ?></p>
					<?php endif; ?>
				<?php elseif ( $form['page_id'] ) : ?>
					<div class="notice notice-success inline"><p><?php echo self::order_form_text( $form ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_kses(). ?></p></div>
				<?php else : ?>
					<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %s: form name */ __( 'The order form “%s” is not on a published page yet.', 'restaurant-menu-manager' ), $form['title'] ) ); ?></p></div>
				<?php endif; ?>
				<?php if ( $form ) : ?>
					<p class="cmm-hint"><?php esc_html_e( 'The order goes into the field “Order” of the form, the e-mail and WPForms → Entries. Other forms on the website are not changed.', 'restaurant-menu-manager' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
			</div>
			<?php self::order_form_howto( $form, $s ); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Settings → Connecting to the website → Order form: how to connect a WPForms form,
	 * step by step.
	 *
	 * @param array|null $form CMM_WPForms::order_form().
	 * @param array      $s    Settings.
	 */
	protected static function order_form_howto( $form, $s ) {
		$tag   = __( 'Menu: order summary', 'restaurant-menu-manager' );
		$cart  = 'cart' === $s['order_form_place'];
		$steps = array(
			array(
				__( 'Create the form in WPForms', 'restaurant-menu-manager' ),
				__( 'WPForms → Add New. Add the fields you need: name, phone, e-mail, date and time, delivery or pick-up, a message. Add a “Paragraph Text” field named “Order” for the list of dishes.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Choose the form here', 'restaurant-menu-manager' ),
				__( 'Choose it under “Order form”, choose what “Continue to order” does and click “Save settings”.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Give the “Order” field the smart tag', 'restaurant-menu-manager' ),
				/* translators: %s: name of the smart tag. */
				sprintf( __( 'In WPForms open the field → Advanced → Default Value → Show Smart Tags → “%s”. If the form has no such field, saving here adds it by itself. Put the same smart tag (or {all_fields}) into the message of the e-mail under Settings → Notifications.', 'restaurant-menu-manager' ), $tag ),
			),
			array(
				__( 'Put the form on a page', 'restaurant-menu-manager' ),
				$cart ? __( 'Not needed: the form opens in the cart. Tip: turn on “Enable AJAX form submission” in the form’s settings in WPForms.', 'restaurant-menu-manager' ) : __( 'Add the form to a page (in WPBakery or the block editor: the WPForms element) and publish the page.', 'restaurant-menu-manager' ),
			),
			array(
				__( 'Test it', 'restaurant-menu-manager' ),
				__( 'On the website put a dish in the cart and click “Continue to order”: the “Order” field shows the dishes. Send the form and check the e-mail and WPForms → Entries.', 'restaurant-menu-manager' ),
			),
		);
		self::howto_list( 'cmm-howto-title', __( 'How to connect WPForms', 'restaurant-menu-manager' ), $steps );
	}

	/**
	 * Steps to follow, numbered.
	 *
	 * @param string $id    Id of the title.
	 * @param string $title Title.
	 * @param array  $steps Each: what to do, how, more under it (HTML, escaped; optional).
	 */
	protected static function howto_list( $id, $title, $steps ) {
		?>
		<aside class="cmm-howto" aria-labelledby="<?php echo esc_attr( $id ); ?>">
			<h4 id="<?php echo esc_attr( $id ); ?>"><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span> <?php echo esc_html( $title ); ?></h4>
			<ol class="cmm-howto__steps">
				<?php foreach ( $steps as $i => $st ) : ?>
					<li class="cmm-howto__step">
						<span class="cmm-howto__no" aria-hidden="true"><?php echo (int) ( $i + 1 ); ?></span>
						<div>
							<strong><?php echo esc_html( sprintf( /* translators: 1: number, 2: what to do. */ __( 'Step %1$d. %2$s', 'restaurant-menu-manager' ), $i + 1, $st[0] ) ); ?></strong>
							<p><?php echo esc_html( $st[1] ); ?></p>
							<?php echo isset( $st[2] ) ? '<div class="cmm-howto__more">' . $st[2] . '</div>' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the caller. ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ol>
		</aside>
		<?php
	}

	/**
	 * A picture field as in the dish window: the square opens the media
	 * library (with a picture it fills the square, “Change photo” on hover),
	 * the red × at its corner removes it (admin-cart.js).
	 *
	 * @param string $name   Field name.
	 * @param int    $id     Attachment id.
	 * @param string $url    Its picture ('' = none).
	 * @param string $remove Name of the × (what removing does).
	 * @param string $label  Its own name instead of “Add photo” / “Change photo” (e.g. “Replace the icon”); '' = those.
	 */
	protected static function image_tile( $name, $id, $url, $remove, $label = '' ) {
		$add    = '' !== $label ? $label : __( 'Add photo', 'restaurant-menu-manager' );
		$change = '' !== $label ? $label : __( 'Change photo', 'restaurant-menu-manager' );
		?>
		<div class="cmm-tile cmm-tilepicker<?php echo $url ? ' has-image' : ''; ?>">
			<button type="button" class="cmm-tile__btn" data-pick="choose" aria-label="<?php echo esc_attr( $url ? $change : $add ); ?>"<?php echo '' !== $label ? ' data-label="' . esc_attr( $label ) . '"' : ''; ?>>
				<span class="cmm-image-preview"><?php if ( $url ) : ?><img src="<?php echo esc_url( $url ); ?>" alt=""><?php endif; ?></span>
				<span class="cmm-tile__empty" aria-hidden="true">
					<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>
					<span class="cmm-tile__label"><?php echo esc_html( $add ); ?></span>
				</span>
				<span class="cmm-tile__change" aria-hidden="true"><?php echo esc_html( $change ); ?></span>
			</button>
			<button type="button" class="cmm-tile__remove" data-pick="remove" aria-label="<?php echo esc_attr( $remove ); ?>" title="<?php echo esc_attr( $remove ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			<input type="hidden" class="cmm-tilepicker__id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) ( $url ? $id : 0 ); ?>">
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart icon: how the cart icon looks and where to put it.
	 */
	protected static function icon_tab() {
		$s   = cmm_settings();
		$img = (int) $s['cart_icon_img'];
		$url = $img ? wp_get_attachment_image_url( $img, 'medium' ) : '';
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
		// Style of the cart icon (no preview of its own: the Presets show it), in tabs: the icon (only with a preset that shows it), the text, the number and sum.
		$stabs = array(
			'icon' => __( 'Icon', 'restaurant-menu-manager' ),
			'text' => __( 'Text', 'restaurant-menu-manager' ),
			'info' => __( 'Number and sum', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-card cmm-cartset">
			<h3><?php esc_html_e( 'Style of the cart icon', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Style of the cart icon', 'restaurant-menu-manager' ); ?>" data-remember="cmm-cis">
				<?php $first = true; ?>
				<?php foreach ( $stabs as $key => $label ) : ?>
					<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-cis-<?php echo esc_attr( $key ); ?>-tab" aria-controls="cmm-cis-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
					<?php $first = false; ?>
				<?php endforeach; ?>
			</div>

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
