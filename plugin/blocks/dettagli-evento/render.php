<?php
/**
 * Render del blocco Dettagli evento.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_id = (int) get_the_ID();

if ( 'evento' !== get_post_type( $crescendo_id ) ) {
	return;
}

$crescendo_data    = (string) get_post_meta( $crescendo_id, '_crescendo_data_inizio', true );
$crescendo_anno    = (string) get_post_meta( $crescendo_id, '_crescendo_anno', true );
$crescendo_data_testo = function_exists( 'crescendo_evento_data_range' ) ? crescendo_evento_data_range( $crescendo_id, true ) : '';
$crescendo_ora     = function_exists( 'crescendo_evento_orario' ) ? crescendo_evento_orario( $crescendo_id ) : (string) get_post_meta( $crescendo_id, '_crescendo_ora_inizio', true );
$crescendo_luogo   = (string) get_post_meta( $crescendo_id, '_crescendo_luogo', true );
$crescendo_indir   = (string) get_post_meta( $crescendo_id, '_crescendo_indirizzo', true );
$crescendo_prezzo  = (string) get_post_meta( $crescendo_id, '_crescendo_prezzo', true );
$crescendo_ingresso = (string) get_post_meta( $crescendo_id, '_crescendo_ingresso', true );
$crescendo_iscr    = (string) get_post_meta( $crescendo_id, '_crescendo_link_iscrizione', true );
$crescendo_modulo  = absint( get_post_meta( $crescendo_id, '_crescendo_modulo_id', true ) );
$crescendo_mostra  = get_post_meta( $crescendo_id, '_crescendo_mostra_iscrizione', true );
$crescendo_mostra  = '0' !== (string) $crescendo_mostra;
$crescendo_url     = '';

if ( $crescendo_modulo > 0 ) {
	$crescendo_modulo_post = get_post( $crescendo_modulo );

	if ( $crescendo_modulo_post && 'modulo' === $crescendo_modulo_post->post_type && 'publish' === $crescendo_modulo_post->post_status ) {
		$crescendo_url = (string) get_permalink( $crescendo_modulo_post );

		// Modulo chiuso: niente pulsante, la banda sotto lo dice già.
		if ( function_exists( 'crescendo_modulo_aperto' ) && ! crescendo_modulo_aperto( $crescendo_modulo ) ) {
			$crescendo_mostra = false;
		}
	}
} elseif ( '' !== $crescendo_iscr ) {
	$crescendo_url = $crescendo_iscr;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-dettagli crescendo-dettagli' ) ); ?>>
	<ul class="crescendo-dettagli__list">
		<?php if ( '' !== $crescendo_data_testo ) : ?>
			<li class="crescendo-dettagli__item">
				<span class="crescendo-dettagli__label"><?php esc_html_e( 'Quando', 'crescendo' ); ?></span>
				<span class="crescendo-dettagli__value">
					<?php if ( '' !== $crescendo_data ) : ?>
						<time datetime="<?php echo esc_attr( $crescendo_data ); ?>"><?php echo esc_html( $crescendo_data_testo ); ?></time>
					<?php else : ?>
						<time datetime="<?php echo esc_attr( $crescendo_anno ); ?>"><?php echo esc_html( $crescendo_anno ); ?></time>
					<?php endif; ?>
					<?php if ( '' !== $crescendo_ora ) : ?>
						<span class="crescendo-dettagli__time"><?php echo esc_html( $crescendo_ora ); ?></span>
					<?php endif; ?>
				</span>
			</li>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_luogo || '' !== $crescendo_indir ) : ?>
			<li class="crescendo-dettagli__item">
				<span class="crescendo-dettagli__label"><?php esc_html_e( 'Dove', 'crescendo' ); ?></span>
				<span class="crescendo-dettagli__value">
					<?php echo esc_html( $crescendo_luogo ); ?>
					<?php if ( '' !== $crescendo_indir ) : ?>
						<span class="crescendo-dettagli__address"><?php echo esc_html( $crescendo_indir ); ?></span>
					<?php endif; ?>
				</span>
			</li>
		<?php endif; ?>

		<li class="crescendo-dettagli__item">
			<span class="crescendo-dettagli__label"><?php esc_html_e( 'Ingresso', 'crescendo' ); ?></span>
			<span class="crescendo-dettagli__value">
				<?php
				if ( 'pagamento' === $crescendo_ingresso ) {
					echo '' !== $crescendo_prezzo
						? esc_html( sprintf( __( 'A pagamento — %s', 'crescendo' ), crescendo_prezzo_formattato( $crescendo_prezzo ) ) )
						: esc_html__( 'A pagamento', 'crescendo' );
				} else {
					esc_html_e( 'Gratuito', 'crescendo' );
				}
				?>
			</span>
		</li>
	</ul>

	<?php if ( $crescendo_mostra && '' !== $crescendo_url ) : ?>
		<p class="crescendo-dettagli__action">
			<a class="crescendo-dettagli__button" href="<?php echo esc_url( $crescendo_url ); ?>" rel="noopener">
				<?php esc_html_e( 'Iscriviti', 'crescendo' ); ?>
			</a>
		</p>
	<?php endif; ?>
</div>
