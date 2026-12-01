<?php
/**
 * Reliovora Site Diagnostic
 *
 * @package           ReliovoraSiteDiagnostic
 * @author            Djouonang Landry
 * @copyright         2026 Djouonang Landry
 * @license           GPL-2.0-or-later
 *
 * @wordpress-plugin
 * Plugin Name:       Reliovora Site Diagnostic
 * Description:       WordPress website health, performance &amp; diagnostics. Analyzes performance, database, configuration, plugin/theme and SEO-related technical checks and produces actionable health reports. Not a malware or vulnerability scanner.
 * Version:           0.9.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            Djouonang Landry
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       reliovora-site-diagnostic
 * Domain Path:       /languages
 */

/*
 * This file must stay parseable by old PHP versions so the requirements
 * notice can be shown instead of a fatal error. Keep modern syntax in src/.
 */

defined( 'ABSPATH' ) || exit;

define( 'RELIOVORA_VERSION', '0.9.0' );
define( 'RELIOVORA_FILE', __FILE__ );
define( 'RELIOVORA_PATH', plugin_dir_path( __FILE__ ) );
define( 'RELIOVORA_URL', plugin_dir_url( __FILE__ ) );
define( 'RELIOVORA_BASENAME', plugin_basename( __FILE__ ) );
define( 'RELIOVORA_MIN_PHP', '8.0' );
define( 'RELIOVORA_MIN_WP', '6.4' );

require_once RELIOVORA_PATH . 'src/Core/Requirements.php';

$reliovora_requirements = new ReliovoraSiteDiagnostic\Core\Requirements( RELIOVORA_MIN_PHP, RELIOVORA_MIN_WP );

if ( ! $reliovora_requirements->met() ) {
	$reliovora_requirements->register_notice();
	unset( $reliovora_requirements );
	return;
}

unset( $reliovora_requirements );

require_once RELIOVORA_PATH . 'src/Autoloader.php';

ReliovoraSiteDiagnostic\Autoloader::register( 'ReliovoraSiteDiagnostic\\', RELIOVORA_PATH . 'src/' );

register_activation_hook( __FILE__, array( 'ReliovoraSiteDiagnostic\\Core\\Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ReliovoraSiteDiagnostic\\Core\\Deactivator', 'deactivate' ) );

/**
 * Returns the main plugin instance.
 *
 * @return ReliovoraSiteDiagnostic\Plugin
 */
function reliovora_site_diagnostic() {
	return ReliovoraSiteDiagnostic\Plugin::instance();
}

add_action( 'plugins_loaded', array( reliovora_site_diagnostic(), 'boot' ) );
