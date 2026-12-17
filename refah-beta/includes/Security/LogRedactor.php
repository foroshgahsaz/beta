<?php

declare(strict_types=1);

namespace Refah\Beta\Security;

final class LogRedactor {

	/**
	 * @param array<string, mixed>|string|null $payload
	 */
	public function redact( array|string|null $payload ): string {
		if ( null === $payload ) {
			return '';
		}

		$text = is_array( $payload ) ? wp_json_encode( $payload ) : (string) $payload;
		if ( false === $text || '' === $text ) {
			return '';
		}

		$patterns = array(
			'/"otp"\s*:\s*"[^"]*"/i'            => '"otp":"[REDACTED]"',
			'/"client_secret"\s*:\s*"[^"]*"/i'  => '"client_secret":"[REDACTED]"',
			'/"access_token"\s*:\s*"[^"]*"/i'   => '"access_token":"[REDACTED]"',
			'/client_secret=[^&\s]+/i'          => 'client_secret=[REDACTED]',
		);

		foreach ( $patterns as $pattern => $replacement ) {
			$text = (string) preg_replace( $pattern, $replacement, $text );
		}

		return substr( $text, 0, 4000 );
	}

	public static function mask_national_code( string $code ): string {
		if ( strlen( $code ) < 4 ) {
			return '****';
		}

		return substr( $code, 0, 3 ) . '****' . substr( $code, -2 );
	}

	public static function mask_mobile( string $mobile ): string {
		$digits = preg_replace( '/\D/', '', $mobile ) ?? '';
		if ( strlen( $digits ) < 4 ) {
			return '****';
		}

		return substr( $digits, 0, 4 ) . '***' . substr( $digits, -2 );
	}
}