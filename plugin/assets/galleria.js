( function () {
	'use strict';

	function init( root ) {
		var slides = Array.prototype.slice.call( root.querySelectorAll( '.crescendo-galleria__slide' ) );

		if ( slides.length < 2 ) {
			return;
		}

		var dots = Array.prototype.slice.call( root.querySelectorAll( '.crescendo-galleria__dot' ) );
		var arrows = Array.prototype.slice.call( root.querySelectorAll( '.crescendo-galleria__arrow' ) );
		var interval = parseInt( root.getAttribute( 'data-interval' ), 10 ) || 5000;
		var autoplay = root.getAttribute( 'data-autoplay' ) === '1';
		function ridotto() {
			return window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ||
				'ridotto' === document.documentElement.getAttribute( 'data-crescendo-movimento' );
		}

		var index = 0;
		var timer = null;

		root.classList.add( 'is-ready' );

		function show( next ) {
			index = ( next + slides.length ) % slides.length;

			slides.forEach( function ( slide, position ) {
				slide.classList.toggle( 'is-active', position === index );
			} );

			dots.forEach( function ( dot, position ) {
				dot.classList.toggle( 'is-active', position === index );

				if ( position === index ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else {
					dot.removeAttribute( 'aria-current' );
				}
			} );
		}

		function next() {
			show( index + 1 );
		}

		function prev() {
			show( index - 1 );
		}

		function start() {
			if ( ! autoplay || ridotto() || timer ) {
				return;
			}

			timer = window.setInterval( next, interval );
		}

		function stop() {
			if ( timer ) {
				window.clearInterval( timer );
				timer = null;
			}
		}

		arrows.forEach( function ( arrow ) {
			arrow.addEventListener( 'click', function () {
				stop();

				if ( '1' === arrow.getAttribute( 'data-dir' ) ) {
					next();
				} else {
					prev();
				}

				start();
			} );
		} );

		dots.forEach( function ( dot, position ) {
			dot.addEventListener( 'click', function () {
				stop();
				show( position );
				start();
			} );
		} );

		root.addEventListener( 'mouseenter', stop );
		root.addEventListener( 'mouseleave', start );
		root.addEventListener( 'focusin', stop );
		root.addEventListener( 'focusout', function ( event ) {
			if ( ! root.contains( event.relatedTarget ) ) {
				start();
			}
		} );

		document.addEventListener( 'visibilitychange', function () {
			if ( document.hidden ) {
				stop();
			} else {
				start();
			}
		} );

		document.addEventListener( 'crescendo:accessibilita', function ( evento ) {
			if ( evento.detail && evento.detail.movimento ) {
				stop();
			} else {
				start();
			}
		} );

		start();
	}

	document.querySelectorAll( '[data-crescendo-galleria]' ).forEach( init );
} )();
