<?php
/**
 * Schema.org JobPosting as JSON-LD on the page of an open job. Closed jobs
 * (draft, or past their date) emit nothing, as Google requires for filled
 * positions; pages that only list jobs carry no JobPosting either.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

use RMD\JobPostings\Domain\JobPostingSchema;

defined( 'ABSPATH' ) || exit;

final class StructuredData {

	/** Tags Google reads in a job description. */
	private const DESCRIPTION_TAGS = [
		'p'      => [],
		'br'     => [],
		'ul'     => [],
		'ol'     => [],
		'li'     => [],
		'h2'     => [],
		'h3'     => [],
		'h4'     => [],
		'strong' => [],
		'em'     => [],
	];

	public static function init(): void {
		add_action( 'wp_head', [ self::class, 'output' ], 20 );
	}

	public static function output(): void {
		if ( ! is_singular( PostType::JOB ) || ! Settings::get( 'structured_data', true ) ) {
			return;
		}
		$job_id = (int) get_queried_object_id();
		if ( ! Jobs::is_open( $job_id ) ) {
			return;
		}

		/**
		 * Filters the JSON-LD node emitted for a job. Return an empty array
		 * to suppress the output.
		 *
		 * @param array $node   The schema.org node.
		 * @param int   $job_id The job.
		 */
		$node = apply_filters( 'rmd_jp_jsonld', self::node( $job_id ), $job_id );
		if ( ! is_array( $node ) || [] === $node ) {
			return;
		}

		$json = wp_json_encode( $node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( false === $json ) {
			// Keep the page intact but leave a trace instead of failing silently.
			echo "<!-- rmd-job-postings: JobPosting JSON-LD could not be encoded -->\n";
			return;
		}
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON for a script element.
	}

	/**
	 * @return array<string,mixed> Empty when a required property is missing.
	 */
	public static function node( int $job_id ): array {
		$post = get_post( $job_id );
		if ( ! $post ) {
			return [];
		}

		$data          = Jobs::data( $job_id );
		$valid_through = Jobs::valid_through( $job_id );

		return JobPostingSchema::build(
			[
				'title'            => html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES, 'UTF-8' ),
				'description'      => self::description( (string) $post->post_content ),
				'url'              => (string) get_permalink( $post ),
				'identifier'       => (string) $post->ID,
				'date_posted'      => (string) get_post_time( 'Y-m-d', false, $post ),
				// End of the last valid day in the time zone of the site.
				'valid_through'    => '' !== $valid_through ? $valid_through . 'T23:59:59' . wp_date( 'P', (int) strtotime( $valid_through . ' 12:00:00' ) ) : '',
				'employment_types' => $data['employment_types'],
				'organization'     => Settings::organization(),
				'address'          => Jobs::address( $job_id ),
				'salary'           => $data['salary'],
				'currency'         => (string) Settings::get( 'currency', 'EUR' ),
				'direct_apply'     => (bool) Settings::get( 'direct_apply', false ),
			]
		);
	}

	/**
	 * The rendered description, reduced to the tags Google reads.
	 */
	private static function description( string $content ): string {
		$html = do_shortcode( do_blocks( $content ) );
		$html = wp_kses( $html, self::DESCRIPTION_TAGS );
		return trim( (string) preg_replace( '/\s+/', ' ', $html ) );
	}
}
