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
		wp_register_style(
			'rfb-checkout-blocks',
			RFB_PLUGIN_URL . 'assets/css/checkout.css',
			array(),
			RFB_VERSION
		);
		wp_enqueue_style( 'rfb-checkout-blocks' );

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
			'title'                 => PluginSettings::get( 'gateway_title', 'رفاه بتا' ),
			'description'           => PluginSettings::get( 'gateway_description', '' ),
			'supports'              => array( 'products' ),
			'ajaxUrl'               => admin_url( 'admin-ajax.php' ),
			'nonce'                 => wp_create_nonce( 'rfb_checkout' ),
			'defaultInstallments'   => (int) PluginSettings::get( 'default_installments', 12 ),
			'i18n'                  => array(
				'loading'      => __( 'در حال پردازش…', 'refah-beta' ),
				'credit'       => __( 'اعتبار: %s', 'refah-beta' ),
				'nationalCode' => __( 'کد ملی', 'refah-beta' ),
				'installments' => __( 'تعداد اقساط', 'refah-beta' ),
				'inquiry'      => __( 'استعلام اعتبار', 'refah-beta' ),
				'requestOtp'   => __( 'دریافت OTP', 'refah-beta' ),
				'otp'          => __( 'رمز یکبارمصرف', 'refah-beta' ),
				'consume'      => __( 'تأیید پرداخت اعتباری', 'refah-beta' ),
				'otpSent'      => __( 'رمز ارسال شد.', 'refah-beta' ),
				'ready'        => __( 'آماده ثبت سفارش.', 'refah-beta' ),
				'completeOtp'  => __( 'لطفاً OTP را تکمیل کنید.', 'refah-beta' ),
			),
		);
	}
}