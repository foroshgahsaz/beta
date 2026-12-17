<?php

declare(strict_types=1);

namespace Refah\Beta\Core;

use Refah\Beta\Database\Migration;

/**
 * Installs and upgrades plugin database schema.
 */
final class Installer {

	public function install(): void {
		Migration::run( RFB_DB_VERSION );
	}

	public function maybe_upgrade(): void {
		$current = get_option( Migration::OPTION_DB_VERSION, '' );

		if ( '' === $current ) {
			$this->install();

			return;
		}

		if ( version_compare( (string) $current, RFB_DB_VERSION, '<' ) ) {
			Migration::run( RFB_DB_VERSION );
		}
	}
}