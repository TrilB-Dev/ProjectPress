<?php
/**
 * Client persistence contract.
 *
 * @package ProjectPress
 */
namespace ProjectPress\Includes\Project\Client;

use ProjectPress\Includes\Functions\Helpers\DBHelper;

if (!defined("ABSPATH")) {
    exit();
}

/**
 * Reads and writes client records and client-project relationships.
 */
final class ClientRepository {
    /**
     * Finds a client by ID.
     *
     * @param int $client_id Client ID.
     * @return Client|null Client object or null if not found.
     * @since 1.0.0
     */
    public function find(int $client_id): ?Client {
        $row = DBHelper::get_by_id("clients", absint($client_id));
        return is_array($row) ? new Client($row) : null;
    }

    public function find_by_account_number(string $account_number): ?Client {
        $account_number = sanitize_text_field($account_number);
        if ("" === $account_number) {
            return null;
        }
        $row = DBHelper::get_row("clients", ["account_number" => $account_number]);
        return is_array($row) ? new Client($row) : null;
    }

    /**
     * Retrieves all clients matching the specified criteria.
     *
     * @param array $where Associative array of column => value pairs for filtering.
     * @param int $limit Maximum number of clients to retrieve.
     * @param int $offset Number of clients to skip.
     * @return Client[] Array of Client objects.
     * @since 1.0.0
     */
    public function all(array $where = [], int $limit = 0, int $offset = 0): array {
        $rows = DBHelper::get_results(
            "clients",
            $where,
            "*",
            "lname ASC, fname ASC, orgname ASC",
            $limit,
            $offset,
        );
        return array_map(static fn(array $row): Client => new Client($row), is_array($rows) ? $rows : []);
    }
    /**
     * Creates a new client record.
     *
     * @param array $data Associative array of client data.
     * @return Client|null Created Client object or null on failure.
     * @since 1.0.0
     */
    public function create(array $data): ?Client {
        unset($data["id"]);
        $now = current_time("mysql", true);
        $id = DBHelper::insert(
            "clients",
            array_merge($data, [
                "created_by" => get_current_user_id(),
                "created_at" => $now,
                "updated_by" => get_current_user_id(),
                "updated_at" => $now,
            ]),
        );
        return false === $id ? null : $this->find((int) $id);
    }

    /**
     * Updates an existing client record.
     *
     * @param int $client_id Client ID.
     * @param array $data Associative array of client data.
     * @return Client|null Updated Client object or null on failure.
     * @since 1.0.0
     */
    public function update(int $client_id, array $data): ?Client {
        unset($data["id"]);
        $updated = DBHelper::update(
            "clients",
            array_merge($data, [
                "updated_by" => get_current_user_id(),
                "updated_at" => current_time("mysql", true),
            ]),
            ["id" => absint($client_id)],
        );
        return $updated ? $this->find($client_id) : null;
    }

    /**
     * Saves a client record (creates or updates).
     *
     * @param Client $client Client object to save.
     * @return Client|null Saved Client object or null on failure.
     * @since 1.0.0
     */
    public function save(Client $client): ?Client {
        $data = $client->to_array();
        return $client->get_id() > 0 ? $this->update($client->get_id(), $data) : $this->create($data);
    }

    /**
     * Deletes a client record.
     *
     * @param int $client_id Client ID.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete(int $client_id): bool {
        $client_id = absint($client_id);
        DBHelper::delete("client_project_relationships", ["client_id" => $client_id]);
        foreach (["quotes", "invoices", "expenses"] as $table) {
            DBHelper::update($table, ["client_id" => null], ["client_id" => $client_id], ["%s"], ["%d"]);
        }
        return DBHelper::delete("clients", ["id" => absint($client_id)]);
    }

    /**
     * Retrieves all clients associated with a specific project.
     *
     * @param int $project_id Project ID.
     * @return Client[] Array of Client objects.
     * @since 1.0.0
     */
    public function for_project(int $project_id): array {
        $table = DBHelper::table_name("client_project_relationships");
        $client_table = DBHelper::table_name("clients");
        $rows = DBHelper::query_results(
            "SELECT c.* FROM `{$client_table}` c INNER JOIN `{$table}` r ON r.client_id = c.id WHERE r.project_id = %d ORDER BY c.lname ASC, c.fname ASC, c.orgname ASC",
            [absint($project_id)],
        );
        return array_map(static fn(array $row): Client => new Client($row), $rows);
    }
    /**
     * Assigns a client to a project.
     *
     * @param int $client_id Client ID.
     * @param int $project_id Project ID.
     * @param string $relationship Relationship type (default: 'client').
     * @param bool $primary Whether the client is the primary contact (default: false).
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function assign_project(
        int $client_id,
        int $project_id,
        string $relationship = "client",
        bool $primary = false,
    ): bool {
        $existing = DBHelper::get_row("client_project_relationships", [
            "client_id" => absint($client_id),
            "project_id" => absint($project_id),
        ]);
        $data = [
            "relationship_type" => sanitize_key($relationship),
            "is_primary" => $primary ? 1 : 0,
            "updated_at" => current_time("mysql", true),
        ];
        if (is_array($existing)) {
            return DBHelper::update("client_project_relationships", $data, ["id" => (int) $existing["id"]]);
        }
        return false !==
            DBHelper::insert(
                "client_project_relationships",
                array_merge($data, [
                    "client_id" => absint($client_id),
                    "project_id" => absint($project_id),
                    "assigned_by" => get_current_user_id(),
                    "created_at" => current_time("mysql", true),
                ]),
            );
    }
    /**
     * Removes a client from a project.
     *
     * @param int $client_id Client ID.
     * @param int $project_id Project ID.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function remove_project(int $client_id, int $project_id): bool {
        return DBHelper::delete("client_project_relationships", [
            "client_id" => absint($client_id),
            "project_id" => absint($project_id),
        ]);
    }
    /**
     * Retrieves all projects associated with a specific client.
     *
     * @param int $client_id Client ID.
     * @return array Array of project data with relationship info.
     * @since 1.0.0
     */
    public function projects_for_client(int $client_id): array {
        $relationship_table = DBHelper::table_name("client_project_relationships");
        $project_table = DBHelper::table_name("projects");
        $rows = DBHelper::query_results(
            "SELECT p.*, r.relationship_type, r.is_primary FROM `{$relationship_table}` r INNER JOIN `{$project_table}` p ON p.id = r.project_id WHERE r.client_id = %d ORDER BY p.updated_at DESC",
            [absint($client_id)],
        );
        return $rows;
    }
    /**
     * Retrieves all billing records (quotes and invoices) for a specific client.
     *
     * @param int $client_id Client ID.
     * @return array Array of billing records with type info.
     * @since 1.0.0
     */
    public function billing_for_client(int $client_id): array {
        $quotes_table = DBHelper::table_name("quotes");
        $invoices_table = DBHelper::table_name("invoices");

        $rows = [];
        $quotes = DBHelper::query_results(
            "SELECT 'quote' AS record_type, id, project_id, quote_number AS record_number, total AS amount, currency, status, issue_date AS record_date FROM `{$quotes_table}` WHERE client_id = %d",
            [absint($client_id)],
        );
        $invoices = DBHelper::query_results(
            "SELECT 'invoice' AS record_type, id, project_id, invoice_number AS record_number, total AS amount, currency, status, issue_date AS record_date FROM `{$invoices_table}` WHERE client_id = %d",
            [absint($client_id)],
        );
        $rows = array_merge($rows, $quotes, $invoices);
        usort($rows, static function (array $left, array $right): int {
            return strcmp((string) ($right["record_date"] ?? ""), (string) ($left["record_date"] ?? ""));
        });
        return $rows;
    }
    /**
     * Deletes all data attached to a specific client (quotes, expenses, invoices, invoice items, payments).
     *
     * @param int $client_id Client ID.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public function delete_attached_data(int $client_id): bool {
        $client_id = absint($client_id);
        $tables = ["quotes", "expenses"];
        foreach ($tables as $table) {
            if (false === DBHelper::delete($table, ["client_id" => $client_id], ["%d"])) {
                return false;
            }
        }

        $invoice_ids = DBHelper::query_col(
            "SELECT id FROM " . DBHelper::table_name("invoices") . " WHERE client_id = %d",
            [$client_id],
        );
        if (!empty($invoice_ids)) {
            $placeholders = implode(",", array_fill(0, count($invoice_ids), "%d"));
            $invoice_item_table = DBHelper::table_name("invoice_items");
            $payment_table = DBHelper::table_name("payments");
            if (
                false === DBHelper::execute(
                    "DELETE FROM {$invoice_item_table} WHERE invoice_id IN ({$placeholders})",
                    array_map("absint", $invoice_ids),
                ) ||
                false === DBHelper::execute(
                    "DELETE FROM {$payment_table} WHERE invoice_id IN ({$placeholders})",
                    array_map("absint", $invoice_ids),
                )
            ) {
                return false;
            }
            if (false === DBHelper::delete("invoices", ["client_id" => $client_id], ["%d"])) {
                return false;
            }
        }
        return true;
    }
}
