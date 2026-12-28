<?php
/**
 * Functions for themes. Guard calls with function_exists(), so the theme keeps
 * working without the plugin.
 *
 * @package RMD\JobPostings
 */

defined( 'ABSPATH' ) || exit;

/**
 * Jobs that are open right now: published and not past their "valid through" date.
 *
 * @return WP_Post[]
 */
function rmd_jp_open_jobs(): array {
	return RMD\JobPostings\Jobs::open();
}

/**
 * Whether at least one job is open right now.
 */
function rmd_jp_has_open_jobs(): bool {
	return [] !== RMD\JobPostings\Jobs::open();
}
