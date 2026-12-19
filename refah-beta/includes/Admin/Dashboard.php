<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\API\TokenManager;
use Refah\Beta\Core\ServiceContainer;
use Refah\Beta\Database\Repositories\TransactionRepository;
use Refah\Beta\Security\Permissions;

final class Dashboard {

	public static function render(): void {
		Permissions::require_manage();
		global $wpdb;

		$sales_count = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'rfb_sales' );
		$sales_sum   = (int) $wpdb->get_var( 'SELECT COALESCE(SUM(amount),0) FROM ' . $wpdb->prefix . 'rfb_sales' );
		$inq_count   = (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . $wpdb->prefix . 'rfb_customer_inquiries' );
		$unresolved  = count( ( new TransactionRepository( $wpdb ) )->unresolved() );

		$auth        = new \Refah\Beta\API\Authentication( ServiceContainer::instance()->encryption() );
		$token_mgr   = new TokenManager( $auth, ServiceContainer::instance()->encryption() );
		$token_exp   = $token_mgr->expires_at();
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<div class="rfb-hero">
				<h1><?php esc_html_e( 'داشبورد رفاه بتا', 'refah-beta' ); ?></h1>
				<p><?php esc_html_e( 'نمای کلی فروش اعتباری، استعلام‌ها و وضعیت اتصال به بانک.', 'refah-beta' ); ?></p>
			</div>
			<div class="rfb-cards">
				<div class="rfb-card"><strong><?php echo esc_html( number_format_i18n( $sales_sum ) ); ?></strong><span><?php esc_html_e( 'جمع فروش اعتباری', 'refah-beta' ); ?></span></div>
				<div class="rfb-card"><strong><?php echo esc_html( (string) $sales_count ); ?></strong><span><?php esc_html_e( 'تعداد فروش', 'refah-beta' ); ?></span></div>
				<div class="rfb-card"><strong><?php echo esc_html( (string) $inq_count ); ?></strong><span><?php esc_html_e( 'استعلام‌ها', 'refah-beta' ); ?></span></div>
				<div class="rfb-card"><strong><?php echo esc_html( (string) $unresolved ); ?></strong><span><?php esc_html_e( 'تراکنش‌های نیازمند بررسی', 'refah-beta' ); ?></span></div>
			</div>
			<p class="rfb-meta-bar"><?php esc_html_e( 'انقضای توکن:', 'refah-beta' ); ?> <strong><?php echo $token_exp ? esc_html( wp_date( 'Y-m-d H:i', $token_exp ) ) : '—'; ?></strong></p>
		</div>
		<?php
	}
}