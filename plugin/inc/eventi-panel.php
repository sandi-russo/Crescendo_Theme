<?php
/**
 * Pannello laterale dei dettagli evento nell'editor a blocchi.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'enqueue_block_editor_assets',
	static function (): void {
		$screen = get_current_screen();

		if ( ! $screen || 'evento' !== $screen->post_type ) {
			return;
		}

		$path = CRESCENDO_PLUGIN_DIR . 'assets/evento-panel.js';

		wp_enqueue_style(
			'crescendo-evento-panel',
			CRESCENDO_PLUGIN_URL . 'assets/evento-panel.css',
			array(),
			file_exists( CRESCENDO_PLUGIN_DIR . 'assets/evento-panel.css' ) ? (string) filemtime( CRESCENDO_PLUGIN_DIR . 'assets/evento-panel.css' ) : CRESCENDO_VERSION
		);

		wp_enqueue_script(
			'crescendo-evento-panel',
			CRESCENDO_PLUGIN_URL . 'assets/evento-panel.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-core-data', 'wp-data', 'wp-i18n', 'wp-api-fetch' ),
			file_exists( $path ) ? (string) filemtime( $path ) : CRESCENDO_VERSION,
			true
		);

		$famiglie = get_terms(
			array(
				'taxonomy'   => 'famiglia',
				'hide_empty' => false,
			)
		);

		if ( is_wp_error( $famiglie ) ) {
			$famiglie = array();
		}

		$famiglie_list = array();

		foreach ( $famiglie as $famiglia ) {
			$famiglie_list[] = array(
				'id'   => (int) $famiglia->term_id,
				'name' => $famiglia->name,
			);
		}

		wp_add_inline_script(
			'crescendo-evento-panel',
			'window.crescendoModuli = ' . wp_json_encode( crescendo_moduli_editor_list() ) . '; window.crescendoFamiglie = ' . wp_json_encode( $famiglie_list ) . '; window.crescendoPuoiCreareFamiglie = ' . ( current_user_can( 'manage_categories' ) ? 'true' : 'false' ) . ';',
			'before'
		);
	}
);
