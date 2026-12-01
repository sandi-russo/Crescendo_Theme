( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/biglietto', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			function campo( chiave, etichetta, aiuto ) {
				return el( components.TextControl, {
					label: etichetta,
					help: aiuto,
					value: attributes[ chiave ],
					onChange: function ( valore ) {
						var nuovo = {};
						nuovo[ chiave ] = valore;
						setAttributes( nuovo );
					},
				} );
			}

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
						{ title: __( 'Biglietto', 'crescendo' ), initialOpen: true },
						campo( 'etichetta', __( 'Scritta sul tagliando', 'crescendo' ), __( 'Compare sopra il numero del tagliando.', 'crescendo' ) ),
						campo( 'numero', __( 'Numero del tagliando', 'crescendo' ), __( 'Solo la parte dopo il 5×, per esempio 1000.', 'crescendo' ) ),
						campo( 'eyebrow', __( 'Riga sopra il titolo', 'crescendo' ), __( 'Di solito il nome dell’associazione.', 'crescendo' ) ),
						campo( 'titolo', __( 'Titolo', 'crescendo' ), __( 'Il titolo grande della card.', 'crescendo' ) ),
						campo( 'testo', __( 'Frase sotto il titolo', 'crescendo' ), __( 'Una riga di ringraziamento. Vuota = non compare.', 'crescendo' ) ),
						campo( 'nota', __( 'Nota in fondo', 'crescendo' ), __( 'La spiegazione piccola sotto il codice fiscale.', 'crescendo' ) )
					),
					el(
						components.PanelBody,
						{ title: __( 'Impatto delle donazioni', 'crescendo' ), initialOpen: true },
						el( components.ToggleControl, {
							label: __( 'Mostra le tre righe d’impatto', 'crescendo' ),
							help: __( 'Compaiono sopra la card del 5×1000.', 'crescendo' ),
							checked: !! attributes.mostraImpatto,
							onChange: function ( value ) { setAttributes( { mostraImpatto: value } ); },
						} ),
						campo( 'impatto1Importo', __( 'Primo importo', 'crescendo' ) ),
						campo( 'impatto1Testo', __( 'Cosa finanzia il primo importo', 'crescendo' ) ),
						campo( 'impatto2Importo', __( 'Secondo importo', 'crescendo' ) ),
						campo( 'impatto2Testo', __( 'Cosa finanzia il secondo importo', 'crescendo' ) ),
						campo( 'impatto3Importo', __( 'Terzo importo', 'crescendo' ) ),
						campo( 'impatto3Testo', __( 'Cosa finanzia il terzo importo', 'crescendo' ) )
					),
					el(
						components.PanelBody,
						{ title: __( 'Codice fiscale', 'crescendo' ), initialOpen: true },
						el(
							'p',
							{ className: 'components-base-control__help' },
							__( 'Il codice fiscale arriva da Crescendo → Dati associazione, con il pulsante di copia. Una sola fonte per tutto il sito.', 'crescendo' )
						)
					)
				),
				el( serverSideRender, {
					block: 'crescendo/biglietto',
					attributes: attributes,
					urlQueryArgs: postId ? { post_id: postId } : {},
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
