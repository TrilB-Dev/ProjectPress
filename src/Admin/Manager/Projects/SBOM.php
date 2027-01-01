<?php
/**
 * Project Software Components / SBOM workspace.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */

namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Plugins\Plugins;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use ProjectPress\Includes\Project\Composition\ComponentService;
use ProjectPress\Includes\Project\Composition\ComponentDependencyRepository;
use ProjectPress\Includes\Project\Composition\ProjectComponentRepository;
use ProjectPress\Includes\Project\Composition\SBOMService;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;

if (!defined("ABSPATH")) {
	exit();
}

final class SBOM {
	/**
	 * Component library repository.
	 * 
	 * @var ComponentLibraryRepository
	 * @since 1.0.0
	 */
	private ComponentLibraryRepository $components;
	/**
	 * Component version repository.
	 * 
	 * @var ComponentVersionRepository
	 * @since 1.0.0
	 */
	private ComponentVersionRepository $versions;
	/**
	 * Project component repository.
	 * 
	 * @var ProjectComponentRepository
	 * @since 1.0.0
	 */
	private ProjectComponentRepository $assignments;
	/**
	 * Component service.
	 * 
	 * @var ComponentService
	 * @since 1.0.0
	 */
	private ComponentService $service;
	/**
	 * Project permissions.
	 * 
	 * @var ProjectPermissions
	 * @since 1.0.0
	 */
	private ProjectPermissions $permissions;
	/**
	 * Project repository.
	 *
	 * @var ProjectRepository
	 * @since 1.0.0
	 */
	private ProjectRepository $projects;
	/**
	 * Constructor.
	 *
	 * @param ProjectRepository|null $projects Project repository.
	 * @param ProjectPermissions|null $permissions Project permissions instance.
	 * @return void
	 * @since 1.0.0
	 */
	public function __construct(?ProjectRepository $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? new ProjectRepository();
		$this->components = new ComponentLibraryRepository();
		$this->versions = new ComponentVersionRepository();
		$this->assignments = new ProjectComponentRepository();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->service = new ComponentService(
			$this->components,
			$this->versions,
			$this->assignments,
			new ComponentDependencyRepository(),
			$this->projects,
			$this->permissions,
		);
	}
	/**
	 * Render the SBOM for a project.
	 *
	 * @param Project $project Project instance.
	 * @return void
	 * @since 1.0.0
	 */
	public function render(Project $project): void {
		$snapshot = (new SBOMService(
			$this->projects,
			$this->permissions,
		))->snapshot($project->get_id()) ?? [];
		$assignments = $this->assignments->for_project($project->get_id());
		$rows = [];
		foreach ($assignments as $assignment) {
			$version = $this->versions->find($assignment->get_component_version_id());
			if (!$version) {
				continue;
			}
			$component = $this->components->find($version->get_component_id());
			if (!$component) {
				continue;
			}
			$rows[] = [
				"id" => "#" . $assignment->get_id(),
				"component" => esc_html($component->get_name()),
				"version" => esc_html($version->get_version()),
				"licence" => esc_html($version->get_license_expression() ?: "—"),
				"type" => esc_html($component->get_type() ?: "—"),
				"usage" => esc_html(ucwords(str_replace("_", " ", (string) $assignment->get("usage_type", "runtime")))),
				"direct" => $assignment->is_direct() ? esc_html__("Direct", "projectpress") : esc_html__("Transitive", "projectpress"),
				"actions" =>
					'<button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#projectpress-component-change-' . esc_attr((string) $assignment->get_id()) . '">' . esc_html__("Change", "projectpress") . '</button>' .
					'<form method="post" action="' . esc_url(admin_url("admin-post.php")) . '" class="d-inline ms-1"><input type="hidden" name="action" value="projectpress_component_assignment_remove"><input type="hidden" name="project_id" value="' . esc_attr((string) $assignment->get_project_id()) . '"><input type="hidden" name="assignment_id" value="' . esc_attr((string) $assignment->get_id()) . '"><input type="hidden" name="_wpnonce" value="' . esc_attr(wp_create_nonce("projectpress_component_assignment_remove")) . '"><button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'' . esc_js(__("Remove this component assignment?", "projectpress")) . '\');">' . esc_html__("Remove", "projectpress") . '</button></form>',
			];
		}
		$spdx_enabled = Plugins::get_instance()->is_plugin_enabled("projectpress-spdx");
		?>
		<section class="pp-sbom card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
				<div>
					<h2 class="h4 mb-1"><?php esc_html_e("Software Components", "projectpress"); ?> <span class="badge text-bg-light">SBOM</span></h2>
					<p class="text-secondary mb-0"><?php esc_html_e("Components and versions assigned to this project.", "projectpress"); ?></p>
				</div>
				<div class="d-flex gap-2">
					<button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#projectpress-project-component-add"><?php esc_html_e("Add Existing Component", "projectpress"); ?></button>
					<?php if ($spdx_enabled): ?>
						<button type="button" class="btn btn-outline-secondary" disabled><?php esc_html_e("SPDX Export", "projectpress"); ?></button>
					<?php endif; ?>
				</div>
			</div>
			<div class="card-body">
				<div class="row g-3 mb-4">
					<div class="col-sm-6 col-xl-3"><div class="border rounded-3 p-3"><div class="text-secondary small"><?php esc_html_e("Total Components", "projectpress"); ?></div><strong class="h4 mb-0"><?php echo esc_html((string) count($rows)); ?></strong></div></div>
					<div class="col-sm-6 col-xl-3"><div class="border rounded-3 p-3"><div class="text-secondary small"><?php esc_html_e("Direct", "projectpress"); ?></div><strong class="h4 mb-0"><?php echo esc_html((string) ($snapshot["direct"] ?? 0)); ?></strong></div></div>
					<div class="col-sm-6 col-xl-3"><div class="border rounded-3 p-3"><div class="text-secondary small"><?php esc_html_e("Transitive", "projectpress"); ?></div><strong class="h4 mb-0"><?php echo esc_html((string) ($snapshot["transitive"] ?? 0)); ?></strong></div></div>
					<div class="col-sm-6 col-xl-3"><div class="border rounded-3 p-3"><div class="text-secondary small"><?php esc_html_e("Unique Licences", "projectpress"); ?></div><strong class="h4 mb-0"><?php echo esc_html((string) count($snapshot["licences"] ?? [])); ?></strong></div></div>
				</div>
				<ul class="nav nav-tabs" role="tablist">
					<li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#pp-sbom-components" type="button"><?php esc_html_e("Components", "projectpress"); ?></button></li>
					<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pp-sbom-licences" type="button"><?php esc_html_e("Licences", "projectpress"); ?></button></li>
					<?php if ($spdx_enabled): ?><li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#pp-sbom-spdx" type="button"><?php esc_html_e("SPDX", "projectpress"); ?></button></li><?php endif; ?>
				</ul>
				<div class="tab-content pt-3">
					<div class="tab-pane fade show active" id="pp-sbom-components">
						<?php echo DataTablesHelper::table(
							"projectpress-project-sbom-table",
							[
								[
									"field" => "component", 
									"title" => __("Component", "projectpress"), 
									"defaultContent" => ""
								],
								[
									"field" => "version", 
									"title" => __("Assigned Version", "projectpress"), "defaultContent" => ""],
								["field" => "licence", "title" => __("Licence", "projectpress"), "defaultContent" => ""],
								["field" => "type", "title" => __("Type", "projectpress"), "defaultContent" => ""],
								["field" => "usage", "title" => __("Usage", "projectpress"), "defaultContent" => ""],
								["field" => "direct", "title" => __("Scope", "projectpress"), "defaultContent" => ""],
								["field" => "actions", "title" => __("Actions", "projectpress"), "escape" => false, "searchable" => false, "defaultContent" => ""],
							],
							$rows,
							["class" => "table table-hover align-middle mb-0", "pageLength" => 25, "responsive" => true],
						); ?>
					</div>
					<div class="tab-pane fade" id="pp-sbom-licences">
						<div class="d-flex flex-wrap gap-2">
							<?php foreach (($snapshot["licences"] ?? []) as $licence => $count): ?>
								<span class="badge text-bg-light"><?php echo esc_html($licence); ?>: <?php echo esc_html((string) $count); ?></span>
							<?php endforeach; ?>
							<?php if (empty($snapshot["licences"])): ?><p class="text-secondary mb-0"><?php esc_html_e("No licence data is available.", "projectpress"); ?></p><?php endif; ?>
						</div>
					</div>
					<?php if ($spdx_enabled): ?>
						<div class="tab-pane fade" id="pp-sbom-spdx">
							<p class="text-secondary mb-0"><?php esc_html_e("SPDX import, export and validation are provided by the SPDX plugin.", "projectpress"); ?></p>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
		$this->render_assignment_modal($project);
		foreach ($assignments as $assignment) {
			$this->render_change_modal($assignment);
		}
	}
	/**
	 * Render the assignment modal for a project.
	 *
	 * @param Project $project Project instance.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_assignment_modal(Project $project): void {
		$components = $this->components->all();
		$choices = ["" => __("Select a component", "projectpress")];
		foreach ($components as $component) {
			$choices[(string) $component->get_id()] = $component->get_name();
		}
		?>
		<div class="modal fade" id="projectpress-project-component-add" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header"><h2 class="modal-title fs-5"><?php esc_html_e("Add Existing Component", "projectpress"); ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
						<div class="modal-body">
							<input type="hidden" name="action" value="projectpress_component_assign" />
							<input type="hidden" name="project_id" value="<?php echo esc_attr((string) $project->get_id()); ?>" />
							<?php wp_nonce_field("projectpress_component_assign"); ?>
							<?php echo FormFieldHelper::label("projectpress-component-choice", __("Component", "projectpress")); ?>
							<?php echo FormFieldHelper::bootstrap_select("component_id", ["id" => "projectpress-component-choice", "data" => $choices, "live_search" => true, "width" => "100%", "container" => "body"]); ?>
							<div class="mt-3">
								<?php echo FormFieldHelper::label("projectpress-component-version", __("Version", "projectpress")); ?>
								<select class="form-select" id="projectpress-component-version" name="component_version_id" required><option value=""><?php esc_html_e("Select a component first", "projectpress"); ?></option></select>
							</div>
							<div class="mt-3">
								<?php echo FormFieldHelper::label("projectpress-component-usage", __("Usage", "projectpress")); ?>
								<?php echo FormFieldHelper::bootstrap_select("usage_type", ["id" => "projectpress-component-usage", "data" => ["runtime" => __("Runtime", "projectpress"), "development" => __("Development", "projectpress"), "build" => __("Build", "projectpress")], "selected" => "runtime", "width" => "100%"]); ?>
							</div>
							<?php echo FormFieldHelper::textarea("notes", "", ["id" => "projectpress-component-notes", "rows" => 3, "placeholder" => __("Optional notes", "projectpress"), "class" => "mt-3 w-100"]); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(__("Cancel", "projectpress"), ["type" => "button", "class" => "btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
							<?php echo FormFieldHelper::button(__("Assign Component", "projectpress"), ["type" => "submit", "class" => "btn-primary"]); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<script type="application/json" id="projectpress-component-version-data"><?php echo wp_kses_post(wp_json_encode($this->version_options())); ?></script>
		<?php
	}
	/**
	 * Get version options for components.
	 *
	 * @return array Version options.
	 * @since 1.0.0
	 */
	private function version_options(): array {
		$options = [];
		foreach ($this->components->all() as $component) {
			$options[(string) $component->get_id()] = array_map(
				static fn($version) => [
					"id" => $version->get_id(),
					"version" => $version->get_version(),
				],
				$this->versions->all_for_component($component->get_id()),
			);
		}
		return $options;
	}
	/**
	 * Render the change modal for a component assignment.
	 *
	 * @param ComponentAssignment $assignment Component assignment instance.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_change_modal($assignment): void {
		$component_version = $this->versions->find($assignment->get_component_version_id());
		$component_id = $component_version ? $component_version->get_component_id() : 0;
		$choices = ["" => __("Select a version", "projectpress")];
		foreach ($this->versions->all_for_component($component_id) as $version) {
			$choices[(string) $version->get_id()] = $version->get_version();
		}
		?>
		<div class="modal fade" id="projectpress-component-change-<?php echo esc_attr((string) $assignment->get_id()); ?>" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header"><h2 class="modal-title fs-5"><?php esc_html_e("Change Version", "projectpress"); ?></h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
						<div class="modal-body">
							<input type="hidden" name="action" value="projectpress_component_assignment_change" />
							<input type="hidden" name="project_id" value="<?php echo esc_attr((string) $assignment->get_project_id()); ?>" />
							<input type="hidden" name="assignment_id" value="<?php echo esc_attr((string) $assignment->get_id()); ?>" />
							<?php wp_nonce_field("projectpress_component_assignment_change"); ?>
							<?php echo FormFieldHelper::bootstrap_select("component_version_id", ["id" => "projectpress-component-change-version-" . $assignment->get_id(), "data" => $choices, "selected" => (string) $assignment->get_component_version_id(), "width" => "100%"]); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(__("Cancel", "projectpress"), ["type" => "button", "class" => "btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
							<?php echo FormFieldHelper::button(__("Change Version", "projectpress"), ["type" => "submit", "class" => "btn-primary"]); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
	/**
	 * Handle saving a component assignment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_assignment_save(): void {
		check_admin_referer("projectpress_component_assign");
		$project_id = absint(wp_unslash($_POST["project_id"] ?? 0));
		$version_id = absint(wp_unslash($_POST["component_version_id"] ?? 0));
		$result = $this->service->assign_version($project_id, $version_id, [
			"usage_type" => sanitize_key(wp_unslash($_POST["usage_type"] ?? "runtime")),
			"scope" => "project",
			"is_direct" => 1,
			"notes" => sanitize_textarea_field(wp_unslash($_POST["notes"] ?? "")),
		]);
		$this->redirect_sbom($project_id, $result);
	}

	/**
	 * Handle changing a component assignment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_assignment_change(): void {
		check_admin_referer("projectpress_component_assignment_change");
		$project_id = absint(wp_unslash($_POST["project_id"] ?? 0));
		$assignment_id = absint(wp_unslash($_POST["assignment_id"] ?? 0));
		$version_id = absint(wp_unslash($_POST["component_version_id"] ?? 0));
		$assignment = $this->assignments->find($assignment_id);
		$result = $assignment
			? $this->service->change_assignment($assignment, $version_id)
			: new \WP_Error("projectpress_assignment_not_found", __("Assignment not found.", "projectpress"));
		$this->redirect_sbom($project_id, $result);
	}

	private function redirect_sbom(int $project_id, $result): void {
		$url = add_query_arg(["page" => "projectpress", "group" => "project-manager", "tab" => "projects", "id" => $project_id, "p" => "sbom"], admin_url("admin.php"));
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);
		wp_safe_redirect($url);
		exit();
	}

	/**
	 * Handle removing a component assignment.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_assignment_remove(): void {
		check_admin_referer("projectpress_component_assignment_remove");
		$project_id = absint(wp_unslash($_POST["project_id"] ?? 0));
		$assignment_id = absint(wp_unslash($_POST["assignment_id"] ?? 0));
		$assignment = $this->assignments->find($assignment_id);
		$result = $assignment
			? $this->service->remove_assignment($assignment)
			: new \WP_Error("projectpress_assignment_not_found", __("Assignment not found.", "projectpress"));
		$url = add_query_arg(["page" => "projectpress", "group" => "project-manager", "tab" => "projects", "id" => $project_id, "p" => "sbom"], admin_url("admin.php"));
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);
		wp_safe_redirect($url);
		exit();
	}
}
