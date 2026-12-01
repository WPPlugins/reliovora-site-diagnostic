<?php
/**
 * WordPress version check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Configuration;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Result;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;
use ReliovoraSiteDiagnostic\Diagnostics\Support\UpdateInfo;

defined( 'ABSPATH' ) || exit;

/**
 * Compares the installed WordPress version with the newest version WordPress
 * last found, and reviews the core automatic-update settings. Reads cached
 * data only, never contacts WordPress.org and never installs anything.
 */
final class WordPressVersionCheck extends AbstractCheck {

	public function get_id(): string {
		return 'configuration.wordpress-version';
	}

	public function get_category(): string {
		return CategoryRegistry::CONFIGURATION;
	}

	public function get_label(): string {
		return __( 'WordPress core version', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks whether WordPress core is up to date and whether automatic security releases are enabled.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$core = UpdateInfo::core();
		$auto = UpdateInfo::core_auto_updates();

		if ( false !== strpos( $core['installed'], '-' ) ) {
			return $this->info(
				__( 'A development version of WordPress is installed', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: %s: Version. */
					__( 'WordPress %s is a pre-release (beta, RC or nightly) build.', 'reliovora-site-diagnostic' ),
					$core['installed']
				),
				__( 'Run pre-release versions on test or staging sites only.', 'reliovora-site-diagnostic' ),
				array( 'installed' => $core['installed'] )
			);
		}

		if ( ! $core['available'] ) {
			return $this->skipped( __( 'WordPress has not checked for core updates yet. Visit Dashboard → Updates and run the scan again.', 'reliovora-site-diagnostic' ) );
		}

		$recs = array();
		if ( $core['branch_update'] ) {
			$recs[] = array(
				'priority'  => 'high',
				'component' => 'core',
				'name'      => 'WordPress',
				'installed' => $core['installed'],
				'available' => $core['branch_update'],
				'change'    => 'patch',
				'note'      => __( 'Maintenance/security release in your current branch', 'reliovora-site-diagnostic' ),
			);
		}
		if ( $core['major_update'] ) {
			$recs[] = array(
				'priority'  => 'medium',
				'component' => 'core',
				'name'      => 'WordPress',
				'installed' => $core['installed'],
				'available' => $core['major_update'],
				'change'    => 'major',
				'note'      => __( 'New feature release: check plugin/theme compatibility and test on staging first', 'reliovora-site-diagnostic' ),
			);
		}

		$data = array(
			'installed'                   => $core['installed'],
			'latest'                      => $core['latest'],
			'automatic_security_releases' => $auto['minor'],
			'automatic_major_releases'    => $auto['major'],
			'file_modifications_allowed'  => $auto['file_mods'],
			'update_recommendations'      => $recs,
			'last_checked'                => $core['last_checked'] ? gmdate( 'c', $core['last_checked'] ) : null,
		);

		$as_of     = __( 'Based on WordPress’s most recent update check.', 'reliovora-site-diagnostic' );
		$auto_note = $auto['minor']
			? __( 'Automatic installation of maintenance and security releases is enabled.', 'reliovora-site-diagnostic' )
			: __( 'Automatic installation of maintenance and security releases is disabled, so security fixes wait until someone installs them.', 'reliovora-site-diagnostic' );

		$steps = ( new ManualCleanup(
			__( 'Update WordPress core yourself. Reliovora never installs updates.', 'reliovora-site-diagnostic' ),
			array(
				__( 'Make a full backup (files and database).', 'reliovora-site-diagnostic' ),
				__( 'For a new feature release, check that your theme and key plugins support it, ideally on a staging copy.', 'reliovora-site-diagnostic' ),
				__( 'Update from Dashboard → Updates, then check the front end and admin.', 'reliovora-site-diagnostic' ),
			),
			false
		) )->as_update()
			->with_command( __( 'Update to the latest version with WP-CLI', 'reliovora-site-diagnostic' ), 'wp core update', ManualCleanup::TYPE_WP_CLI )
			->with_command( __( 'Install only the maintenance release of your current branch with WP-CLI', 'reliovora-site-diagnostic' ), 'wp core update --minor', ManualCleanup::TYPE_WP_CLI );

		if ( ! $auto['minor'] ) {
			$steps = $steps->with_command( __( 'Re-enable automatic security releases (wp-config.php)', 'reliovora-site-diagnostic' ), "define( 'WP_AUTO_UPDATE_CORE', 'minor' );", ManualCleanup::TYPE_PHP );
		}

		if ( $core['branch_update'] ) {
			return $this->critical(
				__( 'A WordPress maintenance or security release is pending', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: 1: Installed version, 2: Available version. */
					__( 'WordPress %1$s is installed, and %2$s is available in the same branch. Minor releases contain security and bug fixes and rarely change features.', 'reliovora-site-diagnostic' ),
					$core['installed'],
					$core['branch_update']
				) . ' ' . $auto_note . ' ' . $as_of,
				__( 'Back up the site and install the maintenance release now. Keep automatic security releases enabled so future fixes arrive without delay.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::HIGH, __( 'Maintenance releases often close publicly known security issues; until installed, the site stays exposed to them.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $steps );
		}

		if ( $core['major_update'] ) {
			return $this->warning(
				__( 'A newer major version of WordPress is available', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: 1: Installed version, 2: Latest version. */
					__( 'WordPress %1$s is installed; the latest version is %2$s. Only the latest branch is officially supported with fixes, and major releases regularly include performance improvements.', 'reliovora-site-diagnostic' ),
					$core['installed'],
					$core['major_update']
				) . ' ' . $auto_note . ' ' . $as_of,
				__( 'Back up the site, confirm that your theme and key plugins support the new version (see the compatibility indicators), and update, ideally after testing on staging.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::MEDIUM, __( 'Older branches stop receiving fixes, and plugins increasingly require recent WordPress versions.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $steps );
		}

		if ( ! $auto['minor'] ) {
			return $this->warning(
				__( 'WordPress is up to date, but automatic security releases are off', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: %s: Version. */
					__( 'WordPress %s is the latest version.', 'reliovora-site-diagnostic' ),
					$core['installed']
				) . ' ' . $auto_note . ' ' . $as_of,
				__( 'Unless updates are handled by your host or a deployment process, re-enable automatic maintenance and security releases.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::MEDIUM, __( 'Security releases are published without warning; with automatic updates off, the site stays exposed until someone installs them.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $steps );
		}

		return $this->good(
			__( 'WordPress is up to date', 'reliovora-site-diagnostic' ),
			sprintf(
				/* translators: %s: Version. */
				__( 'WordPress %s is the latest available version.', 'reliovora-site-diagnostic' ),
				$core['installed']
			) . ' ' . $auto_note . ' ' . $as_of,
			$data
		);
	}
}
