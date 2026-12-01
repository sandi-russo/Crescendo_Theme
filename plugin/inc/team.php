<?php
/**
 * Team: schede dei membri (non utenti WordPress).
 *
 * I membri sono un tipo di contenuto autonomo, gestito da Crescendo → Team.
 * La home li mostra con il blocco "Team"; la pagina /team/ resta un'altra cosa.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Reti social disponibili per una scheda membro.
 *
 * @return array<string,string>
 */
function crescendo_team_social_networks(): array {
	return array(
		'instagram' => 'Instagram',
		'linkedin'  => 'LinkedIn',
		'x'         => 'X',
		'facebook'  => 'Facebook',
	);
}

/**
 * Etichetta mostrata al posto del ruolo per chi non ha una carica.
 *
 * Si imposta in Crescendo → Dati associazione → Team.
 *
 * @return string
 */
function crescendo_team_ruolo_predefinito(): string {
	$etichetta = '';

	if ( function_exists( 'crescendo_site' ) ) {
		$dati      = crescendo_site();
		$etichetta = trim( (string) ( $dati['team_ruolo_predefinito'] ?? '' ) );
	}

	return '' !== $etichetta ? $etichetta : __( 'Membro', 'crescendo' );
}

/**
 * Iniziali per la tessera senza foto.
 *
 * @param string $nome    Nome.
 * @param string $cognome Cognome.
 * @param string $fallback Testo da usare se nome e cognome sono vuoti.
 * @return string
 */
function crescendo_team_initials( string $nome, string $cognome, string $fallback = '' ): string {
	$nome    = trim( $nome );
	$cognome = trim( $cognome );

	$letters = ( '' !== $nome ? mb_substr( $nome, 0, 1 ) : '' )
		. ( '' !== $cognome ? mb_substr( $cognome, 0, 1 ) : '' );

	if ( '' === $letters && '' !== $fallback ) {
		$parts = preg_split( '/\s+/', trim( $fallback ) ) ?: array();
		if ( count( $parts ) >= 2 ) {
			$letters = mb_substr( (string) $parts[0], 0, 1 ) . mb_substr( (string) end( $parts ), 0, 1 );
		} else {
			$letters = mb_substr( trim( $fallback ), 0, 2 );
		}
	}

	return mb_strtoupper( $letters );
}

/**
 * Icona SVG monocolore di una rete.
 *
 * @param string $network Slug della rete.
 * @return string
 */
function crescendo_team_social_icon( string $network ): string {
	$paths = array(
		'facebook'  => 'M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.98 3.66 9.11 8.44 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.77-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99C18.34 21.11 22 16.98 22 12z',
		'instagram' => 'M12 2.16c3.2 0 3.58.01 4.85.07 1.17.05 1.8.25 2.23.41.56.22.96.48 1.38.9.42.42.68.82.9 1.38.16.42.36 1.05.41 2.23.06 1.27.07 1.65.07 4.85s-.01 3.58-.07 4.85c-.05 1.17-.25 1.8-.41 2.23-.22.56-.48.96-.9 1.38-.42.42-.82.68-1.38.9-.42.16-1.05.36-2.23.41-1.27.06-1.65.07-4.85.07s-3.58-.01-4.85-.07c-1.17-.05-1.8-.25-2.23-.41a3.7 3.7 0 0 1-1.38-.9 3.7 3.7 0 0 1-.9-1.38c-.16-.42-.36-1.05-.41-2.23C2.17 15.58 2.16 15.2 2.16 12s.01-3.58.07-4.85c.05-1.17.25-1.8.41-2.23.22-.56.48-.96.9-1.38.42-.42.82-.68 1.38-.9.42-.16 1.05-.36 2.23-.41C8.42 2.17 8.8 2.16 12 2.16zm0 1.8c-3.15 0-3.52.01-4.76.07-1.15.05-1.77.24-2.19.4-.55.22-.94.47-1.35.88-.41.41-.66.8-.88 1.35-.16.42-.35 1.04-.4 2.19-.06 1.24-.07 1.61-.07 4.76s.01 3.52.07 4.76c.05 1.15.24 1.77.4 2.19.22.55.47.94.88 1.35.41.41.8.66 1.35.88.42.16 1.04.35 2.19.4 1.24.06 1.61.07 4.76.07s3.52-.01 4.76-.07c1.15-.05 1.77-.24 2.19-.4.55-.22.94-.47 1.35-.88.41-.41.66-.8.88-1.35.16-.42.35-1.04.4-2.19.06-1.24.07-1.61.07-4.76s-.01-3.52-.07-4.76c-.05-1.15-.24-1.77-.4-2.19a2.6 2.6 0 0 0-.88-1.35 2.6 2.6 0 0 0-1.35-.88c-.42-.16-1.04-.35-2.19-.4-1.24-.06-1.61-.07-4.76-.07zm0 3.06a4.98 4.98 0 1 1 0 9.96 4.98 4.98 0 0 1 0-9.96zm0 1.8a3.18 3.18 0 1 0 0 6.36 3.18 3.18 0 0 0 0-6.36zm5.19-3.24a1.16 1.16 0 1 1 0 2.32 1.16 1.16 0 0 1 0-2.32z',
		'linkedin'  => 'M20.45 20.45h-3.55v-5.57c0-1.33-.03-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.47-.9 1.63-1.85 3.36-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.12 2.06 2.06 0 0 1 0 4.12zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.72v20.55C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.72C24 .77 23.2 0 22.22 0z',
		'x'         => 'M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.66l-5.21-6.82-5.97 6.82H1.66l7.73-8.84L1.25 2.25h6.83l4.71 6.23 5.45-6.23zm-1.16 17.52h1.83L6.99 4.11H5.02l12.06 15.66z',
	);

	if ( ! isset( $paths[ $network ] ) ) {
		return '';
	}

	return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . esc_attr( $paths[ $network ] ) . '" /></svg>';
}

add_action(
	'init',
	static function (): void {
		register_post_type(
			'membro',
			array(
				'labels'        => array(
					'name'          => __( 'Team', 'crescendo' ),
					'singular_name' => __( 'Membro', 'crescendo' ),
					'menu_name'     => __( 'Team', 'crescendo' ),
					'add_new'       => __( 'Aggiungi membro', 'crescendo' ),
					'add_new_item'  => __( 'Aggiungi membro', 'crescendo' ),
					'edit_item'     => __( 'Modifica membro', 'crescendo' ),
					'new_item'      => __( 'Nuovo membro', 'crescendo' ),
					'view_item'     => __( 'Vedi membro', 'crescendo' ),
					'all_items'     => __( 'Team', 'crescendo' ),
					'search_items'  => __( 'Cerca membri', 'crescendo' ),
					'not_found'     => __( 'Nessun membro trovato', 'crescendo' ),
				),
				'public'             => false,
				'publicly_queryable' => true,
				'show_ui'            => true,
				'show_in_menu'       => 'crescendo',
				'show_in_rest'       => true,
				'has_archive'        => false,
				'rewrite'            => false,
				'query_var'          => false,
				'menu_icon'          => 'dashicons-groups',
				'supports'           => array(),
				'capability_type'    => 'post',
				'map_meta_cap'       => true,
			)
		);

		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		register_block_bindings_source(
			'crescendo/membro',
			array(
				'label'              => __( 'Dati membro (Crescendo)', 'crescendo' ),
				'get_value_callback' => 'crescendo_membro_binding_value',
			)
		);
	}
);

/**
 * Ordine del team: prima i membri numerati (1, 2, 3…), poi gli altri in
 * ordine alfabetico. Vale per la pagina Team, per il blocco e per la bacheca.
 *
 * @param string   $orderby Clausola ORDER BY.
 * @param WP_Query $query   Query corrente.
 * @return string
 */
function crescendo_team_posts_orderby( string $orderby, WP_Query $query ): string {
	if ( 'crescendo_team' !== $query->get( 'orderby' ) ) {
		return $orderby;
	}

	global $wpdb;

	return "CASE WHEN {$wpdb->posts}.menu_order > 0 THEN 0 ELSE 1 END ASC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_title ASC";
}

add_filter( 'posts_orderby', 'crescendo_team_posts_orderby', 10, 2 );

/**
 * In bacheca l'elenco del team parte già nell'ordine del sito.
 */
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( 'membro' !== $query->get( 'post_type' ) ) {
			return;
		}

		// Se si clicca l'intestazione di una colonna, comanda quella.
		if ( ! empty( $_GET['orderby'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$query->set( 'orderby', 'crescendo_team' );
	}
);

/**
 * Il CPT membro usa il modulo classico, non l'editor a blocchi.
 */
add_filter(
	'use_block_editor_for_post_type',
	static function ( bool $use, string $post_type ): bool {
		return 'membro' === $post_type ? false : $use;
	},
	10,
	2
);

/**
 * Valore di un campo membro per i block binding.
 *
 * @param array $args Argomenti del binding (`key` o `campo`).
 * @param mixed $block_instance Istanza del blocco.
 * @return string
 */
function crescendo_membro_binding_value( array $args, $block_instance ): string {
	$key = sanitize_key( (string) ( $args['key'] ?? $args['campo'] ?? 'ruolo' ) );

	$post_id = 0;
	if ( is_object( $block_instance ) && isset( $block_instance->context['postId'] ) ) {
		$post_id = (int) $block_instance->context['postId'];
	}
	if ( ! $post_id ) {
		$post_id = (int) get_the_ID();
	}
	if ( ! $post_id ) {
		return '';
	}

	$nome    = trim( (string) get_post_meta( $post_id, '_crescendo_membro_nome', true ) );
	$cognome = trim( (string) get_post_meta( $post_id, '_crescendo_membro_cognome', true ) );

	if ( '' === $nome && '' === $cognome ) {
		$parts   = preg_split( '/\s+/', trim( get_the_title( $post_id ) ) ) ?: array();
		$cognome = (string) array_pop( $parts );
		$nome    = implode( ' ', $parts );
	}

	switch ( $key ) {
		case 'nome':
			return esc_html( $nome );
		case 'cognome':
			return esc_html( $cognome );
		case 'sigla':
			return esc_html( crescendo_team_initials( $nome, $cognome, get_the_title( $post_id ) ) );
		case 'foto':
			$foto = (int) get_post_meta( $post_id, '_crescendo_membro_foto', true );
			$foto = $foto > 0 ? $foto : (int) get_post_thumbnail_id( $post_id );
			$url  = $foto > 0 ? wp_get_attachment_image_url( $foto, 'large' ) : '';
			return $url ? esc_url( $url ) : '';
		default:
			return esc_html( (string) get_post_meta( $post_id, '_crescendo_membro_ruolo', true ) );
	}
}

add_action(
	'add_meta_boxes',
	static function (): void {
		add_meta_box(
			'crescendo_membro_details',
			__( 'Dati del membro', 'crescendo' ),
			'crescendo_render_membro_meta_box',
			'membro',
			'normal',
			'high'
		);
	}
);

/**
 * Modulo di modifica della scheda membro.
 *
 * @param WP_Post $post Post corrente.
 */
function crescendo_render_membro_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'crescendo_membro_save', 'crescendo_membro_nonce' );

	$nome    = (string) get_post_meta( $post->ID, '_crescendo_membro_nome', true );
	$cognome = (string) get_post_meta( $post->ID, '_crescendo_membro_cognome', true );
	$ruolo   = (string) get_post_meta( $post->ID, '_crescendo_membro_ruolo', true );
	$bio     = (string) get_post_meta( $post->ID, '_crescendo_membro_bio', true );
	$foto    = (int) get_post_meta( $post->ID, '_crescendo_membro_foto', true );
	$in_home = '1' === (string) get_post_meta( $post->ID, '_crescendo_membro_in_home', true );
	?>
	<p class="description">
		<?php esc_html_e( 'La scheda compare nella home in base alle impostazioni del blocco Team. Senza foto vengono mostrate le iniziali.', 'crescendo' ); ?>
	</p>

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="crescendo_membro_nome"><?php esc_html_e( 'Nome', 'crescendo' ); ?></label></th>
			<td>
				<input type="text" class="regular-text" id="crescendo_membro_nome" name="crescendo_membro_nome" value="<?php echo esc_attr( $nome ); ?>" required />
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="crescendo_membro_cognome"><?php esc_html_e( 'Cognome', 'crescendo' ); ?></label></th>
			<td>
				<input type="text" class="regular-text" id="crescendo_membro_cognome" name="crescendo_membro_cognome" value="<?php echo esc_attr( $cognome ); ?>" required />
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="crescendo_membro_ruolo"><?php esc_html_e( 'Ruolo', 'crescendo' ); ?></label></th>
			<td>
				<input type="text" class="regular-text" id="crescendo_membro_ruolo" name="crescendo_membro_ruolo" value="<?php echo esc_attr( $ruolo ); ?>" />
				<p class="description"><?php esc_html_e( 'Es.: Presidente, Responsabile comunicazione, Volontario. Se lo lasci vuoto compare l’etichetta scelta in Crescendo → Dati associazione → Team.', 'crescendo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="crescendo_membro_bio"><?php esc_html_e( 'Breve bio', 'crescendo' ); ?></label></th>
			<td>
				<textarea id="crescendo_membro_bio" name="crescendo_membro_bio" rows="4" maxlength="300" class="large-text"><?php echo esc_textarea( $bio ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Fino a 300 caratteri. Nella pagina Team si vede tutta; nella home resta su tre righe.', 'crescendo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="crescendo_membro_ordine"><?php esc_html_e( 'Ordine', 'crescendo' ); ?></label></th>
			<td>
				<input type="number" class="small-text" id="crescendo_membro_ordine" name="crescendo_membro_ordine" value="<?php echo esc_attr( (string) $post->menu_order ); ?>" min="0" max="999" step="1" />
				<p class="description"><?php esc_html_e( '1 = primo. I membri con un numero compaiono prima, in quest\'ordine; quelli senza numero seguono in ordine alfabetico. La pagina Team mostra sempre tutti.', 'crescendo' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="crescendo_membro_foto"><?php esc_html_e( 'Foto', 'crescendo' ); ?></label></th>
			<td>
				<input type="hidden" id="crescendo_membro_foto" name="crescendo_membro_foto" value="<?php echo esc_attr( (string) $foto ); ?>" />
				<?php
				if ( $foto > 0 ) {
					echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$foto,
						'medium',
						false,
						array(
							'id'    => 'preview-crescendo_membro_foto',
							'style' => 'max-width:160px;height:auto;display:block;margin-bottom:8px;',
							'alt'   => '',
						)
					);
				} else {
					echo '<img id="preview-crescendo_membro_foto" src="" alt="" style="max-width:160px;height:auto;display:none;margin-bottom:8px;" />';
				}
				?>
				<p>
					<button type="button" class="button crescendo-media-pick" data-target="crescendo_membro_foto" data-title="<?php esc_attr_e( 'Scegli la foto', 'crescendo' ); ?>">
						<?php esc_html_e( 'Scegli foto', 'crescendo' ); ?>
					</button>
					<button type="button" class="button-link crescendo-media-clear" data-target="crescendo_membro_foto">
						<?php esc_html_e( 'Rimuovi', 'crescendo' ); ?>
					</button>
				</p>
				<p class="description"><?php esc_html_e( 'Meglio un ritratto quadrato. La foto viene ritagliata nel riquadro.', 'crescendo' ); ?></p>
			</td>
		</tr>
	</table>

	<h2 class="title" style="font-size:1.1em;padding:0;"><?php esc_html_e( 'Social', 'crescendo' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Inserisci solo i profili che vuoi mostrare. Se un campo è vuoto, l\'icona non compare.', 'crescendo' ); ?></p>
	<table class="form-table" role="presentation">
		<?php foreach ( crescendo_team_social_networks() as $slug => $label ) : ?>
			<?php $value = (string) get_post_meta( $post->ID, '_crescendo_membro_' . $slug, true ); ?>
			<tr>
				<th scope="row"><label for="crescendo_membro_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td>
					<input type="url" class="regular-text" id="crescendo_membro_<?php echo esc_attr( $slug ); ?>" name="crescendo_membro_<?php echo esc_attr( $slug ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="https://" />
				</td>
			</tr>
		<?php endforeach; ?>
	</table>

	<h2 class="title" style="font-size:1.1em;padding:0;"><?php esc_html_e( 'Home', 'crescendo' ); ?></h2>
	<p>
		<input type="checkbox" id="crescendo_membro_in_home" name="crescendo_membro_in_home" value="1" <?php checked( $in_home ); ?> />
		<label for="crescendo_membro_in_home"><?php esc_html_e( 'In evidenza in home', 'crescendo' ); ?></label>
	</p>
	<p class="description"><?php esc_html_e( 'Serve se il blocco Team della home è impostato su "Solo i preferiti". Con "I primi quattro" l\'ordine decide chi compare.', 'crescendo' ); ?></p>
	<?php
}

add_action(
	'save_post_membro',
	static function ( int $post_id, WP_Post $post ): void {
		unset( $post );

		if ( ! isset( $_POST['crescendo_membro_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST['crescendo_membro_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'crescendo_membro_save' ) ) {
			return;
		}

		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( 'membro' !== get_post_type( $post_id ) ) {
			return;
		}

		$nome    = sanitize_text_field( wp_unslash( (string) ( $_POST['crescendo_membro_nome'] ?? '' ) ) );
		$cognome = sanitize_text_field( wp_unslash( (string) ( $_POST['crescendo_membro_cognome'] ?? '' ) ) );
		$ruolo   = sanitize_text_field( wp_unslash( (string) ( $_POST['crescendo_membro_ruolo'] ?? '' ) ) );
		$bio     = sanitize_textarea_field( wp_unslash( (string) ( $_POST['crescendo_membro_bio'] ?? '' ) ) );
		$foto    = absint( $_POST['crescendo_membro_foto'] ?? 0 );
		$ordine  = max( 0, min( 999, (int) ( $_POST['crescendo_membro_ordine'] ?? 0 ) ) );
		$in_home = isset( $_POST['crescendo_membro_in_home'] ) ? '1' : '';

		update_post_meta( $post_id, '_crescendo_membro_nome', $nome );
		update_post_meta( $post_id, '_crescendo_membro_cognome', $cognome );
		update_post_meta( $post_id, '_crescendo_membro_ruolo', $ruolo );
		update_post_meta( $post_id, '_crescendo_membro_bio', $bio );
		update_post_meta( $post_id, '_crescendo_membro_foto', $foto );
		update_post_meta( $post_id, '_crescendo_membro_in_home', $in_home );

		foreach ( array_keys( crescendo_team_social_networks() ) as $slug ) {
			$value = esc_url_raw( wp_unslash( (string) ( $_POST[ 'crescendo_membro_' . $slug ] ?? '' ) ) );
			update_post_meta( $post_id, '_crescendo_membro_' . $slug, $value );
		}

		$titolo = trim( $nome . ' ' . $cognome );
		if ( '' === $titolo ) {
			$titolo = (string) get_the_title( $post_id );
		}

		global $wpdb;
		$wpdb->update(
			$wpdb->posts,
			array(
				'post_title' => $titolo,
				'menu_order' => $ordine,
			),
			array( 'ID' => $post_id ),
			array( '%s', '%d' ),
			array( '%d' )
		);
		clean_post_cache( $post_id );
	},
	10,
	2
);

add_filter(
	'manage_membro_posts_columns',
	static function ( array $columns ): array {
		$new = array();

		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['crescendo_foto'] = __( 'Foto', 'crescendo' );
			}

			$new[ $key ] = 'title' === $key ? __( 'Nome e cognome', 'crescendo' ) : $label;

			if ( 'title' === $key ) {
				$new['crescendo_ruolo']  = __( 'Ruolo', 'crescendo' );
				$new['crescendo_home']   = __( 'In home', 'crescendo' );
				$new['crescendo_ordine'] = __( 'Ordine', 'crescendo' );
			}
		}

		return $new;
	}
);

add_filter(
	'manage_edit-membro_sortable_columns',
	static function ( array $columns ): array {
		$columns['crescendo_ordine'] = 'menu_order';
		return $columns;
	}
);

add_action(
	'manage_membro_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		switch ( $column ) {
			case 'crescendo_foto':
				$foto = (int) get_post_meta( $post_id, '_crescendo_membro_foto', true );
				if ( $foto > 0 ) {
					echo wp_get_attachment_image( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
						$foto,
						array( 48, 48 ),
						false,
						array( 'style' => 'width:48px;height:48px;object-fit:cover;border-radius:50%;', 'alt' => '' )
					);
					break;
				}

				$sigla = crescendo_team_initials(
					(string) get_post_meta( $post_id, '_crescendo_membro_nome', true ),
					(string) get_post_meta( $post_id, '_crescendo_membro_cognome', true ),
					get_the_title( $post_id )
				);
				echo '<span style="display:inline-flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:50%;background:#FFCF99;color:#1E1E24;font-weight:600;">' . esc_html( $sigla ) . '</span>';
				break;

			case 'crescendo_ruolo':
				echo esc_html( (string) get_post_meta( $post_id, '_crescendo_membro_ruolo', true ) );
				break;

			case 'crescendo_home':
				echo '1' === (string) get_post_meta( $post_id, '_crescendo_membro_in_home', true ) ? esc_html__( 'Sì', 'crescendo' ) : '—';
				break;

			case 'crescendo_ordine':
				echo esc_html( (string) get_post_field( 'menu_order', $post_id ) );
				break;
		}
	},
	10,
	2
);

/**
 * Pagina "Aggiungi al team": più membri in una volta sola.
 */
add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page(
			'crescendo',
			__( 'Aggiungi al team', 'crescendo' ),
			__( 'Aggiungi al team', 'crescendo' ),
			'edit_posts',
			'crescendo-team-nuovi',
			'crescendo_render_team_bulk_page'
		);
	},
	20
);

/**
 * Salva le righe del modulo multiplo.
 */
add_action(
	'admin_init',
	static function (): void {
		if ( ! isset( $_POST['crescendo_team_bulk_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( (string) $_POST['crescendo_team_bulk_nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, 'crescendo_team_bulk' ) || ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$righe  = (array) ( $_POST['membri'] ?? array() );
		$creati = 0;

		foreach ( $righe as $riga ) {
			if ( ! is_array( $riga ) ) {
				continue;
			}

			$nome    = sanitize_text_field( wp_unslash( (string) ( $riga['nome'] ?? '' ) ) );
			$cognome = sanitize_text_field( wp_unslash( (string) ( $riga['cognome'] ?? '' ) ) );
			$ruolo   = sanitize_text_field( wp_unslash( (string) ( $riga['ruolo'] ?? '' ) ) );
			$ordine  = max( 0, min( 999, (int) ( $riga['ordine'] ?? 0 ) ) );

			if ( '' === $nome && '' === $cognome ) {
				continue;
			}

			$post_id = wp_insert_post(
				array(
					'post_type'   => 'membro',
					'post_status' => current_user_can( 'publish_posts' ) ? 'publish' : 'pending',
					'post_title'  => trim( $nome . ' ' . $cognome ),
					'menu_order'  => $ordine,
				),
				true
			);

			if ( is_wp_error( $post_id ) ) {
				continue;
			}

			update_post_meta( $post_id, '_crescendo_membro_nome', $nome );
			update_post_meta( $post_id, '_crescendo_membro_cognome', $cognome );
			update_post_meta( $post_id, '_crescendo_membro_ruolo', $ruolo );
			$creati++;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type'          => 'membro',
					'crescendo_aggiunti' => $creati,
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	},
	20
);

/**
 * Modulo multiplo: nome, cognome, ruolo e ordine per ogni riga.
 */
function crescendo_render_team_bulk_page(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$righe_iniziali = 5;
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Aggiungi al team', 'crescendo' ); ?></h1>

		<p class="description" style="max-width:46rem;">
			<?php esc_html_e( 'Scrivi una persona per riga: nome, cognome e ruolo. Le righe vuote vengono ignorate. Foto e bio si aggiungono dopo, aprendo la scheda del membro.', 'crescendo' ); ?>
		</p>

		<form method="post" action="">
			<?php wp_nonce_field( 'crescendo_team_bulk', 'crescendo_team_bulk_nonce' ); ?>

			<table class="widefat striped" id="crescendo-team-bulk" style="max-width:60rem;margin-top:16px;">
				<thead>
					<tr>
						<th scope="col" style="width:22%;"><?php esc_html_e( 'Nome', 'crescendo' ); ?></th>
						<th scope="col" style="width:22%;"><?php esc_html_e( 'Cognome', 'crescendo' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Ruolo', 'crescendo' ); ?></th>
						<th scope="col" style="width:110px;"><?php esc_html_e( 'Ordine', 'crescendo' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php for ( $i = 0; $i < $righe_iniziali; $i++ ) : ?>
						<tr>
							<td><input type="text" class="widefat" name="membri[<?php echo esc_attr( (string) $i ); ?>][nome]" value="" autocomplete="off" /></td>
							<td><input type="text" class="widefat" name="membri[<?php echo esc_attr( (string) $i ); ?>][cognome]" value="" autocomplete="off" /></td>
							<td><input type="text" class="widefat" name="membri[<?php echo esc_attr( (string) $i ); ?>][ruolo]" value="" autocomplete="off" placeholder="<?php esc_attr_e( 'Es. Presidente, Volontario', 'crescendo' ); ?>" /></td>
							<td><input type="number" class="small-text" name="membri[<?php echo esc_attr( (string) $i ); ?>][ordine]" value="0" min="0" max="999" step="1" /></td>
						</tr>
					<?php endfor; ?>
				</tbody>
			</table>

			<p>
				<button type="button" class="button" id="crescendo-team-bulk-add-row"><?php esc_html_e( '+ Aggiungi un’altra riga', 'crescendo' ); ?></button>
			</p>

			<p class="description">
				<?php esc_html_e( 'Ordine: 1 = primo. Lascia 0 per mettere la persona in ordine alfabetico dopo i membri numerati.', 'crescendo' ); ?>
			</p>

			<?php submit_button( __( 'Crea i membri', 'crescendo' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Avviso dopo l'aggiunta multipla.
 */
add_action(
	'admin_notices',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'membro' !== $screen->post_type || ! isset( $_GET['crescendo_aggiunti'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$aggiunti = absint( $_GET['crescendo_aggiunti'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: numero di membri creati */
						_n( '%d membro aggiunto. Apri la sua scheda per foto e bio.', '%d membri aggiunti. Apri le loro schede per foto e bio.', $aggiunti, 'crescendo' ),
						$aggiunti
					)
				);
				?>
			</p>
		</div>
		<?php
	}
);

/**
 * Script del modulo multiplo.
 */
add_action(
	'admin_enqueue_scripts',
	static function (): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( (string) $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( 'crescendo-team-nuovi' !== $page ) {
			return;
		}

		wp_enqueue_script(
			'crescendo-team-bulk',
			CRESCENDO_PLUGIN_URL . 'assets/team-bulk.js',
			array(),
			CRESCENDO_VERSION,
			true
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function (): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || 'membro' !== $screen->post_type ) {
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
