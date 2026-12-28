<?php
/**
 * Reads and writes jobs. A job is open while it is published and has not
 * passed its "valid through" date; everything on the site (list, conditional
 * blocks, structured data) asks this class.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

use RMD\JobPostings\Domain\JobData;
use RMD\JobPostings\Domain\Validity;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class Jobs {

	public const META = '_rmd_jp_job';

	/** @var WP_Post[]|null */
	private static ?array $open = null;

	/**
	 * @return array<string,mixed> See JobData::defaults().
	 */
	public static function data( int $job_id ): array {
		return JobData::parse( get_post_meta( $job_id, self::META, true ) );
	}

	/**
	 * @param array<string,mixed> $data
	 */
	public static function save( int $job_id, array $data ): void {
		update_post_meta( $job_id, self::META, wp_slash( JobData::parse( $data ) ) );
		self::$open = null;
	}

	/**
	 * Today in the time zone of the site.
	 */
	public static function today(): string {
		return current_time( 'Y-m-d' );
	}

	public static function is_expired( int $job_id ): bool {
		$data = self::data( $job_id );
		return Validity::is_expired( $data['valid_through'], $data['auto_extend'], self::today() );
	}

	public static function is_open( int $job_id ): bool {
		return PostType::JOB === get_post_type( $job_id ) && 'publish' === get_post_status( $job_id ) && ! self::is_expired( $job_id );
	}

	/**
	 * The date published as validThrough, '' for an open-ended job.
	 */
	public static function valid_through( int $job_id ): string {
		$data = self::data( $job_id );
		return Validity::effective( $data['valid_through'], $data['auto_extend'], self::today() );
	}

	/**
	 * Open jobs in the order set under "Order", then by title.
	 *
	 * @return WP_Post[]
	 */
	public static function open(): array {
		if ( null === self::$open ) {
			$posts = get_posts(
				[
					'post_type'        => PostType::JOB,
					'post_status'      => 'publish',
					'posts_per_page'   => 100,
					'orderby'          => [
						'menu_order' => 'ASC',
						'title'      => 'ASC',
					],
					'suppress_filters' => false,
					'no_found_rows'    => true,
				]
			);

			self::$open = array_values( array_filter( $posts, static fn ( WP_Post $post ): bool => ! self::is_expired( (int) $post->ID ) ) );
		}

		/**
		 * Filters the jobs that count as open.
		 *
		 * @param WP_Post[] $jobs Open jobs.
		 */
		return (array) apply_filters( 'rmd_jp_open_jobs', self::$open );
	}

	/**
	 * Address of the job: its own fields, each empty one taken from the settings.
	 *
	 * @return array<string,string>
	 */
	public static function address( int $job_id ): array {
		$own = self::data( $job_id )['address'];
		// A job with a town of its own is somewhere else: the street of the settings does not belong to it.
		if ( '' !== $own['city'] ) {
			if ( '' === $own['country'] ) {
				$own['country'] = (string) ( (array) Settings::get( 'address', [] ) )['country'];
			}
			return $own;
		}
		return JobData::address( Settings::get( 'address', [] ) );
	}

	/**
	 * Where to apply: the link of the job, else the one from the settings.
	 */
	public static function apply_link( int $job_id ): string {
		$own = self::data( $job_id )['apply_link'];
		return '' !== $own ? $own : (string) Settings::get( 'apply_link', '' );
	}

	/**
	 * Address of the page that lists the jobs, '' when none is chosen.
	 */
	public static function overview_url(): string {
		$page_id = (int) Settings::get( 'overview_page', 0 );
		return $page_id > 0 && 'publish' === get_post_status( $page_id ) ? (string) get_permalink( $page_id ) : '';
	}

	public static function forget(): void {
		self::$open = null;
	}
}
