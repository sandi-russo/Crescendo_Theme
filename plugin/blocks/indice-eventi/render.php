<?php
/**
 * Render del blocco Indice eventi.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_stato    = in_array( (string) ( $attributes['stato'] ?? 'prossimi' ), array( 'prossimi', 'conclusi', 'tutti' ), true ) ? (string) $attributes['stato'] : 'prossimi';
$crescendo_formato  = 'griglia' === ( $attributes['formato'] ?? '' ) ? 'griglia' : 'carosello';
$crescendo_per      = max( 1, min( 24, (int) ( $attributes['perPage'] ?? 6 ) ) );
$crescendo_area     = (string) ( $attributes['area'] ?? '' );
$crescendo_priorita = ! empty( $attributes['prioritaEvidenza'] );
$crescendo_titolo   = (string) ( $attributes['titolo'] ?? '' );
$crescendo_desc     = (string) ( $attributes['descrizione'] ?? '' );
$crescendo_sfondo   = (string) ( $attributes['sfondo'] ?? '' );
$crescendo_frecce   = ! empty( $attributes['frecce'] );
$crescendo_filtri   = ! empty( $attributes['filtri'] ) && 'griglia' === $crescendo_formato;
$crescendo_cards    = max( 1, min( 4, (int) ( $attributes['cards'] ?? 3 ) ) );

$crescendo_args = array(
	'post_type'      => 'evento',
	'post_status'    => 'publish',
	'posts_per_page' => -1,
	'tax_query'      => array(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
);

if ( '' !== $crescendo_area ) {
	$crescendo_args['tax_query'][] = array(
		'taxonomy' => 'area',
		'field'    => 'slug',
		'terms'    => $crescendo_area,
	);
}

// Il filtro per stato e l'ordine si fanno in PHP: così entrano anche le
// edizioni con il solo anno, che non hanno una data completa da interrogare.
$crescendo_tutti = get_posts( $crescendo_args );
$crescendo_posts = array();

foreach ( $crescendo_tutti as $crescendo_post ) {
	$crescendo_concluso = function_exists( 'crescendo_evento_concluso' )
		? crescendo_evento_concluso( (int) $crescendo_post->ID )
		: false;

	if ( 'prossimi' === $crescendo_stato && $crescendo_concluso ) {
		continue;
	}

	if ( 'conclusi' === $crescendo_stato && ! $crescendo_concluso ) {
		continue;
	}

	$crescendo_posts[] = $crescendo_post;
}

usort(
	$crescendo_posts,
	static function ( WP_Post $a, WP_Post $b ) use ( $crescendo_stato ): int {
		$ordine_a = function_exists( 'crescendo_evento_data_ordine' ) ? crescendo_evento_data_ordine( (int) $a->ID ) : '';
		$ordine_b = function_exists( 'crescendo_evento_data_ordine' ) ? crescendo_evento_data_ordine( (int) $b->ID ) : '';

		if ( $ordine_a === $ordine_b ) {
			return (int) $a->ID <=> (int) $b->ID;
		}

		return 'conclusi' === $crescendo_stato ? strcmp( $ordine_b, $ordine_a ) : strcmp( $ordine_a, $ordine_b );
	}
);

if ( $crescendo_priorita && 'prossimi' === $crescendo_stato ) {
	usort(
		$crescendo_posts,
		static function ( WP_Post $a, WP_Post $b ): int {
			$evidenza_a = (bool) get_post_meta( $a->ID, '_crescendo_in_evidenza', true );
			$evidenza_b = (bool) get_post_meta( $b->ID, '_crescendo_in_evidenza', true );

			if ( $evidenza_a !== $evidenza_b ) {
				return $evidenza_a ? -1 : 1;
			}

			return strcmp(
				(string) get_post_meta( $a->ID, '_crescendo_data_inizio', true ),
				(string) get_post_meta( $b->ID, '_crescendo_data_inizio', true )
			);
		}
	);
}

// Una sola card per famiglia: le edizioni dello stesso evento non si duplicano.
$crescendo_grouped = array();

foreach ( $crescendo_posts as $crescendo_post ) {
	$crescendo_famiglia_id = function_exists( 'crescendo_evento_famiglia_id' )
		? crescendo_evento_famiglia_id( (int) $crescendo_post->ID )
		: 0;
	$crescendo_pagina_id   = absint( get_post_meta( $crescendo_post->ID, '_crescendo_pagina_id', true ) );

	if ( $crescendo_pagina_id > 0 && 'page' !== get_post_type( $crescendo_pagina_id ) ) {
		$crescendo_pagina_id = 0;
	}

	if ( 'conclusi' === $crescendo_stato ) {
		if ( $crescendo_famiglia_id > 0 && function_exists( 'crescendo_famiglia_ha_eventi_futuri' ) && crescendo_famiglia_ha_eventi_futuri( $crescendo_famiglia_id ) ) {
			continue;
		}

		if ( $crescendo_famiglia_id <= 0 && $crescendo_pagina_id > 0 && crescendo_pagina_ha_eventi_futuri( $crescendo_pagina_id ) ) {
			continue;
		}
	}

	if ( $crescendo_famiglia_id > 0 ) {
		$crescendo_group_key = 'famiglia_' . $crescendo_famiglia_id;
	} elseif ( $crescendo_pagina_id > 0 ) {
		$crescendo_group_key = 'pagina_' . $crescendo_pagina_id;
	} else {
		$crescendo_group_key = 'evento_' . $crescendo_post->ID;
	}

	if ( ! isset( $crescendo_grouped[ $crescendo_group_key ] ) ) {
		$crescendo_grouped[ $crescendo_group_key ] = $crescendo_post;
	}
}

$crescendo_posts = array_slice( array_values( $crescendo_grouped ), 0, $crescendo_per );

$crescendo_aree_filtri = array();

if ( $crescendo_filtri ) {
	foreach ( $crescendo_posts as $crescendo_post ) {
		$crescendo_termini = wp_get_object_terms( $crescendo_post->ID, 'area' );

		if ( is_wp_error( $crescendo_termini ) ) {
			continue;
		}

		foreach ( $crescendo_termini as $crescendo_termine ) {
			$crescendo_aree_filtri[ $crescendo_termine->slug ] = $crescendo_termine->name;
		}
	}

	asort( $crescendo_aree_filtri );

	if ( count( $crescendo_aree_filtri ) < 2 ) {
		$crescendo_aree_filtri = array();
		$crescendo_filtri      = false;
	}
}

if ( $crescendo_filtri ) {
	$crescendo_filtri_script = CRESCENDO_PLUGIN_DIR . 'assets/filtri.js';

	wp_enqueue_script(
		'crescendo-filtri',
		CRESCENDO_PLUGIN_URL . 'assets/filtri.js',
		array(),
		file_exists( $crescendo_filtri_script ) ? (string) filemtime( $crescendo_filtri_script ) : CRESCENDO_VERSION,
		true
	);
}

if ( $crescendo_frecce && 'carosello' === $crescendo_formato ) {
	$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/carosello.js';

	wp_enqueue_script(
		'crescendo-carosello',
		CRESCENDO_PLUGIN_URL . 'assets/carosello.js',
		array(),
		file_exists( $crescendo_script ) ? (string) filemtime( $crescendo_script ) : CRESCENDO_VERSION,
		true
	);
}

$crescendo_section_style = '' !== $crescendo_sfondo ? 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_sfondo ) . ');' : '';
$crescendo_desc_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['descrizioneColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['descrizioneSize'] ?? 'medium' ) )
);

$crescendo_logo_fallback = 0;

if ( function_exists( 'crescendo_site' ) ) {
	$crescendo_site_data = crescendo_site();
	$crescendo_logo_fallback = absint( $crescendo_site_data['logo_id'] ?? 0 );
}

if ( $crescendo_logo_fallback <= 0 ) {
	$crescendo_logo_fallback = (int) get_theme_mod( 'custom_logo' );
}

$crescendo_logo_fallback_url = $crescendo_logo_fallback > 0 ? (string) wp_get_attachment_image_url( $crescendo_logo_fallback, 'medium' ) : '';

$crescendo_card_loading  = is_front_page() ? 'eager' : 'lazy';

$crescendo_title_style   = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);text-align:%3$s;',
	esc_attr( (string) ( $attributes['titoloColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['titoloSize'] ?? 'x-large' ) ),
	esc_attr( (string) ( $attributes['titoloAlign'] ?? 'left' ) )
);
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-indice crescendo-indice is-' . $crescendo_formato . ' is-cards-' . $crescendo_cards ), 'style' => $crescendo_section_style ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-indice__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>"><?php echo wp_kses_post( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_desc ) : ?>
		<p class="crescendo-indice__desc" style="<?php echo esc_attr( $crescendo_desc_style ); ?>"><?php echo wp_kses_post( $crescendo_desc ); ?></p>
	<?php endif; ?>


	<?php if ( $crescendo_filtri && ! empty( $crescendo_aree_filtri ) ) : ?>
		<div class="crescendo-indice__filtri" data-crescendo-filtri>
			<button type="button" class="crescendo-indice__filtro is-active" data-filtro="tutti" aria-pressed="true"><?php esc_html_e( 'Tutti', 'crescendo' ); ?></button>
			<?php foreach ( $crescendo_aree_filtri as $crescendo_slug => $crescendo_nome ) : ?>
				<button type="button" class="crescendo-indice__filtro" data-filtro="<?php echo esc_attr( (string) $crescendo_slug ); ?>" aria-pressed="false"><?php echo esc_html( (string) $crescendo_nome ); ?></button>
			<?php endforeach; ?>
			<span class="crescendo-visually-hidden" aria-live="polite" data-crescendo-filtri-stato></span>
		</div>
	<?php endif; ?>

	<?php if ( ! empty( $crescendo_posts ) ) : ?>
		<div class="crescendo-indice__carosello"<?php echo 'carosello' === $crescendo_formato ? ' data-crescendo-carosello' : ''; ?>>
			<?php if ( $crescendo_frecce && 'carosello' === $crescendo_formato ) : ?>
				<div class="crescendo-indice__nav">
					<button type="button" class="crescendo-indice__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Eventi precedenti', 'crescendo' ); ?>">&#8592;</button>
					<button type="button" class="crescendo-indice__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Eventi successivi', 'crescendo' ); ?>">&#8594;</button>
				</div>
			<?php endif; ?>

			<div class="crescendo-indice__track"<?php echo 'carosello' === $crescendo_formato ? ' tabindex="0" role="region" aria-label="' . esc_attr__( 'Elenco eventi', 'crescendo' ) . '"' : ''; ?>>
				<?php
				foreach ( $crescendo_posts as $crescendo_post ) :
					$crescendo_data      = (string) get_post_meta( $crescendo_post->ID, '_crescendo_data_inizio', true );
					$crescendo_data_fine = (string) get_post_meta( $crescendo_post->ID, '_crescendo_data_fine', true );
					$crescendo_luogo     = (string) get_post_meta( $crescendo_post->ID, '_crescendo_luogo', true );
					$crescendo_prezzo    = (string) get_post_meta( $crescendo_post->ID, '_crescendo_prezzo', true );
					$crescendo_ingresso  = (string) get_post_meta( $crescendo_post->ID, '_crescendo_ingresso', true );
					$crescendo_concluso  = function_exists( 'crescendo_evento_concluso' ) ? crescendo_evento_concluso( (int) $crescendo_post->ID ) : false;
					$crescendo_ts        = $crescendo_data ? strtotime( $crescendo_data ) : 0;
					$crescendo_aree      = wp_get_object_terms( $crescendo_post->ID, 'area' );
					$crescendo_area_name = ! is_wp_error( $crescendo_aree ) && ! empty( $crescendo_aree ) ? (string) $crescendo_aree[0]->name : '';
					$crescendo_aree_slug = array();

					if ( ! is_wp_error( $crescendo_aree ) ) {
						foreach ( $crescendo_aree as $crescendo_area_termine ) {
							$crescendo_aree_slug[] = (string) $crescendo_area_termine->slug;
						}
					}
					$crescendo_ts_fine   = $crescendo_data_fine ? strtotime( $crescendo_data_fine ) : 0;
					$crescendo_anno      = (string) get_post_meta( $crescendo_post->ID, '_crescendo_anno', true );
					$crescendo_pagina_id = absint( get_post_meta( $crescendo_post->ID, '_crescendo_pagina_id', true ) );

					if ( $crescendo_pagina_id > 0 && 'page' !== get_post_type( $crescendo_pagina_id ) ) {
						$crescendo_pagina_id = 0;
					}

					$crescendo_link      = crescendo_evento_link_pagina( $crescendo_post->ID );
					$crescendo_famiglia_termine = function_exists( 'crescendo_evento_famiglia_id' ) ? crescendo_evento_famiglia_id( (int) $crescendo_post->ID ) : 0;
					$crescendo_card_title = get_the_title( $crescendo_post );

					if ( $crescendo_famiglia_termine > 0 ) {
						$crescendo_termine_nome = get_term( $crescendo_famiglia_termine, 'famiglia' );

						if ( $crescendo_termine_nome && ! is_wp_error( $crescendo_termine_nome ) ) {
							$crescendo_card_title = $crescendo_termine_nome->name;
						}
					} elseif ( $crescendo_pagina_id > 0 ) {
						$crescendo_card_title = get_the_title( $crescendo_pagina_id );
					}

					$crescendo_thumb_id  = (int) get_post_thumbnail_id( $crescendo_post );

					if ( ! $crescendo_thumb_id && function_exists( 'crescendo_evento_famiglia_id' ) ) {
						$crescendo_famiglia_term = crescendo_evento_famiglia_id( (int) $crescendo_post->ID );

						if ( $crescendo_famiglia_term > 0 ) {
							$crescendo_thumb_id = crescendo_famiglia_immagine( $crescendo_famiglia_term );
						}
					}

					if ( ! $crescendo_thumb_id && $crescendo_pagina_id > 0 ) {
						$crescendo_thumb_id = (int) get_post_thumbnail_id( $crescendo_pagina_id );
					}

					$crescendo_excerpt = function_exists( 'crescendo_evento_descrizione_html' )
						? crescendo_evento_descrizione_html( (int) $crescendo_post->ID )
						: '';

					if ( '' === trim( wp_strip_all_tags( $crescendo_excerpt ) ) ) {
						$crescendo_excerpt = (string) get_the_excerpt( $crescendo_post );
					}

					if ( '' === trim( wp_strip_all_tags( $crescendo_excerpt ) ) && $crescendo_pagina_id > 0 ) {
						$crescendo_excerpt = (string) get_the_excerpt( $crescendo_pagina_id );
					}
					$crescendo_data_badge = '';

					if ( $crescendo_ts ) {
						if ( $crescendo_ts_fine && gmdate( 'Y-m-d', $crescendo_ts_fine ) !== gmdate( 'Y-m-d', $crescendo_ts ) ) {
							$crescendo_data_badge = gmdate( 'Y-m', $crescendo_ts ) === gmdate( 'Y-m', $crescendo_ts_fine )
								? date_i18n( 'd', $crescendo_ts ) . '–' . date_i18n( 'd M Y', $crescendo_ts_fine )
								: date_i18n( 'd M', $crescendo_ts ) . ' – ' . date_i18n( 'd M Y', $crescendo_ts_fine );
						} else {
							$crescendo_data_badge = date_i18n( 'd M Y', $crescendo_ts );
						}
					}
					?>
					<article class="crescendo-card<?php echo get_post_meta( $crescendo_post->ID, '_crescendo_in_evidenza', true ) ? ' is-featured' : ''; ?>" data-crescendo-aree="<?php echo esc_attr( implode( ' ', array_unique( $crescendo_aree_slug ) ) ); ?>">
						<a class="crescendo-card__link" href="<?php echo esc_url( (string) $crescendo_link ); ?>">
							<figure class="crescendo-card__media"<?php echo ( $crescendo_thumb_id && '' !== $crescendo_logo_fallback_url ) ? ' style="background-image:url(' . esc_url( $crescendo_logo_fallback_url ) . ');"' : ''; ?>>
								<?php if ( $crescendo_thumb_id ) : ?>
									<?php
									echo wp_get_attachment_image(
										$crescendo_thumb_id,
										'large',
										false,
										array(
											'loading' => $crescendo_card_loading,
											'class'   => 'crescendo-card__img',
										)
									);
									?>
								<?php else : ?>
									<span class="crescendo-card__placeholder">
										<?php if ( $crescendo_logo_fallback > 0 ) : ?>
											<?php
											echo wp_get_attachment_image(
												$crescendo_logo_fallback,
												'medium',
												false,
												array(
													'class'   => 'crescendo-card__logo',
													'loading' => $crescendo_card_loading,
													'alt'     => '',
												)
											);
											?>
										<?php endif; ?>
									</span>
								<?php endif; ?>

								<div class="crescendo-card__badges">
									<?php if ( $crescendo_ts ) : ?>
										<time class="crescendo-card__date" datetime="<?php echo esc_attr( gmdate( 'Y-m-d', $crescendo_ts ) ); ?>">
											<svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 2v2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm12 8v9H5v-9h14z"/></svg>
											<span><?php echo esc_html( $crescendo_data_badge ); ?></span>
										</time>
									<?php elseif ( '' !== $crescendo_anno ) : ?>
										<time class="crescendo-card__date" datetime="<?php echo esc_attr( $crescendo_anno ); ?>">
											<svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 2v2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7zm12 8v9H5v-9h14z"/></svg>
											<span><?php echo esc_html( $crescendo_anno ); ?></span>
										</time>
									<?php endif; ?>

									<?php if ( $crescendo_concluso || 'conclusi' === $crescendo_stato ) : ?>
										<span class="crescendo-card__price is-concluso"><?php esc_html_e( 'Concluso', 'crescendo' ); ?></span>
									<?php elseif ( 'pagamento' === $crescendo_ingresso && '' !== $crescendo_prezzo ) : ?>
										<span class="crescendo-card__price is-paid"><?php echo esc_html( crescendo_prezzo_formattato( $crescendo_prezzo ) ); ?></span>
									<?php else : ?>
										<span class="crescendo-card__price is-free"><?php esc_html_e( 'Gratuito', 'crescendo' ); ?></span>
									<?php endif; ?>
								</div>

							</figure>

							<div class="crescendo-card__body">
								<span class="crescendo-card__category">
									<?php echo esc_html( '' !== $crescendo_area_name ? $crescendo_area_name : __( 'Evento', 'crescendo' ) ); ?>
								</span>

								<h3 class="crescendo-card__title"><?php echo esc_html( $crescendo_card_title ); ?></h3>

								<?php if ( '' !== trim( $crescendo_excerpt ) ) : ?>
									<p class="crescendo-card__text"><?php echo crescendo_descrizione_card_html( $crescendo_excerpt ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
								<?php endif; ?>

								<div class="crescendo-card__footer">
									<?php if ( '' !== $crescendo_luogo ) : ?>
										<span class="crescendo-card__place">
											<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
											<span><?php echo esc_html( $crescendo_luogo ); ?></span>
										</span>
									<?php endif; ?>

									<span class="crescendo-card__cta" aria-hidden="true">&#8594;</span>
								</div>
							</div>
						</a>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	<?php else : ?>
		<p class="crescendo-indice__empty">
			<?php
			echo esc_html(
				'prossimi' === $crescendo_stato
					? __( 'Nessun evento in programma. Torna a trovarci, oppure sostieni l\'associazione.', 'crescendo' )
					: __( 'Nessun evento passato da mostrare.', 'crescendo' )
			);
			?>
		</p>
	<?php endif; ?>

	<?php if ( is_front_page() ) : ?>
		<p class="crescendo-indice__all">
			<a href="<?php echo esc_url( home_url( '/eventi/' ) ); ?>"><?php esc_html_e( 'Vedi tutti gli eventi', 'crescendo' ); ?> <span aria-hidden="true">&#8594;</span></a>
		</p>
	<?php endif; ?>
</section>
