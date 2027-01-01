<?php
/** Optional SPDX extension bridge; core importing remains independent of SPDX. */
namespace ProjectPress\Includes\Project\Composition\Import;
if (!defined('ABSPATH')) { exit; }
final class SPDXImportBridge {
    /** Extensions may attach SPDX metadata to a normalised component/version. */
    public static function extend_metadata(array $metadata, array $context = []): array {
        try {
            $result = apply_filters('projectpress_sbom_import_metadata', $metadata, $context);
            return is_array($result) ? $result : $metadata;
        } catch (\Throwable $exception) {
            // Optional integrations must not prevent importing public package metadata.
            error_log('ProjectPress SBOM: SPDX metadata extension failed.');
            return $metadata;
        }
    }
    /** Emits a stable event only after the catalogue transaction commits. */
    public static function imported(int $componentId, int $versionId, array $context = []): void {
        try {
            do_action('projectpress_sbom_component_imported', $componentId, $versionId, $context);
        } catch (\Throwable $exception) {
            // The import has already committed; do not report it as failed and cause retries.
            error_log('ProjectPress SBOM: SPDX post-import integration failed.');
        }
    }
    public static function export_formats(array $formats): array {
        try {
            $result = apply_filters('projectpress_sbom_export_formats', $formats);
            return is_array($result) ? $result : $formats;
        } catch (\Throwable $exception) {
            error_log('ProjectPress SBOM: SPDX export-format extension failed.');
            return $formats;
        }
    }
}
