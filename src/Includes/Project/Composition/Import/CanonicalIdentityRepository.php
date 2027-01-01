<?php
/** Canonical package identity repository. Never merges existing components. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class CanonicalIdentityRepository {
    public function find(string $ecosystem, string $name): ?array {
        return DBHelper::get_row('component_registry_identities', [
            'ecosystem' => strtolower(trim($ecosystem)),
            'package_name' => strtolower(trim($name)),
        ]);
    }

    /**
     * Bind a verified identity to an existing component. The unique index arbitrates
     * concurrent attempts. A conflicting component is never silently substituted.
     * @return true|WP_Error
     */
    public function bind(string $ecosystem, string $name, int $componentId): true|WP_Error {
        $ecosystem = strtolower(trim($ecosystem));
        $name = strtolower(trim($name));
        if (!in_array($ecosystem, ['npm', 'composer'], true)
            || !preg_match('/^[a-z0-9@._\/-]+$/', $name)
            || strlen($name) > 191 || $componentId <= 0) {
            return new WP_Error('sbom_identity_invalid', 'Invalid canonical package identity.');
        }
        $existing = $this->find($ecosystem, $name);
        if ($existing) {
            return (int) $existing['component_id'] === $componentId
                ? true : new WP_Error('sbom_identity_conflict', 'Package identity belongs to another component.');
        }
        $now = current_time('mysql', true);
        $inserted = DBHelper::insert('component_registry_identities', [
            'ecosystem' => $ecosystem,
            'package_name' => $name,
            'component_id' => $componentId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (false !== $inserted) { return true; }
        // An insert may have lost a race to another importer. Re-read the winner.
        $winner = $this->find($ecosystem, $name);
        return $winner && (int) $winner['component_id'] === $componentId
            ? true : new WP_Error('sbom_identity_conflict', 'Canonical identity could not be reserved.');
    }
}
