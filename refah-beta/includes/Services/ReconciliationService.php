<?php

declare(strict_types=1);

namespace Refah\Beta\Services;

use Refah\Beta\API\BetaApi;
use Refah\Beta\Core\ServiceContainer;
use Refah\Beta\Database\Repositories\TransactionRepository;
use Refah\Beta\Gateway\PaymentStateManager;

final class ReconciliationService {

	public static function run_static(): void {
		( new self() )->run();
	}

	public function run(): int {
		global $wpdb;
		$repo = new TransactionRepository( $wpdb );
		$api  = ServiceContainer::instance()->beta_api();
		$done = 0;

		foreach ( $repo->unresolved() as $tx ) {
			$request_id = (string) ( $tx['request_id'] ?? '' );
			if ( '' === $request_id ) {
				continue;
			}

			$response = $api->sale_inquiry_by_request_id( $request_id );
			if ( ! $response->is_business_success() ) {
				continue;
			}

			$data = $response->data();
			if ( ! is_array( $data ) ) {
				continue;
			}

			$bank_id = (string) ( $data['id'] ?? '' );
			$repo->update(
				(int) $tx['id'],
				array(
					'state'        => PaymentStateManager::RECONCILED_SUCCESS,
					'bank_sale_id' => $bank_id,
					'bank_status'  => $response->business_status(),
				)
			);

			if ( ! empty( $tx['wc_order_id'] ) ) {
				$order = wc_get_order( (int) $tx['wc_order_id'] );
				if ( $order && ! $order->is_paid() ) {
					$order->payment_complete( $bank_id );
					$order->add_order_note( __( 'سفارش پس از استعلام بانک تکمیل شد.', 'refah-beta' ) );
				}
			}

			++$done;
		}

		return $done;
	}
}