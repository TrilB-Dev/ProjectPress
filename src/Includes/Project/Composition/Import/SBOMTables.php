<?php
/** Schema registrations for the component supply-chain subsystem. */
namespace ProjectPress\Includes\Project\Composition\Import;
use ProjectPress\Includes\Core\WP\Database;
if (!defined('ABSPATH')) { exit; }
final class SBOMTables {
    public static function register(): void {
        // One canonical component per registry/package identity, independent of version.
        // Existing component records are NOT automatically merged or deleted.
        Database::register_plugin_table('component_registry_identities', static function (string $table, string $charset): string {
            return "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                ecosystem varchar(32) NOT NULL,
                package_name varchar(191) NOT NULL,
                component_id bigint(20) unsigned NOT NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY canonical_identity (ecosystem,package_name),
                KEY component_id (component_id)
            ) {$charset};";
        });
        Database::register_plugin_table('component_vendors', static function (string $table, string $charset): string {
            return "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                slug varchar(100) NOT NULL,
                name varchar(191) NOT NULL,
                kind varchar(32) NOT NULL DEFAULT 'registry',
                website_url varchar(512) DEFAULT NULL,
                adapter varchar(64) NOT NULL DEFAULT 'manual',
                enabled tinyint(1) NOT NULL DEFAULT 1,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY slug (slug)
            ) {$charset};";
        });
        Database::register_plugin_table('component_vendor_sources', static function (string $table, string $charset): string {
            return "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                component_id bigint(20) unsigned NOT NULL,
                vendor_id bigint(20) unsigned NOT NULL,
                external_identifier varchar(191) NOT NULL,
                source_url varchar(512) DEFAULT NULL,
                created_at datetime NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY vendor_identity (vendor_id,external_identifier),
                KEY component_id (component_id)
            ) {$charset};";
        });
        Database::register_plugin_table('component_entitlements', static function (string $table, string $charset): string {
            return "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                component_id bigint(20) unsigned NOT NULL,
                component_version_id bigint(20) unsigned DEFAULT NULL,
                project_id bigint(20) unsigned DEFAULT NULL,
                commercial_model varchar(40) NOT NULL,
                scope varchar(20) NOT NULL DEFAULT 'project',
                status varchar(20) NOT NULL DEFAULT 'pending',
                restrictions_approved tinyint(1) NOT NULL DEFAULT 0,
                valid_from datetime DEFAULT NULL,
                valid_until datetime DEFAULT NULL,
                purchase_reference varchar(191) DEFAULT NULL,
                vendor_id bigint(20) unsigned DEFAULT NULL,
                cost_minor bigint(20) NOT NULL DEFAULT 0,
                currency char(3) NOT NULL DEFAULT 'GBP',
                created_by bigint(20) unsigned NOT NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY (id), KEY component_project (component_id,project_id),
                KEY validity (status,valid_until), KEY purchase_reference (purchase_reference)
            ) {$charset};";
        });
        Database::register_plugin_table('component_import_jobs', static function (string $table, string $charset): string {
            return "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                job_uuid char(36) NOT NULL,
                owner_id bigint(20) unsigned NOT NULL,
                project_id bigint(20) unsigned DEFAULT NULL,
                status varchar(32) NOT NULL DEFAULT 'draft',
                source_type varchar(32) NOT NULL DEFAULT 'manifest',
                summary longtext DEFAULT NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY job_uuid (job_uuid),
                KEY owner_created (owner_id,created_at)
            ) {$charset};";
        });
        Database::register_plugin_table('component_import_items', static function (string $table, string $charset): string {
            return "CREATE TABLE {$table} (
                id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
                job_id bigint(20) unsigned NOT NULL,
                ecosystem varchar(32) NOT NULL,
                package_name varchar(191) NOT NULL,
                exact_version varchar(100) DEFAULT NULL,
                dependency_scope varchar(32) NOT NULL DEFAULT 'runtime',
                status varchar(32) NOT NULL DEFAULT 'pending',
                component_id bigint(20) unsigned DEFAULT NULL,
                component_version_id bigint(20) unsigned DEFAULT NULL,
                result_message text DEFAULT NULL,
                created_at datetime NOT NULL,
                updated_at datetime NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY job_package (job_id,ecosystem,package_name,exact_version),
                KEY job_status (job_id,status)
            ) {$charset};";
        });
    }
}
