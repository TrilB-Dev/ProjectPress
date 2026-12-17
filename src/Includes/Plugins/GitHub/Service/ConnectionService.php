<?php
/**
 * GitHub connection lifecycle service.
 *
 * @package ProjectPress\Includes\Plugins\GitHub\Service
 */

namespace ProjectPress\Includes\Plugins\GitHub\Service;

use ProjectPress\Includes\Plugins\GitHub\Repository\ConnectionRepository;
use ProjectPress\Includes\Plugins\GitHub\API\GitHubAPI;
use ProjectPress\Includes\Project\Core\ProjectPermissions;
use ProjectPress\Includes\Project\Core\ProjectRepository;
use ProjectPress\Includes\Functions\Helpers\LoggerHelper;
use ProjectPress\Includes\Settings\Settings;
use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

final class ConnectionService {
    /**
     * The connection repository instance.
     *
     * @var ConnectionRepository
     * @since 1.0.0
     */
    private ConnectionRepository $connections;
    /**
     * The project repository instance.
     *
     * @var ProjectRepository
     * @since 1.0.0
     */
    private ProjectRepository $projects;

    /**
     * The project permissions instance.
     *
     * @var ProjectPermissions
     * @since 1.0.0
     */
    private ProjectPermissions $permissions;
    /**
     * The connection service constructor.
     *
     * @param ConnectionRepository|null $connections
     * @param ProjectRepository|null $projects
     * @param ProjectPermissions|null $permissions
     * @since 1.0.0
     */
    public function __construct(
        ?ConnectionRepository $connections = null,
        ?ProjectRepository $projects = null,
        ?ProjectPermissions $permissions = null,
    ) {
        $this->connections = $connections ?? new ConnectionRepository();
        $this->projects = $projects ?? new ProjectRepository();
        $this->permissions = $permissions ?? new ProjectPermissions();
    }
    /**
     * Get GitHub connections for a specific project.
     *
     * @param int $project_id
     * @return array|WP_Error
     * @since 1.0.0
     */
    public function for_project(int $project_id): array|WP_Error {
        $project = $this->projects->find(absint($project_id));
        if (null === $project) {
            return new WP_Error(
                "github_project_missing",
                __("The ProjectPress project was not found.", "projectpress"),
            );
        }
        if (!$this->permissions->can_view($project)) {
            return new WP_Error(
                "github_project_forbidden",
                __("You cannot view this project GitHub connection.", "projectpress"),
            );
        }
        return $this->connections->for_project($project->get_id());
    }

    /**
     * Create a new GitHub connection for a specific project.
     *
     * @param int $project_id
     * @param array $input
     * @return array|WP_Error
     * @since 1.0.0
     */
    public function create(int $project_id, array $input): array|WP_Error {
        $project = $this->projects->find(absint($project_id));
        if (null === $project) {
            return new WP_Error(
                "github_project_missing",
                __("The ProjectPress project was not found.", "projectpress"),
            );
        }
        if (!$this->permissions->can_edit($project)) {
            return new WP_Error(
                "github_project_forbidden",
                __("You cannot edit this project GitHub connection.", "projectpress"),
            );
        }
        $owner = sanitize_text_field((string) ($input["owner"] ?? ""));
        $repository = sanitize_text_field((string) ($input["repository"] ?? ""));
        $owner = trim($owner, " /");
        $repository = trim($repository, " /");
        if ("" === $owner || "" === $repository) {
            return new WP_Error(
                "github_connection_invalid",
                __("Both the repository owner and name are required.", "projectpress"),
            );
        }
        if (!preg_match('/^[A-Za-z0-9_.-]+$/', $owner) || !preg_match('/^[A-Za-z0-9_.-]+$/', $repository)) {
            return new WP_Error(
                "github_connection_invalid",
                __("The repository owner or name contains invalid characters.", "projectpress"),
            );
        }

        $github_settings = Settings::get_group("github", []) ?? [];
        if (empty($github_settings["github_integration_enabled"])) {
            return new WP_Error(
                "github_integration_disabled",
                __("Enable the GitHub integration before creating a repository connection.", "projectpress"),
            );
        }

        if (null !== $this->connections->find_by_project_owner_repository(
            $project->get_id(),
            $owner,
            $repository,
        )) {
            return new WP_Error(
                "github_connection_duplicate",
                __("This GitHub repository is already connected to the project.", "projectpress"),
            );
        }

        $verified = (new GitHubAPI())->repository($owner, $repository);
        if (is_wp_error($verified)) {
            LoggerHelper::write_log(
                "GitHub connection verification failed: " . $verified->get_error_message(),
                [
                    "project_id" => $project->get_id(),
                    "owner" => $owner,
                    "repository" => $repository,
                    "code" => $verified->get_error_code(),
                ],
            );
            return $verified;
        }

        $default_branch = sanitize_text_field((string) ($input["default_branch"] ?? ""));
        if ("" === $default_branch) {
            $default_branch = (string) ($verified["default_branch"] ?? "");
        }

        $id = $this->connections->create([
            "project_id" => $project->get_id(),
            "owner" => $owner,
            "repository" => $repository,
            "enabled" => 1,
            "default_branch" => $default_branch,
            "sync_status" => "connected",
            "created_by" => get_current_user_id(),
            "created_at" => current_time("mysql", true),
            "updated_at" => current_time("mysql", true),
        ]);
        if (false === $id) {
            return new WP_Error(
                "github_connection_save_failed",
                __("The GitHub connection could not be saved.", "projectpress"),
            );
        }
        return $this->connections->find_for_project($project->get_id(), (int) $id) ?? [];
    }
    /**
     * Delete a GitHub connection for a specific project.
     *
     * @param int $project_id
     * @param int $connection_id
     * @return bool|WP_Error
     * @since 1.0.0
     */
    public function delete(int $project_id, int $connection_id): bool|WP_Error {
        $project = $this->projects->find(absint($project_id));
        if (null === $project) {
            return new WP_Error(
                "github_project_missing",
                __("The ProjectPress project was not found.", "projectpress"),
            );
        }
        if (!$this->permissions->can_edit($project)) {
            return new WP_Error(
                "github_project_forbidden",
                __("You cannot delete this project GitHub connection.", "projectpress"),
            );
        }
        if (null === $this->connections->find_for_project($project->get_id(), absint($connection_id))) {
            return new WP_Error(
                "github_connection_missing",
                __("The GitHub connection was not found.", "projectpress"),
            );
        }
        if (!$this->connections->delete(absint($connection_id), $project->get_id())) {
            LoggerHelper::write_log(
                "GitHub connection deletion failed.",
                [
                    "project_id" => $project->get_id(),
                    "connection_id" => absint($connection_id),
                ],
            );
            return new WP_Error(
                "github_connection_delete_failed",
                __("The GitHub connection could not be deleted.", "projectpress"),
            );
        }
        return true;
    }
}
