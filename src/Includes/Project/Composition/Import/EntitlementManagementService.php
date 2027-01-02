<?php
/** Authorised persistence for purchases, subscriptions and commercial usage rights. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class EntitlementManagementService {
    private const MODELS = ['free', 'free_restricted', 'single_purchase', 'single_purchase_restricted', 'perpetual_reusable', 'subscription'];
    public function save(array $input, int $id = 0): array|WP_Error {
        if (!current_user_can('manage_options')) { return new WP_Error('projectpress_entitlement_forbidden', 'Only administrators can manage commercial entitlements.'); }
        $componentId = absint($input['component_id'] ?? 0);
        $versionId = absint($input['component_version_id'] ?? 0);
        $model = sanitize_key((string) ($input['commercial_model'] ?? ''));
        $scope = sanitize_key((string) ($input['scope'] ?? 'project'));
        $status = sanitize_key((string) ($input['status'] ?? 'pending'));
        $projectId = absint($input['project_id'] ?? 0);
        if (!$componentId || !in_array($model, self::MODELS, true) || !in_array($scope, ['global', 'project'], true) || !in_array($status, ['pending', 'active', 'expired', 'revoked'], true)) {
            return new WP_Error('projectpress_entitlement_invalid', 'Invalid entitlement classification.');
        }
        if (!DBHelper::get_by_id('component_library', $componentId)) { return new WP_Error('projectpress_entitlement_component_missing', 'Component does not exist.'); }
        if ($versionId) {
            $version = DBHelper::get_by_id('component_versions', $versionId);
            if (!$version || (int) ($version['component_id'] ?? 0) !== $componentId) { return new WP_Error('projectpress_entitlement_version_mismatch', 'Version does not belong to this component.'); }
        }
        if ($scope === 'project' && !$projectId) { return new WP_Error('projectpress_entitlement_project_required', 'Project-specific entitlements require a project.'); }
        if (in_array($model, ['single_purchase', 'single_purchase_restricted', 'free_restricted'], true) && $scope !== 'project') {
            return new WP_Error('projectpress_entitlement_scope_invalid', 'Restricted or single-use rights require project scope.');
        }
        if ($model === 'free' && $scope !== 'global') { return new WP_Error('projectpress_entitlement_free_scope', 'Unrestricted free rights must be global.'); }
        $from = $this->date($input['valid_from'] ?? null);
        $until = $this->date($input['valid_until'] ?? null);
        if ($from instanceof WP_Error) { return $from; }
        if ($until instanceof WP_Error) { return $until; }
        if ($from && $until && strcmp($from, $until) > 0) { return new WP_Error('projectpress_entitlement_dates', 'Expiry must not precede the start date.'); }
        if ($model === 'subscription' && !$until) { return new WP_Error('projectpress_subscription_expiry_required', 'Subscriptions require an expiry date.'); }
        $reference = sanitize_text_field((string) ($input['purchase_reference'] ?? ''));
        if ($status === 'active' && in_array($model, ['single_purchase', 'single_purchase_restricted', 'perpetual_reusable', 'subscription'], true) && $reference === '') {
            return new WP_Error('projectpress_entitlement_evidence_required', 'Active paid entitlements require a purchase or subscription reference.');
        }
        if ($status === 'active' && $until && strcmp($until, current_time('mysql', true)) <= 0) {
            return new WP_Error('projectpress_entitlement_expired', 'An expired entitlement cannot be activated.');
        }
        $currency = strtoupper(sanitize_text_field((string) ($input['currency'] ?? 'GBP')));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) { return new WP_Error('projectpress_entitlement_currency', 'Invalid currency code.'); }
        $cost = filter_var($input['cost_minor'] ?? 0, FILTER_VALIDATE_INT);
        if ($cost === false || $cost < 0) { return new WP_Error('projectpress_entitlement_cost', 'Cost must be a non-negative amount in minor units.'); }
        $row = [
            'component_id' => $componentId, 'component_version_id' => $versionId ?: null,
            'project_id' => $scope === 'global' ? null : $projectId, 'commercial_model' => $model,
            'scope' => $scope, 'status' => $status,
            'restrictions_approved' => !empty($input['restrictions_approved']) ? 1 : 0,
            'valid_from' => $from, 'valid_until' => $until, 'purchase_reference' => $reference,
            'vendor_id' => absint($input['vendor_id'] ?? 0) ?: null,
            'cost_minor' => $cost, 'currency' => $currency, 'updated_at' => current_time('mysql', true),
        ];
        if ($id) {
            $old = DBHelper::get_by_id('component_entitlements', $id);
            if (!$old || (int) $old['component_id'] !== $componentId) { return new WP_Error('projectpress_entitlement_not_found', 'Entitlement not found for component.'); }
            if ($old['status'] === 'revoked' && $status !== 'revoked') { return new WP_Error('projectpress_entitlement_revoked', 'Revoked rights cannot be reactivated. Create a new verified entitlement.'); }
            $ok = DBHelper::update('component_entitlements', $row, ['id' => $id]);
            return $ok === false ? new WP_Error('projectpress_entitlement_save_failed', 'Unable to update entitlement.') : $row + ['id' => $id];
        }
        $row['created_by'] = get_current_user_id(); $row['created_at'] = current_time('mysql', true);
        $newId = DBHelper::insert('component_entitlements', $row);
        return $newId ? $row + ['id' => (int) $newId] : new WP_Error('projectpress_entitlement_save_failed', 'Unable to create entitlement.');
    }
    private function date(mixed $value): string|null|WP_Error {
        if ($value === null || $value === '') { return null; }
        $value = (string) $value;
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new \DateTimeZone('UTC'));
        if (!$dt || $dt->format('Y-m-d H:i:s') !== $value) { return new WP_Error('projectpress_entitlement_invalid_date', 'Use UTC YYYY-MM-DD HH:MM:SS dates.'); }
        return $value;
    }
}
