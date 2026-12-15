<?php
/**
 * The categories on the website: their pictures, names and buttons (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendCategoryTest extends RMM_Frontend_TestCase {

	public function test_the_look_of_the_picture_of_a_category() {
		// Nothing set: as now (a space under it, the corners of Colours and shape), 16 : 9, no shadow.
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-m-d:0px 0px 13px 0px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-r-d:10px 10px 10px 10px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-ratio-d:16 / 9;--cmm-ci-ratio-t:16 / 9;--cmm-ci-ratio-m:16 / 9;', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-sh', $vars );
		$this->assertStringContainsString( '<div class="cmm-cat__img">', $this->sc( "[cmm_category id=\"{$this->ids['top']}\"]" ) );

		// Set: own proportions, corners (the phone its own), padding (the picture's corners inside it), border style and colour, shadow.
		$box = array(
			'catimg_ratio_w'      => array( 'd' => '1', 't' => '', 'm' => '5' ),
			'catimg_ratio_h'      => array( 'd' => '1', 't' => '', 'm' => '2' ),
			'catimg_radius'       => array( 'd' => array( 40, 100, 40, 100 ), 't' => array( '', '', '', '' ), 'm' => array( 20, 20, 20, 20 ) ),
			'catimg_padding'      => array( 'd' => array( 10, 10, 10, 10 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
			'catimg_bs'           => 'dotted',
			'catimg_border_color' => '#ff0000',
			'catimg_shadow'       => 1,
		);
		$this->settings( $box );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-ratio-d:1 / 1;--cmm-ci-ratio-t:1 / 1;--cmm-ci-ratio-m:5 / 2;', $vars, 'An empty tablet: as the computer.' );
		$this->assertStringContainsString( '--cmm-ci-r-d:40px 100px 40px 100px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-r-t:40px 100px 40px 100px;', $vars, 'An empty tablet: as the computer.' );
		$this->assertStringContainsString( '--cmm-ci-r-m:20px 20px 20px 20px;', $vars );
		$this->assertStringContainsString( '--cmm-ci-ri-d:30px 90px 30px 90px;', $vars, 'The picture inside the padding.' );
		$this->assertStringContainsString( '--cmm-ci-bs:dotted;', $vars );
		$this->assertStringContainsString( '--cmm-ci-bc:#ff0000;', $vars );
		$this->assertStringContainsString( '--cmm-ci-sh:0px 8px 20px 0px rgba(0,0,0,0.15);', $vars );
		// Its switch saved off before (no switch any more): what was set then was not shown – not taken now either.
		$this->settings( array( 'catimg_box' => 0 ) + $box );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-r-d:10px 10px 10px 10px;', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-bs', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-bc', $vars );
		$this->assertSame( '', cmm_settings()['catimg_box'] );
		$this->assertStringNotContainsString( '--cmm-ci-sh', $vars, 'No shadow either.' );
		// Saved on before: kept.
		$this->assertSame( array( 'catimg_box' => '', 'catimg_bs' => 'dotted' ), cmm_catlook_box_migrate( array( 'catimg_box' => 1, 'catimg_bs' => 'dotted' ) ) );
		update_option( 'cmm_settings', array( 'catimg_box' => '', 'catimg_shadow' => 1 ) ); // Only it: the defaults else.
		$this->assertStringContainsString( '--cmm-ci-sh:', CMM_Frontend::style_vars(), 'Not chosen yet, only a shadow: on (as before).' );
		$this->assertStringContainsString( '<div class="cmm-cat__img">', $this->sc( "[cmm_dishes menu=\"{$this->ids['menu']}\"]" ) );
	}

	public function test_the_names_and_pictures_of_the_categories_can_be_left_out() {
		$m = $this->ids['menu'];
		$this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m ), array( $this->ids['cake'] => null ) );
		// As they are: “Mains” with its picture, “Fish” under it, the menu inside with its name.
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title">Mains</', $html );
		$this->assertMatchesRegularExpression( '/<h4 class="cmm-subcat__title">Fish</', $html );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-multi__subtitle">Breakfast package</', $html );
		$this->assertStringContainsString( 'class="cmm-cat__img"', $html );

		// heading="no": the names only for screen readers (the structure stays); the picture stays.
		foreach ( array( "[cmm_dishes menu=\"$m\" heading=\"no\"]", "[cmm_menu id=\"$m\" heading=\"no\"]", "[catalog_commerce id=\"$m\" heading=\"no\"]" ) as $code ) {
			$html = $this->sc( $code );
			$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title cmm-sr">Mains</', $html, $code );
			$this->assertMatchesRegularExpression( '/<h4 class="cmm-subcat__title cmm-sr">Fish</', $html, $code );
			$this->assertMatchesRegularExpression( '/<h3 class="cmm-multi__subtitle cmm-sr">Breakfast package</', $html, $code );
			$this->assertStringContainsString( 'class="cmm-cat__img"', $html, $code );
		}
		// cat_image="no": no picture; the names stay. Both, for one category with the page's own heading.
		$html = $this->sc( "[cmm_dishes menu=\"$m\" cat_image=\"no\"]" );
		$this->assertStringNotContainsString( 'class="cmm-cat__img"', $html );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title">Mains</', $html );
		$html = $this->sc( "[cmm_dishes menu=\"$m\" category=\"{$this->ids['top']}\" heading=\"no\" cat_image=\"no\"]" );
		$this->assertStringNotContainsString( 'class="cmm-cat__img"', $html );
		$this->assertStringContainsString( 'cmm-cat__title cmm-sr', $html );
		$this->assertStringContainsString( 'Cod &amp; chips', $html );
		// Off in the settings: no picture anywhere; cat_image="yes" shows it on one page; [cmm_category] keeps it.
		$this->settings( array( 'catimg_show' => 0 ) );
		foreach ( array( "[cmm_dishes menu=\"$m\"]", "[cmm_menu id=\"$m\"]", "[catalog_commerce id=\"$m\"]" ) as $code ) {
			$this->assertStringNotContainsString( 'class="cmm-cat__img', $this->sc( $code ), $code );
		}
		$this->assertStringContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_dishes menu=\"$m\" cat_image=\"yes\"]" ) );
		$this->assertStringContainsString( 'cmm-cat__img', $this->sc( "[cmm_category id=\"{$this->ids['top']}\"]" ) );
		// On a computer only: there, hidden on a tablet and phone by the CSS; on a phone only.
		$this->settings( array( 'catimg_show' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertStringContainsString( 'class="cmm-cat__img cmm-hide-t cmm-hide-m"', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->settings( array( 'catimg_show' => array( 'd' => '0', 't' => '', 'm' => '1' ) ) );
		$this->assertStringContainsString( 'class="cmm-cat__img cmm-hide-d cmm-hide-t"', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->assertStringContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_dishes menu=\"$m\" cat_image=\"yes\"]" ) );
		$this->settings( array( 'catimg_show' => array( 'd' => '1', 't' => '', 'm' => '' ) ) );
		// The description: by default on every screen; on a computer only; off everywhere; [cmm_category] keeps it.
		$this->assertStringContainsString( '<div class="cmm-cat__desc"><p>Hot food', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->settings( array( 'catdesc_show' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertStringContainsString( '<div class="cmm-cat__desc cmm-hide-t cmm-hide-m"><p>Hot food', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->settings( array( 'catdesc_show' => array( 'd' => '0', 't' => '', 'm' => '' ) ) );
		$this->assertStringNotContainsString( 'cmm-cat__desc', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertStringContainsString( 'Hot food', $this->sc( "[cmm_category id=\"{$this->ids['top']}\" show=\"description\"]" ) );
		$this->settings( array( 'catdesc_show' => array( 'd' => '1', 't' => '', 'm' => '' ) ) );
		// One dish too.
		$this->assertStringContainsString( 'cmm-cat__title cmm-sr', $this->sc( "[cmm_dish id=\"{$this->ids['soup']}\" menu=\"$m\" heading=\"no\"]" ) );
		// In the help of the shortcodes.
		$this->assertContains( 'heading="no"', array_column( cmm_shortcode_options(), 0 ) );
		$this->assertContains( 'cat_image="no"', array_column( cmm_shortcode_options(), 0 ) );
	}

	public function test_a_block_of_some_dishes_leaves_out_the_menus_inside() {
		$m     = $this->ids['menu'];
		$child = $this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m ), array( $this->ids['cod'] => null, $this->ids['cake'] => null ) );
		// The whole menu: with the menu inside.
		$this->assertStringContainsString( 'id="meny-' . $child . '"', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// One category, some dishes, a limit (e.g. a block per category with the page's own
		// pictures between them): not a piece of the menu inside – only what was asked for.
		foreach ( array( 'category="' . $this->ids['sub'] . '"', 'dish="' . $this->ids['cod'] . '"', 'limit="1"' ) as $att ) {
			$html = $this->sc( "[cmm_dishes menu=\"$m\" $att]" );
			$this->assertStringNotContainsString( 'cmm-multi', $html, $att );
			$this->assertStringNotContainsString( 'Breakfast package', $html, $att );
			$this->assertMatchesRegularExpression( '/class="cmm cmm-design-classic[^"]*" data-menu="' . $m . '" data-group=""/', $html, $att );
		}
		// The menu inside, a block of its own: its block says which menu it is (its category button finds it).
		$this->assertMatchesRegularExpression( '/data-menu="' . $child . '" data-group=""/', $this->sc( "[cmm_dishes menu=\"$child\"]" ) );
	}

	public function test_menus_inside_a_menu_have_a_category_button() {
		$m     = $this->ids['menu'];
		$child = $this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m, 'menu_type' => 'fixed', 'fixed_price' => 499 ), array( $this->ids['cake'] => null ) );
		$this->menu( array( 'name' => 'Not yet', 'parent_id' => $m, 'status' => 'draft' ) );

		// [cmm_categories]: the categories, then the menus inside shown on the website (not the draft).
		$part    = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$buttons = $this->category_buttons( $part );
		$this->assertSame( 'All', reset( $buttons ) );
		$this->assertSame( 'Breakfast package', end( $buttons ) );
		$this->assertSame( 'menu-' . $child, key( $buttons ) );
		$this->assertContains( 'Mains', $buttons );
		$this->assertNotContains( 'Not yet', $buttons );
		$this->assertMatchesRegularExpression( '/class="cmm-chip cmm-chip--submenu" data-cat="menu-' . $child . '" data-href="#meny-' . $child . '">/', $part );

		// The whole menu: the same buttons above the menus (they were missing there).
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-multi', $html );
		$this->assertSame( $buttons, $this->category_buttons( $html ) );
		// The part the button shows: the menu inside, by its id.
		$this->assertStringContainsString( 'class="cmm-multi__sub" id="meny-' . $child . '"', $html );
		// nav="no": none.
		$this->assertSame( array(), $this->category_buttons( $this->sc( "[cmm_menu id=\"$m\" nav=\"no\"]" ) ) );
		// [cmm_dishes]: none of its own (they come from [cmm_categories]).
		$this->assertSame( array(), $this->category_buttons( $this->sc( "[cmm_dishes menu=\"$m\"]" ) ) );

		// The menu inside, on its own: no button for itself.
		$this->assertStringNotContainsString( 'cmm-chip--submenu', $this->sc( "[cmm_menu id=\"$child\"]" ) );
	}

	public function test_a_menu_without_menus_inside_keeps_its_buttons() {
		$m       = $this->ids['menu'];
		$part    = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$buttons = $this->category_buttons( $part );
		$this->assertSame( 'All', reset( $buttons ) );
		$this->assertStringNotContainsString( 'cmm-chip--submenu', $part );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-multi', $html );
		$this->assertSame( $buttons, $this->category_buttons( $html ) );
	}

	public function test_category_buttons_scroll_and_stick_as_set() {
		$m = $this->ids['menu'];
		// Not set: as before (a filter with “All” first and lit).
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringNotContainsString( 'data-mode', $part );
		$this->assertStringContainsString( 'cmm-part--sticky', $part, 'Staying at the top: on by default.' );
		$this->assertStringNotContainsString( '--cmm-top', $part );
		$this->assertMatchesRegularExpression( '/aria-label="Categories"><button type="button" class="cmm-chip is-active" data-cat="">All<\/button>/', $part );

		$this->settings( array( 'cat_mode' => 'scroll', 'cat_sticky' => 1, 'cat_offset' => array( 'd' => '80', 't' => '', 'm' => '56' ) ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertMatchesRegularExpression( '/<div class="cmm cmm-part cmm-part--categories cmm-design-classic cmm-part--sticky"/', $part );
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav[^"]*"[^>]* data-mode="scroll" aria-label=/', $part );
		$buttons = $this->category_buttons( $part );
		$this->assertSame( 'All', reset( $buttons ) );
		// Per screen (an empty tablet: as the computer); the design takes the one of the screen.
		$this->assertStringContainsString( '--cmm-top-d:80px;--cmm-top-t:80px;--cmm-top-m:56px;', $part );
		// The whole menu: its own buttons too, its tools keep the space at the top.
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'data-mode="scroll"', $html );
		$this->assertStringContainsString( '--cmm-top-d:80px;--cmm-top-t:80px;--cmm-top-m:56px;', $html );
		// One under another (a sidebar): not sticking.
		$this->assertStringNotContainsString( 'cmm-part--sticky', $this->sc( "[cmm_categories menu=\"$m\" layout=\"column\"]" ) );

		// A wrong value saved some other way (an old backup): a filter, the space at most 300 px.
		$this->settings( array( 'cat_mode' => 'jump', 'cat_offset' => 9999 ) ); // One number (from before): the computer's.
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringNotContainsString( 'data-mode', $part );
		$this->assertStringContainsString( '--cmm-top-d:300px;--cmm-top-t:300px;--cmm-top-m:300px;', $part );
	}

	public function test_category_buttons_as_anchors() {
		$m = $this->ids['menu'];
		$this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'cat_mode' => 'anchor' ) );

		// No “All” (everything shows); the first category lit; the menu inside last.
		foreach ( array( "[cmm_categories menu=\"$m\"]", "[cmm_menu id=\"$m\"]" ) as $code ) {
			$html    = $this->sc( $code );
			$buttons = $this->category_buttons( $html );
			$this->assertStringContainsString( 'data-mode="anchor"', $html, $code );
			$this->assertArrayNotHasKey( '', $buttons, $code );
			$this->assertNotContains( 'All', $buttons, $code );
			$this->assertSame( 'Breakfast package', end( $buttons ), $code );
			$this->assertSame( 1, preg_match_all( '/class="cmm-chip[^"]* is-active"/', $html ), $code );
			$this->assertMatchesRegularExpression( '/aria-label="Categories"><button type="button" class="cmm-chip is-active" data-cat="\d+"/', $html, $code );
		}
		// Only the menu inside as a button (no categories shown): it is lit.
		$solo = $this->menu( array( 'name' => 'Solo' ) );
		$this->menu( array( 'name' => 'Inside', 'parent_id' => $solo ), array( $this->ids['cake'] => null ) );
		$this->assertMatchesRegularExpression( '/class="cmm-chip cmm-chip--submenu is-active" data-cat="menu-\d+"/', $this->sc( "[cmm_categories menu=\"$solo\"]" ) );
	}

	public function test_presets_of_a_complex_menu_as_the_menus() {
		$fx  = $this->menu( array( 'name' => 'Feast', 'menu_type' => 'fixed', 'fixed_price' => 500, 'description' => '<p>For all</p>', 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['soup'] => null ) );
		$out = function () use ( $fx ) {
			return $this->sc( '[cmm_menu id="' . $fx . '"]' );
		};
		// Classic: the sheet as before, its photo up over its top edge – no columns.
		$this->assertStringNotContainsString( 'cmm-csplit', $out() );
		$this->assertStringContainsString( '--cmm-ci-mt-d:', CMM_Frontend::style_vars( cmm_fxcat_settings( cmm_settings() ) ) );
		// Photo at the side: the photo in its column, the name, the description, the dishes and the price in the other.
		$this->settings( array( 'fx_preset' => 'side', 'fx_side' => 'right' ) );
		$html = $out();
		$this->assertMatchesRegularExpression( '#<div class="cmm-msplit cmm-csplit cmm-msplit--right"><div class="cmm-msplit__img"><div class="cmm-cat__img[^"]*"><img [^>]+></div></div><div class="cmm-msplit__main">.*?Feast</h3>#s', $html );
		$this->assertSame( substr_count( $html, '<div' ), substr_count( $html, '</div>' ) );
		// Its look's numbers: upright (a phone 16 : 9), not over the top edge, no room over the sheet for it.
		$look = cmm_fxcat_look( cmm_settings() );
		$this->assertSame( array( array( 4, 5 ), array( 16, 9 ), 0, 36 ), array( $look['catimg_ratio']['d'], $look['catimg_ratio']['m'], $look['catimg_lift']['d'], $look['catbox']['margin']['d'][0] ) );
		// Name above the photo: the name and the description over the columns.
		$this->settings( array( 'fx_preset' => 'top' ) );
		$this->assertMatchesRegularExpression( '#Feast</h3><div class="cmm-cat__desc[^"]*"><p>For all</p>\s*</div><div class="cmm-msplit cmm-csplit#', $out() );
		// The categories' presets do not reach it, nor its theirs.
		$this->settings( array( 'fx_preset' => 'classic', 'cat_preset' => 'side' ) );
		$this->assertStringNotContainsString( 'cmm-csplit', $out() );
		// Saving: the look and the side made safe.
		$r = CMM_Admin::sanitize_settings( array( 'fx_preset' => 'x', 'fx_side' => 'up' ) );
		$this->assertSame( array( 'classic', 'left' ), array( $r['fx_preset'], $r['fx_side'] ) );
	}

	public function test_block_of_a_complex_menus_dishes() {
		$fx  = $this->ids['fixed'];
		$out = function () use ( $fx ) {
			return $this->sc( '[cmm_menu id="' . $fx . '"]' );
		};
		// Nothing of its own: the dishes as the dish cards (their own Block reaches them).
		$this->settings( array( 'dish_bg' => '#aaaaaa' ) );
		$this->assertStringContainsString( '#aaaaaa', $out() );
		$this->assertFalse( cmm_fxd_on( cmm_settings() ) );
		// Its own Block (Complex menu → Style of the dish cards → Block): in the place of the dish cards'; the other menus keep theirs.
		$this->settings( array( 'fxd_bg' => '#bbbbbb', 'fxd_padding' => array( 'd' => array( 9, 9, 9, 9 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ) ) );
		$this->assertTrue( cmm_fxd_on( cmm_settings() ) );
		$html = $out();
		$this->assertStringContainsString( '#bbbbbb', $html );
		$this->assertStringNotContainsString( '#aaaaaa', $html );
		$this->assertStringContainsString( '9px 9px 9px 9px', $html );
		$menu = $this->sc( '[cmm_menu id="' . $this->ids['menu'] . '"]' );
		$this->assertStringContainsString( '#aaaaaa', $menu );
		$this->assertStringNotContainsString( '#bbbbbb', $menu );
		// Saving: made safe, no switch.
		$r = CMM_Admin::sanitize_settings( array( 'fxd_bg' => 'red;}', 'fxd_border_style' => 'dotted', 'fxd_box' => '0', 'fxd_shadow' => '1' ) );
		$this->assertSame( array( '', 'dotted', '', 1 ), array( $r['fxd_bg'], $r['fxd_border_style'], $r['fxd_box'], $r['fxd_shadow'] ) );
		// The complex menu's sheet: no switch either; one saved off before – what was set then is not taken.
		$this->assertSame( array( 'fxcatbox_box' => '', 'fxcatimg_box' => '' ), cmm_catlook_box_migrate( array( 'fxcatbox_box' => 0, 'fxcatbox_bg' => '#ffffff', 'fxcatimg_box' => 0, 'fxcatimg_radius' => array() ) ) );
	}

	public function test_presets_of_a_category_as_the_menus() {
		$m    = $this->ids['menu'];
		$top  = $this->ids['top'];
		$html = function () use ( $m ) {
			return $this->sc( "[cmm_dishes menu=\"$m\"]" );
		};
		// Classic: the photo over the name, no columns.
		$this->assertStringNotContainsString( 'cmm-csplit', $html() );
		// Photo at the side: the photo in a column of its own, the name, the description and the dishes in the other.
		$this->settings( array( 'cat_preset' => 'side', 'cat_side' => 'right' ) );
		$out = $html();
		$sec = substr( $out, strpos( $out, 'data-cat="' . $top . '">' ) );
		$this->assertMatchesRegularExpression( '#^data-cat="' . $top . '"><div class="cmm-msplit cmm-csplit cmm-msplit--right"><div class="cmm-msplit__img"><div class="cmm-cat__img[^"]*"><img [^>]+></div></div><div class="cmm-msplit__main">(<div class="cmm-orn[^>]*>.*?</div>)?<h3 class="cmm-cat__title[^"]*">Mains</h3><div class="cmm-cat__desc[^"]*">#s', $sec );
		$this->assertMatchesRegularExpression( '#cmm-subcat.*?</div></div></div></section>#s', $sec, 'The sub-categories in the column too, both closed.' );
		$this->assertSame( substr_count( $out, '<div' ), substr_count( $out, '</div>' ) );
		// Upright unless set (on a phone 16 : 9), as a menu's photo; its files cut to it.
		$this->assertStringContainsString( '--cmm-ci-ratio-d:4 / 5;--cmm-ci-ratio-t:4 / 5;--cmm-ci-ratio-m:16 / 9;', CMM_Frontend::style_vars() );
		// Name above the photo: the name and the description over the two columns.
		$this->settings( array( 'cat_preset' => 'top' ) );
		$sec = substr( $html(), strpos( $html(), 'data-cat="' . $top . '">' ) );
		$this->assertMatchesRegularExpression( '#^data-cat="' . $top . '">.*?<h3 class="cmm-cat__title[^"]*">Mains</h3><div class="cmm-cat__desc[^"]*"><p>Hot food</p>\s*</div><div class="cmm-msplit cmm-csplit cmm-msplit--right"><div class="cmm-msplit__img"><div class="cmm-cat__img#s', $sec );
		// No photo there (off on the phone): one column on that screen; off everywhere or no photo: as Classic.
		$this->settings( array( 'catimg_show' => array( 'd' => '1', 't' => '', 'm' => '0' ) ) );
		$this->assertStringContainsString( 'cmm-msplit--right cmm-msplit--no-m"', $html() );
		$this->assertStringNotContainsString( 'cmm-csplit', $this->sc( "[cmm_dishes menu=\"$m\" cat_image=\"no\"]" ) );
		// The complex menu as a category: its own look, never in columns.
		$this->assertStringNotContainsString( 'cmm-csplit', $this->sc( '[cmm_menu id="' . $this->ids['fixed'] . '"]' ) );
	}

	public function test_style_of_the_category_tabs_as_the_menu_tabs() {
		$m   = $this->ids['menu'];
		$nav = function () use ( $m ) {
			return $this->sc( "[cmm_categories menu=\"$m\"]" );
		};
		// Repeating the menus' design: none of the category tabs' own Style.
		$this->settings( array( 'cat_view' => 'menus', 'chipsbox_bg' => '#112233' ) );
		$this->assertStringNotContainsString( 'has-tabsbox', $nav() );
		$this->assertStringNotContainsString( 'cmm-nav--catown', $nav() );
		// Their own look: Block – the block round all the tabs, its state at the top (colours and shadow only).
		$this->settings( array( 'cat_view' => 'buttons', 'chipsbox_padding' => array( 'd' => array( 8, 8, 8, 8 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), 'chipsfix_bg' => '#445566', 'chipsbox_shadow_mode_fixed' => 'own', 'chipsbox_shadow_y_fixed' => 3 ) );
		$html = $nav();
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--pill cmm-nav--catown has-tabsbox has-tabsbox-bg has-tabsfix has-tabsfix-bg"/', $html );
		$this->assertStringContainsString( '--cmm-tb-p-d:8px 8px 8px 8px;', $html );
		$this->assertStringContainsString( '--cmm-tb-bg:#112233;', $html );
		$this->assertStringContainsString( '--cmm-tf-bg:#445566;', $html );
		$this->assertMatchesRegularExpression( '/--cmm-tf-sh:0px 3px /', $html );
		$this->assertStringNotContainsString( '--cmm-tf-p-', $html, 'At the top: no size of its own.' );
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-tools.is-pinned .cmm-tabs.has-tabsfix, .cmm.cmm-part--sticky.is-pinned .cmm-tabs.has-tabsfix {', $css );
		// Image → the category picture: its place, corners, padding and background in each state.
		$this->settings( array( 'chipsbox_bg' => '', 'chipsfix_bg' => '', 'chipsbox_padding' => array(), 'chipsbox_shadow_mode_fixed' => '', 'catnav_pics' => array( 'd' => 1, 't' => '', 'm' => 0 ), 'catnav_pos' => array( 'd' => 'right', 't' => '', 'm' => '' ), 'catnav_radius' => array( 'd' => 4, 't' => '', 'm' => '' ), 'catnav_bg_active' => '#abcdef' ) );
		$html = $nav();
		$this->assertStringNotContainsString( 'has-tabsbox', $html );
		$this->assertMatchesRegularExpression( '/cmm-nav--catown cmm-nav--pics cmm-nav--pics-dev cmm-nav--nopics-m has-tpbg" style="[^"]*--cmm-tp-o-d:1;[^"]*--cmm-chip-r-d:4px;[^"]*--cmm-tp-abg:#abcdef;/', $html );
		// Image → Icon: one icon on every tab instead of the pictures, not on the screens without them.
		$this->settings( CMM_Admin::sanitize_settings( array_merge( cmm_settings(), array( 'chipimg_kind' => 'icon', 'chipicon' => 's:utensils', 'chipicon_size' => array( 'd' => '20', 't' => '', 'm' => '' ), 'chipicon_color_active' => '#ff0000' ) ) ) );
		$html = $nav();
		$this->assertStringNotContainsString( 'cmm-chip__img', $html );
		$this->assertStringContainsString( 'has-tabicon cmm-nav--noicon-m', $html );
		$this->assertStringContainsString( '--cmm-ti-s-d:20px;', $html );
		$this->assertStringContainsString( '--cmm-ti-ac:#ff0000;', $html );
		$this->assertMatchesRegularExpression( '/data-cat="' . $this->ids['top'] . '"[^>]*><span class="cmm-tabicon" aria-hidden="true"><svg viewBox="0 0 \d+ \d+" focusable="false"><path d="[^"]+"\/><\/svg><\/span>Mains<\/button>/', $html );
		// The menu tabs keep their own.
		$this->assertSame( '', cmm_settings()['tabicon'] );
		$this->assertSame( 'photo', cmm_settings()['tabimg_kind'] );
		// Saving: the block and its state made safe, no box of its own at the top.
		$out = CMM_Admin::sanitize_settings( array( 'chipsbox_bg' => 'red;}', 'chipsbox_bs' => 'dotted', 'chipsfix_bs' => 'solid', 'chipsfix_margin' => array( 'd' => array( 5, 5, 5, 5 ) ), 'chipsbox_shadow_x_fixed' => '999' ) );
		$this->assertSame( array( '', 'dotted', 'solid', 50 ), array( $out['chipsbox_bg'], $out['chipsbox_bs'], $out['chipsfix_bs'], $out['chipsbox_shadow_x_fixed'] ) );
		$this->assertArrayNotHasKey( 'chipsfix_margin', $out );
	}

	public function test_category_buttons_with_a_picture() {
		$m = $this->ids['menu'];
		$this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m, 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'cat_view' => 'chips', 'chips_mode' => 'design' ) ); // From before: tabs of their own with Image on.

		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		// The buttons' own look (pills), with a small picture before the name; its size on the row; round.
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--pill cmm-nav--catown cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:32px;--cmm-chip-r-d:50%;--cmm-chip-img-t:32px;/', $part );
		$this->assertSame( array( 'buttons', 1 ), array( cmm_settings()['cat_view'], cmm_settings()['catnav_pics'] ) );
		$this->assertArrayNotHasKey( 'chips_mode', cmm_settings() );
		$this->assertStringNotContainsString( 'cmm-menutile', $part );
		// “All”: four small squares; “Mains”: its picture; the menu inside: its own; buttons keep their data.
		$this->assertMatchesRegularExpression( '/<button type="button" class="cmm-chip is-active" data-cat=""><span class="cmm-chip__img is-all" aria-hidden="true"><svg/', $part );
		$this->assertMatchesRegularExpression( '/data-cat="' . $this->ids['top'] . '" data-href="#[^"]+"><span class="cmm-chip__img" aria-hidden="true"><img [^>]*alt=""[^>]*><\/span><span class="cmm-chip__name">Mains<\/span><\/button>/', $part );
		$this->assertMatchesRegularExpression( '/cmm-chip--submenu" data-cat="menu-\d+" data-href="#meny-\d+"><span class="cmm-chip__img" aria-hidden="true"><img /', $part );
		// Staying at the top: the buttons themselves (no small copy as for pictures).
		$this->settings( array( 'cat_sticky' => 1, 'cat_chip_img' => array( 'd' => 99, 't' => '', 'm' => '40' ), 'cat_chip_shape' => array( 'd' => 'rounded', 't' => '', 'm' => '' ) ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-part--sticky"', $part );
		$this->assertStringContainsString( 'cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:64px;--cmm-chip-r-d:22%;--cmm-chip-img-t:64px;--cmm-chip-r-t:22%;--cmm-chip-img-m:40px;', $part, 'At most 64 px; empty: the larger screen.' );
		// The buttons' own look: the size goes into its style.
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--\w+ cmm-nav--catown cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:64px;[^"]*--cmm-tab-/', $part );
		$this->assertSame( 1, substr_count( $part, 'style="--cmm-chip-img' ) );
		// As the menus: their tabs' picture, its size and shape.
		$this->settings( array( 'cat_view' => 'menus', 'menus_nav' => 'tabs', 'menunav_pics' => 1, 'menunav_img' => array( 'd' => 40, 't' => '', 'm' => '' ), 'catnav_pics' => 0 ) );
		$this->assertStringContainsString( 'cmm-nav--pics-dev" style="--cmm-chip-img-d:40px;', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->settings( array( 'menunav_pics' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-chip__img', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		// The switch Image (as the menus' tabs) does the same as “chips” from before.
		$this->settings( array( 'cat_view' => 'buttons', 'catnav_pics' => 1 ) );
		$this->assertStringContainsString( 'cmm-nav--pics-dev', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'chips', 'catnav_pics' => 0 ) );
		// The whole menu too; buttons: no pictures.
		$this->assertStringContainsString( 'cmm-nav--pics', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'buttons', 'catnav_pics' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-chip__img', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
	}
}
