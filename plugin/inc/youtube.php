<?php
/**
 * Puntate del podcast lette da YouTube.
 *
 * Il canale è l'unica fonte: elenco dei video, titolo, data, durata,
 * descrizione e copertina arrivano da YouTube. Non si inserisce nulla a mano.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const CRESCENDO_YT_CHANNEL_OPTION = 'crescendo_youtube_channel';
const CRESCENDO_YT_VIDEOS_OPTION  = 'crescendo_youtube_videos';
const CRESCENDO_YT_CACHE          = 'crescendo_youtube_puntate';

/**
 * Intestazioni comuni: YouTube mostra la pagina completa solo a un browser.
 *
 * @param int $timeout Secondi.
 * @return array<string, mixed>
 */
function crescendo_youtube_request_args( int $timeout = 20 ): array {
	return array(
		'timeout'     => $timeout,
		'redirection' => 5,
		'headers'     => array(
			'User-Agent'      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
			'Accept-Language' => 'it-IT,it;q=0.9',
			'Cookie'          => 'SOCS=CAI',
		),
	);
}

/**
 * Indirizzo del canale YouTube, impostato una volta in Dati associazione.
 */
function crescendo_youtube_url(): string {
	$site = function_exists( 'crescendo_site' ) ? crescendo_site() : array();
	$url  = trim( (string) ( $site['youtube'] ?? '' ) );

	return '' !== $url ? $url : '';
}

/**
 * Codice del canale (UC...), ricavato dall'indirizzo e conservato.
 */
function crescendo_youtube_channel_id(): string {
	$url = crescendo_youtube_url();

	if ( '' === $url ) {
		return '';
	}

	$salvato = get_option( CRESCENDO_YT_CHANNEL_OPTION );

	if ( is_array( $salvato ) && ( $salvato['url'] ?? '' ) === $url && ! empty( $salvato['id'] ) ) {
		return (string) $salvato['id'];
	}

	$id = '';

	if ( preg_match( '~youtube\.com/channel/(UC[\w-]{22})~i', $url, $match ) ) {
		$id = $match[1];
	} else {
		$risposta = wp_remote_get( $url, crescendo_youtube_request_args( 10 ) );

		if ( ! is_wp_error( $risposta ) ) {
			$html = (string) wp_remote_retrieve_body( $risposta );

			if ( preg_match( '~"externalId":"(UC[\w-]{22})"~', $html, $match ) || preg_match( '~itemprop="identifier" content="(UC[\w-]{22})"~', $html, $match ) ) {
				$id = $match[1];
			}
		}
	}

	if ( '' === $id ) {
		return '';
	}

	update_option(
		CRESCENDO_YT_CHANNEL_OPTION,
		array(
			'url' => $url,
			'id'  => $id,
		),
		false
	);

	return $id;
}

/**
 * Video caricati sul canale: codice => titolo, nell'ordine di YouTube.
 *
 * @return array<string, string>
 */
function crescendo_youtube_channel_videos(): array {
	$canale = crescendo_youtube_channel_id();

	if ( '' === $canale ) {
		return array();
	}

	$risposta = wp_remote_get( 'https://www.youtube.com/channel/' . rawurlencode( $canale ) . '/videos', crescendo_youtube_request_args( 12 ) );

	if ( is_wp_error( $risposta ) ) {
		return array();
	}

	$html = (string) wp_remote_retrieve_body( $risposta );

	if ( '' === $html ) {
		return array();
	}

	$blocchi = explode( '"lockupViewModel":', $html );
	$video    = array();

	foreach ( $blocchi as $blocco ) {
		if ( ! preg_match( '~"contentId":\s*"([A-Za-z0-9_-]{11})"~', $blocco, $codice ) ) {
			continue;
		}

		if ( ! preg_match( '~"lockupMetadataViewModel":\s*\{"title":\s*\{"content":\s*"((?:[^"\\\\]|\\\\.)*)"~', $blocco, $titolo ) ) {
			continue;
		}

		$testo = json_decode( '"' . $titolo[1] . '"' );

		if ( ! is_string( $testo ) || '' === trim( $testo ) ) {
			continue;
		}

		$video[ $codice[1] ] = trim( $testo );
	}

	return $video;
}

/**
 * Scarica i dettagli (data, durata, descrizione) dei video mancanti.
 *
 * @param array<int, string>       $codici Codici da scaricare.
 * @param array<string, array>     $noti   Dettagli già in cache.
 * @return array<string, array>
 */
function crescendo_youtube_fetch_details( array $codici, array $noti ): array {
	$codici = array_slice( array_values( array_unique( $codici ) ), 0, 24 );
	$pagine = array();

	if ( class_exists( '\WpOrg\Requests\Requests' ) ) {
		$richieste = array();

		foreach ( $codici as $codice ) {
			$richieste[ $codice ] = array(
				'url'     => 'https://www.youtube.com/watch?v=' . $codice,
				'type'    => 'GET',
				'headers' => array(
					'User-Agent'      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
					'Accept-Language' => 'it-IT,it;q=0.9',
					'Cookie'          => 'SOCS=CAI',
				),
				'options' => array( 'timeout' => 10 ),
			);
		}

		try {
			$risposte = \WpOrg\Requests\Requests::request_multiple( $richieste );
		} catch ( \Throwable $errore ) {
			$risposte = array();
		}

		foreach ( $risposte as $codice => $risposta ) {
			if ( is_object( $risposta ) && isset( $risposta->status_code, $risposta->body ) && 200 === (int) $risposta->status_code ) {
				$pagine[ $codice ] = (string) $risposta->body;
			}
		}
	} else {
		foreach ( $codici as $codice ) {
			$risposta = wp_remote_get( 'https://www.youtube.com/watch?v=' . $codice, crescendo_youtube_request_args( 10 ) );

			if ( ! is_wp_error( $risposta ) && 200 === (int) wp_remote_retrieve_response_code( $risposta ) ) {
				$pagine[ $codice ] = (string) wp_remote_retrieve_body( $risposta );
			}
		}
	}

	foreach ( $pagine as $codice => $html ) {
		$dettaglio = crescendo_youtube_parse_video( $html );

		if ( null !== $dettaglio ) {
			$noti[ $codice ] = $dettaglio;
		}
	}

	return $noti;
}

/**
 * Estrae data, durata e descrizione dalla pagina di un video.
 *
 * @param string $html Pagina.
 * @return array<string, int|string>|null
 */
function crescendo_youtube_parse_video( string $html ): ?array {
	$data = 0;

	if ( preg_match( '~itemprop="datePublished" content="([^"]+)"~', $html, $match ) ) {
		$data = (int) strtotime( $match[1] );
	} elseif ( preg_match( '~"publishDate":"(\d{4}-\d{2}-\d{2})"~', $html, $match ) ) {
		$data = (int) strtotime( $match[1] );
	}

	$durata      = 0;
	$descrizione = '';

	if ( preg_match( '~"lengthSeconds":"(\d+)"~', $html, $match ) ) {
		$durata = (int) $match[1];
	}

	if ( preg_match( '~"shortDescription":"((?:[^"\\\\]|\\\\.)*)"~', $html, $match ) ) {
		$testo = json_decode( '"' . $match[1] . '"' );

		if ( is_string( $testo ) ) {
			$descrizione = $testo;
		}
	}

	if ( '' === $descrizione && preg_match( '~<meta name="description" content="([^"]*)"~', $html, $match ) ) {
		$descrizione = html_entity_decode( $match[1], ENT_QUOTES, 'UTF-8' );
	}

	if ( $data <= 0 ) {
		return null;
	}

	return array(
		'data'        => $data,
		'durata'      => $durata,
		'descrizione' => crescendo_youtube_clean_description( $descrizione ),
	);
}

/**
 * Prima parte utile della descrizione: senza link, hashtag e righe vuote.
 *
 * @param string $testo Descrizione YouTube.
 */
function crescendo_youtube_clean_description( string $testo ): string {
	$testo = str_replace( array( "\r\n", "\r" ), "\n", $testo );
	$righe = preg_split( '/\n+/', $testo ) ?: array();
	$buone = array();

	foreach ( $righe as $riga ) {
		$riga = trim( $riga );

		if ( '' === $riga ) {
			continue;
		}

		if ( preg_match( '~^(?:https?://|www\.)~i', $riga ) || preg_match( '~#\S+~', $riga ) || preg_match( '~^🎙|^👉|^📲~u', $riga ) ) {
			continue;
		}

		$buone[] = $riga;

		if ( count( $buone ) >= 1 ) {
			break;
		}
	}

	$testo = wp_strip_all_tags( implode( ' ', $buone ) );
	$testo = str_replace( array( '*', '_' ), '', $testo );
	$testo = trim( (string) preg_replace( '~\s+~u', ' ', $testo ) );
	$testo = (string) preg_replace( '~\s+([,.;:!?])~u', '$1', $testo );

	return wp_trim_words( $testo, 26, '…' );
}

/**
 * Numero della puntata ricavato dal titolo ("Ep.14", "Ep. 3", "Episodio 2").
 *
 * @param string $titolo Titolo YouTube.
 */
function crescendo_youtube_episode_number( string $titolo ): string {
	if ( preg_match( '~\bEp(?:isodio)?\.?\s*(\d{1,3})\b~iu', $titolo, $match ) ) {
		return (string) (int) $match[1];
	}

	return '';
}

/**
 * Titolo senza il numero finale, già mostrato a sinistra.
 *
 * @param string $titolo Titolo YouTube.
 */
function crescendo_youtube_clean_title( string $titolo ): string {
	$pulito = preg_replace( '~\s*[|\-–—]?\s*\bEp(?:isodio)?\.?\s*\d{1,3}\s*$~iu', '', $titolo );
	$pulito = is_string( $pulito ) ? trim( $pulito ) : $titolo;

	return '' !== $pulito ? $pulito : $titolo;
}

/**
 * Durata leggibile: "1 h 12 min", "44 min".
 *
 * @param int $secondi Secondi.
 */
function crescendo_youtube_duration( int $secondi ): string {
	if ( $secondi < 60 ) {
		return '';
	}

	$minuti = (int) floor( $secondi / 60 );
	$ore    = (int) floor( $minuti / 60 );

	if ( $ore > 0 ) {
		return sprintf( '%d h %02d min', $ore, $minuti % 60 );
	}

	return sprintf( '%d min', $minuti );
}

/**
 * Le puntate, dalla più recente.
 *
 * @param int $limite Quante restituirne (0 = tutte).
 * @return array<int, array<string, int|string>>
 */
function crescendo_youtube_episodes( int $limite = 0 ): array {
	$cache = get_transient( CRESCENDO_YT_CACHE );

	if ( is_array( $cache ) ) {
		return $limite > 0 ? array_slice( $cache, 0, $limite ) : $cache;
	}

	$canale = crescendo_youtube_channel_id();

	if ( '' === $canale ) {
		return array();
	}

	$elenco    = crescendo_youtube_channel_videos();
	$dettagli  = get_option( CRESCENDO_YT_VIDEOS_OPTION, array() );
	$dettagli  = is_array( $dettagli ) ? $dettagli : array();
	$mancanti  = array_values( array_diff( array_keys( $elenco ), array_keys( $dettagli ) ) );

	if ( $mancanti ) {
		$dettagli = crescendo_youtube_fetch_details( $mancanti, $dettagli );

		// Il titolo viene dall'elenco del canale, che cambia nel tempo: lo conserviamo.
		foreach ( $elenco as $codice => $titolo ) {
			if ( isset( $dettagli[ $codice ] ) ) {
				$dettagli[ $codice ]['titolo'] = $titolo;
			}
		}

		if ( count( $dettagli ) > 200 ) {
			uasort(
				$dettagli,
				static fn( array $a, array $b ): int => (int) ( $b['data'] ?? 0 ) <=> (int) ( $a['data'] ?? 0 )
			);
			$dettagli = array_slice( $dettagli, 0, 200, true );
		}

		update_option( CRESCENDO_YT_VIDEOS_OPTION, $dettagli, false );
	}

	$puntate = array();

	foreach ( $dettagli as $codice => $dettaglio ) {
		$titolo = (string) ( $dettaglio['titolo'] ?? '' );
		$numero = crescendo_youtube_episode_number( $titolo );
		$durata = (int) ( $dettaglio['durata'] ?? 0 );
		$data   = (int) ( $dettaglio['data'] ?? 0 );

		// Le puntate hanno il numero nel titolo; in mancanza valgono i video lunghi.
		// Così restano fuori gli short e gli estratti.
		if ( '' === $numero && $durata < 1500 ) {
			continue;
		}

		if ( '' === $titolo || $data <= 0 ) {
			continue;
		}

		$puntate[] = array(
			'codice'      => (string) $codice,
			'numero'      => $numero,
			'titolo'      => $titolo,
			'data'        => $data,
			'durata'      => $durata,
			'descrizione' => (string) ( $dettaglio['descrizione'] ?? '' ),
			'url'         => 'https://www.youtube.com/watch?v=' . $codice,
			'copertina'   => 'https://i.ytimg.com/vi/' . $codice . '/maxresdefault.jpg',
		);
	}

	usort(
		$puntate,
		static fn( array $a, array $b ): int => (int) $b['data'] <=> (int) $a['data']
	);

	set_transient( CRESCENDO_YT_CACHE, $puntate, $puntate ? HOUR_IN_SECONDS : 5 * MINUTE_IN_SECONDS );

	return $limite > 0 ? array_slice( $puntate, 0, $limite ) : $puntate;
}

/**
 * Svuota la cache quando cambia il canale.
 */
add_action(
	'update_option_' . CRESCENDO_SITE_OPTION,
	static function (): void {
		delete_transient( CRESCENDO_YT_CACHE );
		delete_transient( CRESCENDO_YT_CHANNEL_OPTION );
		delete_option( CRESCENDO_YT_CHANNEL_OPTION );
	}
);
