<?php
/**
 * Plugin bootstrap: wires all parts to WordPress hooks.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	/** Changing the settings (organisation, address, permalinks). */
	public const CAP = 'manage_options';

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', [ self::class, 'load_textdomain' ], 1 );
		add_action( 'init', [ Upgrade::class, 'run' ], 5 );

		Updater::init();
		Settings::init();
		PostType::init();
		Blocks::init();
		Shortcodes::init();
		SingleView::init();
		StructuredData::init();

		if ( is_admin() ) {
			Admin\JobMetaBox::init();
			Admin\Columns::init();
			Admin\SettingsPage::init();
		}
	}

	public static function load_textdomain(): void {
		load_plugin_textdomain( 'rmd-job-postings', false, dirname( RMD_JP_BASENAME ) . '/languages' );
	}

	public static function activate(): void {
		PostType::request_flush();
	}

	public static function deactivate(): void {
		flush_rewrite_rules();
	}
}
