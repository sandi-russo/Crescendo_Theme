<?php
/**
 * Difese comuni per i moduli pubblici.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Indirizzo del visitatore, senza fidarsi di intestazioni aggiuntive.
 */
function crescendo_rate_limit_ip(): string {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '';

	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '';
}

/**
 * Limita quante volte la stessa persona può inviare un modulo.
 *
 * @param string $azione   Azione da limitare (es. "donazione").
 * @param int    $massimo  Invii consentiti nella finestra.
 * @param int    $finestra Durata della finestra, in secondi.
 * @return bool True se l'invio è consentito.
 */
function crescendo_rate_limit_check( string $azione, int $massimo = 10, int $finestra = 600 ): bool {
	$ip = crescendo_rate_limit_ip();

	if ( '' === $ip ) {
		return true;
	}

	$chiave = 'crescendo_rl_' . md5( $azione . '|' . $ip );
	$invii  = (int) get_transient( $chiave );

	if ( $invii >= $massimo ) {
		return false;
	}

	set_transient( $chiave, $invii + 1, max( 60, $finestra ) );

	return true;
}

/**
 * Non esporre l'elenco utenti a chi non ha effettuato l'accesso.
 *
 * @param array<string, mixed> $endpoints Endpoint REST.
 * @return array<string, mixed>
 */
add_filter(
	'rest_endpoints',
	static function ( array $endpoints ): array {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}

		unset( $endpoints['/wp/v2/users'] );
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );

		return $endpoints;
	}
);

/**
 * Le pagine autore non servono a questo sito: evitano anche di confermare
 * i nomi utente a chi prova ad elencarli.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( is_author() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

/**
 * Limita i tentativi di accesso alla bacheca.
 */
add_filter(
	'authenticate',
	static function ( $utente, $nome, $password ) {
		if ( '' === (string) $nome || '' === (string) $password ) {
			return $utente;
		}

		if ( ! crescendo_rate_limit_check( 'login', 10, 15 * MINUTE_IN_SECONDS ) ) {
			return new WP_Error(
				'crescendo_login_limite',
				__( 'Troppi tentativi di accesso. Attendi qualche minuto e riprova.', 'crescendo' )
			);
		}

		return $utente;
	},
	30,
	3
);
