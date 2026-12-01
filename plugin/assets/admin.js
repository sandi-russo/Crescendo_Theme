/**
 * Selettore immagini per la schermata Crescendo. Caricato solo in bacheca.
 */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '.crescendo-media-pick' ).on( 'click', function ( event ) {
			event.preventDefault();

			var $button = $( this );
			var target  = $button.data( 'target' );
			var frame   = wp.media( {
				title: $button.data( 'title' ),
				multiple: false,
				library: { type: 'image' },
			} );

			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				var preview    = attachment.sizes && attachment.sizes.medium ? attachment.sizes.medium.url : attachment.url;

				$( '#' + target ).val( attachment.id );
				$( '#preview-' + target ).attr( 'src', preview ).show();
			} );

			frame.open();
		} );

		$( '.crescendo-media-clear' ).on( 'click', function ( event ) {
			event.preventDefault();

			var target = $( this ).data( 'target' );

			$( '#' + target ).val( '' );
			$( '#preview-' + target ).attr( 'src', '' ).hide();
		} );
	} );
} )( jQuery );
