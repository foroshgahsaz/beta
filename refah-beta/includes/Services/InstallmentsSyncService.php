<?php

declare(strict_types=1);

namespace Refah\Beta\Services;

use Refah\Beta\Core\ServiceContainer;

final class InstallmentsSyncService {

	public function sync_sale( int $local_sale_id, string $bank_sale_id ): int {
		global $wpdb;
		$api      = ServiceContainer::instance()->beta_api();
		$response = $api->sale_installments( $bank_sale_id );
		if ( ! $response->is_business_success() ) {
			return 0;
		}

		$data = $response->data();
		$list = array();
		if ( is_array( $data ) && isset( $data['data'] ) && is_array( $data['data'] ) ) {
			$list = $data['data'];
		}

		$table = $wpdb->prefix . 'rfb_installments';
		$count = 0;

		foreach ( $list as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$inst_id = (string) ( $item['Id'] ?? $item['id'] ?? '' );
			if ( '' === $inst_id ) {
				continue;
			}

			$row = array(
				'sale_id'               => $local_sale_id,
				'bank_installment_id'   => $inst_id,
				'bank_order_id'         => (string) ( $item['OrderId'] ?? '' ),
				'amount'                => (int) ( $item['Amount'] ?? 0 ),
				'overdue_date'          => (string) ( $item['OverdueDate'] ?? '' ),
				'settel_date'           => (string) ( $item['SettelDate'] ?? '' ),
				'is_setteled'           => ! empty( $item['IsSetteled'] ) ? 1 : 0,
				'status'                => (string) ( $item['Status'] ?? '' ),
				'status_title'          => (string) ( $item['StatusTitle'] ?? '' ),
				'is_deleted'            => ! empty( $item['IsDeleted'] ) ? 1 : 0,
				'raw_payload'           => wp_json_encode( $item ),
				'synced_at'             => current_time( 'mysql', true ),
				'updated_at'            => current_time( 'mysql', true ),
				'created_at'            => current_time( 'mysql', true ),
			);

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$exists = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$table} WHERE sale_id = %d AND bank_installment_id = %s",
					$local_sale_id,
					$inst_id
				)
			);

			if ( $exists ) {
				unset( $row['created_at'] );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update( $table, $row, array( 'id' => (int) $exists ) );
			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert( $table, $row );
			}
			++$count;
		}

		return $count;
	}
}