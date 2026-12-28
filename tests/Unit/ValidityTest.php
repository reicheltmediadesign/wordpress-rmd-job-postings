<?php
/**
 * @package RMD\JobPostings
 */

declare(strict_types=1);

namespace RMD\JobPostings\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RMD\JobPostings\Domain\Validity;

final class ValidityTest extends TestCase {

	public function test_open_ended_job_has_no_date_and_never_expires(): void {
		self::assertSame( '', Validity::effective( '', false, '2026-12-28' ) );
		self::assertSame( '', Validity::effective( '', true, '2026-12-28' ) );
		self::assertFalse( Validity::is_expired( '', false, '2030-01-01' ) );
	}

	public function test_fixed_date_is_kept_and_expires_the_day_after(): void {
		self::assertSame( '2026-12-31', Validity::effective( '2026-12-31', false, '2027-03-01' ) );
		self::assertFalse( Validity::is_expired( '2026-12-31', false, '2026-12-30' ) );
		self::assertFalse( Validity::is_expired( '2026-12-31', false, '2026-12-31' ) );
		self::assertTrue( Validity::is_expired( '2026-12-31', false, '2027-01-01' ) );
	}

	public function test_auto_extension_keeps_a_date_that_is_far_enough_away(): void {
		self::assertSame( '2026-12-31', Validity::effective( '2026-12-31', true, '2026-12-23' ) );
	}

	public function test_auto_extension_moves_on_within_the_threshold(): void {
		// Exactly a week away counts as too close.
		self::assertSame( '2027-01-31', Validity::effective( '2026-12-31', true, '2026-12-24' ) );
		self::assertSame( '2027-01-31', Validity::effective( '2026-12-31', true, '2026-12-28' ) );
	}

	public function test_auto_extension_catches_up_from_a_date_long_past(): void {
		self::assertSame( '2027-04-15', Validity::effective( '2025-01-15', true, '2027-03-20' ) );
	}

	public function test_auto_extension_keeps_the_day_of_the_month(): void {
		self::assertSame( '2027-02-28', Validity::effective( '2027-01-31', true, '2027-01-30' ) );
		self::assertSame( '2027-03-31', Validity::effective( '2027-01-31', true, '2027-02-25' ) );
	}

	public function test_auto_extended_job_never_expires(): void {
		self::assertFalse( Validity::is_expired( '2020-01-01', true, '2026-12-28' ) );
	}

	public function test_broken_date_is_returned_unchanged(): void {
		self::assertSame( 'soon', Validity::effective( 'soon', true, '2026-12-28' ) );
	}
}
