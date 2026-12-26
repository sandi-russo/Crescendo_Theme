<?php
/**
 * Bootstrap del tema. Solo presentazione: la logica vive nel plugin.
 *
 * @package Crescendo
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$path = get_theme_file_path( 'assets/css/crescendo.css' );

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_style(
			'crescendo',
			get_theme_file_uri( 'assets/css/crescendo.css' ),
			array(),
			(string) filemtime( $path )
		);
	}
);

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'block-patterns' );
		add_editor_style( 'assets/css/crescendo.css' );
	}
);

/**
 * Segna nel body le pagine madri degli eventi, per dare alla descrizione
 * tutta la larghezza del contenitore e il testo giustificato.
 */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( is_page() ) {
			$page_id = (int) get_queried_object_id();

			if ( $page_id > 0 && '1' === get_post_meta( $page_id, '_crescendo_pagina_madre', true ) ) {
				$classes[] = 'crescendo-pagina-madre';
			}
		}

		return $classes;
	}
);

/**
 * Nell'editor l'iframe non riceve le classi del body: la pagina madre
 * resterebbe con la colonna stretta. Replichiamo la regola nel canvas.
 */
add_filter(
	'block_editor_settings_all',
	static function ( array $settings, $context ): array {
		$post = isset( $context->post ) ? $context->post : null;

		if ( ! $post instanceof WP_Post ) {
			return $settings;
		}

		if ( 'evento' === $post->post_type ) {
			$settings['styles'][] = array(
				'css' => '.editor-styles-wrapper .is-root-container .crescendo-pagina__testo{max-width:var(--wp--style--global--wide-size, 68.75rem)}',
			);

			return $settings;
		}

		if ( 'page' !== $post->post_type ) {
			return $settings;
		}

		if ( '1' !== get_post_meta( $post->ID, '_crescendo_pagina_madre', true ) ) {
			return $settings;
		}

		$settings['styles'][] = array(
			'css' => '.editor-styles-wrapper .is-root-container .crescendo-pagina__testo{max-width:var(--wp--style--global--wide-size, 68.75rem)}.editor-styles-wrapper .is-root-container .crescendo-pagina__testo p{max-width:none;text-align:justify!important;hyphens:auto;-webkit-hyphens:auto}',
		);

		return $settings;
	},
	10,
	2
);

/**
 * Il wordmark "Crescendo" è sopra la piega: preload del solo EB Garamond.
 */
add_action(
	'wp_head',
	static function (): void {
		$font = get_theme_file_path( 'assets/fonts/eb-garamond.woff2' );

		if ( ! file_exists( $font ) ) {
			return;
		}

		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin="anonymous" />' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/eb-garamond.woff2' ) )
		);
	},
	1
);
