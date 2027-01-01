<?php
/** Reviewed global package import controller. No project assignments. */
namespace ProjectPress\Includes\Project\Composition\Import;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class ImportCommitAjaxController {
    public function __construct(private ImportJobStore $jobs, private ComponentImportService $imports, private NpmRegistryAdapter $npm, private PackagistRegistryAdapter $packagist) {}
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_import_stage', [$this, 'stage']);
        add_action('wp_ajax_projectpress_sbom_import_commit', [$this, 'commit']);
    }
    private function auth(): void {
        check_ajax_referer('projectpress_sbom_import', 'nonce');
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) { wp_send_json_error(['message' => 'Forbidden'], 403); }
    }
    private function send($result): void {
        if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], 400); }
        wp_send_json_success($result);
    }
    public function stage(): void {
        $this->auth();
        $id = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $job = $this->jobs->get($id);
        if (is_wp_error($job)) { $this->send($job); }
        if (!in_array($job['status'], ['draft', 'analysed', 'matched', 'review'], true) || !empty($job['project_id'])) { $this->send(new WP_Error('invalid_state', 'Cannot stage this job.')); }
        $registry = sanitize_key((string) wp_unslash($_POST['registry'] ?? ''));
        $name = sanitize_text_field((string) wp_unslash($_POST['package'] ?? ''));
        $version = sanitize_text_field((string) wp_unslash($_POST['version'] ?? ''));
        if (!in_array($registry, ['npm', 'packagist'], true) || !$name || !$version || strlen($name) > 255 || strlen($version) > 100) { $this->send(new WP_Error('invalid_package', 'Exact package and version required.')); }
        $adapter = $registry === 'npm' ? $this->npm : $this->packagist;
        $metadata = $adapter->fetch($name, $version);
        if (is_wp_error($metadata)) { $this->send($metadata); }
        $metadata['package_manager'] = $registry === 'npm' ? 'npm' : 'composer';
        $saved = $this->jobs->update($id, ['status' => 'review', 'step' => 'review', 'items' => [$metadata], 'results' => [], 'processed' => 0]);
        if (is_wp_error($saved)) { $this->send($saved); }
        $this->send(['job_id' => $id, 'metadata' => $metadata]);
    }
    public function commit(): void {
        $this->auth();
        $id = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $job = $this->jobs->get($id);
        if (is_wp_error($job)) { $this->send($job); }
        if ($job['status'] === 'completed') { $this->send(['status' => 'completed', 'results' => $job['results']]); }
        if ($job['status'] !== 'review' || !empty($job['project_id']) || count((array) $job['items']) !== 1) { $this->send(new WP_Error('invalid_review', 'Review one global package before committing.')); }
        $lock = 'projectpress_sbom_import_lock_' . md5($id);
        if (!add_option($lock, time(), '', false)) { $this->send(new WP_Error('locked', 'Import is already processing.')); }
        $outcome = null;
        try {
            $item = $job['items'][0];
            $registry = ($item['package_manager'] ?? '') === 'composer' ? 'packagist' : 'npm';
            $adapter = $registry === 'npm' ? $this->npm : $this->packagist;
            $metadata = $adapter->fetch((string) $item['package_name'], (string) $item['version']);
            if (is_wp_error($metadata)) { $outcome = $metadata; }
            else {
                $metadata['package_manager'] = $registry === 'npm' ? 'npm' : 'composer';
                $result = $this->imports->import_approved($metadata);
                if (is_wp_error($result)) { $outcome = $result; }
                else {
                    $saved = $this->jobs->update($id, ['status' => 'completed', 'step' => 'results', 'processed' => 1, 'results' => [$result]]);
                    $outcome = is_wp_error($saved) ? $saved : ['status' => 'completed', 'results' => [$result]];
                }
            }
        } finally { delete_option($lock); }
        $this->send($outcome);
    }
}
