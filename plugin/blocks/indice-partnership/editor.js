( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/indice-partnership', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-indice alignfull' } );
			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Partnership', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Introduzione', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Formato', 'crescendo' ),
							value: attributes.formato,
							options: [
								{ label: __( 'Griglia', 'crescendo' ), value: 'griglia' },
								{ label: __( 'Carosello', 'crescendo' ), value: 'carosello' },
							],
							onChange: function ( value ) { setAttributes( { formato: value } ); },
						} ),
						el( components.RangeControl, {
							label: __( 'Card per riga', 'crescendo' ),
							value: attributes.cards,
							min: 1,
							max: 4,
							onChange: function ( value ) { setAttributes( { cards: value } ); },
						} ),
						el( components.RangeControl, {
							label: __( 'Numero massimo', 'crescendo' ),
							value: attributes.perPage,
							min: 1,
							max: 24,
							onChange: function ( value ) { setAttributes( { perPage: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( serverSideRender, {
						block: 'crescendo/indice-partnership',
						attributes: attributes,
						urlQueryArgs: postId ? { post_id: postId } : {},
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
