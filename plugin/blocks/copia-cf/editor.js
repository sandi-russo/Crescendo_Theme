( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/copia-cf', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

			return el(
				'div',
				blockProps,
				el(
					Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Codice fiscale', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Etichetta', 'crescendo' ),
							help: __( 'La scritta sopra il codice fiscale.', 'crescendo' ),
							value: attributes.label,
							onChange: function ( value ) { setAttributes( { label: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Testo del pulsante', 'crescendo' ),
							help: __( 'Il testo del pulsante che copia il codice.', 'crescendo' ),
							value: attributes.button,
							onChange: function ( value ) { setAttributes( { button: value } ); },
						} )
					)
				),
				el( ServerSideRender, {
					block: 'crescendo/copia-cf',
					attributes: attributes,
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
