<?php
/** Read-only preview of component/version matches. Never writes or assigns records. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;

if (!defined('ABSPATH')) { exit; }

final class ImportMatchPlanner {
    public function __construct(
        private ComponentLibraryRepository $components,
        private ComponentVersionRepository $versions,
    ) {}

    /**
     * Current schema only has a component slug, not canonical ecosystem identity.
     * Therefore this planner never treats a slug match as verified: it flags it for review.
     * @param array $items Output items from ManifestAnalyser.
     */
    public function preview(array $items): array {
        $rows = [];
        foreach ($items as $item) {
            if (!is_array($item)) { continue; }
            $ecosystem = (string) ($item['ecosystem'] ?? '');
            $name = (string) ($item['package_name'] ?? '');
            $version = $item['exact_version'] ?? null;
            if (!in_array($ecosystem, ['npm', 'composer'], true) || $name === '') { continue; }
            $status = $version === null ? 'unresolved_version' : 'new_component';
            $candidate = $this->components->find_by_slug(sanitize_title($name));
            $candidateId = $candidate ? $candidate->get_id() : null;
            $versionId = null;
            if ($candidate) {
                $status = 'identity_review';
                if (is_string($version) && $version !== '') {
                    $existingVersion = $this->versions->find_by_component_and_version($candidateId, $version);
                    $versionId = $existingVersion ? $existingVersion->get_id() : null;
                }
            }
            $rows[] = [
                'ecosystem' => $ecosystem, 'package_name' => $name,
                'scope' => (string) ($item['scope'] ?? 'runtime'),
                'requested_constraint' => $item['requested_constraint'] ?? null,
                'exact_version' => $version, 'status' => $status,
                'candidate_component_id' => $candidateId,
                'candidate_version_id' => $versionId,
                'requires_review' => $status !== 'new_component',
            ];
        }
        return $rows;
    }
}
