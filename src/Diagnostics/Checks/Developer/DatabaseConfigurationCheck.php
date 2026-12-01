<?php
/**
 * Database configuration check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Developer;

use ReliovoraSiteDiagnostic\Developer\SystemInfo;
use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Result;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;

defined( 'ABSPATH' ) || exit;

/**
 * Reviews the database server version, character set and a few server
 * variables that cause hard-to-diagnose failures when set too low.
 *
 * Reads metadata and SHOW VARIABLES only; it never alters a table.
 */
final class DatabaseConfigurationCheck extends AbstractCheck {

	/** Versions below these are no longer supported by WordPress. */
	private const MIN_MYSQL   = '5.7';
	private const MIN_MARIADB = '10.4';

	public function get_id(): string {
		return 'developer.database-configuration';
	}

	public function get_category(): string {
		return CategoryRegistry::DEVELOPER;
	}

	public function get_label(): string {
		return __( 'Database configuration', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks the database server version, table character sets and server variables such as max_allowed_packet.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$thresholds = $this->thresholds( array( 'packet_mb' => 8 ) );

		$db      = SystemInfo::database();
		$version = (string) $db['version'];
		$maria   = 'mariadb' === $db['server'];
		$minimum = $maria ? self::MIN_MARIADB : self::MIN_MYSQL;
		$packet  = isset( $db['variables']['max_allowed_packet'] ) ? (int) $db['variables']['max_allowed_packet'] : 0;

		$data = array(
			'server'             => $maria ? 'MariaDB' : 'MySQL',
			'version'            => $version,
			'supported_minimum'  => $minimum,
			'charset'            => (string) ( $db['fields'][ __( 'Charset', 'reliovora-site-diagnostic' ) ] ?? '' ),
			'tables'             => (int) $db['tables'],
			'tables_not_utf8mb4' => $db['non_utf8'],
			'max_allowed_packet' => $packet,
			'total_bytes'        => (int) $db['bytes'],
		);

		$severity = Severity::GOOD;
		$problems = array();
		$actions  = array();

		if ( '' !== $version && version_compare( $version, $minimum, '<' ) ) {
			$severity   = $this->worst( $severity, Severity::WARNING );
			$problems[] = sprintf(
				/* translators: 1: Server name and version, 2: Minimum supported version. */
				__( '%1$s is older than the %2$s WordPress requires, so it no longer receives WordPress compatibility testing and may be missing security fixes from the vendor.', 'reliovora-site-diagnostic' ),
				( $maria ? 'MariaDB ' : 'MySQL ' ) . $version,
				$minimum
			);
			$actions[] = __( 'Ask the host to move the database to a supported version — this is usually a panel setting or a migration they run for you.', 'reliovora-site-diagnostic' );
		}

		if ( $db['non_utf8'] ) {
			$severity   = $this->worst( $severity, Severity::WARNING );
			$problems[] = sprintf(
				/* translators: 1: Number of tables, 2: Comma-separated table names. */
				_n(
					'%1$s table is not using utf8mb4 (%2$s), so emoji and some non-Latin characters are stored incorrectly or truncated.',
					'%1$s tables are not using utf8mb4 (%2$s), so emoji and some non-Latin characters are stored incorrectly or truncated.',
					count( $db['non_utf8'] ),
					'reliovora-site-diagnostic'
				),
				number_format_i18n( count( $db['non_utf8'] ) ),
				implode( ', ', array_slice( $db['non_utf8'], 0, 5 ) )
			);
			$actions[] = __( 'Convert those tables to utf8mb4 after taking a backup; mixing collations also causes join errors between tables.', 'reliovora-site-diagnostic' );
		}

		if ( $packet > 0 && $packet < $thresholds['packet_mb'] * MB_IN_BYTES ) {
			$severity   = $this->worst( $severity, Severity::INFO );
			$problems[] = sprintf(
				/* translators: %s: Size, e.g. "1 MB". */
				__( 'max_allowed_packet is only %s. Large option values, imports and backups fail against a small packet size, usually with "MySQL server has gone away".', 'reliovora-site-diagnostic' ),
				size_format( $packet, 1 )
			);
			$actions[] = __( 'Raise max_allowed_packet to 64M on the database server if you import or export data.', 'reliovora-site-diagnostic' );
		}

		if ( ! $problems ) {
			return $this->good(
				sprintf(
					/* translators: 1: Server name and version, 2: Number of tables, 3: Total size. */
					__( '%1$s, %2$s tables, %3$s', 'reliovora-site-diagnostic' ),
					( $maria ? 'MariaDB ' : 'MySQL ' ) . $version,
					number_format_i18n( (int) $db['tables'] ),
					size_format( (int) $db['bytes'], 1 )
				),
				__( 'The database server is a supported version, every table of this site uses utf8mb4, and the server variables Reliovora checks are within normal ranges.', 'reliovora-site-diagnostic' ),
				$data
			);
		}

		return $this->result(
			$severity,
			Severity::WARNING === $severity
				? __( 'The database configuration needs attention', 'reliovora-site-diagnostic' )
				: __( 'Notes on the database configuration', 'reliovora-site-diagnostic' ),
			implode( ' ', $problems ),
			implode( ' ', $actions ),
			$data
		)->with_impact(
			Severity::WARNING === $severity ? Impact::MEDIUM : Impact::LOW,
			__( 'Character corruption and failed imports are the usual symptoms; both are hard to trace back to the database configuration.', 'reliovora-site-diagnostic' )
		)->with_cleanup( $this->steps( $db['non_utf8'] ) );
	}

	/**
	 * Manual instructions.
	 *
	 * @param string[] $tables Tables that are not utf8mb4.
	 * @return ManualCleanup
	 */
	private function steps( array $tables ): ManualCleanup {
		$table = $tables ? $tables[0] : 'REPLACE_WITH_TABLE_NAME';

		return ( new ManualCleanup(
			__( 'These changes alter the database or the server configuration. Reliovora never runs them.', 'reliovora-site-diagnostic' ),
			array(
				__( 'Take and test a full database backup first — a character-set conversion rewrites every row.', 'reliovora-site-diagnostic' ),
				__( 'Convert one table, check the data, then do the rest.', 'reliovora-site-diagnostic' ),
				__( 'Set DB_CHARSET to utf8mb4 in wp-config.php so new tables are created correctly.', 'reliovora-site-diagnostic' ),
			),
			true
		) )->with_command(
			__( 'Convert one table to utf8mb4', 'reliovora-site-diagnostic' ),
			"ALTER TABLE `{$table}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;",
			ManualCleanup::TYPE_SQL
		)->with_command( __( 'wp-config.php', 'reliovora-site-diagnostic' ), "define( 'DB_CHARSET', 'utf8mb4' );\ndefine( 'DB_COLLATE', '' );", ManualCleanup::TYPE_PHP )
			->with_command( __( 'Check the server variables', 'reliovora-site-diagnostic' ), "SHOW VARIABLES WHERE Variable_name IN ('version','max_allowed_packet','innodb_buffer_pool_size');", ManualCleanup::TYPE_SQL );
	}
}
