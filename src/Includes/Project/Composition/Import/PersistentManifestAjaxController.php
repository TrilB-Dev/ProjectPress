<?php
/** AJAX endpoints for persisted multi-package import staging and status. */
namespace ProjectPress\Includes\Project\Composition\Import;

if (!defined('ABSPATH')) { exit; }

final class PersistentManifestAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_manifest_stage', [$this, 'stage']);
        add_action('wp_ajax_projectpress_sbom_manifest_status', [$this, 'status']);
    }

    private function authorised(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid security token.'], 403);
        }
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            wp_send_json_error(['message' => 'You cannot manage component imports.'], 403);
        }
    }

    public function stage(): void {
        $this->authorised();
        if (empty($_FILES['manifest']) || !is_array($_FILES['manifest'])) {
            wp_send_json_error(['message' => 'A manifest file is required.'], 400);
        }
        $upload = $_FILES['manifest'];
        $filename = sanitize_file_name((string) ($upload['name'] ?? ''));
        if (!in_array($filename, ['package.json', 'package-lock.json', 'composer.json', 'composer.lock'], true)
            || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || (int) ($upload['size'] ?? 0) <= 0 || (int) ($upload['size'] ?? 0) > 2 * 1024 * 1024
            || !is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
            wp_send_json_error(['message' => 'Invalid or oversized manifest upload.'], 400);
        }
        $contents = file_get_contents((string) $upload['tmp_name'], false, null, 0, 2 * 1024 * 1024 + 1);
        if (!is_string($contents)) { wp_send_json_error(['message' => 'Could not read manifest.'], 400); }
        // Project-level imports require separate project permissions and are not enabled here.
        $result = (new PersistentManifestQueue())->stage($filename, $contents);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()], 400);
        }
        wp_send_json_success($result);
    }

    public function status(): void {
        $this->authorised();
        $uuid = sanitize_text_field((string) wp_unslash($_POST['job_uuid'] ?? ''));
        if (!preg_match('/^[a-f0-9-]{36}$/i', $uuid)) {
            wp_send_json_error(['message' => 'Invalid import job identifier.'], 400);
        }
        $result = (new PersistentManifestQueue())->status($uuid);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()], 404);
        }
        wp_send_json_success($result);
    }
}
