( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/famiglia', {
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-famiglia-descrizione' } );
			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			return el(
				'div',
				blockProps,
				el( serverSideRender, {
					block: 'crescendo/famiglia',
					attributes: props.attributes,
					urlQueryArgs: postId ? { post_id: postId } : {},
					EmptyResponsePlaceholder: function () {
						return el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'Il contenuto fisso compare qui quando la famiglia ha un contenuto a blocchi.', 'crescendo' )
						);
					},
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
