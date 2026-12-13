<?php
/**
 * The scripts and stylesheets in assets/ are built from their parts in src/
 * (tools/build-assets.php): the built files must be up to date.
 *
 * @package CateringMenuManager
 */

require_once dirname( __DIR__ ) . '/tools/build-assets.php';

class AssetsTest extends RMM_TestCase {

	public function test_the_built_files_are_up_to_date() {
		$root = dirname( __DIR__ );
		foreach ( rmm_asset_bundles() as $file => $dir ) {
			$this->assertGreaterThan( 1, count( glob( "$root/$dir/*" ) ), "$dir: its parts" );
			$this->assertSame( rmm_asset_build( "$root/$dir" ), (string) file_get_contents( "$root/$file" ), "$file is not up to date: run php tools/build-assets.php (and edit the parts in $dir, not the built file)." );
		}
	}

	public function test_each_part_is_a_piece_of_its_file() {
		// A part ends with a new line, so the next one starts on a line of its own.
		$root = dirname( __DIR__ );
		foreach ( rmm_asset_bundles() as $file => $dir ) {
			foreach ( glob( "$root/$dir/*" ) as $part ) {
				$this->assertMatchesRegularExpression( '/^\d\d-[a-z0-9-]+\.(js|css)$/', basename( $part ), $part );
				$this->assertStringEndsWith( "\n", (string) file_get_contents( $part ), $part );
			}
		}
	}
}
