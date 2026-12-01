( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'soft-peach', 'midnight-navy' ];
	var SIZES = [ 'small', 'medium', 'large', 'large-plus', 'x-large', 'xx-large', 'hero', 'motto', 'data' ];
	var ALIGNS = [
		{ label: __( 'Sinistra', 'crescendo' ), value: 'left' },
		{ label: __( 'Centro', 'crescendo' ), value: 'center' },
	];

	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	var ServerSideRender = window.wp.serverSideRender;

	blocks.registerBlockType( 'crescendo/indice-eventi', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-indice-editor' } );

			var titleStyle = {
				color: 'var(--wp--preset--color--' + attributes.titoloColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.titoloSize + ')',
				textAlign: attributes.titoloAlign,
			};

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Eventi', 'crescendo' ), initialOpen: true },
						el( components.SelectControl, {
							label: __( 'Quali eventi', 'crescendo' ),
							help: __( 'Prossimi, conclusi o tutti.', 'crescendo' ),
							value: attributes.stato,
							options: [
								{ label: __( 'Prossimi', 'crescendo' ), value: 'prossimi' },
								{ label: __( 'Conclusi', 'crescendo' ), value: 'conclusi' },
								{ label: __( 'Tutti', 'crescendo' ), value: 'tutti' },
							],
							onChange: function ( value ) { setAttributes( { stato: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Quanti eventi mostrare', 'crescendo' ),
							help: __( 'Numero massimo di schede.', 'crescendo' ),
							type: 'number',
							value: String( attributes.perPage ),
							onChange: function ( value ) { setAttributes( { perPage: Math.max( 1, Math.min( 24, parseInt( value, 10 ) || 6 ) ) } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Prima gli eventi in evidenza', 'crescendo' ),
							help: __( 'Mette in testa gli eventi segnati come in evidenza.', 'crescendo' ),
							checked: !! attributes.prioritaEvidenza,
							onChange: function ( value ) { setAttributes( { prioritaEvidenza: value } ); },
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
						el( components.SelectControl, {
							label: __( 'Card per riga', 'crescendo' ),
							help: __( 'Quante schede per riga su schermo grande.', 'crescendo' ),
							value: String( attributes.cards ),
							options: [
								{ label: '2', value: '2' },
								{ label: '3', value: '3' },
								{ label: '4', value: '4' },
							],
							onChange: function ( value ) { setAttributes( { cards: parseInt( value, 10 ) } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Mostra le frecce', 'crescendo' ),
							help: __( 'Frecce per scorrere il carosello, usabili anche da tastiera.', 'crescendo' ),
							checked: !! attributes.frecce,
							onChange: function ( value ) { setAttributes( { frecce: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Filtri per area', 'crescendo' ),
							help: __( 'Aggiunge i pulsanti Tutti, Sport, Cultura… sopra la griglia. Funziona con il formato griglia.', 'crescendo' ),
							checked: !! attributes.filtri,
							onChange: function ( value ) { setAttributes( { filtri: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Titolo e sfondo', 'crescendo' ), initialOpen: false },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Breve descrizione', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore descrizione', 'crescendo' ),
							value: attributes.descrizioneColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { descrizioneColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione descrizione', 'crescendo' ),
							help: __( 'Grandezza del testo introduttivo.', 'crescendo' ),
							value: attributes.descrizioneSize,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { descrizioneSize: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore titolo', 'crescendo' ),
							value: attributes.titoloColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { titoloColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione titolo', 'crescendo' ),
							help: __( 'Grandezza del titolo. Il valore predefinito è quello del tema.', 'crescendo' ),
							value: attributes.titoloSize,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { titoloSize: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Allineamento titolo', 'crescendo' ),
							help: __( 'Come allineare il titolo della sezione.', 'crescendo' ),
							value: attributes.titoloAlign,
							options: ALIGNS,
							onChange: function ( value ) { setAttributes( { titoloAlign: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore di sfondo sezione', 'crescendo' ),
							value: attributes.sfondo,
							options: [ { label: __( 'Nessuno', 'crescendo' ), value: '' } ].concat( options( COLORS ) ),
							onChange: function ( value ) { setAttributes( { sfondo: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'crescendo/indice-eventi',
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
