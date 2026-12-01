<?php
/**
 * Render del countdown.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_target = trim( (string) ( $attributes['target'] ?? '' ) );

if ( '' === $crescendo_target ) {
	return;
}

$crescendo_timezone = wp_timezone();
$crescendo_date     = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $crescendo_target, $crescendo_timezone );

if ( ! $crescendo_date ) {
	try {
		$crescendo_date = new DateTimeImmutable( $crescendo_target, $crescendo_timezone );
	} catch ( Exception $e ) {
		return;
	}
}

$crescendo_label = (string) ( $attributes['label'] ?? '' );
$crescendo_done  = (string) ( $attributes['finished'] ?? '' );

$crescendo_diff = $crescendo_date->getTimestamp() - ( new DateTimeImmutable( 'now', $crescendo_timezone ) )->getTimestamp();
$crescendo_over = $crescendo_diff <= 0;
$crescendo_diff = max( 0, $crescendo_diff );

$crescendo_days    = (int) floor( $crescendo_diff / DAY_IN_SECONDS );
$crescendo_hours   = (int) floor( ( $crescendo_diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS );
$crescendo_minutes = (int) floor( ( $crescendo_diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS );
$crescendo_seconds = (int) ( $crescendo_diff % MINUTE_IN_SECONDS );

$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/countdown.js';

if ( file_exists( $crescendo_script ) ) {
	wp_enqueue_script(
		'crescendo-countdown',
		CRESCENDO_PLUGIN_URL . 'assets/countdown.js',
		array(),
		(string) filemtime( $crescendo_script ),
		true
	);
}

$crescendo_units = array(
	'days'    => array( __( 'Giorni', 'crescendo' ), $crescendo_days ),
	'hours'   => array( __( 'Ore', 'crescendo' ), $crescendo_hours ),
	'minutes' => array( __( 'Minuti', 'crescendo' ), $crescendo_minutes ),
	'seconds' => array( __( 'Secondi', 'crescendo' ), $crescendo_seconds ),
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-countdown crescendo-countdown' ) ) ); ?>>
	<div class="crescendo-countdown__inner">
		<?php if ( '' !== $crescendo_label ) : ?>
			<p class="crescendo-countdown__label"><?php echo esc_html( $crescendo_label ); ?></p>
		<?php endif; ?>

		<div class="crescendo-countdown__grid" data-crescendo-countdown data-target="<?php echo esc_attr( $crescendo_date->format( 'c' ) ); ?>" data-finished="<?php echo esc_attr( $crescendo_done ); ?>"<?php echo $crescendo_over ? ' hidden' : ''; ?>>
			<?php foreach ( $crescendo_units as $crescendo_slug => $crescendo_unit ) : ?>
				<div class="crescendo-countdown__unit">
					<span class="crescendo-countdown__value" data-unit="<?php echo esc_attr( $crescendo_slug ); ?>"><?php echo esc_html( 'days' === $crescendo_slug ? (string) $crescendo_unit[1] : str_pad( (string) $crescendo_unit[1], 2, '0', STR_PAD_LEFT ) ); ?></span>
					<span class="crescendo-countdown__name"><?php echo esc_html( $crescendo_unit[0] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>

		<p class="crescendo-countdown__done"<?php echo $crescendo_over ? '' : ' hidden'; ?>><?php echo esc_html( $crescendo_done ); ?></p>
	</div>
</section>
