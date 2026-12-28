<?php
/**
 * @package RMD\JobPostings
 */

declare(strict_types=1);

namespace RMD\JobPostings\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RMD\JobPostings\Domain\JobPostingSchema;

final class JobPostingSchemaTest extends TestCase {

	/**
	 * @param array<string,mixed> $overrides
	 * @return array<string,mixed>
	 */
	private static function job( array $overrides = [] ): array {
		return array_replace(
			[
				'title'            => 'Physiotherapeut:in (m/w/d)',
				'description'      => '<p>Wir suchen Verstärkung.</p>',
				'url'              => 'https://example.org/jobs/physio/',
				'identifier'       => '42',
				'date_posted'      => '2026-07-07',
				'valid_through'    => '2027-01-31T23:59:59+01:00',
				'employment_types' => [ 'FULL_TIME', 'PART_TIME' ],
				'organization'     => [
					'name' => 'Praxis Beispiel',
					'url'  => 'https://example.org/',
					'logo' => 'https://example.org/logo.png',
				],
				'address'          => [
					'street'   => 'Theatergasse 7a',
					'postcode' => '09599',
					'city'     => 'Freiberg',
					'region'   => '',
					'country'  => 'DE',
				],
				'salary'           => [
					'min'  => '',
					'max'  => '',
					'unit' => 'MONTH',
				],
				'currency'         => 'EUR',
				'direct_apply'     => false,
			],
			$overrides
		);
	}

	public function test_full_posting(): void {
		$node = JobPostingSchema::build( self::job() );

		self::assertSame( 'JobPosting', $node['@type'] );
		self::assertSame( 'https://example.org/jobs/physio/#jobposting', $node['@id'] );
		self::assertSame( '2026-07-07', $node['datePosted'] );
		self::assertSame( '2027-01-31T23:59:59+01:00', $node['validThrough'] );
		self::assertSame( [ 'FULL_TIME', 'PART_TIME' ], $node['employmentType'] );
		self::assertSame( 'Praxis Beispiel', $node['hiringOrganization']['name'] );
		self::assertSame( 'https://example.org/', $node['hiringOrganization']['sameAs'] );
		self::assertSame( '42', $node['identifier']['value'] );
		self::assertFalse( $node['directApply'] );
		self::assertArrayNotHasKey( 'baseSalary', $node );

		// Empty address parts are left out instead of being sent as "".
		self::assertSame(
			[
				'@type'           => 'PostalAddress',
				'streetAddress'   => 'Theatergasse 7a',
				'postalCode'      => '09599',
				'addressLocality' => 'Freiberg',
				'addressCountry'  => 'DE',
			],
			$node['jobLocation']['address']
		);
	}

	public function test_open_ended_posting_has_no_valid_through(): void {
		self::assertArrayNotHasKey( 'validThrough', JobPostingSchema::build( self::job( [ 'valid_through' => '' ] ) ) );
	}

	public function test_single_employment_type_is_a_string(): void {
		self::assertSame( 'PART_TIME', JobPostingSchema::build( self::job( [ 'employment_types' => [ 'PART_TIME' ] ] ) )['employmentType'] );
		self::assertArrayNotHasKey( 'employmentType', JobPostingSchema::build( self::job( [ 'employment_types' => [] ] ) ) );
	}

	/**
	 * @dataProvider incomplete
	 * @param array<string,mixed> $overrides
	 */
	public function test_nothing_is_built_without_a_required_property( array $overrides ): void {
		self::assertSame( [], JobPostingSchema::build( self::job( $overrides ) ) );
	}

	/**
	 * @return array<string,array{0:array<string,mixed>}>
	 */
	public static function incomplete(): array {
		return [
			'title'        => [ [ 'title' => ' ' ] ],
			'description'  => [ [ 'description' => '' ] ],
			'date posted'  => [ [ 'date_posted' => '' ] ],
			'organisation' => [ [ 'organization' => [ 'name' => '' ] ] ],
			'town'         => [ [ 'address' => [ 'street' => 'Theatergasse 7a', 'city' => '' ] ] ],
		];
	}

	public function test_salary_range(): void {
		$node = JobPostingSchema::build( self::job( [ 'salary' => [ 'min' => '3200', 'max' => '3800.5', 'unit' => 'MONTH' ] ] ) );

		self::assertSame(
			[
				'@type'    => 'MonetaryAmount',
				'currency' => 'EUR',
				'value'    => [
					'@type'    => 'QuantitativeValue',
					'minValue' => 3200.0,
					'maxValue' => 3800.5,
					'unitText' => 'MONTH',
				],
			],
			$node['baseSalary']
		);
	}

	public function test_single_salary_amount(): void {
		$node = JobPostingSchema::build( self::job( [ 'salary' => [ 'min' => '', 'max' => '18', 'unit' => 'HOUR' ] ] ) );

		self::assertSame( 18.0, $node['baseSalary']['value']['value'] );
		self::assertSame( 'HOUR', $node['baseSalary']['value']['unitText'] );
		self::assertArrayNotHasKey( 'minValue', $node['baseSalary']['value'] );
	}
}
