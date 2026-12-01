<?php
/**
 * Famiglie eventi: pagina madre creata dall'evento e vista gerarchica in bacheca.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Contenuto di partenza di una pagina madre.
 *
 * Usa il pattern del tema, così la pagina nasce già con i blocchi giusti.
 *
 * @return string
 */
function crescendo_pagina_madre_contenuto(): string {
	$file = get_theme_file_path( 'patterns/pagina-evento.php' );

	if ( is_readable( $file ) ) {
		$content = (string) file_get_contents( $file );
		$content = preg_replace( '/^<\?php.*?\?>\s*/s', '', $content );

		if ( is_string( $content ) && '' !== trim( $content ) ) {
			return trim( $content );
		}
	}

	return '<!-- wp:crescendo/testata {"eyebrow":"Eventi"} /-->' . "\n\n" .
		'<!-- wp:crescendo/info-evento /-->' . "\n\n" .
		'<!-- wp:crescendo/chiusura {"titolo":"Pronto a partecipare?","ctaTesto":"Iscriviti"} /-->' . "\n\n" .
		'<!-- wp:crescendo/edizioni {"titolo":"Altre edizioni"} /-->';
}

/**
 * Crea una pagina madre vuota, in bozza, e la restituisce.
 *
 * @param string $title Titolo della famiglia.
 * @return array<string, mixed>|WP_Error
 */
function crescendo_crea_pagina_madre( string $title ) {
	$title = trim( $title );

	if ( '' === $title ) {
		return new WP_Error( 'crescendo_titolo', __( 'Inserisci il nome della famiglia.', 'crescendo' ), array( 'status' => 400 ) );
	}

	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => $title,
			'post_content' => crescendo_pagina_madre_contenuto(),
		),
		true
	);

	if ( is_wp_error( $page_id ) ) {
		return $page_id;
	}

	update_post_meta( $page_id, '_crescendo_pagina_madre', '1' );

	return array(
		'id'       => (int) $page_id,
		'title'    => get_the_title( $page_id ),
		'status'   => get_post_status( $page_id ),
		'editUrl'  => (string) get_edit_post_link( $page_id, 'raw' ),
		'viewUrl'  => (string) get_permalink( $page_id ),
	);
}

add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'crescendo/v1',
			'/pagina-madre',
			array(
				'methods'             => 'POST',
				'callback'            => static function ( WP_REST_Request $request ) {
					$page = crescendo_crea_pagina_madre( (string) $request->get_param( 'title' ) );

					if ( is_wp_error( $page ) ) {
						return $page;
					}

					return rest_ensure_response( $page );
				},
				'permission_callback' => static function (): bool {
					return current_user_can( 'edit_pages' );
				},
				'args'                => array(
					'title' => array(
						'required'          => true,
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			'crescendo/v1',
			'/pagina-madre/elimina',
			array(
				'methods'             => 'POST',
				'callback'            => static function ( WP_REST_Request $request ) {
					$page_id = absint( $request->get_param( 'id' ) );

					if ( $page_id <= 0 || 'page' !== get_post_type( $page_id ) ) {
						return new WP_Error( 'crescendo_pagina', __( 'Pagina non trovata.', 'crescendo' ), array( 'status' => 404 ) );
					}

					if ( '1' !== (string) get_post_meta( $page_id, '_crescendo_pagina_madre', true ) ) {
						return new WP_Error( 'crescendo_pagina', __( 'Questa pagina non è una pagina famiglia.', 'crescendo' ), array( 'status' => 400 ) );
					}

					if ( ! current_user_can( 'delete_page', $page_id ) ) {
						return new WP_Error( 'crescendo_permessi', __( 'Non hai i permessi per eliminare questa pagina.', 'crescendo' ), array( 'status' => 403 ) );
					}

					$trash = wp_trash_post( $page_id );

					if ( ! $trash ) {
						return new WP_Error( 'crescendo_pagina', __( 'Non è stato possibile spostare la pagina nel cestino.', 'crescendo' ), array( 'status' => 500 ) );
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
									'value' => $page_id,
									'type'  => 'NUMERIC',
								),
							),
						)
					);

					foreach ( $eventi as $evento_id ) {
						update_post_meta( (int) $evento_id, '_crescendo_pagina_id', 0 );
					}

					return rest_ensure_response(
						array(
							'id'      => $page_id,
							'deleted' => true,
							'eventi'  => count( $eventi ),
						)
					);
				},
				'permission_callback' => static function (): bool {
					return current_user_can( 'delete_pages' );
				},
				'args'                => array(
					'id' => array(
						'required'          => true,
						'type'              => 'integer',
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}
);

/**
 * La vecchia pagina famiglia non ha un URL pubblico proprio: porta
 * all'edizione corrente (o all'ultima disponibile) dello stesso evento.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( is_admin() || is_preview() || ! is_page() ) {
			return;
		}

		$page_id = (int) get_queried_object_id();

		if ( '1' !== (string) get_post_meta( $page_id, '_crescendo_pagina_madre', true ) ) {
			return;
		}

		$evento = crescendo_evento_corrente_pagina( $page_id );

		if ( ! $evento ) {
			$archivio = get_page_by_path( 'eventi' );
			$url      = $archivio ? get_permalink( $archivio ) : home_url( '/' );

			if ( $url ) {
				wp_safe_redirect( (string) $url, 301 );
				exit;
			}

			return;
		}

		$url = get_permalink( $evento->ID );

		if ( $url ) {
			wp_safe_redirect( (string) $url, 301 );
			exit;
		}
	},
	1
);

/**
 * Pulizia una tantum: le pagine famiglia non usano più un template dedicato.
 */
add_action(
	'admin_init',
	static function (): void {
		if ( get_option( 'crescendo_template_famiglia_pulito' ) ) {
			return;
		}

		$pagine = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => '_crescendo_pagina_madre', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		foreach ( $pagine as $page_id ) {
			if ( 'pagina-famiglia' === (string) get_post_meta( (int) $page_id, '_wp_page_template', true ) ) {
				delete_post_meta( (int) $page_id, '_wp_page_template' );
			}
		}

		update_option( 'crescendo_template_famiglia_pulito', '1' );
	},
	20
);

/**
 * Pagine che hanno almeno un evento collegato, più le pagine create come madri.
 *
 * @return WP_Post[]
 */
function crescendo_famiglie_pagine(): array {
	$page_ids = array();
	$eventi   = get_posts(
		array(
			'post_type'      => 'evento',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);

	foreach ( $eventi as $event_id ) {
		$page_id = absint( get_post_meta( (int) $event_id, '_crescendo_pagina_id', true ) );

		if ( $page_id > 0 ) {
			$page_ids[ $page_id ] = true;
		}
	}

	$create = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private', 'trash' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_crescendo_pagina_madre',
			'meta_value'     => '1',
		)
	);

	foreach ( $create as $page_id ) {
		$page_ids[ (int) $page_id ] = true;
	}

	$pages = array();

	foreach ( array_keys( $page_ids ) as $page_id ) {
		$page = get_post( (int) $page_id );

		if ( $page && 'page' === $page->post_type ) {
			$pages[] = $page;
		}
	}

	usort(
		$pages,
		static fn( WP_Post $a, WP_Post $b ): int => strcasecmp( $a->post_title, $b->post_title )
	);

	return $pages;
}

/**
 * Vista bacheca: una famiglia, sotto le sue edizioni.
 */
function crescendo_render_famiglie(): void {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	$pagine = crescendo_famiglie_pagine();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Famiglie eventi', 'crescendo' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Una famiglia raggruppa le edizioni dello stesso evento. Le singole edizioni vivono su /eventi/nome-evento/; la pagina della famiglia è facoltativa e serve per la cronologia.', 'crescendo' ); ?>
		</p>

		<p>
			<a class="button button-primary" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=evento' ) ); ?>"><?php esc_html_e( 'Nuovo evento', 'crescendo' ); ?></a>
		</p>

		<?php if ( ! $pagine ) : ?>
			<div class="notice notice-info inline">
				<p><?php esc_html_e( 'Non ci sono ancora famiglie. Crea un evento e, nel pannello Dettagli evento, scegli o crea la sua famiglia.', 'crescendo' ); ?></p>
			</div>
		<?php else : ?>
			<?php foreach ( $pagine as $pagina ) : ?>
				<?php
				$edizioni = get_posts(
					array(
						'post_type'      => 'evento',
						'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
						'posts_per_page' => -1,
						'meta_key'       => '_crescendo_data_inizio',
						'orderby'        => 'meta_value',
						'order'          => 'DESC',
						'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
							array(
								'key'     => '_crescendo_pagina_id',
								'value'   => $pagina->ID,
								'compare' => '=',
								'type'    => 'NUMERIC',
							),
						),
					)
				);
				$corrente     = crescendo_evento_corrente_pagina( $pagina->ID );
				$totale       = count( $edizioni );
				$stato_pagina = get_post_status_object( $pagina->post_status );
				$pubblicata   = 'publish' === $pagina->post_status;
				$nel_cestino  = 'trash' === $pagina->post_status;
				$stato_label  = $pubblicata
					? __( 'Pubblicata', 'crescendo' )
					: ( $nel_cestino ? __( 'Nel cestino', 'crescendo' ) : ( 'draft' === $pagina->post_status ? __( 'Bozza', 'crescendo' ) : ( $stato_pagina?->label ?? $pagina->post_status ) ) );
				$badge_bg     = $pubblicata ? '#d1f0d1' : ( $nel_cestino ? '#f0d1d1' : '#fcf0d1' );
				$ripristina   = wp_nonce_url( admin_url( 'post.php?post=' . $pagina->ID . '&action=edit&action=untrash' ), 'untrash-post_' . $pagina->ID );
				$aggiungi     = add_query_arg(
					array(
						'post_type'            => 'evento',
						'crescendo_pagina_id' => $pagina->ID,
					),
					admin_url( 'post-new.php' )
				);
				?>
				<div class="crescendo-famiglia" style="margin:24px 0;padding:20px 24px;border:1px solid #c3c4c7;border-radius:8px;background:#fff;">
					<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
						<div>
							<h2 style="margin:0 0 6px;font-size:20px;line-height:1.3;">
								<?php if ( $nel_cestino ) : ?>
									<?php echo esc_html( get_the_title( $pagina ) ); ?>
								<?php else : ?>
									<a href="<?php echo esc_url( (string) get_edit_post_link( $pagina->ID ) ); ?>"><?php echo esc_html( get_the_title( $pagina ) ); ?></a>
								<?php endif; ?>
							</h2>
							<p style="margin:0;color:#646970;">
								<span style="display:inline-block;padding:2px 8px;border-radius:999px;background:<?php echo esc_attr( $badge_bg ); ?>;color:#1e1e24;font-size:11px;font-weight:600;">
									<?php
									printf(
										/* translators: %s: stato della pagina famiglia */
										esc_html__( 'Pagina famiglia: %s', 'crescendo' ),
										esc_html( $stato_label )
									);
									?>
								</span>
								<span style="margin-left:8px;">
									<?php
									printf(
										/* translators: %d: numero di edizioni */
										esc_html( _n( '%d edizione', '%d edizioni', $totale, 'crescendo' ) ),
										(int) $totale
									);
									?>
								</span>
							</p>
						</div>

						<div style="display:flex;gap:8px;flex-wrap:wrap;">
							<?php if ( $nel_cestino ) : ?>
								<a class="button button-primary" href="<?php echo esc_url( $ripristina ); ?>"><?php esc_html_e( 'Ripristina pagina famiglia', 'crescendo' ); ?></a>
							<?php else : ?>
								<a class="button button-primary" href="<?php echo esc_url( $aggiungi ); ?>"><?php esc_html_e( 'Aggiungi edizione', 'crescendo' ); ?></a>
								<a class="button" href="<?php echo esc_url( (string) get_edit_post_link( $pagina->ID ) ); ?>"><?php esc_html_e( 'Modifica pagina famiglia', 'crescendo' ); ?></a>
								<?php if ( $corrente ) : ?>
									<a class="button" href="<?php echo esc_url( (string) get_permalink( $corrente->ID ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Vedi evento', 'crescendo' ); ?></a>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>

					<?php if ( $nel_cestino ) : ?>
						<p style="margin:12px 0 0;color:#b32d2e;">
							<?php esc_html_e( 'La pagina famiglia è nel cestino. Le edizioni e le iscrizioni non sono state toccate: ripristinala per rivedere la famiglia.', 'crescendo' ); ?>
						</p>
					<?php elseif ( ! $pubblicata ) : ?>
						<p style="margin:12px 0 0;color:#646970;">
							<?php esc_html_e( 'La pagina famiglia è in bozza: le edizioni restano raggiungibili ai loro indirizzi.', 'crescendo' ); ?>
						</p>
					<?php endif; ?>

					<?php if ( ! $edizioni ) : ?>
						<p style="margin:16px 0 0;">
							<?php esc_html_e( 'Nessuna edizione collegata.', 'crescendo' ); ?>
							<?php if ( ! $nel_cestino ) : ?>
								<a href="<?php echo esc_url( $aggiungi ); ?>"><?php esc_html_e( 'Aggiungi la prima edizione', 'crescendo' ); ?></a>.
							<?php endif; ?>
						</p>
					<?php else : ?>
						<table class="wp-list-table widefat fixed striped" style="margin-top:16px;">
							<thead>
								<tr>
									<th scope="col"><?php esc_html_e( 'Edizione', 'crescendo' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Data', 'crescendo' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Stato', 'crescendo' ); ?></th>
									<th scope="col"><?php esc_html_e( 'Azioni', 'crescendo' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $edizioni as $edizione ) : ?>
									<?php $stato_edizione = get_post_status_object( $edizione->post_status ); ?>
									<tr>
										<td>
											<strong><a href="<?php echo esc_url( (string) get_edit_post_link( $edizione->ID ) ); ?>"><?php echo esc_html( get_the_title( $edizione ) ); ?></a></strong>
											<?php if ( $corrente && $corrente->ID === $edizione->ID ) : ?>
												<span style="display:inline-block;margin-left:8px;padding:1px 8px;border-radius:999px;background:#ffcf99;color:#1e1e24;font-size:11px;font-weight:600;"><?php esc_html_e( 'Corrente', 'crescendo' ); ?></span>
											<?php endif; ?>
										</td>
										<td><?php echo esc_html( crescendo_evento_data_range( $edizione->ID, true ) ); ?></td>
										<td><?php echo esc_html( $stato_edizione?->label ?? $edizione->post_status ); ?></td>
										<td>
											<a href="<?php echo esc_url( (string) get_edit_post_link( $edizione->ID ) ); ?>"><?php esc_html_e( 'Modifica', 'crescendo' ); ?></a>
											<?php if ( 'publish' === $edizione->post_status ) : ?>
												| <a href="<?php echo esc_url( (string) get_permalink( $edizione ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Vedi', 'crescendo' ); ?></a>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
	<?php
}


