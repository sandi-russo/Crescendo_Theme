<?php
/**
 * Plugin Name:       Crescendo Core
 * Plugin URI:        https://crescendoaps.it/
 * Description:       Strumenti del sito Crescendo APS: dati dell'associazione, eventi, podcast, team, moduli e integrazioni. La grafica resta nel tema.
 * Version:           0.9.10
 * Requires at least: 6.6
 * Requires PHP:      8.2
 * Author:            Crescendo APS
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       crescendo
 * Domain Path:       /languages
 *
 * @package Crescendo\Core
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'CRESCENDO_VERSION', '0.9.10' );
define( 'CRESCENDO_PLUGIN_FILE', __FILE__ );
define( 'CRESCENDO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CRESCENDO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once CRESCENDO_PLUGIN_DIR . 'inc/site-data.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/mail.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/sicurezza.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/seo.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/accessibilita.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/immagini.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/link-relativi.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/ruoli.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/manutenzione.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/avvisi.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/social-menu.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/pagamenti.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/donazioni.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/youtube.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/blocks.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/eventi.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/partnership.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/pagine.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/iubenda.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/moduli.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/moduli-eventi.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/team.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/bindings-eventi.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/eventi-panel.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/famiglia.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/famiglie.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/backup.php';
require_once CRESCENDO_PLUGIN_DIR . 'inc/admin.php';
