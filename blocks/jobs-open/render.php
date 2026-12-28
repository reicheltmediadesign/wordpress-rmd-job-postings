<?php
/**
 * Server-side rendering of rmd/jobs-open: the inner blocks without a wrapper,
 * or nothing when the container does not apply (see Blocks::skip_hidden()).
 *
 * @var array<string,mixed> $attributes Block attributes.
 * @var string              $content    Rendered inner blocks.
 *
 * @package RMD\JobPostings
 */

defined( 'ABSPATH' ) || exit;

if ( RMD\JobPostings\Blocks::shows( 'rmd/jobs-open' ) ) {
	echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- rendered blocks.
}
