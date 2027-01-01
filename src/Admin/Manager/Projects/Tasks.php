<?php
/**
 * Project tasks workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\DateTimeHelper;
use ProjectPress\Includes\Functions\Helpers\KanbanHelper;
use ProjectPress\Includes\Functions\Helpers\RoadmapHelper;
use ProjectPress\Includes\Functions\Helpers\ClassificationBadgeHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectClassificationRegistry;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders project tasks and handles task actions.
 */
final class Tasks {
	/**
	 * Project manager service.
	 *
	 * @var DomainProjectManager
	 */
	private DomainProjectManager $projects;

	/**
	 * Project permission service.
	 *
	 * @var ProjectPermissions
	 */
	private ProjectPermissions $permissions;

	/**
	 * Task repository.
	 *
	 * @var TaskRepository
	 */
	private TaskRepository $repository;

	/**
	 * Task service.
	 *
	 * @var TaskService
	 */
	private TaskService $service;

	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects Project manager service.
	 * @param ProjectPermissions|null $permissions Project permission service.
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->repository = new TaskRepository();
		$this->service = new TaskService($this->repository, $this->projects->repository(), $this->permissions);
	}

	/**
	 * Render project tasks.
	 *
	 * @param Project $project Project record.
	 * @return void
	 */
	public function render(Project $project): void {
		$tasks = $this->repository->for_project($project->get_id());
		$can_edit = $this->permissions->can_edit($project);
		$milestones = (new MilestoneRepository())->for_project($project->get_id());
		$milestone_names = [];
		foreach ($milestones as $milestone) {
			$milestone_names[$milestone->get_id()] = $milestone->get_title();
		}
		$task_rows = [];
		$datatable_rows = [];
		$task_position = 0;
		foreach ($tasks as $task) {
			$assignee = $task->get_assignee_id() ? get_user_by("id", $task->get_assignee_id()) : false;
			$task_rows[] = [
				"id" => $task->get_id(),
				"url" => "",
				"title" => $task->get_title(),
				"description" => $task->get_description(),
				"milestone" => $milestone_names[$task->get_milestone_id() ?? 0] ?? "",
				"assignee" => $assignee ? $assignee->display_name : __("Unassigned", "projectpress"),
				"priority" => $this->humanise($task->get_priority()),
				"start_date" => $task->get_start_date()
					? DateTimeHelper::format_date($task->get_start_date(), $project->get_id())
					: "",
				"due_date" => $task->get_due_date() ? DateTimeHelper::format_date($task->get_due_date(), $project->get_id()) : "",
				"progress" => "done" === $task->get_status() ? 100 : ("in_progress" === $task->get_status() ? 50 : 0),
				"status" => $this->humanise($task->get_status()),
				"status_raw" => $task->get_status(),
				"position" => $task_position++,
			];
			$actions = "";
			if ($can_edit) {
				ob_start();
				?>
				<?php echo FormFieldHelper::button(
					FAHelper::icon("pen-to-square"),
					[
						"type" => "button",
						"class" => "btn-sm btn-outline-primary",
						"data-bs-toggle" => "modal",
						"data-bs-target" => "#projectpress-task-edit-wizard-" . absint($task->get_id()),
						"aria-label" => esc_attr__("Edit task", "projectpress"),
					]
				); ?>
				<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="d-inline">
					<?php echo FormFieldHelper::input(
						"action", 
						"projectpress_workspace_task_delete", 
						[
							"type" => "hidden"
						]
					); ?>
					<?php echo FormFieldHelper::input(
						"project_id", 
						(string) $project->get_id(), 
						[
							"type" => "hidden"
						]
					); ?>
					<?php echo FormFieldHelper::input(
						"task_id", 
						(string) $task->get_id(), 
						[
							"type" => "hidden"
						]
					); ?>
					<?php wp_nonce_field("projectpress_workspace_task_delete"); ?>
					<?php echo FormFieldHelper::button(
						FAHelper::icon("trash"),
						[
							"type" => "submit", 
							"class" => "btn-sm btn-outline-danger"
						]
					); ?>
				</form>
				<?php
				$actions = ob_get_clean();
			}
			$title = '<strong>' . esc_html($task->get_title()) . '</strong>';
			if ("" !== $task->get_description()) {
				$title .= '<div class="text-secondary small text-truncate" style="max-width:280px;">'
					. esc_html($task->get_description()) . '</div>';
			}
			$datatable_rows[] = [
				"task_id" => (string) $task->get_id(),
				"title" => $title,
				"status" => ClassificationBadgeHelper::render("pp_status", $task->get_status()),
				"priority" => ClassificationBadgeHelper::render("pp_priority", $task->get_priority()),
				"milestone" => $milestone_names[$task->get_milestone_id() ?? 0] ?? "—",
				"assignee" => $assignee ? $assignee->display_name : __("Unassigned", "projectpress"),
				"start_date" => $task->get_start_date() ? DateTimeHelper::format_date($task->get_start_date(), $project->get_id()) : "—",
				"due_date" => $task->get_due_date() ? DateTimeHelper::format_date($task->get_due_date(), $project->get_id()) : "—",
				"actions" => $actions,
			];
		}
		?>
		<section class="ppw-page" data-ppw-page="tasks" data-ppw-default-view="list">
			<div class="card">
				<div class="card-header">
					<div class="ppw-heading">
						<div>
							<h2><?php esc_html_e("Tasks", "projectpress"); ?></h2>
							<p><?php esc_html_e("Manage project work", "projectpress"); ?></p>
						</div>
						<?php if (!$can_edit): ?>
							<span class="badge text-bg-secondary"><?php esc_html_e("Read only", "projectpress"); ?></span>
						<?php endif; ?>
					</div>
				</div>
				<div class="card-body">
					<div class="ppw-toolbar">
						<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
							<?php echo FormFieldHelper::button(
								__("List", "projectpress"),
								[
									"type" => "button",
									"class" => "ppw-view-button is-active",
									"data-ppw-switch" => "list",
									"aria-pressed" => "true"
								]
							); ?>
							<?php echo FormFieldHelper::button(
								__("Board", "projectpress"),
								[
									"type" => "button",
									"class" => "ppw-view-button",
									"data-ppw-switch" => "board",
									"aria-pressed" => "false"
								]
							); ?>
							<?php echo FormFieldHelper::button(
								__("Timeline", "projectpress"),
								[
									"type" => "button",
									"class" => "ppw-view-button",
									"data-ppw-switch" => "timeline",
									"aria-pressed" => "false"
								]
							); ?>
						</div>
						<label class="ppw-search">
							<span class="screen-reader-text"><?php esc_html_e("Search records", "projectpress"); ?></span>
							<input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e("Search…", "projectpress"); ?>">
						</label>
						
					</div>
					<div class="ppw-panel" data-ppw-panel="list">
						<?php if (empty($tasks)): ?>
							<p class="text-secondary mb-0">
								<?php esc_html_e("No tasks have been created for this project.", "projectpress"); ?>
							</p>
						<?php else: ?>
							<div class="table-responsive">
								<?php
									$task_columns = [
										[
											"field" => "task_id",
											"title" => __("Task ID", "projectpress"),
											"visible" => false,
											"searchable" => false,
											"orderable" => false,
										],
										[
											"field" => "title", 
											"title" => __("Task", "projectpress"), 
											"escape" => false, 
											"defaultContent" => ""
										],
										[
											"field" => "status", 
											"title" => __("Status", "projectpress"), 
											"escape" => false, 
											"defaultContent" => ""
										],
										[
											"field" => "priority", 
											"title" => __("Priority", "projectpress"), 
											"escape" => false, 
											"defaultContent" => ""
										],
										[
											"field" => "milestone", 
											"title" => __("Milestone", "projectpress"), 
											"defaultContent" => "—"
										],
										[
											"field" => "assignee", 
											"title" => __("Assignee", "projectpress"), 
											"defaultContent" => __("Unassigned", "projectpress")
										],
										[
											"field" => "start_date",
											"title" => __("Start", "projectpress"),
											"defaultContent" => "—",
										],
										[
											"field" => "due_date", 
											"title" => __("Due", "projectpress"), 
											"defaultContent" => "—"
										],
									];
									if ($can_edit) {
										$task_columns[] = [
											"field" => "actions",
											"title" => __("Actions", "projectpress"),
											"searchable" => false,
											"orderable" => false,
											"escape" => false,
											"className" => "text-end",
											"defaultContent" => "",
										];
									}
									echo DataTablesHelper::table(
										"projectpress-project-tasks-table",
										$task_columns,
										$datatable_rows,
										[
											"class" => "table align-middle mb-0",
											"pageLength" => 25,
											"responsive" => true,
										]
									);
								?>
							</div>
						<?php endif; ?>
					</div>
					<div class="ppw-panel" data-ppw-panel="board" hidden>
						<?php
							$status_choices = ProjectClassificationRegistry::choices("pp_status", "task");
							KanbanHelper::render(
								$task_rows,
								$status_choices,
								[
									"project_id" => $project->get_id(),
									"classification_module" => "task",
									"can_edit" => $can_edit,
									"update_url" => admin_url("admin-ajax.php"),
									"nonce" => wp_create_nonce("projectpress_kanban_move"),
									"action" => "projectpress_kanban_move",
									"id" => "pp-kanban-project-" . absint($project->get_id()),
								],
							);
						?>
					</div>
					<div class="ppw-panel" data-ppw-panel="timeline" hidden>
						<?php
						$roadmap_items = [];
						foreach ($tasks as $task) {
							$start = $task->get_start_date() ? substr($task->get_start_date(), 0, 10) : "";
							$end = $task->get_due_date() ? substr($task->get_due_date(), 0, 10) : "";
							$roadmap_items[] = [
								"id" => "task:" . $task->get_id(),
								"entity_type" => "task",
								"entity_id" => $task->get_id(),
								"parent_id" => $task->get_parent_task_id()
									? "task:" . $task->get_parent_task_id()
									: "",
								"title" => $task->get_title(),
								"start" => $start,
								"end" => $end,
								"status" => $task->get_status(),
								"group" => $this->humanise($task->get_status()),
								"assignee" => $task->get_assignee_id() ? (string) get_the_author_meta("display_name", $task->get_assignee_id()) : __("Unassigned", "projectpress"),
								"progress" => "done" === $task->get_status() ? 100 : ("in_progress" === $task->get_status() ? 50 : 0),
								"colour" => "#1461c2",
								"scheduled" => "" !== $start && "" !== $end,
								"editable" => $can_edit,
								"type" => "task",
							];
						}
						echo RoadmapHelper::render(
							"projectpress-tasks-roadmap-" . absint($project->get_id()),
							$roadmap_items,
							[
								"title" => __("Task Timeline", "projectpress"),
								"editable" => $can_edit,
								"zoom" => "month",
								"group_by" => "none",
								"save_action" => "projectpress_roadmap_save",
								"nonce_action" => "projectpress_roadmap_save",
								"save_callback" => static function (string $id, string $start, string $end) use ($project): bool|\WP_Error {
									$parts = explode(":", $id, 2);
									if (2 !== count($parts) || "task" !== $parts[0]) {
										return new \WP_Error("projectpress_task_timeline_invalid", __("Invalid task.", "projectpress"));
									}
									$repository = new TaskRepository();
									$task = $repository->find(absint($parts[1]));
									if (!$task || $task->get_project_id() !== $project->get_id()) {
										return new \WP_Error("projectpress_task_timeline_not_found", __("Task not found.", "projectpress"));
									}
									$permissions = new ProjectPermissions();
									$service = new TaskService(
										$repository,
										\ProjectPress\Includes\Project\ProjectManager::get_instance()->repository(),
										$permissions,
									);
									$result = $service->update($task, ["start_date" => $start, "due_date" => $end]);
									return is_wp_error($result) ? $result : true;
								},
							],
						);
						?>
					</div>
				</div>
			</div>
		</section>
		<?php
		$task_wizard = new TaskWizard();
		$task_wizard->render($project);
		foreach ($tasks as $task) {
			$task_wizard->render($project, $task);
		}
	}

	/**
	 * Handle a Kanban task move request.
	 *
	 * @return void
	 */
	public function handle_kanban_move(): void {
		check_ajax_referer("projectpress_kanban_move", "_wpnonce");

		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$task_id = RequestHelper::integer($_POST, "task_id", 0);
		$status = RequestHelper::key($_POST, "status", "");
		$position = RequestHelper::integer($_POST, "position", 0);

		$task = $this->repository->find($task_id);
		if (!$task || $task->get_project_id() !== $project_id) {
			wp_send_json_error(["message" => __("Task not found.", "projectpress")], 404);
		}
		if (!in_array($status, TaskService::statuses(), true)) {
			wp_send_json_error(["message" => __("The task status is invalid.", "projectpress")], 422);
		}

		$result = $this->service->update($task, ["status" => $status]);
		if (is_wp_error($result)) {
			wp_send_json_error(["message" => $result->get_error_message()], 403);
		}

		$this->repository->update($task_id, [
			"sort_order" => max(0, $position),
			"updated_by" => get_current_user_id(),
			"updated_at" => current_time("mysql", true),
		]);
		$raw_positions = json_decode(wp_unslash((string) ($_POST["positions"] ?? "[]")), true);
		if (is_array($raw_positions)) {
			foreach ($raw_positions as $ordered) {
				$ordered_task_id = absint($ordered["task_id"] ?? 0);
				$ordered_position = absint($ordered["position"] ?? 0);
				if ($ordered_task_id < 1) {
					continue;
				}
				$ordered_task = $this->repository->find($ordered_task_id);
				if (!$ordered_task || $ordered_task->get_project_id() !== $project_id) {
					continue;
				}
				$this->repository->update($ordered_task_id, [
					"sort_order" => $ordered_position,
					"updated_by" => get_current_user_id(),
					"updated_at" => current_time("mysql", true),
				]);
			}
		}
		$status_term = get_term_by("slug", $status, "pp_status");
		if (!$status_term instanceof \WP_Term) {
			$status_term = get_term_by("slug", str_replace("_", "-", $status), "pp_status");
		}
		$status_name = $status_term instanceof \WP_Term ? $status_term->name : ucwords(str_replace("_", " ", $status));
		$status_colour = $status_term instanceof \WP_Term
			? sanitize_hex_color((string) get_term_meta($status_term->term_id, "_pp_colour", true))
			: "";
		if ("" === $status_colour) {
			$status_colour = "#64748b";
		}
		wp_send_json_success([
			"status" => $status,
			"status_name" => $status_name,
			"status_colour" => $status_colour,
			"position" => $position,
			"task_id" => $task_id,
		]);
	}

	/**
	 * Handle a task creation request.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_task_save");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$result = $this->service->create($project_id, [
			"title" => RequestHelper::text($_POST, "title", ""),
			"description" => RequestHelper::text($_POST, "description", ""),
			"status" => RequestHelper::key($_POST, "status", "todo"),
			"priority" => RequestHelper::key($_POST, "priority", "normal"),
			"assignee_id" => RequestHelper::integer($_POST, "assignee_id", 0),
			"start_date" => RequestHelper::text( $_POST, "start_date", "" ),
			"due_date" => RequestHelper::text($_POST, "due_date", ""),
		]);
		$this->redirect($project_id, $result);
	}

	/**
	 * Handle a task deletion request.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		check_admin_referer("projectpress_workspace_task_delete");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$task = $this->repository->find(RequestHelper::integer($_POST, "task_id", 0));
		if (!$task || $task->get_project_id() !== $project_id) {
			$this->redirect(
				$project_id,
				new WP_Error("projectpress_task_not_found", __("Task not found.", "projectpress")),
			);
		}
		$this->redirect($project_id, $this->service->delete($task));
	}

	/**
	 * Redirect to the tasks workspace tab.
	 *
	 * @param int $project_id Project identifier.
	 * @param mixed $result Operation result.
	 * @return void
	 */
	private function redirect(int $project_id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "projects",
				"id" => absint($project_id),
				"p" => "tasks",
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
	 * Convert a machine value to a human-readable label.
	 *
	 * @param string $v Machine value.
	 * @return string
	 */
	private function humanise(string $v): string {
		return ucwords(str_replace("_", " ", $v));
	}

	/**
     * Render the actions modal for a wiki or wiki page.
     *
     * @param string $action_type The type of action (e.g., 'delete-wiki').
     * @param array $task The task data.
     * @return void
     * @since 1.0.0
     */
    private function render_actions_modal(): void {
        ?>

		<div class="modal fade" id="projectpress-actions-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<div class="modal-header">
						<h5 class="modal-title" data-actions-modal-title><?php esc_html_e("Confirm Action", "projectpress"); ?></h5>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<form id="projectpress-actions-form" method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<input type="hidden" name="projectpress_task_nonce" value="" />
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="projectpress_task_id" value="0" />
						<div class="modal-body">
							<h5 data-actions-modal-body>
								<?php esc_html_e("Are you sure you want to delete this task?", "projectpress"); ?>
							</h5>

						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
                                __("Cancel", "projectpress"),
                                [
                                    "type" => "button",
                                    "class" => "btn btn-outline-secondary",
                                    "data-bs-dismiss" => "modal",
                                ]
                            ); ?>
							<?php echo FormFieldHelper::button(
                                __("Delete", "projectpress"),
                                [
                                    "type" => "submit",
                                    "class" => "btn btn-outline-danger",
                                    "data-actions-modal-submit" => "",
                                ]
                            ); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
    }
}
