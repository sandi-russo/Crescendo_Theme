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
	var SIZES = [ 'small', 'medium', 'large', 'large-plus', 'x-large', 'xx-large', 'hero', 'motto', 'data' ];
	var ALIGNS = [
		{ label: __( 'Sinistra', 'crescendo' ), value: 'left' },
		{ label: __( 'Centro', 'crescendo' ), value: 'center' },
		{ label: __( 'Giustificato', 'crescendo' ), value: 'justify' },
		{ label: __( 'Destra', 'crescendo' ), value: 'right' },
	];

	function TypographyControls( props ) {
		return el(
			Fragment,
			null,
			el( components.SelectControl, {
				label: __( 'Colore', 'crescendo' ),
				value: props.attributes[ props.prefix + 'Color' ],
				options: options( COLORS ),
				onChange: function ( value ) {
					var update = {};
					update[ props.prefix + 'Color' ] = value;
					props.setAttributes( update );
				},
			} ),
			el( components.SelectControl, {
				label: __( 'Dimensione', 'crescendo' ),
				value: props.attributes[ props.prefix + 'Size' ],
				options: options( SIZES ),
				onChange: function ( value ) {
					var update = {};
					update[ props.prefix + 'Size' ] = value;
					props.setAttributes( update );
				},
			} )
		);
	}

	blocks.registerBlockType( 'crescendo/aree', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var items = Array.isArray( attributes.items ) ? attributes.items : [];

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-aree alignfull',
				style: { backgroundColor: 'var(--wp--preset--color--' + attributes.background + ')' },
			} );

			function updateItem( index, patch ) {
				var next = items.map( function ( item, i ) {
					return i === index ? Object.assign( {}, item, patch ) : item;
				} );
				setAttributes( { items: next } );
			}

			function removeItem( index ) {
				setAttributes( { items: items.filter( function ( item, i ) { return i !== index; } ) } );
			}

			function addItem() {
				setAttributes( { items: items.concat( [ { name: '', text: '' } ] ) } );
			}

			var introStyle = {
				color: 'var(--wp--preset--color--' + attributes.introColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.introSize + ')',
				textAlign: attributes.introAlign,
			};

			var rows = items.map( function ( item, index ) {
				return el(
					'div',
					{ key: index, className: 'crescendo-aree__item' },

					el( 'span', {
						className: 'crescendo-aree__index',
						style: {
							color: 'var(--wp--preset--color--' + attributes.indexColor + ')',
							fontSize: 'var(--wp--preset--font-size--' + attributes.indexSize + ')',
						},
					}, ( index + 1 < 10 ? '0' : '' ) + ( index + 1 ) ),
					el( 'h3', {
						className: 'crescendo-aree__name',
						style: {
							color: 'var(--wp--preset--color--' + attributes.nameColor + ')',
							fontSize: 'var(--wp--preset--font-size--' + attributes.nameSize + ')',
						},
					}, item.name || __( 'Nome dell\'area', 'crescendo' ) ),
					item.text
						? el( 'p', {
							className: 'crescendo-aree__text',
							style: {
								color: 'var(--wp--preset--color--' + attributes.textColor + ')',
								fontSize: 'var(--wp--preset--font-size--' + attributes.textSize + ')',
								textAlign: attributes.textAlign,
							},
						}, item.text )
						: null
				);
			} );

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Titolo', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Testo del titolo', 'crescendo' ),
							help: __( 'Il titolo grande sopra l’elenco. Vuoto = la sezione parte dall’elenco.', 'crescendo' ),
							value: attributes.title,
							onChange: function ( value ) { setAttributes( { title: value } ); },
						} ),
						el( TypographyControls, { prefix: 'title', attributes: attributes, setAttributes: setAttributes } ),
						el( TypographyControls, { prefix: 'intro', attributes: attributes, setAttributes: setAttributes } ),
						el( components.SelectControl, {
							label: __( 'Allineamento descrizione', 'crescendo' ),
							help: __( 'Come si allinea il testo: a sinistra, al centro, giustificato o a destra.', 'crescendo' ),
							value: attributes.introAlign,
							options: ALIGNS,
							onChange: function ( value ) { setAttributes( { introAlign: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							help: __( 'Colore della fascia dietro la sezione. Vuoto = nessuno sfondo.', 'crescendo' ),
							value: attributes.background,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { background: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Aree', 'crescendo' ), initialOpen: true },
						items.map( function ( item, index ) {
							return el(
								'div',
								{ key: index, style: { borderTop: '1px solid #ddd', paddingTop: '12px', marginTop: '12px' } },
								el( components.TextControl, {
									label: __( 'Nome ', 'crescendo' ) + ( index + 1 ),
									value: item.name || '',
									onChange: function ( value ) { updateItem( index, { name: value } ); },
								} ),
								el( components.TextareaControl, {
									label: __( 'Descrizione ', 'crescendo' ) + ( index + 1 ),
									value: item.text || '',
									onChange: function ( value ) { updateItem( index, { text: value } ); },
								} ),
								el(
									components.Button,
									{ variant: 'link', isDestructive: true, onClick: function () { removeItem( index ); } },
									__( 'Rimuovi questa area', 'crescendo' )
								)
							);
						} ),
						el(
							components.Button,
							{ variant: 'secondary', onClick: addItem, style: { marginTop: '12px' } },
							__( '+ Aggiungi area', 'crescendo' )
						)
					),
					el(
						components.PanelBody,
						{ title: __( 'Stile', 'crescendo' ), initialOpen: false },
						el( TypographyControls, { prefix: 'index', attributes: attributes, setAttributes: setAttributes } ),
						el( TypographyControls, { prefix: 'name', attributes: attributes, setAttributes: setAttributes } ),
						el( TypographyControls, { prefix: 'text', attributes: attributes, setAttributes: setAttributes } ),
						el( components.SelectControl, {
							label: __( 'Allineamento descrizione', 'crescendo' ),
							value: attributes.textAlign,
							options: ALIGNS,
							onChange: function ( value ) { setAttributes( { textAlign: value } ); },
						} ),
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-aree__inner' },
						attributes.title
							? el( 'h2', {
								className: 'crescendo-aree__title',
								style: {
									color: 'var(--wp--preset--color--' + attributes.titleColor + ')',
									fontSize: 'var(--wp--preset--font-size--' + attributes.titleSize + ')',
									textAlign: attributes.titleAlign,
								},
							}, attributes.title )
							: null,
						el( blockEditor.RichText, {
							tagName: 'p',
							className: 'crescendo-aree__intro',
							style: introStyle,
							value: attributes.intro,
							placeholder: __( 'Descrizione della sezione', 'crescendo' ),
							onChange: function ( value ) { setAttributes( { intro: value } ); },
						} ),
						el( 'div', { className: 'crescendo-aree__list' }, rows )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
