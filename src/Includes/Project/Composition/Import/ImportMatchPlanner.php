<?php
/** Read-only preview of component/version matches; never writes or assigns records. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Project\Composition\ComponentLibraryRepository;
use ProjectPress\Includes\Project\Composition\ComponentVersionRepository;
if (!defined('ABSPATH')) { exit; }
final class ImportMatchPlanner {
    public function __construct(private ComponentLibraryRepository $components, private ComponentVersionRepository $versions) {}
    public function preview(array $items): array {
        $rows = [];
        $identities = new CanonicalIdentityRepository();
        foreach ($items as $item) {
            if (!is_array($item)) { continue; }
            $ecosystem = strtolower(trim((string) ($item['ecosystem'] ?? '')));
            $name = strtolower(trim((string) ($item['package_name'] ?? '')));
            $version = trim((string) ($item['exact_version'] ?? ''));
            if (!in_array($ecosystem, ['npm', 'composer'], true) || $name === '') { continue; }
            $identity = $identities->find($ecosystem, $name);
            $component = $identity ? $this->components->find((int) $identity['component_id']) : null;
            $status = 'new_component';
            $componentId = $component ? $component->get_id() : null;
            $versionId = null;
            // Detect conflicting legacy identities, even when the canonical record exists.
            $legacyIds = [];
            foreach ($this->components->all() as $candidate) {
                foreach ($this->versions->all_for_component($candidate->get_id()) as $existing) {
                    $data = $existing->to_array();
                    if (strtolower((string) ($data['package_manager'] ?? '')) === $ecosystem
                        && strtolower((string) ($data['package_name'] ?? '')) === $name) {
                        $legacyIds[$candidate->get_id()] = true;
                    }
                }
            }
            if (count($legacyIds) > 1 || ($componentId !== null && $legacyIds && !isset($legacyIds[$componentId]))) {
                $status = 'identity_conflict';
            } elseif ($identity && !$component) {
                $status = 'missing_component';
            } elseif (!$component && count($legacyIds) === 1) {
                $componentId = (int) array_key_first($legacyIds);
                $component = $this->components->find($componentId);
                $status = 'legacy_identity_review';
            } elseif ($component) {
                $status = 'new_version';
            } else {
                // A matching display slug is not evidence of a verified registry identity.
                $slug = $this->components->find_by_slug(sanitize_title($ecosystem . '-' . $name));
                if ($slug) { $componentId = $slug->get_id(); $status = 'slug_review'; }
            }
            if ($component && $version !== '' && $status !== 'identity_conflict') {
                $existingVersion = $this->versions->find_by_component_and_version($component->get_id(), $version);
                if ($existingVersion) {
                    $versionId = $existingVersion->get_id();
                    if ($status === 'new_version') { $status = 'existing_version'; }
                }
            }
            if ($version === '') { $status = 'unresolved_version'; }
            $rows[] = [
                'ecosystem' => $ecosystem, 'package_name' => $name,
                'scope' => (string) ($item['scope'] ?? $item['dependency_scope'] ?? 'runtime'),
                'requested_constraint' => $item['requested_constraint'] ?? null,
                'exact_version' => $version !== '' ? $version : null,
                'status' => $status, 'candidate_component_id' => $componentId,
                'candidate_version_id' => $versionId,
                'requires_review' => in_array($status, ['identity_conflict', 'missing_component', 'legacy_identity_review', 'slug_review', 'unresolved_version'], true),
            ];
        }
        return $rows;
    }
}
