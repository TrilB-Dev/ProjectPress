<?php
/** AJAX match preview: no writes and no project assignments. */
namespace ProjectPress\Includes\Project\Composition\Import;

if (!defined('ABSPATH')) { exit; }

final class ImportMatchAjaxController {
    public function __construct(private ImportJobStore $jobs, private ImportMatchPlanner $planner) {}

    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_import_match', [$this, 'match']);
    }

    public function match(): void {
        check_ajax_referer('projectpress_sbom_import', 'nonce');
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            wp_send_json_error(['message' => 'Insufficient permissions.'], 403);
        }
        $id = sanitize_text_field((string) wp_unslash($_POST['job_id'] ?? ''));
        $job = $this->jobs->get($id);
        if (is_wp_error($job)) {
            wp_send_json_error(['message' => $job->get_error_message()], 400);
        }
        if (!in_array((string) ($job['status'] ?? ''), ['analysed', 'matched'], true)) {
            wp_send_json_error(['message' => 'Analyse the manifest before matching.'], 409);
        }
        $matches = $this->planner->preview((array) ($job['items'] ?? []));
        $updated = $this->jobs->update($id, [
            'status' => 'matched', 'step' => 'match', 'results' => $matches,
        ]);
        if (is_wp_error($updated)) {
            wp_send_json_error(['message' => $updated->get_error_message()], 400);
        }
        wp_send_json_success(['job_id' => $id, 'matches' => $matches]);
    }
}
