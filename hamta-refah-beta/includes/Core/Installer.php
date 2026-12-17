<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Core;

use Hamta\RefahBeta\Database\Migration;

/**
 * Installs and upgrades plugin database schema.
 */
final class Installer {

	public function install(): void {
		Migration::run( HRB_DB_VERSION );
	}

	public function maybe_upgrade(): void {
		$current = get_option( Migration::OPTION_DB_VERSION, '' );

		if ( '' === $current ) {
			$this->install();

			return;
		}

		if ( version_compare( (string) $current, HRB_DB_VERSION, '<' ) ) {
			Migration::run( HRB_DB_VERSION );
		}
	}
}