<?php
/**
 * Descrizione e anteprima social delle pagine.
 *
 * Un solo posto, nessun plugin esterno: descrizione presa dal testo della
 * pagina, dai dati della testata o dal sottotitolo del sito.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Testo breve di una pagina, senza markup.
 */
function crescendo_seo_testo( string $testo, int $limite = 160 ): string {
	$testo = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $testo ) ) ?? '' );

	if ( mb_strlen( $testo ) <= $limite ) {
		return $testo;
	}

	$tagliato = mb_substr( $testo, 0, $limite );
	$spazio   = mb_strrpos( $tagliato, ' ' );

	if ( false !== $spazio && $spazio > 0 ) {
		$tagliato = mb_substr( $tagliato, 0, $spazio );
	}

	return rtrim( $tagliato, " \t\n\r\0\x0B.,;:" ) . '…';
}

/**
 * Descrizione della pagina corrente.
 */
function crescendo_seo_descrizione(): string {
	$post_id = 0;

	if ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
	}

	if ( $post_id > 0 ) {
		$post = get_post( $post_id );

		if ( $post instanceof WP_Post ) {
			if ( 'evento' === $post->post_type ) {
				$descrizione_evento = trim( (string) get_post_meta( $post->ID, '_crescendo_descrizione', true ) );

				if ( '' !== $descrizione_evento ) {
					return crescendo_seo_testo( $descrizione_evento );
				}

				$sottotitolo_evento = trim( (string) get_post_meta( $post->ID, '_crescendo_sottotitolo', true ) );

				if ( '' !== $sottotitolo_evento ) {
					return crescendo_seo_testo( $sottotitolo_evento );
				}
			}

			if ( '' !== trim( (string) $post->post_excerpt ) ) {
				return crescendo_seo_testo( (string) $post->post_excerpt );
			}

			$blocchi = parse_blocks( (string) $post->post_content );

			foreach ( $blocchi as $blocco ) {
				$nome = (string) ( $blocco['blockName'] ?? '' );

				if ( 'crescendo/testata' === $nome && ! empty( $blocco['attrs']['descrizione'] ) ) {
					return crescendo_seo_testo( (string) $blocco['attrs']['descrizione'] );
				}

				if ( 'crescendo/onboard' === $nome && ! empty( $blocco['attrs']['description'] ) ) {
					return crescendo_seo_testo( (string) $blocco['attrs']['description'] );
				}
			}

			$testo = crescendo_seo_testo( (string) $post->post_content );

			if ( '' !== $testo ) {
				return $testo;
			}
		}
	}

	return crescendo_seo_testo( (string) get_bloginfo( 'description' ) );
}

/**
 * Immagine per l'anteprima social.
 */
function crescendo_seo_immagine(): string {
	if ( is_singular() && has_post_thumbnail() ) {
		return (string) get_the_post_thumbnail_url( null, 'large' );
	}

	$post_id = is_singular() ? (int) get_queried_object_id() : 0;

	if ( $post_id > 0 && 'evento' === get_post_type( $post_id ) && function_exists( 'crescendo_evento_famiglia_id' ) ) {
		$famiglia_id = crescendo_evento_famiglia_id( $post_id );

		if ( $famiglia_id > 0 ) {
			$immagine_id = crescendo_famiglia_immagine( $famiglia_id );
			$url         = $immagine_id > 0 ? wp_get_attachment_image_url( $immagine_id, 'large' ) : '';

			if ( $url ) {
				return (string) $url;
			}
		}
	}

	return '';
}

add_action(
	'wp_head',
	static function (): void {
		if ( is_admin() || is_feed() || is_robots() ) {
			return;
		}

		$descrizione = crescendo_seo_descrizione();
		$titolo      = wp_get_document_title();
		$immagine    = crescendo_seo_immagine();
		$url         = is_singular() ? (string) get_permalink() : home_url( '/' );

		if ( '' !== $descrizione ) {
			printf( '<meta name="description" content="%s" />' . "\n", esc_attr( $descrizione ) );
		}

		printf( '<meta property="og:site_name" content="%s" />' . "\n", esc_attr( get_bloginfo( 'name' ) ) );
		printf( '<meta property="og:type" content="%s" />' . "\n", is_singular() ? 'article' : 'website' );
		printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $titolo ) );
		printf( '<meta property="og:url" content="%s" />' . "\n", esc_url( $url ) );

		if ( '' !== $descrizione ) {
			printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $descrizione ) );
			printf( '<meta name="twitter:description" content="%s" />' . "\n", esc_attr( $descrizione ) );
		}

		if ( '' !== $immagine ) {
			printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $immagine ) );
			printf( '<meta name="twitter:card" content="summary_large_image" />' . "\n" );
			printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $immagine ) );
		}
	},
	2
);

/**
 * Favicon SVG per i browser moderni, con il PNG del site icon come fallback.
 */
add_action(
	'wp_head',
	static function (): void {
		$logo_id = (int) get_theme_mod( 'custom_logo' );

		if ( $logo_id <= 0 || 'image/svg+xml' !== (string) get_post_mime_type( $logo_id ) ) {
			return;
		}

		$url = wp_get_attachment_url( $logo_id );

		if ( $url ) {
			printf(
				'<link rel="icon" type="image/svg+xml" sizes="any" href="%s" />' . "\n",
				esc_url( $url )
			);
		}
	},
	1
);
