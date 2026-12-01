<?php
/**
 * Pagine: logo della pagina evento.
 *
 * Sulle pagine madre il logo della pagina vince su quello dell'edizione
 * corrente; se manca, resta il logo dell'edizione.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Meta del logo per le pagine.
 */
add_action(
	'init',
	static function (): void {
		register_post_meta(
			'page',
			'_crescendo_logo_id',
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => true,
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_pages' );
				},
			)
		);
	}
);

/**
 * Pannello laterale con il logo della pagina.
 */
add_action(
	'enqueue_block_editor_assets',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'page' !== $screen->post_type ) {
			return;
		}

		$path = CRESCENDO_PLUGIN_DIR . 'assets/pagina-panel.js';

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_script(
			'crescendo-pagina-panel',
			CRESCENDO_PLUGIN_URL . 'assets/pagina-panel.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-components', 'wp-element', 'wp-core-data', 'wp-data', 'wp-i18n', 'wp-block-editor' ),
			(string) filemtime( $path ),
			true
		);
	}
);

/**
 * Termini e condizioni: stessa testata e stessa colonna delle altre pagine legali.
 *
 * Il documento viene generato da Complianz/Iubenda: qui lo si avvolge nel
 * contenitore dei testi, senza toccare il testo.
 */
add_filter(
	'the_content',
	static function ( string $content ): string {
		if ( is_admin() || ! is_page( 'termini-e-condizioni' ) ) {
			return $content;
		}

		if ( false !== strpos( $content, 'crescendo-pagina__testo' ) || false !== strpos( $content, 'crescendo-testata' ) ) {
			return $content;
		}

		$attributi = array( 'eyebrow' => __( 'Termini', 'crescendo' ) );
		$estratto  = trim( (string) get_post_field( 'post_excerpt', get_the_ID() ) );

		if ( '' !== $estratto ) {
			$attributi['descrizione'] = $estratto;
		}

		$testata = function_exists( 'render_block' )
			? render_block(
				array(
					'blockName'   => 'crescendo/testata',
					'attrs'       => $attributi,
					'innerBlocks' => array(),
					'innerHTML'   => '',
				)
			)
			: '';

		return $testata . '<div class="wp-block-group crescendo-pagina__testo">' . $content . '</div>';
	},
	15
);

/**
 * La pagina che ospita l'indice podcast riceve l'hero a incastro.
 */
add_filter(
	'body_class',
	static function ( array $classi ): array {
		if ( is_page() && has_block( 'crescendo/indice-podcast', get_queried_object_id() ) ) {
			$classi[] = 'crescendo-podcast-page';
		}

		if ( is_page( 'team' ) ) {
			$classi[] = 'crescendo-team-page';
		}

		if ( is_page( 'sostienici' ) ) {
			$classi[] = 'crescendo-sostienici-page';
		}

		if ( is_page( 'contattaci' ) ) {
			$classi[] = 'crescendo-contatti-page';
		}

		return $classi;
	}
);
