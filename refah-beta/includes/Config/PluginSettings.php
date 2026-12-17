<?php

declare(strict_types=1);

namespace Refah\Beta\Config;

/**
 * Plugin configuration stored in wp_options (merged with defaults).
 */
final class PluginSettings {

	public const OPTION_KEY = 'rfb_settings';

	/** @var array<string, mixed>|null */
	private static ?array $cache = null;

	/**
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'gateway_enabled'              => 'no',
			'api_base_url'                 => 'https://api.rb24.ir',
			'token_path'                   => '/connect/token',
			'client_id'                    => '',
			'client_secret_enc'            => '',
			'api_key_enc'                  => '',
			'terminal_name'                => '',
			'grant_type'                   => 'client_credentials',
			'token_request_format'         => 'form',
			'api_auth_header_mode'         => 'bearer',
			'installments_http_method'     => 'GET',
			'auto_renew_token'             => 'yes',
			'request_timeout'              => 30,
			'retry_count'                  => 2,
			'api_logging'                  => 'yes',
			'debug_mode'                   => 'no',
			'enforce_https'                => 'yes',
			'amount_unit'                  => 'rial',
			'store_currency_factor'        => 1,
			'gateway_title'                => 'رفاه بتا',
			'gateway_description'          => 'پرداخت اعتباری بانک رفاه – بتا',
			'min_amount'                   => 0,
			'max_amount'                   => 0,
			'min_installments'             => 1,
			'max_installments'             => 36,
			'default_installments'         => 12,
			'allow_installment_choice'     => 'yes',
			'allow_start_month_choice'     => 'yes',
			'use_bank_valid_months_only'   => 'yes',
			'guest_checkout'               => 'yes',
			'registered_only'              => 'no',
			'order_status_success'         => 'processing',
			'order_status_pending_bank'    => 'pending',
			'order_status_unresolved'      => 'on-hold',
			'api_log_retention_days'       => 30,
			'allow_data_removal_on_uninstall' => 'no',
			'support_variable_products'    => 'yes',
			'allowed_product_ids'          => '',
			'restricted_product_ids'       => '',
			'allowed_category_ids'         => '',
			'restricted_category_ids'      => '',
			'allowed_roles'                => array(),
		);
	}

	/**
	 * Production profile per bank integration package (form token + Bearer + GET installments).
	 *
	 * @return array<string, mixed>
	 */
	public static function production_profile(): array {
		return array(
			'token_request_format'     => 'form',
			'api_auth_header_mode'     => 'bearer',
			'installments_http_method' => 'GET',
			'grant_type'               => 'client_credentials',
			'enforce_https'            => 'yes',
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		if ( null !== self::$cache ) {
			return self::$cache;
		}

		$stored = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}

		self::$cache = array_merge( self::defaults(), $stored );

		return self::$cache;
	}

	public static function get( string $key, mixed $default = null ): mixed {
		$all = self::all();

		return $all[ $key ] ?? $default;
	}

	public static function is_gateway_enabled(): bool {
		return 'yes' === self::get( 'gateway_enabled', 'no' );
	}

	public static function clear_cache(): void {
		self::$cache = null;
	}

	/**
	 * @param array<string, mixed> $values
	 */
	public static function update( array $values ): void {
		$current = self::all();
		$merged  = array_merge( $current, $values );
		update_option( self::OPTION_KEY, $merged, false );
		self::clear_cache();
	}

	public static function api_base(): string {
		return untrailingslashit( (string) self::get( 'api_base_url', 'https://api.rb24.ir' ) );
	}
}