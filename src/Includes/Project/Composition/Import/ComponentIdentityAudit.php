<?php
/** Read-only preflight for enforcing global registry identity uniqueness. */
namespace ProjectPress\Includes\Project\Composition\Import;

if (!defined('ABSPATH')) { exit; }

final class ComponentIdentityAudit {
    /**
     * Return collisions which must be resolved before a global unique constraint is applied.
     * Never modifies existing component records.
     */
    public static function inspect(): array {
        global $wpdb;
        $table = $wpdb->prefix . 'projectpress_component_versions';
        // Use the registered DB helper's table naming where available instead of assuming a prefix.
        if (class_exists(\ProjectPress\Includes\Functions\Helpers\DBHelper::class)
            && method_exists(\ProjectPress\Includes\Functions\Helpers\DBHelper::class, 'get_table_name')) {
            $table = \ProjectPress\Includes\Functions\Helpers\DBHelper::get_table_name('component_versions');
        }
        $table = str_replace('`', '', (string) $table);
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) { return ['error' => 'Invalid component versions table name.']; }
        $duplicates = $wpdb->get_results(
            "SELECT package_manager, package_name, COUNT(DISTINCT component_id) AS component_count, GROUP_CONCAT(DISTINCT component_id ORDER BY component_id) AS component_ids
             FROM `{$table}`
             WHERE package_manager IS NOT NULL AND package_manager <> '' AND package_name IS NOT NULL AND package_name <> ''
             GROUP BY package_manager, package_name HAVING COUNT(DISTINCT component_id) > 1
             ORDER BY package_manager, package_name LIMIT 100",
            ARRAY_A
        );
        return ['conflicts' => is_array($duplicates) ? $duplicates : [], 'database_error' => $wpdb->last_error ?: null];
    }
}
