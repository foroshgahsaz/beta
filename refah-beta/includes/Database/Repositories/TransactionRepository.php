<?php

declare(strict_types=1);

namespace Refah\Beta\Database\Repositories;

final class TransactionRepository {

	public function __construct( private readonly \wpdb $wpdb ) {}

	private function table(): string {
		return $this->wpdb->prefix . 'rfb_transactions';
	}

	public function national_code_hash( string $national_code ): string {
		return hash_hmac( 'sha256', $national_code, wp_salt( 'secure_auth' ) );
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function create( array $data ): int {
		$defaults = array(
			'state'      => 'initialized',
			'created_at' => current_time( 'mysql', true ),
			'updated_at' => current_time( 'mysql', true ),
		);

		$row = array_merge( $defaults, $data );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$this->wpdb->insert( $this->table(), $row );

		return (int) $this->wpdb->insert_id;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	public function update( int $id, array $data ): void {
		$data['updated_at'] = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$this->wpdb->update( $this->table(), $data, array( 'id' => $id ) );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function find_by_internal_id( string $internal_id ): ?array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE internal_id = %s', $internal_id ),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function find_by_request_id( string $request_id ): ?array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE request_id = %s', $request_id ),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function find_by_order_id( int $order_id ): ?array {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $this->wpdb->get_row(
			$this->wpdb->prepare( 'SELECT * FROM ' . $this->table() . ' WHERE wc_order_id = %d ORDER BY id DESC LIMIT 1', $order_id ),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * @return list<array<string, mixed>>
	 */
	public function unresolved(): array {
		$states = array( 'unknown_result', 'reconciliation_pending', 'consume_pending' );
		$place  = implode( ',', array_fill( 0, count( $states ), '%s' ) );
		$sql    = $this->wpdb->prepare(
			'SELECT * FROM ' . $this->table() . " WHERE state IN ($place) ORDER BY id DESC LIMIT 50",
			...$states
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$rows = $this->wpdb->get_results( $sql, ARRAY_A );

		return is_array( $rows ) ? $rows : array();
	}
}