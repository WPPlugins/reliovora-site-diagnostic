<?php
/**
 * Uninstall entry point.
 *
 * @package ReliovoraSiteDiagnostic
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
	return;
}

define( 'RELIOVORA_UNINSTALLING', true );

if ( ! defined( 'RELIOVORA_VERSION' ) ) {
	define( 'RELIOVORA_VERSION', '0.9.0' );
}

require_once __DIR__ . '/src/Autoloader.php';

ReliovoraSiteDiagnostic\Autoloader::register( 'ReliovoraSiteDiagnostic\\', __DIR__ . '/src/' );

ReliovoraSiteDiagnostic\Core\Uninstaller::uninstall();
