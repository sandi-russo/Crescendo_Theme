( function ( plugins, editPost, components, element, coreData, i18n, blockEditor ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;
	var useEntityProp = coreData.useEntityProp;

	function PartnershipPanel() {
		var metaState = useEntityProp( 'postType', 'partnership', 'meta' );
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
		var galleriaIds = Array.isArray( meta._crescendo_galleria )
			? meta._crescendo_galleria.map( function ( id ) { return parseInt( id, 10 ); } ).filter( Boolean )
			: [];

		return el(
			editPost.PluginDocumentSettingPanel,
			{
				name: 'crescendo-partnership',
				className: 'crescendo-partnership-panel',
				title: __( 'Dettagli partnership', 'crescendo' ),
				initialOpen: true,
			},
			el( components.TextControl, {
				label: __( 'Data d’inizio', 'crescendo' ),
				help: __( 'Serve per ordinare le partnership e per la barra in home.', 'crescendo' ),
				type: 'date',
				value: meta._crescendo_data_inizio || '',
				onChange: function ( value ) { update( '_crescendo_data_inizio', value || '' ); },
			} ),
			el( components.TextControl, {
				label: __( 'Data di fine (facoltativa)', 'crescendo' ),
				help: __( 'Se la data è passata la partnership risulta conclusa.', 'crescendo' ),
				type: 'date',
				value: meta._crescendo_data_fine || '',
				onChange: function ( value ) { update( '_crescendo_data_fine', value || '' ); },
			} ),
			el( components.TextControl, {
				label: __( 'Occhiello', 'crescendo' ),
				help: __( 'Compare accanto al titolo, es. «Prima edizione».', 'crescendo' ),
				value: meta._crescendo_occhiello || '',
				onChange: function ( value ) { update( '_crescendo_occhiello', value ); },
			} ),
			el( components.TextControl, {
				label: __( 'Link al sito del partner', 'crescendo' ),
				help: __( 'Compare come pulsante nella pagina della partnership.', 'crescendo' ),
				type: 'url',
				value: meta._crescendo_link || '',
				onChange: function ( value ) { update( '_crescendo_link', value ); },
			} ),
			el( components.BaseControl, {
				label: __( 'Logo (facoltativo)', 'crescendo' ),
				help: __( 'Compare in basso a sinistra su tutte le foto dello slideshow.', 'crescendo' ),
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
			),
			el( components.BaseControl, {
				label: __( 'Foto della galleria', 'crescendo' ),
				help: galleriaIds.length
					? galleriaIds.length + ' ' + __( 'foto aggiuntive oltre a quella in evidenza.', 'crescendo' )
					: __( "L'immagine in evidenza è la prima foto. Aggiungi qui le altre: la pagina le mostra nello slideshow.", 'crescendo' ),
			},
				el( blockEditor.MediaUploadCheck, null,
					el( blockEditor.MediaUpload, {
						allowedTypes: [ 'image' ],
						multiple: true,
						gallery: true,
						value: galleriaIds,
						onSelect: function ( media ) {
							var lista = Array.isArray( media ) ? media : [ media ];
							update( '_crescendo_galleria', lista.map( function ( item ) { return item.id; } ) );
						},
						render: function ( open ) {
							return el( components.Button, { variant: 'secondary', onClick: open.open },
								galleriaIds.length
									? __( 'Modifica foto aggiuntive', 'crescendo' )
									: __( 'Aggiungi foto aggiuntive', 'crescendo' )
							);
						},
					} )
				)
			)
		);
	}

	plugins.registerPlugin( 'crescendo-partnership-panel', { render: PartnershipPanel } );
} )( window.wp.plugins, window.wp.editPost, window.wp.components, window.wp.element, window.wp.coreData, window.wp.i18n, window.wp.blockEditor );
