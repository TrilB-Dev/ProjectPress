<?php
/**
 * Project milestones workspace controller.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\RoadmapHelper;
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
		$milestone_rows = [];
		$datatable_rows = [];
		foreach ($rows as $milestone) {
			$milestone_rows[] = [
				"url" => "",
				"title" => $milestone->get_title(),
				"target_date" => $milestone->get_target_date() ? substr($milestone->get_target_date(), 0, 10) : "",
				"completion" => "completed" === $milestone->get_status() ? 100 : ("in_progress" === $milestone->get_status() ? 50 : 0),
				"verification" => "completed" === $milestone->get_status() ? __("Verified", "projectpress") : __("Pending", "projectpress"),
				"status" => ucwords(str_replace("_", " ", $milestone->get_status())),
				"start_date" => "",
			];
			$actions = "";
			if ($can_edit) {
				ob_start();
				?>
				<form
					method="post"
					action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
					class="d-inline"
				>
					<?php echo FormFieldHelper::input("action", "projectpress_workspace_milestone_delete", ["type" => "hidden"]); ?>
					<?php echo FormFieldHelper::input("project_id", (string) $project->get_id(), ["type" => "hidden"]); ?>
					<?php echo FormFieldHelper::input("record_id", (string) $milestone->get_id(), ["type" => "hidden"]); ?>
					<?php wp_nonce_field("projectpress_workspace_milestone_delete"); ?>
					<?php echo FormFieldHelper::button(
						__("Delete", "projectpress"),
						["type" => "submit", "class" => "btn-sm btn-outline-danger"]
					); ?>
				</form>
				<?php
				$actions = ob_get_clean();
			}
			$datatable_rows[] = [
				"title" => '<strong>' . esc_html($milestone->get_title()) . '</strong>',
				"status" => '<span class="badge text-bg-light">' . esc_html(ucwords(str_replace("_", " ", $milestone->get_status()))) . '</span>',
				"target_date" => $milestone->get_target_date() ? substr($milestone->get_target_date(), 0, 10) : "—",
				"verification" => "completed" === $milestone->get_status() ? __("Verified", "projectpress") : __("Pending", "projectpress"),
				"completion" => "completed" === $milestone->get_status() ? 100 : ("in_progress" === $milestone->get_status() ? 50 : 0),
				"actions" => $actions,
			];
		}
		?>
		<section class="ppw-page" data-ppw-page="milestones" data-ppw-default-view="list">
			<div class="card card-body">
				<div class="ppw-heading">
					<div>
						<h2><?php esc_html_e("Milestones", "projectpress"); ?></h2>
						<p><?php esc_html_e("Track deliverables and verification", "projectpress"); ?></p>
					</div>
					<?php if (!$can_edit): ?>
						<span class="badge text-bg-secondary"><?php esc_html_e("Read only", "projectpress"); ?></span>
					<?php endif; ?>
				</div>
				<div class="ppw-toolbar">
					<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
						<button type="button" class="ppw-view-button is-active" data-ppw-switch="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
						<button type="button" class="ppw-view-button" data-ppw-switch="timeline" aria-pressed="false"><?php esc_html_e("Timeline", "projectpress"); ?></button>
					</div>
					<label class="ppw-search">
						<span class="screen-reader-text"><?php esc_html_e("Search records", "projectpress"); ?></span>
						<input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e("Search…", "projectpress"); ?>">
					</label>
				</div>

				<div class="ppw-panel" data-ppw-panel="list">
					<div class="row g-4">
						<div class="col-12">
							<?php if (empty($rows)): ?>
								<p class="text-secondary mb-0">
									<?php esc_html_e("No milestones have been added yet.", "projectpress"); ?>
								</p>
							<?php else: ?>
								<div class="table-responsive">
									<?php
									$milestone_columns = [
										["field" => "title", "title" => __("Milestone", "projectpress"), "escape" => false, "defaultContent" => ""],
										["field" => "status", "title" => __("Status", "projectpress"), "escape" => false, "defaultContent" => ""],
										["field" => "target_date", "title" => __("Target Date", "projectpress"), "defaultContent" => "—"],
										["field" => "verification", "title" => __("Verification", "projectpress"), "defaultContent" => ""],
										["field" => "completion", "title" => __("Completion", "projectpress"), "defaultContent" => "0"],
									];
									if ($can_edit) {
										$milestone_columns[] = [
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
										"projectpress-project-milestones-table",
										$milestone_columns,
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
					</div>
				</div>

				<div class="ppw-panel" data-ppw-panel="timeline" hidden>
					<?php
					$roadmap_items = [];
					foreach ($rows as $milestone) {
						$date = $milestone->get_target_date()
							? substr($milestone->get_target_date(), 0, 10)
							: "";
						$roadmap_items[] = [
							"id" => "milestone:" . $milestone->get_id(),
							"entity_type" => "milestone",
							"entity_id" => $milestone->get_id(),
							"title" => $milestone->get_title(),
							"start" => $date,
							"end" => $date,
							"status" => $milestone->get_status(),
							"group" => "Milestones",
							"assignee" => "",
							"progress" => "completed" === $milestone->get_status() ? 100 : ("in_progress" === $milestone->get_status() ? 50 : 0),
							"colour" => "#f59e0b",
							"scheduled" => "" !== $date,
							"editable" => $can_edit,
							"type" => "milestone",
						];
					}
					echo RoadmapHelper::render(
						"projectpress-milestones-roadmap-" . absint($project->get_id()),
						$roadmap_items,
						[
							"title" => __("Milestone Timeline", "projectpress"),
							"editable" => $can_edit,
							"zoom" => "month",
							"group_by" => "group",
							"save_action" => "projectpress_roadmap_save",
							"nonce_action" => "projectpress_roadmap_save",
							"save_callback" => static function (string $id, string $start, string $end) use ($project): bool|\WP_Error {
								$parts = explode(":", $id, 2);
								if (2 !== count($parts) || "milestone" !== $parts[0]) {
									return new \WP_Error("projectpress_milestone_timeline_invalid", __("Invalid milestone.", "projectpress"));
								}
								$repository = new MilestoneRepository();
								$milestone = $repository->find(absint($parts[1]));
								if (!$milestone || $milestone->get_project_id() !== $project->get_id()) {
									return new \WP_Error("projectpress_milestone_timeline_not_found", __("Milestone not found.", "projectpress"));
								}
								$permissions = new ProjectPermissions();
								$service = new MilestoneService(
									$repository,
									\ProjectPress\Includes\Project\ProjectManager::get_instance()->repository(),
									$permissions,
								);
								$result = $service->update($milestone, ["target_date" => $start]);
								return is_wp_error($result) ? $result : true;
							},
						],
					);
					?>
				</div>
			</div>
		</section>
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
			<?php echo FormFieldHelper::input( 
				'action', 
				'projectpress_workspace_milestone_delete', 
				array( 
					'type' => 'hidden' 
				) 
			); ?>
			<?php echo FormFieldHelper::input( 
				'project_id', 
				(string) $project->get_id(), 
				array( 
					'type' => 'hidden' 
				) 
			); ?>
			<?php echo FormFieldHelper::input( 
				'record_id', 
				(string) $id, 
				array( 
					'type' => 'hidden' 
				) 
			); ?>
			<?php wp_nonce_field("projectpress_workspace_milestone_delete"); ?>

			<?php echo FormFieldHelper::button( 
				__( "Delete", "projectpress" ), 
				array( 
					'type' => 'submit', 
					'class' => 'btn-sm btn-outline-danger' 
				) 
			); ?>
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
				"id" => absint($project_id),
				"tab" => "projects",
				"p" => "milestones",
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
	/**
     * Render the actions modal for a wiki or wiki page.
     *
     * @param string $action_type The type of action (e.g., 'delete-wiki').
     * @param array $milestone The milestone data.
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
						<input type="hidden" name="projectpress_milestone_nonce" value="" />
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="projectpress_milestone_id" value="0" />
						<div class="modal-body">
							<h5 data-actions-modal-body>
								<?php esc_html_e("Are you sure you want to delete this Milestone?", "projectpress"); ?>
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
