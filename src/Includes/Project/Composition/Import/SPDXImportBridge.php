<?php
/** Optional SPDX extension bridge; core importing remains independent of SPDX. */
namespace ProjectPress\Includes\Project\Composition\Import;
if (!defined('ABSPATH')) { exit; }
final class SPDXImportBridge {
    /** Extensions may attach SPDX metadata to a normalised component/version. */
    public static function extend_metadata(array $metadata, array $context = []): array {
        $result = apply_filters('projectpress_sbom_import_metadata', $metadata, $context);
        return is_array($result) ? $result : $metadata;
    }
    /** Emits a stable event for SPDX and other optional integrations. */
    public static function imported(int $componentId, int $versionId, array $context = []): void {
        do_action('projectpress_sbom_component_imported', $componentId, $versionId, $context);
    }
    public static function export_formats(array $formats): array {
        $result = apply_filters('projectpress_sbom_export_formats', $formats);
        return is_array($result) ? $result : $formats;
    }
}
