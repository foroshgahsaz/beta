<?php

declare(strict_types=1);

namespace Refah\Beta\Services;

use Refah\Beta\API\BetaApi;
use Refah\Beta\Core\ServiceContainer;

final class SalesSyncService {

	public function __construct( private readonly ?BetaApi $api = null ) {}

	private function api(): BetaApi {
		return $this->api ?? ServiceContainer::instance()->beta_api();
	}

	/**
	 * @return array<string, mixed>
	 */
	public function sync_month( string $year_month ): array {
		global $wpdb;
		$response = $this->api()->sales_list( $year_month );
		if ( ! $response->is_business_success() ) {
			return array( 'success' => false, 'message' => $response->message() );
		}

		$data   = $response->data();
		$orders = array();
		if ( is_array( $data ) && isset( $data['data'] ) && is_array( $data['data'] ) ) {
			$orders = $data['data'];
		}

		$table = $wpdb->prefix . 'rfb_sales';
		$synced = 0;

		foreach ( $orders as $order ) {
			if ( ! is_array( $order ) ) {
				continue;
			}
			$bank_id = (string) ( $order['Id'] ?? $order['id'] ?? '' );
			if ( '' === $bank_id ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE bank_sale_id = %s", $bank_id ) );
			if ( $exists ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->update(
					$table,
					array(
						'amount'      => (int) ( $order['Amount'] ?? 0 ),
						'title'       => (string) ( $order['Title'] ?? '' ),
						'description' => (string) ( $order['Description'] ?? '' ),
						'project_type'=> isset( $order['ProjectType'] ) ? (int) $order['ProjectType'] : null,
						'synced_at'   => current_time( 'mysql', true ),
						'updated_at'  => current_time( 'mysql', true ),
					),
					array( 'id' => (int) $exists )
				);
			} else {
				$nc = (string) ( $order['CustomerNationalCode'] ?? '' );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$wpdb->insert(
					$table,
					array(
						'bank_sale_id'           => $bank_id,
						'national_code_hash'     => hash_hmac( 'sha256', $nc, wp_salt( 'secure_auth' ) ),
						'title'                  => (string) ( $order['Title'] ?? '' ),
						'amount'                 => (int) ( $order['Amount'] ?? 0 ),
						'description'            => (string) ( $order['Description'] ?? '' ),
						'project_type'           => isset( $order['ProjectType'] ) ? (int) $order['ProjectType'] : null,
						'number_of_installments' => 0,
						'synced_at'              => current_time( 'mysql', true ),
						'created_at'             => current_time( 'mysql', true ),
						'updated_at'             => current_time( 'mysql', true ),
					)
				);
			}
			++$synced;
		}

		return array( 'success' => true, 'synced' => $synced, 'totalRecords' => $data['totalRecords'] ?? null );
	}
}