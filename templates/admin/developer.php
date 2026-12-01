<?php
/**
 * Developer screen: system information and the exportable diagnostic report.
 *
 * @package ReliovoraSiteDiagnostic
 *
 * @var array<string,mixed> $vars Provided by DeveloperPage::render().
 */

use ReliovoraSiteDiagnostic\Admin\Notices;

defined( 'ABSPATH' ) || exit;

/**
 * Formats one value for display.
 *
 * @param mixed $reliovora_value Value.
 * @return string
 */
$reliovora_format = static function ( $reliovora_value ): string {
	if ( is_bool( $reliovora_value ) ) {
		return $reliovora_value ? esc_html__( 'Yes', 'reliovora-site-diagnostic' ) : esc_html__( 'No', 'reliovora-site-diagnostic' );
	}
	if ( null === $reliovora_value || '' === $reliovora_value ) {
		return '&mdash;';
	}
	if ( is_array( $reliovora_value ) ) {
		return esc_html( implode( ', ', array_map( 'strval', $reliovora_value ) ) );
	}
	return esc_html( (string) $reliovora_value );
};
?>
<div class="wrap reliovora reliovora-developer">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Developer', 'reliovora-site-diagnostic' ); ?></h1>
	<a href="<?php echo esc_url( $vars['dashboard_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Dashboard', 'reliovora-site-diagnostic' ); ?></a>
	<a href="<?php echo esc_url( $vars['pagespeed_url'] ); ?>" class="page-title-action"><?php esc_html_e( 'Page Speed', 'reliovora-site-diagnostic' ); ?></a>
	<hr class="wp-header-end">

	<?php Notices::render(); ?>

	<div class="reliovora-scope" role="note">
		<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
		<p>
			<strong><?php esc_html_e( 'For whoever maintains this site:', 'reliovora-site-diagnostic' ); ?></strong>
			<?php esc_html_e( 'Everything below is read from this install, live, at page load. Authentication keys, salts and the database password are never read, and the debug log’s contents are never included — only its size and timestamp. Copy or download it as a diagnostic report to attach to a support ticket.', 'reliovora-site-diagnostic' ); ?>
		</p>
	</div>

	<section class="reliovora-panel reliovora-export" aria-labelledby="reliovora-export-title">
		<h2 id="reliovora-export-title"><?php esc_html_e( 'Exportable diagnostic report', 'reliovora-site-diagnostic' ); ?></h2>
		<p>
			<?php
			echo $vars['has_scan']
				? esc_html__( 'The report contains the system information below, plus the findings of the latest health scan that still need attention.', 'reliovora-site-diagnostic' )
				: esc_html__( 'The report contains the system information below. Run a health scan to include its findings as well.', 'reliovora-site-diagnostic' );
			?>
		</p>
		<p class="reliovora-export__actions">
			<button type="button" class="button button-primary" id="reliovora-copy-diagnostics" data-copied="<?php esc_attr_e( 'Copied', 'reliovora-site-diagnostic' ); ?>"><?php esc_html_e( 'Copy report to clipboard', 'reliovora-site-diagnostic' ); ?></button>
			<a class="button" href="<?php echo esc_url( $vars['download_md'] ); ?>"><?php esc_html_e( 'Download .md', 'reliovora-site-diagnostic' ); ?></a>
			<a class="button" href="<?php echo esc_url( $vars['download_json'] ); ?>"><?php esc_html_e( 'Download .json', 'reliovora-site-diagnostic' ); ?></a>
		</p>
		<details class="reliovora-export__preview">
			<summary><?php esc_html_e( 'Preview the report text', 'reliovora-site-diagnostic' ); ?></summary>
			<textarea id="reliovora-diagnostics" rows="18" readonly spellcheck="false" aria-label="<?php esc_attr_e( 'Diagnostic report', 'reliovora-site-diagnostic' ); ?>"><?php echo esc_textarea( $vars['markdown'] ); ?></textarea>
		</details>
	</section>

	<nav class="reliovora-jump" aria-label="<?php esc_attr_e( 'Jump to a section', 'reliovora-site-diagnostic' ); ?>">
		<?php foreach ( $vars['groups'] as $id => $reliovora_group ) : ?>
			<a href="#reliovora-info-<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $reliovora_group['label'] ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php foreach ( $vars['groups'] as $id => $reliovora_group ) : ?>
		<section class="reliovora-panel reliovora-info" id="reliovora-info-<?php echo esc_attr( $id ); ?>" aria-labelledby="reliovora-info-<?php echo esc_attr( $id ); ?>-title">
			<h2 id="reliovora-info-<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( $reliovora_group['label'] ); ?></h2>
			<?php if ( '' !== (string) $reliovora_group['note'] ) : ?>
				<p class="description"><?php echo esc_html( $reliovora_group['note'] ); ?></p>
			<?php endif; ?>

			<?php if ( $reliovora_group['fields'] ) : ?>
				<dl class="reliovora-info__fields">
					<?php foreach ( $reliovora_group['fields'] as $reliovora_label => $reliovora_value ) : ?>
						<div>
							<dt><?php echo esc_html( (string) $reliovora_label ); ?></dt>
							<dd><?php echo $reliovora_format( $reliovora_value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?></dd>
						</div>
					<?php endforeach; ?>
				</dl>
			<?php endif; ?>

			<?php if ( $reliovora_group['rows'] ) : ?>
				<?php $reliovora_columns = array_keys( (array) reset( $reliovora_group['rows'] ) ); ?>
				<div class="reliovora-table-scroll">
					<table class="widefat striped">
						<thead>
							<tr>
								<?php foreach ( $reliovora_columns as $reliovora_column ) : ?>
									<th scope="col"><?php echo esc_html( ucfirst( str_replace( array( '_', '-' ), ' ', (string) $reliovora_column ) ) ); ?></th>
								<?php endforeach; ?>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $reliovora_group['rows'] as $reliovora_row ) : ?>
								<tr>
									<?php foreach ( $reliovora_columns as $reliovora_column ) : ?>
										<td><?php echo $reliovora_format( is_array( $reliovora_row ) ? ( $reliovora_row[ $reliovora_column ] ?? null ) : null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure. ?></td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
	<?php endforeach; ?>
</div>
