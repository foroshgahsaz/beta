<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Core;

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
			'hrb_cron_refresh_sales',
			'hrb_cron_sync_installments',
			'hrb_cron_reconcile_transactions',
			'hrb_cron_cleanup_temp',
			'hrb_cron_cleanup_api_logs',
			'hrb_cron_refresh_valid_months',
			'hrb_cron_token_maintenance',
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