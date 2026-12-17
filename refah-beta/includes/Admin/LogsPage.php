<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class LogsPage {

	public static function render(): void {
		Permissions::require_manage();
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . $wpdb->prefix . 'rfb_api_logs ORDER BY id DESC LIMIT 200', ARRAY_A );
		self::table( __( 'لاگ API', 'refah-beta' ), $rows, array( 'service_name', 'http_method', 'http_status', 'business_status', 'result', 'requested_at' ) );
	}

	/**
	 * @param list<array<string, mixed>> $rows
	 * @param list<string>              $columns
	 */
	public static function table( string $title, array $rows, array $columns ): void {
		?>
		<div class="wrap rfb-admin" dir="rtl">
			<h1><?php echo esc_html( $title ); ?></h1>
			<table class="widefat striped">
				<thead><tr><?php foreach ( $columns as $col ) : ?><th><?php echo esc_html( $col ); ?></th><?php endforeach; ?></tr></thead>
				<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<tr><?php foreach ( $columns as $col ) : ?><td><?php echo esc_html( (string) ( $row[ $col ] ?? '' ) ); ?></td><?php endforeach; ?></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}