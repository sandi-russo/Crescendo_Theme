<?php
/**
 * Render della testata di pagina.
 *
 * @package Crescendo\Core
 *
 * @var array $attributes Attributi del blocco.
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

$crescendo_eyebrow = (string) ( $attributes['eyebrow'] ?? '' );
$crescendo_title   = trim( (string) ( $attributes['title'] ?? '' ) );
$crescendo_desc    = trim( (string) ( $attributes['descrizione'] ?? '' ) );
$crescendo_level   = 'p' === ( $attributes['level'] ?? 'h1' ) ? 'p' : 'h1';
$crescendo_bg      = (string) ( $attributes['background'] ?? 'event-navy' );
$crescendo_color   = (string) ( $attributes['textColor'] ?? 'off-white' );

// Le vecchie testate gialle diventano blu: una sola identità per le pagine.
if ( 'soft-peach' === $crescendo_bg ) {
	$crescendo_bg    = 'event-navy';
	$crescendo_color = 'off-white';
}

$crescendo_auto       = ! isset( $attributes['autoEdizione'] ) || ! empty( $attributes['autoEdizione'] );
$crescendo_categoria  = trim( (string) ( $attributes['categoria'] ?? '' ) );
$crescendo_editoriale = ! empty( $attributes['editoriale'] );

$crescendo_post_id = (int) get_the_ID();
$crescendo_evento_id = 'evento' === get_post_type( $crescendo_post_id ) ? $crescendo_post_id : 0;

// La descrizione breve dell'evento compare sotto il titolo, se il blocco
// non ha già una descrizione propria.
if ( '' === $crescendo_desc && $crescendo_evento_id > 0 ) {
	$crescendo_sottotitolo_evento = trim( (string) get_post_meta( $crescendo_evento_id, '_crescendo_sottotitolo', true ) );

	if ( '' !== $crescendo_sottotitolo_evento ) {
		$crescendo_desc = $crescendo_sottotitolo_evento;
	} else {
		$crescendo_descrizione_evento = trim( (string) get_post_meta( $crescendo_evento_id, '_crescendo_descrizione', true ) );

		if ( '' !== $crescendo_descrizione_evento ) {
			$crescendo_desc = trim( wp_strip_all_tags( $crescendo_descrizione_evento ) );
		} elseif ( function_exists( 'crescendo_evento_famiglia_id' ) ) {
			$crescendo_famiglia_sottotitolo_id = crescendo_evento_famiglia_id( $crescendo_evento_id );

			if ( $crescendo_famiglia_sottotitolo_id > 0 ) {
				$crescendo_famiglia_sottotitolo = crescendo_famiglia_sottotitolo( $crescendo_famiglia_sottotitolo_id );

				if ( '' !== $crescendo_famiglia_sottotitolo ) {
					$crescendo_desc = $crescendo_famiglia_sottotitolo;
				}
			}
		}
	}
}

// A un evento (o all'edizione corrente di una pagina madre) l'occhiello
// scritto nel pannello vince sul valore fisso del blocco. Se l'evento non
// ha un occhiello proprio, si usa quello fisso della famiglia.
if ( $crescendo_post_id > 0 && function_exists( 'crescendo_evento_occhiello' ) ) {
	$crescendo_occhiello = crescendo_evento_occhiello( $crescendo_post_id );

	if ( '' !== $crescendo_occhiello ) {
		$crescendo_eyebrow = $crescendo_occhiello;
	} elseif ( function_exists( 'crescendo_evento_famiglia_id' ) ) {
		$crescendo_famiglia_term = 0;

		if ( 'evento' === get_post_type( $crescendo_post_id ) ) {
			$crescendo_famiglia_term = crescendo_evento_famiglia_id( $crescendo_post_id );
		} elseif ( 'page' === get_post_type( $crescendo_post_id ) ) {
			$crescendo_corrente_occhiello = function_exists( 'crescendo_evento_corrente_pagina' ) ? crescendo_evento_corrente_pagina( $crescendo_post_id ) : null;

			if ( $crescendo_corrente_occhiello ) {
				$crescendo_famiglia_term = crescendo_evento_famiglia_id( (int) $crescendo_corrente_occhiello->ID );
			}

			if ( $crescendo_famiglia_term <= 0 && function_exists( 'crescendo_famiglia_da_pagina' ) ) {
				$crescendo_famiglia_term = crescendo_famiglia_da_pagina( $crescendo_post_id );
			}
		}

		if ( $crescendo_famiglia_term > 0 ) {
			$crescendo_famiglia_occhiello = crescendo_famiglia_occhiello( $crescendo_famiglia_term );

			if ( '' !== $crescendo_famiglia_occhiello ) {
				$crescendo_eyebrow = $crescendo_famiglia_occhiello;
			}
		}
	}
}

// Un evento figlio può nascondere anche l'occhiello della famiglia.
if ( '1' === (string) get_post_meta( $crescendo_post_id, '_crescendo_occhiello_nascondi', true ) ) {
	$crescendo_eyebrow = '';
}

// Il tipo di post vale anche nell'anteprima REST, dove is_page() è falso.
if ( $crescendo_auto && $crescendo_post_id > 0 && 'page' === get_post_type( $crescendo_post_id ) ) {
	$crescendo_corrente = crescendo_evento_corrente_pagina( $crescendo_post_id );

	if ( $crescendo_corrente && '' === $crescendo_eyebrow ) {
		$crescendo_anno = crescendo_evento_anno( $crescendo_corrente->ID );

		if ( '' !== $crescendo_anno ) {
			$crescendo_categoria = sprintf( __( 'Edizione %s', 'crescendo' ), $crescendo_anno );
		}
	}
}

$crescendo_badges = array();
$crescendo_badge_values = array(
	'categoria' => $crescendo_categoria,
	'data'      => (string) ( $attributes['data'] ?? '' ),
	'luogo'     => (string) ( $attributes['luogo'] ?? '' ),
	'prezzo'    => (string) ( $attributes['prezzo'] ?? '' ),
);

foreach ( array( 'categoria' => 'is-category', 'data' => '', 'luogo' => '', 'prezzo' => 'is-price' ) as $crescendo_key => $crescendo_class ) {
	$crescendo_value = trim( (string) $crescendo_badge_values[ $crescendo_key ] );

	if ( '' !== $crescendo_value ) {
		$crescendo_badges[] = array(
			'text'  => $crescendo_value,
			'class' => $crescendo_class,
		);
	}
}

$crescendo_cta_text = trim( (string) ( $attributes['ctaTesto'] ?? '' ) );
$crescendo_cta_url  = trim( (string) ( $attributes['ctaUrl'] ?? '' ) );

// Intestazione editoriale dell'evento: categoria a sinistra, stato a destra.
if ( $crescendo_editoriale && 'evento' === get_post_type( $crescendo_post_id ) ) {
	$crescendo_area_nome = '';
	$crescendo_aree      = wp_get_object_terms( $crescendo_post_id, 'area', array( 'fields' => 'names' ) );

	if ( ! is_wp_error( $crescendo_aree ) && ! empty( $crescendo_aree ) ) {
		$crescendo_area_nome = (string) $crescendo_aree[0];
	}

	$crescendo_occhiello_evento = trim( (string) get_post_meta( $crescendo_post_id, '_crescendo_occhiello', true ) );
	$crescendo_occhiello_fam    = '';
	$crescendo_term_fam         = function_exists( 'crescendo_evento_famiglia_id' ) ? crescendo_evento_famiglia_id( $crescendo_post_id ) : 0;

	if ( $crescendo_term_fam > 0 && function_exists( 'crescendo_famiglia_occhiello' ) ) {
		$crescendo_occhiello_fam = crescendo_famiglia_occhiello( $crescendo_term_fam );
	}

	$crescendo_etichetta_testata = '' !== $crescendo_occhiello_evento ? $crescendo_occhiello_evento : $crescendo_occhiello_fam;

	if ( '1' === (string) get_post_meta( $crescendo_post_id, '_crescendo_occhiello_nascondi', true ) ) {
		$crescendo_etichetta_testata = '';
	}

	$crescendo_eyebrow = 'Evento' . (
		'' !== $crescendo_etichetta_testata
			? ' · ' . $crescendo_etichetta_testata
			: ( '' !== $crescendo_area_nome ? ' · ' . $crescendo_area_nome : '' )
	);

	$crescendo_concluso = function_exists( 'crescendo_evento_concluso' ) && crescendo_evento_concluso( $crescendo_post_id );
	$crescendo_mostra   = '0' !== (string) get_post_meta( $crescendo_post_id, '_crescendo_mostra_iscrizione', true );
	$crescendo_modulo   = absint( get_post_meta( $crescendo_post_id, '_crescendo_modulo_id', true ) );
	$crescendo_link_isc = trim( (string) get_post_meta( $crescendo_post_id, '_crescendo_link_iscrizione', true ) );
	$crescendo_aperto   = $crescendo_mostra && ! $crescendo_concluso;

	if ( $crescendo_aperto && $crescendo_modulo > 0 && function_exists( 'crescendo_modulo_aperto' ) && ! crescendo_modulo_aperto( $crescendo_modulo ) ) {
		$crescendo_aperto = false;
	}

	if ( $crescendo_aperto ) {
		$crescendo_stato_testo  = __( 'Iscrizioni aperte', 'crescendo' );
		$crescendo_stato_classe = 'is-open';
	} elseif ( $crescendo_concluso ) {
		$crescendo_stato_testo  = __( 'Edizione conclusa', 'crescendo' );
		$crescendo_stato_classe = 'is-closed';
	} elseif ( $crescendo_modulo > 0 || '' !== $crescendo_link_isc || ! $crescendo_mostra ) {
		$crescendo_stato_testo  = __( 'Iscrizioni chiuse', 'crescendo' );
		$crescendo_stato_classe = 'is-closed';
	} else {
		$crescendo_anno_ev  = function_exists( 'crescendo_evento_anno' ) ? crescendo_evento_anno( $crescendo_post_id ) : '';
		$crescendo_luogo_ev = trim( (string) get_post_meta( $crescendo_post_id, '_crescendo_luogo', true ) );
		$crescendo_stato_testo = trim(
			( '' !== $crescendo_anno_ev ? sprintf( __( 'Edizione %s', 'crescendo' ), $crescendo_anno_ev ) : '' )
			. ( '' !== $crescendo_luogo_ev ? ' · ' . $crescendo_luogo_ev : '' )
		);

		if ( '' === $crescendo_stato_testo ) {
			$crescendo_stato_testo = __( 'Evento', 'crescendo' );
		}

		$crescendo_stato_classe = 'is-neutral';
	}

	$crescendo_badges = array(
		array(
			'text'  => $crescendo_stato_testo,
			'class' => 'is-status ' . $crescendo_stato_classe,
		),
	);
}

if ( '' === $crescendo_title ) {
	if ( is_singular() ) {
		$crescendo_title = get_the_title();
	} elseif ( is_archive() ) {
		$crescendo_title = get_the_archive_title();
	} elseif ( is_search() ) {
		/* translators: termine cercato */
		$crescendo_title = sprintf( __( 'Risultati per "%s"', 'crescendo' ), get_search_query() );
	} elseif ( is_404() ) {
		$crescendo_title = __( 'Pagina non trovata', 'crescendo' );
	} elseif ( is_home() ) {
		$crescendo_title = __( 'Blog', 'crescendo' );
	} else {
		// Anteprima nell'editor: il renderer del server non ha la query
		// principale, ma WordPress gli passa il post in lavorazione.
		$crescendo_ctx_id = (int) get_the_ID();

		if ( $crescendo_ctx_id > 0 && in_array( get_post_type( $crescendo_ctx_id ), array( 'page', 'post', 'evento' ), true ) ) {
			$crescendo_title = get_the_title( $crescendo_ctx_id );
		} else {
			$crescendo_title = get_bloginfo( 'name' );
		}
	}
}
?>
<header <?php echo get_block_wrapper_attributes( array( 'class' => crescendo_larghezza_classe( $attributes, 'wp-block-crescendo-testata crescendo-testata' . ( $crescendo_editoriale ? ' crescendo-testata--editoriale' : '' ) . ( 'event-navy' === $crescendo_bg ? ' crescendo-testata--navy' : '' ) ), 'style' => 'background-color:var(--wp--preset--color--' . esc_attr( $crescendo_bg ) . ');color:var(--wp--preset--color--' . esc_attr( $crescendo_color ) . ');' ) ); ?>>
	<div class="crescendo-testata__inner">
		<div class="crescendo-testata__main">
			<?php if ( '' !== $crescendo_eyebrow ) : ?>
				<p class="crescendo-testata__eyebrow"><?php echo esc_html( $crescendo_eyebrow ); ?></p>
			<?php endif; ?>

			<<?php echo esc_html( $crescendo_level ); ?> class="crescendo-testata__title"><?php echo esc_html( $crescendo_title ); ?></<?php echo esc_html( $crescendo_level ); ?>>

			<?php if ( $crescendo_badges ) : ?>
				<ul class="crescendo-testata__badges">
					<?php foreach ( $crescendo_badges as $crescendo_badge ) : ?>
						<li class="crescendo-testata__badge <?php echo esc_attr( $crescendo_badge['class'] ); ?>"><?php echo esc_html( $crescendo_badge['text'] ); ?></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php if ( '' !== $crescendo_cta_text && '' !== $crescendo_cta_url ) : ?>
			<a class="crescendo-testata__cta" href="<?php echo esc_url( $crescendo_cta_url ); ?>"><?php echo esc_html( $crescendo_cta_text ); ?></a>
		<?php endif; ?>

		<?php if ( '' !== $crescendo_desc ) : ?>
			<p class="crescendo-testata__desc"><?php echo esc_html( $crescendo_desc ); ?></p>
		<?php endif; ?>
	</div>
</header>
