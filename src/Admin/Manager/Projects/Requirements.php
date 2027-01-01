<?php
/**
 * Project requirements workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\ClassificationBadgeHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Requirements\RequirementRepository;
use ProjectPress\Includes\Project\Requirements\RequirementService;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

final class Requirements {
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	private ProjectPermissions $permissions;
	/**
	 * Requirement repository.
	 *
	 * @since 1.0.0
	 */
	private RequirementRepository $repository;
	/**
	 * Requirement service.
	 *
	 * @since 1.0.0
	 */
	private RequirementService $service;
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->repository = new RequirementRepository();
		$this->service = new RequirementService($this->repository, $projects->repository(), $this->permissions);
	}
	/**
	 * Render the requirements workspace for a project.
	 *
	 * @since 1.0.0
	 */
	public function render(Project $project): void {
		$items = $this->repository->for_project($project->get_id());
		$rows = [];
		foreach ($items as $item) {
			$rows[] = [
				"id" => "#" . $item->get_id(),
				"title" => $item->get_title(),
				"description" => wp_trim_words((string) $item->get("description", ""), 22),
				"priority" => ClassificationBadgeHelper::render("pp_priority", $item->get_priority()),
				"status" => ClassificationBadgeHelper::render("pp_status", $item->get_status()),
				"priority_slug" => $item->get_priority(),
				"status_slug" => $item->get_status(),
			];
		}
		?>
		<section class="pp-work-list" data-pp-work-list>
			<header class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
				<div>
					<h2 class="h4 mb-1"><i class="fa-solid fa-clipboard-list me-2 text-primary" aria-hidden="true"></i><?php esc_html_e("Requirements", "projectpress"); ?></h2>
					<p class="text-secondary mb-0"><?php esc_html_e("Browse and filter project requirements.", "projectpress"); ?></p>
				</div>
				<span class="badge text-bg-light fs-6"><?php echo esc_html((string) count($rows)); ?></span>
			</header>
			<div class="pp-work-filters d-flex flex-wrap gap-2 mb-3">
				<input type="search" class="form-control" data-work-search placeholder="<?php esc_attr_e("Search requirements...", "projectpress"); ?>">
				<select class="form-select" data-work-status>
					<option value=""><?php esc_html_e("All statuses", "projectpress"); ?></option>
					<?php foreach (ProjectClassificationRegistry::choices("pp_status", "requirement") as $slug => $label): ?>
						<option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
				<select class="form-select" data-work-priority>
					<option value=""><?php esc_html_e("All priorities", "projectpress"); ?></option>
					<?php foreach (ProjectClassificationRegistry::choices("pp_priority", "requirement") as $slug => $label): ?>
						<option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="card pp-work-table">
				<?php echo DataTablesHelper::table(
					"projectpress-project-requirements-table",
					[
						["field" => "id", "title" => __("ID", "projectpress"), "defaultContent" => ""],
						["field" => "title", "title" => __("Requirement", "projectpress"), "defaultContent" => ""],
						["field" => "description", "title" => __("Description", "projectpress"), "defaultContent" => ""],
						["field" => "priority", "title" => __("Priority", "projectpress"), "escape" => false, "defaultContent" => ""],
						["field" => "status", "title" => __("Status", "projectpress"), "escape" => false, "defaultContent" => ""],
						["field" => "priority_slug", "title" => __("Priority Slug", "projectpress"), "visible" => false, "searchable" => false],
						["field" => "status_slug", "title" => __("Status Slug", "projectpress"), "visible" => false, "searchable" => false],
					],
					$rows,
					["class" => "table table-hover align-middle mb-0", "pageLength" => 25, "responsive" => true],
				); ?>
			</div>
			<p class="small text-secondary mt-3" data-work-count aria-live="polite"></p>
		</section>
		<?php
	}
	/**
	 * Handle saving a requirement.
	 *
	 * @since 1.0.0
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_requirement_save");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$result = $this->service->create($id, [
			"title" => RequestHelper::text($_POST, "title", ""),
			"description" => RequestHelper::text($_POST, "description", ""),
			"status" => RequestHelper::key($_POST, "status", "draft"),
			"priority" => RequestHelper::key($_POST, "priority", "normal"),
		]);
		$this->redirect($id, $result);
	}

	/**
	 * Handle deleting a requirement.
	 *
	 * @since 1.0.0
	 */
	public function handle_delete(): void {
		check_admin_referer("projectpress_workspace_requirement_delete");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$item = $this->repository->find(RequestHelper::integer($_POST, "requirement_id", 0));

		if (!$item || $item->get_project_id() !== $id) {
			$this->redirect(
				$id,
				new WP_Error("projectpress_requirement_not_found", __("Requirement not found.", "projectpress")),
			);
		}

		$this->redirect($id, $this->service->delete($item));
	}
	/**
	 * Redirect to the requirements tab of a project.
	 *
	 * @since 1.0.0
	 */
	private function redirect(int $id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "projects",
				"project_id" => absint($id),
				"tab" => "requirements",
			],
			admin_url("admin.php"),
		);
		$url = is_wp_error($result)
			? add_query_arg("project_error", rawurlencode($result->get_error_message()), $url)
			: add_query_arg("project_saved", "1", $url);

		wp_safe_redirect($url);
		exit();
	}
	/**
	 * Humanise a string by replacing underscores with spaces and capitalising words.
	 *
	 * @since 1.0.0
	 */
	private function humanise(string $v): string {
		return ucwords(str_replace("_", " ", $v));
	}
}
