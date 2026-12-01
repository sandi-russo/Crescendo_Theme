( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var TEMPLATE = [
		[ 'core/site-title', { level: 1, fontSize: 'hero' } ],
		[ 'core/site-tagline', { fontSize: 'motto' } ],
	];

	var POSITIONS = [
		{ label: __( 'Centro', 'crescendo' ), value: 'center center' },
		{ label: __( 'In basso a sinistra', 'crescendo' ), value: 'bottom left' },
		{ label: __( 'In basso al centro', 'crescendo' ), value: 'bottom center' },
		{ label: __( 'In alto a sinistra', 'crescendo' ), value: 'top left' },
	];

	blocks.registerBlockType( 'crescendo/hero', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var mediaType = attributes.mediaType;
			var mediaUrl = attributes.mediaUrl;
			var mediaId = attributes.mediaId;
			var overlay = attributes.overlay;
			var fullHeight = attributes.fullHeight;
			var contentPosition = attributes.contentPosition;

			var blockProps = blockEditor.useBlockProps( {
				className: 'crescendo-hero alignfull' + ( fullHeight ? '' : ' is-auto-height' ) + ' is-position-' + contentPosition.replace( / /g, '-' ),
			} );

			var media = mediaUrl
				? ( 'video' === mediaType
					? el( 'video', { className: 'crescendo-hero__media', src: mediaUrl, autoPlay: true, muted: true, loop: true, playsInline: true } )
					: el( 'img', { className: 'crescendo-hero__media', src: mediaUrl, alt: '' } ) )
				: null;

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Sfondo', 'crescendo' ), initialOpen: true },
						el( components.SelectControl, {
							label: __( 'Tipo di media', 'crescendo' ),
							help: __( 'Video o immagine di sfondo. Meglio un video leggero.', 'crescendo' ),
							value: mediaType,
							options: [
								{ label: __( 'Video', 'crescendo' ), value: 'video' },
								{ label: __( 'Immagine', 'crescendo' ), value: 'image' },
							],
							onChange: function ( value ) {
								setAttributes( { mediaType: value } );
							},
						} ),
						el(
							blockEditor.MediaUploadCheck,
							null,
							el( blockEditor.MediaUpload, {
								allowedTypes: [ 'image', 'video' ],
								value: mediaId,
								onSelect: function ( selected ) {
									setAttributes( {
										mediaId: selected.id,
										mediaUrl: selected.url,
										mediaType: 'image' === selected.type ? 'image' : 'video',
									} );
								},
								render: function ( open ) {
									return el(
										components.Button,
										{ variant: 'secondary', onClick: open.open },
										mediaUrl ? __( 'Sostituisci media', 'crescendo' ) : __( 'Scegli media', 'crescendo' )
									);
								},
							} )
						),
						el( components.RangeControl, {
							label: __( 'Velo scuro (%)', 'crescendo' ),
							help: __( 'Quanto scura il fondo, per far leggere il testo chiaro. 60 è il valore della home.', 'crescendo' ),
							value: overlay,
							min: 0,
							max: 100,
							onChange: function ( value ) {
								setAttributes( { overlay: value } );
							},
						} ),
						el( components.ToggleControl, {
							label: __( 'Altezza pari allo schermo', 'crescendo' ),
							help: __( 'La hero occupa tutta l’altezza della finestra.', 'crescendo' ),
							checked: fullHeight,
							onChange: function ( value ) {
								setAttributes( { fullHeight: value } );
							},
						} ),
						el( components.SelectControl, {
							label: __( 'Posizione del contenuto', 'crescendo' ),
							help: __( 'Dove mettere titolo e motto.', 'crescendo' ),
							value: contentPosition,
							options: POSITIONS,
							onChange: function ( value ) {
								setAttributes( { contentPosition: value } );
							},
						} )
					),
					el(
						components.PanelBody,
						{ title: __( 'Contenuto', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Testo del pulsante', 'crescendo' ),
							help: __( 'Compare sotto il motto. Vuoto = nessun pulsante.', 'crescendo' ),
							value: attributes.ctaTesto,
							onChange: function ( value ) { setAttributes( { ctaTesto: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Link del pulsante', 'crescendo' ),
							help: __( 'Vuoto = pagina Eventi.', 'crescendo' ),
							value: attributes.ctaUrl,
							onChange: function ( value ) { setAttributes( { ctaUrl: value } ); },
						} ),
						el( components.TextControl, {
							label: __( 'Spazio tra titolo e motto (px)', 'crescendo' ),
							help: __( 'Da 0 a 64. Sulla home è 12.', 'crescendo' ),
							type: 'number',
							min: 0,
							max: 64,
							value: String( attributes.titleGap === undefined ? 12 : attributes.titleGap ),
							onChange: function ( value ) {
								var gap = parseInt( value, 10 );
								setAttributes( { titleGap: isNaN( gap ) ? 0 : Math.max( 0, Math.min( 64, gap ) ) } );
							},
						} )
					)
				),
				el(
					'section',
					blockProps,
					media,
					el( 'span', { className: 'crescendo-hero__overlay', 'aria-hidden': true, style: { opacity: overlay / 100 } } ),
					el(
						'div',
						{ className: 'crescendo-hero__inner', style: { '--crescendo-hero-title-gap': ( attributes.titleGap === undefined ? 12 : attributes.titleGap ) + 'px' } },
						el( blockEditor.InnerBlocks, {
							template: TEMPLATE,
							allowedBlocks: [ 'core/site-title', 'core/site-tagline', 'core/heading', 'core/paragraph', 'core/buttons' ],
						} )
					)
				)
			);
		},
		save: function () {
			return el( blockEditor.InnerBlocks.Content );
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
