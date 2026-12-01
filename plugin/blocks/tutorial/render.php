<?php
/**
 * Render della griglia video tutorial.
 *
 * Due modalità:
 * - manuale: i video sono scelti nel blocco (attributo `videos`);
 * - automatica: i video arrivano dalla scheda evento (`autoEvento`), così la
 *   sezione può stare nel template a tutta larghezza, sopra “Altre edizioni”.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_titolo = trim( (string) ( $attributes['titolo'] ?? '' ) );
$crescendo_desc   = trim( (string) ( $attributes['descrizione'] ?? '' ) );
$crescendo_ratio  = (string) ( $attributes['ratio'] ?? '4/5' );
$crescendo_ratio  = in_array( $crescendo_ratio, array( '4/5', '9/16', '1/1' ), true ) ? $crescendo_ratio : '4/5';
$crescendo_auto   = ! empty( $attributes['autoEvento'] );
$crescendo_voci   = array();

if ( $crescendo_auto ) {
	$crescendo_evento_id = (int) get_the_ID();

	if ( $crescendo_evento_id > 0 && 'evento' === get_post_type( $crescendo_evento_id ) ) {
		$crescendo_voci = (array) get_post_meta( $crescendo_evento_id, '_crescendo_video_tutorial', true );

		if ( ! $crescendo_voci ) {
			$crescendo_voci = function_exists( 'crescendo_tutorial_videos_da_contenuto' ) ? crescendo_tutorial_videos_da_contenuto( $crescendo_evento_id ) : array();
		}
	}
} else {
	// Nella scheda evento il template mostra questa sezione a tutta larghezza.
	if ( ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) && is_singular( 'evento' ) ) {
		return;
	}

	$crescendo_voci = (array) ( $attributes['videos'] ?? array() );
}

$crescendo_video = array();

foreach ( $crescendo_voci as $crescendo_voce ) {
	if ( is_array( $crescendo_voce ) ) {
		$crescendo_id     = absint( $crescendo_voce['id'] ?? 0 );
		$crescendo_titolo_video = trim( (string) ( $crescendo_voce['titolo'] ?? '' ) );
		$crescendo_label  = trim( (string) ( $crescendo_voce['label'] ?? '' ) );
		$crescendo_descrizione_video = trim( (string) ( $crescendo_voce['descrizione'] ?? '' ) );
	} else {
		$crescendo_id     = absint( $crescendo_voce );
		$crescendo_titolo_video = '';
		$crescendo_label  = '';
		$crescendo_descrizione_video = '';
	}

	if ( $crescendo_id <= 0 ) {
		continue;
	}

	$crescendo_url = (string) wp_get_attachment_url( $crescendo_id );

	if ( '' === $crescendo_url ) {
		continue;
	}

	if ( '' === $crescendo_titolo_video ) {
		$crescendo_titolo_video = trim( wp_strip_all_tags( (string) get_the_title( $crescendo_id ) ) );

		if ( '' === $crescendo_titolo_video ) {
			$crescendo_titolo_video = basename( $crescendo_url );
		}

		// I titoli che sembrano nomi file diventano leggibili.
		if ( false !== strpbrk( $crescendo_titolo_video, '-_' ) ) {
			$crescendo_titolo_video = mb_convert_case(
				trim( (string) preg_replace( '/[-_]+/', ' ', $crescendo_titolo_video ) ),
				MB_CASE_TITLE,
				'UTF-8'
			);
		}
	}

	$crescendo_video[] = array(
		'id'     => $crescendo_id,
		'url'    => $crescendo_url,
		'titolo' => $crescendo_titolo_video,
		'label'  => $crescendo_label,
		'descrizione' => $crescendo_descrizione_video,
	);
}

$crescendo_editor = defined( 'REST_REQUEST' ) && REST_REQUEST;

if ( ! $crescendo_video ) {
	if ( $crescendo_editor ) {
		$crescendo_messaggio = $crescendo_auto
			? __( 'Aggiungi i video nella scheda evento, pannello «Video tutorial».', 'crescendo' )
			: __( 'Scegli i video dal pannello a destra.', 'crescendo' );
		?>
		<p class="crescendo-tutorial__empty"><?php echo esc_html( $crescendo_messaggio ); ?></p>
		<?php
	}

	return;
}

$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/tutorial.js';

if ( file_exists( $crescendo_script ) ) {
	wp_enqueue_script(
		'crescendo-tutorial',
		CRESCENDO_PLUGIN_URL . 'assets/tutorial.js',
		array(),
		(string) filemtime( $crescendo_script ),
		true
	);
}
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-tutorial crescendo-tutorial' ), 'style' => '--crescendo-tutorial-ratio:' . $crescendo_ratio . ';' ) ); ?>>
	<div class="crescendo-tutorial__inner">
		<?php if ( '' !== $crescendo_titolo || '' !== $crescendo_desc ) : ?>
			<header class="crescendo-tutorial__header">
				<?php if ( '' !== $crescendo_titolo ) : ?>
					<h2 class="crescendo-tutorial__heading"><?php echo esc_html( $crescendo_titolo ); ?></h2>
				<?php endif; ?>

				<?php if ( '' !== $crescendo_desc ) : ?>
					<p class="crescendo-tutorial__desc"><?php echo esc_html( $crescendo_desc ); ?></p>
				<?php endif; ?>
			</header>
		<?php endif; ?>

		<div class="crescendo-tutorial__grid">
			<?php foreach ( $crescendo_video as $crescendo_indice => $crescendo_voce ) : ?>
				<?php
				$crescendo_numero = str_pad( (string) ( $crescendo_indice + 1 ), 2, '0', STR_PAD_LEFT );
				$crescendo_step   = $crescendo_numero;

				if ( '' !== $crescendo_voce['label'] ) {
					$crescendo_step .= ' · ' . $crescendo_voce['label'];
				}
				?>
				<article class="crescendo-tutorial__card">
					<div class="crescendo-tutorial__media" data-crescendo-tutorial>
						<video class="crescendo-tutorial__video" src="<?php echo esc_url( $crescendo_voce['url'] ); ?>" preload="metadata" playsinline controls></video>
						<button type="button" class="crescendo-tutorial__play" aria-label="<?php echo esc_attr( sprintf( /* translators: titolo del video */ __( 'Riproduci: %s', 'crescendo' ), $crescendo_voce['titolo'] ) ); ?>">
							<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8 5.14v13.72a1 1 0 0 0 1.5.86l11-6.86a1 1 0 0 0 0-1.72l-11-6.86A1 1 0 0 0 8 5.14z"/></svg>
						</button>
					</div>

					<div class="crescendo-tutorial__body">
						<span class="crescendo-tutorial__step"><?php echo esc_html( $crescendo_step ); ?></span>
						<h3 class="crescendo-tutorial__title"><?php echo esc_html( $crescendo_voce['titolo'] ); ?></h3>
						<?php if ( '' !== $crescendo_voce['descrizione'] ) : ?>
							<p class="crescendo-tutorial__text"><?php echo esc_html( $crescendo_voce['descrizione'] ); ?></p>
						<?php endif; ?>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</div>
</section>
