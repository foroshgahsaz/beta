<?php

declare(strict_types=1);

namespace Hamta\RefahBeta\Tests\Unit;

use Hamta\RefahBeta\Database\Schema;
use PHPUnit\Framework\TestCase;

final class SchemaTest extends TestCase {

	public function test_expected_table_count_matches_definitions(): void {
		$definitions = Schema::get_definitions( 'wp_', 'utf8mb4_unicode_ci' );

		self::assertCount( Schema::expected_table_count(), $definitions );
	}

	public function test_table_names_match_definitions_keys(): void {
		$prefix      = 'wp_';
		$definitions = Schema::get_definitions( $prefix, '' );
		$names       = Schema::get_table_names( $prefix );

		self::assertCount( count( $definitions ), $names );

		foreach ( $names as $name ) {
			self::assertStringStartsWith( $prefix . 'hrb_', $name );
		}
	}

	public function test_definitions_include_primary_keys(): void {
		$definitions = Schema::get_definitions( 'wp_', '' );

		foreach ( $definitions as $sql ) {
			self::assertStringContainsString( 'PRIMARY KEY', $sql );
		}
	}
}