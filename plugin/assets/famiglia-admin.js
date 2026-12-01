( function ( $ ) {
	'use strict';

	$( function () {
		$( '.crescendo-media-field' ).each( function () {
			var field = $( this );
			var input = field.find( 'input[type="hidden"]' );
			var multiple = '1' === String( field.data( 'multiple' ) );
			var frame = null;

			field.on( 'click', '.crescendo-media-select', function ( event ) {
				event.preventDefault();

				if ( ! frame ) {
					frame = wp.media( {
						title: multiple ? 'Scegli le foto' : 'Scegli immagine',
						multiple: multiple ? 'add' : false,
						library: { type: 'image' },
						button: { text: 'Usa' }
					} );

					frame.on( 'select', function () {
						var selection = frame.state().get( 'selection' ).toJSON();
						var ids = selection.map( function ( item ) { return item.id; } );
						var preview = field.find( '.crescendo-media-preview' ).empty();

						input.val( ids.join( ',' ) );

						selection.forEach( function ( item ) {
							var url = item.sizes && item.sizes.thumbnail ? item.sizes.thumbnail.url : item.url;

							preview.append(
								$( '<img>' ).attr( 'src', url ).css( {
									width: '64px',
									height: '64px',
									objectFit: 'contain',
									background: '#fff',
									border: '1px solid #dcdcde',
									padding: '4px'
								} )
							);
						} );
					} );
				}

				frame.open();
			} );

			field.on( 'click', '.crescendo-media-remove', function ( event ) {
				event.preventDefault();
				input.val( '' );
				field.find( '.crescendo-media-preview' ).empty();
			} );
		} );
	} );
} )( window.jQuery );

/*
 * Descrizione per le card: tieni allineata la textarea al contenuto
 * dell'editor, così il salvataggio porta sempre il testo aggiornato.
 */
( function () {
	'use strict';

	var ID = 'crescendo_famiglia_descrizione_card';

	function sincronizza( editor ) {
		var campo = document.getElementById( ID );

		if ( editor && campo ) {
			campo.value = editor.getContent();
		}
	}

	function collega( editor ) {
		if ( ! editor || ID !== editor.id || editor._crescendoSync ) {
			return;
		}

		editor._crescendoSync = true;

		editor.on( 'change keyup undo redo SetContent', function () {
			sincronizza( editor );
		} );
	}

	if ( window.tinymce ) {
		window.tinymce.on( 'AddEditor', function ( event ) {
			collega( event.editor );
		} );

		collega( window.tinymce.get( ID ) );
	}

	document.addEventListener( 'submit', function () {
		sincronizza( window.tinymce ? window.tinymce.get( ID ) : null );
	}, true );
} )();
