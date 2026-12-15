<?php
/**
 * The dish window and the dish cards' style on the website (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendDishWindowTest extends RMM_Frontend_TestCase {

	public function test_dish_window_width_and_photo_on_each_screen() {
		$m = $this->ids['menu'];
		// Not set: none (the layout's width, the photo 4 : 3 by the design).
		$this->settings( array( 'dish_click' => 'modal' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-dm-w-', $html );
		$this->assertStringNotContainsString( '--cmm-dm-ratio-', $html );
		// Each screen; a tablet empty: as the computer (the computer empty: the preset's, Classic 3 : 2).
		$this->settings( array( 'dm_width' => array( 'd' => '900', 't' => '', 'm' => '400' ), 'dm_ratio_w' => array( 'd' => '', 't' => '16', 'm' => '5' ), 'dm_ratio_h' => array( 'd' => '', 't' => '9', 'm' => '2' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dm-w-d:900px;--cmm-dm-w-t:900px;--cmm-dm-w-m:400px;', $html );
		$this->assertStringContainsString( '--cmm-dm-ratio-d:3 / 2;--cmm-dm-ratio-t:16 / 9;--cmm-dm-ratio-m:5 / 2;', $html );
		// From before: one width, a ratio chosen from the list (and “own” with its one width : height).
		update_option( 'cmm_settings', array( 'dish_click' => 'modal', 'dm_width' => 700, 'dm_ratio' => array( 'd' => '1/1', 't' => 'custom', 'm' => '' ), 'dm_ratio_w' => 5, 'dm_ratio_h' => 4 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dm-w-d:700px;--cmm-dm-w-t:700px;--cmm-dm-w-m:700px;', $html );
		$this->assertStringContainsString( '--cmm-dm-ratio-d:1 / 1;--cmm-dm-ratio-t:5 / 4;--cmm-dm-ratio-m:5 / 4;', $html );
		$this->assertSame( array( 'd' => '1', 't' => '5', 'm' => '' ), cmm_settings()['dm_ratio_w'] );
		$s = CMM_Admin::sanitize_settings( array( 'dm_width' => array( 'd' => '5000', 't' => 'x', 'm' => '300' ), 'dm_ratio_w' => array( 'd' => '99', 't' => '3', 'm' => '' ), 'dm_ratio_h' => array( 'd' => '2', 't' => '', 'm' => '' ), 'dm_close' => 'outside' ) );
		$this->assertSame( array( 'd' => '1600', 't' => '', 'm' => '300' ), $s['dm_width'] );
		$this->assertSame( array( array( 'd' => '50', 't' => '', 'm' => '' ), array( 'd' => '2', 't' => '', 'm' => '' ) ), array( $s['dm_ratio_w'], $s['dm_ratio_h'] ), 'Both numbers or neither; at most 50.' );
		$this->assertArrayNotHasKey( 'dm_ratio', $s );
		$this->assertArrayNotHasKey( 'dm_close', $s, 'The “×” always in the window.' );
		$this->assertStringNotContainsString( 'close-out', $html );
	}

	public function test_dish_window_box_only_when_switched_on() {
		$m   = $this->ids['menu'];
		$pad = array( 'd' => array( 9, 9, 9, 9 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		// Not chosen yet: on when something is set (sites from before keep their look).
		$this->settings( array( 'dish_click' => 'modal', 'dm_box' => '', 'dm_padding' => $pad, 'dm_border_style' => 'dashed', 'dm_bcolor' => '#ff0000', 'dm_shadow_blur' => 55 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'has-dm-p', $html );
		$this->assertStringContainsString( '--cmm-dm-bs:dashed;', $html );
		$this->assertStringContainsString( '#ff0000', $html );
		$this->assertStringContainsString( ' 55px ', $html, 'Its shadow (in Style of the dish window).' );
		// A switch saved off before (no switch any more): the window as now – what was set then is not taken.
		$this->settings( array( 'dm_box' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dm-p-d:28px 32px 32px 32px;', $html, 'Its padding: the preset’s.' );
		// The presets: their padding, photo proportions and type (Dish window → Preset).
		$this->settings( array( 'dm_layout' => 'side' ) );
		$this->assertStringContainsString( '--cmm-dm-p-d:40px 40px 36px 40px;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_layout' => 'classic' ) );
		$pre = cmm_dm_presets();
		$this->assertSame( array( 'classic', 'side', 'panel' ), array_keys( $pre ) );
		$this->assertSame( array( 3, 2 ), $pre['classic']['ratio'] );
		$this->assertSame( array( 'd' => 32, 't' => 28, 'm' => 24 ), $pre['side']['ns'] );
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-dmodal--panel { --cmm-dmp-ratio: 4 / 3; --cmm-dmp-ns: 26px;', $css );
		$this->assertStringContainsString( '.cmm-dmodal .cmm-dish__name { font-size: var(--cmm-dmp-ns, 1.35em); }', $css );
		$this->assertStringNotContainsString( '--cmm-dm-bs:', $html );
		$this->assertStringNotContainsString( '#ff0000', $html );
		$this->assertStringNotContainsString( ' 55px ', $html );
		$this->assertStringContainsString( '--cmm-dm-sh:' . cmm_shadow_css( cmm_default_settings(), 'dm', array() )['normal'] . ';', $html, 'The standard shadow.' );
		$this->assertSame( '', cmm_settings()['dm_box'] );
		$this->assertSame( array( '', '' ), array( CMM_Admin::sanitize_settings( array( 'dm_box' => '1' ) )['dm_box'], CMM_Admin::sanitize_settings( array() )['dm_box'] ) );
		$this->assertSame( array( 'dm_box' => '', 'dm_layout' => 'side' ), cmm_dm_box_migrate( array( 'dm_box' => 0, 'dm_padding' => $pad, 'dm_bg' => '#ffffff', 'dm_shadow' => 0, 'dm_layout' => 'side' ) ) );
		$this->assertSame( array( 'dm_box' => '', 'dm_bg' => '#ffffff', 'dm_bg_x' => 1 ), cmm_dm_box_migrate( array( 'dm_box' => 1, 'dm_bg' => '#ffffff', 'dm_bg_x' => 1 ) ) );
	}

	public function test_dish_window_diets_and_no_arrows() {
		$m = $this->ids['menu'];
		// The diets: off as before (the markers' old switch does not turn them on); on with their own switch.
		$this->settings( array( 'dish_click' => 'modal', 'dm_show_badges' => 1, 'dm_arrows' => 1 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--no-diets', $html );
		$this->assertStringContainsString( 'data-dm-arrows="0"', $html );
		$this->settings( array( 'dm_show_diets' => 1 ) );
		$this->assertStringNotContainsString( 'cmm-dm--no-diets', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$s = CMM_Admin::sanitize_settings( array( 'dm_show_badges' => '1', 'dm_arrows' => '1' ) );
		$this->assertArrayNotHasKey( 'dm_show_badges', $s );
		$this->assertSame( 0, $s['dm_show_diets'] );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'dm_show_diets' => '1' ) )['dm_show_diets'] );
		$this->assertArrayNotHasKey( 'dm_arrows', $s );
	}

	public function test_dish_window_texts_as_set() {
		$m = $this->ids['menu'];
		// Not set: as now (no variables, no classes).
		$this->settings( array( 'dish_click' => 'modal' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-dmt-', $html );
		$this->assertStringNotContainsString( 'has-dmt-', $html );
		// The name, price and text: each screen (an empty tablet: as the computer), the font, the colours.
		$this->settings(
			array(
				'dm_name_font'   => 'heading',
				'dm_name_size'   => array( 'd' => '28', 't' => '', 'm' => '20' ),
				'dm_name_weight' => array( 'd' => '700', 't' => '', 'm' => '' ),
				'dm_name_color'  => '#112233',
				'dm_price_size'  => array( 'd' => '99', 't' => '', 'm' => '' ),
				'dm_price_font'  => 'main',
				'dm_price_line'  => array( 'd' => '1.2', 't' => '', 'm' => '' ),
				'dm_text_line'   => array( 'd' => '1.6', 't' => '', 'm' => '' ),
				'dm_text_color'  => '#445566',
			)
		);
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dmt-fs-d:28px;--cmm-dmt-fs-t:28px;--cmm-dmt-fs-m:20px;', $html );
		$this->assertStringContainsString( '--cmm-dmt-fw-d:700;', $html );
		$this->assertStringContainsString( '--cmm-dmt-ps-d:48px;', $html, 'At most 48 px.' );
		$this->assertStringContainsString( '--cmm-dmt-xlh-d:1.6;', $html );
		$this->assertStringContainsString( '--cmm-dmt-ff:var(--cmm-heading-font, inherit);', $html );
		$this->assertStringContainsString( '--cmm-dmt-nc:#112233;', $html );
		$this->assertStringContainsString( '--cmm-dmt-pff:var(--cmm-font, inherit);', $html );
		$this->assertStringContainsString( 'has-dmt-pff', $html );
		$this->assertStringContainsString( '--cmm-dmt-plh-d:1.2;--cmm-dmt-plh-t:1.2;--cmm-dmt-plh-m:1.2;', $html );
		$this->assertStringContainsString( 'has-dmt-plh', $html );
		$this->assertStringContainsString( '--cmm-dmt-xc:#445566;', $html );
		foreach ( array( 'fs', 'fw', 'ps', 'xlh', 'ff', 'nc', 'xc' ) as $c ) {
			$this->assertStringContainsString( 'has-dmt-' . $c, $html, $c );
		}
		$this->assertStringNotContainsString( 'has-dmt-pc', $html );
		// The price as the name: its text-transform and font-style; no letter-spacing of the name any more.
		$this->settings( array( 'dm_price_transform' => array( 'd' => 'uppercase', 't' => '', 'm' => 'none' ), 'dm_price_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ), 'dm_name_letter' => array( 'd' => '2', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dmt-ptt-d:uppercase;--cmm-dmt-ptt-t:uppercase;--cmm-dmt-ptt-m:none;', $html );
		$this->assertStringContainsString( '--cmm-dmt-pfst-d:italic;', $html );
		$this->assertStringContainsString( 'has-dmt-ptt', $html );
		$this->assertStringContainsString( 'has-dmt-pfst', $html );
		$this->assertStringNotContainsString( '--cmm-dmt-ls', $html );
		// The window's text: its font, weight, transform and style too.
		$this->settings( array( 'dm_text_font' => 'heading', 'dm_text_weight' => array( 'd' => '300', 't' => '', 'm' => '' ), 'dm_text_transform' => array( 'd' => 'uppercase', 't' => '', 'm' => '' ), 'dm_text_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		foreach ( array( '--cmm-dmt-xff:var(--cmm-heading-font, inherit);', '--cmm-dmt-xfw-d:300;', '--cmm-dmt-xtt-d:uppercase;', '--cmm-dmt-xfst-d:italic;', 'has-dmt-xff', 'has-dmt-xfw', 'has-dmt-xtt', 'has-dmt-xfst' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		// “Add” in the window: its own texts on the menu (front.js puts them on the window's button), none when empty.
		$this->assertStringNotContainsString( 'data-dm-add', $html );
		$this->settings( array( 'add_view' => 'button', 'dm_add_text' => 'Legg i kurven', 'dm_add_added_text' => 'I kurven' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( ' data-dm-add="Legg i kurven" data-dm-added="I kurven"', $html );
		$this->settings( array( 'dm_add_text' => '', 'dm_add_added_text' => 'I kurven' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'data-dm-add=', $html );
		$this->assertStringContainsString( ' data-dm-added="I kurven"', $html );
		$s = CMM_Admin::sanitize_settings( array( 'dm_name_weight' => array( 'd' => '900', 't' => '600', 'm' => '' ), 'dm_text_size' => array( 'd' => '5', 't' => 'x', 'm' => '14' ), 'dm_name_font' => 'other', 'dm_price_font' => 'x', 'dm_price_color' => 'nope' ) );
		$this->assertSame( '', $s['dm_price_font'] );
		$this->assertSame( array( 'd' => '', 't' => '600', 'm' => '' ), $s['dm_name_weight'] );
		$this->assertSame( array( 'd' => '10', 't' => '', 'm' => '14' ), $s['dm_text_size'] );
		$this->assertSame( array( '', '' ), array( $s['dm_name_font'], $s['dm_price_color'] ) );
	}

	public function test_dish_window_photo_on_each_screen() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal', 'dm_show_images' => array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--no-images-m', $html );
		$this->assertStringNotContainsString( 'cmm-dm--no-images-d', $html );
		$this->assertStringNotContainsString( 'cmm-dm--no-images ', $html );
		// Off everywhere (one value from before too): none at all.
		$this->settings( array( 'dm_show_images' => 0 ) );
		$this->assertStringContainsString( 'cmm-dm--no-images ', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), CMM_Admin::sanitize_settings( array( 'dm_show_images' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) )['dm_show_images'] );
	}

	public function test_dish_window_dots_between_the_name_and_the_price() {
		$m = $this->ids['menu'];
		// Off by default: none.
		$this->settings( array( 'dish_click' => 'modal' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-dm--ld-', $html );
		$this->assertStringNotContainsString( '--cmm-dmld-', $html );
		// On the computer and tablet (a phone empty: as the tablet), their look.
		$this->settings( array( 'dm_leader' => array( 'd' => 1, 't' => '', 'm' => 0 ), 'dm_leader_style' => 'dashed', 'dm_leader_width' => '9', 'dm_leader_color' => '#abcdef', 'dm_leader_pos' => 'middle' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--ld-d cmm-dm--ld-t cmm-dm--ld-middle', $html );
		$this->assertDoesNotMatchRegularExpression( '/cmm-dm--ld-m(?!iddle)/', $html );
		$this->assertStringContainsString( '--cmm-dmld-c:#abcdef;--cmm-dmld-w:4px;--cmm-dmld-s:dashed;', $html );
		$s = CMM_Admin::sanitize_settings( array( 'dm_leader' => array( 'd' => '0', 't' => '1', 'm' => '' ), 'dm_leader_style' => 'wavy', 'dm_leader_pos' => 'x', 'dm_leader_width' => 'a' ) );
		$this->assertSame( array( 'd' => 0, 't' => 1, 'm' => 1 ), $s['dm_leader'] );
		$this->assertSame( array( '', '', '' ), array( $s['dm_leader_style'], $s['dm_leader_pos'], $s['dm_leader_width'] ) );
	}

	public function test_dish_window_buttons_as_wide_as_the_window() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal' ) );
		$this->assertStringNotContainsString( 'cmm-dm--bf-', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_btn_full' => array( 'd' => 0, 't' => 1, 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--bf-t cmm-dm--bf-m', $html, 'The switches from before; an empty phone: as the tablet.' );
		$this->assertStringNotContainsString( 'cmm-dm--bf-d', $html );
		// Now a list on each screen, as the complex menu's buttons: '' | auto | full.
		$this->assertSame( array( 'd' => 'full', 't' => 'auto', 'm' => '' ), CMM_Admin::sanitize_settings( array( 'dm_btn_full' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) )['dm_btn_full'] );
		$this->settings( array( 'dm_btn_full' => array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--bf-d', $html );
		$this->assertStringNotContainsString( 'cmm-dm--bf-t', $html );
		$this->assertStringNotContainsString( 'cmm-dm--bf-m', $html, 'An empty phone: as the tablet (Default).' );
	}

	public function test_dish_window_background_is_in_its_style() {
		$m = $this->ids['menu'];
		// The background in its style, no switch: set – on; a switch saved off before – what was set then is not taken.
		$this->settings( array( 'dish_click' => 'modal', 'dm_box' => '', 'dm_bg' => '#123456' ) );
		$this->assertStringContainsString( '#123456', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_box' => 0 ) );
		$this->assertStringNotContainsString( '#123456', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_box' => 1, 'dm_bg' => '#123456' ) );
		$this->assertStringContainsString( '#123456', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// “×”: on by default; off – no button (closed by a click beside the window or Esc).
		$this->assertStringNotContainsString( 'no-dm-close', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_close_btn' => 0 ) );
		$this->assertMatchesRegularExpression( '/data-dm-class="[^"]*no-dm-close/', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-dmodal.no-dm-close .cmm-dmodal__close { display: none; }', $css );
		$this->assertStringContainsString( "no-dm-close') === -1 ?", file_get_contents( CMM_DIR . 'assets/front.js' ), 'No “×”: the window itself gets the focus.' );
	}

	public function test_dish_card_shadow_is_in_its_style() {
		$m = $this->ids['menu'];
		// No switch: on with a shadow; a switch saved off before – what was set then is not taken; saved on: kept.
		$this->settings( array( 'dish_box' => '', 'dish_shadow' => 1 ) );
		$this->assertStringContainsString( 'has-dish-sh', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dish_box' => 0 ) );
		$this->assertStringNotContainsString( 'has-dish-sh', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( '', 0 ), array( cmm_settings()['dish_box'], cmm_settings()['dish_shadow'] ) );
		$this->settings( array( 'dish_box' => 1, 'dish_shadow' => 1 ) );
		$this->assertStringContainsString( 'has-dish-sh', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dish_box' => '', 'dish_shadow' => 0 ) );
		// A border on some screen: its own number, else the greyed one it takes (the preset's), the larger screen's.
		$none = array( '', '', '', '' );
		$this->assertFalse( cmm_box_has( array( 'd' => $none, 't' => $none, 'm' => $none ) ) );
		$this->assertTrue( cmm_box_has( array( 'd' => $none, 't' => $none, 'm' => $none ), array( 0, 0, 1, 0 ) ), 'Lines: the preset’s line.' );
		$this->assertFalse( cmm_box_has( array( 'd' => array( '0', '0', '0', '0' ), 't' => $none, 'm' => $none ), array( 0, 0, 1, 0 ) ), 'Its own 0 over the preset’s.' );
		$this->assertTrue( cmm_box_has( array( 'd' => $none, 't' => $none, 'm' => array( '', '2', '', '' ) ) ) );
	}

	public function test_card_button_as_the_dish_windows() {
		$m = $this->ids['menu'];
		// Nothing set: “Add” alone, as before.
		$html = $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" );
		foreach ( array( 'cmm-dish__qty', 'cmm-dish__cart', 'cmm--bf-' ) as $no ) {
			$this->assertStringNotContainsString( $no, $html, $no );
		}
		// − 1 + before “Add” (from its least), “Cart” after it, the width on the screens chosen.
		$this->settings( array( 'card_qty' => 1, 'cart_enabled' => 1, 'cart_card_button' => 1, 'card_btn_full' => array( 'd' => 0, 't' => 1, 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" );
		$this->assertMatchesRegularExpression( '#<div class="cmm-stepper cmm-dish__qty"><button type="button" class="cmm-step" data-card-q="-1"[^>]*>.*?<input type="number" class="cmm-input" min="1" step="1" value="1"#s', $html );
		$this->assertMatchesRegularExpression( '#cmm-dish__qty">.*?</div><button type="button" class="cmm-btn cmm-btn--primary cmm-add"#s', $html, '− 1 + before “Add”.' );
		$this->assertStringContainsString( 'cmm--bf-t cmm--bf-m', $html, 'An empty phone: as the tablet.' );
		$this->assertStringNotContainsString( 'cmm--bf-d', $html );
		if ( CMM_Cart::active() ) {
			$this->assertMatchesRegularExpression( '#<button type="button" class="cmm-btn cmm-dish__cart" data-cmm-open><span class="cmm-dish__cartico" aria-hidden="true"><svg #', $html );
			$this->settings( array( 'card_cart_icon' => 0 ) );
			$this->assertStringContainsString( 'class="cmm-btn cmm-dish__cart" data-cmm-open>Cart</button>', $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" ) );
		}
		// With the round “+” on the photo: no text button, so none of it (a dish without a photo: “Add” alone).
		$this->settings( array( 'list_plus' => 1 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" );
		foreach ( array( 'cmm-dish__qty', 'cmm-dish__cart', 'cmm--bf-' ) as $no ) {
			$this->assertStringNotContainsString( $no, $html, 'With the “+”: ' . $no );
		}
		$s = CMM_Admin::sanitize_settings( array( 'card_qty' => '1', 'card_btn_full' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertSame( array( 1, 0, 0, array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ), array( $s['card_qty'], $s['cart_card_button'], $s['card_cart_icon'], $s['card_btn_full'] ), 'The width now a list, as the dish window’s; the switches from before kept.' );
	}

	public function test_dish_window_cart_button_icon() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal', 'cart_enabled' => 1, 'cart_dm_button' => 1 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		if ( false === strpos( $html, 'data-dm-cart=' ) ) {
			$this->markTestSkipped( 'The cart is not on in this setup.' );
		}
		// On by default: the cart icon of the website (the standard one: its SVG).
		$this->assertMatchesRegularExpression( '/data-dm-cart-icon="&lt;svg [^"]+"/', $html );
		// Off: the text only.
		$this->settings( array( 'dm_cart_icon' => 0 ) );
		$this->assertStringNotContainsString( 'data-dm-cart-icon=', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( 1, 0 ), array( CMM_Admin::sanitize_settings( array( 'dm_cart_icon' => '1' ) )['dm_cart_icon'], CMM_Admin::sanitize_settings( array() )['dm_cart_icon'] ) );
	}

	public function test_dish_window_on_a_phone() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal' ) );
		$this->assertStringContainsString( 'cmm-dmodal--phone-sheet', $this->sc( "[cmm_menu id=\"$m\"]" ), 'From the bottom: the standard.' );
		foreach ( array( 'center', 'full' ) as $how ) {
			$this->settings( array( 'dm_phone' => $how ) );
			$this->assertStringContainsString( 'cmm-dmodal--phone-' . $how, $this->sc( "[cmm_menu id=\"$m\"]" ) );
			$this->assertSame( $how, CMM_Admin::sanitize_settings( array( 'dm_phone' => $how ) )['dm_phone'] );
		}
		$this->assertSame( 'sheet', CMM_Admin::sanitize_settings( array( 'dm_phone' => 'nope' ) )['dm_phone'] );
	}
}
