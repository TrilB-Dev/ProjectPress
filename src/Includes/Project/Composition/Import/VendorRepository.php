<?php
/** Vendor definitions and component source references. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class VendorRepository {
    public function all(): array { return DBHelper::get_all('component_vendors', [], '*', 'name ASC'); }
    public function find(int $id): ?array {
        $row = DBHelper::get_by_id('component_vendors', absint($id));
        return is_array($row) ? $row : null;
    }
    public function save(array $data, int $id = 0): array|WP_Error {
        if (!current_user_can('manage_options')) { return new WP_Error('vendor_forbidden', 'Vendor management requires administrator permission.'); }
        $slug = sanitize_key((string) ($data['slug'] ?? ''));
        $name = sanitize_text_field((string) ($data['name'] ?? ''));
        $adapter = sanitize_key((string) ($data['adapter'] ?? 'manual'));
        if (!$slug || !$name || !in_array($adapter, ['manual', 'npm', 'packagist', 'wordpress', 'github', 'website'], true)) {
            return new WP_Error('vendor_invalid', 'Invalid vendor definition.');
        }
        $row = ['slug' => $slug, 'name' => $name, 'kind' => sanitize_key((string) ($data['kind'] ?? 'registry')),
            'adapter' => $adapter, 'website_url' => esc_url_raw((string) ($data['website_url'] ?? '')),
            'enabled' => !empty($data['enabled']) ? 1 : 0, 'updated_at' => current_time('mysql', true)];
        if ($id) {
            $ok = DBHelper::update('component_vendors', $row, ['id' => $id]);
            return $ok ? (array) $this->find($id) : new WP_Error('vendor_update_failed', 'Could not update vendor.');
        }
        $row['created_at'] = current_time('mysql', true);
        $newId = DBHelper::insert('component_vendors', $row);
        return $newId ? (array) $this->find((int) $newId) : new WP_Error('vendor_create_failed', 'Could not create vendor.');
    }
}
