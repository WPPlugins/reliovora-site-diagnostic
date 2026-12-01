<?php
/**
 * Search engine visibility check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Seo;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Result;

defined( 'ABSPATH' ) || exit;

/**
 * Detects the "Discourage search engines from indexing this site" setting.
 */
final class SearchVisibilityCheck extends AbstractCheck {

	public function get_id(): string {
		return 'seo.search-visibility';
	}

	public function get_category(): string {
		return CategoryRegistry::SEO;
	}

	public function get_label(): string {
		return __( 'Search engine visibility', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Checks whether WordPress asks search engines not to index the site.', 'reliovora-site-diagnostic' );
	}

	public function run(): Result {
		$public = '0' !== (string) get_option( 'blog_public' );
		$data   = array(
			'blog_public'      => $public,
			'environment_type' => wp_get_environment_type(),
		);

		if ( $public ) {
			return $this->good(
				__( 'Search engines may index the site', 'reliovora-site-diagnostic' ),
				__( 'The "Discourage search engines" setting is off.', 'reliovora-site-diagnostic' ),
				$data
			);
		}

		if ( $this->is_non_production() ) {
			return $this->info(
				__( 'Search engines are discouraged (non-production environment)', 'reliovora-site-diagnostic' ),
				__( 'Indexing is discouraged, which is appropriate for a development or staging site.', 'reliovora-site-diagnostic' ),
				__( 'Remember to turn this off when the site goes live.', 'reliovora-site-diagnostic' ),
				$data
			);
		}

		return $this->critical(
			__( 'Search engines are asked not to index the site', 'reliovora-site-diagnostic' ),
			__( 'Settings → Reading → "Discourage search engines from indexing this site" is enabled, so the site is likely to disappear from search results.', 'reliovora-site-diagnostic' ),
			__( 'If this is the live site, untick the option under Settings → Reading. If it is a staging site, set WP_ENVIRONMENT_TYPE to "staging" in wp-config.php.', 'reliovora-site-diagnostic' ),
			$data
		);
	}
}
