<?php

declare(strict_types=1);

namespace Refah\Beta\Helpers;

final class Formatter {

	public static function money( int $amount ): string {
		return number_format_i18n( $amount );
	}
}