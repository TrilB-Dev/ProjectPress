<?php
/**
 * Project taxonomy classification repository.
 *
 * @package ProjectPress
 * @subpackage ProjectPress\Includes\Project\Core
 * @since 1.0.0
 */

namespace ProjectPress\Includes\Project\Core;

use ProjectPress\Includes\Core\WP\Database;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Reads and mutates allowed project classifications.
 *
 * @since 1.0.0
 */
final class ProjectClassificationRepository {
    /**
     * Taxonomies that provide project status, priority, and visibility choices.
     *
     * @var array<string>
     * @since 1.0.0
     */
    private const PROJECT_VALUE_TAXONOMIES = ["pp_status", "pp_priority", "pp_project_visibility"];
    /**
     * Get enabled project type choices.
     *
     * @return array<int,string>
     * @since 1.0.0
     */
    public static function type_choices(): array {
        return self::term_choices("pp_project_type");
    }
    /**
     * Get enabled project status choices.
     *
     * @return array<int,string>
     * @since 1.0.0
     */
    public static function status_choices(): array {
        return self::term_choices("pp_status");
    }
    /**
     * Get enabled project priority choices.
     *
     * @return array<int,string>
     * @since 1.0.0
     */
    public static function priority_choices(): array {
        return self::term_choices("pp_priority");
    }
    /**
     * Get enabled project visibility choices.
     *
     * @return array<int,string>
     * @since 1.0.0
     */
    public static function visibility_choices(): array {
        return self::term_choices("pp_project_visibility");
    }
    /**
     * Get enabled module choices for a given taxonomy.
     *
     * @param string $taxonomy Taxonomy name.
     * @param string $module Module key.
     * @return array<string,string>
     * @since 1.0.0
     */
    public static function module_choices(string $taxonomy, string $module = ""): array {
        return ProjectClassificationRegistry::choices($taxonomy, $module);
    }
    /**
     * Check if a module is available for a given term.
     *
     * @param int $term_id Term ID.
     * @param string $module Module key.
     * @return bool True if the module is available, false otherwise.
     * @since 1.0.0
     */
    public static function is_available(int $term_id, string $module): bool {
        $available = (array) get_term_meta($term_id, "_pp_available", true);
        return empty($available) || ProjectClassificationRegistry::is_available($module, $available);
    }
    /**
     * Get enabled term choices for a given taxonomy.
     *
     * @param string $taxonomy Taxonomy name.
     * @return array<int,string>
     * @since 1.0.0
     */
    private static function term_choices(string $taxonomy): array {
        if (!function_exists("get_terms")) {
            return [];
        }
        $terms = get_terms([
            "taxonomy" => $taxonomy,
            "hide_empty" => false,
            "orderby" => "name",
            "order" => "ASC",
        ]);
        $choices = [];
        foreach (is_wp_error($terms) ? [] : $terms as $term) {
            $enabled = function_exists("get_term_meta") ? get_term_meta($term->term_id, "_pp_enabled", true) : "";
            if ("" !== (string) $enabled && !in_array($enabled, [true, 1, "1"], true)) {
                continue;
            }
            $choices[(int) $term->term_id] = $term->name;
        }
        return $choices;
    }

    /**
     * Get enabled term choices for a project value taxonomy.
     *
     * @param string $taxonomy Taxonomy name.
     * @return array<string,string>
     * @since 1.0.0
     */
    public static function value_choices(string $taxonomy, string $module = ""): array {
        if (!in_array($taxonomy, ProjectClassificationRegistry::taxonomy_keys(), true)) {
            return [];
        }
        return ProjectClassificationRegistry::choices($taxonomy, $module);
    }

    /**
     * Get the slugs available in a project value taxonomy.
     *
     * @param string $taxonomy Taxonomy name.
     * @return array<int,string>
     */
    public static function value_slugs(string $taxonomy): array {
        return array_keys(self::value_choices($taxonomy));
    }

    /**
     * Resolve a configured project value against installed taxonomy terms.
     *
     * @param string $taxonomy Taxonomy name.
     * @param string $configured Configured slug.
     * @param string $fallback Fallback slug.
     * @return string
     */
    public static function value_default(string $taxonomy, string $configured, string $fallback): string {
        $choices = self::value_choices($taxonomy);
        if (empty($choices)) {
            return "" !== $configured ? $configured : $fallback;
        }
        if ("" !== $configured && array_key_exists($configured, $choices)) {
            return $configured;
        }
        if (array_key_exists($fallback, $choices)) {
            return $fallback;
        }
        return "";
    }
    /**
     * Allowed project taxonomies.
     *
     * @return array
     * @since 1.0.0
     */
    public static function allowed_taxonomies(): array {
        return ProjectClassificationRegistry::taxonomy_keys();
    }

    /**
     * terms.
     *
     * @param string $taxonomy taxonomy parameter.
     * @return array terms result.
     * @since 1.0.0
     */
    public function terms(string $taxonomy): array {
        if (!in_array($taxonomy, self::allowed_taxonomies(), true)) {
            return [];
        }
        $terms = get_terms([
            "taxonomy" => $taxonomy,
            "hide_empty" => false,
            "meta_key" => "_pp_sort_order",
            "orderby" => "meta_value_num",
            "order" => "ASC",
        ]);
        return is_wp_error($terms) ? [] : $terms;
    }

    /**
     * assigned_term_ids.
     *
     * @param int $project_id project ID parameter.
     * @param string $taxonomy taxonomy parameter.
     * @return array assigned term IDs result.
     * @since 1.0.0
     */
    public function assigned_term_ids(int $project_id, string $taxonomy): array {
        if ($project_id < 1 || !in_array($taxonomy, self::allowed_taxonomies(), true)) {
            return [];
        }
        global $wpdb;
        $rows = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT term_id FROM " .
                    Database::table_name("project_term_relationships") .
                    " WHERE project_id = %d AND taxonomy = %s",
                $project_id,
                $taxonomy,
            ),
        );
        return array_values(array_unique(array_map("absint", (array) $rows)));
    }

    /**
     * create_term.
     *
     * @param string $taxonomy taxonomy parameter.
     * @param string $name name parameter.
     * @param array $data data parameter.
     * @return \WP_Term|WP_Error create_term result.
     * @since 1.0.0
     */
    public function create_term(string $taxonomy, string $name, array $data = []) {
        if (!in_array($taxonomy, self::allowed_taxonomies(), true)) {
            return new WP_Error("projectpress_invalid_taxonomy", __("Invalid project classification.", "projectpress"));
        }
        $result = wp_insert_term($name, $taxonomy, [
            "slug" => sanitize_title($data["slug"] ?? $name),
            "description" => sanitize_textarea_field($data["description"] ?? ""),
            "parent" => absint($data["parent"] ?? 0),
        ]);
        if (is_wp_error($result)) {
            return $result;
        }
        $id = (int) $result["term_id"];
        update_term_meta($id, "_pp_colour", sanitize_hex_color($data["colour"] ?? "") ?: "");
        update_term_meta($id, "_pp_icon", sanitize_key($data["icon"] ?? ""));
        update_term_meta($id, "_pp_sort_order", absint($data["sort_order"] ?? 0));
        update_term_meta($id, "_pp_enabled", empty($data["enabled"]) ? 0 : 1);
        $available = [];
        foreach ((array) ($data["available"] ?? []) as $module => $enabled) {
            if (!empty($enabled)) {
                $available[] = sanitize_key($module);
            }
        }
        update_term_meta($id, "_pp_available", array_values(array_unique($available)));
        return get_term($id, $taxonomy);
    }
    /**
     * update_term.
     *
     * @param string $taxonomy taxonomy parameter.
     * @param int $term_id term ID parameter.
     * @param string $name name parameter.
     * @param array $data data parameter.
     * @return \WP_Term|WP_Error update_term result.
     * @since 1.0.0
     */
    public function update_term(string $taxonomy, int $term_id, string $name, array $data = []) {
        if (!in_array($taxonomy, self::allowed_taxonomies(), true) || $term_id < 1) {
            return new WP_Error("projectpress_invalid_taxonomy", __("Invalid project classification.", "projectpress"));
        }
        $result = wp_update_term($term_id, $taxonomy, [
            "name" => $name,
            "slug" => sanitize_title($data["slug"] ?? $name),
            "description" => sanitize_textarea_field($data["description"] ?? ""),
        ]);
        if (is_wp_error($result)) {
            return $result;
        }
        update_term_meta($term_id, "_pp_colour", sanitize_hex_color($data["colour"] ?? "") ?: "");
        update_term_meta($term_id, "_pp_icon", sanitize_key($data["icon"] ?? ""));
        update_term_meta($term_id, "_pp_sort_order", absint($data["sort_order"] ?? 0));
        update_term_meta($term_id, "_pp_enabled", empty($data["enabled"]) ? 0 : 1);
        $available = [];
        foreach ((array) ($data["available"] ?? []) as $module => $enabled) {
            if (!empty($enabled)) {
                $available[] = sanitize_key($module);
            }
        }
        update_term_meta($term_id, "_pp_available", array_values(array_unique($available)));
        return get_term($term_id, $taxonomy);
    }
    /**
     * delete_term.
     *
     * @param string $taxonomy taxonomy parameter.
     * @param int $term_id term ID parameter.
     * @return bool|WP_Error delete_term result.
     * @since 1.0.0
     */
    public function delete_term(string $taxonomy, int $term_id): bool|WP_Error {
        if (!in_array($taxonomy, self::allowed_taxonomies(), true) || $term_id < 1) {
            return new WP_Error("projectpress_invalid_taxonomy", __("Invalid project classification.", "projectpress"));
        }
        $result = wp_delete_term($term_id, $taxonomy);
        if (is_wp_error($result)) {
            return $result;
        }
        return false !== $result;
    }

    /**
     * assign.
     *
     * @param int $project_id project ID parameter.
     * @param string $taxonomy taxonomy parameter.
     * @param array $term_ids term IDs parameter.
     * @return bool assign result.
     * @since 1.0.0
     */
    public function assign(int $project_id, string $taxonomy, array $term_ids): bool {
        if ($project_id < 1 || !in_array($taxonomy, self::allowed_taxonomies(), true)) {
            return false;
        }
        global $wpdb;
        $table = Database::table_name("project_term_relationships");
        $wpdb->delete($table, ["project_id" => $project_id, "taxonomy" => $taxonomy], ["%d", "%s"]);
        foreach (array_unique(array_map("absint", $term_ids)) as $term_id) {
            $term = get_term($term_id, $taxonomy);
            if (!$term || is_wp_error($term)) {
                continue;
            }
            $wpdb->insert(
                $table,
                [
                    "project_id" => $project_id,
                    "term_id" => $term_id,
                    "taxonomy" => $taxonomy,
                    "assigned_by" => get_current_user_id(),
                    "assigned_at" => current_time("mysql", true),
                ],
                ["%d", "%d", "%s", "%d", "%s"],
            );
        }
        return true;
    }
}
