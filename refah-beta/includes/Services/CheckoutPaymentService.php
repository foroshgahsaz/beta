<?php

declare(strict_types=1);

namespace Refah\Beta\Services;

use Refah\Beta\API\ApiException;
use Refah\Beta\API\BetaApi;
use Refah\Beta\API\BusinessStatus;
use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Database\Repositories\TransactionRepository;
use Refah\Beta\Gateway\PaymentStateManager;
use Refah\Beta\Helpers\Currency;
use Refah\Beta\Helpers\Validator;
use Refah\Beta\Security\DataSanitizer;
use Refah\Beta\Security\Encryption;
use Refah\Beta\Security\LogRedactor;
use Refah\Beta\Security\RateLimiter;

final class CheckoutPaymentService {

	public function __construct(
		private readonly BetaApi $api,
		private readonly TransactionRepository $transactions,
		private readonly Encryption $encryption,
		private readonly RateLimiter $rate_limiter
	) {}

	/**
	 * @return array<string, mixed>
	 */
	public function inquiry( string $national_code, string $ip_bucket ): array {
		$national_code = DataSanitizer::national_code( $national_code );
		if ( ! Validator::is_valid_iran_national_code( $national_code ) ) {
			return array( 'success' => false, 'message' => __( 'کد ملی نامعتبر است.', 'refah-beta' ) );
		}

		if ( ! $this->rate_limiter->allow( 'inquiry_' . $ip_bucket, 10, 300 ) ) {
			return array( 'success' => false, 'message' => __( 'تعداد درخواست زیاد است. بعداً تلاش کنید.', 'refah-beta' ) );
		}

		try {
			$response = $this->api->credit_inquiry( $national_code );
			$this->api->assert_business_success( $response, 'credit_inquiry' );
			$data = $response->data();
			if ( ! is_array( $data ) ) {
				return array( 'success' => false, 'message' => __( 'پاسخ بانک نامعتبر است.', 'refah-beta' ) );
			}

			$this->persist_inquiry( $national_code, $data, $response->business_status(), $response->message() );

			return array(
				'success' => true,
				'credit'  => isset( $data['credit'] ) ? (int) $data['credit'] : 0,
				'mobile'  => isset( $data['cellphone'] ) ? LogRedactor::mask_mobile( (string) $data['cellphone'] ) : '',
			);
		} catch ( ApiException $e ) {
			return array( 'success' => false, 'message' => BusinessStatus::message( $e->business_status(), $e->getMessage() ) );
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	public function valid_months(): array {
		try {
			$cached = get_transient( 'rfb_valid_months' );
			if ( is_array( $cached ) ) {
				return array( 'success' => true, 'months' => $cached );
			}

			$response = $this->api->valid_installment_months();
			$this->api->assert_business_success( $response, 'valid_months' );

			$data = $response->data();
			$map  = array();
			if ( is_array( $data ) ) {
				$inner = $data['data'] ?? $data;
				if ( is_array( $inner ) ) {
					foreach ( $inner as $key => $label ) {
						if ( is_string( $key ) ) {
							$map[ $key ] = is_string( $label ) ? $label : (string) $key;
						}
					}
				}
			}

			set_transient( 'rfb_valid_months', $map, HOUR_IN_SECONDS );

			return array( 'success' => true, 'months' => $map );
		} catch ( ApiException $e ) {
			return array( 'success' => false, 'message' => $e->getMessage() );
		}
	}

	/**
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	public function request_otp( string $national_code, array $input, float $cart_total, string $ip_bucket ): array {
		$snapshot = $this->build_sale_payload( $national_code, $input, $cart_total );
		if ( isset( $snapshot['error'] ) ) {
			return array( 'success' => false, 'message' => (string) $snapshot['error'] );
		}

		if ( ! $this->rate_limiter->allow( 'otp_' . $ip_bucket, 5, 120 ) ) {
			return array( 'success' => false, 'message' => __( 'درخواست OTP بیش از حد مجاز است.', 'refah-beta' ) );
		}

		$internal_id = wp_generate_uuid4();
		$request_id  = wp_generate_uuid4();

		$this->transactions->create(
			array(
				'internal_id'            => $internal_id,
				'request_id'               => $request_id,
				'national_code_hash'       => $this->transactions->national_code_hash( $national_code ),
				'amount'                   => $snapshot['amount'],
				'number_of_installments'   => $snapshot['number_of_installments'],
				'start_date'               => $snapshot['startDate'],
				'start_date_year_month'    => $snapshot['startDateYearMonth'],
				'title'                    => $snapshot['title'],
				'state'                    => PaymentStateManager::OTP_REQUESTED,
				'snapshot_hash'            => $snapshot['snapshot_hash'],
				'otp_requested_at'         => current_time( 'mysql', true ),
				'otp_expires_at'           => gmdate( 'Y-m-d H:i:s', time() + 120 ),
			)
		);

		try {
			unset( $snapshot['snapshot_hash'], $snapshot['error'] );
			$response = $this->api->request_sales_otp(
				$national_code,
				$snapshot,
				array( 'request_id' => $request_id )
			);

			if ( 4444 === $response->business_status() ) {
				return array(
					'success'     => false,
					'message'     => BusinessStatus::message( 4444, $response->message() ),
					'retry_after' => 30,
				);
			}

			$this->api->assert_business_success( $response, 'request_otp' );

			WC()->session->set( 'rfb_checkout_tx', $internal_id );

			return array(
				'success'        => true,
				'internal_id'    => $internal_id,
				'expires_in'     => 120,
				'mobile_masked'  => '',
			);
		} catch ( ApiException $e ) {
			return array( 'success' => false, 'message' => $e->getMessage() );
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	public function consume( string $national_code, string $otp, string $internal_id, float $cart_total, array $input ): array {
		$otp = DataSanitizer::otp( $otp );
		$row = $this->transactions->find_by_internal_id( $internal_id );
		if ( null === $row ) {
			return array( 'success' => false, 'message' => __( 'تراکنش یافت نشد.', 'refah-beta' ) );
		}

		$snapshot = $this->build_sale_payload( $national_code, $input, $cart_total );
		if ( ( $snapshot['snapshot_hash'] ?? '' ) !== ( $row['snapshot_hash'] ?? '' ) ) {
			return array( 'success' => false, 'message' => __( 'اطلاعات سبد خرید تغییر کرده است. OTP جدید بگیرید.', 'refah-beta' ) );
		}

		if ( ! empty( $row['otp_expires_at'] ) && strtotime( (string) $row['otp_expires_at'] ) < time() ) {
			return array( 'success' => false, 'message' => __( 'رمز یکبارمصرف منقضی شده است.', 'refah-beta' ) );
		}

		if ( PaymentStateManager::BANK_CONFIRMED === $row['state'] ) {
			return array( 'success' => true, 'internal_id' => $internal_id, 'bank_sale_id' => $row['bank_sale_id'] );
		}

		$payload = array(
			'title'                  => (string) $row['title'],
			'startDate'              => (string) $row['start_date'],
			'amount'                 => (int) $row['amount'],
			'numberOfInstallments'   => (int) $row['number_of_installments'],
			'otp'                    => $otp,
			'requestId'              => (string) $row['request_id'],
			'startDateYearMonth'     => (string) $row['start_date_year_month'],
		);

		$this->transactions->update( (int) $row['id'], array( 'state' => PaymentStateManager::CONSUME_PENDING ) );

		try {
			$response = $this->api->consume_credit(
				$national_code,
				$payload,
				array( 'request_id' => (string) $row['request_id'] )
			);
			$this->api->assert_business_success( $response, 'consume_credit' );

			$bank_sale_id = is_numeric( $response->data() ) ? (string) $response->data() : '';
			if ( '' === $bank_sale_id && is_array( $response->data() ) && isset( $response->data()['id'] ) ) {
				$bank_sale_id = (string) $response->data()['id'];
			}

			$this->transactions->update(
				(int) $row['id'],
				array(
					'state'        => PaymentStateManager::BANK_CONFIRMED,
					'bank_sale_id' => $bank_sale_id,
					'bank_status'  => $response->business_status(),
				)
			);

			WC()->session->set( 'rfb_checkout_tx', $internal_id );

			return array(
				'success'      => true,
				'internal_id'  => $internal_id,
				'bank_sale_id' => $bank_sale_id,
			);
		} catch ( ApiException $e ) {
			$this->transactions->update(
				(int) $row['id'],
				array(
					'state'      => PaymentStateManager::BANK_REJECTED,
					'last_error' => $e->getMessage(),
					'bank_status'=> $e->business_status(),
				)
			);

			return array( 'success' => false, 'message' => $e->getMessage() );
		} catch ( \Throwable $e ) {
			$this->transactions->update(
				(int) $row['id'],
				array( 'state' => PaymentStateManager::UNKNOWN_RESULT )
			);

			return array(
				'success' => false,
				'message' => __( 'نتیجه تراکنش نامشخص است. تراکنش برای بررسی ثبت شد.', 'refah-beta' ),
			);
		}
	}

	/**
	 * @param array<string, mixed> $input
	 * @return array<string, mixed>
	 */
	private function build_sale_payload( string $national_code, array $input, float $cart_total ): array {
		$national_code = DataSanitizer::national_code( $national_code );
		if ( ! Validator::is_valid_iran_national_code( $national_code ) ) {
			return array( 'error' => __( 'کد ملی نامعتبر است.', 'refah-beta' ) );
		}

		$amount = Currency::order_total_to_bank_amount( $cart_total );
		$min    = (int) PluginSettings::get( 'min_amount', 0 );
		$max    = (int) PluginSettings::get( 'max_amount', 0 );
		if ( $min > 0 && $amount < $min ) {
			return array( 'error' => __( 'مبلغ کمتر از حداقل مجاز است.', 'refah-beta' ) );
		}
		if ( $max > 0 && $amount > $max ) {
			return array( 'error' => __( 'مبلغ بیشتر از حداکثر مجاز است.', 'refah-beta' ) );
		}

		$installments = (int) ( $input['installments'] ?? PluginSettings::get( 'default_installments', 12 ) );
		$min_inst     = (int) PluginSettings::get( 'min_installments', 1 );
		$max_inst     = (int) PluginSettings::get( 'max_installments', 36 );
		$installments = max( $min_inst, min( $max_inst, $installments ) );

		$start_month = sanitize_text_field( (string) ( $input['start_month'] ?? '' ) );
		$title       = sanitize_text_field( (string) ( $input['title'] ?? get_bloginfo( 'name' ) ) );
		$start_date  = sanitize_text_field( (string) ( $input['start_date'] ?? gmdate( 'c' ) ) );

		$payload = array(
			'title'                  => $title,
			'startDate'              => $start_date,
			'amount'                 => $amount,
			'numberOfInstallments'   => $installments,
			'startDateYearMonth'     => str_replace( '/', '', $start_month ),
		);

		$payload['snapshot_hash'] = hash( 'sha256', wp_json_encode( $payload ) . $national_code );

		return $payload;
	}

	/**
	 * @param array<string, mixed> $data
	 */
	private function persist_inquiry( string $national_code, array $data, ?int $status, string $message ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'rfb_customer_inquiries';
		$enc   = $this->encryption->encrypt( $national_code );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'customer_user_id'        => get_current_user_id() ?: null,
				'national_code_hash'      => $this->transactions->national_code_hash( $national_code ),
				'national_code_encrypted' => $enc,
				'available_credit'        => isset( $data['credit'] ) ? (int) $data['credit'] : null,
				'cellphone_masked'        => isset( $data['cellphone'] ) ? LogRedactor::mask_mobile( (string) $data['cellphone'] ) : null,
				'bank_status'             => $status,
				'bank_message'            => $message,
				'ip_address'              => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : null,
				'inquired_at'             => current_time( 'mysql', true ),
				'created_at'              => current_time( 'mysql', true ),
			)
		);
	}
}