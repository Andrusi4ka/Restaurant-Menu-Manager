<?php
/**
 * The preview of the appearance (Settings → Appearance, on the right).
 *
 * A page of the website with the whole menu ([cmm_menu]) in the theme's
 * styles, shown in a frame next to the settings. It shows the settings of
 * the form as they are, saved or not (the same check as saving them,
 * CMM_Admin::sanitize_settings()), and always the same demo dishes:
 *
 * - the dishes, categories and menus are in temporary tables that exist only
 *   while the preview page is made (CMM_DB::$swap) – nothing is written into
 *   the tables of the website;
 * - their pictures are files of the plugin (assets/preview), shown as
 *   attachments with ids no real attachment has, only for this page.
 *
 * @package CateringMenuManager
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/preview/trait-cmm-preview-demo.php';

class CMM_Preview {

	use CMM_Preview_Demo;

	const NONCE = 'cmm_preview';

	/** The demo pictures have the ids PICS + 1, PICS + 2 … (no real attachment has them). */
	const PICS = 1999990000;

	/**
	 * The preview page is being made.
	 *
	 * @var bool
	 */
	protected static $on = false;

	/**
	 * The cart of the preview (the tabs Cart and Cart icon): a few demo dishes, the server's answer for them and
	 * whether it opens at once (CMM_Cart::enqueue() gives it to cart.js); null: the cart as it is in the browser.
	 *
	 * @var array|null
	 */
	protected static $cart = null;

	/**
	 * The cart of the preview, for cart.js (null: none).
	 *
	 * @return array|null
	 */
	public static function cart() {
		return self::$on ? self::$cart : null;
	}

	public static function init() {
		if ( isset( $_GET['cmm_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in render().
			add_action( 'template_redirect', array( __CLASS__, 'render' ), 0 );
		}
	}

	/**
	 * Is the preview page being made?
	 *
	 * @return bool
	 */
	public static function active() {
		return self::$on;
	}

	/**
	 * Address of the preview page (for the frame in the settings).
	 *
	 * @return string
	 */
	public static function url() {
		return add_query_arg(
			array(
				'cmm_preview' => 1,
				'_wpnonce'    => wp_create_nonce( self::NONCE ),
			),
			home_url( '/' )
		);
	}

	/**
	 * May the user see it (the same people who may change the settings)?
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( 'cmm_manage_settings' ) || current_user_can( 'manage_options' );
	}

	/**
	 * The preview page: the demo menu with the settings sent (or the saved ones).
	 */
	public static function render() {
		$nonce = isset( $_REQUEST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ) : '';
		if ( ! self::can() || ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			wp_die( esc_html__( 'The preview has expired. Reload the page of the settings.', 'restaurant-menu-manager' ), '', array( 'response' => 403 ) );
		}
		self::$on = true;
		nocache_headers();
		show_admin_bar( false );

		// The settings of the form, not saved: only for this page.
		if ( isset( $_POST['s'] ) && is_array( $_POST['s'] ) ) {
			$sent = CMM_Admin::sanitize_settings( wp_unslash( $_POST['s'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_settings() checks every value.
			add_filter(
				'pre_option_cmm_settings',
				static function () use ( $sent ) {
					return $sent;
				}
			);
		}

		self::pictures_on();
		$demo = self::demo_on();

		// The menu first: the styles and scripts it needs are then printed in the head. With the tab
		// Categories open: one demo menu (Dinner, all the categories), so its category buttons are there.
		$view = isset( $_POST['cmm_pv_view'] ) ? sanitize_key( wp_unslash( $_POST['cmm_pv_view'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked above.
		// The whole page: all the menus, one for the category tabs and the dish window. A part (p-…): the menu it
		// is in, the rest hidden by the class of the page (page()); the complex menu its own.
		$one  = array( 'cats', 'dish', 'p-menu', 'p-search', 'p-catnav', 'p-cats', 'p-filters', 'p-dishes', 'p-window', 'p-cart' );
		$code = '[cmm_menu]';
		if ( $demo && in_array( $view, $one, true ) ) {
			$code = '[cmm_menu id="1"]';
		} elseif ( $demo && 'p-fixed' === $view ) {
			$code = '[cmm_menu id="3"]';
		}
		// The tabs Cart and Cart icon: a few demo dishes in the cart (not the real one: cart.js keeps it apart, CMM_Cart::enqueue()).
		// Cart: it opens at once (the floating button behind it); on a page of its own (Presets: Page) that page.
		// Cart icon: the icon in a header of a website, with the number and the sum.
		// The other tabs: the cart empty (not the one of the tab Cart before).
		$cartv = in_array( $view, array( 'p-cart', 'cart', 'p-carticon', 'carticon' ), true );
		$empty = array(
			'guests' => 1,
			'items'  => array(),
		);
		self::$cart = array(
			'cart' => $empty,
			'view' => CMM_Cart::view( CMM_Cart::quote( $empty ) ),
			'open' => 0,
		);
		if ( $demo && $cartv ) {
			$cart       = array(
				'guests' => 2,
				'items'  => array(
					array( 'menu' => 1, 'dish' => 1, 'qty' => 2 ),
					array( 'menu' => 1, 'dish' => 5, 'qty' => 2 ),
					array( 'menu' => 1, 'dish' => 9, 'qty' => 2 ),
				),
			);
			$page       = 'page' === cmm_settings()['cart_click'];
			self::$cart = array(
				'cart' => $cart,
				'view' => CMM_Cart::view( CMM_Cart::quote( $cart ) ),
				'open' => in_array( $view, array( 'p-cart', 'cart' ), true ) && ! $page ? 1 : 0,
			);
			if ( 'p-cart' === $view && $page ) {
				$code = '[cmm_cart]';
			} elseif ( 'p-carticon' === $view ) {
				$code = '';
			}
		}
		$html = '' !== $code ? do_shortcode( $code ) : '';
		if ( $demo && in_array( $view, array( 'p-carticon', 'carticon' ), true ) ) {
			$html = '<header class="cmm-pv-header"><span class="cmm-pv-header__site">' . esc_html( get_bloginfo( 'name' ) ) . '</span><nav class="cmm-pv-header__nav" aria-hidden="true"><span></span><span></span><span></span></nav>' . do_shortcode( '[cmm_cart_icon]' ) . '</header>' . $html;
		}
		self::page( $html, $demo, 0 === strpos( $view, 'p-' ) ? substr( $view, 2 ) : '' );
		self::demo_off();
		exit;
	}

	/**
	 * The page around the menu: the theme's styles and scripts, no header or footer.
	 *
	 * @param string $html The menu.
	 * @param bool   $demo The demo dishes are shown (false: the tables could not be made).
	 * @param string $part Only this part shown ('' the whole page).
	 */
	protected static function page( $html, $demo, $part = '' ) {
		?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
		<?php wp_head(); ?>
<style>
html { margin-top: 0 !important; scrollbar-width: none; } /* The width of the screen as on a phone: no room taken by a scrollbar. */
html::-webkit-scrollbar { display: none; }
body.cmm-preview-page { margin: 0; padding: 0; }
.cmm-preview-page .cmm-preview-bar, .cmm-preview-page .cmm-admin-notice, .cmm-preview-page .cmm-note--admin { display: none !important; }
.cmm-preview__wrap { max-width: 1240px; margin: 0 auto; padding: 32px 20px 60px; box-sizing: border-box; }
/* What other plugins and the theme put at the end of every page (a footer, a cookie bar …): not in the preview. */
body.cmm-preview-page > :not(.cmm-preview__wrap):not([class*="cmm"]):not(script):not(style):not(link) { display: none !important; }
/* Only the part of the open tab: the rest of the menu hidden (it stays in the page, so filters and buttons work). */
.cmm-pv-part .cmm-tools { position: static !important; }
.cmm-pv-part .cmm-compactbar { display: none !important; }
.cmm-pv-part--menus .cmm-multi__menu, .cmm-pv-part--menus .cmm-search, .cmm-pv-part--menus .cmm-searchtop, .cmm-pv-part--menus .cmm-filters { display: none !important; }
.cmm-pv-part--search .cmm-header, .cmm-pv-part--search .cmm-body, .cmm-pv-part--search .cmm-tools > :not(.cmm-search):not(.cmm-searchrow), .cmm-pv-part--search .cmm-searchrow > .cmm-filters { display: none !important; }
.cmm-pv-part--filters .cmm-header, .cmm-pv-part--filters .cmm-body, .cmm-pv-part--filters .cmm-tools > :not(.cmm-filters):not(.cmm-searchrow), .cmm-pv-part--filters .cmm-searchrow > .cmm-search, .cmm-pv-part--filters .cmm-searchtop { display: none !important; }
.cmm-pv-part--catnav .cmm-header, .cmm-pv-part--catnav .cmm-search, .cmm-pv-part--catnav .cmm-searchtop, .cmm-pv-part--catnav .cmm-filters, .cmm-pv-part--catnav .cmm-cat ~ .cmm-cat ~ .cmm-cat { display: none !important; }
.cmm-pv-part--cats .cmm-header, .cmm-pv-part--cats .cmm-tools, .cmm-pv-part--cats .cmm-cat ~ .cmm-cat,
.cmm-pv-part--dishes .cmm-header, .cmm-pv-part--dishes .cmm-tools, .cmm-pv-part--dishes .cmm-cat ~ .cmm-cat,
.cmm-pv-part--fixed .cmm-tools,
.cmm-pv-part--menu .cmm-tools, .cmm-pv-part--menu .cmm-body { display: none !important; }
/* Menu → Photo at the side: the dishes beside the photo too (their first category), so the columns show. */
.cmm-pv-part--menu .cmm-msplit__main .cmm-body { display: block !important; }
.cmm-pv-part--menu .cmm-msplit__main .cmm-cat ~ .cmm-cat { display: none !important; }
.cmm-pv-header { display: flex; align-items: center; gap: 28px; margin: 0 0 32px; padding: 16px 24px; border-radius: 10px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,.12); font: 600 18px/1.3 sans-serif; color: #1d2327; }
.cmm-pv-header__nav { display: flex; gap: 18px; margin-left: auto; }
.cmm-pv-header__nav span { width: 64px; height: 10px; border-radius: 5px; background: #dcdcde; }
.cmm-preview__msg { margin: 0 0 20px; padding: 10px 14px; border-left: 4px solid #dba617; background: #fcf9e8; font: 14px/1.5 sans-serif; color: #1d2327; }
</style>
</head>
<body <?php body_class( 'cmm-preview-page' . ( '' !== $part ? ' cmm-pv-part cmm-pv-part--' . sanitize_html_class( $part ) : '' ) ); ?>>
<div class="cmm-preview__wrap">
		<?php if ( ! $demo ) : ?>
	<p class="cmm-preview__msg"><?php esc_html_e( 'The demo dishes could not be made on this server, so the dishes of your website are shown.', 'restaurant-menu-manager' ); ?></p>
		<?php endif; ?>
		<?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the plugin's own shortcode output. ?>
</div>
		<?php wp_footer(); ?>
</body>
</html>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Demo pictures
	 * ------------------------------------------------------------------- */

	/* ---------------------------------------------------------------------
	 * Demo dishes
	 * ------------------------------------------------------------------- */
}
