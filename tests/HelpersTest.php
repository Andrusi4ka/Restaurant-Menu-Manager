<?php
/**
 * Helper functions (includes/helpers.php).
 *
 * @package CateringMenuManager
 */

class HelpersTest extends RMM_TestCase {

	public function test_parse_decimal() {
		$this->assertSame( 249.5, cmm_parse_decimal( '249,50' ) );
		$this->assertSame( 1249.0, cmm_parse_decimal( '1 249' ) );
		$this->assertSame( 99.0, cmm_parse_decimal( '99,-' ) );
		$this->assertSame( 120.0, cmm_parse_decimal( '120 kr' ) );
		$this->assertSame( 12.35, cmm_parse_decimal( 12.345 ) );
		$this->assertSame( 7.0, cmm_parse_decimal( 7 ) );
		$this->assertNull( cmm_parse_decimal( null ) );
		$this->assertNull( cmm_parse_decimal( '' ) );
		$this->assertNull( cmm_parse_decimal( 'abc' ) );
		$this->assertNull( cmm_parse_decimal( array( 1 ) ) );
		$this->assertNull( cmm_parse_decimal( INF ) );
	}

	public function test_parse_decimal_is_kept_inside_the_column() {
		$this->assertSame( CMM_MAX_DECIMAL, cmm_parse_decimal( '1e20' ) );
		$this->assertSame( -CMM_MAX_DECIMAL, cmm_parse_decimal( '-999999999999' ) );
	}

	public function test_parse_keys_and_ids() {
		$this->assertSame( array( 'gluten', 'egg' ), cmm_parse_keys( 'gluten,egg,nope,gluten', cmm_allergens() ) );
		$this->assertSame( array( 'vegan' ), cmm_parse_keys( array( 'VEGAN', 'x' ), cmm_diets() ) );
		$this->assertSame( array( 3, 7 ), cmm_parse_ids( '3,7,0,-1,abc,3' ) );
		$this->assertSame( array( 1, 2 ), cmm_parse_ids( array( '1', 2 ) ) );
		$this->assertSame( array(), cmm_parse_ids( null ) );
	}

	public function test_money_formats() {
		$nb = "\u{00A0}";
		$this->assertSame( '1' . $nb . '250' . $nb . 'kr', cmm_money( 1250 ) );
		$this->assertSame( '12,50' . $nb . 'kr', cmm_money( 12.5 ) );
		$this->settings( array( 'currency_position' => 'before', 'currency' => '€', 'decimals' => 2 ) );
		$this->assertSame( '€' . $nb . '5,00', cmm_money( 5 ) );
		$this->settings( array( 'currency_position' => 'dash', 'decimals' => 0 ) );
		$this->assertSame( '5,-', cmm_money( 5 ) );
	}

	public function test_price_label() {
		$this->assertSame( 'Price on request', cmm_price_label( 100, 'request' ) );
		$this->assertSame( 'Price on request', cmm_price_label( null, 'person' ) );
		$this->assertStringContainsString( 'per person', cmm_price_label( 100, 'person' ) );
		$this->assertStringNotContainsString( 'per', cmm_price_label( 100, 'order' ) );
		$this->assertSame( 'person', cmm_unit( 'nope' ) );
		$this->assertSame( 'kg', cmm_unit( 'kg' ) );
	}

	public function test_sanitize_color() {
		$this->assertSame( '#aabbcc', cmm_sanitize_color( '#ABC' ) );
		$this->assertSame( '#112233', cmm_sanitize_color( ' #112233 ' ) );
		$this->assertSame( 'rgba(255,0,0,0.5)', cmm_sanitize_color( 'rgba(300, 0, 0, .5)' ) );
		$this->assertSame( '#ff0000', cmm_sanitize_color( 'rgb(255,0,0)' ) );
		$this->assertSame( '', cmm_sanitize_color( 'red;background:url(x)' ) );
		$this->assertSame( '', cmm_sanitize_color( array( '#fff' ) ) );
	}

	public function test_settings_follow_the_saved_option() {
		$this->assertSame( 'kr', cmm_setting( 'currency' ) );
		$this->settings( array( 'currency' => 'NOK' ) );
		$this->assertSame( 'NOK', cmm_setting( 'currency' ) );
		update_option( 'cmm_settings', 'broken' );
		$this->assertSame( 'kr', cmm_setting( 'currency' ) );
		$this->assertNull( cmm_setting( 'no_such_key' ) );
		$this->assertSame( cmm_default_settings(), cmm_default_settings() );
		$this->assertArrayHasKey( 'chips_style', cmm_default_settings() );
		$this->assertSame( 0, cmm_default_settings()['req_price'] );
	}

	public function test_features_and_required_fields() {
		$this->assertTrue( cmm_feature( 'allergens' ) );
		$this->settings( array( 'feat_allergens' => 0 ) );
		$this->assertFalse( cmm_feature( 'allergens' ) );
		$this->assertTrue( cmm_feature( 'not_a_feature' ) );

		$this->assertContains( 'price', cmm_required_keys() );
		$this->assertContains( 'menu_dishes', cmm_required_keys() );
		$this->assertNotContains( 'name', cmm_required_keys() );

		$this->assertFalse( cmm_required( 'price' ) );
		$this->settings( array( 'req_price' => 1, 'req_image' => 1, 'feat_image' => 0 ) );
		$this->assertTrue( cmm_required( 'price' ) );
		$this->assertFalse( cmm_required( 'image' ), 'A field turned off is never required.' );
	}

	public function test_missing_fields_of_a_dish() {
		$this->settings( array( 'req_price' => 1, 'req_category' => 1, 'req_description' => 1 ) );
		$this->assertSame( array( 'Price', 'Description' ), cmm_missing_fields( 'dish', array( 'name' => 'X', 'description' => '<p> </p>' ) ) );
		$this->category();
		$this->menu();
		$miss = cmm_missing_fields( 'dish', array( 'name' => 'X' ) );
		$this->assertContains( 'Category', $miss );
		// Price on request: no price needed.
		$this->assertNotContains( 'Price', cmm_missing_fields( 'dish', array( 'price_unit' => 'request' ) ) );
	}

	public function test_missing_fields_of_a_menu() {
		$this->settings( array( 'req_menu_desc' => 1, 'req_menu_image' => 1, 'req_menu_dishes' => 1, 'req_menu_complex' => 1 ) );
		$miss = cmm_missing_fields( 'menu', array( 'menu_type' => 'fixed' ) );
		$this->assertSame( array( 'Short text', 'Picture', 'Dishes', 'Price per person' ), $miss );
		$this->assertSame( array(), cmm_missing_fields( 'menu', array( 'description' => 'Hi', 'image_id' => 5, 'items' => array( 1 => null ), 'menu_type' => 'fixed', 'fixed_price' => '300' ) ) );
	}

	public function test_field_tables() {
		$dish = wp_list_pluck( cmm_field_table( 'dish' ), 'key' );
		$menu = wp_list_pluck( cmm_field_table( 'menu' ), 'key' );
		$this->assertSame( 'name', $dish[0] );
		$this->assertSame( 'menu_name', $menu[0] );
		$this->assertContains( 'allergens', $dish );
		$rows = array_column( cmm_field_table( 'dish' ), null, 'key' );
		$this->assertSame( 'lock', $rows['name']['show'] );
		$this->assertSame( 'feat', $rows['image']['show'] );
		$this->assertNotSame( '', $rows['allergens']['note'] );
		// Taken out in 1.0.4, to be added again when needed.
		foreach ( array( 'price_from', 'min_qty', 'price_groups', 'dish_season', 'addons', 'recommend', 'dish_menus', 'price_schedule' ) as $gone ) {
			$this->assertNotContains( $gone, $dish, $gone );
			$this->assertArrayNotHasKey( $gone, cmm_features(), $gone );
		}
		$this->assertSame( array( 'base' ), array_values( array_unique( wp_list_pluck( cmm_field_table( 'dish' ), 'section' ) ) ), 'No “Advanced” section of the dish fields.' );
	}

	public function test_lists_of_choices() {
		$this->assertCount( 14, cmm_allergens() );
		$this->assertCount( 4, cmm_diets() );
		$this->assertFalse( function_exists( 'cmm_badges' ), 'The markers are gone.' );
		// The dish cards' own box: off unless something of it is set (its colours too) or it is switched on.
		$this->assertFalse( cmm_dish_box_on( cmm_default_settings() ) );
		$this->assertTrue( cmm_dish_box_on( array_merge( cmm_default_settings(), array( 'dish_bg_hover' => '#eeeeee' ) ) ) );
		$this->assertTrue( cmm_dish_box_on( array_merge( cmm_default_settings(), array( 'dish_bg' => '#eeeeee', 'dish_box' => 0 ) ) ), 'No switch any more: a value set is on.' );
		$this->assertFalse( cmm_dish_box_on( array_merge( cmm_default_settings(), array( 'dish_box' => '1' ) ) ), 'Nothing set: off.' );
		$this->assertSame( '', CMM_Admin::sanitize_settings( array( 'dish_box' => '1' ) )['dish_box'] );
		$this->assertSame( array( 'dish_box' => '', 'dish_preset' => 'x' ), cmm_dish_box_migrate( array( 'dish_box' => 0, 'dish_bg' => '#eeeeee', 'dish_shadow' => 1, 'dish_preset' => 'x' ) ), 'Saved off before: what was set then is not taken.' );
		$this->assertSame( array( 'dish_box' => '', 'dish_bg' => '#eeeeee' ), cmm_dish_box_migrate( array( 'dish_box' => 1, 'dish_bg' => '#eeeeee' ) ) );
		// Their switch showed the diets too: now the diets' own, as it was (the cards, a complex menu).
		$s = cmm_catimg_migrate( array( 'show_badges' => 0, 'fx_show_badges' => '1', 'dm_show_badges' => 1 ) );
		$this->assertSame( array( 'show_diets' => 0, 'fx_show_diets' => 1 ), $s );
		update_option( 'cmm_settings', array( 'show_badges' => 0 ) );
		$this->assertSame( array( 0, 1 ), array( cmm_settings()['show_diets'], cmm_settings()['fx_show_diets'] ) );
		$saved = CMM_Admin::sanitize_settings( array( 'show_badges' => '1' ) );
		$this->assertSame( 1, $saved['show_diets'] );
		$this->assertArrayNotHasKey( 'show_badges', $saved );
		$this->assertArrayHasKey( 'request', cmm_units() );
		$this->assertArrayHasKey( 'cmm_menu', cmm_shortcodes() );
		$this->assertNotEmpty( cmm_shortcode_options() );
		$this->assertArrayHasKey( 'classic', cmm_designs() );
		$this->assertSame( 'classic', cmm_design() );
		$this->settings( array( 'design' => 'gone' ) );
		$this->assertSame( 'classic', cmm_design() );
		$this->assertArrayHasKey( 'name', cmm_search_fields() );
		foreach ( array( 'cmm_menu_tile_layouts', 'cmm_menu_tile_ratios', 'cmm_grid_styles', 'cmm_list_styles', 'cmm_tab_styles', 'cmm_dm_layouts', 'cmm_fonts', 'cmm_type_elements' ) as $fn ) {
			$this->assertNotEmpty( call_user_func( $fn ), $fn );
		}
	}

	public function test_fonts() {
		$this->assertSame( 'Georgia, "Times New Roman", serif', cmm_font_stack( 'f:georgia' ) );
		$this->assertSame( '', cmm_font_stack( 'inherit' ) );
		$this->assertSame( '', cmm_font_stack( 'f:gone' ) );
		$this->assertSame( 'MyFont, serif', cmm_font_stack( 'MyFont, serif' ) );
		$this->assertStringNotContainsString( ';', cmm_font_stack( 'Evil;}body{color:red' ) );

		$catalog = cmm_google_catalog();
		$this->assertArrayHasKey( 'Roboto', $catalog );
		$s = cmm_settings();
		$s['font_family']  = 'g:Roboto';
		$s['heading_font'] = 'g:Lora';
		$this->assertSame( '"Roboto", sans-serif', cmm_font_stack( 'g:Roboto', $s ) );
		$url = cmm_google_fonts_url( $s );
		$this->assertStringStartsWith( 'https://fonts.googleapis.com/css2?family=Roboto', $url );
		$this->assertStringContainsString( 'family=Lora', $url );
		$this->assertSame( '', cmm_google_fonts_url( cmm_settings() ) );
		$this->assertNull( cmm_google_font( 'f:arial' ) );
		$this->assertNull( cmm_google_font( 'g:No Such Font' ) );
		$s['google_fonts'] = array( 'Saved' => array( 'r', '400' ) );
		$this->assertSame( array( 'Saved', 'r', '400' ), cmm_google_font( 'g:Saved', $s ) );
		$this->assertSame( 'A+B', cmm_google_family_param( array( 'A B', 's', '400' ) ) );
		$this->assertSame( 'A:wght@100..900', cmm_google_family_param( array( 'A', 's', '100..900' ) ) );
		$this->assertSame( 'A:wght@300;700', cmm_google_family_param( array( 'A', 's', '300,700' ) ) );
	}

	public function test_typography_css() {
		// Nothing set: the theme's headings font for the texts set to the headings font; the complex menu's name by default
		// (its sheet: the headings font, 400).
		$this->assertStringContainsString( '.cmm-th .cmm,.cmm-th .cmm-dmodal,.cmm-th .cmm-drawer{--cmm-heading-font:var(--cmm-theme-heading)}', cmm_type_css( cmm_settings() ) );
		$this->assertStringContainsString( '.cmm.cmm--fx-category .cmm-cat__title{font-weight:400;}', cmm_type_css( cmm_settings() ) );
		$this->assertStringContainsString( '.cmm-th .cmm.cmm--fx-category .cmm-cat__title{font-family:var(--cmm-theme-heading)}', cmm_type_css( cmm_settings() ) );
		$this->assertStringNotContainsString( 'font-size', cmm_type_css( cmm_settings() ) );
		$s                     = cmm_settings();
		$s['type_name_size']   = array( 'd' => '20', 't' => '', 'm' => '14' );
		$s['type_name_weight'] = array( 'd' => '700', 't' => '', 'm' => '' );
		$s['type_desc_line']   = array( 'd' => '9', 't' => '', 'm' => '' );
		$s['type_price_font']  = 'heading';
		$s['heading_font']     = 'f:georgia';
		$css                   = cmm_type_css( $s );
		$this->assertStringContainsString( 'font-size:20px', $css );
		$this->assertStringContainsString( 'font-weight:700', $css );
		$this->assertStringContainsString( 'line-height:3', $css, 'A line height is kept between 0.8 and 3.' );
		$this->assertStringContainsString( '@media (max-width:600px){', $css );
		$this->assertStringContainsString( 'Georgia', $css );
		// The dishes' name and text colours: the cards and the window; none set, none.
		$this->assertStringNotContainsString( '.cmm .cmm-dish__name,.cmm-dmodal .cmm-dish__name{color', cmm_type_css( cmm_settings() ) );
		$s['type_name_color'] = '#112233';
		$s['type_desc_color'] = 'nonsense';
		$css                  = cmm_type_css( $s );
		$this->assertStringContainsString( '.cmm .cmm-dish__name,.cmm-dmodal .cmm-dish__name{color:#112233}', $css );
		$this->assertStringNotContainsString( 'cmm-dish__ingr', $css );
		$saved = CMM_Admin::sanitize_settings( array( 'type_name_color' => '#abcdef', 'type_desc_color' => 'red; x' ) );
		$this->assertSame( array( '#abcdef', '' ), array( $saved['type_name_color'], $saved['type_desc_color'] ) );
		$this->assertSame( '', cmm_type_value( 'weight', '950' ) );
		$this->assertSame( '80', cmm_type_value( 'size', '500' ) );
		$this->assertSame( '', cmm_type_value( 'size', 'big' ) );
	}

	public function test_boxes_and_screens() {
		$box = cmm_box_value( 5, 10 );
		$this->assertSame( array( 5, 5, 5, 5 ), $box['d'] );
		$this->assertSame( array( '', '', '', '' ), $box['t'] );
		$box = cmm_box_value( array( 'd' => array( 99, 'x', '', -3 ) ), 10 );
		$this->assertSame( array( 10, '', '', 0 ), $box['d'] );
		$res = cmm_box_resolved( cmm_box_value( array( 'd' => array( 1, 2, 3, 4 ), 't' => array( '', 9, '', '' ) ), 50 ), 0 );
		$this->assertSame( array( 1, 9, 3, 4 ), $res['m'] );
		$this->assertSame( array( '%', 'px', 'px', 'px' ), cmm_box_units( array( '%', 'em' ) ) );
		$this->assertSame( array( '%', '%', '%', '%' ), cmm_box_units( '%' ) );
		$clamped = cmm_box_clamp( array( 'd' => array( 80, 80, '', 80 ) ), array( '%', 'px', '%', 'px' ), 50 );
		$this->assertSame( array( 50, 80, '', 80 ), $clamped['d'] );
		$this->assertSame( array( 'd' => 'a', 't' => 'a', 'm' => 'b' ), cmm_dev_chain( array( 'd' => 'a', 't' => '', 'm' => 'b' ) ) );
		$this->assertSame( array( 'd' => 'x', 't' => '', 'm' => '' ), cmm_dev_values( 'x' ) );
		$this->assertSame( array( '7', true ), cmm_dev_chain_look( array( 'd' => '7' ), array( 'd' => 1, 't' => 2, 'm' => 3 ) )['m'] );
		$this->assertSame( array( '2', false ), cmm_dev_chain_look( '', array( 'd' => 1, 't' => 2, 'm' => 3 ) )['t'] );
		$s = cmm_settings();
		$this->assertCount( 3, cmm_menus_radius( $s ) );
		$this->assertCount( 3, cmm_tab_box( $s, 'padding' ) );
		$this->assertCount( 3, cmm_look_box( $s, 'search', 'radius', cmm_search_look() ) );
	}

	public function test_long_categories() {
		$s = cmm_settings();
		$this->assertSame( array( '4', '6', '8', '12', '16', '20' ), cmm_more_counts() );
		$this->assertNull( cmm_more_view( '', $s ), 'Off by default.' );
		$this->assertSame( array( 'd' => 5, 't' => 5, 'm' => 5 ), cmm_more_view( '5', $s ), 'more="5": that many on every screen, even when off.' );
		$this->assertSame( array( 'd' => 200, 't' => 200, 'm' => 200 ), cmm_more_view( '9999', $s ), 'At most 200.' );

		$s['more_on']    = 1;
		$s['more_count'] = array( 'd' => '12', 't' => '', 'm' => '4' );
		$this->assertSame( array( 'd' => 12, 't' => 12, 'm' => 4 ), cmm_more_view( '', $s ), 'The tablet empty: as the computer.' );
		$this->assertNull( cmm_more_view( 'no', $s ), 'more="no": every dish.' );
		$this->assertSame( array( 'd' => 12, 't' => 12, 'm' => 4 ), cmm_more_view( '-3', $s ), 'Not a number: as the settings.' );
		$this->assertSame( array( 'd' => 12, 't' => 12, 'm' => 4 ), cmm_more_view( '0', $s ), 'Zero: as the settings.' );
	}

	public function test_looks() {
		$s = cmm_settings();
		$this->assertSame( 'grid', cmm_dish_look_key( $s, 'grid' ) );
		$s['grid_text'] = 'photo';
		$this->assertSame( 'grid_overlay', cmm_dish_look_key( $s, 'grid' ), 'The text on the photo.' );
		$this->assertSame( array( 'classic' ), array_keys( cmm_grid_styles() ) );
		// The styles from before: Text over the photo = Classic on the photo, Minimal and Horizontal = Classic.
		$this->assertSame( array( 'grid_style' => 'classic', 'grid_text' => 'photo' ), cmm_grid_migrate( array( 'grid_style' => 'overlay' ) ) );
		$this->assertSame( array( 'grid_style' => 'classic' ), cmm_grid_migrate( array( 'grid_style' => 'minimal' ) ) );
		$this->assertSame( array( 'grid_style' => 'classic' ), cmm_grid_migrate( array( 'grid_style' => 'horizontal' ) ) );
		$this->assertSame( array( 'grid_cols' => array( 'd' => '', 't' => 'auto' ) ), cmm_grid_migrate( array( 'grid_cols' => array( 'd' => 'auto', 't' => 'auto' ) ) ) );
		// Default (''): the preset's; a choice of its own wins.
		$s['grid_text']  = '';
		$s['grid_shade'] = '';
		$this->assertSame( array( 'below', 'gradient' ), array( cmm_dish_pick( $s, 'grid_text' ), cmm_dish_pick( $s, 'grid_shade' ) ) );
		$this->assertFalse( cmm_grid_on_photo( $s ) );
		$s['grid_shade']  = 'none';
		$s['dish_preset'] = 'nope';
		$this->assertSame( array( 'none', 'below' ), array( cmm_dish_pick( $s, 'grid_shade' ), cmm_dish_pick( $s, 'grid_text' ) ), 'An unknown preset: Classic.' );
		$this->assertSame( array( 'classic', 'overlay', 'minimal', 'compact' ), array_keys( cmm_dish_presets() ) );
		foreach ( cmm_dish_presets() as $k => $p ) {
			foreach ( array( 'label', 'values', 'cols', 'gap', 'ratio', 'padding', 'radius', 'type' ) as $part ) {
				$this->assertArrayHasKey( $part, $p, "$k: $part" );
			}
		}
		$m = array( 'dish_preset' => 'minimal', 'default_layout' => 'grid' ) + $s;
		$this->assertSame( array( 12, 0, 0, 0 ), cmm_dish_looks( $m )['grid']['padding'] );
		$this->assertSame( array( 0, 0, 0, 0 ), cmm_dish_looks( $m )['grid']['radius'] );
		$this->assertSame( 17, cmm_dish_type_preset( $m )['name']['size']['d'] );
		// The photo's corners by Default: a grid's 0 (Minimal: Basics'), a list's Basics' less 2.
		$this->assertSame( array( 'd' => 10, 't' => 10, 'm' => 10 ), cmm_dish_img_radius_look( array( 'radius' => 10 ) + $m ) );
		$this->assertSame( 0, cmm_dish_img_radius_look( array( 'radius' => 10, 'dish_preset' => 'classic', 'default_layout' => 'grid' ) )['d'] );
		$this->assertSame( 8, cmm_dish_img_radius_look( array( 'radius' => 10, 'default_layout' => 'list' ) )['m'] );
		// A list: its style's type; the presets the styles, their choices Default left / right.
		$this->assertSame( array_keys( cmm_list_styles() ), array_keys( cmm_list_presets() ) );
		$this->assertSame( 16, cmm_dish_type_preset( array( 'default_layout' => 'list', 'list_style' => 'compact' ) )['name']['size']['d'] );
		$this->assertSame( array( 'list_img_pos' => 'left', 'list_price' => 'right' ), cmm_list_presets()['menu']['values'] );
		$this->assertSame( array( '', '' ), array( cmm_default_settings()['list_img_pos'], cmm_default_settings()['list_price'] ) );
		// The dots never switched (not sent): unchosen, as the preset; switched: as set.
		$this->assertSame( array( 'd' => '', 't' => '', 'm' => '' ), CMM_Admin::sanitize_settings( array() )['list_leader'] );
		$this->assertSame( array( 'd' => 1, 't' => 0, 'm' => 0 ), CMM_Admin::sanitize_settings( array( 'list_leader' => array( 'd' => '1', 't' => '0', 'm' => '0' ) ) )['list_leader'] );
		$this->assertSame( 'photo', cmm_dish_pick( array( 'dish_preset' => 'overlay', 'grid_text' => '' ), 'grid_text' ), 'Text over the photo: on the photo by Default.' );
		$this->assertSame( 'below', cmm_dish_pick( array( 'dish_preset' => 'overlay', 'grid_text' => 'below' ), 'grid_text' ), 'A choice of its own wins.' );
		// The grid's padding: its text's (on the photo with room for the gradient above).
		$this->assertSame( array( 14, 16, 16, 16 ), cmm_dish_looks( $s )['grid']['padding'] );
		$this->assertSame( array( 56, 16, 16, 16 ), cmm_dish_looks( $s )['grid_overlay']['padding'] );
		$this->assertSame( 'list', cmm_dish_look_key( $s, 'list' ) );
		$this->assertSame( 'lines', cmm_dish_look_key( $s, 'compact' ) );
		$s['list_style'] = 'menu';
		$this->assertSame( 'list_menu', cmm_dish_look_key( $s, 'list' ) );
		$this->assertArrayHasKey( 'grid', cmm_dish_looks( $s ) );
		$this->assertArrayHasKey( 'card', cmm_fx_looks( $s ) );
		$this->assertSame( 'category', cmm_fx_layout( array( 'fx_layout' => 'card' ) ), 'No presets: one block.' );
		$this->assertArrayHasKey( 'panel', cmm_dm_looks( $s ) );
		$this->assertSame( 'side', cmm_dm_layout( array( 'dm_layout' => 'side' ) ) );
		// “Text only” from before: the classic window without the photo, as narrow as it was.
		$this->assertSame( array( 'classic', 'side', 'panel' ), array_keys( cmm_dm_layouts() ) );
		$this->assertSame( array( 'dm_layout' => 'classic', 'dm_width' => array( 'd' => '520', 't' => '', 'm' => '' ), 'dm_show_images' => 0 ), cmm_dm_migrate( array( 'dm_layout' => 'text', 'dm_width' => '' ) ) );
		$this->assertSame( 700, cmm_dm_migrate( array( 'dm_layout' => 'text', 'dm_width' => 700 ) )['dm_width'] );
		$this->assertSame( array( 'd' => '', 't' => '600', 'm' => '' ), cmm_dm_migrate( array( 'dm_layout' => 'side', 'dm_width' => array( 'd' => '', 't' => '600', 'm' => '' ) ) )['dm_width'] );
		$this->assertSame( array( 'dm_layout' => 'side' ), cmm_dm_migrate( array( 'dm_layout' => 'side' ) ) );
		// The window's text colour from before: the name's and the text's where they have none (their own kept).
		$this->assertSame( array( 'dm_name_color' => '#111111', 'dm_text_color' => '#222222' ), cmm_dm_migrate( array( 'dm_color' => '#222222', 'dm_name_color' => '#111111', 'dm_text_color' => '' ) ) );
		$this->assertSame( array(), cmm_dm_migrate( array( 'dm_color' => '' ) ) );
		update_option( 'cmm_settings', array( 'dm_layout' => 'text', 'dm_show_images' => 1 ) );
		$this->assertSame( array( 'classic', 0 ), array( cmm_settings()['dm_layout'], cmm_settings()['dm_show_images'] ) );
		$this->assertSame( array( 'classic', array( 'd' => 0, 't' => 0, 'm' => 0 ) ), array_values( array_intersect_key( CMM_Admin::sanitize_settings( array( 'dm_layout' => 'text', 'dm_show_images' => '1' ) ), array_flip( array( 'dm_layout', 'dm_show_images' ) ) ) ) );
		$this->assertSame( 64, cmm_list_looks( 'menu' )['img']['d'] );
		// The grid pictures' proportions on each screen: empty, the larger screen's; none set: the preset's.
		$this->assertSame( array( 'd' => '4 / 3', 't' => '4 / 3', 'm' => '4 / 3' ), cmm_grid_ratio_css( cmm_default_settings() ) );
		$this->assertSame( array( 'd' => '16 / 9', 't' => '16 / 9', 'm' => '16 / 9' ), cmm_grid_ratio_css( array( 'dish_preset' => 'compact' ) + cmm_default_settings() ) );
		$this->assertSame( array( 'd' => '4 / 3', 't' => '4 / 3', 'm' => '1 / 1' ), cmm_grid_ratio_css( array( 'grid_ratio_w' => array( 'd' => 4, 't' => '', 'm' => 1 ), 'grid_ratio_h' => array( 'd' => 3, 't' => '', 'm' => 1 ) ) ) );
		$this->assertSame( array( 'd' => '4 / 3', 't' => '50 / 9', 'm' => '50 / 9' ), cmm_grid_ratio_css( array( 'grid_ratio_w' => array( 'd' => 5, 't' => 99, 'm' => '' ), 'grid_ratio_h' => array( 'd' => '', 't' => 9, 'm' => '' ) ) ) );
		// From before: one ratio for all screens (of a list or “own”), now the computer's.
		$pairs = static function ( $s ) {
			$s = cmm_catimg_migrate( $s );
			return array( $s['grid_ratio_w'], $s['grid_ratio_h'], array_key_exists( 'grid_ratio', $s ) );
		};
		$this->assertSame( array( array( 'd' => '16', 't' => '', 'm' => '' ), array( 'd' => '9', 't' => '', 'm' => '' ), false ), $pairs( array( 'grid_ratio' => '16/9', 'grid_ratio_w' => 4, 'grid_ratio_h' => 3 ) ) );
		$this->assertSame( array( array( 'd' => '50', 't' => '', 'm' => '' ), array( 'd' => '1', 't' => '', 'm' => '' ), false ), $pairs( array( 'grid_ratio' => 'custom', 'grid_ratio_w' => 99, 'grid_ratio_h' => 0 ) ) );
		$this->assertSame( array( array( 'd' => '', 't' => '', 'm' => '' ), array( 'd' => '', 't' => '', 'm' => '' ), false ), $pairs( array( 'grid_ratio' => '', 'grid_ratio_w' => 4, 'grid_ratio_h' => 3 ) ) );
		update_option( 'cmm_settings', array( 'grid_ratio' => '3/2', 'grid_ratio_w' => 4, 'grid_ratio_h' => 3 ) );
		$this->assertSame( array( 'd' => '3 / 2', 't' => '3 / 2', 'm' => '3 / 2' ), cmm_grid_ratio_css( cmm_settings() ) );
		$saved = CMM_Admin::sanitize_settings( array( 'grid_ratio_w' => array( 'd' => '7', 't' => '2', 'm' => '' ), 'grid_ratio_h' => array( 'd' => '5', 't' => '', 'm' => '' ) ) );
		$this->assertSame( array( array( 'd' => '7', 't' => '', 'm' => '' ), array( 'd' => '5', 't' => '', 'm' => '' ) ), array( $saved['grid_ratio_w'], $saved['grid_ratio_h'] ) );
	}

	public function test_shadows_and_tab_colours() {
		$s = cmm_settings();
		$css = cmm_shadow_css( $s, 'menus' );
		// The standard: a soft shadow, a stronger one on hover.
		$this->assertSame( '0px 2px 5px 0px rgba(0,0,0,0.1)', $css['normal'] );
		$this->assertSame( '0px 2px 5px 0px rgba(0,0,0,0.31)', $css['hover'] );
		$this->assertSame( '0px 2px 5px 0px rgba(0,0,0,0.31)', $css['active'], 'The chosen one stronger.' );
		$s['menus_shadow_mode_hover'] = '';
		$this->assertSame( $css['normal'], cmm_shadow_css( $s, 'menus' )['hover'] );
		$s['menus_shadow_mode_hover']  = 'none';
		$s['menus_shadow_mode_active'] = 'own';
		$s['menus_shadow_y_active']    = '2';
		$s['menus_shadow_color_active'] = '#ff0000';
		$css = cmm_shadow_css( $s, 'menus' );
		$this->assertSame( 'none', $css['hover'] );
		$this->assertSame( '0px 2px 5px 0px #ff0000', $css['active'], 'Own: its own numbers and colour (the blur: the standard 5).' );
		$s['menus_shadow'] = 0;
		$this->assertSame( 'none', cmm_shadow_css( $s, 'menus' )['normal'] );
		$s['menus_shadow_color']   = '#000000';
		$s['menus_shadow_opacity'] = 10;
		$this->assertSame( 'rgba(0,0,0,0.1)', cmm_shadow_color( $s ) );

		$t = cmm_settings();
		$colors = cmm_tab_colors( $t );
		$this->assertSame( 'var(--cmm-accent)', $colors['active']['bg'] );
		$t['tabs_bg_hover'] = '#123456';
		$this->assertSame( '#123456', cmm_tab_colors( $t, false )['hover']['bg'] );
		// The menu and category tabs and the filter buttons: the same five presets.
		$this->assertSame( array( 'pill', 'buttons', 'underline', 'segmented', 'outline' ), array_keys( cmm_tab_styles( 'tabs' ) ) );
		$this->assertSame( array_keys( cmm_tab_styles( 'tabs' ) ), array_keys( cmm_tab_styles( 'chips' ) ) );
		$this->assertSame( array_keys( cmm_tab_styles( 'tabs' ) ), array_keys( cmm_tab_styles( 'filt' ) ) );
		$this->assertSame( array_keys( cmm_tab_styles( 'filt' ) ), array_keys( cmm_tab_styles() ) );
		$t['tabs_style'] = 'underline';
		$this->assertSame( 'underline', cmm_tab_style( $t )['key'] );
		$this->assertSame( 'transparent', cmm_tab_colors( $t )['normal']['bg'] );
		$t['tabs_style'] = 'outline';
		$this->assertSame( array( 0, 0, 0, 0 ), cmm_tab_style( $t )['radius'] );
		$this->assertSame( array( 'transparent', 'var(--cmm-accent)', 'var(--cmm-accent)' ), array( cmm_tab_colors( $t )['active']['bg'], cmm_tab_colors( $t )['active']['color'], cmm_tab_colors( $t )['active']['bcolor'] ) );
		$this->assertSame( 'outline', cmm_tab_style( cmm_chips_view( array_merge( cmm_settings(), array( 'chips_style' => 'outline' ) ) ) )['key'], 'The category tabs: the outline too.' );
		$this->assertSame( 'outline', cmm_tab_style( cmm_chips_view( array_merge( cmm_settings(), array( 'filt_style' => 'outline' ) ), 'filt' ) )['key'], 'The filter buttons: the outline too.' );
		// The category tabs' and the filter buttons' style, as the menu tabs': a background or a shadow set counts as on.
		$this->assertTrue( cmm_tabs_box_on( cmm_chips_view( array_merge( cmm_default_settings(), array( 'chips_box' => '', 'chips_bg' => '#ff0000' ) ) ) ) );
		$this->assertTrue( cmm_tabs_box_on( cmm_chips_view( array_merge( cmm_default_settings(), array( 'filt_box' => '', 'filt_bg' => '#ff0000' ) ), 'filt' ) ) );
		$this->assertTrue( cmm_tabs_box_on( cmm_chips_view( array_merge( cmm_default_settings(), array( 'filt_box' => 0, 'filt_bg' => '#ff0000' ) ), 'filt' ) ), 'No switch any more: a value set is on.' );
		$this->assertSame( array( 'filt_box' => '', 'filt_style' => 'outline' ), cmm_chips_box_migrate( array( 'filt_box' => 0, 'filt_bg' => '#ff0000', 'filt_style' => 'outline' ) ), 'Saved off before: what was set then is not taken.' );
		$u = cmm_chips_view( array_merge( cmm_settings(), array( 'chips_style' => 'underline' ) ) );
		$this->assertSame( 'underline', cmm_tab_style( $u )['key'] );
		$this->assertSame( 'transparent', cmm_tab_colors( $u )['normal']['bg'] );
		$t['tabs_style'] = 'gone';
		$this->assertSame( 'pill', cmm_tab_style( $t )['key'] );

		$c = cmm_settings();
		$c['chips_style'] = 'buttons';
		$this->assertSame( 'buttons', cmm_chips_view( $c )['tabs_style'] );
	}

	public function test_icons() {
		$this->assertStringStartsWith( '<svg class="cmm-ico"', cmm_filter_icon( 'gluten' ) );
		$this->assertSame( '', cmm_filter_icon( 'nope' ) );
		$this->settings( array( 'icon_mode' => array( 'egg' => 'none', 'fisk' => 'own' ), 'icon_img' => array( 'fisk' => $this->image() ) ) );
		$this->assertSame( '', cmm_filter_icon( 'egg' ) );
		$this->assertStringContainsString( '<img class="cmm-ico cmm-ico--img"', cmm_filter_icon( 'fisk' ) );
		$this->assertSame( '<span class="cmm-ilabel__text">Egg &amp; co</span>', cmm_icon_label( 'egg', 'Egg & co', 'both' ) );
		$this->assertStringContainsString( 'cmm-sr', cmm_icon_label( 'gluten', 'Gluten', 'icon' ) );
		$this->assertStringContainsString( 'cmm-ilabel__text', cmm_icon_label( 'gluten', 'Gluten', 'both' ) );
		$this->assertCount( 18, cmm_icon_svgs() );
	}

	public function test_text_helpers() {
		$this->assertSame( 'æøå soup', cmm_search_key( "  <b>ÆØÅ</b>\n Soup " ) );
		$rich = cmm_kses_rich( ' <p>Hi</p><script>x</script> ' ); // What is left of the script depends on the WordPress version.
		$this->assertStringStartsWith( '<p>Hi</p>', $rich );
		$this->assertStringNotContainsString( '<script', $rich );
		$this->assertStringContainsString( '<p>Line</p>', cmm_rich_html( 'Line' ) );
		$this->assertSame( 'Hello', cmm_t( 'Hello', 'x' ) );
		$this->assertSame( '', cmm_t( '', 'x' ) );
		cmm_register_string( 'x', 'y' );
		$this->assertMatchesRegularExpression( '/^\d+\.\d+\.\d+\.\d+$/', cmm_asset_ver( 'front.js' ) );
		$this->assertSame( CMM_VERSION, cmm_asset_ver( 'no-such-file.js' ) );
	}

	public function test_capabilities() {
		$this->assertFalse( cmm_can_manage() );
		$this->as_manager();
		$this->assertTrue( cmm_can_manage() );
		$this->assertFalse( cmm_can_manage_settings() );
		$this->as_admin();
		$this->assertTrue( cmm_can_manage_settings() );
	}

	public function test_palette_and_editor() {
		$palette = cmm_palette();
		$this->assertSame( '#ffffff', end( $palette )['color'] );
		$this->assertSame( count( $palette ), count( array_unique( wp_list_pluck( $palette, 'color' ) ) ) );
		$js = cmm_editor_tinymce();
		$this->assertIsArray( $js['textcolor_map'] );
		$this->assertIsArray( $js['external_plugins'] );
		$this->assertStringContainsString( 'cmmmedia', $js['toolbar2'] );
	}

	public function test_woodmart_colours_in_the_palette() {
		$this->assertSame( array( '#e84b3a', '#aabbcc', '#ffffff', '' ), array( cmm_css_color_hex( 'rgb(232, 75, 58)' ), cmm_css_color_hex( '#abc' ), cmm_css_color_hex( 'rgba(255,255,255,.5)' ), cmm_css_color_hex( 'red' ) ) );
		// Not Woodmart: none of its colours.
		update_option( 'xts-woodmart-options', array( 'primary-color' => array( 'idle' => 'rgb(232,75,58)' ) ) );
		$this->assertNotContains( '#e84b3a', wp_list_pluck( cmm_palette(), 'color' ) );
		// Woodmart: its primary, secondary and link colours first (copied, as #hex), then the greys.
		$theme = static function () {
			return 'woodmart';
		};
		add_filter( 'template', $theme );
		update_option( 'xts-woodmart-options', array( 'primary-color' => array( 'idle' => 'rgb(232,75,58)' ), 'secondary-color' => array( 'idle' => '#FBE6E2' ), 'link-color' => array( 'idle' => '#333', 'hover' => '#242424' ) ) );
		$palette = cmm_palette();
		remove_filter( 'template', $theme );
		$this->assertSame( array( '#e84b3a', '#fbe6e2', '#333333' ), array_slice( wp_list_pluck( $palette, 'color' ), 0, 3 ) );
		$this->assertSame( 'Theme primary colour', $palette[0]['name'] );
		// Its options missing: only the greys.
		add_filter( 'template', $theme );
		delete_option( 'xts-woodmart-options' );
		$this->assertSame( '#000000', cmm_palette()[0]['color'] );
		remove_filter( 'template', $theme );
	}
}
