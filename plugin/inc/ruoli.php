<?php
/**
 * Ruolo Referente: eventi, moduli e pagine madre degli eventi.
 *
 * Può creare e modificare eventi, moduli e le pagine madre degli eventi,
 * pubblicare le proprie modifiche e vedere il sito durante la manutenzione.
 * Non può toccare articoli, altre pagine, partnership, impostazioni,
 * utenti o plugin.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_REFERENTE_ROLE = 'crescendo_referente';

/**
 * Crea il ruolo e allinea i permessi a ogni caricamento.
 */
add_action(
	'init',
	static function (): void {
		$caps = array(
			'read'                 => true,
			'upload_files'         => true,
			'edit_posts'           => true,
			'edit_others_posts'    => true,
			'edit_published_posts' => true,
			'publish_posts'        => true,
			'edit_pages'           => true,
			'edit_others_pages'    => true,
			'edit_published_pages' => true,
			'publish_pages'        => true,
		);

		$role = get_role( CRESCENDO_REFERENTE_ROLE );

		if ( ! $role ) {
			add_role( CRESCENDO_REFERENTE_ROLE, __( 'Referente', 'crescendo' ), $caps );
			return;
		}

		foreach ( $caps as $cap => $grant ) {
			if ( $grant && ! $role->has_cap( $cap ) ) {
				$role->add_cap( $cap );
			}
		}
	}
);

/**
 * L'utente corrente è un referente (e non amministratore)?
 *
 * @param int $user_id ID utente, 0 per l'utente corrente.
 * @return bool
 */
function crescendo_utente_referente( int $user_id = 0 ): bool {
	$user = $user_id > 0 ? get_userdata( $user_id ) : wp_get_current_user();

	if ( ! $user instanceof WP_User ) {
		return false;
	}

	if ( $user->has_cap( 'manage_options' ) ) {
		return false;
	}

	return in_array( CRESCENDO_REFERENTE_ROLE, (array) $user->roles, true );
}

/**
 * Un contenuto è tra quelli che il referente può gestire?
 *
 * @param WP_Post $post Contenuto.
 * @return bool
 */
function crescendo_referente_contenuto_ammesso( WP_Post $post ): bool {
	if ( in_array( $post->post_type, array( 'evento', 'modulo', 'wp_block' ), true ) ) {
		return true;
	}

	return 'page' === $post->post_type && '1' === (string) get_post_meta( $post->ID, '_crescendo_pagina_madre', true );
}

/**
 * Limita modifica, pubblicazione e cancellazione ai contenuti ammessi.
 */
add_filter(
	'map_meta_cap',
	static function ( array $caps, string $cap, int $user_id, array $args ): array {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'publish_post', 'read_post' ), true ) ) {
			return $caps;
		}

		if ( ! crescendo_utente_referente( $user_id ) ) {
			return $caps;
		}

		$post_id = isset( $args[0] ) ? (int) $args[0] : 0;
		$post    = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post instanceof WP_Post || ! crescendo_referente_contenuto_ammesso( $post ) ) {
			return array( 'do_not_allow' );
		}

		if ( 'delete_post' === $cap ) {
			return array( 'do_not_allow' );
		}

		if ( 'read_post' === $cap ) {
			return array( 'read' );
		}

		if ( 'publish_post' === $cap ) {
			return 'page' === $post->post_type ? array( 'publish_pages' ) : array( 'publish_posts' );
		}

		return 'page' === $post->post_type ? array( 'edit_pages' ) : array( 'edit_posts' );
	},
	10,
	4
);

/**
 * Menu più stretto: niente Articoli, Partnership o nuova pagina.
 */
add_action(
	'admin_menu',
	static function (): void {
		if ( ! crescendo_utente_referente() ) {
			return;
		}

		remove_menu_page( 'edit.php' );
		remove_menu_page( 'edit.php?post_type=partnership' );
		remove_menu_page( 'crescendo' );
		remove_menu_page( 'edit.php?post_type=membro' );
		remove_submenu_page( 'crescendo', 'edit.php?post_type=membro' );
		remove_menu_page( 'edit-comments.php' );
		remove_menu_page( 'tools.php' );
		remove_submenu_page( 'edit.php?post_type=page', 'post-new.php?post_type=page' );
	},
	999
);

/**
 * Nella barra in alto togli i collegamenti ai contenuti non ammessi.
 *
 * @param WP_Admin_Bar $bar Barra.
 */
add_action(
	'admin_bar_menu',
	static function ( $bar ): void {
		if ( ! crescendo_utente_referente() || ! $bar instanceof WP_Admin_Bar ) {
			return;
		}

		foreach ( array( 'new-post', 'new-page', 'new-partnership' ) as $node ) {
			$bar->remove_node( $node );
		}
	},
	999
);

/**
 * Il referente non crea articoli, pagine, partnership o membri del team.
 */
add_action(
	'admin_init',
	static function (): void {
		if ( ! crescendo_utente_referente() ) {
			return;
		}

		global $pagenow;

		if ( 'post-new.php' !== $pagenow ) {
			return;
		}

		$tipo = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['post_type'] ) ) : 'post';

		if ( in_array( $tipo, array( 'post', 'page', 'partnership', 'membro' ), true ) ) {
			wp_safe_redirect( admin_url( 'edit.php?post_type=evento' ) );
			exit;
		}
	}
);

/**
 * L'elenco Pagine mostra solo le pagine madre degli eventi.
 *
 * @param WP_Query $query Query.
 */
add_action(
	'pre_get_posts',
	static function ( $query ): void {
		if ( ! is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() ) {
			return;
		}

		global $pagenow;

		if ( 'edit.php' !== $pagenow || 'page' !== (string) $query->get( 'post_type' ) ) {
			return;
		}

		if ( ! crescendo_utente_referente() ) {
			return;
		}

		$meta_query   = (array) $query->get( 'meta_query' );
		$meta_query[] = array(
			'key'   => '_crescendo_pagina_madre',
			'value' => '1',
		);

		$query->set( 'meta_query', $meta_query );
	}
);
