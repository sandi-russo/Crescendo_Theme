<?php
/**
 * Render della galleria a dissolvenza.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_auto      = ! empty( $attributes['autoEvento'] );
$crescendo_evento_id = 0;
$crescendo_famiglia_id = 0;
$crescendo_post_id   = (int) get_the_ID();
$crescendo_images = array_values(
	array_filter(
		(array) ( $attributes['images'] ?? array() ),
		static fn( $image ): bool => is_array( $image ) && ( ! empty( $image['id'] ) || ! empty( $image['url'] ) )
	)
);

// Modalità automatica: immagine in evidenza + foto aggiuntive dell'evento.
if ( $crescendo_auto ) {
	if ( $crescendo_post_id > 0 ) {
		if ( in_array( get_post_type( $crescendo_post_id ), array( 'evento', 'partnership' ), true ) ) {
			$crescendo_evento_id = $crescendo_post_id;
		} elseif ( 'page' === get_post_type( $crescendo_post_id ) && function_exists( 'crescendo_evento_corrente_pagina' ) ) {
			$crescendo_corrente = crescendo_evento_corrente_pagina( $crescendo_post_id );

			if ( $crescendo_corrente ) {
				$crescendo_evento_id = (int) $crescendo_corrente->ID;
			}
		}
	}

	if ( $crescendo_evento_id > 0 ) {
		$crescendo_ids = array();

		// La parte fissa della famiglia viene prima: immagine master e galleria.
		if ( function_exists( 'crescendo_evento_famiglia_id' ) ) {
			$crescendo_famiglia_id = crescendo_evento_famiglia_id( $crescendo_evento_id );
		}

		if ( $crescendo_famiglia_id > 0 ) {
			$crescendo_master = crescendo_famiglia_immagine( $crescendo_famiglia_id );

			if ( $crescendo_master > 0 ) {
				$crescendo_ids[] = $crescendo_master;
			}

			foreach ( crescendo_famiglia_galleria( $crescendo_famiglia_id ) as $crescendo_famiglia_foto ) {
				$crescendo_ids[] = (int) $crescendo_famiglia_foto;
			}
		}

		$crescendo_thumb = (int) get_post_thumbnail_id( $crescendo_evento_id );

		if ( $crescendo_thumb > 0 ) {
			$crescendo_ids[] = $crescendo_thumb;
		}

		$crescendo_extra = get_post_meta( $crescendo_evento_id, '_crescendo_galleria', true );

		foreach ( (array) $crescendo_extra as $crescendo_id ) {
			$crescendo_ids[] = (int) $crescendo_id;
		}

		$crescendo_ids    = array_values( array_unique( array_filter( $crescendo_ids ) ) );
		$crescendo_images = array();

		foreach ( $crescendo_ids as $crescendo_id ) {
			$crescendo_url = wp_get_attachment_image_url( $crescendo_id, 'large' );

			if ( ! $crescendo_url ) {
				continue;
			}

			$crescendo_images[] = array(
				'id'  => $crescendo_id,
				'url' => $crescendo_url,
				'alt' => (string) get_post_meta( $crescendo_id, '_wp_attachment_image_alt', true ),
			);
		}
	}
}

// Pagine senza evento corrente (es. Podcast): l'immagine in evidenza della
// pagina diventa la copertina automatica del blocco.
if ( $crescendo_auto && ! $crescendo_images && 'page' === get_post_type( $crescendo_post_id ) ) {
	$crescendo_ids = array_merge(
		array( (int) get_post_thumbnail_id( $crescendo_post_id ) ),
		array_map( 'absint', (array) get_post_meta( $crescendo_post_id, '_crescendo_galleria', true ) )
	);

	foreach ( array_values( array_unique( array_filter( $crescendo_ids ) ) ) as $crescendo_id ) {
		$crescendo_url = wp_get_attachment_image_url( $crescendo_id, 'large' );

		if ( ! $crescendo_url ) {
			continue;
		}

		$crescendo_images[] = array(
			'id'  => $crescendo_id,
			'url' => $crescendo_url,
			'alt' => (string) get_post_meta( $crescendo_id, '_wp_attachment_image_alt', true ),
		);
	}
}

if ( ! $crescendo_images ) {
	return;
}

$crescendo_statico = ! empty( $attributes['statico'] );
$crescendo_autoplay = ! empty( $attributes['autoplay'] );
$crescendo_interval = max( 2000, (int) ( $attributes['interval'] ?? 5000 ) );
$crescendo_arrows   = ! empty( $attributes['arrows'] );
$crescendo_dots     = ! empty( $attributes['dots'] );

if ( $crescendo_statico ) {
	$crescendo_images   = array_slice( $crescendo_images, 0, 1 );
	$crescendo_autoplay = false;
	$crescendo_arrows   = false;
	$crescendo_dots     = false;
}

if ( ! $crescendo_statico ) {
	$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/galleria.js';

	if ( file_exists( $crescendo_script ) ) {
		wp_enqueue_script(
			'crescendo-galleria',
			CRESCENDO_PLUGIN_URL . 'assets/galleria.js',
			array(),
			(string) filemtime( $crescendo_script ),
			true
		);
	}
}
$crescendo_logo_id  = 0;

// Il logo della famiglia è la parte fissa; poi si scende al logo
// della pagina (legacy) o dell'evento.
if ( $crescendo_famiglia_id > 0 ) {
	$crescendo_logo_id = crescendo_famiglia_logo( $crescendo_famiglia_id );
}

if ( $crescendo_logo_id <= 0 && $crescendo_auto && $crescendo_post_id > 0 && 'page' === get_post_type( $crescendo_post_id ) ) {
	$crescendo_logo_id = absint( get_post_meta( $crescendo_post_id, '_crescendo_logo_id', true ) );
}

if ( $crescendo_logo_id <= 0 && $crescendo_auto && $crescendo_evento_id > 0 ) {
	$crescendo_logo_id = absint( get_post_meta( $crescendo_evento_id, '_crescendo_logo_id', true ) );
}

// Anche le gallerie manuali usano il logo del contenuto che le ospita.
if ( $crescendo_logo_id <= 0 && $crescendo_post_id > 0 ) {
	$crescendo_logo_id = absint( get_post_meta( $crescendo_post_id, '_crescendo_logo_id', true ) );
}

?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-galleria crescendo-galleria' ) ) ); ?> data-crescendo-galleria data-interval="<?php echo esc_attr( (string) $crescendo_interval ); ?>" data-autoplay="<?php echo $crescendo_autoplay ? '1' : '0'; ?>">
	<div class="crescendo-galleria__track">
		<?php foreach ( $crescendo_images as $crescendo_index => $crescendo_image ) : ?>
			<figure class="crescendo-galleria__slide<?php echo 0 === $crescendo_index ? ' is-active' : ''; ?>">
				<?php
				if ( (int) $crescendo_image['id'] > 0 ) {
					echo wp_get_attachment_image(
						(int) $crescendo_image['id'],
						$crescendo_statico ? 'full' : 'large',
						false,
						array(
							'class'          => 'crescendo-galleria__img',
							'loading'        => 0 === $crescendo_index ? 'eager' : 'lazy',
							'fetchpriority'  => $crescendo_statico ? 'high' : 'auto',
							'decoding'       => $crescendo_statico ? 'async' : 'auto',
						)
					);
				} else {
					printf(
						'<img class="crescendo-galleria__img" src="%s" alt="" loading="%s" />',
						esc_url( (string) ( $crescendo_image['url'] ?? '' ) ),
						0 === $crescendo_index ? 'eager' : 'lazy'
					);
				}
				?>
			</figure>
		<?php endforeach; ?>
	</div>

	<?php if ( count( $crescendo_images ) > 1 ) : ?>
		<?php if ( $crescendo_arrows ) : ?>
			<div class="crescendo-galleria__nav">
				<button type="button" class="crescendo-galleria__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Foto precedente', 'crescendo' ); ?>">&larr;</button>
				<button type="button" class="crescendo-galleria__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Foto successiva', 'crescendo' ); ?>">&rarr;</button>
			</div>
		<?php endif; ?>

		<?php if ( $crescendo_dots ) : ?>
			<div class="crescendo-galleria__dots">
				<?php foreach ( $crescendo_images as $crescendo_index => $crescendo_image ) : ?>
					<button type="button" class="crescendo-galleria__dot<?php echo 0 === $crescendo_index ? ' is-active' : ''; ?>" data-index="<?php echo esc_attr( (string) $crescendo_index ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: numero foto */ __( 'Vai alla foto %d', 'crescendo' ), $crescendo_index + 1 ) ); ?>"<?php echo 0 === $crescendo_index ? ' aria-current="true"' : ''; ?>></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $crescendo_logo_id > 0 ) : ?>
		<div class="crescendo-galleria__logo">
			<?php
			echo wp_get_attachment_image(
				$crescendo_logo_id,
				'medium',
				false,
				array(
					'class'   => 'crescendo-galleria__logo-img',
					'loading' => 'lazy',
				)
			);
			?>
		</div>
	<?php endif; ?>
</section>
