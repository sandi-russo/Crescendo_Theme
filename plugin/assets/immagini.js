( function () {
	'use strict';

	function blocca( img ) {
		img.setAttribute( 'draggable', 'false' );
	}

	document.querySelectorAll( 'img' ).forEach( blocca );

	document.addEventListener( 'dragstart', function ( evento ) {
		if ( evento.target && 'IMG' === evento.target.tagName ) {
			evento.preventDefault();
		}
	} );

	// Le immagini caricate dopo (caroselli, filtri) restano non trascinabili.
	var osservatore = new MutationObserver( function ( mutazioni ) {
		mutazioni.forEach( function ( mutazione ) {
			mutazione.addedNodes.forEach( function ( nodo ) {
				if ( nodo.nodeType !== 1 ) {
					return;
				}

				if ( 'IMG' === nodo.tagName ) {
					blocca( nodo );
				}

				nodo.querySelectorAll && nodo.querySelectorAll( 'img' ).forEach( blocca );
			} );
		} );
	} );

	osservatore.observe( document.body, { childList: true, subtree: true } );
} )();
