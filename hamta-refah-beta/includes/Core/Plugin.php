<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Core;

/**
 * Main plugin orchestrator (Phase 1: bootstrap, dependencies, database migrations).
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
			'hamta-refah-beta',
			false,
			dirname( HRB_PLUGIN_BASENAME ) . '/languages'
		);

		$dependency = new DependencyChecker();

		if ( ! $dependency->check() ) {
			add_action( 'admin_notices', array( $dependency, 'render_admin_notice' ) );

			return;
		}

		Compatibility::init();

		$installer = new Installer();
		add_action( 'init', array( $installer, 'maybe_upgrade' ), 1 );
	}
}