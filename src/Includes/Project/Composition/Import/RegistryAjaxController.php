<?php
/** Public registry metadata lookup for the import wizard (admin-only AJAX). */
namespace ProjectPress\Includes\Project\Composition\Import;

if (!defined('ABSPATH')) { exit; }

final class RegistryAjaxController {
    public function __construct(
        private NpmRegistryAdapter $npm,
        private PackagistRegistryAdapter $packagist,
    ) {}

    /** Register from existing ProjectPress admin bootstrap. */
    public function register(): void {
        add_action('wp_ajax_projectpress_sbom_registry_search', [$this, 'search']);
        add_action('wp_ajax_projectpress_sbom_registry_fetch', [$this, 'fetch']);
    }

    private function adapter(): RegistryAdapterInterface {
        check_ajax_referer('projectpress_sbom_import', 'nonce');
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            wp_send_json_error(['message' => 'Insufficient permissions.'], 403);
        }
        $registry = sanitize_key((string) wp_unslash($_POST['registry'] ?? ''));
        if (!in_array($registry, ['npm', 'packagist'], true)) {
            wp_send_json_error(['message' => 'Unsupported registry.'], 400);
        }
        return $registry === 'npm' ? $this->npm : $this->packagist;
    }

    public function search(): void {
        $adapter = $this->adapter();
        $query = sanitize_text_field((string) wp_unslash($_POST['query'] ?? ''));
        $page = max(1, min(100, absint($_POST['page_number'] ?? 1)));
        if (strlen($query) < 2 || strlen($query) > 120) {
            wp_send_json_error(['message' => 'Enter a search term between 2 and 120 characters.'], 400);
        }
        $key = 'pp_sbom_search_' . md5(get_class($adapter) . ':' . $query . ':' . $page);
        $result = get_transient($key);
        if ($result === false) {
            $result = $adapter->search($query, $page);
            if (!is_wp_error($result)) { set_transient($key, $result, 15 * MINUTE_IN_SECONDS); }
        }
        $this->respond($result);
    }

    public function fetch(): void {
        $adapter = $this->adapter();
        $package = sanitize_text_field((string) wp_unslash($_POST['package'] ?? ''));
        $version = sanitize_text_field((string) wp_unslash($_POST['version'] ?? ''));
        if ($package === '' || strlen($package) > 255 || strlen($version) > 100) {
            wp_send_json_error(['message' => 'Invalid package or version.'], 400);
        }
        $key = 'pp_sbom_fetch_' . md5(get_class($adapter) . ':' . $package . ':' . $version);
        $result = get_transient($key);
        if ($result === false) {
            $result = $adapter->fetch($package, $version !== '' ? $version : null);
            if (!is_wp_error($result)) { set_transient($key, $result, HOUR_IN_SECONDS); }
        }
        $this->respond($result);
    }

    private function respond($result): void {
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message(), 'code' => $result->get_error_code()], 400);
        }
        wp_send_json_success($result);
    }
}
