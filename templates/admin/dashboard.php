<?php
/**
 * Dashboard template.
 *
 * @package ReliovoraSiteDiagnostic
 *
 * @var array<string,mixed> $vars Provided by DashboardPage::render().
 */

use ReliovoraSiteDiagnostic\Admin\Actions;
use ReliovoraSiteDiagnostic\Admin\Notices;
use ReliovoraSiteDiagnostic\Admin\View;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\Measurement;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;
use ReliovoraSiteDiagnostic\Reporting\ReportDocument;
use ReliovoraSiteDiagnostic\Reporting\Score;

defined( 'ABSPATH' ) || exit;

$reliovora_report = $vars['report'];
?>
<div class="wrap reliovora">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Reliovora Site Diagnostic', 'reliovora-site-diagnostic' ); ?></h1>
	<a href="<?php echo esc_url( $vars['report_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Health Report', 'reliovora-site-diagnostic' ); ?></a>
	<a href="<?php echo esc_url( $vars['pagespeed_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Page Speed', 'reliovora-site-diagnostic' ); ?></a>
	<a href="<?php echo esc_url( $vars['developer_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Developer', 'reliovora-site-diagnostic' ); ?></a>
	<a href="<?php echo esc_url( $vars['history_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Scan History', 'reliovora-site-diagnostic' ); ?></a>
	<hr class="wp-header-end">

	<?php Notices::render(); ?>

	<div class="reliovora-scope" role="note">
		<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
		<p>
			<strong><?php esc_html_e( 'Scope:', 'reliovora-site-diagnostic' ); ?></strong>
			<?php echo esc_html( ReportDocument::scope_notice() ); ?>
		</p>
	</div>

	<?php if ( $vars['not_found'] ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'That report does not exist or is not finished. Showing the latest report instead.', 'reliovora-site-diagnostic' ); ?></p></div>
	<?php endif; ?>

	<section class="reliovora-panel reliovora-launcher" aria-labelledby="reliovora-launcher-title">
		<div class="reliovora-launcher__text">
			<h2 id="reliovora-launcher-title"><?php esc_html_e( 'Website health scan', 'reliovora-site-diagnostic' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: Number of checks. */
					esc_html( _n( '%s read-only check. The scan does not change your site.', '%s read-only checks. The scan does not change your site.', (int) $vars['check_count'], 'reliovora-site-diagnostic' ) ),
					esc_html( number_format_i18n( (int) $vars['check_count'] ) )
				);
				?>
			</p>
		</div>

		<?php if ( $vars['can_run'] ) : ?>
			<form id="reliovora-run-form" class="reliovora-launcher__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( Actions::RUN ); ?>">
				<?php wp_nonce_field( Actions::RUN ); ?>
				<button type="submit" class="button button-primary button-hero" id="reliovora-run-button">
					<?php echo $reliovora_report ? esc_html__( 'Run a new scan', 'reliovora-site-diagnostic' ) : esc_html__( 'Run health scan', 'reliovora-site-diagnostic' ); ?>
				</button>
			</form>
		<?php endif; ?>

		<div class="reliovora-progress" id="reliovora-progress" hidden>
			<progress id="reliovora-progress-bar" max="100" value="0" aria-labelledby="reliovora-progress-status"></progress>
			<p id="reliovora-progress-status" class="reliovora-progress__status" role="status" aria-live="polite"></p>
		</div>
	</section>

	<?php if ( ! $reliovora_report ) : ?>
		<section class="reliovora-panel reliovora-empty">
			<span class="dashicons dashicons-heart" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No reports yet', 'reliovora-site-diagnostic' ); ?></h2>
			<p><?php esc_html_e( 'Run your first scan to get a health score and a prioritised list of recommendations.', 'reliovora-site-diagnostic' ); ?></p>
		</section>
	<?php else : ?>
		<?php
		$reliovora_scan   = $reliovora_report['scan'];
		$reliovora_counts = $reliovora_report['counts'];
		$reliovora_score  = $reliovora_report['score'];
		$reliovora_delta  = ( null !== $reliovora_score && null !== $reliovora_report['previous_score'] ) ? $reliovora_score - (int) $reliovora_report['previous_score'] : null;
		?>

		<?php if ( ! $vars['is_latest'] && $vars['latest_id'] ) : ?>
			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'You are viewing an older report.', 'reliovora-site-diagnostic' ); ?>
					<a href="<?php echo esc_url( $vars['dashboard_url'] ); ?>"><?php esc_html_e( 'View the latest report', 'reliovora-site-diagnostic' ); ?></a>
				</p>
			</div>
		<?php endif; ?>

		<section class="reliovora-summary" aria-labelledby="reliovora-summary-title">
			<h2 id="reliovora-summary-title" class="screen-reader-text"><?php esc_html_e( 'Report summary', 'reliovora-site-diagnostic' ); ?></h2>

			<div class="reliovora-panel reliovora-score reliovora-band--<?php echo esc_attr( $reliovora_report['band'] ); ?>">
				<div class="reliovora-score__ring" style="--reliovora-score: <?php echo esc_attr( (string) (int) $reliovora_score ); ?>;" aria-hidden="true">
					<span><?php echo null === $reliovora_score ? '–' : esc_html( number_format_i18n( $reliovora_score ) ); ?></span>
				</div>
				<div class="reliovora-score__text">
					<p class="reliovora-score__label">
						<?php
						if ( null === $reliovora_score ) {
							esc_html_e( 'Health score: not available', 'reliovora-site-diagnostic' );
						} else {
							/* translators: %s: Score out of 100. */
							printf( esc_html__( 'Health score: %s out of 100', 'reliovora-site-diagnostic' ), esc_html( number_format_i18n( $reliovora_score ) ) );
						}
						?>
					</p>
					<p class="reliovora-score__band"><?php echo esc_html( $reliovora_report['band_label'] ); ?></p>
					<?php if ( null !== $reliovora_delta ) : ?>
						<p class="reliovora-score__delta">
							<?php
							if ( 0 === $reliovora_delta ) {
								esc_html_e( 'No change since the previous scan.', 'reliovora-site-diagnostic' );
							} elseif ( $reliovora_delta > 0 ) {
								/* translators: %s: Points. */
								printf( esc_html__( 'Up %s points since the previous scan.', 'reliovora-site-diagnostic' ), esc_html( number_format_i18n( $reliovora_delta ) ) );
							} else {
								/* translators: %s: Points. */
								printf( esc_html__( 'Down %s points since the previous scan.', 'reliovora-site-diagnostic' ), esc_html( number_format_i18n( abs( $reliovora_delta ) ) ) );
							}
							?>
						</p>
					<?php endif; ?>
					<p class="reliovora-meta">
						<?php
						printf(
							/* translators: 1: Date and time, 2: Relative time. */
							esc_html__( 'Scanned %1$s (%2$s)', 'reliovora-site-diagnostic' ),
							esc_html( View::datetime( $reliovora_scan['finished_at'] ?? $reliovora_scan['started_at'] ) ),
							esc_html( View::ago( $reliovora_scan['finished_at'] ?? $reliovora_scan['started_at'] ) )
						);
						?>
					</p>
					<p class="reliovora-score__actions">
						<a class="button" href="<?php echo esc_url( $vars['report_url'] ); ?>"><?php esc_html_e( 'View the full health report', 'reliovora-site-diagnostic' ); ?></a>
					</p>
				</div>
			</div>

			<ul class="reliovora-counts">
				<?php foreach ( Severity::all() as $reliovora_severity ) : ?>
					<li class="reliovora-panel reliovora-count reliovora-sev--<?php echo esc_attr( $reliovora_severity ); ?>">
						<span class="dashicons <?php echo esc_attr( Severity::icon( $reliovora_severity ) ); ?>" aria-hidden="true"></span>
						<span class="reliovora-count__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_counts[ $reliovora_severity ] ) ); ?></span>
						<span class="reliovora-count__label"><?php echo esc_html( Severity::label( $reliovora_severity ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>

			<p class="reliovora-score__note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<?php echo esc_html( Score::disclaimer() ); ?>
			</p>

			<?php if ( $reliovora_counts['error'] > 0 ) : ?>
				<p class="reliovora-errors-note">
					<?php
					printf(
						/* translators: %s: Number of checks. */
						esc_html( _n( '%s check could not be completed and is not included in the score.', '%s checks could not be completed and are not included in the score.', (int) $reliovora_counts['error'], 'reliovora-site-diagnostic' ) ),
						esc_html( number_format_i18n( (int) $reliovora_counts['error'] ) )
					);
					?>
				</p>
			<?php endif; ?>
		</section>

		<section aria-labelledby="reliovora-categories-title">
			<h2 id="reliovora-categories-title"><?php esc_html_e( 'By area', 'reliovora-site-diagnostic' ); ?></h2>
			<ul class="reliovora-categories">
				<?php foreach ( $reliovora_report['categories'] as $cat_id => $reliovora_category ) : ?>
					<li class="reliovora-panel reliovora-category reliovora-band--<?php echo esc_attr( $reliovora_category['band'] ); ?>">
						<a href="#reliovora-cat-<?php echo esc_attr( $cat_id ); ?>">
							<span class="dashicons <?php echo esc_attr( $reliovora_category['icon'] ); ?>" aria-hidden="true"></span>
							<span class="reliovora-category__label"><?php echo esc_html( $reliovora_category['label'] ); ?></span>
							<span class="reliovora-category__score">
								<?php
								if ( null === $reliovora_category['score'] ) {
									echo esc_html( $reliovora_category['results'] ? __( 'Informational only', 'reliovora-site-diagnostic' ) : __( 'No checks run', 'reliovora-site-diagnostic' ) );
								} else {
									/* translators: %s: Score out of 100. */
									printf( esc_html__( '%s / 100', 'reliovora-site-diagnostic' ), esc_html( number_format_i18n( $reliovora_category['score'] ) ) );
								}
								?>
							</span>
							<span class="reliovora-category__issues">
								<?php
								printf(
									/* translators: %s: Number of issues. */
									esc_html( _n( '%s issue', '%s issues', (int) $reliovora_category['issues'], 'reliovora-site-diagnostic' ) ),
									esc_html( number_format_i18n( (int) $reliovora_category['issues'] ) )
								);
								?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<?php if ( ! empty( $reliovora_report['updates'] ) ) : ?>
			<?php
			$reliovora_priority_labels  = array(
				'high'    => __( 'High', 'reliovora-site-diagnostic' ),
				'medium'  => __( 'Medium', 'reliovora-site-diagnostic' ),
				'low'     => __( 'Low', 'reliovora-site-diagnostic' ),
				'blocked' => __( 'Blocked', 'reliovora-site-diagnostic' ),
			);
			$reliovora_component_labels = array(
				'core'   => __( 'WordPress', 'reliovora-site-diagnostic' ),
				'plugin' => __( 'Plugin', 'reliovora-site-diagnostic' ),
				'theme'  => __( 'Theme', 'reliovora-site-diagnostic' ),
				'php'    => __( 'PHP', 'reliovora-site-diagnostic' ),
			);
			$reliovora_change_labels    = array(
				'major' => __( 'major', 'reliovora-site-diagnostic' ),
				'minor' => __( 'minor', 'reliovora-site-diagnostic' ),
				'patch' => __( 'patch', 'reliovora-site-diagnostic' ),
			);
			?>
			<section class="reliovora-panel reliovora-updates" aria-labelledby="reliovora-updates-title">
				<h2 id="reliovora-updates-title"><?php esc_html_e( 'Update recommendations', 'reliovora-site-diagnostic' ); ?></h2>
				<p class="reliovora-updates__notice">
					<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
					<?php esc_html_e( 'Reliovora never installs updates. Make a backup first, then update from Dashboard → Updates (or with the manual steps in each finding), starting with high priority. Test major versions on a staging copy.', 'reliovora-site-diagnostic' ); ?>
				</p>
				<div class="reliovora-table-scroll">
					<table class="widefat striped reliovora-updates__table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Priority', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Component', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Name', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Installed', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Recommended', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Notes', 'reliovora-site-diagnostic' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $reliovora_report['updates'] as $reliovora_update ) : ?>
								<?php $reliovora_priority = isset( $reliovora_priority_labels[ $reliovora_update['priority'] ] ) ? $reliovora_update['priority'] : 'low'; ?>
								<tr>
									<td><span class="reliovora-priority reliovora-priority--<?php echo esc_attr( $reliovora_priority ); ?>"><?php echo esc_html( $reliovora_priority_labels[ $reliovora_priority ] ); ?></span></td>
									<td><?php echo esc_html( $reliovora_component_labels[ $reliovora_update['component'] ?? '' ] ?? (string) ( $reliovora_update['component'] ?? '' ) ); ?></td>
									<td><?php echo esc_html( (string) $reliovora_update['name'] ); ?></td>
									<td><?php echo esc_html( (string) ( $reliovora_update['installed'] ?? '' ) ); ?></td>
									<td>
										<?php echo esc_html( (string) ( $reliovora_update['available'] ?? '' ) ); ?>
										<?php if ( ! empty( $reliovora_update['change'] ) && isset( $reliovora_change_labels[ $reliovora_update['change'] ] ) ) : ?>
											<span class="reliovora-change">(<?php echo esc_html( $reliovora_change_labels[ $reliovora_update['change'] ] ); ?>)</span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( (string) ( $reliovora_update['note'] ?? '' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>

		<section class="reliovora-results" aria-labelledby="reliovora-results-title">
			<div class="reliovora-results__header">
				<h2 id="reliovora-results-title"><?php esc_html_e( 'Findings', 'reliovora-site-diagnostic' ); ?></h2>
				<div class="reliovora-filter" role="group" aria-label="<?php esc_attr_e( 'Filter findings by severity', 'reliovora-site-diagnostic' ); ?>" hidden>
					<button type="button" class="button" data-reliovora-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'reliovora-site-diagnostic' ); ?></button>
					<?php foreach ( Severity::all() as $reliovora_severity ) : ?>
						<button type="button" class="button" data-reliovora-filter="<?php echo esc_attr( $reliovora_severity ); ?>" aria-pressed="false">
							<?php echo esc_html( Severity::label( $reliovora_severity ) ); ?>
							<span class="reliovora-filter__count">(<?php echo esc_html( number_format_i18n( (int) $reliovora_counts[ $reliovora_severity ] ) ); ?>)</span>
						</button>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="reliovora-measurement" role="note" aria-labelledby="reliovora-measurement-title">
				<h3 id="reliovora-measurement-title"><?php esc_html_e( 'How findings are measured', 'reliovora-site-diagnostic' ); ?></h3>
				<p><?php esc_html_e( 'Reliovora runs on your web server. It diagnoses how the site is built and configured, and how quickly the server responds. It does not measure what visitors experience in their browser. Browser metrics such as Largest Contentful Paint, Interaction to Next Paint or Cumulative Layout Shift need a browser-based tool such as PageSpeed Insights, Lighthouse or your browser’s developer tools.', 'reliovora-site-diagnostic' ); ?></p>
				<dl>
					<?php foreach ( Measurement::all() as $reliovora_method ) : ?>
						<dt>
							<span class="reliovora-method reliovora-method--<?php echo esc_attr( $reliovora_method ); ?>">
								<span class="dashicons <?php echo esc_attr( Measurement::LOOPBACK === $reliovora_method ? 'dashicons-update' : 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
								<?php echo esc_html( Measurement::label( $reliovora_method ) ); ?>
							</span>
						</dt>
						<dd><?php echo esc_html( Measurement::description( $reliovora_method ) ); ?></dd>
					<?php endforeach; ?>
				</dl>
			</div>

			<?php foreach ( $reliovora_report['categories'] as $cat_id => $reliovora_category ) : ?>
				<?php
				if ( ! $reliovora_category['results'] ) {
					continue;
				}
				?>
				<div class="reliovora-results__group" id="reliovora-cat-<?php echo esc_attr( $cat_id ); ?>" data-reliovora-group>
					<h3>
						<span class="dashicons <?php echo esc_attr( $reliovora_category['icon'] ); ?>" aria-hidden="true"></span>
						<?php echo esc_html( $reliovora_category['label'] ); ?>
					</h3>
					<?php if ( '' !== (string) $reliovora_category['description'] ) : ?>
						<p class="reliovora-group__scope"><?php echo esc_html( $reliovora_category['description'] ); ?></p>
					<?php endif; ?>
					<ul class="reliovora-findings">
						<?php foreach ( $reliovora_category['results'] as $reliovora_result ) : ?>
							<?php
							$reliovora_is_error   = 'completed' !== $reliovora_result['status'];
							$reliovora_sev_class  = $reliovora_is_error ? 'error' : $reliovora_result['severity'];
							$reliovora_badge      = 'error' === $reliovora_result['status'] ? __( 'Check failed', 'reliovora-site-diagnostic' ) : ( 'skipped' === $reliovora_result['status'] ? __( 'Skipped', 'reliovora-site-diagnostic' ) : Severity::label( $reliovora_result['severity'] ) );
							$reliovora_check_name = $vars['check_labels'][ $reliovora_result['check_id'] ] ?? $reliovora_result['check_id'];
							?>
							<li class="reliovora-panel reliovora-finding reliovora-sev--<?php echo esc_attr( $reliovora_sev_class ); ?>" data-severity="<?php echo esc_attr( $reliovora_is_error ? 'none' : $reliovora_result['severity'] ); ?>">
								<div class="reliovora-finding__head">
									<span class="reliovora-badge reliovora-sev--<?php echo esc_attr( $reliovora_sev_class ); ?>">
										<span class="dashicons <?php echo esc_attr( $reliovora_is_error ? 'dashicons-marker' : Severity::icon( $reliovora_result['severity'] ) ); ?>" aria-hidden="true"></span>
										<span class="screen-reader-text"><?php esc_html_e( 'Severity:', 'reliovora-site-diagnostic' ); ?></span>
										<?php echo esc_html( $reliovora_badge ); ?>
									</span>
									<h4 class="reliovora-finding__title">
										<span class="screen-reader-text"><?php esc_html_e( 'Finding:', 'reliovora-site-diagnostic' ); ?></span>
										<?php echo esc_html( $reliovora_result['title'] ); ?>
									</h4>
									<span class="reliovora-finding__check"><?php echo esc_html( $reliovora_check_name ); ?></span>
									<span class="reliovora-method reliovora-method--<?php echo esc_attr( $reliovora_result['measurement'] ); ?>" title="<?php echo esc_attr( Measurement::description( $reliovora_result['measurement'] ) ); ?>">
										<span class="dashicons <?php echo esc_attr( Measurement::LOOPBACK === $reliovora_result['measurement'] ? 'dashicons-update' : 'dashicons-admin-generic' ); ?>" aria-hidden="true"></span>
										<?php echo esc_html( Measurement::label( $reliovora_result['measurement'] ) ); ?>
									</span>
								</div>
								<?php if ( '' !== $reliovora_result['message'] ) : ?>
									<p class="reliovora-finding__message">
										<strong><?php esc_html_e( 'Explanation:', 'reliovora-site-diagnostic' ); ?></strong>
										<?php echo esc_html( $reliovora_result['message'] ); ?>
									</p>
								<?php endif; ?>
								<?php if ( ! empty( $reliovora_result['impact'] ) ) : ?>
									<p class="reliovora-finding__impact">
										<strong><?php esc_html_e( 'Estimated impact:', 'reliovora-site-diagnostic' ); ?></strong>
										<span class="reliovora-impact reliovora-impact--<?php echo esc_attr( $reliovora_result['impact']['level'] ); ?>"><?php echo esc_html( Impact::label( $reliovora_result['impact']['level'] ) ); ?></span>
										<?php echo esc_html( $reliovora_result['impact']['summary'] ); ?>
									</p>
								<?php endif; ?>
								<?php if ( '' !== $reliovora_result['recommendation'] ) : ?>
									<p class="reliovora-finding__recommendation">
										<strong><?php esc_html_e( 'Recommended action:', 'reliovora-site-diagnostic' ); ?></strong>
										<?php echo esc_html( $reliovora_result['recommendation'] ); ?>
									</p>
								<?php endif; ?>
								<?php if ( ! empty( $reliovora_result['cleanup'] ) ) : ?>
									<?php
									$reliovora_cleanup   = $reliovora_result['cleanup'];
									$reliovora_kind      = $reliovora_cleanup['kind'] ?? 'cleanup';
									$reliovora_is_update = 'update' === $reliovora_kind;
									$reliovora_is_harden  = 'harden' === $reliovora_kind;
									$reliovora_is_content = 'content' === $reliovora_kind;
									if ( $reliovora_is_update ) {
										$reliovora_cleanup_title = __( 'How to update manually', 'reliovora-site-diagnostic' );
									} elseif ( $reliovora_is_harden ) {
										$reliovora_cleanup_title = __( 'How to change this manually', 'reliovora-site-diagnostic' );
									} elseif ( $reliovora_is_content ) {
										$reliovora_cleanup_title = __( 'How to fix this manually', 'reliovora-site-diagnostic' );
									} else {
										$reliovora_cleanup_title = __( 'Optional manual cleanup', 'reliovora-site-diagnostic' );
									}
									?>
									<details class="reliovora-cleanup">
										<summary><?php echo esc_html( $reliovora_cleanup_title ); ?></summary>
										<div class="reliovora-cleanup__notice<?php echo esc_attr( $reliovora_cleanup['destructive'] ? ' is-destructive' : '' ); ?>" role="note">
											<span class="dashicons <?php echo esc_attr( $reliovora_cleanup['destructive'] ? 'dashicons-warning' : 'dashicons-info' ); ?>" aria-hidden="true"></span>
											<p>
												<?php if ( $reliovora_is_update ) : ?>
													<strong><?php esc_html_e( 'Reliovora never updates anything automatically.', 'reliovora-site-diagnostic' ); ?></strong>
													<?php esc_html_e( 'These are the steps to do it yourself. Make and test a full backup first, and try major updates on a staging copy.', 'reliovora-site-diagnostic' ); ?>
												<?php elseif ( $reliovora_is_content ) : ?>
													<strong><?php esc_html_e( 'Reliovora never edits your content.', 'reliovora-site-diagnostic' ); ?></strong>
													<?php esc_html_e( 'These are the steps to do it yourself, in the WordPress editor or media library.', 'reliovora-site-diagnostic' ); ?>
												<?php elseif ( $reliovora_is_harden ) : ?>
													<strong><?php esc_html_e( 'Reliovora never changes settings automatically.', 'reliovora-site-diagnostic' ); ?></strong>
													<?php esc_html_e( 'These are the steps to change it yourself. Back up the file or setting first, and check the site afterwards — some of these settings can lock you out or disable features you rely on.', 'reliovora-site-diagnostic' ); ?>
												<?php else : ?>
													<?php if ( $reliovora_cleanup['destructive'] ) : ?>
														<strong><?php esc_html_e( 'These steps permanently delete data.', 'reliovora-site-diagnostic' ); ?></strong>
													<?php else : ?>
														<strong><?php esc_html_e( 'These steps change the database structure.', 'reliovora-site-diagnostic' ); ?></strong>
													<?php endif; ?>
													<?php esc_html_e( 'Reliovora never runs them for you and has not deleted anything. Make and test a full backup first, and run the commands yourself only if you understand them.', 'reliovora-site-diagnostic' ); ?>
												<?php endif; ?>
											</p>
										</div>
										<p><?php echo esc_html( $reliovora_cleanup['summary'] ); ?></p>
										<?php if ( $reliovora_cleanup['steps'] ) : ?>
											<ol class="reliovora-cleanup__steps">
												<?php foreach ( $reliovora_cleanup['steps'] as $reliovora_step ) : ?>
													<li><?php echo esc_html( $reliovora_step ); ?></li>
												<?php endforeach; ?>
											</ol>
										<?php endif; ?>
										<?php foreach ( $reliovora_cleanup['commands'] as $reliovora_command ) : ?>
											<div class="reliovora-command">
												<div class="reliovora-command__head">
													<span class="reliovora-command__type"><?php echo esc_html( strtoupper( $reliovora_command['type'] ) ); ?></span>
													<span class="reliovora-command__label"><?php echo esc_html( $reliovora_command['label'] ); ?></span>
													<button type="button" class="button button-small reliovora-copy" hidden><?php esc_html_e( 'Copy', 'reliovora-site-diagnostic' ); ?></button>
												</div>
												<pre><code><?php echo esc_html( $reliovora_command['command'] ); ?></code></pre>
											</div>
										<?php endforeach; ?>
									</details>
								<?php endif; ?>
								<?php if ( $reliovora_result['data'] ) : ?>
									<details class="reliovora-finding__details">
										<summary><?php esc_html_e( 'Details', 'reliovora-site-diagnostic' ); ?></summary>
										<?php echo View::data( $reliovora_result['data'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::data(). ?>
									</details>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
			<p class="reliovora-filter-empty" hidden><?php esc_html_e( 'No findings match this filter.', 'reliovora-site-diagnostic' ); ?></p>
		</section>

		<?php if ( ! empty( $reliovora_scan['environment'] ) ) : ?>
			<details class="reliovora-panel reliovora-environment">
				<summary><?php esc_html_e( 'Environment at scan time', 'reliovora-site-diagnostic' ); ?></summary>
				<?php echo View::data( $reliovora_scan['environment'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::data(). ?>
			</details>
		<?php endif; ?>
	<?php endif; ?>

	<details class="reliovora-panel reliovora-catalog">
		<summary><?php esc_html_e( 'What is checked', 'reliovora-site-diagnostic' ); ?></summary>
		<?php foreach ( $vars['categories'] as $cat_id => $reliovora_category ) : ?>
			<h3><?php echo esc_html( $reliovora_category['label'] ); ?></h3>
			<p class="description"><?php echo esc_html( $reliovora_category['description'] ); ?></p>
			<?php if ( empty( $vars['checks_by_category'][ $cat_id ] ) ) : ?>
				<p><em><?php esc_html_e( 'No checks registered in this area yet.', 'reliovora-site-diagnostic' ); ?></em></p>
			<?php else : ?>
				<ul class="reliovora-catalog__list">
					<?php foreach ( $vars['checks_by_category'][ $cat_id ] as $reliovora_check ) : ?>
						<?php $reliovora_method = $reliovora_check instanceof \ReliovoraSiteDiagnostic\Diagnostics\Contracts\ReportsMeasurement ? Measurement::normalize( $reliovora_check->get_measurement() ) : Measurement::SERVER; ?>
						<li>
							<strong><?php echo esc_html( $reliovora_check->get_label() ); ?></strong> — <?php echo esc_html( $reliovora_check->get_description() ); ?>
							<span class="reliovora-method reliovora-method--<?php echo esc_attr( $reliovora_method ); ?>"><?php echo esc_html( Measurement::label( $reliovora_method ) ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php endforeach; ?>
	</details>
</div>
