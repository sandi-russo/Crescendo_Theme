( function ( blocks, blockEditor, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/footer', {
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-footer-editor' } );

			return el(
				'div',
				blockProps,
				el( 'p', { className: 'components-base-control__help' }, __( 'Il piè di pagina usa i dati di Crescendo → Dati associazione e il menu principale.', 'crescendo' ) ),
				el( ServerSideRender, { block: 'crescendo/footer' } )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.element, window.wp.i18n );
