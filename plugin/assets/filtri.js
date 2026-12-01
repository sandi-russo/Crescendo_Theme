( function () {
	'use strict';

	function init( container ) {
		var section = container.closest( '.crescendo-indice' );

		if ( ! section ) {
			return;
		}

		var buttons = Array.prototype.slice.call( container.querySelectorAll( '[data-filtro]' ) );
		var cards = Array.prototype.slice.call( section.querySelectorAll( '.crescendo-card' ) );
		var status = container.querySelector( '[data-crescendo-filtri-stato]' );

		if ( ! buttons.length || ! cards.length ) {
			return;
		}

		function apply( slug ) {
			var visibili = 0;

			cards.forEach( function ( card ) {
				var aree = ( card.getAttribute( 'data-crescendo-aree' ) || '' ).split( ' ' ).filter( Boolean );
				var mostra = 'tutti' === slug || aree.indexOf( slug ) !== -1;

				card.hidden = ! mostra;

				if ( mostra ) {
					visibili++;
				}
			} );

			buttons.forEach( function ( button ) {
				var attivo = button.getAttribute( 'data-filtro' ) === slug;

				button.classList.toggle( 'is-active', attivo );
				button.setAttribute( 'aria-pressed', attivo ? 'true' : 'false' );
			} );

			if ( status ) {
				status.textContent = visibili + ( 1 === visibili ? ' evento' : ' eventi' );
			}
		}

		container.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '[data-filtro]' );

			if ( ! button ) {
				return;
			}

			apply( button.getAttribute( 'data-filtro' ) );
		} );

		container.hidden = false;
		apply( 'tutti' );
	}

	function initAll() {
		Array.prototype.forEach.call( document.querySelectorAll( '[data-crescendo-filtri]' ), init );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}
} )();
