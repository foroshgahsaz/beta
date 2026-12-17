<?php

declare(strict_types=1);

namespace Refah\Beta\Gateway;

use Refah\Beta\Config\PluginSettings;
use Refah\Beta\Helpers\Currency;

final class GatewayEligibility {

	public static function cart_is_eligible( ?\WC_Cart $cart = null ): bool {
		$cart = $cart ?? ( WC()->cart ?? null );
		if ( ! $cart ) {
			return false;
		}

		$total = (float) $cart->get_total( 'edit' );
		$bank  = Currency::order_total_to_bank_amount( $total );

		$min = (int) PluginSettings::get( 'min_amount', 0 );
		$max = (int) PluginSettings::get( 'max_amount', 0 );
		if ( $min > 0 && $bank < $min ) {
			return false;
		}
		if ( $max > 0 && $bank > $max ) {
			return false;
		}

		if ( ! self::cart_products_allowed( $cart ) ) {
			return false;
		}

		return self::user_role_allowed();
	}

	public static function user_role_allowed(): bool {
		$roles_allowed = PluginSettings::get( 'allowed_roles', array() );
		if ( ! is_array( $roles_allowed ) || array() === $roles_allowed ) {
			return true;
		}

		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user  = wp_get_current_user();
		$inter = array_intersect( $roles_allowed, (array) $user->roles );

		return array() !== $inter;
	}

	private static function cart_products_allowed( \WC_Cart $cart ): bool {
		$allowed_products      = self::id_setting( 'allowed_product_ids' );
		$restricted_products   = self::id_setting( 'restricted_product_ids' );
		$allowed_categories    = self::id_setting( 'allowed_category_ids' );
		$restricted_categories = self::id_setting( 'restricted_category_ids' );

		foreach ( $cart->get_cart() as $item ) {
			$product_id = (int) ( $item['product_id'] ?? 0 );
			$variation  = (int) ( $item['variation_id'] ?? 0 );
			$check_id   = $variation > 0 ? $variation : $product_id;

			if ( array() !== $restricted_products && in_array( $product_id, $restricted_products, true ) ) {
				return false;
			}

			if ( array() !== $allowed_products && ! in_array( $product_id, $allowed_products, true ) ) {
				return false;
			}

			if ( array() !== $restricted_categories || array() !== $allowed_categories ) {
				$terms = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
				if ( is_wp_error( $terms ) ) {
					$terms = array();
				}
				if ( array() !== $restricted_categories && array_intersect( $restricted_categories, $terms ) ) {
					return false;
				}
				if ( array() !== $allowed_categories && ! array_intersect( $allowed_categories, $terms ) ) {
					return false;
				}
			}

			$product = wc_get_product( $check_id );
			if ( $product && $product->is_type( 'variable' ) && 'no' === PluginSettings::get( 'support_variable_products', 'yes' ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * @return list<int>
	 */
	/**
	 * @return list<int>
	 */
	private static function id_setting( string $key ): array {
		$val = PluginSettings::get( $key, '' );

		return is_array( $val ) ? array_map( 'intval', $val ) : self::parse_id_list( (string) $val );
	}

	/**
	 * @return list<int>
	 */
	public static function parse_id_list( string $csv ): array {
		if ( '' === trim( $csv ) ) {
			return array();
		}

		$parts = array_map( 'intval', explode( ',', $csv ) );

		return array_values( array_filter( $parts ) );
	}
}