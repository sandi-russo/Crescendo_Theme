( function ( blocks, blockEditor, components, element, i18n, data, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/sidebar-evento', {
		edit: function () {
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-sidebar-evento-editor' } );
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
						{ title: __( 'Sidebar evento', 'crescendo' ), initialOpen: true },
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'Info pratiche, countdown, iscrizione e risorse. I contenuti arrivano dal pannello Dettagli evento.', 'crescendo' )
						)
					)
				),
				el(
					'div',
					blockProps,
					el( serverSideRender, {
						block: 'crescendo/sidebar-evento',
						urlQueryArgs: postId ? { post_id: postId } : {},
						EmptyResponsePlaceholder: function () {
							return el(
								'p',
								{ className: 'components-base-control__help' },
								__( 'La sidebar compare nella pagina dell’evento.', 'crescendo' )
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
