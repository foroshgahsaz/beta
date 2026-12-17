<?php

declare(strict_types=1);

namespace Refah\Beta\Core;

use Refah\Beta\Admin\AdminMenu;
use Refah\Beta\Admin\AjaxHandler;
use Refah\Beta\Frontend\Assets;
use Refah\Beta\Gateway\Blocks\BlocksRegistrar;
use Refah\Beta\Gateway\CheckoutHandler;
use Refah\Beta\Gateway\CheckoutValidation;
use Refah\Beta\Gateway\GatewayRegistrar;
use Refah\Beta\Gateway\OrderStatuses;

/**
 * Main plugin orchestrator.
 */
final class Plugin {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	private function __construct() {}

	public function boot(): void {
		load_plugin_textdomain(
			'refah-beta',
			false,
			dirname( RFB_PLUGIN_BASENAME ) . '/languages'
		);

		$dependency = new DependencyChecker();

		if ( ! $dependency->check() ) {
			add_action( 'admin_notices', array( $dependency, 'render_admin_notice' ) );

			return;
		}

		Compatibility::init();

		$installer = new Installer();
		add_action( 'init', array( $installer, 'maybe_upgrade' ), 1 );

		if ( is_admin() ) {
			AdminMenu::register();
			AjaxHandler::register();
		}

		Scheduler::register();
		OrderStatuses::register();
		GatewayRegistrar::register();
		BlocksRegistrar::register();
		CheckoutHandler::register();
		CheckoutValidation::register();
		Assets::register();
	}
}