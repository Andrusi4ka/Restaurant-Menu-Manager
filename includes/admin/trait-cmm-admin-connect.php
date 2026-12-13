<?php
/**
 * Settings → Connecting to the website: the order form (WPForms) and the cart
 * icon on the website, each with its steps (howto_list()).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Admin_Connect {

	/**
	 * Settings → Connecting to the website (before 2026-12-13 Ordering on the website), in tabs: the order form
	 * (its state and how to connect WPForms) and the cart icon (how to put it into the menu of the website).
	 */
	protected static function order_setup_section() {
		// How the cart looks and opens, its buttons: Appearance → Cart (cart_design()); its icon: Appearance → Cart icon.
		$tabs = array(
			'form' => __( 'Order form', 'restaurant-menu-manager' ),
			'icon' => __( 'Cart icon', 'restaurant-menu-manager' ),
		);
		?>
		<?php self::subtabs( $tabs, __( 'Connecting to the website', 'restaurant-menu-manager' ), 'ordering', 'cmm-osub-%s', 'cmm-osubpanel-%s' ); ?>
		<div class="cmm-subpanel" id="cmm-osubpanel-form" role="tabpanel" aria-labelledby="cmm-osub-form" data-sub="form">
			<?php self::order_form_card(); ?>
		</div>
		<div class="cmm-subpanel" id="cmm-osubpanel-icon" role="tabpanel" aria-labelledby="cmm-osub-icon" data-sub="icon" hidden>
			<?php self::cart_icon_connect_card(); ?>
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
}
