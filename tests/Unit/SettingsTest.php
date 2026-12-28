<?php
/**
 * @package RMD\JobPostings
 */

declare(strict_types=1);

namespace RMD\JobPostings\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RMD\JobPostings\Domain\Settings;

final class SettingsTest extends TestCase {

	public function test_garbage_becomes_the_defaults(): void {
		self::assertSame( Settings::defaults(), Settings::parse( null ) );
		self::assertSame( Settings::defaults(), Settings::parse( [ 'organization' => 'x', 'slug' => [], 'currency' => 'Euro' ] ) );
	}

	public function test_parse_is_idempotent(): void {
		$once = Settings::parse(
			[
				'organization'    => [
					'name' => ' montanis <b>Physiotherapie</b> ',
					'url'  => 'https://example.org',
					'logo' => 'ftp://example.org/logo.png',
				],
				'address'         => [ 'city' => 'Freiberg', 'country' => 'de' ],
				'apply_link'      => 'jobs@example.org',
				'currency'        => 'chf',
				'slug'            => ' Stellen Angebote/Übersicht ',
				'overview_page'   => '92',
				'structured_data' => '0',
				'direct_apply'    => '1',
			]
		);

		self::assertSame( 'montanis Physiotherapie', $once['organization']['name'] );
		self::assertSame( 'https://example.org', $once['organization']['url'] );
		self::assertSame( '', $once['organization']['logo'] );
		self::assertSame( 'DE', $once['address']['country'] );
		self::assertSame( 'mailto:jobs@example.org', $once['apply_link'] );
		self::assertSame( 'CHF', $once['currency'] );
		self::assertSame( 'stellen-angebote-uebersicht', $once['slug'] );
		self::assertSame( 92, $once['overview_page'] );
		self::assertFalse( $once['structured_data'] );
		self::assertTrue( $once['direct_apply'] );
		self::assertTrue( $once['single_details'] );
		self::assertSame( $once, Settings::parse( $once ) );
	}

	public function test_empty_slug_falls_back(): void {
		self::assertSame( Settings::DEFAULT_SLUG, Settings::slug( ' -- ' ) );
	}
}
