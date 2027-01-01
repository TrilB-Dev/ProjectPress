<?php
/** Processes previously approved, exact-version manifest items in bounded batches. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class PersistentManifestProcessor {
    public function __construct(
        private PersistentManifestQueue $queue,
        private ComponentImportService $importer,
        private NpmRegistryAdapter $npm,
        private PackagistRegistryAdapter $composer
    ) {}
    public function approve(string $uuid): array|WP_Error {
        $state = $this->queue->status($uuid);
        if (is_wp_error($state)) { return $state; }
        if ($state['job']['status'] !== 'review') {
            return new WP_Error('sbom_import_state', 'Only reviewed jobs may be approved.');
        }
        $ready = 0;
        foreach ($state['items'] as $item) {
            if ($item['status'] === 'pending' && $item['exact_version'] !== '') { $ready++; }
        }
        if ($ready === 0) { return new WP_Error('sbom_import_no_versions', 'No exact package versions are ready for import.'); }
        global $wpdb;
        $jobs = DBHelper::table_name('component_import_jobs');
        $ok = $wpdb->update($jobs, ['status' => 'approved', 'updated_at' => current_time('mysql', true)],
            ['id' => (int) $state['job']['id'], 'status' => 'review']);
        if ($ok !== 1) { return new WP_Error('sbom_import_approval_failed', 'Could not approve import job.'); }
        return ['job_uuid' => $uuid, 'approved_items' => $ready];
    }
    public function run_batch(string $uuid, int $limit = 5): array|WP_Error {
        $state = $this->queue->status($uuid);
        if (is_wp_error($state)) { return $state; }
        if (!in_array($state['job']['status'], ['approved', 'processing'], true)) {
            return new WP_Error('sbom_import_not_approved', 'Job is not approved.');
        }
        $recovered = ManifestClaimRecovery::recover((int) $state['job']['id']);
        if (is_wp_error($recovered)) { return $recovered; }
        global $wpdb;
        $jobs = DBHelper::table_name('component_import_jobs');
        $wpdb->update($jobs, ['status' => 'processing', 'updated_at' => current_time('mysql', true)], ['id' => (int) $state['job']['id']]);
        $outcomes = [];
        for ($i = 0, $limit = max(1, min(10, $limit)); $i < $limit; $i++) {
            $item = $this->queue->claim_next($uuid);
            if (is_wp_error($item)) { return $item; }
            if ($item === null) { break; }
            try {
                $adapter = $item['ecosystem'] === 'npm' ? $this->npm : $this->composer;
                $metadata = $adapter->fetch((string) $item['package_name'], (string) $item['exact_version']);
                $result = is_wp_error($metadata) ? $metadata : $this->importer->import_approved($metadata);
            } catch (\Throwable $exception) {
                $result = new WP_Error('sbom_import_item_exception', 'Package processing failed unexpectedly.');
            }
            $outcome = is_wp_error($result) ? 'failed' : (($result['status'] ?? '') === 'existing' ? 'existing' : 'completed');
            $message = is_wp_error($result) ? $result->get_error_message() : (string) ($result['status'] ?? 'completed');
            $saved = $this->queue->complete_item($uuid, (int) $item['id'], $outcome, $message);
            if (is_wp_error($saved) || !$saved) {
                return new WP_Error('sbom_import_result_save_failed', 'Could not save the package outcome; resume the job after recovery.');
            }
            $outcomes[] = ['item_id' => (int) $item['id'], 'status' => $outcome, 'message' => $message];
        }
        $remaining = $this->queue->status($uuid);
        if (is_wp_error($remaining)) { return $remaining; }
        $pending = array_filter($remaining['items'], static fn(array $item): bool => in_array($item['status'], ['pending', 'processing'], true));
        if (!$pending) {
            $wpdb->update($jobs, ['status' => 'completed', 'updated_at' => current_time('mysql', true)], ['id' => (int) $state['job']['id']]);
        }
        return ['job_uuid' => $uuid, 'outcomes' => $outcomes, 'recovered' => $recovered, 'remaining' => count($pending), 'finished' => !$pending];
    }
}
