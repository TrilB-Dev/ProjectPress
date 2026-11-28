<?php
/**
 * Settings general fields.
 * @package ProjectPress
 * @subpackage Admin\Manager\Settings
 * @since 1.0.0
 */
namespace ProjectPress\Admin\Manager\Settings;

use ProjectPress\Includes\Functions\Helpers\FormFieldHelper;
use ProjectPress\Includes\Functions\Helpers\PermalinkHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class SettingsGeneral {
    /**
     * Render general ProjectPress settings fields.
     *
     * @param array<string, mixed> $values Current settings.
     * @return void
     * @since 1.0.0
     */
    public function render(array $values): void {
        // Check if the current user can edit general settings.
        $edit_capabilities = [
            "general" => "projectpress_settings_general_edit",
        ];
        // Determine if the current user can edit general settings.
        $can_edit = isset($edit_capabilities["general"]) && current_user_can($edit_capabilities["general"]);
        // Set field attributes based on edit capabilities.
        $field_attributes = [
            "class" => "w-100",
            "disabled" => !$can_edit,
        ];
        // Weekday options for scheduling or display purposes.
        $weekday_options = [
            0 => __("Sunday", "projectpress"),
            1 => __("Monday", "projectpress"),
            2 => __("Tuesday", "projectpress"),
            3 => __("Wednesday", "projectpress"),
            4 => __("Thursday", "projectpress"),
            5 => __("Friday", "projectpress"),
            6 => __("Saturday", "projectpress"),
        ];
        // Identity.
        $root_name = SanitizationHelper::text($values["root_name"] ?? "ProjectPress");
        // Description of the site or project root.
        $root_description = SanitizationHelper::textarea($values["root_description"] ?? "");
        // Frontend and permalinks.
        $enable_frontend = in_array($values["enable_frontend"] ?? false, [true, 1, "1"], true);
        // Frontend page ID for the ProjectPress frontend.
        $frontend_page_id = SanitizationHelper::integer($values["frontend_page_id"] ?? 0);
        // Archive title for the project archive page.
        $archive_title = SanitizationHelper::text($values["archive_title"] ?? __("Projects", "projectpress"));
        // Archive description for the project archive page.
        $archive_description = SanitizationHelper::textarea($values["archive_description"] ?? "");
        // Slug for the project root.
        $root_slug = SanitizationHelper::slug($values["root_slug"] ?? "projects", "projects");
        // Slug for the project category.
        $category_slug = SanitizationHelper::slug($values["category_slug"] ?? "project-category", "project-category");
        // Slug for the project tag.
        $tag_slug = SanitizationHelper::slug($values["tag_slug"] ?? "project-tag", "project-tag");
        // Slug for the project type.
        $type_slug = SanitizationHelper::slug($values["type_slug"] ?? "project-type", "project-type");
        // Permalink pattern for project URLs.
        $permalink = PermalinkHelper::sanitize_pattern(
            SanitizationHelper::text($values["permalink"] ?? "%project_root%/%project_slug%"),
        );
        // Definitions for tokens used in the permalink pattern.
        $token_definitions = [
            "%project_root%" => __("The ProjectPress frontend base path.", "projectpress"),
            "%project_slug%" => __("The unique project slug.", "projectpress"),
            "%project_key%" => __("The unique project key.", "projectpress"),
            "%project_id%" => __("The internal project ID.", "projectpress"),
        ];
        // New-project defaults.
        $project_default_status = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_default_status"] ?? ""),
            Defaults::project_statuses(),
            Defaults::PROJECT_STATUS_DEFAULT,
        );
        // Default status for new projects.
        $project_default_priority = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_default_priority"] ?? ""),
            Defaults::project_priorities(),
            Defaults::PROJECT_PRIORITY_DEFAULT,
        );
        // Default priority for new projects.
        $project_default_visibility = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_default_visibility"] ?? ""),
            Defaults::project_visibilities(),
            Defaults::PROJECT_VISIBILITY_DEFAULT,
        );
        // Default visibility for new projects.
        $project_default_type_id = SanitizationHelper::integer($values["project_default_type_id"] ?? 0);
        // Default type ID for new projects.
        $project_default_owner_policy = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_default_owner_policy"] ?? ""),
            ["creator", "selected_user"],
            "creator",
        );
        // Default owner policy for new projects.
        $project_default_owner_id = SanitizationHelper::integer($values["project_default_owner_id"] ?? 0);
        // Default owner ID for new projects.
        $project_default_team_id = SanitizationHelper::integer($values["project_default_team_id"] ?? 0);
        // Default team ID for new projects.
        $project_key_generation_mode = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_key_generation_mode"] ?? ""),
            ["automatic", "automatic_with_manual_override"],
            "automatic_with_manual_override",
        );
        // Project key generation mode.
        $project_key_prefix = strtoupper(SanitizationHelper::key($values["project_key_prefix"] ?? ""));
        // Project key prefix.
        $project_slug_generation = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_slug_generation"] ?? ""),
            ["from_name", "from_name_with_manual_override"],
            "from_name_with_manual_override",
        );
        // Project slug generation mode.
        $frontend_landing_destination = SanitizationHelper::key(
            $values["frontend_landing_destination"] ?? "projects",
            "projects",
        );
        // Project Backend landing destination.
        $backend_landing_destination = SanitizationHelper::key(
            $values["backend_landing_destination"] ?? "projects",
            "projects",
        );
        // Default workspace tab for new projects.
        $project_default_workspace_tab = SanitizationHelper::key(
            $values["project_default_workspace_tab"] ?? "overview",
            "overview",
        );
        // Frontend projects per page.
        $frontend_projects_per_page = SanitizationHelper::integer_range(
            $values["frontend_projects_per_page"] ?? 20,
            1,
            100,
            20,
        );
        // Backend projects per page.
        $backend_projects_per_page = SanitizationHelper::integer_range(
            $values["backend_projects_per_page"] ?? 20,
            1,
            100,
            20,
        );
        // Project list order by field.
        $project_list_order_by = SanitizationHelper::one_of(
            SanitizationHelper::key($values["project_list_order_by"] ?? ""),
            ["id", "project_name", "status", "priority", "start_date", "target_end_date", "created_at", "updated_at"],
            "updated_at",
        );
        // Project list order direction.
        $project_list_order = SanitizationHelper::one_of(
            strtoupper(SanitizationHelper::text($values["project_list_order"] ?? "")),
            ["ASC", "DESC"],
            "DESC",
        );
        // Include archived projects in the list.
        $project_list_include_archived = in_array(
            $values["project_list_include_archived"] ?? false,
            [true, 1, "1"],
            true,
        );
        // Dates and localisation. Empty formats inherit WordPress.
        $project_date_format = SanitizationHelper::text($values["project_date_format"] ?? "");
        // Project time format.
        $project_time_format = SanitizationHelper::text($values["project_time_format"] ?? "");
        // Project week start day.
        $project_week_start = SanitizationHelper::one_of(
            SanitizationHelper::text($values["project_week_start"] ?? "inherit"),
            ["inherit", "0", "1", "2", "3", "4", "5", "6"],
            "inherit",
        );
        // Effective timezone.
        $effective_timezone = wp_timezone_string();
        // Optional working calendar. Sunday = 0; Saturday = 6.
        $working_days_input = $values["project_working_days"] ?? [1, 2, 3, 4, 5];
        // Project working days.
        $project_working_days = array_values(
            array_unique(
                array_intersect(is_array($working_days_input) ? $working_days_input : [], [0, 1, 2, 3, 4, 5, 6]),
            ),
        );
        // Convert working days to integers.
        $project_working_days = array_map("intval", $project_working_days);
        // Project working hours per day.
        $project_working_hours_per_day = SanitizationHelper::integer_range(
            $values["project_working_hours_per_day"] ?? 8,
            1,
            24,
            8,
        );
        // Allow calendar overrides.
        $project_allow_calendar_overrides = in_array(
            $values["project_allow_calendar_overrides"] ?? false,
            [true, 1, "1"],
            true,
        );
        // Optional frontend discoverability.
        $frontend_allow_indexing = in_array($values["frontend_allow_indexing"] ?? false, [true, 1, "1"], true);
        // Optional frontend discoverability.
        $frontend_include_in_sitemap = in_array($values["frontend_include_in_sitemap"] ?? false, [true, 1, "1"], true);
        // Optional frontend structured metadata.
        $frontend_enable_structured_metadata = in_array(
            $values["frontend_enable_structured_metadata"] ?? false,
            [true, 1, "1"],
            true,
        );
        ?>
		<?php if ($can_edit): ?>
		<form method="post" action="<?php echo esc_url(admin_url("admin-post.php")); ?>" class="projectpress-settings-form">
			<input type="hidden" name="action" value="projectpress_save_general_settings" />
			<input type="hidden" name="projectpress_tab" value="general" />
			<?php wp_nonce_field("projectpress_save_general_settings"); ?>
		<?php endif; ?>
			<table class="form-table table align-middle" role="presentation">
				<tbody>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("Identity", "projectpress"); ?></h2>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-root-name", __("ProjectPress Display Name", "projectpress"), [
           "description" => __("The name displayed for the project-management area.", "projectpress"),
           "tooltip" => __("Changing this name does not change internal plugin identifiers.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[root_name]",
           $root_name,
           ["id" => "projectpress-root-name"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-root-description", __("ProjectPress Description", "projectpress"), [
           "description" => __("An optional introduction to your project-management area.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::textarea(
           "projectpress_general[root_description]",
           $root_description,
           [
               "id" => "projectpress-root-description",
               "rows" => 3,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("Frontend and Permalinks", "projectpress"); ?></h2>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-enable-frontend", __("Frontend Interface", "projectpress"), [
           "description" => __("Make the configured frontend interface available.", "projectpress"),
           "tooltip" => __("Enabling the frontend does not make private projects public.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[enable_frontend]" value="0" />
							<?php echo FormFieldHelper::checkbox(
           "projectpress_general[enable_frontend]",
           "1",
           __("Enable the frontend interface", "projectpress"),
           [
               "id" => "projectpress-enable-frontend",
               "checked" => $enable_frontend,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-frontend-page", __("Frontend Landing Page", "projectpress"), [
           "description" => __("The WordPress page hosting the ProjectPress entry interface.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[frontend_page_id]",
           [0 => __("Select a page", "projectpress")] + $frontend_page_options,
           $frontend_page_id,
           ["id" => "projectpress-frontend-page"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-archive-title", __("Project Directory Title", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[archive_title]",
           $archive_title,
           ["id" => "projectpress-archive-title"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-archive-description",
           __("Project Directory Description", "projectpress"),
           [
               "description" => __("Optional introductory text for the frontend project directory.", "projectpress"),
           ],
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::textarea(
           "projectpress_general[archive_description]",
           $archive_description,
           [
               "id" => "projectpress-archive-description",
               "rows" => 3,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-root-slug", __("Frontend Base Path", "projectpress"), [
           "description" => __("The root URL segment for ProjectPress frontend routes.", "projectpress"),
           "tooltip" => __(
               "Changing this value can break existing links. The path must not conflict with another WordPress route.",
               "projectpress",
           ),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[root_slug]",
           $root_slug,
           ["id" => "projectpress-root-slug"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-permalink", __("Project Permalink Structure", "projectpress"), [
           "description" => __("The frontend URL pattern for individual projects.", "projectpress"),
           "tooltip" => __(
               "Use the project root and one unique project identifier. Routing must support the selected pattern.",
               "projectpress",
           ),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[permalink]",
           $permalink,
           [
               "id" => "projectpress-permalink",
               "data-permalink-field" => "permalink",
           ] + $field_attributes,
       ); ?>
							<div class="projectpress-permalink-tokens mt-2"
								aria-label="<?php echo esc_attr__("Available project permalink tokens", "projectpress"); ?>">
								<?php foreach ($token_definitions as $token => $description): ?>
									<?php echo FormFieldHelper::button($token, [
             "class" => "btn-sm btn-outline-secondary me-1 mb-1",
             "type" => "button",
             "disabled" => !$can_edit,
             "attributes" => [
                 "data-permalink-token" => $token,
                 "title" => $description,
             ],
         ]); ?>
								<?php endforeach; ?>
							</div>
							<p class="form-text">
								<?php esc_html_e(
            "Example pattern: %project_root%/%project_slug%. Workspace section paths are supplied by registered sections.",
            "projectpress",
        ); ?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-category-slug", __("Project Category Base", "projectpress"), [
           "description" => __("Used only when frontend category archives are supported.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[category_slug]",
           $category_slug,
           ["id" => "projectpress-category-slug"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-tag-slug", __("Project Tag Base", "projectpress"), [
           "description" => __("Used only when frontend tag archives are supported.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[tag_slug]",
           $tag_slug,
           ["id" => "projectpress-tag-slug"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-type-slug", __("Project Type Base", "projectpress"), [
           "description" => __("Used only when frontend project-type archives are supported.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[type_slug]",
           $type_slug,
           ["id" => "projectpress-type-slug"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("New-project Defaults", "projectpress"); ?></h2>
							<p><?php esc_html_e("These defaults apply to new projects and do not modify existing records.", "projectpress"); ?></p>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-default-status", __("Default Project Status", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_status]",
           $status_options,
           $project_default_status,
           ["id" => "projectpress-default-status"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-default-priority", __("Default Project Priority", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_priority]",
           $priority_options,
           $project_default_priority,
           ["id" => "projectpress-default-priority"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-default-visibility", __("Default Project Visibility", "projectpress"), [
           "description" => __("The initial visibility assigned to new projects.", "projectpress"),
           "tooltip" => __(
               "Public visibility can allow unauthenticated access. Team visibility requires membership-aware permission handling.",
               "projectpress",
           ),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_visibility]",
           $visibility_options,
           $project_default_visibility,
           ["id" => "projectpress-default-visibility"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-default-type", __("Default Project Type", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_type_id]",
           [0 => __("No default type", "projectpress")] + $project_type_options,
           $project_default_type_id,
           ["id" => "projectpress-default-type"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-owner-policy", __("Default Owner Policy", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_owner_policy]",
           [
               "creator" => __("Project creator", "projectpress"),
               "selected_user" => __("Selected user", "projectpress"),
           ],
           $project_default_owner_policy,
           ["id" => "projectpress-owner-policy"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-default-owner", __("Default Project Owner", "projectpress"), [
           "description" => __("Used only when the default owner policy is Selected user.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_owner_id]",
           [0 => __("Select a user", "projectpress")] + $project_owner_options,
           $project_default_owner_id,
           ["id" => "projectpress-default-owner"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-default-team", __("Default Project Team", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_team_id]",
           [0 => __("No default team", "projectpress")] + $project_team_options,
           $project_default_team_id,
           ["id" => "projectpress-default-team"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-key-generation", __("Project Key Generation", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_key_generation_mode]",
           [
               "automatic" => __("Automatic", "projectpress"),
               "automatic_with_manual_override" => __("Automatic with authorised manual entry", "projectpress"),
           ],
           $project_key_generation_mode,
           ["id" => "projectpress-key-generation"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-key-prefix", __("Automatic Project Key Prefix", "projectpress"), [
           "description" => __("An optional prefix for newly generated project keys.", "projectpress"),
           "tooltip" => __(
               "The complete generated key must fit the 32-character limit. Existing keys are not changed.",
               "projectpress",
           ),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[project_key_prefix]",
           $project_key_prefix,
           ["id" => "projectpress-key-prefix"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-slug-generation", __("Project Slug Generation", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_slug_generation]",
           [
               "from_name" => __("Generate from project name", "projectpress"),
               "from_name_with_manual_override" => __(
                   "Generate from name with authorised manual entry",
                   "projectpress",
               ),
           ],
           $project_slug_generation,
           ["id" => "projectpress-slug-generation"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("Navigation and Project Lists", "projectpress"); ?></h2>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-frontend-destination",
           __("Frontend Landing Destination", "projectpress"),
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[frontend_landing_destination]",
           $frontend_destination_options,
           $frontend_landing_destination,
           ["id" => "projectpress-frontend-destination"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-backend-destination",
           __("Backend Landing Destination", "projectpress"),
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[backend_landing_destination]",
           $backend_destination_options,
           $backend_landing_destination,
           ["id" => "projectpress-backend-destination"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-workspace-tab",
           __("Default Project Workspace Section", "projectpress"),
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_default_workspace_tab]",
           $workspace_tab_options,
           $project_default_workspace_tab,
           ["id" => "projectpress-workspace-tab"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-frontend-per-page",
           __("Frontend Projects Per Page", "projectpress"),
       ); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::input(
           "projectpress_general[frontend_projects_per_page]",
           $frontend_projects_per_page,
           [
               "id" => "projectpress-frontend-per-page",
               "type" => "number",
               "min" => 1,
               "max" => 100,
               "step" => 1,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-backend-per-page", __("Backend Projects Per Page", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::input(
           "projectpress_general[backend_projects_per_page]",
           $backend_projects_per_page,
           [
               "id" => "projectpress-backend-per-page",
               "type" => "number",
               "min" => 1,
               "max" => 100,
               "step" => 1,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-list-order-by", __("Default Project Sorting", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_list_order_by]",
           [
               "id" => __("Project ID", "projectpress"),
               "project_name" => __("Project name", "projectpress"),
               "status" => __("Status", "projectpress"),
               "priority" => __("Priority", "projectpress"),
               "start_date" => __("Start date", "projectpress"),
               "target_end_date" => __("Target end date", "projectpress"),
               "created_at" => __("Created date", "projectpress"),
               "updated_at" => __("Last updated", "projectpress"),
           ],
           $project_list_order_by,
           ["id" => "projectpress-list-order-by"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-list-order", __("Default Sort Direction", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_list_order]",
           [
               "ASC" => __("Ascending", "projectpress"),
               "DESC" => __("Descending", "projectpress"),
           ],
           $project_list_order,
           ["id" => "projectpress-list-order"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-include-archived", __("Archived Projects", "projectpress")); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[project_list_include_archived]" value="0" />
							<?php echo FormFieldHelper::checkbox(
           "projectpress_general[project_list_include_archived]",
           "1",
           __("Include archived projects in lists by default", "projectpress"),
           [
               "id" => "projectpress-include-archived",
               "checked" => $project_list_include_archived,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("Dates and Localisation", "projectpress"); ?></h2>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-date-format", __("Date Format", "projectpress"), [
           "description" => __("Leave empty to inherit the WordPress date format. Example: Y-m-d.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[project_date_format]",
           $project_date_format,
           ["id" => "projectpress-date-format"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-time-format", __("Time Format", "projectpress"), [
           "description" => __("Leave empty to inherit the WordPress time format. Example: H:i.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::text_input(
           "projectpress_general[project_time_format]",
           $project_time_format,
           ["id" => "projectpress-time-format"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-week-start", __("Week Starts On", "projectpress")); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_week_start]",
           ["inherit" => __("Inherit WordPress setting", "projectpress")] + $weekday_options,
           $project_week_start,
           ["id" => "projectpress-week-start"] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-effective-timezone", __("Effective Timezone", "projectpress"), [
           "description" => __(
               "Inherited from WordPress. Change the site timezone in WordPress General Settings.",
               "projectpress",
           ),
       ]); ?>
						</th>
						<td>
							<output id="projectpress-effective-timezone">
								<?php echo esc_html($effective_timezone); ?>
							</output>
						</td>
					</tr>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("Working Calendar", "projectpress"); ?></h2>
							<p><?php esc_html_e(
           "These options require planning-calendar integration and must not change existing deadlines or time records automatically.",
           "projectpress",
       ); ?></p>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-working-days", __("Working Days", "projectpress"), [
           "description" => __("Select the days used for working-day calculations.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::select(
           "projectpress_general[project_working_days][]",
           $weekday_options,
           $project_working_days,
           [
               "id" => "projectpress-working-days",
               "multiple" => true,
               "size" => 7,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-working-hours", __("Standard Working Hours Per Day", "projectpress"), [
           "description" => __(
               "Used for effort and capacity conversion, not automatic timesheet entries.",
               "projectpress",
           ),
       ]); ?>
						</th>
						<td>
							<?php echo FormFieldHelper::input(
           "projectpress_general[project_working_hours_per_day]",
           $project_working_hours_per_day,
           [
               "id" => "projectpress-working-hours",
               "type" => "number",
               "min" => 1,
               "max" => 24,
               "step" => 1,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-calendar-overrides",
           __("Project Calendar Overrides", "projectpress"),
       ); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[project_allow_calendar_overrides]" value="0" />
							<?php echo FormFieldHelper::checkbox(
           "projectpress_general[project_allow_calendar_overrides]",
           "1",
           __("Allow authorised project-specific calendar overrides", "projectpress"),
           [
               "id" => "projectpress-calendar-overrides",
               "checked" => $project_allow_calendar_overrides,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th colspan="2">
							<h2><?php esc_html_e("Frontend Discoverability", "projectpress"); ?></h2>
							<p>
								<?php esc_html_e(
            "These options apply only to public content and never replace project access checks.",
            "projectpress",
        ); ?>
							</p>
						</th>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-allow-indexing", __("Search-engine Indexing", "projectpress")); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[frontend_allow_indexing]" value="0" />
							<?php echo FormFieldHelper::checkbox(
           "projectpress_general[frontend_allow_indexing]",
           "1",
           __("Allow indexing of public project pages, subject to WordPress site visibility", "projectpress"),
           [
               "id" => "projectpress-allow-indexing",
               "checked" => $frontend_allow_indexing,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label("projectpress-include-sitemap", __("Project Sitemap", "projectpress"), [
           "description" => __("Requires a supported sitemap integration and permitted indexing.", "projectpress"),
       ]); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[frontend_include_in_sitemap]" value="0" />
							<?php echo FormFieldHelper::checkbox(
           "projectpress_general[frontend_include_in_sitemap]",
           "1",
           __("Include public projects in the sitemap", "projectpress"),
           [
               "id" => "projectpress-include-sitemap",
               "checked" => $frontend_include_in_sitemap,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<?php echo FormFieldHelper::label(
           "projectpress-structured-metadata",
           __("Frontend Structured Metadata", "projectpress"),
           [
               "description" => __(
                   "Requires a supported structured-metadata provider. This does not control the database schema.",
                   "projectpress",
               ),
           ],
       ); ?>
						</th>
						<td>
							<input type="hidden" name="projectpress_general[frontend_enable_structured_metadata]" value="0" />
							<?php echo FormFieldHelper::checkbox(
           "projectpress_general[frontend_enable_structured_metadata]",
           "1",
           __("Output supported structured metadata for public project pages", "projectpress"),
           [
               "id" => "projectpress-structured-metadata",
               "checked" => $frontend_enable_structured_metadata,
           ] + $field_attributes,
       ); ?>
						</td>
					</tr>
				</tbody>
			</table>
			<?php if ($can_edit): ?>
                <div class="projectpress-settings-actions d-flex justify-content-end mt-3">
                    <?php echo FormFieldHelper::button(__("Save Changes", "projectpress"), [
                        "type" => "submit",
                        "name" => "submit",
                        "class" => "btn-primary",
                    ]); ?>
                </div>
		</form>
        <?php endif; ?>
		
		<?php
    }
}
