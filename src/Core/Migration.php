<?php
/**
 * Migration from the plugin's former identifiers.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Core;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Renaming the plugin's own tables.

/**
 * Carries an existing install over from the names this plugin used before it was
 * renamed, to the current `reliovora_*` names.
 *
 * The plugin shipped under two earlier naming schemes during review:
 * `sitedoctor_*` and then `probesd_*`. Each rename was required by the
 * WordPress.org naming rules, and no stored report should be lost to one.
 *
 * Everything the plugin owns is named by a single prefix, so a migration is a
 * prefix swap: tables are **renamed** rather than copied (fast and safe on large
 * tables), option values are kept, each role's capabilities are swapped, and the
 * old transients are dropped. It runs once, before the schema is installed, and
 * is a no-op on a fresh install and on every load afterwards.
 */
final class Migration {

	/**
	 * Option that records that the migration has already run.
	 */
	public const DONE_OPTION = 'reliovora_migrated_legacy_names';

	/**
	 * The prefix everything the plugin owns uses today.
	 */
	private const PREFIX = 'reliovora_';

	/**
	 * Prefixes this plugin used before, oldest first.
	 *
	 * @var string[]
	 */
	private const LEGACY_PREFIXES = array( 'sitedoctor_', 'probesd_' );

	/**
	 * Table suffixes the plugin owns.
	 *
	 * @var string[]
	 */
	private const TABLES = array( 'scans', 'results', 'vitals' );

	/**
	 * Option suffixes the plugin owns.
	 *
	 * @var string[]
	 */
	private const OPTIONS = array( 'settings', 'version', 'db_version' );

	/**
	 * Capability suffixes the plugin owns.
	 *
	 * @var string[]
	 */
	private const CAPABILITIES = array( 'view_reports', 'run_scans', 'run_cleanup' );

	/**
	 * Runs the migration if this site still carries any older name.
	 *
	 * Must run before Schema::install(), so dbDelta does not create empty
	 * tables that the legacy ones would then have to be merged into.
	 *
	 * @return bool Whether anything was migrated.
	 */
	public static function maybe_run(): bool {
		if ( get_option( self::DONE_OPTION ) ) {
			return false;
		}

		if ( ! self::has_legacy_data() ) {
			// A fresh install: record it so this never looks again.
			update_option( self::DONE_OPTION, RELIOVORA_VERSION, false );
			return false;
		}

		$tables  = 0;
		$options = 0;
		$caps    = 0;

		foreach ( self::LEGACY_PREFIXES as $legacy ) {
			$tables  += self::migrate_tables( $legacy );
			$options += self::migrate_options( $legacy );
			$caps    += self::migrate_capabilities( $legacy );
		}

		self::delete_legacy_transients();
		self::delete_legacy_flags();

		update_option( self::DONE_OPTION, RELIOVORA_VERSION, false );

		/**
		 * Fires after an install has been migrated from an older naming scheme.
		 *
		 * @since 0.9.0
		 *
		 * @param int $tables       Tables renamed.
		 * @param int $options      Options renamed.
		 * @param int $capabilities Capabilities renamed.
		 */
		do_action( 'reliovora_migrated', $tables, $options, $caps );

		return true;
	}

	/**
	 * Whether anything from an older naming scheme is still present.
	 *
	 * @return bool
	 */
	public static function has_legacy_data(): bool {
		$role = get_role( 'administrator' );

		foreach ( self::LEGACY_PREFIXES as $legacy ) {
			foreach ( self::OPTIONS as $suffix ) {
				if ( null !== get_option( $legacy . $suffix, null ) ) {
					return true;
				}
			}
			foreach ( self::TABLES as $suffix ) {
				if ( self::table_exists( self::table( $legacy, $suffix ) ) ) {
					return true;
				}
			}
			if ( $role && $role->has_cap( $legacy . 'view_reports' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Renames the scans, results and field-data tables.
	 *
	 * @param string $legacy Legacy prefix.
	 * @return int Tables renamed.
	 */
	private static function migrate_tables( string $legacy ): int {
		global $wpdb;
		$renamed = 0;

		foreach ( self::TABLES as $suffix ) {
			$from = self::table( $legacy, $suffix );
			$to   = self::table( self::PREFIX, $suffix );

			if ( ! self::table_exists( $from ) || $from === $to ) {
				continue;
			}

			if ( self::table_exists( $to ) ) {
				// A new, empty table was created before this ran: drop it so the
				// one holding the data can take its place. If it already has rows,
				// leave both alone rather than guess which is wanted.
				$rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$to}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				if ( $rows > 0 ) {
					continue;
				}
				$wpdb->query( "DROP TABLE IF EXISTS `{$to}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
			}

			// Table names are built from $wpdb->prefix and this class's constants.
			if ( false !== $wpdb->query( "RENAME TABLE `{$from}` TO `{$to}`" ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.SchemaChange
				$renamed++;
			}
		}

		return $renamed;
	}

	/**
	 * Moves the stored options to their new names, keeping their values.
	 *
	 * @param string $legacy Legacy prefix.
	 * @return int Options moved.
	 */
	private static function migrate_options( string $legacy ): int {
		$moved = 0;

		foreach ( self::OPTIONS as $suffix ) {
			$value = get_option( $legacy . $suffix, null );
			if ( null === $value ) {
				continue;
			}

			// The settings option is deliberately not autoloaded.
			if ( null === get_option( self::PREFIX . $suffix, null ) ) {
				add_option( self::PREFIX . $suffix, $value, '', false );
			}
			delete_option( $legacy . $suffix );
			$moved++;
		}

		return $moved;
	}

	/**
	 * Grants the new capabilities to every role that had the old ones, and
	 * removes the old ones.
	 *
	 * @param string $legacy Legacy prefix.
	 * @return int Capabilities moved.
	 */
	private static function migrate_capabilities( string $legacy ): int {
		$roles = wp_roles();
		$moved = 0;

		foreach ( array_keys( $roles->roles ) as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}

			foreach ( self::CAPABILITIES as $suffix ) {
				if ( ! $role->has_cap( $legacy . $suffix ) ) {
					continue;
				}
				if ( ! $role->has_cap( self::PREFIX . $suffix ) ) {
					$role->add_cap( self::PREFIX . $suffix );
				}
				$role->remove_cap( $legacy . $suffix );
				$moved++;
			}
		}

		return $moved;
	}

	/**
	 * Deletes the transients the plugin stored under its older prefixes.
	 *
	 * @return void
	 */
	private static function delete_legacy_transients(): void {
		global $wpdb;

		foreach ( self::LEGACY_PREFIXES as $legacy ) {
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->esc_like( '_transient_' . $legacy ) . '%',
					$wpdb->esc_like( '_transient_timeout_' . $legacy ) . '%'
				)
			);
		}
	}

	/**
	 * Deletes the "already migrated" flags written under older prefixes.
	 *
	 * @return void
	 */
	private static function delete_legacy_flags(): void {
		global $wpdb;

		foreach ( self::LEGACY_PREFIXES as $legacy ) {
			foreach ( (array) $wpdb->get_col(
				$wpdb->prepare(
					"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$wpdb->esc_like( $legacy . 'migrated' ) . '%'
				)
			) as $option ) {
				delete_option( $option );
			}
		}
	}

	/**
	 * A table name for a prefix and suffix.
	 *
	 * @param string $prefix Plugin prefix, e.g. reliovora_.
	 * @param string $suffix scans|results|vitals.
	 * @return string
	 */
	private static function table( string $prefix, string $suffix ): string {
		global $wpdb;
		return $wpdb->prefix . $prefix . $suffix;
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $table Table name.
	 * @return bool
	 */
	private static function table_exists( string $table ): bool {
		global $wpdb;
		return $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
	}

	/**
	 * Every legacy name, for the uninstaller to clean up after a site that was
	 * never migrated (for example a copy restored from an old backup).
	 *
	 * @return array{tables:string[],options:string[],capabilities:string[],prefixes:string[]}
	 */
	public static function legacy_names(): array {
		$tables  = array();
		$options = array();
		$caps    = array();

		foreach ( self::LEGACY_PREFIXES as $legacy ) {
			foreach ( self::TABLES as $suffix ) {
				$tables[] = self::table( $legacy, $suffix );
			}
			foreach ( self::OPTIONS as $suffix ) {
				$options[] = $legacy . $suffix;
			}
			foreach ( self::CAPABILITIES as $suffix ) {
				$caps[] = $legacy . $suffix;
			}
		}

		return array(
			'tables'       => $tables,
			'options'      => $options,
			'capabilities' => $caps,
			'prefixes'     => self::LEGACY_PREFIXES,
		);
	}
}
