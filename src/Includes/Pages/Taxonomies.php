<?php
/**
 * ProjectPress taxonomy definitions.
 *
 * @since 1.0.0
 */
namespace ProjectPress\Includes\Pages;

use ProjectPress\Includes\Core\Taxonomy;

if (!defined("ABSPATH")) {
    exit();
}

final class Taxonomies {
    public static function definitions(): array {
        $project_modules = ["project"];
        $content_modules = ["content", "document", "discussion", "note"];

        $definitions = [
            "pp_status" => self::definition("Statuses", "status", [
                "project",
                "task",
                "milestone",
                "requirement",
                "feature",
                "story",
                "risk",
                "issue",
                "dependency",
                "decision",
                "bug",
                "test_case",
                "test_cycle",
                "sprint",
                "release",
                "deployment",
                "environment",
                "quote",
                "invoice",
                "payment",
                "expense",
                "license",
                "composition",
                "sbom",
            ]),
            "pp_priority" => self::definition("Priorities", "priority", [
                "project",
                "task",
                "requirement",
                "risk",
                "issue",
                "bug",
                "test_case",
            ]),
            "pp_project_category" => self::definition("Project Categories", "project", $project_modules, true),
            "pp_project_tag" => self::definition("Project Tags", "project", $project_modules),
            "pp_project_label" => self::definition("Project Labels", "project", $project_modules),
            "pp_project_visibility" => self::definition("Project Visibility", "project", $project_modules),
            "pp_content_category" => self::definition("Content Categories", "content", $content_modules, true, ["pp_note", "pp_document", "pp_update", "pp_discussion"]),
            "pp_content_tag" => self::definition("Content Tags", "content", $content_modules, false, ["pp_note", "pp_document", "pp_update", "pp_discussion"]),
        ];

        $parent_types = [
            "pp_project_type" => ["Project Types", "project", $project_modules, true, []],
            "pp_document_type" => ["Document Types", "content", ["document"], true, ["pp_document"]],
            "pp_issue_type" => ["Issue Types", "governance", ["issue"], false, []],
            "pp_dependency_type" => ["Dependency Types", "governance", ["dependency"], false, []],
            "pp_decision_type" => ["Decision Types", "governance", ["decision"], false, []],
            "pp_bug_type" => ["Bug Types", "quality", ["bug"], false, []],
            "pp_bug_severity" => ["Bug Severities", "quality", ["bug"], false, []],
            "pp_test_case_type" => ["Test Case Types", "quality", ["test_case"], false, []],
            "pp_test_environment" => ["Test Environments", "quality", ["environment"], false, []],
            "pp_sprint_type" => ["Sprint Types", "delivery", ["sprint"], false, []],
            "pp_release_type" => ["Release Types", "delivery", ["release"], false, []],
            "pp_deployment_type" => ["Deployment Types", "delivery", ["deployment"], false, []],
            "pp_environment_type" => ["Environment Types", "delivery", ["environment"], false, []],
            "pp_invoice_type" => ["Invoice Types", "financial", ["invoice"], false, []],
            "pp_expense_type" => ["Expense Types", "financial", ["expense"], false, []],
            "pp_component_type" => ["Component Types", "composition", ["component"], false, []],
            "pp_package_type" => ["Package Types", "composition", ["package"], false, []],
            "pp_asset_type" => ["Asset Types", "composition", ["asset"], false, []],
            "pp_license_type" => ["Licence Types", "composition", ["license"], false, []],
            "pp_provenance_type" => ["Provenance Types", "composition", ["provenance"], false, []],
            "pp_relationship_type" => ["Relationship Types", "composition", ["composition"], false, []],
            "pp_supplier_type" => ["Supplier Types", "composition", ["composition"], false, []],
        ];

        foreach ($parent_types as $taxonomy => [$label, $group, $modules, $hierarchical, $post_types]) {
            $definitions[$taxonomy] = self::definition($label, $group, $modules, $hierarchical, $post_types);
            $definitions[$taxonomy]["show_in_labels"] = false;
        }

        $definitions["pp_status"]["show_in_labels"] = true;
        $definitions["pp_priority"]["show_in_labels"] = true;

        $parent_types = [
            "pp_project_type" => ["Project Types", "project", $project_modules, true, []],
            "pp_document_type" => ["Document Types", "content", ["document"], true, ["pp_document"]],
            "pp_issue_type" => ["Issue Types", "governance", ["issue"], false, []],
            "pp_dependency_type" => ["Dependency Types", "governance", ["dependency"], false, []],
            "pp_decision_type" => ["Decision Types", "governance", ["decision"], false, []],
            "pp_bug_type" => ["Bug Types", "quality", ["bug"], false, []],
            "pp_bug_severity" => ["Bug Severities", "quality", ["bug"], false, []],
            "pp_test_case_type" => ["Test Case Types", "quality", ["test_case"], false, []],
            "pp_test_environment" => ["Test Environments", "quality", ["environment"], false, []],
            "pp_sprint_type" => ["Sprint Types", "delivery", ["sprint"], false, []],
            "pp_release_type" => ["Release Types", "delivery", ["release"], false, []],
            "pp_deployment_type" => ["Deployment Types", "delivery", ["deployment"], false, []],
            "pp_environment_type" => ["Environment Types", "delivery", ["environment"], false, []],
            "pp_invoice_type" => ["Invoice Types", "financial", ["invoice"], false, []],
            "pp_expense_type" => ["Expense Types", "financial", ["expense"], false, []],
            "pp_component_type" => ["Component Types", "composition", ["component"], false, []],
            "pp_package_type" => ["Package Types", "composition", ["package"], false, []],
            "pp_asset_type" => ["Asset Types", "composition", ["asset"], false, []],
            "pp_license_type" => ["Licence Types", "composition", ["license"], false, []],
            "pp_provenance_type" => ["Provenance Types", "composition", ["provenance"], false, []],
            "pp_relationship_type" => ["Relationship Types", "composition", ["composition"], false, []],
            "pp_supplier_type" => ["Supplier Types", "composition", ["composition"], false, []],
        ];

        foreach ($parent_types as $taxonomy => [$label, $group, $modules, $hierarchical, $post_types]) {
            $definitions[$taxonomy] = self::definition($label, $group, $modules, $hierarchical, $post_types);
            $definitions[$taxonomy]["show_in_labels"] = false;
        }

        $definitions["pp_status"]["show_in_labels"] = true;
        $definitions["pp_priority"]["show_in_labels"] = true;

        return $definitions;
    }

    private static function definition(string $label, string $group, array $modules, bool $hierarchical = false, array $post_types = []): array {
        return [
            "label" => __($label, "projectpress"),
            "group" => $group,
            "modules" => $modules,
            "hierarchical" => $hierarchical,
            "post_types" => $post_types,
            "show_in_labels" => true,
        ];
    }

    public static function register(): void {
        foreach (self::definitions() as $taxonomy => $definition) {
            self::create(
                $taxonomy,
                (string) $definition["label"],
                (bool) $definition["hierarchical"],
                (array) $definition["post_types"],
            );
        }
    }

    private static function create(string $taxonomy, string $label, bool $hierarchical, array $post_types = []): bool {
        $created = true;
        if (!taxonomy_exists($taxonomy)) {
            $created = Taxonomy::create($taxonomy, [
                "label" => $label,
                "post_type" => $post_types,
                "hierarchical" => $hierarchical,
                "public" => false,
                "show_ui" => false,
                "show_in_menu" => false,
                "show_admin_column" => false,
                "show_in_rest" => true,
                "rewrite" => false,
                "meta" => self::taxonomy_meta_fields(),
            ]);
        }
        foreach (self::taxonomy_meta_fields() as $meta_key => $meta_config) {
            register_term_meta($taxonomy, $meta_key, $meta_config);
        }
        return $created;
    }

    private static function taxonomy_meta_fields(): array {
        return [
            "_pp_colour" => [
                "type" => "string",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "sanitize_hex_color",
            ],
            "_pp_icon" => [
                "type" => "string",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "sanitize_key",
            ],
            "_pp_sort_order" => [
                "type" => "integer",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "absint",
            ],
            "_pp_enabled" => [
                "type" => "boolean",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "rest_sanitize_boolean",
            ],
            "_pp_available" => [
                "type" => "array",
                "single" => true,
                "show_in_rest" => true,
                "sanitize_callback" => "rest_sanitize_array",
            ],
        ];
    }
}
