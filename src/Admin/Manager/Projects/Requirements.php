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
		$can_edit = $this->permissions->can_edit($project);
		?>
		<div class="row g-4">
			<div class="col-xl-8">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Requirements", "projectpress"); ?>
					</h2>

					<?php if (empty($items)): ?>
						<p class="text-secondary">
							<?php esc_html_e("No requirements have been created for this project.", "projectpress"); ?>
						</p>
					<?php endif; ?>

					<?php foreach ($items as $item): ?>
						<div class="border rounded p-3 mb-3">
							<strong>
								<?php echo esc_html($item->get_title()); ?>
							</strong>

							<div>
								<span class="badge text-bg-light">
									<?php echo esc_html($this->humanise($item->get_status())); ?>
								</span>
								<span class="badge text-bg-light">
									<?php echo esc_html($this->humanise($item->get_priority())); ?>
								</span>
							</div>

							<?php if ($can_edit): ?>
								<form
									class="mt-2"
									method="post"
									action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
								>
									<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_requirement_delete', array( 'type' => 'hidden' ) ); ?>
									<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
									<?php echo FormFieldHelper::input( 'requirement_id', (string) $item->get_id(), array( 'type' => 'hidden' ) ); ?>
									<?php wp_nonce_field("projectpress_workspace_requirement_delete"); ?>

									<?php echo FormFieldHelper::button( __( "Delete", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-sm btn-outline-danger' ) ); ?>
								</form>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="col-xl-4">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Create Requirement", "projectpress"); ?>
					</h2>

					<?php if ($can_edit): ?>
						<form
							method="post"
							action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
						>
							<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_requirement_save', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field("projectpress_workspace_requirement_save"); ?>

							<?php echo FormFieldHelper::label( 'requirement-title', __( "Title", "projectpress" ) ); ?>
							<?php echo FormFieldHelper::text_input( 'title', '', array( 'id' => 'requirement-title', 'required' => true ) ); ?>

							<?php echo FormFieldHelper::label( 'requirement-description', __( "Description", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php echo FormFieldHelper::textarea( 'description', '', array( 'id' => 'requirement-description', 'rows' => 4 ) ); ?>

							<?php echo FormFieldHelper::label( 'requirement-status', __( "Status", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php
							$status_options = array();
							foreach ( RequirementService::statuses() as $status ) {
								$status_options[ $status ] = $this->humanise( $status );
							}
							echo FormFieldHelper::select( 'status', $status_options, '', array( 'id' => 'requirement-status' ) );
							?>

							<?php echo FormFieldHelper::label( 'requirement-priority', __( "Priority", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php
							$priority_options = array();
							foreach ( RequirementService::priorities() as $priority ) {
								$priority_options[ $priority ] = $this->humanise( $priority );
							}
							echo FormFieldHelper::select( 'priority', $priority_options, '', array( 'id' => 'requirement-priority' ) );
							?>

							<?php echo FormFieldHelper::button( __( "Create Requirement", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-primary mt-3' ) ); ?>
						</form>
					<?php else: ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("You do not have permission to create requirements in this project.", "projectpress"); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</div>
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
