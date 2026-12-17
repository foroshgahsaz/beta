<?php

declare(strict_types=1);

namespace Refah\Beta\Helpers;

use Refah\Beta\Security\DataSanitizer;

final class Validator {

	public static function is_valid_iran_national_code( string $raw ): bool {
		$code = DataSanitizer::national_code( $raw );
		if ( '' === $code ) {
			return false;
		}

		if ( preg_match( '/^(\d)\1{9}$/', $code ) ) {
			return false;
		}

		$sum = 0;
		for ( $i = 0; $i < 9; $i++ ) {
			$sum += (int) $code[ $i ] * ( 10 - $i );
		}

		$remainder = $sum % 11;
		$check     = (int) $code[9];

		if ( $remainder < 2 ) {
			return $check === $remainder;
		}

		return $check === ( 11 - $remainder );
	}
}