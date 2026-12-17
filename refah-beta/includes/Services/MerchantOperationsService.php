<?php

declare(strict_types=1);

namespace Refah\Beta\Services;

use Refah\Beta\API\BetaApi;
use Refah\Beta\Core\ServiceContainer;
use Refah\Beta\Logging\AuditLogger;

/**
 * Sale/installment delete and edit operations (services 7–10).
 */
final class MerchantOperationsService {

	public function __construct(
		private readonly ?BetaApi $api = null,
		private readonly ?AuditLogger $audit = null
	) {}

	private function api(): BetaApi {
		return $this->api ?? ServiceContainer::instance()->beta_api();
	}

	private function audit(): AuditLogger {
		return $this->audit ?? ServiceContainer::instance()->audit_logger();
	}

	public function delete_sale( string $bank_sale_id ): void {
		$response = $this->api()->delete_sale( $bank_sale_id );
		$this->api()->assert_business_success( $response, 'delete_sale' );
		$this->audit()->record( 'delete_sale', 'sale', $bank_sale_id, null, null, 'success' );
	}

	public function delete_installment( string $bank_sale_id, string $installment_id ): void {
		$response = $this->api()->delete_installment( $bank_sale_id, $installment_id );
		$this->api()->assert_business_success( $response, 'delete_installment' );
		$this->audit()->record( 'delete_installment', 'installment', $installment_id, null, null, 'success' );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function request_sale_edit( string $bank_sale_id, array $payload ): void {
		$response = $this->api()->request_sale_edit( $bank_sale_id, $payload );
		$this->api()->assert_business_success( $response, 'request_sale_edit' );
		$this->audit()->record( 'request_sale_edit', 'sale', $bank_sale_id, null, $payload, 'success' );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function edit_sale( string $bank_sale_id, array $payload ): void {
		$response = $this->api()->edit_sale( $bank_sale_id, $payload );
		$this->api()->assert_business_success( $response, 'edit_sale' );
		$this->audit()->record( 'edit_sale', 'sale', $bank_sale_id, null, $payload, 'success' );
	}
}