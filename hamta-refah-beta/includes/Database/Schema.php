<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Database;

/**
 * Database table definitions for dbDelta().
 */
final class Schema {

	/**
	 * @return array<string, string> Map of logical table key => CREATE TABLE SQL.
	 */
	public static function get_definitions( string $prefix, string $charset_collate ): array {
		$sales          = $prefix . 'hrb_sales';
		$installments   = $prefix . 'hrb_installments';
		$inquiries      = $prefix . 'hrb_customer_inquiries';
		$api_logs       = $prefix . 'hrb_api_logs';
		$transactions   = $prefix . 'hrb_transactions';
		$requests       = $prefix . 'hrb_requests';
		$audit_logs     = $prefix . 'hrb_audit_logs';

		return array(
			'sales'        => "CREATE TABLE {$sales} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				bank_sale_id varchar(64) DEFAULT NULL,
				request_id char(36) DEFAULT NULL,
				wc_order_id bigint(20) unsigned DEFAULT NULL,
				customer_user_id bigint(20) unsigned DEFAULT NULL,
				national_code_hash char(64) NOT NULL,
				national_code_encrypted text DEFAULT NULL,
				title varchar(255) NOT NULL DEFAULT '',
				amount bigint(20) NOT NULL DEFAULT 0,
				number_of_installments smallint(5) unsigned NOT NULL DEFAULT 0,
				start_date varchar(32) DEFAULT NULL,
				start_date_year_month varchar(6) DEFAULT NULL,
				project_type tinyint(3) DEFAULT NULL,
				description text DEFAULT NULL,
				bank_status int(11) DEFAULT NULL,
				synced_at datetime DEFAULT NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY bank_sale_id (bank_sale_id),
				KEY request_id (request_id),
				KEY wc_order_id (wc_order_id),
				KEY national_code_hash (national_code_hash),
				KEY created_at (created_at)
			) {$charset_collate};",
			'installments' => "CREATE TABLE {$installments} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				sale_id bigint(20) unsigned NOT NULL,
				bank_installment_id varchar(64) NOT NULL,
				bank_order_id varchar(64) DEFAULT NULL,
				amount bigint(20) NOT NULL DEFAULT 0,
				overdue_date varchar(32) DEFAULT NULL,
				settel_date varchar(32) DEFAULT NULL,
				is_setteled tinyint(1) NOT NULL DEFAULT 0,
				status varchar(32) DEFAULT NULL,
				status_title varchar(191) DEFAULT NULL,
				is_deleted tinyint(1) NOT NULL DEFAULT 0,
				raw_payload longtext DEFAULT NULL,
				synced_at datetime DEFAULT NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY sale_installment (sale_id, bank_installment_id),
				KEY sale_id (sale_id),
				KEY status (status),
				KEY is_deleted (is_deleted)
			) {$charset_collate};",
			'inquiries'    => "CREATE TABLE {$inquiries} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				customer_user_id bigint(20) unsigned DEFAULT NULL,
				session_key_hash char(64) DEFAULT NULL,
				national_code_hash char(64) NOT NULL,
				national_code_encrypted text DEFAULT NULL,
				available_credit bigint(20) DEFAULT NULL,
				cellphone_masked varchar(32) DEFAULT NULL,
				bank_status int(11) DEFAULT NULL,
				bank_message text DEFAULT NULL,
				ip_address varchar(45) DEFAULT NULL,
				user_agent varchar(255) DEFAULT NULL,
				inquired_at datetime NOT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY customer_user_id (customer_user_id),
				KEY national_code_hash (national_code_hash),
				KEY inquired_at (inquired_at)
			) {$charset_collate};",
			'api_logs'     => "CREATE TABLE {$api_logs} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				service_name varchar(64) NOT NULL,
				http_method varchar(10) NOT NULL,
				endpoint varchar(512) NOT NULL,
				request_id char(36) DEFAULT NULL,
				wc_order_id bigint(20) unsigned DEFAULT NULL,
				bank_sale_id varchar(64) DEFAULT NULL,
				http_status smallint(5) unsigned DEFAULT NULL,
				business_status int(11) DEFAULT NULL,
				result varchar(32) DEFAULT NULL,
				duration_ms int(11) unsigned DEFAULT NULL,
				error_message text DEFAULT NULL,
				requested_at datetime NOT NULL,
				responded_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY service_name (service_name),
				KEY business_status (business_status),
				KEY requested_at (requested_at),
				KEY request_id (request_id)
			) {$charset_collate};",
			'transactions' => "CREATE TABLE {$transactions} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				internal_id char(36) NOT NULL,
				request_id char(36) NOT NULL,
				wc_order_id bigint(20) unsigned DEFAULT NULL,
				sale_id bigint(20) unsigned DEFAULT NULL,
				national_code_hash char(64) NOT NULL,
				amount bigint(20) NOT NULL DEFAULT 0,
				number_of_installments smallint(5) unsigned NOT NULL DEFAULT 0,
				start_date varchar(32) DEFAULT NULL,
				start_date_year_month varchar(6) DEFAULT NULL,
				title varchar(255) NOT NULL DEFAULT '',
				state varchar(64) NOT NULL DEFAULT 'initialized',
				bank_sale_id varchar(64) DEFAULT NULL,
				bank_status int(11) DEFAULT NULL,
				last_error text DEFAULT NULL,
				snapshot_hash char(64) DEFAULT NULL,
				otp_requested_at datetime DEFAULT NULL,
				otp_expires_at datetime DEFAULT NULL,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY internal_id (internal_id),
				UNIQUE KEY request_id (request_id),
				KEY wc_order_id (wc_order_id),
				KEY state (state),
				KEY created_at (created_at)
			) {$charset_collate};",
			'requests'     => "CREATE TABLE {$requests} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				request_id char(36) NOT NULL,
				transaction_id bigint(20) unsigned DEFAULT NULL,
				operation varchar(64) NOT NULL,
				idempotency_key char(64) DEFAULT NULL,
				payload_hash char(64) DEFAULT NULL,
				response_status int(11) DEFAULT NULL,
				is_resolved tinyint(1) NOT NULL DEFAULT 0,
				created_at datetime NOT NULL,
				updated_at datetime NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY request_id (request_id),
				KEY transaction_id (transaction_id),
				KEY idempotency_key (idempotency_key)
			) {$charset_collate};",
			'audit_logs'   => "CREATE TABLE {$audit_logs} (
				id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
				user_id bigint(20) unsigned NOT NULL,
				operation_type varchar(64) NOT NULL,
				target_type varchar(64) DEFAULT NULL,
				target_id varchar(64) DEFAULT NULL,
				previous_state text DEFAULT NULL,
				new_state text DEFAULT NULL,
				result varchar(32) DEFAULT NULL,
				context text DEFAULT NULL,
				created_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY user_id (user_id),
				KEY operation_type (operation_type),
				KEY created_at (created_at)
			) {$charset_collate};",
		);
	}

	/**
	 * @return list<string> Fully qualified table names.
	 */
	public static function get_table_names( string $prefix ): array {
		return array(
			$prefix . 'hrb_sales',
			$prefix . 'hrb_installments',
			$prefix . 'hrb_customer_inquiries',
			$prefix . 'hrb_api_logs',
			$prefix . 'hrb_transactions',
			$prefix . 'hrb_requests',
			$prefix . 'hrb_audit_logs',
		);
	}

	public static function expected_table_count(): int {
		return 7;
	}
}