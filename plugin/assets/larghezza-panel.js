( function ( blocks, blockEditor, components, element, i18n, compose, data, hooks ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	// Deve restare allineata a crescendo_larghezza_default() in inc/blocks.php.
	var DEFAULTS = {
		'crescendo/hero': true,
		'crescendo/testata': true,
		'crescendo/aree': true,
		'crescendo/numeri': true,
		'crescendo/team': true,
		'crescendo/onboard': true,
		'crescendo/dona': true,
		'crescendo/faq': true,
		'crescendo/citazione': true,
		'crescendo/incubatore': true,
		'crescendo/indice-podcast': true,
		'crescendo/footer': true,
		'crescendo/galleria': false,
		'crescendo/info-evento': false,
		'crescendo/edizioni': false,
		'crescendo/calendario': false,
		'crescendo/chiusura': false,
		'crescendo/modulo': false,
		'crescendo/link-partner': false,
		'crescendo/indice-eventi': false,
		'crescendo/indice-partnership': false,
		'crescendo/eventi-principali': false,
		'crescendo/attivita': false,
		'crescendo/countdown': false,
		'crescendo/dettagli-evento': false,
		'crescendo/sidebar-evento': false,
		'crescendo/foto-evento': false
	};
	var SUPPORTED = Object.keys( DEFAULTS );

	hooks.addFilter( 'blocks.registerBlockType', 'crescendo/larghezza-attributo', function ( settings, name ) {
		if ( 0 !== name.indexOf( 'crescendo/' ) || -1 === SUPPORTED.indexOf( name ) ) {
			return settings;
		}

		settings.attributes = settings.attributes || {};

		if ( settings.attributes.crescendoFull ) {
			return settings;
		}

		settings.attributes.crescendoFull = {
			type: 'boolean',
			default: DEFAULTS[ name ]
		};

		return settings;
	} );

	var withPanel = compose.createHigherOrderComponent( function ( BlockEdit ) {
		return function ( props ) {
			var name = props.name;
			var isCrescendo = 0 === name.indexOf( 'crescendo/' );
			var supportedCrescendo = -1 !== SUPPORTED.indexOf( name );
			var type = data.select( 'core/blocks' ).getBlockType( name );
			var alignSupport = type && type.supports ? type.supports.align : false;
			var canAlign = alignSupport === true || ( Array.isArray( alignSupport ) && -1 !== alignSupport.indexOf( 'full' ) );

			if ( ! ( isCrescendo && supportedCrescendo ) && ! canAlign ) {
				return el( BlockEdit, props );
			}

			var full = isCrescendo ? props.attributes.crescendoFull !== false : props.attributes.align === 'full';

			return el(
				element.Fragment,
				null,
				el( BlockEdit, props ),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Larghezza', 'crescendo' ), initialOpen: false },
						el( components.ToggleControl, {
							label: __( 'A tutta larghezza', 'crescendo' ),
							help: __( 'Se attivo, il blocco esce dal contenitore da 1200 px. Se spento resta nella colonna centrale.', 'crescendo' ),
							checked: !! full,
							onChange: function ( value ) {
								if ( isCrescendo ) {
									props.setAttributes( { crescendoFull: value, align: value ? 'full' : undefined } );
								} else {
									props.setAttributes( { align: value ? 'full' : undefined } );
								}
							}
						} )
					)
				)
			);
		};
	}, 'withCrescendoLarghezza' );

	hooks.addFilter( 'editor.BlockEdit', 'crescendo/larghezza-pannello', withPanel );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.compose, window.wp.data, window.wp.hooks );
