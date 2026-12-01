<?php
/**
 * Manutenzione: mette il sito in pausa senza cambiare tema.
 *
 * Il tema resta quello vero, quindi le modifiche fatte nel Site Editor si
 * vedono subito. Chi è loggato come amministratore continua a vedere il
 * sito normale; i visitatori ricevono una pagina sobria con stato 503.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_MANUTENZIONE_OPTION = 'crescendo_manutenzione';

/**
 * Valori di partenza.
 *
 * @return array<string, int|string>
 */
function crescendo_manutenzione_defaults(): array {
	return array(
		'attiva'    => 0,
		'titolo'    => 'Sito in manutenzione',
		'testo'     => 'Stiamo aggiornando il sito con i prossimi eventi e novità. Torneremo online a breve.',
		'etichetta' => 'Scrivici una email',
		'contatto'  => '',
		'pagine'    => array(),
	);
}

/**
 * Impostazioni correnti.
 *
 * @return array<string, int|string>
 */
function crescendo_manutenzione(): array {
	$saved = get_option( CRESCENDO_MANUTENZIONE_OPTION, array() );

	if ( ! is_array( $saved ) ) {
		$saved = array();
	}

	return array_merge( crescendo_manutenzione_defaults(), $saved );
}

/**
 * Il sito è in manutenzione?
 */
function crescendo_manutenzione_attiva(): bool {
	$data = crescendo_manutenzione();

	return ! empty( $data['attiva'] );
}

/**
 * La richiesta corrente è una pagina che deve restare visibile?
 *
 * @return bool
 */
function crescendo_manutenzione_pagina_visibile(): bool {
	$data   = crescendo_manutenzione();
	$pagine = array_values( array_filter( array_map( 'absint', (array) ( $data['pagine'] ?? array() ) ) ) );

	if ( ! $pagine ) {
		return false;
	}

	$id = 0;

	if ( is_front_page() ) {
		$id = (int) get_option( 'page_on_front' );
	} elseif ( is_home() ) {
		$id = (int) get_option( 'page_for_posts' );
	} elseif ( is_page() || is_singular( array( 'modulo', 'evento' ) ) ) {
		$id = (int) get_queried_object_id();
	}

	return $id > 0 && in_array( $id, $pagine, true );
}

/**
 * Indirizzo a cui scrivere dalla pagina di manutenzione.
 */
function crescendo_manutenzione_contatto(): string {
	$data  = crescendo_manutenzione();
	$email = trim( (string) $data['contatto'] );

	if ( '' === $email && function_exists( 'crescendo_site' ) ) {
		$site  = crescendo_site();
		$email = trim( (string) ( $site['email'] ?? '' ) );
	}

	if ( '' === $email ) {
		$email = (string) get_option( 'admin_email' );
	}

	return $email;
}

/**
 * Salva le impostazioni.
 *
 * @param mixed $input Valori inviati dal form.
 * @return array<string, int|string>
 */
function crescendo_manutenzione_sanitize( $input ): array {
	$defaults = crescendo_manutenzione_defaults();
	$input    = is_array( $input ) ? $input : array();

	return array(
		'attiva'    => empty( $input['attiva'] ) ? 0 : 1,
		'titolo'    => sanitize_text_field( (string) ( $input['titolo'] ?? $defaults['titolo'] ) ),
		'testo'     => sanitize_textarea_field( (string) ( $input['testo'] ?? $defaults['testo'] ) ),
		'etichetta' => sanitize_text_field( (string) ( $input['etichetta'] ?? $defaults['etichetta'] ) ),
		'contatto'  => sanitize_email( (string) ( $input['contatto'] ?? '' ) ),
		'pagine'    => array_values( array_filter( array_map( 'absint', (array) ( $input['pagine'] ?? array() ) ) ) ),
	);
}

add_action(
	'admin_init',
	static function (): void {
		register_setting(
			'crescendo_manutenzione_group',
			CRESCENDO_MANUTENZIONE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'crescendo_manutenzione_sanitize',
				'default'           => crescendo_manutenzione_defaults(),
			)
		);
	}
);

add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page(
			'crescendo',
			__( 'Manutenzione', 'crescendo' ),
			__( 'Manutenzione', 'crescendo' ),
			'manage_options',
			'crescendo-manutenzione',
			'crescendo_render_manutenzione'
		);
	},
	20
);

/**
 * Pagina di amministrazione.
 */
function crescendo_render_manutenzione(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$data     = crescendo_manutenzione();
	$option   = CRESCENDO_MANUTENZIONE_OPTION;
	$anteprima = add_query_arg( 'crescendo_manutenzione', '1', home_url( '/' ) );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Manutenzione', 'crescendo' ); ?></h1>

		<p>
			<?php esc_html_e( 'Con la manutenzione attiva i visitatori vedono una pagina di avviso, mentre tu continui a vedere e modificare il sito normale. Il tema non cambia: quello che salvi nel Site Editor resta visibile a te.', 'crescendo' ); ?>
		</p>

		<form method="post" action="options.php">
			<?php settings_fields( 'crescendo_manutenzione_group' ); ?>

			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Stato', 'crescendo' ); ?></th>
					<td>
						<label>
							<input type="checkbox" name="<?php echo esc_attr( $option ); ?>[attiva]" value="1" <?php checked( ! empty( $data['attiva'] ) ); ?>>
							<?php esc_html_e( 'Sito in manutenzione', 'crescendo' ); ?>
						</label>
						<p class="description"><?php esc_html_e( 'Chi è loggato come amministratore non vede la pausa. Per controllare la pagina come la vede un visitatore usa il link qui sotto.', 'crescendo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crescendo-manutenzione-pagine"><?php esc_html_e( 'Contenuti sempre visibili', 'crescendo' ); ?></label></th>
					<td>
						<?php
						$pagine_scelte = array_values( array_filter( array_map( 'absint', (array) ( $data['pagine'] ?? array() ) ) ) );
						$contenuti     = array_merge(
							get_pages(
								array(
									'post_status' => 'publish',
									'sort_column' => 'post_title',
									'sort_order'  => 'ASC',
								)
							),
							get_posts(
								array(
									'post_type'      => 'modulo',
									'post_status'    => 'publish',
									'posts_per_page' => -1,
									'orderby'        => 'title',
									'order'          => 'ASC',
								)
							),
							get_posts(
								array(
									'post_type'      => 'evento',
									'post_status'    => 'publish',
									'posts_per_page' => -1,
									'orderby'        => 'title',
									'order'          => 'ASC',
								)
							)
						);

						usort(
							$contenuti,
							static fn( WP_Post $a, WP_Post $b ): int => strcasecmp( $a->post_title, $b->post_title )
						);
						?>
						<select multiple size="10" id="crescendo-manutenzione-pagine" name="<?php echo esc_attr( $option ); ?>[pagine][]" class="regular-text">
							<?php foreach ( $contenuti as $contenuto ) : ?>
								<?php
								$tipo    = $contenuto->post_type;
								$prefisso = 'page' === $tipo ? '' : ( 'modulo' === $tipo ? __( 'Modulo — ', 'crescendo' ) : __( 'Evento — ', 'crescendo' ) );

								if ( 'page' === $tipo ) {
									$uri = get_page_uri( $contenuto );

									if ( (int) get_option( 'page_on_front' ) === (int) $contenuto->ID ) {
										$uri = '';
									} elseif ( (int) get_option( 'page_for_posts' ) === (int) $contenuto->ID ) {
										$uri = 'blog';
									}
								} else {
									$tipo_obj = get_post_type_object( $tipo );
									$base     = $tipo_obj && ! empty( $tipo_obj->rewrite['slug'] ) ? (string) $tipo_obj->rewrite['slug'] : $tipo;
									$uri      = $base . '/' . $contenuto->post_name;
								}
								?>
								<option value="<?php echo (int) $contenuto->ID; ?>" <?php selected( in_array( (int) $contenuto->ID, $pagine_scelte, true ) ); ?>>
									<?php echo esc_html( $prefisso . $contenuto->post_title . ' — /' . ( '' !== $uri ? $uri . '/' : '' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Pagine, moduli ed eventi selezionati restano raggiungibili da tutti anche con la manutenzione attiva. Tieni premuto Cmd (Mac) o Ctrl (Windows) per selezionarne più di uno.', 'crescendo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crescendo-manutenzione-titolo"><?php esc_html_e( 'Titolo', 'crescendo' ); ?></label></th>
					<td>
						<input class="regular-text" type="text" id="crescendo-manutenzione-titolo" name="<?php echo esc_attr( $option ); ?>[titolo]" value="<?php echo esc_attr( (string) $data['titolo'] ); ?>">
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crescendo-manutenzione-testo"><?php esc_html_e( 'Messaggio', 'crescendo' ); ?></label></th>
					<td>
						<textarea class="large-text" rows="4" id="crescendo-manutenzione-testo" name="<?php echo esc_attr( $option ); ?>[testo]"><?php echo esc_textarea( (string) $data['testo'] ); ?></textarea>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crescendo-manutenzione-etichetta"><?php esc_html_e( 'Testo del pulsante', 'crescendo' ); ?></label></th>
					<td>
						<input class="regular-text" type="text" id="crescendo-manutenzione-etichetta" name="<?php echo esc_attr( $option ); ?>[etichetta]" value="<?php echo esc_attr( (string) $data['etichetta'] ); ?>">
						<p class="description"><?php esc_html_e( 'Il pulsante apre l’email. Se lo lasci vuoto, il pulsante non compare.', 'crescendo' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="crescendo-manutenzione-contatto"><?php esc_html_e( 'Email di contatto', 'crescendo' ); ?></label></th>
					<td>
						<input class="regular-text" type="email" id="crescendo-manutenzione-contatto" name="<?php echo esc_attr( $option ); ?>[contatto]" value="<?php echo esc_attr( (string) $data['contatto'] ); ?>" placeholder="<?php echo esc_attr( crescendo_manutenzione_contatto() ); ?>">
						<p class="description"><?php esc_html_e( 'Se vuota vale l’email dell’associazione in Dati associazione.', 'crescendo' ); ?></p>
					</td>
				</tr>
			</table>

			<?php submit_button(); ?>
		</form>

		<hr>

		<p>
			<a class="button" href="<?php echo esc_url( $anteprima ); ?>" target="_blank" rel="noopener">
				<?php esc_html_e( 'Guarda la pagina di manutenzione', 'crescendo' ); ?>
			</a>
			<span class="description"><?php esc_html_e( 'Si apre in una nuova scheda, solo per te.', 'crescendo' ); ?></span>
		</p>
	</div>
	<?php
}

/**
 * Mostra la pagina di manutenzione.
 */
function crescendo_manutenzione_risposta(): void {
	$data      = crescendo_manutenzione();
	$titolo    = trim( (string) $data['titolo'] );
	$testo     = trim( (string) $data['testo'] );
	$etichetta = trim( (string) $data['etichetta'] );
	$email     = crescendo_manutenzione_contatto();
	$assoc     = function_exists( 'crescendo_site' ) ? trim( (string) ( crescendo_site()['intestatario'] ?? '' ) ) : '';

	if ( '' === $titolo ) {
		$titolo = __( 'Sito in manutenzione', 'crescendo' );
	}

	if ( '' === $assoc ) {
		$assoc = get_bloginfo( 'name' );
	}

	status_header( 503 );
	header( 'Retry-After: 3600' );
	nocache_headers();

	?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( $titolo . ' — ' . get_bloginfo( 'name' ) ); ?></title>
	<style>
		* { box-sizing: border-box; margin: 0; padding: 0; }
		body {
			min-height: 100vh;
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 1.5rem;
			background: #fdf8f2;
			color: #141414;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
		}
		.card {
			width: 100%;
			max-width: 30rem;
			padding: 2.5rem 2rem;
			border: 1px solid rgba(20, 20, 20, 0.1);
			border-radius: 1.5rem;
			background: #fff;
			text-align: center;
		}
		.badge {
			display: inline-block;
			margin-bottom: 1.25rem;
			padding: 0.35rem 0.9rem;
			border-radius: 999px;
			background: #fcd2a8;
			font-size: 0.75rem;
			font-weight: 700;
			letter-spacing: 0.08em;
			text-transform: uppercase;
		}
		h1 { margin-bottom: 0.75rem; font-size: 1.85rem; line-height: 1.2; }
		p { margin-bottom: 1.75rem; color: #555; font-size: 1rem; line-height: 1.6; }
		a.button-link {
			display: inline-block;
			padding: 0.75rem 1.5rem;
			border-radius: 999px;
			background: #9e1b1e;
			color: #fdf8f2;
			font-size: 0.95rem;
			font-weight: 600;
			text-decoration: none;
		}
		a.button-link:focus-visible { outline: 3px solid #141414; outline-offset: 3px; }
	</style>
</head>
<body>
	<div class="card">
		<span class="badge"><?php echo esc_html( $assoc ); ?></span>
		<h1><?php echo esc_html( $titolo ); ?></h1>
		<p><?php echo esc_html( $testo ); ?></p>
		<?php if ( '' !== $etichetta && '' !== $email ) : ?>
			<a class="button-link" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $etichetta ); ?></a>
		<?php endif; ?>
	</div>
</body>
</html>
	<?php
}

add_action(
	'template_redirect',
	static function (): void {
		if ( ! crescendo_manutenzione_attiva() ) {
			return;
		}

		// Bacheca, REST, cron e AJAX restano sempre raggiungibili.
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		if ( isset( $GLOBALS['pagenow'] ) && 'wp-login.php' === $GLOBALS['pagenow'] ) {
			return;
		}

		$anteprima = isset( $_GET['crescendo_manutenzione'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! $anteprima && ( current_user_can( 'manage_options' ) || ( function_exists( 'crescendo_utente_referente' ) && crescendo_utente_referente() ) ) ) {
			return;
		}

		if ( ! $anteprima && crescendo_manutenzione_pagina_visibile() ) {
			return;
		}

		crescendo_manutenzione_risposta();
		exit;
	},
	1
);

/**
 * Promemoria nella barra: il sito è in manutenzione.
 */
add_action(
	'admin_bar_menu',
	static function ( $bar ): void {
		if ( ! crescendo_manutenzione_attiva() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => 'crescendo-manutenzione',
				'title' => __( 'Manutenzione attiva', 'crescendo' ),
				'href'  => admin_url( 'admin.php?page=crescendo-manutenzione' ),
				'meta'  => array( 'title' => __( 'Il sito è nascosto ai visitatori. Clicca per disattivare.', 'crescendo' ) ),
			)
		);
	},
	100
);
