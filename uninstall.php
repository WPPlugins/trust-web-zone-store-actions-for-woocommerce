<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Data is removed only if the owner ticked "Delete settings and the activity log"
 * in the plugin settings.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$twzsa_settings = get_option( 'twzsa_settings', array() );

if ( is_array( $twzsa_settings ) && ! empty( $twzsa_settings['delete_on_uninstall'] ) ) {
	global $wpdb;

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'twzsa_log' ) );

	delete_option( 'twzsa_settings' );
	delete_option( 'twzsa_db_version' );
	delete_transient( 'twzsa_setup_tried' );
}

wp_clear_scheduled_hook( 'twzsa_purge_log' );
