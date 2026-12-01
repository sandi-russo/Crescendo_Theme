( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/attivita', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var items = attributes.items || [];

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-attivita alignfull',
			} );

			var update = function ( index, patch ) {
				var next = items.map( function ( item, position ) {
					return position === index ? Object.assign( {}, item, patch ) : item;
				} );
				setAttributes( { items: next } );
			};

			var remove = function ( index ) {
				var next = items.slice();
				next.splice( index, 1 );
				setAttributes( { items: next } );
			};

			var move = function ( index, direction ) {
				var next = items.slice();
				var target = index + direction;
				if ( target < 0 || target >= next.length ) {
					return;
				}
				var item = next.splice( index, 1 )[ 0 ];
				next.splice( target, 0, item );
				setAttributes( { items: next } );
			};

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Attività', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							help: __( 'Facoltativo.', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( 'p', { className: 'components-base-control__help' }, __( 'Una card per attività.', 'crescendo' ) ),
						items.map( function ( item, index ) {
							return el(
								'div',
								{ key: index, className: 'crescendo-attivita-editor__item' },
								el( components.TextControl, {
									label: __( 'Nome', 'crescendo' ),
									help: __( 'Nome dell’attività.', 'crescendo' ),
									value: item.nome || '',
									onChange: function ( value ) { update( index, { nome: value } ); },
								} ),
								el( components.TextareaControl, {
									label: __( 'Descrizione', 'crescendo' ),
									help: __( 'Due righe di spiegazione.', 'crescendo' ),
									value: item.testo || '',
									onChange: function ( value ) { update( index, { testo: value } ); },
								} ),
								el( components.TextControl, {
									label: __( 'Orario', 'crescendo' ),
									help: __( 'A che ora.', 'crescendo' ),
									value: item.orario || '',
									onChange: function ( value ) { update( index, { orario: value } ); },
								} ),
								el( components.TextControl, {
									label: __( 'Luogo', 'crescendo' ),
									help: __( 'Dove si svolge.', 'crescendo' ),
									value: item.luogo || '',
									onChange: function ( value ) { update( index, { luogo: value } ); },
								} ),
								el(
									'div',
									{ className: 'crescendo-attivita-editor__actions' },
									el( components.Button, { variant: 'tertiary', disabled: 0 === index, onClick: function () { move( index, -1 ); } }, '↑' ),
									el( components.Button, { variant: 'tertiary', disabled: index === items.length - 1, onClick: function () { move( index, 1 ); } }, '↓' ),
									el( components.Button, { variant: 'link', isDestructive: true, onClick: function () { remove( index ); } }, __( 'Rimuovi', 'crescendo' ) )
								)
							);
						} ),
						el(
							components.Button,
							{
								variant: 'secondary',
								onClick: function () {
									setAttributes( { items: items.concat( [ { nome: '', testo: '', orario: '', luogo: '' } ] ) } );
								},
							},
							__( 'Aggiungi attività', 'crescendo' )
						)
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-attivita__inner' },
						attributes.titolo ? el( 'h2', { className: 'crescendo-attivita__title' }, attributes.titolo ) : null,
						el(
							'ul',
							{ className: 'crescendo-attivita__grid' },
							items.length
								? items.map( function ( item, index ) {
									return el(
										'li',
										{ key: index, className: 'crescendo-attivita__card' },
										el( 'span', { className: 'crescendo-attivita__index' }, String( index + 1 ).padStart( 2, '0' ) ),
										el( 'h3', { className: 'crescendo-attivita__name' }, item.nome || __( 'Nuova attività', 'crescendo' ) ),
										item.testo ? el( 'p', { className: 'crescendo-attivita__text' }, item.testo ) : null,
										( item.orario || item.luogo )
											? el(
												'div',
												{ className: 'crescendo-attivita__meta' },
												item.orario ? el( 'span', { className: 'crescendo-attivita__meta-item' }, item.orario ) : null,
												item.luogo ? el( 'span', { className: 'crescendo-attivita__meta-item' }, item.luogo ) : null
											)
											: null
									);
								} )
								: el( 'li', { className: 'crescendo-attivita__card' }, __( 'Aggiungi la prima attività dal pannello a destra.', 'crescendo' ) )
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
