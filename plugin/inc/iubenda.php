<?php
/**
 * Iubenda: consenso cookie e link alle policy.
 *
 * Il codice di Privacy Controls arriva dalla dashboard Iubenda. Le pagine
 * locali Privacy e Cookie vengono ritirate con un redirect 301 alle policy
 * Iubenda, così i vecchi link continuano a funzionare.
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

/**
 * L'integrazione è attiva? Filtro per spegnerla senza toccare il codice.
 *
 * @return bool
 */
function crescendo_iubenda_attivo(): bool {
	$attivo = true;

	if ( function_exists( 'crescendo_site' ) ) {
		$dati   = crescendo_site();
		$attivo = ! isset( $dati['iubenda_attivo'] ) || ! empty( $dati['iubenda_attivo'] );
	}

	return (bool) apply_filters( 'crescendo_iubenda_attivo', $attivo );
}

/**
 * ID sito Iubenda.
 *
 * @return string
 */
function crescendo_iubenda_site_id(): string {
	return (string) apply_filters( 'crescendo_iubenda_site_id', '4780192' );
}

/**
 * ID della policy Iubenda.
 *
 * @return string
 */
function crescendo_iubenda_policy_id(): string {
	return (string) apply_filters( 'crescendo_iubenda_policy_id', '20492998' );
}

/**
 * URL della privacy policy Iubenda.
 *
 * @return string
 */
function crescendo_iubenda_privacy_url(): string {
	return 'https://www.iubenda.com/privacy-policy/' . crescendo_iubenda_policy_id();
}

/**
 * URL della cookie policy Iubenda.
 *
 * @return string
 */
function crescendo_iubenda_cookie_url(): string {
	return crescendo_iubenda_privacy_url() . '/cookie-policy';
}

/**
 * Privacy Controls and Cookie Solution.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( is_admin() || ! crescendo_iubenda_attivo() ) {
			return;
		}

		$site_id   = (int) crescendo_iubenda_site_id();
		$policy_id = (int) crescendo_iubenda_policy_id();
		?>
		<script type="text/javascript">
		var _iub = _iub || [];
		_iub.csConfiguration = {"askConsentAtCookiePolicyUpdate":true,"emailMarketing":{"theme":"dark"},"floatingPreferencesButtonDisplay":"bottom-left","siteId":<?php echo (int) $site_id; ?>,"storage":{"useSiteId":true},"whitelabel":false,"cookiePolicyId":<?php echo (int) $policy_id; ?>,"banner":{"acceptButtonDisplay":true,"closeButtonDisplay":false,"customizeButtonDisplay":true,"explicitWithdrawal":true,"position":"float-top-center","showTitle":false}};
		_iub.csLangConfiguration = {"it":{"cookiePolicyId":<?php echo (int) $policy_id; ?>}};
		</script>
		<script type="text/javascript" src="https://cs.iubenda.com/autoblocking/<?php echo esc_attr( (string) $site_id ); ?>.js"></script>
		<script type="text/javascript" src="https://cdn.iubenda.com/cs/iubenda_cs.js" charset="UTF-8" async></script>
		<?php
	},
	1
);

/**
 * Caricatore dei link policy Iubenda (per i link .iubenda-embed).
 */
add_action(
	'wp_footer',
	static function (): void {
		if ( is_admin() || ! crescendo_iubenda_attivo() ) {
			return;
		}
		?>
		<script type="text/javascript">
		(function (w,d) {var loader = function () {var s = d.createElement("script"), tag = d.getElementsByTagName("script")[0]; s.src="https://cdn.iubenda.com/iubenda.js"; tag.parentNode.insertBefore(s,tag);}; if(w.addEventListener){w.addEventListener("load", loader, false);}else if(w.attachEvent){w.attachEvent("onload", loader);}else{w.onload = loader;}})(window, document);
		</script>
		<?php
	},
	20
);

/**
 * Le vecchie pagine legali portano alle policy Iubenda.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( is_admin() || ! crescendo_iubenda_attivo() ) {
			return;
		}

		if ( is_page( 'privacy-policy' ) ) {
			wp_redirect( crescendo_iubenda_privacy_url(), 301 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}

		if ( is_page( 'cookie-policy' ) ) {
			wp_redirect( crescendo_iubenda_cookie_url(), 301 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect
			exit;
		}
	},
	1
);
