( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/citazione', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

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
						{ title: __( 'Citazione', 'crescendo' ), initialOpen: true },
						el( components.TextareaControl, {
							label: __( 'Testo della citazione', 'crescendo' ),
							help: __( 'Lascia una riga vuota tra due periodi per separarli in paragrafi.', 'crescendo' ),
							rows: 5,
							value: attributes.testo,
							onChange: function ( value ) { setAttributes( { testo: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Autore', 'crescendo' ),
							help: __( 'Compare in piccolo sotto la frase. Vuoto = nessuna firma.', 'crescendo' ),
							value: attributes.autore,
							onChange: function ( value ) { setAttributes( { autore: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Stile', 'crescendo' ), initialOpen: false },
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							help: __( 'Il fondo della fascia dietro la citazione.', 'crescendo' ),
							value: attributes.sfondo,
							options: [
								{ label: 'Off-white', value: 'off-white' },
								{ label: 'Pesca', value: 'soft-peach' },
								{ label: 'Nero inchiostro', value: 'ink-black' },
							],
							onChange: function ( value ) { setAttributes( { sfondo: value } ); },
						} )
					)
				),
				el( serverSideRender, {
					block: 'crescendo/citazione',
					attributes: attributes,
					urlQueryArgs: postId ? { post_id: postId } : {},
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
