( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/info-evento', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var auto = attributes.auto !== false;

			// Il renderer del server deve sapere quale pagina sta mostrando:
			// senza, i dati dell'edizione corrente non arrivano.
			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			var blockProps = blockEditor.useBlockProps();

			var field = function ( key, label, help ) {
				return el( components.TextControl, {
					label: label,
					help: help,
					value: attributes[ key ],
					onChange: function ( value ) { setAttributes( { [ key ]: value } ); },
				} );
			};

			var rows = auto ? [] : [
				[ 'Data', attributes.data ],
				[ 'Luogo', attributes.luogo ],
				[ 'Quota', attributes.quota ]
			].filter( function ( row ) { return row[ 1 ]; } );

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
						{ title: __( 'Dettagli evento', 'crescendo' ), initialOpen: true },
						el( components.CheckboxControl, {
							label: __( 'Usa l\'edizione corrente della pagina', 'crescendo' ),
					help: __( 'Prende in automatico l’edizione dell’anno in corso.', 'crescendo' ),
							help: __( 'Data, orario, luogo e quota arrivano dall\'evento collegato alla pagina.', 'crescendo' ),
							checked: auto,
							onChange: function ( value ) { setAttributes( { auto: value } ); },
						} ),
						auto
							? el( 'p', { className: 'components-base-control__help' }, __( 'I dati sono automatici. Per modificarli, aggiorna l\'evento collegato alla pagina. Dopo la data dell\'evento il blocco sparisce e l\'edizione passa nella cronologia.', 'crescendo' ) )
							: null,
						! auto ? field( 'data', __( 'Data', 'crescendo' ), __( 'Es. 05–07 Dicembre 2026', 'crescendo' ) ) : null,
						! auto ? field( 'luogo', __( 'Luogo', 'crescendo' ), __( 'Es. Piazza del Duomo', 'crescendo' ) ) : null,
						! auto ? field( 'quota', __( 'Quota', 'crescendo' ), __( 'Es. Ingresso gratuito', 'crescendo' ) ) : null
					),
					el(
						components.PanelBody,
						{ title: __( 'Countdown', 'crescendo' ), initialOpen: true },
						auto
							? el( 'p', { className: 'components-base-control__help' }, __( 'Il countdown usa la data e l\'ora dell\'evento corrente.', 'crescendo' ) )
							: el( components.TextControl, {
								label: __( 'Data e ora', 'crescendo' ),
								help: __( 'I dati arrivano dall’evento collegato: si modificano da Dettagli evento.', 'crescendo' ),
								type: 'datetime-local',
								value: attributes.target,
								onChange: function ( value ) { setAttributes( { target: value } ); },
							} ),
						field( 'label', __( 'Testo sopra', 'crescendo' ) ),
						field( 'finished', __( 'Testo a evento iniziato', 'crescendo' ) )
					)
				),
				el( serverSideRender, {
					block: 'crescendo/info-evento',
					attributes: attributes,
					urlQueryArgs: postId ? { post_id: postId } : {},
					EmptyResponsePlaceholder: function () {
						return el(
							'div',
							{ className: 'crescendo-info-evento crescendo-info-evento--anteprima alignfull' },
							el(
								'p',
								{ className: 'crescendo-info-evento__anteprima-testo' },
								__( "Sul sito questo blocco non compare: l'evento è concluso o non ci sono i dati necessari.", 'crescendo' )
							)
						);
					},
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
