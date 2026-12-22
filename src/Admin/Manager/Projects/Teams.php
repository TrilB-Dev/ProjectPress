<?php
/**
 * Project members workspace section.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\PermissionHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Includes\Project\Core\Project;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\TeamRepository;
use ProjectPress\Includes\Project\Core\TeamService;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders project team assignments and handles team assignment actions.
 */
final class Teams {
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
	 * Team repository.
	 *
	 * @var TeamRepository
	 */
	private TeamRepository $teams;

	/**
	 * Team service.
	 *
	 * @var TeamService
	 */
	private TeamService $service;

	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects Project manager service.
	 * @param ProjectPermissions|null $permissions Project permission service.
	 * @return void
	 * @since 1.0.0
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->teams = new TeamRepository();
		$this->service = new TeamService($this->teams, $this->projects->repository(), $this->permissions);
	}

	/**
	 * Render project team assignments.
	 *
	 * @param Project $project Project record.
	 * @return void
	 * @since 1.0.0
	 */
	public function render(Project $project): void {
		$assignments = $this->teams->for_project($project->get_id());
		$can_manage = $this->can_manage($project);
		$available_teams = $can_manage ? $this->teams->all() : [];
		?>
		<section class="ppw-page" data-ppw-page="team" data-ppw-default-view="list">
			<div class="ppw-heading">
				<div>
					<h2><?php esc_html_e("Team", "projectpress"); ?></h2>
					<p><?php esc_html_e("Project members and responsibilities", "projectpress"); ?></p>
				</div>
			</div>
			<div class="ppw-toolbar">
				<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
					<button type="button" class="ppw-view-button is-active" data-ppw-switch="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
					<button type="button" class="ppw-view-button" data-ppw-switch="cards" aria-pressed="false"><?php esc_html_e("Cards", "projectpress"); ?></button>
				</div>
				<label class="ppw-search">
					<span class="screen-reader-text"><?php esc_html_e("Search records", "projectpress"); ?></span>
					<input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e("Search…", "projectpress"); ?>">
				</label>
			</div>
			<div class="ppw-panel" data-ppw-panel="list">
		<div class="row g-4">
			<div class="col-xl-8">
				<div class="card card-body">
					<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
						<h2 class="h4 mb-0">
							<?php esc_html_e("Project Members", "projectpress"); ?>
						</h2>
						<?php if (!$can_manage): ?>
							<span class="badge text-bg-secondary">
								<?php esc_html_e("Read only", "projectpress"); ?>
							</span>
						<?php endif; ?>
					</div>

					<?php if (empty($assignments)): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("No teams are assigned to this project.", "projectpress"); ?>
						</p>
					<?php endif; ?>

					<?php foreach ($assignments as $assignment): ?>
						<?php
						$team_id = (int) $assignment["team_id"];
						$team = $this->teams->find($team_id);
						if (!$team) {
							continue;
						}
						$members = $this->teams->members($team_id);
						?>
						<div class="border rounded p-3 mb-3" data-ppw-record>
							<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
								<div>
									<strong><?php echo esc_html($team["team_name"]); ?></strong>
									<div class="small text-secondary">
										<?php echo esc_html($team["team_description"]); ?>
									</div>
								</div>
								<span class="badge text-bg-light">
									<?php echo esc_html($this->humanise((string) $assignment["team_role"])); ?>
								</span>
							</div>

							<?php if (empty($members)): ?>
								<div class="text-secondary small">
									<?php esc_html_e("This team has no members.", "projectpress"); ?>
								</div>
							<?php endif; ?>

							<?php foreach ($members as $member): ?>
								<?php
								$user = get_user_by("id", (int) $member["user_id"]);
								if (!$user) {
									continue;
								}
								?>
								<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-top py-2">
									<div>
										<strong><?php echo esc_html($user->display_name); ?></strong>
										<small class="d-block text-secondary">
											<?php echo esc_html($user->user_email); ?>
										</small>
									</div>
									<span class="badge text-bg-light">
										<?php echo esc_html($this->humanise((string) $member["member_role"])); ?>
									</span>
								</div>
							<?php endforeach; ?>

							<?php if ($can_manage): ?>
								<form
									class="mt-2"
									method="post"
									action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
								>
									<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_project_team_remove', array( 'type' => 'hidden' ) ); ?>
									<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
									<?php echo FormFieldHelper::input( 'team_id', (string) $team_id, array( 'type' => 'hidden' ) ); ?>
									<?php wp_nonce_field("projectpress_workspace_project_team_remove"); ?>

									<?php echo FormFieldHelper::button( __( "Remove Team", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-sm btn-outline-danger' ) ); ?>
								</form>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="col-xl-4">
				<div class="card card-body">
					<h2 class="h4">
						<?php esc_html_e("Assign Team", "projectpress"); ?>
					</h2>

					<?php if (!$can_manage): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("You can view project members but cannot change project team assignments.", "projectpress"); ?>
						</p>
					<?php elseif (empty($available_teams)): ?>
						<p class="text-secondary mb-0">
							<?php esc_html_e("No teams are available to assign.", "projectpress"); ?>
						</p>
					<?php else: ?>
						<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
							<?php echo FormFieldHelper::input( 'action', 'projectpress_workspace_project_team_assign', array( 'type' => 'hidden' ) ); ?>
							<?php echo FormFieldHelper::input( 'project_id', (string) $project->get_id(), array( 'type' => 'hidden' ) ); ?>
							<?php wp_nonce_field("projectpress_workspace_project_team_assign"); ?>

							<?php echo FormFieldHelper::label( 'project-member-team', __( "Team", "projectpress" ) ); ?>
							<?php
							$team_options = array( '' => __( "Select a team", "projectpress" ) );
							foreach ( $available_teams as $team ) {
								$team_options[ (string) $team['id'] ] = $team['team_name'];
							}
							echo FormFieldHelper::select( 'team_id', $team_options, '', array( 'id' => 'project-member-team', 'required' => true ) );
							?>

							<?php echo FormFieldHelper::label( 'project-member-role', __( "Project role", "projectpress" ), array( 'class' => 'mt-3' ) ); ?>
							<?php echo FormFieldHelper::select(
								'team_role',
								array(
									'contributor' => __( "Contributor", "projectpress" ),
									'manager' => __( "Manager", "projectpress" ),
									'viewer' => __( "Viewer", "projectpress" ),
									'owner' => __( "Owner", "projectpress" ),
								),
								'contributor',
								array( 'id' => 'project-member-role' )
							); ?>

							<?php echo FormFieldHelper::button( __( "Assign Team", "projectpress" ), array( 'type' => 'submit', 'class' => 'btn-primary mt-3' ) ); ?>
						</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
			</div>
			<div class="ppw-panel" data-ppw-panel="cards" hidden>
				<div class="ppw-cards">
					<?php foreach ($assignments as $assignment): ?>
						<?php
						$team = $this->teams->find((int) $assignment["team_id"]);
						if (!$team) continue;
						$members = $this->teams->members((int) $assignment["team_id"]);
						?>
						<article class="ppw-record-card" data-ppw-record>
							<div class="ppw-record-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
							<div>
								<h3><?php echo esc_html($team["team_name"]); ?></h3>
								<p><?php echo esc_html($team["team_description"]); ?></p>
								<small><?php echo esc_html(count($members)); ?> <?php esc_html_e("members", "projectpress"); ?> · <?php echo esc_html($this->humanise((string) $assignment["team_role"])); ?></small>
							</div>
						</article>
					<?php endforeach; ?>
					<?php if (empty($assignments)): ?>
						<p class="ppw-empty"><?php esc_html_e("No records to display yet.", "projectpress"); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Handle a team assignment request.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_assign(): void {
		check_admin_referer("projectpress_workspace_project_team_assign");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$team_id = RequestHelper::integer($_POST, "team_id", 0);
		$role = RequestHelper::key($_POST, "team_role", "contributor");
		$project = $this->projects->find($project_id);
		if (!$project || !$this->can_manage($project)) {
			$this->redirect(
				$project_id,
				new WP_Error(
					"projectpress_project_members_forbidden",
					__("You do not have permission to change project members.", "projectpress"),
				),
			);
		}
		$this->redirect($project_id, $this->service->assign_project($team_id, $project_id, $role));
	}

	/**
	 * Handle a team removal request.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	public function handle_remove(): void {
		check_admin_referer("projectpress_workspace_project_team_remove");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$team_id = RequestHelper::integer($_POST, "team_id", 0);
		$project = $this->projects->find($project_id);
		if (!$project || !$this->can_manage($project)) {
			$this->redirect(
				$project_id,
				new WP_Error(
					"projectpress_project_members_forbidden",
					__("You do not have permission to change project members.", "projectpress"),
				),
			);
		}
		$this->redirect($project_id, $this->service->remove_project($team_id, $project_id));
	}

	/**
	 * Determine whether the current user can manage project teams.
	 *
	 * @param Project $project Project record.
	 * @return bool
	 * @since 1.0.0
	 */
	private function can_manage(Project $project): bool {
		return $this->permissions->can_edit($project) &&
			PermissionHelper::can_any(["projectpress_teams_manage", "manage_options"]);
	}

	/**
	 * Convert a machine value to a human-readable label.
	 *
	 * @param string $value Machine value.
	 * @return string
	 * @since 1.0.0
	 */
	private function humanise(string $value): string {
		return ucwords(str_replace("_", " ", $value));
	}

	/**
	 * Redirect to the members workspace tab.
	 *
	 * @param int $project_id Project identifier.
	 * @param mixed $result Operation result.
	 * @return void
	 * @since 1.0.0
	 */
	private function redirect(int $project_id, $result): void {
		$url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "projects",
				"id" => absint($project_id),
				"tab" => "projects",
				"p" => "members",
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
     * Renders the teams management interface.
     *
     * @return void
     * @since 1.0.0
     */
    public function render_global(): void {
        $teams = $this->teams->all();
        $rows = [];
        foreach ($teams as $team) {
            $team_id = (int) $team["id"];
            $rows[] = [
                "checkbox" => FormFieldHelper::checkbox(
                    "team_ids[]",
                    (string) $team_id,
                    "",
                    [
						"id" => "team-select-" . $team_id, 
						"class" => "projectpress-row-checkbox"
					],
                ),
                "name" => '<strong>' . esc_html($team["team_name"]) . '</strong>',
                "owner" => $this->team_owner_name((int) ($team["owner_id"] ?? 0)),
                "members" => (string) count($this->teams->members($team_id)),
                "projects" => (string) count($this->teams->projects($team_id)),
                "status" => ucwords(str_replace("_", " ", (string) ($team["status"] ?? "active"))),
                "actions" => $this->team_actions($team),
            ];
        }
        ?>
		<section class="ppw-page" data-ppw-page="teams" data-ppw-default-view="list">
			<div class="ppw-heading">
				<div>
					<h2><?php esc_html_e("Teams", "projectpress"); ?></h2>
					<p><?php esc_html_e("Manage project teams and members", "projectpress"); ?></p>
				</div>
			</div>
			<div class="ppw-toolbar">
				<div class="ppw-view-switch" role="group" aria-label="<?php esc_attr_e("Display view", "projectpress"); ?>">
					<button type="button" class="ppw-view-button is-active" data-ppw-switch="list" aria-pressed="true"><?php esc_html_e("List", "projectpress"); ?></button>
					<button type="button" class="ppw-view-button" data-ppw-switch="cards" aria-pressed="false"><?php esc_html_e("Cards", "projectpress"); ?></button>
				</div>
				<label class="ppw-search">
					<span class="screen-reader-text"><?php esc_html_e("Search records", "projectpress"); ?></span>
					<input class="form-control" type="search" data-ppw-search placeholder="<?php esc_attr_e("Search…", "projectpress"); ?>">
				</label>
			</div>
			<div class="ppw-panel" data-ppw-panel="list">
		<div class="card border-0 shadow-sm">
			<div class="card-body p-4">
				<div class="d-flex align-items-center justify-content-between gap-3 mb-3">
					<h2 class="h4 mb-0"><?php esc_html_e("Teams", "projectpress"); ?></h2>
					<?php echo FormFieldHelper::button(
						__( "Create Team", "projectpress" ),
						[
							"type" => "button",
							"class" => "btn btn-primary",
							"data-bs-toggle" => "modal",
							"data-bs-target" => "#projectpress-team-create-modal",
						]
					); ?>
				</div>
				<div class="table-responsive">
					<?php echo DataTablesHelper::table(
						"projectpress-teams-table",
						[
							[
								"field" => "checkbox", 
								"title" => "", 
								"searchable" => false, 
								"orderable" => false, 
								"defaultContent" => ""
							],
							[
								"field" => "name", 
								"title" => __("Name", "projectpress"), 
								"escape" => false, 
								"defaultContent" => ""
							],
							[
								"field" => "owner", 
								"title" => __("Owner", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "members", 
								"title" => __("Members", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "projects", 
								"title" => __("Projects", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "status", 
								"title" => __("Status", "projectpress"), 
								"defaultContent" => ""
							],
							[
								"field" => "actions", 
								"title" => __("Actions", "projectpress"), 
								"searchable" => false, 
								"orderable" => false, 
								"escape" => false, 
								"defaultContent" => ""
							],
						],
						$rows,
						[
							"class" => "table align-middle mb-0",
							"pageLength" => 25,
							"checkboxSelection" => true,
							"responsive" => true,
						]
					); ?>
				</div>
			</div>
		</div>
			</div>
			<div class="ppw-panel" data-ppw-panel="cards" hidden>
				<div class="ppw-cards">
					<?php foreach ($teams as $team): ?>
						<?php $members = $this->teams->members((int) $team["id"]); ?>
						<article class="ppw-record-card" data-ppw-record>
							<div class="ppw-record-icon"><i class="fa-solid fa-users" aria-hidden="true"></i></div>
							<div>
								<h3><?php echo esc_html($team["team_name"]); ?></h3>
								<p><?php echo esc_html($team["team_description"]); ?></p>
								<small><?php echo esc_html(count($members)); ?> <?php esc_html_e("members", "projectpress"); ?> · <?php echo esc_html($this->humanise((string) ($team["status"] ?? "active"))); ?></small>
							</div>
						</article>
					<?php endforeach; ?>
					<?php if (empty($teams)): ?>
						<p class="ppw-empty"><?php esc_html_e("No records to display yet.", "projectpress"); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
		$this->render_team_modal();
		foreach ($teams as $team) {
			$this->render_team_modal((int) $team["id"]);
		}
		$this->render_team_delete_modal();
	}
	/**
	 * Returns the display name of the team owner.
	 *
	 * @param int $owner_id The ID of the owner.
	 * @return string The display name of the owner or "Unassigned" if not found.
	 * @since 1.0.0
	 */
	private function team_owner_name(int $owner_id): string {
		$owner = $owner_id > 0 ? get_user_by("id", $owner_id) : false;
		return $owner ? $owner->display_name : __("Unassigned", "projectpress");
	}
	/**
	 * Returns the HTML for the team actions buttons.
	 *
	 * @param array $team The team data.
	 * @return string The HTML for the actions buttons.
	 * @since 1.0.0
	 */
	private function team_actions(array $team): string {
		$team_id = (int) $team["id"];
		return
			'<div class="btn-group" role="group">' .
			FormFieldHelper::button(
				__( "Edit", "projectpress" ),
				[
					"type" => "button",
					"class" => "btn btn-outline-primary btn-sm",
					"data-bs-toggle" => "modal",
					"data-bs-target" => "#projectpress-team-edit-modal-" . $team_id,
				]
			) .
			FormFieldHelper::button(
				__( "Delete", "projectpress" ),
				[
					"type" => "button",
					"class" => "btn btn-outline-danger btn-sm",
					"data-bs-toggle" => "modal",
					"data-bs-target" => "#projectpress-team-delete-modal",
					"data-team-id" => (string) $team_id,
					"data-team-name" => (string) $team["team_name"],
				]
			) .
			'</div>';
	}
	/**
	 * Renders the team modal for creating or editing a team.
	 *
	 * @param int|null $team_id The ID of the team to edit, or null to create a new team.
	 * @return void
	 * @since 1.0.0
	 */
	private function render_team_modal(?int $team_id = null): void {
		$team = $team_id ? $this->teams->find($team_id) : null;
		$modal_id = $team
			? "projectpress-team-edit-modal-" . $team_id
			: "projectpress-team-create-modal";
		$team_members = $team ? $this->teams->members($team_id) : [];
		$team_projects = $team ? $this->teams->projects($team_id) : [];
		?>
		<div class="modal fade" id="<?php echo esc_attr($modal_id); ?>" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php echo $team ? esc_html__("Edit Team", "projectpress") : esc_html__("Create Team", "projectpress"); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<?php echo FormFieldHelper::input(
								"action", 
								"projectpress_team_save", 
								[
									"type" => "hidden"
								]
							); ?>
							<?php echo FormFieldHelper::input(
								"team_id", 
								(string) ($team_id ?? 0), 
								[
									"type" => "hidden"
								]
							); ?>
							<?php wp_nonce_field("projectpress_team_save"); ?>
							<table class="form-table table align-middle mb-0" role="presentation">
								<tbody>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-name", 
												__("Name", "projectpress"), 
												[
													"description" => __("The display name of the team.", "projectpress"), 
													"tooltip" => __("Used throughout project team assignments.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input(
												"name", 
												$team ? (string) $team["team_name"] : "", 
												[
													"id" => $modal_id . "-name", 
													"required" => true, 
													"class" => "w-100"
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-slug", 
												__("Slug", "projectpress"), 
												[
													"description" => __("The URL-safe team identifier.", "projectpress"),
													"tooltip" => __("Used in URLs and links.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::text_input(
												"slug", 
												$team ? (string) $team["team_slug"] : "", 
												[
													"id" => $modal_id . "-slug", 
													"class" => "w-100"
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-owner", 
												__("Owner", "projectpress"), 
												[
													"description" => __("The WordPress user responsible for the team.", "projectpress"),
													"tooltip" => __("Select the user who will manage this team.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php
											$user_options = ["" => __("Select an owner", "projectpress")];
											foreach (get_users(["orderby" => "display_name", "fields" => ["ID", "display_name"]]) as $user) {
												$user_options[(string) $user->ID] = $user->display_name;
											}
											echo FormFieldHelper::bootstrap_select(
												"owner_id", 
												[
													"id" => $modal_id . "-owner", 
													"data" => $user_options, 
													"selected" => $team ? (string) ($team["owner_id"] ?? "") : (string) get_current_user_id(), 
													"live_search" => true, 
													"width" => "100%"
												]
											);
											?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-status", 
												__("Status", "projectpress"), 
												[
													"description" => __("Controls whether the team is available.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::bootstrap_select(
												"status", 
												[
													"id" => $modal_id . "-status", 
													"data" => ["active" => __("Active", "projectpress"), "inactive" => __("Inactive", "projectpress")], 
													"selected" => $team ? (string) ($team["status"] ?? "active") : "active", 
													"width" => "100%"
												]
											); ?>
										</td>
									</tr>
									<tr>
										<th scope="row">
											<?php echo FormFieldHelper::label(
												$modal_id . "-description", 
												__("Description", "projectpress"), 
												[
													"description" => __("Optional team description.", "projectpress")
												]
											); ?>
										</th>
										<td>
											<?php echo FormFieldHelper::textarea(
												"description", 
												$team ? (string) $team["team_description"] : "", 
												[
													"id" => $modal_id . "-description", 
													"rows" => 4, 
													"class" => "w-100"
												]
											); ?>
										</td>
									</tr>
									<?php if ($team): ?>
										<tr>
											<th scope="row"><?php esc_html_e("Members", "projectpress"); ?></th>
											<td>
												<?php if (empty($team_members)): ?>
													<p class="text-secondary mb-0"><?php esc_html_e("No members assigned.", "projectpress"); ?></p>
												<?php else: ?>
													<?php foreach ($team_members as $member): ?>
														<?php $user = get_user_by("id", (int) $member["user_id"]); ?>
														<?php if ($user): ?>
															<div class="d-flex align-items-center justify-content-between gap-2 py-1">
																<div>
																	<strong><?php echo esc_html($user->display_name); ?></strong>
																	<small class="text-secondary d-block">
																		<?php echo esc_html($this->humanise((string) $member["member_role"])); ?>
																		&middot;
																		<?php echo esc_html($this->humanise((string) $member["member_status"])); ?>
																	</small>
																</div>
																<?php echo FormFieldHelper::button(
																	__( "Remove", "projectpress" ),
																	[
																		"type" => "submit",
																		"class" => "btn btn-outline-danger btn-sm",
																		"name" => "member_remove_user_id",
																		"value" => (string) (int) $member["user_id"],
																	]
																); ?>
															</div>
														<?php endif; ?>
													<?php endforeach; ?>
												<?php endif; ?>
												<div class="border-top mt-3 pt-3">
													<div class="row g-2 align-items-end">
														<div class="col-md-5">
															<?php
															echo FormFieldHelper::label(
																$modal_id . "-member-user",
																__("User", "projectpress")
															);
															$user_options = ["" => __("Select a user", "projectpress")];
															foreach (get_users(["orderby" => "display_name", "fields" => ["ID", "display_name"]]) as $user) {
																if ($team && absint($team["owner_id"] ?? 0) === absint($user->ID)) {
																	continue;
																}
																$user_options[(string) $user->ID] = $user->display_name;
															}
															echo FormFieldHelper::bootstrap_select(
																"member_user_id",
																[
																	"id" => $modal_id . "-member-user",
																	"data" => $user_options,
																	"selected" => "",
																	"live_search" => true,
																	"width" => "100%",
																]
															);
															?>
														</div>
														<div class="col-md-3">
															<?php
															echo FormFieldHelper::label(
																$modal_id . "-member-role",
																__("Role", "projectpress")
															);
															echo FormFieldHelper::bootstrap_select(
																"member_role",
																[
																	"id" => $modal_id . "-member-role",
																	"data" => [
																		"manager" => __("Manager", "projectpress"),
																		"member" => __("Member", "projectpress"),
																		"viewer" => __("Viewer", "projectpress"),
																	],
																	"selected" => "member",
																	"width" => "100%",
																]
															);
															?>
														</div>
														<div class="col-md-2">
															<?php
															echo FormFieldHelper::label(
																$modal_id . "-member-status",
																__("Status", "projectpress")
															);
															echo FormFieldHelper::bootstrap_select(
																"member_status",
																[
																	"id" => $modal_id . "-member-status",
																	"data" => [
																		"active" => __("Active", "projectpress"),
																		"inactive" => __("Inactive", "projectpress"),
																		"invited" => __("Invited", "projectpress"),
																	],
																	"selected" => "active",
																	"width" => "100%",
																]
															);
															?>
														</div>
														<div class="col-md-2">
															<?php echo FormFieldHelper::button(
																__( "Save", "projectpress" ),
																[
																	"type" => "submit",
																	"class" => "btn btn-primary w-100",
																	"name" => "member_action",
																	"value" => "save",
																]
															); ?>
														</div>
													</div>
												</div>
											</td>
										</tr>
										<tr>
											<th scope="row"><?php esc_html_e("Projects", "projectpress"); ?></th>
											<td>
												<?php if (empty($team_projects)): ?>
													<p class="text-secondary mb-0"><?php esc_html_e("No projects assigned.", "projectpress"); ?></p>
												<?php else: ?>
													<?php foreach ($team_projects as $assignment): ?>
														<?php $project = $this->projects->find((int) $assignment["project_id"]); ?>
														<?php if ($project): ?>
															<div><?php echo esc_html($project->get_name()); ?> <small class="text-secondary">(<?php echo esc_html($this->humanise((string) $assignment["team_role"])); ?>)</small></div>
														<?php endif; ?>
													<?php endforeach; ?>
												<?php endif; ?>
											</td>
										</tr>
									<?php endif; ?>
								</tbody>
							</table>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__( "Cancel", "projectpress" ), 
								[
									"type" => "button", 
									"class" => "btn btn-outline-secondary", 
									"data-bs-dismiss" => "modal"
								]
							); ?>
							<?php echo FormFieldHelper::button(
								$team ? __( "Update Team", "projectpress" ) : __( "Create Team", "projectpress" ), 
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
     * Renders the team delete modal.
     *
     * @return void
     * @since 1.0.0
     */
	private function render_team_delete_modal(): void {
		?>
		<div class="modal fade" id="projectpress-team-delete-modal" tabindex="-1" aria-hidden="true">
			<div class="modal-dialog modal-dialog-centered">
				<div class="modal-content">
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<div class="modal-header">
							<h5 class="modal-title"><?php esc_html_e("Delete Team", "projectpress"); ?></h5>
							<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e("Close", "projectpress"); ?>"></button>
						</div>
						<div class="modal-body">
							<p data-team-delete-message><?php esc_html_e("Are you sure you want to delete this team?", "projectpress"); ?></p>
							<?php echo FormFieldHelper::input("action", "projectpress_team_delete", ["type" => "hidden"]); ?>
							<?php echo FormFieldHelper::input("team_id", "0", ["type" => "hidden", "attributes" => ["data-team-id" => ""]]); ?>
							<?php wp_nonce_field("projectpress_team_delete"); ?>
						</div>
						<div class="modal-footer">
							<?php echo FormFieldHelper::button(__( "Cancel", "projectpress" ), ["type" => "button", "class" => "btn btn-outline-secondary", "data-bs-dismiss" => "modal"]); ?>
							<?php echo FormFieldHelper::button(__( "Delete", "projectpress" ), ["type" => "submit", "class" => "btn btn-danger"]); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
    /**
     * Handles saving a team.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_save(): void {
        check_admin_referer("projectpress_team_save");
        $team_id = RequestHelper::integer($_POST, "team_id", 0);
        $input = [
            "name" => RequestHelper::text($_POST, "name", ""),
            "slug" => RequestHelper::slug($_POST, "slug", ""),
            "description" => RequestHelper::text($_POST, "description", ""),
            "owner_id" => RequestHelper::integer($_POST, "owner_id", get_current_user_id()),
            "status" => RequestHelper::key($_POST, "status", "active"),
        ];
        $result = $team_id > 0
            ? $this->service->update($team_id, $input)
            : $this->service->create($input);
        if (!is_wp_error($result) && $team_id > 0) {
            $remove_user_id = RequestHelper::integer($_POST, "member_remove_user_id", 0);
            if ($remove_user_id > 0) {
                $result = $this->service->remove_member($team_id, $remove_user_id);
            } elseif ("save" === RequestHelper::key($_POST, "member_action", "")) {
                $result = $this->service->add_member(
                    $team_id,
                    RequestHelper::integer($_POST, "member_user_id", 0),
                    RequestHelper::key($_POST, "member_role", "member"),
                    RequestHelper::key($_POST, "member_status", "active"),
                );
            }
        }
        $this->redirect_global($result);
    }
    /**
     * Handles deleting a team.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_delete(): void {
        check_admin_referer("projectpress_team_delete");
        $team_id = RequestHelper::integer($_POST, "team_id", 0);
        $this->redirect_global($this->service->delete($team_id));
    }
    /**
     * Handles saving a team member.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_member_save(): void {
        check_admin_referer("projectpress_team_member_save");
        $result = $this->service->add_member(
            RequestHelper::integer($_POST, "team_id", 0),
            RequestHelper::integer($_POST, "user_id", 0),
            RequestHelper::key($_POST, "member_role", "member"),
        );
        $this->redirect_global($result);
    }

    /**
     * Handles assigning a project to a team.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_project_save(): void {
        check_admin_referer("projectpress_team_project_save");
        $result = $this->service->assign_project(
            RequestHelper::integer($_POST, "team_id", 0),
            RequestHelper::integer($_POST, "project_id", 0),
            RequestHelper::key($_POST, "team_role", "contributor"),
        );
        $this->redirect_global($result);
    }
    /**
     * Redirects after handling a team-related action.
     *
     * @param mixed $result The result of the action.
     * @return void
     * @since 1.0.0
     */
    private function redirect_global($result): void {
        $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=teams");
        $url = is_wp_error($result)
            ? add_query_arg("team_error", rawurlencode($result->get_error_message()), $url)
            : add_query_arg("team_saved", "1", $url);

        wp_safe_redirect($url);
        exit();
    }

}
