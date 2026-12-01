<?php
/**
 * Pannello di accessibilità.
 *
 * Le preferenze restano nel browser (localStorage): nessun cookie, nessuna
 * richiesta esterna, nessun dato personale inviato al sito.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * Link "Vai al contenuto": deve stare fuori dall'header sticky, altrimenti
 * resta intrappolato nel suo contesto di impilamento.
 */
add_action(
	'wp_body_open',
	static function (): void {
		if ( is_admin() ) {
			return;
		}
		?>
		<a class="crescendo-skip-link" href="#contenuto"><?php esc_html_e( 'Vai al contenuto', 'crescendo' ); ?></a>
		<?php
	},
	1
);

/**
 * Le preferenze salvate vengono applicate prima del disegno della pagina.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( is_admin() ) {
			return;
		}
		?>
		<script>
		(function () {
			try {
				var salvate = JSON.parse(window.localStorage.getItem('crescendo-a11y') || '{}');
				var radice = document.documentElement;
				if (salvate.testo && salvate.testo > 1) { radice.setAttribute('data-crescendo-testo', String(salvate.testo)); }
				if (salvate.contrasto) { radice.setAttribute('data-crescendo-contrasto', 'alto'); }
				if (salvate.trasparenze === false) { radice.setAttribute('data-crescendo-trasparenze', 'off'); }
				if (salvate.link) { radice.setAttribute('data-crescendo-link', 'sottolineati'); }
				if (salvate.spaziatura) { radice.setAttribute('data-crescendo-spaziatura', 'ampia'); }
				if (salvate.movimento) { radice.setAttribute('data-crescendo-movimento', 'ridotto'); }
				if (salvate.allineamento) { radice.setAttribute('data-crescendo-allineamento', 'sinistra'); }
			} catch (e) {}
		})();
		</script>
		<?php
	},
	1
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( is_admin() ) {
			return;
		}

		$path = CRESCENDO_PLUGIN_DIR . 'assets/accessibilita.js';

		if ( ! file_exists( $path ) ) {
			return;
		}

		wp_enqueue_script(
			'crescendo-accessibilita',
			CRESCENDO_PLUGIN_URL . 'assets/accessibilita.js',
			array(),
			(string) filemtime( $path ),
			true
		);
	}
);

/**
 * Il pulsante e il pannello, in fondo alla pagina.
 */
function crescendo_accessibilita_widget(): void {
	$GLOBALS['crescendo_a11y_rendered'] = true;
	?>
		<div class="crescendo-a11y" data-crescendo-a11y>
			<button type="button" class="crescendo-a11y__toggle" aria-expanded="false" aria-controls="crescendo-a11y-panel" aria-label="<?php esc_attr_e( 'Accessibilità', 'crescendo' ); ?>">
				<svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm9 5.5c-2.6.7-5.7 1-9 1s-6.4-.3-9-1L2.5 10c2 .5 4.3.8 6.5 1v11h2v-6h2v6h2V11c2.2-.2 4.5-.5 6.5-1L21 7.5z"/></svg>
				<span><?php esc_html_e( 'Accessibilità', 'crescendo' ); ?></span>
			</button>

			<section id="crescendo-a11y-panel" class="crescendo-a11y__panel" role="dialog" aria-modal="false" aria-labelledby="crescendo-a11y-title" hidden>
				<header class="crescendo-a11y__head">
					<h2 id="crescendo-a11y-title" class="crescendo-a11y__title"><?php esc_html_e( 'Accessibilità', 'crescendo' ); ?></h2>
					<button type="button" class="crescendo-a11y__close" aria-label="<?php esc_attr_e( 'Chiudi il pannello', 'crescendo' ); ?>">&times;</button>
				</header>

				<p class="crescendo-a11y__note"><?php esc_html_e( 'Le preferenze restano solo su questo dispositivo. Non raccogliamo dati.', 'crescendo' ); ?>
					<?php if ( '' !== get_privacy_policy_url() ) : ?>
						<a href="<?php echo esc_url( get_privacy_policy_url() ); ?>"><?php esc_html_e( 'Informativa privacy', 'crescendo' ); ?></a>
					<?php endif; ?>
				</p>

				<button type="button" class="crescendo-a11y__reset"><?php esc_html_e( 'Ripristina le impostazioni', 'crescendo' ); ?></button>

				<fieldset class="crescendo-a11y__group">
					<legend><?php esc_html_e( 'Dimensione del testo', 'crescendo' ); ?></legend>
					<div class="crescendo-a11y__size" role="group" aria-label="<?php esc_attr_e( 'Dimensione del testo', 'crescendo' ); ?>">
						<button type="button" data-size="1" aria-pressed="true">A</button>
						<button type="button" data-size="2" aria-pressed="false">A+</button>
						<button type="button" data-size="3" aria-pressed="false">A++</button>
					</div>
				</fieldset>

				<fieldset class="crescendo-a11y__group">
					<legend><?php esc_html_e( 'Lettura', 'crescendo' ); ?></legend>

					<label class="crescendo-a11y__row">
						<span><?php esc_html_e( 'Contrasto alto', 'crescendo' ); ?></span>
						<input type="checkbox" data-opt="contrasto">
					</label>

					<label class="crescendo-a11y__row">
						<span><?php esc_html_e( 'Mantieni sfocatura e trasparenze', 'crescendo' ); ?></span>
						<input type="checkbox" data-opt="trasparenze">
					</label>

					<label class="crescendo-a11y__row">
						<span><?php esc_html_e( 'Sottolinea i link', 'crescendo' ); ?></span>
						<input type="checkbox" data-opt="link">
					</label>

					<label class="crescendo-a11y__row">
						<span><?php esc_html_e( 'Aumenta la spaziatura', 'crescendo' ); ?></span>
						<input type="checkbox" data-opt="spaziatura">
					</label>

					<label class="crescendo-a11y__row">
						<span><?php esc_html_e( 'Allinea il testo a sinistra', 'crescendo' ); ?></span>
						<input type="checkbox" data-opt="allineamento">
					</label>

					<label class="crescendo-a11y__row">
						<span><?php esc_html_e( 'Riduci le animazioni', 'crescendo' ); ?></span>
						<input type="checkbox" data-opt="movimento">
					</label>
				</fieldset>

				<p class="crescendo-a11y__status" aria-live="polite"></p>
			</section>
		</div>
	<?php
}

add_action(
	'wp_footer',
	static function (): void {
		if ( is_admin() || ! empty( $GLOBALS['crescendo_a11y_rendered'] ) ) {
			return;
		}

		crescendo_accessibilita_widget();
	}
);
