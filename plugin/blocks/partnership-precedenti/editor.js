( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/partnership-precedenti', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Elenco', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo', 'crescendo' ),
							value: attributes.titolo || '',
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Frase introduttiva', 'crescendo' ),
							value: attributes.intro || '',
							onChange: function ( value ) { setAttributes( { intro: value } ); },
						} )
					)
				),
				el( serverSideRender, {
					block: 'crescendo/partnership-precedenti',
					attributes: attributes,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
