<?php
/**
 * Project milestones workspace controller.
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
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Project\Work\MilestoneService;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders project milestones and handles milestone actions.
 */
final class Milestones {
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
	 * Milestone repository.
	 *
	 * @var MilestoneRepository
	 */
	private MilestoneRepository $milestones;

	/**
	 * Milestone service.
	 *
	 * @var MilestoneService
	 */
	private MilestoneService $milestone_service;

	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects Project manager service.
	 * @param ProjectPermissions|null $permissions Project permission service.
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->milestones = new MilestoneRepository();
		$this->milestone_service = new MilestoneService(
			$this->milestones,
			$this->projects->repository(),
			$this->permissions,
		);
	}

	/**
	 * Render project milestones.
	 *
	 * @param Project $project Project record.
	 * @return void
	 */
	public function render(Project $project): void {
		$rows = $this->milestones->for_project($project->get_id());
		$can_edit = $this->permissions->can_edit($project);
		?>
		<div class="row g-4">
			<div class="col-xl-8">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Milestones", "projectpress"); ?>
					</h2>

					<?php if (empty($rows)): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("No milestones have been added yet.", "projectpress"); ?>
						</p>
					<?php endif; ?>

					<?php foreach ($rows as $milestone): ?>
						<div class="border rounded p-3 mb-3">
							<strong><?php echo esc_html($milestone->get_title()); ?></strong>
							<div class="text-secondary small mt-1">
								<?php echo esc_html(ucwords(str_replace("_", " ", $milestone->get_status()))); ?>
								<?php if ($milestone->get_target_date()):
									?>
									·
									<?php
									echo esc_html(
										sprintf(__("Target %s", "projectpress"), substr($milestone->get_target_date(), 0, 10)),
									);
								endif; ?>
							</div>
							<?php if ($can_edit):
								$this->delete_form($project, $milestone->get_id());
							endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="col-xl-4">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Add Milestone", "projectpress"); ?>
					</h2>
					<?php if (!$can_edit): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("This section is read only.", "projectpress"); ?>
						</p>
					<?php else:
						$this->render_form($project);
					endif; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the milestone creation form.
	 *
	 * @param Project $project Project record.
	 * @return void
	 */
	private function render_form(Project $project): void {
		?>
		<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
			<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_milestone_save', array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
			<?php wp_nonce_field("projectpress_workspace_milestone_save"); ?>

			<?php echo FormFieldHelper::label( 'milestone-title', __( "Title", "projectpress" ) ); ?>
			<?php echo FormFieldHelper::text_input( 'title', '', array( 'id' => 'milestone-title', 'required' => true ) ); ?>

			<?php echo FormFieldHelper::label( 'milestone-content', __( "Description", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
			<?php echo FormFieldHelper::textarea( 'content', '', array( 'id' => 'milestone-content', 'rows' => 4 ) ); ?>

			<?php echo FormFieldHelper::label( 'milestone-status', __( "Status", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
			<?php
			$status_options = array();
			foreach ( MilestoneService::statuses() as $status ) {
				$status_options[ $status ] = ucwords( str_replace( '_', ' ', $status ) );
			}
			echo FormFieldHelper::select( 'status', $status_options, '', array( 'id' => 'milestone-status' ) );
			?>

			<?php echo FormFieldHelper::label( 'milestone-target', __( "Target date", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
			<?php echo FormFieldHelper::input( 'target_date', '', array( 'id' => 'milestone-target', 'type' => 'date' ) ); ?>

			<?php echo FormFieldHelper::button( __( "Add", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-primary mt-3' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Render a milestone deletion form.
	 *
	 * @param Project $project Project record.
	 * @param int $id Milestone identifier.
	 * @return void
	 */
	private function delete_form(Project $project, int $id): void {
		?>
		<form
			class="mt-2"
			method="post"
			action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
		>
			<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_milestone_delete', array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
			<?php echo FormFieldHelper::input( 'record_id', (string) $id, array( 'type' => 'hidden' ) ); ?>
			<?php wp_nonce_field("projectpress_workspace_milestone_delete"); ?>

			<?php echo FormFieldHelper::button( __( "Delete", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-sm btn-outline-danger' ) ); ?>
		</form>
		<?php
	}

	/**
	 * Handle a milestone creation request.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_milestone_save");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$result = $this->milestone_service->create($project_id, [
			"title" => RequestHelper::text($_POST, "title", ""),
			"description" => RequestHelper::text($_POST, "content", ""),
			"status" => RequestHelper::key($_POST, "status", "planned"),
			"target_date" => RequestHelper::text($_POST, "target_date", ""),
		]);
		$this->redirect($project_id, $result);
	}

	/**
	 * Handle a milestone deletion request.
	 *
	 * @return void
	 */
	public function handle_delete(): void {
		check_admin_referer("projectpress_workspace_milestone_delete");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$milestone = $this->milestones->find(RequestHelper::integer($_POST, "record_id", 0));
		$result =
			$milestone && $milestone->get_project_id() === $project_id
				? $this->milestone_service->delete($milestone)
				: new WP_Error("projectpress_milestone_not_found", __("Milestone not found.", "projectpress"));
		$this->redirect($project_id, $result);
	}

	/**
	 * Redirect to the milestones workspace tab.
	 *
	 * @param int $project_id Project identifier.
	 * @param mixed $result Operation result.
	 * @return void
	 */
	private function redirect(int $project_id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "projects",
				"project_id" => absint($project_id),
				"tab" => "milestones",
			],
			admin_url("admin.php"),
		);
		$url =
			is_wp_error($result) || false === $result
				? add_query_arg(
					"project_error",
					rawurlencode(
						is_wp_error($result)
							? $result->get_error_message()
							: __("The change could not be saved.", "projectpress"),
					),
					$url,
				)
				: add_query_arg("project_saved", "1", $url);
		wp_safe_redirect($url);
		exit();
	}
}
