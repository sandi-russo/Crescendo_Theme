( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'pure-white', 'midnight-navy', 'event-canvas', 'event-navy', 'event-crimson', 'event-muted' ];

	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	blocks.registerBlockType( 'crescendo/testata', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();
			var auto = attributes.autoEdizione !== false;

			// Il renderer del server deve sapere quale pagina sta mostrando:
			// senza, get_the_title() restituisce il nome del sito.
			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			var field = function ( key, label, help ) {
				return el( components.TextControl, {
					label: label,
					help: help,
					value: attributes[ key ],
					onChange: function ( value ) { setAttributes( { [ key ]: value } ); },
				} );
			};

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
						{ title: __( 'Testata', 'crescendo' ), initialOpen: true },
						field( 'eyebrow', __( 'Occhiello (facoltativo)', 'crescendo' ) ),
						el( components.TextControl, {
							label: __( 'Titolo', 'crescendo' ),
							help: __( 'Se vuoto usa il titolo della pagina o dell\'archivio.', 'crescendo' ),
							value: attributes.title,
							onChange: function ( value ) { setAttributes( { title: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Sottotitolo (facoltativo)', 'crescendo' ),
							help: __( 'Compare sotto il titolo, dentro la banda colorata.', 'crescendo' ),
							value: attributes.descrizione,
							onChange: function ( value ) { setAttributes( { descrizione: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Livello del titolo', 'crescendo' ),
							value: attributes.level,
							options: [
								{ label: __( 'Titolo principale (H1)', 'crescendo' ), value: 'h1' },
								{ label: __( 'Testo semplice', 'crescendo' ), value: 'p' },
							],
							onChange: function ( value ) { setAttributes( { level: value } ); },
						} ),
						el( components.CheckboxControl, {
							label: __( 'Badge edizione automatico', 'crescendo' ),
							help: __( 'Se la pagina ha un\'edizione collegata, il badge mostra l\'anno dell\'edizione corrente.', 'crescendo' ),
							checked: auto,
							onChange: function ( value ) { setAttributes( { autoEdizione: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Intestazione editoriale (evento)', 'crescendo' ),
							help: __( 'Titolo a sinistra e stato iscrizioni a destra, senza fascia colorata.', 'crescendo' ),
							checked: !! attributes.editoriale,
							onChange: function ( value ) { setAttributes( { editoriale: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Badge (facoltativi)', 'crescendo' ), initialOpen: true },
						auto
							? el( 'p', { className: 'components-base-control__help' }, __( 'Il badge edizione è automatico. Disattiva l\'opzione qui sopra per scriverlo a mano.', 'crescendo' ) )
							: field( 'categoria', __( 'Categoria', 'crescendo' ), __( 'Es. Sport', 'crescendo' ) ),
						field( 'data', __( 'Data', 'crescendo' ), __( 'Es. 05–07 DIC 2026', 'crescendo' ) ),
						field( 'luogo', __( 'Luogo', 'crescendo' ), __( 'Es. Piazza del Duomo', 'crescendo' ) ),
						field( 'prezzo', __( 'Costo', 'crescendo' ), __( 'Es. Gratuito', 'crescendo' ) )
					),
					el(
						components.PanelBody,
						{ title: __( 'Pulsante', 'crescendo' ), initialOpen: false },
						field( 'ctaTesto', __( 'Testo del pulsante', 'crescendo' ), __( 'Es. Iscriviti al torneo', 'crescendo' ) ),
						el( components.TextControl, {
							label: __( 'Link del pulsante', 'crescendo' ),
							type: 'url',
							value: attributes.ctaUrl,
							onChange: function ( value ) { setAttributes( { ctaUrl: value } ); },
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Colori', 'crescendo' ), initialOpen: false },
						el( components.SelectControl, {
							label: __( 'Colore di fondo', 'crescendo' ),
							value: attributes.background,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { background: value } ); },
						} ),
						el( components.SelectControl, {
							label: __( 'Colore del testo', 'crescendo' ),
							value: attributes.textColor,
							options: options( COLORS ),
							onChange: function ( value ) { setAttributes( { textColor: value } ); },
						} )
					)
				),
				el( serverSideRender, {
					block: 'crescendo/testata',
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
