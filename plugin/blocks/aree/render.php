<?php
/**
 * Render del blocco Aree d'intervento.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_title = (string) ( $attributes['title'] ?? '' );
$crescendo_bg    = (string) ( $attributes['background'] ?? 'off-white' );
$crescendo_items = is_array( $attributes['items'] ?? null ) ? $attributes['items'] : array();

$crescendo_items = array_values(
	array_filter(
		$crescendo_items,
		static function ( $item ): bool {
			return is_array( $item ) && '' !== trim( (string) ( $item['name'] ?? '' ) );
		}
	)
);

if ( '' === $crescendo_title && empty( $crescendo_items ) ) {
	return;
}

$crescendo_title_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);text-align:%3$s;',
	esc_attr( (string) ( $attributes['titleColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['titleSize'] ?? 'x-large' ) ),
	esc_attr( (string) ( $attributes['titleAlign'] ?? 'left' ) )
);

$crescendo_intro = (string) ( $attributes['intro'] ?? '' );

$crescendo_intro_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);text-align:%3$s;',
	esc_attr( (string) ( $attributes['introColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['introSize'] ?? 'medium' ) ),
	esc_attr( (string) ( $attributes['introAlign'] ?? 'left' ) )
);

$crescendo_index_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['indexColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['indexSize'] ?? 'large' ) )
);

$crescendo_name_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['nameColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['nameSize'] ?? 'large' ) )
);

$crescendo_text_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);text-align:%3$s;',
	esc_attr( (string) ( $attributes['textColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['textSize'] ?? 'medium' ) ),
	esc_attr( (string) ( $attributes['textAlign'] ?? 'left' ) )
);

?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-aree crescendo-aree' ), 'style' => 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_bg ) . ');' ) ); ?>>
	<div class="crescendo-aree__inner">
		<?php if ( '' !== $crescendo_title ) : ?>
			<h2 class="crescendo-aree__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>"><?php echo wp_kses_post( $crescendo_title ); ?></h2>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_intro ) : ?>
			<p class="crescendo-aree__intro" style="<?php echo esc_attr( $crescendo_intro_style ); ?>"><?php echo wp_kses_post( $crescendo_intro ); ?></p>
		<?php endif; ?>

		<div class="crescendo-aree__list">
			<?php foreach ( $crescendo_items as $crescendo_index => $crescendo_item ) : ?>
				<div class="crescendo-aree__item">

					<span class="crescendo-aree__index" style="<?php echo esc_attr( $crescendo_index_style ); ?>"><?php echo esc_html( str_pad( (string) ( $crescendo_index + 1 ), 2, '0', STR_PAD_LEFT ) ); ?></span>

					<?php
					$crescendo_nome_area = (string) $crescendo_item['name'];
					$crescendo_testo_area = trim( (string) ( $crescendo_item['text'] ?? '' ) );

					if ( '' === $crescendo_testo_area ) {
						$crescendo_descrizioni = array(
							'Musica' => __( 'Concerti, contest e produzione musicale sul territorio.', 'crescendo' ),
							'Media'  => __( 'Video, foto e racconto degli eventi dell’associazione.', 'crescendo' ),
						);

						$crescendo_testo_area = $crescendo_descrizioni[ $crescendo_nome_area ] ?? sprintf( __( 'Attività e progetti dell’area %s.', 'crescendo' ), $crescendo_nome_area );
					}
					?>

					<h3 class="crescendo-aree__name" style="<?php echo esc_attr( $crescendo_name_style ); ?>"><?php echo esc_html( $crescendo_nome_area ); ?></h3>

					<p class="crescendo-aree__text" style="<?php echo esc_attr( $crescendo_text_style ); ?>"><?php echo wp_kses_post( $crescendo_testo_area ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
