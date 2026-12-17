<?php

declare(strict_types=1);

namespace Refah\Beta\Helpers;

use Refah\Beta\Config\PluginSettings;

final class Currency {

	/**
	 * Convert WooCommerce order total (store currency) to bank long amount.
	 */
	public static function order_total_to_bank_amount( float $order_total ): int {
		$factor = (float) PluginSettings::get( 'store_currency_factor', 1 );
		$unit   = (string) PluginSettings::get( 'amount_unit', 'rial' );

		$amount = $order_total * max( 0.0001, $factor );

		if ( 'toman' === $unit ) {
			$amount = $amount / 10;
		}

		return (int) round( $amount );
	}
}