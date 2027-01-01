<?php
/** Component catalogue and project assignment service. */
namespace ProjectPress\Includes\Project\Composition;

use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Project\Composition\Import\ComponentAssignmentGuard;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ComponentService {
    public function __construct(
        private ComponentLibraryRepository $components,
        private ComponentVersionRepository $versions,
        private ProjectComponentRepository $assignments,
        private ComponentDependencyRepository $dependencies,
        private ProjectRepository $projects,
        private ProjectPermissions $permissions,
    ) {}

    public function create_component(array $input) {
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            return new WP_Error('projectpress_component_forbidden', __('You cannot create components.', 'projectpress'));
        }
        $name = sanitize_text_field((string) ($input['name'] ?? ''));
        if ($name === '') { return new WP_Error('projectpress_component_name_required', __('A component name is required.', 'projectpress')); }
        $slug = sanitize_title((string) ($input['slug'] ?? $name));
        if ($slug === '' || $this->components->find_by_slug($slug)) {
            return new WP_Error('projectpress_component_duplicate', __('A component with this identity already exists.', 'projectpress'));
        }
        $component = $this->components->create([
            'name' => $name, 'slug' => $slug,
            'description' => sanitize_textarea_field((string) ($input['description'] ?? '')),
            'type' => sanitize_key((string) ($input['type'] ?? '')),
            'category' => sanitize_key((string) ($input['category'] ?? '')),
            'supplier' => sanitize_text_field((string) ($input['supplier'] ?? '')),
            'author' => sanitize_text_field((string) ($input['author'] ?? '')),
            'publisher' => sanitize_text_field((string) ($input['publisher'] ?? '')),
            'homepage_url' => esc_url_raw((string) ($input['homepage_url'] ?? '')),
            'repository_url' => esc_url_raw((string) ($input['repository_url'] ?? '')),
            'status' => sanitize_key((string) ($input['status'] ?? 'active')),
        ]);
        return $component ?: new WP_Error('projectpress_component_save_failed', __('The component could not be saved.', 'projectpress'));
    }

    public function update_component(ComponentLibrary $component, array $input) {
        if (!current_user_can('manage_options') && !current_user_can('projectpress_projects_edit_others')) {
            return new WP_Error('projectpress_component_forbidden', __('You cannot update components.', 'projectpress'));
        }
        $name = sanitize_text_field((string) ($input['name'] ?? ''));
        if ($name === '') { return new WP_Error('projectpress_component_name_required', __('A component name is required.', 'projectpress')); }
        $slug = sanitize_title((string) ($input['slug'] ?? $name));
        $existing = $slug !== '' ? $this->components->find_by_slug($slug) : null;
        if ($existing && $existing->get_id() !== $component->get_id()) {
            return new WP_Error('projectpress_component_duplicate', __('A component with this identity already exists.', 'projectpress'));
        }
        $ok = $this->components->update($component, [
            'name' => $name, 'slug' => $slug,
            'description' => sanitize_textarea_field((string) ($input['description'] ?? '')),
            'type' => sanitize_key((string) ($input['type'] ?? '')),
            'category' => sanitize_key((string) ($input['category'] ?? '')),
            'supplier' => sanitize_text_field((string) ($input['supplier'] ?? '')),
            'author' => sanitize_text_field((string) ($input['author'] ?? '')),
            'publisher' => sanitize_text_field((string) ($input['publisher'] ?? '')),
            'homepage_url' => esc_url_raw((string) ($input['homepage_url'] ?? '')),
            'repository_url' => esc_url_raw((string) ($input['repository_url'] ?? '')),
            'status' => sanitize_key((string) ($input['status'] ?? 'active')),
        ]);
        return $ok ? $this->components->find($component->get_id()) : new WP_Error('projectpress_component_save_failed', __('The component could not be updated.', 'projectpress'));
    }

    public function create_version(ComponentLibrary $component, array $input) {
        $version = sanitize_text_field((string) ($input['version'] ?? ''));
        if ($version === '') { return new WP_Error('projectpress_component_version_required', __('A component version is required.', 'projectpress')); }
        if ($this->versions->find_by_component_and_version($component->get_id(), $version)) {
            return new WP_Error('projectpress_component_version_duplicate', __('This component version already exists.', 'projectpress'));
        }
        $created = $this->versions->create($component->get_id(), [
            'version' => $version,
            'package_manager' => sanitize_key((string) ($input['package_manager'] ?? '')),
            'package_name' => sanitize_text_field((string) ($input['package_name'] ?? '')),
            'purl' => sanitize_text_field((string) ($input['purl'] ?? '')),
            'download_url' => esc_url_raw((string) ($input['download_url'] ?? '')),
            'release_date' => sanitize_text_field((string) ($input['release_date'] ?? '')),
            'licence_expression' => sanitize_text_field((string) ($input['licence_expression'] ?? '')),
            'copyright_text' => sanitize_textarea_field((string) ($input['copyright_text'] ?? '')),
            'checksum_algorithm' => sanitize_key((string) ($input['checksum_algorithm'] ?? '')),
            'checksum' => sanitize_text_field((string) ($input['checksum'] ?? '')),
            'metadata' => wp_json_encode(is_array($input['metadata'] ?? null) ? $input['metadata'] : []),
        ]);
        return $created ?: new WP_Error('projectpress_component_version_failed', __('The component version could not be saved.', 'projectpress'));
    }

    private function check_assignment_rights(int $projectId, int $versionId): array|WP_Error {
        return (new ComponentAssignmentGuard($this->components, $this->versions))->check($projectId, $versionId);
    }

    public function assign_version(int $project_id, int $component_version_id, array $input) {
        $project = $this->projects->find($project_id);
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error('projectpress_sbom_forbidden', __('You cannot change component assignments for this project.', 'projectpress'));
        }
        $decision = $this->check_assignment_rights($project_id, $component_version_id);
        if (is_wp_error($decision)) { return $decision; }
        $created = $this->assignments->create($project_id, [
            'component_version_id' => absint($component_version_id),
            'usage_type' => sanitize_key((string) ($input['usage_type'] ?? 'runtime')),
            'scope' => $decision['scope'],
            'is_direct' => !empty($input['is_direct']) ? 1 : 0,
            'notes' => sanitize_textarea_field((string) ($input['notes'] ?? '')),
        ]);
        return $created ?: new WP_Error('projectpress_component_assignment_failed', __('The component could not be assigned.', 'projectpress'));
    }

    public function change_assignment(ProjectComponentAssignment $assignment, int $component_version_id): bool|WP_Error {
        $project = $this->projects->find($assignment->get_project_id());
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error('projectpress_sbom_forbidden', __('You cannot change component assignments for this project.', 'projectpress'));
        }
        $decision = $this->check_assignment_rights($assignment->get_project_id(), $component_version_id);
        if (is_wp_error($decision)) { return $decision; }
        return $this->assignments->update($assignment, [
            'component_version_id' => absint($component_version_id),
            'scope' => $decision['scope'],
        ]);
    }

    public function remove_assignment(ProjectComponentAssignment $assignment): bool|WP_Error {
        $project = $this->projects->find($assignment->get_project_id());
        if (!$project || !$this->permissions->can_edit($project)) {
            return new WP_Error('projectpress_sbom_forbidden', __('You cannot change component assignments for this project.', 'projectpress'));
        }
        return $this->assignments->delete($assignment);
    }

    public function snapshot(int $project_id): array {
        $assignments = $this->assignments->for_project($project_id);
        $components = []; $licences = []; $direct = 0; $transitive = 0;
        foreach ($assignments as $assignment) {
            if ($assignment->is_direct()) { $direct++; } else { $transitive++; }
            $version = $this->versions->find($assignment->get_component_version_id());
            if (!$version) { continue; }
            $component = $this->components->find($version->get_component_id());
            if (!$component) { continue; }
            $licence = $version->get_license_expression();
            if ($licence !== '') { $licences[$licence] = ($licences[$licence] ?? 0) + 1; }
            $components[] = [
                'assignment' => $assignment->to_array(),
                'component' => $component->to_array(),
                'version' => $version->to_array(),
            ];
        }
        return ['total' => count($components), 'direct' => $direct, 'transitive' => $transitive,
            'licences' => $licences, 'components' => $components];
    }
}
