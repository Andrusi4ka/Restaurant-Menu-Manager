<?php
/**
 * The menu on the website: shortcodes, layouts, the cart (CMM_Frontend, CMM_Cart).
 *
 * @package CateringMenuManager
 */

class FrontendTest extends RMM_TestCase {

	/**
	 * Ids of the menu made in set_up().
	 *
	 * @var array
	 */
	protected $ids = array();

	public function set_up() {
		parent::set_up();
		$img   = $this->image();
		$top   = $this->category( array( 'name' => 'Mains', 'image_id' => $img, 'description' => 'Hot food' ) );
		$sub   = $this->category( array( 'name' => 'Fish', 'parent_id' => $top ) );
		$cod   = $this->dish( array( 'name' => 'Cod <b>&</b> chips', 'category_id' => $sub, 'image_id' => $img, 'description' => '<p>Fresh cod</p>', 'ingredients' => 'Cod, potatoes', 'allergens' => 'fisk,gluten', 'diets' => 'lactosefree', 'price' => 189, 'min_qty' => 1, 'addons' => array( array( 'name' => 'Peas', 'price' => 15 ) ) ) );
		$soup  = $this->dish( array( 'name' => 'Soup', 'category_id' => $top, 'price_unit' => 'request' ) );
		$cake  = $this->dish( array( 'name' => 'Cake', 'price_unit' => 'kg', 'recommend_ids' => array( $cod ) ) );
		$menu  = $this->menu( array( 'name' => 'Dinner', 'description' => '<p>Evening</p>', 'settings' => array( 'image_id' => $img ) ), array( $cod => null, $soup => null, $cake => 300 ) );
		$fixed = $this->menu( array( 'name' => 'Banquet', 'menu_type' => 'fixed', 'fixed_price' => 450, 'min_persons' => 10 ), array( $cod => null, $soup => null ) );
		$this->ids = compact( 'img', 'top', 'sub', 'cod', 'soup', 'cake', 'menu', 'fixed' );
	}

	/**
	 * Run a shortcode.
	 *
	 * @param string $code Shortcode.
	 * @return string
	 */
	protected function sc( $code ) {
		return do_shortcode( $code );
	}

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

	/**
	 * A shortcode as seen by the shop's staff (notices are shown to them).
	 *
	 * @param string $code Shortcode.
	 * @return string
	 */
	protected function sc_admin( $code ) {
		$prev = get_current_user_id();
		$this->as_admin();
		$out = $this->sc( $code );
		wp_set_current_user( $prev );
		return $out;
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
		// Its switch off: the box as now, its numbers kept.
		$this->settings( array( 'catimg_box' => 0 ) + $box );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-ci-r-d:10px 10px 10px 10px;', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-bs', $vars );
		$this->assertStringNotContainsString( '--cmm-ci-bc', $vars );
		$this->assertSame( 40, (int) cmm_settings()['catimg_radius']['d'][0] );
		$this->assertStringNotContainsString( '--cmm-ci-sh', $vars, 'Style of the photo off: no shadow either.' );
		update_option( 'cmm_settings', array( 'catimg_box' => '', 'catimg_shadow' => 1 ) ); // Only it: the defaults else.
		$this->assertStringContainsString( '--cmm-ci-sh:', CMM_Frontend::style_vars(), 'Not chosen yet, only a shadow: on (as before).' );
		$this->assertStringContainsString( '<div class="cmm-cat__img">', $this->sc( "[cmm_dishes menu=\"{$this->ids['menu']}\"]" ) );
	}
	/**
	 * Change a category.
	 *
	 * @param int   $id   Category.
	 * @param array $data Fields.
	 */
	protected function update_category( $id, $data ) {
		global $wpdb;
		$wpdb->update( CMM_DB::t( 'categories' ), $data, array( 'id' => $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_flush();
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

	/**
	 * The buttons of the first category row in the HTML: data-cat => label.
	 *
	 * @param string $html HTML.
	 * @return array
	 */
	protected function category_buttons( $html ) {
		if ( ! preg_match( '/<nav class="cmm-nav(?! cmm-nav--menus)[^"]*"[^>]*>(.*?)<\/nav>/s', $html, $nav ) ) {
			return array();
		}
		preg_match_all( '/<button type="button" class="cmm-chip[^"]*" data-cat="([^"]*)"[^>]*>([^<]*)<\/button>/', $nav[1], $m );
		return array_combine( $m[1], $m[2] );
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

	/**
	 * The picture buttons of the HTML's first category row: data-cat => [ name, has a picture, lit ].
	 *
	 * @param string $html HTML.
	 * @return array
	 */
	protected function category_tiles( $html ) {
		if ( ! preg_match( '/<nav [^>]*class="cmm-nav cmm-nav--cats[^"]*"[^>]*>(.*?)<\/nav>/s', $html, $nav ) ) {
			return array();
		}
		preg_match_all( '/<button type="button" class="cmm-chip cmm-menutile( is-active)?" data-cat="([^"]*)"[^>]*>(.*?)<\/button>/s', $nav[1], $m, PREG_SET_ORDER );
		$out = array();
		foreach ( $m as $t ) {
			preg_match( '/cmm-menutile__name">([^<]*)</', $t[3], $name );
			$out[ $t[2] ] = array( $name[1], false !== strpos( $t[3], '<img' ), '' !== $t[1] );
		}
		return $out;
	}

	public function test_category_buttons_with_a_picture() {
		$m = $this->ids['menu'];
		$this->menu( array( 'name' => 'Breakfast package', 'parent_id' => $m, 'settings' => array( 'image_id' => $this->ids['img'] ) ), array( $this->ids['cake'] => null ) );
		$this->settings( array( 'cat_view' => 'chips', 'chips_mode' => 'design' ) ); // From before: tabs of their own with Image on.

		$part = $this->sc( "[cmm_categories menu=\"$m\"]" );
		// The buttons' own look (pills), with a small picture before the name; its size on the row; round.
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--pill cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:32px;--cmm-chip-r-d:50%;--cmm-chip-img-t:32px;/', $part );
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
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-tabs cmm-tabs--\w+ cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:64px;[^"]*--cmm-tab-/', $part );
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

	public function test_own_box_of_the_menu_pictures_only_when_switched_on() {
		$this->menu( array( 'name' => 'Lunch' ), array( $this->ids['cake'] => null ) );
		$pad = array( 'd' => array( 7, 7, 7, 7 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		// Not chosen yet: on when something is not the standard (sites from before keep their look).
		$this->settings( array( 'menus_nav' => 'images', 'menus_box' => '', 'menus_padding' => $pad, 'menus_border_color' => '#ff0000' ) );
		$this->assertTrue( cmm_menus_box_on( cmm_settings() ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringContainsString( '7px 7px 7px 7px', $html );
		$this->assertStringContainsString( '#ff0000', $html );
		// Off: the standard ones; the ones set are kept.
		$this->settings( array( 'menus_box' => 0 ) );
		$html = $this->sc( '[cmm_menus]' );
		$this->assertStringNotContainsString( '7px 7px 7px 7px', $html );
		$this->assertStringNotContainsString( '#ff0000', $html );
		$this->assertStringContainsString( '--cmm-tile-bw-d:0px 0px 0px 0px;', $html, 'Off: the standard – no frame…' );
		$this->assertStringContainsString( '--cmm-tile-afw-d:0px 0px 0px 0px;', $html, '…not on the chosen one either (its name shows it).' );
		$this->assertSame( 7, (int) cmm_settings()['menus_padding']['d'][0] );
		// Nothing changed and not chosen: off. Saving: on or off, the categories' own too.
		$this->assertFalse( cmm_menus_box_on( array( 'menus_box' => '' ) + cmm_default_settings() ) );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'menus_box' => '1' ) )['menus_box'] );
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array() )['menus_box'] );
		$this->assertArrayHasKey( 'cats_box', cmm_default_settings() );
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
		$this->assertMatchesRegularExpression( '/<nav class="cmm-nav cmm-nav--menus [^"]*cmm-nav--pics cmm-nav--pics-dev" style="--cmm-chip-img-d:32px;--cmm-chip-r-d:50%;--cmm-chip-img-t:32px;--cmm-chip-r-t:50%;--cmm-chip-img-m:32px;--cmm-chip-r-m:50%;--cmm-tab-/', $all );
		$this->assertStringNotContainsString( 'cmm-menutile', $all );
		// “All”: four small squares; the menu with a picture: it; a menu without one: only its name.
		$this->assertMatchesRegularExpression( '/data-menu-filter="" aria-pressed="true"><span class="cmm-chip__img is-all" aria-hidden="true"><svg/', $all );
		$this->assertMatchesRegularExpression( '/data-menu-filter="' . $lunch . '" aria-pressed="false"><span class="cmm-chip__img" aria-hidden="true"><img [^>]*alt=""[^>]*><\/span><span class="cmm-chip__name">Lunch<\/span><\/button>/', $all );
		$this->assertMatchesRegularExpression( '/data-menu-filter="' . $this->ids['fixed'] . '" aria-pressed="false"><span class="cmm-chip__name">Banquet<\/span><\/button>/', $all );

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
		// On, with a shadow: the shadow on the tabs.
		$this->settings( array( 'tabs_box' => 1, 'tabs_shadow' => 1, 'tabs_shadow_color' => '#00ff00' ) );
		$this->assertMatchesRegularExpression( '/--cmm-tab-sh:[^;]*#00ff00/', $this->sc( '[cmm_menu]' ) );
		// Off: the look's background and no shadow (the ones set kept for later).
		$this->settings( array( 'tabs_box' => 0 ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringNotContainsString( '#123456', $html );
		$this->assertStringNotContainsString( '#654321', $html );
		$this->assertStringContainsString( '--cmm-tab-abg:var(--cmm-accent);', $html );
		$this->assertStringContainsString( '--cmm-tab-sh:none;', $html );
		$this->assertSame( '#123456', cmm_settings()['tabs_bg'] );
		// The category buttons' own look: as before, their background whatever their switch.
		$c = cmm_chips_view( array_merge( cmm_settings(), array( 'chips_box' => 0, 'chips_bg' => '#abcdef' ) ) );
		$this->assertFalse( cmm_tabs_box_on( $c ) );
		$this->assertSame( '#abcdef', cmm_tab_colors( $c )['normal']['bg'] );
	}

	public function test_own_box_of_the_tabs_only_when_switched_on() {
		$pad = array( 'd' => array( 20, 30, 20, 30 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		// Not chosen yet (sites from before): on, as a number is set.
		$this->settings( array( 'menus_nav' => 'tabs', 'tabs_style' => 'pill', 'tabs_padding' => $pad, 'tabs_radius_unit' => array( '%', '%', '%', '%' ), 'tabs_border_style' => 'dashed', 'tabs_bcolor' => '#ff0000' ) );
		$this->assertTrue( cmm_box_on( cmm_settings() ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-p-d:20px 30px 20px 30px;', $html );
		$this->assertStringContainsString( '--cmm-tab-bs:dashed;', $html );
		$this->assertStringContainsString( '--cmm-tab-bc:#ff0000;', $html );
		// Off: the look's numbers in px, the ones set kept for later.
		$this->settings( array( 'tabs_box' => 0 ) );
		$html = $this->sc( '[cmm_menu]' );
		$this->assertStringContainsString( '--cmm-tab-p-d:6px 16px 6px 16px;', $html );
		$this->assertStringContainsString( '--cmm-tab-r-d:100px 100px 100px 100px;', $html );
		$this->assertStringNotContainsString( '--cmm-tab-bs:', $html );
		$this->assertStringNotContainsString( '#ff0000', $html, "The border colour: the look's too." );
		$this->assertSame( 20, (int) cmm_settings()['tabs_padding']['d'][0] );
		// Nothing set and not chosen: off; the category buttons' own look has its own switch.
		$this->assertFalse( cmm_box_on( array( 'tabs_box' => '' ) + cmm_default_settings() ) );
		$this->assertTrue( cmm_box_on( array( 'chips_box' => 1 ) + cmm_default_settings(), 'chips' ) );
		// Saving: on or off.
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'tabs_box' => '1' ) )['tabs_box'] );
		$this->assertSame( 0, CMM_Admin::sanitize_settings( array() )['filt_box'] );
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
		// The frame Default (Basics → Buttons → Style of …): as the design, its numbers kept; the rest as set.
		$vars = CMM_Frontend::style_vars();
		$this->assertStringNotContainsString( '--cmm-b2-r-', $vars );
		$this->assertStringContainsString( '--cmm-b2-ls-d:0.5px;', $vars );
		$this->settings( array( 'btn2_frame' => 'custom' ) );
		$vars = CMM_Frontend::style_vars();
		foreach ( array( '--cmm-b1-bg:#ff0000;', '--cmm-b1-bg-h:#aa0000;', '--cmm-b1-filter:none;', '--cmm-b1-fs-d:18px;', '--cmm-b1-fs-t:18px;', '--cmm-b1-fs-m:14px;', '--cmm-b1-tt-m:uppercase;', '--cmm-b2-r-m:4px 4px 4px 4px;', '--cmm-b2-sh:0px 4px 12px 0px rgba(0,0,0,0.15);', '--cmm-b1-ff:var(--cmm-heading-font, inherit);', '--cmm-b2-ls-d:0.5px;' ) as $v ) {
			$this->assertStringContainsString( $v, $vars, $v );
		}
		$this->assertStringContainsString( '--cmm-b2-r-d:10px 10px 10px 10px;', $vars, 'Only the phone: the larger screens as the design (the corners of Colours and shape).' );
		$this->assertStringNotContainsString( '--cmm-b2-p-', $vars, 'The padding not set: as the design.' );
		$this->assertStringNotContainsString( '--cmm-b1-ls', $vars );
		$this->assertStringNotContainsString( '--cmm-b2-filter', $vars );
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

	public function test_hidden_draft_and_seasonal_menus() {
		$draft = $this->menu( array( 'name' => 'Secret', 'status' => 'draft' ) );
		$this->assertSame( '', $this->sc( "[cmm_menu id=\"$draft\"]" ) );
		$this->assertStringContainsString( 'Secret', $this->sc_admin( "[cmm_menu id=\"$draft\"]" ), 'Staff see a preview.' );
		$later = $this->menu( array( 'name' => 'Christmas', 'active_from' => '2999-12-01' ) );
		$this->assertStringContainsString( 'cmm-season-notice', $this->sc( "[cmm_menu id=\"$later\"]" ) );
		$past = $this->menu( array( 'name' => 'Old', 'active_to' => '2000-01-01' ) );
		$this->assertSame( '', $this->sc( "[cmm_menu id=\"$past\"]" ) );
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
		$this->assertSame( array( 0, 1 ), array( CMM_Admin::sanitize_settings( array() )['search_box'], CMM_Admin::sanitize_settings( array( 'search_box' => '1' ) )['search_box'] ) );
		$this->assertSame( 'top', cmm_default_settings()['search_place'], 'The standard: above the choice of menu.' );
		// The shadow (in the Style of the search): on by default (a light one, focus as normal); off, none; focus its own.
		$this->settings( array( 'search_box' => 1, 'search_shadow' => 1, 'search_shadow_mode_focus' => '' ) );
		$this->assertStringContainsString( '--cmm-sf-sh:0px 2px 5px 0px rgba(0,0,0,0.1);--cmm-sf-shf:0px 2px 5px 0px rgba(0,0,0,0.1);', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'search_shadow' => 0, 'search_shadow_mode_focus' => 'own', 'search_shadow_y_focus' => '6' ) );
		$this->assertStringContainsString( '--cmm-sf-sh:none;--cmm-sf-shf:0px 6px 5px 0px rgba(0,0,0,0.1);', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( 1, cmm_default_settings()['search_shadow'] );
		// Style off: the shadow as now too (the standard one), its own kept; not chosen yet, an own shadow: on.
		$this->settings( array( 'search_box' => 0 ) );
		$this->assertStringContainsString( '--cmm-sf-sh:0px 2px 5px 0px rgba(0,0,0,0.1);--cmm-sf-shf:0px 2px 5px 0px rgba(0,0,0,0.1);', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( 0, cmm_settings()['search_shadow'] );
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
		$this->assertSame( '#fafafa', cmm_settings()['search_bg'] );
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

	public function test_dish_window_width_and_photo_on_each_screen() {
		$m = $this->ids['menu'];
		// Not set: none (the layout's width, the photo 4 : 3 by the design).
		$this->settings( array( 'dish_click' => 'modal' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-dm-w-', $html );
		$this->assertStringNotContainsString( '--cmm-dm-ratio-', $html );
		// Each screen; a tablet empty: as the computer (the computer empty: the preset's, Classic 3 : 2).
		$this->settings( array( 'dm_width' => array( 'd' => '900', 't' => '', 'm' => '400' ), 'dm_ratio_w' => array( 'd' => '', 't' => '16', 'm' => '5' ), 'dm_ratio_h' => array( 'd' => '', 't' => '9', 'm' => '2' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dm-w-d:900px;--cmm-dm-w-t:900px;--cmm-dm-w-m:400px;', $html );
		$this->assertStringContainsString( '--cmm-dm-ratio-d:3 / 2;--cmm-dm-ratio-t:16 / 9;--cmm-dm-ratio-m:5 / 2;', $html );
		// From before: one width, a ratio chosen from the list (and “own” with its one width : height).
		update_option( 'cmm_settings', array( 'dish_click' => 'modal', 'dm_width' => 700, 'dm_ratio' => array( 'd' => '1/1', 't' => 'custom', 'm' => '' ), 'dm_ratio_w' => 5, 'dm_ratio_h' => 4 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dm-w-d:700px;--cmm-dm-w-t:700px;--cmm-dm-w-m:700px;', $html );
		$this->assertStringContainsString( '--cmm-dm-ratio-d:1 / 1;--cmm-dm-ratio-t:5 / 4;--cmm-dm-ratio-m:5 / 4;', $html );
		$this->assertSame( array( 'd' => '1', 't' => '5', 'm' => '' ), cmm_settings()['dm_ratio_w'] );
		$s = CMM_Admin::sanitize_settings( array( 'dm_width' => array( 'd' => '5000', 't' => 'x', 'm' => '300' ), 'dm_ratio_w' => array( 'd' => '99', 't' => '3', 'm' => '' ), 'dm_ratio_h' => array( 'd' => '2', 't' => '', 'm' => '' ), 'dm_close' => 'outside' ) );
		$this->assertSame( array( 'd' => '1600', 't' => '', 'm' => '300' ), $s['dm_width'] );
		$this->assertSame( array( array( 'd' => '50', 't' => '', 'm' => '' ), array( 'd' => '2', 't' => '', 'm' => '' ) ), array( $s['dm_ratio_w'], $s['dm_ratio_h'] ), 'Both numbers or neither; at most 50.' );
		$this->assertArrayNotHasKey( 'dm_ratio', $s );
		$this->assertArrayNotHasKey( 'dm_close', $s, 'The “×” always in the window.' );
		$this->assertStringNotContainsString( 'close-out', $html );
	}

	public function test_dish_window_box_only_when_switched_on() {
		$m   = $this->ids['menu'];
		$pad = array( 'd' => array( 9, 9, 9, 9 ), 't' => array( '', '', '', '' ), 'm' => array( '', '', '', '' ) );
		// Not chosen yet: on when something is set (sites from before keep their look).
		$this->settings( array( 'dish_click' => 'modal', 'dm_box' => '', 'dm_padding' => $pad, 'dm_border_style' => 'dashed', 'dm_bcolor' => '#ff0000', 'dm_shadow_blur' => 55 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'has-dm-p', $html );
		$this->assertStringContainsString( '--cmm-dm-bs:dashed;', $html );
		$this->assertStringContainsString( '#ff0000', $html );
		$this->assertStringContainsString( ' 55px ', $html, 'Its shadow (in Style of the dish window).' );
		// Off: the window as now (the numbers kept), its border colour and shadow too.
		$this->settings( array( 'dm_box' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dm-p-d:28px 32px 32px 32px;', $html, 'Its padding: the preset’s.' );
		// The presets: their padding, photo proportions and type (Dish window → Preset).
		$this->settings( array( 'dm_layout' => 'side' ) );
		$this->assertStringContainsString( '--cmm-dm-p-d:40px 40px 36px 40px;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_layout' => 'classic' ) );
		$pre = cmm_dm_presets();
		$this->assertSame( array( 'classic', 'side', 'panel' ), array_keys( $pre ) );
		$this->assertSame( array( 3, 2 ), $pre['classic']['ratio'] );
		$this->assertSame( array( 'd' => 32, 't' => 28, 'm' => 24 ), $pre['side']['ns'] );
		$css = file_get_contents( CMM_DIR . 'assets/designs/classic.css' );
		$this->assertStringContainsString( '.cmm-dmodal--panel { --cmm-dmp-ratio: 4 / 3; --cmm-dmp-ns: 26px;', $css );
		$this->assertStringContainsString( '.cmm-dmodal .cmm-dish__name { font-size: var(--cmm-dmp-ns, 1.35em); }', $css );
		$this->assertStringNotContainsString( '--cmm-dm-bs:', $html );
		$this->assertStringNotContainsString( '#ff0000', $html );
		$this->assertStringNotContainsString( ' 55px ', $html );
		$this->assertStringContainsString( '--cmm-dm-sh:' . cmm_shadow_css( cmm_default_settings(), 'dm', array() )['normal'] . ';', $html, 'The standard shadow.' );
		$this->assertSame( $pad, cmm_settings()['dm_padding'] );
		$this->assertSame( array( 1, 0 ), array( CMM_Admin::sanitize_settings( array( 'dm_box' => '1' ) )['dm_box'], CMM_Admin::sanitize_settings( array() )['dm_box'] ) );
	}

	public function test_dish_window_diets_and_no_arrows() {
		$m = $this->ids['menu'];
		// The diets: off as before (the markers' old switch does not turn them on); on with their own switch.
		$this->settings( array( 'dish_click' => 'modal', 'dm_show_badges' => 1, 'dm_arrows' => 1 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--no-diets', $html );
		$this->assertStringContainsString( 'data-dm-arrows="0"', $html );
		$this->settings( array( 'dm_show_diets' => 1 ) );
		$this->assertStringNotContainsString( 'cmm-dm--no-diets', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$s = CMM_Admin::sanitize_settings( array( 'dm_show_badges' => '1', 'dm_arrows' => '1' ) );
		$this->assertArrayNotHasKey( 'dm_show_badges', $s );
		$this->assertSame( 0, $s['dm_show_diets'] );
		$this->assertSame( 1, CMM_Admin::sanitize_settings( array( 'dm_show_diets' => '1' ) )['dm_show_diets'] );
		$this->assertArrayNotHasKey( 'dm_arrows', $s );
	}

	public function test_dish_window_texts_as_set() {
		$m = $this->ids['menu'];
		// Not set: as now (no variables, no classes).
		$this->settings( array( 'dish_click' => 'modal' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( '--cmm-dmt-', $html );
		$this->assertStringNotContainsString( 'has-dmt-', $html );
		// The name, price and text: each screen (an empty tablet: as the computer), the font, the colours.
		$this->settings(
			array(
				'dm_name_font'   => 'heading',
				'dm_name_size'   => array( 'd' => '28', 't' => '', 'm' => '20' ),
				'dm_name_weight' => array( 'd' => '700', 't' => '', 'm' => '' ),
				'dm_name_color'  => '#112233',
				'dm_price_size'  => array( 'd' => '99', 't' => '', 'm' => '' ),
				'dm_price_font'  => 'main',
				'dm_price_line'  => array( 'd' => '1.2', 't' => '', 'm' => '' ),
				'dm_text_line'   => array( 'd' => '1.6', 't' => '', 'm' => '' ),
				'dm_text_color'  => '#445566',
			)
		);
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dmt-fs-d:28px;--cmm-dmt-fs-t:28px;--cmm-dmt-fs-m:20px;', $html );
		$this->assertStringContainsString( '--cmm-dmt-fw-d:700;', $html );
		$this->assertStringContainsString( '--cmm-dmt-ps-d:48px;', $html, 'At most 48 px.' );
		$this->assertStringContainsString( '--cmm-dmt-xlh-d:1.6;', $html );
		$this->assertStringContainsString( '--cmm-dmt-ff:var(--cmm-heading-font, inherit);', $html );
		$this->assertStringContainsString( '--cmm-dmt-nc:#112233;', $html );
		$this->assertStringContainsString( '--cmm-dmt-pff:var(--cmm-font, inherit);', $html );
		$this->assertStringContainsString( 'has-dmt-pff', $html );
		$this->assertStringContainsString( '--cmm-dmt-plh-d:1.2;--cmm-dmt-plh-t:1.2;--cmm-dmt-plh-m:1.2;', $html );
		$this->assertStringContainsString( 'has-dmt-plh', $html );
		$this->assertStringContainsString( '--cmm-dmt-xc:#445566;', $html );
		foreach ( array( 'fs', 'fw', 'ps', 'xlh', 'ff', 'nc', 'xc' ) as $c ) {
			$this->assertStringContainsString( 'has-dmt-' . $c, $html, $c );
		}
		$this->assertStringNotContainsString( 'has-dmt-pc', $html );
		// The price as the name: its text-transform and font-style; no letter-spacing of the name any more.
		$this->settings( array( 'dm_price_transform' => array( 'd' => 'uppercase', 't' => '', 'm' => 'none' ), 'dm_price_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ), 'dm_name_letter' => array( 'd' => '2', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-dmt-ptt-d:uppercase;--cmm-dmt-ptt-t:uppercase;--cmm-dmt-ptt-m:none;', $html );
		$this->assertStringContainsString( '--cmm-dmt-pfst-d:italic;', $html );
		$this->assertStringContainsString( 'has-dmt-ptt', $html );
		$this->assertStringContainsString( 'has-dmt-pfst', $html );
		$this->assertStringNotContainsString( '--cmm-dmt-ls', $html );
		// The window's text: its font, weight, transform and style too.
		$this->settings( array( 'dm_text_font' => 'heading', 'dm_text_weight' => array( 'd' => '300', 't' => '', 'm' => '' ), 'dm_text_transform' => array( 'd' => 'uppercase', 't' => '', 'm' => '' ), 'dm_text_style' => array( 'd' => 'italic', 't' => '', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		foreach ( array( '--cmm-dmt-xff:var(--cmm-heading-font, inherit);', '--cmm-dmt-xfw-d:300;', '--cmm-dmt-xtt-d:uppercase;', '--cmm-dmt-xfst-d:italic;', 'has-dmt-xff', 'has-dmt-xfw', 'has-dmt-xtt', 'has-dmt-xfst' ) as $part ) {
			$this->assertStringContainsString( $part, $html, $part );
		}
		// “Add” in the window: its own texts on the menu (front.js puts them on the window's button), none when empty.
		$this->assertStringNotContainsString( 'data-dm-add', $html );
		$this->settings( array( 'add_view' => 'button', 'dm_add_text' => 'Legg i kurven', 'dm_add_added_text' => 'I kurven' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( ' data-dm-add="Legg i kurven" data-dm-added="I kurven"', $html );
		$this->settings( array( 'dm_add_text' => '', 'dm_add_added_text' => 'I kurven' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'data-dm-add=', $html );
		$this->assertStringContainsString( ' data-dm-added="I kurven"', $html );
		$s = CMM_Admin::sanitize_settings( array( 'dm_name_weight' => array( 'd' => '900', 't' => '600', 'm' => '' ), 'dm_text_size' => array( 'd' => '5', 't' => 'x', 'm' => '14' ), 'dm_name_font' => 'other', 'dm_price_font' => 'x', 'dm_price_color' => 'nope' ) );
		$this->assertSame( '', $s['dm_price_font'] );
		$this->assertSame( array( 'd' => '', 't' => '600', 'm' => '' ), $s['dm_name_weight'] );
		$this->assertSame( array( 'd' => '10', 't' => '', 'm' => '14' ), $s['dm_text_size'] );
		$this->assertSame( array( '', '' ), array( $s['dm_name_font'], $s['dm_price_color'] ) );
	}

	public function test_dish_window_photo_on_each_screen() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal', 'dm_show_images' => array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--no-images-m', $html );
		$this->assertStringNotContainsString( 'cmm-dm--no-images-d', $html );
		$this->assertStringNotContainsString( 'cmm-dm--no-images ', $html );
		// Off everywhere (one value from before too): none at all.
		$this->settings( array( 'dm_show_images' => 0 ) );
		$this->assertStringContainsString( 'cmm-dm--no-images ', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), CMM_Admin::sanitize_settings( array( 'dm_show_images' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) )['dm_show_images'] );
	}

	public function test_dish_window_dots_between_the_name_and_the_price() {
		$m = $this->ids['menu'];
		// Off by default: none.
		$this->settings( array( 'dish_click' => 'modal' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringNotContainsString( 'cmm-dm--ld-', $html );
		$this->assertStringNotContainsString( '--cmm-dmld-', $html );
		// On the computer and tablet (a phone empty: as the tablet), their look.
		$this->settings( array( 'dm_leader' => array( 'd' => 1, 't' => '', 'm' => 0 ), 'dm_leader_style' => 'dashed', 'dm_leader_width' => '9', 'dm_leader_color' => '#abcdef', 'dm_leader_pos' => 'middle' ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--ld-d cmm-dm--ld-t cmm-dm--ld-middle', $html );
		$this->assertDoesNotMatchRegularExpression( '/cmm-dm--ld-m(?!iddle)/', $html );
		$this->assertStringContainsString( '--cmm-dmld-c:#abcdef;--cmm-dmld-w:4px;--cmm-dmld-s:dashed;', $html );
		$s = CMM_Admin::sanitize_settings( array( 'dm_leader' => array( 'd' => '0', 't' => '1', 'm' => '' ), 'dm_leader_style' => 'wavy', 'dm_leader_pos' => 'x', 'dm_leader_width' => 'a' ) );
		$this->assertSame( array( 'd' => 0, 't' => 1, 'm' => 1 ), $s['dm_leader'] );
		$this->assertSame( array( '', '', '' ), array( $s['dm_leader_style'], $s['dm_leader_pos'], $s['dm_leader_width'] ) );
	}

	public function test_dish_window_buttons_as_wide_as_the_window() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal' ) );
		$this->assertStringNotContainsString( 'cmm-dm--bf-', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_btn_full' => array( 'd' => 0, 't' => 1, 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--bf-t cmm-dm--bf-m', $html, 'The switches from before; an empty phone: as the tablet.' );
		$this->assertStringNotContainsString( 'cmm-dm--bf-d', $html );
		// Now a list on each screen, as the complex menu's buttons: '' | auto | full.
		$this->assertSame( array( 'd' => 'full', 't' => 'auto', 'm' => '' ), CMM_Admin::sanitize_settings( array( 'dm_btn_full' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) )['dm_btn_full'] );
		$this->settings( array( 'dm_btn_full' => array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( 'cmm-dm--bf-d', $html );
		$this->assertStringNotContainsString( 'cmm-dm--bf-t', $html );
		$this->assertStringNotContainsString( 'cmm-dm--bf-m', $html, 'An empty phone: as the tablet (Default).' );
	}

	public function test_dish_window_background_is_in_its_style() {
		$m = $this->ids['menu'];
		// The background with the style's switch: set, not chosen yet – on; switched off – the window as now.
		$this->settings( array( 'dish_click' => 'modal', 'dm_box' => '', 'dm_bg' => '#123456' ) );
		$this->assertStringContainsString( '#123456', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_box' => 0 ) );
		$this->assertStringNotContainsString( '#123456', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dm_box' => 1 ) );
		$this->assertStringContainsString( '#123456', $this->sc( "[cmm_menu id=\"$m\"]" ) );
	}

	public function test_dish_card_shadow_is_in_its_style() {
		$m = $this->ids['menu'];
		// Not chosen yet: on with a shadow; switched off: the cards as now (no shadow of their own).
		$this->settings( array( 'dish_box' => '', 'dish_shadow' => 1 ) );
		$this->assertStringContainsString( 'has-dish-sh', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dish_box' => 0 ) );
		$this->assertStringNotContainsString( 'has-dish-sh', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dish_box' => 1 ) );
		$this->assertStringContainsString( 'has-dish-sh', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'dish_box' => '', 'dish_shadow' => 0 ) );
		// A border on some screen: its own number, else the greyed one it takes (the preset's), the larger screen's.
		$none = array( '', '', '', '' );
		$this->assertFalse( cmm_box_has( array( 'd' => $none, 't' => $none, 'm' => $none ) ) );
		$this->assertTrue( cmm_box_has( array( 'd' => $none, 't' => $none, 'm' => $none ), array( 0, 0, 1, 0 ) ), 'Lines: the preset’s line.' );
		$this->assertFalse( cmm_box_has( array( 'd' => array( '0', '0', '0', '0' ), 't' => $none, 'm' => $none ), array( 0, 0, 1, 0 ) ), 'Its own 0 over the preset’s.' );
		$this->assertTrue( cmm_box_has( array( 'd' => $none, 't' => $none, 'm' => array( '', '2', '', '' ) ) ) );
	}

	public function test_card_button_as_the_dish_windows() {
		$m = $this->ids['menu'];
		// Nothing set: “Add” alone, as before.
		$html = $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" );
		foreach ( array( 'cmm-dish__qty', 'cmm-dish__cart', 'cmm--bf-' ) as $no ) {
			$this->assertStringNotContainsString( $no, $html, $no );
		}
		// − 1 + before “Add” (from its least), “Cart” after it, the width on the screens chosen.
		$this->settings( array( 'card_qty' => 1, 'cart_enabled' => 1, 'cart_card_button' => 1, 'card_btn_full' => array( 'd' => 0, 't' => 1, 'm' => '' ) ) );
		$html = $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" );
		$this->assertMatchesRegularExpression( '#<div class="cmm-stepper cmm-dish__qty"><button type="button" class="cmm-step" data-card-q="-1"[^>]*>.*?<input type="number" class="cmm-input" min="1" step="1" value="1"#s', $html );
		$this->assertMatchesRegularExpression( '#cmm-dish__qty">.*?</div><button type="button" class="cmm-btn cmm-btn--primary cmm-add"#s', $html, '− 1 + before “Add”.' );
		$this->assertStringContainsString( 'cmm--bf-t cmm--bf-m', $html, 'An empty phone: as the tablet.' );
		$this->assertStringNotContainsString( 'cmm--bf-d', $html );
		if ( CMM_Cart::active() ) {
			$this->assertMatchesRegularExpression( '#<button type="button" class="cmm-btn cmm-dish__cart" data-cmm-open><span class="cmm-dish__cartico" aria-hidden="true"><svg #', $html );
			$this->settings( array( 'card_cart_icon' => 0 ) );
			$this->assertStringContainsString( 'class="cmm-btn cmm-dish__cart" data-cmm-open>Cart</button>', $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" ) );
		}
		// With the round “+” on the photo: no text button, so none of it (a dish without a photo: “Add” alone).
		$this->settings( array( 'list_plus' => 1 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\" layout=\"list\"]" );
		foreach ( array( 'cmm-dish__qty', 'cmm-dish__cart', 'cmm--bf-' ) as $no ) {
			$this->assertStringNotContainsString( $no, $html, 'With the “+”: ' . $no );
		}
		$s = CMM_Admin::sanitize_settings( array( 'card_qty' => '1', 'card_btn_full' => array( 'd' => '1', 't' => '0', 'm' => '' ) ) );
		$this->assertSame( array( 1, 0, 0, array( 'd' => 'full', 't' => 'auto', 'm' => '' ) ), array( $s['card_qty'], $s['cart_card_button'], $s['card_cart_icon'], $s['card_btn_full'] ), 'The width now a list, as the dish window’s; the switches from before kept.' );
	}

	public function test_dish_window_cart_button_icon() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal', 'cart_enabled' => 1, 'cart_dm_button' => 1 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		if ( false === strpos( $html, 'data-dm-cart=' ) ) {
			$this->markTestSkipped( 'The cart is not on in this setup.' );
		}
		// On by default: the cart icon of the website (the standard one: its SVG).
		$this->assertMatchesRegularExpression( '/data-dm-cart-icon="&lt;svg [^"]+"/', $html );
		// Off: the text only.
		$this->settings( array( 'dm_cart_icon' => 0 ) );
		$this->assertStringNotContainsString( 'data-dm-cart-icon=', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->assertSame( array( 1, 0 ), array( CMM_Admin::sanitize_settings( array( 'dm_cart_icon' => '1' ) )['dm_cart_icon'], CMM_Admin::sanitize_settings( array() )['dm_cart_icon'] ) );
	}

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
		// Off: as now, no shadow (the values kept).
		$this->settings( array( 'menuimg_box' => 0 ) );
		$html = $this->sc( "[cmm_menu id=\"$m\"]" );
		$this->assertStringContainsString( '--cmm-mi-bw-d:0px 0px 0px 0px;', $html );
		$this->assertStringNotContainsString( '--cmm-mi-sh', $html );
		$this->assertSame( '2', cmm_settings()['menuimg_border']['d'][0] );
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
		$this->assertSame( array( 1, array( 3, 3, 3, 3 ) ), array( $r['menuimg_box'], $r['menuimg_border']['d'] ) );
		$this->assertArrayNotHasKey( 'menuimg_space', $r );
		// A menu without a picture: none.
		$plain = $this->menu( array( 'name' => 'Plain' ), array( $this->ids['cake'] => null ) );
		$this->assertStringNotContainsString( 'cmm-menu-img', $this->sc( "[cmm_menu id=\"$plain\"]" ) );
		$s = CMM_Admin::sanitize_settings( array( 'menuimg_show' => array( 'd' => '1', 't' => '0', 'm' => '' ), 'menuimg_ratio_w' => array( 'd' => '3' ), 'menuimg_ratio_h' => array( 'd' => '' ) ) );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), $s['menuimg_show'] );
		$this->assertSame( '', $s['menuimg_ratio_w']['d'], 'Both numbers or neither.' );
	}

	public function test_dish_window_on_a_phone() {
		$m = $this->ids['menu'];
		$this->settings( array( 'dish_click' => 'modal' ) );
		$this->assertStringContainsString( 'cmm-dmodal--phone-sheet', $this->sc( "[cmm_menu id=\"$m\"]" ), 'From the bottom: the standard.' );
		foreach ( array( 'center', 'full' ) as $how ) {
			$this->settings( array( 'dm_phone' => $how ) );
			$this->assertStringContainsString( 'cmm-dmodal--phone-' . $how, $this->sc( "[cmm_menu id=\"$m\"]" ) );
			$this->assertSame( $how, CMM_Admin::sanitize_settings( array( 'dm_phone' => $how ) )['dm_phone'] );
		}
		$this->assertSame( 'sheet', CMM_Admin::sanitize_settings( array( 'dm_phone' => 'nope' ) )['dm_phone'] );
	}

	public function test_cart_icon_on_each_screen() {
		// By default: the icon with the number on it, the text only for screen readers, 22px everywhere.
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( '--cmm-icon-d:22px;--cmm-icon-t:22px;--cmm-icon-m:22px;', $icon );
		$this->assertMatchesRegularExpression( '/<span class="cmm-carticon__icon" aria-hidden="true">.*<span class="cmm-carticon__count" hidden><\/span><\/span>/s', $icon );
		$this->assertStringContainsString( '<span class="cmm-carticon__text cmm-sr">', $icon );
		$this->assertStringNotContainsString( 'cmm-carticon__total', $icon );
		// Icon and text with the sum on a computer, the text only with the number after it on a phone, 30px there.
		$this->settings(
			array(
				'cart_icon_view' => array( 'd' => 'both', 't' => '', 'm' => 'text' ),
				'cart_icon_show' => array( 'd' => 'total', 't' => '', 'm' => 'count' ),
				'cart_icon_size' => array( 'd' => '22', 't' => '', 'm' => '30' ),
			)
		);
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( '--cmm-icon-m:30px;', $icon );
		$this->assertStringContainsString( '<span class="cmm-carticon__icon cmm-hide-m" aria-hidden="true">', $icon );
		$this->assertStringContainsString( '<span class="cmm-carticon__text">', $icon, 'The text shows on every screen.' );
		$this->assertStringContainsString( 'cmm-carticon__count--text cmm-hide-d cmm-hide-t" hidden>', $icon, 'The number after the text: on a phone only.' );
		$this->assertStringContainsString( '<span class="cmm-carticon__total cmm-hide-m">', $icon );
		$this->assertStringNotContainsString( '<span class="cmm-carticon__count hidden', $icon );
		// An attribute: every screen.
		$this->assertStringContainsString( '--cmm-icon-d:40px;--cmm-icon-t:40px;--cmm-icon-m:40px;', $this->sc( '[cmm_cart_icon size="40" view="icon" show="none"]' ) );
		// The text's own font: its typography rule.
		$this->settings( array( 'type_carticon_weight' => array( 'd' => '700', 't' => '', 'm' => '' ) ) );
		$this->assertStringContainsString( '.cmm-carticon .cmm-carticon__text{', cmm_type_css() );
	}

	public function test_cart_parts() {
		$this->assertTrue( CMM_Cart::active() );
		$icon = $this->sc( '[cmm_cart_icon]' );
		$this->assertStringContainsString( 'cmm-carticon', $icon );
		foreach ( array( 'text', 'both' ) as $view ) {
			foreach ( array( 'total', 'both', 'none' ) as $show ) {
				$this->settings( array( 'cart_icon_view' => $view, 'cart_icon_show' => $show, 'cart_icon_text' => 'Basket', 'cart_icon_img' => $this->ids['img'] ) );
				$this->assertNotSame( '', $this->sc( '[cmm_cart_icon size="30"]' ) );
			}
		}
		$this->assertStringContainsString( 'cmm-fab--inline', $this->sc( '[cmm_cart_button]' ) );
		$this->assertStringContainsString( 'cmm-fab--float', $this->sc( '[cmm_cart_button float="yes"]' ) );
		$this->assertStringContainsString( 'cmm-cart', $this->sc( '[cmm_cart]' ) );
		$this->settings( array( 'cart_click' => 'page', 'cart_page_id' => self::factory()->post->create( array( 'post_type' => 'page' ) ) ) );
		$this->assertStringContainsString( 'href=', $this->sc( '[cmm_cart_button]' ) );
		$this->assertNotSame( '', CMM_Cart::cart_page_url() );

		$this->assertStringContainsString( 'cmm-carticon', CMM_Cart::menu_item( '<a>x</a>', (object) array( 'title' => '[cmm_cart_icon size="20"]' ) ) );
		$this->assertStringContainsString( 'cmm-fab', CMM_Cart::menu_item( '<a>x</a>', (object) array( 'title' => '[cmm_cart_button]' ) ) );
		$this->assertSame( '<a href="/x">X</a>', CMM_Cart::menu_item( '<a href="/x">X</a>', (object) array( 'title' => 'About' ) ) );
		$this->assertSame( 'x', CMM_Cart::menu_item( 'x', null ) );

		$this->assertArrayNotHasKey( 'img', CMM_Cart::parts() ); // The photos: Look of the cart → Photo of the dish, each screen.
		$this->settings( array( 'cart_show_img' => array( 'd' => 1, 't' => 1, 'm' => 0 ) ) );
		$this->assertStringContainsString( 'cmm-cart--no-img-m', $this->sc( '[cmm_cart]' ) );
		$this->assertStringNotContainsString( 'cmm-cart--no-img ', $this->sc( '[cmm_cart]' ) );
		$this->settings( array( 'cart_show_img' => 0 ) );
		$this->assertStringContainsString( 'cmm-cart--no-img ', $this->sc( '[cmm_cart]' ) );
		$this->assertNotSame( '', CMM_Cart::default_note() );
		$this->assertNotSame( '', CMM_Cart::title() );
		$this->assertNotSame( '', CMM_Cart::note() );
		$this->assertArrayHasKey( 'icon', CMM_Cart::icon_views() );
		$this->assertArrayHasKey( 'count', CMM_Cart::icon_shows() );
		$this->assertNotSame( '', CMM_Cart::icon_text() );
		$this->assertStringContainsString( '<svg', CMM_Cart::svg( 20 ) );

		CMM_Cart::enqueue();
		$this->assertTrue( wp_script_is( 'cmm-cart', 'enqueued' ) );
		$this->assertStringContainsString( '"toast":"1"', wp_scripts()->get_data( 'cmm-cart', 'data' ), 'The message after “Add”: on by default.' );
		// Off (Look of the cart → Behaviour): cart.js shows no message, the button and the cart icon do.
		$this->settings( array( 'cart_toast' => 0 ) );
		wp_deregister_script( 'cmm-cart' );
		CMM_Cart::enqueue();
		$this->assertStringContainsString( '"toast":"0"', wp_scripts()->get_data( 'cmm-cart', 'data' ) );
		ob_start();
		CMM_Cart::footer();
		$this->assertStringContainsString( 'cmm-cart', ob_get_clean() );
	}

	public function test_cart_order_step_with_the_form_in_the_cart() {
		$form = WPFormsTest::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart', 'cart_click' => 'modal' ) );
		ob_start();
		CMM_Cart::footer();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'cmm-orderstep', $html );
		$this->assertStringContainsString( 'wpforms-form', $html );
		$this->assertStringContainsString( 'cmm-drawer--modal', $html );
	}

	public function test_notes_for_the_administrator_as_pop_ups() {
		$this->assertSame( 100, has_action( 'wp_footer', array( 'CMM_Frontend', 'admin_popups' ) ) );

		// A visitor: nothing.
		ob_start();
		CMM_Frontend::admin_popups();
		$this->assertSame( '', ob_get_clean() );

		// An administrator: the pop-up script, which takes the notes out of the menu.
		$this->as_admin();
		ob_start();
		CMM_Frontend::admin_popups();
		$html = ob_get_clean();
		$this->assertStringContainsString( 'id="cmm-adminpop-js"', $html );
		$this->assertStringContainsString( ".cmm-preview-bar, .cmm-admin-notice", $html );
		$this->assertStringContainsString( '"Only you as an administrator see this"', $html );
		$this->assertStringContainsString( 'sessionStorage', $html );

		// The notes are still printed in the menu (they stay there without JavaScript).
		$menu = $this->menu( array( 'status' => 'draft' ), array( $this->dish() => null ) );
		$this->assertStringContainsString( 'cmm-preview-bar', do_shortcode( '[cmm_menu id="' . $menu . '"]' ) );
	}

	public function test_the_form_in_the_cart_keeps_its_own_style() {
		// Through the shortcode of WPForms (it prints the form's theme), not wpforms_display() alone.
		$form = WPFormsTest::make_form( true );
		$this->settings( array( 'order_form_id' => $form, 'order_form_place' => 'cart' ) );
		add_shortcode(
			'wpforms',
			static function ( $atts ) {
				return '<style id="wpforms-css-vars-' . (int) $atts['id'] . '"></style><form class="wpforms-form"></form>';
			}
		);
		ob_start();
		CMM_Cart::footer();
		$html = ob_get_clean();
		remove_shortcode( 'wpforms' );
		$this->assertStringContainsString( '<style id="wpforms-css-vars-' . $form . '">', $html );
	}

	public function test_no_cart_without_a_menu_that_takes_orders() {
		global $wpdb;
		$wpdb->query( 'UPDATE ' . CMM_DB::t( 'menus' ) . ' SET ordering = 0' ); // phpcs:ignore
		$this->set_static( 'CMM_Cart', 'active', null );
		$this->assertFalse( CMM_Cart::active() );
		CMM_Cart::enqueue();
		ob_start();
		CMM_Cart::footer();
		$this->assertSame( '', ob_get_clean() );
	}

	public function test_wpbakery_element() {
		$this->assertNull( CMM_WPBakery::register(), 'Without WPBakery nothing happens.' );
		require_once __DIR__ . '/stubs-wpbakery.php';
		CMM_WPBakery::register();
		$this->assertSame( 'catalog_commerce', rmm_vc_mapped()['base'] );
	}

	public function test_texts_of_the_owner_are_shown_on_the_website() {
		$key = CMM_Texts::key( 'Your order' );
		CMM_Texts::save( array( $key => ' Basket <b>x</b> ', 'unknown' => 'x', CMM_Texts::key( 'Add' ) => '' ) );
		$this->assertSame( array( $key => 'Basket x' ), CMM_Texts::saved() );
		$this->assertSame( 'Basket x', CMM_Texts::filter( 'Din bestilling', 'Your order' ) );
		$this->assertSame( 'Add', CMM_Texts::filter( 'Add', 'Add' ) );
		$this->set_static( 'CMM_I18n', 'context', 'admin' );
		$this->assertSame( 'Your order', CMM_Texts::filter( 'Your order', 'Your order' ), 'The admin keeps the standard texts.' );
		$this->set_static( 'CMM_I18n', 'context', 'site' );
		$this->assertArrayHasKey( 'cart', CMM_Texts::groups() );

		// The older settings are taken over.
		delete_option( CMM_Texts::OPTION );
		$this->settings( array( 'cart_title' => 'My cart', 'cart_note' => 'Call us' ) );
		$saved = CMM_Texts::saved();
		$this->assertSame( 'My cart', $saved[ $key ] );
		$this->assertContains( 'Call us', $saved );
	}

	public function test_style_of_a_category_switch() {
		// Not chosen yet: on when something is set (as before); off: the design's block, the values kept.
		$set = array( 'catbox_bg' => '#eeeeee', 'catbox_shadow' => 1 );
		$this->settings( array( 'catbox_box' => '' ) + $set );
		$vars = CMM_Frontend::style_vars();
		$this->assertStringContainsString( '--cmm-cb-bg:#eeeeee;', $vars );
		$this->assertStringContainsString( '--cmm-cb-sh:', $vars );
		$this->settings( array( 'catbox_box' => 0 ) + $set );
		$this->assertStringNotContainsString( '--cmm-cb-', CMM_Frontend::style_vars() );
		$this->assertSame( '#eeeeee', cmm_settings()['catbox_bg'], 'Kept for later.' );
		$this->settings( array( 'catbox_box' => 1 ) + $set );
		$this->assertStringContainsString( '--cmm-cb-bg:#eeeeee;', CMM_Frontend::style_vars() );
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
		// Off: as now, the values kept.
		$this->settings( array( 'menubox_box' => 0 ) );
		$this->assertStringNotContainsString( '--cmm-mh-', CMM_Frontend::style_vars() );
		$this->assertSame( '#f5f0e8', cmm_settings()['menubox_bg'] );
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
		// Its style off: the preset's frame (the values set kept).
		$this->settings( array( 'menus_box' => 0, 'menus_border' => array( 'd' => array( 5, 5, 5, 5 ) ) ) );
		$this->assertStringContainsString( '--cmm-tile-bw-d:1px 1px 1px 1px;', $this->sc( '[cmm_menus]' ) );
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
		// The style: off, the standard frame and the standard shadow (the ones set kept); not chosen, an own shadow counts as on.
		$this->settings( array( 'menus_box' => '', 'menus_shadow' => 0 ) );
		$this->assertTrue( cmm_menus_box_on( cmm_settings() ) );
		$this->assertStringContainsString( '--cmm-tile-sh:none;', $this->sc( '[cmm_menus]' ) );
		$this->settings( array( 'menus_box' => 0 ) );
		$this->assertStringNotContainsString( '--cmm-tile-sh:none;', $this->sc( '[cmm_menus]' ), 'Off: the standard shadow.' );
		$this->assertSame( 0, (int) cmm_settings()['menus_shadow'] );
		$this->assertFalse( cmm_menus_box_on( array( 'menus_box' => '' ) + cmm_default_settings() ) );
		// The caption's background: in the style (off: none; not chosen, one set counts as on).
		$this->settings( array( 'menus_box' => 0, 'menus_cap_bg' => '#f3e3c3' ) );
		$this->assertStringNotContainsString( '--cmm-tn-cpbg:', $this->sc( '[cmm_menus]' ) );
		$this->settings( array( 'menus_box' => 1 ) );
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
		// As the menu tabs: off, the look's background (the one set kept); on, their own; the outline preset too.
		$this->settings( array( 'filt_box' => 0, 'filt_bg' => '#ff0000' ) );
		$this->assertStringNotContainsString( '#ff0000', $this->sc( "[cmm_menu id=\"$m\"]" ) );
		$this->settings( array( 'filt_box' => 1 ) );
		$this->assertStringContainsString( '--cmm-tab-bg:#ff0000;', $this->sc( "[cmm_menu id=\"$m\"]" ) );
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
		// Their style (as the menu tabs'): off, the look's background and no shadow (the ones set kept); on, their own.
		$this->settings( array( 'chips_box' => 0, 'chips_bg' => '#ff0000' ) );
		$this->assertStringNotContainsString( '#ff0000', $nav() );
		$this->settings( array( 'chips_box' => 1 ) );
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
