<?php
/**
 * Columns of the job list in the backend: whether a job is open and until when.
 *
 * @package RMD\JobPostings
 */

namespace RMD\JobPostings\Admin;

use RMD\JobPostings\Jobs;
use RMD\JobPostings\Labels;
use RMD\JobPostings\PostType;

defined( 'ABSPATH' ) || exit;

final class Columns {

	public static function init(): void {
		add_filter( 'manage_' . PostType::JOB . '_posts_columns', [ self::class, 'columns' ] );
		add_action( 'manage_' . PostType::JOB . '_posts_custom_column', [ self::class, 'render' ], 10, 2 );
	}

	/**
	 * @param array<string,string> $columns
	 * @return array<string,string>
	 */
	public static function columns( array $columns ): array {
		$added = [
			'rmd_jp_state'      => __( 'State', 'rmd-job-postings' ),
			'rmd_jp_valid'      => __( 'Valid through', 'rmd-job-postings' ),
			'rmd_jp_employment' => __( 'Employment', 'rmd-job-postings' ),
		];

		// After the title, before the date.
		$position = array_search( 'title', array_keys( $columns ), true );
		if ( false === $position ) {
			return $columns + $added;
		}
		return array_slice( $columns, 0, $position + 1, true ) + $added + array_slice( $columns, $position + 1, null, true );
	}

	public static function render( string $column, int $post_id ): void {
		$data = Jobs::data( $post_id );

		if ( 'rmd_jp_state' === $column ) {
			if ( Jobs::is_open( $post_id ) ) {
				echo '<strong style="color:#007017">' . esc_html__( 'Open', 'rmd-job-postings' ) . '</strong>';
			} elseif ( 'publish' === get_post_status( $post_id ) ) {
				echo '<strong style="color:#b32d2e">' . esc_html__( 'Expired', 'rmd-job-postings' ) . '</strong>';
			} else {
				echo esc_html__( 'Closed', 'rmd-job-postings' );
			}
			return;
		}

		if ( 'rmd_jp_valid' === $column ) {
			if ( '' === $data['valid_through'] ) {
				echo esc_html__( 'No end date', 'rmd-job-postings' );
				return;
			}
			$shown = Jobs::valid_through( $post_id );
			echo esc_html( (string) wp_date( (string) get_option( 'date_format' ), (int) strtotime( $shown . ' 12:00:00' ) ) );
			if ( $data['auto_extend'] ) {
				echo '<br><span class="description">' . esc_html__( 'extends automatically', 'rmd-job-postings' ) . '</span>';
			}
			return;
		}

		if ( 'rmd_jp_employment' === $column ) {
			echo esc_html( Labels::employment( $data['employment_types'] ) );
		}
	}
}
