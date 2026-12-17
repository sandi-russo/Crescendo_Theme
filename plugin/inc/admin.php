<?php
/**
 * Il contenitore in bacheca: una voce di menu e le sezioni, una alla volta.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_menu',
	static function (): void {
		add_menu_page(
			__( 'Crescendo', 'crescendo' ),
			__( 'Crescendo', 'crescendo' ),
			'manage_options',
			'crescendo',
			'crescendo_render_admin_page',
			'dashicons-megaphone',
			58
		);

		add_submenu_page(
			'crescendo',
			__( 'Dati associazione', 'crescendo' ),
			__( 'Dati associazione', 'crescendo' ),
			'manage_options',
			'crescendo',
			'crescendo_render_admin_page'
		);
	}
);

/**
 * Pagina di partenza del plugin: qui si aggiungono le sezioni.
 */
function crescendo_render_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$email_test = isset( $_GET['email_test'] ) ? sanitize_key( (string) $_GET['email_test'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Crescendo', 'crescendo' ); ?></h1>

		<?php if ( 'ok' === $email_test ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Email di prova inviata. Controlla la casella dell’utente.', 'crescendo' ); ?></p></div>
		<?php elseif ( 'ko' === $email_test ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Invio non riuscito. Controlla server, porta, utente e password SMTP.', 'crescendo' ); ?></p></div>
		<?php endif; ?>

		<?php if ( '1' === (string) ( $_GET['slug_rialineati'] ?? '' ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Slug delle edizioni riallineati.', 'crescendo' ); ?></p></div>
		<?php endif; ?>

		<?php crescendo_render_site_data_section(); ?>
	</div>
	<?php
}

/**
 * Ordina le voci del menu Crescendo in bacheca.
 *
 * L'ordine di aggiunta dei file non è affidabile (la voce del genitore viene
 * inserita dopo le altre), quindi riordiniamo alla fine, quando ci sono tutte.
 */
add_action(
	'admin_menu',
	static function (): void {
		global $submenu;

		if ( empty( $submenu['crescendo'] ) || ! is_array( $submenu['crescendo'] ) ) {
			return;
		}

		$ordine = array(
			'crescendo',
			'edit.php?post_type=membro',
			'crescendo-team-nuovi',
			'edit.php?post_type=modulo',
			'edit.php?post_type=donazione',
			'crescendo-pagamenti',
			'crescendo-manutenzione',
			'crescendo-backup',
		);

		usort(
			$submenu['crescendo'],
			static function ( array $a, array $b ) use ( $ordine ): int {
				$ia = array_search( $a[2] ?? '', $ordine, true );
				$ib = array_search( $b[2] ?? '', $ordine, true );

				$ia = false === $ia ? 999 : $ia;
				$ib = false === $ib ? 999 : $ib;

				return $ia <=> $ib;
			}
		);
	},
	99
);
