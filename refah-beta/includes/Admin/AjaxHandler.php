<?php

declare(strict_types=1);

namespace Refah\Beta\Admin;

use Refah\Beta\Security\Permissions;

final class AjaxHandler {

	public static function register(): void {
		add_action( 'wp_ajax_rfb_export_sales', array( self::class, 'export_sales' ) );
	}

	public static function export_sales(): void {
		Permissions::require_manage();
		check_ajax_referer( 'rfb_export_sales' );

		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT bank_sale_id, wc_order_id, amount, number_of_installments, created_at FROM ' . $wpdb->prefix . 'rfb_sales ORDER BY id DESC', ARRAY_A );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=rfb-sales.csv' );
		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}
		fputcsv( $out, array( 'bank_sale_id', 'wc_order_id', 'amount', 'installments', 'created_at' ) );
		foreach ( (array) $rows as $row ) {
			fputcsv( $out, array_values( $row ) );
		}
		fclose( $out );
		exit;
	}
}