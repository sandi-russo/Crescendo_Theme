( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var RichText = blockEditor.RichText;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/faq', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();
			var items = Array.isArray( attributes.items ) ? attributes.items : [];

			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			function aggiorna( indice, campo, valore ) {
				var nuovi = items.map( function ( item, i ) {
					if ( i !== indice ) {
						return item;
					}

					var copia = { domanda: item.domanda || '', risposta: item.risposta || '' };
					copia[ campo ] = valore;
					return copia;
				} );

				setAttributes( { items: nuovi } );
			}

			function aggiungi() {
				setAttributes( { items: items.concat( [ { domanda: '', risposta: '' } ] ) } );
			}

			function rimuovi( indice ) {
				setAttributes( {
					items: items.filter( function ( item, i ) { return i !== indice; } ),
				} );
			}

			return el(
				'div',
				blockProps,
				el(
					Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Intestazione', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo', 'crescendo' ),
							help: __( 'Compare sopra l’elenco. Vuoto = nessun titolo.', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Frase introduttiva', 'crescendo' ),
							help: __( 'Una riga sotto il titolo. Vuota = non compare.', 'crescendo' ),
							value: attributes.intro,
							onChange: function ( value ) { setAttributes( { intro: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							help: __( 'Il fondo della fascia dietro le domande.', 'crescendo' ),
							value: attributes.sfondo,
							options: [
								{ label: 'Off-white', value: 'off-white' },
								{ label: 'Pesca', value: 'soft-peach' },
								{ label: 'Bianco', value: 'pure-white' },
							],
							onChange: function ( value ) { setAttributes( { sfondo: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Domande', 'crescendo' ), initialOpen: true },
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'Ogni domanda è una riga da aprire. L’ordine è quello qui sotto.', 'crescendo' )
						),
						items.map( function ( item, indice ) {
							return el(
								components.PanelBody,
								{
									key: indice,
									title: __( 'Domanda ', 'crescendo' ) + ( indice + 1 ) + ( item.domanda ? ': ' + item.domanda.slice( 0, 28 ) : '' ),
									initialOpen: false,
								},
								el( components.TextControl, {
									label: __( 'Domanda', 'crescendo' ),
									value: item.domanda || '',
									onChange: function ( value ) { aggiorna( indice, 'domanda', value ); },
								} ),
								el(
									components.BaseControl,
									{
										label: __( 'Risposta', 'crescendo' ),
										help: __( 'Scrivi *grassetto* e _corsivo_: si trasformano da soli. Va bene anche la barra sopra il testo.', 'crescendo' ),
									},
									el( RichText, {
										placeholder: __( 'Risposta. Es. Scrivici da *Contattaci*.', 'crescendo' ),
										allowedFormats: [ 'core/bold', 'core/italic' ],
										value: item.risposta || '',
										onChange: function ( value ) { aggiorna( indice, 'risposta', value ); },
									} )
								),
								el( components.Button, {
									isDestructive: true,
									variant: 'secondary',
									onClick: function () { rimuovi( indice ); },
								}, __( 'Rimuovi questa domanda', 'crescendo' ) )
							);
						} ),
						el( components.Button, {
							variant: 'primary',
							onClick: aggiungi,
						}, __( 'Aggiungi domanda', 'crescendo' ) )
					)
				),
				el( serverSideRender, {
					block: 'crescendo/faq',
					attributes: attributes,
					urlQueryArgs: postId ? { post_id: postId } : {},
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
