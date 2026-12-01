<?php
/**
 * Permalink structure check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Seo;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Checks that "pretty" permalinks are enabled.
 */
final class PermalinkStructureCheck extends AbstractCheck {

	public function get_id(): string {
		return 'seo.permalink-structure';
	}

	public function get_category(): string {
		return CategoryRegistry::SEO;
	}

	public function get_label(): string {
		return __( 'Permalink structure', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks whether URLs use readable permalinks instead of query strings like ?p=123.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$structure = (string) get_option( 'permalink_structure' );
		$data      = array( 'structure' => $structure );

		if ( '' === $structure ) {
			return $this->warning(
				__( 'Plain permalinks are in use', 'reliovora-site-diagnostic' ),
				__( 'URLs look like ?p=123. Descriptive URLs are easier for people to read and share and give search engines extra context.', 'reliovora-site-diagnostic' ),
				__( 'Choose a structure such as "Post name" under Settings → Permalinks. On an established site, add redirects from the old URLs.', 'reliovora-site-diagnostic' ),
				$data
			);
		}

		if ( 0 === strpos( $structure, '/index.php' ) ) {
			return $this->info(
				__( 'Permalinks include index.php', 'reliovora-site-diagnostic' ),
				__( 'Readable permalinks are enabled but every URL contains /index.php/, usually because URL rewriting is unavailable on the server.', 'reliovora-site-diagnostic' ),
				__( 'Ask your host to enable URL rewriting (mod_rewrite or equivalent) so /index.php/ can be removed.', 'reliovora-site-diagnostic' ),
				$data
			);
		}

		return $this->good(
			__( 'Readable permalinks are enabled', 'reliovora-site-diagnostic' ),
			sprintf(
				/* translators: %s: Permalink structure tag string. */
				__( 'The permalink structure is %s.', 'reliovora-site-diagnostic' ),
				$structure
			),
			$data
		);
	}
}
