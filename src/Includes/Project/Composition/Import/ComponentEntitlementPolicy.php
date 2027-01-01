<?php
/**
 * Pure entitlement decision helper. This does not grant licences or change assignments.
 * A paid entitlement must be independently verified before being passed here.
 */
namespace ProjectPress\Includes\Project\Composition\Import;

if (!defined('ABSPATH')) { exit; }

final class ComponentEntitlementPolicy {
    public const FREE = 'free';
    public const FREE_RESTRICTED = 'free_restricted';
    public const SINGLE_USE = 'single_purchase';
    public const SINGLE_USE_RESTRICTED = 'single_purchase_restricted';
    public const REUSABLE = 'perpetual_reusable';
    public const SUBSCRIPTION = 'subscription';

    /**
     * @param array $rights Verified rights record, not raw user input.
     * @return array{allowed:bool,reason:string,scope:string}
     */
    public function evaluate(string $model, int $projectId, array $rights = [], int $at = 0): array {
        $at = $at > 0 ? $at : time();
        if ($projectId <= 0) { return $this->deny('A project is required.'); }
        if ($model === self::FREE) {
            return ['allowed' => true, 'reason' => 'Free component available globally.', 'scope' => 'global'];
        }
        // Free with limitations must be manually approved for the project.
        if ($model === self::FREE_RESTRICTED) {
            return !empty($rights['restrictions_approved']) && (int) ($rights['project_id'] ?? 0) === $projectId
                ? ['allowed' => true, 'reason' => 'Restrictions approved for project.', 'scope' => 'project']
                : $this->deny('Free usage restrictions require review.');
        }
        if (!in_array($model, [self::SINGLE_USE, self::SINGLE_USE_RESTRICTED, self::REUSABLE, self::SUBSCRIPTION], true)) {
            return $this->deny('Unknown commercial model.');
        }
        if (empty($rights['verified']) || ($rights['status'] ?? '') !== 'active') {
            return $this->deny('A verified active entitlement is required.');
        }
        $from = (int) ($rights['valid_from'] ?? 0);
        $until = (int) ($rights['valid_until'] ?? 0);
        if (($from > 0 && $at < $from) || ($until > 0 && $at > $until)) {
            return $this->deny('Entitlement is outside its valid period.');
        }
        if ($model === self::REUSABLE && ($rights['scope'] ?? '') === 'global') {
            return ['allowed' => true, 'reason' => 'Verified reusable entitlement.', 'scope' => 'global'];
        }
        $coversProject = (int) ($rights['project_id'] ?? 0) === $projectId;
        if ($model === self::SUBSCRIPTION && ($rights['scope'] ?? '') === 'global') { $coversProject = true; }
        if (!$coversProject) { return $this->deny('Entitlement does not cover this project.'); }
        if ($model === self::SINGLE_USE_RESTRICTED && empty($rights['restrictions_approved'])) {
            return $this->deny('Purchase restrictions require review.');
        }
        return ['allowed' => true, 'reason' => 'Verified project entitlement.', 'scope' => 'project'];
    }

    private function deny(string $reason): array {
        return ['allowed' => false, 'reason' => $reason, 'scope' => 'project'];
    }
}
