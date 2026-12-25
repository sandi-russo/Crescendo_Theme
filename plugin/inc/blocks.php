<?php
/**
 * Registrazione dei blocchi nativi del plugin.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function (): void {
		$blocks = array( 'hero', 'incubatore', 'testo', 'numeri', 'aree', 'citazione', 'faq', 'biglietto', 'indice-eventi', 'eventi-principali', 'calendario', 'dettagli-evento', 'onboard', 'team', 'dona', 'testata', 'galleria', 'attivita', 'countdown', 'info-evento', 'chiusura', 'edizioni', 'modulo', 'donazione', 'footer', 'indice-podcast', 'recapiti', 'copia-cf', 'indice-partnership', 'link-partner', 'famiglia', 'sidebar-evento', 'foto-evento', 'tutorial', 'partnership-evidenza', 'partnership-precedenti' );

		foreach ( $blocks as $block ) {
			$path = CRESCENDO_PLUGIN_DIR . 'blocks/' . $block;

			if ( file_exists( $path . '/block.json' ) ) {
				register_block_type( $path );
			}
		}
	}
);

/**
 * Categoria dedicata nell'inseritore dei blocchi.
 */
add_filter(
	'block_categories_all',
	static function ( array $categories ): array {
		array_unshift(
			$categories,
			array(
				'slug'  => 'crescendo',
				'title' => __( 'Crescendo', 'crescendo' ),
				'icon'  => 'dashicons-layout',
			)
		);

		return $categories;
	}
);

/**
 * Tutti i blocchi del plugin nella categoria Crescendo, facili da trovare.
 */
add_filter(
	'register_block_type_args',
	static function ( array $args, string $name ): array {
		if ( 0 !== strpos( $name, 'crescendo/' ) ) {
			return $args;
		}

		$args['category'] = 'crescendo';

		return $args;
	},
	5,
	2
);

/**
 * Blocchi Crescendo che possono stare a tutta larghezza.
 *
 * @return array<string, bool> Nome blocco => pieno di default.
 */
function crescendo_larghezza_default(): array {
	return array(
		'crescendo/hero'              => true,
		'crescendo/testata'           => true,
		'crescendo/aree'              => true,
		'crescendo/numeri'            => true,
		'crescendo/team'              => true,
		'crescendo/onboard'           => true,
		'crescendo/dona'              => true,
		'crescendo/faq'               => true,
		'crescendo/citazione'         => true,
		'crescendo/incubatore'        => true,
		'crescendo/indice-podcast'    => true,
		'crescendo/footer'            => true,
		'crescendo/galleria'          => false,
		'crescendo/info-evento'       => false,
		'crescendo/edizioni'          => false,
		'crescendo/calendario'        => false,
		'crescendo/chiusura'          => false,
		'crescendo/modulo'            => false,
		'crescendo/link-partner'      => false,
		'crescendo/indice-eventi'     => false,
		'crescendo/indice-partnership' => false,
		'crescendo/eventi-principali' => false,
		'crescendo/attivita'          => false,
		'crescendo/countdown'         => false,
		'crescendo/dettagli-evento'   => false,
		'crescendo/sidebar-evento'    => false,
		'crescendo/foto-evento'       => false,
		'crescendo/tutorial'          => true,
		'crescendo/partnership-evidenza' => true,
		'crescendo/partnership-precedenti' => false,
	);
}

/**
 * Classe del blocco con o senza `alignfull`.
 *
 * @param array<string, mixed> $attributes Attributi.
 * @param string               $classi     Classi base.
 * @return string
 */
function crescendo_larghezza_classe( array $attributes, string $classi ): string {
	$pieno = ! isset( $attributes['crescendoFull'] ) || ! empty( $attributes['crescendoFull'] );

	return trim( $classi . ( $pieno ? ' alignfull' : '' ) );
}

/**
 * Aggiunge l'attributo `crescendoFull` ai blocchi Crescendo.
 *
 * @param array<string, mixed> $args Argomenti del blocco.
 * @param string               $name Nome del blocco.
 * @return array<string, mixed>
 */
add_filter(
	'register_block_type_args',
	static function ( array $args, string $name ): array {
		if ( 0 !== strpos( $name, 'crescendo/' ) ) {
			return $args;
		}

		$defaults = crescendo_larghezza_default();

		$args['attributes']['crescendoFull'] = array(
			'type'    => 'boolean',
			'default' => $defaults[ $name ] ?? true,
		);

		return $args;
	},
	10,
	2
);

/**
 * Pannello "Larghezza" su tutti i blocchi dell'editor.
 */
add_action(
	'enqueue_block_editor_assets',
	static function (): void {
		$path = CRESCENDO_PLUGIN_DIR . 'assets/larghezza-panel.js';

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_script(
			'crescendo-larghezza',
			CRESCENDO_PLUGIN_URL . 'assets/larghezza-panel.js',
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-compose', 'wp-data', 'wp-hooks' ),
			(string) filemtime( $path ),
			true
		);
	}
);

/**
 * Link del podcast letti dai Dati associazione: servono all'anteprima nell'editor,
 * così le icone compaiono anche quando il blocco non sovrascrive i link.
 */
add_action(
	'enqueue_block_editor_assets',
	static function (): void {
		$handle = function_exists( 'generate_block_asset_handle' )
			? generate_block_asset_handle( 'crescendo/onboard', 'editorScript' )
			: 'crescendo-onboard-editor-script';

		if ( ! wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		$site = function_exists( 'crescendo_site' ) ? crescendo_site() : array();

		wp_add_inline_script(
			$handle,
			'window.crescendoOnboardLinks = ' . wp_json_encode(
				array(
					'spotify' => (string) ( $site['spotify'] ?? '' ),
					'youtube' => (string) ( $site['youtube'] ?? '' ),
				)
			) . ';',
			'before'
		);

		$moduli_list = crescendo_moduli_editor_list();

		$modulo_handle = function_exists( 'generate_block_asset_handle' )
			? generate_block_asset_handle( 'crescendo/modulo', 'editorScript' )
			: 'crescendo-modulo-editor-script';

		if ( wp_script_is( $modulo_handle, 'registered' ) ) {
			wp_add_inline_script(
				$modulo_handle,
				'window.crescendoModuli = ' . wp_json_encode( $moduli_list ) . '; window.crescendoModuliAdmin = ' . wp_json_encode( admin_url( 'post.php' ) ) . ';',
				'before'
			);
		}

		$chiusura_handle = function_exists( 'generate_block_asset_handle' )
			? generate_block_asset_handle( 'crescendo/chiusura', 'editorScript' )
			: 'crescendo-chiusura-editor-script';

		if ( wp_script_is( $chiusura_handle, 'registered' ) ) {
			wp_add_inline_script(
				$chiusura_handle,
				'window.crescendoModuli = ' . wp_json_encode( $moduli_list ) . '; window.crescendoEventi = ' . wp_json_encode( crescendo_eventi_editor_list() ) . ';',
				'before'
			);
		}

		$partnership_handle = function_exists( 'generate_block_asset_handle' )
			? generate_block_asset_handle( 'crescendo/partnership-evidenza', 'editorScript' )
			: 'crescendo-partnership-evidenza-editor-script';

		if ( wp_script_is( $partnership_handle, 'registered' ) ) {
			$partnership_list = function_exists( 'crescendo_partnership_editor_list' ) ? crescendo_partnership_editor_list() : array();

			wp_add_inline_script(
				$partnership_handle,
				'window.crescendoPartnerships = ' . wp_json_encode( $partnership_list ) . ';',
				'before'
			);
		}

		$principali_handle = function_exists( 'generate_block_asset_handle' )
			? generate_block_asset_handle( 'crescendo/eventi-principali', 'editorScript' )
			: 'crescendo-eventi-principali-editor-script';

		if ( wp_script_is( $principali_handle, 'registered' ) ) {
			$famiglie_list = array();
			$termini       = get_terms(
				array(
					'taxonomy'   => 'famiglia',
					'hide_empty' => false,
				)
			);

			if ( ! is_wp_error( $termini ) ) {
				foreach ( $termini as $termine ) {
					$corrente = function_exists( 'crescendo_famiglia_evento_corrente' )
						? crescendo_famiglia_evento_corrente( (int) $termine->term_id )
						: null;

					if ( ! $corrente ) {
						continue;
					}

					$famiglie_list[] = array(
						'id'    => (int) $termine->term_id,
						'title' => $termine->name,
						'testo' => wp_trim_words( wp_strip_all_tags( (string) get_the_excerpt( $corrente ) ), 26, '…' ),
					);
				}
			}

			wp_add_inline_script(
				$principali_handle,
				'window.crescendoPagineMadri = ' . wp_json_encode( crescendo_pagine_madri_editor_list() ) . '; window.crescendoFamigliePrincipali = ' . wp_json_encode( $famiglie_list ) . ';',
				'before'
			);
		}

		$dona_handle = function_exists( 'generate_block_asset_handle' )
			? generate_block_asset_handle( 'crescendo/dona', 'editorScript' )
			: 'crescendo-dona-editor-script';

		if ( wp_script_is( $dona_handle, 'registered' ) ) {
			$intestatario = trim( (string) ( $site['intestatario'] ?? '' ) );
			if ( '' === $intestatario ) {
				$intestatario = get_bloginfo( 'name' );
			}

			$heart_file = CRESCENDO_PLUGIN_DIR . 'blocks/dona/assets/cuore-5xmille.svg';
			$heart      = is_readable( $heart_file ) ? (string) file_get_contents( $heart_file ) : '';

			$logo_asset = CRESCENDO_PLUGIN_DIR . 'blocks/dona/assets/logo-crescendo.svg';
			$logo       = '';

			if ( is_readable( $logo_asset ) ) {
				$logo = add_query_arg(
					'ver',
					(string) filemtime( $logo_asset ),
					CRESCENDO_PLUGIN_URL . 'blocks/dona/assets/logo-crescendo.svg'
				);
			} else {
				$logo_id = (int) ( $site['logo_id'] ?? 0 );
				if ( $logo_id <= 0 ) {
					$logo_id = (int) get_theme_mod( 'custom_logo' );
				}
				$logo = $logo_id > 0 ? (string) wp_get_attachment_image_url( $logo_id, 'full' ) : '';
			}

			wp_add_inline_script(
				$dona_handle,
				'window.crescendoDonaData = ' . wp_json_encode(
					array(
						'intestatario' => $intestatario,
						'cf'           => (string) ( $site['cf'] ?? '' ),
						'heart'        => $heart,
						'logo'         => $logo,
					)
				) . ';',
				'before'
			);
		}
	}
);
