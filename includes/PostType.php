<?php
/**
 * Registers the job post type. Title, description, excerpt and image are
 * ordinary post fields; everything else is one post meta (see Jobs).
 * Publishing a job opens it, a draft closes it.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

use RMD\JobPostings\Domain\JobData;

defined( 'ABSPATH' ) || exit;

final class PostType {

	public const JOB = 'rmd_jp_job';

	private const FLUSH_OPTION = 'rmd_jp_flush_rewrite';

	public static function init(): void {
		add_action( 'init', [ self::class, 'register' ] );
		add_action( 'init', [ self::class, 'maybe_flush' ], 99 );
		add_filter( 'post_updated_messages', [ self::class, 'messages' ] );
	}

	public static function register(): void {
		register_post_type(
			self::JOB,
			[
				'labels'              => [
					'name'                   => __( 'Jobs', 'rmd-job-postings' ),
					'singular_name'          => __( 'Job', 'rmd-job-postings' ),
					'menu_name'              => __( 'Jobs', 'rmd-job-postings' ),
					'all_items'              => __( 'All jobs', 'rmd-job-postings' ),
					'add_new'                => __( 'Add job', 'rmd-job-postings' ),
					'add_new_item'           => __( 'Add new job', 'rmd-job-postings' ),
					'edit_item'              => __( 'Edit job', 'rmd-job-postings' ),
					'new_item'               => __( 'New job', 'rmd-job-postings' ),
					'view_item'              => __( 'View job', 'rmd-job-postings' ),
					'search_items'           => __( 'Search jobs', 'rmd-job-postings' ),
					'not_found'              => __( 'No jobs found.', 'rmd-job-postings' ),
					'not_found_in_trash'     => __( 'No jobs in the trash.', 'rmd-job-postings' ),
					'item_published'         => __( 'Job published.', 'rmd-job-postings' ),
					'item_updated'           => __( 'Job updated.', 'rmd-job-postings' ),
					'item_trashed'           => __( 'Job moved to the trash.', 'rmd-job-postings' ),
					'item_reverted_to_draft' => __( 'Job reverted to draft. It is closed now.', 'rmd-job-postings' ),
				],
				'description'         => __( 'Job postings managed by RMD Job Postings.', 'rmd-job-postings' ),
				'public'              => true,
				'show_in_rest'        => true,
				'exclude_from_search' => false,
				'has_archive'         => false,
				'hierarchical'        => false,
				'menu_position'       => 26,
				'menu_icon'           => 'dashicons-businessperson',
				'supports'            => [ 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ],
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'rewrite'             => [
					'slug'       => (string) Settings::get( 'slug', Domain\Settings::DEFAULT_SLUG ),
					'with_front' => false,
					'feeds'      => false,
				],
			]
		);

		register_post_meta(
			self::JOB,
			Jobs::META,
			[
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => [ JobData::class, 'parse' ],
				'auth_callback'     => static fn (): bool => current_user_can( 'edit_pages' ),
			]
		);
	}

	/**
	 * Messages of the edit screen, which otherwise speak of "posts".
	 *
	 * @param array<string, array<int, string>> $messages
	 * @return array<string, array<int, string>>
	 */
	public static function messages( array $messages ): array {
		$view = sprintf( ' <a href="%s">%s</a>', esc_url( (string) get_permalink() ), esc_html__( 'View job', 'rmd-job-postings' ) );

		$messages[ self::JOB ] = [
			1  => esc_html__( 'Job updated.', 'rmd-job-postings' ) . $view,
			4  => esc_html__( 'Job updated.', 'rmd-job-postings' ),
			6  => esc_html__( 'Job published.', 'rmd-job-postings' ) . $view,
			7  => esc_html__( 'Job saved.', 'rmd-job-postings' ),
			8  => esc_html__( 'Job submitted for review.', 'rmd-job-postings' ),
			9  => esc_html__( 'Job scheduled.', 'rmd-job-postings' ),
			10 => esc_html__( 'Job draft updated.', 'rmd-job-postings' ),
		];
		return $messages;
	}

	/**
	 * Rewrite rules are rebuilt on the next request, after the post type is registered with its new slug.
	 */
	public static function request_flush(): void {
		update_option( self::FLUSH_OPTION, '1', true );
	}

	public static function maybe_flush(): void {
		if ( '1' !== get_option( self::FLUSH_OPTION ) ) {
			return;
		}
		delete_option( self::FLUSH_OPTION );
		flush_rewrite_rules( false );
	}
}
