<?php
/**
 * Render degli eventi principali: card scelte a mano che portano alla pagina madre.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo  = (string) ( $attributes['titolo'] ?? '' );
$crescendo_formato = 'griglia' === ( $attributes['formato'] ?? '' ) ? 'griglia' : 'carosello';
$crescendo_desc   = (string) ( $attributes['descrizione'] ?? '' );
$crescendo_items  = array_values(
	array_filter(
		(array) ( $attributes['items'] ?? array() ),
		static fn( $item ): bool => is_array( $item ) && ( absint( $item['famigliaId'] ?? 0 ) > 0 || absint( $item['paginaId'] ?? 0 ) > 0 )
	)
);

/**
 * Dati di una card a partire da una famiglia.
 *
 * @param int                  $term_id ID termine.
 * @param array<string, mixed> $item    Voce scelta nell'editor.
 * @return array<string, string>|null
 */
$crescendo_card_famiglia = static function ( int $term_id, array $item = array() ): ?array {
	$term = get_term( $term_id, 'famiglia' );

	if ( ! $term || is_wp_error( $term ) ) {
		return null;
	}

	$corrente = function_exists( 'crescendo_famiglia_evento_corrente' ) ? crescendo_famiglia_evento_corrente( $term_id ) : null;

	if ( ! $corrente ) {
		return null;
	}

	$url = function_exists( 'crescendo_evento_link_pagina' )
		? crescendo_evento_link_pagina( (int) $corrente->ID )
		: (string) get_permalink( $corrente );

	if ( '' === $url ) {
		return null;
	}

	$tipo = '';
	$aree = wp_get_object_terms( (int) $corrente->ID, 'area', array( 'fields' => 'names' ) );

	if ( ! is_wp_error( $aree ) && ! empty( $aree ) ) {
		$tipo = (string) $aree[0];
	}

	$testo = trim( (string) ( $item['testo'] ?? '' ) );

	if ( '' === $testo ) {
		$testo = (string) get_the_excerpt( $corrente );
	}

	return array(
		'title' => $term->name,
		'url'   => (string) $url,
		'tipo'  => $tipo,
		'testo' => wp_trim_words( wp_strip_all_tags( $testo ), 26, '…' ),
	);
};

/**
 * Costruisce i dati di una card a partire dalla vecchia pagina madre.
 *
 * @param int                  $page_id ID pagina.
 * @param array<string, mixed> $item    Voce scelta nell'editor.
 * @return array<string, string>|null
 */
$crescendo_card_pagina = static function ( int $page_id, array $item = array() ): ?array {
	$page = get_post( $page_id );

	if ( ! $page || 'page' !== $page->post_type || 'publish' !== $page->post_status ) {
		return null;
	}

	$corrente = crescendo_evento_corrente_pagina( $page_id );
	$tipo     = '';

	if ( $corrente ) {
		$termini = wp_get_object_terms( $corrente->ID, 'area', array( 'fields' => 'names' ) );

		if ( ! is_wp_error( $termini ) && ! empty( $termini ) ) {
			$tipo = (string) $termini[0];
		}
	}

	$testo = trim( (string) ( $item['testo'] ?? '' ) );

	if ( '' === $testo && $corrente ) {
		$testo = function_exists( 'crescendo_evento_descrizione_testo' )
			? crescendo_evento_descrizione_testo( (int) $corrente->ID )
			: wp_strip_all_tags( '' !== $corrente->post_excerpt ? $corrente->post_excerpt : $corrente->post_content );
	}

	$url = get_permalink( $page );

	if ( ! $url ) {
		return null;
	}

	return array(
		'title' => get_the_title( $page ),
		'url'   => (string) $url,
		'tipo'  => $tipo,
		'testo' => wp_trim_words( $testo, 26, '…' ),
	);
};

$crescendo_cards = array();

foreach ( $crescendo_items as $crescendo_item ) {
	$crescendo_famiglia_id = absint( $crescendo_item['famigliaId'] ?? 0 );

	$crescendo_built = $crescendo_famiglia_id > 0
		? $crescendo_card_famiglia( $crescendo_famiglia_id, $crescendo_item )
		: $crescendo_card_pagina( absint( $crescendo_item['paginaId'] ?? 0 ), $crescendo_item );

	if ( $crescendo_built ) {
		$crescendo_cards[] = $crescendo_built;
	}
}

// Nessuna scelta: tutte le famiglie, prima quelle con un'edizione in programma.
if ( ! $crescendo_cards ) {
	$crescendo_voci  = array();
	$crescendo_oggi  = current_time( 'Y-m-d' );
	$crescendo_termini = get_terms(
		array(
			'taxonomy'   => 'famiglia',
			'hide_empty' => false,
		)
	);

	if ( ! is_wp_error( $crescendo_termini ) ) {
		foreach ( $crescendo_termini as $crescendo_termine ) {
			$crescendo_corrente = function_exists( 'crescendo_famiglia_evento_corrente' ) ? crescendo_famiglia_evento_corrente( (int) $crescendo_termine->term_id ) : null;

			if ( ! $crescendo_corrente ) {
				continue;
			}

			$crescendo_voci[] = array(
				'tipo'   => 'famiglia',
				'id'     => (int) $crescendo_termine->term_id,
				'inizio' => function_exists( 'crescendo_evento_data_ordine' ) ? crescendo_evento_data_ordine( (int) $crescendo_corrente->ID ) : '',
				'futuro' => ! crescendo_evento_concluso( (int) $crescendo_corrente->ID ),
			);
		}
	}

	// Vecchie pagine madre senza una famiglia corrispondente: restano valide.
	$crescendo_famiglie_pagine = function_exists( 'crescendo_famiglie_pagine' ) ? crescendo_famiglie_pagine() : array();

	foreach ( $crescendo_famiglie_pagine as $crescendo_pagina ) {
		if ( 'publish' !== $crescendo_pagina->post_status ) {
			continue;
		}

		if ( get_term_by( 'slug', $crescendo_pagina->post_name, 'famiglia' ) ) {
			continue;
		}

		$crescendo_corrente = crescendo_evento_corrente_pagina( $crescendo_pagina->ID );

		if ( ! $crescendo_corrente ) {
			continue;
		}

		$crescendo_voci[] = array(
			'tipo'   => 'pagina',
			'id'     => (int) $crescendo_pagina->ID,
			'inizio' => (string) get_post_meta( $crescendo_corrente->ID, '_crescendo_data_inizio', true ),
			'futuro' => '' !== (string) get_post_meta( $crescendo_corrente->ID, '_crescendo_data_inizio', true )
				&& (string) get_post_meta( $crescendo_corrente->ID, '_crescendo_data_inizio', true ) >= $crescendo_oggi,
		);
	}

	usort(
		$crescendo_voci,
		static function ( array $a, array $b ): int {
			if ( $a['futuro'] !== $b['futuro'] ) {
				return $a['futuro'] ? -1 : 1;
			}

			// In programma: prima le date vicine. Concluse: prima le più recenti.
			return $a['futuro']
				? strcmp( $a['inizio'], $b['inizio'] )
				: strcmp( $b['inizio'], $a['inizio'] );
		}
	);

	foreach ( $crescendo_voci as $crescendo_voce ) {
		$crescendo_built = 'famiglia' === $crescendo_voce['tipo']
			? $crescendo_card_famiglia( (int) $crescendo_voce['id'] )
			: $crescendo_card_pagina( (int) $crescendo_voce['id'] );

		if ( $crescendo_built ) {
			$crescendo_cards[] = $crescendo_built;
		}
	}
}

if ( ! $crescendo_cards ) {
	return;
}
?>
<?php
if ( 'carosello' === $crescendo_formato ) {
	$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/carosello.js';

	wp_enqueue_script(
		'crescendo-carosello',
		CRESCENDO_PLUGIN_URL . 'assets/carosello.js',
		array(),
		file_exists( $crescendo_script ) ? (string) filemtime( $crescendo_script ) : CRESCENDO_VERSION,
		true
	);
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-eventi-principali crescendo-principali is-' . $crescendo_formato ) ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-principali__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_desc ) : ?>
		<p class="crescendo-principali__desc"><?php echo esc_html( $crescendo_desc ); ?></p>
	<?php endif; ?>

	<div class="crescendo-principali__carosello"<?php echo 'carosello' === $crescendo_formato ? ' data-crescendo-carosello' : ''; ?>>
		<?php if ( 'carosello' === $crescendo_formato ) : ?>
			<div class="crescendo-principali__nav">
				<button type="button" class="crescendo-principali__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Format precedenti', 'crescendo' ); ?>">&#8592;</button>
				<button type="button" class="crescendo-principali__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Format successivi', 'crescendo' ); ?>">&#8594;</button>
			</div>
		<?php endif; ?>

	<ul class="crescendo-principali__track<?php echo 'carosello' === $crescendo_formato ? ' is-scorrevole' : ''; ?>"<?php echo 'carosello' === $crescendo_formato ? ' data-crescendo-track tabindex="0" role="region" aria-label="' . esc_attr__( 'I nostri format', 'crescendo' ) . '"' : ''; ?>>
		<?php foreach ( $crescendo_cards as $crescendo_voce ) : ?>
			<li class="crescendo-principali__item" data-crescendo-slide>
				<a class="crescendo-principali__card" href="<?php echo esc_url( $crescendo_voce['url'] ); ?>">
					<?php if ( '' !== $crescendo_voce['tipo'] ) : ?>
						<span class="crescendo-principali__tipo"><?php echo esc_html( $crescendo_voce['tipo'] ); ?></span>
					<?php endif; ?>

					<h3 class="crescendo-principali__name"><?php echo esc_html( $crescendo_voce['title'] ); ?></h3>

					<?php if ( '' !== $crescendo_voce['testo'] ) : ?>
						<span class="crescendo-principali__text"><?php echo esc_html( $crescendo_voce['testo'] ); ?></span>
					<?php endif; ?>

					<span class="crescendo-principali__cta">
						<?php esc_html_e( 'Scopri il format', 'crescendo' ); ?>
						<span aria-hidden="true">→</span>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	</div>
</section>
