<?php
/**
 * Render del blocco Team.
 *
 * Mostra le schede dei membri (CPT membro): foto o iniziali, nome, ruolo e
 * social. La selezione può essere automatica (primi N) o solo preferiti.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo    = (string) ( $attributes['titolo'] ?? '' );
$crescendo_desc      = (string) ( $attributes['descrizione'] ?? '' );
$crescendo_numero    = max( 0, (int) ( $attributes['numero'] ?? 4 ) );
$crescendo_selezione = in_array( (string) ( $attributes['selezione'] ?? 'automatica' ), array( 'automatica', 'preferiti' ), true )
	? (string) $attributes['selezione']
	: 'automatica';
$crescendo_sfondo    = (string) ( $attributes['sfondo'] ?? '' );
$crescendo_social    = ! empty( $attributes['social'] );

// La pagina Team elenca sempre tutti, qualunque sia il numero nel blocco.
$crescendo_tutto  = is_page( 'team' ) || 0 === $crescendo_numero;
$crescendo_limite = $crescendo_tutto ? -1 : $crescendo_numero;

// Solo nella pagina Team la scheda si apre su bio e social: in home resta
// essenziale (avatar, nome e ruolo).
$crescendo_dettagli = is_page( 'team' );

$crescendo_title_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);line-height:1.1;',
	esc_attr( (string) ( $attributes['titoloColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['titoloSize'] ?? 'x-large' ) )
);

$crescendo_text_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['testoColor'] ?? 'ink-black' ) ),
	esc_attr( (string) ( $attributes['testoSize'] ?? 'medium' ) )
);

$crescendo_args = array(
	'post_type'              => 'membro',
	'post_status'            => 'publish',
	'posts_per_page'         => $crescendo_limite,
	'orderby'                => 'crescendo_team',
	'order'                  => 'ASC',
	'suppress_filters'       => false,
	'ignore_sticky_posts'    => true,
	'no_found_rows'          => true,
	'update_post_term_cache' => false,
);

if ( 'preferiti' === $crescendo_selezione ) {
	$crescendo_args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		array(
			'key'     => '_crescendo_membro_in_home',
			'value'   => '1',
			'compare' => '=',
		),
	);
}

$crescendo_membri = get_posts( $crescendo_args );
$crescendo_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;

if ( ! $crescendo_membri && ! $crescendo_editor ) {
	return;
}

// Quattro membri o meno stanno in una riga sola: niente card orfana sotto.
$crescendo_conteggio = count( $crescendo_membri );
$crescendo_colonne   = $crescendo_conteggio > 0 && $crescendo_conteggio <= 4 ? $crescendo_conteggio : 3;
$crescendo_stile     = '--crescendo-team-colonne:' . $crescendo_colonne . ';';

if ( '' !== $crescendo_sfondo ) {
	$crescendo_stile .= 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_sfondo ) . ');';
}

$crescendo_empty_message = 'preferiti' === $crescendo_selezione
	? __( 'Nessun membro in evidenza. Metti la spunta "In evidenza in home" nella scheda del membro.', 'crescendo' )
	: __( 'Aggiungi i membri da Crescendo → Team.', 'crescendo' );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-team crescendo-team-section' ), 'style' => $crescendo_stile ) ); ?>>
	<div class="crescendo-team-section__inner">
		<?php if ( '' !== $crescendo_titolo || '' !== $crescendo_desc ) : ?>
			<header class="crescendo-team-section__head<?php echo '' === $crescendo_desc ? ' is-no-desc' : ''; ?>">
				<?php if ( '' !== $crescendo_titolo ) : ?>
					<h2 class="crescendo-team-section__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>"><?php echo wp_kses_post( $crescendo_titolo ); ?></h2>
				<?php endif; ?>

				<?php if ( '' !== $crescendo_desc ) : ?>
					<p class="crescendo-team-section__desc" style="<?php echo esc_attr( $crescendo_text_style ); ?>"><?php echo wp_kses_post( $crescendo_desc ); ?></p>
				<?php endif; ?>
			</header>
		<?php endif; ?>

		<?php if ( $crescendo_membri ) : ?>
			<div class="crescendo-team-section__grid" style="color:var(--wp--preset--color--<?php echo esc_attr( (string) ( $attributes['testoColor'] ?? 'ink-black' ) ); ?>)">
				<?php
				foreach ( $crescendo_membri as $crescendo_membro ) :
					$crescendo_nome    = trim( (string) get_post_meta( $crescendo_membro->ID, '_crescendo_membro_nome', true ) );
					$crescendo_cognome = trim( (string) get_post_meta( $crescendo_membro->ID, '_crescendo_membro_cognome', true ) );
					$crescendo_ruolo   = trim( (string) get_post_meta( $crescendo_membro->ID, '_crescendo_membro_ruolo', true ) );
					$crescendo_bio     = trim( (string) get_post_meta( $crescendo_membro->ID, '_crescendo_membro_bio', true ) );
					$crescendo_foto    = (int) get_post_meta( $crescendo_membro->ID, '_crescendo_membro_foto', true );
					$crescendo_foto    = $crescendo_foto > 0 ? $crescendo_foto : (int) get_post_thumbnail_id( $crescendo_membro );

					$crescendo_full_name = trim( $crescendo_nome . ' ' . $crescendo_cognome );
					if ( '' === $crescendo_full_name ) {
						$crescendo_full_name = trim( get_the_title( $crescendo_membro ) );
					}
					if ( '' === $crescendo_full_name ) {
						$crescendo_full_name = __( 'Membro', 'crescendo' );
					}

					$crescendo_iniziali = crescendo_team_initials( $crescendo_nome, $crescendo_cognome, $crescendo_full_name );

					$crescendo_photo = '';
					if ( $crescendo_foto > 0 ) {
						$crescendo_photo = wp_get_attachment_image(
							$crescendo_foto,
							'large',
							false,
							array(
								'class'    => 'crescendo-team-card__photo',
								'alt'      => '',
								'loading'  => 'lazy',
								'decoding' => 'async',
							)
						);
					}

					$crescendo_socials = array();
					if ( $crescendo_dettagli && $crescendo_social ) {
						foreach ( crescendo_team_social_networks() as $crescendo_slug => $crescendo_label ) {
							$crescendo_url = esc_url( (string) get_post_meta( $crescendo_membro->ID, '_crescendo_membro_' . $crescendo_slug, true ) );
							if ( '' !== $crescendo_url ) {
								$crescendo_socials[ $crescendo_slug ] = array(
									'label' => $crescendo_label,
									'url'   => $crescendo_url,
								);
							}
						}
					}
					?>
					<article class="crescendo-team-card">
						<div class="crescendo-team-card__header">
							<figure class="crescendo-team-card__media" aria-hidden="true">
								<?php if ( '' !== $crescendo_photo ) : ?>
									<?php echo $crescendo_photo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php else : ?>
									<span class="crescendo-team-card__initials"><?php echo esc_html( $crescendo_iniziali ); ?></span>
								<?php endif; ?>
							</figure>

							<div class="crescendo-team-card__info">
								<h3 class="crescendo-team-card__name"><?php echo esc_html( $crescendo_full_name ); ?></h3>
								<p class="crescendo-team-card__role"><?php echo esc_html( '' !== $crescendo_ruolo ? $crescendo_ruolo : crescendo_team_ruolo_predefinito() ); ?></p>
							</div>
						</div>

						<?php if ( $crescendo_dettagli && ( '' !== $crescendo_bio || $crescendo_socials ) ) : ?>
							<details class="crescendo-team-card__details">
								<summary>
									<span class="crescendo-team-card__label-apri"><?php esc_html_e( 'Mostra più dettagli', 'crescendo' ); ?></span>
									<span class="crescendo-team-card__label-chiudi"><?php esc_html_e( 'Nascondi dettagli', 'crescendo' ); ?></span>
									<span class="crescendo-team-card__arrow" aria-hidden="true">
										<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6" /></svg>
									</span>
								</summary>
								<div class="crescendo-team-card__extra">
									<?php if ( '' !== $crescendo_bio ) : ?>
										<p class="crescendo-team-card__bio"><?php echo esc_html( $crescendo_bio ); ?></p>
									<?php endif; ?>

									<?php if ( $crescendo_socials ) : ?>
										<ul class="crescendo-team-card__social" aria-label="<?php echo esc_attr( sprintf( /* translators: nome del membro */ __( 'Social di %s', 'crescendo' ), $crescendo_full_name ) ); ?>">
											<?php foreach ( $crescendo_socials as $crescendo_slug => $crescendo_social_data ) : ?>
												<li>
													<a
														href="<?php echo esc_url( $crescendo_social_data['url'] ); ?>"
														target="_blank"
														rel="noopener noreferrer"
														aria-label="<?php echo esc_attr( sprintf( /* translators: 1: rete social, 2: nome del membro */ __( '%1$s di %2$s (si apre in una nuova finestra)', 'crescendo' ), $crescendo_social_data['label'], $crescendo_full_name ) ); ?>"
													>
														<?php echo crescendo_team_social_icon( $crescendo_slug ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
													</a>
												</li>
											<?php endforeach; ?>
										</ul>
									<?php endif; ?>
								</div>
							</details>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>
		<?php elseif ( $crescendo_editor ) : ?>
			<p class="crescendo-team-section__empty"><?php echo esc_html( $crescendo_empty_message ); ?></p>
		<?php endif; ?>

		<?php if ( is_front_page() ) : ?>
			<p class="crescendo-team-section__all">
				<a href="<?php echo esc_url( home_url( '/team/' ) ); ?>"><?php esc_html_e( 'Conosci tutto il team', 'crescendo' ); ?> <span aria-hidden="true">&#8594;</span></a>
			</p>
		<?php endif; ?>
	</div>
</section>
