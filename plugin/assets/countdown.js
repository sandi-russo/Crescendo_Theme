( function () {
	'use strict';

	function pad( value ) {
		return String( value ).padStart( 2, '0' );
	}

	document.querySelectorAll( '[data-crescendo-countdown]' ).forEach( function ( root ) {
		var target = new Date( root.getAttribute( 'data-target' ) ).getTime();

		if ( isNaN( target ) ) {
			return;
		}

		var done = root.parentNode ? root.parentNode.querySelector( '.crescendo-countdown__done' ) : null;
		var out = {
			days: root.querySelector( '[data-unit="days"]' ),
			hours: root.querySelector( '[data-unit="hours"]' ),
			minutes: root.querySelector( '[data-unit="minutes"]' ),
			seconds: root.querySelector( '[data-unit="seconds"]' )
		};
		var timer = null;

		function tick() {
			var diff = target - Date.now();

			if ( diff <= 0 ) {
				root.hidden = true;
				if ( done ) {
					done.hidden = false;
				}
				window.clearInterval( timer );
				return;
			}

			if ( out.days ) { out.days.textContent = String( Math.floor( diff / 86400000 ) ); }
			if ( out.hours ) { out.hours.textContent = pad( Math.floor( ( diff % 86400000 ) / 3600000 ) ); }
			if ( out.minutes ) { out.minutes.textContent = pad( Math.floor( ( diff % 3600000 ) / 60000 ) ); }
			if ( out.seconds ) { out.seconds.textContent = pad( Math.floor( ( diff % 60000 ) / 1000 ) ); }
		}

		timer = window.setInterval( tick, 1000 );
		tick();
	} );
} )();
