<?php
/**
 * GitHub project-repository connection persistence.
 *
 * @package ProjectPress\Includes\Plugins\GitHub\Repository
 */

namespace ProjectPress\Includes\Plugins\GitHub\Repository;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
    exit();
}

final class ConnectionRepository {
    /**
     * Get all GitHub connections for a specific project.
     *
     * @param int $project_id The ID of the project.
     * @return array The list of GitHub connections.
     * @since 1.0.0
     */
    public function for_project(int $project_id): array {
        return DBHelper::get_all("github_connections", ["project_id" => absint($project_id)], "*", "created_at DESC");
    }

    /**
     * Find a GitHub connection by its ID.
     *
     * @param int $id The ID of the connection.
     * @return array|null The connection data or null if not found.
     * @since 1.0.0
     */
    public function find(int $id): ?array {
        $row = DBHelper::get_by_id("github_connections", absint($id));
        return is_array($row) ? $row : null;
    }

    /**
     * Find a GitHub connection for a specific project by its ID.
     *
     * @param int $project_id The ID of the project.
     * @param int $id The ID of the connection.
     * @return array|null The connection data or null if not found.
     * @since 1.0.0
     */
    public function find_for_project(int $project_id, int $id): ?array {
        $row = DBHelper::get_row("github_connections", ["id" => absint($id), "project_id" => absint($project_id)]);
        return is_array($row) ? $row : null;
    }

    /**
     * Find an existing connection for a project and repository.
     *
     * @param int $project_id Project ID.
     * @param string $owner Repository owner.
     * @param string $repository Repository name.
     * @return array|null
     * @since 1.0.0
     */
    public function find_by_project_owner_repository(int $project_id, string $owner, string $repository): ?array {
        $row = DBHelper::get_row("github_connections", [
            "project_id" => absint($project_id),
            "owner" => trim(sanitize_text_field($owner), " /"),
            "repository" => trim(sanitize_text_field($repository), " /"),
        ]);
        return is_array($row) ? $row : null;
    }

    /**
     * Create a new GitHub connection.
     *
     * @param array $data The connection data.
     * @return int The ID of the newly created connection.
     * @since 1.0.0
     */
    public function create(array $data) {
        return DBHelper::insert("github_connections", $data);
    }

    /**
     * Update an existing GitHub connection for a specific project.
     *
     * @param int $id The ID of the connection.
     * @param int $project_id The ID of the project.
     * @param array $data The updated connection data.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function update(int $id, int $project_id, array $data): bool {
        return DBHelper::update("github_connections", $data, [
            "id" => absint($id),
            "project_id" => absint($project_id),
        ]);
    }

    /**
     * Delete a GitHub connection for a specific project.
     *
     * @param int $id The ID of the connection.
     * @param int $project_id The ID of the project.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete(int $id, int $project_id): bool {
        $id = absint($id);
        $project_id = absint($project_id);
        DBHelper::delete("github_mappings", ["connection_id" => $id]);
        DBHelper::delete("github_sync_state", ["connection_id" => $id]);
        DBHelper::delete("github_events", ["connection_id" => $id]);
        return DBHelper::delete("github_connections", ["id" => $id, "project_id" => $project_id]);
    }
}
