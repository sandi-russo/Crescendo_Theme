<?php
/**
 * Brevi spiegazioni in cima alle schermate di amministrazione.
 *
 * Servono a chi apre la bacheca senza conoscere la struttura del sito:
 * una riga che dice a cosa serve quella schermata.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'admin_notices',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return;
		}

		$pagina = isset( $_GET['page'] ) ? sanitize_key( (string) $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id     = (string) $screen->id;
		$testo  = '';

		if ( 'crescendo' === $pagina ) {
			$testo = __( 'Da qui gestisci i dati dell’associazione: logo, contatti, social e invio delle email. Le pagine si modificano da Pagine; menu e modello della home da Aspetto → Editor.', 'crescendo' );
		} elseif ( 'crescendo-pagamenti' === $pagina ) {
			$testo = __( 'Le chiavi di Stripe per ricevere le donazioni. In modalità test non si incassa nulla: serve per provare il flusso completo.', 'crescendo' );
		} elseif ( 'crescendo-manutenzione' === $pagina ) {
			$testo = __( 'La manutenzione nasconde il sito ai visitatori senza spegnerlo: tu continui a lavorare e a vedere le modifiche.', 'crescendo' );
		} elseif ( 'crescendo-backup' === $pagina ) {
			$testo = __( 'Qui salvi e ripristini il contenuto della home, per tornare indietro se una modifica non convince.', 'crescendo' );
		} elseif ( 'edit-evento' === $id ) {
			$testo = __( 'Ogni evento è un’edizione con data, luogo e quota. Se gli assegni una pagina madre, data e conto alla rovescia compaiono da soli in quella pagina.', 'crescendo' );
		} elseif ( 'edit-membro' === $id ) {
			$testo = __( 'Le persone del team: nome, ruolo, foto e social. Chi è segnato come preferito compare nella home.', 'crescendo' );
		} elseif ( 'edit-donazione' === $id ) {
			$testo = __( 'Le donazioni ricevute, con importo e stato del pagamento. Le ricevute si gestiscono da Stripe.', 'crescendo' );
		}

		if ( '' === $testo ) {
			return;
		}

		echo '<div class="notice notice-info"><p>' . esc_html( $testo ) . '</p></div>';
	}
);
