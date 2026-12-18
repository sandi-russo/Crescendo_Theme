<?php
/**
 * Moduli di iscrizione: definizione in bacheca, pagina pubblica, raccolta iscrizioni.
 *
 * I moduli sono un tipo di contenuto: si creano da bacheca, hanno un URL
 * /modulo/nome-modulo/ e i campi si configurano nella meta box "Campi del modulo".
 * Le risposte finiscono in un tipo di contenuto separato, mai pubblico.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_MODULO_CPT              = 'modulo';
const CRESCENDO_ISCRIZIONE_CPT          = 'iscrizione';
const CRESCENDO_MODULO_CAMPI_META       = '_crescendo_modulo_campi';
const CRESCENDO_MODULO_IMPOSTAZIONI_META = '_crescendo_modulo_impostazioni';
const CRESCENDO_ISCRIZIONE_MODULO_META  = '_crescendo_modulo_id';
const CRESCENDO_ISCRIZIONE_VALORI_META  = '_crescendo_valori';
const CRESCENDO_ISCRIZIONE_EMAIL_META   = '_crescendo_email';
const CRESCENDO_ISCRIZIONE_STATO_META   = '_crescendo_stato';
const CRESCENDO_MODULO_FILE_MAX         = 5242880; // 5 MB.
const CRESCENDO_MODULO_FILE_DIR         = 'crescendo-moduli';

/**
 * Tipi di campo disponibili.
 *
 * @return array<string, string>
 */
function crescendo_modulo_tipi(): array {
	return array(
		'text'     => __( 'Testo breve', 'crescendo' ),
		'email'    => __( 'E-mail', 'crescendo' ),
		'tel'      => __( 'Telefono', 'crescendo' ),
		'number'   => __( 'Numero', 'crescendo' ),
		'date'     => __( 'Data', 'crescendo' ),
		'textarea' => __( 'Testo lungo', 'crescendo' ),
		'select'   => __( 'Menu a tendina', 'crescendo' ),
		'radio'    => __( 'Scelta singola', 'crescendo' ),
		'checkbox' => __( 'Casella di spunta', 'crescendo' ),
		'privacy'  => __( 'Checkbox privacy (con link)', 'crescendo' ),
		'file'     => __( 'Caricamento file', 'crescendo' ),
	);
}

/**
 * Stati di una iscrizione.
 *
 * @return array<string, string>
 */
function crescendo_modulo_stati(): array {
	return array(
		'nuova'      => __( 'Nuova', 'crescendo' ),
		'confermata' => __( 'Confermata', 'crescendo' ),
		'annullata'  => __( 'Annullata', 'crescendo' ),
	);
}

/**
 * Campi di un modulo, già normalizzati.
 *
 * @param int $modulo_id ID del modulo.
 * @return array<int, array<string, mixed>>
 */
function crescendo_modulo_campi( int $modulo_id ): array {
	$campi = get_post_meta( $modulo_id, CRESCENDO_MODULO_CAMPI_META, true );

	// I moduli creati prima di questa versione salvavano i campi come JSON.
	if ( is_string( $campi ) ) {
		$decoded = json_decode( $campi, true );
		$campi   = is_array( $decoded ) ? $decoded : array();
	}

	if ( ! is_array( $campi ) ) {
		return array();
	}

	$legacy_tipi = array(
		'testo'       => 'text',
		'telefono'    => 'tel',
		'numero'      => 'number',
		'data'        => 'date',
		'testo_lungo' => 'textarea',
		'menu'        => 'select',
		'scelta'      => 'radio',
		'spunta'      => 'checkbox',
		'consenso'    => 'privacy',
		'allegato'    => 'file',
	);

	$out  = array();
	$used = array();

	foreach ( $campi as $campo ) {
		if ( ! is_array( $campo ) || '' === trim( (string) ( $campo['label'] ?? '' ) ) ) {
			continue;
		}

		$type = (string) ( $campo['type'] ?? $campo['tipo'] ?? 'text' );
		$type = $legacy_tipi[ $type ] ?? $type;

		if ( ! array_key_exists( $type, crescendo_modulo_tipi() ) ) {
			$type = 'text';
		}

		$key = sanitize_key( (string) ( $campo['key'] ?? '' ) );

		if ( '' === $key ) {
			$key = 'campo_' . substr( md5( (string) ( $campo['label'] ?? '' ) ), 0, 8 );
		}

		if ( isset( $used[ $key ] ) ) {
			$base = $key;
			$n    = 2;

			while ( isset( $used[ $key ] ) ) {
				$key = $base . '_' . $n;
				$n++;
			}
		}

		$used[ $key ] = true;

		$options = $campo['options'] ?? array();

		if ( is_string( $options ) ) {
			$options = preg_split( '/\r\n|\r|\n|,/', $options );
		}

		$out[] = array(
			'key'         => $key,
			'label'       => (string) $campo['label'],
			'type'        => $type,
			'required'    => 'privacy' === $type ? true : ( ! empty( $campo['required'] ) || ! empty( $campo['obbligatorio'] ) ),
			'width'       => 'full' === ( $campo['width'] ?? 'half' ) ? 'full' : 'half',
			'help'        => (string) ( $campo['help'] ?? '' ),
			'placeholder' => (string) ( $campo['placeholder'] ?? '' ),
			'options'     => array_values( array_filter( array_map( 'strval', (array) $options ), static fn( string $option ): bool => '' !== trim( $option ) ) ),
		);
	}

	return $out;
}

/**
 * Il modulo accetta ancora iscrizioni?
 *
 * Un modulo chiuso o non pubblicato non deve comparire come "Iscriviti":
 * la pagina evento mostra invece che le iscrizioni sono chiuse.
 *
 * @param int $modulo_id ID modulo.
 * @return bool
 */
function crescendo_modulo_aperto( int $modulo_id ): bool {
	if ( $modulo_id <= 0 ) {
		return true;
	}

	$modulo = get_post( $modulo_id );

	if ( ! $modulo || 'modulo' !== $modulo->post_type || 'publish' !== $modulo->post_status ) {
		return false;
	}

	$impostazioni = crescendo_modulo_impostazioni( $modulo_id );

	if ( ! empty( $impostazioni['chiuso'] ) ) {
		return false;
	}

	$limite = (int) ( $impostazioni['limite'] ?? 0 );

	return $limite <= 0 || crescendo_modulo_posti_occupati( $modulo_id ) < $limite;
}

/**
 * Impostazioni di un modulo.
 *
 * @param int $modulo_id ID del modulo.
 * @return array<string, mixed>
 */
function crescendo_modulo_impostazioni( int $modulo_id ): array {
	$saved = get_post_meta( $modulo_id, CRESCENDO_MODULO_IMPOSTAZIONI_META, true );

	if ( ! is_array( $saved ) || ! $saved ) {
		$legacy_attivo = get_post_meta( $modulo_id, '_crescendo_modulo_attivo', true );

		$saved = array(
			'chiuso' => '' !== $legacy_attivo && ! $legacy_attivo,
		);
	}

	$messaggio = trim( (string) ( $saved['messaggio'] ?? '' ) );

	if ( '' === $messaggio ) {
		$messaggio = __( 'Grazie! Abbiamo ricevuto la tua iscrizione e ti contatteremo presto.', 'crescendo' );
	}

	$invio = trim( (string) ( $saved['invio'] ?? '' ) );

	if ( '' === $invio ) {
		$invio = __( 'Invia iscrizione', 'crescendo' );
	}

	$messaggio_chiuso = trim( (string) ( $saved['messaggio_chiuso'] ?? '' ) );

	if ( '' === $messaggio_chiuso ) {
		$messaggio_chiuso = __( 'Le iscrizioni sono chiuse. Torna a trovarci per la prossima edizione.', 'crescendo' );
	}

	return array(
		'conferma'         => ! isset( $saved['conferma'] ) || ! empty( $saved['conferma'] ),
		'messaggio'        => $messaggio,
		'invio'            => $invio,
		'chiuso'           => ! empty( $saved['chiuso'] ),
		'messaggio_chiuso' => $messaggio_chiuso,
		'quota'            => isset( $saved['quota'] ) ? max( 0, round( (float) $saved['quota'], 2 ) ) : 0.0,
		'limite'           => isset( $saved['limite'] ) ? max( 0, (int) $saved['limite'] ) : 0,
	);
}

/**
 * URL pubblico di un modulo.
 *
 * @param int $modulo_id ID del modulo.
 * @return string
 */
function crescendo_modulo_url( int $modulo_id ): string {
	$url = get_permalink( $modulo_id );

	return $url ? (string) $url : '';
}

/**
 * Elenco dei moduli per i pannelli dell'editor.
 *
 * @return array<int, array{id:int,title:string,status:string}>
 */
function crescendo_moduli_editor_list(): array {
	static $cache = null;

	if ( is_array( $cache ) ) {
		return $cache;
	}

	$statuses = array( 'publish', 'draft', 'pending' );

	if ( current_user_can( 'read_private_posts' ) ) {
		$statuses[] = 'private';
	}

	$moduli = get_posts(
		array(
			'post_type'      => CRESCENDO_MODULO_CPT,
			'post_status'    => $statuses,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$out = array();

	foreach ( $moduli as $modulo ) {
		$impostazioni = crescendo_modulo_impostazioni( (int) $modulo->ID );
		$evento_id    = function_exists( 'crescendo_modulo_evento_collegato' ) ? crescendo_modulo_evento_collegato( (int) $modulo->ID ) : 0;
		$data         = $evento_id > 0 ? (string) get_post_meta( $evento_id, '_crescendo_data_inizio', true ) : '';

		$out[] = array(
			'id'        => (int) $modulo->ID,
			'title'     => '' !== $modulo->post_title ? $modulo->post_title : __( '(senza titolo)', 'crescendo' ),
			'status'    => (string) $modulo->post_status,
			'quota'     => (float) ( $impostazioni['quota'] ?? 0 ),
			'evento'    => $evento_id > 0 ? get_the_title( $evento_id ) : '',
			'data'      => '' !== $data ? date_i18n( 'd/m/Y', (int) strtotime( $data ) ) : '',
			'etichetta' => function_exists( 'crescendo_modulo_etichetta_selettore' ) ? crescendo_modulo_etichetta_selettore( (int) $modulo->ID ) : '',
		);
	}

	$cache = $out;

	return $cache;
}

add_action(
	'init',
	static function (): void {
		register_post_type(
			CRESCENDO_MODULO_CPT,
			array(
				'labels'             => array(
					'name'               => __( 'Moduli', 'crescendo' ),
					'singular_name'      => __( 'Modulo', 'crescendo' ),
					'add_new'            => __( 'Aggiungi modulo', 'crescendo' ),
					'add_new_item'       => __( 'Nuovo modulo', 'crescendo' ),
					'edit_item'          => __( 'Modifica modulo', 'crescendo' ),
					'new_item'           => __( 'Nuovo modulo', 'crescendo' ),
					'view_item'          => __( 'Vedi modulo', 'crescendo' ),
					'search_items'       => __( 'Cerca moduli', 'crescendo' ),
					'not_found'          => __( 'Nessun modulo', 'crescendo' ),
					'not_found_in_trash' => __( 'Nessun modulo nel cestino', 'crescendo' ),
					'menu_name'          => __( 'Moduli', 'crescendo' ),
				),
				'public'             => true,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_rest'       => true,
				'has_archive'        => false,
				'rewrite'            => array(
					'slug'       => 'modulo',
					'with_front' => false,
				),
				'menu_icon'          => 'dashicons-feedback',
				'menu_position'      => 21,
				'supports'           => array( 'title', 'editor' ),
			)
		);

		register_post_type(
			CRESCENDO_ISCRIZIONE_CPT,
			array(
				'labels'             => array(
					'name'               => __( 'Iscrizioni', 'crescendo' ),
					'singular_name'      => __( 'Iscrizione', 'crescendo' ),
					'edit_item'          => __( 'Iscrizione', 'crescendo' ),
					'view_item'          => __( 'Vedi iscrizione', 'crescendo' ),
					'search_items'       => __( 'Cerca iscrizioni', 'crescendo' ),
					'not_found'          => __( 'Nessuna iscrizione', 'crescendo' ),
					'not_found_in_trash' => __( 'Nessuna iscrizione nel cestino', 'crescendo' ),
					'menu_name'          => __( 'Iscrizioni', 'crescendo' ),
				),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => true,
				'show_in_menu'       => 'edit.php?post_type=' . CRESCENDO_MODULO_CPT,
				'show_in_rest'       => false,
				'exclude_from_search' => true,
				'hierarchical'       => false,
				'supports'           => array( 'title' ),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
				'capabilities'       => array(
					'create_posts' => 'do_not_allow',
				),
			)
		);

		// Un solo flush, dopo che tutti i tipi di contenuto sono registrati.
		if ( '2' !== get_option( 'crescendo_moduli_rewrite' ) ) {
			flush_rewrite_rules();
			update_option( 'crescendo_moduli_rewrite', '2' );
		}
	},
	20
);

/* -------------------------------------------------------------------------
 * Bacheca: campi del modulo
 * ---------------------------------------------------------------------- */

add_action(
	'add_meta_boxes',
	static function (): void {
		add_meta_box(
			'crescendo-modulo-campi',
			__( 'Campi del modulo', 'crescendo' ),
			'crescendo_render_meta_box_campi',
			CRESCENDO_MODULO_CPT,
			'normal',
			'high'
		);

		add_meta_box(
			'crescendo-modulo-impostazioni',
			__( 'Impostazioni del modulo', 'crescendo' ),
			'crescendo_render_meta_box_impostazioni',
			CRESCENDO_MODULO_CPT,
			'side',
			'default'
		);

		add_meta_box(
			'crescendo-iscrizione-dettagli',
			__( 'Risposte', 'crescendo' ),
			'crescendo_render_meta_box_iscrizione',
			CRESCENDO_ISCRIZIONE_CPT,
			'normal',
			'high'
		);

		add_meta_box(
			'crescendo-iscrizione-stato',
			__( 'Stato', 'crescendo' ),
			'crescendo_render_meta_box_stato',
			CRESCENDO_ISCRIZIONE_CPT,
			'side',
			'default'
		);
	}
);

/**
 * Nell'editor del modulo il contenuto delle meta box resta centrato e leggibile.
 */
add_action(
	'admin_head',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'modulo' !== $screen->post_type ) {
			return;
		}

		echo '<style>.post-type-modulo #crescendo-modulo-campi .inside,.post-type-modulo #crescendo-modulo-impostazioni .inside{max-width:60rem;margin-inline:auto}</style>';
	}
);

/**
 * Riga della meta box campi.
 *
 * @param int                 $index Indice usato nei name.
 * @param array<string, mixed> $campo Dati del campo.
 * @return void
 */
function crescendo_render_campo_row( int $index, array $campo = array() ): void {
	$label       = (string) ( $campo['label'] ?? '' );
	$type        = (string) ( $campo['type'] ?? 'text' );
	$required    = ! empty( $campo['required'] );
	$width       = 'full' === ( $campo['width'] ?? 'half' ) ? 'full' : 'half';
	$help        = (string) ( $campo['help'] ?? '' );
	$placeholder = (string) ( $campo['placeholder'] ?? '' );
	$options     = implode( "\n", array_map( 'strval', (array) ( $campo['options'] ?? array() ) ) );
	$key         = (string) ( $campo['key'] ?? '' );
	$name        = 'crescendo_campi[' . $index . ']';
	$is_privacy  = 'privacy' === $type;
	?>
	<div class="crescendo-campo" data-crescendo-campo>
		<div class="crescendo-campo__top">
			<span class="crescendo-campo__num" aria-hidden="true"></span>

			<label class="crescendo-campo__field crescendo-campo__field--label">
				<span><?php esc_html_e( 'Etichetta', 'crescendo' ); ?></span>
				<input type="text" name="<?php echo esc_attr( $name . '[label]' ); ?>" value="<?php echo esc_attr( $label ); ?>" placeholder="<?php esc_attr_e( 'Es. Nome', 'crescendo' ); ?>">
			</label>

			<label class="crescendo-campo__field crescendo-campo__field--type">
				<span><?php esc_html_e( 'Tipo', 'crescendo' ); ?></span>
				<select name="<?php echo esc_attr( $name . '[type]' ); ?>">
					<?php foreach ( crescendo_modulo_tipi() as $tipo_key => $tipo_label ) : ?>
						<option value="<?php echo esc_attr( $tipo_key ); ?>" <?php selected( $type, $tipo_key ); ?>><?php echo esc_html( $tipo_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>

			<label class="crescendo-campo__field crescendo-campo__field--width">
				<span><?php esc_html_e( 'Spazio nel modulo', 'crescendo' ); ?></span>
				<select name="<?php echo esc_attr( $name . '[width]' ); ?>">
					<option value="half" <?php selected( $width, 'half' ); ?>><?php esc_html_e( 'Metà riga', 'crescendo' ); ?></option>
					<option value="full" <?php selected( $width, 'full' ); ?>><?php esc_html_e( 'Riga intera', 'crescendo' ); ?></option>
				</select>
			</label>

			<label class="crescendo-campo__required"<?php echo $is_privacy ? ' title="' . esc_attr__( 'Il consenso privacy è sempre obbligatorio.', 'crescendo' ) . '"' : ''; ?>>
				<input type="checkbox" name="<?php echo esc_attr( $name . '[required]' ); ?>" value="1" <?php checked( $required || $is_privacy ); ?> <?php disabled( $is_privacy ); ?>>
				<?php esc_html_e( 'Obbligatorio', 'crescendo' ); ?>
			</label>

			<span class="crescendo-campo__actions">
				<button type="button" class="button-link crescendo-campo-up" aria-label="<?php esc_attr_e( 'Sposta su', 'crescendo' ); ?>">&uarr;</button>
				<button type="button" class="button-link crescendo-campo-down" aria-label="<?php esc_attr_e( 'Sposta giù', 'crescendo' ); ?>">&darr;</button>
				<button type="button" class="button-link crescendo-campo-remove"><?php esc_html_e( 'Rimuovi', 'crescendo' ); ?></button>
			</span>
		</div>

		<details class="crescendo-campo__more">
			<summary><?php esc_html_e( 'Altre opzioni (aiuto, esempio, opzioni)', 'crescendo' ); ?></summary>
			<div class="crescendo-campo__grid">
				<label class="crescendo-campo__field">
					<span><?php esc_html_e( 'Testo di aiuto (sotto il campo)', 'crescendo' ); ?></span>
					<input type="text" name="<?php echo esc_attr( $name . '[help]' ); ?>" value="<?php echo esc_attr( $help ); ?>" placeholder="<?php esc_attr_e( 'Es. Ti scriviamo qui per confermare', 'crescendo' ); ?>">
				</label>

				<label class="crescendo-campo__field crescendo-campo__field--placeholder">
					<span><?php esc_html_e( 'Testo dentro il campo (esempio)', 'crescendo' ); ?></span>
					<input type="text" name="<?php echo esc_attr( $name . '[placeholder]' ); ?>" value="<?php echo esc_attr( $placeholder ); ?>">
					<span class="crescendo-campo__hint"><?php esc_html_e( 'Compare in grigio quando il campo è vuoto.', 'crescendo' ); ?></span>
				</label>

				<label class="crescendo-campo__field crescendo-campo__field--options">
					<span><?php esc_html_e( 'Opzioni (una per riga)', 'crescendo' ); ?></span>
					<textarea rows="4" name="<?php echo esc_attr( $name . '[options]' ); ?>"><?php echo esc_textarea( $options ); ?></textarea>
				</label>
			</div>
		</details>

		<input type="hidden" name="<?php echo esc_attr( $name . '[key]' ); ?>" value="<?php echo esc_attr( $key ); ?>">
	</div>
	<?php
}

/**
 * Meta box: elenco dei campi.
 *
 * @param WP_Post $post Post corrente.
 * @return void
 */
function crescendo_render_meta_box_campi( WP_Post $post ): void {
	$campi = crescendo_modulo_campi( $post->ID );

	wp_nonce_field( 'crescendo_salva_campi', 'crescendo_campi_nonce' );
	?>
	<p class="description">
		<?php esc_html_e( 'Aggiungi i campi nell\'ordine in cui devono comparire nel modulo. Il tipo decide il controllo mostrato ai visitatori.', 'crescendo' ); ?>
	</p>

	<p class="description crescendo-campi-legenda">
		<strong><?php esc_html_e( 'Come compilare:', 'crescendo' ); ?></strong>
		<?php esc_html_e( 'il Tipo è il controllo che vede il visitatore (testo, email, numero, file, casella privacy). Lo Spazio decide se il campo sta da solo o affiancato. Obbligatorio significa che il modulo non parte senza quel dato. Le opzioni servono solo per elenchi e scelte singole.', 'crescendo' ); ?>
	</p>

	<div id="crescendo-campi" class="crescendo-campi" data-next-index="<?php echo esc_attr( (string) count( $campi ) ); ?>">
		<?php foreach ( $campi as $index => $campo ) : ?>
			<?php crescendo_render_campo_row( (int) $index, $campo ); ?>
		<?php endforeach; ?>
	</div>

	<p>
		<button type="button" class="button button-secondary crescendo-campi-add"><?php esc_html_e( 'Aggiungi campo', 'crescendo' ); ?></button>
	</p>

	<template id="crescendo-campo-template">
		<?php crescendo_render_campo_row( 0 ); ?>
	</template>
	<?php
}

/**
 * Meta box: impostazioni.
 *
 * @param WP_Post $post Post corrente.
 * @return void
 */
function crescendo_render_meta_box_impostazioni( WP_Post $post ): void {
	$settings = crescendo_modulo_impostazioni( $post->ID );
	?>
	<p class="description">
		<?php esc_html_e( 'I campi si configurano nel pannello «Meta Box», in fondo alla pagina. Il modulo compare automaticamente nella pagina pubblica, sotto l\'eventuale introduzione.', 'crescendo' ); ?>
	</p>

	<p class="description">
		<?php esc_html_e( 'Le notifiche arrivano all\'e-mail di Crescendo → Dati associazione; se è vuota, a quella dell\'amministratore.', 'crescendo' ); ?>
	</p>

	<p>
		<label for="crescendo-modulo-invio"><strong><?php esc_html_e( 'Testo del pulsante', 'crescendo' ); ?></strong></label>
		<input type="text" class="widefat" id="crescendo-modulo-invio" name="crescendo_modulo_invio" value="<?php echo esc_attr( (string) $settings['invio'] ); ?>">
	</p>

	<p>
		<label>
			<input type="checkbox" name="crescendo_modulo_conferma" value="1" <?php checked( ! empty( $settings['conferma'] ) ); ?>>
			<?php esc_html_e( 'Invia conferma all\'iscritto', 'crescendo' ); ?>
		</label>
		<span class="description"><?php esc_html_e( 'Una email di riepilogo a chi si iscrive. L’associazione riceve comunque la notifica.', 'crescendo' ); ?></span>
	</p>

	<p>
		<label for="crescendo-modulo-messaggio"><strong><?php esc_html_e( 'Messaggio dopo l\'invio', 'crescendo' ); ?></strong></label>
		<textarea class="widefat" rows="4" id="crescendo-modulo-messaggio" name="crescendo_modulo_messaggio"><?php echo esc_textarea( (string) $settings['messaggio'] ); ?></textarea>
	</p>

	<p>
		<label for="crescendo-modulo-quota"><strong><?php esc_html_e( 'Quota di partecipazione (€)', 'crescendo' ); ?></strong></label>
		<input type="number" min="0" max="5000" step="0.01" class="small-text" id="crescendo-modulo-quota" name="crescendo_modulo_quota" value="<?php echo esc_attr( (string) (float) $settings['quota'] ); ?>">
		<span class="description"><?php esc_html_e( 'Lascia 0 per un modulo gratuito. Con una quota, dopo l\'invio si passa al pagamento online.', 'crescendo' ); ?></span>
	</p>

	<p>
		<label for="crescendo-modulo-limite"><strong><?php esc_html_e( 'Numero massimo di partecipanti', 'crescendo' ); ?></strong></label>
		<input type="number" min="0" step="1" class="small-text" id="crescendo-modulo-limite" name="crescendo_modulo_limite" value="<?php echo esc_attr( (string) (int) ( $settings['limite'] ?? 0 ) ); ?>">
		<span class="description">
			<?php
			printf(
				/* translators: %d: iscritti attuali */
				esc_html__( 'Lascia 0 per nessun limite. Iscritti attuali: %d.', 'crescendo' ),
				(int) crescendo_modulo_posti_occupati( $post->ID )
			);
			?>
		</span>
	</p>

	<hr>

	<p>
		<label>
			<input type="checkbox" name="crescendo_modulo_chiuso" value="1" <?php checked( ! empty( $settings['chiuso'] ) ); ?>>
			<strong><?php esc_html_e( 'Iscrizioni chiuse', 'crescendo' ); ?></strong>
		</label>
		<span class="description"><?php esc_html_e( 'Il modulo resta visibile ma non accetta più invii: al suo posto compare il messaggio di chiusura.', 'crescendo' ); ?></span>
	</p>

	<p>
		<label for="crescendo-modulo-messaggio-chiuso"><strong><?php esc_html_e( 'Messaggio di chiusura', 'crescendo' ); ?></strong></label>
		<textarea class="widefat" rows="3" id="crescendo-modulo-messaggio-chiuso" name="crescendo_modulo_messaggio_chiuso"><?php echo esc_textarea( (string) $settings['messaggio_chiuso'] ); ?></textarea>
	</p>
	<?php
}

/**
 * Salva campi e impostazioni.
 *
 * @param int     $post_id ID del modulo.
 * @param WP_Post $post Post.
 * @return void
 */
function crescendo_salva_modulo( int $post_id, WP_Post $post ): void {
	unset( $post );

	if ( ! isset( $_POST['crescendo_campi_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( (string) $_POST['crescendo_campi_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'crescendo_salva_campi' ) ) {
		return;
	}

	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$raw_campi = isset( $_POST['crescendo_campi'] ) && is_array( $_POST['crescendo_campi'] ) ? wp_unslash( $_POST['crescendo_campi'] ) : array();
	$campi     = array();
	$keys      = array();

	foreach ( $raw_campi as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$label = sanitize_text_field( (string) ( $row['label'] ?? '' ) );

		if ( '' === $label ) {
			continue;
		}

		$type = sanitize_key( (string) ( $row['type'] ?? 'text' ) );
		$type = array_key_exists( $type, crescendo_modulo_tipi() ) ? $type : 'text';

		$key = sanitize_key( (string) ( $row['key'] ?? '' ) );

		if ( '' === $key || isset( $keys[ $key ] ) ) {
			do {
				$key = 'campo_' . strtolower( wp_generate_password( 8, false, false ) );
			} while ( isset( $keys[ $key ] ) );
		}

		$keys[ $key ] = true;

		$options = array();

		if ( in_array( $type, array( 'select', 'radio' ), true ) ) {
			$raw_options = preg_split( '/\r\n|\r|\n/', (string) ( $row['options'] ?? '' ) );
			$raw_options = is_array( $raw_options ) ? $raw_options : array();

			foreach ( $raw_options as $option ) {
				$option = sanitize_text_field( $option );

				if ( '' !== $option ) {
					$options[] = $option;
				}
			}
		}

		$campi[] = array(
			'key'         => $key,
			'label'       => $label,
			'type'        => $type,
			'required'    => 'privacy' === $type ? true : ! empty( $row['required'] ),
			'width'       => 'full' === ( $row['width'] ?? 'half' ) ? 'full' : 'half',
			'help'        => sanitize_text_field( (string) ( $row['help'] ?? '' ) ),
			'placeholder' => sanitize_text_field( (string) ( $row['placeholder'] ?? '' ) ),
			'options'     => $options,
		);
	}

	update_post_meta( $post_id, CRESCENDO_MODULO_CAMPI_META, $campi );

	$quota_raw = str_replace( ',', '.', (string) wp_unslash( $_POST['crescendo_modulo_quota'] ?? '0' ) );

	$settings = array(
		'conferma'         => ! empty( $_POST['crescendo_modulo_conferma'] ),
		'invio'            => sanitize_text_field( (string) wp_unslash( $_POST['crescendo_modulo_invio'] ?? '' ) ),
		'messaggio'        => sanitize_textarea_field( (string) wp_unslash( $_POST['crescendo_modulo_messaggio'] ?? '' ) ),
		'chiuso'           => ! empty( $_POST['crescendo_modulo_chiuso'] ),
		'messaggio_chiuso' => sanitize_textarea_field( (string) wp_unslash( $_POST['crescendo_modulo_messaggio_chiuso'] ?? '' ) ),
		'quota'            => max( 0, min( 5000, round( (float) $quota_raw, 2 ) ) ),
		'limite'           => max( 0, absint( $_POST['crescendo_modulo_limite'] ?? 0 ) ),
	);

	if ( '' === $settings['invio'] ) {
		$settings['invio'] = __( 'Invia iscrizione', 'crescendo' );
	}

	if ( '' === trim( $settings['messaggio'] ) ) {
		$settings['messaggio'] = __( 'Grazie! Abbiamo ricevuto la tua iscrizione e ti contatteremo presto.', 'crescendo' );
	}

	if ( '' === trim( $settings['messaggio_chiuso'] ) ) {
		$settings['messaggio_chiuso'] = __( 'Le iscrizioni sono chiuse. Torna a trovarci per la prossima edizione.', 'crescendo' );
	}

	update_post_meta( $post_id, CRESCENDO_MODULO_IMPOSTAZIONI_META, $settings );

	// La quota scritta nel modulo diventa il prezzo degli eventi collegati.
	if ( isset( $_POST['crescendo_modulo_quota'] ) ) {
		crescendo_modulo_sincronizza_eventi( $post_id, (float) $settings['quota'] );
	}
}
add_action( 'save_post_' . CRESCENDO_MODULO_CPT, 'crescendo_salva_modulo', 10, 2 );

/**
 * Porta la quota del modulo nel prezzo degli eventi collegati.
 *
 * @param int   $modulo_id ID modulo.
 * @param float $quota     Quota in euro.
 */
function crescendo_modulo_sincronizza_eventi( int $modulo_id, float $quota ): void {
	if ( $modulo_id <= 0 || $quota <= 0 ) {
		return;
	}

	$eventi = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => '_crescendo_modulo_id',
					'value' => $modulo_id,
					'type'  => 'NUMERIC',
				),
			),
		)
	);

	foreach ( $eventi as $evento_id ) {
		update_post_meta( (int) $evento_id, '_crescendo_prezzo', (string) $quota );
		update_post_meta( (int) $evento_id, '_crescendo_ingresso', 'pagamento' );
	}
}

/* -------------------------------------------------------------------------
 * Bacheca: iscrizioni
 * ---------------------------------------------------------------------- */

/**
 * Meta box con le risposte.
 *
 * @param WP_Post $post Iscrizione.
 * @return void
 */
function crescendo_render_meta_box_iscrizione( WP_Post $post ): void {
	$modulo_id = (int) get_post_meta( $post->ID, CRESCENDO_ISCRIZIONE_MODULO_META, true );
	$valori    = get_post_meta( $post->ID, CRESCENDO_ISCRIZIONE_VALORI_META, true );
	$stato     = (string) get_post_meta( $post->ID, CRESCENDO_ISCRIZIONE_STATO_META, true );

	if ( $modulo_id > 0 && get_post( $modulo_id ) ) {
		printf(
			'<p><strong>%s</strong> <a href="%s">%s</a></p>',
			esc_html__( 'Modulo:', 'crescendo' ),
			esc_url( (string) get_edit_post_link( $modulo_id ) ),
			esc_html( get_the_title( $modulo_id ) )
		);
	}

	if ( ! is_array( $valori ) || ! $valori ) {
		$legacy = get_post_meta( $post->ID, '_crescendo_reg_dati', true );

		if ( is_array( $legacy ) && $legacy ) {
			$valori = array();

			foreach ( $legacy as $index => $riga ) {
				if ( ! is_array( $riga ) ) {
					continue;
				}

				$valori[ 'legacy_' . (int) $index ] = array(
					'key'    => 'legacy_' . (int) $index,
					'label'  => (string) ( $riga['label'] ?? '' ),
					'tipo'   => (string) ( $riga['type'] ?? 'text' ),
					'valore' => (string) ( $riga['value'] ?? '' ),
				);
			}

			$evento_id = (int) get_post_meta( $post->ID, '_crescendo_reg_evento', true );

			if ( $evento_id > 0 && get_post( $evento_id ) ) {
				printf(
					'<p><strong>%s</strong> <a href="%s">%s</a></p>',
					esc_html__( 'Evento:', 'crescendo' ),
					esc_url( (string) get_edit_post_link( $evento_id ) ),
					esc_html( get_the_title( $evento_id ) )
				);
			}
		} else {
			echo '<p>' . esc_html__( 'Nessuna risposta salvata.', 'crescendo' ) . '</p>';
			return;
		}
	}
	?>
	<table class="widefat striped">
		<tbody>
			<?php foreach ( $valori as $valore ) : ?>
				<?php
				if ( ! is_array( $valore ) ) {
					continue;
				}

				$label = (string) ( $valore['label'] ?? '' );
				$tipo  = (string) ( $valore['tipo'] ?? 'text' );
				?>
				<tr>
					<th scope="row" style="width:32%;"><?php echo esc_html( $label ); ?></th>
					<td>
						<?php if ( 'file' === $tipo ) : ?>
							<?php
							$file = is_array( $valore['file'] ?? null ) ? $valore['file'] : array();
							$nome = (string) ( $file['name'] ?? '' );
							?>
							<?php if ( '' !== $nome ) : ?>
								<a href="<?php echo esc_url( crescendo_modulo_file_url( $post->ID, (string) ( $valore['key'] ?? '' ) ) ); ?>"><?php echo esc_html( $nome ); ?></a>
								<?php if ( ! empty( $file['size'] ) ) : ?>
									<span class="description">(<?php echo esc_html( size_format( (int) $file['size'] ) ); ?>)</span>
								<?php endif; ?>
							<?php else : ?>
								—
							<?php endif; ?>
						<?php else : ?>
							<?php
							$testo = (string) ( $valore['valore'] ?? '' );

							if ( in_array( $tipo, array( 'checkbox', 'privacy' ), true ) ) {
								echo '1' === $testo ? esc_html__( 'Sì', 'crescendo' ) : esc_html__( 'No', 'crescendo' );
							} else {
								echo '' !== $testo ? nl2br( esc_html( $testo ) ) : '—';
							}
							?>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<?php if ( 'annullata' === $stato ) : ?>
		<p class="description"><?php esc_html_e( 'Questa iscrizione è stata annullata.', 'crescendo' ); ?></p>
	<?php endif; ?>
	<?php
}

/**
 * Meta box stato.
 *
 * @param WP_Post $post Iscrizione.
 * @return void
 */
function crescendo_render_meta_box_stato( WP_Post $post ): void {
	$stato = (string) get_post_meta( $post->ID, CRESCENDO_ISCRIZIONE_STATO_META, true );
	$stato = array_key_exists( $stato, crescendo_modulo_stati() ) ? $stato : 'nuova';

	wp_nonce_field( 'crescendo_salva_stato', 'crescendo_stato_nonce' );
	?>
	<p>
		<select name="crescendo_stato" class="widefat">
			<?php foreach ( crescendo_modulo_stati() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $stato, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'Serve solo a organizzare la bacheca: non cambia la risposta salvata.', 'crescendo' ); ?></p>
	<?php
}

/**
 * Salva lo stato dell'iscrizione.
 *
 * @param int $post_id ID.
 * @return void
 */
function crescendo_salva_stato_iscrizione( int $post_id ): void {
	if ( ! isset( $_POST['crescendo_stato_nonce'] ) ) {
		return;
	}

	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( (string) $_POST['crescendo_stato_nonce'] ) ), 'crescendo_salva_stato' ) ) {
		return;
	}

	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$stato = sanitize_key( (string) ( $_POST['crescendo_stato'] ?? 'nuova' ) );

	if ( ! array_key_exists( $stato, crescendo_modulo_stati() ) ) {
		$stato = 'nuova';
	}

	update_post_meta( $post_id, CRESCENDO_ISCRIZIONE_STATO_META, $stato );
}
add_action( 'save_post_' . CRESCENDO_ISCRIZIONE_CPT, 'crescendo_salva_stato_iscrizione' );

/* -------------------------------------------------------------------------
 * Bacheca: colonne, filtri, export
 * ---------------------------------------------------------------------- */

add_filter(
	'manage_modulo_posts_columns',
	static function ( array $columns ): array {
		$out = array();

		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				$out['crescendo_url']      = __( 'URL', 'crescendo' );
				$out['crescendo_campi']    = __( 'Campi', 'crescendo' );
				$out['crescendo_iscritti'] = __( 'Iscrizioni', 'crescendo' );
			}

			$out[ $key ] = $label;
		}

		return $out;
	}
);

add_action(
	'manage_modulo_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'crescendo_url':
				$url = crescendo_modulo_url( $post_id );

				if ( '' !== $url ) {
					printf( '<a href="%s" target="_blank" rel="noopener">%s</a>', esc_url( $url ), esc_html( wp_parse_url( $url, PHP_URL_PATH ) ?: $url ) );
				} else {
					echo '—';
				}
				break;

			case 'crescendo_campi':
				echo esc_html( (string) count( crescendo_modulo_campi( $post_id ) ) );
				break;

			case 'crescendo_iscritti':
				$count  = crescendo_modulo_posti_occupati( $post_id );
				$limite = (int) ( crescendo_modulo_impostazioni( $post_id )['limite'] ?? 0 );
				printf(
					'<a href="%s">%s</a>',
					esc_url( admin_url( 'edit.php?post_type=' . CRESCENDO_ISCRIZIONE_CPT . '&crescendo_modulo=' . $post_id ) ),
					esc_html( $limite > 0 ? $count . ' / ' . $limite : (string) $count )
				);
				break;
		}
	},
	10,
	2
);

/**
 * Numero di iscrizioni per modulo.
 *
 * @param int $modulo_id ID.
 * @return int
 */
function crescendo_modulo_conta_iscrizioni( int $modulo_id ): int {
	$query = new WP_Query(
		array(
			'post_type'      => CRESCENDO_ISCRIZIONE_CPT,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => CRESCENDO_ISCRIZIONE_MODULO_META,
			'meta_value'     => $modulo_id,
		)
	);

	return (int) $query->found_posts;
}

/**
 * Posti occupati in un modulo.
 *
 * Conta le iscrizioni valide: escluse quelle annullate e i pagamenti
 * falliti. Un pagamento in corso tiene il posto per due ore, così un
 * checkout abbandonato non blocca un posto per sempre.
 *
 * @param int $modulo_id ID modulo.
 * @return int
 */
function crescendo_modulo_posti_occupati( int $modulo_id ): int {
	static $cache = array();

	if ( $modulo_id <= 0 ) {
		return 0;
	}

	if ( isset( $cache[ $modulo_id ] ) ) {
		return $cache[ $modulo_id ];
	}

	$iscrizioni = get_posts(
		array(
			'post_type'        => CRESCENDO_ISCRIZIONE_CPT,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
			'meta_key'         => CRESCENDO_ISCRIZIONE_MODULO_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'       => $modulo_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	$limite_tempo = time() - 2 * HOUR_IN_SECONDS;
	$occupati     = 0;

	foreach ( $iscrizioni as $iscrizione_id ) {
		$iscrizione_id = (int) $iscrizione_id;

		if ( 'annullata' === (string) get_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_STATO_META, true ) ) {
			continue;
		}

		$pagamento = (string) get_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', true );

		if ( 'failed' === $pagamento ) {
			continue;
		}

		if ( 'pending' === $pagamento ) {
			$creata = (int) get_post_time( 'U', true, $iscrizione_id );

			if ( $creata > 0 && $creata < $limite_tempo ) {
				continue;
			}
		}

		++$occupati;
	}

	$cache[ $modulo_id ] = $occupati;

	return $occupati;
}

/**
 * Il modulo è chiuso perché ha raggiunto il limite di posti?
 *
 * @param int $modulo_id ID modulo.
 * @return bool
 */
function crescendo_modulo_pieno( int $modulo_id ): bool {
	if ( $modulo_id <= 0 ) {
		return false;
	}

	$impostazioni = crescendo_modulo_impostazioni( $modulo_id );
	$limite       = (int) ( $impostazioni['limite'] ?? 0 );

	return $limite > 0 && crescendo_modulo_posti_occupati( $modulo_id ) >= $limite;
}

add_filter(
	'manage_iscrizione_posts_columns',
	static function ( array $columns ): array {
		$out = array(
			'cb'                 => $columns['cb'] ?? '<input type="checkbox" />',
			'title'              => __( 'Iscritto', 'crescendo' ),
			'crescendo_modulo'   => __( 'Modulo', 'crescendo' ),
			'crescendo_email'    => __( 'E-mail', 'crescendo' ),
			'crescendo_pagamento' => __( 'Pagamento', 'crescendo' ),
			'crescendo_stato'    => __( 'Stato', 'crescendo' ),
			'date'               => __( 'Data', 'crescendo' ),
		);

		return $out;
	}
);

add_action(
	'manage_iscrizione_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'crescendo_modulo':
				$modulo_id = (int) get_post_meta( $post_id, CRESCENDO_ISCRIZIONE_MODULO_META, true );
				echo $modulo_id > 0 ? esc_html( get_the_title( $modulo_id ) ) : '—';
				break;

			case 'crescendo_email':
				echo esc_html( (string) get_post_meta( $post_id, CRESCENDO_ISCRIZIONE_EMAIL_META, true ) );
				break;

			case 'crescendo_pagamento':
				$pagamento = (string) get_post_meta( $post_id, '_crescendo_iscrizione_pagamento', true );
				$importo   = (int) get_post_meta( $post_id, '_crescendo_iscrizione_importo', true );

				if ( 'paid' === $pagamento ) {
					echo esc_html( $importo > 0 ? 'Pagata — ' . crescendo_donazione_importo( $importo ) : 'Pagata' );
				} elseif ( 'pending' === $pagamento ) {
					echo esc_html( $importo > 0 ? 'In attesa — ' . crescendo_donazione_importo( $importo ) : 'In attesa' );
				} elseif ( 'failed' === $pagamento ) {
					esc_html_e( 'Errore', 'crescendo' );
				} else {
					echo '—';
				}
				break;

			case 'crescendo_stato':
				$stato = (string) get_post_meta( $post_id, CRESCENDO_ISCRIZIONE_STATO_META, true );
				$stati = crescendo_modulo_stati();
				echo esc_html( $stati[ $stato ] ?? $stati['nuova'] );
				break;
		}
	},
	10,
	2
);

add_action(
	'restrict_manage_posts',
	static function ( string $post_type ): void {
		if ( CRESCENDO_ISCRIZIONE_CPT !== $post_type ) {
			return;
		}

		$moduli  = get_posts(
			array(
				'post_type'      => CRESCENDO_MODULO_CPT,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		$corrente = isset( $_GET['crescendo_modulo'] ) ? absint( $_GET['crescendo_modulo'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<select name="crescendo_modulo">
			<option value="0"><?php esc_html_e( 'Tutti i moduli', 'crescendo' ); ?></option>
			<?php foreach ( $moduli as $modulo ) : ?>
				<option value="<?php echo esc_attr( (string) $modulo->ID ); ?>" <?php selected( $corrente, $modulo->ID ); ?>><?php echo esc_html( $modulo->post_title ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		// get_current_screen() qui può non essere ancora disponibile: la
		// schermata si controlla dal tipo di contenuto della query e da $pagenow.
		global $pagenow;

		if ( 'edit.php' !== $pagenow || CRESCENDO_ISCRIZIONE_CPT !== (string) $query->get( 'post_type' ) ) {
			return;
		}

		$modulo = isset( $_GET['crescendo_modulo'] ) ? absint( $_GET['crescendo_modulo'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $modulo > 0 ) {
			$meta_query = array_values(
				array_filter(
					(array) $query->get( 'meta_query' ),
					static fn( $clausola ): bool => is_array( $clausola ) && array() !== $clausola
				)
			);
			$meta_query[] = array(
				'key'   => CRESCENDO_ISCRIZIONE_MODULO_META,
				'value' => $modulo,
				'type'  => 'NUMERIC',
			);

			$query->set( 'meta_query', $meta_query );
		}
	}
);

add_action(
	'manage_posts_extra_tablenav',
	static function ( string $which ): void {
		global $typenow;

		if ( 'top' !== $which || CRESCENDO_ISCRIZIONE_CPT !== $typenow ) {
			return;
		}

		$modulo = isset( $_GET['modulo'] ) ? absint( $_GET['modulo'] ) : 0;
		$url    = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'crescendo_esporta_iscrizioni',
					'modulo' => $modulo,
				),
				admin_url( 'admin-post.php' )
			),
			'crescendo_esporta_iscrizioni'
		);
		?>
		<div class="alignleft actions">
			<a class="button" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'Esporta CSV', 'crescendo' ); ?></a>
		</div>
		<?php
	}
);

/**
 * Protegge una cella CSV dall'interpretazione come formula.
 *
 * @param string $value Valore.
 * @return string
 */
function crescendo_csv_cell( string $value ): string {
	if ( '' === $value ) {
		return $value;
	}

	$first = $value[0];

	if ( in_array( $first, array( '=', '@', "\t", "\r" ), true ) ) {
		return "'" . $value;
	}

	// I numeri di telefono che iniziano con + e i numeri negativi restano leggibili.
	if ( in_array( $first, array( '+', '-' ), true ) && ! preg_match( '/^[+-]\d[\d\s().-]*$/', $value ) ) {
		return "'" . $value;
	}

	return $value;
}

add_action(
	'admin_post_crescendo_esporta_iscrizioni',
	static function (): void {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per esportare le iscrizioni.', 'crescendo' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'crescendo_esporta_iscrizioni' );

		$modulo_id = isset( $_GET['modulo'] ) ? absint( $_GET['modulo'] ) : 0;
		$args      = array(
			'post_type'      => CRESCENDO_ISCRIZIONE_CPT,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		if ( $modulo_id > 0 ) {
			$args['meta_query'] = array(
				array(
					'key'   => CRESCENDO_ISCRIZIONE_MODULO_META,
					'value' => $modulo_id,
					'type'  => 'NUMERIC',
				),
			);
		}

		$iscrizioni = get_posts( $args );

		// Colonne: quelle attuali del modulo, poi eventuali campi rimossi ma presenti nelle risposte.
		$colonne = array();

		if ( $modulo_id > 0 ) {
			foreach ( crescendo_modulo_campi( $modulo_id ) as $campo ) {
				$colonne[ $campo['key'] ] = $campo['label'];
			}
		}

		foreach ( $iscrizioni as $iscrizione ) {
			$valori = get_post_meta( $iscrizione->ID, CRESCENDO_ISCRIZIONE_VALORI_META, true );

			if ( ! is_array( $valori ) ) {
				continue;
			}

			foreach ( $valori as $valore ) {
				if ( ! is_array( $valore ) ) {
					continue;
				}

				$key = sanitize_key( (string) ( $valore['key'] ?? '' ) );

				if ( '' !== $key && ! isset( $colonne[ $key ] ) ) {
					$colonne[ $key ] = (string) ( $valore['label'] ?? $key );
				}
			}
		}

		$filename = 'iscrizioni';

		if ( $modulo_id > 0 ) {
			$filename .= '-' . sanitize_title( get_the_title( $modulo_id ) );
		}

		$filename .= '-' . gmdate( 'Y-m-d' ) . '.csv';

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );

		if ( false === $out ) {
			exit;
		}

		// BOM per Excel.
		fwrite( $out, "\xEF\xBB\xBF" );

		$headers = array_merge( array( __( 'Data', 'crescendo' ), __( 'Stato', 'crescendo' ), __( 'Modulo', 'crescendo' ), __( 'Pagamento', 'crescendo' ), __( 'Importo', 'crescendo' ) ), array_values( $colonne ) );
		$headers = array_map( 'crescendo_csv_cell', $headers );
		fputcsv( $out, $headers, ';' );

		$stati = crescendo_modulo_stati();

		foreach ( $iscrizioni as $iscrizione ) {
			$valori  = get_post_meta( $iscrizione->ID, CRESCENDO_ISCRIZIONE_VALORI_META, true );
			$valori  = is_array( $valori ) ? $valori : array();
			$per_key = array();

			foreach ( $valori as $valore ) {
				if ( ! is_array( $valore ) ) {
					continue;
				}

				$key = sanitize_key( (string) ( $valore['key'] ?? '' ) );

				if ( 'file' === ( $valore['tipo'] ?? '' ) ) {
					$file           = is_array( $valore['file'] ?? null ) ? $valore['file'] : array();
					$per_key[ $key ] = (string) ( $file['name'] ?? '' );
				} elseif ( in_array( ( $valore['tipo'] ?? '' ), array( 'checkbox', 'privacy' ), true ) ) {
					$per_key[ $key ] = '1' === (string) ( $valore['valore'] ?? '' ) ? __( 'Sì', 'crescendo' ) : __( 'No', 'crescendo' );
				} else {
					$per_key[ $key ] = (string) ( $valore['valore'] ?? '' );
				}
			}

			$riga_modulo = (int) get_post_meta( $iscrizione->ID, CRESCENDO_ISCRIZIONE_MODULO_META, true );

			$riga_pagamento = (string) get_post_meta( $iscrizione->ID, '_crescendo_iscrizione_pagamento', true );
			$riga_importo   = (int) get_post_meta( $iscrizione->ID, '_crescendo_iscrizione_importo', true );
			$riga_label     = array(
				'paid'    => __( 'Pagata', 'crescendo' ),
				'pending' => __( 'In attesa', 'crescendo' ),
				'failed'  => __( 'Errore', 'crescendo' ),
			);

			$riga = array(
				get_the_date( 'Y-m-d H:i', $iscrizione ),
				$stati[ (string) get_post_meta( $iscrizione->ID, CRESCENDO_ISCRIZIONE_STATO_META, true ) ] ?? $stati['nuova'],
				$riga_modulo > 0 ? get_the_title( $riga_modulo ) : '',
				$riga_label[ $riga_pagamento ] ?? '',
				$riga_importo > 0 ? crescendo_donazione_importo( $riga_importo ) : '',
			);

			foreach ( array_keys( $colonne ) as $key ) {
				$riga[] = $per_key[ $key ] ?? '';
			}

			$riga = array_map( 'crescendo_csv_cell', $riga );
			fputcsv( $out, $riga, ';' );
		}

		fclose( $out );
		exit;
	}
);

/* -------------------------------------------------------------------------
 * Invio del modulo
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_nopriv_crescendo_modulo_invia', 'crescendo_modulo_handle_submit' );
add_action( 'admin_post_crescendo_modulo_invia', 'crescendo_modulo_handle_submit' );

/**
 * Normalizza l'URL di ritorno.
 *
 * @param string $raw Valore inviato.
 * @return string
 */
function crescendo_modulo_ritorno_url( string $raw ): string {
	$url  = esc_url_raw( wp_unslash( $raw ) );
	$host = $url ? wp_parse_url( $url, PHP_URL_HOST ) : '';
	$home = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$scheme = $url ? strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ) : '';

	if ( '' === $url || ! in_array( $scheme, array( 'http', 'https' ), true ) || ( $host && $host !== $home ) ) {
		return home_url( '/' );
	}

	return $url;
}

/**
 * Reindirizza con un errore temporaneo.
 *
 * @param int                  $modulo_id Modulo.
 * @param string               $ritorno URL di ritorno.
 * @param array<string,string> $errori Errori per campo.
 * @param array<string,string> $valori Valori da ripresentare.
 * @param string               $generale Errore generale.
 * @return never
 */
function crescendo_modulo_redirect_errore( int $modulo_id, string $ritorno, array $errori = array(), array $valori = array(), string $generale = '' ): void {
	$token = wp_generate_password( 20, false, false );

	set_transient(
		'crescendo_modulo_err_' . $token,
		array(
			'errori'   => $errori,
			'valori'   => $valori,
			'generale' => $generale,
		),
		10 * MINUTE_IN_SECONDS
	);

	$url = add_query_arg(
		array(
			'modulo_esito' => 'errore',
			'modulo_token' => $token,
		),
		$ritorno
	);

	wp_safe_redirect( $url . '#crescendo-modulo-' . $modulo_id );
	exit;
}

/**
 * Gestisce l'invio di un modulo.
 *
 * @return never
 */
function crescendo_modulo_handle_submit(): void {
	$modulo_id = isset( $_POST['modulo_id'] ) ? absint( $_POST['modulo_id'] ) : 0;
	$ritorno   = crescendo_modulo_ritorno_url( (string) ( $_POST['crescendo_ritorno'] ?? '' ) );

	$modulo_post = $modulo_id > 0 ? get_post( $modulo_id ) : null;

	if ( ! $modulo_post || CRESCENDO_MODULO_CPT !== $modulo_post->post_type || 'publish' !== $modulo_post->post_status ) {
		wp_safe_redirect( $ritorno );
		exit;
	}

	$nonce = isset( $_POST['_crescendo_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['_crescendo_nonce'] ) ) : '';

	if ( ! wp_verify_nonce( $nonce, 'crescendo_modulo_invia_' . $modulo_id ) ) {
		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'La sessione è scaduta. Ricarica la pagina e riprova.', 'crescendo' ) );
	}

	// Honeypot: se è compilato, fingiamo che sia andata bene ma non salviamo nulla.
	if ( ! empty( $_POST['crescendo_sito'] ) ) {
		wp_safe_redirect( add_query_arg( 'modulo_esito', 'ok', $ritorno ) . '#crescendo-modulo-' . $modulo_id );
		exit;
	}

	if ( ! crescendo_rate_limit_check( 'modulo_' . $modulo_id, 8, 10 * MINUTE_IN_SECONDS ) ) {
		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'Hai inviato troppe richieste. Attendi qualche minuto e riprova.', 'crescendo' ) );
	}

	$settings = crescendo_modulo_impostazioni( $modulo_id );

	if ( ! crescendo_modulo_aperto( $modulo_id ) ) {
		$crescendo_messaggio_chiuso = crescendo_modulo_pieno( $modulo_id )
			? sprintf(
				/* translators: %d: numero massimo di partecipanti */
				__( 'Iscrizioni chiuse: raggiunto il numero massimo di %d partecipanti.', 'crescendo' ),
				(int) ( $settings['limite'] ?? 0 )
			)
			: (string) $settings['messaggio_chiuso'];

		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), $crescendo_messaggio_chiuso );
	}

	$ts  = isset( $_POST['crescendo_ts'] ) ? absint( $_POST['crescendo_ts'] ) : 0;
	$ora = time();

	if ( $ts <= 0 || ( $ora - $ts ) < 3 || ( $ora - $ts ) > 86400 ) {
		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'Attendi un istante e invia di nuovo il modulo.', 'crescendo' ) );
	}

	$campi = crescendo_modulo_campi( $modulo_id );

	if ( ! $campi ) {
		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'Questo modulo non ha ancora campi.', 'crescendo' ) );
	}

	$post_campi = isset( $_POST['campi'] ) && is_array( $_POST['campi'] ) ? wp_unslash( $_POST['campi'] ) : array();

	$valori     = array();
	$snapshot   = array();
	$errori     = array();
	$file_tmp   = array();
	$file_fatti = array();

	foreach ( $campi as $campo ) {
		$key   = $campo['key'];
		$label = $campo['label'];
		$type  = $campo['type'];

		if ( 'file' === $type ) {
			$file = $_FILES[ 'crescendo_file_' . $key ] ?? null;

			if ( ! is_array( $file ) || UPLOAD_ERR_NO_FILE === (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
				if ( ! empty( $campo['required'] ) ) {
					$errori[ $key ] = sprintf(
						/* translators: %s: etichetta del campo */
						__( 'Allega «%s».', 'crescendo' ),
						$label
					);
				} else {
					$snapshot[ $key ] = array(
						'key'   => $key,
						'label' => $label,
						'tipo'  => 'file',
						'file'  => array(),
					);
				}

				continue;
			}

			$check = crescendo_modulo_valida_file( $file );

			if ( is_wp_error( $check ) ) {
				$errori[ $key ] = $check->get_error_message();
				continue;
			}

			$file_tmp[ $key ] = array(
				'file' => $file,
				'ext'  => $check['ext'],
				'type' => $check['type'],
			);

			continue;
		}

		$raw   = $post_campi[ $key ] ?? '';
		$raw   = is_scalar( $raw ) ? (string) $raw : '';
		$value = '';

		switch ( $type ) {
			case 'email':
				$value = sanitize_email( $raw );
				if ( '' !== trim( $raw ) && ! is_email( $value ) ) {
					$errori[ $key ] = __( 'Inserisci un indirizzo e-mail valido.', 'crescendo' );
				}
				break;

			case 'tel':
				$value = sanitize_text_field( $raw );
				break;

			case 'number':
				$value = sanitize_text_field( $raw );
				if ( '' !== $value && ! preg_match( '/^-?\d+([.,]\d+)?$/', $value ) ) {
					$errori[ $key ] = __( 'Inserisci un numero.', 'crescendo' );
				}
				break;

			case 'date':
				$value = sanitize_text_field( $raw );
				if ( '' !== $value && ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
					$errori[ $key ] = __( 'Inserisci una data valida.', 'crescendo' );
				}
				break;

			case 'textarea':
				$value = sanitize_textarea_field( $raw );
				break;

			case 'select':
			case 'radio':
				$value = sanitize_text_field( $raw );
				if ( '' !== $value && ! in_array( $value, $campo['options'], true ) ) {
					$errori[ $key ] = __( 'Scegli una delle opzioni disponibili.', 'crescendo' );
				}
				break;

			case 'checkbox':
				$value = '' !== $raw ? '1' : '';
				break;

			case 'privacy':
				$value = '' !== $raw ? '1' : '';
				if ( '1' !== $value ) {
					$errori[ $key ] = __( 'Devi accettare l\'informativa privacy per continuare.', 'crescendo' );
				}
				break;

			default:
				$value = sanitize_text_field( $raw );
				break;
		}

		if ( ! empty( $campo['required'] ) && '' === trim( $value ) && ! isset( $errori[ $key ] ) ) {
			$errori[ $key ] = sprintf(
				/* translators: %s: etichetta del campo */
				__( 'Compila «%s».', 'crescendo' ),
				$label
			);
		}

		$valori[ $key ]   = $value;
		$snapshot[ $key ] = array(
			'key'    => $key,
			'label'  => $label,
			'tipo'   => $type,
			'valore' => $value,
		);
	}

	if ( $errori ) {
		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, $errori, $valori, __( 'Controlla i campi evidenziati e invia di nuovo.', 'crescendo' ) );
	}

	// Sposta i file solo quando tutti i campi sono validi.
	foreach ( $file_tmp as $key => $dati ) {
		$salvato = crescendo_modulo_salva_file( $dati['file'], $dati['ext'], $dati['type'] );

		if ( is_wp_error( $salvato ) ) {
			$errori[ $key ] = $salvato->get_error_message();
			break;
		} else {
			$file_fatti[] = (string) $salvato['path'];

			$campo = null;

			foreach ( $campi as $riga ) {
				if ( $riga['key'] === $key ) {
					$campo = $riga;
					break;
				}
			}

			$snapshot[ $key ] = array(
				'key'   => $key,
				'label' => (string) ( $campo['label'] ?? $key ),
				'tipo'  => 'file',
				'file'  => $salvato,
			);
		}
	}

	if ( $errori ) {
		foreach ( $file_fatti as $path ) {
			$full = crescendo_modulo_file_path( $path );

			if ( '' !== $full && file_exists( $full ) ) {
				unlink( $full );
			}
		}

		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, $errori, $valori, __( 'Non siamo riusciti a caricare un file. Riprova.', 'crescendo' ) );
	}

	// Ordina lo snapshot nello stesso ordine dei campi.
	$ordinato = array();

	foreach ( $campi as $campo ) {
		if ( isset( $snapshot[ $campo['key'] ] ) ) {
			$ordinato[ $campo['key'] ] = $snapshot[ $campo['key'] ];
		}
	}

	$email     = '';
	$nome      = '';
	$cognome   = '';

	foreach ( $ordinato as $valore ) {
		if ( 'email' === $valore['tipo'] && '' === $email && is_email( (string) $valore['valore'] ) ) {
			$email = (string) $valore['valore'];
		}

		$etichetta = strtolower( (string) $valore['label'] );

		if ( 'file' === $valore['tipo'] || 'privacy' === $valore['tipo'] ) {
			continue;
		}

		if ( '' === $cognome && str_contains( $etichetta, 'cognome' ) ) {
			$cognome = trim( (string) $valore['valore'] );
		} elseif ( '' === $nome && str_contains( $etichetta, 'nome' ) ) {
			$nome = trim( (string) $valore['valore'] );
		}
	}

	$titolo_iscritto = trim( $nome . ' ' . $cognome );

	if ( '' === $titolo_iscritto ) {
		foreach ( $ordinato as $valore ) {
			if ( ! in_array( $valore['tipo'], array( 'file', 'privacy', 'checkbox' ), true ) && '' !== trim( (string) $valore['valore'] ) ) {
				$titolo_iscritto = trim( (string) $valore['valore'] );
				break;
			}
		}
	}

	$iscrizione_id = wp_insert_post(
		array(
			'post_type'    => CRESCENDO_ISCRIZIONE_CPT,
			'post_status'  => 'publish',
			'post_title'   => '' !== $titolo_iscritto ? $titolo_iscritto : __( 'Iscrizione', 'crescendo' ),
			'post_content' => crescendo_modulo_riepilogo_testo( $ordinato ),
		),
		true
	);

	if ( is_wp_error( $iscrizione_id ) ) {
		foreach ( $file_fatti as $path ) {
			$full = crescendo_modulo_file_path( $path );
			if ( '' !== $full && file_exists( $full ) ) {
				unlink( $full );
			}
		}

		crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'Qualcosa non ha funzionato. Riprova tra poco.', 'crescendo' ) );
	}

	update_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_MODULO_META, $modulo_id );
	update_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_VALORI_META, $ordinato );
	update_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_EMAIL_META, $email );
	update_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_STATO_META, 'nuova' );

	// Se nel frattempo qualcuno ha preso l'ultimo posto, questa iscrizione
	// non vale: la togliamo e avvisiamo.
	$limite = (int) ( $settings['limite'] ?? 0 );

	if ( $limite > 0 && crescendo_modulo_posti_occupati( $modulo_id ) > $limite ) {
		wp_delete_post( $iscrizione_id, true );

		foreach ( $file_fatti as $path ) {
			$full = crescendo_modulo_file_path( $path );

			if ( '' !== $full && file_exists( $full ) ) {
				unlink( $full );
			}
		}

		crescendo_modulo_redirect_errore(
			$modulo_id,
			$ritorno,
			array(),
			array(),
			sprintf(
				/* translators: %d: numero massimo di partecipanti */
				__( 'Iscrizioni chiuse: raggiunto il numero massimo di %d partecipanti.', 'crescendo' ),
				$limite
			)
		);
	}

	$quota = (float) ( $settings['quota'] ?? 0 );

	if ( $quota > 0 ) {
		$importo = (int) round( $quota * 100 );

		update_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', 'pending' );
		update_post_meta( $iscrizione_id, '_crescendo_iscrizione_importo', $importo );
		update_post_meta( $iscrizione_id, '_crescendo_iscrizione_quota', $quota );

		if ( ! crescendo_stripe_configurato() ) {
			update_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', 'failed' );
			crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'I pagamenti non sono ancora attivi. Riprova più tardi.', 'crescendo' ) );
		}

		$success = add_query_arg(
			array(
				'modulo_esito' => 'ok',
				'session_id'   => '__SESSION__',
			),
			$ritorno
		);
		$success = str_replace( '__SESSION__', '{CHECKOUT_SESSION_ID}', $success );

		$checkout = array(
			'mode'                => 'payment',
			'submit_type'         => 'pay',
			'locale'              => 'it',
			'client_reference_id' => (string) $iscrizione_id,
			'success_url'         => $success,
			'cancel_url'          => add_query_arg( 'modulo_esito', 'annullato', $ritorno ),
			'metadata'            => array(
				'iscrizione_id' => (string) $iscrizione_id,
				'modulo_id'     => (string) $modulo_id,
			),
			'payment_intent_data' => array(
				'metadata' => array(
					'iscrizione_id' => (string) $iscrizione_id,
					'modulo_id'     => (string) $modulo_id,
				),
			),
			'line_items'          => array(
				array(
					'quantity'   => 1,
					'price_data' => array(
						'currency'     => 'eur',
						'unit_amount'  => $importo,
						'product_data' => array(
							'name'        => sprintf( 'Iscrizione — %s', get_the_title( $modulo_id ) ),
							'description' => __( 'Quota di partecipazione', 'crescendo' ),
						),
					),
				),
			),
		);

		if ( is_email( $email ) ) {
			$checkout['customer_email']                   = $email;
			$checkout['payment_intent_data']['receipt_email'] = $email;
		}

		$session = crescendo_stripe_api( 'POST', '/v1/checkout/sessions', $checkout );
		$checkout_url = is_array( $session ) ? (string) ( $session['url'] ?? '' ) : '';

		if ( is_wp_error( $session ) || '' === $checkout_url || ! wp_http_validate_url( $checkout_url ) ) {
			update_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', 'failed' );
			update_post_meta( $iscrizione_id, '_crescendo_iscrizione_errore', is_wp_error( $session ) ? $session->get_error_message() : 'Risposta Stripe senza URL' );
			crescendo_modulo_redirect_errore( $modulo_id, $ritorno, array(), array(), __( 'Non è stato possibile avviare il pagamento. Riprova.', 'crescendo' ) );
		}

		update_post_meta( $iscrizione_id, '_crescendo_iscrizione_sessione', (string) ( $session['id'] ?? '' ) );

		wp_redirect( $checkout_url, 303 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- URL Stripe validata.
		exit;
	}

	crescendo_modulo_invia_email( $iscrizione_id, $modulo_id, $ordinato, $email, $settings );

	wp_safe_redirect( add_query_arg( 'modulo_esito', 'ok', $ritorno ) . '#crescendo-modulo-' . $modulo_id );
	exit;
}

/**
 * Testo di riepilogo.
 *
 * @param array<string, array<string, mixed>> $valori Risposte.
 * @return string
 */
function crescendo_modulo_riepilogo_testo( array $valori ): string {
	$righe = array();

	foreach ( $valori as $valore ) {
		$label = (string) ( $valore['label'] ?? '' );
		$tipo  = (string) ( $valore['tipo'] ?? '' );
		$testo = 'file' === $tipo ? (string) ( $valore['file']['name'] ?? '' ) : (string) ( $valore['valore'] ?? '' );

		if ( in_array( $tipo, array( 'checkbox', 'privacy' ), true ) ) {
			$testo = '1' === $testo ? __( 'Sì', 'crescendo' ) : __( 'No', 'crescendo' );
		}

		$righe[] = $label . ': ' . ( '' !== $testo ? $testo : '—' );
	}

	return implode( "\n", $righe );
}

/**
 * Invia le e-mail di notifica e conferma.
 *
 * @param int                                 $iscrizione_id ID iscrizione.
 * @param int                                 $modulo_id Modulo.
 * @param array<string, array<string, mixed>> $valori Risposte.
 * @param string                              $email E-mail iscritto.
 * @param array<string, mixed>                $settings Impostazioni.
 * @return void
 */
/**
 * Segna un'iscrizione come pagata e manda le email (una sola volta).
 *
 * @param int                  $iscrizione_id ID iscrizione.
 * @param array<string, mixed> $session       Sessione Stripe.
 */
function crescendo_iscrizione_marca_pagata( int $iscrizione_id, array $session ): void {
	if ( CRESCENDO_ISCRIZIONE_CPT !== get_post_type( $iscrizione_id ) ) {
		return;
	}

	if ( 'paid' === (string) get_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', true ) ) {
		return;
	}

	update_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', 'paid' );
	update_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagata', time() );
	update_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento_id', (string) ( $session['payment_intent'] ?? '' ) );

	if ( isset( $session['amount_total'] ) ) {
		update_post_meta( $iscrizione_id, '_crescendo_iscrizione_importo', (int) $session['amount_total'] );
	}

	$modulo_id = (int) get_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_MODULO_META, true );
	$valori    = get_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_VALORI_META, true );
	$email     = (string) get_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_EMAIL_META, true );

	if ( $modulo_id > 0 && is_array( $valori ) ) {
		$settings = crescendo_modulo_impostazioni( $modulo_id );

		crescendo_modulo_invia_email( $iscrizione_id, $modulo_id, $valori, $email, $settings );
	}
}

/**
 * Trova un'iscrizione dalla sessione Stripe.
 *
 * @param string $session_id ID sessione.
 * @return int
 */
function crescendo_iscrizione_da_sessione( string $session_id ): int {
	if ( '' === $session_id ) {
		return 0;
	}

	$trovate = get_posts(
		array(
			'post_type'      => CRESCENDO_ISCRIZIONE_CPT,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_crescendo_iscrizione_sessione', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $session_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	return $trovate ? (int) $trovate[0] : 0;
}

function crescendo_modulo_invia_email( int $iscrizione_id, int $modulo_id, array $valori, string $email, array $settings ): void {
	$modulo_titolo = get_the_title( $modulo_id );
	$riepilogo     = crescendo_modulo_riepilogo_testo( $valori );

	if ( 'paid' === (string) get_post_meta( $iscrizione_id, '_crescendo_iscrizione_pagamento', true ) ) {
		$importo = (int) get_post_meta( $iscrizione_id, '_crescendo_iscrizione_importo', true );

		if ( $importo > 0 ) {
			$riepilogo .= "\n\n" . sprintf(
				/* translators: importo */
				__( 'Quota di partecipazione: %s — pagata.', 'crescendo' ),
				crescendo_donazione_importo( $importo )
			);
		}
	}
	$destinatario = (string) ( crescendo_site()['email'] ?? '' );

	if ( ! is_email( $destinatario ) ) {
		$destinatario = (string) get_option( 'admin_email' );
	}

	$headers = array();

	if ( is_email( $email ) ) {
		$headers[] = 'Reply-To: ' . $email;
	}

	$notifica = sprintf(
		/* translators: %s: nome del modulo */
		__( 'Nuova iscrizione a «%s».', 'crescendo' ),
		$modulo_titolo
	) . "\n\n" . $riepilogo . "\n\n" . __( 'Apri in bacheca:', 'crescendo' ) . ' ' . admin_url( 'post.php?post=' . $iscrizione_id . '&action=edit' );

	wp_mail(
		$destinatario,
		sprintf(
			/* translators: %s: nome del modulo */
			__( 'Nuova iscrizione — %s', 'crescendo' ),
			$modulo_titolo
		),
		$notifica,
		$headers
	);

	if ( ! empty( $settings['conferma'] ) && is_email( $email ) ) {
		$conferma = (string) ( $settings['messaggio'] ?? '' ) . "\n\n" . $riepilogo;

		wp_mail(
			$email,
			sprintf(
				/* translators: %s: nome del modulo */
				__( 'Iscrizione ricevuta — %s', 'crescendo' ),
				$modulo_titolo
			),
			$conferma
		);
	}
}

/* -------------------------------------------------------------------------
 * File privati
 * ---------------------------------------------------------------------- */

/**
 * Valida un file caricato.
 *
 * @param array<string, mixed> $file Voce di $_FILES.
 * @return array<string, string>|WP_Error
 */
function crescendo_modulo_valida_file( array $file ) {
	if ( ! empty( $file['error'] ) && UPLOAD_ERR_OK !== (int) $file['error'] ) {
		return new WP_Error( 'crescendo_caricamento', __( 'Il caricamento non è riuscito. Riprova.', 'crescendo' ) );
	}

	$size = (int) ( $file['size'] ?? 0 );

	if ( $size <= 0 ) {
		return new WP_Error( 'crescendo_vuoto', __( 'Il file è vuoto.', 'crescendo' ) );
	}

	if ( $size > CRESCENDO_MODULO_FILE_MAX ) {
		return new WP_Error( 'crescendo_grande', __( 'Il file supera il limite di 5 MB.', 'crescendo' ) );
	}

	$tmp  = (string) ( $file['tmp_name'] ?? '' );
	$name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );

	if ( '' === $tmp || ! is_uploaded_file( $tmp ) ) {
		return new WP_Error( 'crescendo_caricamento', __( 'Il caricamento non è riuscito. Riprova.', 'crescendo' ) );
	}

	$mimes = array(
		'pdf'              => 'application/pdf',
		'jpg|jpeg|jpe'     => 'image/jpeg',
		'png'              => 'image/png',
		'webp'             => 'image/webp',
	);

	$check = wp_check_filetype_and_ext( $tmp, $name, $mimes );

	if ( empty( $check['ext'] ) || empty( $check['type'] ) ) {
		return new WP_Error( 'crescendo_tipo', __( 'Puoi caricare solo PDF o immagini (JPG, PNG, WebP).', 'crescendo' ) );
	}

	return array(
		'ext'  => (string) $check['ext'],
		'type' => (string) $check['type'],
	);
}

/**
 * Sposta un file nell'archivio privato.
 *
 * @param array<string, mixed> $file Voce di $_FILES.
 * @param string               $ext Estensione validata.
 * @param string               $type MIME validato.
 * @return array<string, mixed>|WP_Error
 */
function crescendo_modulo_salva_file( array $file, string $ext, string $type ) {
	$base = crescendo_modulo_file_base();

	if ( '' === $base ) {
		return new WP_Error( 'crescendo_cartella', __( 'Impossibile creare l\'archivio dei file.', 'crescendo' ) );
	}

	$filename = wp_generate_password( 28, false, false ) . '.' . $ext;
	$dest     = trailingslashit( $base ) . $filename;
	$tmp      = (string) ( $file['tmp_name'] ?? '' );

	if ( ! move_uploaded_file( $tmp, $dest ) ) {
		return new WP_Error( 'crescendo_spostamento', __( 'Impossibile salvare il file.', 'crescendo' ) );
	}

	@chmod( $dest, 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

	return array(
		'path' => CRESCENDO_MODULO_FILE_DIR . '/' . $filename,
		'name' => sanitize_file_name( (string) ( $file['name'] ?? $filename ) ),
		'size' => (int) ( $file['size'] ?? 0 ),
		'type' => $type,
	);
}

/**
 * Cartella privata dei file, creata e protetta.
 *
 * @return string Percorso assoluto, vuoto in caso di errore.
 */
function crescendo_modulo_file_base(): string {
	$uploads = wp_upload_dir();

	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}

	$base = trailingslashit( (string) $uploads['basedir'] ) . CRESCENDO_MODULO_FILE_DIR;

	if ( ! wp_mkdir_p( $base ) ) {
		return '';
	}

	$htaccess = trailingslashit( $base ) . '.htaccess';

	if ( ! file_exists( $htaccess ) ) {
		$rules = "# Archivio privato Crescendo.\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n";
		@file_put_contents( $htaccess, $rules ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	$index = trailingslashit( $base ) . 'index.php';

	if ( ! file_exists( $index ) ) {
		@file_put_contents( $index, "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}

	return $base;
}

/**
 * Percorso assoluto di un file salvato.
 *
 * @param string $relative Percorso relativo (es. crescendo-moduli/abc.pdf).
 * @return string
 */
function crescendo_modulo_file_path( string $relative ): string {
	$uploads = wp_upload_dir();

	if ( ! empty( $uploads['error'] ) ) {
		return '';
	}

	return trailingslashit( (string) $uploads['basedir'] ) . ltrim( $relative, '/\\' );
}

/**
 * URL di download protetto per un file di una iscrizione.
 *
 * @param int    $iscrizione_id ID iscrizione.
 * @param string $campo Chiave del campo.
 * @return string
 */
function crescendo_modulo_file_url( int $iscrizione_id, string $campo ): string {
	$url = add_query_arg(
		array(
			'action'      => 'crescendo_scarica_file',
			'iscrizione'  => $iscrizione_id,
			'campo'       => sanitize_key( $campo ),
		),
		admin_url( 'admin-post.php' )
	);

	return wp_nonce_url( $url, 'crescendo_scarica_' . $iscrizione_id . '_' . sanitize_key( $campo ) );
}

add_action(
	'admin_post_crescendo_scarica_file',
	static function (): void {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per scaricare questo file.', 'crescendo' ), '', array( 'response' => 403 ) );
		}

		$iscrizione_id = isset( $_GET['iscrizione'] ) ? absint( $_GET['iscrizione'] ) : 0;
		$campo         = isset( $_GET['campo'] ) ? sanitize_key( (string) $_GET['campo'] ) : '';

		check_admin_referer( 'crescendo_scarica_' . $iscrizione_id . '_' . $campo );

		$valori = get_post_meta( $iscrizione_id, CRESCENDO_ISCRIZIONE_VALORI_META, true );

		if ( ! is_array( $valori ) || ! isset( $valori[ $campo ] ) || ! is_array( $valori[ $campo ] ) ) {
			wp_die( esc_html__( 'File non trovato.', 'crescendo' ), '', array( 'response' => 404 ) );
		}

		$file = $valori[ $campo ]['file'] ?? null;

		if ( ! is_array( $file ) || empty( $file['path'] ) ) {
			wp_die( esc_html__( 'File non trovato.', 'crescendo' ), '', array( 'response' => 404 ) );
		}

		$base = realpath( crescendo_modulo_file_base() );
		$full = realpath( crescendo_modulo_file_path( (string) $file['path'] ) );

		if ( false === $base || false === $full || 0 !== strpos( $full, $base . DIRECTORY_SEPARATOR ) ) {
			wp_die( esc_html__( 'File non disponibile.', 'crescendo' ), '', array( 'response' => 404 ) );
		}

		nocache_headers();
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( (string) ( $file['name'] ?? basename( $full ) ) ) . '"' );
		header( 'Content-Length: ' . (string) filesize( $full ) );
		header( 'X-Content-Type-Options: nosniff' );

		readfile( $full );
		exit;
	}
);

add_action(
	'admin_notices',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || CRESCENDO_MODULO_CPT !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}

		echo '<div class="notice notice-info"><p>' . esc_html__( 'I campi del modulo si configurano nella sezione «Meta Box», in fondo alla pagina.', 'crescendo' ) . '</p></div>';
	}
);

/* -------------------------------------------------------------------------
 * Asset di bacheca
 * ---------------------------------------------------------------------- */

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || CRESCENDO_MODULO_CPT !== $screen->post_type ) {
			return;
		}

		$css = CRESCENDO_PLUGIN_DIR . 'assets/moduli-admin.css';
		$js  = CRESCENDO_PLUGIN_DIR . 'assets/moduli-admin.js';

		if ( file_exists( $css ) ) {
			wp_enqueue_style( 'crescendo-moduli-admin', CRESCENDO_PLUGIN_URL . 'assets/moduli-admin.css', array(), (string) filemtime( $css ) );
		}

		if ( file_exists( $js ) ) {
			wp_enqueue_script( 'crescendo-moduli-admin', CRESCENDO_PLUGIN_URL . 'assets/moduli-admin.js', array(), (string) filemtime( $js ), true );
		}
	}
);

/**
 * Spiegazione in cima alle schermate dei moduli e delle iscrizioni.
 */
add_action(
	'admin_notices',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return;
		}

		if ( in_array( $screen->id, array( 'modulo', 'edit-modulo' ), true ) ) {
			echo '<div class="notice notice-info"><p>';
			esc_html_e( 'Un modulo è fatto di due parti: i campi (nome, email, documenti…) e le impostazioni (quota, conferma, chiusura). Compilali e premi Pubblica: il modulo compare da solo nelle pagine collegate.', 'crescendo' );
			echo '</p></div>';
			return;
		}

		if ( 'edit-iscrizione' === $screen->id ) {
			echo '<div class="notice notice-info"><p>';
			esc_html_e( 'Qui arrivano le iscrizioni inviate dai moduli. Apri una riga per leggere le risposte: i documenti caricati restano nell’archivio privato e non finiscono nei Media. La colonna «Pagamento» dice se la quota è stata pagata.', 'crescendo' );
			echo '</p></div>';
		}
	}
);

/* -------------------------------------------------------------------------
 * Duplicazione di un modulo
 * ---------------------------------------------------------------------- */

/**
 * Crea una bozza copiando campi e impostazioni di un modulo.
 *
 * Non copia le iscrizioni: sono un altro tipo di contenuto e restano legate
 * al modulo originale. La copia nasce sempre in bozza, così non raccoglie
 * iscrizioni finché non viene pubblicata.
 *
 * @param int $modulo_id Modulo da copiare.
 * @return int ID della copia, oppure 0 se il modulo non esiste.
 */
function crescendo_duplica_modulo( int $modulo_id ): int {
	$originale = get_post( $modulo_id );

	if ( ! $originale || CRESCENDO_MODULO_CPT !== $originale->post_type ) {
		return 0;
	}

	$titolo = sprintf(
		/* translators: %s: titolo del modulo originale */
		__( 'Copia di %s', 'crescendo' ),
		get_the_title( $modulo_id )
	);

	$nuovo_id = wp_insert_post(
		array(
			'post_type'      => CRESCENDO_MODULO_CPT,
			'post_status'    => 'draft',
			'post_title'     => $titolo,
			'post_content'   => $originale->post_content,
			'post_excerpt'   => $originale->post_excerpt,
			'post_author'    => get_current_user_id(),
			'comment_status' => $originale->comment_status,
			'ping_status'    => $originale->ping_status,
		),
		true
	);

	if ( is_wp_error( $nuovo_id ) ) {
		return 0;
	}

	$nuovo_id = (int) $nuovo_id;
	$esclusi  = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_trash_meta_status', '_wp_trash_meta_time' );

	foreach ( get_post_meta( $modulo_id ) as $chiave => $valori ) {
		if ( in_array( $chiave, $esclusi, true ) ) {
			continue;
		}

		foreach ( (array) $valori as $valore ) {
			add_post_meta( $nuovo_id, $chiave, maybe_unserialize( $valore ) );
		}
	}

	return $nuovo_id;
}

/**
 * Azione "Duplica" nella lista dei moduli.
 */
add_filter(
	'post_row_actions',
	static function ( $actions, $post ) {
		if ( ! $post instanceof WP_Post || CRESCENDO_MODULO_CPT !== $post->post_type || ! current_user_can( 'edit_post', (int) $post->ID ) ) {
			return $actions;
		}

		$url = wp_nonce_url(
			admin_url( 'edit.php?post_type=' . CRESCENDO_MODULO_CPT . '&action=crescendo_duplica_modulo&post=' . (int) $post->ID ),
			'crescendo_duplica_modulo_' . (int) $post->ID
		);

		$actions['crescendo_duplica'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplica', 'crescendo' ) . '</a>';

		return $actions;
	},
	10,
	2
);

/**
 * Esegue la duplicazione e apre l'editor della copia.
 */
add_action(
	'admin_action_crescendo_duplica_modulo',
	static function (): void {
		$modulo_id = absint( $_GET['post'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'crescendo_duplica_modulo_' . $modulo_id );

		if ( ! current_user_can( 'edit_post', $modulo_id ) ) {
			wp_die( esc_html__( 'Non hai il permesso di duplicare questo modulo.', 'crescendo' ) );
		}

		$nuovo_id = crescendo_duplica_modulo( $modulo_id );

		if ( 0 === $nuovo_id ) {
			wp_die( esc_html__( 'Modulo non trovato.', 'crescendo' ) );
		}

		wp_safe_redirect(
			add_query_arg(
				'crescendo_duplicato',
				'1',
				admin_url( 'post.php?post=' . $nuovo_id . '&action=edit' )
			)
		);
		exit;
	}
);

/**
 * Conferma dopo la duplicazione.
 */
add_action(
	'admin_notices',
	static function (): void {
		if ( '1' !== (string) ( $_GET['crescendo_duplicato'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || CRESCENDO_MODULO_CPT !== $screen->post_type || 'post' !== $screen->base ) {
			return;
		}

		echo '<div class="notice notice-success is-dismissible"><p>';
		esc_html_e( 'Modulo duplicato come bozza: controlla i campi e le impostazioni, poi pubblica la copia.', 'crescendo' );
		echo '</p></div>';
	}
);
