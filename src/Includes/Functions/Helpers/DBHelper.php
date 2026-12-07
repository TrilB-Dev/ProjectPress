<?php
/**
 * Helper facade for ProjectPress custom database tables.
 *
 * @package ProjectPress\Includes\Functions\Helpers
 */
namespace ProjectPress\Includes\Functions\Helpers;

use ProjectPress\Includes\Core\WP\Database;

if (!defined("ABSPATH")) {
    exit();
}

final class DBHelper {
    /**
     * Register a core table.
     *
     * @param string $table The table name.
     * @param callable $schema The schema callback.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function register_core_table(string $table, callable $schema): bool {
        return Database::register_core_table($table, $schema);
    }
    /**
     * Register a plugin table.
     *
     * @param string $table The table name.
     * @param callable $schema The schema callback.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function register_plugin_table(string $table, callable $schema): bool {
        return Database::register_plugin_table($table, $schema);
    }
    /**
     * Get all registered core tables.
     *
     * @return array The list of core tables.
     * @since 1.0.0
     */
    public static function get_core_tables(): array {
        return Database::get_core_tables();
    }
    /**
     * Get all registered plugin tables.
     *
     * @return array The list of plugin tables.
     * @since 1.0.0
     */
    public static function get_plugin_tables(): array {
        return Database::get_plugin_tables();
    }
    /**
     * Get the full table name with prefix.
     *
     * @param string $table The table name.
     * @return string The full table name.
     * @since 1.0.0
     */
    public static function table_name(string $table): string {
        return Database::table_name($table);
    }
    /**
     * Get the full table name with prefix.
     *
     * @param string $table The table name.
     * @return string The full table name.
     * @since 1.0.0
     */
    public static function table(string $table): string {
        return self::table_name($table);
    }
    /**
     * Check if a table exists.
     *
     * @param string $table The table name.
     * @return bool True if the table exists, false otherwise.
     * @since 1.0.0
     */
    public static function table_exists(string $table): bool {
        return Database::table_exists($table);
    }
    /**
     * Create a table if it does not exist.
     *
     * @param string $table The table name.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function create_table(string $table): bool {
        return Database::create_table($table);
    }
    /**
     * Install the database schema.
     *
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function install(): bool {
        return Database::install();
    }
    /**
     * Update the database schema.
     *
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function update_schema(): bool {
        return Database::update();
    }
    /**
     * Synchronise the database schema.
     *
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function synchronise(): bool {
        return Database::synchronise();
    }
    /**
     * Drop the contents of a table if it exists.
     *
     * @param string $table The table name.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function drop_table_contents(string $table): bool {
        return Database::drop_table_contents($table);
    }
    /**
     * Truncate a table if it exists.
     *
     * @param string $table The table name.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function truncate_table(string $table): bool {
        return Database::truncate_table($table);
    }
    /**
     * Delete a table if it exists.
     *
     * @param string $table The table name.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function delete_table(string $table): bool {
        return Database::delete_table($table);
    }
    /**
     * Drop a table if it exists.
     *
     * @param string $table The table name.
     * @return bool True on success, false on failure.
     * @since 1.0.0
     */
    public static function drop_table(string $table): bool {
        return Database::drop_table($table);
    }
    /**
     * Get a single row from a table matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @param string $columns The columns to select.
     * @param string $order_by The order by clause.
     * @return array|null The matching row or null if not found.
     * @since 1.0.0
     */
    public static function get_row(string $table, array $where = [], string $columns = "*", string $order_by = "") {
        $rows = self::get_results($table, $where, $columns, $order_by, 1);
        return $rows[0] ?? null;
    }
    /**
     * Get a single row matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @param string $columns The columns to select.
     * @param string $order_by The order by clause.
     * @return array|null The matching row or null if not found.
     * @since 1.0.0
     */
    public static function query_results(string $query, array $args = []): array {
        global $wpdb;
        if ("" === trim($query)) {
            return [];
        }
        $sql = $args ? $wpdb->prepare($query, $args) : $query;
        $rows = $wpdb->get_results($sql, ARRAY_A);
        return is_array($rows) ? $rows : [];
    }
    /**
     * Get the results of a query with optional arguments.
     *
     * @param string $query The SQL query.
     * @param array $args The query arguments.
     * @return array The resulting rows.
     * @since 1.0.0
     */
    public static function query_col(string $query, array $args = []): array {
        global $wpdb;
        if ("" === trim($query)) {
            return [];
        }
        $sql = $args ? $wpdb->prepare($query, $args) : $query;
        $rows = $wpdb->get_col($sql);
        return is_array($rows) ? array_values($rows) : [];
    }
    /**
     * Execute a query with optional arguments.
     *
     * @param string $query The SQL query.
     * @param array $args The query arguments.
     * @return int|false The number of affected rows or false on failure.
     * @since 1.0.0
     */
    public static function execute(string $query, array $args = []) {
        global $wpdb;
        if ("" === trim($query)) {
            return false;
        }
        $sql = $args ? $wpdb->prepare($query, $args) : $query;
        return $wpdb->query($sql);
    }
    /**
     * Get the total number of rows matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @return int The total number of rows.
     * @since 1.0.0
     */
    public static function get_count(string $table, array $where = []): int {
        global $wpdb;
        $table_name = self::table_name($table);
        if ("" === $table_name) {
            return 0;
        }
        $query = "SELECT COUNT(*) FROM `{$table_name}`";
        $args = [];
        $where_sql = self::where_sql($where, $args);
        if ("" !== $where_sql) {
            $query .= " WHERE " . $where_sql;
        }
        if ($args) {
            $query = $wpdb->prepare($query, $args);
        }
        $count = $wpdb->get_var($query);
        return is_numeric($count) ? (int) $count : 0;
    }
    /**
     * Get multiple rows matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @param string $columns The columns to select.
     * @param string $order_by The order by clause.
     * @param int $limit The maximum number of rows to return.
     * @param int $offset The offset for the results.
     * @return array The matching rows.
     * @since 1.0.0
     */
    public static function get_results(
        string $table,
        array $where = [],
        string $columns = "*",
        string $order_by = "",
        int $limit = 0,
        int $offset = 0,
    ): array {
        global $wpdb;
        $table_name = self::table_name($table);
        if ("" === $table_name) {
            return [];
        }
        $query = "SELECT " . self::sanitize_columns($columns) . " FROM `{$table_name}`";
        $args = [];
        $where_sql = self::where_sql($where, $args);
        if ("" !== $where_sql) {
            $query .= " WHERE " . $where_sql;
        }
        $order_sql = self::order_sql($order_by);
        if ("" !== $order_sql) {
            $query .= " ORDER BY " . $order_sql;
        }
        if ($limit > 0) {
            $query .= " LIMIT %d OFFSET %d";
            $args[] = $limit;
            $args[] = max(0, $offset);
        }
        if ($args) {
            $query = $wpdb->prepare($query, $args);
        }
        $rows = $wpdb->get_results($query, ARRAY_A);
        return is_array($rows) ? $rows : [];
    }
    /**
     * Get a single row matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @param string $columns The columns to select.
     * @param string $order_by The order by clause.
     * @return array|null The matching row or null if not found.
     * @since 1.0.0
     */
    public static function get_var(string $table, string $column, array $where = [], $default = null) {
        $row = self::get_row($table, $where, $column);
        if (!is_array($row) || !array_key_exists($column, $row)) {
            return $default;
        }
        return $row[$column];
    }
    /**
     * Get all rows matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @param string $columns The columns to select.
     * @param string $order_by The order by clause.
     * @return array The matching rows.
     * @since 1.0.0
     */
    public static function get_all(
        string $table,
        array $where = [],
        string $columns = "*",
        string $order_by = "",
    ): array {
        return self::get_results($table, $where, $columns, $order_by);
    }
    /**
     * Get the total number of rows matching the where conditions.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @return int The total number of rows.
     * @since 1.0.0
     */
    public static function count(string $table, array $where = []): int {
        return (int) self::get_var($table, "COUNT(*) AS total", $where, 0);
    }
    /**
     * Check if a row exists in the database.
     *
     * @param string $table The table name.
     * @param array $where The where conditions.
     * @return bool True if the row exists, false otherwise.
     * @since 1.0.0
     */
    public static function exists(string $table, array $where = []): bool {
        return self::count($table, $where) > 0;
    }
    /**
     * Insert a new row into the database.
     *
     * @param string $table The table name.
     * @param array $data The data to insert.
     * @param array $formats The formats for the data.
     * @return int|bool The inserted ID on success, false on failure.
     * @since 1.0.0
     */
    public static function insert(string $table, array $data, array $formats = []) {
        global $wpdb;
        $name = self::table_name($table);
        if ("" === $name || empty($data)) {
            return false;
        }
        $result = $wpdb->insert($name, $data, $formats ?: null);
        return false === $result ? false : (int) $wpdb->insert_id;
    }
    /**
     * Update a row in the database.
     *
     * @param string $table The table name.
     * @param array $data The data to update.
     * @param array $where The where conditions for updating.
     * @param array $formats The formats for the data.
     * @param array $where_formats The formats for the where conditions.
     * @return bool True if the row was updated successfully, false otherwise.
     * @since 1.0.0
     */
    public static function update(
        string $table,
        array $data,
        array $where,
        array $formats = [],
        array $where_formats = [],
    ): bool {
        global $wpdb;
        $name = self::table_name($table);
        return "" !== $name &&
            !empty($data) &&
            !empty($where) &&
            false !== $wpdb->update($name, $data, $where, $formats ?: null, $where_formats ?: null);
    }
    /**
     * Delete a row from the database.
     *
     * @param string $table The table name.
     * @param array $where The where conditions for deletion.
     * @param array $where_formats The formats for the where conditions.
     * @return bool True if the row was deleted successfully, false otherwise.
     * @since 1.0.0
     */
    public static function delete(string $table, array $where, array $where_formats = []): bool {
        global $wpdb;
        $name = self::table_name($table);
        return "" !== $name && !empty($where) && false !== $wpdb->delete($name, $where, $where_formats ?: null);
    }
    /**
     * Insert a new row or update an existing row based on the where conditions.
     *
     * @param string $table The table name.
     * @param array $data The data to insert or update.
     * @param array $where The where conditions for updating.
     * @return int|bool The inserted ID, true if updated successfully, or false on failure.
     * @since 1.0.0
     */
    public static function insert_or_update(string $table, array $data, array $where = []) {
        if (empty($where)) {
            return self::insert($table, $data);
        }
        if (self::exists($table, $where)) {
            return self::update($table, $data, $where) ? self::get_var($table, "id", $where, true) : false;
        }
        return self::insert($table, array_merge($data, $where));
    }
    /**
     * Get a row by its ID.
     *
     * @param string $table The table name.
     * @param int $id The ID value.
     * @param string $id_column The ID column name.
     * @return array|null The retrieved row or null if not found.
     * @since 1.0.0
     */
    public static function get_by_id(string $table, int $id, string $id_column = "id") {
        return self::get_row($table, [
            $id_column => $id,
        ]);
    }
    /**
     * Generate the WHERE SQL clause.
     *
     * @param array $where The where conditions.
     * @param array &$args The arguments for the prepared statement.
     * @return string The generated WHERE SQL clause.
     * @since 1.0.0
     */
    private static function where_sql(array $where, array &$args): string {
        $parts = [];
        foreach ($where as $column => $value) {
            $column = self::identifier((string) $column);
            if ("" === $column) {
                continue;
            }
            if (is_array($value) && $value) {
                $parts[] = "`{$column}` IN (" . implode(",", array_fill(0, count($value), "%s")) . ")";
                array_push($args, ...array_values($value));
            } else {
                $parts[] = "`{$column}` = %s";
                $args[] = $value;
            }
        }
        return implode(" AND ", $parts);
    }
    /**
     * Sanitize a list of database columns.
     *
     * @param string $columns The columns string.
     * @return string The sanitized columns string.
     * @since 1.0.0
     */
    private static function sanitize_columns(string $columns): string {
        if ("*" === trim($columns)) {
            return "*";
        }
        $clean = [];
        foreach (explode(",", $columns) as $column) {
            $column = trim($column);
            if (preg_match('/^COUNT\(\*\) AS ([A-Za-z0-9_]+)$/i', $column, $m)) {
                $clean[] = "COUNT(*) AS `" . $m[1] . "`";
                continue;
            }
            $id = self::identifier($column);
            if ("" !== $id) {
                $clean[] = "`{$id}`";
            }
        }
        return $clean ? implode(", ", $clean) : "*";
    }
    /**
     * Generate the ORDER BY SQL clause.
     *
     * @param string $order_by The order by string.
     * @return string The sanitized ORDER BY SQL clause.
     * @since 1.0.0
     */
    private static function order_sql(string $order_by): string {
        $parts = [];
        foreach (explode(",", $order_by) as $part) {
            if (preg_match('/^\s*([A-Za-z0-9_]+)(?:\s+(ASC|DESC))?\s*$/i', $part, $m)) {
                $parts[] = "`" . $m[1] . "`" . (isset($m[2]) ? " " . strtoupper($m[2]) : "");
            }
        }
        return implode(", ", $parts);
    }
    /**
     * Sanitize a database identifier (e.g., column or table name)
     *
     * @param string $value The database identifier to sanitize.
     * @return string The sanitized identifier, or an empty string if invalid.
     * @throws InvalidArgumentException If the identifier is invalid.
     * @since 1.0.0
     */
    private static function identifier(string $value): string {
        return preg_match('/^[A-Za-z0-9_]+$/', $value) ? $value : "";
    }
}
