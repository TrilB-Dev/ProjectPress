<?php
/**
 * Project defaults settings page.
 *
 * @package ProjectPress
 * @subpackage Admin\Settings
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Project\Core\ProjectClassificationRepository;
use ProjectPress\Includes\Project\Core\TeamRepository;
use ProjectPress\Includes\Plugins\FontAwesome\Includes\Functions\Helpers\FAHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsProjects {
    /**
     * Render the settings form for project creation defaults.
     *
     * @param array $values The current values for the settings.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        $can_edit = current_user_can("manage_options") || current_user_can("projectpress_settings_projects_edit");
        $status_options = ProjectClassificationRepository::value_choices("pp_project_status");
        $priority_options = ProjectClassificationRepository::value_choices("pp_project_priority");
        $visibility_options = ProjectClassificationRepository::value_choices("pp_project_visibility");
        $default_status = (string) ($values["default_status"] ?? "planning");
        $default_priority = (string) ($values["default_priority"] ?? "normal");
        $default_visibility = (string) ($values["default_visibility"] ?? "private");
        $project_default_type_id = absint($values["project_default_type_id"] ?? 0);
        $project_default_owner_policy = SanitizationHelper::key(
            (string) ($values["project_default_owner_policy"] ?? "creator"),
            "creator",
        );
        $project_default_owner_id = absint($values["project_default_owner_id"] ?? 0);
        $project_default_team_id = absint($values["project_default_team_id"] ?? 0);
        $project_key_generation_mode = SanitizationHelper::key(
            (string) ($values["project_key_generation_mode"] ?? "automatic_with_manual_override"),
            "automatic_with_manual_override",
        );
        $project_key_prefix = strtoupper(SanitizationHelper::key((string) ($values["project_key_prefix"] ?? "")));
        $project_slug_generation = SanitizationHelper::key(
            (string) ($values["project_slug_generation"] ?? "from_name_with_manual_override"),
            "from_name_with_manual_override",
        );
        $frontend_landing_destination = SanitizationHelper::key(
            (string) ($values["frontend_landing_destination"] ?? "projects"),
            "projects",
        );
        $backend_landing_destination = SanitizationHelper::key(
            (string) ($values["backend_landing_destination"] ?? "projects"),
            "projects",
        );
        $project_default_workspace_tab = SanitizationHelper::key(
            (string) ($values["project_default_workspace_tab"] ?? "overview"),
            "overview",
        );
        $frontend_projects_per_page = absint($values["frontend_projects_per_page"] ?? 20);
        $backend_projects_per_page = absint($values["backend_projects_per_page"] ?? 20);
        $project_list_order_by = SanitizationHelper::key(
            (string) ($values["project_list_order_by"] ?? "updated_at"),
            "updated_at",
        );
        $project_list_order = SanitizationHelper::key((string) ($values["project_list_order"] ?? "DESC"), "DESC");
        $project_list_include_archived = in_array(
            $values["project_list_include_archived"] ?? false,
            [true, 1, "1"],
            true,
        );
        $project_date_format = SanitizationHelper::text((string) ($values["project_date_format"] ?? ""));
        $project_time_format = SanitizationHelper::text((string) ($values["project_time_format"] ?? ""));
        $project_week_start = SanitizationHelper::key((string) ($values["project_week_start"] ?? "inherit"), "inherit");
        $project_working_days = array_map(
            "intval",
            is_array($values["project_working_days"] ?? null) ? $values["project_working_days"] : [1, 2, 3, 4, 5],
        );
        $project_working_hours_per_day = absint($values["project_working_hours_per_day"] ?? 8);
        $project_allow_calendar_overrides = in_array(
            $values["project_allow_calendar_overrides"] ?? false,
            [true, 1, "1"],
            true,
        );

        $project_type_options = ProjectClassificationRepository::type_choices();
        $project_owner_options = [];
        foreach (get_users(["fields" => ["ID", "display_name"], "orderby" => "display_name"]) as $user) {
            $project_owner_options[(int) $user->ID] = $user->display_name;
        }
        $project_team_options = TeamRepository::choices();
        $weekday_options = [
            0 => __("Sunday", "projectpress"),
            1 => __("Monday", "projectpress"),
            2 => __("Tuesday", "projectpress"),
            3 => __("Wednesday", "projectpress"),
            4 => __("Thursday", "projectpress"),
            5 => __("Friday", "projectpress"),
            6 => __("Saturday", "projectpress"),
        ];
        ?>
		<?php if ($can_edit): ?>
			<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
				<?php echo FormFieldHelper::input(
                    "action",
                    "projectpress_save_projects_settings",
                    [
                        "type" => "hidden",
                    ]
                ); ?>
				<?php echo FormFieldHelper::input(
                    "projectpress_tab",
                    "projects",
                    [
                        "type" => "hidden",
                    ]
                ); ?>
				<?php wp_nonce_field("projectpress_save_projects_settings"); ?>
		<?php endif; ?>

		<div class="card border-0 shadow-sm">
			<div class="card-header bg-transparent border-bottom py-3">
				<div class="d-flex align-items-center gap-3">
					<span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary p-3">
						<?php echo FAHelper::icon("folder-tree", ["aria-hidden" => "true"]); ?>
					</span>
					<div>
						<h2 class="h5 mb-1"><?php esc_html_e("Project Creation Defaults", "projectpress"); ?></h2>
						<p class="text-secondary mb-0">
							<?php esc_html_e("Used only when a new project omits a value. Existing projects remain unchanged.", "projectpress"); ?>
						</p>
					</div>
				</div>
			</div>
			<div class="card-body p-0">
				<table class="form-table table align-middle mb-0" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-default-status",
                                    __("Default Project Status", "projectpress"),
                                    [
                                        "description" => __("The initial status assigned to a newly created project.", "projectpress"),
                                        "tooltip" => __( "This value is used only when a project is created without an explicit status.", "projectpress"),
                                    ]
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
                                    "projectpress_projects[default_status]",
                                    [
                                        "id" => "projectpress-default-status",
                                        "data" => $status_options,
                                        "selected" => $default_status,
                                        "live_search" => true,
                                        "dropup_auto" => true,
                                        "container" => "body",
                                        "size" => 8,
                                        "width" => "100%",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-default-priority",
                                    __("Default Project Priority", "projectpress"),
                                    [
                                        "description" => __("The initial priority assigned to a newly created project.", "projectpress"),
                                        "tooltip" => __(
                                            "This value is used only when a project is created without an explicit priority.",
                                            "projectpress",
                                        ),
                                    ]
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
                                    "projectpress_projects[default_priority]",
                                    [
                                        "id" => "projectpress-default-priority",
                                        "data" => $priority_options,
                                        "selected" => $default_priority,
                                        "live_search" => true,
                                        "dropup_auto" => true,
                                        "container" => "body",
                                        "size" => 8,
                                        "width" => "100%",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
                                    "projectpress-default-visibility",
                                    __("Default Project Visibility", "projectpress"),
                                    [
                                        "description" => __("The initial visibility assigned to a newly created project.", "projectpress"),
                                        "tooltip" => __(
                                            "This value is used only when a project is created without an explicit visibility.",
                                            "projectpress",
                                        ),
                                    ]
                                ); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
                                    "projectpress_projects[default_visibility]",
                                    [
                                        "id" => "projectpress-default-visibility",
                                        "data" => $visibility_options,
                                        "selected" => $default_visibility,
                                        "live_search" => true,
                                        "dropup_auto" => true,
                                        "container" => "body",
                                        "size" => 8,
                                        "width" => "100%",
                                        "disabled" => !$can_edit,
                                    ]
                                ); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-default-type",
									__( "Default Project Type", "projectpress" ),
									array(
										"description" => __( "The initial type assigned to a newly created project.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_default_type_id]",
									array(
										"id" => "projectpress-default-type",
										"data" => array( 0 => __( "No default type", "projectpress" ) ) + $project_type_options,
										"selected" => $project_default_type_id,
										"live_search" => true,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-owner-policy",
									__( "Default Owner Policy", "projectpress" ),
									array(
										"description" => __( "Controls how a newly created project owner is selected.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_default_owner_policy]",
									array(
										"id" => "projectpress-owner-policy",
										"data" => array(
											"creator" => __( "Project creator", "projectpress" ),
											"selected_user" => __( "Selected user", "projectpress" ),
										),
										"selected" => $project_default_owner_policy,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-default-owner",
									__( "Default Project Owner", "projectpress" ),
									array(
										"description" => __( "The user selected when the owner policy requires a fixed owner.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_default_owner_id]",
									array(
										"id" => "projectpress-default-owner",
										"data" => array( 0 => __( "Select a user", "projectpress" ) ) + $project_owner_options,
										"selected" => $project_default_owner_id,
										"live_search" => true,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-default-team",
									__( "Default Project Team", "projectpress" ),
									array(
										"description" => __( "The team assigned to newly created projects that omit a team.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_default_team_id]",
									array(
										"id" => "projectpress-default-team",
										"data" => array( 0 => __( "No default team", "projectpress" ) ) + $project_team_options,
										"selected" => $project_default_team_id,
										"live_search" => true,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-key-generation",
									__( "Project Key Generation", "projectpress" ),
									array(
										"description" => __( "Controls automatic project-key creation and manual overrides.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_key_generation_mode]",
									array(
										"id" => "projectpress-key-generation",
										"data" => array(
											"automatic" => __( "Automatic", "projectpress" ),
											"automatic_with_manual_override" => __( "Automatic with authorised manual entry", "projectpress" ),
										),
										"selected" => $project_key_generation_mode,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-key-prefix",
									__( "Automatic Project Key Prefix", "projectpress" ),
									array(
										"description" => __( "Prefix used for automatically generated project keys.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									"projectpress_projects[project_key_prefix]",
									$project_key_prefix,
									array(
										"id" => "projectpress-key-prefix",
										"class" => "w-100",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-slug-generation",
									__( "Project Slug Generation", "projectpress" ),
									array(
										"description" => __( "Controls project-slug creation and manual overrides.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_slug_generation]",
									array(
										"id" => "projectpress-slug-generation",
										"data" => array(
											"from_name" => __( "Generate from project name", "projectpress" ),
											"from_name_with_manual_override" => __( "Generate from name with authorised manual entry", "projectpress" ),
										),
										"selected" => $project_slug_generation,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-frontend-destination",
									__( "Frontend Landing Destination", "projectpress" ),
									array(
										"description" => __( "The default destination for the public project area.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[frontend_landing_destination]",
									array(
										"id" => "projectpress-frontend-destination",
										"data" => array(
											"projects" => __( "Project directory", "projectpress" ),
											"dashboard" => __( "Project dashboard", "projectpress" ),
										),
										"selected" => $frontend_landing_destination,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-backend-destination",
									__( "Backend Landing Destination", "projectpress" ),
									array(
										"description" => __( "The default destination for the ProjectPress administration area.", "projectpress" ),
									)
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[backend_landing_destination]",
									array(
										"id" => "projectpress-backend-destination",
										"data" => array(
											"projects" => __( "Project list", "projectpress" ),
											"dashboard" => __( "Project dashboard", "projectpress" ),
										),
										"selected" => $backend_landing_destination,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-workspace-tab",
									__( "Default Project Workspace Section", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_default_workspace_tab]",
									array(
										"id" => "projectpress-workspace-tab",
										"data" => array(
											"overview" => __( "Overview", "projectpress" ),
											"details" => __( "Details", "projectpress" ),
											"members" => __( "Members", "projectpress" ),
											"tasks" => __( "Tasks", "projectpress" ),
											"milestones" => __( "Milestones", "projectpress" ),
											"planning" => __( "Planning", "projectpress" ),
										),
										"selected" => $project_default_workspace_tab,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-frontend-per-page",
									__( "Frontend Projects Per Page", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									"projectpress_projects[frontend_projects_per_page]",
									(string) $frontend_projects_per_page,
									array(
										"id" => "projectpress-frontend-per-page",
										"type" => "number",
										"min" => 1,
										"max" => 100,
										"step" => 1,
										"class" => "w-100",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-backend-per-page",
									__( "Backend Projects Per Page", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									"projectpress_projects[backend_projects_per_page]",
									(string) $backend_projects_per_page,
									array(
										"id" => "projectpress-backend-per-page",
										"type" => "number",
										"min" => 1,
										"max" => 100,
										"step" => 1,
										"class" => "w-100",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-list-order-by",
									__( "Default Project Sorting", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_list_order_by]",
									array(
										"id" => "projectpress-list-order-by",
										"data" => array(
											"id" => __( "Project ID", "projectpress" ),
											"project_name" => __( "Project name", "projectpress" ),
											"status" => __( "Status", "projectpress" ),
											"priority" => __( "Priority", "projectpress" ),
											"start_date" => __( "Start date", "projectpress" ),
											"target_end_date" => __( "Target end date", "projectpress" ),
											"created_at" => __( "Created date", "projectpress" ),
											"updated_at" => __( "Last updated", "projectpress" ),
										),
										"selected" => $project_list_order_by,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-list-order",
									__( "Default Sort Direction", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_list_order]",
									array(
										"id" => "projectpress-list-order",
										"data" => array(
											"ASC" => __( "Ascending", "projectpress" ),
											"DESC" => __( "Descending", "projectpress" ),
										),
										"selected" => $project_list_order,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-include-archived",
									__( "Archived Projects", "projectpress" )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_projects[project_list_include_archived]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									"projectpress_projects[project_list_include_archived]",
									"1",
									__( "Include archived projects in lists by default", "projectpress" ),
									array(
										"id" => "projectpress-include-archived",
										"checked" => $project_list_include_archived,
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-date-format",
									__( "Date Format", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									"projectpress_projects[project_date_format]",
									$project_date_format,
									array(
										"id" => "projectpress-date-format",
										"class" => "w-100",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-time-format",
									__( "Time Format", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::text_input(
									"projectpress_projects[project_time_format]",
									$project_time_format,
									array(
										"id" => "projectpress-time-format",
										"class" => "w-100",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-week-start",
									__( "Week Starts On", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_select(
									"projectpress_projects[project_week_start]",
									array(
										"id" => "projectpress-week-start",
										"data" => array( "inherit" => __( "Inherit WordPress setting", "projectpress" ) ) + $weekday_options,
										"selected" => $project_week_start,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-working-days",
									__( "Working Days", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::bootstrap_multiselect(
									"projectpress_projects[project_working_days]",
									array(
										"id" => "projectpress-working-days",
										"data" => array_map(
											static fn( string $label, string $day ): array => array(
												"value" => $day,
												"label" => $label,
											),
											array_values( $weekday_options ),
											array_map( 'strval', array_keys( $weekday_options ) )
										),
										"selected" => $project_working_days,
										"actions_box" => true,
										"dropup_auto" => true,
										"container" => "body",
										"width" => "100%",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-working-hours",
									__( "Standard Working Hours Per Day", "projectpress" )
								); ?>
							</th>
							<td>
								<?php echo FormFieldHelper::input(
									"projectpress_projects[project_working_hours_per_day]",
									(string) $project_working_hours_per_day,
									array(
										"id" => "projectpress-working-hours",
										"type" => "number",
										"min" => 1,
										"max" => 24,
										"step" => 1,
										"class" => "w-100",
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<?php echo FormFieldHelper::label(
									"projectpress-calendar-overrides",
									__( "Project Calendar Overrides", "projectpress" )
								); ?>
							</th>
							<td>
								<input type="hidden" name="projectpress_projects[project_allow_calendar_overrides]" value="0" />
								<?php echo FormFieldHelper::checkbox(
									"projectpress_projects[project_allow_calendar_overrides]",
									"1",
									__( "Allow authorised project-specific calendar overrides", "projectpress" ),
									array(
										"id" => "projectpress-calendar-overrides",
										"checked" => $project_allow_calendar_overrides,
										"disabled" => ! $can_edit,
									)
								); ?>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<?php if ($can_edit): ?>
			<div class="projectpress-settings-actions d-flex justify-content-end mt-4 pt-3 border-top">
				<?php echo FormFieldHelper::button(
                    FAHelper::icon("floppy-disk" ) .  __("Save Project Defaults", "projectpress"),
                    [
                        "type" => "submit",
                        "name" => "submit",
                        "class" => "btn-primary",
                        "raw" => true,
                    ],
                ); ?>
			</div>
			</form>
		<?php endif; ?>
		<?php
    }
}
