( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var ServerSideRender = window.wp.serverSideRender;

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'soft-peach', 'midnight-navy', 'podcast-orange', 'podcast-black' ];
	var SIZES = [ 'small', 'medium', 'large', 'large-plus', 'x-large', 'xx-large', 'hero', 'motto', 'data' ];

	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	blocks.registerBlockType( 'crescendo/onboard', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var settingsLinks = window.crescendoOnboardLinks || {};

			var blockProps = blockEditor.useBlockProps();

			var titleStyle = {
				color: 'var(--wp--preset--color--' + attributes.titleColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.titleSize + ')',
				lineHeight: 1.1,
			};

			var textStyle = {
				color: 'var(--wp--preset--color--' + attributes.textColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.textSize + ')',
			};

			var bodyStyle = {
				color: 'var(--wp--preset--color--' + attributes.bodyColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.textSize + ')',
			};

			var bodyColorStyle = {
				color: 'var(--wp--preset--color--' + attributes.bodyColor + ')',
			};

			var description = attributes.description || ( attributes.lines || [] ).join( '\n' );

			var spotify = attributes.spotifyUrl || settingsLinks.spotify || '';
			var youtube = attributes.youtubeUrl || settingsLinks.youtube || '';
			var episodeNumber = String( attributes.episodeNumber || '' ).replace( /^\s*(?:ep\.?|episodio)\s*/i, '' );

			var hasEpisode = attributes.episodeTitle || spotify || youtube;
			var hasMeta = episodeNumber || attributes.episodeMeta;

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
						{ title: __( 'Contenuto', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo sezione', 'crescendo' ),
							value: attributes.title,
							onChange: function ( value ) { setAttributes( { title: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Descrizione', 'crescendo' ),
							help: __( 'Una frase, come nelle altre sezioni della home.', 'crescendo' ),
							value: description,
							onChange: function ( value ) {
								setAttributes( { description: value, lines: [] } );
							},
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Ultima puntata', 'crescendo' ), initialOpen: true },
						el( components.ToggleControl, {
							label: __( 'Prendi l’ultima puntata da YouTube', 'crescendo' ),
							help: __( 'Con l’automatico attivo i campi vuoti si riempiono con l’ultima uscita del canale. Se scrivi un valore, quello vince.', 'crescendo' ),
							checked: attributes.autoEpisode !== false,
							onChange: function ( value ) { setAttributes( { autoEpisode: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Numero puntata', 'crescendo' ),
							value: attributes.episodeNumber,
							onChange: function ( value ) { setAttributes( { episodeNumber: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Titolo puntata', 'crescendo' ),
							value: attributes.episodeTitle,
							onChange: function ( value ) { setAttributes( { episodeTitle: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Link puntata', 'crescendo' ),
							type: 'url',
							value: attributes.episodeUrl,
							onChange: function ( value ) { setAttributes( { episodeUrl: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Data', 'crescendo' ),
							value: attributes.episodeMeta,
							onChange: function ( value ) { setAttributes( { episodeMeta: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Copertina puntata (URL)', 'crescendo' ),
							help: __( 'Con l’automatico attivo arriva da YouTube.', 'crescendo' ),
							type: 'url',
							value: attributes.episodeCover,
							onChange: function ( value ) { setAttributes( { episodeCover: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Descrizione puntata', 'crescendo' ),
							value: attributes.episodeDesc,
							onChange: function ( value ) { setAttributes( { episodeDesc: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Pulsanti', 'crescendo' ), initialOpen: false },
						el( components.TextControl, {
							label: __( 'Link Spotify', 'crescendo' ),
							help: __( 'Se vuoto vale il link impostato in Crescendo → Dati associazione.', 'crescendo' ),
							type: 'url',
							value: attributes.spotifyUrl,
							onChange: function ( value ) { setAttributes( { spotifyUrl: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Link YouTube', 'crescendo' ),
							help: __( 'Se vuoto vale il canale impostato in Crescendo → Dati associazione.', 'crescendo' ),
							type: 'url',
							value: attributes.youtubeUrl,
							onChange: function ( value ) { setAttributes( { youtubeUrl: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Testo del pulsante Spotify', 'crescendo' ),
							value: attributes.spotifyCta,
							onChange: function ( value ) { setAttributes( { spotifyCta: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Testo del pulsante YouTube', 'crescendo' ),
							value: attributes.youtubeCta,
							onChange: function ( value ) { setAttributes( { youtubeCta: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Stile', 'crescendo' ), initialOpen: false },
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							value: attributes.background,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { background: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore titolo', 'crescendo' ),
							value: attributes.titleColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { titleColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione titolo', 'crescendo' ),
							help: __( 'Grandezza del titolo della sezione.', 'crescendo' ),
							value: attributes.titleSize,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { titleSize: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore testo', 'crescendo' ),
							value: attributes.textColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { textColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore testi secondari e data', 'crescendo' ),
							value: attributes.bodyColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { bodyColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione testo', 'crescendo' ),
							help: __( 'Grandezza del testo.', 'crescendo' ),
							value: attributes.textSize,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { textSize: value } ); },
						} )
					)
				),
				el( ServerSideRender, {
					block: 'crescendo/onboard',
					attributes: attributes,
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
