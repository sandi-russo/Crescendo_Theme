( function ( plugins, editPost, components, element, coreData, i18n, blockEditor ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useEntityProp = coreData.useEntityProp;
	var useState = element.useState;

	/**
	 * Nome e indirizzo del modulo collegato, presi dall'evento.
	 */
	function titoloModuloEvento( titoloEvento, occhiello ) {
		var titolo = ( titoloEvento || '' ).trim();
		var extra = ( occhiello || '' ).trim();

		return extra ? titolo + ' - ' + extra : titolo;
	}

	function slugModuloEvento( titoloEvento, dataInizio ) {
		var base = ( titoloEvento || '' ).trim().toLowerCase()
			.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' )
			.replace( /[^a-z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' );
		var data = ( dataInizio || '' ).trim();
		var parti = /^(\d{4})-(\d{2})-(\d{2})/.exec( data );

		return parti ? base + '-' + parti[ 1 ] + '-' + parti[ 2 ] + '-' + parti[ 3 ] : base;
	}

	/**
	 * Foto della galleria: anteprime, riordino e rimozione.
	 */
	function GalleriaFoto( props ) {
		var ids = props.ids || [];
		var onChange = props.onChange;

		var media = window.wp.data.useSelect( function ( select ) {
			var core = select( 'core' );
			var lette = {};

			ids.forEach( function ( id ) {
				var item = core.getMedia( id );

				if ( item && item.source_url ) {
					var thumbs = item.media_details && item.media_details.sizes ? item.media_details.sizes : {};
					lette[ id ] = thumbs.thumbnail ? thumbs.thumbnail.source_url : item.source_url;
				}
			} );

			return lette;
		}, [ ids.join( ',' ) ] );

		var rimuovi = function ( id ) {
			onChange( ids.filter( function ( corrente ) { return corrente !== id; } ) );
		};

		var muovi = function ( indice, direzione ) {
			var target = indice + direzione;

			if ( target < 0 || target >= ids.length ) {
				return;
			}

			var next = ids.slice();
			var voce = next.splice( indice, 1 )[ 0 ];
			next.splice( target, 0, voce );
			onChange( next );
		};

		return el(
			'div',
			{ className: 'crescendo-galleria-panel' },
			ids.length
				? el(
					'ul',
					{ className: 'crescendo-galleria-panel__list' },
					ids.map( function ( id, indice ) {
						return el(
							'li',
							{ key: id, className: 'crescendo-galleria-panel__item' },
							el(
								'div',
								{ className: 'crescendo-galleria-panel__thumb' },
								media[ id ]
									? el( 'img', { src: media[ id ], alt: '' } )
									: el( 'span', { 'aria-hidden': 'true' }, '…' )
							),
							el(
								'div',
								{ className: 'crescendo-galleria-panel__actions' },
								el( components.Button, { variant: 'tertiary', disabled: 0 === indice, onClick: function () { muovi( indice, -1 ); }, label: __( 'Sposta indietro', 'crescendo' ), showTooltip: true, icon: 'arrow-up-alt2' } ),
								el( components.Button, { variant: 'tertiary', disabled: indice === ids.length - 1, onClick: function () { muovi( indice, 1 ); }, label: __( 'Sposta avanti', 'crescendo' ), showTooltip: true, icon: 'arrow-down-alt2' } ),
								el( components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { rimuovi( id ); }, label: __( 'Rimuovi foto', 'crescendo' ), showTooltip: true, icon: 'no-alt' } )
							)
						);
					} )
				)
				: el( 'p', { className: 'components-base-control__help' }, __( 'Nessuna foto aggiuntiva. L’immagine in evidenza resta la prima foto dello slideshow.', 'crescendo' ) ),
			el(
				'div',
				{ className: 'crescendo-galleria-panel__footer' },
				el(
					blockEditor.MediaUploadCheck,
					null,
					el( blockEditor.MediaUpload, {
						allowedTypes: [ 'image' ],
						multiple: true,
						gallery: true,
						value: ids,
						onSelect: function ( scelte ) {
							var lista = Array.isArray( scelte ) ? scelte : [ scelte ];
							var next = ids.slice();

							lista.forEach( function ( item ) {
								if ( item && item.id && -1 === next.indexOf( item.id ) ) {
									next.push( item.id );
								}
							} );

							onChange( next );
						},
						render: function ( open ) {
							return el(
								components.Button,
								{ variant: 'secondary', onClick: open.open },
								ids.length ? __( 'Aggiungi altre foto', 'crescendo' ) : __( 'Aggiungi foto', 'crescendo' )
							);
						},
					} )
				),
				ids.length
					? el( components.Button, { variant: 'link', isDestructive: true, onClick: function () { onChange( [] ); } }, __( 'Svuota la galleria', 'crescendo' ) )
					: null
			)
		);
	}

	/**
	 * Video tutorial: scelta dalla libreria, titolo e riordino.
	 */
	function VideoTutorial( props ) {
		var videos = props.videos || [];
		var onChange = props.onChange;

		var media = window.wp.data.useSelect( function ( select ) {
			var core = select( 'core' );
			var lette = {};

			videos.forEach( function ( video ) {
				var item = core.getMedia( video.id );

				if ( item && item.source_url ) {
					lette[ video.id ] = item;
				}
			} );

			return lette;
		}, [ videos.map( function ( video ) { return video.id; } ).join( ',' ) ] );

		var rimuovi = function ( id ) {
			onChange( videos.filter( function ( video ) { return video.id !== id; } ) );
		};

		var muovi = function ( indice, direzione ) {
			var target = indice + direzione;

			if ( target < 0 || target >= videos.length ) {
				return;
			}

			var next = videos.slice();
			var voce = next.splice( indice, 1 )[ 0 ];
			next.splice( target, 0, voce );
			onChange( next );
		};

		var cambia = function ( indice, chiave, valore ) {
			var next = videos.slice();
			next[ indice ] = Object.assign( {}, next[ indice ], { [ chiave ]: valore } );
			onChange( next );
		};

		var aggiungi = function ( scelte ) {
			var lista = Array.isArray( scelte ) ? scelte : [ scelte ];
			var next = videos.slice();

			lista.forEach( function ( item ) {
				if ( ! item || ! item.id ) {
					return;
				}

				if ( next.some( function ( video ) { return video.id === item.id; } ) ) {
					return;
				}

				var titolo = item.title && item.title.rendered ? item.title.rendered : ( item.filename || '' );
				next.push( { id: item.id, titolo: titolo, label: '', descrizione: '' } );
			} );

			onChange( next );
		};

		return el(
			'div',
			{ className: 'crescendo-galleria-panel' },
			videos.length
				? el(
					'ul',
					{ className: 'crescendo-galleria-panel__list' },
					videos.map( function ( video, indice ) {
						return el(
							'li',
							{ key: video.id, className: 'crescendo-galleria-panel__item' },
							el(
								'div',
								{ className: 'crescendo-galleria-panel__thumb' },
								media[ video.id ]
									? el( 'video', { src: media[ video.id ].source_url, muted: true, preload: 'metadata' } )
									: el( 'span', { 'aria-hidden': 'true' }, '…' )
							),
							el(
								'div',
								{ className: 'crescendo-video-panel__fields' },
								el( components.TextControl, {
									label: __( 'Titolo del video', 'crescendo' ),
									hideLabelFromVision: true,
									placeholder: __( 'Titolo del video', 'crescendo' ),
									value: video.titolo,
									onChange: function ( valore ) { cambia( indice, 'titolo', valore ); },
								} ),
								el( components.TextControl, {
									label: __( 'Etichetta (facoltativa)', 'crescendo' ),
									hideLabelFromVision: true,
									placeholder: __( 'Etichetta, es. BASE', 'crescendo' ),
									value: video.label,
									onChange: function ( valore ) { cambia( indice, 'label', valore ); },
								} ),
								el( components.TextareaControl, {
									label: __( 'Descrizione (facoltativa)', 'crescendo' ),
									hideLabelFromVision: true,
									placeholder: __( 'Descrizione breve del video', 'crescendo' ),
									rows: 2,
									value: video.descrizione,
									onChange: function ( valore ) { cambia( indice, 'descrizione', valore ); },
								} )
							),
							el(
								'div',
								{ className: 'crescendo-galleria-panel__actions' },
								el( components.Button, { variant: 'tertiary', disabled: 0 === indice, onClick: function () { muovi( indice, -1 ); }, label: __( 'Sposta indietro', 'crescendo' ), showTooltip: true, icon: 'arrow-up-alt2' } ),
								el( components.Button, { variant: 'tertiary', disabled: indice === videos.length - 1, onClick: function () { muovi( indice, 1 ); }, label: __( 'Sposta avanti', 'crescendo' ), showTooltip: true, icon: 'arrow-down-alt2' } ),
								el( components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { rimuovi( video.id ); }, label: __( 'Rimuovi video', 'crescendo' ), showTooltip: true, icon: 'no-alt' } )
							)
						);
					} )
				)
				: el( 'p', { className: 'components-base-control__help' }, __( 'Nessun video. Aggiungi i file dalla Libreria media.', 'crescendo' ) ),
			el(
				'div',
				{ className: 'crescendo-galleria-panel__footer' },
				el(
					blockEditor.MediaUploadCheck,
					null,
					el( blockEditor.MediaUpload, {
						allowedTypes: [ 'video' ],
						multiple: true,
						value: videos.map( function ( video ) { return video.id; } ),
						onSelect: aggiungi,
						render: function ( open ) {
							return el(
								components.Button,
								{ variant: 'secondary', onClick: open.open },
								videos.length ? __( 'Aggiungi altri video', 'crescendo' ) : __( 'Aggiungi video', 'crescendo' )
							);
						},
					} )
				),
				videos.length
					? el( components.Button, { variant: 'link', isDestructive: true, onClick: function () { onChange( [] ); } }, __( 'Svuota i video', 'crescendo' ) )
					: null
			)
		);
	}

	function EventPanel() {
		var metaState = useEntityProp( 'postType', 'evento', 'meta' );
		var meta = metaState[0] || {};
		var setMeta = metaState[1];
		var useEffect = element.useEffect;

		/**
		 * Aggiorna un campo nei meta dell'evento.
		 *
		 * @param {string} key   Chiave del meta.
		 * @param {*}      value Valore.
		 */
		function update( key, value ) {
			var next = Object.assign( {}, meta );
			next[ key ] = value;
			setMeta( next );
		}

		var famigliaIds = window.wp.data.useSelect( function ( select ) {
			return select( 'core/editor' ).getEditedPostAttribute( 'famiglia' ) || [];
		}, [] );
		var famigliaId = famigliaIds && famigliaIds.length ? parseInt( famigliaIds[0], 10 ) : 0;
		var famiglieState = useState( window.crescendoFamiglie || [] );
		var famiglie = famiglieState[0];
		var setFamiglie = famiglieState[1];
		var nuovaFamigliaState = useState( '' );
		var nuovaFamiglia = nuovaFamigliaState[0];
		var setNuovaFamiglia = nuovaFamigliaState[1];
		var creandoFamigliaState = useState( false );
		var creandoFamiglia = creandoFamigliaState[0];
		var setCreandoFamiglia = creandoFamigliaState[1];
		var erroreFamigliaState = useState( '' );
		var erroreFamiglia = erroreFamigliaState[0];
		var setErroreFamiglia = erroreFamigliaState[1];
		var creataFamigliaState = useState( null );
		var creataFamiglia = creataFamigliaState[0];
		var setCreataFamiglia = creataFamigliaState[1];

		function setFamiglia( id ) {
			window.wp.data.dispatch( 'core/editor' ).editPost( { famiglia: id > 0 ? [ id ] : [] } );
		}

		function creaFamiglia() {
			if ( creandoFamiglia || ! nuovaFamiglia.trim() ) {
				return;
			}

			setCreandoFamiglia( true );
			setErroreFamiglia( '' );
			setCreataFamiglia( null );

			window.wp.apiFetch( {
				path: '/wp/v2/famiglia',
				method: 'POST',
				data: { name: nuovaFamiglia.trim() },
			} ).then( function ( response ) {
				setFamiglie( famiglie.some( function ( famiglia ) { return famiglia.id === response.id; } ) ? famiglie : famiglie.concat( [ { id: response.id, name: response.name } ] ) );
				setFamiglia( response.id );
				setNuovaFamiglia( '' );
				setCreataFamiglia( response );
			} ).catch( function ( error ) {
				setErroreFamiglia( error && error.message ? error.message : __( 'Non è stato possibile creare la famiglia.', 'crescendo' ) );
			} ).finally( function () {
				setCreandoFamiglia( false );
			} );
		}

		useEffect( function () {
			var params = new URLSearchParams( window.location.search );
			var daUrl = parseInt( params.get( 'famiglia' ) || 0, 10 );

			if ( daUrl > 0 ) {
				setFamiglia( daUrl );
			}
		}, [] );

		useEffect( function () {
			var edit = window.wp.data.dispatch( 'core/edit-post' );

			if ( edit && edit.removeEditorPanel ) {
				edit.removeEditorPanel( 'taxonomy-panel-famiglia' );
			}
		}, [] );

		var dataInizio = meta._crescendo_data_inizio || '';
		var moduli = window.crescendoModuli || [];
		var moduloId = parseInt( meta._crescendo_modulo_id || 0, 10 );
		var galleriaIds = Array.isArray( meta._crescendo_galleria ) ? meta._crescendo_galleria.map( function ( id ) { return parseInt( id, 10 ); } ).filter( Boolean ) : [];
		var videoItems = Array.isArray( meta._crescendo_video_tutorial )
			? meta._crescendo_video_tutorial.map( function ( voce ) {
				if ( typeof voce === 'number' || typeof voce === 'string' ) {
					return { id: parseInt( voce, 10 ) || 0, titolo: '', label: '', descrizione: '' };
				}

				return {
					id: parseInt( voce.id, 10 ) || 0,
					titolo: voce.titolo || '',
					label: voce.label || '',
					descrizione: voce.descrizione || '',
				};
			} ).filter( function ( voce ) { return voce.id > 0; } )
			: [];
		var logoId = parseInt( meta._crescendo_logo_id || 0, 10 );
		var logoMedia = window.wp.data.useSelect( function ( select ) {
			return logoId > 0 ? select( 'core' ).getMedia( logoId ) : null;
		}, [ logoId ] );
		var spese = [];

		try {
			var speseLette = JSON.parse( meta._crescendo_spese || '[]' );

			if ( Array.isArray( speseLette ) ) {
				spese = speseLette.map( function ( voce ) {
					return {
						voce: String( ( voce && voce.voce ) || '' ),
						importo: String( ( voce && voce.importo ) || '' ),
					};
				} );
			}
		} catch ( speseErrore ) {
			spese = [];
		}

		var risorse = [];

		try {
			var risorseLette = JSON.parse( meta._crescendo_risorse || '[]' );

			if ( Array.isArray( risorseLette ) ) {
				risorse = risorseLette.map( function ( voce ) {
					return {
						etichetta: String( ( voce && voce.etichetta ) || '' ),
						url: String( ( voce && voce.url ) || '' ),
					};
				} );
			}
		} catch ( risorseErrore ) {
			risorse = [];
		}

		function salvaRisorse( lista ) {
			update( '_crescendo_risorse', JSON.stringify( lista ) );
		}

		function aggiornaRisorsa( indice, campo, valore ) {
			salvaRisorse( risorse.map( function ( voce, i ) {
				if ( i !== indice ) {
					return voce;
				}

				var copia = { etichetta: voce.etichetta, url: voce.url };
				copia[ campo ] = valore;
				return copia;
			} ) );
		}

		function numeroSpesa( valore ) {
			var numero = parseFloat( String( valore || '' ).replace( ',', '.' ).replace( /[^\d.\-]/g, '' ) );
			return isNaN( numero ) ? 0 : numero;
		}

		function salvaSpese( lista ) {
			update( '_crescendo_spese', JSON.stringify( lista ) );
		}

		function aggiornaSpesa( indice, campo, valore ) {
			salvaSpese( spese.map( function ( voce, i ) {
				if ( i !== indice ) {
					return voce;
				}

				var copia = { voce: voce.voce, importo: voce.importo };
				copia[ campo ] = valore;
				return copia;
			} ) );
		}

		var totaleSpese = spese.reduce( function ( somma, voce ) {
			return somma + numeroSpesa( voce.importo );
		}, 0 );
		var prezzoNumero = numeroSpesa( meta._crescendo_prezzo || '' );
		var totaleTesto = String( Math.round( totaleSpese * 100 ) / 100 ).replace( '.', ',' ) + ' €';
		var speseSuperano = prezzoNumero > 0 && totaleSpese - prezzoNumero > 0.009;

		// La somma delle voci non può superare il prezzo: blocca il salvataggio
		// finché gli importi restano più alti del totale.
		useEffect( function () {
			var editor = window.wp.data && window.wp.data.dispatch ? window.wp.data.dispatch( 'core/editor' ) : null;

			if ( ! editor || ! editor.lockPostSaving ) {
				return;
			}

			if ( speseSuperano ) {
				editor.lockPostSaving( 'crescendo-spese' );
			} else {
				editor.unlockPostSaving( 'crescendo-spese' );
			}
		}, [ speseSuperano ] );
		var selectedModulo = null;
		var mostraIscrizione = ! ( meta._crescendo_mostra_iscrizione === '0' || meta._crescendo_mostra_iscrizione === false || meta._crescendo_mostra_iscrizione === 0 );

		moduli.forEach( function ( modulo ) {
			if ( modulo.id === moduloId ) {
				selectedModulo = modulo;
			}
		} );

		return el(
			editPost.PluginDocumentSettingPanel,
			{
				name: 'crescendo-evento',
				className: 'crescendo-evento-panel',
				title: __( 'Dettagli evento', 'crescendo' ),
				initialOpen: true,
			},
			el( 'p', { style: { margin: '0 0 4px', fontWeight: 600 } }, __( 'Testata', 'crescendo' ) ),
			el( components.TextControl, {
				label: __( 'Occhiello', 'crescendo' ),
				help: __( 'Compare sopra il titolo. Es. «Quarta edizione». Se vuoto usa quello della famiglia.', 'crescendo' ),
				value: meta._crescendo_occhiello || '',
				onChange: function ( value ) { update( '_crescendo_occhiello', value ); },
			} ),
			el( components.CheckboxControl, {
				label: __( 'Nascondi l\'occhiello', 'crescendo' ),
				help: __( 'Se attivo non compare né quello dell\'evento né quello della famiglia.', 'crescendo' ),
				checked: '1' === meta._crescendo_occhiello_nascondi,
				onChange: function ( value ) { update( '_crescendo_occhiello_nascondi', value ? '1' : '0' ); },
			} ),
			el( components.Button, {
				variant: 'link',
				onClick: function () {
					var next = Object.assign( {}, meta );
					next._crescendo_occhiello = '';
					next._crescendo_occhiello_nascondi = '0';
					setMeta( next );
				},
			}, __( 'Usa l\'occhiello della famiglia', 'crescendo' ) ),
			el( components.TextControl, {
				label: __( 'Sottotitolo', 'crescendo' ),
				help: __( 'Compare sotto il titolo. Se vuoto la testata usa la Descrizione e poi il sottotitolo della famiglia.', 'crescendo' ),
				value: meta._crescendo_sottotitolo || '',
				onChange: function ( value ) { update( '_crescendo_sottotitolo', value ); },
			} ),
			el( components.Button, {
				variant: 'link',
				onClick: function () { update( '_crescendo_sottotitolo', '' ); },
			}, __( 'Usa il sottotitolo della famiglia', 'crescendo' ) ),
			el( 'p', { style: { margin: '12px 0 4px', fontWeight: 600 } }, __( 'Dati', 'crescendo' ) ),
			el( components.TextControl, {
				label: __( 'Data inizio', 'crescendo' ),
				type: 'date',
				value: dataInizio,
				onChange: function ( value ) { update( '_crescendo_data_inizio', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Ora inizio', 'crescendo' ),
				type: 'time',
				value: meta._crescendo_ora_inizio || '',
				onChange: function ( value ) { update( '_crescendo_ora_inizio', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Data fine (facoltativa)', 'crescendo' ),
				type: 'date',
				value: meta._crescendo_data_fine || '',
				onChange: function ( value ) { update( '_crescendo_data_fine', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Ora fine (facoltativa)', 'crescendo' ),
				type: 'time',
				help: __( 'Se la lasci vuota si mostra solo l\'ora di inizio.', 'crescendo' ),
				value: meta._crescendo_ora_fine || '',
				onChange: function ( value ) { update( '_crescendo_ora_fine', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Anno (se non conosci la data)', 'crescendo' ),
				type: 'number',
				help: __( 'Per le edizioni passate: scrivi solo l\'anno, es. 2024. Se c\'è la data completa, vince la data.', 'crescendo' ),
				value: meta._crescendo_anno || '',
				onChange: function ( value ) { update( '_crescendo_anno', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Luogo', 'crescendo' ),
				value: meta._crescendo_luogo || '',
				onChange: function ( value ) { update( '_crescendo_luogo', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Indirizzo', 'crescendo' ),
				value: meta._crescendo_indirizzo || '',
				onChange: function ( value ) { update( '_crescendo_indirizzo', value ); },
			} ),
			el( components.SelectControl, {
				label: __( 'Ingresso', 'crescendo' ),
				value: meta._crescendo_ingresso || 'gratuito',
				options: [
					{ label: __( 'Gratuito', 'crescendo' ), value: 'gratuito' },
					{ label: __( 'A pagamento', 'crescendo' ), value: 'pagamento' },
				],
				onChange: function ( value ) { update( '_crescendo_ingresso', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Prezzo', 'crescendo' ),
				help: __( 'Obbligatorio se l\'ingresso è a pagamento (es. 10 €).', 'crescendo' ),
				value: meta._crescendo_prezzo || '',
				onChange: function ( value ) { update( '_crescendo_prezzo', value ); },
			} ),
			el( components.BaseControl, {
				label: __( 'Suddivisione della spesa', 'crescendo' ),
				help: __( 'Facoltativa. La persona paga comunque il prezzo intero: qui spieghi come è composto (es. Materiale 5 €, Lezione 5 €, Iscrizione 10 €).', 'crescendo' ),
			},
				el( 'div', { className: 'crescendo-spese' },
					spese.map( function ( voce, indice ) {
						return el( 'div', {
							key: indice,
							style: { display: 'grid', gridTemplateColumns: 'minmax(0, 1fr) 96px auto', gap: '8px', alignItems: 'start', marginBottom: '8px' },
						},
							el( components.TextControl, {
								label: __( 'Voce', 'crescendo' ),
								hideLabelFromVision: true,
								placeholder: __( 'Materiale', 'crescendo' ),
								value: voce.voce,
								onChange: function ( valore ) { aggiornaSpesa( indice, 'voce', valore ); },
							} ),
							el( components.TextControl, {
								label: __( 'Importo', 'crescendo' ),
								hideLabelFromVision: true,
								placeholder: __( '5 €', 'crescendo' ),
								inputMode: 'decimal',
								value: voce.importo,
								onChange: function ( valore ) { aggiornaSpesa( indice, 'importo', valore ); },
							} ),
							el( components.Button, {
								variant: 'tertiary',
								isDestructive: true,
								icon: 'no-alt',
								label: __( 'Rimuovi voce', 'crescendo' ),
								showTooltip: true,
								onClick: function () {
									salvaSpese( spese.filter( function ( item, i ) { return i !== indice; } ) );
								},
							} )
						);
					} ),
					el( components.Button, {
						variant: 'secondary',
						onClick: function () { salvaSpese( spese.concat( [ { voce: '', importo: '' } ] ) ); },
					}, __( 'Aggiungi voce', 'crescendo' ) ),
					spese.length
						? el( 'p', { className: 'components-base-control__help', style: { marginTop: '8px' } }, __( 'Totale voci:', 'crescendo' ) + ' ' + totaleTesto )
						: null,
					speseSuperano
						? el( 'p', { style: { color: '#d63638', marginTop: 0 } }, __( 'La somma delle voci supera il prezzo: abbassa gli importi per poter salvare.', 'crescendo' ) + ' (' + totaleTesto + ' / ' + meta._crescendo_prezzo + ')' )
						: null
				)
			),
			el( components.BaseControl, {
				label: __( 'Foto della galleria', 'crescendo' ),
				help: __( 'Foto aggiuntive oltre a quella in evidenza. Compaiono nello slideshow dopo l’immagine master della famiglia.', 'crescendo' ),
			},
				el( GalleriaFoto, {
					ids: galleriaIds,
					onChange: function ( lista ) { update( '_crescendo_galleria', lista ); },
				} )
			),
			el( components.BaseControl, {
				label: __( 'Video tutorial', 'crescendo' ),
				help: __( 'Compaiono nella sezione Tutorial della scheda evento, sopra “Altre edizioni”. I titoli sono quelli del file nella Libreria media.', 'crescendo' ),
			},
				el( VideoTutorial, {
					videos: videoItems,
					onChange: function ( lista ) { update( '_crescendo_video_tutorial', lista ); },
				} )
			),
			el( components.BaseControl, {
				label: __( 'Logo dell\'evento (facoltativo)', 'crescendo' ),
				help: __( 'Compare in basso a sinistra su tutte le foto dello slideshow. Usa un PNG con fondo trasparente.', 'crescendo' ),
			},
				el( blockEditor.MediaUploadCheck, null,
					el( blockEditor.MediaUpload, {
						allowedTypes: [ 'image' ],
						value: logoId,
						onSelect: function ( media ) { update( '_crescendo_logo_id', media.id ); },
						render: function ( open ) {
							return el( 'div', { style: { display: 'flex', alignItems: 'center', gap: '12px', flexWrap: 'wrap' } },
								logoMedia && logoMedia.source_url
									? el( 'img', { src: logoMedia.source_url, alt: '', style: { maxHeight: '40px', width: 'auto', background: '#fff', padding: '4px', borderRadius: '4px' } } )
									: null,
								el( components.Button, { variant: 'secondary', onClick: open.open },
									logoId ? __( 'Cambia logo', 'crescendo' ) : __( 'Scegli logo', 'crescendo' )
								),
								logoId
									? el( components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { update( '_crescendo_logo_id', 0 ); } }, __( 'Rimuovi', 'crescendo' ) )
									: null
							);
						},
					} )
				)
			),
			el( components.SelectControl, {
				label: __( 'Famiglia', 'crescendo' ),
				help: __( 'Raggruppa le edizioni. La famiglia ha una sola pagina master pubblica; le singole edizioni restano dati interni.', 'crescendo' ),
				value: String( famigliaId ),
				options: [
					{ label: __( 'Nessuna', 'crescendo' ), value: '0' },
				].concat(
					famiglie.map( function ( famiglia ) {
						return { label: famiglia.name, value: String( famiglia.id ) };
					} )
				),
				onChange: function ( value ) { setFamiglia( parseInt( value, 10 ) || 0 ); },
			} ),
			creataFamiglia
				? el( 'p', { className: 'components-base-control__help' }, __( 'Famiglia creata. Compila immagine, occhiello e descrizione fissa in Eventi → Famiglie.', 'crescendo' ) )
				: null,
			window.crescendoPuoiCreareFamiglie
				? el( components.TextControl, {
					label: __( 'Nuova famiglia', 'crescendo' ),
					help: __( 'Scrivi il nome e crea subito la famiglia.', 'crescendo' ),
					value: nuovaFamiglia,
					onChange: setNuovaFamiglia,
				} )
				: null,
			window.crescendoPuoiCreareFamiglie
				? el( components.Button, {
					variant: 'secondary',
					isBusy: creandoFamiglia,
					disabled: creandoFamiglia || ! nuovaFamiglia.trim(),
					onClick: creaFamiglia,
				}, __( 'Crea famiglia', 'crescendo' ) )
				: null,
			erroreFamiglia
				? el( 'p', { style: { color: '#d63638' } }, erroreFamiglia )
				: null,
			el( components.TextControl, {
				label: __( 'Link alle foto', 'crescendo' ),
				help: __( 'Per la cronologia delle edizioni. Se vuoto compare “Foto in arrivo”.', 'crescendo' ),
				type: 'url',
				value: meta._crescendo_album_url || '',
				onChange: function ( value ) { update( '_crescendo_album_url', value ); },
			} ),
			el( components.BaseControl, {
				label: __( 'Risorse e download', 'crescendo' ),
				help: __( 'Locandina, mappa o materiale: compaiono nella sidebar dell’evento. Incolla il link al file (Media → copia URL).', 'crescendo' ),
			},
				el( 'div', { className: 'crescendo-risorse' },
					risorse.map( function ( voce, indice ) {
						return el( 'div', {
							key: indice,
							style: { display: 'grid', gridTemplateColumns: 'minmax(0, 1fr) minmax(0, 1.4fr) auto', gap: '8px', alignItems: 'start', marginBottom: '8px' },
						},
							el( components.TextControl, {
								label: __( 'Etichetta', 'crescendo' ),
								hideLabelFromVision: true,
								placeholder: __( 'Scarica la locandina', 'crescendo' ),
								value: voce.etichetta,
								onChange: function ( valore ) { aggiornaRisorsa( indice, 'etichetta', valore ); },
							} ),
							el( components.TextControl, {
								label: __( 'Link', 'crescendo' ),
								hideLabelFromVision: true,
								type: 'url',
								placeholder: 'https://…',
								value: voce.url,
								onChange: function ( valore ) { aggiornaRisorsa( indice, 'url', valore ); },
							} ),
							el( components.Button, {
								variant: 'tertiary',
								isDestructive: true,
								icon: 'no-alt',
								label: __( 'Rimuovi risorsa', 'crescendo' ),
								showTooltip: true,
								onClick: function () {
									salvaRisorse( risorse.filter( function ( item, i ) { return i !== indice; } ) );
								},
							} )
						);
					} ),
					el( components.Button, {
						variant: 'secondary',
						onClick: function () { salvaRisorse( risorse.concat( [ { etichetta: '', url: '' } ] ) ); },
					}, __( 'Aggiungi risorsa', 'crescendo' ) )
				)
			),
			el( components.SelectControl, {
				label: __( 'Modulo iscrizione', 'crescendo' ),
				help: __( 'Collega l\'evento a un modulo: il pulsante userà la pagina del modulo. Se il modulo ha una quota, il prezzo viene compilato qui; salvando, quota e prezzo restano allineati in entrambi i sensi.', 'crescendo' ),
				value: String( moduloId ),
				options: [
					{ label: __( 'Nessuno', 'crescendo' ), value: '0' },
				].concat(
					moduli.map( function ( modulo ) {
						return { label: modulo.etichetta || modulo.title, value: String( modulo.id ) };
					} )
				),
				onChange: function ( value ) {
					var nuovoId = parseInt( value, 10 ) || 0;
					var next = Object.assign( {}, meta, { _crescendo_modulo_id: nuovoId } );
					var scelto = null;

					moduli.forEach( function ( modulo ) {
						if ( modulo.id === nuovoId ) {
							scelto = modulo;
						}
					} );

					if ( scelto && scelto.quota > 0 && ! ( next._crescendo_prezzo || '' ).trim() ) {
						next._crescendo_prezzo = String( scelto.quota ).replace( '.', ',' );
						next._crescendo_ingresso = 'pagamento';
					}

					setMeta( next );
				},
			} ),
			el(
				components.Button,
				{
					variant: 'secondary',
					onClick: function () {
						var titoloEvento = ( window.wp.data.select( 'core/editor' ).getEditedPostAttribute( 'title' ) || '' ).trim();
						var nomeModulo = titoloModuloEvento( titoloEvento, meta._crescendo_occhiello || '' );

						if ( ! nomeModulo ) {
							window.wp.data.dispatch( 'core/notices' ).createErrorNotice( __( 'Salva prima un titolo all’evento.', 'crescendo' ), { type: 'snackbar' } );
							return;
						}

						return window.wp.apiFetch( {
							path: '/wp/v2/modulo',
							method: 'POST',
							data: {
								title: nomeModulo,
								slug: slugModuloEvento( titoloEvento, dataInizio ),
								status: 'draft',
							},
						} ).then( function ( creato ) {
							setMeta( Object.assign( {}, meta, { _crescendo_modulo_id: creato.id } ) );

							return window.wp.data.dispatch( 'core/editor' ).savePost().then( function () {
								window.location.href = ( window.crescendoModuliAdmin || '' ) + '?post=' + creato.id + '&action=edit';
							} );
						} ).catch( function ( errore ) {
							window.wp.data.dispatch( 'core/notices' ).createErrorNotice( errore.message || __( 'Creazione del modulo non riuscita.', 'crescendo' ), { type: 'snackbar' } );
						} );
					},
				},
				__( 'Crea modulo per questo evento', 'crescendo' )
			),
			el( 'p', { className: 'components-base-control__help' }, __( 'Il nuovo modulo prende titolo e indirizzo dall’evento e si apre in bozza.', 'crescendo' ) ),
			selectedModulo && selectedModulo.status !== 'publish'
				? el( 'p', { style: { color: '#d63638', marginTop: 0 } }, __( 'Il modulo selezionato non è pubblicato: il pulsante non comparirà.', 'crescendo' ) )
				: null,
			el( components.TextControl, {
				label: __( 'Link iscrizione (alternativo)', 'crescendo' ),
				help: __( 'Usato solo se non scegli un modulo.', 'crescendo' ),
				type: 'url',
				value: meta._crescendo_link_iscrizione || '',
				onChange: function ( value ) { update( '_crescendo_link_iscrizione', value ); },
			} ),
			el( components.CheckboxControl, {
				label: __( 'Mostra il pulsante di iscrizione', 'crescendo' ),
				help: __( 'Disattiva per gli eventi senza iscrizione.', 'crescendo' ),
				checked: mostraIscrizione,
				onChange: function ( value ) { update( '_crescendo_mostra_iscrizione', value ? '1' : '0' ); },
			} ),
			el( components.CheckboxControl, {
				label: __( 'Mostra i posti disponibili', 'crescendo' ),
				help: __( 'Richiede un modulo con numero massimo di partecipanti. Es.: «12 disponibili su 30».', 'crescendo' ),
				checked: '1' === String( meta._crescendo_mostra_limite || '' ),
				onChange: function ( value ) { update( '_crescendo_mostra_limite', value ? '1' : '0' ); },
			} ),
			el( components.CheckboxControl, {
				label: __( 'In evidenza', 'crescendo' ),
				help: __( 'Sarà il candidato per il prossimo evento in home.', 'crescendo' ),
				checked: !! meta._crescendo_in_evidenza,
				onChange: function ( value ) { update( '_crescendo_in_evidenza', value ); },
			} )
		);
	}

	plugins.registerPlugin( 'crescendo-evento-panel', { render: EventPanel } );
} )( window.wp.plugins, window.wp.editPost, window.wp.components, window.wp.element, window.wp.coreData, window.wp.i18n, window.wp.blockEditor );
