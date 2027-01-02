<?php
/** Read-only integrity checks for project component assignments. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Project\Composition\ProjectComponentRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ProjectSBOMIntegrityAudit {
    public function inspect(int $projectId): array|WP_Error {
        if ($projectId <= 0) {
            return new WP_Error('projectpress_sbom_project_invalid', 'A valid project is required.');
        }
        $assignments = (new ProjectComponentRepository())->for_project($projectId);
        $versions = new ComponentVersionRepository();
        $components = new ComponentLibraryRepository();
        $issues = [];
        $seen = [];
        $valid = 0;
        foreach ($assignments as $assignment) {
            $assignmentId = $assignment->get_id();
            $versionId = $assignment->get_component_version_id();
            $version = $versions->find($versionId);
            if (!$version) {
                $issues[] = ['assignment_id' => $assignmentId, 'version_id' => $versionId, 'code' => 'missing_version'];
                continue;
            }
            $component = $components->find($version->get_component_id());
            if (!$component) {
                $issues[] = ['assignment_id' => $assignmentId, 'version_id' => $versionId, 'code' => 'missing_component'];
                continue;
            }
            $key = $versionId . ':' . (string) ($assignment->to_array()['scope'] ?? '');
            if (isset($seen[$key])) {
                $issues[] = ['assignment_id' => $assignmentId, 'version_id' => $versionId, 'code' => 'duplicate_version_scope'];
            }
            $seen[$key] = true;
            $valid++;
        }
        return ['project_id' => $projectId, 'assignment_count' => count($assignments), 'valid_count' => $valid,
            'issue_count' => count($issues), 'issues' => $issues];
    }
}
