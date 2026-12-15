<?php
/**
 * Choosing a menu on the website: the pictures and the tabs of the menus (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendMenuChoiceTest extends RMM_Frontend_TestCase {

	public function test_own_box_of_the_menu_pictures_when_set() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		$pad = array( 'd' => array( 7, 7, 7, 7 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		// Not chosen yet: on when something is not the standard (sites from before keep their look).
		$this->settings( array( 'menus_nav' => 'images', 'menus_box' => '', 'menus_padding' => $pad, 'menus_border_color' => '#ff0000' ) );
		$this->assertTrue( cmm_menus_box_on( cmm_settings() ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '7px 7px 7px 7px', $html );
		$this->assertStringContainsString( '#ff0000', $html );
		// No switch any more: one saved off before is not taken – what is set is used.
		$this->settings( array( 'menus_box' => 0 ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '7px 7px 7px 7px', $html );
		$this->assertStringContainsString( '#ff0000', $html );
		// Nothing of its own: the standard – no frame, not on the chosen one either (its name shows it).
		$none = array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		$this->settings( array( 'menus_padding' => $none, 'menus_border_color' => '' ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '--cmm-tile-bw-d:0px 0px 0px 0px;', $html );
		$this->assertStringContainsString( '--cmm-tile-afw-d:0px 0px 0px 0px;', $html );
		$this->assertFalse( cmm_menus_box_on( array( 'menus_box' => '' ) + cmm_default_settings() ) );
		// The categories' own pictures: no switch either – on when set.
		$this->assertTrue( cmm_menus_box_on( array( 'menus_box' => '', 'menus_of' => 'cats', 'menus_padding' => $pad ) + cmm_default_settings() ) );
		$this->assertTrue( cmm_menus_box_on( array( 'menus_box' => 0, 'menus_padding' => $pad ) + cmm_default_settings() ) );
		// Their switch saved off before: what was set there was not shown, so it is not taken now either.
		$old = cmm_cats_box_migrate( array( 'cats_box' => 0, 'cats_padding' => $pad, 'cats_cap_bg' => '#ff0000', 'cats_shadow' => 1, 'cats_preset' => 'dark' ) );
		$this->assertSame( array( 'cats_box' => '', 'cats_preset' => 'dark' ), $old );
		$this->assertSame( array( 'cats_box' => '', 'cats_cap_bg' => '#ff0000' ), cmm_cats_box_migrate( array( 'cats_box' => 1, 'cats_cap_bg' => '#ff0000' ) ) );
		// Saving: no switch for the menu pictures nor the categories'.
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'menus_box' => '1' ) )['menus_box'] );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'cats_box' => '1' ) )['cats_box'] );
		$this->assertArrayHasKey( 'cats_box', cmm_default_settings() );
	}

	public function test_icon_on_the_menu_tabs() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		$this->menu( array( 'name' => 'Dinner' ), array( $this->ids['cake'] => null ) );
		// None: the tabs as before.
		$this->settings( array( 'menus_nav' => 'tabs' ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringNotContainsString( 'cmm-tabicon', $html );
		$this->assertStringNotContainsString( 'has-tabicon', $html );
		// One icon on every tab, “All” too, before the name (the CSS puts it at the left or the right).
		$svg = cmm_fa_icon( 's:utensils' );
		$this->settings(
			array(
				'tabimg_kind'         => 'icon',
				'menunav_pics'        => array( 'd' => 1, 't' => 1, 'm' => 0 ),
				'tabicon'             => 's:utensils',
				'tabicon_svg'         => $svg,
				'tabicon_pos'         => array( 'd' => 'left', 't' => '', 'm' => 'right' ),
				'tabicon_size'        => array( 'd' => '20', 't' => '', 'm' => '14' ),
				'tabicon_radius'      => array( 'd' => '50', 't' => '', 'm' => '' ),
				'tabicon_pad'         => array( 'd' => '4', 't' => '', 'm' => '' ),
				'tabicon_color'       => '#112233',
				'tabicon_bg_active'   => '#ffffff',
			)
		);
		$html = $this->sc( '[cmm_menu]' );
		$nav  = substr( $html, strpos( $html, '<nav class="cmm-nav cmm-nav--menus' ) );
		$nav  = substr( $nav, 0, strpos( $nav, '</nav>' ) );
		$this->assertStringContainsString( 'has-tabicon cmm-nav--noicon-m', $nav, 'Not on the phone (Image off there).' );
		$this->assertStringNotContainsString( 'cmm-chip__img', $nav, 'The icon instead of the menu pictures.' );
		$one = '<span class="cmm-tabicon" aria-hidden="true"><svg viewBox="0 0 512 512" focusable="false"><path d="' . esc_attr( $svg[2] ) . '"/></svg></span>';
		$this->assertSame( substr_count( $nav, '<button' ), substr_count( $nav, $one ), 'On every tab.' );
		$this->assertStringContainsString( 'data-menu-filter="" aria-pressed="true">' . $one . 'All</button>', $nav );
		$this->assertStringContainsString( '--cmm-ti-o-d:-1;--cmm-ti-s-d:20px;--cmm-ti-r-d:50px;--cmm-ti-p-d:4px;--cmm-ti-o-m:1;--cmm-ti-s-m:14px;--cmm-ti-c:#112233;--cmm-ti-abg:#ffffff;', $nav );
		// The category tabs: no icon.
		$this->assertSame( substr_count( $html, 'cmm-tabicon' ), substr_count( $nav, 'cmm-tabicon' ) );
		// Image off on every screen, or the menu picture chosen: no icon.
		$this->settings( array( 'menunav_pics' => array( 'd' => 0, 't' => 0, 'm' => 0 ) ) );
		$this->assertStringNotContainsString( 'cmm-tabicon', $this->sc( '[cmm_menu]' ) );
		$this->settings( array( 'menunav_pics' => array( 'd' => 1, 't' => 1, 'm' => 1 ), 'tabimg_kind' => 'photo' ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringNotContainsString( 'cmm-tabicon', $html );
		$this->assertStringContainsString( 'cmm-chip__img', $html );
		$this->settings( array( 'tabimg_kind' => 'icon' ) );
		// A path that is not an icon's: none.
		$this->settings( array( 'tabicon_svg' => array( 10, 10, '"><script>' ) ) );
		$this->assertStringNotContainsString( 'cmm-tabicon', $this->sc( '[cmm_menu]' ) );
		// The design: at the left or the right, its look on each screen and in each state.
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-tabicon { order: var(--cmm-ti-o);', $css );
		$this->assertStringContainsString( '.cmm-chip.is-active .cmm-tabicon { color: var(--cmm-ti-ac, var(--cmm-ti-c, currentColor)); background: var(--cmm-ti-abg, var(--cmm-ti-bg, transparent)); }', $css );
		$this->assertStringContainsString( '--cmm-ti-o: var(--cmm-ti-o-m, var(--cmm-ti-o-t, var(--cmm-ti-o-d, -1)));', $css );
		$this->settings( array( 'tabicon' => '', 'tabicon_svg' => array() ) );
	}

	public function test_gap_of_the_menu_pictures_empty_is_the_standard() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		// Emptied (backspace): the standard 16 px on a computer, a tablet / phone the larger screen's.
		$out = CMM_Admin::sanitize_settings( array( 'menus_gap' => array( 'd' => '', 't' => '8', 'm' => '' ) ) );
		$this->assertSame( array( 'd' => '', 't' => 8, 'm' => '' ), $out['menus_gap'] );
		$this->settings( array( 'menus_nav' => 'images', 'menus_gap' => $out['menus_gap'] ) );
		$this->assertStringContainsString( '--cmm-gap-d:16px;', $this->sc( '[cmm_menus]' ) );
		$this->assertStringContainsString( '--cmm-gap-t:8px;', $this->sc( '[cmm_menus]' ) );
		$this->assertStringContainsString( '--cmm-gap-m:8px;', $this->sc( '[cmm_menus]' ) );
		// 0 stays 0.
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array( 'menus_gap' => array( 'd' => '0' ) ) )['menus_gap']['d'] );
	}

	public function test_label_of_the_menu_pictures_caption_and_number() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		$this->settings(
			array(
				'menus_nav'                => 'images',
				'menus_cap_align'          => array( 'd' => 'start', 't' => '', 'm' => 'center' ),
				'menus_count_font'         => 'heading',
				'menus_count_weight'       => array( 'd' => '700', 't' => '', 'm' => '' ),
				'menus_count_color_hover'  => '#ff0000',
				'menus_count_color_active' => '#00ff00',
			)
		);
		$html = $this->sc( '[cmm_menus]' );
		// The caption's alignment from before: the name's and the number's (left on a computer and a tablet, centred on a phone).
		$this->assertStringContainsString( '--cmm-tn-na-d:start;--cmm-tn-na-t:start;--cmm-tn-na-m:center;', $html );
		$this->assertStringContainsString( '--cmm-tn-cna-d:start;--cmm-tn-cna-t:start;--cmm-tn-cna-m:center;', $html );
		$this->assertStringNotContainsString( 'has-tn-ca ', $html );
		// The number of dishes: the same kinds of settings as the name.
		$this->assertStringContainsString( '--cmm-tn-cfw-d:700;', $html );
		$this->assertStringContainsString( '--cmm-tn-cff:var(--cmm-heading-font, inherit);', $html );
		$this->assertStringContainsString( '--cmm-tn-cch:#ff0000;', $html );
		$this->assertStringContainsString( '--cmm-tn-cca:#00ff00;', $html );
		foreach ( array( 'has-tn-na', 'has-tn-cna', 'has-tn-cfw', 'has-tn-cff', 'has-tn-cch', 'has-tn-cca' ) as $cls ) {
			$this->assertStringContainsString( $cls, $html );
		}
		// The name on the picture: the category pictures' own (Placement), the same settings read as the menus'
		// (cmm_cats_view()).
		$m      = $this->ids['menu'];
		$set    = function ( $values ) {
			$own = array( 'cat_view' => 'images' );
			foreach ( $values as $k => $v ) {
				$own[ 0 === strpos( $k, 'menus_' ) ? 'cats_' . substr( $k, 6 ) : $k ] = $v;
			}
			$this->settings( $own );
		};
		$render = function () use ( $m ) {
			return $this->sc( "[cmm_categories menu=\"$m\"]" );
		};
		$set( array( 'menus_tile' => 'bottom' ) );
		$this->assertStringContainsString( 'cmm-menutiles--below', $this->sc( '[cmm_menus]' ), 'The menu pictures: their own Placement (Default: under the picture).' );
		// The name on the picture: the number's box in each state and rounded corners.
		$set( array( 'menus_tile' => 'bottom', 'menus_count_bg' => '#2271b1', 'menus_count_bg_active' => '#111111', 'menus_count_corners' => 'rounded' ) );
		$html = $render();
		$this->assertStringContainsString( '--cmm-tn-cbg:#2271b1;', $html );
		$this->assertStringContainsString( '--cmm-tn-cbga:#111111;', $html );
		$this->assertStringContainsString( 'has-tn-cr-rounded', $html );
		$this->assertStringNotContainsString( 'has-tn-nr-', $html, 'The name\'s box: its own corners.' );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'menus_name_corners' => 'oval' ) )['menus_name_corners'] );
		$set( array( 'menus_name_corners' => 'round' ) );
		$this->assertStringContainsString( 'has-tn-nr-round', $render(), 'Fully round.' );
		// One setting of both from before: each box.
		$s = cmm_tile_migrate( array( 'menus_badge_corners' => 'rounded', 'menus_name_corners' => '', 'menus_count_corners' => 'round' ) );
		$this->assertSame( array( 'rounded', 'round', false ), array( $s['menus_name_corners'], $s['menus_count_corners'], isset( $s['menus_badge_corners'] ) ) );
		// Zoom on hover: on by default; off, a class; a backup from before (no setting): on.
		$this->assertStringNotContainsString( 'no-zoom', $render() );
		$set( array( 'menus_zoom' => 0 ) );
		$this->assertStringContainsString( 'no-zoom', $render() );
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array( 'menus_zoom' => '0' ) )['menus_zoom'] );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array() )['menus_zoom'] );
		$set( array( 'menus_zoom' => 1 ) );
		// The overlay: Default the preset's (a gradient, no class), the whole picture (how dark), none; only on the picture.
		$this->assertStringNotContainsString( 'is-shade-', $render() );
		$set( array( 'menus_shade' => 'none' ) );
		$this->assertStringContainsString( 'is-shade-none', $render() );
		$set( array( 'menus_shade' => 'gradient' ) );
		$this->assertStringNotContainsString( 'is-shade-', $render() );
		$set( array( 'menus_shade' => 'flat', 'menus_overlay_hover' => 70, 'menus_overlay' => 'rgba(120,20,20,0.3)' ) );
		$html = $render();
		$this->assertStringContainsString( 'cmm-menutiles--bottom is-shade-flat', $html );
		$this->assertStringContainsString( '--cmm-tile-ovch:rgba(0,0,0,0.7);', $html, 'A number from before: black, so dark.' );
		$this->assertStringContainsString( '--cmm-tile-ovc:rgba(120,20,20,0.3);', $html, 'Its own colour.' );
		$this->assertSame( 'rgba(0,0,0,0.25)', CMM_Admin::sanitize_settings( array( 'menus_overlay' => '25' ) )['menus_overlay'] );
		$this->assertSame( '#123456', CMM_Admin::sanitize_settings( array( 'menus_overlay_active' => '#123456' ) )['menus_overlay_active'] );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'menus_overlay_hover' => 'dark' ) )['menus_overlay_hover'] );
		$set( array( 'menus_shade' => 'none' ) );
		$this->assertStringContainsString( 'is-shade-none', $render() );
		$set( array( 'menus_tile' => 'below' ) );
		$this->assertStringNotContainsString( 'is-shade-', $render(), 'Under the picture: no shade.' );
		// From before: the darkened layout is the name on the picture, darkened, in the middle, in capitals.
		$set( array( 'menus_tile' => 'overlay', 'menus_shade' => '', 'menus_cap_valign' => '', 'menus_name_size' => array( 'd' => '' ) ) );
		$html = $render();
		$this->assertStringContainsString( 'cmm-menutiles--bottom is-shade-flat', $html );
		$this->assertStringContainsString( 'has-tn-cva-center', $html );
		$this->assertStringContainsString( '--cmm-tn-fs-d:17px;', $html );
		// The caption block: its vertical place and its background (under / above the picture).
		$this->settings( array( 'menus_tile' => 'below', 'menus_cap_valign' => 'end', 'menus_cap_bg' => '#f3e3c3', 'menus_cap_bg_hover' => '#eeeeee' ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( 'has-tn-cva-end', $html );
		$this->assertStringContainsString( '--cmm-tn-cpbg:#f3e3c3;', $html );
		$this->assertStringContainsString( '--cmm-tn-cpbgh:#eeeeee;', $html );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'menus_cap_valign' => 'middle' ) )['menus_cap_valign'] );
		$this->assertSame( 'center', CMM_Admin::sanitize_settings( array( 'menus_cap_valign' => 'center' ) )['menus_cap_valign'] );
		// Saving: only what is allowed.
		$out = CMM_Admin::sanitize_settings( array( 'menus_cap_align' => array( 'd' => 'left' ), 'menus_count_font' => 'Arial', 'menus_count_color_hover' => 'red!' ) );
		$this->assertSame( '', $out['menus_cap_align']['d'] );
		$this->assertSame( '', $out['menus_count_font'] );
		$this->assertSame( '', $out['menus_count_color_hover'] );
	}

	public function test_aspect_ratio_of_the_menu_pictures_on_each_screen() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'menus_nav' => 'images', 'menus_tile' => '', 'menus_ratio' => 'auto' ) );
		$this->assertStringContainsString( '--cmm-tile-ratio-d:4 / 3;--cmm-tile-ratio-t:4 / 3;--cmm-tile-ratio-m:4 / 3;', $this->sc( '[cmm_menus]' ), 'Not set: the preset\'s.' );
		// The phone only: the computer and the tablet the layout's (the menu pictures: the name under the picture, 4 / 3).
		$this->settings( array( 'menus_ratio' => 'custom', 'menus_ratio_w' => array( 'd' => '', 't' => '', 'm' => '1' ), 'menus_ratio_h' => array( 'd' => '', 't' => '', 'm' => '1' ) ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '--cmm-tile-ratio-d:4 / 3;--cmm-tile-ratio-t:4 / 3;--cmm-tile-ratio-m:1 / 1;', $html );
		$this->assertStringContainsString( 'has-ratio', $html );
		// From before: a ratio of the list is the computer's, and so on down.
		$this->settings( array( 'menus_ratio' => '16/9' ) );
		$this->assertStringContainsString( '--cmm-tile-ratio-d:16 / 9;--cmm-tile-ratio-t:16 / 9;--cmm-tile-ratio-m:16 / 9;', $this->sc( '[cmm_menus]' ) );
	}

	public function test_menu_buttons_with_a_picture() {
		$lunch = $this->menu( array( 'name' => 'Lunch', 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'menus_nav' => 'chips' ) );

		$all = $this->sc( '[cmm_menu]' );
		// The tabs as they are, with a small picture before the name; its size and shape on each screen first in the style; round, 32 px.
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-nav--menus [^"]*cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:32px;--cmm-chip-r-d:50%;--cmm-chip-img-t:32px;--cmm-chip-r-t:50%;--cmm-chip-img-m:32px;--cmm-chip-r-m:50%;--cmm-tp-o-d:-1;--cmm-tab-/', $all );
		$this->assertStringNotContainsString( 'cmm-menutile', $all );
		// “All”: four small squares; the menu with a picture: it; a menu without one: only its name.
		$this->assertMatchesRegularExpression( '/data-menu-filter="" aria-pressed="true"><span class="cmm-chip__img is-all" aria-hidden="true"><svg/', $all );
		$this->assertMatchesRegularExpression( '/data-menu-filter="' . $lunch . '" aria-pressed="false"><span class="cmm-chip__img" aria-hidden="true"><img [^>]*alt=""[^>]*><\/span><span class="cmm-chip__name">Lunch<\/span><\/button>/', $all );
		$this->assertMatchesRegularExpression( '/data-menu-filter="' . $this->ids['fixed'] . '" aria-pressed="false"><span class="cmm-chip__name">Banquet<\/span><\/button>/', $all );
		// Image → Menu picture: at the right on a phone, padding, its own corners over the shape, a background in each state.
		$this->settings(
			array(
				'menunav_pos'       => array( 'd' => 'left', 't' => '', 'm' => 'right' ),
				'menunav_pad'       => array( 'd' => '3', 't' => '', 'm' => '' ),
				'menunav_radius'    => array( 'd' => '', 't' => '6', 'm' => '' ),
				'menunav_bg'        => '#eeeeee',
				'menunav_bg_active' => '#ffffff',
			)
		);
		$all = $this->sc( '[cmm_menu]' );
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-nav--menus [^"]*cmm-nav--pics-dev has-tpbg" style="[^"]*--cmm-tp-o-d:-1;--cmm-tp-p-d:3px;--cmm-tp-o-m:1;--cmm-chip-r-t:6px;--cmm-chip-r-m:6px;--cmm-tp-bg:#eeeeee;--cmm-tp-abg:#ffffff;/', $all );
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/designs/classic.css' );
		$this->assertStringContainsString( ':is(.cmm-nav--menus, .cmm-nav--catown).cmm-nav--pics-dev .cmm-chip__img { order: var(--cmm-tp-o); box-sizing: content-box; padding: var(--cmm-tp-p); }', $css );
		$this->assertStringContainsString( ':is(.cmm-nav--menus, .cmm-nav--catown).has-tpbg .cmm-chip.is-active .cmm-chip__img { background: var(--cmm-tp-abg, var(--cmm-tp-bg, transparent)); }', $css );
		// Saving: the kind, the place, the numbers, the colours.
		$out = CMM_Admin::sanitize_settings( array( 'tabimg_kind' => 'x', 'menunav_pos' => array( 'd' => 'up', 't' => 'right' ), 'menunav_radius' => array( 'd' => '500' ), 'menunav_pad' => array( 'm' => '7' ), 'menunav_bg_hover' => 'red;}' ) );
		$this->assertSame( array( 'photo', array( 'd' => 'left', 't' => 'right', 'm' => '' ), 100, 7, '' ), array( $out['tabimg_kind'], $out['menunav_pos'], $out['menunav_radius']['d'], $out['menunav_pad']['m'], $out['menunav_bg_hover'] ) );
		$this->assertSame( 'icon', CMM_Admin::sanitize_settings( array( 'tabimg_kind' => 'icon' ) )['tabimg_kind'] );
		$this->settings( array( 'menunav_pos' => array( 'd' => 'left', 't' => '', 'm' => '' ), 'menunav_pad' => array( 'd' => '', 't' => '', 'm' => '' ), 'menunav_radius' => array( 'd' => '', 't' => '', 'm' => '' ), 'menunav_bg' => '', 'menunav_bg_active' => '' ) );

		// Size (20–64) and shape as set, on each screen; empty: as the larger screen. A saved number (before): the computer's.
		$this->settings( array( 'menunav_img' => array( 'd' => 99, 't' => '', 'm' => 24 ), 'menunav_shape' => array( 'd' => 'rounded', 't' => 'round', 'm' => '' ) ) );
		$this->assertStringContainsString( 'style="--cmm-chip-img-d:64px;--cmm-chip-r-d:22%;--cmm-chip-img-t:64px;--cmm-chip-r-t:50%;--cmm-chip-img-m:24px;--cmm-chip-r-m:50%;', $this->sc( '[cmm_menu]' ) );
		$this->settings( array( 'menunav_img' => 40, 'menunav_shape' => 'rounded' ) );
		$this->assertStringContainsString( '--cmm-chip-img-m:40px;--cmm-chip-r-m:22%;', $this->sc( '[cmm_menu]' ) );
		// The shortcodes choose it too; tabs: no pictures.
		$this->settings( array( 'menus_nav' => 'tabs' ) );
		$this->assertStringNotContainsString( 'cmm-chip__img', $this->sc( '[cmm_menu]' ) );
		$this->assertStringContainsString( 'cmm-nav--pics', $this->sc( '[cmm_menu menus="chips"]' ) );
		$this->assertStringContainsString( 'cmm-nav--pics', $this->sc( '[cmm_menus view="chips"]' ) );
		$this->assertStringContainsString( 'cmm-nav--pics', $this->sc( "[cmm_menus menus=\"$lunch,{$this->ids['menu']}\" view=\"chips\"]" ) );

		// Saving: the choice and its two settings cleaned.
		$out = CMM_Admin::sanitize_settings( array( 'menus_nav' => 'chips', 'menunav_img' => array( 'd' => '10', 't' => 'x', 'm' => '50' ), 'menunav_shape' => array( 'd' => 'star', 't' => 'rounded', 'm' => '' ) ) );
		$this->assertSame( array( 'tabs', array( 'd' => 1, 't' => 1, 'm' => 1 ) ), array( $out['menus_nav'], $out['menunav_pics'] ), '“chips” from before: the tabs with the pictures switched on, every screen.' );
		$this->assertSame( array( 'd' => 20, 't' => '', 'm' => 50 ), $out['menunav_img'] );
		$this->assertSame( array( 'd' => 'round', 't' => 'rounded', 'm' => '' ), $out['menunav_shape'] );
		$this->assertSame( array( 'd' => 32, 't' => '', 'm' => '' ), CMM_Admin::sanitize_settings( array() )['menunav_img'] );
		$this->assertSame( 'tabs', CMM_Admin::sanitize_settings( array( 'menus_nav' => 'other' ) )['menus_nav'] );
		$this->assertSame( array( 'd' => 0, 't' => 0, 'm' => 0 ), CMM_Admin::sanitize_settings( array( 'menus_nav' => 'tabs' ) )['menunav_pics'] );
		// On each screen; one number from before: every screen.
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 1 ), CMM_Admin::sanitize_settings( array( 'menunav_pics' => array( 'd' => '1', 't' => '0', 'm' => '1' ) ) )['menunav_pics'] );
		$this->assertSame( array( 'd' => 1, 't' => 1, 'm' => 1 ), CMM_Admin::sanitize_settings( array( 'menunav_pics' => 1 ) )['menunav_pics'] );

		// Now a switch on the tabs: tabs + switched on = the pictures; pictures (images): not these.
		$this->settings( array( 'menus_nav' => 'tabs', 'menunav_pics' => 1 ) );
		$this->assertStringContainsString( 'cmm-nav--pics-dev', $this->sc( '[cmm_menu]' ) );
		$this->assertStringContainsString( 'cmm-nav--pics-dev', $this->sc( '[cmm_menus]' ) );
		$this->assertStringNotContainsString( 'cmm-nav--nopics', $this->sc( '[cmm_menu]' ) );
		// Only on some screens: the pictures, hidden on the others.
		$this->settings( array( 'menunav_pics' => array( 'd' => 1, 't' => 0, 'm' => 0 ) ) );
		$this->assertTrue( cmm_menu_pics( 'tabs' ) );
		$this->assertSame( array( 't', 'm' ), cmm_menu_pics_off( 'tabs' ) );
		$this->assertStringContainsString( 'cmm-nav--pics cmm-nav--pics-dev cmm-nav--nopics-t cmm-nav--nopics-m', $this->sc( '[cmm_menu]' ) );
		$this->assertSame( array(), cmm_menu_pics_off( 'chips' ) );
		$this->settings( array( 'menunav_pics' => array( 'd' => 0, 't' => 0, 'm' => 1 ) ) );
		$this->assertStringContainsString( 'cmm-nav--nopics-d cmm-nav--nopics-t"', $this->sc( '[cmm_menu]' ) );
		$this->settings( array( 'menunav_pics' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-chip__img', $this->sc( '[cmm_menu]' ) );
		$this->assertFalse( cmm_menu_pics( 'images', array( 'menunav_pics' => 1 ) ) );
	}

	public function test_style_of_the_menu_tabs() {
		// Not chosen yet, only a background or a shadow set (sites from before): on, they stay.
		$this->settings( array( 'menus_nav' => 'tabs', 'tabs_box' => '', 'tabs_bg' => '#123456', 'tabs_bg_active' => '#654321' ) );
		$this->assertTrue( cmm_tabs_box_on( cmm_settings() ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-bg:#123456;', $html );
		$this->assertStringContainsString( '--cmm-tab-abg:#654321;', $html );
		$this->assertTrue( cmm_tabs_box_on( array( 'tabs_box' => '', 'tabs_shadow' => 1 ) + cmm_default_settings() ) );
		$this->assertFalse( cmm_tabs_box_on( array( 'tabs_box' => '' ) + cmm_default_settings() ) );
		// With a shadow: the shadow on the tabs.
		$this->settings( array( 'tabs_box' => 1, 'tabs_shadow' => 1, 'tabs_shadow_color' => '#00ff00' ) );
		$this->assertMatchesRegularExpression( '/--cmm-tab-sh:[^;]*#00ff00/', $this->sc( '[cmm_menu]' ) );
		// No switch any more: one saved off before is not taken – what is set is used.
		$this->settings( array( 'tabs_box' => 0 ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-bg:#123456;', $html );
		$this->assertMatchesRegularExpression( '/--cmm-tab-sh:[^;]*#00ff00/', $html );
		// Nothing of its own: the look's background and no shadow.
		$this->settings( array( 'tabs_bg' => '', 'tabs_bg_active' => '', 'tabs_shadow' => 0 ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-abg:var(--cmm-accent);', $html );
		$this->assertStringContainsString( '--cmm-tab-sh:none;', $html );
		// The category tabs' own look: no switch either – on when set.
		$c = cmm_chips_view( array_merge( cmm_settings(), array( 'chips_box' => '', 'chips_bg' => '#abcdef' ) ) );
		$this->assertTrue( cmm_tabs_box_on( $c ) );
		$this->assertSame( '#abcdef', cmm_tab_colors( $c )['normal']['bg'] );
		// Their switch saved off before: what was set there was not shown, so it is not taken now either.
		$old = cmm_chips_box_migrate( array( 'chips_box' => 0, 'chips_bg' => '#abcdef', 'chips_padding' => array(), 'chips_style' => 'outline', 'chips_font' => 'main' ) );
		$this->assertSame( array( 'chips_box' => '', 'chips_style' => 'outline', 'chips_font' => 'main' ), $old );
		$this->assertSame( array( 'chips_box' => '', 'chips_bg' => '#abcdef' ), cmm_chips_box_migrate( array( 'chips_box' => 1, 'chips_bg' => '#abcdef' ) ) );
	}

	public function test_own_box_of_the_tabs_when_set() {
		$pad = array( 'd' => array( 20, 30, 20, 30 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		// Not chosen yet (sites from before): on, as a number is set.
		$this->settings( array( 'menus_nav' => 'tabs', 'tabs_style' => 'pill', 'tabs_padding' => $pad, 'tabs_radius_unit' => array( '%', '%', '%', '%' ), 'tabs_border_style' => 'dashed', 'tabs_bcolor' => '#ff0000' ) );
		$this->assertTrue( cmm_box_on( cmm_settings() ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-p-d:20px 30px 20px 30px;', $html );
		$this->assertStringContainsString( '--cmm-tab-bs:dashed;', $html );
		$this->assertStringContainsString( '--cmm-tab-bc:#ff0000;', $html );
		// No switch any more: one saved off before is not taken.
		$this->settings( array( 'tabs_box' => 0 ) );
		$this->assertStringContainsString( '--cmm-tab-p-d:20px 30px 20px 30px;', $this->sc( '[cmm_menu]' ) );
		// Nothing of its own: the look's numbers in px.
		$none = array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		$this->settings( array( 'tabs_padding' => $none, 'tabs_border_style' => '', 'tabs_bcolor' => '' ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-p-d:6px 16px 6px 16px;', $html );
		$this->assertStringContainsString( '--cmm-tab-r-d:100px 100px 100px 100px;', $html );
		$this->assertStringNotContainsString( '--cmm-tab-bs:', $html );
		$this->assertStringNotContainsString( '#ff0000', $html, "The border colour: the look's too." );
		// Nothing set and not chosen: off.
		$this->assertFalse( cmm_box_on( array( 'tabs_box' => '' ) + cmm_default_settings() ) );
		// Saving: the menu and category tabs, the filter buttons: no switch.
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'tabs_box' => '1' ) )['tabs_box'] );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'chips_box' => '1' ) )['chips_box'] );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'filt_box' => '1' ) )['filt_box'] );
	}

	public function test_font_of_the_tabs_from_the_plugins_fonts() {
		$this->settings( array( 'menus_nav' => 'tabs', 'tabs_font' => '' ) );
		$this->assertStringNotContainsString( '--cmm-tab-ff:', $this->sc( '[cmm_menu]' ), 'Empty: as now.' );
		$this->settings( array( 'tabs_font' => 'heading' ) );
		$this->assertStringContainsString( '--cmm-tab-ff:var(--cmm-heading-font, inherit);', $this->sc( '[cmm_menu]' ) );
		$this->settings( array( 'tabs_font' => 'main' ) );
		$this->assertStringContainsString( '--cmm-tab-ff:var(--cmm-font, inherit);', $this->sc( '[cmm_menu]' ) );
		// Saving: only the two fonts of the plugin; the category / filter buttons their own.
		$out = CMM_Admin::sanitize_settings( array( 'tabs_font' => 'Arial', 'chips_font' => 'heading' ) );
		$this->assertSame( '', $out['tabs_font'] );
		$this->assertSame( 'heading', $out['chips_font'] );
		$this->assertSame( '', $out['filt_font'] );
	}
}
