<?php
/**
 * Markup around the description on the page of a single job.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Render;

use RMD\JobPostings\Jobs;
use RMD\JobPostings\Labels;
use RMD\JobPostings\Settings;

defined( 'ABSPATH' ) || exit;

final class JobDetails {

	/**
	 * Employment, place and salary as a list of terms, '' when nothing is set.
	 */
	public static function facts( int $job_id ): string {
		$rows = self::rows( $job_id );
		if ( [] === $rows ) {
			return '';
		}

		$html = '';
		foreach ( $rows as $key => [ $label, $value ] ) {
			$html .= '<div class="rmd-jp-facts__row rmd-jp-facts__row--' . esc_attr( $key ) . '"><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}
		return '<dl class="rmd-jp-facts">' . $html . '</dl>';
	}

	/**
	 * @return array<string,array{0:string,1:string}> key => [ label, value ].
	 */
	public static function rows( int $job_id ): array {
		$data    = Jobs::data( $job_id );
		$address = Jobs::address( $job_id );
		$rows    = [];

		$employment = Labels::employment( $data['employment_types'] );
		if ( '' !== $employment ) {
			$rows['employment'] = [ __( 'Employment', 'rmd-job-postings' ), $employment ];
		}
		if ( '' !== $address['city'] ) {
			$rows['location'] = [ __( 'Location', 'rmd-job-postings' ), $address['city'] ];
		}
		$salary = Labels::salary( $data['salary'], (string) Settings::get( 'currency', 'EUR' ) );
		if ( '' !== $salary ) {
			$rows['salary'] = [ __( 'Salary', 'rmd-job-postings' ), $salary ];
		}

		/**
		 * Filters the facts shown above the description of a job.
		 *
		 * @param array<string,array{0:string,1:string}> $rows   key => [ label, value ].
		 * @param int                                    $job_id The job.
		 */
		return (array) apply_filters( 'rmd_jp_facts', $rows, $job_id );
	}

	/**
	 * The button to apply, '' without a link.
	 */
	public static function apply( int $job_id ): string {
		$link = Jobs::apply_link( $job_id );
		if ( '' === $link ) {
			return '';
		}
		if ( 0 === strpos( $link, 'mailto:' ) ) {
			$link .= '?subject=' . rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title( $job_id ) ), ENT_QUOTES, 'UTF-8' ) );
		}

		return '<p class="rmd-jp-apply"><a class="rmd-jp-apply__button wp-element-button" href="' . esc_url( $link, [ 'http', 'https', 'mailto' ] ) . '">'
			. esc_html__( 'Apply now', 'rmd-job-postings' ) . '</a></p>';
	}

	/**
	 * Notice on the page of a job past its date.
	 */
	public static function closed_notice(): string {
		$html     = esc_html__( 'This position has been filled and is no longer open.', 'rmd-job-postings' );
		$overview = Jobs::overview_url();
		if ( '' !== $overview ) {
			$html .= ' <a href="' . esc_url( $overview ) . '">' . esc_html__( 'Current jobs', 'rmd-job-postings' ) . '</a>';
		}
		return '<p class="rmd-jp-closed" role="note">' . $html . '</p>';
	}
}
