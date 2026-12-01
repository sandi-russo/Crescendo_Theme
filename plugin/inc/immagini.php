<?php
/**
 * Piccola protezione delle immagini: niente selezione o trascinamento.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$path = CRESCENDO_PLUGIN_DIR . 'assets/immagini.js';

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_script(
			'crescendo-immagini',
			CRESCENDO_PLUGIN_URL . 'assets/immagini.js',
			array(),
			(string) filemtime( $path ),
			true
		);
	}
);
