<?php
/** Administrator-confirmed subscription renewals; never auto-activates unpaid rights. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
if (!defined('ABSPATH')) { exit; }
final class SubscriptionRenewalAjaxController {
    public function register(): void { add_action('wp_ajax_projectpress_sbom_subscription_renew', [$this, 'renew']); }
    public function renew(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false) || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Administrator permission required.'], 403);
        }
        $id = absint($_POST['id'] ?? 0);
        $date = sanitize_text_field((string) wp_unslash($_POST['valid_until'] ?? ''));
        $reference = sanitize_text_field((string) wp_unslash($_POST['purchase_reference'] ?? ''));
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date, new \DateTimeZone('UTC'));
        if (!$id || !$dt || $dt->format('Y-m-d H:i:s') !== $date || $reference === '') {
            wp_send_json_error(['message' => 'Provide an exact UTC expiry and renewal reference.'], 400);
        }
        $row = DBHelper::get_by_id('component_entitlements', $id);
        if (!$row || $row['commercial_model'] !== 'subscription' || $row['status'] === 'revoked') {
            wp_send_json_error(['message' => 'No renewable subscription found.'], 404);
        }
        if (!empty($row['valid_until']) && strcmp($date, $row['valid_until']) <= 0) {
            wp_send_json_error(['message' => 'Renewal must extend the existing expiry.'], 400);
        }
        if (!empty($row['valid_from']) && strcmp($date, $row['valid_from']) <= 0) {
            wp_send_json_error(['message' => 'Expiry must follow the start date.'], 400);
        }
        if ($dt->getTimestamp() <= time()) {
            wp_send_json_error(['message' => 'Renewal expiry must be in the future.'], 400);
        }
        if ((string) wp_unslash($_POST['verified'] ?? '') !== 'yes') {
            wp_send_json_error(['message' => 'Confirm that the renewal has been verified.'], 400);
        }
        // Recheck before saving; nullable valid_until must not be used as an equality WHERE predicate.
        $latest = DBHelper::get_by_id('component_entitlements', $id);
        if (!$latest || $latest['status'] === 'revoked' || $latest['commercial_model'] !== 'subscription'
            || ($latest['valid_until'] ?? null) !== ($row['valid_until'] ?? null)) {
            wp_send_json_error(['message' => 'Subscription changed. Reload before renewing.'], 409);
        }
        $ok = DBHelper::update('component_entitlements', [
            'valid_until' => $date, 'purchase_reference' => $reference,
            'status' => 'active', 'updated_at' => current_time('mysql', true),
        ], ['id' => $id, 'commercial_model' => 'subscription', 'status' => $row['status']]);
        if (!$ok) { wp_send_json_error(['message' => 'Renewal could not be saved.'], 409); }
        wp_send_json_success(['id' => $id, 'valid_until' => $date, 'status' => 'active']);
    }
}
