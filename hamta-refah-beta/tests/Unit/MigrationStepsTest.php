<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Tests\Unit;

use Hamta\RefahBeta\Database\Migration;
use PHPUnit\Framework\TestCase;

final class MigrationStepsTest extends TestCase {

	public function test_steps_are_version_sorted(): void {
		$steps   = Migration::ordered_steps();
		$versions = array_keys( $steps );
		$sorted  = $versions;
		usort( $sorted, 'version_compare' );

		self::assertSame( $sorted, $versions );
	}

	public function test_initial_db_version_constant_is_registered(): void {
		self::assertSame( 'hrb_db_version', Migration::OPTION_DB_VERSION );
	}
}