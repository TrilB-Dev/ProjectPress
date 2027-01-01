<?php
/** Administrator-only canonical identity migration AJAX endpoints. */
namespace ProjectPress\Includes\Project\Composition\Import;
if (!defined('ABSPATH')) { exit; }
final class CanonicalIdentityAjaxController {
    public static function register(): void {
        add_action('wp_ajax_projectpress_sbom_identity_preview', [self::class, 'preview']);
        add_action('wp_ajax_projectpress_sbom_identity_apply', [self::class, 'apply']);
    }
    private static function authorise(): void {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Administrator access required.'], 403);
        }
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false)) {
            wp_send_json_error(['message' => 'Invalid request nonce.'], 403);
        }
    }
    public static function preview(): void {
        self::authorise();
        $result = (new CanonicalIdentityBackfill())->preview();
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()], 400);
        }
        wp_send_json_success($result);
    }
    public static function apply(): void {
        self::authorise();
        if (sanitize_text_field((string) wp_unslash($_POST['confirm'] ?? '')) !== 'BACKFILL') {
            wp_send_json_error(['message' => 'Explicit migration confirmation required.'], 400);
        }
        $limit = min(100, max(1, absint($_POST['limit'] ?? 50)));
        $result = (new CanonicalIdentityBackfill())->apply($limit);
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()], 400);
        }
        wp_send_json_success($result);
    }
}
