<?php
/**
 * Social nel menu mobile.
 *
 * Il drawer del menu è un blocco di navigazione: per non duplicare i link
 * nel contenuto, questa barra usa gli stessi dati di Dati associazione e
 * compare solo quando il menu mobile è aperto.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'wp_footer',
	static function (): void {
		if ( is_admin() ) {
			return;
		}

		$site  = function_exists( 'crescendo_site' ) ? crescendo_site() : array();
		$rete  = array(
			'instagram' => 'Instagram',
			'tiktok'    => 'TikTok',
			'youtube'   => 'YouTube',
			'spotify'   => 'Spotify',
		);
		$links = array();

		foreach ( $rete as $chiave => $etichetta ) {
			$url = trim( (string) ( $site[ $chiave ] ?? '' ) );

			if ( '' !== $url ) {
				$links[] = array(
					'label' => $etichetta,
					'url'   => $url,
				);
			}
		}

		if ( ! $links ) {
			return;
		}
		?>
		<nav class="crescendo-social-menu" aria-label="<?php esc_attr_e( 'Seguici sui social', 'crescendo' ); ?>">
			<ul>
				<?php foreach ( $links as $link ) : ?>
					<li>
						<a href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener">
							<?php echo esc_html( $link['label'] ); ?>
							<span aria-hidden="true">&#8599;</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
	},
	4
);
