<?php
/**
 * Render del riquadro di chiusura.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo     = (string) ( $attributes['titolo'] ?? '' );
$crescendo_testo      = (string) ( $attributes['testo'] ?? '' );
$crescendo_cta        = (string) ( $attributes['ctaTesto'] ?? '' );
$crescendo_url        = (string) ( $attributes['ctaUrl'] ?? '' );
$crescendo_evento_id  = 0;
$crescendo_mostra_meta = null;
// Il tipo di post vale anche nell'anteprima REST, dove is_page() è falso.
$crescendo_post_id   = (int) get_the_ID();
$crescendo_post_tipo = $crescendo_post_id > 0 ? get_post_type( $crescendo_post_id ) : '';
$crescendo_page_id   = 'page' === $crescendo_post_tipo ? $crescendo_post_id : 0;

// Sulla pagina del singolo evento l'evento è il post stesso.
if ( 'evento' === $crescendo_post_tipo ) {
	$crescendo_evento_id = $crescendo_post_id;
}
$crescendo_modulo_id  = absint( $attributes['moduloId'] ?? 0 );
$crescendo_mostra     = ! isset( $attributes['mostraCta'] ) || ! empty( $attributes['mostraCta'] );
$crescendo_fallback   = $crescendo_url;

if ( $crescendo_page_id > 0 ) {
	$crescendo_page_evento = crescendo_evento_corrente_pagina( $crescendo_page_id );

	if ( $crescendo_page_evento ) {
		$crescendo_evento_id = $crescendo_page_evento->ID;
	}
}

if ( $crescendo_evento_id > 0 ) {
	$crescendo_evento = get_post( $crescendo_evento_id );

	if ( $crescendo_evento && 'evento' === $crescendo_evento->post_type && 'publish' === $crescendo_evento->post_status ) {
		$crescendo_modulo_id = absint( get_post_meta( $crescendo_evento_id, '_crescendo_modulo_id', true ) );
		$crescendo_mostra_meta = get_post_meta( $crescendo_evento_id, '_crescendo_mostra_iscrizione', true );
		$crescendo_mostra      = '0' !== (string) $crescendo_mostra_meta;
		$crescendo_event_link  = (string) get_post_meta( $crescendo_evento_id, '_crescendo_link_iscrizione', true );
		$crescendo_url         = '' !== $crescendo_event_link ? $crescendo_event_link : $crescendo_fallback;
	} else {
		$crescendo_mostra = false;
	}
}

if ( $crescendo_modulo_id > 0 ) {
	$crescendo_modulo = get_post( $crescendo_modulo_id );

	if ( $crescendo_modulo && 'modulo' === $crescendo_modulo->post_type && 'publish' === $crescendo_modulo->post_status ) {
		$crescendo_url = (string) get_permalink( $crescendo_modulo );
	} else {
		$crescendo_url = '';
	}
}

if ( '' === $crescendo_titolo && '' === $crescendo_testo ) {
	return;
}

$crescendo_concluso = $crescendo_evento_id > 0 && function_exists( 'crescendo_evento_concluso' ) && crescendo_evento_concluso( $crescendo_evento_id );

// Il modulo collegato può essere chiuso anche se l'evento resta "aperto".
$crescendo_modulo_chiuso = $crescendo_modulo_id > 0
	&& function_exists( 'crescendo_modulo_aperto' )
	&& ! crescendo_modulo_aperto( $crescendo_modulo_id );

// Iscrizioni chiuse ma evento ancora da fare: lo diciamo, in rosso.
if ( ! $crescendo_concluso && ( '0' === (string) $crescendo_mostra_meta || $crescendo_modulo_chiuso ) ) {
	$crescendo_messaggio_chiuso = '';

	if ( $crescendo_modulo_chiuso && function_exists( 'crescendo_modulo_impostazioni' ) ) {
		$crescendo_impostazioni = crescendo_modulo_impostazioni( $crescendo_modulo_id );
		$crescendo_messaggio_chiuso = trim( (string) ( $crescendo_impostazioni['messaggio_chiuso'] ?? '' ) );

		if ( function_exists( 'crescendo_modulo_pieno' ) && crescendo_modulo_pieno( $crescendo_modulo_id ) ) {
			$crescendo_messaggio_chiuso = sprintf(
				/* translators: %d: numero massimo di partecipanti */
				__( 'Iscrizioni chiuse: raggiunto il numero massimo di %d partecipanti.', 'crescendo' ),
				(int) ( $crescendo_impostazioni['limite'] ?? 0 )
			);
		}
	}

	if ( '' === $crescendo_messaggio_chiuso ) {
		$crescendo_messaggio_chiuso = __( 'Le iscrizioni per questo evento sono chiuse. Per informazioni puoi scriverci.', 'crescendo' );
	}
	?>
	<section class="<?php echo esc_attr( crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-chiusura crescendo-chiusura crescendo-chiusura--chiusa' ) ); ?>">
		<div class="crescendo-chiusura__inner">
			<h2 class="crescendo-chiusura__titolo"><?php esc_html_e( 'Iscrizioni chiuse', 'crescendo' ); ?></h2>
			<p class="crescendo-chiusura__testo"><?php echo esc_html( $crescendo_messaggio_chiuso ); ?></p>
		</div>
	</section>
	<?php
	return;
}

// Dopo l'evento l'invito a iscriversi non ha più senso.
if ( $crescendo_concluso ) {
	$crescendo_mostra = false;
}

// Senza un pulsante la banda resta vuota: non la mostriamo.
if ( ! $crescendo_mostra || '' === $crescendo_cta || '' === $crescendo_url ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-chiusura crescendo-chiusura' ) ) ); ?>>
	<div class="crescendo-chiusura__box">
		<div class="crescendo-chiusura__copy">
			<?php if ( '' !== $crescendo_titolo ) : ?>
				<h2 class="crescendo-chiusura__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_testo ) : ?>
				<p class="crescendo-chiusura__text"><?php echo esc_html( $crescendo_testo ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $crescendo_mostra && '' !== $crescendo_cta && '' !== $crescendo_url ) : ?>
			<a class="crescendo-chiusura__cta" href="<?php echo esc_url( $crescendo_url ); ?>"><?php echo esc_html( $crescendo_cta ); ?></a>
		<?php endif; ?>
	</div>
</section>
