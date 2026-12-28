<?php
/**
 * Uninstall: removes every option QuerySEO created.
 *
 * @package QuerySEO
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

foreach ( array( 'queryseo_version', 'queryseo_settings', 'queryseo_map', 'queryseo_pillars', 'queryseo_scan', 'queryseo_overrides', 'queryseo_links', 'queryseo_hubs', 'queryseo_flush', 'queryseo_installed_at' ) as $queryseo_option ) {
	delete_option( $queryseo_option );
}

delete_metadata( 'user', 0, 'queryseo_review', '', true );

wp_clear_scheduled_hook( 'queryseo_daily' );
wp_clear_scheduled_hook( 'queryseo_daily_continue' );
