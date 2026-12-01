<?php
/**
 * Footer del sito: marchio, menu, contatti e dati dell'associazione.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_site     = function_exists( 'crescendo_site' ) ? crescendo_site() : array();
$crescendo_nome     = trim( (string) ( $crescendo_site['intestatario'] ?? '' ) );
$crescendo_email    = trim( (string) ( $crescendo_site['email'] ?? '' ) );
$crescendo_cf       = trim( (string) ( $crescendo_site['cf'] ?? '' ) );
$crescendo_tagline  = trim( (string) get_bloginfo( 'description' ) );
$crescendo_social   = array(
	'instagram' => 'Instagram',
	'tiktok'    => 'TikTok',
	'youtube'   => 'YouTube',
	'spotify'   => 'Spotify',
);
$crescendo_iubenda = function_exists( 'crescendo_iubenda_attivo' ) && crescendo_iubenda_attivo();
$crescendo_privacy  = $crescendo_iubenda ? crescendo_iubenda_privacy_url() : get_privacy_policy_url();
$crescendo_cookie_page = get_page_by_path( 'cookie-policy' );
$crescendo_cookie   = $crescendo_iubenda
	? crescendo_iubenda_cookie_url()
	: ( $crescendo_cookie_page && 'publish' === get_post_status( $crescendo_cookie_page ) ? (string) get_permalink( $crescendo_cookie_page ) : '' );
$crescendo_termini_page = get_page_by_path( 'termini-e-condizioni' );
$crescendo_termini  = $crescendo_termini_page && 'publish' === get_post_status( $crescendo_termini_page ) ? (string) get_permalink( $crescendo_termini_page ) : '';
$crescendo_menu     = array();

$crescendo_nav_posts = get_posts(
	array(
		'post_type'      => 'wp_navigation',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
	)
);

if ( $crescendo_nav_posts ) {
	foreach ( parse_blocks( $crescendo_nav_posts[0]->post_content ) as $crescendo_blocco ) {
		if ( 'core/navigation-link' !== ( $crescendo_blocco['blockName'] ?? '' ) ) {
			continue;
		}

		$crescendo_label = trim( (string) ( $crescendo_blocco['attrs']['label'] ?? '' ) );
		$crescendo_url   = trim( (string) ( $crescendo_blocco['attrs']['url'] ?? '' ) );

		if ( '' !== $crescendo_label && '' !== $crescendo_url ) {
			$crescendo_menu[] = array(
				'label' => $crescendo_label,
				'url'   => $crescendo_url,
			);
		}
	}
}

if ( '' === $crescendo_nome ) {
	$crescendo_nome = get_bloginfo( 'name' );
}

$crescendo_ha_contatti = is_email( $crescendo_email );

foreach ( array_keys( $crescendo_social ) as $crescendo_rete ) {
	if ( '' !== trim( (string) ( $crescendo_site[ $crescendo_rete ] ?? '' ) ) ) {
		$crescendo_ha_contatti = true;
		break;
	}
}
?>
<footer <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-footer crescendo-footer alignfull' ) ); ?>>
	<div class="crescendo-footer__inner">
		<div class="crescendo-footer__brand">
			<a class="crescendo-footer__name" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></a>

			<?php if ( '' !== $crescendo_tagline ) : ?>
				<p class="crescendo-footer__tagline"><?php echo esc_html( $crescendo_tagline ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( $crescendo_menu || $crescendo_ha_contatti ) : ?>
			<div class="crescendo-footer__grid">
				<?php if ( $crescendo_menu ) : ?>
					<nav class="crescendo-footer__col" aria-label="<?php esc_attr_e( 'Menu del sito', 'crescendo' ); ?>">
						<h2 class="crescendo-footer__col-title"><?php esc_html_e( 'Menu', 'crescendo' ); ?></h2>
						<ul class="crescendo-footer__list">
							<?php foreach ( $crescendo_menu as $crescendo_voce ) : ?>
								<li><a href="<?php echo esc_url( $crescendo_voce['url'] ); ?>"><?php echo esc_html( $crescendo_voce['label'] ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>

				<?php if ( $crescendo_ha_contatti ) : ?>
					<div class="crescendo-footer__col">
						<h2 class="crescendo-footer__col-title"><?php esc_html_e( 'Contatti', 'crescendo' ); ?></h2>
						<ul class="crescendo-footer__list">
							<?php if ( is_email( $crescendo_email ) ) : ?>
								<li><a href="<?php echo esc_url( 'mailto:' . $crescendo_email ); ?>"><?php echo esc_html( $crescendo_email ); ?></a></li>
							<?php endif; ?>

							<?php foreach ( $crescendo_social as $crescendo_rete => $crescendo_label ) : ?>
								<?php $crescendo_url = trim( (string) ( $crescendo_site[ $crescendo_rete ] ?? '' ) ); ?>
								<?php if ( '' !== $crescendo_url ) : ?>
									<li><a href="<?php echo esc_url( $crescendo_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $crescendo_label ); ?></a></li>
								<?php endif; ?>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="crescendo-footer__legal">
			<span><?php echo esc_html( sprintf( '© %s %s', current_time( 'Y' ), $crescendo_nome ) ); ?></span>

			<?php if ( '' !== $crescendo_cf ) : ?>
				<span><?php echo esc_html( sprintf( 'C.F. %s', $crescendo_cf ) ); ?></span>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_privacy ) : ?>
				<a href="<?php echo esc_url( $crescendo_privacy ); ?>"<?php echo $crescendo_iubenda ? ' class="iubenda-white iubenda-noiframe iubenda-embed" title="Privacy Policy"' : ''; ?>><?php esc_html_e( 'Privacy', 'crescendo' ); ?></a>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_cookie ) : ?>
				<a href="<?php echo esc_url( $crescendo_cookie ); ?>"<?php echo $crescendo_iubenda ? ' class="iubenda-white iubenda-noiframe iubenda-embed" title="Cookie Policy"' : ''; ?>><?php esc_html_e( 'Cookie Policy', 'crescendo' ); ?></a>
			<?php endif; ?>

			<?php if ( '' !== $crescendo_termini ) : ?>
				<a href="<?php echo esc_url( $crescendo_termini ); ?>"><?php esc_html_e( 'Termini e condizioni', 'crescendo' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</footer>
