<?php
/** Administrator-only management of component purchase and subscription rights. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class EntitlementAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_entitlements_list', [$this, 'listing']);
        add_action('wp_ajax_projectpress_sbom_entitlements_save', [$this, 'save']);
        add_action('wp_ajax_projectpress_sbom_commercial_list', [$this, 'commercial_listing']);
    }
    private function authorised(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false) || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Administrator permission required.'], 403);
        }
    }
    public function listing(): void {
        $this->authorised();
        $componentId = absint($_POST['component_id'] ?? 0);
        if (!$componentId) { wp_send_json_error(['message' => 'Select a component.'], 400); }
        $rows = DBHelper::get_results('component_entitlements', ['component_id' => $componentId], '*', 'id DESC', 200);
        wp_send_json_success(['items' => $rows]);
    }
    /** Filtered, bounded administration listing across components; no untrusted SQL fragments. */
    public function commercial_listing(): void {
        $this->authorised();
        $view = sanitize_key((string) wp_unslash($_POST['view'] ?? 'purchases'));
        $status = sanitize_key((string) wp_unslash($_POST['status'] ?? 'all'));
        if (!in_array($view, ['purchases', 'subscriptions'], true) || !in_array($status, ['all', 'pending', 'active', 'expired', 'revoked'], true)) {
            wp_send_json_error(['message' => 'Invalid commercial listing filter.'], 400);
        }
        $componentId = absint($_POST['component_id'] ?? 0);
        $where = [];
        if ($componentId) { $where['component_id'] = $componentId; }
        if ($status !== 'all') { $where['status'] = $status; }
        // Bound the query before filtering models; do not construct dynamic SQL from user input.
        $rows = DBHelper::get_results('component_entitlements', $where, '*', 'id DESC', 500);
        $models = $view === 'subscriptions' ? ['subscription'] : ['single_purchase', 'single_purchase_restricted', 'perpetual_reusable'];
        $items = array_values(array_filter(is_array($rows) ? $rows : [], static function ($row) use ($models): bool {
            return is_array($row) && in_array($row['commercial_model'] ?? '', $models, true);
        }));
        wp_send_json_success(['items' => $items, 'view' => $view, 'limited' => count($rows ?: []) >= 500]);
    }
    public function save(): void {
        $this->authorised();
        $input = [];
        foreach (['component_id', 'component_version_id', 'project_id', 'commercial_model', 'scope', 'status', 'restrictions_approved', 'valid_from', 'valid_until', 'purchase_reference', 'vendor_id', 'cost_minor', 'currency'] as $field) {
            if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
                $input[$field] = wp_unslash($_POST[$field]);
            }
        }
        $result = (new EntitlementManagementService())->save($input, absint($_POST['id'] ?? 0));
        if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], 400); }
        wp_send_json_success($result);
    }
}
