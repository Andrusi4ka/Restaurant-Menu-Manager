<?php
/**
 * Parts of the menu on the website: one thing of a dish or a menu, buttons, filters, search, styles, print (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendPartsTest extends RMM_Frontend_TestCase {

	public function test_one_thing_of_a_dish() {
		$cod = $this->ids['cod'];
		$sc  = function ( $show, $more = '' ) use ( $cod ) {
			return $this->sc( '[cmm_dish_info id="' . $cod . '"' . ( $show ? ' show="' . $show . '"' : '' ) . $more . ']' );
		};
		// Each part as on the card, in the first menu with the dish (Dinner).
		$this->assertMatchesRegularExpression( '/cmm-part--dish-info-image[^>]*>\s*<div class="cmm-dishinfo__img"><img [^>]*alt="Cod &amp; chips"/', $sc( '' ) );
		$this->assertStringContainsString( '<h3 class="cmm-dish__name">Cod &amp; chips</h3>', $sc( 'name' ) );
		$this->assertStringContainsString( '<div class="cmm-dish__desc"><p>Fresh cod</p>', $sc( 'description' ) );
		$this->assertMatchesRegularExpression( '/<span class="cmm-dish__price">189\W{1,6}kr[^<]*<\/span>/u', $sc( 'price' ) );
		$this->assertStringNotContainsString( 'Children', $sc( 'price' ) );
		$this->assertMatchesRegularExpression( '/<button type="button" class="cmm-btn cmm-btn--primary cmm-add" data-menu="' . $this->ids['menu'] . '" data-id="' . $cod . '"/', $sc( 'add' ) );
		$this->assertStringContainsString( '<span>Ingredients:</span> Cod, potatoes', $sc( 'ingredients' ) );
		$this->assertStringContainsString( 'Fish', $sc( 'allergens' ) );
		$this->assertStringContainsString( '<div class="cmm-dish__diets"><span class="cmm-diet cmm-diet--lactosefree">', $sc( 'diets' ) );
		$this->assertStringNotContainsString( 'cmm-badge', $sc( 'diets' ) . $this->sc( "[cmm_menu id=\"{$this->ids['menu']}\"]" ) );
		// In a complex menu: no price of its own and no “Add”.
		$this->assertSame( '', $sc( 'price', ' menu="' . $this->ids['fixed'] . '"' ) );
		$this->assertSame( '', $sc( 'add', ' menu="' . $this->ids['fixed'] . '"' ) );
		// Nothing to show: nothing (no photo, no description); no dish: nothing for visitors.
		$soup = $this->ids['soup'];
		$this->assertSame( '', $this->sc( '[cmm_dish_info id="' . $soup . '"]' ) );
		$this->assertSame( '', $this->sc( '[cmm_dish_info id="' . $soup . '" show="description"]' ) );
		$this->assertSame( '', $this->sc( '[cmm_dish_info]' ) );
		$this->assertArrayHasKey( 'cmm_dish_info', cmm_shortcodes() );
	}

	public function test_the_block_round_the_menu_tabs() {
		$b    = $this->menu( array( 'name' => 'Lunch' ) );
		$code = '[cmm_menus menus="' . $this->ids['menu'] . ',' . $b . '" view="tabs"]';
		$this->assertStringNotContainsString( 'has-tabsbox', $this->sc( $code ), 'Nothing set: as before.' );
		$box = array( 'd' => array( '10', '20', '10', '20' ), 't' => array( '', '', '', '' ), 'm' => array( '4', '4', '4', '4' ) );
		$this->settings( array( 'tabsbox_padding' => $box ) );
		$html = $this->sc( $code );
		$this->assertStringContainsString( 'has-tabsbox', $html );
		$this->assertStringNotContainsString( 'has-tabsbox-bg', $html );
		$this->assertStringContainsString( '--cmm-tb-p-d:10px 20px 10px 20px;--cmm-tb-p-t:10px 20px 10px 20px;--cmm-tb-p-m:4px 4px 4px 4px;', $html );
		$this->settings( array( 'tabsbox_bg' => '#faf6ef', 'tabsbox_shadow' => 1 ) );
		$html = $this->sc( $code );
		$this->assertStringContainsString( 'has-tabsbox-bg', $html );
		$this->assertStringContainsString( '--cmm-tb-bg:#faf6ef;', $html );
		$this->assertStringContainsString( '--cmm-tb-sh:0px 8px 20px 0px rgba(0,0,0,0.15);', $html );
		// Segmented: its own place, unless a side margin is set; Underlined: its line stays.
		$this->settings( array( 'tabs_style' => 'segmented' ) );
		$this->assertStringContainsString( 'cmm-tabsbox--auto', $this->sc( $code ) );
		$this->settings( array( 'tabsbox_margin' => $box ) );
		$this->assertStringNotContainsString( 'cmm-tabsbox--auto', $this->sc( $code ) );
		$this->settings( array( 'tabs_style' => 'underline' ) );
		$this->assertStringContainsString( '--cmm-tb-sh:inset 0 -1px 0 var(--cmm-line), 0px 8px', $this->sc( $code ) );
		// Only the menu tabs: not the category buttons.
		$this->assertStringNotContainsString( 'has-tabsbox', $this->sc( '[cmm_categories menu="' . $this->ids['menu'] . '"]' ) );
	}

	public function test_the_block_of_the_menu_tabs_at_the_top() {
		$b    = $this->menu( array( 'name' => 'Lunch' ) );
		$code = '[cmm_menus menus="' . $this->ids['menu'] . ',' . $b . '" view="tabs"]';
		$this->settings( array( 'tabsbox_bg' => '#faf6ef', 'tabsbox_shadow' => 1 ) );
		$this->assertStringNotContainsString( 'has-tabsfix', $this->sc( $code ), 'Nothing of its own: as normal.' );
		$this->settings( array( 'tabsfix_padding' => array( 'd' => array( '5', '5', '5', '5' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ), 'tabsbox_shadow_mode_fixed' => 'none' ) );
		$html = $this->sc( $code );
		$this->assertStringContainsString( 'has-tabsfix has-tabsfix-bg', $html );
		$this->assertStringContainsString( '--cmm-tf-p-d:5px 5px 5px 5px;', $html );
		$this->assertStringContainsString( '--cmm-tf-bg:#faf6ef;', $html, 'The background of normal.' );
		$this->assertStringNotContainsString( '--cmm-tf-sh:', $html );
		$this->assertStringContainsString( '--cmm-tb-sh:0px 8px', $html );
		// Only at the top: in its place as before.
		$this->settings( array( 'tabsbox_bg' => '', 'tabsbox_shadow' => 0, 'tabsfix_bg' => '#ffffff' ) );
		$html = $this->sc( $code );
		$this->assertStringNotContainsString( 'has-tabsbox', $html );
		$this->assertStringContainsString( '--cmm-tf-bg:#ffffff;', $html );
	}

	public function test_the_names_the_page_stops_at() {
		$m = $this->ids['menu'];
		$this->assertStringContainsString( ' cmm-of-menu-' . $m, $this->sc( "[cmm_menu_info menu=\"$m\" show=\"name\"]" ) );
		$this->assertStringNotContainsString( 'cmm-of-menu-', $this->sc( "[cmm_menu_info menu=\"$m\"]" ), 'Only the name.' );
		$c = $this->category( array( 'name' => 'Cakes' ) );
		$this->assertStringContainsString( ' cmm-of-cat-' . $c, $this->sc( "[cmm_category id=\"$c\" show=\"name\"]" ) );
	}

	public function test_the_menu_choice_with_ids_stays_at_the_top() {
		$a    = $this->ids['menu'];
		$b    = $this->menu( array( 'name' => 'Lunch' ) );
		$code = "[cmm_menus menus=\"$a,$b\" view=\"tabs\"]";
		$this->settings( array( 'menunav_sticky' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-part--sticky', $this->sc( $code ) );
		$this->settings( array( 'menunav_sticky' => 1, 'menunav_offset' => array( 'd' => '60', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( 'cmm-part--sticky has-menutop', $this->sc( $code ) );
		$this->assertStringContainsString( 'cmm-part--sticktiles has-menutop', $this->sc( str_replace( 'tabs', 'images', $code ) ) );
	}

	public function test_notes_about_shortcodes_that_do_not_fit_together() {
		$a     = $this->ids['menu'];
		$b     = $this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cod'] => null ) );
		$hints = function ( $page ) {
			$this->set_static( 'CMM_Frontend', 'hint_choices', array() );
			$this->set_static( 'CMM_Frontend', 'hint_blocks', array() );
			$this->sc( $page );
			return $this->call( 'CMM_Frontend', 'page_hints' );
		};
		$this->settings( array( 'menunav_mode' => 'filter' ) );
		// Fit together: nothing to say.
		$this->assertSame( array(), $hints( '[cmm_menus][cmm_dishes]' ) );
		$this->assertSame( array(), $hints( '[cmm_dishes][cmm_menus]' ) );
		$this->assertSame( array(), $hints( "[cmm_menus menus=\"$a,$b\"][cmm_dishes menu=\"$a\"][cmm_dishes menu=\"$b\"]" ) );
		$this->assertSame( array(), $hints( "[cmm_dishes menu=\"$a\"]" ) );
		// Only the buttons; filter with separate blocks; a button without its dishes.
		$this->assertStringContainsString( '[cmm_dishes] on the same page', $hints( '[cmm_menus]' )[0] );
		$this->assertStringContainsString( "[cmm_menus menus=\"$a\"]", $hints( "[cmm_menus][cmm_dishes menu=\"$a\"]" )[0] );
		$one = $hints( "[cmm_menus menus=\"$a,$b\"][cmm_dishes menu=\"$a\"]" );
		$this->assertCount( 1, $one );
		$this->assertStringContainsString( "Lunch ($b)", $one[0] );
		// A menu that is not there: the menus with their ids for an administrator, nothing for visitors.
		$this->assertStringContainsString( "Lunch ($b)", $this->sc_admin( '[cmm_dishes menu="999999"]' ) );
		$this->assertSame( '', $this->sc( '[cmm_dishes menu="999999"]' ) );
	}

	public function test_one_thing_of_a_menu() {
		$m = $this->ids['menu'];
		// The picture (as the default), the name, the description – each on its own.
		$this->assertMatchesRegularExpression( '/cmm-part--menu-info-image[^>]*>\s*<div class="cmm-menu__img"><img [^>]*alt="Dinner"/', $this->sc( "[cmm_menu_info menu=\"$m\"]" ) );
		$this->assertStringContainsString( '<h2 class="cmm-title">Dinner</h2>', $this->sc( "[cmm_menu_info menu=\"$m\" show=\"name\"]" ) );
		$this->assertStringContainsString( '<div class="cmm-intro"><p>Evening</p>', $this->sc( "[cmm_menu_info menu=\"$m\" show=\"description\"]" ) );
		// Nothing to show: nothing; no menu: nothing for visitors (a note for an administrator).
		$fixed = $this->menu( array( 'name' => 'Plain' ) );
		$this->assertSame( '', $this->sc( "[cmm_menu_info menu=\"$fixed\"]" ) );
		$this->assertSame( '', $this->sc( "[cmm_menu_info menu=\"$fixed\" show=\"description\"]" ) );
		$this->assertSame( '', $this->sc( '[cmm_menu_info]' ), 'Visitors: nothing.' );
		$this->assertArrayHasKey( 'cmm_menu_info', cmm_shortcodes() );
	}

	public function test_buttons_from_their_settings() {
		// None set: no variables (the design's look as before).
		$this->assertStringNotContainsString( '--cmm-b1-', CMM_Frontend::style_vars() );
		$this->assertStringNotContainsString( '--cmm-b2-', CMM_Frontend::style_vars() );
		$this->settings(
			array(
				'btn1_bg'        => '#ff0000',
				'btn1_bg_hover'  => '#aa0000',
				'btn1_size'      => array( 'd' => '18', 't' => '', 'm' => '14' ),
				'btn1_transform' => array( 'd' => 'uppercase', 't' => '', 'm' => '' ),
				'btn2_radius'    => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( 4, 4, 4, 4 ) ),
				'btn2_shadow'    => 1,
				'btn1_font'      => 'heading',
				'btn2_letter'    => array( 'd' => '0.5', 't' => '', 'm' => '' ),
			)
		);
		// The frame as set (no choice Default / Custom any more), the rest as set.
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-b2-ls-d:0.5px;', $vars );
		foreach ( array( '--cmm-b1-bg:#ff0000;', '--cmm-b1-bg-h:#aa0000;', '--cmm-b1-filter:none;', '--cmm-b1-fs-d:18px;', '--cmm-b1-fs-t:18px;', '--cmm-b1-fs-m:14px;', '--cmm-b1-tt-m:uppercase;', '--cmm-b2-r-m:4px 4px 4px 4px;', '--cmm-b2-sh:0px 4px 12px 0px rgba(0,0,0,0.15);', '--cmm-b1-ff:var(--cmm-heading-font, inherit);', '--cmm-b2-ls-d:0.5px;' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertStringContainsString( '--cmm-b2-r-d:10px 10px 10px 10px;', $vars, 'Only the phone: the larger screens as the design (the corners of Colours and shape).' );
		$this->assertStringNotContainsString( '--cmm-b2-p-', $vars, 'The padding not set: as the design.' );
		$this->assertStringNotContainsString( '--cmm-b1-ls', $vars );
		$this->assertStringNotContainsString( '--cmm-b2-filter', $vars );
		$this->assertStringNotContainsString( '--cmm-b1i-', $vars, 'No icon: none.' );
		// Image: an icon by the text of the main buttons, in each state its colour (empty: the text's), on each screen.
		$this->settings( CMM_Admin::sanitize_settings( array_merge( cmm_settings(), array( 'btn1_icon' => 's:utensils', 'btn1_icon_on' => array( 'd' => '1', 't' => '', 'm' => '0' ), 'btn1_icon_pos' => array( 'd' => 'right', 't' => '', 'm' => '' ), 'btn1_icon_size' => array( 'd' => '20', 't' => '', 'm' => '' ), 'btn1_icon_color_hover' => '#00ff00', 'btn1_icon_bg' => '#111111' ) ) ) );
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-b1i-dsp-d:block;', '--cmm-b1i-dsp-t:block;', '--cmm-b1i-dsp-m:none;', '--cmm-b1i-o-d:2;', '--cmm-b1i-s-d:20px;', '--cmm-b1i-bg:#111111;' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertMatchesRegularExpression( '/--cmm-b1i-u:url\("data:image\/svg\+xml,%3Csvg[^"]*fill%3D%22%23ffffff%22/', $vars, 'Normal: the colour of the text (the main button: white).' );
		$this->assertMatchesRegularExpression( '/--cmm-b1i-uh:url\("data:image\/svg\+xml,[^"]*fill%3D%22%2300ff00%22/', $vars );
		$this->assertStringNotContainsString( '--cmm-b2i-', $vars );
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm .cmm-btn--primary:not(.cmm-add--plus)::before { content: ""; display: var(--cmm-b1i-dsp);', $css );
		$this->assertStringContainsString( '.cmm .cmm-btn:not(.cmm-btn--primary):not(.cmm-btn--ghost)::before { content: ""; display: var(--cmm-b2i-dsp);', $css );
		// Kind → Own picture: the picture (its own colours) whole in the box, the same in every state.
		$pic = $this->ids['img'];
		$this->settings( CMM_Admin::sanitize_settings( array_merge( cmm_settings(), array( 'btn1_icon_kind' => 'image', 'btn1_icon_img' => $pic ) ) ) );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-b1i-u:url("' . wp_get_attachment_image_url( $pic, 'thumbnail' ) . '");', $vars );
		$this->assertStringContainsString( '--cmm-b1i-bs:contain;', $vars );
		$this->assertStringNotContainsString( 'data:image/svg', $vars );
		$this->assertStringContainsString( '--cmm-b1i-bg:#111111;', $vars, 'Its background stays.' );
		// Not a picture: no own picture kept; no picture chosen: nothing drawn.
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array( 'btn1_icon_img' => 999999 ) )['btn1_icon_img'] );
		$this->settings( array( 'btn1_icon_img' => 0 ) );
		$this->assertStringNotContainsString( '--cmm-b1i-u', CMM_Frontend::style_vars() );
		$this->assertStringContainsString( 'var(--cmm-b1i-bs, var(--cmm-b1i-s) var(--cmm-b1i-s))', $css );
	}

	public function test_list_in_two_columns_by_default() {
		// Default: two on a computer and a tablet, one on a phone; a larger screen's set one goes down.
		$this->assertSame( array( 'd' => 2, 't' => 2, 'm' => 1 ), cmm_list_cols( cmm_default_settings() ) );
		$this->assertSame( array( 'd' => 3, 't' => 3, 'm' => 3 ), cmm_list_cols( array( 'list_cols' => array( 'd' => '3', 't' => '', 'm' => '' ) ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 2, 'm' => 2 ), cmm_list_cols( array( 'list_cols' => array( 'd' => '1', 't' => '2', 'm' => '' ) ) ) );
		$m    = $this->ids['menu'];
		$this->settings( array( 'default_layout' => 'list', 'list_cols' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'has-l-cols', $html );
		foreach ( array( '--cmm-l-cols-d:repeat(2, minmax(0, 1fr));', '--cmm-l-cols-t:repeat(2, minmax(0, 1fr));', '--cmm-l-cols-m:repeat(1, minmax(0, 1fr));' ) as $v ) {
			$this->assertStringContainsString( $v, $html, $v );
		}
	}

	public function test_buttons_frame_from_before() {
		// Saved before 2026-12-13: one border, one corner, the padding above / below and at the sides: the box of four.
		update_option(
			'cmm_settings',
			array(
				'btn1_pad_y'  => array( 'd' => '10', 't' => '', 'm' => '6' ),
				'btn1_pad_x'  => array( 'd' => '20', 't' => '', 'm' => '' ),
				'btn2_pad_y'  => array( 'd' => '12', 't' => '', 'm' => '' ),
				'btn2_pad_x'  => array( 'd' => '12', 't' => '', 'm' => '' ),
				'btn2_border' => array( 'd' => '2', 't' => '', 'm' => '' ),
				'btn2_radius' => array( 'd' => '', 't' => '', 'm' => '4' ),
			)
		);
		$s    = cmm_settings();
		$none = array( '', '', '', '' );
		$this->assertSame( array( 'd' => array( '10', '20', '10', '20' ), 't' => $none, 'm' => array( '6', '', '6', '' ) ), $s['btn1_padding'] );
		$this->assertSame( array( 0, 1 ), array( $s['btn1_padding_link'], $s['btn2_padding_link'] ) );
		$this->assertSame( array( 'd' => array_fill( 0, 4, '2' ), 't' => $none, 'm' => $none ), $s['btn2_border'] );
		$this->assertSame( array_fill( 0, 4, '4' ), $s['btn2_radius']['m'] );
		$this->assertArrayNotHasKey( 'btn1_pad_y', $s );
		$this->assertSame( array( 'custom', 'custom' ), array( $s['btn1_frame'], $s['btn2_frame'] ), 'A frame set before the choice: Custom (the look as it was).' );
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-b1-p-d:10px 20px 10px 20px;', '--cmm-b1-p-t:10px 20px 10px 20px;', '--cmm-b1-p-m:6px 20px 6px 20px;', '--cmm-b2-bw-d:2px 2px 2px 2px;', '--cmm-b2-r-m:4px 4px 4px 4px;' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertStringNotContainsString( '--cmm-b1-bw', $vars );
		// The design: the four of each screen; the old variables gone; − 1 + takes the four too.
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( 'padding: var(--cmm-b2-p, 8px 18px);', $css );
		$this->assertStringContainsString( 'padding: var(--cmm-b1-p, 8px 18px); font-family: var(--cmm-b1-ff, inherit); letter-spacing: var(--cmm-b1-ls, inherit);', $css );
		$this->assertStringNotContainsString( '--cmm-b1-py', $css );
		$this->assertStringNotContainsString( 'border: var(--cmm-b2-bw', $css, 'Four widths: not in the shorthand.' );
		$this->assertSame( 3, substr_count( $css, 'border-width: var(--cmm-b2-bw, 1px); border-style: solid;' ) );
	}

	public function test_line_added_and_close_vars() {
		$m    = $this->ids['menu'];
		$vars = CMM_Frontend::style_vars();
		$this->assertStringNotContainsString( '--cmm-line:', $vars, 'None set: the design’s.' );
		$this->assertStringNotContainsString( '--cmm-add-ok:', $vars );
		$this->settings( array( 'line_color' => '#123456', 'add_added_color' => '#00aa00', 'dish_click' => 'modal', 'dm_close_size' => '44', 'dm_close_bg' => '#000000', 'dm_close_color' => '#ffffff' ) );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-line:#123456;', $vars );
		$this->assertStringContainsString( '--cmm-add-ok:#00aa00;', $vars );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		foreach ( array( '--cmm-dm-cs:44px;', '--cmm-dm-cbg:#000000;', '--cmm-dm-cc:#ffffff;', 'has-dm-cbg' ) as $v ) {
			$this->assertStringContainsString( $v, $html, $v );
		}
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( 'width: var(--cmm-dm-cs, 38px); height: var(--cmm-dm-cs, 38px);', $css );
		$this->assertSame( 2, substr_count( $css, 'background: var(--cmm-dm-cbg, rgba(255, 255, 255, .92)); color: var(--cmm-dm-cc, #222);' ), 'The colours: “×” and ‹ ›.' );
		$this->assertStringContainsString( 'color: var(--cmm-add-ok, var(--cmm-accent))', $css );
	}

	public function test_category_parts_on_each_screen() {
		$m = $this->ids['menu'];
		// By default: as before (the name alone – no “#” link by it any more, no own widths or places).
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertStringContainsString( '<h3 class="cmm-cat__title">Mains</h3>', $html );
		$this->assertStringNotContainsString( 'cmm-anchor', $html );
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-ci-w-', '--cmm-ct-', '--cmm-cd-' ) as $v ) {
			$this->assertStringNotContainsString( $v, $vars, $v );
		}
		// The name: off on a phone (screen readers keep it), own colour; off everywhere: only for screen readers.
		$this->settings( array( 'cattitle_show' => array( 'd' => '1', 't' => '', 'm' => '0' ), 'cattitle_color' => '#ff0000' ) );
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertStringContainsString( '<h3 class="cmm-cat__title has-color cmm-sr-m">Mains</h3>', $html );
		$this->assertStringContainsString( '<h4 class="cmm-subcat__title cmm-sr-m">Fish</h4>', $html );
		$this->assertStringContainsString( '--cmm-ct-c:#ff0000;', CMM_Frontend::style_vars() );
		$this->settings( array( 'cattitle_show' => array( 'd' => '0', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( 'cmm-cat__title has-color cmm-sr"', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// The picture: 50% centred on a computer, the tablet as it, the whole column right on a phone.
		$this->settings( array( 'catimg_width' => array( 'd' => '50', 't' => '', 'm' => '' ), 'catimg_width_unit' => '%', 'catimg_align' => array( 'd' => 'center', 't' => '', 'm' => 'right' ) ) );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-w-d:50%;', $vars );
		$this->assertStringContainsString( '--cmm-ci-w-m:50%;', $vars, 'An empty phone: as the larger screen.' );
		$this->assertMatchesRegularExpression( '/--cmm-ci-m-d:\S+ auto \S+ auto;/', $vars );
		$this->assertMatchesRegularExpression( '/--cmm-ci-m-m:(\S+) (\S+) (\S+) auto;/', $vars );
		$this->assertDoesNotMatchRegularExpression( '/--cmm-ci-m-m:\S+ auto /', $vars );
		// The name's place and space; the description's width, place, text and colour.
		$this->settings( array( 'cattitle_align' => array( 'd' => 'center' ), 'cattitle_space' => array( 'd' => '20', 't' => '', 'm' => '8' ), 'catdesc_width' => array( 'd' => '600' ), 'catdesc_align' => array( 'd' => 'right' ), 'catdesc_text' => array( 'd' => 'center' ), 'catdesc_color' => '#00ff00', 'catdesc_space' => array( 'd' => '', 't' => '30', 'm' => '' ) ) );
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-ct-ta-d:center;', '--cmm-ct-ta-m:center;', '--cmm-ct-mb-d:20px;', '--cmm-ct-mb-t:20px;', '--cmm-ct-mb-m:8px;', '--cmm-cd-w-d:600px;', '--cmm-cd-ml-d:auto;', '--cmm-cd-mr-d:0px;', '--cmm-cd-ta-d:center;', '--cmm-cd-c:#00ff00;', '--cmm-cd-mb-t:30px;', '--cmm-cd-mb-m:30px;' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertStringNotContainsString( '--cmm-cd-mb-d', $vars, 'An empty computer: as the design.' );
		// The description: cat_desc="no" / "yes" on a page.
		$this->settings( array( 'catdesc_show' => array( 'd' => '0', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( 'cmm-cat__desc', $this->sc( "[cmm_dishes menu=\"$m\" cat_desc=\"yes\"]" ) );
		$this->settings( array( 'catdesc_show' => array( 'd' => '1', 't' => '', 'm' => '' ) ) );
		$this->assertStringNotContainsString( 'cmm-cat__desc', $this->sc( "[cmm_dishes menu=\"$m\" cat_desc=\"no\"]" ) );
		// The buttons: always, a switch saved from before (off) changes nothing; on a page nav="no" leaves them out.
		$this->settings( array( 'cat_view' => 'buttons', 'cat_nav_show' => array( 'd' => '0', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( '<nav class="cmm-nav', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertStringNotContainsString( 'cmm-hide-', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->assertStringNotContainsString( '<nav class="cmm-nav', $this->sc( "[cmm_menu id=\"$m\" nav=\"no\"]" ) );
	}

	public function test_categories_look_as_the_menus_by_default() {
		$m = $this->ids['menu'];
		// Repeat the menus' design (the standard): the menus' tabs, their classes and variables.
		$this->assertSame( 'menus', cmm_default_settings()['cat_view'] );
		$this->settings( array( 'menus_nav' => 'tabs', 'tabs_style' => 'underline', 'chips_style' => 'buttons' ) );
		// The menu tabs' preset (underline).
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--underline[^"]*" style="--cmm-tab-/', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		// The menus as pictures: the categories too, with the menu pictures' look.
		$this->settings( array( 'menus_nav' => 'images', 'menus_tile' => 'above', 'cats_tile' => 'below' ) );
		$this->assertSame( 'images', cmm_cat_view() );
		$this->assertStringContainsString( 'cmm-menutiles--below', $this->sc( "[cmm_categories menu=\"$m\"]" ), 'The menu pictures: one preset, the name under the picture.' );
		// Tabs or pictures: their own look, whatever the menus are.
		$this->settings( array( 'cat_view' => 'images', 'menus_nav' => 'tabs' ) );
		$this->assertStringContainsString( 'cmm-menutiles--below', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'buttons', 'menus_nav' => 'images' ) );
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--buttons[^"]*" style="--cmm-tab-/', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->assertSame( array( 'menus', 'buttons', 'images' ), array( CMM_Admin::sanitize_settings( array() )['cat_view'], CMM_Admin::sanitize_settings( array( 'cat_view' => 'buttons' ) )['cat_view'], CMM_Admin::sanitize_settings( array( 'cat_view' => 'images' ) )['cat_view'] ) );
	}

	public function test_filter_buttons_own_look() {
		$row = function () {
			preg_match( '/<div class="cmm-filters[^"]*"[^>]*>/', $this->sc( '[cmm_filters]' ), $m );
			return $m[0];
		};
		// Their own look always: pills by default, whatever the menu tabs or category buttons have.
		$this->settings( array( 'tabs_style' => 'underline', 'cat_view' => 'buttons', 'chips_style' => 'buttons', 'chips_bg' => '#112233' ) );
		$this->assertStringContainsString( 'cmm-tabs cmm-tabs--pill', $row() );
		$this->assertStringNotContainsString( '#112233', $row() );
		$this->settings( array( 'filt_style' => 'underline', 'filt_bg' => '#445566' ) );
		$this->assertStringContainsString( 'cmm-tabs cmm-tabs--underline', $row() );
		$this->assertStringContainsString( '#445566', $row() );
		// Saved “As the category buttons” from before: they look as then (the category buttons' own look copied), not saved again yet.
		update_option( 'cmm_settings', array_merge( get_option( 'cmm_settings' ), array( 'filt_mode' => 'cats' ) ) );
		$this->assertStringContainsString( 'cmm-tabs cmm-tabs--buttons', $row() );
		$this->assertStringContainsString( '#112233', $row() );
		$this->assertArrayNotHasKey( 'filt_mode', cmm_settings() );
		// The categories as pictures then: the menu tabs' look.
		update_option( 'cmm_settings', array_merge( get_option( 'cmm_settings' ), array( 'filt_mode' => 'cats', 'cat_view' => 'images' ) ) );
		$this->assertStringContainsString( 'cmm-tabs cmm-tabs--underline', $row() );
		update_option( 'cmm_settings', array_merge( get_option( 'cmm_settings' ), array( 'cat_view' => 'buttons' ) ) );
		// The category buttons keep theirs.
		$this->assertStringContainsString( 'cmm-tabs--buttons', $this->sc( '[cmm_categories menu="' . $this->ids['menu'] . '"]' ) );
	}

	public function test_categories_as_pictures() {
		$m     = $this->ids['menu'];
		$child = $this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m, 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'cat_view' => 'menus', 'menus_nav' => 'images' ) );

		$part  = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$tiles = $this->category_tiles( $part );
		// “All” first and lit; “Mains” with its picture; the menu inside with its own, last.
		$this->assertSame( array( 'All', false, true ), $tiles[''] );
		$this->assertSame( array( 'Mains', true, false ), $tiles[ (string) $this->ids['top'] ] );
		$this->assertSame( array( 'Breakfast package', true, false ), end( $tiles ) );
		$this->assertSame( 'menu-' . $child, key( $tiles ) );
		$this->assertStringContainsString( 'data-href="#meny-' . $child . '"', $part );
		// The row: as the menu pictures by default, a grid on every screen.
		$this->assertMatchesRegularExpression( '/class="cmm-nav cmm-nav--cats cmm-cattiles cmm-menutiles cmm-menutiles--grid-d cmm-menutiles--grid-t cmm-menutiles--grid-m cmm-menutiles--below[^"]*"/', $part );
		// As the menu pictures: their one row too.
		$this->settings( array( 'menus_row' => array( 'd' => 'grid', 't' => '', 'm' => 'row' ) ) );
		$this->assertStringContainsString( 'cmm-menutiles--grid-d cmm-menutiles--grid-t cmm-menutiles--row-m', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->assertStringContainsString( 'aria-label="Categories"', $part );
		$this->assertStringNotContainsString( 'cmm-tabs', $part );
		// A category without a picture: its first letter (the dishes without a category: “Other …”).
		$this->assertMatchesRegularExpression( '/cmm-menutile__img is-empty" aria-hidden="true"><span class="cmm-menutile__letter">\w</', $part );

		// Their own settings: the layout, columns, one row on the phone, the number of dishes.
		$this->settings( array( 'cat_view' => 'images', 'cats_tile' => 'pill', 'cats_cols' => array( 'd' => 2, 't' => 2, 'm' => 1 ), 'cats_row' => array( 'd' => 'row', 't' => 'grid', 'm' => '' ), 'cats_tile_count' => 1 ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-menutiles cmm-menutiles--row-d cmm-menutiles--grid-t cmm-menutiles--grid-m cmm-menutiles--bottom is-shade-flat', $part ); // The white pill from before.
		$this->assertStringContainsString( '--cmm-cols-d:2;', $part );
		$this->assertStringContainsString( '--cmm-cols-m:1;', $part );
		$this->assertMatchesRegularExpression( '/cmm-menutile__name">Mains<\/span><span class="cmm-menutile__count">2 dishes</', $part );
		// The menu pictures keep theirs.
		$this->settings( array( 'menus_nav' => 'images', 'menus_row' => array( 'd' => 'grid', 't' => 'row', 'm' => '' ) ) );
		$all = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( 'class="cmm-nav cmm-nav--menus cmm-menutiles cmm-menutiles--grid-d cmm-menutiles--row-t cmm-menutiles--row-m cmm-menutiles--below has-ratio', $all, 'One row from the tablet down.' );
		$this->assertMatchesRegularExpression( '/<button type="button" class="cmm-chip cmm-menutile is-active" data-menu-filter="" aria-pressed="true">/', $all );

		// Staying at the top: not the pictures themselves (front.js shows a small copy), the tools of the whole menu neither.
		$this->settings( array( 'cat_sticky' => 1 ) );
		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-part--categories cmm-design-classic cmm-part--sticktiles"', $part );
		$this->assertStringNotContainsString( 'cmm-part--sticky', $part );
		$this->assertStringContainsString( '<div class="cmm-tools cmm-tools--tiles">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'buttons' ) );
		$this->assertStringContainsString( 'cmm-part--sticky"', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->assertStringContainsString( '<div class="cmm-tools">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// Off: the whole menu's tools scroll with the page too (buttons or pictures), [cmm_categories] as well.
		$this->settings( array( 'cat_sticky' => 0 ) );
		$this->assertStringContainsString( '<div class="cmm-tools cmm-tools--static">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertStringNotContainsString( 'cmm-part--sticky', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->settings( array( 'cat_view' => 'images' ) );
		$this->assertStringContainsString( '<div class="cmm-tools cmm-tools--static">', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertStringNotContainsString( 'cmm-part--sticktiles', $this->sc( "[cmm_categories menu=\"$m\"]" ) );
		$this->settings( array( 'cat_sticky' => 1 ) );

		// As anchors: no “All”, the first lit, the mode on the row; the whole menu too.
		$this->settings( array( 'cat_mode' => 'anchor' ) );
		foreach ( array( "[cmm_categories menu=\"$m\"]", "[cmm_menu id=\"$m\"]" ) as $code ) {
			$html  = $this->sc( $code );
			$tiles = $this->category_tiles( $html );
			$this->assertArrayNotHasKey( '', $tiles, $code );
			$this->assertTrue( reset( $tiles )[2], $code );
			$this->assertSame( 1, count( array_filter( array_column( $tiles, 2 ) ) ), $code );
			$this->assertMatchesRegularExpression( '/class="cmm-nav cmm-nav--cats[^"]*" data-mode="anchor" aria-label="Categories"/', $html, $code );
		}
	}

	public function test_the_picture_above_a_category_when_it_is_on_its_button() {
		$m = $this->ids['menu'];
		// Pictures on the category buttons: the photo above “Mains” still, as its switch says.
		$this->settings( array( 'cat_view' => 'images' ) );
		$this->assertStringContainsString( 'class="cmm-cat__img"', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// “Not while the category buttons are pictures” from before: the photo off while they are, the key gone.
		$this->assertSame( array( 'd' => '0', 't' => '', 'm' => '' ), cmm_catimg_migrate( array( 'cat_view' => 'images', 'cats_hide_img' => 1 ) )['catimg_show'] );
		$this->assertSame( array( 'd' => '0', 't' => '', 'm' => '' ), cmm_catimg_migrate( array( 'menus_nav' => 'images', 'cats_hide_img' => 1 ) )['catimg_show'] );
		foreach ( array( array( 'cat_view' => 'buttons', 'cats_hide_img' => 1 ), array( 'cat_view' => 'images', 'cats_hide_img' => 0 ), array( 'cats_hide_img' => 1 ) ) as $old ) {
			$new = cmm_catimg_migrate( $old );
			$this->assertArrayNotHasKey( 'catimg_show', $new );
			$this->assertArrayNotHasKey( 'cats_hide_img', $new );
		}
	}

	public function test_hidden_and_draft_menus() {
		$draft = $this->menu( array( 'name' => 'Secret', 'status' => 'draft' ) );
		$this->assertSame( '', $this->sc( "[cmm_menu id=\"$draft\"]" ) );
		$this->assertStringContainsString( 'Secret', $this->sc_admin( "[cmm_menu id=\"$draft\"]" ), 'Staff see a preview.' );
		$empty = $this->menu( array( 'name' => 'Empty' ) );
		$this->assertStringContainsString( 'no dishes yet', $this->sc( "[cmm_menu id=\"$empty\"]" ) );
	}

	public function test_filters_and_search_follow_the_settings() {
		$m = $this->ids['menu'];
		$this->settings( array( 'allergen_view' => 'chips', 'icon_show' => 'icon', 'cat_view' => 'buttons', 'chips_style' => 'buttons', 'search_place' => 'filters', 'search_button' => 1, 'search_btn_view' => 'both', 'search_btn_place' => 'outside', 'search_bg' => '#ffffff', 'search_border' => array( 'd' => array( 2, 2, 2, 2 ) ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-chip--allergen', $html );
		// As a list: a button in the row and its list closed under it (no <details>: the button does not move).
		$this->settings( array( 'allergen_view' => 'list' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '<details class="cmm-allergen-filter', $html );
		$this->assertMatchesRegularExpression( '#<div class="cmm-allergen-filter"><button type="button" class="cmm-allergen-filter__toggle" aria-expanded="false" aria-controls="(cmm-allergens-\d+)">Allergy filter</button><div class="cmm-allergen-filter__panel" id="\1" hidden><p>Hide dishes that contain:</p><div class="cmm-allergen-filter__list">#', $html, 'What ticking does, above the list.' );
		$this->settings( array( 'search_place' => 'top', 'search_btn_place' => 'inside', 'search_btn_view' => 'text', 'search_clear' => 0, 'search_count' => 0 ) );
		$this->assertNotSame( '', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'feat_diets' => 0, 'feat_allergens' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-allergen-filter', $html, 'Allergens turned off: no allergy filter.' );
		$this->assertStringNotContainsString( 'data-diet=', $html );
		// Margin, border, padding & radius: its switch; not chosen, on when set; off, the field as now (the numbers kept).
		$pad = array( 'd' => array( 30, 30, 30, 30 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		$this->settings( array( 'search_box' => '', 'search_padding' => $pad, 'search_border_style' => 'dashed', 'search_bcolor' => '#ff0000' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-sf-p-d:30px 30px 30px 30px;', $html );
		$this->assertStringContainsString( '--cmm-sf-bs:dashed;', $html );
		$this->settings( array( 'search_box' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-sf-p-d:12px 16px 12px 16px;', $html );
		$this->assertStringNotContainsString( '--cmm-sf-bs:', $html );
		$this->assertStringNotContainsString( '#ff0000', $html, 'Off: the border colour as now too.' );
		$this->assertSame( array( '', '' ), array( CMM_Admin::sanitize_settings( array() )['search_box'], CMM_Admin::sanitize_settings( array( 'search_box' => '1' ) )['search_box'] ), 'No switch any more.' );
		$this->assertSame( '', cmm_settings()['search_box'], 'Saved off before: not kept, nor what was set then.' );
		$this->assertSame( 'top', cmm_default_settings()['search_place'], 'The standard: above the choice of menu.' );
		// The shadow (in the Style of the search): on by default (a light one, focus as normal); off, none; focus its own.
		$this->settings( array( 'search_box' => 1, 'search_shadow' => 1, 'search_shadow_mode_focus' => '' ) );
		$this->assertStringContainsString( '--cmm-sf-sh:0px 2px 5px 0px rgba(0,0,0,0.1);--cmm-sf-shf:0px 2px 5px 0px rgba(0,0,0,0.1);', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'search_shadow' => 0, 'search_shadow_mode_focus' => 'own', 'search_shadow_y_focus' => '6' ) );
		$this->assertStringContainsString( '--cmm-sf-sh:none;--cmm-sf-shf:0px 6px 5px 0px rgba(0,0,0,0.1);', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( 1, cmm_default_settings()['search_shadow'] );
		// A switch saved off before: the shadow as now too (the standard one), what was set then not taken; an own shadow: on.
		$this->settings( array( 'search_box' => 0 ) );
		$this->assertStringContainsString( '--cmm-sf-sh:0px 2px 5px 0px rgba(0,0,0,0.1);--cmm-sf-shf:0px 2px 5px 0px rgba(0,0,0,0.1);', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( 1, cmm_settings()['search_shadow'] );
		update_option( 'cmm_settings', array( 'search_box' => '', 'search_shadow_blur' => 30 ) );
		$this->assertTrue( cmm_search_box_on( cmm_settings() ) );
		$this->assertFalse( cmm_search_box_on( cmm_default_settings() ), 'The standard shadow alone: off.' );
		// Its background is in it too: not chosen yet, a background alone: on; off: white as now (kept).
		update_option( 'cmm_settings', array( 'search_box' => '', 'search_bg' => '#fafafa' ) );
		$this->assertStringContainsString( '--cmm-sf-bg:#fafafa;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'search_box' => 0, 'search_bg_focus' => '#eeeeee' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-sf-bg:', $html );
		$this->assertStringNotContainsString( '--cmm-sf-fbg:', $html );
		$this->assertSame( '', cmm_settings()['search_bg'] );
		$this->settings( array( 'search_box' => '', 'search_shadow_blur' => 5, 'search_bg' => '', 'search_bg_focus' => '' ) );
		$this->settings( array( 'search_shadow' => 1, 'search_shadow_mode_focus' => '' ) );
		// The search button on each screen: off on one, a class there; off on all, no button; one number from before: all.
		$this->settings( array( 'search_button' => array( 'd' => 1, 't' => 0, 'm' => 1 ), 'search_btn_place' => 'inside' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-search--btn-inside no-btn-t', $html );
		$this->assertStringContainsString( 'cmm-search__btn', $html );
		// Its colours: the main button's (Basics → Buttons), as “Add”; none of its own (a value saved before: not used).
		$this->settings( array( 'search_btn_bg' => '#ff0000', 'btn1_bg' => '#123456' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-sb-', $html );
		$this->assertStringNotContainsString( '#ff0000', $html );
		$this->assertStringContainsString( '--cmm-b1-bg:#123456', CMM_Frontend::style_vars() );
		$css = file_get_contents( dirname( __DIR__ ) . '/assets/designs/classic.css' );
		$this->assertStringContainsString( 'background: var(--cmm-b1-bg, var(--cmm-accent)); color: var(--cmm-b1-c, #fff); font: inherit; font-size: .95em; font-weight: var(--cmm-b1-fw, 600);', $css );
		$this->assertStringNotContainsString( '--cmm-sb-', $css );
		$this->settings( array( 'btn1_bg' => '' ) );
		$this->settings( array( 'search_button' => array( 'd' => 0, 't' => 0, 'm' => 0 ) ) );
		$this->assertStringNotContainsString( 'cmm-search__btn', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( 'd' => true, 't' => true, 'm' => true ), cmm_search_btn_devs( array( 'search_button' => 1 ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 1, 'm' => 0 ), CMM_Admin::sanitize_settings( array( 'search_button' => array( 'd' => '1', 't' => '', 'm' => '0' ) ) )['search_button'], 'An empty tablet: as the computer.' );
		// The size of the text on each screen: an empty tablet takes the computer's; all empty, nothing.
		$this->settings( array( 'search_font_size' => array( 'd' => '18', 't' => '', 'm' => '16' ) ) );
		$this->assertStringContainsString( '--cmm-sf-fs-d:18px;--cmm-sf-fs-t:18px;--cmm-sf-fs-m:16px;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'search_font_size' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		$this->assertStringNotContainsString( '--cmm-sf-fs-', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// Its font and weight: none set, none given; set, as the other texts.
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-sf-ff', $html );
		$this->assertStringNotContainsString( '--cmm-sf-fw-', $html );
		$this->settings( array( 'search_font' => 'heading', 'search_font_weight' => array( 'd' => '600', 't' => '', 'm' => '400' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-sf-ff:var(--cmm-heading-font, inherit);', $html );
		$this->assertStringContainsString( '--cmm-sf-fw-d:600;--cmm-sf-fw-t:600;--cmm-sf-fw-m:400;', $html );
		$this->assertSame( array( 'd' => 40, 't' => '', 'm' => 10 ), CMM_Admin::sanitize_settings( array( 'search_font_size' => array( 'd' => '99', 't' => 'x', 'm' => '2' ) ) )['search_font_size'] );
		$this->settings( array( 'search_show' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-search__input', $this->sc( "[cmm_menu id=\"$m\" filters=\"no\" nav=\"no\" title=\"no\"]" ) );
	}

	public function test_menu_without_ordering() {
		$m = $this->ids['menu'];
		CMM_DB::save_menu( array_merge( CMM_DB::menu( $m ), array( 'ordering' => 0 ) ), $m );
		$this->assertStringNotContainsString( 'data-add', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertStringNotContainsString( 'data-add', $this->sc( '[cmm_menu id="' . $this->ids['fixed'] . '" order="no"]' ) );
	}

	public function test_style_variables_and_assets() {
		$this->settings( array( 'font_family' => 'g:Roboto', 'google_fonts' => array( 'Roboto' => array( 's', '400' ) ), 'type_name_size' => array( 'd' => '22' ) ) );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-accent:#b5651d', $vars );
		$this->assertStringContainsString( 'Roboto', $vars );
		CMM_Frontend::register_assets();
		$this->assertTrue( wp_style_is( 'cmm-front', 'registered' ) );
		$this->assertTrue( wp_script_is( 'cmm-front', 'registered' ) );
		$this->sc( '[cmm_menu id="' . $this->ids['menu'] . '"]' );
		$this->assertTrue( wp_script_is( 'cmm-front', 'enqueued' ) );
	}

	public function test_the_stylesheet_comes_after_the_theme() {
		// After a theme's (WoodMart: 10000–10001), so a theme's rule for every button does not win.
		$this->assertGreaterThan( 10001, has_action( 'wp_enqueue_scripts', array( 'CMM_Frontend', 'register_assets' ) ) );
		// The menu's buttons start from nothing a theme gave them; the menu's own rules come after.
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$at  = strpos( $css, ':where(.cmm, .cmm-drawer, .cmm-cartpane) :is(button, [type="button"], [type="submit"])' );
		$this->assertNotFalse( $at );
		$this->assertLessThan( strpos( $css, '.cmm-dmodal__close {' ), $at );
		$this->assertLessThan( strpos( $css, '.cmm-btn {' ), $at );
	}

	public function test_sections_and_anchors() {
		$menu     = CMM_DB::menu( $this->ids['menu'] );
		$sections = CMM_Frontend::sections( $menu, CMM_Quote::catalogue( $menu ) );
		$this->assertNotEmpty( $sections );
		$this->assertSame( 'meny-5-mains', CMM_Frontend::cat_anchor( 5, CMM_DB::category( $this->ids['top'] ) ) );
		$this->assertSame( 'meny-5-kategori-9', CMM_Frontend::cat_anchor( 5, array( 'slug' => '', 'id' => 9 ) ) );
		$flat = CMM_Frontend::flat_section( $sections );
		$this->assertIsArray( $flat );
	}

	public function test_print_view() {
		$menu = CMM_DB::menu( $this->ids['menu'] );
		ob_start();
		$this->call( 'CMM_Frontend', 'print_view', array( $menu ) );
		$html = ob_get_clean();
		$this->assertStringContainsString( '<!doctype html>', $html );
		$this->assertStringContainsString( 'Dinner', $html );
		$this->assertStringContainsString( 'window.print', $html );
		$fixed = CMM_DB::menu( $this->ids['fixed'] );
		ob_start();
		$this->call( 'CMM_Frontend', 'print_view', array( $fixed ) );
		$this->assertStringContainsString( 'Banquet', ob_get_clean() );
	}

	public function test_preview_and_print_of_a_menu_that_is_not_there() {
		$_GET['cmm_print'] = '999999';
		$this->expectException( WPDieException::class );
		CMM_Frontend::special_views();
	}
}
