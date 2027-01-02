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
        if (!$version) { return new WP_Error('projectpress_component_version_not_found', 'Component version not found.'); }
        $component = $this->components->find($version->get_component_id());
        if (!$component) { return new WP_Error('projectpress_component_not_found', 'Component not found.'); }
        $data = $component->to_array();
        $classified = sanitize_key((string) ($data['commercial_model'] ?? ''));
        $records = $this->entitlements->for_component($component->get_id());
        // An explicit stored classification takes precedence over purchase records.
        if ($classified !== '') {
            $decision = $this->entitlements->check($component->get_id(), $projectId, $classified, $versionId);
            return !empty($decision['allowed']) ? $decision : new WP_Error('projectpress_entitlement_denied', (string) ($decision['reason'] ?? 'Usage rights denied.'));
        }
        if (!$records) { return new WP_Error('projectpress_entitlement_unclassified', 'Classify component usage rights before assigning it.'); }
        // Multiple purchases can legitimately have different scopes/models. Never
        // infer a single model from the first record; evaluate every stored right.
        $models = array_unique(array_filter(array_map(static fn(array $row): string => (string) ($row['commercial_model'] ?? ''), $records)));
        foreach ($models as $model) {
            $decision = $this->entitlements->check($component->get_id(), $projectId, $model, $versionId);
            if (!empty($decision['allowed'])) { return $decision; }
        }
        return new WP_Error('projectpress_entitlement_denied', 'No applicable active entitlement permits this assignment.');
    }
}
