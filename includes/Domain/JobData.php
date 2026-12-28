<?php
/**
 * Defines the shape of the data stored with a job. Every write path (meta box,
 * meta sanitizer) runs through parse(); invalid values fall back to the default.
 *
 * Free of WordPress, tested with plain PHPUnit.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Domain;

final class JobData {

	/** Values of schema.org employmentType that Google accepts. */
	public const EMPLOYMENT_TYPES = [ 'FULL_TIME', 'PART_TIME', 'CONTRACTOR', 'TEMPORARY', 'INTERN', 'VOLUNTEER', 'PER_DIEM', 'OTHER' ];

	/** Values of schema.org unitText for a salary. */
	public const SALARY_UNITS = [ 'HOUR', 'DAY', 'WEEK', 'MONTH', 'YEAR' ];

	public const ADDRESS_FIELDS = [ 'street', 'postcode', 'city', 'region', 'country' ];

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return [
			'employment_types' => [],
			'valid_through'    => '',
			'auto_extend'      => false,
			// Empty fields take the address from the settings.
			'address'          => array_fill_keys( self::ADDRESS_FIELDS, '' ),
			'salary'           => [
				'min'  => '',
				'max'  => '',
				'unit' => 'MONTH',
			],
			// Empty takes the link from the settings.
			'apply_link'       => '',
		];
	}

	/**
	 * @param mixed $raw Stored or submitted value.
	 * @return array<string,mixed>
	 */
	public static function parse( $raw ): array {
		$raw  = is_array( $raw ) ? $raw : [];
		$data = self::defaults();

		$types                    = is_array( $raw['employment_types'] ?? null ) ? array_map( 'strval', $raw['employment_types'] ) : [];
		$data['employment_types'] = array_values( array_intersect( self::EMPLOYMENT_TYPES, $types ) );

		$data['valid_through'] = self::date( $raw['valid_through'] ?? '' );
		$data['auto_extend']   = '' !== $data['valid_through'] && self::flag( $raw['auto_extend'] ?? false );
		$data['address']       = self::address( $raw['address'] ?? [] );
		$data['apply_link']    = self::link( $raw['apply_link'] ?? '' );

		$salary = is_array( $raw['salary'] ?? null ) ? $raw['salary'] : [];
		$min    = self::amount( $salary['min'] ?? '' );
		$max    = self::amount( $salary['max'] ?? '' );
		if ( '' !== $min && '' !== $max && (float) $min > (float) $max ) {
			[ $min, $max ] = [ $max, $min ];
		}
		$unit           = strtoupper( self::text( $salary['unit'] ?? '' ) );
		$data['salary'] = [
			'min'  => $min,
			'max'  => $max,
			'unit' => in_array( $unit, self::SALARY_UNITS, true ) ? $unit : 'MONTH',
		];

		return $data;
	}

	/**
	 * @param mixed $raw
	 * @return array<string,string>
	 */
	public static function address( $raw ): array {
		$raw     = is_array( $raw ) ? $raw : [];
		$address = [];
		foreach ( self::ADDRESS_FIELDS as $field ) {
			$address[ $field ] = self::text( $raw[ $field ] ?? '' );
		}
		$address['country'] = preg_match( '/^[A-Za-z]{2}$/', $address['country'] ) ? strtoupper( $address['country'] ) : '';
		return $address;
	}

	/**
	 * One line of plain text.
	 *
	 * @param mixed $value
	 */
	public static function text( $value, int $max = 200 ): string {
		if ( ! is_scalar( $value ) ) {
			return '';
		}
		$text = (string) preg_replace( '/<[^>]*>/', '', (string) $value );
		$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F\s]+/u', ' ', $text ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
	}

	/**
	 * A calendar date as Y-m-d, '' when it is none.
	 *
	 * @param mixed $value
	 */
	public static function date( $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m ) ) {
			return '';
		}
		return checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $value : '';
	}

	/**
	 * An amount of money as a decimal string ("3200" or "17.50"), '' when it is none.
	 * Accepts the German notation "3.200,50".
	 *
	 * @param mixed $value
	 */
	public static function amount( $value ): string {
		$value = is_scalar( $value ) ? preg_replace( '/\s+/', '', (string) $value ) : '';
		if ( '' === $value || null === $value ) {
			return '';
		}
		if ( preg_match( '/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $value ) ) {
			$value = str_replace( '.', '', $value );
		}
		$value = str_replace( ',', '.', $value );
		if ( ! preg_match( '/^\d{1,9}(\.\d{1,2})?$/', $value ) || 0.0 === (float) $value ) {
			return '';
		}
		return false !== strpos( $value, '.' ) ? rtrim( rtrim( $value, '0' ), '.' ) : $value;
	}

	/**
	 * Where to apply: a web address or an e-mail address (stored as mailto:).
	 *
	 * @param mixed $value
	 */
	public static function link( $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( '' === $value || strlen( $value ) > 500 ) {
			return '';
		}
		$mail = 0 === stripos( $value, 'mailto:' ) ? substr( $value, 7 ) : $value;
		if ( false !== filter_var( $mail, FILTER_VALIDATE_EMAIL ) ) {
			return 'mailto:' . $mail;
		}
		if ( preg_match( '#^https?://#i', $value ) && false !== filter_var( $value, FILTER_VALIDATE_URL ) ) {
			return $value;
		}
		return '';
	}

	/**
	 * @param mixed $value
	 */
	public static function flag( $value ): bool {
		return true === $value || 1 === $value || '1' === $value || 'on' === $value || 'true' === $value;
	}
}
