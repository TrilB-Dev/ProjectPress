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
    /** @return array<string, array> Core grants managed on the global Access page. */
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
                "tools",
                "content",
                "reporting",
                "api",
                "data",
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
     */
    public static function save_settings_grants($input) {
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
    /** Project manager role identifier. */
    public const MANAGER_ROLE = "projectpress_manager";

    /** Project contributor role identifier. */
    public const CONTRIBUTOR_ROLE = "projectpress_contributor";

    /** Install the default ProjectPress roles. */
    public static function install(): void {
        if (!function_exists("add_role") || !function_exists("get_role")) {
            return;
        }

        self::manager_role();
        self::contributor_role();
    }

    /** Get the project manager role identifier. */
    public static function manager_role(): string {
        if (!get_role(self::MANAGER_ROLE)) {
            add_role(self::MANAGER_ROLE, __("Project Manager", "projectpress"), [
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
            ]);
        }

        return self::MANAGER_ROLE;
    }

    /** Get the project contributor role identifier. */
    public static function contributor_role(): string {
        if (!get_role(self::CONTRIBUTOR_ROLE)) {
            add_role(self::CONTRIBUTOR_ROLE, __("Project Contributor", "projectpress"), [
                "read" => true,
                "projectpress_admin_view" => true,
                "projectpress_dashboard_view" => true,
                "projectpress_projects_view" => true,
                "projectpress_projects_create" => true,
                "projectpress_projects_edit" => true,
                "projectpress_teams_view" => true,
            ]);
        }

        return self::CONTRIBUTOR_ROLE;
    }
}
