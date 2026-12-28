<?php
/**
 * Shortcodes that mirror the blocks, for the classic editor and widgets:
 *
 * [rmd_jobs heading="3" meta="1" excerpt="1"]
 * [rmd_jobs_open] … [/rmd_jobs_open]   shown while at least one job is open
 * [rmd_jobs_none] … [/rmd_jobs_none]   shown while no job is open
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

use RMD\JobPostings\Domain\JobData;
use RMD\JobPostings\Render\JobList;

defined( 'ABSPATH' ) || exit;

final class Shortcodes {

	public static function init(): void {
		add_shortcode( 'rmd_jobs', [ self::class, 'jobs' ] );
		add_shortcode( 'rmd_jobs_open', [ self::class, 'when_open' ] );
		add_shortcode( 'rmd_jobs_none', [ self::class, 'when_none' ] );
	}

	/**
	 * @param array<string,string>|string $atts
	 */
	public static function jobs( $atts ): string {
		$atts = shortcode_atts(
			[
				'heading' => '3',
				'meta'    => '1',
				'excerpt' => '1',
			],
			is_array( $atts ) ? $atts : [],
			'rmd_jobs'
		);

		return JobList::render(
			[
				'headingLevel' => (int) $atts['heading'],
				'showMeta'     => JobData::flag( $atts['meta'] ),
				'showExcerpt'  => JobData::flag( $atts['excerpt'] ),
			]
		);
	}

	/**
	 * @param array<string,string>|string $atts
	 * @param string|null                 $content
	 */
	public static function when_open( $atts, $content = null ): string {
		return Blocks::shows( Blocks::WHEN_OPEN ) ? do_shortcode( (string) $content ) : '';
	}

	/**
	 * @param array<string,string>|string $atts
	 * @param string|null                 $content
	 */
	public static function when_none( $atts, $content = null ): string {
		return Blocks::shows( Blocks::WHEN_NONE ) ? do_shortcode( (string) $content ) : '';
	}
}
