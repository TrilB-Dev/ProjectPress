<?php
/** Persistent commercial rights lookup. Records must be created by authorised purchase management. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class EntitlementRepository {
    public function for_component(int $componentId): array {
        return DBHelper::get_all('component_entitlements', ['component_id' => absint($componentId)], '*', 'id DESC');
    }
    public function check(int $componentId, int $projectId, string $model, ?int $versionId = null): array {
        $policy = new ComponentEntitlementPolicy();
        if ($model === ComponentEntitlementPolicy::FREE) { return $policy->evaluate($model, $projectId); }
        foreach ($this->for_component($componentId) as $row) {
            if (!empty($row['component_version_id']) && (int) $row['component_version_id'] !== $versionId) { continue; }
            $from = !empty($row['valid_from']) ? strtotime($row['valid_from'] . ' UTC') : 0;
            $until = !empty($row['valid_until']) ? strtotime($row['valid_until'] . ' UTC') : 0;
            $decision = $policy->evaluate($model, $projectId, [
                'verified' => true,
                'status' => (string) $row['status'],
                'project_id' => (int) ($row['project_id'] ?? 0),
                'scope' => (string) $row['scope'],
                'restrictions_approved' => (bool) $row['restrictions_approved'],
                'valid_from' => $from ?: 0,
                'valid_until' => $until ?: 0,
            ]);
            if ($decision['allowed']) { return $decision; }
        }
        return ['allowed' => false, 'reason' => 'No applicable active entitlement found.', 'scope' => 'project'];
    }
}
