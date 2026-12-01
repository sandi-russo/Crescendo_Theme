<?php
/**
 * Modulo di donazione con Stripe Checkout.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_importi = array();

foreach ( explode( ',', (string) ( $attributes['importi'] ?? '5,10,20,50' ) ) as $crescendo_importo ) {
	$crescendo_importo = trim( $crescendo_importo );

	if ( ctype_digit( $crescendo_importo ) && (int) $crescendo_importo > 0 ) {
		$crescendo_importi[] = (int) $crescendo_importo;
	}
}

$crescendo_importi = array_values( array_unique( $crescendo_importi ) );
$crescendo_libero  = ! isset( $attributes['importoLibero'] ) || ! empty( $attributes['importoLibero'] );
$crescendo_default = (string) ( $attributes['importoDefault'] ?? '20' );
$crescendo_nota    = trim( (string) ( $attributes['nota'] ?? '' ) );

if ( ! $crescendo_importi && ! $crescendo_libero ) {
	return;
}

$crescendo_stato   = isset( $_GET['donazione'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['donazione'] ) ) : '';
$crescendo_esito   = null;
$crescendo_errori  = array();
$crescendo_valori   = array(
	'importo'        => '',
	'importo_libero' => '',
	'nome'           => '',
	'email'          => '',
);

if ( 'ok' === $crescendo_stato && ! empty( $_GET['session_id'] ) ) {
	$crescendo_sessione_id = sanitize_text_field( wp_unslash( (string) $_GET['session_id'] ) );
	$crescendo_sessione    = preg_match( '/^cs_(test|live)_[A-Za-z0-9]+$/', $crescendo_sessione_id )
		? crescendo_stripe_api( 'GET', '/v1/checkout/sessions/' . rawurlencode( $crescendo_sessione_id ) )
		: new WP_Error( 'crescendo_sessione', __( 'Sessione non valida.', 'crescendo' ) );

	if ( is_wp_error( $crescendo_sessione ) ) {
		$crescendo_esito = array(
			'tipo'  => 'errore',
			'testo' => __( 'Non riusciamo a verificare il pagamento. Se hai donato, scrivici e controlliamo noi.', 'crescendo' ),
		);
	} else {
		$crescendo_donazione_id = absint( $crescendo_sessione['metadata']['donazione_id'] ?? 0 );

		if ( 0 === $crescendo_donazione_id ) {
			$crescendo_donazione_id = crescendo_donazione_da_sessione( $crescendo_sessione_id );
		}

		if ( 'paid' === (string) ( $crescendo_sessione['payment_status'] ?? '' ) ) {
			if ( $crescendo_donazione_id > 0 ) {
				crescendo_donazione_marca_pagata( $crescendo_donazione_id, $crescendo_sessione );
			}

			$crescendo_esito = array(
				'tipo'    => 'ok',
				'importo' => (int) ( $crescendo_sessione['amount_total'] ?? 0 ),
			);
		} else {
			$crescendo_esito = array(
				'tipo'  => 'attesa',
				'testo' => __( 'Il pagamento è in elaborazione. Se hai appena pagato, aggiorna tra poco questa pagina.', 'crescendo' ),
			);
		}
	}
} elseif ( 'annullata' === $crescendo_stato ) {
	$crescendo_esito = array(
		'tipo'  => 'annullata',
		'testo' => __( 'Pagamento annullato: non è stato addebitato nulla.', 'crescendo' ),
	);
} elseif ( 'errore' === $crescendo_stato ) {
	$crescendo_token = isset( $_GET['t'] ) ? substr( sanitize_text_field( wp_unslash( (string) $_GET['t'] ) ), 0, 40 ) : '';
	$crescendo_dati  = '' !== $crescendo_token ? get_transient( 'crescendo_don_err_' . $crescendo_token ) : false;

	if ( is_array( $crescendo_dati ) ) {
		$crescendo_errori = (array) ( $crescendo_dati['errori'] ?? array() );
		$crescendo_valori = wp_parse_args( (array) ( $crescendo_dati['valori'] ?? array() ), $crescendo_valori );
		delete_transient( 'crescendo_don_err_' . $crescendo_token );
	} else {
		$crescendo_errori['generale'] = __( 'Non è stato possibile completare la donazione. Riprova.', 'crescendo' );
	}
}

$crescendo_scelto = (string) $crescendo_valori['importo'];

if ( '' === $crescendo_scelto ) {
	$crescendo_scelto = in_array( (int) $crescendo_default, $crescendo_importi, true ) ? $crescendo_default : (string) ( $crescendo_importi[0] ?? 'altro' );
}

$crescendo_pagina_id = (int) get_the_ID();
$crescendo_pagina    = $crescendo_pagina_id > 0 ? (string) get_permalink( $crescendo_pagina_id ) : '';
$crescendo_pagina    = '' !== $crescendo_pagina ? $crescendo_pagina : home_url( '/' );
$crescendo_token     = wp_generate_password( 20, false, false );
?>
<section <?php echo get_block_wrapper_attributes( array( 'class' => 'wp-block-crescendo-donazione crescendo-donazione' ) ); ?> id="dona">
	<div class="crescendo-donazione__card">
		<?php if ( is_array( $crescendo_esito ) && 'ok' === $crescendo_esito['tipo'] ) : ?>
			<div class="crescendo-donazione__esito is-ok" role="status">
				<h3 class="crescendo-donazione__esito-title"><?php esc_html_e( 'Grazie di cuore!', 'crescendo' ); ?></h3>
				<p>
					<?php
					if ( ! empty( $crescendo_esito['importo'] ) ) {
						printf(
							/* translators: importo */
							esc_html__( 'La donazione di %s è andata a buon fine. Ti abbiamo inviato una conferma via email.', 'crescendo' ),
							esc_html( crescendo_donazione_importo( (int) $crescendo_esito['importo'] ) )
						);
					} else {
						esc_html_e( 'La donazione è andata a buon fine. Ti abbiamo inviato una conferma via email.', 'crescendo' );
					}
					?>
				</p>
				<p>
					<a href="<?php echo esc_url( $crescendo_pagina ); ?>"><?php esc_html_e( 'Fai un’altra donazione', 'crescendo' ); ?></a>
				</p>
			</div>
		<?php else : ?>
			<?php if ( is_array( $crescendo_esito ) ) : ?>
				<div class="crescendo-donazione__alert <?php echo 'annullata' === $crescendo_esito['tipo'] ? 'is-neutral' : 'is-error'; ?>" role="status">
					<p><?php echo esc_html( (string) $crescendo_esito['testo'] ); ?></p>
				</div>
			<?php endif; ?>

			<?php if ( ! crescendo_stripe_configurato() ) : ?>
				<div class="crescendo-donazione__alert is-neutral">
					<p>
						<?php esc_html_e( 'Le donazioni online non sono ancora attive. Puoi sostenerci con il 5×1000 oppure scriverci.', 'crescendo' ); ?>
						<?php if ( current_user_can( 'manage_options' ) ) : ?>
							<br /><a href="<?php echo esc_url( admin_url( 'admin.php?page=crescendo-pagamenti' ) ); ?>"><?php esc_html_e( 'Configura Stripe', 'crescendo' ); ?></a>
						<?php endif; ?>
					</p>
				</div>
			<?php else : ?>
				<?php if ( $crescendo_errori ) : ?>
					<div class="crescendo-donazione__alert is-error" role="alert">
						<ul>
							<?php foreach ( $crescendo_errori as $crescendo_errore ) : ?>
								<li><?php echo esc_html( (string) $crescendo_errore ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<form class="crescendo-donazione__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="crescendo_donazione" />
					<input type="hidden" name="pagina" value="<?php echo esc_attr( (string) $crescendo_pagina_id ); ?>" />
					<input type="hidden" name="t" value="<?php echo esc_attr( $crescendo_token ); ?>" />
					<?php wp_nonce_field( 'crescendo_donazione', 'crescendo_donazione_nonce' ); ?>

					<fieldset class="crescendo-donazione__amounts">
						<legend class="crescendo-donazione__legend"><?php esc_html_e( 'Importo', 'crescendo' ); ?></legend>

						<div class="crescendo-donazione__pills">
							<?php foreach ( $crescendo_importi as $crescendo_importo ) : ?>
								<label class="crescendo-donazione__pill">
									<input type="radio" name="importo" value="<?php echo esc_attr( (string) $crescendo_importo ); ?>" <?php checked( $crescendo_scelto, (string) $crescendo_importo ); ?> />
									<span><?php echo esc_html( number_format_i18n( $crescendo_importo ) . ' €' ); ?></span>
								</label>
							<?php endforeach; ?>

							<?php if ( $crescendo_libero ) : ?>
								<label class="crescendo-donazione__pill">
									<input type="radio" name="importo" value="altro" <?php checked( $crescendo_scelto, 'altro' ); ?> />
									<span><?php esc_html_e( 'Altro importo', 'crescendo' ); ?></span>
								</label>
							<?php endif; ?>
						</div>

						<?php if ( $crescendo_libero ) : ?>
							<div class="crescendo-donazione__altro">
								<label class="crescendo-donazione__label" for="crescendo-donazione-libero"><?php esc_html_e( 'Importo in euro', 'crescendo' ); ?></label>
								<input
									class="crescendo-donazione__input"
									type="number"
									id="crescendo-donazione-libero"
									name="importo_libero"
									value="<?php echo esc_attr( (string) $crescendo_valori['importo_libero'] ); ?>"
									min="1"
									max="5000"
									step="0.01"
									inputmode="decimal"
								/>
								<p class="crescendo-donazione__help"><?php esc_html_e( 'Da 1 a 5.000 €.', 'crescendo' ); ?></p>
							</div>
						<?php endif; ?>
					</fieldset>

					<div class="crescendo-donazione__grid">
						<label class="crescendo-donazione__field">
							<span class="crescendo-donazione__label"><?php esc_html_e( 'Nome e cognome', 'crescendo' ); ?></span>
							<input class="crescendo-donazione__input" type="text" name="nome" value="<?php echo esc_attr( (string) $crescendo_valori['nome'] ); ?>" autocomplete="name" required />
						</label>

						<label class="crescendo-donazione__field">
							<span class="crescendo-donazione__label"><?php esc_html_e( 'Email', 'crescendo' ); ?></span>
							<input class="crescendo-donazione__input" type="email" name="email" value="<?php echo esc_attr( (string) $crescendo_valori['email'] ); ?>" autocomplete="email" required />
						</label>
					</div>

					<label class="crescendo-donazione__privacy">
						<input type="checkbox" name="privacy" value="1" required />
						<span>
							<?php esc_html_e( 'Ho letto l’informativa privacy e acconsento al trattamento dei dati per la donazione.', 'crescendo' ); ?>
							<?php $crescendo_privacy_url = get_privacy_policy_url(); ?>
							<?php if ( '' !== $crescendo_privacy_url ) : ?>
								<a href="<?php echo esc_url( $crescendo_privacy_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Informativa privacy', 'crescendo' ); ?></a>
							<?php endif; ?>
						</span>
					</label>

					<button class="crescendo-donazione__submit" type="submit"><?php esc_html_e( 'Dona ora', 'crescendo' ); ?></button>

					<div class="crescendo-donazione__note-row">
						<p class="crescendo-donazione__nota">
							<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 1a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-9a2 2 0 0 0-2-2h-1V6a5 5 0 0 0-5-5zm-3 8V6a3 3 0 1 1 6 0v3H9z"/></svg>
							<?php echo esc_html( '' !== $crescendo_nota ? $crescendo_nota : __( 'Pagamento sicuro', 'crescendo' ) ); ?>
						</p>
						<ul class="crescendo-donazione__circuits" aria-label="<?php esc_attr_e( 'Circuiti accettati', 'crescendo' ); ?>">
							<li>Visa</li>
							<li>Mastercard</li>
							<li>Apple Pay</li>
							<li>Google Pay</li>
						</ul>
					</div>
				</form>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>
