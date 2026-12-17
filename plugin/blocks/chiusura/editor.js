( function ( blocks, blockEditor, components, element, i18n, data, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/chiusura', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

			var moduli = window.crescendoModuli || [];
			var eventi = window.crescendoEventi || [];
			var editor = data.select( 'core/editor' );
			var pageId = editor ? parseInt( editor.getCurrentPostId() || 0, 10 ) : 0;
			var moduloId = parseInt( attributes.moduloId || 0, 10 );
			var today = new Date().toISOString().slice( 0, 10 );
			var pageEvento = null;
			var pastEvento = null;

			eventi.forEach( function ( evento ) {
				if ( parseInt( evento.paginaId || 0, 10 ) !== pageId || 'publish' !== evento.status ) {
					return;
				}

				var start = evento.dataInizio || '';

				if ( ! start ) {
					return;
				}

				var end = evento.dataFine || start;

				if ( end >= today ) {
					if ( ! pageEvento || start < ( pageEvento.dataInizio || '' ) ) {
						pageEvento = evento;
					}
				} else if ( ! pastEvento || end > ( pastEvento.dataFine || pastEvento.dataInizio || '' ) ) {
					pastEvento = evento;
				}
			} );

			pageEvento = pageEvento || pastEvento;

			var hasEvento = !! pageEvento;
			var effectiveModuloId = hasEvento ? parseInt( pageEvento.moduloId || 0, 10 ) : moduloId;
			var selectedModulo = null;

			moduli.forEach( function ( modulo ) {
				if ( modulo.id === effectiveModuloId ) {
					selectedModulo = modulo;
				}
			} );

			var mostra = hasEvento ? !! pageEvento.mostra : attributes.mostraCta !== false;
			var effectiveUrl = '';

			if ( effectiveModuloId > 0 ) {
				effectiveUrl = selectedModulo && 'publish' === selectedModulo.status ? '#' : '';
			} else if ( hasEvento ) {
				effectiveUrl = pageEvento.link || attributes.ctaUrl || '';
			} else {
				effectiveUrl = attributes.ctaUrl || '';
			}

			var ctaVisible = mostra && !! attributes.ctaTesto && !! effectiveUrl;
			var eventoWithoutTarget = hasEvento && ! effectiveModuloId && ! ( pageEvento.link || '' ) && ! ( attributes.ctaUrl || '' );
			var moduloDraft = effectiveModuloId > 0 && selectedModulo && 'publish' !== selectedModulo.status;

			var field = function ( key, label, type, help ) {
				return el( components.TextControl, {
					label: label,
					help: help,
					type: type || 'text',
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
						{ title: __( 'Chiusura', 'crescendo' ), initialOpen: true },
						field( 'titolo', __( 'Titolo', 'crescendo' ) ),
						el( components.TextareaControl, {
							label: __( 'Testo', 'crescendo' ),
							help: __( 'Testo del pulsante.', 'crescendo' ),
							value: attributes.testo,
							onChange: function ( value ) { setAttributes( { testo: value } ); },
						} ),
						hasEvento
							? el( 'p', { className: 'components-base-control__help' }, __( 'Il pulsante segue l\'edizione corrente della pagina. Modulo e visibilità si gestiscono nel pannello «Dettagli evento».', 'crescendo' ) )
							: null,
						hasEvento && eventoWithoutTarget
							? el( 'p', { className: 'components-base-control__help' }, __( 'Né l\'evento né il blocco hanno un modulo o un link: il pulsante non comparirà.', 'crescendo' ) )
							: null,
						hasEvento && moduloDraft
							? el( 'p', { style: { color: '#d63638', marginTop: 0 } }, __( 'Il modulo collegato all\'evento non è pubblicato: il pulsante non comparirà.', 'crescendo' ) )
							: null,
						! hasEvento
							? el( components.CheckboxControl, {
								label: __( 'Mostra il pulsante', 'crescendo' ),
								help: __( 'Se spento, resta solo il testo senza pulsante.', 'crescendo' ),
								checked: attributes.mostraCta !== false,
								onChange: function ( value ) { setAttributes( { mostraCta: value } ); },
							} )
							: null,
						! hasEvento
							? el( components.SelectControl, {
								label: __( 'Modulo di iscrizione', 'crescendo' ),
								help: __( 'Se scegli un modulo, il pulsante porta alla sua pagina e il link manuale viene ignorato.', 'crescendo' ),
								value: String( moduloId ),
								options: [
									{ label: __( 'Nessuno — usa il link sotto', 'crescendo' ), value: '0' },
								].concat(
									moduli.map( function ( modulo ) {
										return { label: modulo.etichetta || modulo.title, value: String( modulo.id ) };
									} )
								),
								onChange: function ( value ) { setAttributes( { moduloId: parseInt( value, 10 ) || 0 } ); },
							} )
							: null,
						field( 'ctaTesto', __( 'Testo del pulsante', 'crescendo' ) ),
						( ! hasEvento && 0 === moduloId ) || ( hasEvento && 0 === effectiveModuloId )
							? field(
								'ctaUrl',
								hasEvento ? __( 'Link di riserva', 'crescendo' ) : __( 'Link del pulsante', 'crescendo' ),
								'url',
								hasEvento ? __( 'Usato solo se l\'evento non ha un modulo o un link propri.', 'crescendo' ) : undefined
							)
							: null
					)
				),
				el( serverSideRender, {
					block: 'crescendo/chiusura',
					attributes: attributes,
					urlQueryArgs: pageId ? { post_id: pageId } : {},
					EmptyResponsePlaceholder: function () {
						return el( 'p', { className: 'components-base-control__help', style: { margin: 0 } }, __( "Sul sito questo blocco non compare: l'evento è concluso o non ci sono i dati necessari.", 'crescendo' ) );
					},
				} )
			) );
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.data, window.wp.serverSideRender );
