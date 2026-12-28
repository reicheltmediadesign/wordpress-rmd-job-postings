/**
 * Editor for "Open jobs": a labelled frame around freely chosen blocks. The site
 * prints the inner blocks without the frame, and only while the condition holds.
 */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const { InnerBlocks, useBlockProps } = wp.blockEditor;
	const { __ } = wp.i18n;

	wp.blocks.registerBlockType( 'rmd/jobs-open', {
		edit() {
			return el(
				'div',
				useBlockProps( { className: 'rmd-jp-when rmd-jp-when--open' } ),
				el( 'div', { className: 'rmd-jp-when__label' }, __( 'Shown while at least one job is open', 'rmd-job-postings' ) ),
				el( InnerBlocks, { template: [ [ 'rmd/job-list', {} ] ], templateLock: false } )
			);
		},

		save() {
			return el( InnerBlocks.Content );
		},
	} );
} )( window.wp );
