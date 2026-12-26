<?php
/**
 * Render del blocco Testo.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_content  = (string) ( $attributes['content'] ?? '' );
$crescendo_tag      = (string) ( $attributes['tag'] ?? 'p' );
$crescendo_color    = (string) ( $attributes['color'] ?? 'ink-black' );
$crescendo_size     = (string) ( $attributes['size'] ?? 'medium' );
$crescendo_family   = (string) ( $attributes['fontFamily'] ?? '' );
$crescendo_align    = (string) ( $attributes['textAlign'] ?? 'left' );
$crescendo_lh       = (string) ( $attributes['lineHeight'] ?? '1.6' );
$crescendo_indent   = (int) ( $attributes['indent'] ?? 0 );
$crescendo_space    = (string) ( $attributes['spaceBelow'] ?? '40' );
$crescendo_width    = (string) ( $attributes['maxWidth'] ?? 'content' );

$crescendo_tags = array( 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'span', 'blockquote' );
$crescendo_tag  = in_array( $crescendo_tag, $crescendo_tags, true ) ? $crescendo_tag : 'p';

if ( '' === trim( (string) wp_strip_all_tags( $crescendo_content ) ) && '' === trim( $crescendo_content ) ) {
	return;
}

$crescendo_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);line-height:%3$s;text-align:%4$s;text-indent:%5$dpx;',
	esc_attr( $crescendo_color ),
	esc_attr( $crescendo_size ),
	esc_attr( $crescendo_lh ),
	esc_attr( $crescendo_align ),
	$crescendo_indent
);

if ( '' !== $crescendo_family ) {
	$crescendo_style .= 'font-family:var(--wp--preset--font-family--' . esc_attr( $crescendo_family ) . ');';
}

if ( '0' !== $crescendo_space && '' !== $crescendo_space ) {
	$crescendo_style .= 'margin-bottom:var(--wp--preset--spacing--' . esc_attr( $crescendo_space ) . ');';
} else {
	$crescendo_style .= 'margin-bottom:0;';
}

$crescendo_width_map = array(
	'content' => 'var(--wp--style--global--content-size, 68.75rem)',
	'wide'    => 'var(--wp--style--global--wide-size, 68.75rem)',
	'full'    => '100%',
);
$crescendo_max = $crescendo_width_map[ $crescendo_width ] ?? $crescendo_width_map['content'];

$crescendo_style .= 'max-width:' . $crescendo_max . ';';
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-testo crescendo-testo' ) ); ?>>
	<<?php echo $crescendo_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- da elenco chiuso. ?> class="crescendo-testo__content crescendo-testo__content--<?php echo esc_attr( $crescendo_tag ); ?>" style="<?php echo esc_attr( $crescendo_style ); ?>">
		<?php echo wp_kses_post( $crescendo_content ); ?>
	</<?php echo $crescendo_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
</div>
