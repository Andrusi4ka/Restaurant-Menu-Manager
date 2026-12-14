<?php
/**
 * Settings of the category pictures; the forms: nonce, capability, the menu actions, backup (CMM_Admin).
 *
 * @package CateringMenuManager
 */

class AdminFormsTest extends RMM_Admin_TestCase {

	public function test_category_pictures_settings() {
		// The defaults: as the menus; the pictures' own settings the same as the menu pictures' (their preset, Placement and
		// Kind Default, the frame empty: the preset's).
		$d = cmm_default_settings();
		$this->assertSame( 'menus', $d['cat_view'] );
		foreach ( cmm_picture_keys() as $k ) {
			$this->assertSame( $d[ $k ], $d[ 'cats_' . substr( $k, 6 ) ], $k );
		}
		$this->assertSame( array( 'below', '', '', 'below', '', '' ), array( $d['menus_preset'], $d['menus_tile'], $d['menus_shade'], $d['cats_preset'], $d['cats_tile'], $d['cats_shade'] ) );
		$this->assertSame( array( array( '', '', '', '' ), array( '', '', '', '' ), '', '' ), array( $d['menus_padding']['d'], $d['cats_padding']['d'], $d['menus_border_color'], $d['cats_border_color'] ) );
		$this->assertNotContains( 'menus_nav', cmm_picture_keys() );

		// On the settings page: the choice, and the pictures' cards with their own names (hidden for buttons).
		$html = $this->out( array( 'CMM_Admin', 'page_settings' ) );
		$this->assertStringContainsString( '<input type="radio" class="cmm-cat-view" name="s[cat_view]" value="images"', $html );
		$this->assertStringContainsString( '<div id="cmm-cats-own" hidden>', $html );
		foreach ( array( 'cats_tile', 'cats_ratio_w', 'cats_ratio_h', 'cats_shadow', 'cats_all_img', 'cats_name_color', 'cats_row][d', 'menus_row][d' ) as $name ) {
			$this->assertStringContainsString( 'name="s[' . $name . ']', $html, $name );
		}
		$this->assertStringContainsString( 'id="cmm-cats-ratio-w"', $html );
		$this->assertStringContainsString( 'data-prefix="cats"', $html );
		// The menus' own cards are still there once, with their names.
		$this->assertSame( 1, substr_count( $html, 'id="cmm-menus-ratio-w"' ) );
		$this->assertSame( 1, substr_count( $html, 'id="cmm-cats-ratio-w"' ) );

		$save = function ( $values, $copy = false ) {
			$_POST                = array( 's' => $values );
			if ( $copy ) {
				$_POST['cats_copy'] = '1';
			}
			$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
			$this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
			return get_option( 'cmm_settings' );
		};
		$s = $save(
			array(
				'cat_view'      => 'images',
				'cats_tile'     => 'pill',
				'cats_cols'     => array( 'd' => '9', 't' => '2', 'm' => '1' ),
				'cats_ratio'    => 'nope',
				'cats_row'      => array( 'd' => 'row', 't' => 'x', 'm' => 'grid' ),
				'menus_tile'    => 'badge',
				'menus_row'     => array( 'd' => 'x', 't' => 'row', 'm' => '' ),
			)
		);
		$this->assertSame( 'images', $s['cat_view'] );
		// The white pill and the coloured box from before (a backup): the name on the picture with their look.
		$this->assertSame( array( 'bottom', 'bottom' ), array( $s['cats_tile'], $s['menus_tile'] ), 'Both: the name on the picture.' );
		$this->assertSame( array( 'flat', 'none' ), array( $s['cats_shade'], $s['menus_shade'] ) );
		$this->assertSame( array( '#ffffff', 'round', 'center' ), array( $s['cats_name_bg'], $s['cats_name_corners'], $s['cats_cap_valign'] ) );
		$this->assertSame( array( 'rgba(0,0,0,0.55)', '#ffffff' ), array( $s['menus_count_bg'], $s['menus_name_color'] ) );
		$this->assertSame( 'uppercase', $s['menus_name_transform']['d'] );
		$this->assertSame( array( 'd' => 6, 't' => 2, 'm' => 1 ), $s['cats_cols'], 'At most 6 columns.' );
		$this->assertSame( 'auto', $s['cats_ratio'] );
		$this->assertSame( array( 'd' => 'row', 't' => '', 'm' => 'grid' ), $s['cats_row'] );
		$this->assertSame( array( 'd' => 'grid', 't' => 'row', 'm' => '' ), $s['menus_row'], 'The menu pictures too: a grid or one row on each screen.' );
		$this->assertArrayNotHasKey( 'cats_hide_img', $s );

		// No copying from the menu pictures any more: each keeps its own.
		$s = $save( array( 'cat_view' => 'buttons', 'menus_tile' => 'above', 'cats_tile' => 'bottom', 'cats_shade' => 'flat', 'menus_shade' => 'nope' ), true );
		$this->assertSame( array( 'flat', 'flat' ), array( $s['cats_shade'], $s['menus_shade'] ) );
		// The overlay's switch: off, none; on, the kind chosen; the name on the picture from before it (no switch, no kind): its gradient.
		$pic = static function ( $in ) {
			return CMM_Admin::sanitize_settings( $in + array( 'menus_tile' => 'bottom' ) )['menus_shade'];
		};
		$this->assertSame( 'none', $pic( array( 'menus_shade_on' => '0', 'menus_shade' => 'flat' ) ) );
		$this->assertSame( 'gradient', $pic( array( 'menus_shade_on' => '1', 'menus_shade' => 'gradient' ) ) );
		$this->assertSame( 'flat', $pic( array( 'menus_shade_on' => '1', 'menus_shade' => 'flat' ) ) );
		$this->assertSame( 'gradient', $pic( array() ) );
		// Dish cards → Text and photo: the place and the overlay's kind (gradient by default), the whole photo's colours.
		$g = CMM_Admin::sanitize_settings( array( 'grid_style' => 'minimal', 'grid_text' => 'photo', 'grid_shade' => 'none', 'grid_overlay' => '50', 'grid_overlay_hover' => '#ff0000' ) );
		$this->assertSame( array( 'classic', 'photo', 'none', 'rgba(0,0,0,0.5)', '#ff0000' ), array( $g['grid_style'], $g['grid_text'], $g['grid_shade'], $g['grid_overlay'], $g['grid_overlay_hover'] ) );
		$g = CMM_Admin::sanitize_settings( array( 'grid_text' => 'x', 'grid_shade' => 'x', 'dish_preset' => 'x' ) );
		$this->assertSame( array( '', '', 'classic' ), array( $g['grid_text'], $g['grid_shade'], $g['dish_preset'] ), 'Default: the preset\'s.' );
		$this->assertSame( 'none', $pic( array( 'menus_shade' => 'none' ) ) );
		$this->assertSame( array( 'buttons', 'bottom', '' ), array( $s['cat_view'], $s['cats_tile'], $s['menus_tile'] ), 'The menu pictures: above from before is Default.' );
		// The menu pictures: Placement and Kind Default (''), under or on the picture, the kinds.
		$m = CMM_Admin::sanitize_settings( array( 'menus_tile' => '', 'menus_shade' => '' ) );
		$this->assertSame( array( '', '' ), array( $m['menus_tile'], $m['menus_shade'] ) );
		$m = CMM_Admin::sanitize_settings( array( 'menus_tile' => 'bottom', 'menus_shade' => 'flat' ) );
		$this->assertSame( array( 'bottom', 'flat' ), array( $m['menus_tile'], $m['menus_shade'] ) );
		$this->assertSame( 'below', CMM_Admin::sanitize_settings( array( 'menus_tile' => 'below' ) )['menus_tile'] );
		$this->assertStringNotContainsString( 'name="cats_copy"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );
		$this->assertStringNotContainsString( 'name="chips_copy"', $this->out( array( 'CMM_Admin', 'page_settings' ) ) );

		// Anything else: as the menus.
		$s = $save( array( 'cat_view' => array( 'images' ) ) );
		$this->assertSame( 'menus', $s['cat_view'] );
		// The look chosen as before (a backup): as the menus where it was so, else their own.
		$of = static function ( $in ) {
			return CMM_Admin::sanitize_settings( $in )['cat_view'];
		};
		$this->assertSame( 'menus', $of( array( 'cat_view' => 'buttons', 'chips_mode' => 'menus', 'menus_nav' => 'tabs' ) ) );
		$this->assertSame( 'buttons', $of( array( 'cat_view' => 'buttons', 'chips_mode' => 'design' ) ) );
		$this->assertSame( 'buttons', $of( array( 'cat_view' => 'buttons', 'chips_mode' => 'menus', 'menus_nav' => 'images' ) ) );
		$this->assertSame( 'menus', $of( array( 'cat_view' => 'images', 'cats_look' => 'menus', 'menus_nav' => 'images' ) ) );
		$this->assertSame( 'images', $of( array( 'cat_view' => 'images', 'cats_look' => 'own', 'menus_nav' => 'images' ) ) );
		$this->assertSame( 'images', $of( array( 'cat_view' => 'images', 'chips_mode' => 'design' ) ), 'Before the look as the menus: their own.' );
		$this->assertArrayNotHasKey( 'chips_mode', CMM_Admin::sanitize_settings( array( 'chips_mode' => 'own' ) ) );
	}

	public function test_saving_settings_adds_the_order_field_to_the_form() {
		$form                 = WPFormsTest::make_form( false );
		$_POST['s']           = array( 'order_form_id' => $form );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		$to = $this->redirect_of( array( 'CMM_Admin', 'handle_save_settings' ) );
		$this->assertStringContainsString( 'cmm_msg=fieldadded', $to );
		$this->assertNotSame( 0, CMM_WPForms::order_form()['field_id'] );
	}

	public function test_forms_need_a_nonce_and_the_capability() {
		$this->expectException( WPDieException::class );
		$_REQUEST['_wpnonce'] = 'wrong';
		CMM_Admin::handle_save_settings();
	}

	public function test_menu_managers_cannot_save_settings() {
		$this->as_manager();
		$this->expectException( WPDieException::class );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_save_settings' );
		CMM_Admin::handle_save_settings();
	}

	public function test_menu_actions() {
		$ids                  = $this->data();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_menu_action' );
		$_GET                 = array( 'menu' => $ids['menu'], 'do' => 'unpublish' );
		$this->assertStringContainsString( 'cmm_msg=saved', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$this->assertSame( 'draft', CMM_DB::menu( $ids['menu'] )['status'] );
		$_GET['do'] = 'publish';
		$this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) );
		$this->assertSame( 'published', CMM_DB::menu( $ids['menu'] )['status'] );
		$_GET['do'] = 'copy';
		$this->assertStringContainsString( 'cmm_msg=copied', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$_GET['do'] = 'nonsense';
		$this->assertStringContainsString( 'cmm_msg=invalid', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$_GET['do'] = 'delete';
		$this->assertStringContainsString( 'cmm_msg=deleted', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
		$this->assertNull( CMM_DB::menu( $ids['menu'] ) );
		$this->assertStringContainsString( 'cmm_msg=invalid', $this->redirect_of( array( 'CMM_Admin', 'handle_menu_action' ) ) );
	}

	public function test_old_import_page_is_sent_to_the_settings() {
		$_GET['page'] = 'cmm-import';
		$this->assertStringContainsString( 'page=cmm-settings', $this->redirect_of( array( 'CMM_Admin', 'old_import_page' ) ) );
		$_GET['page'] = 'other';
		$this->assertSame( '', $this->redirect_of( array( 'CMM_Admin', 'old_import_page' ) ) );
	}

	public function test_backup_restore_form() {
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cmm_backup_import' );
		$to = $this->redirect_of( array( 'CMM_Backup', 'import' ) );
		$this->assertStringContainsString( '#cmm-tab-import', $to );
		$this->assertStringContainsString( 'Tick the box', CMM_Backup::take_result()['error'] );
		$_POST['cmm_confirm'] = 1;
		$this->redirect_of( array( 'CMM_Backup', 'import' ) );
		$this->assertStringContainsString( 'Choose the backup file', CMM_Backup::take_result()['error'] );
	}

	public function test_menu_parts_in_one_content_card() {
		$html = $this->out( array( "CMM_Admin", "page_settings" ) );
		$menu = substr( $html, strpos( $html, "id=\"cmm-subpanel-menu\"" ) );
		$menu = substr( $menu, 0, strpos( $menu, "id=\"cmm-subpanel-search\"" ) );
		// As the categories: Style of the menu (its title from before: Content of the menu), its block, photo, name and description in tabs inside it.
		$this->assertMatchesRegularExpression( "#^id=\"cmm-subpanel-menu\"[^>]*>\s*<div class=\"cmm-card cmm-menupreset\">.*?</fieldset>\s*</div>\s*<div class=\"cmm-card cmm-menucontent\">\s*<h3 class=\"cmm-label-row\">Style of the menu <span class=\"cmm-tip\"#s", $menu );
		foreach ( array( "block" => "", "img" => " hidden", "title" => " hidden", "desc" => " hidden" ) as $k => $h ) {
			$this->assertStringContainsString( "<div id=\"cmm-msub-" . $k . "\" role=\"tabpanel\" aria-labelledby=\"cmm-mtab-" . $k . "\"" . $h . ">", $menu );
			$this->assertStringContainsString( "aria-controls=\"cmm-msub-" . $k . "\"", $menu );
		}
		$this->assertStringContainsString( "> Name of the menu</label>", $menu );
		$this->assertStringContainsString( "> Description of the menu</label>", $menu );
		$this->assertStringNotContainsString( "> Heading</label>", $menu );
		$this->assertSame( 0, substr_count( $menu, "<div" ) - substr_count( $menu, "</div>" ), "Balanced: the sub-panel closed, the next one opened." );
	}
}
