( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/indice-podcast', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-podcast-editor' } );

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Podcast', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							help: __( 'Facoltativo: la pagina ha già il titolo nell’intestazione.', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Quante puntate mostrare', 'crescendo' ),
							help: __( 'Numero di puntate nell’elenco.', 'crescendo' ),
							type: 'number',
							value: String( attributes.perPage ),
							onChange: function ( value ) {
								setAttributes( { perPage: Math.max( 1, Math.min( 50, parseInt( value, 10 ) || 24 ) ) } );
							},
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Presentazione', 'crescendo' ), initialOpen: true },
						el( components.TextareaControl, {
							label: __( 'Testo di presentazione', 'crescendo' ),
							help: __( 'Compare sopra il contenitore nero, a sinistra. Svuotalo per nasconderlo.', 'crescendo' ),
							rows: 6,
							value: attributes.introTesto,
							onChange: function ( value ) { setAttributes( { introTesto: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Etichetta del primo dato', 'crescendo' ),
							help: __( 'Il numero è calcolato dalle puntate pubblicate.', 'crescendo' ),
							value: attributes.statUnoTesto,
							onChange: function ( value ) { setAttributes( { statUnoTesto: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Secondo dato', 'crescendo' ),
							value: attributes.statDueNumero,
							onChange: function ( value ) { setAttributes( { statDueNumero: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Etichetta del secondo dato', 'crescendo' ),
							value: attributes.statDueTesto,
							onChange: function ( value ) { setAttributes( { statDueTesto: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Etichetta della card', 'crescendo' ),
							help: __( 'Compare sopra i due dati, nella card bianca.', 'crescendo' ),
							value: attributes.cardEyebrow,
							onChange: function ( value ) { setAttributes( { cardEyebrow: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Etichetta dell’episodio in primo piano', 'crescendo' ),
							value: attributes.featuredLabel,
							onChange: function ( value ) { setAttributes( { featuredLabel: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Pulsante Canale YouTube', 'crescendo' ),
							value: attributes.cardYoutubeCta,
							onChange: function ( value ) { setAttributes( { cardYoutubeCta: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Pulsante Seguici su Spotify', 'crescendo' ),
							value: attributes.cardSpotifyCta,
							onChange: function ( value ) { setAttributes( { cardSpotifyCta: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Pulsanti', 'crescendo' ), initialOpen: false },
						el( components.TextControl, {
							label: __( 'Testo del pulsante YouTube', 'crescendo' ),
							value: attributes.youtubeCta,
							onChange: function ( value ) { setAttributes( { youtubeCta: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Riga di Spotify', 'crescendo' ),
							help: __( 'Compare sopra il pulsante Spotify in fondo all’elenco.', 'crescendo' ),
							value: attributes.spotifyTesto,
							onChange: function ( value ) { setAttributes( { spotifyTesto: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Testo del pulsante Spotify', 'crescendo' ),
							value: attributes.spotifyCta,
							onChange: function ( value ) { setAttributes( { spotifyCta: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'crescendo/indice-podcast',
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
