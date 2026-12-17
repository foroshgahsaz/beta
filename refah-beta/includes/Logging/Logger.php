<?php

declare(strict_types=1);

namespace Refah\Beta\Logging;

use Refah\Beta\Config\PluginSettings;

final class Logger {

	public function __construct( private readonly \wpdb $wpdb ) {}

	/**
	 * @param array<string, mixed> $context
	 */
	public function log_api(
		string $service,
		string $method,
		string $endpoint,
		array $context
	): void {
		if ( 'yes' !== PluginSettings::get( 'api_logging', 'yes' ) ) {
			return;
		}

		$table = $this->wpdb->prefix . 'rfb_api_logs';

		$data = array(
			'service_name'     => substr( $service, 0, 64 ),
			'http_method'      => substr( $method, 0, 10 ),
			'endpoint'         => substr( $endpoint, 0, 512 ),
			'request_id'       => $context['request_id'] ?? null,
			'wc_order_id'      => isset( $context['wc_order_id'] ) ? (int) $context['wc_order_id'] : null,
			'bank_sale_id'     => $context['bank_sale_id'] ?? null,
			'http_status'      => isset( $context['http_status'] ) ? (int) $context['http_status'] : null,
			'business_status'  => isset( $context['business_status'] ) ? (int) $context['business_status'] : null,
			'result'           => $context['result'] ?? null,
			'duration_ms'      => isset( $context['duration_ms'] ) ? (int) $context['duration_ms'] : null,
			'error_message'    => isset( $context['error_message'] ) ? substr( (string) $context['error_message'], 0, 2000 ) : null,
			'requested_at'     => $context['requested_at'] ?? current_time( 'mysql', true ),
			'responded_at'     => $context['responded_at'] ?? current_time( 'mysql', true ),
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$this->wpdb->insert( $table, $data );
	}
}