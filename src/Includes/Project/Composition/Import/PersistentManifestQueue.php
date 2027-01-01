<?php
/** Persistent, resumable manifest staging queue. Does not install packages or bypass review. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class PersistentManifestQueue {
    private function allowed(): bool {
        return current_user_can('manage_options') || current_user_can('projectpress_projects_edit_others');
    }

    public function stage(string $filename, string $contents, ?int $projectId = null): array|WP_Error {
        if (!$this->allowed()) { return new WP_Error('sbom_import_forbidden', 'You cannot stage imports.'); }
        $result = (new ManifestAnalyser())->analyse($filename, $contents);
        if (is_wp_error($result)) { return $result; }
        global $wpdb;
        $jobs = DBHelper::table_name('component_import_jobs');
        $items = DBHelper::table_name('component_import_items');
        $uuid = wp_generate_uuid4();
        $now = current_time('mysql', true);
        $summary = wp_json_encode(['source' => $result['source'], 'count' => $result['count']]);
        $ok = $wpdb->insert($jobs, [
            'job_uuid' => $uuid, 'owner_id' => get_current_user_id(),
            'project_id' => $projectId ?: null, 'status' => 'review',
            'source_type' => 'manifest', 'summary' => $summary,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        if (!$ok) { return new WP_Error('sbom_job_create_failed', 'Could not create import job.'); }
        $jobId = (int) $wpdb->insert_id;
        $inserted = 0;
        foreach ($result['items'] as $entry) {
            $name = sanitize_text_field((string) $entry['package_name']);
            $ecosystem = sanitize_key((string) $entry['ecosystem']);
            $version = sanitize_text_field((string) ($entry['exact_version'] ?? ''));
            if ($name === '' || !in_array($ecosystem, ['npm', 'composer'], true)) { continue; }
            $row = [
                'job_id' => $jobId, 'ecosystem' => $ecosystem,
                'package_name' => $name, 'exact_version' => $version,
                'dependency_scope' => sanitize_key((string) $entry['scope']),
                'status' => $version === '' ? 'needs_resolution' : 'pending',
                'result_message' => $version === '' ? 'Requested constraint: ' . sanitize_text_field((string) ($entry['requested_constraint'] ?? '')) : '',
                'created_at' => $now, 'updated_at' => $now,
            ];
            // Duplicate entries in a manifest are intentionally folded into one job item.
            $added = $wpdb->query($wpdb->prepare(
                "INSERT IGNORE INTO {$items} (job_id, ecosystem, package_name, exact_version, dependency_scope, status, result_message, created_at, updated_at) VALUES (%d, %s, %s, %s, %s, %s, %s, %s, %s)",
                $row['job_id'], $row['ecosystem'], $row['package_name'], $row['exact_version'], $row['dependency_scope'], $row['status'], $row['result_message'], $row['created_at'], $row['updated_at']
            ));
            if ($added === false) {
                $wpdb->update($jobs, ['status' => 'failed', 'updated_at' => current_time('mysql', true)], ['id' => $jobId]);
                return new WP_Error('sbom_import_stage_failed', 'Import staging failed; the job remains available for inspection.', ['job_uuid' => $uuid]);
            }
            $inserted += (int) $added;
        }
        return ['job_uuid' => $uuid, 'job_id' => $jobId, 'status' => 'review', 'staged' => $inserted];
    }

    public function status(string $uuid): array|WP_Error {
        if (!$this->allowed()) { return new WP_Error('sbom_import_forbidden', 'You cannot view imports.'); }
        global $wpdb;
        $jobs = DBHelper::table_name('component_import_jobs');
        $items = DBHelper::table_name('component_import_items');
        $job = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$jobs} WHERE job_uuid = %s", $uuid), ARRAY_A);
        if (!$job) { return new WP_Error('sbom_import_missing', 'Import job not found.'); }
        if (!current_user_can('manage_options') && (int) $job['owner_id'] !== get_current_user_id()) {
            return new WP_Error('sbom_import_forbidden', 'Import job belongs to another user.');
        }
        $records = $wpdb->get_results($wpdb->prepare("SELECT id, ecosystem, package_name, exact_version, dependency_scope, status, result_message FROM {$items} WHERE job_id = %d ORDER BY id ASC LIMIT 10000", (int) $job['id']), ARRAY_A);
        return ['job' => $job, 'items' => (array) $records];
    }

    /** Atomically claim one pending item; safe to resume after a previous batch completes. */
    public function claim_next(string $uuid): array|WP_Error|null {
        $status = $this->status($uuid);
        if (is_wp_error($status)) { return $status; }
        if (!in_array($status['job']['status'], ['approved', 'processing'], true)) {
            return new WP_Error('sbom_import_not_approved', 'Import must be approved before processing.');
        }
        global $wpdb;
        $items = DBHelper::table_name('component_import_items');
        foreach ($status['items'] as $item) {
            if ($item['status'] !== 'pending') { continue; }
            $changed = $wpdb->update($items, ['status' => 'processing', 'updated_at' => current_time('mysql', true)], ['id' => (int) $item['id'], 'status' => 'pending']);
            if ($changed === 1) { return $item; }
        }
        return null;
    }

    public function complete_item(string $uuid, int $itemId, string $state, string $message = ''): bool|WP_Error {
        $status = $this->status($uuid);
        if (is_wp_error($status)) { return $status; }
        if (!in_array($state, ['completed', 'existing', 'skipped', 'failed', 'needs_review'], true)) {
            return new WP_Error('sbom_import_invalid_state', 'Invalid import item outcome.');
        }
        global $wpdb;
        $items = DBHelper::table_name('component_import_items');
        return $wpdb->update($items, ['status' => $state, 'result_message' => sanitize_text_field($message), 'updated_at' => current_time('mysql', true)],
            ['id' => absint($itemId), 'job_id' => (int) $status['job']['id'], 'status' => 'processing']) === 1;
    }
}
