( function ( blocks, blockEditor, components, element, i18n, data, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useSelect = data.useSelect;

	blocks.registerBlockType( 'crescendo/tutorial', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-tutorial-editor' } );
			var videos = ( attributes.videos || [] ).map( function ( video ) {
				return {
					id: parseInt( video.id, 10 ) || 0,
					titolo: video.titolo || '',
					label: video.label || '',
					descrizione: video.descrizione || '',
				};
			} ).filter( function ( video ) { return video.id > 0; } );
			var editor = data.select( 'core/editor' );
			var postId = editor ? parseInt( editor.getCurrentPostId() || 0, 10 ) : 0;

			var media = useSelect( function ( select ) {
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

			var aggiorna = function ( lista ) {
				setAttributes( { videos: lista } );
			};

			var aggiungi = function ( scelte ) {
				var lista = Array.isArray( scelte ) ? scelte : [ scelte ];
				var next = videos.slice();

				lista.forEach( function ( item ) {
					if ( ! item || ! item.id ) {
						return;
					}

					var esiste = next.some( function ( video ) { return video.id === item.id; } );

					if ( esiste ) {
						return;
					}

					var titolo = item.title && item.title.rendered ? item.title.rendered : ( item.filename || '' );

					next.push( { id: item.id, titolo: titolo, label: '', descrizione: '' } );
				} );

				aggiorna( next );
			};

			var rimuovi = function ( id ) {
				aggiorna( videos.filter( function ( video ) { return video.id !== id; } ) );
			};

			var muovi = function ( indice, direzione ) {
				var target = indice + direzione;

				if ( target < 0 || target >= videos.length ) {
					return;
				}

				var next = videos.slice();
				var voce = next.splice( indice, 1 )[ 0 ];
				next.splice( target, 0, voce );
				aggiorna( next );
			};

			var cambia = function ( indice, chiave, valore ) {
				var next = videos.slice();
				next[ indice ] = Object.assign( {}, next[ indice ], { [ chiave ]: valore } );
				aggiorna( next );
			};

			return el(
				element.Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Contenuto', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo sezione', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Sottotitolo', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Formato video', 'crescendo' ),
							value: attributes.ratio,
							options: [
								{ label: __( '4:5 (verticale, consigliato)', 'crescendo' ), value: '4/5' },
								{ label: __( '9:16 (storie)', 'crescendo' ), value: '9/16' },
								{ label: __( '1:1 (quadrato)', 'crescendo' ), value: '1/1' },
							],
							onChange: function ( value ) { setAttributes( { ratio: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Prendi i video dalla scheda evento', 'crescendo' ),
							help: __( 'Per il template della scheda evento: i video si aggiungono in “Video tutorial”, nel pannello dell’evento.', 'crescendo' ),
							checked: !! attributes.autoEvento,
							onChange: function ( value ) { setAttributes( { autoEvento: value } ); },
						} ),
						! attributes.autoEvento
							? el(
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
											videos.length ? __( 'Aggiungi altri video', 'crescendo' ) : __( 'Scegli i video', 'crescendo' )
										);
									},
								} )
							)
							: null,
						! attributes.autoEvento
							? el(
								'div',
								{ className: 'crescendo-tutorial-editor__list' },
								videos.map( function ( video, indice ) {
									var item = media[ video.id ];

									return el(
										'div',
										{ key: video.id, className: 'crescendo-tutorial-editor__item' },
										el(
											'div',
											{ className: 'crescendo-tutorial-editor__top' },
											el(
												'div',
												{ className: 'crescendo-tutorial-editor__thumb' },
												item ? el( 'video', { src: item.source_url, muted: true, preload: 'metadata' } ) : el( 'span', { 'aria-hidden': 'true' }, '…' )
											),
											el(
												'div',
												{ className: 'crescendo-tutorial-editor__actions' },
												el( components.Button, { variant: 'tertiary', disabled: 0 === indice, onClick: function () { muovi( indice, -1 ); }, label: __( 'Sposta su', 'crescendo' ), showTooltip: true, icon: 'arrow-up-alt2' } ),
												el( components.Button, { variant: 'tertiary', disabled: indice === videos.length - 1, onClick: function () { muovi( indice, 1 ); }, label: __( 'Sposta giù', 'crescendo' ), showTooltip: true, icon: 'arrow-down-alt2' } ),
												el( components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { rimuovi( video.id ); }, label: __( 'Rimuovi video', 'crescendo' ), showTooltip: true, icon: 'no-alt' } )
											)
										),
										el( components.TextControl, {
											label: __( 'Titolo del video', 'crescendo' ),
											hideLabelFromVision: true,
											placeholder: __( 'Titolo del video', 'crescendo' ),
											value: video.titolo,
											onChange: function ( value ) { cambia( indice, 'titolo', value ); },
										} ),
										el( components.TextControl, {
											label: __( 'Etichetta del passaggio (facoltativa)', 'crescendo' ),
											hideLabelFromVision: true,
											placeholder: __( 'Etichetta, es. BASE', 'crescendo' ),
											value: video.label,
											onChange: function ( value ) { cambia( indice, 'label', value ); },
										} )
										,
										el( components.TextareaControl, {
											label: __( 'Descrizione (facoltativa)', 'crescendo' ),
											hideLabelFromVision: true,
											placeholder: __( 'Descrizione breve del video', 'crescendo' ),
											rows: 2,
											value: video.descrizione,
											onChange: function ( value ) { cambia( indice, 'descrizione', value ); },
										} )
									);
								} )
							)
							: null,
						! attributes.autoEvento && ! videos.length
							? el( 'p', { className: 'components-base-control__help' }, __( 'Nessun video scelto.', 'crescendo' ) )
							: null
					)
				),
				el(
					'div',
					blockProps,
					! attributes.autoEvento && 'evento' === data.select( 'core/editor' ).getCurrentPostType()
						? el( components.Notice, { status: 'info', isDismissible: false },
							__( 'Nella scheda evento questa sezione viene mostrata a tutta larghezza dal template, sopra “Altre edizioni”. Qui la vedi nella colonna del testo.', 'crescendo' ) )
						: null,
					el( serverSideRender, {
						block: 'crescendo/tutorial',
						attributes: attributes,
						urlQueryArgs: postId ? { post_id: postId } : {},
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data, window.wp.serverSideRender );
