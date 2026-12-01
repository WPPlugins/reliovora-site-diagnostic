<?php
/**
 * File editing settings check.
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

defined( 'ABSPATH' ) || exit;

/**
 * Reviews whether plugin and theme files can be edited from the admin, and
 * whether file modifications are blocked altogether.
 *
 * Reads constants and settings; it never changes them.
 */
final class FileEditingCheck extends AbstractCheck {

	public function get_id(): string {
		return 'configuration.file-editing';
	}

	public function get_category(): string {
		return CategoryRegistry::CONFIGURATION;
	}

	public function get_label(): string {
		return __( 'File editing settings', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks the built-in plugin/theme file editor and the DISALLOW_FILE_EDIT / DISALLOW_FILE_MODS constants.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$edit_blocked = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
		$mods_blocked = defined( 'DISALLOW_FILE_MODS' ) && DISALLOW_FILE_MODS;
		$editor_shown = ! $edit_blocked && ! $mods_blocked;

		$data = array(
			'file_editor_available' => $editor_shown,
			'disallow_file_edit'    => $edit_blocked,
			'disallow_file_mods'    => $mods_blocked,
			'environment_type'      => wp_get_environment_type(),
		);

		$steps = ( new ManualCleanup(
			__( 'Turn off the built-in file editor by adding one line to wp-config.php. The editor is only a convenience; FTP, SSH or a deployment process can still change files.', 'reliovora-site-diagnostic' ),
			array(
				__( 'Open wp-config.php and add the line below above the "That\'s all, stop editing!" comment.', 'reliovora-site-diagnostic' ),
				__( 'Reload the admin and confirm that Appearance → Theme File Editor and Plugins → Plugin File Editor are gone.', 'reliovora-site-diagnostic' ),
				__( 'Keep a way to edit files outside WordPress (FTP/SSH) before you switch it off.', 'reliovora-site-diagnostic' ),
			),
			false
		) )->as_hardening()
			->with_command( __( 'Disable the plugin and theme file editors', 'reliovora-site-diagnostic' ), "define( 'DISALLOW_FILE_EDIT', true );", ManualCleanup::TYPE_PHP );

		if ( $mods_blocked ) {
			return $this->info(
				__( 'All file modifications are blocked', 'reliovora-site-diagnostic' ),
				__( 'DISALLOW_FILE_MODS is enabled, so the file editors are hidden and WordPress cannot install or update plugins, themes or core from the admin. This is normal for sites deployed from version control, but it also means updates must be applied another way.', 'reliovora-site-diagnostic' ) . ' ' . $this->indicator_note(),
				__( 'Make sure updates are applied by your deployment process, and check the update recommendations in this report.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::LOW, __( 'Blocking file changes removes one way of tampering with code, but it also stops in-admin updates, so someone has to keep the site current another way.', 'reliovora-site-diagnostic' ) );
		}

		if ( $edit_blocked ) {
			return $this->good(
				__( 'The built-in file editor is disabled', 'reliovora-site-diagnostic' ),
				__( 'DISALLOW_FILE_EDIT is enabled, so plugin and theme files cannot be edited from the admin. Updates and installs still work.', 'reliovora-site-diagnostic' ) . ' ' . $this->indicator_note(),
				$data
			);
		}

		if ( $this->is_non_production() ) {
			return $this->info(
				__( 'The file editor is available (non-production environment)', 'reliovora-site-diagnostic' ),
				sprintf(
					/* translators: %s: Environment type. */
					__( 'Plugin and theme files can be edited from the admin. The environment type is "%s", where this is usually intentional.', 'reliovora-site-diagnostic' ),
					wp_get_environment_type()
				) . ' ' . $this->indicator_note(),
				__( 'Disable the file editor in the configuration you use for the live site.', 'reliovora-site-diagnostic' ),
				$data
			)->with_impact( Impact::LOW, __( 'On a development site the editor is convenient and the risk is limited.', 'reliovora-site-diagnostic' ) )
				->with_cleanup( $steps );
		}

		return $this->warning(
			__( 'Plugin and theme files can be edited from the admin', 'reliovora-site-diagnostic' ),
			__( 'The built-in file editors are available. Anyone who reaches an administrator account can change PHP code from the browser, which turns one compromised login into code execution. Editing live files by hand can also break the site with no undo.', 'reliovora-site-diagnostic' ) . ' ' . $this->indicator_note(),
			__( 'Add define( \'DISALLOW_FILE_EDIT\', true ); to wp-config.php once you have FTP or SSH access as a fallback.', 'reliovora-site-diagnostic' ),
			$data
		)->with_impact( Impact::MEDIUM, __( 'This does not make the site vulnerable by itself: it removes a step for an attacker who already has an administrator session, and prevents accidental edits.', 'reliovora-site-diagnostic' ) )
			->with_cleanup( $steps );
	}
}
