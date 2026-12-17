<?php

declare(strict_types=1);

namespace Refah\Beta\Security;

final class DataSanitizer {

	public static function national_code( string $raw ): string {
		$digits = preg_replace( '/\D/', '', $raw ) ?? '';

		return strlen( $digits ) === 10 ? $digits : '';
	}

	public static function otp( string $raw ): string {
		return preg_replace( '/\D/', '', $raw ) ?? '';
	}

	public static function uuid( string $raw ): string {
		$clean = strtolower( trim( $raw ) );
		if ( preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $clean ) ) {
			return $clean;
		}

		return '';
	}
}