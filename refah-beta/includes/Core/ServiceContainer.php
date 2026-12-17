<?php

declare(strict_types=1);

namespace Refah\Beta\Core;

use Refah\Beta\API\Authentication;
use Refah\Beta\API\BetaApi;
use Refah\Beta\API\HttpClient;
use Refah\Beta\API\TokenManager;
use Refah\Beta\Logging\AuditLogger;
use Refah\Beta\Logging\Logger;
use Refah\Beta\Security\Encryption;
use Refah\Beta\Security\LogRedactor;
use Refah\Beta\Security\RateLimiter;

/**
 * Lightweight service wiring (no external DI container).
 */
final class ServiceContainer {

	private static ?self $instance = null;

	private ?BetaApi $beta_api = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	public function encryption(): Encryption {
		static $encryption;
		if ( null === $encryption ) {
			$encryption = new Encryption();
		}

		return $encryption;
	}

	public function beta_api(): BetaApi {
		if ( null !== $this->beta_api ) {
			return $this->beta_api;
		}

		global $wpdb;

		$encryption     = $this->encryption();
		$authentication = new Authentication( $encryption );
		$token_manager  = new TokenManager( $authentication, $encryption );
		$authentication->set_token_manager( $token_manager );

		$logger   = new Logger( $wpdb );
		$redactor = new LogRedactor();
		$http     = new HttpClient( $authentication, $logger, $redactor );

		$this->beta_api = new BetaApi( $http );

		return $this->beta_api;
	}

	public function audit_logger(): AuditLogger {
		global $wpdb;
		static $audit;
		if ( null === $audit ) {
			$audit = new AuditLogger( $wpdb );
		}

		return $audit;
	}

	public function rate_limiter(): RateLimiter {
		static $rl;
		if ( null === $rl ) {
			$rl = new RateLimiter();
		}

		return $rl;
	}
}