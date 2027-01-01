/* global autoflowLiteBlock */
( function ( wp, text ) {
	var el = wp.element.createElement;
	var RangeControl = wp.components.RangeControl;

	wp.blocks.registerBlockType( 'autoflow/voorraad', {
		apiVersion: 3,
		title: text.title,
		description: text.description,
		icon: 'car',
		category: 'widgets',
		edit: function ( props ) {
			function range( key, label, max ) {
				return el( RangeControl, {
					key: key,
					label: label,
					min: 1,
					max: max,
					value: props.attributes[ key ],
					onChange: function ( value ) {
						var change = {};
						change[ key ] = value;
						props.setAttributes( change );
					}
				} );
			}
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el( wp.components.PanelBody, { title: text.settings }, range( 'kolommen', text.columns, 4 ), range( 'per_pagina', text.perPage, 48 ), el( wp.components.ToggleControl, {
						label: text.pages,
						help: text.pagesHelp,
						checked: props.attributes.paginering,
						onChange: function ( value ) {
							props.setAttributes( { paginering: value } );
						}
					} ) )
				),
				el( wp.components.Disabled, null, el( wp.serverSideRender, { block: 'autoflow/voorraad', attributes: props.attributes } ) )
			);
		},
		save: function () {
			return null;
		}
	} );
}( window.wp, autoflowLiteBlock ) );
