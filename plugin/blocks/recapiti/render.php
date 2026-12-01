<?php
/**
 * Recapiti dell'associazione: email, indirizzo e social.
 *
 * I dati arrivano da Crescendo → Dati associazione. Il blocco può sovrascrivere
 * email e indirizzo, ma non duplica i social: quelli restano in un posto solo.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_site      = function_exists( 'crescendo_site' ) ? crescendo_site() : array();
$crescendo_titolo    = trim( (string) ( $attributes['titolo'] ?? '' ) );
$crescendo_testo     = trim( (string) ( $attributes['testo'] ?? '' ) );
$crescendo_sfondo    = (string) ( $attributes['sfondo'] ?? 'pure-white' );
$crescendo_social_on = ! isset( $attributes['social'] ) || ! empty( $attributes['social'] );
$crescendo_mostra_indirizzo = ! isset( $attributes['mostraIndirizzo'] ) || ! empty( $attributes['mostraIndirizzo'] );

$crescendo_email     = trim( (string) ( $attributes['email'] ?? '' ) );
$crescendo_indirizzo = trim( (string) ( $attributes['indirizzo'] ?? '' ) );

if ( ! is_email( $crescendo_email ) ) {
	$crescendo_email = trim( (string) ( $crescendo_site['email'] ?? '' ) );
}

if ( ! is_email( $crescendo_email ) ) {
	$crescendo_email = '';
}

if ( '' === $crescendo_indirizzo ) {
	$crescendo_indirizzo = trim( (string) ( $crescendo_site['indirizzo'] ?? '' ) );
}

$crescendo_social = array(
	'instagram' => 'Instagram',
	'tiktok'    => 'TikTok',
);

$crescendo_ascolta = array(
	'youtube' => 'YouTube',
	'spotify' => 'Spotify',
);

$crescendo_links = array();
$crescendo_links_ascolta = array();

if ( $crescendo_social_on ) {
	foreach ( $crescendo_social as $crescendo_rete => $crescendo_label ) {
		$crescendo_url = trim( (string) ( $crescendo_site[ $crescendo_rete ] ?? '' ) );

		if ( '' !== $crescendo_url ) {
			$crescendo_links[] = array(
				'label' => $crescendo_label,
				'url'   => $crescendo_url,
			);
		}
	}

	foreach ( $crescendo_ascolta as $crescendo_rete => $crescendo_label ) {
		$crescendo_url = trim( (string) ( $crescendo_site[ $crescendo_rete ] ?? '' ) );

		if ( '' !== $crescendo_url ) {
			$crescendo_links_ascolta[] = array(
				'label' => $crescendo_label,
				'url'   => $crescendo_url,
			);
		}
	}
}

$crescendo_vuoto = '' === $crescendo_email && ( ! $crescendo_mostra_indirizzo || '' === $crescendo_indirizzo ) && empty( $crescendo_links ) && empty( $crescendo_links_ascolta );

if ( $crescendo_vuoto && ! current_user_can( 'edit_posts' ) ) {
	return;
}

if ( '' !== $crescendo_email ) {
	$crescendo_script = CRESCENDO_PLUGIN_DIR . 'assets/copia.js';

	if ( file_exists( $crescendo_script ) ) {
		wp_enqueue_script(
			'crescendo-copia',
			CRESCENDO_PLUGIN_URL . 'assets/copia.js',
			array(),
			(string) filemtime( $crescendo_script ),
			true
		);
	}
}

$crescendo_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'wp-block-crescendo-recapiti crescendo-recapiti',
		'style' => 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_sfondo ) . ');',
	)
);
?>
<aside <?php echo $crescendo_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="crescendo-recapiti__inner">
		<?php if ( '' !== $crescendo_titolo ) : ?>
			<h2 class="crescendo-recapiti__title"><?php echo esc_html( $crescendo_titolo ); ?></h2>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_testo ) : ?>
			<p class="crescendo-recapiti__text"><?php echo esc_html( $crescendo_testo ); ?></p>
		<?php endif; ?>

		<?php if ( $crescendo_vuoto ) : ?>
			<p class="crescendo-recapiti__empty"><?php esc_html_e( 'Aggiungi email, indirizzo e social in Crescendo → Dati associazione.', 'crescendo' ); ?></p>
		<?php else : ?>
			<ul class="crescendo-recapiti__list">
				<?php if ( '' !== $crescendo_email ) : ?>
					<li class="crescendo-recapiti__item">
						<span class="crescendo-recapiti__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="18" height="18" focusable="false"><path fill="currentColor" d="M3 5h18a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zm1.4 2L12 12.3 19.6 7H4.4zM4 9.2V17h16V9.2l-7.4 5.2a1 1 0 0 1-1.2 0L4 9.2z"/></svg>
						</span>
						<span class="crescendo-recapiti__body">
							<span class="crescendo-recapiti__label"><?php esc_html_e( 'Email', 'crescendo' ); ?></span>
							<span class="crescendo-recapiti__value-row">
								<a class="crescendo-recapiti__value" href="<?php echo esc_url( 'mailto:' . $crescendo_email ); ?>"><?php echo esc_html( $crescendo_email ); ?></a>
								<button type="button" class="crescendo-recapiti__copy" data-crescendo-copy="<?php echo esc_attr( $crescendo_email ); ?>" data-copied-label="<?php esc_attr_e( 'Indirizzo copiato ✓', 'crescendo' ); ?>" aria-live="polite">
									<?php esc_html_e( 'Copia indirizzo', 'crescendo' ); ?>
								</button>
							</span>
						</span>
					</li>
				<?php endif; ?>

				<?php if ( $crescendo_mostra_indirizzo && '' !== $crescendo_indirizzo ) : ?>
					<li class="crescendo-recapiti__item">
						<span class="crescendo-recapiti__icon" aria-hidden="true">
							<svg viewBox="0 0 24 24" width="18" height="18" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5z"/></svg>
						</span>
						<span class="crescendo-recapiti__body">
							<span class="crescendo-recapiti__label"><?php esc_html_e( 'Dove ci trovi', 'crescendo' ); ?></span>
							<span class="crescendo-recapiti__value"><?php echo esc_html( $crescendo_indirizzo ); ?></span>
						</span>
					</li>
				<?php endif; ?>
			</ul>

			<?php if ( $crescendo_links ) : ?>
				<div class="crescendo-recapiti__social<?php echo ( '' === $crescendo_email && '' === $crescendo_indirizzo ) ? ' is-social-only' : ''; ?>">
					<h3 class="crescendo-recapiti__social-title"><?php esc_html_e( 'Seguici', 'crescendo' ); ?></h3>
					<ul class="crescendo-recapiti__social-list">
						<?php foreach ( $crescendo_links as $crescendo_link ) : ?>
							<li>
								<a href="<?php echo esc_url( $crescendo_link['url'] ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html( $crescendo_link['label'] ); ?>
									<span aria-hidden="true">&#8599;</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<?php if ( $crescendo_links_ascolta ) : ?>
				<div class="crescendo-recapiti__social crescendo-recapiti__ascolta<?php echo ( '' === $crescendo_email && '' === $crescendo_indirizzo && empty( $crescendo_links ) ) ? ' is-social-only' : ''; ?>">
					<h3 class="crescendo-recapiti__social-title"><?php esc_html_e( 'Ascolta e guarda', 'crescendo' ); ?></h3>
					<ul class="crescendo-recapiti__social-list">
						<?php foreach ( $crescendo_links_ascolta as $crescendo_link ) : ?>
							<li>
								<a href="<?php echo esc_url( $crescendo_link['url'] ); ?>" target="_blank" rel="noopener">
									<?php echo esc_html( $crescendo_link['label'] ); ?>
									<span aria-hidden="true">&#8599;</span>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</aside>
