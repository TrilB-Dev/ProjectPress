<?php
/**
 * Project tasks workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\TaskService;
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
		?>
		<div class="row g-4">
			<div class="col-xl-8">
				<div class="card card-body">
					<div class="d-flex justify-content-between align-items-center mb-3">
						<h2 class="h4 mb-0">
							<?php esc_html_e("Tasks", "projectpress"); ?>
						</h2>
						<?php if (!$can_edit): ?>
							<span class="badge text-bg-secondary">
								<?php esc_html_e("Read only", "projectpress"); ?>
							</span>
						<?php endif; ?>
					</div>

					<?php if (empty($tasks)): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("No tasks have been created for this project.", "projectpress"); ?>
						</p>
					<?php endif; ?>

					<?php foreach ($tasks as $task): ?>
						<?php
						$assignee = $task->get_assignee_id()
							? get_user_by("id", $task->get_assignee_id())
							: false;
						?>
						<div class="border rounded p-3 mb-3">
							<div class="d-flex flex-wrap justify-content-between gap-2">
								<div>
									<strong><?php echo esc_html($task->get_title()); ?></strong>
									<?php if ("" !== $task->get_description()): ?>
										<div class="text-secondary small">
											<?php echo esc_html($task->get_description()); ?>
										</div>
									<?php endif; ?>
								</div>
								<div>
									<span class="badge text-bg-light">
										<?php echo esc_html($this->humanise($task->get_status())); ?>
									</span>
									<span class="badge text-bg-light">
										<?php echo esc_html($this->humanise($task->get_priority())); ?>
									</span>
								</div>
							</div>

							<div class="small text-secondary mt-2">
								<?php
								echo esc_html(
									$assignee
										? sprintf(__("Assigned to %s", "projectpress"), $assignee->display_name)
										: __("Unassigned", "projectpress"),
								);
								if ($task->get_due_date()):
									?>
									·
									<?php
									echo esc_html(
										sprintf(__("Due %s", "projectpress"), substr($task->get_due_date(), 0, 10)),
									);
								endif;
								?>
							</div>

							<?php if ($can_edit): ?>
								<form
									class="mt-2"
									method="post"
									action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
								>
									<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_task_delete', array( 'type' => 'hidden' ) ); ?>
									<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
									<?php echo FormFieldHelper::input( 'task_id', (string) $task->get_id(), array( 'type' => 'hidden' ) ); ?>
									<?php wp_nonce_field("projectpress_workspace_task_delete"); ?>

									<?php echo FormFieldHelper::button(
										__( "Delete", "projectpress" ),
										array( 'type' => 'submit', 'class' => 'btn-sm btn-outline-danger' )
									); ?>
								</form>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="col-xl-4">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Create Task", "projectpress"); ?>
					</h2>

					<?php if (!$can_edit): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("You do not have permission to create tasks in this project.", "projectpress"); ?>
						</p>
					<?php else: ?>
						<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
							<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_task_save', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field("projectpress_workspace_task_save"); ?>

							<?php echo FormFieldHelper::label( 'task-title', __( "Title", "projectpress" ) ); ?>
							<?php echo FormFieldHelper::text_input( 'title', '', array( 'id' => 'task-title', 'required' => true ) ); ?>

							<?php echo FormFieldHelper::label( 'task-description', __( "Description", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php echo FormFieldHelper::textarea( 'description', '', array( 'id' => 'task-description', 'rows' => 4 ) ); ?>

							<?php echo FormFieldHelper::label( 'task-status', __( "Status", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php
							$status_options = array();
							foreach ( TaskService::statuses() as $value ) {
								$status_options[ $value ] = $this->humanise( $value );
							}
							echo FormFieldHelper::select( 'status', $status_options, '', array( 'id' => 'task-status' ) );
							?>

							<?php echo FormFieldHelper::label( 'task-priority', __( "Priority", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php
							$priority_options = array();
							foreach ( TaskService::priorities() as $value ) {
								$priority_options[ $value ] = $this->humanise( $value );
							}
							echo FormFieldHelper::select( 'priority', $priority_options, '', array( 'id' => 'task-priority' ) );
							?>

							<?php echo FormFieldHelper::label( 'task-assignee', __( "Assignee User ID", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php echo FormFieldHelper::input( 'assignee_id', '', array( 'id' => 'task-assignee', 'type' => 'number', 'min' => 1 ) ); ?>

							<?php echo FormFieldHelper::label( 'task-due', __( "Due date", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php echo FormFieldHelper::input( 'due_date', '', array( 'id' => 'task-due', 'type' => 'date' ) ); ?>

							<?php echo FormFieldHelper::button(
								__( "Create Task", "projectpress" ),
								array( 'type' => 'submit', 'class' => 'btn-primary mt-3' )
							); ?>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php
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
			["page" => "projectpress", "group" => "projects", "project_id" => absint($project_id), "tab" => "tasks"],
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
}
