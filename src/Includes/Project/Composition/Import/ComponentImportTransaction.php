<?php
/** Atomic component import writes. Requires transactional (InnoDB) tables. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;

if (!defined('ABSPATH')) { exit; }

final class ComponentImportTransaction {
    /**
     * Run a single package import transaction while its advisory lock is held.
     * Never delete or compensate existing catalogue rows on failure.
     * @return array|WP_Error
     */
    public static function run(callable $operation): array|WP_Error {
        global $wpdb;
        // Fail closed: a non-transactional table would leave orphaned records after rollback.
        foreach (['component_library', 'component_versions', 'component_registry_identities'] as $logical) {
            $table = DBHelper::table_name($logical);
            if ($table === '' || !preg_match('/^[A-Za-z0-9_]+$/', $table)) {
                return new WP_Error('sbom_import_schema', 'Import table is not registered.');
            }
            $row = $wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS LIKE %s', $wpdb->esc_like($table)), ARRAY_A);
            if (!is_array($row) || strcasecmp((string) ($row['Engine'] ?? ''), 'InnoDB') !== 0) {
                return new WP_Error('sbom_import_engine', 'Component imports require InnoDB tables for safe rollback.');
            }
        }
        // Do not commit a transaction opened by another service.
        $inTransaction = $wpdb->get_var('SELECT @@session.in_transaction');
        if ($inTransaction === null || (int) $inTransaction !== 0) {
            return new WP_Error('sbom_import_transaction_busy', 'Cannot import inside another database transaction.');
        }
        if ($wpdb->query('START TRANSACTION') === false) {
            return new WP_Error('sbom_import_transaction_start', 'Could not start component import transaction.');
        }
        try {
            $result = $operation();
            if (is_wp_error($result)) {
                $wpdb->query('ROLLBACK');
                return $result;
            }
            if (!is_array($result) || $wpdb->query('COMMIT') === false) {
                $wpdb->query('ROLLBACK');
                return new WP_Error('sbom_import_transaction_commit', 'Component import could not be committed; verify database state before retrying.');
            }
            return $result;
        } catch (\Throwable $error) {
            $wpdb->query('ROLLBACK');
            return new WP_Error('sbom_import_transaction_failed', 'Component import failed and was rolled back.');
        }
    }
}
