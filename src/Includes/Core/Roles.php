<?php
/**
 * Role registration for ProjectPress.
 *
 * @package ProjectPress\Includes\Core
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Core;

use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

final class Roles {
    /**
     * ProjectPress admin role identifier.
     *
     * @since 1.0.0
     */
    public const ADMIN_ROLE = "pp-projectpress-admin";

    /**
     * Project manager role identifier.
     *
     * @since 1.0.0
     */
    public const MANAGER_ROLE = "pp-project-manager";

    /**
     * Project team leader role identifier.
     *
     * @since 1.0.0
     */
    public const TEAM_LEADER_ROLE = "pp-project-team-leader";

    /**
     * Project contributor role identifier.
     *
     * @since 1.0.0
     */
    public const CONTRIBUTOR_ROLE = "pp-project-contributor";
    /**
     * Install the default ProjectPress roles.
     *
     * @since 1.0.0
     */
    public static function install(): void {
        if (!function_exists("add_role") || !function_exists("get_role")) {
            return;
        }
        self::projectpress_admin_role();
        self::project_manager_role();
        self::project_team_leader_role();
        self::project_contributor_role();
    }
    /**
     * Get the core grants managed on the global Access page.
     *
     * @return array<string, array>
     * @since 1.0.0
     */
    public static function settings_capabilities(): array {
        $keys = [
            "projectpress_admin_view",
            "projectpress_dashboard_view",
            "projectpress_projects_view",
            "projectpress_projects_create",
            "projectpress_projects_edit",
            "projectpress_projects_edit_others",
            "projectpress_projects_delete",
            "projectpress_projects_taxonomies",
            "projectpress_teams_view",
            "projectpress_teams_manage",
            "projectpress_fields_view",
            "projectpress_fields_manage",
        ];
        foreach (
            [
                "general",
                "projects",
                "work",
                "finance",
                "layout",
                "access",
                "notifications",
                "activity",
                "content",
                "reporting",
                "api",
            ]
            as $group
        ) {
            $keys[] = "projectpress_settings_" . $group . "_view";
            $keys[] = "projectpress_settings_" . $group . "_edit";
        }
        return array_intersect_key(Capabilities::definitions(), array_flip($keys));
    }
    /**
     * Update the authoritative WordPress role option in a single write.
     *
     * @param mixed $input Capability to selected-role mapping.
     * @return true|WP_Error
     * @since 1.0.0
     */
    public static function save_settings_grants($input): WP_Error|true {
        if (!current_user_can("manage_options")) {
            return new WP_Error(
                "projectpress_grants_forbidden",
                __("You cannot change global role grants.", "projectpress"),
            );
        }
        if (!is_array($input)) {
            return new WP_Error("projectpress_grants_invalid", __("Role grants must be an array.", "projectpress"));
        }
        $registry = wp_roles();
        $roles = $registry->roles;
        $capabilities = self::settings_capabilities();
        if (array_diff_key($input, $capabilities)) {
            return new WP_Error(
                "projectpress_grants_invalid",
                __("An unsupported capability was submitted.", "projectpress"),
            );
        }
        foreach ($capabilities as $capability => $definition) {
            $selected = $input[$capability] ?? [];
            if (!is_array($selected)) {
                return new WP_Error(
                    "projectpress_grants_invalid",
                    __("Selected roles must be an array.", "projectpress"),
                );
            }
            foreach ($selected as $role) {
                if (!is_string($role) || !isset($roles[$role])) {
                    return new WP_Error(
                        "projectpress_grants_invalid",
                        __("An unknown WordPress role was submitted.", "projectpress"),
                    );
                }
            }
            foreach ($roles as $role => &$data) {
                if ("administrator" === $role || !empty($data["capabilities"]["manage_options"])) {
                    continue;
                }
                if (in_array($role, $selected, true)) {
                    $data["capabilities"][$capability] = true;
                } else {
                    unset($data["capabilities"][$capability]);
                }
            }
            unset($data);
        }
        if ($roles !== $registry->roles && !update_option($registry->role_key, $roles)) {
            return new WP_Error(
                "projectpress_grants_save_failed",
                __("WordPress role grants could not be saved.", "projectpress"),
            );
        }
        $registry->for_site();
        return true;
    }
    /**
     * Create or populate a ProjectPress role.
     *
     * @param string $role_name Role identifier.
     * @param string $display_name Translated role display name.
     * @param array<string, bool> $capabilities Role capabilities.
     * @return void
     * @since 1.0.0
     */
    private static function sync_role(string $role_name, string $display_name, array $capabilities): void {
        if (!get_role($role_name)) {
            add_role($role_name, $display_name, $capabilities);
            return;
        }
        $role = get_role($role_name);
        foreach ($capabilities as $capability => $granted) {
            if ($granted && !$role->has_cap($capability)) {
                $role->add_cap($capability);
            }
        }
    }
    /**
     * Get the ProjectPress admin role identifier.
     *
     * @since 1.0.0
     */
    public static function projectpress_admin_role(): string {
        $capabilities = array_fill_keys(array_keys(Capabilities::definitions()), true);
        $capabilities["read"] = true;
        self::sync_role(self::ADMIN_ROLE, __("ProjectPress Admin", "projectpress"), $capabilities);
        return self::ADMIN_ROLE;
    }
    /**
     * Get the project manager role identifier.
     *
     * @since 1.0.0
     */
    public static function project_manager_role(): string {
        $capabilities = [
            "read" => true,
            "projectpress_admin_view" => true,
            "projectpress_dashboard_view" => true,
            "projectpress_projects_view" => true,
            "projectpress_projects_create" => true,
            "projectpress_projects_edit" => true,
            "projectpress_projects_edit_others" => true,
            "projectpress_projects_delete" => true,
            "projectpress_projects_taxonomies" => true,
            "projectpress_teams_view" => true,
            "projectpress_teams_manage" => true,
            "projectpress_fields_view" => true,
            "projectpress_fields_manage" => true,
            "projectpress_settings_general_view" => true,
            "projectpress_settings_projects_view" => true,
            "projectpress_settings_work_view" => true,
            "projectpress_settings_content_view" => true,
            "projectpress_settings_reporting_view" => true,
            "projectpress_settings_layout_view" => true,
            "projectpress_settings_notifications_view" => true,
            "projectpress_settings_activity_view" => true,
            "projectpress_tools_general" => true,
            "projectpress_tools_import" => true,
            "projectpress_tools_export" => true,
        ];
        self::sync_role(self::MANAGER_ROLE, __("Project Manager", "projectpress"), $capabilities);
        return self::MANAGER_ROLE;
    }
    /**
     * Get the project team leader role identifier.
     *
     * @since 1.0.0
     */
    public static function project_team_leader_role(): string {
        $capabilities = [
            "read" => true,
            "projectpress_admin_view" => true,
            "projectpress_dashboard_view" => true,
            "projectpress_projects_view" => true,
            "projectpress_projects_edit" => true,
            "projectpress_projects_taxonomies" => true,
            "projectpress_teams_view" => true,
            "projectpress_teams_manage" => true,
            "projectpress_fields_view" => true,
            "projectpress_settings_work_view" => true,
            "projectpress_settings_content_view" => true,
            "projectpress_settings_reporting_view" => true,
        ];
        self::sync_role(self::TEAM_LEADER_ROLE, __("Team Leader", "projectpress"), $capabilities);
        return self::TEAM_LEADER_ROLE;
    }
    /**
     * Get the project contributor role identifier.
     *
     * @since 1.0.0
     */
    public static function project_contributor_role(): string {
        $capabilities = [
            "read" => true,
            "projectpress_admin_view" => true,
            "projectpress_dashboard_view" => true,
            "projectpress_projects_view" => true,
            "projectpress_projects_create" => true,
            "projectpress_projects_edit" => true,
            "projectpress_teams_view" => true,
            "projectpress_settings_work_view" => true,
        ];
        self::sync_role(self::CONTRIBUTOR_ROLE, __("Project Contributor", "projectpress"), $capabilities);
        return self::CONTRIBUTOR_ROLE;
    }
}
