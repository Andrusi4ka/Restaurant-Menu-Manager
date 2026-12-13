<?php
/**
 * The menu on the website: a whole menu, its layouts, a complex menu, its parts, all menus (CMM_Frontend).
 *
 * @package CateringMenuManager
 */

class FrontendMenuTest extends RMM_Frontend_TestCase {

	public function test_whole_menu() {
		$html = $this->sc( '[cmm_menu id="' . $this->ids['menu'] . '" print="yes"]' );
		$this->assertStringContainsString( 'cmm-design-classic', $html );
		$this->assertStringContainsString( 'Dinner', $html );
		$this->assertStringContainsString( 'Evening', $html );
		$this->assertStringContainsString( 'Cod &amp; chips', $html );
		$this->assertStringNotContainsString( '<b>&</b>', $html, 'Dish names are escaped.' );
		$this->assertStringContainsString( 'Fresh cod', $html );
		$this->assertStringContainsString( 'Price on request', $html );
		$this->assertStringContainsString( 'application/ld+json', $html );
		$this->assertStringContainsString( 'cmm_print=', $html );
		$this->assertStringContainsString( 'cmm-search', $html );
		$this->assertTrue( CMM_Frontend::rendered() );
	}

	public function test_long_categories_show_their_first_dishes() {
		$id = $this->ids['menu'];
		$this->assertStringNotContainsString( 'data-more=', $this->sc( '[cmm_menu id="' . $id . '"]' ), 'Off by default: every dish shows.' );

		$this->settings( array( 'more_on' => 1, 'more_count' => array( 'd' => '8', 't' => '', 'm' => '4' ) ) );
		$html = $this->sc( '[cmm_menu id="' . $id . '"]' );
		$this->assertStringContainsString( 'data-more="8,8,4"', $html, 'The tablet empty: as the computer.' );
		$this->assertStringContainsString( 'data-more-all="Show all dishes (%d)"', $html );
		$this->assertStringContainsString( 'data-more-less="Show fewer dishes"', $html );

		// One page: its own number, or all dishes.
		$this->assertStringContainsString( 'data-more="6,6,6"', $this->sc( '[cmm_dishes menu="' . $id . '" more="6"]' ) );
		$this->assertStringNotContainsString( 'data-more=', $this->sc( '[cmm_menu id="' . $id . '" more="no"]' ) );
		// A complex menu is ordered as a whole: never folded.
		$this->assertStringNotContainsString( 'data-more=', $this->sc( '[cmm_menu id="' . $this->ids['fixed'] . '"]' ) );
	}

	public function test_layouts_and_looks() {
		$id = $this->ids['menu'];
		foreach ( array( 'grid', 'list', 'compact' ) as $layout ) {
			$this->assertStringContainsString( 'cmm--' . $layout, $this->sc( "[cmm_menu id=\"$id\" layout=\"$layout\"]" ), $layout );
		}
		foreach ( array( 'photo', 'below' ) as $place ) {
			$this->settings( array( 'grid_style' => 'classic', 'grid_text' => $place, 'grid_plus' => 1, 'grid_lift' => 1, 'grid_ratio_w' => array( 'd' => 4, 't' => '', 'm' => 1 ), 'grid_ratio_h' => array( 'd' => 3, 't' => '', 'm' => 1 ), 'grid_price' => 'image', 'grid_cols' => array( 'd' => 3, 't' => 2, 'm' => 1 ), 'dish_shadow' => 1, 'dish_bg' => '#eeeeee', 'dish_border' => array( 'd' => array( 1, 1, 1, 1 ) ) ) );
			$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
			$this->assertStringContainsString( 'has-g-ratio', $html );
			$this->assertStringContainsString( '--cmm-g-ratio-t:4 / 3;--cmm-g-ih-t:auto;--cmm-g-ratio-m:1 / 1;', $html, 'An empty tablet: the computer’s.' );
		}
		// Text and photo: on the photo its overlay (gradient: no class; the whole photo: its colours; none); under it, none of it.
		$this->settings( array( 'grid_style' => 'classic', 'grid_text' => 'photo', 'grid_shade' => 'gradient', 'grid_overlay' => 'rgba(255,0,0,0.3)' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'cmm--gs-overlay', $html );
		$this->assertStringNotContainsString( 'cmm--gov-', $html );
		$this->assertStringNotContainsString( '--cmm-g-ovc', $html, 'The colour only for the whole photo.' );
		$this->settings( array( 'grid_style' => 'classic', 'grid_text' => 'photo', 'grid_shade' => 'flat', 'grid_overlay' => 'rgba(255,0,0,0.3)', 'grid_overlay_hover' => '#000000' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'cmm--gov-flat', $html );
		$this->assertStringContainsString( '--cmm-g-ovc:rgba(255,0,0,0.3);--cmm-g-ovch:#000000;', $html );
		$this->settings( array( 'grid_style' => 'classic', 'grid_text' => 'photo', 'grid_shade' => '' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'cmm--gs-overlay', $html );
		$this->assertStringNotContainsString( 'cmm--gov-', $html, 'Default: the preset\'s gradient.' );
		$this->settings( array( 'grid_style' => 'classic', 'grid_text' => 'photo', 'grid_shade' => 'none' ) );
		$this->assertStringContainsString( 'cmm--gov-none', $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" ) );
		$this->settings( array( 'grid_style' => 'classic', 'grid_text' => 'below', 'grid_shade' => 'flat' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'cmm--gs-classic', $html );
		$this->assertStringNotContainsString( 'cmm--gov-', $html );
		$old = cmm_settings();
		unset( $old['grid_text'] ); // Saved before the choice was there.
		$old['grid_style'] = 'overlay';
		update_option( 'cmm_settings', $old );
		$this->assertStringContainsString( 'cmm--gs-overlay', $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" ), 'Text over the photo from before: on the photo.' );
		// The presets: their class, their columns and gap where none are set (Compact: 4 / 3 / 2), their photos.
		$this->settings( array( 'dish_preset' => 'compact', 'grid_cols' => array( 'd' => '', 't' => '', 'm' => '' ), 'grid_gap' => array( 'd' => '', 't' => '', 'm' => '' ), 'grid_ratio_w' => array( 'd' => '', 't' => '', 'm' => '' ), 'grid_ratio_h' => array( 'd' => '', 't' => '', 'm' => '' ), 'grid_text' => '' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'cmm--gp-compact', $html );
		$this->assertStringContainsString( '--cmm-g-cols-d:repeat(4, minmax(0, 1fr));--cmm-g-cols-t:repeat(3, minmax(0, 1fr));--cmm-g-cols-m:repeat(2, minmax(0, 1fr));', $html );
		$this->assertStringContainsString( '--cmm-g-gap-d:12px;--cmm-g-gap-t:12px;--cmm-g-gap-m:10px;', $html );
		$this->assertStringContainsString( '--cmm-g-ratio-d:16 / 9;', $html );
		$this->settings( array( 'dish_preset' => 'overlay', 'grid_cols' => array( 'd' => '3', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'cmm--gs-overlay', $html, 'Text over the photo: the text on the photo by Default.' );
		$this->assertStringContainsString( '--cmm-g-cols-d:repeat(3, minmax(0, 1fr));--cmm-g-cols-t:repeat(3, minmax(0, 1fr));', $html, 'Columns set: the smaller screens take them.' );
		// The photo's corners: only when set; empty smaller screens the larger one's.
		$this->settings( array( 'dish_preset' => 'classic', 'dish_img_radius' => array( 'd' => '12', 't' => '', 'm' => '4' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		$this->assertStringContainsString( 'has-dish-ir', $html );
		$this->assertStringContainsString( '--cmm-dish-ir-d:12px;--cmm-dish-ir-t:12px;--cmm-dish-ir-m:4px;', $html );
		$this->settings( array( 'dish_img_radius' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		$this->assertStringNotContainsString( 'has-dish-ir', $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" ), 'Default: as the preset, from the design.' );
		$this->settings( array( 'dish_preset' => 'classic' ) );
		// The cards' box and colours: their switch off, as now (the ones set kept); on, as set.
		$box = array( 'dish_bg' => '#eeeeee', 'dish_bcolor_hover' => '#ff0000', 'dish_border_style' => 'dashed', 'dish_padding' => array( 'd' => array( 9, 9, 9, 9 ) ) );
		$this->settings( array_merge( $box, array( 'dish_box' => 0 ) ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		foreach ( array( 'has-dish-bg', 'has-dish-hbc', 'has-dish-p', '--cmm-dish-bs' ) as $off ) {
			$this->assertStringNotContainsString( $off, $html, $off );
		}
		$this->settings( array_merge( $box, array( 'dish_box' => 1 ) ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" layout=\"grid\"]" );
		foreach ( array( 'has-dish-bg', 'has-dish-hbc', 'has-dish-p', '--cmm-dish-bs:dashed' ) as $on ) {
			$this->assertStringContainsString( $on, $html, $on );
		}
		foreach ( array( 'lines', 'menu', 'compact', 'cards' ) as $style ) {
			$this->settings( array( 'list_style' => $style, 'list_plus' => 1, 'list_img_pos' => 'right', 'list_price' => 'name', 'list_cols' => array( 'd' => 2 ), 'list_img' => array( 'd' => 90 ) ) );
			$this->assertNotSame( '', $this->sc( "[cmm_menu id=\"$id\" layout=\"list\"]" ) );
		}
		$this->settings( array( 'dish_click' => 'modal', 'dm_layout' => 'side', 'dm_ratio' => '4/3', 'dm_width' => 700, 'dm_overlay' => '#000000', 'dm_blur' => 4, 'desc_lines' => 0, 'show_images' => 0, 'icon_cards' => 'both' ) );
		$html = $this->sc( "[cmm_menu id=\"$id\" images=\"no\"]" );
		$this->assertStringContainsString( 'data-dish-open="modal"', $html );
	}

	public function test_complex_menu_places() {
		$id = $this->ids['fixed'];
		foreach ( array( 'top', 'bottom', 'sticky' ) as $place ) {
			$this->settings( array( 'fx_place' => $place, 'fx_show_images' => 0, 'fx_persons' => 1 ) );
			$html = $this->sc( "[cmm_menu id=\"$id\"]" );
			$this->assertStringContainsString( 'Banquet', $html );
			$this->assertStringContainsString( 'class="cmm-fixed cmm-fixed--' . $place . '"', $html, 'One place on every screen: one block, not hidden.' );
			$this->assertStringContainsString( 'cmm--fx-category', $html, 'No presets: one block.' );
		}
		// Its place on each screen: one block for each place, hidden on the other screens (an empty tablet: as the computer).
		$this->settings( array( 'fx_place' => array( 'd' => 'bottom', 't' => '', 'm' => 'sticky' ), 'fx_show_images' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$id\"]" );
		$this->assertSame( 2, substr_count( $html, 'cmm-add-set' ) );
		$this->assertStringContainsString( 'class="cmm-fixed cmm-fixed--bottom cmm-hide-m"', $html );
		$this->assertStringContainsString( 'class="cmm-fixed cmm-fixed--sticky cmm-hide-d cmm-hide-t"', $html );
		// One value from before: the computer's, so every screen.
		$this->assertSame( array( 'd' => 'top', 't' => 'top', 'm' => 'top' ), cmm_fx_places( array( 'fx_place' => 'top' ) ) );
		$this->assertSame( array( 'd' => 'bottom', 't' => 'bottom', 'm' => 'bottom' ), cmm_fx_places( array( 'fx_place' => 'x' ) ) );
		// The alignment and the button's width on each screen; Default on a phone (“default”, “auto”) after another on the computer.
		$this->settings( array( 'fx_place' => array( 'd' => 'bottom', 't' => '', 'm' => '' ), 'fx_align' => array( 'd' => 'center', 't' => '', 'm' => 'default' ), 'fx_btn_width' => array( 'd' => 'full', 't' => 'auto', 'm' => 'full' ) ) );
		$this->assertStringContainsString( 'class="cmm-fixed cmm-fixed--bottom cmm-fixed--al-d-center cmm-fixed--al-t-center cmm-fixed--bf-d cmm-fixed--bf-m"', $this->sc( "[cmm_menu id=\"$id\"]" ) );
		$this->settings( array( 'fx_align' => 'right', 'fx_btn_width' => 'full' ) );
		$this->assertStringContainsString( 'cmm-fixed--bottom cmm-fixed--al-d-right cmm-fixed--al-t-right cmm-fixed--al-m-right cmm-fixed--bf-d cmm-fixed--bf-t cmm-fixed--bf-m"', $this->sc( "[cmm_menu id=\"$id\"]" ), 'One value from before: every screen.' );
		$this->settings( array( 'fx_align' => array( 'd' => '', 't' => '', 'm' => '' ), 'fx_btn_width' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( 'cmm-part--price', $this->sc( "[cmm_menu_price menu=\"$id\"]" ) );
		$this->assertStringContainsString( '<div class="cmm-fixed">', $this->sc( "[cmm_menu_price menu=\"$id\"]" ), 'On a page of its own: no place.' );
		$this->assertStringNotContainsString( 'Add the menu', $this->sc( "[cmm_menu id=\"$id\" price=\"no\"]" ) );
		$this->assertStringContainsString( 'complex menu', $this->sc( '[cmm_menu_price menu="' . $this->ids['menu'] . '"]' ) . $this->sc_admin( '[cmm_menu_price menu="' . $this->ids['menu'] . '"]' ) );
	}

	public function test_cards_of_the_menus_given_go_down_to_them() {
		$child = $this->menu( array( 'name' => 'Kids', 'parent_id' => $this->ids['menu'] ) );
		$draft = $this->menu( array( 'name' => 'Draft', 'status' => 'draft' ) );
		$m     = $this->ids['menu'];
		$f     = $this->ids['fixed'];
		$html  = $this->sc( "[cmm_menus menus=\"$f, $child,$draft,999\" view=\"images\"]" );
		$this->assertSame( 2, substr_count( $html, 'data-menu-jump=' ), 'Only the menus given that are shown (a sub-menu too).' );
		$this->assertLessThan( strpos( $html, 'data-menu-jump="' . $child . '"' ), strpos( $html, 'data-menu-jump="' . $f . '"' ), 'In the order given.' );
		$this->assertStringNotContainsString( 'data-menu-filter', $html, 'No “All”, nothing to choose.' );
		$this->assertStringContainsString( 'cmm-menutile', $html );
		$tabs = $this->sc( "[cmm_menus menus=\"$m,$f\" view=\"tabs\"]" );
		$this->assertSame( 2, substr_count( $tabs, 'data-menu-jump=' ) );
		$this->assertStringNotContainsString( 'data-menu-filter', $tabs );
		// None of them shown: a note for the staff only.
		$this->assertSame( '', $this->sc( "[cmm_menus menus=\"$draft\"]" ) );
		$this->assertStringContainsString( 'none of the menus given', $this->sc_admin( "[cmm_menus menus=\"999\"]" ) );
		// Without menus=: all the menus to choose from, as before.
		$all = $this->sc( '[cmm_menus view="tabs"]' );
		$this->assertStringContainsString( 'data-menu-filter=""', $all );
		$this->assertStringNotContainsString( 'data-menu-jump', $all );
	}

	public function test_a_menu_put_together_on_the_website() {
		$id   = $this->menu(
			array( 'name' => 'Tapasretter', 'menu_type' => 'fixed', 'fixed_price' => 440, 'settings' => array( 'choice' => array( array( 'count' => 7, 'price' => 440 ), array( 'count' => 8, 'price' => 485 ), array( 'count' => 9, 'price' => 525 ) ) ) ),
			array( $this->ids['cod'] => null, $this->ids['soup'] => null )
		);
		$html = $this->sc( "[cmm_menu id=\"$id\"]" );
		$this->assertSame( 2, substr_count( $html, 'class="cmm-btn cmm-pick cmm-pick--btn" aria-pressed="false"' ), '“Choose” on each dish: by default the second button, as the dish cards’.' );
		$this->assertStringContainsString( 'data-id="' . $this->ids['soup'] . '" data-on="✓ Chosen" data-off="Choose"', $html );
		$this->assertStringContainsString( '<strong>Choose 7, 8 or 9 dishes</strong>', $html );
		$this->assertStringContainsString( "<span class=\"cmm-choice__tier\">8 dishes: 485\u{a0}kr</span>", $html );
		$this->assertStringContainsString( '<span class="cmm-choice__status" role="status">Chosen: 0 – choose 7, 8 or 9</span>', $html );
		$this->assertMatchesRegularExpression( '/class="cmm-btn cmm-btn--primary cmm-add-set" data-menu="' . $id . '" data-min="0" data-choice="\{&quot;7&quot;:&quot;440[^"]*\}" data-ok="Chosen: %1\$d · %2\$s" data-need="[^"]*" disabled>/', $html );
		$this->assertStringNotContainsString( 'cmm-add"', $html, 'No “Add” on the dishes.' );
		// Its own texts, the main button, as wide as the card on a phone (Content of the dishes → Button).
		$this->settings( array( 'fx_pick_text' => 'Pick', 'fx_pick_on_text' => 'Picked', 'fx_pick_style' => 'primary', 'fx_pick_full' => array( 'd' => 0, 't' => 0, 'm' => 1 ) ) );
		$own = $this->sc( "[cmm_menu id=\"$id\"]" );
		$this->assertStringContainsString( 'class="cmm-btn cmm-pick cmm-btn--primary cmm-pick--btn" aria-pressed="false"', $own );
		$this->assertStringContainsString( 'data-on="Picked" data-off="Pick"', $own );
		$this->assertMatchesRegularExpression( '/<div id="[^"]+" class="[^"]*cmm--pf-m/', $own, 'The switches from before.' );
		$this->settings( array( 'fx_pick_full' => array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ) );
		$own = $this->sc( "[cmm_menu id=\"$id\"]" );
		$this->assertMatchesRegularExpression( '/<div id="[^"]+" class="[^"]*cmm--pf-d/', $own );
		$this->assertStringNotContainsString( 'cmm--pf-t', $own );
		$this->assertStringNotContainsString( 'cmm--pf-m', $own, 'An empty phone: as the tablet.' );
		$this->settings( array( 'fx_pick_style' => 'secondary' ) );
		$this->assertStringContainsString( 'class="cmm-btn cmm-pick cmm-pick--btn"', $this->sc( "[cmm_menu id=\"$id\"]" ) );
		$this->settings( array( 'fx_pick_text' => '', 'fx_pick_on_text' => '', 'fx_pick_style' => '', 'fx_pick_full' => array( 'd' => '', 't' => '', 'm' => '' ) ) );
		// A round “+” on the photo instead, as the dish cards' “Add” (a dish without a photo: the button).
		$this->settings( array( 'fx_pick_plus' => 1, 'fx_show_images' => 1 ) );
		$own = $this->sc( "[cmm_menu id=\"$id\"]" );
		$this->assertMatchesRegularExpression( '/<div class="cmm-dish__img"><img[^>]*><button type="button" class="cmm-btn cmm-pick cmm-btn--primary cmm-add--plus" aria-pressed="false" data-menu="' . $id . '" data-id="' . $this->ids['cod'] . '"/', $own );
		$this->assertStringContainsString( 'class="cmm-btn cmm-pick" aria-pressed="false" data-menu="' . $id . '" data-id="' . $this->ids['soup'] . '"', $own, 'No photo: the button.' );
		$this->settings( array( 'fx_pick_plus' => 0 ) );
		// Without ordering: nothing to choose.
		$this->assertStringNotContainsString( 'cmm-pick', $this->sc( "[cmm_menu id=\"$id\" order=\"no\"]" ) );
		// A set menu: no “Choose”, its price.
		$set = $this->sc( '[cmm_menu id="' . $this->ids['fixed'] . '"]' );
		$this->assertStringNotContainsString( 'cmm-pick', $set );
		$this->assertStringNotContainsString( 'data-choice', $set );
	}

	public function test_texts_of_a_complex_menu_over_the_dish_cards() {
		$fixed = '[cmm_menu id="' . $this->ids['fixed'] . '"]';
		$menu  = '[cmm_menu id="' . $this->ids['menu'] . '"]';
		$this->settings( array( 'fx_layout' => 'card', 'desc_lines' => 3, 'icon_cards' => 'text' ) );
		$this->assertStringContainsString( '--cmm-desc-lines:3;', $this->sc( $fixed ), 'Default: the cards’.' );
		$this->settings( array( 'fx_desc_lines' => '0', 'fx_icon_cards' => 'icon', 'type_fxname_color' => '#112233', 'type_fxdesc_color' => '#445566', 'type_fxprice_color' => '#778899' ) );
		$this->assertStringNotContainsString( '--cmm-desc-lines', $this->sc( $fixed ), 'The whole description.' );
		$this->assertStringContainsString( '--cmm-desc-lines:3;', $this->sc( $menu ) );
		$this->assertSame( array( 'icon', 'text' ), array( cmm_card_icons( true ), cmm_card_icons() ) );
		$css = cmm_type_css();
		$this->assertStringContainsString( '.cmm.cmm--fixed .cmm-dish__name{color:#112233}', $css );
		$this->assertStringContainsString( '.cmm.cmm--fixed :is(.cmm-dish__desc,.cmm-dish__ingr,.cmm-dish__allergens){color:#445566}', $css );
		$this->assertStringContainsString( '.cmm .cmm-fixed .cmm-fixed-price strong{color:#778899}', $css, 'The complex menu’s price: its own colour.' );
	}

	public function test_photos_of_a_complex_menu_over_the_dish_cards() {
		$fixed = '[cmm_menu id="' . $this->ids['fixed'] . '"]';
		$menu  = '[cmm_menu id="' . $this->ids['menu'] . '"]';
		$this->settings( array( 'default_layout' => 'list', 'fx_layout' => 'card', 'list_img' => array( 'd' => '100', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( '--cmm-l-img-d:100px', $this->sc( $fixed ), 'Empty: the dish cards’.' );
		$this->settings( array( 'fx_img_pos' => 'right', 'fx_img' => array( 'd' => '', 't' => '', 'm' => '60' ), 'fx_img_radius' => array( 'd' => '50', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( $fixed );
		$this->assertStringContainsString( 'cmm--img-right', $html );
		$this->assertStringContainsString( '--cmm-l-img-d:100px', $html );
		$this->assertStringContainsString( '--cmm-l-img-m:60px', $html );
		$this->assertStringContainsString( '--cmm-dish-ir-d:50px', $html );
		// The other menus: the dish cards' only.
		$html = $this->sc( $menu );
		$this->assertStringNotContainsString( 'cmm--img-right', $html );
		$this->assertStringNotContainsString( '--cmm-l-img-m:60px', $html );
		// Its dishes in rows, also when the dish cards are a grid.
		$this->settings( array( 'default_layout' => 'grid' ) );
		$this->assertStringContainsString( 'cmm--list', $this->sc( $fixed ) );
		// Greyed in the settings: the cards' numbers.
		$looks = cmm_fx_photo_looks( cmm_settings(), 'list' );
		$this->assertSame( '100', (string) $looks['img']['d'] );
		$this->assertSame( '100', (string) $looks['img']['m'], 'The larger screen’s.' );
	}

	public function test_complex_menu_as_one_block_and_the_menus_ornament() {
		$id = $this->menu(
			array( 'name' => 'Tapas', 'description' => '<p>Small dishes</p>', 'menu_type' => 'fixed', 'fixed_price' => 515, 'settings' => array( 'image_id' => $this->ids['img'] ) ),
			array( $this->ids['cod'] => null, $this->ids['soup'] => null )
		);
		$this->settings(
			array(
				'fx_place'            => 'bottom',
				'catbox_bg'           => '#eeeeee',
				'fxcatbox_radius'     => array( 'd' => array( 30, 30, 30, 30 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ),
				'fxcattitle_ornament' => 'number',
				'fxcatimg_ratio_w'    => array( 'd' => '1', 't' => '', 'm' => '' ),
				'fxcatimg_ratio_h'    => array( 'd' => '1', 't' => '', 'm' => '' ),
			)
		);
		// No presets: always one block with its picture, name and description, the price inside.
		$html = $this->sc( "[cmm_menu id=\"$id\"]" );
		$this->assertStringContainsString( 'cmm--fx-category', $html );
		$this->assertStringNotContainsString( 'cmm-cat--flat', $html );
		$this->assertStringNotContainsString( '<h2 class="cmm-title">', $html, 'The name is in the block.' );
		$this->assertStringContainsString( '<div class="cmm-cat__img"><img', $html );
		$this->assertStringContainsString( '--cmm-ci-ratio-d:1 / 1;', $html );
		$this->assertMatchesRegularExpression( '/<h3 class="cmm-cat__title[^"]*">Tapas/', $html );
		$this->assertStringContainsString( '<div class="cmm-cat__desc"><p>Small dishes</p>', $html );
		$this->assertStringContainsString( 'N° 01', $html );
		$this->assertMatchesRegularExpression( '/<section class="cmm-cat"[^>]*>.*<div class="cmm-fixed.*<\/section>/s', $html );
		// Style of the complex menu: by its switch (not chosen: on, its radius being set) – its own numbers over its sheet's
		// (cmm_fxcat_look()); off: the sheet's (the values set kept). Its background: the card colour, its inner line: the line colour.
		$card = cmm_settings()['card_color'];
		$this->assertStringContainsString( '--cmm-cb-r-d:30px 30px 30px 30px', $html );
		$this->assertStringContainsString( '--cmm-cb-m-d:230px 15px 36px 15px;', $html );
		$this->assertStringContainsString( '--cmm-cb-bg:' . $card . ';', $html, 'Not the categories’ background.' );
		$this->settings( array( 'fxcatbox_box' => 0 ) );
		$off = $this->sc( "[cmm_menu id=\"$id\"]" );
		foreach ( array( '--cmm-cb-r-d:25px 25px 25px 25px;', '--cmm-cb-p-d:40px 64px 48px 64px;', '--cmm-cb-p-t:40px 50px 48px 50px;', '--cmm-cb-p-m:20px 0px 20px 0px;', '--cmm-cb-m-m:170px 15px 36px 15px;', '--cmm-cb-ol:1px solid var(--cmm-line);--cmm-cb-oo:-14px;', '--cmm-cb-bg:' . $card . ';', '--cmm-ci-w-d:330px;', '--cmm-ci-w-m:220px;' ) as $part ) {
			$this->assertStringContainsString( $part, $off, $part );
		}
		// Its own numbers: on the screens chosen, the larger screen's after, else the sheet's.
		$own = cmm_fxcat_settings( array( 'fxcatimg_width' => array( 'd' => '', 't' => '400', 'm' => '' ), 'fxcatbox_box' => 1, 'fxcatbox_padding' => array( 'd' => array( '', 10, '', '' ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) ) ) + cmm_settings() );
		$this->assertSame( array( 'd' => '330', 't' => '400', 'm' => '400' ), $own['catimg_width'] );
		$this->assertSame( array( 40, 10, 48, 64 ), array_map( 'intval', $own['catbox_padding']['d'] ) );
		$this->assertSame( array( 20, 10, 20, 0 ), array_map( 'intval', $own['catbox_padding']['m'] ), 'The phone: the larger screen’s own, else the sheet’s.' );
		$this->assertFalse( cmm_fxstyle_on( cmm_default_settings() ), 'Nothing of its own: off (its sheet).' );
		$this->assertSame( array( 'bottom', 'secondary', 'diamond', 1 ), array( cmm_fx_places( cmm_default_settings() )['m'], cmm_default_settings()['fx_pick_style'], cmm_default_settings()['fxcattitle_ornament'], cmm_default_settings()['fxcattitle_orn_on'] ) );
		$this->settings( array( 'fxcatbox_box' => '' ) );
		// The fonts of its dishes and its price: their own CSS.
		$this->settings( array( 'type_fxname_size' => array( 'd' => 21, 't' => '', 'm' => '' ), 'type_fxprice_weight' => array( 'd' => '700', 't' => '', 'm' => '' ) ) );
		$css = cmm_type_css();
		$this->assertStringContainsString( '.cmm.cmm--fixed .cmm-dish__name{font-size:21px;}', $css );
		$this->assertStringContainsString( '.cmm .cmm-fixed .cmm-fixed-price{font-weight:700;}', $css );

		// The ornament over a menu's name (Appearance → Menu): off by default; on, as the categories' with its own numbers.
		$menu = '[cmm_menu id="' . $this->ids['menu'] . '"]';
		$this->assertStringNotContainsString( 'cmm-menu__orn', $this->sc( $menu ) );
		$this->settings( array( 'menutitle_orn_on' => 1, 'menutitle_ornament' => 'diamond', 'menutitle_orn_len' => array( 'd' => '80', 't' => '', 'm' => '' ), 'menutitle_ornament_color' => '#00aa00' ) );
		$html = $this->sc( $menu );
		$this->assertMatchesRegularExpression( '/<div style="[^"]*--cmm-co-c:#00aa00;[^"]*--cmm-co-len-d:80px;--cmm-co-len-t:80px;--cmm-co-len-m:80px;[^"]*" class="cmm-cat__orn cmm-menu__orn" aria-hidden="true"><span class="cmm-cat__orn-in"><i><\/i><\/span><\/div><h2 class="cmm-title">Dinner<\/h2>/', $html );
		$this->assertStringContainsString( '--cmm-co-thick-d:initial;', $html, 'Empty: the standard, not the categories’.' );
		$this->settings( array( 'menutitle_orn_pos' => 'below' ) );
		$this->assertMatchesRegularExpression( '/<h2 class="cmm-title">Dinner<\/h2><div style="[^"]*" class="cmm-cat__orn cmm-menu__orn"/', $this->sc( $menu ) );
		$this->settings( array( 'menutitle_orn_on' => 0 ) );
		$this->assertStringNotContainsString( 'cmm-menu__orn', $this->sc( $menu ) );
	}

	public function test_parts() {
		$m = $this->ids['menu'];
		$this->assertStringContainsString( 'cmm-part--search', $this->sc( '[cmm_search group="x"]' ) );
		$this->assertStringContainsString( 'data-group="x"', $this->sc( '[cmm_search group="x"]' ) );
		$this->assertStringContainsString( 'cmm-part--filters', $this->sc( '[cmm_filters]' ) );
		$this->assertStringContainsString( 'Mains', $this->sc( "[cmm_categories menu=\"$m\" layout=\"column\"]" ) );
		$this->assertStringContainsString( 'Banquet', $this->sc( '[cmm_menus view="images"]' ) );
		$this->assertStringContainsString( 'Dinner', $this->sc( '[cmm_menus view="tabs"]' ) );
		$dishes = $this->sc( "[cmm_dishes menu=\"$m\" category=\"{$this->ids['sub']}\" limit=\"1\"]" );
		$this->assertStringContainsString( 'Cod', $dishes );
		$this->assertStringNotContainsString( 'Cake', $dishes );
		$this->assertStringContainsString( 'Soup', $this->sc( "[cmm_dish id=\"{$this->ids['soup']}\"]" ) );
		$this->assertStringContainsString( 'Soup', $this->sc( "[cmm_dish id=\"{$this->ids['soup']}\" menu=\"$m\"]" ) );
		// Missing or wrong: a note for the staff only.
		$this->assertSame( '', $this->sc( '[cmm_dish]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_dish]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_dish id="999999"]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_categories]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_menu id="999999"]' ) );
		$this->assertSame( '', $this->sc( '[cmm_menu id="999999"]' ) );
	}

	public function test_all_menus_with_tabs_or_pictures() {
		foreach ( array( 'tabs', 'images', 'none' ) as $nav ) {
			$html = $this->sc( "[cmm_menu menus=\"$nav\"]" );
			$this->assertStringContainsString( 'Dinner', $html, $nav );
			$this->assertStringContainsString( 'Banquet', $html, $nav );
		}
		foreach ( array_keys( cmm_menu_tile_layouts() ) as $tile ) {
			$this->settings( array( 'menus_nav' => 'images', 'menus_tile' => $tile, 'menus_ratio' => 'custom', 'menus_all_img' => $this->ids['img'], 'menus_shadow_mode_hover' => 'own', 'menus_border_color_active' => '#ff0000', 'menus_scale_hover' => '1.1', 'menus_overlay' => 40, 'menus_name_color' => '#ffffff' ) );
			$this->assertStringContainsString( 'cmm-tile', $this->sc( '[catalog_commerce]' ) );
		}
		foreach ( array_keys( cmm_tab_styles() ) as $style ) {
			$this->settings( array( 'menus_nav' => 'tabs', 'tabs_style' => $style, 'tabs_align' => array( 'd' => 'center', 't' => 'stretch', 'm' => 'end' ), 'tabs_wrap' => array( 'd' => 'wrap' ), 'tabs_shadow' => 1, 'tabs_font_size' => array( 'd' => 15 ), 'tabs_transform' => array( 'd' => 'uppercase' ), 'tabs_letter' => array( 'd' => '1' ), 'tabs_font_weight' => array( 'd' => '600' ), 'tabs_gap' => array( 'd' => 4 ) ) );
			$this->assertStringContainsString( 'Dinner', $this->sc( '[catering_menu]' ) );
		}
		// Line-height of the tabs and buttons (each screen; empty: as now, none given).
		$this->assertStringNotContainsString( '--cmm-tab-lh-', $this->sc( '[catering_menu]' ) );
		$this->settings( array( 'tabs_line' => array( 'd' => '1.4', 't' => '', 'm' => '1.1' ), 'chips_line' => array( 'd' => '1.4', 't' => '', 'm' => '1.1' ), 'filt_line' => array( 'd' => '1.4', 't' => '', 'm' => '1.1' ) ) );
		$html = $this->sc( '[catering_menu]' );
		foreach ( array( '--cmm-tab-lh-d:1.4;', '--cmm-tab-lh-t:1.4;', '--cmm-tab-lh-m:1.1;' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		// Nothing published: nothing shown.
		global $wpdb;
		$wpdb->query( 'UPDATE ' . CMM_DB::t( 'menus' ) . " SET status = 'draft'" ); // phpcs:ignore
		$this->assertStringNotContainsString( 'Dinner', $this->sc( '[cmm_menu]' ) );
	}

	public function test_menus_inside_a_menu() {
		$child = $this->menu( array( 'name' => 'Desserts', 'parent_id' => $this->ids['menu'] ), array( $this->ids['cake'] => null ) );
		$html  = $this->sc( '[cmm_menu id="' . $this->ids['menu'] . '"]' );
		$this->assertStringContainsString( 'Desserts', $html );
		$this->assertStringContainsString( 'Desserts', $this->sc( '[cmm_menu id="' . $child . '"]' ) );
	}

	public function test_one_category_on_its_own() {
		$top = $this->ids['top'];
		$sub = $this->ids['sub']; // No picture.
		$this->update_category( $top, array( 'description' => '<p>Hot <strong>food</strong></p><script>x</script>' ) );

		// Its picture (the name as its text), as large as its place; nothing set: no own proportions.
		$html = $this->sc( "[cmm_category id=\"$top\"]" );
		$this->assertMatchesRegularExpression( '/^<div class="cmm cmm-part cmm-part--category cmm-design-classic cmm-part--category-image"[^>]*><div class="cmm-cat__img"><img [^>]*alt="Mains"/', $html );
		// Its name, its description (cleaned).
		$this->assertMatchesRegularExpression( '/<h2 class="cmm-cat__title">Mains<\/h2>/', $this->sc( "[cmm_category id=\"$top\" show=\"name\"]" ) );
		$desc = $this->sc( "[cmm_category id=\"$top\" show=\"description\"]" );
		$this->assertStringContainsString( '<div class="cmm-cat__desc"><p>Hot <strong>food</strong></p>', $desc );
		$this->assertStringNotContainsString( '<script', $desc );
		// Nothing to show: nothing (no picture, no description); a note for the staff for a wrong id.
		$this->assertSame( '', $this->sc( "[cmm_category id=\"$sub\"]" ) );
		$this->assertSame( '', $this->sc( "[cmm_category id=\"$sub\" show=\"description\"]" ) );
		$this->assertSame( '', $this->sc( '[cmm_category id="999999"]' ) );
		$this->assertStringContainsString( 'cmm-admin-notice', $this->sc_admin( '[cmm_category]' ) );
		// A hidden category: for the staff only.
		$this->update_category( $top, array( 'is_hidden' => 1 ) );
		$this->assertSame( '', $this->sc( "[cmm_category id=\"$top\" show=\"name\"]" ) );
		$this->assertStringContainsString( 'Mains', $this->sc_admin( "[cmm_category id=\"$top\" show=\"name\"]" ) );
		// In the help.
		$this->assertArrayHasKey( 'cmm_category', cmm_shortcodes() );
	}
}
