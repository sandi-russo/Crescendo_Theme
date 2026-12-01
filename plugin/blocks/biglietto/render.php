<?php
/**
 * Render del biglietto 5×1000.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_etichetta = trim( (string) ( $attributes['etichetta'] ?? '' ) );
$crescendo_numero    = trim( (string) ( $attributes['numero'] ?? '' ) );
$crescendo_eyebrow   = trim( (string) ( $attributes['eyebrow'] ?? '' ) );
$crescendo_titolo    = trim( (string) ( $attributes['titolo'] ?? '' ) );
$crescendo_testo     = trim( (string) ( $attributes['testo'] ?? '' ) );
$crescendo_nota      = trim( (string) ( $attributes['nota'] ?? '' ) );
$crescendo_mostra_impatto = ! empty( $attributes['mostraImpatto'] );
$crescendo_impatto   = array();
$crescendo_impatto_default = array(
	1 => array( '10 €', __( 'Copri i materiali didattici per un partecipante ai laboratori creativi.', 'crescendo' ) ),
	2 => array( '20 €', __( 'Contribuisci all’organizzazione di un evento gratuito aperto alla città.', 'crescendo' ) ),
	3 => array( '50 €', __( 'Sostieni la produzione audio-video di una nuova puntata di On Board.', 'crescendo' ) ),
);

for ( $crescendo_i = 1; $crescendo_i <= 3; $crescendo_i++ ) {
	$crescendo_importo = trim( (string) ( $attributes[ 'impatto' . $crescendo_i . 'Importo' ] ?? $crescendo_impatto_default[ $crescendo_i ][0] ) );
	$crescendo_testo_impatto = trim( (string) ( $attributes[ 'impatto' . $crescendo_i . 'Testo' ] ?? $crescendo_impatto_default[ $crescendo_i ][1] ) );

	if ( '' === $crescendo_importo && '' === $crescendo_testo_impatto ) {
		continue;
	}

	$crescendo_impatto[] = array(
		'importo' => $crescendo_importo,
		'testo'   => $crescendo_testo_impatto,
		'valore'  => (string) preg_replace( '/[^0-9]/', '', $crescendo_importo ),
	);
}

if ( $crescendo_mostra_impatto && $crescendo_impatto ) {
	$crescendo_impatto_script = CRESCENDO_PLUGIN_DIR . 'assets/sostienici-impatto.js';

	if ( file_exists( $crescendo_impatto_script ) ) {
		wp_enqueue_script(
			'crescendo-sostienici-impatto',
			CRESCENDO_PLUGIN_URL . 'assets/sostienici-impatto.js',
			array(),
			(string) filemtime( $crescendo_impatto_script ),
			true
		);
	}
}

// Il codice fiscale arriva dallo stesso blocco usato altrove: una sola fonte.
$crescendo_cf = '';
$crescendo_rendered = '';

if ( function_exists( 'crescendo_site' ) ) {
	$crescendo_site = crescendo_site();
	$crescendo_cf   = trim( (string) ( $crescendo_site['cf'] ?? '' ) );
}

if ( '' !== $crescendo_cf ) {
	$crescendo_rendered = do_blocks( '<!-- wp:crescendo/copia-cf /-->' );
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-biglietto crescendo-biglietto-wrap' ) ); ?>>
	<?php if ( $crescendo_mostra_impatto && $crescendo_impatto ) : ?>
		<div class="crescendo-impatto">
			<ul class="crescendo-impatto__list">
				<?php foreach ( $crescendo_impatto as $crescendo_riga ) : ?>
					<li>
						<button
							type="button"
							class="crescendo-impatto__row"
							<?php echo '' !== $crescendo_riga['valore'] ? 'data-crescendo-impatto="' . esc_attr( $crescendo_riga['valore'] ) . '"' : ''; ?>
							aria-label="<?php echo esc_attr( sprintf( /* translators: 1: importo, 2: descrizione */ __( 'Seleziona %1$s: %2$s', 'crescendo' ), $crescendo_riga['importo'], $crescendo_riga['testo'] ) ); ?>"
						>
							<?php if ( '' !== $crescendo_riga['importo'] ) : ?>
								<span class="crescendo-impatto__amount"><?php echo esc_html( $crescendo_riga['importo'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $crescendo_riga['testo'] ) : ?>
								<span class="crescendo-impatto__text"><?php echo esc_html( $crescendo_riga['testo'] ); ?></span>
							<?php endif; ?>
						</button>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="wp-block-group crescendo-biglietto">
	<div class="wp-block-group crescendo-biglietto__stub">
		<?php if ( '' !== $crescendo_etichetta ) : ?>
			<p class="crescendo-biglietto__stub-label"><?php echo esc_html( $crescendo_etichetta ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_numero ) : ?>
			<p class="crescendo-biglietto__numero"><span>5&times;</span><?php echo esc_html( $crescendo_numero ); ?></p>
		<?php endif; ?>
	</div>

	<div class="wp-block-group crescendo-biglietto__content">
		<?php if ( '' !== $crescendo_eyebrow ) : ?>
			<p class="crescendo-biglietto__eyebrow"><?php echo esc_html( $crescendo_eyebrow ); ?></p>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_titolo ) : ?>
			<h2 class="wp-block-heading crescendo-biglietto__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_testo ) : ?>
			<p class="crescendo-biglietto__lead"><?php echo esc_html( $crescendo_testo ); ?></p>
		<?php endif; ?>

		<?php echo $crescendo_rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Blocco interno già reso. ?>

		<?php if ( '' !== $crescendo_nota ) : ?>
			<p class="crescendo-biglietto__nota"><?php echo esc_html( $crescendo_nota ); ?></p>
		<?php endif; ?>
	</div>
</div>
</div>
