<?php
/**
 * @package RMD\JobPostings
 */

declare(strict_types=1);

namespace RMD\JobPostings\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RMD\JobPostings\Domain\JobData;

final class JobDataTest extends TestCase {

	public function test_garbage_becomes_the_defaults(): void {
		self::assertSame( JobData::defaults(), JobData::parse( 'nonsense' ) );
		self::assertSame( JobData::defaults(), JobData::parse( [ 'employment_types' => 'FULL_TIME', 'salary' => 5 ] ) );
	}

	public function test_parse_is_idempotent(): void {
		$once = JobData::parse(
			[
				'employment_types' => [ 'PART_TIME', 'FULL_TIME', 'BOGUS' ],
				'valid_through'    => '2026-12-31',
				'auto_extend'      => '1',
				'address'          => [ 'city' => ' Freiberg ', 'country' => 'de' ],
				'salary'           => [ 'min' => '3.800', 'max' => '3200,50', 'unit' => 'year' ],
				'apply_link'       => 'jobs@example.org',
			]
		);

		self::assertSame( [ 'FULL_TIME', 'PART_TIME' ], $once['employment_types'] );
		self::assertTrue( $once['auto_extend'] );
		self::assertSame( 'Freiberg', $once['address']['city'] );
		self::assertSame( 'DE', $once['address']['country'] );
		self::assertSame( [ 'min' => '3200.5', 'max' => '3800', 'unit' => 'YEAR' ], $once['salary'] );
		self::assertSame( 'mailto:jobs@example.org', $once['apply_link'] );
		self::assertSame( $once, JobData::parse( $once ) );
	}

	public function test_auto_extension_needs_a_date(): void {
		self::assertFalse( JobData::parse( [ 'auto_extend' => '1' ] )['auto_extend'] );
		self::assertFalse( JobData::parse( [ 'auto_extend' => '1', 'valid_through' => '2026-02-30' ] )['auto_extend'] );
	}

	public function test_dates(): void {
		self::assertSame( '2028-02-29', JobData::date( '2028-02-29' ) );
		self::assertSame( '', JobData::date( '2027-02-29' ) );
		self::assertSame( '', JobData::date( '31.12.2026' ) );
		self::assertSame( '', JobData::date( [ '2026-12-31' ] ) );
	}

	public function test_amounts(): void {
		self::assertSame( '3200', JobData::amount( '3200' ) );
		self::assertSame( '3200', JobData::amount( '3.200' ) );
		self::assertSame( '3200.5', JobData::amount( '3.200,50' ) );
		self::assertSame( '17.5', JobData::amount( ' 17,5 ' ) );
		self::assertSame( '17.25', JobData::amount( '17.25' ) );
		self::assertSame( '', JobData::amount( '0' ) );
		self::assertSame( '', JobData::amount( 'about 3000' ) );
		self::assertSame( '', JobData::amount( '-5' ) );
	}

	public function test_links(): void {
		self::assertSame( 'https://example.org/kontakt/', JobData::link( ' https://example.org/kontakt/ ' ) );
		self::assertSame( 'mailto:jobs@example.org', JobData::link( 'mailto:jobs@example.org' ) );
		self::assertSame( '', JobData::link( 'javascript:alert(1)' ) );
		self::assertSame( '', JobData::link( 'call us' ) );
	}

	public function test_text_is_one_plain_line(): void {
		self::assertSame( 'Theatergasse 7a', JobData::text( "  <b>Theatergasse</b>\n7a " ) );
		self::assertSame( '', JobData::text( [ 'x' ] ) );
	}
}
