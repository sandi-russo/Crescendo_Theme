( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/calendario', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-calendario-editor' } );

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Calendario eventi', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Breve descrizione', 'crescendo' ),
							help: __( 'Facoltativa.', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( 'p', { className: 'components-base-control__help' }, __( 'Su mobile la griglia diventa un elenco del mese.', 'crescendo' ) )
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'crescendo/calendario',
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
