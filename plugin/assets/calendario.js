( function () {
	'use strict';

	function init( calendario ) {
		var box  = calendario.querySelector( '[data-crescendo-calendario-focus]' );
		var chips = Array.prototype.slice.call( calendario.querySelectorAll( '.crescendo-calendario__chip' ) );

		if ( ! box || ! chips.length ) {
			return;
		}

		function mostra( chip ) {
			var titolo = chip.getAttribute( 'data-crescendo-titolo' ) || '';
			var data   = chip.getAttribute( 'data-crescendo-data' ) || '';
			var url    = chip.getAttribute( 'href' ) || '';

			box.textContent = '';

			var testo = document.createElement( 'span' );
			testo.className = 'crescendo-calendario__focus-text';

			if ( data ) {
				var giorno = document.createElement( 'span' );
				giorno.className = 'crescendo-calendario__focus-day';
				giorno.textContent = data;
				testo.appendChild( giorno );
			}

			var nome = document.createElement( 'strong' );
			nome.textContent = titolo;
			testo.appendChild( nome );
			box.appendChild( testo );

			if ( url ) {
				var link = document.createElement( 'a' );
				link.href = url;
				link.textContent = 'Apri la scheda';
				link.className = 'crescendo-calendario__focus-link';
				box.appendChild( link );
			}

			box.hidden = false;
		}

		chips.forEach( function ( chip ) {
			chip.addEventListener( 'mouseenter', function () { mostra( chip ); } );
			chip.addEventListener( 'focus', function () { mostra( chip ); } );
		} );
	}

	function initAll() {
		Array.prototype.forEach.call( document.querySelectorAll( '.crescendo-calendario' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}
} )();
