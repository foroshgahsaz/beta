<?php
/**
 * Uninstall handler — financial data is preserved unless explicitly opted in.
 *
 * @package HamtaRefahBeta
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$delete_data = (bool) get_option( 'hrb_allow_data_removal_on_uninstall', false );

if ( ! $delete_data ) {
	return;
}

global $wpdb;

$tables = array(
	$wpdb->prefix . 'hrb_audit_logs',
	$wpdb->prefix . 'hrb_api_logs',
	$wpdb->prefix . 'hrb_requests',
	$wpdb->prefix . 'hrb_transactions',
	$wpdb->prefix . 'hrb_installments',
	$wpdb->prefix . 'hrb_customer_inquiries',
	$wpdb->prefix . 'hrb_sales',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
}

$options = array(
	'hrb_db_version',
	'hrb_plugin_version',
	'hrb_allow_data_removal_on_uninstall',
);

foreach ( $options as $option ) {
	delete_option( $option );
}