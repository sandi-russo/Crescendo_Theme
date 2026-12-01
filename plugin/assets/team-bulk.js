/**
 * Modulo "Aggiungi al team": righe illimitate senza ricaricare la pagina.
 */
( function () {
	'use strict';

	var tabella = document.getElementById( 'crescendo-team-bulk' );
	var aggiungi = document.getElementById( 'crescendo-team-bulk-add-row' );

	if ( ! tabella || ! aggiungi ) {
		return;
	}

	aggiungi.addEventListener( 'click', function () {
		var corpo = tabella.querySelector( 'tbody' );
		var righe = corpo.querySelectorAll( 'tr' );
		var indice = righe.length;
		var nuova = righe[ righe.length - 1 ].cloneNode( true );

		nuova.querySelectorAll( 'input' ).forEach( function ( campo ) {
			campo.value = campo.type === 'number' ? '0' : '';
			campo.name = campo.name.replace( /membri\[\d+\]/, 'membri[' + indice + ']' );
		} );

		corpo.appendChild( nuova );

		var primo = nuova.querySelector( 'input' );
		if ( primo ) {
			primo.focus();
		}
	} );
} )();
