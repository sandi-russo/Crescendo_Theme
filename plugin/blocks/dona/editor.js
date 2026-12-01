( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'soft-peach', 'midnight-navy' ];


	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	blocks.registerBlockType( 'crescendo/dona', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var data = window.crescendoDonaData || {};

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-dona alignfull',
				style: {
					'--crescendo-dona-bg': 'var(--wp--preset--color--' + attributes.background + ')',
					backgroundColor: 'var(--wp--preset--color--' + attributes.background + ')',
				},
			} );

			var titleStyle = { color: 'var(--wp--preset--color--' + attributes.titleColor + ')' };
			var textStyle = { color: 'var(--wp--preset--color--' + attributes.textColor + ')' };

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
							label: __( 'Riga sopra', 'crescendo' ),
							help: __( 'La scritta piccola sopra il titolo, per esempio “Sostieni Crescendo APS”.', 'crescendo' ),
							value: attributes.eyebrow,
							onChange: function ( value ) { setAttributes( { eyebrow: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Titolo', 'crescendo' ),
							value: attributes.title,
							onChange: function ( value ) { setAttributes( { title: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Frase sotto il titolo', 'crescendo' ),
							help: __( 'Una riga di spiegazione sotto il titolo.', 'crescendo' ),
							value: attributes.note,
							onChange: function ( value ) { setAttributes( { note: value } ); },
						} ),
						el( 'p', { className: 'components-base-control__help' },
							__( 'Intestatario e CF arrivano da Crescendo → Dati associazione.', 'crescendo' )
						)
					),
					el(
						components.PanelBody,
						{ title: __( 'Colori', 'crescendo' ), initialOpen: false },
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							help: __( 'Di solito il rosso Crescendo. Scegli un colore scuro per far risaltare il testo chiaro.', 'crescendo' ),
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
							label: __( 'Colore testo', 'crescendo' ),
							value: attributes.textColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { textColor: value } ); },
						} )
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-dona__inner' },
						data.logo
							? el( 'div', { className: 'crescendo-dona__mark' }, el( 'img', { src: data.logo, alt: '' } ) )
							: null,
						el(
							'div',
							{ className: 'crescendo-dona__content', style: textStyle },
							attributes.eyebrow ? el( 'p', { className: 'crescendo-dona__eyebrow' }, attributes.eyebrow ) : null,
							el(
								'h2',
								{ className: 'crescendo-dona__title', style: titleStyle },
								el( 'span', null, attributes.title ),
								el( 'span', { className: 'crescendo-dona__heart-slot', style: { display: 'contents' }, dangerouslySetInnerHTML: { __html: data.heart || '' } } )
							),
							attributes.note ? el( 'p', { className: 'crescendo-dona__note' }, attributes.note ) : null,
							el(
								'div',
								{ className: 'crescendo-dona__fiscal' },
								el(
									'div',
									{ className: 'crescendo-dona__fiscal-info' },
									el(
										'span',
										{ className: 'crescendo-dona__fiscal-label' },
										__( 'Codice fiscale', 'crescendo' ) + ( data.intestatario ? ' · ' + data.intestatario : '' )
									),
									data.cf ? el( 'span', { className: 'crescendo-dona__fiscal-code' }, data.cf ) : null
								),
								data.cf ? el( 'span', { className: 'crescendo-dona__copy' }, __( 'Copia CF', 'crescendo' ) ) : null
							)
						)
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
