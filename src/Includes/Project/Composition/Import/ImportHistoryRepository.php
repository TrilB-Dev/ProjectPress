<?php
/** Read-only history of persisted import jobs and their outcomes. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class ImportHistoryRepository {
    public function recent(int $limit = 25): array {
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return []; }
        global $wpdb;
        $table = DBHelper::table_name('component_import_jobs');
        $limit = max(1, min(100, $limit));
        return (array) $wpdb->get_results($wpdb->prepare("SELECT id, job_uuid, owner_id, project_id, status, source_type, created_at, updated_at FROM {$table} ORDER BY id DESC LIMIT %d", $limit), ARRAY_A);
    }
    public function items(int $jobId): array {
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { return []; }
        return DBHelper::get_all('component_import_items', ['job_id' => absint($jobId)], '*', 'id ASC');
    }
}
