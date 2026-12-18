<?php
/**
 * Moduli ed eventi come un'unica cosa: collegamento a due vie, nome e indirizzo
 * del modulo presi dall'evento, etichette riconoscibili nei selettori.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_MODULO_EVENTO_META = '_crescendo_modulo_evento_id';
const CRESCENDO_MODULO_SYNC_META   = '_crescendo_modulo_nome_da_evento';

/**
 * Titolo e slug del modulo ricavati dall'evento.
 *
 * @param int $evento_id Evento.
 * @return array{titolo:string,slug:string}
 */
function crescendo_modulo_dati_da_evento( int $evento_id ): array {
	$evento = get_post( $evento_id );

	if ( ! $evento || 'evento' !== $evento->post_type ) {
		return array( 'titolo' => '', 'slug' => '' );
	}

	$titolo_evento = get_the_title( $evento_id );
	$occhiello     = function_exists( 'crescendo_evento_occhiello' ) ? crescendo_evento_occhiello( $evento_id ) : '';
	$titolo        = '' !== $occhiello ? $titolo_evento . ' - ' . $occhiello : $titolo_evento;

	$slug_base = sanitize_title( $titolo_evento );
	$data      = (string) get_post_meta( $evento_id, '_crescendo_data_inizio', true );

	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $data, $m ) ) {
		$slug = $slug_base . '-' . $m[1] . '-' . $m[2] . '-' . $m[3];
	} else {
		$anno = function_exists( 'crescendo_evento_anno' ) ? crescendo_evento_anno( $evento_id ) : '';
		$slug = '' !== $anno ? $slug_base . '-' . $anno : $slug_base;
	}

	return array(
		'titolo' => trim( $titolo ),
		'slug'   => trim( $slug ),
	);
}

/**
 * Uno slug è già preso da un altro modulo?
 *
 * @param string $slug      Slug da verificare.
 * @param int    $modulo_id Modulo che si sta rinominando.
 * @return bool
 */
function crescendo_modulo_slug_occupato( string $slug, int $modulo_id ): bool {
	if ( '' === $slug ) {
		return true;
	}

	$trovato = get_page_by_path( $slug, OBJECT, 'modulo' );

	return $trovato && (int) $trovato->ID !== $modulo_id;
}

/**
 * Evento collegato a un modulo (meta diretto, con ricerca inversa per i vecchi).
 *
 * @param int $modulo_id Modulo.
 * @return int
 */
function crescendo_modulo_evento_collegato( int $modulo_id ): int {
	$evento_id = absint( get_post_meta( $modulo_id, CRESCENDO_MODULO_EVENTO_META, true ) );

	if ( $evento_id > 0 && 'evento' === get_post_type( $evento_id ) ) {
		return $evento_id;
	}

	$trovati = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_crescendo_modulo_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => (string) $modulo_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	return $trovati ? (int) $trovati[0] : 0;
}

/**
 * Etichetta completa di un modulo per i menu a tendina dell'editor.
 *
 * @param int $modulo_id Modulo.
 * @return string
 */
function crescendo_modulo_etichetta_selettore( int $modulo_id ): string {
	$modulo = get_post( $modulo_id );

	if ( ! $modulo || 'modulo' !== $modulo->post_type ) {
		return '';
	}

	$titolo    = '' !== $modulo->post_title ? $modulo->post_title : __( '(senza titolo)', 'crescendo' );
	$evento_id = crescendo_modulo_evento_collegato( $modulo_id );
	$centro    = __( 'senza evento', 'crescendo' );

	if ( $evento_id > 0 ) {
		$centro   = get_the_title( $evento_id );
		$data     = (string) get_post_meta( $evento_id, '_crescendo_data_inizio', true );
		$occhiello = function_exists( 'crescendo_evento_occhiello' ) ? crescendo_evento_occhiello( $evento_id ) : '';

		if ( '' !== $data ) {
			$centro .= ' · ' . date_i18n( 'd/m/Y', (int) strtotime( $data ) );
		}

		if ( '' !== $occhiello ) {
			$centro .= ' · ' . $occhiello;
		}
	}

	$stato = 'publish' === $modulo->post_status ? __( 'pubblicato', 'crescendo' ) : __( 'bozza', 'crescendo' );

	return sprintf( '%s — %s · %s (#%d)', $titolo, $centro, $stato, $modulo_id );
}

/**
 * Collega un modulo a un evento e aggiorna i meta in entrambi i sensi.
 *
 * Nome e slug vengono impostati una volta sola: dopo il primo collegamento
 * chi modifica il modulo può rinominarlo liberamente.
 *
 * @param int  $modulo_id       Modulo.
 * @param int  $evento_id       Evento, 0 per scollegare.
 * @param bool $nome_da_evento  Se impostare nome e slug dal evento.
 */
function crescendo_modulo_collega_evento( int $modulo_id, int $evento_id, bool $nome_da_evento = true ): void {
	static $occupato = false;

	if ( $occupato ) {
		return;
	}

	$modulo = get_post( $modulo_id );

	if ( ! $modulo || 'modulo' !== $modulo->post_type ) {
		return;
	}

	if ( $evento_id > 0 && 'evento' !== get_post_type( $evento_id ) ) {
		$evento_id = 0;
	}

	$occupato      = true;
	$evento_vecchio = absint( get_post_meta( $modulo_id, CRESCENDO_MODULO_EVENTO_META, true ) );

	if ( $evento_vecchio > 0 && $evento_vecchio !== $evento_id ) {
		if ( absint( get_post_meta( $evento_vecchio, '_crescendo_modulo_id', true ) ) === $modulo_id ) {
			delete_post_meta( $evento_vecchio, '_crescendo_modulo_id' );
		}
	}

	if ( $evento_id > 0 ) {
		// Se l'evento aveva già un modulo, quello non è più collegato.
		$modulo_precedente = absint( get_post_meta( $evento_id, '_crescendo_modulo_id', true ) );

		if ( $modulo_precedente > 0 && $modulo_precedente !== $modulo_id ) {
			delete_post_meta( $modulo_precedente, CRESCENDO_MODULO_EVENTO_META );
		}

		update_post_meta( $modulo_id, CRESCENDO_MODULO_EVENTO_META, $evento_id );

		if ( $modulo_precedente !== $modulo_id ) {
			update_post_meta( $evento_id, '_crescendo_modulo_id', $modulo_id );
		}

		if ( $nome_da_evento && '1' !== (string) get_post_meta( $modulo_id, CRESCENDO_MODULO_SYNC_META, true ) ) {
			$dati = crescendo_modulo_dati_da_evento( $evento_id );
			$slug = $dati['slug'];

			if ( '' !== $slug && crescendo_modulo_slug_occupato( $slug, $modulo_id ) ) {
				$slug .= '-' . $evento_id;
			}

			$aggiorna = array();

			if ( '' !== $dati['titolo'] && $dati['titolo'] !== $modulo->post_title ) {
				$aggiorna['post_title'] = $dati['titolo'];
			}

			if ( '' !== $slug && $slug !== $modulo->post_name ) {
				$aggiorna['post_name'] = $slug;
			}

			if ( $aggiorna ) {
				wp_update_post( array_merge( array( 'ID' => $modulo_id ), $aggiorna ) );
			}

			update_post_meta( $modulo_id, CRESCENDO_MODULO_SYNC_META, '1' );
		}
	} else {
		delete_post_meta( $modulo_id, CRESCENDO_MODULO_EVENTO_META );
	}

	$occupato = false;
}

/**
 * Tiene allineati i due meta quando si collega dall'evento o dal modulo.
 */
function crescendo_modulo_sync_meta_collegamento( $meta_id, int $post_id, string $meta_key, $meta_value ): void {
	if ( '_crescendo_modulo_id' === $meta_key && 'evento' === get_post_type( $post_id ) ) {
		crescendo_modulo_collega_evento( absint( $meta_value ), $post_id );
		return;
	}

	if ( CRESCENDO_MODULO_EVENTO_META === $meta_key && 'modulo' === get_post_type( $post_id ) ) {
		crescendo_modulo_collega_evento( $post_id, absint( $meta_value ) );
	}
}

add_action( 'added_post_meta', 'crescendo_modulo_sync_meta_collegamento', 10, 4 );
add_action( 'updated_post_meta', 'crescendo_modulo_sync_meta_collegamento', 10, 4 );
add_action( 'deleted_post_meta', 'crescendo_modulo_sync_meta_collegamento', 10, 4 );

/* -------------------------------------------------------------------------
 * Bacheca del modulo: scelta dell'evento
 * ---------------------------------------------------------------------- */

add_action(
	'add_meta_boxes',
	static function (): void {
		add_meta_box(
			'crescendo-modulo-evento',
			__( 'Evento collegato', 'crescendo' ),
			'crescendo_render_meta_box_evento_modulo',
			'modulo',
			'side',
			'high'
		);
	}
);

/**
 * Selettore dell'evento dentro l'editor del modulo.
 *
 * @param WP_Post $post Modulo.
 */
function crescendo_render_meta_box_evento_modulo( WP_Post $post ): void {
	wp_nonce_field( 'crescendo_modulo_evento_' . (int) $post->ID, 'crescendo_modulo_evento_nonce' );

	$evento_id = (int) get_post_meta( (int) $post->ID, CRESCENDO_MODULO_EVENTO_META, true );
	$eventi    = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => array( 'publish', 'draft', 'pending' ),
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	echo '<label class="components-base-control__label" for="crescendo_modulo_evento_id">';
	esc_html_e( 'Evento di questo modulo', 'crescendo' );
	echo '</label>';
	echo '<select name="crescendo_modulo_evento_id" id="crescendo_modulo_evento_id" style="width:100%">';
	echo '<option value="0"' . selected( 0, $evento_id, false ) . '>' . esc_html__( 'Nessuno', 'crescendo' ) . '</option>';

	foreach ( $eventi as $evento ) {
		$data      = (string) get_post_meta( (int) $evento->ID, '_crescendo_data_inizio', true );
		$occhiello = function_exists( 'crescendo_evento_occhiello' ) ? crescendo_evento_occhiello( (int) $evento->ID ) : '';
		$etichetta = get_the_title( $evento );

		if ( '' !== $data ) {
			$etichetta .= ' · ' . date_i18n( 'd/m/Y', (int) strtotime( $data ) );
		}

		if ( '' !== $occhiello ) {
			$etichetta .= ' · ' . $occhiello;
		}

		if ( 'publish' !== $evento->post_status ) {
			$etichetta .= ' · ' . __( 'bozza', 'crescendo' );
		}

		echo '<option value="' . esc_attr( (int) $evento->ID ) . '"' . selected( (int) $evento->ID, $evento_id, false ) . '>' . esc_html( $etichetta ) . '</option>';
	}

	echo '</select>';
	echo '<p class="description">';
	esc_html_e( 'Collegando, il modulo prende titolo e indirizzo dall’evento la prima volta. Dopo puoi modificarli a mano.', 'crescendo' );
	echo '</p>';
}

add_action(
	'save_post_modulo',
	static function ( int $post_id ): void {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['crescendo_modulo_evento_nonce'] ) || ! wp_verify_nonce( sanitize_key( (string) wp_unslash( $_POST['crescendo_modulo_evento_nonce'] ) ), 'crescendo_modulo_evento_' . $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$evento_id = absint( $_POST['crescendo_modulo_evento_id'] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		update_post_meta( $post_id, CRESCENDO_MODULO_EVENTO_META, $evento_id );
	},
	20
);

/* -------------------------------------------------------------------------
 * Lista dei moduli: colonna con l'evento
 * ---------------------------------------------------------------------- */

add_filter(
	'manage_modulo_posts_columns',
	static function ( array $columns ): array {
		$out = array();

		foreach ( $columns as $chiave => $etichetta ) {
			$out[ $chiave ] = $etichetta;

			if ( 'title' === $chiave ) {
				$out['crescendo_evento'] = __( 'Evento', 'crescendo' );
			}
		}

		return $out;
	}
);

/**
 * Filtro per evento nella lista dei moduli.
 */
add_action(
	'restrict_manage_posts',
	static function ( string $post_type ): void {
		if ( 'modulo' !== $post_type ) {
			return;
		}

		$eventi    = get_posts(
			array(
				'post_type'      => 'evento',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		$corrente = isset( $_GET['crescendo_evento'] ) ? absint( $_GET['crescendo_evento'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<select name="crescendo_evento">
			<option value="0"><?php esc_html_e( 'Tutti gli eventi', 'crescendo' ); ?></option>
			<?php foreach ( $eventi as $evento ) : ?>
				<option value="<?php echo esc_attr( (string) $evento->ID ); ?>" <?php selected( $corrente, (int) $evento->ID ); ?>><?php echo esc_html( get_the_title( $evento ) ); ?></option>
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

		global $pagenow;

		if ( 'edit.php' !== $pagenow || 'modulo' !== (string) $query->get( 'post_type' ) ) {
			return;
		}

		$evento = isset( $_GET['crescendo_evento'] ) ? absint( $_GET['crescendo_evento'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 0 === $evento ) {
			return;
		}

		$moduli = get_posts(
			array(
				'post_type'      => 'modulo',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);

		$selezionati = array_values(
			array_filter(
				$moduli,
				static fn( $modulo_id ): bool => crescendo_modulo_evento_collegato( (int) $modulo_id ) === $evento
			)
		);

		$query->set( 'post__in', $selezionati ? $selezionati : array( 0 ) );
	}
);

add_action(
	'manage_modulo_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		if ( 'crescendo_evento' !== $column ) {
			return;
		}

		$evento_id = crescendo_modulo_evento_collegato( $post_id );

		if ( 0 === $evento_id ) {
			echo '—';
			return;
		}

		echo esc_html( get_the_title( $evento_id ) );
		$data = (string) get_post_meta( $evento_id, '_crescendo_data_inizio', true );

		if ( '' !== $data ) {
			echo '<br><small>' . esc_html( date_i18n( 'd/m/Y', (int) strtotime( $data ) ) ) . '</small>';
		}
	},
	10,
	2
);
