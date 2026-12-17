( function ( blocks, blockEditor, components, element, i18n, data ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;
	var useBlockProps = blockEditor.useBlockProps;

	blocks.registerBlockType( 'crescendo/modulo', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var moduli = window.crescendoModuli || [];
			var editor = data.select( 'core/editor' );
			var postType = editor ? editor.getCurrentPostType() : '';
			var postId = parseInt( editor.getCurrentPostId() || 0, 10 );
			var postTitle = editor ? editor.getEditedPostAttribute( 'title' ) : '';

			var options = [
				{ label: __( 'Modulo della pagina (automatico)', 'crescendo' ), value: '0' },
			].concat(
				moduli.map( function ( modulo ) {
					return { label: modulo.etichetta || modulo.title, value: String( modulo.id ) };
				} )
			);

			var selectedId = attributes.id || 0;
			var selected = null;

			moduli.forEach( function ( modulo ) {
				if ( modulo.id === selectedId ) {
					selected = modulo;
				}
			} );

			var title = selected ? selected.title : ( 'modulo' === postType ? postTitle : '' );
			var isDraft = selected ? 'publish' !== selected.status : ( 'modulo' === postType && editor ? 'publish' !== editor.getEditedPostAttribute( 'status' ) : false );
			var editUrl = selected && window.crescendoModuliAdmin
				? window.crescendoModuliAdmin + '?post=' + selected.id + '&action=edit'
				: ( 'modulo' === postType && window.crescendoModuliAdmin ? window.crescendoModuliAdmin + '?post=' + postId + '&action=edit' : '' );

			var blockProps = useBlockProps( { className: 'crescendo-modulo crescendo-modulo--editor' } );

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Modulo', 'crescendo' ), initialOpen: true },
						moduli.length
							? el( components.SelectControl, {
								label: __( 'Quale modulo mostrare', 'crescendo' ),
				help: __( 'Il modulo da mostrare quando non è automatico.', 'crescendo' ),
								help: __( 'Il modulo da mostrare quando non è automatico.', 'crescendo' ),
								value: String( selectedId ),
								options: options,
								onChange: function ( value ) {
									setAttributes( { id: parseInt( value, 10 ) || 0 } );
								},
							} )
							: el(
								'p',
								{ className: 'components-base-control__help' },
								__( 'Non ci sono ancora moduli. Creane uno da Moduli → Aggiungi modulo.', 'crescendo' )
							),
						el(
							'p',
							{ className: 'components-base-control__help' },
							__('I campi si configurano nella sezione «Meta Box», in fondo alla pagina di modifica del modulo.', 'crescendo' )
						)
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-modulo__card' },
						el( 'span', { className: 'crescendo-modulo__eyebrow' }, __( 'Modulo iscrizione', 'crescendo' ) ),
						title
							? el( 'h3', { className: 'crescendo-modulo__preview-title' }, title )
							: el( 'p', { className: 'crescendo-modulo__preview-title' }, __( 'Nessun modulo selezionato', 'crescendo' ) ),
						isDraft
							? el(
								'p',
								{ className: 'crescendo-modulo__preview-warning' },
								__( 'Questo modulo non è pubblicato: i visitatori non lo vedranno.', 'crescendo' )
							)
							: null,
						el(
							'p',
							{ className: 'crescendo-modulo__preview-text' },
							__( 'Qui i visitatori vedranno i campi e il pulsante di invio. Le risposte arrivano in Iscrizioni.', 'crescendo' )
						),
						editUrl
							? el(
								'a',
								{ className: 'crescendo-modulo__preview-link', href: editUrl, target: '_blank', rel: 'noopener' },
								__( 'Modifica i campi del modulo', 'crescendo' )
							)
							: null
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data );
