<?php
/**
 * Famiglie eventi: tassonomia con la parte fissa delle edizioni.
 *
 * La famiglia contiene immagine master, occhiello, descrizione fissa,
 * galleria fissa e logo. Le edizioni restano eventi separati su
 * /eventi/nome-evento/.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_FAMIGLIA_TAX = 'famiglia';

/**
 * Registra la tassonomia Famiglia.
 */
add_action(
	'init',
	static function (): void {
		register_taxonomy(
			CRESCENDO_FAMIGLIA_TAX,
			array( 'evento' ),
			array(
				'labels'            => array(
					'name'              => __( 'Famiglie', 'crescendo' ),
					'singular_name'     => __( 'Famiglia', 'crescendo' ),
					'menu_name'         => __( 'Famiglie', 'crescendo' ),
					'all_items'         => __( 'Famiglie', 'crescendo' ),
					'edit_item'         => __( 'Modifica famiglia', 'crescendo' ),
					'view_item'         => __( 'Vedi famiglia', 'crescendo' ),
					'update_item'       => __( 'Aggiorna famiglia', 'crescendo' ),
					'add_new_item'      => __( 'Aggiungi famiglia', 'crescendo' ),
					'new_item_name'     => __( 'Nome della famiglia', 'crescendo' ),
					'search_items'      => __( 'Cerca famiglie', 'crescendo' ),
					'not_found'         => __( 'Nessuna famiglia', 'crescendo' ),
					'no_terms'          => __( 'Nessuna famiglia', 'crescendo' ),
					'items_list'        => __( 'Famiglie', 'crescendo' ),
					'back_to_items'     => __( 'Torna alle famiglie', 'crescendo' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'hierarchical'      => false,
				'rewrite'           => false,
				'capabilities'      => array(
					'manage_terms' => 'manage_categories',
					'edit_terms'   => 'manage_categories',
					'delete_terms' => 'manage_categories',
					'assign_terms' => 'edit_posts',
				),
			)
		);
	}
);

/**
 * ID della famiglia di un evento.
 *
 * @param int $event_id ID evento.
 * @return int
 */
function crescendo_evento_famiglia_id( int $event_id ): int {
	$terms = wp_get_object_terms( $event_id, CRESCENDO_FAMIGLIA_TAX, array( 'fields' => 'ids' ) );

	if ( ! is_wp_error( $terms ) && $terms ) {
		return (int) $terms[0];
	}

	// Compatibilità con le vecchie pagine famiglia.
	$page_id = absint( get_post_meta( $event_id, '_crescendo_pagina_id', true ) );

	if ( $page_id > 0 ) {
		$page = get_post( $page_id );

		if ( $page ) {
			$term = get_term_by( 'slug', $page->post_name, CRESCENDO_FAMIGLIA_TAX );

			if ( $term ) {
				return (int) $term->term_id;
			}
		}
	}

	return 0;
}

/**
 * Eventi pubblicati di una famiglia, dal più recente al più vecchio.
 *
 * @param int $term_id Termine.
 * @return WP_Post[]
 */
function crescendo_famiglia_eventi( int $term_id ): array {
	if ( $term_id <= 0 ) {
		return array();
	}

	$eventi = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => CRESCENDO_FAMIGLIA_TAX,
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
			),
		)
	);

	usort(
		$eventi,
		static fn( WP_Post $a, WP_Post $b ): int => strcmp(
			crescendo_evento_data_ordine( (int) $b->ID ),
			crescendo_evento_data_ordine( (int) $a->ID )
		)
	);

	return $eventi;
}

/**
 * Edizione corrente di una famiglia: la prossima, altrimenti la più recente.
 *
 * @param int $term_id Termine.
 * @return WP_Post|null
 */
function crescendo_famiglia_evento_corrente( int $term_id ): ?WP_Post {
	static $cache = array();

	if ( array_key_exists( $term_id, $cache ) ) {
		return $cache[ $term_id ];
	}

	$eventi = crescendo_famiglia_eventi( $term_id );

	foreach ( $eventi as $evento ) {
		if ( ! crescendo_evento_concluso( (int) $evento->ID ) ) {
			$cache[ $term_id ] = $evento;
			return $cache[ $term_id ];
		}
	}

	$cache[ $term_id ] = $eventi ? $eventi[0] : null;

	return $cache[ $term_id ];
}

/**
 * La famiglia ha un'edizione ancora da svolgere?
 *
 * @param int $term_id Termine.
 * @return bool
 */
function crescendo_famiglia_ha_eventi_futuri( int $term_id ): bool {
	foreach ( crescendo_famiglia_eventi( $term_id ) as $evento ) {
		if ( ! crescendo_evento_concluso( (int) $evento->ID ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Famiglia collegata a una vecchia pagina famiglia.
 *
 * @param int $page_id ID pagina.
 * @return int
 */
function crescendo_famiglia_da_pagina( int $page_id ): int {
	if ( $page_id <= 0 ) {
		return 0;
	}

	$term_id = absint( get_post_meta( $page_id, '_crescendo_famiglia_term_id', true ) );

	if ( $term_id > 0 ) {
		return $term_id;
	}

	$page = get_post( $page_id );

	if ( ! $page || 'page' !== $page->post_type ) {
		return 0;
	}

	$term = get_term_by( 'slug', $page->post_name, CRESCENDO_FAMIGLIA_TAX );

	return $term ? (int) $term->term_id : 0;
}

/**
 * Trova la vecchia pagina famiglia di un termine, senza crearne una.
 *
 * @param int $term_id ID termine.
 * @return WP_Post|null
 */
function crescendo_famiglia_pagina_legacy( int $term_id ): ?WP_Post {
	$pagine = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_crescendo_famiglia_term_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $term_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	if ( $pagine ) {
		$page = get_post( (int) $pagine[0] );

		if ( $page && 'page' === $page->post_type ) {
			return $page;
		}
	}

	$term = get_term( $term_id, CRESCENDO_FAMIGLIA_TAX );

	if ( ! $term || is_wp_error( $term ) ) {
		return null;
	}

	$page = get_page_by_path( $term->slug );

	return $page && 'page' === $page->post_type && 'trash' !== $page->post_status ? $page : null;
}

/**
 * Contenuto statico della vecchia pagina famiglia, senza blocchi dinamici.
 *
 * @param string $content Contenuto.
 * @return string
 */
function crescendo_famiglia_statico_da_pagina( string $content ): string {
	$dinamici = array(
		'crescendo/testata',
		'crescendo/galleria',
		'crescendo/info-evento',
		'crescendo/chiusura',
		'crescendo/edizioni',
		'crescendo/famiglia',
		'crescendo/dettagli-evento',
	);

	$filtra = static function ( array $blocchi ) use ( &$filtra, $dinamici ): array {
		$out = array();

		foreach ( $blocchi as $blocco ) {
			if ( in_array( (string) ( $blocco['blockName'] ?? '' ), $dinamici, true ) ) {
				continue;
			}

			if ( ! empty( $blocco['innerBlocks'] ) ) {
				$blocco['innerBlocks'] = $filtra( $blocco['innerBlocks'] );
			}

			$out[] = $blocco;
		}

		return $out;
	};

	return serialize_blocks( $filtra( parse_blocks( $content ) ) );
}

/**
 * Recupera una volta sola le immagini delle vecchie pagine famiglia.
 *
 * Non crea pagine e non modifica i contenuti: se la famiglia non ha ancora
 * immagine master o galleria, prende le foto già presenti nella vecchia
 * pagina famiglia (se esiste).
 */
add_action(
	'admin_init',
	static function (): void {
		if ( get_option( 'crescendo_famiglia_immagini_v1' ) ) {
			return;
		}

		$termini = get_terms(
			array(
				'taxonomy'   => CRESCENDO_FAMIGLIA_TAX,
				'hide_empty' => false,
			)
		);

		if ( ! is_wp_error( $termini ) ) {
			foreach ( $termini as $termine ) {
				crescendo_famiglia_migra_immagini_legacy( (int) $termine->term_id );
			}
		}

		update_option( 'crescendo_famiglia_immagini_v1', '1' );
	},
	20
);

/**
 * Copia le immagini della vecchia pagina nella famiglia, se mancano.
 *
 * @param int $term_id ID termine.
 */
function crescendo_famiglia_migra_immagini_legacy( int $term_id ): void {
	if ( $term_id <= 0 || crescendo_famiglia_immagine( $term_id ) > 0 || crescendo_famiglia_galleria( $term_id ) ) {
		return;
	}

	$term = get_term( $term_id, CRESCENDO_FAMIGLIA_TAX );

	if ( ! $term || is_wp_error( $term ) ) {
		return;
	}

	$pagine = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_crescendo_famiglia_term_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $term_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	$page = $pagine ? get_post( (int) $pagine[0] ) : get_page_by_path( $term->slug );

	if ( ! $page || 'page' !== $page->post_type || 'trash' === $page->post_status ) {
		return;
	}

	foreach ( parse_blocks( (string) $page->post_content ) as $blocco ) {
		if ( 'crescendo/galleria' !== (string) ( $blocco['blockName'] ?? '' ) ) {
			continue;
		}

		if ( ! empty( $blocco['attrs']['autoEvento'] ) ) {
			continue;
		}

		$ids = array();

		foreach ( (array) ( $blocco['attrs']['images'] ?? array() ) as $immagine ) {
			if ( is_array( $immagine ) && ! empty( $immagine['id'] ) ) {
				$ids[] = absint( $immagine['id'] );
			}
		}

		if ( ! $ids ) {
			return;
		}

		$master = (int) array_shift( $ids );
		update_term_meta( $term_id, '_crescendo_famiglia_immagine', $master );

		if ( $ids ) {
			update_term_meta( $term_id, '_crescendo_famiglia_galleria', array_values( $ids ) );
		}

		return;
	}
}

/**
 * Meta della famiglia.
 *
 * @param int    $term_id Termine.
 * @param string $key Chiave.
 * @return mixed
 */
function crescendo_famiglia_meta( int $term_id, string $key ) {
	return get_term_meta( $term_id, '_crescendo_famiglia_' . $key, true );
}

/**
 * Immagine master.
 *
 * @param int $term_id Termine.
 * @return int
 */
function crescendo_famiglia_immagine( int $term_id ): int {
	return absint( crescendo_famiglia_meta( $term_id, 'immagine' ) );
}

/**
 * Galleria fissa.
 *
 * @param int $term_id Termine.
 * @return int[]
 */
function crescendo_famiglia_galleria( int $term_id ): array {
	return array_values( array_filter( array_map( 'absint', (array) crescendo_famiglia_meta( $term_id, 'galleria' ) ) ) );
}

/**
 * Occhiello fisso.
 *
 * @param int $term_id Termine.
 * @return string
 */
function crescendo_famiglia_occhiello( int $term_id ): string {
	return trim( (string) crescendo_famiglia_meta( $term_id, 'occhiello' ) );
}

/**
 * Sottotitolo fisso.
 *
 * @param int $term_id Termine.
 * @return string
 */
function crescendo_famiglia_sottotitolo( int $term_id ): string {
	return trim( (string) crescendo_famiglia_meta( $term_id, 'sottotitolo' ) );
}

/**
 * Descrizione fissa.
 *
 * @param int $term_id Termine.
 * @return string
 */
function crescendo_famiglia_descrizione( int $term_id ): string {
	return (string) crescendo_famiglia_meta( $term_id, 'descrizione' );
}

/**
 * Primo blocco di testo di un HTML: il paragrafo, o il testo prima della
 * prima citazione/elenco/titolo.
 *
 * @param string $html HTML.
 * @return string
 */
function crescendo_testo_primo_paragrafo( string $html ): string {
	$html = trim( $html );

	if ( '' === $html ) {
		return '';
	}

	if ( preg_match( '/<p\b[^>]*>(.*?)<\/p>/is', $html, $match ) ) {
		return trim( $match[1] );
	}

	if ( preg_match( '/^(.*?)(?:<(?:blockquote|ul|ol|h[1-6]|div|figure|table)\b)/is', $html, $match ) ) {
		$testo = trim( $match[1] );

		if ( '' !== trim( wp_strip_all_tags( $testo ) ) ) {
			return $testo;
		}
	}

	return $html;
}

/**
 * Testo della famiglia per le card degli eventi.
 *
 * Prima il campo "Descrizione per le card", poi le prime righe del contenuto
 * fisso condiviso. Restituisce HTML inline (grassetto, corsivo...).
 *
 * @param int $term_id Termine.
 * @return string
 */
function crescendo_famiglia_testo_card( int $term_id ): string {
	static $cache = array();

	$term_id = absint( $term_id );

	if ( $term_id <= 0 ) {
		return '';
	}

	if ( array_key_exists( $term_id, $cache ) ) {
		return $cache[ $term_id ];
	}

	$cache[ $term_id ] = '';

	$testo = '';

	// 1. Campo dedicato nella scheda famiglia.
	$descrizione = (string) get_term_meta( $term_id, '_crescendo_famiglia_descrizione_card', true );

	if ( '' !== trim( wp_strip_all_tags( $descrizione ) ) ) {
		$testo = crescendo_testo_primo_paragrafo( $descrizione );
	} else {
		// 2. Prime righe del contenuto fisso.
		$contenuto_id = crescendo_famiglia_contenuto_id( $term_id );

		if ( $contenuto_id > 0 ) {
			$blocco = get_post( $contenuto_id );

			if ( $blocco && 'wp_block' === $blocco->post_type && '' !== trim( (string) $blocco->post_content ) ) {
				// Evita la ricorsione se il contenuto fisso contiene blocchi che
				// chiedono a loro volta l'estratto di un evento.
				static $dentro = false;

				if ( ! $dentro ) {
					$dentro = true;
					$html   = do_blocks( (string) $blocco->post_content );
					$dentro = false;

					$testo = crescendo_testo_primo_paragrafo( $html );
				}
			}
		}
	}

	$cache[ $term_id ] = trim( (string) preg_replace( '/\s+/u', ' ', $testo ) );

	return $cache[ $term_id ];
}

/**
 * Logo fisso.
 *
 * @param int $term_id Termine.
 * @return int
 */
function crescendo_famiglia_logo( int $term_id ): int {
	return absint( crescendo_famiglia_meta( $term_id, 'logo' ) );
}

/**
 * Post wp_block con il contenuto fisso della famiglia.
 *
 * @param int  $term_id Termine.
 * @param bool $create Crea il blocco se manca.
 * @return int
 */
function crescendo_famiglia_contenuto_id( int $term_id, bool $create = false ): int {
	$id = absint( get_term_meta( $term_id, '_crescendo_famiglia_contenuto_id', true ) );

	if ( $id > 0 && 'wp_block' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
		return $id;
	}

	if ( ! $create ) {
		return 0;
	}

	$term = get_term( $term_id, CRESCENDO_FAMIGLIA_TAX );

	if ( ! $term || is_wp_error( $term ) ) {
		return 0;
	}

	$block_id = wp_insert_post(
		array(
			'post_type'    => 'wp_block',
			'post_title'   => 'Famiglia: ' . $term->name,
			'post_status'  => 'publish',
			'post_content' => '',
		),
		true
	);

	if ( is_wp_error( $block_id ) ) {
		return 0;
	}

	update_term_meta( $term_id, '_crescendo_famiglia_contenuto_id', (int) $block_id );

	return (int) $block_id;
}

/**
 * Campi immagine nei form del termine.
 *
 * @param string $key Chiave meta.
 * @param string $label Etichetta.
 * @param string $help Aiuto.
 * @param bool   $multiple Galleria multipla.
 */
function crescendo_famiglia_campo_media( string $key, string $label, string $help = '', bool $multiple = false ): void {
	$raw = get_term_meta( (int) ( $_GET['tag_ID'] ?? 0 ), '_crescendo_famiglia_' . $key, true ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$ids = $multiple
		? array_filter( array_map( 'absint', (array) $raw ) )
		: array_filter( array( absint( $raw ) ) );
	?>
	<div class="crescendo-media-field" data-multiple="<?php echo $multiple ? '1' : '0'; ?>">
		<input type="hidden" name="_crescendo_famiglia_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
		<p>
			<button type="button" class="button crescendo-media-select"><?php echo esc_html( $multiple ? __( 'Scegli foto', 'crescendo' ) : __( 'Scegli immagine', 'crescendo' ) ); ?></button>
			<button type="button" class="button-link crescendo-media-remove"><?php esc_html_e( 'Rimuovi', 'crescendo' ); ?></button>
		</p>
		<div class="crescendo-media-preview" style="display:flex;gap:8px;flex-wrap:wrap;">
			<?php foreach ( $ids as $id ) : ?>
				<?php echo wp_get_attachment_image( (int) $id, 'thumbnail', false, array( 'style' => 'width:64px;height:64px;object-fit:contain;background:#fff;border:1px solid #dcdcde;padding:4px;' ) ); ?>
			<?php endforeach; ?>
		</div>
		<?php if ( '' !== $help ) : ?>
			<p class="description"><?php echo esc_html( $help ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Campi del form "Aggiungi famiglia".
 */
add_action(
	'famiglia_add_form_fields',
	static function (): void {
		wp_nonce_field( 'crescendo_famiglia_meta', 'crescendo_famiglia_meta_nonce' );
		?>
		<div class="form-field">
			<label for="_crescendo_famiglia_occhiello"><?php esc_html_e( 'Occhiello', 'crescendo' ); ?></label>
			<input type="text" id="_crescendo_famiglia_occhiello" name="_crescendo_famiglia_occhiello" value="">
			<p class="description"><?php esc_html_e( 'Compare sopra il titolo delle edizioni. Es. «L’arte dell’uncinetto».', 'crescendo' ); ?></p>
		</div>
		<div class="form-field">
			<label for="_crescendo_famiglia_sottotitolo"><?php esc_html_e( 'Sottotitolo', 'crescendo' ); ?></label>
			<input type="text" id="_crescendo_famiglia_sottotitolo" name="_crescendo_famiglia_sottotitolo" value="">
			<p class="description"><?php esc_html_e( 'Compare sotto il titolo. Es. «L’arte dell’uncinetto».', 'crescendo' ); ?></p>
		</div>
		<div class="form-field">
			<label><?php esc_html_e( 'Immagine master', 'crescendo' ); ?></label>
			<?php crescendo_famiglia_campo_media( 'immagine', __( 'Immagine master', 'crescendo' ), __( 'Prima foto di ogni edizione.', 'crescendo' ) ); ?>
		</div>
		<div class="form-field">
			<label><?php esc_html_e( 'Galleria fissa', 'crescendo' ); ?></label>
			<?php crescendo_famiglia_campo_media( 'galleria', __( 'Galleria fissa', 'crescendo' ), __( 'Foto che compaiono in tutte le edizioni.', 'crescendo' ), true ); ?>
		</div>
		<div class="form-field">
			<label><?php esc_html_e( 'Logo', 'crescendo' ); ?></label>
			<?php crescendo_famiglia_campo_media( 'logo', __( 'Logo', 'crescendo' ), __( 'Filigrana in basso a sinistra nello slideshow.', 'crescendo' ) ); ?>
		</div>
		<div class="form-field">
			<label><?php esc_html_e( 'Contenuto fisso', 'crescendo' ); ?></label>
			<p class="description"><?php esc_html_e( 'Dopo il salvataggio potrai modificarlo con l’editor a blocchi: cards, tabelle, link e immagini condivisi da tutte le edizioni.', 'crescendo' ); ?></p>
		</div>
		<?php
	}
);

/**
 * Campi del form "Modifica famiglia".
 *
 * @param WP_Term $term Termine.
 */
add_action(
	'famiglia_edit_form_fields',
	static function ( WP_Term $term ): void {
		wp_nonce_field( 'crescendo_famiglia_meta', 'crescendo_famiglia_meta_nonce' );
		$occhiello   = (string) get_term_meta( $term->term_id, '_crescendo_famiglia_occhiello', true );
		$descrizione = (string) get_term_meta( $term->term_id, '_crescendo_famiglia_descrizione', true );
		?>
		<tr class="form-field">
			<th scope="row"><label for="_crescendo_famiglia_occhiello"><?php esc_html_e( 'Occhiello', 'crescendo' ); ?></label></th>
			<td>
				<input type="text" id="_crescendo_famiglia_occhiello" name="_crescendo_famiglia_occhiello" value="<?php echo esc_attr( $occhiello ); ?>">
				<p class="description"><?php esc_html_e( 'Compare sopra il titolo delle edizioni.', 'crescendo' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label for="_crescendo_famiglia_sottotitolo"><?php esc_html_e( 'Sottotitolo', 'crescendo' ); ?></label></th>
			<td>
				<input type="text" id="_crescendo_famiglia_sottotitolo" name="_crescendo_famiglia_sottotitolo" value="<?php echo esc_attr( (string) get_term_meta( $term->term_id, '_crescendo_famiglia_sottotitolo', true ) ); ?>">
				<p class="description"><?php esc_html_e( 'Compare sotto il titolo. Es. «L’arte dell’uncinetto».', 'crescendo' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label><?php esc_html_e( 'Immagine master', 'crescendo' ); ?></label></th>
			<td>
				<?php crescendo_famiglia_campo_media( 'immagine', __( 'Immagine master', 'crescendo' ), __( 'Prima foto di ogni edizione.', 'crescendo' ) ); ?>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label><?php esc_html_e( 'Galleria fissa', 'crescendo' ); ?></label></th>
			<td>
				<?php crescendo_famiglia_campo_media( 'galleria', __( 'Galleria fissa', 'crescendo' ), __( 'Foto che compaiono in tutte le edizioni.', 'crescendo' ), true ); ?>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><label><?php esc_html_e( 'Logo', 'crescendo' ); ?></label></th>
			<td>
				<?php crescendo_famiglia_campo_media( 'logo', __( 'Logo', 'crescendo' ), __( 'Filigrana in basso a sinistra nello slideshow.', 'crescendo' ) ); ?>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Descrizione', 'crescendo' ); ?></th>
			<td>
				<?php
				wp_editor(
					(string) get_term_meta( $term->term_id, '_crescendo_famiglia_descrizione_card', true ),
					'crescendo_famiglia_descrizione_card',
					array(
						'textarea_name' => '_crescendo_famiglia_descrizione_card',
						'textarea_rows' => 6,
						'media_buttons' => false,
						'teeny'         => false,
						'quicktags'     => true,
						'tinymce'       => array(
							'toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo',
							'toolbar2' => '',
						),
					)
				);
				?>
				<p class="description"><?php esc_html_e( 'Compare sopra il contenuto fisso in tutte le edizioni e nelle card degli eventi. Se è vuota si usano le prime righe del contenuto fisso. Puoi usare grassetto, corsivo, citazioni, elenchi e link.', 'crescendo' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row"><?php esc_html_e( 'Contenuto fisso', 'crescendo' ); ?></th>
			<td>
				<?php $contenuto_id = crescendo_famiglia_contenuto_id( $term->term_id, true ); ?>
				<?php if ( $contenuto_id > 0 ) : ?>
					<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'post.php?post=' . $contenuto_id . '&action=edit' ) ); ?>"><?php esc_html_e( 'Modifica contenuto fisso (blocchi)', 'crescendo' ); ?></a>
					<p class="description"><?php esc_html_e( 'Cards, tabelle, link e immagini condivisi da tutte le edizioni. Si modifica con l’editor a blocchi.', 'crescendo' ); ?></p>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'Non è stato possibile creare il contenuto fisso. Salva la famiglia e riprova.', 'crescendo' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}
);

/**
 * Salva i campi della famiglia.
 *
 * @param int $term_id Termine.
 */
function crescendo_salva_famiglia_meta( int $term_id ): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	if ( ! isset( $_POST['crescendo_famiglia_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['crescendo_famiglia_meta_nonce'] ) ), 'crescendo_famiglia_meta' ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$immagine = absint( $_POST['_crescendo_famiglia_immagine'] ?? 0 );
	$logo     = absint( $_POST['_crescendo_famiglia_logo'] ?? 0 );
	$galleria = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['_crescendo_famiglia_galleria'] ?? '' ) ) ) ) );
	$occhiello = sanitize_text_field( wp_unslash( $_POST['_crescendo_famiglia_occhiello'] ?? '' ) );
	$sottotitolo = sanitize_text_field( wp_unslash( $_POST['_crescendo_famiglia_sottotitolo'] ?? '' ) );
	$descrizione_card = wp_kses_post( wp_unslash( (string) ( $_POST['_crescendo_famiglia_descrizione_card'] ?? '' ) ) );
	// phpcs:enable

	update_term_meta( $term_id, '_crescendo_famiglia_immagine', $immagine );
	update_term_meta( $term_id, '_crescendo_famiglia_logo', $logo );
	update_term_meta( $term_id, '_crescendo_famiglia_galleria', array_values( $galleria ) );
	update_term_meta( $term_id, '_crescendo_famiglia_occhiello', $occhiello );
	update_term_meta( $term_id, '_crescendo_famiglia_sottotitolo', $sottotitolo );
	update_term_meta( $term_id, '_crescendo_famiglia_descrizione_card', $descrizione_card );
}
add_action( 'created_famiglia', 'crescendo_salva_famiglia_meta' );
add_action( 'edited_famiglia', 'crescendo_salva_famiglia_meta' );

/**
 * Elimina il contenuto a blocchi quando si elimina la famiglia.
 *
 * @param int $term_id Termine.
 */
function crescendo_elimina_contenuto_famiglia( int $term_id ): void {
	$contenuto_id = absint( get_term_meta( $term_id, '_crescendo_famiglia_contenuto_id', true ) );

	if ( $contenuto_id > 0 ) {
		wp_delete_post( $contenuto_id, true );
	}
}
add_action( 'delete_famiglia', 'crescendo_elimina_contenuto_famiglia' );

/**
 * Crea il contenuto a blocchi alla creazione/modifica della famiglia.
 *
 * @param int $term_id Termine.
 */
function crescendo_famiglia_assicura_contenuto( int $term_id ): void {
	crescendo_famiglia_contenuto_id( $term_id, true );
}
add_action( 'created_famiglia', 'crescendo_famiglia_assicura_contenuto' );
add_action( 'edited_famiglia', 'crescendo_famiglia_assicura_contenuto' );

/**
 * Media picker nelle schermate del termine.
 *
 * @param string $hook Hook.
 */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( ! in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) ) {
			return;
		}

		$taxonomy = isset( $_GET['taxonomy'] ) ? sanitize_key( wp_unslash( (string) $_GET['taxonomy'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( CRESCENDO_FAMIGLIA_TAX !== $taxonomy ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_editor();

		add_action(
			'admin_head',
			static function (): void {
				echo '<style>.term-description-wrap{display:none}</style>';
			}
		);

		$path = CRESCENDO_PLUGIN_DIR . 'assets/famiglia-admin.js';

		if ( file_exists( $path ) ) {
			wp_enqueue_script(
				'crescendo-famiglia-admin',
				CRESCENDO_PLUGIN_URL . 'assets/famiglia-admin.js',
				array( 'jquery' ),
				(string) filemtime( $path ),
				true
			);
		}
	}
);

/**
 * Colonne della lista famiglie.
 *
 * @param array<string, string> $columns Colonne.
 * @return array<string, string>
 */
add_filter(
	'manage_edit-famiglia_columns',
	static function ( array $columns ): array {
		unset( $columns['description'] );

		$new = array();

		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;

			if ( 'name' === $key ) {
				$new['crescendo_immagine']   = __( 'Immagine', 'crescendo' );
				$new['crescendo_occhiello']  = __( 'Occhiello', 'crescendo' );
				$new['crescendo_descrizione'] = __( 'Descrizione fissa', 'crescendo' );
			}
		}

		return $new;
	}
);

/**
 * Contenuto delle colonne famiglia.
 *
 * @param string $content Contenuto.
 * @param string $column Colonna.
 * @param int    $term_id Termine.
 * @return string
 */
add_filter(
	'manage_famiglia_custom_column',
	static function ( string $content, string $column, int $term_id ): string {
		if ( 'crescendo_immagine' === $column ) {
			$id = crescendo_famiglia_immagine( $term_id );

			if ( $id > 0 ) {
				return (string) wp_get_attachment_image( $id, 'thumbnail', false, array( 'style' => 'width:48px;height:48px;object-fit:contain;background:#fff;border:1px solid #dcdcde;padding:2px;' ) );
			}

			return '—';
		}

		if ( 'crescendo_occhiello' === $column ) {
			$occhiello   = crescendo_famiglia_occhiello( $term_id );
			$sottotitolo = crescendo_famiglia_sottotitolo( $term_id );
			$testo       = $occhiello;

			if ( '' !== $sottotitolo ) {
				$testo = '' !== $testo ? $testo . ' / ' . $sottotitolo : $sottotitolo;
			}

			return esc_html( $testo );
		}

		if ( 'crescendo_descrizione' === $column ) {
			$contenuto_id = crescendo_famiglia_contenuto_id( $term_id );

			if ( $contenuto_id > 0 ) {
				return '<a href="' . esc_url( admin_url( 'post.php?post=' . $contenuto_id . '&action=edit' ) ) . '">' . esc_html__( 'Apri contenuto', 'crescendo' ) . '</a>';
			}

			return '—';
		}

		return $content;
	},
	10,
	3
);

/**
 * Azione "Aggiungi edizione" nella lista famiglie.
 *
 * @param array<string, string> $actions Azioni.
 * @param WP_Term               $term Termine.
 * @return array<string, string>
 */
add_filter(
	'famiglia_row_actions',
	static function ( array $actions, WP_Term $term ): array {
		$url = add_query_arg(
			array(
				'post_type' => 'evento',
				'famiglia'  => $term->term_id,
			),
			admin_url( 'post-new.php' )
		);

		$actions['crescendo_nuova_edizione'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Aggiungi edizione', 'crescendo' ) . '</a>';

		return $actions;
	},
	10,
	2
);

/**
 * Vecchie pagine famiglia da importare: quelle marcate come famiglia e
 * quelle collegate a un evento, anche se sono nel cestino.
 *
 * @return WP_Post[]
 */
function crescendo_famiglie_pagine_da_importare(): array {
	$ids = array();

	$pagine = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_crescendo_pagina_madre', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);

	foreach ( $pagine as $page_id ) {
		$ids[ (int) $page_id ] = true;
	}

	$eventi = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $eventi as $evento_id ) {
		$page_id = absint( get_post_meta( (int) $evento_id, '_crescendo_pagina_id', true ) );

		if ( $page_id > 0 ) {
			$ids[ $page_id ] = true;
		}
	}

	$out = array();

	foreach ( array_keys( $ids ) as $page_id ) {
		$page = get_post( (int) $page_id );

		if ( ! $page || 'page' !== $page->post_type ) {
			continue;
		}

		if ( in_array( $page->post_status, array( 'auto-draft', 'inherit' ), true ) ) {
			continue;
		}

		if ( get_post_meta( $page->ID, '_crescendo_famiglia_term_id', true ) ) {
			continue;
		}

		$out[] = $page;
	}

	usort(
		$out,
		static fn( WP_Post $a, WP_Post $b ): int => strcasecmp( $a->post_title, $b->post_title )
	);

	return $out;
}

/**
 * Avviso di importazione dalle vecchie pagine famiglia.
 */
add_action(
	'admin_notices',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'edit-tags' !== $screen->base || CRESCENDO_FAMIGLIA_TAX !== $screen->taxonomy ) {
			return;
		}

		if ( isset( $_GET['crescendo_importate'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$count = absint( $_GET['crescendo_importate'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %d: numero famiglie importate */
						_n( 'Importata %d famiglia. Compila la parte fissa dalla voce Modifica.', 'Importate %d famiglie. Compila la parte fissa da Modifica.', $count, 'crescendo' ),
						$count
					)
				)
			);
		}

		$da_importare = crescendo_famiglie_pagine_da_importare();

		if ( ! $da_importare ) {
			return;
		}
		?>
		<div class="notice notice-info">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:8px 0;">
				<input type="hidden" name="action" value="crescendo_importa_famiglie">
				<?php wp_nonce_field( 'crescendo_importa_famiglie' ); ?>
				<span><?php esc_html_e( 'Ci sono vecchie pagine famiglia, anche nel cestino. Puoi importarle come famiglie: le pagine restano come sono.', 'crescendo' ); ?></span>
				<button type="submit" class="button button-secondary"><?php esc_html_e( 'Importa famiglie', 'crescendo' ); ?></button>
			</form>
		</div>
		<?php
	}
);

/**
 * Importa le vecchie pagine famiglia come termini e collega gli eventi.
 */
add_action(
	'admin_post_crescendo_importa_famiglie',
	static function (): void {
		if ( ! current_user_can( 'manage_categories' ) ) {
			wp_die( esc_html__( 'Non hai i permessi per importare le famiglie.', 'crescendo' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'crescendo_importa_famiglie' );

		$pagine = crescendo_famiglie_pagine_da_importare();

		$importate = 0;

		foreach ( $pagine as $page ) {

			$term = get_term_by( 'slug', $page->post_name, CRESCENDO_FAMIGLIA_TAX );

			if ( ! $term ) {
				$created = wp_insert_term( $page->post_title, CRESCENDO_FAMIGLIA_TAX, array( 'slug' => $page->post_name ) );

				if ( is_wp_error( $created ) ) {
					continue;
				}

				$term_id = (int) $created['term_id'];
			} else {
				$term_id = (int) $term->term_id;
			}

			$eventi = get_posts(
				array(
					'post_type'      => 'evento',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'   => '_crescendo_pagina_id',
							'value' => $page->ID,
							'type'  => 'NUMERIC',
						),
					),
				)
			);

			foreach ( $eventi as $evento_id ) {
				wp_set_object_terms( (int) $evento_id, array( $term_id ), CRESCENDO_FAMIGLIA_TAX, false );
			}

			update_post_meta( $page->ID, '_crescendo_famiglia_term_id', $term_id );
			$importate++;
		}

		wp_safe_redirect(
			add_query_arg(
				'crescendo_importate',
				$importate,
				admin_url( 'edit-tags.php?taxonomy=' . CRESCENDO_FAMIGLIA_TAX . '&post_type=evento' )
			)
		);
		exit;
	}
);
