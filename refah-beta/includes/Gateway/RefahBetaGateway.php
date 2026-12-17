<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Database\Repositories\TransactionRepository;
use Refah\Beta\Gateway\PaymentStateManager;
use Refah\Beta\Helpers\Currency;

final class RefahBetaGateway extends \WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'refah_beta';
		$this->icon               = apply_filters( 'rfb_gateway_icon', '' );
		$this->has_fields         = true;
		$this->method_title       = __( 'رفاه بتا', 'refah-beta' );
		$this->method_description = __( 'پرداخت اعتباری بانک رفاه – بتا', 'refah-beta' );
		$this->supports           = array( 'products' );

		$this->title       = (string) PluginSettings::get( 'gateway_title', 'رفاه بتا' );
		$this->description = (string) PluginSettings::get( 'gateway_description', '' );

		$this->init_form_fields();
		$this->init_settings();
		$this->enabled = PluginSettings::is_gateway_enabled() ? 'yes' : 'no';

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function is_available(): bool {
		if ( ! parent::is_available() || ! PluginSettings::is_gateway_enabled() ) {
			return false;
		}

		if ( 'yes' === PluginSettings::get( 'registered_only', 'no' ) && ! is_user_logged_in() ) {
			return false;
		}

		if ( 'no' === PluginSettings::get( 'guest_checkout', 'yes' ) && ! is_user_logged_in() ) {
			return false;
		}

		return GatewayEligibility::cart_is_eligible() && GatewayEligibility::user_role_allowed();
	}

	public function payment_fields(): void {
		if ( $this->description ) {
			echo wp_kses_post( wpautop( wptexturize( $this->description ) ) );
		}

		wc_get_template(
			'checkout/payment-fields.php',
			array(),
			'',
			RFB_PLUGIN_DIR . 'templates/frontend/'
		);
	}

	/**
	 * @param int $order_id
	 * @return array<string, mixed>
	 */
	public function process_payment( $order_id ): array {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return array( 'result' => 'fail' );
		}

		$session_tx = WC()->session ? WC()->session->get( 'rfb_checkout_tx' ) : '';
		if ( ! is_string( $session_tx ) || '' === $session_tx ) {
			wc_add_notice( __( 'لطفاً فرآیند استعلام اعتبار و OTP را تکمیل کنید.', 'refah-beta' ), 'error' );

			return array( 'result' => 'fail' );
		}

		global $wpdb;
		$repo = new TransactionRepository( $wpdb );
		$row  = $repo->find_by_internal_id( $session_tx );

		if ( null === $row || PaymentStateManager::BANK_CONFIRMED !== $row['state'] ) {
			wc_add_notice( __( 'پرداخت اعتباری هنوز تأیید نشده است.', 'refah-beta' ), 'error' );

			return array( 'result' => 'fail' );
		}

		$expected_amount = (int) ( $row['amount'] ?? 0 );
		$order_amount    = Currency::order_total_to_bank_amount( (float) $order->get_total() );
		if ( $expected_amount !== $order_amount ) {
			wc_add_notice( __( 'مبلغ سفارش با تراکنش اعتباری مطابقت ندارد.', 'refah-beta' ), 'error' );

			return array( 'result' => 'fail' );
		}

		$repo->update(
			(int) $row['id'],
			array(
				'wc_order_id' => $order_id,
				'state'       => PaymentStateManager::ORDER_CREATED,
			)
		);

		$this->record_sale( $order, $row );

		$success_status = (string) PluginSettings::get( 'order_status_success', 'processing' );
		$order->set_status( $success_status );
		$order->payment_complete( (string) ( $row['bank_sale_id'] ?? '' ) );
		$order->add_order_note(
			sprintf(
				/* translators: %s: bank sale id */
				__( 'پرداخت اعتباری رفاه بتا تأیید شد. شناسه فروش بانک: %s', 'refah-beta' ),
				$row['bank_sale_id'] ?? '-'
			)
		);

		WC()->cart->empty_cart();
		if ( WC()->session ) {
			WC()->session->set( 'rfb_checkout_tx', null );
		}

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * @param array<string, mixed> $tx
	 */
	private function record_sale( \WC_Order $order, array $tx ): void {
		global $wpdb;
		$table = $wpdb->prefix . 'rfb_sales';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'bank_sale_id'           => $tx['bank_sale_id'] ?? null,
				'request_id'             => $tx['request_id'] ?? null,
				'wc_order_id'            => $order->get_id(),
				'customer_user_id'       => $order->get_user_id() ?: null,
				'national_code_hash'     => $tx['national_code_hash'] ?? '',
				'title'                  => $tx['title'] ?? '',
				'amount'                 => (int) ( $tx['amount'] ?? 0 ),
				'number_of_installments' => (int) ( $tx['number_of_installments'] ?? 0 ),
				'start_date'             => $tx['start_date'] ?? null,
				'start_date_year_month'  => $tx['start_date_year_month'] ?? null,
				'bank_status'            => $tx['bank_status'] ?? null,
				'created_at'             => current_time( 'mysql', true ),
				'updated_at'             => current_time( 'mysql', true ),
			)
		);
	}

	public function process_admin_options(): bool {
		$saved = parent::process_admin_options();
		$enabled = $this->get_option( 'enabled', 'no' );
		PluginSettings::update( array( 'gateway_enabled' => 'yes' === $enabled ? 'yes' : 'no' ) );

		return $saved;
	}

	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled' => array(
				'title'   => __( 'فعال', 'refah-beta' ),
				'type'    => 'checkbox',
				'label'   => __( 'فعال‌سازی درگاه رفاه بتا', 'refah-beta' ),
				'default' => 'no',
			),
		);
	}
}