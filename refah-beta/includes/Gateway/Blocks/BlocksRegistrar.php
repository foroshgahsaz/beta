<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway\Blocks;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;

final class BlocksRegistrar {

	public static function register(): void {
		add_action(
			'woocommerce_blocks_payment_method_type_registration',
			static function ( PaymentMethodRegistry $registry ): void {
				if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
					return;
				}
				$registry->register( new RefahBetaBlocks() );
			}
		);
	}
}