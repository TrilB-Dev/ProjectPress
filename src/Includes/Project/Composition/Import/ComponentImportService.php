<?php
/**
 * Explicit, reviewed component/version import. No project assignment or purchase grants.
 * Caller must enforce nonce, capability and CSRF protection at the controller boundary.
 */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
use ProjectPress\Includes\Project\Composition\ComponentService;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ComponentImportService {
    public function __construct(
        private ComponentLibraryRepository $components,
        private ComponentVersionRepository $versions,
        private ComponentService $service,
    ) {}

    /** Import one approved exact registry version; never assign projects or grant purchases. */
    public function import_approved(array $metadata): array|WP_Error {
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            return new WP_Error('projectpress_import_forbidden', 'You cannot import components.');
        }
        $ecosystem = sanitize_key((string) ($metadata['package_manager'] ?? ''));
        $name = trim((string) ($metadata['package_name'] ?? ''));
        $version = trim((string) ($metadata['version'] ?? ''));
        if (!in_array($ecosystem, ['npm', 'composer'], true) || $name === '' || $version === '') {
            return new WP_Error('projectpress_import_invalid', 'An exact package identity and version are required.');
        }
        $valid = $ecosystem === 'npm'
            ? preg_match('~^(?:@[a-zA-Z0-9._-]+/)?[a-zA-Z0-9._-]+$~', $name)
            : preg_match('~^[a-zA-Z0-9._-]+/[a-zA-Z0-9._-]+$~', $name);
        if (!$valid || strlen($name) > 255 || strlen($version) > 100) {
            return new WP_Error('projectpress_import_identity', 'Invalid registry package identity.');
        }

        $context = ['ecosystem' => $ecosystem, 'package_name' => $name, 'version' => $version];
        $metadata = SPDXImportBridge::extend_metadata($metadata, $context);
        // The identity is immutable even when optional extensions enrich the metadata.
        $metadata['package_manager'] = $ecosystem;
        $metadata['package_name'] = $name;
        $metadata['version'] = $version;

        $matches = [];
        foreach ($this->components->all() as $component) {
            foreach ($this->versions->all_for_component($component->get_id()) as $existing) {
                $row = $existing->to_array();
                if (($row['package_manager'] ?? '') === $ecosystem && ($row['package_name'] ?? '') === $name) {
                    $matches[$component->get_id()] = $component;
                }
            }
        }
        if (count($matches) > 1) {
            return new WP_Error('projectpress_import_ambiguous', 'Multiple components share this registry identity; resolve them manually.');
        }
        $component = $matches ? reset($matches) : null;
        $createdComponent = false;
        if (!$component) {
            $slug = sanitize_title($ecosystem . '-' . $name);
            if ($this->components->find_by_slug($slug)) {
                return new WP_Error('projectpress_import_slug_collision', 'Component slug already exists; manual review required.');
            }
            $component = $this->service->create_component([
                'name' => (string) ($metadata['name'] ?? $name),
                'slug' => $slug,
                'description' => (string) ($metadata['description'] ?? ''),
                'type' => 'library',
                'homepage_url' => (string) ($metadata['homepage_url'] ?? ''),
                'status' => 'active',
            ]);
            if (is_wp_error($component)) { return $component; }
            $createdComponent = true;
        }
        $existingVersion = $this->versions->find_by_component_and_version($component->get_id(), $version);
        if ($existingVersion) {
            return ['status' => 'existing', 'component_id' => $component->get_id(), 'version_id' => $existingVersion->get_id()];
        }
        $newVersion = $this->service->create_version($component, [
            'version' => $version,
            'package_manager' => $ecosystem,
            'package_name' => $name,
            'licence_expression' => (string) ($metadata['licence_expression'] ?? ''),
            'download_url' => (string) ($metadata['download_url'] ?? ''),
            'release_date' => substr((string) ($metadata['release_date'] ?? ''), 0, 10),
            'metadata' => ['source_method' => (string) ($metadata['source_method'] ?? 'public_api')],
        ]);
        if (is_wp_error($newVersion)) { return $newVersion; }
        SPDXImportBridge::imported($component->get_id(), $newVersion->get_id(), $context);
        return [
            'status' => $createdComponent ? 'created_component_and_version' : 'created_version',
            'component_id' => $component->get_id(),
            'version_id' => $newVersion->get_id(),
        ];
    }
}
