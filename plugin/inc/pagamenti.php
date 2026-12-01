<?php
/**
 * Pagamenti: chiavi Stripe e stato della connessione.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_PAGAMENTI_OPTION = 'crescendo_pagamenti';

/**
 * Valori predefiniti.
 *
 * @return array<string, mixed>
 */
function crescendo_pagamenti_defaults(): array {
	return array(
		'test_mode'   => true,
		'pk_test'     => '',
		'sk_test'     => '',
		'whsec_test'  => '',
		'pk_live'     => '',
		'sk_live'     => '',
		'whsec_live'  => '',
	);
}

/**
 * Impostazioni salvate.
 *
 * @return array<string, mixed>
 */
function crescendo_pagamenti(): array {
	$saved = get_option( CRESCENDO_PAGAMENTI_OPTION, array() );

	return wp_parse_args( is_array( $saved ) ? $saved : array(), crescendo_pagamenti_defaults() );
}

/**
 * Modalità attiva.
 *
 * @return string
 */
function crescendo_pagamenti_modo(): string {
	return ! empty( crescendo_pagamenti()['test_mode'] ) ? 'test' : 'live';
}

/**
 * Chiave pubblica.
 *
 * @return string
 */
function crescendo_stripe_pk(): string {
	if ( defined( 'CRESCENDO_STRIPE_PUBLISHABLE' ) ) {
		return (string) CRESCENDO_STRIPE_PUBLISHABLE;
	}

	$pagine = crescendo_pagamenti();

	return (string) ( $pagine[ 'pk_' . crescendo_pagamenti_modo() ] ?? '' );
}

/**
 * Chiave segreta.
 *
 * @return string
 */
function crescendo_stripe_sk(): string {
	if ( defined( 'CRESCENDO_STRIPE_SECRET' ) ) {
		return (string) CRESCENDO_STRIPE_SECRET;
	}

	$pagine = crescendo_pagamenti();

	return (string) ( $pagine[ 'sk_' . crescendo_pagamenti_modo() ] ?? '' );
}

/**
 * Segreto del webhook.
 *
 * @return string
 */
function crescendo_stripe_whsec(): string {
	if ( defined( 'CRESCENDO_STRIPE_WEBHOOK_SECRET' ) ) {
		return (string) CRESCENDO_STRIPE_WEBHOOK_SECRET;
	}

	$pagine = crescendo_pagamenti();

	return (string) ( $pagine[ 'whsec_' . crescendo_pagamenti_modo() ] ?? '' );
}

/**
 * Le chiavi sono configurate?
 *
 * @return bool
 */
function crescendo_stripe_configurato(): bool {
	return '' !== crescendo_stripe_pk() && '' !== crescendo_stripe_sk();
}

/**
 * Chiamata all'API Stripe.
 *
 * @param string                    $method Metodo HTTP.
 * @param string                    $path   Percorso, es. /v1/account.
 * @param array<string, mixed>|null $body   Corpo della richiesta.
 * @return array<string, mixed>|WP_Error
 */
function crescendo_stripe_api( string $method, string $path, ?array $body = null ) {
	$secret = crescendo_stripe_sk();

	if ( '' === $secret ) {
		return new WP_Error( 'crescendo_stripe_key', __( 'Manca la chiave segreta di Stripe.', 'crescendo' ) );
	}

	$args = array(
		'method'  => strtoupper( $method ),
		'timeout' => 25,
		'headers' => array(
			'Authorization' => 'Bearer ' . $secret,
			'Content-Type'  => 'application/x-www-form-urlencoded',
		),
	);

	if ( null !== $body ) {
		$args['body'] = $body;
	}

	$response = wp_remote_request( 'https://api.stripe.com' . $path, $args );

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$code = (int) wp_remote_retrieve_response_code( $response );
	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

	if ( $code < 200 || $code >= 300 ) {
		$message = is_array( $data ) && isset( $data['error']['message'] )
			? (string) $data['error']['message']
			: sprintf( /* translators: codice HTTP */ __( 'Stripe ha risposto con il codice %d.', 'crescendo' ), $code );

		return new WP_Error( 'crescendo_stripe_api', $message, array( 'status' => $code ) );
	}

	return is_array( $data ) ? $data : array();
}

/**
 * Verifica l'account collegato.
 *
 * @return array<string, mixed>
 */
function crescendo_stripe_verifica(): array {
	if ( ! crescendo_stripe_configurato() ) {
		return array(
			'ok'        => false,
			'messaggio' => __( 'Inserisci almeno la chiave pubblica e la chiave segreta.', 'crescendo' ),
		);
	}

	$account = crescendo_stripe_api( 'GET', '/v1/account' );

	if ( is_wp_error( $account ) ) {
		return array(
			'ok'        => false,
			'messaggio' => $account->get_error_message(),
		);
	}

	return array(
		'ok'        => true,
		'messaggio' => __( 'Connessione riuscita.', 'crescendo' ),
		'account'   => (string) ( $account['id'] ?? '' ),
		'paese'     => (string) ( $account['country'] ?? '' ),
		'incassi'   => ! empty( $account['charges_enabled'] ),
		'modo'      => crescendo_pagamenti_modo(),
		'verificato' => time(),
	);
}

add_action(
	'admin_init',
	static function (): void {
		register_setting(
			'crescendo_pagamenti_group',
			CRESCENDO_PAGAMENTI_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'crescendo_sanitize_pagamenti',
				'default'           => crescendo_pagamenti_defaults(),
			)
		);
	}
);

/**
 * Sanitizza le chiavi: le chiavi segrete vuote restano quelle salvate.
 *
 * @param mixed $input Valore del form.
 * @return array<string, mixed>
 */
function crescendo_sanitize_pagamenti( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$old   = crescendo_pagamenti();
	$clean = $old;

	$clean['test_mode'] = ! empty( $input['test_mode'] );

	$campi = array(
		'pk_test'    => 'pk_test_',
		'sk_test'    => 'sk_test_',
		'whsec_test' => 'whsec_',
		'pk_live'    => 'pk_live_',
		'sk_live'    => 'sk_live_',
		'whsec_live' => 'whsec_',
	);

	foreach ( $campi as $campo => $prefisso ) {
		if ( ! empty( $input[ $campo . '_svuota' ] ) ) {
			$clean[ $campo ] = '';
			continue;
		}

		$valore = trim( (string) ( $input[ $campo ] ?? '' ) );

		if ( '' === $valore ) {
			continue;
		}

		if ( 0 !== strpos( $valore, $prefisso ) ) {
			add_settings_error(
				'crescendo_pagamenti',
				'crescendo_chiave_' . $campo,
				sprintf(
					/* translators: nome del campo */
					__( 'La chiave “%s” non sembra corretta: deve iniziare con %s.', 'crescendo' ),
					$campo,
					$prefisso
				),
				'error'
			);
			continue;
		}

		$clean[ $campo ] = sanitize_text_field( $valore );
	}

	delete_transient( 'crescendo_stripe_stato' );

	return $clean;
}

/**
 * Verifica manuale dalla bacheca.
 */
add_action(
	'admin_post_crescendo_verifica_stripe',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per questa operazione.', 'crescendo' ) );
		}

		check_admin_referer( 'crescendo_verifica_stripe' );

		set_transient( 'crescendo_stripe_stato', crescendo_stripe_verifica(), 10 * MINUTE_IN_SECONDS );

		wp_safe_redirect( admin_url( 'admin.php?page=crescendo-pagamenti&verificato=1' ) );
		exit;
	}
);

add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page(
			'crescendo',
			__( 'Pagamenti', 'crescendo' ),
			__( 'Pagamenti', 'crescendo' ),
			'manage_options',
			'crescendo-pagamenti',
			'crescendo_render_pagamenti'
		);
	},
	11
);

/**
 * Campo chiave: le segrete non vengono mai stampate nella pagina.
 *
 * @param string $campo   Nome del campo.
 * @param string $label   Etichetta.
 * @param bool   $segreto Se è una chiave segreta.
 */
function crescendo_campo_chiave( string $campo, string $label, bool $segreto ): void {
	$valori = crescendo_pagamenti();
	$valore = (string) ( $valori[ $campo ] ?? '' );
	?>
	<tr>
		<th scope="row"><label for="crescendo-<?php echo esc_attr( $campo ); ?>"><?php echo esc_html( $label ); ?></label></th>
		<td>
			<?php if ( $segreto ) : ?>
				<input
					type="password"
					id="crescendo-<?php echo esc_attr( $campo ); ?>"
					name="crescendo_pagamenti[<?php echo esc_attr( $campo ); ?>]"
					value=""
					class="regular-text"
					autocomplete="new-password"
					placeholder="<?php echo esc_attr( '' !== $valore ? '•••• ' . substr( $valore, -4 ) : '' ); ?>"
				/>
				<?php if ( '' !== $valore ) : ?>
					<label style="margin-left:12px;">
						<input type="checkbox" name="crescendo_pagamenti[<?php echo esc_attr( $campo ); ?>_svuota]" value="1" />
						<?php esc_html_e( 'Rimuovi', 'crescendo' ); ?>
					</label>
				<?php endif; ?>
			<?php else : ?>
				<input
					type="text"
					id="crescendo-<?php echo esc_attr( $campo ); ?>"
					name="crescendo_pagamenti[<?php echo esc_attr( $campo ); ?>]"
					value="<?php echo esc_attr( $valore ); ?>"
					class="regular-text"
					autocomplete="off"
				/>
			<?php endif; ?>
			<?php if ( $segreto && '' !== $valore ) : ?>
				<p class="description"><?php esc_html_e( 'Lascia vuoto per mantenere la chiave salvata.', 'crescendo' ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
	<?php
}

/**
 * Pagina Crescendo → Pagamenti.
 */
function crescendo_render_pagamenti(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$stato = get_transient( 'crescendo_stripe_stato' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Pagamenti', 'crescendo' ); ?></h1>

		<?php settings_errors( 'crescendo_pagamenti' ); ?>

		<?php if ( is_array( $stato ) ) : ?>
			<div class="notice <?php echo ! empty( $stato['ok'] ) ? 'notice-success' : 'notice-error'; ?> inline">
				<p>
					<strong><?php echo esc_html( (string) ( $stato['messaggio'] ?? '' ) ); ?></strong>
					<?php if ( ! empty( $stato['account'] ) ) : ?>
						<br /><?php echo esc_html( sprintf( 'Account %s (%s) — modalità %s', $stato['account'], $stato['paese'], $stato['modo'] ) ); ?>
						<br /><?php echo esc_html( ! empty( $stato['incassi'] ) ? 'Pagamenti abilitati.' : 'Pagamenti non ancora abilitati: completa la verifica dell’account in Stripe.' ); ?>
					<?php endif; ?>
				</p>
			</div>
		<?php endif; ?>

		<p>
			<?php esc_html_e( 'Crescendo usa Stripe Checkout: i dati della carta vengono inseriti su Stripe, non sul sito.', 'crescendo' ); ?>
		</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'crescendo_pagamenti_group' ); ?>

			<h2><?php esc_html_e( 'Modalità', 'crescendo' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Ambiente', 'crescendo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="crescendo_pagamenti[test_mode]" value="1" <?php checked( ! empty( crescendo_pagamenti()['test_mode'] ) ); ?> />
							<?php esc_html_e( 'Usa la modalità test (nessun pagamento reale)', 'crescendo' ); ?>
						</label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Chiavi di test', 'crescendo' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php
				crescendo_campo_chiave( 'pk_test', __( 'Chiave pubblica (pk_test_…)', 'crescendo' ), false );
				crescendo_campo_chiave( 'sk_test', __( 'Chiave segreta (sk_test_…)', 'crescendo' ), true );
				crescendo_campo_chiave( 'whsec_test', __( 'Webhook secret di test (whsec_…)', 'crescendo' ), true );
				?>
			</table>

			<h2><?php esc_html_e( 'Chiavi live', 'crescendo' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Da compilare solo quando il sito è pronto a incassare davvero.', 'crescendo' ); ?></p>
			<table class="form-table" role="presentation">
				<?php
				crescendo_campo_chiave( 'pk_live', __( 'Chiave pubblica (pk_live_…)', 'crescendo' ), false );
				crescendo_campo_chiave( 'sk_live', __( 'Chiave segreta (sk_live_…)', 'crescendo' ), true );
				crescendo_campo_chiave( 'whsec_live', __( 'Webhook secret live (whsec_…)', 'crescendo' ), true );
				?>
			</table>

			<?php submit_button(); ?>
		</form>

		<?php if ( crescendo_stripe_configurato() ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="crescendo_verifica_stripe" />
				<?php wp_nonce_field( 'crescendo_verifica_stripe' ); ?>
				<?php submit_button( __( 'Verifica connessione con Stripe', 'crescendo' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>

		<hr />

		<h2><?php esc_html_e( 'Dove trovare le chiavi', 'crescendo' ); ?></h2>
		<ol>
			<li><?php esc_html_e( 'Apri dashboard.stripe.com e attiva “Modalità test” in alto a destra.', 'crescendo' ); ?></li>
			<li>
				<?php
				printf(
					/* translators: link */
					esc_html__( 'Vai su %s.', 'crescendo' ),
					'<a href="https://dashboard.stripe.com/test/apikeys" target="_blank" rel="noopener">Sviluppatori → Chiavi API</a>'
				);
				?>
			</li>
			<li><?php esc_html_e( 'Copia “Chiave pubblicabile” (pk_test_…) e “Chiave segreta” (sk_test_…, con “Reveal test key”).', 'crescendo' ); ?></li>
			<li><?php esc_html_e( 'Incollale qui sopra e salva: la chiave segreta non viene mai mostrata nella pagina.', 'crescendo' ); ?></li>
			<li><?php esc_html_e( 'Il webhook si configura dopo aver creato il primo pagamento; per i test locali basta la verifica della sessione al ritorno.', 'crescendo' ); ?></li>
		</ol>
	</div>
	<?php
}
