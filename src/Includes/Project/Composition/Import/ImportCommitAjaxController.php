<?php
/** Guarded global component import: server fetch, review, then explicit commit. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Project\Composition\ComponentService;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ImportCommitAjaxController {
    public function __construct(
        private ImportJobStore $jobs,
        private ComponentImportService $imports,
        private NpmRegistryAdapter $npm,
        private PackagistRegistryAdapter $packagist,
    ) {}

    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_import_stage', [$this, 'stage']);
        add_action('wp_ajax_projectpress_sbom_import_commit', [$this, 'commit']);
    }

    private function authorised(): void {
        check_ajax_referer('projectpress_sbom_import', 'nonce');
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            wp_send_json_error(['message' => 'Insufficient permissions.'], 403);
        }
    }

    private function reply($result): void {
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message(), 'code' => $result->get_error_code()], 400);
        }
        wp_send_json_success($result);
    }

    public function stage(): void {
        $this->authorised();
        $jobId = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $job = $this->jobs->get($jobId);
        if (is_wp_error($job)) { $this->reply($job); }
        if (!in_array($job['status'], ['draft', 'analysed', 'matched', 'review'], true) || !empty($job['project_id'])) {
            $this->reply(new WP_Error('projectpress_import_state', 'Job cannot be staged.'));
        }
        $registry = sanitize_key((string) wp_unslash($_POST['registry'] ?? ''));
        $name = sanitize_text_field((string) wp_unslash($_POST['package'] ?? ''));
        $version = sanitize_text_field((string) wp_unslash($_POST['version'] ?? ''));
        if (!in_array($registry, ['npm', 'packagist'], true) || !$name || !$version || strlen($name) > 255 || strlen($version) > 100) {
            $this->reply(new WP_Error('projectpress_import_invalid', 'Select an exact registry package and version.'));
        }
        $adapter = $registry === 'npm' ? $this->npm : $this->packagist;
        $metadata = $adapter->fetch($name, $version);
        if (is_wp_error($metadata)) { $this->reply($metadata); }
        $metadata['package_manager'] = $registry === 'packagist' ? 'composer' : 'npm';
        // Only server-fetched data is stored; browser-supplied metadata is ignored.
        $job = $this->jobs->update($jobId, [
            'status' => 'review', 'step' => 'review',
            'items' => [$metadata], 'results' => [], 'processed' => 0,
        ]);
        if (is_wp_error($job)) { $this->reply($job); }
        $this->reply(['job_id' => $jobId, 'metadata' => $metadata, 'status' => 'review']);
    }

    public function commit(): void {
        $this->authorised();
        $jobId = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $job = $this->jobs->get($jobId);
        if (is_wp_error($job)) { $this->reply($job); }
        if ($job['status'] === 'completed') { $this->reply(['status' => 'completed', 'results' => $job['results']]); }
        if ($job['status'] !== 'review' || !empty($job['project_id']) || count((array) $job['items']) !== 1) {
            $this->reply(new WP_Error('projectpress_import_review', 'A reviewed global package is required.'));
        }
        $lockKey = 'projectpress_sbom_import_lock_' . md5($jobId);
        if (!add_option($lockKey, time(), '', false)) {
            $this->reply(new WP_Error('projectpress_import_locked', 'Import is already processing.'));
        }
        try {
            $item = $job['items'][0];
            // Re-fetch to prevent relying on browser-controlled or stale metadata.
            $registry = ($item['package_manager'] ?? '') === 'composer' ? 'packagist' : 'npm';
            $adapter = $registry === 'npm' ? $this->npm : $this->packagist;
            $metadata = $adapter->fetch((string) $item['package_name'], (string) $item['version']);
            if (is_wp_error($metadata)) { $this->reply($metadata); }
            $metadata['package_manager'] = $registry === 'packagist' ? 'composer' : 'npm';
            $result = $this->imports->import_approved($metadata);
            if (is_wp_error($result)) { $this->reply($result); }
            $saved = $this->jobs->update($jobId, ['status' => 'completed', 'step' => 'results', 'processed' => 1, 'results' => [$result]]);
            if (is_wp_error($saved)) { $this->reply($saved); }
            $this->reply(['status' => 'completed', 'results' => [$result]]);
        } finally {
            delete_option($lockKey);
        }
    }
}
