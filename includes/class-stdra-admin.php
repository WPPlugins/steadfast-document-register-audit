<?php
/**
 * Admin screens: audit report and changelog.
 *
 * Access is restricted to manage_options: the report exposes the full
 * document library and offers a CSV export of it.
 *
 * @package SteadfastDocumentRegisterAudit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the admin page and renders the report.
 */
class STDRA_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var STDRA_Admin|null
	 */
	private static $instance = null;

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Get the singleton instance.
	 *
	 * @return STDRA_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything up.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_stdra_export_csv', array( $this, 'export_csv' ) );
	}

	/**
	 * Add the page under the Media menu.
	 */
	public function register_menu() {
		$this->page_hook = add_media_page(
			__( 'Steadfast Document Register Audit', 'steadfast-document-register-audit' ),
			__( 'Document Audit', 'steadfast-document-register-audit' ),
			'manage_options',
			'steadfast-document-register-audit',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Load plugin CSS only on this page.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->page_hook ) {
			return;
		}
		wp_enqueue_style(
			'stdra-admin',
			plugins_url( 'assets/css/admin.css', STDRA_PLUGIN_FILE ),
			array(),
			STDRA_VERSION
		);
	}

	/**
	 * Render the page shell with tabs.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to view this page.', 'steadfast-document-register-audit' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'report';
		if ( ! in_array( $tab, array( 'report', 'changelog' ), true ) ) {
			$tab = 'report';
		}

		$audit = ( 'report' === $tab ) ? STDRA_Scanner::run() : null;
		?>
		<div class="wrap stdra-wrap">
			<div class="stdra-header">
				<h1>
					<?php esc_html_e( 'Steadfast Document Register Audit', 'steadfast-document-register-audit' ); ?>
					<span class="stdra-version">v<?php echo esc_html( STDRA_VERSION ); ?></span>
				</h1>
				<p class="stdra-subtitle"><?php esc_html_e( 'Find duplicate and outdated documents in your media library, and documents no page links to. Read-only: nothing is deleted for you.', 'steadfast-document-register-audit' ); ?></p>
				<?php if ( $audit ) : ?>
					<?php $this->render_stats( $audit ); ?>
				<?php endif; ?>
			</div>

			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'upload.php?page=steadfast-document-register-audit&tab=report' ) ); ?>" class="nav-tab<?php echo 'report' === $tab ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Audit report', 'steadfast-document-register-audit' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'upload.php?page=steadfast-document-register-audit&tab=changelog' ) ); ?>" class="nav-tab<?php echo 'changelog' === $tab ? ' nav-tab-active' : ''; ?>"><?php esc_html_e( 'Changelog', 'steadfast-document-register-audit' ); ?></a>
			</nav>

			<?php
			if ( 'changelog' === $tab ) {
				$this->render_changelog();
			} else {
				$this->render_report( $audit );
			}
			?>
			<p class="stdra-footer-version">
				<?php
				/* translators: %s: plugin version */
				echo esc_html( sprintf( __( 'Steadfast Document Register Audit version %s', 'steadfast-document-register-audit' ), STDRA_VERSION ) );
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Key-number cards in the header.
	 *
	 * @param array $audit Audit result.
	 */
	private function render_stats( $audit ) {
		$old_versions = 0;
		foreach ( $audit['groups'] as $group ) {
			$old_versions += count( $group['documents'] ) - 1;
		}
		?>
		<div class="stdra-stats">
			<div class="stdra-stat">
				<span class="stdra-stat-value"><?php echo esc_html( number_format_i18n( $audit['stats']['count'] ) ); ?></span>
				<span class="stdra-stat-label"><?php esc_html_e( 'Documents', 'steadfast-document-register-audit' ); ?></span>
			</div>
			<div class="stdra-stat<?php echo $old_versions ? ' stdra-stat--warn' : ''; ?>">
				<span class="stdra-stat-value"><?php echo esc_html( number_format_i18n( $old_versions ) ); ?></span>
				<span class="stdra-stat-label"><?php esc_html_e( 'Likely old versions', 'steadfast-document-register-audit' ); ?></span>
			</div>
			<div class="stdra-stat<?php echo $audit['unreferenced'] ? ' stdra-stat--alert' : ''; ?>">
				<span class="stdra-stat-value"><?php echo esc_html( number_format_i18n( count( $audit['unreferenced'] ) ) ); ?></span>
				<span class="stdra-stat-label"><?php esc_html_e( 'Not linked from any page', 'steadfast-document-register-audit' ); ?></span>
			</div>
			<div class="stdra-stat">
				<span class="stdra-stat-value"><?php echo esc_html( size_format( $audit['stats']['size'] ) ); ?></span>
				<span class="stdra-stat-label"><?php esc_html_e( 'Total size', 'steadfast-document-register-audit' ); ?></span>
			</div>
		</div>
		<?php
	}

	/**
	 * The audit report tab.
	 *
	 * @param array $audit Audit result.
	 */
	private function render_report( $audit ) {
		if ( 0 === $audit['stats']['count'] ) {
			?>
			<div class="stdra-card stdra-empty">
				<p><strong><?php esc_html_e( 'No documents found', 'steadfast-document-register-audit' ); ?></strong></p>
				<p><?php esc_html_e( 'Your media library has no PDF, Office or OpenDocument files yet. Upload some documents and run the audit again.', 'steadfast-document-register-audit' ); ?></p>
			</div>
			<?php
			return;
		}
		?>
		<div class="stdra-actions">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="stdra_export_csv">
				<?php wp_nonce_field( 'stdra_export_csv' ); ?>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Export CSV report', 'steadfast-document-register-audit' ); ?></button>
			</form>
		</div>

		<?php if ( $audit['stats']['truncated'] ) : ?>
			<div class="notice notice-warning"><p>
				<?php
				/* translators: %s: maximum number of documents scanned */
				echo esc_html( sprintf( __( 'Your library is large: only the newest %s documents were scanned.', 'steadfast-document-register-audit' ), number_format_i18n( STDRA_Scanner::MAX_SCAN ) ) );
				?>
			</p></div>
		<?php endif; ?>

		<?php $this->render_groups( $audit['groups'] ); ?>
		<?php $this->render_unreferenced( $audit['unreferenced'] ); ?>
		<?php $this->render_breakdown( $audit['stats'] ); ?>
		<?php
	}

	/**
	 * Likely duplicate / old-version groups (highest severity first).
	 *
	 * @param array $groups Duplicate groups.
	 */
	private function render_groups( $groups ) {
		?>
		<div class="stdra-card">
			<h2><?php esc_html_e( 'Likely duplicates and old versions', 'steadfast-document-register-audit' ); ?></h2>
			<p class="stdra-card-intro"><?php esc_html_e( 'These files look like versions of the same document. The newest upload is marked as the likely current version — check the others, and consider removing or archiving them so visitors never download an outdated copy.', 'steadfast-document-register-audit' ); ?></p>
			<?php if ( ! $groups ) : ?>
				<p class="stdra-empty"><?php esc_html_e( 'All clear — no likely duplicates or old versions found.', 'steadfast-document-register-audit' ); ?></p>
			<?php else : ?>
				<?php foreach ( $groups as $group ) : ?>
					<h3>
						<?php echo esc_html( $group['core_name'] ); ?>
						<span class="stdra-badge stdra-badge--repeat">
							<?php
							/* translators: %d: number of files in the group */
							echo esc_html( sprintf( __( '%d files', 'steadfast-document-register-audit' ), count( $group['documents'] ) ) );
							?>
						</span>
					</h3>
					<div class="stdra-table-wrap">
					<table class="widefat striped stdra-table">
						<thead><tr>
							<th><?php esc_html_e( 'File', 'steadfast-document-register-audit' ); ?></th>
							<th><?php esc_html_e( 'Uploaded', 'steadfast-document-register-audit' ); ?></th>
							<th><?php esc_html_e( 'Size', 'steadfast-document-register-audit' ); ?></th>
							<th><?php esc_html_e( 'Linked from a page', 'steadfast-document-register-audit' ); ?></th>
							<th><?php esc_html_e( 'Assessment', 'steadfast-document-register-audit' ); ?></th>
						</tr></thead>
						<tbody>
						<?php foreach ( $group['documents'] as $doc ) : ?>
							<tr<?php echo $doc['is_newest'] ? '' : ' class="stdra-row-overdue"'; ?>>
								<td>
									<a href="<?php echo esc_url( get_edit_post_link( $doc['id'] ) ); ?>"><?php echo esc_html( $doc['filename'] ); ?></a>
									<br><span class="stdra-muted"><?php echo esc_html( $doc['title'] ); ?></span>
								</td>
								<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $doc['uploaded'] ) ); ?></td>
								<td><?php echo esc_html( size_format( $doc['size'] ) ); ?></td>
								<td><?php echo $doc['referenced'] ? esc_html__( 'Yes', 'steadfast-document-register-audit' ) : esc_html__( 'No', 'steadfast-document-register-audit' ); ?></td>
								<td>
									<?php if ( $doc['is_newest'] ) : ?>
										<span class="stdra-badge stdra-badge--member"><?php esc_html_e( 'Likely current', 'steadfast-document-register-audit' ); ?></span>
									<?php elseif ( $doc['exact_duplicate'] ) : ?>
										<span class="stdra-badge stdra-badge--overdue"><?php esc_html_e( 'Likely duplicate', 'steadfast-document-register-audit' ); ?></span>
									<?php else : ?>
										<span class="stdra-badge stdra-badge--repeat"><?php esc_html_e( 'Likely old version', 'steadfast-document-register-audit' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Documents not linked from any content.
	 *
	 * @param array $unreferenced Unreferenced documents.
	 */
	private function render_unreferenced( $unreferenced ) {
		$shown = array_slice( $unreferenced, 0, 100 );
		?>
		<div class="stdra-card">
			<h2><?php esc_html_e( 'Documents not linked from any page', 'steadfast-document-register-audit' ); ?></h2>
			<p class="stdra-card-intro"><?php esc_html_e( 'No post or page links to these files, so visitors cannot reach them through your site. They may be leftovers from deleted pages, or documents that were uploaded but never published. Review each one: link it where it belongs, or remove it.', 'steadfast-document-register-audit' ); ?></p>
			<?php if ( ! $unreferenced ) : ?>
				<p class="stdra-empty"><?php esc_html_e( 'All clear — every document is linked from somewhere.', 'steadfast-document-register-audit' ); ?></p>
			<?php else : ?>
				<div class="stdra-table-wrap">
				<table class="widefat striped stdra-table">
					<thead><tr>
						<th><?php esc_html_e( 'File', 'steadfast-document-register-audit' ); ?></th>
						<th><?php esc_html_e( 'Uploaded', 'steadfast-document-register-audit' ); ?></th>
						<th><?php esc_html_e( 'Size', 'steadfast-document-register-audit' ); ?></th>
						<th><?php esc_html_e( 'Suggested action', 'steadfast-document-register-audit' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $shown as $doc ) : ?>
						<tr>
							<td>
								<a href="<?php echo esc_url( get_edit_post_link( $doc['id'] ) ); ?>"><?php echo esc_html( $doc['filename'] ); ?></a>
								<br><span class="stdra-muted"><?php echo esc_html( $doc['title'] ); ?></span>
							</td>
							<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $doc['uploaded'] ) ); ?></td>
							<td><?php echo esc_html( size_format( $doc['size'] ) ); ?></td>
							<td><span class="stdra-badge stdra-badge--waiting"><?php esc_html_e( 'Review: link or remove', 'steadfast-document-register-audit' ); ?></span></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				</div>
				<?php if ( count( $unreferenced ) > count( $shown ) ) : ?>
					<p class="stdra-table-note">
						<?php
						/* translators: 1: number shown, 2: total number */
						echo esc_html( sprintf( __( 'Showing the newest %1$s of %2$s unreferenced documents. Export the CSV for the full list.', 'steadfast-document-register-audit' ), number_format_i18n( count( $shown ) ), number_format_i18n( count( $unreferenced ) ) ) );
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Breakdown by type and year.
	 *
	 * @param array $stats Aggregate stats.
	 */
	private function render_breakdown( $stats ) {
		?>
		<div class="stdra-card">
			<h2><?php esc_html_e( 'Library breakdown', 'steadfast-document-register-audit' ); ?></h2>
			<p class="stdra-card-intro"><?php esc_html_e( 'What your document library is made of. A long tail of old years usually means policies and forms nobody has reviewed in a while.', 'steadfast-document-register-audit' ); ?></p>
			<div class="stdra-table-wrap">
			<table class="widefat striped stdra-table">
				<thead><tr>
					<th><?php esc_html_e( 'File type', 'steadfast-document-register-audit' ); ?></th>
					<th><?php esc_html_e( 'Documents', 'steadfast-document-register-audit' ); ?></th>
					<th><?php esc_html_e( 'Upload year', 'steadfast-document-register-audit' ); ?></th>
					<th><?php esc_html_e( 'Documents', 'steadfast-document-register-audit' ); ?></th>
				</tr></thead>
				<tbody>
				<?php
				$types = array_keys( $stats['by_type'] );
				$years = array_keys( $stats['by_year'] );
				$rows  = max( count( $types ), count( $years ) );
				for ( $i = 0; $i < $rows; $i++ ) :
					?>
					<tr>
						<td><?php echo isset( $types[ $i ] ) ? esc_html( $types[ $i ] ) : ''; ?></td>
						<td><?php echo isset( $types[ $i ] ) ? esc_html( number_format_i18n( $stats['by_type'][ $types[ $i ] ] ) ) : ''; ?></td>
						<td><?php echo isset( $years[ $i ] ) ? esc_html( (string) $years[ $i ] ) : ''; ?></td>
						<td><?php echo isset( $years[ $i ] ) ? esc_html( number_format_i18n( $stats['by_year'][ $years[ $i ] ] ) ) : ''; ?></td>
					</tr>
				<?php endfor; ?>
				</tbody>
			</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Changelog tab.
	 */
	private function render_changelog() {
		?>
		<div class="stdra-card">
			<h2>
				<?php esc_html_e( 'Changelog', 'steadfast-document-register-audit' ); ?>
				<span class="stdra-badge stdra-badge--current">
					<?php
					/* translators: %s: plugin version */
					echo esc_html( sprintf( __( 'Current version %s', 'steadfast-document-register-audit' ), STDRA_VERSION ) );
					?>
				</span>
			</h2>
			<?php foreach ( STDRA_Changelog::releases() as $release ) : ?>
				<div class="stdra-release">
					<h3>
						<?php echo esc_html( $release['version'] ); ?>
						<span class="stdra-release-date"><?php echo esc_html( $release['date'] ); ?></span>
						<?php if ( $release['version'] === STDRA_VERSION ) : ?>
							<span class="stdra-badge stdra-badge--member"><?php esc_html_e( 'Installed', 'steadfast-document-register-audit' ); ?></span>
						<?php endif; ?>
					</h3>
					<ul class="stdra-changelog-list">
						<?php foreach ( $release['items'] as $item ) : ?>
							<li><?php echo esc_html( $item ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<div class="stdra-card stdra-card--upcoming">
			<h2><?php esc_html_e( 'Coming soon', 'steadfast-document-register-audit' ); ?></h2>
			<p class="stdra-card-intro"><?php esc_html_e( 'Planned features for the document register. This audit is the first step: knowing what you have.', 'steadfast-document-register-audit' ); ?></p>
			<ul class="stdra-upcoming-list">
				<?php foreach ( STDRA_Changelog::upcoming() as $feature ) : ?>
					<li>
						<span class="stdra-upcoming-title"><?php echo esc_html( $feature['title'] ); ?></span>
						<span class="stdra-badge stdra-badge--planned"><?php esc_html_e( 'Planned', 'steadfast-document-register-audit' ); ?></span>
						<br><span class="stdra-muted"><?php echo esc_html( $feature['description'] ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
		<?php
	}

	/**
	 * CSV export (admin-post handler).
	 */
	public function export_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export this report.', 'steadfast-document-register-audit' ) );
		}
		check_admin_referer( 'stdra_export_csv' );

		$audit = STDRA_Scanner::run();

		// Index findings by attachment ID.
		$findings = array();
		foreach ( $audit['groups'] as $group ) {
			foreach ( $group['documents'] as $doc ) {
				if ( $doc['is_newest'] ) {
					$findings[ $doc['id'] ] = 'likely_current';
				} elseif ( $doc['exact_duplicate'] ) {
					$findings[ $doc['id'] ] = 'likely_duplicate';
				} else {
					$findings[ $doc['id'] ] = 'likely_old_version';
				}
			}
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=steadfast-document-register-audit-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming CSV download.
		fputcsv( $out, array( 'attachment_id', 'filename', 'title', 'type', 'size_bytes', 'uploaded', 'url', 'linked_from_page', 'finding' ) );
		foreach ( $audit['documents'] as $doc ) {
			fputcsv(
				$out,
				array(
					$doc['id'],
					$doc['filename'],
					$doc['title'],
					strtoupper( $doc['ext'] ),
					$doc['size'],
					$doc['uploaded'],
					$doc['url'],
					$doc['referenced'] ? 'yes' : 'no',
					isset( $findings[ $doc['id'] ] ) ? $findings[ $doc['id'] ] : '',
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Streaming CSV download.
		exit;
	}
}
