<?php
/**
 * Settings of a complex menu, the pictures and blocks of the categories, the sheet parts (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminComplexCategoryTest extends RMM_Admin_TestCase {

	public function test_complex_menu_settings_in_the_new_look() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Style of the complex menu (Block first, no switch), Style of the dish cards in tabs (Block first) with their fonts (Default).
		$this->assertStringNotContainsString( 'name="s[fxcatbox_box]"', $html );
		$this->assertStringNotContainsString( 'Content of the complex menu', $html );
		$this->assertStringNotContainsString( 'Content of the dishes', $html );
		$fx = substr( $html, strpos( $html, 'id="cmm-subpanel-fixed"' ) );
		$fx = substr( $fx, 0, strpos( $fx, 'id="cmm-subpanel-cart"' ) );
		$at = -1;
		foreach ( array( 'cmm-fxpreset', '>Style of the complex menu <span', 'id="cmm-fxm-block-tab"', 'id="cmm-fxm-img-tab"', 'id="cmm-fxm-price-tab"', '<div role="tabpanel" id="cmm-fxm-block" aria-labelledby="cmm-fxm-block-tab">', '<div class="cmm-card cmm-catbox">', 'name="s[fxcatbox_margin][d][0]"', 'name="s[fxcatbox_shadow]"', 'id="cmm-fxm-img" aria-labelledby="cmm-fxm-img-tab" hidden>', '>Style of the dish cards <span', 'id="cmm-fxc-block-tab"', 'id="cmm-fxc-photo-tab"', '<div role="tabpanel" id="cmm-fxc-block" aria-labelledby="cmm-fxc-block-tab">', '<div class="cmm-card cmm-dishbox" data-p="fxd">', 'cmm-blockstates">Block', 'name="s[fxd_margin][d][0]"', 'name="s[fxd_bg]"', 'name="s[fxd_bg_hover]"', 'name="s[fxd_border_style]"', 'name="s[fxd_bcolor_hover]"', 'name="s[fxd_shadow]"', '<div role="tabpanel" id="cmm-fxc-photo" aria-labelledby="cmm-fxc-photo-tab" hidden>' ) as $part ) {
			$pos = strpos( $fx, $part );
			$this->assertGreaterThan( $at, (int) $pos, $part );
			$at = (int) $pos;
		}
		$this->assertSame( 1, substr_count( $fx, '<div class="cmm-card cmm-catbox">' ), 'The sheet\'s block only in its tab.' );
		foreach ( array( 'id="cmm-fxc-name-tab"', 'name="s[type_fxname_size][d]"', 'name="s[type_fxprice_weight][d]"', 'name="s[type_fxdesc_line][d]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$this->assertMatchesRegularExpression( '/name="s\[type_fxname_weight\]\[d\]".*?<option value=""[^>]*>Default/s', $html );
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array() )['fx_box'] );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'fx_box' => '1' ) )['fx_box'] );
		// Price and ordering: the block's alignment, the price's font, the button's text, width and look; no Price tab in the dishes'.
		foreach ( array( 'name="s[fx_place][m]"', 'name="s[fx_align][t]"', 'name="s[fx_btn_text]"', 'name="s[fx_btn_width][d]"', 'name="s[fx_btn_style]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$this->assertStringNotContainsString( 'id="cmm-fxc-price-tab"', $html );
		$this->assertMatchesRegularExpression( '/class="cmm-card cmm-fxcontent".*name="s\[type_fxprice_weight\]\[d\]".*name="s\[fx_btn_text\]"/s', $html );
		// The place, the alignment and the width on each screen: Default on a tablet / phone only as “default” / “auto”; one value from before: the computer's.
		$this->assertMatchesRegularExpression( '/name="s\[fx_align\]\[d\]"(?:(?!<\/select>).)*<option value=""[^>]*>Default(?:(?!<\/select>).)*<\/select>/s', $html );
		$this->assertMatchesRegularExpression( '/name="s\[fx_align\]\[m\]"(?:(?!<\/select>).)*<option value="default"/s', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="s\[fx_align\]\[d\]"(?:(?!<\/select>).)*<option value="default"/s', $html );
		$this->assertMatchesRegularExpression( '/name="s\[fx_pick_full\]\[t\]"(?:(?!<\/select>).)*<option value="auto"[^>]*>Default(?:(?!<\/select>).)*<option value="full"/s', $html, '“Choose”: a list, as “Add the menu”.' );
		$this->assertStringNotContainsString( 'type="checkbox" name="s[fx_pick_full]', $html );
		$out = CMM_Admin::sanitize_settings( array( 'fx_align' => 'center', 'fx_btn_text' => ' <b>Order</b> ', 'fx_btn_width' => 'full', 'fx_btn_style' => 'outline' ) );
		$this->assertSame( array( array( 'd' => 'center', 't' => '', 'm' => '' ), 'Order', array( 'd' => 'full', 't' => '', 'm' => '' ), 'outline' ), array( $out['fx_align'], $out['fx_btn_text'], $out['fx_btn_width'], $out['fx_btn_style'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_place' => array( 'd' => 'x', 't' => 'sticky', 'm' => 'x' ), 'fx_align' => array( 'd' => 'default', 't' => 'right', 'm' => 'default' ), 'fx_btn_width' => array( 'd' => 'auto', 't' => 'full', 'm' => 'auto' ) ) );
		$this->assertSame( array( 'd' => 'bottom', 't' => 'sticky', 'm' => '' ), $out['fx_place'] );
		$this->assertSame( array( 'd' => '', 't' => 'right', 'm' => 'default' ), $out['fx_align'] );
		$this->assertSame( array( 'd' => '', 't' => 'full', 'm' => 'auto' ), $out['fx_btn_width'] );
		$this->assertSame( array( 'd' => 'top', 't' => '', 'm' => '' ), CMM_Admin::sanitize_settings( array( 'fx_place' => 'top' ) )['fx_place'] );
		foreach ( array( 'id="cmm-fx-show-images"', 'name="s[fx_img_pos]"', 'name="s[fx_img][d]"', 'name="s[fx_img_radius][m]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$out = CMM_Admin::sanitize_settings( array( 'fx_img_pos' => 'right', 'fx_img' => array( 'd' => '999', 't' => 'x' ), 'fx_img_radius' => array( 'm' => '12' ), 'fx_ratio_w' => array( 'd' => '4' ), 'fx_ratio_h' => array( 'd' => '3' ) ) );
		$this->assertSame( array( 'right', '300', '', '12', '4', '3' ), array( $out['fx_img_pos'], (string) $out['fx_img']['d'], (string) $out['fx_img']['t'], (string) $out['fx_img_radius']['m'], $out['fx_ratio_w']['d'], $out['fx_ratio_h']['d'] ) );
		// Content of the dishes → Name, Text: as the dish cards' (Default: theirs).
		foreach ( array( 'name="s[fx_desc_lines]"', 'name="s[fx_icon_cards]"', 'name="s[type_fxname_color]"', 'name="s[type_fxdesc_color]"', 'name="s[type_fxdesc_size][d]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		// The description and the price: the whole set of a text, as the name (the price its colour too).
		foreach ( array( 'name="s[type_fxdesc_font]"', 'name="s[type_fxdesc_weight][d]"', 'name="s[type_fxdesc_transform][d]"', 'name="s[type_fxdesc_style][d]"', 'name="s[type_fxprice_color]"', 'name="s[type_desc_font]"', 'name="s[type_desc_style][d]"', 'name="s[dm_text_font]"', 'name="s[dm_text_weight][d]"', 'name="s[dm_text_transform][d]"', 'name="s[dm_text_style][d]"', 'name="s[tabs_line][d]"', 'name="s[chips_line][d]"', 'name="s[filt_line][d]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$r = CMM_Admin::sanitize_settings( array( 'type_fxprice_color' => '#123456', 'dm_text_font' => 'main', 'tabs_line' => array( 'd' => '5', 't' => '1.3', 'm' => 'x' ) ) );
		$this->assertSame( array( '#123456', 'main' ), array( $r['type_fxprice_color'], $r['dm_text_font'] ) );
		$this->assertSame( array( 3, 1.3, '' ), array( $r['tabs_line']['d'], $r['tabs_line']['t'], $r['tabs_line']['m'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_desc_lines' => '0', 'fx_icon_cards' => 'icon', 'type_fxname_color' => '#112233' ) );
		$this->assertSame( array( '0', 'icon', '#112233' ), array( $out['fx_desc_lines'], $out['fx_icon_cards'], $out['type_fxname_color'] ) );
		foreach ( array( 'id="cmm-fxc-button-tab"', 'class="cmm-fxpick-plus" name="s[fx_pick_plus]"', 'class="cmm-dcc-dep cmm-fxpick-text"', 'name="s[fx_pick_text]"', 'name="s[fx_pick_on_text]"', 'name="s[fx_pick_style]"', 'name="s[fx_pick_full][t]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$out = CMM_Admin::sanitize_settings( array( 'fx_pick_text' => ' <i>Pick</i> ', 'fx_pick_style' => 'primary', 'fx_pick_full' => array( 'd' => 'full', 't' => 'auto', 'm' => 'x' ) ) );
		$this->assertSame( array( 'Pick', '', 'primary', array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ), array( $out['fx_pick_text'], $out['fx_pick_on_text'], $out['fx_pick_style'], $out['fx_pick_full'] ) );
		// The switches from before: the computer's, then a tablet / phone only where it differs.
		$this->assertSame( array( 'd' => 'full', 't' => '', 'm' => 'auto' ), cmm_dev_width_values( array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		$this->assertSame( array( 'd' => '', 't' => '', 'm' => 'full' ), CMM_Admin::sanitize_settings( array( 'fx_pick_full' => array( 'd' => '0', 't' => '0', 'm' => '1' ) ) )['fx_pick_full'] );
		$this->assertSame( array( 'd' => false, 't' => true, 'm' => true ), cmm_dev_full( array( 'd' => '', 't' => 'full', 'm' => '' ) ) );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'fx_pick_style' => 'x' ) )['fx_pick_style'] );
		$this->assertSame( array( 1, 0 ), array( CMM_Admin::sanitize_settings( array( 'fx_pick_plus' => '1' ) )['fx_pick_plus'], CMM_Admin::sanitize_settings( array() )['fx_pick_plus'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_desc_lines' => '9', 'fx_icon_cards' => 'x' ) );
		$this->assertSame( array( '', '' ), array( $out['fx_desc_lines'], $out['fx_icon_cards'] ) );
		$out = CMM_Admin::sanitize_settings( array( 'fx_align' => 'x', 'fx_btn_width' => 'x', 'fx_btn_style' => 'x' ) );
		$none = array( 'd' => '', 't' => '', 'm' => '' );
		$this->assertSame( array( $none, '', $none, '' ), array( $out['fx_align'], $out['fx_btn_text'], $out['fx_btn_width'], $out['fx_btn_style'] ) );
	}

	public function test_complex_menu_without_presets_and_the_menus_ornament() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// No presets: its photo, name, description and price tabs always on; its block's style.
		$this->assertStringNotContainsString( 'name="s[fx_layout]"', $html );
		$this->assertStringNotContainsString( 'cmm-fx-notcat', $html );
		foreach ( array( 'img', 'title', 'desc', 'price' ) as $tab ) {
			$this->assertMatchesRegularExpression( '/id="cmm-fxm-' . $tab . '-tab"[^>]*>/', $html );
			$this->assertDoesNotMatchRegularExpression( '/id="cmm-fxm-' . $tab . '-tab"[^>]*disabled/', $html, $tab );
		}
		foreach ( array( 'fxcatimg_show', 'fxcattitle_show', 'fxcatdesc_show', 'fxcatimg_lift', 'fxcattitle_orn_len' ) as $k ) {
			$this->assertStringContainsString( 'name="s[' . $k . '][d]"', $html, $k );
		}
		foreach ( array( 'fxcatbox_inner_on', 'fxcatbox_bg', 'fxcatbox_shadow', 'type_fxcat_font', 'type_fxcatdesc_font' ) as $k ) {
			$this->assertStringContainsString( 'name="s[' . $k . ']"', $html, $k );
		}
		// The ornament over the menu's name: as the categories', without their number.
		foreach ( array( 'name="s[menutitle_orn_on]"', 'name="s[menutitle_ornament]"', 'name="s[menutitle_orn_len][d]"', 'name="s[menutitle_orn_align][m]"', 'name="s[menutitle_ornament_color]"' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		$this->assertMatchesRegularExpression( '/id="cmm-menutitle-ornament"[^>]*>\s*<option value="diamond"/', $html, 'The menu: no number.' );
		$this->assertMatchesRegularExpression( '/id="cmm-cattitle-ornament"[^>]*>\s*<option value="number"/', $html, 'The categories: their number.' );
		$this->assertMatchesRegularExpression( '/id="cmm-fxcattitle-ornament"[^>]*>\s*<option value="number"/', $html, 'The complex menu’s name: as before.' );
		$d = cmm_default_settings();
		$this->assertSame( array( '', 'N°', '' ), array( $d['menutitle_ornament'], $d['menutitle_ornament_text'], $d['menutitle_orn_on'] ) );
		$this->assertArrayNotHasKey( 'fx_layout', $d );
		$out = CMM_Admin::sanitize_settings( array( 'fx_layout' => 'card', 'menutitle_orn_on' => '1', 'menutitle_ornament' => 'line', 'menutitle_orn_len' => array( 'd' => '9999', 'm' => '40' ), 'menutitle_orn_align' => array( 'd' => 'center', 't' => 'x' ), 'fxcattitle_ornament' => 'diamond', 'fxcatbox_inner' => '12' ) );
		$this->assertSame( array( 1, 'line', 'center', '' ), array( $out['menutitle_orn_on'], $out['menutitle_ornament'], $out['menutitle_orn_align']['d'], $out['menutitle_orn_align']['t'] ) );
		$this->assertSame( '40', $out['menutitle_orn_len']['m'] );
		$this->assertSame( array( 'diamond', '12' ), array( $out['fxcattitle_ornament'], $out['fxcatbox_inner'] ) );
		$this->assertArrayNotHasKey( 'fx_layout', $out );
		$this->assertSame( 'diamond', CMM_Admin::sanitize_settings( array( 'cattitle_ornament' => 'diamond' ) )['cattitle_ornament'] );
	}

	/**
	 * A backup from 1.12 (catecom.no): the complex menu's ornament saved '' (none), its switch not saved yet (on by default).
	 * The website shows none, so the page shows the switch off – saving the page unchanged must not add “number”.
	 */
	public function test_ornament_without_a_kind_from_a_backup_stays_off() {
		update_option( 'cmm_settings', array( 'fxcattitle_ornament' => '' ) );
		$this->assertSame( array( 1, '' ), array( cmm_settings()['fxcattitle_orn_on'], cmm_settings()['fxcattitle_ornament'] ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#name="s\[fxcattitle_orn_on\]" value="1" > Ornament#', $html, 'Off, as on the website.' );
		update_option( 'cmm_settings', array( 'fxcattitle_ornament' => 'line' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#name="s\[fxcattitle_orn_on\]" value="1"  checked=\'checked\'> Ornament#', $html, 'A kind chosen: on.' );
	}

	public function test_picture_of_a_category_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'catimg_show', 'catimg_ratio_w', 'catimg_ratio_h', 'catimg_lift', 'catdesc_show' ) as $k ) {
			foreach ( array( 'd', 't', 'm' ) as $dev ) {
				$this->assertStringContainsString( 'name="s[' . $k . '][' . $dev . ']"', $html, $k );
			}
		}
		// The switch in the title, the settings under it; the box behind its own switch (off: nothing set).
		$this->assertStringContainsString( '<input type="checkbox" class="cmm-ci-show" name="s[catimg_show][d]" value="1"', $html );
		$this->assertStringContainsString( '<div class="cmm-ci-more">', $html );
		// Its style: no switch (on when set), as a menu's photo; a complex menu keeps its own.
		$this->assertStringNotContainsString( 'name="s[catimg_box]"', $html );
		$this->assertStringNotContainsString( 'name="s[fxcatimg_box]"', $html, 'Nor the complex menu\'s.' );
		// As the other styles: its border's style and colour greyed with no border, its shadow inside.
		$ci = substr( $html, strpos( $html, 'id="cmm-csub-img"' ) );
		$ci = substr( $ci, strpos( $ci, '<div class="cmm-ci-box">' ) );
		$ci = substr( $ci, 0, strpos( $ci, 'id="cmm-csub-title"' ) );
		$this->assertSame( 2, substr_count( $ci, 'cmm-bdep is-off' ) );
		$this->assertLessThan( strpos( $ci, 'Border-color' ), strpos( $ci, 'Border-style' ) );
		$this->assertMatchesRegularExpression( '#^<div class="cmm-ci-box">\s*<div class="cmm-boxset__more">#', $ci );
		$in = substr( $ci, strpos( $ci, '<div class="cmm-boxset__more">' ) );
		$in = substr( $in, 0, strpos( $in, '<div class="cmm-mi-shadow">' ) );
		$this->assertGreaterThan( 0, substr_count( $in, '<div' ) - substr_count( $in, '</div>' ), 'The shadow in the style (its fields still open).' );
		$this->assertStringContainsString( 'data-prefix="catimg"', $html );
		$this->assertStringContainsString( 'placeholder="13"', $html, 'The space under it as now, greyed.' );
		$this->assertStringContainsString( 'name="s[catimg_bs]"', $html );
		$this->assertStringContainsString( 'name="s[catimg_shadow]"', $html );
		$this->assertStringContainsString( 'name="s[catimg_border_color]"', $html );
		$this->assertStringNotContainsString( 'name="s[catimg_ratio][d]"', $html );

		$_POST['s']           = array(
			'catimg_show'         => array( 'd' => '0', 't' => '1', 'm' => '' ),
			'catimg_ratio_w'      => array( 'd' => '99', 't' => '3', 'm' => '' ),
			'catimg_ratio_h'      => array( 'd' => '2', 't' => '', 'm' => '' ),
			'catimg_box'          => '1',
			'catimg_radius'       => array( 'd' => array( '40', '500', '4000', 'x' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
			'catimg_radius_link'  => '',
			'catimg_border'       => array( 'd' => array( '5000', '', '', '' ) ),
			'catimg_margin'       => array( 'd' => array( '120', '', '', '' ) ),
			'catimg_border_link'  => '1',
			'catimg_bs'           => 'dashed',
			'catimg_border_color' => 'red;}',
			'catimg_shadow'       => '1',
			'catimg_shadow_blur'  => '999',
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '0', 't' => '1', 'm' => '' ), $s['catimg_show'] );
		$this->assertSame( array( 'd' => '50', 't' => '', 'm' => '' ), $s['catimg_ratio_w'], 'Both numbers or none; at most 50.' );
		$this->assertSame( array( 'd' => '2', 't' => '', 'm' => '' ), $s['catimg_ratio_h'] );
		$this->assertSame( '', $s['catimg_box'], 'No switch any more: on when set.' );
		$this->assertSame( array( 40, 500, 999, 0 ), array_map( 'intval', $s['catimg_radius']['d'] ), 'Corners at most 999px (a pill).' );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['catimg_border']['d'] ), 'A border at most 999px, the four together.' );
		$this->assertSame( 120, (int) $s['catimg_margin']['d'][0] );
		$this->assertSame( 'dashed', $s['catimg_bs'] );
		$this->assertSame( '', $s['catimg_border_color'] );
		$this->assertSame( array( 1, 100 ), array( $s['catimg_shadow'], $s['catimg_shadow_blur'] ) );
		$this->assertArrayNotHasKey( 'catimg_ratio', $s );
		$this->assertTrue( cmm_catimg_box_on( cmm_settings() ) );

		// A backup from before: the list of proportions as numbers on each screen; its box kept, its switch on (a number set).
		$_POST['s'] = array(
			'catimg_ratio'   => array( 'd' => 'auto', 't' => 'custom', 'm' => '1/1' ),
			'catimg_ratio_w' => '5',
			'catimg_ratio_h' => '2',
			'catimg_border'  => array( 'd' => array( '1', '3', '1', '1' ) ),
		);
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '', 't' => '5', 'm' => '1' ), $s['catimg_ratio_w'], 'As the picture: 16 : 9 now; own: its numbers.' );
		$this->assertSame( array( 'd' => '', 't' => '2', 'm' => '1' ), $s['catimg_ratio_h'] );
		$this->assertSame( '', $s['catimg_box'], 'Not chosen yet.' );
		$this->assertSame( array( 1, 3, 1, 1 ), array_map( 'intval', $s['catimg_border']['d'] ) );
		$this->assertTrue( cmm_box_on( $s, 'catimg' ), 'Saved before the switch: on, as a number is set.' );
		// A switch sent off (an old form): not kept – what is set is used.
		$_POST['s'] = array( 'catimg_box' => '0', 'catimg_border' => array( 'd' => array( '1', '3', '1', '1' ) ) );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertTrue( cmm_box_on( get_option( 'cmm_settings' ), 'catimg' ) );
	}

	public function test_category_buttons_with_a_picture_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// As the menus' tabs: buttons or pictures; the picture of the buttons: Content of the category tabs → Photo, on each screen.
		$this->assertStringNotContainsString( 'class="cmm-cat-view" name="s[cat_view]" value="chips"', $html );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[catnav_pics][' . $dev . ']"', $html );
		}
		$this->assertStringContainsString( 'name="s[cat_chip_shape][t]"', $html );

		$save = function ( $values ) {
			$_POST                = array( 's' => $values );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		// “Buttons with a picture” from before (one number, one shape): buttons with Image on, the computer's.
		$s = $save( array( 'cat_view' => 'chips', 'cat_chip_img' => '40', 'cat_chip_shape' => 'rounded' ) );
		$this->assertSame( array( 'buttons', array( 'd' => 1, 't' => 1, 'm' => 1 ), 40, 'rounded' ), array( $s['cat_view'], $s['catnav_pics'], $s['cat_chip_img']['d'], $s['cat_chip_shape']['d'] ) );
		$s = $save( array( 'cat_view' => 'buttons', 'catnav_pics' => '1', 'cat_chip_img' => array( 'd' => '5', 't' => '99', 'm' => '' ), 'cat_chip_shape' => array( 'd' => 'star', 't' => 'rounded', 'm' => '' ) ) );
		$this->assertSame( array( array( 'd' => 20, 't' => 64, 'm' => '' ), array( 'd' => 'round', 't' => 'rounded', 'm' => '' ) ), array( $s['cat_chip_img'], $s['cat_chip_shape'] ) );
		$s = $save( array( 'cat_view' => 'buttons', 'cat_chip_img' => array( 'd' => 'x' ) ) );
		$this->assertSame( array( 32, array( 'd' => 0, 't' => 0, 'm' => 0 ) ), array( $s['cat_chip_img']['d'], $s['catnav_pics'] ) );
		// On each screen: an empty tablet / phone as the larger screen.
		$s = $save( array( 'cat_view' => 'buttons', 'catnav_pics' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['catnav_pics'] );
		// No “Copy from the menu pictures” any more: the choice stays as sent.
		$_POST                = array( 's' => array( 'cat_view' => 'chips' ), 'cats_copy' => '1' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 'buttons', get_option( 'cmm_settings' )['cat_view'] );
	}

	public function test_sheet_parts_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 's[catimg_lift][d]', 's[cattitle_ornament]', 's[cattitle_ornament_text]', 's[catbox_inner]', 's[catbox_inner_width]', 's[list_divider]', 's[add_view]', 's[add_text]', 's[add_added_text]', 's[type_cat_style][d]', 's[type_catdesc_style][m]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $html, $name );
		}
		$_POST                = array(
			's' => array(
				'catimg_lift'        => array( 'd' => '5000', 't' => 'x', 'm' => '40' ),
				'cattitle_ornament'  => 'stars',
				'catbox_inner'       => '-5',
				'catbox_inner_width' => '50',
				'list_divider'       => '1',
				'add_view'           => 'link',
				'add_text'           => '<b>Bestill</b>',
				'list_leader_width'  => '9',
				'list_leader_style'  => 'wavy',
				'list_leader_color'  => '#c8b8a2',
				'type_cat_style'     => array( 'd' => 'italic', 't' => 'oblique', 'm' => '' ),
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '999', 't' => '', 'm' => '40' ), $s['catimg_lift'] );
		$this->assertSame( array( '', '', 10, 1, 'link', 'Bestill' ), array( $s['cattitle_ornament'], $s['catbox_inner'], $s['catbox_inner_width'], $s['list_divider'], $s['add_view'], $s['add_text'] ) );
		$this->assertSame( '', $s['catbox_inner_on'], 'Not posted (a backup from before): on while a distance is set.' );
		// The inner line: its own switch (a hidden 0 first), its fields hidden while off.
		$this->assertMatchesRegularExpression( '#<div class="cmm-cb-inner">\s*<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s\[catbox_inner_on\]" value="0"><input type="checkbox" class="cmm-cbi-on" name="s\[catbox_inner_on\]" value="1" > Inner line</label>#', $html );
		$this->assertStringContainsString( '<div class="cmm-cbi__more cmm-sizegrid cmm-sizegrid--4" hidden>', $html );
		$this->assertStringContainsString( 'name="s[catbox_bs]"', $html );
		$this->assertSame( array( 'd' => 'italic', 't' => '', 'm' => '' ), $s['type_cat_style'] );
		$this->assertSame( '', $s['cattitle_orn_on'], 'Not posted (a backup from before): on while a kind is chosen.' );
		// The ornament: its own switch (a hidden 0 first), its fields hidden while off; the kind kept.
		$this->assertMatchesRegularExpression( '#<div class="cmm-ct-orn">\s*<h3 class="cmm-label-row"><label class="cmm-boxswitch"><input type="hidden" name="s\[cattitle_orn_on\]" value="0"><input type="checkbox" class="cmm-orn-on" name="s\[cattitle_orn_on\]" value="1" > Ornament</label>#', $html );
		$this->assertStringContainsString( '<div class="cmm-orn__more" hidden>', $html );
		$this->assertStringNotContainsString( '<option value="" ', substr( $html, strpos( $html, 'id="cmm-cattitle-ornament"' ), 300 ), 'No “Nothing”: the switch is.' );
		$this->settings( array( 'cattitle_ornament' => 'diamond' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#name="s\[cattitle_orn_on\]" value="1"  checked=\'checked\'> Ornament#', $html );
		$this->settings( array( 'cattitle_orn_on' => 0 ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<div class="cmm-orn__more" hidden>', $html );
		$this->assertStringContainsString( '<option value="diamond"  selected=\'selected\'>', $html );
		$_POST['s'] = array( 'cattitle_orn_on' => '0', 'cattitle_ornament' => 'diamond' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$o = get_option( 'cmm_settings' );
		$this->assertSame( array( 0, 'diamond' ), array( $o['cattitle_orn_on'], $o['cattitle_ornament'] ) );
		// Its own picture, the lines, the diamond, the number on each screen; the fields of another kind hidden.
		foreach ( array( 'cattitle_orn_pos', 'cattitle_orn_align][t', 'cattitle_orn_len][d', 'cattitle_orn_thick][t', 'cattitle_orn_opacity][m', 'cattitle_orn_size][d', 'cattitle_orn_fsize][d', 'cattitle_orn_h][d', 'cattitle_orn_style', 'cattitle_orn_img', 'menutitle_orn_len][d' ) as $name ) {
			$this->assertStringContainsString( 'name="s[' . $name . ']"', $html, $name );
		}
		$this->assertStringContainsString( '<option value="image" >Own picture between lines</option>', $html );
		$this->assertStringContainsString( '<div class="cmm-orn-for" data-orn="image" hidden>', $html );
		$this->assertStringContainsString( '<div class="cmm-orn-for" data-orn="number diamond">', $html, 'A diamond: its size.' );
		$this->assertStringContainsString( '<div class="cmm-orn-for" data-orn="number" hidden>', $html );
		$_POST['s'] = array(
			'cattitle_ornament'    => 'image',
			'cattitle_orn_img'     => '77',
			'cattitle_orn_style'   => 'wavy',
			'cattitle_orn_len'     => array( 'd' => '9999', 't' => 'x', 'm' => '0' ),
			'cattitle_orn_thick'   => array( 'd' => '0' ),
			'cattitle_orn_opacity' => array( 'd' => '150' ),
		);
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$o = get_option( 'cmm_settings' );
		$this->assertSame( array( 'image', 77, '' ), array( $o['cattitle_ornament'], $o['cattitle_orn_img'], $o['cattitle_orn_style'] ) );
		$this->assertSame( array( 'd' => '600', 't' => '', 'm' => '0' ), $o['cattitle_orn_len'], '0: no lines.' );
		$this->assertSame( array( '1', '100' ), array( $o['cattitle_orn_thick']['d'], $o['cattitle_orn_opacity']['d'] ) );
		$this->assertSame( array( 'd' => '', 't' => '', 'm' => '' ), $o['cattitle_orn_h'] );
		$this->assertSame( array( '4', '', '#c8b8a2' ), array( $s['list_leader_width'], $s['list_leader_style'], $s['list_leader_color'] ) );
	}

	public function test_block_of_a_category_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// As Appearance → Menu: Presets, then Style of a category – its tabs Block (first), Photo, Name, Description.
		$this->assertStringNotContainsString( 'Content of a category', $html );
		$this->assertStringNotContainsString( 'name="s[catbox_box]"', $html, 'No switch: on when set, as the menu\'s.' );
		$this->assertStringNotContainsString( 'name="s[fxcatbox_box]"', $html, 'Nor the complex menu\'s.' );
		$cats = substr( $html, strpos( $html, 'id="cmm-subpanel-cats"' ) );
		$cats = substr( $cats, 0, strpos( $cats, 'id="cmm-subpanel-filters"' ) );
		$this->assertMatchesRegularExpression( '#^id="cmm-subpanel-cats"[^>]*>\s*<div class="cmm-card cmm-catpreset">\s*<h3 class="cmm-label-row">Presets <span class="cmm-tip"#', $cats );
		$at = -1;
		foreach ( array( 'name="s[cat_preset]" value="classic"  checked', 'name="s[cat_preset]" value="side"', 'name="s[cat_preset]" value="top"', '<div class="cmm-card cmm-catcontent">', '<h3 class="cmm-label-row">Style of a category <span', 'id="cmm-ctab-block"', 'id="cmm-ctab-img"', 'id="cmm-ctab-title"', 'id="cmm-ctab-desc"', '<div id="cmm-csub-block" role="tabpanel" aria-labelledby="cmm-ctab-block">', '<div class="cmm-card cmm-catbox">', 'name="s[catbox_margin][d][0]"', '<div id="cmm-csub-img" role="tabpanel" aria-labelledby="cmm-ctab-img" hidden>', 'name="s[catimg_show][d]"', 'name="s[cat_side]"', '<div id="cmm-csub-title" role="tabpanel"', '<div id="cmm-csub-desc" role="tabpanel"' ) as $needle ) {
			$pos = strpos( $cats, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertStringContainsString( 'class="cmm-field cmm-tile-only cmm-menuside" data-tile="s[cat_preset]"', $cats );
		$box = substr( $cats, strpos( $cats, '<div class="cmm-card cmm-catbox">' ) );
		$box = substr( $box, 0, strpos( $box, 'id="cmm-csub-img"' ) );
		$this->assertMatchesRegularExpression( '#^<div class="cmm-card cmm-catbox">\s*<div class="cmm-boxset__more">#', $box, 'Its fields always shown.' );
		$at = array();
		foreach ( array( 'Background-color', 'Border-style', 'Border-color', 'Inner line', 'name="s[catbox_shadow]"' ) as $part ) {
			$at[] = strpos( $box, $part );
		}
		$this->assertSame( $at, array_values( array_filter( $at ) ) );
		$sorted = $at;
		sort( $sorted );
		$this->assertSame( $sorted, $at, 'Background-color, Border-style, Border-color, the inner line, the shadow.' );
		$this->assertSame( 2, substr_count( $box, 'cmm-bdep is-off' ), 'No border: its style and colour greyed.' );
		foreach ( array( 's[catbox_margin][d][0]', 's[catbox_padding][m][0]', 's[catbox_bg]', 's[catbox_border_color]', 's[catbox_shadow]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $box, $name );
		}
		$this->assertStringContainsString( 'data-prefix="catbox"', $box );
		$_POST                = array(
			's' => array(
				'catbox_padding'      => array( 'd' => array( '5000', '', '', '' ) ),
				'catbox_padding_link' => '1',
				'catbox_bg'           => '#fafafa',
				'catbox_border_color' => 'red;}',
				'catbox_shadow'       => '1',
				'cat_preset'          => 'side',
				'cat_side'            => 'right',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['catbox_padding']['d'] ) );
		$this->assertSame( array( '#fafafa', '', 1 ), array( $s['catbox_bg'], $s['catbox_border_color'], $s['catbox_shadow'] ) );
		$this->assertSame( array( '', '', 'side', 'right' ), array( $s['catbox_box'], $s['catimg_box'], $s['cat_preset'], $s['cat_side'] ) );
		$this->assertTrue( cmm_catstyle_on( cmm_settings() ) );
		$out = CMM_Admin::sanitize_settings( array( 'catbox_box' => '1', 'cat_preset' => 'x', 'cat_side' => 'up', 'fxcatbox_box' => '1' ) );
		$this->assertSame( array( '', 'classic', 'left', '' ), array( $out['catbox_box'], $out['cat_preset'], $out['cat_side'], $out['fxcatbox_box'] ) );
	}

	public function test_presets_of_the_complex_menu() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$fx   = substr( $html, strpos( $html, 'id="cmm-subpanel-fixed"' ) );
		$fx   = substr( $fx, 0, strpos( $fx, 'id="cmm-subpanel-cart"' ) );
		// As Menu and Categories: Presets first – Classic (the sheet, as before), Photo at the side, Name above the photo.
		$this->assertMatchesRegularExpression( '#^id="cmm-subpanel-fixed"[^>]*>\s*<div class="cmm-card cmm-fxpreset">\s*<h3 class="cmm-label-row">Presets <span#', $fx );
		foreach ( array( 'classic"  checked', 'side"', 'top"' ) as $v ) {
			$this->assertStringContainsString( 'name="s[fx_preset]" value="' . $v, $fx );
		}
		// The side of the photo in its Photo tab, shown with the presets at the side.
		$this->assertMatchesRegularExpression( '#class="cmm-field cmm-tile-only cmm-menuside" data-tile="s\[fx_preset\]"[^>]* hidden>.*?<select id="cmm-fx-side" name="s\[fx_side\]">#s', $fx );
		$this->settings( array( 'fx_preset' => 'side' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#data-tile="s\[fx_preset\]" data-layouts="[^"]*"><label for="cmm-fx-side"#', $html );
		$this->assertStringContainsString( 'name="s[cat_side]"', $html, 'The categories keep their own.' );
	}

	public function test_place_of_the_dots_and_unsaved_changes() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'name="s[list_leader_pos]"', $html );
		// The settings form asks before leaving with changes (admin-common.js).
		$this->assertMatchesRegularExpression( '/<form [^>]*class="cmm-form" id="cmm-settings-form" data-cmm-unsaved>/', $html );
		// “Save settings”: once, under the sections on the left, for that form.
		$this->assertSame( 1, substr_count( $html, '>Save settings</button>' ) );
		$this->assertMatchesRegularExpression( '#</nav>\s*<div class="cmm-savebar"><button type="submit" form="cmm-settings-form"#', $html );
		foreach ( array( 'top' => 'top', 'middle' => 'middle', 'left' => '' ) as $in => $want ) {
			$_POST                = array( 's' => array( 'list_leader_pos' => $in ) );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			$this->assertSame( $want, get_option( 'cmm_settings' )['list_leader_pos'] );
		}
	}

	public function test_the_preset_type_of_the_grid_cards() {
		// A grid: the name, price and text show the Classic preset's numbers greyed, the lists' empty choice is Default.
		$this->settings( array( 'default_layout' => 'grid' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/name="s\[type_name_size\]\[d\]"[^>]*data-look="18"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[type_price_size\]\[m\]"[^>]*data-look="15"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[type_desc_line\]\[d\]"[^>]*data-look="1.5"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[type_name_weight\]\[d\]".*?<option value=""[^>]*>Default</s', $html );
		// A list: its style's (Restaurant menu: the name 17); its layout's choices Default.
		$this->settings( array( 'default_layout' => 'list', 'list_style' => 'menu' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/name="s\[type_name_size\]\[d\]"[^>]*data-look="17"/', $html );
		$this->assertMatchesRegularExpression( '/name="s\[list_price\]">\s*<option value=""\s+selected=.selected.>Default/', $html );
		$this->assertStringContainsString( 'cmm-list-presets', $html );
		$this->settings( array( 'default_layout' => 'grid' ) );
		$this->assertSame( array( 18, 17, 16 ), array_values( cmm_dish_type_preset( cmm_settings() )['name']['size'] ) );
		$this->assertStringContainsString( '.cmm--grid .cmm-dish__name { font-size: 18px; font-weight: 600; line-height: 1.3; }', (string) file_get_contents( CMM_DIR . 'assets/designs/classic.css' ), 'The same numbers in the design.' );
	}

	public function test_columns_choices_on_each_screen() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// One column / Auto can be chosen on a tablet and a phone too (empty there: as the larger screen).
		$this->assertMatchesRegularExpression( '/name="s\[list_cols\]\[t\]".*?<option value="1"/s', $html );
		$this->assertMatchesRegularExpression( '/name="s\[grid_cols\]\[m\]".*?<option value="auto"/s', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="s\[grid_cols\]\[d\]"[^>]*>(?:(?!<\/select>).)*<option value="auto"/s', $html, 'The computer: Default, no Auto.' );
		$_POST                = array( 's' => array( 'grid_cols' => array( 'd' => 'auto', 't' => 'auto', 'm' => 'x' ), 'list_cols' => array( 'd' => '2', 't' => '1', 'm' => '' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( '', 'auto', '' ), array_values( $s['grid_cols'] ) );
		$this->assertSame( array( '2', '1', '' ), array_values( $s['list_cols'] ) );
	}

	public function test_colour_of_the_prices_settings() {
		$this->assertStringContainsString( 'name="s[type_price_color]"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		foreach ( array( '#b5651d' => '#b5651d', 'red;}' => '' ) as $in => $want ) {
			$_POST                = array( 's' => array( 'type_price_color' => $in ) );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			$this->assertSame( $want, get_option( 'cmm_settings' )['type_price_color'] );
		}
	}
}
