<?php
/**
 * ProjectPress capability registry.
 *
 * @package ProjectPress
 * @subpackage Includes\Core
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Core;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Define and install ProjectPress capabilities.
 *
 * @since 1.0.0
 */
class Capabilities {
    /**
     * Holds the registered capability definitions.
     *
     * @var array
     * @since 1.0.0
     */
    private static array $extensions = [];
    /**
     * Capability Definitions
     *
     * @var array
     * @since 1.0.0
     */
    public static function definitions(): array {
        $definitions = [
            "projectpress_admin_view" => self::definition(
                "ProjectPress Administration",
                "View ProjectPress Administration",
                "Allows access to ProjectPress administration pages.",
            ),
            "projectpress_dashboard_view" => self::definition(
                "ProjectPress Administration",
                "View ProjectPress Dashboard",
                "Allows viewing the ProjectPress dashboard.",
            ),
            "projectpress_projects_view" => self::definition(
                "Project Management",
                "View Projects",
                "Allows viewing projects available to the user.",
            ),
            "projectpress_projects_create" => self::definition(
                "Project Management",
                "Create Projects",
                "Allows creating ProjectPress projects.",
            ),
            "projectpress_projects_edit" => self::definition(
                "Project Management",
                "Edit Projects",
                "Allows editing ProjectPress projects permitted by project access rules.",
            ),
            "projectpress_projects_edit_others" => self::definition(
                "Project Management",
                "Edit Other Projects",
                "Allows editing projects owned by other users where project access rules permit.",
            ),
            "projectpress_projects_delete" => self::definition(
                "Project Management",
                "Delete Projects",
                "Allows permanently deleting projects where project access rules permit.",
            ),
            "projectpress_clients_view" => self::definition(
                "Client Management",
                "View Clients",
                "Allows viewing ProjectPress clients.",
            ),
            "projectpress_projects_taxonomies" => self::definition(
                "Project Management",
                "Manage Project Classifications",
                "Allows managing project types, categories, tags and labels.",
            ),
            "projectpress_teams_view" => self::definition(
                "Project Teams",
                "View Teams",
                "Allows viewing ProjectPress teams.",
            ),
            "projectpress_teams_manage" => self::definition(
                "Project Teams",
                "Manage Teams",
                "Allows creating and managing ProjectPress teams, membership and project assignments.",
            ),
            "projectpress_fields_view" => self::definition(
                "Project Fields",
                "View Global Fields",
                "Allows viewing global ProjectPress field definitions.",
            ),
            "projectpress_fields_manage" => self::definition(
                "Project Fields",
                "Manage Global Fields",
                "Allows creating and managing global ProjectPress field definitions.",
            ),
            "projectpress_settings_general_view" => self::definition(
                "ProjectPress Settings",
                "View General Settings",
                "Allows viewing general ProjectPress settings.",
            ),
            "projectpress_settings_general_edit" => self::definition(
                "ProjectPress Settings",
                "Edit General Settings",
                "Allows editing general ProjectPress settings.",
            ),
            "projectpress_settings_projects_view" => self::definition(
                "ProjectPress Settings",
                "View Project Defaults",
                "Allows viewing ProjectPress project default settings.",
            ),
            "projectpress_settings_projects_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Project Defaults",
                "Allows editing ProjectPress project default settings.",
            ),
            "projectpress_settings_work_view" => self::definition(
                "ProjectPress Settings",
                "View Work Defaults",
                "Allows viewing ProjectPress work default settings.",
            ),
            "projectpress_settings_work_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Work Defaults",
                "Allows editing ProjectPress work default settings.",
            ),
            "projectpress_settings_finance_view" => self::definition(
                "ProjectPress Settings",
                "View Finance Settings",
                "Allows viewing ProjectPress finance settings.",
            ),
            "projectpress_settings_finance_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Finance Settings",
                "Allows editing ProjectPress finance settings.",
            ),
            "projectpress_settings_content_view" => self::definition(
                "ProjectPress Settings",
                "View Content Settings",
                "Allows viewing ProjectPress content and attachment settings.",
            ),
            "projectpress_settings_content_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Content Settings",
                "Allows editing ProjectPress content and attachment settings.",
            ),
            "projectpress_settings_reporting_view" => self::definition(
                "ProjectPress Settings",
                "View Reporting Settings",
                "Allows viewing ProjectPress reporting settings.",
            ),
            "projectpress_settings_reporting_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Reporting Settings",
                "Allows editing ProjectPress reporting settings.",
            ),
            "projectpress_settings_api_view" => self::definition(
                "ProjectPress Settings",
                "View API Settings",
                "Allows viewing ProjectPress API settings.",
            ),
            "projectpress_settings_api_edit" => self::definition(
                "ProjectPress Settings",
                "Edit API Settings",
                "Allows editing ProjectPress API settings.",
            ),
            "projectpress_settings_data_view" => self::definition(
                "ProjectPress Settings",
                "View Data Settings",
                "Allows viewing ProjectPress data and retention information.",
            ),
            "projectpress_settings_data_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Data Settings",
                "Allows managing ProjectPress data and retention settings.",
            ),
            "projectpress_settings_layout_view" => self::definition(
                "ProjectPress Settings",
                "View Layout Settings",
                "Allows viewing ProjectPress layout settings.",
            ),
            "projectpress_settings_layout_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Layout Settings",
                "Allows editing ProjectPress layout settings.",
            ),
            "projectpress_settings_access_view" => self::definition(
                "ProjectPress Settings",
                "View Access Controls",
                "Allows viewing ProjectPress access controls.",
            ),
            "projectpress_settings_access_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Access Controls",
                "Allows editing ProjectPress access controls.",
            ),
            "projectpress_settings_notifications_view" => self::definition(
                "ProjectPress Settings",
                "View Notification Settings",
                "Allows viewing ProjectPress notification settings.",
            ),
            "projectpress_settings_notifications_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Notification Settings",
                "Allows editing ProjectPress notification settings.",
            ),
            "projectpress_settings_activity_view" => self::definition(
                "ProjectPress Settings",
                "View Activity Settings",
                "Allows viewing ProjectPress activity settings.",
            ),
            "projectpress_settings_activity_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Activity Settings",
                "Allows editing ProjectPress activity settings.",
            ),
            "projectpress_settings_tools_view" => self::definition(
                "ProjectPress Settings",
                "View Tools Settings",
                "Allows viewing ProjectPress diagnostic settings.",
            ),
            "projectpress_settings_tools_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Tools Settings",
                "Allows editing ProjectPress diagnostic settings.",
            ),
            "projectpress_settings_plugins_view" => self::definition(
                "ProjectPress Settings",
                "View Plugin Settings",
                "Allows viewing ProjectPress plugin settings.",
            ),
            "projectpress_settings_plugins_int_view" => self::definition(
                "ProjectPress Settings",
                "View Internal Plugin Settings",
                "Allows viewing internal plugin settings.",
            ),
            "projectpress_settings_plugins_int_edit" => self::definition(
                "ProjectPress Settings",
                "Edit Internal Plugin Settings",
                "Allows editing internal plugin settings.",
            ),
            "projectpress_settings_plugins_ext_view" => self::definition(
                "ProjectPress Settings",
                "View External Plugin Settings",
                "Allows viewing external plugin settings.",
            ),
            "projectpress_settings_plugins_ext_edit" => self::definition(
                "ProjectPress Settings",
                "Edit External Plugin Settings",
                "Allows editing external plugin settings.",
            ),
            "projectpress_tools_general" => self::definition(
                "ProjectPress Tools",
                "View General Tools",
                "Allows viewing general ProjectPress tools.",
            ),
            "projectpress_tools_import" => self::definition(
                "ProjectPress Tools",
                "Import ProjectPress Data",
                "Allows importing ProjectPress data.",
            ),
            "projectpress_tools_export" => self::definition(
                "ProjectPress Tools",
                "Export ProjectPress Data",
                "Allows exporting ProjectPress data.",
            ),
            "projectpress_tools_debug" => self::definition(
                "ProjectPress Tools",
                "View Debug Tools",
                "Allows using ProjectPress diagnostics.",
            ),
            "projectpress_tools_reset" => self::definition(
                "ProjectPress Tools",
                "Reset ProjectPress Data",
                "Allows resetting ProjectPress data.",
            ),
        ];
        foreach (
            [
                "work" => __("Work & Planning", "projectpress"),
                "content" => __("Files & Content", "projectpress"),
                "reporting" => __("Reporting", "projectpress"),
                "api" => __("REST API", "projectpress"),
                "data" => __("Data & Retention", "projectpress"),
            ]
            as $group => $label
        ) {
            $definitions["projectpress_settings_" . $group . "_view"] = self::definition(
                "ProjectPress Settings",
                sprintf(__("View %s Settings", "projectpress"), $label),
                sprintf(__("Allows viewing global %s settings.", "projectpress"), $label),
            );
            if ("data" !== $group) {
                $definitions["projectpress_settings_" . $group . "_edit"] = self::definition(
                    "ProjectPress Settings",
                    sprintf(__("Edit %s Settings", "projectpress"), $label),
                    sprintf(__("Allows editing global %s settings.", "projectpress"), $label),
                );
            }
        }
        return array_merge($definitions, self::$extensions);
    }
    /**
     * Helper method to create a capability definition.
     *
     * @param string $group The group this capability belongs to.
     * @param string $label The human-readable label for the capability.
     * @param string $description A description of what the capability allows.
     * @return array The capability definition array.
     * @since 1.0.0
     */
    private static function definition(string $group, string $label, string $description): array {
        return [
            "group" => $group,
            "label" => __($label, "projectpress"),
            "description" => __($description, "projectpress"),
        ];
    }
    /**
     * Extend the capability definitions with additional definitions.
     *
     * @param array $definitions The additional capability definitions to merge.
     * @return void
     * @since 1.0.0
     */
    public static function extend(array $definitions): void {
        self::$extensions = array_merge(self::$extensions, $definitions);
        self::install();
    }
    /**
     * Install the capabilities for the administrator role.
     *
     * @return void
     * @since 1.0.0
     */
    public static function install(): void {
        $administrator = get_role("administrator");
        if (!$administrator) {
            return;
        }
        foreach (array_keys(self::definitions()) as $capability) {
            if (!$administrator->has_cap($capability)) {
                $administrator->add_cap($capability);
            }
        }
    }
}
