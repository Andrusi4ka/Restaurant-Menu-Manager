<?php
/**
 * The look of the menu on the website: the sheet parts, a category's block, fonts, prices, the cart's look (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendLooksTest extends RMM_Frontend_TestCase {

	public function test_sheet_parts_from_the_mockup() {
		$m = $this->ids['menu'];
		// By default none of them.
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-cat__orn', $html );
		$this->assertStringNotContainsString( 'cmm--add-link', $html );
		$this->assertStringNotContainsString( 'cmm--divider', $html );
		$this->assertStringNotContainsString( '--cmm-cb-ol', CMM_Frontend::style_vars() );
		$this->settings(
			array(
				'cattitle_ornament'      => 'number',
				'cattitle_ornament_text' => 'Nr.',
				'catimg_lift'            => array( 'd' => '180', 't' => '', 'm' => '90' ),
				'catbox_inner'           => '12',
				'catbox_inner_color'     => '#e5ddd0',
				'list_cols'              => array( 'd' => '2', 't' => '', 'm' => '1' ),
				'list_divider'           => 1,
				'add_view'               => 'link',
				'add_text'               => 'Bestill',
				'type_cat_style'         => array( 'd' => 'italic', 't' => '', 'm' => '' ),
			)
		);
		// The number of the category in the whole menu (Mains: the first), only over the top categories.
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertStringContainsString( '<div class="cmm-cat__orn" aria-hidden="true"><span class="cmm-cat__orn-in"><i></i><b>Nr. 01</b><i></i></span></div><h3 class="cmm-cat__title', $html );
		$this->assertStringContainsString( '<b>Nr. 02</b>', $html );
		$this->assertSame( 2, substr_count( $html, 'cmm-cat__orn"' ) );
		// One category on its own: still its number in the menu.
		$this->assertStringContainsString( '<b>Nr. 01</b>', $this->sc( "[cmm_dishes menu=\"$m\" category=\"{$this->ids['top']}\"]" ) );
		// Its switch: off, none (the kind kept); on, as chosen.
		$this->settings( array( 'cattitle_orn_on' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-cat__orn', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->settings( array( 'cattitle_orn_on' => 1 ) );
		$this->assertStringContainsString( '<b>Nr. 01</b>', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// Its numbers: none set, none (the standard in the design); set, on each screen (an empty one: as the larger screen).
		$this->assertStringNotContainsString( '--cmm-co-len-', CMM_Frontend::style_vars() );
		$this->settings(
			array(
				'cattitle_orn_len'     => array( 'd' => '220', 't' => '', 'm' => '60' ),
				'cattitle_orn_thick'   => array( 'd' => '3', 't' => '', 'm' => '' ),
				'cattitle_orn_opacity' => array( 'd' => '80', 't' => '', 'm' => '' ),
				'cattitle_orn_style'   => 'double',
			)
		);
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-co-len-d:220px;', '--cmm-co-len-t:220px;', '--cmm-co-len-m:60px;', '--cmm-co-thick-m:3px;', '--cmm-co-opacity-d:0.8;', '--cmm-co-ls:double;' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertStringNotContainsString( '--cmm-co-size-', $vars );
		// Its own picture between the lines; none chosen: no ornament.
		$this->settings( array( 'cattitle_ornament' => 'image', 'cattitle_orn_img' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-cat__orn', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$img = self::factory()->attachment->create_object( array( 'file' => 'flourish.png', 'post_mime_type' => 'image/png' ) );
		$this->settings( array( 'cattitle_orn_img' => $img ) );
		$this->assertMatchesRegularExpression( '#<span class="cmm-cat__orn-in"><img class="cmm-cat__orn-img" src="[^"]*flourish\.png" alt="" loading="lazy"></span>#', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// Under the name.
		$this->settings( array( 'cattitle_ornament' => 'diamond', 'cattitle_orn_pos' => 'below' ) );
		$this->assertMatchesRegularExpression( '#<h3 class="cmm-cat__title">Mains</h3><div class="cmm-cat__orn" aria-hidden="true">#', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->settings( array( 'cattitle_orn_pos' => '' ) );
		// Just a line: one, nothing in it.
		$this->settings( array( 'cattitle_ornament' => 'line' ) );
		$this->assertStringContainsString( '<div class="cmm-cat__orn cmm-cat__orn--line" aria-hidden="true"><span class="cmm-cat__orn-in"></span></div>', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// Its place: as the name (none of its own), else its own on each screen.
		$this->assertStringNotContainsString( '--cmm-co-ta-', CMM_Frontend::style_vars() );
		$this->settings( array( 'cattitle_orn_align' => array( 'd' => 'left', 't' => '', 'm' => 'center' ) ) );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-co-ta-d:left;--cmm-co-ta-t:left;--cmm-co-ta-m:center;', $vars );
		$this->settings( array( 'cattitle_ornament' => 'number', 'cattitle_orn_img' => 0, 'cattitle_orn_align' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		// The picture over the block's edge; the inner line.
		$vars = CMM_Frontend::style_vars();
		$this->assertMatchesRegularExpression( '/--cmm-ci-mt-d:calc\(\S+ - 180px\);/', $vars );
		$this->assertMatchesRegularExpression( '/--cmm-ci-mt-m:calc\(\S+ - 90px\);/', $vars );
		$this->assertStringContainsString( '--cmm-cb-ol:1px solid #e5ddd0;--cmm-cb-oo:-12px;', $vars );
		// Its switch: off, none (the distance kept); on without a distance: 8px; from before it (no switch): on while a distance is set.
		$this->assertSame( array( 12, 0, 8, 0, 5 ), array( cmm_catbox_inner( array( 'catbox_inner' => '12', 'catbox_inner_on' => '' ) ), cmm_catbox_inner( array( 'catbox_inner' => '12', 'catbox_inner_on' => 0 ) ), cmm_catbox_inner( array( 'catbox_inner' => '', 'catbox_inner_on' => 1 ) ), cmm_catbox_inner( array( 'catbox_inner' => '' ) ), cmm_catbox_inner( array( 'fxcatbox_inner' => '5' ), 'fx' ) ) );
		$this->settings( array( 'catbox_inner_on' => 0 ) );
		$this->assertStringNotContainsString( '--cmm-cb-ol', CMM_Frontend::style_vars() );
		$this->settings( array( 'catbox_inner_on' => 1 ) );
		// The border's style.
		$this->settings( array( 'catbox_bs' => 'dashed' ) );
		$this->assertStringContainsString( '--cmm-cb-bs:dashed;', CMM_Frontend::style_vars() );
		$this->settings( array( 'catbox_bs' => '' ) );
		// The divider with the columns on each screen; “Add” as a link with its own text.
		$this->assertMatchesRegularExpression( '/class="cmm [^"]*cmm--add-link[^"]*cmm--divider cmm--lc-d2 cmm--lc-t2 cmm--lc-m1/', $html );
		$this->assertStringContainsString( '>Bestill</button>', $html );
		$this->assertStringContainsString( '>Bestill</button>', $this->sc( '[cmm_dish_info id="' . $this->ids['cod'] . '" show="add"]' ) );
		// The category pictures: their own, not the dishes' photos; images="no" on a page: none.
		$this->settings( array( 'show_images' => 0 ) );
		$this->assertStringContainsString( 'class="cmm-cat__img', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		$this->assertStringNotContainsString( 'class="cmm-cat__img', $this->sc( "[cmm_dishes menu=\"$m\" images=\"no\"]" ) );
		// The dots between the name and the price: nothing set, none of their variables; set: theirs.
		$this->assertStringNotContainsString( '--cmm-ld-', $html );
		$this->settings( array( 'list_style' => 'menu', 'list_leader_color' => '#c8b8a2', 'list_leader_width' => '1', 'list_leader_style' => 'dashed' ) );
		$this->assertStringContainsString( '--cmm-ld-c:#c8b8a2;--cmm-ld-w:1px;--cmm-ld-s:dashed;', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// Italic for the name of a category.
		$this->assertStringContainsString( 'font-style:italic', cmm_type_css() );
	}

	public function test_block_of_a_category() {
		// Nothing set: no variables (the design's block, 36px under it).
		$this->assertStringNotContainsString( '--cmm-cb-', CMM_Frontend::style_vars() );
		// Padding and corners, the phone its own margin; background, border colour, shadow.
		$this->settings(
			array(
				'catbox_padding' => array( 'd' => array( 20, 20, 20, 20 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
				'catbox_radius'  => array( 'd' => array( 16, 16, 16, 16 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
				'catbox_margin'  => array( 'd' => array( '', '', '', '' ), 't' => array( '', '', '', '' ), 'm' => array( 0, 0, 12, 0 ) ),
				'catbox_bg'      => '#fafafa',
				'catbox_shadow'  => 1,
			)
		);
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-cb-p-d:20px 20px 20px 20px;', '--cmm-cb-p-m:20px 20px 20px 20px;', '--cmm-cb-r-d:16px 16px 16px 16px;', '--cmm-cb-m-d:0px 0px 36px 0px;', '--cmm-cb-m-m:0px 0px 12px 0px;', '--cmm-cb-bg:#fafafa;', '--cmm-cb-sh:0px 8px 20px 0px rgba(0,0,0,0.15);' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
	}

	public function test_headings_font_as_on_the_website() {
		// The headings font “as on the website”: the texts set to it take the theme's headings font (found by a script).
		$this->settings( array( 'heading_font' => '', 'type_price_font' => 'heading', 'type_desc_font' => 'main' ) );
		$css = cmm_type_css();
		$this->assertStringContainsString( '.cmm-th .cmm,.cmm-th .cmm-dmodal,.cmm-th .cmm-drawer{--cmm-heading-font:var(--cmm-theme-heading)}', $css );
		$this->assertStringContainsString( '.cmm-th .cmm .cmm-dish__price,.cmm-th .cmm-dmodal .cmm-dish__price,.cmm-th .cmm .cmm-fixed-price{font-family:var(--cmm-theme-heading)}', $css );
		$this->assertStringNotContainsString( '.cmm-th .cmm .cmm-dish__desc', $css );
		$this->assertStringContainsString( "classList.add('cmm-th')", cmm_theme_heading_js() );
		// A headings font of its own: no script, the font itself.
		$this->settings( array( 'heading_font' => 'g:Playfair Display', 'type_price_font' => 'heading' ) );
		$this->assertSame( '', cmm_theme_heading_js() );
		$this->assertStringNotContainsString( 'cmm-theme-heading', cmm_type_css() );
	}

	public function test_place_of_the_dots_between_name_and_price() {
		$m = $this->ids['menu'];
		// At the bottom (as before): no class of its place.
		$this->settings( array( 'list_style' => 'menu' ) );
		$html = $this->sc( "[cmm_dishes menu=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm--ld-middle', $html );
		$this->assertStringNotContainsString( 'cmm--ld-top', $html );
		// Their switch not chosen yet: on every screen in the look Restaurant menu only (as before).
		$this->assertStringContainsString( 'cmm--ld-on-d cmm--ld-on-t cmm--ld-on-m', $html );
		$this->settings( array( 'list_style' => 'cards' ) );
		$this->assertStringNotContainsString( 'cmm--ld-on-', $this->sc( "[cmm_dishes menu=\"$m\" layout=\"list\"]" ) );
		// Chosen: in any look of the list, on the screens chosen (an empty one: the larger screen's).
		$this->settings( array( 'list_style' => 'cards', 'list_leader' => array( 'd' => 1, 't' => '', 'm' => 0 ) ) );
		$html = $this->sc( "[cmm_dishes menu=\"$m\" layout=\"list\"]" );
		$this->assertStringContainsString( 'cmm--ld-on-d cmm--ld-on-t', $html );
		$this->assertStringNotContainsString( 'cmm--ld-on-m', $html );
		$this->settings( array( 'list_style' => 'menu', 'list_leader' => array( 'd' => 0, 't' => 0, 'm' => 0 ) ) );
		$this->assertStringNotContainsString( 'cmm--ld-on-', $this->sc( "[cmm_dishes menu=\"$m\"]" ), 'Restaurant menu without them.' );
		$this->assertStringNotContainsString( 'cmm--ld-on-', $this->sc( "[cmm_dishes menu=\"$m\" layout=\"grid\"]" ), 'Not in a grid.' );
		$s = CMM_Admin::sanitize_settings( array( 'list_leader' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['list_leader'] );
		foreach ( array( 'middle', 'top' ) as $pos ) {
			$this->settings( array( 'list_style' => 'menu', 'list_leader_pos' => $pos ) );
			$this->assertStringContainsString( 'cmm--ld-' . $pos, $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		}
	}

	public function test_one_column_or_auto_on_a_smaller_screen() {
		$m = $this->ids['menu'];
		// The list: two columns on a computer, one on a tablet (not “as the computer”).
		$this->settings( array( 'list_cols' => array( 'd' => '2', 't' => '1', 'm' => '' ) ) );
		$this->assertStringContainsString( '--cmm-l-cols-d:repeat(2, minmax(0, 1fr));--cmm-l-cols-t:repeat(1, minmax(0, 1fr));--cmm-l-cols-m:repeat(1, minmax(0, 1fr));', $this->sc( "[cmm_dishes menu=\"$m\"]" ) );
		// The grid: three columns on a computer, auto on a tablet.
		$this->settings( array( 'grid_cols' => array( 'd' => '3', 't' => 'auto', 'm' => '' ) ) );
		$this->assertStringContainsString( '--cmm-g-cols-d:repeat(3, minmax(0, 1fr));--cmm-g-cols-t:repeat(auto-fill, minmax(250px, 1fr));--cmm-g-cols-m:repeat(auto-fill, minmax(250px, 1fr));', $this->sc( "[cmm_dishes menu=\"$m\" layout=\"grid\"]" ) );
	}

	public function test_font_and_colour_of_the_prices() {
		// Nothing set: no colour of their own.
		$this->assertStringNotContainsString( 'cmm-fixed-price strong', cmm_type_css() );
		// The headings font reaches a menu's fixed price too; the colour: dishes, window, fixed price.
		$this->settings( array( 'heading_font' => 'g:Playfair Display', 'type_price_font' => 'heading', 'type_price_color' => '#b5651d' ) );
		$css = cmm_type_css();
		$this->assertMatchesRegularExpression( '/\.cmm \.cmm-fixed-price\{font-family:/', $css );
		$this->assertStringContainsString( '.cmm .cmm-dish__price,.cmm-dmodal .cmm-dish__price,.cmm .cmm-fixed-price strong,', $css );
		$this->assertStringContainsString( '{color:#b5651d}', $css );
	}

	public function test_look_of_the_cart() {
		// Nothing set: no variables, no classes (the design's cart).
		$this->assertStringNotContainsString( '--cmm-cv-', CMM_Frontend::style_vars() );
		$this->assertStringNotContainsString( 'has-cv-', $this->sc( '[cmm_cart]' ) );
		$this->settings(
			array(
				'cartv_side'        => 'left',
				'cartv_width'       => array( 'd' => '520', 't' => '', 'm' => '320' ),
				'cartv_bg'          => '#fffaf2',
				'cartv_title_color' => '#8a5a2b',
				'cartv_title_align' => 'center',
				'cartv_img_size'    => '80',
				'cartv_line_style'  => 'dotted',
				'cartv_total_line'  => 'none',
				'cartv_padding'     => array( 'd' => array( 24, 24, 24, 24 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
				'cartv_shadow'      => 1,
			)
		);
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-cv-w-d:520px;', '--cmm-cv-w-t:520px;', '--cmm-cv-w-m:320px;', '--cmm-cv-from:-100%;', '--cmm-cv-bg:#fffaf2;', '--cmm-cv-tc:#8a5a2b;', '--cmm-cv-is-d:80px;', '--cmm-cv-is-m:80px;', '--cmm-cv-ls:dotted;', '--cmm-cv-p-d:24px 24px 24px 24px;', '--cmm-cv-sh:0px 12px 40px 0px rgba(0,0,0,0.25);' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertStringNotContainsString( '--cmm-cv-r-', $vars );
		$cart = $this->sc( '[cmm_cart]' );
		foreach ( array( 'cmm-cart--left', 'has-cv-tc', 'cmm-cart--title-center', 'has-cv-is', 'has-cv-tl', 'has-cv-p' ) as $c ) {
			$this->assertStringContainsString( $c, $cart, $c );
		}
	}

	public function test_label_on_the_pictures() {
		$m = $this->ids['menu'];
		// The category pictures: nothing set, the preset's label (the name and the number centred), as the menu pictures'.
		$this->settings( array( 'cat_view' => 'images' ) );
		$nav = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-tn-na-d:center;', $nav );
		$this->assertStringNotContainsString( 'has-tn-fs', $nav );
		// Their own label: font on each screen, the number of dishes; no letter-spacing (as the menu pictures').
		$this->settings(
			array(
				'cat_view'             => 'images',
				'cats_name_font'       => 'heading',
				'cats_name_size'       => array( 'd' => '24', 't' => '', 'm' => '16' ),
				'cats_name_transform'  => array( 'd' => 'none', 't' => '', 'm' => '' ),
				'cats_name_letter'     => array( 'd' => '1.5', 't' => '', 'm' => '' ),
				'cats_count_color'     => '#00ff00',
				'menus_name_size'      => array( 'd' => '40', 't' => '', 'm' => '' ),
			)
		);
		$nav = $this->sc( "[cmm_categories menu=\"$m\"]" );
		foreach ( array( '--cmm-tn-fs-d:24px;--cmm-tn-fs-t:24px;--cmm-tn-fs-m:16px;', '--cmm-tn-tt-d:none;', '--cmm-tn-ff:var(--cmm-heading-font, inherit);', '--cmm-tn-cc:#00ff00;' ) as $v ) {
			$this->assertStringContainsString( $v, $nav, $v );
		}
		foreach ( array( 'has-tn-fs', 'has-tn-tt', 'has-tn-ff', 'has-tn-cc', 'has-tn-na' ) as $cls ) {
			$this->assertMatchesRegularExpression( '/class="[^"]*cmm-menutiles[^"]* ' . $cls . '[ "]/', $nav, $cls );
		}
		$this->assertStringNotContainsString( '--cmm-tn-ls-', $nav );
		$this->assertStringNotContainsString( '40px', $nav, 'Not the menu pictures\' own.' );
		$this->assertStringNotContainsString( 'has-tn-fw', $nav );
	}

	public function test_category_pictures_take_the_font_of_the_category_name() {
		$m = $this->ids['menu'];
		// The name of a category in the headings font, italic: the category pictures' label too.
		$this->settings( array( 'cat_view' => 'images', 'type_cat_font' => 'heading', 'type_cat_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ), 'menus_nav' => 'images' ) );
		$nav = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-tn-ff:var(--cmm-heading-font, inherit);', $nav );
		$this->assertStringContainsString( '--cmm-tn-fst-d:italic;', $nav );
		$this->assertMatchesRegularExpression( '/class="[^"]*cmm-menutiles[^"]* has-tn-fst[ "]/', $nav );
		$this->assertMatchesRegularExpression( '/class="[^"]*cmm-menutiles[^"]* has-tn-ff[ "]/', $nav );
		// Their own font wins; the menu pictures stay as they are.
		$this->settings( array( 'cats_name_font' => 'main', 'cats_name_style' => array( 'd' => 'normal', 't' => '', 'm' => '' ) ) );
		$nav = $this->sc( "[cmm_categories menu=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-tn-ff:var(--cmm-font, inherit);', $nav );
		$this->assertStringContainsString( '--cmm-tn-fst-d:normal;', $nav );
		$this->assertStringNotContainsString( '--cmm-tn-ff', $this->sc( '[cmm_menus]' ) );
	}

	public function test_size_of_the_diet_and_allergen_icons_on_each_screen() {
		$m = $this->ids['menu'];
		// The standard: 18 px on every screen.
		$this->assertStringContainsString( '--cmm-ico-d:18px;--cmm-ico-t:18px;--cmm-ico-m:18px;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// Each screen its own; an empty tablet: as the computer; at most 48 px.
		$this->settings( array( 'icon_size' => array( 'd' => '24', 't' => '', 'm' => '99' ) ) );
		$this->assertStringContainsString( '--cmm-ico-d:24px;--cmm-ico-t:24px;--cmm-ico-m:48px;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		// One number from before: the computer's, the others as it.
		$this->settings( array( 'icon_size' => 20 ) );
		$this->assertStringContainsString( '--cmm-ico-d:20px;--cmm-ico-t:20px;--cmm-ico-m:20px;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( 'd' => '20', 't' => '', 'm' => '' ), CMM_Admin::sanitize_settings( array( 'icon_size' => '20' ) )['icon_size'] );
		$this->assertSame( array( 'd' => '18', 't' => '10', 'm' => '' ), CMM_Admin::sanitize_settings( array( 'icon_size' => array( 'd' => 'x', 't' => '2', 'm' => '' ) ) )['icon_size'] );
	}
}
