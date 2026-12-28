<?php
/**
 * Adds the facts of a job (employment, place, salary), the button to apply
 * and, for a job past its date, a notice to the page of a single job, so
 * themes need no special template.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

use RMD\JobPostings\Render\JobDetails;

defined( 'ABSPATH' ) || exit;

final class SingleView {

	public static function init(): void {
		add_filter( 'the_content', [ self::class, 'add_details' ], 20 );
	}

	/**
	 * @param mixed $content
	 * @return mixed
	 */
	public static function add_details( $content ) {
		if ( ! is_string( $content ) || ! is_singular( PostType::JOB ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( ! Settings::get( 'single_details', true ) ) {
			return $content;
		}
		$job_id = (int) get_the_ID();
		if ( get_queried_object_id() !== $job_id ) {
			return $content;
		}

		wp_enqueue_style( Blocks::STYLE_HANDLE );

		if ( Jobs::is_expired( $job_id ) ) {
			return JobDetails::closed_notice() . $content;
		}

		return JobDetails::facts( $job_id ) . $content . JobDetails::apply( $job_id );
	}
}
