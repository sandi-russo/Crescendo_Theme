( function ( plugins, editPost, components, element, coreData, i18n, blockEditor ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useEntityProp = coreData.useEntityProp;

	function PaginaPanel() {
		var metaState = useEntityProp( 'postType', 'page', 'meta' );
		var meta = metaState[0] || {};
		var setMeta = metaState[1];

		function update( key, value ) {
			var next = Object.assign( {}, meta );
			next[ key ] = value;
			setMeta( next );
		}

		var logoId = parseInt( meta._crescendo_logo_id || 0, 10 );
		var logoMedia = window.wp.data.useSelect( function ( select ) {
			return logoId > 0 ? select( 'core' ).getMedia( logoId ) : null;
		}, [ logoId ] );

		return el(
			editPost.PluginDocumentSettingPanel,
			{
				name: 'crescendo-pagina',
				className: 'crescendo-pagina-panel',
				title: __( 'Logo della pagina', 'crescendo' ),
				initialOpen: false,
			},
			el( components.BaseControl, {
				label: __( 'Logo (facoltativo)', 'crescendo' ),
				help: __( 'Sulle pagine evento compare in basso a sinistra nello slideshow. Se vuoto si usa il logo dell\'edizione corrente.', 'crescendo' ),
			},
				el( blockEditor.MediaUploadCheck, null,
					el( blockEditor.MediaUpload, {
						allowedTypes: [ 'image' ],
						value: logoId,
						onSelect: function ( media ) { update( '_crescendo_logo_id', media.id ); },
						render: function ( open ) {
							return el( 'div', { style: { display: 'flex', alignItems: 'center', gap: '12px', flexWrap: 'wrap' } },
								logoMedia && logoMedia.source_url
									? el( 'img', { src: logoMedia.source_url, alt: '', style: { maxHeight: '40px', width: 'auto', background: '#fff', padding: '4px', borderRadius: '4px' } } )
									: null,
								el( components.Button, { variant: 'secondary', onClick: open.open },
									logoId ? __( 'Cambia logo', 'crescendo' ) : __( 'Scegli logo', 'crescendo' )
								),
								logoId
									? el( components.Button, { variant: 'tertiary', isDestructive: true, onClick: function () { update( '_crescendo_logo_id', 0 ); } }, __( 'Rimuovi', 'crescendo' ) )
									: null
							);
						},
					} )
				)
			)
		);
	}

	plugins.registerPlugin( 'crescendo-pagina-panel', { render: PaginaPanel } );
} )( window.wp.plugins, window.wp.editPost, window.wp.components, window.wp.element, window.wp.coreData, window.wp.i18n, window.wp.blockEditor );
