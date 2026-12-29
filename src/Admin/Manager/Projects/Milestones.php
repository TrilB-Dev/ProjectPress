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
use ProjectPress\Includes\Functions\Helpers\DateTimeHelper;
use ProjectPress\Includes\Functions\Helpers\ClassificationBadgeHelper;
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
				"start_date" => $milestone->get_start_date() ? DateTimeHelper::format_date($milestone->get_start_date(), $project->get_id()) : "",
				"target_date" => $milestone->get_target_date() ? DateTimeHelper::format_date($milestone->get_target_date(), $project->get_id()) : "",
				"completion" => "completed" === $milestone->get_status() ? 100 : ("in_progress" === $milestone->get_status() ? 50 : 0),
				"verification" => "completed" === $milestone->get_status() ? __("Verified", "projectpress") : __("Pending", "projectpress"),
				"status" => ucwords(str_replace("_", " ", $milestone->get_status())),
			];
			$actions = "";
			if ($can_edit) {
				$actions =
					'<div class="btn-group" role="group">' .
					'<button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#projectpress-milestone-edit-modal-' .
					absint($milestone->get_id()) .
					'"><i class="fa-solid fa-pencil" aria-hidden="true"></i><span class="visually-hidden">' .
					esc_attr__("Edit milestone", "projectpress") .
					'</span></button>' .
					'<button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#projectpress-milestone-delete-modal" data-milestone-id="' .
					absint($milestone->get_id()) .
					'" data-milestone-name="' .
					esc_attr($milestone->get_title()) .
					'"><i class="fa-solid fa-trash" aria-hidden="true"></i><span class="visually-hidden">' .
					esc_attr__("Delete milestone", "projectpress") .
					'</span></button>' .
					'</div>';
			}
			$datatable_rows[] = [
				"title" => '<strong>' . esc_html($milestone->get_title()) . '</strong>',
				"status" => ClassificationBadgeHelper::render("pp_status", $milestone->get_status()),
				"start_date" => $milestone->get_start_date() ? DateTimeHelper::format_date($milestone->get_start_date(), $project->get_id()) : "—",
				"target_date" => $milestone->get_target_date() ? DateTimeHelper::format_date($milestone->get_target_date(), $project->get_id()) : "—",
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
						<h2>
							<?php esc_html_e("Milestones", "projectpress"); ?>
						</h2>
						<p>
							<?php esc_html_e("Track deliverables and verification", "projectpress"); ?>
						</p>
					</div>
					<?php if (!$can_edit): ?>
						<span class="badge text-bg-secondary">
							<?php esc_html_e("Read only", "projectpress"); ?>
						</span>
					<?php endif; ?>
				</div>
				<div class="ppw-toolbar">
					<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
						<button type="button" class="ppw-view-button is-active" data-ppw-switch="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
						<button type="button" class="ppw-view-button" data-ppw-switch="timeline" aria-pressed="false"><?php esc_html_e("Timeline", "projectpress"); ?></button>
					</div>
					<div class="d-flex align-items-center gap-2 ms-auto">
						<?php if ($can_edit): ?>
							<?php echo FormFieldHelper::button(
								__("New Milestone", "projectpress"),
								[
									"type" => "button",
									"class" => "btn btn-primary",
									"data-bs-toggle" => "modal",
									"data-bs-target" => "#projectpress-milestone-create-modal",
								]
							); ?>
						<?php endif; ?>
					</div>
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
											[
												"field" => "title", 
												"title" => __("Milestone", "projectpress"), 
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
												"field" => "start_date",
												"title" => __("Start Date", "projectpress"),
												"defaultContent" => "—"
											],
											[
												"field" => "target_date", 
												"title" => __("Target Date", "projectpress"), 
												"defaultContent" => "—"
											],
											[
												"field" => "verification", 
												"title" => __("Verification", "projectpress"), 
												"defaultContent" => ""
											],
											[
												"field" => "completion", 
												"title" => __("Completion", "projectpress"), 
												"defaultContent" => "0"
											],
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
						$start_date = $milestone->get_start_date()
							? substr($milestone->get_start_date(), 0, 10)
							: "";
						$roadmap_items[] = [
							"id" => "milestone:" . $milestone->get_id(),
							"entity_type" => "milestone",
							"entity_id" => $milestone->get_id(),
							"title" => $milestone->get_title(),
							"start" => $start_date ?: $date,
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
							"group_by" => "none",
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
								$result = $service->update($milestone, [
									"start_date" => $start,
									"target_date" => $end,
								]);
								return is_wp_error($result) ? $result : true;
							},
						],
					);
					?>
				</div>
			</div>
		</section>
		<?php
		$this->render_milestone_modal($project);
		foreach ($rows as $milestone) {
			$this->render_milestone_modal($project, $milestone);
		}
		$this->render_milestone_delete_modal($project);
	}

	/**
	 * Render a create or edit milestone modal.
	 *
	 * @param Project $project Project record.
	 * @param Milestone|null $milestone Milestone to edit.
	 * @return void
	 */
	private function render_milestone_modal(Project $project, ?\ProjectPress\Includes\Project\Work\Milestone $milestone = null): void {
		$milestone_id = $milestone ? $milestone->get_id() : 0;
		$modal_id = $milestone
			? "projectpress-milestone-edit-modal-" . $milestone_id
			: "projectpress-milestone-create-modal";
		?>
		<div class="modal fade" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title">
								<?php echo $milestone
									? esc_html__("Edit Milestone", "projectpress")
									: esc_html__("Create Milestone", "projectpress"); ?>
							</h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input("action", "projectpress_workspace_milestone_save", ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("project_id", (string) $project->get_id(), ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("milestone_id", (string) $milestone_id, ["type" => "hidden"]); ?>
							<?php wp_nonce_field("projectpress_workspace_milestone_save"); ?>
							<div class="row mb-3">
								<div class="col-12">
									<?php echo FormFieldHelper::label(
										$modal_id . "-title", 
										__("Title", "projectpress")
									); ?>
									<?php echo FormFieldHelper::text_input(
										"title",
										$milestone ? $milestone->get_title() : "",
										[
											"id" => $modal_id . "-title", 
											"required" => true, 
											"class" => "w-100"
										]
									); ?>
								</div>
								<div class="col-12">
									<?php echo FormFieldHelper::label(
										$modal_id . "-content", 
										__("Description", "projectpress"), 
										[
											"class" => "mt-3"
										]
									); ?>
									<?php echo FormFieldHelper::textarea(
										"content",
										$milestone ? (string) $milestone->get("description", "") : "",
										[
											"id" => $modal_id . "-content", 
											"rows" => 5, 
											"class" => "w-100"
										]
									); ?>
								</div>
								<div class="col-4">
									<?php echo FormFieldHelper::label(
										$modal_id . "-status", 
										__("Status", "projectpress"), 
										[
											"class" => "mt-3"
										]
									); ?>
									<?php
									$status_options = [];
									foreach (MilestoneService::statuses() as $status) {
										$status_options[$status] = ucwords(str_replace("_", " ", $status));
									}
									echo FormFieldHelper::select(
										"status",
										$status_options,
										$milestone ? $milestone->get_status() : "planned",
										[
											"id" => $modal_id . "-status",
											"class" => "w-100"
										]
									);
									?>
								</div>
								<div class="col-4">
									<?php echo FormFieldHelper::label(
										$modal_id . "-start-date", 
										__("Start date", "projectpress"), 
										[
											"class" => "mt-3"
										]
									); ?>
									<?php echo FormFieldHelper::input(
										"start_date",
										$milestone && $milestone->get_start_date()
											? substr($milestone->get_start_date(), 0, 10)
											: "",
										[
											"id" => $modal_id . "-start-date", 
											"type" => "date",
											"class" => "w-100"
										]
									); ?>
								</div>
								<div class="col-4">
									<?php echo FormFieldHelper::label(
										$modal_id . "-target-date", 
										__("Target date", "projectpress"), 
										[
											"class" => "mt-3"
										]
									); ?>
									<?php echo FormFieldHelper::input(
										"target_date",
										$milestone && $milestone->get_target_date()
											? substr($milestone->get_target_date(), 0, 10)
											: "",
										[
											"id" => $modal_id . "-target-date", 
											"type" => "date",
											"class" => "w-100"
										]
									); ?>
								</div>
							</div>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__("Cancel", "projectpress"),
								[
									"type" => "button", 
									"class" => "btn btn-outline-secondary", 
									"data-bs-dismiss" => "modal"
								]
							); ?>
							<?php echo FormFieldHelper::button(
								$milestone ? __("Update Milestone", "projectpress") : __("Create Milestone", "projectpress"),
								[
									"type" => "submit", 
									"class" => "btn btn-primary"
								]
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the milestone delete confirmation modal.
	 *
	 * @param Project $project Project record.
	 * @return void
	 */
	private function render_milestone_delete_modal(Project $project): void {
		?>
		<div class="modal fade" id="projectpress-milestone-delete-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php esc_html_e("Delete Milestone", "projectpress"); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<p data-milestone-delete-message><?php esc_html_e("Are you sure you want to delete this milestone?", "projectpress"); ?></p>
							<?php echo FormFieldHelper::input("action", "projectpress_workspace_milestone_delete", ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("project_id", (string) $project->get_id(), ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("record_id", "0", ["type" => "hidden", "id" => "projectpress-milestone-delete-id"]); ?>
							<?php wp_nonce_field("projectpress_workspace_milestone_delete"); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__("Cancel", "projectpress"),
								["type" => "button", "class" => "btn btn-outline-secondary", "data-bs-dismiss" => "modal"]
							); ?>
							<?php echo FormFieldHelper::button(
								__("Delete", "projectpress"),
								["type" => "submit", "class" => "btn btn-danger"]
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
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
		$milestone_id = RequestHelper::integer($_POST, "milestone_id", 0);
		$input = [
			"title" => RequestHelper::text($_POST, "title", ""),
			"description" => RequestHelper::text($_POST, "content", ""),
			"status" => RequestHelper::key($_POST, "status", "planned"),
			"start_date" => RequestHelper::text($_POST, "start_date", ""),
			"target_date" => RequestHelper::text($_POST, "target_date", ""),
		];
		if ($milestone_id > 0) {
			$milestone = $this->milestones->find($milestone_id);
			$result =
				$milestone && $milestone->get_project_id() === $project_id
					? $this->milestone_service->update($milestone, $input)
					: new WP_Error("projectpress_milestone_not_found", __("Milestone not found.", "projectpress"));
		} else {
			$result = $this->milestone_service->create($project_id, $input);
		}
		$this->redirect($project_id, $result);
	}

	/**
	 * Handle a milestone deletion request.
	 *
	 * @return void
	 * @since 1.0.0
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
				"group" => "project-manager",
				"tab" => "projects",
				"id" => absint($project_id),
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
}
