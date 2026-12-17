<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

use Refah\Beta\Core\ServiceContainer;
use Refah\Beta\Database\Repositories\TransactionRepository;
use Refah\Beta\Services\CheckoutPaymentService;

final class CheckoutHandler {

	public static function register(): void {
		$handler = new self();
		$actions = array(
			'rfb_credit_inquiry',
			'rfb_valid_months',
			'rfb_request_otp',
			'rfb_consume_credit',
		);

		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_' . $action, array( $handler, str_replace( 'rfb_', '', $action ) ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $handler, str_replace( 'rfb_', '', $action ) ) );
		}

		add_action( 'woocommerce_checkout_process', array( $handler, 'validate_checkout' ) );
	}

	public function credit_inquiry(): void {
		$this->verify_nonce();
		$national = isset( $_POST['national_code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['national_code'] ) ) : '';
		$result   = $this->payment_service()->inquiry( $national, $this->ip_bucket() );
		wp_send_json( $result );
	}

	public function valid_months(): void {
		$this->verify_nonce();
		wp_send_json( $this->payment_service()->valid_months() );
	}

	public function request_otp(): void {
		$this->verify_nonce();
		$national = isset( $_POST['national_code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['national_code'] ) ) : '';
		$input    = array(
			'installments' => isset( $_POST['installments'] ) ? (int) $_POST['installments'] : 0,
			'start_month'  => isset( $_POST['start_month'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['start_month'] ) ) : '',
			'start_date'   => isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['start_date'] ) ) : '',
		);

		$total = WC()->cart ? (float) WC()->cart->get_total( 'edit' ) : 0.0;
		wp_send_json( $this->payment_service()->request_otp( $national, $input, $total, $this->ip_bucket() ) );
	}

	public function consume_credit(): void {
		$this->verify_nonce();
		$national    = isset( $_POST['national_code'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['national_code'] ) ) : '';
		$otp         = isset( $_POST['otp'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['otp'] ) ) : '';
		$internal_id = isset( $_POST['internal_id'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['internal_id'] ) ) : '';
		$input       = array(
			'installments' => isset( $_POST['installments'] ) ? (int) $_POST['installments'] : 0,
			'start_month'  => isset( $_POST['start_month'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['start_month'] ) ) : '',
			'start_date'   => isset( $_POST['start_date'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['start_date'] ) ) : '',
		);

		$total = WC()->cart ? (float) WC()->cart->get_total( 'edit' ) : 0.0;
		wp_send_json( $this->payment_service()->consume( $national, $otp, $internal_id, $total, $input ) );
	}

	public function validate_checkout(): void {
		if ( empty( $_POST['payment_method'] ) || 'refah_beta' !== $_POST['payment_method'] ) {
			return;
		}

		$tx = WC()->session ? WC()->session->get( 'rfb_checkout_tx' ) : '';
		if ( ! $tx ) {
			wc_add_notice( __( 'لطفاً پرداخت اعتباری را با OTP تکمیل کنید.', 'refah-beta' ), 'error' );
		}
	}

	private function payment_service(): CheckoutPaymentService {
		global $wpdb;
		$c = ServiceContainer::instance();

		return new CheckoutPaymentService(
			$c->beta_api(),
			new TransactionRepository( $wpdb ),
			$c->encryption(),
			$c->rate_limiter()
		);
	}

	private function verify_nonce(): void {
		if ( ! check_ajax_referer( 'rfb_checkout', 'nonce', false ) ) {
			wp_send_json( array( 'success' => false, 'message' => __( 'نشست نامعتبر است.', 'refah-beta' ) ), 403 );
		}
	}

	private function ip_bucket(): string {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : 'cli';

		return md5( $ip . ( is_user_logged_in() ? (string) get_current_user_id() : WC()->session?->get_customer_id() ) );
	}
}