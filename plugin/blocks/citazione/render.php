<?php
/**
 * Render del blocco Citazione.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_testo  = trim( (string) ( $attributes['testo'] ?? '' ) );
$crescendo_autore = trim( (string) ( $attributes['autore'] ?? '' ) );
$crescendo_sfondo = (string) ( $attributes['sfondo'] ?? 'off-white' );

if ( '' === $crescendo_testo ) {
	return;
}

// Ogni riga vuota separa un paragrafo.
$crescendo_paragrafi = preg_split( '/\n\s*\n/', $crescendo_testo );
$crescendo_paragrafi = array_filter( array_map( 'trim', (array) $crescendo_paragrafi ) );

$crescendo_classi = crescendo_larghezza_classe( $attributes, 'wp-block-group crescendo-pull has-' . $crescendo_sfondo . '-background-color has-background' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => $crescendo_classi ) ); ?>>
	<div class="crescendo-pull__inner">
	<blockquote class="wp-block-quote crescendo-pull__quote">
		<?php foreach ( $crescendo_paragrafi as $crescendo_paragrafo ) : ?>
			<p><?php echo esc_html( $crescendo_paragrafo ); ?></p>
		<?php endforeach; ?>

		<?php if ( '' !== $crescendo_autore ) : ?>
			<cite><?php echo esc_html( $crescendo_autore ); ?></cite>
		<?php endif; ?>
	</blockquote>
	</div>
</section>
