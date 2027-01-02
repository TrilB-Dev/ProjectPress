<?php
/** Commercial assignment gate. Ambiguous and unknown rights fail closed. */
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
        if ($projectId <= 0 || $versionId <= 0) { return new WP_Error('projectpress_assignment_invalid', 'A project and component version are required.'); }
        $version = $this->versions->find($versionId);
        if (!$version) { return new WP_Error('projectpress_component_version_not_found', 'Component version not found.'); }
        $component = $this->components->find($version->get_component_id());
        if (!$component) { return new WP_Error('projectpress_component_not_found', 'Component not found.'); }
        $data = $component->to_array();
        $classified = sanitize_key((string) ($data['commercial_model'] ?? ''));
        $records = $this->entitlements->for_component($component->get_id());
        $models = array_values(array_unique(array_filter(array_map(static fn(array $row): string => (string) ($row['commercial_model'] ?? ''), $records))));
        if ($classified === '') {
            if (count($models) !== 1) {
                return new WP_Error('projectpress_entitlement_unclassified', 'Set a single explicit commercial classification before assigning this component.');
            }
            $classified = $models[0];
        }
        if (!in_array($classified, [
            ComponentEntitlementPolicy::FREE, 'free_restricted', 'single_purchase',
            'single_purchase_restricted', 'perpetual_reusable', 'subscription',
        ], true)) {
            return new WP_Error('projectpress_entitlement_unclassified', 'Unsupported commercial classification.');
        }
        $decision = $this->entitlements->check($component->get_id(), $projectId, $classified, $versionId);
        return !empty($decision['allowed']) ? $decision : new WP_Error('projectpress_entitlement_denied', (string) ($decision['reason'] ?? 'Usage rights denied.'));
    }
}
