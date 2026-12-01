( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/eventi-principali', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-principali-editor' } );
			var items = attributes.items || [];
			var pagine = window.crescendoPagineMadri || [];
			var famiglie = window.crescendoFamigliePrincipali || [];

			var opzioni = [ { label: __( '— scegli un evento —', 'crescendo' ), value: '0' } ]
				.concat(
					famiglie.map( function ( famiglia ) {
						return { label: famiglia.title, value: 'fam:' + famiglia.id };
					} )
				)
				.concat(
					pagine.map( function ( pagina ) {
						return { label: pagina.title + ' (' + __( 'vecchia pagina', 'crescendo' ) + ')', value: 'pag:' + pagina.id };
					} )
				);

			var valoreVoce = function ( item ) {
				if ( parseInt( item.famigliaId || 0, 10 ) > 0 ) {
					return 'fam:' + item.famigliaId;
				}

				if ( parseInt( item.paginaId || 0, 10 ) > 0 ) {
					return 'pag:' + item.paginaId;
				}

				return '0';
			};

			var voceDi = function ( item ) {
				var valore = valoreVoce( item );
				var trovata = null;

				if ( 0 === valore.indexOf( 'fam:' ) ) {
					famiglie.forEach( function ( famiglia ) {
						if ( 'fam:' + famiglia.id === valore ) {
							trovata = famiglia;
						}
					} );
				} else if ( 0 === valore.indexOf( 'pag:' ) ) {
					pagine.forEach( function ( pagina ) {
						if ( 'pag:' + pagina.id === valore ) {
							trovata = pagina;
						}
					} );
				}

				return trovata;
			};

			var aggiornaVoce = function ( value ) {
				if ( 0 === value.indexOf( 'fam:' ) ) {
					return { famigliaId: parseInt( value.slice( 4 ), 10 ) || 0, paginaId: 0 };
				}

				if ( 0 === value.indexOf( 'pag:' ) ) {
					return { famigliaId: 0, paginaId: parseInt( value.slice( 4 ), 10 ) || 0 };
				}

				return { famigliaId: 0, paginaId: 0 };
			};

			var update = function ( index, patch ) {
				var next = items.map( function ( item, position ) {
					return position === index ? Object.assign( {}, item, patch ) : item;
				} );
				setAttributes( { items: next } );
			};

			var remove = function ( index ) {
				var next = items.slice();
				next.splice( index, 1 );
				setAttributes( { items: next } );
			};

			var move = function ( index, direction ) {
				var next = items.slice();
				var target = index + direction;

				if ( target < 0 || target >= next.length ) {
					return;
				}

				var item = next.splice( index, 1 )[ 0 ];
				next.splice( target, 0, item );
				setAttributes( { items: next } );
			};

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Eventi principali', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Breve descrizione', 'crescendo' ),
							help: __( 'Facoltativa.', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Formato', 'crescendo' ),
							help: __( 'Carosello: scorre in orizzontale. Griglia: tutte le schede visibili.', 'crescendo' ),
							value: attributes.formato,
							options: [
								{ label: __( 'Carosello', 'crescendo' ), value: 'carosello' },
								{ label: __( 'Griglia', 'crescendo' ), value: 'griglia' },
							],
							onChange: function ( value ) { setAttributes( { formato: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Scegli gli eventi a mano', 'crescendo' ),
							help: pagine.length
								? __( 'Se non aggiungi eventi, compaiono tutte le famiglie, prima quelle con un’edizione in programma.', 'crescendo' )
								: __( 'Non ci sono ancora famiglie con un’edizione. Creale da Eventi → Famiglie.', 'crescendo' ),
							checked: items.length > 0,
							onChange: function ( value ) {
								setAttributes( { items: value ? [ { famigliaId: 0, paginaId: 0, testo: '' } ] : [] } );
							},
						} ),
						items.map( function ( item, index ) {
							var voce = voceDi( item );

							return el(
								'div',
								{ key: index, className: 'crescendo-attivita-editor__item' },
								el( components.SelectControl, {
									label: __( 'Evento', 'crescendo' ),
									value: valoreVoce( item ),
									options: opzioni,
									onChange: function ( value ) { update( index, aggiornaVoce( value ) ); },
								} ),
								el( components.TextareaControl, {
									label: __( 'Testo della card', 'crescendo' ),
									help: voce && voce.testo ? __( 'Vuoto: usa la descrizione dell’edizione corrente.', 'crescendo' ) : '',
									value: item.testo || '',
									onChange: function ( value ) { update( index, { testo: value } ); },
								} ),
								el(
									'div',
									{ className: 'crescendo-attivita-editor__actions' },
									el( components.Button, { variant: 'tertiary', disabled: 0 === index, onClick: function () { move( index, -1 ); } }, '↑' ),
									el( components.Button, { variant: 'tertiary', disabled: index === items.length - 1, onClick: function () { move( index, 1 ); } }, '↓' ),
									el( components.Button, { variant: 'link', isDestructive: true, onClick: function () { remove( index ); } }, __( 'Rimuovi', 'crescendo' ) )
								)
							);
						} ),
						items.length
							? el(
								components.Button,
								{
									variant: 'secondary',
									onClick: function () {
										setAttributes( { items: items.concat( [ { famigliaId: 0, paginaId: 0, testo: '' } ] ) } );
									},
								},
								__( 'Aggiungi evento', 'crescendo' )
							)
							: null
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'crescendo/eventi-principali',
						attributes: attributes,
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
