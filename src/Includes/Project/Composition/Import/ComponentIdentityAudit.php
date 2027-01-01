<?php
/** Read-only preflight for enforcing global registry identity uniqueness. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined('ABSPATH')) { exit; }

final class ComponentIdentityAudit {
    /** Return cross-component registry identity collisions without modifying data. */
    public static function inspect(): array {
        global $wpdb;
        $table = DBHelper::table_name('component_versions');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return ['error' => 'Invalid component versions table name.'];
        }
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
