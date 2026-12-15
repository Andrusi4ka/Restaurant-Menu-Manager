<?php
/**
 * Settings of the cart, its look and icon, the labels of the pictures (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminCartTest extends RMM_Admin_TestCase {

	public function test_the_cart_under_appearance() {
		$html  = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$panel = function ( $id ) use ( $html ) {
			$p = substr( $html, strpos( $html, 'id="cmm-tab-' . $id . '"' ) );
			return substr( $p, 0, strpos( $p, '</section>' ) );
		};
		// Connecting to the website (before Ordering on the website): only the connection, in tabs: the order form
		// (how to connect WPForms), the cart icon (its shortcodes, how to put it into the menu of the website).
		$order = $panel( 'ordering' );
		$this->assertStringContainsString( 'id="cmm-tab-ordering-title" tabindex="-1">Connecting to the website</h2>', $order );
		$this->assertMatchesRegularExpression( '/<div class="cmm-subtabs" role="tablist"[^>]*data-remember="ordering">\s*<button[^>]+id="cmm-osub-form"[^>]*>Order form<\/button>\s*<button[^>]+id="cmm-osub-icon"[^>]*>Cart icon<\/button>/', $order );
		$oform = substr( $order, strpos( $order, 'id="cmm-osubpanel-form"' ) );
		$oicon = substr( $oform, strpos( $oform, 'id="cmm-osubpanel-icon"' ) );
		$oform = substr( $oform, 0, strpos( $oform, 'id="cmm-osubpanel-icon"' ) );
		$this->assertStringContainsString( 'cmm-card cmm-orderset', $oform );
		$this->assertStringContainsString( 'How to connect WPForms', $oform );
		$this->assertStringStartsWith( 'id="cmm-osubpanel-icon" role="tabpanel" aria-labelledby="cmm-osub-icon" data-sub="icon" hidden>', $oicon );
		$this->assertMatchesRegularExpression( '/<h3>Cart icon<\/h3>\s*<div class="cmm-howto-ways">\s*<aside class="cmm-howto" aria-labelledby="cmm-howto-icon-menu">.*Way 1\. A menu item of the website.*Step 1\. Copy the shortcode.*data-copy="\[cmm_cart_icon\]".*Step 2\. Open the settings of the website menu.*Step 4\. Save the menu.*<aside class="cmm-howto" aria-labelledby="cmm-howto-icon-head">.*Way 2\. The header builder of the theme.*Step 1\. Copy the shortcode.*Step 2\. Open the header builder of the theme.*Step 3\. Add an element.*Step 4\. Save the header/s', $oicon );
		foreach ( array( 's[cart_click]', 's[cart_page_id]', 's[cart_float]', 's[cart_icon_view]', 's[cartv_side]', 's[cart_show_note]' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $order, $gone );
		}
		// Appearance → Cart, in tabs: the cart (the buttons, its content), the look (first Presets: how it opens, its page); then, last, Cart icon.
		$design = $panel( 'design' );
		$this->assertMatchesRegularExpression( '/data-sub="fixed"[^>]*>Complex menu<\/button>\s*<button[^>]+id="cmm-sub-cart"[^>]+data-sub="cart"[^>]*>Cart<\/button>\s*<button[^>]+id="cmm-sub-carticon"[^>]+data-sub="carticon"[^>]*>Cart icon<\/button>\s*<\/div>/', $design );
		$cart = substr( $design, strpos( $design, 'id="cmm-subpanel-cart"' ) );
		$icon = substr( $cart, strpos( $cart, 'id="cmm-subpanel-carticon"' ) );
		$cart = substr( $cart, 0, strpos( $cart, 'id="cmm-subpanel-carticon"' ) );
		// No inner tabs any more (before 2026-12-13 Cart and Look of the cart): one page.
		$this->assertStringNotContainsString( 'data-remember="cart"', $cart );
		$this->assertStringNotContainsString( 'cmm-subpanel-cartbase', $html );
		$this->assertStringNotContainsString( 'cmm-subpanel-cartlook', $html );
		foreach ( array( 's[cart_click]', 's[cart_float]', 's[cart_toast]', 's[cart_show_note]', 's[cartv_side]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $cart, $name );
		}
		// Cart icon: no title, no hint under the picture; the picture's tile: “Replace the icon” (empty and with a picture).
		$this->assertStringNotContainsString( 'How the icon looks', $icon );
		$this->assertStringNotContainsString( 'A square PNG', $icon );
		// Style of the cart icon: the preview, then tabs Icon (the picture and its size), Text (the text, the font fields, Color), Number and sum.
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-cartset">\s*<h3>Style of the cart icon<\/h3>\s*<div class="cmm-subtabs" role="tablist"[^>]*data-remember="cmm-cis">.*?>Icon<\/button>.*?>Text<\/button>.*?>Number and sum<\/button>/s', $icon );
		$cis = function ( $key ) use ( $icon ) {
			$p = substr( $icon, strpos( $icon, 'id="cmm-cis-' . $key . '"' ) );
			$n = strpos( $p, 'role="tabpanel"', 10 );
			return false === $n ? $p : substr( $p, 0, $n );
		};
		$this->assertMatchesRegularExpression( '/name="s\[cart_icon_img\]".*name="s\[cart_icon_size\]\[d\]"/s', $cis( 'icon' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cart_icon_text\]".*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_carticon_font\]".*name="s\[type_carticon_line\]\[d\]".*>Color<.*name="s\[type_carticon_color\]"/s', $cis( 'text' ) );
		$this->assertStringContainsString( 'name="s[cart_icon_show][d]"', $cis( 'info' ) );
		$this->assertStringNotContainsString( 'name="s[cart_icon_show][d]"', $cis( 'text' ) );
		$this->assertStringNotContainsString( 'cmm-cartset__preview', $icon, 'No second picture: the Presets show it.' );
		// What it shows: a Presets card first (as the cart's), three tiles on each screen (tablet / phone: a hidden empty choice, as the larger screen).
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-iconpreset">\s*<h3 class="cmm-label-row">Presets <span class="cmm-tip".*?<span class="cmm-card__states">.*?<\/h3>.*<div class="cmm-card cmm-cartset">/s', $icon );
		$this->assertSame( 3, substr_count( $icon, 'class="cmm-tilepick__list cmm-dev-input cmm-iconviews"' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cart_icon_view\]\[d\]" value="icon"[^>]*checked=\'checked\'>\s*<span class="cmm-icondemo".*?>Icon<\/span>.*?value="text".*?>Text<\/span>.*?value="both".*?>Icon and text<\/span>/s', $icon );
		$this->assertMatchesRegularExpression( '/<input type="radio" class="cmm-icon-view" name="s\[cart_icon_view\]\[m\]" value="" hidden\s+checked=\'checked\'>/', $icon );
		$this->assertStringNotContainsString( 'What to show', $icon );
		$this->assertMatchesRegularExpression( '/class="cmm-tile__btn" data-pick="choose" aria-label="Replace the icon" data-label="Replace the icon">.*<span class="cmm-tile__label">Replace the icon<\/span>.*<span class="cmm-tile__change" aria-hidden="true">Replace the icon<\/span>/s', $icon );
		$this->assertStringContainsString( '<span class="cmm-tile__label">Add photo</span>', $html, 'The other picture tiles as before.' );
		foreach ( array( 's[cart_icon_view][d]', 's[cart_icon_text]', 's[type_carticon_font]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $icon, $name );
			$this->assertStringNotContainsString( 'name="' . $name . '"', $cart, $name );
		}
		$this->assertStringContainsString( 'class="cmm-cart-pagefield"', $cart, 'The page of the cart with its choice.' );
		// Presets (how the cart opens, its page; as Dish window → Presets): the first card of Look of the cart, not under Cart.
		$look = $cart;
		// Behaviour (the cart buttons, before 2026-12-13 a card under Cart): the first card, the hint in its tip; then Presets.
		$this->assertMatchesRegularExpression( '/id="cmm-subpanel-cart"[^>]*>\s*<div class="cmm-card">\s*<h3 class="cmm-label-row">Behaviour <span class="cmm-tip"[^>]*data-tip="Besides the cart icon in the menu of the website.">.*?<\/h3>\s*<label class="cmm-choice"><input type="checkbox" name="s\[cart_float\]".*?<label class="cmm-choice"><input type="checkbox" name="s\[cart_toast\]".*?<\/label>\s*<\/div>\s*<div class="cmm-card cmm-cartpreset">\s*<h3 class="cmm-label-row">Presets <span/s', $look );
		$this->assertStringNotContainsString( 'Cart buttons', $cart );
		$this->assertStringNotContainsString( '<p class="cmm-hint">Besides the cart icon', $cart );
		$this->assertStringNotContainsString( 'cmm-sc-jump', $cart, 'No link to the shortcodes here.' );
		$pre = substr( $look, 0, strpos( $look, '>Arrangement <span' ) );
		$this->assertMatchesRegularExpression( '/class="cmm-field cmm-tilepick cmm-gridstyles">.*value="panel"\s+checked=\'checked\'>\s*<span class="cmm-dmdemo cmm-dmdemo--cart-panel".*>Side panel<.*value="modal" >\s*<span class="cmm-dmdemo cmm-dmdemo--cart-modal".*>Window<.*value="page" >\s*<span class="cmm-dmdemo cmm-dmdemo--cart-page".*>Page<.*class="cmm-cart-pagefield" hidden>/s', $pre );
		$this->assertSame( 3, substr_count( $pre, 'type="radio" class="cmm-cart-click" name="s[cart_click]"' ) );
		$this->assertStringNotContainsString( '<h3>Behaviour</h3>', $look );
		$this->assertStringContainsString( 'class="cmm-cart-pagefield"', $look );
		$this->assertStringNotContainsString( 'How the cart opens', $html );
		// Arrangement (width, side of the panel, backdrop; the close button), under Presets, as Dish window → Arrangement.
		$arr = substr( $look, strpos( $look, '>Arrangement <span' ) );
		$arr = substr( $arr, 0, strpos( $arr, '>Look of the cart <span' ) );
		$this->assertLessThan( strpos( $look, '>Arrangement <span' ), strpos( $look, '>Presets <span' ), 'Presets first.' );
		$this->assertNotFalse( strpos( $look, '>Arrangement <span' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cartv_width\]\[d\]".*name="s\[cartv_side\]".*<label>Backdrop<\/label>.*name="s\[cartv_overlay\]"/s', $arr );
		// The close button, the buttons − + and the colour of the lines: as Basics (no settings).
		foreach ( array( 'cartv_close_size', 'cartv_close_bg', 'cartv_close_color', 'cartv_step_bg', 'cartv_step_color', 'cartv_step_bg_hover', 'cartv_step_radius', 'cartv_line_color' ) as $gone ) {
			$this->assertStringNotContainsString( 's[' . $gone . ']', $html, $gone );
		}
		$this->assertSame( 1, substr_count( $html, 'name="s[cartv_side]"' ) );
		$this->assertSame( 1, substr_count( $html, 'name="s[cartv_overlay]"' ) );
		// Look of the cart: one card in tabs (Window, Title, Photo of the dish, Name of the dish, Price of the dish, Total and bottom), each with its fields.
		$vis = substr( $look, strpos( $look, '>Look of the cart <span' ) );
		$this->assertMatchesRegularExpression( '/data-remember="cmm-cartv">.*>Window<\/button>.*>Title<\/button>.*>Photo of the dish<\/button>.*>Total and bottom<\/button>/s', $vis );
		$this->assertSame( 7, substr_count( $vis, 'role="tabpanel" id="cmm-cartv-' ) );
		// Button: “Continue to order” always here (no order form yet: a hint), its look and its width on each screen.
		$this->assertMatchesRegularExpression( '/>Total and bottom<\/button>\s*<button[^>]+>Button<\/button>/', $vis );
		$bt = substr( $vis, strpos( $vis, 'id="cmm-cartv-button"' ) );
		$this->assertStringContainsString( 'Button “Continue to order”', $bt );
		$this->assertStringContainsString( 'The order form is not set up yet', $bt );
		$this->assertMatchesRegularExpression( '/name="s\[cart_btn_view\]">\s*<option value="primary"\s+selected=\'selected\'>Main button<\/option>\s*<option value="secondary" >Second button<\/option>/', $bt );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[cart_btn_full][' . $dev . ']"', $bt );
		}
		$out = CMM_Admin::sanitize_settings( array( 'cart_btn_view' => 'x', 'cart_btn_full' => array( 'd' => 'x', 't' => 'auto', 'm' => '' ) ) );
		$this->assertSame( array( 'primary', array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ), array( $out['cart_btn_view'], $out['cart_btn_full'] ) );
		$this->assertSame( array( '--cmm-cob-w-t' => 'auto', '--cmm-cob-w-m' => '100%' ), cmm_cartv_btn_css( array( 'cart_btn_full' => array( 'd' => 'full', 't' => 'auto', 'm' => 'full' ) ) )[0] );
		$this->assertSame( array(), cmm_cartv_btn_css( cmm_default_settings() )[0], 'As now: no variable.' );
		$tabp = function ( $key ) use ( $vis ) {
			$p = substr( $vis, strpos( $vis, 'id="cmm-cartv-' . $key . '"' ) );
			$n = strpos( $p, 'role="tabpanel"', 10 );
			return false === $n ? $p : substr( $p, 0, $n );
		};
		$this->assertStringContainsString( 'name="s[cartv_bg]"', $tabp( 'window' ) );
		$this->assertStringContainsString( 'name="s[cartv_title_align]"', $tabp( 'title' ) );
		// Title: as Dish window → Name (one grid: the font fields, Color), with the background of the top.
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_carttitle_font\]".*name="s\[type_carttitle_size\]\[d\]".*name="s\[type_carttitle_weight\]\[d\]".*name="s\[type_carttitle_transform\]\[d\]".*name="s\[type_carttitle_style\]\[d\]".*name="s\[type_carttitle_line\]\[d\]".*>Color<.*name="s\[cartv_title_color\]".*>Background-color<.*name="s\[cartv_head_bg\]".*name="s\[cartv_title_align\]"/s', $tabp( 'title' ) );
		$this->assertSame( 1, substr_count( $tabp( 'title' ), 'class="cmm-sizegrid' ) );
		// Total and bottom: so too (Color, the background of the bottom), then the line over the total, a checkbox (off: “none” by the hidden field).
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_carttotal_font\]".*name="s\[type_carttotal_line\]\[d\]".*>Color<.*name="s\[cartv_total_color\]".*>Background-color<.*name="s\[cartv_foot_bg\]".*<\/div>\s*<div class="cmm-cartv-line">\s*<label class="cmm-choice"><input type="hidden" name="s\[cartv_total_line\]" value="none"><input type="checkbox" class="cmm-cartv-line-on" name="s\[cartv_total_line\]" value=""\s+checked=\'checked\'> Line over the total<\/label>\s*<div class="cmm-cartv-line__more">.*>Border-style<.*name="s\[cartv_tline_style\]".*>Border-width<.*name="s\[cartv_tline_width\]".*>Border-color<.*name="s\[cartv_tline_color\]"/s', $tabp( 'total' ) );
		$this->assertSame( 2, substr_count( $tabp( 'total' ), 'class="cmm-sizegrid' ), 'The fonts; the line over the total.' );
		// The line between the dishes: its width and colour after its style.
		$this->assertMatchesRegularExpression( '/name="s\[cartv_line_style\]">.*<\/select>\s*<\/p>\s*<p class="cmm-field"><label for="cmm-cartv-dline-width">Border-width<\/label>.*>Border-color<.*name="s\[cartv_dline_color\]"/s', $tabp( 'window' ) );
		// The name and the price of a dish: each its own tab (after Photo of the dish), the font fields and Color.
		$this->assertMatchesRegularExpression( '/>Photo of the dish<\/button>\s*<button[^>]+>Name of the dish<\/button>\s*<button[^>]+>Price of the dish<\/button>\s*<button[^>]+>Total and bottom<\/button>/', $vis );
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_cartname_font\]".*name="s\[type_cartname_line\]\[d\]".*>Color<.*name="s\[cartv_name_color\]"/s', $tabp( 'name' ) );
		$this->assertMatchesRegularExpression( '/^[^>]*>\s*<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">.*name="s\[type_cartprice_font\]".*name="s\[type_cartprice_line\]\[d\]".*>Color<.*name="s\[cartv_price_color\]"/s', $tabp( 'price' ) );
		$this->assertSame( 1, substr_count( $tabp( 'name' ), 'class="cmm-sizegrid' ) );
		$this->assertSame( 1, substr_count( $tabp( 'price' ), 'class="cmm-sizegrid' ) );
		$this->assertStringNotContainsString( 'type_cartname', $tabp( 'photo' ) );
		$this->assertStringNotContainsString( 'cartv_price_color', $tabp( 'photo' ) );
		// Photo of the dish: as Dish window → Photo, “Show the photo” on each screen, then its size and corners on each screen.
		$this->assertMatchesRegularExpression( '/class="cmm-dmc-head">.*<label class="cmm-choice cmm-dev-input cmm-cart-img-on" data-dev="d">.*name="s\[cart_show_img\]\[d\]" value="1".*data-dev="t" hidden>.*data-dev="m" hidden>.*class="cmm-card__states">.*<div class="cmm-cart-photo-more">\s*<div class="cmm-sizegrid cmm-sizegrid--4">.*>Picture size<.*name="s\[cartv_img_size\]\[d\]".*>Border-radius<.*name="s\[cartv_img_radius\]\[d\]"/s', $tabp( 'photo' ) );
		$this->assertStringNotContainsString( 'name="s[cart_show_img]" ', $html, 'Not among the parts of Content of the cart.' );
		// The line between the dishes: in Window after Box-shadow, a switch as the shadow's (off: “none” by the hidden field).
		$this->assertStringNotContainsString( 'cartv_line_style', $tabp( 'photo' ) );
		$this->assertMatchesRegularExpression( '/name="s\[cartv_shadow\]".*<input type="hidden" name="s\[cartv_line_style\]" value="none">\s*<label class="cmm-choice"><input type="checkbox" class="cmm-cartv-line-on"\s+checked=\'checked\'> Line between the dishes<\/label>\s*<div class="cmm-cartv-line__more">.*<label for="cmm-cartv-line-style">Border-style<\/label>\s*<select id="cmm-cartv-line-style" name="s\[cartv_line_style\]">/s', $tabp( 'window' ) );
		$this->assertStringNotContainsString( '<option value="none"', substr( $tabp( 'window' ), strpos( $tabp( 'window' ), 'id="cmm-cartv-line-style"' ) ) );
		$this->assertStringNotContainsString( '<select id="cmm-cartv-total-line"', $html );
		$this->assertStringContainsString( 'name="s[cartv_line_style]"', $tabp( 'window' ) );
		$this->assertStringContainsString( 'name="s[cartv_total_line]"', $tabp( 'total' ) );
		$this->assertSame( 5, preg_match_all( '/class="cmm-card[ "]/', $look ), 'Behaviour, Presets, Arrangement, Content of the cart, Look of the cart.' );
		// Content of the cart: after Arrangement, its checkboxes only (no hints of the texts, no “Show in the cart”).
		$this->assertMatchesRegularExpression( '/>Arrangement <span.*<h3>Content of the cart<\/h3>\s*<label class="cmm-choice"><input type="checkbox" name="s\[cart_show_menu\]".*name="s\[cart_show_note\]".*name="s\[cart_show_persons\]".*>Look of the cart <span/s', $look );
		$this->assertStringNotContainsString( 'The name of the cart and all its texts', $html );
		$this->assertStringNotContainsString( 'Show in the cart', $html );
		$this->assertSame( 1, substr_count( $html, 'name="s[cart_dm_button]"' ), 'The “Cart” button by “Add”: only under Dish window.' );
		$this->assertStringNotContainsString( 's[cart_dm_button]', $cart );
		$this->assertStringContainsString( '<h3>Content of the cart</h3>', $cart );
		$this->assertStringNotContainsString( 's[order_form_id]', $cart );
	}

	public function test_look_of_the_cart_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$look = substr( $html, strpos( $html, 'id="cmm-subpanel-cart"' ) );
		foreach ( array( 's[cartv_side]', 's[cartv_width][m]', 's[cartv_bg]', 's[cartv_overlay]', 's[cartv_padding][d][0]', 's[cartv_radius][t][0]', 's[cartv_shadow]', 's[cartv_border_style]', 's[cartv_border_color]', 's[cartv_title_align]', 's[cartv_line_style]', 's[cartv_img_size][t]', 's[cartv_img_radius][m]', 's[cart_show_img][d]', 's[cartv_total_line]', 's[cartv_foot_bg]', 's[type_carttitle_size][d]', 's[type_cartname_weight][d]', 's[type_cartprice_size][m]', 's[type_carttotal_size][d]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $look, $name );
		}
		$this->assertStringContainsString( 'data-prefix="cartv"', $look );
		$_POST                = array(
			's' => array(
				'cartv_side'         => 'left',
				'cartv_width'        => array( 'd' => '5000', 't' => '', 'm' => '10' ),
				'cartv_bg'           => '#fffaf2',
				'cartv_overlay'      => 'red;}',
				'cartv_img_size'     => array( 'd' => '500', 't' => 'abc', 'm' => '10' ),
				'cart_show_img'      => array( 'd' => '1', 't' => '0', 'm' => '' ),
				'cartv_line_style'   => 'groove',
				'cartv_total_line'   => 'none',
				'cartv_title_align'  => 'center',
				'cartv_radius'       => array( 'd' => array( '5000', '', '', '' ) ),
				'cartv_radius_link'  => '1',
				'cartv_shadow'       => '1',
				'cartv_shadow_blur'  => '500',
				'cartv_border_style' => 'dotted',
				'cartv_name_color'   => '#123456',
				'cartv_dline_width'  => '50',
				'cartv_dline_color'  => '#00ff00',
				'cartv_tline_style'  => 'double',
				'cartv_tline_width'  => '3',
				'cartv_tline_color'  => 'bad',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( 'dotted', $s['cartv_border_style'] );
		$this->assertSame( '#123456', cmm_cartv_css( $s )[0]['--cmm-cv-nc'] );
		$this->assertSame( array( '20', '#00ff00', 'double', '3', '' ), array( $s['cartv_dline_width'], $s['cartv_dline_color'], $s['cartv_tline_style'], $s['cartv_tline_width'], $s['cartv_tline_color'] ) );
		$css = cmm_cartv_css( $s )[0];
		$this->assertSame( array( '20px', '#00ff00', 'double', '3px' ), array( $css['--cmm-cv-dlw'], $css['--cmm-cv-dlc'], $css['--cmm-cv-tls'], $css['--cmm-cv-tlw'] ) );
		$this->assertArrayNotHasKey( '--cmm-cv-tlc', $css );
		$this->assertSame( 'dotted', cmm_cartv_css( $s )[0]['--cmm-cv-bs'] );
		$this->assertSame( array( 'left', '1600', '', '260' ), array( $s['cartv_side'], $s['cartv_width']['d'], $s['cartv_width']['t'], $s['cartv_width']['m'] ) );
		$this->assertSame( array( 'd' => '200', 't' => '', 'm' => '32' ), $s['cartv_img_size'] );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['cart_show_img'] );
		$this->assertSame( array( '#fffaf2', '', '', 'none', 'center' ), array( $s['cartv_bg'], $s['cartv_overlay'], $s['cartv_line_style'], $s['cartv_total_line'], $s['cartv_title_align'] ) );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['cartv_radius']['d'] ) );
		$this->assertSame( array( 1, 100 ), array( $s['cartv_shadow'], $s['cartv_shadow_blur'] ) );
	}

	public function test_label_of_the_pictures_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// For the menu pictures and, with their own names, the category pictures.
		foreach ( array( 'menus', 'cats' ) as $p ) {
			foreach ( array( '_name_font]', '_name_size][m]', '_name_weight][d]', '_name_transform][t]', '_name_letter][d]', '_name_line][d]', '_name_bg]', '_name_bg_hover]', '_name_bg_active]', '_count_size][d]', '_count_color]' ) as $k ) {
				if ( in_array( $k, array( '_name_letter][d]', '_name_bg]', '_name_bg_hover]', '_name_bg_active]' ), true ) ) {
					$this->assertStringNotContainsString( 'name="s[' . $p . $k . '"', $html, $p . $k . ': the pictures have no letter-spacing, the name no box of its own.' );
					continue;
				}
				$this->assertStringContainsString( 'name="s[' . $p . $k . '"', $html, $p . $k );
			}
		}
		$_POST                = array(
			's' => array(
				'cats_name_size'      => array( 'd' => '200', 't' => '', 'm' => '12' ),
				'cats_name_weight'    => array( 'd' => 'bold', 't' => '600', 'm' => '' ),
				'cats_name_letter'    => array( 'd' => '1.234', 't' => '', 'm' => '' ),
				'cats_name_font'      => 'heading',
				'cats_name_bg'        => 'red;}',
				'menus_count_color'   => '#123456',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '80', 't' => '', 'm' => '12' ), $s['cats_name_size'] );
		$this->assertSame( array( 'd' => '', 't' => '600', 'm' => '' ), $s['cats_name_weight'] );
		$this->assertSame( '1.23', $s['cats_name_letter']['d'] );
		$this->assertSame( array( 'heading', '', '#123456', '' ), array( $s['cats_name_font'], $s['cats_name_bg'], $s['menus_count_color'], $s['menus_name_font'] ) );
	}

	public function test_cart_icon_settings_on_each_screen() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'cart_icon_view', 'cart_icon_size', 'cart_icon_show' ) as $k ) {
			$this->assertStringContainsString( 'name="s[' . $k . '][m]"', $html, $k );
		}
		$this->assertStringContainsString( 'name="s[type_carticon_font]"', $html );
		$fonts = substr( $html, strpos( $html, 'id="cmm-subpanel-fonts"' ) );
		$fonts = substr( $fonts, 0, strpos( $fonts, 'id="cmm-subpanel-buttons"' ) );
		$this->assertStringNotContainsString( 'type_carticon_font', $fonts, 'Not under Fonts.' );

		$_POST                = array(
			's' => array(
				'cart_icon_view' => array( 'd' => 'both', 't' => 'nope', 'm' => 'text' ),
				'cart_icon_show' => array( 'd' => 'x', 't' => 'total', 'm' => '' ),
				'cart_icon_size' => array( 'd' => '500', 't' => '', 'm' => '20' ),
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => 'both', 't' => '', 'm' => 'text' ), $s['cart_icon_view'] );
		$this->assertSame( array( 'd' => 'count', 't' => 'total', 'm' => '' ), $s['cart_icon_show'] );
		$this->assertSame( array( 'd' => '64', 't' => '', 'm' => '20' ), $s['cart_icon_size'] );
	}

	public function test_menu_table_with_name_picture_and_description() {
		$img  = $this->image();
		$full = $this->menu( array( 'name' => 'Full', 'description' => 'Evening', 'settings' => array( 'image_id' => $img ) ) );
		$bare = $this->menu( array( 'name' => 'Bare' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) ); // The chips: quotes as &quot;.
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $full . '&quot; show=&quot;name&quot;]"', $html );
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $full . '&quot;]"', $html );
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $full . '&quot; show=&quot;description&quot;]"', $html );
		// No picture, no description: no shortcode for them (the name always).
		$this->assertStringContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $bare . '&quot; show=&quot;name&quot;]"', $html );
		$this->assertStringNotContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $bare . '&quot;]"', $html );
		$this->assertStringNotContainsString( 'data-copy="[cmm_menu_info menu=&quot;' . $bare . '&quot; show=&quot;description&quot;]"', $html );
	}
}
