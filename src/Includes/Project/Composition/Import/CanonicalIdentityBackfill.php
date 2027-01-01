<?php
/** Explicit, non-destructive backfill of legacy registry identities. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class CanonicalIdentityBackfill {
    /** Preview unique identities and conflicts without writing. */
    public function preview(): array|WP_Error {
        if (!current_user_can('manage_options')) { return new WP_Error('sbom_forbidden', 'Administrator permission required.'); }
        global $wpdb;
        $table = DBHelper::table_name('component_versions');
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) { return new WP_Error('sbom_table', 'Invalid table name.'); }
        $rows = $wpdb->get_results("SELECT LOWER(package_manager) AS ecosystem, LOWER(package_name) AS package_name,
            COUNT(DISTINCT component_id) AS owners, MIN(component_id) AS component_id
            FROM `{$table}` WHERE package_manager IN ('npm','composer') AND package_name IS NOT NULL AND package_name <> ''
            GROUP BY LOWER(package_manager), LOWER(package_name) ORDER BY ecosystem, package_name", ARRAY_A);
        if (!is_array($rows)) { return new WP_Error('sbom_query', 'Could not inspect existing identities.'); }
        $safe = []; $conflicts = [];
        $repository = new CanonicalIdentityRepository();
        foreach ($rows as $row) {
            $existing = $repository->find($row['ecosystem'], $row['package_name']);
            if ((int) $row['owners'] !== 1 || ($existing && (int) $existing['component_id'] !== (int) $row['component_id'])) {
                $conflicts[] = $row;
            } elseif (!$existing) {
                $safe[] = $row;
            }
        }
        return ['ready' => $safe, 'conflicts' => $conflicts];
    }
    /** Process at most $limit safe identities; repeated calls resume without duplication. */
    public function apply(int $limit = 50): array|WP_Error {
        $preview = $this->preview();
        if (is_wp_error($preview)) { return $preview; }
        $limit = max(1, min(100, $limit));
        $repository = new CanonicalIdentityRepository();
        $added = 0; $errors = [];
        foreach (array_slice($preview['ready'], 0, $limit) as $row) {
            $result = $repository->bind($row['ecosystem'], $row['package_name'], (int) $row['component_id']);
            if (is_wp_error($result)) { $errors[] = ['package' => $row['package_name'], 'message' => $result->get_error_message()]; }
            else { ++$added; }
        }
        return ['added' => $added, 'remaining_estimate' => max(0, count($preview['ready']) - $added),
            'conflicts' => $preview['conflicts'], 'errors' => $errors];
    }
}
