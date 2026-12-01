<?php
/**
 * Raised when a cleanup is attempted without valid confirmation.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Cleanup;

defined( 'ABSPATH' ) || exit;

/**
 * Cleanup confirmation failure.
 */
final class CleanupNotConfirmedException extends \RuntimeException {}
