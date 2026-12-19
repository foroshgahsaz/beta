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
			'installmentChoices'    => PluginSettings::installment_choices(),
			'i18n'                  => array(
				'loading'          => __( 'در حال پردازش…', 'refah-beta' ),
				'credit'           => __( 'اعتبار قابل استفاده: %s ریال', 'refah-beta' ),
				'nationalCode'     => __( 'کد ملی', 'refah-beta' ),
				'installments'     => __( 'تعداد اقساط', 'refah-beta' ),
				'startMonth'       => __( 'ماه شروع قسط', 'refah-beta' ),
				'inquiry'          => __( 'استعلام اعتبار', 'refah-beta' ),
				'continueOrder'    => __( 'ثبت سفارش و ادامه', 'refah-beta' ),
				'otp'              => __( 'رمز یکبارمصرف', 'refah-beta' ),
				'otpHint'          => __( 'رمز یکبارمصرف به موبایل ثبت‌شده در بانک ارسال می‌شود.', 'refah-beta' ),
				'resendOtp'        => __( 'ارسال مجدد', 'refah-beta' ),
				'finishPurchase'   => __( 'تأیید و پایان خرید', 'refah-beta' ),
				'back'             => __( 'بازگشت', 'refah-beta' ),
				'otpSent'          => __( 'رمز ارسال شد.', 'refah-beta' ),
				'ready'            => __( 'پرداخت تأیید شد.', 'refah-beta' ),
				'completeOtp'      => __( 'لطفاً فرایند پرداخت اعتباری را در پنجره تکمیل کنید.', 'refah-beta' ),
				'completeInquiry'  => __( 'ابتدا استعلام اعتبار را انجام دهید.', 'refah-beta' ),
				'seconds'          => __( 'ثانیه', 'refah-beta' ),
				'subtitle'         => __( 'پرداخت اعتباری بانک رفاه', 'refah-beta' ),
				'stepInquiry'      => __( 'استعلام اعتبار', 'refah-beta' ),
				'stepOtp'          => __( 'تأیید و OTP', 'refah-beta' ),
				'gatewayTitle'     => __( 'پرداخت اعتباری رفاه بتا', 'refah-beta' ),
				'gatewayHint'      => __( 'فرایند استعلام و تأیید در پنجره امن انجام می‌شود.', 'refah-beta' ),
				'openModal'        => __( 'شروع پرداخت اعتباری', 'refah-beta' ),
			),
		);
	}
}