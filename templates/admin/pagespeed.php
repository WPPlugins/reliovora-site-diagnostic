<?php
/**
 * Page Speed screen: per-page analysis and browser field data.
 *
 * @package ReliovoraSiteDiagnostic
 *
 * @var array<string,mixed> $vars Provided by PageSpeedPage::render().
 */

use ReliovoraSiteDiagnostic\Admin\Actions;
use ReliovoraSiteDiagnostic\Admin\Notices;
use ReliovoraSiteDiagnostic\Diagnostics\Severity;
use ReliovoraSiteDiagnostic\Performance\Vitals;

defined( 'ABSPATH' ) || exit;

$reliovora_analysis = $vars['analysis'];

/**
 * Renders one field-data table.
 *
 * @param array<string,array<string,mixed>> $summary Summary per metric.
 * @param string                            $caption Caption.
 * @return void
 */
$reliovora_field_table = static function ( array $summary, string $caption ): void {
	?>
	<table class="widefat striped reliovora-vitals">
		<caption><?php echo esc_html( $caption ); ?></caption>
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Metric', 'reliovora-site-diagnostic' ); ?></th>
				<th scope="col"><?php esc_html_e( '75th percentile', 'reliovora-site-diagnostic' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Rating', 'reliovora-site-diagnostic' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Samples', 'reliovora-site-diagnostic' ); ?></th>
				<th scope="col"><?php esc_html_e( 'What it means', 'reliovora-site-diagnostic' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( Vitals::METRICS as $metric ) : ?>
				<?php $reliovora_row = $summary[ $metric ] ?? array( 'p75' => null, 'samples' => 0, 'rating' => '' ); ?>
				<tr>
					<th scope="row"><?php echo esc_html( Vitals::label( $metric ) ); ?> <code><?php echo esc_html( strtoupper( $metric ) ); ?></code></th>
					<td><strong><?php echo esc_html( Vitals::format( $metric, null === $reliovora_row['p75'] ? null : (float) $reliovora_row['p75'] ) ); ?></strong></td>
					<td>
						<?php if ( '' !== $reliovora_row['rating'] ) : ?>
							<span class="reliovora-rating reliovora-rating--<?php echo esc_attr( $reliovora_row['rating'] ); ?>"><?php echo esc_html( Vitals::rating_label( $reliovora_row['rating'] ) ); ?></span>
						<?php else : ?>
							&mdash;
						<?php endif; ?>
					</td>
					<td><?php echo esc_html( number_format_i18n( (int) $reliovora_row['samples'] ) ); ?></td>
					<td class="reliovora-vitals__note"><?php echo esc_html( Vitals::description( $metric ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
};
?>
<div class="wrap reliovora reliovora-pagespeed">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Page Speed', 'reliovora-site-diagnostic' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=reliovora-site-diagnostic' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Dashboard', 'reliovora-site-diagnostic' ); ?></a>
	<hr class="wp-header-end">

	<?php Notices::render(); ?>

	<div class="reliovora-scope" role="note">
		<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
		<p>
			<strong><?php esc_html_e( 'Two different things on this screen:', 'reliovora-site-diagnostic' ); ?></strong>
			<?php esc_html_e( 'The analysis below is made on the server — it fetches the page as an anonymous visitor and explains the work the page gives a browser, which is what you can actually fix. The Core Web Vitals section reports LCP, INP and CLS as measured in real visitors’ browsers, which is the only way those metrics can be known. Server-side numbers here are never presented as page-load times.', 'reliovora-site-diagnostic' ); ?>
		</p>
	</div>

	<?php if ( $vars['rejected'] ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'That URL is not part of this site, so it was not requested. Reliovora only analyses pages on this domain.', 'reliovora-site-diagnostic' ); ?></p></div>
	<?php endif; ?>

	<section class="reliovora-panel reliovora-analyzer" aria-labelledby="reliovora-analyzer-title">
		<h2 id="reliovora-analyzer-title"><?php esc_html_e( 'Analyse a page', 'reliovora-site-diagnostic' ); ?></h2>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="reliovora-analyzer__form">
			<input type="hidden" name="page" value="reliovora-site-diagnostic-pagespeed">
			<label for="reliovora-url"><?php esc_html_e( 'Page URL', 'reliovora-site-diagnostic' ); ?></label>
			<input type="url" id="reliovora-url" name="url" value="<?php echo esc_attr( $vars['url'] ); ?>" class="regular-text code" list="reliovora-url-list" required>
			<datalist id="reliovora-url-list">
				<?php foreach ( $vars['candidates'] as $reliovora_candidate ) : ?>
					<option value="<?php echo esc_attr( $reliovora_candidate['url'] ); ?>"><?php echo esc_attr( $reliovora_candidate['label'] ); ?></option>
				<?php endforeach; ?>
			</datalist>
			<button type="submit" class="button button-primary" name="analyze" value="1"><?php esc_html_e( 'Analyse page', 'reliovora-site-diagnostic' ); ?></button>
		</form>
		<p class="reliovora-analyzer__quick">
			<?php esc_html_e( 'Quick picks:', 'reliovora-site-diagnostic' ); ?>
			<?php foreach ( $vars['candidates'] as $reliovora_candidate ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array( 'page' => 'reliovora-site-diagnostic-pagespeed', 'url' => $reliovora_candidate['url'], 'analyze' => 1 ), admin_url( 'admin.php' ) ) ); ?>"><?php echo esc_html( $reliovora_candidate['label'] ); ?></a>
			<?php endforeach; ?>
		</p>
		<p class="description"><?php esc_html_e( 'Each analysis makes a handful of requests to your own site: the page twice (to see whether a cache answers) and up to three of its asset files to read their caching headers. Nothing is changed.', 'reliovora-site-diagnostic' ); ?></p>
		<p>
			<a class="button" href="<?php echo esc_url( $vars['psi_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open this URL in PageSpeed Insights', 'reliovora-site-diagnostic' ); ?></a>
			<span class="description"><?php esc_html_e( 'A lab test run in Google’s own browser, plus Chrome field data where Google has enough of it. Reliovora sends your URLs nowhere — the link just opens the tool.', 'reliovora-site-diagnostic' ); ?></span>
		</p>
	</section>

	<?php if ( $reliovora_analysis && empty( $reliovora_analysis['ok'] ) ) : ?>
		<div class="notice notice-error inline">
			<p>
				<?php
				printf(
					/* translators: 1: URL, 2: Error message. */
					esc_html__( '%1$s could not be analysed: %2$s', 'reliovora-site-diagnostic' ),
					esc_html( (string) $reliovora_analysis['url'] ),
					esc_html( (string) $reliovora_analysis['error'] )
				);
				?>
			</p>
		</div>
	<?php elseif ( $reliovora_analysis ) : ?>
		<?php $reliovora_totals = $reliovora_analysis['totals']; ?>
		<section class="reliovora-panel" aria-labelledby="reliovora-measured-title">
			<h2 id="reliovora-measured-title"><?php esc_html_e( 'What the server sends', 'reliovora-site-diagnostic' ); ?></h2>
			<p class="reliovora-analyzer__target"><code><?php echo esc_html( (string) $reliovora_analysis['url'] ); ?></code></p>
			<ul class="reliovora-metrics">
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_analysis['timing']['first_ms'] ) ); ?> ms</span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'Server response (first)', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_analysis['timing']['repeat_ms'] ) ); ?> ms</span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'Server response (repeat)', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( size_format( (int) $reliovora_totals['total_bytes'], 1 ) ); ?></span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'HTML + local assets', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_totals['requests'] ) ); ?></span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'Referenced files', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( size_format( (int) $reliovora_totals['js_bytes'], 1 ) ); ?></span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'JavaScript', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( size_format( (int) $reliovora_totals['css_bytes'], 1 ) ); ?></span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'CSS', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( size_format( (int) $reliovora_totals['image_bytes'], 1 ) ); ?></span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'Images', 'reliovora-site-diagnostic' ); ?></span>
				</li>
				<li>
					<span class="reliovora-metrics__num"><?php echo esc_html( number_format_i18n( (int) $reliovora_totals['blocking_js'] + (int) $reliovora_totals['blocking_css'] ) ); ?></span>
					<span class="reliovora-metrics__label"><?php esc_html_e( 'Render-blocking files', 'reliovora-site-diagnostic' ); ?></span>
				</li>
			</ul>
			<p class="description">
				<?php
				echo $reliovora_analysis['timing']['cache_hit']['cached']
					? esc_html__( 'A cache answered this request:', 'reliovora-site-diagnostic' ) . ' ' . esc_html( implode( ' · ', $reliovora_analysis['timing']['cache_hit']['signals'] ) )
					: esc_html__( 'No cache indicators were present in the response headers.', 'reliovora-site-diagnostic' );
				?>
				<?php esc_html_e( 'Asset sizes are on-disk sizes of local files before compression; third-party files are never requested, so their weight is unknown.', 'reliovora-site-diagnostic' ); ?>
			</p>
			<p>
				<a class="button" href="<?php echo esc_url( $vars['psi_url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open this page in PageSpeed Insights', 'reliovora-site-diagnostic' ); ?></a>
				<span class="description"><?php esc_html_e( 'A lab test in Google’s own browser. Reliovora does not send your URLs anywhere — the link only opens the tool.', 'reliovora-site-diagnostic' ); ?></span>
			</p>
		</section>

		<section class="reliovora-panel" aria-labelledby="reliovora-causes-title">
			<h2 id="reliovora-causes-title"><?php esc_html_e( 'What is making this page slow', 'reliovora-site-diagnostic' ); ?></h2>
			<?php if ( ! $reliovora_analysis['issues'] ) : ?>
				<p><?php esc_html_e( 'Nothing stood out. The page is served reasonably quickly, its assets are not unusually heavy and nothing obvious blocks rendering. Field data from real visitors is still the final word.', 'reliovora-site-diagnostic' ); ?></p>
			<?php else : ?>
				<ol class="reliovora-causes">
					<?php foreach ( $reliovora_analysis['issues'] as $reliovora_issue ) : ?>
						<li class="reliovora-cause reliovora-sev--<?php echo esc_attr( $reliovora_issue['severity'] ); ?>">
							<div class="reliovora-cause__head">
								<span class="reliovora-badge reliovora-sev--<?php echo esc_attr( $reliovora_issue['severity'] ); ?>"><?php echo esc_html( Severity::label( $reliovora_issue['severity'] ) ); ?></span>
								<h3><?php echo esc_html( $reliovora_issue['title'] ); ?></h3>
								<span class="reliovora-affects">
									<?php
									printf(
										/* translators: %s: Metric names such as "LCP / INP". */
										esc_html__( 'usually affects %s', 'reliovora-site-diagnostic' ),
										esc_html( $reliovora_issue['affects'] )
									);
									?>
								</span>
							</div>
							<p><strong><?php esc_html_e( 'Measured:', 'reliovora-site-diagnostic' ); ?></strong> <?php echo esc_html( $reliovora_issue['evidence'] ); ?></p>
							<p><strong><?php esc_html_e( 'How to improve it:', 'reliovora-site-diagnostic' ); ?></strong> <?php echo esc_html( $reliovora_issue['fix'] ); ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</section>

		<?php
		$reliovora_heaviest = array(
			__( 'Scripts', 'reliovora-site-diagnostic' ) => $reliovora_analysis['profile']['largest_scripts'],
			__( 'Stylesheets', 'reliovora-site-diagnostic' ) => $reliovora_analysis['profile']['largest_styles'],
			__( 'Images', 'reliovora-site-diagnostic' ) => $reliovora_analysis['profile']['largest_images'],
		);
		?>
		<section class="reliovora-panel" aria-labelledby="reliovora-heaviest-title">
			<h2 id="reliovora-heaviest-title"><?php esc_html_e( 'Heaviest files on the page', 'reliovora-site-diagnostic' ); ?></h2>
			<?php foreach ( $reliovora_heaviest as $reliovora_label => $reliovora_assets ) : ?>
				<?php if ( ! $reliovora_assets ) { continue; } ?>
				<h3><?php echo esc_html( (string) $reliovora_label ); ?></h3>
				<div class="reliovora-table-scroll">
					<table class="widefat striped">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'File', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Size on disk', 'reliovora-site-diagnostic' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $reliovora_assets as $reliovora_asset ) : ?>
								<tr>
									<td><code><?php echo esc_html( wp_basename( (string) wp_parse_url( (string) $reliovora_asset['url'], PHP_URL_PATH ) ) ); ?></code></td>
									<td><?php echo esc_html( size_format( (int) $reliovora_asset['bytes'], 1 ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endforeach; ?>
			<?php if ( $reliovora_analysis['profile']['third_party'] ) : ?>
				<h3><?php esc_html_e( 'Third-party domains referenced', 'reliovora-site-diagnostic' ); ?></h3>
				<ul class="reliovora-hosts">
					<?php foreach ( $reliovora_analysis['profile']['third_party'] as $reliovora_host => $reliovora_count ) : ?>
						<li>
							<code><?php echo esc_html( (string) $reliovora_host ); ?></code>
							<?php
							printf(
								/* translators: %s: Number of files. */
								esc_html( _n( '%s file', '%s files', (int) $reliovora_count, 'reliovora-site-diagnostic' ) ),
								esc_html( number_format_i18n( (int) $reliovora_count ) )
							);
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<section class="reliovora-panel" aria-labelledby="reliovora-vitals-title">
		<h2 id="reliovora-vitals-title"><?php esc_html_e( 'Core Web Vitals from real visitors', 'reliovora-site-diagnostic' ); ?></h2>
		<p class="description"><?php echo esc_html( Vitals::scope_note() ); ?></p>

		<?php if ( ! $vars['field_enabled'] ) : ?>
			<p>
				<?php esc_html_e( 'Field data collection is off. When you switch it on, Reliovora adds a small first-party script to public pages that reads the browser’s own performance entries and sends them back to this site. No third-party service is involved, nothing is stored in the visitor’s browser, and no visitor identifier, IP address or user agent is kept — only the page path, a device class, the metric and its value.', 'reliovora-site-diagnostic' ); ?>
			</p>
			<p><?php esc_html_e( 'It is off by default because it adds a script to the public site: enabling it is your decision, not the plugin’s.', 'reliovora-site-diagnostic' ); ?></p>
		<?php else : ?>
			<?php if ( $reliovora_analysis && ! empty( $reliovora_analysis['ok'] ) ) : ?>
				<?php
				$reliovora_field_table(
					(array) $vars['field_page'],
					sprintf(
						/* translators: 1: Page path, 2: Number of days. */
						__( 'This page (%1$s), last %2$s days', 'reliovora-site-diagnostic' ),
						(string) $reliovora_analysis['path'],
						number_format_i18n( (int) $vars['field_days'] )
					)
				);
				?>
			<?php endif; ?>
			<?php
			$reliovora_field_table(
				(array) $vars['field_site'],
				sprintf(
					/* translators: %s: Number of days. */
					__( 'Whole site, last %s days', 'reliovora-site-diagnostic' ),
					number_format_i18n( (int) $vars['field_days'] )
				)
			);
			?>
			<div class="reliovora-vitals__split">
				<?php
				$reliovora_field_table( (array) $vars['field_mobile'], __( 'Mobile viewports', 'reliovora-site-diagnostic' ) );
				$reliovora_field_table( (array) $vars['field_desktop'], __( 'Desktop viewports', 'reliovora-site-diagnostic' ) );
				?>
			</div>

			<?php if ( $vars['field_paths'] ) : ?>
				<h3><?php esc_html_e( 'Pages with field data', 'reliovora-site-diagnostic' ); ?></h3>
				<div class="reliovora-table-scroll">
					<table class="widefat striped">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Path', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Samples', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Last report', 'reliovora-site-diagnostic' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Analyse', 'reliovora-site-diagnostic' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $vars['field_paths'] as $reliovora_row ) : ?>
								<tr>
									<th scope="row"><code><?php echo esc_html( $reliovora_row['path'] ); ?></code></th>
									<td><?php echo esc_html( number_format_i18n( (int) $reliovora_row['samples'] ) ); ?></td>
									<td><?php echo esc_html( \ReliovoraSiteDiagnostic\Admin\View::ago( $reliovora_row['last'] ) ); ?></td>
									<td><a href="<?php echo esc_url( add_query_arg( array( 'page' => 'reliovora-site-diagnostic-pagespeed', 'url' => home_url( $reliovora_row['path'] ), 'analyze' => 1 ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Analyse this page', 'reliovora-site-diagnostic' ); ?></a></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p><?php esc_html_e( 'No samples yet. Data appears once logged-out visitors have loaded pages — administrators are deliberately excluded, because their pages carry the admin bar and are rarely cached.', 'reliovora-site-diagnostic' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>

		<?php if ( $vars['can_manage'] ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="reliovora-vitals__settings">
				<input type="hidden" name="action" value="<?php echo esc_attr( Actions::SETTINGS ); ?>">
				<?php wp_nonce_field( Actions::SETTINGS ); ?>
				<h3><?php esc_html_e( 'Field data settings', 'reliovora-site-diagnostic' ); ?></h3>
				<p>
					<label>
						<input type="checkbox" name="web_vitals" value="1" <?php checked( (bool) $vars['field_enabled'] ); ?>>
						<?php esc_html_e( 'Collect Core Web Vitals from visitors’ browsers (adds one small script to public pages)', 'reliovora-site-diagnostic' ); ?>
					</label>
				</p>
				<p>
					<label for="reliovora-sampling"><?php esc_html_e( 'Sample percentage of page views', 'reliovora-site-diagnostic' ); ?></label>
					<input type="number" id="reliovora-sampling" name="web_vitals_sampling" min="1" max="100" value="<?php echo esc_attr( (string) $vars['sampling'] ); ?>" class="small-text">
					<span class="description"><?php esc_html_e( 'Lower this on a busy site; 100% is fine for most.', 'reliovora-site-diagnostic' ); ?></span>
				</p>
				<p>
					<label for="reliovora-days"><?php esc_html_e( 'Keep samples for (days)', 'reliovora-site-diagnostic' ); ?></label>
					<input type="number" id="reliovora-days" name="web_vitals_days" min="1" max="365" value="<?php echo esc_attr( (string) $vars['field_days'] ); ?>" class="small-text">
					<span class="description">
						<?php
						printf(
							/* translators: %s: Number of samples. */
							esc_html__( 'Older samples are deleted automatically. Stored now: %s.', 'reliovora-site-diagnostic' ),
							esc_html( number_format_i18n( (int) $vars['field_total'] ) )
						);
						?>
					</span>
				</p>
				<p>
					<label>
						<input type="checkbox" name="clear_field_data" value="1">
						<?php esc_html_e( 'Also delete all collected field data now', 'reliovora-site-diagnostic' ); ?>
					</label>
				</p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'reliovora-site-diagnostic' ); ?></button></p>
			</form>
		<?php endif; ?>
	</section>
</div>
