<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Core;

/**
 * Validates runtime dependencies after plugins are loaded.
 */
final class DependencyChecker {

	private string $error_message = '';

	public function check(): bool {
		if ( version_compare( PHP_VERSION, '8.2', '<' ) ) {
			$this->error_message = sprintf(
				/* translators: %s: required PHP version */
				__( 'Hamta Refah Beta Gateway requires PHP %s or newer.', 'hamta-refah-beta' ),
				'8.2'
			);

			return false;
		}

		global $wp_version;

		if ( version_compare( (string) $wp_version, '6.4', '<' ) ) {
			$this->error_message = sprintf(
				/* translators: %s: required WordPress version */
				__( 'Hamta Refah Beta Gateway requires WordPress %s or newer.', 'hamta-refah-beta' ),
				'6.4'
			);

			return false;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->error_message = __( 'Hamta Refah Beta Gateway requires WooCommerce to be installed and active.', 'hamta-refah-beta' );

			return false;
		}

		if ( ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, '8.0', '<' ) ) {
			$this->error_message = sprintf(
				/* translators: %s: required WooCommerce version */
				__( 'Hamta Refah Beta Gateway requires WooCommerce %s or newer.', 'hamta-refah-beta' ),
				'8.0'
			);

			return false;
		}

		return true;
	}

	public function render_admin_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) || '' === $this->error_message ) {
			return;
		}

		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html( $this->error_message )
		);
	}
}