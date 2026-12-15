<?php
/**
 * Settings: the basics, the category parts and the tabs of the categories and filters (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminBasicsTest extends RMM_Admin_TestCase {

	public function test_basics_tab_with_buttons() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Basics first: colours and shape, fonts, buttons in its own tabs.
		$this->assertStringContainsString( 'data-remember="base"', $html );
		$this->assertMatchesRegularExpression( '/data-remember="design">\s*<button[^>]+data-sub="base"/', $html );
		$base = substr( $html, strpos( $html, 'id="cmm-subpanel-base"' ) );
		$base = substr( $base, 0, strpos( $base, 'id="cmm-subpanel-menus"' ) );
		foreach ( array( 's[accent_color]', 's[radius]', 's[font_family]', 's[btn1_bg]', 's[btn1_bg_hover]', 's[btn2_color_active]', 's[btn1_size][d]', 's[btn2_radius][m][0]', 's[btn1_padding][t][1]', 's[btn1_border][d][3]', 's[btn1_radius_link]', 's[btn1_padding_unit][1]', 's[btn1_font]', 's[btn2_letter][d]', 's[btn2_shadow]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $base, $name );
		}
		// The frame as the cart's (its sides, the space in it, the corners), no space around a button; the old fields gone.
		foreach ( array( 'btn1_pad_', 'btn2_pad_', 's[btn1_margin]', 's[btn2_margin_link]' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $base, $gone );
		}
		$this->assertSame( 2, substr_count( $base, 'cmm-bm cmm-bm--nomargin' ) );
		// Two tabs: Style of the button (the frame always, its empty numbers greyed – no Default / Custom) and Image.
		$this->assertStringNotContainsString( 'cmm-btnframe-pick', $base );
		$this->assertStringNotContainsString( 'name="s[btn1_frame]"', $base );
		$this->assertSame( 2, substr_count( $base, '<div class="cmm-btnframe">' ) );
		foreach ( array( 'btn1', 'btn2' ) as $p ) {
			$this->assertMatchesRegularExpression( '#data-remember="cmm-' . $p . 'tabs">\s*<button[^>]+id="cmm-' . $p . 'tab-style"[^>]*>Style of the button</button>\s*<button[^>]+id="cmm-' . $p . 'tab-img"[^>]*>Image</button>#', $base );
			$img = substr( $base, strpos( $base, 'id="cmm-' . $p . 'sub-img"' ) );
			$img = substr( $img, 0, strpos( $img, '</h3>' ) + 2000 );
			foreach ( array( 's[' . $p . '_icon_on][d]', 's[' . $p . '_icon]', 's[' . $p . '_icon_pos][d]', 's[' . $p . '_icon_size][d]', 's[' . $p . '_icon_radius][d]', 's[' . $p . '_icon_pad][d]', 's[' . $p . '_icon_color]', 's[' . $p . '_icon_bg_active]' ) as $name ) {
				$this->assertStringContainsString( 'name="' . $name . '"', substr( $base, strpos( $base, 'id="cmm-' . $p . 'sub-img"' ) ), $name );
			}
			$this->assertStringContainsString( 'data-group="' . $p . 'i"', $img, 'Its own states.' );
			$sub = substr( $base, strpos( $base, 'id="cmm-' . $p . 'sub-img"' ) );
			$this->assertMatchesRegularExpression( '#name="s\\[' . $p . '_icon_kind\\]">\\s*<option value="icon"\\s+selected=\'selected\'>Icon</option>\\s*<option value="image" >Own picture</option>#', $sub );
			$this->assertMatchesRegularExpression( '#class="cmm-tabimg-for" data-kind="image" hidden>\\s*<div class="cmm-field cmm-btnpic">.*?name="s\\[' . $p . '_icon_img\\]"#s', $sub, 'Own picture: the media library, shown with its kind.' );
			$this->assertMatchesRegularExpression( '#class="cmm-tabimg-for" data-kind="icon">\\s*<div class="cmm-field cmm-stateonly"[^>]*>\\s*<div class="cmm-resp__head"><span>Color</span>#', $sub, 'Color only for the icon.' );
		}
		$this->assertLessThan( strpos( $base, 'id="cmm-btn1sub-img"' ), strpos( $base, 'name="s[btn1_shadow]"' ), 'The shadow in the style.' );
		// Its text above the tabs (the font, size, weight, case, letter-spacing, the least height); the frame in Style of the button.
		$this->assertLessThan( strpos( $base, 'id="cmm-btn1tab-style"' ), strpos( $base, 'name="s[btn1_height][d]"' ) );
		$this->assertLessThan( strpos( $base, 'id="cmm-btn1sub-style"' ), strpos( $base, 'name="s[btn1_font]"' ) );
		$this->assertGreaterThan( strpos( $base, 'id="cmm-btn1sub-style"' ), strpos( $base, 'data-prefix="btn1"' ) );
		$this->assertMatchesRegularExpression( '/<label for="cmm-btn1-font">Font-family<\/label>.*?name="s\[btn1_size\]\[d\]".*?name="s\[btn1_weight\]\[d\]".*?name="s\[btn1_transform\]\[d\]".*?name="s\[btn1_letter\]\[d\]".*?name="s\[btn1_height\]\[d\]".*?data-prefix="btn1"/s', $base, 'The text in a row of four, then Letter-spacing and Min-height, then the frame.' );
		$this->assertMatchesRegularExpression( '/name="s\[btn1_padding\]\[d\]\[1\]"[^>]*placeholder="18"/', $base, 'The design’s padding greyed.' );

		$_POST                = array(
			's' => array(
				'btn1_bg'         => '#ff0000',
				'btn1_color'      => 'nope;}',
				'btn1_bg_hover'   => '#00ff00',
				'btn1_size'       => array( 'd' => '99', 't' => '', 'm' => '14' ),
				'btn1_weight'     => array( 'd' => '700', 't' => 'bold', 'm' => '' ),
				'btn2_radius'     => array( 'd' => array( '20' ), 't' => array(), 'm' => array() ),
				'btn2_radius_link' => '1',
				'btn1_padding'    => array( 'd' => array( '4', '', '', '' ), 't' => array(), 'm' => array( '', '30', '', '' ) ),
				'btn1_padding_unit' => array( 'px', '%', 'px', 'px' ),
				'btn1_border'     => array( 'd' => array( '2', '0', '2', '0' ) ),
				'btn1_font'       => 'heading',
				'btn1_frame'      => 'custom',
				'btn2_frame'      => 'mine',
				'btn2_font'       => 'nope',
				'btn1_letter'     => array( 'd' => '1.25', 't' => '99', 'm' => 'x' ),
				'btn2_shadow'     => '1',
				'btn2_shadow_blur' => '999',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( '#ff0000', '', '#00ff00' ), array( $s['btn1_bg'], $s['btn1_color'], $s['btn1_bg_hover'] ) );
		$this->assertSame( array( 'd' => '40', 't' => '', 'm' => '14' ), $s['btn1_size'], 'At most 40px.' );
		$this->assertSame( array( 'd' => '700', 't' => '', 'm' => '' ), $s['btn1_weight'] );
		$none = array( '', '', '', '' );
		$this->assertSame( array( 'd' => array( 20, 20, 20, 20 ), 't' => $none, 'm' => $none ), $s['btn2_radius'], 'Linked: the four.' );
		$this->assertSame( array( 'd' => array( 4, '', '', '' ), 't' => $none, 'm' => array( '', 30, '', '' ) ), $s['btn1_padding'] );
		$this->assertSame( array( array( 'px', '%', 'px', 'px' ), 0 ), array( $s['btn1_padding_unit'], $s['btn1_padding_link'] ) );
		$this->assertSame( array( 2, 0, 2, 0 ), $s['btn1_border']['d'] );
		$this->assertSame( array( 'heading', '' ), array( $s['btn1_font'], $s['btn2_font'] ) );
		$this->assertSame( array( 'd' => '1.25', 't' => '10', 'm' => '' ), $s['btn1_letter'] );
		$this->assertArrayNotHasKey( 'btn1_pad_y', $s );
		$this->assertSame( array( 'custom', 'custom' ), array( $s['btn1_frame'], $s['btn2_frame'] ), 'No choice any more: the frame set is used.' );
		// Image: the icon if it is in the set, made safe.
		$r = CMM_Admin::sanitize_settings( array( 'btn1_icon' => 's:utensils', 'btn1_icon_on' => array( 'd' => '1', 't' => '', 'm' => '0' ), 'btn1_icon_pos' => array( 'd' => 'right', 't' => 'x', 'm' => '' ), 'btn1_icon_size' => array( 'd' => '500', 't' => '', 'm' => '' ), 'btn1_icon_color_hover' => 'red;}', 'btn2_icon' => 's:nothing-such' ) );
		$this->assertSame( 's:utensils', $r['btn1_icon'] );
		$this->assertCount( 3, $r['btn1_icon_svg'] );
		$this->assertSame( array( 'd' => 1, 't' => '', 'm' => 0 ), $r['btn1_icon_on'] );
		$this->assertSame( array( 'd' => 'right', 't' => '', 'm' => '' ), $r['btn1_icon_pos'] );
		$this->assertSame( '64', (string) $r['btn1_icon_size']['d'] );
		$this->assertSame( array( '', '', array() ), array( $r['btn1_icon_color_hover'], $r['btn2_icon'], $r['btn2_icon_svg'] ) );
		// The choice Default from before: its numbers were not shown – not taken now either.
		$old = cmm_button_migrate( array( 'btn2_frame' => '', 'btn2_radius' => array( 'd' => array( 9, 9, 9, 9 ) ), 'btn1_frame' => 'custom', 'btn1_radius' => array( 'd' => array( 3, 3, 3, 3 ) ) ) );
		$this->assertArrayNotHasKey( 'btn2_radius', $old );
		$this->assertSame( array( 'custom', 'custom', array( 'd' => array( 3, 3, 3, 3 ) ) ), array( $old['btn1_frame'], $old['btn2_frame'], $old['btn1_radius'] ) );
		$this->assertSame( array( 1, 100 ), array( $s['btn2_shadow'], $s['btn2_shadow_blur'] ) );
	}

	public function test_line_added_and_close_colours() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Basics → Colours: the lines' colour; the borders' greyed colour is it.
		$this->assertStringContainsString( 'name="s[line_color]"', $html );
		$this->assertStringContainsString( 'name="s[add_added_color]"', $html );
		// The dish window: “×” only its switch, in Style of the dish window → Button (its size and colours as now).
		$this->assertStringNotContainsString( 'name="s[dm_close_size]"', $html );
		$this->assertStringNotContainsString( 'name="s[dm_close_bg]"', $html );
		$btn = substr( $html, strpos( $html, 'id="cmm-dmc-button"' ) );
		$this->assertMatchesRegularExpression( '/^id="cmm-dmc-button"[^>]*>.*?name="s\[dm_qty\]".*?name="s\[dm_close_btn\]" value="1"\s+checked/s', $btn );
		$this->assertSame( array( 0, 1 ), array( CMM_Admin::sanitize_settings( array() )['dm_close_btn'], CMM_Admin::sanitize_settings( array( 'dm_close_btn' => '1' ) )['dm_close_btn'] ) );
		$this->settings( array( 'line_color' => '#123456' ) );
		$this->assertStringContainsString( '#123456', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertSame( '#123456', cmm_line_color() );
		$this->settings( array( 'line_color' => '' ) );
		$this->assertSame( 'rgba(0,0,0,0.1)', cmm_line_color() );
		$r = CMM_Admin::sanitize_settings( array( 'line_color' => 'nope;}', 'add_added_color' => '#00aa00', 'dm_close_size' => '99', 'dm_close_bg' => '#ffffff', 'dm_close_color' => 'x' ) );
		$this->assertSame( array( '', '#00aa00', '64', '#ffffff', '' ), array( $r['line_color'], $r['add_added_color'], (string) $r['dm_close_size'], $r['dm_close_bg'], $r['dm_close_color'] ) );
	}

	public function test_category_parts_in_their_tabs() {
		$html  = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$panel = function ( $id, $next ) use ( $html ) {
			$p = substr( $html, strpos( $html, 'id="' . $id . '"' ) );
			return substr( $p, 0, strpos( $p, 'id="' . $next . '"' ) );
		};
		// Top to bottom: buttons, picture, name, description – each with its visibility on each screen first.
		$this->assertStringContainsString( 'data-remember="cats"', $html );
		$parts = array(
			array( 'cmm-csub-img', 'cmm-csub-title', 'catimg_show', array( 's[catimg_width][d]', 's[catimg_width_unit]', 's[catimg_align][d]', 's[catimg_ratio_w][d]', 's[catimg_shadow]' ) ),
			array( 'cmm-csub-title', 'cmm-csub-desc', 'cattitle_show', array( 's[cattitle_align][d]', 's[cattitle_space][d]', 's[cattitle_color]', 's[type_cat_font]' ) ),
			array( 'cmm-csub-desc', 'cmm-subpanel-filters', 'catdesc_show', array( 's[catdesc_width][d]', 's[catdesc_align][d]', 's[catdesc_text][d]', 's[catdesc_space][d]', 's[catdesc_color]', 's[type_catdesc_font]' ) ),
		);
		foreach ( $parts as $part ) {
			$p = $panel( $part[0], $part[1] );
			$this->assertStringContainsString( 'name="s[' . $part[2] . '][m]"', $p, $part[2] );
			foreach ( $part[3] as $name ) {
				$this->assertStringContainsString( 'name="' . $name . '"', $p, $name );
			}
		}
		// The category name's font is no longer under Fonts; nor the dishes' texts (Dish cards → Content of the cards): no Typography there.
		$fonts = $panel( 'cmm-subpanel-fonts', 'cmm-subpanel-menus' );
		foreach ( array( 'type_cat_font', 'type_name_font', 'type_desc_font', 'type_price_font', 'type_price_color' ) as $name ) {
			$this->assertStringNotContainsString( 'name="s[' . $name . ']"', $fonts, $name );
		}
		$this->assertStringNotContainsString( 'cmm-typo__sub', substr( $fonts, 0, strpos( $fonts, 'id="cmm-subpanel-buttons"' ) ) );
		// The content of the cards in tabs, as the dish window's: each part its switch and its look.
		$cards = $panel( 'cmm-subpanel-dishes', 'cmm-subpanel-window' );
		// Behaviour (as Choosing a category's): the card rising under the mouse (each view), the first dishes; the click
		// opening the window: Dish window → Behaviour.
		$behave = substr( $cards, strpos( $cards, '<h3>Behaviour</h3>' ) );
		$behave = substr( $behave, 0, strpos( $behave, '</div>' . "\n\n" ) ?: strlen( $behave ) );
		foreach ( array( 's[grid_lift]', 's[list_lift]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $behave, $name );
		}
		$this->assertStringNotContainsString( 'name="s[dish_click]"', $cards );
		$window = $panel( 'cmm-subpanel-window', 'cmm-subpanel-fixed' );
		$this->assertMatchesRegularExpression( '#^id="cmm-subpanel-window"[^>]*>\s*<div class="cmm-card cmm-dmset">\s*<h3>Behaviour</h3>\s*<label class="cmm-choice cmm-label-row"><input type="hidden" name="s\[dish_click\]" value="expand"><input type="checkbox" id="cmm-dm-on" name="s\[dish_click\]" value="modal"#', $window, 'Behaviour first in the Dish window.' );
		// The switches one under the other, then a row of four with how many dishes at first (greyed while off).
		$this->assertMatchesRegularExpression( '#<div class="cmm-switchcol">\s*<label[^>]*>.*?s\[grid_lift\].*?s\[list_lift\].*?s\[more_on\].*?</label>\s*</div>\s*<div class="cmm-sizegrid cmm-sizegrid--4">\s*<div id="cmm-more-count" class="cmm-dcc-dep is-off">#s', $cards );
		$this->assertStringNotContainsString( 'morerow', $cards );
		// Allergens and the look of the diets and allergens in one row, in the cards and the window (one setting, two places).
		$this->assertMatchesRegularExpression( '#name="s\[show_allergens\]"[^\n]*</label>\s*<p class="cmm-field cmm-allergens-more">.*?name="s\[icon_cards\]"#s', $cards );
		$this->assertMatchesRegularExpression( '#name="s\[dm_show_allergens\]"[^\n]*</label>\s*<p class="cmm-field cmm-dm-allergens-more">.*?name="s\[icon_cards\]"#s', $window );
		$this->assertLessThan( strpos( $cards, 'cmm-dishview' ), strpos( $cards, '<h3>Behaviour</h3>' ), 'Behaviour first.' );
		// The Dish window tab: always open – its switch is in it (the rest of its settings shown with it, admin-cart.js).
		$this->settings( array( 'dish_click' => 'expand' ) );
		$off = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringNotContainsString( 'data-shown-by="s[dish_click]"', $off );
		$this->assertMatchesRegularExpression( '#data-sub="window">#', $off );
		$this->settings( array( 'dish_click' => 'modal' ) );
		// The card's colours (normal and hover) under its box, in one row with the border style; no card of their own.
		$box = substr( $cards, strpos( $cards, 'cmm-dishbox' ) );
		$box = substr( $box, strpos( $box, 'class="cmm-boxset__border"' ) );
		$box = substr( $box, 0, strpos( $box, 'cmm-shadowset' ) ?: strlen( $box ) );
		foreach ( array( 's[dish_border_style]', 's[dish_bcolor]', 's[dish_bg]', 's[dish_bcolor_hover]', 's[dish_bg_hover]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $box, $name );
		}
		$this->assertStringNotContainsString( '<h3 class="cmm-label-row">Colors', $cards );		$tabs  = array(
			'photo'  => array( 's[show_images]', 's[grid_ratio_w][d]', 's[grid_ratio_h][m]' ),
			'name'   => array( 's[type_name_font]', 's[type_name_size][m]', 's[type_name_color]' ),
			'price'  => array( 's[show_prices]', 's[grid_price]', 's[list_price]', 's[type_price_font]', 's[type_price_color]', 's[list_leader][d]', 's[list_leader][m]', 's[list_leader_style]', 's[list_leader_width]', 's[list_leader_color]', 's[list_leader_pos]' ),
			'text'   => array( 's[show_desc]', 's[desc_lines]', 's[show_ingr]', 's[show_allergens]', 's[icon_cards]', 's[show_diets]', 's[type_desc_size][d]', 's[type_desc_line][m]', 's[type_desc_color]' ),
			'button' => array( 's[show_add]', 's[grid_plus]', 's[list_plus]', 's[card_qty]', 's[cart_card_button]', 's[card_cart_icon]', 's[card_btn_full][d]', 's[card_btn_full][m]' ),
		);
		$keys  = array_keys( $tabs );
		foreach ( $keys as $i => $tab ) {
			$this->assertStringContainsString( 'aria-controls="cmm-dcc-' . $tab . '"', $cards, $tab );
			$p = substr( $cards, strpos( $cards, 'id="cmm-dcc-' . $tab . '"' ) );
			$p = isset( $keys[ $i + 1 ] ) ? substr( $p, 0, strpos( $p, 'id="cmm-dcc-' . $keys[ $i + 1 ] . '"' ) ) : $p;
			foreach ( $tabs[ $tab ] as $name ) {
				$this->assertStringContainsString( 'name="' . $name . '"', $p, $tab . ': ' . $name );
			}
		}
		// Off on every screen: the rest hidden (the picture's never: [cmm_category] uses them).
		// The name: its switch in the card title on each screen (a hidden 0 first), then the rest, hidden while off on the computer.
		$title = $panel( 'cmm-csub-title', 'cmm-csub-desc' );
		$this->assertMatchesRegularExpression( '#<h3 class="cmm-label-row cmm-dmc-head">\s*<span>\s*<label class="cmm-boxswitch cmm-dev-input cmm-ct-on" data-dev="d"><input type="hidden" name="s\[cattitle_show\]\[d\]" value="0"><input type="checkbox" class="cmm-ct-show" name="s\[cattitle_show\]\[d\]" value="1" aria-label="Category name – [^"]+"  checked=\'checked\'> Category name</label>#', $title );
		$this->assertStringContainsString( 'data-dev="m" hidden>', $title );
		$this->assertStringContainsString( '<div class="cmm-ct-more">', $title );
		$this->assertStringNotContainsString( 'data-show-dep', $title );
		$this->assertSame( 1, substr_count( $title, 'cmm-typo__grid' ), 'All its fields in one grid.' );
		$this->settings( array( 'cattitle_show' => array( 'd' => '0', 't' => '', 'm' => '1' ) ) );
		$html  = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$title = substr( $html, strpos( $html, 'id="cmm-csub-title"' ) );
		$title = substr( $title, 0, strpos( $title, 'id="cmm-csub-desc"' ) );
		$this->assertStringContainsString( '<div class="cmm-ct-more" hidden>', $title );
		$this->assertMatchesRegularExpression( '#name="s\[cattitle_show\]\[t\]" value="1" aria-label="[^"]+" >#', $title, 'The tablet as the computer: off.' );
		$this->assertMatchesRegularExpression( '#name="s\[cattitle_show\]\[m\]" value="1" aria-label="[^"]+"  checked#', $title );
		// The description: the same – its switch in the card title, then all its fields in one grid.
		$desc = substr( $html, strpos( $html, 'id="cmm-csub-desc"' ) );
		$desc = substr( $desc, 0, strpos( $desc, 'id="cmm-subpanel-filters"' ) );
		$this->assertMatchesRegularExpression( '#<label class="cmm-boxswitch cmm-dev-input cmm-cd-on" data-dev="d"><input type="hidden" name="s\[catdesc_show\]\[d\]" value="0"><input type="checkbox" class="cmm-cd-show" name="s\[catdesc_show\]\[d\]" value="1" aria-label="Description of a category – [^"]+"  checked=\'checked\'> Description of a category</label>#', $desc );
		$this->assertStringContainsString( '<div class="cmm-cd-more">', $desc );
		$this->assertSame( 1, substr_count( $desc, 'cmm-typo__grid' ), 'All its fields in one grid.' );
		$this->assertStringNotContainsString( 'cmm-typo__sub', $desc );
		$this->assertLessThan( strpos( $desc, 'name="s[catdesc_color]"' ), strpos( $desc, 'name="s[type_catdesc_font]"' ), 'Its font first.' );
		$this->settings( array( 'catdesc_show' => array( 'd' => '0', 't' => '', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<div class="cmm-cd-more" hidden>', $html );
		$this->assertStringNotContainsString( 'data-show-dep', $html );
		// Choosing a category: no switch of its own for the buttons (nav="no" in the shortcode on a page), how they work first.
		$this->assertStringContainsString( 'id="cmm-subpanel-catnav"', $html );
		$nav  = substr( $html, strpos( $html, 'id="cmm-subpanel-catnav"' ) );
		$nav  = substr( $nav, 0, strpos( $nav, 'id="cmm-subpanel-cats"' ) );
		$this->assertStringNotContainsString( 'cat_nav_show', $html );
		$this->assertStringNotContainsString( 'Category buttons</h3>', $nav );
		$rest = $nav;
		$this->assertLessThan( strpos( $rest, '>Behaviour<' ), strpos( $rest, 'role="tabpanel"' ), 'How they work: the first card.' );
		$this->assertStringContainsString( 'Behaviour', $rest );
		$this->assertStringContainsString( 'name="s[cat_view]"', $rest );
		$this->assertStringContainsString( 'name="s[cat_sticky]"', $rest );
		// Grid or one row: with the size of the pictures (Size and shape), not here.
		$this->assertStringNotContainsString( 'name="s[cats_row]', substr( $rest, 0, strpos( $rest, 'id="cmm-cats-own"' ) ) );
		// “Show the categories as” is a card of its own: three tiles, as Look of choosing a menu.
		$view = substr( $rest, strpos( $rest, '<div class="cmm-card cmm-catset cmm-catview">' ) );
		$view = substr( $view, 0, strpos( $view, '<div class="cmm-cats-tabs"' ) );
		$this->assertStringContainsString( '<h3 class="cmm-label-row">Show the categories as <span class="cmm-tip"', $view );
		$this->assertStringContainsString( '<fieldset class="cmm-field cmm-tilepick cmm-menusview">', $view );
		// One choice: as the menus (the standard), tabs or pictures of their own; no other choice of the look.
		$this->assertMatchesRegularExpression( '#value="menus"  checked=\'checked\'>\s*<span class="cmm-catdemo".*?Repeat the menus’ design</span>.*?value="buttons" >\s*<span class="cmm-tabdemo cmm-tabdemo--pill".*?>Tabs</span>.*?value="images" >\s*<span class="cmm-navdemo".*?>Images</span>#s', $view );
		$this->assertSame( 3, substr_count( $view, 'class="cmm-cat-view" name="s[cat_view]"' ) );
		$this->assertStringNotContainsString( '<select', $view );
		$this->assertStringNotContainsString( 's[chips_mode]', $nav );
		$this->assertStringNotContainsString( 's[cats_look]', $nav );
		// Their own cards hidden while the categories repeat the menus' design.
		$this->assertStringContainsString( '<div class="cmm-cats-tabs" hidden>', $rest );
		$this->assertStringContainsString( '<div id="cmm-cats-own" hidden>', $rest );
		// No “not while the category buttons are pictures” any more: the photo's own switch.
		$this->assertStringNotContainsString( 's[cats_hide_img]', $html );
		$this->assertStringContainsString( 'name="s[cat_view]"', $view );
		$this->assertStringNotContainsString( 's[cat_mode]', $view );
		// Behaviour, above “Show the categories as”: the screen icons over the space at the top, not in its title.
		$this->assertLessThan( strpos( $rest, 'cmm-catview' ), strpos( $rest, '>Behaviour<' ) );
		$how = substr( $rest, strpos( $rest, '<div class="cmm-card cmm-catset">' ) );
		$how = substr( $how, 0, strpos( $how, 'cmm-catview' ) );
		$this->assertStringContainsString( '<h3>Behaviour</h3>', $how );
		// Staying at the top a switch; under it one row: the click, then the space at the top (greyed while it does not stay).
		$this->assertMatchesRegularExpression( '#<div class="cmm-switchcol">\s*<label[^>]*>.*?id="cmm-cat-sticky".*?</label>\s*</div>\s*<div class="cmm-sizegrid cmm-sizegrid--4">\s*<p class="cmm-field">.*?name="s\[cat_mode\]".*?</p>\s*<div class="cmm-dcc-dep cmm-stick-dep(?: is-off)?">\s*<div class="cmm-field cmm-resp#s', $how );
		$this->assertStringNotContainsString( 'cmm-row', $how );
		$this->assertSame( 2, substr_count( $how, 'class="cmm-devices"' ), 'The space at the top and the space after scrolling.' );
		$this->assertStringContainsString( 'name="s[cat_mode]"', $how );
		$this->assertStringContainsString( 'name="s[cat_offset][d]"', $how );
		$this->assertStringNotContainsString( 's[cat_view]', $how );

		$_POST                = array(
			's' => array(
				'cat_nav_show'      => array( 'd' => '0', 't' => '0', 'm' => 'x' ),
				'catimg_width'      => array( 'd' => '600', 't' => '0', 'm' => '120' ),
				'catimg_width_unit' => '%',
				'catimg_align'      => array( 'd' => 'center', 't' => 'nope', 'm' => 'right' ),
				'cattitle_space'    => array( 'd' => '500', 't' => '', 'm' => '4' ),
				'cattitle_color'    => 'red;}',
				'catdesc_text'      => array( 'd' => 'right' ),
				'catdesc_color'     => '#123456',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertArrayNotHasKey( 'cat_nav_show', $s, 'No switch for the category buttons any more.' );
		$this->assertSame( array( 'd' => '100', 't' => '', 'm' => '100' ), $s['catimg_width'], 'At most 100%.' );
		$this->assertSame( '%', $s['catimg_width_unit'] );
		$this->assertSame( array( 'd' => 'center', 't' => '', 'm' => 'right' ), $s['catimg_align'] );
		$this->assertSame( array( 'd' => '200', 't' => '', 'm' => '4' ), $s['cattitle_space'] );
		$this->assertSame( array( '', '#123456' ), array( $s['cattitle_color'], $s['catdesc_color'] ) );
		$this->assertArrayNotHasKey( 'cattitle_anchor', $s, 'No “#” link by the name any more.' );
		$this->assertSame( array( 'd' => 'right', 't' => '', 'm' => '' ), $s['catdesc_text'] );
		$this->assertSame( array( 'd' => '1', 't' => '', 'm' => '' ), $s['cattitle_show'] );
	}

	public function test_category_picture_shown_or_not() {
		$this->assertSame( array( 'd' => '1', 't' => '', 'm' => '' ), cmm_default_settings()['catimg_show'] );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// On each screen, with the screens' switch.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'data-dev="' . $dev . '"' . ( 'd' === $dev ? '' : ' hidden' ) . '><input type="hidden" name="s[catimg_show][' . $dev . ']" value="0"><input type="checkbox" class="cmm-ci-show" name="s[catimg_show][' . $dev . ']"', $html );
		}
		$save = function ( $values ) {
			$_POST                = array( 's' => $values );
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' )['catimg_show'];
		};
		$this->assertSame( array( 'd' => '1', 't' => '0', 'm' => '' ), $save( array( 'catimg_show' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) ) );
		$this->assertSame( array( 'd' => '0', 't' => '', 'm' => '1' ), $save( array( 'catimg_show' => array( 'd' => '0', 't' => 'x', 'm' => '1' ) ) ) );
		$this->assertSame( array( 'd' => '1', 't' => '', 'm' => '' ), $save( array() ) );
	}

	public function test_categories_and_filters_tabs() {
		// Choosing a category (the buttons, as Choosing a menu), Categories (the parts of a category), Filters: each its own tab.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'data-sub="cats"', $html );
		$this->assertStringContainsString( 'data-sub="catnav"', $html );
		$nav = substr( $html, strpos( $html, 'id="cmm-subpanel-catnav"' ) );
		$nav = substr( $nav, 0, strpos( $nav, 'id="cmm-subpanel-cats"' ) );
		foreach ( array( 's[cat_view]', 's[cat_mode]', 's[catnav_pics][d]', 's[cats_tile]', 's[chips_style]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $nav, $name );
		}
		$this->assertStringNotContainsString( 'name="s[catimg_ratio_w][d]"', $nav, 'The photo above a category: in Categories.' );
		$cats    = substr( $html, strpos( $html, 'id="cmm-subpanel-catnav"' ) );
		$cats    = substr( $cats, 0, strpos( $cats, 'id="cmm-subpanel-filters"' ) );
		$filters = substr( $html, strpos( $html, 'id="cmm-subpanel-filters"' ) );
		$filters = substr( $filters, 0, strpos( $filters, 'id="cmm-subpanel-dishes"' ) );
		foreach ( array( 's[cat_view]', 's[cat_mode]', 's[catimg_ratio_w][d]', 's[cats_tile]', 's[chips_style]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $cats, $name );
			$this->assertStringNotContainsString( 'name="' . $name . '"', $filters, $name );
		}
		foreach ( array( 's[filter_diets]', 's[allergen_view]', 's[icon_show]', 's[filt_style]' ) as $name ) {
			$this->assertStringContainsString( 'name="' . $name . '"', $filters, $name );
			$this->assertStringNotContainsString( 'name="' . $name . '"', $cats, $name );
		}
		// Diets and allergens on the cards: with the content of the cards (Dish cards), not under Filters.
		$this->assertStringNotContainsString( 'name="s[icon_cards]"', $filters );
		$dishes = substr( $html, strpos( $html, 'id="cmm-subpanel-dishes"' ) );
		$dishes = substr( $dishes, 0, strpos( $dishes, 'id="cmm-subpanel-window"' ) );
		$this->assertLessThan( strpos( $dishes, 'name="s[icon_cards]"' ), strpos( $dishes, 'name="s[show_allergens]"' ) );
		// The filters' look: always their own, its cards shown (no choice of it).
		$this->assertStringNotContainsString( 'filt_mode', $html );
		$this->assertStringNotContainsString( 'cmm-filt-own', $filters );
		$this->assertStringContainsString( 'data-prefix="filt"', $filters );

		$save = function ( $post ) {
			$_POST                = $post;
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		$s = $save( array( 's' => array( 'filt_style' => 'underline', 'filt_bg' => '#123456' ) ) );
		$this->assertSame( array( 'underline', '#123456' ), array( $s['filt_style'], $s['filt_bg'] ) );
		$this->assertArrayNotHasKey( 'filt_mode', $s );
		// A backup from before, “As the category buttons”: the look they had copied (the category buttons' own; as the menus: the menu tabs').
		$of = CMM_Admin::sanitize_settings( array( 'filt_mode' => 'cats', 'cat_view' => 'buttons', 'chips_style' => 'segmented', 'filt_style' => 'underline' ) );
		$this->assertSame( 'segmented', $of['filt_style'] );
		$of = CMM_Admin::sanitize_settings( array( 'filt_mode' => 'cats', 'cat_view' => 'menus', 'tabs_style' => 'buttons', 'chips_style' => 'segmented' ) );
		$this->assertSame( 'buttons', $of['filt_style'] );
		// Their own (or “As the design”): as it is.
		$this->assertSame( 'underline', CMM_Admin::sanitize_settings( array( 'filt_mode' => 'design', 'cat_view' => 'buttons', 'chips_style' => 'segmented', 'filt_style' => 'underline' ) )['filt_style'] );
		// No copying from the menu tabs or the category buttons on saving: the filter buttons keep their own.
		$s = $save( array( 's' => array( 'filt_style' => 'underline', 'filt_bg' => '#123456', 'tabs_style' => 'buttons', 'tabs_bg' => '#aa0000' ), 'filt_copy' => 'tabs' ) );
		$this->assertSame( array( 'underline', '#123456' ), array( $s['filt_style'], $s['filt_bg'] ) );
		$this->assertStringNotContainsString( 'name="filt_copy"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
	}
}
