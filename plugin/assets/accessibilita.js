( function () {
	'use strict';

	var CHIAVE = 'crescendo-a11y';
	var radice = document.documentElement;
	var widget = document.querySelector( '[data-crescendo-a11y]' );

	if ( ! widget ) {
		return;
	}

	var skip = document.querySelector( '.crescendo-skip-link' );
	var contenuto = document.querySelector( '#contenuto' );

	if ( skip && contenuto ) {
		skip.addEventListener( 'click', function () {
			window.setTimeout( function () {
				if ( ! contenuto.hasAttribute( 'tabindex' ) ) {
					contenuto.setAttribute( 'tabindex', '-1' );
				}
				contenuto.focus();
			}, 50 );
		} );
	}

	var bottone = widget.querySelector( '.crescendo-a11y__toggle' );
	var pannello = widget.querySelector( '.crescendo-a11y__panel' );
	var chiudi = widget.querySelector( '.crescendo-a11y__close' );
	var reset = widget.querySelector( '.crescendo-a11y__reset' );
	var stato = widget.querySelector( '.crescendo-a11y__status' );
	var dimensioni = Array.prototype.slice.call( widget.querySelectorAll( '[data-size]' ) );
	var opzioni = Array.prototype.slice.call( widget.querySelectorAll( '[data-opt]' ) );

	var predefiniti = {
		testo: 1,
		contrasto: false,
		trasparenze: true,
		link: false,
		spaziatura: false,
		movimento: false,
		allineamento: false
	};

	var statoAttuale = Object.assign( {}, predefiniti );

	try {
		var salvate = JSON.parse( window.localStorage.getItem( CHIAVE ) || '{}' );
		statoAttuale = Object.assign( statoAttuale, salvate );
	} catch ( errore ) {}

	function salva() {
		try {
			window.localStorage.setItem( CHIAVE, JSON.stringify( statoAttuale ) );
		} catch ( errore ) {}
	}

	function annuncia( testo ) {
		if ( stato ) {
			stato.textContent = '';
			window.setTimeout( function () {
				stato.textContent = testo;
			}, 30 );
		}
	}

	function applica() {
		if ( statoAttuale.testo > 1 ) {
			radice.setAttribute( 'data-crescendo-testo', String( statoAttuale.testo ) );
		} else {
			radice.removeAttribute( 'data-crescendo-testo' );
		}

		if ( statoAttuale.contrasto ) {
			radice.setAttribute( 'data-crescendo-contrasto', 'alto' );
		} else {
			radice.removeAttribute( 'data-crescendo-contrasto' );
		}

		if ( false === statoAttuale.trasparenze ) {
			radice.setAttribute( 'data-crescendo-trasparenze', 'off' );
		} else {
			radice.removeAttribute( 'data-crescendo-trasparenze' );
		}

		if ( statoAttuale.link ) {
			radice.setAttribute( 'data-crescendo-link', 'sottolineati' );
		} else {
			radice.removeAttribute( 'data-crescendo-link' );
		}

		if ( statoAttuale.spaziatura ) {
			radice.setAttribute( 'data-crescendo-spaziatura', 'ampia' );
		} else {
			radice.removeAttribute( 'data-crescendo-spaziatura' );
		}

		if ( statoAttuale.movimento ) {
			radice.setAttribute( 'data-crescendo-movimento', 'ridotto' );
		} else {
			radice.removeAttribute( 'data-crescendo-movimento' );
		}

		if ( statoAttuale.allineamento ) {
			radice.setAttribute( 'data-crescendo-allineamento', 'sinistra' );
		} else {
			radice.removeAttribute( 'data-crescendo-allineamento' );
		}

		dimensioni.forEach( function ( elemento ) {
			var attivo = Number( elemento.getAttribute( 'data-size' ) ) === Number( statoAttuale.testo );
			elemento.setAttribute( 'aria-pressed', attivo ? 'true' : 'false' );
			elemento.classList.toggle( 'is-active', attivo );
		} );

		opzioni.forEach( function ( elemento ) {
			var nome = elemento.getAttribute( 'data-opt' );
			elemento.checked = 'trasparenze' === nome ? !! statoAttuale.trasparenze : !! statoAttuale[ nome ];
		} );

		document.dispatchEvent(
			new CustomEvent( 'crescendo:accessibilita', {
				detail: { movimento: !! statoAttuale.movimento }
			} )
		);
	}

	function apri() {
		pannello.hidden = false;
		bottone.setAttribute( 'aria-expanded', 'true' );
		var primo = pannello.querySelector( 'button, input' );

		if ( primo ) {
			primo.focus();
		}
	}

	function nascondi() {
		pannello.hidden = true;
		bottone.setAttribute( 'aria-expanded', 'false' );
		bottone.focus();
	}

	bottone.addEventListener( 'click', function () {
		if ( pannello.hidden ) {
			apri();
		} else {
			nascondi();
		}
	} );

	chiudi.addEventListener( 'click', nascondi );

	pannello.addEventListener( 'keydown', function ( evento ) {
		if ( 'Escape' === evento.key ) {
			evento.preventDefault();
			nascondi();
		}
	} );

	document.addEventListener( 'keydown', function ( evento ) {
		if ( 'Escape' === evento.key && ! pannello.hidden ) {
			nascondi();
		}
	} );

	document.addEventListener( 'click', function ( evento ) {
		if ( ! pannello.hidden && ! widget.contains( evento.target ) ) {
			nascondi();
		}
	} );

	dimensioni.forEach( function ( elemento ) {
		elemento.addEventListener( 'click', function () {
			statoAttuale.testo = Number( elemento.getAttribute( 'data-size' ) );
			salva();
			applica();
			annuncia( 'Dimensione del testo: ' + ( 100 === statoAttuale.testo ? '100' : ( 2 === statoAttuale.testo ? '112' : '125' ) ) + ' per cento.' );
		} );
	} );

	opzioni.forEach( function ( elemento ) {
		elemento.addEventListener( 'change', function () {
			var nome = elemento.getAttribute( 'data-opt' );

			if ( 'trasparenze' === nome ) {
				statoAttuale.trasparenze = !! elemento.checked;
			} else {
				statoAttuale[ nome ] = elemento.checked;
			}

			salva();
			applica();
			annuncia( ( elemento.closest( '.crescendo-a11y__row' ).querySelector( 'span' ).textContent || '' ).trim() + ( elemento.checked ? ': attivo.' : ': disattivato.' ) );
		} );
	} );

	reset.addEventListener( 'click', function () {
		statoAttuale = Object.assign( {}, predefiniti );
		salva();
		applica();
		annuncia( 'Impostazioni di accessibilità ripristinate.' );
	} );

	applica();
} )();
