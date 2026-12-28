<?php
/**
 * Translated names of the fixed value lists and the texts built from them.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

defined( 'ABSPATH' ) || exit;

final class Labels {

	/**
	 * @return array<string,string> Value of schema.org employmentType => name.
	 */
	public static function employment_types(): array {
		return [
			'FULL_TIME'  => __( 'Full-time', 'rmd-job-postings' ),
			'PART_TIME'  => __( 'Part-time', 'rmd-job-postings' ),
			'CONTRACTOR' => __( 'Freelance', 'rmd-job-postings' ),
			'TEMPORARY'  => __( 'Temporary', 'rmd-job-postings' ),
			'INTERN'     => __( 'Internship', 'rmd-job-postings' ),
			'VOLUNTEER'  => __( 'Volunteer', 'rmd-job-postings' ),
			'PER_DIEM'   => __( 'Paid per day', 'rmd-job-postings' ),
			'OTHER'      => __( 'Other', 'rmd-job-postings' ),
		];
	}

	/**
	 * @return array<string,string> Value of schema.org unitText => name.
	 */
	public static function salary_units(): array {
		return [
			'HOUR'  => __( 'per hour', 'rmd-job-postings' ),
			'DAY'   => __( 'per day', 'rmd-job-postings' ),
			'WEEK'  => __( 'per week', 'rmd-job-postings' ),
			'MONTH' => __( 'per month', 'rmd-job-postings' ),
			'YEAR'  => __( 'per year', 'rmd-job-postings' ),
		];
	}

	/**
	 * "Full-time, Part-time", '' without a type.
	 *
	 * @param string[] $types
	 */
	public static function employment( array $types ): string {
		return implode( ', ', array_values( array_intersect_key( self::employment_types(), array_flip( $types ) ) ) );
	}

	/**
	 * "3.200 – 3.800 EUR per month", '' without an amount.
	 *
	 * @param array{min:string,max:string,unit:string} $salary
	 */
	public static function salary( array $salary, string $currency ): string {
		$amounts = array_values( array_unique( array_filter( [ $salary['min'], $salary['max'] ], static fn ( string $amount ): bool => '' !== $amount ) ) );
		if ( [] === $amounts ) {
			return '';
		}
		$amounts = array_map(
			static fn ( string $amount ): string => number_format_i18n( (float) $amount, str_contains( $amount, '.' ) ? 2 : 0 ),
			$amounts
		);
		$units   = self::salary_units();

		return trim( implode( ' – ', $amounts ) . ' ' . $currency . ' ' . ( $units[ $salary['unit'] ] ?? '' ) );
	}
}
