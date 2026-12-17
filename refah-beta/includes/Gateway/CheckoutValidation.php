<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

final class CheckoutValidation {

	public static function register(): void {
		add_action( 'woocommerce_checkout_process', array( self::class, 'classic_validate' ) );
		StoreApiCheckout::register();
	}

	public static function classic_validate(): void {
		if ( empty( $_POST['payment_method'] ) || 'refah_beta' !== $_POST['payment_method'] ) {
			return;
		}

		if ( ! GatewayEligibility::cart_is_eligible() ) {
			wc_add_notice( __( 'سبد خرید برای پرداخت اعتباری واجد شرایط نیست.', 'refah-beta' ), 'error' );
		}

		$session_tx = WC()->session ? WC()->session->get( 'rfb_checkout_tx' ) : '';
		if ( ! $session_tx ) {
			wc_add_notice( __( 'لطفاً پرداخت اعتباری را با OTP تکمیل کنید.', 'refah-beta' ), 'error' );
		}
	}
}