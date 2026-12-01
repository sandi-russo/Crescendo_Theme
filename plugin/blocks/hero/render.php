<?php
/**
 * Render del blocco Hero.
 *
 * @package Crescendo\Core
 *
 * @var array    $attributes Attributi del blocco.
 * @var string   $content    Blocchi interni già renderizzati.
 * @var WP_Block $block      Istanza del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_type    = 'image' === ( $attributes['mediaType'] ?? 'video' ) ? 'image' : 'video';
$crescendo_url     = (string) ( $attributes['mediaUrl'] ?? '' );
$crescendo_overlay = max( 0, min( 100, (int) ( $attributes['overlay'] ?? 60 ) ) );
$crescendo_full    = ! empty( $attributes['fullHeight'] );
$crescendo_pos     = (string) ( $attributes['contentPosition'] ?? 'center center' );
$crescendo_gap     = max( 0, min( 96, (int) ( $attributes['titleGap'] ?? 12 ) ) );
$crescendo_cta     = trim( (string) ( $attributes['ctaTesto'] ?? __( 'Scopri i prossimi eventi', 'crescendo' ) ) );
$crescendo_cta_url = trim( (string) ( $attributes['ctaUrl'] ?? '' ) );

if ( '' === $crescendo_cta_url ) {
	$crescendo_cta_url = home_url( '/eventi/' );
}

$crescendo_classes = array(
	'wp-block-crescendo-hero',
	'crescendo-hero',
	'is-position-' . str_replace( ' ', '-', $crescendo_pos ),
);

if ( ! isset( $attributes['crescendoFull'] ) || ! empty( $attributes['crescendoFull'] ) ) {
	$crescendo_classes[] = 'alignfull';
}

if ( ! $crescendo_full ) {
	$crescendo_classes[] = 'is-auto-height';
}

$crescendo_opacity = (string) ( $crescendo_overlay / 100 );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => implode( ' ', $crescendo_classes ) ) ); ?>>
	<?php if ( $crescendo_url && 'video' === $crescendo_type ) : ?>
		<video class="crescendo-hero__media" autoplay muted loop playsinline preload="metadata" src="<?php echo esc_url( $crescendo_url ); ?>"></video>
	<?php elseif ( $crescendo_url ) : ?>
		<img class="crescendo-hero__media" src="<?php echo esc_url( $crescendo_url ); ?>" alt="" />
	<?php endif; ?>

	<span class="crescendo-hero__overlay" aria-hidden="true" style="opacity:<?php echo esc_attr( $crescendo_opacity ); ?>"></span>

	<div class="crescendo-hero__inner" style="--crescendo-hero-title-gap:<?php echo esc_attr( (string) $crescendo_gap ); ?>px;">
		<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Blocchi interni già renderizzati. ?>

		<?php if ( '' !== $crescendo_cta && '' !== $crescendo_cta_url ) : ?>
			<div class="crescendo-hero__actions">
				<a class="crescendo-hero__cta" href="<?php echo esc_url( $crescendo_cta_url ); ?>">
					<?php echo esc_html( $crescendo_cta ); ?>
					<span aria-hidden="true">&#8594;</span>
				</a>
			</div>
		<?php endif; ?>
	</div>
</section>
