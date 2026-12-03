<?php
/**
 * SPDX plugin feature composition.
 *
 * @package ProjectPress\Includes\Plugins\SPDX\Includes
 */

namespace ProjectPress\Includes\Plugins\SPDX\Includes;

use ProjectPress\Includes\Plugins\SPDX\Includes\SBOM\Generator;
use ProjectPress\Includes\Plugins\SPDX\Includes\Settings\Settings;
use ProjectPress\Includes\Plugins\SPDX\Includes\Licences\Catalogue;
use ProjectPress\Includes\Project\Composition\SBOMService;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\ProjectManager;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use WP_Error;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Includes {
	private static ?self $instance = null;
	private Generator $generator;
	private Settings $settings;
	private ProjectRepository $projects;
	private ProjectPermissions $permissions;
	private Catalogue $catalogue;

	private function __construct() {
		$this->generator = new Generator();
		$this->settings = new Settings();
		$this->projects = ProjectManager::get_instance()->repository();
		$this->permissions = new ProjectPermissions();
		$this->catalogue = new Catalogue( $this->settings );
	}

	public static function get_instance(): self {
		return self::$instance ??= new self();
	}

	public function init(): void {
		add_action( 'projectpress_project_workspace_after_tab', [ $this, 'render_workspace' ], 10, 2 );
		add_action( 'admin_post_projectpress_spdx_import', [ $this, 'handle_import' ] );
		add_action( 'admin_post_projectpress_spdx_policy_save', [ $this, 'handle_policy_save' ] );
		add_action( 'projectpress_spdx_catalogue_update', [ $this, 'scheduled_catalogue_update' ] );
		$this->schedule_catalogue_update();
	}

	public function scheduled_catalogue_update(): void {
		$result = $this->catalogue->update();
		if ( is_wp_error( $result ) ) {
			do_action( 'projectpress_spdx_catalogue_update_failed', $result );
		} else {
			do_action( 'projectpress_spdx_catalogue_updated', $result );
		}
	}

	private function schedule_catalogue_update(): void {
		if ( ! $this->settings->is_enabled() ) {
			return;
		}
		$settings = \ProjectPress\Includes\Settings\Settings::get_group( 'spdx', [] ) ?? [];
		if ( empty( $settings['catalogue_auto_update'] ) ) {
			return;
		}
		$interval = sanitize_key( (string) ( $settings['catalogue_update_interval'] ?? 'weekly' ) );
		$interval = in_array( $interval, [ 'daily', 'weekly', 'monthly' ], true ) ? $interval : 'weekly';
		$hook = 'projectpress_spdx_catalogue_update';
		if ( 'monthly' === $interval ) {
			$interval = 'weekly';
		}
		if ( ! wp_next_scheduled( $hook ) ) {
			wp_schedule_event( time() + 60, $interval, $hook );
		}
	}

	public function generator(): Generator {
		return $this->generator;
	}

	public function settings(): Settings {
		return $this->settings;
	}

	public function catalogue(): Catalogue {
		return $this->catalogue;
	}

	public function permissions(): IncludesPermissions {
		return new IncludesPermissions( $this->projects, $this->permissions );
	}

	public function summary( string $project ): array|WP_Error {
		$resolved = ProjectManager::get_instance()->resolve( $project );
		if ( is_wp_error( $resolved ) ) {
			return new WP_Error(
				'projectpress_spdx_project_not_found',
				__( 'Project not found.', 'projectpress' )
			);
		}
		if ( ! $this->permissions->can_view( $resolved ) ) {
			return new WP_Error(
				'projectpress_spdx_forbidden',
				__( 'You do not have permission to view this SPDX workspace.', 'projectpress' )
			);
		}
		$snapshot = ( new SBOMService( $this->projects, $this->permissions ) )->snapshot( $resolved->get_id() );
		$document = $this->generator->generate( $resolved, $snapshot );
		return [
			'project_id' => $resolved->get_id(),
			'enabled' => $this->settings->is_enabled(),
			'spdx_version' => 'SPDX-2.3',
			'document' => $document,
			'components' => count( $snapshot['components'] ?? [] ),
			'packages' => count( $snapshot['packages'] ?? [] ),
			'assets' => count( $snapshot['assets'] ?? [] ),
			'licences' => count( $snapshot['licences'] ?? [] ),
			'attributions' => count( $snapshot['attributions'] ?? [] ),
			'provenance' => count( $snapshot['provenance'] ?? [] ),
			'relationships' => count( $snapshot['relationships'] ?? [] ),
		];
	}

	public function render_project_workspace( $project ): void {
		$document = $this->generator->generate( $project );
		$snapshot = ( new SBOMService( $this->projects, $this->permissions ) )->snapshot( $project->get_id() );
		$stored_documents = \ProjectPress\Includes\Functions\Helpers\DBHelper::get_all( 'spdx_documents', [ 'project_id' => $project->get_id() ], '*', 'created_at DESC' );
		$validation_runs = \ProjectPress\Includes\Functions\Helpers\DBHelper::get_all( 'spdx_validation_runs', [ 'project_id' => $project->get_id() ], '*', 'created_at DESC', 20 );
		$active_tab = sanitize_key( wp_unslash( $_GET['spdx_tab'] ?? 'overview' ) );
		$tabs = [ 'overview', 'documents', 'import', 'packages', 'relationships', 'licences', 'validation', 'comparison', 'reports', 'settings' ];
		if ( ! in_array( $active_tab, $tabs, true ) ) {
			$active_tab = 'overview';
		}
		$base_url = remove_query_arg( 'spdx_tab' );
		?>
		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<i class="fa-solid fa-boxes-packing" aria-hidden="true"></i>
					</span>
					<div>
						<h2 class="h4 mb-1"><?php esc_html_e( 'Software Bill of Materials', 'projectpress' ); ?></h2>
						<p class="text-secondary mb-0"><?php esc_html_e( 'Manage SPDX 2.3 documents, licences and project composition.', 'projectpress' ); ?></p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
				<nav class="p-3 border-bottom" aria-label="<?php esc_attr_e( 'SPDX workspace sections', 'projectpress' ); ?>">
					<div class="d-flex flex-wrap gap-2">
						<?php foreach ( $tabs as $tab ) : ?>
							<a class="btn <?php echo $active_tab === $tab ? 'btn-primary' : 'btn-outline-secondary'; ?> btn-sm" href="<?php echo esc_url( add_query_arg( 'spdx_tab', $tab, $base_url ) ); ?>">
								<?php echo esc_html( ucwords( str_replace( '-', ' ', $tab ) ) ); ?>
							</a>
						<?php endforeach; ?>
					</div>
				</nav>
				<div class="p-4">
					<?php if ( 'overview' === $active_tab ) : ?>
						<div class="row g-3">
							<?php
							$metrics = [
								__( 'Components', 'projectpress' ) => count( $snapshot['components'] ?? [] ),
								__( 'Packages', 'projectpress' ) => count( $snapshot['packages'] ?? [] ),
								__( 'Files / Assets', 'projectpress' ) => count( $snapshot['assets'] ?? [] ),
								__( 'Licences', 'projectpress' ) => count( $snapshot['licences'] ?? [] ),
								__( 'Attributions', 'projectpress' ) => count( $snapshot['attributions'] ?? [] ),
								__( 'Relationships', 'projectpress' ) => count( $snapshot['relationships'] ?? [] ),
							];
							?>
							<?php foreach ( $metrics as $label => $value ) : ?>
								<div class="col-sm-6 col-xl-4">
									<div class="border rounded-3 p-3 h-100">
										<div class="text-secondary small"><?php echo esc_html( $label ); ?></div>
										<strong class="h4 mb-0"><?php echo esc_html( (string) $value ); ?></strong>
									</div>
								</div>
							<?php endforeach; ?>
						</div>
						<div class="mt-4">
							<h3 class="h5"><?php esc_html_e( 'Generated SPDX 2.3 Preview', 'projectpress' ); ?></h3>
							<textarea class="form-control font-monospace" rows="18" readonly aria-label="<?php esc_attr_e( 'SPDX 2.3 JSON preview', 'projectpress' ); ?>"><?php echo esc_textarea( wp_json_encode( $document, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ); ?></textarea>
						</div>
					<?php elseif ( 'documents' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'SPDX Documents', 'projectpress' ); ?></h3>
						<?php
						$document_id = absint( RequestHelper::get_key( 'spdx_document', 0 ) );
						$selected_document = $document_id > 0
							? \ProjectPress\Includes\Functions\Helpers\DBHelper::get_row( 'spdx_documents', [ 'id' => $document_id, 'project_id' => $project->get_id() ] )
							: null;
						?>
						<div class="table-responsive">
							<table class="table align-middle">
								<thead><tr><th><?php esc_html_e( 'Document', 'projectpress' ); ?></th><th><?php esc_html_e( 'Version', 'projectpress' ); ?></th><th><?php esc_html_e( 'Packages', 'projectpress' ); ?></th><th><?php esc_html_e( 'Relationships', 'projectpress' ); ?></th></tr></thead>
								<tbody>
									<tr><td><?php echo esc_html( (string) ( $document['name'] ?? '' ) ); ?></td><td>SPDX-2.3</td><td><?php echo esc_html( (string) count( $document['packages'] ?? [] ) ); ?></td><td><?php echo esc_html( (string) count( $document['relationships'] ?? [] ) ); ?></td></tr>
									<?php foreach ( $stored_documents as $stored_document ) : ?>
										<tr><td><?php echo esc_html( (string) $stored_document['name'] ); ?></td><td><?php echo esc_html( (string) $stored_document['spdx_version'] ); ?></td><td><?php echo esc_html( (string) $stored_document['package_count'] ); ?></td><td><?php echo esc_html( (string) $stored_document['relationship_count'] ); ?></td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
						<?php if ( is_array( $selected_document ) ) : ?>
							<div class="border rounded-3 p-3 mt-3">
								<h4 class="h6"><?php echo esc_html( (string) $selected_document['name'] ); ?></h4>
								<dl class="row mb-0">
									<dt class="col-sm-3"><?php esc_html_e( 'Namespace', 'projectpress' ); ?></dt><dd class="col-sm-9"><?php echo esc_html( (string) $selected_document['document_namespace'] ); ?></dd>
									<dt class="col-sm-3"><?php esc_html_e( 'Validation', 'projectpress' ); ?></dt><dd class="col-sm-9"><?php echo esc_html( (string) $selected_document['validation_status'] ); ?></dd>
									<dt class="col-sm-3"><?php esc_html_e( 'Created', 'projectpress' ); ?></dt><dd class="col-sm-9"><?php echo esc_html( (string) $selected_document['created_at'] ); ?></dd>
								</dl>
							</div>
						<?php endif; ?>
					<?php elseif ( 'import' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Import SPDX 2.3 JSON', 'projectpress' ); ?></h3>
						<?php $imported_id = absint( RequestHelper::get_key( 'spdx_imported', 0 ) ); ?>
						<?php if ( $imported_id > 0 ) : ?>
							<div class="alert alert-success" role="status"><?php echo esc_html( sprintf( __( 'SPDX document #%d was imported successfully.', 'projectpress' ), $imported_id ) ); ?></div>
						<?php endif; ?>
						<?php
						$preview = RequestHelper::get_key( 'spdx_preview', '' );
						if ( '' !== $preview ) {
							$preview = json_decode( rawurldecode( $preview ), true );
							if ( is_array( $preview ) ) {
								?>
								<div class="alert alert-info" role="status">
									<strong><?php esc_html_e( 'Import preview', 'projectpress' ); ?></strong>
									<ul class="mb-0 mt-2">
										<li><?php echo esc_html( sprintf( __( '%d packages', 'projectpress' ), (int) ( $preview['package_count'] ?? 0 ) ) ); ?></li>
										<li><?php echo esc_html( sprintf( __( '%d files', 'projectpress' ), (int) ( $preview['file_count'] ?? 0 ) ) ); ?></li>
										<li><?php echo esc_html( sprintf( __( '%d relationships', 'projectpress' ), (int) ( $preview['relationship_count'] ?? 0 ) ) ); ?></li>
										<li><?php echo esc_html( sprintf( __( '%d duplicate packages', 'projectpress' ), count( $preview['duplicates'] ?? [] ) ) ); ?></li>
									</ul>
								</div>
								<?php
							}
						}
						?>
						<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="projectpress_spdx_import" />
							<input type="hidden" name="project_id" value="<?php echo esc_attr( (string) $project->get_id() ); ?>" />
							<?php wp_nonce_field( 'projectpress_spdx_import' ); ?>
							<label class="form-label" for="projectpress-spdx-upload"><?php esc_html_e( 'SPDX JSON file', 'projectpress' ); ?></label>
							<input class="form-control" type="file" id="projectpress-spdx-upload" name="document" accept=".json,application/json,application/spdx+json" />
							<input type="hidden" name="mode" value="preview" />
							<button type="submit" class="btn btn-primary mt-3"><?php esc_html_e( 'Preview Import', 'projectpress' ); ?></button>
						</form>
					<?php elseif ( 'packages' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Packages', 'projectpress' ); ?></h3>
						<?php $this->render_simple_table( $snapshot['packages'] ?? [], [ 'name', 'version', 'licence', 'identifier' ] ); ?>
					<?php elseif ( 'relationships' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Relationships', 'projectpress' ); ?></h3>
						<?php $this->render_simple_table( $snapshot['relationships'] ?? [], [ 'source_type', 'relationship_type', 'target_type' ] ); ?>
					<?php elseif ( 'licences' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Licences', 'projectpress' ); ?></h3>
						<?php $this->render_simple_table( $snapshot['licences'] ?? [], [ 'identifier', 'name', 'licence' ] ); ?>
					<?php elseif ( 'validation' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Validation', 'projectpress' ); ?></h3>
						<?php if ( [] === $validation_runs ) : ?>
							<div class="alert alert-secondary mb-0"><?php esc_html_e( 'No validation runs have been recorded.', 'projectpress' ); ?></div>
						<?php else : ?>
							<div class="table-responsive"><table class="table align-middle"><thead><tr><th><?php esc_html_e( 'Status', 'projectpress' ); ?></th><th><?php esc_html_e( 'Summary', 'projectpress' ); ?></th><th><?php esc_html_e( 'Date', 'projectpress' ); ?></th></tr></thead><tbody><?php foreach ( $validation_runs as $run ) : ?><tr><td><?php echo esc_html( (string) $run['status'] ); ?></td><td><?php echo esc_html( (string) $run['summary'] ); ?></td><td><?php echo esc_html( (string) $run['created_at'] ); ?></td></tr><?php endforeach; ?></tbody></table></div>
							<?php
							$findings = \ProjectPress\Includes\Functions\Helpers\DBHelper::get_all( 'spdx_validation_findings', [ 'project_id' => $project->get_id() ], '*', 'created_at DESC', 50 );
							?>
							<?php if ( [] !== $findings ) : ?>
								<h4 class="h6 mt-4"><?php esc_html_e( 'Recent Findings', 'projectpress' ); ?></h4>
								<div class="table-responsive"><table class="table align-middle"><thead><tr><th><?php esc_html_e( 'Severity', 'projectpress' ); ?></th><th><?php esc_html_e( 'Code', 'projectpress' ); ?></th><th><?php esc_html_e( 'Message', 'projectpress' ); ?></th></tr></thead><tbody><?php foreach ( $findings as $finding ) : ?><tr><td><span class="badge text-bg-<?php echo 'error' === $finding['severity'] ? 'danger' : ( 'warning' === $finding['severity'] ? 'warning' : 'secondary' ); ?>"><?php echo esc_html( (string) $finding['severity'] ); ?></span></td><td><?php echo esc_html( (string) $finding['code'] ); ?></td><td><?php echo esc_html( (string) $finding['message'] ); ?></td></tr><?php endforeach; ?></tbody></table></div>
							<?php endif; ?>
						<?php endif; ?>
					<?php elseif ( 'comparison' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Document Comparison', 'projectpress' ); ?></h3>
						<?php
						$comparison_runs = \ProjectPress\Includes\Functions\Helpers\DBHelper::get_all( 'spdx_comparison_runs', [ 'project_id' => $project->get_id() ], '*', 'created_at DESC', 20 );
						?>
						<?php if ( [] === $comparison_runs ) : ?>
							<div class="alert alert-secondary mb-0"><?php esc_html_e( 'No comparison runs have been recorded.', 'projectpress' ); ?></div>
						<?php else : ?>
							<div class="table-responsive"><table class="table align-middle"><thead><tr><th><?php esc_html_e( 'Summary', 'projectpress' ); ?></th><th><?php esc_html_e( 'Date', 'projectpress' ); ?></th></tr></thead><tbody><?php foreach ( $comparison_runs as $run ) : ?><tr><td><?php echo esc_html( (string) $run['summary'] ); ?></td><td><?php echo esc_html( (string) $run['created_at'] ); ?></td></tr><?php endforeach; ?></tbody></table></div>
						<?php endif; ?>
					<?php elseif ( 'reports' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'Reports', 'projectpress' ); ?></h3>
						<div class="d-flex flex-wrap gap-2">
							<a class="btn btn-outline-primary" href="<?php echo esc_url( rest_url( 'projectpress/v1/projects/' . rawurlencode( (string) $project->get_key() ) . '/spdx/reports/licences?format=json' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Licence JSON', 'projectpress' ); ?></a>
							<a class="btn btn-outline-secondary" href="<?php echo esc_url( rest_url( 'projectpress/v1/projects/' . rawurlencode( (string) $project->get_key() ) . '/spdx/reports/licences?format=csv' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Licence CSV', 'projectpress' ); ?></a>
						</div>
					<?php elseif ( 'settings' === $active_tab ) : ?>
						<h3 class="h5"><?php esc_html_e( 'SPDX Settings', 'projectpress' ); ?></h3>
						<p class="text-secondary"><?php esc_html_e( 'Configure catalogue, import and export defaults under plugin settings.', 'projectpress' ); ?></p>
						<a class="btn btn-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=projectpress&group=settings&tab=plugins' ) ); ?>"><?php esc_html_e( 'Open Plugin Settings', 'projectpress' ); ?></a>
						<hr class="my-4" />
						<h4 class="h6"><?php esc_html_e( 'Licence Policy Profile', 'projectpress' ); ?></h4>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="projectpress_spdx_policy_save" />
							<input type="hidden" name="project_id" value="<?php echo esc_attr( (string) $project->get_id() ); ?>" />
							<?php wp_nonce_field( 'projectpress_spdx_policy_save' ); ?>
							<div class="row g-3">
								<div class="col-md-4"><label class="form-label" for="spdx-policy-name"><?php esc_html_e( 'Profile name', 'projectpress' ); ?></label><input class="form-control" id="spdx-policy-name" name="name" required /></div>
								<div class="col-md-4"><label class="form-label" for="spdx-policy-allowed"><?php esc_html_e( 'Allowed SPDX IDs', 'projectpress' ); ?></label><input class="form-control" id="spdx-policy-allowed" name="allowed" placeholder="MIT,Apache-2.0" /></div>
								<div class="col-md-4"><label class="form-label" for="spdx-policy-denied"><?php esc_html_e( 'Denied SPDX IDs', 'projectpress' ); ?></label><input class="form-control" id="spdx-policy-denied" name="denied" placeholder="GPL-3.0-only" /></div>
							</div>
							<button type="submit" class="btn btn-primary mt-3"><?php esc_html_e( 'Save Policy Profile', 'projectpress' ); ?></button>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	public function render_workspace( $project, string $tab ): void {
		if ( 'sbom' !== $tab ) {
			return;
		}
		$this->render_project_workspace( $project );
	}

	private function render_simple_table( array $rows, array $columns ): void {
		?>
		<div class="table-responsive">
			<table class="table align-middle">
				<thead>
					<tr>
						<?php foreach ( $columns as $column ) : ?>
							<th scope="col"><?php echo esc_html( ucwords( str_replace( '_', ' ', $column ) ) ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php if ( [] === $rows ) : ?>
						<tr><td colspan="<?php echo esc_attr( (string) count( $columns ) ); ?>" class="text-secondary"><?php esc_html_e( 'No records found.', 'projectpress' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $row ) : ?>
							<tr>
								<?php foreach ( $columns as $column ) : ?>
									<td><?php echo esc_html( (string) ( $row[ $column ] ?? '' ) ); ?></td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public function handle_policy_save(): void {
		check_admin_referer( 'projectpress_spdx_policy_save' );
		$project_id = absint( wp_unslash( $_POST['project_id'] ?? 0 ) );
		$project = ProjectManager::get_instance()->resolve( $project_id );
		if ( is_wp_error( $project ) || ! $this->permissions->can_edit( $project ) ) {
			wp_die( esc_html__( 'You cannot save SPDX policy profiles for this project.', 'projectpress' ) );
		}
		$name = sanitize_text_field( (string) wp_unslash( $_POST['name'] ?? '' ) );
		if ( '' === $name ) {
			wp_die( esc_html__( 'A policy profile name is required.', 'projectpress' ) );
		}
		$allowed = array_filter( array_map( 'sanitize_text_field', explode( ',', (string) wp_unslash( $_POST['allowed'] ?? '' ) ) ) );
		$denied = array_filter( array_map( 'sanitize_text_field', explode( ',', (string) wp_unslash( $_POST['denied'] ?? '' ) ) ) );
		$id = \ProjectPress\Includes\Functions\Helpers\DBHelper::insert( 'spdx_policy_profiles', [
			'project_id' => $project->get_id(),
			'name' => $name,
			'payload' => wp_json_encode( [ 'allowed' => array_values( $allowed ), 'denied' => array_values( $denied ) ] ),
			'created_by' => get_current_user_id(),
			'created_at' => current_time( 'mysql', true ),
			'updated_at' => current_time( 'mysql', true ),
		] );
		if ( false === $id ) {
			wp_die( esc_html__( 'The SPDX policy profile could not be saved.', 'projectpress' ) );
		}
		$url = add_query_arg(
			[ 'page' => 'projectpress', 'group' => 'projects', 'tab' => 'sbom', 'spdx_tab' => 'settings', 'spdx_policy_saved' => (string) $id ],
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}

	public function handle_import(): void {
		if ( ! check_admin_referer( 'projectpress_spdx_import', '_wpnonce' ) ) {
			wp_die( esc_html__( 'Invalid SPDX import request.', 'projectpress' ) );
		}
		$project_id = absint( wp_unslash( $_POST['project_id'] ?? 0 ) );
		$project = ProjectManager::get_instance()->resolve( $project_id );
		if ( is_wp_error( $project ) || ! $this->permissions->can_edit( $project ) ) {
			wp_die( esc_html__( 'You cannot import SPDX data into this project.', 'projectpress' ) );
		}
		$upload = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\UploadService() )->validate( $_FILES );
		if ( is_wp_error( $upload ) ) {
			wp_die( esc_html( $upload->get_error_message() ) );
		}
		$document = ( new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\JsonParser() )->parse( $upload['contents'] );
		if ( is_wp_error( $document ) ) {
			wp_die( esc_html( $document->get_error_message() ) );
		}
		$mode = sanitize_key( (string) wp_unslash( $_POST['mode'] ?? 'preview' ), 'preview' );
		$import_service = new \ProjectPress\Includes\Plugins\SPDX\Includes\Import\ImportService();
		if ( 'create' === $mode ) {
			$result = $import_service->import( (string) $project_id, $document, 'create' );
			if ( is_wp_error( $result ) ) {
				wp_die( esc_html( $result->get_error_message() ) );
			}
			$url = add_query_arg(
				[
					'page' => 'projectpress',
					'group' => 'projects',
					'tab' => 'sbom',
					'spdx_tab' => 'documents',
					'spdx_imported' => (string) $result['document_id'],
				],
				admin_url( 'admin.php' )
			);
			wp_safe_redirect( $url );
			exit;
		}
		$result = $import_service->preview( (string) $project_id, $document );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ) );
		}
		$url = add_query_arg(
			[
				'page' => 'projectpress',
				'group' => 'projects',
				'tab' => 'sbom',
				'spdx_tab' => 'import',
				'spdx_preview' => rawurlencode( wp_json_encode( $result ) ),
				'spdx_filename' => rawurlencode( $upload['name'] ),
			],
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $url );
		exit;
	}
}
