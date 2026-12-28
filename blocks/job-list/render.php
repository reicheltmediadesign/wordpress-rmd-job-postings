<?php
/**
 * Server-side rendering of rmd/job-list.
 *
 * @var array<string,mixed> $attributes Block attributes.
 *
 * @package RMD\JobPostings
 */

defined( 'ABSPATH' ) || exit;

echo RMD\JobPostings\Render\JobList::render( $attributes, get_block_wrapper_attributes( [ 'class' => 'rmd-jp-list' ] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the render class.
