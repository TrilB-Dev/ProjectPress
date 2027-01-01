<?php
/** Recover abandoned import claims without touching completed items. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Functions\Helpers\DBHelper;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class ManifestClaimRecovery {
    /** Claims older than 30 minutes may be retried; importer is idempotent by identity/version. */
    public static function recover(int $jobId): int|WP_Error {
        if ($jobId <= 0) { return new WP_Error('sbom_recovery_job', 'Invalid import job.'); }
        global $wpdb;
        $table = DBHelper::table_name('component_import_items');
        if ($table === '' || !preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return new WP_Error('sbom_recovery_schema', 'Import items table unavailable.');
        }
        $changed = $wpdb->query($wpdb->prepare(
            "UPDATE `{$table}` SET status = 'pending', result_message = %s, updated_at = UTC_TIMESTAMP() WHERE job_id = %d AND status = 'processing' AND updated_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)",
            'Previous batch was interrupted; retrying safely.', $jobId
        ));
        return $changed === false ? new WP_Error('sbom_recovery_failed', 'Could not recover abandoned import items.') : (int) $changed;
    }
}
