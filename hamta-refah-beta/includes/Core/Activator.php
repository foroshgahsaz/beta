<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Core;

/**
 * Runs on plugin activation.
 */
final class Activator {

	public static function activate(): void {
		if ( ! self::can_activate() ) {
			deactivate_plugins( HRB_PLUGIN_BASENAME );
			wp_die(
				esc_html__(
					'Hamta Refah Beta Gateway requires PHP 8.2+, WordPress 6.4+, and WooCommerce 8.0+.',
					'hamta-refah-beta'
				),
				esc_html__( 'Plugin Activation Error', 'hamta-refah-beta' ),
				array( 'back_link' => true )
			);
		}

		$installer = new Installer();
		$installer->install();

		update_option( 'hrb_plugin_version', HRB_VERSION, false );

		flush_rewrite_rules();
	}

	private static function can_activate(): bool {
		if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
			return false;
		}

		global $wp_version;

		if ( version_compare( (string) $wp_version, '6.4', '<' ) ) {
			return false;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
			return false;
		}

		if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, '8.0', '<' ) ) {
			return false;
		}

		return true;
	}
}