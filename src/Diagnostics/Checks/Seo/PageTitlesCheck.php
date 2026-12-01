<?php
/**
 * Page titles check.
 *
 * @package ReliovoraSiteDiagnostic
 */

namespace ReliovoraSiteDiagnostic\Diagnostics\Checks\Seo;

use ReliovoraSiteDiagnostic\Diagnostics\AbstractCheck;
use ReliovoraSiteDiagnostic\Diagnostics\CategoryRegistry;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\ManualCleanup;
use ReliovoraSiteDiagnostic\Diagnostics\Measurement;
use ReliovoraSiteDiagnostic\Diagnostics\Result;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;
use ReliovoraSiteDiagnostic\Diagnostics\Support\ContentScan;
use ReliovoraSiteDiagnostic\Diagnostics\Support\FrontendSnapshot;

defined( 'ABSPATH' ) || exit;

/**
 * Looks for published content without a title, titles used more than once,
 * and whether the homepage delivers a <title> element and a real tagline.
 */
final class PageTitlesCheck extends AbstractCheck {

	public function get_id(): string {
		return 'seo.page-titles';
	}

	public function get_category(): string {
		return CategoryRegistry::SEO;
	}

	public function get_label(): string {
		return __( 'Page titles', 'reliovora-site-diagnostic' );
	}

	public function get_description(): string {
		return __( 'Finds published posts and pages without a title, duplicate titles, and checks the homepage title element.', 'reliovora-site-diagnostic' );
	}

	public function get_measurement(): string {
		return Measurement::LOOPBACK;
	}

	public function run(): Result {
		$t = $this->thresholds( array( 'duplicate_warning' => 5 ) );

		$published  = ContentScan::published_count();
		$untitled   = ContentScan::missing_titles( 20 );
		$duplicates = ContentScan::duplicate_titles( 10 );
		$snapshot   = FrontendSnapshot::get();

		$home_title   = ! empty( $snapshot['ok'] ) ? (string) ( $snapshot['title'] ?? '' ) : null;
		$tagline      = (string) get_option( 'blogdescription' );
		$stock_line   = 'Just another WordPress site' === $tagline;
		$duplicated   = array_sum( array_column( $duplicates, 'count' ) );

		$data = array(
			'published_posts_pages' => $published,
			'without_title'         => count( $untitled ),
			'duplicate_title_groups' => count( $duplicates ),
			'homepage_title'        => $home_title,
			'tagline'               => '' === $tagline ? __( '(empty)', 'reliovora-site-diagnostic' ) : $tagline,
			'untitled_examples'      => $untitled,
			'duplicates'            => $duplicates,
		);

		$severity = Severity::GOOD;
		$issues   = array();
		$actions  = array();

		if ( $untitled ) {
			$severity  = Severity::WARNING;
			$issues[]  = sprintf(
				/* translators: %s: Number of items. */
				_n( '%s published item has no title, so search results and browser tabs show a URL or a placeholder.', '%s published items have no title, so search results and browser tabs show a URL or a placeholder.', count( $untitled ), 'reliovora-site-diagnostic' ),
				number_format_i18n( count( $untitled ) )
			);
			$actions[] = __( 'Open the items listed in the details and give each a descriptive title.', 'reliovora-site-diagnostic' );
		}

		if ( $duplicated >= $t['duplicate_warning'] ) {
			$severity  = $this->worst( $severity, Severity::INFO );
			$issues[]  = sprintf(
				/* translators: 1: Number of items, 2: Number of groups. */
				__( '%1$s published items share only %2$s distinct titles. Identical titles make search results ambiguous and can look like duplicate pages.', 'reliovora-site-diagnostic' ),
				number_format_i18n( $duplicated ),
				number_format_i18n( count( $duplicates ) )
			);
			$actions[] = __( 'Give repeated titles distinguishing wording, or merge pages that really are duplicates.', 'reliovora-site-diagnostic' );
		}

		if ( null !== $home_title && '' === $home_title ) {
			$severity  = $this->worst( $severity, Severity::WARNING );
			$issues[]  = __( 'The homepage HTML contains no title element, which usually means the theme does not call wp_head() properly.', 'reliovora-site-diagnostic' );
			$actions[] = __( 'Make sure the theme calls wp_head() in header.php and declares support for the title tag.', 'reliovora-site-diagnostic' );
		}

		if ( $stock_line ) {
			$severity  = $this->worst( $severity, Severity::INFO );
			$issues[]  = __( 'The site tagline is still the WordPress default ("Just another WordPress site"), and many themes put it in the homepage title.', 'reliovora-site-diagnostic' );
			$actions[] = __( 'Set a real tagline under Settings → General, or clear it.', 'reliovora-site-diagnostic' );
		}

		$summary = sprintf(
			/* translators: 1: Number of items, 2: Homepage title. */
			__( '%1$s published posts and pages were checked. Homepage title: %2$s.', 'reliovora-site-diagnostic' ),
			number_format_i18n( $published ),
			null === $home_title ? __( 'not retrieved', 'reliovora-site-diagnostic' ) : ( '' === $home_title ? __( 'missing', 'reliovora-site-diagnostic' ) : '"' . $home_title . '"' )
		);

		if ( Severity::GOOD === $severity ) {
			return $this->good( __( 'Page titles look fine', 'reliovora-site-diagnostic' ), $summary . ' ' . $this->seo_scope_note(), $data );
		}

		return $this->result(
			$severity,
			$untitled ? __( 'Some published content has no title', 'reliovora-site-diagnostic' ) : __( 'Page titles could be improved', 'reliovora-site-diagnostic' ),
			$summary . ' ' . implode( ' ', $issues ) . ' ' . $this->seo_scope_note(),
			implode( ' ', $actions ),
			$data
		)->with_impact(
			$untitled ? Impact::MEDIUM : Impact::LOW,
			$untitled
				? __( 'A title is the main thing people see in search results and the strongest on-page signal about a page’s subject; pages without one rarely rank for anything useful.', 'reliovora-site-diagnostic' )
				: __( 'Duplicate or generic titles mostly cost click-throughs rather than indexing.', 'reliovora-site-diagnostic' )
		)->with_cleanup(
			( new ManualCleanup(
				__( 'Edit the titles yourself. Reliovora never changes content.', 'reliovora-site-diagnostic' ),
				array(
					__( 'Open each item listed in the details (Posts or Pages in the admin).', 'reliovora-site-diagnostic' ),
					__( 'Write a specific title that describes the page in its own words.', 'reliovora-site-diagnostic' ),
					__( 'For duplicates, add what makes each page different, or combine them and redirect one URL to the other.', 'reliovora-site-diagnostic' ),
				),
				false
			) )->as_content_fix()
				->with_command( __( 'List published items without a title (WP-CLI, changes nothing)', 'reliovora-site-diagnostic' ), 'wp post list --post_type=post,page --post_status=publish --fields=ID,post_title,post_name', ManualCleanup::TYPE_WP_CLI )
		);
	}
}
