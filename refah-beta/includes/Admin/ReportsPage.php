<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class ReportsPage {

	public static function render(): void {
		Permissions::require_manage();
		$export_url = wp_nonce_url( admin_url( 'admin-ajax.php?action=rfb_export_sales' ), 'rfb_export_sales' );
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<h1><?php esc_html_e( 'گزارش‌ها', 'refah-beta' ); ?></h1>
			<p><a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'خروجی CSV فروش', 'refah-beta' ); ?></a></p>
		</div>
		<?php
	}
}