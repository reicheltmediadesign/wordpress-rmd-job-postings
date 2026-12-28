<?php
/**
 * Defines the shape of the plugin settings.
 *
 * Free of WordPress, tested with plain PHPUnit.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Domain;

final class Settings {

	public const DEFAULT_SLUG = 'jobs';

	/**
	 * @return array<string,mixed>
	 */
	public static function defaults(): array {
		return [
			// Empty name, address and logo fall back to the site title, home address and site logo.
			'organization'        => [
				'name' => '',
				'url'  => '',
				'logo' => '',
			],
			'address'             => array_merge( array_fill_keys( JobData::ADDRESS_FIELDS, '' ), [ 'country' => 'DE' ] ),
			'apply_link'          => '',
			'direct_apply'        => false,
			'currency'            => 'EUR',
			'slug'                => self::DEFAULT_SLUG,
			'overview_page'       => 0,
			'structured_data'     => true,
			'single_details'      => true,
			'delete_on_uninstall' => false,
		];
	}

	/**
	 * @param mixed $raw Stored or submitted value.
	 * @return array<string,mixed>
	 */
	public static function parse( $raw ): array {
		$raw      = is_array( $raw ) ? $raw : [];
		$defaults = self::defaults();
		$data     = $defaults;

		$organization         = is_array( $raw['organization'] ?? null ) ? $raw['organization'] : [];
		$data['organization'] = [
			'name' => JobData::text( $organization['name'] ?? '' ),
			'url'  => self::url( $organization['url'] ?? '' ),
			'logo' => self::url( $organization['logo'] ?? '' ),
		];

		$data['address'] = JobData::address( $raw['address'] ?? $defaults['address'] );

		$data['apply_link'] = JobData::link( $raw['apply_link'] ?? '' );

		$currency         = strtoupper( JobData::text( $raw['currency'] ?? '' ) );
		$data['currency'] = preg_match( '/^[A-Z]{3}$/', $currency ) ? $currency : $defaults['currency'];

		$data['slug']          = self::slug( $raw['slug'] ?? '' );
		$page                  = $raw['overview_page'] ?? 0;
		$data['overview_page'] = is_scalar( $page ) ? max( 0, (int) $page ) : 0;

		foreach ( [ 'direct_apply', 'structured_data', 'single_details', 'delete_on_uninstall' ] as $flag ) {
			$data[ $flag ] = array_key_exists( $flag, $raw ) ? JobData::flag( $raw[ $flag ] ) : $defaults[ $flag ];
		}

		return $data;
	}

	/**
	 * First part of the address of a job page: lower case letters, digits and hyphens.
	 *
	 * @param mixed $value
	 */
	public static function slug( $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		$value = strtr(
			$value,
			[
				'ä' => 'ae',
				'ö' => 'oe',
				'ü' => 'ue',
				'Ä' => 'ae',
				'Ö' => 'oe',
				'Ü' => 'ue',
				'ß' => 'ss',
			]
		);
		$value = trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $value ) ), '-' );
		return '' !== $value ? substr( $value, 0, 60 ) : self::DEFAULT_SLUG;
	}

	/**
	 * @param mixed $value
	 */
	private static function url( $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		if ( strlen( $value ) > 500 || ! preg_match( '#^https?://#i', $value ) ) {
			return '';
		}
		return false !== filter_var( $value, FILTER_VALIDATE_URL ) ? $value : '';
	}
}
