<?php
/**
 * "Job list" block and shortcode: the open jobs with a link to each page.
 * Renders nothing while no job is open; what the page shows then is up to the
 * "No open jobs" block.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Render;

use RMD\JobPostings\Blocks;
use RMD\JobPostings\Jobs;
use RMD\JobPostings\Labels;

defined( 'ABSPATH' ) || exit;

final class JobList {

	/**
	 * @param array<string,mixed> $attributes headingLevel (2–4), showMeta, showExcerpt.
	 * @param string              $wrapper    Attributes for the root element, e.g. from get_block_wrapper_attributes().
	 */
	public static function render( array $attributes, string $wrapper = '' ): string {
		$jobs = Jobs::open();
		if ( [] === $jobs ) {
			return '';
		}

		$level        = min( 4, max( 2, (int) ( $attributes['headingLevel'] ?? 3 ) ) );
		$show_meta    = ! isset( $attributes['showMeta'] ) || ! empty( $attributes['showMeta'] );
		$show_excerpt = ! isset( $attributes['showExcerpt'] ) || ! empty( $attributes['showExcerpt'] );

		wp_enqueue_style( Blocks::STYLE_HANDLE );

		$items = '';
		foreach ( $jobs as $job ) {
			$job_id = (int) $job->ID;
			$url    = (string) get_permalink( $job );
			$title  = get_the_title( $job );

			$item = sprintf( '<h%1$d class="rmd-jp-list__title"><a href="%2$s">%3$s</a></h%1$d>', $level, esc_url( $url ), esc_html( wp_strip_all_tags( $title ) ) );

			if ( $show_meta ) {
				$meta = array_filter( [ Labels::employment( Jobs::data( $job_id )['employment_types'] ), Jobs::address( $job_id )['city'] ], 'strlen' );
				if ( [] !== $meta ) {
					$item .= '<p class="rmd-jp-list__meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
				}
			}

			if ( $show_excerpt && has_excerpt( $job ) ) {
				$item .= '<p class="rmd-jp-list__excerpt">' . esc_html( wp_strip_all_tags( get_the_excerpt( $job ) ) ) . '</p>';
			}

			$item .= sprintf(
				'<p class="rmd-jp-list__more"><a href="%1$s">%2$s<span class="screen-reader-text">: %3$s</span></a></p>',
				esc_url( $url ),
				esc_html__( 'View job', 'rmd-job-postings' ),
				esc_html( wp_strip_all_tags( $title ) )
			);

			$items .= '<li class="rmd-jp-list__item">' . $item . '</li>';
		}

		$wrapper = '' !== $wrapper ? $wrapper : 'class="rmd-jp-list"';
		return '<ul ' . $wrapper . '>' . $items . '</ul>';
	}
}
