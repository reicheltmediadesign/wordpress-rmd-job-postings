<?php
/**
 * Jobs → Settings: hiring organisation, default address, application link,
 * permalinks and output. Also explains how the blocks work together.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Admin;

use RMD\JobPostings\Domain\JobPostingSchema;
use RMD\JobPostings\Plugin;
use RMD\JobPostings\PostType;
use RMD\JobPostings\Settings;

defined( 'ABSPATH' ) || exit;

final class SettingsPage {

	public const SLUG = 'rmd-jp-settings';

	public static function init(): void {
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_notices', [ self::class, 'incomplete_notice' ] );
		add_filter( 'plugin_action_links_' . RMD_JP_BASENAME, [ self::class, 'action_links' ] );
	}

	public static function url(): string {
		return admin_url( 'edit.php?post_type=' . PostType::JOB . '&page=' . self::SLUG );
	}

	public static function menu(): void {
		add_submenu_page(
			'edit.php?post_type=' . PostType::JOB,
			__( 'Job postings settings', 'rmd-job-postings' ),
			__( 'Settings', 'rmd-job-postings' ),
			Plugin::CAP,
			self::SLUG,
			[ self::class, 'render' ]
		);
	}

	/**
	 * @param string[] $links
	 * @return string[]
	 */
	public static function action_links( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'rmd-job-postings' ) . '</a>' );
		return $links;
	}

	/**
	 * Search engines get no JobPosting without an organisation name and a town.
	 */
	public static function incomplete_notice(): void {
		$screen = get_current_screen();
		if ( ! $screen || PostType::JOB !== $screen->post_type || ! Settings::get( 'structured_data', true ) ) {
			return;
		}
		$probe = JobPostingSchema::build(
			[
				'title'        => 'x',
				'description'  => 'x',
				'date_posted'  => '2000-01-01',
				'organization' => Settings::organization(),
				'address'      => (array) Settings::get( 'address', [] ),
			]
		);
		if ( [] !== $probe ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>' . esc_html__( 'Jobs are not yet passed on to search engines: the name of the organisation or the town of the address is missing.', 'rmd-job-postings' );
		if ( current_user_can( Plugin::CAP ) ) {
			echo ' <a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open the settings', 'rmd-job-postings' ) . '</a>';
		}
		echo '</p></div>';
	}

	public static function render(): void {
		if ( ! current_user_can( Plugin::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'rmd-job-postings' ) );
		}

		$settings     = Settings::get();
		$organization = Settings::organization();
		$option       = Settings::OPTION;

		echo '<div class="wrap"><h1>' . esc_html__( 'Job postings settings', 'rmd-job-postings' ) . '</h1>';
		settings_errors();
		echo '<form method="post" action="options.php">';
		settings_fields( Settings::GROUP );

		echo '<h2>' . esc_html__( 'Hiring organisation', 'rmd-job-postings' ) . '</h2>';
		echo '<p>' . esc_html__( 'Passed on to search engines with every job. Empty fields use the value shown in grey.', 'rmd-job-postings' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tbody>';
		self::text_row( $option . '[organization][name]', __( 'Name', 'rmd-job-postings' ), (string) $settings['organization']['name'], $organization['name'] );
		self::text_row( $option . '[organization][url]', __( 'Website', 'rmd-job-postings' ), (string) $settings['organization']['url'], $organization['url'], 'url' );
		self::text_row( $option . '[organization][logo]', __( 'Logo (address of the image)', 'rmd-job-postings' ), (string) $settings['organization']['logo'], $organization['logo'], 'url' );
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Address', 'rmd-job-postings' ) . '</h2>';
		echo '<p>' . esc_html__( 'Where the jobs are. A job can name a different place.', 'rmd-job-postings' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tbody>';
		$address = [
			'street'   => __( 'Street and number', 'rmd-job-postings' ),
			'postcode' => __( 'Postcode', 'rmd-job-postings' ),
			'city'     => __( 'Town', 'rmd-job-postings' ),
			'region'   => __( 'Region or state', 'rmd-job-postings' ),
			'country'  => __( 'Country code (e.g. DE)', 'rmd-job-postings' ),
		];
		foreach ( $address as $key => $label ) {
			self::text_row( $option . '[address][' . $key . ']', $label, (string) $settings['address'][ $key ] );
		}
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Applications', 'rmd-job-postings' ) . '</h2>';
		echo '<table class="form-table" role="presentation"><tbody>';
		self::text_row(
			$option . '[apply_link]',
			__( 'Apply via', 'rmd-job-postings' ),
			(string) preg_replace( '/^mailto:/', '', (string) $settings['apply_link'] ),
			'',
			'text',
			__( 'Web address of a form or an e-mail address for the "Apply now" button. A job can name its own. Without one there is no button.', 'rmd-job-postings' )
		);
		self::checkbox_row(
			$option . '[direct_apply]',
			__( 'Direct application', 'rmd-job-postings' ),
			(bool) $settings['direct_apply'],
			__( 'Applicants can apply on this website itself', 'rmd-job-postings' ),
			__( 'Tick this only if the job page leads straight to a form on this website. Search engines are told so (directApply).', 'rmd-job-postings' )
		);
		self::text_row( $option . '[currency]', __( 'Currency of salaries', 'rmd-job-postings' ), (string) $settings['currency'], '', 'text', __( 'Three letters, e.g. EUR.', 'rmd-job-postings' ) );
		echo '</tbody></table>';

		echo '<h2>' . esc_html__( 'Pages', 'rmd-job-postings' ) . '</h2>';
		echo '<table class="form-table" role="presentation"><tbody>';
		self::text_row(
			$option . '[slug]',
			__( 'Address of the job pages', 'rmd-job-postings' ),
			(string) $settings['slug'],
			'',
			'text',
			/* translators: %s: example address */
			sprintf( __( 'First part of the address, e.g. %s', 'rmd-job-postings' ), home_url( '/' . $settings['slug'] . '/physiotherapist/' ) )
		);
		echo '<tr><th scope="row"><label for="rmd-jp-overview-page">' . esc_html__( 'Page with the job list', 'rmd-job-postings' ) . '</label></th><td>';
		wp_dropdown_pages(
			[
				'name'              => esc_attr( $option . '[overview_page]' ),
				'id'                => 'rmd-jp-overview-page',
				'selected'          => (int) $settings['overview_page'],
				'show_option_none'  => esc_html__( '— None —', 'rmd-job-postings' ),
				'option_none_value' => '0',
			]
		);
		echo '<p class="description">' . esc_html__( 'A job past its date links to this page.', 'rmd-job-postings' ) . '</p></td></tr>';
		self::checkbox_row(
			$option . '[single_details]',
			__( 'Job page', 'rmd-job-postings' ),
			(bool) $settings['single_details'],
			__( 'Show employment, location, salary and the "Apply now" button around the description', 'rmd-job-postings' )
		);
		self::checkbox_row(
			$option . '[structured_data]',
			__( 'Search engines', 'rmd-job-postings' ),
			(bool) $settings['structured_data'],
			__( 'Pass open jobs on to search engines (schema.org JobPosting)', 'rmd-job-postings' ),
			__( 'Only open jobs are passed on. A job set back to draft or past its date is left out at once.', 'rmd-job-postings' )
		);
		self::checkbox_row(
			$option . '[delete_on_uninstall]',
			__( 'Uninstall', 'rmd-job-postings' ),
			(bool) $settings['delete_on_uninstall'],
			__( 'Delete all jobs and settings when the plugin is deleted', 'rmd-job-postings' )
		);
		echo '</tbody></table>';

		submit_button();
		echo '</form>';

		self::help();
		echo '</div>';
	}

	private static function help(): void {
		echo '<h2>' . esc_html__( 'How the career page switches by itself', 'rmd-job-postings' ) . '</h2>';
		echo '<ol>';
		echo '<li>' . esc_html__( 'Create each position under Jobs → Add job. Publishing opens it, setting it back to draft closes it.', 'rmd-job-postings' ) . '</li>';
		echo '<li>' . esc_html__( 'On your career page, insert the block "Open jobs". Put an introduction and the block "Job list" into it. All of this only shows while at least one job is open.', 'rmd-job-postings' ) . '</li>';
		echo '<li>' . esc_html__( 'Below it, insert the block "No open jobs" and write the general information into it, for example that unsolicited applications are welcome. This only shows while no job is open.', 'rmd-job-postings' ) . '</li>';
		echo '</ol>';
		echo '<p>' . esc_html__( 'In the classic editor the same works with shortcodes:', 'rmd-job-postings' ) . '</p>';
		echo '<p><code>[rmd_jobs_open] … [rmd_jobs] [/rmd_jobs_open]</code><br><code>[rmd_jobs_none] … [/rmd_jobs_none]</code></p>';
	}

	private static function text_row( string $name, string $label, string $value, string $placeholder = '', string $type = 'text', string $description = '' ): void {
		$id = 'rmd-jp-' . trim( (string) preg_replace( '/[^a-z0-9]+/', '-', strtolower( $name ) ), '-' );
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%4$s" value="%5$s" placeholder="%6$s" class="regular-text">',
			esc_attr( $id ),
			esc_html( $label ),
			esc_attr( $type ),
			esc_attr( $name ),
			esc_attr( $value ),
			esc_attr( $placeholder )
		);
		if ( '' !== $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</td></tr>';
	}

	private static function checkbox_row( string $name, string $heading, bool $checked, string $label, string $description = '' ): void {
		// The hidden field posts "0" for an unticked box, so it does not fall back to the default.
		printf(
			'<tr><th scope="row">%1$s</th><td><input type="hidden" name="%2$s" value="0"><label><input type="checkbox" name="%2$s" value="1"%3$s> %4$s</label>',
			esc_html( $heading ),
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html( $label )
		);
		if ( '' !== $description ) {
			echo '<p class="description">' . esc_html( $description ) . '</p>';
		}
		echo '</td></tr>';
	}
}
