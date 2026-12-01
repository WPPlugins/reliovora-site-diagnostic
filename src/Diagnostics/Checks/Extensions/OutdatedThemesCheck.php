<?php
/**
 * Outdated themes check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Extensions;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Result;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;
use ReliovoraSiteDiagnostic\Diagnostics\Support\UpdateInfo;

defined( 'ABSPATH' ) || exit;

/**
 * Lists themes with an available update, highlighting the active theme and
 * its parent. Never updates anything.
 */
final class OutdatedThemesCheck extends AbstractCheck {

	public function get_id(): string {
		return 'extensions.outdated-themes';
	}

	public function get_category(): string {
		return CategoryRegistry::EXTENSIONS;
	}

	public function get_label(): string {
		return __( 'Outdated themes', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Lists themes with an available update, with extra attention to the active theme and its parent theme.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$info = UpdateInfo::themes();

		if ( ! $info['available'] ) {
			return $this->skipped( __( 'WordPress has not checked for theme updates yet. Visit Dashboard → Updates and run the scan again.', 'reliovora-site-diagnostic' ) );
		}

		$wp_version = (string) get_bloginfo( 'version' );
		$recs       = array();
		$in_use     = array();
		$unused     = array();
		$blocked    = 0;
		$commands   = array();

		foreach ( $info['themes'] as $theme ) {
			if ( ! $theme['update'] || '' === $theme['update']['version'] ) {
				continue;
			}
			$update = $theme['update'];
			$used   = $theme['active'] || $theme['parent_of_active'];
			$change = UpdateInfo::change( $theme['version'], $update['version'] );
			$notes  = array();
			$block  = false;

			if ( $theme['active'] ) {
				$notes[] = __( 'Active theme', 'reliovora-site-diagnostic' );
			} elseif ( $theme['parent_of_active'] ) {
				$notes[] = __( 'Parent of the active child theme', 'reliovora-site-diagnostic' );
			} else {
				$notes[] = __( 'Inactive: consider deleting instead', 'reliovora-site-diagnostic' );
			}
			if ( '' !== $update['requires_php'] && version_compare( PHP_VERSION, $update['requires_php'], '<' ) ) {
				$block   = true;
				/* translators: %s: PHP version. */
				$notes[] = sprintf( __( 'Blocked: needs PHP %s', 'reliovora-site-diagnostic' ), $update['requires_php'] );
			}
			if ( '' !== $update['requires_wp'] && version_compare( $wp_version, $update['requires_wp'], '<' ) ) {
				$block   = true;
				/* translators: %s: WordPress version. */
				$notes[] = sprintf( __( 'Blocked: needs WordPress %s', 'reliovora-site-diagnostic' ), $update['requires_wp'] );
			}
			if ( 'major' === $change ) {
				$notes[] = __( 'Major version: test on staging first', 'reliovora-site-diagnostic' );
			}

			$blocked += $block ? 1 : 0;
			$recs[]   = array(
				'priority'  => $block ? 'blocked' : ( $used ? ( 'major' === $change ? 'medium' : 'high' ) : 'low' ),
				'component' => 'theme',
				'name'      => $theme['name'],
				'installed' => $theme['version'],
				'available' => $update['version'],
				'change'    => $change,
				'note'      => implode( '; ', $notes ),
			);
			if ( $used ) {
				$in_use[] = $theme['name'];
			} else {
				$unused[] = $theme['name'];
			}
			if ( ! $block ) {
				$commands[] = $theme['slug'];
			}
		}

		$recs = UpdateInfo::sort_recommendations( $recs );
		$data = array(
			'outdated_in_use'        => count( $in_use ),
			'outdated_inactive'      => count( $unused ),
			'blocked_updates'        => $blocked,
			'update_recommendations' => $recs,
			'last_checked'           => $info['last_checked'] ? gmdate( 'c', $info['last_checked'] ) : null,
		);

		if ( ! $recs ) {
			return $this->good( __( 'All themes are up to date', 'reliovora-site-diagnostic' ), __( 'WordPress reports no theme updates.', 'reliovora-site-diagnostic' ), $data );
		}

		$message = sprintf(
			/* translators: 1: Count of themes in use, 2: Count of inactive themes. */
			__( '%1$s theme(s) in use and %2$s inactive theme(s) have updates available.', 'reliovora-site-diagnostic' ),
			number_format_i18n( count( $in_use ) ),
			number_format_i18n( count( $unused ) )
		);
		if ( $in_use ) {
			$message .= ' ' . __( 'If the theme’s files were edited directly, updating will overwrite those edits; customizations belong in a child theme.', 'reliovora-site-diagnostic' );
		}

		$cleanup = ( new ManualCleanup(
			__( 'Install the theme updates yourself. Reliovora never updates themes automatically.', 'reliovora-site-diagnostic' ),
			array(
				__( 'Make a full backup (files and database).', 'reliovora-site-diagnostic' ),
				__( 'Check whether the active theme’s files were edited directly; if so, move the changes to a child theme first.', 'reliovora-site-diagnostic' ),
				__( 'Update from Dashboard → Updates or Appearance → Themes, then check the front end.', 'reliovora-site-diagnostic' ),
			),
			false
		) )->as_update();
		if ( $commands ) {
			$cleanup = $cleanup->with_command( __( 'Update the listed themes with WP-CLI', 'reliovora-site-diagnostic' ), 'wp theme update ' . implode( ' ', $commands ), ManualCleanup::TYPE_WP_CLI );
		}

		return $this->result(
			$in_use ? Severity::WARNING : Severity::INFO,
			$in_use ? __( 'The active theme has an update available', 'reliovora-site-diagnostic' ) : __( 'Inactive themes have updates available', 'reliovora-site-diagnostic' ),
			$message,
			$in_use
				? __( 'Back up the site and update the active theme (and its parent). Test major versions on staging.', 'reliovora-site-diagnostic' )
				: __( 'Delete inactive themes you do not need; update the one you keep as a fallback.', 'reliovora-site-diagnostic' ),
			$data
		)->with_impact(
			$in_use ? Impact::MEDIUM : Impact::LOW,
			$in_use
				? __( 'The active theme runs on every page; updates fix bugs, security issues and compatibility with new WordPress versions.', 'reliovora-site-diagnostic' )
				: __( 'Inactive themes do not run, but their files stay on the server and can still contain vulnerable code.', 'reliovora-site-diagnostic' )
		)->with_cleanup( $cleanup );
	}
}
