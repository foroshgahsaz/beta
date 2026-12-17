<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway\Blocks;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use Refah\Beta\Config\PluginSettings;

final class RefahBetaBlocks extends AbstractPaymentMethodType {

	protected $name = 'refah_beta';

	public function initialize(): void {
		$this->settings = array();
	}

	public function is_active(): bool {
		return PluginSettings::is_gateway_enabled();
	}

	public function get_payment_method_script_handles(): array {
		wp_register_script(
			'rfb-blocks',
			RFB_PLUGIN_URL . 'assets/js/blocks-checkout.js',
			array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-i18n' ),
			RFB_VERSION,
			true
		);

		return array( 'rfb-blocks' );
	}

	public function get_payment_method_data(): array {
		return array(
			'title'       => PluginSettings::get( 'gateway_title', 'رفاه بتا' ),
			'description' => PluginSettings::get( 'gateway_description', '' ),
			'supports'    => array( 'products' ),
		);
	}
}