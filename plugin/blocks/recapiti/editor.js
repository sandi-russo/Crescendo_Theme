( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var COLORS = [ 'pure-white', 'off-white', 'soft-peach' ];
	var ServerSideRender = window.wp.serverSideRender;

	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	blocks.registerBlockType( 'crescendo/recapiti', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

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
							label: __( 'Titolo', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Testo introduttivo', 'crescendo' ),
							value: attributes.testo,
							onChange: function ( value ) { setAttributes( { testo: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Email', 'crescendo' ),
							help: __( 'Se vuoto vale l’email di Crescendo → Dati associazione.', 'crescendo' ),
							type: 'email',
							value: attributes.email,
							onChange: function ( value ) { setAttributes( { email: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Indirizzo', 'crescendo' ),
							help: __( 'Se vuoto vale l’indirizzo di Crescendo → Dati associazione.', 'crescendo' ),
							value: attributes.indirizzo,
							onChange: function ( value ) { setAttributes( { indirizzo: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Mostra i social', 'crescendo' ),
							help: __( 'Instagram, TikTok, YouTube e Spotify arrivano da Dati associazione.', 'crescendo' ),
							checked: !! attributes.social,
							onChange: function ( value ) { setAttributes( { social: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Mostra l’indirizzo', 'crescendo' ),
							help: __( 'Se vuoto vale l’indirizzo di Crescendo → Dati associazione.', 'crescendo' ),
							checked: attributes.mostraIndirizzo !== false,
							onChange: function ( value ) { setAttributes( { mostraIndirizzo: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Stile', 'crescendo' ), initialOpen: false },
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							help: __( 'Colore della scheda.', 'crescendo' ),
							value: attributes.sfondo,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { sfondo: value } ); },
						} )
					)
				),
				el( ServerSideRender, {
					block: 'crescendo/recapiti',
					attributes: attributes,
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
