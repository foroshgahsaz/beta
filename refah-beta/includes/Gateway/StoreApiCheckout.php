<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

use Refah\Beta\Database\Repositories\TransactionRepository;
use Refah\Beta\Helpers\Currency;
use Refah\Beta\Services\CheckoutPaymentService;

/**
 * Checkout Blocks / Store API validation (same rules as classic checkout).
 */
final class StoreApiCheckout {

	public static function register(): void {
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( self::class, 'validate_order' ), 10, 2 );
		add_action( 'woocommerce_rest_checkout_process_payment_with_context', array( self::class, 'process_payment_context' ), 10, 2 );
	}

	/**
	 * @param \WC_Order                  $order
	 * @param \WP_REST_Request|\stdClass $request
	 */
	public static function validate_order( $order, $request ): void {
		$payment = null;
		if ( is_object( $request ) && isset( $request->payment_method ) ) {
			$payment = $request->payment_method;
		} elseif ( $request instanceof \WP_REST_Request ) {
			$payment = $request->get_param( 'payment_method' );
		}

		if ( 'refah_beta' !== $payment ) {
			return;
		}

		self::assert_payment_ready( $order );
	}

	/**
	 * @param mixed $context PaymentContext
	 * @param mixed $result  PaymentResult
	 */
	public static function process_payment_context( $context, &$result ): void {
		if ( ! is_object( $context ) || ! is_object( $result ) || ! method_exists( $context, 'get_payment_method_id' ) ) {
			return;
		}

		if ( 'refah_beta' !== $context->get_payment_method_id() ) {
			return;
		}

		$order = method_exists( $context, 'get_order' ) ? $context->get_order() : null;
		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		try {
			self::assert_payment_ready( $order );
		} catch ( \WC_REST_Exception $e ) {
			if ( method_exists( $result, 'set_status' ) ) {
				$result->set_status( 'failure' );
			}

			return;
		}

		$gateway = new RefahBetaGateway();
		$payment = $gateway->process_payment( $order->get_id() );

		if ( method_exists( $result, 'set_status' ) ) {
			$result->set_status( 'success' === ( $payment['result'] ?? '' ) ? 'success' : 'failure' );
		}
		if ( method_exists( $result, 'set_redirect_url' ) && ! empty( $payment['redirect'] ) ) {
			$result->set_redirect_url( $payment['redirect'] );
		}
	}

	public static function assert_payment_ready( \WC_Order $order ): void {
		$session_tx = WC()->session ? WC()->session->get( 'rfb_checkout_tx' ) : '';
		if ( ! is_string( $session_tx ) || '' === $session_tx ) {
			throw new \WC_REST_Exception( 'rfb_payment_incomplete', __( 'لطفاً پرداخت اعتباری را با OTP تکمیل کنید.', 'refah-beta' ), 400 );
		}

		global $wpdb;
		$repo = new TransactionRepository( $wpdb );
		$row  = $repo->find_by_internal_id( $session_tx );

		if ( null === $row || PaymentStateManager::BANK_CONFIRMED !== $row['state'] ) {
			throw new \WC_REST_Exception( 'rfb_payment_not_confirmed', __( 'پرداخت اعتباری تأیید نشده است.', 'refah-beta' ), 400 );
		}

		$expected = (int) ( $row['amount'] ?? 0 );
		$actual   = Currency::order_total_to_bank_amount( (float) $order->get_total() );
		if ( $expected !== $actual ) {
			throw new \WC_REST_Exception( 'rfb_amount_mismatch', __( 'مبلغ سفارش با تراکنش اعتباری همخوان نیست.', 'refah-beta' ), 400 );
		}
	}
}