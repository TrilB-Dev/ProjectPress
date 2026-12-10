<?php
/**
 * Project client service.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Client;

use ProjectPress\Includes\Settings\Settings;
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
        $account_resolution = $this->resolve_account_number($input, $data);
        if (is_wp_error($account_resolution)) {
            return $account_resolution;
        }
        $account_number = $account_resolution["account_number"] ?? "";
        if ("" !== $account_number) {
            $existing = $this->repository->find_by_account_number($account_number);
            if ($existing) {
                return new WP_Error(
                    "projectpress_client_account_number_duplicate",
                    __("The client account number is already in use.", "projectpress"),
                );
            }
            $data["account_number"] = $account_number;
        }
        $client = $this->repository->create($data);
        if ($client) {
            $general = Settings::get_group(Settings::GENERAL, []);
            if (
                in_array($general["client_account_numbers_enabled"] ?? true, [true, 1, "1"], true)
                && "" !== (string) $general["client_account_number_format"]
                && "" === sanitize_text_field((string) ($input["account_number"] ?? ""))
            ) {
                $general["client_account_number_next"] = absint($account_resolution["next_sequence"] ?? 1);
                Settings::set_group(Settings::GENERAL, $general);
            }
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
        $general = Settings::get_group(Settings::GENERAL, []);
        $manual = in_array($general["client_account_number_manual"] ?? false, [true, 1, "1"], true);
        $requested = sanitize_text_field((string) ($input["account_number"] ?? ""));
        if ($manual && "" !== $requested) {
            $duplicate = $this->repository->find_by_account_number($requested);
            if ($duplicate && $duplicate->get_id() !== $client_id) {
                return new WP_Error(
                    "projectpress_client_account_number_duplicate",
                    __("The client account number is already in use.", "projectpress"),
                );
            }
            $data["account_number"] = $requested;
        } elseif (!$manual) {
            $data["account_number"] = $existing->get_account_number();
        }
        $client = $this->repository->update($client_id, $data);
        if ($client) {
            do_action("projectpress_client_updated", $client);
        }
        return $client ?:
            new WP_Error("projectpress_client_update_failed", __("The client could not be updated.", "projectpress"));
    }
    /**
     * Resolve an account number for a new client.
     *
     * @param array $input Submitted client input.
     * @param array $data Validated client data.
     * @return string|WP_Error
     */
    private function resolve_account_number(array $input, array $data) {
        $general = Settings::get_group(Settings::GENERAL, []);
        $manual = in_array($general["client_account_number_manual"] ?? false, [true, 1, "1"], true);
        $manual_number = sanitize_text_field((string) ($input["account_number"] ?? ""));

        if ($manual && "" !== $manual_number) {
            return ["account_number" => $manual_number, "next_sequence" => absint($general["client_account_number_next"] ?? 1)];
        }
        $enabled = in_array($general["client_account_numbers_enabled"] ?? true, [true, 1, "1"], true);
        if (!$enabled) {
            return ["account_number" => "", "next_sequence" => absint($general["client_account_number_next"] ?? 1)];
        }

        $format = (string) ($general["client_account_number_format"] ?? "{prefix}-{number}");
        $prefix = (string) ($general["client_account_number_prefix"] ?? "CLI");
        $length = max(1, min(12, absint($general["client_account_number_length"] ?? 5)));
        $sequence = max(1, absint($general["client_account_number_next"] ?? 1));

        for ($attempt = 0; $attempt < 10000; $attempt++) {
            $padded = str_pad((string) $sequence, $length, "0", STR_PAD_LEFT);
            $account_number = str_replace(
                ["{prefix}", "{number}", "{year}", "{year_short}", "{month}", "{day}"],
                [$prefix, $padded, gmdate("Y"), gmdate("y"), gmdate("m"), gmdate("d")],
                $format,
            );
            if (!$this->repository->find_by_account_number($account_number)) {
                return ["account_number" => $account_number, "next_sequence" => $sequence + 1];
            }
            $sequence++;
        }
        return new WP_Error(
            "projectpress_client_account_number_sequence",
            __("ProjectPress could not find an unused client account number.", "projectpress"),
        );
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
