<?php
/**
 * Render del blocco OnBoard.
 *
 * Sezione podcast volutamente tipografica: testata come le altre sezioni
 * (titolo + descrizione) e una sola puntata in evidenza. Nessuna immagine.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_title     = (string) ( $attributes['title'] ?? '' );
$crescendo_desc      = (string) ( $attributes['description'] ?? '' );
$crescendo_ep_number = trim( (string) ( $attributes['episodeNumber'] ?? '' ) );
$crescendo_ep_title  = (string) ( $attributes['episodeTitle'] ?? '' );
$crescendo_ep_url    = (string) ( $attributes['episodeUrl'] ?? '' );
$crescendo_ep_meta   = (string) ( $attributes['episodeMeta'] ?? '' );
$crescendo_ep_desc   = (string) ( $attributes['episodeDesc'] ?? '' );
$crescendo_ep_cover  = (string) ( $attributes['episodeCover'] ?? '' );
$crescendo_bg        = (string) ( $attributes['background'] ?? 'podcast-black' );
$crescendo_text_col  = (string) ( $attributes['textColor'] ?? 'podcast-orange' );
$crescendo_body_col  = (string) ( $attributes['bodyColor'] ?? 'off-white' );
$crescendo_auto      = ! isset( $attributes['autoEpisode'] ) || ! empty( $attributes['autoEpisode'] );
$crescendo_spotify_cta = trim( (string) ( $attributes['spotifyCta'] ?? __( 'Ascolta su Spotify', 'crescendo' ) ) );
$crescendo_youtube_cta = trim( (string) ( $attributes['youtubeCta'] ?? __( 'Guarda su YouTube', 'crescendo' ) ) );

// La puntata in evidenza arriva da YouTube: si aggiorna da sola a ogni nuova uscita.
if ( $crescendo_auto && function_exists( 'crescendo_youtube_episodes' ) ) {
	$crescendo_ultima = crescendo_youtube_episodes( 1 );

	if ( $crescendo_ultima ) {
		$crescendo_puntata = $crescendo_ultima[0];

		if ( '' === $crescendo_ep_number ) {
			$crescendo_ep_number = (string) ( $crescendo_puntata['numero'] ?? '' );
		}

		if ( '' === $crescendo_ep_title ) {
			$crescendo_ep_title = function_exists( 'crescendo_youtube_clean_title' )
				? crescendo_youtube_clean_title( (string) ( $crescendo_puntata['titolo'] ?? '' ) )
				: (string) ( $crescendo_puntata['titolo'] ?? '' );
		}

		if ( '' === $crescendo_ep_url ) {
			$crescendo_ep_url = (string) ( $crescendo_puntata['url'] ?? '' );
		}

		if ( '' === $crescendo_ep_desc ) {
			$crescendo_ep_desc = (string) ( $crescendo_puntata['descrizione'] ?? '' );
		}

		if ( '' === $crescendo_ep_cover ) {
			$crescendo_ep_cover = (string) ( $crescendo_puntata['copertina'] ?? '' );
		}

		if ( '' === $crescendo_ep_meta ) {
			$crescendo_data_youtube = (int) ( $crescendo_puntata['data'] ?? 0 );
			$crescendo_durata       = function_exists( 'crescendo_youtube_duration' )
				? crescendo_youtube_duration( (int) ( $crescendo_puntata['durata'] ?? 0 ) )
				: '';

			$crescendo_ep_meta = $crescendo_data_youtube > 0 ? date_i18n( 'j F Y', $crescendo_data_youtube ) : '';

			if ( '' !== $crescendo_durata ) {
				$crescendo_ep_meta .= ( '' !== $crescendo_ep_meta ? ' · ' : '' ) . $crescendo_durata;
			}
		}
	}
}

// Compatibilità con la versione precedente, che usava una riga per capoverso.
if ( '' === $crescendo_desc ) {
	$crescendo_lines = array_filter(
		array_map( 'trim', array_map( 'strval', (array) ( $attributes['lines'] ?? array() ) ) ),
		static fn( string $line ): bool => '' !== $line
	);
	$crescendo_desc = implode( ' ', $crescendo_lines );
}

// I pulsanti del podcast: il blocco può sovrascriverli, altrimenti valgono i link
// inseriti una volta sola in Crescendo → Dati associazione.
$crescendo_site = function_exists( 'crescendo_site' ) ? crescendo_site() : array();

$crescendo_spotify = (string) ( $attributes['spotifyUrl'] ?? '' );
if ( '' === $crescendo_spotify ) {
	$crescendo_spotify = (string) ( $crescendo_site['spotify'] ?? '' );
}

$crescendo_youtube = (string) ( $attributes['youtubeUrl'] ?? '' );
if ( '' === $crescendo_youtube ) {
	$crescendo_youtube = (string) ( $crescendo_site['youtube'] ?? '' );
}

$crescendo_title_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);line-height:1.1;',
	esc_attr( (string) ( $attributes['titleColor'] ?? 'podcast-orange' ) ),
	esc_attr( (string) ( $attributes['titleSize'] ?? 'x-large' ) )
);

$crescendo_text_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['textColor'] ?? 'podcast-orange' ) ),
	esc_attr( (string) ( $attributes['textSize'] ?? 'medium' ) )
);

$crescendo_body_style = sprintf(
	'color:var(--wp--preset--color--%1$s);font-size:var(--wp--preset--font-size--%2$s);',
	esc_attr( (string) ( $attributes['bodyColor'] ?? 'off-white' ) ),
	esc_attr( (string) ( $attributes['textSize'] ?? 'medium' ) )
);

// "Ep. 14" è già un'etichetta: mostriamo solo il numero nel dato grande.
$crescendo_ep_number = preg_replace( '/^\s*(?:ep\.?|episodio)\s*/iu', '', $crescendo_ep_number ) ?? $crescendo_ep_number;

$crescendo_has_episode = '' !== $crescendo_ep_title || '' !== $crescendo_spotify || '' !== $crescendo_youtube;
$crescendo_has_meta    = '' !== $crescendo_ep_number || '' !== $crescendo_ep_meta;
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-onboard crescendo-onboard' ), 'style' => 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_bg ) . ');color:var(--wp--preset--color--' . esc_attr( $crescendo_text_col ) . ');' ) ); ?>>
	<div class="crescendo-onboard__inner">
		<?php if ( '' !== $crescendo_title || '' !== $crescendo_desc ) : ?>
			<header class="crescendo-onboard__head">
				<?php if ( '' !== $crescendo_title ) : ?>
					<h2 class="crescendo-onboard__title" style="<?php echo esc_attr( $crescendo_title_style ); ?>"><?php echo wp_kses_post( $crescendo_title ); ?></h2>
				<?php endif; ?>

				<?php if ( '' !== $crescendo_desc ) : ?>
					<p class="crescendo-onboard__desc" style="<?php echo esc_attr( $crescendo_body_style ); ?>"><?php echo wp_kses_post( $crescendo_desc ); ?></p>
				<?php endif; ?>
			</header>
		<?php endif; ?>

		<?php if ( $crescendo_has_episode ) : ?>
			<article class="crescendo-onboard__card crescendo-podcast__episode">
				<?php if ( '' !== $crescendo_ep_cover ) : ?>
					<a class="crescendo-podcast__cover crescendo-onboard__cover" href="<?php echo esc_url( '' !== $crescendo_ep_url ? $crescendo_ep_url : $crescendo_youtube ); ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
						<img class="crescendo-podcast__img" src="<?php echo esc_url( $crescendo_ep_cover ); ?>" width="640" height="360" alt="" loading="eager" decoding="async">
					</a>
				<?php endif; ?>

				<div class="crescendo-podcast__body">
					<?php if ( $crescendo_has_meta ) : ?>
						<p class="crescendo-podcast__meta">
							<?php if ( '' !== $crescendo_ep_number ) : ?>
								<span class="crescendo-podcast__number"><?php echo esc_html( $crescendo_ep_number ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $crescendo_ep_meta ) : ?>
								<span class="crescendo-podcast__meta-text"><?php echo esc_html( $crescendo_ep_meta ); ?></span>
							<?php endif; ?>
						</p>
					<?php endif; ?>

					<?php if ( '' !== $crescendo_ep_title ) : ?>
						<h3 class="crescendo-podcast__name">
							<?php if ( '' !== $crescendo_ep_url ) : ?>
								<a href="<?php echo esc_url( $crescendo_ep_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $crescendo_ep_title ); ?></a>
							<?php else : ?>
								<?php echo esc_html( $crescendo_ep_title ); ?>
							<?php endif; ?>
						</h3>
					<?php endif; ?>

					<?php if ( '' !== $crescendo_ep_desc ) : ?>
						<p class="crescendo-podcast__text"><?php echo esc_html( $crescendo_ep_desc ); ?></p>
					<?php endif; ?>

					<?php if ( '' !== $crescendo_spotify || '' !== $crescendo_youtube || '' !== $crescendo_ep_url ) : ?>
						<div class="crescendo-onboard__actions">
							<?php if ( '' !== $crescendo_youtube || '' !== $crescendo_ep_url ) : ?>
								<a class="crescendo-podcast__link" href="<?php echo esc_url( '' !== $crescendo_ep_url ? $crescendo_ep_url : $crescendo_youtube ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html( '' !== $crescendo_youtube_cta ? $crescendo_youtube_cta : __( 'Guarda su YouTube', 'crescendo' ) ); ?>
									<span aria-hidden="true">&#8599;</span>
								</a>
							<?php endif; ?>
							<?php if ( '' !== $crescendo_spotify ) : ?>
								<a class="crescendo-podcast__link" href="<?php echo esc_url( $crescendo_spotify ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html( '' !== $crescendo_spotify_cta ? $crescendo_spotify_cta : __( 'Ascolta su Spotify', 'crescendo' ) ); ?>
									<span aria-hidden="true">&#8599;</span>
								</a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			</article>
		<?php endif; ?>
	</div>
</section>
