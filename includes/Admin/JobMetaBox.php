<?php
/**
 * Fields of a job below the description: employment, validity, salary,
 * location and where to apply. Saved as one post meta through JobData::parse().
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Admin;

use RMD\JobPostings\Jobs;
use RMD\JobPostings\Labels;
use RMD\JobPostings\PostType;
use RMD\JobPostings\Settings;
use WP_Post;

defined( 'ABSPATH' ) || exit;

final class JobMetaBox {

	public const FIELD        = 'rmd_jp_job';
	public const NONCE_FIELD  = 'rmd_jp_job_nonce';
	public const NONCE_ACTION = 'rmd_jp_save_job_';

	public static function init(): void {
		add_action( 'add_meta_boxes_' . PostType::JOB, [ self::class, 'add' ] );
		add_action( 'save_post_' . PostType::JOB, [ self::class, 'save' ] );
	}

	public static function add(): void {
		add_meta_box( 'rmd-jp-job', __( 'Job details', 'rmd-job-postings' ), [ self::class, 'render' ], PostType::JOB, 'normal', 'high' );
	}

	public static function render( WP_Post $post ): void {
		$data     = Jobs::data( (int) $post->ID );
		$settings = Settings::get();
		$default  = (array) $settings['address'];
		$name     = self::FIELD;

		wp_nonce_field( self::NONCE_ACTION . $post->ID, self::NONCE_FIELD );

		echo '<p class="description">' . esc_html__( 'The job is open while it is published. Set it back to draft once the position is filled: it then disappears from the site and from the data for search engines.', 'rmd-job-postings' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tbody>';

		echo '<tr><th scope="row">' . esc_html__( 'Employment', 'rmd-job-postings' ) . '</th><td><fieldset>';
		foreach ( Labels::employment_types() as $value => $label ) {
			printf(
				'<label style="display:inline-block;margin:0 1.25em .35em 0"><input type="checkbox" name="%1$s[employment_types][]" value="%2$s"%3$s> %4$s</label>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( in_array( $value, $data['employment_types'], true ), true, false ),
				esc_html( $label )
			);
		}
		echo '</fieldset></td></tr>';

		echo '<tr><th scope="row"><label for="rmd-jp-valid-through">' . esc_html__( 'Valid through', 'rmd-job-postings' ) . '</label></th><td>';
		printf( '<input type="date" id="rmd-jp-valid-through" name="%1$s[valid_through]" value="%2$s">', esc_attr( $name ), esc_attr( $data['valid_through'] ) );
		echo '<p class="description">' . esc_html__( 'After this day the job closes by itself. Leave empty for a job without an end date.', 'rmd-job-postings' ) . '</p>';
		printf(
			'<p><label><input type="checkbox" name="%1$s[auto_extend]" value="1"%2$s> %3$s</label></p>',
			esc_attr( $name ),
			checked( $data['auto_extend'], true, false ),
			esc_html__( 'Extend automatically', 'rmd-job-postings' )
		);
		echo '<p class="description">' . esc_html__( 'Moves the date on by one month whenever it is less than a week away. The job then only ends when you set it back to draft.', 'rmd-job-postings' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Salary', 'rmd-job-postings' ) . '</th><td>';
		printf(
			'<label class="screen-reader-text" for="rmd-jp-salary-min">%2$s</label><input type="text" inputmode="decimal" class="small-text" style="width:8em" id="rmd-jp-salary-min" name="%1$s[salary][min]" value="%3$s" placeholder="%2$s"> – ',
			esc_attr( $name ),
			esc_attr__( 'from', 'rmd-job-postings' ),
			esc_attr( $data['salary']['min'] )
		);
		printf(
			'<label class="screen-reader-text" for="rmd-jp-salary-max">%2$s</label><input type="text" inputmode="decimal" class="small-text" style="width:8em" id="rmd-jp-salary-max" name="%1$s[salary][max]" value="%3$s" placeholder="%2$s"> %4$s ',
			esc_attr( $name ),
			esc_attr__( 'to', 'rmd-job-postings' ),
			esc_attr( $data['salary']['max'] ),
			esc_html( (string) $settings['currency'] )
		);
		printf( '<label class="screen-reader-text" for="rmd-jp-salary-unit">%2$s</label><select id="rmd-jp-salary-unit" name="%1$s[salary][unit]">', esc_attr( $name ), esc_html__( 'Period', 'rmd-job-postings' ) );
		foreach ( Labels::salary_units() as $value => $label ) {
			printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $value ), selected( $data['salary']['unit'], $value, false ), esc_html( $label ) );
		}
		echo '</select>';
		echo '<p class="description">' . esc_html__( 'Optional, gross. One amount or a range.', 'rmd-job-postings' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Location', 'rmd-job-postings' ) . '</th><td>';
		$fields = [
			'street'   => [ __( 'Street and number', 'rmd-job-postings' ), 'regular-text' ],
			'postcode' => [ __( 'Postcode', 'rmd-job-postings' ), 'small-text' ],
			'city'     => [ __( 'Town', 'rmd-job-postings' ), 'regular-text' ],
			'region'   => [ __( 'Region or state', 'rmd-job-postings' ), 'regular-text' ],
			'country'  => [ __( 'Country code (e.g. DE)', 'rmd-job-postings' ), 'small-text' ],
		];
		foreach ( $fields as $key => [ $label, $class ] ) {
			printf(
				'<p><label for="rmd-jp-address-%1$s">%2$s</label><br><input type="text" id="rmd-jp-address-%1$s" name="%3$s[address][%1$s]" value="%4$s" class="%5$s" placeholder="%6$s"></p>',
				esc_attr( $key ),
				esc_html( $label ),
				esc_attr( $name ),
				esc_attr( $data['address'][ $key ] ),
				esc_attr( $class ),
				esc_attr( (string) ( $default[ $key ] ?? '' ) )
			);
		}
		echo '<p class="description">' . esc_html__( 'Only fill this in when the job is at a different place than the address in the settings.', 'rmd-job-postings' ) . '</p>';
		echo '</td></tr>';

		echo '<tr><th scope="row"><label for="rmd-jp-apply-link">' . esc_html__( 'Apply via', 'rmd-job-postings' ) . '</label></th><td>';
		printf(
			'<input type="text" id="rmd-jp-apply-link" name="%1$s[apply_link]" value="%2$s" class="large-text" placeholder="%3$s">',
			esc_attr( $name ),
			esc_attr( preg_replace( '/^mailto:/', '', $data['apply_link'] ) ),
			esc_attr( preg_replace( '/^mailto:/', '', (string) $settings['apply_link'] ) )
		);
		echo '<p class="description">' . esc_html__( 'Web address of a form or an e-mail address for the "Apply now" button. Empty uses the one from the settings.', 'rmd-job-postings' ) . '</p>';
		echo '</td></tr>';

		echo '</tbody></table>';
	}

	public static function save( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || ! isset( $_POST[ self::NONCE_FIELD ], $_POST[ self::FIELD ] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_FIELD ] ) ), self::NONCE_ACTION . $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw = wp_unslash( $_POST[ self::FIELD ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Normalized by JobData::parse() in Jobs::save().
		Jobs::save( $post_id, is_array( $raw ) ? $raw : [] );
	}
}
