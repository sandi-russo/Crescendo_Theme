( function ( blocks, blockEditor, components, element, i18n ) {
	'use strict';

	var el = element.createElement;
	var Fragment = element.Fragment;
	var __ = i18n.__;

	var COLORS = [ 'ink-black', 'crimson-red', 'off-white', 'soft-peach', 'midnight-navy' ];
	var SIZES = [ 'small', 'medium', 'large', 'x-large', 'xx-large', 'hero', 'motto', 'data' ];
	var ALIGNS = [
		{ label: __( 'Sinistra', 'crescendo' ), value: 'left' },
		{ label: __( 'Centro', 'crescendo' ), value: 'center' },
		{ label: __( 'Giustificato', 'crescendo' ), value: 'justify' },
		{ label: __( 'Destra', 'crescendo' ), value: 'right' },
	];
	function options( values ) {
		return values.map( function ( value ) {
			return { label: value, value: value };
		} );
	}

	function TypographyControls( props ) {
		var prefix = props.prefix;
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;

		return el(
			Fragment,
			null,
			el( components.SelectControl, {
				label: __( 'Colore', 'crescendo' ),
				value: attributes[ prefix + 'Color' ],
				options: options( COLORS ),
				onChange: function ( value ) {
					var update = {};
					update[ prefix + 'Color' ] = value;
					setAttributes( update );
				},
			} ),
			el( components.SelectControl, {
				label: __( 'Dimensione', 'crescendo' ),
				help: __( 'Grandezza del testo. Il valore predefinito è quello del tema.', 'crescendo' ),
				value: attributes[ prefix + 'Size' ],
				options: options( SIZES ),
				onChange: function ( value ) {
					var update = {};
					update[ prefix + 'Size' ] = value;
					setAttributes( update );
				},
			} ),
			el( components.SelectControl, {
				label: __( 'Allineamento', 'crescendo' ),
				help: __( 'Come allineare il testo della descrizione.', 'crescendo' ),
				value: attributes[ prefix + 'Align' ],
				options: ALIGNS,
				onChange: function ( value ) {
					var update = {};
					update[ prefix + 'Align' ] = value;
					setAttributes( update );
				},
			} ),
			el( components.RangeControl, {
				label: __( 'Interlinea', 'crescendo' ),
				help: __( 'Spazio tra le righe. 1.6 è comodo da leggere.', 'crescendo' ),
				value: parseFloat( attributes[ prefix + 'LineHeight' ] ),
				min: 1,
				max: 2,
				step: 0.05,
				onChange: function ( value ) {
					var update = {};
					update[ prefix + 'LineHeight' ] = String( value );
					setAttributes( update );
				},
			} ),
			el( components.RangeControl, {
				label: __( 'Rientro prima riga (px)', 'crescendo' ),
				help: __( 'Spazio all’inizio della prima riga. 0 = nessun rientro.', 'crescendo' ),
				value: attributes[ prefix + 'Indent' ],
				min: 0,
				max: 96,
				step: 8,
				onChange: function ( value ) {
					var update = {};
					update[ prefix + 'Indent' ] = value;
					setAttributes( update );
				},
			} )
		);
	}

	function ImagePicker( props ) {
		var index = props.index;
		var url = props.url;
		var id = props.id;
		var onChange = props.onChange;
		var onRemove = props.onRemove;
		var label = props.label || __( 'Foto ', 'crescendo' ) + index;

		return el(
			blockEditor.MediaUploadCheck,
			null,
			el( blockEditor.MediaUpload, {
				allowedTypes: [ 'image' ],
				value: id,
				onSelect: function ( media ) {
					onChange( index, media.id, media.url );
				},
				render: function ( open ) {
					return el(
						'div',
						{ style: { marginBottom: '12px' } },
						el(
							'div',
							{ style: { display: 'flex', gap: '6px', alignItems: 'center' } },
							el(
								components.Button,
								{ variant: 'secondary', onClick: open.open, style: { flex: '1 1 auto' } },
								label + ( url ? __( ': sostituisci', 'crescendo' ) : __( ': scegli', 'crescendo' ) )
							),
							url
								? el( components.Button, {
									variant: 'tertiary',
									isDestructive: true,
									onClick: function () { onRemove( index ); },
									label: __( 'Rimuovi questa foto', 'crescendo' ),
									showTooltip: true,
									icon: 'no-alt',
								} )
								: null
						),
						url
							? el( 'img', { src: url, alt: '', style: { display: 'block', width: '100%', height: 'auto', marginTop: '6px', borderRadius: '6px' } } )
							: null
					);
				},
			} )
		);
	}

	blocks.registerBlockType( 'crescendo/incubatore', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var indexes = [ 1, 2, 3, 4 ];
			var available = indexes.filter( function ( index ) {
				return attributes[ 'image' + index + 'Id' ] || attributes[ 'image' + index + 'Url' ];
			} );
			var count = available.length;
			var requestedLayout = attributes.layout || 'tre';
			var layout = requestedLayout;

			if ( 'quattro' === layout && count < 4 ) {
				layout = count >= 3 ? 'tre' : ( count === 2 ? 'due' : 'uno' );
			}

			if ( 'tre' === layout && count < 3 ) {
				layout = count === 2 ? 'due' : 'uno';
			}

			if ( 'due' === layout && count < 2 ) {
				layout = 'uno';
			}
			var mosaicHeight = attributes.mosaicHeight;
			var blockProps = blockEditor.useBlockProps( { className: 'crescendo-incubatore' + ( attributes.crescendoFull === false ? '' : ' alignfull' ) + ' is-count-' + ( count || 1 ) + ' is-layout-' + layout } );

			var titleStyle = {
				color: 'var(--wp--preset--color--' + attributes.titleColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.titleSize + ')',
				lineHeight: attributes.titleLineHeight,
				textAlign: attributes.titleAlign,
				textIndent: attributes.titleIndent + 'px',
				marginBottom: 'var(--wp--custom--section-head-gap)',
			};

			var textStyle = {
				color: 'var(--wp--preset--color--' + attributes.textColor + ')',
				fontSize: 'var(--wp--preset--font-size--' + attributes.textSize + ')',
				lineHeight: attributes.textLineHeight,
				textAlign: attributes.textAlign,
				textIndent: attributes.textIndent + 'px',
			};

			function setImage( index, id, url ) {
				var update = {};
				update[ 'image' + index + 'Id' ] = id;
				update[ 'image' + index + 'Url' ] = url;
				setAttributes( update );
			}

			function removeImage( index ) {
				var update = {};
				update[ 'image' + index + 'Id' ] = 0;
				update[ 'image' + index + 'Url' ] = '';
				setAttributes( update );
			}

			var tiles = available.map( function ( index, position ) {
				return el(
					'div',
					{ key: index, className: 'crescendo-incubatore__tile crescendo-incubatore__tile--' + ( position + 1 ) },
					attributes[ 'image' + index + 'Url' ]
						? el( 'img', { className: 'crescendo-incubatore__img', src: attributes[ 'image' + index + 'Url' ], alt: '' } )
						: null
				);
			} );

			var mosaicStyle = {
				'--crescendo-mosaic-gap': 'var(--wp--preset--spacing--' + ( attributes.gap || '20' ) + ')',
				'--crescendo-tile-radius': 'var(--wp--preset--border-radius--' + ( attributes.radius || 'large' ) + ')',
				'--crescendo-mosaic-cols': count ? String( Math.min( 3, count ) ) : '3',
				'--crescendo-mosaic-ratio': attributes.ratio || '16/9',
				'--crescendo-mosaic-height': mosaicHeight > 0 ? mosaicHeight + 'px' : 'auto',
			};

			return el(
				Fragment,
				null,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Titolo', 'crescendo' ), initialOpen: true },
						el( components.TextControl, {
							label: __( 'Titolo (facoltativo)', 'crescendo' ),
							value: attributes.title,
							onChange: function ( value ) { setAttributes( { title: value } ); },
						} ),
						el( TypographyControls, { prefix: 'title', attributes: attributes, setAttributes: setAttributes } )
					),
					el(
						components.PanelBody,
						{ title: __( 'Descrizione', 'crescendo' ), initialOpen: false },
						el( components.TextareaControl, {
							label: __( 'Testo (facoltativo)', 'crescendo' ),
							value: attributes.text,
							onChange: function ( value ) { setAttributes( { text: value } ); },
						} ),
						el( TypographyControls, { prefix: 'text', attributes: attributes, setAttributes: setAttributes } )
					),
					el(
						components.PanelBody,
						{ title: __( 'Mosaico', 'crescendo' ), initialOpen: true },
						el( 'p', { className: 'components-base-control__help' }, __( 'Foto 1 = grande a sinistra. Foto 2 e 3 = impilate a destra. Foto 4 = fascia larga in basso, visibile solo nei layout a 4 foto.', 'crescendo' ) ),
						el( components.SelectControl, {
							label: __( 'Layout del mosaico', 'crescendo' ),
							help: __( 'Scegli quante foto mostrare e come disporle.', 'crescendo' ),
							value: layout,
							options: [
								{ label: __( '3 foto — grande + due a destra', 'crescendo' ), value: 'tre' },
								{ label: __( '4 foto — con fascia in basso', 'crescendo' ), value: 'quattro' },
								{ label: __( '2 foto — grande sopra, larga sotto', 'crescendo' ), value: 'due' },
								{ label: __( '1 foto — tutta l’area', 'crescendo' ), value: 'uno' },
							],
							onChange: function ( value ) {
								setAttributes( { layout: value } );
							},
						} ),
						layout !== requestedLayout
							? el( 'p', { className: 'components-base-control__help' }, __( 'Con ', 'crescendo' ) + count + __( ' foto il layout scelto usa automaticamente il layout ', 'crescendo' ) + layout + '.' )
							: null,
						el( components.RangeControl, {
							label: __( 'Altezza del mosaico (px)', 'crescendo' ),
							help: __( '0 = usa la proporzione. 420 è l’altezza della Home. Massimo 800.', 'crescendo' ),
							value: mosaicHeight,
							min: 0,
							max: 800,
							step: 20,
							onChange: function ( value ) {
								setAttributes( { mosaicHeight: value } );
							},
						} ),
						el( components.SelectControl, {
							label: __( 'Spazio tra le foto', 'crescendo' ),
							help: __( 'Distanza tra le immagini.', 'crescendo' ),
							value: attributes.gap,
							options: [ { label: '8 px', value: '20' }, { label: '16 px', value: '30' }, { label: '24 px', value: '40' }, { label: '40 px', value: '50' } ],
							onChange: function ( value ) {
								setAttributes( { gap: value } );
							},
						} ),
						el( components.SelectControl, {
							label: __( 'Raggio degli angoli', 'crescendo' ),
							help: __( 'Quanto arrotondare gli angoli delle foto.', 'crescendo' ),
							value: attributes.radius,
							options: [ { label: '6 px', value: 'small' }, { label: '12 px', value: 'medium' }, { label: '24 px', value: 'large' }, { label: 'Pillola', value: 'pill' } ],
							onChange: function ( value ) {
								setAttributes( { radius: value } );
							},
						} ),

						el( components.SelectControl, {
							label: __( 'Proporzione del mosaico', 'crescendo' ),
							help: __( 'Si usa quando l’altezza è 0. Con un’altezza fissa vince l’altezza.', 'crescendo' ),
							value: attributes.ratio,
							options: [ { label: '16:9', value: '16/9' }, { label: '2:1', value: '2/1' }, { label: '21:9', value: '21/9' }, { label: '3:2', value: '3/2' }, { label: '4:3', value: '4/3' } ],
							onChange: function ( value ) {
								setAttributes( { ratio: value } );
							},
						} ),
						indexes.map( function ( index ) {
							var labels = {
								1: __( 'Foto 1 — grande a sinistra', 'crescendo' ),
								2: __( 'Foto 2 — destra sopra', 'crescendo' ),
								3: __( 'Foto 3 — destra sotto', 'crescendo' ),
								4: __( 'Foto 4 — fascia in basso (solo layout 4)', 'crescendo' ),
							};

							return el( ImagePicker, {
								key: index,
								index: index,
								label: labels[ index ],
								id: attributes[ 'image' + index + 'Id' ],
								url: attributes[ 'image' + index + 'Url' ],
								onChange: setImage,
								onRemove: removeImage,
							} );
						} )
					)
				),
				el(
					'section',
					blockProps,
					el(
						'div',
						{ className: 'crescendo-incubatore__inner' },
						el(
							'div',
							{ className: 'crescendo-incubatore__text' },
							el( blockEditor.RichText, {
								tagName: 'h2',
								className: 'crescendo-incubatore__title',
								style: titleStyle,
								value: attributes.title,
								onChange: function ( value ) {
									setAttributes( { title: value } );
								},
							} ),
							el( blockEditor.RichText, {
								tagName: 'p',
								className: 'crescendo-incubatore__desc',
								style: textStyle,
								value: attributes.text,
								onChange: function ( value ) {
									setAttributes( { text: value } );
								},
							} )
						),
						count
							? el( 'div', { className: 'crescendo-incubatore__mosaic' + ( mosaicHeight > 0 ? ' is-mosaic-fixed' : '' ), style: mosaicStyle }, tiles )
							: el( 'p', { className: 'components-base-control__help' }, __( 'Aggiungi 1-4 foto dal pannello Mosaico.', 'crescendo' ) )
					)
				)
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n );
