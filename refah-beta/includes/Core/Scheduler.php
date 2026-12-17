<?php

declare(strict_types=1);

namespace Refah\Beta\Core;

use Refah\Beta\Services\ReconciliationService;
use Refah\Beta\Services\SalesSyncService;
use Refah\Beta\Helpers\PersianDate;

final class Scheduler {

	public static function register(): void {
		add_action( 'rfb_cron_reconcile_transactions', array( ReconciliationService::class, 'run_static' ) );
		add_action( 'rfb_cron_refresh_sales', array( self::class, 'refresh_sales' ) );
		add_action( 'rfb_cron_refresh_valid_months', array( self::class, 'refresh_valid_months' ) );
		add_action( 'rfb_cron_cleanup_api_logs', array( self::class, 'cleanup_api_logs' ) );

		add_action( 'init', array( self::class, 'schedule_events' ) );
	}

	public static function schedule_events(): void {
		if ( ! function_exists( 'as_next_scheduled_action' ) ) {
			return;
		}

		self::ensure( 'rfb_cron_reconcile_transactions', HOUR_IN_SECONDS );
		self::ensure( 'rfb_cron_refresh_sales', DAY_IN_SECONDS );
		self::ensure( 'rfb_cron_refresh_valid_months', 12 * HOUR_IN_SECONDS );
		self::ensure( 'rfb_cron_cleanup_api_logs', DAY_IN_SECONDS );
	}

	public static function refresh_sales(): void {
		( new SalesSyncService() )->sync_month( PersianDate::current_year_month() );
	}

	public static function refresh_valid_months(): void {
		delete_transient( 'rfb_valid_months' );
		ServiceContainer::instance()->beta_api()->valid_installment_months();
	}

	public static function cleanup_api_logs(): void {
		global $wpdb;
		$days = (int) \Refah\Beta\Config\PluginSettings::get( 'api_log_retention_days', 30 );
		if ( $days < 1 ) {
			return;
		}
		$table = $wpdb->prefix . 'rfb_api_logs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE requested_at < %s",
				gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) )
			)
		);
	}

	private static function ensure( string $hook, int $interval ): void {
		if ( false === as_next_scheduled_action( $hook ) ) {
			as_schedule_recurring_action( time() + $interval, $interval, $hook );
		}
	}
}