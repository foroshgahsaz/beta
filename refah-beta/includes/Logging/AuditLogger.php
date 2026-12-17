<?php

declare(strict_types=1);

namespace Refah\Beta\Logging;

final class AuditLogger {

	public function __construct( private readonly \wpdb $wpdb ) {}

	/**
	 * @param array<string, mixed>|null $previous
	 * @param array<string, mixed>|null $new
	 * @param array<string, mixed>|null $context
	 */
	public function record(
		string $operation,
		?string $target_type,
		?string $target_id,
		?array $previous,
		?array $new,
		string $result,
		?array $context = null
	): void {
		$table = $this->wpdb->prefix . 'rfb_audit_logs';

		$data = array(
			'user_id'         => get_current_user_id(),
			'operation_type'  => substr( $operation, 0, 64 ),
			'target_type'     => $target_type ? substr( $target_type, 0, 64 ) : null,
			'target_id'       => $target_id ? substr( $target_id, 0, 64 ) : null,
			'previous_state'  => null !== $previous ? wp_json_encode( $previous ) : null,
			'new_state'       => null !== $new ? wp_json_encode( $new ) : null,
			'result'          => substr( $result, 0, 32 ),
			'context'         => null !== $context ? wp_json_encode( $context ) : null,
			'created_at'      => current_time( 'mysql', true ),
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$this->wpdb->insert( $table, $data );
	}
}