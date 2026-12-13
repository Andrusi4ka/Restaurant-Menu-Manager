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
	 * Settings → Ordering on the website: which menus take orders, the state
	 * of the order form and how to set it up (for whoever builds the website).
	 *
	 * TODO (revisit later): the block "Minimum and discounts"
	 * (minimum order amount, volume discounts, the "Goes well
	 * with" switch) is not shown anywhere for now. The settings and the price
	 * logic stay; saved values are kept (CMM_REST::menu_save()). It could go
	 * here, per menu.
	 */
	protected static function order_setup_section() {
		// How the cart looks and opens, its buttons and icon: Appearance → Cart (cart_design()).
		self::order_form_card();
	}

	/**
	 * Settings → Appearance → Cart, in tabs (as Basics): how the cart opens, its
	 * buttons and what it shows; the cart icon; the look of the cart.
	 */
	protected static function cart_design() {
		$tabs = array(
			'cartbase' => __( 'Cart', 'restaurant-menu-manager' ),
			'carticon' => __( 'Icon', 'restaurant-menu-manager' ),
			'cartlook' => __( 'Look of the cart', 'restaurant-menu-manager' ),
		);
		?>
		<div class="cmm-subtabs" role="tablist" aria-label="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>" data-remember="cart">
			<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
				<button type="button" role="tab" class="cmm-subtabs__tab" id="cmm-ctab-<?php echo esc_attr( $key ); ?>" aria-controls="cmm-subpanel-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $first ? 'true' : 'false'; ?>" tabindex="<?php echo $first ? '0' : '-1'; ?>" data-sub="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
				<?php $first = false; endforeach; ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-cartbase" role="tabpanel" aria-labelledby="cmm-ctab-cartbase">
			<?php self::cart_tab(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-carticon" role="tabpanel" aria-labelledby="cmm-ctab-carticon" hidden>
			<?php self::icon_tab(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-subpanel-cartlook" role="tabpanel" aria-labelledby="cmm-ctab-cartlook" hidden>
			<?php self::cart_look_tab(); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart → Look of the cart: the panel or
	 * window, its title and close button, the lines of the dishes, the total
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
		$tip = __( 'Empty: as now. The panel at the side or the window in the middle (Cart → How the cart opens); the cart on its own page takes the lines, the total and the fonts.', 'restaurant-menu-manager' );
		?>
		<div class="cmm-card cmm-cartlook">
			<h3 class="cmm-label-row"><?php esc_html_e( 'Panel or window', 'restaurant-menu-manager' ); ?> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cartv-side"><?php esc_html_e( 'Side of the panel', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-side" name="s[cartv_side]">
						<option value="right" <?php selected( 'right', $s['cartv_side'] ); ?>><?php esc_html_e( 'Right', 'restaurant-menu-manager' ); ?></option>
						<option value="left" <?php selected( 'left', $s['cartv_side'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php self::device_field( 'cartv_width', __( 'Width', 'restaurant-menu-manager' ), cmm_dev_values( $s['cartv_width'] ), array( 'min' => 260, 'max' => 1600, 'unit' => 'px', 'chain' => '440' ) ); ?>
				<?php $colour( 'cartv_bg', 'Background-color', '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff' ); ?>
				<?php $colour( 'cartv_overlay', __( 'The page under the cart', 'restaurant-menu-manager' ), 'rgba(0,0,0,0.45)' ); ?>
			</div>
			<div class="cmm-row cmm-boxrow">
				<?php self::frame_field( $s, 'cartv' ); ?>
				<div class="cmm-field cmm-boxrow__color">
					<label><?php echo esc_html( 'Border-color' ); ?></label>
					<?php self::color_pick( 's[cartv_border_color]', (string) $s['cartv_border_color'], cmm_line_color( $s ), 'border-color', true ); ?>
				</div>
			</div>
			<?php self::shadow_fields( $s, 'cartv', array() ); ?>
		</div>

		<div class="cmm-card cmm-cartlook">
			<h3><?php esc_html_e( 'Title and close button', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $colour( 'cartv_title_color', 'Color', (string) $s['text_color'] ); ?>
				<p class="cmm-field"><label for="cmm-cartv-title-align">Text-align</label>
					<select id="cmm-cartv-title-align" name="s[cartv_title_align]">
						<option value="" <?php selected( '', $s['cartv_title_align'] ); ?>><?php esc_html_e( 'Left', 'restaurant-menu-manager' ); ?></option>
						<option value="center" <?php selected( 'center', $s['cartv_title_align'] ); ?>><?php esc_html_e( 'Centre', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php $colour( 'cartv_head_bg', __( 'Background of the top', 'restaurant-menu-manager' ), 'rgba(0,0,0,0)' ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $number( 'cartv_close_size', __( 'Size of “×”', 'restaurant-menu-manager' ), 24, 64, '40' ); ?>
				<?php $colour( 'cartv_close_bg', __( 'Background of “×”', 'restaurant-menu-manager' ), (string) $s['card_color'] ); ?>
				<?php $colour( 'cartv_close_color', __( 'Colour of “×”', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
			</div>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Title of the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'carttitle' ); ?>
		</div>

		<div class="cmm-card cmm-cartlook">
			<h3><?php esc_html_e( 'Lines of the dishes', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cartv-line-style"><?php esc_html_e( 'Line between the dishes', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-line-style" name="s[cartv_line_style]">
						<option value="" <?php selected( '', $s['cartv_line_style'] ); ?>>solid</option>
						<option value="dotted" <?php selected( 'dotted', $s['cartv_line_style'] ); ?>>dotted</option>
						<option value="dashed" <?php selected( 'dashed', $s['cartv_line_style'] ); ?>>dashed</option>
						<option value="none" <?php selected( 'none', $s['cartv_line_style'] ); ?>><?php esc_html_e( 'None', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php $colour( 'cartv_line_color', __( 'Colour of the lines', 'restaurant-menu-manager' ), cmm_line_color( $s ) ); ?>
				<?php $number( 'cartv_img_size', __( 'Size of the photo', 'restaurant-menu-manager' ), 32, 200, '64' ); ?>
				<?php $number( 'cartv_img_radius', __( 'Corners of the photo', 'restaurant-menu-manager' ), 0, 999, '' ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $colour( 'cartv_price_color', __( 'Colour of the price', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
				<?php $colour( 'cartv_step_bg', __( 'Buttons − +: background', 'restaurant-menu-manager' ), (string) $s['card_color'] ); ?>
				<?php $colour( 'cartv_step_color', __( 'Buttons − +: colour', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
				<?php $colour( 'cartv_step_bg_hover', __( 'Buttons − +: background (hover)', 'restaurant-menu-manager' ), (string) $s['accent_color'] ); ?>
			</div>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<?php $number( 'cartv_step_radius', __( 'Corners of − +', 'restaurant-menu-manager' ), 0, 999, '8' ); ?>
			</div>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Name of a dish in the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'cartname' ); ?>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Price of a dish in the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'cartprice' ); ?>
		</div>

		<div class="cmm-card cmm-cartlook">
			<h3><?php esc_html_e( 'Total and bottom', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-sizegrid cmm-sizegrid--4">
				<p class="cmm-field"><label for="cmm-cartv-total-line"><?php esc_html_e( 'Line over the total', 'restaurant-menu-manager' ); ?></label>
					<select id="cmm-cartv-total-line" name="s[cartv_total_line]">
						<option value="" <?php selected( '', $s['cartv_total_line'] ); ?>><?php echo esc_html( 'Default' ); ?></option>
						<option value="none" <?php selected( 'none', $s['cartv_total_line'] ); ?>><?php esc_html_e( 'None', 'restaurant-menu-manager' ); ?></option>
					</select>
				</p>
				<?php $colour( 'cartv_total_color', __( 'Colour of the total', 'restaurant-menu-manager' ), (string) $s['text_color'] ); ?>
				<?php $colour( 'cartv_foot_bg', __( 'Background of the bottom', 'restaurant-menu-manager' ), '' !== (string) $s['bg_color'] ? (string) $s['bg_color'] : '#ffffff' ); ?>
			</div>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Total of the cart', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'carttotal' ); ?>
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart → Cart: how the cart opens, its buttons, what it shows.
	 */
	protected static function cart_tab() {
		$s = cmm_settings();
		?>
		<div class="cmm-card">
			<h3><?php esc_html_e( 'How the cart opens', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-field"><label for="cmm-cart-click"><?php esc_html_e( 'Click on the cart icon or button', 'restaurant-menu-manager' ); ?></label>
				<select id="cmm-cart-click" name="s[cart_click]">
					<option value="panel" <?php selected( 'panel', $s['cart_click'] ); ?>><?php esc_html_e( 'Opens the cart at the side of the page', 'restaurant-menu-manager' ); ?></option>
					<option value="modal" <?php selected( 'modal', $s['cart_click'] ); ?>><?php esc_html_e( 'Opens the cart in a window', 'restaurant-menu-manager' ); ?></option>
					<option value="page" <?php selected( 'page', $s['cart_click'] ); ?>><?php esc_html_e( 'Goes to a page', 'restaurant-menu-manager' ); ?></option>
				</select>
			</p>
			<div class="cmm-cart-pagefield"<?php echo 'page' === $s['cart_click'] ? '' : ' hidden'; ?>>
				<?php $tip = __( 'Put [cmm_cart] on that page. For the order form there are two ways: “In the cart, as a second step” (below), or put the order form on the same page – then it is filled in while the customer chooses, and “Continue to order” is not needed.', 'restaurant-menu-manager' ); ?>
				<p class="cmm-field"><span class="cmm-label-row"><label for="cmm-cart-page"><?php esc_html_e( 'Page', 'restaurant-menu-manager' ); ?></label> <span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></span>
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

		<div class="cmm-card">
			<h3><?php esc_html_e( 'Cart buttons', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( 'Besides the cart icon in the menu of the website.', 'restaurant-menu-manager' ); ?></p>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_float]" value="1" <?php checked( ! empty( $s['cart_float'] ) ); ?>> <?php esc_html_e( 'A floating cart button on pages with a menu (at the bottom of the screen, when something is in the cart)', 'restaurant-menu-manager' ); ?></label>
			<?php // Also under Appearance → Dish window → Content → Button: the two kept the same (admin-cart.js). ?>
			<label class="cmm-choice"><input type="checkbox" class="cmm-cartdm" name="s[cart_dm_button]" value="1" <?php checked( ! empty( $s['cart_dm_button'] ) ); ?>> <?php esc_html_e( 'A “Cart” button in the dish window, by “Add”', 'restaurant-menu-manager' ); ?></label>
			<label class="cmm-choice"><input type="checkbox" name="s[cart_toast]" value="1" <?php checked( ! empty( $s['cart_toast'] ) ); ?>> <?php esc_html_e( 'A short message after “Add” (“Added to the cart” with “Open the cart”, at the bottom of the screen)', 'restaurant-menu-manager' ); ?></label>
			<?php self::cart_shortcodes_link(); ?>
		</div>

		<div class="cmm-card">
			<h3><?php esc_html_e( 'Content of the cart', 'restaurant-menu-manager' ); ?></h3>
			<p class="cmm-hint"><?php esc_html_e( 'The name of the cart and all its texts: Settings → Texts.', 'restaurant-menu-manager' ); ?></p>
			<p class="cmm-field__label"><strong><?php esc_html_e( 'Show in the cart', 'restaurant-menu-manager' ); ?></strong></p>
			<?php foreach ( CMM_Cart::parts() as $p => $label ) : ?>
				<?php if ( 'note' === $p ) : ?>
					<?php $tip = __( 'Under “Continue to order”. Its text: Settings → Texts. Keep a sentence that the order is not binding until you confirm it.', 'restaurant-menu-manager' ); ?>
					<div class="cmm-choice-row">
						<label class="cmm-choice"><input type="checkbox" name="s[cart_show_note]" value="1" <?php checked( ! empty( $s['cart_show_note'] ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<span class="cmm-tip" tabindex="0" role="note" aria-label="<?php echo esc_attr( $tip ); ?>" data-tip="<?php echo esc_attr( $tip ); ?>"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span>
					</div>
				<?php else : ?>
					<label class="cmm-choice"><input type="checkbox" name="s[cart_show_<?php echo esc_attr( $p ); ?>]" value="1" <?php checked( ! empty( $s[ 'cart_show_' . $p ] ) ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Settings → Ordering on the website → Order form: the WPForms form the cart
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
				<fieldset class="cmm-field">
					<legend><?php esc_html_e( 'Where the form opens', 'restaurant-menu-manager' ); ?></legend>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="page" <?php checked( 'cart' !== $s['order_form_place'] ); ?>> <?php esc_html_e( 'On its own page (the page where the form is placed)', 'restaurant-menu-manager' ); ?></label>
					<label class="cmm-choice"><input type="radio" name="s[order_form_place]" value="cart" <?php checked( 'cart', $s['order_form_place'] ); ?>> <?php esc_html_e( 'In the cart, as a second step', 'restaurant-menu-manager' ); ?></label>
				</fieldset>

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
	 * Settings → Ordering on the website → Order form: how to connect a WPForms form,
	 * step by step, each step ticked when it is done.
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
				(bool) $form,
			),
			array(
				__( 'Choose the form here', 'restaurant-menu-manager' ),
				__( 'Choose it under “Order form”, choose where it opens and click “Save settings”.', 'restaurant-menu-manager' ),
				(bool) $form,
			),
			array(
				__( 'Give the “Order” field the smart tag', 'restaurant-menu-manager' ),
				/* translators: %s: name of the smart tag. */
				sprintf( __( 'In WPForms open the field → Advanced → Default Value → Show Smart Tags → “%s”. If the form has no such field, saving here adds it by itself. Put the same smart tag (or {all_fields}) into the message of the e-mail under Settings → Notifications.', 'restaurant-menu-manager' ), $tag ),
				$form && $form['field_id'],
			),
			array(
				__( 'Put the form on a page', 'restaurant-menu-manager' ),
				$cart ? __( 'Not needed: the form opens in the cart. Tip: turn on “Enable AJAX form submission” in the form’s settings in WPForms.', 'restaurant-menu-manager' ) : __( 'Add the form to a page (in WPBakery or the block editor: the WPForms element) and publish the page.', 'restaurant-menu-manager' ),
				$form && ( $cart || $form['page_id'] ),
			),
			array(
				__( 'Test it', 'restaurant-menu-manager' ),
				__( 'On the website put a dish in the cart and click “Continue to order”: the “Order” field shows the dishes. Send the form and check the e-mail and WPForms → Entries.', 'restaurant-menu-manager' ),
				null,
			),
		);
		?>
		<aside class="cmm-howto" aria-labelledby="cmm-howto-title">
			<h4 id="cmm-howto-title"><span class="dashicons dashicons-welcome-learn-more" aria-hidden="true"></span> <?php esc_html_e( 'How to connect WPForms', 'restaurant-menu-manager' ); ?></h4>
			<ol class="cmm-howto__steps">
				<?php foreach ( $steps as $i => $st ) : ?>
					<li class="cmm-howto__step<?php echo $st[2] ? ' is-done' : ''; ?>">
						<span class="cmm-howto__no" aria-hidden="true"><?php echo $st[2] ? '✓' : (int) ( $i + 1 ); ?></span>
						<div>
							<strong><?php echo esc_html( sprintf( /* translators: 1: number, 2: what to do. */ __( 'Step %1$d. %2$s', 'restaurant-menu-manager' ), $i + 1, $st[0] ) ); ?></strong>
							<?php if ( $st[2] ) : ?><span class="screen-reader-text"> (<?php esc_html_e( 'done', 'restaurant-menu-manager' ); ?>)</span><?php endif; ?>
							<p><?php echo esc_html( $st[1] ); ?></p>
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
	 */
	protected static function image_tile( $name, $id, $url, $remove ) {
		?>
		<div class="cmm-tile cmm-tilepicker<?php echo $url ? ' has-image' : ''; ?>">
			<button type="button" class="cmm-tile__btn" data-pick="choose" aria-label="<?php echo esc_attr( $url ? __( 'Change photo', 'restaurant-menu-manager' ) : __( 'Add photo', 'restaurant-menu-manager' ) ); ?>">
				<span class="cmm-image-preview"><?php if ( $url ) : ?><img src="<?php echo esc_url( $url ); ?>" alt=""><?php endif; ?></span>
				<span class="cmm-tile__empty" aria-hidden="true">
					<span class="cmm-tile__icon"><span class="dashicons dashicons-camera"></span><span class="cmm-tile__plus">+</span></span>
					<span class="cmm-tile__label"><?php esc_html_e( 'Add photo', 'restaurant-menu-manager' ); ?></span>
				</span>
				<span class="cmm-tile__change" aria-hidden="true"><?php esc_html_e( 'Change photo', 'restaurant-menu-manager' ); ?></span>
			</button>
			<button type="button" class="cmm-tile__remove" data-pick="remove" aria-label="<?php echo esc_attr( $remove ); ?>" title="<?php echo esc_attr( $remove ); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
			<input type="hidden" class="cmm-tilepicker__id" name="<?php echo esc_attr( $name ); ?>" value="<?php echo (int) ( $url ? $id : 0 ); ?>">
		</div>
		<?php
	}

	/**
	 * Settings → Appearance → Cart → Icon: how the cart icon looks and where to put it.
	 */
	protected static function icon_tab() {
		$s    = cmm_settings();
		$img  = (int) $s['cart_icon_img'];
		$url  = $img ? wp_get_attachment_image_url( $img, 'medium' ) : '';
		$size = (int) cmm_dev_chain( $s['cart_icon_size'], '22' )['d'];
		?>
		<div class="cmm-card cmm-cartset">
			<h3><?php esc_html_e( 'How the icon looks', 'restaurant-menu-manager' ); ?></h3>
			<div class="cmm-cartset__icon">
				<div class="cmm-cartset__preview" style="--cmm-icon:<?php echo (int) $size; ?>px" aria-hidden="true">
					<span class="cmm-cartset__pic">
						<span class="cmm-cartset__std"<?php echo $url ? ' hidden' : ''; ?>><?php echo CMM_Cart::svg( $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?></span>
						<img class="cmm-cartset__img" src="<?php echo esc_url( $url ); ?>" alt=""<?php echo $url ? '' : ' hidden'; ?>>
						<span class="cmm-cartset__badge" style="background:<?php echo esc_attr( $s['accent_color'] ); ?>">3</span>
					</span>
					<span class="cmm-cartset__text"><?php echo esc_html( CMM_Cart::icon_text() ); ?></span>
					<span class="cmm-cartset__badge cmm-cartset__badge--text" style="background:<?php echo esc_attr( $s['accent_color'] ); ?>">3</span>
					<span class="cmm-cartset__total">1 250 kr</span>
				</div>
				<div class="cmm-cartset__actions">
					<?php self::image_tile( 's[cart_icon_img]', $img, (string) $url, __( 'Back to the standard icon', 'restaurant-menu-manager' ) ); ?>
					<p class="cmm-hint"><?php esc_html_e( 'A square PNG with a transparent background works best.', 'restaurant-menu-manager' ); ?></p>
				</div>
			</div>
			<?php // On each screen (tablet / phone empty: as the larger screen); the preview shows the screen chosen. ?>
			<div class="cmm-sizegrid cmm-sizegrid--4 cmm-cartset__fields">
				<?php self::device_field( 'cart_icon_view', __( 'What to show', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_view'] ), array( 'choices' => CMM_Cart::icon_views(), 'labels' => true, 'chain' => '' ) ); ?>
				<?php self::device_field( 'cart_icon_size', __( 'Size of the icon', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_size'] ), array( 'min' => 14, 'max' => 64, 'unit' => 'px', 'chain' => '22' ) ); ?>
				<?php self::device_field( 'cart_icon_show', __( 'Next to the icon or text', 'restaurant-menu-manager' ), cmm_dev_values( $s['cart_icon_show'] ), array( 'choices' => CMM_Cart::icon_shows(), 'labels' => true, 'chain' => '' ) ); ?>
				<p class="cmm-field cmm-cartset__textfield"><label for="cmm-cart-icon-text"><?php esc_html_e( 'Text', 'restaurant-menu-manager' ); ?></label>
					<input type="text" id="cmm-cart-icon-text" name="s[cart_icon_text]" value="<?php echo esc_attr( $s['cart_icon_text'] ); ?>" placeholder="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>" data-default="<?php esc_attr_e( 'Cart', 'restaurant-menu-manager' ); ?>">
				</p>
			</div>
			<?php // The text's own font (Settings → Appearance → Basics → Fonts: the main and headings fonts). ?>
			<h4 class="cmm-typo__sub"><?php esc_html_e( 'Text of the cart icon', 'restaurant-menu-manager' ); ?></h4>
			<?php self::type_grid( $s, 'carticon' ); ?>
			<?php self::cart_shortcodes_link(); ?>
		</div>
		<?php
	}
}
