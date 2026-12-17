<?php
/**
 * Render del blocco Domande frequenti.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = trim( (string) ( $attributes['titolo'] ?? '' ) );
$crescendo_intro  = trim( (string) ( $attributes['intro'] ?? '' ) );
$crescendo_sfondo = (string) ( $attributes['sfondo'] ?? 'off-white' );
$crescendo_items  = is_array( $attributes['items'] ?? null ) ? $attributes['items'] : array();

$crescendo_items = array_values(
	array_filter(
		$crescendo_items,
		static function ( $item ): bool {
			return is_array( $item ) && '' !== trim( (string) ( $item['domanda'] ?? '' ) );
		}
	)
);

if ( ! $crescendo_items ) {
	return;
}

$crescendo_classi = crescendo_larghezza_classe( $attributes, 'wp-block-group crescendo-faq has-' . $crescendo_sfondo . '-background-color has-background' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => $crescendo_classi ) ); ?>>
	<div class="wp-block-group crescendo-faq__inner">
		<div class="wp-block-group crescendo-faq__head">
			<?php if ( '' !== $crescendo_titolo ) : ?>
				<h2 class="wp-block-heading crescendo-faq__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_intro ) : ?>
				<p class="wp-block-paragraph crescendo-faq__intro"><?php echo esc_html( $crescendo_intro ); ?></p>
			<?php endif; ?>
		</div>

		<div class="wp-block-group crescendo-faq__list">
			<?php foreach ( $crescendo_items as $crescendo_item ) : ?>
				<?php
				$crescendo_risposta = wp_kses(
					(string) ( $crescendo_item['risposta'] ?? '' ),
					array(
						'strong' => array(),
						'em'     => array(),
						'b'      => array(),
						'i'      => array(),
						'br'     => array(),
					)
				);
				?>
				<details class="wp-block-details crescendo-faq__item">
					<summary><?php echo esc_html( (string) ( $crescendo_item['domanda'] ?? '' ) ); ?></summary>
					<?php if ( '' !== trim( wp_strip_all_tags( $crescendo_risposta ) ) ) : ?>
						<p><?php echo $crescendo_risposta; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
					<?php endif; ?>
				</details>
			<?php endforeach; ?>
		</div>
	</div>
</section>
