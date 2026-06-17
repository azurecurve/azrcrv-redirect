<?php
/**
 * Uninstall plugin.
 */

// If uninstall is not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Remove options.
delete_option( 'azrcrv-r' );
delete_option( 'azrcrv-r-db-version' );

// Drop the redirects table.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}azrcrv_redirects" );
