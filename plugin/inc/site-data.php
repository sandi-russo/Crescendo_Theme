<?php
/**
 * Dati dell'associazione: logo, favicon, contatti e social.
 *
 * Un solo posto in bacheca, una sola opzione nel database. Logo e favicon vengono
 * salvati anche nelle impostazioni native di WordPress (custom_logo e site_icon),
 * così restano validi per il blocco Logo del sito e per la favicon del browser.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_SITE_OPTION = 'crescendo_site';

/**
 * Valori di partenza: vuoti. I contenuti li inseriscono i volontari.
 *
 * @return array<string, int|string>
 */
function crescendo_site_defaults(): array {
	return array(
		'logo_id'   => 0,
		'icon_id'   => 0,
		'email'     => '',
		'indirizzo' => '',
		'cf'        => '',
		'intestatario' => '',
		'spotify'   => '',
		'instagram' => '',
		'tiktok'    => '',
		'youtube'   => '',
		'email_donazione_oggetto' => '',
		'email_donazione_testo'   => '',
		'team_ruolo_predefinito'  => 'Membro',
		'iubenda_attivo'          => 1,
		'smtp_attivo'    => 0,
		'smtp_host'      => '',
		'smtp_port'      => 587,
		'smtp_secure'    => 'tls',
		'smtp_user'      => '',
		'smtp_pass'      => '',
		'smtp_from'      => '',
		'smtp_from_name' => '',
	);
}

/**
 * Tutti i dati, con i valori mancanti riempiti dai default.
 *
 * @return array<string, int|string>
 */
function crescendo_site(): array {
	static $data = null;

	if ( is_array( $data ) ) {
		return $data;
	}

	$saved = get_option( CRESCENDO_SITE_OPTION, array() );

	$data = wp_parse_args( is_array( $saved ) ? $saved : array(), crescendo_site_defaults() );

	return $data;
}

/**
 * Etichette dei social gestiti.
 *
 * @return array<string, string>
 */
function crescendo_social_labels(): array {
	return array(
		'instagram' => 'Instagram',
		'tiktok'    => 'TikTok',
		'youtube'   => 'YouTube',
	);
}

add_action(
	'admin_init',
	static function (): void {
		register_setting(
			'crescendo_site_group',
			CRESCENDO_SITE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'crescendo_sanitize_site',
				'default'           => crescendo_site_defaults(),
			)
		);
	}
);

/**
 * Sanitizza i dati e allinea logo/favicon alle impostazioni native.
 *
 * @param mixed $input Valore inviato dal form.
 * @return array<string, int|string>
 */
function crescendo_sanitize_site( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$clean = crescendo_site_defaults();

	$clean['logo_id'] = absint( $input['logo_id'] ?? 0 );
	$clean['icon_id'] = absint( $input['icon_id'] ?? 0 );

	$clean['email']     = sanitize_email( (string) ( $input['email'] ?? '' ) );
	$clean['indirizzo'] = sanitize_text_field( (string) ( $input['indirizzo'] ?? '' ) );
	$clean['cf']           = sanitize_text_field( (string) ( $input['cf'] ?? '' ) );
	$clean['intestatario'] = sanitize_text_field( (string) ( $input['intestatario'] ?? '' ) );
	$clean['spotify']   = esc_url_raw( (string) ( $input['spotify'] ?? '' ) );

	$clean['email_donazione_oggetto'] = sanitize_text_field( (string) ( $input['email_donazione_oggetto'] ?? '' ) );
	$clean['email_donazione_testo']   = sanitize_textarea_field( (string) ( $input['email_donazione_testo'] ?? '' ) );

	$clean['iubenda_attivo'] = empty( $input['iubenda_attivo'] ) ? 0 : 1;

	$clean['team_ruolo_predefinito'] = sanitize_text_field( (string) ( $input['team_ruolo_predefinito'] ?? '' ) );

	if ( '' === $clean['team_ruolo_predefinito'] ) {
		$clean['team_ruolo_predefinito'] = 'Membro';
	}

	$clean['smtp_attivo']    = empty( $input['smtp_attivo'] ) ? 0 : 1;
	$clean['smtp_host']      = sanitize_text_field( (string) ( $input['smtp_host'] ?? '' ) );
	$clean['smtp_port']      = max( 1, min( 65535, absint( $input['smtp_port'] ?? 587 ) ) );
	$clean['smtp_secure']    = in_array( (string) ( $input['smtp_secure'] ?? 'tls' ), array( 'tls', 'ssl', 'none' ), true ) ? (string) $input['smtp_secure'] : 'tls';
	$clean['smtp_user']      = sanitize_text_field( (string) ( $input['smtp_user'] ?? '' ) );
	$clean['smtp_from']      = sanitize_email( (string) ( $input['smtp_from'] ?? '' ) );
	$clean['smtp_from_name'] = sanitize_text_field( (string) ( $input['smtp_from_name'] ?? '' ) );

	$password = (string) ( $input['smtp_pass'] ?? '' );
	$corrente = crescendo_site();

	if ( '' !== $password ) {
		$clean['smtp_pass'] = $password;
	} elseif ( ! empty( $input['smtp_pass_svuota'] ) ) {
		$clean['smtp_pass'] = '';
	} else {
		$clean['smtp_pass'] = (string) ( $corrente['smtp_pass'] ?? '' );
	}

	foreach ( array_keys( crescendo_social_labels() ) as $key ) {
		$clean[ $key ] = esc_url_raw( (string) ( $input[ $key ] ?? '' ) );
	}

	// Logo: impostazione nativa, non una copia.
	if ( $clean['logo_id'] > 0 ) {
		set_theme_mod( 'custom_logo', $clean['logo_id'] );
	} else {
		remove_theme_mod( 'custom_logo' );
	}

	// Favicon: impostazione nativa.
	update_option( 'site_icon', $clean['icon_id'] );

	return $clean;
}

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( 'toplevel_page_crescendo' !== $hook ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_script(
			'crescendo-admin',
			CRESCENDO_PLUGIN_URL . 'assets/admin.js',
			array( 'jquery' ),
			CRESCENDO_VERSION,
			true
		);
	}
);

/**
 * Anteprima di un allegato, dimensione media se disponibile.
 */
function crescendo_preview_src( int $attachment_id ): string {
	$src = wp_get_attachment_image_src( $attachment_id, 'medium' );

	return is_array( $src ) ? (string) $src[0] : '';
}

/**
 * Un blocco immagine con selettore (logo, favicon).
 */
function crescendo_render_image_field( string $key, string $label, int $attachment_id, int $preview_width ): void {
	$option = CRESCENDO_SITE_OPTION;
	?>
	<tr>
		<th scope="row"><?php echo esc_html( $label ); ?></th>
		<td>
			<input type="hidden" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $option . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $attachment_id ); ?>">
			<img id="preview-<?php echo esc_attr( $key ); ?>" src="<?php echo esc_url( crescendo_preview_src( $attachment_id ) ); ?>" alt="" style="max-width:<?php echo esc_attr( (string) $preview_width ); ?>px;height:auto;display:<?php echo $attachment_id > 0 ? 'block' : 'none'; ?>;margin-bottom:8px;">
			<button type="button" class="button crescendo-media-pick" data-target="<?php echo esc_attr( $key ); ?>" data-title="<?php echo esc_attr( $label ); ?>"><?php esc_html_e( 'Scegli', 'crescendo' ); ?></button>
			<button type="button" class="button crescendo-media-clear" data-target="<?php echo esc_attr( $key ); ?>"><?php esc_html_e( 'Rimuovi', 'crescendo' ); ?></button>
		</td>
	</tr>
	<?php
}

/**
 * La sezione: form completo, indipendente dalle altre sezioni future.
 */
function crescendo_render_site_data_section(): void {
	$data   = crescendo_site();
	$option = CRESCENDO_SITE_OPTION;
	?>
	<h2><?php esc_html_e( 'Dati dell\'associazione', 'crescendo' ); ?></h2>
	<p><?php esc_html_e( 'Logo, favicon e recapiti. Sono gli stessi dati che useranno footer e pagina contatti.', 'crescendo' ); ?></p>

	<form method="post" action="options.php">
		<?php settings_fields( 'crescendo_site_group' ); ?>

		<table class="form-table" role="presentation">
			<?php
			crescendo_render_image_field( 'logo_id', __( 'Logo', 'crescendo' ), (int) $data['logo_id'], 180 );
			crescendo_render_image_field( 'icon_id', __( 'Favicon', 'crescendo' ), (int) $data['icon_id'], 64 );
			?>
		</table>

		<h3><?php esc_html_e( 'Eventi', 'crescendo' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Slug delle edizioni', 'crescendo' ); ?></th>
				<td>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=crescendo_rialinea_slug' ), 'crescendo_rialinea_slug' ) ); ?>">
						<?php esc_html_e( 'Rialinea ora', 'crescendo' ); ?>
					</a>
					<p class="description"><?php esc_html_e( 'Dà il nome pulito all’edizione corrente e un suffisso con anno (o anno-mese) alle passate. Serve se una nuova edizione ha preso un suffisso invece del nome pulito.', 'crescendo' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Contatti', 'crescendo' ); ?></h3>
		<table class="form-table" role="presentation">
			<?php
			$fields = array(
				'email'        => array( __( 'E-mail', 'crescendo' ), 'email' ),
				'indirizzo'    => array( __( 'Indirizzo', 'crescendo' ), 'text' ),
				'cf'           => array( __( 'Codice fiscale', 'crescendo' ), 'text' ),
				'intestatario' => array( __( 'Intestatario (5x1000)', 'crescendo' ), 'text' ),
			);
			foreach ( $fields as $key => $field ) :
				?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
					<td>
						<input class="regular-text" type="<?php echo esc_attr( $field[1] ); ?>" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $option . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $data[ $key ] ); ?>">
					</td>
				</tr>
				<?php
			endforeach;
			?>
		</table>

		<h3><?php esc_html_e( 'Privacy', 'crescendo' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Iubenda', 'crescendo' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $option . '[iubenda_attivo]' ); ?>" value="1" <?php checked( ! empty( $data['iubenda_attivo'] ) ); ?>>
						<?php esc_html_e( 'Usa Iubenda per privacy, cookie e banner', 'crescendo' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'Se lo togli, il sito torna alle pagine Privacy e Cookie locali e il footer punta a quelle. Nessun banner Iubenda.', 'crescendo' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Team', 'crescendo' ); ?></h3>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="team_ruolo_predefinito"><?php esc_html_e( 'Etichetta per chi non ha un ruolo', 'crescendo' ); ?></label></th>
				<td>
					<input class="regular-text" type="text" id="team_ruolo_predefinito" name="<?php echo esc_attr( $option . '[team_ruolo_predefinito]' ); ?>" value="<?php echo esc_attr( (string) $data['team_ruolo_predefinito'] ); ?>" placeholder="<?php esc_attr_e( 'Membro', 'crescendo' ); ?>">
					<p class="description"><?php esc_html_e( 'Compare al posto del ruolo per i membri che non hanno una carica. Es. Membro, Socio, Socia, Team operativo.', 'crescendo' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Podcast', 'crescendo' ); ?></h3>
		<p><?php esc_html_e( 'Il canale YouTube è la fonte delle puntate: titoli, date, descrizioni e copertine arrivano da lì. Il link di Spotify vale per tutte le sezioni podcast del sito.', 'crescendo' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="youtube"><?php esc_html_e( 'Canale YouTube', 'crescendo' ); ?></label></th>
				<td>
					<input class="regular-text" type="url" id="youtube" name="<?php echo esc_attr( $option . '[youtube]' ); ?>" value="<?php echo esc_attr( (string) $data['youtube'] ); ?>" placeholder="https://www.youtube.com/@OnboardByCrescendo">
					<p class="description"><?php esc_html_e( 'Indirizzo del canale: le puntate si aggiornano da sole.', 'crescendo' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="spotify"><?php esc_html_e( 'Spotify', 'crescendo' ); ?></label></th>
				<td>
					<input class="regular-text" type="url" id="spotify" name="<?php echo esc_attr( $option . '[spotify]' ); ?>" value="<?php echo esc_attr( (string) $data['spotify'] ); ?>" placeholder="https://open.spotify.com/show/...">
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Messaggi email', 'crescendo' ); ?></h3>
		<p><?php esc_html_e( 'Testi dell’email di ringraziamento per una donazione. Puoi usare {nome}, {importo} e {associazione}.', 'crescendo' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="email_donazione_oggetto"><?php esc_html_e( 'Oggetto', 'crescendo' ); ?></label></th>
				<td>
					<input class="regular-text" type="text" id="email_donazione_oggetto" name="<?php echo esc_attr( $option . '[email_donazione_oggetto]' ); ?>" value="<?php echo esc_attr( (string) $data['email_donazione_oggetto'] ); ?>" placeholder="<?php esc_attr_e( 'Grazie per la tua donazione a {associazione}', 'crescendo' ); ?>">
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="email_donazione_testo"><?php esc_html_e( 'Testo', 'crescendo' ); ?></label></th>
				<td>
					<textarea class="large-text" rows="6" id="email_donazione_testo" name="<?php echo esc_attr( $option . '[email_donazione_testo]' ); ?>" placeholder="<?php esc_attr_e( 'Ciao {nome}, grazie di cuore per la donazione di {importo}.', 'crescendo' ); ?>"><?php echo esc_textarea( (string) $data['email_donazione_testo'] ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Se lasci vuoto, vale il messaggio predefinito.', 'crescendo' ); ?></p>
				</td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Invio email (SMTP)', 'crescendo' ); ?></h3>
		<p><?php esc_html_e( 'Serve per far arrivare le email di moduli e donazioni. Chiedi al provider di hosting i dati del server SMTP. La password resta nel database: usa una password dedicata.', 'crescendo' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Stato', 'crescendo' ); ?></th>
				<td>
					<label>
						<input type="checkbox" name="<?php echo esc_attr( $option . '[smtp_attivo]' ); ?>" value="1" <?php checked( ! empty( $data['smtp_attivo'] ) ); ?>>
						<?php esc_html_e( 'Usa il server SMTP per inviare le email', 'crescendo' ); ?>
					</label>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_host"><?php esc_html_e( 'Server', 'crescendo' ); ?></label></th>
				<td><input class="regular-text" type="text" id="smtp_host" name="<?php echo esc_attr( $option . '[smtp_host]' ); ?>" value="<?php echo esc_attr( (string) $data['smtp_host'] ); ?>" placeholder="smtp.provider.it"></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_port"><?php esc_html_e( 'Porta', 'crescendo' ); ?></label></th>
				<td><input class="small-text" type="number" min="1" max="65535" id="smtp_port" name="<?php echo esc_attr( $option . '[smtp_port]' ); ?>" value="<?php echo esc_attr( (string) $data['smtp_port'] ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_secure"><?php esc_html_e( 'Sicurezza', 'crescendo' ); ?></label></th>
				<td>
					<select id="smtp_secure" name="<?php echo esc_attr( $option . '[smtp_secure]' ); ?>">
						<option value="tls" <?php selected( 'tls', (string) $data['smtp_secure'] ); ?>>TLS (di solito porta 587)</option>
						<option value="ssl" <?php selected( 'ssl', (string) $data['smtp_secure'] ); ?>>SSL (di solito porta 465)</option>
						<option value="none" <?php selected( 'none', (string) $data['smtp_secure'] ); ?>>Nessuna</option>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_user"><?php esc_html_e( 'Utente', 'crescendo' ); ?></label></th>
				<td><input class="regular-text" type="text" id="smtp_user" name="<?php echo esc_attr( $option . '[smtp_user]' ); ?>" value="<?php echo esc_attr( (string) $data['smtp_user'] ); ?>" autocomplete="off"></td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_pass"><?php esc_html_e( 'Password', 'crescendo' ); ?></label></th>
				<td>
					<input class="regular-text" type="password" id="smtp_pass" name="<?php echo esc_attr( $option . '[smtp_pass]' ); ?>" value="" autocomplete="new-password" placeholder="<?php echo esc_attr( '' !== (string) $data['smtp_pass'] ? '•••• ' . substr( (string) $data['smtp_pass'], -3 ) : '' ); ?>">
					<?php if ( '' !== (string) $data['smtp_pass'] ) : ?>
						<label style="margin-left:12px;">
							<input type="checkbox" name="<?php echo esc_attr( $option . '[smtp_pass_svuota]' ); ?>" value="1">
							<?php esc_html_e( 'Rimuovi', 'crescendo' ); ?>
						</label>
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Lascia vuoto per mantenere la password salvata.', 'crescendo' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_from"><?php esc_html_e( 'Mittente', 'crescendo' ); ?></label></th>
				<td>
					<input class="regular-text" type="email" id="smtp_from" name="<?php echo esc_attr( $option . '[smtp_from]' ); ?>" value="<?php echo esc_attr( (string) $data['smtp_from'] ); ?>" placeholder="<?php echo esc_attr( (string) $data['email'] ); ?>">
					<p class="description"><?php esc_html_e( 'Indirizzo che compare come mittente. Se vuoto vale l’email dell’associazione.', 'crescendo' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="smtp_from_name"><?php esc_html_e( 'Nome mittente', 'crescendo' ); ?></label></th>
				<td><input class="regular-text" type="text" id="smtp_from_name" name="<?php echo esc_attr( $option . '[smtp_from_name]' ); ?>" value="<?php echo esc_attr( (string) $data['smtp_from_name'] ); ?>" placeholder="<?php echo esc_attr( (string) $data['intestatario'] ); ?>"></td>
			</tr>
		</table>

		<h3><?php esc_html_e( 'Social', 'crescendo' ); ?></h3>
		<table class="form-table" role="presentation">
			<?php foreach ( crescendo_social_labels() as $key => $label ) : ?>
				<tr>
					<th scope="row"><label for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
					<td>
						<input class="regular-text" type="url" id="<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $option . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( (string) $data[ $key ] ); ?>" placeholder="https://">
					</td>
				</tr>
			<?php endforeach; ?>
		</table>

		<?php submit_button(); ?>
	</form>

	<?php if ( ! empty( $data['smtp_attivo'] ) && '' !== (string) $data['smtp_host'] ) : ?>
		<h3><?php esc_html_e( 'Prova di invio', 'crescendo' ); ?></h3>
		<p><?php esc_html_e( 'Invia un messaggio all’indirizzo dell’utente che stai usando. Se non arriva, controlla i dati SMTP.', 'crescendo' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="crescendo_email_test">
			<?php wp_nonce_field( 'crescendo_email_test' ); ?>
			<?php submit_button( __( 'Invia email di prova', 'crescendo' ), 'secondary', 'submit', false ); ?>
		</form>
	<?php endif; ?>
	<?php
}
