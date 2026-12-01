<?php
/**
 * REST API availability check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Developer;

use ReliovoraSiteDiagnostic\Developer\SystemInfo;
use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Measurement;
use ReliovoraSiteDiagnostic\Diagnostics\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Tests whether the REST API answers at all.
 *
 * This is the opposite question to configuration.rest-api, which reports how
 * much the REST API exposes: here the concern is a broken REST API, because
 * the block editor, site health and most modern plugins stop working.
 */
final class RestApiStatusCheck extends AbstractCheck {

	public function get_id(): string {
		return 'developer.rest-api';
	}

	public function get_category(): string {
		return CategoryRegistry::DEVELOPER;
	}

	public function get_label(): string {
		return __( 'REST API status', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Requests the REST root and a core route to confirm the REST API responds with JSON.', 'reliovora-site-diagnostic' );
	}

	public function get_measurement(): string {
		return Measurement::LOOPBACK;
	}

	public function run(): Result {
		$rest = SystemInfo::rest();

		$data = array(
			'rest_url'     => rest_url(),
			'status'       => $rest['status'],
			'returns_json' => $rest['ok'],
			'namespaces'   => $rest['namespaces'],
			'types_status' => $rest['types_status'],
			'time_ms'      => $rest['time_ms'],
			'permalinks'   => (string) get_option( 'permalink_structure' ) !== '' ? 'pretty' : 'plain',
		);

		if ( 0 === $rest['status'] ) {
			return $this->critical(
				__( 'The REST API could not be reached', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: %s: Error message. */
					__( 'The server could not request its own REST root: %s. Either loopback requests are blocked or the site is not reachable under its configured URL. The block editor and anything using REST will fail for everyone.', 'reliovora-site-diagnostic' ),
					$rest['error'] ?: __( 'no response', 'reliovora-site-diagnostic' )
				),
				__( 'Check that the server can resolve and reach its own domain (hosts file, firewall, DNS), and that the Site Address in Settings → General matches how the site is actually served.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::HIGH, __( 'The editor cannot save, and REST-based plugins and mobile apps stop working.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $this->steps() );
		}

		if ( in_array( (int) $rest['status'], array( 401, 403 ), true ) ) {
			return $this->warning(
				sprintf(
					/* translators: %s: HTTP status code. */
					__( 'The REST API rejects anonymous requests (HTTP %s)', 'reliovora-site-diagnostic' ),
					number_format_i18n( (int) $rest['status'] )
				),
				__( 'Something is requiring authentication for the REST root — usually a security plugin, an "disable REST API" setting or server-level rules. That also blocks legitimate anonymous use: block-editor previews, oEmbed, some themes and any headless front end.', 'reliovora-site-diagnostic' ),
				__( 'If this is deliberate, confirm the editor still works while logged in. If not, find the plugin or rule filtering rest_authentication_errors and narrow it to the routes you actually want closed.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::MEDIUM, __( 'Anonymous REST consumers break; logged-in editing may still work.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $this->steps() );
		}

		if ( ! $rest['ok'] ) {
			return $this->critical(
				sprintf(
					/* translators: %s: HTTP status code. */
					__( 'The REST API does not return JSON (HTTP %s)', 'reliovora-site-diagnostic' ),
					number_format_i18n( (int) $rest['status'] )
				),
				__( 'The REST root answered, but not with a JSON document. That is what happens when a plugin or theme prints output before the response, when a fatal error occurs during rest_api_init, or when the server returns an error page for the route.', 'reliovora-site-diagnostic' ),
				__( 'Open the REST URL in a browser to see the raw output — stray whitespace, a PHP notice or an HTML error page will be visible. Deactivate plugins one by one, or check the error log for a fatal in a rest_api_init callback.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::HIGH, __( 'Everything built on REST fails, usually with "Updating failed" in the editor.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $this->steps() );
		}

		if ( $rest['types_status'] >= 400 ) {
			return $this->warning(
				__( 'The REST root works but a core route does not', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: %s: HTTP status code. */
					__( 'The REST root returned JSON, but /wp/v2/types answered HTTP %s. Individual routes are being blocked rather than the API as a whole — typically by a security plugin rule or a server WAF.', 'reliovora-site-diagnostic' ),
					number_format_i18n( (int) $rest['types_status'] )
				),
				__( 'Review REST-related rules in your security plugin or WAF and allow the wp/v2 namespace the editor needs.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::MEDIUM, __( 'Parts of the editor and some plugins fail while the API looks healthy.', 'reliovora-site-diagnostic' ) );
		}

		return $this->good(
			__( 'The REST API responds normally', 'reliovora-site-diagnostic' ),
			sprintf(
				/* translators: 1: Number of namespaces, 2: Server response time. */
				__( 'The REST root returned JSON with %1$s namespaces and a core route answered as expected. Server response time was %2$s ms — measured on the server, not in a browser.', 'reliovora-site-diagnostic' ),
				number_format_i18n( count( $rest['namespaces'] ) ),
				number_format_i18n( (int) $rest['time_ms'] )
			),
			$data
		);
	}

	/**
	 * Manual instructions.
	 *
	 * @return ManualCleanup
	 */
	private function steps(): ManualCleanup {
		return ( new ManualCleanup(
			__( 'Diagnose from the command line and the error log. Reliovora changes no setting and disables no plugin.', 'reliovora-site-diagnostic' ),
			array(
				__( 'Request the REST root yourself and look at the raw body, not just the status code.', 'reliovora-site-diagnostic' ),
				__( 'Check the PHP error log for a fatal error raised during rest_api_init.', 'reliovora-site-diagnostic' ),
				__( 'If a security plugin is involved, allow the wp/v2 namespace rather than the whole API.', 'reliovora-site-diagnostic' ),
			),
			false
		) )->as_hardening()
			->with_command( __( 'Request the REST root', 'reliovora-site-diagnostic' ), 'curl -sS -i ' . rest_url(), ManualCleanup::TYPE_WP_CLI )
			->with_command( __( 'List routes WordPress knows about', 'reliovora-site-diagnostic' ), 'wp rest route list 2>/dev/null || wp eval "print_r( array_keys( rest_get_server()->get_routes() ) );"', ManualCleanup::TYPE_WP_CLI );
	}
}
