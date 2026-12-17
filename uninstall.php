<?php
/**
 * Uninstall handler for EliteStuff Notification & Countdown Bar.
 *
 * Cleans up all plugin options, custom analytics table, transients, and scheduled events
 * when the plugin is deleted from WordPress.
 *
 * @package EliteStuff_Notification_Countdown_Bar
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$esncb_settings = get_option( 'esncb_settings', array() );
$esncb_delete   = ! is_array( $esncb_settings ) || ! isset( $esncb_settings['delete_on_uninstall'] ) || ! empty( $esncb_settings['delete_on_uninstall'] );

wp_clear_scheduled_hook( 'esncb_daily_stats_cleanup' );

if ( $esncb_delete ) {
	global $wpdb;

	delete_option( 'esncb_settings' );
	delete_option( 'esncb_stats_db_version' );
	delete_option( 'esncb_stats_reset_epoch' );

	$esncb_table = $wpdb->prefix . 'esncb_unique_stats';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $esncb_table ) );
}
