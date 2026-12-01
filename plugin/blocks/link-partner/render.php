<?php
/**
 * Render del link alla partnership.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_post_id = (int) get_the_ID();

if ( 'partnership' !== get_post_type( $crescendo_post_id ) || ! function_exists( 'crescendo_partnership_link' ) ) {
	return;
}

$crescendo_link = crescendo_partnership_link( $crescendo_post_id );

if ( '' === $crescendo_link ) {
	return;
}

$crescendo_testo = trim( (string) ( $attributes['testo'] ?? '' ) );

if ( '' === $crescendo_testo ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-link-partner crescendo-partner-link' ) ) ); ?>>
	<div class="crescendo-partner-link__inner">
		<a class="crescendo-partner-link__cta" href="<?php echo esc_url( $crescendo_link ); ?>" target="_blank" rel="noopener">
			<span><?php echo esc_html( $crescendo_testo ); ?></span>
			<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M14 3h7v7h-2V6.4l-7.3 7.3-1.4-1.4L17.6 5H14V3zM5 5h5v2H5v12h12v-5h2v5a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/></svg>
			<span class="screen-reader-text"><?php esc_html_e( '(si apre in una nuova scheda)', 'crescendo' ); ?></span>
		</a>
	</div>
</div>
