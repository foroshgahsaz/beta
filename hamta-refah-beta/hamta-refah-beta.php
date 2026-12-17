<?php
/**
 * Plugin Name:       Hamta Refah Beta Gateway
 * Plugin URI:        https://hamta.ir/refah-beta
 * Description:       درگاه اعتباری بانک رفاه – بتا برای ووکامرس
 * Version:           0.1.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            Hamta
 * Text Domain:       hamta-refah-beta
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.0
 *
 * @package HamtaRefahBeta
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HRB_VERSION', '0.1.0' );
define( 'HRB_DB_VERSION', '1.0.0' );
define( 'HRB_PLUGIN_FILE', __FILE__ );
define( 'HRB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HRB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'HRB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

$hrb_autoload = HRB_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! is_readable( $hrb_autoload ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__(
					'Hamta Refah Beta Gateway: Composer autoload is missing. Run composer install in the plugin directory.',
					'hamta-refah-beta'
				)
			);
		}
	);

	return;
}

require_once $hrb_autoload;

register_activation_hook( __FILE__, array( \Hamta\RefahBeta\Core\Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Hamta\RefahBeta\Core\Deactivator::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		\Hamta\RefahBeta\Core\Plugin::instance()->boot();
	},
	5
);