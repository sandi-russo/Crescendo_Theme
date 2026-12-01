<?php
/**
 * Render della descrizione fissa della famiglia.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_post_id = (int) get_the_ID();

if ( 'evento' !== get_post_type( $crescendo_post_id ) || ! function_exists( 'crescendo_evento_famiglia_id' ) ) {
	return;
}

$crescendo_term_id = crescendo_evento_famiglia_id( $crescendo_post_id );

if ( $crescendo_term_id <= 0 ) {
	return;
}

// Descrizione scritta nella scheda famiglia: compare prima dei blocchi fissi.
$crescendo_descrizione = trim( (string) get_term_meta( $crescendo_term_id, '_crescendo_famiglia_descrizione_card', true ) );

$crescendo_contenuto_id = function_exists( 'crescendo_famiglia_contenuto_id' ) ? crescendo_famiglia_contenuto_id( $crescendo_term_id ) : 0;
$crescendo_contenuto    = '';
$crescendo_da_blocchi   = false;

if ( $crescendo_contenuto_id > 0 ) {
	$crescendo_blocco = get_post( $crescendo_contenuto_id );

	if ( $crescendo_blocco && 'wp_block' === $crescendo_blocco->post_type && '' !== trim( $crescendo_blocco->post_content ) && empty( $GLOBALS['crescendo_famiglia_rendering'] ) ) {
		$GLOBALS['crescendo_famiglia_rendering'] = true;
		$crescendo_contenuto                     = do_blocks( $crescendo_blocco->post_content );
		$crescendo_da_blocchi                    = '' !== trim( $crescendo_contenuto );
		unset( $GLOBALS['crescendo_famiglia_rendering'] );
	}
}

// Riserva per le vecchie pagine famiglia: se il contenuto fisso è ancora
// vuoto, mostra il testo statico che c'era nella pagina (senza i blocchi
// dinamici, che arrivano già dal template dell'evento).
if ( ! $crescendo_da_blocchi && function_exists( 'crescendo_famiglia_pagina_legacy' ) ) {
	$crescendo_pagina_legacy = crescendo_famiglia_pagina_legacy( $crescendo_term_id );

	if ( $crescendo_pagina_legacy && function_exists( 'crescendo_famiglia_statico_da_pagina' ) ) {
		$crescendo_statico = crescendo_famiglia_statico_da_pagina( (string) $crescendo_pagina_legacy->post_content );

		if ( '' !== trim( $crescendo_statico ) ) {
			$crescendo_contenuto  = do_blocks( $crescendo_statico );
			$crescendo_da_blocchi = '' !== trim( $crescendo_contenuto );
		}
	}
}

if ( ! $crescendo_da_blocchi ) {
	$crescendo_descrizione_legacy = crescendo_famiglia_descrizione( $crescendo_term_id );

	if ( '' !== trim( $crescendo_descrizione_legacy ) ) {
		$crescendo_contenuto = wp_kses_post( wpautop( $crescendo_descrizione_legacy ) );
	}
}

if ( '' === $crescendo_descrizione && '' === trim( $crescendo_contenuto ) ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-famiglia crescendo-famiglia-descrizione' ) ); ?>>
	<div class="crescendo-famiglia-descrizione__inner">
		<?php if ( '' !== $crescendo_descrizione ) : ?>
			<div class="crescendo-famiglia-descrizione__testo">
				<?php echo wp_kses_post( wpautop( $crescendo_descrizione ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php endif; ?>

		<?php echo $crescendo_da_blocchi ? $crescendo_contenuto : wp_kses_post( $crescendo_contenuto ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</div>
</section>
