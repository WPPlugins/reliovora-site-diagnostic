<?php
/**
 * HTTPS configuration check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Configuration;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Measurement;
use ReliovoraSiteDiagnostic\Diagnostics\Result;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;
use ReliovoraSiteDiagnostic\Diagnostics\Support\Loopback;

defined( 'ABSPATH' ) || exit;

/**
 * Reviews the HTTPS setup: the site and home URLs, admin-over-HTTPS, whether
 * plain HTTP redirects to HTTPS, and whether HSTS is sent.
 *
 * It does not validate the certificate chain or test TLS versions and ciphers;
 * use a dedicated SSL testing service for that.
 */
final class HttpsCheck extends AbstractCheck {

	public function get_id(): string {
		return 'configuration.https';
	}

	public function get_category(): string {
		return CategoryRegistry::CONFIGURATION;
	}

	public function get_label(): string {
		return __( 'HTTPS configuration', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks the site URLs, admin-over-HTTPS, the HTTP to HTTPS redirect and the HSTS header.', 'reliovora-site-diagnostic' );
	}

	public function get_measurement(): string {
		return Measurement::LOOPBACK;
	}

	public function run(): Result {
		$home    = (string) get_option( 'home' );
		$site    = (string) get_option( 'siteurl' );
		$on_home = 0 === stripos( $home, 'https://' );
		$on_site = 0 === stripos( $site, 'https://' );
		$force   = defined( 'FORCE_SSL_ADMIN' ) && FORCE_SSL_ADMIN;

		$data = array(
			'home_url'            => $home,
			'site_url'            => $site,
			'https_urls'          => $on_home && $on_site,
			'force_ssl_admin'     => $force,
			'supported_by_server' => function_exists( 'wp_is_https_supported' ) ? (bool) wp_is_https_supported() : null,
			'environment_type'    => wp_get_environment_type(),
		);

		$scope = __( 'The certificate chain, TLS versions and ciphers are not tested here; use an SSL testing service for that.', 'reliovora-site-diagnostic' );
		$steps = ( new ManualCleanup(
			__( 'Move the site to HTTPS. Reliovora never changes URLs or settings.', 'reliovora-site-diagnostic' ),
			array(
				__( 'Install a certificate (most hosts offer a free one) and confirm the site loads over https:// without warnings.', 'reliovora-site-diagnostic' ),
				__( 'Back up the site, then update the WordPress Address and Site Address under Settings → General.', 'reliovora-site-diagnostic' ),
				__( 'Replace http:// links and image URLs stored in content so no page loads mixed content.', 'reliovora-site-diagnostic' ),
				__( 'Redirect all HTTP traffic to HTTPS at the server level, and force the admin over HTTPS.', 'reliovora-site-diagnostic' ),
			),
			false
		) )->as_hardening()
			->with_command( __( 'Force the admin and logins over HTTPS (wp-config.php)', 'reliovora-site-diagnostic' ), "define( 'FORCE_SSL_ADMIN', true );", ManualCleanup::TYPE_PHP );

		if ( ! $on_home || ! $on_site ) {
			$severity = $this->is_non_production() ? Severity::INFO : Severity::CRITICAL;
			return $this->result(
				$severity,
				Severity::INFO === $severity ? __( 'The site does not use HTTPS (non-production environment)', 'reliovora-site-diagnostic' ) : __( 'The site does not use HTTPS', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: 1: Home URL, 2: Site URL. */
					__( 'The site address is %1$s and the WordPress address is %2$s. Without HTTPS, logins, passwords and form data travel unencrypted, browsers mark the site as not secure, and search engines prefer secure sites.', 'reliovora-site-diagnostic' ),
					$home,
					$site
				) . ' ' . $scope . ' ' . $this->indicator_note(),
				Severity::INFO === $severity
					? __( 'Use HTTPS on the live site. A plain-HTTP local environment is normal.', 'reliovora-site-diagnostic' )
					: __( 'Install a certificate with your host and move the site to HTTPS, then redirect HTTP to HTTPS.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact(
				Severity::CRITICAL === $severity ? Impact::HIGH : Impact::LOW,
				__( 'Traffic can be read or modified in transit, and administrator passwords and session cookies are exposed on untrusted networks.', 'reliovora-site-diagnostic' )
			)->with_cleanup( $steps );
		}

		// The site claims HTTPS: check that plain HTTP does not stay on HTTP, and look for HSTS.
		$http_url = 'http://' . preg_replace( '#^https://#i', '', untrailingslashit( $home ) ) . '/';
		$probe    = Loopback::get( $http_url, 8 );
		$secure   = Loopback::get( trailingslashit( $home ), 8 );

		$hsts     = '';
		$redirect = null;
		if ( $secure['ok'] ) {
			$hsts = (string) ( $secure['headers']['strict-transport-security'] ?? '' );
		}
		if ( $probe['ok'] || $probe['status'] >= 300 ) {
			// wp_remote_get follows redirects, so the final URL tells us where HTTP ended up.
			$redirect = 0 === stripos( (string) ( $probe['headers']['location'] ?? $probe['url'] ), 'https://' ) || $probe['status'] >= 300;
		}

		$data['http_redirects_to_https'] = $redirect;
		$data['hsts_header']             = '' !== $hsts ? $hsts : null;

		$issues = array();
		if ( ! $force ) {
			$issues[] = __( 'FORCE_SSL_ADMIN is not set, so the admin and login pages are not forced onto HTTPS.', 'reliovora-site-diagnostic' );
		}
		if ( '' === $hsts ) {
			$issues[] = __( 'No Strict-Transport-Security (HSTS) header was sent, so a first visit can still start over HTTP.', 'reliovora-site-diagnostic' );
		}

		if ( ! $issues ) {
			return $this->good(
				__( 'HTTPS is configured', 'reliovora-site-diagnostic' ),
				__( 'The site uses HTTPS, the admin is forced over HTTPS and an HSTS header is sent.', 'reliovora-site-diagnostic' ) . ' ' . $scope,
				$data
			);
		}

		return $this->result(
			Severity::INFO,
			__( 'HTTPS is in use, with room to tighten it', 'reliovora-site-diagnostic' ),
			__( 'The site addresses use HTTPS.', 'reliovora-site-diagnostic' ) . ' ' . implode( ' ', $issues ) . ' ' . $scope . ' ' . $this->indicator_note(),
			__( 'Add FORCE_SSL_ADMIN to wp-config.php, and ask your host (or add to the server config) to send an HSTS header once you are sure HTTPS works everywhere.', 'reliovora-site-diagnostic' ),
			$data
		)->with_impact( Impact::LOW, __( 'HTTPS already protects traffic. These settings close smaller gaps, mainly the very first request of a visit and admin logins over a plain-HTTP link.', 'reliovora-site-diagnostic' ) )
			->with_cleanup( $steps );
	}
}
