<?php
/**
 * OPcache check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Performance;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Verifies that PHP OPcache is enabled for the web SAPI.
 */
final class OpcacheCheck extends AbstractCheck {

	public function get_id(): string {
		return 'performance.opcache';
	}

	public function get_category(): string {
		return CategoryRegistry::PERFORMANCE;
	}

	public function get_label(): string {
		return __( 'PHP OPcache', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks whether PHP caches compiled scripts in memory.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$recommendation = __( 'Ask your host to enable the Zend OPcache extension (opcache.enable=1). It is standard on most production PHP installs and speeds up every request.', 'reliovora-site-diagnostic' );

		if ( ! extension_loaded( 'Zend OPcache' ) ) {
			return $this->warning(
				__( 'OPcache is not installed', 'reliovora-site-diagnostic' ),
				__( 'PHP recompiles every WordPress file on every request.', 'reliovora-site-diagnostic' ),
				$recommendation
			);
		}

		if ( ! filter_var( ini_get( 'opcache.enable' ), FILTER_VALIDATE_BOOLEAN ) ) {
			return $this->warning(
				__( 'OPcache is installed but disabled', 'reliovora-site-diagnostic' ),
				__( 'The extension is loaded but opcache.enable is off, so compiled scripts are not cached.', 'reliovora-site-diagnostic' ),
				$recommendation
			);
		}

		$data = array(
			'memory_mb' => (int) ini_get( 'opcache.memory_consumption' ),
		);

		// opcache_get_status() may be restricted via opcache.restrict_api; it is optional detail.
		if ( function_exists( 'opcache_get_status' ) ) {
			$status = @opcache_get_status( false ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( is_array( $status ) && isset( $status['memory_usage'] ) ) {
				$used  = (float) $status['memory_usage']['used_memory'];
				$free  = (float) $status['memory_usage']['free_memory'];
				$total = $used + $free;

				$data['memory_used_pct'] = $total > 0 ? round( $used / $total * 100, 1 ) : null;
				$data['cache_full']      = ! empty( $status['cache_full'] );

				if ( ! empty( $status['cache_full'] ) ) {
					return $this->warning(
						__( 'OPcache memory is full', 'reliovora-site-diagnostic' ),
						__( 'OPcache is enabled but has run out of memory, so some scripts are no longer cached.', 'reliovora-site-diagnostic' ),
						__( 'Increase opcache.memory_consumption (and opcache.max_accelerated_files if needed).', 'reliovora-site-diagnostic' ),
						$data
					);
				}
			}
		}

		return $this->good(
			__( 'OPcache is enabled', 'reliovora-site-diagnostic' ),
			__( 'Compiled PHP scripts are cached in memory.', 'reliovora-site-diagnostic' ),
			$data
		);
	}
}
