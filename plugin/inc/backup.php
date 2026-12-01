<?php
/**
 * Backup del modello della home.
 *
 * Il modello vive nel database; questo modulo ne tiene una copia dentro il tema,
 * così viaggia con lo zip e si può ripristinare dopo lo spostamento del sito.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Cartella di backup nel tema attivo.
 */
function crescendo_backup_dir(): string {
	return get_stylesheet_directory() . '/backup';
}

/**
 * Percorso del file di backup.
 */
function crescendo_backup_file(): string {
	return crescendo_backup_dir() . '/front-page.json';
}

/**
 * Scrive il contenuto del modello su file.
 *
 * @param string $content Contenuto del modello.
 * @return bool
 */
function crescendo_backup_write( string $content ): bool {
	$dir = crescendo_backup_dir();

	if ( ! wp_mkdir_p( $dir ) ) {
		return false;
	}

	$data = array(
		'exported_at' => current_time( 'mysql' ),
		'theme'       => get_stylesheet(),
		'content'     => $content,
	);

	$json = wp_json_encode( $data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );

	if ( ! is_string( $json ) ) {
		return false;
	}

	return false !== file_put_contents( crescendo_backup_file(), $json ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
}

/**
 * ID della pagina impostata come home.
 */
function crescendo_home_id(): int {
	$id = (int) get_option( 'page_on_front' );

	return ( $id > 0 && 'page' === get_post_type( $id ) ) ? $id : 0;
}

/**
 * Esporta il contenuto della pagina Home.
 *
 * @return array{ok: bool, message: string}
 */
function crescendo_backup_export(): array {
	$home_id = crescendo_home_id();

	if ( ! $home_id ) {
		return array(
			'ok'      => false,
			'message' => __( 'Nessuna pagina impostata come home: controlla Impostazioni → Lettura.', 'crescendo' ),
		);
	}

	$page = get_post( $home_id );

	if ( ! $page || '' === trim( (string) $page->post_content ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'La pagina Home è vuota: non c\'è nulla da esportare.', 'crescendo' ),
		);
	}

	if ( ! crescendo_backup_write( (string) $page->post_content ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Non riesco a scrivere nella cartella backup del tema (permessi).', 'crescendo' ),
		);
	}

	return array(
		'ok'      => true,
		'message' => __( 'Backup della home salvato nel tema.', 'crescendo' ),
	);
}

/**
 * Ripristina la pagina Home dal file di backup.
 *
 * @return array{ok: bool, message: string}
 */
function crescendo_backup_import(): array {
	$file = crescendo_backup_file();

	if ( ! file_exists( $file ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Nessun backup trovato nel tema.', 'crescendo' ),
		);
	}

	$raw  = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$data = json_decode( (string) $raw, true );

	if ( ! is_array( $data ) || empty( $data['content'] ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Il file di backup non è leggibile.', 'crescendo' ),
		);
	}

	$home_id = crescendo_home_id();

	if ( ! $home_id ) {
		return array(
			'ok'      => false,
			'message' => __( 'Nessuna pagina impostata come home.', 'crescendo' ),
		);
	}

	$post_id = wp_update_post(
		array(
			'ID'           => $home_id,
			'post_content' => (string) $data['content'],
		),
		true
	);

if ( is_wp_error( $post_id ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Ripristino non riuscito.', 'crescendo' ),
		);
	}

	return array(
		'ok'      => true,
		'message' => __( 'Home ripristinata dal backup.', 'crescendo' ),
	);
}

/**
 * Sposta il contenuto del modello front-page dentro la pagina Home.
 *
 * Serve una volta sola, per i siti dove la home è ancora un modello del
 * Site Editor: dopo, la home si modifica da Pagine → Home.
 *
 * @return array{ok: bool, message: string}
 */
function crescendo_home_migra(): array {
	$home_id = crescendo_home_id();

	if ( ! $home_id ) {
		return array(
			'ok'      => false,
			'message' => __( 'Nessuna pagina impostata come home: controlla Impostazioni → Lettura.', 'crescendo' ),
		);
	}

	$templates = get_posts(
		array(
			'post_type'   => 'wp_template',
			'name'        => 'front-page',
			'post_status' => 'publish',
			'numberposts' => 1,
		)
	);

	if ( ! $templates ) {
		return array(
			'ok'      => false,
			'message' => __( 'La home è già dentro la pagina: non c\'è nulla da spostare.', 'crescendo' ),
		);
	}

	$blocchi = parse_blocks( $templates[0]->post_content );
	$interni = null;

	foreach ( $blocchi as $blocco ) {
		if ( 'core/group' === ( $blocco['blockName'] ?? '' ) && 'main' === ( $blocco['attrs']['tagName'] ?? '' ) ) {
			$interni = $blocco['innerBlocks'];
			break;
		}
	}

	if ( null === $interni ) {
		return array(
			'ok'      => false,
			'message' => __( 'Il modello della home non ha la struttura attesa.', 'crescendo' ),
		);
	}

	$contenuto = serialize_blocks( $interni );

	$aggiornata = wp_update_post(
		array(
			'ID'           => $home_id,
			'post_content' => $contenuto,
		),
		true
	);

	if ( is_wp_error( $aggiornata ) ) {
		return array(
			'ok'      => false,
			'message' => __( 'Non riesco a scrivere nella pagina Home.', 'crescendo' ),
		);
	}

	wp_delete_post( $templates[0]->ID, true );
	crescendo_backup_write( $contenuto );

	return array(
		'ok'      => true,
		'message' => __( 'Home spostata nella pagina: ora la modifichi da Pagine → Home.', 'crescendo' ),
	);
}

/**
 * Backup automatico quando si salva la pagina Home.
 *
 * @param int     $post_id ID del post.
 * @param WP_Post $post    Post salvato.
 */
add_action(
	'save_post_page',
	static function ( int $post_id, WP_Post $post ): void {
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( (int) get_option( 'page_on_front' ) !== $post_id ) {
			return;
		}

		crescendo_backup_write( (string) $post->post_content );
	},
	10,
	2
);

add_action(
	'admin_menu',
	static function (): void {
		add_submenu_page(
			'crescendo',
			__( 'Backup home', 'crescendo' ),
			__( 'Backup home', 'crescendo' ),
			'manage_options',
			'crescendo-backup',
			'crescendo_render_backup_page'
		);
	},
	12
);

add_action(
	'admin_post_crescendo_backup_export',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permessi insufficienti.', 'crescendo' ) );
		}
		check_admin_referer( 'crescendo_backup_export' );

		$result = crescendo_backup_export();
		wp_safe_redirect( add_query_arg( 'crescendo_notice', $result['ok'] ? 'exported' : 'export_failed', admin_url( 'admin.php?page=crescendo-backup' ) ) );
		exit;
	}
);

add_action(
	'admin_post_crescendo_home_migra',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permessi insufficienti.', 'crescendo' ) );
		}
		check_admin_referer( 'crescendo_home_migra' );

		$result = crescendo_home_migra();
		wp_safe_redirect( add_query_arg( 'crescendo_notice', $result['ok'] ? 'migrated' : 'migrate_failed', admin_url( 'admin.php?page=crescendo-backup' ) ) );
		exit;
	}
);

add_action(
	'admin_post_crescendo_backup_import',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permessi insufficienti.', 'crescendo' ) );
		}
		check_admin_referer( 'crescendo_backup_import' );

		$result = crescendo_backup_import();
		wp_safe_redirect( add_query_arg( 'crescendo_notice', $result['ok'] ? 'imported' : 'import_failed', admin_url( 'admin.php?page=crescendo-backup' ) ) );
		exit;
	}
);

/**
 * Pagina di amministrazione.
 */
function crescendo_render_backup_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$file     = crescendo_backup_file();
	$exists   = file_exists( $file );
	$modified = $exists ? gmdate( 'd/m/Y H:i', (int) filemtime( $file ) + (int) ( get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) ) : '';
	$notice   = isset( $_GET['crescendo_notice'] ) ? sanitize_key( (string) $_GET['crescendo_notice'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Backup della home', 'crescendo' ); ?></h1>

		<?php if ( 'exported' === $notice ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Backup salvato nel tema.', 'crescendo' ); ?></p></div>
		<?php elseif ( 'imported' === $notice ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Modello ripristinato dal backup.', 'crescendo' ); ?></p></div>
		<?php elseif ( 'migrated' === $notice ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Home spostata nella pagina: ora la modifichi da Pagine → Home.', 'crescendo' ); ?></p></div>
		<?php elseif ( 'migrate_failed' === $notice ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Spostamento non riuscito.', 'crescendo' ); ?></p></div>
		<?php elseif ( $notice ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Operazione non riuscita. Controlla i permessi della cartella backup.', 'crescendo' ); ?></p></div>
		<?php endif; ?>

		<p><?php esc_html_e( 'La home è una pagina come le altre. Questa pagina ne tiene una copia dentro il tema, così viaggia con lo zip.', 'crescendo' ); ?></p>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'File di backup', 'crescendo' ); ?></th>
				<td><code><?php echo esc_html( str_replace( ABSPATH, '', $file ) ); ?></code></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Ultimo backup', 'crescendo' ); ?></th>
				<td><?php echo $exists ? esc_html( $modified ) : esc_html__( 'Nessun backup', 'crescendo' ); ?></td>
			</tr>
		</table>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
			<input type="hidden" name="action" value="crescendo_backup_export">
			<?php wp_nonce_field( 'crescendo_backup_export' ); ?>
			<?php submit_button( __( 'Esporta la home nel tema', 'crescendo' ), 'primary', 'submit', false ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:8px;">
			<input type="hidden" name="action" value="crescendo_home_migra">
			<?php wp_nonce_field( 'crescendo_home_migra' ); ?>
			<?php submit_button( __( 'Porta la home nella pagina', 'crescendo' ), 'secondary', 'submit', false, array( 'onclick' => "return confirm('Spostare il contenuto del modello dentro la pagina Home? Il modello verrà eliminato.');" ) ); ?>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
			<input type="hidden" name="action" value="crescendo_backup_import">
			<?php wp_nonce_field( 'crescendo_backup_import' ); ?>
			<?php submit_button( __( 'Ripristina dal backup', 'crescendo' ), 'secondary', 'submit', false, array( 'onclick' => "return confirm('Sovrascrivere la home con il backup?');" ) ); ?>
		</form>

		<p class="description" style="margin-top:16px;">
			<?php esc_html_e( 'Il backup viene aggiornato automaticamente ogni volta che salvi la pagina Home.', 'crescendo' ); ?>
		</p>
	</div>
	<?php
}
