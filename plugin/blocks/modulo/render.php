<?php
/**
 * Render del modulo di iscrizione.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_modulo_id = absint( $attributes['id'] ?? 0 );

if ( 0 === $crescendo_modulo_id && is_singular( CRESCENDO_MODULO_CPT ) ) {
	$crescendo_modulo_id = (int) get_queried_object_id();
}

if ( 0 === $crescendo_modulo_id && CRESCENDO_MODULO_CPT === get_post_type() ) {
	$crescendo_modulo_id = (int) get_the_ID();
}

$crescendo_modulo_post = $crescendo_modulo_id > 0 ? get_post( $crescendo_modulo_id ) : null;

if (
	! $crescendo_modulo_post
	|| CRESCENDO_MODULO_CPT !== $crescendo_modulo_post->post_type
	|| 'trash' === $crescendo_modulo_post->post_status
	|| ( 'publish' !== $crescendo_modulo_post->post_status && ! current_user_can( 'read_post', $crescendo_modulo_id ) )
) {
	if ( current_user_can( 'edit_posts' ) ) {
		echo '<p class="crescendo-modulo__placeholder">' . esc_html__( 'Scegli un modulo pubblicato dal pannello del blocco per mostrarlo qui.', 'crescendo' ) . '</p>';
	}

	return;
}

$crescendo_campi      = crescendo_modulo_campi( $crescendo_modulo_id );
$crescendo_settings   = crescendo_modulo_impostazioni( $crescendo_modulo_id );
$crescendo_ritorno = get_permalink();

if ( ! $crescendo_ritorno ) {
	$crescendo_ritorno = get_permalink( $crescendo_modulo_id );
}

if ( ! $crescendo_ritorno ) {
	$crescendo_ritorno = home_url( '/' );
}

$crescendo_ritorno = remove_query_arg( array( 'modulo_esito', 'modulo_token' ), (string) $crescendo_ritorno );
$crescendo_esito      = isset( $_GET['modulo_esito'] ) ? sanitize_key( wp_unslash( (string) $_GET['modulo_esito'] ) ) : '';
$crescendo_token      = isset( $_GET['modulo_token'] ) ? sanitize_key( wp_unslash( (string) $_GET['modulo_token'] ) ) : '';
$crescendo_errori     = array();
$crescendo_valori     = array();
$crescendo_generale   = '';

if ( 'errore' === $crescendo_esito && '' !== $crescendo_token ) {
	$crescendo_dati = get_transient( 'crescendo_modulo_err_' . $crescendo_token );

	if ( is_array( $crescendo_dati ) ) {
		$crescendo_errori   = is_array( $crescendo_dati['errori'] ?? null ) ? $crescendo_dati['errori'] : array();
		$crescendo_valori   = is_array( $crescendo_dati['valori'] ?? null ) ? $crescendo_dati['valori'] : array();
		$crescendo_generale = (string) ( $crescendo_dati['generale'] ?? '' );
		delete_transient( 'crescendo_modulo_err_' . $crescendo_token );
	}
}

$crescendo_quota            = (float) ( $crescendo_settings['quota'] ?? 0 );
$crescendo_sessione_esito   = '';
$crescendo_pagato           = false;
$crescendo_importo_pagato   = 0;

if ( 'ok' === $crescendo_esito && ! empty( $_GET['session_id'] ) ) {
	$crescendo_sessione_id = sanitize_text_field( wp_unslash( (string) $_GET['session_id'] ) );
	$crescendo_sessione    = preg_match( '/^cs_(test|live)_[A-Za-z0-9]+$/', $crescendo_sessione_id )
		? crescendo_stripe_api( 'GET', '/v1/checkout/sessions/' . rawurlencode( $crescendo_sessione_id ) )
		: new WP_Error( 'crescendo_sessione', __( 'Sessione non valida.', 'crescendo' ) );

	if ( is_wp_error( $crescendo_sessione ) ) {
		$crescendo_sessione_esito = 'errore';
	} elseif ( 'paid' === (string) ( $crescendo_sessione['payment_status'] ?? '' ) ) {
		$crescendo_iscrizione = absint( $crescendo_sessione['metadata']['iscrizione_id'] ?? 0 );

		if ( 0 === $crescendo_iscrizione ) {
			$crescendo_iscrizione = crescendo_iscrizione_da_sessione( $crescendo_sessione_id );
		}

		if ( $crescendo_iscrizione > 0 ) {
			crescendo_iscrizione_marca_pagata( $crescendo_iscrizione, $crescendo_sessione );
		}

		$crescendo_pagato         = true;
		$crescendo_importo_pagato = (int) ( $crescendo_sessione['amount_total'] ?? 0 );
	} else {
		$crescendo_sessione_esito = 'attesa';
	}
}

$crescendo_invio = (string) $crescendo_settings['invio'];

$crescendo_ha_obbligatori = false;

foreach ( $crescendo_campi as $crescendo_campo ) {
	if ( ! empty( $crescendo_campo['required'] ) ) {
		$crescendo_ha_obbligatori = true;
		break;
	}
}

$crescendo_wrapper = get_block_wrapper_attributes(
	array(
		'class' => 'wp-block-crescendo-modulo crescendo-modulo',
		'id'    => 'crescendo-modulo-' . $crescendo_modulo_id,
	)
);
?>
<section <?php echo $crescendo_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
	<div class="crescendo-modulo__card">
		<?php if ( 'ok' === $crescendo_esito && '' === $crescendo_sessione_esito ) : ?>
			<div class="crescendo-modulo__alert is-ok" role="status">
				<svg class="crescendo-modulo__alert-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">
					<path fill="currentColor" d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm4.7 7.7-5.4 5.4a1 1 0 0 1-1.4 0L7.3 12.5l1.4-1.4 1.9 1.9 4.7-4.7 1.4 1.4z"/>
				</svg>
				<div>
					<?php echo nl2br( esc_html( (string) $crescendo_settings['messaggio'] ) ); ?>
					<?php if ( $crescendo_pagato && $crescendo_importo_pagato > 0 ) : ?>
						<p class="crescendo-modulo__quota-ok">
							<?php
							printf(
								/* translators: importo */
								esc_html__( 'Pagamento di %s ricevuto.', 'crescendo' ),
								esc_html( crescendo_donazione_importo( $crescendo_importo_pagato ) )
							);
							?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		<?php elseif ( 'attesa' === $crescendo_sessione_esito ) : ?>
			<div class="crescendo-modulo__alert is-ok" role="status">
				<?php esc_html_e( 'Il pagamento è in elaborazione. Se hai appena pagato, aggiorna tra poco questa pagina.', 'crescendo' ); ?>
			</div>
		<?php elseif ( 'errore' === $crescendo_sessione_esito ) : ?>
			<div class="crescendo-modulo__alert is-error" role="alert">
				<?php esc_html_e( 'Non riusciamo a verificare il pagamento. Se hai pagato, scrivici e controlliamo noi.', 'crescendo' ); ?>
			</div>
		<?php elseif ( ! empty( $crescendo_settings['chiuso'] ) || crescendo_modulo_pieno( $crescendo_modulo_id ) ) : ?>
			<div class="crescendo-modulo__alert is-closed">
				<div>
					<p class="crescendo-modulo__alert-title"><?php esc_html_e( 'Iscrizioni chiuse', 'crescendo' ); ?></p>
					<p class="crescendo-modulo__alert-text">
						<?php
						if ( crescendo_modulo_pieno( $crescendo_modulo_id ) ) {
							printf(
								esc_html__( 'Iscrizioni chiuse: raggiunto il numero massimo di %d partecipanti.', 'crescendo' ),
								(int) ( $crescendo_settings['limite'] ?? 0 )
							);
						} else {
							echo nl2br( esc_html( (string) $crescendo_settings['messaggio_chiuso'] ) );
						}
						?>
					</p>
				</div>
			</div>
		<?php elseif ( ! $crescendo_campi ) : ?>
			<p class="crescendo-modulo__empty"><?php esc_html_e( 'Le iscrizioni non sono ancora aperte.', 'crescendo' ); ?></p>
		<?php else : ?>
			<?php if ( 'annullato' === $crescendo_esito ) : ?>
				<div class="crescendo-modulo__alert is-closed" role="status">
					<?php esc_html_e( 'Pagamento annullato: l’iscrizione non è confermata. Puoi ricompilare il modulo per riprovare.', 'crescendo' ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $crescendo_quota > 0 && ! crescendo_stripe_configurato() ) : ?>
				<div class="crescendo-modulo__alert is-closed">
					<?php esc_html_e( 'I pagamenti non sono ancora attivi. Riprova più tardi.', 'crescendo' ); ?>
				</div>
			<?php else : ?>
			<?php if ( '' !== $crescendo_generale || $crescendo_errori ) : ?>
				<div class="crescendo-modulo__alert is-error" role="alert">
					<div>
						<p class="crescendo-modulo__alert-title">
							<?php
							if ( '' !== $crescendo_generale ) {
								echo esc_html( $crescendo_generale );
							} else {
								esc_html_e( 'Controlla i campi evidenziati e invia di nuovo.', 'crescendo' );
							}
							?>
						</p>

						<?php if ( $crescendo_errori ) : ?>
							<ul class="crescendo-modulo__error-list">
								<?php foreach ( $crescendo_errori as $crescendo_key_errore => $crescendo_messaggio ) : ?>
									<li>
										<a href="#crescendo-modulo-<?php echo esc_attr( (string) $crescendo_modulo_id ); ?>-<?php echo esc_attr( sanitize_key( (string) $crescendo_key_errore ) ); ?>">
											<?php echo esc_html( (string) $crescendo_messaggio ); ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( $crescendo_quota > 0 ) : ?>
				<p class="crescendo-modulo__quota">
					<?php
					printf(
						/* translators: importo */
						esc_html__( 'Quota di partecipazione: %s. Dopo l’invio completerai l’iscrizione con il pagamento.', 'crescendo' ),
						'<strong>' . esc_html( crescendo_donazione_importo( (int) round( $crescendo_quota * 100 ) ) ) . '</strong>'
					);
					?>
				</p>
			<?php endif; ?>

			<form class="crescendo-modulo__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" aria-label="<?php echo esc_attr( get_the_title( $crescendo_modulo_id ) ); ?>">
				<input type="hidden" name="action" value="crescendo_modulo_invia">
				<input type="hidden" name="modulo_id" value="<?php echo esc_attr( (string) $crescendo_modulo_id ); ?>">
				<input type="hidden" name="crescendo_ritorno" value="<?php echo esc_url( $crescendo_ritorno ); ?>">
				<input type="hidden" name="crescendo_ts" value="<?php echo esc_attr( (string) time() ); ?>">
				<?php wp_nonce_field( 'crescendo_modulo_invia_' . $crescendo_modulo_id, '_crescendo_nonce' ); ?>

				<div class="crescendo-modulo__hp" aria-hidden="true">
					<label><?php esc_html_e( 'Non compilare questo campo', 'crescendo' ); ?><input type="text" name="crescendo_sito" value="" tabindex="-1" autocomplete="off"></label>
				</div>

				<div class="crescendo-modulo__grid">
					<?php foreach ( $crescendo_campi as $crescendo_campo ) : ?>
						<?php
						$crescendo_key      = (string) $crescendo_campo['key'];
						$crescendo_tipo     = (string) $crescendo_campo['type'];
						$crescendo_label    = (string) $crescendo_campo['label'];
						$crescendo_id       = 'crescendo-modulo-' . $crescendo_modulo_id . '-' . $crescendo_key;
						$crescendo_errore   = (string) ( $crescendo_errori[ $crescendo_key ] ?? '' );
						$crescendo_valore   = (string) ( $crescendo_valori[ $crescendo_key ] ?? '' );
						$crescendo_aiuto    = (string) $crescendo_campo['help'];
						$crescendo_required = ! empty( $crescendo_campo['required'] );
						$crescendo_descr    = array();

						if ( '' !== $crescendo_aiuto ) {
							$crescendo_descr[] = $crescendo_id . '-help';
						}

						if ( '' !== $crescendo_errore ) {
							$crescendo_descr[] = $crescendo_id . '-error';
						}

						if ( 'file' === $crescendo_tipo ) {
							$crescendo_descr[] = $crescendo_id . '-help';
							$crescendo_descr   = array_values( array_unique( $crescendo_descr ) );
						}
						?>
						<div class="crescendo-modulo__field is-<?php echo esc_attr( (string) $crescendo_campo['width'] ); ?><?php echo '' !== $crescendo_errore ? ' has-error' : ''; ?>">
							<?php if ( in_array( $crescendo_tipo, array( 'checkbox', 'privacy' ), true ) ) : ?>
								<label class="crescendo-modulo__check" for="<?php echo esc_attr( $crescendo_id ); ?>">
									<input
										type="checkbox"
										id="<?php echo esc_attr( $crescendo_id ); ?>"
										name="campi[<?php echo esc_attr( $crescendo_key ); ?>]"
										value="1"
										<?php checked( '1', $crescendo_valore ); ?>
										<?php echo $crescendo_required || 'privacy' === $crescendo_tipo ? 'required' : ''; ?>
										<?php echo '' !== $crescendo_errore ? 'aria-invalid="true"' : ''; ?>
										<?php echo $crescendo_descr ? 'aria-describedby="' . esc_attr( implode( ' ', $crescendo_descr ) ) . '"' : ''; ?>
									>
									<span>
										<?php echo esc_html( $crescendo_label ); ?>
										<?php if ( 'privacy' === $crescendo_tipo ) : ?>
											<?php $crescendo_privacy_url = get_privacy_policy_url(); ?>
											<?php if ( '' !== $crescendo_privacy_url ) : ?>
												<a href="<?php echo esc_url( $crescendo_privacy_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Informativa privacy', 'crescendo' ); ?></a>
											<?php endif; ?>
										<?php endif; ?>
										<?php if ( $crescendo_required ) : ?>
											<span class="crescendo-modulo__req" aria-hidden="true">*</span>
										<?php endif; ?>
									</span>
								</label>
							<?php elseif ( 'radio' === $crescendo_tipo ) : ?>
								<fieldset
									class="crescendo-modulo__fieldset"
									id="<?php echo esc_attr( $crescendo_id ); ?>"
									tabindex="-1"
									<?php echo '' !== $crescendo_errore ? 'aria-invalid="true"' : ''; ?>
									<?php echo $crescendo_descr ? 'aria-describedby="' . esc_attr( implode( ' ', $crescendo_descr ) ) . '"' : ''; ?>
								>
									<legend class="crescendo-modulo__label">
										<?php echo esc_html( $crescendo_label ); ?>
										<?php if ( $crescendo_required ) : ?>
											<span class="crescendo-modulo__req" aria-hidden="true">*</span>
										<?php endif; ?>
									</legend>
									<div class="crescendo-modulo__choices">
										<?php foreach ( $crescendo_campo['options'] as $crescendo_option ) : ?>
											<label class="crescendo-modulo__choice">
												<input
													type="radio"
													name="campi[<?php echo esc_attr( $crescendo_key ); ?>]"
													value="<?php echo esc_attr( (string) $crescendo_option ); ?>"
													<?php checked( $crescendo_valore, (string) $crescendo_option ); ?>
													<?php echo $crescendo_required ? 'required' : ''; ?>
												>
												<span><?php echo esc_html( (string) $crescendo_option ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								</fieldset>
							<?php else : ?>
								<label class="crescendo-modulo__label" for="<?php echo esc_attr( $crescendo_id ); ?>">
									<?php echo esc_html( $crescendo_label ); ?>
									<?php if ( $crescendo_required ) : ?>
										<span class="crescendo-modulo__req" aria-hidden="true">*</span>
									<?php endif; ?>
								</label>

								<?php if ( 'textarea' === $crescendo_tipo ) : ?>
									<textarea
										class="crescendo-modulo__input"
										id="<?php echo esc_attr( $crescendo_id ); ?>"
										name="campi[<?php echo esc_attr( $crescendo_key ); ?>]"
										rows="4"
										<?php echo '' !== (string) $crescendo_campo['placeholder'] ? 'placeholder="' . esc_attr( (string) $crescendo_campo['placeholder'] ) . '"' : ''; ?>
										<?php echo $crescendo_required ? 'required' : ''; ?>
										<?php echo '' !== $crescendo_errore ? 'aria-invalid="true"' : ''; ?>
										<?php echo $crescendo_descr ? 'aria-describedby="' . esc_attr( implode( ' ', $crescendo_descr ) ) . '"' : ''; ?>
									><?php echo esc_textarea( $crescendo_valore ); ?></textarea>
								<?php elseif ( 'select' === $crescendo_tipo ) : ?>
									<select
										class="crescendo-modulo__input"
										id="<?php echo esc_attr( $crescendo_id ); ?>"
										name="campi[<?php echo esc_attr( $crescendo_key ); ?>]"
										<?php echo $crescendo_required ? 'required' : ''; ?>
										<?php echo '' !== $crescendo_errore ? 'aria-invalid="true"' : ''; ?>
										<?php echo $crescendo_descr ? 'aria-describedby="' . esc_attr( implode( ' ', $crescendo_descr ) ) . '"' : ''; ?>
									>
										<option value=""><?php esc_html_e( 'Seleziona…', 'crescendo' ); ?></option>
										<?php foreach ( $crescendo_campo['options'] as $crescendo_option ) : ?>
											<option value="<?php echo esc_attr( (string) $crescendo_option ); ?>" <?php selected( $crescendo_valore, (string) $crescendo_option ); ?>><?php echo esc_html( (string) $crescendo_option ); ?></option>
										<?php endforeach; ?>
									</select>
								<?php elseif ( 'file' === $crescendo_tipo ) : ?>
									<input
										class="crescendo-modulo__file"
										type="file"
										id="<?php echo esc_attr( $crescendo_id ); ?>"
										name="crescendo_file_<?php echo esc_attr( $crescendo_key ); ?>"
										accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/jpeg,image/png,image/webp"
										<?php echo $crescendo_required ? 'required' : ''; ?>
										<?php echo '' !== $crescendo_errore ? 'aria-invalid="true"' : ''; ?>
										<?php echo $crescendo_descr ? 'aria-describedby="' . esc_attr( implode( ' ', $crescendo_descr ) ) . '"' : ''; ?>
									>
									<p class="crescendo-modulo__help" id="<?php echo esc_attr( $crescendo_id ); ?>-help">
										<?php
										esc_html_e( 'PDF o immagine (JPG, PNG, WebP), massimo 5 MB.', 'crescendo' );

										if ( '' !== $crescendo_aiuto ) {
											echo ' ' . esc_html( $crescendo_aiuto );
										}
										?>
									</p>
								<?php else : ?>
									<?php
									$crescendo_autocomplete = '';

									if ( 'email' === $crescendo_tipo ) {
										$crescendo_autocomplete = 'email';
									} elseif ( 'tel' === $crescendo_tipo ) {
										$crescendo_autocomplete = 'tel';
									} elseif ( 'date' === $crescendo_tipo ) {
										$crescendo_autocomplete = 'bday';
									} elseif ( 'text' === $crescendo_tipo ) {
										if ( false !== strpos( strtolower( $crescendo_label ), 'cognome' ) ) {
											$crescendo_autocomplete = 'family-name';
										} elseif ( false !== strpos( strtolower( $crescendo_label ), 'nome' ) ) {
											$crescendo_autocomplete = 'given-name';
										}
									}
									?>
									<input
										class="crescendo-modulo__input"
										type="<?php echo esc_attr( in_array( $crescendo_tipo, array( 'email', 'tel', 'number', 'date' ), true ) ? $crescendo_tipo : 'text' ); ?>"
										id="<?php echo esc_attr( $crescendo_id ); ?>"
										name="campi[<?php echo esc_attr( $crescendo_key ); ?>]"
										value="<?php echo esc_attr( $crescendo_valore ); ?>"
										<?php echo '' !== (string) $crescendo_campo['placeholder'] ? 'placeholder="' . esc_attr( (string) $crescendo_campo['placeholder'] ) . '"' : ''; ?>
										<?php echo '' !== $crescendo_autocomplete ? 'autocomplete="' . esc_attr( $crescendo_autocomplete ) . '"' : ''; ?>
										<?php echo $crescendo_required ? 'required' : ''; ?>
										<?php echo '' !== $crescendo_errore ? 'aria-invalid="true"' : ''; ?>
										<?php echo $crescendo_descr ? 'aria-describedby="' . esc_attr( implode( ' ', $crescendo_descr ) ) . '"' : ''; ?>
									>
								<?php endif; ?>
							<?php endif; ?>

							<?php if ( '' !== $crescendo_aiuto && 'file' !== $crescendo_tipo ) : ?>
								<p class="crescendo-modulo__help" id="<?php echo esc_attr( $crescendo_id ); ?>-help"><?php echo esc_html( $crescendo_aiuto ); ?></p>
							<?php endif; ?>

							<?php if ( '' !== $crescendo_errore ) : ?>
								<p class="crescendo-modulo__error" id="<?php echo esc_attr( $crescendo_id ); ?>-error"><?php echo esc_html( $crescendo_errore ); ?></p>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="crescendo-modulo__footer">
					<?php if ( $crescendo_ha_obbligatori ) : ?>
						<p class="crescendo-modulo__note"><?php esc_html_e( 'I campi contrassegnati con * sono obbligatori.', 'crescendo' ); ?></p>
					<?php endif; ?>

					<button class="crescendo-modulo__submit" type="submit"><?php echo esc_html( $crescendo_invio ); ?></button>
				</div>
			</form>
			<?php endif; ?>
		<?php endif; ?>
	</div>
</section>
