/**
 * Video tutorial: niente controlli a riposo, play pulito e un video alla volta.
 */
( function () {
	'use strict';

	function fermaGliAltri( corrente ) {
		document.querySelectorAll( '.crescendo-tutorial__video' ).forEach( function ( video ) {
			if ( video === corrente ) {
				return;
			}

			video.pause();
			video.controls = false;

			var media = video.closest( '[data-crescendo-tutorial]' );

			if ( media ) {
				media.classList.remove( 'is-playing' );
			}
		} );
	}

	function avvia( media ) {
		var video = media.querySelector( 'video' );

		if ( ! video || media.classList.contains( 'is-playing' ) ) {
			return;
		}

		fermaGliAltri( video );
		media.classList.add( 'is-playing' );
		video.controls = true;

		var riproduzione = video.play();

		if ( riproduzione && riproduzione.catch ) {
			riproduzione.catch( function () {} );
		}
	}

	function mostraPrimoFrame( video ) {
		if ( video.readyState >= 1 && 0 === video.currentTime ) {
			try {
				video.currentTime = 0.01;
			} catch ( errore ) {}
		}
	}

	document.querySelectorAll( '.crescendo-tutorial__video' ).forEach( function ( video ) {
		// Senza JavaScript i controlli nativi restano: qui li togliamo.
		video.controls = false;

		// Chrome non dipinge il primo fotogramma finché non c'è un seek.
		video.addEventListener( 'loadedmetadata', function () {
			mostraPrimoFrame( video );
		}, { once: true } );

		mostraPrimoFrame( video );

		video.addEventListener( 'ended', function () {
			video.controls = false;

			var media = video.closest( '[data-crescendo-tutorial]' );

			if ( media ) {
				media.classList.remove( 'is-playing' );
			}
		} );
	} );

	document.addEventListener( 'click', function ( event ) {
		var media = event.target.closest( '[data-crescendo-tutorial]' );

		if ( ! media || media.classList.contains( 'is-playing' ) ) {
			return;
		}

		event.preventDefault();
		avvia( media );
	} );
} )();
