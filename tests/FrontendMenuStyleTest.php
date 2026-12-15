<?php
/**
 * The style of a menu on the website: its heading, photo, the menu pictures and tabs (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendMenuStyleTest extends RMM_Frontend_TestCase {

	public function test_name_and_description_of_a_menu_as_set() {
		$m = $this->menu( array( 'name' => 'Dinner', 'description' => 'Our evening menu.' ), array( $this->ids['cake'] => null ) );
		// Not set: as now (no variables of their own, no hiding classes).
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertMatchesRegularExpression( '/<h2 class="cmm-title">/', $html );
		$this->assertStringNotContainsString( '--cmm-mt-', $html );
		// The name off on a phone (only for screen readers there), centred, 30px under it, its colour; the description off on a tablet, 400px wide, centred.
		$this->settings(
			array(
				'menutitle_show'      => array( 'd' => '1', 't' => '', 'm' => '0' ),
				'menutitle_align'     => array( 'd' => 'center', 't' => '', 'm' => '' ),
				'menutitle_space'     => array( 'd' => '30', 't' => '', 'm' => '' ),
				'menutitle_color'     => '#123456',
				'menudesc_show'       => array( 'd' => '1', 't' => '0', 'm' => '1' ),
				'menudesc_space'      => array( 'd' => '12', 't' => '', 'm' => '' ),
				'menudesc_text'       => array( 'd' => 'center', 't' => '', 'm' => '' ),
				'type_menutitle_size' => array( 'd' => '40', 't' => '', 'm' => '' ),
			)
		);
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '<h2 class="cmm-title cmm-sr-m">', $html );
		$this->assertStringContainsString( 'cmm-intro cmm-hide-t"', $html );
		$this->assertStringContainsString( '--cmm-mt-ta-d:center;', $html );
		$this->assertStringContainsString( '--cmm-mt-mb-d:30px;', $html );
		$this->assertStringContainsString( '--cmm-mt-c:#123456;', $html );
		$this->assertStringContainsString( '--cmm-md-mb-d:12px;--cmm-md-mb-t:12px;--cmm-md-mb-m:12px;', $html );
		$this->assertStringContainsString( '--cmm-md-ta-d:center;--cmm-md-ml-d:auto;--cmm-md-mr-d:auto;', $html, 'One alignment: the text and its block.' );
		// Its font through the typography of the texts (not under Fonts).
		$this->assertStringContainsString( '.cmm .cmm-title', cmm_type_css( cmm_settings() ) );
		$s = CMM_Admin::sanitize_settings( array( 'menutitle_show' => array( 'd' => 'x', 't' => '0', 'm' => '' ), 'menutitle_space' => array( 'd' => '999', 't' => 'a', 'm' => '' ), 'menudesc_space' => array( 'd' => '300' ), 'menudesc_text' => array( 'd' => 'justify' ) ) );
		$this->assertSame( array( 'd' => '1', 't' => '0', 'm' => '' ), $s['menutitle_show'] );
		$this->assertSame( array( 'd' => '200', 't' => '', 'm' => '' ), $s['menutitle_space'] );
		$this->assertSame( array( 'd' => '200', 't' => '', 'm' => '' ), $s['menudesc_space'] );
		$this->assertSame( '', $s['menudesc_text']['d'] );
	}

	public function test_photo_of_a_menu_over_its_name() {
		$m = $this->menu( array( 'name' => 'Dinner', 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		// Off by default: none.
		$this->assertStringNotContainsString( 'cmm-menu-img', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// On the computer and tablet, over the name; 4 : 3 on the phone (the others 16 : 9).
		$this->settings( array( 'menuimg_show' => array( 'd' => 1, 't' => 1, 'm' => 0 ), 'menuimg_ratio_w' => array( 'd' => '', 't' => '', 'm' => '4' ), 'menuimg_ratio_h' => array( 'd' => '', 't' => '', 'm' => '3' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertMatchesRegularExpression( '#<header class="cmm-header"><div class="cmm-menu-img cmm-hide-m"><img [^>]+></div><h2 class="cmm-title#', $html );
		$this->assertStringContainsString( '--cmm-mi-ratio-d:16 / 9;--cmm-mi-ratio-t:16 / 9;--cmm-mi-ratio-m:4 / 3;', $html );
		// Nothing set: as now – 16 px under it, no frame, the corners of Basics, no shadow.
		$this->assertStringContainsString( '--cmm-mi-m-d:0px 0px 16px 0px;', $html );
		$this->assertStringContainsString( '--cmm-mi-bw-d:0px 0px 0px 0px;', $html );
		$this->assertStringContainsString( '--cmm-mi-r-d:10px 10px 10px 10px;', $html );
		$this->assertStringNotContainsString( '--cmm-mi-sh', $html, 'No shadow by default.' );
		$this->assertStringContainsString( '--cmm-mi-mt-d:0px;--cmm-mi-mt-t:0px;--cmm-mi-mt-m:0px;', $html, 'Not over the edge: its margin at the top.' );
		// Over the top edge of the block of the menu, as a category's photo: its margin at the top less that (an empty tablet: the computer's).
		$this->settings( array( 'menuimg_lift' => array( 'd' => '60', 't' => '', 'm' => '20' ) ) );
		$lift = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-mi-mt-d:calc(0px - 60px);--cmm-mi-mt-t:calc(0px - 60px);--cmm-mi-mt-m:calc(0px - 20px);', $lift );
		$this->settings( array( 'menuimg_lift' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		// Style of the photo, as a category's: its box on each screen, the border's style and colour, its place by the margin's sides, the shadow.
		$b = static function ( $d ) { return array( 'd' => array_fill( 0, 4, $d ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ); };
		$this->settings( array( 'menuimg_box' => 1, 'menuimg_border' => $b( '2' ), 'menuimg_padding' => $b( '4' ), 'menuimg_radius' => $b( '12' ), 'menuimg_margin' => array( 'd' => array( '', '', '24', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), 'menuimg_align' => array( 'd' => 'center', 't' => '', 'm' => '' ), 'menuimg_bs' => 'dashed', 'menuimg_bc' => '#abcdef', 'menuimg_shadow' => 1, 'menuimg_shadow_y' => 6, 'menuimg_shadow_blur' => 20, 'menuimg_shadow_color' => '#000000' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-mi-m-d:0px auto 24px auto;', $html );
		$this->assertStringContainsString( '--cmm-mi-bw-d:2px 2px 2px 2px;', $html );
		$this->assertStringContainsString( '--cmm-mi-bw-m:2px 2px 2px 2px;', $html, 'An empty phone: the larger screen\'s.' );
		$this->assertStringContainsString( '--cmm-mi-r-d:12px 12px 12px 12px;', $html );
		$this->assertStringContainsString( '--cmm-mi-ri-d:8px 8px 8px 8px;', $html, 'The picture\'s corners: less the padding.' );
		$this->assertStringContainsString( '--cmm-mi-bs:dashed;--cmm-mi-bc:#abcdef;--cmm-mi-sh:0px 6px 20px 0px #000000;', $html );
		// No switch any more: one saved off before is not taken – what is set is used.
		$this->settings( array( 'menuimg_box' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-mi-bw-d:2px 2px 2px 2px;', $html );
		$this->assertStringContainsString( '--cmm-mi-sh:0px 6px 20px 0px #000000;', $html );
		// From before (corners, space, the frame on some screens, one width): into the box, the same look.
		$old = cmm_catimg_migrate( array( 'menuimg_radius' => array( 'd' => '0', 't' => '', 'm' => '' ), 'menuimg_space' => array( 'd' => '24', 't' => '', 'm' => '8' ), 'menuimg_border_on' => array( 'd' => 1, 't' => '', 'm' => 0 ), 'menuimg_bw' => array( 'd' => '2', 't' => '', 'm' => '' ) ) );
		$this->assertSame( array( '0', '0', '0', '0' ), $old['menuimg_radius']['d'] );
		$this->assertSame( array( '', '', '', '' ), $old['menuimg_radius']['t'] );
		$this->assertSame( array( '', '', '24', '' ), $old['menuimg_margin']['d'] );
		$this->assertSame( array( '', '', '8', '' ), $old['menuimg_margin']['m'] );
		$this->assertSame( array( array( '2', '2', '2', '2' ), array( '2', '2', '2', '2' ), array( '0', '0', '0', '0' ) ), array( $old['menuimg_border']['d'], $old['menuimg_border']['t'], $old['menuimg_border']['m'] ) );
		foreach ( array( 'menuimg_space', 'menuimg_border_on', 'menuimg_bw' ) as $k ) {
			$this->assertArrayNotHasKey( $k, $old, $k );
		}
		$this->assertTrue( cmm_menuimg_box_on( array_merge( cmm_default_settings(), $old ) ), 'Not chosen yet: on, as something is set.' );
		// Before its switch: a frame where a width was set; none set: no frame.
		$this->assertSame( array( '3', '3', '3', '3' ), cmm_catimg_migrate( array( 'menuimg_bw' => array( 'd' => '3', 't' => '', 'm' => '' ) ) )['menuimg_border']['m'] );
		$this->assertSame( array( '', '', '', '' ), cmm_catimg_migrate( array( 'menuimg_bw' => array( 'd' => '', 't' => '', 'm' => '' ) ) )['menuimg_border']['d'] );
		// Saved now: as a category's box.
		$r = CMM_Admin::sanitize_settings( array( 'menuimg_box' => '1', 'menuimg_border' => $b( '3' ), 'menuimg_border_link' => 1 ) );
		$this->assertSame( array( '', array( 3, 3, 3, 3 ) ), array( $r['menuimg_box'], $r['menuimg_border']['d'] ), 'No switch: not saved.' );
		$this->assertArrayNotHasKey( 'menuimg_space', $r );
		// A menu without a picture: none.
		$plain = $this->menu( array( 'name' => 'Plain' ), array( $this->ids['cake'] => null ) );
		$this->assertStringNotContainsString( 'cmm-menu-img', $this->sc( "[cmm_menu id=\"$plain\"]" ) );
		$s = CMM_Admin::sanitize_settings( array( 'menuimg_show' => array( 'd' => '1', 't' => '0', 'm' => '' ), 'menuimg_ratio_w' => array( 'd' => '3' ), 'menuimg_ratio_h' => array( 'd' => '' ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['menuimg_show'] );
		$this->assertSame( '', $s['menuimg_ratio_w']['d'], 'Both numbers or neither.' );
	}

	public function test_menu_with_its_photo_at_the_side() {
		$m = $this->menu( array( 'name' => 'Dinner', 'description' => 'For the evening.', 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'menuimg_show' => array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		// Classic: the photo in the header, no columns.
		$this->assertStringNotContainsString( 'cmm-msplit', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( '', cmm_menu_side( cmm_settings() ) );
		// Photo at the side: the photo a column of its own, the header (no photo), the tools and the dishes in the other;
		// one column on the screens without the photo.
		$this->settings( array( 'menu_preset' => 'side' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertMatchesRegularExpression( '#<div class="cmm-msplit cmm-msplit--left cmm-msplit--no-m"><div class="cmm-msplit__img"><div class="cmm-menu-img cmm-hide-m"><img [^>]+></div></div><div class="cmm-msplit__main"><header class="cmm-header"><h2 class="cmm-title#', $html );
		$this->assertSame( 1, substr_count( $html, 'cmm-menu-img' ) );
		$main = substr( $html, strpos( $html, 'cmm-msplit__main' ) );
		$this->assertStringContainsString( '<article class="cmm-dish"', $main, 'The dishes in the other column.' );
		$this->settings( array( 'menu_side' => 'right' ) );
		$this->assertStringContainsString( '<div class="cmm-msplit cmm-msplit--right cmm-msplit--no-m">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// The menus together ([cmm_menu] without an id): each menu's photo at the side of its heading and dishes too.
		$m2   = $this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		$all  = $this->sc( '[cmm_menu]' );
		$this->assertMatchesRegularExpression( '#<section class="cmm-multi__menu" id="meny-' . $m . '" data-menu-id="' . $m . '"><div class="cmm-msplit cmm-msplit--right cmm-msplit--no-m"><div class="cmm-msplit__img"><div class="cmm-menu-img cmm-hide-m"><img [^>]+></div></div><div class="cmm-msplit__main"><h2 class="cmm-multi__title">Dinner</h2>#', $all );
		$this->assertMatchesRegularExpression( '#<section class="cmm-multi__menu" id="meny-' . $m2 . '" data-menu-id="' . $m2 . '"><h2 class="cmm-multi__title">Lunch</h2>#', $all, 'A menu without a photo: as Classic.' );
		// Name above the photo: the header (its name and description, no photo) over the columns – the photo, the tools and dishes.
		$this->settings( array( 'menu_preset' => 'top', 'menu_side' => 'left' ) );
		$this->assertTrue( cmm_menu_head_above( cmm_settings() ) );
		$this->assertSame( 'left', cmm_menu_side( cmm_settings() ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertMatchesRegularExpression( '#<header class="cmm-header"><h2 class="cmm-title">Dinner</h2><div class="cmm-intro"><p>For the evening.</p>\s*</div></header><div class="cmm-msplit cmm-msplit--left cmm-msplit--no-m"><div class="cmm-msplit__img"><div class="cmm-menu-img cmm-hide-m"><img [^>]+></div></div><div class="cmm-msplit__main"><div class="cmm-tools#', $html );
		$this->assertSame( 1, substr_count( $html, '<header class="cmm-header">' ) );
		// The menus together: the heading and the description over the columns, not again inside.
		$all = $this->sc( '[cmm_menu]' );
		$this->assertMatchesRegularExpression( '#<section class="cmm-multi__menu" id="meny-' . $m . '" data-menu-id="' . $m . '"><h2 class="cmm-multi__title">Dinner</h2><div class="cmm-intro"><p>For the evening.</p>\s*</div><div class="cmm-msplit cmm-msplit--left cmm-msplit--no-m"><div class="cmm-msplit__img">#', $all );
		$sec = substr( $all, strpos( $all, 'id="meny-' . $m . '"' ) );
		$sec = substr( $sec, 0, strpos( $sec, '</section>' ) );
		$this->assertSame( 1, substr_count( $sec, 'For the evening.' ) );
		$this->assertMatchesRegularExpression( '#<section class="cmm-multi__menu" id="meny-' . $m2 . '" data-menu-id="' . $m2 . '"><h2 class="cmm-multi__title">Lunch</h2>#', $all, 'Without a photo: as Classic.' );
		// No photo (off on every screen): as Classic.
		$this->settings( array( 'menuimg_show' => array( 'd' => 0, 't' => 0, 'm' => 0 ) ) );
		$this->assertStringNotContainsString( 'cmm-msplit', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// The design: two columns, the side turned, a phone one under the other, upright unless set.
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-msplit { display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 3fr);', $css );
		$this->assertStringContainsString( '.cmm-msplit--right > .cmm-msplit__img { order: 2; }', $css );
		$this->assertStringContainsString( '--cmm-mi-ratio: var(--cmm-mi-ratio-d, 4 / 5);', $css );
		$this->assertMatchesRegularExpression( '#@media \(max-width: 600px\) \{ \.cmm-msplit \{ display: block;#', $css );
		$this->settings( array( 'menu_preset' => 'classic', 'menu_side' => 'left', 'menuimg_show' => array( 'd' => 0, 't' => 0, 'm' => 0 ) ) );
	}

	public function test_style_of_a_category_switch() {
		// Not chosen yet: on when something is set (as before); off: the design's block, the values kept.
		$set = array( 'catbox_bg' => '#eeeeee', 'catbox_shadow' => 1 );
		$this->settings( array( 'catbox_box' => '' ) + $set );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-cb-bg:#eeeeee;', $vars );
		$this->assertStringContainsString( '--cmm-cb-sh:', $vars );
		// No switch any more: one saved off before – what was set then was not shown, so it is not taken now either.
		$this->settings( array( 'catbox_box' => 0 ) + $set );
		$this->assertStringNotContainsString( '--cmm-cb-', CMM_Frontend::style_vars() );
		$this->assertSame( '', cmm_settings()['catbox_bg'] );
		$this->settings( array( 'catbox_box' => 1 ) + $set );
		$this->assertStringContainsString( '--cmm-cb-bg:#eeeeee;', CMM_Frontend::style_vars() );
		$this->assertSame( '', cmm_settings()['catbox_box'] );
		$this->assertFalse( cmm_catstyle_on( cmm_default_settings() ), 'Nothing set: off.' );
	}

	public function test_style_of_the_menu_on_the_head() {
		// Nothing set: none of its variables (the design's head, 18px under it).
		$this->assertStringNotContainsString( '--cmm-mh-', CMM_Frontend::style_vars() );
		$set = array(
			'menubox_padding' => array( 'd' => array( '20', '20', '20', '20' ), 't' => array( '', '', '', '' ), 'm' => array( '10', '10', '10', '10' ) ),
			'menubox_border'  => array( 'd' => array( '1', '1', '1', '1' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
			'menubox_bg'      => '#f5f0e8',
			'menubox_bs'      => 'dotted',
			'menubox_shadow'  => 1,
		);
		// Not chosen yet, something set: on.
		$this->settings( array( 'menubox_box' => '' ) + $set );
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-mh-p-d:20px 20px 20px 20px;', '--cmm-mh-p-t:20px 20px 20px 20px;', '--cmm-mh-p-m:10px 10px 10px 10px;', '--cmm-mh-m-d:0px 0px 18px 0px;', '--cmm-mh-bw-d:1px 1px 1px 1px;', '--cmm-mh-bg:#f5f0e8;', '--cmm-mh-bs:dotted;', '--cmm-mh-sh:0px 8px 20px 0px rgba(0,0,0,0.15);' ) as $part ) {
			$this->assertStringContainsString( $part, $vars, $part );
		}
		$this->assertStringNotContainsString( '--cmm-mh-bc:', $vars, 'No colour of its own: the line colour (CSS).' );
		// No switch any more: one saved off before is not taken – what is set is used.
		$this->settings( array( 'menubox_box' => 0 ) );
		$this->assertStringContainsString( '--cmm-mh-bg:#f5f0e8;', CMM_Frontend::style_vars() );
		// The design takes them on the head of the menu.
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm .cmm-header { box-sizing: border-box; margin: var(--cmm-mh-m); padding: var(--cmm-mh-p);', $css );
		$this->assertStringContainsString( '<header class="cmm-header">', $this->sc( "[catalog_commerce menu=\"{$this->ids['menu']}\"]" ) );
	}

	public function test_presets_of_the_menu_pictures() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		// Polaroid: the empty fields take its numbers (a white frame, square photos, small corners).
		$this->settings( array( 'menus_nav' => 'images', 'menus_preset' => 'polaroid' ) );
		$html = $this->sc( '[cmm_menus]' );
		foreach ( array( '--cmm-tile-p-d:8px 8px 8px 8px;', '--cmm-tile-bw-d:1px 1px 1px 1px;', '--cmm-tile-r-d:4px 4px 4px 4px;', '--cmm-tile-ratio-d:1 / 1;', '--cmm-tile-imr-d:2px;', '--cmm-tile-bc:#e5e5e5;' ) as $needle ) {
			$this->assertStringContainsString( $needle, $html, $needle );
		}
		$this->assertStringContainsString( 'cmm-menutiles--below', $html );
		// A value set wins over the preset's (here: the padding and the ratio on the computer).
		$this->settings( array( 'menus_padding' => array( 'd' => array( 2, 2, 2, 2 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), 'menus_ratio' => 'custom', 'menus_ratio_w' => array( 'd' => '16', 't' => '', 'm' => '' ), 'menus_ratio_h' => array( 'd' => '9', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '--cmm-tile-p-d:2px 2px 2px 2px;', $html );
		$this->assertStringContainsString( '--cmm-tile-ratio-d:16 / 9;', $html );
		$this->assertStringContainsString( '--cmm-tile-bw-d:1px 1px 1px 1px;', $html, 'The rest: still the preset\'s.' );
		// The darkened picture: on the picture, the whole photo darkened, the name in the middle in capitals.
		$this->settings( array( 'menus_preset' => 'dark', 'menus_padding' => array( 'd' => array( '', '', '', '' ) ), 'menus_ratio' => 'auto' ) );
		$html = $this->sc( '[cmm_menus]' );
		foreach ( array( 'cmm-menutiles--bottom is-shade-flat', 'has-tn-cva-center', '--cmm-tn-tt-d:uppercase;', '--cmm-tile-ratio-d:1 / 1;' ) as $needle ) {
			$this->assertStringContainsString( $needle, $html, $needle );
		}
		// Its choices set: theirs (under the photo).
		$this->settings( array( 'menus_tile' => 'below' ) );
		$this->assertStringContainsString( 'cmm-menutiles--below', $this->sc( '[cmm_menus]' ) );
		// The name on the picture: on it, a gradient, the name at the bottom left; the outline: a thin frame, square.
		$this->settings( array( 'menus_preset' => 'photo', 'menus_tile' => '' ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( 'cmm-menutiles--bottom', $html );
		$this->assertStringNotContainsString( 'is-shade-', $html );
		$this->assertStringContainsString( '--cmm-tn-na-d:start;', $html );
		$this->assertStringContainsString( '--cmm-tile-ratio-d:4 / 5;', $html );
		$this->settings( array( 'menus_preset' => 'outline' ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '--cmm-tile-bw-d:1px 1px 1px 1px;', $html );
		$this->assertStringContainsString( '--cmm-tile-r-d:0px 0px 0px 0px;', $html );
		// Its own frame (no switch): over the preset's.
		$this->settings( array( 'menus_box' => 0, 'menus_border' => array( 'd' => array( 5, 5, 5, 5 ) ) ) );
		$this->assertStringContainsString( '--cmm-tile-bw-d:5px 5px 5px 5px;', $this->sc( '[cmm_menus]' ) );
		// Saving: the preset, the empty numbers stay empty (the preset's), an unknown preset: the name under the picture.
		$out = CMM_Admin::sanitize_settings( array( 'menus_preset' => 'polaroid', 'menus_padding' => array( 'd' => array( '', '', '', '' ) ), 'menus_border_color' => '' ) );
		$this->assertSame( array( 'polaroid', array( '', '', '', '' ), '' ), array( $out['menus_preset'], $out['menus_padding']['d'], $out['menus_border_color'] ) );
		$this->assertSame( array( '', '', '', '' ), $out['cats_padding']['d'], 'The category pictures: empty, the preset\'s too.' );
		$out = CMM_Admin::sanitize_settings( array( 'cats_preset' => 'dark', 'cats_tile' => '', 'cats_shade' => '' ) );
		$this->assertSame( array( 'dark', '', '' ), array( $out['cats_preset'], $out['cats_tile'], $out['cats_shade'] ) );
		$this->assertSame( 'below', CMM_Admin::sanitize_settings( array( 'cats_preset' => 'x' ) )['cats_preset'] );
		$c = cmm_menus_preset_migrate( array( 'radius' => 10, 'cats_tile' => 'above', 'cats_shade' => 'flat', 'cats_border' => array( 'd' => array( 0, 0, 0, 0 ) ), 'cats_border_color' => '#E5E5E5' ), 'cats_' );
		$this->assertSame( array( '', '', array( '', '', '', '' ), '' ), array( $c['cats_tile'], $c['cats_shade'], $c['cats_border']['d'], $c['cats_border_color'] ), 'The category pictures from before: the preset\'s.' );
		$this->assertSame( array( 'bottom', 'flat' ), array_values( array_intersect_key( cmm_menus_preset_migrate( array( 'cats_tile' => 'bottom', 'cats_shade' => 'flat' ), 'cats_' ), array( 'cats_tile' => 1, 'cats_shade' => 1 ) ) ), 'On the picture: as it was.' );
		$this->assertSame( 'below', CMM_Admin::sanitize_settings( array( 'menus_preset' => 'x' ) )['menus_preset'] );
		// Saved before the presets: the standard values from then are the preset's.
		$m = cmm_menus_preset_migrate( array( 'radius' => 10, 'menus_tile' => 'below', 'menus_shade' => 'flat', 'menus_margin' => array( 'd' => array( 0, 0, 0, 0 ) ), 'menus_radius' => array( 'd' => array( 10, 10, 10, 10 ) ), 'menus_border' => array( 'd' => array( 2, 2, 2, 2 ) ), 'menus_border_color' => '#e5e5e5' ) );
		$this->assertSame( array( '', '', array( '', '', '', '' ), array( '', '', '', '' ), array( 2, 2, 2, 2 ), '' ), array( $m['menus_tile'], $m['menus_shade'], $m['menus_margin']['d'], $m['menus_radius']['d'], $m['menus_border']['d'], $m['menus_border_color'] ) );
		$this->assertSame( 'bottom', cmm_menus_preset_migrate( array( 'menus_tile' => 'bottom' ) )['menus_tile'] );
		$this->assertSame( 'flat', cmm_menus_preset_migrate( array( 'menus_preset' => 'below', 'menus_tile' => 'below', 'menus_shade' => 'flat' ) )['menus_shade'], 'Saved with the presets: as it is.' );
	}

	public function test_style_and_photo_of_the_menu_pictures() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		// The photo's own corners on each screen (empty: the larger screen's); none: not set.
		$this->settings( array( 'menus_nav' => 'images' ) );
		$this->assertStringNotContainsString( 'has-imr', $this->sc( '[cmm_menus]' ) );
		$this->settings( array( 'menus_img_radius' => array( 'd' => '12', 't' => '', 'm' => '4' ) ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '--cmm-tile-imr-d:12px;--cmm-tile-imr-t:12px;--cmm-tile-imr-m:4px;', $html );
		$this->assertStringContainsString( 'has-imr', $html );
		// The style (no switch): an own shadow off counts as set – no shadow, a switch saved off before not taken.
		$this->settings( array( 'menus_box' => 0, 'menus_shadow' => 0 ) );
		$this->assertTrue( cmm_menus_box_on( cmm_settings() ) );
		$this->assertStringContainsString( '--cmm-tile-sh:none;', $this->sc( '[cmm_menus]' ) );
		$this->assertFalse( cmm_menus_box_on( array( 'menus_box' => '' ) + cmm_default_settings() ) );
		// The caption's background: in the style, used when set.
		$this->settings( array( 'menus_box' => 0, 'menus_cap_bg' => '#f3e3c3' ) );
		$this->assertStringContainsString( '--cmm-tn-cpbg:#f3e3c3;', $this->sc( '[cmm_menus]' ) );
		$this->assertTrue( cmm_menus_box_on( array( 'menus_box' => '', 'menus_cap_bg' => '#f3e3c3' ) + cmm_default_settings() ) );
		// The name and the number: their own alignment (the name centred, the number right on a phone); no letter-spacing.
		$this->settings( array( 'menus_name_align' => array( 'd' => 'center', 't' => '', 'm' => '' ), 'menus_count_align' => array( 'd' => '', 't' => '', 'm' => 'end' ), 'menus_name_letter' => array( 'd' => '2', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '--cmm-tn-na-d:center;--cmm-tn-na-t:center;--cmm-tn-na-m:center;', $html );
		$this->assertStringContainsString( '--cmm-tn-cna-m:end;', $html );
		$this->assertStringContainsString( '--cmm-tn-cna-d:center;--cmm-tn-cna-t:center;--cmm-tn-cna-m:end;', $html, 'The computer empty: the preset\'s.' );
		$this->assertStringNotContainsString( 'has-tn-ls', $html );
		$this->assertStringNotContainsString( '--cmm-tn-ls-', $html );
		// The category pictures: the same (the caption's Text-align from before their name's and number's, no letter-spacing).
		$s = cmm_menus_label_view( array( 'menus_of' => 'cats', 'menus_cap_align' => array( 'd' => 'end', 't' => '', 'm' => '' ), 'menus_name_letter' => array( 'd' => '2', 't' => '', 'm' => '' ) ) );
		$this->assertSame( array( '', '', 'end', 'end' ), array( $s['menus_cap_align']['d'], $s['menus_name_letter']['d'], $s['menus_name_align']['d'], $s['menus_count_align']['d'] ) );
		// Placement: on the photo, its Kind (Default: a gradient; the whole photo; none); above from before: under.
		$this->settings( array( 'menus_tile' => 'bottom', 'menus_shade' => '' ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( 'cmm-menutiles--bottom', $html );
		$this->assertStringNotContainsString( 'is-shade-', $html );
		$this->settings( array( 'menus_shade' => 'flat' ) );
		$this->assertStringContainsString( 'cmm-menutiles--bottom is-shade-flat', $this->sc( '[cmm_menus]' ) );
		$this->settings( array( 'menus_shade' => 'none' ) );
		$this->assertStringContainsString( 'is-shade-none', $this->sc( '[cmm_menus]' ) );
		$this->settings( array( 'menus_tile' => 'above' ) );
		$this->assertStringContainsString( 'cmm-menutiles--below', $this->sc( '[cmm_menus]' ) );
		$this->settings( array( 'menus_tile' => '', 'menus_shade' => '' ) );
		// The category pictures' own: the same (their shadow in their style, an own one counts as on).
		$this->assertTrue( cmm_menus_box_on( array( 'menus_box' => '', 'menus_shadow' => 0, 'menus_of' => 'cats' ) + cmm_default_settings() ) );
	}

	public function test_menus_behaviour() {
		// By default as before: [cmm_menus] filters (“All”), scrolls with the page; the whole menu's tools stay (the categories').
		$this->assertSame( 'filter', cmm_menu_mode() );
		$this->assertSame( array(), cmm_menu_offsets() );
		$part = $this->sc( '[cmm_menus view="tabs"]' );
		$this->assertStringContainsString( 'data-menu-filter=""', $part );
		$this->assertStringNotContainsString( 'data-menu-jump', $part );
		$this->assertStringNotContainsString( 'cmm-part--sticky', $part );
		$this->assertStringNotContainsString( '--cmm-mtop', $part );
		// Scroll to the menu: no “All”, each button goes to its menu (in the whole menu too).
		$this->settings( array( 'menunav_mode' => 'anchor' ) );
		$part = $this->sc( '[cmm_menus view="tabs"]' );
		$this->assertStringNotContainsString( 'data-menu-filter', $part );
		$this->assertGreaterThan( 1, substr_count( $part, 'data-menu-jump=' ) );
		$this->assertGreaterThan( 1, substr_count( $this->sc( '[cmm_menus view="images"]' ), 'data-menu-jump=' ) );
		$all = $this->sc( '[cmm_menu menus="tabs"]' );
		$this->assertStringContainsString( 'data-menu-jump=', $all );
		$this->assertStringNotContainsString( 'data-menu-filter', $all );
		// Staying at the top: the tabs themselves, the pictures a small copy (front.js); its own space above on each screen.
		$this->settings( array( 'menunav_mode' => 'filter', 'menunav_sticky' => 1, 'cat_sticky' => 0, 'menunav_offset' => array( 'd' => '80', 't' => '', 'm' => '40' ) ) );
		$this->assertSame( array( 'd' => 80, 't' => 80, 'm' => 40 ), cmm_menu_offsets() );
		$part = $this->sc( '[cmm_menus view="tabs"]' );
		$this->assertStringContainsString( 'cmm-part--menus cmm-design-classic cmm-part--sticky has-menutop"', $part );
		$this->assertStringContainsString( '--cmm-mtop-d:80px;--cmm-mtop-t:80px;--cmm-mtop-m:40px;', $part );
		$this->assertStringContainsString( 'cmm-part--sticktiles has-menutop"', $this->sc( '[cmm_menus view="images"]' ) );
		// The whole menu: the tools with the menu tabs stay (the categories' off), with the menus' space; the pictures in their own block.
		$this->assertStringContainsString( '<div class="cmm-tools has-menutop">', $this->sc( '[cmm_menu menus="tabs"]' ) );
		$this->assertStringContainsString( '<div class="cmm-menustick has-menutop">', $this->sc( '[cmm_menu menus="images"]' ) );
		// No space of its own: the categories' (the cat_offset variables), no class.
		$this->settings( array( 'menunav_offset' => array( 'd' => '', 't' => '', 'm' => '' ), 'cat_offset' => array( 'd' => '30', 't' => '', 'm' => '' ) ) );
		$this->assertSame( array(), cmm_menu_offsets() );
		$part = $this->sc( '[cmm_menus view="tabs"]' );
		$this->assertStringContainsString( 'cmm-part--sticky"', $part );
		$this->assertStringNotContainsString( 'has-menutop', $part );
		$this->assertStringContainsString( '<div class="cmm-tools">', $this->sc( '[cmm_menu menus="tabs"]' ) );
		// Off: the tools scroll with the page again (the categories' off too).
		$this->settings( array( 'menunav_sticky' => 0 ) );
		$this->assertStringContainsString( '<div class="cmm-tools cmm-tools--static">', $this->sc( '[cmm_menu menus="tabs"]' ) );
		$this->assertStringNotContainsString( 'cmm-menustick', $this->sc( '[cmm_menu menus="images"]' ) );
		// A wrong mode: filter.
		$this->assertSame( 'filter', cmm_menu_mode( array( 'menunav_mode' => 'x' ) ) );
	}

	public function test_filter_buttons_style_as_the_tabs() {
		$m = $this->ids['menu'];
		// As the menu tabs: no switch – their own when set (one saved off before: what was set then is not taken); the outline preset too.
		$this->settings( array( 'filt_box' => 0, 'filt_bg' => '#ff0000' ) );
		$this->assertStringNotContainsString( '#ff0000', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'filt_bg' => '#ff0000' ) );
		$this->assertStringContainsString( '--cmm-tab-bg:#ff0000;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// Block: the block round all the buttons, at the top its own colours (no size of its own).
		$this->settings( array( 'filtbox_bg' => '#112233', 'filtbox_radius' => array( 'd' => array( 20, 20, 20, 20 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), 'filtfix_bg' => '#445566' ) );
		$html = $this->sc( "[cmm_filters menu=\"$m\"]" );
		$this->assertMatchesRegularExpression( '#<div class="cmm-filters cmm-filters--icons-\w+ cmm-tabs cmm-tabs--pill has-tabsbox has-tabsbox-bg has-tabsfix has-tabsfix-bg" style="--cmm-tb-m-d:#', $html );
		$this->assertStringContainsString( '--cmm-tb-r-d:20px 20px 20px 20px;', $html );
		$this->assertStringContainsString( '--cmm-tb-bg:#112233;', $html );
		$this->assertStringContainsString( '--cmm-tf-bg:#445566;', $html );
		$this->assertStringContainsString( '--cmm-tab-bg:#ff0000;', $html, 'One button: its own as well.' );
		$this->assertStringNotContainsString( '--cmm-tf-r-', $html );
		$this->assertSame( 'outline', CMM_Admin::sanitize_settings( array( 'filt_style' => 'outline' ) )['filt_style'] );
	}

		public function test_category_tabs_and_pictures_as_the_menus() {
		$m   = $this->ids['menu'];
		$nav = function () use ( $m ) {
			return $this->sc( "[cmm_categories menu=\"$m\"]" );
		};
		// The tabs: their photo on each screen (off on the phone: hidden there; an empty tablet: as the computer).
		$this->settings( array( 'cat_view' => 'buttons', 'catnav_pics' => array( 'd' => 1, 't' => '', 'm' => 0 ) ) );
		$html = $nav();
		$this->assertStringContainsString( 'cmm-nav--pics', $html );
		$this->assertStringContainsString( 'cmm-nav--nopics-m', $html );
		$this->assertStringNotContainsString( 'cmm-nav--nopics-t', $html );
		$this->settings( array( 'catnav_pics' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-nav--pics', $nav() );
		// Their style (as the menu tabs'): no switch, their own when set.
		$this->assertStringNotContainsString( '#ff0000', $nav() );
		$this->settings( array( 'chips_bg' => '#ff0000' ) );
		$this->assertStringContainsString( '--cmm-tab-bg:#ff0000;', $nav() );
		// The pictures: their preset, as the menu pictures (the darkened picture: on the photo, the whole photo, 1 : 1).
		$this->settings( array( 'cat_view' => 'images', 'cats_preset' => 'dark' ) );
		$html = $nav();
		$this->assertStringContainsString( 'cmm-menutiles--bottom is-shade-flat', $html );
		$this->assertStringContainsString( '--cmm-tile-ratio-d:1 / 1;', $html );
		$this->assertStringContainsString( '--cmm-tn-na-d:center;', $html );
		// Their own Placement wins; the polaroid's frame.
		$this->settings( array( 'cats_preset' => 'polaroid', 'cats_tile' => 'bottom' ) );
		$html = $nav();
		$this->assertStringContainsString( 'cmm-menutiles--bottom', $html );
		$this->assertStringContainsString( '--cmm-tile-p-d:8px 8px 8px 8px;', $html );
		$this->assertStringContainsString( '--cmm-tile-bw-d:1px 1px 1px 1px;', $html );
	}
}
