<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class AuditPage {

	public static function render(): void {
		Permissions::require_manage();
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'rfb_audit_logs ORDER BY id DESC LIMIT 200', ARRAY_A );
		LogsPage::table( __( 'تاریخچه ممیزی', 'refah-beta' ), $rows, array( 'operation_type', 'target_type', 'target_id', 'result', 'created_at' ) );
	}
}