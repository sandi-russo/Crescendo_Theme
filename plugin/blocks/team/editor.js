( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'soft-peach', 'midnight-navy' ];
	var SIZES = [ 'small', 'medium', 'large', 'large-plus', 'x-large', 'xx-large' ];

	var ServerSideRender = window.wp.serverSideRender;

	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	blocks.registerBlockType( 'crescendo/team', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-team-editor' } );

			return el(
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
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Descrizione', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Quanti membri', 'crescendo' ),
							help: __( '0 = tutti. In home di solito sono 4. La pagina Team mostra sempre tutti, anche se qui c\'è un numero.', 'crescendo' ),
							type: 'number',
							min: 0,
							value: String( attributes.numero ),
							onChange: function ( value ) {
								setAttributes( { numero: Math.max( 0, parseInt( value, 10 ) || 0 ) } );
							},
						} ),
						el( components.SelectControl, {
							label: __( 'Chi mostrare', 'crescendo' ),
							help: __( 'Con "Solo i preferiti" compaiono i membri con la spunta "In evidenza in home".', 'crescendo' ),
							value: attributes.selezione,
							options: [
								{ label: __( 'I primi, per ordine', 'crescendo' ), value: 'automatica' },
								{ label: __( 'Solo i preferiti', 'crescendo' ), value: 'preferiti' },
							],
							onChange: function ( value ) { setAttributes( { selezione: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Mostra i social', 'crescendo' ),
							help: __( 'Aggiunge le icone social sotto il nome, per chi le ha compilate in Crescendo → Team.', 'crescendo' ),
							checked: !! attributes.social,
							onChange: function ( value ) { setAttributes( { social: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Stile', 'crescendo' ), initialOpen: false },
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							value: attributes.sfondo,
							options: [ { label: __( 'Nessuno', 'crescendo' ), value: '' } ].concat( options( COLORS ) ),
							onChange: function ( value ) { setAttributes( { sfondo: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore titolo', 'crescendo' ),
							value: attributes.titoloColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { titoloColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione titolo', 'crescendo' ),
							help: __( 'Da piccola a molto grande. Il valore predefinito è quello del tema.', 'crescendo' ),
							value: attributes.titoloSize,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { titoloSize: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore testo', 'crescendo' ),
							value: attributes.testoColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { testoColor: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione testo', 'crescendo' ),
							help: __( 'Da piccola a molto grande. Il valore predefinito è quello del tema.', 'crescendo' ),
							value: attributes.testoSize,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { testoSize: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( ServerSideRender, {
						block: 'crescendo/team',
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
