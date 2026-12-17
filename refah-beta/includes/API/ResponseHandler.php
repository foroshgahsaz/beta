<?php

declare(strict_types=1);

namespace Refah\Beta\API;

final class ResponseHandler {

	/**
	 * @param array<string, mixed>|null $body
	 */
	public function __construct(
		private readonly int $http_status,
		private readonly ?array $body,
		private readonly string $raw_body
	) {}

	public function http_status(): int {
		return $this->http_status;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function body(): ?array {
		return $this->body;
	}

	public function business_status(): ?int {
		if ( null === $this->body || ! isset( $this->body['status'] ) ) {
			return null;
		}

		return is_numeric( $this->body['status'] ) ? (int) $this->body['status'] : null;
	}

	public function message(): string {
		return isset( $this->body['message'] ) ? (string) $this->body['message'] : '';
	}

	public function is_http_ok(): bool {
		return $this->http_status >= 200 && $this->http_status < 300;
	}

	public function is_business_success(): bool {
		return BusinessStatus::is_success( $this->business_status() );
	}

	/**
	 * @return mixed
	 */
	public function data(): mixed {
		return $this->body['data'] ?? null;
	}

	public function raw_body(): string {
		return $this->raw_body;
	}
}