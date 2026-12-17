<?php

declare(strict_types=1);

namespace Refah\Beta\Core;

/**
 * Runs on plugin deactivation. Financial data is preserved.
 */
final class Deactivator {

	public static function deactivate(): void {
		self::clear_scheduled_hooks();

		flush_rewrite_rules();
	}

	private static function clear_scheduled_hooks(): void {
		$hooks = array(
			'rfb_cron_refresh_sales',
			'rfb_cron_sync_installments',
			'rfb_cron_reconcile_transactions',
			'rfb_cron_cleanup_temp',
			'rfb_cron_cleanup_api_logs',
			'rfb_cron_refresh_valid_months',
			'rfb_cron_token_maintenance',
		);

		foreach ( $hooks as $hook ) {
			$timestamp = wp_next_scheduled( $hook );
			if ( false !== $timestamp ) {
				wp_unschedule_event( $timestamp, $hook );
			}
			wp_clear_scheduled_hook( $hook );
		}
	}
}