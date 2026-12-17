<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Helpers\PersianDate;
use Refah\Beta\Security\Permissions;
use Refah\Beta\Services\SalesSyncService;

final class SalesPage {

	public static function render(): void {
		Permissions::require_manage();

		if ( isset( $_POST['rfb_sync_sales'] ) && check_admin_referer( 'rfb_sync_sales' ) ) {
			$ym     = sanitize_text_field( wp_unslash( (string) ( $_POST['year_month'] ?? PersianDate::current_year_month() ) ) );
			$result = ( new SalesSyncService() )->sync_month( $ym );
			echo '<div class="notice notice-info"><p>' . esc_html( wp_json_encode( $result ) ) . '</p></div>';
		}

		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'rfb_sales ORDER BY id DESC LIMIT 100', ARRAY_A );
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<h1><?php esc_html_e( 'مدیریت فروش', 'refah-beta' ); ?></h1>
			<form method="post" style="margin-bottom:1rem;">
				<?php wp_nonce_field( 'rfb_sync_sales' ); ?>
				<input name="year_month" placeholder="140201" value="<?php echo esc_attr( PersianDate::current_year_month() ); ?>" />
				<button class="button" type="submit" name="rfb_sync_sales" value="1"><?php esc_html_e( 'همگام‌سازی از بانک', 'refah-beta' ); ?></button>
			</form>
			<table class="widefat striped">
				<thead><tr><th>ID</th><th><?php esc_html_e( 'شناسه بانک', 'refah-beta' ); ?></th><th><?php esc_html_e( 'سفارش', 'refah-beta' ); ?></th><th><?php esc_html_e( 'مبلغ', 'refah-beta' ); ?></th><th><?php esc_html_e( 'اقساط', 'refah-beta' ); ?></th><th></th></tr></thead>
				<tbody>
				<?php foreach ( (array) $rows as $row ) : ?>
					<tr>
						<td><?php echo esc_html( (string) $row['id'] ); ?></td>
						<td><?php echo esc_html( (string) ( $row['bank_sale_id'] ?? '' ) ); ?></td>
						<td><?php echo esc_html( (string) ( $row['wc_order_id'] ?? '—' ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) $row['amount'] ) ); ?></td>
						<td><?php echo esc_html( (string) $row['number_of_installments'] ); ?></td>
						<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=rfb-sale-detail&sale_id=' . (int) $row['id'] ) ); ?>"><?php esc_html_e( 'مدیریت', 'refah-beta' ); ?></a></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}