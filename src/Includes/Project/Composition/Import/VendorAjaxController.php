<?php
/** Admin-only vendor management and safe public registry connectivity checks. */
namespace ProjectPress\Includes\Project\Composition\Import;
if (!defined('ABSPATH')) { exit; }
final class VendorAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_vendors_list', [$this, 'listing']);
        add_action('wp_ajax_projectpress_sbom_vendors_save', [$this, 'save']);
        add_action('wp_ajax_projectpress_sbom_vendor_test', [$this, 'test_connection']);
    }
    private function authorised(): void {
        if (!check_ajax_referer('projectpress_sbom_import', 'nonce', false) || !current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Administrator access and a valid nonce are required.'], 403);
        }
    }
    public function listing(): void {
        $this->authorised();
        wp_send_json_success(['vendors' => (new VendorRepository())->all()]);
    }
    public function save(): void {
        $this->authorised();
        $fields = ['slug', 'name', 'kind', 'website_url', 'adapter', 'enabled'];
        $input = [];
        foreach ($fields as $field) {
            if (isset($_POST[$field]) && is_scalar($_POST[$field])) {
                $input[$field] = sanitize_text_field((string) wp_unslash($_POST[$field]));
            }
        }
        $result = (new VendorRepository())->save($input, absint($_POST['id'] ?? 0));
        if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], 400); }
        wp_send_json_success(['vendor' => $result]);
    }
    public function test_connection(): void {
        $this->authorised();
        $id = absint($_POST['id'] ?? 0);
        if (!$id) { wp_send_json_error(['message' => 'Save the vendor before testing.'], 400); }
        $vendor = (new VendorRepository())->find($id);
        if (!$vendor) { wp_send_json_error(['message' => 'Vendor not found.'], 404); }
        $adapter = sanitize_key((string) ($vendor['adapter'] ?? ''));
        // Never fetch administrator-supplied vendor URLs. Fixed HTTPS endpoints avoid SSRF.
        $endpoints = [
            'npm' => 'https://<scrubbed-url-domain>/-/ping',
            'packagist' => 'https://<scrubbed-url-domain>/packages/list.json',
            'wordpress' => 'https://<scrubbed-url-domain>/plugins/info/1.2/?action=query_plugins&request%5Bper_page%5D=1',
        ];
        if (!isset($endpoints[$adapter])) {
            wp_send_json_success(['status' => 'not_applicable', 'message' => 'This adapter has no unauthenticated public registry health check.']);
        }
        $response = wp_safe_remote_get($endpoints[$adapter], [
            'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 2048,
            'headers' => ['Accept' => 'application/json'],
        ]);
        if (is_wp_error($response)) {
            wp_send_json_error(['message' => 'Registry connection failed: ' . $response->get_error_message()], 502);
        }
        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            wp_send_json_error(['message' => 'Registry returned HTTP ' . $code . '.'], 502);
        }
        wp_send_json_success(['status' => 'reachable', 'message' => 'Public registry responded successfully.', 'http_status' => $code]);
    }
}
