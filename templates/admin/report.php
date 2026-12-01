<?php
/**
 * Website Health Report screen.
 *
 * @package ReliovoraSiteDiagnostic
 *
 * @var array<string,mixed> $vars Provided by ReportPage::render().
 */

use ReliovoraSiteDiagnostic\Admin\Actions;
use ReliovoraSiteDiagnostic\Admin\Notices;
use ReliovoraSiteDiagnostic\Admin\View;

defined( 'ABSPATH' ) || exit;

$reliovora_document = $vars['document'];
?>
<div class="wrap reliovora reliovora-report">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Website Health Report', 'reliovora-site-diagnostic' ); ?></h1>
	<a href="<?php echo esc_url( $vars['dashboard_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Dashboard', 'reliovora-site-diagnostic' ); ?></a>
	<a href="<?php echo esc_url( $vars['history_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Scan History', 'reliovora-site-diagnostic' ); ?></a>
	<hr class="wp-header-end">

	<?php Notices::render(); ?>

	<?php if ( $vars['not_found'] ) : ?>
		<div class="notice notice-error inline">
			<p><?php esc_html_e( 'That scan does not exist or has not finished, so no report could be generated. Showing the latest report instead.', 'reliovora-site-diagnostic' ); ?></p>
		</div>
	<?php endif; ?>

	<div class="reliovora-report__toolbar">
		<?php if ( $vars['scans'] ) : ?>
			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="reliovora-report__picker">
				<input type="hidden" name="page" value="<?php echo esc_attr( \ReliovoraSiteDiagnostic\Admin\Admin::SLUG_REPORT ); ?>">
				<label for="reliovora-report-scan"><?php esc_html_e( 'Report for scan', 'reliovora-site-diagnostic' ); ?></label>
				<select name="scan" id="reliovora-report-scan">
					<?php foreach ( $vars['scans'] as $reliovora_option ) : ?>
						<option value="<?php echo esc_attr( (string) $reliovora_option['id'] ); ?>" <?php selected( (int) $vars['selected_id'], (int) $reliovora_option['id'] ); ?>>
							<?php
							printf(
								/* translators: 1: Date and time, 2: Score or dash, 3: Scan ID. */
								esc_html__( '%1$s — score %2$s (#%3$s)', 'reliovora-site-diagnostic' ),
								esc_html( View::datetime( $reliovora_option['finished_at'] ?? $reliovora_option['started_at'] ) ),
								esc_html( null === $reliovora_option['score'] ? '—' : number_format_i18n( (int) $reliovora_option['score'] ) ),
								esc_html( number_format_i18n( (int) $reliovora_option['id'] ) )
							);
							?>
						</option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="button"><?php esc_html_e( 'Generate report', 'reliovora-site-diagnostic' ); ?></button>
			</form>
		<?php endif; ?>

		<div class="reliovora-report__tools">
			<?php if ( $reliovora_document ) : ?>
				<button type="button" class="button button-primary" id="reliovora-print"><?php esc_html_e( 'Print / Save as PDF', 'reliovora-site-diagnostic' ); ?></button>
				<a class="button" href="<?php echo esc_url( $vars['download_url'] ); ?>"><?php esc_html_e( 'Download HTML', 'reliovora-site-diagnostic' ); ?></a>
			<?php endif; ?>
			<?php if ( $vars['can_run'] ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="reliovora-report__run">
					<input type="hidden" name="action" value="<?php echo esc_attr( Actions::RUN ); ?>">
					<input type="hidden" name="reliovora_redirect" value="report">
					<?php wp_nonce_field( Actions::RUN ); ?>
					<button type="submit" class="button"><?php echo $reliovora_document ? esc_html__( 'Run a new scan', 'reliovora-site-diagnostic' ) : esc_html__( 'Run a scan', 'reliovora-site-diagnostic' ); ?></button>
				</form>
			<?php endif; ?>
		</div>

		<?php if ( $reliovora_document ) : ?>
			<p class="reliovora-report__hint">
				<?php esc_html_e( 'Printing produces the same document; use your browser’s “Save as PDF” destination to keep a copy. The download is a single HTML file with its styling included, so it can be archived or emailed and printed later.', 'reliovora-site-diagnostic' ); ?>
				<?php if ( ! $vars['is_latest'] ) : ?>
					<a href="<?php echo esc_url( $vars['report_url'] ); ?>"><?php esc_html_e( 'Report on the latest scan', 'reliovora-site-diagnostic' ); ?></a>
				<?php endif; ?>
			</p>
		<?php endif; ?>
	</div>

	<?php if ( ! $reliovora_document ) : ?>
		<div class="reliovora-panel reliovora-empty">
			<span class="dashicons dashicons-media-text" aria-hidden="true"></span>
			<h2><?php esc_html_e( 'No report to show yet', 'reliovora-site-diagnostic' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %s: Number of checks. */
					esc_html( _n( 'A report is generated from a completed scan of %s read-only check. Run a scan to produce one.', 'A report is generated from a completed scan of %s read-only checks. Run a scan to produce one.', (int) $vars['check_count'], 'reliovora-site-diagnostic' ) ),
					esc_html( number_format_i18n( (int) $vars['check_count'] ) )
				);
				?>
			</p>
			<p><a href="<?php echo esc_url( $vars['dashboard_url'] ); ?>"><?php esc_html_e( 'Go to the dashboard', 'reliovora-site-diagnostic' ); ?></a></p>
		</div>
	<?php else : ?>
		<?php
		View::render(
			'report/document',
			array(
				'document'     => $reliovora_document,
				'check_labels' => $vars['check_labels'],
				'context'      => 'screen',
			)
		);
		?>
	<?php endif; ?>
</div>
