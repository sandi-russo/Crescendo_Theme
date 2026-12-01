( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/galleria', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var images = attributes.images || [];

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-galleria alignfull',
			} );

			var remove = function ( index ) {
				var next = images.slice();
				next.splice( index, 1 );
				setAttributes( { images: next } );
			};

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Foto', 'crescendo' ), initialOpen: true },
						el( components.ToggleControl, {
							label: __( 'Prendi le foto dall\'evento', 'crescendo' ),
							help: __( 'Usa l\'immagine in evidenza e le foto aggiuntive dell\'evento. Le foto scelte qui sotto vengono ignorate.', 'crescendo' ),
							checked: !! attributes.autoEvento,
							onChange: function ( value ) { setAttributes( { autoEvento: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Solo una foto statica (banner)', 'crescendo' ),
							help: __( 'Mostra solo la prima foto, senza frecce né pallini.', 'crescendo' ),
							checked: !! attributes.statico,
							onChange: function ( value ) { setAttributes( { statico: value } ); },
						} ),
						! attributes.autoEvento
							? el(
								blockEditor.MediaUploadCheck,
								null,
								el( blockEditor.MediaUpload, {
									allowedTypes: [ 'image' ],
									multiple: true,
									gallery: true,
									value: images.map( function ( image ) { return image.id; } ),
									onSelect: function ( media ) {
										setAttributes( {
											images: media.map( function ( item ) {
												return { id: item.id, url: item.url, alt: item.alt || '' };
											} ),
										} );
									},
									render: function ( open ) {
										return el(
											components.Button,
											{ variant: 'secondary', onClick: open.open },
											images.length ? __( 'Sostituisci foto', 'crescendo' ) : __( 'Scegli foto', 'crescendo' )
										);
									},
								} )
							)
							: null,
						! attributes.autoEvento && images.length
							? el(
								'ul',
								{ className: 'crescendo-galleria-editor__list' },
								images.map( function ( image, index ) {
									return el(
										'li',
										{ key: image.id, className: 'crescendo-galleria-editor__item' },
										el( 'img', { src: image.url, alt: '', width: 64, height: 48 } ),
										el(
											components.Button,
											{
												variant: 'link',
												isDestructive: true,
												onClick: function () { remove( index ); },
											},
											__( 'Rimuovi', 'crescendo' )
										)
									);
								} )
							)
							: null,
						attributes.autoEvento
							? el( 'p', { className: 'components-base-control__help' }, __( 'Verranno usate l\'immagine in evidenza e le foto aggiuntive dell\'evento.', 'crescendo' ) )
							: ( ! images.length ? el( 'p', { className: 'components-base-control__help' }, __( 'Nessuna foto scelta.', 'crescendo' ) ) : null )
					),
					el(
						components.PanelBody,
						{ title: __( 'Comportamento', 'crescendo' ), initialOpen: true },
						el( components.ToggleControl, {
							label: __( 'Avanzamento automatico', 'crescendo' ),
							help: __( 'Le foto cambiano da sole. Consigliato spento.', 'crescendo' ),
							checked: attributes.autoplay,
							onChange: function ( value ) { setAttributes( { autoplay: value } ); },
						} ),
						attributes.autoplay
							? el( components.TextControl, {
								label: __( 'Secondi tra una foto e l\'altra', 'crescendo' ),
							help: __( 'Solo con avanzamento automatico attivo.', 'crescendo' ),
								type: 'number',
								min: 2,
								max: 20,
								value: attributes.interval / 1000,
								onChange: function ( value ) {
									setAttributes( { interval: Math.max( 2, parseInt( value, 10 ) || 5 ) * 1000 } );
								},
							} )
							: null,
						el( components.ToggleControl, {
							label: __( 'Frecce', 'crescendo' ),
							help: __( 'Mostra le frecce per cambiare foto.', 'crescendo' ),
							checked: attributes.arrows,
							onChange: function ( value ) { setAttributes( { arrows: value } ); },
						} ),
						el( components.ToggleControl, {
							label: __( 'Pallini', 'crescendo' ),
							help: __( 'Mostra i pallini di posizione sotto la foto.', 'crescendo' ),
							checked: attributes.dots,
							onChange: function ( value ) { setAttributes( { dots: value } ); },
						} )
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-galleria__track' },
						attributes.autoEvento
							? el( 'p', { className: 'crescendo-galleria__empty' }, __( 'Qui compaiono l\'immagine in evidenza e le foto aggiuntive dell\'evento.', 'crescendo' ) )
							: ( images.length
								? el( 'img', { className: 'crescendo-galleria__img', src: images[ 0 ].url, alt: '' } )
								: el( 'p', { className: 'crescendo-galleria__empty' }, __( 'Aggiungi le foto dal pannello a destra.', 'crescendo' ) ) )
					),
					! attributes.autoEvento && images.length
						? el(
							'div',
							{ className: 'crescendo-galleria__dots' },
							images.map( function ( image, index ) {
								return el( 'span', {
									key: image.id,
									className: 'crescendo-galleria__dot' + ( 0 === index ? ' is-active' : '' ),
								} );
							} )
						)
						: null
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
