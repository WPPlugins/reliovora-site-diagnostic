<?php
/**
 * Table storage engine check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Database;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Result;
use ReliovoraSiteDiagnostic\Diagnostics\Support\DatabaseInfo;

defined( 'ABSPATH' ) || exit;

/**
 * Checks the storage engine of the site's tables. Size is covered by the
 * "Database size" and "Large tables" checks.
 */
final class TableHealthCheck extends AbstractCheck {

	public function get_id(): string {
		return 'database.tables';
	}

	public function get_category(): string {
		return CategoryRegistry::DATABASE;
	}

	public function get_label(): string {
		return __( 'Table storage engines', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks that the site’s tables use InnoDB rather than MyISAM.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$tables = DatabaseInfo::tables();
		if ( ! $tables ) {
			return $this->skipped( __( 'Table information is not available (the database user may lack access to information_schema).', 'reliovora-site-diagnostic' ) );
		}

		$engines = array();
		$myisam  = array();
		foreach ( $tables as $table ) {
			$engine             = '' !== $table['engine'] ? $table['engine'] : __( 'unknown', 'reliovora-site-diagnostic' );
			$engines[ $engine ] = ( $engines[ $engine ] ?? 0 ) + 1;
			if ( 'myisam' === strtolower( $table['engine'] ) ) {
				$myisam[] = $table['name'];
			}
		}

		$data = array(
			'tables'        => count( $tables ),
			'engines'       => array_map(
				static fn( $engine, $count ) => $engine . ': ' . $count,
				array_keys( $engines ),
				$engines
			),
			'myisam_tables' => $myisam,
		);

		if ( ! $myisam ) {
			return $this->good(
				__( 'Tables use a modern storage engine', 'reliovora-site-diagnostic' ),
				__( 'No MyISAM tables were found.', 'reliovora-site-diagnostic' ),
				$data
			);
		}

		return $this->warning(
			sprintf(
				/* translators: %s: Number of tables. */
				_n( '%s table uses the MyISAM engine', '%s tables use the MyISAM engine', count( $myisam ), 'reliovora-site-diagnostic' ),
				number_format_i18n( count( $myisam ) )
			),
			__( 'MyISAM locks the whole table on every write, so concurrent visitors wait on each other, and it has no crash recovery. InnoDB is the recommended engine for WordPress.', 'reliovora-site-diagnostic' ),
			__( 'After a full backup, convert the tables to InnoDB, or ask your host to do it.', 'reliovora-site-diagnostic' ),
			$data
		)->with_impact(
			Impact::MEDIUM,
			__( 'Busy sites and sites with frequent writes (comments, orders, logs) suffer most from table locking. Converting also improves resilience after a crash.', 'reliovora-site-diagnostic' )
		)->with_cleanup(
			( new ManualCleanup(
				__( 'Convert each table to InnoDB. No data is deleted, but the table is rebuilt and locked while it converts, which can take a long time for large tables.', 'reliovora-site-diagnostic' ),
				array(
					__( 'Make a full database backup.', 'reliovora-site-diagnostic' ),
					__( 'Convert one table at a time during a quiet period.', 'reliovora-site-diagnostic' ),
				),
				false
			) )->with_command(
				__( 'Convert a table to InnoDB', 'reliovora-site-diagnostic' ),
				'ALTER TABLE `' . $myisam[0] . '` ENGINE=InnoDB;'
			)
		);
	}
}
