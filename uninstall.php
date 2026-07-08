<?php
/**
 * Uninstall WhoKnew Signal™
 * Called by WordPress when the plugin is deleted from the Plugins screen.
 * Removes all plugin data: options, custom tables, user meta, transients.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Remove plugin options.
delete_option( 'wkspn_settings' );
delete_option( 'wkspn_version' );
delete_option( 'wkspn_activation_date' );
delete_option( 'wkspn_installed_time' );
delete_option( 'wkspn_db_version' );
delete_option( 'wkspn_pro_missing_notice_dismissed' );
delete_option( 'wkspn_pro_was_installed' );

// Remove transients.
delete_transient( 'wkspn_settings_saved' );

// Remove user meta.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Uninstall routine; caching irrelevant, direct delete required.
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'wkspn_review_notice_dismissed' ) );

// Remove custom tables only if the user explicitly opted in to full data removal.
// By default, subscriber and campaign data is preserved so that reinstalling
// the plugin does not wipe the subscriber list.
$wkspn_settings = get_option( 'wkspn_settings', array() );
if ( ! empty( $wkspn_settings['delete_data_on_uninstall'] ) ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- DROP TABLE has no caching layer and cannot use prepare().
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wkspn_subscribers" );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared -- DROP TABLE has no caching layer and cannot use prepare().
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}wkspn_campaigns" );
}

// Clear any scheduled cron events.
wp_clear_scheduled_hook( 'wkspn_send_welcome' );
