<?php
/**
 * Project client service.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Client;

use WP_Error;

if (!defined("ABSPATH")) {
    exit();
}

final class ClientService {
    /**
     * Client repository instance.
     *
     * @var ClientRepository
     * @since 1.0.0
     */
    private ClientRepository $repository;
    /**
     * Client validator instance.
     *
     * @var ClientValidator
     * @since 1.0.0
     */
    private ClientValidator $validator;
    /**
     * Constructor.
     *
     * @param ClientRepository|null $repository Client repository instance.
     * @param ClientValidator|null $validator Client validator instance.
     * @since 1.0.0
     */
    public function __construct(?ClientRepository $repository = null, ?ClientValidator $validator = null) {
        $this->repository = $repository ?? new ClientRepository();
        $this->validator = $validator ?? new ClientValidator();
    }
    /**
     * Retrieves a client by ID.
     *
     * @param int $client_id Client ID.
     * @return Client|null Client object or null if not found.
     * @since 1.0.0
     */
    public function get(int $client_id): ?Client {
        return $this->repository->find($client_id);
    }
    /**
     * Retrieves all clients matching the specified criteria.
     *
     * @param array $where Associative array of column => value pairs for filtering.
     * @return Client[] Array of Client objects.
     * @since 1.0.0
     */
    public function all(array $where = []): array {
        return $this->repository->all($where);
    }
    /**
     * Retrieves all clients associated with a specific project.
     *
     * @param int $project_id Project ID.
     * @return Client[] Array of Client objects.
     * @since 1.0.0
     */
    public function for_project(int $project_id): array {
        return $this->repository->for_project($project_id);
    }
    /**
     * Creates a new client.
     *
     * @param array $input Client data.
     * @return Client|WP_Error Created Client object or WP_Error on failure.
     * @since 1.0.0
     */
    public function create(array $input) {
        if (!current_user_can("manage_options") && !current_user_can("projectpress_clients_manage")) {
            return new WP_Error(
                "projectpress_client_forbidden",
                __("You do not have permission to manage clients.", "projectpress"),
            );
        }
        $data = $this->validator->validate($input);
        if (is_wp_error($data)) {
            return $data;
        }
        $client = $this->repository->create($data);
        if ($client) {
            do_action("projectpress_client_created", $client);
        }
        return $client ?:
            new WP_Error("projectpress_client_create_failed", __("The client could not be created.", "projectpress"));
    }
    /**
     * Updates an existing client.
     *
     * @param int $client_id Client ID.
     * @param array $input Client data.
     * @return Client|WP_Error Updated Client object or WP_Error on failure.
     * @since 1.0.0
     */
    public function update(int $client_id, array $input) {
        if (!current_user_can("manage_options") && !current_user_can("projectpress_clients_manage")) {
            return new WP_Error(
                "projectpress_client_forbidden",
                __("You do not have permission to manage clients.", "projectpress"),
            );
        }
        $existing = $this->repository->find($client_id);
        if (!$existing) {
            return new WP_Error("projectpress_client_not_found", __("Client not found.", "projectpress"));
        }
        $data = $this->validator->validate(array_merge($existing->to_array(), $input));
        if (is_wp_error($data)) {
            return $data;
        }
        $client = $this->repository->update($client_id, $data);
        if ($client) {
            do_action("projectpress_client_updated", $client);
        }
        return $client ?:
            new WP_Error("projectpress_client_update_failed", __("The client could not be updated.", "projectpress"));
    }
    /**
     * Deletes a client.
     *
     * @param int $client_id Client ID.
     * @return bool|WP_Error True on success, WP_Error on failure.
     * @since 1.0.0
     */
    public function delete(int $client_id): bool|WP_Error {
        if (!current_user_can("manage_options") && !current_user_can("projectpress_clients_manage")) {
            return new WP_Error(
                "projectpress_client_forbidden",
                __("You do not have permission to manage clients.", "projectpress"),
            );
        }
        $client = $this->repository->find($client_id);
        if (!$client) {
            return new WP_Error("projectpress_client_not_found", __("Client not found.", "projectpress"));
        }
        $deleted = $this->repository->delete($client_id);
        if ($deleted) {
            do_action("projectpress_client_deleted", $client);
        }
        return $deleted;
    }
    /**
     * Assigns a project to a client.
     *
     * @param int $client_id Client ID.
     * @param int $project_id Project ID.
     * @param string $relationship Relationship type.
     * @param bool $primary Whether this is the primary project for the client.
     * @return bool|WP_Error True on success, WP_Error on failure.
     * @since 1.0.0
     */
    public function assign_project(
        int $client_id,
        int $project_id,
        string $relationship = "client",
        bool $primary = false,
    ): bool|WP_Error {
        if ($this->repository->find($client_id) && $project_id > 0) {
            return $this->repository->assign_project($client_id, $project_id, $relationship, $primary);
        }
        return new WP_Error(
            "projectpress_client_assignment_invalid",
            __("A valid client and project are required.", "projectpress"),
        );
    }
    /**
     * Removes a project assignment from a client.
     *
     * @param int $client_id Client ID.
     * @param int $project_id Project ID.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function remove_project(int $client_id, int $project_id): bool {
        return $this->repository->remove_project($client_id, $project_id);
    }
}
