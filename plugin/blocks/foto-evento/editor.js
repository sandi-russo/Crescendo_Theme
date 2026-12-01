( function ( blocks, blockEditor, components, element, i18n, data, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/foto-evento', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-foto-editor' } );
			var editor = data.select( 'core/editor' );
			var postId = editor ? parseInt( editor.getCurrentPostId() || 0, 10 ) : 0;

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Foto evento', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo (facoltativo)', 'crescendo' ),
							help: __( 'Vuoto: nessun titolo sopra la fila di foto.', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'Le foto arrivano dalla galleria dell’evento e dalla famiglia. Tre card per riga, 4:3.', 'crescendo' )
						),
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'La copertina dell’header non si ripete qui: compaiono solo le altre foto.', 'crescendo' )
						)
					)
				),
				el(
					'div',
					blockProps,
					el( serverSideRender, {
						block: 'crescendo/foto-evento',
						attributes: attributes,
						urlQueryArgs: postId ? { post_id: postId } : {},
						EmptyResponsePlaceholder: function () {
							return el(
								'p',
								{ className: 'components-base-control__help' },
								__( 'Nessuna foto aggiuntiva: la copertina è già nell’header. Aggiungi altre foto all’evento per vederle qui.', 'crescendo' )
							);
						},
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data, window.wp.serverSideRender );
