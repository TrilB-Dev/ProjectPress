<?php
/** Admin-only vendor listing and updates. */
namespace ProjectPress\Includes\Project\Composition\Import;
if (!defined('ABSPATH')) { exit; }
final class VendorAjaxController {
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_vendors_list', [$this, 'listing']);
        add_action('wp_ajax_projectpress_sbom_vendors_save', [$this, 'save']);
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
}
