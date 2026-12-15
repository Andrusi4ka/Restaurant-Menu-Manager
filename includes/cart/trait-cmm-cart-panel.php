<?php
/**
 * The cart: its panel or window, its texts and the order step.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

trait CMM_Cart_Panel {

	/**
	 * Parts of the cart that can be turned off (Settings → Appearance → Cart).
	 *
	 * @return array part => label.
	 */
	public static function parts() {
		return array(
			'menu' => __( 'Menu names above the dishes', 'restaurant-menu-manager' ),
			'desc' => __( 'Description of the dish (shortened to two lines)', 'restaurant-menu-manager' ),
			'unit' => __( 'Price per unit (e.g. “pcs × 250 kr”)', 'restaurant-menu-manager' ),
			'note' => __( 'Note under the button', 'restaurant-menu-manager' ),
			'persons' => __( 'Number of persons (when off, every dish has its own quantity)', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * The note under “Continue to order” (Settings, or the standard one).
	 */
	public static function note() {
		return self::default_note(); // Own text: Settings → Texts.
	}

	/**
	 * The standard note under the button (the order is not binding).
	 */
	public static function default_note() {
		return __( 'The price is an estimate. We will contact you to confirm the order.', 'restaurant-menu-manager' );
	}

	/**
	 * The cart asks for the number of persons (Settings → Appearance → Cart).
	 */
	public static function persons_on() {
		return ! empty( cmm_settings()['cart_show_persons'] );
	}

	/**
	 * Title of the cart (Settings, or “Your order”).
	 */
	public static function title() {
		return __( 'Your order', 'restaurant-menu-manager' ); // Own text: Settings → Texts.
	}

	/**
	 * Wrapper attributes with the design (class and colours).
	 *
	 * @param string $cls Extra class.
	 */
	protected static function wrap_attrs( $cls ) {
		// Parts of the cart turned off in the settings (hidden with CSS).
		$s = cmm_settings();
		foreach ( array( 'menu', 'unit' ) as $p ) {
			if ( empty( $s[ 'cart_show_' . $p ] ) ) {
				$cls .= ' cmm-cart--no-' . $p;
			}
		}
		// The photos of the dishes on each screen (Look of the cart → Photo of the dish): none anywhere, or not on some.
		$img = cmm_dev_bools( $s['cart_show_img'] );
		if ( ! array_filter( $img ) ) {
			$cls .= ' cmm-cart--no-img';
		} else {
			foreach ( $img as $dev => $on ) {
				$cls .= $on ? '' : ' cmm-cart--no-img-' . $dev;
			}
		}
		$cls .= cmm_cartv_css( $s )[1]; // Its look: side, title, picture size, box (classes where a variable is not enough).
		return 'class="cmm ' . esc_attr( $cls ) . ' cmm-design-' . esc_attr( cmm_design() ) . '" style="' . esc_attr( CMM_Frontend::style_vars() ) . '"';
	}

	/**
	 * The cart panel (filled by cart.js).
	 */
	public static function footer() {
		if ( ! self::active() ) {
			return;
		}
		// The floating cart button on a page with a menu (Settings → Appearance → Cart), unless [cmm_cart_button float="yes"] is there already.
		if ( ! self::$float_done && ! empty( cmm_settings()['cart_float'] ) && CMM_Frontend::rendered() ) {
			echo self::shortcode_button( array( 'float' => 'yes' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in opener().
		}
		?>
		<div <?php echo self::wrap_attrs( 'cmm-cartbox' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped. ?>>
			<div class="cmm-drawer<?php echo 'modal' === cmm_settings()['cart_click'] ? ' cmm-drawer--modal' : ''; ?>" hidden>
				<div class="cmm-drawer__backdrop"></div>
				<aside class="cmm-drawer__panel" role="dialog" aria-modal="true" aria-labelledby="cmm-drawer-title" tabindex="-1">
					<div class="cmm-drawer__head">
						<h2 class="cmm-drawer__title" id="cmm-drawer-title"><?php echo esc_html( self::title() ); ?></h2>
						<button type="button" class="cmm-drawer__close" aria-label="<?php esc_attr_e( 'Close', 'restaurant-menu-manager' ); ?>">×</button>
					</div>
					<?php self::pane(); ?>
				</aside>
			</div>
			<?php self::order_step(); ?>
		</div>
		<?php
	}

	/**
	 * Contents of the cart: persons, dishes, totals (filled by cart.js).
	 * Used in the panel and on a page with [cmm_cart].
	 */
	protected static function pane() {
		$n        = ++self::$panes;
		// “Continue to order”: with an order form; in the preview of the appearance always (Look of the cart → Button shows there).
		$checkout = '' !== CMM_WPForms::checkout_mode() || CMM_Preview::active();
		$btn      = 'secondary' === cmm_settings()['cart_btn_view'] ? 'cmm-btn' : 'cmm-btn cmm-btn--primary';
		?>
		<div class="cmm-cartpane">
			<div class="cmm-drawer__body">
				<div class="cmm-drawer__persons" hidden>
					<div class="cmm-field cmm-field--row">
						<label for="cmm-cart-guests-<?php echo (int) $n; ?>"><?php esc_html_e( 'Number of persons', 'restaurant-menu-manager' ); ?></label>
						<div class="cmm-stepper">
							<button type="button" class="cmm-step" data-guests-step="-1" data-target="guests" aria-label="<?php esc_attr_e( 'Fewer', 'restaurant-menu-manager' ); ?>">−</button>
							<input type="number" inputmode="numeric" min="1" step="1" id="cmm-cart-guests-<?php echo (int) $n; ?>" class="cmm-input cmm-cart-guests" value="1">
							<button type="button" class="cmm-step" data-guests-step="1" data-target="guests" aria-label="<?php esc_attr_e( 'More', 'restaurant-menu-manager' ); ?>">+</button>
						</div>
					</div>
				</div>
				<div class="cmm-cart__lines" aria-live="polite"></div>
				<p class="cmm-cart__empty" hidden><?php esc_html_e( 'The cart is empty. Click “Add” on the dishes you want.', 'restaurant-menu-manager' ); ?></p>
			</div>
			<div class="cmm-drawer__foot" hidden>
				<div class="cmm-cart__totals"></div>
				<div class="cmm-cart__errors" role="alert"></div>
				<?php if ( $checkout ) : ?>
					<button type="button" class="<?php echo esc_attr( $btn ); ?> cmm-checkout-btn"><?php esc_html_e( 'Continue to order', 'restaurant-menu-manager' ); ?></button>
					<?php if ( cmm_settings()['cart_show_note'] ) : ?>
						<p class="cmm-note"><?php echo esc_html( self::note() ); ?></p>
					<?php endif; ?>
				<?php elseif ( cmm_can_manage_settings() ) : ?>
					<p class="cmm-note cmm-note--admin"><?php esc_html_e( 'Only you see this: the order form is not set up yet, so customers cannot send the order. Settings → Connecting to the website.', 'restaurant-menu-manager' ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Form and field ids of the order form for cart.js.
	 */
	protected static function form_ids() {
		$f = CMM_WPForms::order_form();
		return $f ? array( 'id' => $f['form_id'], 'field' => $f['field_id'] ) : null;
	}

	/**
	 * Second step of the cart: the order form (Settings: “In the cart”). It is
	 * printed once, hidden; cart.js moves it into the cart where “Continue to
	 * order” was clicked.
	 */
	protected static function order_step() {
		if ( 'cart' !== CMM_WPForms::checkout_mode() || ! function_exists( 'wpforms_display' ) ) {
			return;
		}
		?>
		<div class="cmm-orderstep" hidden>
			<div class="cmm-orderstep__head">
				<button type="button" class="cmm-orderstep__back">← <?php esc_html_e( 'Back to the cart', 'restaurant-menu-manager' ); ?></button>
				<p class="cmm-orderstep__sum" aria-live="polite"></p>
			</div>
			<div class="cmm-orderstep__form">
				<?php
				// As a shortcode: WPForms then prints the form's own style (its theme: button,
				// fields, colours); wpforms_display() alone leaves the plain look (a blue button).
				$fid = (int) CMM_WPForms::order_form()['form_id'];
				if ( shortcode_exists( 'wpforms' ) ) {
					echo do_shortcode( '[wpforms id="' . $fid . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The form of WPForms.
				} else {
					wpforms_display( $fid );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * [cmm_cart] – the cart on a page.
	 */
	public static function shortcode_cart() {
		if ( ! self::active() ) {
			return '';
		}
		ob_start();
		?>
		<div <?php echo self::wrap_attrs( 'cmm-cartview' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped. ?>>
			<h2 class="cmm-cartview__title"><?php echo esc_html( self::title() ); ?></h2>
			<?php self::pane(); ?>
		</div>
		<?php
		return ob_get_clean();
	}
}
