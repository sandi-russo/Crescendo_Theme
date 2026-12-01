<?php
/**
 * Invio email tramite SMTP configurato in bacheca.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Configura PHPMailer con i dati salvati.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Istanza di PHPMailer.
 */
add_action(
	'phpmailer_init',
	static function ( $phpmailer ): void {
		$site = crescendo_site();

		if ( empty( $site['smtp_attivo'] ) ) {
			return;
		}

		$host = trim( (string) ( $site['smtp_host'] ?? '' ) );

		if ( '' === $host ) {
			return;
		}

		$user = trim( (string) ( $site['smtp_user'] ?? '' ) );
		$pass = (string) ( $site['smtp_pass'] ?? '' );

		$phpmailer->isSMTP();
		$phpmailer->Host    = $host;
		$phpmailer->Port    = max( 1, min( 65535, (int) ( $site['smtp_port'] ?? 587 ) ) );
		$phpmailer->SMTPAuth = '' !== $user && '' !== $pass;
		$phpmailer->Username = $user;
		$phpmailer->Password = $pass;

		$secure = (string) ( $site['smtp_secure'] ?? 'tls' );
		$phpmailer->SMTPSecure  = in_array( $secure, array( 'tls', 'ssl' ), true ) ? $secure : '';
		$phpmailer->SMTPAutoTLS = 'none' !== $secure;
	},
	20
);

/**
 * Mittente delle email.
 */
add_filter(
	'wp_mail_from',
	static function ( string $email ): string {
		$site = crescendo_site();
		$from = (string) ( $site['smtp_from'] ?? '' );

		return is_email( $from ) ? $from : $email;
	}
);

add_filter(
	'wp_mail_from_name',
	static function ( string $name ): string {
		$site = crescendo_site();
		$from = trim( (string) ( $site['smtp_from_name'] ?? '' ) );

		if ( '' === $from ) {
			$from = trim( (string) ( $site['intestatario'] ?? '' ) );
		}

		return '' !== $from ? $from : $name;
	}
);

/**
 * Email di prova dalla pagina Dati associazione.
 */
add_action(
	'admin_post_crescendo_email_test',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permessi insufficienti.', 'crescendo' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'crescendo_email_test' );

		$utente = wp_get_current_user();
		$esito  = false;

		if ( $utente instanceof WP_User && is_email( $utente->user_email ) ) {
			$esito = wp_mail(
				$utente->user_email,
				sprintf(
					/* translators: nome del sito */
					__( 'Email di prova — %s', 'crescendo' ),
					get_bloginfo( 'name' )
				),
				__( 'Se stai leggendo questo messaggio, l’invio delle email dal sito funziona.', 'crescendo' )
			);
		}

		wp_safe_redirect(
			add_query_arg(
				'email_test',
				$esito ? 'ok' : 'ko',
				admin_url( 'admin.php?page=crescendo' )
			)
		);
		exit;
	}
);
