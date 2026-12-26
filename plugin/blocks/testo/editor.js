( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'soft-peach', 'midnight-navy' ];
	var SIZES = [ 'small', 'medium', 'large', 'x-large', 'xx-large', 'hero', 'motto', 'data' ];
	var FAMILIES = [
		{ label: __( 'Poppins (testo)', 'crescendo' ), value: 'poppins' },
		{ label: __( 'Anton (titoli)', 'crescendo' ), value: 'anton' },
		{ label: __( 'Ereditato', 'crescendo' ), value: '' },
	];
	var ALIGNS = [
		{ label: __( 'Sinistra', 'crescendo' ), value: 'left' },
		{ label: __( 'Centro', 'crescendo' ), value: 'center' },
		{ label: __( 'Giustificato', 'crescendo' ), value: 'justify' },
		{ label: __( 'Destra', 'crescendo' ), value: 'right' },
	];
	var SPACES = [
		{ label: __( 'Nessuno', 'crescendo' ), value: '0' },
		{ label: '8 px', value: '20' },
		{ label: '16 px', value: '30' },
		{ label: '24 px', value: '40' },
		{ label: '40 px', value: '50' },
		{ label: '64 px', value: '60' },
	];
	var WIDTHS = [
		{ label: __( 'Colonna (1100px)', 'crescendo' ), value: 'content' },
		{ label: __( 'Largo (1100px)', 'crescendo' ), value: 'wide' },
		{ label: __( 'Tutta la larghezza', 'crescendo' ), value: 'full' },
	];
	var TAGS = [
		{ label: __( 'Paragrafo', 'crescendo' ), value: 'p' },
		{ label: 'H1', value: 'h1' },
		{ label: 'H2', value: 'h2' },
		{ label: 'H3', value: 'h3' },
		{ label: 'H4', value: 'h4' },
		{ label: 'H5', value: 'h5' },
		{ label: __( 'Citazione', 'crescendo' ), value: 'blockquote' },
	];

	blocks.registerBlockType( 'crescendo/testo', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-testo' } );

			var widthMap = {
				content: 'var(--wp--style--global--content-size, 68.75rem)',
				wide: 'var(--wp--style--global--wide-size, 68.75rem)',
				full: '100%',
			};

			var style = {
				color: 'var(--wp--preset--color--' + attributes.color + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.size + ')',
				lineHeight: attributes.lineHeight,
				textAlign: attributes.textAlign,
				textIndent: attributes.indent + 'px',
				marginBottom: attributes.spaceBelow === '0' ? 0 : 'var(--wp--preset--spacing--' + attributes.spaceBelow + ')',
				maxWidth: widthMap[ attributes.maxWidth ] || widthMap.content,
			};

			if ( attributes.fontFamily ) {
				style.fontFamily = 'var(--wp--preset--font-family--' + attributes.fontFamily + ')';
			}

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Testo', 'crescendo' ), initialOpen: true },
						el( components.SelectControl, {
							label: __( 'Tipo di elemento', 'crescendo' ),
							help: __( 'Paragrafo, citazione o titolo.', 'crescendo' ),
							value: attributes.tag,
							options: TAGS,
							onChange: function ( value ) { setAttributes( { tag: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Font', 'crescendo' ),
							help: __( 'Anton per i titoli, Poppins per il testo. Ereditato usa quello del tema.', 'crescendo' ),
							value: attributes.fontFamily,
							options: FAMILIES,
							onChange: function ( value ) { setAttributes( { fontFamily: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore', 'crescendo' ),
							value: attributes.color,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { color: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Dimensione', 'crescendo' ),
							help: __( 'Grandezza del testo.', 'crescendo' ),
							value: attributes.size,
							options: options( SIZES ),
							onChange: function ( value ) { setAttributes( { size: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Allineamento', 'crescendo' ),
							help: __( 'Come allineare il testo.', 'crescendo' ),
							value: attributes.textAlign,
							options: ALIGNS,
							onChange: function ( value ) { setAttributes( { textAlign: value } ); },
						} ),
						el( components.RangeControl, {
							label: __( 'Interlinea', 'crescendo' ),
							help: __( 'Spazio tra le righe.', 'crescendo' ),
							value: parseFloat( attributes.lineHeight ),
							min: 1,
							max: 2,
							step: 0.05,
							onChange: function ( value ) { setAttributes( { lineHeight: String( value ) } ); },
						} ),
						el( components.RangeControl, {
							label: __( 'Rientro prima riga (px)', 'crescendo' ),
							help: __( 'Spazio all’inizio della prima riga. 0 = nessun rientro.', 'crescendo' ),
							value: attributes.indent,
							min: 0,
							max: 96,
							step: 8,
							onChange: function ( value ) { setAttributes( { indent: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Spazio sotto', 'crescendo' ),
							help: __( 'Distanza dal blocco successivo.', 'crescendo' ),
							value: attributes.spaceBelow,
							options: SPACES,
							onChange: function ( value ) { setAttributes( { spaceBelow: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Larghezza massima', 'crescendo' ),
							help: __( 'Colonna e Largo condividono la larghezza del sito (1100 px); Tutta la larghezza esce dalla colonna.', 'crescendo' ),
							value: attributes.maxWidth,
							options: WIDTHS,
							onChange: function ( value ) { setAttributes( { maxWidth: value } ); },
						} )
					)
				),
				el(
					'div',
					blockProps,
					el( blockEditor.RichText, {
						tagName: attributes.tag,
						className: 'crescendo-testo__content',
						style: style,
						value: attributes.content,
						placeholder: __( 'Scrivi il testo…', 'crescendo' ),
						onChange: function ( value ) { setAttributes( { content: value } ); },
					} )
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
