<?php
/**
 * Render del blocco "Altre partnership".
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = trim( (string) ( $attributes['titolo'] ?? '' ) );
$crescendo_intro  = trim( (string) ( $attributes['intro'] ?? '' ) );
$crescendo_id     = (int) get_the_ID();
$crescendo_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;

if ( 'partnership' !== get_post_type( $crescendo_id ) ) {
	return;
}

$crescendo_corrente = crescendo_partnership_data( $crescendo_id );
$crescendo_righe    = array();

foreach ( crescendo_partnership_elenco() as $crescendo_partner ) {
	$crescendo_pid = (int) $crescendo_partner->ID;

	if ( $crescendo_pid === $crescendo_id ) {
		continue;
	}

	$crescendo_data = crescendo_partnership_data( $crescendo_pid );

	if ( '' !== $crescendo_corrente && '' !== $crescendo_data && $crescendo_data >= $crescendo_corrente ) {
		continue;
	}

	$crescendo_righe[] = array(
		'anno'  => crescendo_partnership_anno( $crescendo_pid ),
		'data'  => crescendo_partnership_data_range( $crescendo_pid ),
		'link'  => (string) get_permalink( $crescendo_pid ),
		'titolo' => get_the_title( $crescendo_pid ),
	);
}

if ( ! $crescendo_righe && ! $crescendo_editor ) {
	return;
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-partnership-precedenti crescendo-edizioni crescendo-partnership-precedenti' ) ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-edizioni__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_intro ) : ?>
		<p class="crescendo-edizioni__intro"><?php echo esc_html( $crescendo_intro ); ?></p>
	<?php endif; ?>

	<?php if ( $crescendo_righe ) : ?>
		<div class="crescendo-edizioni__list">
			<?php foreach ( $crescendo_righe as $crescendo_riga ) : ?>
				<div class="crescendo-edizioni__row">
					<?php if ( '' !== $crescendo_riga['anno'] ) : ?>
						<span class="crescendo-edizioni__year"><?php echo esc_html( $crescendo_riga['anno'] ); ?></span>
					<?php endif; ?>

					<span class="crescendo-edizioni__date">
						<?php if ( '' !== $crescendo_riga['data'] ) : ?>
							<span class="crescendo-partnership-precedenti__data"><?php echo esc_html( $crescendo_riga['data'] ); ?></span>
						<?php endif; ?>
						<span class="crescendo-partnership-precedenti__titolo"><?php echo esc_html( $crescendo_riga['titolo'] ); ?></span>
					</span>

					<a class="crescendo-partnership-precedenti__freccia" href="<?php echo esc_url( $crescendo_riga['link'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: nome della partnership */ __( 'Vedi %s', 'crescendo' ), $crescendo_riga['titolo'] ) ); ?>">
						<span aria-hidden="true">&#8594;</span>
					</a>
				</div>
			<?php endforeach; ?>
		</div>
	<?php elseif ( $crescendo_editor ) : ?>
		<p class="components-base-control__help"><?php esc_html_e( 'Nessuna partnership precedente pubblicata: l’elenco compare quando ce ne sono altre.', 'crescendo' ); ?></p>
	<?php endif; ?>
</section>
