<?php
/**
 * Project details workspace section.
 *
 * @package ProjectPress
 * @subpackage Admin/Manager/Projects
 * @since 1.0.0
 */
//prettier-ignore
namespace ProjectPress\Admin\Manager\Projects;

use ProjectPress\Includes\Functions\Helpers\DataTablesHelper;
use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\RequestHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Project\Core\ProjectFieldRepository;
use ProjectPress\Includes\Project\Core\ProjectFieldService;
use ProjectPress\Includes\Project\Core\Project as DomainProject;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use WP_Error;

if (!defined("ABSPATH")) {
	exit();
}

/**
 * Renders project details and handles project detail updates.
 */
final class Project {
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
	 * Project classification repository.
	 *
	 * @var ProjectClassificationRepository
	 * @since 1.0.0
	 */
	private ProjectClassificationRepository $classifications;

	/**
	 * Project field repository.
	 *
	 * @var ProjectFieldRepository
	 * @since 1.0.0
	 */
	private ProjectFieldRepository $fields;

	/**
	 * Project field service.
	 *
	 * @var ProjectFieldService
	 * @since 1.0.0
	 */
	private ProjectFieldService $field_service;

	/**
	 * Constructor.
	 *
	 * @param DomainProjectManager|null $projects Project manager service.
	 * @param ProjectPermissions|null $permissions Project permission service.
	 */
	public function __construct(?DomainProjectManager $projects = null, ?ProjectPermissions $permissions = null) {
		$this->projects = $projects ?? DomainProjectManager::get_instance();
		$this->permissions = $permissions ?? new ProjectPermissions();
		$this->classifications = new ProjectClassificationRepository();
		$this->fields = new ProjectFieldRepository();
		$this->field_service = new ProjectFieldService(
			$this->fields,
			$this->projects->repository(),
			$this->permissions,
		);
	}

	/**
	 * Render project details.
	 *
	 * @param DomainProject $project Project record.
	 * @return void
	 */
	public function render(DomainProject $project): void {
		$can_edit = $this->permissions->can_edit($project);
		$owner = $project->get_owner_id() ? get_user_by("id", $project->get_owner_id()) : false;
		$parent = $project->get_parent_id() ? $this->projects->find($project->get_parent_id()) : null;
		?>
		<div class="card card-body">
			<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
				<h2 class="h4 mb-0">
					<?php esc_html_e("Project Details", "projectpress"); ?>
				</h2>
				<?php if (!$can_edit): ?>
					<span class="badge text-bg-secondary">
						<?php esc_html_e("Read only", "projectpress"); ?>
					</span>
				<?php endif; ?>
			</div>

			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
				<?php echo FormFieldHelper::input(
					"action",
					"projectpress_workspace_project_details_save",
					[
						"type" => "hidden"
					]
				); ?>
				<?php echo FormFieldHelper::input(
					"project_id",
					(string) $project->get_id(),
					[ "type" => "hidden" ]
				); ?>
				<?php wp_nonce_field("projectpress_workspace_project_details_save"); ?>

				<div class="row g-3">
					<div class="col-lg-8">
						<?php echo FormFieldHelper::label(
							"project-details-name",
							__( "Name", "projectpress" )
						); ?>
						<?php echo FormFieldHelper::text_input(
							"name",
							$project->get_name(),
							[
								"id" => "project-details-name",
								"required" => true,
								"disabled" => !$can_edit
							],
						); ?>
					</div>

					<div class="col-lg-4">
						<?php echo FormFieldHelper::label(
							"project-details-key",
							__( "Project key", "projectpress" )
						); ?>
						<?php echo FormFieldHelper::text_input(
							"project_key_display",
							$project->get_key(),
							[
								"id" => "project-details-key",
								"disabled" => true
							],
						); ?>
					</div>

					<div class="col-12">
						<?php echo FormFieldHelper::label(
							"project-details-description",
							__( "Description", "projectpress" )
						); ?>
						<?php echo FormFieldHelper::textarea(
							"description",
							$project->get_description(),
							[
								"id" => "project-details-description",
								"rows" => 5,
								"disabled" => !$can_edit
							],
						); ?>
					</div>

					<div class="col-md-4">
						<label class="form-label" for="project-details-status">
							<?php esc_html_e("Status", "projectpress"); ?>
						</label>
						<?php
						$this->render_select(
							"status",
							"project-details-status",
							$this->taxonomy_choices("pp_project_status"),
							$project->get_status(),
							$can_edit,
						);
						?>
					</div>

					<div class="col-md-4">
						<label class="form-label" for="project-details-priority">
							<?php esc_html_e("Priority", "projectpress"); ?>
						</label>
						<?php
						$this->render_select(
							"priority",
							"project-details-priority",
							$this->taxonomy_choices("pp_project_priority"),
							$project->get_priority(),
							$can_edit,
						);
						?>
					</div>

					<div class="col-md-4">
						<label class="form-label" for="project-details-visibility">
							<?php esc_html_e("Visibility", "projectpress"); ?>
						</label>
						<?php
						$this->render_select(
							"visibility",
							"project-details-visibility",
							$this->taxonomy_choices("pp_project_visibility"),
							$project->get_visibility(),
							$can_edit,
						);
						?>
					</div>

					<div class="col-md-4">
						<?php echo FormFieldHelper::label(
							"project-details-start-date",
							__( "Start date", "projectpress" )
						); ?>
						<?php echo FormFieldHelper::input(
							"start_date",
							$project->get_start_date() ? $project->get_start_date()->format("Y-m-d") : "",
							[ "id" => "project-details-start-date", "type" => "date", "disabled" => !$can_edit ],
						); ?>
					</div>

					<div class="col-md-4">
						<?php echo FormFieldHelper::label(
							"project-details-target-date",
							__( "Target end date", "projectpress" )
						); ?>
						<?php echo FormFieldHelper::input(
							"target_end_date",
							$project->get_target_end_date() ? $project->get_target_end_date()->format("Y-m-d") : "",
							[ "id" => "project-details-target-date", "type" => "date", "disabled" => !$can_edit ],
						); ?>
					</div>

					<div class="col-md-4">
						<?php echo FormFieldHelper::label(
							"project-details-actual-date",
							__( "Actual end date", "projectpress" )
						); ?>
						<?php echo FormFieldHelper::input(
							"actual_end_date",
							$project->get_actual_end_date() ? $project->get_actual_end_date()->format("Y-m-d") : "",
							[ "id" => "project-details-actual-date", "type" => "date", "disabled" => !$can_edit ],
						); ?>
					</div>
				</div>

				<div class="row g-3 mt-1">
					<div class="col-md-6">
						<div class="border rounded p-3 h-100">
							<span class="small text-secondary d-block">
								<?php esc_html_e("Owner", "projectpress"); ?>
							</span>
							<strong>
								<?php echo esc_html($owner ? $owner->display_name : __("Not assigned", "projectpress")); ?>
							</strong>
						</div>
					</div>
					<div class="col-md-6">
						<div class="border rounded p-3 h-100">
							<span class="small text-secondary d-block">
								<?php esc_html_e("Parent project", "projectpress"); ?>
							</span>
							<strong>
								<?php echo esc_html($parent ? $parent->get_name() : __("None", "projectpress")); ?>
							</strong>
						</div>
					</div>
				</div>

				<?php if ($can_edit): ?>
					<?php echo FormFieldHelper::button(
						__( "Save Details", "projectpress" ),
						[
							"type" => "submit",
							"class" => "btn-primary mt-4"
						],
					); ?>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Handle a project detail update request.
	 *
	 * @return void
	 */
	public function handle_save(): void {
		check_admin_referer("projectpress_workspace_project_details_save");
		$project_id = RequestHelper::integer($_POST, "project_id", 0);
		$project = $this->projects->find($project_id);
		if (!$project) {
			$this->redirect(
				$project_id,
				new WP_Error("projectpress_project_not_found", __("Project not found.", "projectpress")),
			);
		}
		if (!$this->permissions->can_edit($project)) {
			$this->redirect(
				$project_id,
				new WP_Error(
					"projectpress_project_details_forbidden",
					__("You do not have permission to edit this project.", "projectpress"),
				),
			);
		}

		$result = $this->projects->service()->update($project, [
			"name" => RequestHelper::text($_POST, "name", ""),
			"description" => RequestHelper::text($_POST, "description", ""),
			"status" => RequestHelper::key($_POST, "status", $project->get_status()),
			"priority" => RequestHelper::key($_POST, "priority", $project->get_priority()),
			"visibility" => RequestHelper::key($_POST, "visibility", $project->get_visibility()),
			"start_date" => RequestHelper::text($_POST, "start_date", ""),
			"target_end_date" => RequestHelper::text($_POST, "target_end_date", ""),
			"actual_end_date" => RequestHelper::text($_POST, "actual_end_date", ""),
		]);
		$this->redirect($project_id, $result);
	}

	/**
	 * Render a project detail select control.
	 *
	 * @param string $name Control name.
	 * @param string $id Control identifier.
	 * @param array $values Allowed values.
	 * @param string $selected_value Selected value.
	 * @param bool $enabled Whether the control is enabled.
	 * @return void
	 */
	private function render_select(
		string $name,
		string $id,
		array $values,
		string $selected_value,
		bool $enabled,
	): void {
		echo FormFieldHelper::select(
			$name,
			$values,
			$selected_value,
			[
				"id" => $id,
				"disabled" => !$enabled,
			],
		);
	}

	/**
	 * Redirect to the project details tab.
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
				"tab" => "details",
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
     * Render the project list.
     *
     * @param array $args Query arguments for fetching projects.
     * @return void
     * @since 1.0.0
     */
    public function render_global_list(): void {
        $args = [
            "page" => 1,
            "per_page" => 100,
        ];

        $projects = [];
        $total = $this->projects->count([]);
        $pages = max(1, (int) ceil($total / 100));

        for ($page = 1; $page <= $pages; $page++) {
            $args["page"] = $page;
            $projects = array_merge($projects, $this->projects->query($args));
        }
        ?>
		<div class="d-flex justify-content-between align-items-center mb-3">
			<p class="text-secondary mb-0">
				<?php printf(
        esc_html(
            /* translators: %d: Number of projects found. */
            _n("%d project found.", "%d projects found.", $total, "projectpress"),
        ),
        $total,
    ); ?>
			</p>

			<?php if (current_user_can("manage_options") || current_user_can("projectpress_projects_create")): ?>
				<?php echo FormFieldHelper::button(
					__( "New Project", "projectpress" ),
					[
						"type" => "button",
						"class" => "btn-primary",
						"data-bs-toggle" => "modal",
						"data-bs-target" => "#projectpress-new-project-modal",
					],
				); ?>
			<?php endif; ?>
		</div>

		<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
			<?php echo FormFieldHelper::input( "action", "projectpress_projects_bulk", [ "type" => "hidden" ] ); ?>
			<?php wp_nonce_field("projectpress_projects_bulk"); ?>

			<div class="d-flex gap-2 mb-2">
				<?php echo FormFieldHelper::select(
					"bulk_action",
					[
						"" => __( "Bulk actions", "projectpress" ),
						"archive" => __( "Archive", "projectpress" ),
						"restore" => __( "Restore", "projectpress" ),
					],
					"",
					[ "class" => "w-auto" ],
				); ?>
				<?php echo FormFieldHelper::button(
					__( "Apply", "projectpress" ),
					[ "type" => "submit", "class" => "btn-outline-secondary" ],
				); ?>
			</div>

			<div class="table-responsive">
				<?php
				$rows = [];
				foreach ($projects as $project) {
					$edit_url = admin_url(
						"admin.php?page=projectpress&group=project-manager&tab=edit&project_id=" . $project->get_id(),
					);
					$owner = $project->get_owner_id() ? get_user_by("id", $project->get_owner_id()) : false;
					$type_ids = $this->classifications->assigned_term_ids(
						$project->get_id(),
						"pp_project_type",
					);
					$type_names = [];
					foreach ($type_ids as $term_id) {
						$term = get_term((int) $term_id, "pp_project_type");
						if ($term && !is_wp_error($term)) {
							$type_names[] = $term->name;
						}
					}
					ob_start();
					$this->render_lifecycle_actions($project);
					$actions = (string) ob_get_clean();
					$rows[] = [
						"checkbox" => FormFieldHelper::checkbox(
							"project_ids[]",
							(string) $project->get_id(),
							"",
							[
								"id" => "project-select-" . $project->get_id(),
							],
						),
						"name" => '<a href="' . esc_url($edit_url) . '">' . esc_html($project->get_name()) . '</a>',
						"key" => $project->get_key(),
						"owner" => $owner ? $owner->display_name : __("Unassigned", "projectpress"),
						"type" => empty($type_names) ? __("Unassigned", "projectpress") : implode(", ", $type_names),
						"status" => $this->taxonomy_term_name("pp_project_status", $project->get_status()),
						"priority" => $this->taxonomy_term_name("pp_project_priority", $project->get_priority()),
						"start_date" => $project->get_start_date() ? $project->get_start_date()->format("Y-m-d") : "",
						"target_end_date" => $project->get_target_end_date() ? $project->get_target_end_date()->format("Y-m-d") : "",
						"actions" => $actions,
					];
				}

				echo DataTablesHelper::table(
					"projectpress-projects-table",
					[
						[
							"field" => "checkbox",
							"title" => "",
							"searchable" => false,
							"orderable" => false,
							"escape" => false,
							"className" => "text-center",
						],
						["field" => "name", "title" => __("Project", "projectpress"), "escape" => false],
						["field" => "key", "title" => __("Key", "projectpress")],
						["field" => "owner", "title" => __("Owner", "projectpress")],
						["field" => "type", "title" => __("Type", "projectpress")],
						["field" => "status", "title" => __("Status", "projectpress")],
						["field" => "priority", "title" => __("Priority", "projectpress")],
						["field" => "start_date", "title" => __("Start Date", "projectpress")],
						["field" => "target_end_date", "title" => __("Target Date", "projectpress")],
						[
							"field" => "actions",
							"title" => __("Actions", "projectpress"),
							"searchable" => false,
							"orderable" => false,
							"escape" => false,
						],
					],
					$rows,
					[
						"pageLength" => 25,
						"lengthMenu" => [10, 25, 50, 100],
						"responsive" => true,
						"checkboxSelection" => true,
						"ordering" => true,
						"searching" => true,
						"class" => "table table-striped table-hover align-middle",
					],
				);
				?>
			</div>
		</form>

		<?php
		if (current_user_can("manage_options") || current_user_can("projectpress_projects_create")) {
			$this->render_new_project_modal();
		}
		?>
		<?php
    }

	/**
	 * Render the new-project modal.
	 *
	 * @return void
	 * @since 1.0.0
	 */
	private function render_new_project_modal(): void {
		$defaults = \ProjectPress\Includes\Settings\Settings::get_group("projects", []);

		$status_choices = $this->taxonomy_choices("pp_project_status");
		$priority_choices = $this->taxonomy_choices("pp_project_priority");

		$user_choices = [
			"" => __( "Select an owner", "projectpress" ),
		];
		foreach (get_users([
			"fields" => ["ID", "display_name"],
			"orderby" => "display_name",
			"order" => "ASC",
			"number" => -1,
		]) as $user) {
			$user_choices[(string) $user->ID] = $user->display_name;
		}

		$type_choices = [];
		foreach ($this->classifications->terms("pp_project_type") as $term) {
			$type_choices[] = [
				"value" => (string) $term->term_id,
				"label" => $term->name,
			];
		}
		?>
		<div
			class="modal fade"
			id="projectpress-new-project-modal"
			tabindex="-1"
			aria-labelledby="projectpress-new-project-modal-title"
			aria-hidden="true"
		>
			<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
				<div class="modal-content">
					<form
						method="post"
						action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
					>
						<div class="modal-header">
							<h2 class="modal-title fs-5" id="projectpress-new-project-modal-title">
								<?php esc_html_e("New Project", "projectpress"); ?>
							</h2>
							<?php echo FormFieldHelper::button(
								"",
								[
									"type" => "button",
									"class" => "btn-close",
									"data-bs-dismiss" => "modal",
									"aria-label" => __( "Close", "projectpress" ),
								],
							); ?>
						</div>

						<div class="modal-body">
							<?php echo FormFieldHelper::input(
								"action",
								"projectpress_project_save",
								[
									"type" => "hidden",
								],
							); ?>
							<?php echo FormFieldHelper::input(
								"project_id",
								"0",
								[
									"type" => "hidden",
								],
							); ?>
							<?php wp_nonce_field("projectpress_project_save"); ?>

							<div class="row g-3">
								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-name",
										__( "Project Name", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::text_input(
										"name",
										"",
										[
											"id" => "projectpress-new-project-name",
											"required" => true,
										],
									); ?>
								</div>

								<div class="col-md-3">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-slug",
										__( "Project Slug", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::text_input(
										"slug",
										"",
										[
											"id" => "projectpress-new-project-slug",
										],
									); ?>
								</div>

								<div class="col-md-3">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-key",
										__( "Project Key", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::text_input(
										"key",
										"",
										[
											"id" => "projectpress-new-project-key",
										],
									); ?>
								</div>

								<div class="col-12">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-description",
										__( "Project Description", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::textarea(
										"description",
										"",
										[
											"id" => "projectpress-new-project-description",
											"rows" => 4,
										],
									); ?>
								</div>

								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-owner",
										__( "Project Owner", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::bootstrap_select(
										"owner_id",
										[
											"id" => "projectpress-new-project-owner",
											"data" => $user_choices,
											"selected" => (string) get_current_user_id(),
											"live_search" => true,
											"width" => "100%",
										],
									); ?>
								</div>

								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-type",
										__( "Project Type", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::bootstrap_multiselect(
										"project_types",
										[
											"id" => "projectpress-new-project-type",
											"data" => $type_choices,
											"selected" => [],
											"live_search" => true,
											"actions_box" => true,
											"width" => "100%",
										],
									); ?>
								</div>

								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-status",
										__( "Project Status", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::bootstrap_select(
										"status",
										[
											"id" => "projectpress-new-project-status",
											"data" => $status_choices,
											"selected" => $this->taxonomy_default(
												"pp_project_status",
												$defaults["default_status"] ?? "",
												"planning",
											),
											"width" => "100%",
										],
									); ?>
								</div>

								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-priority",
										__( "Project Priority", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::bootstrap_select(
										"priority",
										[
											"id" => "projectpress-new-project-priority",
											"data" => $priority_choices,
											"selected" => $this->taxonomy_default(
												"pp_project_priority",
												$defaults["default_priority"] ?? "",
												"normal",
											),
											"width" => "100%",
										],
									); ?>
								</div>

								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-start-date",
										__( "Project Start Date", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::input(
										"start_date",
										"",
										[
											"id" => "projectpress-new-project-start-date",
											"type" => "date",
										],
									); ?>
								</div>

								<div class="col-md-6">
									<?php echo FormFieldHelper::label(
										"projectpress-new-project-target-date",
										__( "Project Target Date", "projectpress" ),
									); ?>
									<?php echo FormFieldHelper::input(
										"target_end_date",
										"",
										[
											"id" => "projectpress-new-project-target-date",
											"type" => "date",
										],
									); ?>
								</div>
							</div>
						</div>

						<div class="modal-footer">
							<?php echo FormFieldHelper::button(
								__( "Cancel", "projectpress" ),
								[
									"type" => "button",
									"class" => "btn-secondary",
									"data-bs-dismiss" => "modal",
								],
							); ?>
							<?php echo FormFieldHelper::button(
								__( "Create Project", "projectpress" ),
								[
									"type" => "submit",
									"class" => "btn-primary",
								],
							); ?>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}

    /**
     * Renders the project form.
     *
     * @param int $project_id The ID of the project to edit, or 0 to create a new project.
     * @return void
     * @since 1.0.0
     */
    public function render_global_form(int $project_id = 0): void {
        $project = $project_id > 0 ? $this->projects->find($project_id) : null;

        if ($project_id > 0 && !$project) {
            echo '<div class="notice notice-error"><p>' .
                esc_html__("Project not found.", "projectpress") .
                "</p></div>";
            return;
        }

        $defaults = \ProjectPress\Includes\Settings\Settings::get_group("projects", []);
        $data = $project
            ? $project->to_array()
            : [
                "name" => "",
                "description" => "",
                "status" => $this->taxonomy_default(
                    "pp_project_status",
                    $defaults["default_status"] ?? "",
                    "planning",
                ),
                "priority" => $this->taxonomy_default(
                    "pp_project_priority",
                    $defaults["default_priority"] ?? "",
                    "normal",
                ),
                "visibility" => $this->taxonomy_default(
                    "pp_project_visibility",
                    $defaults["default_visibility"] ?? "",
                    "private",
                ),
            ];
        $field_values = $project ? $this->fields->values($project_id) : [];
        $global_fields = $this->fields->all(true);
        ?>
		<form
			class="card card-body"
			method="post"
			action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
		>
			<?php echo FormFieldHelper::input( "action", "projectpress_project_save", [ "type" => "hidden" ] ); ?>
			<?php echo FormFieldHelper::input( "project_id", (string) $project_id, [ "type" => "hidden" ] ); ?>
			<?php wp_nonce_field("projectpress_project_save"); ?>

			<div class="mb-3">
				<?php echo FormFieldHelper::label("project-name", __("Name", "projectpress")); ?>
				<?php echo FormFieldHelper::text_input("name", (string) $data["name"], [
        "id" => "project-name",
        "required" => true,
    ]); ?>
			</div>

			<div class="mb-3">
				<?php echo FormFieldHelper::label("project-description", __("Description", "projectpress")); ?>
				<?php echo FormFieldHelper::textarea("description", (string) $data["description"], [
        "id" => "project-description",
        "rows" => 5,
    ]); ?>
			</div>

			<div class="row g-3">
				<div class="col-md-4">
					<?php echo FormFieldHelper::select(
         "status",
         $this->taxonomy_choices("pp_project_status"),
         $data["status"],
     ); ?>
				</div>
				<div class="col-md-4">
					<?php echo FormFieldHelper::select(
         "priority",
         $this->taxonomy_choices("pp_project_priority"),
         $data["priority"],
     ); ?>
				</div>
				<div class="col-md-4">
					<?php echo FormFieldHelper::select(
         "visibility",
         $this->taxonomy_choices("pp_project_visibility"),
         $data["visibility"],
     ); ?>
				</div>
			</div>

			<hr />

			<div class="row g-3">
				<?php foreach ($this->classification_map() as $field => $definition): ?>
					<?php
     $terms = $this->classifications->terms($definition["taxonomy"]);
     $selected = $project ? $this->classifications->assigned_term_ids($project_id, $definition["taxonomy"]) : [];
     ?>
					<div class="col-md-6">
						<?php echo FormFieldHelper::label( "project-" . $field, $definition["label"] ); ?>
						<?php
						$options = [];
						foreach ( $terms as $term ) {
							$options[ (string) $term->term_id ] = $term->name;
						}
						echo FormFieldHelper::bootstrap_multiselect(
							$field,
							[
								"id" => "project-" . $field,
								"data" => array_map(
									static fn( string $value, string $label ): array => [ "value" => $value, "label" => $label ],
									array_keys( $options ),
									array_values( $options ),
								),
								"selected" => array_map( "strval", $selected ),
								"width" => "100%",
							],
						);
						?>
					</div>
				<?php endforeach; ?>
			</div>

			<?php if ($global_fields): ?>
				<hr />
				<h2 class="h5"><?php esc_html_e("Global Fields", "projectpress"); ?></h2>
				<div class="row g-3">
					<?php foreach ($global_fields as $field): ?>
						<div class="col-md-6">
							<?php $this->render_global_field($field, $field_values[(int) $field["id"]] ?? null); ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php echo FormFieldHelper::button(
				$project ? __( "Update Project", "projectpress" ) : __( "Create Project", "projectpress" ),
				[ "type" => "submit", "class" => "btn-primary mt-3" ],
			); ?>
		</form>
		<?php
    }
    /**
     * Handles saving a project.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_save(): void {
        check_admin_referer("projectpress_project_save");

        $id = RequestHelper::integer($_POST, "project_id", 0);
        $input = [
            "name" => RequestHelper::text($_POST, "name", ""),
            "description" => RequestHelper::text($_POST, "description", ""),
        ];
        if (array_key_exists("slug", $_POST)) {
            $slug = RequestHelper::slug($_POST, "slug", "");
            if ("" !== $slug) {
                $input["slug"] = $slug;
            }
        }
        if (array_key_exists("key", $_POST)) {
            $key = RequestHelper::key($_POST, "key", "");
            if ("" !== $key) {
                $input["key"] = $key;
            }
        }
        if (array_key_exists("owner_id", $_POST)) {
            $input["owner_id"] = RequestHelper::integer($_POST, "owner_id", get_current_user_id());
        }
        if (array_key_exists("start_date", $_POST)) {
            $input["start_date"] = RequestHelper::text($_POST, "start_date", "");
        }
        if (array_key_exists("target_end_date", $_POST)) {
            $input["target_end_date"] = RequestHelper::text($_POST, "target_end_date", "");
        }
        foreach (["status", "priority", "visibility"] as $field) {
            if (array_key_exists($field, $_POST)) {
                $input[$field] = RequestHelper::key($_POST, $field, "");
            }
        }

        if ($id > 0) {
            $project = $this->projects->find($id);
            $result = $project
                ? $this->projects->service()->update($project, $input)
                : new \WP_Error("projectpress_project_not_found", __("Project not found.", "projectpress"));
        } else {
            $result = $this->projects->create($input);
        }

        if (!is_wp_error($result) && $result instanceof Project) {
            foreach ($this->classification_map() as $field => $definition) {
                $this->classifications->assign(
                    $result->get_id(),
                    $definition["taxonomy"],
                    array_map("absint", RequestHelper::array($_POST, $field, [])),
                );
            }

            $field_result = $this->field_service->save_project_values($result->get_id(), $this->project_field_input());
            if (is_wp_error($field_result)) {
                $result = $field_result;
            }
        }

        $this->redirect_result($result);
    }
    /**
     * Handles archiving a project.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_archive(): void {
        check_admin_referer("projectpress_project_archive");
        $this->handle_single_lifecycle("archive");
    }

    /**
     * Handles restoring a project.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_restore(): void {
        check_admin_referer("projectpress_project_restore");
        $this->handle_single_lifecycle("restore");
    }

    /**
     * Handles deleting a project.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_delete(): void {
        check_admin_referer("projectpress_project_delete");
        $this->handle_single_lifecycle("delete");
    }

    /**
     * Handles bulk actions on projects.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_bulk(): void {
        check_admin_referer("projectpress_projects_bulk");

        $action = RequestHelper::key($_POST, "bulk_action", "");
        if (!in_array($action, ["archive", "restore"], true)) {
            $this->redirect_result(
                new \WP_Error("projectpress_bulk_action_invalid", __("Select a valid bulk action.", "projectpress")),
            );
        }

        $ids = array_unique(array_filter(array_map("absint", RequestHelper::array($_POST, "project_ids", []))));

        if (empty($ids)) {
            $this->redirect_result(
                new \WP_Error("projectpress_bulk_empty", __("Select at least one project.", "projectpress")),
            );
        }

        $processed = 0;
        $skipped = 0;

        foreach ($ids as $id) {
            $project = $this->projects->find($id);
            if (!$project) {
                ++$skipped;
                continue;
            }

            $result =
                "archive" === $action
                    ? $this->projects->service()->archive($project)
                    : $this->projects->service()->restore($project);

            if (is_wp_error($result)) {
                ++$skipped;
                continue;
            }

            ++$processed;
        }

        $this->redirect_result(true, [
            "bulk_processed" => $processed,
            "bulk_skipped" => $skipped,
        ]);
    }

    /**
     * Handles a single lifecycle action on a project.
     *
     * @param string $action The lifecycle action to perform (archive, restore, delete).
     * @return void
     * @since 1.0.0
     */
    private function handle_single_lifecycle(string $action): void {
        $id = RequestHelper::integer($_POST, "project_id", 0);
        $project = $this->projects->find($id);

        if (!$project) {
            $this->redirect_result(
                new \WP_Error("projectpress_project_not_found", __("Project not found.", "projectpress")),
            );
        }

        $service = $this->projects->service();
        $result =
            "archive" === $action
                ? $service->archive($project)
                : ("restore" === $action
                    ? $service->restore($project)
                    : $service->delete($project));

        $this->redirect_result($result);
    }
    /**
     * Renders the lifecycle action buttons for a project.
     *
     * @param DomainProject $project The project to render actions for.
     * @return void
     * @since 1.0.0
     */
    private function render_lifecycle_actions(DomainProject $project): void {
        $archived = "archived" === $project->get_status(); ?>
		<div class="d-flex gap-1 flex-wrap">
			<?php if ($archived): ?>
				<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
					<?php echo FormFieldHelper::input( "action", "projectpress_project_restore", [ "type" => "hidden" ] ); ?>
					<?php echo FormFieldHelper::input( "project_id", (string) $project->get_id(), [ "type" => "hidden" ] ); ?>
					<?php wp_nonce_field("projectpress_project_restore"); ?>
					<?php echo FormFieldHelper::button( __( "Restore", "projectpress" ), [ "type" => "submit", "class" => "btn-sm btn-outline-primary" ] ); ?>
				</form>

				<?php if (current_user_can("projectpress_projects_delete") || current_user_can("manage_options")): ?>
					<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
						<?php echo FormFieldHelper::input( "action", "projectpress_project_delete", [ "type" => "hidden" ] ); ?>
						<?php echo FormFieldHelper::input( "project_id", (string) $project->get_id(), [ "type" => "hidden" ] ); ?>
						<?php wp_nonce_field("projectpress_project_delete"); ?>
						<?php echo FormFieldHelper::button( __( "Delete Permanently", "projectpress" ), [ "type" => "submit", "class" => "btn-sm btn-outline-danger" ] ); ?>
					</form>
				<?php endif; ?>
			<?php else: ?>
				<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>">
					<?php echo FormFieldHelper::input( "action", "projectpress_project_archive", [ "type" => "hidden" ] ); ?>
					<?php echo FormFieldHelper::input( "project_id", (string) $project->get_id(), [ "type" => "hidden" ] ); ?>
					<?php wp_nonce_field("projectpress_project_archive"); ?>
					<?php echo FormFieldHelper::button( __( "Archive", "projectpress" ), [ "type" => "submit", "class" => "btn-sm btn-outline-secondary" ] ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
    }
    /**
     * Renders a global field for a project.
     *
     * @param array $field The field definition.
     * @param array|null $row The current row data.
     * @return void
     * @since 1.0.0
     */
    private function render_global_field(array $field, ?array $row): void {
        $id = (int) $field["id"];
        $name = "project_fields[" . $id . "]";
        $html_id = "project-field-" . $id;
        $type = (string) $field["field_type"];
        $value = $this->field_service->display_value($field, $row);
        $required = !empty($field["is_required"]);
        ?>
		<?php echo FormFieldHelper::label(
			$html_id,
			(string) $field["field_name"] . ($required ? " *" : ""),
		); ?>

		<?php if ("textarea" === $type): ?>
			<?php echo FormFieldHelper::textarea(
				$name,
				$value,
				[
					"id" => $html_id,
					"required" => $required,
					"rows" => 4,
				],
			); ?>
		<?php elseif ("boolean" === $type): ?>
			<?php echo FormFieldHelper::checkbox(
				$name,
				"1",
				"",
				[
					"id" => $html_id,
					"checked" => "1" === (string) $value,
				],
			); ?>
		<?php else: ?>
			<?php
   $input_type = in_array($type, ["integer", "decimal", "user"], true)
       ? "number"
       : ("email" === $type
           ? "email"
           : ("url" === $type
               ? "url"
               : ("date" === $type
                   ? "date"
                   : ("datetime" === $type
                       ? "datetime-local"
                       : "text"))));
   $display =
       "datetime" === $type && $value
           ? gmdate("Y-m-d\TH:i", strtotime($value))
           : ("date" === $type && $value
               ? substr($value, 0, 10)
               : $value);
   ?>
			<?php echo FormFieldHelper::input(
				$name,
				(string) $display,
				[
					"id" => $html_id,
					"type" => $input_type,
					"required" => $required,
				],
			); ?>
		<?php endif; ?>

		<?php if (!empty($field["field_description"])): ?>
			<div class="form-text"><?php echo esc_html($field["field_description"]); ?></div>
		<?php endif; ?>
		<?php
    }
    /**
     * Renders a project field input.
     *
     * @param array $field The field definition.
     * @param array|null $row The current row data.
     * @return void
     * @since 1.0.0
     */
    private function taxonomy_choices(string $taxonomy): array {
        return ProjectClassificationRepository::value_choices($taxonomy);
    }

    private function taxonomy_term_name(string $taxonomy, string $slug): string {
        if ("" === $slug) {
            return __("Unassigned", "projectpress");
        }
        $term = get_term_by("slug", $slug, $taxonomy);
        return $term && !is_wp_error($term)
            ? $term->name
            : ucwords(str_replace("_", " ", $slug));
    }

    private function taxonomy_default(string $taxonomy, string $configured, string $fallback): string {
        return ProjectClassificationRepository::value_default($taxonomy, $configured, $fallback);
    }

    private function choices(array $values, string $all): array {
        $choices = ["" => $all];
        foreach ($values as $value) {
            $choices[$value] = ucwords(str_replace("_", " ", $value));
        }
        return $choices;
    }
    /**
     * Generates choices for a select input.
     *
     * @param array $values The available values.
     * @param string $all The label for the "all" option.
     * @return array The choices array.
     * @since 1.0.0
     */
    private function term_choices(string $taxonomy, string $all): array {
        $choices = [0 => $all];
        foreach ($this->classifications->terms($taxonomy) as $term) {
            $choices[(int) $term->term_id] = $term->name;
        }
        return $choices;
    }
    /**
     * Generates term choices for a taxonomy.
     *
     * @param string $taxonomy The taxonomy name.
     * @param string $all The label for the "all" option.
     * @return array The choices array.
     * @since 1.0.0
     */
    private function filter_map(): array {
        return [
            "project_type" => [
                "taxonomy" => "pp_project_type",
                "all" => __("All types", "projectpress"),
            ],
            "project_category" => [
                "taxonomy" => "pp_project_category",
                "all" => __("All categories", "projectpress"),
            ],
            "project_tag" => [
                "taxonomy" => "pp_project_tag",
                "all" => __("All tags", "projectpress"),
            ],
            "project_label" => [
                "taxonomy" => "pp_project_label",
                "all" => __("All labels", "projectpress"),
            ],
        ];
    }
    /**
     * Returns the mapping of filterable project attributes.
     *
     * @return array The filter map.
     * @since 1.0.0
     */
    private function project_field_input(): array {
        $raw = RequestHelper::array($_POST, "project_fields", []);
        $values = [];

        foreach ($raw as $id => $value) {
            $id = absint($id);
            if ($id > 0) {
                $values[$id] = is_array($value)
                    ? array_map("sanitize_text_field", $value)
                    : sanitize_text_field((string) $value);
            }
        }

        return $values;
    }
    /**
     * Returns the mapping of project classification taxonomies.
     *
     * @return array The classification map.
     * @since 1.0.0
     */
    private function classification_map(): array {
        return [
            "project_types" => [
                "taxonomy" => "pp_project_type",
                "label" => __("Types", "projectpress"),
            ],
            "project_categories" => [
                "taxonomy" => "pp_project_category",
                "label" => __("Categories", "projectpress"),
            ],
            "project_tags" => [
                "taxonomy" => "pp_project_tag",
                "label" => __("Tags", "projectpress"),
            ],
            "project_labels" => [
                "taxonomy" => "pp_project_label",
                "label" => __("Labels", "projectpress"),
            ],
        ];
    }
    /**
     * Redirects to the project result page with appropriate query parameters.
     *
     * @param WP_Error|mixed $result The result of the project operation.
     * @param array $args Additional query arguments.
     * @return void
     * @since 1.0.0
     */
    private function redirect_result($result, array $args = []): void {
        $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=projects");

        if (is_wp_error($result)) {
            $url = add_query_arg("project_error", rawurlencode($result->get_error_message()), $url);
        } else {
            $url = add_query_arg(array_merge(["project_saved" => "1"], $args), $url);
        }

        wp_safe_redirect($url);
        exit();
    }

}
