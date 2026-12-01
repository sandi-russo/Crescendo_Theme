( function () {
	'use strict';

	function legacyCopy( value ) {
		var field = document.createElement( 'textarea' );
		field.value = value;
		field.setAttribute( 'readonly', '' );
		field.style.position = 'absolute';
		field.style.left = '-9999px';
		document.body.appendChild( field );
		field.select();

		var copied = false;

		try {
			copied = document.execCommand( 'copy' );
		} catch ( error ) {
			copied = false;
		}

		document.body.removeChild( field );

		return copied;
	}

	function announce( button, label ) {
		var original = button.getAttribute( 'data-original-label' ) || button.textContent.trim();
		button.setAttribute( 'data-original-label', original );
		button.textContent = label;
		button.classList.add( 'is-copied' );

		window.setTimeout( function () {
			button.textContent = original;
			button.classList.remove( 'is-copied' );
		}, 2000 );
	}

	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest( '[data-crescendo-copy]' );

		if ( ! button ) {
			return;
		}

		var value = button.getAttribute( 'data-crescendo-copy' ) || '';
		var label = button.getAttribute( 'data-copied-label' ) || 'Copiato!';

		if ( ! value ) {
			return;
		}

		var done = function () {
			announce( button, label );
		};

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( value ).then( done, function () {
				if ( legacyCopy( value ) ) {
					done();
				}
			} );
			return;
		}

		if ( legacyCopy( value ) ) {
			done();
		}
	} );
} )();
