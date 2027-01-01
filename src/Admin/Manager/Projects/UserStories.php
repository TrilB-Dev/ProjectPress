<?php
/**
 * Project user stories workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\ClassificationBadgeHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Work\UserStoryRepository;
use ProjectPress\Includes\Project\Work\UserStoryService;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Manages project user stories in the individual project workspace.
 */
final class UserStories {
	/**
	 * Project permission service.
	 *
	 * @var ProjectPermissions
	 */
	private ProjectPermissions $permissions;

	/**
	 * User story repository.
	 *
	 * @var UserStoryRepository
	 */
	private UserStoryRepository $repository;

	/**
	 * User story service.
	 *
	 * @var UserStoryService
	 */
	private UserStoryService $service;

	/**
	 * Creates the project user stories controller.
	 *
	 * @param DomainProjectManager|null $projects   Optional domain project manager.
	 * @param ProjectPermissions|null   $permissions Optional project permission service.
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->repository = new UserStoryRepository();
		$this->service = new UserStoryService(
			$this->repository,
			$projects->repository(),
			$this->permissions,
		);
	}

	/**
	 * Renders project user stories and the create form.
	 *
	 * @param Project $project Project being displayed.
	 * @return void
	 */
	public function render(Project $project): void {
		$items = $this->repository->for_project($project->get_id());
		$rows = [];
		foreach ($items as $item) {
			$status = method_exists($item, "get_status")
				? $item->get_status()
				: (string) $item->get("status", "backlog");
			$rows[] = [
				"id" => "#" . $item->get_id(),
				"title" => $item->get_title(),
				"description" => wp_trim_words((string) $item->get("description", ""), 22),
				"points" => (string) $item->get_points(),
				"status" => ClassificationBadgeHelper::render("pp_status", $status),
				"status_slug" => $status,
			];
		}
		?>
		<section class="pp-work-list" data-pp-work-list>
			<header class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
				<div>
					<h2 class="h4 mb-1"><i class="fa-solid fa-book-open me-2 text-primary" aria-hidden="true"></i><?php esc_html_e("User Stories", "projectpress"); ?></h2>
					<p class="text-secondary mb-0"><?php esc_html_e("Browse and filter project user stories.", "projectpress"); ?></p>
				</div>
				<span class="badge text-bg-light fs-6"><?php echo esc_html((string) count($rows)); ?></span>
			</header>
			<div class="pp-work-filters d-flex flex-wrap gap-2 mb-3">
				<input type="search" class="form-control" data-work-search placeholder="<?php esc_attr_e("Search user stories...", "projectpress"); ?>">
				<select class="form-select" data-work-status>
					<option value=""><?php esc_html_e("All statuses", "projectpress"); ?></option>
					<?php foreach (ProjectClassificationRegistry::choices("pp_status", "story") as $slug => $label): ?>
						<option value="<?php echo esc_attr($slug); ?>"><?php echo esc_html($label); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="card pp-work-table">
				<?php echo DataTablesHelper::table(
					"projectpress-project-user-stories-table",
					[
						["field" => "id", "title" => __("ID", "projectpress"), "defaultContent" => ""],
						["field" => "title", "title" => __("User Story", "projectpress"), "defaultContent" => ""],
						["field" => "description", "title" => __("Description", "projectpress"), "defaultContent" => ""],
						["field" => "points", "title" => __("Points", "projectpress"), "defaultContent" => ""],
						["field" => "status", "title" => __("Status", "projectpress"), "escape" => false, "defaultContent" => ""],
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
	 * Handles user story creation requests.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_story_save");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$this->redirect(
			$id,
			$this->service->create($id, [
				"title" => RequestHelper::text($_POST, "title", ""),
				"description" => RequestHelper::text($_POST, "description", ""),
				"status" => RequestHelper::key($_POST, "status", "backlog"),
				"points" => RequestHelper::integer($_POST, "points", 0),
			]),
		);
	}

	/**
	 * Handles user story deletion requests.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		check_admin_referer("projectpress_workspace_story_delete");
		$id = RequestHelper::integer($_POST, "project_id", 0);
		$item = $this->repository->find(RequestHelper::integer($_POST, "story_id", 0));

		if (!$item || $item->get_project_id() !== $id) {
			$this->redirect(
				$id,
				new WP_Error("projectpress_story_not_found", __("User story not found.", "projectpress")),
			);
		}

		$this->redirect($id, $this->service->delete($item));
	}

	/**
	 * Redirects to the project user stories tab after a request.
	 *
	 * @param int   $id     Project ID.
	 * @param mixed $result Service result or WordPress error.
	 * @return void
	 */
	private function redirect(int $id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "projects",
				"project_id" => absint($id),
				"tab" => "user-stories",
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
