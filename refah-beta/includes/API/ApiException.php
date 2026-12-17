<?php

declare(strict_types=1);

namespace Refah\Beta\API;

final class ApiException extends \Exception {

	public function __construct(
		string $message,
		private readonly ?int $http_status = null,
		private readonly ?int $business_status = null,
		private readonly ?string $service = null,
		int $code = 0,
		?\Throwable $previous = null
	) {
		parent::__construct( $message, $code, $previous );
	}

	public function http_status(): ?int {
		return $this->http_status;
	}

	public function business_status(): ?int {
		return $this->business_status;
	}

	public function service(): ?string {
		return $this->service;
	}
}