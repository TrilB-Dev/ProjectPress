<?php
/**
 * Persistent import wizard state. Jobs are stored in WordPress options pending
 * a dedicated schema migration; no credentials or downloaded package contents.
 */
namespace ProjectPress\Includes\Project\Composition\Import;

use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ImportJobStore {
    private const PREFIX = 'projectpress_sbom_import_job_';
    private const INDEX = 'projectpress_sbom_import_job_index_';
    private const TTL = 604800; // Seven days.

    public function create(int $userId, ?int $projectId = null): array|WP_Error {
        if ($userId <= 0 || get_current_user_id() !== $userId) {
            return new WP_Error('projectpress_import_owner', 'Invalid import job owner.');
        }
        $id = wp_generate_uuid4();
        $now = time();
        $job = [
            'id' => $id, 'owner_id' => $userId, 'project_id' => $projectId,
            'status' => 'draft', 'step' => 'source', 'source' => null,
            'items' => [], 'results' => [], 'processed' => 0,
            'created_at' => $now, 'updated_at' => $now,
        ];
        if (!add_option(self::PREFIX . $id, $job, '', false)) {
            return new WP_Error('projectpress_import_store', 'Could not create import job.');
        }
        $indexKey = self::INDEX . $userId;
        $ids = (array) get_option($indexKey, []);
        $ids[] = $id;
        update_option($indexKey, array_slice(array_unique($ids), -50), false);
        return $job;
    }

    public function get(string $id): array|WP_Error {
        if (!wp_is_uuid($id)) { return new WP_Error('projectpress_import_id', 'Invalid import job identifier.'); }
        $job = get_option(self::PREFIX . $id, null);
        if (!is_array($job)) { return new WP_Error('projectpress_import_missing', 'Import job not found.'); }
        if ((int) ($job['owner_id'] ?? 0) !== get_current_user_id()) {
            return new WP_Error('projectpress_import_forbidden', 'You cannot access this import job.');
        }
        if (time() - (int) ($job['updated_at'] ?? 0) > self::TTL) {
            delete_option(self::PREFIX . $id);
            return new WP_Error('projectpress_import_expired', 'Import job expired.');
        }
        return $job;
    }

    /** Update only controlled state fields. Caller must validate workflow transitions. */
    public function update(string $id, array $changes): array|WP_Error {
        $job = $this->get($id);
        if (is_wp_error($job)) { return $job; }
        $allowed = ['status', 'step', 'source', 'items', 'results', 'processed'];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $changes)) { $job[$key] = $changes[$key]; }
        }
        if (count((array) $job['items']) > 10000 || count((array) $job['results']) > 10000) {
            return new WP_Error('projectpress_import_job_size', 'Import job has too many entries.');
        }
        $job['updated_at'] = time();
        update_option(self::PREFIX . $id, $job, false);
        return $job;
    }

    public function delete(string $id): bool|WP_Error {
        $job = $this->get($id);
        if (is_wp_error($job)) { return $job; }
        return delete_option(self::PREFIX . $id);
    }
}
