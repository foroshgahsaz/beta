<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Core;

/**
 * Declares compatibility with WooCommerce features (HPOS, etc.).
 */
final class Compatibility {

	public static function init(): void {
		add_action( 'before_woocommerce_init', array( self::class, 'declare_features' ) );
	}

	public static function declare_features(): void {
		if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			return;
		}

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'custom_order_tables',
			HRB_PLUGIN_FILE,
			true
		);

		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
			'cart_checkout_blocks',
			HRB_PLUGIN_FILE,
			true
		);
	}
}