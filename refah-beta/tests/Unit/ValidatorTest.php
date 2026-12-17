<?php

declare(strict_types=1);

namespace Refah\Beta\Tests\Unit;

use Refah\Beta\Helpers\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase {

	public function test_rejects_invalid_national_code(): void {
		self::assertFalse( Validator::is_valid_iran_national_code( '123' ) );
	}

	public function test_accepts_valid_national_code_checksum(): void {
		self::assertTrue( Validator::is_valid_iran_national_code( '0499370899' ) );
	}
}