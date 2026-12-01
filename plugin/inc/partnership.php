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
