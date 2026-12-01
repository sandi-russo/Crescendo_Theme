( function () {
	'use strict';

	function ridotto() {
		return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ||
			'ridotto' === document.documentElement.getAttribute( 'data-crescendo-movimento' );
	}

	document.querySelectorAll( '[data-crescendo-carosello]' ).forEach( function ( wrap ) {
		var track = wrap.querySelector( '[data-crescendo-track], .crescendo-indice__track' );
		var prev  = wrap.querySelector( '[data-dir="-1"]' );
		var next  = wrap.querySelector( '[data-dir="1"]' );

		if ( ! track || ! prev || ! next ) {
			return;
		}

		function step() {
			var card = track.querySelector( '[data-crescendo-slide]' ) || track.querySelector( '.crescendo-card' ) || track.firstElementChild;
			if ( ! card ) {
				return track.clientWidth;
			}
			var gap = parseFloat( window.getComputedStyle( track ).columnGap ) || 0;
			return card.getBoundingClientRect().width + gap;
		}

		function atStart() {
			return track.scrollLeft <= 40;
		}

		function atEnd() {
			return track.scrollLeft + track.clientWidth >= track.scrollWidth - 40;
		}

		function go( left ) {
			track.scrollTo( { left: left, behavior: ridotto() ? 'auto' : 'smooth' } );
		}

		var nav    = wrap.querySelector( '.crescendo-foto__nav, .crescendo-indice__nav, .crescendo-principali__nav' );
		var limiti = wrap.hasAttribute( 'data-crescendo-limiti' );

		function aggiorna() {
			var scorre = track.scrollWidth > track.clientWidth + 4;

			if ( nav ) {
				nav.hidden = !scorre;
			}

			if ( ! limiti ) {
				return;
			}

			prev.disabled = atStart();
			next.disabled = atEnd();
		}

		track.addEventListener( 'scroll', aggiorna, { passive: true } );
		window.addEventListener( 'resize', aggiorna );
		aggiorna();

		next.addEventListener( 'click', function () {
			if ( atEnd() ) {
				go( 0 );
			} else {
				track.scrollBy( { left: step(), behavior: ridotto() ? 'auto' : 'smooth' } );
			}
		} );

		prev.addEventListener( 'click', function () {
			if ( atStart() ) {
				go( track.scrollWidth );
			} else {
				track.scrollBy( { left: -step(), behavior: ridotto() ? 'auto' : 'smooth' } );
			}
		} );
	} );
} )();
