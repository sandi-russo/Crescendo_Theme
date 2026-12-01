( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		var riga = event.target.closest( '[data-crescendo-impatto]' );

		if ( ! riga ) {
			return;
		}

		var valore = riga.getAttribute( 'data-crescendo-impatto' ) || '';
		var form   = document.querySelector( '.crescendo-donazione__form' );

		if ( ! form || ! valore ) {
			return;
		}

		var input = form.querySelector( 'input[name="importo"][value="' + valore.replace( /[^0-9]/g, '' ) + '"]' );

		if ( input ) {
			input.checked = true;
			input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		}
	} );
} )();
