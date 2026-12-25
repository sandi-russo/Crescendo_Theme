<?php
/**
 * Render della fila foto dell'evento.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_post_id = (int) get_the_ID();
$crescendo_tipo    = get_post_type( $crescendo_post_id );
$crescendo_foto    = array();

if ( 'evento' === $crescendo_tipo && function_exists( 'crescendo_evento_immagini' ) ) {
	$crescendo_foto = crescendo_evento_immagini(
		$crescendo_post_id,
		'large',
		function_exists( 'crescendo_evento_copertina_id' ) ? crescendo_evento_copertina_id( $crescendo_post_id ) : 0
	);
} elseif ( 'partnership' === $crescendo_tipo ) {
	// L'immagine in evidenza è già il banner in cima: qui vanno solo le
	// foto aggiuntive, così non compare due volte.
	$crescendo_ids = array_map( 'absint', (array) get_post_meta( $crescendo_post_id, '_crescendo_galleria', true ) );

	// Senza immagine in evidenza il banner usa la prima foto della galleria.
	if ( (int) get_post_thumbnail_id( $crescendo_post_id ) <= 0 ) {
		$crescendo_ids = array_slice( $crescendo_ids, 1 );
	}

	foreach ( array_values( array_unique( array_filter( $crescendo_ids ) ) ) as $crescendo_immagine_id ) {
		if ( ! wp_get_attachment_image_url( $crescendo_immagine_id, 'large' ) ) {
			continue;
		}

		$crescendo_foto[] = array(
			'id'  => $crescendo_immagine_id,
			'alt' => (string) get_post_meta( $crescendo_immagine_id, '_wp_attachment_image_alt', true ),
		);
	}
}

if ( ! $crescendo_foto ) {
	return;
}

$crescendo_titolo = trim( (string) ( $attributes['titolo'] ?? '' ) );
$crescendo_numero = count( $crescendo_foto );
$crescendo_scorri = $crescendo_numero > 3;

if ( $crescendo_scorri ) {
	$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/carosello.js';

	if ( file_exists( $crescendo_script ) ) {
		wp_enqueue_script(
			'crescendo-carosello',
			CRESCENDO_PLUGIN_URL . 'assets/carosello.js',
			array(),
			(string) filemtime( $crescendo_script ),
			true
		);
	}
}

$crescendo_classi = 'wp-block-crescendo-foto-evento crescendo-foto is-count-' . min( 3, $crescendo_numero );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, $crescendo_classi ) ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-foto__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<div class="crescendo-foto__carosello"<?php echo $crescendo_scorri ? ' data-crescendo-carosello data-crescendo-limiti="1"' : ''; ?>>
		<?php if ( $crescendo_scorri ) : ?>
			<div class="crescendo-foto__nav">
				<button type="button" class="crescendo-foto__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Foto precedenti', 'crescendo' ); ?>">&#8592;</button>
				<button type="button" class="crescendo-foto__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Foto successive', 'crescendo' ); ?>">&#8594;</button>
			</div>
		<?php endif; ?>

		<div class="crescendo-foto__track"<?php echo $crescendo_scorri ? ' data-crescendo-track tabindex="0" role="region" aria-label="' . esc_attr__( 'Foto dell’evento', 'crescendo' ) . '"' : ''; ?>>
			<?php foreach ( $crescendo_foto as $crescendo_immagine ) : ?>
				<?php $crescendo_didascalia = trim( (string) wp_get_attachment_caption( (int) $crescendo_immagine['id'] ) ); ?>
				<figure class="crescendo-foto__item">
					<div class="crescendo-foto__media">
						<?php
						echo wp_get_attachment_image(
							(int) $crescendo_immagine['id'],
							'large',
							false,
							array(
								'class'   => 'crescendo-foto__img',
								'loading' => 'lazy',
								'alt'     => (string) ( $crescendo_immagine['alt'] ?? '' ),
							)
						);
						?>
					</div>
					<?php if ( '' !== $crescendo_didascalia ) : ?>
						<figcaption class="crescendo-foto__caption"><?php echo esc_html( $crescendo_didascalia ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>
	</div>
</section>
