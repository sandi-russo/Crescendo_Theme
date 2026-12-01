( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/donazione', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-donazione-editor' } );

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Donazione', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Importi predefiniti', 'crescendo' ),
							help: __( 'Separati da virgola, per esempio 5,10,20,50.', 'crescendo' ),
							value: attributes.importi,
							onChange: function ( value ) { setAttributes( { importi: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Importo selezionato', 'crescendo' ),
							help: __( 'Deve essere uno degli importi predefiniti.', 'crescendo' ),
							value: attributes.importoDefault,
							onChange: function ( value ) { setAttributes( { importoDefault: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Permetti un importo libero', 'crescendo' ),
							help: __( 'Lascia scrivere un importo diverso da quelli proposti.', 'crescendo' ),
							checked: !! attributes.importoLibero,
							onChange: function ( value ) { setAttributes( { importoLibero: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Nota sotto il pulsante', 'crescendo' ),
							help: __( 'Una riga di spiegazione sotto il pulsante.', 'crescendo' ),
							value: attributes.nota,
							onChange: function ( value ) { setAttributes( { nota: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'crescendo/donazione',
						attributes: attributes,
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
