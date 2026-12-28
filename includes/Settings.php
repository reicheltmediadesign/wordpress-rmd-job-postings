<?php
/**
 * Global plugin settings stored in one option.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

use RMD\JobPostings\Domain\Settings as SettingsData;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION = 'rmd_jp_settings';
	public const GROUP  = 'rmd_jp_settings_group';

	private static ?array $cache = null;

	public static function init(): void {
		add_action( 'init', [ self::class, 'register' ] );
		add_action( 'update_option_' . self::OPTION, [ self::class, 'on_change' ], 5, 2 );
		add_action( 'add_option_' . self::OPTION, [ self::class, 'on_add' ], 5 );
	}

	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			[
				'type'              => 'array',
				'default'           => SettingsData::defaults(),
				'show_in_rest'      => false,
				'sanitize_callback' => [ self::class, 'sanitize' ],
			]
		);
	}

	/**
	 * @param mixed $value Raw option value.
	 * @return array<string,mixed>
	 */
	public static function sanitize( $value ): array {
		return SettingsData::parse( is_array( $value ) ? array_replace( self::get(), $value ) : self::get() );
	}

	/**
	 * @param string|null $key      Top-level key; null returns the whole array.
	 * @param mixed       $fallback Returned when the key is unknown.
	 * @return mixed
	 */
	public static function get( ?string $key = null, $fallback = null ) {
		if ( null === self::$cache ) {
			self::$cache = SettingsData::parse( get_option( self::OPTION, [] ) );
		}

		if ( null === $key ) {
			return self::$cache;
		}

		return array_key_exists( $key, self::$cache ) ? self::$cache[ $key ] : $fallback;
	}

	/**
	 * The hiring organisation with the fallbacks applied: site title, home
	 * address and the logo of the theme or the site icon.
	 *
	 * @return array{name:string,url:string,logo:string}
	 */
	public static function organization(): array {
		$stored = (array) self::get( 'organization', [] );
		$logo   = (string) ( $stored['logo'] ?? '' );
		if ( '' === $logo ) {
			$logo_id = (int) get_theme_mod( 'custom_logo' );
			$logo    = $logo_id ? (string) wp_get_attachment_image_url( $logo_id, 'full' ) : (string) get_site_icon_url( 512 );
		}

		return [
			'name' => '' !== (string) ( $stored['name'] ?? '' ) ? (string) $stored['name'] : html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'url'  => '' !== (string) ( $stored['url'] ?? '' ) ? (string) $stored['url'] : home_url( '/' ),
			'logo' => $logo,
		];
	}

	/**
	 * @param mixed $old_value
	 * @param mixed $new_value
	 */
	public static function on_change( $old_value, $new_value ): void {
		self::$cache = null;

		$old_slug = SettingsData::parse( $old_value )['slug'];
		if ( SettingsData::parse( $new_value )['slug'] !== $old_slug ) {
			PostType::request_flush();
		}
	}

	public static function on_add(): void {
		self::$cache = null;
		PostType::request_flush();
	}
}
