<?php
/**
 * Link relativi alla radice dentro i template a blocchi.
 *
 * Nei template .html del tema i link sono testo: non c'è PHP per usare
 * home_url(). Scriverli come "/eventi/" funziona quando il sito sta nella
 * radice del dominio (produzione), ma non in locale, dove WordPress vive
 * in una sottocartella (/crescendo).
 *
 * Questo filtro aggiunge il percorso di installazione agli indirizzi che
 * iniziano con "/". Se il sito è già nella radice non fa nulla.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_filter(
	'render_block',
	static function ( string $html ): string {
		if ( '' === $html || false === strpos( $html, '="/' ) ) {
			return $html;
		}

		$path = untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) );

		// Sito nella radice: "/eventi/" è già corretto.
		if ( '' === $path ) {
			return $html;
		}

		// Non tocchiamo gli indirizzi protocol-relative ("//example.com")
		// né quelli già corretti, perché il filtro gira anche sui blocchi
		// annidati e altrimenti sommerebbe il percorso più volte.
		$pattern = '/(href|src|poster)="(?!' . preg_quote( $path, '/' ) . '\/)\/(?!\/)([^"]*)"/';

		$html = (string) preg_replace( $pattern, '$1="' . $path . '/$2"', $html );

		return $html;
	},
	10,
	1
);
