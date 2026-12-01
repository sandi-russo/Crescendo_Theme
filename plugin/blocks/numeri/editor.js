( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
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
	var ALIGNS = [
		{ label: __( 'Sinistra', 'crescendo' ), value: 'left' },
		{ label: __( 'Centro', 'crescendo' ), value: 'center' },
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
			} ),
			el( components.SelectControl, {
				label: __( 'Allineamento', 'crescendo' ),
				help: __( 'Come allineare numero ed etichetta dentro la loro colonna.', 'crescendo' ),
				value: props.attributes[ props.prefix + 'Align' ],
				options: ALIGNS,
				onChange: function ( value ) {
					var update = {};
					update[ props.prefix + 'Align' ] = value;
					props.setAttributes( update );
				},
			} )
		);
	}

	blocks.registerBlockType( 'crescendo/numeri', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-numeri alignfull',
				style: { backgroundColor: 'var(--wp--preset--color--' + attributes.background + ')' },
			} );

			var titleStyle = {
				color: 'var(--wp--preset--color--' + attributes.titleColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.titleSize + ')',
				textAlign: attributes.titleAlign,
			};

			var numbers = [ 1, 2, 3 ].map( function ( index ) {
				return el(
					'div',
					{ key: index, className: 'crescendo-numeri__item' },
					el(
						'span',
						{
							className: 'crescendo-numeri__value',
							style: {
								color: 'var(--wp--preset--color--' + attributes.numberColor + ')',
								fontSize: 'var(--wp--preset--font-size--' + attributes.numberSize + ')',
							},
						},
						attributes[ 'value' + index ] || '—'
					),
					el(
						'span',
						{
							className: 'crescendo-numeri__label',
							style: {
								color: 'var(--wp--preset--color--' + attributes.labelColor + ')',
								fontSize: 'var(--wp--preset--font-size--' + attributes.labelSize + ')',
							},
						},
						attributes[ 'label' + index ] || __( 'etichetta', 'crescendo' )
					)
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
							help: __( 'Il titolo sopra i numeri. Vuoto = solo i numeri.', 'crescendo' ),
							value: attributes.title,
							onChange: function ( value ) { setAttributes( { title: value } ); },
						} ),
						el( TypographyControls, { prefix: 'title', attributes: attributes, setAttributes: setAttributes } ),
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							help: __( 'Colore della fascia dietro i numeri. Vuoto = nessuno sfondo.', 'crescendo' ),
							value: attributes.background,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { background: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colonne', 'crescendo' ),
							help: __( 'Quanti numeri per riga su schermo grande. Su telefono vanno sempre in colonna.', 'crescendo' ),
							value: attributes.columns,
							options: [ { label: '2', value: '2' }, { label: '3', value: '3' } ],
							onChange: function ( value ) { setAttributes( { columns: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Numeri', 'crescendo' ), initialOpen: true },
						[ 1, 2, 3 ].map( function ( index ) {
							return el(
								'div',
								{ key: index, style: { borderTop: '1px solid #ddd', paddingTop: '12px', marginTop: '12px' } },
								el( components.TextControl, {
									label: __( 'Numero ', 'crescendo' ) + index,
									value: attributes[ 'value' + index ],
									onChange: function ( value ) {
										var update = {};
										update[ 'value' + index ] = value;
										setAttributes( update );
									},
								} ),
								el( components.TextControl, {
									label: __( 'Etichetta ', 'crescendo' ) + index,
									value: attributes[ 'label' + index ],
									onChange: function ( value ) {
										var update = {};
										update[ 'label' + index ] = value;
										setAttributes( update );
									},
								} )
							);
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Stile dei numeri', 'crescendo' ), initialOpen: false },
						el( TypographyControls, { prefix: 'number', attributes: attributes, setAttributes: setAttributes } ),
						el( TypographyControls, { prefix: 'label', attributes: attributes, setAttributes: setAttributes } )
					)
				),
				el( 'div', blockProps,
					el( serverSideRender, {
						block: 'crescendo/numeri',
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
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
