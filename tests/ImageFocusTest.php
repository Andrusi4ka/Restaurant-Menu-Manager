<?php
/**
 * The focus point of the pictures of the categories and menus, and the files
 * the browser chooses for a picture cut to its proportions.
 *
 * @package CateringMenuManager
 */

class ImageFocusTest extends RMM_TestCase {

	/**
	 * An image 1500 × 1000 with its files.
	 */
	private function wide() {
		$id  = $this->image();
		$rel = get_post_meta( $id, '_wp_attached_file', true );
		$one = static function ( $w, $h ) use ( $rel ) {
			return array( 'file' => str_replace( '.png', "-{$w}x{$h}.png", wp_basename( $rel ) ), 'width' => $w, 'height' => $h, 'mime-type' => 'image/png' );
		};
		wp_update_attachment_metadata( $id, array( 'width' => 1500, 'height' => 1000, 'file' => $rel, 'sizes' => array( 'medium' => $one( 300, 200 ), 'medium_large' => $one( 768, 512 ), 'large' => $one( 1024, 683 ) ) ) );
		return $id;
	}

	public function test_sanitize() {
		$this->assertSame( '30 40', cmm_image_focus( '30 40' ) );
		$this->assertSame( '100 0', cmm_image_focus( '999 0' ) );
		foreach ( array( '50 50', '', 'x', '30', '30 40;color:red', '-1 5', null, array( 1 ), 30 ) as $bad ) {
			$this->assertSame( '', cmm_image_focus( $bad ) );
		}
	}

	public function test_position() {
		$this->assertSame( '50.0%', cmm_focus_position( 50, 0.5 ) );
		$this->assertSame( '20.0%', cmm_focus_position( 35, 0.5 ), 'The point is in the middle of the frame.' );
		$this->assertSame( '0.0%', cmm_focus_position( 10, 0.5 ), 'Not past the edge.' );
		$this->assertSame( '100.0%', cmm_focus_position( 90, 0.5 ) );
		$this->assertSame( '50.0%', cmm_focus_position( 10, 1 ), 'Nothing is cut this way.' );
	}

	public function test_category() {
		update_option( 'cmm_settings', array_merge( cmm_default_settings(), array( 'catimg_ratio_w' => array( 'd' => '9', 't' => '', 'm' => '16' ), 'catimg_ratio_h' => array( 'd' => '12', 't' => '', 'm' => '9' ) ) ) );
		$this->reset_statics();
		$img = $this->wide();
		$id  = $this->category( array( 'name' => 'Cakes', 'image_id' => $img ) );
		$html = do_shortcode( "[cmm_category id=\"$id\"]" );
		$this->assertStringNotContainsString( '--cmm-fp', $html );
		$this->assertStringContainsString( ' 384w', $html, 'Half of the 768 px file is seen.' );
		$this->assertStringNotContainsString( ' 768w', $html );

		CMM_DB::save_category( array( 'image_focus' => '35 20' ), $id );
		$this->assertSame( '35 20', CMM_DB::category( $id )['image_focus'] );
		$this->assertStringContainsString( '--cmm-fp-d:20.0% 50.0%;--cmm-fp-t:20.0% 50.0%;--cmm-fp-m:50.0% 0.0%', do_shortcode( "[cmm_category id=\"$id\"]" ) );

		// The same picture saved again keeps it, another or none does not.
		CMM_DB::save_category( array( 'image_id' => $img, 'name' => 'Cake' ), $id );
		$this->assertSame( '35 20', CMM_DB::category( $id )['image_focus'] );
		CMM_DB::save_category( array( 'image_id' => $this->wide() ), $id );
		$this->assertSame( '', CMM_DB::category( $id )['image_focus'] );
		CMM_DB::save_category( array( 'image_id' => 0, 'image_focus' => '10 10' ), $id );
		$this->assertSame( '', CMM_DB::category( $id )['image_focus'] );
	}

	public function test_not_cut_keeps_the_files() {
		$this->assertArrayNotHasKey( 'srcset', cmm_crop_attrs( $this->wide(), 'large', '', array( 'd' => array( 3, 2 ) ) ) );
	}

	public function test_menu() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		CMM_Install::add_roles();
		$img  = $this->wide();
		$dish = $this->dish();
		$p    = array( 'name' => 'Dinner', 'published' => 1, 'items' => array( $dish => '' ), 'image_id' => $img, 'image_focus' => '10 50' );
		$id   = $this->rest( 'POST', '/menus', $p )->get_data()['id'];
		$this->assertSame( '10 50', CMM_DB::menu( $id )['settings']['image_focus'] );
		$html = CMM_Frontend::menu_tiles( array( CMM_DB::menu( $id ) ) );
		$this->assertStringContainsString( '--cmm-fp-d:0.0% 50.0%', $html );
		$this->rest( 'POST', "/menus/$id", array_merge( $p, array( 'image_id' => 0 ) ) );
		$this->assertSame( '', CMM_DB::menu( $id )['settings']['image_focus'] );
	}
}
