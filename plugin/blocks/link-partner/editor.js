( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/link-partner', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-partner-link alignfull' } );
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
						{ title: __( 'Link partnership', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Testo del pulsante', 'crescendo' ),
							help: __( 'Il link arriva dal pannello Dettagli partnership.', 'crescendo' ),
							value: attributes.testo,
							onChange: function ( value ) { setAttributes( { testo: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( serverSideRender, {
						block: 'crescendo/link-partner',
						attributes: attributes,
						urlQueryArgs: postId ? { post_id: postId } : {},
						EmptyResponsePlaceholder: function () {
							return el(
								'p',
								{ className: 'crescendo-partner-link__empty' },
								__( 'Aggiungi il link al sito dal pannello Dettagli partnership.', 'crescendo' )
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
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
