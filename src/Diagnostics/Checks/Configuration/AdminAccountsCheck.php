<?php
/**
 * Administrator account indicators check.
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
 * Reviews administrator accounts and registration settings: how many
 * administrators exist, whether a guessable "admin" login is present, and
 * whether new registrations become administrators.
 *
 * Passwords are never read or tested: WordPress stores only hashes, and
 * Reliovora does not attempt to crack them.
 */
final class AdminAccountsCheck extends AbstractCheck {

	public function get_id(): string {
		return 'configuration.admin-accounts';
	}

	public function get_category(): string {
		return CategoryRegistry::CONFIGURATION;
	}

	public function get_label(): string {
		return __( 'Administrator account indicators', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Counts administrator accounts and checks guessable logins and the registration role. Passwords are never examined.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$t = $this->thresholds( array( 'many_admins' => 5 ) );

		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 200,
				'fields' => array( 'ID', 'user_login', 'display_name' ),
			)
		);

		$guessable = array();
		$exposed   = array();
		foreach ( $admins as $admin ) {
			$login = strtolower( (string) $admin->user_login );
			if ( in_array( $login, array( 'admin', 'administrator', 'root', 'webmaster', 'wordpress', 'test' ), true ) ) {
				$guessable[] = (string) $admin->user_login;
			}
			if ( 0 === strcasecmp( (string) $admin->display_name, (string) $admin->user_login ) ) {
				$exposed[] = (string) $admin->user_login;
			}
		}

		$can_register = (bool) get_option( 'users_can_register' );
		$default_role = (string) get_option( 'default_role' );
		$open_admin   = $can_register && 'administrator' === $default_role;

		$data = array(
			'administrators'          => count( $admins ),
			'guessable_logins'        => $guessable,
			'display_name_equals_login' => count( $exposed ),
			'registration_open'       => $can_register,
			'default_role'            => $default_role,
		);

		$severity = Severity::GOOD;
		$issues   = array();
		$actions  = array();

		if ( $open_admin ) {
			$severity  = Severity::CRITICAL;
			$issues[]  = __( 'Anyone can register an account and new accounts become administrators.', 'reliovora-site-diagnostic' );
			$actions[] = __( 'Change the default role under Settings → General immediately (Subscriber is the usual choice), and review the accounts that already exist.', 'reliovora-site-diagnostic' );
		} elseif ( $can_register && in_array( $default_role, array( 'editor', 'author' ), true ) ) {
			$severity  = $this->worst( $severity, Severity::WARNING );
			/* translators: %s: Role name. */
			$issues[]  = sprintf( __( 'Registration is open and new accounts receive the "%s" role, which can publish content.', 'reliovora-site-diagnostic' ), $default_role );
			$actions[] = __( 'Set the default role to Subscriber unless contributors really need publishing rights.', 'reliovora-site-diagnostic' );
		}

		if ( $guessable ) {
			$severity  = $this->worst( $severity, Severity::WARNING );
			$issues[]  = sprintf(
				/* translators: %s: Comma-separated list of user logins. */
				__( 'An administrator uses a commonly guessed login (%s), which is the first thing automated login attempts try.', 'reliovora-site-diagnostic' ),
				implode( ', ', $guessable )
			);
			$actions[] = __( 'Create a new administrator with an individual username, move content over if needed, then delete or downgrade the old account. Usernames cannot be renamed in WordPress.', 'reliovora-site-diagnostic' );
		}

		if ( count( $admins ) > $t['many_admins'] ) {
			$severity  = $this->worst( $severity, Severity::INFO );
			$issues[]  = sprintf(
				/* translators: %s: Number of administrators. */
				__( 'The site has %s administrator accounts. Every one of them can install code, so each is a way in.', 'reliovora-site-diagnostic' ),
				number_format_i18n( count( $admins ) )
			);
			$actions[] = __( 'Review the list and give people the lowest role that lets them do their work.', 'reliovora-site-diagnostic' );
		}

		if ( $exposed ) {
			$severity  = $this->worst( $severity, Severity::INFO );
			$issues[]  = sprintf(
				/* translators: %s: Number of accounts. */
				_n( '%s administrator shows their login as their public display name, so the username is visible wherever they are credited.', '%s administrators show their login as their public display name, so those usernames are visible wherever they are credited.', count( $exposed ), 'reliovora-site-diagnostic' ),
				number_format_i18n( count( $exposed ) )
			);
			$actions[] = __( 'Set a separate display name on those profiles. This is obscurity only: it does not stop a determined attacker.', 'reliovora-site-diagnostic' );
		}

		$summary = sprintf(
			/* translators: %s: Number of administrators. */
			_n( 'The site has %s administrator account.', 'The site has %s administrator accounts.', count( $admins ), 'reliovora-site-diagnostic' ),
			number_format_i18n( count( $admins ) )
		);

		if ( Severity::GOOD === $severity ) {
			return $this->good(
				__( 'Administrator accounts look sensible', 'reliovora-site-diagnostic' ),
				$summary . ' ' . __( 'No commonly guessed administrator logins, and registration settings are safe.', 'reliovora-site-diagnostic' ) . ' ' . $this->indicator_note(),
				$data
			);
		}

		return $this->result(
			$severity,
			$open_admin ? __( 'New registrations become administrators', 'reliovora-site-diagnostic' ) : __( 'Administrator accounts could be tightened', 'reliovora-site-diagnostic' ),
			$summary . ' ' . implode( ' ', $issues ) . ' ' . __( 'Passwords and two-factor settings are not examined.', 'reliovora-site-diagnostic' ) . ' ' . $this->indicator_note(),
			implode( ' ', $actions ),
			$data
		)->with_impact(
			$open_admin ? Impact::HIGH : ( $guessable ? Impact::MEDIUM : Impact::LOW ),
			$open_admin
				? __( 'Anyone on the internet can take full control of the site until the default role is changed.', 'reliovora-site-diagnostic' )
				: __( 'These settings do not make the site vulnerable on their own; they make guessing attacks easier or widen the number of accounts worth attacking. Strong unique passwords and two-factor authentication matter more.', 'reliovora-site-diagnostic' )
		)->with_cleanup(
			( new ManualCleanup(
				__( 'Adjust accounts and registration settings yourself. Reliovora never changes users, roles or settings.', 'reliovora-site-diagnostic' ),
				array(
					__( 'Settings → General: check "Anyone can register" and the default role.', 'reliovora-site-diagnostic' ),
					__( 'Users: review who has the Administrator role and lower roles where possible.', 'reliovora-site-diagnostic' ),
					__( 'Replace guessable administrator logins by creating a new account, reassigning content, then deleting the old one.', 'reliovora-site-diagnostic' ),
					__( 'Require strong passwords and add two-factor authentication for administrators.', 'reliovora-site-diagnostic' ),
				)
			) )->as_hardening()
				->with_command( __( 'List administrator accounts with WP-CLI (changes nothing)', 'reliovora-site-diagnostic' ), 'wp user list --role=administrator --fields=ID,user_login,user_email,display_name', ManualCleanup::TYPE_WP_CLI )
		);
	}
}
