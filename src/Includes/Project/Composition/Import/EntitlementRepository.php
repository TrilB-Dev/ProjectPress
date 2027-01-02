<?php
/** Persistent commercial rights lookup. No classification alone grants rights. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class EntitlementRepository {
    public function for_component(int $componentId): array {
        return DBHelper::get_all('component_entitlements', ['component_id' => absint($componentId)], '*', 'id DESC');
    }
    public function check(int $componentId, int $projectId, string $model, ?int $versionId = null): array {
        $policy = new ComponentEntitlementPolicy();
        foreach ($this->for_component($componentId) as $row) {
            if ((string) ($row['commercial_model'] ?? '') !== $model) { continue; }
            if (!empty($row['component_version_id']) && (int) $row['component_version_id'] !== $versionId) { continue; }
            if ((string) ($row['status'] ?? '') !== 'active') { continue; }
            $from = !empty($row['valid_from']) ? strtotime($row['valid_from'] . ' UTC') : 0;
            $until = !empty($row['valid_until']) ? strtotime($row['valid_until'] . ' UTC') : 0;
            if ((!empty($row['valid_from']) && !$from) || (!empty($row['valid_until']) && !$until)) { continue; }
            $now = time();
            if (($from && $from > $now) || ($until && $until <= $now)) { continue; }
            // Free rights are global only when explicitly recorded as active and global.
            if ($model === ComponentEntitlementPolicy::FREE && ($row['scope'] ?? '') !== 'global') { continue; }
            $decision = $policy->evaluate($model, $projectId, [
                'verified' => true, 'status' => (string) $row['status'],
                'project_id' => (int) ($row['project_id'] ?? 0),
                'scope' => (string) $row['scope'],
                'restrictions_approved' => (bool) ($row['restrictions_approved'] ?? false),
                'valid_from' => $from ?: 0, 'valid_until' => $until ?: 0,
            ]);
            if (!empty($decision['allowed'])) { return $decision; }
        }
        return ['allowed' => false, 'reason' => 'No applicable active entitlement found.', 'scope' => 'project'];
    }
}
