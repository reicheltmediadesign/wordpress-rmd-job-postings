<?php
/**
 * Registers the blocks and their stylesheets.
 *
 * - rmd/job-list:  the open jobs (dynamic, see Render\JobList).
 * - rmd/jobs-open: a container whose content shows while at least one job is open.
 * - rmd/jobs-none: a container whose content shows while no job is open.
 *
 * The containers save their inner blocks and print them without a wrapper, so
 * the theme styles the content like any other. A hidden container is skipped
 * before its inner blocks render (pre_render_block).
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

defined( 'ABSPATH' ) || exit;

final class Blocks {

	public const NAMES = [ 'job-list', 'jobs-open', 'jobs-none' ];

	public const WHEN_OPEN = 'rmd/jobs-open';
	public const WHEN_NONE = 'rmd/jobs-none';

	public const STYLE_HANDLE = 'rmd-job-postings';
	public const EDITOR_STYLE = 'rmd-job-postings-editor';

	public static function init(): void {
		add_action( 'init', [ self::class, 'register' ] );
		add_filter( 'pre_render_block', [ self::class, 'skip_hidden' ], 10, 2 );
	}

	public static function register(): void {
		wp_register_style( self::STYLE_HANDLE, RMD_JP_URL . 'assets/css/front.css', [], self::version( 'assets/css/front.css' ) );
		wp_register_style( self::EDITOR_STYLE, RMD_JP_URL . 'assets/css/editor.css', [], self::version( 'assets/css/editor.css' ) );

		foreach ( self::NAMES as $name ) {
			register_block_type( RMD_JP_DIR . 'blocks/' . $name );
			wp_set_script_translations( 'rmd-' . $name . '-editor-script', 'rmd-job-postings', RMD_JP_DIR . 'languages' );
		}
	}

	/**
	 * Whether a container shows right now.
	 */
	public static function shows( string $block_name ): bool {
		$has_open = [] !== Jobs::open();
		return self::WHEN_OPEN === $block_name ? $has_open : ! $has_open;
	}

	/**
	 * Renders nothing for the container that does not apply, without rendering its inner blocks.
	 *
	 * @param string|null         $pre_render   Output that replaces the block, null to render it.
	 * @param array<string,mixed> $parsed_block The block.
	 * @return string|null
	 */
	public static function skip_hidden( $pre_render, $parsed_block ) {
		$name = is_array( $parsed_block ) ? (string) ( $parsed_block['blockName'] ?? '' ) : '';
		if ( self::WHEN_OPEN !== $name && self::WHEN_NONE !== $name ) {
			return $pre_render;
		}
		return self::shows( $name ) ? $pre_render : '';
	}

	/**
	 * Asset version: file modification time, so browsers pick up changes without a version bump.
	 *
	 * @param string $relative Path relative to the plugin folder.
	 */
	public static function version( string $relative ): string {
		$file = RMD_JP_DIR . $relative;
		return is_readable( $file ) ? (string) filemtime( $file ) : RMD_JP_VERSION;
	}
}
