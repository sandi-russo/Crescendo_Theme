( function ( blocks, blockEditor, components, element, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'crescendo/partnership-evidenza', {
		edit: function ( props ) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();
			var partnerships = window.crescendoPartnerships || [];

			return el(
				'div',
				blockProps,
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Partnership', 'crescendo' ), initialOpen: true },
						el( components.SelectControl, {
							label: __( 'Partnership da mostrare', 'crescendo' ),
							help: __( 'Lascia «Automatica» per mostrare la partnership in corso più recente.', 'crescendo' ),
							value: String( attributes.id || 0 ),
							options: [ { label: __( 'Automatica', 'crescendo' ), value: '0' } ].concat(
								partnerships.map( function ( partnership ) {
									return { label: partnership.etichetta || partnership.title, value: String( partnership.id ) };
								} )
							),
							onChange: function ( value ) { setAttributes( { id: parseInt( value, 10 ) || 0 } ); },
						} )
					)
				),
				el( serverSideRender, {
					block: 'crescendo/partnership-evidenza',
					attributes: attributes,
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp.blocks, window.wp.blockEditor, window.wp.components, window.wp.element, window.wp.i18n, window.wp.serverSideRender );
