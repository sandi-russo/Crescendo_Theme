( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/edizioni', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var items = attributes.items || [];
			var auto = attributes.auto !== false;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-edizioni alignfull' } );
			var postId = window.wp.data && window.wp.data.select( 'core/editor' )
				? window.wp.data.select( 'core/editor' ).getCurrentPostId()
				: 0;
			postId = parseInt( postId, 10 ) || 0;

			var emptyPreview = function () {
				return el(
					'section',
					{ className: 'crescendo-edizioni alignfull' },
					attributes.titolo ? el( 'h2', { className: 'crescendo-edizioni__title' }, attributes.titolo ) : null,
					attributes.intro ? el( 'p', { className: 'crescendo-edizioni__intro' }, attributes.intro ) : null,
					el(
						'div',
						{ className: 'crescendo-edizioni__list' },
						el( 'p', { className: 'crescendo-edizioni__empty' }, __( 'Le edizioni collegate a questa pagina compaiono qui.', 'crescendo' ) )
					)
				);
			};

			var update = function ( index, patch ) {
				setAttributes( {
					items: items.map( function ( item, position ) {
						return position === index ? Object.assign( {}, item, patch ) : item;
					} ),
				} );
			};

			var remove = function ( index ) {
				var next = items.slice();
				next.splice( index, 1 );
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
						{ title: __( 'Edizioni', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo della sezione', 'crescendo' ),
							value: attributes.titolo,
							onChange: function ( value ) { setAttributes( { titolo: value } ); },
						} ),
						el( components.TextareaControl, {
							label: __( 'Introduzione', 'crescendo' ),
							value: attributes.intro,
							onChange: function ( value ) { setAttributes( { intro: value } ); },
						} ),
						el( components.CheckboxControl, {
							label: __( 'Elenco automatico', 'crescendo' ),
							help: __( 'Le edizioni passate arrivano dalla famiglia, dalla più recente alla più vecchia, con il link alle foto.', 'crescendo' ),
							checked: auto,
							onChange: function ( value ) { setAttributes( { auto: value } ); },
						} ),
						auto
							? el( 'p', { className: 'components-base-control__help' }, __( 'Le righe sono generate automaticamente: anno, data e link alle foto dell’edizione.', 'crescendo' ) )
							: null,
						! auto ? items.map( function ( item, index ) {
							return el(
								'div',
								{ key: index, className: 'crescendo-attivita-editor__item' },
								el( components.TextControl, {
									label: __( 'Anno / etichetta', 'crescendo' ),
									help: __( 'Per le edizioni annuali solo l\'anno (2025). Per eventi ricorrenti puoi scrivere "Marzo 2025".', 'crescendo' ),
									value: item.anno || '',
									onChange: function ( value ) { update( index, { anno: value } ); },
								} ),
								el( components.TextControl, {
									label: __( 'Data (senza anno)', 'crescendo' ),
									help: __( 'L\'anno è già a sinistra.', 'crescendo' ),
									value: item.data || '',
									onChange: function ( value ) { update( index, { data: value } ); },
								} ),
								el( components.TextControl, {
									label: __( 'Link alle foto (cartella pubblica)', 'crescendo' ),
									help: __( 'Si apre in una nuova scheda.', 'crescendo' ),
									type: 'url',
									value: item.link || '',
									onChange: function ( value ) { update( index, { link: value } ); },
								} ),
								el(
									components.Button,
									{ variant: 'link', isDestructive: true, onClick: function () { remove( index ); } },
									__( 'Rimuovi', 'crescendo' )
								)
							);
						} ) : null,
						! auto
							? el(
								components.Button,
								{
									variant: 'secondary',
									onClick: function () {
										setAttributes( { items: items.concat( [ { anno: '', data: '', link: '' } ] ) } );
									},
								},
								__( 'Aggiungi edizione', 'crescendo' )
							)
							: null
					)
				),
				auto
					? el( 'div', blockEditor.useBlockProps(), el( serverSideRender, {
						block: 'crescendo/edizioni',
						attributes: attributes,
						urlQueryArgs: postId ? { post_id: postId } : {},
						EmptyResponsePlaceholder: emptyPreview,
					} ) )
					: el(
					'section',
					blockProps,
					attributes.titolo ? el( 'h2', { className: 'crescendo-edizioni__title' }, attributes.titolo ) : null,
					attributes.intro ? el( 'p', { className: 'crescendo-edizioni__intro' }, attributes.intro ) : null,
					el(
						'div',
						{ className: 'crescendo-edizioni__list' },
						items.length
							? items.map( function ( item, index ) {
								return el(
									'div',
									{ key: index, className: 'crescendo-edizioni__row' },
									item.anno ? el( 'span', { className: 'crescendo-edizioni__year' }, item.anno ) : null,
									item.data ? el( 'span', { className: 'crescendo-edizioni__date' }, item.data ) : null,
									item.link
										? el( 'span', { className: 'crescendo-edizioni__link' }, __( 'Vedi le foto', 'crescendo' ) )
										: el( 'span', { className: 'crescendo-edizioni__pending' }, __( 'Foto in arrivo', 'crescendo' ) )
								);
							} )
							: el( 'p', { className: 'crescendo-edizioni__empty' }, __( 'Aggiungi la prima edizione dal pannello a destra.', 'crescendo' ) )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
