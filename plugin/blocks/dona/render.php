<?php
/**
 * Render del blocco "Dona il tuo 5x1000".
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_eyebrow = (string) ( $attributes['eyebrow'] ?? '' );
$crescendo_title   = (string) ( $attributes['title'] ?? '' );
$crescendo_note    = (string) ( $attributes['note'] ?? '' );
$crescendo_bg      = (string) ( $attributes['background'] ?? 'crimson-red' );

$crescendo_site = function_exists( 'crescendo_site' ) ? crescendo_site() : array();

// Logo dedicato alla sezione: ha la base bianca del volto, così resta leggibile sul rosso.
$crescendo_logo_asset = __DIR__ . '/assets/logo-crescendo.svg';
$crescendo_logo       = '';

if ( is_readable( $crescendo_logo_asset ) ) {
	$crescendo_logo = add_query_arg(
		'ver',
		(string) filemtime( $crescendo_logo_asset ),
		CRESCENDO_PLUGIN_URL . 'blocks/dona/assets/logo-crescendo.svg'
	);
} else {
	$crescendo_logo_id = (int) ( $crescendo_site['logo_id'] ?? 0 );
	if ( $crescendo_logo_id <= 0 ) {
		$crescendo_logo_id = (int) get_theme_mod( 'custom_logo' );
	}
	$crescendo_logo = $crescendo_logo_id > 0 ? wp_get_attachment_image_url( $crescendo_logo_id, 'full' ) : '';
}

$crescendo_intestatario = trim( (string) ( $crescendo_site['intestatario'] ?? '' ) );
if ( '' === $crescendo_intestatario ) {
	$crescendo_intestatario = get_bloginfo( 'name' );
}
$crescendo_cf = trim( (string) ( $crescendo_site['cf'] ?? '' ) );

$crescendo_heart_file = __DIR__ . '/assets/cuore-5xmille.svg';
$crescendo_heart      = is_readable( $crescendo_heart_file ) ? (string) file_get_contents( $crescendo_heart_file ) : '';

if ( '' !== $crescendo_cf ) {
	$crescendo_copy_script = CRESCENDO_PLUGIN_DIR . 'assets/copia.js';

	if ( file_exists( $crescendo_copy_script ) ) {
		wp_enqueue_script(
			'crescendo-copia',
			CRESCENDO_PLUGIN_URL . 'assets/copia.js',
			array(),
			(string) filemtime( $crescendo_copy_script ),
			true
		);
	}
}

$crescendo_title_style = sprintf( 'color:var(--wp--preset--color--%s);', esc_attr( (string) ( $attributes['titleColor'] ?? 'off-white' ) ) );
$crescendo_text_style  = sprintf( 'color:var(--wp--preset--color--%s);', esc_attr( (string) ( $attributes['textColor'] ?? 'off-white' ) ) );
$crescendo_section_style = sprintf(
	'--crescendo-dona-bg:var(--wp--preset--color--%1$s);background-color:var(--wp--preset--color--%1$s);',
	esc_attr( $crescendo_bg )
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-dona crescendo-dona' ), 'style' => $crescendo_section_style ) ); ?>>
	<div class="crescendo-dona__inner">
		<div class="crescendo-dona__testo" style="<?php echo esc_attr( $crescendo_text_style ); ?>">
			<?php if ( '' !== $crescendo_eyebrow ) : ?>
				<p class="crescendo-dona__eyebrow"><?php echo esc_html( $crescendo_eyebrow ); ?></p>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_title ) : ?>
				<h2 class="crescendo-dona__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>">
					<span><?php echo esc_html( $crescendo_title ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( '5 per mille', 'crescendo' ); ?></span>
					<?php echo $crescendo_heart; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</h2>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_note ) : ?>
				<p class="crescendo-dona__note"><?php echo esc_html( $crescendo_note ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( '' !== $crescendo_cf || '' !== $crescendo_intestatario ) : ?>
				<div class="crescendo-dona__fiscal">
					<div class="crescendo-dona__fiscal-info">
						<span class="crescendo-dona__fiscal-label">
							<?php esc_html_e( 'Codice fiscale', 'crescendo' ); ?><?php echo '' !== $crescendo_intestatario ? ' &middot; ' . esc_html( $crescendo_intestatario ) : ''; ?>
						</span>
						<?php if ( '' !== $crescendo_cf ) : ?>
							<span class="crescendo-dona__fiscal-code"><?php echo esc_html( $crescendo_cf ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( '' !== $crescendo_cf ) : ?>
						<button type="button" class="crescendo-dona__copy" data-crescendo-copy="<?php echo esc_attr( $crescendo_cf ); ?>" data-copied-label="<?php echo esc_attr__( 'Copiato!', 'crescendo' ); ?>" aria-live="polite">
							<?php esc_html_e( 'Copia CF', 'crescendo' ); ?>
						</button>
					<?php endif; ?>
				</div>
			<?php endif; ?>
	</div>
</section>
