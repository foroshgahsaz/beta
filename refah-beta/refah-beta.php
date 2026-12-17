<?php
/**
 * Plugin Name:       رفاه بتا
 * Plugin URI:        
 * Description:       درگاه اعتباری بانک رفاه – بتا برای ووکامرس
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.2
 * Author:            رفاه بتا
 * Text Domain:       refah-beta
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.0
 *
 * @package RefahBeta
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RFB_VERSION', '1.0.0' );
define( 'RFB_DB_VERSION', '1.0.0' );
define( 'RFB_PLUGIN_FILE', __FILE__ );
define( 'RFB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'RFB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'RFB_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

$rfb_autoload = RFB_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! is_readable( $rfb_autoload ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__(
					'رفاه بتا: Composer autoload is missing. Run composer install in the plugin directory.',
					'refah-beta'
				)
			);
		}
	);

	return;
}

require_once $rfb_autoload;

register_activation_hook( __FILE__, array( \Refah\Beta\Core\Activator::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \Refah\Beta\Core\Deactivator::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		\Refah\Beta\Core\Plugin::instance()->boot();
	},
	5
);