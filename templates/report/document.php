<?php
/**
 * Website Health Report — document body.
 *
 * Chrome-free on purpose: the same markup is shown on the admin report screen,
 * sent to the printer and written into the downloadable HTML file.
 *
 * @package ReliovoraSiteDiagnostic
 *
 * @var array<string,mixed> $vars document, check_labels, context (screen|file).
 */

use ReliovoraSiteDiagnostic\Admin\View;
use ReliovoraSiteDiagnostic\Diagnostics\Impact;
use ReliovoraSiteDiagnostic\Diagnostics\Measurement;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;

defined( 'ABSPATH' ) || exit;

$reliovora_document = $vars['document'];
$reliovora_meta     = $reliovora_document['meta'];
$reliovora_summary  = $reliovora_document['summary'];
$reliovora_counts   = $reliovora_summary['counts'];
$reliovora_labels   = (array) $vars['check_labels'];
$reliovora_context  = 'file' === ( $vars['context'] ?? 'screen' ) ? 'file' : 'screen';

$reliovora_priority_limit = 12;
$reliovora_priorities     = $reliovora_summary['priorities'];
$reliovora_priority_shown = array_slice( $reliovora_priorities, 0, $reliovora_priority_limit );

$reliovora_severity_labels = array();
foreach ( Severity::all() as $reliovora_sev ) {
	$reliovora_severity_labels[ $reliovora_sev ] = Severity::label( $reliovora_sev );
}
?>
<article class="sdr sdr--<?php echo esc_attr( $reliovora_context ); ?>">

	<header class="sdr__header">
		<p class="sdr__eyebrow"><?php esc_html_e( 'Website Health Report', 'reliovora-site-diagnostic' ); ?></p>
		<h1 class="sdr__site"><?php echo esc_html( '' !== $reliovora_meta['site_name'] ? $reliovora_meta['site_name'] : $reliovora_meta['site_url'] ); ?></h1>
		<p class="sdr__url"><?php echo esc_html( $reliovora_meta['site_url'] ); ?></p>

		<dl class="sdr__meta">
			<div>
				<dt><?php esc_html_e( 'Scan date', 'reliovora-site-diagnostic' ); ?></dt>
				<dd><?php echo esc_html( View::datetime( $reliovora_meta['scanned_at'] ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Report generated', 'reliovora-site-diagnostic' ); ?></dt>
				<dd><?php echo esc_html( View::datetime( $reliovora_meta['generated_at'] ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Requested by', 'reliovora-site-diagnostic' ); ?></dt>
				<dd><?php echo esc_html( $reliovora_meta['generated_by'] ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Scan reference', 'reliovora-site-diagnostic' ); ?></dt>
				<dd>
					<?php
					printf(
						/* translators: %s: Scan ID. */
						esc_html__( '#%s', 'reliovora-site-diagnostic' ),
						esc_html( number_format_i18n( $reliovora_meta['scan_id'] ) )
					);
					?>
				</dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Produced by', 'reliovora-site-diagnostic' ); ?></dt>
				<dd>
					<?php
					printf(
						/* translators: %s: Plugin version. */
						esc_html__( 'Reliovora Site Diagnostic %s', 'reliovora-site-diagnostic' ),
						esc_html( $reliovora_meta['plugin_version'] )
					);
					?>
				</dd>
			</div>
			<?php if ( ! empty( $reliovora_meta['environment']['environment_type'] ) ) : ?>
				<div>
					<dt><?php esc_html_e( 'Environment', 'reliovora-site-diagnostic' ); ?></dt>
					<dd><?php echo esc_html( (string) $reliovora_meta['environment']['environment_type'] ); ?></dd>
				</div>
			<?php endif; ?>
		</dl>
	</header>

	<div class="sdr__note" role="note">
		<strong><?php esc_html_e( 'What this report covers:', 'reliovora-site-diagnostic' ); ?></strong>
		<?php echo esc_html( $reliovora_summary['scope'] ); ?>
	</div>

	<section class="sdr-block" id="sdr-summary" aria-labelledby="sdr-summary-title">
		<h2 id="sdr-summary-title"><?php esc_html_e( 'Overall diagnostic summary', 'reliovora-site-diagnostic' ); ?></h2>

		<div class="sdr-overview">
			<p class="sdr-overview__score sdr-band--<?php echo esc_attr( $reliovora_summary['band'] ); ?>">
				<span class="sdr-overview__number"><?php echo null === $reliovora_summary['score'] ? '&ndash;' : esc_html( number_format_i18n( $reliovora_summary['score'] ) ); ?></span>
				<span class="sdr-overview__out"><?php esc_html_e( 'out of 100', 'reliovora-site-diagnostic' ); ?></span>
				<span class="sdr-overview__band"><?php echo esc_html( $reliovora_summary['band_label'] ); ?></span>
			</p>
			<div class="sdr-overview__text">
				<p class="sdr-overview__headline"><?php echo esc_html( $reliovora_summary['headline'] ); ?></p>
				<p>
					<?php
					printf(
						/* translators: 1: Number of checks run, 2: Number of checks included in the score. */
						esc_html__( '%1$s checks ran; %2$s of them could be scored.', 'reliovora-site-diagnostic' ),
						esc_html( number_format_i18n( $reliovora_summary['checks_total'] ) ),
						esc_html( number_format_i18n( $reliovora_summary['scored_checks'] ) )
					);
					?>
					<?php if ( null !== $reliovora_summary['delta'] ) : ?>
						<?php
						if ( 0 === $reliovora_summary['delta'] ) {
							esc_html_e( 'The score is unchanged since the previous scan.', 'reliovora-site-diagnostic' );
						} elseif ( $reliovora_summary['delta'] > 0 ) {
							printf(
								/* translators: %s: Number of points. */
								esc_html__( 'The score is up %s points since the previous scan.', 'reliovora-site-diagnostic' ),
								esc_html( number_format_i18n( $reliovora_summary['delta'] ) )
							);
						} else {
							printf(
								/* translators: %s: Number of points. */
								esc_html__( 'The score is down %s points since the previous scan.', 'reliovora-site-diagnostic' ),
								esc_html( number_format_i18n( abs( $reliovora_summary['delta'] ) ) )
							);
						}
						?>
					<?php endif; ?>
				</p>
				<ul class="sdr-counts">
					<?php foreach ( Severity::all() as $reliovora_severity ) : ?>
						<li class="sdr-sev--<?php echo esc_attr( $reliovora_severity ); ?>">
							<span class="sdr-counts__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_counts[ $reliovora_severity ] ) ); ?></span>
							<span class="sdr-counts__label"><?php echo esc_html( $reliovora_severity_labels[ $reliovora_severity ] ); ?></span>
						</li>
					<?php endforeach; ?>
					<?php if ( $reliovora_counts['skipped'] > 0 || $reliovora_counts['error'] > 0 ) : ?>
						<li class="sdr-sev--none">
							<span class="sdr-counts__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_counts['skipped'] + (int) $reliovora_counts['error'] ) ); ?></span>
							<span class="sdr-counts__label"><?php esc_html_e( 'Not evaluated', 'reliovora-site-diagnostic' ); ?></span>
						</li>
					<?php endif; ?>
				</ul>
			</div>
		</div>

		<p class="sdr-fine"><?php echo esc_html( $reliovora_summary['explanation'] ); ?></p>

		<div class="sdr__note sdr__note--strong" role="note">
			<strong><?php esc_html_e( 'How to read the score:', 'reliovora-site-diagnostic' ); ?></strong>
			<?php echo esc_html( $reliovora_summary['disclaimer'] ); ?>
		</div>
	</section>

	<?php if ( $reliovora_priorities ) : ?>
		<section class="sdr-block" id="sdr-priorities" aria-labelledby="sdr-priorities-title">
			<h2 id="sdr-priorities-title"><?php esc_html_e( 'Priority recommendations', 'reliovora-site-diagnostic' ); ?></h2>
			<p class="sdr-fine"><?php esc_html_e( 'Critical findings first, then warnings. Each one is explained in full in its section below. Reliovora has not changed anything on the site.', 'reliovora-site-diagnostic' ); ?></p>
			<table class="sdr-table">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Severity', 'reliovora-site-diagnostic' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Section', 'reliovora-site-diagnostic' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Finding', 'reliovora-site-diagnostic' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Recommended action', 'reliovora-site-diagnostic' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Impact', 'reliovora-site-diagnostic' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $reliovora_priority_shown as $reliovora_item ) : ?>
						<tr>
							<td><span class="sdr-badge sdr-sev--<?php echo esc_attr( $reliovora_item['severity'] ); ?>"><?php echo esc_html( $reliovora_severity_labels[ $reliovora_item['severity'] ] ?? $reliovora_item['severity'] ); ?></span></td>
							<td><?php echo esc_html( $reliovora_item['section'] ); ?></td>
							<td><?php echo esc_html( $reliovora_item['title'] ); ?></td>
							<td><?php echo esc_html( $reliovora_item['recommendation'] ); ?></td>
							<td><?php echo '' === $reliovora_item['impact'] ? '&mdash;' : esc_html( Impact::label( $reliovora_item['impact'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( count( $reliovora_priorities ) > $reliovora_priority_limit ) : ?>
				<p class="sdr-fine">
					<?php
					printf(
						/* translators: %s: Number of findings. */
						esc_html( _n( '%s further finding is listed in the sections below.', '%s further findings are listed in the sections below.', count( $reliovora_priorities ) - $reliovora_priority_limit, 'reliovora-site-diagnostic' ) ),
						esc_html( number_format_i18n( count( $reliovora_priorities ) - $reliovora_priority_limit ) )
					);
					?>
				</p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<section class="sdr-block" id="sdr-categories" aria-labelledby="sdr-categories-title">
		<h2 id="sdr-categories-title"><?php esc_html_e( 'Section summaries', 'reliovora-site-diagnostic' ); ?></h2>
		<table class="sdr-table">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Section', 'reliovora-site-diagnostic' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Score', 'reliovora-site-diagnostic' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Critical', 'reliovora-site-diagnostic' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Warning', 'reliovora-site-diagnostic' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Information', 'reliovora-site-diagnostic' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Good', 'reliovora-site-diagnostic' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Assessment', 'reliovora-site-diagnostic' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $reliovora_document['sections'] as $reliovora_section ) : ?>
					<tr>
						<th scope="row"><a href="#sdr-section-<?php echo esc_attr( $reliovora_section['id'] ); ?>"><?php echo esc_html( $reliovora_section['label'] ); ?></a></th>
						<td class="sdr-band--<?php echo esc_attr( $reliovora_section['band'] ); ?>">
							<?php
							if ( null === $reliovora_section['score'] ) {
								echo esc_html( $reliovora_section['checks'] ? __( 'Not scored', 'reliovora-site-diagnostic' ) : __( 'No checks', 'reliovora-site-diagnostic' ) );
							} else {
								printf(
									/* translators: %s: Score out of 100. */
									esc_html__( '%s / 100', 'reliovora-site-diagnostic' ),
									esc_html( number_format_i18n( $reliovora_section['score'] ) )
								);
							}
							?>
						</td>
						<td><?php echo esc_html( number_format_i18n( (int) $reliovora_section['counts'][ Severity::CRITICAL ] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) $reliovora_section['counts'][ Severity::WARNING ] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) $reliovora_section['counts'][ Severity::INFO ] ) ); ?></td>
						<td><?php echo esc_html( number_format_i18n( (int) $reliovora_section['counts'][ Severity::GOOD ] ) ); ?></td>
						<td><?php echo esc_html( $reliovora_section['assessment'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</section>

	<?php if ( ! empty( $reliovora_document['updates'] ) ) : ?>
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
		?>
		<section class="sdr-block" id="sdr-updates" aria-labelledby="sdr-updates-title">
			<h2 id="sdr-updates-title"><?php esc_html_e( 'Update recommendations', 'reliovora-site-diagnostic' ); ?></h2>
			<div class="sdr__note" role="note">
				<?php esc_html_e( 'Reliovora never installs updates. Make and test a backup first, then update from Dashboard → Updates, starting with high priority, and try major versions on a staging copy. Update data comes from WordPress’s own last update check.', 'reliovora-site-diagnostic' ); ?>
			</div>
			<table class="sdr-table">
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
					<?php foreach ( $reliovora_document['updates'] as $reliovora_update ) : ?>
						<?php $reliovora_priority = isset( $reliovora_priority_labels[ $reliovora_update['priority'] ] ) ? $reliovora_update['priority'] : 'low'; ?>
						<tr>
							<td><span class="sdr-badge sdr-priority--<?php echo esc_attr( $reliovora_priority ); ?>"><?php echo esc_html( $reliovora_priority_labels[ $reliovora_priority ] ); ?></span></td>
							<td><?php echo esc_html( $reliovora_component_labels[ $reliovora_update['component'] ?? '' ] ?? (string) ( $reliovora_update['component'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) $reliovora_update['name'] ); ?></td>
							<td><?php echo esc_html( (string) ( $reliovora_update['installed'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $reliovora_update['available'] ?? '' ) ); ?></td>
							<td><?php echo esc_html( (string) ( $reliovora_update['note'] ?? '' ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
	<?php endif; ?>

	<?php foreach ( $reliovora_document['sections'] as $reliovora_section ) : ?>
		<?php
		$reliovora_issues    = array();
		$reliovora_passed    = array();
		$reliovora_unchecked = array();
		foreach ( $reliovora_section['results'] as $reliovora_result ) {
			if ( 'completed' !== $reliovora_result['status'] ) {
				$reliovora_unchecked[] = $reliovora_result;
			} elseif ( Severity::GOOD === $reliovora_result['severity'] ) {
				$reliovora_passed[] = $reliovora_result;
			} else {
				$reliovora_issues[] = $reliovora_result;
			}
		}
		?>
		<section class="sdr-block sdr-section" id="sdr-section-<?php echo esc_attr( $reliovora_section['id'] ); ?>" aria-labelledby="sdr-section-<?php echo esc_attr( $reliovora_section['id'] ); ?>-title">
			<div class="sdr-section__head">
				<h2 id="sdr-section-<?php echo esc_attr( $reliovora_section['id'] ); ?>-title"><?php echo esc_html( $reliovora_section['label'] ); ?></h2>
				<p class="sdr-section__score sdr-band--<?php echo esc_attr( $reliovora_section['band'] ); ?>">
					<?php
					if ( null === $reliovora_section['score'] ) {
						echo esc_html( $reliovora_section['checks'] ? __( 'Not scored', 'reliovora-site-diagnostic' ) : __( 'No checks', 'reliovora-site-diagnostic' ) );
					} else {
						printf(
							/* translators: %s: Score out of 100. */
							esc_html__( '%s / 100', 'reliovora-site-diagnostic' ),
							esc_html( number_format_i18n( $reliovora_section['score'] ) )
						);
					}
					?>
				</p>
			</div>
			<?php if ( '' !== $reliovora_section['intro'] ) : ?>
				<p class="sdr-section__intro"><?php echo esc_html( $reliovora_section['intro'] ); ?></p>
			<?php endif; ?>
			<p class="sdr-section__assessment"><?php echo esc_html( $reliovora_section['assessment'] ); ?></p>
			<?php if ( '' !== $reliovora_section['scope'] ) : ?>
				<div class="sdr__note sdr__note--scope" role="note">
					<strong><?php esc_html_e( 'Scope:', 'reliovora-site-diagnostic' ); ?></strong>
					<?php echo esc_html( $reliovora_section['scope'] ); ?>
				</div>
			<?php endif; ?>

			<?php if ( ! $reliovora_section['results'] ) : ?>
				<p class="sdr-empty"><?php esc_html_e( 'This report contains no findings for this section.', 'reliovora-site-diagnostic' ); ?></p>
			<?php endif; ?>

			<?php foreach ( $reliovora_issues as $reliovora_result ) : ?>
				<?php $reliovora_cleanup = $reliovora_result['cleanup']; ?>
				<div class="sdr-finding sdr-sev--<?php echo esc_attr( $reliovora_result['severity'] ); ?>">
					<div class="sdr-finding__head">
						<span class="sdr-badge sdr-sev--<?php echo esc_attr( $reliovora_result['severity'] ); ?>">
							<span class="sdr-sr"><?php esc_html_e( 'Severity:', 'reliovora-site-diagnostic' ); ?></span>
							<?php echo esc_html( $reliovora_severity_labels[ $reliovora_result['severity'] ] ?? $reliovora_result['severity'] ); ?>
						</span>
						<h3 class="sdr-finding__title"><?php echo esc_html( $reliovora_result['title'] ); ?></h3>
					</div>
					<p class="sdr-finding__check">
						<?php echo esc_html( $reliovora_labels[ $reliovora_result['check_id'] ] ?? $reliovora_result['check_id'] ); ?>
						<span class="sdr-method"><?php echo esc_html( Measurement::label( $reliovora_result['measurement'] ) ); ?></span>
					</p>
					<?php if ( '' !== $reliovora_result['message'] ) : ?>
						<p><strong><?php esc_html_e( 'Explanation:', 'reliovora-site-diagnostic' ); ?></strong> <?php echo esc_html( $reliovora_result['message'] ); ?></p>
					<?php endif; ?>
					<?php if ( ! empty( $reliovora_result['impact'] ) ) : ?>
						<p>
							<strong><?php esc_html_e( 'Estimated impact:', 'reliovora-site-diagnostic' ); ?></strong>
							<span class="sdr-badge sdr-impact--<?php echo esc_attr( $reliovora_result['impact']['level'] ); ?>"><?php echo esc_html( Impact::label( $reliovora_result['impact']['level'] ) ); ?></span>
							<?php echo esc_html( $reliovora_result['impact']['summary'] ); ?>
						</p>
					<?php endif; ?>
					<?php if ( '' !== $reliovora_result['recommendation'] ) : ?>
						<p><strong><?php esc_html_e( 'Recommended action:', 'reliovora-site-diagnostic' ); ?></strong> <?php echo esc_html( $reliovora_result['recommendation'] ); ?></p>
					<?php endif; ?>

					<?php if ( ! empty( $reliovora_cleanup ) ) : ?>
						<?php
						$reliovora_kind = $reliovora_cleanup['kind'] ?? 'cleanup';
						if ( 'update' === $reliovora_kind ) {
							$reliovora_cleanup_title  = __( 'How to update manually', 'reliovora-site-diagnostic' );
							$reliovora_cleanup_notice = __( 'Reliovora never updates anything automatically. Make and test a full backup first, and try major updates on a staging copy.', 'reliovora-site-diagnostic' );
						} elseif ( 'harden' === $reliovora_kind ) {
							$reliovora_cleanup_title  = __( 'How to change this manually', 'reliovora-site-diagnostic' );
							$reliovora_cleanup_notice = __( 'Reliovora never changes settings automatically. Back up the file or setting first and check the site afterwards — some of these settings can lock you out or disable features you rely on.', 'reliovora-site-diagnostic' );
						} elseif ( 'content' === $reliovora_kind ) {
							$reliovora_cleanup_title  = __( 'How to fix this manually', 'reliovora-site-diagnostic' );
							$reliovora_cleanup_notice = __( 'Reliovora never edits your content. These are the steps to do it yourself, in the WordPress editor or media library.', 'reliovora-site-diagnostic' );
						} elseif ( $reliovora_cleanup['destructive'] ) {
							$reliovora_cleanup_title  = __( 'Optional manual cleanup', 'reliovora-site-diagnostic' );
							$reliovora_cleanup_notice = __( 'These steps permanently delete data. Reliovora has not deleted anything and never runs them for you. Make and test a full backup first, and run them yourself only if you understand them.', 'reliovora-site-diagnostic' );
						} else {
							$reliovora_cleanup_title  = __( 'Optional manual cleanup', 'reliovora-site-diagnostic' );
							$reliovora_cleanup_notice = __( 'These steps change the database structure. Reliovora never runs them for you. Make and test a full backup first, and run them yourself only if you understand them.', 'reliovora-site-diagnostic' );
						}
						?>
						<div class="sdr-manual<?php echo esc_attr( $reliovora_cleanup['destructive'] ? ' is-destructive' : '' ); ?>">
							<h4><?php echo esc_html( $reliovora_cleanup_title ); ?></h4>
							<p class="sdr-manual__notice"><?php echo esc_html( $reliovora_cleanup_notice ); ?></p>
							<?php if ( '' !== $reliovora_cleanup['summary'] ) : ?>
								<p><?php echo esc_html( $reliovora_cleanup['summary'] ); ?></p>
							<?php endif; ?>
							<?php if ( $reliovora_cleanup['steps'] ) : ?>
								<ol>
									<?php foreach ( $reliovora_cleanup['steps'] as $reliovora_step ) : ?>
										<li><?php echo esc_html( $reliovora_step ); ?></li>
									<?php endforeach; ?>
								</ol>
							<?php endif; ?>
							<?php foreach ( $reliovora_cleanup['commands'] as $reliovora_command ) : ?>
								<p class="sdr-command__label"><?php echo esc_html( strtoupper( $reliovora_command['type'] ) ); ?> — <?php echo esc_html( $reliovora_command['label'] ); ?></p>
								<pre class="sdr-command"><code><?php echo esc_html( $reliovora_command['command'] ); ?></code></pre>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( $reliovora_result['data'] ) : ?>
						<div class="sdr-details">
							<h4><?php esc_html_e( 'Measured values', 'reliovora-site-diagnostic' ); ?></h4>
							<?php echo View::data( $reliovora_result['data'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::data(). ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( $reliovora_passed ) : ?>
				<h3 class="sdr-subhead">
					<?php
					printf(
						/* translators: %s: Number of checks. */
						esc_html( _n( '%s check passed', '%s checks passed', count( $reliovora_passed ), 'reliovora-site-diagnostic' ) ),
						esc_html( number_format_i18n( count( $reliovora_passed ) ) )
					);
					?>
				</h3>
				<table class="sdr-table sdr-table--compact">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Check', 'reliovora-site-diagnostic' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Result', 'reliovora-site-diagnostic' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $reliovora_passed as $reliovora_result ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $reliovora_labels[ $reliovora_result['check_id'] ] ?? $reliovora_result['check_id'] ); ?></th>
								<td><?php echo esc_html( '' !== $reliovora_result['message'] ? $reliovora_result['message'] : $reliovora_result['title'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<?php if ( $reliovora_unchecked ) : ?>
				<h3 class="sdr-subhead"><?php esc_html_e( 'Not evaluated', 'reliovora-site-diagnostic' ); ?></h3>
				<p class="sdr-fine"><?php esc_html_e( 'These checks did not produce a result and are excluded from the score.', 'reliovora-site-diagnostic' ); ?></p>
				<table class="sdr-table sdr-table--compact">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Check', 'reliovora-site-diagnostic' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'reliovora-site-diagnostic' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Reason', 'reliovora-site-diagnostic' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $reliovora_unchecked as $reliovora_result ) : ?>
							<tr>
								<th scope="row"><?php echo esc_html( $reliovora_labels[ $reliovora_result['check_id'] ] ?? $reliovora_result['check_id'] ); ?></th>
								<td><?php echo esc_html( 'error' === $reliovora_result['status'] ? __( 'Check failed', 'reliovora-site-diagnostic' ) : __( 'Skipped', 'reliovora-site-diagnostic' ) ); ?></td>
								<td><?php echo esc_html( '' !== $reliovora_result['message'] ? $reliovora_result['message'] : $reliovora_result['title'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>

	<?php if ( ! empty( $reliovora_meta['environment'] ) ) : ?>
		<section class="sdr-block" id="sdr-environment" aria-labelledby="sdr-environment-title">
			<h2 id="sdr-environment-title"><?php esc_html_e( 'Environment at scan time', 'reliovora-site-diagnostic' ); ?></h2>
			<?php echo View::data( $reliovora_meta['environment'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in View::data(). ?>
		</section>
	<?php endif; ?>

	<footer class="sdr__footer">
		<p>
			<?php
			printf(
				/* translators: 1: Plugin version, 2: Scan reference, 3: Date and time. */
				esc_html__( 'Generated by Reliovora Site Diagnostic %1$s from scan #%2$s on %3$s.', 'reliovora-site-diagnostic' ),
				esc_html( $reliovora_meta['plugin_version'] ),
				esc_html( number_format_i18n( $reliovora_meta['scan_id'] ) ),
				esc_html( View::datetime( $reliovora_meta['generated_at'] ) )
			);
			?>
		</p>
		<p><?php echo esc_html( $reliovora_summary['disclaimer'] ); ?></p>
	</footer>
</article>
