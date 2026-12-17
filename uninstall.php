<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package InternetConnectionStatus
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Delete this site's options, including any left over from 1.x.
 *
 * @return void
 */
function icstatus_uninstall_site() {
	delete_option( 'icstatus_settings' );
	delete_option( 'internet_connection_status' );
	delete_option( 'ics_review_notice_dismissed' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $icstatus_site_id ) {
		switch_to_blog( $icstatus_site_id );
		icstatus_uninstall_site();
		restore_current_blog();
	}
} else {
	icstatus_uninstall_site();
}
