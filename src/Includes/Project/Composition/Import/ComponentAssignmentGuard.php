<?php
/** Commercial assignment gate. Unknown rights are never treated as free. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ComponentAssignmentGuard {
    public function __construct(
        private ComponentLibraryRepository $components,
        private ComponentVersionRepository $versions,
        private EntitlementRepository $entitlements = new EntitlementRepository()
    ) {}

    public function check(int $projectId, int $versionId): array|WP_Error {
        $version = $this->versions->find($versionId);
        if (!$version) {
            return new WP_Error('projectpress_component_version_not_found', 'Component version not found.');
        }
        $component = $this->components->find($version->get_component_id());
        if (!$component) {
            return new WP_Error('projectpress_component_not_found', 'Component not found.');
        }
        $records = $this->entitlements->for_component($component->get_id());
        $models = array_unique(array_filter(array_map(
            static fn(array $row): string => (string) ($row['commercial_model'] ?? ''), $records
        )));
        // An explicitly classified component can be free without a purchase record.
        // The classification must originate in stored component data, never AJAX input.
        $data = $component->to_array();
        $model = (string) ($data['commercial_model'] ?? '');
        if ($model === '' && count($models) === 1) {
            $model = reset($models);
        }
        if ($model === '') {
            return new WP_Error('projectpress_entitlement_unclassified', 'Classify component usage rights before assigning it to a project.');
        }
        $decision = $this->entitlements->check($component->get_id(), $projectId, $model, $versionId);
        if (empty($decision['allowed'])) {
            return new WP_Error('projectpress_entitlement_denied', (string) ($decision['reason'] ?? 'Usage rights do not permit this assignment.'));
        }
        return $decision;
    }
}
