<?php
/**
 * Project task creation wizard.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\Core\TeamRepository;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Project\Work\TaskDependencyRepository;
use ProjectPress\Includes\Project\Work\TaskDependencyService;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Project\Work\Task;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders and handles the project task creation wizard.
 */
final class TaskWizard {
	/**
	 * Domain project manager instance.
	 * 
	 * @var DomainProjectManager
	 * @since 1.0.0
	 */
	private DomainProjectManager $projects;
	/**
	 * Project repository instance.
	 * 
	 * @var ProjectRepository
	 * @since 1.0.0
	 */
	private ProjectRepository $project_repository;
	/**
	 * Project permissions instance.
	 * 
	 * @var ProjectPermissions
	 * @since 1.0.0
	 */
	private ProjectPermissions $permissions;
	/**
	 * Task repository instance.
	 * 
	 * @var TaskRepository
	 * @since 1.0.0
	 */
	private TaskRepository $tasks;
	/**
	 * Task service instance.
	 * 
	 * @var TaskService
	 * @since 1.0.0
	 */
	private TaskService $task_service;
	/**
	 * Milestone repository instance.
	 * 
	 * @var MilestoneRepository
	 * @since 1.0.0
	 */
	private MilestoneRepository $milestones;
	/**
	 * Task dependency repository instance.
	 * 
	 * @var TaskDependencyRepository
	 * @since 1.0.0
	 */
	private TaskDependencyRepository $dependencies;
	/**
	 * Task dependency service instance.
	 * 
	 * @var TaskDependencyService
	 * @since 1.0.0
	 */
	private TaskDependencyService $dependency_service;
	/**
	 * Team repository instance.
	 *
	 * @var TeamRepository
	 */
	private TeamRepository $teams;
	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects Domain project manager instance.
	 * @param ProjectPermissions|null $permissions Project permissions instance.
	 * @since 1.0.0
	 */
	public function __construct(
		?DomainProjectManager $projects = null,
		?ProjectPermissions $permissions = null,
	) {
		/**
		 * Initialize the task wizard.
		 * 
		 * @since 1.0.0
		 */
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		/**
		 * Initialize the project repository.
		 *
		 * @since 1.0.0
		 */
		$this->project_repository = $this->projects->repository();
		/**
		 * Initialize the project permissions.
		 *
		 * @since 1.0.0
		 */
		$this->permissions = $permissions ?? new ProjectPermissions();
		/**
		 * Initialize the task repository.
		 *
		 * @since 1.0.0
		 */
		$this->tasks = new TaskRepository();
		/**
		 * Initialize the task service.
		 *
		 * @since 1.0.0
		 */
		$this->task_service = new TaskService(
			$this->tasks,
			$this->project_repository,
			$this->permissions,
		);
		/**
		 * Initialize the milestone repository.
		 *
		 * @since 1.0.0
		 */
		$this->milestones = new MilestoneRepository();
		/**
		 * Initialize the task dependency repository.
		 *
		 * @since 1.0.0
		 */
		$this->dependencies = new TaskDependencyRepository();
		/**
		 * Initialize the task dependency service.
		 *
		 * @since 1.0.0
		 */
		$this->dependency_service = new TaskDependencyService(
			$this->dependencies,
			$this->tasks,
			$this->project_repository,
			$this->permissions,
		);
		$this->teams = new TeamRepository();
	}

	/**
	 * Render the task wizard modal and trigger button.
	 *
	 * @param Project $project Project record.
	 * @return void
	 * @since 1.0.0
	 */
	public function render(Project $project, ?Task $task = null): void {
		if (!$this->permissions->can_edit($project)) {
			return;
		}

		$project_id = $project->get_id();
		$editing = null !== $task;
		$modal_id = $editing
			? "projectpress-task-edit-wizard-" . absint($task->get_id())
			: "projectpress-task-wizard-" . absint($project_id);
		$user_choices = [" " => __("Unassigned", "projectpress")];
		foreach (get_users(["orderby" => "display_name", "fields" => ["ID", "display_name"]]) as $user) {
			$user_choices[(string) $user->ID] = $user->display_name;
		}
		$milestone_choices = [" " => __("No parent milestone", "projectpress")];
		foreach ($this->milestones->for_project($project_id) as $milestone) {
			$milestone_choices[(string) $milestone->get_id()] = $milestone->get_title();
		}
		$parent_choices = [" " => __("No parent task", "projectpress")];
		foreach ($this->tasks->for_project($project_id) as $task) {
			$parent_choices[(string) $task->get_id()] = $task->get_title();
		}

		$status_choices = [];
		foreach (TaskService::statuses() as $status) {
			$status_choices[$status] = ucwords(str_replace("_", " ", $status));
		}
		$priority_choices = [];
		foreach (TaskService::priorities() as $priority) {
			$priority_choices[$priority] = ucwords(str_replace("_", " ", $priority));
		}
		$selected_status = $editing ? $task->get_status() : "todo";
		$selected_priority = $editing ? $task->get_priority() : "normal";
		$selected_parent = $editing ? (string) ($task->get_parent_task_id() ?? "") : "";
		$selected_milestone = $editing ? (string) ($task->get_milestone_id() ?? "") : "";
		$selected_assignee = $editing ? (string) ($task->get_assignee_id() ?? "") : "";
		$team_choices = [" " => __("Select a team", "projectpress")];
		$team_member_choices = [];
		$selected_team = "";
		foreach ($this->teams->for_project($project_id) as $assignment) {
			$team_id = absint($assignment["team_id"] ?? 0);
			$team = $this->teams->find($team_id);
			if (!$team) {
				continue;
			}
			$team_choices[(string) $team_id] = (string) $team["team_name"];
			$member_choices = [" " => __("Unassigned", "projectpress")];
			$member_ids = [];
			foreach ($this->teams->members($team_id) as $member) {
				$member_ids[absint($member["user_id"] ?? 0)] = true;
			}
			$owner_id = absint($team["owner_id"] ?? 0);
			if ($owner_id > 0) {
				$member_ids[$owner_id] = true;
			}
			foreach (array_keys($member_ids) as $member_id) {
				$user = get_user_by("id", $member_id);
				if ($user) {
					$member_choices[(string) $member_id] = $user->display_name;
				}
			}
			$team_member_choices[(string) $team_id] = $member_choices;
			if ($editing && $selected_assignee !== "" && isset($member_ids[absint($selected_assignee)])) {
				$selected_team = (string) $team_id;
			}
		}
		$selected_start = $editing && $task->get_start_date()
			? substr($task->get_start_date(), 0, 10)
			: "";
		$selected_due = $editing && $task->get_due_date()
			? substr($task->get_due_date(), 0, 10)
			: "";
		$selected_dependency = "";
		if ($editing) {
			foreach ($this->dependencies->for_project($project_id) as $edge) {
				if ((int) ($edge["successor_task_id"] ?? 0) === $task->get_id()) {
					$selected_dependency = (string) (int) ($edge["predecessor_task_id"] ?? 0);
					break;
				}
			}
		}
		?>
		<div class="modal fade pp-task-wizard" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-hidden="true" data-pp-task-wizard>
			<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" data-wizard-form novalidate>
						<div class="modal-header">
							<div>
								<h2 class="modal-title fs-5">
									<?php echo $editing ? esc_html__("Edit Task", "projectpress") : esc_html__("Create Task", "projectpress"); ?>
								</h2>
								<small class="text-secondary" data-step-label><?php esc_html_e("Step 1 of 4", "projectpress"); ?></small>
							</div>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="progress rounded-0" style="height:5px">
							<div class="progress-bar" data-progress style="width:25%"></div>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input(
								"action", 
								$editing ? "projectpress_task_wizard_update" : "projectpress_task_wizard_create", 
								[
									"type" => "hidden"
								]
							); ?>
							<?php echo FormFieldHelper::input(
								"project_id", 
								(string) $project_id, 
								[
									"type" => "hidden"
								]
							); ?>
							<?php if ($editing): ?>
								<?php echo FormFieldHelper::input(
									"task_id",
									(string) $task->get_id(),
									["type" => "hidden"]
								); ?>
							<?php endif; ?>
							<?php wp_nonce_field(
								$editing
									? "projectpress_task_wizard_update_" . $project_id . "_" . $task->get_id()
									: "projectpress_task_wizard_create_" . $project_id
							); ?>

							<section data-step="0">
								<h3 class="h6 mb-3">
									<?php esc_html_e("Task Details", "projectpress"); ?>
								</h3>
								<?php echo FormFieldHelper::label(
									$modal_id . "-title", 
									__("Task title", "projectpress")
								); ?>
								<?php echo FormFieldHelper::text_input(
									"title", 
									$editing ? $task->get_title() : "",
									[
										"id" => $modal_id . "-title", 
										"required" => true, 
										"maxlength" => 200, 
										"class" => "w-100"
									]
								); ?>
								<?php echo FormFieldHelper::label(
									$modal_id . "-description", 
									__("Description", "projectpress"), 
									[
										"class" => "mt-3"
									]
								); ?>
								<?php echo FormFieldHelper::textarea(
									"description", 
									$editing ? $task->get_description() : "",
									[
										"id" => $modal_id . "-description", 
										"rows" => 4, 
										"class" => "w-100"
									]
								); ?>
								<div class="row g-3 mt-1">
									<div class="col-md-6">
										<?php echo FormFieldHelper::label(
											$modal_id . "-status", 
											__("Status", "projectpress")
										); ?>
										<?php echo FormFieldHelper::bootstrap_select(
											"status",
											[
												"id" => $modal_id . "-status",
												"data" => $status_choices,
												"selected" => $selected_status,
												"width" => "100%",
												"container" => "body",
											]
										); ?>
									</div>
									<div class="col-md-6">
										<?php echo FormFieldHelper::label(
											$modal_id . "-priority", 
											__("Priority", "projectpress")
										); ?>
										<?php echo FormFieldHelper::bootstrap_select(
											"priority",
											[
												"id" => $modal_id . "-priority",
												"data" => $priority_choices,
												"selected" => $selected_priority,
												"width" => "100%",
												"container" => "body",
											]
										); ?>
									</div>
								</div>
							</section>
							<section data-step="1" hidden>
								<h3 class="h6 mb-3">
									<?php esc_html_e("Organisation", "projectpress"); ?>
								</h3>
								<?php echo FormFieldHelper::label(
									$modal_id . "-parent", 
									__("Parent task", "projectpress")
								); ?>
								<?php echo FormFieldHelper::bootstrap_select(
									"parent_task_id", 
									[
										"id" => $modal_id . "-parent", 
										"data" => $parent_choices, 
										"selected" => $selected_parent,
										"live_search" => true, 
										"container" => "body"
									]
								); ?>
								<?php echo FormFieldHelper::label(
									$modal_id . "-milestone", 
									__("Milestone", "projectpress"), 
									[
										"class" => "mt-3"
									]
								); ?>
								<?php echo FormFieldHelper::bootstrap_select(
									"milestone_id", 
									[
										"id" => $modal_id . "-milestone", 
										"data" => $milestone_choices, 
										"selected" => $selected_milestone,
										"live_search" => true, 
										"container" => "body"
									]
								); ?>
							</section>
							<section data-step="2" hidden>
								<h3 class="h6 mb-3">
									<?php esc_html_e("Assignment", "projectpress"); ?>
								</h3>
								<?php echo FormFieldHelper::label(
									$modal_id . "-team-assignee", 
									__("Assigned Team", "projectpress")
								); ?>
								<?php echo FormFieldHelper::bootstrap_select(
									"team_id", 
									[
										"id" => $modal_id . "-team-assignee", 
										"data" => $team_choices, 
										"selected" => $selected_team,
										"live_search" => true, 
										"container" => "body"
									]
								); ?>
								<div
									id="<?php echo esc_attr($modal_id . '-team-assignee-container'); ?>"
									class="mt-3"
									data-team-assignee-container
									data-team-member-options="<?php echo esc_attr(wp_json_encode($team_member_choices)); ?>"
									<?php echo "" === $selected_team ? "hidden" : ""; ?>
								>
									<?php echo FormFieldHelper::label(
										$modal_id . "-assignee", 
										__("Assignee", "projectpress")
									); ?>
									<?php echo FormFieldHelper::bootstrap_select(
										"assignee_id", 
										[
											"id" => $modal_id . "-assignee", 
											"data" => $team_member_choices[$selected_team] ?? [" " => __("Unassigned", "projectpress")], 
											"selected" => $selected_assignee,
											"live_search" => true, 
											"container" => "body"
										]
									); ?>
								</div>
							</section>
							<section data-step="3" hidden>
								<h3 class="h6 mb-3">
									<?php esc_html_e("Scheduling", "projectpress"); ?>
								</h3>
								<div class="row g-3">
									<div class="col-md-6">
										<?php echo FormFieldHelper::label(
											$modal_id . "-start", 
											__("Start date", "projectpress")
										); ?>
										<?php echo FormFieldHelper::input(
											"start_date", 
											$selected_start,
											[
												"id" => $modal_id . "-start", 
												"type" => "date",
												"class" => "w-100"
											]
										); ?>
									</div>
									<div class="col-md-6">
										<?php echo FormFieldHelper::label(
											$modal_id . "-due", 
											__("Due date", "projectpress")
										); ?>
										<?php echo FormFieldHelper::input(
											"due_date", 
											$selected_due,
											[
												"id" => $modal_id . "-due", 
												"type" => "date",
												"class" => "w-100"
											]
										); ?>
									</div>
								</div>
								<?php
								$dependency_choices = [" " => __("No blocked-by task", "projectpress")];
								foreach ($this->tasks->for_project($project_id) as $task) {
									$dependency_choices[(string) $task->get_id()] = $task->get_title();
								}
								?>
								<?php echo FormFieldHelper::label(
									$modal_id . "-dependency", 
									__("Blocked by task", "projectpress"), 
									[
										"class" => "mt-3"
									]
								); ?>
								<?php echo FormFieldHelper::bootstrap_select(
									"dependency_id", 
									[
										"id" => $modal_id . "-dependency", 
										"data" => $dependency_choices, 
										"selected" => $selected_dependency,
										"live_search" => true, 
										"container" => "body"
									]
								); ?>
							</section>
							<div class="alert alert-danger mt-3 mb-0" role="alert" data-error hidden></div>
						</div>
						<div class="modal-footer justify-content-between">
							<?php echo FormFieldHelper::button(
								__("Cancel", "projectpress"),
								[
									"type" => "button",
									"class" => "btn btn-outline-secondary",
									"data-bs-dismiss" => "modal"
								]
							); ?>
							<div class="d-flex gap-2">
								<?php echo FormFieldHelper::button(
									__("Back", "projectpress"),
									 [
										"type" => "button", 
										"class" => "btn btn-outline-secondary", 
										"data-prev" => true, 
										"hidden" => true
									]
								); ?>
								<?php echo FormFieldHelper::button(
									__("Next", "projectpress"),
									[
										"type" => "button",
										"class" => "btn btn-primary",
										"data-next" => true
									]
								); ?>
								<?php echo FormFieldHelper::button(
									$editing ? __("Update Task", "projectpress") : __("Create Task", "projectpress"),
									[
										"type" => "submit",
										"class" => "btn btn-success",
										"data-submit" => true,
										"hidden" => true
									]
								); ?>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle task wizard creation.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_save(): void {
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$task_id = RequestHelper::integer($_POST, "task_id", 0);
		$editing = $task_id > 0;
		check_admin_referer(
			$editing
				? "projectpress_task_wizard_update_" . $project_id . "_" . $task_id
				: "projectpress_task_wizard_create_" . $project_id,
		);
		$project = $this->projects->find($project_id);
		if (!$project || !$this->permissions->can_edit($project)) {
			wp_safe_redirect(add_query_arg(["project_error" => rawurlencode(__("Permission denied.", "projectpress"))], $this->tasks_url($project_id)));
			exit();
		}
		$team_id = RequestHelper::integer($_POST, "team_id", 0);
		$assignee_id = RequestHelper::integer($_POST, "assignee_id", 0);
		if ($team_id > 0) {
			$team = $this->teams->find($team_id);
			if (!$team) {
				wp_safe_redirect(add_query_arg(["project_error" => rawurlencode(__("The selected team is invalid.", "projectpress"))], $this->tasks_url($project_id)));
				exit();
			}
			$member_ids = [];
			foreach ($this->teams->members($team_id) as $member) {
				$member_ids[absint($member["user_id"] ?? 0)] = true;
			}
			$owner_id = absint($team["owner_id"] ?? 0);
			if ($owner_id > 0) {
				$member_ids[$owner_id] = true;
			}
			if ($assignee_id > 0 && !isset($member_ids[$assignee_id])) {
				wp_safe_redirect(add_query_arg(["project_error" => rawurlencode(__("The selected assignee is not a member of the selected team.", "projectpress"))], $this->tasks_url($project_id)));
				exit();
			}
		}

		$input = [
			"title" => RequestHelper::text($_POST, "title", ""),
			"description" => RequestHelper::text($_POST, "description", ""),
			"status" => RequestHelper::key($_POST, "status", "todo"),
			"priority" => RequestHelper::key($_POST, "priority", "normal"),
			"assignee_id" => $assignee_id,
			"start_date" => RequestHelper::text($_POST, "start_date", ""),
			"due_date" => RequestHelper::text($_POST, "due_date", ""),
			"milestone_id" => RequestHelper::integer($_POST, "milestone_id", 0),
			"parent_task_id" => RequestHelper::integer($_POST, "parent_task_id", 0),
		];
		if ($editing) {
			$task = $this->tasks->find($task_id);
			$result = $task && $task->get_project_id() === $project_id
				? $this->task_service->update($task, $input)
				: new WP_Error("projectpress_task_not_found", __("Task not found.", "projectpress"));
		} else {
			$result = $this->task_service->create($project_id, $input);
		}
		if (!is_wp_error($result) && $result) {
			$successor_id = (int) $result->get_id();
			if ($editing) {
				foreach ($this->dependencies->for_project($project_id) as $edge) {
					if ((int) ($edge["successor_task_id"] ?? 0) === $successor_id) {
						$dependency = $this->dependencies->find((int) $edge["id"]);
						if ($dependency) {
							$deleted = $this->dependency_service->delete($dependency);
							if (is_wp_error($deleted)) {
								wp_safe_redirect(add_query_arg(["project_error" => rawurlencode($deleted->get_error_message())], $this->tasks_url($project_id)));
								exit();
							}
						}
					}
				}
			}
			$dependency_id = RequestHelper::integer($_POST, "dependency_id", 0);
			$dependency = $dependency_id > 0
				? $this->dependency_service->create(
					$project_id,
					$dependency_id,
					$successor_id,
					"FS",
					0,
				)
				: true;
			if (is_wp_error($dependency)) {
				wp_safe_redirect(add_query_arg(["project_error" => rawurlencode($dependency->get_error_message())], $this->tasks_url($project_id)));
				exit();
			}
		}
		if (is_wp_error($result)) {
			wp_safe_redirect(add_query_arg(["project_error" => rawurlencode($result->get_error_message())], $this->tasks_url($project_id)));
		} else {
			wp_safe_redirect(add_query_arg(["project_saved" => "1"], $this->tasks_url($project_id)));
		}
		exit();
	}
	/**
	 * Get the tasks URL for a project.
	 *
	 * @param int $project_id The project ID.
	 * @return string The tasks URL.
	 * @since 1.0.0
	 */
	private function tasks_url(int $project_id): string {
		return add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "projects",
				"id" => absint($project_id),
				"p" => "tasks",
			],
			admin_url("admin.php"),
		);
	}
}
