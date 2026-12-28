<?php
/**
 * Builds the schema.org JobPosting node from plain values. Returns an empty
 * array when a property Google requires is missing (title, description, date
 * posted, hiring organisation, town of the job location), so no half-filled
 * posting reaches search engines.
 *
 * Free of WordPress, tested with plain PHPUnit.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Domain;

final class JobPostingSchema {

	/**
	 * @param array<string,mixed> $job {
	 *     @type string   $title            Job title.
	 *     @type string   $description      Description as HTML.
	 *     @type string   $url              Address of the job page.
	 *     @type string   $identifier       Identifier of the job at the organisation.
	 *     @type string   $date_posted      Y-m-d.
	 *     @type string   $valid_through    ISO 8601 date and time, '' for open-ended.
	 *     @type string[] $employment_types See JobData::EMPLOYMENT_TYPES.
	 *     @type array    $organization     name, url, logo.
	 *     @type array    $address          street, postcode, city, region, country.
	 *     @type array    $salary           min, max, unit.
	 *     @type string   $currency         ISO 4217.
	 *     @type bool     $direct_apply     Whether the page itself takes the application.
	 * }
	 * @return array<string,mixed>
	 */
	public static function build( array $job ): array {
		$title        = trim( (string) ( $job['title'] ?? '' ) );
		$description  = trim( (string) ( $job['description'] ?? '' ) );
		$date_posted  = (string) ( $job['date_posted'] ?? '' );
		$organization = (array) ( $job['organization'] ?? [] );
		$address      = (array) ( $job['address'] ?? [] );
		$name         = trim( (string) ( $organization['name'] ?? '' ) );

		if ( '' === $title || '' === $description || '' === $date_posted || '' === $name || '' === trim( (string) ( $address['city'] ?? '' ) ) ) {
			return [];
		}

		$url  = (string) ( $job['url'] ?? '' );
		$node = [
			'@context'    => 'https://schema.org',
			'@type'       => 'JobPosting',
			'title'       => $title,
			'description' => $description,
			'datePosted'  => $date_posted,
		];
		if ( '' !== $url ) {
			$node['@id'] = $url . '#jobposting';
			$node['url'] = $url;
		}

		$valid_through = (string) ( $job['valid_through'] ?? '' );
		if ( '' !== $valid_through ) {
			$node['validThrough'] = $valid_through;
		}

		$types = array_values( array_intersect( JobData::EMPLOYMENT_TYPES, (array) ( $job['employment_types'] ?? [] ) ) );
		if ( [] !== $types ) {
			$node['employmentType'] = 1 === count( $types ) ? $types[0] : $types;
		}

		$identifier = trim( (string) ( $job['identifier'] ?? '' ) );
		if ( '' !== $identifier ) {
			$node['identifier'] = [
				'@type' => 'PropertyValue',
				'name'  => $name,
				'value' => $identifier,
			];
		}

		$node['hiringOrganization'] = self::filled(
			[
				'@type'  => 'Organization',
				'name'   => $name,
				'sameAs' => (string) ( $organization['url'] ?? '' ),
				'logo'   => (string) ( $organization['logo'] ?? '' ),
			]
		);

		$node['jobLocation'] = [
			'@type'   => 'Place',
			'address' => self::filled(
				[
					'@type'           => 'PostalAddress',
					'streetAddress'   => (string) ( $address['street'] ?? '' ),
					'postalCode'      => (string) ( $address['postcode'] ?? '' ),
					'addressLocality' => (string) ( $address['city'] ?? '' ),
					'addressRegion'   => (string) ( $address['region'] ?? '' ),
					'addressCountry'  => (string) ( $address['country'] ?? '' ),
				]
			),
		];

		$salary = self::salary( (array) ( $job['salary'] ?? [] ), (string) ( $job['currency'] ?? '' ) );
		if ( [] !== $salary ) {
			$node['baseSalary'] = $salary;
		}

		$node['directApply'] = ! empty( $job['direct_apply'] );

		return $node;
	}

	/**
	 * @param array<string,mixed> $salary
	 * @return array<string,mixed>
	 */
	private static function salary( array $salary, string $currency ): array {
		$min = (string) ( $salary['min'] ?? '' );
		$max = (string) ( $salary['max'] ?? '' );
		if ( ( '' === $min && '' === $max ) || '' === $currency ) {
			return [];
		}

		$value = [ '@type' => 'QuantitativeValue' ];
		if ( '' !== $min && '' !== $max && $min !== $max ) {
			$value['minValue'] = (float) $min;
			$value['maxValue'] = (float) $max;
		} else {
			$value['value'] = (float) ( '' !== $min ? $min : $max );
		}
		$unit              = (string) ( $salary['unit'] ?? '' );
		$value['unitText'] = in_array( $unit, JobData::SALARY_UNITS, true ) ? $unit : 'MONTH';

		return [
			'@type'    => 'MonetaryAmount',
			'currency' => $currency,
			'value'    => $value,
		];
	}

	/**
	 * Drops empty strings.
	 *
	 * @param array<string,string> $node
	 * @return array<string,string>
	 */
	private static function filled( array $node ): array {
		return array_filter( $node, static fn ( string $value ): bool => '' !== trim( $value ) );
	}
}
