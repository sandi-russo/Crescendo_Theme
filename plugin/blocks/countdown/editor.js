( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/countdown', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-countdown alignfull',
			} );

			var units = [
				[ __( 'Giorni', 'crescendo' ), '00' ],
				[ __( 'Ore', 'crescendo' ), '00' ],
				[ __( 'Minuti', 'crescendo' ), '00' ],
				[ __( 'Secondi', 'crescendo' ), '00' ]
			];

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Countdown', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Data e ora', 'crescendo' ),
							type: 'datetime-local',
							value: attributes.target,
							onChange: function ( value ) { setAttributes( { target: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Testo sopra', 'crescendo' ),
							help: __( 'Compare sopra il conto alla rovescia.', 'crescendo' ),
							value: attributes.label,
							onChange: function ( value ) { setAttributes( { label: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Testo a evento iniziato', 'crescendo' ),
							help: __( 'Sostituisce il contatore quando l’evento è iniziato.', 'crescendo' ),
							value: attributes.finished,
							onChange: function ( value ) { setAttributes( { finished: value } ); },
						} ),
						attributes.target
							? null
							: el( 'p', { className: 'components-base-control__help' }, __( 'Scegli una data per vedere il conto alla rovescia nel sito.', 'crescendo' ) )
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-countdown__inner' },
						attributes.label ? el( 'p', { className: 'crescendo-countdown__label' }, attributes.label ) : null,
						el(
							'div',
							{ className: 'crescendo-countdown__grid' },
							units.map( function ( unit ) {
								return el(
									'div',
									{ key: unit[ 0 ], className: 'crescendo-countdown__unit' },
									el( 'span', { className: 'crescendo-countdown__value' }, unit[ 1 ] ),
									el( 'span', { className: 'crescendo-countdown__name' }, unit[ 0 ] )
								);
							} )
						),
						attributes.target
							? el( 'p', { className: 'crescendo-countdown__date' }, attributes.target.replace( 'T', ' · ' ) )
							: null
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
