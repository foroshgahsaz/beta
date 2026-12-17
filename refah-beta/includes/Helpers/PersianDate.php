<?php

declare(strict_types=1);

namespace Refah\Beta\Helpers;

final class PersianDate {

	public static function current_year_month(): string {
		if ( function_exists( 'jdate' ) ) {
			return jdate( 'Ym', time(), '', 'Asia/Tehran', 'en' );
		}

		return gmdate( 'Ym' );
	}
}