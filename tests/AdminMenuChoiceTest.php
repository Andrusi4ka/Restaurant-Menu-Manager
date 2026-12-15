<?php
/**
 * Settings: the style of the menu, the search, the add button, choosing a menu (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminMenuChoiceTest extends RMM_Admin_TestCase {

	public function test_style_of_the_menu_settings() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$menu = substr( $html, strpos( $html, 'id="cmm-subpanel-menu"' ) );
		$menu = substr( $menu, 0, strpos( $menu, 'id="cmm-subpanel-search"' ) );
		// In Style of the menu, its first tab Block (as the pictures' Caption block): no switch – the box, the colours, the shadow, always shown.
		$box = substr( $menu, strpos( $menu, '<div class="cmm-card cmm-menubox">' ) );
		$box = substr( $box, 0, strpos( $box, '<div id="cmm-msub-img"' ) );
		$this->assertMatchesRegularExpression( '#<div id="cmm-msub-block" role="tabpanel" aria-labelledby="cmm-mtab-block">\s*<div class="cmm-card cmm-menubox">#', $menu );
		$this->assertStringContainsString( 'aria-controls="cmm-msub-block"', $menu );
		$this->assertLessThan( strpos( $menu, 'cmm-mtab-img' ), strpos( $menu, 'cmm-mtab-block' ) );
		$this->assertGreaterThan( strpos( $menu, 'cmm-menucontent' ), strpos( $menu, 'cmm-menubox' ) );
		$this->assertMatchesRegularExpression( '#^<div class="cmm-card cmm-menubox">\s*<div class="cmm-boxset__more">#', $box );
		$this->assertStringNotContainsString( 'menubox_box', $menu );
		$this->assertStringNotContainsString( 'cmm-box-on', $box );
		$this->assertStringNotContainsString( 'Content of the menu <span', $menu );
		$this->assertStringContainsString( 'data-prefix="menubox"', $box );
		$this->assertMatchesRegularExpression( '#name="s\[menubox_margin\]\[d\]\[2\]"[^>]*placeholder="18"#', $box, 'As now: 18px under it, greyed.' );
		$at = array();
		foreach ( array( 'Background-color', 'Border-style', 'Border-color', 'name="s[menubox_shadow]"' ) as $part ) {
			$at[] = strpos( $box, $part );
		}
		$sorted = $at;
		sort( $sorted );
		$this->assertSame( $sorted, $at );
		$this->assertNotContains( false, $at );
		$this->assertSame( 2, substr_count( $box, 'cmm-bdep is-off' ) );
		$this->assertSame( -1, substr_count( $box, '<div' ) - substr_count( $box, '</div>' ), 'The card closed, then its tab (opened before the slice).' );
		// Saved as the block of a category.
		$_POST                = array(
			's' => array(
				'menubox_padding'      => array( 'd' => array( '5000', '', '', '' ) ),
				'menubox_padding_link' => '1',
				'menubox_bg'           => '#fafafa',
				'menubox_bs'           => 'dashed',
				'menubox_border_color' => 'red;}',
				'menubox_shadow'       => '1',
			),
		);
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$s = get_option( 'cmm_settings' );
		$this->assertSame( array( 999, 999, 999, 999 ), array_map( 'intval', $s['menubox_padding']['d'] ) );
		$this->assertSame( array( '', '#fafafa', 'dashed', '', 1 ), array( $s['menubox_box'], $s['menubox_bg'], $s['menubox_bs'], $s['menubox_border_color'], $s['menubox_shadow'] ) );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'menubox_box' => '0' ) )['menubox_box'], 'No switch: not saved.' );
		$this->assertTrue( cmm_menustyle_on( $s ) );
	}

	public function test_presets_of_the_menu() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$menu = substr( $html, strpos( $html, 'id="cmm-subpanel-menu"' ) );
		$menu = substr( $menu, 0, strpos( $menu, 'id="cmm-subpanel-search"' ) );
		// First in the tab: Presets – Classic (the menu as it looks: photo, name, description, dishes), chosen; Photo at the side.
		$card = substr( $menu, strpos( $menu, '<div class="cmm-card cmm-menupreset">' ) );
		$card = substr( $card, 0, strpos( $card, 'cmm-menuside' ) );
		$this->assertLessThan( strpos( $menu, 'cmm-menucontent' ), strpos( $menu, 'cmm-menupreset' ) );
		$this->assertStringContainsString( '<h3 class="cmm-label-row">Presets <span class="cmm-tip"', $card );
		$this->assertSame( 3, substr_count( $card, 'class="cmm-tilepick__item"' ) );
		$this->assertMatchesRegularExpression( '#<input type="radio" name="s\[menu_preset\]" value="top" >\s*<span class="cmm-menudemo cmm-menudemo--top" aria-hidden="true">.*?<span class="cmm-tilepick__label">Name above the photo</span>#s', $card );
		$this->assertMatchesRegularExpression( '#<input type="radio" name="s\[menu_preset\]" value="side" >\s*<span class="cmm-menudemo cmm-menudemo--side" aria-hidden="true">#', $card );
		// Its side: in Style of the menu → Photo, Arrangement last after Over the top edge, a list (Left / Right), only with
		// Photo at the side (admin-cart.js: .cmm-tile-only).
		$this->assertStringNotContainsString( 's[menu_side]', $card );
		$this->assertMatchesRegularExpression( '#</fieldset>\s*</div>\s*<div class="cmm-card cmm-menucontent">#', $menu, 'No card of its own.' );
		$this->assertMatchesRegularExpression( '#name="s\[menuimg_lift\]\[m\]".*?<p class="cmm-field cmm-tile-only cmm-menuside" data-tile="s\[menu_preset\]" data-layouts="\[&quot;side&quot;,&quot;top&quot;\]" hidden><label for="cmm-menu-side" class="cmm-label-row">Arrangement <span class="cmm-tip"[^>]*><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span></label>\s*<select id="cmm-menu-side" name="s\[menu_side\]">\s*<option value="left"\s+selected=\'selected\'>Left</option>\s*<option value="right" >Right</option>\s*</select>\s*</p>\s*</div>#s', $menu );
		$photo = substr( $menu, strpos( $menu, 'id="cmm-msub-img"' ) );
		$this->assertStringNotContainsString( 's[menuimg_box]', $menu, 'The photo\'s style: no switch, no title.' );
		$this->assertMatchesRegularExpression( '#<div class="cmm-ci-box">\s*<div class="cmm-boxset__more">#', $photo );
		$this->assertStringContainsString( 'cmm-menuside', substr( $photo, 0, strpos( $photo, 'id="cmm-msub-title"' ) ) );
		$this->assertMatchesRegularExpression( '#id="cmm-menuimg-ratio-w"[^>]*placeholder="16"#', $menu, 'Classic: 16 : 9 greyed.' );
		$this->settings( array( 'menu_preset' => 'side', 'menu_side' => 'right' ) );
		$side = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'class="cmm-menudemo cmm-menudemo--side cmm-menudemo--right"', $side );
		$this->assertMatchesRegularExpression( '#data-layouts="\[&quot;side&quot;,&quot;top&quot;\]">#', $side, 'Shown with Photo at the side.' );
		$this->assertMatchesRegularExpression( '#<option value="right"\s+selected=\'selected\'>Right</option>#', $side );
		$this->assertMatchesRegularExpression( '#id="cmm-menuimg-ratio-w"[^>]*placeholder="4"#', $side, 'At the side: upright, 4 : 5 greyed.' );
		// Name above the photo: its tile turned with Right too, Arrangement shown, upright greyed.
		$this->settings( array( 'menu_preset' => 'top' ) );
		$top = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'class="cmm-menudemo cmm-menudemo--top cmm-menudemo--right"', $top );
		$this->assertMatchesRegularExpression( '#data-layouts="\[&quot;side&quot;,&quot;top&quot;\]">#', $top );
		$this->assertMatchesRegularExpression( '#id="cmm-menuimg-ratio-w"[^>]*placeholder="4"#', $top );
		$this->assertSame( 'top', CMM_Admin::sanitize_settings( array( 'menu_preset' => 'top' ) )['menu_preset'] );
		$this->settings( array( 'menu_preset' => 'classic', 'menu_side' => 'left' ) );
		$this->assertSame( 'right', CMM_Admin::sanitize_settings( array( 'menu_side' => 'right' ) )['menu_side'] );
		$this->assertSame( 'left', CMM_Admin::sanitize_settings( array( 'menu_side' => 'top' ) )['menu_side'] );
		$this->assertSame( 'side', CMM_Admin::sanitize_settings( array( 'menu_preset' => 'side' ) )['menu_preset'] );
		$this->assertMatchesRegularExpression( '#<input type="radio" name="s\[menu_preset\]" value="classic"  checked=\'checked\'>\s*<span class="cmm-menudemo cmm-menudemo--classic" aria-hidden="true"><b></b><em></em><s></s><i>(<u></u>){4}</i></span>\s*<span class="cmm-tilepick__label">Classic</span>#', $card );
		// Style of the menu → Photo: Over the top edge, as a category's photo, after its proportions; saved 0–999 px.
		$this->assertMatchesRegularExpression( '#cmm-menuimg-ratio-w.*?Over the top edge.*?name="s\[menuimg_lift\]\[d\]"#s', $menu );
		$this->assertSame( array( 'd' => '999', 't' => '', 'm' => '40' ), CMM_Admin::sanitize_settings( array( 'menuimg_lift' => array( 'd' => '5000', 't' => 'x', 'm' => '40' ) ) )['menuimg_lift'] );
		// Saved: only a preset that exists.
		$this->assertSame( 'classic', CMM_Admin::sanitize_settings( array( 'menu_preset' => 'classic' ) )['menu_preset'] );
		$this->assertSame( 'classic', CMM_Admin::sanitize_settings( array( 'menu_preset' => 'nope' ) )['menu_preset'] );
		$this->assertSame( 'classic', cmm_settings()['menu_preset'] );
	}

	public function test_the_block_at_the_top_takes_what_is_empty_from_normal() {
		$none = array( '', '', '', '' );
		$s    = CMM_Admin::sanitize_settings(
			array(
				'tabsbox_margin'            => array( 'd' => array( '30', '5', '30', '5' ) ),
				'tabsbox_padding'           => array( 'd' => array( '20', '20', '20', '20' ), 'm' => array( '8', '8', '8', '8' ) ),
				'tabsbox_padding_unit'      => array( '%', '%', '%', '%' ),
				'tabsfix_padding'           => array( 'd' => $none, 't' => array( '6', '', '', '' ) ),
				'tabsfix_bs'                => 'wavy',
				'tabsbox_shadow_mode_fixed' => 'own',
				'tabsbox_shadow_y_fixed'    => '99',
			)
		);
		$this->assertSame( array( '', 'own', '50', '' ), array( $s['tabsfix_bs'], $s['tabsbox_shadow_mode_fixed'], (string) $s['tabsbox_shadow_y_fixed'], (string) $s['tabsbox_shadow_x_fixed'] ) );
		$box = cmm_tabsfix_box( $s );
		// Empty on the computer: normal's with its unit; its own from the tablet on; the other sides normal's of that screen.
		$this->assertEquals( array( 20, '%' ), $box['padding']['d'][0] );
		$this->assertEquals( array( 6, 'px' ), $box['padding']['t'][0] );
		$this->assertEquals( array( 6, 'px' ), $box['padding']['m'][0] );
		$this->assertEquals( array( 8, '%' ), $box['padding']['m'][1] );
		// The space over and under it is not taken over.
		$this->assertEquals( array( array( 0, 'px' ), array( 5, 'px' ), array( 0, 'px' ), array( 5, 'px' ) ), $box['margin']['d'] );
		$this->assertFalse( cmm_tabsfix_on( cmm_default_settings() ) );
	}

	public function test_the_block_round_the_menu_tabs_is_saved() {
		$side = array( '10', '20', '10', '20' );
		$s    = CMM_Admin::sanitize_settings(
			array(
				'tabsbox_padding'      => array( 'd' => $side, 't' => array( '', '', '', '' ), 'm' => array( 'x', '5', '-3', '' ) ),
				'tabsbox_radius_unit'  => array( '%', 'px', 'em', 'px' ),
				'tabsbox_bg'           => '#faf6ef',
				'tabsbox_border_color' => 'red;}',
				'tabsbox_bs'           => 'dotted',
				'tabsbox_shadow'       => '1',
				'tabsbox_shadow_blur'  => '900',
			)
		);
		$this->assertSame( $side, array_map( 'strval', $s['tabsbox_padding']['d'] ) );
		$this->assertSame( array( '#faf6ef', '', 'dotted', 1, 100, 8 ), array( $s['tabsbox_bg'], $s['tabsbox_border_color'], $s['tabsbox_bs'], $s['tabsbox_shadow'], $s['tabsbox_shadow_blur'], $s['tabsbox_shadow_y'] ) );
		$this->assertSame( 'px', $s['tabsbox_radius_unit'][2] );
		$this->assertTrue( cmm_tabsbox_on( $s ) );
		// The menu's own block is another one.
		$this->assertSame( '', $s['menubox_bg'] );
		$this->assertFalse( cmm_tabsbox_on( cmm_default_settings() ) );
	}

	public function test_icon_of_the_menu_tabs() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		// Style of the menu choice tabs: Block, Image (the menu picture or an icon), Text – no tab of its own for the icon.
		$at = -1;
		foreach ( array( 'id="cmm-ttab-block"', 'id="cmm-ttab-img"', 'data-sub="img">Image</button>', 'id="cmm-ttab-typo"', 'id="cmm-tsub-img" role="tabpanel" aria-labelledby="cmm-ttab-img" hidden>', 'id="cmm-tsub-typo"' ) as $needle ) {
			$pos = strpos( $sp, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertStringNotContainsString( 'cmm-ttab-icon', $sp );
		$img = substr( $sp, strpos( $sp, 'id="cmm-tsub-img"' ) );
		$img = substr( $img, 0, strpos( $img, 'id="cmm-tsub-typo"' ) );
		// Its switch on each screen by the title, the states and the screens; Kind (Menu picture by default) – the fields of the kind chosen.
		$this->assertMatchesRegularExpression( '#class="cmm-tp-show" name="s\[menunav_pics\]\[d\]" value="1" aria-label="Image – [^"]+"\s*> Image</label>#', $img );
		$this->assertMatchesRegularExpression( '#<span class="cmm-card__states">\s*<span class="cmm-states".*?</span>\s*<span class="cmm-devices"#s', $img );
		$this->assertMatchesRegularExpression( '#<select id="cmm-timg-kind" class="cmm-tabimg-kind" name="s\[tabimg_kind\]">\s*<option value="photo"\s+selected=\'selected\'>Menu picture</option>\s*<option value="icon" >Icon</option>#', $img );
		$this->assertStringContainsString( '<div class="cmm-tabimg-for" data-kind="icon" hidden>', $img );
		$this->assertStringContainsString( '<div class="cmm-tabimg-for" data-kind="photo">', $img );
		// The menu picture: as the icon's, without choosing an icon and its colour.
		$photo = substr( $img, strpos( $img, 'data-kind="photo"' ) );
		$at    = -1;
		foreach ( array( 'name="s[menunav_pos][d]"', 'name="s[menunav_img][d]"', 'name="s[menunav_radius][d]"', 'name="s[menunav_pad][d]"', 'name="s[menunav_bg]"', 'name="s[menunav_bg_hover]"', 'name="s[menunav_bg_active]"' ) as $needle ) {
			$pos = strpos( $photo, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertStringNotContainsString( 'menunav_shape', $img, 'Its corners: Border-radius (empty: round).' );
		$this->assertMatchesRegularExpression( '#name="s\[menunav_radius\]\[d\]"[^>]*placeholder="16"#', $photo, 'Round: half of 32.' );
		$this->assertStringNotContainsString( 'iconpick', $photo );
		$this->assertStringNotContainsString( 'Color</span>', $photo );
		$icon = substr( $img, strpos( $img, 'data-kind="icon"' ) );
		$icon = substr( $icon, 0, strpos( $icon, 'data-kind="photo"' ) );
		// The icon: the picker (none yet), Placement, Size, Border-radius, Padding on each screen; Color and Background-color in each state.
		$this->assertMatchesRegularExpression( '#<div class="cmm-field cmm-iconpick" data-src="[^"]*/assets/icons/fa-icons\.json" data-search="Search icons" data-solid="Solid" data-regular="Regular" data-close="Close" data-none="No icons found\.">#', $icon );
		$this->assertStringContainsString( '<input type="hidden" class="cmm-iconpick__value" name="s[tabicon]" value="">', $icon );
		$this->assertMatchesRegularExpression( '#<button type="button" class="button-link cmm-iconpick__remove" hidden>Remove</button>#', $icon );
		$at = -1;
		foreach ( array( 'cmm-iconpick', 'name="s[tabicon_pos][d]"', 'name="s[tabicon_size][d]"', 'name="s[tabicon_radius][d]"', 'name="s[tabicon_pad][d]"', 'name="s[tabicon_color]"', 'name="s[tabicon_bg]"', 'name="s[tabicon_color_hover]"', 'name="s[tabicon_bg_active]"' ) as $needle ) {
			$pos = strpos( $icon, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '#name="s\[tabicon_size\]\[d\]"[^>]*placeholder="16"#', $icon );
		// The category and filter buttons: no icon.
		$this->assertSame( 1, substr_count( $html, 'name="s[tabicon]"' ) );
		$this->assertArrayNotHasKey( 'chips_icon', cmm_default_settings() );
		// Saving: an icon of the set, its path kept; an unknown one: none; the numbers and colours clean.
		$out = CMM_Admin::sanitize_settings( array( 'tabicon' => 's:utensils', 'tabicon_pos' => array( 'd' => 'right', 't' => 'x', 'm' => 'left' ), 'tabicon_size' => array( 'd' => '500', 't' => '', 'm' => '12' ), 'tabicon_color_hover' => 'red;}', 'tabicon_bg' => '#ffeecc' ) );
		$this->assertSame( 's:utensils', $out['tabicon'] );
		$this->assertSame( array( 512, 512 ), array_slice( $out['tabicon_svg'], 0, 2 ) );
		$this->assertMatchesRegularExpression( '/^M[0-9A-Za-z .,\-]+$/', $out['tabicon_svg'][2] );
		$this->assertSame( array( 'd' => 'right', 't' => '', 'm' => 'left' ), $out['tabicon_pos'] );
		$this->assertSame( array( 'd' => 64, 't' => '', 'm' => 12 ), $out['tabicon_size'] );
		$this->assertSame( array( '', '#ffeecc' ), array( $out['tabicon_color_hover'], $out['tabicon_bg'] ) );
		$this->assertNotNull( cmm_fa_icon( 'r:heart' ) );
		foreach ( array( 's:no-such-icon', 'x:utensils', '<svg>', 'r:utensils-' ) as $bad ) {
			$out = CMM_Admin::sanitize_settings( array( 'tabicon' => $bad ) );
			$this->assertSame( array( '', array() ), array( $out['tabicon'], $out['tabicon_svg'] ), $bad );
		}
		$this->assertNull( cmm_tabicon_path( array( 10, 10, 'M0 0"/><script>' ) ) );
		// Chosen: the picker shows it, Remove shown.
		$this->settings( array( 'tabicon' => 's:utensils', 'tabicon_svg' => cmm_fa_icon( 's:utensils' ) ) );
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( 'name="s[tabicon]" value="s:utensils">', $html );
		$this->assertMatchesRegularExpression( '#<button type="button" class="cmm-iconpick__now" aria-label="Choose an icon"><svg viewBox="0 0 512 512" aria-hidden="true"><path d="M#', $html );
		$this->assertStringContainsString( '<button type="button" class="button-link cmm-iconpick__remove">Remove</button>', $html );
		$this->settings( array( 'tabicon' => '', 'tabicon_svg' => array() ) );
		// The set: in the plugin, made by tools/build-fa-icons.php.
		$set = json_decode( (string) file_get_contents( dirname( __DIR__ ) . '/assets/icons/fa-icons.json' ), true );
		$this->assertGreaterThan( 1000, count( $set['icons'] ) );
	}

	public function test_style_of_the_search() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-search"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-catnav"' ) );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', $sp );
		$this->assertStringNotContainsString( 'name="s[search_box]"', $sp, 'No switch: on when set, as the other styles.' );
		$this->assertStringNotContainsString( 'Content of the search', $sp );
		$box = substr( $sp, strpos( $sp, 'id="cmm-src-block"' ) );
		$box = substr( $box, 0, strpos( $box, 'id="cmm-src-typo"' ) );
		// As the other tabs: Behaviour (what, where, how many found), Arrangement, the Style of the search in tabs
		// (Block – the field itself, Text, Search button).
		$at = array();
		foreach ( array( 'Behaviour <span', 's[search_scope]', 's[search_count]', 's[search_clear]', 'Arrangement <span', 's[search_place]', 'Style of the search <span', 'id="cmm-src-block-tab"', 'id="cmm-src-typo-tab"', 'id="cmm-src-btn-tab"', 'id="cmm-src-block"', 'cmm-blockstates">Block', 'name="s[search_bg]"', 's[search_font_size]', 'cmm-searchbtn-on' ) as $part ) {
			$at[ $part ] = strpos( $sp, $part );
		}
		$this->assertNotContains( false, $at );
		$sorted = $at;
		asort( $sorted );
		$this->assertSame( array_keys( $at ), array_keys( $sorted ) );
		$this->assertStringNotContainsString( 'What is searched', $sp );
		// Arrangement: the place of the field without a label of its own (the card title says it).
		$this->assertStringNotContainsString( '<label for="cmm-search-place">', $sp );
		$this->assertStringContainsString( '<select id="cmm-search-place" name="s[search_place]" aria-label="Place of the field">', $sp );
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/admin.css' );
		$this->assertStringContainsString( '.cmm-searchset .cmm-sizegrid + .cmm-choice { margin-top: 16px; }', $css, 'Its switches under the row: the dish cards\' space.' );
		$this->assertStringNotContainsString( '.cmm-sizegrid--search { margin-bottom', $css );
		$this->assertStringNotContainsString( '>The field <', $sp );
		$this->assertStringContainsString( '<div role="tabpanel" id="cmm-src-typo" aria-labelledby="cmm-src-typo-tab" hidden>', $sp );
		$this->assertStringContainsString( '<div role="tabpanel" id="cmm-src-btn" aria-labelledby="cmm-src-btn-tab" hidden>', $sp );
		$content = substr( $sp, strpos( $sp, 'cmm-searchcontent' ) );
		$this->assertSame( 1, substr_count( $content, 'cmm-searchset__more' ), 'Only the Style card is shown with the search (its parts inside it).' );
		// Its shadow inside it (no card of its own), after Border-style and Border-color.
		$this->assertSame( 1, substr_count( $sp, 'name="s[search_shadow]"' ) );
		$this->assertLessThan( strpos( $box, 'name="s[search_shadow]"' ), strpos( $box, 'Border-color' ) );
		$this->assertLessThan( strpos( $box, 'Border-color' ), strpos( $box, 'Border-style' ) );
		// Background-color first (normal / focus), as the other styles; not in Text any more.
		$this->assertLessThan( strpos( $box, 'Border-style' ), strpos( $box, 'name="s[search_bg]"' ) );
		$this->assertStringContainsString( 'name="s[search_bg_focus]"', $box );
		$this->assertSame( 1, substr_count( $sp, 'name="s[search_bg]"' ) );
		$this->assertMatchesRegularExpression( '#<div class="cmm-stateonly" data-group="search" data-state="normal">\s*<div class="cmm-field">\s*<span class="cmm-boxset__label"><label>Background-color</label></span>#', $box );
		$this->assertMatchesRegularExpression( '#cmm-blockstates">Block <span class="cmm-tip"[^>]*>.*?</span></span><span class="cmm-card__states">.*?</h3>\s*<div class="cmm-boxset__more">#s', $box, 'Its fields always shown.' );
		$in = substr( $box, strpos( $box, '<div class="cmm-boxset__more"' ) );
		$in = substr( $in, 0, strpos( $in, '<div class="cmm-mi-shadow">' ) );
		$this->assertGreaterThan( 0, substr_count( $in, '<div' ) - substr_count( $in, '</div>' ), 'The shadow in the style.' );
		// The colour in each state: its field inside the state wrapper, its label over it (as the dish card's).
		$this->assertMatchesRegularExpression( '#<div class="cmm-stateonly" data-group="search" data-state="normal">\s*<div class="cmm-field cmm-bdep">\s*<span class="cmm-boxset__label"><label>Border-color</label></span>#', $box );
		$this->assertStringNotContainsString( 'cmm-stateonly cmm-field', $box );
		$this->assertStringNotContainsString( 'cmm-bdep is-off', $box, 'The border it has now (1px): its style and colour in use.' );
		// Every row of fields in the tab: 4 in a row (as the other tabs); the colours with their labels over them.
		preg_match_all( '#<div class="cmm-sizegrid([^"]*)"#', $sp, $grids );
		$this->assertCount( 4, $grids[1] );
		foreach ( $grids[1] as $cls ) {
			$this->assertStringStartsWith( ' cmm-sizegrid--4', $cls );
		}
		$this->assertStringNotContainsString( 'cmm-namepic', $sp );
		$this->assertMatchesRegularExpression( '#<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typogrid cmm-textrow">\s*<div class="cmm-field">\s*<div class="cmm-resp__head"><label for="cmm-search-font">Font-family</label></div>.*?name="s\[search_font_size\]\[d\]".*?name="s\[search_font_weight\]\[d\]".*?<div class="cmm-field cmm-stateonly" data-group="search" data-state="normal">\s*<div class="cmm-resp__head"><span>Color</span></div>#s', $sp );
		// The tab and its card: Text, as the other parts (not Typography).
		$this->assertStringContainsString( 'data-sub="typo">Text</button>', $sp );
		$this->assertStringNotContainsString( 'Typography', $sp );
		$r = CMM_Admin::sanitize_settings( array( 'search_font' => 'heading', 'search_font_weight' => array( 'd' => '700', 't' => '950', 'm' => '' ) ) );
		$this->assertSame( array( 'heading', array( 'd' => '700', 't' => '', 'm' => '' ) ), array( $r['search_font'], $r['search_font_weight'] ) );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'search_font' => 'x' ) )['search_font'] );
		// The search button: only its look and place; its colours are the main button's (Basics → Buttons).
		$this->assertStringContainsString( 'name="s[search_btn_view]"', $sp );
		$this->assertStringContainsString( 'name="s[search_btn_place]"', $sp );
		$this->assertStringNotContainsString( 's[search_btn_bg', $sp );
		$this->assertStringNotContainsString( 's[search_btn_color', $sp );
		$this->assertArrayNotHasKey( 'search_btn_bg', CMM_Admin::sanitize_settings( array( 'search_btn_bg' => '#ff0000' ) ) );
		$this->assertArrayNotHasKey( 'search_btn_bg', cmm_default_settings() );
	}

	public function test_basics_in_the_shared_design() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$base = substr( $html, strpos( $html, 'id="cmm-subpanel-base"' ) );
		$base = substr( $base, 0, strpos( $base, 'id="cmm-subpanel-menus"' ) );
		// Colours and shape: Colours (5, 4 in a row, the name over the colour), then Shape (Border-radius).
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-basecolors">\s*<h3 class="cmm-label-row">Colours .*?<div class="cmm-sizegrid cmm-sizegrid--4">/s', $base );
		foreach ( array( 'accent_color', 'text_color', 'muted_color', 'bg_color', 'card_color' ) as $k ) {
			$this->assertMatchesRegularExpression( '/<div class="cmm-resp__head"><span>[^<]+<\/span><\/div>\s*<span class="cmm-color-pick"[^>]*>\s*<input type="hidden" class="cmm-color-pick__value" name="s\[' . $k . '\]"/', $base, $k );
		}
		$this->assertMatchesRegularExpression( '/<div class="cmm-card cmm-baseshape">\s*<h3>Shape<\/h3>\s*<div class="cmm-sizegrid cmm-sizegrid--4">\s*<p class="cmm-field"><label for="cmm-radius" class="cmm-label-row">Border-radius \(px\)/', $base );
		$this->assertStringNotContainsString( 'cmm-row', $base );
		// Fonts: one row of 4, the base size as Font-size.
		$this->assertStringContainsString( '<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__fonts">', $base );
		$this->assertStringNotContainsString( 'Base size', $base );
		// Buttons: the states by the title, the colours in a row of 4 for each state; no table.
		$this->assertStringNotContainsString( 'cmm-btnset__colors', $base );
		foreach ( array( 'btn1', 'btn2' ) as $p ) {
			$this->assertStringContainsString( '<span class="cmm-states" role="group" aria-label="State" data-group="' . $p . '">', $base );
			foreach ( array( 'bg', 'color', 'bcolor' ) as $i ) {
				foreach ( array( 'normal' => '', 'hover' => '_hover', 'active' => '_active' ) as $st => $sfx ) {
					$this->assertMatchesRegularExpression( '/<div class="cmm-field cmm-stateonly" data-group="' . $p . '" data-state="' . $st . '"' . ( $sfx ? ' hidden' : '' ) . '>\s*<div class="cmm-resp__head"><span>[A-Za-z-]+<\/span><\/div>\s*<span class="cmm-color-pick"[^>]*>\s*<input type="hidden" class="cmm-color-pick__value" name="s\[' . $p . '_' . $i . $sfx . '\]"/', $base, "$p $i $st" );
				}
			}
		}
	}

	public function test_add_button_settings_in_the_dish_cards() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$base = substr( $html, strpos( $html, 'id="cmm-subpanel-base"' ) );
		$base = substr( $base, 0, strpos( $base, 'id="cmm-subpanel-menus"' ) );
		// Basics → Buttons: only the look of the buttons, no “Add” of the dish cards.
		foreach ( array( 's[add_view]', 's[add_text]', 's[add_added_text]', 'on the dish cards' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $base, $gone );
		}
		// Dish cards → Style of the dish card → Button: the switches, then one row of 4 – Width, Look, Text, Text when added.
		$btn = substr( $html, strpos( $html, 'id="cmm-dcc-button"' ) );
		$btn = substr( $btn, 0, strpos( $btn, 'id="cmm-subpanel-window"' ) );
		$this->assertStringContainsString( 'class="cmm-dcc-btnpanel"', $btn );
		$at = -1;
		foreach ( array( 'name="s[show_add]"', 'name="s[card_qty]"', 'name="s[cart_card_button]"', '<div class="cmm-sizegrid cmm-sizegrid--4">', 'name="s[card_btn_full][d]"', 'name="s[add_view]"', 'name="s[add_text]"', 'name="s[add_added_text]"' ) as $needle ) {
			$pos = strpos( $btn, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertSame( 1, substr_count( $html, 'name="s[add_view]"' ) );
		// Saved as before.
		$r = CMM_Admin::sanitize_settings( array( 'add_view' => 'link', 'add_text' => 'Bestill', 'add_added_text' => 'Lagt til' ) );
		$this->assertSame( array( 'link', 'Bestill', 'Lagt til' ), array( $r['add_view'], $r['add_text'], $r['add_added_text'] ) );
	}

		public function test_choosing_a_menu_behaviour() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		// The first card, as Choosing a category → Behaviour: staying at the top, then the click and the space above (greyed while off).
		$this->assertLessThan( strpos( $sp, 'Look of choosing a menu' ), strpos( $sp, '<h3>Behaviour</h3>' ) );
		$this->assertStringContainsString( '<div class="cmm-card cmm-catset cmm-menuset">', $sp );
		$this->assertStringContainsString( '<select id="cmm-menu-mode" name="s[menunav_mode]">', $sp );
		$this->assertMatchesRegularExpression( '/<option value="filter"\s+selected=/', $sp );
		$this->assertStringContainsString( 'id="cmm-menu-sticky" class="cmm-stick-switch" name="s[menunav_sticky]" value="1" >', $sp );
		$this->assertMatchesRegularExpression( '/<div class="cmm-dcc-dep cmm-stick-dep is-off">\s*.*?name="s\[menunav_offset\]\[d\]"/s', $sp );
		// Saved: the mode (a wrong one: filter), the switch, the space per screen (empty kept, at most 300).
		$r = CMM_Admin::sanitize_settings( array( 'menunav_mode' => 'anchor', 'menunav_sticky' => '1', 'menunav_offset' => array( 'd' => '500', 't' => '', 'm' => 'x' ) ) );
		$this->assertSame( array( 'anchor', 1, array( 'd' => '300', 't' => '', 'm' => '' ) ), array( $r['menunav_mode'], $r['menunav_sticky'], $r['menunav_offset'] ) );
		$r = CMM_Admin::sanitize_settings( array( 'menunav_mode' => 'x' ) );
		$this->assertSame( array( 'filter', 0 ), array( $r['menunav_mode'], $r['menunav_sticky'] ) );
	}

	public function test_choosing_a_menu_tabs() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		// The first card: the look of choosing a menu (tabs or pictures).
		$this->assertStringContainsString( 'Look of choosing a menu <span', $sp );
		$this->assertStringNotContainsString( 'Several menus on a page', $sp );
		// Two tiles, as Card view in Dish cards: Tabs (chosen by default) or Images; no list.
		$this->assertStringNotContainsString( '<select id="cmm-menus-nav"', $sp );
		$this->assertStringContainsString( '<fieldset class="cmm-field cmm-tilepick cmm-menusview">', $sp );
		$this->assertSame( 2, substr_count( $sp, 'class="cmm-menus-nav" name="s[menus_nav]"' ) );
		$this->assertMatchesRegularExpression( '/name="s\[menus_nav\]" value="tabs"\s+checked=/', $sp );
		$this->assertStringContainsString( '<span class="cmm-tilepick__label">Tabs</span>', $sp );
		$this->assertStringContainsString( '<span class="cmm-tilepick__label">Images</span>', $sp );
		$this->assertSame( 'images', CMM_Admin::sanitize_settings( array( 'menus_nav' => 'images' ) )['menus_nav'] );
		// The tabs' presets: five, the pills chosen; each with its little picture.
		$this->assertStringContainsString( 'Presets <span', $sp );
		$this->assertStringNotContainsString( 'Look of the tabs', $sp );
		$this->assertSame( 5, substr_count( $sp, 'name="s[tabs_style]"' ) );
		foreach ( array( 'buttons', 'underline', 'segmented', 'outline' ) as $k ) {
			$this->assertStringContainsString( 'name="s[tabs_style]" value="' . $k . '" >', $sp, $k );
			$this->assertStringContainsString( 'cmm-tabdemo cmm-tabdemo--' . $k, $sp, $k );
		}
		$this->assertStringContainsString( '"outline":{"gap":8', html_entity_decode( $sp ), 'The numbers of the outline for admin-cart.js.' );
		$this->assertStringContainsString( 'name="s[tabs_style]" value="pill"  checked=', $sp );
		// The category tabs and the filter buttons: the same five.
		$this->assertSame( 5, substr_count( $html, 'name="s[chips_style]"' ) );
		$this->assertSame( 5, substr_count( $html, 'name="s[filt_style]"' ) );
		$this->assertSame( count( cmm_tab_styles( 'filt' ) ), count( cmm_tab_styles() ) );
		// As Dish cards: Arrangement, its fields 4 in a row; then Style of the menu choice tabs (as Menu → Style of the menu): Block (the tab's own style card), Photo and Text in tabs.
		$this->assertStringContainsString( 'Arrangement <span', $sp );
		$this->assertStringNotContainsString( '>Alignment <span', $sp );
		$before = substr( $sp, 0, strpos( $sp, 'name="s[tabs_align][d]"' ) );
		$this->assertStringStartsWith( '<div class="cmm-sizegrid cmm-sizegrid--4">', substr( $before, strrpos( $before, '<div class="cmm-sizegrid' ) ) );
		$order = array( 'Presets <span', 'Arrangement <span', 'Style of the menu choice tabs <span', 'id="cmm-ttab-block"', 'id="cmm-ttab-one"', 'id="cmm-ttab-img"', 'id="cmm-ttab-typo"', 'id="cmm-tsub-block" role="tabpanel" aria-labelledby="cmm-ttab-block">', 'name="s[tabsbox_margin][d][0]"', 'name="s[tabsbox_bg]"', 'name="s[tabsbox_bs]"', 'name="s[tabsbox_border_color]"', 'data-state="fixed" data-group="tabsbox" data-normal="tabsbox" hidden>', 'name="s[tabsfix_margin][d][0]"', 'name="s[tabsfix_bg]"', 'name="s[tabsfix_bs]"', 'name="s[tabsbox_shadow_x]"', 'name="s[tabsbox_shadow_mode_fixed]"', 'id="cmm-tsub-one" role="tabpanel" aria-labelledby="cmm-ttab-one" hidden>', 'cmm-blockstates">One tab', 'name="s[tabs_margin][d][0]"', 'name="s[tabs_shadow_x]"', 'id="cmm-tsub-img" role="tabpanel" aria-labelledby="cmm-ttab-img" hidden>', 'name="s[menunav_pics][d]"', 'name="s[menunav_img][d]"', 'id="cmm-tsub-typo"', 'name="s[tabs_font]"', 'name="s[tabs_font_size][d]"', 'cmm-menus-allimg' );
		$this->assertStringNotContainsString( 'Content of the menu tabs', $sp );
		// One tab: no switch (on when set) – its title with a tip, the states, the fields always shown.
		$this->assertStringNotContainsString( 'name="s[tabs_box]"', $sp );
		$this->assertMatchesRegularExpression( '#<h3 class="cmm-label-row cmm-blockstates">One tab <span class="cmm-tip" tabindex="0" role="note" aria-label="The icons choose the screen[^"]*"[^>]*><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></span><span class="cmm-card__states">\s*<span class="cmm-states"#', $sp );
		$this->assertMatchesRegularExpression( '#cmm-blockstates.*?</h3>\s*<div class="cmm-boxset__more">#s', $sp );
		$this->assertSame( 1, substr_count( $sp, 'Style of the menu choice tabs <span' ), 'Its title once: the card\'s.' );
		$this->assertStringNotContainsString( 'name="s[chips_box]"', $html, 'The category tabs: no switch either, as the menu tabs.' );
		$this->assertStringNotContainsString( 'name="s[filt_box]"', $html, 'The filter buttons: no switch either.' );
		$at = -1;
		foreach ( $order as $needle ) {
			$pos = strpos( $sp, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/id="cmm-tsub-typo" role="tabpanel" aria-labelledby="cmm-ttab-typo" hidden>/', $sp );
		// The picture's fields 4 in a row; one Typography and one picture card for the tabs.
		$before = substr( $sp, 0, strpos( $sp, 'name="s[menunav_img][d]"' ) );
		$this->assertStringStartsWith( '<div class="cmm-sizegrid cmm-sizegrid--4">', substr( $before, strrpos( $before, '<div class="cmm-sizegrid' ) ) );
		$this->assertSame( 1, substr_count( $sp, 'name="s[tabs_font]"' ) );
		// Photo: the switch on each screen by the title (the screen icons), as Menu → Photo; its fields while on.
		foreach ( array( 'd', 't', 'm' ) as $dev ) {
			$this->assertSame( 1, substr_count( $sp, 'type="checkbox" class="cmm-tp-show" name="s[menunav_pics][' . $dev . ']"' ), $dev );
		}
		$photo = substr( $sp, strpos( $sp, 'id="cmm-tsub-img"' ) );
		$photo = substr( $photo, 0, strpos( $photo, 'id="cmm-tsub-typo"' ) );
		$this->assertStringContainsString( '<h3 class="cmm-label-row cmm-dmc-head">', $photo );
		$this->assertStringContainsString( 'cmm-devices', $photo );
		$this->assertStringContainsString( '<div class="cmm-tp-more" hidden>', $photo );
		$this->assertStringNotContainsString( '> Photo</label>', $photo );
		$this->assertMatchesRegularExpression( '/class="cmm-tp-show" name="s\[menunav_pics\]\[d\]" value="1" aria-label="Image – [^"]+"\s*> Image<\/label>/', $photo );
		// Style of the menu tabs, as the other styles: the switch, the frame, Background-color, Border-style, Border-color
		// (greyed without a border), the shadow inside; no Background-color in Typography; no separate shadow card.
		$st = substr( $sp, strpos( $sp, 'id="cmm-tsub-one"' ) ); // One tab.
		$st = substr( $st, 0, strpos( $st, 'cmm-menus-allimg' ) );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', substr( $sp, 0, strpos( $sp, 'cmm-menus-allimg' ) ) );
		$at = -1;
		foreach ( array( 'name="s[tabs_box]"', 'name="s[tabs_margin][d][0]"', 'name="s[tabs_bg]"', 'name="s[tabs_bg_hover]"', 'name="s[tabs_bg_active]"', 'name="s[tabs_border_style]"', 'name="s[tabs_bcolor]"', 'name="s[tabs_bcolor_active]"', 'class="cmm-mi-shadow"', 'name="s[tabs_shadow_x]"' ) as $needle ) {
			$pos = strpos( $st, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$typo = substr( $sp, strpos( $sp, 'id="cmm-tsub-typo"' ) );
		$typo = substr( $typo, 0, strpos( $typo, 'cmm-menus-allimg' ) );
		// Its tab: Text; inside, as Menu → Name: one grid 4 in a row, Font-family first, Color (each state) last.
		$this->assertStringContainsString( 'data-sub="typo">Text</button>', $sp );
		$this->assertStringNotContainsString( 'cmm-typorow', $typo );
		$this->assertSame( 1, substr_count( $typo, 'class="cmm-sizegrid' ) );
		$this->assertStringContainsString( '<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">', $typo );
		$at = -1;
		foreach ( array( 'name="s[tabs_font]"', 'name="s[tabs_font_size][d]"', 'name="s[tabs_font_weight][d]"', 'name="s[tabs_transform][d]"', 'name="s[tabs_letter][d]"', 'name="s[tabs_color]"', 'name="s[tabs_color_hover]"', 'name="s[tabs_color_active]"' ) as $needle ) {
			$pos = strpos( $typo, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/<div class="cmm-field cmm-stateonly cmm-tabcolor" data-p="tabs" data-state="normal" data-key="color">\s*<div class="cmm-resp__head"><span>Color<\/span><\/div>/', $typo );
		$this->assertStringNotContainsString( 's[tabs_bg', $typo );
		$this->assertStringContainsString( 'name="s[tabs_color]"', $typo );
		$this->assertSame( 1, substr_count( $sp, 'name="s[tabs_shadow_x]"' ) );
		// Each colour in its state's wrapper, the field inside (the label over the swatch); the pill look has a border: not greyed.
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="normal">\s*<div class="cmm-field cmm-tabcolor" data-p="tabs" data-state="normal" data-key="bg">/', $st );
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="hover" hidden>\s*<div class="cmm-field cmm-bdep cmm-tabcolor" data-p="tabs" data-state="hover" data-key="bcolor">/', $st );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep"><label for="cmm-tabs-border-style">', $st );
		// The category tabs: the same cards as the menu tabs, their own names (Presets, Arrangement, Style: Block, One tab, Image, Text).
		$cn = substr( $html, strpos( $html, '<div class="cmm-cats-tabs"' ) );
		$cn = substr( $cn, 0, strpos( $cn, 'id="cmm-cats-own"' ) );
		$this->assertStringNotContainsString( 'Alignment <span', $cn );
		$this->assertStringNotContainsString( 'Margin, border, padding &amp; radius', $cn );
		$this->assertStringContainsString( '> Image</label>', $cn ); // As the menu tabs: Image (a picture or an icon).
		$at = -1;
		foreach ( array( 'Presets <span', 'name="s[chips_style]" value="outline"', 'Arrangement <span', 'name="s[chips_align][d]"', 'Style of the category choice tabs <span', 'data-remember="cattabs"', 'id="cmm-chtab-block"', 'id="cmm-chtab-one"', 'id="cmm-chtab-img"', 'id="cmm-chtab-typo"', 'id="cmm-chsub-block"', 'name="s[chipsbox_margin][d][0]"', 'name="s[chipsbox_bg]"', 'name="s[chipsbox_bs]"', 'name="s[chipsbox_border_color]"', 'data-state="fixed" data-group="chipsbox" data-normal="chipsbox" hidden>', 'name="s[chipsfix_bg]"', 'name="s[chipsfix_bs]"', 'name="s[chipsfix_border_color]"', 'name="s[chipsbox_shadow_x]"', 'name="s[chipsbox_shadow_mode_fixed]"', 'id="cmm-chsub-one"', 'cmm-blockstates">One tab', 'name="s[chips_margin][d][0]"', 'name="s[chips_bg]"', 'name="s[chips_border_style]"', 'name="s[chips_bcolor]"', 'name="s[chips_shadow_x]"', 'id="cmm-chsub-img"', 'class="cmm-tp-show" name="s[catnav_pics][d]"', 'name="s[cat_chip_shape][d]"', 'name="s[chipimg_kind]"', 'name="s[chipicon]"', 'name="s[chipicon_pos][d]"', 'name="s[chipicon_bg_active]"', 'name="s[catnav_pos][d]"', 'name="s[cat_chip_img][d]"', 'name="s[catnav_radius][d]"', 'name="s[catnav_pad][d]"', 'name="s[catnav_bg_active]"', 'id="cmm-chsub-typo"', 'name="s[chips_font]"', 'name="s[chips_color_active]"' ) as $needle ) {
			$pos = strpos( $cn, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$ctypo = substr( $cn, strpos( $cn, 'id="cmm-chsub-typo"' ) );
		$this->assertStringContainsString( '<div class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid">', $ctypo );
		$this->assertStringNotContainsString( 's[chips_bg', $ctypo, 'Its background: in its style.' );
		$this->assertStringContainsString( 'data-p="chips" data-state="normal" data-key="color"', $ctypo );
		$this->assertStringContainsString( '<label for="cmm-chips-border-style">', $cn );
		$this->assertSame( 1, substr_count( $cn, 'name="s[chips_shadow_x]"' ), 'No shadow card of its own.' );
		// The filter buttons: as the menu tabs – Presets, Arrangement, Content (Text only: no picture), Style (the
		// background and the shadow inside); none of the old cards.
		$fl = substr( $html, strpos( $html, 'id="cmm-subpanel-filters"' ) );
		$fl = substr( $fl, 0, strpos( $fl, 'id="cmm-subpanel-dishes"' ) );
		foreach ( array( 'Alignment <span', 'Margin, border, padding &amp; radius', '>Typography <span', 'Look of the buttons', 'cmm-typorow', 'id="cmm-flsub-img"', 's[filt_img' ) as $old ) {
			$this->assertStringNotContainsString( $old, $fl, $old );
		}
		$at = -1;
		// As the menu and category tabs: Style of the filter buttons – Block, One button, Text (no image: Icons, above).
		foreach ( array( 'Presets <span', 'Arrangement <span', 'Style of the filter buttons <span', 'id="cmm-fltab-block"', 'id="cmm-fltab-one"', 'id="cmm-fltab-typo"', 'id="cmm-flsub-block" role="tabpanel" aria-labelledby="cmm-fltab-block">', 'name="s[filtbox_margin][d][0]"', 'name="s[filtbox_bg]"', 'name="s[filtbox_bs]"', 'data-state="fixed" data-group="filtbox" data-normal="filtbox" hidden>', 'name="s[filtfix_bg]"', 'name="s[filtbox_shadow_mode_fixed]"', 'id="cmm-flsub-one" role="tabpanel" aria-labelledby="cmm-fltab-one" hidden>', 'cmm-blockstates">One button', 'name="s[filt_bg]"', 'name="s[filt_border_style]"', 'name="s[filt_bcolor]"', 'name="s[filt_shadow_x]"', 'id="cmm-flsub-typo" role="tabpanel" aria-labelledby="cmm-fltab-typo" hidden>', 'name="s[filt_font]"', 'name="s[filt_color]"' ) as $needle ) {
			$pos = strpos( $fl, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertSame( 3, substr_count( $fl, 'role="tab"' ), 'Block, One button, Text.' );
		$this->assertStringNotContainsString( 'name="s[filtfix_margin]', $fl, 'At the top: no box of its own.' );
		$this->assertStringNotContainsString( 'Content of the filter buttons', $fl );
		$this->assertSame( 1, substr_count( $fl, 'name="s[filt_bg]"' ) );
		$this->assertSame( 1, substr_count( $fl, 'name="s[filt_shadow_x]"' ) );
	}

	public function test_choosing_a_menu_pictures() {
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$sp   = substr( $html, strpos( $html, 'id="cmm-subpanel-menus"' ) );
		$sp   = substr( $sp, 0, strpos( $sp, 'id="cmm-subpanel-menu"' ) );
		$pics = substr( $sp, strpos( $sp, 'cmm-menus-allimg' ) );
		// Presets: five (the name under the picture chosen); Placement only in the caption block; no overlay card; the old titles gone.
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_tile]"' ) );
		$this->assertSame( 5, substr_count( $pics, 'name="s[menus_preset]"' ) );
		$this->assertMatchesRegularExpression( '/class="cmm-menus-preset" name="s\[menus_preset\]" value="below"\s+checked=\'checked\'>/', $pics );
		foreach ( array( 'photo', 'dark', 'polaroid', 'outline' ) as $k ) {
			$this->assertStringContainsString( 'name="s[menus_preset]" value="' . $k . '" >', $pics, $k );
		}
		foreach ( array( 'Layout of the pictures', 'Size and shape', 'Margin, border, padding &amp; radius', '>Label <span', 'name="s[menus_shade_on]"' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $pics, $gone );
		}
		// The order: Presets, Arrangement (no aspect-ratio), Style of the menu choice pictures (as the tabs': the Block first –
		// the style of each picture, no switch –, then the caption block; Photo: aspect-ratio, the photo's corners, zoom), Picture for “All”.
		$order = array( '<h3>Presets</h3>', '<h3>Arrangement</h3>', 'name="s[menus_row][d]"', 'name="s[menus_gap][d]"', 'Style of the menu choice pictures <span', 'id="cmm-menus-lbl-style-tab"', 'id="cmm-menus-lbl-block-tab"', 'id="cmm-menus-lbl-photo-tab"', 'id="cmm-menus-lbl-name-tab"', 'id="cmm-menus-lbl-count-tab"', 'id="cmm-menus-lbl-style" aria-labelledby="cmm-menus-lbl-style-tab">', '<h3 class="cmm-label-row cmm-blockstates">Block <span class="cmm-tip"', 'name="s[menus_margin][d][0]"', 'name="s[menus_border_style]"', 'name="s[menus_border_color]"', 'class="cmm-mi-shadow"', 'name="s[menus_shadow_x]"', 'id="cmm-menus-lbl-photo"', 'name="s[menus_ratio_w][d]"', 'name="s[menus_img_radius][d]"', 'name="s[menus_zoom]"', 'id="cmm-menus-lbl-block"', '<h3 class="cmm-label-row">Picture for “All”', 'name="s[menus_all_img]"' );
		$at    = -1;
		foreach ( $order as $needle ) {
			$pos = strpos( $pics, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_ratio_w][d]"' ) );
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_shadow_x]"' ) );
		// No switch, the style's own title gone (the card's is the Style now); its fields always shown.
		$this->assertStringNotContainsString( 'name="s[menus_box]"', $pics );
		$this->assertStringNotContainsString( 'Content of the menu choice pictures', $pics );
		$this->assertSame( 1, substr_count( $pics, 'Style of the menu choice pictures <span' ) );
		$this->assertMatchesRegularExpression( '#cmm-blockstates.*?</h3>\s*<div class="cmm-boxset__more">#s', $pics );
		// Zoom on hover: in Content → Photo; the picture for “All”: its own card, before the style.
		$this->assertSame( 2, substr_count( $pics, 'name="s[menus_zoom]"' ), 'The hidden 0 and the checkbox.' );
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_all_img]"' ) );
		$this->assertSame( 1, substr_count( $pics, '<h3 class="cmm-label-row">Picture for “All”' ) );
		$ph = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-photo"' ) );
		$ph = substr( $ph, 0, strpos( $ph, 'id="cmm-menus-lbl-block"' ) );
		$this->assertMatchesRegularExpression( '/<\/div>\s*<label class="cmm-choice"><input type="hidden" name="s\[menus_zoom\]"/', $ph );
		$this->assertStringNotContainsString( 'menus_all_img', $ph );
		// The Block first: its tab chosen, its panel shown; the caption block's and the photo's hidden.
		$this->assertMatchesRegularExpression( '/id="cmm-menus-lbl-style-tab" aria-controls="cmm-menus-lbl-style" aria-selected="true"/', $pics );
		$this->assertStringContainsString( 'id="cmm-menus-lbl-block" aria-labelledby="cmm-menus-lbl-block-tab" hidden>', $pics );
		$this->assertStringContainsString( 'id="cmm-menus-lbl-photo" aria-labelledby="cmm-menus-lbl-photo-tab" hidden>', $pics );
		// The style: border-style and border-color in each state's wrapper, normal greyed without a border (none by default).
		$st = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-style"' ) );
		$st = substr( $st, 0, strpos( $st, 'id="cmm-menus-lbl-photo"' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep is-off"><label for="cmm-menus-border-style">Border-style</label>', $st );
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="hover" hidden>\s*<p class="cmm-field"><label for="cmm-menus-border-style-hover">/', $st );
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="normal">\s*<div class="cmm-field cmm-bdep is-off">\s*<span class="cmm-boxset__label"><label>Border-color<\/label><\/span>/', $st );
		$this->assertStringNotContainsString( 'cmm-borderlook', $st );
		// Background-color (the caption's, each state) first in the style, then Border-style, Border-color; no longer in the caption block.
		$at = -1;
		foreach ( array( 'class="cmm-boxset__border"', 'name="s[menus_cap_bg]"', 'name="s[menus_cap_bg_hover]"', 'name="s[menus_cap_bg_active]"', 'name="s[menus_border_style]"', 'name="s[menus_border_color]"' ) as $needle ) {
			$pos = strpos( $st, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/<div class="cmm-stateonly" data-state="normal">\s*<div class="cmm-field">\s*<span class="cmm-boxset__label"><label>Background-color<\/label><\/span>/', $st );
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_cap_bg]"' ) );
		// As the pictures look: the corners of Basics greyed (not filled in), the background the card's colour, the photo's corners the frame's.
		$this->assertMatchesRegularExpression( '/id="cmm-menus-radius-d-0"[^>]*value=""[^>]*placeholder="10"/', $st );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-margin-d-0"[^>]*value=""[^>]*placeholder="0"/', $st, 'Empty: the preset\'s, greyed.' );
		$this->assertStringContainsString( '<span class="cmm-color-pick" data-default="#f5f5f5" data-empty="1">' . "\n\t\t\t<input type=\"hidden\" class=\"cmm-color-pick__value\" name=\"s[menus_cap_bg]\"", $st );
		$this->assertMatchesRegularExpression( '/name="s\[menus_img_radius\]\[d\]"[^>]*placeholder="10"/', $pics );
		$block = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-block"' ) );
		$block = substr( $block, 0, strpos( $block, 'id="cmm-menus-lbl-name"' ) );
		$this->assertStringContainsString( 'name="s[menus_cap_valign]"', $block );
		// Show the number of dishes: first in its own tab (the tab always open), its fields only while on (not in Presets).
		$this->assertSame( 1, substr_count( $pics, 'name="s[menus_tile_count]"' ) );
		$this->assertStringNotContainsString( 'menus_tile_count', $block );
		$this->assertStringNotContainsString( 'data-shown-by="s[menus_tile_count]"', $pics );
		$cnt = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-count"' ) );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-lbl-count"[^>]*>\s*<label class="cmm-choice cmm-menus-count-on"><input type="checkbox" name="s\[menus_tile_count\]"/', $cnt );
		$this->assertStringContainsString( 'cmm-typo__grid cmm-menus-count-more"', $cnt );
		// As the dish cards' Arrangement: Placement (Default, under, on the photo), Kind (greyed under the photo), Vertical-align, the whole photo's colours.
		$at = -1;
		foreach ( array( '<select id="cmm-menus-place" class="cmm-menus-place" name="s[menus_tile]" data-preset="below">', '<option value="" ', '>Under the photo<', '>On the photo<', '<p class="cmm-field cmm-gov cmm-menus-kind is-off"><label for="cmm-menus-kind">Kind</label>', 'name="s[menus_shade]" data-preset="gradient" tabindex="-1"', '>Gradient<', '>Whole photo<', '>No overlay<', 'name="s[menus_cap_valign]"', '<div class="cmm-menus-ovlflat" hidden>', 'name="s[menus_overlay]"', 'name="s[menus_overlay_hover]"', 'name="s[menus_overlay_active]"' ) as $needle ) {
			$pos = strpos( $block, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		$this->assertMatchesRegularExpression( '/<option value=""\s+selected=\'selected\'>Default<\/option>/', $block );
		$this->assertMatchesRegularExpression( '/class="cmm-sizegrid cmm-sizegrid--4">\s*<p class="cmm-field"><label for="cmm-menus-place"/', $block );
		// On the photo, the whole photo: Kind on, its colours shown.
		$this->settings( array( 'menus_nav' => 'images', 'menus_tile' => 'bottom', 'menus_shade' => 'flat' ) );
		$b2 = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$b2 = substr( $b2, strpos( $b2, 'id="cmm-menus-lbl-block"' ) );
		$this->assertStringContainsString( '<p class="cmm-field cmm-gov cmm-menus-kind"><label', $b2 );
		$this->assertStringContainsString( '<div class="cmm-menus-ovlflat">', $b2 );
		$this->assertMatchesRegularExpression( '/<option value="bottom"\s+selected=\'selected\'>On the photo/', $b2 );
		$this->settings( array( 'menus_tile' => '', 'menus_shade' => '' ) );
		$this->assertStringNotContainsString( 'menus_cap_align', $block, 'Text-align: the name\'s and the number\'s own.' );
		$this->assertStringNotContainsString( 'menus_cap_bg', $block );
		// The name and the number: as the other texts, 4 in a row; Text-align before Color; no Letter-spacing.
		foreach ( array( 'name' => 'cmm-menus-lbl-count"', 'count' => 'Picture for “All”' ) as $k => $end ) {
			$tab = substr( $pics, strpos( $pics, 'id="cmm-menus-lbl-' . $k . '"' ) );
			$tab = substr( $tab, 0, strpos( $tab, $end ) );
			$this->assertStringContainsString( 'class="cmm-sizegrid cmm-sizegrid--4 cmm-typo__grid', $tab, $k );
			$this->assertStringNotContainsString( 'cmm-sizegrid--3', $tab, $k );
			$this->assertStringNotContainsString( 'Letter-spacing', $tab, $k );
			$this->assertStringNotContainsString( '_letter]', $tab, $k );
			$at = -1;
			foreach ( array( 'Font-family', 'Font-size', 'Font-weight', 'Text-transform', 'Font-style', 'Line-height', 'name="s[menus_' . $k . '_align][d]"', '<span>Color</span>' ) as $needle ) {
				$pos = strpos( $tab, $needle );
				$this->assertGreaterThan( $at, (int) $pos, $k . ': ' . $needle );
				$at = (int) $pos;
			}
		}
		// Saving the alignment: left, centre, right on each screen.
		$out = CMM_Admin::sanitize_settings( array( 'menus_name_align' => array( 'd' => 'center', 't' => 'middle', 'm' => 'end' ), 'menus_count_align' => array( 'd' => 'start' ) ) );
		$this->assertSame( array( 'd' => 'center', 't' => '', 'm' => 'end' ), $out['menus_name_align'] );
		$this->assertSame( 'start', $out['menus_count_align']['d'] );
		// The preset's values greyed in the empty fields; the five presets for admin-cart.js.
		$this->settings( array( 'menus_nav' => 'images', 'menus_preset' => 'polaroid' ) );
		$pp = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$pp = substr( $pp, strpos( $pp, 'id="cmm-subpanel-menus"' ) );
		$pp = substr( $pp, 0, strpos( $pp, 'id="cmm-subpanel-menu"' ) );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-padding-d-0"[^>]*value=""[^>]*placeholder="8"/', $pp );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-border-d-0"[^>]*placeholder="1"/', $pp );
		$this->assertMatchesRegularExpression( '/id="cmm-menus-radius-d-0"[^>]*placeholder="4"/', $pp );
		$this->assertMatchesRegularExpression( '/name="s\[menus_img_radius\]\[d\]"[^>]*placeholder="2"/', $pp );
		$this->assertStringContainsString( 'data-preset-ratio="[1,1]"', $pp );
		$this->assertStringContainsString( '<p class="cmm-field cmm-bdep">', $pp, 'Its border: Border-style and Border-color on.' );
		$this->assertMatchesRegularExpression( '/class="cmm-menus-preset" name="s\[menus_preset\]" value="polaroid"\s+checked/', $pp );
		preg_match( '/class="cmm-field cmm-tilepick cmm-menus-presets" data-presets="([^"]+)"/', $pp, $m );
		$looks = json_decode( html_entity_decode( $m[1] ), true );
		$this->assertSame( array( 'below', 'photo', 'dark', 'polaroid', 'outline' ), array_keys( $looks ) );
		$this->assertSame( array( 'bottom', 'flat', array( 1, 1 ) ), array( $looks['dark']['tile'], $looks['dark']['shade'], $looks['dark']['ratio'] ) );
		$this->assertSame( array( 8, 8, 8, 8 ), $looks['polaroid']['look']['padding'] );
		$this->settings( array( 'menus_preset' => 'below' ) );
		// The category pictures: the same cards, their own names (s[cats_…], ids cmm-cats-…), in the same order.
		$cn = substr( $html, strpos( $html, '<div id="cmm-cats-own"' ) );
		$cn = substr( $cn, 0, strpos( $cn, 'id="cmm-subpanel-cats"' ) );
		$this->assertSame( 5, substr_count( $cn, 'class="cmm-menus-preset" name="s[cats_preset]"' ) );
		$this->assertStringContainsString( '>Style of the menu choice pictures <span', $html );
		$this->assertStringNotContainsString( '>Content <span', $html );
		$at = -1;
		// As the menu pictures: their style in the tab Block of the Style card, no switch.
		foreach ( array( 'Presets</h3>', 'Arrangement</h3>', '>Style of the category choice pictures <span', 'aria-label="Style of the category choice pictures"', 'id="cmm-cats-lbl-style-tab"', 'id="cmm-cats-lbl-block-tab"', 'id="cmm-cats-lbl-photo-tab"', 'id="cmm-cats-lbl-style"', 'cmm-blockstates">Block', 'name="s[cats_cap_bg]"', 'name="s[cats_border_style]"', 'name="s[cats_border_color]"', 'name="s[cats_shadow]"', 'name="s[cats_ratio_w][d]"', 'name="s[cats_img_radius][d]"', 'name="s[cats_zoom]"', 'name="s[cats_tile]"', 'name="s[cats_shade]"', 'name="s[cats_name_align][d]"', 'name="s[cats_tile_count]"', 'name="s[cats_count_align][d]"', '<h3 class="cmm-label-row">Picture for “All”', 'name="s[cats_all_img]"' ) as $needle ) {
			$pos = strpos( $cn, $needle );
			$this->assertGreaterThan( $at, (int) $pos, $needle );
			$at = (int) $pos;
		}
		foreach ( array( 'Layout of the pictures', 'Size and shape', 'Margin, border, padding &amp; radius', '>Label <span', 's[cats_shade_on]', 'name="s[cats_cap_align][d]"', 'name="s[cats_name_letter][d]"', 'cmm-typogrid', 'Style of the menu choice pictures', 'data-shown-by', 'name="s[cats_box]"', 'Content of the category choice pictures' ) as $gone ) {
			$this->assertStringNotContainsString( $gone, $cn, $gone );
		}
		$this->assertStringContainsString( 'id="cmm-cats-place" class="cmm-menus-place" name="s[cats_tile]"', $cn );
		$this->assertStringContainsString( 'data-prefix="cats"', $cn );
		$this->assertStringNotContainsString( 's[menus_', $cn );
		// Saving the photo's corners: px 0–200 on each screen.
		$this->assertSame( array( 'd' => '12', 't' => '', 'm' => '200' ), CMM_Admin::sanitize_settings( array( 'menus_img_radius' => array( 'd' => '12', 't' => 'x', 'm' => '900' ) ) )['menus_img_radius'] );
	}
}
