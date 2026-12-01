<?php
/**
 * Redirect notices.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Maps whitelisted notice codes from the query string to messages, so no
 * user-supplied text is ever echoed.
 */
final class Notices {

	/**
	 * Renders the notice for the current request, if any.
	 *
	 * @return void
	 */
	public static function render(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
		$code = isset( $_GET['reliovora_notice'] ) ? sanitize_key( wp_unslash( $_GET['reliovora_notice'] ) ) : '';

		$messages = array(
			'scan_done'    => array( 'success', __( 'Scan complete. The report is shown below.', 'reliovora-site-diagnostic' ) ),
			'in_progress'  => array( 'warning', __( 'Another scan is currently running. Wait for it to finish and try again.', 'reliovora-site-diagnostic' ) ),
			'scan_failed'  => array( 'error', __( 'The scan could not be completed. Check the PHP error log for details.', 'reliovora-site-diagnostic' ) ),
			'deleted'      => array( 'success', __( 'Report deleted.', 'reliovora-site-diagnostic' ) ),
			'bulk_deleted' => array( 'success', __( 'Selected reports deleted.', 'reliovora-site-diagnostic' ) ),
			'not_found'    => array( 'error', __( 'Report not found.', 'reliovora-site-diagnostic' ) ),
			'settings_saved' => array( 'success', __( 'Settings saved.', 'reliovora-site-diagnostic' ) ),
			'field_data_cleared' => array( 'success', __( 'Settings saved and the collected field data was deleted.', 'reliovora-site-diagnostic' ) ),
		);

		if ( ! isset( $messages[ $code ] ) ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $messages[ $code ][0] ),
			esc_html( $messages[ $code ][1] )
		);
	}
}
