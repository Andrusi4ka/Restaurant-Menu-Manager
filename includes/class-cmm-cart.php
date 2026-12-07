<?php
/**
 * One cart for the whole website.
 *
 * Dishes from any menu (and whole complex menus) go into one cart. The cart
 * lives in the visitor's browser (localStorage “cmm-cart”). It is opened with
 * the button at the bottom of the page, the cart icon (shortcode
 * [cmm_cart_icon]) or shown on a page with [cmm_cart]. The
 * server calculates everything: each menu in the cart is checked with its own
 * rules (CMM_Quote::quote()), and the parts are added up.
 *
 * Cart: { guests, children, items: [ { menu, dish, qty, child, addons } ] }.
 * dish 0 = a whole complex menu, qty = its number of persons. Dishes of
 * normal menus use the number of persons of the cart (guests, children).
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

class CMM_Cart {

	/**
	 * Key in the browser's localStorage.
	 */
	const STORAGE = 'cmm-cart';

	/**
	 * Menus one cart can hold dishes of (more are left out).
	 */
	const MAX_MENUS = 20;

	/**
	 * Number of cart panes on the page (for unique ids).
	 *
	 * @var int
	 */
	protected static $panes = 0;

	/**
	 * A floating cart button is on the page already.
	 *
	 * @var bool
	 */
	protected static $float_done = false;

	/**
	 * Whether a published menu takes orders (looked up once per request).
	 *
	 * @var bool|null
	 */
	protected static $active = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );
		add_shortcode( 'cmm_cart', array( __CLASS__, 'shortcode_cart' ) );
		add_shortcode( 'cmm_cart_icon', array( __CLASS__, 'shortcode_icon' ) );
		add_shortcode( 'cmm_cart_button', array( __CLASS__, 'shortcode_button' ) );
		add_filter( 'walker_nav_menu_start_el', array( __CLASS__, 'menu_item' ), 10, 2 );
	}

	/**
	 * The cart is on the website: a published menu takes orders.
	 */
	public static function active() {
		if ( null === self::$active ) {
			self::$active = false;
			foreach ( CMM_DB::menus() as $m ) {
				if ( $m['ordering'] && 'published' === $m['status'] ) {
					self::$active = true;
					break;
				}
			}
		}
		return self::$active;
	}

	/**
	 * Address of the page with the order form, '' when there is none
	 * (then the cart has no “Continue to order” button).
	 */
	public static function order_page() {
		$form = CMM_WPForms::order_form();
		return $form && $form['page_id'] ? (string) get_permalink( $form['page_id'] ) : '';
	}

	/**
	 * The cart script and the design's stylesheet on every page.
	 */
	public static function enqueue() {
		if ( ! self::active() ) {
			return;
		}
		wp_register_script( 'cmm-cart', CMM_URL . 'assets/cart.js', array(), cmm_asset_ver( 'cart.js' ), true );
		wp_enqueue_style( 'cmm-front' );
		wp_enqueue_script( 'cmm-cart' );
		wp_localize_script(
			'cmm-cart',
			'CMM_CART',
			array(
				'rest'    => esc_url_raw( rest_url( CMM_REST::NS . '/cart' ) ),
				'nonce'   => is_user_logged_in() ? wp_create_nonce( 'wp_rest' ) : '',
				'storage' => CMM_Preview::active() ? self::STORAGE . '-preview' : self::STORAGE, // The preview of the appearance: its demo dishes not in the real cart.
				'mode'    => CMM_WPForms::checkout_mode(),
				// “Goes to a page” (Settings → Ordering → Cart): the cart buttons lead there.
				'page'    => self::cart_page_url(),
				'form'    => self::form_ids(),
				// The message after “Add” (Settings → Ordering → Cart buttons); off: the button and the cart icon show it.
				'toast'   => empty( cmm_settings()['cart_toast'] ) ? 0 : 1,
				'i18n'    => array(
					'added'    => cmm_add_label( true ), // Basics → Buttons: own texts, or the plugin's.
					'add'      => cmm_add_label(),
					'addMenu'  => __( 'Add the menu', 'restaurant-menu-manager' ),
					'inCart'   => __( 'Added to the cart', 'restaurant-menu-manager' ),
					'openCart' => __( 'Open the cart', 'restaurant-menu-manager' ),
					'remove'   => __( 'Remove', 'restaurant-menu-manager' ),
					'children' => __( 'children', 'restaurant-menu-manager' ),
					'adults'   => __( 'adults', 'restaurant-menu-manager' ),
					'checking' => __( 'Checking the order…', 'restaurant-menu-manager' ),
					'loading'  => __( 'Loading…', 'restaurant-menu-manager' ),
					'error'    => __( 'Something went wrong. Please try again.', 'restaurant-menu-manager' ),
					'perOrder' => __( 'per order', 'restaurant-menu-manager' ),
					'dish1'    => __( 'dish', 'restaurant-menu-manager' ),
					'dishes'   => __( 'dishes', 'restaurant-menu-manager' ),
					'gone'     => __( 'This dish is no longer available.', 'restaurant-menu-manager' ),
					'set'      => __( 'Menu', 'restaurant-menu-manager' ),
					'reload'   => __( 'Your order has been sent. The page is reloaded for a new order.', 'restaurant-menu-manager' ),
				),
			)
		);
	}

	/**
	 * Parts of the cart that can be turned off (Settings → Ordering → Cart).
	 *
	 * @return array part => label.
	 */
	public static function parts() {
		return array(
			'img'  => __( 'Pictures of the dishes', 'restaurant-menu-manager' ),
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
	 * The cart asks for the number of persons (Settings → Ordering → Cart).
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
		foreach ( array( 'img', 'menu', 'unit' ) as $p ) {
			if ( empty( $s[ 'cart_show_' . $p ] ) ) {
				$cls .= ' cmm-cart--no-' . $p;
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
		// The floating cart button on a page with a menu (Settings → Ordering → Cart), unless [cmm_cart_button float="yes"] is there already.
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
		$checkout = '' !== CMM_WPForms::checkout_mode();
		?>
		<div class="cmm-cartpane">
			<div class="cmm-drawer__body">
				<div class="cmm-drawer__persons" hidden>
					<div class="cmm-field cmm-field--row">
						<label for="cmm-cart-guests-<?php echo (int) $n; ?>" class="cmm-drawer__guests-label" data-persons="<?php esc_attr_e( 'Number of persons', 'restaurant-menu-manager' ); ?>" data-adults="<?php esc_attr_e( 'Number of adults', 'restaurant-menu-manager' ); ?>"><?php esc_html_e( 'Number of persons', 'restaurant-menu-manager' ); ?></label>
						<div class="cmm-stepper">
							<button type="button" class="cmm-step" data-guests-step="-1" data-target="guests" aria-label="<?php esc_attr_e( 'Fewer', 'restaurant-menu-manager' ); ?>">−</button>
							<input type="number" inputmode="numeric" min="1" step="1" id="cmm-cart-guests-<?php echo (int) $n; ?>" class="cmm-input cmm-cart-guests" value="1">
							<button type="button" class="cmm-step" data-guests-step="1" data-target="guests" aria-label="<?php esc_attr_e( 'More', 'restaurant-menu-manager' ); ?>">+</button>
						</div>
					</div>
					<div class="cmm-field cmm-field--row cmm-drawer__children" hidden>
						<label for="cmm-cart-children-<?php echo (int) $n; ?>"><?php esc_html_e( 'Number of children', 'restaurant-menu-manager' ); ?></label>
						<div class="cmm-stepper">
							<button type="button" class="cmm-step" data-guests-step="-1" data-target="children" aria-label="<?php esc_attr_e( 'Fewer', 'restaurant-menu-manager' ); ?>">−</button>
							<input type="number" inputmode="numeric" min="0" step="1" id="cmm-cart-children-<?php echo (int) $n; ?>" class="cmm-input cmm-cart-children" value="0">
							<button type="button" class="cmm-step" data-guests-step="1" data-target="children" aria-label="<?php esc_attr_e( 'More', 'restaurant-menu-manager' ); ?>">+</button>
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
					<button type="button" class="cmm-btn cmm-btn--primary cmm-btn--block cmm-checkout-btn"><?php esc_html_e( 'Continue to order', 'restaurant-menu-manager' ); ?></button>
					<?php if ( cmm_settings()['cart_show_note'] ) : ?>
						<p class="cmm-note"><?php echo esc_html( self::note() ); ?></p>
					<?php endif; ?>
				<?php elseif ( cmm_can_manage_settings() ) : ?>
					<p class="cmm-note cmm-note--admin"><?php esc_html_e( 'Only you see this: the order form is not set up yet, so customers cannot send the order. Settings → Ordering on the website → Cart.', 'restaurant-menu-manager' ); ?></p>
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

	/**
	 * What is shown next to the cart icon.
	 *
	 * @return array value => label.
	 */
	public static function icon_views() {
		return array(
			'icon' => __( 'Icon', 'restaurant-menu-manager' ),
			'text' => __( 'Text (like a normal menu item)', 'restaurant-menu-manager' ),
			'both' => __( 'Icon and text', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * The text of the cart (Settings, or “Cart” in the language of the website).
	 */
	public static function icon_text() {
		$t = trim( (string) cmm_settings()['cart_icon_text'] );
		return '' !== $t ? $t : __( 'Cart', 'restaurant-menu-manager' );
	}

	/**
	 * What is shown next to the cart icon or text.
	 *
	 * @return array value => label.
	 */
	public static function icon_shows() {
		return array(
			'count' => __( 'Number of dishes', 'restaurant-menu-manager' ),
			'total' => __( 'Sum', 'restaurant-menu-manager' ),
			'both'  => __( 'Number of dishes and sum', 'restaurant-menu-manager' ),
			'none'  => __( 'Nothing, only the icon', 'restaurant-menu-manager' ),
		);
	}

	/**
	 * Icon options: the settings (Settings → Ordering → Cart), changed by the
	 * shortcode attributes view="icon|text|both", text="…",
	 * show="count|total|both|none", size="24" (px) and the older total="yes" (= both).
	 *
	 * @param array $atts Shortcode attributes.
	 * @return array { view, text, show, size }
	 */
	public static function icon_args( $atts = array() ) {
		$s    = cmm_settings();
		$atts = is_array( $atts ) ? $atts : array();
		// The settings on each screen (an empty tablet / phone: the larger screen's); an attribute: every screen.
		$view = cmm_dev_chain( $s['cart_icon_view'], 'icon' );
		$show = cmm_dev_chain( $s['cart_icon_show'], 'count' );
		$size = cmm_dev_chain( $s['cart_icon_size'], '22' );
		$one  = isset( $atts['show'] ) ? (string) $atts['show'] : '';
		if ( '' === $one && isset( $atts['total'] ) ) {
			$one = 'yes' === $atts['total'] ? 'both' : 'count';
		}
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$view[ $dev ] = isset( self::icon_views()[ $view[ $dev ] ] ) ? $view[ $dev ] : 'icon';
			$show[ $dev ] = isset( self::icon_shows()[ $show[ $dev ] ] ) ? $show[ $dev ] : 'count';
			$size[ $dev ] = max( 14, min( 64, (int) $size[ $dev ] ? (int) $size[ $dev ] : 22 ) );
			if ( isset( self::icon_shows()[ $one ] ) ) {
				$show[ $dev ] = $one;
			}
			if ( isset( $atts['view'] ) && isset( self::icon_views()[ (string) $atts['view'] ] ) ) {
				$view[ $dev ] = (string) $atts['view'];
			}
			if ( isset( $atts['size'] ) && absint( $atts['size'] ) ) {
				$size[ $dev ] = max( 14, min( 64, absint( $atts['size'] ) ) );
			}
		}
		$text = isset( $atts['text'] ) ? trim( wp_strip_all_tags( (string) $atts['text'] ) ) : '';
		return array(
			'view' => $view,
			'text' => '' !== $text ? $text : self::icon_text(),
			'show' => $show,
			'size' => $size,
		);
	}

	/**
	 * The picture of the icon: the own image (Settings) or the standard cart.
	 *
	 * @param int $size Size in px.
	 */
	public static function icon_picture( $size ) {
		$id  = (int) cmm_settings()['cart_icon_img'];
		// “medium” (not cropped, up to 300 px): sharp on retina screens.
		$url = $id ? wp_get_attachment_image_url( $id, 'medium' ) : '';
		if ( $url ) {
			return '<img class="cmm-carticon__img" src="' . esc_url( $url ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" decoding="async">';
		}
		return self::svg( $size );
	}

	/**
	 * The cart icon with the number of dishes and/or the sum.
	 *
	 * @param array $atts Shortcode attributes (see icon_args()).
	 * @param bool  $menu In a menu of the theme: a link, styled by the theme like the other items.
	 */
	public static function icon_html( $atts = array(), $menu = false ) {
		if ( ! self::active() ) {
			return '';
		}
		$a = self::icon_args( $atts );
		// What is off on which screen (the design's CSS: .cmm-hide-d / -t / -m, .cmm-sr-…).
		$off = static function ( $test ) use ( $a ) {
			$out = array();
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				if ( ! $test( $a['view'][ $dev ], $a['show'][ $dev ] ) ) {
					$out[] = $dev;
				}
			}
			return $out;
		};
		$no_pic   = $off( function ( $v ) { return 'text' !== $v; } );
		$no_text  = $off( function ( $v ) { return 'icon' !== $v; } );
		$no_count = $off( function ( $v, $w ) { return in_array( $w, array( 'count', 'both' ), true ); } );
		$no_total = $off( function ( $v, $w ) { return in_array( $w, array( 'total', 'both' ), true ); } );
		// The number: on the corner of the picture, or after the text where there is no picture.
		$on_pic  = array_unique( array_merge( $no_pic, $no_count ) );
		$by_text = array_unique( array_merge( array_diff( array( 'd', 't', 'm' ), $no_pic ), $no_count ) );
		$html    = '';
		if ( count( $no_pic ) < 3 ) {
			$html .= '<span class="cmm-carticon__icon' . esc_attr( cmm_dev_classes( $no_pic ) ) . '" aria-hidden="true">' . self::icon_picture( $a['size']['d'] )
				. ( count( $on_pic ) < 3 ? '<span class="cmm-carticon__count' . esc_attr( cmm_dev_classes( array_diff( $on_pic, $no_pic ) ) ) . '" hidden></span>' : '' ) . '</span>';
		}
		// The text: only for screen readers where only the icon shows.
		$html .= '<span class="cmm-carticon__text' . esc_attr( 3 === count( $no_text ) ? ' cmm-sr' : cmm_dev_classes( $no_text, 'cmm-sr' ) ) . '">' . esc_html( $a['text'] ) . '</span>';
		if ( count( $by_text ) < 3 ) {
			$html .= '<span class="cmm-carticon__count cmm-carticon__count--text' . esc_attr( cmm_dev_classes( $by_text ) ) . '" hidden></span>';
		}
		if ( count( $no_total ) < 3 ) {
			$html .= '<span class="cmm-carticon__total' . esc_attr( cmm_dev_classes( $no_total ) ) . '"></span>';
		}
		$cls  = 'cmm-carticon cmm-carticon--' . $a['view']['d'] . ( $menu ? ' cmm-carticon--menu' : '' );
		$vars = '';
		foreach ( $a['size'] as $dev => $px ) {
			$vars .= '--cmm-icon-' . $dev . ':' . $px . 'px;';
		}
		return self::opener(
			$cls,
			$html,
			'',
			$menu,
			$vars
		);
	}

	/**
	 * [cmm_cart_icon view="icon|text|both" text="…" show="count|total|both|none" size="24"] – the cart icon (or text) anywhere.
	 *
	 * @param array $atts Attributes.
	 */
	public static function shortcode_icon( $atts ) {
		return self::icon_html( $atts );
	}

	/**
	 * Address of the page the cart icon and button lead to (Settings: “Goes
	 * to a page”), '' otherwise.
	 */
	public static function cart_page_url() {
		$s  = cmm_settings();
		$id = (int) $s['cart_page_id'];
		if ( 'page' !== $s['cart_click'] || ! $id || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		return (string) get_permalink( $id );
	}

	/**
	 * Button (or link) that opens the cart: at the side of the page or in a window (Settings → Ordering).
	 *
	 * @param string $cls  Class.
	 * @param string $html Contents.
	 * @param string $more Extra attributes.
	 * @param bool   $link A link (#) instead of a button when it opens the panel.
	 * @param string $vars More CSS variables.
	 */
	protected static function opener( $cls, $html, $more = '', $link = false, $vars = '' ) {
		$style = ' style="' . esc_attr( CMM_Frontend::style_vars() . $vars ) . '"' . $more;
		// Settings: “Goes to a page”. On that page itself cart.js scrolls to the cart instead.
		$page = self::cart_page_url();
		if ( '' !== $page ) {
			return '<a class="' . esc_attr( $cls ) . '"' . $style . ' href="' . esc_url( $page ) . '" data-cmm-page>' . $html . '</a>';
		}
		if ( $link ) {
			return '<a class="' . esc_attr( $cls ) . '"' . $style . ' href="#" role="button" data-cmm-open aria-haspopup="dialog">' . $html . '</a>';
		}
		return '<button type="button" class="' . esc_attr( $cls ) . '"' . $style . ' data-cmm-open aria-haspopup="dialog">' . $html . '</button>';
	}

	/**
	 * [cmm_cart_button float="yes|no"] – the button “Cart · 3 dishes · 1 250 kr”.
	 * float="yes": fixed at the bottom of the screen, shown when something is in the cart.
	 *
	 * @param array $atts Attributes.
	 */
	public static function shortcode_button( $atts ) {
		if ( ! self::active() ) {
			return '';
		}
		$atts  = shortcode_atts( array( 'float' => 'no' ), $atts, 'cmm_cart_button' );
		$float = 'yes' === $atts['float'];
		if ( $float ) {
			self::$float_done = true; // One floating button on a page.
		}
		$html  = '<span class="cmm-fab__icon" aria-hidden="true">' . self::svg( 22 ) . '</span>'
			. '<span class="cmm-fab__label">' . esc_html__( 'Cart', 'restaurant-menu-manager' ) . '</span>'
			. '<span class="cmm-fab__count"></span><span class="cmm-fab__total"></span>';
		return self::opener( 'cmm-fab ' . ( $float ? 'cmm-fab--float' : 'cmm-fab--inline' ), $html, $float ? ' hidden' : '' );
	}

	/**
	 * Cart in the menus of the theme (Appearance → Menus):
	 * an item with the title [cmm_cart_icon] or [cmm_cart_button] shows that shortcode.
	 *
	 * @param string  $html Item HTML (the link).
	 * @param WP_Post $item Menu item.
	 */
	public static function menu_item( $html, $item ) {
		if ( ! self::active() || ! is_object( $item ) ) {
			return $html;
		}
		$title = isset( $item->title ) ? trim( (string) $item->title ) : '';
		if ( preg_match( '/^\[cmm_cart_icon(\s[^\]]*)?\]$/', $title, $m ) ) {
			return self::icon_html( shortcode_parse_atts( isset( $m[1] ) ? $m[1] : '' ), true );
		}
		if ( preg_match( '/^\[cmm_cart_button(\s[^\]]*)?\]$/', $title ) ) {
			return do_shortcode( $title );
		}
		return $html;
	}

	/**
	 * The cart picture.
	 *
	 * @param int $size Size in px.
	 */
	public static function svg( $size ) {
		return '<svg viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="M6 6h15l-1.5 9h-12z"/><path d="M6 6 5 3H2"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg>';
	}

	/**
	 * Clean the cart sent by the browser.
	 *
	 * @param mixed $raw Raw cart.
	 */
	public static function normalize( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		$out = array(
			'guests'   => min( 100000, absint( isset( $raw['guests'] ) ? $raw['guests'] : 0 ) ),
			'children' => min( 100000, absint( isset( $raw['children'] ) ? $raw['children'] : 0 ) ),
			'items'    => array(),
		);
		// At least one person. Without the field (Settings) the cart is for one
		// person: the dishes have their own quantities.
		$out['guests'] = max( 1, $out['guests'] );
		if ( ! self::persons_on() ) {
			$out['guests']   = 1;
			$out['children'] = 0;
		}
		$items = isset( $raw['items'] ) && is_array( $raw['items'] ) ? array_slice( $raw['items'], 0, 200 ) : array();
		$menus = array();
		foreach ( $items as $it ) {
			if ( ! is_array( $it ) ) {
				continue;
			}
			$menu = absint( isset( $it['menu'] ) ? $it['menu'] : 0 );
			$dish = absint( isset( $it['dish'] ) ? $it['dish'] : 0 );
			if ( ! $menu ) {
				continue;
			}
			// A cart holds dishes of a few menus: each menu costs a look at all its dishes.
			if ( ! isset( $menus[ $menu ] ) && count( $menus ) >= self::MAX_MENUS ) {
				continue;
			}
			$menus[ $menu ] = true;
			$key = $menu . ':' . $dish;
			$qty = max( 0, min( 100000, (float) cmm_parse_decimal( isset( $it['qty'] ) ? $it['qty'] : 0 ) ) );
			if ( isset( $out['items'][ $key ] ) ) {
				continue;
			}
			$out['items'][ $key ] = array(
				'menu'   => $menu,
				'dish'   => $dish,
				'qty'    => $dish ? $qty : (float) round( $qty ),
				'child'  => max( 0, min( 100000, (float) cmm_parse_decimal( isset( $it['child'] ) ? $it['child'] : 0 ) ) ),
				'addons' => array_values( array_unique( array_map( 'absint', isset( $it['addons'] ) ? (array) $it['addons'] : array() ) ) ),
				// A complex menu put together by the customer: the dishes chosen.
				'picks'  => $dish ? array() : array_slice( array_values( array_unique( array_filter( array_map( 'absint', isset( $it['picks'] ) ? (array) $it['picks'] : array() ) ) ) ), 0, 200 ),
			);
		}
		$out['items'] = array_values( $out['items'] );
		return $out;
	}

	/**
	 * Cart grouped by menu, in the order the menus were added.
	 *
	 * @param array $cart normalize().
	 * @return array menu id => items.
	 */
	protected static function by_menu( $cart ) {
		$out = array();
		foreach ( $cart['items'] as $it ) {
			$out[ $it['menu'] ][] = $it;
		}
		return $out;
	}

	/**
	 * Calculate and check the whole cart.
	 *
	 * @param mixed $raw Raw cart.
	 * @return array Order: ok, errors, parts (one CMM_Quote::quote() per menu), totals.
	 */
	public static function quote( $raw ) {
		$cart   = self::normalize( $raw );
		$parts  = array();
		$errors = array();
		foreach ( self::by_menu( $cart ) as $mid => $items ) {
			$menu = CMM_DB::menu( $mid );
			if ( ! $menu ) {
				$errors[] = __( 'One of the dishes you chose is no longer available. Remove it and try again.', 'restaurant-menu-manager' );
				continue;
			}
			$q = CMM_Quote::quote( $menu, self::menu_cart( $menu, $cart, $items ) );
			$errors  = array_merge( $errors, $q['errors'] );
			$parts[] = $q;
		}
		if ( ! $parts && ! $errors ) {
			$errors[] = __( 'You have not chosen any dishes yet.', 'restaurant-menu-manager' );
		}
		$order = array(
			'ok'                => empty( $errors ),
			'errors'            => array_values( array_unique( $errors ) ),
			'parts'             => $parts,
			'guests'            => $cart['guests'],
			'children'          => $cart['children'],
			'subtotal'          => 0.0,
			'discount'          => 0.0,
			'total'             => 0.0,
			'has_request_items' => false,
			'cart'              => $cart,
		);
		foreach ( $parts as $q ) {
			$order['subtotal']         += $q['subtotal'];
			$order['discount']         += $q['discount'];
			$order['total']            += $q['total'];
			$order['has_request_items'] = $order['has_request_items'] || $q['has_request_items'];
		}
		foreach ( array( 'subtotal', 'discount', 'total' ) as $k ) {
			$order[ $k ] = round( $order[ $k ], 2 );
		}
		return $order;
	}

	/**
	 * The part of the cart for one menu, as CMM_Quote::quote() takes it.
	 *
	 * @param array $menu  Menu.
	 * @param array $cart  Cart.
	 * @param array $items Items of this menu.
	 */
	protected static function menu_cart( $menu, $cart, $items ) {
		if ( 'fixed' === $menu['menu_type'] ) {
			// A complex menu: its own number of persons; its dishes are in the price.
			foreach ( $items as $it ) {
				if ( ! $it['dish'] ) {
					return array(
						'guests'   => (int) $it['qty'],
						'children' => (int) $it['child'],
						'lines'    => array(),
						'picks'    => isset( $it['picks'] ) ? $it['picks'] : array(),
					);
				}
			}
			return array( 'guests' => 0, 'children' => 0, 'lines' => array() );
		}
		$lines = array();
		foreach ( $items as $it ) {
			if ( $it['dish'] ) {
				$lines[] = $it;
			}
		}
		return array(
			'guests'   => $cart['guests'],
			'children' => $cart['children'],
			'lines'    => $lines,
		);
	}

	/**
	 * Small picture of a dish for the cart ('' when there is none).
	 *
	 * @param int $id Attachment id.
	 */
	protected static function image( $id ) {
		$id = (int) $id;
		return $id ? (string) wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
	}

	/**
	 * Picture for a whole complex menu: the first of its dishes that has one.
	 *
	 * @param array $cat Dishes of the menu (CMM_Quote::catalogue()).
	 */
	protected static function first_image( $cat ) {
		foreach ( (array) $cat as $d ) {
			if ( ! empty( $d['image_id'] ) ) {
				$url = self::image( $d['image_id'] );
				if ( '' !== $url ) {
					return $url;
				}
			}
		}
		return '';
	}

	/**
	 * What the cart panel shows: the lines with names and prices, the totals
	 * and the problems. Everything is calculated here, cart.js only shows it.
	 *
	 * @param array $order quote().
	 */
	public static function view( $order ) {
		$units = cmm_units();
		$today = cmm_now()->format( 'Y-m-d' );
		$view  = array(
			'ok'           => $order['ok'],
			'errors'       => $order['errors'],
			'parts'        => array(),
			'needGuests'   => false,
			'needChildren' => false,
			'count'        => 0,
			'total'        => cmm_money( $order['total'] ),
			'totals'       => array(),
			'note'         => $order['has_request_items'] ? __( 'Some choices have price on request and are not included in the total.', 'restaurant-menu-manager' ) : '',
		);
		$quotes = array();
		foreach ( $order['parts'] as $q ) {
			$quotes[ (int) $q['menu_id'] ] = $q;
		}

		foreach ( self::by_menu( $order['cart'] ) as $mid => $items ) {
			$menu  = CMM_DB::menu( $mid );
			$q     = isset( $quotes[ $mid ] ) ? $quotes[ $mid ] : null;
			$fixed = $menu && 'fixed' === $menu['menu_type'];
			$kids  = $menu && ! empty( $menu['settings']['children_enabled'] );
			$part  = array(
				'menu'  => (int) $mid,
				'name'  => $menu ? cmm_t( $menu['name'], "menu_{$mid}_name" ) : '',
				'fixed' => $fixed,
				'lines' => array(),
			);
			$cat   = $menu ? CMM_Quote::catalogue( $menu, $today ) : array();
			$done  = array();
			foreach ( $q ? $q['lines'] : array() as $l ) {
				$done[ (int) $l['dish_id'] ] = $l;
			}

			foreach ( $items as $it ) {
				$key = $mid . ':' . $it['dish'];
				if ( ! $menu || ( $fixed && $it['dish'] ) ) {
					$part['lines'][] = array( 'key' => $key, 'gone' => true, 'name' => '' );
					continue;
				}
				if ( ! $it['dish'] ) {
					// A whole complex menu (put together by the customer: the price of the number of dishes chosen).
					$tiers = cmm_menu_choice( $menu );
					$picks = $q && $q['base'] && ! empty( $q['base']['picks'] ) ? $q['base']['picks'] : array();
					$price = $tiers ? ( isset( $tiers[ count( $picks ) ] ) ? $tiers[ count( $picks ) ] : null ) : $menu['fixed_price'];
					$child = null !== $menu['fixed_price_child'] ? $menu['fixed_price_child'] : $price;
					$line  = array(
						'key'        => $key,
						'set'        => true,
						'name'       => $part['name'],
						/* translators: 1: number of dishes, 2: their names */
						'desc'       => $picks ? sprintf( _n( '%1$d dish: %2$s', '%1$d dishes: %2$s', count( $picks ), 'restaurant-menu-manager' ), count( $picks ), implode( ', ', $picks ) ) : '',
						'img'        => self::first_image( $cat ),
						'qty'        => (int) $it['qty'],
						'child'      => $kids ? (int) $it['child'] : 0,
						'step'       => 1,
						'qtyName'    => $kids ? __( 'adults', 'restaurant-menu-manager' ) : __( 'persons', 'restaurant-menu-manager' ),
						'price'      => null === $price ? '' : cmm_money( $price ),
						'hasChild'   => $kids,
						'childPrice' => $kids && null !== $child ? cmm_money( $child ) : '',
						'total'      => $q && $q['base'] ? ( $q['base']['on_request'] ? __( 'Price on request', 'restaurant-menu-manager' ) : cmm_money( $q['base']['total'] ) ) : '',
						'warn'       => $tiers && ! isset( $tiers[ count( $picks ) ] )
							/* translators: %s: “7, 8 or 9” */
							? sprintf( __( 'Choose %s dishes of the menu.', 'restaurant-menu-manager' ), cmm_choice_counts( $tiers ) )
							: ( $menu['min_persons'] && $it['qty'] + $it['child'] < $menu['min_persons']
							/* translators: %d: persons */
							? sprintf( __( 'Minimum %d persons.', 'restaurant-menu-manager' ), $menu['min_persons'] ) : '' ),
						'addons'     => array(),
					);
					$part['lines'][] = $line;
					continue;
				}
				$d = isset( $cat[ $it['dish'] ] ) ? $cat[ $it['dish'] ] : null;
				if ( ! $d || ! $d['season_ok'] ) {
					$part['lines'][] = array( 'key' => $key, 'gone' => true, 'name' => $d ? cmm_t( $d['name'], "dish_{$d['id']}_name" ) : '' );
					continue;
				}
				$view['needGuests'] = self::persons_on();
				$unit     = $d['eff_unit'];
				$per      = in_array( $unit, array( 'person', 'portion' ), true );
				$has_kid  = $kids && $per && null !== $d['eff_child'];
				$view['needChildren'] = $view['needChildren'] || $kids;
				$l        = isset( $done[ (int) $d['id'] ] ) ? $done[ (int) $d['id'] ] : null;
				$request  = null === $d['eff_price'];
				$addons   = array();
				foreach ( $d['addons'] as $idx => $a ) {
					$addons[] = array(
						'idx'   => $idx,
						'name'  => $a['name'],
						'price' => '+' . cmm_money( $a['price'] ) . ' ' . ( 'order' === $a['per'] ? __( 'per order', 'restaurant-menu-manager' ) : $units[ $unit ]['suffix'] ),
						'on'    => in_array( $idx, $it['addons'], true ),
					);
				}
				$total_qty       = $it['qty'] + ( $has_kid ? $it['child'] : 0 );
				$part['lines'][] = array(
					'key'        => $key,
					'name'       => cmm_t( $d['name'], "dish_{$d['id']}_name" ),
					'img'        => self::image( $d['image_id'] ),
					// Plain text, only when it is shown (Settings).
					'desc'       => empty( cmm_settings()['cart_show_desc'] ) ? '' : trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( cmm_t( $d['description'], "dish_{$d['id']}_description" ) ) ) ),
					'qty'        => (float) $it['qty'],
					'child'      => $has_kid ? (float) $it['child'] : 0,
					'step'       => 'kg' === $unit ? 0.5 : 1,
					'qtyName'    => $has_kid ? __( 'adults', 'restaurant-menu-manager' ) : $units[ $unit ]['qty'],
					'price'      => $request ? '' : cmm_money( $d['eff_price'] ),
					'hasChild'   => $has_kid,
					'childPrice' => $has_kid ? cmm_money( $d['eff_child'] ) : '',
					'total'      => $request ? __( 'Price on request', 'restaurant-menu-manager' ) : ( $l ? cmm_money( $l['total'] ) : cmm_money( 0 ) ),
					'warn'       => $d['min_qty'] && $total_qty < $d['min_qty']
						/* translators: %s: quantity with unit */
						? sprintf( __( 'Minimum %s', 'restaurant-menu-manager' ), CMM_Quote::num( $d['min_qty'] ) . ' ' . $units[ $unit ]['qty'] ) : '',
					'addons'     => $addons,
				);
			}
			$view['count']  += count( $part['lines'] );
			$view['parts'][] = $part;
		}

		$view['totals'] = self::total_rows( $order );
		return $view;
	}

	/**
	 * Persons text (“12” or “10 adults, 2 children”), '' when the order has
	 * only complex menus (they have their own number of persons).
	 *
	 * @param array $order quote().
	 */
	protected static function persons_text( $order ) {
		$normal = false;
		$kids   = false;
		foreach ( $order['parts'] as $q ) {
			if ( 'fixed' !== $q['menu_type'] ) {
				$normal = true;
				$kids   = $kids || $q['children'] > 0;
			}
		}
		if ( ! $normal || ! self::persons_on() ) {
			return '';
		}
		/* translators: 1: adults, 2: children */
		return $kids ? sprintf( __( '%1$d adults, %2$d children', 'restaurant-menu-manager' ), $order['guests'], $order['children'] ) : (string) $order['guests'];
	}

	/**
	 * Total rows [ label, amount ].
	 *
	 * @param array $order quote().
	 */
	protected static function total_rows( $order ) {
		// “Subtotal” only when there is a discount: otherwise it is the same sum twice.
		$rows = array();
		if ( $order['discount'] > 0 ) {
			$rows[] = array( __( 'Subtotal', 'restaurant-menu-manager' ), cmm_money( $order['subtotal'] ) );
			$rows[] = array( __( 'Discount', 'restaurant-menu-manager' ), '−' . cmm_money( $order['discount'] ) );
		}
		$rows[] = array( __( 'Estimated total', 'restaurant-menu-manager' ), cmm_money( $order['total'] ) );
		return $rows;
	}

	/**
	 * The order as plain text (the order field of the form, plain e-mails).
	 * Dishes are listed under the name of their menu; a complex menu is one
	 * line with its own number of persons.
	 *
	 * @param array $order quote().
	 */
	public static function summary_text( $order ) {
		$out     = array();
		$persons = self::persons_text( $order );
		if ( '' !== $persons ) {
			$out[] = sprintf( '%s: %s', __( 'Number of persons', 'restaurant-menu-manager' ), $persons );
		}
		foreach ( $order['parts'] as $q ) {
			$out[] = '';
			if ( 'fixed' !== $q['menu_type'] ) {
				$out[] = $q['menu_name'] . ':';
			}
			foreach ( CMM_Quote::rows( $q ) as $r ) {
				$out[] = ( 'fixed' !== $q['menu_type'] ? '  ' : '' ) . $r['label'] . ' — ' . $r['amount'];
				foreach ( $r['sub'] as $sub ) {
					$out[] = '     + ' . $sub;
				}
			}
		}
		$out[] = '';
		foreach ( self::total_rows( $order ) as $r ) {
			$out[] = $r[0] . ': ' . $r[1];
		}
		if ( $order['has_request_items'] ) {
			$out[] = __( 'Some choices have price on request and are not included in the total.', 'restaurant-menu-manager' );
		}
		return trim( implode( "\n", $out ) );
	}

	/**
	 * The order as an HTML table (e-mails).
	 *
	 * @param array $order quote().
	 */
	public static function summary_html( $order ) {
		$td  = 'style="padding:6px 8px;border-bottom:1px solid #e5e5e5;vertical-align:top;"';
		$tdr = 'style="padding:6px 8px;border-bottom:1px solid #e5e5e5;text-align:right;white-space:nowrap;vertical-align:top;"';
		$h   = '';

		$persons = self::persons_text( $order );
		if ( '' !== $persons ) {
			$h .= '<p style="font-size:14px;margin:0 0 10px;"><strong>' . esc_html__( 'Number of persons', 'restaurant-menu-manager' ) . ':</strong> ' . esc_html( $persons ) . '</p>';
		}
		$h .= '<table class="cmm-summary-table" style="width:100%;border-collapse:collapse;font-size:14px;">';
		foreach ( $order['parts'] as $q ) {
			if ( 'fixed' !== $q['menu_type'] ) {
				$h .= '<tr><th colspan="2" align="left" style="padding:12px 8px 4px;font-size:15px;">' . esc_html( $q['menu_name'] ) . '</th></tr>';
			}
			foreach ( CMM_Quote::rows( $q ) as $r ) {
				$label = esc_html( $r['label'] );
				foreach ( $r['sub'] as $sub ) {
					$label .= '<br><span style="color:#666;">+ ' . esc_html( $sub ) . '</span>';
				}
				$h .= '<tr><td ' . $td . '>' . $label . '</td><td ' . $tdr . '>' . esc_html( $r['amount'] ) . '</td></tr>';
			}
		}
		$totals = self::total_rows( $order );
		$last   = count( $totals ) - 1;
		foreach ( $totals as $i => $r ) {
			$style = $i === $last ? ' font-weight:bold;font-size:16px;' : '';
			$h    .= '<tr><td style="padding:6px 8px;' . $style . '">' . esc_html( $r[0] ) . '</td><td style="padding:6px 8px;text-align:right;white-space:nowrap;' . $style . '">' . esc_html( $r[1] ) . '</td></tr>';
		}
		$h .= '</table>';
		if ( $order['has_request_items'] ) {
			$h .= '<p style="font-size:13px;color:#666;">' . esc_html__( 'Some choices have price on request and are not included in the total.', 'restaurant-menu-manager' ) . '</p>';
		}
		return $h;
	}

	/**
	 * A stored draft as a cart.
	 *
	 * @param array $request CMM_Requests::by_token().
	 * @return array
	 */
	public static function from_request( $request ) {
		return $request['cart'];
	}
}
