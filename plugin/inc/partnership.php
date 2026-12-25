<?php
/**
 * Partnership: contenuti come gli eventi, senza date né iscrizioni.
 *
 * Titolo, descrizione, immagine in evidenza, foto aggiuntive, logo e link
 * al sito del partner.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Il tipo di contenuto Partnership.
 */
add_action(
	'init',
	static function (): void {
		register_post_type(
			'partnership',
			array(
				'labels'        => array(
					'name'          => __( 'Partnership', 'crescendo' ),
					'singular_name' => __( 'Partnership', 'crescendo' ),
					'add_new_item'  => __( 'Nuova partnership', 'crescendo' ),
					'edit_item'     => __( 'Modifica partnership', 'crescendo' ),
					'menu_name'     => __( 'Partnership', 'crescendo' ),
				),
				'public'        => true,
				'has_archive'   => false, // La pagina elenco è una pagina normale con il blocco indice.
				'rewrite'       => array( 'slug' => 'partnership' ),
				'menu_icon'     => 'dashicons-groups',
				'menu_position' => 21,
				'show_in_rest'  => true,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'custom-fields' ),
			)
		);

		register_post_meta(
			'partnership',
			'_crescendo_link',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'partnership',
			'_crescendo_logo_id',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'partnership',
			'_crescendo_data_inizio',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'sanitize_callback' => static function ( $value ): string {
					$data = (string) $value;

					return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data ) ? $data : '';
				},
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'partnership',
			'_crescendo_data_fine',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'sanitize_callback' => static function ( $value ): string {
					$data = (string) $value;

					return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $data ) ? $data : '';
				},
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'partnership',
			'_crescendo_occhiello',
			array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
			)
		);

		register_post_meta(
			'partnership',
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
 * Dopo un aggiornamento del plugin le regole di rewrite possono essere
 * vecchie: senza flush i link delle partnership rispondono 404.
 * Il flush avviene una volta sola per versione.
 */
add_action(
	'init',
	static function (): void {
		if ( get_option( 'crescendo_rewrite_version' ) === CRESCENDO_VERSION ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( 'crescendo_rewrite_version', CRESCENDO_VERSION );
	},
	99
);

/**
 * Pannello laterale con logo, link e foto aggiuntive.
 */
add_action(
	'enqueue_block_editor_assets',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'partnership' !== $screen->post_type ) {
			return;
		}

		$path = CRESCENDO_PLUGIN_DIR . 'assets/partnership-panel.js';

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_script(
			'crescendo-partnership-panel',
			CRESCENDO_PLUGIN_URL . 'assets/partnership-panel.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-components', 'wp-element', 'wp-core-data', 'wp-data', 'wp-i18n', 'wp-block-editor' ),
			(string) filemtime( $path ),
			true
		);
	}
);

/**
 * Logo della partnership.
 *
 * @param int $post_id ID.
 * @return int
 */
function crescendo_partnership_logo_id( int $post_id ): int {
	return absint( get_post_meta( $post_id, '_crescendo_logo_id', true ) );
}

/**
 * Link al sito del partner.
 *
 * @param int $post_id ID.
 * @return string
 */
function crescendo_partnership_link( int $post_id ): string {
	return (string) get_post_meta( $post_id, '_crescendo_link', true );
}

/**
 * Data d'inizio della partnership.
 *
 * @param int $post_id ID.
 * @return string
 */
function crescendo_partnership_data( int $post_id ): string {
	return (string) get_post_meta( $post_id, '_crescendo_data_inizio', true );
}

/**
 * Occhiello della partnership.
 *
 * @param int $post_id ID.
 * @return string
 */
function crescendo_partnership_occhiello( int $post_id ): string {
	return trim( (string) get_post_meta( $post_id, '_crescendo_occhiello', true ) );
}

/**
 * Una partnership è conclusa quando è passata la data di fine, o quella d'inizio.
 *
 * @param int $post_id ID.
 * @return bool
 */
function crescendo_partnership_conclusa( int $post_id ): bool {
	$fine = (string) get_post_meta( $post_id, '_crescendo_data_fine', true );

	if ( '' === $fine ) {
		$fine = crescendo_partnership_data( $post_id );
	}

	return '' !== $fine && $fine < current_time( 'Y-m-d' );
}

/**
 * Intervallo di date leggibile della partnership.
 *
 * @param int $post_id ID.
 * @return string
 */
function crescendo_partnership_data_range( int $post_id ): string {
	$inizio = crescendo_partnership_data( $post_id );

	if ( '' === $inizio ) {
		return '';
	}

	$testo = date_i18n( 'd/m/Y', (int) strtotime( $inizio ) );
	$fine  = (string) get_post_meta( $post_id, '_crescendo_data_fine', true );

	if ( '' !== $fine && $fine !== $inizio ) {
		$testo .= ' — ' . date_i18n( 'd/m/Y', (int) strtotime( $fine ) );
	}

	return $testo;
}

/**
 * Anno della partnership, per etichette e ordinamento.
 *
 * @param int $post_id ID.
 * @return string
 */
function crescendo_partnership_anno( int $post_id ): string {
	$data = crescendo_partnership_data( $post_id );

	if ( '' !== $data ) {
		return substr( $data, 0, 4 );
	}

	return (string) get_post_meta( $post_id, '_crescendo_anno', true );
}

/**
 * Partnership ordinate per data, poi per titolo.
 *
 * @param int $limite Numero massimo, -1 per tutte.
 * @return WP_Post[]
 */
function crescendo_partnership_elenco( int $limite = -1 ): array {
	$posts = get_posts(
		array(
			'post_type'      => 'partnership',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		)
	);

	usort(
		$posts,
		static function ( WP_Post $a, WP_Post $b ): int {
			$data_a = crescendo_partnership_data( (int) $a->ID );
			$data_b = crescendo_partnership_data( (int) $b->ID );

			if ( '' !== $data_a || '' !== $data_b ) {
				$confronto = strcmp( $data_b, $data_a );

				if ( 0 !== $confronto ) {
					return $confronto;
				}
			}

			return strcmp( $a->post_title, $b->post_title );
		}
	);

	return $limite > 0 ? array_slice( $posts, 0, $limite ) : $posts;
}

/**
 * Elenco delle partnership per i selettori dell'editor.
 *
 * @return array<int, array{id:int,title:string,status:string,data:string,etichetta:string}>
 */
function crescendo_partnership_editor_list(): array {
	$posts = get_posts(
		array(
			'post_type'      => 'partnership',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$out = array();

	foreach ( $posts as $post ) {
		$data      = crescendo_partnership_data( (int) $post->ID );
		$occhiello = crescendo_partnership_occhiello( (int) $post->ID );
		$etichetta = '' !== $post->post_title ? $post->post_title : __( '(senza titolo)', 'crescendo' );

		if ( '' !== $data ) {
			$etichetta .= ' · ' . date_i18n( 'd/m/Y', (int) strtotime( $data ) );
		}

		if ( '' !== $occhiello ) {
			$etichetta .= ' · ' . $occhiello;
		}

		if ( 'publish' !== $post->post_status ) {
			$etichetta .= ' · ' . __( 'bozza', 'crescendo' );
		}

		$out[] = array(
			'id'        => (int) $post->ID,
			'title'     => '' !== $post->post_title ? $post->post_title : __( '(senza titolo)', 'crescendo' ),
			'status'    => (string) $post->post_status,
			'data'      => '' !== $data ? date_i18n( 'd/m/Y', (int) strtotime( $data ) ) : '',
			'etichetta' => $etichetta,
		);
	}

	return $out;
}
