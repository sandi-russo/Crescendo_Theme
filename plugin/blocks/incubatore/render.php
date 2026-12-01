<?php
/**
 * Render del blocco Incubatore.
 *
 * @package Crescendo\Core
 *
 * @var array    $attributes Attributi del blocco.
 * @var string   $content    Contenuto (non usato: il testo è negli attributi).
 * @var WP_Block $block      Istanza del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_images = array();

for ( $crescendo_slot = 1; $crescendo_slot <= 4; $crescendo_slot++ ) {
	$crescendo_slot_id  = absint( $attributes[ 'image' . $crescendo_slot . 'Id' ] ?? 0 );
	$crescendo_slot_url = (string) ( $attributes[ 'image' . $crescendo_slot . 'Url' ] ?? '' );

	if ( $crescendo_slot_id > 0 || '' !== $crescendo_slot_url ) {
		$crescendo_images[] = array(
			'id'  => $crescendo_slot_id,
			'url' => $crescendo_slot_url,
		);
	}
}

$crescendo_count  = (string) max( 1, count( $crescendo_images ) );
$crescendo_gap    = (string) ( $attributes['gap'] ?? '20' );
$crescendo_radius = (string) ( $attributes['radius'] ?? 'large' );
$crescendo_cols   = (string) min( 3, max( 1, (int) $crescendo_count ) );
$crescendo_ratio  = (string) ( $attributes['ratio'] ?? '16/9' );
$crescendo_layout = (string) ( $attributes['layout'] ?? 'tre' );
$crescendo_layout = in_array( $crescendo_layout, array( 'tre', 'quattro', 'due', 'uno' ), true ) ? $crescendo_layout : 'tre';
$crescendo_height = max( 0, min( 800, (int) ( $attributes['mosaicHeight'] ?? 420 ) ) );
$crescendo_foto   = count( $crescendo_images );

// Un layout non può mostrare più foto di quelle caricate: niente righe vuote.
if ( 'quattro' === $crescendo_layout && $crescendo_foto < 4 ) {
	$crescendo_layout = $crescendo_foto >= 3 ? 'tre' : ( 2 === $crescendo_foto ? 'due' : 'uno' );
}

if ( 'tre' === $crescendo_layout && $crescendo_foto < 3 ) {
	$crescendo_layout = 2 === $crescendo_foto ? 'due' : 'uno';
}

if ( 'due' === $crescendo_layout && $crescendo_foto < 2 ) {
	$crescendo_layout = 'uno';
}

$crescendo_style = sprintf(
	'--crescendo-mosaic-gap:var(--wp--preset--spacing--%1$s);--crescendo-tile-radius:var(--wp--preset--border-radius--%2$s);--crescendo-mosaic-cols:%3$s;--crescendo-mosaic-ratio:%4$s;--crescendo-mosaic-height:%5$s;',
	esc_attr( $crescendo_gap ),
	esc_attr( $crescendo_radius ),
	esc_attr( $crescendo_cols ),
	esc_attr( $crescendo_ratio ),
	esc_attr( $crescendo_height > 0 ? $crescendo_height . 'px' : 'auto' )
);

$crescendo_title = (string) ( $attributes['title'] ?? '' );
$crescendo_text  = (string) ( $attributes['text'] ?? '' );

if ( '' === trim( $crescendo_title ) && '' === trim( $crescendo_text ) && ! $crescendo_images ) {
	return;
}

$crescendo_title_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);line-height:%3$s;text-align:%4$s;text-indent:%5$dpx;margin-bottom:var(--wp--custom--section-head-gap);',
	esc_attr( (string) ( $attributes['titleColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['titleSize'] ?? 'x-large' ) ),
	esc_attr( (string) ( $attributes['titleLineHeight'] ?? '1.1' ) ),
	esc_attr( (string) ( $attributes['titleAlign'] ?? 'left' ) ),
	(int) ( $attributes['titleIndent'] ?? 0 )
);

$crescendo_text_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);line-height:%3$s;text-align:%4$s;text-indent:%5$dpx;',
	esc_attr( (string) ( $attributes['textColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['textSize'] ?? 'medium' ) ),
	esc_attr( (string) ( $attributes['textLineHeight'] ?? '1.6' ) ),
	esc_attr( (string) ( $attributes['textAlign'] ?? 'left' ) ),
	(int) ( $attributes['textIndent'] ?? 0 )
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-incubatore crescendo-incubatore is-count-' . $crescendo_count . ' is-layout-' . $crescendo_layout ) ) ); ?>>
	<div class="crescendo-incubatore__inner">
		<div class="crescendo-incubatore__text">
			<?php if ( '' !== $crescendo_title ) : ?>
				<h2 class="crescendo-incubatore__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>"><?php echo wp_kses_post( $crescendo_title ); ?></h2>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_text ) : ?>
				<p class="crescendo-incubatore__desc" style="<?php echo esc_attr( $crescendo_text_style ); ?>"><?php echo wp_kses_post( $crescendo_text ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $crescendo_images ) : ?>
			<div class="crescendo-incubatore__mosaic<?php echo $crescendo_height > 0 ? ' is-mosaic-fixed' : ''; ?>" style="<?php echo esc_attr( $crescendo_style ); ?>">
				<?php foreach ( $crescendo_images as $crescendo_index => $crescendo_image ) : ?>
					<div class="crescendo-incubatore__tile crescendo-incubatore__tile--<?php echo esc_attr( (string) ( $crescendo_index + 1 ) ); ?>">
						<?php
						if ( (int) $crescendo_image['id'] > 0 ) {
							echo wp_get_attachment_image(
								(int) $crescendo_image['id'],
								'large',
								false,
								array(
									'class'   => 'crescendo-incubatore__img',
									'loading' => 'lazy',
								)
							);
						} else {
							printf(
								'<img class="crescendo-incubatore__img" src="%s" alt="" loading="lazy" />',
								esc_url( (string) $crescendo_image['url'] )
							);
						}
						?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
