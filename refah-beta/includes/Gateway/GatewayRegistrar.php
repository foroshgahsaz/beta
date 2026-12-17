<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

final class GatewayRegistrar {

	public static function register(): void {
		add_filter( 'woocommerce_payment_gateways', array( self::class, 'add_gateway' ) );
	}

	/**
	 * @param list<class-string|\WC_Payment_Gateway>> $gateways
	 * @return list<class-string|\WC_Payment_Gateway>
	 */
	public static function add_gateway( array $gateways ): array {
		$gateways[] = RefahBetaGateway::class;

		return $gateways;
	}
}