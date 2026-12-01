<?php
/**
 * Render del blocco Banner numeri.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_title     = (string) ( $attributes['title'] ?? '' );
$crescendo_bg        = (string) ( $attributes['background'] ?? 'soft-peach' );
$crescendo_items     = array();

for ( $i = 1; $i <= 3; $i++ ) {
	$value = trim( (string) ( $attributes[ 'value' . $i ] ?? '' ) );
	$label = trim( (string) ( $attributes[ 'label' . $i ] ?? '' ) );

	if ( '' !== $value ) {
		$crescendo_items[] = array(
			'value' => $value,
			'label' => $label,
		);
	}
}

if ( '' === $crescendo_title && empty( $crescendo_items ) ) {
	return;
}

$crescendo_title_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);text-align:%3$s;',
	esc_attr( (string) ( $attributes['titleColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['titleSize'] ?? 'x-large' ) ),
	esc_attr( (string) ( $attributes['titleAlign'] ?? 'center' ) )
);

$crescendo_number_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['numberColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['numberSize'] ?? 'data' ) )
);

$crescendo_label_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['labelColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['labelSize'] ?? 'medium' ) )
);

$crescendo_cols = in_array( (string) ( $attributes['columns'] ?? '3' ), array( '2', '3', '4' ), true ) ? (string) ( $attributes['columns'] ?? '3' ) : '3';
$crescendo_style_attr = 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_bg ) . ');--crescendo-numeri-cols:' . esc_attr( $crescendo_cols ) . ';';
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-numeri crescendo-numeri is-cols-' . $crescendo_cols ), 'style' => $crescendo_style_attr ) ); ?>>
	<div class="crescendo-numeri__inner">
		<?php if ( '' !== $crescendo_title ) : ?>
			<h2 class="crescendo-numeri__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>"><?php echo wp_kses_post( $crescendo_title ); ?></h2>
		<?php endif; ?>

		<?php if ( ! empty( $crescendo_items ) ) : ?>
			<div class="crescendo-numeri__grid">
				<?php foreach ( $crescendo_items as $crescendo_item ) : ?>
					<div class="crescendo-numeri__item">
						<?php
						$crescendo_valore = (string) $crescendo_item['value'];
						$crescendo_piu    = '';

						if ( preg_match( '/^(.*?)(\+)$/u', $crescendo_valore, $crescendo_parti ) ) {
							$crescendo_valore = $crescendo_parti[1];
							$crescendo_piu    = $crescendo_parti[2];
						}
						?>
						<span class="crescendo-numeri__value" style="<?php echo esc_attr( $crescendo_number_style ); ?>"><?php echo esc_html( $crescendo_valore ); ?><?php if ( '' !== $crescendo_piu ) : ?><span class="crescendo-numeri__plus"><?php echo esc_html( $crescendo_piu ); ?></span><?php endif; ?></span>
						<?php if ( '' !== $crescendo_item['label'] ) : ?>
							<span class="crescendo-numeri__label" style="<?php echo esc_attr( $crescendo_label_style ); ?>"><?php echo esc_html( $crescendo_item['label'] ); ?></span>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>
