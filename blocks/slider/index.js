/**
 * Amr Slider — block editor registration (no build step, uses wp globals).
 */
( function ( blocks, element, components, blockEditor, serverSideRender, data, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;
	var InspectorControls = blockEditor.InspectorControls;
	var PanelBody = components.PanelBody;
	var SelectControl = components.SelectControl;
	var ToggleControl = components.ToggleControl;
	var TextControl = components.TextControl;
	var Placeholder = components.Placeholder;
	var Notice = components.Notice;

	/**
	 * Fetch slider groups for the select control.
	 */
	function useSliders() {
		return data.useSelect( function ( select ) {
			var query = { per_page: -1, hide_empty: false, orderby: 'name', order: 'asc' };
			return {
				terms: select( 'core' ).getEntityRecords( 'taxonomy', 'amr_slider', query ),
				hasResolved: select( 'core' ).hasFinishedResolution( 'getEntityRecords', [ 'taxonomy', 'amr_slider', query ] ),
			};
		}, [] );
	}

	blocks.registerBlockType( 'amr/slider', {
		attributes: {
			sliderId: { type: 'number', default: 0 },
			arrows: { type: 'boolean', default: true },
			dots: { type: 'boolean', default: true },
			autoplay: { type: 'boolean', default: false },
			pause: { type: 'boolean', default: true },
			interval: { type: 'number', default: 5000 },
			loop: { type: 'boolean', default: true },
		},

		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var sliders = useSliders();
			var blockProps = useBlockProps( { className: 'amr-slider-editor' } );

			var options = [ { label: __( 'All slides', 'amr-slider' ), value: 0 } ];
			if ( sliders.terms ) {
				sliders.terms.forEach( function ( term ) {
					options.push( { label: term.name, value: term.id } );
				} );
			}

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __( 'Slider', 'amr-slider' ), initialOpen: true },
					el( SelectControl, {
						label: __( 'Slider group', 'amr-slider' ),
						value: attributes.sliderId,
						options: options,
						onChange: function ( value ) {
							setAttributes( { sliderId: parseInt( value, 10 ) || 0 } );
						},
					} ),
					! sliders.hasResolved && el( Notice, { status: 'info', isDismissible: false }, __( 'Loading sliders…', 'amr-slider' ) ),
					sliders.hasResolved && sliders.terms && 0 === sliders.terms.length && el(
						Notice,
						{ status: 'warning', isDismissible: false },
						__( 'No slider groups yet. Create one under Slider → Sliders, then add slides.', 'amr-slider' )
					)
				),
				el(
					PanelBody,
					{ title: __( 'Behaviour', 'amr-slider' ), initialOpen: false },
					el( ToggleControl, {
						label: __( 'Show arrows', 'amr-slider' ),
						checked: !! attributes.arrows,
						onChange: function ( value ) {
							setAttributes( { arrows: value } );
						},
					} ),
					el( ToggleControl, {
						label: __( 'Show dots', 'amr-slider' ),
						checked: !! attributes.dots,
						onChange: function ( value ) {
							setAttributes( { dots: value } );
						},
					} ),
					el( ToggleControl, {
						label: __( 'Loop', 'amr-slider' ),
						checked: !! attributes.loop,
						onChange: function ( value ) {
							setAttributes( { loop: value } );
						},
					} ),
					el( ToggleControl, {
						label: __( 'Autoplay', 'amr-slider' ),
						checked: !! attributes.autoplay,
						onChange: function ( value ) {
							setAttributes( { autoplay: value } );
						},
					} ),
					el( ToggleControl, {
						label: __( 'Show play/pause button', 'amr-slider' ),
						checked: !! attributes.pause,
						help: __( 'Lets visitors start or stop the slideshow. Hidden when there is only one slide.', 'amr-slider' ),
						onChange: function ( value ) {
							setAttributes( { pause: value } );
						},
					} ),
					attributes.autoplay && el( TextControl, {
						label: __( 'Autoplay interval (ms)', 'amr-slider' ),
						type: 'number',
						value: attributes.interval,
						onChange: function ( value ) {
							setAttributes( { interval: parseInt( value, 10 ) || 5000 } );
						},
					} )
				)
			);

			var canvas = attributes.sliderId
				? el( serverSideRender, { block: 'amr/slider', attributes: attributes } )
				: el(
					Placeholder,
					{
						icon: 'images-alt2',
						label: __( 'Image Slider', 'amr-slider' ),
						instructions: __( 'Choose a slider group in the block sidebar, or show all slides.', 'amr-slider' ),
					}
				);

			return el( 'div', blockProps, inspector, canvas );
		},

		save: function () {
			return null; // Dynamic block: rendered by PHP.
		},
	} );
} )(
	window.wp.blocks,
	window.wp.element,
	window.wp.components,
	window.wp.blockEditor,
	window.wp.serverSideRender,
	window.wp.data,
	window.wp.i18n
);
