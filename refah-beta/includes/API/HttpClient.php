<?php

declare(strict_types=1);

namespace Refah\Beta\API;

use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Logging\Logger;
use Refah\Beta\Security\LogRedactor;

final class HttpClient {

	public function __construct(
		private readonly Authentication $authentication,
		private readonly Logger $logger,
		private readonly LogRedactor $redactor
	) {}

	/**
	 * @param array<string, mixed>|null $json_body
	 * @param array<string, mixed>      $context
	 */
	public function request(
		string $service,
		string $method,
		string $path,
		?array $json_body = null,
		array $context = array()
	): ResponseHandler {
		$url = PluginSettings::api_base() . $path;
		if ( 'yes' === PluginSettings::get( 'enforce_https', 'yes' ) && 0 !== strpos( $url, 'https://' ) ) {
			throw new ApiException( __( 'ارتباط بانک باید از HTTPS باشد.', 'refah-beta' ), null, null, $service );
		}

		$args = array(
			'method'  => strtoupper( $method ),
			'timeout' => (int) PluginSettings::get( 'request_timeout', 30 ),
			'headers' => $this->authentication->headers_for_api(),
		);

		if ( null !== $json_body && in_array( strtoupper( $method ), array( 'POST', 'PUT', 'PATCH' ), true ) ) {
			$args['body'] = wp_json_encode( $json_body );
		}

		$retries = (int) PluginSettings::get( 'retry_count', 2 );
		$attempt = 0;
		$last    = null;

		while ( $attempt <= $retries ) {
			$last = $this->execute( $service, strtoupper( $method ), $url, $args, $context );
			if ( $last->http_status() < 500 ) {
				return $last;
			}
			++$attempt;
			usleep( 250000 * $attempt );
		}

		return $last ?? new ResponseHandler( 0, null, '' );
	}

	/**
	 * @param array<string, mixed> $args
	 * @param array<string, mixed> $context
	 */
	private function execute( string $service, string $method, string $url, array $args, array $context ): ResponseHandler {
		$started  = microtime( true );
		$response = wp_remote_request( $url, $args );
		$duration = (int) round( ( microtime( true ) - $started ) * 1000 );

		if ( is_wp_error( $response ) ) {
			$this->logger->log_api(
				$service,
				$method,
				$url,
				array_merge(
					$context,
					array(
						'result'        => 'transport_error',
						'duration_ms'   => $duration,
						'error_message' => $response->get_error_message(),
					)
				)
			);
			throw new ApiException( $response->get_error_message(), null, null, $service );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = (string) wp_remote_retrieve_body( $response );
		$body = json_decode( $raw, true );
		$body = is_array( $body ) ? $body : null;

		$business = null;
		if ( null !== $body && isset( $body['status'] ) && is_numeric( $body['status'] ) ) {
			$business = (int) $body['status'];
		}

		$result = ( $code >= 200 && $code < 300 ) ? ( BusinessStatus::is_success( $business ) ? 'success' : 'business_error' ) : 'http_error';

		$this->logger->log_api(
			$service,
			$method,
			$url,
			array_merge(
				$context,
				array(
					'http_status'     => $code,
					'business_status' => $business,
					'result'          => $result,
					'duration_ms'     => $duration,
					'error_message'   => $this->redactor->redact(
						array(
							'message' => $body['message'] ?? '',
							'status'  => $business,
						)
					),
				)
			)
		);

		return new ResponseHandler( $code, $body, $raw );
	}
}