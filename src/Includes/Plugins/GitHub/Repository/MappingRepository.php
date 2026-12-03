<?php
/**
 * GitHub-to-ProjectPress entity mapping persistence.
 *
 * @package ProjectPress\Includes\Plugins\GitHub\Repository
 */

namespace ProjectPress\Includes\Plugins\GitHub\Repository;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class MappingRepository {
    /**
     * Get all GitHub mappings for a specific project.
     *
     * @param int $project_id The ID of the project.
     * @return array The list of GitHub mappings.
     * @throws \Exception If the database query fails.
     * @since 1.0.0
     */
    public function for_project(int $project_id): array {
        return DBHelper::get_all("github_mappings", ["project_id" => absint($project_id)], "*", "updated_at DESC");
    }
    /**
     * Find a GitHub mapping by its ID.
     *
     * @param int $id The ID of the mapping.
     * @return array|null The mapping data or null if not found.
     * @since 1.0.0
     */
    public function find(int $id): ?array {
        $row = DBHelper::get_by_id("github_mappings", absint($id));
        return is_array($row) ? $row : null;
    }

    /**
     * Find a GitHub mapping for a specific project by its ID.
     *
     * @param int $project_id The ID of the project.
     * @param int $id The ID of the mapping.
     * @return array|null The mapping data or null if not found.
     * @since 1.0.0
     */
    public function find_for_project(int $project_id, int $id): ?array {
        $row = DBHelper::get_row("github_mappings", ["id" => absint($id), "project_id" => absint($project_id)]);
        return is_array($row) ? $row : null;
    }

    /**
     * Create a new GitHub mapping.
     *
     * @param array $data The mapping data.
     * @return int The ID of the newly created mapping.
     * @since 1.0.0
     */
    public function create(array $data) {
        return DBHelper::insert("github_mappings", $data);
    }

    /**
     * Update an existing GitHub mapping for a specific project.
     *
     * @param int $id The ID of the mapping.
     * @param int $project_id The ID of the project.
     * @param array $data The updated mapping data.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function update(int $id, int $project_id, array $data): bool {
        return DBHelper::update("github_mappings", $data, ["id" => absint($id), "project_id" => absint($project_id)]);
    }

    /**
     * Delete a GitHub mapping for a specific project.
     *
     * @param int $id The ID of the mapping.
     * @param int $project_id The ID of the project.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete(int $id, int $project_id): bool {
        return DBHelper::delete("github_mappings", ["id" => absint($id), "project_id" => absint($project_id)]);
    }
}
