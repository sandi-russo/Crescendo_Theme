<?php
/**
 * Render del blocco "Partnership in evidenza".
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_id = absint( $attributes['id'] ?? 0 );
$crescendo_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;

if ( 0 === $crescendo_id && function_exists( 'crescendo_partnership_elenco' ) ) {
	$crescendo_trovata = null;

	foreach ( crescendo_partnership_elenco() as $crescendo_candidata ) {
		if ( ! crescendo_partnership_conclusa( (int) $crescendo_candidata->ID ) ) {
			$crescendo_trovata = $crescendo_candidata;
			break;
		}
	}

	if ( ! $crescendo_trovata ) {
		$crescendo_trovate = crescendo_partnership_elenco( 1 );
		$crescendo_trovata  = $crescendo_trovate ? $crescendo_trovate[0] : null;
	}

	$crescendo_id = $crescendo_trovata ? (int) $crescendo_trovata->ID : 0;
}

$crescendo_partnership = $crescendo_id > 0 ? get_post( $crescendo_id ) : null;

if ( ! $crescendo_partnership || 'partnership' !== $crescendo_partnership->post_type || 'publish' !== $crescendo_partnership->post_status ) {
	if ( $crescendo_editor ) {
		echo '<p class="components-base-control__help">' . esc_html__( 'Nessuna partnership pubblicata: la barra compare quando ne pubblichi una.', 'crescendo' ) . '</p>';
	}

	return;
}

$crescendo_data     = function_exists( 'crescendo_partnership_data' ) ? crescendo_partnership_data( $crescendo_id ) : '';
$crescendo_occhiello = function_exists( 'crescendo_partnership_occhiello' ) ? crescendo_partnership_occhiello( $crescendo_id ) : '';
$crescendo_link     = function_exists( 'crescendo_partnership_link' ) ? crescendo_partnership_link( $crescendo_id ) : '';

if ( '' === $crescendo_link ) {
	$crescendo_link = (string) get_permalink( $crescendo_id );
}

$crescendo_giorno = '';
$crescendo_mese   = '';

if ( preg_match( '/^\d{4}-(\d{2})-(\d{2})$/', $crescendo_data, $crescendo_parti ) ) {
	$crescendo_giorno = $crescendo_parti[2];
	$crescendo_mese   = date_i18n( 'M', (int) strtotime( $crescendo_data ) );
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-partnership-evidenza crescendo-partnership-evidenza' ) ) ); ?>>
	<div class="crescendo-partnership-evidenza__inner">
		<a class="crescendo-partnership-evidenza__bar" href="<?php echo esc_url( $crescendo_link ); ?>">
			<?php if ( '' !== $crescendo_giorno ) : ?>
				<time class="crescendo-partnership-evidenza__data" datetime="<?php echo esc_attr( $crescendo_data ); ?>">
					<span class="crescendo-partnership-evidenza__giorno"><?php echo esc_html( $crescendo_giorno ); ?></span>
					<span class="crescendo-partnership-evidenza__mese"><?php echo esc_html( $crescendo_mese ); ?></span>
				</time>
			<?php endif; ?>

			<span class="crescendo-partnership-evidenza__testo">
				<span class="crescendo-partnership-evidenza__etichetta"><?php esc_html_e( 'Partnership', 'crescendo' ); ?></span>
				<span class="crescendo-partnership-evidenza__titolo">
					<?php echo esc_html( get_the_title( $crescendo_id ) ); ?>
					<?php if ( '' !== $crescendo_occhiello ) : ?>
						<span class="crescendo-partnership-evidenza__occhiello"><?php echo esc_html( $crescendo_occhiello ); ?></span>
					<?php endif; ?>
				</span>
			</span>

			<span class="crescendo-partnership-evidenza__freccia" aria-hidden="true">&#8594;</span>
		</a>
	</div>
</section>
