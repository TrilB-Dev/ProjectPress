<?php
/** Administrator-only, project-scoped SPDX 2.3 JSON export endpoint. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Project\Composition\ComponentService;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use ProjectPress\Includes\Project\Composition\ProjectComponentRepository;
use ProjectPress\Includes\Project\Composition\ComponentDependencyRepository;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
if (!defined('ABSPATH')) { exit; }
final class ProjectSPDXExportAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_spdx_export', [$this, 'export']);
    }
    public function export(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false) || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Administrator access required.'], 403);
        }
        $projectId = absint($_POST['project_id'] ?? 0);
        $projects = new ProjectRepository();
        $project = $projectId ? $projects->find($projectId) : null;
        $permissions = new ProjectPermissions();
        if (!$project || !$permissions->can_edit($project)) {
            wp_send_json_error(['message' => 'Project not found or access denied.'], 403);
        }
        $integrity = (new ProjectSBOMIntegrityAudit())->inspect($projectId);
        if (is_wp_error($integrity)) {
            wp_send_json_error(['message' => $integrity->get_error_message()], 422);
        }
        if (!empty($integrity['issue_count'])) {
            wp_send_json_error([
                'message' => 'Project SBOM contains missing or duplicate component references. Resolve these before exporting.',
                'integrity' => $integrity,
            ], 422);
        }
        $service = new ComponentService(
            new ComponentLibraryRepository(), new ComponentVersionRepository(),
            new ProjectComponentRepository(), new ComponentDependencyRepository(),
            $projects, $permissions
        );
        $snapshot = $service->snapshot($projectId);
        if (($snapshot['total'] ?? -1) !== ($integrity['valid_count'] ?? -2)) {
            wp_send_json_error(['message' => 'Project assignments changed while preparing the export. Please retry.'], 409);
        }
        $result = (new ProjectSPDXExportAdapter())->export($projectId, $snapshot);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()], 422);
        }
        if (empty($result['json'])) {
            wp_send_json_error(['message' => 'SPDX serializer returned no document.'], 422);
        }
        wp_send_json_success(['filename' => 'project-' . $projectId . '-sbom.spdx.json', 'json' => $result['json'], 'validation' => $result['validation'] ?? []]);
    }
}
