<?php
/**
 * Project composition and SBOM workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin\Manager\Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Project\Composition\CompositionRepository;
use ProjectPress\Includes\Project\Composition\CompositionService;
use ProjectPress\Includes\Project\Composition\SBOMService;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders and handles project composition records.
 */
final class Composition {
	/**
	 * Domain project manager.
	 *
	 * @var DomainProjectManager
	 */
	private DomainProjectManager $projects;

	/**
	 * Project permissions service.
	 *
	 * @var ProjectPermissions
	 */
	private ProjectPermissions $permissions;

	/**
	 * Supported composition record types and labels.
	 *
	 * @var array<string, string>
	 */
	private const TYPES = [
		"component" => "Components",
		"package" => "Packages",
		"asset" => "Assets",
		"licence" => "Licences",
		"attribution" => "Attributions",
		"provenance" => "Provenance",
		"relationship" => "Relationships",
		"sbom" => "SBOM Records",
	];

	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects   Domain project manager.
	 * @param ProjectPermissions|null   $permissions Project permissions service.
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
	}

	/**
	 * Render composition records and snapshot counts for a project.
	 *
	 * @param Project $project Project to render.
	 * @return void
	 */
	public function render(Project $project): void {
		$can = $this->permissions->can_edit($project);
		$snapshot = new SBOMService(
			$this->projects->repository(),
			$this->permissions,
		)->snapshot($project->get_id());
		?>
		<div class="card card-body mb-4">
			<h2 class="h4">
				<?php esc_html_e("Composition Snapshot", "projectpress"); ?>
			</h2>

			<div class="row g-3">
				<?php foreach (["components", "packages", "assets", "licences", "attributions", "provenance", "relationships"] as $key): ?>
					<div class="col-sm-6 col-xl-3">
						<div class="border rounded p-3">
							<div class="small text-secondary">
								<?php echo esc_html(ucwords($key)); ?>
							</div>
							<strong>
								<?php echo esc_html((string) count((array) ($snapshot[$key] ?? []))); ?>
							</strong>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="row g-4">
			<?php foreach (self::TYPES as $type => $label): ?>
				<?php
				$repo = new CompositionRepository($type);
				$items = $repo->for_project($project->get_id());
				?>
				<div class="col-xl-6">
					<div class="card card-body h-100">
						<h3 class="h5">
							<?php echo esc_html(__($label, "projectpress")); ?>
						</h3>

						<?php if (empty($items)): ?>
							<p class="text-secondary">
								<?php esc_html_e("No composition records added yet.", "projectpress"); ?>
							</p>
						<?php endif; ?>

						<?php foreach ($items as $item): ?>
							<?php $row = $item->to_array(); ?>
							<div class="border rounded p-2 mb-2">
								<strong>
									<?php
									echo esc_html(
										(string) (
											$row["name"]
											?? $row["relationship_type"]
											?? $row["format"]
											?? __("Record", "projectpress")
										),
									);
									?>
								</strong>

								<?php if ($can): ?>
									<?php $this->delete_form($type, $project->get_id(), $item->get_id()); ?>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>

						<?php if ($can): ?>
							<form
								class="mt-3"
								method="post"
								action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
							>
								<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_composition_save', array( 'type' => 'hidden' ) ); ?>
								<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
								<?php echo FormFieldHelper::input( 'type', (string) $type, array( 'type' => 'hidden' ) ); ?>
								<?php wp_nonce_field("projectpress_workspace_composition_save"); ?>

								<?php echo FormFieldHelper::label( 'composition-name-' . $type, __( "Name", "projectpress" ) ); ?>
								<?php echo FormFieldHelper::text_input( 'name', '', array( 'id' => 'composition-name-' . $type ) ); ?>

								<?php echo FormFieldHelper::label( 'composition-version-' . $type, __( "Version", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::text_input( 'version', '', array( 'id' => 'composition-version-' . $type ) ); ?>

								<?php echo FormFieldHelper::label( 'composition-identifier-' . $type, __( "Identifier", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::text_input( 'identifier', '', array( 'id' => 'composition-identifier-' . $type ) ); ?>

								<?php echo FormFieldHelper::label( 'composition-license-' . $type, __( "Licence", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::text_input( 'licence', '', array( 'id' => 'composition-license-' . $type ) ); ?>

								<?php echo FormFieldHelper::label( 'composition-relationship-' . $type, __( "Relationship type", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::text_input( 'relationship_type', '', array( 'id' => 'composition-relationship-' . $type ) ); ?>

								<?php echo FormFieldHelper::label( 'composition-source-type-' . $type, __( "Source type / ID", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::input_group(
									FormFieldHelper::text_input( 'source_type', '', array( 'id' => 'composition-source-type-' . $type ) ) .
									FormFieldHelper::input( 'source_id', '0', array( 'type' => 'number', 'min' => 0 ) )
								); ?>

								<?php echo FormFieldHelper::label( 'composition-target-type-' . $type, __( "Target type / ID", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::input_group(
									FormFieldHelper::text_input( 'target_type', '', array( 'id' => 'composition-target-type-' . $type ) ) .
									FormFieldHelper::input( 'target_id', '0', array( 'type' => 'number', 'min' => 0 ) )
								); ?>

								<?php echo FormFieldHelper::label( 'composition-format-' . $type, __( "Format", "projectpress" ), array( 'class' => 'mt-2' ) ); ?>
								<?php echo FormFieldHelper::text_input( 'format', 'generic', array( 'id' => 'composition-format-' . $type ) ); ?>

								<?php echo FormFieldHelper::button( __( "Add Record", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-primary mt-3' ) ); ?>
							</form>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	/**
	 * Render a delete form for a composition record.
	 *
	 * @param string $type       Composition record type.
	 * @param int    $project_id Project ID.
	 * @param int    $id         Record ID.
	 * @return void
	 */
	private function delete_form(string $type, int $project_id, int $id): void {
		?>
		<form
			class="mt-2"
			method="post"
			action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
		>
			<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_composition_delete', array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'project_id', (string) $project_id, array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'type', (string) $type, array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'record_id', (string) $id, array( 'type' => 'hidden' ) ); ?>
			<?php wp_nonce_field("projectpress_workspace_composition_delete"); ?>

			<?php echo FormFieldHelper::button( __( "Delete", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-sm btn-outline-danger' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Handle composition record creation.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_composition_save");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$type = RequestHelper::key($_POST, "type", "");

		if (!isset(self::TYPES[$type])) {
			$this->redirect(
				$id,
				new WP_Error(
					"projectpress_composition_type_invalid",
					__("Invalid composition type.", "projectpress"),
				),
			);
		}

		$repo = new CompositionRepository($type);
		$service = new CompositionService(
			$type,
			$repo,
			$this->projects->repository(),
			$this->permissions,
		);
		$this->redirect(
			$id,
			$service->create($id, [
				"name" => RequestHelper::text($_POST, "name", ""),
				"version" => RequestHelper::text($_POST, "version", ""),
				"identifier" => RequestHelper::text($_POST, "identifier", ""),
				"licence" => RequestHelper::text($_POST, "licence", ""),
				"source_type" => RequestHelper::key($_POST, "source_type", ""),
				"source_id" => RequestHelper::integer($_POST, "source_id", 0),
				"target_type" => RequestHelper::key($_POST, "target_type", ""),
				"target_id" => RequestHelper::integer($_POST, "target_id", 0),
				"relationship_type" => RequestHelper::key($_POST, "relationship_type", ""),
				"format" => RequestHelper::key($_POST, "format", "generic"),
			]),
		);
	}

	/**
	 * Handle composition record deletion.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		check_admin_referer("projectpress_workspace_composition_delete");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$type = RequestHelper::key($_POST, "type", "");

		if (!isset(self::TYPES[$type])) {
			$this->redirect(
				$id,
				new WP_Error(
					"projectpress_composition_type_invalid",
					__("Invalid composition type.", "projectpress"),
				),
			);
		}

		$repo = new CompositionRepository($type);
		$record = $repo->find(RequestHelper::integer($_POST, "record_id", 0));
		$result =
			$record && $record->get_project_id() === $id
				? new CompositionService(
					$type,
					$repo,
					$this->projects->repository(),
					$this->permissions,
				)->delete($record)
				: new WP_Error(
					"projectpress_composition_not_found",
					__("Composition record not found.", "projectpress"),
				);

		$this->redirect($id, $result);
	}

	/**
	 * Redirect back to the composition workspace tab.
	 *
	 * @param int   $id     Project ID.
	 * @param mixed $result Service or validation result.
	 * @return void
	 */
	private function redirect(int $id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "projects",
				"project_id" => absint($id),
				"tab" => "composition",
			],
			admin_url("admin.php"),
		);
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);

		wp_safe_redirect($url);
		exit();
	}
}
