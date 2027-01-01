<?php
/** AJAX approval and batch execution for persisted, reviewed import jobs. */
namespace ProjectPress\Includes\Project\Composition\Import;
if (!defined('ABSPATH')) { exit; }
final class PersistentBatchAjaxController {
    public function __construct(private PersistentManifestProcessor $processor) {}
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_manifest_approve', [$this, 'approve']);
        add_action('wp_ajax_projectpress_sbom_manifest_batch', [$this, 'batch']);
    }
    private function uuid(): string {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false)
            || (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others'))) {
            wp_send_json_error(['message' => 'Not authorised.'], 403);
        }
        $uuid = sanitize_text_field((string) wp_unslash($_POST['job_uuid'] ?? ''));
        if (!preg_match('/^[a-f0-9-]{36}$/i', $uuid)) {
            wp_send_json_error(['message' => 'Invalid job identifier.'], 400);
        }
        return $uuid;
    }
    public function approve(): void {
        $uuid = $this->uuid();
        if ((string) wp_unslash($_POST['confirm'] ?? '') !== 'approve') {
            wp_send_json_error(['message' => 'Explicit import approval is required.'], 400);
        }
        $result = $this->processor->approve($uuid);
        if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], 400); }
        wp_send_json_success($result);
    }
    public function batch(): void {
        $uuid = $this->uuid();
        $limit = max(1, min(10, absint($_POST['limit'] ?? 5)));
        $result = $this->processor->run_batch($uuid, $limit);
        if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], 400); }
        wp_send_json_success($result);
    }
}
