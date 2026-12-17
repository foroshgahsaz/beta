<?php

declare(strict_types=1);

namespace Refah\Beta\Frontend;

final class Assets {

	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function enqueue(): void {
		$is_checkout = is_checkout() || ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout' ) );
		if ( ! $is_checkout ) {
			return;
		}

		wp_enqueue_style(
			'rfb-checkout',
			RFB_PLUGIN_URL . 'assets/css/checkout.css',
			array(),
			RFB_VERSION
		);

		wp_enqueue_script(
			'rfb-checkout',
			RFB_PLUGIN_URL . 'assets/js/checkout.js',
			array( 'jquery' ),
			RFB_VERSION,
			true
		);

		wp_localize_script(
			'rfb-checkout',
			'rfbCheckout',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'rfb_checkout' ),
				'i18n'    => array(
					'loading'  => __( 'در حال پردازش…', 'refah-beta' ),
					'error'    => __( 'خطا در ارتباط با سرور.', 'refah-beta' ),
					'credit'   => __( 'اعتبار قابل استفاده: %s', 'refah-beta' ),
					'otpSent'  => __( 'رمز یکبارمصرف ارسال شد.', 'refah-beta' ),
					'ready'    => __( 'پرداخت اعتباری تأیید شد. اکنون می‌توانید سفارش را ثبت کنید.', 'refah-beta' ),
				),
			)
		);
	}
}