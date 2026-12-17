<?php

declare(strict_types=1);

namespace Refah\Beta\API;

use Refah\Beta\Config\PluginSettings;

/**
 * Twelve documented Beta bank services.
 */
final class BetaApi {

	public function __construct( private readonly HttpClient $http ) {}

	public function credit_inquiry( string $national_code, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/credit/' . rawurlencode( $national_code ) . '/inquiry';

		return $this->http->request( 'credit_inquiry', 'POST', $path, null, $context );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function request_sales_otp( string $national_code, array $payload, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/credit/' . rawurlencode( $national_code ) . '/request';

		return $this->http->request( 'request_otp', 'POST', $path, $payload, $context );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function consume_credit( string $national_code, array $payload, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/credit/' . rawurlencode( $national_code ) . '/consume';

		return $this->http->request( 'consume_credit', 'POST', $path, $payload, $context );
	}

	public function sales_list( string $year_month, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/order/' . rawurlencode( $year_month ) . '/all';

		return $this->http->request( 'sales_list', 'GET', $path, null, $context );
	}

	public function sale_installments( string $bank_sale_id, array $context = array() ): ResponseHandler {
		$method = strtoupper( (string) PluginSettings::get( 'installments_http_method', 'GET' ) );
		$path   = '/beta/1.0/order/' . rawurlencode( $bank_sale_id ) . '/installments';

		return $this->http->request( 'sale_installments', $method, $path, 'POST' === $method ? array() : null, $context );
	}

	public function delete_sale( string $bank_sale_id, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/order/' . rawurlencode( $bank_sale_id ) . '/delete';

		return $this->http->request( 'delete_sale', 'DELETE', $path, null, $context );
	}

	public function delete_installment( string $bank_sale_id, string $installment_id, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/order/' . rawurlencode( $bank_sale_id ) . '/installments/' . rawurlencode( $installment_id ) . '/delete';

		return $this->http->request( 'delete_installment', 'DELETE', $path, null, $context );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function request_sale_edit( string $bank_sale_id, array $payload, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/order/' . rawurlencode( $bank_sale_id ) . '/request';

		return $this->http->request( 'request_sale_edit', 'POST', $path, $payload, $context );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	public function edit_sale( string $bank_sale_id, array $payload, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/order/' . rawurlencode( $bank_sale_id );

		return $this->http->request( 'edit_sale', 'PUT', $path, $payload, $context );
	}

	public function sale_inquiry_by_request_id( string $request_id, array $context = array() ): ResponseHandler {
		$path = '/beta/1.0/order/' . rawurlencode( $request_id );

		return $this->http->request( 'sale_inquiry', 'GET', $path, null, array_merge( $context, array( 'request_id' => $request_id ) ) );
	}

	public function valid_installment_months( array $context = array() ): ResponseHandler {
		return $this->http->request( 'valid_months', 'GET', '/beta/1.0/date/validate', null, $context );
	}

	public function assert_business_success( ResponseHandler $response, string $service ): void {
		if ( ! $response->is_http_ok() ) {
			throw new ApiException(
				BusinessStatus::message( $response->business_status(), $response->message() ),
				$response->http_status(),
				$response->business_status(),
				$service
			);
		}

		if ( ! $response->is_business_success() ) {
			throw new ApiException(
				BusinessStatus::message( $response->business_status(), $response->message() ),
				$response->http_status(),
				$response->business_status(),
				$service
			);
		}
	}
}