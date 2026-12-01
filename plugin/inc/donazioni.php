<?php
/**
 * Donazioni con Stripe Checkout.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Formatta un importo in centesimi per la lettura.
 *
 * @param int $cents Importo in centesimi.
 * @return string
 */
function crescendo_donazione_importo( int $cents ): string {
	$euro = $cents / 100;

	return number_format_i18n( $euro, 0 === $cents % 100 ? 0 : 2 ) . ' €';
}

/**
 * Registra il tipo di contenuto Donazione.
 */
add_action(
	'init',
	static function (): void {
		register_post_type(
			'donazione',
			array(
				'labels'        => array(
					'name'          => __( 'Donazioni', 'crescendo' ),
					'singular_name' => __( 'Donazione', 'crescendo' ),
					'menu_name'     => __( 'Donazioni', 'crescendo' ),
					'all_items'     => __( 'Donazioni', 'crescendo' ),
					'edit_item'     => __( 'Dettaglio donazione', 'crescendo' ),
				),
				'public'        => false,
				'show_ui'       => true,
				'show_in_menu'  => 'crescendo',
				'supports'      => array( 'title' ),
				'menu_icon'     => 'dashicons-heart',
				'capability_type' => 'post',
				'map_meta_cap'  => true,
			)
		);
	}
);

/**
 * Il form di donazione: validazione, creazione della sessione Stripe, redirect.
 */
add_action( 'admin_post_nopriv_crescendo_donazione', 'crescendo_donazione_handler' );
add_action( 'admin_post_crescendo_donazione', 'crescendo_donazione_handler' );

/**
 * Gestisce l'invio del form.
 */
function crescendo_donazione_handler(): void {
	check_admin_referer( 'crescendo_donazione', 'crescendo_donazione_nonce' );

	$token = isset( $_POST['t'] ) ? (string) wp_unslash( $_POST['t'] ) : '';
	$token = preg_match( '/^[A-Za-z0-9]{10,40}$/', $token ) ? $token : wp_generate_password( 20, false, false );
	$page  = absint( $_POST['pagina'] ?? 0 );
	$url   = $page > 0 ? (string) get_permalink( $page ) : home_url( '/' );

	if ( '' === $url ) {
		$url = home_url( '/' );
	}

	$errore = static function ( array $errori, array $valori ) use ( $url, $token ): void {
		set_transient(
			'crescendo_don_err_' . $token,
			array(
				'errori' => $errori,
				'valori' => $valori,
			),
			15 * MINUTE_IN_SECONDS
		);

		wp_safe_redirect( add_query_arg( array( 'donazione' => 'errore', 't' => $token ), $url ) . '#dona' );
		exit;
	};

	if ( ! crescendo_rate_limit_check( 'donazione', 10, 10 * MINUTE_IN_SECONDS ) ) {
		$errore( array( 'generale' => __( 'Hai inviato troppe richieste. Attendi qualche minuto e riprova.', 'crescendo' ) ), array() );
	}

	$nome     = sanitize_text_field( wp_unslash( (string) ( $_POST['nome'] ?? '' ) ) );
	$email    = sanitize_email( wp_unslash( (string) ( $_POST['email'] ?? '' ) ) );
	$privacy  = ! empty( $_POST['privacy'] );
	$scelta   = sanitize_text_field( wp_unslash( (string) ( $_POST['importo'] ?? '' ) ) );
	$libero   = sanitize_text_field( wp_unslash( (string) ( $_POST['importo_libero'] ?? '' ) ) );

	$errori = array();

	if ( '' === $nome || mb_strlen( $nome ) > 120 ) {
		$errori['nome'] = __( 'Scrivi nome e cognome.', 'crescendo' );
	}

	if ( ! is_email( $email ) ) {
		$errori['email'] = __( 'Inserisci un indirizzo email valido.', 'crescendo' );
	}

	if ( ! $privacy ) {
		$errori['privacy'] = __( 'Devi accettare l’informativa privacy per donare.', 'crescendo' );
	}

	$importo = 0;

	if ( 'altro' === $scelta ) {
		$libero = str_replace( ',', '.', $libero );

		if ( ! preg_match( '/^\d+(?:\.\d{1,2})?$/', $libero ) ) {
			$errori['importo'] = __( 'Scrivi un importo valido.', 'crescendo' );
		} else {
			$importo = (int) round( ( (float) $libero ) * 100 );
		}
	} elseif ( ctype_digit( $scelta ) ) {
		$importo = (int) $scelta * 100;
	} else {
		$errori['importo'] = __( 'Scegli un importo.', 'crescendo' );
	}

	if ( $importo < 100 || $importo > 500000 ) {
		$errori['importo'] = __( 'L’importo deve essere tra 1 e 5.000 €.', 'crescendo' );
	}

	$valori = array(
		'nome'          => $nome,
		'email'         => $email,
		'importo'       => $scelta,
		'importo_libero' => $libero,
	);

	if ( $errori ) {
		$errore( $errori, $valori );
	}

	if ( ! crescendo_stripe_configurato() ) {
		$errore( array( 'generale' => __( 'I pagamenti non sono ancora attivi. Riprova più tardi.', 'crescendo' ) ), $valori );
	}

	$donazione_id = wp_insert_post(
		array(
			'post_type'   => 'donazione',
			'post_status' => 'publish',
			'post_title'  => $nome,
		),
		true
	);

	if ( is_wp_error( $donazione_id ) ) {
		$errore( array( 'generale' => __( 'Non è stato possibile registrare la donazione. Riprova.', 'crescendo' ) ), $valori );
	}

	update_post_meta( $donazione_id, '_donazione_nome', $nome );
	update_post_meta( $donazione_id, '_donazione_email', $email );
	update_post_meta( $donazione_id, '_donazione_importo', $importo );
	update_post_meta( $donazione_id, '_donazione_valuta', 'eur' );
	update_post_meta( $donazione_id, '_donazione_stato', 'pending' );
	update_post_meta( $donazione_id, '_donazione_pagina', $page );
	update_post_meta( $donazione_id, '_donazione_consenso', time() );

	$success = add_query_arg(
		array(
			'donazione'  => 'ok',
			'session_id' => '__SESSION__',
		),
		$url
	);
	$success = str_replace( '__SESSION__', '{CHECKOUT_SESSION_ID}', $success );

	$associazione = trim( (string) ( crescendo_site()['intestatario'] ?? '' ) );

	if ( '' === $associazione ) {
		$associazione = (string) get_bloginfo( 'name' );
	}

	$body = array(
		'mode'                  => 'payment',
		'submit_type'           => 'donate',
		'locale'                => 'it',
		'customer_email'        => $email,
		'success_url'           => $success,
		'cancel_url'            => add_query_arg( 'donazione', 'annullata', $url ),
		'metadata'              => array( 'donazione_id' => (string) $donazione_id ),
		'payment_intent_data'   => array(
			'metadata'      => array( 'donazione_id' => (string) $donazione_id ),
			'receipt_email' => $email,
		),
		'line_items'            => array(
			array(
				'quantity'   => 1,
				'price_data' => array(
					'currency'     => 'eur',
					'unit_amount'  => $importo,
					'product_data' => array(
						'name'        => sprintf(
							/* translators: nome dell'associazione */
							__( 'Donazione a %s', 'crescendo' ),
							$associazione
						),
						'description' => __( 'Sostegno alle attività dell’associazione', 'crescendo' ),
					),
				),
			),
		),
	);

	$session = crescendo_stripe_api( 'POST', '/v1/checkout/sessions', $body );
	$checkout_url = is_array( $session ) ? (string) ( $session['url'] ?? '' ) : '';

	if ( is_wp_error( $session ) || '' === $checkout_url || ! wp_http_validate_url( $checkout_url ) ) {
		update_post_meta( $donazione_id, '_donazione_stato', 'failed' );
		update_post_meta( $donazione_id, '_donazione_errore', is_wp_error( $session ) ? $session->get_error_message() : 'Risposta Stripe senza URL' );

		$errore( array( 'generale' => __( 'Non è stato possibile avviare il pagamento. Riprova.', 'crescendo' ) ), $valori );
	}

	update_post_meta( $donazione_id, '_donazione_sessione', (string) ( $session['id'] ?? '' ) );

	wp_redirect( $checkout_url, 303 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- URL Stripe validata.
	exit;
}

/**
 * Segna una donazione come pagata e manda le email (una sola volta).
 *
 * @param int                  $id      ID donazione.
 * @param array<string, mixed> $session Sessione Stripe.
 */
function crescendo_donazione_marca_pagata( int $id, array $session ): void {
	if ( 'donazione' !== get_post_type( $id ) ) {
		return;
	}

	if ( 'paid' === (string) get_post_meta( $id, '_donazione_stato', true ) ) {
		return;
	}

	$importo = (int) ( $session['amount_total'] ?? get_post_meta( $id, '_donazione_importo', true ) );
	$email   = (string) get_post_meta( $id, '_donazione_email', true );
	$nome    = (string) get_post_meta( $id, '_donazione_nome', true );

	update_post_meta( $id, '_donazione_stato', 'paid' );
	update_post_meta( $id, '_donazione_pagata', time() );
	update_post_meta( $id, '_donazione_pagamento', (string) ( $session['payment_intent'] ?? '' ) );

	if ( isset( $session['amount_total'] ) ) {
		update_post_meta( $id, '_donazione_importo', (int) $session['amount_total'] );
	}

	$site         = crescendo_site();
	$destinatario = (string) ( $site['email'] ?? '' );

	if ( '' === $destinatario ) {
		$destinatario = (string) get_option( 'admin_email' );
	}

	$associazione = trim( (string) ( $site['intestatario'] ?? '' ) );

	if ( '' === $associazione ) {
		$associazione = (string) get_bloginfo( 'name' );
	}

	wp_mail(
		$destinatario,
		sprintf( 'Nuova donazione: %s', crescendo_donazione_importo( $importo ) ),
		sprintf(
			"Nuova donazione ricevuta.\n\nNome: %s\nEmail: %s\nImporto: %s\nDonazione #%d\n",
			$nome,
			$email,
			crescendo_donazione_importo( $importo ),
			$id
		)
	);

	if ( is_email( $email ) ) {
		$oggetto = trim( (string) ( $site['email_donazione_oggetto'] ?? '' ) );
		$testo   = trim( (string) ( $site['email_donazione_testo'] ?? '' ) );

		if ( '' === $oggetto ) {
			$oggetto = __( 'Grazie per la tua donazione a {associazione}', 'crescendo' );
		}

		if ( '' === $testo ) {
			$testo = __( "Ciao {nome},\n\ngrazie di cuore per la donazione di {importo}.\nIl tuo sostegno ci aiuta a portare avanti gli incontri, i progetti e le attività sul territorio.\n\n{associazione}", 'crescendo' );
		}

		$sostituzioni = array(
			'{nome}'         => $nome,
			'{importo}'      => crescendo_donazione_importo( $importo ),
			'{associazione}' => $associazione,
		);

		wp_mail(
			$email,
			strtr( $oggetto, $sostituzioni ),
			strtr( $testo, $sostituzioni )
		);
	}
}

/**
 * Trova una donazione dalla sessione Stripe.
 *
 * @param string $session_id ID sessione.
 * @return int
 */
function crescendo_donazione_da_sessione( string $session_id ): int {
	if ( '' === $session_id ) {
		return 0;
	}

	$trovate = get_posts(
		array(
			'post_type'      => 'donazione',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_donazione_sessione', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $session_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	return $trovate ? (int) $trovate[0] : 0;
}

/**
 * Verifica la firma del webhook Stripe.
 *
 * @param string $payload Corpo grezzo.
 * @param string $header  Header Stripe-Signature.
 * @param string $secret  Webhook secret.
 * @return bool
 */
function crescendo_stripe_firma_valida( string $payload, string $header, string $secret ): bool {
	$parti = array();

	foreach ( explode( ',', $header ) as $pezzo ) {
		$coppia = explode( '=', $pezzo, 2 );

		if ( 2 === count( $coppia ) ) {
			$parti[ $coppia[0] ][] = $coppia[1];
		}
	}

	$timestamp = (int) ( $parti['t'][0] ?? 0 );
	$firme     = $parti['v1'] ?? array();

	if ( $timestamp <= 0 || ! $firme || abs( time() - $timestamp ) > 300 ) {
		return false;
	}

	$atteso = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );

	foreach ( $firme as $firma ) {
		if ( hash_equals( $atteso, (string) $firma ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Webhook Stripe.
 *
 * @param WP_REST_Request $request Richiesta.
 * @return WP_REST_Response
 */
function crescendo_stripe_webhook( WP_REST_Request $request ): WP_REST_Response {
	$secret = crescendo_stripe_whsec();

	if ( '' === $secret ) {
		return new WP_REST_Response( array( 'error' => 'webhook non configurato' ), 400 );
	}

	$payload = $request->get_body();
	$firma   = (string) $request->get_header( 'stripe-signature' );

	if ( ! crescendo_stripe_firma_valida( $payload, $firma, $secret ) ) {
		return new WP_REST_Response( array( 'error' => 'firma non valida' ), 400 );
	}

	$evento = json_decode( $payload, true );

	if ( ! is_array( $evento ) ) {
		return new WP_REST_Response( array( 'error' => 'payload non valido' ), 400 );
	}

	$tipo = (string) ( $evento['type'] ?? '' );

	if ( in_array( $tipo, array( 'checkout.session.completed', 'checkout.session.async_payment_succeeded' ), true ) ) {
		$session = (array) ( $evento['data']['object'] ?? array() );

		if ( 'paid' === (string) ( $session['payment_status'] ?? '' ) ) {
			$id = absint( $session['metadata']['donazione_id'] ?? 0 );

			if ( 0 === $id ) {
				$id = crescendo_donazione_da_sessione( (string) ( $session['id'] ?? '' ) );
			}

			if ( $id > 0 ) {
				crescendo_donazione_marca_pagata( $id, $session );
			}

			$iscrizione_id = absint( $session['metadata']['iscrizione_id'] ?? 0 );

			if ( 0 === $iscrizione_id && function_exists( 'crescendo_iscrizione_da_sessione' ) ) {
				$iscrizione_id = crescendo_iscrizione_da_sessione( (string) ( $session['id'] ?? '' ) );
			}

			if ( $iscrizione_id > 0 && function_exists( 'crescendo_iscrizione_marca_pagata' ) ) {
				crescendo_iscrizione_marca_pagata( $iscrizione_id, $session );
			}
		}
	}

	return new WP_REST_Response( array( 'received' => true ), 200 );
}

add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'crescendo/v1',
			'/stripe-webhook',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'crescendo_stripe_webhook',
			)
		);
	}
);

/**
 * Colonne della lista donazioni.
 *
 * @param array<string, string> $colonne Colonne.
 * @return array<string, string>
 */
function crescendo_donazioni_colonne( array $colonne ): array {
	$nuove = array();

	foreach ( $colonne as $chiave => $label ) {
		$nuove[ $chiave ] = $label;

		if ( 'title' === $chiave ) {
			$nuove['don_email']  = __( 'Email', 'crescendo' );
			$nuove['don_importo'] = __( 'Importo', 'crescendo' );
			$nuove['don_stato']  = __( 'Stato', 'crescendo' );
		}
	}

	return $nuove;
}

add_filter( 'manage_donazione_posts_columns', 'crescendo_donazioni_colonne' );

/**
 * Contenuto delle colonne.
 *
 * @param string $colonna Colonna.
 * @param int    $post_id ID.
 */
add_action(
	'manage_donazione_posts_custom_column',
	static function ( string $colonna, int $post_id ): void {
		if ( 'don_email' === $colonna ) {
			echo esc_html( (string) get_post_meta( $post_id, '_donazione_email', true ) );
		}

		if ( 'don_importo' === $colonna ) {
			echo esc_html( crescendo_donazione_importo( (int) get_post_meta( $post_id, '_donazione_importo', true ) ) );
		}

		if ( 'don_stato' === $colonna ) {
			$stato = (string) get_post_meta( $post_id, '_donazione_stato', true );
			$label = array(
				'paid'    => __( 'Pagata', 'crescendo' ),
				'pending' => __( 'In attesa', 'crescendo' ),
				'failed'  => __( 'Errore', 'crescendo' ),
			);

			echo esc_html( $label[ $stato ] ?? $stato );
		}
	},
	10,
	2
);

/**
 * Totale incassato sopra la lista.
 *
 * @param string $post_type Tipo.
 */
add_action(
	'manage_posts_extra_tablenav',
	static function ( string $which ): void {
		$screen = get_current_screen();

		if ( 'top' !== $which || ! $screen || 'donazione' !== $screen->post_type || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$donazioni = get_posts(
			array(
				'post_type'      => 'donazione',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_donazione_stato', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'paid', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		$totale = 0;

		foreach ( $donazioni as $donazione_id ) {
			$totale += (int) get_post_meta( (int) $donazione_id, '_donazione_importo', true );
		}

		printf(
			'<div class="alignleft actions"><strong>%s</strong> %s (%s)</div>',
			esc_html__( 'Totale incassato:', 'crescendo' ),
			esc_html( crescendo_donazione_importo( $totale ) ),
			esc_html( sprintf( /* translators: numero donazioni */ _n( '%d donazione', '%d donazioni', count( $donazioni ), 'crescendo' ), count( $donazioni ) ) )
		);
	}
);
