<?php
/**
 * Saving the settings and the forms of the blocks, the dish window and the cards (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminSaveTest extends RMM_Admin_TestCase {

	public function test_the_names_can_be_larger_than_the_texts() {
		$in = array();
		foreach ( array( 'cat', 'menutitle', 'fxcat', 'name', 'desc' ) as $el ) {
			$in[ 'type_' . $el . '_size' ] = array( 'd' => '120', 't' => '999', 'm' => '2' );
		}
		$s = CMM_Admin::sanitize_settings( $in );
		foreach ( array( 'cat', 'menutitle', 'fxcat' ) as $el ) {
			$this->assertSame( array( 'd' => '120', 't' => '200', 'm' => '8' ), $s[ 'type_' . $el . '_size' ], $el );
		}
		foreach ( array( 'name', 'desc' ) as $el ) {
			$this->assertSame( array( 'd' => '80', 't' => '80', 'm' => '8' ), $s[ 'type_' . $el . '_size' ], $el );
		}
		$this->assertMatchesRegularExpression( '/\.cmm \.cmm-cat__title\{[^}]*font-size:120px/', cmm_type_css( $s ) );
	}

	public function test_space_after_scrolling() {
		$s = CMM_Admin::sanitize_settings( array( 'menunav_gap' => array( 'd' => '40', 't' => '', 'm' => '999' ), 'cat_gap' => array( 'd' => 'x', 't' => '0', 'm' => '' ) ) );
		$this->assertSame( array( 'd' => '40', 't' => '', 'm' => '300' ), $s['menunav_gap'] );
		$this->assertSame( array( 'd' => '', 't' => '0', 'm' => '' ), $s['cat_gap'] );
		$this->assertSame( array( 'd' => 40, 't' => 40, 'm' => 300 ), cmm_scroll_gaps( 'menunav_gap', $s ) );
		$this->assertSame( array( 'd' => 8, 't' => 0, 'm' => 0 ), cmm_scroll_gaps( 'cat_gap', $s ) );
		// Nothing set: no variables (the 8 px of the design).
		$this->assertStringNotContainsString( '-gap-d:', str_replace( '--cmm-tab-gap-d:', '', CMM_Frontend::style_vars() ) );
		$this->settings( array( 'menunav_gap' => $s['menunav_gap'] ) );
		$this->assertStringContainsString( '--cmm-mgap-d:40px;--cmm-mgap-t:40px;--cmm-mgap-m:300px;', CMM_Frontend::style_vars() );
	}

	public function test_saving_settings_sanitizes_everything() {
		$_POST['s'] = array(
			'accent_color'       => 'red;}',
			'text_color'         => '#ABC',
			'currency'           => '<b>NOK</b>',
			'currency_position'  => 'nowhere',
			'decimals'           => '2',
			'font_size'          => '99',
			'radius'             => '-5',
			'font_family'        => 'g:Roboto',
			'heading_font'       => '__own',
			'heading_font_own'   => 'Evil;}body{x',
			'type_name_size'     => array( 'd' => '20', 't' => 'big', 'm' => '' ),
			'type_price_font'    => 'heading',
			'desc_lines'         => '9',
			'more_on'            => '1',
			'more_count'         => array( 'd' => '7', 't' => '12', 'm' => '' ),
			'dish_click'         => 'modal',
			'menus_tile'         => 'band',
			'menus_ratio'        => '7/1',
			'menus_radius'       => array( 'd' => array( 60, 60, 60, 60 ) ),
			'menus_radius_unit'  => array( '%', 'px', 'px', 'px' ),
			'menus_radius_link'  => 1,
			'menus_shadow_x'     => '99',
			'menus_shadow_color' => 'nope',
			'menus_shadow_mode_hover' => 'own',
			'menus_shadow_y_hover'    => '-99',
			'menus_cols'         => array( 'd' => 10, 't' => 0, 'm' => 'x' ),
			'tabs_style'         => 'underline',
			'tabs_align'         => array( 'd' => 'center', 't' => 'nope' ),
			'feat_allergens'     => '0',
			'req_price'          => '1',
			'lang_admin'         => 'xx_XX',
			'order_form_place'   => 'cart',
			'cart_icon_size'     => '500',
		);
		$_POST['tab']            = 'design';
		$_POST['cmm_texts_sent'] = 1;
		$_POST['t']              = array( CMM_Texts::key( 'Add' ) => 'Buy' );
		$_REQUEST['_wpnonce']    = wp_create_nonce( 'cmm_save_settings' );

		$to = $this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertStringContainsString( 'cmm_msg=saved', $to );
		$this->assertStringEndsWith( '#cmm-tab-design', $to );

		$s = get_option( 'cmm_settings' );
		$this->assertSame( '#b5651d', $s['accent_color'] );
		$this->assertSame( '#aabbcc', $s['text_color'] );
		$this->assertSame( 'NOK', $s['currency'] );
		$this->assertSame( 'after', $s['currency_position'] );
		$this->assertSame( 2, $s['decimals'] );
		$this->assertSame( array( 'd' => '24', 't' => '', 'm' => '' ), $s['font_size'] );
		$this->assertSame( 'g:Roboto', $s['font_family'] );
		$this->assertArrayHasKey( 'Roboto', $s['google_fonts'] );
		$this->assertStringNotContainsString( ';', $s['heading_font'] );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '' ), $s['type_name_size'] );
		$this->assertSame( 'heading', $s['type_price_font'] );
		$this->assertSame( 6, $s['desc_lines'] );
		$this->assertSame( 1, $s['more_on'] );
		$this->assertSame( array( 'd' => '8', 't' => '12', 'm' => '' ), $s['more_count'], 'Only the numbers of the list; the phone empty: as the larger screen.' );
		$this->assertSame( '', $s['menus_tile'], 'The menu pictures: under (Default) or on the picture; above from before: Default.' );
		$this->assertSame( 'auto', $s['menus_ratio'] );
		// Aspect-ratio: the two numbers on each screen; both: own (at most 50), one or none: the larger screen's / the layout's.
		$e = array( 'd' => '', 't' => '', 'm' => '' );
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio_w' => array( 'd' => '16', 't' => '3', 'm' => '' ), 'menus_ratio_h' => array( 'd' => '90', 't' => '', 'm' => '' ) ) );
		$this->assertSame( array( 'custom', array( 'd' => 16, 't' => '', 'm' => '' ), array( 'd' => 50, 't' => '', 'm' => '' ) ), array( $r['menus_ratio'], $r['menus_ratio_w'], $r['menus_ratio_h'] ) );
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio_w' => array( 'm' => '1' ), 'menus_ratio_h' => array( 'm' => '1' ) ) );
		$this->assertSame( array( 'custom', array( 'd' => '', 't' => '', 'm' => 1 ) ), array( $r['menus_ratio'], $r['menus_ratio_w'] ), 'Only the phone: own there.' );
		$this->assertSame( array( 'auto', $e ), array( CMM_Admin::sanitize_settings( array() )['menus_ratio'], CMM_Admin::sanitize_settings( array() )['menus_ratio_w'] ) );
		// From before (a backup): a ratio of the list, or one own pair: the computer's.
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio' => '3/2', 'menus_ratio_w' => '4', 'menus_ratio_h' => '3' ) );
		$this->assertSame( array( 'custom', 3, 2 ), array( $r['menus_ratio'], $r['menus_ratio_w']['d'], $r['menus_ratio_h']['d'] ) );
		$r = CMM_Admin::sanitize_settings( array( 'menus_ratio' => 'custom', 'menus_ratio_w' => '5', 'menus_ratio_h' => '2' ) );
		$this->assertSame( array( 'custom', 5, 2 ), array( $r['menus_ratio'], $r['menus_ratio_w']['d'], $r['menus_ratio_h']['d'] ) );
		$this->assertSame( 'auto', CMM_Admin::sanitize_settings( array( 'menus_ratio' => 'auto', 'menus_ratio_w' => '4', 'menus_ratio_h' => '3' ) )['menus_ratio'] );
		$this->assertSame( array( 50, 50, 50, 50 ), $s['menus_radius']['d'], 'Corners in % at most 50.' );
		$this->assertSame( 50, $s['menus_shadow_x'] );
		$this->assertSame( 'rgba(0,0,0,0.1)', $s['menus_shadow_color'] );
		$this->assertSame( -50, $s['menus_shadow_y_hover'] );
		$this->assertArrayNotHasKey( 'menus_scale_hover', $s, 'No scale any more.' );
		$this->assertSame( array( 'd' => 6, 't' => 1, 'm' => 1 ), $s['menus_cols'] );
		$this->assertSame( 'underline', $s['tabs_style'], 'The menu tabs: their preset.' );
		$this->assertSame( 0, $s['feat_allergens'] );
		$this->assertSame( 1, $s['req_price'] );
		$this->assertSame( '', $s['lang_admin'] );
		$this->assertArrayNotHasKey( 'title_line', $s );
		$this->assertSame( array( CMM_Texts::key( 'Add' ) => 'Buy' ), CMM_Texts::saved() );
	}

	public function test_category_buttons_settings() {
		// The defaults: a filter, staying at the top (as the whole menu always did), no space.
		$d = cmm_default_settings();
		$this->assertSame( array( 'filter', 1, array( 'd' => '', 't' => '', 'm' => '' ) ), array( $d['cat_mode'], $d['cat_sticky'], $d['cat_offset'] ) );
		$this->assertSame( array( 'd' => 0, 't' => 0, 'm' => 0 ), cmm_cat_offsets( $d ) );

		// On the settings page: Appearance → Filters and categories, the three modes.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/<select id="cmm-cat-mode" name="s\[cat_mode\]">\s*<option value="filter"\s+selected=\'selected\'>[^<]+<\/option>\s*<option value="scroll"\s*>[^<]+<\/option>\s*<option value="anchor"\s*>/', $html );
		// Per screen, with the computer / tablet / phone icons.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[cat_offset][' . $dev . ']"', $html );
		}
		$this->assertMatchesRegularExpression( '/<label for="cmm-cat-offset-d">[^<]+<\/label>\s*<span class="cmm-tip"/', $html );
		$this->assertStringContainsString( 'name="s[cat_sticky]"', $html );

		$save = function ( $values ) {
			$_POST['s']           = $values;
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		$s = $save( array( 'cat_mode' => 'anchor', 'cat_sticky' => '1', 'cat_offset' => array( 'd' => '80', 't' => '', 'm' => '56' ) ) );
		$this->assertSame( array( 'anchor', 1 ), array( $s['cat_mode'], $s['cat_sticky'] ) );
		$this->assertSame( array( 'd' => '80', 't' => '', 'm' => '56' ), $s['cat_offset'] );
		// An empty tablet: as the computer.
		$this->assertSame( array( 'd' => 80, 't' => 80, 'm' => 56 ), cmm_cat_offsets( $s ) );
		$s = $save( array( 'cat_mode' => 'scroll', 'cat_sticky' => '0', 'cat_offset' => array( 'd' => '-20', 't' => 'abc', 'm' => '5000' ) ) );
		$this->assertSame( array( 'scroll', 0 ), array( $s['cat_mode'], $s['cat_sticky'] ) );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '300' ), $s['cat_offset'] );
		// Off: a hidden 0 before the checkbox; not there at all (a backup from before): on.
		$this->assertStringContainsString( '<input type="hidden" name="s[cat_sticky]" value="0"><input type="checkbox" id="cmm-cat-sticky" name="s[cat_sticky]" value="1"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array() )['cat_sticky'] );
		$s = $save( array( 'cat_mode' => 'jump', 'cat_offset' => '90' ) );
		$this->assertSame( 'filter', $s['cat_mode'] );
		$this->assertSame( array( 'd' => '90', 't' => '', 'm' => '' ), $s['cat_offset'], 'One number: the computer\'s.' );
		$s = $save( array( 'cat_mode' => array( 'anchor' ), 'cat_offset' => array( 'd' => array( 1 ) ) ) );
		$this->assertSame( array( 'filter', array( 'd' => '', 't' => '', 'm' => '' ) ), array( $s['cat_mode'], $s['cat_offset'] ) );
	}

	public function test_border_style_and_colour_of_a_block_follow_its_border() {
		// The background first, then border-style and border-color, greyed while the frame has no border on any screen.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'fx', '' ) as $p ) {
			$this->assertMatchesRegularExpression( '/name="s\[' . $p . 'catbox_bg\]".*?<p class="cmm-field cmm-bdep is-off"><label for="cmm-' . $p . 'catbox-bs">Border-style<\/label>\s*<select id="cmm-' . $p . 'catbox-bs" name="s\[' . $p . 'catbox_bs\]" tabindex="-1">.*?<div class="cmm-field cmm-bdep is-off">.*?name="s\[' . $p . 'catbox_border_color\]"/s', $html, $p );
		}
		$this->settings( array( 'fxcatbox_border' => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '2', '' ) ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-fxcatbox-bs">Border-style</label>', $html, 'A border on a phone only: on.' );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep is-off"><label for="cmm-catbox-bs">', $html, 'The categories’ block: its own frame.' );
	}

	public function test_dish_window_style_holds_its_background() {
		// Settings: Arrangement without it; Style of the dish window: Background-color, then border-style and border-color (greyed without a border).
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '/name="s\[dm_blur\]".*?Style of the dish window.*?name="s\[dm_bg\]".*?<p class="cmm-field cmm-bdep is-off"><label for="cmm-dm-border-style">.*?<div class="cmm-field cmm-bdep is-off">.*?name="s\[dm_bcolor\]"/s', $html );
		$this->assertSame( 1, substr_count( $html, 'name="s[dm_bg]"' ) );
		$this->assertMatchesRegularExpression( '/name="s\[dm_btn_full\]\[m\]"(?:(?!<\/select>).)*<option value="auto"[^>]*>Default/s', $html, '“Add”: its width in a list.' );
		$this->settings( array( 'dm_border' => array( 'd' => array( '1', '1', '1', '1' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ) ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-dm-border-style">', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		// One name for each kind of colour in Appearance: no “Background” or “Colour” alone.
		$this->assertDoesNotMatchRegularExpression( '/<(?:label|span)>(?:Background|Colour|Колір|Фон)<\/(?:label|span)>/', $html );
	}

	public function test_dish_window_fields_as_the_cards() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// “Presets” over the presets (both card layouts and the window); the window's first card: Arrangement.
		$this->assertStringNotContainsString( '>Preset</legend>', $html );
		$this->assertStringNotContainsString( '>Preset <', $html );
		$this->assertStringContainsString( '<h3 class="cmm-label-row">Arrangement <span', $html );
		$this->assertStringNotContainsString( 'Size and background', $html );
		// The name: the card name's fields in its order, no Letter-spacing; the price the same (its font and colour too).
		$name = substr( $html, strpos( $html, 'id="cmm-dmc-name"' ), strpos( $html, 'id="cmm-dmc-price"' ) - strpos( $html, 'id="cmm-dmc-name"' ) );
		$this->assertMatchesRegularExpression( '/Font-family.*?Font-size.*?Font-weight.*?Text-transform.*?Font-style.*?Line-height.*?name="s\[dm_name_color\]"/s', $name );
		$this->assertStringNotContainsString( 'Letter-spacing', $name );
		$price = substr( $html, strpos( $html, 'id="cmm-dmc-price"' ), strpos( $html, 'cmm-dmc-ldhead' ) - strpos( $html, 'id="cmm-dmc-price"' ) );
		$this->assertMatchesRegularExpression( '/Font-family.*?Font-size.*?Font-weight.*?name="s\[dm_price_transform\]\[d\]".*?name="s\[dm_price_style\]\[d\]".*?Line-height.*?name="s\[dm_price_color\]"/s', $price );
		// “Add” in the window: its width and its own texts, the cards' greyed.
		$this->assertMatchesRegularExpression( '/name="s\[dm_btn_full\]\[d\]".*?name="s\[dm_add_text\]" value="" placeholder="Add".*?name="s\[dm_add_added_text\]" value="" placeholder="Added"/s', $html );
		$this->settings( array( 'add_text' => 'Bestill', 'dm_add_added_text' => 'I kurven' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'name="s[dm_add_text]" value="" placeholder="Bestill"', $html );
		$this->assertStringContainsString( 'name="s[dm_add_added_text]" value="I kurven" placeholder="Added"', $html );
		$s = CMM_Admin::sanitize_settings( array( 'dm_add_text' => ' <b>' . str_repeat( 'x', 50 ) . '</b> ', 'dm_price_transform' => array( 'd' => 'uppercase', 't' => 'nope', 'm' => '' ), 'dm_price_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ) ) );
		$this->assertSame( str_repeat( 'x', 40 ), $s['dm_add_text'] );
		$this->assertSame( '', $s['dm_add_added_text'] );
		$this->assertSame( array( 'd' => 'uppercase', 't' => '', 'm' => '' ), $s['dm_price_transform'] );
		$this->assertSame( array( 'd' => 'italic', 't' => '', 'm' => '' ), $s['dm_price_style'] );
		$this->assertArrayNotHasKey( 'dm_name_letter', $s );
	}

	public function test_greyed_text_values_follow_the_dish_cards() {
		// Nothing set on the cards: the window greys its layout's numbers.
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertMatchesRegularExpression( '#name="s\[dm_name_size\]\[d\]"[^>]*data-look="28"#', $html );
		// The cards' own size and line height reach the window and the complex menu: greyed there instead.
		$this->settings( array( 'type_name_size' => array( 'd' => '19', 't' => '', 'm' => '' ), 'type_name_line' => array( 'd' => '1.1', 't' => '', 'm' => '' ), 'type_price_size' => array( 'd' => '21', 't' => '', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'dm_name_size' => '19', 'dm_name_line' => '1.1', 'dm_price_size' => '21', 'type_fxname_size' => '19', 'type_fxname_line' => '1.1', 'type_fxprice_size' => '21' ) as $k => $v ) {
			foreach ( array( 'd', 'm' ) as $dev ) {
				$this->assertMatchesRegularExpression( '#name="s\[' . $k . '\]\[' . $dev . '\]"[^>]*data-look="' . preg_quote( $v, '#' ) . '"#', $html, $k . ' ' . $dev );
			}
		}
		// The window's presets (admin-cart.js on a change of layout): the same numbers.
		$this->assertMatchesRegularExpression( '#data-presets="[^"]*&quot;ns&quot;:\{&quot;d&quot;:&quot;19&quot;#', $html );
	}

	public function test_dish_card_style_holds_its_colours_and_shadow() {
		$this->settings( array( 'default_layout' => 'grid' ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		// Style of the dish card: the box, then Background-color, Border-style and Border-color (greyed without a border), then the shadow, in one card.
		$box = substr( $html, strpos( $html, '<div class="cmm-card cmm-dishbox" data-p="dish">' ) );
		$box = substr( $box, 0, strpos( $box, '<div class="cmm-card', 10 ) );
		$at  = array();
		// In the tab Block of the Style of the dish card (first), no switch: on when set.
		$this->assertStringNotContainsString( 'name="s[dish_box]"', $html );
		$this->assertMatchesRegularExpression( '#<h3 class="cmm-label-row">Style of the dish card <span.*?id="cmm-dcc-block-tab".*?<div role="tabpanel" id="cmm-dcc-block" aria-labelledby="cmm-dcc-block-tab">\s*<div class="cmm-card cmm-dishbox" data-p="dish">#s', $html );
		$this->assertStringContainsString( '<div role="tabpanel" id="cmm-dcc-photo" aria-labelledby="cmm-dcc-photo-tab" hidden>', $html );
		foreach ( array( 'cmm-blockstates">Block', 'name="s[dish_border][d][0]"', 'name="s[dish_bg]"', 'name="s[dish_bg_hover]"', '<p class="cmm-field cmm-bdep is-off"><label for="cmm-dish-border-style">', '<div class="cmm-field cmm-bdep is-off">', 'name="s[dish_bcolor]"', 'name="s[dish_bcolor_hover]"', 'name="s[dish_shadow]"' ) as $part ) {
			$this->assertNotFalse( strpos( $box, $part ), $part );
			$at[] = strpos( $box, $part );
		}
		$sorted = $at;
		sort( $sorted );
		$this->assertSame( $sorted, $at, 'In this order.' );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', $box );
		$this->assertMatchesRegularExpression( '/name="s\[card_btn_full\]\[t\]"(?:(?!<\/select>).)*<option value="auto"[^>]*>Default/s', $html, '“Add”: its width in a list.' );
		// Arrangement (both views); a list: the line between the columns in the row of Columns and Gap – its switch, then
		// Border-color; greyed with fewer than 2 columns on every screen (Default: 2, a phone 1 – so on), its colour also while the line is off.
		$this->assertSame( 2, substr_count( substr( $html, strpos( $html, 'id="cmm-subpanel-dishes"' ), strpos( $html, 'id="cmm-subpanel-window"' ) - strpos( $html, 'id="cmm-subpanel-dishes"' ) ), '<h3 class="cmm-label-row">Arrangement' ) );
		$this->assertStringNotContainsString( '<h3 class="cmm-label-row">Layout', $html );
		$this->assertMatchesRegularExpression( '/name="s\[list_gap\]\[m\]"[^>]*>\s*<span class="cmm-resp__unit"[^<]*<\/span>\s*<\/div>\s*<\/div>\s*<div class="cmm-field cmm-resp cmm-resp--check cmm-divider-dep">\s*<div class="cmm-resp__head">\s*<label class="cmm-choice"><input type="checkbox" class="cmm-divider-on" name="s\[list_divider\]" value="1"\s*>/', $html, 'Default: 2 columns, the line can be switched on.' );
		$this->assertMatchesRegularExpression( '/<div class="cmm-field cmm-divider-dep cmm-divider-more is-unset">\s*<span class="cmm-color-pick/', $html, 'Its colour without a label (the switch names it).' );
		// A list as lines: the preset's line is a border, so they are on.
		$this->settings( array( 'default_layout' => 'list', 'list_style' => 'lines', 'list_divider' => 1, 'list_cols' => array( 'd' => '1', 't' => '', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-dish-border-style">', $html );
		$this->assertStringContainsString( '<div class="cmm-field cmm-divider-dep cmm-divider-more is-off">', $html, 'The line on, 1 column everywhere.' );
		$this->settings( array( 'list_cols' => array( 'd' => '1', 't' => '2', 'm' => '' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<div class="cmm-field cmm-divider-dep cmm-divider-more">', $html, '2 columns on a tablet (and a phone): on.' );
		$this->assertStringContainsString( '<div class="cmm-field cmm-resp cmm-resp--check cmm-divider-dep">', $html );
	}

	public function test_base_size_on_each_screen() {
		$this->assertSame( array( 'd' => '16', 't' => '', 'm' => '' ), cmm_default_settings()['font_size'] );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertStringContainsString( 'name="s[font_size][' . $dev . ']"', $html );
		}
		$_POST['s']           = array( 'font_size' => array( 'd' => '18', 't' => '', 'm' => '3' ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 'd' => '18', 't' => '', 'm' => '12' ), $s['font_size'], 'At least 12 px; empty: as the larger screen.' );
		$this->assertSame( array( 'd' => 18, 't' => 18, 'm' => 12 ), cmm_font_sizes( $s ) );
		$this->assertStringContainsString( '--cmm-size-d:18px;--cmm-size-t:18px;--cmm-size-m:12px;', CMM_Frontend::style_vars() );
		$this->assertStringNotContainsString( '--cmm-size:', CMM_Frontend::style_vars(), 'The design\'s CSS takes the screen\'s.' );
		// Saved before as one number: it counts for every screen.
		$this->assertSame( array( 'd' => 20, 't' => 20, 'm' => 20 ), cmm_font_sizes( array( 'font_size' => 20 ) ) );
		$this->assertSame( array( 'd' => 24, 't' => 24, 'm' => 24 ), cmm_font_sizes( array( 'font_size' => '99' ) ) );
	}

	public function test_message_after_add_setting() {
		$this->assertSame( 1, cmm_default_settings()['cart_toast'] );
		$this->assertStringContainsString( 'name="s[cart_toast]" value="1"  checked=\'checked\'', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$_POST['s']           = array( 'cart_dm_button' => '1' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 0, get_option( 'cmm_settings' )['cart_toast'], 'Not ticked: off.' );
		$_POST['s'] = array( 'cart_toast' => '1' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertSame( 1, get_option( 'cmm_settings' )['cart_toast'] );
	}
}
