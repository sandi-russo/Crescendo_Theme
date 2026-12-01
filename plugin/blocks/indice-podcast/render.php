<?php
/**
 * Elenco delle puntate del podcast, lette da YouTube.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo      = trim( (string) ( $attributes['titolo'] ?? __( 'On Board — Gli episodi', 'crescendo' ) ) );
$crescendo_per         = max( 1, min( 50, (int) ( $attributes['perPage'] ?? 24 ) ) );
$crescendo_youtube_cta = trim( (string) ( $attributes['youtubeCta'] ?? __( 'Guarda su YouTube', 'crescendo' ) ) );
$crescendo_spotify_txt = trim( (string) ( $attributes['spotifyTesto'] ?? __( 'On Board è anche su Spotify.', 'crescendo' ) ) );
$crescendo_spotify_cta = trim( (string) ( $attributes['spotifyCta'] ?? __( 'Ascolta su Spotify', 'crescendo' ) ) );
$crescendo_intro       = trim( (string) ( $attributes['introTesto'] ?? __( 'On Board è il podcast di Crescendo: interviste lunghe e registrate dal vivo con chi sta cambiando la Sicilia. Ogni puntata entra in un mestiere, in un’idea o in un progetto nato qui, tra chi resta, chi parte e chi sceglie di tornare. Davanti al microfono si siedono ospiti che raccontano il loro lavoro senza filtri; dietro ci sono i volontari dell’associazione, che curano le domande e il dietro le quinte.', 'crescendo' ) ) );
$crescendo_card_label  = trim( (string) ( $attributes['cardEyebrow'] ?? __( 'On Board in numeri', 'crescendo' ) ) );
$crescendo_stat_uno    = trim( (string) ( $attributes['statUnoTesto'] ?? __( 'Puntate pubblicate', 'crescendo' ) ) );
$crescendo_stat_due_n  = trim( (string) ( $attributes['statDueNumero'] ?? __( 'Ogni mese', 'crescendo' ) ) );
$crescendo_stat_due_t  = trim( (string) ( $attributes['statDueTesto'] ?? __( 'Nuovi episodi', 'crescendo' ) ) );
$crescendo_featured_l  = trim( (string) ( $attributes['featuredLabel'] ?? __( 'Episodio in primo piano', 'crescendo' ) ) );
$crescendo_card_yt     = trim( (string) ( $attributes['cardYoutubeCta'] ?? __( 'Canale YouTube', 'crescendo' ) ) );
$crescendo_card_sp     = trim( (string) ( $attributes['cardSpotifyCta'] ?? __( 'Seguici su Spotify', 'crescendo' ) ) );
$crescendo_site        = function_exists( 'crescendo_site' ) ? crescendo_site() : array();
$crescendo_canale      = function_exists( 'crescendo_youtube_url' ) ? crescendo_youtube_url() : '';

$crescendo_spotify = trim( (string) ( $crescendo_site['spotify'] ?? '' ) );
$crescendo_youtube = '' !== $crescendo_canale ? $crescendo_canale : trim( (string) ( $crescendo_site['youtube'] ?? '' ) );

$crescendo_puntate = function_exists( 'crescendo_youtube_episodes' ) ? crescendo_youtube_episodes( $crescendo_per ) : array();
$crescendo_totale  = count( $crescendo_puntate );
$crescendo_heading = '' !== $crescendo_titolo ? 'h3' : 'h2';

$crescendo_primo  = $crescendo_totale > 0 ? $crescendo_puntate[0] : array();
$crescendo_resto  = $crescendo_totale > 1 ? array_slice( $crescendo_puntate, 1 ) : array();
$crescendo_griglia = array_slice( $crescendo_resto, 0, 6 );
$crescendo_extra   = array_slice( $crescendo_resto, 6 );

$crescendo_card = static function ( array $crescendo_puntata ) use ( $crescendo_heading, $crescendo_youtube_cta ): void {
	$crescendo_numero    = (string) $crescendo_puntata['numero'];
	$crescendo_numero    = '' !== $crescendo_numero ? str_pad( $crescendo_numero, 2, '0', STR_PAD_LEFT ) : '';
	$crescendo_titolo_ep = function_exists( 'crescendo_youtube_clean_title' ) ? crescendo_youtube_clean_title( (string) $crescendo_puntata['titolo'] ) : (string) $crescendo_puntata['titolo'];
	$crescendo_durata    = function_exists( 'crescendo_youtube_duration' ) ? crescendo_youtube_duration( (int) $crescendo_puntata['durata'] ) : '';
	$crescendo_data      = (int) $crescendo_puntata['data'];
	$crescendo_link      = (string) $crescendo_puntata['url'];
	$crescendo_copertina = (string) $crescendo_puntata['copertina'];
	?>
	<li class="crescendo-podcast__episode">
		<a class="crescendo-podcast__cover" href="<?php echo esc_url( $crescendo_link ); ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
			<img class="crescendo-podcast__img" src="<?php echo esc_url( $crescendo_copertina ); ?>" width="320" height="180" alt="" loading="lazy" decoding="async">
		</a>

		<div class="crescendo-podcast__body">
			<p class="crescendo-podcast__meta">
				<span class="crescendo-podcast__number" aria-hidden="true"><?php echo esc_html( '' !== $crescendo_numero ? $crescendo_numero : '—' ); ?></span>
				<span class="crescendo-podcast__meta-text">
					<time datetime="<?php echo esc_attr( gmdate( 'c', $crescendo_data ) ); ?>"><?php echo esc_html( date_i18n( 'j F Y', $crescendo_data ) ); ?></time>
					<?php if ( '' !== $crescendo_durata ) : ?>
						<span>· <?php echo esc_html( $crescendo_durata ); ?></span>
					<?php endif; ?>
				</span>
			</p>

			<<?php echo $crescendo_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="crescendo-podcast__name">
				<a href="<?php echo esc_url( $crescendo_link ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $crescendo_titolo_ep ); ?></a>
			</<?php echo $crescendo_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

			<?php if ( '' !== $crescendo_link ) : ?>
				<a class="crescendo-podcast__link" href="<?php echo esc_url( $crescendo_link ); ?>" target="_blank" rel="noopener">
					<?php echo esc_html( $crescendo_youtube_cta ); ?>
					<span aria-hidden="true">&#8599;</span>
				</a>
			<?php endif; ?>
		</div>
	</li>
	<?php
};
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-indice-podcast crescendo-podcast' ) ) ); ?>>
	<?php if ( '' !== $crescendo_intro || '' !== $crescendo_stat_uno || '' !== $crescendo_stat_due_n || '' !== $crescendo_stat_due_t || '' !== $crescendo_youtube || '' !== $crescendo_spotify ) : ?>
		<div class="crescendo-podcast__intro">
			<?php if ( '' !== $crescendo_intro ) : ?>
				<p class="crescendo-podcast__intro-text"><?php echo esc_html( $crescendo_intro ); ?></p>
			<?php endif; ?>

			<aside class="crescendo-podcast__card">
				<?php if ( '' !== $crescendo_card_label ) : ?>
					<p class="crescendo-podcast__card-eyebrow"><?php echo esc_html( $crescendo_card_label ); ?></p>
				<?php endif; ?>

				<?php if ( ( $crescendo_totale > 0 && '' !== $crescendo_stat_uno ) || '' !== $crescendo_stat_due_n || '' !== $crescendo_stat_due_t ) : ?>
					<div class="crescendo-podcast__stats">
						<?php if ( $crescendo_totale > 0 && '' !== $crescendo_stat_uno ) : ?>
							<div class="crescendo-podcast__stat">
								<span class="crescendo-podcast__stat-value"><?php echo esc_html( number_format_i18n( $crescendo_totale ) ); ?></span>
								<span class="crescendo-podcast__stat-label"><?php echo esc_html( $crescendo_stat_uno ); ?></span>
							</div>
						<?php endif; ?>

						<?php if ( '' !== $crescendo_stat_due_n || '' !== $crescendo_stat_due_t ) : ?>
							<div class="crescendo-podcast__stat">
								<span class="crescendo-podcast__stat-value"><?php echo esc_html( $crescendo_stat_due_n ); ?></span>
								<span class="crescendo-podcast__stat-label"><?php echo esc_html( $crescendo_stat_due_t ); ?></span>
							</div>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<?php if ( '' !== $crescendo_youtube || '' !== $crescendo_spotify ) : ?>
					<div class="crescendo-podcast__card-actions">
						<?php if ( '' !== $crescendo_youtube ) : ?>
							<a class="crescendo-podcast__quick is-youtube" href="<?php echo esc_url( $crescendo_youtube ); ?>" target="_blank" rel="noopener">
								<?php echo esc_html( $crescendo_card_yt ); ?>
								<span aria-hidden="true">&#8599;</span>
							</a>
						<?php endif; ?>

						<?php if ( '' !== $crescendo_spotify ) : ?>
							<a class="crescendo-podcast__quick is-spotify" href="<?php echo esc_url( $crescendo_spotify ); ?>" target="_blank" rel="noopener">
								<?php echo esc_html( $crescendo_card_sp ); ?>
								<span aria-hidden="true">&#8599;</span>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</aside>
		</div>
	<?php endif; ?>

	<div class="crescendo-podcast__box">
		<div class="crescendo-podcast__inner">
			<?php if ( ! $crescendo_puntate ) : ?>
				<?php if ( '' !== $crescendo_titolo ) : ?>
					<div class="crescendo-podcast__head">
						<div class="crescendo-podcast__head-copy">
							<h2 class="crescendo-podcast__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
						</div>
					</div>
				<?php endif; ?>

				<div class="crescendo-podcast__empty">
					<?php if ( '' === $crescendo_youtube ) : ?>
						<p class="crescendo-podcast__empty-title"><?php esc_html_e( 'Le puntate arrivano presto.', 'crescendo' ); ?></p>
					<?php else : ?>
						<p class="crescendo-podcast__empty-title"><?php esc_html_e( 'Le puntate non sono raggiungibili in questo momento.', 'crescendo' ); ?></p>
						<p>
							<a href="<?php echo esc_url( $crescendo_youtube ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Apri il canale YouTube', 'crescendo' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<div class="crescendo-podcast__head">
					<div class="crescendo-podcast__head-copy">
						<?php if ( '' !== $crescendo_titolo ) : ?>
							<h2 class="crescendo-podcast__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
						<?php endif; ?>

						<p class="crescendo-podcast__count">
							<?php
							printf(
								/* translators: numero di puntate */
								esc_html( _n( '%s puntata', '%s puntate', $crescendo_totale, 'crescendo' ) ),
								esc_html( number_format_i18n( $crescendo_totale ) )
							);
							?>
						</p>
					</div>

				</div>

				<?php
				$crescendo_numero_p    = (string) $crescendo_primo['numero'];
				$crescendo_numero_p    = '' !== $crescendo_numero_p ? str_pad( $crescendo_numero_p, 2, '0', STR_PAD_LEFT ) : '';
				$crescendo_titolo_p    = function_exists( 'crescendo_youtube_clean_title' ) ? crescendo_youtube_clean_title( (string) $crescendo_primo['titolo'] ) : (string) $crescendo_primo['titolo'];
				$crescendo_durata_p    = function_exists( 'crescendo_youtube_duration' ) ? crescendo_youtube_duration( (int) $crescendo_primo['durata'] ) : '';
				$crescendo_testo_p     = (string) $crescendo_primo['descrizione'];
				$crescendo_data_p      = (int) $crescendo_primo['data'];
				$crescendo_link_p      = (string) $crescendo_primo['url'];
				$crescendo_copertina_p = (string) $crescendo_primo['copertina'];
				?>
				<article class="crescendo-podcast__featured">
					<a class="crescendo-podcast__cover crescendo-podcast__cover--featured" href="<?php echo esc_url( $crescendo_link_p ); ?>" target="_blank" rel="noopener" tabindex="-1" aria-hidden="true">
						<img class="crescendo-podcast__img" src="<?php echo esc_url( $crescendo_copertina_p ); ?>" width="640" height="360" alt="" loading="eager" decoding="async">
					</a>

					<div class="crescendo-podcast__body crescendo-podcast__body--featured">
						<?php if ( '' !== $crescendo_featured_l ) : ?>
							<p class="crescendo-podcast__featured-label"><?php echo esc_html( $crescendo_featured_l ); ?></p>
						<?php endif; ?>

						<p class="crescendo-podcast__meta">
							<span class="crescendo-podcast__number" aria-hidden="true"><?php echo esc_html( '' !== $crescendo_numero_p ? $crescendo_numero_p : '—' ); ?></span>
							<span class="crescendo-podcast__meta-text">
								<time datetime="<?php echo esc_attr( gmdate( 'c', $crescendo_data_p ) ); ?>"><?php echo esc_html( date_i18n( 'j F Y', $crescendo_data_p ) ); ?></time>
								<?php if ( '' !== $crescendo_durata_p ) : ?>
									<span>· <?php echo esc_html( $crescendo_durata_p ); ?></span>
								<?php endif; ?>
							</span>
						</p>

						<<?php echo $crescendo_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="crescendo-podcast__name">
							<a href="<?php echo esc_url( $crescendo_link_p ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $crescendo_titolo_p ); ?></a>
						</<?php echo $crescendo_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

						<?php if ( '' !== $crescendo_testo_p ) : ?>
							<p class="crescendo-podcast__text crescendo-podcast__text--full"><?php echo esc_html( $crescendo_testo_p ); ?></p>
						<?php endif; ?>

						<div class="crescendo-podcast__featured-actions">
							<?php if ( '' !== $crescendo_link_p ) : ?>
								<a class="crescendo-podcast__link" href="<?php echo esc_url( $crescendo_link_p ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html( $crescendo_youtube_cta ); ?>
									<span aria-hidden="true">&#8599;</span>
								</a>
							<?php endif; ?>

							<?php if ( '' !== $crescendo_spotify ) : ?>
								<a class="crescendo-podcast__spotify" href="<?php echo esc_url( $crescendo_spotify ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html( $crescendo_spotify_cta ); ?>
									<span aria-hidden="true">&#8599;</span>
								</a>
							<?php endif; ?>
						</div>
					</div>
				</article>

				<?php if ( $crescendo_griglia ) : ?>
					<ol class="crescendo-podcast__track">
						<?php foreach ( $crescendo_griglia as $crescendo_puntata ) : ?>
							<?php $crescendo_card( $crescendo_puntata ); ?>
						<?php endforeach; ?>
					</ol>
				<?php endif; ?>

				<?php if ( $crescendo_extra ) : ?>
					<details class="crescendo-podcast__more">
						<summary class="crescendo-podcast__toggle">
							<span class="crescendo-podcast__toggle-piu">
								<?php
								printf(
									/* translators: numero di puntate */
									esc_html__( 'Mostra tutte le %s puntate', 'crescendo' ),
									esc_html( number_format_i18n( $crescendo_totale ) )
								);
								?>
								<span aria-hidden="true">&#8595;</span>
							</span>
							<span class="crescendo-podcast__toggle-meno">
								<?php esc_html_e( 'Mostra meno', 'crescendo' ); ?>
								<span aria-hidden="true">&#8593;</span>
							</span>
						</summary>

						<ol class="crescendo-podcast__track crescendo-podcast__track--extra">
							<?php foreach ( $crescendo_extra as $crescendo_puntata ) : ?>
								<?php $crescendo_card( $crescendo_puntata ); ?>
							<?php endforeach; ?>
						</ol>
					</details>
				<?php endif; ?>

				<?php if ( '' !== $crescendo_spotify ) : ?>
					<footer class="crescendo-podcast__foot">
						<p class="crescendo-podcast__foot-text"><?php echo esc_html( '' !== $crescendo_spotify_txt ? $crescendo_spotify_txt : __( 'On Board è anche su Spotify.', 'crescendo' ) ); ?></p>
						<a class="crescendo-podcast__spotify" href="<?php echo esc_url( $crescendo_spotify ); ?>" target="_blank" rel="noopener">
							<?php echo esc_html( '' !== $crescendo_spotify_cta ? $crescendo_spotify_cta : __( 'Ascolta su Spotify', 'crescendo' ) ); ?>
							<span aria-hidden="true">&#8599;</span>
						</a>
					</footer>
				<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</section>
