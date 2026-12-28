<?php
/**
 * How long a job is open. A job may carry a "valid through" date; with
 * automatic extension the date moves on by whole months as soon as it comes
 * closer than a week, so search engines always see a concrete date while the
 * job stays published. The date is computed on every request, nothing is
 * stored or scheduled: unpublishing the job ends it at once.
 *
 * Free of WordPress, tested with plain PHPUnit. Dates are Y-m-d strings in
 * the time zone of the site.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Domain;

use DateTimeImmutable;
use DateTimeZone;

final class Validity {

	/** An automatically extended date is always more than this many days ahead. */
	public const THRESHOLD_DAYS = 7;

	/**
	 * The date to publish as validThrough, '' for an open-ended job.
	 */
	public static function effective( string $valid_through, bool $auto_extend, string $today ): string {
		if ( '' === $valid_through || ! $auto_extend ) {
			return $valid_through;
		}

		$zone  = new DateTimeZone( 'UTC' );
		$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $valid_through, $zone );
		$limit = DateTimeImmutable::createFromFormat( '!Y-m-d', $today, $zone );
		if ( false === $date || false === $limit ) {
			return $valid_through;
		}
		$limit = $limit->modify( '+' . self::THRESHOLD_DAYS . ' days' );

		// Same day of the month, clamped to the length of the month (31 January → 28 February → 31 March).
		$day = (int) $date->format( 'j' );
		while ( $date <= $limit ) {
			$next = $date->modify( 'first day of next month' );
			$date = $next->setDate( (int) $next->format( 'Y' ), (int) $next->format( 'n' ), min( $day, (int) $next->format( 't' ) ) );
		}

		return $date->format( 'Y-m-d' );
	}

	/**
	 * Whether the job has passed its date. The last valid day still counts as open.
	 */
	public static function is_expired( string $valid_through, bool $auto_extend, string $today ): bool {
		return '' !== $valid_through && ! $auto_extend && $valid_through < $today;
	}
}
