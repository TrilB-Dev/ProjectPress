<?php
/**
 * ProjectPress data export and import transfer.
 *
 * @package ProjectPress\Includes\Tools
 */

namespace ProjectPress\Includes\Tools;

use ProjectPress\Includes\Core\WP\Database;
use ProjectPress\Includes\Core\Schema;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use ProjectPress\Includes\Functions\Helpers\SanitizationHelper;
use ProjectPress\Includes\Pages\Taxonomies;
use ProjectPress\Includes\Settings\Settings;

if (!defined("ABSPATH")) {
    exit();
}

final class DataTransfer {
    public const VERSION = 2;

    public static function export(): array {
        Schema::register_tables();
        $content_post_types = ["pp_note", "pp_document", "pp_update", "pp_discussion"];
        $excluded_tables = ["settings", "analytics", "logs"];
        $tables = [];

        foreach (array_merge(Database::get_core_tables(), Database::get_plugin_tables()) as $table => $schema) {
            $table = sanitize_key((string) $table);
            if ("" === $table || in_array($table, $excluded_tables, true) || !DBHelper::table_exists($table)) {
                continue;
            }
            $tables[$table] = DBHelper::get_all($table);
        }

        $taxonomy_terms = [];
        foreach (array_keys(Taxonomies::definitions()) as $taxonomy) {
            if (!taxonomy_exists($taxonomy)) {
                continue;
            }
            $terms = get_terms(["taxonomy" => $taxonomy, "hide_empty" => false]);
            foreach (is_wp_error($terms) ? [] : $terms as $term) {
                $meta = [];
                foreach (["_pp_colour", "_pp_icon", "_pp_sort_order", "_pp_enabled", "_pp_available"] as $meta_key) {
                    $value = get_term_meta($term->term_id, $meta_key, true);
                    if ("" !== $value && null !== $value) {
                        $meta[$meta_key] = $value;
                    }
                }
                $taxonomy_terms[$taxonomy][] = [
                    "name" => $term->name,
                    "slug" => $term->slug,
                    "description" => $term->description,
                    "meta" => $meta,
                ];
            }
        }

        $posts = [];
        foreach ($content_post_types as $post_type) {
            $records = get_posts([
                "post_type" => $post_type,
                "post_status" => "any",
                "posts_per_page" => -1,
                "orderby" => "ID",
                "order" => "ASC",
            ]);
            foreach ($records as $post) {
                $meta = get_post_meta($post->ID);
                $export_meta = [];
                foreach ($meta as $key => $values) {
                    if (str_starts_with($key, "_pp_")) {
                        $export_meta[$key] = count($values) === 1 ? maybe_unserialize($values[0]) : array_map("maybe_unserialize", $values);
                    }
                }
                $posts[] = [
                    "post_type" => $post->post_type,
                    "title" => $post->post_title,
                    "content" => $post->post_content,
                    "excerpt" => $post->post_excerpt,
                    "status" => $post->post_status,
                    "author" => (int) $post->post_author,
                    "parent" => (int) $post->post_parent,
                    "meta" => $export_meta,
                ];
            }
        }

        return [
            "format" => "projectpress",
            "version" => self::VERSION,
            "exported_at" => gmdate("c"),
            "site" => get_bloginfo("name"),
            "settings" => Settings::get_all(),
            "tables" => $tables,
            "taxonomies" => $taxonomy_terms,
            "posts" => $posts,
        ];
    }

    public static function export_json(int $flags = 0): string {
        $json = wp_json_encode(self::export(), $flags);
        return is_string($json) ? $json : "";
    }

    public static function validate($data): array {
        $errors = [];
        if (!is_array($data)) {
            return ["valid" => false, "errors" => [__("The import data must be a JSON object.", "projectpress")]];
        }
        if (($data["format"] ?? "") !== "projectpress") {
            $errors[] = __("This is not a ProjectPress export.", "projectpress");
        }
        if (absint($data["version"] ?? 0) !== self::VERSION) {
            $errors[] = __("This ProjectPress export version is not supported.", "projectpress");
        }
        foreach (["settings", "tables", "taxonomies", "posts"] as $section) {
            if (isset($data[$section]) && !is_array($data[$section])) {
                $errors[] = sprintf(__("The %s export section must be an object or array.", "projectpress"), $section);
            }
        }
        return ["valid" => empty($errors), "errors" => $errors];
    }

    public static function import(array $data): array|\WP_Error {
        $validation = self::validate($data);
        if (!$validation["valid"]) {
            return new \WP_Error("invalid_import", implode(" ", $validation["errors"]));
        }

        $result = ["settings" => 0, "tables" => 0, "taxonomies" => 0, "posts" => 0, "errors" => []];

        foreach ((array) ($data["settings"] ?? []) as $group => $values) {
            $group = sanitize_key((string) $group);
            if ("" !== $group && is_array($values)) {
                if (Settings::set_group($group, $values)) {
                    ++$result["settings"];
                }
            }
        }

        Schema::register_tables();
        $registered = array_merge(Database::get_core_tables(), Database::get_plugin_tables());
        foreach ((array) ($data["tables"] ?? []) as $table => $rows) {
            $table = sanitize_key((string) $table);
            if (!isset($registered[$table]) || !is_array($rows) || in_array($table, ["settings", "analytics", "logs"], true)) {
                continue;
            }
            if (!DBHelper::table_exists($table)) {
                DBHelper::create_table($table);
            }
            if (!DBHelper::truncate_table($table)) {
                continue;
            }
            $columns = self::table_columns($table);
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $row = array_intersect_key($row, array_fill_keys($columns, true));
                if (!empty($row) && false !== DBHelper::insert($table, $row)) {
                    ++$result["tables"];
                }
            }
        }

        foreach ((array) ($data["taxonomies"] ?? []) as $taxonomy => $terms) {
            $taxonomy = sanitize_key((string) $taxonomy);
            if (!taxonomy_exists($taxonomy) || !is_array($terms)) {
                continue;
            }
            foreach ($terms as $term) {
                if (!is_array($term) || empty($term["name"])) {
                    continue;
                }
                $inserted = wp_insert_term(
                    SanitizationHelper::text((string) $term["name"]),
                    $taxonomy,
                    [
                        "slug" => SanitizationHelper::slug((string) ($term["slug"] ?? "")),
                        "description" => SanitizationHelper::textarea((string) ($term["description"] ?? "")),
                    ],
                );
                $term_id = is_wp_error($inserted) ? ($inserted->get_error_data()["term_id"] ?? 0) : (int) ($inserted["term_id"] ?? 0);
                if ($term_id > 0) {
                    foreach ((array) ($term["meta"] ?? []) as $meta_key => $meta_value) {
                        $meta_key = (string) $meta_key;
                        if (preg_match('/^_pp_[a-z0-9_]+$/', $meta_key)) {
                            update_term_meta($term_id, $meta_key, $meta_value);
                        }
                    }
                    ++$result["taxonomies"];
                }
            }
        }

        $allowed_post_types = ["pp_note", "pp_document", "pp_update", "pp_discussion"];
        foreach ((array) ($data["posts"] ?? []) as $post) {
            if (!is_array($post) || !in_array($post["post_type"] ?? "", $allowed_post_types, true)) {
                continue;
            }
            $post_id = wp_insert_post([
                "post_type" => SanitizationHelper::key((string) $post["post_type"]),
                "post_title" => SanitizationHelper::text((string) ($post["title"] ?? "")),
                "post_content" => wp_kses_post((string) ($post["content"] ?? "")),
                "post_excerpt" => SanitizationHelper::text((string) ($post["excerpt"] ?? "")),
                "post_status" => in_array($post["status"] ?? "draft", ["publish", "draft", "private", "pending"], true) ? $post["status"] : "draft",
                "post_author" => absint($post["author"] ?? get_current_user_id()),
                "post_parent" => absint($post["parent"] ?? 0),
            ], true);
            if (is_wp_error($post_id)) {
                $result["errors"][] = $post_id->get_error_message();
                continue;
            }
            foreach ((array) ($post["meta"] ?? []) as $meta_key => $meta_value) {
                $meta_key = (string) $meta_key;
                if (preg_match('/^_pp_[a-z0-9_]+$/', $meta_key)) {
                    update_post_meta((int) $post_id, $meta_key, $meta_value);
                }
            }
            ++$result["posts"];
        }

        return $result;
    }

    private static function table_columns(string $table): array {
        global $wpdb;
        $table_name = DBHelper::table_name($table);
        $columns = $wpdb->get_results("SHOW COLUMNS FROM `{$table_name}`", ARRAY_A);
        return is_array($columns) ? array_values(array_map(static fn(array $column): string => (string) $column["Field"], $columns)) : [];
    }
}
