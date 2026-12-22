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
use ProjectPress\Includes\Functions\Admin\FunctionsProjects;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Project\Core\ProjectFieldRepository;
use ProjectPress\Includes\Project\Core\ProjectFieldService;
use ProjectPress\Includes\Project\Core\Project as DomainProject;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectService;
use ProjectPress\Includes\Project\Core\ProjectSettingsRepository;
use ProjectPress\Includes\Project\Core\TeamRepository;
use ProjectPress\Includes\Project\ProjectManager as DomainProjectManager;
use ProjectPress\Includes\Project\Work\MilestoneRepository;
use ProjectPress\Includes\Project\Work\MilestoneService;
use ProjectPress\Includes\Project\Work\TaskRepository;
use ProjectPress\Includes\Project\Work\TaskService;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;
use ProjectPress\Admin\Manager\Projects\Backlog;
use ProjectPress\Admin\Manager\Projects\Collaboration;
use ProjectPress\Admin\Manager\Projects\Delivery;
use ProjectPress\Admin\Manager\Projects\Governance;
use ProjectPress\Admin\Manager\Projects\Milestones;
use ProjectPress\Admin\Manager\Projects\PeopleCommunication;
use ProjectPress\Admin\Manager\Projects\Planning;
use ProjectPress\Admin\Manager\Projects\Quality;
use ProjectPress\Admin\Manager\Projects\Reporting;
use ProjectPress\Admin\Manager\Projects\Requirements;
use ProjectPress\Admin\Manager\Projects\Tasks;
use ProjectPress\Admin\Manager\Projects\Teams;
use ProjectPress\Admin\Manager\Projects\WorkspaceContent;
use ProjectPress\Includes\Settings\Settings;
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

	private ProjectSettingsRepository $project_settings;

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
		$this->project_settings = new ProjectSettingsRepository();
		$this->field_service = new ProjectFieldService(
			$this->fields,
			$this->projects->repository(),
			$this->permissions,
		);
	}

    /**
     * Render the project list.
     *
     * @param array $args Query arguments for fetching projects.
     * @return void
     * @since 1.0.0
     */
    public function render_project_list(): void {
        $project_settings = Settings::get_group("projects", []);
        $per_page = absint($project_settings["backend_projects_per_page"] ?? 20);
        $per_page = $per_page > 0 ? min(100, $per_page) : 20;
        $args = [
            "page" => 1,
            "per_page" => $per_page,
            "order_by" => sanitize_key((string) ($project_settings["project_list_order_by"] ?? "updated_at")),
            "order" => "ASC" === strtoupper((string) ($project_settings["project_list_order"] ?? "DESC"))
                ? "ASC"
                : "DESC",
            "include_archived" => in_array(
                $project_settings["project_list_include_archived"] ?? false,
                [true, 1, "1"],
                true,
            ),
        ];

        $projects = [];
        $total = $this->projects->count($args);
        $pages = max(1, (int) ceil($total / $per_page));

        for ($page = 1; $page <= $pages; $page++) {
            $args["page"] = $page;
            $projects = array_merge($projects, $this->projects->query($args));
        }
        $rows = [];
        foreach ($projects as $project) {
            $row = $this->format_project_datatable_row([], $project);
            $rows[] = array_merge(
                [
                    "checkbox" => "",
                    "key" => "",
                    "name" => "",
                    "owner" => "",
                    "type" => "",
                    "status" => "",
                    "priority" => "",
                    "start_date" => "",
                    "target_end_date" => "",
                    "actions" => "",
                ],
                $row,
            );
        }
        ?>
		<div class="d-flex justify-content-between align-items-center mb-3">
			<p class="text-secondary mb-0">
				<?php printf( esc_html( _n("%d project found.", "%d projects found.", $total, "projectpress") ), $total ); ?>
			</p>
			<?php if (current_user_can("manage_options") || current_user_can("projectpress_projects_create")): ?>
				<?php echo FormFieldHelper::button(
					FAHelper::icon("wand-magic-sparkles") .' '. __( "New Project Wizard", "projectpress" ),
					[
						"type" => "button",
						"href" => admin_url("admin.php?page=projectpress&group=project-manager&tab=projects&wizard=new"),
						"class" => "btn-outline-primary",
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
					[
						"type" => "submit",
						"class" => "btn-outline-secondary"
					],
				); ?>
			</div>
			<div class="table-responsive">
				<?php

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
							"defaultContent" => "",
						],
						[
							"field" => "key",
							"title" => __("Key", "projectpress"),
							"escape" => false,
							"defaultContent" => "",
						],
						[
							"field" => "name",
							"title" => __("Project", "projectpress"),
							"escape" => false,
							"defaultContent" => "",
						],
						[
							"field" => "owner",
							"title" => __("Owner", "projectpress"),
							"defaultContent" => "",
						],
						[
							"field" => "type",
							"title" => __("Type", "projectpress"),
							"defaultContent" => "",
						],
						[
							"field" => "status",
							"title" => __("Status", "projectpress"),
							"defaultContent" => "",
						],
						[
							"field" => "priority",
							"title" => __("Priority", "projectpress"),
							"defaultContent" => "",
						],
						[
							"field" => "start_date",
							"title" => __("Start Date", "projectpress"),
							"defaultContent" => "",
						],
						[
							"field" => "target_end_date",
							"title" => __("Target Date", "projectpress"),
							"defaultContent" => "",
						],
						[
							"field" => "actions",
							"title" => __("Actions", "projectpress"),
							"searchable" => false,
							"orderable" => false,
							"escape" => false,
							"defaultContent" => "",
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
    }
	/**
	 * Format a wiki DataTables row.
	 *
	 * @param array<string,mixed> $row   DataTables row.
	 * @param \WP_Post            $projects  Project post.
	 * @param array<string,mixed> $request DataTables request.
	 * @param array<string,mixed> $config Table configuration.
	 * @return array<string,mixed>
	 */
	public function format_project_datatable_row(array $row, $projects, array $request = [], array $config = []): array {
		$row["checkbox"] = FormFieldHelper::checkbox(
				"project_ids[]",
				(string) $projects->get_id(),
				"",
				[
					"id" => "project-select-" . $projects->get_id(),
					"class" => "projectpress-row-checkbox",
				],
			);
		$row["key"] = (string) $projects->get_key();
		$overview_url = admin_url(
			"admin.php?page=projectpress&group=project-manager&tab=overview&project_id=" .
			absint($projects->get_id()),
		);
		$row["name"] = '<a class="fw-semibold" href="' . esc_url($overview_url) . '">' .
			esc_html($projects->get_name()) . '</a>';
		$owner = $projects->get_owner_id() ? get_user_by("id", $projects->get_owner_id()) : false;
		$type_ids = $this->classifications->assigned_term_ids(
			$projects->get_id(),
			"pp_project_type",
		);
		$type_names = [];
		foreach ($type_ids as $term_id) {
			$term = get_term((int) $term_id, "pp_project_type");
			if ($term && !is_wp_error($term)) {
				$type_names[] = $term->name;
			}
		}
		$row["owner"] = $owner ? $owner->display_name : __("Unassigned", "projectpress");
		$row["type"] = empty($type_names) ? __("Unassigned", "projectpress") : implode(", ", $type_names);
		$row["status"] = $this->taxonomy_term_name("pp_status", $projects->get_status());
		$row["priority"] = $this->taxonomy_term_name("pp_priority", $projects->get_priority());
		$row["start_date"] = $projects->get_start_date() ? $projects->get_start_date()->format("Y-m-d") : "";
		$row["target_end_date"] = $projects->get_target_end_date() ? $projects->get_target_end_date()->format("Y-m-d") : "";
		$modal_id = "projectpress-project-modal-" . absint($projects->get_id());
		$wizard_status = absint($projects->get_wizard());
		$wizard_button = "";
		if (9 !== $wizard_status) {
			$next_stage = min(6, max(1, $wizard_status + 1));
			$wizard_button = FormFieldHelper::button(
				FAHelper::faicon("wand-magic-sparkles"),
				[
					"type" => "button",
					"href" => admin_url("admin.php?page=projectpress&group=project-manager&tab=projects&id=" . absint($projects->get_id()) . "&wizard=continue&stage=" . $next_stage),
					"class" => "btn btn-outline-secondary btn-sm",
				]
			);
		}
		$row["actions"] =
			'<div class="btn-group" role="group" aria-label="' . esc_attr__("Project Actions", "projectpress") . '">' .
			$wizard_button .
			FormFieldHelper::button(
                FAHelper::faicon("file-lines"), [
                    "href" => $overview_url,
                    "type" => "button",
                    "class" => "btn btn-outline-secondary btn-sm",
                ]
            ) .
			FormFieldHelper::button(
                FAHelper::faicon("trash"), [
                    "type" => "button",
                    "class" => "btn btn-outline-danger btn-sm",
                    "data-bs-toggle" => "modal",
                    "data-bs-target" => "#projectpress-actions-modal",
                    "data-projectpress-action" => "delete-project",
                    "data-project-id" => absint($projects->get_id()),
                    "data-project-title" => $projects->get_name(),
                    "data-project-nonce" => wp_create_nonce("projectpress_delete_project"),
                ]
            ) .
			"</div>";
		return $row;
	}

	/**
	 * Render the Project Wizard.
	 * Supports creating a new project and continuing an existing wizard.
	 *
	 * @param int $project_id Project ID, or 0 for a new project.
	 * @return void
	 * @since 1.0.0
	 */
	public function render_project_wizard(int $project_id = 0): void {

		/*
		* ---------------------------------------------------------
		* Initialisation
		* ---------------------------------------------------------
		*/

		$project_id = absint($project_id);

		if (
			0 === $project_id &&
			"continue" === RequestHelper::get_key("wizard", "")
		) {
			echo '<div class="alert alert-danger">';
			esc_html_e("A project is required to continue the wizard.", "projectpress");
			echo "</div>";
			return;
		}

		$project = $project_id > 0
			? $this->projects->find($project_id)
			: null;

		if ($project_id > 0 && !$project) {
			echo '<div class="alert alert-danger">';
			esc_html_e("Project not found.", "projectpress");
			echo '</div>';
			return;
		}

		if ($project && !$this->permissions->can_edit($project)) {
			echo '<div class="alert alert-danger">';
			esc_html_e(
				"You do not have permission to modify this project.",
				"projectpress"
			);
			echo '</div>';
			return;
		}

		if (
			!$project &&
			!current_user_can("manage_options") &&
			!current_user_can("projectpress_projects_create")
		) {
			echo '<div class="alert alert-danger">';
			esc_html_e(
				"You do not have permission to create projects.",
				"projectpress"
			);
			echo '</div>';
			return;
		}

		$defaults = Settings::get_group("projects", []);

		$is_new = !$project;
		$project_error = RequestHelper::get_text("project_error", "");
		if ("" !== $project_error) {
			echo '<div class="alert alert-danger">' . esc_html($project_error) . '</div>';
		}

		$wizard_status = $project
			? (int) $project->get_wizard()
			: 0;

		$wizard_status = in_array(
			$wizard_status,
			[0, 1, 2, 3, 4, 5, 6, 9],
			true
		) ? $wizard_status : 0;

		$requested_stage = RequestHelper::get_text(
			"stage",
			""
		);

		$default_stage = $wizard_status >= 1 && $wizard_status <= 5
			? $wizard_status + 1
			: (9 === $wizard_status ? 6 : 1);

		$stage = $is_new
			? 1
			: (
				$requested_stage !== ""
					? absint($requested_stage)
					: $default_stage
			);

		$stage = max(1, min(6, $stage));

		/*
		* Users cannot jump ahead of the stage currently reached.
		* Previously reached stages remain accessible.
		*/

		if (9 === $wizard_status) {
			?>
			<div class="alert alert-info d-flex align-items-center justify-content-between">
				<span><?php esc_html_e("The project wizard is complete for this project.", "projectpress"); ?></span>
				<a class="btn btn-outline-primary" href="<?php echo esc_url($projects_url ?? admin_url("admin.php?page=projectpress&group=project-manager&tab=projects")); ?>">
					<?php esc_html_e("Back to Projects", "projectpress"); ?>
				</a>
			</div>
			<?php
			return;
		}

		$maximum_stage = $wizard_status >= 1
			? min(6, $wizard_status + 1)
			: 1;
		$stage = min($stage, $maximum_stage);

		/*
		* ---------------------------------------------------------
		* Stage Definitions
		* ---------------------------------------------------------
		*/

		$stages = [
			1 => [
				"title" => __("Details", "projectpress"),
				"subtitle" => __("Project information", "projectpress"),
				"heading" => __("Project Details", "projectpress"),
				"description" => __(
					"Provide the basic information for your project.",
					"projectpress"
				),
				"icon" => "fa-folder-open",
			],
			2 => [
				"title" => __("Team", "projectpress"),
				"subtitle" => __("Members & Access", "projectpress"),
				"heading" => __("Team & Access", "projectpress"),
				"description" => __(
					"Assign a team and configure project access.",
					"projectpress"
				),
				"icon" => "fa-users",
			],
			3 => [
				"title" => __("Milestones", "projectpress"),
				"subtitle" => __("Project goals", "projectpress"),
				"heading" => __("Project Milestones", "projectpress"),
				"description" => __(
					"Define the important goals and deliverables.",
					"projectpress"
				),
				"icon" => "fa-flag",
			],
			4 => [
				"title" => __("Tasks", "projectpress"),
				"subtitle" => __("Initial work", "projectpress"),
				"heading" => __("Project Tasks", "projectpress"),
				"description" => __(
					"Break your project into manageable tasks.",
					"projectpress"
				),
				"icon" => "fa-list-check",
			],
			5 => [
				"title" => __("Schedule", "projectpress"),
				"subtitle" => __("Dates & Timeline", "projectpress"),
				"heading" => __("Project Schedule", "projectpress"),
				"description" => __(
					"Configure project dates and working calendar.",
					"projectpress"
				),
				"icon" => "fa-calendar-days",
			],
			6 => [
				"title" => __("Review", "projectpress"),
				"subtitle" => __("Confirm & Finish", "projectpress"),
				"heading" => __("Review Project", "projectpress"),
				"description" => __(
					"Review the project information before finishing.",
					"projectpress"
				),
				"icon" => "fa-clipboard-check",
			],
		];

		/*
		* ---------------------------------------------------------
		* Project Information
		* ---------------------------------------------------------
		*/

		$project_name = $project
			? $project->get_name()
			: "";

		$project_description = $project
			? $project->get_description()
			: "";

		$project_slug = $project
			? $project->get_slug()
			: "";

		$project_key = $project
			? $project->get_key()
			: "";

		$project_owner_id = $project && $project->get_owner_id()
			? (string) $project->get_owner_id()
			: (
				"selected_user" === sanitize_key(
					(string) (
						$defaults["project_default_owner_policy"]
						?? "creator"
					)
				)
				&& absint($defaults["project_default_owner_id"] ?? 0) > 0
					? (string) absint(
						$defaults["project_default_owner_id"]
					)
					: (string) get_current_user_id()
			);

		$project_start_date = (
			$project && $project->get_start_date()
		)
			? $project->get_start_date()->format("Y-m-d")
			: "";

		$project_target_date = (
			$project && $project->get_target_end_date()
		)
			? $project->get_target_end_date()->format("Y-m-d")
			: "";

		/*
		* ---------------------------------------------------------
		* Classification Choices
		* ---------------------------------------------------------
		*/

		$status_choices =
			ProjectClassificationRepository::value_choices(
				"pp_status",
				"project"
			);

		$priority_choices =
			ProjectClassificationRepository::value_choices(
				"pp_priority",
				"project"
			);

		$status_select_choices = $this->term_select_choices(
			"pp_status",
			false,
			true
		);
		$priority_select_choices = $this->term_select_choices(
			"pp_priority",
			false,
			true
		);

		$visibility_choices =
			FunctionsProjects::project_visibility_labels();

		$configured_status = $project
			? $project->get_status()
			: sanitize_key(
				(string) ($defaults["default_status"] ?? "planning")
			);

		$project_status = array_key_exists(
			$configured_status,
			$status_choices
		)
			? $configured_status
			: (array_key_first($status_choices) ?: "");

		$configured_priority = $project
			? $project->get_priority()
			: sanitize_key(
				(string) ($defaults["default_priority"] ?? "normal")
			);

		$project_priority = array_key_exists(
			$configured_priority,
			$priority_choices
		)
			? $configured_priority
			: (array_key_first($priority_choices) ?: "");

		$configured_visibility = $project
			? $project->get_visibility()
			: sanitize_key(
				(string) ($defaults["default_visibility"] ?? "private")
			);

		$project_visibility = array_key_exists(
			$configured_visibility,
			$visibility_choices
		)
			? $configured_visibility
			: "private";

		/*
		* ---------------------------------------------------------
		* User Choices
		* ---------------------------------------------------------
		*/

		$user_choices = [
			"" => __("Select a user", "projectpress"),
		];

		foreach (
			get_users([
				"fields" => ["ID", "display_name"],
				"orderby" => "display_name",
				"order" => "ASC",
				"number" => -1,
			]) as $user
		) {
			$user_choices[(string) $user->ID] =
				$user->display_name;
		}

		/*
		* ---------------------------------------------------------
		* Team Choices
		* ---------------------------------------------------------
		*/

		$team_choices = [
			"" => __("No default team", "projectpress"),
		] + TeamRepository::choices();

		$team_repository = new TeamRepository();

		$selected_team_id = "";

		if ($project) {
			foreach (
				$team_repository->for_project($project_id)
				as $assignment
			) {
				$selected_team_id = (string) absint(
					$assignment["team_id"]
				);
				break;
			}
		} elseif (
			absint($defaults["project_default_team_id"] ?? 0) > 0
		) {
			$selected_team_id = (string) absint(
				$defaults["project_default_team_id"]
			);
		}

		/*
		* ---------------------------------------------------------
		* Project Classification Data
		* ---------------------------------------------------------
		*/

		$classification_definitions = [
			"project_types" => "pp_project_type",
			"project_categories" => "pp_project_category",
			"project_tags" => "pp_project_tag",
			"project_labels" => "pp_project_label",
		];

		$classification_choices = [];
		$classification_selected = [];

		foreach (
			$classification_definitions as $field => $taxonomy
		) {
			$classification_choices[$field] = [];

			foreach (
				$this->classifications->terms($taxonomy) as $term
			) {
				$icon = sanitize_key((string) get_term_meta($term->term_id, "_pp_icon", true));
				$colour = sanitize_hex_color((string) get_term_meta($term->term_id, "_pp_colour", true));
				$content = "";
				if ("" !== $colour) {
					$content .= '<span class="d-inline-block rounded-circle me-2" style="width:.75rem;height:.75rem;background:' . esc_attr($colour) . ';vertical-align:-.1rem;"></span>';
				}
				if ("" !== $icon) {
					$content .= FAHelper::icon($icon, [
						"class" => "me-2",
						"aria-hidden" => "true",
					]);
				}
				$content .= esc_html($term->name);

				$classification_choices[$field][] = [
					"value" => (string) $term->term_id,
					"label" => $term->name,
					"content" => $content,
				];
			}

			$classification_selected[$field] = $project
				? array_map(
					"strval",
					$this->classifications->assigned_term_ids(
						$project_id,
						$taxonomy
					)
				)
				: [];
		}

		if (
			$is_new &&
			absint($defaults["project_default_type_id"] ?? 0) > 0
		) {
			$classification_selected["project_types"] = [
				(string) absint(
					$defaults["project_default_type_id"]
				),
			];
		}

		/*
		* ---------------------------------------------------------
		* Calendar Settings
		* ---------------------------------------------------------
		*/

		$calendar_settings = $project
			? $this->project_settings_map($project_id)
			: [];

		$allow_calendar_overrides = !empty(
			$defaults["project_allow_calendar_overrides"]
		);

		$project_date_format =
			$calendar_settings["project_date_format"]
			?? (string) (
				$defaults["project_date_format"] ?? "inherit"
			);

		$project_date_format_custom =
			$calendar_settings["project_date_format_custom"]
			?? (string) (
				$defaults["project_date_format_custom"] ?? ""
			);

		$project_time_format =
			$calendar_settings["project_time_format"]
			?? (string) (
				$defaults["project_time_format"] ?? "inherit"
			);

		$project_time_format_custom =
			$calendar_settings["project_time_format_custom"]
			?? (string) (
				$defaults["project_time_format_custom"] ?? ""
			);

		$project_week_start =
			$calendar_settings["project_week_start"]
			?? (string) (
				$defaults["project_week_start"] ?? "inherit"
			);

		$project_working_days =
			$this->project_setting_working_days(
				$calendar_settings["project_working_days"] ?? null,
				is_array($defaults["project_working_days"] ?? null)
					? $defaults["project_working_days"]
					: [1, 2, 3, 4, 5]
			);

		$project_working_hours_per_day = absint(
			$calendar_settings["project_working_hours_per_day"]
			?? ($defaults["project_working_hours_per_day"] ?? 8)
		);

		/*
		* ---------------------------------------------------------
		* Existing Milestones and Tasks
		* ---------------------------------------------------------
		*/

		$milestones = [];
		$tasks = [];

		if ($project) {
			$milestone_repository =
				new \ProjectPress\Includes\Project\Work\MilestoneRepository();

			$task_repository =
				new \ProjectPress\Includes\Project\Work\TaskRepository();

			$milestones = $milestone_repository->for_project(
				$project_id
			);

			$tasks = $task_repository->for_project(
				$project_id
			);
		}

		/*
		* ---------------------------------------------------------
		* Wizard URLs
		* ---------------------------------------------------------
		*/

		$base_url = admin_url("admin.php");

		$wizard_url = static function (
			int $id,
			int $target_stage
		) use ($base_url): string {

			return add_query_arg(
				[
					"page" => "projectpress",
					"group" => "project-manager",
					"tab" => "projects",
					"id" => $id,
					"wizard" => "continue",
					"stage" => $target_stage,
				],
				$base_url
			);
		};

		$projects_url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "projects",
			],
			$base_url
		);

		$project_overview_url = add_query_arg(
			[
				"page" => "projectpress",
				"group" => "project-manager",
				"tab" => "projects",
				"id" => $project_id,
				"p" => "overview"
			],
			$base_url
		);

		/*
		* ---------------------------------------------------------
		* Progress
		* ---------------------------------------------------------
		*/

		$progress_stage = $wizard_status === 9
			? 6
			: max(1, $wizard_status);

		$progress = $wizard_status === 9
			? 100
			: (int) round(($wizard_status / 6) * 100);

		$current_stage = $stages[$stage];

		?>
		<div
			class="projectpress-project-wizard"
			id="projectpress-project-wizard"
		>
			<!-- Page Header -->
			<div class="d-flex align-items-start gap-3 mb-4">
				<div class="text-primary fs-1">
					<?php echo FAHelper::icon("folder-plus"); ?>
				</div>
				<div class="flex-grow-1">
					<h1 class="h2 mb-1">
						<?php
						echo esc_html(
							$is_new
								? __("Create Project", "projectpress")
								: __("Project Wizard", "projectpress")
						);
						?>
					</h1>
					<p class="text-secondary mb-0">
						<?php
						esc_html_e(
							"Set up your project step by step.",
							"projectpress"
						);
						?>
					</p>
				</div>
			</div>
			<!-- Breadcrumb -->
			<nav aria-label="breadcrumb" class="mb-4">
				<ol class="breadcrumb">
					<li class="breadcrumb-item">
						<a href="<?php echo esc_url($projects_url); ?>">
							<?php esc_html_e("Projects", "projectpress"); ?>
						</a>
					</li>
					<li class="breadcrumb-item active">
						<?php
						echo esc_html(
							$is_new
								? __("Create Project", "projectpress")
								: $project_name
						);
						?>
					</li>
				</ol>
			</nav>
			<!-- Wizard Form -->
			<form
				method="post"
				action="<?php echo esc_url(admin_url("admin-post.php")); ?>"
				id="projectpress-wizard-form"
			>
				<?php
				echo FormFieldHelper::input(
					"action",
					"projectpress_project_wizard_save",
					["type" => "hidden"]
				);

				echo FormFieldHelper::input(
					"project_id",
					(string) $project_id,
					["type" => "hidden"]
				);

				echo FormFieldHelper::input(
					"wizard_stage",
					(string) $stage,
					["type" => "hidden"]
				);

				wp_nonce_field("projectpress_project_wizard_save");
				?>
				<div class="row g-3">
					<!-- Main Wizard Column -->
					<div class="col-12 col-xl-9">
						<div class="card shadow-sm">
							<!-- Wizard Navigation -->
							<div class="card-header bg-white p-3">
								<div class="row g-2">
									<?php foreach ($stages as $number => $definition): ?>
										<?php
										$is_active = $stage === $number;

										$is_completed = (
											$wizard_status === 9 ||
											$number <= $wizard_status
										);

										$is_available = (
											!$is_new &&
											(
												$wizard_status === 9 ||
												$number <= min(6, max(1, $wizard_status + 1))
											)
										);

										$step_classes = [
											"projectpress-wizard-step",
											"text-center",
											"rounded",
											"p-2",
											"h-100",
										];

										if ($is_active) {
											$step_classes[] = "bg-primary-subtle";
										}
										?>
										<div class="col-6 col-md-4 col-lg-2">
											<?php if ($is_available): ?>
												<a
													href="<?php echo esc_url(
														$wizard_url(
															$project_id,
															$number
														)
													); ?>"
													class="<?php echo esc_attr(
														implode(" ", $step_classes)
													); ?> d-block text-decoration-none"
													<?php echo $is_active
														? 'aria-current="step"'
														: ''; ?>												>
											<?php else: ?>
												<div
													class="<?php echo esc_attr(
														implode(" ", $step_classes)
													); ?>"
												>
											<?php endif; ?>
												<div
													class="rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center <?php
													echo $is_active
														? 'bg-primary text-white'
														: (
															$is_completed
																? 'bg-success text-white'
																: 'bg-secondary-subtle text-body'
														);
													?>"
													style="width:38px;height:38px;"
												>
													<?php if ($is_completed && !$is_active): ?>
														<?php echo FAHelper::icon("check"); ?>
													<?php else: ?>
														<?php echo esc_html($number); ?>
													<?php endif; ?>
												</div>
												<strong class="d-block small">
													<?php
													echo esc_html(
														$definition["title"]
													);
													?>
												</strong>
												<small class="d-block text-secondary">
													<?php
													echo esc_html(
														$definition["subtitle"]
													);
													?>
												</small>
											<?php if ($is_available): ?>
												</a>
											<?php else: ?>
												</div>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
							<!-- Wizard Stage Content -->
							<div class="card-body p-4">
								<div class="d-flex align-items-start gap-3 mb-4">
									<div class="text-primary fs-2">
										<?php echo FAHelper::icon(
											$current_stage["icon"],
											["aria-hidden" => "true"]
										); ?>
									</div>
									<div>
										<h2 class="h4 mb-1">
											<?php
											echo esc_html(
												$current_stage["heading"]
											);
											?>
										</h2>
										<p class="text-secondary mb-0">
											<?php
											echo esc_html(
												$current_stage["description"]
											);
											?>
										</p>
									</div>
								</div>
								<?php

								/*
								* =========================================
								* STAGE 1: PROJECT DETAILS
								* =========================================
								*/

								if ($stage === 1):
								?>
									<div class="row g-3">
										<!-- Project Name -->
										<div class="col-md-6">
											<?php
											echo FormFieldHelper::label(
												"projectpress-wizard-name",
												__("Project Name", "projectpress")
											);

											echo FormFieldHelper::text_input(
												"name",
												$project_name,
												[
													"id" => "projectpress-wizard-name",
													"required" => true,
													"class" => "w-100",
													"attributes" => [
														"data-projectpress-slug-source" => "true",
														"data-projectpress-key-source" => "true",
													],
												]
											);
											?>
										</div>
										<!-- Project Owner -->
										<div class="col-md-6">
											<?php
											echo FormFieldHelper::label(
												"projectpress-wizard-owner",
												__("Project Owner", "projectpress")
											);

											echo FormFieldHelper::bootstrap_select(
												"owner_id",
												[
													"id" => "projectpress-wizard-owner",
													"data" => $user_choices,
													"selected" => $project_owner_id,
													"live_search" => true,
													"class" => "w-100",
													"required" => true,
												]
											);
											?>
										</div>
										<!-- Description -->
										<div class="col-12">
											<?php
											echo FormFieldHelper::label(
												"projectpress-wizard-description",
												__("Description", "projectpress")
											);

											echo FormFieldHelper::textarea(
												"description",
												$project_description,
												[
													"id" => "projectpress-wizard-description",
													"rows" => 4,
													"class" => "w-100",
												]
											);
											?>
										</div>
										<!-- Project Type -->
										<div class="col-md-6">
											<?php
											echo FormFieldHelper::label(
												"projectpress-wizard-type",
												__("Project Type", "projectpress")
											);

											echo FormFieldHelper::bootstrap_multiselect(
												"project_types",
												[
													"id" => "projectpress-wizard-type",
													"data" => $classification_choices["project_types"],
													"selected" => $classification_selected["project_types"],
													"live_search" => true,
													"actions_box" => true,
													"class" => "w-100",
												]
											);
											?>
										</div>
										<!-- Status -->
										<div class="col-md-3">
											<?php
											echo FormFieldHelper::label(
												"projectpress-wizard-status",
												__("Status", "projectpress")
											);

											echo FormFieldHelper::bootstrap_select(
												"status",
												[
													"id" => "projectpress-wizard-status",
													"data" => $status_select_choices,
													"selected" => $project_status,
													"class" => "w-100",
												]
											);
											?>
										</div>
										<!-- Priority -->
										<div class="col-md-3">
											<?php
											echo FormFieldHelper::label(
												"projectpress-wizard-priority",
												__("Priority", "projectpress")
											);

											echo FormFieldHelper::bootstrap_select(
												"priority",
												[
													"id" => "projectpress-wizard-priority",
													"data" => $priority_select_choices,
													"selected" => $project_priority,
													"class" => "w-100",
												]
											);
											?>
										</div>
										<!-- Advanced Options -->
										<div class="col-12 mt-4">
											<div class="accordion wizard-accordion" id="wizard-advanced-accordion">
												<div class="accordion-item border rounded">
													<h3 class="accordion-header">
														<button
															class="accordion-button collapsed"
															type="button"
															data-bs-toggle="collapse"
															data-bs-target="#wizard-advanced-options"
															aria-expanded="false"
															aria-controls="wizard-advanced-options"
														>
															<?php echo FAHelper::icon("gear", ["class" => "me-2", "aria-hidden" => "true"]); ?>
															<?php
															esc_html_e(
																"Advanced Options",
																"projectpress"
															);
															?>
														</button>
													</h3>
													<div
														id="wizard-advanced-options"
														class="accordion-collapse collapse"
													>
														<div class="accordion-body p-3">
															<div class="row g-3">
																<!-- Project Key -->
																<div class="col-md-6">
																	<?php
																	echo FormFieldHelper::label(
																		"projectpress-wizard-key",
																		__("Project Key", "projectpress")
																	);

																	echo FormFieldHelper::text_input(
																		"projectpress-project-key",
																		$project_key,
																		[
																			"id" => "projectpress-wizard-key",
																			"class" => "w-100",
																			"readonly" => $is_new &&
																				"automatic" === sanitize_key(
																					(string) (
																						$defaults["project_key_generation_mode"]
																						?? "automatic_with_manual_override"
																					)
																				),
																			"attributes" => [
																				"data-projectpress-key-target" => "true",
																				"data-projectpress-key-mode" => sanitize_key(
																					(string) (
																						$defaults["project_key_generation_mode"]
																						?? "automatic_with_manual_override"
																					)
																				),
																				"data-projectpress-key-prefix" => strtoupper(
																					sanitize_key(
																						(string) (
																							$defaults["project_key_prefix"]
																							?? ""
																						)
																					)
																				),
																			],
																		]
																	);
																	?>
																</div>
																<!-- Slug -->
																<div class="col-md-6">
																	<?php
																	echo FormFieldHelper::label(
																		"projectpress-wizard-slug",
																		__("Project Slug", "projectpress")
																	);

																	echo FormFieldHelper::text_input(
																		"slug",
																		$project_slug,
																		[
																			"id" => "projectpress-wizard-slug",
																			"class" => "w-100",
																			"attributes" => [
																				"data-projectpress-slug-target" => "true",
																				"data-projectpress-slug-mode" => sanitize_key(
																					(string) (
																						$defaults["project_slug_generation"]
																						?? "from_name_with_manual_override"
																					)
																				),
																			],
																		]
																	);
																	?>
																</div>
																<!-- Visibility -->
																<div class="col-md-6">
																	<?php
																	echo FormFieldHelper::label(
																		"projectpress-wizard-visibility",
																		__("Visibility", "projectpress")
																	);

																	echo FormFieldHelper::bootstrap_select(
																		"visibility",
																		[
																			"id" => "projectpress-wizard-visibility",
																			"data" => $visibility_choices,
																			"selected" => $project_visibility,
																			"class" => "w-100",
																		]
																	);
																	?>
																</div>
																<!-- Categories -->
																<div class="col-md-6">
																	<?php
																	echo FormFieldHelper::label(
																		"projectpress-wizard-categories",
																		__("Categories", "projectpress")
																	);

																	echo FormFieldHelper::bootstrap_multiselect(
																		"project_categories",
																		[
																			"id" => "projectpress-wizard-categories",
																			"data" => $classification_choices["project_categories"],
																			"selected" => $classification_selected["project_categories"],
																			"live_search" => true,
																			"open_options" => true,
																			"open_options_text" => __("Add category", "projectpress"),
																			"actions_box" => true,
																		]
																	);
																	?>
																</div>
																<!-- Tags -->
																<div class="col-md-6">
																	<?php
																	echo FormFieldHelper::label(
																		"projectpress-wizard-tags",
																		__("Tags", "projectpress")
																	);

																	echo FormFieldHelper::bootstrap_multiselect(
																		"project_tags",
																		[
																			"id" => "projectpress-wizard-tags",
																			"data" => $classification_choices["project_tags"],
																			"selected" => $classification_selected["project_tags"],
																			"live_search" => true,
																			"open_options" => true,
																			"open_options_text" => __("Add tag", "projectpress"),
																			"actions_box" => true,
																		]
																	);
																	?>
																</div>
																<!-- Labels -->
																<div class="col-md-6">
																	<?php
																	echo FormFieldHelper::label(
																		"projectpress-wizard-labels",
																		__("Labels", "projectpress")
																	);

																	echo FormFieldHelper::bootstrap_multiselect(
																		"project_labels",
																		[
																			"id" => "projectpress-wizard-labels",
																			"data" => $classification_choices["project_labels"],
																			"selected" => $classification_selected["project_labels"],
																			"live_search" => true,
																			"open_options" => true,
																			"open_options_text" => __("Add label", "projectpress"),
																			"actions_box" => true,
																		]
																	);
																	?>
																</div>
																<!-- Custom Fields -->
																<div class="col-12">
																	<hr>
																	<h4 class="h6 mb-3">
																		<?php
																		esc_html_e(
																			"Custom Fields",
																			"projectpress"
																		);
																		?>
																	</h4>
																	<?php
																	$field_values = $project
																		? $this->fields->values($project_id)
																		: [];

																	$global_fields = $this->fields->all(true);
																	?>
																	<?php if ($global_fields): ?>
																		<div class="row g-3">
																			<?php foreach ($global_fields as $field): ?>
																				<?php
																				$field_id = (int) $field["id"];
																				$field_html_id = "project-field-" . $field_id;
																				?>
																				<div class="col-md-6">
																					<?php
																					echo FormFieldHelper::label(
																						$field_html_id,
																						(string) $field["field_name"]
																					);

																					$this->render_global_field(
																						$field,
																						$field_values[$field_id] ?? null
																					);
																					?>
																				</div>
																			<?php endforeach; ?>
																		</div>
																	<?php else: ?>
																		<p class="text-secondary small mb-0">
																			<?php
																			esc_html_e(
																				"No custom fields are configured.",
																				"projectpress"
																			);
																			?>
																		</p>
																	<?php endif; ?>
																</div>
															</div>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								<?php

								/*
								* =========================================
								* STAGE 2: TEAM & ACCESS
								* =========================================
								*/

								elseif ($stage === 2):
								?>
								<div class="row g-4">
										<!-- Project Team -->
										<div class="col-12">
											<h3 class="h5">
												<?php
													esc_html_e(
														"Project Team",
														"projectpress"
													);
												?>
											</h3>
											<p class="text-secondary">
												<?php
													esc_html_e(
														"Select the team responsible for this project.",
														"projectpress"
													);
												?>
											</p>
											<?php
												echo FormFieldHelper::bootstrap_select(
													"project_team_id",
													[
														"id" => "projectpress-wizard-team",
														"data" => $team_choices,
														"selected" => $selected_team_id,
														"live_search" => true,
														"class" => "w-100",
													]
												);
											?>
										</div>
										<!-- Project Members -->
										<div class="col-12">
											<hr>
											<h3 class="h5">
												<?php
													esc_html_e(
														"Project Members",
														"projectpress"
													);
												?>
											</h3>
											<p class="text-secondary">
												<?php
													esc_html_e(
														"Choose additional users who will participate in the project.",
														"projectpress"
													);
												?>
											</p>
											<div class="row g-2">
												<?php
												foreach (
													get_users([
														"fields" => [
															"ID",
															"display_name",
														],
														"orderby" => "display_name",
														"order" => "ASC",
													]) as $user
												):
												?>
													<div class="col-md-6">
														<div class="border rounded p-3">
															<?php
																echo FormFieldHelper::checkbox(
																	"project_member_ids[]",
																	(string) $user->ID,
																	$user->display_name,
																	[
																		"id" => "wizard-member-" . $user->ID,
																	]
																);
															?>
														</div>
													</div>
												<?php endforeach; ?>
											</div>
										</div>
										<!-- Access -->
										<div class="col-12">
											<hr>
											<h3 class="h5">
												<?php
												esc_html_e(
													"Project Visibility",
													"projectpress"
												);
												?>
											</h3>
											<?php
												echo FormFieldHelper::bootstrap_select(
													"visibility",
													[
														"id" => "projectpress-wizard-access",
														"data" => $visibility_choices,
														"selected" => $project_visibility,
														"class" => "w-100",
													]
												);
											?>
										</div>
									</div>
								<?php

								/*
								* =========================================
								* STAGE 3: MILESTONES
								* =========================================
								*/

								elseif ($stage === 3):
								?>
									<div class="row g-4">
										<div class="col-12">
											<div class="alert alert-info">
												<?php echo FAHelper::icon("circle-info", ["class" => "me-2", "aria-hidden" => "true"]); ?>
												<?php
												esc_html_e(
													"Milestones represent important project goals. You can add them now or later.",
													"projectpress"
												);
												?>
											</div>
										</div>
										<!-- Existing Milestones -->
										<?php if (!empty($milestones)): ?>
											<div class="col-12">
												<h3 class="h5 mb-3">
													<?php
														esc_html_e(
															"Existing Milestones",
															"projectpress"
														);
													?>
												</h3>
												<div class="accordion wizard-accordion" id="wizard-existing-milestones">
													<?php foreach ($milestones as $index => $milestone): ?>
														<?php
															$collapse_id = "wizard-existing-milestone-" . absint($milestone->get_id());
															$target_date = $milestone->get_target_date();
															$target_date = $target_date ? substr($target_date, 0, 10) : "";
														?>
														<div class="accordion-item border rounded">
															<h2 class="accordion-header">
																<button
																	class="accordion-button <?php echo $index > 0 ? "collapsed" : ""; ?>"
																	type="button"
																	data-bs-toggle="collapse"
																	data-bs-target="#<?php echo esc_attr($collapse_id); ?>"
																	aria-expanded="<?php echo $index === 0 ? "true" : "false"; ?>"
																>
																	<?php echo esc_html($milestone->get_title()); ?>
																</button>
															</h2>
															<div
																id="<?php echo esc_attr($collapse_id); ?>"
																class="accordion-collapse collapse <?php echo $index === 0 ? "show" : ""; ?>"
																data-bs-parent="#wizard-existing-milestones"
															>
																<div class="accordion-body">
																	<div class="row g-3">
																		<div class="col-md-8">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-title",
																				__("Milestone Title", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::text_input(
																				"wizard_existing_milestones[" . absint($milestone->get_id()) . "][title]",
																				$milestone->get_title(),
																				[
																					"id" => $collapse_id . "-title",
																					"class" => "w-100",
																					"data-projectpress-milestone-title" => "true"

																				]
																			); ?>
																		</div>
																		<div class="col-md-4">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-date",
																				__("Target Date", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::input(
																				"wizard_existing_milestones[" . absint($milestone->get_id()) . "][target_date]",
																				$target_date,
																				[
																					"id" => $collapse_id . "-date",
																					"type" => "date",
																					"class" => "w-100"
																				]
																			); ?>
																		</div>
																		<div class="col-12">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-description",
																				__("Description", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::textarea(
																				"wizard_existing_milestones[" . absint($milestone->get_id()) . "][description]",
																				(string) $milestone->get("description", ""),
																				[
																					"id" => $collapse_id . "-description",
																					"rows" => 3,
																					"class" => "w-100"
																				]
																			); ?>
																		</div>
																	</div>
																</div>
															</div>
														</div>
													<?php endforeach; ?>
												</div>
											</div>
										<?php endif; ?>
										<!-- New Milestone -->
										<div class="col-12">
											<h3 class="h5 mb-3">
												<?php
													esc_html_e(
														"Add Milestone",
														"projectpress"
													);
												?>
											</h3>
											<div class="d-flex justify-content-end mt-3">
												<?php echo FormFieldHelper::button(
													FAHelper::icon("plus") . " " . __("Add Another Milestone", "projectpress"),
													[
														"type" => "button",
														"class" => "btn btn-outline-primary",
														"data-projectpress-milestone-add" => "true",
														"raw" => true,
													]
												); ?>
											</div>
											<div
												class="accordion wizard-accordion"
												id="wizard-milestone-repeater"
												data-projectpress-milestone-repeater
											>
												<div
													class="accordion-item border rounded"
													data-projectpress-milestone-item
												>
													<h2 class="accordion-header">
														<button
															class="accordion-button"
															type="button"
															data-bs-toggle="collapse"
															data-bs-target="#wizard-milestone-1"
															aria-expanded="true"
															aria-controls="wizard-milestone-1"
														>
															<?php esc_html_e("Milestone", "projectpress"); ?>
														</button>
													</h2>
													<div
														id="wizard-milestone-1"
														class="accordion-collapse collapse show"
														data-bs-parent="#wizard-milestone-repeater"
													>
														<div class="accordion-body">
															<div class="row g-3">
																<div class="col-md-8">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-milestone-title-1",
																			__("Milestone Title", "projectpress")
																		);
																		echo FormFieldHelper::text_input(
																			"wizard_milestones[0][title]",
																			"",
																			[
																				"id" => "wizard-milestone-title-1",
																				"class" => "w-100",
																				"data-projectpress-milestone-title" => "true",
																				"data-projectpress-field-key" => "title",
																			]
																		);
																	?>
																</div>
																<div class="col-md-4">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-milestone-date-1",
																			__("Target Date", "projectpress")
																		);
																		echo FormFieldHelper::input(
																			"wizard_milestones[0][target_date]",
																			"",
																			[
																				"id" => "wizard-milestone-date-1",
																				"type" => "date",
																				"class" => "w-100",
																				"data-projectpress-field-key" => "target_date",
																			]
																		);
																	?>
																</div>
																<div class="col-12">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-milestone-description-1",
																			__("Description", "projectpress")
																		);
																		echo FormFieldHelper::textarea(
																			"wizard_milestones[0][description]",
																			"",
																			[
																				"id" => "wizard-milestone-description-1",
																				"rows" => 3,
																				"class" => "w-100",
																				"data-projectpress-field-key" => "description",
																			]
																		);
																	?>
																</div>
																<div class="col-12 d-flex justify-content-end">
																	<?php echo FormFieldHelper::button(
																		FAHelper::icon("trash") . " " . __("Remove", "projectpress"),
																		[
																			"type" => "button",
																			"class" => "btn btn-outline-danger btn-sm",
																			"data-projectpress-milestone-remove" => "true",
																			"raw" => true,
																		]
																	); ?>
																</div>
															</div>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								<?php

								/*
								* =========================================
								* STAGE 4: TASKS
								* =========================================
								*/

								elseif ($stage === 4):
								?>
									<div class="row g-4">
										<div class="col-12">
											<div class="alert alert-info">
												<?php echo FAHelper::icon(
													"circle-info",
													[
														"class" => "me-2",
														"aria-hidden" => "true"
													]
												); ?>
												<?php
													esc_html_e(
														"Create the initial tasks needed to complete your project. Additional tasks can be added later.",
														"projectpress"
													);
												?>
											</div>
										</div>
										<!-- Existing Tasks -->
										<?php if (!empty($tasks)): ?>
											<div class="col-12">
												<h3 class="h5 mb-3">
													<?php
														esc_html_e(
															"Existing Tasks",
															"projectpress"
														);
														?>
												</h3>
												<div class="accordion wizard-accordion" id="wizard-existing-tasks">
													<?php foreach ($tasks as $index => $task): ?>
														<?php
															$collapse_id = "wizard-existing-task-" . absint($task->get_id());
															$task_parent_choices = ["" => __("No parent task", "projectpress")];
															foreach ($tasks as $saved_task) {
																if ($saved_task->get_id() !== $task->get_id()) {
																	$task_parent_choices[(string) $saved_task->get_id()] = $saved_task->get_title();
																}
															}
															$milestone_choices = ["" => __("No parent milestone", "projectpress")];
															foreach ($milestones as $milestone) {
																$milestone_choices[(string) $milestone->get_id()] = $milestone->get_title();
															}
														?>
														<div class="accordion-item border rounded">
															<h2 class="accordion-header">
																<button
																	class="accordion-button <?php echo $index > 0 ? "collapsed" : ""; ?>"
																	type="button"
																	data-bs-toggle="collapse"
																	data-bs-target="#<?php echo esc_attr($collapse_id); ?>"
																	aria-expanded="<?php echo $index === 0 ? "true" : "false"; ?>"
																>
																	<?php echo esc_html($task->get_title()); ?>
																</button>
															</h2>
															<div
																id="<?php echo esc_attr($collapse_id); ?>"
																class="accordion-collapse collapse <?php echo $index === 0 ? "show" : ""; ?>"
																data-bs-parent="#wizard-existing-tasks"
															>
																<div class="accordion-body">
																	<div class="row g-3">
																		<div class="col-12">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-title",
																				__("Task Title", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::text_input(
																				"wizard_existing_tasks[" . absint($task->get_id()) . "][title]",
																				$task->get_title(),
																				[
																					"id" => $collapse_id . "-title",
																					"class" => "w-100",
																					"data-projectpress-task-title" => "true"
																				]
																			); ?>
																		</div>
																		<div class="col-12">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-description",
																				__("Description", "projectpress")
																			);?>
																			<?php echo FormFieldHelper::textarea(
																				"wizard_existing_tasks[" . absint($task->get_id()) . "][description]",
																				$task->get_description(),
																				[
																					"id" => $collapse_id . "-description",
																					"rows" => 3,
																					"class" => "w-100"
																				]
																			); ?>
																		</div>
																		<div class="col-md-6">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-assignee",
																				__("Assignee", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::bootstrap_select(
																				"wizard_existing_tasks[" . absint($task->get_id()) . "][assignee_id]",
																				[
																					"id" => $collapse_id . "-assignee",
																					"data" => $user_choices,
																					"selected" => (string) ($task->get_assignee_id() ?? ""),
																					"live_search" => true,
																					"class" => "w-100",
																					"container" => "body"
																				]
																			); ?>
																		</div>
																		<div class="col-md-6">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-due",
																				__("Due Date", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::input(
																				"wizard_existing_tasks[" . absint($task->get_id()) . "][due_date]",
																				$task->get_due_date() ? substr($task->get_due_date(), 0, 10) : "",
																				[
																					"id" => $collapse_id . "-due",
																					"type" => "date",
																					"class" => "w-100"
																				]
																			); ?>
																		</div>
																		<div class="col-md-6">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-milestone",
																				__("Parent Milestone", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::bootstrap_select(
																				"wizard_existing_tasks[" . absint($task->get_id()) . "][milestone_id]",
																				[
																					"id" => $collapse_id . "-milestone",
																					"data" => $milestone_choices,
																					"selected" => (string) ($task->get_milestone_id() ?? ""),
																					"live_search" => true,
																					"class" => "w-100",
																					"container" => "body"
																				]
																			); ?>
																		</div>
																		<div class="col-md-6">
																			<?php echo FormFieldHelper::label(
																				$collapse_id . "-parent",
																				__("Parent Task", "projectpress")
																			); ?>
																			<?php echo FormFieldHelper::bootstrap_select(
																				"wizard_existing_tasks[" . absint($task->get_id()) . "][parent_task_id]",
																				[
																					"id" => $collapse_id . "-parent",
																					"data" => $task_parent_choices,
																					"selected" => (string) ($task->get_parent_task_id() ?? ""),
																					"live_search" => true,
																					"class" => "w-100",
																					"container" => "body"
																				]
																			); ?>
																		</div>
																	</div>
																</div>
															</div>
														</div>
													<?php endforeach; ?>
												</div>
											</div>
										<?php endif; ?>
										<!-- New Task -->
										<div class="col-12">
											<h3 class="h5 mb-3">
												<?php
													esc_html_e(
														"Create Task",
														"projectpress"
													);
												?>
											</h3>
											<div class="d-flex justify-content-end mt-3">
												<?php echo FormFieldHelper::button(
													FAHelper::icon("plus") . " " . __("Add Another Task", "projectpress"),
													[
														"type" => "button",
														"class" => "btn btn-outline-primary",
														"data-projectpress-task-add" => "true",
														"raw" => true,
													]
												); ?>
											</div>
											<div
												class="accordion wizard-accordion"
												id="wizard-task-repeater"
												data-projectpress-task-repeater
											>
												<div class="accordion-item border rounded" data-projectpress-task-item>
													<h2 class="accordion-header">
														<button
															class="accordion-button"
															type="button"
															data-bs-toggle="collapse"
															data-bs-target="#wizard-task-1"
															aria-expanded="true"
															aria-controls="wizard-task-1"
														>
															<?php esc_html_e("Task 1", "projectpress"); ?>
														</button>
													</h2>
													<div
														id="wizard-task-1"
														class="accordion-collapse collapse show"
														data-bs-parent="#wizard-task-repeater"
													>
														<div class="accordion-body">
															<div class="row g-3">
																<div class="col-12">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-task-title-1", 
																			__("Task Title", "projectpress")
																		);
																		echo FormFieldHelper::text_input(
																			"wizard_tasks[0][title]",
																			"",
																			[
																				"id" => "wizard-task-title-1",
																				"class" => "w-100",
																				"data-projectpress-task-title" => "true",
																				"data-projectpress-field-key" => "title",
																			]
																		);
																	?>
																</div>
																<div class="col-12">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-task-description-1",
																			__("Description", "projectpress")
																		);
																		echo FormFieldHelper::textarea(
																			"wizard_tasks[0][description]",
																			"",
																			[
																				"id" => "wizard-task-description-1",
																				"rows" => 3,
																				"class" => "w-100",
																				"data-projectpress-field-key" => "description",
																			]
																		);
																	?>
																</div>
																<div class="col-md-6">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-task-assignee-1",
																			__("Assignee", "projectpress")
																		);
																		echo FormFieldHelper::bootstrap_select(
																			"wizard_tasks[0][assignee_id]",
																			[
																				"id" => "wizard-task-assignee-1",
																				"data" => $user_choices,
																				"selected" => "",
																				"live_search" => true,
																				"class" => "w-100",
																				"data-projectpress-field-key" => "assignee_id",
																				"container" => "body",
																			]
																		);
																	?>
																</div>
																<div class="col-md-6">
																	<?php
																		echo FormFieldHelper::label(
																			"wizard-task-due-date-1",
																			__("Due Date", "projectpress")
																		);
																		echo FormFieldHelper::input(
																			"wizard_tasks[0][due_date]",
																			"",
																			[
																				"id" => "wizard-task-due-date-1",
																				"type" => "date",
																				"class" => "w-100",
																				"data-projectpress-field-key" => "due_date",
																			]
																		);
																	?>
																</div>
																<div class="col-md-6">
																	<?php
																		$milestone_choices = ["" => __("No parent milestone", "projectpress")];
																		foreach ($milestones as $milestone) {
																			$milestone_choices[(string) $milestone->get_id()] = $milestone->get_title();
																		}
																		echo FormFieldHelper::label(
																			"wizard-task-milestone-1",
																			__("Parent Milestone", "projectpress")
																		);
																		echo FormFieldHelper::bootstrap_select(
																			"wizard_tasks[0][milestone_id]",
																			[
																				"id" => "wizard-task-milestone-1",
																				"data" => $milestone_choices,
																				"selected" => "",
																				"live_search" => true,
																				"class" => "w-100",
																				"data-projectpress-field-key" => "milestone_id",
																				"container" => "body",
																			]
																		);
																	?>
																</div>
																<div class="col-md-6">
																	<?php
																		$task_parent_choices = ["" => __("No parent task", "projectpress")];
																		foreach ($tasks as $saved_task) {
																			$task_parent_choices[(string) $saved_task->get_id()] = $saved_task->get_title();
																		}
																		echo FormFieldHelper::label(
																			"wizard-task-parent-1",
																			__("Parent Task", "projectpress")
																		);
																		echo FormFieldHelper::bootstrap_select(
																			"wizard_tasks[0][parent_task_key]",
																			[
																				"id" => "wizard-task-parent-1",
																				"data" => $task_parent_choices,
																				"selected" => "",
																				"live_search" => true,
																				"class" => "w-100",
																				"data-projectpress-task-parent" => "true",
																				"data-projectpress-field-key" => "parent_task_key",
																				"container" => "body",
																			]
																		);
																	?>
																</div>
																<div class="col-12 d-flex justify-content-end">
																	<?php echo FormFieldHelper::button(
																		FAHelper::icon("trash") . " " . __("Remove", "projectpress"),
																		[
																			"type" => "button",
																			"class" => "btn btn-outline-danger btn-sm",
																			"data-projectpress-task-remove" => "true",
																			"raw" => true,
																		]
																	); ?>
																</div>
															</div>
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>
								<?php

								/*
								* =========================================
								* STAGE 5: SCHEDULE
								* =========================================
								*/

								elseif ($stage === 5):
								?>
									<div class="row g-4">
										<!-- Project Dates -->
										<div class="col-md-6">
											<?php
												echo FormFieldHelper::label(
													"wizard-start-date",
													__("Project Start Date", "projectpress")
												);

												echo FormFieldHelper::input(
													"start_date",
													$project_start_date,
													[
														"id" => "wizard-start-date",
														"type" => "date",
														"class" => "w-100",
													]
												);
											?>
										</div>
										<div class="col-md-6">
											<?php
												echo FormFieldHelper::label(
													"wizard-target-date",
													__("Project Target Date", "projectpress")
												);

												echo FormFieldHelper::input(
													"target_end_date",
													$project_target_date,
													[
														"id" => "wizard-target-date",
														"type" => "date",
														"class" => "w-100",
													]
												);
											?>
										</div>
										<div class="col-12">
											<hr>
											<h3 class="h5">
												<?php
													esc_html_e(
														"Project Calendar",
														"projectpress"
													);
												?>
											</h3>
										</div>
										<?php if (!$allow_calendar_overrides): ?>
											<div class="col-12">
												<div class="alert alert-info">
													<?php
														esc_html_e(
															"Project calendar overrides are disabled. Global calendar settings will be used.",
															"projectpress"
														);
													?>
												</div>
											</div>
										<?php else: ?>
											<!-- Date Format -->
											<div class="col-md-6">
												<?php
													echo FormFieldHelper::label(
														"wizard-date-format",
														__("Date Format", "projectpress")
													);

													echo FormFieldHelper::bootstrap_select(
														"project_date_format",
														[
															"id" => "wizard-date-format",
															"data" => [
																"inherit" => __("Inherit WordPress setting", "projectpress"),
																"F j, Y" => date_i18n("F j, Y"),
																"Y-m-d" => date_i18n("Y-m-d"),
																"m/d/Y" => date_i18n("m/d/Y"),
																"d/m/Y" => date_i18n("d/m/Y"),
																"d.m.Y" => date_i18n("d.m.Y"),
																"custom" => __("Custom", "projectpress"),
															],
															"selected" => $project_date_format,
															"class" => "w-100",
														]
													);
												?>
											</div>
											<!-- Time Format -->
											<div class="col-md-6">
												<?php
													echo FormFieldHelper::label(
														"wizard-time-format",
														__("Time Format", "projectpress")
													);

													echo FormFieldHelper::bootstrap_select(
														"project_time_format",
														[
															"id" => "wizard-time-format",
															"data" => [
																"inherit" => __("Inherit WordPress setting", "projectpress"),
																"g:i a" => date_i18n("g:i a"),
																"H:i" => date_i18n("H:i"),
																"custom" => __("Custom", "projectpress"),
															],
															"selected" => $project_time_format,
															"class" => "w-100",
														]
													);
												?>
											</div>
											<!-- Custom Date Format -->
											<div class="col-md-6">
												<?php
													echo FormFieldHelper::label(
														"wizard-custom-date-format",
														__("Custom Date Format", "projectpress")
													);

													echo FormFieldHelper::text_input(
														"project_date_format_custom",
														$project_date_format_custom,
														[
															"id" => "wizard-custom-date-format",
															"class" => "w-100",
														]
													);
												?>
											</div>
											<!-- Custom Time Format -->
											<div class="col-md-6">
												<?php
													echo FormFieldHelper::label(
														"wizard-custom-time-format",
														__("Custom Time Format", "projectpress")
													);

													echo FormFieldHelper::text_input(
														"project_time_format_custom",
														$project_time_format_custom,
														[
															"id" => "wizard-custom-time-format",
															"class" => "w-100",
														]
													);
												?>
											</div>
											<!-- Week Start -->
											<div class="col-md-6">
												<?php
													echo FormFieldHelper::label(
														"wizard-week-start",
														__("Week Starts On", "projectpress")
													);

													echo FormFieldHelper::bootstrap_select(
														"project_week_start",
														[
															"id" => "wizard-week-start",
															"data" => [
																"inherit" => __("Inherit WordPress setting", "projectpress"),
																"0" => __("Sunday", "projectpress"),
																"1" => __("Monday", "projectpress"),
																"2" => __("Tuesday", "projectpress"),
																"3" => __("Wednesday", "projectpress"),
																"4" => __("Thursday", "projectpress"),
																"5" => __("Friday", "projectpress"),
																"6" => __("Saturday", "projectpress"),
															],
															"selected" => $project_week_start,
															"class" => "w-100",
														]
													);
												?>
											</div>
											<!-- Working Hours -->
											<div class="col-md-6">
												<?php
												echo FormFieldHelper::label(
													"wizard-working-hours",
													__("Working Hours Per Day", "projectpress")
												);

												echo FormFieldHelper::input(
													"project_working_hours_per_day",
													(string) $project_working_hours_per_day,
													[
														"id" => "wizard-working-hours",
														"type" => "number",
														"min" => 1,
														"max" => 24,
														"step" => 1,
														"class" => "w-100",
													]
												);
												?>
											</div>
											<!-- Working Days -->
											<div class="col-12">
												<?php
												echo FormFieldHelper::label(
													"wizard-working-days",
													__("Working Days", "projectpress")
												);

												echo FormFieldHelper::bootstrap_multiselect(
													"project_working_days[]",
													[
														"id" => "wizard-working-days",
														"data" => [
															["value" => "0", "label" => __("Sunday", "projectpress")],
															["value" => "1", "label" => __("Monday", "projectpress")],
															["value" => "2", "label" => __("Tuesday", "projectpress")],
															["value" => "3", "label" => __("Wednesday", "projectpress")],
															["value" => "4", "label" => __("Thursday", "projectpress")],
															["value" => "5", "label" => __("Friday", "projectpress")],
															["value" => "6", "label" => __("Saturday", "projectpress")],
														],
														"selected" => array_map(
															"strval",
															$project_working_days
														),
														"actions_box" => true,
														"class" => "w-100",
													]
												);
												?>
											</div>
										<?php endif; ?>
									</div>
								<?php

								/*
								* =========================================
								* STAGE 6: REVIEW
								* =========================================
								*/

								elseif ($stage === 6):
								?>
									<div class="row g-4">
										<!-- Project Information -->
										<div class="col-12">
											<h3 class="h5">
												<?php
												esc_html_e(
													"Project Information",
													"projectpress"
												);
												?>
											</h3>
											<div class="table-responsive">
												<table class="table table-bordered align-middle">
													<tbody>
														<tr>
															<th scope="row" style="width:35%;">
																<?php esc_html_e("Project Name", "projectpress"); ?>
															</th>
															<td>
																<?php echo esc_html($project_name); ?>
															</td>
														</tr>
														<tr>
															<th scope="row">
																<?php esc_html_e("Project Key", "projectpress"); ?>
															</th>
															<td>
																<?php echo esc_html($project_key); ?>
															</td>
														</tr>
														<tr>
															<th scope="row">
																<?php esc_html_e("Description", "projectpress"); ?>
															</th>
															<td>
																<?php echo esc_html($project_description); ?>
															</td>
														</tr>
														<tr>
															<th scope="row">
																<?php esc_html_e("Status", "projectpress"); ?>
															</th>
															<td>
																<?php
																echo esc_html(
																	$status_choices[$project_status]
																	?? $project_status
																);
																?>
															</td>
														</tr>
														<tr>
															<th scope="row">
																<?php esc_html_e("Priority", "projectpress"); ?>
															</th>
															<td>
																<?php
																echo esc_html(
																	$priority_choices[$project_priority]
																	?? $project_priority
																);
																?>
															</td>
														</tr>
														<tr>
															<th scope="row">
																<?php esc_html_e("Start Date", "projectpress"); ?>
															</th>
															<td>
																<?php echo esc_html($project_start_date ?: "—"); ?>
															</td>
														</tr>
														<tr>
															<th scope="row">
																<?php esc_html_e("Target Date", "projectpress"); ?>
															</th>
															<td>
																<?php echo esc_html($project_target_date ?: "—"); ?>
															</td>
														</tr>
													</tbody>
												</table>
											</div>
										</div>
										<!-- Summary -->
										<div class="col-md-6">
											<div class="card bg-light h-100">
												<div class="card-body text-center">
													<?php echo FAHelper::icon("flag", ["size" => "2x", "class" => "text-primary mb-3", "aria-hidden" => "true"]); ?>
													<h4 class="h6">
														<?php
														esc_html_e(
															"Milestones",
															"projectpress"
														);
														?>
													</h4>
													<div class="display-6">
														<?php echo esc_html(count($milestones)); ?>
													</div>
												</div>
											</div>
										</div>
										<div class="col-md-6">
											<div class="card bg-light h-100">
												<div class="card-body text-center">
													<?php echo FAHelper::icon("list-check", ["size" => "2x", "class" => "text-primary mb-3", "aria-hidden" => "true"]); ?>
													<h4 class="h6">
														<?php
														esc_html_e(
															"Tasks",
															"projectpress"
														);
														?>
													</h4>
													<div class="display-6">
														<?php echo esc_html(count($tasks)); ?>
													</div>
												</div>
											</div>
										</div>
										<!-- Confirmation -->
										<div class="col-12">
											<div class="alert alert-success">
												<?php echo FAHelper::icon("circle-check", ["class" => "me-2", "aria-hidden" => "true"]); ?>
												<?php
												esc_html_e(
													"Your project is ready to be created or finalised. You can continue managing its details after completing the wizard.",
													"projectpress"
												);
												?>
											</div>
										</div>
									</div>
								<?php endif; ?>
							</div>
						</div>
					</div>
					<!-- Wizard Sidebar -->
					<div class="col-12 col-xl-3">
						<!-- Progress -->
						<div class="card shadow-sm mb-3">
							<div class="card-body">
								<h3 class="h5 mb-3">
									<?php
									esc_html_e(
										"Setup Progress",
										"projectpress"
									);
									?>
								</h3>
								<p class="mb-2">
									<?php
									if ($wizard_status === 9) {
										esc_html_e(
											"Completed",
											"projectpress"
										);
									} else {
										echo esc_html__("Step", "projectpress");
										echo " ";
										echo absint($progress_stage);
										echo " ";
										echo esc_html__("of", "projectpress");
										echo " 6";
									}
									?>
								</p>
								<div class="d-flex align-items-center gap-3">
									<div
										class="progress flex-grow-1"
										role="progressbar"
										aria-label="<?php esc_attr_e(
											"Wizard progress",
											"projectpress"
										); ?>"
										aria-valuenow="<?php echo esc_attr($progress); ?>"
										aria-valuemin="0"
										aria-valuemax="100"
									>
										<div
											class="progress-bar"
											style="width:<?php echo esc_attr($progress); ?>%;"
										></div>
									</div>
									<span>
										<?php echo esc_html($progress); ?>%
									</span>
								</div>
							</div>
						</div>
						<!-- Checklist -->
						<div class="card shadow-sm mb-3">
							<div class="card-body">
								<h3 class="h5 mb-3">
									<?php echo FAHelper::icon("rocket", ["class" => "text-primary me-2", "aria-hidden" => "true"]); ?>
									<?php
									esc_html_e(
										"Getting Started",
										"projectpress"
									);
									?>
								</h3>
								<div class="d-flex flex-column gap-3">
									<?php foreach ($stages as $number => $definition): ?>
										<?php
										$completed = (
											$wizard_status === 9 ||
											$number <= $wizard_status
										);
										?>
										<div class="d-flex align-items-center gap-2">
											<?php if ($completed): ?>
												<?php echo FAHelper::icon("circle-check", ["class" => "text-success", "aria-hidden" => "true"]); ?>
											<?php else: ?>
												<?php echo FAHelper::icon("circle", ["style" => "regular", "class" => "text-secondary", "aria-hidden" => "true"]); ?>
											<?php endif; ?>
											<span>
												<?php
												echo esc_html(
													$definition["heading"]
												);
												?>
											</span>
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
						<!-- Help -->
						<div class="card shadow-sm">
							<div class="card-body">
								<h3 class="h5">
									<?php echo FAHelper::icon("lightbulb", ["style" => "regular", "class" => "text-primary me-2", "aria-hidden" => "true"]); ?>
									<?php
									esc_html_e(
										"Tip",
										"projectpress"
									);
									?>
								</h3>
								<p class="text-secondary mb-0">
									<?php
									esc_html_e(
										"You can save your progress and return to the wizard later. Optional stages can be completed after the project has been created.",
										"projectpress"
									);
									?>
								</p>
							</div>
						</div>
					</div>
				</div>
				<!-- Wizard Footer -->
				<div class="d-flex flex-wrap justify-content-end align-items-center gap-3 mt-4">
					<?php if ( $is_new ): ?>
						<?php echo FormFieldHelper::button(
							__("Cancel", "projectpress"),
							[
								"href" => $projects_url,
								"class" => "btn-outline-secondary",
							]
						); ?>
					<?php elseif (!$is_new ): ?>
						<?php echo FormFieldHelper::button(
							__("Cancel", "projectpress"),
							[
								"href" => $project_overview_url,
								"class" => "btn-outline-secondary",
							]
						); ?>
					<?php endif; ?>
					<?php if (!$is_new && $stage > 1): ?>
						<?php echo FormFieldHelper::button(
							FAHelper::icon("arrow-left", ["class" => "me-2", "aria-hidden" => "true"]) .
								__("Previous", "projectpress"),
							[
								"href" => $wizard_url(
									$project_id,
									$stage - 1
								),
								"class" => "btn-outline-secondary",
							]
						);?>
					<?php endif; ?>
					<?php
						echo FormFieldHelper::button(
							__("Save & Exit", "projectpress"),
							[
								"type" => "submit",
								"class" => "btn-outline-primary",
								"name" => "wizard_action",
								"value" => "save_exit",
							]
						);
					?>
					<?php if ($stage < 6): ?>
						<?php
							echo FormFieldHelper::button(
								sprintf(
									__("Next: %s", "projectpress"),
									$stages[$stage + 1]["heading"]
								) . ' ' . FAHelper::icon("arrow-right", ["class" => "ms-2", "aria-hidden" => "true"]),
								[
									"type" => "submit",
									"class" => "btn-primary",
									"name" => "wizard_action",
									"value" => "next",
									"raw" => true,
								]
							);
						?>
					<?php else: ?>
						<?php
							echo FormFieldHelper::button(
								__("Complete Project Wizard", "projectpress"),
								[
									"type" => "submit",
									"class" => "btn-success",
									"name" => "wizard_action",
									"value" => "complete",
								]
							);
						?>
					<?php endif; ?>
				</div>
			</form>
		</div>
		<?php
	}
	/**
	 * Render the project overview section.
	 *
	 * @param int $project_id The ID of the project to render the overview for.
	 * @return void
	 * @since 1.0.0
	 */
	public function render_project_overview(int $project_id): void {
		$project = $this->projects->find($project_id);
		if (!$project) {
			echo '<div class="notice notice-error"><p>' .
				esc_html__("Project not found.", "projectpress") .
				"</p></div>";
			return;
		}?>
		<?php
		$workspace_url = static function (int $project_id, string $section = "overview", string $value = "all"): string {
			$parameter = "overview";
			$sections = [
				"tasks" => "task",
				"milestones" => "milestones",
				"planning" => "timeline",
				"discussions" => "discussion",
				"notes" => "notes",
				"documents" => "files",
				"files" => "files",
				"members" => "team",
				"activity" => "activity",
				"governance" => "issues",
				"settings" => "settings",
				"people-communication" => "settings",
				"overview" => "overview",
			];
			$parameter = $sections[$section] ?? "overview";
			$query = array_merge(
				[
					"page" => "projectpress",
					"group" => "project-manager",
					"tab" => "overview",
					"project_id" => $project_id,
				],
				"overview" === $parameter ? [] : [$parameter => $value],
			);
			return add_query_arg($query, admin_url("admin.php"));
		};
		?>
		<div class="project-overview">
			<nav class="navbar navbar-expand-lg project-overview-navbar" aria-label="<?php esc_attr_e("Project navigation", "projectpress"); ?>">
				<div class="container-fluid">
					<a class="navbar-brand" href="<?php echo esc_url($workspace_url($project_id, "overview")); ?>">
						<?php echo esc_html($project->get_name()); ?>
					</a>
					<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#projectNavbarContent" aria-controls="projectNavbarContent" aria-expanded="false" aria-label="Toggle navigation">
						<span class="navbar-toggler-icon"></span>
					</button>
					<div class="collapse navbar-collapse" id="projectNavbarContent">
						<ul class="nav nav-tabs" id="projectNav" role="tablist">
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Overview", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "overview")); ?>">
											<?php echo esc_html__("Overview", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "planning", "all")); ?>">
											<?php echo esc_html__("Timeline", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "activity", "all")); ?>">
											<?php echo esc_html__("Activity", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Tasks", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "tasks", "all")); ?>">
											<?php echo esc_html__("All Tasks", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "tasks", "myTasks")); ?>">
											<?php echo esc_html__("My Tasks", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "tasks", "assigned")); ?>">
											<?php echo esc_html__("Assigned Tasks", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "tasks", "unassigned")); ?>">
											<?php echo esc_html__("Unassigned Tasks", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "tasks", "completed")); ?>">
											<?php echo esc_html__("Completed Tasks", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="<?php echo esc_url($workspace_url($project_id, "milestones")); ?>">
									<?php echo esc_html__("Milestones", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "milestones", "all")); ?>">
											<?php echo esc_html__("All Milestones", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "milestones", "upcoming")); ?>">
											<?php echo esc_html__("Upcoming Milestones", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "milestones", "completed")); ?>">
											<?php echo esc_html__("Completed Milestones", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
									<?php echo esc_html__("Discussion", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "discussions", "all")); ?>">
											<?php echo esc_html__("All Discussions", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "discussions", "announcements")); ?>">
											<?php echo esc_html__("Announcements", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "discussions", "questions")); ?>">
											<?php echo esc_html__("Questions", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "discussions", "decisions")); ?>">
											<?php echo esc_html__("Decisions", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" id="projectDiscussionsTab" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Notes", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "notes", "all")); ?>">
											<?php echo esc_html__("All Notes", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "notes", "mynotes")); ?>">
											<?php echo esc_html__("My Notes", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "notes", "shared")); ?>">
											<?php echo esc_html__("Shared Notes", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" id="projectDiscussionsTab" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Files", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "files", "all")); ?>">
											<?php echo esc_html__("All Files", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "documents", "documents")); ?>">
											<?php echo esc_html__("Documents", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "files", "images")); ?>">
											<?php echo esc_html__("Images", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "files", "attachments")); ?>">
											<?php echo esc_html__("Attachments", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "files", "links")); ?>">
											<?php echo esc_html__("Links", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" id="projectDiscussionsTab" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Team", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "members", "members")); ?>">
											<?php echo esc_html__("Team Members", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "members", "teams")); ?>">
											<?php echo esc_html__("Teams", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "members", "roles")); ?>">
											<?php echo esc_html__("Roles & Permissions", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "members", "invitations")); ?>">
											<?php echo esc_html__("Invitations", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" id="projectDiscussionsTab" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Issues & Risks", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "governance", "all")); ?>">
											<?php echo esc_html__("Issues", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "governance", "risks")); ?>">
											<?php echo esc_html__("Risks", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
							<li class="nav-item" role="presentation">
								<a class="nav-link dropdown-toggle" href="#" id="projectDiscussionsTab" role="button" data-bs-toggle="dropdown" aria-expanded="false">
									<?php echo esc_html__("Settings", "projectpress"); ?>
								</a>
								<ul class="dropdown-menu">
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "general")); ?>">
											<?php echo esc_html__("General", "projectpress"); ?></a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "details")); ?>">
											<?php echo esc_html__("Details", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "features")); ?>">
											<?php echo esc_html__("Features", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "access")); ?>">
											<?php echo esc_html__("Access", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "notifications")); ?>">
											<?php echo esc_html__("Notifications", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "integrations")); ?>">
											<?php echo esc_html__("Integrations", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "overview", "subprojects")); ?>">
											<?php echo esc_html__("Subprojects", "projectpress"); ?>
										</a>
									</li>
									<li>
										<a class="dropdown-item" href="<?php echo esc_url($workspace_url($project_id, "settings", "advanced")); ?>">
											<?php echo esc_html__("Advanced", "projectpress"); ?>
										</a>
									</li>
								</ul>
							</li>
						</ul>
					</div>
				</div>
			</nav>
			<div class=" shadow-sm border-0 mb-4">
				<div class="card shadow-sm border-0 mt-4">
					<div class="tab-content" id="projectNavContent">
						<div class="tab-pane fade show active" role="tabpanel">
							<div class="card-body">
								<?php
								$task = RequestHelper::get_text("task", "");
								$milestones = RequestHelper::get_text("milestones", "");
								$timeline = RequestHelper::get_text("timeline", "");
								$discussion = RequestHelper::get_text("discussion", "");
								$notes = RequestHelper::get_text("notes", "");
								$files = RequestHelper::get_text("files", "");
								$team = RequestHelper::get_text("team", "");
								$activity = RequestHelper::get_text("activity", "");
								$issues = RequestHelper::get_text("issues", "");
								$settings = RequestHelper::get_text("settings", "");

								if ("" !== $task) {
									(new Tasks($this->projects, $this->permissions))->render($project);
								} elseif ("" !== $milestones) {
									(new Milestones($this->projects, $this->permissions))->render($project);
								} elseif ("" !== $timeline) {
									(new Planning($this->projects))->render($project);
								} elseif ("" !== $discussion) {
									(new WorkspaceContent($this->projects, $this->permissions))->render($project, "discussions");
								} elseif ("" !== $notes) {
									(new WorkspaceContent($this->projects, $this->permissions))->render($project, "notes");
								} elseif ("documents" === $files) {
									(new Collaboration($this->projects, $this->permissions))->render_documents($project);
								} elseif ("" !== $files) {
									(new Collaboration($this->projects, $this->permissions))->render_files($project);
								} elseif ("" !== $team) {
									(new Teams($this->projects, $this->permissions))->render($project);
								} elseif ("" !== $activity) {
									(new WorkspaceContent($this->projects, $this->permissions))->render($project, "activity");
								} elseif ("" !== $issues) {
									(new Governance($this->projects, $this->permissions))->render($project);
								} elseif ("" !== $settings) {
									(new WorkspaceContent($this->projects, $this->permissions))->render($project, "settings");
								} else {
									?>
									<h2 class="h4"><?php echo esc_html($project->get_name()); ?></h2>
									<p class="text-secondary mb-0">
										<?php echo esc_html($project->get_description()); ?>
									</p>
									<?php
								}
								?>
							</div>
						</div>
					</div>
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
    }
    /**
     * Handles saving a project.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_global_save(): void {
        $this->process_project_save(false);
    }

    /**
     * Handles wizard save and stage navigation for a project.
     *
     * @return void
     * @since 1.0.0
     */
    public function handle_wizard_save(): void {
        $this->process_project_save(true);
    }

    /**
     * Process project modal or wizard save data.
     *
     * @param bool $is_wizard_save Whether the wizard save handler is active.
     * @return void
     * @since 1.0.0
     */
    private function process_project_save(bool $is_wizard_save): void {
        check_admin_referer(
            $is_wizard_save
                ? "projectpress_project_wizard_save"
                : "projectpress_project_save",
        );

        $id = RequestHelper::integer($_POST, "project_id", 0);
        $project_name = RequestHelper::text($_POST, "name", "");
        $project_slug_mode = sanitize_key(
            (string) (Settings::get_group("projects", [])["project_slug_generation"] ?? "from_name_with_manual_override"),
        );
        $input = [];
        if (array_key_exists("name", $_POST)) {
            $input["name"] = $project_name;
        }
        if (array_key_exists("description", $_POST)) {
            $input["description"] = RequestHelper::text($_POST, "description", "");
        }
        if (!$is_wizard_save && !array_key_exists("name", $input)) {
            $input["name"] = $project_name;
        }
        if (!$is_wizard_save && !array_key_exists("description", $input)) {
            $input["description"] = RequestHelper::text($_POST, "description", "");
        }
        if (array_key_exists("slug", $_POST)) {
            $slug = RequestHelper::slug($_POST, "slug", "");
            $generated_slug = sanitize_title($project_name);
            if ("from_name" === $project_slug_mode || "" === $slug) {
                $slug = "" !== $generated_slug ? $generated_slug : $slug;
            }
            if ("" !== $slug) {
                $input["slug"] = $slug;
            }
        }
        if (array_key_exists("projectpress-project-key", $_POST) || array_key_exists("key", $_POST)) {
            $key = array_key_exists("projectpress-project-key", $_POST)
                ? RequestHelper::key($_POST, "projectpress-project-key", "")
                : RequestHelper::key($_POST, "key", "");
            $project_settings = Settings::get_group("projects", []);
            $key_mode = sanitize_key((string) ($project_settings["project_key_generation_mode"] ?? "automatic_with_manual_override"));
            if ($id < 1 && ("automatic" === $key_mode || "" === $key)) {
                $key = ProjectService::generate_key($project_name);
            }
            if ("" !== $key) {
                $input["key"] = $key;
            }
        }
        if (array_key_exists("owner_id", $_POST)) {
            $input["owner_id"] = RequestHelper::integer($_POST, "owner_id", get_current_user_id());
        }
        if (array_key_exists("project_team_id", $_POST)) {
            $input_team_id = RequestHelper::integer($_POST, "project_team_id", 0);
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

        if (!is_wp_error($result) && $result instanceof DomainProject) {
            foreach ($this->classification_map() as $field => $definition) {
                if ($is_wizard_save && !array_key_exists($field, $_POST)) {
                    continue;
                }
                $assigned_ids = RequestHelper::array($_POST, $field, []);
                if ("project_types" === $field && $id < 1 && empty($assigned_ids)) {
                    $project_defaults = Settings::get_group("projects", []);
                    $default_type_id = absint($project_defaults["project_default_type_id"] ?? 0);
                    $assigned_ids = $default_type_id > 0 ? [(string) $default_type_id] : [];
                }
                $this->classifications->assign(
                    $result->get_id(),
                    $definition["taxonomy"],
                    $this->resolve_classification_ids(
                        $definition["taxonomy"],
                        $assigned_ids,
                    ),
                );
            }

            if (!$is_wizard_save || array_key_exists("project_fields", $_POST)) {
                $field_result = $this->field_service->save_project_values($result->get_id(), $this->project_field_input());
                if (is_wp_error($field_result)) {
                    $result = $field_result;
                }
            }

            if (!$is_wizard_save || array_key_exists("project_team_id", $_POST)) {
                $team_repository = new TeamRepository();
                foreach ($team_repository->for_project($result->get_id()) as $assignment) {
                    $team_repository->remove_project(
                        (int) $assignment["team_id"],
                        $result->get_id(),
                    );
                }
                $selected_team_id = isset($input_team_id)
                    ? absint($input_team_id)
                    : (
                        $id < 1
                            ? absint(Settings::get_group("projects", [])["project_default_team_id"] ?? 0)
                            : 0
                    );
                if ($selected_team_id > 0) {
                    $team_repository->assign_project($selected_team_id, $result->get_id(), "contributor");
                }
            }

            $project_defaults = Settings::get_group("projects", []);
            $wizard_stage = $is_wizard_save
                ? RequestHelper::integer($_POST, "wizard_stage", 1)
                : 5;
            if (
                !empty($project_defaults["project_allow_calendar_overrides"]) &&
                (!$is_wizard_save || 5 === $wizard_stage)
            ) {
                $calendar_values = [
                    "project_date_format" => RequestHelper::key($_POST, "project_date_format", "inherit"),
                    "project_date_format_custom" => RequestHelper::text($_POST, "project_date_format_custom", ""),
                    "project_time_format" => RequestHelper::key($_POST, "project_time_format", "inherit"),
                    "project_time_format_custom" => RequestHelper::text($_POST, "project_time_format_custom", ""),
                    "project_week_start" => RequestHelper::key($_POST, "project_week_start", "inherit"),
                    "project_working_days" => wp_json_encode(
                        array_values(array_map(
                            "intval",
                            RequestHelper::array($_POST, "project_working_days", []),
                        )),
                    ),
                    "project_working_hours_per_day" => (string) RequestHelper::integer(
                        $_POST,
                        "project_working_hours_per_day",
                        absint($project_defaults["project_working_hours_per_day"] ?? 8),
                    ),
                ];
                foreach ($calendar_values as $setting_key => $setting_value) {
                    $this->project_settings->save($result->get_id(), $setting_key, (string) $setting_value);
                }
            }

            if ($is_wizard_save && 3 === $wizard_stage) {
                $milestone_repository = new MilestoneRepository();
                $milestone_service = new MilestoneService(
                    $milestone_repository,
                    $this->projects->repository(),
                    $this->permissions,
                );
                $existing_milestone_rows = RequestHelper::array($_POST, "wizard_existing_milestones", []);
                foreach ($existing_milestone_rows as $milestone_id => $milestone_row) {
                    if (!is_array($milestone_row)) {
                        continue;
                    }
                    $milestone = $milestone_repository->find(absint($milestone_id));
                    if (!$milestone || $milestone->get_project_id() !== $result->get_id()) {
                        continue;
                    }
                    $milestone_result = $milestone_service->update($milestone, [
                        "title" => sanitize_text_field(wp_unslash((string) ($milestone_row["title"] ?? ""))),
                        "description" => sanitize_textarea_field(wp_unslash((string) ($milestone_row["description"] ?? ""))),
                        "status" => $milestone->get_status(),
                        "target_date" => sanitize_text_field(wp_unslash((string) ($milestone_row["target_date"] ?? ""))),
                    ]);
                    if (is_wp_error($milestone_result)) {
                        $result = $milestone_result;
                        break;
                    }
                }
                $milestone_rows = is_wp_error($result)
                    ? []
                    : RequestHelper::array($_POST, "wizard_milestones", []);
                $default_milestone_status = sanitize_key(
                    (string) (Settings::get_group(Settings::WORK, [])["default_milestone_status"] ?? "planned")
                );
                $existing_milestone_titles = [];
                foreach ($milestone_repository->for_project($result->get_id()) as $existing_milestone) {
                    $existing_milestone_titles[] = sanitize_title($existing_milestone->get_title());
                }
                foreach ($milestone_rows as $milestone_row) {
                    if (!is_array($milestone_row)) {
                        continue;
                    }
                    $title = sanitize_text_field(wp_unslash((string) ($milestone_row["title"] ?? "")));
                    if ("" === $title) {
                        continue;
                    }
                    $title_key = sanitize_title($title);
                    if (in_array($title_key, $existing_milestone_titles, true)) {
                        continue;
                    }
                    $milestone_result = $milestone_service->create($result->get_id(), [
                        "title" => $title,
                        "description" => sanitize_textarea_field(wp_unslash((string) ($milestone_row["description"] ?? ""))),
                        "status" => $default_milestone_status,
                        "target_date" => sanitize_text_field(wp_unslash((string) ($milestone_row["target_date"] ?? ""))),
                    ]);
                    if (is_wp_error($milestone_result)) {
                        $result = $milestone_result;
                        break;
                    }
                    $existing_milestone_titles[] = $title_key;
                }
            }

            if ($is_wizard_save && 4 === $wizard_stage) {
                $task_repository = new TaskRepository();
                $task_service = new TaskService(
                    $task_repository,
                    $this->projects->repository(),
                    $this->permissions,
                );
                $existing_task_rows = RequestHelper::array($_POST, "wizard_existing_tasks", []);
                foreach ($existing_task_rows as $task_id => $task_row) {
                    if (!is_array($task_row)) {
                        continue;
                    }
                    $task = $task_repository->find(absint($task_id));
                    if (!$task || $task->get_project_id() !== $result->get_id()) {
                        continue;
                    }
                    $task_result = $task_service->update($task, [
                        "title" => sanitize_text_field(wp_unslash((string) ($task_row["title"] ?? ""))),
                        "description" => sanitize_textarea_field(wp_unslash((string) ($task_row["description"] ?? ""))),
                        "status" => $task->get_status(),
                        "priority" => $task->get_priority(),
                        "assignee_id" => absint($task_row["assignee_id"] ?? 0),
                        "due_date" => sanitize_text_field(wp_unslash((string) ($task_row["due_date"] ?? ""))),
                        "milestone_id" => absint($task_row["milestone_id"] ?? 0),
                        "parent_task_id" => absint($task_row["parent_task_id"] ?? 0),
                    ]);
                    if (is_wp_error($task_result)) {
                        $result = $task_result;
                        break;
                    }
                }
                $task_rows = is_wp_error($result)
                    ? []
                    : RequestHelper::array($_POST, "wizard_tasks", []);
                $existing_task_titles = [];
                foreach ($task_repository->for_project($result->get_id()) as $existing_task) {
                    $existing_task_titles[] = sanitize_title($existing_task->get_title());
                }
                $created_task_keys = [];
                foreach ($task_rows as $index => $task_row) {
                    if (!is_array($task_row)) {
                        continue;
                    }
                    $title = sanitize_text_field(wp_unslash((string) ($task_row["title"] ?? "")));
                    if ("" === $title) {
                        continue;
                    }
                    $title_key = sanitize_title($title);
                    if (in_array($title_key, $existing_task_titles, true)) {
                        continue;
                    }

                    $milestone_id = absint($task_row["milestone_id"] ?? 0);
                    $parent_task_id = 0;
                    $parent_task_key = sanitize_text_field(wp_unslash((string) ($task_row["parent_task_key"] ?? "")));
                    if (str_starts_with($parent_task_key, "new:")) {
                        $parent_task_id = absint($created_task_keys[$parent_task_key] ?? 0);
                    } else {
                        $parent_task_id = absint($parent_task_key);
                        if (!$parent_task_id) {
                            $parent_task_id = 0;
                        }
                    }

                    $task_result = $task_service->create($result->get_id(), [
                        "title" => $title,
                        "description" => sanitize_textarea_field(wp_unslash((string) ($task_row["description"] ?? ""))),
                        "status" => sanitize_key((string) (Settings::get_group(Settings::WORK, [])["default_task_status"] ?? "todo")),
                        "priority" => sanitize_key((string) (Settings::get_group(Settings::WORK, [])["default_task_priority"] ?? "normal")),
                        "assignee_id" => absint($task_row["assignee_id"] ?? 0),
                        "due_date" => sanitize_text_field(wp_unslash((string) ($task_row["due_date"] ?? ""))),
                        "milestone_id" => $milestone_id,
                        "parent_task_id" => $parent_task_id,
                    ]);
                    if (is_wp_error($task_result)) {
                        $result = $task_result;
                        break;
                    }
                    $existing_task_titles[] = $title_key;
                    $created_task_keys["new:" . absint($index)] = absint($task_result->get_id());
                }
            }
        }

        if ($is_wizard_save) {
            if (is_wp_error($result) || !($result instanceof DomainProject)) {
                $this->redirect_wizard_save_error($result, $id);
            }

            $wizard_stage = RequestHelper::integer($_POST, "wizard_stage", 1);
            $wizard_stage = max(1, min(6, $wizard_stage));
            $wizard_action = RequestHelper::key($_POST, "wizard_action", "save_exit");
            $wizard_status = max(absint($result->get_wizard()), $wizard_stage);

            if ("complete" === $wizard_action && 6 === $wizard_stage) {
                $wizard_status = 9;
            } elseif ("next" === $wizard_action && $wizard_stage < 6) {
                $wizard_status = max($wizard_status, $wizard_stage);
            }

            $wizard_result = $this->projects->service()->update(
                $result,
                ["wizard" => $wizard_status],
            );
            if (is_wp_error($wizard_result)) {
                $this->redirect_wizard_save_error($wizard_result, absint($result->get_id()));
            }

            if ("next" === $wizard_action && $wizard_status < 9) {
                $next_stage = min(6, $wizard_stage + 1);
                $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=projects");
                $url = add_query_arg([
                    "id" => absint($wizard_result->get_id()),
                    "wizard" => "continue",
                    "stage" => $next_stage,
                ], $url);
                wp_safe_redirect($url);
                exit();
            }

            $url = admin_url("admin.php?page=projectpress&group=project-manager");
            $url = add_query_arg([
                "tab" => "projects",
                "id" => absint($wizard_result->get_id()),
                "p" => "overview",
            ], $url);
            wp_safe_redirect($url);
            exit();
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
		<?php
			$field_configuration = json_decode((string) ($field["configuration"] ?? ""), true);
			if (!is_array($field_configuration)) {
				$field_configuration = [];
			}
			$field_options = is_array($field_configuration["options"] ?? null)
				? $field_configuration["options"]
				: [];
		?>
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
		<?php elseif ("switch" === $type): ?>
			<?php echo FormFieldHelper::switch(
				$name,
				"1",
				__("Enabled", "projectpress"),
				[
					"id" => $html_id,
					"checked" => "1" === (string) $value,
				],
			); ?>
		<?php elseif ("checkbox" === $type): ?>
			<?php echo FormFieldHelper::checkbox(
				$name,
				"1",
				"",
				[
					"id" => $html_id,
					"checked" => "1" === (string) $value,
				],
			); ?>
		<?php elseif ("radio" === $type): ?>
			<div class="d-flex flex-column gap-2">
				<?php foreach ($field_options as $option_value => $option_label): ?>
					<?php echo FormFieldHelper::radio(
						$name,
						(string) $option_value,
						(string) $option_label,
						[
							"id" => $html_id . "-" . sanitize_key((string) $option_value),
							"checked" => (string) $option_value === (string) $value,
							"required" => $required,
						],
					); ?>
				<?php endforeach; ?>
			</div>
		<?php elseif ("select" === $type): ?>
			<?php echo FormFieldHelper::bootstrap_select(
				$name,
				[
					"id" => $html_id,
					"data" => $field_options,
					"selected" => $value,
					"live_search" => count($field_options) > 10,
					"width" => "100%",
					"required" => $required,
				],
			); ?>
		<?php elseif ("multi_select" === $type): ?>
			<?php
				$selected = json_decode((string) $value, true);
				$selected = is_array($selected) ? $selected : [];
			?>
			<?php echo FormFieldHelper::bootstrap_multiselect(
				$name . "[]",
				[
					"id" => $html_id,
					"data" => $field_options,
					"selected" => $selected,
					"live_search" => count($field_options) > 10,
					"width" => "100%",
				],
			); ?>
		<?php elseif ("user_select" === $type): ?>
			<?php
				$user_options = ["" => __("Select a user", "projectpress")];
				foreach (get_users(["orderby" => "display_name", "fields" => ["ID", "display_name"]]) as $user) {
					$user_options[(string) $user->ID] = $user->display_name;
				}
			?>
			<?php echo FormFieldHelper::bootstrap_select(
				$name,
				[
					"id" => $html_id,
					"data" => $user_options,
					"selected" => $value,
					"live_search" => true,
					"width" => "100%",
					"required" => $required,
				],
			); ?>
		<?php else: ?>
			<?php
				$input_type = "number" === $type
					? "number"
					: ("email" === $type
						? "email"
						: ("url" === $type
							? "url"
							: ("date" === $type
								? "date"
								: ("time" === $type
									? "time"
									: ("datetime" === $type
										? "datetime-local"
										: ("color" === $type
											? "color"
											: "text"))))));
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
	/**
     * Retrieves the name of a taxonomy term by its slug.
     *
     * @param string $taxonomy The taxonomy name.
     * @param string $slug The term slug.
     * @return string The term name.
     * @since 1.0.0
     */
    private function taxonomy_term_name(string $taxonomy, string $slug): string {
        if ("" === $slug) {
            return __("Unassigned", "projectpress");
        }
        $term = get_term_by("slug", $slug, $taxonomy);
        return $term && !is_wp_error($term)
            ? $term->name
            : ucwords(str_replace("_", " ", $slug));
    }
    /**
     * Retrieves the default value for a taxonomy term.
     *
     * @param string $taxonomy The taxonomy name.
     * @param string $configured The configured default value.
     * @param string $fallback The fallback default value.
     * @return string The default value.
     * @since 1.0.0
     */
    private function taxonomy_default(string $taxonomy, string $configured, string $fallback): string {
        return ProjectClassificationRepository::value_default($taxonomy, $configured, $fallback);
    }
    /**
     * Get project-specific settings keyed by setting name.
     *
     * @param int $project_id Project ID.
     * @return array<string,string>
     * @since 1.0.0
     */
    private function project_settings_map(int $project_id): array {
        $settings = [];
        foreach ($this->project_settings->for_project($project_id) as $record) {
            $settings[sanitize_key((string) ($record["setting_key"] ?? ""))]
                = (string) ($record["setting_value"] ?? "");
        }
        return $settings;
    }
    /**
     * Decode project working days with a global fallback.
     *
     * @param mixed $configured Project setting value.
     * @param array $fallback Global fallback days.
     * @return array<int>
     * @since 1.0.0
     */
    private function project_setting_working_days($configured, array $fallback): array {
        if (!is_string($configured) || "" === trim($configured)) {
            return array_values(array_map("intval", $fallback));
        }
        $decoded = json_decode($configured, true);
        if (!is_array($decoded)) {
            $decoded = array_values(array_filter(
                array_map("trim", explode(",", $configured)),
            ));
        }
        return array_values(array_unique(array_map("intval", $decoded)));
    }
    /**
     * Resolve submitted classification values, creating project terms for open-options text.
     *
     * @param string $taxonomy Taxonomy key.
     * @param array $values Submitted term IDs or names.
     * @return array<int> Resolved term IDs.
     * @since 1.0.0
     */
    private function resolve_classification_ids(string $taxonomy, array $values): array {
        $ids = [];
        foreach ($values as $value) {
            $value = trim((string) $value);
            if ("" === $value) {
                continue;
            }
            if (ctype_digit($value)) {
                $term_id = absint($value);
                $term = $term_id > 0 ? get_term($term_id, $taxonomy) : null;
                if ($term && !is_wp_error($term)) {
                    $ids[] = $term_id;
                }
                continue;
            }
            $name = sanitize_text_field($value);
            if ("" === $name) {
                continue;
            }
            $created = $this->classifications->create_term(
                $taxonomy,
                $name,
                [
                    "enabled" => true,
                    "available" => ["project" => true],
                ],
            );
            if (!is_wp_error($created) && $created instanceof \WP_Term) {
                $ids[] = (int) $created->term_id;
                continue;
            }
            $existing = get_term_by("name", $name, $taxonomy);
            if ($existing && !is_wp_error($existing)) {
                $ids[] = (int) $existing->term_id;
                update_term_meta((int) $existing->term_id, "_pp_enabled", 1);
                $available = (array) get_term_meta((int) $existing->term_id, "_pp_available", true);
                if (!in_array("project", $available, true)) {
                    $available[] = "project";
                    update_term_meta((int) $existing->term_id, "_pp_available", array_values($available));
                }
            }
        }
        return array_values(array_unique($ids));
    }
    /**
     * Generates choices for a select input.
     *
     * @param array $values The available values.
     * @param string $all The label for the "all" option.
     * @return array The choices array.
     * @since 1.0.0
     */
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
     * Build Bootstrap Select choices with term icon and colour metadata.
     *
     * @param string $taxonomy Taxonomy name.
     * @param bool   $show_icon Whether to include the term icon.
     * @param bool   $show_colour Whether to include the term colour.
     * @return array
     * @since 1.0.0
     */
    private function term_select_choices(
        string $taxonomy,
        bool $show_icon,
        bool $show_colour
    ): array {
        $choices = ProjectClassificationRepository::value_choices($taxonomy, "project");
        $options = [];
        $terms = get_terms([
            "taxonomy" => $taxonomy,
            "hide_empty" => false,
            "orderby" => "name",
            "order" => "ASC",
        ]);
        if (is_wp_error($terms)) {
            return $options;
        }

        foreach ($terms as $term) {
            if (!array_key_exists($term->slug, $choices)) {
                continue;
            }

            $icon = sanitize_key((string) get_term_meta($term->term_id, "_pp_icon", true));
            $colour = sanitize_hex_color((string) get_term_meta($term->term_id, "_pp_colour", true));
            $content = "";

            if ($show_colour && "" !== $colour) {
                $content .= '<span class="d-inline-block rounded-circle me-2" style="width:.75rem;height:.75rem;background:' . esc_attr($colour) . ';vertical-align:-.1rem;"></span>';
            }
            if ($show_icon && "" !== $icon) {
                $content .= FAHelper::icon($icon, [
                    "class" => "me-2",
                    "aria-hidden" => "true",
                ]);
            }
            $content .= esc_html($choices[$term->slug]);

            $options[$term->slug] = [
                "value" => $term->slug,
                "label" => $choices[$term->slug],
                "content" => $content,
            ];
        }

        return $options;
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
    /**
     * Redirect a failed wizard save back to the affected wizard stage.
     *
     * @param WP_Error|mixed $result Save result.
     * @param int $project_id Project ID, or 0 for a new wizard.
     * @return void
     * @since 1.0.0
     */
    private function redirect_wizard_save_error($result, int $project_id): void {
        $stage = max(1, min(6, RequestHelper::integer($_POST, "wizard_stage", 1)));
        $message = is_wp_error($result)
            ? $result->get_error_message()
            : __("The project could not be saved.", "projectpress");
        $url = admin_url("admin.php?page=projectpress&group=project-manager&tab=projects");
        $args = [
            "stage" => $stage,
            "project_error" => rawurlencode($message),
        ];
        if ($project_id > 0) {
            $args["id"] = $project_id;
            $args["wizard"] = "continue";
        } else {
            $args["wizard"] = "new";
        }
        wp_safe_redirect(add_query_arg($args, $url));
        exit();
    }
	/**
     * Render the actions modal for a wiki or wiki page.
     *
     * @param string $action_type The type of action (e.g., 'delete-wiki').
     * @param array $wiki The wiki data.
     * @param array $wiki_page The wiki page data.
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
						<input type="hidden" name="projectpress_project_nonce" value="" />
						<input type="hidden" name="action" value="" />
						<input type="hidden" name="projectpress_project_id" value="0" />
						<div class="modal-body">
							<h5 data-actions-modal-body><?php esc_html_e("Are you sure you want to continue?", "projectpress"); ?></h5>
							<p>
								<?php echo FormFieldHelper::label(
									"confirm_delete_project_data",
									__("Do you wish to delete the pages attached to this wiki?", "projectpress"),
									[
										"id" => "confirm_delete_project_data",
										"description" => __( "By checking this, you will permanently delete all pages attached to this wiki.", "projectpress" ),
									],
								); ?>
							</p>
							<p>
								<?php echo FormFieldHelper::switch(
									"confirm_delete_project_data",
									true,
									__("Delete attached pages", "projectpress"),
									[
										"id" => "confirm_delete_project_data",
										"checked" => true,
									]
								); ?>
							</p>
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
