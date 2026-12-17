<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\API\ApiException;
use Refah\Beta\Security\Permissions;
use Refah\Beta\Services\InstallmentsSyncService;
use Refah\Beta\Services\MerchantOperationsService;

final class SaleDetailPage {

	public static function render(): void {
		Permissions::require_manage();

		$sale_id = isset( $_GET['sale_id'] ) ? (int) $_GET['sale_id'] : 0;
		if ( $sale_id < 1 ) {
			wp_safe_redirect( admin_url( 'admin.php?page=rfb-sales' ) );
			exit;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'rfb_sales';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sale = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $sale_id ), ARRAY_A );
		if ( ! is_array( $sale ) ) {
			wp_die( esc_html__( 'فروش یافت نشد.', 'refah-beta' ) );
		}

		$ops = new MerchantOperationsService();

		if ( isset( $_POST['rfb_sync_inst'] ) && check_admin_referer( 'rfb_sale_' . $sale_id ) ) {
			$n = ( new InstallmentsSyncService() )->sync_sale( $sale_id, (string) ( $sale['bank_sale_id'] ?? '' ) );
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( '%d قسط همگام شد.', 'refah-beta' ), $n ) ) . '</p></div>';
		}

		if ( isset( $_POST['rfb_delete_sale'] ) && check_admin_referer( 'rfb_sale_' . $sale_id ) ) {
			try {
				$ops->delete_sale( (string) $sale['bank_sale_id'] );
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'فروش در بانک حذف شد.', 'refah-beta' ) . '</p></div>';
			} catch ( ApiException $e ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
			}
		}

		if ( isset( $_POST['rfb_request_edit'] ) && check_admin_referer( 'rfb_sale_' . $sale_id ) ) {
			$payload = self::edit_payload_from_post();
			try {
				$ops->request_sale_edit( (string) $sale['bank_sale_id'], $payload );
				echo '<div class="notice notice-info"><p>' . esc_html__( 'درخواست ویرایش ارسال شد. OTP مشتری را وارد کنید.', 'refah-beta' ) . '</p></div>';
			} catch ( ApiException $e ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
			}
		}

		if ( isset( $_POST['rfb_confirm_edit'] ) && check_admin_referer( 'rfb_sale_' . $sale_id ) ) {
			$payload = self::edit_payload_from_post();
			$payload['otp'] = sanitize_text_field( wp_unslash( (string) ( $_POST['edit_otp'] ?? '' ) ) );
			try {
				$ops->edit_sale( (string) $sale['bank_sale_id'], $payload );
				echo '<div class="notice notice-success"><p>' . esc_html__( 'فروش ویرایش شد.', 'refah-beta' ) . '</p></div>';
			} catch ( ApiException $e ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
			}
		}

		if ( isset( $_POST['rfb_delete_inst'] ) && check_admin_referer( 'rfb_sale_' . $sale_id ) ) {
			$inst_id = sanitize_text_field( wp_unslash( (string) ( $_POST['installment_id'] ?? '' ) ) );
			try {
				$ops->delete_installment( (string) $sale['bank_sale_id'], $inst_id );
				echo '<div class="notice notice-warning"><p>' . esc_html__( 'قسط حذف شد.', 'refah-beta' ) . '</p></div>';
			} catch ( ApiException $e ) {
				echo '<div class="notice notice-error"><p>' . esc_html( $e->getMessage() ) . '</p></div>';
			}
		}

		$inst = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . 'rfb_installments WHERE sale_id = %d ORDER BY id DESC', $sale_id ),
			ARRAY_A
		);
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<h1><?php esc_html_e( 'جزئیات فروش', 'refah-beta' ); ?> #<?php echo esc_html( (string) $sale_id ); ?></h1>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=rfb-sales' ) ); ?>">&larr; <?php esc_html_e( 'بازگشت', 'refah-beta' ); ?></a></p>

			<table class="widefat"><tbody>
				<tr><th><?php esc_html_e( 'شناسه بانک', 'refah-beta' ); ?></th><td><?php echo esc_html( (string) ( $sale['bank_sale_id'] ?? '' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'سفارش WC', 'refah-beta' ); ?></th><td><?php echo esc_html( (string) ( $sale['wc_order_id'] ?? '—' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'مبلغ', 'refah-beta' ); ?></th><td><?php echo esc_html( number_format_i18n( (int) $sale['amount'] ) ); ?></td></tr>
			</tbody></table>

			<form method="post" style="margin-top:1rem;"><?php wp_nonce_field( 'rfb_sale_' . $sale_id ); ?>
				<button class="button" name="rfb_sync_inst" value="1"><?php esc_html_e( 'همگام‌سازی اقساط', 'refah-beta' ); ?></button>
				<button class="button button-secondary" name="rfb_delete_sale" value="1" onclick="return confirm('<?php echo esc_js( __( 'حذف کامل فروش در بانک برگشت‌ناپذیر است. ادامه؟', 'refah-beta' ) ); ?>');"><?php esc_html_e( 'حذف کامل فروش در بانک', 'refah-beta' ); ?></button>
			</form>

			<h2><?php esc_html_e( 'ویرایش فروش', 'refah-beta' ); ?></h2>
			<form method="post"><?php wp_nonce_field( 'rfb_sale_' . $sale_id ); ?>
				<table class="form-table">
					<tr><th><?php esc_html_e( 'عنوان', 'refah-beta' ); ?></th><td><input name="edit_title" class="regular-text" value="<?php echo esc_attr( (string) $sale['title'] ); ?>" /></td></tr>
					<tr><th><?php esc_html_e( 'مبلغ', 'refah-beta' ); ?></th><td><input name="edit_amount" type="number" value="<?php echo esc_attr( (string) $sale['amount'] ); ?>" /></td></tr>
					<tr><th><?php esc_html_e( 'اقساط', 'refah-beta' ); ?></th><td><input name="edit_installments" type="number" value="<?php echo esc_attr( (string) $sale['number_of_installments'] ); ?>" /></td></tr>
					<tr><th><?php esc_html_e( 'ماه شروع', 'refah-beta' ); ?></th><td><input name="edit_start_month" value="<?php echo esc_attr( (string) ( $sale['start_date_year_month'] ?? '' ) ); ?>" /></td></tr>
					<tr><th>OTP</th><td><input name="edit_otp" /></td></tr>
				</table>
				<button class="button" name="rfb_request_edit" value="1"><?php esc_html_e( 'درخواست OTP ویرایش', 'refah-beta' ); ?></button>
				<button class="button button-primary" name="rfb_confirm_edit" value="1"><?php esc_html_e( 'ثبت ویرایش با OTP', 'refah-beta' ); ?></button>
			</form>

			<h2><?php esc_html_e( 'اقساط', 'refah-beta' ); ?></h2>
			<table class="widefat striped">
				<thead><tr><th>ID</th><th><?php esc_html_e( 'مبلغ', 'refah-beta' ); ?></th><th><?php esc_html_e( 'وضعیت', 'refah-beta' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( (array) $inst as $row ) : ?>
					<tr>
						<td><?php echo esc_html( (string) $row['bank_installment_id'] ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) $row['amount'] ) ); ?></td>
						<td><?php echo esc_html( (string) ( $row['status_title'] ?? $row['status'] ) ); ?></td>
						<td>
							<form method="post" style="display:inline;"><?php wp_nonce_field( 'rfb_sale_' . $sale_id ); ?>
								<input type="hidden" name="installment_id" value="<?php echo esc_attr( (string) $row['bank_installment_id'] ); ?>" />
								<button class="button-link-delete" name="rfb_delete_inst" value="1" onclick="return confirm('<?php echo esc_js( __( 'حذف قسط؟', 'refah-beta' ) ); ?>');"><?php esc_html_e( 'حذف', 'refah-beta' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * @return array<string, mixed>
	 */
	private static function edit_payload_from_post(): array {
		return array(
			'title'                => sanitize_text_field( wp_unslash( (string) ( $_POST['edit_title'] ?? '' ) ) ),
			'amount'               => (int) ( $_POST['edit_amount'] ?? 0 ),
			'numberOfInstallments' => (int) ( $_POST['edit_installments'] ?? 0 ),
			'startDateYearMonth'   => sanitize_text_field( wp_unslash( (string) ( $_POST['edit_start_month'] ?? '' ) ) ),
			'startDate'            => gmdate( 'c' ),
		);
	}
}