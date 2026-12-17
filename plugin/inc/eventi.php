<?php
/**
 * Tipo di contenuto Eventi: campi, tassonomie e stato calcolato.
 *
 * I dati si inseriscono nel pannello laterale dell'editor a blocchi
 * (vedi inc/eventi-panel.php); la descrizione resta libera in Gutenberg.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Campi dell'evento: chiave => tipo.
 *
 * @return array<string, string>
 */
function crescendo_evento_fields(): array {
	return array(
		'data_inizio'       => 'string',
		'ora_inizio'        => 'string',
		'ora_fine'          => 'string',
		'anno'              => 'string',
		'descrizione'       => 'string',
		'occhiello'         => 'string',
		'occhiello_nascondi' => 'string',
		'sottotitolo'       => 'string',
		'spese'             => 'string',
		'logo_id'           => 'integer',
		'data_fine'         => 'string',
		'luogo'             => 'string',
		'indirizzo'         => 'string',
		'ingresso'          => 'string',
		'prezzo'            => 'string',
		'link_iscrizione'   => 'string',
		'modulo_id'         => 'integer',
		'mostra_iscrizione' => 'string',
		'mostra_limite'     => 'string',
		'pagina_id'         => 'integer',
		'album_url'         => 'string',
		'risorse'           => 'string',
		'in_evidenza'       => 'boolean',
	);
}

add_filter(
	'manage_evento_posts_columns',
	static function ( array $columns ): array {
		$out = array();

		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$label = __( 'Pubblicato', 'crescendo' );
			}

			$out[ $key ] = $label;

			if ( 'title' === $key ) {
				$out['crescendo_data']     = __( 'Data evento', 'crescendo' );
				$out['crescendo_evidenza'] = __( 'In evidenza', 'crescendo' );
			}
		}

		return $out;
	}
);

add_action(
	'manage_evento_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		if ( 'crescendo_data' === $column ) {
			$range = function_exists( 'crescendo_evento_data_range' ) ? crescendo_evento_data_range( $post_id, true ) : '';
			$anno  = (string) get_post_meta( $post_id, '_crescendo_anno', true );

			echo '' !== $range ? esc_html( $range ) : ( '' !== $anno ? esc_html( $anno ) : '—' );
			return;
		}

		if ( 'crescendo_evidenza' === $column ) {
			echo get_post_meta( $post_id, '_crescendo_in_evidenza', true ) ? '★' : '—';
		}
	},
	10,
	2
);

/**
 * Elenco degli eventi per i pannelli dell'editor.
 *
 * @return array<int, array<string, mixed>>
 */
function crescendo_eventi_editor_list(): array {
	static $cache = null;

	if ( is_array( $cache ) ) {
		return $cache;
	}

	$statuses = array( 'publish', 'draft', 'pending' );

	if ( current_user_can( 'read_private_posts' ) ) {
		$statuses[] = 'private';
	}

	$eventi = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => $statuses,
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	$out = array();

	foreach ( $eventi as $evento ) {
		$mostra = get_post_meta( $evento->ID, '_crescendo_mostra_iscrizione', true );

		$out[] = array(
			'id'       => (int) $evento->ID,
			'title'    => '' !== $evento->post_title ? $evento->post_title : __( '(senza titolo)', 'crescendo' ),
			'status'   => (string) $evento->post_status,
			'moduloId' => absint( get_post_meta( $evento->ID, '_crescendo_modulo_id', true ) ),
			'mostra'     => '0' !== (string) $mostra,
			'link'       => (string) get_post_meta( $evento->ID, '_crescendo_link_iscrizione', true ),
			'paginaId'   => absint( get_post_meta( $evento->ID, '_crescendo_pagina_id', true ) ),
			'dataInizio' => (string) get_post_meta( $evento->ID, '_crescendo_data_inizio', true ),
			'dataFine'   => (string) get_post_meta( $evento->ID, '_crescendo_data_fine', true ),
			'album'      => (string) get_post_meta( $evento->ID, '_crescendo_album_url', true ),
		);
	}

	$cache = $out;

	return $cache;
}

/**
 * Pagine madri per il selettore del blocco "Eventi principali".
 *
 * @return array<int, array<string, mixed>>
 */
function crescendo_pagine_madri_editor_list(): array {
	$pagine = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'meta_key'       => '_crescendo_pagina_madre', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	$out = array();

	foreach ( $pagine as $pagina ) {
		// Le pagine master delle famiglie compaiono già tra le famiglie.
		if ( function_exists( 'crescendo_famiglia_da_pagina' ) && crescendo_famiglia_da_pagina( (int) $pagina->ID ) > 0 ) {
			continue;
		}

		$corrente = crescendo_evento_corrente_pagina( (int) $pagina->ID );
		$testo    = '';

		if ( $corrente ) {
			$testo = wp_strip_all_tags( '' !== $corrente->post_excerpt ? $corrente->post_excerpt : $corrente->post_content );
			$testo = wp_trim_words( $testo, 26, '…' );
		}

		$out[] = array(
			'id'    => (int) $pagina->ID,
			'title' => '' !== $pagina->post_title ? $pagina->post_title : __( '(senza titolo)', 'crescendo' ),
			'data'  => $corrente ? crescendo_evento_data_range( (int) $corrente->ID, true ) : '',
			'luogo' => $corrente ? (string) get_post_meta( (int) $corrente->ID, '_crescendo_luogo', true ) : '',
			'testo' => $testo,
		);
	}

	return $out;
}

add_action(
	'init',
	static function (): void {
		register_post_type(
			'evento',
			array(
				'labels'        => array(
					'name'          => __( 'Eventi', 'crescendo' ),
					'singular_name' => __( 'Evento', 'crescendo' ),
					'add_new_item'  => __( 'Nuovo evento', 'crescendo' ),
					'edit_item'     => __( 'Modifica evento', 'crescendo' ),
					'menu_name'     => __( 'Eventi', 'crescendo' ),
				),
				'public'        => true,
				'has_archive'   => false, // /eventi/ è una pagina normale, non un archivio.
				'rewrite'       => array( 'slug' => 'eventi' ),
				'menu_icon'     => 'dashicons-calendar-alt',
				'menu_position' => 20,
				'show_in_rest'  => true,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
			)
		);

		register_taxonomy(
			'area',
			array( 'evento' ),
			array(
				'labels'       => array(
					'name'          => __( 'Aree', 'crescendo' ),
					'singular_name' => __( 'Area', 'crescendo' ),
				),
				'public'       => true,
				'hierarchical' => false,
				'show_in_rest' => true,
				'rewrite'      => array( 'slug' => 'area' ),
			)
		);

		register_taxonomy(
			'stato',
			array( 'evento' ),
			array(
				'public'       => false,
				'show_ui'      => false,
				'show_in_rest' => false,
				'hierarchical' => false,
			)
		);

		foreach ( array( 'in-programma', 'concluso' ) as $term ) {
			if ( ! term_exists( $term, 'stato' ) ) {
				wp_insert_term( $term, 'stato' );
			}
		}

		foreach ( crescendo_evento_fields() as $key => $type ) {
			register_post_meta(
				'evento',
				'_crescendo_' . $key,
				array(
					'type'              => $type,
					'single'            => true,
					'show_in_rest'      => true,
					'default'           => 'mostra_iscrizione' === $key ? '1' : ( in_array( $key, array( 'modulo_id', 'pagina_id', 'logo_id' ), true ) ? 0 : ( 'in_evidenza' === $key ? false : '' ) ),
					'sanitize_callback' => 'crescendo_evento_sanitize_meta',
					'auth_callback'     => static function (): bool {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}

		// Video tutorial dell'evento: compaiono nella sezione Tutorial del template.
		register_post_meta(
			'evento',
			'_crescendo_video_tutorial',
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'id'     => array( 'type' => 'integer' ),
								'titolo' => array( 'type' => 'string' ),
								'label'  => array( 'type' => 'string' ),
								'descrizione' => array( 'type' => 'string' ),
							),
						),
					),
				),
				'default'           => array(),
				'sanitize_callback' => static function ( $value ): array {
					$voci = array();

					foreach ( (array) $value as $voce ) {
						if ( is_array( $voce ) ) {
							$id     = absint( $voce['id'] ?? 0 );
							$titolo = sanitize_text_field( (string) ( $voce['titolo'] ?? '' ) );
							$label  = sanitize_text_field( (string) ( $voce['label'] ?? '' ) );
							$descrizione = sanitize_text_field( (string) ( $voce['descrizione'] ?? '' ) );
						} else {
							$id     = absint( $voce );
							$titolo = '';
							$label  = '';
							$descrizione = '';
						}

						if ( $id > 0 ) {
							$voci[] = array(
								'id'     => $id,
								'titolo' => $titolo,
								'label'  => $label,
								'descrizione' => $descrizione,
							);
						}
					}

					return $voci;
				},
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		// Foto aggiuntive dell'evento: la prima della galleria è l'immagine in evidenza.
		register_post_meta(
			'evento',
			'_crescendo_galleria',
			array(
				'type'              => 'array',
				'single'            => true,
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
				'default'           => array(),
				'sanitize_callback' => static function ( $value ): array {
					return array_values( array_unique( array_filter( array_map( 'absint', (array) $value ) ) ) );
				},
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
);

/**
 * Sanitizza un campo evento.
 *
 * @param mixed  $value Valore.
 * @param string $meta_key Chiave completa.
 * @param string $object_type Tipo oggetto.
 * @param string $object_subtype Sottotipo.
 * @return mixed
 */
function crescendo_evento_sanitize_meta( $value, string $meta_key, string $object_type, string $object_subtype ) {
	unset( $object_type );

	if ( 'evento' !== $object_subtype ) {
		return $value;
	}

	$key = str_replace( '_crescendo_', '', $meta_key );

	switch ( $key ) {
		case 'data_inizio':
		case 'data_fine':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $value ) ? (string) $value : '';

		case 'ora_inizio':
		case 'ora_fine':
			return preg_match( '/^\d{2}:\d{2}$/', (string) $value ) ? (string) $value : '';

		case 'anno':
			$anno = trim( (string) $value );

			return preg_match( '/^\d{4}$/', $anno ) ? $anno : '';

		case 'descrizione':
			return wp_kses_post( (string) $value );

		case 'occhiello':
			return sanitize_text_field( (string) $value );

		case 'sottotitolo':
			return sanitize_text_field( (string) $value );

		case 'occhiello_nascondi':
			return ( false === $value || 0 === $value || '0' === (string) $value || '' === (string) $value ) ? '0' : '1';

		case 'spese':
			return crescendo_evento_spese_sanitizza( $value );

		case 'ingresso':
			return in_array( (string) $value, array( 'gratuito', 'pagamento' ), true ) ? (string) $value : 'gratuito';

		case 'prezzo':
			return sanitize_text_field( (string) $value );

		case 'link_iscrizione':
			return esc_url_raw( (string) $value );

		case 'modulo_id':
			return absint( $value );

		case 'logo_id':
			return absint( $value );

		case 'pagina_id':
			$pagina_id = absint( $value );

			return $pagina_id > 0 && 'page' === get_post_type( $pagina_id ) ? $pagina_id : 0;

		case 'album_url':
			return esc_url_raw( (string) $value );

		case 'risorse':
			$voci = is_array( $value ) ? $value : json_decode( (string) $value, true );

			if ( ! is_array( $voci ) ) {
				return '';
			}

			$pulite = array();

			foreach ( $voci as $voce ) {
				if ( ! is_array( $voce ) ) {
					continue;
				}

				$etichetta = sanitize_text_field( (string) ( $voce['etichetta'] ?? '' ) );
				$url       = esc_url_raw( (string) ( $voce['url'] ?? '' ) );

				if ( '' === $etichetta || '' === $url ) {
					continue;
				}

				$pulite[] = array(
					'etichetta' => $etichetta,
					'url'       => $url,
				);

				if ( count( $pulite ) >= 8 ) {
					break;
				}
			}

			return $pulite ? (string) wp_json_encode( $pulite ) : '';

		case 'mostra_iscrizione':
			return ( false === $value || 0 === $value || '0' === (string) $value || '' === (string) $value ) ? '0' : '1';

		case 'mostra_limite':
			return ( false === $value || 0 === $value || '0' === (string) $value || '' === (string) $value ) ? '0' : '1';

		case 'in_evidenza':
			return (bool) $value;

		default:
			return sanitize_text_field( (string) $value );
	}
}

add_action(
	'save_post_evento',
	static function ( int $post_id ): void {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		crescendo_evento_update_stato( $post_id );
	},
	10,
	1
);

/**
 * Porta il prezzo dell'evento nella quota del modulo collegato.
 *
 * @param int $event_id ID evento.
 */
function crescendo_evento_sincronizza_modulo( int $event_id ): void {
	if ( 'evento' !== get_post_type( $event_id ) ) {
		return;
	}

	$modulo_id = absint( get_post_meta( $event_id, '_crescendo_modulo_id', true ) );

	if ( $modulo_id <= 0 || 'modulo' !== get_post_type( $modulo_id ) ) {
		return;
	}

	if ( 'pagamento' !== (string) get_post_meta( $event_id, '_crescendo_ingresso', true ) ) {
		return;
	}

	$prezzo = trim( (string) get_post_meta( $event_id, '_crescendo_prezzo', true ) );
	$numero = (float) str_replace( ',', '.', preg_replace( '/[^0-9,.]/', '', $prezzo ) );

	if ( $numero <= 0 || ! function_exists( 'crescendo_modulo_impostazioni' ) ) {
		return;
	}

	$impostazioni = crescendo_modulo_impostazioni( $modulo_id );

	if ( ! is_array( $impostazioni ) || abs( (float) ( $impostazioni['quota'] ?? 0 ) - $numero ) < 0.005 ) {
		return;
	}

	$impostazioni['quota'] = round( $numero, 2 );

	update_post_meta( $modulo_id, '_crescendo_modulo_impostazioni', $impostazioni );
}

add_action(
	'rest_after_insert_evento',
	static function ( $post ): void {
		if ( $post instanceof WP_Post ) {
			crescendo_evento_sincronizza_modulo( (int) $post->ID );
		}
	},
	10,
	1
);

/**
 * Rimuove solo i blocchi titolo/paragrafo vuoti, senza riscrivere il resto.
 *
 * @param string $content Contenuto.
 * @return string
 */
function crescendo_evento_pulisci_segnaposto( string $content ): string {
	$content = (string) preg_replace(
		'/<!-- wp:heading[^>]*-->\s*<h[1-6][^>]*>\s*<\/h[1-6]>\s*<!-- \/wp:heading -->/iu',
		'',
		$content
	);

	$content = (string) preg_replace(
		'/<!-- wp:paragraph[^>]*-->\s*<p[^>]*>\s*(?:&nbsp;|\x{00A0})?\s*<\/p>\s*<!-- \/wp:paragraph -->/iu',
		'',
		$content
	);

	return trim( $content );
}

/**
 * Pulisce i segnaposto al salvataggio, senza toccare gli altri blocchi.
 */
add_filter(
	'wp_insert_post_data',
	static function ( array $data ): array {
		if ( isset( $data['post_type'], $data['post_content'] ) && 'evento' === $data['post_type'] ) {
			$data['post_content'] = crescendo_evento_pulisci_segnaposto( (string) $data['post_content'] );
		}

		return $data;
	},
	10,
	1
);

/**
 * Pulizia una tantum sicura degli eventi esistenti.
 */
add_action(
	'admin_init',
	static function (): void {
		if ( get_option( 'crescendo_pulizia_segnaposto_v2' ) ) {
			return;
		}

		$eventi = get_posts(
			array(
				'post_type'      => 'evento',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		foreach ( $eventi as $evento_id ) {
			$post = get_post( (int) $evento_id );

			if ( ! $post ) {
				continue;
			}

			$pulito = crescendo_evento_pulisci_segnaposto( $post->post_content );

			if ( $pulito !== $post->post_content ) {
				wp_update_post(
					array(
						'ID'           => (int) $evento_id,
						'post_content' => $pulito,
					)
				);
			}
		}

		update_option( 'crescendo_pulizia_segnaposto_v2', '1' );
	}
);

/**
 * Calcola lo stato dell'evento dalla data.
 *
 * @param int $post_id ID evento.
 */
function crescendo_evento_update_stato( int $post_id ): void {
	$data = (string) get_post_meta( $post_id, '_crescendo_data_inizio', true );
	$anno = (string) get_post_meta( $post_id, '_crescendo_anno', true );
	$oggi = current_time( 'Y-m-d' );
	$concluso = false;

	if ( '' !== $data ) {
		$concluso = $data < $oggi;
	} elseif ( '' !== $anno ) {
		$concluso = (int) $anno < (int) current_time( 'Y' );
	}

	wp_set_object_terms( $post_id, $concluso ? 'concluso' : 'in-programma', 'stato', false );
}

add_action(
	'admin_menu',
	static function (): void {
		remove_meta_box( 'postcustom', 'evento', 'normal' );
	}
);

add_filter(
	'get_the_archive_title_prefix',
	static function (): string {
		return '';
	}
);

/* -------------------------------------------------------------------------
 * Edizioni collegate alla pagina madre
 * ---------------------------------------------------------------------- */

/**
 * Eventi pubblicati collegati a una pagina madre, ordinati per data.
 *
 * @param int $page_id ID della pagina.
 * @return WP_Post[]
 */
function crescendo_eventi_pagina( int $page_id ): array {
	static $cache = array();

	if ( $page_id <= 0 ) {
		return array();
	}

	if ( isset( $cache[ $page_id ] ) ) {
		return $cache[ $page_id ];
	}

	$term_id = function_exists( 'crescendo_famiglia_da_pagina' ) ? crescendo_famiglia_da_pagina( $page_id ) : 0;

	$args = array(
		'post_type'      => 'evento',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
	);

	if ( $term_id > 0 ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			array(
				'taxonomy' => 'famiglia',
				'field'    => 'term_id',
				'terms'    => $term_id,
			),
		);
	} else {
		$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_crescendo_pagina_id',
				'value'   => $page_id,
				'compare' => '=',
				'type'    => 'NUMERIC',
			),
		);
	}

	$eventi = get_posts( $args );

	// Riserva per le vecchie edizioni collegate solo alla pagina, senza termine.
	if ( ! $eventi && $term_id > 0 ) {
		$eventi = get_posts(
			array(
				'post_type'      => 'evento',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'     => '_crescendo_pagina_id',
						'value'   => $page_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
	}

	usort(
		$eventi,
		static function ( WP_Post $a, WP_Post $b ): int {
			$ordine_a = function_exists( 'crescendo_evento_data_ordine' ) ? crescendo_evento_data_ordine( (int) $a->ID ) : '';
			$ordine_b = function_exists( 'crescendo_evento_data_ordine' ) ? crescendo_evento_data_ordine( (int) $b->ID ) : '';

			if ( $ordine_a === $ordine_b ) {
				return (int) $a->ID <=> (int) $b->ID;
			}

			return strcmp( $ordine_a, $ordine_b );
		}
	);

	$cache[ $page_id ] = $eventi;

	return $cache[ $page_id ];
}

/**
 * Edizione corrente di una pagina: la prossima in corso o, se non c'è,
 * la più recente già conclusa.
 *
 * @param int $page_id ID della pagina.
 * @return WP_Post|null
 */
function crescendo_evento_corrente_pagina( int $page_id ): ?WP_Post {
	static $cache = array();

	if ( array_key_exists( $page_id, $cache ) ) {
		return $cache[ $page_id ];
	}

	$eventi = crescendo_eventi_pagina( $page_id );
	$attuale = null;
	$passato = null;
	$attuale_ordine = '';
	$passato_ordine = '';

	foreach ( $eventi as $evento ) {
		$ordine = function_exists( 'crescendo_evento_data_ordine' ) ? crescendo_evento_data_ordine( (int) $evento->ID ) : '';

		if ( '' === $ordine ) {
			continue;
		}

		if ( ! crescendo_evento_concluso( (int) $evento->ID ) ) {
			if ( ! $attuale || $ordine < $attuale_ordine ) {
				$attuale        = $evento;
				$attuale_ordine = $ordine;
			}
		} elseif ( ! $passato || $ordine > $passato_ordine ) {
			$passato        = $evento;
			$passato_ordine = $ordine;
		}
	}

	$cache[ $page_id ] = $attuale ? $attuale : $passato;

	return $cache[ $page_id ];
}

/**
 * Indica se un'edizione è conclusa (dopo la data di fine, o di inizio).
 *
 * @param int $event_id ID evento.
 * @return bool
 */
function crescendo_evento_concluso( int $event_id ): bool {
	$fine = (string) get_post_meta( $event_id, '_crescendo_data_fine', true );

	if ( '' === $fine ) {
		$fine = (string) get_post_meta( $event_id, '_crescendo_data_inizio', true );
	}

	if ( '' !== $fine ) {
		return $fine < current_time( 'Y-m-d' );
	}

	$anno = (string) get_post_meta( $event_id, '_crescendo_anno', true );

	return '' !== $anno && (int) $anno < (int) current_time( 'Y' );
}

/**
 * Indica se una pagina ha un'edizione futura o in corso.
 *
 * @param int $page_id ID della pagina.
 * @return bool
 */
function crescendo_pagina_ha_eventi_futuri( int $page_id ): bool {
	$corrente = crescendo_evento_corrente_pagina( $page_id );

	return $corrente && ! crescendo_evento_concluso( (int) $corrente->ID );
}

/**
 * Edizioni passate di una pagina, esclusa quella corrente.
 *
 * @param int $page_id ID della pagina.
 * @param int $escludi ID da escludere.
 * @return WP_Post[]
 */
function crescendo_evento_edizioni_pagina( int $page_id, int $escludi = 0 ): array {
	$eventi = array_values(
		array_filter(
			crescendo_eventi_pagina( $page_id ),
			static function ( WP_Post $evento ) use ( $escludi ): bool {
				if ( (int) $evento->ID === $escludi ) {
					return false;
				}

				return crescendo_evento_concluso( (int) $evento->ID );
			}
		)
	);

	usort(
		$eventi,
		static function ( WP_Post $a, WP_Post $b ): int {
			$ordine_a = crescendo_evento_data_ordine( (int) $a->ID );
			$ordine_b = crescendo_evento_data_ordine( (int) $b->ID );

			return strcmp( $ordine_b, $ordine_a );
		}
	);

	return $eventi;
}

/**
 * Intervallo di date leggibile di un evento.
 *
 * @param int  $event_id ID evento.
 * @param bool $con_anno Se includere l'anno.
 * @return string
 */
function crescendo_evento_data_range( int $event_id, bool $con_anno = true ): string {
	$inizio = (string) get_post_meta( $event_id, '_crescendo_data_inizio', true );
	$fine   = (string) get_post_meta( $event_id, '_crescendo_data_fine', true );

	if ( '' === $inizio ) {
		return '';
	}

	$ts_inizio = (int) strtotime( $inizio );
	$ts_fine   = '' !== $fine ? (int) strtotime( $fine ) : $ts_inizio;

	if ( $ts_fine <= $ts_inizio ) {
		return date_i18n( $con_anno ? 'd F Y' : 'd F', $ts_inizio );
	}

	$mese_inizio = date_i18n( 'F', $ts_inizio );
	$mese_fine   = date_i18n( 'F', $ts_fine );
	$anno_inizio = date_i18n( 'Y', $ts_inizio );
	$anno_fine   = date_i18n( 'Y', $ts_fine );

	if ( $mese_inizio === $mese_fine && $anno_inizio === $anno_fine ) {
		return date_i18n( 'd', $ts_inizio ) . '–' . date_i18n( $con_anno ? 'd F Y' : 'd F', $ts_fine );
	}

	if ( $anno_inizio === $anno_fine ) {
		return date_i18n( 'd F', $ts_inizio ) . ' – ' . date_i18n( $con_anno ? 'd F Y' : 'd F', $ts_fine );
	}

	return date_i18n( $con_anno ? 'd F Y' : 'd F', $ts_inizio ) . ' – ' . date_i18n( $con_anno ? 'd F Y' : 'd F', $ts_fine );
}

/**
 * Orario leggibile: inizio, fine, oppure entrambi.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_orario( int $event_id ): string {
	$inizio = trim( (string) get_post_meta( $event_id, '_crescendo_ora_inizio', true ) );
	$fine   = trim( (string) get_post_meta( $event_id, '_crescendo_ora_fine', true ) );

	if ( '' === $inizio && '' === $fine ) {
		return '';
	}

	if ( '' === $fine ) {
		return $inizio;
	}

	if ( '' === $inizio ) {
		return $fine;
	}

	return $inizio . ' – ' . $fine;
}

/**
 * Voci della suddivisione della spesa.
 *
 * Il valore è salvato come JSON: [{"voce":"Materiale","importo":"5"}].
 *
 * @param int $event_id ID evento.
 * @return array<int, array{voce: string, importo: string}>
 */
function crescendo_evento_spese( int $event_id ): array {
	$raw = get_post_meta( $event_id, '_crescendo_spese', true );
	$raw = is_array( $raw ) ? wp_json_encode( $raw ) : (string) $raw;
	$data = json_decode( $raw, true );

	if ( ! is_array( $data ) ) {
		return array();
	}

	$voci = array();

	foreach ( $data as $voce ) {
		if ( ! is_array( $voce ) ) {
			continue;
		}

		$nome    = trim( sanitize_text_field( (string) ( $voce['voce'] ?? '' ) ) );
		$importo = trim( sanitize_text_field( (string) ( $voce['importo'] ?? '' ) ) );

		if ( '' === $nome && '' === $importo ) {
			continue;
		}

		$voci[] = array(
			'voce'    => $nome,
			'importo' => $importo,
		);

		if ( count( $voci ) >= 12 ) {
			break;
		}
	}

	return $voci;
}

/**
 * Sanitizza le voci della suddivisione (arrivano come stringa JSON).
 *
 * @param mixed $value Valore ricevuto.
 * @return string JSON pulito.
 */
function crescendo_evento_spese_sanitizza( $value ): string {
	$value = is_array( $value ) ? wp_json_encode( $value ) : (string) $value;
	$data  = json_decode( $value, true );

	if ( ! is_array( $data ) ) {
		return '';
	}

	$voci = array();

	foreach ( $data as $voce ) {
		if ( ! is_array( $voce ) ) {
			continue;
		}

		$nome    = trim( sanitize_text_field( (string) ( $voce['voce'] ?? '' ) ) );
		$importo = trim( sanitize_text_field( (string) ( $voce['importo'] ?? '' ) ) );

		if ( '' === $nome && '' === $importo ) {
			continue;
		}

		$voci[] = array(
			'voce'    => $nome,
			'importo' => $importo,
		);

		if ( count( $voci ) >= 12 ) {
			break;
		}
	}

	return $voci ? (string) wp_json_encode( $voci ) : '';
}

/**
 * Occhiello dell'evento (o dell'edizione corrente di una pagina madre).
 *
 * @param int $post_id ID evento o pagina.
 * @return string
 */
function crescendo_evento_occhiello( int $post_id ): string {
	$evento_id = $post_id;

	if ( 'page' === get_post_type( $post_id ) ) {
		$corrente  = crescendo_evento_corrente_pagina( $post_id );
		$evento_id = $corrente ? (int) $corrente->ID : 0;
	}

	if ( $evento_id <= 0 || 'evento' !== get_post_type( $evento_id ) ) {
		return '';
	}

	return trim( (string) get_post_meta( $evento_id, '_crescendo_occhiello', true ) );
}

/**
 * Prezzo leggibile: se manca il simbolo dell'euro lo aggiunge.
 *
 * @param string $prezzo Prezzo inserito.
 * @return string
 */
function crescendo_prezzo_formattato( string $prezzo ): string {
	$prezzo = trim( $prezzo );

	if ( '' === $prezzo ) {
		return '';
	}

	// Se c'è già un simbolo o una valuta, lascia com'è.
	if ( preg_match( '/€|eur|euro|\$/iu', $prezzo ) ) {
		return $prezzo;
	}

	// Solo numeri (anche con virgola o punto): aggiunge l'euro.
	if ( preg_match( '/^\d+(?:[.,]\d{1,2})?$/', $prezzo ) ) {
		return $prezzo . ' €';
	}

	return $prezzo;
}

/**
 * Quota leggibile di un evento.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_quota( int $event_id ): string {
	$ingresso = (string) get_post_meta( $event_id, '_crescendo_ingresso', true );
	$prezzo   = trim( (string) get_post_meta( $event_id, '_crescendo_prezzo', true ) );

	if ( 'pagamento' === $ingresso ) {
		return '' !== $prezzo
			? sprintf( __( 'A pagamento — %s', 'crescendo' ), crescendo_prezzo_formattato( $prezzo ) )
			: __( 'A pagamento', 'crescendo' );
	}

	return __( 'Ingresso gratuito', 'crescendo' );
}

/**
 * ID delle foto di un evento, nell'ordine in cui compaiono.
 *
 * Prima la famiglia (master e galleria fissa), poi l'edizione (immagine in
 * evidenza e foto aggiuntive). La prima è la copertina dell'hero.
 *
 * @param int $event_id ID evento.
 * @return array<int, int>
 */
function crescendo_evento_foto_ids( int $event_id ): array {
	if ( $event_id <= 0 || 'evento' !== get_post_type( $event_id ) ) {
		return array();
	}

	$ids = array();

	if ( function_exists( 'crescendo_evento_famiglia_id' ) ) {
		$term_id = crescendo_evento_famiglia_id( $event_id );

		if ( $term_id > 0 ) {
			$master = crescendo_famiglia_immagine( $term_id );

			if ( $master > 0 ) {
				$ids[] = (int) $master;
			}

			foreach ( crescendo_famiglia_galleria( $term_id ) as $foto ) {
				$ids[] = (int) $foto;
			}
		}
	}

	$thumb = (int) get_post_thumbnail_id( $event_id );

	if ( $thumb > 0 ) {
		$ids[] = $thumb;
	}

	foreach ( (array) get_post_meta( $event_id, '_crescendo_galleria', true ) as $foto ) {
		$ids[] = (int) $foto;
	}

	return array_values( array_unique( array_filter( $ids ) ) );
}

/**
 * La foto che fa da copertina nell'hero della scheda evento.
 *
 * È la prima della stessa lista usata dalla fila foto: così l'hero e la
 * fila non mostrano mai la stessa immagine due volte.
 *
 * @param int $event_id ID evento.
 * @return int ID allegato, 0 se non c'è.
 */
function crescendo_evento_copertina_id( int $event_id ): int {
	$ids = crescendo_evento_foto_ids( $event_id );

	return $ids ? (int) $ids[0] : 0;
}

/**
 * Foto di un evento: famiglia (master + galleria fissa) e edizione.
 *
 * @param int    $event_id ID evento.
 * @param string $size     Dimensione richiesta.
 * @param int    $escludi  Foto da non ripetere (di solito la copertina dell'hero).
 * @return array<int, array<string, mixed>>
 */
function crescendo_evento_immagini( int $event_id, string $size = 'large', int $escludi = 0 ): array {
	$ids = crescendo_evento_foto_ids( $event_id );

	if ( $escludi > 0 ) {
		$ids = array_values( array_diff( $ids, array( $escludi ) ) );
	}

	$out = array();

	foreach ( $ids as $id ) {
		$url = wp_get_attachment_image_url( $id, $size );

		if ( ! $url ) {
			continue;
		}

		$out[] = array(
			'id'  => $id,
			'url' => $url,
			'alt' => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
		);
	}

	return $out;
}

/**
 * Descrizione delle card di un evento.
 *
 * Ordine: descrizione della famiglia (campo nelle card), poi prime righe del
 * suo contenuto fisso, infine eventuali descrizioni legacy dell'evento.
 * Restituisce HTML inline, da stampare con wp_kses_post.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_descrizione_html( int $event_id ): string {
	$event_id = absint( $event_id );

	if ( $event_id <= 0 || 'evento' !== get_post_type( $event_id ) ) {
		return '';
	}

	if ( function_exists( 'crescendo_evento_famiglia_id' ) && function_exists( 'crescendo_famiglia_testo_card' ) ) {
		$term_id = crescendo_evento_famiglia_id( $event_id );

		if ( $term_id > 0 ) {
			$famiglia = crescendo_famiglia_testo_card( $term_id );

			if ( '' !== trim( wp_strip_all_tags( $famiglia ) ) ) {
				return $famiglia;
			}
		}
	}

	$descrizione = (string) get_post_meta( $event_id, '_crescendo_descrizione', true );

	if ( '' === trim( wp_strip_all_tags( $descrizione ) ) ) {
		return '';
	}

	if ( function_exists( 'crescendo_testo_primo_paragrafo' ) ) {
		return crescendo_testo_primo_paragrafo( $descrizione );
	}

	return $descrizione;
}

/**
 * Ripulisce la descrizione per la card: solo formattazione in linea.
 *
 * La card intera è un link, quindi niente link annidati: si tengono
 * grassetto, corsivo, sottolineato e a capo.
 *
 * @param string $html HTML della descrizione.
 * @return string
 */
function crescendo_descrizione_card_html( string $html ): string {
	return (string) wp_kses(
		$html,
		array(
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'u'      => array(),
			'br'     => array(),
			'span'   => array(),
		)
	);
}

/**
 * Stessa descrizione in testo semplice, per SEO, elenchi e riassunti.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_descrizione_testo( int $event_id ): string {
	$testo = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( crescendo_evento_descrizione_html( $event_id ) ) ) );

	if ( '' !== $testo ) {
		return $testo;
	}

	$post = get_post( $event_id );

	if ( ! $post || 'evento' !== $post->post_type ) {
		return '';
	}

	$fallback = '' !== trim( (string) $post->post_excerpt ) ? (string) $post->post_excerpt : (string) $post->post_content;

	return trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $fallback ) ) );
}

/**
 * La descrizione delle card alimenta anche get_the_excerpt.
 *
 * @param string  $excerpt Riassunto.
 * @param WP_Post $post    Post.
 * @return string
 */
add_filter(
	'get_the_excerpt',
	static function ( string $excerpt, $post ): string {
		if ( $post instanceof WP_Post && 'evento' === $post->post_type ) {
			$descrizione = crescendo_evento_descrizione_testo( $post->ID );

			if ( '' !== $descrizione ) {
				return $descrizione;
			}
		}

		return $excerpt;
	},
	10,
	2
);

/**
 * Aggiunge gli id alle intestazioni del testo evento, per l'indice rapido.
 *
 * @param string $content Contenuto.
 * @return string
 */
add_filter(
	'the_content',
	static function ( string $content ): string {
		if ( ! is_singular( 'evento' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$usati = array();

		return (string) preg_replace_callback(
			'/<h([23])([^>]*)>(.*?)<\/h\1>/is',
			static function ( array $match ) use ( &$usati ): string {
				if ( preg_match( '/\sid=["\']([^"\']+)["\']/', $match[2], $esistente ) ) {
					$usati[ $esistente[1] ] = true;
					return $match[0];
				}

				$testo = trim( wp_strip_all_tags( $match[3] ) );

				if ( '' === $testo ) {
					return $match[0];
				}

				$base = sanitize_title( $testo );

				if ( '' === $base ) {
					$base = 'sezione';
				}

				$id = $base;
				$n  = 2;

				while ( isset( $usati[ $id ] ) ) {
					$id = $base . '-' . $n;
					$n++;
				}

				$usati[ $id ] = true;

				return '<h' . $match[1] . $match[2] . ' id="' . esc_attr( $id ) . '">' . $match[3] . '</h' . $match[1] . '>';
			},
			$content
		);
	},
	20
);

/**
 * Intestazioni h2/h3 del testo evento, per l'indice rapido della sidebar.
 *
 * @param int $event_id ID evento.
 * @return array<int, array<string, string>>
 */
function crescendo_evento_indice( int $event_id ): array {
	$evento = get_post( $event_id );

	if ( ! $evento || 'evento' !== $evento->post_type ) {
		return array();
	}

	$voci  = array();
	$usati = array();

	$raccogli = static function ( array $blocchi ) use ( &$raccogli, &$voci, &$usati ): void {
		foreach ( $blocchi as $blocco ) {
			$nome = (string) ( $blocco['blockName'] ?? '' );

			if ( 'core/heading' === $nome ) {
				$livello = (int) ( $blocco['attrs']['level'] ?? 2 );

				if ( ! in_array( $livello, array( 2, 3 ), true ) ) {
					continue;
				}

				$html  = (string) ( $blocco['innerHTML'] ?? '' );
				$testo = trim( wp_strip_all_tags( $html ) );

				if ( '' === $testo ) {
					continue;
				}

				$base = sanitize_title( $testo );

				if ( '' === $base ) {
					$base = 'sezione';
				}

				$id = $base;
				$n  = 2;

				while ( isset( $usati[ $id ] ) ) {
					$id = $base . '-' . $n;
					$n++;
				}

				$usati[ $id ] = true;

				$voci[] = array(
					'livello' => (string) $livello,
					'testo'   => $testo,
					'id'      => $id,
				);
			}

			if ( ! empty( $blocco['innerBlocks'] ) ) {
				$raccogli( $blocco['innerBlocks'] );
			}
		}
	};

	$raccogli( parse_blocks( (string) $evento->post_content ) );

	return array_slice( $voci, 0, 6 );
}

/**
 * Data e ora ISO per il countdown.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_target( int $event_id ): string {
	$data = (string) get_post_meta( $event_id, '_crescendo_data_inizio', true );
	$ora  = (string) get_post_meta( $event_id, '_crescendo_ora_inizio', true );

	if ( '' === $data ) {
		return '';
	}

	return $data . 'T' . ( '' !== $ora ? $ora : '09:00' );
}

/**
 * Anno dell'edizione.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_anno( int $event_id ): string {
	$data = (string) get_post_meta( $event_id, '_crescendo_data_inizio', true );

	if ( '' !== $data ) {
		return date_i18n( 'Y', (int) strtotime( $data ) );
	}

	$anno = (string) get_post_meta( $event_id, '_crescendo_anno', true );

	if ( '' !== $anno ) {
		return $anno;
	}

	// Vecchie edizioni senza data: l'anno è spesso nel titolo («Mimesi 2023»).
	if ( preg_match( '/\b(?:19|20)\d{2}\b/', get_the_title( $event_id ), $m ) ) {
		return $m[0];
	}

	// Ultima via d'uscita: l'anno di pubblicazione, pur di non lasciare
	// un'edizione passata senza suffisso e rubare il nome pulito alla corrente.
	return (string) get_the_date( 'Y', $event_id );
}

/**
 * Un nome è già usato da un altro evento?
 *
 * @param string $slug      Nome da verificare.
 * @param int    $event_id  Evento che si sta rinominando.
 * @return bool
 */
function crescendo_slug_occupato( string $slug, int $event_id ): bool {
	if ( '' === $slug ) {
		return true;
	}

	$trovato = get_page_by_path( $slug, OBJECT, 'evento' );

	return $trovato && (int) $trovato->ID !== $event_id;
}

/**
 * Video scelti dentro un blocco Video tutorial nel contenuto dell'evento.
 *
 * Serve per chi ha già inserito il blocco nel testo: il template lo riprende
 * e lo mostra a tutta larghezza, senza doverli ricaricare nel pannello.
 *
 * @param int $event_id ID evento.
 * @return array<int, mixed>
 */
function crescendo_tutorial_videos_da_contenuto( int $event_id ): array {
	$contenuto = (string) get_post_field( 'post_content', $event_id );

	if ( '' === trim( $contenuto ) ) {
		return array();
	}

	$trova = static function ( array $blocchi ) use ( &$trova ): array {
		foreach ( $blocchi as $blocco ) {
			if ( 'crescendo/tutorial' === ( $blocco['blockName'] ?? '' ) && empty( $blocco['attrs']['autoEvento'] ) ) {
				$videos = (array) ( $blocco['attrs']['videos'] ?? array() );

				if ( $videos ) {
					return $videos;
				}
			}

			if ( ! empty( $blocco['innerBlocks'] ) ) {
				$trovati = $trova( (array) $blocco['innerBlocks'] );

				if ( $trovati ) {
					return $trovati;
				}
			}
		}

		return array();
	};

	return $trova( parse_blocks( $contenuto ) );
}

/**
 * Slug delle edizioni: la corrente tiene il nome pulito, le altre l'anno.
 *
 * Serve per evitare i suffissi automatici di WordPress (-2, -3, -4) quando
 * si crea una nuova edizione con lo stesso titolo della precedente:
 * /eventi/messina-music-contest/ per la corrente,
 * /eventi/messina-music-contest-2026/ per le passate.
 */
function crescendo_evento_slug_base( int $event_id ): string {
	$base = sanitize_title( get_the_title( $event_id ) );

	if ( '' !== $base ) {
		return $base;
	}

	$term_id = function_exists( 'crescendo_evento_famiglia_id' ) ? crescendo_evento_famiglia_id( $event_id ) : 0;

	if ( $term_id > 0 ) {
		$termine = get_term( $term_id, CRESCENDO_FAMIGLIA_TAX );

		if ( $termine && ! is_wp_error( $termine ) ) {
			return sanitize_title( $termine->name );
		}
	}

	return '';
}

/**
 * Riallinea gli slug di tutte le edizioni di una famiglia.
 *
 * @param int $term_id Famiglia.
 */
function crescendo_normalizza_slug_famiglia( int $term_id ): void {
	static $dentro = false;

	if ( $dentro || $term_id <= 0 || ! function_exists( 'crescendo_famiglia_eventi' ) ) {
		return;
	}

	$eventi = crescendo_famiglia_eventi( $term_id );

	if ( ! $eventi ) {
		return;
	}

	$dentro = true;

	// Edizione corrente: la prossima in programma, altrimenti la più recente.
	$corrente = null;

	foreach ( $eventi as $evento ) {
		if ( ! crescendo_evento_concluso( (int) $evento->ID ) ) {
			$corrente = $evento;
			break;
		}
	}

	if ( ! $corrente ) {
		$corrente = $eventi[0];
	}

	$base_corrente = crescendo_evento_slug_base( (int) $corrente->ID );

	// Nomi già presenti: due edizioni della famiglia non possono prenderne
	// lo stesso, nemmeno per un attimo durante la rinomina.
	$usati = array();

	foreach ( $eventi as $evento ) {
		if ( '' !== $evento->post_name ) {
			$usati[ $evento->post_name ] = (int) $evento->ID;
		}
	}

	$rinomina = static function ( WP_Post $evento, string $slug ) use ( &$usati ): void {
		if ( '' === $slug || $slug === $evento->post_name || crescendo_slug_occupato( $slug, (int) $evento->ID ) ) {
			return;
		}

		wp_update_post(
			array(
				'ID'        => $evento->ID,
				'post_name' => $slug,
			)
		);

		if ( '' !== $evento->post_name ) {
			unset( $usati[ $evento->post_name ] );
		}

		$usati[ $slug ] = (int) $evento->ID;
	};

	// Le edizioni passate prendono sempre un suffisso: anno, poi mese e
	// giorno se servono, infine un archivio con ID. Nessun -2, -3, -4.
	foreach ( $eventi as $evento ) {
		if ( (int) $evento->ID === (int) $corrente->ID ) {
			continue;
		}

		$base = crescendo_evento_slug_base( (int) $evento->ID );

		if ( '' === $base ) {
			continue;
		}

		$anno      = crescendo_evento_anno( (int) $evento->ID );
		$candidati = array();

		if ( '' !== $anno ) {
			if ( preg_match( '/-' . preg_quote( $anno, '/' ) . '$/', $base ) ) {
				// Il titolo ha già l'anno («Mimesi 2024»): non raddoppiarlo.
				$candidati[] = $base;
			} else {
				$candidati[] = $base . '-' . $anno;
			}

			$data = (string) get_post_meta( (int) $evento->ID, '_crescendo_data_inizio', true );

			if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $data, $m ) ) {
				// $m[1] è l'anno (già in $anno): mese e giorno sono $m[2], $m[3].
				$candidati[] = $base . '-' . $anno . '-' . $m[2];
				$candidati[] = $base . '-' . $anno . '-' . $m[2] . '-' . $m[3];
			}
		}

		$candidati[] = $base . '-archivio-' . (int) $evento->ID;

		foreach ( $candidati as $candidato ) {
			if ( '' === $candidato || $candidato === $base_corrente ) {
				continue;
			}

			if ( isset( $usati[ $candidato ] ) && (int) $usati[ $candidato ] !== (int) $evento->ID ) {
				continue;
			}

			if ( crescendo_slug_occupato( $candidato, (int) $evento->ID ) ) {
				continue;
			}

			$rinomina( $evento, $candidato );
			break;
		}
	}

	// Il nome pulito va all'edizione corrente, sempre per ultima.
	if ( '' !== $base_corrente && ! crescendo_slug_occupato( $base_corrente, (int) $corrente->ID ) ) {
		$rinomina( $corrente, $base_corrente );
	}

	$dentro = false;
}

/**
 * Al salvataggio di un evento riallinea i link delle sue edizioni.
 */
add_action(
	'rest_after_insert_evento',
	static function ( $post ): void {
		if ( ! $post instanceof WP_Post || ! function_exists( 'crescendo_evento_famiglia_id' ) ) {
			return;
		}

		$term_id = crescendo_evento_famiglia_id( (int) $post->ID );

		if ( $term_id > 0 ) {
			crescendo_normalizza_slug_famiglia( $term_id );
		}
	},
	20,
	1
);

add_action(
	'save_post_evento',
	static function ( int $post_id ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		$term_id = function_exists( 'crescendo_evento_famiglia_id' ) ? crescendo_evento_famiglia_id( $post_id ) : 0;

		if ( $term_id > 0 ) {
			crescendo_normalizza_slug_famiglia( $term_id );
		}
	},
	30,
	1
);

/**
 * Allinea una volta gli slug già esistenti (dopo l'aggiornamento del plugin).
 */
add_action(
	'admin_init',
	static function (): void {
		if ( '2' === (string) get_option( 'crescendo_slug_edizioni' ) ) {
			return;
		}

		crescendo_rialinea_slug_edizioni();

		update_option( 'crescendo_slug_edizioni', '2' );
	},
	20
);

/**
 * Riallinea gli slug di tutte le famiglie.
 *
 * @return int Numero di famiglie trattate.
 */
function crescendo_rialinea_slug_edizioni(): int {
	$famiglie = get_terms(
		array(
			'taxonomy'   => CRESCENDO_FAMIGLIA_TAX,
			'hide_empty' => true,
		)
	);

	if ( is_wp_error( $famiglie ) ) {
		return 0;
	}

	foreach ( $famiglie as $famiglia ) {
		crescendo_normalizza_slug_famiglia( (int) $famiglia->term_id );
	}

	return count( $famiglie );
}

/**
 * Pulsante manuale in Crescendo → Dati associazione.
 */
add_action(
	'admin_post_crescendo_rialinea_slug',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Non hai il permesso di rialineare gli slug.', 'crescendo' ) );
		}

		check_admin_referer( 'crescendo_rialinea_slug' );

		crescendo_rialinea_slug_edizioni();

		wp_safe_redirect(
			add_query_arg(
				'slug_rialineati',
				'1',
				admin_url( 'admin.php?page=crescendo' )
			)
		);
		exit;
	}
);

/**
 * Chiave di ordinamento: data completa, oppure anno.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_data_ordine( int $event_id ): string {
	$data = (string) get_post_meta( $event_id, '_crescendo_data_inizio', true );

	if ( '' !== $data ) {
		return $data;
	}

	$anno = (string) get_post_meta( $event_id, '_crescendo_anno', true );

	return '' !== $anno ? $anno . '-12-31' : '';
}

/**
 * URL pubblico dell'evento: sempre il singolo evento.
 *
 * La pagina della famiglia, se c'è, è un contenuto di raccolta separato
 * e non sostituisce l'edizione.
 *
 * @param int $event_id ID evento.
 * @return string
 */
function crescendo_evento_link_pagina( int $event_id ): string {
	$url = get_permalink( $event_id );

	return $url ? (string) $url : '';
}

/**
 * La vecchia pagina /calendario/ diventa l'archivio /eventi/.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( is_admin() || ! is_404() ) {
			return;
		}

		$percorso = trim( (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' );

		if ( 'calendario' !== basename( $percorso ) ) {
			return;
		}

		$pagina = get_page_by_path( 'eventi' );

		if ( $pagina ) {
			wp_safe_redirect( (string) get_permalink( $pagina ), 301 );
			exit;
		}
	}
);


/**
 * Nella scheda evento la foto di copertina non deve ripetersi nel contenuto.
 *
 * Se il redattore ha incollato nel testo la stessa immagine della famiglia o
 * dell'evento (spesso succede importando una vecchia pagina), la togliamo:
 * l'hero in alto la mostra già.
 */
add_filter(
	'render_block',
	static function ( string $block_content, array $block ): string {
		if ( is_admin() || ! is_singular( 'evento' ) ) {
			return $block_content;
		}

		if ( 'core/image' !== ( $block['blockName'] ?? '' ) ) {
			return $block_content;
		}

		$crescendo_post_id = (int) get_queried_object_id();

		if ( $crescendo_post_id <= 0 ) {
			return $block_content;
		}

		$crescendo_hero_ids = array();

		$crescendo_thumb = (int) get_post_thumbnail_id( $crescendo_post_id );

		if ( $crescendo_thumb > 0 ) {
			$crescendo_hero_ids[] = $crescendo_thumb;
		}

		if ( function_exists( 'crescendo_evento_famiglia_id' ) && function_exists( 'crescendo_famiglia_immagine' ) ) {
			$crescendo_famiglia = (int) crescendo_evento_famiglia_id( $crescendo_post_id );

			if ( $crescendo_famiglia > 0 ) {
				$crescendo_master = (int) crescendo_famiglia_immagine( $crescendo_famiglia );

				if ( $crescendo_master > 0 ) {
					$crescendo_hero_ids[] = $crescendo_master;
				}
			}
		}

		$crescendo_hero_ids = array_values( array_unique( array_filter( $crescendo_hero_ids ) ) );

		if ( ! $crescendo_hero_ids ) {
			return $block_content;
		}

		$crescendo_image_id = absint( $block['attrs']['id'] ?? 0 );

		if ( $crescendo_image_id > 0 && in_array( $crescendo_image_id, $crescendo_hero_ids, true ) ) {
			return '';
		}

		$crescendo_image_url = (string) ( $block['attrs']['url'] ?? '' );

		if ( '' !== $crescendo_image_url ) {
			$crescendo_image_name = preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', basename( $crescendo_image_url ) );

			foreach ( $crescendo_hero_ids as $crescendo_hero_id ) {
				$crescendo_hero_url = (string) wp_get_attachment_image_url( $crescendo_hero_id, 'full' );

				if ( '' !== $crescendo_hero_url && $crescendo_image_name === preg_replace( '/-\d+x\d+(\.[a-z0-9]+)$/i', '$1', basename( $crescendo_hero_url ) ) ) {
					return '';
				}
			}
		}

		return $block_content;
	},
	10,
	2
);
