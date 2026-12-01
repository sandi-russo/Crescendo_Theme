<?php
/**
 * Render: dettagli evento + countdown.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

// Le card dati e countdown compaiono una sola volta per pagina, anche se
// il blocco finisce due volte nel contenuto (per esempio template + pagina).
if ( ! empty( $GLOBALS['crescendo_info_evento_mostrato'] ) ) {
	return;
}

$crescendo_auto  = ! isset( $attributes['auto'] ) || ! empty( $attributes['auto'] );
$crescendo_data  = trim( (string) ( $attributes['data'] ?? '' ) );
$crescendo_luogo = trim( (string) ( $attributes['luogo'] ?? '' ) );
$crescendo_quota = trim( (string) ( $attributes['quota'] ?? '' ) );
$crescendo_orario = '';
$crescendo_spese  = array();
$crescendo_target = trim( (string) ( $attributes['target'] ?? '' ) );
$crescendo_evento_id = 0;
$crescendo_post_id   = (int) get_the_ID();
$crescendo_tipo      = $crescendo_post_id > 0 ? get_post_type( $crescendo_post_id ) : '';

// Sul singolo evento i dati sono quelli dell'evento stesso; sulle pagine
// evento arrivano dall'edizione collegata alla pagina.
if ( $crescendo_auto && 'evento' === $crescendo_tipo ) {
	$crescendo_evento_id = $crescendo_post_id;
} elseif ( $crescendo_auto && 'page' === $crescendo_tipo ) {
	$crescendo_corrente = crescendo_evento_corrente_pagina( $crescendo_post_id );

	if ( $crescendo_corrente ) {
		$crescendo_evento_id = $crescendo_corrente->ID;
	}
}

if ( $crescendo_evento_id > 0 ) {
	$crescendo_data   = crescendo_evento_data_range( $crescendo_evento_id, true );
	$crescendo_luogo  = trim( (string) get_post_meta( $crescendo_evento_id, '_crescendo_luogo', true ) );
	$crescendo_quota  = crescendo_evento_quota( $crescendo_evento_id );
	$crescendo_target = crescendo_evento_target( $crescendo_evento_id );
	$crescendo_orario = crescendo_evento_orario( $crescendo_evento_id );
	$crescendo_spese  = crescendo_evento_spese( $crescendo_evento_id );

	// Edizioni con il solo anno: la data completa non c'è, ma l'anno sì.
	if ( '' === $crescendo_data && function_exists( 'crescendo_evento_anno' ) ) {
		$crescendo_data = crescendo_evento_anno( $crescendo_evento_id );
	}
}

// I dati dell'edizione restano visibili anche dopo l'evento: la pagina
// dell'edizione deve raccontare com'è andata. Il conto alla rovescia no.


$crescendo_rows  = array();

if ( '' !== $crescendo_data ) {
	$crescendo_rows[] = array( 'data', __( 'Data', 'crescendo' ), $crescendo_data );
}
if ( '' !== $crescendo_orario ) {
	$crescendo_rows[] = array( 'ora', __( 'Orario', 'crescendo' ), $crescendo_orario );
}
if ( '' !== $crescendo_luogo ) {
	$crescendo_rows[] = array( 'luogo', __( 'Luogo', 'crescendo' ), $crescendo_luogo );
}
if ( '' !== $crescendo_quota ) {
	$crescendo_rows[] = array( 'quota', __( 'Quota', 'crescendo' ), $crescendo_quota );
}

if ( ! $crescendo_rows && '' === $crescendo_target ) {
	return;
}

$crescendo_icons = array(
	'data'  => '<path fill="currentColor" d="M7 2v2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm12 8v9H5v-9h14z"/>',
	'ora'   => '<path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 1 1 0 16 8 8 0 0 1 0-16zm-1 3v6l5 3 1-1.7-4-2.3V7h-2z"/>',
	'luogo' => '<path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
	'quota' => '<path fill="currentColor" d="M20.6 12.6 12 21.2a2 2 0 0 1-2.8 0l-6.4-6.4A2 2 0 0 1 2.2 13V4a2 2 0 0 1 2-2h9a2 2 0 0 1 1.4.6l6 6a2 2 0 0 1 0 2.8zM7 9a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>',
);

$crescendo_label    = (string) ( $attributes['label'] ?? '' );
$crescendo_finished = (string) ( $attributes['finished'] ?? '' );
$crescendo_date     = null;

if ( '' !== $crescendo_target ) {
	$crescendo_timezone = wp_timezone();
	$crescendo_date     = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $crescendo_target, $crescendo_timezone );

	if ( ! $crescendo_date ) {
		try {
			$crescendo_date = new DateTimeImmutable( $crescendo_target, $crescendo_timezone );
		} catch ( Exception $e ) {
			$crescendo_date = null;
		}
	}
}

$crescendo_over = false;
$crescendo_vals = array( 'days' => 0, 'hours' => 0, 'minutes' => 0, 'seconds' => 0 );

if ( $crescendo_date ) {
	$crescendo_diff = $crescendo_date->getTimestamp() - ( new DateTimeImmutable( 'now', $crescendo_timezone ) )->getTimestamp();
	$crescendo_over = $crescendo_diff <= 0;
	$crescendo_diff = max( 0, $crescendo_diff );

	$crescendo_vals = array(
		'days'    => (int) floor( $crescendo_diff / DAY_IN_SECONDS ),
		'hours'   => (int) floor( ( $crescendo_diff % DAY_IN_SECONDS ) / HOUR_IN_SECONDS ),
		'minutes' => (int) floor( ( $crescendo_diff % HOUR_IN_SECONDS ) / MINUTE_IN_SECONDS ),
		'seconds' => (int) ( $crescendo_diff % MINUTE_IN_SECONDS ),
	);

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
}

$crescendo_units = array(
	'days'    => __( 'Giorni', 'crescendo' ),
	'hours'   => __( 'Ore', 'crescendo' ),
	'minutes' => __( 'Minuti', 'crescendo' ),
	'seconds' => __( 'Secondi', 'crescendo' ),
);

// Da qui in poi il blocco produce la card: le eventuali copie successive
// nella stessa pagina non devono aggiungerne un'altra.
$GLOBALS['crescendo_info_evento_mostrato'] = true;
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-info-evento crescendo-info-evento' ) ) ); ?>>
	<div class="crescendo-info-evento__grid">
		<?php if ( $crescendo_rows ) : ?>
			<div class="crescendo-info-evento__card">
				<ul class="crescendo-info-evento__list">
					<?php foreach ( $crescendo_rows as $crescendo_row ) : ?>
						<li class="crescendo-info-evento__row">
							<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><?php echo $crescendo_icons[ $crescendo_row[0] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
							<span class="crescendo-info-evento__text">
								<span class="crescendo-info-evento__label"><?php echo esc_html( $crescendo_row[1] ); ?></span>
								<span class="crescendo-info-evento__value"><?php echo esc_html( $crescendo_row[2] ); ?></span>
								<?php if ( 'quota' === $crescendo_row[0] && $crescendo_spese ) : ?>
									<ul class="crescendo-info-evento__breakdown">
										<?php foreach ( $crescendo_spese as $crescendo_spesa ) : ?>
											<li class="crescendo-info-evento__breakdown-item">
												<span class="crescendo-info-evento__breakdown-voce"><?php echo esc_html( $crescendo_spesa['voce'] ); ?></span>
												<span class="crescendo-info-evento__breakdown-importo"><?php echo esc_html( crescendo_prezzo_formattato( $crescendo_spesa['importo'] ) ); ?></span>
											</li>
										<?php endforeach; ?>
									</ul>
								<?php endif; ?>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( $crescendo_date && ! $crescendo_over ) : ?>
			<div class="crescendo-info-evento__card crescendo-info-evento__countdown">
				<?php if ( '' !== $crescendo_label ) : ?>
					<p class="crescendo-countdown__label"><?php echo esc_html( $crescendo_label ); ?></p>
				<?php endif; ?>

				<div class="crescendo-countdown__grid" data-crescendo-countdown data-target="<?php echo esc_attr( $crescendo_date->format( 'c' ) ); ?>" data-finished="<?php echo esc_attr( $crescendo_finished ); ?>"<?php echo $crescendo_over ? ' hidden' : ''; ?>>
					<?php foreach ( $crescendo_units as $crescendo_slug => $crescendo_name ) : ?>
						<div class="crescendo-countdown__unit">
							<span class="crescendo-countdown__value" data-unit="<?php echo esc_attr( $crescendo_slug ); ?>"><?php echo esc_html( 'days' === $crescendo_slug ? (string) $crescendo_vals[ $crescendo_slug ] : str_pad( (string) $crescendo_vals[ $crescendo_slug ], 2, '0', STR_PAD_LEFT ) ); ?></span>
							<span class="crescendo-countdown__name"><?php echo esc_html( $crescendo_name ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>

				<p class="crescendo-countdown__done"<?php echo $crescendo_over ? '' : ' hidden'; ?>><?php echo esc_html( $crescendo_finished ); ?></p>
			</div>
		<?php endif; ?>
	</div>
</section>
