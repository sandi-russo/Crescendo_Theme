( function () {
	'use strict';

	var container = document.getElementById( 'crescendo-campi' );
	var template = document.getElementById( 'crescendo-campo-template' );
	var addButton = document.querySelector( '.crescendo-campi-add' );

	if ( ! container || ! template ) {
		return;
	}

	var nextIndex = parseInt( container.getAttribute( 'data-next-index' ) || '0', 10 );

	if ( isNaN( nextIndex ) ) {
		nextIndex = 0;
	}

	function randomKey() {
		var out = '';
		var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';

		for ( var i = 0; i < 10; i++ ) {
			out += chars.charAt( Math.floor( Math.random() * chars.length ) );
		}

		return 'campo_' + out;
	}

	function refreshRow( row ) {
		var type = row.querySelector( 'select[name$="[type]"]' );
		var options = row.querySelector( '.crescendo-campo__field--options' );
		var placeholder = row.querySelector( '.crescendo-campo__field--placeholder' );
		var key = row.querySelector( 'input[name$="[key]"]' );

		if ( key && ! key.value ) {
			key.value = randomKey();
		}

		if ( type && options ) {
			options.hidden = [ 'select', 'radio' ].indexOf( type.value ) === -1;
		}

		if ( type && placeholder ) {
			placeholder.hidden = [ 'text', 'email', 'tel', 'number', 'date', 'textarea' ].indexOf( type.value ) === -1;
		}

		if ( type && [ 'select', 'radio' ].indexOf( type.value ) !== -1 ) {
			var details = row.querySelector( '.crescendo-campo__more' );

			if ( details ) {
				details.open = true;
			}
		}
	}

	function renumber() {
		var rows = container.querySelectorAll( '[data-crescendo-campo]' );

		Array.prototype.forEach.call( rows, function ( row, index ) {
			var num = row.querySelector( '.crescendo-campo__num' );

			if ( num ) {
				num.textContent = String( index + 1 );
			}
		} );
	}

	function addRow() {
		var html = template.innerHTML.replace( /crescendo_campi\[0\]/g, 'crescendo_campi[' + nextIndex + ']' );
		var wrap = document.createElement( 'div' );
		wrap.innerHTML = html.trim();

		var row = wrap.firstElementChild;

		if ( ! row ) {
			return;
		}

		nextIndex++;
		container.appendChild( row );
		refreshRow( row );
		renumber();

		var label = row.querySelector( 'input[name$="[label]"]' );

		if ( label ) {
			label.focus();
		}
	}

	container.addEventListener( 'click', function ( event ) {
		var target = event.target;
		var row = target.closest( '[data-crescendo-campo]' );

		if ( ! row ) {
			return;
		}

		if ( target.classList.contains( 'crescendo-campo-remove' ) ) {
			event.preventDefault();
			row.parentNode.removeChild( row );
			renumber();
			return;
		}

		if ( target.classList.contains( 'crescendo-campo-up' ) ) {
			event.preventDefault();

			if ( row.previousElementSibling ) {
				row.parentNode.insertBefore( row, row.previousElementSibling );
				renumber();
			}

			return;
		}

		if ( target.classList.contains( 'crescendo-campo-down' ) ) {
			event.preventDefault();

			if ( row.nextElementSibling ) {
				row.parentNode.insertBefore( row.nextElementSibling, row );
				renumber();
			}
		}
	} );

	container.addEventListener( 'change', function ( event ) {
		if ( event.target.matches( 'select[name$="[type]"]' ) ) {
			var row = event.target.closest( '[data-crescendo-campo]' );

			if ( row ) {
				refreshRow( row );
			}
		}
	} );

	if ( addButton ) {
		addButton.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			addRow();
		} );
	}

	Array.prototype.forEach.call( container.querySelectorAll( '[data-crescendo-campo]' ), refreshRow );
	renumber();
} )();
