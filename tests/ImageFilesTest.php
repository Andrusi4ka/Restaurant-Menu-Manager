<?php
/**
 * The files the browser chooses for a picture cut to its proportions.
 *
 * @package CateringMenuManager
 */

class ImageFilesTest extends RMM_TestCase {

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

	public function test_upright_frame_gets_larger_files() {
		update_option( 'cmm_settings', array_merge( cmm_default_settings(), array( 'catimg_ratio_w' => array( 'd' => '9', 't' => '', 'm' => '' ), 'catimg_ratio_h' => array( 'd' => '12', 't' => '', 'm' => '' ) ) ) );
		$this->reset_statics();
		$id   = $this->category( array( 'name' => 'Cakes', 'image_id' => $this->wide() ) );
		$html = do_shortcode( "[cmm_category id=\"$id\"]" );
		$this->assertStringContainsString( ' 384w', $html, 'Half of the 768 px file is seen.' );
		$this->assertStringNotContainsString( ' 768w', $html );
		$this->assertStringNotContainsString( 'style="--cmm-fp', $html );
	}

	public function test_not_cut_keeps_the_files() {
		$this->assertSame( array(), cmm_crop_attrs( $this->wide(), 'large', array( 'd' => array( 3, 2 ) ) ) );
	}

	public function test_column_of_the_focus_point_is_removed() {
		global $wpdb;
		$this->assertNotContains( 'image_focus', $wpdb->get_col( 'SHOW COLUMNS FROM ' . CMM_DB::t( 'categories' ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}
}
