<?php
/**
 * Render del calendario eventi: griglia del mese e elenco leggibile.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = (string) ( $attributes['titolo'] ?? '' );

$crescendo_cal_script = CRESCENDO_PLUGIN_DIR . 'assets/calendario.js';

if ( file_exists( $crescendo_cal_script ) ) {
	wp_enqueue_script(
		'crescendo-calendario',
		CRESCENDO_PLUGIN_URL . 'assets/calendario.js',
		array(),
		(string) filemtime( $crescendo_cal_script ),
		true
	);
}
$crescendo_desc   = (string) ( $attributes['descrizione'] ?? '' );

$crescendo_oggi         = current_time( 'Y-m-d' );
$crescendo_mese_default = current_time( 'Y-m' );

// phpcs:ignore WordPress.Security.NonceVerification.Recommended
$crescendo_mese = isset( $_GET['mese'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['mese'] ) ) : '';

if ( ! preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $crescendo_mese ) ) {
	$crescendo_mese = $crescendo_mese_default;
}

$crescendo_primo_ts     = (int) strtotime( $crescendo_mese . '-01' );
$crescendo_giorni_mese  = (int) date( 't', $crescendo_primo_ts );
$crescendo_primo        = $crescendo_mese . '-01';
$crescendo_ultimo       = $crescendo_mese . '-' . str_pad( (string) $crescendo_giorni_mese, 2, '0', STR_PAD_LEFT );
$crescendo_ultimo_ts    = (int) strtotime( $crescendo_ultimo );
$crescendo_mese_label   = date_i18n( 'F Y', $crescendo_primo_ts );
$crescendo_mese_corrente = $crescendo_mese === $crescendo_mese_default;

$crescendo_eventi = get_posts(
	array(
		'post_type'      => 'evento',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'meta_key'       => '_crescendo_data_inizio', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_crescendo_data_inizio',
				'value'   => $crescendo_ultimo,
				'compare' => '<=',
				'type'    => 'DATE',
			),
			array(
				'relation' => 'OR',
				array(
					'key'     => '_crescendo_data_fine',
					'value'   => $crescendo_primo,
					'compare' => '>=',
					'type'    => 'DATE',
				),
				array(
					'key'     => '_crescendo_data_fine',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => '_crescendo_data_fine',
					'value'   => '',
					'compare' => '=',
				),
			),
		),
	)
);

$crescendo_per_giorno = array();

foreach ( $crescendo_eventi as $crescendo_evento ) {
	$crescendo_inizio = (string) get_post_meta( $crescendo_evento->ID, '_crescendo_data_inizio', true );
	$crescendo_fine   = (string) get_post_meta( $crescendo_evento->ID, '_crescendo_data_fine', true );
	$crescendo_inizio = '' !== $crescendo_inizio ? $crescendo_inizio : $crescendo_fine;

	if ( '' === $crescendo_inizio ) {
		continue;
	}

	$crescendo_fine    = '' !== $crescendo_fine ? $crescendo_fine : $crescendo_inizio;
	$crescendo_da_ts   = max( (int) strtotime( $crescendo_inizio ), $crescendo_primo_ts );
	$crescendo_a_ts    = min( (int) strtotime( $crescendo_fine ), $crescendo_ultimo_ts );
	$crescendo_ora     = (string) get_post_meta( $crescendo_evento->ID, '_crescendo_ora_inizio', true );
	$crescendo_orario  = function_exists( 'crescendo_evento_orario' ) ? crescendo_evento_orario( (int) $crescendo_evento->ID ) : $crescendo_ora;
	$crescendo_luogo   = (string) get_post_meta( $crescendo_evento->ID, '_crescendo_luogo', true );
	$crescendo_link     = crescendo_evento_link_pagina( $crescendo_evento->ID );
	$crescendo_titolo_evento = get_the_title( $crescendo_evento );
	$crescendo_start_ts = (int) strtotime( $crescendo_inizio );

	if ( $crescendo_a_ts < $crescendo_da_ts || '' === $crescendo_link ) {
		continue;
	}

	for ( $crescendo_ts = $crescendo_da_ts; $crescendo_ts <= $crescendo_a_ts; $crescendo_ts = (int) strtotime( '+1 day', $crescendo_ts ) ) {
		$crescendo_giorno = (int) date( 'j', $crescendo_ts );

		$crescendo_per_giorno[ $crescendo_giorno ][] = array(
			'title'   => '' !== $crescendo_titolo_evento ? $crescendo_titolo_evento : __( 'Evento', 'crescendo' ),
			'url'     => $crescendo_link,
			'ora'     => $crescendo_ora,
			'orario'  => $crescendo_orario,
			'luogo'   => $crescendo_luogo,
			'inizio'  => $crescendo_inizio,
			'fine'    => $crescendo_fine,
			'ripresa' => $crescendo_ts > $crescendo_start_ts,
		);
	}
}

foreach ( $crescendo_per_giorno as &$crescendo_voci ) {
	usort(
		$crescendo_voci,
		static function ( array $a, array $b ): int {
			$ora = strcmp( $a['ora'], $b['ora'] );

			return 0 !== $ora ? $ora : strcasecmp( $a['title'], $b['title'] );
		}
	);
}
unset( $crescendo_voci );

ksort( $crescendo_per_giorno );

$crescendo_base = (string) get_post_type_archive_link( 'evento' );

// /eventi/ ora è una pagina normale: le frecce del mese restano su di lei.
if ( '' === $crescendo_base && is_singular() ) {
	$crescendo_base = (string) get_permalink();
}

if ( '' === $crescendo_base ) {
	$crescendo_base = home_url( '/' );
}

$crescendo_anchor = wp_unique_id( 'calendario-' );

$crescendo_prev_ts   = (int) strtotime( '-1 month', $crescendo_primo_ts );
$crescendo_next_ts   = (int) strtotime( '+1 month', $crescendo_primo_ts );
$crescendo_prev_url  = add_query_arg( 'mese', date( 'Y-m', $crescendo_prev_ts ), $crescendo_base ) . '#' . $crescendo_anchor;
$crescendo_next_url  = add_query_arg( 'mese', date( 'Y-m', $crescendo_next_ts ), $crescendo_base ) . '#' . $crescendo_anchor;

$crescendo_lunedi       = (int) strtotime( '2024-01-01' ); // Un lunedì qualsiasi.
$crescendo_giorni_testa = array();

for ( $crescendo_i = 0; $crescendo_i < 7; $crescendo_i++ ) {
	$crescendo_giorni_testa[] = ucfirst( date_i18n( 'D', $crescendo_lunedi + $crescendo_i * DAY_IN_SECONDS ) );
}

$crescendo_celle   = (int) date( 'N', $crescendo_primo_ts ) - 1;
$crescendo_settimane = array();
$crescendo_riga    = array();

for ( $crescendo_i = 0; $crescendo_i < $crescendo_celle; $crescendo_i++ ) {
	$crescendo_riga[] = 0;
}

for ( $crescendo_giorno = 1; $crescendo_giorno <= $crescendo_giorni_mese; $crescendo_giorno++ ) {
	$crescendo_riga[] = $crescendo_giorno;

	if ( 7 === count( $crescendo_riga ) ) {
		$crescendo_settimane[] = $crescendo_riga;
		$crescendo_riga        = array();
	}
}

if ( $crescendo_riga ) {
	while ( count( $crescendo_riga ) < 7 ) {
		$crescendo_riga[] = 0;
	}

	$crescendo_settimane[] = $crescendo_riga;
}

$crescendo_ha_eventi = ! empty( $crescendo_per_giorno );
$crescendo_prossimo   = null;

// Mese vuoto: indichiamo dove si trova il prossimo appuntamento.
if ( ! $crescendo_ha_eventi ) {
	$crescendo_dopo = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_crescendo_data_inizio', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_crescendo_data_inizio',
					'value'   => $crescendo_ultimo,
					'compare' => '>',
					'type'    => 'DATE',
				),
			),
		)
	);

	if ( $crescendo_dopo ) {
		$crescendo_dopo_data = (string) get_post_meta( $crescendo_dopo[0]->ID, '_crescendo_data_inizio', true );

		if ( '' !== $crescendo_dopo_data ) {
			$crescendo_dopo_ts   = (int) strtotime( $crescendo_dopo_data );
			$crescendo_prossimo  = array(
				'label' => date_i18n( 'F Y', $crescendo_dopo_ts ),
				'url'   => add_query_arg( 'mese', date( 'Y-m', $crescendo_dopo_ts ), $crescendo_base ) . '#' . $crescendo_anchor,
			);
		}
	}
}
?>
<section id="<?php echo esc_attr( $crescendo_anchor ); ?>" <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-calendario crescendo-calendario' ) ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-calendario__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_desc ) : ?>
		<p class="crescendo-calendario__desc"><?php echo esc_html( $crescendo_desc ); ?></p>
	<?php endif; ?>

	<div class="crescendo-calendario__inner">
		<div class="crescendo-calendario__card">
		<div class="crescendo-calendario__head">
			<a
				class="crescendo-calendario__arrow"
				href="<?php echo esc_url( $crescendo_prev_url ); ?>"
				rel="prev"
				aria-label="<?php echo esc_attr( sprintf( /* translators: nome del mese */ __( 'Mese precedente: %s', 'crescendo' ), date_i18n( 'F Y', $crescendo_prev_ts ) ) ); ?>"
			>
				<span aria-hidden="true">←</span>
				<span class="crescendo-calendario__arrow-label"><?php echo esc_html( date_i18n( 'F Y', $crescendo_prev_ts ) ); ?></span>
			</a>

			<h3 class="crescendo-calendario__month"><?php echo esc_html( $crescendo_mese_label ); ?></h3>

			<a
				class="crescendo-calendario__arrow is-next"
				href="<?php echo esc_url( $crescendo_next_url ); ?>"
				rel="next"
				aria-label="<?php echo esc_attr( sprintf( /* translators: nome del mese */ __( 'Mese successivo: %s', 'crescendo' ), date_i18n( 'F Y', $crescendo_next_ts ) ) ); ?>"
			>
				<span class="crescendo-calendario__arrow-label"><?php echo esc_html( date_i18n( 'F Y', $crescendo_next_ts ) ); ?></span>
				<span aria-hidden="true">→</span>
			</a>
		</div>

		<?php if ( ! $crescendo_mese_corrente ) : ?>
			<p class="crescendo-calendario__back">
				<a href="<?php echo esc_url( $crescendo_base . '#' . $crescendo_anchor ); ?>"><?php esc_html_e( 'Torna al mese corrente', 'crescendo' ); ?></a>
			</p>
		<?php endif; ?>

		<table class="crescendo-calendario__table">
			<caption class="crescendo-visually-hidden">
				<?php
				/* translators: nome del mese */
				echo esc_html( sprintf( __( 'Eventi di %s', 'crescendo' ), $crescendo_mese_label ) );
				?>
			</caption>
			<thead>
				<tr>
					<?php foreach ( $crescendo_giorni_testa as $crescendo_nome_giorno ) : ?>
						<th scope="col"><?php echo esc_html( $crescendo_nome_giorno ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $crescendo_settimane as $crescendo_settimana ) : ?>
					<tr>
						<?php foreach ( $crescendo_settimana as $crescendo_giorno ) : ?>
							<?php
							$crescendo_e_oggi = 0 !== $crescendo_giorno && $crescendo_mese === $crescendo_mese_default && (int) current_time( 'j' ) === $crescendo_giorno;
							$crescendo_classi = array( 'crescendo-calendario__cell' );

							if ( 0 === $crescendo_giorno ) {
								$crescendo_classi[] = 'is-empty';
							}

							if ( $crescendo_e_oggi ) {
								$crescendo_classi[] = 'is-today';
							}

							if ( 0 !== $crescendo_giorno && ! empty( $crescendo_per_giorno[ $crescendo_giorno ] ) ) {
								$crescendo_classi[] = 'has-events';
							}
							?>
							<td class="<?php echo esc_attr( implode( ' ', $crescendo_classi ) ); ?>"<?php echo $crescendo_e_oggi ? ' aria-current="date"' : ''; ?>>
								<?php if ( 0 !== $crescendo_giorno ) : ?>
									<span class="crescendo-calendario__day"><?php echo esc_html( (string) $crescendo_giorno ); ?></span>

									<?php if ( ! empty( $crescendo_per_giorno[ $crescendo_giorno ] ) ) : ?>
										<?php foreach ( $crescendo_per_giorno[ $crescendo_giorno ] as $crescendo_voce ) : ?>
											<a
												class="crescendo-calendario__chip<?php echo $crescendo_voce['ripresa'] ? ' is-ripresa' : ''; ?>"
												href="<?php echo esc_url( $crescendo_voce['url'] ); ?>"
												data-crescendo-titolo="<?php echo esc_attr( (string) $crescendo_voce['title'] ); ?>"
												data-crescendo-data="<?php echo esc_attr( ucfirst( date_i18n( 'j F', (int) strtotime( $crescendo_mese . '-' . str_pad( (string) $crescendo_giorno, 2, '0', STR_PAD_LEFT ) ) ) ) ); ?>"
												aria-label="<?php echo esc_attr( trim( ucfirst( date_i18n( 'j F Y', (int) strtotime( $crescendo_mese . '-' . str_pad( (string) $crescendo_giorno, 2, '0', STR_PAD_LEFT ) ) ) ) . ', ' . $crescendo_voce['title'] . ( '' !== $crescendo_voce['luogo'] ? ' — ' . $crescendo_voce['luogo'] : '' ) ) ); ?>"
											>
												<?php if ( '' !== $crescendo_voce['ora'] ) : ?>
													<span class="crescendo-calendario__time"><?php echo esc_html( '' !== $crescendo_voce['orario'] ? $crescendo_voce['orario'] : $crescendo_voce['ora'] ); ?></span>
												<?php endif; ?>
												<span class="crescendo-calendario__event"><?php echo esc_html( ( $crescendo_voce['ripresa'] ? '↳ ' : '' ) . $crescendo_voce['title'] ); ?></span>
											</a>
										<?php endforeach; ?>
									<?php endif; ?>
								<?php endif; ?>
							</td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<p class="crescendo-calendario__legend">
			<span class="is-today"><?php esc_html_e( 'Oggi', 'crescendo' ); ?></span>
			<span class="is-event"><?php esc_html_e( 'Evento', 'crescendo' ); ?></span>
		</p>

		<div class="crescendo-calendario__focus" data-crescendo-calendario-focus hidden></div>

		<?php if ( ! $crescendo_ha_eventi ) : ?>
			<p class="crescendo-calendario__empty">
				<?php esc_html_e( 'Nessun evento in questo mese.', 'crescendo' ); ?>
				<?php if ( $crescendo_prossimo ) : ?>
					<a href="<?php echo esc_url( $crescendo_prossimo['url'] ); ?>">
						<?php
						/* translators: nome del mese */
						echo esc_html( sprintf( __( 'Vai a %s', 'crescendo' ), $crescendo_prossimo['label'] ) );
						?>
						<span aria-hidden="true">→</span>
					</a>
				<?php endif; ?>
			</p>
		<?php endif; ?>

		<?php if ( $crescendo_ha_eventi ) : ?>
			<div class="crescendo-calendario__agenda">
				<ul class="crescendo-calendario__list">
						<?php foreach ( $crescendo_per_giorno as $crescendo_giorno => $crescendo_voci ) : ?>
							<?php $crescendo_giorno_ts = (int) strtotime( $crescendo_mese . '-' . str_pad( (string) $crescendo_giorno, 2, '0', STR_PAD_LEFT ) ); ?>
							<li class="crescendo-calendario__list-day">
								<p class="crescendo-calendario__list-date">
									<span class="crescendo-calendario__list-num"><?php echo esc_html( (string) $crescendo_giorno ); ?></span>
									<?php echo esc_html( ucfirst( date_i18n( 'F, l', $crescendo_giorno_ts ) ) ); ?>
								</p>

								<ul class="crescendo-calendario__list-events">
									<?php foreach ( $crescendo_voci as $crescendo_voce ) : ?>
										<li class="crescendo-calendario__list-event">
											<a href="<?php echo esc_url( $crescendo_voce['url'] ); ?>">
												<?php if ( '' !== $crescendo_voce['ora'] ) : ?>
													<span class="crescendo-calendario__list-time"><?php echo esc_html( '' !== $crescendo_voce['orario'] ? $crescendo_voce['orario'] : $crescendo_voce['ora'] ); ?></span>
												<?php endif; ?>
												<span class="crescendo-calendario__list-name"><?php echo esc_html( $crescendo_voce['title'] ); ?></span>
												<?php if ( '' !== $crescendo_voce['luogo'] ) : ?>
													<span class="crescendo-calendario__list-place"><?php echo esc_html( $crescendo_voce['luogo'] ); ?></span>
												<?php endif; ?>
											</a>
										</li>
									<?php endforeach; ?>
								</ul>
							</li>
						<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
		</div>
	</div>
</section>
