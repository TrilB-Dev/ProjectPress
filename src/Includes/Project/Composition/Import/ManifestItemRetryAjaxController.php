<?php
/** Explicit retry or exact-version resolution of individual manifest items. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class ManifestItemRetryAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_manifest_retry_item', [$this, 'retry']);
    }
    public function retry(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false)
            || (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others'))) {
            wp_send_json_error(['message' => 'Not authorised.'], 403);
        }
        $uuid = sanitize_text_field((string) wp_unslash($_POST['job_uuid'] ?? ''));
        $itemId = absint($_POST['item_id'] ?? 0);
        $version = sanitize_text_field((string) wp_unslash($_POST['version'] ?? ''));
        if (!wp_is_uuid($uuid) || $itemId <= 0 || strlen($version) > 100) {
            wp_send_json_error(['message' => 'Invalid retry request.'], 400);
        }
        $queue = new PersistentManifestQueue();
        $state = $queue->status($uuid);
        if (is_wp_error($state)) { wp_send_json_error(['message' => $state->get_error_message()], 403); }
        if (!in_array($state['job']['status'], ['approved', 'processing', 'completed'], true)) {
            wp_send_json_error(['message' => 'The job must have been approved before retrying.'], 409);
        }
        $target = null;
        foreach ($state['items'] as $item) {
            if ((int) $item['id'] === $itemId) { $target = $item; break; }
        }
        if (!$target || !in_array($target['status'], ['failed', 'needs_resolution', 'needs_review'], true)) {
            wp_send_json_error(['message' => 'Only failed or unresolved items may be retried.'], 409);
        }
        $exact = $version !== '' ? $version : (string) $target['exact_version'];
        if ($exact === '' || preg_match('/[\s*^~<>|]/', $exact)) {
            wp_send_json_error(['message' => 'Enter one exact package version, not a version constraint.'], 400);
        }
        global $wpdb;
        $items = DBHelper::table_name('component_import_items');
        $jobs = DBHelper::table_name('component_import_jobs');
        // Do not alter a successful record or create two entries for one package/version.
        $duplicate = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM `{$items}` WHERE job_id = %d AND ecosystem = %s AND package_name = %s AND exact_version = %s AND id <> %d LIMIT 1",
            (int) $state['job']['id'], $target['ecosystem'], $target['package_name'], $exact, $itemId
        ));
        if ($duplicate) { wp_send_json_error(['message' => 'This package/version is already in the import job.'], 409); }
        $changed = $wpdb->update($items, [
            'exact_version' => $exact, 'status' => 'pending', 'result_message' => '', 'updated_at' => current_time('mysql', true),
        ], ['id' => $itemId, 'job_id' => (int) $state['job']['id'], 'status' => $target['status']]);
        if ($changed !== 1) { wp_send_json_error(['message' => 'Item changed or could not be queued. Refresh and retry.'], 409); }
        $wpdb->update($jobs, ['status' => 'approved', 'updated_at' => current_time('mysql', true)],
            ['id' => (int) $state['job']['id'], 'status' => $state['job']['status']]);
        wp_send_json_success(['job_uuid' => $uuid, 'item_id' => $itemId, 'version' => $exact, 'status' => 'pending']);
    }
}
