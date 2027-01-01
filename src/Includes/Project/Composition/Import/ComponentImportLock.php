<?php
/** Advisory lock for serialising imports of the same registry package. */
namespace ProjectPress\Includes\Project\Composition\Import;
use WP_Error;
if (!defined('ABSPATH')) { exit; }
final class ComponentImportLock {
    /** @return mixed|WP_Error */
    public static function run(string $ecosystem, string $name, callable $callback) {
        global $wpdb;
        $key = 'pp_sbom_' . substr(hash('sha256', strtolower($ecosystem . ':' . $name)), 0, 48);
        $acquired = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $key, 10));
        if ((string) $acquired !== '1') {
            return new WP_Error('sbom_import_busy', 'Another import of this package is in progress. Please retry.');
        }
        try { return $callback(); }
        finally { $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $key)); }
    }
}
