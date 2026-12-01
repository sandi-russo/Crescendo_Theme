<?php
/**
 * Render delle edizioni precedenti.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = (string) ( $attributes['titolo'] ?? '' );
$crescendo_intro  = (string) ( $attributes['intro'] ?? '' );
$crescendo_auto   = ! isset( $attributes['auto'] ) || ! empty( $attributes['auto'] );
$crescendo_items  = array();

$crescendo_post_id = (int) get_the_ID();
$crescendo_term_id = 0;

if ( 'evento' === get_post_type( $crescendo_post_id ) && function_exists( 'crescendo_evento_famiglia_id' ) ) {
	$crescendo_term_id = crescendo_evento_famiglia_id( $crescendo_post_id );
} elseif ( 'page' === get_post_type( $crescendo_post_id ) && function_exists( 'crescendo_famiglia_da_pagina' ) ) {
	$crescendo_term_id = crescendo_famiglia_da_pagina( $crescendo_post_id );
}

if ( $crescendo_auto && $crescendo_term_id > 0 ) {
	$crescendo_corrente_id = 0;

	if ( 'evento' === get_post_type( $crescendo_post_id ) ) {
		$crescendo_corrente_id = $crescendo_post_id;
	} elseif ( 'page' === get_post_type( $crescendo_post_id ) ) {
		$crescendo_corrente = crescendo_evento_corrente_pagina( $crescendo_post_id );

		// La corrente resta fuori dall'elenco: sulla pagina master è già
		// mostrata sopra, anche quando è conclusa.
		if ( $crescendo_corrente ) {
			$crescendo_corrente_id = (int) $crescendo_corrente->ID;
		}
	}

	$crescendo_eventi = function_exists( 'crescendo_famiglia_eventi' ) ? crescendo_famiglia_eventi( $crescendo_term_id ) : array();

	foreach ( $crescendo_eventi as $crescendo_evento ) {
		if ( (int) $crescendo_evento->ID === $crescendo_corrente_id ) {
			continue;
		}

		if ( ! crescendo_evento_concluso( (int) $crescendo_evento->ID ) ) {
			continue;
		}

		$crescendo_items[] = array(
			'anno' => crescendo_evento_anno( (int) $crescendo_evento->ID ),
			'data' => crescendo_evento_data_range( (int) $crescendo_evento->ID, false ),
			'link' => (string) get_post_meta( (int) $crescendo_evento->ID, '_crescendo_album_url', true ),
		);
	}
} else {
	$crescendo_items = array_values(
		array_filter(
			(array) ( $attributes['items'] ?? array() ),
			static fn( $item ): bool => is_array( $item ) && ( '' !== trim( (string) ( $item['anno'] ?? '' ) ) || '' !== trim( (string) ( $item['data'] ?? '' ) ) )
		)
	);
}

if ( ! $crescendo_items ) {
	return;
}

$crescendo_camera = '<path fill="currentColor" d="M9 3 7.2 5H4a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-3.2L15 3H9zm3 5a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/>';
$crescendo_external = '<path fill="currentColor" d="M14 3h7v7h-2V6.4l-7.3 7.3-1.4-1.4L17.6 5H14V3zM5 5h5v2H5v12h12v-5h2v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/>';
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-edizioni crescendo-edizioni' ) ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-edizioni__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_intro ) : ?>
		<p class="crescendo-edizioni__intro"><?php echo esc_html( $crescendo_intro ); ?></p>
	<?php endif; ?>

	<div class="crescendo-edizioni__list">
		<?php foreach ( $crescendo_items as $crescendo_item ) : ?>
			<?php
			$crescendo_link      = trim( (string) ( $crescendo_item['link'] ?? '' ) );
			$crescendo_edizione  = ! empty( $crescendo_item['edizione'] );
			$crescendo_etichetta = (string) ( $crescendo_item['label'] ?? __( 'Vedi le foto', 'crescendo' ) );
			?>
			<div class="crescendo-edizioni__row">
				<?php if ( ! empty( $crescendo_item['anno'] ) ) : ?>
					<span class="crescendo-edizioni__year"><?php echo esc_html( (string) $crescendo_item['anno'] ); ?></span>
				<?php endif; ?>

				<?php if ( ! empty( $crescendo_item['data'] ) ) : ?>
					<span class="crescendo-edizioni__date"><?php echo esc_html( (string) $crescendo_item['data'] ); ?></span>
				<?php endif; ?>

				<?php if ( '' !== $crescendo_link ) : ?>
					<a class="crescendo-edizioni__link" href="<?php echo esc_url( $crescendo_link ); ?>"<?php echo $crescendo_edizione ? '' : ' target="_blank" rel="noopener"'; ?>>
						<?php if ( $crescendo_edizione ) : ?>
							<span aria-hidden="true">&#8594;</span>
						<?php else : ?>
							<svg class="crescendo-edizioni__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><?php echo $crescendo_camera; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
						<?php endif; ?>
						<span><?php echo esc_html( $crescendo_etichetta ); ?></span>
						<?php if ( ! $crescendo_edizione ) : ?>
							<svg class="crescendo-edizioni__icon is-external" viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><?php echo $crescendo_external; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
							<span class="screen-reader-text"><?php esc_html_e( '(si apre in una nuova scheda)', 'crescendo' ); ?></span>
						<?php endif; ?>
					</a>
				<?php else : ?>
					<span class="crescendo-edizioni__pending">
						<svg class="crescendo-edizioni__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><?php echo $crescendo_camera; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
						<span><?php esc_html_e( 'Foto in arrivo', 'crescendo' ); ?></span>
					</span>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
