<?php
/**
 * Render della sidebar evento: info, countdown, iscrizione e risorse.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_evento_id = (int) get_the_ID();

if ( 'evento' !== get_post_type( $crescendo_evento_id ) ) {
	return;
}

$crescendo_data      = function_exists( 'crescendo_evento_data_range' ) ? crescendo_evento_data_range( $crescendo_evento_id, true ) : '';
$crescendo_anno      = (string) get_post_meta( $crescendo_evento_id, '_crescendo_anno', true );
$crescendo_orario    = function_exists( 'crescendo_evento_orario' ) ? crescendo_evento_orario( $crescendo_evento_id ) : '';
$crescendo_luogo     = trim( (string) get_post_meta( $crescendo_evento_id, '_crescendo_luogo', true ) );
$crescendo_indirizzo = trim( (string) get_post_meta( $crescendo_evento_id, '_crescendo_indirizzo', true ) );
$crescendo_quota     = function_exists( 'crescendo_evento_quota' ) ? crescendo_evento_quota( $crescendo_evento_id ) : '';
$crescendo_spese     = function_exists( 'crescendo_evento_spese' ) ? crescendo_evento_spese( $crescendo_evento_id ) : array();
$crescendo_concluso  = function_exists( 'crescendo_evento_concluso' ) ? crescendo_evento_concluso( $crescendo_evento_id ) : false;
$crescendo_target    = function_exists( 'crescendo_evento_target' ) ? crescendo_evento_target( $crescendo_evento_id ) : '';

if ( '' === $crescendo_data && '' !== $crescendo_anno ) {
	$crescendo_data = $crescendo_anno;
}

$crescendo_maps_url = '';

$crescendo_luogo_testo = '';

if ( '' !== $crescendo_luogo || '' !== $crescendo_indirizzo ) {
	$crescendo_maps_query = '' !== $crescendo_indirizzo ? $crescendo_indirizzo : $crescendo_luogo;
	$crescendo_maps_url   = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( $crescendo_maps_query );

	if ( '' !== $crescendo_indirizzo ) {
		$crescendo_luogo_testo = $crescendo_indirizzo;

		if ( '' !== $crescendo_luogo && false === stripos( $crescendo_indirizzo, $crescendo_luogo ) ) {
			$crescendo_luogo_testo = $crescendo_luogo . ', ' . $crescendo_indirizzo;
		}
	} else {
		$crescendo_luogo_testo = $crescendo_luogo;
	}
}

// Link "Salva nel calendario" (Google Calendar).
$crescendo_calendar_url = '';
$crescendo_data_inizio  = (string) get_post_meta( $crescendo_evento_id, '_crescendo_data_inizio', true );
$crescendo_data_fine    = (string) get_post_meta( $crescendo_evento_id, '_crescendo_data_fine', true );
$crescendo_ora_inizio   = (string) get_post_meta( $crescendo_evento_id, '_crescendo_ora_inizio', true );
$crescendo_ora_fine     = (string) get_post_meta( $crescendo_evento_id, '_crescendo_ora_fine', true );

if ( '' !== $crescendo_data_inizio ) {
	$crescendo_fine_data = '' !== $crescendo_data_fine ? $crescendo_data_fine : $crescendo_data_inizio;
	$crescendo_titolo_ev = get_the_title( $crescendo_evento_id );
	$crescendo_luogo_ev  = trim( $crescendo_luogo . ' ' . $crescendo_indirizzo );

	if ( '' !== $crescendo_ora_inizio ) {
		$crescendo_inizio_g = str_replace( '-', '', $crescendo_data_inizio ) . 'T' . str_replace( ':', '', $crescendo_ora_inizio ) . '00';

		if ( '' !== $crescendo_ora_fine ) {
			$crescendo_fine_g = str_replace( '-', '', $crescendo_fine_data ) . 'T' . str_replace( ':', '', $crescendo_ora_fine ) . '00';
		} else {
			$crescendo_fine_g = wp_date( 'Ymd\THis', strtotime( $crescendo_fine_data . ' ' . $crescendo_ora_inizio ) + 2 * HOUR_IN_SECONDS );
		}

		$crescendo_dates_g = $crescendo_inizio_g . '/' . $crescendo_fine_g;
	} else {
		$crescendo_dates_g = str_replace( '-', '', $crescendo_data_inizio ) . '/' . wp_date( 'Ymd', strtotime( $crescendo_fine_data . ' +1 day' ) );
	}

	$crescendo_calendar_url = add_query_arg(
		array(
			'action'   => 'TEMPLATE',
			'text'     => $crescendo_titolo_ev,
			'dates'    => $crescendo_dates_g,
			'details'  => get_permalink( $crescendo_evento_id ),
			'location' => $crescendo_luogo_ev,
			'ctz'      => wp_timezone_string(),
		),
		'https://calendar.google.com/calendar/render'
	);
}

$crescendo_date     = null;
$crescendo_over     = false;
$crescendo_vals     = array(
	'days'    => 0,
	'hours'   => 0,
	'minutes' => 0,
	'seconds' => 0,
);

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
	}
}

$crescendo_mostra     = '0' !== (string) get_post_meta( $crescendo_evento_id, '_crescendo_mostra_iscrizione', true );
$crescendo_modulo_id  = absint( get_post_meta( $crescendo_evento_id, '_crescendo_modulo_id', true ) );
$crescendo_link       = trim( (string) get_post_meta( $crescendo_evento_id, '_crescendo_link_iscrizione', true ) );
$crescendo_url        = '';
$crescendo_modulo_ok  = false;
$crescendo_modulo_aperto = true;

if ( $crescendo_modulo_id > 0 ) {
	$crescendo_modulo = get_post( $crescendo_modulo_id );

	if ( $crescendo_modulo && 'modulo' === $crescendo_modulo->post_type && 'publish' === $crescendo_modulo->post_status ) {
		$crescendo_url      = (string) get_permalink( $crescendo_modulo );
		$crescendo_modulo_ok = true;
		$crescendo_modulo_aperto = function_exists( 'crescendo_modulo_aperto' ) ? crescendo_modulo_aperto( $crescendo_modulo_id ) : true;
	}
} elseif ( '' !== $crescendo_link ) {
	$crescendo_url = $crescendo_link;
}

$crescendo_chiuso = $crescendo_concluso || ! $crescendo_mostra;

if ( $crescendo_modulo_ok && ! $crescendo_modulo_aperto ) {
	$crescendo_chiuso = true;
}

if ( $crescendo_chiuso ) {
	$crescendo_url = '';
}

$crescendo_indice = function_exists( 'crescendo_evento_indice' ) ? crescendo_evento_indice( $crescendo_evento_id ) : array();

$crescendo_risorse_raw = get_post_meta( $crescendo_evento_id, '_crescendo_risorse', true );
$crescendo_risorse     = is_array( $crescendo_risorse_raw ) ? $crescendo_risorse_raw : json_decode( (string) $crescendo_risorse_raw, true );
$crescendo_risorse     = is_array( $crescendo_risorse ) ? $crescendo_risorse : array();

$crescendo_righe = array();

if ( '' !== $crescendo_data ) {
	$crescendo_righe[] = array( 'data', __( 'Data', 'crescendo' ), $crescendo_data );
}

if ( '' !== $crescendo_orario ) {
	$crescendo_righe[] = array( 'ora', __( 'Orario', 'crescendo' ), $crescendo_orario );
}

if ( '' !== $crescendo_luogo_testo ) {
	$crescendo_righe[] = array(
		'luogo',
		__( 'Luogo', 'crescendo' ),
		$crescendo_luogo_testo,
	);
}

// A edizione conclusa il costo non serve più: restano data, orario e luogo.
if ( '' !== $crescendo_quota && ! $crescendo_concluso ) {
	$crescendo_righe[] = array( 'quota', __( 'Quota', 'crescendo' ), $crescendo_quota );
}

$crescendo_mostra_limite = '1' === (string) get_post_meta( $crescendo_evento_id, '_crescendo_mostra_limite', true );

if ( $crescendo_mostra_limite && ! $crescendo_concluso && $crescendo_modulo_id > 0 && function_exists( 'crescendo_modulo_impostazioni' ) && function_exists( 'crescendo_modulo_posti_occupati' ) ) {
	$crescendo_impostazioni_modulo = crescendo_modulo_impostazioni( $crescendo_modulo_id );
	$crescendo_limite_posti        = (int) ( $crescendo_impostazioni_modulo['limite'] ?? 0 );

	if ( $crescendo_limite_posti > 0 ) {
		$crescendo_occupati = crescendo_modulo_posti_occupati( $crescendo_modulo_id );
		$crescendo_liberi   = max( 0, $crescendo_limite_posti - $crescendo_occupati );
		$crescendo_posti    = $crescendo_liberi > 0
			? sprintf(
				/* translators: 1: posti liberi, 2: posti totali */
				__( '%1$d disponibili su %2$d', 'crescendo' ),
				$crescendo_liberi,
				$crescendo_limite_posti
			)
			: __( 'Nessun posto disponibile', 'crescendo' );

		$crescendo_righe[] = array( 'posti', __( 'Posti', 'crescendo' ), $crescendo_posti );
	}
}

if ( ! $crescendo_righe && ! $crescendo_risorse && '' === $crescendo_url && ! $crescendo_date ) {
	return;
}

if ( $crescendo_date && ! $crescendo_over ) {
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

$crescendo_icons = array(
	'data'  => '<path fill="currentColor" d="M7 2v2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm12 8v9H5v-9h14z"/>',
	'ora'   => '<path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm0 2a8 8 0 1 1 0 16 8 8 0 0 1 0-16zm-1 3v6l5 3 1-1.7-4-2.3V7h-2z"/>',
	'luogo' => '<path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/>',
	'quota' => '<path fill="currentColor" d="M20.6 12.6 12 21.2a2 2 0 0 1-2.8 0l-6.4-6.4A2 2 0 0 1 2.2 13V4a2 2 0 0 1 2-2h9a2 2 0 0 1 1.4.6l6 6a2 2 0 0 1 0 2.8zM7 9a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/>',
	'posti' => '<path fill="currentColor" d="M16 11a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm-8 1a3 3 0 1 0-3-3 3 3 0 0 0 3 3zm8 1c-2.7 0-8 1.3-8 4v3h16v-3c0-2.7-5.3-4-8-4zM8 14c-2.3 0-6 1.2-6 3.5V20h6v-2c0-1.2.6-2.3 1.6-3.2A9.6 9.6 0 0 0 8 14z"/>',
);
?>
<aside <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-sidebar-evento crescendo-sidebar-evento' ) ); ?>>
	<?php if ( $crescendo_righe ) : ?>
		<div class="crescendo-sidebar__card crescendo-sidebar__info">
			<p class="crescendo-sidebar__eyebrow"><?php esc_html_e( 'Info pratiche', 'crescendo' ); ?></p>
			<ul class="crescendo-sidebar__list">
				<?php foreach ( $crescendo_righe as $crescendo_riga ) : ?>
					<li class="crescendo-sidebar__row">
						<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><?php echo $crescendo_icons[ $crescendo_riga[0] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></svg>
						<span class="crescendo-sidebar__row-text">
							<span class="crescendo-sidebar__label"><?php echo esc_html( $crescendo_riga[1] ); ?></span>
							<span class="crescendo-sidebar__value">
								<?php if ( 'luogo' === $crescendo_riga[0] && '' !== $crescendo_maps_url ) : ?>
									<a class="crescendo-sidebar__map" href="<?php echo esc_url( $crescendo_maps_url ); ?>" target="_blank" rel="noopener">
										<?php echo nl2br( esc_html( $crescendo_riga[2] ) ); ?>
										<span aria-hidden="true">↗</span>
									</a>
								<?php else : ?>
									<?php echo nl2br( esc_html( $crescendo_riga[2] ) ); ?>
								<?php endif; ?>
							</span>
							<?php if ( 'data' === $crescendo_riga[0] && '' !== $crescendo_calendar_url ) : ?>
								<a class="crescendo-sidebar__calendar" href="<?php echo esc_url( $crescendo_calendar_url ); ?>" target="_blank" rel="noopener">
									<?php esc_html_e( 'Salva nel calendario', 'crescendo' ); ?>
									<span aria-hidden="true">↗</span>
								</a>
							<?php endif; ?>
							<?php if ( 'quota' === $crescendo_riga[0] && $crescendo_spese ) : ?>
								<ul class="crescendo-sidebar__breakdown">
									<?php foreach ( $crescendo_spese as $crescendo_spesa ) : ?>
										<li>
											<span><?php echo esc_html( $crescendo_spesa['voce'] ); ?></span>
											<span><?php echo esc_html( crescendo_prezzo_formattato( $crescendo_spesa['importo'] ) ); ?></span>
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
		<div class="crescendo-sidebar__countdown" data-crescendo-countdown data-target="<?php echo esc_attr( $crescendo_date->format( 'c' ) ); ?>" data-finished="<?php esc_attr_e( 'L’evento è iniziato', 'crescendo' ); ?>">
			<?php
			$crescendo_unita = array(
				'days'    => __( 'Giorni', 'crescendo' ),
				'hours'   => __( 'Ore', 'crescendo' ),
				'minutes' => __( 'Min', 'crescendo' ),
				'seconds' => __( 'Sec', 'crescendo' ),
			);

			foreach ( $crescendo_unita as $crescendo_slug => $crescendo_nome ) :
				?>
				<span class="crescendo-sidebar__unit">
					<span class="crescendo-sidebar__number" data-unit="<?php echo esc_attr( $crescendo_slug ); ?>"><?php echo esc_html( 'days' === $crescendo_slug ? (string) $crescendo_vals[ $crescendo_slug ] : str_pad( (string) $crescendo_vals[ $crescendo_slug ], 2, '0', STR_PAD_LEFT ) ); ?></span>
					<span class="crescendo-sidebar__unit-name"><?php echo esc_html( $crescendo_nome ); ?></span>
				</span>
			<?php endforeach; ?>
		</div>
		<p class="crescendo-countdown__done crescendo-sidebar__done" hidden><?php esc_html_e( 'L’evento è iniziato', 'crescendo' ); ?></p>
	<?php elseif ( $crescendo_concluso ) : ?>
		<p class="crescendo-sidebar__closed"><?php esc_html_e( 'Edizione conclusa', 'crescendo' ); ?></p>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_url ) : ?>
		<a class="crescendo-sidebar__cta" href="<?php echo esc_url( $crescendo_url ); ?>" rel="noopener">
			<?php esc_html_e( 'Iscriviti', 'crescendo' ); ?>
			<span aria-hidden="true">→</span>
		</a>
		<?php
		$crescendo_micro = trim( $crescendo_quota . ' · ' . __( 'Iscrizione online', 'crescendo' ), ' ·' );
		?>
		<?php if ( '' !== $crescendo_micro ) : ?>
			<p class="crescendo-sidebar__micro"><?php echo esc_html( $crescendo_micro ); ?></p>
		<?php endif; ?>
	<?php elseif ( $crescendo_chiuso && ! $crescendo_concluso ) : ?>
		<p class="crescendo-sidebar__closed"><?php esc_html_e( 'Iscrizioni chiuse', 'crescendo' ); ?></p>
	<?php endif; ?>

	<?php if ( count( $crescendo_indice ) > 1 ) : ?>
		<div class="crescendo-sidebar__card crescendo-sidebar__index">
			<p class="crescendo-sidebar__eyebrow"><?php esc_html_e( 'In questa pagina', 'crescendo' ); ?></p>
			<ul class="crescendo-sidebar__index-list">
				<?php foreach ( $crescendo_indice as $crescendo_voce ) : ?>
					<li class="is-level-<?php echo esc_attr( $crescendo_voce['livello'] ); ?>">
						<a href="#<?php echo esc_attr( $crescendo_voce['id'] ); ?>"><?php echo esc_html( $crescendo_voce['testo'] ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( $crescendo_risorse ) : ?>
		<div class="crescendo-sidebar__card crescendo-sidebar__resources">
			<p class="crescendo-sidebar__eyebrow"><?php esc_html_e( 'Risorse', 'crescendo' ); ?></p>
			<ul class="crescendo-sidebar__resources-list">
				<?php foreach ( $crescendo_risorse as $crescendo_risorsa ) : ?>
					<?php
					$crescendo_etichetta = trim( (string) ( $crescendo_risorsa['etichetta'] ?? '' ) );
					$crescendo_risorsa_url = trim( (string) ( $crescendo_risorsa['url'] ?? '' ) );

					if ( '' === $crescendo_etichetta || '' === $crescendo_risorsa_url ) {
						continue;
					}
					?>
					<li>
						<a href="<?php echo esc_url( $crescendo_risorsa_url ); ?>" target="_blank" rel="noopener">
							<span><?php echo esc_html( $crescendo_etichetta ); ?></span>
							<span aria-hidden="true">↓</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_url ) : ?>
		<div class="crescendo-sidebar__mobile-bar">
			<div class="crescendo-sidebar__mobile-info">
				<?php if ( '' !== $crescendo_data ) : ?>
					<span class="crescendo-sidebar__mobile-date"><?php echo esc_html( $crescendo_data ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $crescendo_quota ) : ?>
					<span class="crescendo-sidebar__mobile-quota"><?php echo esc_html( $crescendo_quota ); ?></span>
				<?php endif; ?>
			</div>
			<a class="crescendo-sidebar__mobile-cta" href="<?php echo esc_url( $crescendo_url ); ?>" rel="noopener"><?php esc_html_e( 'Iscriviti', 'crescendo' ); ?></a>
		</div>
	<?php endif; ?>
</aside>
