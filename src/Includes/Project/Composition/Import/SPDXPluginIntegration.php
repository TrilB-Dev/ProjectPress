<?php
/** Optional SPDX integration for imported component events. */
namespace ProjectPress\Includes\Project\Composition\Import;

use ProjectPress\Includes\Plugins\SPDX\Includes\Storage\AuditService;
use ProjectPress\Includes\Settings\Settings;

if (!defined('ABSPATH')) { exit; }

final class SPDXPluginIntegration {
    public static function register(): void {
        add_action('projectpress_sbom_component_imported', [self::class, 'record_import'], 10, 3);
        add_filter('projectpress_sbom_export_formats', [self::class, 'formats']);
    }

    private static function enabled(): bool {
        $settings = Settings::get_group('spdx', []) ?? [];
        return !empty($settings['enabled']) && class_exists(AuditService::class);
    }

    public static function formats(array $formats): array {
        if (self::enabled()) {
            $formats['spdx-2.3-json'] = __('SPDX 2.3 JSON', 'projectpress');
        }
        return $formats;
    }

    /** Record project-scoped imports only; global catalogue imports have no project audit context. */
    public static function record_import(int $componentId, int $versionId, array $context = []): void {
        if (!self::enabled()) { return; }
        $projectId = absint($context['project_id'] ?? 0);
        if (!$projectId) { return; }
        (new AuditService())->record($projectId, 'sbom_component_imported', [
            'component_id' => $componentId,
            'version_id' => $versionId,
            'ecosystem' => sanitize_key((string) ($context['ecosystem'] ?? '')),
            'package_name' => sanitize_text_field((string) ($context['package_name'] ?? '')),
        ]);
    }
}
