( function ( blocks, blockEditor, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/dettagli-evento', {
		edit: function () {
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-dettagli' } );

			return el(
				'div',
				blockProps,
				el(
					'p',
					{ style: { margin: 0 } },
					__( 'Qui compariranno data, ora, luogo, ingresso e pulsante di iscrizione dell\'evento.', 'crescendo' )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.element, window.wp.i18n );
