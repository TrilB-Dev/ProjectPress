<?php
/** Read-only matching for persisted manifest jobs; does not alter job approval. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
if (!defined('ABSPATH')) { exit; }
final class PersistentManifestMatchAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_manifest_match', [$this, 'match']);
    }
    public function match(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false)
            || (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others'))) {
            wp_send_json_error(['message' => 'Not authorised.'], 403);
        }
        $uuid = sanitize_text_field((string) wp_unslash($_POST['job_uuid'] ?? ''));
        if (!wp_is_uuid($uuid)) { wp_send_json_error(['message' => 'Invalid import job.'], 400); }
        $state = (new PersistentManifestQueue())->status($uuid);
        if (is_wp_error($state)) { wp_send_json_error(['message' => $state->get_error_message()], 403); }
        $planner = new ImportMatchPlanner(new ComponentLibraryRepository(), new ComponentVersionRepository());
        $matches = $planner->preview((array) $state['items']);
        $counts = [];
        foreach ($matches as $match) { $key = $match['status']; $counts[$key] = ($counts[$key] ?? 0) + 1; }
        wp_send_json_success(['job_uuid' => $uuid, 'matches' => $matches, 'counts' => $counts]);
    }
}
