<?php
/**
 * Fonte di block binding per i campi dell'evento.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		register_block_bindings_source(
			'crescendo/evento',
			array(
				'label'              => __( 'Dati evento (Crescendo)', 'crescendo' ),
				'get_value_callback' => 'crescendo_evento_binding_value',
			)
		);
	}
);

/**
 * Fonte di block binding per i dati di contatto.
 */
add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'register_block_bindings_source' ) ) {
			return;
		}

		register_block_bindings_source(
			'crescendo/contatto',
			array(
				'label'              => __( 'Contatti (Crescendo)', 'crescendo' ),
				'get_value_callback' => 'crescendo_contact_binding_value',
			)
		);
	}
);

/**
 * Valore di un dato di contatto.
 *
 * @param array $args Argomenti del binding.
 * @return string
 */
function crescendo_contact_binding_value( array $args ): string {
	$campo = (string) ( $args['campo'] ?? '' );

	if ( 'mailto' === $campo ) {
		$email = trim( (string) ( crescendo_site()['email'] ?? '' ) );

		return is_email( $email ) ? 'mailto:' . $email : '';
	}

	return '';
}

/**
 * Valore di un campo evento.
 *
 * @param array $args Argomenti del binding.
 * @param mixed $block_instance Istanza del blocco.
 * @return string
 */
function crescendo_evento_binding_value( array $args, $block_instance ): string {
	$key = (string) ( $args['key'] ?? '' );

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

	switch ( $key ) {
		case 'data':
			$data = (string) get_post_meta( $post_id, '_crescendo_data_inizio', true );
			return $data ? esc_html( date_i18n( 'j F Y', strtotime( $data ) ) ) : '';

		case 'data_breve':
			$data = (string) get_post_meta( $post_id, '_crescendo_data_inizio', true );
			return $data ? esc_html( date_i18n( 'j M', strtotime( $data ) ) ) : '';

		case 'data_iso':
			return esc_html( (string) get_post_meta( $post_id, '_crescendo_data_inizio', true ) );

		case 'ora':
			return esc_html( function_exists( 'crescendo_evento_orario' ) ? crescendo_evento_orario( $post_id ) : (string) get_post_meta( $post_id, '_crescendo_ora_inizio', true ) );

		case 'luogo':
			return esc_html( (string) get_post_meta( $post_id, '_crescendo_luogo', true ) );

		case 'indirizzo':
			return esc_html( (string) get_post_meta( $post_id, '_crescendo_indirizzo', true ) );

		case 'ingresso':
			$value = (string) get_post_meta( $post_id, '_crescendo_ingresso', true );
			return 'pagamento' === $value ? esc_html__( 'A pagamento', 'crescendo' ) : esc_html__( 'Ingresso gratuito', 'crescendo' );

		case 'link_iscrizione':
			$url = (string) get_post_meta( $post_id, '_crescendo_link_iscrizione', true );
			return $url ? esc_url( $url ) : '';

		default:
			return '';
	}
}
