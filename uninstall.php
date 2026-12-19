<?php
/**
 * Uninstall (Plugins → Delete): removes everything the plugin stored –
 * its tables (dishes, categories, menus, prices), settings,
 * the "Menyansvarlig" role and capabilities, scheduled events and
 * temporary data. Deactivating or updating the plugin never runs this.
 *
 * Orders already sent stay in WPForms → Entries, and the order form stays
 * in WPForms: they belong to WPForms.
 *
 * @package CateringMenuManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-cmm-install.php';
require_once __DIR__ . '/beacon/load.php';

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $cmm_site_id ) {
		switch_to_blog( $cmm_site_id );
		CMM_Install::drop_all();
		Relevant_Beacon_Loader::uninstall( 'restaurant-menu-manager' ); // Tells the centre.
		restore_current_blog();
	}
} else {
	CMM_Install::drop_all();
	Relevant_Beacon_Loader::uninstall( 'restaurant-menu-manager' ); // Tells the centre.
}
