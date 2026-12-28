/**
 * Editor for "Job list": shows the list as the site renders it (render.php)
 * and the display options in the sidebar.
 */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const { Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, ToggleControl } = wp.components;
	const ServerSideRender = wp.serverSideRender;
	const { __ } = wp.i18n;

	const Empty = function () {
		return el(
			'p',
			{ className: 'rmd-jp-editor-note' },
			__( 'No job is open at the moment. On the site this block shows nothing then.', 'rmd-job-postings' )
		);
	};

	wp.blocks.registerBlockType( 'rmd/job-list', {
		edit( props ) {
			const { attributes, setAttributes } = props;

			return el(
				Fragment,
				{},
				el(
					InspectorControls,
					{},
					el(
						PanelBody,
						{ title: __( 'Display', 'rmd-job-postings' ) },
						el( SelectControl, {
							label: __( 'Heading level of the job titles', 'rmd-job-postings' ),
							value: String( attributes.headingLevel ),
							options: [ 2, 3, 4 ].map( ( level ) => ( { label: 'H' + level, value: String( level ) } ) ),
							onChange: ( value ) => setAttributes( { headingLevel: parseInt( value, 10 ) } ),
							__nextHasNoMarginBottom: true,
							__next40pxDefaultSize: true,
						} ),
						el( ToggleControl, {
							label: __( 'Show employment and location', 'rmd-job-postings' ),
							checked: attributes.showMeta,
							onChange: ( showMeta ) => setAttributes( { showMeta } ),
							__nextHasNoMarginBottom: true,
						} ),
						el( ToggleControl, {
							label: __( 'Show excerpt', 'rmd-job-postings' ),
							checked: attributes.showExcerpt,
							onChange: ( showExcerpt ) => setAttributes( { showExcerpt } ),
							__nextHasNoMarginBottom: true,
						} )
					)
				),
				el(
					'div',
					useBlockProps(),
					el( ServerSideRender, {
						block: 'rmd/job-list',
						attributes,
						skipBlockSupportAttributes: true,
						EmptyResponsePlaceholder: Empty,
					} )
				)
			);
		},

		save() {
			return null;
		},
	} );
} )( window.wp );
