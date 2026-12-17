<?php
/**
 * Uninstall handler — financial data is preserved unless explicitly opted in.
 *
 * @package RefahBeta
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$settings    = get_option( 'rfb_settings', array() );
$delete_data = is_array( $settings ) && ( $settings['allow_data_removal_on_uninstall'] ?? 'no' ) === 'yes';

if ( ! $delete_data ) {
	return;
}

global $wpdb;

$tables = array(
	$wpdb->prefix . 'rfb_audit_logs',
	$wpdb->prefix . 'rfb_api_logs',
	$wpdb->prefix . 'rfb_requests',
	$wpdb->prefix . 'rfb_transactions',
	$wpdb->prefix . 'rfb_installments',
	$wpdb->prefix . 'rfb_customer_inquiries',
	$wpdb->prefix . 'rfb_sales',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

delete_option( 'rfb_settings' );
delete_option( 'rfb_db_version' );
delete_option( 'rfb_plugin_version' );
delete_option( 'rfb_encrypted_access_token' );
delete_option( 'rfb_token_expires_at' );