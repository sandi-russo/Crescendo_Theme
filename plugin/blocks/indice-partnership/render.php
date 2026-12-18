<?php
/**
 * Render del blocco Indice partnership.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = (string) ( $attributes['titolo'] ?? '' );
$crescendo_desc   = (string) ( $attributes['descrizione'] ?? '' );
$crescendo_per    = max( 1, min( 24, (int) ( $attributes['perPage'] ?? 9 ) ) );
$crescendo_cards  = max( 1, min( 4, (int) ( $attributes['cards'] ?? 3 ) ) );
$crescendo_formato = 'carosello' === ( $attributes['formato'] ?? '' ) ? 'carosello' : 'griglia';

$crescendo_posts = function_exists( 'crescendo_partnership_elenco' )
	? crescendo_partnership_elenco( $crescendo_per )
	: get_posts(
		array(
			'post_type'      => 'partnership',
			'post_status'    => 'publish',
			'posts_per_page' => $crescendo_per,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/carosello.js';

if ( 'carosello' === $crescendo_formato && file_exists( $crescendo_script ) ) {
	wp_enqueue_script(
		'crescendo-carosello',
		CRESCENDO_PLUGIN_URL . 'assets/carosello.js',
		array(),
		(string) filemtime( $crescendo_script ),
		true
	);
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-indice-partnership crescendo-indice is-' . $crescendo_formato . ' is-cards-' . $crescendo_cards ) ) ); ?>>
	<?php if ( '' !== $crescendo_titolo ) : ?>
		<h2 class="crescendo-indice__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
	<?php endif; ?>

	<?php if ( '' !== $crescendo_desc ) : ?>
		<p class="crescendo-indice__desc"><?php echo esc_html( $crescendo_desc ); ?></p>
	<?php endif; ?>

	<?php if ( $crescendo_posts ) : ?>
		<div class="crescendo-indice__carosello"<?php echo 'carosello' === $crescendo_formato ? ' data-crescendo-carosello' : ''; ?>>
			<?php if ( 'carosello' === $crescendo_formato ) : ?>
				<div class="crescendo-indice__nav">
					<button type="button" class="crescendo-indice__arrow" data-dir="-1" aria-label="<?php esc_attr_e( 'Partnership precedenti', 'crescendo' ); ?>">&#8592;</button>
					<button type="button" class="crescendo-indice__arrow" data-dir="1" aria-label="<?php esc_attr_e( 'Partnership successive', 'crescendo' ); ?>">&#8594;</button>
				</div>
			<?php endif; ?>

			<div class="crescendo-indice__track"<?php echo 'carosello' === $crescendo_formato ? ' tabindex="0" role="region" aria-label="' . esc_attr__( 'Elenco partnership', 'crescendo' ) . '"' : ''; ?>>
				<?php
				foreach ( $crescendo_posts as $crescendo_post ) :
					$crescendo_thumb  = (int) get_post_thumbnail_id( $crescendo_post );
					$crescendo_logo   = function_exists( 'crescendo_partnership_logo_id' ) ? crescendo_partnership_logo_id( (int) $crescendo_post->ID ) : 0;
					$crescendo_immagine = $crescendo_thumb > 0 ? $crescendo_thumb : $crescendo_logo;
					$crescendo_classe   = $crescendo_thumb > 0 ? 'crescendo-card__img' : 'crescendo-card__img is-logo';
					$crescendo_excerpt  = (string) get_the_excerpt( $crescendo_post );
					?>
					<article class="crescendo-card">
						<a class="crescendo-card__link" href="<?php echo esc_url( (string) get_permalink( $crescendo_post ) ); ?>">
							<figure class="crescendo-card__media">
								<?php if ( $crescendo_immagine > 0 ) : ?>
									<?php
									echo wp_get_attachment_image(
										$crescendo_immagine,
										'large',
										false,
										array(
											'class'   => $crescendo_classe,
											'loading' => 'lazy',
										)
									);
									?>
								<?php endif; ?>
							</figure>

							<div class="crescendo-card__body">
								<?php
								$crescendo_data      = function_exists( 'crescendo_partnership_data' ) ? crescendo_partnership_data( (int) $crescendo_post->ID ) : '';
								$crescendo_occhiello = function_exists( 'crescendo_partnership_occhiello' ) ? crescendo_partnership_occhiello( (int) $crescendo_post->ID ) : '';
								$crescendo_conclusa  = function_exists( 'crescendo_partnership_conclusa' ) && crescendo_partnership_conclusa( (int) $crescendo_post->ID );
								?>
								<span class="crescendo-card__category">
									<?php esc_html_e( 'Partnership', 'crescendo' ); ?>
									<?php if ( '' !== $crescendo_data ) : ?>
										<span class="crescendo-card__date"> · <?php echo esc_html( date_i18n( 'd/m/Y', (int) strtotime( $crescendo_data ) ) ); ?></span>
									<?php endif; ?>
								</span>

								<h3 class="crescendo-card__title"><?php echo esc_html( get_the_title( $crescendo_post ) ); ?></h3>

								<?php if ( '' !== $crescendo_occhiello ) : ?>
									<p class="crescendo-card__occhiello"><?php echo esc_html( $crescendo_occhiello ); ?></p>
								<?php endif; ?>

								<?php if ( $crescendo_conclusa ) : ?>
									<p class="crescendo-card__stato"><?php esc_html_e( 'Conclusa', 'crescendo' ); ?></p>
								<?php endif; ?>

								<?php if ( '' !== trim( $crescendo_excerpt ) ) : ?>
									<p class="crescendo-card__text"><?php echo esc_html( wp_trim_words( $crescendo_excerpt, 18 ) ); ?></p>
								<?php endif; ?>

								<div class="crescendo-card__footer">
									<span class="crescendo-card__cta" aria-hidden="true">&#8594;</span>
								</div>
							</div>
						</a>
					</article>
				<?php endforeach; ?>
			</div>
		</div>
	<?php else : ?>
		<p class="crescendo-indice__empty"><?php esc_html_e( 'Nessuna partnership pubblicata.', 'crescendo' ); ?></p>
	<?php endif; ?>
</section>
