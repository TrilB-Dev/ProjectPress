<?php
/** AJAX endpoints for the read-only phases of the SBOM import wizard. */
namespace ProjectPress\Includes\Project\Composition\Import;

if (!defined('ABSPATH')) { exit; }

final class ImportAjaxController {
    public function __construct(private ImportJobStore $jobs, private ManifestAnalyser $analyser) {}

    /** Must be called from the existing ProjectPress admin bootstrapping. */
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_import_create', [$this, 'create']);
        add_action('wp_ajax_projectpress_sbom_import_get', [$this, 'get']);
        add_action('wp_ajax_projectpress_sbom_import_analyse', [$this, 'analyse']);
    }

    private function authorise(): void {
        check_ajax_referer('projectpress_sbom_import', 'nonce');
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            wp_send_json_error(['message' => 'Insufficient permissions.'], 403);
        }
    }

    public function create(): void {
        $this->authorise();
        $projectId = isset($_POST['project_id']) ? absint(wp_unslash($_POST['project_id'])) : 0;
        // Project-specific access requires project permission integration; disabled for now.
        if ($projectId !== 0) { wp_send_json_error(['message' => 'Project imports are not enabled yet.'], 400); }
        $job = $this->jobs->create(get_current_user_id());
        $this->send($job);
    }

    public function get(): void {
        $this->authorise();
        $id = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $this->send($this->jobs->get($id));
    }

    public function analyse(): void {
        $this->authorise();
        $id = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $job = $this->jobs->get($id);
        if (is_wp_error($job)) { $this->send($job); }
        if (!in_array($job['status'], ['draft', 'analysed'], true)) {
            wp_send_json_error(['message' => 'This import job cannot be analysed.'], 409);
        }
        if (!isset($_FILES['manifest']) || !is_array($_FILES['manifest'])) {
            wp_send_json_error(['message' => 'Manifest file required.'], 400);
        }
        $file = $_FILES['manifest'];
        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) ($file['size'] ?? 0) > 2 * 1024 * 1024 || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            wp_send_json_error(['message' => 'Invalid or oversized upload.'], 400);
        }
        $filename = sanitize_file_name((string) ($file['name'] ?? ''));
        $contents = file_get_contents((string) $file['tmp_name'], false, null, 0, 2 * 1024 * 1024 + 1);
        if (!is_string($contents)) { wp_send_json_error(['message' => 'Unable to read manifest.'], 400); }
        $analysis = $this->analyser->analyse($filename, $contents);
        if (is_wp_error($analysis)) { $this->send($analysis); }
        $updated = $this->jobs->update($id, [
            'status' => 'analysed', 'step' => 'analyse',
            'source' => ['filename' => $filename], 'items' => $analysis['items'],
        ]);
        if (is_wp_error($updated)) { $this->send($updated); }
        wp_send_json_success(['job_id' => $id, 'analysis' => $analysis]);
    }

    private function send($result): void {
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message(), 'code' => $result->get_error_code()], 400);
        }
        wp_send_json_success($result);
    }
}
