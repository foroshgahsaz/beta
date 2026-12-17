<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class CustomersPage {

	public static function render(): void {
		Permissions::require_manage();
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT id, customer_user_id, available_credit, cellphone_masked, bank_status, inquired_at FROM ' . $wpdb->prefix . 'rfb_customer_inquiries ORDER BY id DESC LIMIT 200', ARRAY_A );
		LogsPage::table( __( 'مشتریان / استعلام‌ها', 'refah-beta' ), $rows, array( 'id', 'customer_user_id', 'available_credit', 'cellphone_masked', 'bank_status', 'inquired_at' ) );
	}
}