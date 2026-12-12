<?php
/**
 * Central ProjectPress classification registry interface.
 *
 * @package ProjectPress
 * @subpackage Includes\Project\Core
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Core;

use ProjectPress\Includes\Pages\Taxonomies;

if (!defined("ABSPATH")) {
    exit();
}

final class ProjectClassificationRegistry {
    /**
     * Returns a list of all registered modules.
     *
     * @return array<string, string>
     * @since 1.0.0
     */
    public static function modules(): array {
        return [
            "project" => __("Projects", "projectpress"),
            "task" => __("Tasks", "projectpress"),
            "milestone" => __("Milestones", "projectpress"),
            "requirement" => __("Requirements", "projectpress"),
            "feature" => __("Features", "projectpress"),
            "user_story" => __("User Stories", "projectpress"),
            "story" => __("User Stories", "projectpress"),
            "content" => __("Content", "projectpress"),
            "document" => __("Documents", "projectpress"),
            "discussion" => __("Discussions", "projectpress"),
            "note" => __("Notes", "projectpress"),
            "risk" => __("Risks", "projectpress"),
            "issue" => __("Issues", "projectpress"),
            "dependency" => __("Dependencies", "projectpress"),
            "decision" => __("Decision Logs", "projectpress"),
            "governance" => __("Governance", "projectpress"),
            "bug" => __("Bugs", "projectpress"),
            "test_case" => __("Test Cases", "projectpress"),
            "test_cycle" => __("Test Cycles", "projectpress"),
            "quality" => __("Quality", "projectpress"),
            "sprint" => __("Sprints", "projectpress"),
            "release" => __("Releases", "projectpress"),
            "deployment" => __("Deployments", "projectpress"),
            "environment" => __("Environments", "projectpress"),
            "delivery" => __("Delivery", "projectpress"),
            "quote" => __("Quotes", "projectpress"),
            "invoice" => __("Invoices", "projectpress"),
            "payment" => __("Payments", "projectpress"),
            "expense" => __("Expenses", "projectpress"),
            "budget" => __("Budgets", "projectpress"),
            "financial" => __("Financial", "projectpress"),
            "component" => __("Components", "projectpress"),
            "package" => __("Packages", "projectpress"),
            "asset" => __("Assets", "projectpress"),
            "license" => __("Licences", "projectpress"),
            "provenance" => __("Provenance", "projectpress"),
            "sbom" => __("SBOM", "projectpress"),
            "composition" => __("Composition", "projectpress"),
        ];
    }
    /**
     * Returns all registered taxonomies.
     *
     * @return array<string, array>
     * @since 1.0.0
     */
    public static function taxonomies(): array {
        return Taxonomies::definitions();
    }
    /**
     * Returns all taxonomy keys.
     *
     * @return array<int, string>
     * @since 1.0.0
     */
    public static function taxonomy_keys(): array {
        return array_keys(self::taxonomies());
    }
    /**
     * Returns all tab groups.
     *
     * @return array<string, array>
     * @since 1.0.0
     */
    public static function tab_groups(): array {
        $groups = [];
        foreach (self::taxonomies() as $taxonomy => $definition) {
            if (!($definition["show_in_labels"] ?? true)) {
                continue;
            }
            $groups[$definition["group"]][$taxonomy] = $definition["label"];
        }
        return $groups;
    }
    /**
     * Returns the definition for a specific taxonomy.
     *
     * @param string $taxonomy The taxonomy key.
     * @return array|null The taxonomy definition or null if not found.
     * @since 1.0.0
     */
    public static function get(string $taxonomy): ?array {
        $taxonomies = self::taxonomies();
        return $taxonomies[$taxonomy] ?? null;
    }
    /**
     * Checks if a module is available in the given list of available modules.
     *
     * @param string $module The module key.
     * @param array $available The list of available modules.
     * @return bool True if the module is available, false otherwise.
     * @since 1.0.0
     */
    public static function is_available(string $module, array $available): bool {
        $available = array_map("sanitize_key", $available);
        return in_array(sanitize_key($module), $available, true);
    }

    /**
     * Returns the available choices for a given taxonomy and module.
     *
     * @param string $taxonomy The taxonomy key.
     * @param string $module The module key.
     * @return array<string, string> The available choices.
     * @since 1.0.0
     */
    public static function choices(string $taxonomy, string $module = ""): array {
        if (!function_exists("get_terms")) {
            return [];
        }
        $terms = get_terms([
            "taxonomy" => $taxonomy,
            "hide_empty" => false,
            "orderby" => "meta_value_num",
            "meta_key" => "_pp_sort_order",
            "order" => "ASC",
        ]);
        $choices = [];
        foreach (is_wp_error($terms) ? [] : $terms as $term) {
            $enabled = get_term_meta($term->term_id, "_pp_enabled", true);
            if ("" !== (string) $enabled && !in_array($enabled, [true, 1, "1"], true)) {
                continue;
            }
            $available = (array) get_term_meta($term->term_id, "_pp_available", true);
            if ("" !== $module && !self::is_available($module, $available)) {
                continue;
            }
            $choices[$term->slug] = $term->name;
        }
        return $choices;
    }
}
