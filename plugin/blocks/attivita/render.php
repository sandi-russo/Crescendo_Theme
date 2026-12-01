<?php
/**
 * Render delle attività.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = (string) ( $attributes['titolo'] ?? '' );
$crescendo_items  = array_values(
	array_filter(
		(array) ( $attributes['items'] ?? array() ),
		static fn( $item ): bool => is_array( $item ) && '' !== trim( (string) ( $item['nome'] ?? '' ) )
	)
);

if ( ! $crescendo_items ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-attivita crescendo-attivita' ) ) ); ?>>
	<div class="crescendo-attivita__inner">
		<?php if ( '' !== $crescendo_titolo ) : ?>
			<h2 class="crescendo-attivita__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
		<?php endif; ?>

		<ul class="crescendo-attivita__grid">
			<?php foreach ( $crescendo_items as $crescendo_index => $crescendo_item ) : ?>
				<li class="crescendo-attivita__card">
					<span class="crescendo-attivita__index" aria-hidden="true"><?php echo esc_html( str_pad( (string) ( $crescendo_index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>
					<h3 class="crescendo-attivita__name"><?php echo esc_html( (string) $crescendo_item['nome'] ); ?></h3>

					<?php if ( ! empty( $crescendo_item['testo'] ) ) : ?>
						<p class="crescendo-attivita__text"><?php echo esc_html( (string) $crescendo_item['testo'] ); ?></p>
					<?php endif; ?>

					<?php
					$crescendo_orario = trim( (string) ( $crescendo_item['orario'] ?? '' ) );
					$crescendo_luogo  = trim( (string) ( $crescendo_item['luogo'] ?? '' ) );
					?>
					<?php if ( '' !== $crescendo_orario || '' !== $crescendo_luogo ) : ?>
						<div class="crescendo-attivita__meta">
							<?php if ( '' !== $crescendo_orario ) : ?>
								<span class="crescendo-attivita__meta-item">
									<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 1 1 0 16 8 8 0 0 1 0-16zm-1 3v5.6l4.5 2.6.8-1.7-3.3-1.9V7h-2z"/></svg>
									<span><?php echo esc_html( $crescendo_orario ); ?></span>
								</span>
							<?php endif; ?>
							<?php if ( '' !== $crescendo_luogo ) : ?>
								<span class="crescendo-attivita__meta-item">
									<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
									<span><?php echo esc_html( $crescendo_luogo ); ?></span>
								</span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
