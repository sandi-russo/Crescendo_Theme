<?php
/**
 * Codice fiscale con pulsante di copia.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_site = function_exists( 'crescendo_site' ) ? crescendo_site() : array();
$crescendo_cf   = trim( (string) ( $crescendo_site['cf'] ?? '' ) );
$crescendo_nome = trim( (string) ( $crescendo_site['intestatario'] ?? '' ) );
$crescendo_label = trim( (string) ( $attributes['label'] ?? '' ) );
$crescendo_button = trim( (string) ( $attributes['button'] ?? '' ) );

if ( '' === $crescendo_cf ) {
	if ( current_user_can( 'manage_options' ) ) {
		echo '<p class="crescendo-copia-cf__empty">' . esc_html__( 'Aggiungi il codice fiscale in Crescendo → Dati associazione.', 'crescendo' ) . '</p>';
	}

	return;
}

$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/copia.js';

wp_enqueue_script(
	'crescendo-copia',
	CRESCENDO_PLUGIN_URL . 'assets/copia.js',
	array(),
	file_exists( $crescendo_script ) ? (string) filemtime( $crescendo_script ) : CRESCENDO_VERSION,
	true
);

$crescendo_wrapper = get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-copia-cf crescendo-copia-cf' ) );
?>
<div <?php echo $crescendo_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="crescendo-copia-cf__info">
		<span class="crescendo-copia-cf__label">
			<?php echo esc_html( '' !== $crescendo_label ? $crescendo_label : __( 'Codice fiscale', 'crescendo' ) ); ?><?php echo '' !== $crescendo_nome ? ' &middot; ' . esc_html( $crescendo_nome ) : ''; ?>
		</span>
		<span class="crescendo-copia-cf__code"><?php echo esc_html( $crescendo_cf ); ?></span>
	</div>

	<button type="button" class="crescendo-copia-cf__button" data-crescendo-copy="<?php echo esc_attr( $crescendo_cf ); ?>" data-copied-label="<?php esc_attr_e( 'CF Copiato ✓', 'crescendo' ); ?>" aria-live="polite">
		<?php echo esc_html( '' !== $crescendo_button ? $crescendo_button : __( 'Copia CF', 'crescendo' ) ); ?>
	</button>
</div>
