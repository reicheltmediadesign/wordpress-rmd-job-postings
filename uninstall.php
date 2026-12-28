<?php
/**
 * Removes all plugin data when the plugin is deleted, but only if the site
 * owner opted in under Jobs → Settings.
 *
 * @package RMD\JobPostings
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Deletes the jobs and options of the current site.
 */
function rmd_jp_uninstall_site(): void {
	$settings = get_option( 'rmd_jp_settings', [] );
	if ( ! is_array( $settings ) || empty( $settings['delete_on_uninstall'] ) ) {
		return;
	}

	// "any" leaves out the trash.
	foreach ( [ 'any', 'trash' ] as $status ) {
		$post_ids = get_posts(
			[
				'post_type'      => 'rmd_jp_job',
				'post_status'    => $status,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'lang'           => '', // Polylang: every language.
			]
		);
		foreach ( $post_ids as $post_id ) {
			wp_delete_post( (int) $post_id, true );
		}
	}

	foreach ( [ 'rmd_jp_settings', 'rmd_jp_version', 'rmd_jp_flush_rewrite', 'external_updates-rmd-job-postings' ] as $option ) {
		delete_option( $option );
	}

	flush_rewrite_rules( false );
}

if ( is_multisite() ) {
	$rmd_jp_site_ids = get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	);
	foreach ( $rmd_jp_site_ids as $rmd_jp_site_id ) {
		switch_to_blog( (int) $rmd_jp_site_id );
		rmd_jp_uninstall_site();
		restore_current_blog();
	}
} else {
	rmd_jp_uninstall_site();
}
