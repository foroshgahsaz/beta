<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class InstallmentsPage {

	public static function render(): void {
		Permissions::require_manage();
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'rfb_installments ORDER BY id DESC LIMIT 200', ARRAY_A );
		LogsPage::table( __( 'مدیریت اقساط', 'refah-beta' ), $rows, array( 'bank_installment_id', 'sale_id', 'amount', 'status', 'overdue_date', 'is_setteled', 'is_deleted' ) );
	}
}